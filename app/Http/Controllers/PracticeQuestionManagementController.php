<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePracticeQuestionRequest;
use App\Models\Question;
use App\Models\TosDomain;
use App\Services\QuestionEditService;
use App\Services\QuestionLockService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class PracticeQuestionManagementController extends Controller
{
    public function index(Request $request): View
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'domain_id' => ['nullable', 'uuid', 'exists:tos_domains,domain_id'],
            'status' => ['nullable', 'string', Rule::in(['active', 'inactive', 'locked', 'editable'])],
            'cognitive_level' => ['nullable', 'string', Rule::in(Question::COGNITIVE_LEVELS)],
        ]);

        $filters = [
            'q' => trim((string) ($validated['q'] ?? '')),
            'domain_id' => (string) ($validated['domain_id'] ?? ''),
            'status' => (string) ($validated['status'] ?? ''),
            'cognitive_level' => (string) ($validated['cognitive_level'] ?? ''),
        ];

        $baseQuery = fn (): Builder => Question::query()
            ->whereNull('research_form')
            ->whereNull('form_version_id');

        $applyFrozen = fn (Builder $query): Builder => $query->where(function (Builder $frozen): void {
            $frozen
                ->whereNotNull('first_served_at')
                ->orWhereNotNull('research_validated_at')
                ->orWhereNotNull('research_validated_by');
        });

        $applyEditable = fn (Builder $query): Builder => $query
            ->whereNull('first_served_at')
            ->whereNull('research_validated_at')
            ->whereNull('research_validated_by');

        $counts = [
            'total' => $baseQuery()->count(),
            'active' => $baseQuery()->where('is_active', true)->count(),
            'inactive' => $baseQuery()->where('is_active', false)->count(),
            'locked' => $applyFrozen($baseQuery())->count(),
            'editable' => $applyEditable($baseQuery())->count(),
        ];

        $domainCounts = Question::query()
            ->join('tos_competencies', 'tos_competencies.competency_id', '=', 'questions.competency_id')
            ->whereNull('questions.research_form')
            ->whereNull('questions.form_version_id')
            ->selectRaw('tos_competencies.domain_id, COUNT(*) AS total')
            ->groupBy('tos_competencies.domain_id')
            ->pluck('total', 'domain_id');

        $domains = TosDomain::query()
            ->orderBy('domain_number')
            ->get(['domain_id', 'domain_number', 'domain_name'])
            ->map(function (TosDomain $domain) use ($domainCounts): TosDomain {
                $domain->setAttribute('practice_count', (int) ($domainCounts[$domain->domain_id] ?? 0));

                return $domain;
            });

        $search = $filters['q'];

        $questions = $baseQuery()
            ->with('competency.domain')
            ->when($search !== '', function (Builder $query) use ($search): void {
                $escaped = '%'.addcslashes($search, '\\%_').'%';
                $query->where(function (Builder $inner) use ($escaped): void {
                    $inner
                        ->where('question_text', 'like', $escaped)
                        ->orWhereHas('competency', fn (Builder $comp): Builder => $comp->where('competency_code', 'like', $escaped));
                });
            })
            ->when($filters['domain_id'] !== '', function (Builder $query) use ($filters): void {
                $query->whereHas('competency', fn (Builder $comp): Builder => $comp->where('domain_id', $filters['domain_id']));
            })
            ->when($filters['status'] === 'active', fn (Builder $query): Builder => $query->where('is_active', true))
            ->when($filters['status'] === 'inactive', fn (Builder $query): Builder => $query->where('is_active', false))
            ->when($filters['status'] === 'locked', fn (Builder $query): Builder => $applyFrozen($query))
            ->when($filters['status'] === 'editable', fn (Builder $query): Builder => $applyEditable($query))
            ->when($filters['cognitive_level'] !== '', fn (Builder $query): Builder => $query->where('cognitive_level', $filters['cognitive_level']))
            ->orderByDesc('created_at')
            ->orderBy('question_id')
            ->paginate(25)
            ->withQueryString();

        return view('practice-questions.index', [
            'questions' => $questions,
            'search' => $search,
            'filters' => $filters,
            'counts' => $counts,
            'domains' => $domains,
            'routePrefix' => $request->user()->role.'.practice-questions',
        ]);
    }

    public function create(Request $request): View
    {
        return view('practice-questions.create', [
            'domains' => TosDomain::query()->with(['competencies' => fn ($query) => $query->orderBy('order_index')])->orderBy('domain_number')->get(),
            'routePrefix' => $request->user()->role.'.practice-questions',
        ]);
    }

    public function store(StorePracticeQuestionRequest $request, QuestionEditService $questions): RedirectResponse
    {
        try {
            $question = $questions->createPractice($request->user(), $request->validated());
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['choices' => $exception->getMessage()]);
        }

        return redirect()->route($request->user()->role.'.practice-questions.show', $question)
            ->with('status', 'Practice question added. It is now eligible for adaptive practice.');
    }

    public function show(Request $request, Question $question, QuestionLockService $locks): View
    {
        abort_unless($question->research_form === null && $question->form_version_id === null, 404);
        $question->load(['choices' => fn ($query) => $query->orderBy('choice_letter'), 'competency.domain']);

        return view('practice-questions.show', [
            'question' => $question,
            'lockReason' => $locks->lockReason($question),
            'routePrefix' => $request->user()->role.'.practice-questions',
        ]);
    }
}
