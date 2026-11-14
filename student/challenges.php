<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$sid     = (int)$student['id'];
$pageTitle = 'Leadership Challenges';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $challengeId = (int)($_POST['challenge_id'] ?? 0);
    $stmt = db()->prepare("SELECT * FROM leadership_challenges WHERE id = ? AND status = 'open'");
    $stmt->execute([$challengeId]);
    $ch = $stmt->fetch();
    if (!$ch) { flash('Challenge not available.', 'error'); redirect('student/challenges.php'); }

    // already submitted?
    $chk = db()->prepare('SELECT id FROM challenge_submissions WHERE challenge_id = ? AND student_id = ?');
    $chk->execute([$challengeId, $sid]);
    if ($chk->fetchColumn()) { flash('You have already submitted this challenge.', 'error'); redirect('student/challenges.php'); }

    try {
        $body = trim($_POST['body'] ?? '');
        $link = trim($_POST['link'] ?? '');
        $evidence = handle_upload('evidence', ['pdf','jpg','jpeg','png','doc','docx'], 5 * 1048576, 'challenges');
        if ($ch->submission_type === 'text' && $body === '') throw new RuntimeException('Please write your response.');
        if ($ch->submission_type === 'file' && !$evidence) throw new RuntimeException('Please upload your evidence file.');
        if ($ch->submission_type === 'link' && !filter_var($link, FILTER_VALIDATE_URL)) throw new RuntimeException('Please provide a valid link.');
        if ($ch->submission_type === 'any' && $body === '' && !$evidence && $link === '') throw new RuntimeException('Please provide a response, file or link.');

        db()->prepare('INSERT INTO challenge_submissions (challenge_id, student_id, body, evidence, link) VALUES (?,?,?,?,?)')
           ->execute([$challengeId, $sid, $body ?: null, $evidence, $link ?: null]);
        log_audit('challenge_submitted', 'leadership_challenges', $challengeId);
        flash('Challenge submitted! An admin will review it and award points.');
    } catch (RuntimeException $ex) {
        flash($ex->getMessage(), 'error');
    }
    redirect('student/challenges.php');
}

$stmt = db()->prepare("SELECT c.*,
    (SELECT status FROM challenge_submissions s WHERE s.challenge_id = c.id AND s.student_id = ?) AS my_status,
    (SELECT points_awarded FROM challenge_submissions s WHERE s.challenge_id = c.id AND s.student_id = ?) AS my_points,
    (SELECT feedback FROM challenge_submissions s WHERE s.challenge_id = c.id AND s.student_id = ?) AS my_feedback
    FROM leadership_challenges c WHERE c.status IN ('open','closed') ORDER BY c.status = 'open' DESC, c.end_date DESC");
$stmt->execute([$sid, $sid, $sid]);
$challenges = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="space-y-5">
<?php foreach ($challenges as $c): $open = $c['status'] === 'open'; $submitted = !empty($c['my_status']); ?>
  <div class="card p-6" id="challenge-<?= (int)$c['id'] ?>">
    <div class="flex flex-wrap items-center gap-2 justify-between">
      <div class="flex items-center gap-2">
        <span class="text-2xl">🏆</span>
        <h2 class="font-bold"><?= e($c['title']) ?></h2>
      </div>
      <div class="flex items-center gap-2">
        <span class="text-xs px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 font-semibold"><?= (int)$c['points'] ?> pts</span>
        <?= status_badge($c['status']) ?>
        <?php if ($submitted): ?><?= status_badge($c['my_status']) ?><?php endif; ?>
      </div>
    </div>
    <p class="text-sm text-gray-600 mt-3"><?= nl2br(e((string)$c['description'])) ?></p>
    <?php if ($c['start_date'] || $c['end_date']): ?>
      <p class="text-xs text-gray-400 mt-2">📅 <?= e($c['start_date'] ?? '') ?> → <?= e($c['end_date'] ?? '') ?></p>
    <?php endif; ?>

    <?php if ($submitted): ?>
      <div class="mt-4 rounded-xl bg-green-50 border border-green-200 p-4 text-sm">
        <p class="font-semibold text-green-700">✓ Submitted — <?= e(ucfirst($c['my_status'])) ?><?= $c['my_points'] ? ' · ' . (int)$c['my_points'] . ' points awarded' : '' ?></p>
        <?php if ($c['my_feedback']): ?><p class="mt-1 text-gray-600"><strong>Feedback:</strong> <?= e($c['my_feedback']) ?></p><?php endif; ?>
      </div>
    <?php elseif ($open): ?>
      <details class="mt-4">
        <summary class="btn-primary cursor-pointer list-none inline-flex">Accept challenge</summary>
        <form method="post" enctype="multipart/form-data" class="mt-4 space-y-4 rounded-2xl bg-gray-50 p-5">
          <?= csrf_field() ?>
          <input type="hidden" name="challenge_id" value="<?= (int)$c['id'] ?>">
          <div class="text-sm text-gray-600"><strong>Instructions</strong><br><?= nl2br(e((string)$c['instructions'])) ?></div>
          <?php if (in_array($c['submission_type'], ['text','any'], true)): ?>
            <div><label for="body" class="label">Your response</label><textarea id="body" class="input" name="body" rows="4" maxlength="5000"></textarea></div>
          <?php endif; ?>
          <?php if (in_array($c['submission_type'], ['file','any'], true)): ?>
            <div><label for="evidence" class="label">Evidence file (PDF/image/doc, max 5MB)</label><input id="evidence" class="input !py-2" type="file" name="evidence" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx"></div>
          <?php endif; ?>
          <?php if (in_array($c['submission_type'], ['link','any'], true)): ?>
            <div><label for="link" class="label">Link (optional)</label><input id="link" class="input" type="url" name="link" placeholder="https://…"></div>
          <?php endif; ?>
          <button class="btn-primary">Submit challenge</button>
        </form>
      </details>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$challenges): ?><div class="card p-8 text-center text-gray-400">No challenges published yet. Check back on Wednesday!</div><?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
