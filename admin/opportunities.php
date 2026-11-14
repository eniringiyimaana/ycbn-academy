<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Opportunities';
$cats = ['scholarship','competition','internship','volunteering','youth_programme','entrepreneurship','training','fellowship','event'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['opportunity_id'] ?? 0);
        $title = trim($_POST['title'] ?? '');
        $cat = in_array($_POST['category'] ?? '', $cats, true) ? $_POST['category'] : 'youth_programme';
        if ($title === '') { flash('Title is required.', 'error'); redirect('admin/opportunities.php'); }
        $fields = [
            $title, trim($_POST['organisation'] ?? '') ?: null, trim($_POST['description'] ?? '') ?: null, $cat,
            trim($_POST['eligibility'] ?? '') ?: null, trim($_POST['location'] ?? '') ?: null,
            trim($_POST['application_url'] ?? '') ?: null, ($_POST['deadline'] ?? '') ?: null,
        ];
        if ($id) {
            db()->prepare('UPDATE opportunities SET title=?, organisation=?, description=?, category=?, eligibility=?, location=?, application_url=?, deadline=? WHERE id=?')
               ->execute([...$fields, $id]);
            flash('Opportunity updated.');
        } else {
            db()->prepare('INSERT INTO opportunities (title, organisation, description, category, eligibility, location, application_url, deadline) VALUES (?,?,?,?,?,?,?,?)')
               ->execute($fields);
            // Notify all students of the new opportunity
            $students = db()->query('SELECT user_id FROM students WHERE status = \'active\'')->fetchAll();
            foreach ($students as $s) create_notification((int)$s['user_id'], 'New opportunity: ' . $title, 'A new ' . str_replace('_', ' ', $cat) . ' opportunity was posted.', 'opportunity', url('student/opportunities.php'));
            flash('Opportunity published and students notified.');
        }
        log_audit('opportunity_saved', 'opportunities', $id ?: db()->lastInsertId());
    }
    if ($action === 'close' || $action === 'reopen') {
        $st = $action === 'close' ? 'closed' : 'published';
        db()->prepare('UPDATE opportunities SET status = ? WHERE id = ?')->execute([$st, (int)$_POST['opportunity_id']]);
        flash('Opportunity ' . ($st === 'closed' ? 'closed' : 'reopened') . '.');
    }
    redirect('admin/opportunities.php');
}

$opps = db()->query("SELECT o.*, (SELECT COUNT(*) FROM opportunity_bookmarks b WHERE b.opportunity_id=o.id) AS interest_count
                     FROM opportunities o ORDER BY o.posted_at DESC LIMIT 100")->fetchAll();
include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="mb-5"><button class="btn-primary" data-modal-open="newOppModal">＋ Post opportunity</button></div>
<div class="card overflow-x-auto">
  <table class="table-app min-w-[800px]">
    <thead><tr><th>Title</th><th>Category</th><th>Organisation</th><th>Deadline</th><th>Interest</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($opps as $o): ?>
      <tr>
        <td class="font-semibold"><?= e($o['title']) ?></td>
        <td class="text-xs"><?= e(ucwords(str_replace('_', ' ', $o['category']))) ?></td>
        <td class="text-sm"><?= e($o['organisation'] ?? '—') ?></td>
        <td class="text-xs"><?= e($o['deadline'] ?? '—') ?></td>
        <td><?= (int)$o['interest_count'] ?></td>
        <td><?= status_badge($o['status']) ?></td>
        <td class="whitespace-nowrap">
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="opportunity_id" value="<?= (int)$o['id'] ?>">
            <button name="action" value="<?= $o['status'] === 'published' ? 'close' : 'reopen' ?>" class="text-xs font-semibold text-gray-500"><?= $o['status'] === 'published' ? 'Close' : 'Reopen' ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$opps): ?><tr><td colspan="7" class="text-center text-gray-400 py-8">No opportunities yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newOppModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-lg max-h-[90vh] overflow-y-auto">
    <h3 class="font-bold">Post opportunity</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save">
      <div><label for="title" class="label">Title *</label><input id="title" class="input" name="title" required maxlength="190"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label for="organisation" class="label">Organisation</label><input id="organisation" class="input" name="organisation" maxlength="190"></div>
        <div><label for="category" class="label">Category</label>
          <select id="category" class="input" name="category"><?php foreach ($cats as $c): ?><option value="<?= $c ?>"><?= ucwords(str_replace('_', ' ', $c)) ?></option><?php endforeach; ?></select></div>
      </div>
      <div><label for="description" class="label">Description</label><textarea id="description" class="input" name="description" rows="3" maxlength="3000"></textarea></div>
      <div><label for="eligibility" class="label">Eligibility</label><input id="eligibility" class="input" name="eligibility" maxlength="255"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label for="location" class="label">Location</label><input id="location" class="input" name="location" maxlength="160"></div>
        <div><label for="deadline" class="label">Deadline</label><input id="deadline" class="input" type="date" name="deadline"></div>
      </div>
      <div><label for="application_url" class="label">Application URL</label><input id="application_url" class="input" type="url" name="application_url" maxlength="255"></div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Publish</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
