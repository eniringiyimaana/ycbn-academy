<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Certificates';

$certTypes = [
    'foundation'       => 'YCBN Career & Leadership Foundation Certificate',
    'leadership'       => 'YCBN Student Leadership Certificate',
    'career_readiness' => 'YCBN Career Readiness Certificate',
    'young_leader'     => 'YCBN Young Leader Award',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'issue') {
        $sid  = (int)($_POST['student_id'] ?? 0);
        $type = $_POST['cert_type'] ?? '';
        if (!isset($certTypes[$type])) { flash('Invalid certificate type.', 'error'); redirect('admin/certificates.php'); }
        $st = db()->prepare('SELECT s.id, u.id AS uid, u.first_name, u.last_name, s.academy_level FROM students s JOIN users u ON u.id=s.user_id WHERE s.id = ?');
        $st->execute([$sid]);
        $s = $st->fetch();
        if (!$s) { flash('Student not found.', 'error'); redirect('admin/certificates.php'); }

        $number = next_certificate_number();
        db()->prepare('INSERT INTO certificates (certificate_number, student_id, cert_type, title, programme_level, signatory, issued_by, issued_at) VALUES (?,?,?,?,?,?,?,NOW())')
           ->execute([$number, $sid, $type, $certTypes[$type], 'Level — ' . strtoupper($s['academy_level']),
                      trim($_POST['signatory'] ?? '') ?: 'Executive Director, YCBN', $user['id']]);
        sendNotification((int)$s['uid'], 'Certificate issued 🎓', 'Congratulations! Your "' . $certTypes[$type] . '" (' . $number . ') has been issued.', 'certificate', url('student/certificates.php'), true);
        log_audit('certificate_issued', 'certificates', $number);
        flash('Certificate ' . $number . ' issued to ' . $s['first_name'] . ' ' . $s['last_name'] . '.');
    }
    if ($action === 'revoke') {
        db()->prepare("UPDATE certificates SET status='revoked' WHERE id = ?")->execute([(int)$_POST['certificate_id']]);
        log_audit('certificate_revoked', 'certificates', (int)$_POST['certificate_id']);
        flash('Certificate revoked.');
    }
    redirect('admin/certificates.php');
}

$q = trim($_GET['q'] ?? '');
$where = '1=1'; $params = [];
if ($q !== '') { $where = "(c.certificate_number LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ?)"; $params = ["%$q%","%$q%","%$q%"]; }
$stmt = db()->prepare("SELECT c.*, u.first_name, u.last_name FROM certificates c
                       JOIN students s ON s.id=c.student_id JOIN users u ON u.id=s.user_id
                       WHERE $where ORDER BY c.issued_at DESC LIMIT 100");
$stmt->execute($params);
$certs = $stmt->fetchAll();
$students = db()->query("SELECT s.id, u.first_name, u.last_name FROM students s JOIN users u ON u.id=s.user_id WHERE s.status IN ('active','graduated') ORDER BY u.first_name")->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="grid lg:grid-cols-3 gap-5 items-start">
  <form method="post" class="card p-6 space-y-4">
    <?= csrf_field() ?><input type="hidden" name="action" value="issue">
    <h3 class="font-bold">Issue certificate</h3>
    <div><label for="student_id" class="label">Student *</label>
      <select id="student_id" class="input" name="student_id" required>
        <option value="">Select…</option>
        <?php foreach ($students as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="cert_type" class="label">Certificate type *</label>
      <select id="cert_type" class="input" name="cert_type" required>
        <?php foreach ($certTypes as $k => $label): ?><option value="<?= $k ?>"><?= e($label) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="signatory" class="label">Authorised signatory</label><input id="signatory" class="input" name="signatory" value="Executive Director, YCBN" maxlength="120"></div>
    <button class="btn-primary w-full">Issue certificate</button>
    <p class="form-hint">Numbers are generated automatically (<?= e(setting('certificate_prefix', 'YCBN')) ?>-YYYY-NNNNNN). Students are notified immediately.</p>
  </form>

  <div class="lg:col-span-2">
    <form method="get" class="flex gap-2 mb-4">
      <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search number or name…">
      <button class="btn-primary">Search</button>
    </form>
    <div class="card overflow-x-auto">
      <table class="table-app min-w-[640px]">
        <thead><tr><th>Number</th><th>Student</th><th>Certificate</th><th>Issued</th><th>Status</th><th></th></tr></thead>
        <tbody>
        <?php foreach ($certs as $c): ?>
          <tr>
            <td class="font-mono text-xs"><?= e($c['certificate_number']) ?></td>
            <td class="text-sm font-semibold"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></td>
            <td class="text-sm"><?= e($c['title']) ?></td>
            <td class="text-xs"><?= e(date('d M Y', strtotime($c['issued_at']))) ?></td>
            <td><?= status_badge($c['status']) ?></td>
            <td class="whitespace-nowrap">
              <a class="text-brand-700 text-xs font-semibold" href="<?= url('verify-certificate.php?code=' . urlencode($c['certificate_number'])) ?>" target="_blank">Verify</a>
              <?php if ($c['status'] === 'valid'): ?>
              <form method="post" class="inline ml-2"><?= csrf_field() ?><input type="hidden" name="certificate_id" value="<?= (int)$c['id'] ?>">
                <button name="action" value="revoke" class="text-red-500 text-xs font-semibold" data-confirm="Revoke this certificate?">Revoke</button></form>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$certs): ?><tr><td colspan="6" class="text-center text-gray-400 py-6">No certificates issued yet.</td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
