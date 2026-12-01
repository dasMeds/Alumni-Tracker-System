<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Validation;
use App\Models\Alumni;
use App\Models\TracerResponse;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\SettingsService;
use App\Services\TracerService;

final class TracerController
{
    public function showSurvey(): void
    {
        $auth = current_auth();
        $alumniId = (int) $auth['id'];
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/logout');
        }

        $activeYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $policy = TracerService::checkSubmissionPolicy($alumniId, $activeYear);
        $currentResponse = TracerResponse::findByAlumniAndYear($alumniId, $activeYear);
        $history = TracerResponse::listByAlumni($alumniId);

        Response::view('tracer/survey', [
            'pageTitle' => 'K–12 Four Exits Graduate Tracer Survey',
            'breadcrumbs' => [
                ['label' => 'My Dashboard', 'url' => '/alumni/dashboard'],
                ['label' => 'Tracer Survey'],
            ],
            'alumnus' => $alumnus,
            'surveyYear' => $activeYear,
            'policy' => $policy,
            'currentResponse' => $currentResponse,
            'history' => $history,
            'justSubmitted' => isset($_GET['submitted']) && $_GET['submitted'] === '1',
            'extraScripts' => ['js/tracer-form.js'],
        ]);
    }

    public function submitSurvey(): void
    {
        $auth = current_auth();
        $alumniId = (int) $auth['id'];
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/logout');
        }

        set_old_input($_POST);
        $result = TracerService::submit($alumnus, $_POST);

        if (!$result['ok']) {
            Response::redirect('/alumni/tracer', null, implode(' ', $result['errors'] ?? ['Validation failed.']));
        }

        clear_old_input();
        $msg = !empty($result['is_update'])
            ? 'Your annual graduate tracer response has been updated!'
            : 'Thank you! Your K–12 Four Exits Tracer Survey has been submitted.';

        Response::redirect('/alumni/tracer?submitted=1', $msg);
    }

    // -------------------------------------------------------------------------
    // Coordinator & Admin Tracer Management Views
    // -------------------------------------------------------------------------
    public function coordinatorIndex(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $filters = [
            'q' => Validation::clean($_GET['q'] ?? ''),
            'survey_year' => Validation::clean($_GET['survey_year'] ?? ''),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'exit_level' => Validation::clean($_GET['exit_level'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
            'k12_exit' => Validation::clean($_GET['k12_exit'] ?? ''),
            'is_strand_aligned' => Validation::clean($_GET['is_strand_aligned'] ?? ''),
        ];

        $pager = TracerResponse::paginateAll($filters, $page, 20);

        Response::view('coordinator/tracer_index', [
            'pageTitle' => 'Graduate Tracer Survey Responses',
            'breadcrumbs' => [
                ['label' => 'Tracer Monitoring'],
            ],
            'filters' => $filters,
            'pager' => $pager,
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(false),
            'activeSurveyYear' => (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y')),
        ]);
    }

    public function coordinatorShow(array $params): void
    {
        $tracerId = (int) ($params['id'] ?? 0);
        $record = TracerResponse::findById($tracerId);
        if ($record === null) {
            Response::redirect('/coordinator/tracer', null, 'Tracer submission record not found.');
        }

        $versions = TracerResponse::versionHistoryByAlumni((int) $record['alumni_id']);

        Response::view('coordinator/tracer_show', [
            'pageTitle' => 'Tracer Response — ' . $record['full_name'],
            'breadcrumbs' => [
                ['label' => 'Tracer Responses', 'url' => '/coordinator/tracer'],
                ['label' => $record['full_name'] . ' (' . $record['survey_year'] . ')'],
            ],
            'record' => $record,
            'versions' => $versions,
        ]);
    }

    public function nonRespondents(): void
    {
        $defaultYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $surveyYear = !empty($_GET['survey_year']) ? (int) $_GET['survey_year'] : $defaultYear;
        $page = max(1, (int) ($_GET['page'] ?? 1));

        $filters = [
            'q' => Validation::clean($_GET['q'] ?? ''),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'exit_level' => Validation::clean($_GET['exit_level'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
        ];

        $pager = TracerResponse::paginateNonRespondents($surveyYear, $filters, $page, 20);

        Response::view('coordinator/non_respondents', [
            'pageTitle' => "Missing / Nonrespondent Alumni ({$surveyYear})",
            'breadcrumbs' => [
                ['label' => 'Tracer Responses', 'url' => '/coordinator/tracer'],
                ['label' => 'Nonrespondents'],
            ],
            'surveyYear' => $surveyYear,
            'filters' => $filters,
            'pager' => $pager,
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(false),
        ]);
    }

    public function sendSurveyReminders(): void
    {
        $surveyYear = (int) ($_POST['survey_year'] ?? SettingsService::get('active_survey_year', date('Y')));
        $pager = TracerResponse::paginateNonRespondents($surveyYear, [], 1, 5000);
        $sent = 0;

        foreach ($pager['items'] as $item) {
            NotificationService::notifyAlumni(
                (int) $item['alumni_id'],
                "Reminder: Complete Your {$surveyYear} Graduate Tracer Survey",
                "Dear {$item['full_name']}, please take 2 minutes to submit your {$surveyYear} K-12 Four Exits Tracer Survey.",
                'survey_followup',
                '/alumni/tracer'
            );
            $sent++;
        }

        AuditService::log('SEND_SURVEY_REMINDERS', 'tracer', 'year:' . $surveyYear, "Sent in-app survey reminders to {$sent} nonrespondents");
        Response::redirect('/coordinator/non-respondents?survey_year=' . $surveyYear, "Sent in-app tracer reminders to {$sent} nonrespondent alumni.");
    }
}
