<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Weekly Programme';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['activity_id'] ?? 0);
        $day = (int)($_POST['day_of_week'] ?? 1);
        $day = min(7, max(1, $day));
        $title = trim($_POST['title'] ?? '');
        $theme = trim($_POST['theme'] ?? '');
        if ($title && $theme) {
            if ($id) {
                db()->prepare('UPDATE weekly_activities SET day_of_week=?, theme=?, title=?, description=?, activity_date=? WHERE id=?')
                   ->execute([$day, $theme, $title, trim($_POST['description'] ?? ''), ($_POST['activity_date'] ?? '') ?: null, $id]);
            } else {
                db()->prepare('INSERT INTO weekly_activities (day_of_week, theme, title, description, activity_date) VALUES (?,?,?,?,?)')
                   ->execute([$day, $theme, $title, trim($_POST['description'] ?? ''), ($_POST['activity_date'] ?? '') ?: null]);
            }
            flash('Weekly activity saved.');
        }
    }
    if ($action === 'delete') {
        db()->prepare('DELETE FROM weekly_activities WHERE id = ?')->execute([(int)$_POST['activity_id']]);
        flash('Activity removed.');
    }
    redirect('admin/weekly.php');
}

$activities = db()->query('SELECT * FROM weekly_activities ORDER BY day_of_week, activity_date')->fetchAll();
$grouped = [];
foreach ($activities as $a) $grouped[$a['day_of_week']][] = $a;
$days = [1=>'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday'];
$themes = [1=>'Career Monday','Skills Tuesday','Leadership Challenge','Mentor Thursday','Opportunity Friday','Academy Live','Reflection'];

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="mb-5"><button class="btn-primary" data-modal-open="newActivityModal">＋ Add weekly activity</button></div>
<div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
<?php foreach ($days as $num => $name): ?>
  <div class="card p-4">
    <div class="text-xs font-bold text-brand-600 uppercase"><?= e($name) ?></div>
    <div class="font-bold text-sm"><?= e($themes[$num] ?? '') ?></div>
    <div class="mt-3 space-y-2">
      <?php foreach ($grouped[$num] ?? [] as $a): ?>
        <div class="rounded-xl bg-gray-50 p-3 text-xs">
          <div class="font-semibold"><?= e($a['title']) ?></div>
          <?php if ($a['activity_date']): ?><div class="text-gray-400">📅 <?= e($a['activity_date']) ?></div><?php endif; ?>
          <form method="post" class="mt-1"><?= csrf_field() ?><input type="hidden" name="activity_id" value="<?= (int)$a['id'] ?>">
            <button name="action" value="delete" class="text-red-500 font-semibold" data-confirm="Remove this activity?">Remove</button></form>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
<?php endforeach; ?>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newActivityModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="font-bold">Add weekly activity</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save">
      <div><label for="day_of_week" class="label">Day *</label>
        <select id="day_of_week" class="input" name="day_of_week"><?php foreach ($days as $n => $d): ?><option value="<?= $n ?>"><?= $d ?> — <?= $themes[$n] ?></option><?php endforeach; ?></select></div>
      <div><label for="theme" class="label">Theme *</label><input id="theme" class="input" name="theme" required maxlength="80" placeholder="e.g. Career Monday"></div>
      <div><label for="title" class="label">Title *</label><input id="title" class="input" name="title" required maxlength="190"></div>
      <div><label for="description" class="label">Description</label><textarea id="description" class="input" name="description" rows="2"></textarea></div>
      <div><label for="activity_date" class="label">Specific date (optional — blank = recurring)</label><input id="activity_date" class="input" type="date" name="activity_date"></div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Save</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
