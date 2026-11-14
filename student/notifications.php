<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_login();
$pageTitle = 'Notifications';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (isset($_POST['mark_all'])) {
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);
        flash('All notifications marked as read.');
    } elseif (isset($_POST['mark_one'])) {
        db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')->execute([(int)$_POST['mark_one'], $user['id']]);
    }
    redirect('student/notifications.php');
}

$stmt = db()->prepare('SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 100');
$stmt->execute([$user['id']]);
$notifications = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card">
  <div class="p-5 flex items-center justify-between border-b border-gray-100">
    <h2 class="font-bold">Notifications</h2>
    <form method="post"><?= csrf_field() ?><button name="mark_all" value="1" class="btn-ghost text-xs">Mark all as read</button></form>
  </div>
  <div class="divide-y divide-gray-50">
    <?php foreach ($notifications as $n): ?>
    <div class="p-4 flex gap-3 <?= $n['is_read'] ? '' : 'bg-brand-50/50' ?>">
      <span class="text-xl shrink-0"><?= match ($n['type']) { 'payment' => '💰', 'event' => '🎪', 'badge' => '🏅', 'registration' => '🎉', 'certificate' => '📜', default => '🔔' } ?></span>
      <div class="flex-1 min-w-0">
        <div class="text-sm font-semibold"><?= e($n['title']) ?></div>
        <?php if ($n['message']): ?><div class="text-xs text-gray-500 mt-0.5"><?= nl2br(e($n['message'])) ?></div><?php endif; ?>
        <div class="text-[10px] text-gray-400 mt-1"><?= e(time_ago($n['created_at'])) ?></div>
      </div>
      <?php if (!$n['is_read']): ?>
      <form method="post"><?= csrf_field() ?><button name="mark_one" value="<?= (int)$n['id'] ?>" class="text-xs text-brand-700 font-semibold shrink-0">Mark read</button></form>
      <?php endif; ?>
      <?php if ($n['link']): ?><a href="<?= e(stored_url($n['link'])) ?>" class="text-xs text-brand-700 font-semibold shrink-0 self-center">Open →</a><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if (!$notifications): ?><p class="p-8 text-center text-gray-400 text-sm">No notifications yet.</p><?php endif; ?>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
