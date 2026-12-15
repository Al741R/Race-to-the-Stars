<?php

namespace App\Http\Controllers;

use App\Services\NasaImageService;
use App\Support\Story;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Symfony\Component\HttpFoundation\Response;

/**
 * The detail page for one NASA photo.
 */
class PhotoController extends Controller
{
    public function show(Request $request, NasaImageService $nasa, string $nasaId): Response
    {
        $result = $nasa->find($nasaId);

        $chapter = Story::chapter((string) $request->query('chapter'))
            ?? Story::chapterForMoment((string) $request->query('moment'));

        $page = Inertia::render('photos/Show', [
            'nasaId' => $nasaId,
            'photo' => $result['photo'],
            'missing' => $result['missing'],
            'api' => ['source' => $result['source'], 'ms' => $result['ms']],
            'chapter' => $chapter ? Story::summary($chapter) : null,
            'moment' => $request->query('moment'),
            'logEntry' => $request->user()?->missionLogs()->where('nasa_id', $nasaId)->first(),
        ])->toResponse($request);

        // A photo NASA no longer has is a real "not found".
        return $result['missing'] ? $page->setStatusCode(404) : $page;
    }
}
