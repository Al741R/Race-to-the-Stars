<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Tests must never call the real NASA API.
        Http::preventStrayRequests();
    }

    /**
     * A fake NASA search response with the given photos.
     *
     * @param  list<array{nasa_id: string, title?: string}>  $photos
     * @return array<string, mixed>
     */
    protected function nasaResponse(array $photos, ?int $total = null): array
    {
        return ['collection' => [
            'version' => '1.0',
            'metadata' => ['total_hits' => $total ?? count($photos)],
            'items' => array_map(fn (array $p) => [
                'href' => "https://images-assets.nasa.gov/image/{$p['nasa_id']}/collection.json",
                'data' => [[
                    'nasa_id' => $p['nasa_id'],
                    'title' => $p['title'] ?? 'Photo '.$p['nasa_id'],
                    'description' => 'A test photo.',
                    'date_created' => '1969-07-20T00:00:00Z',
                    'center' => 'JSC',
                    'keywords' => ['Apollo'],
                    'media_type' => 'image',
                ]],
                'links' => [
                    ['href' => "https://images-assets.nasa.gov/image/{$p['nasa_id']}/{$p['nasa_id']}~thumb.jpg", 'rel' => 'preview', 'render' => 'image'],
                    ['href' => "https://images-assets.nasa.gov/image/{$p['nasa_id']}/{$p['nasa_id']}~medium.jpg", 'rel' => 'alternate', 'render' => 'image'],
                ],
            ], $photos),
        ]];
    }

    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}
