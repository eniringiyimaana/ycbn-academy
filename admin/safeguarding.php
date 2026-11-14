<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Safeguarding';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $rid = (int)($_POST['report_id'] ?? 0);
    if ($action === 'status') {
        $st = in_array($_POST['status'] ?? '', ['open','in_review','resolved'], true) ? $_POST['status'] : 'in_review';
        db()->prepare('UPDATE safeguarding_reports SET status=?, handled_by=?, resolution=? WHERE id=?')
           ->execute([$st, $user['id'], trim($_POST['resolution'] ?? '') ?: null, $rid]);
        log_audit('safeguarding_' . $st, 'safeguarding_reports', $rid);
        flash('Report updated.');
    }
    redirect('admin/safeguarding.php');
}

$reports = db()->query("SELECT sr.*, u.first_name, u.last_name FROM safeguarding_reports sr
                        LEFT JOIN users u ON u.id = sr.reporter_id ORDER BY FIELD(sr.status,'open','in_review','resolved'), sr.created_at DESC LIMIT 100")->fetchAll();

// Consent overview
$consent = db()->query("SELECT sg.*, u.first_name, u.last_name FROM student_guardians sg
                        JOIN students s ON s.id=sg.student_id JOIN users u ON u.id=s.user_id
                        ORDER BY sg.consent_status = 'approved', sg.created_at DESC LIMIT 100")->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<h2 class="font-bold text-sm mb-3">🛡️ Safeguarding reports</h2>
<div class="card divide-y divide-gray-50 mb-8">
  <?php foreach ($reports as $r): ?>
  <div class="p-5">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <div class="font-semibold text-sm"><?= e($r['subject']) ?></div>
      <div class="flex items-center gap-2"><?= status_badge($r['status']) ?><span class="text-xs text-gray-400"><?= e(time_ago($r['created_at'])) ?></span></div>
    </div>
    <p class="text-sm text-gray-600 mt-2"><?= nl2br(e($r['details'])) ?></p>
    <p class="text-xs text-gray-400 mt-1">Reporter: <?= $r['reporter_id'] ? e($r['first_name'] . ' ' . $r['last_name']) : 'Anonymous' ?></p>
    <form method="post" class="mt-3 grid sm:grid-cols-3 gap-2 rounded-xl bg-gray-50 p-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="status"><input type="hidden" name="report_id" value="<?= (int)$r['id'] ?>">
      <select class="input !py-1.5 text-xs" name="status">
        <?php foreach (['open','in_review','resolved'] as $st): ?><option value="<?= $st ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $st)) ?></option><?php endforeach; ?>
      </select>
      <input class="input !py-1.5 text-xs" name="resolution" value="<?= e($r['resolution'] ?? '') ?>" placeholder="Resolution notes…" maxlength="500">
      <button class="btn-primary !py-1.5 text-xs">Update</button>
    </form>
  </div>
  <?php endforeach; ?>
  <?php if (!$reports): ?><p class="p-8 text-center text-gray-400 text-sm">No safeguarding reports. 🎉</p><?php endif; ?>
</div>

<h2 class="font-bold text-sm mb-3">Guardian consent overview</h2>
<div class="card overflow-x-auto">
  <table class="table-app min-w-[640px]">
    <thead><tr><th>Student</th><th>Guardian</th><th>Relationship</th><th>Consent</th><th>Date</th></tr></thead>
    <tbody>
    <?php foreach ($consent as $c): ?>
      <tr>
        <td class="font-semibold text-sm"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></td>
        <td class="text-sm"><?= e($c['guardian_name']) ?></td>
        <td class="text-sm"><?= e($c['relationship']) ?></td>
        <td><?= status_badge($c['consent_status']) ?></td>
        <td class="text-xs text-gray-400"><?= $c['consent_date'] ? e(date('d M Y', strtotime($c['consent_date']))) : '—' ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$consent): ?><tr><td colspan="5" class="text-center text-gray-400 py-6">No guardian records.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
