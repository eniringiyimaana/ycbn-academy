<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('parent');
$stmt = db()->prepare('SELECT * FROM parents_guardians WHERE user_id = ?');
$stmt->execute([$user['id']]);
$parent = $stmt->fetch();
$pageTitle = 'Parent Dashboard';

$children = [];
if ($parent) {
    $stmt = db()->prepare("SELECT s.*, sg.consent_status, sg.consent_date, sg.id AS link_id,
                           u.first_name, u.last_name, u.email
                           FROM student_guardians sg
                           JOIN students s ON s.id = sg.student_id JOIN users u ON u.id = s.user_id
                           WHERE sg.guardian_id = ?");
    $stmt->execute([$parent['id']]);
    $children = $stmt->fetchAll();
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card p-6 bg-gradient-to-br from-brand-600 to-brand-800 text-white">
  <h2 class="text-xl font-black">Welcome, <?= e($user['first_name']) ?> 👋</h2>
  <p class="text-brand-100 text-sm mt-1">Follow your child's career &amp; leadership journey with YCBN Academy.</p>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-5">
<?php foreach ($children as $c): ?>
  <div class="card p-5">
    <div class="flex items-center gap-3">
      <span class="w-11 h-11 rounded-full bg-brand-100 text-brand-700 font-bold flex items-center justify-center"><?= e(strtoupper(substr($c['first_name'],0,1).substr($c['last_name'],0,1))) ?></span>
      <div><div class="font-semibold"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></div>
        <div class="text-xs text-gray-400"><?= e($c['class_level'] ?? '') ?> · <?= e(ucfirst($c['academy_level'])) ?></div></div>
    </div>
    <div class="mt-3 flex items-center gap-2">Consent: <?= status_badge($c['consent_status']) ?></div>
    <div class="mt-3 grid grid-cols-2 gap-2 text-center text-xs">
      <div class="rounded-xl bg-gray-50 p-2"><div class="font-bold"><?= number_format((int)$c['points_total']) ?></div><div class="text-gray-400">points</div></div>
      <div class="rounded-xl bg-gray-50 p-2"><div class="font-bold"><?= $c['baseline_completed_at'] ? '✅' : '—' ?></div><div class="text-gray-400">assessment</div></div>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$children): ?>
  <div class="card p-8 text-center col-span-full">
    <div class="text-4xl">👨‍👩‍👧</div>
    <p class="text-sm text-gray-500 mt-3">No child linked yet. Link your child's account from the <a class="text-brand-700 font-semibold" href="<?= url('parent/children.php') ?>">My Children</a> page using their student email.</p>
  </div>
<?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
