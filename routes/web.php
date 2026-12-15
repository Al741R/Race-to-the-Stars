<?php

use App\Http\Controllers\ChapterController;
use App\Http\Controllers\JourneyController;
use App\Http\Controllers\MissionLogController;
use App\Http\Controllers\PhotoController;
use Illuminate\Support\Facades\Route;

// The story is public: anyone can take the journey.
Route::get('/', JourneyController::class)->name('home');
Route::get('chapters/{chapter}', [ChapterController::class, 'show'])->name('chapters.show');
Route::get('photos/{nasaId}', [PhotoController::class, 'show'])
    ->where('nasaId', '[^/]+')
    ->name('photos.show');

// Mission Log (CRUD) needs an account. The policy limits each user to their own entries.
Route::middleware(['auth'])->group(function () {
    Route::redirect('dashboard', '/mission-log')->name('dashboard');

    Route::resource('mission-log', MissionLogController::class)
        ->parameters(['mission-log' => 'missionLog'])
        ->only(['index', 'store', 'edit', 'update', 'destroy']);
});

require __DIR__.'/settings.php';
