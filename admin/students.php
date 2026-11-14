<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Students';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $sid = (int)($_POST['student_id'] ?? 0);

    if ($action === 'toggle_status') {
        db()->prepare("UPDATE students SET status = IF(status='active','inactive','active') WHERE id = ?")->execute([$sid]);
        log_audit('student_status_toggled', 'students', $sid);
        flash('Student status updated.');
    }
    if ($action === 'graduate') {
        $st = db()->prepare('SELECT * FROM students WHERE id = ?'); $st->execute([$sid]);
        $s = $st->fetch();
        if ($s) {
            db()->prepare("UPDATE students SET status='graduated', journey_stage='alumni' WHERE id = ?")->execute([$sid]);
            db()->prepare('INSERT IGNORE INTO alumni (student_id, graduation_year, programme_completed, skills, career_interests) VALUES (?,?,?,?,?)')
               ->execute([$sid, date('Y'), 'YCBN Student Career & Leadership Academy', $s['skills'], $s['career_interests']]);
            log_audit('student_graduated', 'students', $sid);
            flash('Student moved to alumni.');
        }
    }
    redirect('admin/students.php');
}

// search + pagination
$q = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$where = '1=1'; $params = [];
if ($q !== '') { $where = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)"; $params = ["%$q%", "%$q%", "%$q%"]; }

$total = db()->prepare("SELECT COUNT(*) FROM students s JOIN users u ON u.id = s.user_id WHERE $where");
$total->execute($params);
$pg = paginate((int)$total->fetchColumn(), $page, 15);

$stmt = db()->prepare(
    "SELECT s.*, u.first_name, u.last_name, u.email, u.status AS user_status, sc.name AS school_name,
      (SELECT p.name FROM memberships m JOIN membership_plans p ON p.id=m.plan_id
        WHERE m.student_id=s.id AND m.status='active' AND (m.ends_at IS NULL OR m.ends_at>=CURDATE())
        ORDER BY m.ends_at DESC LIMIT 1) AS plan_name
     FROM students s JOIN users u ON u.id = s.user_id LEFT JOIN schools sc ON sc.id = s.school_id
     WHERE $where ORDER BY s.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}"
);
$stmt->execute($params);
$students = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card p-5 mb-5 flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between">
  <form method="get" class="flex gap-2 flex-1 max-w-md">
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search name or email…">
    <button class="btn-primary">Search</button>
  </form>
  <span class="text-sm text-gray-400"><?php
    $countStmt = db()->prepare("SELECT COUNT(*) FROM students s JOIN users u ON u.id = s.user_id WHERE $where");
    $countStmt->execute($params);
    echo number_format((int)$countStmt->fetchColumn());
  ?> student(s)</span>
</div>

<div class="card overflow-x-auto">
  <table class="table-app min-w-[820px]">
    <thead><tr><th>Student</th><th>School</th><th>Level</th><th>Plan</th><th>Points</th><th>Status</th><th>Joined</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($students as $s): ?>
      <tr>
        <td>
          <div class="font-semibold"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></div>
          <div class="text-xs text-gray-400"><?= e($s['email']) ?></div>
        </td>
        <td class="text-sm"><?= e($s['school_name'] ?? '—') ?></td>
        <td><span class="text-xs px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 font-semibold"><?= e(ucfirst($s['academy_level'])) ?></span></td>
        <td class="text-sm"><?= e($s['plan_name'] ?? 'Explorer') ?></td>
        <td><?= number_format((int)$s['points_total']) ?></td>
        <td><?= status_badge($s['status']) ?></td>
        <td class="text-xs text-gray-400"><?= e(date('d M Y', strtotime($s['created_at']))) ?></td>
        <td class="whitespace-nowrap">
          <a href="<?= url('admin/student-view.php?id=' . (int)$s['id']) ?>" class="text-brand-700 text-xs font-semibold">View</a>
          <form method="post" class="inline">
            <?= csrf_field() ?><input type="hidden" name="student_id" value="<?= (int)$s['id'] ?>">
            <button name="action" value="toggle_status" class="text-xs text-gray-500 font-semibold ml-2" data-confirm="Change this student's status?"><?= $s['status'] === 'active' ? 'Deactivate' : 'Activate' ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$students): ?><tr><td colspan="8" class="text-center text-gray-400 py-8">No students found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php render_pagination($pg, url('admin/students.php' . ($q ? '?q=' . urlencode($q) : ''))); ?>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
