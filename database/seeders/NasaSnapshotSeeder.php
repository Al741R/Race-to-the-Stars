<?php

namespace Database\Seeders;

use App\Models\NasaPhoto;
use App\Services\NasaImageService;
use Illuminate\Database\Seeder;

/**
 * Loads database/data/nasa-snapshot.json into the nasa_photos table.
 * This is the backup the app shows when the NASA API cannot be reached.
 * Only text and NASA CDN URLs are stored, never the images themselves.
 */
class NasaSnapshotSeeder extends Seeder
{
    public const string FILE = 'data/nasa-snapshot.json';

    public function run(NasaImageService $nasa): void
    {
        $path = database_path(self::FILE);

        if (! is_file($path)) {
            $this->command?->warn('No NASA snapshot found at '.$path);

            return;
        }

        $snapshot = json_decode((string) file_get_contents($path), true);
        $count = 0;

        foreach ($snapshot['moments'] ?? [] as $moment => $page) {
            foreach ($page['items'] ?? [] as $item) {
                $photo = $nasa->normalize($item);

                if ($photo === null) {
                    continue;
                }

                NasaPhoto::query()->updateOrCreate(
                    ['nasa_id' => $photo['nasa_id']],
                    ['moment' => $moment, 'payload' => $photo],
                );
                $count++;
            }
        }

        $this->command?->info("Loaded {$count} NASA photos into the snapshot table.");
    }
}
