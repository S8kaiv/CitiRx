<?php

namespace App\Services;

use App\Models\Cohort;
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

class EnrolledStudentWorkbookExporter
{
    public function createTempWorkbook(): string
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'citirx-student-roster-');

        if ($tempBase === false) {
            throw new RuntimeException('Unable to create temporary Excel template.');
        }

        $tempPath = $tempBase.'.xlsx';
        @unlink($tempBase);

        $activeCohorts = Cohort::query()
            ->active()
            ->orderByDesc('academic_year')
            ->orderBy('cohort_name')
            ->get(['cohort_name', 'academic_year', 'class_code']);

        $options = new Options(
            FALLBACK_STYLE: new Style(
                fontSize: 11,
                fontColor: '29243D',
                fontName: 'Calibri',
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
            ),
            DEFAULT_ROW_HEIGHT: 22.0,
            properties: new Properties(
                title: 'CitiRx Official Student Roster Template',
                application: 'CitiRx',
                creator: 'CitiRx',
            ),
        );

        // Native Excel dropdown on cohort_name column (col 4, rows 2..501) backed by "Active Cohorts" tab.
        if ($activeCohorts->isNotEmpty()) {
            $lastCohortRow = $activeCohorts->count() + 1;
            $options->addValidation(
                4,
                2,
                4,
                501,
                new ListValidationRule(new CellReference(0, 2, 0, $lastCohortRow, true, 'Active Cohorts')),
                sheetIndex: 0,
            );
        }

        $headerStyle = new Style(
            fontBold: true,
            fontSize: 10,
            fontColor: 'FFFFFF',
            fontName: 'Calibri',
            cellAlignment: CellAlignment::LEFT,
            cellVerticalAlignment: CellVerticalAlignment::CENTER,
            border: new Border(
                new BorderPart(BorderName::BOTTOM, '5930BF', BorderWidth::MEDIUM, BorderStyle::SOLID),
            ),
            backgroundColor: '6840DE',
        );

        $sampleStyle = new Style(
            fontSize: 10,
            fontColor: '655F75',
            fontName: 'Calibri',
            backgroundColor: 'FAF9F6',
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

            // Tab 1: Students
            $studentsSheet = $writer->getCurrentSheet();
            $studentsSheet->setName('Students');
            $studentsSheet->setSheetView(new SheetView(freezeRow: 2));
            $studentsSheet->setColumnWidth(18, 1);
            $studentsSheet->setColumnWidth(22, 2);
            $studentsSheet->setColumnWidth(20, 3);
            $studentsSheet->setColumnWidth(22, 4);
            $studentsSheet->setColumnWidth(30, 5);

            $writer->addRow(Row::fromValuesWithStyle(EnrolledStudentImportService::HEADERS, $headerStyle, height: 28.0));

            // Helpful sample row (instructed to overwrite/delete before uploading).
            $writer->addRow(Row::fromValuesWithStyle([
                '22-QC00123',
                'Juan',
                'Santos',
                'Dela Cruz',
                $activeCohorts->first()?->cohort_name ?? '',
            ], $sampleStyle));

            // Tab 2: Instructions
            $guideSheet = $writer->addNewSheetAndMakeItCurrent();
            $guideSheet->setName('Instructions');
            $guideSheet->setColumnWidth(22, 1);
            $guideSheet->setColumnWidth(72, 2);

            $writer->addRow(Row::fromValuesWithStyle(['Field / Rule', 'How to Fill Out This Template'], $headerStyle, height: 26.0));
            $instructions = [
                ['student_id (Required)', 'Official WCC student number in format YY-QCNNNNN (example: 22-QC00123). Must be unique.'],
                ['first_name (Required)', 'Student official first name. Letters, spaces, hyphens, apostrophes, and periods only (no numbers).'],
                ['middle_name (Optional)', 'Student middle name (leave blank if none). No numbers allowed.'],
                ['last_name (Required)', 'Student official last name. No numbers allowed.'],
                ['cohort_name (Optional)', 'Pick an active cohort from the dropdown, or leave blank to assign later (or select a default cohort on the upload screen).'],
                ['How Students Sign Up', 'Students go to the CitiRx Register page and enter their Student Number, First Name, Last Name, email, and their own password. CitiRx verifies their identity against this list before creating their account.'],
                ['Before Uploading', 'Replace or delete the sample row (22-QC00123) before uploading your real class list.'],
            ];
            foreach ($instructions as [$label, $detail]) {
                $writer->addRow(new Row([
                    Cell::fromValue($label, $guideLabelStyle),
                    Cell::fromValue($detail),
                ]));
            }

            // Tab 3: Active Cohorts (backs the Excel dropdown)
            $cohortsSheet = $writer->addNewSheetAndMakeItCurrent();
            $cohortsSheet->setName('Active Cohorts');
            $cohortsSheet->setColumnWidth(32, 1);
            $cohortsSheet->setColumnWidth(16, 2);
            $cohortsSheet->setColumnWidth(18, 3);

            $writer->addRow(Row::fromValuesWithStyle(['Cohort Name', 'Academic Year', 'Class Code'], $headerStyle, height: 26.0));
            foreach ($activeCohorts as $cohort) {
                $writer->addRow(Row::fromValues([
                    $cohort->cohort_name,
                    $cohort->academic_year,
                    $cohort->class_code ?? '',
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
}
