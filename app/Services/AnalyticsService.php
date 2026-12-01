<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use PDO;

final class AnalyticsService
{
    public const EXIT_KEYS = [
        'Higher_Education',
        'Employment',
        'Entrepreneurship',
        'Middle_Level_Skills',
        'Unemployed',
    ];

    /**
     * Computes comprehensive dashboard metrics and chart datasets from MySQL & vw_exit_summary.
     */
    public static function getDashboardMetrics(array $filters = []): array
    {
        $pdo = Database::connection();
        $defaultSurveyYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $surveyYear = isset($filters['survey_year']) && $filters['survey_year'] !== ''
            ? (int) $filters['survey_year']
            : $defaultSurveyYear;

        $batchYear = !empty($filters['batch_year']) ? (int) $filters['batch_year'] : null;
        $strand = !empty($filters['shs_strand']) ? trim((string) $filters['shs_strand']) : null;
        $exitLevel = !empty($filters['exit_level']) ? trim((string) $filters['exit_level']) : null;
        $k12ExitFilter = !empty($filters['k12_exit']) ? trim((string) $filters['k12_exit']) : null;

        // 1. Population counts on alumni_profiles
        $popWhere = ["ap.account_status = 'Active'"];
        $popParams = [];
        if ($batchYear !== null) {
            $popWhere[] = 'ap.batch_year = :batch_year';
            $popParams[':batch_year'] = $batchYear;
        }
        if ($strand !== null) {
            $popWhere[] = 'ap.shs_strand = :shs_strand';
            $popParams[':shs_strand'] = $strand;
        }
        if ($exitLevel !== null) {
            $popWhere[] = 'ap.exit_level = :exit_level';
            $popParams[':exit_level'] = $exitLevel;
        }
        $popWhereSql = 'WHERE ' . implode(' AND ', $popWhere);

        $popStmt = $pdo->prepare(
            "SELECT
                COUNT(*) AS total_alumni,
                SUM(CASE WHEN ap.exit_level = 'JHS_Completer' THEN 1 ELSE 0 END) AS total_jhs,
                SUM(CASE WHEN ap.exit_level = 'SHS_Graduate' THEN 1 ELSE 0 END) AS total_shs
             FROM alumni_profiles ap {$popWhereSql}"
        );
        $popStmt->execute($popParams);
        $popRow = $popStmt->fetch() ?: [];

        $totalAlumni = (int) ($popRow['total_alumni'] ?? 0);
        $totalJhs = (int) ($popRow['total_jhs'] ?? 0);
        $totalShs = (int) ($popRow['total_shs'] ?? 0);

        // 2. K-12 Exits & Alignment counts from mandatory SQL view vw_exit_summary
        $vwWhere = ['v.survey_year = :survey_year'];
        $vwParams = [':survey_year' => $surveyYear];
        if ($batchYear !== null) {
            $vwWhere[] = 'v.batch_year = :batch_year';
            $vwParams[':batch_year'] = $batchYear;
        }
        if ($strand !== null) {
            $vwWhere[] = 'v.shs_strand = :shs_strand';
            $vwParams[':shs_strand'] = $strand;
        }
        if ($exitLevel !== null) {
            $vwWhere[] = 'v.exit_level = :exit_level';
            $vwParams[':exit_level'] = $exitLevel;
        }
        if ($k12ExitFilter !== null) {
            $vwWhere[] = 'v.k12_exit = :k12_exit';
            $vwParams[':k12_exit'] = $k12ExitFilter;
        }
        $vwWhereSql = 'WHERE ' . implode(' AND ', $vwWhere);

        $exitCounts = array_fill_keys(self::EXIT_KEYS, 0);
        $alignedTotal = 0;
        $notAlignedTotal = 0;
        $determinedTotal = 0;

        $vwStmt = $pdo->prepare(
            "SELECT
                v.k12_exit,
                SUM(v.graduate_count) AS cnt,
                SUM(v.aligned_count) AS aligned_cnt,
                SUM(v.not_aligned_count) AS not_aligned_cnt,
                SUM(v.alignment_determined_count) AS det_cnt
             FROM vw_exit_summary v
             {$vwWhereSql}
             GROUP BY v.k12_exit"
        );
        $vwStmt->execute($vwParams);
        foreach ($vwStmt->fetchAll() as $r) {
            $k = (string) $r['k12_exit'];
            if (isset($exitCounts[$k])) {
                $exitCounts[$k] = (int) $r['cnt'];
            }
            $alignedTotal += (int) $r['aligned_cnt'];
            $notAlignedTotal += (int) $r['not_aligned_cnt'];
            $determinedTotal += (int) $r['det_cnt'];
        }

        $totalRespondents = array_sum($exitCounts);
        $nonRespondents = max(0, $totalAlumni - $totalRespondents);
        $responseRate = $totalAlumni > 0 ? round(($totalRespondents / $totalAlumni) * 100, 1) : 0.0;
        $alignmentRate = $determinedTotal > 0 ? round(($alignedTotal / $determinedTotal) * 100, 1) : 0.0;

        // 3. Alumni Population & Survey Response Rate by Batch Year
        $batchStmt = $pdo->prepare(
            "SELECT
                ap.batch_year,
                COUNT(*) AS total_graduates,
                SUM(CASE WHEN ap.exit_level = 'JHS_Completer' THEN 1 ELSE 0 END) AS jhs_count,
                SUM(CASE WHEN ap.exit_level = 'SHS_Graduate' THEN 1 ELSE 0 END) AS shs_count,
                COUNT(tr.tracer_id) AS respondents
             FROM alumni_profiles ap
             LEFT JOIN tracer_responses tr
               ON tr.alumni_id = ap.alumni_id AND tr.survey_year = :syear
             WHERE ap.account_status = 'Active'
             " . ($strand !== null ? ' AND ap.shs_strand = :st' : '') . "
             GROUP BY ap.batch_year
             ORDER BY ap.batch_year ASC"
        );
        $bParams = [':syear' => $surveyYear];
        if ($strand !== null) {
            $bParams[':st'] = $strand;
        }
        $batchStmt->execute($bParams);
        $byBatch = [];
        foreach ($batchStmt->fetchAll() as $b) {
            $tot = (int) $b['total_graduates'];
            $resp = (int) $b['respondents'];
            $byBatch[] = [
                'batch_year' => (int) $b['batch_year'],
                'total_graduates' => $tot,
                'jhs_count' => (int) $b['jhs_count'],
                'shs_count' => (int) $b['shs_count'],
                'respondents' => $resp,
                'non_respondents' => max(0, $tot - $resp),
                'response_rate' => $tot > 0 ? round(($resp / $tot) * 100, 1) : 0.0,
            ];
        }

        // 4. SHS Strand Outcomes, Response Rate & Strand Alignment Breakdown
        $strandAnalysis = self::getStrandAlignmentBreakdown([
            'survey_year' => $surveyYear,
            'batch_year' => $batchYear,
            'shs_strand' => $strand,
            'k12_exit' => $k12ExitFilter,
        ]);

        // 5. Annual Graduate Outcome Trends across Survey Years (from vw_exit_summary)
        $trendStmt = $pdo->query(
            'SELECT survey_year, k12_exit, SUM(graduate_count) AS cnt
             FROM vw_exit_summary
             GROUP BY survey_year, k12_exit
             ORDER BY survey_year ASC'
        );
        $trendsMap = [];
        foreach ($trendStmt->fetchAll() as $t) {
            $yr = (int) $t['survey_year'];
            if (!isset($trendsMap[$yr])) {
                $trendsMap[$yr] = array_merge(['survey_year' => $yr], array_fill_keys(self::EXIT_KEYS, 0));
            }
            $trendsMap[$yr][$t['k12_exit']] = (int) $t['cnt'];
        }

        return [
            'survey_year' => $surveyYear,
            'kpis' => [
                'total_alumni' => $totalAlumni,
                'total_jhs' => $totalJhs,
                'total_shs' => $totalShs,
                'respondents' => $totalRespondents,
                'non_respondents' => $nonRespondents,
                'response_rate' => $responseRate,
                'higher_education' => $exitCounts['Higher_Education'],
                'employment' => $exitCounts['Employment'],
                'entrepreneurship' => $exitCounts['Entrepreneurship'],
                'middle_level_skills' => $exitCounts['Middle_Level_Skills'],
                'unemployed' => $exitCounts['Unemployed'],
                'aligned_count' => $alignedTotal,
                'not_aligned_count' => $notAlignedTotal,
                'alignment_determined' => $determinedTotal,
                'alignment_rate' => $alignmentRate,
            ],
            'exit_distribution' => $exitCounts,
            'by_batch' => $byBatch,
            'by_strand' => $strandAnalysis,
            'annual_trends' => array_values($trendsMap),
        ];
    }

    /**
     * Dedicated SHS Strand-Alignment Analytics computation.
     * Formula: (Number of Strand-Aligned Graduates / Number of Respondents with a Determined Alignment) * 100
     */
    public static function getStrandAlignmentBreakdown(array $filters = []): array
    {
        $pdo = Database::connection();
        $defaultSurveyYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $surveyYear = isset($filters['survey_year']) && $filters['survey_year'] !== ''
            ? (int) $filters['survey_year']
            : $defaultSurveyYear;
        $batchYear = !empty($filters['batch_year']) ? (int) $filters['batch_year'] : null;
        $strandFilter = !empty($filters['shs_strand']) ? trim((string) $filters['shs_strand']) : null;
        $exitFilter = !empty($filters['k12_exit']) ? trim((string) $filters['k12_exit']) : null;

        // Configured active strands + any strand with alumni
        $strands = SettingsService::strands(false);
        $result = [];
        foreach ($strands as $st) {
            $code = (string) $st['strand_code'];
            if ($strandFilter !== null && $strandFilter !== $code) {
                continue;
            }
            $result[$code] = [
                'strand_code' => $code,
                'strand_name' => (string) $st['strand_name'],
                'track' => (string) $st['track'],
                'total_graduates' => 0,
                'respondents' => 0,
                'response_rate' => 0.0,
                'Higher_Education' => 0,
                'Employment' => 0,
                'Entrepreneurship' => 0,
                'Middle_Level_Skills' => 0,
                'Unemployed' => 0,
                'aligned_count' => 0,
                'not_aligned_count' => 0,
                'determined_count' => 0,
                'alignment_rate' => 0.0,
            ];
        }

        // Total SHS graduates per strand
        $popSql = "SELECT shs_strand, COUNT(*) AS cnt FROM alumni_profiles
                   WHERE account_status = 'Active' AND exit_level = 'SHS_Graduate' AND shs_strand IS NOT NULL AND shs_strand <> ''";
        $popParams = [];
        if ($batchYear !== null) {
            $popSql .= ' AND batch_year = :byr';
            $popParams[':byr'] = $batchYear;
        }
        if ($strandFilter !== null) {
            $popSql .= ' AND shs_strand = :st';
            $popParams[':st'] = $strandFilter;
        }
        $popSql .= ' GROUP BY shs_strand';
        $popStmt = $pdo->prepare($popSql);
        $popStmt->execute($popParams);
        foreach ($popStmt->fetchAll() as $pRow) {
            $code = (string) $pRow['shs_strand'];
            if (!isset($result[$code])) {
                $result[$code] = [
                    'strand_code' => $code,
                    'strand_name' => $code,
                    'track' => 'SHS',
                    'total_graduates' => 0,
                    'respondents' => 0,
                    'response_rate' => 0.0,
                    'Higher_Education' => 0,
                    'Employment' => 0,
                    'Entrepreneurship' => 0,
                    'Middle_Level_Skills' => 0,
                    'Unemployed' => 0,
                    'aligned_count' => 0,
                    'not_aligned_count' => 0,
                    'determined_count' => 0,
                    'alignment_rate' => 0.0,
                ];
            }
            $result[$code]['total_graduates'] = (int) $pRow['cnt'];
        }

        // Aggregate outcomes per strand from vw_exit_summary
        $vwSql = "SELECT shs_strand, k12_exit,
                         SUM(graduate_count) AS grad_cnt,
                         SUM(aligned_count) AS aligned_cnt,
                         SUM(not_aligned_count) AS not_aligned_cnt,
                         SUM(alignment_determined_count) AS det_cnt
                  FROM vw_exit_summary
                  WHERE exit_level = 'SHS_Graduate' AND survey_year = :syear";
        $vwParams = [':syear' => $surveyYear];
        if ($batchYear !== null) {
            $vwSql .= ' AND batch_year = :byr';
            $vwParams[':byr'] = $batchYear;
        }
        if ($strandFilter !== null) {
            $vwSql .= ' AND shs_strand = :st';
            $vwParams[':st'] = $strandFilter;
        }
        if ($exitFilter !== null) {
            $vwSql .= ' AND k12_exit = :kexit';
            $vwParams[':kexit'] = $exitFilter;
        }
        $vwSql .= ' GROUP BY shs_strand, k12_exit';

        $vwStmt = $pdo->prepare($vwSql);
        $vwStmt->execute($vwParams);
        foreach ($vwStmt->fetchAll() as $vRow) {
            $code = (string) $vRow['shs_strand'];
            if (!isset($result[$code])) {
                continue;
            }
            $exitKey = (string) $vRow['k12_exit'];
            $cnt = (int) $vRow['grad_cnt'];
            if (isset($result[$code][$exitKey])) {
                $result[$code][$exitKey] += $cnt;
            }
            $result[$code]['respondents'] += $cnt;
            $result[$code]['aligned_count'] += (int) $vRow['aligned_cnt'];
            $result[$code]['not_aligned_count'] += (int) $vRow['not_aligned_cnt'];
            $result[$code]['determined_count'] += (int) $vRow['det_cnt'];
        }

        foreach ($result as $code => &$row) {
            $row['response_rate'] = $row['total_graduates'] > 0
                ? round(($row['respondents'] / $row['total_graduates']) * 100, 1)
                : 0.0;
            $row['alignment_rate'] = $row['determined_count'] > 0
                ? round(($row['aligned_count'] / $row['determined_count']) * 100, 1)
                : 0.0;
        }
        unset($row);

        return array_values($result);
    }

    /**
     * Returns underlying graduate records behind chart segments for authorized staff drill-down.
     */
    public static function drillDownRecords(array $filters = [], int $limit = 100): array
    {
        $pdo = Database::connection();
        $where = ["ap.account_status = 'Active'"];
        $params = [];

        if (!empty($filters['survey_year'])) {
            $where[] = 'tr.survey_year = :survey_year';
            $params[':survey_year'] = (int) $filters['survey_year'];
        }
        if (!empty($filters['batch_year'])) {
            $where[] = 'ap.batch_year = :batch_year';
            $params[':batch_year'] = (int) $filters['batch_year'];
        }
        if (!empty($filters['shs_strand'])) {
            $where[] = 'ap.shs_strand = :shs_strand';
            $params[':shs_strand'] = $filters['shs_strand'];
        }
        if (!empty($filters['k12_exit'])) {
            $where[] = 'tr.k12_exit = :k12_exit';
            $params[':k12_exit'] = $filters['k12_exit'];
        }
        if (isset($filters['aligned']) && $filters['aligned'] !== '') {
            $where[] = 'tr.is_strand_aligned = :aligned';
            $params[':aligned'] = (int) $filters['aligned'];
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $limit = max(1, min(250, $limit));

        $stmt = $pdo->prepare(
            "SELECT tr.tracer_id, tr.survey_year, tr.k12_exit, tr.institution_or_company,
                    tr.course_or_job_title, tr.is_strand_aligned,
                    ap.alumni_id, ap.lrn, ap.full_name, ap.batch_year, ap.exit_level, ap.shs_strand
             FROM tracer_responses tr
             INNER JOIN alumni_profiles ap ON ap.alumni_id = tr.alumni_id
             {$whereSql}
             ORDER BY ap.batch_year DESC, ap.full_name ASC
             LIMIT {$limit}"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public static function getAdminSystemStats(): array
    {
        $pdo = Database::connection();
        $staffTotal = (int) $pdo->query("SELECT COUNT(*) FROM users WHERE account_status = 'Active'")->fetchColumn();
        $activeAlumni = (int) $pdo->query("SELECT COUNT(*) FROM alumni_profiles WHERE account_status = 'Active'")->fetchColumn();
        $archivedAlumni = (int) $pdo->query("SELECT COUNT(*) FROM alumni_profiles WHERE account_status <> 'Active'")->fetchColumn();
        $pendingResets = (int) $pdo->query('SELECT COUNT(*) FROM alumni_profiles WHERE password_reset_requested = 1')->fetchColumn();
        $recentAudits = $pdo->query('SELECT * FROM audit_logs ORDER BY created_at DESC, audit_id DESC LIMIT 8')->fetchAll();

        return [
            'staff_total' => $staffTotal,
            'active_alumni' => $activeAlumni,
            'inactive_or_archived' => $archivedAlumni,
            'pending_resets' => $pendingResets,
            'recent_audits' => $recentAudits,
            'recent_imports' => AlumniImportService::recentLogs(5),
        ];
    }
}
