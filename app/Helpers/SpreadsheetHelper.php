<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

final class SpreadsheetHelper
{
    /**
     * Parses a .csv or .xlsx file into [headers => string[], rows => array<int, array<int, string>>].
     */
    public static function readTabularFile(string $filePath, string $extension): array
    {
        $ext = strtolower(trim($extension, '.'));
        if ($ext === 'csv' || $ext === 'txt') {
            return self::readCsv($filePath);
        }
        if ($ext === 'xlsx') {
            return self::readXlsx($filePath);
        }
        throw new RuntimeException('Unsupported spreadsheet format. Please upload a .csv or .xlsx file.');
    }

    private static function readCsv(string $filePath): array
    {
        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to open uploaded CSV file.');
        }

        // Strip UTF-8 BOM if present
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        $headers = [];
        $rows = [];
        $lineNum = 0;

        while (($cols = fgetcsv($handle, 0, ',', '"', '\\')) !== false) {
            $lineNum++;
            $cleaned = array_map(static fn ($v): string => trim((string) ($v ?? '')), $cols);
            if (implode('', $cleaned) === '') {
                continue;
            }
            if ($headers === []) {
                $headers = $cleaned;
            } else {
                $rows[$lineNum] = $cleaned;
            }
        }
        fclose($handle);

        if ($headers === []) {
            throw new RuntimeException('The uploaded CSV file is empty or missing a header row.');
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    private static function readXlsx(string $filePath): array
    {
        if (!class_exists(\ZipArchive::class)) {
            throw new RuntimeException('Reading .xlsx files requires the PHP zip extension (ext-zip). Please upload a .csv file or enable extension=zip in php.ini.');
        }

        $zip = new \ZipArchive();
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('Unable to open .xlsx archive. Verify the file is a valid Excel workbook.');
        }

        $sharedStrings = [];
        $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($sharedXml !== false) {
            $sx = @simplexml_load_string($sharedXml);
            if ($sx !== false) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $sharedStrings[] = (string) $si->t;
                    } else {
                        $buf = '';
                        foreach ($si->r as $run) {
                            $buf .= (string) $run->t;
                        }
                        $sharedStrings[] = $buf;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();

        if ($sheetXml === false) {
            throw new RuntimeException('Worksheet 1 could not be found inside the .xlsx workbook.');
        }

        $sheet = @simplexml_load_string($sheetXml);
        if ($sheet === false || !isset($sheet->sheetData)) {
            throw new RuntimeException('Unable to parse worksheet XML in .xlsx workbook.');
        }

        $headers = [];
        $rows = [];
        $rowIndex = 0;

        foreach ($sheet->sheetData->row as $row) {
            $rowIndex++;
            $rowVals = [];
            $maxCol = -1;

            foreach ($row->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colLetters = preg_replace('/[^A-Z]/', '', strtoupper($ref)) ?: 'A';
                $colIdx = self::columnLettersToIndex($colLetters);
                $maxCol = max($maxCol, $colIdx);

                $type = (string) ($cell['t'] ?? '');
                $val = '';
                if ($type === 's') {
                    $sIdx = (int) ($cell->v ?? 0);
                    $val = $sharedStrings[$sIdx] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($cell->is->t ?? '');
                } else {
                    $val = (string) ($cell->v ?? '');
                }
                $rowVals[$colIdx] = trim($val);
            }

            if ($maxCol < 0) {
                continue;
            }
            $dense = [];
            for ($c = 0; $c <= $maxCol; $c++) {
                $dense[$c] = $rowVals[$c] ?? '';
            }
            if (implode('', $dense) === '') {
                continue;
            }

            if ($headers === []) {
                $headers = $dense;
            } else {
                $rows[$rowIndex] = $dense;
            }
        }

        if ($headers === []) {
            throw new RuntimeException('The uploaded .xlsx worksheet is empty.');
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    private static function columnLettersToIndex(string $letters): int
    {
        $idx = 0;
        $len = strlen($letters);
        for ($i = 0; $i < $len; $i++) {
            $idx = $idx * 26 + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $idx - 1);
    }

    public static function indexToColumnLetters(int $index): string
    {
        $letters = '';
        $n = $index + 1;
        while ($n > 0) {
            $rem = ($n - 1) % 26;
            $letters = chr(65 + $rem) . $letters;
            $n = intdiv($n - 1, 26);
        }
        return $letters;
    }

    /**
     * Generates an RFC-4180 UTF-8 CSV string (with UTF-8 BOM for clean Excel opening).
     */
    public static function toCsv(array $headers, array $rows): string
    {
        $fp = fopen('php://temp', 'r+b');
        fwrite($fp, "\xEF\xBB\xBF");
        fputcsv($fp, $headers, ',', '"', '\\');
        foreach ($rows as $row) {
            fputcsv($fp, array_values($row), ',', '"', '\\');
        }
        rewind($fp);
        $csv = (string) stream_get_contents($fp);
        fclose($fp);
        return $csv;
    }

    /**
     * Builds a real OpenXML .xlsx binary when ZipArchive is available,
     * or returns Excel-compatible SpreadsheetML XML (.xls) if ext-zip is absent.
     *
     * @return array{extension:string, mime:string, bytes:string}
     */
    public static function toExcel(string $sheetTitle, array $headers, array $rows): array
    {
        if (class_exists(\ZipArchive::class)) {
            $tmp = tempnam(sys_get_temp_dir(), 'ats_xlsx_');
            $zip = new \ZipArchive();
            if ($tmp !== false && $zip->open($tmp, \ZipArchive::OVERWRITE) === true) {
                $safeTitle = substr(preg_replace('/[^A-Za-z0-9 _-]/', '', $sheetTitle) ?: 'Report', 0, 31);
                $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?>'
                    . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                    . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                    . '<Default Extension="xml" ContentType="application/xml"/>'
                    . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                    . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                    . '</Types>');

                $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                    . '</Relationships>');

                $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?>'
                    . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                    . '<sheets><sheet name="' . htmlspecialchars($safeTitle, ENT_XML1) . '" sheetId="1" r:id="rId1"/></sheets>'
                    . '</workbook>');

                $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?>'
                    . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                    . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                    . '</Relationships>');

                $allRows = array_merge([$headers], $rows);
                $xml = '<?xml version="1.0" encoding="UTF-8"?>'
                    . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>';
                $rNum = 1;
                foreach ($allRows as $r) {
                    $xml .= '<row r="' . $rNum . '">';
                    $cIdx = 0;
                    foreach (array_values($r) as $cellVal) {
                        $cellRef = self::indexToColumnLetters($cIdx) . $rNum;
                        $strVal = (string) ($cellVal ?? '');
                        // Preserve leading-zero LRNs as inline strings
                        if ($rNum > 1 && is_numeric($strVal) && !str_starts_with($strVal, '0') && strlen($strVal) < 11) {
                            $xml .= '<c r="' . $cellRef . '"><v>' . $strVal . '</v></c>';
                        } else {
                            $xml .= '<c r="' . $cellRef . '" t="inlineStr"><is><t>'
                                . htmlspecialchars($strVal, ENT_XML1 | ENT_QUOTES, 'UTF-8')
                                . '</t></is></c>';
                        }
                        $cIdx++;
                    }
                    $xml .= '</row>';
                    $rNum++;
                }
                $xml .= '</sheetData></worksheet>';
                $zip->addFromString('xl/worksheets/sheet1.xml', $xml);
                $zip->close();

                $bytes = (string) file_get_contents($tmp);
                @unlink($tmp);

                return [
                    'extension' => 'xlsx',
                    'mime' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                    'bytes' => $bytes,
                ];
            }
        }

        // Fallback: SpreadsheetML 2003 XML (opens natively in Excel, LibreOffice, WPS)
        $safeTitle = substr(preg_replace('/[^A-Za-z0-9 _-]/', '', $sheetTitle) ?: 'Report', 0, 31);
        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
            . '<?mso-application progid="Excel.Sheet"?>' . "\n"
            . '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet">'
            . '<Worksheet ss:Name="' . htmlspecialchars($safeTitle, ENT_XML1) . '"><Table>';
        foreach (array_merge([$headers], $rows) as $r) {
            $xml .= '<Row>';
            foreach (array_values($r) as $cellVal) {
                $xml .= '<Cell><Data ss:Type="String">'
                    . htmlspecialchars((string) ($cellVal ?? ''), ENT_XML1 | ENT_QUOTES, 'UTF-8')
                    . '</Data></Cell>';
            }
            $xml .= '</Row>';
        }
        $xml .= '</Table></Worksheet></Workbook>';

        return [
            'extension' => 'xls',
            'mime' => 'application/vnd.ms-excel',
            'bytes' => $xml,
        ];
    }
}
