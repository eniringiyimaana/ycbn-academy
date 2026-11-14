<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Events';
$events = [];
try {
    $events = db()->query("SELECT * FROM events WHERE status='published' ORDER BY (event_date < CURDATE()), event_date ASC LIMIT 30")->fetchAll();
} catch (Throwable $e) {}
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black">Events</h1>
    <p class="text-gray-500 mt-2">Masterclasses, workshops and career talks — virtual, physical and hybrid.</p>
    <?php if (!$events): ?>
      <p class="text-gray-400 mt-8">No events published yet. Check back soon.</p>
    <?php else: ?>
    <div class="space-y-4 mt-8">
      <?php foreach ($events as $ev): $past = strtotime($ev['event_date']) < strtotime('today'); ?>
      <div class="card p-5 flex flex-col sm:flex-row sm:items-center gap-4 <?= $past ? 'opacity-60' : '' ?>">
        <div class="w-16 shrink-0 text-center rounded-2xl bg-brand-50 py-2">
          <div class="text-2xl font-black text-brand-700"><?= e(date('d', strtotime($ev['event_date']))) ?></div>
          <div class="text-xs font-bold text-brand-600 uppercase"><?= e(date('M', strtotime($ev['event_date']))) ?></div>
        </div>
        <div class="flex-1">
          <div class="flex flex-wrap items-center gap-2">
            <h3 class="font-bold"><?= e($ev['title']) ?></h3>
            <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-600"><?= e(ucfirst($ev['mode'])) ?></span>
            <?php if ($past): ?><span class="text-xs px-2 py-0.5 rounded-full bg-gray-200 text-gray-500">Past</span><?php endif; ?>
          </div>
          <p class="text-sm text-gray-500 mt-1"><?= e(mb_strimwidth((string)$ev['description'], 0, 150, '…')) ?></p>
          <p class="text-xs text-gray-400 mt-1">
            <?= $ev['start_time'] ? e(substr($ev['start_time'], 0, 5)) . ($ev['end_time'] ? '–' . e(substr($ev['end_time'], 0, 5)) : '') : '' ?>
            <?= $ev['speaker'] ? ' · Speaker: ' . e($ev['speaker']) : '' ?>
            <?= $ev['venue'] ? ' · ' . e($ev['venue']) : '' ?>
          </p>
        </div>
        <?php if (!$past): ?>
        <a href="<?= url(is_logged_in() ? 'student/events.php' : 'login.php') ?>" class="btn-primary shrink-0">Register</a>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
