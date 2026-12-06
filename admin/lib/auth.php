<?php
declare(strict_types=1);

// ---------- Web admin (session) ----------
function admin_session_start(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_name('ieadmin');
        session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') || !empty($_SERVER['HTTPS'])]);
        session_start();
    }
}
function admin_user(): ?array {
    admin_session_start();
    if (empty($_SESSION['uid'])) return null;
    static $u = null;
    if ($u === null) $u = one('SELECT * FROM users WHERE id=? AND active=1', [$_SESSION['uid']]);
    return $u ?: null;
}
function require_admin(): array {
    $u = admin_user();
    if (!$u || !in_array($u['role'], ['owner', 'admin', 'designer', 'supervisor'], true)) {
        header('Location: login.php');
        exit;
    }
    return $u;
}
function is_owner(array $u): bool { return in_array($u['role'], ['owner', 'admin'], true); }
function csrf_token(): string {
    admin_session_start();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . csrf_token() . '">'; }
function check_csrf(): void {
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && !hash_equals(csrf_token(), (string)($_POST['_csrf'] ?? ''))) {
        http_response_code(400);
        exit('Session expired. Go back and refresh the page.');
    }
}
function flash(?string $msg = null, string $type = 'ok') {
    admin_session_start();
    if ($msg !== null) { $_SESSION['flash'] = [$msg, $type]; return null; }
    $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f;
}
function redirect(string $to): void { header('Location: ' . $to); exit; }

// ---------- App API (bearer token) ----------
function api_user(): ?array {
    $hdr = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (!$hdr && function_exists('apache_request_headers')) {
        foreach (apache_request_headers() as $k => $v) if (strcasecmp($k, 'Authorization') === 0) $hdr = $v;
    }
    if (!preg_match('/Bearer\s+([a-f0-9]{64})/i', $hdr, $m)) return null;
    return one('SELECT u.* FROM api_tokens t JOIN users u ON u.id=t.user_id WHERE t.token=? AND u.active=1', [strtolower($m[1])]);
}
function issue_token(int $uid): string {
    $t = bin2hex(random_bytes(32));
    insert('api_tokens', ['token' => $t, 'user_id' => $uid]);
    return $t;
}
