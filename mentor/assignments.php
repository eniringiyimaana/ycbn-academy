<?php
// Mentors can view & grade submissions from their assigned mentees.
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('mentor');
$stmt = db()->prepare('SELECT * FROM mentors WHERE user_id = ?');
$stmt->execute([$user['id']]);
$mentor = $stmt->fetch();
$pageTitle = 'Mentee Submissions';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'grade') {
        $subId = (int)$_POST['submission_id'];
        // ensure this submission belongs to one of the mentor's mentees
        $stmt = db()->prepare('SELECT s.* FROM assignment_submissions s
                               JOIN mentorship_members mm ON mm.student_id = s.student_id AND mm.mentor_id = ?
                               WHERE s.id = ?');
        $stmt->execute([$mentor['id'], $subId]);
        if ($sub = $stmt->fetch()) {
            $score = max(0, (int)($_POST['score'] ?? 0));
            db()->prepare('UPDATE assignment_submissions SET score=?, feedback=?, graded_by=?, graded_at=NOW() WHERE id=?')
               ->execute([$score, trim($_POST['feedback'] ?? ''), $user['id'], $subId]);
            $su = db()->prepare('SELECT user_id FROM students WHERE id=?'); $su->execute([$sub['student_id']]);
            create_notification((int)$su->fetchColumn(), 'Assignment feedback from your mentor', trim($_POST['feedback'] ?? 'Your submission was graded.'), 'assignment', url('student/assignments.php'));
            flash('Feedback saved.');
        }
    }
    redirect('mentor/assignments.php');
}

$subs = db()->prepare("SELECT s.*, a.title, a.max_score, u.first_name, u.last_name
                       FROM assignment_submissions s
                       JOIN assignments a ON a.id = s.assignment_id
                       JOIN mentorship_members mm ON mm.student_id = s.student_id AND mm.mentor_id = ?
                       JOIN students st ON st.id = s.student_id JOIN users u ON u.id = st.user_id
                       ORDER BY s.submitted_at DESC LIMIT 50");
$subs->execute([$mentor['id']]);
$subs = $subs->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<?php if (!$subs): ?><div class="card p-8 text-center text-gray-400">No mentee submissions yet.</div><?php endif; ?>
<div class="space-y-4">
<?php foreach ($subs as $sub): ?>
  <div class="card p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div><span class="font-semibold text-sm"><?= e($sub['first_name'] . ' ' . $sub['last_name']) ?></span>
        <span class="text-xs text-gray-400"> — <?= e($sub['title']) ?></span></div>
      <?php if ($sub['score'] !== null): ?><span class="text-xs font-bold text-brand-700"><?= (int)$sub['score'] ?>/<?= (int)$sub['max_score'] ?></span><?php endif; ?>
    </div>
    <p class="text-sm text-gray-600 mt-2"><?= nl2br(e((string)$sub['body'])) ?></p>
    <?php if ($sub['attachment']): ?><a class="text-brand-700 text-xs font-semibold" href="<?= url($sub['attachment']) ?>" target="_blank">📎 Attachment</a><?php endif; ?>
    <form method="post" class="mt-3 grid sm:grid-cols-4 gap-2 rounded-xl bg-gray-50 p-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="grade"><input type="hidden" name="submission_id" value="<?= (int)$sub['id'] ?>">
      <input class="input !py-1.5 text-xs" type="number" name="score" value="<?= (int)($sub['score'] ?? 0) ?>" min="0" max="<?= (int)$sub['max_score'] ?>" placeholder="Score">
      <input class="input !py-1.5 text-xs sm:col-span-2" name="feedback" value="<?= e($sub['feedback'] ?? '') ?>" placeholder="Feedback…">
      <button class="btn-primary !py-1.5 text-xs">Save</button>
    </form>
  </div>
<?php endforeach; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
