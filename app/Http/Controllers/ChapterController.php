<?php

namespace App\Http\Controllers;

use App\Services\NasaImageService;
use App\Support\Story;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * One chapter of the story, with a photo gallery per "moment".
 */
class ChapterController extends Controller
{
    public function show(Request $request, NasaImageService $nasa, string $chapter): Response
    {
        $current = Story::chapter($chapter);
        abort_if($current === null, 404);

        $moments = collect($current['moments']);
        $moment = $moments->firstWhere('slug', $request->query('moment')) ?? $moments->first();
        $page = max(1, min(50, (int) $request->query('page', 1)));

        $result = $nasa->search($moment, $page);

        return Inertia::render('chapters/Show', [
            'chapter' => [
                'slug' => $current['slug'],
                'number' => $current['number'],
                'title' => $current['title'],
                'era' => $current['era'],
                'kicker' => $current['kicker'],
                'accent' => $current['accent'],
                'intro' => $current['intro'],
                'outro' => $current['outro'],
                'moments' => $moments->map(fn (array $m) => [
                    'slug' => $m['slug'],
                    'title' => $m['title'],
                    'caption' => $m['caption'],
                    'years' => $m['year_start'] === $m['year_end'] ? (string) $m['year_start'] : "{$m['year_start']}–{$m['year_end']}",
                ])->values(),
            ],
            'chapters' => array_map([Story::class, 'summary'], Story::chapters()),
            'neighbours' => Story::neighbours($current['slug']),
            'moment' => $moment['slug'],
            // "Load more" asks for page 2, 3... and Inertia appends the items.
            'photos' => Inertia::merge($result['items']),
            'gallery' => [
                'page' => $result['page'],
                'total' => $result['total'],
                'has_more' => $result['has_more'],
                'source' => $result['source'],
                'ms' => $result['ms'],
            ],
            'savedIds' => $request->user()?->missionLogs()->pluck('nasa_id') ?? [],
        ]);
    }
}
