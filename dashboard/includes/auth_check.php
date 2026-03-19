<?php
/**
 * Salt & Fuessel Dashboard — Auth & Session Helper
 */

require_once __DIR__ . '/../config/config.php';

function start_session(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name(SESSION_NAME);
        session_set_cookie_params([
            'lifetime' => SESSION_LIFETIME,
            'path'     => '/',
            'secure'   => isset($_SERVER['HTTPS']),
            'httponly' => true,
            'samesite' => 'Strict',
        ]);
        session_start();
    }
}

function is_logged_in(): bool {
    start_session();
    return isset($_SESSION['user_id'], $_SESSION['role_id']);
}

function require_login(): void {
    if (!is_logged_in()) {
        $redirect = urlencode($_SERVER['REQUEST_URI'] ?? '');
        header("Location: /dashboard/index.php?redirect={$redirect}");
        exit;
    }
    // Refresh session expiry on activity
    $_SESSION['last_activity'] = time();
}

function require_role(int ...$allowed_roles): void {
    require_login();
    if (!in_array((int)$_SESSION['role_id'], $allowed_roles, true)) {
        http_response_code(403);
        include __DIR__ . '/../pages/403.php';
        exit;
    }
}

function current_user(): array {
    return [
        'id'         => $_SESSION['user_id']   ?? null,
        'name'       => $_SESSION['user_name'] ?? '',
        'email'      => $_SESSION['user_email'] ?? '',
        'role_id'    => (int)($_SESSION['role_id'] ?? 0),
        'role_name'  => $_SESSION['role_name'] ?? '',
        'department' => $_SESSION['department'] ?? '',
    ];
}

function is_admin(): bool {
    return (int)($_SESSION['role_id'] ?? 0) === ROLE_ADMIN;
}

function is_manager(): bool {
    return (int)($_SESSION['role_id'] ?? 0) <= ROLE_MANAGER;
}

function csrf_token(): string {
    start_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf(): void {
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }
}

function log_audit(PDO $db, string $action, string $entity_type = '', int $entity_id = 0, string $detail = ''): void {
    $user = current_user();
    $stmt = $db->prepare("
        INSERT INTO audit_log (user_id, action, entity_type, entity_id, detail, ip_address)
        VALUES (?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $user['id'],
        $action,
        $entity_type,
        $entity_id ?: null,
        $detail,
        $_SERVER['REMOTE_ADDR'] ?? '',
    ]);
}
