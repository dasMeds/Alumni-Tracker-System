<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use App\Helpers\Security;

final class AuditService
{
    public static function log(
        string $actionType,
        string $module,
        ?string $affectedRecord = null,
        ?string $details = null,
        ?string $actorType = null,
        ?int $actorId = null,
        ?string $actorName = null
    ): void {
        try {
            $auth = current_auth();
            $actorType ??= $auth['type'] ?? 'system';
            $actorId ??= isset($auth['id']) ? (int) $auth['id'] : null;
            $actorName ??= $auth['name'] ?? 'System';

            $pdo = Database::connection();
            $stmt = $pdo->prepare(
                'INSERT INTO audit_logs (actor_type, actor_id, actor_name, action_type, module, affected_record, ip_address, details)
                 VALUES (:actor_type, :actor_id, :actor_name, :action_type, :module, :affected_record, :ip_address, :details)'
            );
            $stmt->execute([
                ':actor_type' => $actorType,
                ':actor_id' => $actorId,
                ':actor_name' => $actorName,
                ':action_type' => $actionType,
                ':module' => $module,
                ':affected_record' => $affectedRecord,
                ':ip_address' => Security::clientIp(),
                ':details' => $details,
            ]);
        } catch (\Throwable $e) {
            app_log('warning', 'Audit log insert failed: ' . $e->getMessage());
        }
    }

    public static function paginate(array $filters = [], int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::connection();
        $where = [];
        $params = [];

        if (!empty($filters['module'])) {
            $where[] = 'module = :module';
            $params[':module'] = $filters['module'];
        }
        if (!empty($filters['actor_type'])) {
            $where[] = 'actor_type = :actor_type';
            $params[':actor_type'] = $filters['actor_type'];
        }
        if (!empty($filters['q'])) {
            $where[] = '(actor_name LIKE :q1 OR action_type LIKE :q2 OR details LIKE :q3 OR affected_record LIKE :q4)';
            $term = '%' . trim((string) $filters['q']) . '%';
            $params[':q1'] = $term;
            $params[':q2'] = $term;
            $params[':q3'] = $term;
            $params[':q4'] = $term;
        }

        $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_logs {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare("SELECT * FROM audit_logs {$whereSql} ORDER BY created_at DESC, audit_id DESC LIMIT {$perPage} OFFSET {$offset}");
        $stmt->execute($params);

        return [
            'items' => $stmt->fetchAll(),
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
            'pages' => max(1, (int) ceil($total / $perPage)),
        ];
    }
}
