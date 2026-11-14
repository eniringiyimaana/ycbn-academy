<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('school_admin');
$stmt = db()->prepare('SELECT * FROM schools WHERE admin_user_id = ?');
$stmt->execute([$user['id']]);
$school = $stmt->fetch();
if (!$school) { flash('Your account is not linked to a school yet. Contact YCBN.', 'error'); redirect('logout.php'); }
$pageTitle = $school['name'];

$students = db()->prepare("SELECT s.*, u.first_name, u.last_name FROM students s JOIN users u ON u.id=s.user_id WHERE s.school_id=? AND s.status='active'");
$students->execute([$school['id']]);
$students = $students->fetchAll();

$ambassadors = db()->prepare("SELECT sa.*, u.first_name, u.last_name FROM school_ambassadors sa
                              JOIN students s ON s.id=sa.student_id JOIN users u ON u.id=s.user_id
                              WHERE sa.school_id=? AND sa.status='active'");
$ambassadors->execute([$school['id']]);
$ambassadors = $ambassadors->fetchAll();

$totalPoints = array_sum(array_map(fn($s) => (int)$s['points_total'], $students));
$assessed = count(array_filter($students, fn($s) => !empty($s['baseline_completed_at'])));

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card p-6 bg-gradient-to-br from-brand-600 to-brand-800 text-white">
  <h2 class="text-xl font-black">🏫 <?= e($school['name']) ?></h2>
  <p class="text-brand-100 text-sm mt-1">Partnership: <?= e(ucfirst($school['partnership_status'])) ?><?= $school['partnership_date'] ? ' since ' . e($school['partnership_date']) : '' ?></p>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-5">
  <div class="card p-5"><div class="text-xs text-gray-400">Participating students</div><div class="text-3xl font-black mt-1"><?= count($students) ?></div></div>
  <div class="card p-5"><div class="text-xs text-gray-400">Ambassadors</div><div class="text-3xl font-black mt-1"><?= count($ambassadors) ?>/5</div></div>
  <div class="card p-5"><div class="text-xs text-gray-400">Assessments completed</div><div class="text-3xl font-black mt-1"><?= $assessed ?></div></div>
  <div class="card p-5"><div class="text-xs text-gray-400">Total points earned</div><div class="text-3xl font-black mt-1"><?= number_format($totalPoints) ?></div></div>
</div>

<div class="card p-5 mt-5">
  <h3 class="font-bold text-sm mb-3">Student participation (privacy-safe overview)</h3>
  <div class="overflow-x-auto">
  <table class="table-app min-w-[560px]">
    <thead><tr><th>Student</th><th>Class</th><th>Level</th><th>Points</th><th>Assessment</th></tr></thead>
    <tbody>
      <?php foreach ($students as $s): ?>
      <tr>
        <td class="font-semibold text-sm"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></td>
        <td class="text-sm"><?= e($s['class_level'] ?? '—') ?></td>
        <td><span class="text-xs px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 font-semibold"><?= e(ucfirst($s['academy_level'])) ?></span></td>
        <td><?= number_format((int)$s['points_total']) ?></td>
        <td><?= $s['baseline_completed_at'] ? '✅' : '—' ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$students): ?><tr><td colspan="5" class="text-center text-gray-400 py-6">No students from your school registered yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
  <p class="text-[11px] text-gray-400 mt-3">Personal contact details are hidden in line with YCBN privacy &amp; safeguarding policy.</p>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
