<?php
function e(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function base_url(string $path = ''): string {
    $path = ltrim($path, '/');
    return BASE_URL . ($path ? '/' . $path : '');
}

function redirect_to(string $path): void {
    header('Location: ' . base_url($path));
    exit;
}

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): bool {
    $token = $_POST['csrf_token'] ?? '';
    $sessionToken = $_SESSION['csrf_token'] ?? '';
    return is_string($token) && is_string($sessionToken) && $token !== '' && hash_equals($sessionToken, $token);
}

function ensure_csrf_or_redirect(string $redirectPath, string $message = 'Security check failed. Please try again.'): void {
    if (!verify_csrf()) {
        set_flash('error', $message);
        redirect_to($redirectPath);
    }
}

function uuid_v4(): string {
    $data = random_bytes(16);
    $data[6] = chr((ord($data[6]) & 0x0f) | 0x40);
    $data[8] = chr((ord($data[8]) & 0x3f) | 0x80);
    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($data), 4));
}

function set_flash(string $key, string $message): void {
    $_SESSION['flash'][$key] = $message;
}

function get_flash(string $key): ?string {
    if (!isset($_SESSION['flash'][$key])) {
        return null;
    }
    $msg = $_SESSION['flash'][$key];
    unset($_SESSION['flash'][$key]);
    return $msg;
}

function current_user(PDO $db): ?array {
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $cached = null;
    if ($cached && $cached['id'] === $_SESSION['user_id']) {
        return $cached;
    }
    $stmt = $db->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $cached = $stmt->fetch() ?: null;
    return $cached;
}

function require_login(PDO $db): void {
    if (!current_user($db)) {
        set_flash('error', 'Please login first.');
        redirect_to('login.php');
    }
}

function is_admin(PDO $db): bool {
    if (!empty($_SESSION['is_admin_logged_in'])) {
        return true;
    }
    $user = current_user($db);
    return $user && $user['role'] === 'admin';
}

function get_cart(): array {
    return $_SESSION['cart'] ?? [];
}

function cart_count(): int {
    return array_sum(get_cart());
}

function get_categories(PDO $db): array {
    return $db->query('SELECT * FROM categories ORDER BY name ASC')->fetchAll();
}

function order_number(): string {
    return 'BID-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
}
