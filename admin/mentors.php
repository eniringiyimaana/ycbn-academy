<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Mentors';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'verify' || $action === 'reject') {
        $mid = (int)$_POST['mentor_id'];
        $status = $action === 'verify' ? 'verified' : 'rejected';
        db()->prepare('UPDATE mentors SET verification_status = ? WHERE id = ?')->execute([$status, $mid]);
        $mu = db()->prepare('SELECT user_id FROM mentors WHERE id = ?'); $mu->execute([$mid]);
        create_notification((int)$mu->fetchColumn(), 'Mentor ' . $status,
            $status === 'verified' ? 'Your mentor profile has been verified. You can now host sessions.' : 'Your mentor profile was not approved. Contact the programme team.',
            'mentor', url('mentor/'));
        log_audit('mentor_' . $status, 'mentors', $mid);
        flash('Mentor ' . $status . '.');
    }
    if ($action === 'assign') {
        $mid = (int)$_POST['mentor_id']; $sid = (int)$_POST['student_id'];
        db()->prepare('INSERT IGNORE INTO mentorship_members (mentor_id, student_id) VALUES (?,?)')->execute([$mid, $sid]);
        $su = db()->prepare('SELECT user_id FROM students WHERE id=?'); $su->execute([$sid]);
        create_notification((int)$su->fetchColumn(), 'Mentor assigned 🎉', 'A mentor has been assigned to you. Check your Mentorship page!', 'mentor', url('student/mentorship.php'));
        log_audit('mentee_assigned', 'mentors', $mid);
        flash('Mentee assigned.');
    }
    redirect('admin/mentors.php');
}

$mentors = db()->query(
    "SELECT m.*, u.first_name, u.last_name, u.email, cc.name AS category,
            (SELECT COUNT(*) FROM mentorship_members mm WHERE mm.mentor_id = m.id) AS mentees
     FROM mentors m JOIN users u ON u.id = m.user_id
     LEFT JOIN career_categories cc ON cc.id = m.career_category_id ORDER BY m.created_at DESC"
)->fetchAll();
$students = db()->query("SELECT s.id, u.first_name, u.last_name FROM students s JOIN users u ON u.id=s.user_id WHERE s.status='active' ORDER BY u.first_name")->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
<?php foreach ($mentors as $m): ?>
  <div class="card p-6">
    <div class="flex items-center gap-3">
      <span class="w-12 h-12 rounded-full bg-brand-100 text-brand-700 font-bold flex items-center justify-center"><?= e(strtoupper(substr($m['first_name'],0,1).substr($m['last_name'],0,1))) ?></span>
      <div><div class="font-bold text-sm"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></div>
        <div class="text-xs text-gray-400"><?= e($m['profession'] ?? '') ?></div></div>
    </div>
    <div class="mt-3 flex items-center gap-2"><?= status_badge($m['verification_status']) ?>
      <span class="text-xs text-gray-400"><?= (int)$m['mentees'] ?> mentee(s)</span></div>
    <p class="text-xs text-gray-500 mt-2 line-clamp-2"><?= e($m['biography'] ?? '') ?></p>
    <div class="mt-4 flex flex-wrap gap-2">
      <?php if ($m['verification_status'] === 'pending'): ?>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="mentor_id" value="<?= (int)$m['id'] ?>">
          <button name="action" value="verify" class="btn-primary !px-3 !py-1.5 text-xs">Verify</button></form>
        <form method="post"><?= csrf_field() ?><input type="hidden" name="mentor_id" value="<?= (int)$m['id'] ?>">
          <button name="action" value="reject" class="btn-ghost !px-3 !py-1.5 text-xs text-red-500" data-confirm="Reject this mentor?">Reject</button></form>
      <?php endif; ?>
      <?php if ($m['verification_status'] === 'verified'): ?>
      <form method="post" class="flex gap-2 flex-1">
        <?= csrf_field() ?><input type="hidden" name="mentor_id" value="<?= (int)$m['id'] ?>">
        <select class="input !py-1.5 text-xs flex-1" name="student_id" required>
          <option value="">Assign mentee…</option>
          <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></option><?php endforeach; ?>
        </select>
        <button name="action" value="assign" class="btn-outline !px-3 !py-1.5 text-xs">Assign</button>
      </form>
      <?php endif; ?>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$mentors): ?><p class="text-gray-400 col-span-full">No mentors registered yet. Mentor accounts are created from the Users page (role: Mentor), then complete their profile.</p><?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
