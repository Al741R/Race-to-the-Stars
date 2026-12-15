<?php

namespace Tests\Feature;

use App\Models\MissionLog;
use App\Models\NasaPhoto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class MissionLogTest extends TestCase
{
    use RefreshDatabase;

    private function fakeNasaHas(array $ids): void
    {
        Http::fake(function ($request) use ($ids) {
            $id = $request['nasa_id'] ?? null;

            return Http::response($this->nasaResponse(in_array($id, $ids, true) ? [['nasa_id' => $id, 'title' => "Photo {$id}"]] : []));
        });
    }

    public function test_guests_cannot_use_the_mission_log(): void
    {
        $this->get('/mission-log')->assertRedirect(route('login'));
        $this->post('/mission-log', ['nasa_id' => 'x', 'rating' => 5])->assertRedirect(route('login'));
    }

    public function test_dashboard_redirects_to_the_mission_log(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard')->assertRedirect('/mission-log');
    }

    public function test_a_user_can_log_a_photo_with_a_note_and_rating(): void
    {
        $this->fakeNasaHas(['as11-40-5875']);
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/mission-log', ['nasa_id' => 'as11-40-5875', 'chapter' => 'apollo', 'rating' => 5, 'note' => 'Bootprint!'])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('mission_logs', [
            'user_id' => $user->id,
            'nasa_id' => 'as11-40-5875',
            'title' => 'Photo as11-40-5875',
            'rating' => 5,
            'note' => 'Bootprint!',
        ]);
    }

    public function test_the_same_photo_cannot_be_logged_twice(): void
    {
        $this->fakeNasaHas(['a']);
        $user = User::factory()->create();
        MissionLog::factory()->for($user)->create(['nasa_id' => 'a']);

        $this->actingAs($user)
            ->post('/mission-log', ['nasa_id' => 'a', 'rating' => 3])
            ->assertSessionHasErrors('nasa_id');
    }

    public function test_input_is_validated(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->post('/mission-log', ['nasa_id' => '', 'rating' => 9, 'chapter' => 'voyager', 'note' => str_repeat('x', 1001)])
            ->assertSessionHasErrors(['nasa_id', 'rating', 'chapter', 'note']);
    }

    public function test_a_photo_nasa_does_not_have_cannot_be_logged(): void
    {
        $this->fakeNasaHas([]);

        $this->actingAs(User::factory()->create())
            ->post('/mission-log', ['nasa_id' => 'gone', 'rating' => 3])
            ->assertSessionHasErrors('nasa_id');

        $this->assertDatabaseCount('mission_logs', 0);
    }

    public function test_index_shows_only_my_entries_and_flags_missing_photos(): void
    {
        $this->fakeNasaHas(['still-here']);
        $me = User::factory()->create();
        MissionLog::factory()->for($me)->create(['nasa_id' => 'still-here', 'checked_at' => null]);
        MissionLog::factory()->for($me)->create(['nasa_id' => 'removed', 'checked_at' => null]);
        MissionLog::factory()->create(['nasa_id' => 'someone-elses']);

        $this->actingAs($me)
            ->get('/mission-log')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('mission-log/Index')
                ->has('logs.data', 2)
                ->where('stats.count', 2)
                ->where('stats.missing', 1));

        $this->assertNotNull(MissionLog::firstWhere('nasa_id', 'removed')->missing_since);
        $this->assertNull(MissionLog::firstWhere('nasa_id', 'still-here')->missing_since);
    }

    public function test_owner_can_edit_and_update_an_entry(): void
    {
        $log = MissionLog::factory()->create(['rating' => 2]);

        $this->actingAs($log->user)->get("/mission-log/{$log->id}/edit")->assertOk();

        $this->actingAs($log->user)
            ->put("/mission-log/{$log->id}", ['rating' => 4, 'note' => 'Changed my mind'])
            ->assertRedirect('/mission-log');

        $this->assertSame(4, $log->fresh()->rating);
        $this->assertSame('Changed my mind', $log->fresh()->note);
    }

    public function test_users_cannot_edit_update_or_delete_someone_elses_entry(): void
    {
        $log = MissionLog::factory()->create(['rating' => 2]);
        $intruder = User::factory()->create();

        $this->actingAs($intruder)->get("/mission-log/{$log->id}/edit")->assertForbidden();
        $this->actingAs($intruder)->put("/mission-log/{$log->id}", ['rating' => 5])->assertForbidden();
        $this->actingAs($intruder)->delete("/mission-log/{$log->id}")->assertForbidden();

        $this->assertDatabaseHas('mission_logs', ['id' => $log->id, 'rating' => 2]);
    }

    public function test_owner_can_delete_an_entry(): void
    {
        $log = MissionLog::factory()->create();

        $this->actingAs($log->user)->delete("/mission-log/{$log->id}")->assertRedirect();

        $this->assertModelMissing($log);
    }

    public function test_demo_seed_creates_a_demo_user_with_log_entries(): void
    {
        $this->seed();

        $demo = User::firstWhere('email', 'demo@example.com');
        $this->assertNotNull($demo);
        $this->assertGreaterThanOrEqual(4, $demo->missionLogs()->count());
        $this->assertGreaterThan(30, NasaPhoto::count());
    }
}
