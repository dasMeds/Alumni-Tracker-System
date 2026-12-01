<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Models\Notification;

final class NotificationService
{
    public static function notifyAlumni(
        int $alumniId,
        string $title,
        string $message,
        string $category = 'general',
        ?string $actionUrl = null
    ): void {
        try {
            Notification::create('alumni', $alumniId, $title, $message, $category, $actionUrl);
        } catch (\Throwable $e) {
            app_log('warning', 'notifyAlumni failed: ' . $e->getMessage());
        }
    }

    public static function notifyUser(
        int $userId,
        string $title,
        string $message,
        string $category = 'general',
        ?string $actionUrl = null
    ): void {
        try {
            Notification::create('user', $userId, $title, $message, $category, $actionUrl);
        } catch (\Throwable $e) {
            app_log('warning', 'notifyUser failed: ' . $e->getMessage());
        }
    }

    public static function notifyStaffByRoles(
        array $roleSlugs,
        string $title,
        string $message,
        string $category = 'system',
        ?string $actionUrl = null
    ): void {
        if ($roleSlugs === []) {
            return;
        }
        try {
            $pdo = Database::connection();
            $placeholders = implode(',', array_fill(0, count($roleSlugs), '?'));
            $stmt = $pdo->prepare(
                "SELECT u.user_id FROM users u
                 INNER JOIN roles r ON r.role_id = u.role_id
                 WHERE u.account_status = 'Active' AND r.role_slug IN ({$placeholders})"
            );
            $stmt->execute(array_values($roleSlugs));
            foreach ($stmt->fetchAll() as $row) {
                Notification::create('user', (int) $row['user_id'], $title, $message, $category, $actionUrl);
            }
        } catch (\Throwable $e) {
            app_log('warning', 'notifyStaffByRoles failed: ' . $e->getMessage());
        }
    }

    public static function notifyAllActiveAlumni(
        string $title,
        string $message,
        string $category = 'announcement',
        ?string $actionUrl = null,
        ?string $exitLevelFilter = null
    ): int {
        try {
            $pdo = Database::connection();
            $where = "account_status = 'Active'";
            $params = [
                ':cat' => $category,
                ':title' => $title,
                ':msg' => $message,
                ':url' => $actionUrl,
            ];
            if ($exitLevelFilter !== null && in_array($exitLevelFilter, ['JHS_Completer', 'SHS_Graduate'], true)) {
                $where .= ' AND exit_level = :el';
                $params[':el'] = $exitLevelFilter;
            }
            $stmt = $pdo->prepare(
                "INSERT INTO notifications (recipient_type, recipient_id, category, title, message, action_url)
                 SELECT 'alumni', alumni_id, :cat, :title, :msg, :url FROM alumni_profiles WHERE {$where}"
            );
            $stmt->execute($params);
            return $stmt->rowCount();
        } catch (\Throwable $e) {
            app_log('warning', 'notifyAllActiveAlumni failed: ' . $e->getMessage());
            return 0;
        }
    }

    public static function unreadCount(string $recipientType, int $recipientId): int
    {
        return Notification::unreadCount($recipientType, $recipientId);
    }

    public static function recent(string $recipientType, int $recipientId, int $limit = 5): array
    {
        return Notification::listForRecipient($recipientType, $recipientId, $limit);
    }
}
