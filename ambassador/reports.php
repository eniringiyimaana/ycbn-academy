<?php
// ambassador/reports.php — Monthly engagement reports
require_once __DIR__ . '/../includes/auth.php';
require_role('school_ambassador', 'super_admin');

$user = current_user();
$ambQ = db()->prepare("SELECT a.*, sc.name AS school_name FROM school_ambassadors a JOIN schools sc ON sc.id = a.school_id WHERE a.user_id = ? AND a.status = 'active'");
$ambQ->execute([$user['id']]);
$amb = $ambQ->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $amb) {
    csrf_verify();
    $month    = preg_match('/^\d{4}-\d{2}$/', $_POST['report_month'] ?? '') ? $_POST['report_month'] : date('Y-m');
    $acts     = trim($_POST['activities'] ?? '');
    $reached  = max(0, (int)($_POST['students_reached'] ?? 0));
    $needs    = trim($_POST['needs_identified'] ?? '');
    if ($acts === '') {
        flash('error', 'Please describe your activities.');
    } else {
        try {
            db()->prepare("INSERT INTO ambassador_reports (ambassador_id, school_id, report_month, activities, students_reached, needs_identified)
                           VALUES (?, ?, ?, ?, ?, ?)")
                ->execute([$amb['id'], $amb['school_id'], $month, $acts, $reached, $needs ?: null]);
            flash('success', 'Report submitted. Thank you for your service!');
        } catch (PDOException $e) {
            flash('error', 'A report for that month already exists.');
        }
    }
    redirect('ambassador/reports.php');
}

$reports = [];
if ($amb) {
    $reports = db()->prepare("SELECT * FROM ambassador_reports WHERE ambassador_id = ? ORDER BY report_month DESC");
    $reports->execute([$amb['id']]);
    $reports = $reports->fetchAll();
}

$pageTitle = 'Ambassador Reports';
require_once __DIR__ . '/../includes/app_header.php';
?>
<h1 class="text-2xl font-bold text-gray-900 mb-6">Monthly Engagement Reports</h1>
<?php if (!$amb): ?>
  <div class="card p-10 text-center text-gray-500">No active ambassador assignment found.</div>
<?php else: ?>
<div class="grid lg:grid-cols-3 gap-6">
  <div class="card p-6">
    <h2 class="font-semibold text-gray-900 mb-4">Submit report — <?= e($amb['school_name']) ?></h2>
    <form method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div><label for="report_month" class="label">Report month</label><input id="report_month" type="month" name="report_month" class="input" value="<?= date('Y-m') ?>" required></div>
      <div><label for="activities" class="label">Activities conducted *</label><textarea id="activities" name="activities" class="input" rows="4" required placeholder="Talks held, registrations mobilised, events coordinated…"></textarea></div>
      <div><label for="students_reached" class="label">Students reached</label><input id="students_reached" type="number" name="students_reached" class="input" min="0" value="0"></div>
      <div><label for="needs_identified" class="label">Student needs identified</label><textarea id="needs_identified" name="needs_identified" class="input" rows="3" placeholder="Challenges or support students need…"></textarea></div>
      <button class="btn-primary w-full">Submit report</button>
    </form>
  </div>
  <div class="lg:col-span-2 space-y-4">
    <?php if (!$reports): ?><div class="card p-8 text-center text-gray-500">No reports submitted yet.</div><?php endif; ?>
    <?php foreach ($reports as $r): ?>
    <div class="card p-5">
      <div class="flex justify-between items-center mb-2">
        <span class="font-semibold text-gray-900"><?= e(date('F Y', strtotime($r['report_month'] . '-01'))) ?></span>
        <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700">Submitted</span>
      </div>
      <p class="text-sm text-gray-700"><?= nl2br(e($r['activities'])) ?></p>
      <div class="text-xs text-gray-400 mt-2">Students reached: <?= (int)$r['students_reached'] ?><?= $r['needs_identified'] ? ' · Needs: ' . e($r['needs_identified']) : '' ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php endif; ?>
<?php require_once __DIR__ . '/../includes/app_footer.php'; ?>
