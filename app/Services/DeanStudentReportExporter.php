<?php

namespace App\Services;

use App\Models\AssessmentSession;
use App\Models\Cohort;
use App\Models\FacultyIntervention;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Cell;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderStyle;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Properties;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Throwable;

class DeanStudentReportExporter
{
    private const COLOR_PRIMARY = '6840DE';

    private const COLOR_PRIMARY_TINT = 'EEE9FF';

    private const COLOR_PRIMARY_INK = '5930BF';

    private const COLOR_INK = '29243D';

    private const COLOR_MUTED = '655F75';

    private const COLOR_ZEBRA = 'FAF9F6';

    private const COLOR_LINE = 'E5E1EC';

    private const COLOR_SUCCESS_BG = 'E6F7EF';

    private const COLOR_SUCCESS_INK = '156B45';

    private const COLOR_WARNING_BG = 'FEF5E1';

    private const COLOR_WARNING_INK = '92400E';

    private const COLOR_DANGER_BG = 'FDECEF';

    private const COLOR_DANGER_INK = '9F1239';

    public function __construct(
        protected ReadinessService $readiness,
    ) {}

    /**
     * Build a multi-sheet .xlsx Dean Student Analysis Report and return its temporary path.
     */
    public function createTempWorkbook(User $dean, ?string $cohortId = null): string
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'citirx-dean-report-');
        if ($tempBase === false) {
            throw new RuntimeException('Unable to create temporary report file.');
        }

        $tempPath = $tempBase.'.xlsx';
        @unlink($tempBase);

        $data = $this->gatherReportData($dean, $cohortId);

        $options = new Options(
            FALLBACK_STYLE: new Style(
                fontSize: 10,
                fontColor: self::COLOR_INK,
                fontName: 'Calibri',
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
            ),
            DEFAULT_ROW_HEIGHT: 21.0,
            properties: new Properties(
                title: 'CitiRx Dean Student Analysis Report',
                application: 'CitiRx',
                creator: $dean->fullName(),
            ),
        );

        $cellBorder = new Border(
            new BorderPart(BorderName::BOTTOM, self::COLOR_LINE, BorderWidth::THIN, BorderStyle::SOLID),
        );

        $titleStyle = new Style(
            fontBold: true,
            fontSize: 14,
            fontColor: 'FFFFFF',
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            backgroundColor: self::COLOR_PRIMARY,
        );

        $sectionStyle = new Style(
            fontBold: true,
            fontSize: 11,
            fontColor: self::COLOR_PRIMARY_INK,
            fontName: 'Calibri',
            backgroundColor: self::COLOR_PRIMARY_TINT,
            border: $cellBorder,
        );

        $headerStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: 'FFFFFF',
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            shouldWrapText: true,
            backgroundColor: self::COLOR_PRIMARY,
        );

        $labelStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: self::COLOR_MUTED,
            fontName: 'Calibri',
            border: $cellBorder,
        );

        $valueStyle = new Style(
            fontSize: 10,
            fontColor: self::COLOR_INK,
            fontName: 'Calibri',
            border: $cellBorder,
        );

        $zebraStyle = new Style(
            fontSize: 10,
            fontColor: self::COLOR_INK,
            fontName: 'Calibri',
            backgroundColor: self::COLOR_ZEBRA,
            border: $cellBorder,
        );

        $readyStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: self::COLOR_SUCCESS_INK,
            fontName: 'Calibri',
            backgroundColor: self::COLOR_SUCCESS_BG,
            border: $cellBorder,
        );

        $warningStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: self::COLOR_WARNING_INK,
            fontName: 'Calibri',
            backgroundColor: self::COLOR_WARNING_BG,
            border: $cellBorder,
        );

        $dangerStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: self::COLOR_DANGER_INK,
            fontName: 'Calibri',
            backgroundColor: self::COLOR_DANGER_BG,
            border: $cellBorder,
        );

        $writer = new Writer($options);

        try {
            $writer->openToFile($tempPath);

            // =================================================================
            // SHEET 1: Executive Summary
            // =================================================================
            $summarySheet = $writer->getCurrentSheet();
            $summarySheet->setName('Executive Summary');
            $summarySheet->setColumnWidth(34, 1);
            $summarySheet->setColumnWidth(28, 2);
            $summarySheet->setColumnWidth(22, 3);

            $writer->addRow(Row::fromValuesWithStyle(['CitiRx — Student Analysis Report', '', ''], $titleStyle));
            $writer->addRow(Row::fromValuesWithStyle(['Scope', $data['scope_label'], ''], $valueStyle));
            $writer->addRow(Row::fromValuesWithStyle(['Generated By', $this->safeCell($dean->fullName()), ''], $valueStyle));
            $writer->addRow(Row::fromValuesWithStyle(['Generated At (Asia/Manila)', now('Asia/Manila')->format('F j, Y g:i A'), ''], $valueStyle));
            $writer->addRow(Row::fromValues(['', '', '']));

            $writer->addRow(Row::fromValuesWithStyle(['Program / Cohort KPIs', 'Value', 'Notes'], $sectionStyle));
            $kpis = $data['kpis'];
            $kpiRows = [
                ['Total Students', $kpis['total_students'], $kpis['verified_students'].' email-verified'],
                ['Diagnostic (Form A) Completed', $kpis['form_a_done'], $kpis['form_a_rate'].'% completion'],
                ['Mock Board (Form B) Completed', $kpis['form_b_done'], $kpis['form_b_rate'].'% completion'],
                ['Average Form A Score', $kpis['avg_form_a'] !== null ? $kpis['avg_form_a'].'%' : 'No data', 'Baseline pre-test'],
                ['Average Form B Score', $kpis['avg_form_b'] !== null ? $kpis['avg_form_b'].'%' : 'No data', 'Post-test mock board'],
                ['Average Pre → Post Gain', $kpis['avg_gain'] !== null ? ($kpis['avg_gain'] >= 0 ? '+'.$kpis['avg_gain'].'%' : $kpis['avg_gain'].'%') : 'No paired attempts', 'Students with both Form A & B'],
                ['Average Estimated Readiness', $kpis['avg_readiness'] !== null ? $kpis['avg_readiness'].'%' : 'No data', 'Weighted TOS + 7-day consistency'],
                ['Open Interventions', $kpis['open_interventions'], $kpis['completed_interventions'].' completed'],
            ];

            foreach ($kpiRows as [$metric, $val, $note]) {
                $writer->addRow(new Row([
                    Cell::fromValue($metric, $labelStyle),
                    Cell::fromValue($val, $valueStyle),
                    Cell::fromValue($note, $valueStyle),
                ]));
            }

            $writer->addRow(Row::fromValues(['', '', '']));
            $writer->addRow(Row::fromValuesWithStyle(['Readiness Band Distribution', 'Students', 'Share'], $sectionStyle));

            $bands = $data['bands'];
            $total = max(1, $kpis['total_students']);
            $bandRows = [
                ['Board Ready (≥75%)', $bands['board_ready'], $readyStyle],
                ['Approaching Readiness (60–74.9%)', $bands['approaching'], $valueStyle],
                ['Developing (45–59.9%)', $bands['developing'], $warningStyle],
                ['At Risk (<45%)', $bands['at_risk'], $dangerStyle],
                ['Diagnostic Pending', $bands['pending'], $valueStyle],
            ];

            foreach ($bandRows as [$label, $count, $badgeStyle]) {
                $pct = $kpis['total_students'] > 0 ? round(($count / $total) * 100, 1).'%' : '0%';
                $writer->addRow(new Row([
                    Cell::fromValue($label, $badgeStyle),
                    Cell::fromValue($count, $valueStyle),
                    Cell::fromValue($pct, $valueStyle),
                ]));
            }

            // =================================================================
            // SHEET 2: PhLE Subject Mastery
            // =================================================================
            $subjectSheet = $writer->addNewSheetAndMakeItCurrent();
            $subjectSheet->setName('PhLE Subject Mastery');
            $subjectSheet->setSheetView(new SheetView(freezeRow: 2));
            $subjectSheet->setColumnWidth(10, 1);
            $subjectSheet->setColumnWidth(36, 2);
            $subjectSheet->setColumnWidth(16, 3);
            $subjectSheet->setColumnWidth(16, 4);
            $subjectSheet->setColumnWidth(20, 5);
            $subjectSheet->setColumnWidth(22, 6);
            $subjectSheet->setColumnWidth(22, 7);

            $writer->addRow(Row::fromValuesWithStyle([
                'Domain #',
                'PhLE Subject Area',
                'PRC Weight (%)',
                'Tracked Students',
                'Avg Mastery (%)',
                'Weighted Contribution (%)',
                'Students Below 50%',
            ], $headerStyle));

            foreach ($data['subjects'] as $idx => $subject) {
                $rowStyle = $idx % 2 === 1 ? $zebraStyle : $valueStyle;
                $masteryStyle = $subject['avg_mastery_pct'] === null
                    ? $rowStyle
                    : ($subject['avg_mastery_pct'] >= 75 ? $readyStyle : ($subject['avg_mastery_pct'] < 50 ? $dangerStyle : $warningStyle));

                $writer->addRow(new Row([
                    Cell::fromValue($subject['domain_number'], $rowStyle),
                    Cell::fromValue($subject['domain_name'], $rowStyle),
                    Cell::fromValue($subject['prc_weight'], $rowStyle),
                    Cell::fromValue($subject['student_count'], $rowStyle),
                    Cell::fromValue($subject['avg_mastery_pct'] ?? '—', $masteryStyle),
                    Cell::fromValue($subject['weighted_contribution'] ?? '—', $rowStyle),
                    Cell::fromValue($subject['below_50_count'], $subject['below_50_count'] > 0 ? $dangerStyle : $rowStyle),
                ]));
            }

            // =================================================================
            // SHEET 3: Student Analysis Roster
            // =================================================================
            $rosterSheet = $writer->addNewSheetAndMakeItCurrent();
            $rosterSheet->setName('Student Analysis Roster');
            $rosterSheet->setSheetView(new SheetView(freezeRow: 2));
            $widths = [16, 26, 28, 24, 14, 12, 16, 16, 18, 14, 12, 14, 30, 14, 16];
            foreach ($widths as $col => $width) {
                $rosterSheet->setColumnWidth($width, $col + 1);
            }

            $writer->addRow(Row::fromValuesWithStyle([
                'Student Number',
                'Full Name',
                'Email',
                'Cohort',
                'Form A Score',
                'Form A %',
                'Practice Sessions',
                'Readiness %',
                'Readiness Band',
                'Form B Score',
                'Form B %',
                'Pre→Post Gain',
                'Weakest PhLE Subject',
                'Open Support',
                'Completed Support',
            ], $headerStyle));

            foreach ($data['students'] as $idx => $s) {
                $rowStyle = $idx % 2 === 1 ? $zebraStyle : $valueStyle;
                $bandStyle = match ($s['band_key']) {
                    'board_ready' => $readyStyle,
                    'developing' => $warningStyle,
                    'at_risk' => $dangerStyle,
                    default => $rowStyle,
                };

                $writer->addRow(new Row([
                    Cell::fromValue($this->safeCell($s['student_id']), $rowStyle),
                    Cell::fromValue($this->safeCell($s['full_name']), $rowStyle),
                    Cell::fromValue($this->safeCell($s['email']), $rowStyle),
                    Cell::fromValue($this->safeCell($s['cohort_name']), $rowStyle),
                    Cell::fromValue($s['form_a_score'], $rowStyle),
                    Cell::fromValue($s['form_a_pct'] ?? '—', $rowStyle),
                    Cell::fromValue($s['practice_count'], $rowStyle),
                    Cell::fromValue($s['readiness_pct'] ?? '—', $bandStyle),
                    Cell::fromValue($s['band_label'], $bandStyle),
                    Cell::fromValue($s['form_b_score'], $rowStyle),
                    Cell::fromValue($s['form_b_pct'] ?? '—', $rowStyle),
                    Cell::fromValue($s['gain_label'], $rowStyle),
                    Cell::fromValue($this->safeCell($s['weakest_subject']), $rowStyle),
                    Cell::fromValue($s['open_interventions'], $rowStyle),
                    Cell::fromValue($s['completed_interventions'], $rowStyle),
                ]));
            }

            // =================================================================
            // SHEET 4: At-Risk Watchlist
            // =================================================================
            $watchlistSheet = $writer->addNewSheetAndMakeItCurrent();
            $watchlistSheet->setName('At-Risk Watchlist');
            $watchlistSheet->setSheetView(new SheetView(freezeRow: 2));
            $watchWidths = [16, 26, 24, 14, 18, 30, 12, 16, 14, 28];
            foreach ($watchWidths as $col => $width) {
                $watchlistSheet->setColumnWidth($width, $col + 1);
            }

            $writer->addRow(Row::fromValuesWithStyle([
                'Student Number',
                'Full Name',
                'Cohort',
                'Readiness %',
                'Readiness Band',
                'Weakest PhLE Subject',
                'Form A %',
                'Practice Sessions',
                'Open Support',
                'Recommended Action',
            ], $headerStyle));

            foreach ($data['watchlist'] as $idx => $s) {
                $rowStyle = $idx % 2 === 1 ? $zebraStyle : $valueStyle;
                $bandStyle = $s['band_key'] === 'at_risk' ? $dangerStyle : ($s['band_key'] === 'developing' ? $warningStyle : $rowStyle);

                $writer->addRow(new Row([
                    Cell::fromValue($this->safeCell($s['student_id']), $rowStyle),
                    Cell::fromValue($this->safeCell($s['full_name']), $rowStyle),
                    Cell::fromValue($this->safeCell($s['cohort_name']), $rowStyle),
                    Cell::fromValue($s['readiness_pct'] ?? '—', $bandStyle),
                    Cell::fromValue($s['band_label'], $bandStyle),
                    Cell::fromValue($this->safeCell($s['weakest_subject']), $rowStyle),
                    Cell::fromValue($s['form_a_pct'] ?? '—', $rowStyle),
                    Cell::fromValue($s['practice_count'], $rowStyle),
                    Cell::fromValue($s['open_interventions'], $rowStyle),
                    Cell::fromValue($s['recommended_action'], $rowStyle),
                ]));
            }

            // =================================================================
            // SHEET 5: Sub-Topic Mastery (20 PRC Competencies)
            // =================================================================
            $subtopicSheet = $writer->addNewSheetAndMakeItCurrent();
            $subtopicSheet->setName('Sub-Topic Mastery');
            $subtopicSheet->setSheetView(new SheetView(freezeRow: 2));
            foreach ([34, 14, 42, 14, 16, 18, 20] as $col => $width) {
                $subtopicSheet->setColumnWidth((float) $width, $col + 1);
            }

            $writer->addRow(Row::fromValuesWithStyle([
                'PhLE Subject',
                'Code',
                'Sub-Topic (Competency)',
                'Weight (%)',
                'Tracked Students',
                'Avg Mastery (%)',
                'Students Below 50%',
            ], $headerStyle));

            foreach ($data['subtopics'] as $idx => $st) {
                $rowStyle = $idx % 2 === 1 ? $zebraStyle : $valueStyle;
                $masteryStyle = $st['avg_mastery_pct'] === null
                    ? $rowStyle
                    : ($st['avg_mastery_pct'] >= 75 ? $readyStyle : ($st['avg_mastery_pct'] < 50 ? $dangerStyle : $warningStyle));

                $writer->addRow(new Row([
                    Cell::fromValue($st['domain_label'], $rowStyle),
                    Cell::fromValue($st['code'], $rowStyle),
                    Cell::fromValue($st['title'], $rowStyle),
                    Cell::fromValue($st['weight'], $rowStyle),
                    Cell::fromValue($st['student_count'], $rowStyle),
                    Cell::fromValue($st['avg_mastery_pct'] ?? '—', $masteryStyle),
                    Cell::fromValue($st['below_50_count'], $st['below_50_count'] > 0 ? $dangerStyle : $rowStyle),
                ]));
            }

            $writer->close();
        } catch (Throwable $exception) {
            try {
                $writer->close();
            } catch (Throwable) {
            }
            @unlink($tempPath);

            throw $exception;
        }

        return $tempPath;
    }

    /**
     * @return array<string, mixed>
     */
    private function gatherReportData(User $dean, ?string $cohortId): array
    {
        $selectedCohort = $cohortId ? Cohort::query()->find($cohortId) : null;
        $scopeLabel = $selectedCohort
            ? "{$selectedCohort->cohort_name} (AY {$selectedCohort->academic_year})"
            : 'All Cohorts';

        $students = User::query()
            ->where('role', 'student')
            ->with('cohort:cohort_id,cohort_name')
            ->when($cohortId, fn ($q) => $q->where('cohort_id', $cohortId))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get();

        $studentIds = $students->pluck('user_id')->all();

        // Batch-load completed sessions (Form A, Form B, Practice)
        $sessions = $studentIds === []
            ? collect()
            : AssessmentSession::query()
                ->whereIn('user_id', $studentIds)
                ->whereNotNull('completed_at')
                ->orderByDesc('completed_at')
                ->get(['user_id', 'session_type', 'research_phase', 'correct_items', 'total_items']);

        $formAByUser = [];
        $formBByUser = [];
        $practiceCounts = [];

        foreach ($sessions as $session) {
            $uid = (string) $session->user_id;
            if ($session->session_type === 'practice') {
                $practiceCounts[$uid] = ($practiceCounts[$uid] ?? 0) + 1;
            } elseif ($session->research_phase === 'pre_test' && ! isset($formAByUser[$uid])) {
                $formAByUser[$uid] = $session;
            } elseif ($session->research_phase === 'post_test' && ! isset($formBByUser[$uid])) {
                $formBByUser[$uid] = $session;
            }
        }

        // Batch-load interventions per student
        $interventionCounts = $studentIds === []
            ? collect()
            : FacultyIntervention::query()
                ->whereIn('target_user_id', $studentIds)
                ->selectRaw('target_user_id')
                ->selectRaw('SUM(CASE WHEN is_completed = 0 THEN 1 ELSE 0 END) AS open_count')
                ->selectRaw('SUM(CASE WHEN is_completed = 1 THEN 1 ELSE 0 END) AS completed_count')
                ->groupBy('target_user_id')
                ->get()
                ->keyBy('target_user_id');

        // Batch-load individual domain mastery to identify weakest PhLE subject + below-50% counts
        $domainRows = $studentIds === []
            ? collect()
            : DB::table('user_knowledge_states as uks')
                ->join('tos_competencies as c', 'c.competency_id', '=', 'uks.competency_id')
                ->join('tos_domains as d', 'd.domain_id', '=', 'c.domain_id')
                ->whereIn('uks.user_id', $studentIds)
                ->groupBy('uks.user_id', 'd.domain_id', 'd.domain_number', 'd.domain_name')
                ->selectRaw('uks.user_id, d.domain_id, d.domain_number, d.domain_name')
                ->selectRaw('SUM(uks.current_mastery_p_l * c.tos_weight_percentage) / NULLIF(SUM(c.tos_weight_percentage), 0) AS avg_mastery')
                ->get();

        $weakestByUser = [];
        $below50ByDomain = [];
        foreach ($domainRows->groupBy('user_id') as $uid => $rows) {
            $lowest = null;
            foreach ($rows as $row) {
                if ($row->avg_mastery === null) {
                    continue;
                }
                $pct = round(((float) $row->avg_mastery) * 100, 1);
                if ($pct < 50.0) {
                    $did = (int) $row->domain_id;
                    $below50ByDomain[$did] = ($below50ByDomain[$did] ?? 0) + 1;
                }
                if ($lowest === null || $pct < $lowest['pct']) {
                    $lowest = ['name' => $row->domain_name, 'pct' => $pct];
                }
            }
            if ($lowest !== null) {
                $weakestByUser[(string) $uid] = "{$lowest['name']} ({$lowest['pct']}%)";
            }
        }

        // Program / Cohort PhLE Subject Mastery (6 Domains)
        $subjectStats = DB::table('user_knowledge_states as uks')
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

        $subjects = DB::table('tos_domains as d')
            ->leftJoinSub($subjectStats, 'm', 'm.domain_id', '=', 'd.domain_id')
            ->orderBy('d.domain_number')
            ->get(['d.domain_id', 'd.domain_number', 'd.domain_name', 'd.prc_weight_percentage', 'm.avg_mastery', 'm.student_count'])
            ->map(function (object $row) use ($below50ByDomain): array {
                $weight = (float) $row->prc_weight_percentage;
                $masteryPct = $row->avg_mastery !== null ? round(((float) $row->avg_mastery) * 100, 1) : null;
                $contribution = $masteryPct !== null ? round(($masteryPct / 100) * $weight, 2) : null;

                return [
                    'domain_number' => (int) $row->domain_number,
                    'domain_name' => $row->domain_name,
                    'prc_weight' => $weight,
                    'student_count' => (int) ($row->student_count ?? 0),
                    'avg_mastery_pct' => $masteryPct,
                    'weighted_contribution' => $contribution,
                    'below_50_count' => (int) ($below50ByDomain[(int) $row->domain_id] ?? 0),
                ];
            })
            ->all();

        $subtopicStats = DB::table('user_knowledge_states as uks')
            ->join('users as u', 'u.user_id', '=', 'uks.user_id')
            ->where('u.role', 'student')
            ->where('u.is_diagnostic_completed', true)
            ->whereNull('u.deleted_at')
            ->when($cohortId, fn ($q) => $q->where('u.cohort_id', $cohortId))
            ->groupBy('uks.competency_id')
            ->selectRaw('uks.competency_id')
            ->selectRaw('AVG(uks.current_mastery_p_l) AS avg_mastery')
            ->selectRaw('COUNT(DISTINCT u.user_id) AS student_count')
            ->selectRaw('SUM(CASE WHEN uks.current_mastery_p_l < 0.50 THEN 1 ELSE 0 END) AS below_50_count');

        $subtopics = DB::table('tos_competencies as c')
            ->join('tos_domains as d', 'd.domain_id', '=', 'c.domain_id')
            ->leftJoinSub($subtopicStats, 's', 's.competency_id', '=', 'c.competency_id')
            ->orderBy('d.domain_number')
            ->orderBy('c.order_index')
            ->get([
                'd.domain_number',
                'd.domain_name',
                'c.competency_code',
                'c.title',
                'c.tos_weight_percentage',
                's.avg_mastery',
                's.student_count',
                's.below_50_count',
            ])
            ->map(fn (object $row): array => [
                'domain_label' => "Domain {$row->domain_number} — {$row->domain_name}",
                'code' => $row->competency_code,
                'title' => $row->title,
                'weight' => (float) $row->tos_weight_percentage,
                'student_count' => (int) ($row->student_count ?? 0),
                'avg_mastery_pct' => $row->avg_mastery !== null ? round(((float) $row->avg_mastery) * 100, 1) : null,
                'below_50_count' => (int) ($row->below_50_count ?? 0),
            ])
            ->all();

        $bandLabels = [
            'board_ready' => 'Board Ready',
            'approaching' => 'Approaching Readiness',
            'developing' => 'Developing',
            'at_risk' => 'At Risk',
            'pending' => 'Diagnostic Pending',
        ];

        $bands = ['board_ready' => 0, 'approaching' => 0, 'developing' => 0, 'at_risk' => 0, 'pending' => 0];
        $formAPcts = [];
        $formBPcts = [];
        $gains = [];
        $readinessValues = [];
        $openTotal = 0;
        $completedTotal = 0;

        $rosterRows = [];
        foreach ($students as $student) {
            $uid = (string) $student->user_id;
            $formA = $formAByUser[$uid] ?? null;
            $formB = $formBByUser[$uid] ?? null;

            $formAPct = $formA && $formA->total_items > 0 ? round(($formA->correct_items / $formA->total_items) * 100, 1) : null;
            $formBPct = $formB && $formB->total_items > 0 ? round(($formB->correct_items / $formB->total_items) * 100, 1) : null;

            if ($formAPct !== null) {
                $formAPcts[] = $formAPct;
            }
            if ($formBPct !== null) {
                $formBPcts[] = $formBPct;
            }

            $gain = ($formAPct !== null && $formBPct !== null) ? round($formBPct - $formAPct, 1) : null;
            if ($gain !== null) {
                $gains[] = $gain;
            }

            $readinessPct = ($student->is_diagnostic_completed && $student->predicted_readiness_pct !== null)
                ? round((float) $student->predicted_readiness_pct, 1)
                : null;

            if ($readinessPct !== null) {
                $readinessValues[] = $readinessPct;
                $bandKey = $this->readiness->band($readinessPct);
            } else {
                $bandKey = 'pending';
            }
            $bands[$bandKey]++;

            $intRow = $interventionCounts->get($uid);
            $openInt = (int) ($intRow->open_count ?? 0);
            $compInt = (int) ($intRow->completed_count ?? 0);
            $openTotal += $openInt;
            $completedTotal += $compInt;

            $practiceCount = (int) ($practiceCounts[$uid] ?? 0);

            $recommendedAction = match (true) {
                $bandKey === 'pending' => 'Follow up to complete Diagnostic (Form A)',
                $bandKey === 'at_risk' => 'Urgent 1-on-1 intervention & focused Micro Pearls',
                $practiceCount === 0 => 'Assign initial Adaptive Practice session',
                $bandKey === 'developing' => 'Targeted practice in weakest PhLE subject',
                default => 'Maintain momentum toward 75% Board Ready',
            };

            $rosterRows[] = [
                'student_id' => $student->student_id ?? '—',
                'full_name' => $student->fullName(),
                'email' => $student->email,
                'cohort_name' => $student->cohort?->cohort_name ?? 'Unassigned',
                'form_a_score' => $formA ? "{$formA->correct_items}/{$formA->total_items}" : 'Not started',
                'form_a_pct' => $formAPct,
                'practice_count' => $practiceCount,
                'readiness_pct' => $readinessPct,
                'band_key' => $bandKey,
                'band_label' => $bandLabels[$bandKey],
                'form_b_score' => $formB ? "{$formB->correct_items}/{$formB->total_items}" : 'Not started',
                'form_b_pct' => $formBPct,
                'gain_label' => $gain !== null ? ($gain >= 0 ? "+{$gain}%" : "{$gain}%") : '—',
                'weakest_subject' => $weakestByUser[$uid] ?? '—',
                'open_interventions' => $openInt,
                'completed_interventions' => $compInt,
                'recommended_action' => $recommendedAction,
            ];
        }

        $watchlist = collect($rosterRows)
            ->filter(fn (array $row): bool => $row['band_key'] !== 'board_ready')
            ->sortBy(fn (array $row): float => $row['readiness_pct'] ?? -1.0)
            ->values()
            ->all();

        $totalStudents = $students->count();
        $formADone = $students->where('is_diagnostic_completed', true)->count();
        $formBDone = count($formBByUser);

        return [
            'scope_label' => $scopeLabel,
            'kpis' => [
                'total_students' => $totalStudents,
                'verified_students' => $students->whereNotNull('email_verified_at')->count(),
                'form_a_done' => $formADone,
                'form_a_rate' => $totalStudents > 0 ? round(($formADone / $totalStudents) * 100, 1) : 0,
                'form_b_done' => $formBDone,
                'form_b_rate' => $totalStudents > 0 ? round(($formBDone / $totalStudents) * 100, 1) : 0,
                'avg_form_a' => $formAPcts !== [] ? round(array_sum($formAPcts) / count($formAPcts), 1) : null,
                'avg_form_b' => $formBPcts !== [] ? round(array_sum($formBPcts) / count($formBPcts), 1) : null,
                'avg_gain' => $gains !== [] ? round(array_sum($gains) / count($gains), 1) : null,
                'avg_readiness' => $readinessValues !== [] ? round(array_sum($readinessValues) / count($readinessValues), 1) : null,
                'open_interventions' => $openTotal,
                'completed_interventions' => $completedTotal,
            ],
            'bands' => $bands,
            'subjects' => $subjects,
            'students' => $rosterRows,
            'watchlist' => $watchlist,
            'subtopics' => $subtopics,
        ];
    }

    /** Prevent Excel CSV/spreadsheet formula injection on user-supplied strings. */
    private function safeCell(string $value): string
    {
        if (preg_match('/^\s*[=+\-@]/u', $value) === 1) {
            return "'{$value}";
        }

        return $value;
    }
}
