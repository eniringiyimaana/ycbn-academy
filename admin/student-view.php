<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin', 'finance_officer');

$stmt = db()->prepare("SELECT s.*, u.first_name, u.last_name, u.email, u.phone, u.status AS user_status, sc.name AS school_name
                       FROM students s JOIN users u ON u.id = s.user_id LEFT JOIN schools sc ON sc.id = s.school_id
                       WHERE s.id = ?");
$stmt->execute([(int)($_GET['id'] ?? 0)]);
$s = $stmt->fetch();
if (!$s) { flash('Student not found.', 'error'); redirect('admin/students.php'); }
$sid = (int)$s['id'];
$pageTitle = $s['first_name'] . ' ' . $s['last_name'];

$guardians = db()->prepare('SELECT * FROM student_guardians WHERE student_id = ?'); $guardians->execute([$sid]);
$guardians = $guardians->fetchAll();
$membership = active_membership($sid);
$payments = db()->prepare('SELECT * FROM membership_payments WHERE student_id = ? ORDER BY created_at DESC'); $payments->execute([$sid]); $payments = $payments->fetchAll();
$lessonsDone = db()->prepare('SELECT COUNT(*) FROM lesson_progress WHERE student_id = ? AND completed_at IS NOT NULL'); $lessonsDone->execute([$sid]);
$assessment = db()->prepare('SELECT * FROM assessment_results WHERE student_id = ? ORDER BY created_at DESC LIMIT 1'); $assessment->execute([$sid]); $assessment = $assessment->fetch();
$certs = db()->prepare('SELECT * FROM certificates WHERE student_id = ?'); $certs->execute([$sid]); $certs = $certs->fetchAll();
$pointsLog = db()->prepare('SELECT * FROM points WHERE student_id = ? ORDER BY created_at DESC LIMIT 10'); $pointsLog->execute([$sid]); $pointsLog = $pointsLog->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<a href="<?= url('admin/students.php') ?>" class="text-sm text-brand-700 font-semibold">← All students</a>

<div class="grid lg:grid-cols-3 gap-5 mt-3">
  <div class="card p-6">
    <h2 class="font-bold text-lg"><?= e($s['first_name'] . ' ' . ($s['middle_name'] ? $s['middle_name'] . ' ' : '') . $s['last_name']) ?></h2>
    <p class="text-xs text-gray-400"><?= e($s['email']) ?><?= $s['phone'] ? ' · ' . e($s['phone']) : '' ?></p>
    <div class="mt-3 flex flex-wrap gap-2">
      <?= status_badge($s['status']) ?>
      <span class="text-xs px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 font-semibold"><?= e(ucfirst($s['academy_level'])) ?></span>
      <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100"><?= number_format((int)$s['points_total']) ?> pts</span>
    </div>
    <dl class="mt-5 space-y-2 text-sm">
      <div class="flex justify-between"><dt class="text-gray-400">Date of birth</dt><dd><?= e($s['date_of_birth'] ?? '—') ?><?= $s['date_of_birth'] ? ' (age ' . student_age($s['date_of_birth']) . ')' : '' ?></dd></div>
      <div class="flex justify-between"><dt class="text-gray-400">Gender</dt><dd><?= e(ucfirst($s['gender'] ?? '—')) ?></dd></div>
      <div class="flex justify-between"><dt class="text-gray-400">School</dt><dd><?= e($s['school_name'] ?? '—') ?></dd></div>
      <div class="flex justify-between"><dt class="text-gray-400">Class</dt><dd><?= e($s['class_level'] ?? '—') ?></dd></div>
      <div class="flex justify-between"><dt class="text-gray-400">District</dt><dd><?= e($s['district'] ?? '—') ?></dd></div>
      <div class="flex justify-between"><dt class="text-gray-400">Education</dt><dd><?= e(ucwords(str_replace('_', ' ', $s['education_level'] ?? '—'))) ?></dd></div>
      <div class="flex justify-between"><dt class="text-gray-400">Membership</dt><dd><?= $membership ? e($membership['plan_name']) . ($membership['ends_at'] ? ' (to ' . e($membership['ends_at']) . ')' : '') : 'Explorer (free)' ?></dd></div>
      <div class="flex justify-between"><dt class="text-gray-400">Journey stage</dt><dd><?= e(ucfirst($s['journey_stage'])) ?></dd></div>
    </dl>
    <div class="mt-5 rounded-xl bg-gray-50 p-3 text-xs">
      <strong>Safeguarding:</strong>
      <?php if (student_age($s['date_of_birth']) !== null && student_age($s['date_of_birth']) < 18): ?>
        Minor —
        <?php $ok = false; foreach ($guardians as $g) if ($g['consent_status'] === 'approved') $ok = true; ?>
        <?= $ok ? '<span class="text-green-600 font-semibold">guardian consent approved</span>' : '<span class="text-red-600 font-semibold">guardian consent pending</span>' ?>
      <?php else: ?>Adult student.<?php endif; ?>
      <?php foreach ($guardians as $g): ?>
        <div class="mt-1">Guardian: <?= e($g['guardian_name']) ?> (<?= e($g['relationship']) ?>) — <?= status_badge($g['consent_status']) ?></div>
      <?php endforeach; ?>
    </div>
  </div>

  <div class="lg:col-span-2 space-y-5">
    <div class="grid grid-cols-3 gap-4">
      <div class="card p-4 text-center"><div class="text-2xl font-black"><?= (int)$lessonsDone->fetchColumn() ?></div><div class="text-xs text-gray-400">lessons done</div></div>
      <div class="card p-4 text-center"><div class="text-2xl font-black"><?= count($certs) ?></div><div class="text-xs text-gray-400">certificates</div></div>
      <div class="card p-4 text-center"><div class="text-2xl font-black"><?= $assessment ? '✅' : '—' ?></div><div class="text-xs text-gray-400">assessment</div></div>
    </div>

    <?php if ($assessment): $sc = json_decode($assessment['scores'], true) ?: []; ?>
    <div class="card p-5">
      <h3 class="font-bold text-sm">Latest assessment (<?= e(date('d M Y', strtotime($assessment['created_at']))) ?>)</h3>
      <div class="mt-3 space-y-1.5 max-w-md">
        <?php $max = $sc ? max($sc) : 1; foreach (array_slice($sc, 0, 5, true) as $cat => $val): ?>
        <div><div class="flex justify-between text-xs"><span><?= e($cat) ?></span><span class="text-gray-400"><?= (int)$val ?></span></div>
          <div class="progress-track !h-2"><div class="progress-fill" style="width: <?= round($val / $max * 100) ?>%"></div></div></div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="card p-5">
      <h3 class="font-bold text-sm mb-3">Payments</h3>
      <?php if (!$payments): ?><p class="text-sm text-gray-400">No payments.</p><?php endif; ?>
      <?php foreach ($payments as $p): ?>
        <div class="flex flex-wrap items-center justify-between py-2 border-b border-gray-50 text-sm gap-2">
          <span class="font-mono text-xs"><?= e($p['payment_ref']) ?></span>
          <span><?= format_money($p['amount'], $p['currency']) ?></span>
          <?= status_badge($p['status']) ?>
          <?php if ($p['receipt_number']): ?><a class="text-brand-700 text-xs font-semibold" href="<?= url('receipt.php?ref=' . urlencode($p['payment_ref'])) ?>" target="_blank">🧾 <?= e($p['receipt_number']) ?></a><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>

    <div class="card p-5">
      <h3 class="font-bold text-sm mb-3">Recent points</h3>
      <?php if (!$pointsLog): ?><p class="text-sm text-gray-400">No activity yet.</p><?php endif; ?>
      <?php foreach ($pointsLog as $pt): ?>
        <div class="flex justify-between py-1.5 border-b border-gray-50 text-sm">
          <span><?= e($pt['reason']) ?></span><span class="font-bold text-brand-700">+<?= (int)$pt['points'] ?></span>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
