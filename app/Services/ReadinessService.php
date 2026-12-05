<?php

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\TosDomain;
use App\Models\User;
use App\Models\UserKnowledgeState;
use RuntimeException;

class ReadinessService
{
    public const BAND_THRESHOLDS = [
        'board_ready' => 75.0,
        'approaching' => 50.0,
        'developing' => 25.0,
    ];

    /**
     * Heuristic calibration parameters of the research model:
     *
     *     Y = β0 + Σ(βk · P(Lk)) + β7 · R_consistency
     *
     * β1..β6 are the official PRC subject weights.
     * β0 and β7 are preset heuristic values (percentage
     * points) because no multi-cohort PRC outcome data
     * exists yet to fit them by regression.
     */
    public const BETA_0 = 0.0;

    public const BETA_7 = 5.0;

    /** Rolling window (days) used for R_consistency. */
    public const CONSISTENCY_WINDOW_DAYS = 7;

    /**
     * Review-consistency factor R in [0, 1]:
     * distinct days (Asia/Manila) with a qualifying practice
     * session in the last 7 days, divided by 7. A qualifying
     * session is completed, has at least 10 answered items and
     * at least 70% accuracy (same gate as the daily streak).
     *
     * A student with no practice history gets 0, so the
     * diagnostic baseline is unaffected by this term.
     */
    public function consistency(User $user): float
    {
        $window = self::CONSISTENCY_WINDOW_DAYS;

        $days = AssessmentSession::query()
            ->where('user_id', $user->user_id)
            ->where('session_type', 'practice')
            ->whereNotNull('completed_at')
            ->where('total_items', '>=', 10)
            ->whereRaw('correct_items >= total_items * 0.70')
            ->where(
                'completed_at',
                '>=',
                now('Asia/Manila')
                    ->subDays($window - 1)
                    ->startOfDay()
            )
            ->pluck('completed_at')
            ->map(fn ($at) => $at
                ->copy()
                ->setTimezone('Asia/Manila')
                ->toDateString())
            ->unique()
            ->count();

        return min(1.0, $days / $window);
    }

    /**
     * Compute the user's current Board Readiness Estimate.
     *
     * Formula:
     *
     *     Y = β0 + Σ(domain mastery × PRC weight) + β7 · R
     *
     * where the weighted-mastery sum is normalized by the
     * total available PRC weight and expressed in percent.
     * The result is clamped to 0–100.
     */
    public function compute(User $user): float
    {
        return $this->breakdown($user)['total'];
    }

    /**
     * Compute the full readiness breakdown.
     *
     * Returns:
     *
     * [
     *     'total' => float,
     *     'band' => string,
     *     'total_weight' => float,
     *     'domains' => [...]
     * ]
     */
    public function breakdown(User $user): array
    {
        $domains = TosDomain::query()
            ->with([
                'competencies' => fn ($query) => $query->orderBy('order_index'),
            ])
            ->orderBy('domain_number')
            ->get();

        $states = UserKnowledgeState::query()
            ->where('user_id', $user->user_id)
            ->get()
            ->keyBy('competency_id');

        /*
     * The student has not completed a diagnostic yet.
     */
        if ($states->isEmpty()) {
            return [
                'total' => 0.0,
                'band' => 'at_risk',
                'total_weight' => 0.0,
                'domains' => [],
            ];
        }

        $rows = [];
        $weightedSum = 0.0;
        $totalWeight = 0.0;

        foreach ($domains as $domain) {
            $competencies = $domain->competencies;

            if ($competencies->isEmpty()) {
                continue;
            }

            /*
         * First weighting level:
         *
         * component mastery × component TOS weight
         */
            $componentWeightedSum = 0.0;
            $componentWeightTotal = 0.0;
            $competencyRows = [];

            foreach ($competencies as $competency) {
                $state = $states->get(
                    $competency->competency_id
                );

                if (! $state) {
                    throw new RuntimeException(
                        'Missing knowledge state for competency '
                            .$competency->competency_id
                            .'.'
                    );
                }

                $mastery = (float)
                $state->current_mastery_p_l;

                $componentWeight = (float)
                $competency->tos_weight_percentage;

                if ($componentWeight <= 0) {
                    throw new RuntimeException(
                        $competency->title
                            .' has an invalid TOS weight.'
                    );
                }

                $componentWeightedSum +=
                    $mastery * $componentWeight;

                $componentWeightTotal +=
                    $componentWeight;

                $competencyRows[] = [
                    'competency_id' => $competency->competency_id,

                    'code' => $competency->competency_code,

                    'title' => $competency->title,

                    'order_index' => $competency->order_index,

                    'mastery' => $mastery,

                    'weight' => $componentWeight,
                ];
            }

            if ($componentWeightTotal <= 0) {
                throw new RuntimeException(
                    $domain->domain_name
                        .' has no valid component weights.'
                );
            }

            /*
         * Weighted mastery for this subject.
         *
         * The result remains between 0 and 1.
         */
            $domainMastery =
                $componentWeightedSum
                / $componentWeightTotal;

            $domainWeight = (float)
            $domain->prc_weight_percentage;

            /*
         * Second weighting level:
         *
         * subject mastery × official PRC subject weight
         */
            $weighted =
                $domainMastery * $domainWeight;

            $weightedSum += $weighted;
            $totalWeight += $domainWeight;

            $rows[] = [
                'domain_id' => $domain->domain_id,

                'domain_name' => $domain->domain_name,

                'domain_number' => $domain->domain_number,

                'mastery' => $domainMastery,

                'weight' => $domainWeight,

                'weighted' => $weighted,

                'competencies' => $competencyRows,
            ];
        }

        if ($totalWeight <= 0) {
            return [
                'total' => 0.0,
                'band' => 'at_risk',
                'total_weight' => 0.0,
                'domains' => [],
            ];
        }

        /*
     * Convert each subject contribution into percentage points.
     */
        foreach ($rows as &$row) {
            $row['contribution'] = round(
                ($row['weighted'] / $totalWeight) * 100,
                2
            );
        }

        unset($row);

        $consistency = $this->consistency($user);

        $total = round(
            max(
                0,
                min(
                    100,
                    self::BETA_0
                        + ($weightedSum / $totalWeight) * 100
                        + self::BETA_7 * $consistency
                )
            ),
            2
        );

        return [
            'total' => $total,
            'band' => $this->band($total),
            'total_weight' => $totalWeight,
            'consistency' => $consistency,
            'domains' => $rows,
        ];
    }

    /**
     * Classify readiness into application UI bands.
     *
     * These thresholds are display categories only.
     * They should not be interpreted as validated
     * PhLE passing-score thresholds.
     */
    public function band(float $readiness): string
    {
        if (
            $readiness
            >= self::BAND_THRESHOLDS['board_ready']
        ) {
            return 'board_ready';
        }

        if (
            $readiness
            >= self::BAND_THRESHOLDS['approaching']
        ) {
            return 'approaching';
        }

        if (
            $readiness
            >= self::BAND_THRESHOLDS['developing']
        ) {
            return 'developing';
        }

        return 'at_risk';
    }
}
