<?php
/**
 * Estate Hub — shared helpers
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';

/* ---------------------------------------------------------------- db */
function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    try {
        $pdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        exit('<div style="font-family:Georgia,serif;padding:60px;color:#202020">'
            . '<h2 style="color:#12372A">Database unavailable</h2>'
            . '<p>Import <code>database/estate_hub.sql</code> into MySQL and check '
            . '<code>config/config.php</code>.</p></div>');
    }
    return $pdo;
}

/* ---------------------------------------------------------------- output */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, '#')) {
        return $path;
    }

    /* Keep query strings and fragments verbatim while encoding the path. */
    $suffix = '';
    $hashPos = strpos($path, '#');
    if ($hashPos !== false) {
        $suffix = substr($path, $hashPos);
        $path = substr($path, 0, $hashPos);
    }
    $queryPos = strpos($path, '?');
    if ($queryPos !== false) {
        $suffix = substr($path, $queryPos) . $suffix;
        $path = substr($path, 0, $queryPos);
    }

    $path = ltrim($path, '/');
    $segments = $path === '' ? [] : explode('/', $path);
    $encoded = implode('/', array_map('rawurlencode', $segments));
    return BASE_URL . ($encoded !== '' ? '/' . $encoded : '') . $suffix;
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

function img(?string $src, string $fallback = 'assets/img/placeholder.svg'): string
{
    $src = trim((string) $src);
    if ($src === '') {
        return url($fallback);
    }
    if (preg_match('#^(https?:)?//#i', $src) || str_starts_with($src, 'data:')) {
        return $src;
    }
    return url($src);
}

function redirect(string $path): never
{
    header('Location: ' . url($path));
    exit;
}

/**
 * Accept only internal, absolute-path redirect targets.
 */
function safe_path(?string $path, string $fallback = ''): string
{
    $path = (string) $path;
    if ($path === '' || !str_starts_with($path, '/') || str_starts_with($path, '//')
        || preg_match('#^[a-z][a-z0-9+.-]*:#i', $path)) {
        return $fallback;
    }
    return $path;
}

function money(int|float|string $amount): string
{
    $amount = (float) $amount;
    if ($amount >= 10000000) {
        return '₹' . rtrim(rtrim(number_format($amount / 10000000, 2, '.', ''), '0'), '.') . ' Cr';
    }
    if ($amount >= 100000) {
        return '₹' . rtrim(rtrim(number_format($amount / 100000, 2, '.', ''), '0'), '.') . ' L';
    }
    return '₹' . number_format($amount);
}

function excerpt(?string $text, int $limit = 130): string
{
    $text = trim(preg_replace('/\s+/', ' ', (string) $text));
    if (mb_strlen($text) <= $limit) {
        return $text;
    }
    return rtrim(mb_substr($text, 0, $limit)) . '…';
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'property-' . time();
}

/* ---------------------------------------------------------------- flash */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

function get_flashes(): array
{
    $items = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $items;
}

/* ---------------------------------------------------------------- csrf */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrf_token()) . '">';
}

function verify_csrf(): void
{
    $token = $_POST['csrf'] ?? '';
    if (!is_string($token) || !hash_equals($_SESSION['csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('Session expired. Please go back and try again.');
    }
}

/* ---------------------------------------------------------------- auth */
function current_user(): ?array
{
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    static $user = null;
    static $loaded = false;
    if ($loaded) {
        return $user;
    }
    $loaded = true;
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    if (!$user) {
        unset($_SESSION['user_id']);
    }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function is_admin(): bool
{
    $user = current_user();
    return $user !== null && ($user['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('error', 'Please sign in to continue.');
        redirect('login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'] ?? ''));
    }
}

function require_admin(): void
{
    if (!is_admin()) {
        if (is_logged_in()) {
            flash('error', 'Administrator access required.');
            redirect('dashboard.php');
        }
        flash('error', 'Please sign in with an administrator account.');
        redirect('login.php');
    }
}

/* ---------------------------------------------------------------- labels */
function categories(): array
{
    return [
        'villa'     => 'Villa',
        'apartment' => 'Apartment',
        'penthouse' => 'Penthouse',
        'townhouse' => 'Townhouse',
        'plot'      => 'Plot',
        'commercial' => 'Commercial',
    ];
}

function category_label(string $key): string
{
    return categories()[$key] ?? ucfirst($key);
}

function purpose_label(string $key): string
{
    return $key === 'rent' ? 'For Rent' : 'For Sale';
}

function status_label(string $key): string
{
    return match ($key) {
        'sold'   => 'Sold',
        'rented' => 'Rented',
        default  => 'Available',
    };
}

/* ---------------------------------------------------------------- properties */
function property_cover(int $propertyId, ?string $fallback = null): string
{
    static $cache = [];
    if (!array_key_exists($propertyId, $cache)) {
        $stmt = db()->prepare('SELECT image_url FROM property_images WHERE property_id = ? ORDER BY sort_order, id LIMIT 1');
        $stmt->execute([$propertyId]);
        $cache[$propertyId] = $stmt->fetchColumn() ?: '';
    }
    return $cache[$propertyId] ?: ($fallback ?? '');
}

function property_images(int $propertyId): array
{
    $stmt = db()->prepare('SELECT image_url FROM property_images WHERE property_id = ? ORDER BY sort_order, id');
    $stmt->execute([$propertyId]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN) ?: [];
}

function nice_date(?string $datetime, string $format = 'j M Y'): string
{
    if (!$datetime) {
        return '';
    }
    $ts = strtotime($datetime);
    return $ts ? date($format, $ts) : '';
}

function property_url(array $property): string
{
    return url('property.php?slug=' . rawurlencode($property['slug']));
}

function is_saved(int $propertyId): bool
{
    $user = current_user();
    if (!$user) {
        return false;
    }
    static $saved = null;
    if ($saved === null) {
        $stmt = db()->prepare('SELECT property_id FROM saved_properties WHERE user_id = ?');
        $stmt->execute([$user['id']]);
        $saved = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
    }
    return in_array($propertyId, $saved, true);
}

/* ---------------------------------------------------------------- ui bits */
function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'arrow'   => '<path d="M5 12h14M13 6l6 6-6 6"/>',
        'search'  => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'bed'     => '<path d="M3 18v-6h18v6M3 12V7m18 5V9a2 2 0 0 0-2-2h-7v5M3 18v2m18-2v2"/>',
        'bath'    => '<path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3Zm3-7 2 3m4-4 2 4"/>',
        'area'    => '<path d="M4 9V4h5M20 15v5h-5M4 15v5h5M20 9V4h-5"/>',
        'pin'     => '<path d="M12 21s-7-5.2-7-11a7 7 0 1 1 14 0c0 5.8-7 11-7 11Z"/><circle cx="12" cy="10" r="2.5"/>',
        'heart'   => '<path d="M12 20s-7-4.6-7-9.5A4 4 0 0 1 12 7a4 4 0 0 1 7 3.5C19 15.4 12 20 12 20Z"/>',
        'phone'   => '<path d="M6 3h3l2 5-2.5 1.5a12 12 0 0 0 6 6L16 13l5 2v3a2 2 0 0 1-2.2 2A17 17 0 0 1 4 5.2 2 2 0 0 1 6 3Z"/>',
        'mail'    => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6 8.5-6"/>',
        'pool'    => '<path d="M3 17c2 0 2-1.5 4.5-1.5S10 17 12 17s2-1.5 4.5-1.5S19 17 21 17M3 12c2 0 2-1.5 4.5-1.5S10 12 12 12s2-1.5 4.5-1.5S19 12 21 12M8 8V5m8 3V5"/>',
        'waves'   => '<path d="M3 8c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2M3 14c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2M3 20c2 0 2-2 4-2s2 2 4 2 2-2 4-2 2 2 4 2"/>',
        'leaf'    => '<path d="M5 19C5 9 13 4 20 4c0 8-5 15-13 15H5Zm0 0c2-4 5-7 9-9"/>',
        'cpu'     => '<rect x="7" y="7" width="10" height="10" rx="2"/><path d="M4 10h3M4 14h3m10-4h3m-3 4h3M10 4v3m4-3v3m-4 10v3m4-3v3"/>',
        'film'    => '<rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 4v16M17 4v16M3 9h4m-4 6h4m10-6h4m-4 6h4"/>',
        'wine'    => '<path d="M8 3h8v5a4 4 0 0 1-8 0V3Zm4 9v7m-4 2h8"/>',
        'lift'    => '<rect x="5" y="3" width="14" height="18" rx="2"/><path d="M10 8l2-2 2 2m-4 8 2 2 2-2"/>',
        'shield'  => '<path d="M12 3l8 3v6c0 5-3.4 7.7-8 9-4.6-1.3-8-4-8-9V6l8-3Zm-3 9 2 2 4-4"/>',
        'bell'    => '<path d="M6 16V11a6 6 0 1 1 12 0v5l2 2H4l2-2Zm4 4h4"/>',
        'sun'     => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2m0 16v2M2 12h2m16 0h2M5 5l1.5 1.5M17.5 17.5 19 19M19 5l-1.5 1.5M6.5 17.5 5 19"/>',
        'gym'     => '<path d="M4 9v6m4-8v10m8-10v10m4-8v6M8 12h8"/>',
        'spa'     => '<path d="M12 21c-5 0-8-3-8-7 4 0 6 2 8 5 2-3 4-5 8-5 0 4-3 7-8 7ZM12 3c2 3 2 6 0 9-2-3-2-6 0-9Z"/>',
        'car'     => '<path d="M5 16h14M6 16l1.5-6h9L18 16M4 16v3m16-3v3M8 19v-3m8 3v-3M8 13h8"/>',
        'home'    => '<path d="M4 11 12 4l8 7v9h-5v-6H9v6H4v-9Z"/>',
        'bolt'    => '<path d="M13 2 4 14h6l-1 8 9-12h-6l1-8Z"/>',
        'fire'    => '<path d="M12 21c-4 0-7-2.7-7-6.5C5 10 9 8 9 4c3 2 5 4 5 7 1-1 2-2 2-4 2 2 3 4 3 7.5C19 18.3 16 21 12 21Z"/>',
        'paw'     => '<circle cx="7" cy="9" r="2"/><circle cx="12" cy="7" r="2"/><circle cx="17" cy="9" r="2"/><path d="M8 15c0-2 1.8-4 4-4s4 2 4 4-1.8 4-4 4-4-2-4-4Z"/>',
        'club'    => '<path d="M4 20V9l8-5 8 5v11M9 20v-6h6v6M2 20h20"/>',
        'star'    => '<path d="m12 3 2.7 5.8 6.3.8-4.6 4.3 1.2 6.1L12 17l-5.6 3 1.2-6.1L3 9.6l6.3-.8L12 3Z"/>',
        'check'   => '<path d="m4 12 5 5L20 6"/>',
        'calendar'=> '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M8 3v4m8-4v4M3 10h18"/>',
        'user'    => '<circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/>',
        'logout'  => '<path d="M15 4h4v16h-4M10 8l-4 4 4 4m-4-4h10"/>',
        'menu'    => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'close'   => '<path d="M6 6l12 12M18 6 6 18"/>',
        'quote'   => '<path d="M9 6C6 7 4 9.5 4 13v5h6v-6H7c0-2 .8-3.4 2.5-4L9 6Zm11 0c-3 1-5 3.5-5 7v5h6v-6h-3c0-2 .8-3.4 2.5-4L20 6Z"/>',
        'award'   => '<circle cx="12" cy="9" r="5"/><path d="m8 14-2 7 6-3 6 3-2-7"/>',
        'key'     => '<circle cx="8" cy="8" r="4"/><path d="m11 11 8 8m-3-3 2-2m-5-1 2-2"/>',
        'grid'    => '<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>',
        'edit'    => '<path d="M4 20h4L20 8l-4-4L4 16v4Zm10-14 4 4"/>',
        'trash'   => '<path d="M4 7h16M9 7V4h6v3m-9 0 1 13h10l1-13M10 11v5m4-5v5"/>',
        'plus'    => '<path d="M12 5v14M5 12h14"/>',
        'eye'     => '<path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
    ];
    $body = $paths[$name] ?? $paths['star'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $body . '</svg>';
}

function star_rating(int $rating): string
{
    $out = '<span class="stars" aria-label="' . $rating . ' out of 5">';
    for ($i = 0; $i < 5; $i++) {
        $out .= icon('star', 'star' . ($i < $rating ? ' filled' : ''));
    }
    return $out . '</span>';
}
