<?php
// ============================================================================
// Database connection (PDO + prepared statements everywhere)
// ============================================================================

function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        if (!defined('DB_HOST')) {
            // Not installed yet — send the user to the installer.
            header('Location: ' . BASE_URL . '/install/');
            exit;
        }
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            error_log('DB connection failed: ' . $e->getMessage());
            http_response_code(500);
            // With APP_DEBUG enabled the real cause is shown (diagnostics only —
            // never leave APP_DEBUG on for a public site).
            if (defined('APP_DEBUG') && APP_DEBUG) {
                exit('DB connection failed: ' . $e->getMessage());
            }
            exit('We are experiencing technical difficulties. Please try again later.');
        }
    }
    return $pdo;
}
