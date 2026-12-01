<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap/app.php';

echo "==============================================================\n";
echo " JHS COMPLETER & SHS GRADUATE ALUMNI TRACKING SYSTEM\n";
echo " Automated Unit & Database Integration Test Suite\n";
echo "==============================================================\n\n";

$passed = 0;
$failed = 0;

$assert = static function (bool $condition, string $description) use (&$passed, &$failed): void {
    if ($condition) {
        $passed++;
        echo "  [PASS] {$description}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$description}\n";
    }
};

echo "1. Unit Tests (Validation, Security, CSRF, CSV/XLSX, PDF)...\n";
$unitSuite = require __DIR__ . '/Unit/ValidationAndSecurityTest.php';
$unitSuite($assert);

echo "\n2. Database & Service Integration Tests (MySQL, Importer, Tracer, Analytics, Reports)...\n";
$integrationSuite = require __DIR__ . '/Integration/DatabaseAndServicesTest.php';
$integrationSuite($assert);

echo "\n--------------------------------------------------------------\n";
echo "Test Results: {$passed} passed, {$failed} failed.\n";
echo "==============================================================\n";

exit($failed > 0 ? 1 : 0);
