<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/bootstrap/app.php';

use App\Helpers\Response;
use App\Helpers\Router;

// Security response headers
header('X-Frame-Options: SAMEORIGIN');
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');

try {
    $router = new Router();
    require BASE_PATH . '/routes/web.php';
    $router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');
} catch (\Throwable $e) {
    app_log('error', $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());

    if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
        Response::json([
            'ok' => false,
            'error' => app_config('debug', false) ? $e->getMessage() : 'An unexpected application error occurred.',
        ], 500);
    }

    http_response_code(500);
    $debugDetails = app_config('debug', false) ? ($e->getMessage() . "\n" . $e->getTraceAsString()) : null;
    $safeMessage = str_contains($e->getMessage(), 'pdo_mysql') || str_contains($e->getMessage(), 'centralized MySQL database')
        ? $e->getMessage()
        : 'An unexpected system error occurred while processing your request. Details have been recorded in the system log.';

    try {
        Response::view('components/error', [
            'pageTitle' => 'System Error',
            'statusCode' => 500,
            'heading' => 'System Configuration or Runtime Error',
            'message' => $safeMessage,
            'debugDetails' => $debugDetails,
        ], 'layouts/guest');
    } catch (\Throwable) {
        echo '<!doctype html><html><head><meta charset="utf-8"><title>System Error</title></head><body style="font-family:sans-serif;padding:2rem;">';
        echo '<h1>System Error</h1><p>' . e($safeMessage) . '</p></body></html>';
    }
}
