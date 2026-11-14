<?php
// ============================================================================
// Shared helper functions
// ============================================================================

// --- Output / escaping -------------------------------------------------------
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_URL . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    return url('assets/' . ltrim($path, '/'));
}

// Resolve a link previously stored in the database. Handles absolute URLs,
// bare paths, and rows saved with a different BASE_URL (e.g. links created
// during local development under '/ycbn-academy/...' that are then viewed on
// a root deployment such as the InfinityFree live site, or vice versa).
function stored_url(?string $link): string
{
    $link = trim((string)$link);
    if ($link === '') return '#';
    if (preg_match('#^[a-z][a-z0-9+.\-]*://#i', $link)) return $link;    // external URL
    if (BASE_URL !== '' && str_starts_with($link, BASE_URL . '/')) {
        $link = substr($link, strlen(BASE_URL));                        // strip current base
    } elseif (BASE_URL === '' && str_starts_with($link, '/ycbn-academy/')) {
        $link = substr($link, strlen('/ycbn-academy'));                 // legacy local rows on a root deploy
    }
    return url(ltrim($link, '/'));
}

function redirect(string $path): void
{
    header('Location: ' . (preg_match('#^https?://#', $path) ? $path : url($path)));
    exit;
}

// --- Flash messages ------------------------------------------------------------
function flash(string $message, string $type = 'success'): void
{
    $_SESSION['flash'][] = ['message' => $message, 'type' => $type];
}

function get_flashes(): array
{
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

// --- Formatting ------------------------------------------------------------------
function format_money($amount, string $currency = 'UGX'): string
{
    return $currency . ' ' . number_format((float)$amount, 0);
}

function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return 'just now';
    if ($diff < 3600) return floor($diff / 60) . ' min ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hrs ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('d M Y', strtotime($datetime));
}

function status_badge(string $status): string
{
    $map = [
        'active'    => 'bg-green-100 text-green-700',
        'verified'  => 'bg-green-100 text-green-700',
        'approved'  => 'bg-green-100 text-green-700',
        'published' => 'bg-green-100 text-green-700',
        'open'      => 'bg-green-100 text-green-700',
        'completed' => 'bg-blue-100 text-blue-700',
        'submitted' => 'bg-blue-100 text-blue-700',
        'pending'   => 'bg-yellow-100 text-yellow-700',
        'draft'     => 'bg-gray-100 text-gray-600',
        'inactive'  => 'bg-gray-100 text-gray-600',
        'expired'   => 'bg-gray-100 text-gray-600',
        'failed'    => 'bg-red-100 text-red-700',
        'rejected'  => 'bg-red-100 text-red-700',
        'cancelled' => 'bg-red-100 text-red-700',
        'suspended' => 'bg-red-100 text-red-700',
        'revoked'   => 'bg-red-100 text-red-700',
        'closed'    => 'bg-gray-200 text-gray-700',
        'refunded'  => 'bg-brand-100 text-brand-700',
        'in_review' => 'bg-yellow-100 text-yellow-700',
        'resolved'  => 'bg-green-100 text-green-700',
    ];
    $cls = $map[$status] ?? 'bg-gray-100 text-gray-600';
    return '<span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium ' . $cls . '">'
         . e(ucwords(str_replace('_', ' ', $status))) . '</span>';
}

// --- Settings ---------------------------------------------------------------------
function setting(string $key, ?string $default = null): ?string
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        try {
            foreach (db()->query('SELECT setting_key, setting_value FROM system_settings') as $row) {
                $cache[$row['setting_key']] = $row['setting_value'];
            }
        } catch (Throwable $e) { /* settings table may not exist during install */ }
    }
    return $cache[$key] ?? $default;
}

function update_setting(string $key, string $value): void
{
    $stmt = db()->prepare(
        'INSERT INTO system_settings (setting_key, setting_value) VALUES (?, ?)
         ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
    );
    $stmt->execute([$key, $value]);
}

// --- Audit log ---------------------------------------------------------------------
function log_audit(string $action, ?string $entity = null, $entityId = null): void
{
    try {
        $stmt = db()->prepare(
            'INSERT INTO audit_logs (user_id, action, entity, entity_id, ip_address) VALUES (?,?,?,?,?)'
        );
        $stmt->execute([
            $_SESSION['user_id'] ?? null,
            $action, $entity, $entityId !== null ? (string)$entityId : null,
            $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    } catch (Throwable $e) { error_log('audit log failed: ' . $e->getMessage()); }
}

// --- Pagination ----------------------------------------------------------------------
function paginate(int $total, int $page, int $perPage = 15): array
{
    $pages  = max(1, (int)ceil($total / $perPage));
    $page   = min(max(1, $page), $pages);
    return ['offset' => ($page - 1) * $perPage, 'pages' => $pages, 'page' => $page, 'per' => $perPage];
}

function render_pagination(array $pg, string $baseUrl): void
{
    if ($pg['pages'] <= 1) return;
    echo '<nav class="flex flex-wrap gap-1 mt-4">';
    for ($i = 1; $i <= $pg['pages']; $i++) {
        $active = $i === $pg['page'] ? ' bg-brand-600 text-white' : ' bg-white text-gray-600 hover:bg-brand-50';
        $sep = str_contains($baseUrl, '?') ? '&' : '?';
        echo '<a href="' . e($baseUrl . $sep . 'page=' . $i) . '" class="px-3 py-1.5 rounded-lg text-sm border' . $active . '">' . $i . '</a>';
    }
    echo '</nav>';
}

// --- Students / safeguarding -----------------------------------------------------------
function student_for_user(int $userId): ?array
{
    $stmt = db()->prepare('SELECT * FROM students WHERE user_id = ?');
    $stmt->execute([$userId]);
    return $stmt->fetch() ?: null;
}

function student_age(?string $dob): ?int
{
    if (!$dob) return null;
    return (int)date_diff(date_create($dob), date_create('today'))->y;
}

/** True when the student is under 18 and guardian consent is NOT yet approved. */
function minor_without_consent(array $student): bool
{
    $age = student_age($student['date_of_birth'] ?? null);
    if ($age === null || $age >= 18) return false;
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM student_guardians WHERE student_id = ? AND consent_status = 'approved'"
    );
    $stmt->execute([$student['id']]);
    return (int)$stmt->fetchColumn() === 0;
}

// --- Membership gating -------------------------------------------------------------------
const PLAN_RANK = [
    'explorer'        => 0,
    'academy_member'  => 1,
    'holiday_bootcamp'=> 1,
    'career_direction'=> 1,
    'leadership_plus' => 2,
];

function active_membership(int $studentId): ?array
{
    $stmt = db()->prepare(
        "SELECT m.*, p.name AS plan_name, p.slug AS plan_slug, p.price, p.billing_cycle
         FROM memberships m JOIN membership_plans p ON p.id = m.plan_id
         WHERE m.student_id = ? AND m.status = 'active' AND (m.ends_at IS NULL OR m.ends_at >= CURDATE())
         ORDER BY m.ends_at DESC, m.id DESC LIMIT 1"
    );
    $stmt->execute([$studentId]);
    return $stmt->fetch() ?: null;
}

function student_plan_slug(int $studentId): string
{
    $m = active_membership($studentId);
    return $m['plan_slug'] ?? 'explorer';
}

function plan_allows(string $studentPlan, string $required): bool
{
    return (PLAN_RANK[$studentPlan] ?? 0) >= (PLAN_RANK[$required] ?? 0);
}

// --- Points, badges, levels -----------------------------------------------------------------
function award_points(int $studentId, int $points, string $reason, ?string $refType = null, ?int $refId = null): void
{
    if ($points === 0) return;
    $stmt = db()->prepare('INSERT INTO points (student_id, points, reason, reference_type, reference_id) VALUES (?,?,?,?,?)');
    $stmt->execute([$studentId, $points, $reason, $refType, $refId]);
    db()->prepare('UPDATE students SET points_total = points_total + ? WHERE id = ?')->execute([$points, $studentId]);
    update_academy_level($studentId);
    check_badges($studentId);
}

function update_academy_level(int $studentId): void
{
    $stmt = db()->prepare('SELECT points_total FROM students WHERE id = ?');
    $stmt->execute([$studentId]);
    $pts = (int)$stmt->fetchColumn();
    $t2 = (int)setting('level2_threshold', '300');
    $t3 = (int)setting('level3_threshold', '800');
    $level = $pts >= $t3 ? 'lead' : ($pts >= $t2 ? 'develop' : 'discover');
    db()->prepare('UPDATE students SET academy_level = ? WHERE id = ? AND academy_level <> ?')->execute([$level, $studentId, $level]);
}

function award_badge(int $studentId, string $slug): void
{
    $stmt = db()->prepare('SELECT id, name FROM badges WHERE slug = ?');
    $stmt->execute([$slug]);
    $badge = $stmt->fetch();
    if (!$badge) return;
    $ins = db()->prepare('INSERT IGNORE INTO student_badges (student_id, badge_id) VALUES (?, ?)');
    $ins->execute([$studentId, $badge['id']]);
    if ($ins->rowCount() > 0) {
        $u = db()->prepare('SELECT user_id FROM students WHERE id = ?');
        $u->execute([$studentId]);
        create_notification((int)$u->fetchColumn(), 'New badge earned: ' . $badge['name'],
            'Congratulations! You earned the "' . $badge['name'] . '" badge.', 'badge', url('student/'));
    }
}

function check_badges(int $studentId): void
{
    // Skill Builder: 5+ lessons completed
    $c = db()->prepare('SELECT COUNT(*) FROM lesson_progress WHERE student_id = ? AND completed_at IS NOT NULL');
    $c->execute([$studentId]);
    if ((int)$c->fetchColumn() >= 5) award_badge($studentId, 'skill_builder');

    // Young Leader: reached LEAD level
    $s = db()->prepare('SELECT academy_level FROM students WHERE id = ?');
    $s->execute([$studentId]);
    if ($s->fetchColumn() === 'lead') award_badge($studentId, 'young_leader');

    // Opportunity Seeker
    $o = db()->prepare("SELECT COUNT(*) FROM opportunity_bookmarks WHERE student_id = ? AND status = 'applied'");
    $o->execute([$studentId]);
    if ((int)$o->fetchColumn() >= 1) award_badge($studentId, 'opportunity_seeker');

    // Challenge Champion
    $ch = db()->prepare("SELECT COUNT(*) FROM challenge_submissions WHERE student_id = ? AND (is_winner = 1 OR status = 'approved')");
    $ch->execute([$studentId]);
    if ((int)$ch->fetchColumn() >= 1) award_badge($studentId, 'challenge_champion');
}

// --- Certificates -----------------------------------------------------------------------------
function next_certificate_number(): string
{
    $prefix = setting('certificate_prefix', 'YCBN');
    $year   = date('Y');
    $stmt = db()->prepare(
        "SELECT COUNT(*) FROM certificates WHERE certificate_number LIKE ?"
    );
    $stmt->execute([$prefix . '-' . $year . '-%']);
    return sprintf('%s-%s-%06d', $prefix, $year, ((int)$stmt->fetchColumn()) + 1);
}

// --- File uploads -------------------------------------------------------------------------------
function handle_upload(string $field, array $allowedExt, int $maxBytes, string $destSubdir): ?string
{
    if (empty($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) return null;
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) throw new RuntimeException('Upload failed. Please try again.');
    if ($f['size'] > $maxBytes) throw new RuntimeException('File is too large (max ' . round($maxBytes / 1048576) . ' MB).');
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExt, true)) throw new RuntimeException('File type not allowed.');
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file($f['tmp_name']);
    $mimeMap = [
        'pdf' => 'application/pdf', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp',
        'doc' => 'application/msword',
        'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    ];
    if (isset($mimeMap[$ext]) && $mime !== $mimeMap[$ext] && !str_starts_with($mime, 'image/')) {
        throw new RuntimeException('File content does not match its extension.');
    }
    $dir = dirname(__DIR__) . '/assets/uploads/' . trim($destSubdir, '/');
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    $name = date('YmdHis') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    if (!move_uploaded_file($f['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('Could not store uploaded file.');
    }
    return 'assets/uploads/' . trim($destSubdir, '/') . '/' . $name;
}

// --- Misc -----------------------------------------------------------------------------------------
function json_response(bool $success, string $message, array $data = [], int $code = 200): void
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($success
        ? ['success' => true, 'message' => $message, 'data' => $data]
        : ['success' => false, 'message' => $message]);
    exit;
}

function require_post(): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        exit('Method not allowed');
    }
}

/** Simple CSV download for reports. */
function export_csv(string $filename, array $headers, array $rows): void
{
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    $out = fopen('php://output', 'w');
    fputcsv($out, $headers);
    foreach ($rows as $r) fputcsv($out, $r);
    fclose($out);
    exit;
}
