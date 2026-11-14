<?php
// ambassador/opportunities.php — Opportunities for ambassadors to share
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('school_ambassador', 'super_admin', 'school_admin');

$opps = db()->query("SELECT * FROM opportunities WHERE status = 'published' ORDER BY deadline IS NULL, deadline ASC, posted_at DESC LIMIT 60")->fetchAll();
$pageTitle = 'Opportunities to Share';
require_once __DIR__ . '/../includes/app_header.php';
?>
<h1 class="text-2xl font-bold text-gray-900 mb-2">Share these opportunities</h1>
<p class="text-gray-500 mb-6">Copy the details and share them with students at your school — notice boards, class talks, WhatsApp groups.</p>
<div class="space-y-4">
<?php if (!$opps): ?><div class="card p-8 text-center text-gray-500">No published opportunities right now.</div><?php endif; ?>
<?php foreach ($opps as $o): ?>
  <div class="card p-5">
    <div class="flex flex-wrap justify-between gap-2 mb-1">
      <h3 class="font-semibold text-gray-900"><?= e($o['title']) ?></h3>
      <span class="inline-flex px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-700"><?= e(ucfirst(str_replace('_', ' ', $o['category']))) ?></span>
    </div>
    <p class="text-sm text-gray-600"><?= e(mb_strimwidth($o['description'], 0, 220, '…')) ?></p>
    <div class="text-xs text-gray-400 mt-2 flex flex-wrap gap-3">
      <?php if ($o['organisation']): ?><span>🏢 <?= e($o['organisation']) ?></span><?php endif; ?>
      <?php if ($o['location']): ?><span>📍 <?= e($o['location']) ?></span><?php endif; ?>
      <?php if ($o['deadline']): ?><span>⏰ Deadline: <?= e($o['deadline']) ?></span><?php endif; ?>
    </div>
    <?php if ($o['application_url']): ?><a href="<?= e($o['application_url']) ?>" target="_blank" rel="noopener" class="text-sm text-brand-600 hover:underline mt-2 inline-block">Application link →</a><?php endif; ?>
  </div>
<?php endforeach; ?>
</div>
<?php require_once __DIR__ . '/../includes/app_footer.php'; ?>
