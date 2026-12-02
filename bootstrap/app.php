<?php

declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

// 1. Load .env variables into process runtime without overwriting real OS env vars
$envFile = BASE_PATH . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $line) {
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) ||
            (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '' && !array_key_exists($key, $_ENV)) {
            $_ENV[$key] = $val;
        }
    }
}

function env(string $key, mixed $default = null): mixed
{
    if (array_key_exists($key, $_ENV)) {
        return $_ENV[$key];
    }
    $val = getenv($key);
    return $val !== false ? $val : $default;
}

// 2. Register Composer autoloader if present, plus built-in PSR-4 autoloader
$composerAutoload = BASE_PATH . '/vendor/autoload.php';
if (is_file($composerAutoload)) {
    require_once $composerAutoload;
}

require_once BASE_PATH . '/config/database.php';

spl_autoload_register(static function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relativeClass = substr($class, strlen($prefix));
    $file = BASE_PATH . '/app/' . str_replace('\\', '/', $relativeClass) . '.php';
    if (is_file($file)) {
        require_once $file;
    }
});

// 3. Load configuration and timezone
$GLOBALS['__app_config'] = require BASE_PATH . '/config/app.php';
date_default_timezone_set((string) ($GLOBALS['__app_config']['timezone'] ?? 'Asia/Manila'));

function app_config(?string $key = null, mixed $default = null): mixed
{
    $cfg = $GLOBALS['__app_config'] ?? [];
    if ($key === null) {
        return $cfg;
    }
    $segments = explode('.', $key);
    $cur = $cfg;
    foreach ($segments as $segment) {
        if (!is_array($cur) || !array_key_exists($segment, $cur)) {
            return $default;
        }
        $cur = $cur[$segment];
    }
    return $cur;
}

function app_log(string $level, string $message): void
{
    $logDir = (string) app_config('paths.logs', BASE_PATH . '/storage/logs');
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0775, true);
    }
    $logFile = $logDir . '/app-' . date('Y-m-d') . '.log';
    $entry = sprintf("[%s] [%s] %s%s", date('Y-m-d H:i:s'), strtoupper($level), $message, PHP_EOL);
    @file_put_contents($logFile, $entry, FILE_APPEND | LOCK_EX);
}

// 4. Multibyte-safe string utilities (graceful fallback when ext-mbstring is absent)
function str_len(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function str_sub(string $value, int $start, ?int $length = null): string
{
    if (function_exists('mb_substr')) {
        return $length === null ? mb_substr($value, $start, null, 'UTF-8') : mb_substr($value, $start, $length, 'UTF-8');
    }
    return $length === null ? substr($value, $start) : substr($value, $start, $length);
}

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function base_url_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    return ($dir === '' || $dir === '.') ? '' : $dir;
}

function url(string $path = '/'): string
{
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
        return $path;
    }
    $normalized = '/' . ltrim($path, '/');
    $base = base_url_path();
    return $normalized === '/' ? ($base === '' ? '/' : $base . '/') : $base . $normalized;
}

function asset(string $path): string
{
    return url('/assets/' . ltrim($path, '/'));
}

// 5. Session initialization (skipped in CLI unless explicitly started)
if (PHP_SAPI !== 'cli' && session_status() === PHP_SESSION_NONE) {
    $sessionCfg = require BASE_PATH . '/config/session.php';
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    session_name((string) $sessionCfg['name']);
    session_set_cookie_params([
        'lifetime' => (int) $sessionCfg['lifetime'],
        'path' => (string) $sessionCfg['path'],
        'secure' => (bool) $sessionCfg['secure'],
        'httponly' => (bool) $sessionCfg['httponly'],
        'samesite' => (string) $sessionCfg['samesite'],
    ]);
    session_start();
}

function csrf_token(): string
{
    return \App\Helpers\Security::csrfToken();
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf_token" value="' . e(csrf_token()) . '">';
}

function flash(string $key, ?string $message = null): ?string
{
    if ($message !== null) {
        $_SESSION['_flash'][$key] = $message;
        return null;
    }
    $val = $_SESSION['_flash'][$key] ?? null;
    unset($_SESSION['_flash'][$key]);
    return is_string($val) ? $val : null;
}

function set_old_input(array $input): void
{
    unset($input['password'], $input['password_confirmation'], $input['current_password'], $input['_csrf_token']);
    $_SESSION['_old_input'] = $input;
}

function old(string $key, mixed $default = ''): mixed
{
    return $_SESSION['_old_input'][$key] ?? $default;
}

function clear_old_input(): void
{
    unset($_SESSION['_old_input']);
}

function current_auth(): ?array
{
    return isset($_SESSION['auth']) && is_array($_SESSION['auth']) ? $_SESSION['auth'] : null;
}

function k12_exit_label(?string $code): string
{
    return match ($code) {
        'Higher_Education' => 'Higher Education',
        'Employment' => 'Employment',
        'Entrepreneurship' => 'Entrepreneurship',
        'Middle_Level_Skills' => 'Middle-Level Skills / TESDA',
        'Unemployed' => 'Unemployed',
        default => $code ? str_replace('_', ' ', $code) : 'Not Submitted',
    };
}

function exit_level_label(?string $code): string
{
    return match ($code) {
        'JHS_Completer' => 'JHS Completer (Grade 10)',
        'SHS_Graduate' => 'SHS Graduate (Grade 12)',
        default => $code ? str_replace('_', ' ', $code) : 'N/A',
    };
}
