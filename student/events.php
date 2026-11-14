<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$sid     = (int)$student['id'];
$myPlan  = student_plan_slug($sid);
$pageTitle = 'Events';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $eid = (int)($_POST['event_id'] ?? 0);
    $action = $_POST['action'] ?? 'register';
    $stmt = db()->prepare("SELECT * FROM events WHERE id = ? AND status = 'published'");
    $stmt->execute([$eid]);
    $ev = $stmt->fetch();
    if (!$ev) { flash('Event not found.', 'error'); redirect('student/events.php'); }

    if ($action === 'register') {
        if (!plan_allows($myPlan, $ev['min_plan_slug'])) {
            flash('This event requires a higher membership plan.', 'error');
        } elseif ($ev['registration_deadline'] && strtotime($ev['registration_deadline']) < time()) {
            flash('Registration for this event has closed.', 'error');
        } else {
            if ($ev['max_participants']) {
                $cnt = db()->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status='registered'");
                $cnt->execute([$eid]);
                if ((int)$cnt->fetchColumn() >= (int)$ev['max_participants']) { flash('This event is full.', 'error'); redirect('student/events.php'); }
            }
            $ins = db()->prepare("INSERT IGNORE INTO event_registrations (event_id, student_id) VALUES (?, ?)");
            $ins->execute([$eid, $sid]);
            if ($ins->rowCount()) {
                create_notification((int)$user['id'], 'Event registration confirmed', 'You are registered for "' . $ev['title'] . '" on ' . date('d M Y', strtotime($ev['event_date'])) . '.', 'event', url('student/events.php'));
                flash('Registered for "' . $ev['title'] . '"!');
            } else {
                flash('You are already registered for this event.', 'error');
            }
        }
    } elseif ($action === 'cancel') {
        db()->prepare("UPDATE event_registrations SET status='cancelled' WHERE event_id = ? AND student_id = ?")->execute([$eid, $sid]);
        flash('Registration cancelled.');
    }
    redirect('student/events.php');
}

$stmt = db()->prepare("SELECT e.*,
    (SELECT status FROM event_registrations r WHERE r.event_id = e.id AND r.student_id = ?) AS my_reg,
    (SELECT COUNT(*) FROM event_registrations r2 WHERE r2.event_id = e.id AND r2.status='registered') AS reg_count
    FROM events e WHERE e.status = 'published' ORDER BY (e.event_date < CURDATE()), e.event_date ASC LIMIT 40");
$stmt->execute([$sid]);
$events = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="space-y-4">
<?php foreach ($events as $ev):
  $past = strtotime($ev['event_date']) < strtotime('today');
  $registered = $ev['my_reg'] === 'registered';
  $locked = !plan_allows($myPlan, $ev['min_plan_slug']); ?>
  <div class="card p-5 flex flex-col sm:flex-row gap-4 <?= $past ? 'opacity-60' : '' ?>">
    <div class="w-14 shrink-0 text-center rounded-2xl bg-brand-50 py-2 self-start">
      <div class="text-xl font-black text-brand-700"><?= date('d', strtotime($ev['event_date'])) ?></div>
      <div class="text-[10px] font-bold text-brand-600 uppercase"><?= date('M', strtotime($ev['event_date'])) ?></div>
    </div>
    <div class="flex-1 min-w-0">
      <div class="flex flex-wrap items-center gap-2">
        <h3 class="font-bold"><?= e($ev['title']) ?></h3>
        <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-600"><?= e(ucfirst($ev['mode'])) ?></span>
        <?php if ($registered): ?><span class="text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-700 font-semibold">Registered</span><?php endif; ?>
        <?php if ($locked): ?><span class="text-xs px-2 py-0.5 rounded-full bg-brand-50 text-brand-700">🔒 upgrade required</span><?php endif; ?>
      </div>
      <p class="text-sm text-gray-500 mt-1"><?= e($ev['description'] ?? '') ?></p>
      <p class="text-xs text-gray-400 mt-1">
        <?= $ev['start_time'] ? e(substr($ev['start_time'], 0, 5)) . ($ev['end_time'] ? '–' . e(substr($ev['end_time'], 0, 5)) : '') : '' ?>
        <?= $ev['speaker'] ? ' · ' . e($ev['speaker']) : '' ?><?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?>
        <?= $ev['max_participants'] ? ' · ' . (int)$ev['reg_count'] . '/' . (int)$ev['max_participants'] . ' registered' : '' ?>
      </p>
      <?php if ($registered && !$past && in_array($ev['mode'], ['virtual','hybrid'], true) && $ev['meeting_url']): ?>
        <a href="<?= e($ev['meeting_url']) ?>" target="_blank" rel="noopener" class="text-brand-700 text-sm font-semibold mt-2 inline-block">🔗 Join meeting link</a>
      <?php endif; ?>
    </div>
    <?php if (!$past): ?>
    <form method="post" class="shrink-0 self-start">
      <?= csrf_field() ?>
      <input type="hidden" name="event_id" value="<?= (int)$ev['id'] ?>">
      <?php if ($registered): ?>
        <button name="action" value="cancel" class="btn-ghost text-xs" data-confirm="Cancel your registration?">Cancel</button>
      <?php elseif (!$locked): ?>
        <button name="action" value="register" class="btn-primary">Register</button>
      <?php else: ?>
        <a href="<?= url('student/membership.php') ?>" class="btn-outline">Upgrade</a>
      <?php endif; ?>
    </form>
    <?php endif; ?>
  </div>
<?php endforeach; ?>
<?php if (!$events): ?><div class="card p-8 text-center text-gray-400">No events published yet.</div><?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
