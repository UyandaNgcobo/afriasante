<?php
/**
 * AfriAsante: shared security layer.
 *
 * EVERY feature must use these helpers:
 *   - Every POST form:            echo csrf_field();  and call csrf_guard() before handling input
 *   - Every AJAX POST:            send the token in the X-CSRF-Token header (see csrf_token())
 *   - Every state change:         POST only, never a GET link (use actionForm())
 *   - Every public form:          honeypot_field() + rateLimit() + csrf
 *   - Every output of user data:  e()
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

// ── Request helpers ───────────────────────────

function isHttps(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (TRUST_PROXY && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
}

/** Client IP. Only honours X-Forwarded-For when TRUST_PROXY is enabled in config. */
function clientIp(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    if (TRUST_PROXY && !empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
        $first = trim(explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0]);
        if (filter_var($first, FILTER_VALIDATE_IP)) $ip = $first;
    }
    return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
}

/** HTML-escape for output. Use on every piece of user-controlled data. */
function e($v): string {
    if (is_array($v) || is_object($v)) return '';
    return htmlspecialchars((string)($v ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Reads a query-string value as a string (ignores ?q[]=array tricks). */
function qs(string $key, string $default = ''): string {
    $v = $_GET[$key] ?? $default;
    return is_string($v) ? $v : $default;
}

// ── Security headers + Content-Security-Policy ─

function cspNonce(): string {
    static $nonce = null;
    if ($nonce === null) $nonce = base64_encode(random_bytes(16));
    return $nonce;
}

function sendSecurityHeaders(bool $noCache = false): void {
    if (headers_sent()) return;
    $nonce = cspNonce();
    // Everything is self-hosted, so no third-party origins are allowed.
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'nonce-{$nonce}'; "
         . "style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; font-src 'self'; "
         . "connect-src 'self'; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'");
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header('Cross-Origin-Opener-Policy: same-origin');
    header_remove('X-Powered-By');
    if (isHttps()) header('Strict-Transport-Security: max-age=15552000');
    if ($noCache) {
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        header('Pragma: no-cache');
    }
}

// ── CSRF ──────────────────────────────────────

function csrf_token(): string {
    if (empty($_SESSION['_csrf'])) $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['_csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

/** <meta> tag so JavaScript can read the token for AJAX requests. */
function csrf_meta(): string {
    return '<meta name="csrf-token" content="' . e(csrf_token()) . '">';
}

/** Checks the token (form field or X-CSRF-Token header) and the request origin. */
function csrf_verify(): bool {
    $sent = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($sent) || $sent === '' || empty($_SESSION['_csrf'])) return false;
    if (!hash_equals($_SESSION['_csrf'], $sent)) return false;
    // Defence in depth: if the browser sent an Origin, it must be this site.
    $origin = $_SERVER['HTTP_ORIGIN'] ?? '';
    if ($origin !== '' && $origin !== 'null') {
        $oh = parse_url($origin, PHP_URL_HOST);
        $hh = preg_replace('/:\d+$/', '', $_SERVER['HTTP_HOST'] ?? '');
        if (!$oh || strcasecmp($oh, $hh) !== 0) return false;
    }
    return true;
}

/** Call at the top of any script that handles a POST. Stops the request on a bad token. */
function csrf_guard(bool $json = false): void {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') return;
    if (csrf_verify()) return;
    http_response_code(419);
    if ($json) {
        header('Content-Type: application/json');
        echo json_encode(['ok' => false, 'error' => 'Your session expired. Please refresh the page and try again.']);
    } else {
        echo '<!DOCTYPE html><meta charset="utf-8"><title>Session expired</title>'
           . '<div style="font-family:sans-serif;max-width:520px;margin:4rem auto;padding:1rem;">'
           . '<h2 style="color:#8B0A3C;">Your session expired</h2>'
           . '<p>For your security this request was not processed. Go back, refresh the page and try again.</p>'
           . '<p><a href="javascript:history.back()">Go back</a></p></div>';
    }
    exit;
}

/**
 * A single-button POST form for state-changing actions (delete, approve, toggle...).
 * Replaces GET links such as "?delete=5", which are vulnerable to CSRF.
 */
function actionForm(string $action, array $fields, string $btnHtml, string $btnClass = 'btn btn-sm btn-outline-secondary',
                    string $confirm = '', string $title = '', string $btnStyle = ''): string {
    $h  = '<form method="POST" action="' . e($action) . '" class="d-inline m-0">' . csrf_field();
    foreach ($fields as $k => $v) $h .= '<input type="hidden" name="' . e($k) . '" value="' . e($v) . '">';
    $h .= '<button type="submit" class="' . e($btnClass) . '"'
        . ($confirm ? ' data-confirm="' . e($confirm) . '"' : '')
        . ($title ? ' title="' . e($title) . '" aria-label="' . e($title) . '"' : '')
        . ($btnStyle ? ' style="' . e($btnStyle) . '"' : '') . '>' . $btnHtml . '</button></form>';
    return $h;
}

// ── Honeypot (cheap spam trap for public forms) ─

function honeypot_field(): string {
    return '<div style="position:absolute;left:-9999px;top:-9999px;height:0;overflow:hidden;" aria-hidden="true">'
         . '<label>Leave this empty<input type="text" name="website_url" tabindex="-1" autocomplete="off"></label></div>';
}

function honeypot_triggered(): bool {
    return !empty($_POST['website_url']);
}

// ── Rate limiting (works for any feature) ─────
// Usage:  if (!rateLimit('contact', 5, 3600)) { ...too many requests... }

function rateLimitPrune(): void {
    if (random_int(1, 100) === 1) {
        dbExecute('DELETE FROM rate_limits WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 172800)]);
        dbExecute('DELETE FROM login_attempts WHERE created_at < ?', [date('Y-m-d H:i:s', time() - 172800)]);
    }
}

function rateLimitCount(string $bucket, string $subject, int $windowSec): int {
    return (int) dbValue('SELECT COUNT(*) FROM rate_limits WHERE bucket = ? AND subject = ? AND created_at >= ?',
        [$bucket, $subject, date('Y-m-d H:i:s', time() - $windowSec)], 0);
}

/**
 * Records a hit and returns true if the caller is still within the limit.
 * $subject defaults to the client IP.
 */
function rateLimit(string $bucket, int $max, int $windowSec, ?string $subject = null): bool {
    $subject = $subject ?? hash('sha256', clientIp());
    try {
        rateLimitPrune();
        if (rateLimitCount($bucket, $subject, $windowSec) >= $max) return false;
        dbExecute('INSERT INTO rate_limits (bucket, subject, created_at) VALUES (?,?,?)', [$bucket, $subject, date('Y-m-d H:i:s')]);
    } catch (Throwable $e) {
        error_log('rateLimit failed: ' . $e->getMessage());
        return true; // fail open so a DB hiccup never blocks real visitors
    }
    return true;
}

// ── Login throttling ──────────────────────────
// Locks: 5 failures per email+IP, or 15 per IP, or 30 per email, inside 15 minutes.

const LOGIN_WINDOW = 900;

function loginThrottleSeconds(string $email): int {
    $ipHash    = hash('sha256', clientIp());
    $emailHash = hash('sha256', strtolower(trim($email)));
    $since     = date('Y-m-d H:i:s', time() - LOGIN_WINDOW);
    $checks = [
        ['SELECT COUNT(*) c, MIN(created_at) o FROM login_attempts WHERE success=0 AND created_at >= ? AND ip_hash=? AND email_hash=?', [$since, $ipHash, $emailHash], 5],
        ['SELECT COUNT(*) c, MIN(created_at) o FROM login_attempts WHERE success=0 AND created_at >= ? AND ip_hash=?',                   [$since, $ipHash],             15],
        ['SELECT COUNT(*) c, MIN(created_at) o FROM login_attempts WHERE success=0 AND created_at >= ? AND email_hash=?',                [$since, $emailHash],          30],
    ];
    $wait = 0;
    foreach ($checks as [$sql, $p, $max]) {
        $r = dbFetchOne($sql, $p);
        if ($r && (int)$r['c'] >= $max) {
            $wait = max($wait, strtotime($r['o']) + LOGIN_WINDOW - time());
        }
    }
    return max(0, $wait);
}

function recordLoginAttempt(string $email, bool $success): void {
    dbExecute('INSERT INTO login_attempts (ip_hash, email_hash, success, created_at) VALUES (?,?,?,?)',
        [hash('sha256', clientIp()), hash('sha256', strtolower(trim($email))), $success ? 1 : 0, date('Y-m-d H:i:s')]);
    if ($success) {
        dbExecute('DELETE FROM login_attempts WHERE success=0 AND ip_hash=? AND email_hash=?',
            [hash('sha256', clientIp()), hash('sha256', strtolower(trim($email)))]);
    }
}

// ── Password policy ───────────────────────────

function passwordProblems(string $pw): array {
    $p = [];
    if (strlen($pw) < 10)                 $p[] = 'Use at least 10 characters.';
    if (!preg_match('/[a-z]/', $pw))      $p[] = 'Include a lowercase letter.';
    if (!preg_match('/[A-Z]/', $pw))      $p[] = 'Include an uppercase letter.';
    if (!preg_match('/\d/', $pw))         $p[] = 'Include a number.';
    if (preg_match('/afriasante|password|12345678|qwerty/i', $pw)) $p[] = 'Avoid common words such as "password" or the agency name.';
    return $p;
}
