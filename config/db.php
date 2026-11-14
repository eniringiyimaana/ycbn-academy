<?php
// ============================================================================
// Database credentials — environment-aware.
//
//   * Local dev  (localhost / 127.0.0.1 / LAN)  -> XAMPP-style local MySQL
//   * Anywhere else (live InfinityFree hosting)  -> InfinityFree MySQL
//
// This way the same file works locally and on the server, even if the whole
// folder is re-uploaded. The .htaccess blocks HTTP access to /config/.
// (Mirrors what install/index.php writes on a successful install.)
// ============================================================================

$reqHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$reqHost = preg_replace('/:\d+$/', '', $reqHost);                       // strip :port
$isLocal = $reqHost === ''
    || preg_match('/^(localhost|127\.|0\.0\.0\.0|\[?::1\]?|192\.168\.|10\.)/', $reqHost) === 1;

if ($isLocal) {
    // --- Local development (D:\LenovoSoftstore : PHP built-in server + standalone MariaDB)
    define('DB_HOST', 'localhost');
    define('DB_NAME', 'ycbn_academy');
    define('DB_USER', 'root');
    define('DB_PASS', '');
} else {
    // --- Live: InfinityFree (account if0_43092861 — ycbn-academy.page.gd)
    define('DB_HOST', 'sql301.infinityfree.com');
    define('DB_NAME', 'if0_43092861_ycbn_academy');
    define('DB_USER', 'if0_43092861');
    define('DB_PASS', 'hj1MJ103DsDJ');
}