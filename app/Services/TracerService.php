<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Models\TracerResponse;
use App\Validators\TracerValidator;

final class TracerService
{
    public static function checkSubmissionPolicy(int $alumniId, int $surveyYear): array
    {
        $surveyOpen = SettingsService::get('survey_open', '1') === '1';
        if (!$surveyOpen) {
            return ['allowed' => false, 'reason' => 'The Graduate Tracer Survey window is currently closed by the Guidance Office.'];
        }

        $today = date('Y-m-d');
        $startDate = SettingsService::get('survey_start_date', '');
        $endDate = SettingsService::get('survey_end_date', '');
        if ($startDate !== '' && $today < $startDate) {
            return ['allowed' => false, 'reason' => "Survey submissions open on {$startDate}."];
        }
        if ($endDate !== '' && $today > $endDate) {
            return ['allowed' => false, 'reason' => "The survey window closed on {$endDate}."];
        }

        $existing = TracerResponse::findByAlumniAndYear($alumniId, $surveyYear);
        $allowUpdate = SettingsService::get('allow_same_year_survey_update', '1') === '1';

        if ($existing !== null && !$allowUpdate) {
            return [
                'allowed' => false,
                'reason' => "You have already submitted your {$surveyYear} tracer survey, and same-year edits are disabled by policy.",
            ];
        }

        return [
            'allowed' => true,
            'is_update' => $existing !== null,
            'existing' => $existing,
        ];
    }

    /**
     * Validates and persists an annual K-12 Four Exits tracer response.
     *
     * @return array{ok:bool, errors?:array<int,string>, tracer_id?:int, is_update?:bool}
     */
    public static function submit(array $alumnus, array $input): array
    {
        $alumniId = (int) $alumnus['alumni_id'];
        $activeYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $surveyYear = !empty($input['survey_year']) ? (int) $input['survey_year'] : $activeYear;
        $input['survey_year'] = $surveyYear;

        $policy = self::checkSubmissionPolicy($alumniId, $surveyYear);
        if (!$policy['allowed']) {
            return ['ok' => false, 'errors' => [$policy['reason']]];
        }

        $validation = TracerValidator::validate($input, $alumnus);
        if ($validation['errors'] !== []) {
            return ['ok' => false, 'errors' => $validation['errors']];
        }

        $normalized = $validation['normalized'];
        $pdo = Database::connection();
        $pdo->beginTransaction();

        try {
            $tracerId = TracerResponse::saveResponse($alumniId, $normalized);

            // Sync alumni headline if not yet populated or when outcome updates
            if (!empty($normalized['course_or_job_title']) && !empty($normalized['institution_or_company'])) {
                $headline = $normalized['k12_exit'] === 'Unemployed'
                    ? $normalized['course_or_job_title']
                    : ($normalized['course_or_job_title'] . ' — ' . $normalized['institution_or_company']);

                $upStmt = $pdo->prepare(
                    'UPDATE alumni_profiles SET current_occupation_or_school = :hl WHERE alumni_id = :aid'
                );
                $upStmt->execute([
                    ':hl' => substr($headline, 0, 195),
                    ':aid' => $alumniId,
                ]);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            app_log('error', 'Tracer submission failed: ' . $e->getMessage());
            return ['ok' => false, 'errors' => ['Unable to save tracer response. Please try again.']];
        }

        $isUpdate = (bool) ($policy['is_update'] ?? false);
        $exitLabel = k12_exit_label((string) $normalized['k12_exit']);

        NotificationService::notifyAlumni(
            $alumniId,
            $isUpdate ? "Tracer Survey ({$surveyYear}) Updated" : "Tracer Survey ({$surveyYear}) Confirmed",
            "Thank you! Your {$surveyYear} graduate tracer response ({$exitLabel}) was recorded on " . date('M d, Y g:i A') . '.',
            'tracer_confirmation',
            '/alumni/tracer'
        );

        NotificationService::notifyStaffByRoles(
            ['coordinator'],
            $isUpdate ? 'Updated Graduate Tracer Submission' : 'New Graduate Tracer Submission',
            "{$alumnus['full_name']} (Batch {$alumnus['batch_year']}) submitted {$surveyYear} tracer outcome: {$exitLabel}.",
            'tracer_submission',
            '/coordinator/tracer/' . $tracerId
        );

        AuditService::log(
            $isUpdate ? 'UPDATE_TRACER_SURVEY' : 'SUBMIT_TRACER_SURVEY',
            'tracer',
            'tracer:' . $tracerId,
            "Survey year {$surveyYear}: {$normalized['k12_exit']}"
        );

        return [
            'ok' => true,
            'tracer_id' => $tracerId,
            'is_update' => $isUpdate,
        ];
    }
}
