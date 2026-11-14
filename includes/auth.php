<?php
// ============================================================================
// Authentication & role-based access control
// ============================================================================
require_once __DIR__ . '/../config/config.php';

/** Currently logged-in user row (cached per request). */
function current_user(): ?array
{
    static $user = false;
    if ($user !== false) return $user;
    if (empty($_SESSION['user_id'])) { $user = null; return $user; }

    // Idle session timeout
    $timeout = (int)(setting('session_timeout_minutes', '30') ?? 30) * 60;
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > $timeout) {
        logout_user();
        redirect('login.php?expired=1');
    }
    $_SESSION['last_activity'] = time();

    $stmt = db()->prepare(
        'SELECT u.*, r.name AS role_name, r.label AS role_label
         FROM users u JOIN roles r ON r.id = u.role_id WHERE u.id = ?'
    );
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch() ?: null;
    if (!$user || $user['status'] !== 'active') { logout_user(); $user = null; }
    return $user;
}

function is_logged_in(): bool
{
    return current_user() !== null;
}

function require_login(): array
{
    $u = current_user();
    if (!$u) redirect('login.php');
    return $u;
}

function require_role(string ...$roles): array
{
    $u = require_login();
    if (!in_array($u['role_name'], $roles, true)) {
        http_response_code(403);
        include dirname(__DIR__) . '/errors/403.php';
        exit;
    }
    return $u;
}

/** Permission check backed by role_permissions. */
function has_permission(string $permission): bool
{
    $u = current_user();
    if (!$u) return false;
    $stmt = db()->prepare(
        'SELECT 1 FROM role_permissions rp
         JOIN permissions p ON p.id = rp.permission_id
         WHERE rp.role_id = ? AND p.name = ?'
    );
    $stmt->execute([$u['role_id'], $permission]);
    return (bool)$stmt->fetchColumn();
}

function require_permission(string $permission): array
{
    $u = require_login();
    if (!has_permission($permission)) {
        http_response_code(403);
        include dirname(__DIR__) . '/errors/403.php';
        exit;
    }
    return $u;
}

// --- Login / logout -----------------------------------------------------------------

/** Throttle: max 5 failed attempts per email+IP within 15 minutes. */
function login_throttled(string $email): bool
{
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE email = ? AND ip_address = ? AND success = 0
           AND attempted_at > (NOW() - INTERVAL 15 MINUTE)"
    );
    $stmt->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '']);
    return (int)$stmt->fetchColumn() >= 5;
}

function record_login_attempt(string $email, bool $success): void
{
    $stmt = db()->prepare('INSERT INTO login_attempts (email, ip_address, success) VALUES (?,?,?)');
    $stmt->execute([$email, $_SERVER['REMOTE_ADDR'] ?? '', $success ? 1 : 0]);
}

function login_user(array $user): void
{
    session_regenerate_id(true);
    $_SESSION['user_id']       = (int)$user['id'];
    $_SESSION['last_activity'] = time();
    db()->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?')->execute([$user['id']]);
    log_audit('login', 'users', $user['id']);
}

function logout_user(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'] ?? '', $p['secure'], $p['httponly']);
    }
    session_destroy();
}

/** Send each role to its own dashboard. */
function dashboard_url_for_role(string $role): string
{
    return match ($role) {
        'super_admin', 'programme_admin' => 'admin/',
        'finance_officer'                => 'admin/finance.php',
        'mentor'                         => 'mentor/',
        'school_admin'                   => 'school/',
        'school_ambassador'              => 'ambassador/',
        'parent'                         => 'parent/',
        default                          => 'student/',
    };
}
