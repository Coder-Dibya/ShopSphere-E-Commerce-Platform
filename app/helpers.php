<?php
declare(strict_types=1);

function db(): PDO { return Database::connection(); }
function e(?string $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
function money(float|string $amount): string { return '₹' . number_format((float)$amount, 2); }
function url(string $path = ''): string { return rtrim(envv('APP_URL', 'http://localhost/ShopSphere/public'), '/') . ($path ? '/' . ltrim($path, '/') : ''); }
function redirect(string $path): never { header('Location: ' . url($path)); exit; }
function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">'; }
function verify_csrf(): void {
    $sent = $_POST['_csrf'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!is_string($sent) || !hash_equals(csrf_token(), $sent)) {
        http_response_code(419); exit('Invalid or expired form token. Go back and retry.');
    }
}
function current_user(): ?array { return $_SESSION['user'] ?? null; }
function require_login(): void { if (!current_user()) redirect('login.php'); }
function require_admin(): void {
    require_login();
    if ((current_user()['role'] ?? '') !== 'admin') { http_response_code(403); exit('Admin access required.'); }
}
function flash(string $message, string $type = 'success'): void { $_SESSION['_flash'] = [$message, $type]; }
function take_flash(): ?array { $f = $_SESSION['_flash'] ?? null; unset($_SESSION['_flash']); return $f; }
function cart_count(): int { return array_sum($_SESSION['cart'] ?? []); }
function json_response(array $data, int $status = 200): never {
    http_response_code($status); header('Content-Type: application/json'); echo json_encode($data); exit;
}
