<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Validation;
use App\Models\Alumni;
use App\Models\Announcement;
use App\Models\Opportunity;
use App\Models\TracerResponse;
use App\Services\AnalyticsService;
use App\Services\SettingsService;

final class DashboardController
{
    public function adminDashboard(): void
    {
        $filters = [
            'survey_year' => Validation::clean($_GET['survey_year'] ?? ''),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
            'exit_level' => Validation::clean($_GET['exit_level'] ?? ''),
        ];

        $metrics = AnalyticsService::getDashboardMetrics($filters);
        $sysStats = AnalyticsService::getAdminSystemStats();

        Response::view('admin/dashboard', [
            'pageTitle' => 'Administrator Dashboard',
            'breadcrumbs' => [['label' => 'Administrator Dashboard']],
            'filters' => $filters,
            'metrics' => $metrics,
            'sysStats' => $sysStats,
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(false),
            'extraScripts' => ['js/analytics.js', 'js/dashboard.js'],
        ]);
    }

    public function coordinatorDashboard(): void
    {
        $filters = [
            'survey_year' => Validation::clean($_GET['survey_year'] ?? ''),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
            'exit_level' => Validation::clean($_GET['exit_level'] ?? ''),
        ];

        $metrics = AnalyticsService::getDashboardMetrics($filters);

        Response::view('coordinator/dashboard', [
            'pageTitle' => 'Guidance & Career Coordinator Dashboard',
            'breadcrumbs' => [['label' => 'Coordinator Dashboard']],
            'filters' => $filters,
            'metrics' => $metrics,
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(false),
            'extraScripts' => ['js/analytics.js', 'js/dashboard.js'],
        ]);
    }

    public function alumniDashboard(): void
    {
        $auth = current_auth();
        $alumniId = (int) $auth['id'];
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/logout');
        }

        $activeYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $currentTracer = TracerResponse::findByAlumniAndYear($alumniId, $activeYear);
        $tracerHistory = TracerResponse::listByAlumni($alumniId);
        $latestSubmission = $tracerHistory[0] ?? null;

        $announcements = Announcement::listForPortal(['audience' => $alumnus['exit_level']], false, 4);
        $scholarships = Opportunity::listForPortal(['category' => 'Scholarship'], false, 4);
        $jobs = Opportunity::listForPortal(['category' => 'Job_Opening'], false, 4);
        $reunions = Opportunity::listForPortal(['category' => 'Reunion'], false, 2);

        Response::view('alumni/dashboard', [
            'pageTitle' => 'My Graduate Dashboard',
            'breadcrumbs' => [['label' => 'My Dashboard']],
            'alumnus' => $alumnus,
            'completionPercent' => Alumni::computeCompletionPercent($alumnus),
            'activeYear' => $activeYear,
            'surveyOpen' => SettingsService::get('survey_open', '1') === '1',
            'currentTracer' => $currentTracer,
            'latestSubmission' => $latestSubmission,
            'announcements' => $announcements,
            'scholarships' => $scholarships,
            'jobs' => $jobs,
            'reunions' => $reunions,
        ]);
    }
}
