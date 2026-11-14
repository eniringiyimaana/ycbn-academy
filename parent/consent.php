<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('parent');
$stmt = db()->prepare('SELECT * FROM parents_guardians WHERE user_id = ?');
$stmt->execute([$user['id']]);
$parent = $stmt->fetch();
$pageTitle = 'Consent Management';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $linkId = (int)($_POST['link_id'] ?? 0);
    $decision = $_POST['decision'] ?? '';
    if (in_array($decision, ['approved','declined'], true)) {
        $stmt = db()->prepare("UPDATE student_guardians SET consent_status=?, consent_date=NOW() WHERE id=? AND guardian_id=?");
        $stmt->execute([$decision, $linkId, $parent['id']]);
        if ($stmt->rowCount()) {
            $info = db()->prepare('SELECT sg.student_id, s.user_id FROM student_guardians sg JOIN students s ON s.id=sg.student_id WHERE sg.id=?');
            $info->execute([$linkId]);
            if ($row = $info->fetch()) {
                create_notification((int)$row['user_id'], 'Guardian consent ' . $decision,
                    $decision === 'approved'
                        ? 'Your parent/guardian has approved consent. Mentorship is now unlocked!'
                        : 'Your parent/guardian declined consent. Mentorship remains restricted.',
                    'consent', url('student/'));
            }
            log_audit('consent_' . $decision, 'student_guardians', $linkId);
            flash('Consent ' . $decision . '.');
        }
    }
    redirect('parent/consent.php');
}

$links = [];
if ($parent) {
    $stmt = db()->prepare("SELECT sg.*, u.first_name, u.last_name, s.date_of_birth FROM student_guardians sg
                           JOIN students s ON s.id=sg.student_id JOIN users u ON u.id=s.user_id
                           WHERE sg.guardian_id = ? ORDER BY sg.created_at DESC");
    $stmt->execute([$parent['id']]);
    $links = $stmt->fetchAll();
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card p-5 bg-brand-50 border-brand-100 mb-5 text-sm text-gray-700">
  🛡️ <strong>What you are consenting to:</strong> your child (under 18) participating in YCBN Academy mentorship sessions,
  conducted on-platform with verified mentors, with all sessions logged. YCBN never shares your or your child's contact details publicly.
  Questions? Contact <?= e(setting('safeguarding_contact', 'the safeguarding team')) ?>.
</div>

<div class="space-y-4">
<?php foreach ($links as $l): ?>
  <div class="card p-5 flex flex-col sm:flex-row sm:items-center gap-4">
    <div class="flex-1">
      <div class="font-bold"><?= e($l['first_name'] . ' ' . $l['last_name']) ?></div>
      <div class="text-xs text-gray-400">Relationship: <?= e($l['relationship']) ?><?= $l['consent_date'] ? ' · decided ' . e(date('d M Y', strtotime($l['consent_date']))) : '' ?></div>
    </div>
    <?= status_badge($l['consent_status']) ?>
    <form method="post" class="flex gap-2">
      <?= csrf_field() ?><input type="hidden" name="link_id" value="<?= (int)$l['id'] ?>">
      <button name="decision" value="approved" class="btn-primary !px-4 text-xs" data-confirm="Approve consent for this child?">Approve</button>
      <button name="decision" value="declined" class="btn-ghost !px-4 text-xs text-red-500" data-confirm="Decline consent?">Decline</button>
    </form>
  </div>
<?php endforeach; ?>
<?php if (!$links): ?><div class="card p-8 text-center text-gray-400 text-sm">No consent records. Link a child first from the My Children page.</div><?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
