<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Announcements';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $title = trim($_POST['title'] ?? '');
    $body  = trim($_POST['body'] ?? '');
    $aud   = in_array($_POST['audience'] ?? '', ['all','students','mentors','parents'], true) ? $_POST['audience'] : 'all';
    if ($title && $body) {
        db()->prepare('INSERT INTO announcements (title, body, audience, created_by) VALUES (?,?,?,?)')
           ->execute([$title, $body, $aud, $user['id']]);
        // Fan out in-app notifications to the target audience
        $roleMap = ['students' => 'student', 'mentors' => 'mentor', 'parents' => 'parent'];
        if (isset($roleMap[$aud])) {
            $stmt = db()->prepare("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name=? AND u.status='active'");
            $stmt->execute([$roleMap[$aud]]);
        } else {
            $stmt = db()->query("SELECT id FROM users WHERE status='active'");
        }
        foreach ($stmt->fetchAll() as $u) create_notification((int)$u['id'], $title, $body, 'announcement');
        log_audit('announcement_sent', 'announcements', db()->lastInsertId());
        flash('Announcement published.');
    } else {
        flash('Title and message are required.', 'error');
    }
    redirect('admin/announcements.php');
}

$announcements = db()->query('SELECT a.*, u.first_name, u.last_name FROM announcements a LEFT JOIN users u ON u.id=a.created_by ORDER BY a.created_at DESC LIMIT 50')->fetchAll();
include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="grid lg:grid-cols-3 gap-5 items-start">
  <form method="post" class="card p-6 space-y-4">
    <?= csrf_field() ?>
    <h3 class="font-bold">New announcement</h3>
    <div><label for="title" class="label">Title *</label><input id="title" class="input" name="title" required maxlength="190"></div>
    <div><label for="body" class="label">Message *</label><textarea id="body" class="input" name="body" rows="4" required maxlength="2000"></textarea></div>
    <div><label for="audience" class="label">Audience</label>
      <select id="audience" class="input" name="audience">
        <option value="all">Everyone</option><option value="students">Students</option>
        <option value="mentors">Mentors</option><option value="parents">Parents</option>
      </select></div>
    <button class="btn-primary w-full">Publish announcement</button>
  </form>

  <div class="lg:col-span-2 space-y-4">
    <?php foreach ($announcements as $a): ?>
    <div class="card p-5">
      <div class="flex items-center justify-between">
        <h3 class="font-bold text-sm"><?= e($a['title']) ?></h3>
        <span class="text-xs text-gray-400"><?= e(ucfirst($a['audience'])) ?> · <?= e(time_ago($a['created_at'])) ?></span>
      </div>
      <p class="text-sm text-gray-600 mt-2"><?= nl2br(e($a['body'])) ?></p>
      <p class="text-xs text-gray-400 mt-2">— <?= e(trim(($a['first_name'] ?? '') . ' ' . ($a['last_name'] ?? '')) ?: 'YCBN') ?></p>
    </div>
    <?php endforeach; ?>
    <?php if (!$announcements): ?><div class="card p-8 text-center text-gray-400">No announcements yet.</div><?php endif; ?>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
