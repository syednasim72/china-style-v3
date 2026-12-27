<?php
/**
 * Sessions, CSRF protection, rate limiting and admin authentication.
 */
declare(strict_types=1);

function send_security_headers(): void
{
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
    if (is_https()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
}

function start_secure_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    session_name('CSSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => base_path() === '' ? '/' : base_path() . '/',
        'secure' => is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

/* ---------------- CSRF ---------------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_valid(): bool
{
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    return is_string($sent) && !empty($_SESSION['_csrf']) && hash_equals($_SESSION['_csrf'], $sent);
}

/** Abort the request if the CSRF token is missing or wrong. */
function csrf_require(bool $json = false): void
{
    if (!csrf_valid()) {
        if ($json) {
            json_out(['ok' => false, 'error' => 'Your session expired. Please refresh the page and try again.'], 403);
        }
        http_response_code(403);
        echo 'Your session expired. Please go back, refresh the page and try again.';
        exit;
    }
}

/* ---------------- Rate limiting ---------------- */

/**
 * Count one hit against $key. Returns false when more than $max hits happened in $windowSeconds.
 */
function rate_limit(string $key, int $max, int $windowSeconds): bool
{
    $key = substr($key, 0, 190);
    $now = time();
    $row = db_one('SELECT hits, window_start FROM rate_limits WHERE rkey = ?', [$key]);
    if (!$row || ($now - (int)$row['window_start']) >= $windowSeconds) {
        db_exec('REPLACE INTO rate_limits (rkey, hits, window_start) VALUES (?, 1, ?)', [$key, $now]);
        return true;
    }
    if ((int)$row['hits'] >= $max) {
        return false;
    }
    db_exec('UPDATE rate_limits SET hits = hits + 1 WHERE rkey = ?', [$key]);
    return true;
}

function rate_limit_is_blocked(string $key, int $max, int $windowSeconds): bool
{
    $row = db_one('SELECT hits, window_start FROM rate_limits WHERE rkey = ?', [substr($key, 0, 190)]);
    return $row && (time() - (int)$row['window_start']) < $windowSeconds && (int)$row['hits'] >= $max;
}

function rate_limit_clear(string $key): void
{
    db_exec('DELETE FROM rate_limits WHERE rkey = ?', [substr($key, 0, 190)]);
}

/* ---------------- Admin authentication ---------------- */

const ADMIN_IDLE_TIMEOUT = 7200; // 2 hours of inactivity

function current_admin(): ?array
{
    static $admin = false;
    if ($admin !== false) {
        return $admin;
    }
    $admin = null;
    $id = (int)($_SESSION['admin_id'] ?? 0);
    if ($id <= 0) {
        return null;
    }
    if (time() - (int)($_SESSION['admin_last_seen'] ?? 0) > ADMIN_IDLE_TIMEOUT) {
        admin_logout();
        return null;
    }
    $_SESSION['admin_last_seen'] = time();
    $row = db_one('SELECT id, username, name, email FROM admins WHERE id = ?', [$id]);
    $admin = $row ?: null;
    return $admin;
}

function admin_login(string $username, string $password): array
{
    $ipKey = 'login:ip:' . client_ip();
    $userKey = 'login:user:' . strtolower($username);
    if (rate_limit_is_blocked($ipKey, 10, 900) || rate_limit_is_blocked($userKey, 5, 900)) {
        return ['ok' => false, 'error' => 'Too many failed attempts. Please wait 15 minutes and try again.'];
    }
    $row = db_one('SELECT * FROM admins WHERE username = ?', [$username]);
    // Always run password_verify to keep timing similar for unknown users.
    $hash = $row['password_hash'] ?? '$2y$10$oNRrZuJuGFxL6hKtAaJlc.v5Rf/8lg1P4NqIGSm9xzfyIphcrWOQK';
    if (!password_verify($password, $hash) || !$row) {
        rate_limit($ipKey, 10, 900);
        rate_limit($userKey, 5, 900);
        return ['ok' => false, 'error' => 'Incorrect username or password.'];
    }
    if (password_needs_rehash($row['password_hash'], PASSWORD_DEFAULT)) {
        db_exec('UPDATE admins SET password_hash = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), $row['id']]);
    }
    rate_limit_clear($userKey);
    session_regenerate_id(true);
    $_SESSION['admin_id'] = (int)$row['id'];
    $_SESSION['admin_last_seen'] = time();
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    db_exec('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [$row['id']]);
    return ['ok' => true];
}

function admin_logout(): void
{
    unset($_SESSION['admin_id'], $_SESSION['admin_last_seen']);
    session_regenerate_id(true);
    $_SESSION['_csrf'] = bin2hex(random_bytes(32));
}

/** Guard for admin pages. Redirects (HTML) or returns 401 (JSON) when not signed in. */
function require_admin(bool $json = false): array
{
    $admin = current_admin();
    if (!$admin) {
        if ($json) {
            json_out(['ok' => false, 'error' => 'Not signed in.'], 401);
        }
        $_SESSION['admin_return_to'] = $_SERVER['REQUEST_URI'] ?? '';
        redirect('admin/login.php');
    }
    return $admin;
}

/** Password rules for admin accounts. Returns an error message or ''. */
function password_problem(string $pw, string $username = ''): string
{
    if (strlen($pw) < 10) {
        return 'Password must be at least 10 characters.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/[0-9]/', $pw)) {
        return 'Password must contain letters and numbers.';
    }
    if ($username !== '' && stripos($pw, $username) !== false) {
        return 'Password must not contain the username.';
    }
    $weak = ['password1234', 'admin@chinastyle2026', 'chinastyle123', '1234567890a'];
    if (in_array(strtolower($pw), $weak, true)) {
        return 'This password is too common. Please choose another.';
    }
    return '';
}
