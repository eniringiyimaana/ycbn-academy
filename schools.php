<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'School Partnerships';
$schools = [];
try { $schools = db()->query("SELECT name, district, location FROM schools WHERE partnership_status='active' ORDER BY name")->fetchAll(); } catch (Throwable $e) {}
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black">School Partnerships</h1>
    <p class="text-gray-500 mt-2 max-w-2xl">Partner schools bring the Academy to their students, nominate 2–5 school ambassadors and track participation through a dedicated school dashboard.</p>

    <div class="grid sm:grid-cols-2 gap-5 mt-10">
      <div class="card p-6">
        <h3 class="font-bold">For schools</h3>
        <ul class="mt-3 space-y-2 text-sm text-gray-600">
          <li>✓ Free career &amp; leadership content for your students</li>
          <li>✓ Ambassador leadership development</li>
          <li>✓ Participation reports for school leadership</li>
          <li>✓ Priority access to events and opportunities</li>
        </ul>
      </div>
      <div class="card p-6 bg-brand-50">
        <h3 class="font-bold text-brand-800">Become a partner school</h3>
        <p class="text-sm text-gray-600 mt-2">Write to us at <strong><?= e(setting('contact_email')) ?></strong> or call <strong><?= e(setting('contact_phone')) ?></strong> to start a partnership conversation.</p>
        <a href="<?= url('contact.php') ?>" class="btn-primary mt-4">Contact us</a>
      </div>
    </div>

    <?php if ($schools): ?>
    <h2 class="font-bold text-xl mt-14">Partner schools</h2>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-6">
      <?php foreach ($schools as $s): ?>
      <div class="card p-4 flex items-center gap-3">
        <span class="text-2xl">🏫</span>
        <div><div class="font-semibold text-sm"><?= e($s['name']) ?></div><div class="text-xs text-gray-400"><?= e(trim(($s['location'] ?? '') . ($s['district'] ? ', ' . $s['district'] : ''), ', ')) ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
