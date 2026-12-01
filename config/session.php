<?php

declare(strict_types=1);

return [
    'name' => env('SESSION_NAME', 'dtech_alumni_session'),
    'lifetime' => max(900, (int) env('SESSION_LIFETIME', '7200')),
    'path' => '/',
    'secure' => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    'httponly' => true,
    'samesite' => 'Lax',
];
