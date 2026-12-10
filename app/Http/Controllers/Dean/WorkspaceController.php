<?php

namespace App\Http\Controllers\Dean;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterUserRequest;
use App\Models\Cohort;
use App\Models\FacultyIntervention;
use App\Models\ResearchFormVersion;
use App\Models\StudentNameRequest;
use App\Models\User;
use App\Services\DeanStudentReportExporter;
use App\Services\FacultyDashboardService;
use App\Services\FacultyInterventionService;
use App\Services\ReadinessService;
use App\Services\StudentNameService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class WorkspaceController extends Controller
{
    public function index(Request $request, FacultyDashboardService $facultyDashboard): View
    {
        $filters = $request->validate([
            'cohort_id' => ['nullable', 'uuid', 'exists:cohorts,cohort_id'],
        ]);

        $cohortId = $filters['cohort_id'] ?? null;
        $cohorts = Cohort::query()->orderBy('cohort_name')->get();

        $assignTargets = User::query()
            ->where('role', 'student')
            ->with('cohort:cohort_id,cohort_name')
            ->when($cohortId, fn ($q) => $q->where('cohort_id', $cohortId))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['user_id', 'first_name', 'last_name', 'student_id', 'cohort_id']);

        $facultyByCohort = User::query()
            ->where('role', 'faculty')
            ->whereNotNull('cohort_id')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get(['user_id', 'first_name', 'last_name', 'cohort_id'])
            ->groupBy('cohort_id')
            ->map(fn (Collection $members) => $members->map(fn (User $m) => [
                'id' => (string) $m->user_id,
                'name' => trim($m->first_name.' '.$m->last_name),
            ])->values()->all())
            ->all();

        return view('dean.dashboard', [
            'cohorts' => $cohorts,
            'selectedCohortId' => $cohortId,
            'pendingNames' => StudentNameRequest::query()->where('status', 'pending')->count(),
            'pendingReviews' => ResearchFormVersion::query()->where('status', ResearchFormVersion::STATUS_IN_REVIEW)->count(),
            'totalStudents' => User::query()->where('role', 'student')->count(),
            'openInterventions' => FacultyIntervention::query()->where('is_completed', false)->count(),
            'completedInterventions' => FacultyIntervention::query()->where('is_completed', true)->count(),
            'domainMastery' => $this->subjectMastery($cohortId),
            'readinessBands' => $this->readinessBands($cohortId),
            'assignTargets' => $assignTargets,
            'facultyByCohort' => $facultyByCohort,
            'formOptions' => $facultyDashboard->formOptions(),
            'interventionTypes' => FacultyIntervention::TYPE_LABELS,
        ]);
    }

    public function students(Request $request): View
    {
        return $this->renderStudentsPage($request, $request->query('tab', 'assessments'));
    }

    public function names(Request $request): View
    {
        return $this->renderStudentsPage($request, 'names');
    }

    public function interventions(Request $request): View
    {
        $filters = $request->validate([
            'cohort_id' => ['nullable', 'uuid', 'exists:cohorts,cohort_id'],
            'status' => ['nullable', 'in:open,completed,all'],
        ]);

        $cohortId = $filters['cohort_id'] ?? null;
        $status = $filters['status'] ?? 'open';

        $interventions = FacultyIntervention::query()
            ->with(['targetUser.cohort', 'faculty', 'domain', 'competency'])
            ->when($cohortId, fn ($q) => $q->whereHas('targetUser', fn ($sub) => $sub->where('cohort_id', $cohortId)))
            ->when($status !== 'all', fn ($q) => $q->where('is_completed', $status === 'completed'))
            ->latest('assigned_at')
            ->paginate(10, ['*'], 'interventions_page')
            ->withQueryString();

        return view('dean.interventions', [
            'interventions' => $interventions,
            'cohorts' => Cohort::query()->orderBy('cohort_name')->get(),
            'selectedCohortId' => $cohortId,
            'status' => $status,
            'openCount' => FacultyIntervention::query()->where('is_completed', false)->count(),
            'completedCount' => FacultyIntervention::query()->where('is_completed', true)->count(),
        ]);
    }

    public function student(User $student, ReadinessService $readiness, FacultyDashboardService $facultyDashboard): View
    {
        abort_unless($student->role === 'student', 404);
        $breakdown = null;
        if ($student->is_diagnostic_completed && $student->knowledgeStates()->exists()) {
            try {
                $breakdown = $readiness->breakdown($student);
            } catch (RuntimeException $exception) {
                report($exception);
            }
        }

        $faculty = $student->cohort?->faculty()->orderBy('last_name')->orderBy('first_name')->get() ?? collect();
        $formOptions = $faculty->isNotEmpty() ? $facultyDashboard->formOptions() : collect();

        return view('dean.student', compact('student', 'breakdown', 'faculty', 'formOptions'));
    }

    public function assignIntervention(Request $request, User $student, FacultyInterventionService $interventions): RedirectResponse
    {
        abort_unless($student->role === 'student', 404);

        $data = $request->validate([
            'faculty_id' => ['required', 'uuid'],
            'intervention_type' => ['required', Rule::in(array_keys(FacultyIntervention::TYPE_LABELS))],
            'domain_id' => ['required', 'integer'],
            'competency_id' => ['nullable', 'uuid'],
            'custom_message' => ['nullable', 'string', 'max:1000'],
        ]);

        $interventions->assign(
            $request->user(),
            [...$data, 'target_user_id' => $student->user_id],
            $data['faculty_id'],
        );

        return redirect()->route('dean.interventions.index')
            ->with('status', 'Intervention assigned.');
    }

    public function completeIntervention(Request $request, string $intervention, FacultyInterventionService $interventions): RedirectResponse
    {
        $completed = $interventions->complete($request->user(), $intervention);

        return back()->with('status', $completed ? 'Intervention marked complete.' : 'Intervention was already completed.');
    }

    public function updateName(Request $request, User $student, StudentNameService $names): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:255', 'regex:'.RegisterUserRequest::NAME_REGEX],
            'middle_name' => ['nullable', 'string', 'max:255', 'regex:'.RegisterUserRequest::NAME_REGEX],
            'last_name' => ['required', 'string', 'max:255', 'regex:'.RegisterUserRequest::NAME_REGEX],
        ]);
        $names->edit($request->user(), $student, $data);

        return back()->with('status', 'Official student name updated.');
    }

    public function decideName(Request $request, StudentNameRequest $nameRequest, StudentNameService $names): RedirectResponse
    {
        $data = $request->validate([
            'decision' => ['required', 'in:approve,decline'],
            'decision_note' => ['required_if:decision,decline', 'nullable', 'string', 'max:1000'],
        ]);
        $names->decide($request->user(), $nameRequest, $data['decision'] === 'approve', $data['decision_note'] ?? null);

        return back()->with('status', 'Name request decision recorded.');
    }

    private function renderStudentsPage(Request $request, string $tab): View
    {
        $tab = in_array($tab, ['assessments', 'names'], true) ? $tab : 'assessments';
        $atRiskThreshold = ReadinessService::BAND_THRESHOLDS['developing'];

        $filters = $request->validate([
            'cohort_id' => ['nullable', 'uuid', 'exists:cohorts,cohort_id'],
            'q' => ['nullable', 'string', 'max:100'],
            'filter' => ['nullable', 'in:all,diagnostic_pending,at_risk,mock_board_done'],
            'status' => ['nullable', 'in:pending,approved,declined,superseded'],
        ]);

        $cohortId = $filters['cohort_id'] ?? null;
        $search = trim((string) ($filters['q'] ?? ''));
        $assessmentFilter = $filters['filter'] ?? 'all';
        $nameStatus = $filters['status'] ?? 'pending';

        $nameCounts = StudentNameRequest::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $baseStudents = User::query()
            ->where('role', 'student')
            ->when($cohortId, fn ($q) => $q->where('cohort_id', $cohortId));

        $summaryCounts = [
            'total' => (clone $baseStudents)->count(),
            'diagnostic_pending' => (clone $baseStudents)->where('is_diagnostic_completed', false)->count(),
            'at_risk' => (clone $baseStudents)
                ->where('is_diagnostic_completed', true)
                ->whereNotNull('predicted_readiness_pct')
                ->where('predicted_readiness_pct', '<', $atRiskThreshold)
                ->count(),
            'mock_board_done' => (clone $baseStudents)
                ->whereHas('assessmentSessions', fn ($q) => $q
                    ->where(['session_type' => 'mock_board', 'research_phase' => 'post_test'])
                    ->whereNotNull('completed_at'))
                ->count(),
        ];

        $students = null;
        $studentDomainMastery = [];
        $nameRequests = null;

        if ($tab === 'names') {
            $nameRequests = StudentNameRequest::query()
                ->with(['student.cohort', 'reviewer'])
                ->where('status', $nameStatus)
                ->latest()
                ->paginate(5)
                ->withQueryString();
        } else {
            $students = (clone $baseStudents)
                ->with([
                    'cohort',
                    'assessmentSessions' => fn ($q) => $q
                        ->where(fn ($sub) => $sub
                            ->where(['session_type' => 'diagnostic', 'research_phase' => 'pre_test'])
                            ->orWhere(['session_type' => 'mock_board', 'research_phase' => 'post_test']))
                        ->withCount(['responses as answered_items' => fn ($r) => $r->whereNotNull('selected_choice_id')])
                        ->orderByDesc('completed_at')
                        ->orderByDesc('started_at')
                        ->orderByDesc('session_id'),
                ])
                ->when($search !== '', function ($q) use ($search): void {
                    $like = '%'.addcslashes($search, '\\%_').'%';
                    $q->where(fn ($sub) => $sub
                        ->where('first_name', 'like', $like)
                        ->orWhere('last_name', 'like', $like)
                        ->orWhere('student_id', 'like', $like));
                })
                ->when($assessmentFilter === 'diagnostic_pending', fn ($q) => $q->where('is_diagnostic_completed', false))
                ->when($assessmentFilter === 'at_risk', fn ($q) => $q
                    ->where('is_diagnostic_completed', true)
                    ->whereNotNull('predicted_readiness_pct')
                    ->where('predicted_readiness_pct', '<', $atRiskThreshold))
                ->when($assessmentFilter === 'mock_board_done', fn ($q) => $q
                    ->whereHas('assessmentSessions', fn ($s) => $s
                        ->where(['session_type' => 'mock_board', 'research_phase' => 'post_test'])
                        ->whereNotNull('completed_at')))
                ->orderBy('last_name')
                ->paginate(5, ['*'], 'students_page')
                ->withQueryString();

            $studentDomainMastery = $this->individualDomainMastery(
                $students->getCollection()->pluck('user_id')->all(),
            );
        }

        return view('dean.students', [
            'tab' => $tab,
            'cohorts' => Cohort::query()->orderBy('cohort_name')->get(),
            'selectedCohortId' => $cohortId,
            'search' => $search,
            'assessmentFilter' => $assessmentFilter,
            'summaryCounts' => $summaryCounts,
            'students' => $students,
            'studentDomainMastery' => $studentDomainMastery,
            'nameRequests' => $nameRequests,
            'nameStatus' => $nameStatus,
            'nameCounts' => [
                'pending' => (int) ($nameCounts['pending'] ?? 0),
                'approved' => (int) ($nameCounts['approved'] ?? 0),
                'declined' => (int) ($nameCounts['declined'] ?? 0),
                'superseded' => (int) ($nameCounts['superseded'] ?? 0),
            ],
            'totalStudents' => User::query()->where('role', 'student')->count(),
        ]);
    }

    private function readinessBands(?string $cohortId): array
    {
        $thresholds = ReadinessService::BAND_THRESHOLDS;

        $row = DB::table('users')
            ->where('role', 'student')
            ->whereNull('deleted_at')
            ->when($cohortId, fn ($q) => $q->where('cohort_id', $cohortId))
            ->selectRaw('COUNT(*) AS total_students')
            ->selectRaw('SUM(CASE WHEN is_diagnostic_completed = 1 AND predicted_readiness_pct >= ? THEN 1 ELSE 0 END) AS board_ready', [$thresholds['board_ready']])
            ->selectRaw('SUM(CASE WHEN is_diagnostic_completed = 1 AND predicted_readiness_pct >= ? AND predicted_readiness_pct < ? THEN 1 ELSE 0 END) AS approaching', [$thresholds['approaching'], $thresholds['board_ready']])
            ->selectRaw('SUM(CASE WHEN is_diagnostic_completed = 1 AND predicted_readiness_pct >= ? AND predicted_readiness_pct < ? THEN 1 ELSE 0 END) AS developing', [$thresholds['developing'], $thresholds['approaching']])
            ->selectRaw('SUM(CASE WHEN is_diagnostic_completed = 1 AND predicted_readiness_pct < ? THEN 1 ELSE 0 END) AS at_risk', [$thresholds['developing']])
            ->first();

        $total = (int) ($row->total_students ?? 0);
        $boardReady = (int) ($row->board_ready ?? 0);
        $approaching = (int) ($row->approaching ?? 0);
        $developing = (int) ($row->developing ?? 0);
        $atRisk = (int) ($row->at_risk ?? 0);

        return [
            'board_ready' => $boardReady,
            'approaching' => $approaching,
            'developing' => $developing,
            'at_risk' => $atRisk,
            'no_data' => max(0, $total - ($boardReady + $approaching + $developing + $atRisk)),
        ];
    }

    private function subjectMastery(?string $cohortId): Collection
    {
        $masteryQuery = DB::table('user_knowledge_states as uks')
            ->join('users as u', 'u.user_id', '=', 'uks.user_id')
            ->join('tos_competencies as c', 'c.competency_id', '=', 'uks.competency_id')
            ->where('u.role', 'student')
            ->where('u.is_diagnostic_completed', true)
            ->whereNull('u.deleted_at')
            ->when($cohortId, fn ($q) => $q->where('u.cohort_id', $cohortId))
            ->groupBy('c.domain_id')
            ->selectRaw('c.domain_id')
            ->selectRaw('SUM(uks.current_mastery_p_l * c.tos_weight_percentage) / NULLIF(SUM(c.tos_weight_percentage), 0) AS avg_mastery')
            ->selectRaw('COUNT(DISTINCT u.user_id) AS student_count');

        $subtopicsByDomain = DB::table('tos_competencies as c')
            ->leftJoinSub(
                DB::table('user_knowledge_states as uks')
                    ->join('users as u', 'u.user_id', '=', 'uks.user_id')
                    ->where('u.role', 'student')
                    ->where('u.is_diagnostic_completed', true)
                    ->whereNull('u.deleted_at')
                    ->when($cohortId, fn ($q) => $q->where('u.cohort_id', $cohortId))
                    ->groupBy('uks.competency_id')
                    ->selectRaw('uks.competency_id, AVG(uks.current_mastery_p_l) AS avg_mastery, SUM(CASE WHEN uks.current_mastery_p_l < 0.50 THEN 1 ELSE 0 END) AS below_50'),
                's',
                's.competency_id',
                '=',
                'c.competency_id',
            )
            ->orderBy('c.order_index')
            ->get(['c.domain_id', 'c.competency_id', 'c.competency_code', 'c.title', 's.avg_mastery', 's.below_50'])
            ->groupBy('domain_id')
            ->map(fn (Collection $items) => $items->map(fn (object $c): array => [
                'competency_id' => $c->competency_id,
                'code' => $c->competency_code,
                'title' => $c->title,
                'avg_mastery_pct' => $c->avg_mastery !== null ? round(((float) $c->avg_mastery) * 100, 1) : null,
                'below_50' => (int) ($c->below_50 ?? 0),
            ])->values()->all());

        return DB::table('tos_domains as d')
            ->leftJoinSub($masteryQuery, 'm', 'm.domain_id', '=', 'd.domain_id')
            ->orderBy('d.domain_number')
            ->get(['d.domain_id', 'd.domain_number', 'd.domain_name', 'm.avg_mastery', 'm.student_count'])
            ->map(function (object $row) use ($subtopicsByDomain): array {
                $mastery = $row->avg_mastery !== null ? (float) $row->avg_mastery : null;

                return [
                    'domain_id' => (int) $row->domain_id,
                    'domain_number' => (int) $row->domain_number,
                    'domain_name' => $row->domain_name,
                    'avg_mastery_pct' => $mastery !== null ? round($mastery * 100, 1) : null,
                    'student_count' => (int) ($row->student_count ?? 0),
                    'competencies' => $subtopicsByDomain->get($row->domain_id, []),
                ];
            });
    }

    private function individualDomainMastery(array $studentIds): array
    {
        if ($studentIds === []) {
            return [];
        }

        $rows = DB::table('user_knowledge_states as uks')
            ->join('tos_competencies as c', 'c.competency_id', '=', 'uks.competency_id')
            ->join('tos_domains as d', 'd.domain_id', '=', 'c.domain_id')
            ->whereIn('uks.user_id', $studentIds)
            ->groupBy('uks.user_id', 'd.domain_id', 'd.domain_number', 'd.domain_name')
            ->orderBy('d.domain_number')
            ->selectRaw('uks.user_id, d.domain_id, d.domain_number, d.domain_name')
            ->selectRaw('SUM(uks.current_mastery_p_l * c.tos_weight_percentage) / NULLIF(SUM(c.tos_weight_percentage), 0) AS avg_mastery')
            ->get();

        $grouped = [];
        foreach ($rows as $row) {
            if ($row->avg_mastery === null) {
                continue;
            }
            $grouped[$row->user_id][] = [
                'domain_id' => (int) $row->domain_id,
                'domain_number' => (int) $row->domain_number,
                'domain_name' => $row->domain_name,
                'pct' => round(((float) $row->avg_mastery) * 100, 1),
            ];
        }

        return $grouped;
    }

    public function exportStudentAnalysis(
        Request $request,
        DeanStudentReportExporter $exporter,
    ): BinaryFileResponse {
        $filters = $request->validate([
            'cohort_id' => ['nullable', 'uuid', 'exists:cohorts,cohort_id'],
        ]);

        $cohortId = $filters['cohort_id'] ?? null;
        $cohort = $cohortId ? Cohort::query()->find($cohortId) : null;

        $suffix = $cohort
            ? Str::slug($cohort->cohort_name, '_').'_'.now('Asia/Manila')->format('Y-m-d')
            : 'all_cohorts_'.now('Asia/Manila')->format('Y-m-d');

        $path = $exporter->createTempWorkbook($request->user(), $cohortId);

        return response()
            ->download($path, "CitiRx_Dean_Student_Analysis_{$suffix}.xlsx")
            ->deleteFileAfterSend(true);
    }
}
