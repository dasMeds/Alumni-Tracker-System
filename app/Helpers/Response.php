<?php

declare(strict_types=1);

namespace App\Helpers;

use RuntimeException;

final class Response
{
    public static function view(string $view, array $data = [], ?string $layout = 'layouts/app'): void
    {
        $viewsRoot = (string) app_config('paths.views');
        $viewFile = $viewsRoot . '/' . ltrim($view, '/') . '.php';

        if (!is_file($viewFile)) {
            throw new RuntimeException('View template not found: ' . $view);
        }

        // Load shared system settings & unread notification count automatically when DB is ready
        if (!isset($data['systemSettings'])) {
            try {
                $data['systemSettings'] = \App\Services\SettingsService::all();
            } catch (\Throwable) {
                $data['systemSettings'] = [];
            }
        }

        if (!isset($data['unreadNotifications']) && current_auth() !== null) {
            try {
                $auth = current_auth();
                $data['unreadNotifications'] = \App\Services\NotificationService::unreadCount(
                    (string) $auth['type'],
                    (int) $auth['id']
                );
                $data['recentNotifications'] = \App\Services\NotificationService::recent(
                    (string) $auth['type'],
                    (int) $auth['id'],
                    5
                );
            } catch (\Throwable) {
                $data['unreadNotifications'] = 0;
                $data['recentNotifications'] = [];
            }
        }

        extract($data, EXTR_SKIP);

        ob_start();
        require $viewFile;
        $content = (string) ob_get_clean();

        clear_old_input();

        if ($layout === null) {
            echo $content;
            return;
        }

        $layoutFile = $viewsRoot . '/' . ltrim($layout, '/') . '.php';
        if (!is_file($layoutFile)) {
            throw new RuntimeException('Layout template not found: ' . $layout);
        }

        require $layoutFile;
    }

    public static function json(array $payload, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=UTF-8');
        header('X-Content-Type-Options: nosniff');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function redirect(string $path, ?string $success = null, ?string $error = null): never
    {
        if ($success !== null) {
            flash('success', $success);
        }
        if ($error !== null) {
            flash('error', $error);
        }
        header('Location: ' . url($path));
        exit;
    }

    public static function downloadContent(string $filename, string $contentType, string $bytes): never
    {
        http_response_code(200);
        header('Content-Type: ' . $contentType);
        header('Content-Disposition: attachment; filename="' . Security::sanitizeFilename($filename) . '"');
        header('Content-Length: ' . strlen($bytes));
        header('Cache-Control: private, no-store, max-age=0');
        echo $bytes;
        exit;
    }
}
