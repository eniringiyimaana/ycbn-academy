<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('mentor');
$stmt = db()->prepare('SELECT * FROM mentors WHERE user_id = ?');
$stmt->execute([$user['id']]);
$mentor = $stmt->fetch();
if (!$mentor) {
    db()->prepare('INSERT INTO mentors (user_id) VALUES (?)')->execute([$user['id']]);
    $stmt->execute([$user['id']]);
    $mentor = $stmt->fetch();
}
$pageTitle = 'Mentor Dashboard';

$mentees = db()->prepare("SELECT s.*, u.first_name, u.last_name FROM mentorship_members mm
                          JOIN students s ON s.id=mm.student_id JOIN users u ON u.id=s.user_id
                          WHERE mm.mentor_id = ?");
$mentees->execute([$mentor['id']]);
$mentees = $mentees->fetchAll();

$sessions = db()->prepare("SELECT * FROM mentor_sessions WHERE mentor_id = ? ORDER BY scheduled_at DESC LIMIT 10");
$sessions->execute([$mentor['id']]);
$sessions = $sessions->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<?php if ($mentor['verification_status'] !== 'verified'): ?>
<div class="mb-5 rounded-2xl border-2 border-yellow-300 bg-yellow-50 p-4 text-sm text-yellow-800">
  ⏳ Your mentor profile is <strong><?= e($mentor['verification_status']) ?></strong>. Complete your <a class="underline font-semibold" href="<?= url('mentor/profile.php') ?>">profile</a>; YCBN verifies all mentors before they can work with students (safeguarding).
</div>
<?php endif; ?>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="card p-5"><div class="text-xs text-gray-400">Assigned mentees</div><div class="text-3xl font-black mt-1"><?= count($mentees) ?></div></div>
  <div class="card p-5"><div class="text-xs text-gray-400">Sessions held</div><div class="text-3xl font-black mt-1"><?= count(array_filter($sessions, fn($s) => $s['status'] === 'completed')) ?></div></div>
  <div class="card p-5"><div class="text-xs text-gray-400">Upcoming sessions</div><div class="text-3xl font-black mt-1"><?= count(array_filter($sessions, fn($s) => $s['status'] === 'scheduled' && strtotime($s['scheduled_at']) > time())) ?></div></div>
  <div class="card p-5"><div class="text-xs text-gray-400">Verification</div><div class="mt-2"><?= status_badge($mentor['verification_status']) ?></div></div>
</div>

<div class="grid lg:grid-cols-2 gap-5 mt-6">
  <div class="card p-5">
    <div class="flex justify-between items-center mb-3"><h3 class="font-bold text-sm">My mentees</h3><a class="text-xs text-brand-700 font-semibold" href="<?= url('mentor/mentees.php') ?>">All</a></div>
    <?php if (!$mentees): ?><p class="text-sm text-gray-400">No mentees assigned yet.</p><?php endif; ?>
    <?php foreach (array_slice($mentees, 0, 6) as $m): ?>
      <div class="flex items-center justify-between py-2 border-b border-gray-50">
        <span class="text-sm font-semibold"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></span>
        <span class="text-xs text-gray-400"><?= number_format((int)$m['points_total']) ?> pts · <?= e(ucfirst($m['academy_level'])) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="card p-5">
    <div class="flex justify-between items-center mb-3"><h3 class="font-bold text-sm">Recent sessions</h3><a class="text-xs text-brand-700 font-semibold" href="<?= url('mentor/sessions.php') ?>">Manage</a></div>
    <?php if (!$sessions): ?><p class="text-sm text-gray-400">No sessions yet. Schedule your first Mentor Thursday session!</p><?php endif; ?>
    <?php foreach (array_slice($sessions, 0, 6) as $s): ?>
      <div class="flex items-center justify-between py-2 border-b border-gray-50">
        <span class="text-sm font-semibold"><?= e($s['title']) ?></span>
        <span class="text-xs text-gray-400"><?= e(date('d M, H:i', strtotime($s['scheduled_at']))) ?> · <?= status_badge($s['status']) ?></span>
      </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
