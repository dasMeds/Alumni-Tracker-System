<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

final class Alumni
{
    public static function findById(int $alumniId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM alumni_profiles WHERE alumni_id = :id LIMIT 1');
        $stmt->execute([':id' => $alumniId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByLrn(string $lrn): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM alumni_profiles WHERE lrn = :lrn LIMIT 1');
        $stmt->execute([':lrn' => trim($lrn)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByEmail(string $email): ?array
    {
        $clean = strtolower(trim($email));
        if ($clean === '') {
            return null;
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM alumni_profiles WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByIdentifier(string $identifier): ?array
    {
        $clean = trim($identifier);
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM alumni_profiles WHERE lrn = :lrn OR email = :email LIMIT 1');
        $stmt->execute([':lrn' => $clean, ':email' => strtolower($clean)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function computeCompletionPercent(array $alumnus): int
    {
        $checks = [
            !empty($alumnus['full_name']),
            !empty($alumnus['lrn']),
            !empty($alumnus['email']),
            !empty($alumnus['contact_no']),
            !empty($alumnus['current_address']),
            !empty($alumnus['gender']),
            !empty($alumnus['birth_date']),
            !empty($alumnus['current_occupation_or_school']),
            !empty($alumnus['profile_photo']),
            !empty($alumnus['privacy_consent_at']),
        ];
        $filled = count(array_filter($checks));
        return (int) round(($filled / count($checks)) * 100);
    }

    public static function composeFullName(array $data): string
    {
        if (!empty($data['full_name']) && empty($data['first_name']) && empty($data['last_name'])) {
            return trim((string) $data['full_name']);
        }
        $parts = array_filter([
            trim((string) ($data['first_name'] ?? '')),
            trim((string) ($data['middle_name'] ?? '')),
            trim((string) ($data['last_name'] ?? '')),
            trim((string) ($data['suffix'] ?? '')),
        ], static fn (string $v): bool => $v !== '');
        return $parts ? implode(' ', $parts) : trim((string) ($data['full_name'] ?? ''));
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $fullName = self::composeFullName($data);
        $email = isset($data['email']) && trim((string) $data['email']) !== ''
            ? strtolower(trim((string) $data['email']))
            : null;
        $exitLevel = (string) $data['exit_level'];
        $strand = $exitLevel === 'SHS_Graduate'
            ? (trim((string) ($data['shs_strand'] ?? '')) ?: null)
            : null;

        $profileCompleted = (!empty($email) && !empty($data['contact_no']) && !empty($data['current_address'])) ? 1 : 0;

        $stmt = $pdo->prepare(
            'INSERT INTO alumni_profiles (
                lrn, full_name, first_name, middle_name, last_name, suffix,
                gender, birth_date, batch_year, exit_level, shs_strand,
                email, contact_no, current_address, current_occupation_or_school, public_bio,
                password_hash, must_change_password, account_status, is_verified,
                directory_visibility, directory_approved, privacy_consent_at, profile_completed
            ) VALUES (
                :lrn, :full_name, :first_name, :middle_name, :last_name, :suffix,
                :gender, :birth_date, :batch_year, :exit_level, :shs_strand,
                :email, :contact_no, :current_address, :current_occ, :public_bio,
                :password_hash, :must_change, :account_status, :is_verified,
                :dir_vis, :dir_app, :privacy_consent_at, :profile_completed
            )'
        );

        $stmt->execute([
            ':lrn' => trim((string) $data['lrn']),
            ':full_name' => $fullName,
            ':first_name' => trim((string) ($data['first_name'] ?? '')),
            ':middle_name' => trim((string) ($data['middle_name'] ?? '')) ?: null,
            ':last_name' => trim((string) ($data['last_name'] ?? '')),
            ':suffix' => trim((string) ($data['suffix'] ?? '')) ?: null,
            ':gender' => !empty($data['gender']) ? $data['gender'] : null,
            ':birth_date' => !empty($data['birth_date']) ? $data['birth_date'] : null,
            ':batch_year' => (int) $data['batch_year'],
            ':exit_level' => $exitLevel,
            ':shs_strand' => $strand,
            ':email' => $email,
            ':contact_no' => trim((string) ($data['contact_no'] ?? '')) ?: null,
            ':current_address' => trim((string) ($data['current_address'] ?? '')) ?: null,
            ':current_occ' => trim((string) ($data['current_occupation_or_school'] ?? '')) ?: null,
            ':public_bio' => trim((string) ($data['public_bio'] ?? '')) ?: null,
            ':password_hash' => (string) $data['password_hash'],
            ':must_change' => isset($data['must_change_password']) ? (int) $data['must_change_password'] : 0,
            ':account_status' => $data['account_status'] ?? 'Active',
            ':is_verified' => isset($data['is_verified']) ? (int) $data['is_verified'] : 1,
            ':dir_vis' => $data['directory_visibility'] ?? 'Alumni_Only',
            ':dir_app' => isset($data['directory_approved']) ? (int) $data['directory_approved'] : 1,
            ':privacy_consent_at' => $data['privacy_consent_at'] ?? null,
            ':profile_completed' => $profileCompleted,
        ]);

        return (int) $pdo->lastInsertId();
    }

    /**
     * Administrative update (can update verified academic fields).
     */
    public static function adminUpdate(int $alumniId, array $data): void
    {
        $pdo = Database::connection();
        $fullName = self::composeFullName($data);
        $email = isset($data['email']) && trim((string) $data['email']) !== ''
            ? strtolower(trim((string) $data['email']))
            : null;
        $exitLevel = (string) $data['exit_level'];
        $strand = $exitLevel === 'SHS_Graduate'
            ? (trim((string) ($data['shs_strand'] ?? '')) ?: null)
            : null;

        $stmt = $pdo->prepare(
            'UPDATE alumni_profiles SET
                lrn = :lrn,
                full_name = :full_name,
                first_name = :first_name,
                middle_name = :middle_name,
                last_name = :last_name,
                suffix = :suffix,
                gender = :gender,
                birth_date = :birth_date,
                batch_year = :batch_year,
                exit_level = :exit_level,
                shs_strand = :shs_strand,
                email = :email,
                contact_no = :contact_no,
                current_address = :current_address,
                current_occupation_or_school = :current_occ,
                public_bio = :public_bio,
                account_status = :account_status,
                is_verified = :is_verified,
                directory_visibility = :dir_vis,
                directory_approved = :dir_app
             WHERE alumni_id = :id'
        );

        $stmt->execute([
            ':lrn' => trim((string) $data['lrn']),
            ':full_name' => $fullName,
            ':first_name' => trim((string) ($data['first_name'] ?? '')),
            ':middle_name' => trim((string) ($data['middle_name'] ?? '')) ?: null,
            ':last_name' => trim((string) ($data['last_name'] ?? '')),
            ':suffix' => trim((string) ($data['suffix'] ?? '')) ?: null,
            ':gender' => !empty($data['gender']) ? $data['gender'] : null,
            ':birth_date' => !empty($data['birth_date']) ? $data['birth_date'] : null,
            ':batch_year' => (int) $data['batch_year'],
            ':exit_level' => $exitLevel,
            ':shs_strand' => $strand,
            ':email' => $email,
            ':contact_no' => trim((string) ($data['contact_no'] ?? '')) ?: null,
            ':current_address' => trim((string) ($data['current_address'] ?? '')) ?: null,
            ':current_occ' => trim((string) ($data['current_occupation_or_school'] ?? '')) ?: null,
            ':public_bio' => trim((string) ($data['public_bio'] ?? '')) ?: null,
            ':account_status' => $data['account_status'] ?? 'Active',
            ':is_verified' => isset($data['is_verified']) ? (int) $data['is_verified'] : 1,
            ':dir_vis' => $data['directory_visibility'] ?? 'Alumni_Only',
            ':dir_app' => isset($data['directory_approved']) ? (int) $data['directory_approved'] : 1,
            ':id' => $alumniId,
        ]);
    }

    /**
     * Self-service profile update by the graduate.
     * LRN, batch_year, exit_level, and shs_strand remain strictly protected!
     */
    public static function updateSelfProfile(int $alumniId, array $data, ?string $newPhotoFilename = null): void
    {
        $pdo = Database::connection();
        $email = isset($data['email']) && trim((string) $data['email']) !== ''
            ? strtolower(trim((string) $data['email']))
            : null;

        $profileCompleted = (!empty($email) && !empty($data['contact_no']) && !empty($data['current_address'])) ? 1 : 0;

        $photoClause = $newPhotoFilename !== null ? ', profile_photo = :photo' : '';
        $consentClause = !empty($data['privacy_consent']) ? ', privacy_consent_at = COALESCE(privacy_consent_at, NOW())' : '';

        $stmt = $pdo->prepare(
            "UPDATE alumni_profiles SET
                email = :email,
                contact_no = :contact_no,
                current_address = :current_address,
                gender = :gender,
                birth_date = :birth_date,
                current_occupation_or_school = :current_occ,
                public_bio = :public_bio,
                directory_visibility = :dir_vis,
                profile_completed = :profile_completed
                {$photoClause}
                {$consentClause}
             WHERE alumni_id = :id"
        );

        $params = [
            ':email' => $email,
            ':contact_no' => trim((string) ($data['contact_no'] ?? '')) ?: null,
            ':current_address' => trim((string) ($data['current_address'] ?? '')) ?: null,
            ':gender' => !empty($data['gender']) ? $data['gender'] : null,
            ':birth_date' => !empty($data['birth_date']) ? $data['birth_date'] : null,
            ':current_occ' => trim((string) ($data['current_occupation_or_school'] ?? '')) ?: null,
            ':public_bio' => trim((string) ($data['public_bio'] ?? '')) ?: null,
            ':dir_vis' => in_array($data['directory_visibility'] ?? '', ['Public', 'Alumni_Only', 'Hidden'], true)
                ? $data['directory_visibility']
                : 'Alumni_Only',
            ':profile_completed' => $profileCompleted,
            ':id' => $alumniId,
        ];
        if ($newPhotoFilename !== null) {
            $params[':photo'] = $newPhotoFilename;
        }

        $stmt->execute($params);
    }

    public static function updatePassword(int $alumniId, string $passwordHash, bool $mustChange = false): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE alumni_profiles
             SET password_hash = :hash,
                 must_change_password = :must_change,
                 password_reset_requested = 0,
                 password_reset_requested_at = NULL,
                 password_reset_note = NULL,
                 failed_login_attempts = 0,
                 locked_until = NULL
             WHERE alumni_id = :id'
        );
        $stmt->execute([
            ':hash' => $passwordHash,
            ':must_change' => $mustChange ? 1 : 0,
            ':id' => $alumniId,
        ]);
    }

    public static function requestPasswordReset(int $alumniId, string $note): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE alumni_profiles
             SET password_reset_requested = 1,
                 password_reset_requested_at = NOW(),
                 password_reset_note = :note
             WHERE alumni_id = :id'
        );
        $stmt->execute([':note' => substr(trim($note), 0, 250), ':id' => $alumniId]);
    }

    public static function setAccountStatus(int $alumniId, string $status): void
    {
        if (!in_array($status, ['Active', 'Inactive', 'Archived'], true)) {
            return;
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE alumni_profiles SET account_status = :st WHERE alumni_id = :id');
        $stmt->execute([':st' => $status, ':id' => $alumniId]);
    }

    public static function toggleDirectoryApproval(int $alumniId, bool $approved): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE alumni_profiles SET directory_approved = :app WHERE alumni_id = :id');
        $stmt->execute([':app' => $approved ? 1 : 0, ':id' => $alumniId]);
    }

    public static function setVerified(int $alumniId, bool $verified): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE alumni_profiles SET is_verified = :ver WHERE alumni_id = :id');
        $stmt->execute([':ver' => $verified ? 1 : 0, ':id' => $alumniId]);
    }

    public static function recordLoginSuccess(int $alumniId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE alumni_profiles SET failed_login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE alumni_id = :id'
        );
        $stmt->execute([':id' => $alumniId]);
    }

    public static function recordLoginFailure(int $alumniId, int $maxAttempts, int $lockMinutes): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE alumni_profiles
             SET failed_login_attempts = failed_login_attempts + 1,
                 locked_until = IF(failed_login_attempts + 1 >= :max_att, DATE_ADD(NOW(), INTERVAL :lock_min MINUTE), locked_until)
             WHERE alumni_id = :id'
        );
        $stmt->execute([
            ':max_att' => $maxAttempts,
            ':lock_min' => $lockMinutes,
            ':id' => $alumniId,
        ]);
    }

    public static function ensureSurveyReminderNotification(int $alumniId, int $surveyYear): void
    {
        $pdo = Database::connection();
        // Check if already submitted for active year
        $checkSub = $pdo->prepare('SELECT 1 FROM tracer_responses WHERE alumni_id = :aid AND survey_year = :yr LIMIT 1');
        $checkSub->execute([':aid' => $alumniId, ':yr' => $surveyYear]);
        if ($checkSub->fetchColumn()) {
            return;
        }

        // Check if reminder notification already exists for this survey year
        $tag = 'survey_reminder_' . $surveyYear;
        $checkNotif = $pdo->prepare(
            'SELECT 1 FROM notifications WHERE recipient_type = "alumni" AND recipient_id = :aid AND category = :cat LIMIT 1'
        );
        $checkNotif->execute([':aid' => $alumniId, ':cat' => $tag]);
        if ($checkNotif->fetchColumn()) {
            return;
        }

        Notification::create(
            'alumni',
            $alumniId,
            "Annual Graduate Tracer Survey ({$surveyYear}) Now Open",
            "Please complete your {$surveyYear} K-12 Four Exits Tracer Survey to keep our school's graduate outcome records up to date.",
            $tag,
            '/alumni/tracer'
        );
    }

    /**
     * Paginated query for Admin / Coordinator registry views.
     */
    public static function paginateAdmin(array $filters = [], int $page = 1, int $perPage = 20): array
    {
        $pdo = Database::connection();
        $where = [];
        $params = [];

        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(ap.full_name LIKE :q1 OR ap.lrn LIKE :q2 OR ap.email LIKE :q3)';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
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
        if (!empty($filters['account_status'])) {
            $where[] = 'ap.account_status = :account_status';
            $params[':account_status'] = $filters['account_status'];
        }
        if (!empty($filters['reset_requested'])) {
            $where[] = 'ap.password_reset_requested = 1';
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM alumni_profiles ap {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $surveyYear = (int) (\App\Services\SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        $params[':syear'] = $surveyYear;

        $sql = "SELECT ap.*,
                       tr.k12_exit AS latest_exit,
                       tr.survey_year AS latest_survey_year
                FROM alumni_profiles ap
                LEFT JOIN tracer_responses tr
                  ON tr.alumni_id = ap.alumni_id AND tr.survey_year = :syear
                {$whereSql}
                ORDER BY ap.batch_year DESC, ap.full_name ASC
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

    /**
     * Privacy-safe Alumni Directory query.
     * NEVER selects lrn, password_hash, email, contact_no, or current_address!
     */
    public static function paginateDirectory(array $filters = [], bool $isAuthenticated = false, int $page = 1, int $perPage = 12): array
    {
        $pdo = Database::connection();
        $where = [
            "ap.account_status = 'Active'",
            'ap.directory_approved = 1',
            'ap.is_verified = 1',
        ];
        if ($isAuthenticated) {
            $where[] = "ap.directory_visibility IN ('Public', 'Alumni_Only')";
        } else {
            $where[] = "ap.directory_visibility = 'Public'";
        }

        $params = [];
        if (!empty($filters['q'])) {
            $where[] = 'ap.full_name LIKE :q';
            $params[':q'] = '%' . trim((string) $filters['q']) . '%';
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

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM alumni_profiles ap {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT
                    ap.alumni_id,
                    ap.full_name,
                    ap.batch_year,
                    ap.exit_level,
                    ap.shs_strand,
                    ap.profile_photo,
                    ap.current_occupation_or_school,
                    ap.public_bio,
                    (
                        SELECT tr.k12_exit
                        FROM tracer_responses tr
                        WHERE tr.alumni_id = ap.alumni_id
                        ORDER BY tr.survey_year DESC
                        LIMIT 1
                    ) AS latest_k12_exit,
                    (
                        SELECT tr.course_or_job_title
                        FROM tracer_responses tr
                        WHERE tr.alumni_id = ap.alumni_id
                        ORDER BY tr.survey_year DESC
                        LIMIT 1
                    ) AS latest_role,
                    (
                        SELECT tr.institution_or_company
                        FROM tracer_responses tr
                        WHERE tr.alumni_id = ap.alumni_id
                        ORDER BY tr.survey_year DESC
                        LIMIT 1
                    ) AS latest_institution
                FROM alumni_profiles ap
                {$whereSql}
                ORDER BY ap.batch_year DESC, ap.full_name ASC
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
}
