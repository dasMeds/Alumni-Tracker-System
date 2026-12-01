<?php

declare(strict_types=1);

namespace App\Helpers;

/**
 * Lightweight, zero-dependency PDF 1.4 Generator for Official SGC / Division Tracer Reports.
 */
final class PdfExporter
{
    public static function generateReportPdf(
        string $schoolName,
        string $divisionName,
        string $reportTitle,
        string $subtitle,
        array $summaryStats,
        array $headers,
        array $rows,
        array $signatories
    ): string {
        $lines = [];
        $lines[] = ['size' => 9, 'bold' => false, 'text' => 'REPUBLIC OF THE PHILIPPINES - DEPARTMENT OF EDUCATION'];
        $lines[] = ['size' => 9, 'bold' => false, 'text' => strtoupper($divisionName)];
        $lines[] = ['size' => 13, 'bold' => true, 'text' => strtoupper($schoolName)];
        $lines[] = ['size' => 11, 'bold' => true, 'text' => $reportTitle];
        $lines[] = ['size' => 9, 'bold' => false, 'text' => $subtitle . ' | Generated: ' . date('Y-m-d H:i')];
        $lines[] = ['size' => 9, 'bold' => false, 'text' => str_repeat('=', 96)];

        if ($summaryStats !== []) {
            $lines[] = ['size' => 10, 'bold' => true, 'text' => 'SUMMARY INDICATORS'];
            $statBuf = [];
            foreach ($summaryStats as $label => $val) {
                $statBuf[] = "{$label}: {$val}";
                if (count($statBuf) === 3) {
                    $lines[] = ['size' => 9, 'bold' => false, 'text' => implode('   |   ', $statBuf)];
                    $statBuf = [];
                }
            }
            if ($statBuf !== []) {
                $lines[] = ['size' => 9, 'bold' => false, 'text' => implode('   |   ', $statBuf)];
            }
            $lines[] = ['size' => 9, 'bold' => false, 'text' => str_repeat('-', 96)];
        }

        // Compute fixed-width ASCII table columns so Courier renders crisp aligned columns
        $colCount = max(1, count($headers));
        $maxTotalWidth = 96;
        $colWidth = max(8, intdiv($maxTotalWidth - ($colCount - 1) * 2, $colCount));

        $formatRow = static function (array $cells) use ($colWidth, $colCount): string {
            $parts = [];
            for ($i = 0; $i < $colCount; $i++) {
                $raw = self::toLatin1((string) ($cells[$i] ?? ''));
                if (strlen($raw) > $colWidth) {
                    $raw = substr($raw, 0, $colWidth - 1) . '.';
                }
                $parts[] = str_pad($raw, $colWidth, ' ', STR_PAD_RIGHT);
            }
            return implode('  ', $parts);
        };

        if ($headers !== []) {
            $lines[] = ['size' => 8, 'bold' => true, 'mono' => true, 'text' => $formatRow($headers)];
            $lines[] = ['size' => 8, 'bold' => false, 'mono' => true, 'text' => str_repeat('-', min(98, $colCount * ($colWidth + 2)))];
            if ($rows === []) {
                $lines[] = ['size' => 9, 'bold' => false, 'text' => 'No records matched the selected report parameters.'];
            } else {
                foreach ($rows as $r) {
                    $lines[] = ['size' => 8, 'bold' => false, 'mono' => true, 'text' => $formatRow(array_values($r))];
                }
            }
        }

        $lines[] = ['size' => 9, 'bold' => false, 'text' => ''];
        $lines[] = ['size' => 9, 'bold' => false, 'text' => str_repeat('-', 96)];
        $lines[] = [
            'size' => 8,
            'bold' => true,
            'text' => sprintf(
                'Prepared by: %-24s   Reviewed by: %-24s   Approved by: %s',
                substr((string) ($signatories['prepared_by'] ?? 'Guidance Coordinator'), 0, 24),
                substr((string) ($signatories['reviewed_by'] ?? 'SHS Asst. Principal'), 0, 24),
                substr((string) ($signatories['approved_by'] ?? 'School Principal'), 0, 24)
            ),
        ];

        // Paginate into Landscape Letter (792 x 612 pt) pages
        $pages = [];
        $curPage = [];
        $y = 565;
        foreach ($lines as $ln) {
            $step = ($ln['size'] ?? 9) + 5;
            if ($y - $step < 42) {
                $pages[] = $curPage;
                $curPage = [];
                $y = 565;
            }
            $ln['y'] = $y;
            $curPage[] = $ln;
            $y -= $step;
        }
        if ($curPage !== [] || $pages === []) {
            $pages[] = $curPage;
        }

        return self::compilePdfDocument($pages);
    }

    private static function toLatin1(string $str): string
    {
        $clean = str_replace(['—', '–', '•', '÷', '×'], ['-', '-', '*', '/', 'x'], $str);
        if (function_exists('iconv')) {
            $conv = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $clean);
            if ($conv !== false) {
                return $conv;
            }
        }
        return preg_replace('/[^\x20-\x7E]/', '', $clean) ?? $clean;
    }

    private static function escapePdfText(string $text): string
    {
        $latin = self::toLatin1($text);
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $latin);
    }

    private static function compilePdfDocument(array $pages): string
    {
        $objects = [];
        // 1: Catalog, 2: Pages, 3: Helvetica, 4: Helvetica-Bold, 5: Courier, 6: Courier-Bold
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>';
        $objects[5] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier >>';
        $objects[6] = '<< /Type /Font /Subtype /Type1 /BaseFont /Courier-Bold >>';

        $kids = [];
        $nextId = 7;
        $totalPages = count($pages);

        foreach ($pages as $idx => $pageLines) {
            $pageObjId = $nextId++;
            $streamObjId = $nextId++;
            $kids[] = "{$pageObjId} 0 R";

            $stream = "BT\n";
            // Navy header accent bar
            $contentStream = "0 0 0.596 rg\n36 580 720 4 re f\n0.83 0.68 0 rg\n36 577 720 2 re f\n0 0 0 rg\n";
            $contentStream .= $stream;

            foreach ($pageLines as $ln) {
                $isMono = !empty($ln['mono']);
                $isBold = !empty($ln['bold']);
                $fontRef = $isMono ? ($isBold ? '/F4' : '/F3') : ($isBold ? '/F2' : '/F1');
                $size = (int) ($ln['size'] ?? 9);
                $yPos = (int) $ln['y'];
                $escaped = self::escapePdfText((string) $ln['text']);
                $contentStream .= "1 0 0 1 36 {$yPos} Tm {$fontRef} {$size} Tf ({$escaped}) Tj\n";
            }

            $pageLabel = 'Page ' . ($idx + 1) . ' of ' . $totalPages;
            $contentStream .= "1 0 0 1 700 24 Tm /F1 8 Tf ({$pageLabel}) Tj\nET";

            $len = strlen($contentStream);
            $objects[$streamObjId] = "<< /Length {$len} >>\nstream\n{$contentStream}\nendstream";
            $objects[$pageObjId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 792 612] "
                . "/Resources << /Font << /F1 3 0 R /F2 4 0 R /F3 5 0 R /F4 6 0 R >> >> "
                . "/Contents {$streamObjId} 0 R >>";
        }

        $objects[2] = '<< /Type /Pages /Kids [' . implode(' ', $kids) . '] /Count ' . count($kids) . ' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefPos = strlen($pdf);
        $maxId = max(array_keys($objects));
        $pdf .= "xref\n0 " . ($maxId + 1) . "\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $off = $offsets[$i] ?? 0;
            $pdf .= sprintf("%010d 00000 n \n", $off);
        }
        $pdf .= "trailer\n<< /Size " . ($maxId + 1) . " /Root 1 0 R >>\nstartxref\n{$xrefPos}\n%%EOF";

        return $pdf;
    }
}
