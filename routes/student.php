<?php

use App\Http\Controllers\BadgeController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CohortClassCodeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiagnosticController;
use App\Http\Controllers\FlashcardController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\MicroPearlController;
use App\Http\Controllers\MockBoardController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\ReadinessController;
use App\Http\Controllers\RxVaultController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'student'])->group(function (): void {
    Route::get('/dashboard/study-coach', [DashboardController::class, 'studyCoach'])->name('student.study-coach');
    Route::get('/readiness', [ReadinessController::class, 'show'])->name('readiness.show');
    Route::get('/badges', [BadgeController::class, 'index'])->name('badges.index');
    Route::get('/progress', [ProgressController::class, 'index'])->name('progress.index');
    Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');
    Route::post('/cohort/join', [CohortClassCodeController::class, 'join'])
        ->middleware('throttle:10,1')
        ->name('student.cohort.join');

    Route::prefix('flashcards')->name('flashcards.')->group(function (): void {
        Route::get('/', [FlashcardController::class, 'index'])->name('index');
        Route::get('/domains/{domain}', [FlashcardController::class, 'domain'])->whereNumber('domain')->name('domain');
        Route::get('/domains/{domain}/{competency}', [FlashcardController::class, 'subject'])
            ->whereNumber('domain')
            ->whereUuid('competency')
            ->scopeBindings()
            ->name('subject');
        Route::get('/{pearl}', [FlashcardController::class, 'show'])->where('pearl', '[A-Za-z0-9-]+')->name('show');
    });

    Route::prefix('diagnostic')->name('diagnostic.')->group(function (): void {
        Route::get('/', [DiagnosticController::class, 'intro'])->name('intro');
        Route::post('/start', [DiagnosticController::class, 'start'])->name('start');
        Route::get('/{session}/take', [DiagnosticController::class, 'take'])->name('take');
        Route::post('/{session}/answer', [DiagnosticController::class, 'saveAnswer'])->name('answer');
        Route::post('/{session}/submit', [DiagnosticController::class, 'submit'])->name('submit');
        Route::get('/{session}/results', [DiagnosticController::class, 'results'])->name('results');
    });

    Route::prefix('practice')->name('practice.')->group(function (): void {
        Route::get('/', [PracticeController::class, 'intro'])->name('intro');
        Route::post('/start', [PracticeController::class, 'start'])->name('start');
        Route::get('/{session}', [PracticeController::class, 'show'])->name('show');
        Route::post('/{session}/answer', [PracticeController::class, 'answer'])->name('answer');
        Route::post('/{session}/next', [PracticeController::class, 'next'])->name('next');
        Route::get('/{session}/summary', [PracticeController::class, 'summary'])->name('summary');
    });

    Route::prefix('vault')->name('vault.')->group(function (): void {
        Route::get('/', [RxVaultController::class, 'index'])->name('index');
        Route::post('/drill/{mode}', [RxVaultController::class, 'startDrill'])
            ->where('mode', 'mistakes|bookmarks')
            ->name('drill');
    });

    Route::prefix('bookmarks')->name('bookmarks.')->group(function (): void {
        Route::put('/questions/{question}', [BookmarkController::class, 'store'])->name('store');
        Route::delete('/questions/{question}', [BookmarkController::class, 'destroyQuestion'])->name('destroyQuestion');
        Route::patch('/{bookmark}/notes', [BookmarkController::class, 'updateNotes'])->name('updateNotes');
        Route::delete('/{bookmark}', [BookmarkController::class, 'destroy'])->name('destroy');
    });

    Route::prefix('mock-board')->name('mock-board.')->group(function (): void {
        Route::get('/', [MockBoardController::class, 'intro'])->name('intro');
        Route::post('/start', [MockBoardController::class, 'start'])->name('start');
        Route::get('/{session}', [MockBoardController::class, 'take'])->name('take');
        Route::patch('/{session}/questions/{question}/answer', [MockBoardController::class, 'answer'])->name('answer');
        Route::post('/{session}/submit', [MockBoardController::class, 'submit'])->name('submit');
        Route::get('/{session}/results', [MockBoardController::class, 'results'])->name('results');
    });
});

// Readable by any verified user (students, faculty, dean, admin).
Route::middleware(['auth', 'verified'])
    ->prefix('pearls')
    ->name('pearls.')
    ->group(function (): void {
        Route::get('/', [MicroPearlController::class, 'index'])->name('index');
        Route::get('/{pearl}', [MicroPearlController::class, 'show'])->where('pearl', '[A-Za-z0-9-]+')->name('show');
    });
