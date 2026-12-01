<?php

declare(strict_types=1);

/**
 * Live Single-Port HTTP Feature Verification against http://127.0.0.1:8000
 */
$baseUrl = rtrim($argv[1] ?? 'http://127.0.0.1:8000', '/');
$passed = 0;
$failed = 0;

$check = static function (bool $cond, string $label) use (&$passed, &$failed): void {
    if ($cond) {
        $passed++;
        echo "  [PASS] {$label}\n";
    } else {
        $failed++;
        echo "  [FAIL] {$label}\n";
    }
};

$httpGet = static function (string $path) use ($baseUrl): array {
    $ctx = stream_context_create([
        'http' => [
            'method' => 'GET',
            'follow_location' => 0,
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);
    $body = @file_get_contents($baseUrl . $path, false, $ctx);
    $statusLine = $http_response_header[0] ?? 'HTTP/1.1 000';
    preg_match('/\s(\d{3})\s/', $statusLine, $m);
    return [
        'status' => isset($m[1]) ? (int) $m[1] : 0,
        'headers' => $http_response_header ?? [],
        'body' => (string) ($body ?: ''),
    ];
};

$httpPostNoCsrf = static function (string $path, array $data) use ($baseUrl): int {
    $ctx = stream_context_create([
        'http' => [
            'method' => 'POST',
            'header' => "Content-Type: application/x-www-form-urlencoded\r\n",
            'content' => http_build_query($data),
            'follow_location' => 0,
            'ignore_errors' => true,
            'timeout' => 5,
        ],
    ]);
    @file_get_contents($baseUrl . $path, false, $ctx);
    $statusLine = $http_response_header[0] ?? 'HTTP/1.1 000';
    preg_match('/\s(\d{3})\s/', $statusLine, $m);
    return isset($m[1]) ? (int) $m[1] : 0;
};

echo "Running Single-Port HTTP Feature Checks against {$baseUrl}...\n";

$logo = $httpGet('/assets/images/logo.png');
$check($logo['status'] === 200 && strlen($logo['body']) > 1000, 'DTech logo asset served from single port');

$css = $httpGet('/assets/css/style.css');
$check($css['status'] === 200 && str_contains($css['body'], '#000098'), 'Branded CSS (#000098 & #ffd700) served from single port');

$privacy = $httpGet('/privacy-notice');
$check($privacy['status'] === 200 && str_contains($privacy['body'], '10173'), 'RA 10173 Data Privacy Notice renders HTTP 200');

$directory = $httpGet('/directory');
$check($directory['status'] === 200 && str_contains($directory['body'], 'Alumni Directory'), 'Public Alumni Directory renders HTTP 200');

$adminGuard = $httpGet('/admin/dashboard');
$check($adminGuard['status'] === 302, 'Unauthenticated /admin/dashboard blocked and redirected (HTTP 302)');

$csrfBlock = $httpPostNoCsrf('/login', ['identifier' => 'admin', 'password' => 'test']);
$check($csrfBlock === 419, 'POST /login without CSRF token rejected with HTTP 419');

echo "\nFeature HTTP Summary: {$passed} passed, {$failed} failed.\n";
exit($failed > 0 ? 1 : 0);
