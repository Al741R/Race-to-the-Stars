<?php

namespace Tests\Feature;

use App\Models\NasaPhoto;
use App\Services\NasaImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NasaImageServiceTest extends TestCase
{
    use RefreshDatabase;

    private array $moment = ['slug' => 'apollo-11', 'query' => 'apollo 11', 'year_start' => 1969, 'year_end' => 1969];

    private function service(): NasaImageService
    {
        return app(NasaImageService::class);
    }

    public function test_live_search_is_normalized_and_then_served_from_cache(): void
    {
        Http::fake(['images-api.nasa.gov/*' => Http::response($this->nasaResponse([['nasa_id' => 'as11-40-5875', 'title' => ' Aldrin ']], 416))]);

        $first = $this->service()->search($this->moment);
        $second = $this->service()->search($this->moment);

        $this->assertSame('live', $first['source']);
        $this->assertSame('cache', $second['source']);
        $this->assertSame(416, $first['total']);
        $this->assertSame('Aldrin', $first['items'][0]['title']);
        $this->assertSame('1969-07-20', $first['items'][0]['date_created']);
        $this->assertStringEndsWith('~medium.jpg', $first['items'][0]['image_url']);
        Http::assertSentCount(1);
        Http::assertSent(fn ($request) => $request['q'] === 'apollo 11'
            && $request['media_type'] === 'image'
            && (int) $request['year_start'] === 1969);
    }

    public function test_live_results_are_saved_to_the_snapshot_table(): void
    {
        Http::fake(['images-api.nasa.gov/*' => Http::response($this->nasaResponse([['nasa_id' => 'a'], ['nasa_id' => 'b']]))]);

        $this->service()->search($this->moment);

        $this->assertDatabaseCount('nasa_photos', 2);
        $this->assertSame('apollo-11', NasaPhoto::firstWhere('nasa_id', 'a')->moment);
    }

    public function test_stale_copy_is_used_when_the_cache_expired_and_the_api_fails(): void
    {
        Http::fakeSequence('images-api.nasa.gov/*')
            ->push($this->nasaResponse([['nasa_id' => 'old-photo']]))
            ->push('Server error', 500)
            ->push('Server error', 500);

        $this->service()->search($this->moment);
        $this->travel(7)->hours();

        $result = $this->service()->search($this->moment);

        $this->assertSame('stale', $result['source']);
        $this->assertSame('old-photo', $result['items'][0]['nasa_id']);
    }

    public function test_database_snapshot_is_used_when_the_api_is_down_and_nothing_is_cached(): void
    {
        Http::fake(fn () => throw new ConnectionException('Could not resolve host'));
        NasaPhoto::create(['nasa_id' => 'saved-1', 'moment' => 'apollo-11', 'payload' => ['nasa_id' => 'saved-1', 'title' => 'Saved']]);

        $result = $this->service()->search($this->moment);

        $this->assertSame('snapshot', $result['source']);
        $this->assertSame('Saved', $result['items'][0]['title']);
    }

    public function test_a_failure_starts_a_cool_down_so_the_api_is_not_called_again(): void
    {
        Http::fake(['images-api.nasa.gov/*' => Http::response('down', 503)]);

        $this->service()->search($this->moment);
        $this->assertTrue($this->service()->coolingDown());

        $result = $this->service()->search(['slug' => 'other', 'query' => 'gemini']);

        $this->assertSame('offline', $result['source']);
        $this->assertSame([], $result['items']);
        Http::assertSentCount(2); // the first search and its one retry only
    }

    public function test_find_reports_missing_only_when_nasa_says_so(): void
    {
        Http::fake(['images-api.nasa.gov/*' => Http::response($this->nasaResponse([]))]);

        $result = $this->service()->find('gone-123');

        $this->assertNull($result['photo']);
        $this->assertTrue($result['missing']);
    }

    public function test_find_is_unknown_not_missing_when_nasa_is_unreachable(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $result = $this->service()->find('as11-40-5875');

        $this->assertNull($result['photo']);
        $this->assertFalse($result['missing']);
        $this->assertSame('offline', $result['source']);
    }

    public function test_find_uses_the_snapshot_when_offline(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));
        NasaPhoto::create(['nasa_id' => 'as11-40-5875', 'payload' => ['nasa_id' => 'as11-40-5875', 'title' => 'Bootprint']]);

        $result = $this->service()->find('as11-40-5875');

        $this->assertSame('snapshot', $result['source']);
        $this->assertSame('Bootprint', $result['photo']['title']);
    }

    public function test_normalize_builds_encoded_cdn_urls_when_links_are_missing(): void
    {
        $photo = $this->service()->normalize(['nasa_id' => 'KSC view 1', 'title' => 'SLS']);

        $this->assertSame('https://images-assets.nasa.gov/image/KSC%20view%201/KSC%20view%201~thumb.jpg', $photo['thumb_url']);
        $this->assertNull($this->service()->normalize(['title' => 'no id']));
    }

    public function test_has_more_counts_raw_items_even_when_one_is_dropped(): void
    {
        config(['services.nasa.page_size' => 2]);
        $response = $this->nasaResponse([['nasa_id' => 'a'], ['nasa_id' => 'b']], 50);
        unset($response['collection']['items'][1]['data'][0]['nasa_id']);
        Http::fake(['images-api.nasa.gov/*' => Http::response($response)]);

        $result = $this->service()->search($this->moment);

        $this->assertCount(1, $result['items']);
        $this->assertTrue($result['has_more']);
    }

    public function test_an_empty_reply_does_not_replace_the_stale_copy(): void
    {
        Http::fakeSequence('images-api.nasa.gov/*')
            ->push($this->nasaResponse([['nasa_id' => 'good']]))
            ->push($this->nasaResponse([]))
            ->push('down', 503)
            ->push('down', 503);

        $this->service()->search($this->moment);
        $this->travel(7)->hours();
        $this->assertSame([], $this->service()->search($this->moment)['items']);
        $this->travel(7)->hours();

        $result = $this->service()->search($this->moment);

        $this->assertSame('stale', $result['source']);
        $this->assertSame('good', $result['items'][0]['nasa_id']);
    }

    public function test_an_empty_photo_reply_does_not_replace_the_stale_copy(): void
    {
        Http::fakeSequence('images-api.nasa.gov/*')
            ->push($this->nasaResponse([['nasa_id' => 'as11-40-5875']]))
            ->push($this->nasaResponse([]))
            ->push('down', 503)
            ->push('down', 503);

        $this->service()->find('as11-40-5875');
        $this->travel(25)->hours();
        $this->assertTrue($this->service()->find('as11-40-5875')['missing']);
        $this->travel(25)->hours();

        $result = $this->service()->find('as11-40-5875');

        $this->assertSame('stale', $result['source']);
        $this->assertSame('as11-40-5875', $result['photo']['nasa_id']);
    }

    public function test_offline_result_keeps_the_requested_page(): void
    {
        Http::fake(fn () => throw new ConnectionException('timeout'));

        $result = $this->service()->search($this->moment, 3);

        $this->assertSame('offline', $result['source']);
        $this->assertSame(3, $result['page']);
    }
}
