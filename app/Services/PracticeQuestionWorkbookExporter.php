<?php

namespace App\Services;

use App\Models\Question;
use App\Models\TosDomain;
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
use OpenSpout\Writer\XLSX\Validation\CellReference;
use OpenSpout\Writer\XLSX\Validation\Rules\ListValidationRule;
use OpenSpout\Writer\XLSX\Writer;
use RuntimeException;
use Throwable;

class PracticeQuestionWorkbookExporter
{
    public function createTempWorkbook(): string
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'citirx-practice-template-');

        if ($tempBase === false) {
            throw new RuntimeException('Unable to create temporary workbook file.');
        }

        $tempPath = $tempBase.'.xlsx';
        @unlink($tempBase);

        $domains = TosDomain::query()
            ->with(['competencies' => fn ($query) => $query->orderBy('order_index')])
            ->orderBy('domain_number')
            ->get();

        $competencyRows = [];
        foreach ($domains as $domain) {
            foreach ($domain->competencies as $competency) {
                $competencyRows[] = [
                    $competency->competency_code,
                    $domain->domain_number.'. '.$domain->domain_name,
                    $competency->title,
                ];
            }
        }

        $options = new Options(
            FALLBACK_STYLE: new Style(
                fontSize: 11,
                fontColor: '29243D',
                fontName: 'Calibri',
                cellVerticalAlignment: CellVerticalAlignment::TOP,
                shouldWrapText: true,
            ),
            DEFAULT_ROW_HEIGHT: 22.0,
            properties: new Properties(
                title: 'CitiRx Practice Question Import Workbook',
                application: 'CitiRx',
                creator: 'CitiRx',
            ),
        );

        // Native Excel dropdowns on Questions tab (rows 2..201).
        if ($competencyRows !== []) {
            $lastCodeRow = count($competencyRows) + 1;
            $options->addValidation(
                0,
                2,
                0,
                201,
                new ListValidationRule(new CellReference(0, 2, 0, $lastCodeRow, true, 'Competency Codes')),
                sheetIndex: 0,
            );
        }

        $options->addValidation(6, 2, 6, 201, new ListValidationRule(['A', 'B', 'C', 'D']), sheetIndex: 0);
        $options->addValidation(8, 2, 8, 201, new ListValidationRule(Question::COGNITIVE_LEVELS), sheetIndex: 0);
        $options->addValidation(10, 2, 10, 201, new ListValidationRule(Question::SOURCE_RIGHTS_STATUSES), sheetIndex: 0);

        $headerBorder = new Border(
            new BorderPart(BorderName::BOTTOM, '5930BF', BorderWidth::MEDIUM, BorderStyle::SOLID),
        );

        $headerStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: 'FFFFFF',
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            shouldWrapText: true,
            border: $headerBorder,
            backgroundColor: '6840DE',
        );

        $guideTitleStyle = new Style(
            fontBold: true,
            fontSize: 13,
            fontColor: 'FFFFFF',
            fontName: 'Calibri',
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            backgroundColor: '6840DE',
        );

        $guideLabelStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: '5930BF',
            fontName: 'Calibri',
            backgroundColor: 'EEE9FF',
        );

        $writer = new Writer($options);

        try {
            $writer->openToFile($tempPath);

            // Tab 1: Questions (data entry with dropdowns)
            $questionsSheet = $writer->getCurrentSheet();
            $questionsSheet->setName('Questions');
            $questionsSheet->setSheetView(new SheetView(freezeRow: 2));
            foreach ([18, 42, 24, 24, 24, 24, 15, 42, 18, 34, 24] as $i => $width) {
                $questionsSheet->setColumnWidth((float) $width, $i + 1);
            }
            $writer->addRow(Row::fromValuesWithStyle(PracticeQuestionImportService::HEADERS, $headerStyle, height: 28.0));

            // Tab 2: Quick Guide
            $guideSheet = $writer->addNewSheetAndMakeItCurrent();
            $guideSheet->setName('Quick Guide');
            $guideSheet->setColumnWidth(26.0, 1);
            $guideSheet->setColumnWidth(84.0, 2);
            $writer->addRow(new Row([
                Cell::fromValue('CitiRx Practice Question Import Guide', $guideTitleStyle),
                Cell::fromValue('', $guideTitleStyle),
            ], height: 28.0));
            $options->mergeCells(0, 1, 1, 1, $guideSheet->getIndex());

            $guideSteps = [
                ['1. Enter questions', 'Open the Questions tab and start on row 2. Enter one question per row (up to 200 rows per file). Do not edit row 1 headers.'],
                ['2. Use the dropdowns', 'Click any cell in competency_code, correct_choice, cognitive_level, or copyright_permission to pick from the built-in dropdown list.'],
                ['3. Save & upload directly', 'Save this Excel (.xlsx) file and upload it directly on the Import Practice Questions page—no need to convert to CSV.'],
                ['4. Choices & rationale', 'All 4 answer choices (A–D) must be different. Explain why the correct choice is right in rationale (up to 2,000 characters).'],
                ['5. Source & rights', 'Identify the author/reference in source_reference. Use permission confirmed only when you hold rights to the content.'],
            ];

            foreach ($guideSteps as [$step, $description]) {
                $writer->addRow(new Row([
                    Cell::fromValue($step, $guideLabelStyle),
                    Cell::fromValue($description),
                ], height: 34.0));
            }

            // Tab 3: Competency Codes (powers the competency_code dropdown)
            $codesSheet = $writer->addNewSheetAndMakeItCurrent();
            $codesSheet->setName('Competency Codes');
            $codesSheet->setSheetView(new SheetView(freezeRow: 2));
            $codesSheet->setColumnWidth(18.0, 1);
            $codesSheet->setColumnWidth(36.0, 2);
            $codesSheet->setColumnWidth(64.0, 3);
            $writer->addRow(Row::fromValuesWithStyle(['competency_code', 'PhLE Subject', 'Competency Title'], $headerStyle, height: 26.0));

            foreach ($competencyRows as $codeRow) {
                $writer->addRow(Row::fromValues($codeRow, height: 22.0));
            }

            $writer->close();
        } catch (Throwable $exception) {
            @unlink($tempPath);

            throw $exception;
        }

        return $tempPath;
    }
}
