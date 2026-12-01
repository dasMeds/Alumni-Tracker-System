<?php

declare(strict_types=1);

namespace App\Validators;

use App\Helpers\Validation;

final class TracerValidator
{
    /**
     * Validates and normalizes the 5-category K-12 Four Exits tracer survey submission.
     *
     * @return array{errors: array<int,string>, normalized: array<string,mixed>}
     */
    public static function validate(array $input, array $alumnus): array
    {
        $errors = [];
        $surveyYear = (int) ($input['survey_year'] ?? date('Y'));
        if (!Validation::isValidYear($surveyYear, 2015, (int) date('Y') + 2)) {
            $errors[] = 'Please select a valid tracer survey year.';
        }

        $k12Exit = Validation::clean($input['k12_exit'] ?? '');
        if (!Validation::isValidK12Exit($k12Exit)) {
            $errors[] = 'Please select one of the five graduate outcome categories.';
        }

        $isShs = ($alumnus['exit_level'] ?? '') === 'SHS_Graduate';
        $parseAlignment = static function (mixed $raw) use ($isShs): ?int {
            if (!$isShs) {
                return null;
            }
            if ($raw === '1' || $raw === 1 || $raw === 'yes') {
                return 1;
            }
            if ($raw === '0' || $raw === 0 || $raw === 'no') {
                return 0;
            }
            return null;
        };

        $normalized = [
            'survey_year' => $surveyYear,
            'k12_exit' => $k12Exit,
            'institution_or_company' => null,
            'course_or_job_title' => null,
            'is_strand_aligned' => null,
            'college_or_university' => null,
            'degree_or_program' => null,
            'year_level' => null,
            'institution_address' => null,
            'alignment_explanation' => null,
            'employment_status' => null,
            'employment_type' => null,
            'industry' => null,
            'work_location' => null,
            'additional_details' => null,
            'business_name' => null,
            'business_type' => null,
            'business_industry' => null,
            'business_location' => null,
            'year_established' => null,
            'tesda_qualification' => null,
            'training_institution' => null,
            'certification_status' => null,
            'training_completion_year' => null,
            'is_seeking_employment' => null,
            'plan_continue_study' => null,
            'plan_start_business' => null,
            'unemployment_reason' => null,
        ];

        switch ($k12Exit) {
            case 'Higher_Education':
                $univ = Validation::clean($input['college_or_university'] ?? '');
                $degree = Validation::clean($input['degree_or_program'] ?? '');
                $yearLevel = Validation::clean($input['year_level'] ?? '');
                $city = Validation::clean($input['institution_address'] ?? '');

                if ($univ === '') {
                    $errors[] = 'College or university name is required for Higher Education.';
                }
                if ($degree === '') {
                    $errors[] = 'Course or degree program is required for Higher Education.';
                }
                if ($yearLevel === '') {
                    $errors[] = 'Current year level is required for Higher Education.';
                }
                if ($city === '') {
                    $errors[] = 'Institution city or location is required for Higher Education.';
                }
                $aligned = $parseAlignment($input['he_strand_aligned'] ?? ($input['is_strand_aligned'] ?? null));
                if ($isShs && $aligned === null) {
                    $errors[] = 'Please indicate whether your degree program is aligned with your SHS strand.';
                }

                $normalized['college_or_university'] = $univ;
                $normalized['degree_or_program'] = $degree;
                $normalized['year_level'] = $yearLevel;
                $normalized['institution_address'] = $city;
                $normalized['alignment_explanation'] = Validation::clean($input['alignment_explanation'] ?? '') ?: null;
                $normalized['institution_or_company'] = $univ;
                $normalized['course_or_job_title'] = $degree;
                $normalized['is_strand_aligned'] = $aligned;
                break;

            case 'Employment':
                $company = Validation::clean($input['company_name'] ?? ($input['institution_or_company'] ?? ''));
                $position = Validation::clean($input['job_title'] ?? ($input['course_or_job_title'] ?? ''));
                $empType = Validation::clean($input['employment_type'] ?? '');
                $industry = Validation::clean($input['industry'] ?? '');
                $workLoc = Validation::clean($input['work_location'] ?? '');

                if ($company === '') {
                    $errors[] = 'Company or employer name is required for Employment.';
                }
                if ($position === '') {
                    $errors[] = 'Job title or position is required for Employment.';
                }
                if ($empType === '') {
                    $errors[] = 'Employment type is required for Employment.';
                }
                if ($industry === '') {
                    $errors[] = 'Industry sector is required for Employment.';
                }
                if ($workLoc === '') {
                    $errors[] = 'Work location is required for Employment.';
                }
                $aligned = $parseAlignment($input['emp_strand_aligned'] ?? ($input['is_strand_aligned'] ?? null));
                if ($isShs && $aligned === null) {
                    $errors[] = 'Please indicate whether your job is aligned with your SHS strand.';
                }

                $normalized['employment_status'] = 'Employed';
                $normalized['employment_type'] = $empType;
                $normalized['industry'] = $industry;
                $normalized['work_location'] = $workLoc;
                $normalized['additional_details'] = Validation::clean($input['additional_details'] ?? '') ?: null;
                $normalized['institution_or_company'] = $company;
                $normalized['course_or_job_title'] = $position;
                $normalized['is_strand_aligned'] = $aligned;
                break;

            case 'Entrepreneurship':
                $bizName = Validation::clean($input['business_name'] ?? '');
                $bizType = Validation::clean($input['business_type'] ?? '');
                $bizInd = Validation::clean($input['business_industry'] ?? '');
                $bizLoc = Validation::clean($input['business_location'] ?? '');
                $yrEst = Validation::clean((string) ($input['year_established'] ?? ''));

                if ($bizName === '') {
                    $errors[] = 'Business name is required for Entrepreneurship.';
                }
                if ($bizType === '') {
                    $errors[] = 'Business type is required for Entrepreneurship.';
                }
                if ($bizInd === '') {
                    $errors[] = 'Business industry is required for Entrepreneurship.';
                }
                if ($bizLoc === '') {
                    $errors[] = 'Business location is required for Entrepreneurship.';
                }
                if ($yrEst === '' || !Validation::isValidYear($yrEst, 1990, (int) date('Y') + 1)) {
                    $errors[] = 'Valid year established is required for Entrepreneurship.';
                }
                $aligned = $parseAlignment($input['ent_strand_aligned'] ?? ($input['is_strand_aligned'] ?? null));
                if ($isShs && $aligned === null) {
                    $errors[] = 'Please indicate whether your business is related to your SHS strand.';
                }

                $normalized['business_name'] = $bizName;
                $normalized['business_type'] = $bizType;
                $normalized['business_industry'] = $bizInd;
                $normalized['business_location'] = $bizLoc;
                $normalized['year_established'] = (int) $yrEst;
                $normalized['institution_or_company'] = $bizName;
                $normalized['course_or_job_title'] = $bizType . ' (' . $bizInd . ')';
                $normalized['is_strand_aligned'] = $aligned;
                break;

            case 'Middle_Level_Skills':
                $qual = Validation::clean($input['tesda_qualification'] ?? '');
                $inst = Validation::clean($input['training_institution'] ?? '');
                $cert = Validation::clean($input['certification_status'] ?? '');
                $compYr = Validation::clean((string) ($input['training_completion_year'] ?? ''));

                if ($qual === '') {
                    $errors[] = 'TESDA qualification or technical-vocational program is required.';
                }
                if ($inst === '') {
                    $errors[] = 'Training institution name is required.';
                }
                if ($cert === '') {
                    $errors[] = 'Certification status is required.';
                }
                if ($compYr === '' || !Validation::isValidYear($compYr, 2000, (int) date('Y') + 3)) {
                    $errors[] = 'Valid training completion (or expected) year is required.';
                }
                $aligned = $parseAlignment($input['tesda_strand_aligned'] ?? ($input['is_strand_aligned'] ?? null));
                if ($isShs && $aligned === null) {
                    $errors[] = 'Please indicate whether your technical-vocational program is related to your SHS strand.';
                }

                $normalized['tesda_qualification'] = $qual;
                $normalized['training_institution'] = $inst;
                $normalized['certification_status'] = $cert;
                $normalized['training_completion_year'] = (int) $compYr;
                $normalized['institution_or_company'] = $inst;
                $normalized['course_or_job_title'] = $qual;
                $normalized['is_strand_aligned'] = $aligned;
                break;

            case 'Unemployed':
                $seeking = $input['is_seeking_employment'] ?? '';
                $study = $input['plan_continue_study'] ?? '';
                $biz = $input['plan_start_business'] ?? '';

                if (!in_array((string) $seeking, ['0', '1'], true)) {
                    $errors[] = 'Please answer whether you are currently looking for employment.';
                }
                if (!in_array((string) $study, ['0', '1'], true)) {
                    $errors[] = 'Please answer whether you are planning to continue studying.';
                }
                if (!in_array((string) $biz, ['0', '1'], true)) {
                    $errors[] = 'Please answer whether you are planning to establish a business.';
                }

                $normalized['employment_status'] = 'Unemployed';
                $normalized['is_seeking_employment'] = (int) $seeking;
                $normalized['plan_continue_study'] = (int) $study;
                $normalized['plan_start_business'] = (int) $biz;
                $normalized['unemployment_reason'] = Validation::clean($input['unemployment_reason'] ?? '') ?: null;
                $normalized['institution_or_company'] = 'Currently Unemployed';
                $normalized['course_or_job_title'] = ((int) $seeking === 1) ? 'Actively Seeking Employment' : 'Not Currently Seeking Work';
                // Important per Section 6: Unemployed has no strand alignment determination (NULL, NOT 0)
                $normalized['is_strand_aligned'] = null;
                break;
        }

        return ['errors' => $errors, 'normalized' => $normalized];
    }
}
