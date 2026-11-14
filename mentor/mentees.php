<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('mentor');
$stmt = db()->prepare('SELECT * FROM mentors WHERE user_id = ?');
$stmt->execute([$user['id']]);
$mentor = $stmt->fetch();
$pageTitle = 'My Mentees';

$stmt = db()->prepare("SELECT s.*, u.first_name, u.last_name, u.email,
    (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.student_id=s.id AND lp.completed_at IS NOT NULL) AS lessons_done,
    (SELECT created_at FROM assessment_results ar WHERE ar.student_id=s.id ORDER BY created_at DESC LIMIT 1) AS last_assessment
    FROM mentorship_members mm JOIN students s ON s.id=mm.student_id JOIN users u ON u.id=s.user_id
    WHERE mm.mentor_id = ? ORDER BY u.first_name");
$stmt->execute([$mentor['id']]);
$mentees = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">
<?php foreach ($mentees as $m): $isMinor = student_age($m['date_of_birth']) !== null && student_age($m['date_of_birth']) < 18; ?>
  <div class="card p-5">
    <div class="flex items-center gap-3">
      <span class="w-11 h-11 rounded-full bg-brand-100 text-brand-700 font-bold flex items-center justify-center text-sm"><?= e(strtoupper(substr($m['first_name'],0,1).substr($m['last_name'],0,1))) ?></span>
      <div>
        <div class="font-semibold text-sm"><?= e($m['first_name'] . ' ' . $m['last_name']) ?><?= $isMinor ? ' <span title="Minor — safeguarding rules apply">🛡️</span>' : '' ?></div>
        <div class="text-xs text-gray-400"><?= e($m['class_level'] ?? '') ?> · <?= e(ucfirst($m['academy_level'])) ?></div>
      </div>
    </div>
    <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
      <div class="rounded-xl bg-gray-50 p-2"><div class="font-bold"><?= number_format((int)$m['points_total']) ?></div><div class="text-gray-400">points</div></div>
      <div class="rounded-xl bg-gray-50 p-2"><div class="font-bold"><?= (int)$m['lessons_done'] ?></div><div class="text-gray-400">lessons</div></div>
      <div class="rounded-xl bg-gray-50 p-2"><div class="font-bold"><?= $m['last_assessment'] ? '✅' : '—' ?></div><div class="text-gray-400">assessed</div></div>
    </div>
    <?php if ($m['career_interests']): ?><p class="text-xs text-gray-500 mt-3"><strong>Interests:</strong> <?= e($m['career_interests']) ?></p><?php endif; ?>
    <?php if ($isMinor): ?><p class="text-[10px] text-yellow-700 mt-2">Minor: keep all communication on-platform, session-based and professional.</p><?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$mentees): ?><p class="text-gray-400 col-span-full">No mentees assigned yet. The programme team assigns mentees.</p><?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
