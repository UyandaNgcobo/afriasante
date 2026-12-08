<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/security.php';
require_once __DIR__ . '/migrations.php';

const ADMIN_IDLE_SECONDS     = 1800;   // sign out after 30 min of inactivity
const ADMIN_ABSOLUTE_SECONDS = 28800;  // and after 8 hours regardless
const AF_DUMMY_HASH          = '$2y$10$XPOOxMI4BLK6iGJQ68BS7OUeVjNG.Z1BOcf/FOE83BfDePsrpSSWK'; // equalises timing for unknown emails

ensureSchema();
sendSecurityHeaders(str_contains($_SERVER['SCRIPT_NAME'] ?? '', '/admin/'));

// ── Auth ──────────────────────────────────────

function isLoggedIn(): bool {
    if (empty($_SESSION['admin_id'])) return false;
    $ua  = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $now = time();
    if (($_SESSION['admin_ua'] ?? '') !== $ua
        || $now - ($_SESSION['admin_last'] ?? 0) > ADMIN_IDLE_SECONDS
        || $now - ($_SESSION['admin_started'] ?? 0) > ADMIN_ABSOLUTE_SECONDS) {
        clearAdminSession();
        return false;
    }
    $_SESSION['admin_last'] = $now;
    return true;
}

function clearAdminSession(): void {
    foreach (['admin_id','admin_name','admin_role','admin_ua','admin_last','admin_started','must_change_pw'] as $k) unset($_SESSION[$k]);
}

/**
 * Guards every admin page. Also verifies the CSRF token on every POST automatically,
 * so an admin form cannot be forgotten. Forms still need csrf_field().
 */
function requireLogin(): void {
    if (!isLoggedIn()) {
        header('Location: ' . SITE_URL . '/admin/login.php');
        exit;
    }
    csrf_guard();
    $script = basename($_SERVER['SCRIPT_NAME'] ?? '');
    if (!empty($_SESSION['must_change_pw']) && !in_array($script, ['account.php', 'logout.php'], true)) {
        setFlash('warning', 'Please choose a new password before continuing.');
        header('Location: ' . SITE_URL . '/admin/account.php');
        exit;
    }
}

function requireRole(string ...$roles): void {
    requireLogin();
    if (!in_array($_SESSION['admin_role'] ?? '', $roles, true)) {
        http_response_code(403);
        exit('<div style="font-family:sans-serif;padding:2rem;">You do not have permission to view this page.</div>');
    }
}

function getCurrentAdmin(): array|null {
    static $admin = false;
    if (!isLoggedIn()) return null;
    if ($admin === false) $admin = dbFetchOne('SELECT id, name, email, role FROM admins WHERE id = ?', [$_SESSION['admin_id']]);
    return $admin;
}

/** Throttled, timing-safe admin login. Returns ['ok' => bool, 'error' => string]. */
function attemptAdminLogin(string $email, string $password): array {
    $email = strtolower(trim($email));
    $wait  = loginThrottleSeconds($email);
    if ($wait > 0) {
        return ['ok' => false, 'error' => 'Too many failed attempts. Try again in ' . max(1, (int)ceil($wait / 60)) . ' minute(s).'];
    }
    $admin = dbFetchOne('SELECT * FROM admins WHERE email = ?', [$email]);
    $valid = password_verify($password, $admin['password'] ?? AF_DUMMY_HASH) && $admin;
    recordLoginAttempt($email, (bool)$valid);
    if (!$valid) return ['ok' => false, 'error' => 'Invalid email or password. Please try again.'];

    session_regenerate_id(true);               // prevents session fixation
    unset($_SESSION['_csrf']);                 // fresh CSRF token for the new session
    $_SESSION['admin_id']      = (int)$admin['id'];
    $_SESSION['admin_name']    = $admin['name'];
    $_SESSION['admin_role']    = $admin['role'];
    $_SESSION['admin_ua']      = hash('sha256', $_SERVER['HTTP_USER_AGENT'] ?? '');
    $_SESSION['admin_started'] = $_SESSION['admin_last'] = time();
    if (password_needs_rehash($admin['password'], PASSWORD_DEFAULT)) {
        dbExecute('UPDATE admins SET password = ? WHERE id = ?', [password_hash($password, PASSWORD_DEFAULT), (int)$admin['id']]);
    }
    // Known default password from the original installer must be changed.
    if (in_array($password, ['afriasante2024', 'admin', 'password'], true)) {
        $_SESSION['must_change_pw'] = true;
    }
    return ['ok' => true, 'error' => ''];
}

function loginAdmin(string $email, string $password): bool {   // kept for backward compatibility
    return attemptAdminLogin($email, $password)['ok'];
}

function logoutAdmin(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', ['expires' => time() - 42000, 'path' => $p['path'], 'domain' => $p['domain'], 'secure' => $p['secure'], 'httponly' => true, 'samesite' => 'Lax']);
    }
    session_destroy();
    header('Location: ' . SITE_URL . '/admin/login.php');
    exit;
}

// ── Flash messages ────────────────────────────

function setFlash(string $type, string $msg): void {
    $_SESSION['flash'] = ['type' => $type, 'msg' => $msg];
}

function getFlash(): array|null {
    if (isset($_SESSION['flash'])) {
        $f = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $f;
    }
    return null;
}

function renderFlash(): void {
    $f = getFlash();
    if (!$f) return;
    $map = ['success' => 'success', 'error' => 'danger', 'info' => 'info', 'warning' => 'warning'];
    $cls = $map[$f['type']] ?? 'info';
    echo "<div class='alert alert-{$cls} alert-dismissible fade show' role='alert'>"
       . e($f['msg'])
       . "<button type='button' class='btn-close' data-bs-dismiss='alert' aria-label='Close'></button></div>";
}

// ── Input cleaning (store raw text; escape on OUTPUT with e()) ──

function clean($val): string {
    $val = is_string($val) ? $val : '';
    $val = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/', '', $val);   // control characters
    return trim(strip_tags($val));
}

/** Only http/https URLs are accepted; anything else (javascript:, data:) becomes ''. */
function cleanUrl($val): string {
    $val = clean($val);
    if ($val === '') return '';
    if (!preg_match('~^https?://~i', $val)) $val = 'https://' . ltrim($val, '/');
    return (filter_var($val, FILTER_VALIDATE_URL) && preg_match('~^https?://~i', $val)) ? $val : '';
}

/** Use when OUTPUTTING a stored URL into an href. */
function safeUrl($val): string {
    $val = trim((string)$val);
    return preg_match('~^https?://~i', $val) ? $val : '';
}

function sanitiseEmail(string $email): string|false {
    return filter_var(trim($email), FILTER_VALIDATE_EMAIL);
}

function oneOf($val, array $allowed, $default) {
    return in_array($val, $allowed, true) ? $val : $default;
}

// ── File upload (validated by content, never by the client-supplied type or name) ──

const AF_MIME_EXT = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'application/pdf' => 'pdf'];

function uploadFile(array $file, string $subdir, array $allowedTypes = ['image/jpeg','image/png','image/webp']): string|false {
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) return false;
    if ($file['size'] > MAX_FILE_SIZE || $file['size'] <= 0)      return false;
    if (!is_uploaded_file($file['tmp_name']))                      return false;

    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!isset(AF_MIME_EXT[$mime]) || !in_array($mime, $allowedTypes, true)) return false;

    $subdir = preg_replace('/[^a-z0-9_-]/i', '', $subdir);
    $dir    = UPLOAD_DIR . $subdir . '/';
    if (!is_dir($dir) && !mkdir($dir, 0755, true)) return false;
    $name = bin2hex(random_bytes(12)) . '.' . AF_MIME_EXT[$mime];
    $dest = $dir . $name;

    if ($mime === 'application/pdf') {
        if (!move_uploaded_file($file['tmp_name'], $dest)) return false;
    } else {
        $info = @getimagesize($file['tmp_name']);
        if (!$info || $info[0] < 1 || $info[1] < 1 || $info[0] * $info[1] > 40000000) return false;
        if (!afProcessImage($file['tmp_name'], $dest, $mime)) {
            if (!move_uploaded_file($file['tmp_name'], $dest)) return false;   // GD unavailable: verified image, stored as-is
        }
    }
    @chmod($dest, 0644);
    return 'uploads/' . $subdir . '/' . $name;
}

/** Re-encodes an image with GD: strips metadata and any hidden payload, fixes phone rotation, caps size. */
function afProcessImage(string $src, string $dest, string $mime): bool {
    if (!function_exists('imagecreatefromstring')) return false;
    $img = @imagecreatefromstring((string)file_get_contents($src));
    if (!$img) return false;
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($src);
        $rot  = [3 => 180, 6 => -90, 8 => 90][$exif['Orientation'] ?? 0] ?? 0;
        if ($rot) { $r = imagerotate($img, $rot, 0); if ($r) $img = $r; }
    }
    $w = imagesx($img); $h = imagesy($img); $max = MAX_IMAGE_DIM;
    if (max($w, $h) > $max) {
        $s = $max / max($w, $h);
        $n = imagecreatetruecolor((int)round($w * $s), (int)round($h * $s));
        if ($mime !== 'image/jpeg') { imagealphablending($n, false); imagesavealpha($n, true); }
        imagecopyresampled($n, $img, 0, 0, 0, 0, imagesx($n), imagesy($n), $w, $h);
        $img = $n;
    }
    $ok = match ($mime) {
        'image/jpeg' => imagejpeg($img, $dest, 85),
        'image/png'  => (imagesavealpha($img, true) && imagepng($img, $dest, 6)),
        'image/webp' => function_exists('imagewebp') ? imagewebp($img, $dest, 85) : false,
        default      => false,
    };
    return (bool)$ok;
}

/** Normalises a multi-file <input name="x[]"> into a list of single-file arrays. */
function normaliseFiles(array $f): array {
    $out = [];
    if (!isset($f['name']) || !is_array($f['name'])) return $out;
    foreach ($f['name'] as $i => $n) {
        if ($n === '' || ($f['error'][$i] ?? 4) === UPLOAD_ERR_NO_FILE) continue;
        $out[] = ['name' => $n, 'type' => $f['type'][$i], 'tmp_name' => $f['tmp_name'][$i], 'error' => $f['error'][$i], 'size' => $f['size'][$i]];
    }
    return $out;
}

/** Deletes a file that lives inside /uploads. Anything else is ignored. */
function deleteUploadedFile(?string $rel): void {
    if (!$rel || !str_starts_with($rel, 'uploads/') || str_contains($rel, '..')) return;
    $full = AF_ROOT . '/' . $rel;
    if (is_file($full)) @unlink($full);
}

// ── Media / asset URLs ────────────────────────

function assetUrl(string $path): string {
    $full = AF_ROOT . '/' . ltrim($path, '/');
    return SITE_URL . '/' . ltrim($path, '/') . (is_file($full) ? '?v=' . filemtime($full) : '');
}

/** Public URL for an uploaded image; falls back to a local placeholder when missing. */
function mediaUrl(?string $path, string $fallback = 'assets/img/placeholder.svg'): string {
    $path = ltrim((string)$path, '/');
    if ($path !== '' && !str_contains($path, '..') && preg_match('~^(uploads|assets)/~', $path) && is_file(AF_ROOT . '/' . $path)) {
        return SITE_URL . '/' . $path;
    }
    return SITE_URL . '/' . $fallback;
}

function initials(string $name): string {
    $p = preg_split('/\s+/', trim($name));
    return strtoupper(mb_substr($p[0] ?? '', 0, 1) . (count($p) > 1 ? mb_substr(end($p), 0, 1) : ''));
}

// ── Site settings (editable in Admin → Site Settings) ──

function settings(): array {
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try { foreach (dbFetchAll('SELECT setting_key, setting_value FROM site_settings') as $r) $cache[$r['setting_key']] = (string)$r['setting_value']; }
        catch (Throwable $e) { error_log('settings load failed: ' . $e->getMessage()); }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string {
    $s = settings();
    return (isset($s[$key]) && $s[$key] !== '') ? $s[$key] : $default;
}

function saveSetting(string $key, string $value): void {
    dbExecute('INSERT INTO site_settings (setting_key, setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)', [$key, $value]);
}

function settingLines(string $key): array {
    return array_values(array_filter(array_map('trim', preg_split('/\R/', setting($key)))));
}

/** tel: link from a local South African number such as 071 980 3684. */
function telUrl(string $phone): string {
    $d = preg_replace('/\D+/', '', $phone);
    if (str_starts_with($d, '0')) $d = '27' . substr($d, 1);
    return 'tel:+' . $d;
}

// ── WhatsApp redirect URL ─────────────────────

function whatsappUrl(string $message = ''): string {
    $msg = $message ?: 'Hello AfriAsante! I would like to make a booking enquiry.';
    return 'https://wa.me/' . WHATSAPP_NUMBER . '?text=' . urlencode($msg);
}

// ── Talent tiers ──────────────────────────────

function getTiers(): array {
    return [
        'nano'     => ['label' => 'Nano',     'range' => '1K – 10K followers'],
        'micro'    => ['label' => 'Micro',    'range' => '10K – 50K followers'],
        'mid_tier' => ['label' => 'Mid-Tier', 'range' => '50K – 500K followers'],
        'macro'    => ['label' => 'Macro',    'range' => '500K – 1M followers'],
        'mega'     => ['label' => 'Mega',     'range' => '1M – 5M followers'],
        'elite'    => ['label' => 'Elite',    'range' => '5M+ followers'],
    ];
}

function getTierLabel(string $tier): string {
    return getTiers()[$tier]['label'] ?? ucfirst($tier);
}

// ── Categories ────────────────────────────────

function getCategories(): array {
    return ['Actor','Model','Social Media Influencer','Voice-Over Artist','MC / Host','Musician','Comedian','Presenter','Brand Ambassador','Motivational Speaker','YouTuber','Other'];
}

// ── Pagination ────────────────────────────────

function paginate(int $total, int $perPage, int $current): array {
    $pages = max(1, (int) ceil($total / $perPage));
    $current = min(max(1, $current), $pages);
    return ['total' => $total, 'per_page' => $perPage, 'current' => $current, 'pages' => $pages,
            'offset' => ($current - 1) * $perPage];
}

// ── Time helper ───────────────────────────────

function timeAgo(string $datetime): string {
    $diff = time() - strtotime($datetime);
    if ($diff < 60)     return 'just now';
    if ($diff < 3600)   return floor($diff/60) . ' min ago';
    if ($diff < 86400)  return floor($diff/3600) . ' hr ago';
    if ($diff < 604800) return floor($diff/86400) . ' days ago';
    return date('d M Y', strtotime($datetime));
}

// ── Status badge ──────────────────────────────

function statusBadge(string $status): string {
    $map = [
        'pending'  => 'warning', 'approved' => 'success', 'rejected'  => 'danger',
        'active'   => 'success', 'inactive' => 'secondary', 'new'     => 'primary',
        'viewed'   => 'info',    'quoted'   => 'info',      'closed'  => 'secondary',
        'published'=> 'success', 'draft'    => 'secondary',
        'paid'     => 'success', 'cancelled'=> 'danger',
    ];
    $cls = $map[strtolower($status)] ?? 'secondary';
    return "<span class='badge bg-{$cls}'>" . e(ucfirst($status)) . '</span>';
}

// Shared UI components (campaign/testimonial/talent cards) are available on every page.
require_once __DIR__ . '/partials.php';
