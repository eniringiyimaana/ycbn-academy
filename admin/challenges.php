<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Leadership Challenges';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int)($_POST['challenge_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        if (!$title) { flash('Title required.', 'error'); redirect('admin/challenges.php'); }
        $level = in_array($_POST['level'] ?? '', ['discover','develop','lead','all'], true) ? $_POST['level'] : 'all';
        $stype = in_array($_POST['submission_type'] ?? '', ['text','file','link','any'], true) ? $_POST['submission_type'] : 'any';
        $data = [$title, trim($_POST['description'] ?? ''), trim($_POST['instructions'] ?? ''),
                 ($_POST['start_date'] ?? '') ?: null, ($_POST['end_date'] ?? '') ?: null,
                 $level, max(0, (int)($_POST['points'] ?? 50)), $stype,
                 in_array($_POST['status'] ?? '', ['draft','open','closed'], true) ? $_POST['status'] : 'open'];
        if ($id) {
            db()->prepare('UPDATE leadership_challenges SET title=?, description=?, instructions=?, start_date=?, end_date=?, level=?, points=?, submission_type=?, status=? WHERE id=?')
               ->execute([...$data, $id]);
        } else {
            db()->prepare('INSERT INTO leadership_challenges (title, description, instructions, start_date, end_date, level, points, submission_type, status) VALUES (?,?,?,?,?,?,?,?,?)')
               ->execute($data);
            $students = db()->query("SELECT user_id FROM students WHERE status='active'")->fetchAll();
            foreach ($students as $s) create_notification((int)$s['user_id'], 'New challenge: ' . $title, 'A new leadership challenge is open!', 'challenge', url('student/challenges.php'));
        }
        flash('Challenge saved.');
    }
    // Review a submission: award points, feedback, winner
    if ($action === 'review') {
        $subId = (int)$_POST['submission_id'];
        $status = in_array($_POST['review_status'] ?? '', ['reviewed','approved','rejected'], true) ? $_POST['review_status'] : 'reviewed';
        $points = max(0, (int)($_POST['points_awarded'] ?? 0));
        $feedback = trim($_POST['feedback'] ?? '');
        $isWinner = !empty($_POST['is_winner']) ? 1 : 0;

        $stmt = db()->prepare('SELECT cs.*, lc.title, lc.points AS max_points FROM challenge_submissions cs JOIN leadership_challenges lc ON lc.id = cs.challenge_id WHERE cs.id = ?');
        $stmt->execute([$subId]);
        $sub = $stmt->fetch();
        if ($sub) {
            $alreadyAwarded = (int)$sub['points_awarded'];
            db()->prepare('UPDATE challenge_submissions SET status=?, points_awarded=?, feedback=?, is_winner=?, reviewed_by=?, reviewed_at=NOW() WHERE id=?')
               ->execute([$status, $points, $feedback, $isWinner, $user['id'], $subId]);
            $delta = $points - $alreadyAwarded;
            if ($delta !== 0) award_points((int)$sub['student_id'], $delta, 'Challenge: ' . $sub['title'], 'challenge', (int)$sub['challenge_id']);
            if ($isWinner || $status === 'approved') award_badge((int)$sub['student_id'], 'challenge_champion');
            $su = db()->prepare('SELECT user_id FROM students WHERE id=?'); $su->execute([$sub['student_id']]);
            create_notification((int)$su->fetchColumn(), 'Challenge reviewed: ' . $sub['title'],
                "Your submission was {$status}." . ($points ? " +{$points} points." : '') . ($feedback ? ' Feedback: ' . $feedback : ''),
                'challenge', url('student/challenges.php'));
            log_audit('challenge_reviewed', 'challenge_submissions', $subId);
            flash('Submission reviewed.');
        }
    }
    redirect('admin/challenges.php' . (isset($_POST['challenge_filter']) ? '?id=' . (int)$_POST['challenge_filter'] : ''));
}

$challenges = db()->query("SELECT c.*, (SELECT COUNT(*) FROM challenge_submissions s WHERE s.challenge_id=c.id) AS submissions
                           FROM leadership_challenges c ORDER BY c.created_at DESC LIMIT 50")->fetchAll();

$viewId = (int)($_GET['id'] ?? 0);
$submissions = [];
if ($viewId) {
    $stmt = db()->prepare("SELECT cs.*, u.first_name, u.last_name FROM challenge_submissions cs
                           JOIN students s ON s.id=cs.student_id JOIN users u ON u.id=s.user_id
                           WHERE cs.challenge_id = ? ORDER BY cs.submitted_at DESC");
    $stmt->execute([$viewId]);
    $submissions = $stmt->fetchAll();
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="mb-5"><button class="btn-primary" data-modal-open="newChallengeModal">＋ New challenge</button></div>

<div class="grid lg:grid-cols-2 gap-5 items-start">
  <div class="card overflow-x-auto">
    <table class="table-app">
      <thead><tr><th>Challenge</th><th>Level</th><th>Pts</th><th>Subs</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($challenges as $c): ?>
        <tr class="<?= $viewId === (int)$c['id'] ? 'bg-brand-50/50' : '' ?>">
          <td class="font-semibold text-sm"><?= e($c['title']) ?><div class="text-xs text-gray-400"><?= e($c['start_date'] ?? '') ?> → <?= e($c['end_date'] ?? 'open') ?></div></td>
          <td class="text-xs"><?= e(ucfirst($c['level'])) ?></td>
          <td><?= (int)$c['points'] ?></td>
          <td><?= (int)$c['submissions'] ?></td>
          <td><?= status_badge($c['status']) ?></td>
          <td><a href="<?= url('admin/challenges.php?id=' . (int)$c['id']) ?>" class="text-brand-700 text-xs font-semibold">Review</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$challenges): ?><tr><td colspan="6" class="text-center text-gray-400 py-6">No challenges yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card p-5">
    <h3 class="font-bold text-sm"><?= $viewId ? 'Submissions' : 'Select a challenge to review submissions' ?></h3>
    <?php foreach ($submissions as $sub): ?>
    <div class="rounded-2xl border border-gray-100 p-4 mt-3">
      <div class="flex items-center justify-between">
        <div class="font-semibold text-sm"><?= e($sub['first_name'] . ' ' . $sub['last_name']) ?></div>
        <?= status_badge($sub['status']) ?>
      </div>
      <p class="text-sm text-gray-600 mt-2"><?= nl2br(e((string)$sub['body'])) ?></p>
      <?php if ($sub['link']): ?><a class="text-brand-700 text-xs font-semibold" href="<?= e($sub['link']) ?>" target="_blank" rel="noopener">🔗 Link</a><?php endif; ?>
      <?php if ($sub['evidence']): ?><a class="text-brand-700 text-xs font-semibold ml-2" href="<?= url($sub['evidence']) ?>" target="_blank">📎 Evidence</a><?php endif; ?>
      <p class="text-xs text-gray-400 mt-1"><?= e(time_ago($sub['submitted_at'])) ?> · <?= (int)$sub['points_awarded'] ?> pts awarded</p>

      <form method="post" class="mt-3 grid grid-cols-2 gap-2 rounded-xl bg-gray-50 p-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="review">
        <input type="hidden" name="submission_id" value="<?= (int)$sub['id'] ?>">
        <input type="hidden" name="challenge_filter" value="<?= $viewId ?>">
        <select class="input !py-1.5 text-xs" name="review_status">
          <?php foreach (['approved','reviewed','rejected'] as $st): ?><option value="<?= $st ?>" <?= $sub['status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
        </select>
        <input class="input !py-1.5 text-xs" type="number" name="points_awarded" value="<?= (int)$sub['points_awarded'] ?>" min="0" placeholder="Points">
        <input class="input !py-1.5 text-xs col-span-2" name="feedback" value="<?= e($sub['feedback'] ?? '') ?>" placeholder="Feedback to student…" maxlength="500">
        <label for="is_winner" class="flex items-center gap-2 text-xs col-span-2"><input id="is_winner" type="checkbox" name="is_winner" value="1" <?= $sub['is_winner'] ? 'checked' : '' ?> class="w-4 h-4 accent-brand-600"> 🏆 Mark as winner / recognition</label>
        <button class="btn-primary !py-1.5 text-xs col-span-2">Save review</button>
      </form>
    </div>
    <?php endforeach; ?>
    <?php if ($viewId && !$submissions): ?><p class="text-sm text-gray-400 mt-3">No submissions yet for this challenge.</p><?php endif; ?>
  </div>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newChallengeModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-lg max-h-[90vh] overflow-y-auto">
    <h3 class="font-bold">New challenge</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save">
      <div><label for="title" class="label">Title *</label><input id="title" class="input" name="title" required maxlength="190"></div>
      <div><label for="description" class="label">Description</label><textarea id="description" class="input" name="description" rows="2"></textarea></div>
      <div><label for="instructions" class="label">Instructions</label><textarea id="instructions" class="input" name="instructions" rows="3"></textarea></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label for="start_date" class="label">Start date</label><input id="start_date" class="input" type="date" name="start_date"></div>
        <div><label for="end_date" class="label">End date</label><input id="end_date" class="input" type="date" name="end_date"></div>
        <div><label for="level" class="label">Level</label>
          <select id="level" class="input" name="level"><option value="all">All</option><option value="discover">Discover</option><option value="develop">Develop</option><option value="lead">Lead</option></select></div>
        <div><label for="points" class="label">Points</label><input id="points" class="input" type="number" name="points" value="50" min="0"></div>
        <div><label for="submission_type" class="label">Submission type</label>
          <select id="submission_type" class="input" name="submission_type"><option value="any">Any</option><option value="text">Text</option><option value="file">File</option><option value="link">Link</option></select></div>
        <div><label for="status" class="label">Status</label>
          <select id="status" class="input" name="status"><option value="open">Open</option><option value="draft">Draft</option><option value="closed">Closed</option></select></div>
      </div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Save challenge</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
