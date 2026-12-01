<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Validation;
use App\Services\AnalyticsService;
use App\Services\SettingsService;

final class CoordinatorController
{
    public function strandAnalytics(): void
    {
        $defaultYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $filters = [
            'survey_year' => Validation::clean($_GET['survey_year'] ?? (string) $defaultYear),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
            'k12_exit' => Validation::clean($_GET['k12_exit'] ?? ''),
            'aligned' => Validation::clean($_GET['aligned'] ?? ''),
        ];

        $strandBreakdown = AnalyticsService::getStrandAlignmentBreakdown($filters);
        $metrics = AnalyticsService::getDashboardMetrics(array_merge($filters, ['exit_level' => 'SHS_Graduate']));
        $drillDown = AnalyticsService::drillDownRecords($filters, 100);

        Response::view('coordinator/analytics', [
            'pageTitle' => 'SHS Strand-Alignment Analytics',
            'breadcrumbs' => [
                ['label' => 'Analytics', 'url' => '/coordinator/analytics'],
                ['label' => 'SHS Strand Alignment'],
            ],
            'filters' => $filters,
            'metrics' => $metrics,
            'strandBreakdown' => $strandBreakdown,
            'drillDown' => $drillDown,
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(false),
            'extraScripts' => ['js/analytics.js'],
        ]);
    }

    public function drillDownJson(): void
    {
        $filters = [
            'survey_year' => Validation::clean($_GET['survey_year'] ?? ''),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
            'k12_exit' => Validation::clean($_GET['k12_exit'] ?? ''),
            'aligned' => Validation::clean($_GET['aligned'] ?? ''),
        ];

        $rows = AnalyticsService::drillDownRecords($filters, 150);
        Response::json([
            'ok' => true,
            'count' => count($rows),
            'records' => $rows,
        ]);
    }
}
