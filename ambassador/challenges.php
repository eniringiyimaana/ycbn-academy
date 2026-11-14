<?php
// ambassador/challenges.php — Challenges for ambassadors to coordinate
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('school_ambassador', 'super_admin', 'school_admin');

$rows = db()->query("SELECT c.*,
  (SELECT COUNT(*) FROM challenge_submissions s WHERE s.challenge_id = c.id) AS submissions
  FROM leadership_challenges c WHERE c.status = 'open' ORDER BY (c.end_date IS NULL), c.end_date ASC")->fetchAll();
$pageTitle = 'Challenges to Coordinate';
require_once __DIR__ . '/../includes/app_header.php';
?>
<h1 class="text-2xl font-bold text-gray-900 mb-2">Coordinate these challenges</h1>
<p class="text-gray-500 mb-6">Encourage students at your school to participate — help them understand the task and submit before the deadline.</p>
<div class="grid md:grid-cols-2 gap-4">
<?php if (!$rows): ?><div class="card p-8 text-center text-gray-500 md:col-span-2">No open challenges at the moment.</div><?php endif; ?>
<?php foreach ($rows as $c): ?>
  <div class="card p-5">
    <div class="flex justify-between items-start mb-2">
      <h3 class="font-semibold text-gray-900"><?= e($c['title']) ?></h3>
      <span class="px-2 py-1 rounded-full bg-yellow-100 text-yellow-800 text-xs font-semibold"><?= (int)$c['points'] ?> pts</span>
    </div>
    <p class="text-sm text-gray-600"><?= e(mb_strimwidth($c['description'], 0, 200, '…')) ?></p>
    <div class="text-xs text-gray-400 mt-3 flex flex-wrap gap-3">
      <span>⏰ Deadline: <?= e($c['end_date'] ?? '—') ?></span>
      <span>📥 <?= (int)$c['submissions'] ?> submissions so far</span>
      <span class="capitalize">📤 Submit via: <?= e(str_replace('_', ' ', $c['submission_type'])) ?></span>
    </div>
  </div>
<?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/../includes/app_footer.php'; ?>
