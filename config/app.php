<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'JHS Completer & SHS Graduate Alumni Tracking System'),
    'short_name' => env('APP_SHORT_NAME', 'DTech Alumni Tracker'),
    'env' => env('APP_ENV', 'local'),
    'debug' => filter_var(env('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
    'url' => rtrim((string) env('APP_URL', 'http://localhost:8000'), '/'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Manila'),
    'max_login_attempts' => max(3, (int) env('MAX_LOGIN_ATTEMPTS', '5')),
    'lockout_minutes' => max(1, (int) env('LOCKOUT_MINUTES', '15')),
    'max_upload_bytes' => max(1048576, (int) env('MAX_UPLOAD_BYTES', '5242880')),
    'paths' => [
        'root' => BASE_PATH,
        'public' => BASE_PATH . '/public',
        'views' => BASE_PATH . '/resources/views',
        'templates' => BASE_PATH . '/resources/templates',
        'storage' => BASE_PATH . '/storage',
        'uploads' => BASE_PATH . '/storage/app/uploads',
        'imports' => BASE_PATH . '/storage/app/imports',
        'exports' => BASE_PATH . '/storage/exports',
        'backups' => BASE_PATH . '/storage/backups',
        'logs' => BASE_PATH . '/storage/logs',
        'cache' => BASE_PATH . '/storage/cache',
    ],
];
