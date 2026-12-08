<?php
/**
 * AfriAsante: core configuration.
 *
 * Deployment-specific values (database, URL, environment) live in
 * includes/config.local.php, which returns an array. That file is blocked by
 * .htaccess and must never be committed or shared. See config.local.php.example.
 */
if (defined('AF_CONFIG_LOADED')) return;
define('AF_CONFIG_LOADED', true);
define('AF_ROOT', dirname(__DIR__));

$__local = [];
$__file  = __DIR__ . '/config.local.php';
if (is_file($__file)) {
    $r = require $__file;
    if (is_array($r)) $__local = $r;
}
$__cfg = fn(string $k, $d = null) => $__local[$k] ?? $d;

// ── Environment: 'production' (default) hides errors, 'development' shows them ──
define('APP_ENV', $__cfg('env', 'production'));

// ── Database ──────────────────────────────────
define('DB_HOST', $__cfg('db_host', 'localhost'));
define('DB_USER', $__cfg('db_user', ''));
define('DB_PASS', $__cfg('db_pass', ''));
define('DB_NAME', $__cfg('db_name', ''));

// ── Site (SITE_URL never has a trailing slash) ─
define('SITE_URL',  rtrim($__cfg('site_url', ''), '/'));
define('SITE_NAME', 'AfriAsante Agency');

// ── WhatsApp (27 = ZA country code, no +) ─────
define('WHATSAPP_NUMBER', $__cfg('whatsapp_number', '27000000000'));

// ── Proxy trust: set to true ONLY if behind a proxy that sets X-Forwarded-For ──
define('TRUST_PROXY', (bool) $__cfg('trust_proxy', false));

// ── Uploads ───────────────────────────────────
define('MAX_FILE_SIZE', 5 * 1024 * 1024);           // 5 MB
define('UPLOAD_DIR', AF_ROOT . '/uploads/');
define('MAX_IMAGE_DIM', 2000);                      // longest side after processing

// ── Timezone (South Africa) ───────────────────
date_default_timezone_set('Africa/Johannesburg');

// ── Error handling ────────────────────────────
error_reporting(E_ALL);
if (APP_ENV === 'development') {
    ini_set('display_errors', '1');
} else {
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
    $__logdir = AF_ROOT . '/logs';
    if (is_dir($__logdir) && is_writable($__logdir)) ini_set('error_log', $__logdir . '/php-error.log');
}

// ── Hardened session ──────────────────────────
if (session_status() === PHP_SESSION_NONE) {
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (TRUST_PROXY && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');
    ini_set('session.gc_maxlifetime', '7200');
    session_name('afsid');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
unset($__local, $__file, $__cfg, $r);
