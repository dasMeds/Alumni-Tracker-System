<?php

declare(strict_types=1);

use App\Helpers\PdfExporter;
use App\Helpers\Security;
use App\Helpers\SpreadsheetHelper;
use App\Helpers\Validation;

return static function (callable $assert): void {
    // 1. LRN & Input Validation
    $assert(Validation::isValidLrn('109876543210') === true, 'Valid 12-digit LRN accepted');
    $assert(Validation::isValidLrn('12345') === false, 'Short LRN rejected');
    $assert(Validation::isValidLrn('10987654321A') === false, 'Non-numeric LRN rejected');
    $assert(Validation::isValidEmail('graduate@school.edu.ph') === true, 'Valid email accepted');
    $assert(Validation::isValidEmail('invalid-email') === false, 'Malformed email rejected');
    $assert(Validation::isValidExitLevel('JHS_Completer') === true, 'JHS_Completer accepted');
    $assert(Validation::isValidExitLevel('SHS_Graduate') === true, 'SHS_Graduate accepted');
    $assert(Validation::isValidExitLevel('College') === false, 'Invalid exit level rejected');

    foreach (['Higher_Education', 'Employment', 'Entrepreneurship', 'Middle_Level_Skills', 'Unemployed'] as $cat) {
        $assert(Validation::isValidK12Exit($cat) === true, "K-12 exit category {$cat} accepted");
    }

    // 2. Password Hashing & CSRF Security
    $hash = Security::hashPassword('SecurePass123');
    $assert($hash !== 'SecurePass123', 'Password hash never stores plaintext');
    $assert(Security::verifyPassword('SecurePass123', $hash) === true, 'Password verification succeeds for matching secret');
    $assert(Security::verifyPassword('WrongPass999', $hash) === false, 'Password verification rejects wrong secret');
    $assert(Security::validatePasswordStrength('short1') !== null, 'Weak short password rejected');
    $assert(Security::validatePasswordStrength('StrongPass2026') === null, 'Strong alphanumeric password accepted');

    $token = Security::csrfToken();
    $assert(strlen($token) === 64, '64-char hex CSRF token generated');
    $assert(Security::verifyCsrf($token) === true, 'Valid CSRF token accepted');
    $assert(Security::verifyCsrf('tampered_token') === false, 'Tampered CSRF token rejected');

    // 3. CSV & Excel Round-Trip
    $headers = ['lrn', 'full_name', 'batch_year'];
    $rows = [['109876543299', 'Test Graduate', '2025']];
    $csvBytes = SpreadsheetHelper::toCsv($headers, $rows);
    $tmpCsv = sys_get_temp_dir() . '/ats_unit_' . uniqid('', true) . '.csv';
    file_put_contents($tmpCsv, $csvBytes);
    $parsedCsv = SpreadsheetHelper::readTabularFile($tmpCsv, 'csv');
    @unlink($tmpCsv);
    $assert($parsedCsv['headers'] === $headers, 'CSV headers round-trip accurately');
    $assert(count($parsedCsv['rows']) === 1 && reset($parsedCsv['rows'])[0] === '109876543299', 'CSV LRN preserved');

    $excelOut = SpreadsheetHelper::toExcel('Test Sheet', $headers, $rows);
    $assert(in_array($excelOut['extension'], ['xlsx', 'xls'], true) && strlen($excelOut['bytes']) > 100, 'Excel export generates valid payload');
    if ($excelOut['extension'] === 'xlsx') {
        $tmpXlsx = sys_get_temp_dir() . '/ats_unit_' . uniqid('', true) . '.xlsx';
        file_put_contents($tmpXlsx, $excelOut['bytes']);
        $parsedXlsx = SpreadsheetHelper::readTabularFile($tmpXlsx, 'xlsx');
        @unlink($tmpXlsx);
        $assert(reset($parsedXlsx['rows'])[0] === '109876543299', 'XLSX reader preserves 12-digit LRN string');
    }

    // 4. Pure-PHP PDF Generator
    $pdf = PdfExporter::generateReportPdf(
        'DTech Integrated Secondary School',
        'Schools Division Office',
        'UNIT TEST REPORT',
        'Survey Year: 2026',
        ['Total Alumni' => 10],
        ['Batch', 'Count'],
        [['Batch 2025', 10]],
        ['prepared_by' => 'Coordinator', 'reviewed_by' => 'Reviewer', 'approved_by' => 'Principal']
    );
    $assert(str_starts_with($pdf, '%PDF-1.4') && str_contains($pdf, '%%EOF'), 'PDF 1.4 binary structure generated');
};
