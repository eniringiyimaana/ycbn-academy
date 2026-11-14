<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('school_admin');
$stmt = db()->prepare('SELECT * FROM schools WHERE admin_user_id = ?');
$stmt->execute([$user['id']]);
$school = $stmt->fetch();
$pageTitle = 'Our Ambassadors';

$ambassadors = db()->prepare("SELECT sa.*, u.first_name, u.last_name,
    (SELECT COUNT(*) FROM ambassador_reports ar WHERE ar.ambassador_id=sa.id) AS reports
    FROM school_ambassadors sa JOIN students s ON s.id=sa.student_id JOIN users u ON u.id=s.user_id
    WHERE sa.school_id=? ORDER BY sa.status, u.first_name");
$ambassadors->execute([$school['id']]);
$ambassadors = $ambassadors->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
<?php foreach ($ambassadors as $a): ?>
  <div class="card p-5">
    <div class="font-bold text-sm">📣 <?= e($a['first_name'] . ' ' . $a['last_name']) ?></div>
    <div class="mt-2"><?= status_badge($a['status']) ?></div>
    <p class="text-xs text-gray-400 mt-2"><?= (int)$a['reports'] ?> engagement report(s) filed · appointed <?= e(date('d M Y', strtotime($a['appointed_at']))) ?></p>
  </div>
<?php endforeach; ?>
<?php if (!$ambassadors): ?><div class="card p-8 text-center text-gray-400 col-span-full">No ambassadors yet. YCBN appoints 2–5 ambassadors per school — contact your programme officer.</div><?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
