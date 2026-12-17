<?php

namespace App\Services;

use App\Models\NasaPhoto;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Talks to the NASA Image and Video Library (https://images-api.nasa.gov).
 *
 * Every call goes through four layers, in this order:
 *   1. "cache"    fresh copy in Laravel's cache (lists 6h, single photos 24h)
 *   2. "live"     a real HTTP call with the Laravel HTTP client
 *   3. "stale"    the last good copy we ever got (kept forever in the cache)
 *   4. "snapshot" photos saved in the nasa_photos table (seeded from
 *                 database/data/nasa-snapshot.json and grown by live calls)
 *
 * After a failed live call the API is skipped for a short cool-down, so a
 * slow or broken API never makes every page wait for the full timeout.
 *
 * Images are never downloaded or stored: the app only keeps NASA CDN URLs.
 */
class NasaImageService
{
    public const string COOLDOWN_KEY = 'nasa:cooldown';

    /**
     * One page of photos for a story moment (a query from config/missions.php).
     *
     * @param  array{slug: string, query: string, year_start?: int, year_end?: int}  $moment
     * @return array{items: list<array<string, mixed>>, total: int, page: int, has_more: bool, source: string, ms: int}
     */
    public function search(array $moment, int $page = 1): array
    {
        $started = hrtime(true);
        $page = max(1, $page);
        $pageSize = (int) config('services.nasa.page_size', 12);

        $params = array_filter([
            'q' => $moment['query'],
            'media_type' => 'image',
            'year_start' => $moment['year_start'] ?? null,
            'year_end' => $moment['year_end'] ?? null,
            'page' => $page,
            'page_size' => $pageSize,
        ], fn ($value) => $value !== null);

        $key = 'nasa:search:'.md5(json_encode($params));

        $result = $this->remember($key, (int) config('services.nasa.list_ttl'), function () use ($params, $moment, $pageSize, $page) {
            $collection = $this->get('/search', $params);
            $received = count($collection['items'] ?? []);

            $items = array_values(array_filter(array_map(
                fn (array $item) => $this->normalize($item),
                $collection['items'] ?? [],
            )));

            $this->keepSnapshot($items, $moment['slug']);

            $total = (int) ($collection['metadata']['total_hits'] ?? count($items));

            return [
                'items' => $items,
                'total' => $total,
                'page' => $page,
                // NASA only serves the first 10,000 hits (page * page_size).
                'has_more' => $page * $pageSize < min($total, 10000) && $received === $pageSize,
            ];
        }, fn () => $this->snapshotPage($moment['slug'], $page, $pageSize), [
            'items' => [], 'total' => 0, 'page' => $page, 'has_more' => false,
        ]);

        return $result + ['ms' => $this->elapsed($started)];
    }

    /**
     * A single photo by its NASA id.
     *
     * "missing" is true only when NASA answered and the photo is gone. When
     * NASA cannot be reached and there is no saved copy, photo is null and
     * missing is false, because we simply do not know.
     *
     * @return array{photo: array<string, mixed>|null, missing: bool, source: string, ms: int}
     */
    public function find(string $nasaId): array
    {
        $started = hrtime(true);
        $key = 'nasa:item:'.md5($nasaId);

        $result = $this->remember($key, (int) config('services.nasa.item_ttl'), function () use ($nasaId) {
            $collection = $this->get('/search', ['nasa_id' => $nasaId]);

            $photo = null;
            foreach ($collection['items'] ?? [] as $item) {
                $normalized = $this->normalize($item);
                if ($normalized && strcasecmp($normalized['nasa_id'], $nasaId) === 0) {
                    $photo = $normalized;
                    break;
                }
            }

            if ($photo) {
                $this->keepSnapshot([$photo]);
            }

            return ['photo' => $photo, 'missing' => $photo === null];
        }, function () use ($nasaId) {
            $saved = NasaPhoto::query()->where('nasa_id', $nasaId)->first();

            return $saved ? ['photo' => $saved->payload, 'missing' => false] : null;
        }, ['photo' => null, 'missing' => false]);

        return $result + ['ms' => $this->elapsed($started)];
    }

    /**
     * Is NASA currently skipped because of a recent failure?
     */
    public function coolingDown(): bool
    {
        return Cache::has(self::COOLDOWN_KEY);
    }

    /**
     * Turn one raw API item into the small shape the app uses.
     *
     * @param  array<string, mixed>  $item
     * @return array<string, mixed>|null
     */
    public function normalize(array $item): ?array
    {
        $data = $item['data'][0] ?? $item;
        $nasaId = $data['nasa_id'] ?? null;

        if (! is_string($nasaId) || $nasaId === '') {
            return null;
        }

        $links = collect($item['links'] ?? []);
        $link = fn (string $size) => $links->first(fn ($l) => str_contains($l['href'] ?? '', '~'.$size.'.'))['href'] ?? null;

        $thumb = $link('thumb') ?? $links->firstWhere('rel', 'preview')['href'] ?? $this->assetUrl($nasaId, 'thumb');
        $image = $link('medium') ?? $link('large') ?? $this->assetUrl($nasaId, 'medium');

        return [
            'nasa_id' => $nasaId,
            'title' => trim((string) ($data['title'] ?? $nasaId)),
            'description' => trim(preg_replace('/\s+/', ' ', strip_tags((string) ($data['description'] ?? ''))) ?? ''),
            'date_created' => isset($data['date_created']) ? substr((string) $data['date_created'], 0, 10) : null,
            'center' => $data['center'] ?? null,
            'photographer' => $data['photographer'] ?? $data['secondary_creator'] ?? null,
            'keywords' => array_slice(array_values(array_filter((array) ($data['keywords'] ?? []), 'is_string')), 0, 8),
            'thumb_url' => $this->encodeUrl($thumb),
            'image_url' => $this->encodeUrl($image),
            'nasa_url' => 'https://images.nasa.gov/details/'.rawurlencode($nasaId),
        ];
    }

    /**
     * Cache-first lookup with live call, stale copy and DB snapshot fallbacks.
     *
     * @param  callable(): array<string, mixed>  $live
     * @param  callable(): (array<string, mixed>|null)  $snapshot
     * @param  array<string, mixed>|null  $empty
     * @return array<string, mixed>
     */
    private function remember(string $key, int $ttl, callable $live, callable $snapshot, ?array $empty = null): array
    {
        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached + ['source' => 'cache'];
        }

        if (! $this->coolingDown()) {
            try {
                $fresh = $live();
                Cache::put($key, $fresh, $ttl);

                // An empty search page or a "photo not found" reply is never
                // kept as the outage backup, so one odd empty reply can't wipe
                // out a good saved copy.
                $emptyReply = ($fresh['items'] ?? null) === []
                    || (array_key_exists('photo', $fresh) && $fresh['photo'] === null);

                if (! $emptyReply) {
                    Cache::forever('nasa:stale:'.$key, $fresh);
                }

                return $fresh + ['source' => 'live'];
            } catch (Throwable $e) {
                Cache::put(self::COOLDOWN_KEY, true, (int) config('services.nasa.cooldown', 60));
                Log::warning('NASA Image Library request failed, using fallback.', [
                    'key' => $key,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $stale = Cache::get('nasa:stale:'.$key);
        if (is_array($stale)) {
            return $stale + ['source' => 'stale'];
        }

        $saved = $snapshot();
        if (is_array($saved)) {
            return $saved + ['source' => 'snapshot'];
        }

        return ($empty ?? ['items' => [], 'total' => 0, 'page' => 1, 'has_more' => false]) + ['source' => 'offline'];
    }

    /**
     * @param  array<string, mixed>  $query
     * @return array<string, mixed> the "collection" object of the response
     *
     * @throws ConnectionException|\RuntimeException
     */
    private function get(string $path, array $query): array
    {
        $response = $this->client()->get($path, $query);

        if ($response->failed()) {
            throw new \RuntimeException("NASA API answered HTTP {$response->status()}");
        }

        $collection = $response->json('collection');

        if (! is_array($collection)) {
            throw new \RuntimeException('NASA API answered without a collection.');
        }

        return $collection;
    }

    private function client(): PendingRequest
    {
        return Http::baseUrl((string) config('services.nasa.base_url'))
            ->acceptJson()
            ->timeout((int) config('services.nasa.timeout', 8))
            ->connectTimeout(5)
            ->retry(2, 300, throw: false);
    }

    /**
     * Save photos to the nasa_photos table so they survive an API outage.
     *
     * @param  list<array<string, mixed>>  $photos
     */
    private function keepSnapshot(array $photos, ?string $moment = null): void
    {
        try {
            foreach ($photos as $photo) {
                $existing = NasaPhoto::query()->firstOrNew(['nasa_id' => $photo['nasa_id']]);
                $existing->payload = $photo;
                $existing->moment = $moment ?? $existing->moment;
                $existing->save();
            }
        } catch (Throwable $e) {
            Log::warning('Could not save NASA snapshot.', ['error' => $e->getMessage()]);
        }
    }

    /**
     * @return array<string, mixed>|null
     */
    private function snapshotPage(string $moment, int $page, int $pageSize): ?array
    {
        $query = NasaPhoto::query()->where('moment', $moment);
        $total = (clone $query)->count();

        if ($total === 0) {
            return null;
        }

        $items = $query->orderBy('id')
            ->skip(($page - 1) * $pageSize)
            ->take($pageSize)
            ->get()
            ->map(fn (NasaPhoto $photo) => $photo->payload)
            ->all();

        return [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'has_more' => $page * $pageSize < $total,
        ];
    }

    private function assetUrl(string $nasaId, string $size): string
    {
        $id = rawurlencode($nasaId);

        return rtrim((string) config('services.nasa.assets_url'), '/')."/image/{$id}/{$id}~{$size}.jpg";
    }

    /**
     * NASA sometimes returns URLs with raw spaces in them.
     */
    private function encodeUrl(?string $url): ?string
    {
        return $url === null ? null : str_replace(' ', '%20', $url);
    }

    private function elapsed(int $started): int
    {
        return (int) round((hrtime(true) - $started) / 1_000_000);
    }
}
