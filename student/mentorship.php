<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$sid     = (int)$student['id'];
$pageTitle = 'Mentorship';
$blocked = minor_without_consent($student);

$mentor = null; $sessions = [];
if (!$blocked) {
    $stmt = db()->prepare("SELECT m.*, u.first_name, u.last_name, cc.name AS category
                           FROM mentorship_members mm
                           JOIN mentors m ON m.id = mm.mentor_id
                           JOIN users u ON u.id = m.user_id
                           LEFT JOIN career_categories cc ON cc.id = m.career_category_id
                           WHERE mm.student_id = ? LIMIT 1");
    $stmt->execute([$sid]);
    $mentor = $stmt->fetch() ?: null;
    if ($mentor) {
        $stmt = db()->prepare("SELECT ms.*, (SELECT status FROM session_attendance sa WHERE sa.session_id = ms.id AND sa.student_id = ?) AS my_attendance
                               FROM mentor_sessions ms WHERE ms.mentor_id = ? ORDER BY ms.scheduled_at DESC LIMIT 10");
        $stmt->execute([$sid, $mentor['id']]);
        $sessions = $stmt->fetchAll();
    }
}
include dirname(__DIR__) . '/includes/app_header.php';
?>

<?php if ($blocked): ?>
<div class="card p-8 text-center max-w-xl mx-auto">
  <div class="text-5xl">🛡️</div>
  <h2 class="font-bold text-lg mt-3">Mentorship is locked for now</h2>
  <p class="text-sm text-gray-500 mt-2">Because you are under 18, mentorship sessions become available after your parent/guardian approves consent. This protects you — it is part of YCBN's safeguarding policy.</p>
  <p class="text-sm mt-3">Your guardian can register and approve consent here:</p>
  <a href="<?= url('register-parent.php') ?>" class="btn-primary mt-3">Parent / Guardian registration</a>
</div>
<?php elseif (!$mentor): ?>
<div class="card p-8 text-center max-w-xl mx-auto">
  <div class="text-5xl">🧑‍🏫</div>
  <h2 class="font-bold text-lg mt-3">No mentor assigned yet</h2>
  <p class="text-sm text-gray-500 mt-2">Mentors are assigned to Academy Members and above. Upgrade your plan or wait for the programme team to match you.</p>
  <a href="<?= url('student/membership.php') ?>" class="btn-primary mt-4">View membership plans</a>
</div>
<?php else: ?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="card p-6 text-center">
    <span class="inline-flex w-16 h-16 rounded-full bg-brand-100 text-brand-700 font-black items-center justify-center text-xl">
      <?= e(strtoupper(substr($mentor['first_name'],0,1).substr($mentor['last_name'],0,1))) ?>
    </span>
    <h2 class="font-bold mt-3"><?= e($mentor['first_name'] . ' ' . $mentor['last_name']) ?></h2>
    <p class="text-xs text-gray-500"><?= e($mentor['profession'] ?? '') ?><?= $mentor['organisation'] ? ' · ' . e($mentor['organisation']) : '' ?></p>
    <?php if ($mentor['category']): ?><span class="inline-block mt-2 text-xs px-2 py-1 rounded-full bg-brand-50 text-brand-700 font-semibold"><?= e($mentor['category']) ?></span><?php endif; ?>
    <p class="text-sm text-gray-600 mt-4 text-left"><?= e($mentor['biography'] ?? '') ?></p>
    <p class="text-xs text-gray-400 mt-3">🗓 Availability: <?= e($mentor['availability'] ?? 'By arrangement') ?></p>
    <p class="text-[11px] text-gray-400 mt-4">🛡️ Sessions are scheduled and supervised through the platform. Personal contact details are never shared.</p>
  </div>

  <div class="lg:col-span-2 space-y-4">
    <h3 class="font-bold text-sm">Sessions</h3>
    <?php if (!$sessions): ?><div class="card p-6 text-gray-400 text-sm">No sessions scheduled yet. Check back after Thursday.</div><?php endif; ?>
    <?php foreach ($sessions as $s): $upcoming = strtotime($s['scheduled_at']) > time() && $s['status'] === 'scheduled'; ?>
    <div class="card p-5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <h4 class="font-semibold text-sm"><?= e($s['title']) ?></h4>
        <?= status_badge($s['status']) ?>
      </div>
      <p class="text-xs text-gray-400 mt-1">📅 <?= e(date('D, d M Y · H:i', strtotime($s['scheduled_at']))) ?> · <?= (int)$s['duration_minutes'] ?> min</p>
      <?php if ($s['my_attendance']): ?><p class="text-xs mt-1 text-gray-500">Your attendance: <?= e(ucfirst($s['my_attendance'])) ?></p><?php endif; ?>
      <?php if ($upcoming && $s['meeting_url']): ?>
        <a href="<?= e($s['meeting_url']) ?>" target="_blank" rel="noopener" class="btn-primary mt-3 text-xs">🔗 Join session</a>
      <?php endif; ?>
      <?php if ($s['status'] === 'completed' && $s['follow_up']): ?>
        <div class="mt-3 rounded-xl bg-brand-50 p-3 text-xs text-gray-600"><strong>Follow-up activity:</strong> <?= nl2br(e($s['follow_up'])) ?></div>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
