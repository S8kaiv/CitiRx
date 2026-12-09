<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CohortController;
use App\Http\Controllers\Admin\EnrolledStudentImportController;
use App\Http\Controllers\Admin\PilotControlController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\ResearchAnalyticsController;
use App\Http\Controllers\Admin\ResearchFormController;
use App\Http\Controllers\Admin\ResearchFormImportController;
use App\Http\Controllers\Admin\ResearchParticipantController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\CohortClassCodeController;
use App\Http\Controllers\DiagnosticMakeupController;
use App\Http\Controllers\PracticeQuestionImportController;
use App\Http\Controllers\PracticeQuestionManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        // Practice Questions
        Route::prefix('practice-questions/imports')->name('practice-questions.imports.')->controller(PracticeQuestionImportController::class)->group(function (): void {
            Route::get('/', 'create')->name('create');
            Route::get('/template', 'template')->name('template');
            Route::get('/workbook', 'workbook')->name('workbook');
            Route::post('/preview', 'preview')->middleware('throttle:10,1')->name('preview');
            Route::get('/{import}', 'show')->whereUuid('import')->name('show');
            Route::post('/{import}/commit', 'commit')->whereUuid('import')->name('commit');
        });

        Route::resource('practice-questions', PracticeQuestionManagementController::class)
            ->only(['index', 'create', 'store', 'show'])
            ->parameters(['practice-questions' => 'question']);

        // Research Forms & Imports
        Route::get('/research-forms', [ResearchFormController::class, 'index'])->name('research-forms.index');
        Route::post('/research-forms/versions/{researchFormVersion}/copy', [ResearchFormController::class, 'copy'])->whereUuid('researchFormVersion')->name('research-forms.versions.copy');
        Route::patch('/research-forms/versions/{researchFormVersion}/submit-review', [ResearchFormController::class, 'submitReview'])->whereUuid('researchFormVersion')->name('research-forms.versions.submit-review');
        Route::patch('/research-forms/versions/{researchFormVersion}/publish', [ResearchFormController::class, 'publish'])->whereUuid('researchFormVersion')->name('research-forms.versions.publish');

        Route::get('/research-forms/imports', [ResearchFormImportController::class, 'index'])->name('research-form-imports.index');
        Route::get('/research-forms/imports/form-b-template', [ResearchFormImportController::class, 'formBTemplate'])->name('research-form-imports.form-b-template');
        Route::post('/research-forms/imports/preview', [ResearchFormImportController::class, 'preview'])->name('research-form-imports.preview');
        Route::post('/research-forms/imports/{researchFormImport}/commit', [ResearchFormImportController::class, 'commit'])->whereUuid('researchFormImport')->name('research-form-imports.commit');
        Route::delete('/research-forms/imports/{researchFormImport}', [ResearchFormImportController::class, 'destroy'])->whereUuid('researchFormImport')->name('research-form-imports.destroy');

        // Research Analytics, Pilot, System Health
        Route::get('/research-analytics', [ResearchAnalyticsController::class, 'index'])->name('research-analytics.index');
        Route::get('/research-analytics/export', [ResearchAnalyticsController::class, 'export'])->name('research-analytics.export');
        Route::get('/pilot', [PilotControlController::class, 'index'])->name('pilot.index');
        Route::patch('/pilot/settings', [PilotControlController::class, 'update'])->name('pilot.update');
        Route::get('/system-health', [SystemHealthController::class, 'index'])->name('system-health.index');
        Route::view('/ui-style-guide', 'admin.style-guide')->name('style-guide');

        // Question Bank
        Route::get('/questions', [QuestionController::class, 'index'])->name('questions.index');
        Route::get('/questions/{question}', [QuestionController::class, 'show'])->name('questions.show');
        Route::get('/questions/{question}/edit', [QuestionController::class, 'edit'])->name('questions.edit');
        Route::put('/questions/{question}', [QuestionController::class, 'update'])->name('questions.update');
        Route::patch('/questions/{question}/status', [QuestionController::class, 'updateStatus'])->name('questions.status');

        // User Management
        Route::post('/users/assign-cohort', [UserController::class, 'assignCohort'])->name('users.assign-cohort');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::get('/users/{userId}/edit', [UserController::class, 'edit'])->whereUuid('userId')->name('users.edit');
        Route::post('/users/{student}/diagnostic-makeup', DiagnosticMakeupController::class)->whereUuid('student')->name('users.diagnostic-makeup.store');
        Route::post('/users/{userId}/verify-email', [UserController::class, 'verifyEmail'])->whereUuid('userId')->name('users.verify-email');
        Route::put('/users/{userId}', [UserController::class, 'update'])->whereUuid('userId')->name('users.update');
        Route::delete('/users/{userId}', [UserController::class, 'destroy'])->whereUuid('userId')->name('users.destroy');
        Route::patch('/users/{userId}/restore', [UserController::class, 'restore'])->whereUuid('userId')->name('users.restore');
        Route::get('/users/roster', [EnrolledStudentImportController::class, 'index'])->name('users.roster.index');
        Route::get('/users/roster/template', [EnrolledStudentImportController::class, 'template'])->name('users.roster.template');
        Route::post('/users/roster/preview', [EnrolledStudentImportController::class, 'preview'])->middleware('throttle:10,1')->name('users.roster.preview');
        Route::post('/users/roster/commit', [EnrolledStudentImportController::class, 'commit'])->name('users.roster.commit');
        Route::delete('/users/roster/{enrolledStudent}', [EnrolledStudentImportController::class, 'destroy'])->whereUuid('enrolledStudent')->name('users.roster.destroy');

        // Cohort Management
        Route::resource('cohorts', CohortController::class)->except(['destroy']);
        Route::patch('/cohorts/{cohort}/post-test-window', [CohortController::class, 'updatePostTestWindow'])->name('cohorts.post-test-window');
        Route::patch('/cohorts/{cohort}/archive', [CohortController::class, 'archive'])->name('cohorts.archive');
        Route::patch('/cohorts/{cohort}/unarchive', [CohortController::class, 'unarchive'])->name('cohorts.unarchive');
        Route::patch('/cohorts/{cohort}/class-code/regenerate', [CohortClassCodeController::class, 'regenerate'])->name('cohorts.class-code.regenerate');
        Route::patch('/cohorts/{cohort}/class-code/toggle', [CohortClassCodeController::class, 'toggle'])->name('cohorts.class-code.toggle');

        // Audit History
        Route::get('/audit-logs/export', [AuditLogController::class, 'export'])->name('audit-logs.export');
        Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index');

        // Research Participants
        Route::get('/research-participants', [ResearchParticipantController::class, 'index'])->name('research-participants.index');
        Route::patch('/research-participants/cohorts/{cohort}/include', [ResearchParticipantController::class, 'bulkInclude'])->whereUuid('cohort')->name('research-participants.bulk-include');
        Route::get('/research-participants/{userId}/edit', [ResearchParticipantController::class, 'edit'])->whereUuid('userId')->name('research-participants.edit');
        Route::patch('/research-participants/{userId}', [ResearchParticipantController::class, 'update'])->whereUuid('userId')->name('research-participants.update');
    });
