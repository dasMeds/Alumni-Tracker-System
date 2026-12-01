<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "This setup utility may only be run from the command line.\n");
    exit(1);
}

require_once dirname(__DIR__) . '/bootstrap/app.php';

use App\Helpers\Security;
use App\Helpers\Validation;
use App\Models\User;
use App\Services\AuditService;
use App\Services\SettingsService;

echo "==============================================================\n";
echo " JHS COMPLETER & SHS GRADUATE ALUMNI TRACKING SYSTEM\n";
echo " Secure First-Time Administrator Initialization\n";
echo "==============================================================\n\n";

try {
    if (User::countAdmins() > 0) {
        echo "[INFO] An Administrator account already exists. Setup is disabled.\n";
        exit(0);
    }

    $prompt = static function (string $label, string $default = ''): string {
        $suffix = $default !== '' ? " [{$default}]" : '';
        echo "{$label}{$suffix}: ";
        $line = fgets(STDIN);
        $val = $line !== false ? trim($line) : '';
        return $val !== '' ? $val : $default;
    };

    $schoolName = $prompt('School Name', 'DTech Integrated Secondary School');
    $fullName = $prompt('Administrator Full Name', 'School ICT Coordinator');
    $username = $prompt('Administrator Username', 'ict_admin');
    $email = $prompt('Administrator Email', 'ict.admin@school.edu.ph');
    $password = $prompt('Administrator Password (min 8 chars, letters + numbers)');

    if (!Validation::isValidEmail($email)) {
        fwrite(STDERR, "[ERROR] Invalid email address.\n");
        exit(1);
    }
    $pwErr = Security::validatePasswordStrength($password);
    if ($pwErr !== null) {
        fwrite(STDERR, "[ERROR] {$pwErr}\n");
        exit(1);
    }

    $adminId = User::create([
        'role_id' => 1,
        'username' => $username,
        'email' => $email,
        'full_name' => $fullName,
        'designation' => 'School ICT Coordinator',
        'password_hash' => Security::hashPassword($password),
        'account_status' => 'Active',
    ]);

    SettingsService::set('school_name', $schoolName, 'school', $adminId);
    SettingsService::set('setup_completed', '1', 'system', $adminId);
    AuditService::log('INITIAL_SETUP', 'system', 'user:' . $adminId, 'First-time administrator created via CLI', 'user', $adminId, $fullName);

    echo "\n[SUCCESS] Administrator '{$username}' initialized. First-time setup is now locked.\n";
} catch (\Throwable $e) {
    fwrite(STDERR, "[ERROR] " . $e->getMessage() . "\n");
    exit(1);
}
