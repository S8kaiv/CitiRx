<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ResearchFormEditorController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
})->name('welcome');

Route::view('/terms', 'legal.terms')->name('legal.terms');
Route::view('/privacy', 'legal.privacy')->name('legal.privacy');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::middleware(['auth', 'verified', 'research-editor'])
    ->prefix('research-forms')
    ->name('research-editor.')
    ->group(function (): void {
        Route::get('/', [ResearchFormEditorController::class, 'index'])->name('index');
        Route::post('/', [ResearchFormEditorController::class, 'store'])->name('store');
        Route::get('/{version}/edit', [ResearchFormEditorController::class, 'edit'])->whereUuid('version')->name('edit');
        Route::put('/{version}', [ResearchFormEditorController::class, 'save'])->whereUuid('version')->name('save');
        Route::post('/{version}/submit', [ResearchFormEditorController::class, 'submit'])->whereUuid('version')->name('submit');
        Route::post('/{version}/copy', [ResearchFormEditorController::class, 'copy'])->whereUuid('version')->name('copy');
    });

Route::middleware('auth')->group(function (): void {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__.'/student.php';
require __DIR__.'/content.php';
require __DIR__.'/faculty.php';
require __DIR__.'/admin.php';
require __DIR__.'/auth.php';
