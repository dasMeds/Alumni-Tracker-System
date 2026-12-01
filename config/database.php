<?php

declare(strict_types=1);

namespace App\Config;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $instance = null;

    public static function connection(): PDO
    {
        if (self::$instance instanceof PDO) {
            return self::$instance;
        }

        if (!extension_loaded('pdo_mysql')) {
            throw new RuntimeException(
                'The PHP pdo_mysql extension is not loaded. Enable extension=pdo_mysql in php.ini or launch PHP with -d extension_dir=ext -d extension=pdo_mysql.'
            );
        }

        $host = (string) env('DB_HOST', '127.0.0.1');
        $port = (int) env('DB_PORT', '3306');
        $database = (string) env('DB_DATABASE', 'jhs_shs_alumni_tracking');
        $username = (string) env('DB_USERNAME', 'root');
        $password = (string) env('DB_PASSWORD', '');
        $charset = (string) env('DB_CHARSET', 'utf8mb4');

        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $database, $charset);

        try {
            self::$instance = new PDO($dsn, $username, $password, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            app_log('error', 'Database connection failure: ' . $e->getMessage());
            throw new RuntimeException(
                'Unable to connect to the centralized MySQL database (' . $database . '). Verify MySQL is running, database/alumni_tracking.sql has been imported, and .env credentials are accurate.'
            );
        }

        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }
}
