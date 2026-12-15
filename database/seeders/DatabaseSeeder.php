<?php

namespace Database\Seeders;

use App\Models\NasaPhoto;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call(NasaSnapshotSeeder::class);

        // Demo account for the presentation: demo@example.com / password
        $demo = User::query()->updateOrCreate(
            ['email' => 'demo@example.com'],
            ['name' => 'Demo Astronaut', 'password' => 'password', 'email_verified_at' => now()],
        );

        $starter = [
            ['as08-14-2383', 'apollo', 5, 'Earthrise. The photo that made people see the planet as one small, fragile place.'],
            ['624109main_1969-05-20-2_full', 'apollo', 4, 'The crawler moves at about 1.6 km/h. Two months later this rocket went to the Moon.'],
            ['s31-76-034', 'space-shuttle', 4, 'Hubble right before release. Still working more than 35 years later.'],
            ['NHQ202211160009', 'artemis', 5, 'Artemis I liftoff, the first SLS launch.'],
        ];

        foreach ($starter as [$nasaId, $chapter, $rating, $note]) {
            $photo = NasaPhoto::query()->where('nasa_id', $nasaId)->first()?->payload;

            if (! $photo) {
                continue;
            }

            $demo->missionLogs()->updateOrCreate(['nasa_id' => $nasaId], [
                'title' => $photo['title'],
                'thumb_url' => $photo['thumb_url'],
                'image_url' => $photo['image_url'],
                'date_created' => $photo['date_created'],
                'chapter' => $chapter,
                'rating' => $rating,
                'note' => $note,
                'checked_at' => now(),
            ]);
        }

        // An entry whose photo is gone from NASA, to show the "missing" flag.
        $demo->missionLogs()->updateOrCreate(['nasa_id' => 'demo-removed-photo'], [
            'title' => 'Example: a photo NASA has since removed',
            'chapter' => 'mercury-gemini',
            'rating' => 3,
            'note' => 'Seeded on purpose to show how the log handles photos that are no longer in the API.',
            'missing_since' => now(),
            'checked_at' => now(),
        ]);
    }
}
