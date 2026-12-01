<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Security;
use App\Helpers\SpreadsheetHelper;
use App\Services\AlumniImportService;
use RuntimeException;

final class ImportController
{
    public function index(): void
    {
        $sessionImport = $_SESSION['_pending_import'] ?? null;
        $summary = $_SESSION['_last_import_summary'] ?? null;
        unset($_SESSION['_last_import_summary']);

        Response::view('admin/import', [
            'pageTitle' => 'Grade 10 & Grade 12 Batch Importer',
            'breadcrumbs' => [
                ['label' => 'Administration', 'url' => '/admin/dashboard'],
                ['label' => 'Batch Importer'],
            ],
            'pendingImport' => $sessionImport,
            'importSummary' => $summary,
            'mappableFields' => AlumniImportService::MAPPABLE_FIELDS,
            'importLogs' => AlumniImportService::recentLogs(15),
            'extraScripts' => ['js/importer.js'],
        ]);
    }

    public function uploadPreview(): void
    {
        $file = $_FILES['roster_file'] ?? null;
        if ($file === null || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Response::redirect('/admin/import', null, 'Please select a valid CSV or XLSX roster file to upload.');
        }

        $maxBytes = (int) app_config('max_upload_bytes', 5242880);
        if ((int) ($file['size'] ?? 0) > $maxBytes) {
            Response::redirect('/admin/import', null, 'Uploaded spreadsheet exceeds the 5 MB limit.');
        }

        $originalName = Security::sanitizeFilename((string) ($file['name'] ?? 'roster.csv'));
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if (!in_array($ext, ['csv', 'xlsx'], true)) {
            Response::redirect('/admin/import', null, 'Only .csv and .xlsx files are supported by the Batch Importer.');
        }

        $importDir = (string) app_config('paths.imports');
        if (!is_dir($importDir)) {
            mkdir($importDir, 0775, true);
        }

        $storedName = 'import_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $destPath = $importDir . '/' . $storedName;

        if (!move_uploaded_file((string) $file['tmp_name'], $destPath) && !copy((string) $file['tmp_name'], $destPath)) {
            Response::redirect('/admin/import', null, 'Unable to store uploaded file for preview.');
        }

        try {
            $parsed = SpreadsheetHelper::readTabularFile($destPath, $ext);
            $autoMap = AlumniImportService::autoDetectMapping($parsed['headers']);
            $validation = AlumniImportService::validateMappedRows($parsed['rows'], $autoMap);
            $errFile = AlumniImportService::writeErrorReportCsv($validation['invalid']);

            $_SESSION['_pending_import'] = [
                'stage' => 'validated',
                'stored_file' => $storedName,
                'original_name' => $originalName,
                'extension' => $ext,
                'headers' => $parsed['headers'],
                'preview_rows' => array_slice($parsed['rows'], 0, 8, true),
                'total_rows' => count($parsed['rows']),
                'mapping' => $autoMap,
                'valid' => $validation['valid'],
                'invalid' => $validation['invalid'],
                'duplicate_count' => $validation['duplicate_count'],
                'error_report_file' => $errFile,
            ];

            Response::redirect('/admin/import', 'File uploaded and previewed. Review column mapping and validation results below.');
        } catch (\Throwable $e) {
            @unlink($destPath);
            Response::redirect('/admin/import', null, $e->getMessage());
        }
    }

    public function remapAndValidate(): void
    {
        $pending = $_SESSION['_pending_import'] ?? null;
        if (!is_array($pending) || empty($pending['stored_file'])) {
            Response::redirect('/admin/import', null, 'No active import session found. Please upload your file again.');
        }

        $filePath = (string) app_config('paths.imports') . '/' . basename((string) $pending['stored_file']);
        if (!is_file($filePath)) {
            unset($_SESSION['_pending_import']);
            Response::redirect('/admin/import', null, 'Temporary import file expired. Please upload again.');
        }

        $mapping = [];
        $submittedMap = $_POST['mapping'] ?? [];
        if (is_array($submittedMap)) {
            foreach (AlumniImportService::MAPPABLE_FIELDS as $field => $_label) {
                if (isset($submittedMap[$field]) && $submittedMap[$field] !== '') {
                    $mapping[$field] = (int) $submittedMap[$field];
                }
            }
        }

        try {
            $parsed = SpreadsheetHelper::readTabularFile($filePath, (string) $pending['extension']);
            $validation = AlumniImportService::validateMappedRows($parsed['rows'], $mapping);
            $errFile = AlumniImportService::writeErrorReportCsv($validation['invalid']);

            $pending['mapping'] = $mapping;
            $pending['valid'] = $validation['valid'];
            $pending['invalid'] = $validation['invalid'];
            $pending['duplicate_count'] = $validation['duplicate_count'];
            $pending['error_report_file'] = $errFile;
            $_SESSION['_pending_import'] = $pending;

            Response::redirect('/admin/import', 'Column mapping updated and records re-validated.');
        } catch (\Throwable $e) {
            Response::redirect('/admin/import', null, $e->getMessage());
        }
    }

    public function confirmImport(): void
    {
        $pending = $_SESSION['_pending_import'] ?? null;
        if (!is_array($pending) || empty($pending['stored_file'])) {
            Response::redirect('/admin/import', null, 'No validated import session to confirm.');
        }

        $validRecords = $pending['valid'] ?? [];
        if ($validRecords === []) {
            Response::redirect('/admin/import', null, 'There are zero valid records to import. Fix errors or adjust column mapping first.');
        }

        $auth = current_auth();
        try {
            $summary = AlumniImportService::commitValidRecords(
                $validRecords,
                (string) $pending['original_name'],
                count($pending['invalid'] ?? []),
                (int) ($pending['duplicate_count'] ?? 0),
                $pending['error_report_file'] ?? null,
                (int) $auth['id']
            );

            $filePath = (string) app_config('paths.imports') . '/' . basename((string) $pending['stored_file']);
            @unlink($filePath);
            unset($_SESSION['_pending_import']);
            $_SESSION['_last_import_summary'] = $summary;

            Response::redirect(
                '/admin/import',
                "Successfully imported {$summary['inserted']} alumni records into the centralized database!"
            );
        } catch (\Throwable $e) {
            Response::redirect('/admin/import', null, 'Batch import transaction failed: ' . $e->getMessage());
        }
    }

    public function cancelImport(): void
    {
        $pending = $_SESSION['_pending_import'] ?? null;
        if (is_array($pending) && !empty($pending['stored_file'])) {
            $filePath = (string) app_config('paths.imports') . '/' . basename((string) $pending['stored_file']);
            @unlink($filePath);
        }
        unset($_SESSION['_pending_import']);
        Response::redirect('/admin/import', 'Pending batch import cancelled.');
    }

    public function downloadTemplate(array $params): void
    {
        $format = strtolower((string) ($params['format'] ?? 'csv'));
        $headers = [
            'lrn', 'last_name', 'first_name', 'middle_name', 'suffix',
            'batch_year', 'exit_level', 'shs_strand', 'email', 'contact_no', 'gender', 'current_address',
        ];
        $sampleRows = [
            ['109876543201', 'Dela Cruz', 'Maria', 'Santos', '', '2025', 'SHS_Graduate', 'STEM', 'maria.delacruz@example.edu.ph', '09171234501', 'Female', 'Brgy. Zone I, Philippines'],
            ['109876543202', 'Reyes', 'Juan', 'Garcia', 'Jr.', '2025', 'JHS_Completer', '', 'juan.reyes@example.edu.ph', '09181234502', 'Male', 'Brgy. Zone II, Philippines'],
        ];

        if ($format === 'xlsx') {
            $excel = SpreadsheetHelper::toExcel('Alumni Import Template', $headers, $sampleRows);
            Response::downloadContent('alumni_import_template.' . $excel['extension'], $excel['mime'], $excel['bytes']);
        }

        $csv = SpreadsheetHelper::toCsv($headers, $sampleRows);
        Response::downloadContent('alumni_import_template.csv', 'text/csv; charset=UTF-8', $csv);
    }

    public function downloadErrorReport(array $params): void
    {
        $file = Security::sanitizeFilename((string) ($params['file'] ?? ''));
        if (!str_starts_with($file, 'import_errors_') || !str_ends_with($file, '.csv')) {
            throw new RuntimeException('Invalid error report filename.');
        }

        $fullPath = (string) app_config('paths.exports') . '/' . $file;
        if (!is_file($fullPath)) {
            Response::redirect('/admin/import', null, 'Requested error report file is no longer available.');
        }

        Response::downloadContent($file, 'text/csv; charset=UTF-8', (string) file_get_contents($fullPath));
    }
}
