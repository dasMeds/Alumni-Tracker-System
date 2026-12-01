<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

final class Notification
{
    public static function create(
        string $recipientType,
        int $recipientId,
        string $title,
        string $message,
        string $category = 'general',
        ?string $actionUrl = null
    ): int {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (recipient_type, recipient_id, category, title, message, action_url)
             VALUES (:rtype, :rid, :cat, :title, :msg, :url)'
        );
        $stmt->execute([
            ':rtype' => $recipientType,
            ':rid' => $recipientId,
            ':cat' => $category,
            ':title' => $title,
            ':msg' => $message,
            ':url' => $actionUrl,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function unreadCount(string $recipientType, int $recipientId): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) FROM notifications WHERE recipient_type = :rtype AND recipient_id = :rid AND is_read = 0'
        );
        $stmt->execute([':rtype' => $recipientType, ':rid' => $recipientId]);
        return (int) $stmt->fetchColumn();
    }

    public static function listForRecipient(string $recipientType, int $recipientId, int $limit = 50): array
    {
        $pdo = Database::connection();
        $limit = max(1, min(200, $limit));
        $stmt = $pdo->prepare(
            "SELECT * FROM notifications WHERE recipient_type = :rtype AND recipient_id = :rid ORDER BY created_at DESC, notification_id DESC LIMIT {$limit}"
        );
        $stmt->execute([':rtype' => $recipientType, ':rid' => $recipientId]);
        return $stmt->fetchAll();
    }

    public static function markRead(int $notificationId, string $recipientType, int $recipientId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE notifications SET is_read = 1, read_at = NOW()
             WHERE notification_id = :nid AND recipient_type = :rtype AND recipient_id = :rid'
        );
        $stmt->execute([
            ':nid' => $notificationId,
            ':rtype' => $recipientType,
            ':rid' => $recipientId,
        ]);
    }

    public static function markAllRead(string $recipientType, int $recipientId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE notifications SET is_read = 1, read_at = NOW()
             WHERE recipient_type = :rtype AND recipient_id = :rid AND is_read = 0'
        );
        $stmt->execute([':rtype' => $recipientType, ':rid' => $recipientId]);
    }
}
