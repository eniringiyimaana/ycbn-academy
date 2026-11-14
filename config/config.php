<?php
// ============================================================================
// YCBN Student Career & Leadership Academy — Core Configuration
// ============================================================================

define('APP_NAME', 'YCBN Student Career & Leadership Academy');
define('ORG_NAME', 'Youth Capacity Building Network (YCBN)');
define('ORG_SHORT_NAME', 'YCBN');
define('ORG_CONTACT_EMAIL', 'info@ycbn.org');
define('ORG_CONTACT_PHONE', '+256 760 315 494');
define('ORG_WEBSITE', 'https://ycbn.org');
define('APP_VERSION', '1.0.0');

date_default_timezone_set('Africa/Kampala');

// URL base path — AUTO-DETECTED so the app works both at the domain root
// (live: https://ycbn-academy.page.gd/) and inside a sub-folder
// (local dev: http://127.0.0.1:8080/ycbn-academy/). Computed as this
// project's root directory relative to the web server's document root, so
// url() / asset() / redirect() always produce correct links. Define BASE_URL
// before loading this file to override the detection.
if (!defined('BASE_URL')) {
    $appRoot = str_replace('\\', '/', dirname(__DIR__));                 // project root
    $docRoot = rtrim(str_replace('\\', '/', (string)($_SERVER['DOCUMENT_ROOT'] ?? '')), '/');
    $base = '';
    if ($docRoot !== ''
        && strncasecmp($appRoot, $docRoot, strlen($docRoot)) === 0       // case-insensitive (Windows)
        && (strlen($appRoot) === strlen($docRoot) || $appRoot[strlen($docRoot)] === '/')) {
        $base = rtrim(substr($appRoot, strlen($docRoot)), '/');          // '' at root, '/ycbn-academy' in sub-folder
    }
    define('BASE_URL', $base);
}

// Database credentials are written by the installer into config/db.php.
// Copy db.sample.php to db.php for manual installs.
$dbFile = __DIR__ . '/db.php';
if (file_exists($dbFile)) {
    require_once $dbFile;
    define('DB_CONFIGURED', true);
} else {
    define('DB_CONFIGURED', false);
}

// Error handling — never expose internals to end users.
if (!defined('APP_DEBUG')) define('APP_DEBUG', false);
if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
    ini_set('log_errors', '1');
}

// ---------------------------------------------------------------------------
// Secure session bootstrap
// ---------------------------------------------------------------------------
if (session_status() === PHP_SESSION_NONE) {
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    session_name('YCBNSESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
        'secure'   => $secure,
    ]);
    session_start();
}

require_once __DIR__ . '/database.php';
require_once dirname(__DIR__) . '/includes/functions.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/notify.php';
