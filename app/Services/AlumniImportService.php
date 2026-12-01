<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Helpers\Security;
use App\Helpers\SpreadsheetHelper;
use App\Helpers\Validation;
use App\Models\Alumni;
use PDO;
use RuntimeException;

final class AlumniImportService
{
    public const MAPPABLE_FIELDS = [
        'lrn' => 'LRN (12-digit DepEd LRN) *',
        'last_name' => 'Last Name',
        'first_name' => 'First Name',
        'middle_name' => 'Middle Name',
        'suffix' => 'Suffix (Jr., III)',
        'full_name' => 'Full Name (if single column)',
        'batch_year' => 'Batch Year (e.g. 2025) *',
        'exit_level' => 'Exit Level (JHS_Completer / SHS_Graduate) *',
        'shs_strand' => 'SHS Strand (STEM, ABM, HUMSS, TVL-ICT...)',
        'email' => 'Email Address',
        'contact_no' => 'Contact / Mobile Number',
        'gender' => 'Gender (Male / Female)',
        'current_address' => 'Current Address',
        'initial_password' => 'Initial Password (optional; defaults to Batch + LRN last 6)',
    ];

    /**
     * Auto-guesses spreadsheet header indices for database columns.
     */
    public static function autoDetectMapping(array $headers): array
    {
        $aliases = [
            'lrn' => ['lrn', 'learner_reference_number', 'learner reference number', 'student_lrn'],
            'last_name' => ['last_name', 'lastname', 'surname', 'family_name', 'last name'],
            'first_name' => ['first_name', 'firstname', 'given_name', 'first name'],
            'middle_name' => ['middle_name', 'middlename', 'middle name', 'mi'],
            'suffix' => ['suffix', 'ext', 'name_extension'],
            'full_name' => ['full_name', 'fullname', 'name', 'graduate_name', 'student_name', 'full name'],
            'batch_year' => ['batch_year', 'batch', 'graduation_year', 'completion_year', 'batch year', 'year'],
            'exit_level' => ['exit_level', 'level', 'grade_level', 'exit level', 'completion_type'],
            'shs_strand' => ['shs_strand', 'strand', 'track_strand', 'shs strand'],
            'email' => ['email', 'email_address', 'e-mail', 'email address'],
            'contact_no' => ['contact_no', 'mobile', 'phone', 'contact_number', 'contact number', 'mobile_no'],
            'gender' => ['gender', 'sex'],
            'current_address' => ['current_address', 'address', 'home_address', 'current address'],
            'initial_password' => ['initial_password', 'password', 'temp_password'],
        ];

        $mapping = [];
        foreach ($headers as $colIdx => $rawHeader) {
            $norm = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '_', strtolower(trim($rawHeader))), '_'));
            $plain = strtolower(trim($rawHeader));
            foreach ($aliases as $field => $candidates) {
                if (!isset($mapping[$field]) && (in_array($norm, $candidates, true) || in_array($plain, $candidates, true))) {
                    $mapping[$field] = $colIdx;
                }
            }
        }
        return $mapping;
    }

    /**
     * Normalizes flexible exit level inputs (e.g. "Grade 10", "JHS", "Grade 12", "SHS") into enum values.
     */
    public static function normalizeExitLevel(string $raw): string
    {
        $u = strtoupper(trim($raw));
        if (in_array($u, ['JHS_COMPLETER', 'JHS COMPLETER', 'JHS', 'GRADE 10', 'G10', 'GRADE_10'], true)) {
            return 'JHS_Completer';
        }
        if (in_array($u, ['SHS_GRADUATE', 'SHS GRADUATE', 'SHS', 'GRADE 12', 'G12', 'GRADE_12'], true)) {
            return 'SHS_Graduate';
        }
        return trim($raw);
    }

    /**
     * Validates mapped spreadsheet rows against schema rules and existing database LRNs/emails.
     *
     * @return array{valid: array<int, array<string,mixed>>, invalid: array<int, array<string,mixed>>, duplicate_count: int}
     */
    public static function validateMappedRows(array $rows, array $mapping): array
    {
        $pdo = Database::connection();
        $existingLrns = array_flip($pdo->query('SELECT lrn FROM alumni_profiles')->fetchAll(PDO::FETCH_COLUMN) ?: []);
        $existingEmails = array_flip(
            array_map('strtolower', $pdo->query('SELECT email FROM alumni_profiles WHERE email IS NOT NULL')->fetchAll(PDO::FETCH_COLUMN) ?: [])
        );
        $validStrands = array_map(
            'strtoupper',
            $pdo->query('SELECT strand_code FROM shs_strands')->fetchAll(PDO::FETCH_COLUMN) ?: []
        );

        $seenLrnsInFile = [];
        $seenEmailsInFile = [];
        $valid = [];
        $invalid = [];
        $duplicateCount = 0;

        $extract = static function (array $row, string $field) use ($mapping): string {
            if (!isset($mapping[$field]) || $mapping[$field] === '' || $mapping[$field] === null) {
                return '';
            }
            $idx = (int) $mapping[$field];
            return isset($row[$idx]) ? trim((string) $row[$idx]) : '';
        };

        foreach ($rows as $rowNumber => $cols) {
            $rowErrors = [];
            $isDuplicate = false;

            $lrn = preg_replace('/\s+/', '', $extract($cols, 'lrn')) ?? '';
            $firstName = $extract($cols, 'first_name');
            $middleName = $extract($cols, 'middle_name');
            $lastName = $extract($cols, 'last_name');
            $suffix = $extract($cols, 'suffix');
            $fullName = $extract($cols, 'full_name');

            if ($fullName === '' && ($firstName !== '' || $lastName !== '')) {
                $fullName = Alumni::composeFullName([
                    'first_name' => $firstName,
                    'middle_name' => $middleName,
                    'last_name' => $lastName,
                    'suffix' => $suffix,
                ]);
            } elseif ($fullName !== '' && $firstName === '' && $lastName === '') {
                $parts = preg_split('/\s+/', $fullName) ?: [];
                $firstName = $parts[0] ?? $fullName;
                $lastName = count($parts) > 1 ? (string) end($parts) : '';
            }

            $batchYearRaw = $extract($cols, 'batch_year');
            $exitLevel = self::normalizeExitLevel($extract($cols, 'exit_level'));
            $strand = strtoupper($extract($cols, 'shs_strand'));
            if (in_array($strand, ['N/A', 'NONE', '-'], true)) {
                $strand = '';
            }
            $email = strtolower($extract($cols, 'email'));
            $contactNo = $extract($cols, 'contact_no');
            $genderRaw = ucfirst(strtolower($extract($cols, 'gender')));
            $gender = in_array($genderRaw, ['Male', 'Female'], true) ? $genderRaw : null;
            $address = $extract($cols, 'current_address');
            $initialPassword = $extract($cols, 'initial_password');

            // 1. Required fields & LRN checks
            if ($lrn === '') {
                $rowErrors[] = 'Missing required LRN';
            } elseif (!Validation::isValidLrn($lrn)) {
                $rowErrors[] = "Invalid LRN '{$lrn}' (must be 12 digits)";
            } elseif (isset($existingLrns[$lrn])) {
                $rowErrors[] = "Duplicate LRN '{$lrn}' already exists in alumni registry";
                $isDuplicate = true;
            } elseif (isset($seenLrnsInFile[$lrn])) {
                $rowErrors[] = "Duplicate LRN '{$lrn}' repeated inside uploaded file (first seen at row {$seenLrnsInFile[$lrn]})";
                $isDuplicate = true;
            } else {
                $seenLrnsInFile[$lrn] = $rowNumber;
            }

            if ($fullName === '') {
                $rowErrors[] = 'Missing required graduate name';
            }

            // 2. Batch year check
            if ($batchYearRaw === '') {
                $rowErrors[] = 'Missing required batch_year';
            } elseif (!Validation::isValidYear($batchYearRaw, 1995, (int) date('Y') + 5)) {
                $rowErrors[] = "Invalid batch_year '{$batchYearRaw}'";
            }

            // 3. Exit level & SHS strand checks
            if ($exitLevel === '') {
                $rowErrors[] = 'Missing required exit_level';
            } elseif (!Validation::isValidExitLevel($exitLevel)) {
                $rowErrors[] = "Invalid exit_level '{$exitLevel}' (use JHS_Completer or SHS_Graduate)";
            } elseif ($exitLevel === 'SHS_Graduate') {
                if ($strand === '') {
                    $rowErrors[] = 'Missing shs_strand for SHS_Graduate';
                } elseif ($validStrands !== [] && !in_array($strand, $validStrands, true)) {
                    $rowErrors[] = "Unrecognized shs_strand '{$strand}'";
                }
            } else {
                $strand = '';
            }

            // 4. Email checks
            if ($email !== '') {
                if (!Validation::isValidEmail($email)) {
                    $rowErrors[] = "Invalid email address '{$email}'";
                } elseif (isset($existingEmails[$email])) {
                    $rowErrors[] = "Duplicate email '{$email}' already registered";
                } elseif (isset($seenEmailsInFile[$email])) {
                    $rowErrors[] = "Duplicate email '{$email}' repeated in file";
                } else {
                    $seenEmailsInFile[$email] = $rowNumber;
                }
            }

            if ($contactNo !== '' && !Validation::isValidPhone($contactNo)) {
                $rowErrors[] = "Invalid contact number '{$contactNo}'";
            }

            if ($isDuplicate) {
                $duplicateCount++;
            }

            $record = [
                'row_number' => $rowNumber,
                'lrn' => $lrn,
                'full_name' => $fullName,
                'first_name' => $firstName,
                'middle_name' => $middleName,
                'last_name' => $lastName,
                'suffix' => $suffix,
                'batch_year' => (int) $batchYearRaw,
                'batch_year_raw' => $batchYearRaw,
                'exit_level' => $exitLevel,
                'shs_strand' => $strand ?: null,
                'email' => $email ?: null,
                'contact_no' => $contactNo ?: null,
                'gender' => $gender,
                'current_address' => $address ?: null,
                'initial_password' => $initialPassword,
            ];

            if ($rowErrors !== []) {
                $record['errors'] = $rowErrors;
                $invalid[] = $record;
            } else {
                $valid[] = $record;
            }
        }

        return [
            'valid' => $valid,
            'invalid' => $invalid,
            'duplicate_count' => $duplicateCount,
        ];
    }

    /**
     * Generates a private error report CSV in storage/exports/ for invalid rows.
     */
    public static function writeErrorReportCsv(array $invalidRows): ?string
    {
        if ($invalidRows === []) {
            return null;
        }
        $exportDir = (string) app_config('paths.exports');
        if (!is_dir($exportDir)) {
            mkdir($exportDir, 0775, true);
        }

        $filename = 'import_errors_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.csv';
        $headers = ['Row Number', 'LRN', 'Full Name', 'Batch Year', 'Exit Level', 'SHS Strand', 'Email', 'Validation Errors'];
        $rows = [];
        foreach ($invalidRows as $inv) {
            $rows[] = [
                $inv['row_number'],
                $inv['lrn'],
                $inv['full_name'],
                $inv['batch_year_raw'] ?? $inv['batch_year'],
                $inv['exit_level'],
                $inv['shs_strand'] ?? '',
                $inv['email'] ?? '',
                implode('; ', $inv['errors'] ?? []),
            ];
        }

        file_put_contents($exportDir . '/' . $filename, SpreadsheetHelper::toCsv($headers, $rows));
        return $filename;
    }

    /**
     * Commits validated alumni records in a single atomic MySQL transaction.
     */
    public static function commitValidRecords(
        array $validRecords,
        string $originalFilename,
        int $invalidCount,
        int $duplicateCount,
        ?string $errorReportFilename,
        int $importedByUserId
    ): array {
        $pdo = Database::connection();
        $defaultVisibility = SettingsService::get('default_directory_visibility', 'Alumni_Only') ?? 'Alumni_Only';
        $inserted = 0;

        $pdo->beginTransaction();
        try {
            $batchEnsureStmt = $pdo->prepare(
                "INSERT IGNORE INTO academic_batches (batch_year, academic_year, description, status)
                 VALUES (:yr, :ay, :desc, 'Active')"
            );

            foreach ($validRecords as $rec) {
                $yr = (int) $rec['batch_year'];
                $batchEnsureStmt->execute([
                    ':yr' => $yr,
                    ':ay' => 'SY ' . ($yr - 1) . '-' . $yr,
                    ':desc' => "Class of {$yr} Batch Import",
                ]);

                // Default initial password: DTech@<last6 of LRN> (requires password change on first login)
                $rawPassword = !empty($rec['initial_password']) && str_len((string) $rec['initial_password']) >= 8
                    ? (string) $rec['initial_password']
                    : ('DTech@' . substr((string) $rec['lrn'], -6));

                Alumni::create([
                    'lrn' => $rec['lrn'],
                    'full_name' => $rec['full_name'],
                    'first_name' => $rec['first_name'],
                    'middle_name' => $rec['middle_name'],
                    'last_name' => $rec['last_name'],
                    'suffix' => $rec['suffix'],
                    'gender' => $rec['gender'],
                    'batch_year' => $yr,
                    'exit_level' => $rec['exit_level'],
                    'shs_strand' => $rec['shs_strand'],
                    'email' => $rec['email'],
                    'contact_no' => $rec['contact_no'],
                    'current_address' => $rec['current_address'],
                    'password_hash' => Security::hashPassword($rawPassword),
                    'must_change_password' => 1,
                    'account_status' => 'Active',
                    'is_verified' => 1,
                    'directory_visibility' => $defaultVisibility,
                    'directory_approved' => 1,
                ]);
                $inserted++;
            }

            $totalRecords = $inserted + $invalidCount;
            $logStmt = $pdo->prepare(
                'INSERT INTO import_logs (
                    uploaded_filename, imported_by, total_records, successful_records,
                    failed_records, duplicate_records, error_report_file, summary_notes
                 ) VALUES (
                    :fname, :uid, :tot, :succ, :fail, :dup, :errfile, :notes
                 )'
            );
            $logStmt->execute([
                ':fname' => $originalFilename,
                ':uid' => $importedByUserId,
                ':tot' => $totalRecords,
                ':succ' => $inserted,
                ':fail' => $invalidCount,
                ':dup' => $duplicateCount,
                ':errfile' => $errorReportFilename,
                ':notes' => "Imported {$inserted} valid graduates; skipped {$invalidCount} invalid/duplicate rows.",
            ]);
            $importId = (int) $pdo->lastInsertId();

            $pdo->commit();

            NotificationService::notifyStaffByRoles(
                ['admin', 'coordinator'],
                'Batch Alumni Import Completed',
                "File '{$originalFilename}' processed: {$inserted} alumni imported, {$invalidCount} skipped.",
                'import',
                '/admin/import'
            );

            AuditService::log(
                'BATCH_IMPORT',
                'import',
                'import_log:' . $importId,
                "Imported {$inserted} alumni from {$originalFilename} ({$invalidCount} invalid, {$duplicateCount} duplicates)"
            );

            return [
                'import_id' => $importId,
                'total' => $totalRecords,
                'inserted' => $inserted,
                'failed' => $invalidCount,
                'duplicates' => $duplicateCount,
                'error_report_file' => $errorReportFilename,
            ];
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function recentLogs(int $limit = 15): array
    {
        $pdo = Database::connection();
        $limit = max(1, min(100, $limit));
        return $pdo->query(
            "SELECT il.*, u.full_name AS admin_name
             FROM import_logs il
             LEFT JOIN users u ON u.user_id = il.imported_by
             ORDER BY il.imported_at DESC, il.import_id DESC
             LIMIT {$limit}"
        )->fetchAll();
    }
}
