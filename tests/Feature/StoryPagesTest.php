<?php

namespace Tests\Feature;

use App\Models\MissionLog;
use App\Models\User;
use App\Services\NasaImageService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class StoryPagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Http::fake(['images-api.nasa.gov/*' => Http::response($this->nasaResponse([['nasa_id' => 'as08-14-2383', 'title' => 'Earthrise']]))]);
    }

    public function test_the_intro_lists_every_chapter_in_order(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Journey')
                ->where('hero.title', 'Earthrise')
                ->has('chapters', 5)
                ->where('chapters.0.slug', 'mercury-gemini')
                ->where('chapters.4.slug', 'artemis'));
    }

    public function test_a_chapter_shows_its_first_moment_and_gallery(): void
    {
        $this->get('/chapters/apollo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('chapters/Show')
                ->where('chapter.title', 'Apollo')
                ->where('moment', 'apollo-8')
                ->has('photos', 1)
                ->where('gallery.source', 'live')
                ->where('neighbours.previous.slug', 'mercury-gemini')
                ->where('neighbours.next.slug', 'space-shuttle'));
    }

    public function test_a_chapter_can_switch_moment_and_page(): void
    {
        $this->get('/chapters/apollo?moment=apollo-11&page=2')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('moment', 'apollo-11')->where('gallery.page', 2));

        Http::assertSent(fn ($request) => $request['q'] === 'apollo 11' && (int) $request['page'] === 2);
    }

    public function test_unknown_chapter_is_404(): void
    {
        $this->get('/chapters/voyager')->assertNotFound();
    }

    public function test_photo_detail_page(): void
    {
        $user = User::factory()->create();
        MissionLog::factory()->for($user)->create(['nasa_id' => 'as08-14-2383']);

        $this->actingAs($user)
            ->get('/photos/as08-14-2383?chapter=apollo')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('photos/Show')
                ->where('photo.nasa_id', 'as08-14-2383')
                ->where('chapter.slug', 'apollo')
                ->where('logEntry.nasa_id', 'as08-14-2383'));
    }

    public function test_photo_that_nasa_removed_is_404(): void
    {
        Http::fake(['images-api.nasa.gov/*' => Http::response($this->nasaResponse([]))]);
        $this->app->forgetInstance(NasaImageService::class);

        $this->get('/photos/not-a-real-photo')
            ->assertNotFound()
            ->assertInertia(fn (Assert $page) => $page->component('photos/Show')->where('missing', true));
    }
}
