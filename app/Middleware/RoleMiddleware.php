<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Response;

final class RoleMiddleware
{
    /**
     * @param array<int, string> $allowedRoles
     */
    public static function handle(array $allowedRoles): void
    {
        AuthMiddleware::handle();
        $auth = current_auth();
        $role = (string) ($auth['role'] ?? '');

        if (!in_array($role, $allowedRoles, true)) {
            http_response_code(403);
            Response::view('components/error', [
                'pageTitle' => 'Access Denied',
                'statusCode' => 403,
                'heading' => '403 — Unauthorized Access',
                'message' => 'Your account role does not have permission to perform this action.',
            ], 'layouts/app');
            exit;
        }
    }
}
