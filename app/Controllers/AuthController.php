<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Security;
use App\Helpers\Validation;
use App\Models\Alumni;
use App\Models\Notification;
use App\Models\User;
use App\Services\AuditService;
use App\Services\AuthService;
use App\Services\NotificationService;
use App\Services\SettingsService;

final class AuthController
{
    public function home(): void
    {
        if (AuthService::isSetupRequired()) {
            Response::redirect('/setup');
        }
        $auth = current_auth();
        if ($auth !== null) {
            Response::redirect(AuthService::homeRouteForCurrentUser());
        }
        Response::redirect('/login');
    }

    public function showLogin(): void
    {
        if (AuthService::isSetupRequired()) {
            Response::redirect('/setup');
        }
        if (current_auth() !== null) {
            Response::redirect(AuthService::homeRouteForCurrentUser());
        }

        Response::view('auth/login', [
            'pageTitle' => 'Sign In',
        ], 'layouts/guest');
    }

    public function login(): void
    {
        $identifier = Validation::clean($_POST['identifier'] ?? '');
        $password = (string) ($_POST['password'] ?? '');

        set_old_input(['identifier' => $identifier]);

        $result = AuthService::attempt($identifier, $password);
        if (!$result['ok']) {
            Response::redirect('/login', null, $result['error'] ?? 'Authentication failed.');
        }

        clear_old_input();
        Response::redirect((string) $result['redirect'], 'Welcome back!');
    }

    public function logout(): void
    {
        AuthService::logout();
        Response::redirect('/login', 'You have signed out securely.');
    }

    public function showSetup(): void
    {
        if (!AuthService::isSetupRequired()) {
            Response::redirect('/login', null, 'Initial system setup has already been completed and locked.');
        }

        Response::view('auth/setup', [
            'pageTitle' => 'First-Time System Initialization',
        ], 'layouts/guest');
    }

    public function completeSetup(): void
    {
        if (!AuthService::isSetupRequired()) {
            Response::redirect('/login', null, 'Initial system setup is already disabled.');
        }

        $schoolName = Validation::clean($_POST['school_name'] ?? 'DTech Integrated Secondary School');
        $schoolDivision = Validation::clean($_POST['school_division'] ?? 'Schools Division Office');
        $schoolAddress = Validation::clean($_POST['school_address'] ?? 'Philippines');

        $adminName = Validation::clean($_POST['admin_full_name'] ?? '');
        $adminUsername = Validation::clean($_POST['admin_username'] ?? '');
        $adminEmail = Validation::clean($_POST['admin_email'] ?? '');
        $adminPassword = (string) ($_POST['admin_password'] ?? '');
        $adminConfirm = (string) ($_POST['admin_password_confirmation'] ?? '');

        $coordName = Validation::clean($_POST['coord_full_name'] ?? '');
        $coordUsername = Validation::clean($_POST['coord_username'] ?? '');
        $coordEmail = Validation::clean($_POST['coord_email'] ?? '');
        $coordPassword = (string) ($_POST['coord_password'] ?? '');

        set_old_input($_POST);

        $errors = [];
        if ($schoolName === '') {
            $errors[] = 'School name is required.';
        }
        if ($adminName === '' || $adminUsername === '') {
            $errors[] = 'Administrator full name and username are required.';
        }
        if (!Validation::isValidEmail($adminEmail)) {
            $errors[] = 'A valid Administrator email address is required.';
        }
        $pwErr = Security::validatePasswordStrength($adminPassword);
        if ($pwErr !== null) {
            $errors[] = 'Administrator password: ' . $pwErr;
        }
        if ($adminPassword !== $adminConfirm) {
            $errors[] = 'Administrator password confirmation does not match.';
        }

        $createCoordinator = ($coordName !== '' || $coordUsername !== '' || $coordEmail !== '');
        if ($createCoordinator) {
            if ($coordName === '' || $coordUsername === '' || !Validation::isValidEmail($coordEmail)) {
                $errors[] = 'Complete full name, username, and valid email for the optional Guidance Coordinator account, or leave all coordinator fields blank.';
            }
            if (strtolower($coordUsername) === strtolower($adminUsername) || strtolower($coordEmail) === strtolower($adminEmail)) {
                $errors[] = 'Coordinator username and email must differ from the Administrator account.';
            }
            $coordPwErr = Security::validatePasswordStrength($coordPassword);
            if ($coordPwErr !== null) {
                $errors[] = 'Coordinator password: ' . $coordPwErr;
            }
        }

        if ($errors !== []) {
            Response::redirect('/setup', null, implode(' ', $errors));
        }

        $adminId = User::create([
            'role_id' => 1,
            'username' => $adminUsername,
            'email' => $adminEmail,
            'full_name' => $adminName,
            'designation' => 'School ICT Coordinator',
            'password_hash' => Security::hashPassword($adminPassword),
            'account_status' => 'Active',
        ]);

        if ($createCoordinator) {
            $coordId = User::create([
                'role_id' => 2,
                'username' => $coordUsername,
                'email' => $coordEmail,
                'full_name' => $coordName,
                'designation' => 'SHS Career Advocate / Guidance Coordinator',
                'password_hash' => Security::hashPassword($coordPassword),
                'account_status' => 'Active',
            ]);
            AuditService::log('CREATE_COORDINATOR', 'system', 'user:' . $coordId, 'Initial Guidance Coordinator created during setup', 'user', $adminId, $adminName);
        }

        SettingsService::set('school_name', $schoolName, 'school', $adminId);
        SettingsService::set('school_division', $schoolDivision, 'school', $adminId);
        SettingsService::set('school_address', $schoolAddress, 'school', $adminId);
        SettingsService::set('setup_completed', '1', 'system', $adminId);

        AuditService::log('INITIAL_SETUP', 'system', 'user:' . $adminId, 'First-time web setup completed and locked', 'user', $adminId, $adminName);
        clear_old_input();

        Response::redirect('/login', 'System initialized! Sign in with your new Administrator credentials. Setup is now permanently disabled.');
    }

    public function showForgotPassword(): void
    {
        Response::view('auth/forgot_password', [
            'pageTitle' => 'Password Recovery Request',
        ], 'layouts/guest');
    }

    public function submitForgotPassword(): void
    {
        $identifier = Validation::clean($_POST['identifier'] ?? '');
        $contact = Validation::clean($_POST['verification_detail'] ?? '');

        if ($identifier === '' || $contact === '') {
            Response::redirect('/forgot-password', null, 'Please provide your LRN or registered email and verification contact details.');
        }

        $alumnus = Alumni::findByIdentifier($identifier);
        if ($alumnus !== null) {
            Alumni::requestPasswordReset((int) $alumnus['alumni_id'], 'Contact detail provided: ' . $contact);
            NotificationService::notifyStaffByRoles(
                ['admin'],
                'Password Reset Requested',
                "Graduate {$alumnus['full_name']} (Batch {$alumnus['batch_year']}) requested an administrator-assisted password reset.",
                'security',
                '/admin/alumni?reset_requested=1'
            );
            AuditService::log('PASSWORD_RESET_REQUEST', 'auth', 'alumni:' . $alumnus['alumni_id'], 'Graduate requested administrator password reset', 'alumni', (int) $alumnus['alumni_id'], $alumnus['full_name']);
        }

        // Generic response avoids account enumeration
        Response::redirect(
            '/login',
            'If an active alumni record matches your details, a password recovery request has been queued for the School ICT Coordinator.'
        );
    }

    public function showPrivacy(): void
    {
        $layout = current_auth() !== null ? 'layouts/app' : 'layouts/guest';
        Response::view('auth/privacy', [
            'pageTitle' => 'Data Privacy Notice (RA 10173)',
        ], $layout);
    }

    public function notifications(): void
    {
        $auth = current_auth();
        $items = Notification::listForRecipient((string) $auth['type'], (int) $auth['id'], 80);

        Response::view('auth/notifications', [
            'pageTitle' => 'Notifications',
            'breadcrumbs' => [['label' => 'Notifications']],
            'notifications' => $items,
        ]);
    }

    public function markNotificationRead(array $params): void
    {
        $auth = current_auth();
        $nid = (int) ($params['id'] ?? 0);
        if ($nid > 0) {
            Notification::markRead($nid, (string) $auth['type'], (int) $auth['id']);
        }
        $redirectTo = Validation::clean($_POST['redirect_to'] ?? '/notifications');
        if (!str_starts_with($redirectTo, '/')) {
            $redirectTo = '/notifications';
        }
        Response::redirect($redirectTo);
    }

    public function markAllNotificationsRead(): void
    {
        $auth = current_auth();
        Notification::markAllRead((string) $auth['type'], (int) $auth['id']);
        Response::redirect('/notifications', 'All notifications marked as read.');
    }

    /**
     * Securely serves profile avatars stored outside public/ only when permitted.
     */
    public function serveAvatar(array $params): void
    {
        $alumniId = (int) ($params['id'] ?? 0);
        $alumnus = $alumniId > 0 ? Alumni::findById($alumniId) : null;

        $servePlaceholder = static function (): never {
            $svg = BASE_PATH . '/public/assets/images/placeholders/avatar.svg';
            header('Content-Type: image/svg+xml');
            header('Cache-Control: public, max-age=3600');
            readfile($svg);
            exit;
        };

        if ($alumnus === null || empty($alumnus['profile_photo'])) {
            $servePlaceholder();
        }

        $auth = current_auth();
        $isOwnerOrStaff = $auth !== null && (
            in_array($auth['role'] ?? '', ['admin', 'coordinator'], true) ||
            ($auth['role'] === 'alumni' && (int) $auth['id'] === $alumniId)
        );
        $isDirectoryVisible = $alumnus['account_status'] === 'Active'
            && (int) $alumnus['directory_approved'] === 1
            && (
                $alumnus['directory_visibility'] === 'Public' ||
                ($auth !== null && $alumnus['directory_visibility'] === 'Alumni_Only')
            );

        if (!$isOwnerOrStaff && !$isDirectoryVisible) {
            $servePlaceholder();
        }

        $file = (string) app_config('paths.uploads') . '/' . basename((string) $alumnus['profile_photo']);
        if (!is_file($file)) {
            $servePlaceholder();
        }

        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $mime = match ($ext) {
            'png' => 'image/png',
            'webp' => 'image/webp',
            default => 'image/jpeg',
        };

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . (string) filesize($file));
        header('Cache-Control: private, max-age=1800');
        readfile($file);
        exit;
    }
}
