<?php

declare(strict_types=1);

namespace App\Services;

use App\Config\Database;
use PDO;

final class SettingsService
{
    private static ?array $cache = null;

    public static function all(bool $refresh = false): array
    {
        if (self::$cache !== null && !$refresh) {
            return self::$cache;
        }

        $pdo = Database::connection();
        $stmt = $pdo->query('SELECT setting_key, setting_value FROM system_settings');
        $rows = $stmt->fetchAll(PDO::FETCH_KEY_PAIR) ?: [];
        self::$cache = $rows;
        return self::$cache;
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        $all = self::all();
        return array_key_exists($key, $all) ? (string) $all[$key] : $default;
    }

    public static function set(string $key, ?string $value, string $group = 'general', ?int $updatedBy = null): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            'INSERT INTO system_settings (setting_key, setting_value, setting_group, updated_by)
             VALUES (:key, :val, :grp, :uid)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value), setting_group = VALUES(setting_group), updated_by = VALUES(updated_by)'
        );
        $stmt->execute([
            ':key' => $key,
            ':val' => $value,
            ':grp' => $group,
            ':uid' => $updatedBy,
        ]);
        self::$cache = null;
    }

    public static function batches(bool $onlyActive = true): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT * FROM academic_batches' . ($onlyActive ? " WHERE status = 'Active'" : '') . ' ORDER BY batch_year DESC';
        return $pdo->query($sql)->fetchAll();
    }

    public static function strands(bool $onlyActive = true): array
    {
        $pdo = Database::connection();
        $sql = 'SELECT * FROM shs_strands' . ($onlyActive ? ' WHERE is_active = 1' : '') . ' ORDER BY track ASC, strand_code ASC';
        return $pdo->query($sql)->fetchAll();
    }
}
