<?php
declare(strict_types=1);

define('BASE_PATH', dirname(__DIR__));

function load_env(string $path): void {
    if (!is_file($path)) return;
    foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || !str_contains($line, '=')) continue;
        [$key, $value] = explode('=', $line, 2);
        $key = trim($key);
        $value = trim(trim($value), "\"'");
        $_ENV[$key] = $value;
    }
}
load_env(BASE_PATH . '/.env');

function envv(string $key, string $default = ''): string {
    return (string)($_ENV[$key] ?? $default);
}

date_default_timezone_set('Asia/Kolkata');
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    ]);
    session_start();
}

require_once BASE_PATH . '/app/Database.php';
require_once BASE_PATH . '/app/helpers.php';
