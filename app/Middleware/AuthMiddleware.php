<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Helpers\Response;

final class AuthMiddleware
{
    public static function handle(): void
    {
        $auth = current_auth();
        if ($auth === null || empty($auth['id']) || empty($auth['role'])) {
            Response::redirect('/login', null, 'Please sign in to access this page.');
        }
    }
}
