<?php

use App\Http\Controllers\Content\MicroPearlImportController;
use App\Http\Controllers\Content\MicroPearlManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'pearl-editor'])
    ->prefix('content/pearls')
    ->name('content.pearls.')
    ->group(function (): void {
        Route::get('/', [MicroPearlManagementController::class, 'index'])->name('index');
        Route::get('/create', [MicroPearlManagementController::class, 'create'])->name('create');
        Route::post('/', [MicroPearlManagementController::class, 'store'])->name('store');
        Route::post('/bulk-publish', [MicroPearlManagementController::class, 'bulkPublish'])->name('bulk-publish');

        Route::prefix('imports')->name('imports.')->controller(MicroPearlImportController::class)->group(function (): void {
            Route::get('/create', 'create')->name('create');
            Route::get('/template', 'template')->name('template');
            Route::get('/workbook', 'workbook')->name('workbook');
            Route::post('/preview', 'preview')->middleware('throttle:10,1')->name('preview');
            Route::get('/{import}', 'show')->whereUuid('import')->name('show');
            Route::post('/{import}/commit', 'commit')->whereUuid('import')->name('commit');
            Route::delete('/{import}', 'destroy')->whereUuid('import')->name('destroy');
        });

        Route::get('/{pearl:pearl_id}/edit', [MicroPearlManagementController::class, 'edit'])->whereUuid('pearl')->name('edit');
        Route::put('/{pearl:pearl_id}', [MicroPearlManagementController::class, 'update'])->whereUuid('pearl')->name('update');
        Route::patch('/{pearl:pearl_id}/submit-review', [MicroPearlManagementController::class, 'submitReview'])->whereUuid('pearl')->name('submit-review');
        Route::patch('/{pearl:pearl_id}/return-draft', [MicroPearlManagementController::class, 'returnToDraft'])->whereUuid('pearl')->name('return-draft');
        Route::patch('/{pearl:pearl_id}/publish', [MicroPearlManagementController::class, 'publish'])->whereUuid('pearl')->name('publish');
        Route::patch('/{pearl:pearl_id}/retire', [MicroPearlManagementController::class, 'retire'])->whereUuid('pearl')->name('retire');
    });
