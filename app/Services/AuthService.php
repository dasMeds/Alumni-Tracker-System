<?php

declare(strict_types=1);

namespace App\Services;

use App\Helpers\Security;
use App\Models\Alumni;
use App\Models\User;

final class AuthService
{
    public static function isSetupRequired(): bool
    {
        return User::countAdmins() === 0;
    }

    /**
     * Authenticates either a staff user (admin/coordinator via username or email)
     * or an alumnus/graduate (via 12-digit LRN or registered email).
     *
     * @return array{ok:bool, error?:string, redirect?:string}
     */
    public static function attempt(string $identifier, string $password): array
    {
        $identifier = trim($identifier);
        if ($identifier === '' || $password === '') {
            return ['ok' => false, 'error' => 'Please enter your LRN, username, or email and password.'];
        }

        $maxAttempts = (int) app_config('max_login_attempts', 5);
        $lockMinutes = (int) app_config('lockout_minutes', 15);

        // 1. Check staff accounts first (unless identifier is a 12-digit LRN)
        if (!preg_match('/^\d{12}$/', $identifier)) {
            $staff = User::findByIdentifier($identifier);
            if ($staff !== null) {
                if ($staff['account_status'] === 'Inactive') {
                    AuditService::log('LOGIN_BLOCKED', 'auth', 'user:' . $staff['user_id'], 'Inactive staff account login attempt', 'user', (int) $staff['user_id'], $staff['full_name']);
                    return ['ok' => false, 'error' => 'This staff account is currently inactive. Contact the School ICT Administrator.'];
                }
                if (!empty($staff['locked_until']) && strtotime((string) $staff['locked_until']) > time()) {
                    return ['ok' => false, 'error' => 'Too many failed login attempts. Account is temporarily locked until ' . date('g:i A', strtotime((string) $staff['locked_until'])) . '.'];
                }

                if (!Security::verifyPassword($password, (string) $staff['password_hash'])) {
                    User::recordLoginFailure((int) $staff['user_id'], $maxAttempts, $lockMinutes);
                    AuditService::log('LOGIN_FAILED', 'auth', 'user:' . $staff['user_id'], 'Invalid password for staff account', 'user', (int) $staff['user_id'], $staff['full_name']);
                    return ['ok' => false, 'error' => 'Invalid login credentials.'];
                }

                User::recordLoginSuccess((int) $staff['user_id']);
                Security::regenerateSession();

                $role = (string) $staff['role_slug'];
                $_SESSION['auth'] = [
                    'type' => 'user',
                    'id' => (int) $staff['user_id'],
                    'role' => $role,
                    'role_label' => (string) $staff['role_name'],
                    'name' => (string) $staff['full_name'],
                    'email' => (string) $staff['email'],
                    'identifier' => (string) $staff['username'],
                ];

                AuditService::log('LOGIN_SUCCESS', 'auth', 'user:' . $staff['user_id'], 'Staff login succeeded (' . $role . ')');

                return [
                    'ok' => true,
                    'redirect' => $role === 'admin' ? '/admin/dashboard' : '/coordinator/dashboard',
                ];
            }
        }

        // 2. Check alumni accounts by LRN or email
        $alumnus = Alumni::findByIdentifier($identifier);
        if ($alumnus === null) {
            AuditService::log('LOGIN_FAILED', 'auth', null, 'Unknown identifier: ' . substr($identifier, 0, 40), 'system');
            return ['ok' => false, 'error' => 'Invalid login credentials.'];
        }

        if ($alumnus['account_status'] !== 'Active') {
            AuditService::log('LOGIN_BLOCKED', 'auth', 'alumni:' . $alumnus['alumni_id'], 'Non-active alumni account (' . $alumnus['account_status'] . ')', 'alumni', (int) $alumnus['alumni_id'], $alumnus['full_name']);
            return ['ok' => false, 'error' => 'Your alumni account is ' . strtolower((string) $alumnus['account_status']) . '. Please coordinate with the School ICT Office.'];
        }

        if (!empty($alumnus['locked_until']) && strtotime((string) $alumnus['locked_until']) > time()) {
            return ['ok' => false, 'error' => 'Too many failed sign-in attempts. Please wait and try again at ' . date('g:i A', strtotime((string) $alumnus['locked_until'])) . '.'];
        }

        if (!Security::verifyPassword($password, (string) $alumnus['password_hash'])) {
            Alumni::recordLoginFailure((int) $alumnus['alumni_id'], $maxAttempts, $lockMinutes);
            AuditService::log('LOGIN_FAILED', 'auth', 'alumni:' . $alumnus['alumni_id'], 'Invalid password for alumni account', 'alumni', (int) $alumnus['alumni_id'], $alumnus['full_name']);
            return ['ok' => false, 'error' => 'Invalid login credentials.'];
        }

        Alumni::recordLoginSuccess((int) $alumnus['alumni_id']);
        Security::regenerateSession();

        $_SESSION['auth'] = [
            'type' => 'alumni',
            'id' => (int) $alumnus['alumni_id'],
            'role' => 'alumni',
            'role_label' => exit_level_label((string) $alumnus['exit_level']),
            'name' => (string) $alumnus['full_name'],
            'email' => (string) ($alumnus['email'] ?? ''),
            'identifier' => (string) $alumnus['lrn'],
            'batch_year' => (int) $alumnus['batch_year'],
            'exit_level' => (string) $alumnus['exit_level'],
            'shs_strand' => (string) ($alumnus['shs_strand'] ?? ''),
        ];

        // Ensure annual tracer survey availability notification is sent once per active survey year
        $surveyYear = (int) (SettingsService::get('active_survey_year', date('Y')) ?? date('Y'));
        if (SettingsService::get('survey_open', '1') === '1') {
            Alumni::ensureSurveyReminderNotification((int) $alumnus['alumni_id'], $surveyYear);
        }

        AuditService::log('LOGIN_SUCCESS', 'auth', 'alumni:' . $alumnus['alumni_id'], 'Alumni login succeeded');

        return [
            'ok' => true,
            'redirect' => !empty($alumnus['must_change_password']) ? '/alumni/profile?tab=security' : '/alumni/dashboard',
        ];
    }

    public static function logout(): void
    {
        $auth = current_auth();
        if ($auth !== null) {
            AuditService::log('LOGOUT', 'auth', $auth['type'] . ':' . $auth['id'], 'Signed out');
        }

        $_SESSION = [];
        if (PHP_SAPI !== 'cli' && ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'] ?? '',
                (bool) $params['secure'],
                (bool) $params['httponly']
            );
        }
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }

    public static function homeRouteForCurrentUser(): string
    {
        $auth = current_auth();
        if ($auth === null) {
            return '/login';
        }
        return match ($auth['role'] ?? '') {
            'admin' => '/admin/dashboard',
            'coordinator' => '/coordinator/dashboard',
            'alumni' => '/alumni/dashboard',
            default => '/login',
        };
    }
}
