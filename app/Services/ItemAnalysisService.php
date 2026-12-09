<?php

namespace App\Services;

use App\Models\Cohort;
use App\Models\Question;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ItemAnalysisService
{
    public const MIN_SESSIONS_FOR_DISCRIMINATION = 10;

    /** @var array<string, string> */
    public const SOURCES = [
        'diagnostic' => 'Diagnostic (Form A)',
        'mock_board' => 'Mock Board (Form B)',
        'practice' => 'Adaptive Practice',
    ];

    /**
     * @param  array{source?: string, cohort_id?: ?string, domain_id?: ?int, status?: string, sort?: string}  $filters
     * @return array{
     *     source: string,
     *     source_label: string,
     *     scope_label: string,
     *     session_count: int,
     *     discrimination_available: bool,
     *     summary: array{total_items: int, optimal: int, difficult: int, easy: int, flagged: int, avg_p: ?float},
     *     items: Collection<int, array<string, mixed>>
     * }
     */
    public function analyze(array $filters): array
    {
        $source = array_key_exists($filters['source'] ?? '', self::SOURCES)
            ? (string) $filters['source']
            : 'diagnostic';

        $cohortId = filled($filters['cohort_id'] ?? null) ? (string) $filters['cohort_id'] : null;
        $domainId = filled($filters['domain_id'] ?? null) ? (int) $filters['domain_id'] : null;
        $statusFilter = (string) ($filters['status'] ?? 'all');
        $sort = (string) ($filters['sort'] ?? 'hardest');

        $cohort = $cohortId ? Cohort::query()->find($cohortId) : null;
        $scopeLabel = $cohort
            ? "{$cohort->cohort_name} (AY {$cohort->academic_year})"
            : 'All Cohorts';

        // 1. Load completed sessions for this source + cohort scope
        $sessionQuery = DB::table('assessment_sessions as s')
            ->join('users as u', 'u.user_id', '=', 's.user_id')
            ->where('u.role', 'student')
            ->whereNull('u.deleted_at')
            ->whereNotNull('s.completed_at')
            ->when($cohortId, fn ($q) => $q->where('u.cohort_id', $cohortId));

        if ($source === 'diagnostic') {
            $sessionQuery->where('s.session_type', 'diagnostic')->where('s.research_phase', 'pre_test');
        } elseif ($source === 'mock_board') {
            $sessionQuery->where('s.session_type', 'mock_board')->where('s.research_phase', 'post_test');
        } else {
            $sessionQuery->where('s.session_type', 'practice');
        }

        $sessions = $sessionQuery->get(['s.session_id', 's.correct_items', 's.total_items']);
        $sessionCount = $sessions->count();

        if ($sessionCount === 0) {
            return $this->emptyResult($source, $scopeLabel);
        }

        $sessionIds = $sessions->pluck('session_id')->all();

        // 2. Kelley Upper 27% / Lower 27% session sets (only for fixed-form Diagnostic & Mock Board)
        $discriminationAvailable = in_array($source, ['diagnostic', 'mock_board'], true)
            && $sessionCount >= self::MIN_SESSIONS_FOR_DISCRIMINATION;

        $upperIds = [];
        $lowerIds = [];

        if ($discriminationAvailable) {
            $sortedSessions = $sessions
                ->sortByDesc(fn (object $s): float => $s->total_items > 0 ? $s->correct_items / $s->total_items : 0.0)
                ->values();

            $groupSize = max(1, (int) round($sessionCount * 0.27));
            $upperIds = array_flip($sortedSessions->take($groupSize)->pluck('session_id')->all());
            $lowerIds = array_flip($sortedSessions->slice(-$groupSize)->pluck('session_id')->all());
        }

        // 3. Load raw item responses (Mock Board -> assessment_responses; Diagnostic/Practice -> response_telemetry_logs)
        $rawResponses = $source === 'mock_board'
            ? DB::table('assessment_responses')
                ->whereIn('session_id', $sessionIds)
                ->get(['session_id', 'question_id', 'selected_choice_id', 'is_correct'])
                ->map(fn (object $r): array => [
                    'session_id' => (string) $r->session_id,
                    'question_id' => (string) $r->question_id,
                    'selected_choice_id' => $r->selected_choice_id ? (string) $r->selected_choice_id : null,
                    'is_correct' => $r->is_correct === true || $r->is_correct === 1,
                    'response_time' => null,
                    'speed_flagged' => false,
                ])
            : DB::table('response_telemetry_logs')
                ->whereIn('session_id', $sessionIds)
                ->get(['session_id', 'question_id', 'selected_choice_id', 'is_correct', 'response_time_seconds', 'is_speed_flagged'])
                ->map(fn (object $r): array => [
                    'session_id' => (string) $r->session_id,
                    'question_id' => (string) $r->question_id,
                    'selected_choice_id' => $r->selected_choice_id ? (string) $r->selected_choice_id : null,
                    'is_correct' => $r->is_correct === true || $r->is_correct === 1,
                    'response_time' => $r->response_time_seconds !== null ? (float) $r->response_time_seconds : null,
                    'speed_flagged' => (bool) $r->is_speed_flagged,
                ]);

        if ($rawResponses->isEmpty()) {
            return $this->emptyResult($source, $scopeLabel, $sessionCount, $discriminationAvailable);
        }

        // 4. Load question metadata + choices in one query
        $questionIds = $rawResponses->pluck('question_id')->unique()->values()->all();

        $questions = Question::query()
            ->with([
                'competency.domain',
                'choices' => fn ($q) => $q->orderBy('choice_letter'),
            ])
            ->whereIn('question_id', $questionIds)
            ->when($domainId, fn ($q) => $q->whereHas('competency', fn ($sub) => $sub->where('domain_id', $domainId)))
            ->get()
            ->keyBy('question_id');

        // 5. Aggregate per-question psychometrics
        $grouped = $rawResponses->groupBy('question_id');
        $items = collect();

        foreach ($grouped as $qid => $responses) {
            /** @var Question|null $question */
            $question = $questions->get($qid);
            if (! $question) {
                continue;
            }

            $attempts = $responses->count();
            $correctCount = $responses->where('is_correct', true)->count();
            $unansweredCount = $responses->where('selected_choice_id', null)->count();
            $p = $attempts > 0 ? round($correctCount / $attempts, 2) : 0.0;
            $correctPct = $attempts > 0 ? round(($correctCount / $attempts) * 100, 1) : 0.0;

            $difficultyKey = match (true) {
                $p > 0.80 => 'easy',
                $p >= 0.30 => 'optimal',
                default => 'difficult',
            };

            $difficultyLabel = match ($difficultyKey) {
                'easy' => 'Easy',
                'optimal' => 'Optimal',
                default => 'Difficult',
            };

            // Discrimination D
            $d = null;
            if ($discriminationAvailable) {
                $upperTotal = 0;
                $upperCorrect = 0;
                $lowerTotal = 0;
                $lowerCorrect = 0;

                foreach ($responses as $r) {
                    if (isset($upperIds[$r['session_id']])) {
                        $upperTotal++;
                        if ($r['is_correct']) {
                            $upperCorrect++;
                        }
                    }
                    if (isset($lowerIds[$r['session_id']])) {
                        $lowerTotal++;
                        if ($r['is_correct']) {
                            $lowerCorrect++;
                        }
                    }
                }

                if ($upperTotal > 0 && $lowerTotal > 0) {
                    $d = round(($upperCorrect / $upperTotal) - ($lowerCorrect / $lowerTotal), 2);
                }
            }

            $discKey = match (true) {
                $d === null => 'pending',
                $d < 0 => 'flagged',
                $d < 0.20 => 'weak',
                $d < 0.30 => 'acceptable',
                default => 'strong',
            };

            $discLabel = match ($discKey) {
                'pending' => $source === 'practice' ? 'N/A (Practice)' : 'Needs ≥10 exams',
                'flagged' => 'Flagged (Negative)',
                'weak' => 'Weak',
                'acceptable' => 'Acceptable',
                default => 'Strong',
            };

            // Choice / Distractor distribution
            $choiceCounts = $responses
                ->filter(fn (array $r): bool => $r['selected_choice_id'] !== null)
                ->countBy('selected_choice_id');

            $correctLetter = '—';
            $hasOverAttractiveDistractor = false;
            $nonFunctioningCount = 0;
            $choiceBreakdown = [];

            foreach ($question->choices as $choice) {
                $count = (int) $choiceCounts->get((string) $choice->choice_id, 0);
                $pct = $attempts > 0 ? round(($count / $attempts) * 100, 1) : 0.0;
                $isCorrect = (bool) $choice->is_correct;

                if ($isCorrect) {
                    $correctLetter = $choice->choice_letter;
                } else {
                    if ($pct > $correctPct) {
                        $hasOverAttractiveDistractor = true;
                    }
                    if ($attempts >= self::MIN_SESSIONS_FOR_DISCRIMINATION && $pct < 5.0) {
                        $nonFunctioningCount++;
                    }
                }

                $choiceBreakdown[] = [
                    'letter' => $choice->choice_letter,
                    'text' => $choice->choice_text,
                    'count' => $count,
                    'pct' => $pct,
                    'is_correct' => $isCorrect,
                    'over_attractive' => ! $isCorrect && $pct > $correctPct,
                    'non_functioning' => ! $isCorrect && $attempts >= self::MIN_SESSIONS_FOR_DISCRIMINATION && $pct < 5.0,
                ];
            }

            // Timing & speed flags (Diagnostic / Practice)
            $times = $responses->pluck('response_time')->filter(fn ($v) => $v !== null);
            $avgSeconds = $times->isNotEmpty() ? round((float) $times->avg(), 1) : null;
            $speedFlagCount = $responses->where('speed_flagged', true)->count();
            $speedFlagPct = $times->isNotEmpty() ? round(($speedFlagCount / $attempts) * 100, 1) : null;

            $flags = [];
            if ($discKey === 'flagged') {
                $flags[] = 'Negative discrimination — check answer key or ambiguous wording.';
            } elseif ($discKey === 'weak') {
                $flags[] = 'Weak discrimination — does not strongly separate high/low scorers.';
            }
            if ($hasOverAttractiveDistractor) {
                $flags[] = 'A wrong option was chosen more often than the correct answer.';
            }
            if ($difficultyKey === 'difficult') {
                $flags[] = 'High difficulty (<30% correct) — review topic in class or check phrasing.';
            }
            if ($nonFunctioningCount > 0) {
                $flags[] = "{$nonFunctioningCount} non-functioning distractor(s) (<5% chosen).";
            }

            $needsReview = $discKey === 'flagged'
                || $discKey === 'weak'
                || $difficultyKey === 'difficult'
                || $hasOverAttractiveDistractor;

            $items->push([
                'question_id' => (string) $question->question_id,
                'form_position' => $question->form_position,
                'domain_id' => (int) ($question->competency?->domain_id ?? 0),
                'domain_number' => (int) ($question->competency?->domain?->domain_number ?? 0),
                'domain_name' => $question->competency?->domain?->domain_name ?? 'Unknown Subject',
                'competency_code' => $question->competency?->competency_code ?? '',
                'competency_title' => $question->competency?->title ?? 'General',
                'question_text' => $question->question_text,
                'rationale' => $question->rationale,
                'attempts' => $attempts,
                'correct_count' => $correctCount,
                'unanswered_count' => $unansweredCount,
                'p' => $p,
                'correct_pct' => $correctPct,
                'difficulty_key' => $difficultyKey,
                'difficulty_label' => $difficultyLabel,
                'd' => $d,
                'disc_key' => $discKey,
                'disc_label' => $discLabel,
                'correct_letter' => $correctLetter,
                'choices' => $choiceBreakdown,
                'avg_seconds' => $avgSeconds,
                'speed_flag_pct' => $speedFlagPct,
                'needs_review' => $needsReview,
                'flags' => $flags,
            ]);
        }

        // Summary BEFORE status filtering
        $summary = [
            'total_items' => $items->count(),
            'optimal' => $items->where('difficulty_key', 'optimal')->count(),
            'difficult' => $items->where('difficulty_key', 'difficult')->count(),
            'easy' => $items->where('difficulty_key', 'easy')->count(),
            'flagged' => $items->where('needs_review', true)->count(),
            'avg_p' => $items->isNotEmpty() ? round((float) $items->avg('correct_pct'), 1) : null,
        ];

        // Status filter
        $filtered = match ($statusFilter) {
            'flagged' => $items->where('needs_review', true),
            'difficult' => $items->where('difficulty_key', 'difficult'),
            'optimal' => $items->where('difficulty_key', 'optimal'),
            'easy' => $items->where('difficulty_key', 'easy'),
            default => $items,
        };

        // Sort
        $sorted = match ($sort) {
            'lowest_d' => $filtered->sortBy(fn (array $i): float => $i['d'] ?? 99.0),
            'most_attempted' => $filtered->sortByDesc('attempts'),
            'position' => $filtered->sortBy(fn (array $i): int => $i['form_position'] ?? 9999),
            default => $filtered->sortBy('p'), // hardest first
        };

        return [
            'source' => $source,
            'source_label' => self::SOURCES[$source],
            'scope_label' => $scopeLabel,
            'session_count' => $sessionCount,
            'discrimination_available' => $discriminationAvailable,
            'summary' => $summary,
            'items' => $sorted->values(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyResult(
        string $source,
        string $scopeLabel,
        int $sessionCount = 0,
        bool $discriminationAvailable = false,
    ): array {
        return [
            'source' => $source,
            'source_label' => self::SOURCES[$source],
            'scope_label' => $scopeLabel,
            'session_count' => $sessionCount,
            'discrimination_available' => $discriminationAvailable,
            'summary' => [
                'total_items' => 0,
                'optimal' => 0,
                'difficult' => 0,
                'easy' => 0,
                'flagged' => 0,
                'avg_p' => null,
            ],
            'items' => collect(),
        ];
    }
}
