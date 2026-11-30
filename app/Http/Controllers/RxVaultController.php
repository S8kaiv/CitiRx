<?php

namespace App\Http\Controllers;

use App\Models\AssessmentSession;
use App\Models\QuestionBookmark;
use App\Models\RxVault;
use App\Models\TosDomain;
use App\Services\PracticeService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Pagination\LengthAwarePaginator;
use InvalidArgumentException;
use LogicException;
use RuntimeException;

class RxVaultController extends Controller
{
    private const CARDS_PER_SUBJECT = 2;
    private const SUBJECTS_PER_PAGE = 3;

    private const QUESTION_RELATIONS = [
        'question.correctChoice',
        'question.competency.domain',
    ];

    public function __construct(
        protected PracticeService $practice,
    ) {}

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:200'],
            'domain' => ['nullable', 'integer', 'exists:tos_domains,domain_id'],
            'sort' => ['nullable', 'in:recent,closest'],
        ]);

        $isMistakes = $request->query('tab') !== PracticeService::MODE_BOOKMARKS;
        $activeTab = $isMistakes
            ? PracticeService::MODE_MISTAKES
            : PracticeService::MODE_BOOKMARKS;

        $search = trim($filters['q'] ?? '');
        $domainId = $filters['domain'] ?? null;
        $sort = $isMistakes ? ($filters['sort'] ?? 'recent') : 'recent';
        $userId = $request->user()->user_id;

        $mistakes = RxVault::query()
            ->where('user_id', $userId)
            ->where('is_cleared', false);

        $bookmarks = QuestionBookmark::query()->where('user_id', $userId);

        $activeCount = $mistakes->count();
        $bookmarksCount = $bookmarks->count();
        $entries = $isMistakes ? $mistakes : $bookmarks;

        $entries->whereHas('question', function (Builder $question) use ($search, $domainId): void {
            $question->whereHas('competency.domain', function (Builder $domain) use ($domainId): void {
                if ($domainId !== null) {
                    $domain->whereKey($domainId);
                }
            });

            if ($search !== '') {
                $term = '%'.$search.'%';

                $question->where(function (Builder $match) use ($term): void {
                    $match->whereLike('question_text', $term)
                        ->orWhereHas('competency', function (Builder $competency) use ($term): void {
                            $competency->whereLike('title', $term);
                        });
                });
            }
        });

        if ($sort === 'closest') {
            $entries->orderByDesc('consecutive_correct_count');
        }

        $domains = TosDomain::query()
            ->orderBy('domain_number')
            ->get(['domain_id', 'domain_name']);

        $visibleDomains = $domainId === null
            ? $domains
            : $domains->where('domain_id', $domainId);

        $entries
            ->with(self::QUESTION_RELATIONS)
            ->latest($isMistakes ? 'added_at' : 'created_at')
            ->orderBy($entries->getModel()->getKeyName());

        $forDomain = fn (TosDomain $domain): Builder => (clone $entries)
            ->whereHas('question.competency', fn (Builder $competency) =>
                $competency->where('domain_id', $domain->domain_id)
            );

        $matchingDomains = $visibleDomains
            ->filter(fn (TosDomain $domain) => $forDomain($domain)->exists());

        $lastSubjectPage = max(1, (int) ceil($matchingDomains->count() / self::SUBJECTS_PER_PAGE));
        $subjectPage = min(LengthAwarePaginator::resolveCurrentPage('subjects_page'), $lastSubjectPage);

        $subjects = (new LengthAwarePaginator(
            $matchingDomains->forPage($subjectPage, self::SUBJECTS_PER_PAGE)->values(),
            $matchingDomains->count(),
            self::SUBJECTS_PER_PAGE,
            $subjectPage,
            ['path' => $request->url(), 'pageName' => 'subjects_page'],
        ))->withQueryString();

        $groups = $subjects->getCollection()->map(function (TosDomain $domain) use ($forDomain): array {
            $pageName = 'subject_'.$domain->domain_id;
            $page = LengthAwarePaginator::resolveCurrentPage($pageName);
            $query = $forDomain($domain);

            if ($page > 1) {
                $lastPage = max(1, (int) ceil((clone $query)->count() / self::CARDS_PER_SUBJECT));
                $page = min($page, $lastPage);
            }

            $cards = $query
                ->simplePaginate(self::CARDS_PER_SUBJECT, ['*'], $pageName, $page)
                ->withQueryString()
                ->fragment('vault-domain-'.$domain->domain_id);

            return ['domain' => $domain, 'cards' => $cards];
        });

        return view('vault.index', [
            'activeTab' => $activeTab,
            'inProgressPractice' => AssessmentSession::query()
                ->where('user_id', $userId)
                ->where('session_type', 'practice')
                ->whereNull('completed_at')
                ->latest('started_at')
                ->first(['session_id']),
            'isMistakes' => $isMistakes,
            'groups' => $groups,
            'subjects' => $subjects,
            'activeCount' => $activeCount,
            'bookmarksCount' => $bookmarksCount,
            'domains' => $domains,
            'search' => $search,
            'domainId' => $domainId,
            'sort' => $sort,
        ]);
    }

    public function startDrill(Request $request, string $mode): RedirectResponse
    {
        abort_unless(in_array($mode, PracticeService::DRILL_MODES, true), 404);

        try {
            $session = $this->practice->startSession(
                $request->user(),
                PracticeService::DEFAULT_DRILL_LENGTH,
                null,
                $mode,
            );
        } catch (InvalidArgumentException|LogicException|RuntimeException $exception) {
            return redirect()
                ->route('vault.index', ['tab' => $mode])
                ->with('error', $exception->getMessage());
        }

        return redirect()->route('practice.show', [
            'session' => $session->session_id,
        ]);
    }
}
