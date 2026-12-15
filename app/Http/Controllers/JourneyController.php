<?php

namespace App\Http\Controllers;

use App\Services\NasaImageService;
use App\Support\Story;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The intro page: hero photo, the story so far, and one card per chapter.
 */
class JourneyController extends Controller
{
    public function __invoke(NasaImageService $nasa): Response
    {
        $intro = config('missions.intro');
        $hero = $nasa->find($intro['hero_nasa_id']);

        return Inertia::render('Journey', [
            'intro' => [
                'title' => $intro['title'],
                'kicker' => $intro['kicker'],
                'body' => $intro['body'],
            ],
            'hero' => $hero['photo'],
            'heroSource' => ['source' => $hero['source'], 'ms' => $hero['ms']],
            'chapters' => array_map(fn (array $chapter) => Story::summary($chapter) + [
                'intro' => $chapter['intro'],
                'moments' => array_column($chapter['moments'], 'title'),
            ], Story::chapters()),
            // Cover photos come from 5 API calls, so they load after the page
            // is already on screen (Inertia deferred prop = lazy loading).
            'covers' => Inertia::defer(fn () => collect(Story::chapters())
                ->mapWithKeys(fn (array $chapter) => [
                    $chapter['slug'] => $nasa->search($chapter['moments'][0])['items'][0] ?? null,
                ])
                ->all()),
        ]);
    }
}
