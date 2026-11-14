<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin', 'mentor');
$pageTitle = 'Assignments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'save' && in_array($user['role_name'], ['super_admin','programme_admin'], true)) {
        $title = trim($_POST['title'] ?? '');
        if ($title) {
            $level = in_array($_POST['level'] ?? '', ['discover','develop','lead','all'], true) ? $_POST['level'] : 'all';
            db()->prepare('INSERT INTO assignments (title, description, instructions, deadline, max_score, course_id, level, status) VALUES (?,?,?,?,?,?,?,\'published\')')
               ->execute([$title, trim($_POST['description'] ?? ''), trim($_POST['instructions'] ?? ''),
                          ($_POST['deadline'] ?? '') ? str_replace('T', ' ', $_POST['deadline']) : null,
                          max(1, (int)($_POST['max_score'] ?? 100)), (int)($_POST['course_id'] ?? 0) ?: null, $level]);
            $students = db()->query("SELECT user_id FROM students WHERE status='active'")->fetchAll();
            foreach ($students as $s) create_notification((int)$s['user_id'], 'New assignment: ' . $title, 'A new assignment is waiting for you.', 'assignment', url('student/assignments.php'));
            flash('Assignment published and students notified.');
        }
    }
    if ($action === 'grade') {
        $subId = (int)$_POST['submission_id'];
        $score = (int)($_POST['score'] ?? 0);
        $feedback = trim($_POST['feedback'] ?? '');
        $stmt = db()->prepare('SELECT s.*, a.max_score, a.title FROM assignment_submissions s JOIN assignments a ON a.id = s.assignment_id WHERE s.id = ?');
        $stmt->execute([$subId]);
        $sub = $stmt->fetch();
        if ($sub) {
            $score = min((int)$sub['max_score'], max(0, $score));
            db()->prepare('UPDATE assignment_submissions SET score=?, feedback=?, graded_by=?, graded_at=NOW() WHERE id=?')
               ->execute([$score, $feedback, $user['id'], $subId]);
            $su = db()->prepare('SELECT user_id FROM students WHERE id=?'); $su->execute([$sub['student_id']]);
            create_notification((int)$su->fetchColumn(), 'Assignment graded: ' . $sub['title'], "Score: {$score}/{$sub['max_score']}." . ($feedback ? ' ' . $feedback : ''), 'assignment', url('student/assignments.php'));
            log_audit('assignment_graded', 'assignment_submissions', $subId);
            flash('Submission graded.');
        }
    }
    redirect('admin/assignments.php' . (isset($_POST['assignment_filter']) ? '?id=' . (int)$_POST['assignment_filter'] : ''));
}

$assignments = db()->query("SELECT a.*, c.title AS course_title,
    (SELECT COUNT(*) FROM assignment_submissions s WHERE s.assignment_id=a.id) AS submissions
    FROM assignments a LEFT JOIN courses c ON c.id=a.course_id ORDER BY a.created_at DESC LIMIT 50")->fetchAll();
$courses = db()->query('SELECT id, title FROM courses ORDER BY title')->fetchAll();

$viewId = (int)($_GET['id'] ?? 0);
$subs = [];
if ($viewId) {
    $stmt = db()->prepare("SELECT s.*, u.first_name, u.last_name, a.max_score FROM assignment_submissions s
                           JOIN students st ON st.id=s.student_id JOIN users u ON u.id=st.user_id
                           JOIN assignments a ON a.id=s.assignment_id WHERE s.assignment_id=? ORDER BY s.submitted_at DESC");
    $stmt->execute([$viewId]);
    $subs = $stmt->fetchAll();
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<?php if (in_array($user['role_name'], ['super_admin','programme_admin'], true)): ?>
<div class="mb-5"><button class="btn-primary" data-modal-open="newAssignmentModal">＋ New assignment</button></div>
<?php endif; ?>

<div class="grid lg:grid-cols-2 gap-5 items-start">
  <div class="card overflow-x-auto">
    <table class="table-app">
      <thead><tr><th>Assignment</th><th>Deadline</th><th>Max</th><th>Subs</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($assignments as $a): ?>
        <tr class="<?= $viewId === (int)$a['id'] ? 'bg-brand-50/50' : '' ?>">
          <td class="font-semibold text-sm"><?= e($a['title']) ?><div class="text-xs text-gray-400"><?= e($a['course_title'] ?? '') ?></div></td>
          <td class="text-xs"><?= $a['deadline'] ? e(date('d M Y', strtotime($a['deadline']))) : '—' ?></td>
          <td><?= (int)$a['max_score'] ?></td>
          <td><?= (int)$a['submissions'] ?></td>
          <td><a href="<?= url('admin/assignments.php?id=' . (int)$a['id']) ?>" class="text-brand-700 text-xs font-semibold">Grade</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$assignments): ?><tr><td colspan="5" class="text-center text-gray-400 py-6">No assignments yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card p-5">
    <h3 class="font-bold text-sm"><?= $viewId ? 'Submissions — grade' : 'Select an assignment to grade submissions' ?></h3>
    <?php foreach ($subs as $sub): ?>
    <div class="rounded-2xl border border-gray-100 p-4 mt-3">
      <div class="flex items-center justify-between">
        <div class="font-semibold text-sm"><?= e($sub['first_name'] . ' ' . $sub['last_name']) ?></div>
        <?php if ($sub['score'] !== null): ?><span class="text-xs font-bold text-brand-700"><?= (int)$sub['score'] ?>/<?= (int)$sub['max_score'] ?></span><?php endif; ?>
      </div>
      <p class="text-sm text-gray-600 mt-2"><?= nl2br(e((string)$sub['body'])) ?></p>
      <?php if ($sub['link']): ?><a class="text-brand-700 text-xs font-semibold" href="<?= e($sub['link']) ?>" target="_blank" rel="noopener">🔗 Link</a><?php endif; ?>
      <?php if ($sub['attachment']): ?><a class="text-brand-700 text-xs font-semibold ml-2" href="<?= url($sub['attachment']) ?>" target="_blank">📎 Attachment</a><?php endif; ?>
      <form method="post" class="mt-3 grid grid-cols-3 gap-2 rounded-xl bg-gray-50 p-3">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="grade">
        <input type="hidden" name="submission_id" value="<?= (int)$sub['id'] ?>">
        <input type="hidden" name="assignment_filter" value="<?= $viewId ?>">
        <input class="input !py-1.5 text-xs" type="number" name="score" value="<?= (int)($sub['score'] ?? 0) ?>" min="0" max="<?= (int)$sub['max_score'] ?>" placeholder="Score">
        <input class="input !py-1.5 text-xs col-span-2" name="feedback" value="<?= e($sub['feedback'] ?? '') ?>" placeholder="Feedback…" maxlength="500">
        <button class="btn-primary !py-1.5 text-xs col-span-3">Save grade</button>
      </form>
    </div>
    <?php endforeach; ?>
    <?php if ($viewId && !$subs): ?><p class="text-sm text-gray-400 mt-3">No submissions yet.</p><?php endif; ?>
  </div>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newAssignmentModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-lg max-h-[90vh] overflow-y-auto">
    <h3 class="font-bold">New assignment</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save">
      <div><label for="title" class="label">Title *</label><input id="title" class="input" name="title" required maxlength="190"></div>
      <div><label for="description" class="label">Description</label><textarea id="description" class="input" name="description" rows="2"></textarea></div>
      <div><label for="instructions" class="label">Instructions</label><textarea id="instructions" class="input" name="instructions" rows="3"></textarea></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label for="deadline" class="label">Deadline</label><input id="deadline" class="input" type="datetime-local" name="deadline"></div>
        <div><label for="max_score" class="label">Max score</label><input id="max_score" class="input" type="number" name="max_score" value="100" min="1"></div>
        <div><label for="course_id" class="label">Course</label>
          <select id="course_id" class="input" name="course_id"><option value="">—</option>
            <?php foreach ($courses as $c): ?><option value="<?= (int)$c['id'] ?>"><?= e($c['title']) ?></option><?php endforeach; ?></select></div>
        <div><label for="level" class="label">Level</label>
          <select id="level" class="input" name="level"><option value="all">All</option><option value="discover">Discover</option><option value="develop">Develop</option><option value="lead">Lead</option></select></div>
      </div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Publish</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
