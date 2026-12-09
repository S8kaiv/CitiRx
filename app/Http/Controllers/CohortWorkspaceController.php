<?php

namespace App\Http\Controllers;

use App\Http\Requests\Dean\AssignCohortRequest;
use App\Http\Requests\Dean\StoreCohortRequest;
use App\Http\Requests\Dean\UpdatePostTestWindowRequest;
use App\Models\Cohort;
use App\Models\User;
use App\Services\AdminCohortService;
use App\Services\AdminUserService;
use App\Services\ReadinessService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use LogicException;
use RuntimeException;

class CohortWorkspaceController extends Controller
{
    public function create(): View
    {
        return view('cohorts.create');
    }

    public function store(StoreCohortRequest $request, AdminCohortService $cohorts): RedirectResponse
    {
        $cohort = $cohorts->create($request->user(), $request->validated());

        return redirect()->route('dean.cohorts.show', $cohort)->with('status', 'Cohort created.');
    }

    public function assignments(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'cohort_id' => ['nullable', 'uuid'],
        ]);
        $search = trim($filters['q'] ?? '');

        return view('cohorts.assign-students', [
            'students' => User::query()->where('role', 'student')->with('cohort')
                ->withExists(['assessmentSessions as research_locked' => fn (Builder $query) => $query->whereIn('research_phase', ['pre_test', 'post_test'])])
                ->when($search !== '', function (Builder $query) use ($search): void {
                    $term = '%'.addcslashes($search, '\\%_').'%';
                    $query->where(fn (Builder $query) => $query->where('first_name', 'like', $term)
                        ->orWhere('middle_name', 'like', $term)->orWhere('last_name', 'like', $term)
                        ->orWhere('student_id', 'like', $term));
                })
                ->orderBy('last_name')->orderBy('first_name')->orderBy('user_id')
                ->paginate(25)->withQueryString(),
            'cohorts' => Cohort::query()->active()->orderBy('cohort_name')->get(),
            'search' => $search,
            'selectedCohortId' => $filters['cohort_id'] ?? null,
        ]);
    }

    public function assign(AssignCohortRequest $request, AdminUserService $users): RedirectResponse
    {
        $data = $request->validated();
        $count = $users->assignCohort($request->user(), $data['student_ids'], $data['cohort_id'], $data['original_cohorts']);

        return back()->with('status', "{$count} students moved to the selected cohort.");
    }

    public function updatePostTestWindow(
        UpdatePostTestWindowRequest $request,
        Cohort $cohort,
        AdminCohortService $cohorts,
    ): RedirectResponse {
        try {
            $cohorts->updatePostTestWindow(
                $request->user(),
                $cohort,
                $request->validated(),
                $request->validated('reason'),
            );
        } catch (LogicException|RuntimeException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return back()->with(
            'status',
            $request->boolean('clear_window')
                ? 'Post-test schedule cleared.'
                : 'Post-test schedule updated.',
        );
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        if ($user->role === 'faculty') {
            $cohort = $this->loadCohortWithCounts($user, $user->cohort_id);

            return view('cohorts.index', [
                'cohorts' => collect($cohort ? [$cohort] : []),
                'routePrefix' => 'faculty.cohorts',
                'search' => trim((string) $request->query('search', '')),
                'statusFilter' => 'all',
                'facultyHub' => $cohort ? $this->buildRosterPayload($request, $cohort) : null,
            ]);
        }

        $search = trim((string) $request->query('search', ''));
        $status = (string) $request->query('status', 'all');

        if (! in_array($status, ['all', 'active', 'archived'], true)) {
            $status = 'all';
        }

        $query = $this->visibleCohorts($user)
            ->withCount([
                'students',
                'faculty',
                'students as diagnostic_completed_count' => fn (Builder $q) => $q->where('is_diagnostic_completed', true),
            ])
            ->when(
                $search !== '',
                function (Builder $q) use ($search): void {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $q->where(fn (Builder $sub) => $sub
                        ->where('cohort_name', 'like', $like)
                        ->orWhere('academic_year', 'like', $like));
                },
            )
            ->when($status === 'active', fn (Builder $q) => $q->whereNull('archived_at'))
            ->when($status === 'archived', fn (Builder $q) => $q->whereNotNull('archived_at'))
            ->orderByRaw('archived_at IS NOT NULL')
            ->orderBy('cohort_name');

        return view('cohorts.index', [
            'cohorts' => $query->paginate(6)->withQueryString(),
            'routePrefix' => 'dean.cohorts',
            'search' => $search,
            'statusFilter' => $status,
            'facultyHub' => null,
            'deanSummary' => [
                'active_cohorts' => Cohort::query()->whereNull('archived_at')->count(),
                'archived_cohorts' => Cohort::query()->whereNotNull('archived_at')->count(),
                'assigned_students' => User::query()->where('role', 'student')->whereNotNull('cohort_id')->count(),
                'unassigned_students' => User::query()->where('role', 'student')->whereNull('cohort_id')->count(),
            ],
        ]);
    }

    public function show(Request $request, Cohort $cohort): View
    {
        $cohort = $this->loadCohortWithCounts($request->user(), $cohort->cohort_id);
        abort_if($cohort === null, 404);

        $payload = $this->buildRosterPayload($request, $cohort);

        return view('cohorts.show', [
            'cohort' => $cohort,
            'students' => $payload['students'],
            'faculty' => $payload['faculty'],
            'routePrefix' => $request->user()->role.'.cohorts',
            'search' => $payload['search'],
            'studentFilter' => $payload['studentFilter'],
        ]);
    }

    private function loadCohortWithCounts(User $user, ?string $cohortId): ?Cohort
    {
        if ($cohortId === null) {
            return null;
        }

        $atRiskThreshold = ReadinessService::BAND_THRESHOLDS['developing'];

        return $this->visibleCohorts($user)
            ->whereKey($cohortId)
            ->withCount([
                'students',
                'faculty',
                'students as diagnostic_completed_count' => fn (Builder $query) => $query->where('is_diagnostic_completed', true),
                'students as at_risk_count' => fn (Builder $query) => $query
                    ->where('is_diagnostic_completed', true)
                    ->whereNotNull('predicted_readiness_pct')
                    ->where('predicted_readiness_pct', '<', $atRiskThreshold),
            ])
            ->first();
    }

    private function buildRosterPayload(Request $request, Cohort $cohort): array
    {
        $user = $request->user();
        $isFaculty = $user->role === 'faculty';
        $atRiskThreshold = ReadinessService::BAND_THRESHOLDS['developing'];

        $search = trim((string) $request->query('search', ''));
        $filter = (string) $request->query('filter', 'all');

        $allowedFilters = $isFaculty
            ? ['all', 'diagnostic_done', 'diagnostic_pending', 'at_risk', 'open_support']
            : ['all', 'diagnostic_done', 'diagnostic_pending', 'at_risk'];

        if (! in_array($filter, $allowedFilters, true)) {
            $filter = 'all';
        }

        $openSupportStudentCount = $isFaculty
            ? $cohort->students()
                ->whereHas('facultyInterventionsReceived', fn (Builder $q) => $q
                    ->where('faculty_id', $user->user_id)
                    ->where('is_completed', false))
                ->count()
            : 0;

        $students = $cohort->students()
            ->when(
                $isFaculty,
                fn (Builder $query) => $query->withCount([
                    'facultyInterventionsReceived as open_interventions_count' => fn (Builder $q) => $q
                        ->where('faculty_id', $user->user_id)
                        ->where('is_completed', false),
                ]),
            )
            ->when(
                $search !== '',
                function (Builder $query) use ($search): void {
                    $like = '%'.addcslashes($search, '%_\\').'%';
                    $query->where(fn (Builder $sub) => $sub
                        ->where('first_name', 'like', $like)
                        ->orWhere('middle_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('student_id', 'like', $like));
                },
            )
            ->when(
                $filter === 'diagnostic_done',
                fn (Builder $query) => $query->where('is_diagnostic_completed', true),
            )
            ->when(
                $filter === 'diagnostic_pending',
                fn (Builder $query) => $query->where('is_diagnostic_completed', false),
            )
            ->when(
                $filter === 'at_risk',
                fn (Builder $query) => $query
                    ->where('is_diagnostic_completed', true)
                    ->whereNotNull('predicted_readiness_pct')
                    ->where('predicted_readiness_pct', '<', $atRiskThreshold),
            )
            ->when(
                $isFaculty && $filter === 'open_support',
                fn (Builder $query) => $query->whereHas('facultyInterventionsReceived', fn (Builder $q) => $q
                    ->where('faculty_id', $user->user_id)
                    ->where('is_completed', false)),
            )
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        return [
            'students' => $students,
            'faculty' => $cohort->faculty()->orderBy('last_name')->orderBy('first_name')->get(),
            'search' => $search,
            'studentFilter' => $filter,
            'openSupportStudentCount' => $openSupportStudentCount,
        ];
    }

    private function visibleCohorts(User $user): Builder
    {
        abort_unless(in_array($user->role, ['dean', 'faculty'], true), 403);

        return Cohort::query()->when(
            $user->role === 'faculty',
            fn (Builder $query) => $query->where('cohort_id', $user->cohort_id),
        );
    }
}
