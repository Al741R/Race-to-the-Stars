<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMissionLogRequest;
use App\Http\Requests\UpdateMissionLogRequest;
use App\Models\MissionLog;
use App\Services\NasaImageService;
use App\Support\Story;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Mission Log: the signed-in user's saved NASA photos, notes and ratings.
 * Every action is limited to the user's own entries by MissionLogPolicy.
 */
class MissionLogController extends Controller
{
    /** How often a saved photo is re-checked against the API. */
    private const int RECHECK_HOURS = 12;

    public function index(Request $request, NasaImageService $nasa): Response
    {
        Gate::authorize('viewAny', MissionLog::class);

        $logs = $request->user()->missionLogs()
            ->latest()
            ->paginate(12)
            ->withQueryString();

        foreach ($logs as $log) {
            $this->recheck($log, $nasa);
        }

        $all = $request->user()->missionLogs();

        return Inertia::render('mission-log/Index', [
            'logs' => $logs,
            'stats' => [
                'count' => (clone $all)->count(),
                'average' => round((float) (clone $all)->avg('rating'), 1),
                'missing' => (clone $all)->whereNotNull('missing_since')->count(),
            ],
            'chapters' => collect(Story::chapters())->mapWithKeys(fn ($c) => [$c['slug'] => $c['title']]),
        ]);
    }

    public function store(StoreMissionLogRequest $request, NasaImageService $nasa): RedirectResponse
    {
        Gate::authorize('create', MissionLog::class);

        $result = $nasa->find($request->string('nasa_id')->toString());

        if ($result['photo'] === null) {
            throw ValidationException::withMessages([
                'nasa_id' => $result['missing']
                    ? 'NASA no longer has this photo, so it cannot be logged.'
                    : 'NASA cannot be reached right now. Please try again in a minute.',
            ]);
        }

        $photo = $result['photo'];

        $request->user()->missionLogs()->create([
            'nasa_id' => $photo['nasa_id'],
            'title' => mb_substr($photo['title'], 0, 255),
            'thumb_url' => $photo['thumb_url'],
            'image_url' => $photo['image_url'],
            'date_created' => $photo['date_created'],
            'chapter' => $request->validated('chapter'),
            'note' => $request->validated('note'),
            'rating' => $request->validated('rating'),
            'checked_at' => now(),
        ]);

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Added to your Mission Log.']);

        return back();
    }

    public function edit(MissionLog $missionLog): Response
    {
        Gate::authorize('update', $missionLog);

        return Inertia::render('mission-log/Edit', [
            'log' => $missionLog,
            'chapter' => $missionLog->chapter ? Story::chapter($missionLog->chapter)['title'] ?? null : null,
        ]);
    }

    public function update(UpdateMissionLogRequest $request, MissionLog $missionLog): RedirectResponse
    {
        $missionLog->update($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Log entry updated.']);

        return to_route('mission-log.index');
    }

    public function destroy(MissionLog $missionLog): RedirectResponse
    {
        Gate::authorize('delete', $missionLog);

        $missionLog->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => 'Removed from your Mission Log.']);

        return to_route('mission-log.index');
    }

    /**
     * Flag entries whose photo NASA has removed (and clear the flag if it
     * comes back). When NASA is unreachable nothing changes.
     */
    private function recheck(MissionLog $log, NasaImageService $nasa): void
    {
        if ($log->checked_at && $log->checked_at->gt(now()->subHours(self::RECHECK_HOURS))) {
            return;
        }

        $result = $nasa->find($log->nasa_id);

        if ($result['photo'] === null && ! $result['missing']) {
            return; // offline: we don't know, try again next time
        }

        $log->forceFill([
            'missing_since' => $result['missing'] ? ($log->missing_since ?? now()) : null,
            'checked_at' => now(),
        ])->save();
    }
}
