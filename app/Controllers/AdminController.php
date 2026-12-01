<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Config\Database;
use App\Helpers\Response;
use App\Helpers\Security;
use App\Helpers\Validation;
use App\Models\Alumni;
use App\Models\TracerResponse;
use App\Models\User;
use App\Services\AuditService;
use App\Services\NotificationService;
use App\Services\SettingsService;
use App\Validators\AlumniValidator;
use PDO;

final class AdminController
{
    public function alumniIndex(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $filters = [
            'q' => Validation::clean($_GET['q'] ?? ''),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'exit_level' => Validation::clean($_GET['exit_level'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
            'account_status' => Validation::clean($_GET['account_status'] ?? ''),
            'reset_requested' => Validation::clean($_GET['reset_requested'] ?? ''),
        ];

        $pager = Alumni::paginateAdmin($filters, $page, 20);

        Response::view('admin/alumni_index', [
            'pageTitle' => 'Alumni Registry Management',
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Alumni Registry'],
            ],
            'filters' => $filters,
            'pager' => $pager,
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(false),
        ]);
    }

    public function createAlumnusForm(): void
    {
        Response::view('admin/alumni_form', [
            'pageTitle' => 'Register Alumnus Record',
            'breadcrumbs' => [
                ['label' => 'Alumni Registry', 'url' => '/admin/alumni'],
                ['label' => 'Add Graduate'],
            ],
            'mode' => 'create',
            'alumnus' => [],
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(true),
        ]);
    }

    public function storeAlumnus(): void
    {
        set_old_input($_POST);
        $errors = AlumniValidator::validateAdminRecord($_POST, null);
        if ($errors !== []) {
            Response::redirect('/admin/alumni/create', null, implode(' ', $errors));
        }

        $lrn = Validation::clean($_POST['lrn'] ?? '');
        $rawPassword = (string) ($_POST['password'] ?? '');
        if ($rawPassword === '') {
            $rawPassword = 'DTech@' . substr($lrn, -6);
        }

        $pdo = Database::connection();
        $yr = (int) $_POST['batch_year'];
        $stmtBatch = $pdo->prepare(
            "INSERT IGNORE INTO academic_batches (batch_year, academic_year, description, status) VALUES (:yr, :ay, :desc, 'Active')"
        );
        $stmtBatch->execute([
            ':yr' => $yr,
            ':ay' => 'SY ' . ($yr - 1) . '-' . $yr,
            ':desc' => "Class of {$yr}",
        ]);

        $alumniId = Alumni::create([
            'lrn' => $lrn,
            'first_name' => $_POST['first_name'] ?? '',
            'middle_name' => $_POST['middle_name'] ?? '',
            'last_name' => $_POST['last_name'] ?? '',
            'suffix' => $_POST['suffix'] ?? '',
            'full_name' => $_POST['full_name'] ?? '',
            'gender' => $_POST['gender'] ?? null,
            'birth_date' => $_POST['birth_date'] ?? null,
            'batch_year' => $yr,
            'exit_level' => $_POST['exit_level'],
            'shs_strand' => $_POST['shs_strand'] ?? null,
            'email' => $_POST['email'] ?? null,
            'contact_no' => $_POST['contact_no'] ?? null,
            'current_address' => $_POST['current_address'] ?? null,
            'current_occupation_or_school' => $_POST['current_occupation_or_school'] ?? null,
            'public_bio' => $_POST['public_bio'] ?? null,
            'password_hash' => Security::hashPassword($rawPassword),
            'must_change_password' => 1,
            'account_status' => $_POST['account_status'] ?? 'Active',
            'is_verified' => isset($_POST['is_verified']) ? 1 : 0,
            'directory_visibility' => $_POST['directory_visibility'] ?? 'Alumni_Only',
            'directory_approved' => isset($_POST['directory_approved']) ? 1 : 0,
        ]);

        AuditService::log('CREATE_ALUMNUS', 'alumni', 'alumni:' . $alumniId, "Added alumni record LRN {$lrn}");
        clear_old_input();

        Response::redirect('/admin/alumni/' . $alumniId, "Graduate record created! Default sign-in password if unset: DTech@" . substr($lrn, -6));
    }

    public function showAlumnus(array $params): void
    {
        $alumniId = (int) ($params['id'] ?? 0);
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/admin/alumni', null, 'Alumni record not found.');
        }

        Response::view('admin/alumni_show', [
            'pageTitle' => $alumnus['full_name'] . ' — Alumni Record',
            'breadcrumbs' => [
                ['label' => 'Alumni Registry', 'url' => '/admin/alumni'],
                ['label' => $alumnus['full_name']],
            ],
            'alumnus' => $alumnus,
            'completionPercent' => Alumni::computeCompletionPercent($alumnus),
            'tracerHistory' => TracerResponse::listByAlumni($alumniId),
            'versionHistory' => TracerResponse::versionHistoryByAlumni($alumniId),
        ]);
    }

    public function editAlumnusForm(array $params): void
    {
        $alumniId = (int) ($params['id'] ?? 0);
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/admin/alumni', null, 'Alumni record not found.');
        }

        Response::view('admin/alumni_form', [
            'pageTitle' => 'Edit Alumni Record',
            'breadcrumbs' => [
                ['label' => 'Alumni Registry', 'url' => '/admin/alumni'],
                ['label' => $alumnus['full_name'], 'url' => '/admin/alumni/' . $alumniId],
                ['label' => 'Edit'],
            ],
            'mode' => 'edit',
            'alumnus' => $alumnus,
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(false),
        ]);
    }

    public function updateAlumnus(array $params): void
    {
        $alumniId = (int) ($params['id'] ?? 0);
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/admin/alumni', null, 'Alumni record not found.');
        }

        $errors = AlumniValidator::validateAdminRecord($_POST, $alumniId);
        if ($errors !== []) {
            set_old_input($_POST);
            Response::redirect('/admin/alumni/' . $alumniId . '/edit', null, implode(' ', $errors));
        }

        Alumni::adminUpdate($alumniId, [
            'lrn' => $_POST['lrn'],
            'first_name' => $_POST['first_name'] ?? '',
            'middle_name' => $_POST['middle_name'] ?? '',
            'last_name' => $_POST['last_name'] ?? '',
            'suffix' => $_POST['suffix'] ?? '',
            'full_name' => $_POST['full_name'] ?? '',
            'gender' => $_POST['gender'] ?? null,
            'birth_date' => $_POST['birth_date'] ?? null,
            'batch_year' => (int) $_POST['batch_year'],
            'exit_level' => $_POST['exit_level'],
            'shs_strand' => $_POST['shs_strand'] ?? null,
            'email' => $_POST['email'] ?? null,
            'contact_no' => $_POST['contact_no'] ?? null,
            'current_address' => $_POST['current_address'] ?? null,
            'current_occupation_or_school' => $_POST['current_occupation_or_school'] ?? null,
            'public_bio' => $_POST['public_bio'] ?? null,
            'account_status' => $_POST['account_status'] ?? 'Active',
            'is_verified' => isset($_POST['is_verified']) ? 1 : 0,
            'directory_visibility' => $_POST['directory_visibility'] ?? 'Alumni_Only',
            'directory_approved' => isset($_POST['directory_approved']) ? 1 : 0,
        ]);

        AuditService::log('UPDATE_ALUMNUS', 'alumni', 'alumni:' . $alumniId, "Updated alumni record {$alumnus['lrn']}");
        Response::redirect('/admin/alumni/' . $alumniId, 'Alumni record updated.');
    }

    public function changeAlumnusStatus(array $params): void
    {
        $alumniId = (int) ($params['id'] ?? 0);
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/admin/alumni', null, 'Alumni record not found.');
        }

        $action = Validation::clean($_POST['action'] ?? '');
        switch ($action) {
            case 'activate':
                Alumni::setAccountStatus($alumniId, 'Active');
                AuditService::log('ACTIVATE_ALUMNUS', 'alumni', 'alumni:' . $alumniId, 'Reactivated alumni account');
                $msg = 'Alumni account reactivated.';
                break;
            case 'deactivate':
                Alumni::setAccountStatus($alumniId, 'Inactive');
                AuditService::log('DEACTIVATE_ALUMNUS', 'alumni', 'alumni:' . $alumniId, 'Deactivated alumni account');
                $msg = 'Alumni account deactivated.';
                break;
            case 'archive':
                Alumni::setAccountStatus($alumniId, 'Archived');
                AuditService::log('ARCHIVE_ALUMNUS', 'alumni', 'alumni:' . $alumniId, 'Archived alumni record');
                $msg = 'Alumni record archived.';
                break;
            case 'approve_directory':
                Alumni::toggleDirectoryApproval($alumniId, true);
                AuditService::log('DIRECTORY_APPROVE', 'alumni', 'alumni:' . $alumniId, 'Approved directory listing');
                $msg = 'Directory visibility approved.';
                break;
            case 'hide_directory':
                Alumni::toggleDirectoryApproval($alumniId, false);
                AuditService::log('DIRECTORY_HIDE', 'alumni', 'alumni:' . $alumniId, 'Revoked directory approval');
                $msg = 'Directory listing hidden from public directory.';
                break;
            case 'verify':
                Alumni::setVerified($alumniId, true);
                AuditService::log('VERIFY_ALUMNUS', 'alumni', 'alumni:' . $alumniId, 'Verified graduate record');
                $msg = 'Graduate record marked verified.';
                break;
            default:
                $msg = 'No status change applied.';
        }

        Response::redirect('/admin/alumni/' . $alumniId, $msg);
    }

    public function resetAlumnusPassword(array $params): void
    {
        $alumniId = (int) ($params['id'] ?? 0);
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/admin/alumni', null, 'Alumni record not found.');
        }

        $newPassword = (string) ($_POST['new_password'] ?? '');
        if ($newPassword === '') {
            $newPassword = 'DTech@' . substr((string) $alumnus['lrn'], -6);
        } else {
            $err = Security::validatePasswordStrength($newPassword);
            if ($err !== null) {
                Response::redirect('/admin/alumni/' . $alumniId, null, $err);
            }
        }

        Alumni::updatePassword($alumniId, Security::hashPassword($newPassword), true);
        NotificationService::notifyAlumni(
            $alumniId,
            'Password Reset Completed',
            'Your password was reset by the School ICT Administrator. Please update your password upon login.',
            'security',
            '/alumni/profile?tab=security'
        );
        AuditService::log('RESET_ALUMNUS_PASSWORD', 'alumni', 'alumni:' . $alumniId, "Reset password for LRN {$alumnus['lrn']}");

        Response::redirect('/admin/alumni/' . $alumniId, "Temporary password set ({$newPassword}). Graduate will be prompted to change it upon next login.");
    }

    // -------------------------------------------------------------------------
    // Staff User & Role Management
    // -------------------------------------------------------------------------
    public function usersIndex(): void
    {
        $pdo = Database::connection();
        $roles = $pdo->query("SELECT * FROM roles WHERE role_slug IN ('admin', 'coordinator') ORDER BY role_id ASC")->fetchAll();

        Response::view('admin/users', [
            'pageTitle' => 'Staff Accounts & Role Permissions',
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Staff Accounts'],
            ],
            'staffUsers' => User::allStaff(),
            'roles' => $roles,
        ]);
    }

    public function storeUser(): void
    {
        $roleId = (int) ($_POST['role_id'] ?? 2);
        $fullName = Validation::clean($_POST['full_name'] ?? '');
        $username = Validation::clean($_POST['username'] ?? '');
        $email = Validation::clean($_POST['email'] ?? '');
        $designation = Validation::clean($_POST['designation'] ?? '');
        $contactNo = Validation::clean($_POST['contact_no'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        if ($fullName === '' || $username === '' || !Validation::isValidEmail($email)) {
            Response::redirect('/admin/users', null, 'Full name, username, and valid email are required.');
        }
        $pwErr = Security::validatePasswordStrength($password);
        if ($pwErr !== null) {
            Response::redirect('/admin/users', null, $pwErr);
        }
        if (User::findByIdentifier($username) !== null || User::findByIdentifier($email) !== null) {
            Response::redirect('/admin/users', null, 'Username or email is already assigned to an existing staff account.');
        }

        $newId = User::create([
            'role_id' => in_array($roleId, [1, 2], true) ? $roleId : 2,
            'username' => $username,
            'email' => $email,
            'full_name' => $fullName,
            'designation' => $designation ?: null,
            'contact_no' => $contactNo ?: null,
            'password_hash' => Security::hashPassword($password),
            'account_status' => 'Active',
        ]);

        AuditService::log('CREATE_STAFF_USER', 'users', 'user:' . $newId, "Created staff account {$username}");
        Response::redirect('/admin/users', "Staff account '{$username}' created.");
    }

    public function updateUser(array $params): void
    {
        $userId = (int) ($params['id'] ?? 0);
        $target = User::findById($userId);
        if ($target === null) {
            Response::redirect('/admin/users', null, 'Staff user not found.');
        }

        $auth = current_auth();
        $newStatus = $_POST['account_status'] ?? $target['account_status'];
        if ((int) $auth['id'] === $userId && $newStatus !== 'Active') {
            Response::redirect('/admin/users', null, 'You cannot deactivate your own active Administrator session.');
        }

        User::update($userId, [
            'role_id' => in_array((int) ($_POST['role_id'] ?? 2), [1, 2], true) ? (int) $_POST['role_id'] : (int) $target['role_id'],
            'username' => Validation::clean($_POST['username'] ?? $target['username']),
            'email' => Validation::clean($_POST['email'] ?? $target['email']),
            'full_name' => Validation::clean($_POST['full_name'] ?? $target['full_name']),
            'designation' => Validation::clean($_POST['designation'] ?? '') ?: null,
            'contact_no' => Validation::clean($_POST['contact_no'] ?? '') ?: null,
            'account_status' => in_array($newStatus, ['Active', 'Inactive', 'Locked'], true) ? $newStatus : 'Active',
        ]);

        $newPassword = (string) ($_POST['new_password'] ?? '');
        if ($newPassword !== '') {
            $pwErr = Security::validatePasswordStrength($newPassword);
            if ($pwErr !== null) {
                Response::redirect('/admin/users', null, $pwErr);
            }
            User::updatePassword($userId, Security::hashPassword($newPassword));
        }

        AuditService::log('UPDATE_STAFF_USER', 'users', 'user:' . $userId, "Updated staff user {$target['username']}");
        Response::redirect('/admin/users', 'Staff account updated.');
    }

    // -------------------------------------------------------------------------
    // Academic Batches & SHS Strands Management
    // -------------------------------------------------------------------------
    public function academicsIndex(): void
    {
        Response::view('admin/academics', [
            'pageTitle' => 'Academic Batches & SHS Strands',
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Batches & SHS Strands'],
            ],
            'batches' => SettingsService::batches(false),
            'strands' => SettingsService::strands(false),
        ]);
    }

    public function saveBatch(): void
    {
        $year = (int) ($_POST['batch_year'] ?? 0);
        $ay = Validation::clean($_POST['academic_year'] ?? '');
        $desc = Validation::clean($_POST['description'] ?? '');
        $status = in_array($_POST['status'] ?? '', ['Active', 'Archived'], true) ? $_POST['status'] : 'Active';

        if (!Validation::isValidYear($year, 1995, (int) date('Y') + 5)) {
            Response::redirect('/admin/academics', null, 'Please provide a valid batch year.');
        }
        if ($ay === '') {
            $ay = 'SY ' . ($year - 1) . '-' . $year;
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO academic_batches (batch_year, academic_year, description, status)
             VALUES (:yr, :ay, :desc, :st)
             ON DUPLICATE KEY UPDATE academic_year = VALUES(academic_year), description = VALUES(description), status = VALUES(status)'
        );
        $stmt->execute([':yr' => $year, ':ay' => $ay, ':desc' => $desc ?: null, ':st' => $status]);

        AuditService::log('SAVE_BATCH', 'academics', 'batch:' . $year, "Configured academic batch {$year} ({$status})");
        Response::redirect('/admin/academics', "Batch {$year} saved.");
    }

    public function saveStrand(): void
    {
        $code = strtoupper(Validation::clean($_POST['strand_code'] ?? ''));
        $name = Validation::clean($_POST['strand_name'] ?? '');
        $track = Validation::clean($_POST['track'] ?? 'Academic');
        $desc = Validation::clean($_POST['description'] ?? '');
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if ($code === '' || $name === '') {
            Response::redirect('/admin/academics', null, 'Strand code and strand name are required.');
        }

        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO shs_strands (strand_code, strand_name, track, description, is_active)
             VALUES (:code, :name, :track, :desc, :active)
             ON DUPLICATE KEY UPDATE strand_name = VALUES(strand_name), track = VALUES(track), description = VALUES(description), is_active = VALUES(is_active)'
        );
        $stmt->execute([
            ':code' => $code,
            ':name' => $name,
            ':track' => $track ?: 'Academic',
            ':desc' => $desc ?: null,
            ':active' => $isActive,
        ]);

        AuditService::log('SAVE_STRAND', 'academics', 'strand:' . $code, "Configured SHS strand {$code}");
        Response::redirect('/admin/academics', "SHS Strand '{$code}' saved.");
    }

    // -------------------------------------------------------------------------
    // System Settings, Survey Period, Retention & Database Backup / Restore
    // -------------------------------------------------------------------------
    public function settingsIndex(): void
    {
        $backupDir = (string) app_config('paths.backups');
        $backups = [];
        if (is_dir($backupDir)) {
            foreach (glob($backupDir . '/backup_*.sql') ?: [] as $file) {
                $backups[] = [
                    'name' => basename($file),
                    'size' => filesize($file) ?: 0,
                    'mtime' => filemtime($file) ?: time(),
                ];
            }
            usort($backups, static fn (array $a, array $b): int => $b['mtime'] <=> $a['mtime']);
        }

        Response::view('admin/settings', [
            'pageTitle' => 'System Configuration & Database Backups',
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Settings & DB Backups'],
            ],
            'settings' => SettingsService::all(true),
            'backups' => $backups,
        ]);
    }

    public function updateSettings(): void
    {
        $auth = current_auth();
        $uid = (int) $auth['id'];

        $keys = [
            'school_name' => 'school',
            'school_id' => 'school',
            'school_division' => 'school',
            'school_region' => 'school',
            'school_address' => 'school',
            'school_contact_email' => 'school',
            'active_survey_year' => 'survey',
            'survey_start_date' => 'survey',
            'survey_end_date' => 'survey',
            'default_directory_visibility' => 'privacy',
            'retention_years' => 'privacy',
            'privacy_notice_text' => 'privacy',
            'report_prepared_by' => 'reports',
            'report_reviewed_by' => 'reports',
            'report_approved_by' => 'reports',
        ];

        foreach ($keys as $key => $group) {
            if (array_key_exists($key, $_POST)) {
                SettingsService::set($key, Validation::clean((string) $_POST[$key]), $group, $uid);
            }
        }

        SettingsService::set('survey_open', isset($_POST['survey_open']) ? '1' : '0', 'survey', $uid);
        SettingsService::set('allow_same_year_survey_update', isset($_POST['allow_same_year_survey_update']) ? '1' : '0', 'survey', $uid);
        SettingsService::set('public_directory_enabled', isset($_POST['public_directory_enabled']) ? '1' : '0', 'privacy', $uid);

        AuditService::log('UPDATE_SETTINGS', 'settings', 'system_settings', 'Updated school, survey window, privacy, and signatory settings');
        Response::redirect('/admin/settings', 'System configuration saved.');
    }

    public function createBackup(): void
    {
        $pdo = Database::connection();
        $backupDir = (string) app_config('paths.backups');
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0775, true);
        }

        $tables = [
            'roles', 'users', 'academic_batches', 'shs_strands', 'system_settings',
            'alumni_profiles', 'tracer_responses', 'tracer_response_history',
            'alumni_opportunities', 'announcements', 'notifications', 'import_logs', 'audit_logs',
        ];

        $sql = "-- DTech Alumni Tracking System SQL Backup\n"
            . "-- Generated: " . date('Y-m-d H:i:s') . "\n"
            . "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\n\n";

        foreach ($tables as $table) {
            $rows = $pdo->query("SELECT * FROM `{$table}`")->fetchAll(PDO::FETCH_ASSOC);
            $sql .= "-- Table: {$table} (" . count($rows) . " rows)\n";
            $sql .= "DELETE FROM `{$table}`;\n";
            foreach ($rows as $row) {
                $cols = array_map(static fn (string $c): string => "`{$c}`", array_keys($row));
                $vals = array_map(static function ($v) use ($pdo): string {
                    return $v === null ? 'NULL' : $pdo->quote((string) $v);
                }, array_values($row));
                $sql .= "INSERT INTO `{$table}` (" . implode(', ', $cols) . ") VALUES (" . implode(', ', $vals) . ");\n";
            }
            $sql .= "\n";
        }
        $sql .= "SET FOREIGN_KEY_CHECKS = 1;\n";

        $filename = 'backup_' . date('Ymd_His') . '.sql';
        file_put_contents($backupDir . '/' . $filename, $sql);

        AuditService::log('CREATE_BACKUP', 'backup', $filename, 'Generated private SQL database backup');
        Response::redirect('/admin/settings', "Database backup '{$filename}' saved securely in storage/backups/.");
    }

    public function downloadBackup(array $params): void
    {
        $file = Security::sanitizeFilename((string) ($params['file'] ?? ''));
        if (!str_starts_with($file, 'backup_') || !str_ends_with($file, '.sql')) {
            Response::redirect('/admin/settings', null, 'Invalid backup file reference.');
        }

        $fullPath = (string) app_config('paths.backups') . '/' . $file;
        if (!is_file($fullPath)) {
            Response::redirect('/admin/settings', null, 'Backup file not found.');
        }

        AuditService::log('DOWNLOAD_BACKUP', 'backup', $file, 'Downloaded private SQL backup');
        Response::downloadContent($file, 'application/sql; charset=UTF-8', (string) file_get_contents($fullPath));
    }

    public function restoreBackup(): void
    {
        $selectedFile = Security::sanitizeFilename((string) ($_POST['backup_file'] ?? ''));
        if (!str_starts_with($selectedFile, 'backup_') || !str_ends_with($selectedFile, '.sql')) {
            Response::redirect('/admin/settings', null, 'Please choose a valid stored backup file to restore.');
        }

        $fullPath = (string) app_config('paths.backups') . '/' . $selectedFile;
        if (!is_file($fullPath)) {
            Response::redirect('/admin/settings', null, 'Selected backup file does not exist.');
        }

        $sqlContent = (string) file_get_contents($fullPath);
        $pdo = Database::connection();

        try {
            $lines = preg_split('/\r\n|\r|\n/', $sqlContent) ?: [];
            $statement = '';
            foreach ($lines as $line) {
                $trim = trim($line);
                if ($trim === '' || str_starts_with($trim, '--')) {
                    continue;
                }
                $statement .= $line . "\n";
                if (str_ends_with($trim, ';')) {
                    $pdo->exec($statement);
                    $statement = '';
                }
            }
            AuditService::log('RESTORE_BACKUP', 'backup', $selectedFile, 'Restored database state from backup');
            Response::redirect('/admin/settings', "Database successfully restored from '{$selectedFile}'.");
        } catch (\Throwable $e) {
            Response::redirect('/admin/settings', null, 'Database restore encountered an error: ' . $e->getMessage());
        }
    }

    public function auditLogs(): void
    {
        $page = max(1, (int) ($_GET['page'] ?? 1));
        $filters = [
            'q' => Validation::clean($_GET['q'] ?? ''),
            'module' => Validation::clean($_GET['module'] ?? ''),
            'actor_type' => Validation::clean($_GET['actor_type'] ?? ''),
        ];

        $pager = AuditService::paginate($filters, $page, 25);

        Response::view('admin/audit_logs', [
            'pageTitle' => 'Security & System Audit Logs',
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Audit Logs'],
            ],
            'filters' => $filters,
            'pager' => $pager,
        ]);
    }
}
