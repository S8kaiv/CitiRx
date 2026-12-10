<?php

use App\Http\Controllers\Admin\EnrolledStudentImportController;
use App\Http\Controllers\CohortClassCodeController;
use App\Http\Controllers\CohortWorkspaceController;
use App\Http\Controllers\Dean\ResearchFormReviewController;
use App\Http\Controllers\Dean\WorkspaceController;
use App\Http\Controllers\DiagnosticMakeupController;
use App\Http\Controllers\FacultyDashboardController;
use App\Http\Controllers\FacultyInterventionController;
use App\Http\Controllers\ItemAnalysisController;
use App\Http\Controllers\PracticeQuestionImportController;
use App\Http\Controllers\PracticeQuestionManagementController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'verified', 'faculty'])
    ->prefix('faculty')
    ->name('faculty.')
    ->group(function (): void {
        Route::get('/', [FacultyDashboardController::class, 'index'])->name('dashboard');
        Route::get('/students/{student}', [FacultyDashboardController::class, 'student'])
            ->whereUuid('student')
            ->name('students.show');
        Route::get('/cohorts', [CohortWorkspaceController::class, 'index'])->name('cohorts.index');
        Route::get('/cohorts/{cohort}', [CohortWorkspaceController::class, 'show'])->whereUuid('cohort')->name('cohorts.show');

        Route::get('/interventions', [FacultyInterventionController::class, 'index'])->name('interventions.index');
        Route::post('/interventions', [FacultyInterventionController::class, 'store'])->name('interventions.store');
        Route::patch('/interventions/{intervention}/complete', [FacultyInterventionController::class, 'complete'])
            ->whereUuid('intervention')
            ->name('interventions.complete');
        Route::patch('/cohorts/{cohort}/class-code/regenerate', [CohortClassCodeController::class, 'regenerate'])->whereUuid('cohort')->name('cohorts.class-code.regenerate');
        Route::patch('/cohorts/{cohort}/class-code/toggle', [CohortClassCodeController::class, 'toggle'])->whereUuid('cohort')->name('cohorts.class-code.toggle');
        Route::get('/reports/student-analysis', [FacultyDashboardController::class, 'exportStudentAnalysis'])
            ->name('reports.student-analysis');
        Route::get('/item-analysis', [ItemAnalysisController::class, 'index'])->name('item-analysis.index');
        Route::get('/item-analysis/export', [ItemAnalysisController::class, 'export'])->name('item-analysis.export');
    });

Route::middleware(['auth', 'verified', 'dean'])
    ->prefix('dean')
    ->name('dean.')
    ->group(function (): void {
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

        Route::get('/cohorts', [CohortWorkspaceController::class, 'index'])->name('cohorts.index');
        Route::get('/cohorts/create', [CohortWorkspaceController::class, 'create'])->name('cohorts.create');
        Route::post('/cohorts', [CohortWorkspaceController::class, 'store'])->name('cohorts.store');
        Route::get('/cohorts/assign-students', [CohortWorkspaceController::class, 'assignments'])->name('cohorts.assignments');
        Route::get('/reports/student-analysis', [WorkspaceController::class, 'exportStudentAnalysis'])
            ->name('reports.student-analysis');
        Route::post('/cohorts/assign-students', [CohortWorkspaceController::class, 'assign'])->name('cohorts.assign');
        Route::get('/cohorts/{cohort}', [CohortWorkspaceController::class, 'show'])->whereUuid('cohort')->name('cohorts.show');

        Route::get('/', [WorkspaceController::class, 'index'])->name('dashboard');
        Route::get('/students', [WorkspaceController::class, 'students'])->name('students.index');
        Route::get('/interventions', [WorkspaceController::class, 'interventions'])->name('interventions.index');
        Route::get('/students/{student}', [WorkspaceController::class, 'student'])->whereUuid('student')->name('students.show');
        Route::patch('/students/{student}/name', [WorkspaceController::class, 'updateName'])->whereUuid('student')->name('students.name');
        Route::post('/students/{student}/diagnostic-makeup', DiagnosticMakeupController::class)
            ->whereUuid('student')
            ->name('students.diagnostic-makeup.store');
        Route::post('/students/{student}/interventions', [WorkspaceController::class, 'assignIntervention'])
            ->whereUuid('student')
            ->name('students.interventions.store');
        Route::patch('/interventions/{intervention}/complete', [WorkspaceController::class, 'completeIntervention'])
            ->whereUuid('intervention')
            ->name('interventions.complete');
        Route::get('/name-requests', [WorkspaceController::class, 'names'])->name('names.index');
        Route::patch('/name-requests/{nameRequest}', [WorkspaceController::class, 'decideName'])->whereUuid('nameRequest')->name('names.decide');

        Route::get('/research-forms', [ResearchFormReviewController::class, 'index'])->name('research-forms.index');
        Route::get('/research-forms/{researchFormVersion}', [ResearchFormReviewController::class, 'show'])->whereUuid('researchFormVersion')->name('research-forms.show');
        Route::patch('/research-forms/{researchFormVersion}/approve', [ResearchFormReviewController::class, 'approve'])->whereUuid('researchFormVersion')->name('research-forms.approve');
        Route::patch('/research-forms/{researchFormVersion}/return', [ResearchFormReviewController::class, 'returnForRevision'])->whereUuid('researchFormVersion')->name('research-forms.return');
        Route::patch('/cohorts/{cohort}/class-code/regenerate', [CohortClassCodeController::class, 'regenerate'])->whereUuid('cohort')->name('cohorts.class-code.regenerate');
        Route::patch('/cohorts/{cohort}/class-code/toggle', [CohortClassCodeController::class, 'toggle'])->whereUuid('cohort')->name('cohorts.class-code.toggle');
        Route::patch('/cohorts/{cohort}/post-test-window', [CohortWorkspaceController::class, 'updatePostTestWindow'])
            ->whereUuid('cohort')
            ->name('cohorts.post-test-window');
        Route::prefix('roster')->name('roster.')->controller(EnrolledStudentImportController::class)->group(function (): void {
            Route::get('/', 'index')->name('index');
            Route::get('/template', 'template')->name('template');
            Route::post('/preview', 'preview')->middleware('throttle:10,1')->name('preview');
            Route::post('/commit', 'commit')->name('commit');
            Route::delete('/{enrolledStudent}', 'destroy')->whereUuid('enrolledStudent')->name('destroy');
        });
        Route::get('/item-analysis', [ItemAnalysisController::class, 'index'])->name('item-analysis.index');
        Route::get('/item-analysis/export', [ItemAnalysisController::class, 'export'])->name('item-analysis.export');
    });
