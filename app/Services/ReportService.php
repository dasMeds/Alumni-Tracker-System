<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;

final class ReportService
{
    public const REPORT_TYPES = [
        'overall' => 'A. Overall Alumni Population Report',
        'exits' => 'B. DepEd K–12 Four Exits Distribution Report',
        'batch' => 'C. Batch-Specific Graduate Tracer Report',
        'strand' => 'D. SHS Strand Outcome & Alignment Report',
        'annual' => 'E. Annual Graduate Tracer Comparison Report',
    ];

    /**
     * Generates structured report metadata, summary KPIs, headers, and tabular rows for Reports A–E.
     */
    public static function buildReport(string $type, array $filters = []): array
    {
        $pdo = Database::connection();
        $defaultYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $surveyYear = !empty($filters['survey_year']) ? (int) $filters['survey_year'] : $defaultYear;
        $batchYear = !empty($filters['batch_year']) ? (int) $filters['batch_year'] : null;
        $strand = !empty($filters['shs_strand']) ? trim((string) $filters['shs_strand']) : null;

        $metrics = AnalyticsService::getDashboardMetrics([
            'survey_year' => $surveyYear,
            'batch_year' => $batchYear,
            'shs_strand' => $strand,
        ]);
        $kpis = $metrics['kpis'];

        $scopeParts = ["Survey Year: {$surveyYear}"];
        if ($batchYear !== null) {
            $scopeParts[] = "Batch: {$batchYear}";
        }
        if ($strand !== null) {
            $scopeParts[] = "SHS Strand: {$strand}";
        }
        $subtitle = implode(' | ', $scopeParts);

        switch ($type) {
            case 'overall':
                $headers = ['Batch Year', 'JHS Completers (G10)', 'SHS Graduates (G12)', 'Total Alumni', 'Tracer Respondents', 'Response Rate'];
                $rows = [];
                foreach ($metrics['by_batch'] as $b) {
                    if ($batchYear !== null && (int) $b['batch_year'] !== $batchYear) {
                        continue;
                    }
                    $rows[] = [
                        'Batch ' . $b['batch_year'],
                        $b['jhs_count'],
                        $b['shs_count'],
                        $b['total_graduates'],
                        $b['respondents'],
                        number_format((float) $b['response_rate'], 1) . '%',
                    ];
                }
                return [
                    'type' => 'overall',
                    'title' => self::REPORT_TYPES['overall'],
                    'subtitle' => $subtitle,
                    'summary' => [
                        'Total Registered Alumni' => $kpis['total_alumni'],
                        'JHS Completers' => $kpis['total_jhs'],
                        'SHS Graduates' => $kpis['total_shs'],
                        'Overall Response Rate' => $kpis['response_rate'] . '%',
                    ],
                    'headers' => $headers,
                    'rows' => $rows,
                    'metrics' => $metrics,
                ];

            case 'exits':
                $headers = ['K-12 Outcome Category', 'Graduate Count', 'Share of Respondents (%)'];
                $rows = [];
                $respTotal = max(1, (int) $kpis['respondents']);
                foreach ($metrics['exit_distribution'] as $exitCode => $cnt) {
                    $pct = $kpis['respondents'] > 0 ? round(($cnt / $respTotal) * 100, 1) : 0.0;
                    $rows[] = [
                        k12_exit_label($exitCode),
                        $cnt,
                        number_format($pct, 1) . '%',
                    ];
                }
                return [
                    'type' => 'exits',
                    'title' => self::REPORT_TYPES['exits'],
                    'subtitle' => $subtitle,
                    'summary' => [
                        'Total Respondents' => $kpis['respondents'],
                        'Higher Education' => $kpis['higher_education'],
                        'Employment' => $kpis['employment'],
                        'Entrepreneurship' => $kpis['entrepreneurship'],
                        'Middle-Level Skills' => $kpis['middle_level_skills'],
                        'Unemployed' => $kpis['unemployed'],
                    ],
                    'headers' => $headers,
                    'rows' => $rows,
                    'metrics' => $metrics,
                ];

            case 'batch':
                $headers = ['Batch', 'Population', 'Respondents', 'Nonrespondents', 'Response Rate', 'Higher Ed', 'Employed', 'Business', 'TESDA', 'Unemployed'];
                $vwStmt = $pdo->prepare(
                    'SELECT batch_year, k12_exit, SUM(graduate_count) AS cnt
                     FROM vw_exit_summary
                     WHERE survey_year = :syear' . ($strand !== null ? ' AND shs_strand = :st' : '') . '
                     GROUP BY batch_year, k12_exit'
                );
                $vParams = [':syear' => $surveyYear];
                if ($strand !== null) {
                    $vParams[':st'] = $strand;
                }
                $vwStmt->execute($vParams);
                $batchExits = [];
                foreach ($vwStmt->fetchAll() as $vr) {
                    $batchExits[(int) $vr['batch_year']][$vr['k12_exit']] = (int) $vr['cnt'];
                }

                $rows = [];
                foreach ($metrics['by_batch'] as $b) {
                    $yr = (int) $b['batch_year'];
                    if ($batchYear !== null && $yr !== $batchYear) {
                        continue;
                    }
                    $ex = $batchExits[$yr] ?? [];
                    $rows[] = [
                        'Batch ' . $yr,
                        $b['total_graduates'],
                        $b['respondents'],
                        $b['non_respondents'],
                        number_format((float) $b['response_rate'], 1) . '%',
                        $ex['Higher_Education'] ?? 0,
                        $ex['Employment'] ?? 0,
                        $ex['Entrepreneurship'] ?? 0,
                        $ex['Middle_Level_Skills'] ?? 0,
                        $ex['Unemployed'] ?? 0,
                    ];
                }
                return [
                    'type' => 'batch',
                    'title' => self::REPORT_TYPES['batch'],
                    'subtitle' => $subtitle,
                    'summary' => [
                        'Alumni Population' => $kpis['total_alumni'],
                        'Respondents' => $kpis['respondents'],
                        'Nonrespondents' => $kpis['non_respondents'],
                        'Response Rate' => $kpis['response_rate'] . '%',
                    ],
                    'headers' => $headers,
                    'rows' => $rows,
                    'metrics' => $metrics,
                ];

            case 'strand':
                $headers = ['SHS Strand', 'Graduates', 'Respondents', 'Higher Ed', 'Employed', 'Business', 'TESDA', 'Unemployed', 'Aligned', 'Alignment %'];
                $rows = [];
                foreach ($metrics['by_strand'] as $s) {
                    $rows[] = [
                        $s['strand_code'],
                        $s['total_graduates'],
                        $s['respondents'],
                        $s['Higher_Education'],
                        $s['Employment'],
                        $s['Entrepreneurship'],
                        $s['Middle_Level_Skills'],
                        $s['Unemployed'],
                        $s['aligned_count'] . '/' . $s['determined_count'],
                        $s['determined_count'] > 0 ? number_format((float) $s['alignment_rate'], 1) . '%' : 'N/A',
                    ];
                }
                return [
                    'type' => 'strand',
                    'title' => self::REPORT_TYPES['strand'],
                    'subtitle' => $subtitle,
                    'summary' => [
                        'SHS Graduates' => $kpis['total_shs'],
                        'Aligned Graduates' => $kpis['aligned_count'],
                        'Not Aligned' => $kpis['not_aligned_count'],
                        'SHS Alignment Rate' => $kpis['alignment_rate'] . '%',
                    ],
                    'headers' => $headers,
                    'rows' => $rows,
                    'metrics' => $metrics,
                ];

            case 'annual':
            default:
                $headers = ['Survey Year', 'Total Respondents', 'Higher Education', 'Employment', 'Entrepreneurship', 'Middle-Level Skills', 'Unemployed'];
                $rows = [];
                foreach ($metrics['annual_trends'] as $tr) {
                    $tot = (int) $tr['Higher_Education'] + (int) $tr['Employment'] + (int) $tr['Entrepreneurship']
                        + (int) $tr['Middle_Level_Skills'] + (int) $tr['Unemployed'];
                    $rows[] = [
                        'SY ' . $tr['survey_year'],
                        $tot,
                        $tr['Higher_Education'],
                        $tr['Employment'],
                        $tr['Entrepreneurship'],
                        $tr['Middle_Level_Skills'],
                        $tr['Unemployed'],
                    ];
                }
                return [
                    'type' => 'annual',
                    'title' => self::REPORT_TYPES['annual'],
                    'subtitle' => 'Multi-Year Annual Tracer Comparison',
                    'summary' => [
                        'Active Survey Year' => $surveyYear,
                        'Active Year Respondents' => $kpis['respondents'],
                        'Active Response Rate' => $kpis['response_rate'] . '%',
                    ],
                    'headers' => $headers,
                    'rows' => $rows,
                    'metrics' => $metrics,
                ];
        }
    }
}
