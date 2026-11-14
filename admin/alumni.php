<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Alumni';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    if (($_POST['action'] ?? '') === 'toggle_public') {
        db()->prepare('UPDATE alumni SET is_public = 1 - is_public WHERE id = ?')->execute([(int)$_POST['alumni_id']]);
        flash('Visibility updated.');
    }
    redirect('admin/alumni.php');
}

$alumni = db()->query("SELECT a.*, u.first_name, u.last_name, u.email,
    (SELECT COUNT(*) FROM certificates c WHERE c.student_id = a.student_id) AS certs
    FROM alumni a JOIN students s ON s.id=a.student_id JOIN users u ON u.id=s.user_id
    ORDER BY a.graduation_year DESC, u.first_name")->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card overflow-x-auto">
  <table class="table-app min-w-[720px]">
    <thead><tr><th>Alumnus</th><th>Class of</th><th>Programme</th><th>Current status</th><th>Certificates</th><th>Directory</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($alumni as $a): ?>
      <tr>
        <td><div class="font-semibold"><?= e($a['first_name'] . ' ' . $a['last_name']) ?></div><div class="text-xs text-gray-400"><?= e($a['email']) ?></div></td>
        <td><?= e((string)$a['graduation_year']) ?></td>
        <td class="text-sm"><?= e($a['programme_completed'] ?? '—') ?></td>
        <td class="text-sm"><?= e($a['current_status'] ?? '—') ?></td>
        <td><?= (int)$a['certs'] ?></td>
        <td><?= $a['is_public'] ? '<span class="text-xs text-green-600 font-semibold">Public</span>' : '<span class="text-xs text-gray-400">Private</span>' ?></td>
        <td>
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="alumni_id" value="<?= (int)$a['id'] ?>">
            <button name="action" value="toggle_public" class="text-brand-700 text-xs font-semibold"><?= $a['is_public'] ? 'Hide' : 'Show' ?></button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$alumni): ?><tr><td colspan="7" class="text-center text-gray-400 py-8">No alumni yet. Graduate students from the Students page.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
