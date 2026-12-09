<?php

namespace App\Http\Controllers;

use App\Models\AssessmentSession;
use App\Models\FacultyIntervention;
use App\Models\User;
use App\Services\DeanStudentReportExporter;
use App\Services\FacultyDashboardService;
use App\Services\ReadinessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use RuntimeException;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class FacultyDashboardController extends Controller
{
    public function __construct(
        protected FacultyDashboardService $dashboard,
    ) {}

    public function index(
        Request $request,
    ): View {
        return view(
            'dashboard.faculty',
            $this->dashboard->forFaculty(
                $request->user(),
                [
                    'search' => trim((string) $request->query('search', '')),
                    'roster_filter' => (string) $request->query('roster_filter', 'all'),
                ],
            ),
        );
    }

    public function student(
        Request $request,
        User $student,
        ReadinessService $readiness,
    ): View {
        $faculty = $request->user();

        abort_unless(
            $student->role === 'student'
            && $faculty->cohort_id !== null
            && $student->cohort_id === $faculty->cohort_id,
            403,
        );

        $student->loadMissing('cohort');

        $breakdown = null;
        if ($student->is_diagnostic_completed && $student->knowledgeStates()->exists()) {
            try {
                $breakdown = $readiness->breakdown($student);
            } catch (RuntimeException $exception) {
                report($exception);
            }
        }

        $diagnosticSession = AssessmentSession::query()
            ->where('user_id', $student->user_id)
            ->where('session_type', 'diagnostic')
            ->where('research_phase', 'pre_test')
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->first();

        $mockBoardSession = AssessmentSession::query()
            ->where('user_id', $student->user_id)
            ->where('session_type', 'mock_board')
            ->where('research_phase', 'post_test')
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->first();

        $practiceSessions = AssessmentSession::query()
            ->where('user_id', $student->user_id)
            ->where('session_type', 'practice')
            ->whereNotNull('completed_at')
            ->latest('completed_at')
            ->get(['session_id', 'total_items', 'correct_items', 'completed_at']);

        $practiceItems = (int) $practiceSessions->sum('total_items');
        $practiceCorrect = (int) $practiceSessions->sum('correct_items');

        $practiceSummary = [
            'sessions_count' => $practiceSessions->count(),
            'total_items' => $practiceItems,
            'accuracy_pct' => $practiceItems > 0 ? round(($practiceCorrect / $practiceItems) * 100, 1) : null,
            'last_completed_at' => $practiceSessions->first()?->completed_at,
        ];

        $interventions = FacultyIntervention::query()
            ->with(['faculty', 'domain', 'competency'])
            ->where('target_user_id', $student->user_id)
            ->latest('assigned_at')
            ->get();

        return view('faculty.student', [
            'student' => $student,
            'breakdown' => $breakdown,
            'diagnosticSession' => $diagnosticSession,
            'mockBoardSession' => $mockBoardSession,
            'practiceSummary' => $practiceSummary,
            'interventions' => $interventions,
            'formOptions' => $this->dashboard->formOptions(),
            'interventionTypes' => FacultyIntervention::TYPE_LABELS,
        ]);
    }

    public function exportStudentAnalysis(
        Request $request,
        DeanStudentReportExporter $exporter,
    ): BinaryFileResponse|RedirectResponse {
        $faculty = $request->user();
        $cohort = $faculty->cohort;

        if (! $cohort) {
            return redirect()
                ->route('faculty.dashboard')
                ->with('error', 'You must be assigned to a cohort before exporting a student analysis report.');
        }

        $suffix = Str::slug($cohort->cohort_name, '_').'_'.now('Asia/Manila')->format('Y-m-d');
        $path = $exporter->createTempWorkbook($faculty, $cohort->cohort_id);

        return response()
            ->download($path, "CitiRx_Cohort_Student_Analysis_{$suffix}.xlsx")
            ->deleteFileAfterSend(true);
    }
}
