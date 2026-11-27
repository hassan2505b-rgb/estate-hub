<?php
/**
 * Estate Hub — core configuration
 */
declare(strict_types=1);

date_default_timezone_set('Asia/Kolkata');

define('APP_NAM
E', 'Estate Hub');
define('APP_TAGLINE', 'Luxury Real Estate, Quietly Done');

define('DB_HOST', 'localhost');
define('DB_NAME', 'estate_hub');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

define('APP_ROOT', dirname(__DIR__));

/* ---- Base URL discovery (works in any sub-folder) ---------------- */
$docRoot = realpath($_SERVER['DOCUMENT_ROOT'] ?? '') ?: '';
$appRoot = realpath(APP_ROOT) ?: APP_ROOT;
$docRoot = str_replace('\\', '/', $docRoot);
$appRoot = str_replace('\\', '/', $appRoot);
$basePath = ($docRoot !== '' && strpos($appRoot, $docRoot) === 0)
    ? substr($appRoot, strlen($docRoot))
    : '';
$basePath = '/' . trim((string) $basePath, '/');
define('BASE_URL', $basePath === '/' ? '' : $basePath);

/* ---- Session ----------------------------------------------------- */
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
