<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Helpers\Response;
use App\Helpers\Security;
use App\Helpers\Validation;
use App\Models\Alumni;
use App\Services\AuditService;
use App\Services\SettingsService;
use App\Validators\AlumniValidator;

final class AlumniController
{
    public function profile(): void
    {
        $auth = current_auth();
        $alumniId = (int) $auth['id'];
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/logout');
        }

        Response::view('alumni/profile', [
            'pageTitle' => 'My Alumni Profile',
            'breadcrumbs' => [
                ['label' => 'My Dashboard', 'url' => '/alumni/dashboard'],
                ['label' => 'My Profile'],
            ],
            'alumnus' => $alumnus,
            'completionPercent' => Alumni::computeCompletionPercent($alumnus),
            'activeTab' => Validation::clean($_GET['tab'] ?? 'profile'),
        ]);
    }

    public function updateProfile(): void
    {
        $auth = current_auth();
        $alumniId = (int) $auth['id'];
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/logout');
        }

        $errors = AlumniValidator::validateSelfProfile($_POST, $alumniId);
        if ($errors !== []) {
            set_old_input($_POST);
            Response::redirect('/alumni/profile', null, implode(' ', $errors));
        }

        $newPhoto = null;
        if (!empty($_FILES['profile_photo']) && ($_FILES['profile_photo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                $newPhoto = Security::storeProfilePhoto($_FILES['profile_photo'], $alumniId);
                // Remove old photo if replaced
                if (!empty($alumnus['profile_photo'])) {
                    $oldPath = (string) app_config('paths.uploads') . '/' . basename((string) $alumnus['profile_photo']);
                    @unlink($oldPath);
                }
            } catch (\Throwable $e) {
                Response::redirect('/alumni/profile', null, $e->getMessage());
            }
        }

        Alumni::updateSelfProfile($alumniId, $_POST, $newPhoto);
        $_SESSION['auth']['email'] = strtolower(Validation::clean($_POST['email'] ?? ''));

        AuditService::log('UPDATE_SELF_PROFILE', 'alumni', 'alumni:' . $alumniId, 'Graduate updated personal/career profile');
        Response::redirect('/alumni/profile', 'Your alumni profile has been updated.');
    }

    public function changePassword(): void
    {
        $auth = current_auth();
        $alumniId = (int) $auth['id'];
        $alumnus = Alumni::findById($alumniId);
        if ($alumnus === null) {
            Response::redirect('/logout');
        }

        $current = (string) ($_POST['current_password'] ?? '');
        $newPw = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['new_password_confirmation'] ?? '');

        if (!Security::verifyPassword($current, (string) $alumnus['password_hash'])) {
            Response::redirect('/alumni/profile?tab=security', null, 'Your current password is incorrect.');
        }

        $pwErr = Security::validatePasswordStrength($newPw);
        if ($pwErr !== null) {
            Response::redirect('/alumni/profile?tab=security', null, $pwErr);
        }

        if ($newPw !== $confirm) {
            Response::redirect('/alumni/profile?tab=security', null, 'New password confirmation does not match.');
        }

        Alumni::updatePassword($alumniId, Security::hashPassword($newPw), false);
        Security::regenerateSession();
        AuditService::log('CHANGE_PASSWORD', 'alumni', 'alumni:' . $alumniId, 'Graduate changed account password');

        Response::redirect('/alumni/profile?tab=security', 'Password updated securely!');
    }

    /**
     * Privacy-controlled Alumni Directory (accessible to authenticated users, and guests when enabled).
     */
    public function directory(): void
    {
        $auth = current_auth();
        $publicEnabled = SettingsService::get('public_directory_enabled', '1') === '1';
        if ($auth === null && !$publicEnabled) {
            Response::redirect('/login', null, 'Please sign in to browse the Alumni Directory.');
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $filters = [
            'q' => Validation::clean($_GET['q'] ?? ''),
            'batch_year' => Validation::clean($_GET['batch_year'] ?? ''),
            'exit_level' => Validation::clean($_GET['exit_level'] ?? ''),
            'shs_strand' => Validation::clean($_GET['shs_strand'] ?? ''),
        ];

        $pager = Alumni::paginateDirectory($filters, $auth !== null, $page, 12);

        Response::view('directory/index', [
            'pageTitle' => 'Alumni Directory',
            'breadcrumbs' => [['label' => 'Alumni Directory']],
            'filters' => $filters,
            'pager' => $pager,
            'batches' => SettingsService::batches(true),
            'strands' => SettingsService::strands(true),
        ], $auth !== null ? 'layouts/app' : 'layouts/guest');
    }
}
