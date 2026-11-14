<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('parent');
$stmt = db()->prepare('SELECT * FROM parents_guardians WHERE user_id = ?');
$stmt->execute([$user['id']]);
$parent = $stmt->fetch();
$pageTitle = 'My Children';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $childEmail = strtolower(trim($_POST['child_email'] ?? ''));
    $relationship = trim($_POST['relationship'] ?? '');
    $stmt = db()->prepare('SELECT s.id AS sid FROM students s JOIN users u ON u.id=s.user_id WHERE u.email = ?');
    $stmt->execute([$childEmail]);
    $child = $stmt->fetch();
    if (!$child) {
        flash('No student account found with that email.', 'error');
    } elseif ($relationship === '') {
        flash('Please state your relationship.', 'error');
    } else {
        db()->prepare("INSERT INTO student_guardians (student_id, guardian_id, guardian_name, guardian_phone, guardian_email, relationship, consent_status)
                       VALUES (?,?,?,?,?,?,'pending')
                       ON DUPLICATE KEY UPDATE guardian_id = VALUES(guardian_id)")
           ->execute([$child['sid'], $parent['id'], $user['first_name'] . ' ' . $user['last_name'],
                      $user['phone'] ?: '—', $user['email'], $relationship]);
        flash('Child linked. You can now manage consent.');
    }
    redirect('parent/children.php');
}

$children = [];
if ($parent) {
    $stmt = db()->prepare("SELECT s.*, sg.consent_status, u.first_name, u.last_name, u.email,
        (SELECT COUNT(*) FROM lesson_progress lp WHERE lp.student_id=s.id AND lp.completed_at IS NOT NULL) AS lessons_done
        FROM student_guardians sg JOIN students s ON s.id=sg.student_id JOIN users u ON u.id=s.user_id
        WHERE sg.guardian_id = ?");
    $stmt->execute([$parent['id']]);
    $children = $stmt->fetchAll();
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="grid lg:grid-cols-3 gap-5 items-start">
  <form method="post" class="card p-6 space-y-4">
    <?= csrf_field() ?>
    <h3 class="font-bold">Link a child</h3>
    <div><label for="child_email" class="label">Child's student email *</label><input id="child_email" class="input" type="email" name="child_email" required></div>
    <div><label for="relationship" class="label">Your relationship *</label><input id="relationship" class="input" name="relationship" required maxlength="60" placeholder="e.g. Mother"></div>
    <button class="btn-primary w-full">Link child</button>
  </form>

  <div class="lg:col-span-2 space-y-4">
    <?php foreach ($children as $c): ?>
    <div class="card p-5">
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div><div class="font-bold"><?= e($c['first_name'] . ' ' . $c['last_name']) ?></div>
          <div class="text-xs text-gray-400"><?= e($c['email']) ?></div></div>
        <?= status_badge($c['consent_status']) ?>
      </div>
      <div class="mt-3 grid grid-cols-3 gap-2 text-center text-xs">
        <div class="rounded-xl bg-gray-50 p-2"><div class="font-bold"><?= number_format((int)$c['points_total']) ?></div><div class="text-gray-400">points</div></div>
        <div class="rounded-xl bg-gray-50 p-2"><div class="font-bold"><?= (int)$c['lessons_done'] ?></div><div class="text-gray-400">lessons</div></div>
        <div class="rounded-xl bg-gray-50 p-2"><div class="font-bold"><?= e(ucfirst($c['academy_level'])) ?></div><div class="text-gray-400">level</div></div>
      </div>
      <?php if ($c['career_interests']): ?><p class="text-xs text-gray-500 mt-3"><strong>Career interests:</strong> <?= e($c['career_interests']) ?></p><?php endif; ?>
    </div>
    <?php endforeach; ?>
    <?php if (!$children): ?><div class="card p-8 text-center text-gray-400 text-sm">No children linked yet.</div><?php endif; ?>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
