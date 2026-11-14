<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('mentor');
$stmt = db()->prepare("SELECT * FROM mentors WHERE user_id = ? AND verification_status = 'verified'");
$stmt->execute([$user['id']]);
$mentor = $stmt->fetch();
$pageTitle = 'Mentorship Sessions';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $mentor) {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'schedule') {
        $title = trim($_POST['title'] ?? '');
        $when  = str_replace('T', ' ', $_POST['scheduled_at'] ?? '');
        if ($title && strtotime($when)) {
            db()->prepare('INSERT INTO mentor_sessions (mentor_id, title, scheduled_at, duration_minutes, meeting_url) VALUES (?,?,?,?,?)')
               ->execute([$mentor['id'], $title, $when, min(180, max(15, (int)($_POST['duration_minutes'] ?? 60))),
                          trim($_POST['meeting_url'] ?? '') ?: null]);
            $sessionId = (int)db()->lastInsertId();
            // Invite all mentees
            $mentees = db()->prepare('SELECT student_id FROM mentorship_members WHERE mentor_id = ?');
            $mentees->execute([$mentor['id']]);
            foreach ($mentees->fetchAll() as $m) {
                db()->prepare('INSERT IGNORE INTO session_attendance (session_id, student_id) VALUES (?,?)')->execute([$sessionId, $m['student_id']]);
                $su = db()->prepare('SELECT user_id FROM students WHERE id=?'); $su->execute([$m['student_id']]);
                create_notification((int)$su->fetchColumn(), 'Mentor session scheduled',
                    '"' . $title . '" on ' . date('D d M, H:i', strtotime($when)) . '.', 'mentor', url('student/mentorship.php'));
            }
            flash('Session scheduled and mentees notified.');
        }
    }
    if ($action === 'complete') {
        $sessId = (int)$_POST['session_id'];
        db()->prepare("UPDATE mentor_sessions SET status='completed', notes=?, follow_up=? WHERE id=? AND mentor_id=?")
           ->execute([trim($_POST['notes'] ?? '') ?: null, trim($_POST['follow_up'] ?? '') ?: null, $sessId, $mentor['id']]);
        // attendance + points
        foreach (($_POST['attended'] ?? []) as $studentId) {
            db()->prepare("UPDATE session_attendance SET status='attended' WHERE session_id=? AND student_id=?")->execute([$sessId, (int)$studentId]);
            award_points((int)$studentId, (int)setting('points_mentorship', '10'), 'Mentorship session attendance', 'mentorship', $sessId);
        }
        log_audit('session_completed', 'mentor_sessions', $sessId);
        flash('Session completed with notes saved.');
    }
    if ($action === 'cancel') {
        db()->prepare("UPDATE mentor_sessions SET status='cancelled' WHERE id=? AND mentor_id=?")->execute([(int)$_POST['session_id'], $mentor['id']]);
        flash('Session cancelled.');
    }
    redirect('mentor/sessions.php');
}

if (!$mentor) {
    flash('Your mentor profile must be verified before scheduling sessions.', 'error');
    redirect('mentor/');
}

$stmt = db()->prepare('SELECT * FROM mentor_sessions WHERE mentor_id = ? ORDER BY scheduled_at DESC LIMIT 30');
$stmt->execute([$mentor['id']]);
$sessions = $stmt->fetchAll();

$attendees = [];
foreach ($sessions as $s) {
    $stmt = db()->prepare("SELECT sa.student_id, sa.status, u.first_name, u.last_name FROM session_attendance sa
                           JOIN students st ON st.id=sa.student_id JOIN users u ON u.id=st.user_id WHERE sa.session_id=?");
    $stmt->execute([$s['id']]);
    $attendees[$s['id']] = $stmt->fetchAll();
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="mb-5"><button class="btn-primary" data-modal-open="newSessionModal">＋ Schedule session</button></div>

<div class="space-y-4">
<?php foreach ($sessions as $s): ?>
  <div class="card p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h3 class="font-bold text-sm"><?= e($s['title']) ?></h3>
      <?= status_badge($s['status']) ?>
    </div>
    <p class="text-xs text-gray-400 mt-1">📅 <?= e(date('D, d M Y · H:i', strtotime($s['scheduled_at']))) ?> · <?= (int)$s['duration_minutes'] ?> min
      <?= $s['meeting_url'] ? ' · <a class="text-brand-700 font-semibold" href="' . e($s['meeting_url']) . '" target="_blank" rel="noopener">🔗 join link</a>' : '' ?></p>

    <div class="mt-3 text-xs text-gray-500">
      Invitees:
      <?php foreach ($attendees[$s['id']] as $a): ?>
        <span class="inline-block px-2 py-0.5 rounded-full mr-1 mt-1 <?= $a['status'] === 'attended' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' ?>">
          <?= e($a['first_name'] . ' ' . $a['last_name']) ?>
        </span>
      <?php endforeach; ?>
      <?php if (empty($attendees[$s['id']])): ?>—<?php endif; ?>
    </div>

    <?php if ($s['status'] === 'scheduled'): ?>
    <details class="mt-3">
      <summary class="btn-outline !py-1.5 text-xs cursor-pointer list-none inline-flex">Complete session &amp; take notes</summary>
      <form method="post" class="mt-3 space-y-3 rounded-xl bg-gray-50 p-4">
        <?= csrf_field() ?><input type="hidden" name="action" value="complete"><input type="hidden" name="session_id" value="<?= (int)$s['id'] ?>">
        <fieldset>
          <legend class="label">Mark attendance</legend>
          <div class="flex flex-wrap gap-2">
            <?php foreach ($attendees[$s['id']] as $a): ?>
            <label class="flex items-center gap-1.5 text-xs bg-white rounded-lg px-3 py-2 border"><input type="checkbox" name="attended[]" value="<?= (int)$a['student_id'] ?>" class="w-4 h-4 accent-brand-600"> <?= e($a['first_name']) ?></label>
            <?php endforeach; ?>
          </div>
        </fieldset>
        <div><label for="notes_<?= (int)$s['id'] ?>" class="label">Session notes (private)</label><textarea id="notes_<?= (int)$s['id'] ?>" class="input" name="notes" rows="2" maxlength="2000"></textarea></div>
        <div><label for="follow_up_<?= (int)$s['id'] ?>" class="label">Follow-up activities for mentees</label><textarea id="follow_up_<?= (int)$s['id'] ?>" class="input" name="follow_up" rows="2" maxlength="2000"></textarea></div>
        <button class="btn-primary text-xs">Complete session</button>
      </form>
    </details>
    <form method="post" class="mt-2"><?= csrf_field() ?><input type="hidden" name="session_id" value="<?= (int)$s['id'] ?>">
      <button name="action" value="cancel" class="text-xs text-red-500 font-semibold" data-confirm="Cancel this session?">Cancel session</button></form>
    <?php elseif ($s['notes']): ?>
      <div class="mt-3 rounded-xl bg-gray-50 p-3 text-xs text-gray-600"><strong>Notes:</strong> <?= nl2br(e($s['notes'])) ?></div>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$sessions): ?><div class="card p-8 text-center text-gray-400">No sessions yet.</div><?php endif; ?>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newSessionModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="font-bold">Schedule session</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="schedule">
      <div><label for="title" class="label">Title *</label><input id="title" class="input" name="title" required maxlength="190" placeholder="e.g. Career planning session"></div>
      <div><label for="scheduled_at" class="label">Date &amp; time *</label><input id="scheduled_at" class="input" type="datetime-local" name="scheduled_at" required></div>
      <div><label for="duration_minutes" class="label">Duration (minutes)</label><input id="duration_minutes" class="input" type="number" name="duration_minutes" value="60" min="15" max="180"></div>
      <div><label for="meeting_url" class="label">Meeting URL</label><input id="meeting_url" class="input" type="url" name="meeting_url" maxlength="255" placeholder="https://meet…"></div>
      <p class="form-hint">🛡️ All mentees are invited automatically. Sessions are logged for safeguarding.</p>
      <div class="flex gap-2"><button class="btn-primary flex-1">Schedule</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
