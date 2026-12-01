<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

final class Security
{
    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $submitted): bool
    {
        if (empty($_SESSION['_csrf_token']) || !is_string($submitted) || $submitted === '') {
            return false;
        }
        return hash_equals($_SESSION['_csrf_token'], $submitted);
    }

    public static function regenerateSession(): void
    {
        if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function hashPassword(string $plain): string
    {
        return password_hash($plain, PASSWORD_DEFAULT);
    }

    public static function verifyPassword(string $plain, string $hash): bool
    {
        return password_verify($plain, $hash);
    }

    public static function validatePasswordStrength(string $password): ?string
    {
        if (str_len($password) < 8) {
            return 'Password must be at least 8 characters long.';
        }
        if (!preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
            return 'Password must include both letters and numbers.';
        }
        return null;
    }

    public static function clientIp(): string
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '127.0.0.1';
    }

    public static function sanitizeFilename(string $filename): string
    {
        $clean = preg_replace('/[^A-Za-z0-9._-]/', '_', basename($filename)) ?? 'file';
        return ltrim($clean, '.');
    }

    /**
     * Validates and stores a profile image outside public/.
     * Returns relative stored filename inside storage/app/uploads/.
     */
    public static function storeProfilePhoto(array $file, int $alumniId): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Image upload failed. Please choose a valid photo under 5 MB.');
        }

        $maxBytes = (int) app_config('max_upload_bytes', 5242880);
        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('Profile photo must be between 1 byte and 5 MB.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        if ($tmp === '' || !is_file($tmp)) {
            throw new RuntimeException('Uploaded temporary image could not be verified.');
        }

        $ext = strtolower(pathinfo((string) ($file['name'] ?? ''), PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ext, $allowedExt, true)) {
            throw new RuntimeException('Only JPG, PNG, or WEBP profile pictures are permitted.');
        }

        // Inspect image header bytes safely (works with or without ext-fileinfo/ext-gd)
        $head = file_get_contents($tmp, false, null, 0, 16);
        $isJpg = is_string($head) && str_starts_with($head, "\xFF\xD8\xFF");
        $isPng = is_string($head) && str_starts_with($head, "\x89PNG\r\n\x1A\n");
        $isWebp = is_string($head) && substr($head, 0, 4) === 'RIFF' && substr($head, 8, 4) === 'WEBP';

        if (!$isJpg && !$isPng && !$isWebp) {
            throw new RuntimeException('The uploaded file is not a valid JPG, PNG, or WEBP image.');
        }

        $canonicalExt = $isPng ? 'png' : ($isWebp ? 'webp' : 'jpg');
        $uploadDir = (string) app_config('paths.uploads');
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $storedName = sprintf('alumni_%d_%s.%s', $alumniId, bin2hex(random_bytes(8)), $canonicalExt);
        $destination = $uploadDir . '/' . $storedName;

        if (!move_uploaded_file($tmp, $destination) && !copy($tmp, $destination)) {
            throw new RuntimeException('Could not save profile picture to secure storage.');
        }

        return $storedName;
    }
}
