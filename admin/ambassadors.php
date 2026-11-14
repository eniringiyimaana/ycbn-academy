<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'School Ambassadors';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'appoint') {
        $schoolId = (int)$_POST['school_id'];
        $studentId = (int)$_POST['student_id'];
        $count = db()->prepare("SELECT COUNT(*) FROM school_ambassadors WHERE school_id=? AND status='active'");
        $count->execute([$schoolId]);
        if ((int)$count->fetchColumn() >= 5) {
            flash('A school can have at most 5 active ambassadors.', 'error');
        } else {
            db()->prepare('INSERT IGNORE INTO school_ambassadors (school_id, student_id) VALUES (?,?)')->execute([$schoolId, $studentId]);
            $su = db()->prepare('SELECT user_id FROM students WHERE id=?'); $su->execute([$studentId]);
            create_notification((int)$su->fetchColumn(), 'You are now a School Ambassador! 📣', 'You have been appointed as a YCBN School Ambassador for your school.', 'ambassador', url('student/'));
            log_audit('ambassador_appointed', 'school_ambassadors', $studentId);
            flash('Ambassador appointed.');
        }
    }
    if ($action === 'remove') {
        db()->prepare("UPDATE school_ambassadors SET status='inactive' WHERE id=?")->execute([(int)$_POST['ambassador_id']]);
        flash('Ambassador deactivated.');
    }
    redirect('admin/ambassadors.php');
}

$ambassadors = db()->query("SELECT sa.*, u.first_name, u.last_name, sc.name AS school_name,
    (SELECT COUNT(*) FROM ambassador_reports ar WHERE ar.ambassador_id=sa.id) AS reports,
    (SELECT COALESCE(SUM(ar.students_reached),0) FROM ambassador_reports ar WHERE ar.ambassador_id=sa.id) AS reached
    FROM school_ambassadors sa JOIN students s ON s.id=sa.student_id JOIN users u ON u.id=s.user_id
    JOIN schools sc ON sc.id=sa.school_id ORDER BY sc.name, u.first_name")->fetchAll();
$schools = db()->query("SELECT id, name FROM schools WHERE partnership_status='active' ORDER BY name")->fetchAll();
$students = db()->query("SELECT s.id, u.first_name, u.last_name, s.school_id FROM students s JOIN users u ON u.id=s.user_id WHERE s.status='active' ORDER BY u.first_name")->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="mb-5"><button class="btn-primary" data-modal-open="appointModal">＋ Appoint ambassador</button></div>

<div class="card overflow-x-auto">
  <table class="table-app min-w-[720px]">
    <thead><tr><th>Ambassador</th><th>School</th><th>Reports filed</th><th>Students reached</th><th>Status</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($ambassadors as $a): ?>
      <tr>
        <td class="font-semibold text-sm"><?= e($a['first_name'] . ' ' . $a['last_name']) ?></td>
        <td class="text-sm"><?= e($a['school_name']) ?></td>
        <td><?= (int)$a['reports'] ?></td>
        <td><?= number_format((int)$a['reached']) ?></td>
        <td><?= status_badge($a['status']) ?></td>
        <td><?php if ($a['status'] === 'active'): ?>
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="ambassador_id" value="<?= (int)$a['id'] ?>">
            <button name="action" value="remove" class="text-red-500 text-xs font-semibold" data-confirm="Deactivate this ambassador?">Deactivate</button></form>
        <?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$ambassadors): ?><tr><td colspan="6" class="text-center text-gray-400 py-8">No ambassadors appointed yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="appointModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="font-bold">Appoint ambassador</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="appoint">
      <div><label for="school_id" class="label">School *</label>
        <select id="school_id" class="input" name="school_id" required><?php foreach ($schools as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name']) ?></option><?php endforeach; ?></select></div>
      <div><label for="student_id" class="label">Student *</label>
        <select id="student_id" class="input" name="student_id" required><?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></option><?php endforeach; ?></select></div>
      <p class="form-hint">Each school may have 2–5 active ambassadors.</p>
      <div class="flex gap-2"><button class="btn-primary flex-1">Appoint</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
