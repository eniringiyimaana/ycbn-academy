<?php
// School "students" page = same overview as dashboard for simplicity, but with focus list.
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('school_admin');
$stmt = db()->prepare('SELECT * FROM schools WHERE admin_user_id = ?');
$stmt->execute([$user['id']]);
$school = $stmt->fetch();
$pageTitle = 'Participating Students';

$students = db()->prepare("SELECT s.*, u.first_name, u.last_name,
    (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.student_id=s.id AND lp.completed_at IS NOT NULL) AS lessons_done
    FROM students s JOIN users u ON u.id=s.user_id WHERE s.school_id=? ORDER BY u.first_name");
$students->execute([$school['id']]);
$students = $students->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card overflow-x-auto">
  <table class="table-app min-w-[640px]">
    <thead><tr><th>Student</th><th>Class</th><th>Academy level</th><th>Points</th><th>Lessons done</th><th>Journey stage</th></tr></thead>
    <tbody>
    <?php foreach ($students as $s): ?>
      <tr>
        <td class="font-semibold text-sm"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
        <td class="text-sm"><?= e($s['class_level'] ?? '—') ?></td>
        <td><span class="text-xs px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 font-semibold"><?= e(ucfirst($s['academy_level'])) ?></span></td>
        <td><?= number_format((int)$s['points_total']) ?></td>
        <td><?= (int)$s['lessons_done'] ?></td>
        <td class="text-xs text-gray-500"><?= e(ucfirst($s['journey_stage'])) ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$students): ?><tr><td colspan="6" class="text-center text-gray-400 py-8">No students yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
