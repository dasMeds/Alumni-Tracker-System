<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

final class Opportunity
{
    public static function syncExpiredStatuses(): void
    {
        $pdo = Database::connection();
        $pdo->exec(
            "UPDATE alumni_opportunities
             SET status = 'Expired'
             WHERE status = 'Published' AND expiration_date IS NOT NULL AND expiration_date < CURDATE()"
        );
    }

    public static function findById(int $oppId): ?array
    {
        self::syncExpiredStatuses();
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT o.*, u.full_name AS author_name
             FROM alumni_opportunities o
             LEFT JOIN users u ON u.user_id = o.posted_by
             WHERE o.opp_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $oppId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO alumni_opportunities (
                title, category, description, organization, location,
                application_link, contact_information, target_strand,
                publication_date, expiration_date, status, posted_by
            ) VALUES (
                :title, :category, :description, :organization, :location,
                :application_link, :contact_information, :target_strand,
                :publication_date, :expiration_date, :status, :posted_by
            )'
        );
        $stmt->execute([
            ':title' => trim((string) $data['title']),
            ':category' => $data['category'],
            ':description' => trim((string) $data['description']),
            ':organization' => trim((string) ($data['organization'] ?? '')) ?: null,
            ':location' => trim((string) ($data['location'] ?? '')) ?: null,
            ':application_link' => trim((string) ($data['application_link'] ?? '')) ?: null,
            ':contact_information' => trim((string) ($data['contact_information'] ?? '')) ?: null,
            ':target_strand' => trim((string) ($data['target_strand'] ?? '')) ?: null,
            ':publication_date' => $data['publication_date'] ?: date('Y-m-d'),
            ':expiration_date' => !empty($data['expiration_date']) ? $data['expiration_date'] : null,
            ':status' => $data['status'] ?? 'Published',
            ':posted_by' => $data['posted_by'] ?? null,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $oppId, array $data): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE alumni_opportunities SET
                title = :title,
                category = :category,
                description = :description,
                organization = :organization,
                location = :location,
                application_link = :application_link,
                contact_information = :contact_information,
                target_strand = :target_strand,
                publication_date = :publication_date,
                expiration_date = :expiration_date,
                status = :status
             WHERE opp_id = :id'
        );
        $stmt->execute([
            ':title' => trim((string) $data['title']),
            ':category' => $data['category'],
            ':description' => trim((string) $data['description']),
            ':organization' => trim((string) ($data['organization'] ?? '')) ?: null,
            ':location' => trim((string) ($data['location'] ?? '')) ?: null,
            ':application_link' => trim((string) ($data['application_link'] ?? '')) ?: null,
            ':contact_information' => trim((string) ($data['contact_information'] ?? '')) ?: null,
            ':target_strand' => trim((string) ($data['target_strand'] ?? '')) ?: null,
            ':publication_date' => $data['publication_date'] ?: date('Y-m-d'),
            ':expiration_date' => !empty($data['expiration_date']) ? $data['expiration_date'] : null,
            ':status' => $data['status'] ?? 'Published',
            ':id' => $oppId,
        ]);
    }

    public static function setStatus(int $oppId, string $status): void
    {
        if (!in_array($status, ['Published', 'Draft', 'Archived', 'Expired'], true)) {
            return;
        }
        $pdo = Database::connection();
        $stmt = $pdo->prepare('UPDATE alumni_opportunities SET status = :st WHERE opp_id = :id');
        $stmt->execute([':st' => $status, ':id' => $oppId]);
    }

    public static function listForPortal(array $filters = [], bool $staffView = false, int $limit = 100): array
    {
        self::syncExpiredStatuses();
        $pdo = Database::connection();
        $where = [];
        $params = [];

        if (!$staffView) {
            $where[] = "o.status IN ('Published', 'Expired')";
            $where[] = 'o.publication_date <= CURDATE()';
        } elseif (!empty($filters['status'])) {
            $where[] = 'o.status = :status';
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['category'])) {
            $where[] = 'o.category = :category';
            $params[':category'] = $filters['category'];
        }
        if (!empty($filters['q'])) {
            $term = '%' . trim((string) $filters['q']) . '%';
            $where[] = '(o.title LIKE :q1 OR o.organization LIKE :q2 OR o.description LIKE :q3)';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';
        $limit = max(1, min(300, $limit));

        $stmt = $pdo->prepare(
            "SELECT o.*, u.full_name AS author_name
             FROM alumni_opportunities o
             LEFT JOIN users u ON u.user_id = o.posted_by
             {$whereSql}
             ORDER BY FIELD(o.status, 'Published', 'Draft', 'Expired', 'Archived'), o.publication_date DESC, o.opp_id DESC
             LIMIT {$limit}"
        );
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
