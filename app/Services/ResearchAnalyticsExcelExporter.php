<?php

namespace App\Services;

use App\Models\ResearchParticipant;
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
use OpenSpout\Writer\AutoFilter;
use OpenSpout\Writer\Common\Entity\Sheet;
use OpenSpout\Writer\XLSX\Entity\SheetView;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Properties;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Throwable;

class ResearchAnalyticsExcelExporter
{
    private const COLOR_PRIMARY = '6840DE';

    private const COLOR_PRIMARY_TINT = 'EEE9FF';

    private const COLOR_PRIMARY_INK = '5930BF';

    private const COLOR_INK = '29243D';

    private const COLOR_MUTED = '655F75';

    private const COLOR_SURFACE = 'FFFFFF';

    private const COLOR_ZEBRA = 'FAF9F6';

    private const COLOR_HEADER_BG = 'F6F4FA';

    private const COLOR_LINE = 'E5E1EC';

    private const COLOR_LINE_STRONG = 'C1B9CF';

    private const COLOR_SUCCESS_BG = 'E6F7EF';

    private const COLOR_SUCCESS_INK = '156B45';

    private const COLOR_DANGER_BG = 'FDECEF';

    private const COLOR_DANGER_INK = '9F1239';

    private const COLOR_WARNING_BG = 'FEF5E1';

    private const COLOR_WARNING_INK = '92400E';

    private Border $cellBorder;

    private Border $headerBorder;

    private Border $sectionBorder;

    private Style $titleStyle;

    private Style $sectionStyle;

    private Style $headerLeftStyle;

    private Style $headerRightStyle;

    private Style $metaLabelStyle;

    private Style $metaValueStyle;

    /**
     * Build a styled, multi-sheet .xlsx workbook from fullReport().
     * Caller should return it with deleteFileAfterSend(true).
     *
     * @param  array<string, mixed>  $report
     */
    public function createTempWorkbook(array $report): string
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'citirx-analytics-');

        if ($tempBase === false) {
            throw new RuntimeException('Unable to create temporary export file.');
        }

        $tempPath = $tempBase.'.xlsx';
        @unlink($tempBase);

        $this->initStyles();

        $options = new Options(
            FALLBACK_STYLE: new Style(
                fontSize: 11,
                fontColor: self::COLOR_INK,
                fontName: 'Calibri',
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
            ),
            DEFAULT_ROW_HEIGHT: 21.0,
            properties: new Properties(
                title: 'CitiRx Research Analytics Report',
                subject: 'Aggregate PhLE Research Analytics',
                application: 'CitiRx',
                creator: 'CitiRx Admin',
            ),
        );

        $writer = new Writer($options);

        try {
            $writer->openToFile($tempPath);

            $this->writeSummarySheet($writer, $options, $report);
            $this->writeDomainsSheet($writer, $options, $report);
            $this->writeCohortsSheet($writer, $options, $report);
            $this->writeReadinessAndFunnelSheet($writer, $options, $report);

            $writer->close();
        } catch (Throwable $exception) {
            @unlink($tempPath);

            throw $exception;
        }

        return $tempPath;
    }

    private function initStyles(): void
    {
        $this->cellBorder = new Border(
            new BorderPart(BorderName::TOP, self::COLOR_LINE, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::BOTTOM, self::COLOR_LINE, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::LEFT, self::COLOR_LINE, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::RIGHT, self::COLOR_LINE, BorderWidth::THIN, BorderStyle::SOLID),
        );

        $this->headerBorder = new Border(
            new BorderPart(BorderName::TOP, self::COLOR_LINE_STRONG, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::BOTTOM, self::COLOR_LINE_STRONG, BorderWidth::MEDIUM, BorderStyle::SOLID),
            new BorderPart(BorderName::LEFT, self::COLOR_LINE, BorderWidth::THIN, BorderStyle::SOLID),
            new BorderPart(BorderName::RIGHT, self::COLOR_LINE, BorderWidth::THIN, BorderStyle::SOLID),
        );

        $this->sectionBorder = new Border(
            new BorderPart(BorderName::BOTTOM, self::COLOR_PRIMARY_INK, BorderWidth::THIN, BorderStyle::SOLID),
        );

        $this->titleStyle = new Style(
            fontBold: true,
            fontSize: 14,
            fontColor: self::COLOR_SURFACE,
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            backgroundColor: self::COLOR_PRIMARY,
        );

        $this->sectionStyle = new Style(
            fontBold: true,
            fontSize: 11,
            fontColor: self::COLOR_PRIMARY_INK,
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            border: $this->sectionBorder,
            backgroundColor: self::COLOR_PRIMARY_TINT,
        );

        $this->headerLeftStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: self::COLOR_INK,
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            shouldWrapText: true,
            border: $this->headerBorder,
            backgroundColor: self::COLOR_HEADER_BG,
        );

        $this->headerRightStyle = $this->headerLeftStyle->withCellAlignment(CellAlignment::RIGHT);

        $this->metaLabelStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: self::COLOR_MUTED,
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            border: $this->cellBorder,
            backgroundColor: self::COLOR_ZEBRA,
        );

        $this->metaValueStyle = new Style(
            fontSize: 10,
            fontColor: self::COLOR_INK,
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            shouldWrapText: true,
            border: $this->cellBorder,
            backgroundColor: self::COLOR_SURFACE,
        );
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function writeSummarySheet(Writer $writer, Options $options, array $report): void
    {
        $sheet = $writer->getCurrentSheet();
        $sheet->setName('Summary & Wilcoxon');
        $this->applyColumnWidths($sheet, [34, 14, 14, 14, 12, 12, 12]);

        $sheetIndex = $sheet->getIndex();
        $row = 0;

        $row = $this->addTitleBanner($writer, $options, $sheetIndex, $row, 'CitiRx Research Analytics Report', 7);

        $metaRows = [
            ['Generated at', $report['generated_at']->toDayDateTimeString()],
            ['Form A (Pre-test) version', $report['form_versions']['pre_test']],
            ['Form B (Post-test) version', $report['form_versions']['post_test']],
            ['Privacy guardrail', 'Aggregate data only. No individual student identities or raw responses are included.'],
        ];

        foreach ($metaRows as [$label, $value]) {
            $row++;
            $cells = [
                Cell::fromValue($this->safeCell($label), $this->metaLabelStyle),
                Cell::fromValue($this->safeCell($value), $this->metaValueStyle),
            ];
            for ($i = 2; $i < 7; $i++) {
                $cells[] = Cell::fromValue('', $this->metaValueStyle);
            }
            $writer->addRow(new Row($cells, height: 21.0));
            $options->mergeCells(1, $row, 6, $row, $sheetIndex);
        }

        $row = $this->addBlankRow($writer, $row);

        foreach ([
            'primary' => 'Primary Analysis · Complete Cases (all 100 post-test items answered)',
            'sensitivity' => 'Sensitivity Analysis · All Finalized Pairs',
        ] as $key => $heading) {
            $analysis = $report[$key];
            $wilcoxon = $analysis['wilcoxon'];

            $row = $this->addSectionBanner($writer, $options, $sheetIndex, $row, $heading, 7);

            $row++;
            $writer->addRow(new Row([
                Cell::fromValue('Measure', $this->headerLeftStyle),
                Cell::fromValue('N', $this->headerRightStyle),
                Cell::fromValue('Mean (%)', $this->headerRightStyle),
                Cell::fromValue('Median (%)', $this->headerRightStyle),
                Cell::fromValue('SD', $this->headerRightStyle),
                Cell::fromValue('Min (%)', $this->headerRightStyle),
                Cell::fromValue('Max (%)', $this->headerRightStyle),
            ], height: 25.0));

            $measures = [
                ['Pre-test (Form A)', $analysis['pre'], false],
                ['Post-test (Form B)', $analysis['post'], false],
                ['Score Change (Post - Pre)', $analysis['diff'], true],
            ];

            foreach ($measures as $idx => [$label, $stats, $isDiff]) {
                $row++;
                $zebra = $idx % 2 === 1;
                $writer->addRow(new Row([
                    Cell::fromValue($label, $this->textStyle($zebra, bold: $isDiff)),
                    $this->intCell($stats['n'], $zebra, bold: $isDiff),
                    $isDiff ? $this->signedChangeCell($stats['mean'], $zebra) : $this->decimalCell($stats['mean'], 2, $zebra),
                    $isDiff ? $this->signedChangeCell($stats['median'], $zebra) : $this->decimalCell($stats['median'], 2, $zebra),
                    $this->decimalCell($stats['sd'], 2, $zebra),
                    $this->decimalCell($stats['min'], 2, $zebra),
                    $this->decimalCell($stats['max'], 2, $zebra),
                ], height: 22.0));
            }

            $row = $this->addBlankRow($writer, $row);

            $row++;
            $writer->addRow(new Row([
                Cell::fromValue('Wilcoxon Signed-Rank Test', $this->headerLeftStyle),
                Cell::fromValue('Value', $this->headerRightStyle),
                Cell::fromValue('', $this->headerLeftStyle),
                Cell::fromValue('', $this->headerLeftStyle),
                Cell::fromValue('', $this->headerLeftStyle),
                Cell::fromValue('', $this->headerLeftStyle),
                Cell::fromValue('', $this->headerLeftStyle),
            ], height: 24.0));
            $options->mergeCells(1, $row, 6, $row, $sheetIndex);

            $isSig = $wilcoxon['n'] > 0 && $wilcoxon['p_value'] < 0.05;
            $wilcoxonRows = [
                ['Input pairs', $this->intCell($wilcoxon['input_n'], false)],
                ['Nonzero pairs (N)', $this->intCell($wilcoxon['n'], true)],
                ['Zero differences', $this->intCell($wilcoxon['zero_differences'], false)],
                ['W+ (positive rank sum)', $this->decimalCell($wilcoxon['w_plus'], 2, true)],
                ['W- (negative rank sum)', $this->decimalCell($wilcoxon['w_minus'], 2, false)],
                ['W statistic', $this->decimalCell($wilcoxon['w_statistic'], 2, true, bold: true)],
                ['Z score', $this->decimalCell($wilcoxon['z'], 6, false)],
                [
                    'Two-sided p-value',
                    $this->decimalCell(
                        $wilcoxon['p_value'],
                        6,
                        true,
                        bold: true,
                        bg: $isSig ? self::COLOR_SUCCESS_BG : null,
                        fg: $isSig ? self::COLOR_SUCCESS_INK : null,
                    ),
                ],
                ['Method', Cell::fromValue($this->safeCell($wilcoxon['method']), $this->textStyle(false))],
            ];

            foreach ($wilcoxonRows as $idx => [$metricLabel, $valueCell]) {
                $row++;
                $zebra = $idx % 2 === 1;
                $padStyle = $valueCell->style ?? $this->textStyle($zebra);
                $cells = [
                    Cell::fromValue($metricLabel, $this->textStyle($zebra, bold: $metricLabel === 'Two-sided p-value')),
                    $valueCell,
                ];
                for ($i = 2; $i < 7; $i++) {
                    $cells[] = Cell::fromValue('', $padStyle);
                }
                $writer->addRow(new Row($cells, height: 21.0));
                $options->mergeCells(1, $row, 6, $row, $sheetIndex);
            }

            $row = $this->addBlankRow($writer, $row);
        }
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function writeDomainsSheet(Writer $writer, Options $options, array $report): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('PhLE Subjects');
        $this->applyColumnWidths($sheet, [24, 10, 38, 10, 13, 13, 13, 13, 15, 13, 14, 16, 15]);
        $sheet->setSheetView(new SheetView(freezeRow: 3));

        $sheetIndex = $sheet->getIndex();
        $row = 0;

        $row = $this->addTitleBanner($writer, $options, $sheetIndex, $row, 'PhLE Subject Analysis — Primary & Sensitivity', 13);

        $row++;
        $writer->addRow(new Row([
            Cell::fromValue('Population', $this->headerLeftStyle),
            Cell::fromValue('Domain #', $this->headerRightStyle),
            Cell::fromValue('PhLE Subject', $this->headerLeftStyle),
            Cell::fromValue('Pairs', $this->headerRightStyle),
            Cell::fromValue('Pre Mean (%)', $this->headerRightStyle),
            Cell::fromValue('Pre Median (%)', $this->headerRightStyle),
            Cell::fromValue('Post Mean (%)', $this->headerRightStyle),
            Cell::fromValue('Post Median (%)', $this->headerRightStyle),
            Cell::fromValue('Mean Change (%)', $this->headerRightStyle),
            Cell::fromValue('W Statistic', $this->headerRightStyle),
            Cell::fromValue('Raw p-value', $this->headerRightStyle),
            Cell::fromValue('Bonferroni Adj. p', $this->headerRightStyle),
            Cell::fromValue('Significant (α=.05)', $this->headerLeftStyle->withCellAlignment(CellAlignment::CENTER)),
        ], height: 28.0));

        $idx = 0;
        foreach ([
            'primary' => 'Primary (Complete)',
            'sensitivity' => 'Sensitivity (All Finalized)',
        ] as $key => $populationLabel) {
            foreach ($report[$key]['per_domain'] as $domain) {
                $row++;
                $zebra = $idx % 2 === 1;
                $sig = (bool) $domain['significant_at_05'];

                $writer->addRow(new Row([
                    Cell::fromValue($populationLabel, $this->textStyle($zebra)),
                    $this->intCell($domain['domain_number'], $zebra),
                    Cell::fromValue($this->safeCell($domain['domain_name']), $this->textStyle($zebra, bold: true)),
                    $this->intCell($domain['n_pairs'], $zebra),
                    $this->decimalCell($domain['pre']['mean'], 2, $zebra),
                    $this->decimalCell($domain['pre']['median'], 2, $zebra),
                    $this->decimalCell($domain['post']['mean'], 2, $zebra),
                    $this->decimalCell($domain['post']['median'], 2, $zebra),
                    $this->signedChangeCell($domain['diff']['mean'], $zebra),
                    $this->decimalCell($domain['wilcoxon']['w_statistic'], 2, $zebra),
                    $this->decimalCell($domain['wilcoxon']['p_value'], 6, $zebra),
                    $this->decimalCell($domain['bonferroni_p_value'], 6, $zebra),
                    Cell::fromValue(
                        $sig ? 'Yes' : 'No',
                        $this->badgeStyle($sig ? self::COLOR_SUCCESS_BG : ($zebra ? self::COLOR_ZEBRA : self::COLOR_SURFACE), $sig ? self::COLOR_SUCCESS_INK : self::COLOR_MUTED, bold: $sig),
                    ),
                ], height: 22.0));

                $idx++;
            }
        }

        if ($row > 2) {
            $sheet->setAutoFilter(new AutoFilter(0, 2, 12, $row));
        }
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function writeCohortsSheet(Writer $writer, Options $options, array $report): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('Cohort Summaries');
        $this->applyColumnWidths($sheet, [16, 34, 15, 16, 16, 15, 15, 18]);
        $sheet->setSheetView(new SheetView(freezeRow: 3));

        $sheetIndex = $sheet->getIndex();
        $row = 0;

        $row = $this->addTitleBanner($writer, $options, $sheetIndex, $row, 'Cohort Participation & Score Change Summary', 8);

        $row++;
        $writer->addRow(new Row([
            Cell::fromValue('Academic Year', $this->headerLeftStyle),
            Cell::fromValue('Cohort', $this->headerLeftStyle),
            Cell::fromValue('Enrolled', $this->headerRightStyle),
            Cell::fromValue('Pre-test Done', $this->headerRightStyle),
            Cell::fromValue('Post-test Final', $this->headerRightStyle),
            Cell::fromValue('Paired Final', $this->headerRightStyle),
            Cell::fromValue('Complete Pairs', $this->headerRightStyle),
            Cell::fromValue('Avg Change (%)', $this->headerRightStyle),
        ], height: 28.0));

        foreach ($report['cohorts'] as $idx => $cohort) {
            $row++;
            $zebra = $idx % 2 === 1;

            $writer->addRow(new Row([
                Cell::fromValue($this->safeCell($cohort['academic_year']), $this->textStyle($zebra)),
                Cell::fromValue($this->safeCell($cohort['cohort_name']), $this->textStyle($zebra, bold: true)),
                $this->intCell($cohort['enrolled_students'], $zebra),
                $this->intCell($cohort['pre_completed'], $zebra),
                $this->intCell($cohort['post_finalized'], $zebra),
                $this->intCell($cohort['paired_finalized'], $zebra),
                $this->intCell($cohort['paired_complete'], $zebra, bold: true),
                $this->signedChangeCell($cohort['mean_change_complete'], $zebra),
            ], height: 22.0));
        }

        if ($row > 2) {
            $sheet->setAutoFilter(new AutoFilter(0, 2, 7, $row));
        }
    }

    /**
     * @param  array<string, mixed>  $report
     */
    private function writeReadinessAndFunnelSheet(Writer $writer, Options $options, array $report): void
    {
        $sheet = $writer->addNewSheetAndMakeItCurrent();
        $sheet->setName('Readiness & Funnel');
        $this->applyColumnWidths($sheet, [44, 14, 14, 14, 16]);

        $sheetIndex = $sheet->getIndex();
        $row = 0;

        $row = $this->addTitleBanner($writer, $options, $sheetIndex, $row, 'Readiness Accuracy, Participant Scope & Sample Funnel', 5);
        $row = $this->addBlankRow($writer, $row);

        // 1. Readiness Prediction Accuracy
        $row = $this->addSectionBanner($writer, $options, $sheetIndex, $row, 'Readiness Prediction Accuracy (Predicted vs. Actual Mock Board)', 5);
        $row++;
        $writer->addRow(new Row([
            Cell::fromValue('Population', $this->headerLeftStyle),
            Cell::fromValue('N', $this->headerRightStyle),
            Cell::fromValue('MAE', $this->headerRightStyle),
            Cell::fromValue('RMSE', $this->headerRightStyle),
            Cell::fromValue('Mean Error', $this->headerRightStyle),
        ], height: 25.0));

        foreach ([
            'primary' => 'Primary complete cases',
            'sensitivity' => 'All finalized pairs (sensitivity)',
        ] as $idx => $label) {
            $key = $idx;
            $zebra = $key === 'sensitivity';
            $r = $report['readiness'][$key];
            $row++;
            $writer->addRow(new Row([
                Cell::fromValue($label, $this->textStyle($zebra, bold: $key === 'primary')),
                $this->intCell($r['n'], $zebra),
                $this->decimalCell($r['mae'], 4, $zebra),
                $this->decimalCell($r['rmse'], 4, $zebra),
                $this->decimalCell($r['mean_error'], 4, $zebra),
            ], height: 22.0));
        }

        $row = $this->addBlankRow($writer, $row);

        // 2. Official Participant Scope
        $row = $this->addSectionBanner($writer, $options, $sheetIndex, $row, 'Official Participant Scope', 5);
        $row++;
        $writer->addRow(new Row([
            Cell::fromValue('Study Status', $this->headerLeftStyle),
            Cell::fromValue('Students', $this->headerRightStyle),
            Cell::fromValue('', $this->headerLeftStyle),
            Cell::fromValue('', $this->headerLeftStyle),
            Cell::fromValue('', $this->headerLeftStyle),
        ], height: 24.0));
        $options->mergeCells(1, $row, 4, $row, $sheetIndex);

        $idx = 0;
        foreach ($report['eligibility']['participant_status_counts'] as $status => $total) {
            $row++;
            $zebra = $idx % 2 === 1;
            $valCell = $this->intCell($total, $zebra, bold: true);
            $writer->addRow(new Row([
                Cell::fromValue($this->safeCell(ResearchParticipant::label($status)), $this->textStyle($zebra)),
                $valCell,
                Cell::fromValue('', $valCell->style),
                Cell::fromValue('', $valCell->style),
                Cell::fromValue('', $valCell->style),
            ], height: 21.0));
            $options->mergeCells(1, $row, 4, $row, $sheetIndex);
            $idx++;
        }

        $row = $this->addBlankRow($writer, $row);

        // 3. Post-test Submission Breakdown
        $row = $this->addSectionBanner($writer, $options, $sheetIndex, $row, 'Post-test Submission Breakdown', 5);
        $row++;
        $writer->addRow(new Row([
            Cell::fromValue('Submission Outcome', $this->headerLeftStyle),
            Cell::fromValue('Attempts', $this->headerRightStyle),
            Cell::fromValue('', $this->headerLeftStyle),
            Cell::fromValue('', $this->headerLeftStyle),
            Cell::fromValue('', $this->headerLeftStyle),
        ], height: 24.0));
        $options->mergeCells(1, $row, 4, $row, $sheetIndex);

        $idx = 0;
        foreach ([
            'manual_complete' => 'Manual · all items answered',
            'manual_incomplete' => 'Manual · some items blank',
            'expired_complete' => 'Timer expired · all answered',
            'expired_incomplete' => 'Timer expired · some blank',
            'unknown' => 'Missing / legacy reason',
            'total' => 'Total finalized post-tests',
        ] as $key => $label) {
            $row++;
            $isTotal = $key === 'total';
            $zebra = $idx % 2 === 1;
            $valCell = $this->intCell(
                $report['breakdown'][$key],
                $zebra,
                bold: $isTotal,
                bg: $isTotal ? self::COLOR_HEADER_BG : null,
            );
            $writer->addRow(new Row([
                Cell::fromValue($label, $this->textStyle($zebra, bold: $isTotal, bg: $isTotal ? self::COLOR_HEADER_BG : null)),
                $valCell,
                Cell::fromValue('', $valCell->style),
                Cell::fromValue('', $valCell->style),
                Cell::fromValue('', $valCell->style),
            ], height: 21.0));
            $options->mergeCells(1, $row, 4, $row, $sheetIndex);
            $idx++;
        }

        $row = $this->addBlankRow($writer, $row);

        // 4. Sample Funnel & Exclusions
        $row = $this->addSectionBanner($writer, $options, $sheetIndex, $row, 'Sample Funnel & Exclusions', 5);
        $row++;
        $writer->addRow(new Row([
            Cell::fromValue('Metric', $this->headerLeftStyle),
            Cell::fromValue('Count', $this->headerRightStyle),
            Cell::fromValue('', $this->headerLeftStyle),
            Cell::fromValue('', $this->headerLeftStyle),
            Cell::fromValue('', $this->headerLeftStyle),
        ], height: 24.0));
        $options->mergeCells(1, $row, 4, $row, $sheetIndex);

        $idx = 0;
        foreach ([
            'pre_candidates' => 'All completed pre-test candidates',
            'post_candidates' => 'All finalized post-test candidates',
            'pre_completed' => 'Eligible pre-test participants',
            'post_finalized' => 'Eligible post-test participants',
            'paired_finalized' => 'Eligible chronological pairs',
            'paired_complete' => 'Primary complete-case pairs',
            'pre_only' => 'Eligible pre-test only',
            'post_only' => 'Eligible post-test only',
            'excluded_pre_missing_version' => 'Excluded pre-tests: missing version',
            'excluded_pre_wrong_version' => 'Excluded pre-tests: wrong version',
            'excluded_post_missing_version' => 'Excluded post-tests: missing version',
            'excluded_post_wrong_version' => 'Excluded post-tests: wrong version',
            'excluded_pre_integrity' => 'Excluded pre-tests: integrity failure',
            'excluded_post_integrity' => 'Excluded post-tests: integrity failure',
            'excluded_duplicate_pre' => 'Excluded duplicate pre-tests',
            'excluded_duplicate_post' => 'Excluded duplicate post-tests',
            'excluded_invalid_chronology' => 'Excluded: invalid chronology',
            'excluded_pre_participant_scope' => 'Excluded pre-tests: participant scope',
            'excluded_post_participant_scope' => 'Excluded post-tests: participant scope',
        ] as $key => $label) {
            $row++;
            $zebra = $idx % 2 === 1;
            $val = (int) $report['funnel'][$key];
            $isHighlight = $key === 'paired_complete';
            $isWarn = str_starts_with($key, 'excluded_') && $val > 0;
            $bg = $isHighlight ? self::COLOR_PRIMARY_TINT : ($isWarn ? self::COLOR_WARNING_BG : null);
            $fg = $isHighlight ? self::COLOR_PRIMARY_INK : ($isWarn ? self::COLOR_WARNING_INK : null);

            $valCell = $this->intCell($val, $zebra, bold: $isHighlight || $isWarn, bg: $bg, fg: $fg);
            $writer->addRow(new Row([
                Cell::fromValue($label, $this->textStyle($zebra, bold: $isHighlight, bg: $bg, fg: $fg)),
                $valCell,
                Cell::fromValue('', $valCell->style),
                Cell::fromValue('', $valCell->style),
                Cell::fromValue('', $valCell->style),
            ], height: 21.0));
            $options->mergeCells(1, $row, 4, $row, $sheetIndex);
            $idx++;
        }
    }

    /**
     * @param  list<int|float>  $widths
     */
    private function applyColumnWidths(Sheet $sheet, array $widths): void
    {
        foreach ($widths as $index => $width) {
            $sheet->setColumnWidth((float) $width, $index + 1);
        }
    }

    private function addTitleBanner(
        Writer $writer,
        Options $options,
        int $sheetIndex,
        int $row,
        string $title,
        int $colSpan,
    ): int {
        $row++;
        $cells = [Cell::fromValue($title, $this->titleStyle)];
        for ($i = 1; $i < $colSpan; $i++) {
            $cells[] = Cell::fromValue('', $this->titleStyle);
        }
        $writer->addRow(new Row($cells, height: 30.0));
        $options->mergeCells(0, $row, $colSpan - 1, $row, $sheetIndex);

        return $row;
    }

    private function addSectionBanner(
        Writer $writer,
        Options $options,
        int $sheetIndex,
        int $row,
        string $heading,
        int $colSpan,
    ): int {
        $row++;
        $cells = [Cell::fromValue($heading, $this->sectionStyle)];
        for ($i = 1; $i < $colSpan; $i++) {
            $cells[] = Cell::fromValue('', $this->sectionStyle);
        }
        $writer->addRow(new Row($cells, height: 24.0));
        $options->mergeCells(0, $row, $colSpan - 1, $row, $sheetIndex);

        return $row;
    }

    private function addBlankRow(Writer $writer, int $row): int
    {
        $row++;
        $writer->addRow(Row::fromValues([], height: 10.0));

        return $row;
    }

    private function textStyle(
        bool $zebra,
        bool $bold = false,
        ?string $bg = null,
        ?string $fg = null,
    ): Style {
        return new Style(
            fontBold: $bold,
            fontSize: 11,
            fontColor: $fg ?? self::COLOR_INK,
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            border: $this->cellBorder,
            backgroundColor: $bg ?? ($zebra ? self::COLOR_ZEBRA : self::COLOR_SURFACE),
        );
    }

    private function badgeStyle(string $bg, string $fg, bool $bold = false): Style
    {
        return new Style(
            fontBold: $bold,
            fontSize: 10,
            fontColor: $fg,
            fontName: 'Calibri',
            cellAlignment: CellAlignment::CENTER,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            border: $this->cellBorder,
            backgroundColor: $bg,
        );
    }

    private function intCell(
        int|float|null $value,
        bool $zebra,
        bool $bold = false,
        ?string $bg = null,
        ?string $fg = null,
    ): Cell {
        if ($value === null) {
            return $this->dashCell($zebra);
        }

        return Cell::fromValue(
            (int) $value,
            new Style(
                fontBold: $bold,
                fontSize: 11,
                fontColor: $fg ?? self::COLOR_INK,
                fontName: 'Calibri',
                cellAlignment: CellAlignment::RIGHT,
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                border: $this->cellBorder,
                backgroundColor: $bg ?? ($zebra ? self::COLOR_ZEBRA : self::COLOR_SURFACE),
                format: '#,##0',
            ),
        );
    }

    private function decimalCell(
        int|float|null $value,
        int $decimals,
        bool $zebra,
        bool $bold = false,
        ?string $bg = null,
        ?string $fg = null,
    ): Cell {
        if ($value === null) {
            return $this->dashCell($zebra);
        }

        $format = '0.'.str_repeat('0', $decimals);

        return Cell::fromValue(
            (float) $value,
            new Style(
                fontBold: $bold,
                fontSize: 11,
                fontColor: $fg ?? self::COLOR_INK,
                fontName: 'Calibri',
                cellAlignment: CellAlignment::RIGHT,
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                border: $this->cellBorder,
                backgroundColor: $bg ?? ($zebra ? self::COLOR_ZEBRA : self::COLOR_SURFACE),
                format: $format,
            ),
        );
    }

    private function signedChangeCell(int|float|null $value, bool $zebra): Cell
    {
        if ($value === null) {
            return $this->dashCell($zebra);
        }

        $num = (float) $value;
        $bg = match (true) {
            $num > 0 => self::COLOR_SUCCESS_BG,
            $num < 0 => self::COLOR_DANGER_BG,
            default => $zebra ? self::COLOR_ZEBRA : self::COLOR_SURFACE,
        };
        $fg = match (true) {
            $num > 0 => self::COLOR_SUCCESS_INK,
            $num < 0 => self::COLOR_DANGER_INK,
            default => self::COLOR_INK,
        };

        return Cell::fromValue(
            $num,
            new Style(
                fontBold: true,
                fontSize: 11,
                fontColor: $fg,
                fontName: 'Calibri',
                cellAlignment: CellAlignment::RIGHT,
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                border: $this->cellBorder,
                backgroundColor: $bg,
                format: '+0.00;-0.00;0.00',
            ),
        );
    }

    private function dashCell(bool $zebra): Cell
    {
        return Cell::fromValue(
            '—',
            new Style(
                fontSize: 11,
                fontColor: self::COLOR_MUTED,
                fontName: 'Calibri',
                cellAlignment: CellAlignment::CENTER,
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                border: $this->cellBorder,
                backgroundColor: $zebra ? self::COLOR_ZEBRA : self::COLOR_SURFACE,
            ),
        );
    }

    /**
     * Neutralize spreadsheet formula injection in text cells.
     */
    private function safeCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return preg_match('/^\s*[=+\-@]/u', $text) === 1
            ? "'{$text}"
            : $text;
    }
}
