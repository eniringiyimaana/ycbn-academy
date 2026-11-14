<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$sid     = (int)$student['id'];
$pageTitle = 'Assignments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $aid = (int)($_POST['assignment_id'] ?? 0);
    $stmt = db()->prepare("SELECT * FROM assignments WHERE id = ? AND status='published'");
    $stmt->execute([$aid]);
    $a = $stmt->fetch();
    if (!$a) { flash('Assignment not available.', 'error'); redirect('student/assignments.php'); }

    $chk = db()->prepare('SELECT id FROM assignment_submissions WHERE assignment_id = ? AND student_id = ?');
    $chk->execute([$aid, $sid]);
    if ($chk->fetchColumn()) { flash('You already submitted this assignment.', 'error'); redirect('student/assignments.php'); }

    try {
        $body = trim($_POST['body'] ?? '');
        $link = trim($_POST['link'] ?? '');
        $file = handle_upload('attachment', ['pdf','jpg','jpeg','png','doc','docx'], 5 * 1048576, 'assignments');
        if ($body === '' && !$file && $link === '') throw new RuntimeException('Please submit text, a file or a link.');
        if ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL)) throw new RuntimeException('The link is not valid.');
        db()->prepare('INSERT INTO assignment_submissions (assignment_id, student_id, body, attachment, link) VALUES (?,?,?,?,?)')
           ->execute([$aid, $sid, $body ?: null, $file, $link ?: null]);
        award_points($sid, (int)setting('points_assignment', '5'), 'Submitted assignment: ' . $a['title'], 'assignment', $aid);
        log_audit('assignment_submitted', 'assignments', $aid);
        flash('Assignment submitted!');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('student/assignments.php');
}

$stmt = db()->prepare("SELECT a.*,
    (SELECT s.score FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.student_id = ?) AS my_score,
    (SELECT s.feedback FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.student_id = ?) AS my_feedback,
    (SELECT s.submitted_at FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.student_id = ?) AS my_submitted
    FROM assignments a WHERE a.status = 'published' AND (a.level = 'all' OR a.level = ?)
    ORDER BY (my_submitted IS NOT NULL), a.deadline IS NULL, a.deadline ASC");
$stmt->execute([$sid, $sid, $sid, $student['academy_level']]);
$assignments = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="space-y-5">
<?php foreach ($assignments as $a):
  $submitted = !empty($a['my_submitted']);
  $overdue = $a['deadline'] && strtotime($a['deadline']) < time() && !$submitted; ?>
  <div class="card p-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-bold"><?= e($a['title']) ?></h2>
      <div class="flex items-center gap-2">
        <?php if ($a['deadline']): ?><span class="text-xs <?= $overdue ? 'text-red-500 font-semibold' : 'text-gray-400' ?>">⏳ <?= e(date('d M Y, H:i', strtotime($a['deadline']))) ?></span><?php endif; ?>
        <?php if ($submitted): ?>
          <span class="text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-700 font-semibold">Submitted</span>
          <?php if ($a['my_score'] !== null): ?><span class="text-xs px-2 py-0.5 rounded-full bg-brand-100 text-brand-700 font-bold"><?= (int)$a['my_score'] ?>/<?= (int)$a['max_score'] ?></span><?php endif; ?>
        <?php elseif ($overdue): ?><span class="text-xs px-2 py-0.5 rounded-full bg-red-100 text-red-600 font-semibold">Overdue</span><?php endif; ?>
      </div>
    </div>
    <p class="text-sm text-gray-600 mt-2"><?= nl2br(e((string)$a['description'])) ?></p>
    <p class="text-sm text-gray-500 mt-1"><strong>Instructions:</strong> <?= nl2br(e((string)$a['instructions'])) ?></p>

    <?php if ($submitted): ?>
      <?php if ($a['my_feedback']): ?>
      <div class="mt-4 rounded-xl bg-brand-50 border border-brand-100 p-4 text-sm"><strong>Feedback:</strong> <?= nl2br(e($a['my_feedback'])) ?></div>
      <?php endif; ?>
    <?php else: ?>
      <details class="mt-4">
        <summary class="btn-primary cursor-pointer list-none inline-flex">Submit assignment</summary>
        <form method="post" enctype="multipart/form-data" class="mt-4 space-y-4 rounded-2xl bg-gray-50 p-5">
          <?= csrf_field() ?>
          <input type="hidden" name="assignment_id" value="<?= (int)$a['id'] ?>">
          <div><label for="body" class="label">Text response</label><textarea id="body" class="input" name="body" rows="4" maxlength="8000"></textarea></div>
          <div><label for="attachment" class="label">Upload document (max 5MB)</label><input id="attachment" class="input !py-2" type="file" name="attachment" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"></div>
          <div><label for="link" class="label">Or a link</label><input id="link" class="input" type="url" name="link" placeholder="https://…"></div>
          <button class="btn-primary">Submit</button>
        </form>
      </details>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$assignments): ?><div class="card p-8 text-center text-gray-400">No assignments for your level right now.</div><?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
