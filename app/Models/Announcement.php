<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

final class Announcement
{
    public static function syncExpiredStatuses(): void
    {
        $pdo = Database::connection();
        $pdo->exec(
            "UPDATE announcements
             SET publication_status = 'Expired'
             WHERE publication_status = 'Published' AND expiration_date IS NOT NULL AND expiration_date < CURDATE()"
        );
    }

    public static function findById(int $id): ?array
    {
        self::syncExpiredStatuses();
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT a.*, u.full_name AS author_name
             FROM announcements a
             LEFT JOIN users u ON u.user_id = a.author_id
             WHERE a.announcement_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO announcements (
                title, category, content, organization, location, application_link, contact_information,
                audience, is_pinned, publication_status, publication_date, expiration_date, author_id
            ) VALUES (
                :title, :category, :content, :organization, :location, :application_link, :contact_information,
                :audience, :is_pinned, :status, :pub_date, :exp_date, :author_id
            )'
        );
        $stmt->execute([
            ':title' => trim((string) $data['title']),
            ':category' => $data['category'] ?? 'School_Announcement',
            ':content' => trim((string) $data['content']),
            ':organization' => trim((string) ($data['organization'] ?? '')) ?: null,
            ':location' => trim((string) ($data['location'] ?? '')) ?: null,
            ':application_link' => trim((string) ($data['application_link'] ?? '')) ?: null,
            ':contact_information' => trim((string) ($data['contact_information'] ?? '')) ?: null,
            ':audience' => $data['audience'] ?? 'All',
            ':is_pinned' => !empty($data['is_pinned']) ? 1 : 0,
            ':status' => $data['publication_status'] ?? 'Published',
            ':pub_date' => $data['publication_date'] ?: date('Y-m-d'),
            ':exp_date' => !empty($data['expiration_date']) ? $data['expiration_date'] : null,
            ':author_id' => $data['author_id'] ?? null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE announcements SET
                title = :title,
                category = :category,
                content = :content,
                organization = :organization,
                location = :location,
                application_link = :application_link,
                contact_information = :contact_information,
                audience = :audience,
                is_pinned = :is_pinned,
                publication_status = :status,
                publication_date = :pub_date,
                expiration_date = :exp_date
             WHERE announcement_id = :id'
        );
        $stmt->execute([
            ':title' => trim((string) $data['title']),
            ':category' => $data['category'] ?? 'School_Announcement',
            ':content' => trim((string) $data['content']),
            ':organization' => trim((string) ($data['organization'] ?? '')) ?: null,
            ':location' => trim((string) ($data['location'] ?? '')) ?: null,
            ':application_link' => trim((string) ($data['application_link'] ?? '')) ?: null,
            ':contact_information' => trim((string) ($data['contact_information'] ?? '')) ?: null,
            ':audience' => $data['audience'] ?? 'All',
            ':is_pinned' => !empty($data['is_pinned']) ? 1 : 0,
            ':status' => $data['publication_status'] ?? 'Published',
            ':pub_date' => $data['publication_date'] ?: date('Y-m-d'),
            ':exp_date' => !empty($data['expiration_date']) ? $data['expiration_date'] : null,
            ':id' => $id,
        ]);
    }

    public static function setStatus(int $id, string $status): void
    {
        if (!in_array($status, ['Published', 'Draft', 'Archived', 'Expired'], true)) {
            return;
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE announcements SET publication_status = :st WHERE announcement_id = :id');
        $stmt->execute([':st' => $status, ':id' => $id]);
    }

    public static function listForPortal(array $filters = [], bool $staffView = false, int $limit = 60): array
    {
        self::syncExpiredStatuses();
        $pdo = Database::connection();
        $where = [];
        $params = [];

        if (!$staffView) {
            $where[] = "a.publication_status IN ('Published', 'Expired')";
            $where[] = 'a.publication_date <= CURDATE()';
        } elseif (!empty($filters['status'])) {
            $where[] = 'a.publication_status = :status';
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['category'])) {
            $where[] = 'a.category = :category';
            $params[':category'] = $filters['category'];
        }
        if (!empty($filters['audience']) && $filters['audience'] !== 'All') {
            $where[] = "a.audience IN ('All', :audience)";
            $params[':audience'] = $filters['audience'];
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $limit = max(1, min(200, $limit));

        $stmt = $pdo->prepare(
            "SELECT a.*, u.full_name AS author_name
             FROM announcements a
             LEFT JOIN users u ON u.user_id = a.author_id
             {$whereSql}
             ORDER BY a.is_pinned DESC, FIELD(a.publication_status, 'Published', 'Draft', 'Expired', 'Archived'), a.publication_date DESC, a.announcement_id DESC
             LIMIT {$limit}"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
