<?php

declare(strict_types=1);

namespace App\Models;

use App\Config\Database;

final class User
{
    public static function findById(int $userId): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT u.*, r.role_slug, r.role_name, r.deped_equivalent
             FROM users u
             INNER JOIN roles r ON r.role_id = u.role_id
             WHERE u.user_id = :id LIMIT 1'
        );
        $stmt->execute([':id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findByIdentifier(string $identifier): ?array
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT u.*, r.role_slug, r.role_name, r.deped_equivalent
             FROM users u
             INNER JOIN roles r ON r.role_id = u.role_id
             WHERE u.username = :id1 OR u.email = :id2 LIMIT 1'
        );
        $clean = trim($identifier);
        $stmt->execute([':id1' => $clean, ':id2' => $clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function allStaff(): array
    {
        $pdo = Database::connection();
        return $pdo->query(
            'SELECT u.*, r.role_slug, r.role_name, r.deped_equivalent
             FROM users u
             INNER JOIN roles r ON r.role_id = u.role_id
             ORDER BY r.role_id ASC, u.full_name ASC'
        )->fetchAll();
    }

    public static function countAdmins(): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->query(
            "SELECT COUNT(*) FROM users u INNER JOIN roles r ON r.role_id = u.role_id WHERE r.role_slug = 'admin'"
        );
        return (int) $stmt->fetchColumn();
    }

    public static function create(array $data): int
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (role_id, username, email, full_name, designation, contact_no, password_hash, account_status)
             VALUES (:role_id, :username, :email, :full_name, :designation, :contact_no, :password_hash, :account_status)'
        );
        $stmt->execute([
            ':role_id' => (int) $data['role_id'],
            ':username' => trim((string) $data['username']),
            ':email' => strtolower(trim((string) $data['email'])),
            ':full_name' => trim((string) $data['full_name']),
            ':designation' => $data['designation'] ?? null,
            ':contact_no' => $data['contact_no'] ?? null,
            ':password_hash' => (string) $data['password_hash'],
            ':account_status' => $data['account_status'] ?? 'Active',
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $userId, array $data): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE users
             SET role_id = :role_id,
                 username = :username,
                 email = :email,
                 full_name = :full_name,
                 designation = :designation,
                 contact_no = :contact_no,
                 account_status = :account_status
             WHERE user_id = :id'
        );
        $stmt->execute([
            ':role_id' => (int) $data['role_id'],
            ':username' => trim((string) $data['username']),
            ':email' => strtolower(trim((string) $data['email'])),
            ':full_name' => trim((string) $data['full_name']),
            ':designation' => $data['designation'] ?? null,
            ':contact_no' => $data['contact_no'] ?? null,
            ':account_status' => $data['account_status'] ?? 'Active',
            ':id' => $userId,
        ]);
    }

    public static function updatePassword(int $userId, string $passwordHash): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "UPDATE users SET password_hash = :hash, failed_login_attempts = 0, locked_until = NULL,
             account_status = IF(account_status = 'Locked', 'Active', account_status)
             WHERE user_id = :id"
        );
        $stmt->execute([':hash' => $passwordHash, ':id' => $userId]);
    }

    public static function recordLoginSuccess(int $userId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE users SET failed_login_attempts = 0, locked_until = NULL, last_login = NOW() WHERE user_id = :id'
        );
        $stmt->execute([':id' => $userId]);
    }

    public static function recordLoginFailure(int $userId, int $maxAttempts, int $lockMinutes): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'UPDATE users
             SET failed_login_attempts = failed_login_attempts + 1,
                 locked_until = IF(failed_login_attempts + 1 >= :max_att, DATE_ADD(NOW(), INTERVAL :lock_min MINUTE), locked_until)
             WHERE user_id = :id'
        );
        $stmt->execute([
            ':max_att' => $maxAttempts,
            ':lock_min' => $lockMinutes,
            ':id' => $userId,
        ]);
    }
}
