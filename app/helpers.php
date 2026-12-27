<?php
/**
 * CHINA STYLE — general helper functions.
 */
declare(strict_types=1);

function config(string $key, $default = null)
{
    $cfg = $GLOBALS['CONFIG'] ?? [];
    foreach (explode('.', $key) as $part) {
        if (!is_array($cfg) || !array_key_exists($part, $cfg)) {
            return $default;
        }
        $cfg = $cfg[$part];
    }
    return $cfg;
}

/** HTML-escape output. Use for every value printed into HTML. */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Escape for use inside a JSON <script> block. */
function js_json($value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE);
}

function detect_base_path(): string
{
    $docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
    $app = realpath(APP_ROOT) ?: APP_ROOT;
    $docRoot = str_replace('\\', '/', $docRoot);
    $app = str_replace('\\', '/', $app);
    if ($docRoot !== '' && strpos($app, $docRoot) === 0) {
        return rtrim(substr($app, strlen($docRoot)), '/');
    }
    return '';
}

function base_path(): string
{
    return rtrim((string)config('base_path', ''), '/');
}

/** Site-relative URL, e.g. url('product/x') => /product/x */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    return base_path() . '/' . $path;
}

/** Absolute URL using the configured site URL. */
function abs_url(string $path = ''): string
{
    $site = rtrim((string)config('site_url', ''), '/');
    return $site . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file = APP_ROOT . '/' . ltrim($path, '/');
    $v = is_file($file) ? (string)filemtime($file) : APP_VERSION;
    return url($path) . '?v=' . $v;
}

/** Image URL: accepts an uploaded relative path or an absolute http(s) URL (sample data). */
function img_url(?string $path, string $size = ''): string
{
    if (!$path) {
        return url('assets/img/placeholder.svg');
    }
    if (preg_match('#^https?://#i', $path)) {
        return $path;
    }
    if ($size === 'sm') {
        $sm = preg_replace('/(\.[a-z0-9]+)$/i', '-sm$1', $path);
        if ($sm && is_file(APP_ROOT . '/' . $sm)) {
            $path = $sm;
        }
    }
    return url($path);
}

/** srcset attribute for uploaded images that have a small version. */
function img_srcset(?string $path): string
{
    if (!$path || preg_match('#^https?://#i', $path)) {
        return '';
    }
    $sm = preg_replace('/(\.[a-z0-9]+)$/i', '-sm$1', $path);
    if ($sm && is_file(APP_ROOT . '/' . $sm)) {
        return url($sm) . ' 480w, ' . url($path) . ' 1600w';
    }
    return '';
}

function money($amount): string
{
    return '৳' . number_format((int)round((float)$amount));
}

function redirect(string $to, int $code = 302): void
{
    if (!preg_match('#^https?://#i', $to) && strpos($to, '/') !== 0) {
        $to = url($to);
    }
    header('Location: ' . $to, true, $code);
    exit;
}

function json_out($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function input(string $key, $default = '')
{
    $v = $_POST[$key] ?? $_GET[$key] ?? $default;
    return is_string($v) ? trim($v) : $v;
}

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
}

function flashes(): array
{
    $f = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $f;
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? substr($text, 0, 160) : 'item-' . bin2hex(random_bytes(3));
}

function str_limit(string $s, int $len): string
{
    return mb_strlen($s) > $len ? rtrim(mb_substr($s, 0, $len - 1)) . '…' : $s;
}

function client_ip(): string
{
    return substr((string)($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0'), 0, 45);
}

function is_https(): bool
{
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || (($_SERVER['SERVER_PORT'] ?? '') === '443');
}

/** Normalise Bangladesh phone numbers to 01XXXXXXXXX. Returns '' if invalid. */
function normalize_bd_phone(string $phone): string
{
    $p = preg_replace('/[^0-9]/', '', $phone) ?? '';
    if (strpos($p, '880') === 0) {
        $p = substr($p, 2);
    }
    return preg_match('/^01[3-9][0-9]{8}$/', $p) ? $p : '';
}

function fmt_date(?string $dt, string $format = 'd M Y, g:i A'): string
{
    if (!$dt) {
        return '';
    }
    $ts = strtotime($dt);
    return $ts ? date($format, $ts) : '';
}

function view(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require APP_ROOT . '/app/views/' . $name . '.php';
}

function nl2br_e(?string $s): string
{
    return nl2br(e($s));
}
