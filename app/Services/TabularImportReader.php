<?php

namespace App\Services;

use DateTimeInterface;
use Illuminate\Validation\ValidationException;
use OpenSpout\Reader\XLSX\Reader;
use RuntimeException;
use Throwable;

class TabularImportReader
{
    private const MAX_SCANNED_XLSX_ROWS = 2000;

    /**
     * Read a .csv or .xlsx upload into normalized header + row arrays.
     *
     * @param  list<string>  $expectedHeaders
     * @param  list<string>  $preferredSheets
     * @return array{
     *     format: 'csv'|'xlsx',
     *     headers: list<string>,
     *     rows: list<array{row_number: int, cells: list<string>}>
     * }
     */
    public function read(
        string $absolutePath,
        string $extension,
        array $expectedHeaders,
        array $preferredSheets = [],
        int $maxRows = 200,
        string $field = 'csv',
    ): array {
        $ext = strtolower(trim($extension, '. '));

        return $ext === 'xlsx'
            ? $this->readXlsx($absolutePath, $expectedHeaders, $preferredSheets, $maxRows, $field)
            : $this->readCsv($absolutePath, $maxRows, $field);
    }

    /**
     * @param  list<string>  $expectedHeaders
     * @param  list<string>  $preferredSheets
     * @return array{
     *     format: 'xlsx',
     *     headers: list<string>,
     *     rows: list<array{row_number: int, cells: list<string>}>
     * }
     */
    private function readXlsx(
        string $absolutePath,
        array $expectedHeaders,
        array $preferredSheets,
        int $maxRows,
        string $field,
    ): array {
        $reader = new Reader;

        try {
            $reader->open($absolutePath);

            $preferredLower = array_map('mb_strtolower', $preferredSheets);
            $expectedLower = array_map('mb_strtolower', $expectedHeaders);

            $targetSheetIndex = null;
            $headerMatchedSheetIndex = null;
            $firstSheetIndex = null;

            foreach ($reader->getSheetIterator() as $sheet) {
                $index = $sheet->getIndex();
                $firstSheetIndex ??= $index;

                if (in_array(mb_strtolower(trim($sheet->getName())), $preferredLower, true)) {
                    $targetSheetIndex = $index;

                    break;
                }

                foreach ($sheet->getRowIterator() as $firstRow) {
                    $firstCells = $this->normalizeXlsxHeader($firstRow->toArray(), count($expectedHeaders));
                    if (array_map('mb_strtolower', $firstCells) === $expectedLower) {
                        $headerMatchedSheetIndex ??= $index;
                    }

                    break;
                }
            }

            $chosenIndex = $targetSheetIndex ?? $headerMatchedSheetIndex ?? $firstSheetIndex;

            if ($chosenIndex === null) {
                throw ValidationException::withMessages([
                    $field => ['The Excel workbook contains no readable worksheets.'],
                ]);
            }

            $headers = [];
            $rows = [];
            $scanned = 0;

            foreach ($reader->getSheetIterator() as $sheet) {
                if ($sheet->getIndex() !== $chosenIndex) {
                    continue;
                }

                $rowNumber = 0;

                foreach ($sheet->getRowIterator() as $row) {
                    $rowNumber++;
                    $scanned++;

                    if ($scanned > self::MAX_SCANNED_XLSX_ROWS) {
                        break;
                    }

                    $raw = $row->toArray();

                    if ($rowNumber === 1) {
                        $headers = $this->normalizeXlsxHeader($raw, count($expectedHeaders));

                        continue;
                    }

                    $cells = array_map($this->stringifyCell(...), $raw);

                    if ($this->allBlank($cells)) {
                        continue;
                    }

                    $cells = $this->fitXlsxColumns($cells, count($headers));

                    foreach ($cells as $cell) {
                        if (str_contains($cell, "\0")) {
                            throw ValidationException::withMessages([
                                $field => ["Row {$rowNumber} contains an invalid null character."],
                            ]);
                        }
                    }

                    if (count($rows) >= $maxRows) {
                        throw ValidationException::withMessages([
                            $field => ["A single import may contain no more than {$maxRows} rows."],
                        ]);
                    }

                    $rows[] = [
                        'row_number' => $rowNumber,
                        'cells' => $cells,
                    ];
                }

                break;
            }
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable) {
            throw ValidationException::withMessages([
                $field => ['The Excel file could not be read. Upload a valid, unencrypted .xlsx workbook or UTF-8 .csv file.'],
            ]);
        } finally {
            try {
                $reader->close();
            } catch (Throwable) {
            }
        }

        if ($headers === []) {
            throw ValidationException::withMessages([
                $field => ['The Excel worksheet is empty.'],
            ]);
        }

        return [
            'format' => 'xlsx',
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    /**
     * @return array{
     *     format: 'csv',
     *     headers: list<string>,
     *     rows: list<array{row_number: int, cells: list<string>}>
     * }
     */
    private function readCsv(string $absolutePath, int $maxRows, string $field): array
    {
        $contents = file_get_contents($absolutePath);

        if ($contents === false) {
            throw new RuntimeException('The uploaded file could not be read.');
        }

        if (strlen($contents) > 2 * 1024 * 1024) {
            throw ValidationException::withMessages([
                $field => ['The uploaded file must not exceed 2 MB.'],
            ]);
        }

        if (! mb_check_encoding($contents, 'UTF-8')) {
            throw ValidationException::withMessages([
                $field => ['The CSV must use UTF-8 encoding.'],
            ]);
        }

        if (str_contains($contents, "\0")) {
            throw ValidationException::withMessages([
                $field => ['The CSV contains an invalid null character.'],
            ]);
        }

        $handle = fopen($absolutePath, 'rb');

        if ($handle === false) {
            throw new RuntimeException('The uploaded file could not be opened.');
        }

        try {
            $header = fgetcsv($handle, 0, ',', '"', '');

            if (! is_array($header)) {
                throw ValidationException::withMessages([
                    $field => ['The CSV is empty.'],
                ]);
            }

            $headers = array_map(fn (mixed $value): string => trim((string) $value), $header);

            if ($headers !== []) {
                $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]) ?? $headers[0];
            }

            $rows = [];
            $rowNumber = 1;

            while (($cells = fgetcsv($handle, 0, ',', '"', '')) !== false) {
                $rowNumber++;

                $stringCells = array_map(fn (mixed $value): string => (string) $value, $cells);

                if ($this->allBlank($stringCells)) {
                    continue;
                }

                if (count($rows) >= $maxRows) {
                    throw ValidationException::withMessages([
                        $field => ["A single import may contain no more than {$maxRows} rows."],
                    ]);
                }

                $rows[] = [
                    'row_number' => $rowNumber,
                    'cells' => $stringCells,
                ];
            }
        } finally {
            fclose($handle);
        }

        return [
            'format' => 'csv',
            'headers' => $headers,
            'rows' => $rows,
        ];
    }

    /**
     * @param  array<int, mixed>  $raw
     * @return list<string>
     */
    private function normalizeXlsxHeader(array $raw, int $expectedCount): array
    {
        $headers = array_values(array_map($this->stringifyCell(...), $raw));

        while (count($headers) > $expectedCount && trim(end($headers)) === '') {
            array_pop($headers);
        }

        if ($headers !== []) {
            $headers[0] = preg_replace('/^\xEF\xBB\xBF/', '', $headers[0]) ?? $headers[0];
        }

        return array_map('trim', $headers);
    }

    /**
     * Pad missing trailing blank cells and trim stray trailing blanks past expected column count.
     *
     * @param  list<string>  $cells
     * @return list<string>
     */
    private function fitXlsxColumns(array $cells, int $columnCount): array
    {
        while (count($cells) > $columnCount && trim(end($cells)) === '') {
            array_pop($cells);
        }

        while (count($cells) < $columnCount) {
            $cells[] = '';
        }

        return $cells;
    }

    private function stringifyCell(mixed $value): string
    {
        if ($value === null) {
            return '';
        }

        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }

        if ($value instanceof DateTimeInterface) {
            return $value->format('Y-m-d');
        }

        return (string) $value;
    }

    /**
     * @param  list<string>  $cells
     */
    private function allBlank(array $cells): bool
    {
        foreach ($cells as $cell) {
            if (trim($cell) !== '') {
                return false;
            }
        }

        return true;
    }
}
