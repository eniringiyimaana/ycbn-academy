<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$sid     = (int)$student['id'];
$pageTitle = 'Opportunities';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $oid = (int)($_POST['opportunity_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    if (in_array($action, ['bookmarked','interested','applied'], true)) {
        db()->prepare('INSERT INTO opportunity_bookmarks (student_id, opportunity_id, status) VALUES (?,?,?)
                       ON DUPLICATE KEY UPDATE status = VALUES(status)')
           ->execute([$sid, $oid, $action]);
        if ($action === 'applied') award_badge($sid, 'opportunity_seeker');
        flash('Updated: ' . ucfirst($action));
    }
    redirect('student/opportunities.php');
}

$cat = trim($_GET['category'] ?? '');
$allowed = ['scholarship','competition','internship','volunteering','youth_programme','entrepreneurship','training','fellowship','event'];
$sql = "SELECT o.*, (SELECT status FROM opportunity_bookmarks b WHERE b.opportunity_id = o.id AND b.student_id = ?) AS my_status
        FROM opportunities o WHERE o.status = 'published'";
$params = [$sid];
if ($cat && in_array($cat, $allowed, true)) { $sql .= ' AND o.category = ?'; $params[] = $cat; }
$sql .= ' ORDER BY (o.deadline IS NULL), o.deadline ASC';
$stmt = db()->prepare($sql); $stmt->execute($params);
$opps = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="flex flex-wrap gap-2 mb-5">
  <a href="<?= url('student/opportunities.php') ?>" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= !$cat ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' ?>">All</a>
  <?php foreach ($allowed as $c): ?>
    <a href="<?= url('student/opportunities.php?category=' . $c) ?>" class="px-3 py-1.5 rounded-full text-xs font-semibold <?= $cat === $c ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' ?>"><?= e(ucwords(str_replace('_', ' ', $c))) ?></a>
  <?php endforeach; ?>
</div>

<div class="grid sm:grid-cols-2 gap-5">
<?php foreach ($opps as $o): ?>
  <div class="card p-6 flex flex-col">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold text-brand-600 uppercase tracking-wide"><?= e(ucwords(str_replace('_', ' ', $o['category']))) ?></span>
      <?php if ($o['deadline']): ?><span class="text-xs text-gray-400">⏳ <?= e(date('d M Y', strtotime($o['deadline']))) ?></span><?php endif; ?>
    </div>
    <h3 class="font-bold mt-2"><?= e($o['title']) ?></h3>
    <p class="text-xs text-gray-400"><?= e($o['organisation'] ?? '') ?><?= $o['location'] ? ' · ' . e($o['location']) : '' ?></p>
    <p class="text-sm text-gray-500 mt-2 flex-1"><?= e(mb_strimwidth((string)$o['description'], 0, 200, '…')) ?></p>
    <?php if ($o['eligibility']): ?><p class="text-xs text-gray-400 mt-2"><strong>Eligibility:</strong> <?= e($o['eligibility']) ?></p><?php endif; ?>

    <div class="mt-4 flex flex-wrap items-center gap-2">
      <?php if ($o['application_url']): ?><a href="<?= e($o['application_url']) ?>" target="_blank" rel="noopener" class="btn-primary !px-4 text-xs">Apply ↗</a><?php endif; ?>
      <form method="post" class="flex gap-1.5">
        <?= csrf_field() ?>
        <input type="hidden" name="opportunity_id" value="<?= (int)$o['id'] ?>">
        <?php foreach (['bookmarked' => '🔖 Save', 'interested' => '⭐ Interested', 'applied' => '✅ Applied'] as $st => $label): ?>
          <button name="action" value="<?= $st ?>"
                  class="px-3 py-2 rounded-xl text-xs font-semibold min-h-[40px] <?= $o['my_status'] === $st ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600 hover:bg-gray-200' ?>"><?= $label ?></button>
        <?php endforeach; ?>
      </form>
    </div>
  </div>
<?php endforeach; ?>
<?php if (!$opps): ?><p class="text-gray-400 col-span-full">No opportunities in this category yet.</p><?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
