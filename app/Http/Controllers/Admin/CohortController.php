<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AdminActionRequest;
use App\Http\Requests\Admin\StoreCohortRequest;
use App\Http\Requests\Admin\UpdateCohortRequest;
use App\Http\Requests\Admin\UpdatePostTestWindowRequest;
use App\Models\AdminAuditLog;
use App\Models\AssessmentSession;
use App\Models\Cohort;
use App\Models\PilotControl;
use App\Models\User;
use App\Services\AdminCohortService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use LogicException;
use RuntimeException;

class CohortController extends Controller
{
    public function __construct(
        protected AdminCohortService $cohorts,
    ) {}

    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'academic_year' => ['nullable', 'string', 'max:32'],
            'status' => ['nullable', Rule::in(['active', 'archived', 'all'])],
            'window' => ['nullable', Rule::in(['open', 'scheduled', 'unscheduled', 'ended'])],
        ]);

        $filters = [
            'q' => trim((string) ($validated['q'] ?? '')),
            'academic_year' => trim((string) ($validated['academic_year'] ?? '')),
            'status' => $validated['status'] ?? 'active',
            'window' => $validated['window'] ?? '',
        ];

        $now = now();

        $query = Cohort::query()
            ->withCount([
                'students',
                'faculty',
            ]);

        if ($filters['status'] === 'active') {
            $query->whereNull('archived_at');
        } elseif ($filters['status'] === 'archived') {
            $query->whereNotNull('archived_at');
        }

        if ($filters['academic_year'] !== '') {
            $query->where('academic_year', $filters['academic_year']);
        }

        if ($filters['window'] !== '') {
            $query->whereNull('archived_at');

            match ($filters['window']) {
                'open' => $query
                    ->whereNotNull('post_test_opens_at')
                    ->whereNotNull('post_test_closes_at')
                    ->where('post_test_opens_at', '<=', $now)
                    ->where('post_test_closes_at', '>', $now),
                'scheduled' => $query
                    ->whereNotNull('post_test_opens_at')
                    ->whereNotNull('post_test_closes_at')
                    ->where('post_test_opens_at', '>', $now),
                'ended' => $query
                    ->whereNotNull('post_test_opens_at')
                    ->whereNotNull('post_test_closes_at')
                    ->where('post_test_closes_at', '<=', $now),
                'unscheduled' => $query->where(fn (Builder $q) => $q
                    ->whereNull('post_test_opens_at')
                    ->orWhereNull('post_test_closes_at')),
            };
        }

        if ($filters['q'] !== '') {
            $pattern = '%'.addcslashes($filters['q'], '\\%_').'%';

            $query->where(fn (Builder $q) => $q
                ->where('cohort_name', 'like', $pattern)
                ->orWhere('academic_year', 'like', $pattern));
        }

        $cohorts = $query
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderByDesc('academic_year')
            ->orderBy('cohort_name')
            ->paginate(10)
            ->withQueryString();

        $summaryRow = Cohort::query()
            ->selectRaw('SUM(CASE WHEN archived_at IS NULL THEN 1 ELSE 0 END) AS active')
            ->selectRaw('SUM(CASE WHEN archived_at IS NOT NULL THEN 1 ELSE 0 END) AS archived')
            ->selectRaw(
                'SUM(CASE WHEN archived_at IS NULL AND post_test_opens_at IS NOT NULL AND post_test_closes_at IS NOT NULL AND post_test_opens_at <= ? AND post_test_closes_at > ? THEN 1 ELSE 0 END) AS window_open',
                [$now, $now],
            )
            ->selectRaw(
                'SUM(CASE WHEN archived_at IS NULL AND post_test_opens_at IS NOT NULL AND post_test_closes_at IS NOT NULL AND post_test_opens_at > ? THEN 1 ELSE 0 END) AS window_scheduled',
                [$now],
            )
            ->first();

        return view('admin.cohorts.index', [
            'cohorts' => $cohorts,
            'filters' => $filters,
            'academicYears' => Cohort::query()
                ->select('academic_year')
                ->distinct()
                ->orderByDesc('academic_year')
                ->pluck('academic_year'),
            'summary' => [
                'active' => (int) ($summaryRow?->active ?? 0),
                'archived' => (int) ($summaryRow?->archived ?? 0),
                'window_open' => (int) ($summaryRow?->window_open ?? 0),
                'window_scheduled' => (int) ($summaryRow?->window_scheduled ?? 0),
            ],
        ]);
    }

    public function create(): View
    {
        return view('admin.cohorts.create');
    }

    public function store(
        StoreCohortRequest $request,
    ): RedirectResponse {
        $cohort = $this->cohorts->create(
            $request->user(),
            $request->validated(),
        );

        return redirect()
            ->route(
                'admin.cohorts.show',
                ['cohort' => $cohort],
            )
            ->with(
                'status',
                'Cohort created.',
            );
    }

    public function show(
        Request $request,
        Cohort $cohort,
    ): View {
        $filters = $request->validate(['q' => ['nullable', 'string', 'max:100']]);
        $rosterSearch = trim($filters['q'] ?? '');
        $pattern = '%'.addcslashes($rosterSearch, '\\%_').'%';

        $studentIds = User::query()
            ->select('user_id')
            ->where(
                'cohort_id',
                $cohort->cohort_id,
            )
            ->where('role', 'student');

        $diagnosticStarted = AssessmentSession::query()
            ->whereIn(
                'user_id',
                clone $studentIds,
            )
            ->where(
                'research_phase',
                'pre_test',
            )
            ->distinct()
            ->count('user_id');

        $diagnosticCompleted = AssessmentSession::query()
            ->whereIn(
                'user_id',
                clone $studentIds,
            )
            ->where(
                'research_phase',
                'pre_test',
            )
            ->whereNotNull('completed_at')
            ->distinct()
            ->count('user_id');

        $mockStarted = AssessmentSession::query()
            ->whereIn(
                'user_id',
                clone $studentIds,
            )
            ->where(
                'research_phase',
                'post_test',
            )
            ->distinct()
            ->count('user_id');

        $mockCompleted = AssessmentSession::query()
            ->whereIn(
                'user_id',
                clone $studentIds,
            )
            ->where(
                'research_phase',
                'post_test',
            )
            ->whereNotNull('completed_at')
            ->distinct()
            ->count('user_id');

        return view('admin.cohorts.show', [
            'cohort' => $cohort,

            'rosterSearch' => $rosterSearch,

            'collectionStarted' => PilotControl::query()
                ->whereNotNull('official_collection_started_at')
                ->exists(),

            'students' => $cohort->students()
                ->withExists([
                    'assessmentSessions as form_a_complete' => fn ($query) => $query
                        ->where('research_phase', 'pre_test')
                        ->whereNotNull('completed_at'),
                    'assessmentSessions as form_b_complete' => fn ($query) => $query
                        ->where('research_phase', 'post_test')
                        ->whereNotNull('completed_at'),
                ])
                ->when($rosterSearch !== '', fn ($query) => $query
                    ->whereAny(['first_name', 'last_name', 'email', 'student_id'], 'like', $pattern))
                ->orderBy('last_name')
                ->orderBy('first_name')
                ->orderBy('user_id')
                ->paginate(10)
                ->withQueryString(),

            'faculty' => $cohort
                ->faculty()
                ->orderBy('last_name')
                ->get(),

            'counts' => [
                'students' => $studentIds->count(),
                'diagnostic_started' => $diagnosticStarted,
                'diagnostic_completed' => $diagnosticCompleted,
                'mock_started' => $mockStarted,
                'mock_completed' => $mockCompleted,
            ],

            'recentAudits' => AdminAuditLog::query()
                ->where(
                    'target_type',
                    Cohort::class,
                )
                ->where(
                    'target_id',
                    $cohort->cohort_id,
                )
                ->with('admin')
                ->latest('log_id')
                ->limit(5)
                ->get(),
        ]);
    }

    public function edit(
        Cohort $cohort,
    ): View {
        return view(
            'admin.cohorts.edit',
            compact('cohort'),
        );
    }

    public function update(
        UpdateCohortRequest $request,
        Cohort $cohort,
    ): RedirectResponse {
        try {
            $changed = $this->cohorts->update(
                $request->user(),
                $cohort,
                $request->validated(),
            );
        } catch (LogicException $exception) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    $exception->getMessage(),
                );
        }

        return redirect()
            ->route(
                'admin.cohorts.show',
                ['cohort' => $cohort],
            )
            ->with(
                'status',
                $changed
                    ? 'Cohort updated.'
                    : 'No changes were required.',
            );
    }

    public function updatePostTestWindow(
        UpdatePostTestWindowRequest $request,
        Cohort $cohort,
    ): RedirectResponse {
        try {
            $this->cohorts->updatePostTestWindow(
                $request->user(),
                $cohort,
                $request->validated(),
                $request->validated('reason'),
            );
        } catch (
            LogicException
            |RuntimeException
            $exception
        ) {
            return back()
                ->withInput()
                ->with(
                    'error',
                    $exception->getMessage(),
                );
        }

        return back()->with(
            'status',
            $request->boolean('clear_window')
                ? 'Post-test schedule cleared.'
                : 'Post-test schedule updated.',
        );
    }

    public function archive(
        AdminActionRequest $request,
        Cohort $cohort,
    ): RedirectResponse {
        try {
            $this->cohorts->archive(
                $request->user(),
                $cohort,
                $request->validated('reason'),
            );
        } catch (LogicException $exception) {
            return back()->with(
                'error',
                $exception->getMessage(),
            );
        }

        return back()->with(
            'status',
            'Cohort archived. Existing assignments were preserved.',
        );
    }

    public function unarchive(
        AdminActionRequest $request,
        Cohort $cohort,
    ): RedirectResponse {
        try {
            $this->cohorts->unarchive(
                $request->user(),
                $cohort,
                $request->validated('reason'),
            );
        } catch (LogicException $exception) {
            return back()->with(
                'error',
                $exception->getMessage(),
            );
        }

        return back()->with(
            'status',
            'Cohort unarchived. Its post-test window was not reopened.',
        );
    }
}
