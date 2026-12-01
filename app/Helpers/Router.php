<?php

declare(strict_types=1);

namespace App\Helpers;

final class Router
{
    /** @var array<int, array{method:string, pattern:string, regex:string, handler:array{0:class-string,1:string}, middlewares:array<int, string>}> */
    private array $routes = [];

    public function get(string $pattern, array $handler, array $middlewares = []): void
    {
        $this->add('GET', $pattern, $handler, $middlewares);
    }

    public function post(string $pattern, array $handler, array $middlewares = []): void
    {
        $this->add('POST', $pattern, $handler, $middlewares);
    }

    private function add(string $method, string $pattern, array $handler, array $middlewares): void
    {
        $normalized = '/' . trim($pattern, '/');
        if ($normalized !== '/') {
            $normalized = rtrim($normalized, '/');
        }
        $regex = preg_replace_callback('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', static function (array $m): string {
            return '(?P<' . $m[1] . '>[^/]+)';
        }, $normalized);

        $this->routes[] = [
            'method' => strtoupper($method),
            'pattern' => $normalized,
            'regex' => '#^' . $regex . '$#',
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(string $method, string $requestUri): void
    {
        $path = parse_url($requestUri, PHP_URL_PATH) ?: '/';
        $base = base_url_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base)) ?: '/';
        }
        $path = '/' . trim($path, '/');
        if ($path !== '/') {
            $path = rtrim($path, '/');
        }

        $method = strtoupper($method);
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        // Enforce CSRF middleware automatically on all POST requests
        if ($method === 'POST') {
            \App\Middleware\CsrfMiddleware::handle();
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches)) {
                foreach ($route['middlewares'] as $mw) {
                    if ($mw === 'auth') {
                        \App\Middleware\AuthMiddleware::handle();
                    } elseif (str_starts_with($mw, 'role:')) {
                        $roles = explode(',', substr($mw, 5));
                        \App\Middleware\RoleMiddleware::handle($roles);
                    }
                }

                $params = [];
                foreach ($matches as $key => $val) {
                    if (is_string($key)) {
                        $params[$key] = $val;
                    }
                }

                [$controllerClass, $action] = $route['handler'];
                $controller = new $controllerClass();
                $controller->{$action}($params);
                return;
            }
        }

        http_response_code(404);
        Response::view('components/error', [
            'pageTitle' => 'Page Not Found',
            'statusCode' => 404,
            'heading' => '404 — Page Not Found',
            'message' => 'The requested page does not exist or may have been moved.',
        ], current_auth() ? 'layouts/app' : 'layouts/guest');
    }
}
