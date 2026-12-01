<?php

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\CohortController;
use App\Http\Controllers\Admin\PilotControlController;
use App\Http\Controllers\Admin\QuestionController;
use App\Http\Controllers\Admin\ResearchAnalyticsController;
use App\Http\Controllers\Admin\ResearchFormController;
use App\Http\Controllers\Admin\ResearchFormImportController;
use App\Http\Controllers\Admin\ResearchParticipantController;
use App\Http\Controllers\Admin\SystemHealthController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\BadgeController;
use App\Http\Controllers\BookmarkController;
use App\Http\Controllers\CohortWorkspaceController;
use App\Http\Controllers\Content\MicroPearlImportController;
use App\Http\Controllers\Content\MicroPearlManagementController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Dean\ResearchFormReviewController;
use App\Http\Controllers\Dean\WorkspaceController;
use App\Http\Controllers\DiagnosticController;
use App\Http\Controllers\DiagnosticMakeupController;
use App\Http\Controllers\FacultyDashboardController;
use App\Http\Controllers\FacultyInterventionController;
use App\Http\Controllers\FlashcardController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\MicroPearlController;
use App\Http\Controllers\MockBoardController;
use App\Http\Controllers\PracticeController;
use App\Http\Controllers\PracticeQuestionImportController;
use App\Http\Controllers\PracticeQuestionManagementController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ProgressController;
use App\Http\Controllers\ReadinessController;
use App\Http\Controllers\ResearchFormEditorController;
use App\Http\Controllers\RxVaultController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (Auth::check()) {
        return redirect()->route('dashboard');
    }

    return view('welcome');
})->name('welcome');

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::get('/dashboard/study-coach', [DashboardController::class, 'studyCoach'])
    ->middleware(['auth', 'verified', 'student'])
    ->name('student.study-coach');

Route::middleware(['auth', 'verified', 'student'])
    ->prefix('flashcards')
    ->name('flashcards.')
    ->group(function (): void {
        Route::get('/', [FlashcardController::class, 'index'])->name('index');

        Route::get('/domains/{domain}', [FlashcardController::class, 'domain'])
            ->whereNumber('domain')
            ->name('domain');

        Route::get('/domains/{domain}/{competency}', [FlashcardController::class, 'subject'])
            ->whereNumber('domain')
            ->whereUuid('competency')
            ->scopeBindings()
            ->name('subject');

        Route::get('/{pearl}', [FlashcardController::class, 'show'])
            ->where('pearl', '[A-Za-z0-9-]+')
            ->name('show');
    });

Route::middleware(['auth', 'verified', 'research-editor'])->prefix('research-forms')->name('research-editor.')->group(function (): void {
    Route::get('/', [ResearchFormEditorController::class, 'index'])->name('index');
    Route::post('/', [ResearchFormEditorController::class, 'store'])->name('store');
    Route::get('/{version}/edit', [ResearchFormEditorController::class, 'edit'])->whereUuid('version')->name('edit');
    Route::put('/{version}', [ResearchFormEditorController::class, 'save'])->whereUuid('version')->name('save');
    Route::post('/{version}/submit', [ResearchFormEditorController::class, 'submit'])->whereUuid('version')->name('submit');
    Route::post('/{version}/copy', [ResearchFormEditorController::class, 'copy'])->whereUuid('version')->name('copy');
});

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])
        ->name('profile.edit');

    Route::patch('/profile', [ProfileController::class, 'update'])
        ->name('profile.update');

    Route::delete('/profile', [ProfileController::class, 'destroy'])
        ->name('profile.destroy');
});

/*
|--------------------------------------------------------------------------
| Diagnostic Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'student',
])
    ->prefix('diagnostic')
    ->name('diagnostic.')
    ->group(function () {
        Route::get(
            '/',
            [DiagnosticController::class, 'intro']
        )->name('intro');

        Route::post(
            '/start',
            [DiagnosticController::class, 'start']
        )->name('start');

        Route::get(
            '/{session}/take',
            [DiagnosticController::class, 'take']
        )->name('take');

        Route::post(
            '/{session}/answer',
            [DiagnosticController::class, 'saveAnswer']
        )->name('answer');

        Route::post(
            '/{session}/submit',
            [DiagnosticController::class, 'submit']
        )->name('submit');

        Route::get(
            '/{session}/results',
            [DiagnosticController::class, 'results']
        )->name('results');
    });

/*
|--------------------------------------------------------------------------
| Readiness Route
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'student',
])
    ->get(
        '/readiness',
        [ReadinessController::class, 'show']
    )
    ->name('readiness.show');

/*
|--------------------------------------------------------------------------
| Practice Route
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'student',
])
    ->prefix('practice')
    ->name('practice.')
    ->group(function () {
        Route::get(
            '/',
            [
                PracticeController::class,
                'intro',
            ]
        )->name('intro');

        Route::post(
            '/start',
            [
                PracticeController::class,
                'start',
            ]
        )->name('start');

        Route::get(
            '/{session}',
            [
                PracticeController::class,
                'show',
            ]
        )->name('show');

        Route::post(
            '/{session}/answer',
            [
                PracticeController::class,
                'answer',
            ]
        )->name('answer');

        Route::post(
            '/{session}/next',
            [
                PracticeController::class,
                'next',
            ]
        )->name('next');

        Route::get(
            '/{session}/summary',
            [
                PracticeController::class,
                'summary',
            ]
        )->name('summary');
    });

/*
|--------------------------------------------------------------------------
| Badges Route
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'student',
])
    ->get(
        '/badges',
        [
            BadgeController::class,
            'index',
        ]
    )
    ->name('badges.index');

/*
|--------------------------------------------------------------------------
| RxVault Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'student',
])
    ->prefix('vault')
    ->name('vault.')
    ->group(function () {
        Route::get(
            '/',
            [
                RxVaultController::class,
                'index',
            ]
        )->name('index');

        Route::post(
            '/drill/{mode}',
            [
                RxVaultController::class,
                'startDrill',
            ]
        )
            ->where(
                'mode',
                'mistakes|bookmarks'
            )
            ->name('drill');
    });

/*
|--------------------------------------------------------------------------
| Bookmarks Actions (Storage & Updates)
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'student',
])
    ->prefix('bookmarks')
    ->name('bookmarks.')
    ->group(function () {
        Route::put(
            '/questions/{question}',
            [BookmarkController::class, 'store']
        )->name('store');

        Route::delete(
            '/questions/{question}',
            [BookmarkController::class, 'destroyQuestion']
        )->name('destroyQuestion');

        Route::patch(
            '/{bookmark}/notes',
            [BookmarkController::class, 'updateNotes']
        )->name('updateNotes');

        Route::delete(
            '/{bookmark}',
            [BookmarkController::class, 'destroy']
        )->name('destroy');
    });

/*
|--------------------------------------------------------------------------
| Progress Route
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'student',
])
    ->get(
        '/progress',
        [
            ProgressController::class,
            'index',
        ]
    )
    ->name('progress.index');

/*
|--------------------------------------------------------------------------
| Leaderboard Route
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'student',
])
    ->get(
        '/leaderboard',
        [
            LeaderboardController::class,
            'index',
        ],
    )
    ->name('leaderboard.index');

/*
|--------------------------------------------------------------------------
| Mock Board Route
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'student',
])
    ->prefix('mock-board')
    ->name('mock-board.')
    ->group(function () {
        Route::get(
            '/',
            [MockBoardController::class, 'intro'],
        )->name('intro');

        Route::post(
            '/start',
            [MockBoardController::class, 'start'],
        )->name('start');

        Route::get(
            '/{session}',
            [MockBoardController::class, 'take'],
        )->name('take');

        Route::patch(
            '/{session}/questions/{question}/answer',
            [MockBoardController::class, 'answer'],
        )->name('answer');

        Route::post(
            '/{session}/submit',
            [MockBoardController::class, 'submit'],
        )->name('submit');

        Route::get(
            '/{session}/results',
            [MockBoardController::class, 'results'],
        )->name('results');
    });

/*
|--------------------------------------------------------------------------
| Micro Pearls Library
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'pearl-editor',
])
    ->prefix('content/pearls')
    ->name('content.pearls.')
    ->group(function (): void {
        Route::get(
            '/',
            [
                MicroPearlManagementController::class,
                'index',
            ],
        )->name('index');

        Route::get(
            '/create',
            [
                MicroPearlManagementController::class,
                'create',
            ],
        )->name('create');

        Route::post(
            '/',
            [
                MicroPearlManagementController::class,
                'store',
            ],
        )->name('store');

        Route::post('/bulk-publish', [MicroPearlManagementController::class, 'bulkPublish'])
            ->name('bulk-publish');

        Route::get(
            '/imports/create',
            [
                MicroPearlImportController::class,
                'create',
            ],
        )->name('imports.create');

        Route::get(
            '/imports/template',
            [
                MicroPearlImportController::class,
                'template',
            ],
        )->name('imports.template');

        Route::get(
            '/imports/workbook',
            [
                MicroPearlImportController::class,
                'workbook',
            ],
        )->name('imports.workbook');

        Route::post(
            '/imports/preview',
            [
                MicroPearlImportController::class,
                'preview',
            ],
        )->name('imports.preview');

        Route::get(
            '/imports/{import}',
            [
                MicroPearlImportController::class,
                'show',
            ],
        )
            ->whereUuid('import')
            ->name('imports.show');

        Route::post(
            '/imports/{import}/commit',
            [
                MicroPearlImportController::class,
                'commit',
            ],
        )
            ->whereUuid('import')
            ->name('imports.commit');

        Route::delete(
            '/imports/{import}',
            [
                MicroPearlImportController::class,
                'destroy',
            ],
        )
            ->whereUuid('import')
            ->name('imports.destroy');

        Route::get(
            '/{pearl:pearl_id}/edit',
            [
                MicroPearlManagementController::class,
                'edit',
            ],
        )
            ->whereUuid('pearl')
            ->name('edit');

        Route::put(
            '/{pearl:pearl_id}',
            [
                MicroPearlManagementController::class,
                'update',
            ],
        )
            ->whereUuid('pearl')
            ->name('update');

        Route::patch(
            '/{pearl:pearl_id}/submit-review',
            [
                MicroPearlManagementController::class,
                'submitReview',
            ],
        )
            ->whereUuid('pearl')
            ->name('submit-review');

        Route::patch(
            '/{pearl:pearl_id}/return-draft',
            [
                MicroPearlManagementController::class,
                'returnToDraft',
            ],
        )
            ->whereUuid('pearl')
            ->name('return-draft');

        Route::patch(
            '/{pearl:pearl_id}/publish',
            [
                MicroPearlManagementController::class,
                'publish',
            ],
        )
            ->whereUuid('pearl')
            ->name('publish');

        Route::patch(
            '/{pearl:pearl_id}/retire',
            [
                MicroPearlManagementController::class,
                'retire',
            ],
        )
            ->whereUuid('pearl')
            ->name('retire');
    });

Route::middleware([
    'auth',
    'verified',
])
    ->prefix('pearls')
    ->name('pearls.')
    ->group(function (): void {
        Route::get(
            '/',
            [
                MicroPearlController::class,
                'index',
            ]
        )->name('index');

        Route::get(
            '/{pearl}',
            [
                MicroPearlController::class,
                'show',
            ]
        )
            ->where(
                'pearl',
                '[A-Za-z0-9-]+'
            )
            ->name('show');
    });

/*
|--------------------------------------------------------------------------
| Faculty Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'faculty',
])
    ->prefix('faculty')
    ->name('faculty.')
    ->group(function (): void {
        Route::get('/cohorts', [CohortWorkspaceController::class, 'index'])->name('cohorts.index');
        Route::get('/cohorts/{cohort}', [CohortWorkspaceController::class, 'show'])->whereUuid('cohort')->name('cohorts.show');

        Route::get(
            '/',
            [
                FacultyDashboardController::class,
                'index',
            ],
        )->name(
            'dashboard',
        );

        Route::get(
            '/interventions',
            [
                FacultyInterventionController::class,
                'index',
            ],
        )->name(
            'interventions.index',
        );

        Route::post(
            '/interventions',
            [
                FacultyInterventionController::class,
                'store',
            ],
        )->name(
            'interventions.store',
        );

        Route::patch(
            '/interventions/{intervention}/complete',
            [
                FacultyInterventionController::class,
                'complete',
            ],
        )->whereUuid(
            'intervention',
        )->name(
            'interventions.complete',
        );
    });

Route::middleware(['auth', 'verified', 'dean'])
    ->prefix('dean')
    ->name('dean.')
    ->group(function (): void {
        Route::prefix('practice-questions/imports')->name('practice-questions.imports.')->controller(PracticeQuestionImportController::class)->group(function (): void {
            Route::get('/', 'create')->name('create');
            Route::get('/template', 'template')->name('template');
            Route::post('/preview', 'preview')->middleware('throttle:10,1')->name('preview');
            Route::get('/{import}', 'show')->whereUuid('import')->name('show');
            Route::post('/{import}/commit', 'commit')->whereUuid('import')->name('commit');
        });

        Route::resource('practice-questions', PracticeQuestionManagementController::class)
            ->only(['index', 'create', 'store', 'show'])->parameters(['practice-questions' => 'question']);

        Route::get('/cohorts', [CohortWorkspaceController::class, 'index'])->name('cohorts.index');
        Route::get('/cohorts/create', [CohortWorkspaceController::class, 'create'])->name('cohorts.create');
        Route::post('/cohorts', [CohortWorkspaceController::class, 'store'])->name('cohorts.store');
        Route::get('/cohorts/assign-students', [CohortWorkspaceController::class, 'assignments'])->name('cohorts.assignments');
        Route::post('/cohorts/assign-students', [CohortWorkspaceController::class, 'assign'])->name('cohorts.assign');
        Route::get('/cohorts/{cohort}', [CohortWorkspaceController::class, 'show'])->whereUuid('cohort')->name('cohorts.show');

        Route::get('/', [WorkspaceController::class, 'index'])->name('dashboard');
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
        Route::get('/research-forms', [ResearchFormReviewController::class, 'index'])
            ->name('research-forms.index');

        Route::get('/research-forms/{researchFormVersion}', [ResearchFormReviewController::class, 'show'])
            ->whereUuid('researchFormVersion')
            ->name('research-forms.show');

        Route::patch('/research-forms/{researchFormVersion}/approve', [ResearchFormReviewController::class, 'approve'])
            ->whereUuid('researchFormVersion')
            ->name('research-forms.approve');

        Route::patch('/research-forms/{researchFormVersion}/return', [ResearchFormReviewController::class, 'returnForRevision'])
            ->whereUuid('researchFormVersion')
            ->name('research-forms.return');
    });

/*
|--------------------------------------------------------------------------
| Administrator Routes
|--------------------------------------------------------------------------
*/

Route::middleware([
    'auth',
    'verified',
    'admin',
])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {
        Route::prefix('practice-questions/imports')->name('practice-questions.imports.')->controller(PracticeQuestionImportController::class)->group(function (): void {
            Route::get('/', 'create')->name('create');
            Route::get('/template', 'template')->name('template');
            Route::post('/preview', 'preview')->middleware('throttle:10,1')->name('preview');
            Route::get('/{import}', 'show')->whereUuid('import')->name('show');
            Route::post('/{import}/commit', 'commit')->whereUuid('import')->name('commit');
        });

        Route::resource('practice-questions', PracticeQuestionManagementController::class)
            ->only(['index', 'create', 'store', 'show'])->parameters(['practice-questions' => 'question']);

        Route::get(
            '/research-forms',
            [
                ResearchFormController::class,
                'index',
            ],
        )->name(
            'research-forms.index',
        );

        Route::post(
            '/research-forms/versions/{researchFormVersion}/copy',
            [
                ResearchFormController::class,
                'copy',
            ],
        )
            ->whereUuid('researchFormVersion')
            ->name('research-forms.versions.copy');

        Route::patch(
            '/research-forms/versions/{researchFormVersion}/submit-review',
            [
                ResearchFormController::class,
                'submitReview',
            ],
        )
            ->whereUuid('researchFormVersion')
            ->name(
                'research-forms.versions.submit-review',
            );

        Route::patch(
            '/research-forms/versions/{researchFormVersion}/publish',
            [
                ResearchFormController::class,
                'publish',
            ],
        )
            ->whereUuid('researchFormVersion')
            ->name(
                'research-forms.versions.publish',
            );

        Route::get(
            '/research-forms/imports',
            [
                ResearchFormImportController::class,
                'index',
            ],
        )->name(
            'research-form-imports.index',
        );

        Route::get(
            '/research-forms/imports/form-b-template',
            [ResearchFormImportController::class, 'formBTemplate'],
        )->name('research-form-imports.form-b-template');

        Route::post(
            '/research-forms/imports/preview',
            [
                ResearchFormImportController::class,
                'preview',
            ],
        )->name(
            'research-form-imports.preview',
        );

        Route::post(
            '/research-forms/imports/{researchFormImport}/commit',
            [
                ResearchFormImportController::class,
                'commit',
            ],
        )
            ->whereUuid('researchFormImport')
            ->name(
                'research-form-imports.commit',
            );

        Route::delete(
            '/research-forms/imports/{researchFormImport}',
            [
                ResearchFormImportController::class,
                'destroy',
            ],
        )
            ->whereUuid('researchFormImport')
            ->name(
                'research-form-imports.destroy',
            );

        Route::get(
            '/research-analytics',
            [
                ResearchAnalyticsController::class,
                'index',
            ],
        )->name(
            'research-analytics.index',
        );

        Route::get(
            '/pilot',
            [
                PilotControlController::class,
                'index',
            ],
        )->name('pilot.index');

        Route::patch(
            '/pilot/settings',
            [
                PilotControlController::class,
                'update',
            ],
        )->name('pilot.update');

        Route::get(
            '/system-health',
            [SystemHealthController::class, 'index'],
        )->name('system-health.index');

        Route::view(
            '/ui-style-guide',
            'admin.style-guide',
        )->name('style-guide');

        /*
        |--------------------------------------------------------------------------
        | Administrator Question Bank
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/questions',
            [
                QuestionController::class,
                'index',
            ],
        )->name(
            'questions.index',
        );

        Route::get(
            '/questions/{question}',
            [
                QuestionController::class,
                'show',
            ],
        )->name(
            'questions.show',
        );

        Route::get(
            '/questions/{question}/edit',
            [
                QuestionController::class,
                'edit',
            ],
        )->name(
            'questions.edit',
        );

        Route::put(
            '/questions/{question}',
            [
                QuestionController::class,
                'update',
            ],
        )->name(
            'questions.update',
        );

        Route::patch(
            '/questions/{question}/status',
            [
                QuestionController::class,
                'updateStatus',
            ],
        )->name(
            'questions.status',
        );

        /*
        |--------------------------------------------------------------------------
        | Administrator User Management
        |--------------------------------------------------------------------------
        */

        Route::post('/users/assign-cohort', [UserController::class, 'assignCohort'])->name('users.assign-cohort');

        Route::get(
            '/users',
            [UserController::class, 'index'],
        )->name('users.index');

        Route::get(
            '/users/{userId}/edit',
            [UserController::class, 'edit'],
        )
            ->whereUuid('userId')
            ->name('users.edit');

        Route::post('/users/{student}/diagnostic-makeup', DiagnosticMakeupController::class)
            ->whereUuid('student')
            ->name('users.diagnostic-makeup.store');

        Route::post('/users/{userId}/verify-email', [UserController::class, 'verifyEmail'])
            ->whereUuid('userId')
            ->name('users.verify-email');

        Route::put(
            '/users/{userId}',
            [UserController::class, 'update'],
        )
            ->whereUuid('userId')
            ->name('users.update');

        Route::delete(
            '/users/{userId}',
            [UserController::class, 'destroy'],
        )
            ->whereUuid('userId')
            ->name('users.destroy');

        Route::patch(
            '/users/{userId}/restore',
            [UserController::class, 'restore'],
        )
            ->whereUuid('userId')
            ->name('users.restore');

        /*
        |--------------------------------------------------------------------------
        | Administrator Cohort Management
        |--------------------------------------------------------------------------
        */

        Route::resource(
            'cohorts',
            CohortController::class,
        )->except([
            'destroy',
        ]);

        Route::patch(
            '/cohorts/{cohort}/post-test-window',
            [
                CohortController::class,
                'updatePostTestWindow',
            ],
        )->name('cohorts.post-test-window');

        Route::patch(
            '/cohorts/{cohort}/archive',
            [CohortController::class, 'archive'],
        )->name('cohorts.archive');

        Route::patch(
            '/cohorts/{cohort}/unarchive',
            [CohortController::class, 'unarchive'],
        )->name('cohorts.unarchive');

        /*
        |--------------------------------------------------------------------------
        | Administrator Audit History
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/audit-logs/export',
            [AuditLogController::class, 'export'],
        )->name('audit-logs.export');

        Route::get(
            '/audit-logs',
            [AuditLogController::class, 'index'],
        )->name('audit-logs.index');

        /*
        |--------------------------------------------------------------------------
        | Administrator Research Participants
        |--------------------------------------------------------------------------
        */

        Route::get(
            '/research-participants',
            [
                ResearchParticipantController::class,
                'index',
            ],
        )->name('research-participants.index');

        Route::patch(
            '/research-participants/cohorts/{cohort}/include',
            [ResearchParticipantController::class, 'bulkInclude'],
        )->whereUuid('cohort')->name('research-participants.bulk-include');

        Route::get(
            '/research-participants/{userId}/edit',
            [
                ResearchParticipantController::class,
                'edit',
            ],
        )
            ->whereUuid('userId')
            ->name('research-participants.edit');

        Route::patch(
            '/research-participants/{userId}',
            [
                ResearchParticipantController::class,
                'update',
            ],
        )
            ->whereUuid('userId')
            ->name('research-participants.update');
    });

require __DIR__.'/auth.php';
