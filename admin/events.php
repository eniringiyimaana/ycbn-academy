<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Events';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'save') {
        $id = (int)($_POST['event_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $date = $_POST['event_date'] ?? '';
        if (!$title || !strtotime($date)) { flash('Title and date are required.', 'error'); redirect('admin/events.php'); }
        $mode = in_array($_POST['mode'] ?? '', ['virtual','physical','hybrid'], true) ? $_POST['mode'] : 'virtual';
        $minPlan = in_array($_POST['min_plan_slug'] ?? '', array_keys(PLAN_RANK), true) ? $_POST['min_plan_slug'] : 'explorer';
        $data = [$title, trim($_POST['description'] ?? ''), $date, ($_POST['start_time'] ?? '') ?: null, ($_POST['end_time'] ?? '') ?: null,
                 $mode, trim($_POST['venue'] ?? '') ?: null, trim($_POST['meeting_url'] ?? '') ?: null, trim($_POST['speaker'] ?? '') ?: null,
                 trim($_POST['category'] ?? '') ?: null, $minPlan, (int)($_POST['max_participants'] ?? 0) ?: null,
                 ($_POST['registration_deadline'] ?? '') ? str_replace('T', ' ', $_POST['registration_deadline']) : null];
        if ($id) {
            db()->prepare('UPDATE events SET title=?, description=?, event_date=?, start_time=?, end_time=?, mode=?, venue=?, meeting_url=?, speaker=?, category=?, min_plan_slug=?, max_participants=?, registration_deadline=? WHERE id=?')
               ->execute([...$data, $id]);
        } else {
            db()->prepare('INSERT INTO events (title, description, event_date, start_time, end_time, mode, venue, meeting_url, speaker, category, min_plan_slug, max_participants, registration_deadline) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)')
               ->execute($data);
            $students = db()->query("SELECT user_id FROM students WHERE status='active'")->fetchAll();
            foreach ($students as $s) create_notification((int)$s['user_id'], 'New event: ' . $title, 'Event on ' . date('d M Y', strtotime($date)) . '. Register now!', 'event', url('student/events.php'));
        }
        flash('Event saved.');
    }
    if ($action === 'attendance') {
        $regId = (int)$_POST['registration_id'];
        $attended = !empty($_POST['attended']) ? 1 : 0;
        db()->prepare('INSERT INTO event_attendance (registration_id, attended, attended_at) VALUES (?,?,?)
                       ON DUPLICATE KEY UPDATE attended=VALUES(attended), attended_at=VALUES(attended_at)')
           ->execute([$regId, $attended, $attended ? date('Y-m-d H:i:s') : null]);
        if ($attended) {
            $s = db()->prepare('SELECT student_id FROM event_registrations WHERE id=?'); $s->execute([$regId]);
            award_points((int)$s->fetchColumn(), (int)setting('points_event', '10'), 'Event attendance', 'event', $regId);
        }
        flash('Attendance updated.');
    }
    redirect('admin/events.php' . (isset($_POST['event_filter']) ? '?id=' . (int)$_POST['event_filter'] : ''));
}

$events = db()->query("SELECT e.*, (SELECT COUNT(*) FROM event_registrations r WHERE r.event_id=e.id AND r.status='registered') AS regs
                       FROM events e ORDER BY e.event_date DESC LIMIT 50")->fetchAll();

$viewId = (int)($_GET['id'] ?? 0);
$regs = [];
if ($viewId) {
    $stmt = db()->prepare("SELECT r.id AS reg_id, r.registered_at, u.first_name, u.last_name,
                           (SELECT attended FROM event_attendance a WHERE a.registration_id = r.id) AS attended
                           FROM event_registrations r JOIN students s ON s.id=r.student_id JOIN users u ON u.id=s.user_id
                           WHERE r.event_id = ? AND r.status='registered' ORDER BY u.first_name");
    $stmt->execute([$viewId]);
    $regs = $stmt->fetchAll();
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="mb-5"><button class="btn-primary" data-modal-open="newEventModal">＋ New event</button></div>

<div class="grid lg:grid-cols-2 gap-5 items-start">
  <div class="card overflow-x-auto">
    <table class="table-app">
      <thead><tr><th>Event</th><th>Date</th><th>Mode</th><th>Registered</th><th>Status</th><th></th></tr></thead>
      <tbody>
      <?php foreach ($events as $ev): ?>
        <tr class="<?= $viewId === (int)$ev['id'] ? 'bg-brand-50/50' : '' ?>">
          <td class="font-semibold text-sm"><?= e($ev['title']) ?></td>
          <td class="text-xs"><?= e(date('d M Y', strtotime($ev['event_date']))) ?></td>
          <td class="text-xs"><?= e(ucfirst($ev['mode'])) ?></td>
          <td><?= (int)$ev['regs'] ?><?= $ev['max_participants'] ? '/' . (int)$ev['max_participants'] : '' ?></td>
          <td><?= status_badge($ev['status']) ?></td>
          <td><a href="<?= url('admin/events.php?id=' . (int)$ev['id']) ?>" class="text-brand-700 text-xs font-semibold">Attendance</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$events): ?><tr><td colspan="6" class="text-center text-gray-400 py-6">No events yet.</td></tr><?php endif; ?>
      </tbody>
    </table>
  </div>

  <div class="card p-5">
    <h3 class="font-bold text-sm"><?= $viewId ? 'Attendance register' : 'Select an event to manage attendance' ?></h3>
    <?php foreach ($regs as $r): ?>
      <form method="post" class="flex items-center justify-between py-2 border-b border-gray-50 gap-2">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="attendance">
        <input type="hidden" name="registration_id" value="<?= (int)$r['reg_id'] ?>">
        <input type="hidden" name="event_filter" value="<?= $viewId ?>">
        <span class="text-sm font-medium"><?= e($r['first_name'] . ' ' . $r['last_name']) ?></span>
        <label for="attended" class="flex items-center gap-2 text-xs">
          <input id="attended" type="checkbox" name="attended" value="1" <?= $r['attended'] ? 'checked' : '' ?> class="w-4 h-4 accent-brand-600" onchange="this.form.submit()"> Attended
        </label>
      </form>
    <?php endforeach; ?>
    <?php if ($viewId && !$regs): ?><p class="text-sm text-gray-400 mt-3">No registrations yet.</p><?php endif; ?>
  </div>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newEventModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-lg max-h-[90vh] overflow-y-auto">
    <h3 class="font-bold">New event</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save">
      <div><label for="title" class="label">Title *</label><input id="title" class="input" name="title" required maxlength="190"></div>
      <div><label for="description" class="label">Description</label><textarea id="description" class="input" name="description" rows="2"></textarea></div>
      <div class="grid grid-cols-3 gap-3">
        <div><label for="event_date" class="label">Date *</label><input id="event_date" class="input" type="date" name="event_date" required></div>
        <div><label for="start_time" class="label">Start</label><input id="start_time" class="input" type="time" name="start_time"></div>
        <div><label for="end_time" class="label">End</label><input id="end_time" class="input" type="time" name="end_time"></div>
      </div>
      <div class="grid grid-cols-2 gap-3">
        <div><label for="mode" class="label">Mode</label>
          <select id="mode" class="input" name="mode"><option value="virtual">Virtual</option><option value="physical">Physical</option><option value="hybrid">Hybrid</option></select></div>
        <div><label for="category" class="label">Category</label><input id="category" class="input" name="category" maxlength="80" placeholder="e.g. Academy Live"></div>
        <div><label for="venue" class="label">Venue</label><input id="venue" class="input" name="venue" maxlength="190"></div>
        <div><label for="meeting_url" class="label">Meeting URL</label><input id="meeting_url" class="input" type="url" name="meeting_url" maxlength="255"></div>
        <div><label for="speaker" class="label">Speaker</label><input id="speaker" class="input" name="speaker" maxlength="160"></div>
        <div><label for="min_plan_slug" class="label">Min. membership</label>
          <select id="min_plan_slug" class="input" name="min_plan_slug"><?php foreach (array_keys(PLAN_RANK) as $ps): ?><option value="<?= $ps ?>"><?= ucwords(str_replace('_', ' ', $ps)) ?></option><?php endforeach; ?></select></div>
        <div><label for="max_participants" class="label">Max participants</label><input id="max_participants" class="input" type="number" name="max_participants" min="1"></div>
        <div><label for="registration_deadline" class="label">Registration deadline</label><input id="registration_deadline" class="input" type="datetime-local" name="registration_deadline"></div>
      </div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Publish event</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
