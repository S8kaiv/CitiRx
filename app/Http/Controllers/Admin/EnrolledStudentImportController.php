<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cohort;
use App\Models\EnrolledStudent;
use App\Services\AdminAuditService;
use App\Services\EnrolledStudentImportService;
use App\Services\EnrolledStudentWorkbookExporter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class EnrolledStudentImportController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', 'all');
        $search = trim((string) $request->query('q', ''));
        $previewToken = (string) $request->query('preview', '');
        $preview = $previewToken !== '' ? $request->session()->get("roster_preview_{$previewToken}") : null;

        $roster = EnrolledStudent::query()
            ->with(['cohort', 'claimedBy'])
            ->when($status === 'claimed', fn ($q) => $q->whereNotNull('claimed_at'))
            ->when($status === 'unclaimed', fn ($q) => $q->whereNull('claimed_at'))
            ->when($search !== '', function ($q) use ($search): void {
                $like = '%'.addcslashes($search, '\\%_').'%';
                $q->where(fn ($sub) => $sub
                    ->where('student_id', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like));
            })
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.roster', [
            'isDean' => $request->user()?->role === 'dean',
            'routePrefix' => $this->routePrefix($request),
            'cohorts' => Cohort::query()->active()->orderByDesc('academic_year')->orderBy('cohort_name')->get(),
            'roster' => $roster,
            'totalRoster' => EnrolledStudent::query()->count(),
            'claimedCount' => EnrolledStudent::query()->whereNotNull('claimed_at')->count(),
            'unclaimedCount' => EnrolledStudent::query()->whereNull('claimed_at')->count(),
            'status' => $status,
            'search' => $search,
            'preview' => $preview,
            'previewToken' => $preview ? $previewToken : null,
        ]);
    }

    public function template(EnrolledStudentWorkbookExporter $exporter): BinaryFileResponse
    {
        $path = $exporter->createTempWorkbook();

        return response()
            ->download($path, 'CitiRx_Student_Roster_Template.xlsx')
            ->deleteFileAfterSend(true);
    }

    public function preview(Request $request, EnrolledStudentImportService $importer): RedirectResponse
    {
        $validated = $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,csv,txt', 'max:4096'],
            'default_cohort_id' => ['nullable', 'uuid', 'exists:cohorts,cohort_id'],
        ]);

        $result = $importer->preview(
            $request->file('file'),
            $validated['default_cohort_id'] ?? null,
        );

        $token = (string) Str::uuid();
        $request->session()->put("roster_preview_{$token}", $result);

        return redirect()->route($this->routePrefix($request).'.index', ['preview' => $token]);
    }

    public function commit(Request $request, EnrolledStudentImportService $importer): RedirectResponse
    {
        $validated = $request->validate([
            'preview_token' => ['required', 'uuid'],
        ]);

        $sessionKey = "roster_preview_{$validated['preview_token']}";
        $preview = $request->session()->pull($sessionKey);
        $indexRoute = $this->routePrefix($request).'.index';

        if (! is_array($preview) || empty($preview['valid_rows'])) {
            return redirect()
                ->route($indexRoute)
                ->with('error', 'That import preview expired or had no valid rows. Please upload the file again.');
        }

        $count = $importer->commit($request->user(), $preview['valid_rows']);

        return redirect()
            ->route($indexRoute)
            ->with('status', "{$count} official ".Str::plural('student', $count).' added to the roster. Students can now register using their Student Number and name.');
    }

    public function destroy(
        Request $request,
        EnrolledStudent $enrolledStudent,
        AdminAuditService $audit,
    ): RedirectResponse {
        if ($enrolledStudent->isClaimed()) {
            return back()->with('error', 'Claimed roster entries cannot be deleted because an account is already linked.');
        }

        $studentId = $enrolledStudent->student_id;

        DB::transaction(function () use ($request, $enrolledStudent, $audit): void {
            $audit->record($request->user(), 'enrolled_students.deleted', $enrolledStudent, [
                'student_id' => ['old' => $enrolledStudent->student_id, 'new' => null],
                'first_name' => ['old' => $enrolledStudent->first_name, 'new' => null],
                'last_name' => ['old' => $enrolledStudent->last_name, 'new' => null],
                'cohort_id' => ['old' => $enrolledStudent->cohort_id, 'new' => null],
            ]);

            $enrolledStudent->delete();
        });

        return back()->with('status', "Removed {$studentId} from the official roster.");
    }

    private function routePrefix(Request $request): string
    {
        return $request->user()?->role === 'dean' ? 'dean.roster' : 'admin.users.roster';
    }
}
