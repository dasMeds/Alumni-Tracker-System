<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

final class TracerResponse
{
    public static function findById(int $tracerId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT tr.*, ap.lrn, ap.full_name, ap.batch_year, ap.exit_level, ap.shs_strand, ap.email, ap.contact_no
             FROM tracer_responses tr
             INNER JOIN alumni_profiles ap ON ap.alumni_id = tr.alumni_id
             WHERE tr.tracer_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $tracerId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByAlumniAndYear(int $alumniId, int $surveyYear): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM tracer_responses WHERE alumni_id = :aid AND survey_year = :yr LIMIT 1'
        );
        $stmt->execute([':aid' => $alumniId, ':yr' => $surveyYear]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function listByAlumni(int $alumniId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM tracer_responses WHERE alumni_id = :aid ORDER BY survey_year DESC, updated_at DESC'
        );
        $stmt->execute([':aid' => $alumniId]);
        return $stmt->fetchAll();
    }

    public static function versionHistoryByAlumni(int $alumniId): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT * FROM tracer_response_history WHERE alumni_id = :aid ORDER BY archived_at DESC, history_id DESC'
        );
        $stmt->execute([':aid' => $alumniId]);
        return $stmt->fetchAll();
    }

    public static function saveResponse(int $alumniId, array $payload): int
    {
        $pdo = Database::connection();
        $surveyYear = (int) $payload['survey_year'];
        $existing = self::findByAlumniAndYear($alumniId, $surveyYear);

        $fields = [
            ':k12_exit' => $payload['k12_exit'],
            ':institution_or_company' => $payload['institution_or_company'] ?? null,
            ':course_or_job_title' => $payload['course_or_job_title'] ?? null,
            ':is_strand_aligned' => array_key_exists('is_strand_aligned', $payload) ? $payload['is_strand_aligned'] : null,
            ':college_or_university' => $payload['college_or_university'] ?? null,
            ':degree_or_program' => $payload['degree_or_program'] ?? null,
            ':year_level' => $payload['year_level'] ?? null,
            ':institution_address' => $payload['institution_address'] ?? null,
            ':alignment_explanation' => $payload['alignment_explanation'] ?? null,
            ':employment_status' => $payload['employment_status'] ?? null,
            ':employment_type' => $payload['employment_type'] ?? null,
            ':industry' => $payload['industry'] ?? null,
            ':work_location' => $payload['work_location'] ?? null,
            ':additional_details' => $payload['additional_details'] ?? null,
            ':business_name' => $payload['business_name'] ?? null,
            ':business_type' => $payload['business_type'] ?? null,
            ':business_industry' => $payload['business_industry'] ?? null,
            ':business_location' => $payload['business_location'] ?? null,
            ':year_established' => !empty($payload['year_established']) ? (int) $payload['year_established'] : null,
            ':tesda_qualification' => $payload['tesda_qualification'] ?? null,
            ':training_institution' => $payload['training_institution'] ?? null,
            ':certification_status' => $payload['certification_status'] ?? null,
            ':training_completion_year' => !empty($payload['training_completion_year']) ? (int) $payload['training_completion_year'] : null,
            ':is_seeking_employment' => array_key_exists('is_seeking_employment', $payload) ? $payload['is_seeking_employment'] : null,
            ':plan_continue_study' => array_key_exists('plan_continue_study', $payload) ? $payload['plan_continue_study'] : null,
            ':plan_start_business' => array_key_exists('plan_start_business', $payload) ? $payload['plan_start_business'] : null,
            ':unemployment_reason' => $payload['unemployment_reason'] ?? null,
        ];

        if ($existing !== null) {
            $stmt = $pdo->prepare(
                "UPDATE tracer_responses SET
                    k12_exit = :k12_exit,
                    institution_or_company = :institution_or_company,
                    course_or_job_title = :course_or_job_title,
                    is_strand_aligned = :is_strand_aligned,
                    college_or_university = :college_or_university,
                    degree_or_program = :degree_or_program,
                    year_level = :year_level,
                    institution_address = :institution_address,
                    alignment_explanation = :alignment_explanation,
                    employment_status = :employment_status,
                    employment_type = :employment_type,
                    industry = :industry,
                    work_location = :work_location,
                    additional_details = :additional_details,
                    business_name = :business_name,
                    business_type = :business_type,
                    business_industry = :business_industry,
                    business_location = :business_location,
                    year_established = :year_established,
                    tesda_qualification = :tesda_qualification,
                    training_institution = :training_institution,
                    certification_status = :certification_status,
                    training_completion_year = :training_completion_year,
                    is_seeking_employment = :is_seeking_employment,
                    plan_continue_study = :plan_continue_study,
                    plan_start_business = :plan_start_business,
                    unemployment_reason = :unemployment_reason,
                    version_no = version_no + 1,
                    survey_status = 'Updated'
                 WHERE tracer_id = :tracer_id"
            );
            $fields[':tracer_id'] = (int) $existing['tracer_id'];
            $stmt->execute($fields);
            return (int) $existing['tracer_id'];
        }

        $stmt = $pdo->prepare(
            "INSERT INTO tracer_responses (
                alumni_id, survey_year, k12_exit, institution_or_company, course_or_job_title, is_strand_aligned,
                college_or_university, degree_or_program, year_level, institution_address, alignment_explanation,
                employment_status, employment_type, industry, work_location, additional_details,
                business_name, business_type, business_industry, business_location, year_established,
                tesda_qualification, training_institution, certification_status, training_completion_year,
                is_seeking_employment, plan_continue_study, plan_start_business, unemployment_reason,
                version_no, survey_status, submitted_at
            ) VALUES (
                :alumni_id, :survey_year, :k12_exit, :institution_or_company, :course_or_job_title, :is_strand_aligned,
                :college_or_university, :degree_or_program, :year_level, :institution_address, :alignment_explanation,
                :employment_status, :employment_type, :industry, :work_location, :additional_details,
                :business_name, :business_type, :business_industry, :business_location, :year_established,
                :tesda_qualification, :training_institution, :certification_status, :training_completion_year,
                :is_seeking_employment, :plan_continue_study, :plan_start_business, :unemployment_reason,
                1, 'Submitted', NOW()
            )"
        );
        $fields[':alumni_id'] = $alumniId;
        $fields[':survey_year'] = $surveyYear;
        $stmt->execute($fields);
        return (int) $pdo->lastInsertId();
    }

    public static function paginateAll(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $pdo = Database::connection();
        $where = ["ap.account_status = 'Active'"];
        $params = [];

        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(ap.full_name LIKE :q1 OR ap.lrn LIKE :q2 OR tr.institution_or_company LIKE :q3 OR tr.course_or_job_title LIKE :q4)';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
            $params[':q4'] = $term;
        }
        if (!empty($filters['survey_year'])) {
            $where[] = 'tr.survey_year = :survey_year';
            $params[':survey_year'] = (int) $filters['survey_year'];
        }
        if (!empty($filters['batch_year'])) {
            $where[] = 'ap.batch_year = :batch_year';
            $params[':batch_year'] = (int) $filters['batch_year'];
        }
        if (!empty($filters['exit_level'])) {
            $where[] = 'ap.exit_level = :exit_level';
            $params[':exit_level'] = $filters['exit_level'];
        }
        if (!empty($filters['shs_strand'])) {
            $where[] = 'ap.shs_strand = :shs_strand';
            $params[':shs_strand'] = $filters['shs_strand'];
        }
        if (!empty($filters['k12_exit'])) {
            $where[] = 'tr.k12_exit = :k12_exit';
            $params[':k12_exit'] = $filters['k12_exit'];
        }
        if (isset($filters['is_strand_aligned']) && $filters['is_strand_aligned'] !== '') {
            if ($filters['is_strand_aligned'] === 'null') {
                $where[] = 'tr.is_strand_aligned IS NULL';
            } else {
                $where[] = 'tr.is_strand_aligned = :aligned';
                $params[':aligned'] = (int) $filters['is_strand_aligned'];
            }
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);

        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM tracer_responses tr INNER JOIN alumni_profiles ap ON ap.alumni_id = tr.alumni_id {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT tr.*, ap.lrn, ap.full_name, ap.batch_year, ap.exit_level, ap.shs_strand
                FROM tracer_responses tr
                INNER JOIN alumni_profiles ap ON ap.alumni_id = tr.alumni_id
                {$whereSql}
                ORDER BY tr.updated_at DESC, tr.tracer_id DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }

    public static function paginateNonRespondents(int $surveyYear, array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $pdo = Database::connection();
        $where = [
            "ap.account_status = 'Active'",
            'tr.tracer_id IS NULL',
        ];
        $params = [':syear' => $surveyYear];

        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(ap.full_name LIKE :q1 OR ap.lrn LIKE :q2)';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
        }
        if (!empty($filters['batch_year'])) {
            $where[] = 'ap.batch_year = :batch_year';
            $params[':batch_year'] = (int) $filters['batch_year'];
        }
        if (!empty($filters['exit_level'])) {
            $where[] = 'ap.exit_level = :exit_level';
            $params[':exit_level'] = $filters['exit_level'];
        }
        if (!empty($filters['shs_strand'])) {
            $where[] = 'ap.shs_strand = :shs_strand';
            $params[':shs_strand'] = $filters['shs_strand'];
        }

        $whereSql = 'WHERE ' . implode(' AND ', $where);
        $countStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM alumni_profiles ap
             LEFT JOIN tracer_responses tr ON tr.alumni_id = ap.alumni_id AND tr.survey_year = :syear
             {$whereSql}"
        );
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare(
            "SELECT ap.alumni_id, ap.lrn, ap.full_name, ap.batch_year, ap.exit_level, ap.shs_strand, ap.email, ap.contact_no, ap.last_login
             FROM alumni_profiles ap
             LEFT JOIN tracer_responses tr ON tr.alumni_id = ap.alumni_id AND tr.survey_year = :syear
             {$whereSql}
             ORDER BY ap.batch_year DESC, ap.full_name ASC
             LIMIT {$perPage} OFFSET {$offset}"
        );
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }
}
