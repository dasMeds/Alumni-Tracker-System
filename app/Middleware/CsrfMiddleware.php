<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Response;
use App\Helpers\Security;

final class CsrfMiddleware
{
    public static function handle(): void
    {
        $token = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!Security::verifyCsrf(is_string($token) ? $token : null)) {
            http_response_code(419);
            if (str_contains((string) ($_SERVER['HTTP_ACCEPT'] ?? ''), 'application/json')) {
                Response::json(['ok' => false, 'error' => 'Invalid or expired security token (CSRF). Please refresh the page.'], 419);
            }
            Response::view('components/error', [
                'pageTitle' => 'Security Token Expired',
                'statusCode' => 419,
                'heading' => '419 — Session Security Token Expired',
                'message' => 'Your form security token has expired or is invalid. Please go back, refresh the page, and submit again.',
            ], current_auth() ? 'layouts/app' : 'layouts/guest');
            exit;
        }
    }
}
