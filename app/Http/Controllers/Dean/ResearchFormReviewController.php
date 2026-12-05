<?php

namespace App\Http\Controllers\Dean;

use App\Http\Controllers\Controller;
use App\Http\Requests\Dean\ApproveResearchFormRequest;
use App\Http\Requests\Dean\ReturnResearchFormRequest;
use App\Models\Question;
use App\Models\ResearchFormVersion;
use App\Services\DeanResearchFormReviewService;
use App\Services\ResearchFormAuditService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use LogicException;

class ResearchFormReviewController extends Controller
{
    public function __construct(
        protected DeanResearchFormReviewService $reviews,
        protected ResearchFormAuditService $audit,
    ) {}

    public function index(): View
    {
        $forms = [Question::FORM_PRE_TEST_A, Question::FORM_POST_TEST_B];

        $all = ResearchFormVersion::query()
            ->whereIn('research_form', $forms)
            ->withCount(['questions' => fn ($query) => $query->where('is_active', true)])
            ->orderByDesc('version_number')
            ->get();

        $queue = $all->whereIn('status', [
            ResearchFormVersion::STATUS_IN_REVIEW,
            ResearchFormVersion::STATUS_VALIDATED,
        ])->values();

        $liveForms = collect($forms)->mapWithKeys(fn (string $form) => [
            $form => $all->first(fn (ResearchFormVersion $v) => $v->research_form === $form && $v->is_active)
                ?? $all->first(fn (ResearchFormVersion $v) => $v->research_form === $form && $v->status === ResearchFormVersion::STATUS_PUBLISHED),
        ]);

        $draftForms = collect($forms)->mapWithKeys(fn (string $form) => [
            $form => $all->first(fn (ResearchFormVersion $v) => $v->research_form === $form && $v->status === ResearchFormVersion::STATUS_DRAFT),
        ]);

        return view('dean.research-forms.index', [
            'versions' => $queue,
            'liveForms' => $liveForms,
            'draftForms' => $draftForms,
        ]);
    }

    public function show(ResearchFormVersion $researchFormVersion): View
    {
        abort_unless(in_array($researchFormVersion->research_form, [Question::FORM_PRE_TEST_A, Question::FORM_POST_TEST_B], true), 404);

        $questions = $this->reviews->questions($researchFormVersion);

        return view('dean.research-forms.show', [
            'version' => $researchFormVersion,
            'questions' => $questions,
            'digest' => $this->reviews->digest($questions),
            'report' => $this->audit->auditVersion($researchFormVersion, requireValidation: false),
        ]);
    }

    public function approve(
        ApproveResearchFormRequest $request,
        ResearchFormVersion $researchFormVersion,
    ): RedirectResponse {
        try {
            $this->reviews->approveAll(
                $request->user(),
                $researchFormVersion,
                $request->integer('expected_lock_version'),
                $request->validated('expected_digest'),
            );
        } catch (LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', 'The complete version is approved and validated. An administrator may publish it using the existing release controls.');
    }

    public function returnForRevision(
        ReturnResearchFormRequest $request,
        ResearchFormVersion $researchFormVersion,
    ): RedirectResponse {
        try {
            $this->reviews->returnForRevision(
                $request->user(),
                $researchFormVersion,
                $request->integer('expected_lock_version'),
                $request->validated('reason'),
            );
        } catch (LogicException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('dean.research-forms.index')
            ->with('status', 'The version was returned to draft with your revision notes.');
    }
}
