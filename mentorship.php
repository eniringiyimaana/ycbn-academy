<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Mentorship';
$mentors = [];
try {
    $mentors = db()->query(
        "SELECT m.*, u.first_name, u.last_name, cc.name AS category
         FROM mentors m JOIN users u ON u.id = m.user_id
         LEFT JOIN career_categories cc ON cc.id = m.career_category_id
         WHERE m.verification_status = 'verified' ORDER BY m.created_at DESC LIMIT 12"
    )->fetchAll();
} catch (Throwable $e) {}
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black">Mentorship Hub</h1>
    <p class="text-gray-500 mt-2 max-w-2xl">Every Academy Member is matched with a verified professional mentor for guidance, career planning and leadership coaching. For students under 18, mentorship begins only after guardian consent is recorded — your child's safety comes first.</p>

    <div class="grid sm:grid-cols-3 gap-5 mt-10">
      <div class="card p-6"><div class="text-2xl">✅</div><h3 class="font-bold mt-2 text-sm">Verified mentors</h3><p class="text-xs text-gray-500 mt-1">Every mentor is vetted and verified before working with students.</p></div>
      <div class="card p-6"><div class="text-2xl">🛡️</div><h3 class="font-bold mt-2 text-sm">Safeguarding first</h3><p class="text-xs text-gray-500 mt-1">Consent controls, supervised sessions, and a safeguarding reporting channel.</p></div>
      <div class="card p-6"><div class="text-2xl">🔒</div><h3 class="font-bold mt-2 text-sm">Privacy protected</h3><p class="text-xs text-gray-500 mt-1">Private contact details are never exposed; sessions happen through the platform.</p></div>
    </div>

    <h2 class="font-bold text-xl mt-14">Meet some of our mentors</h2>
    <?php if (!$mentors): ?>
      <p class="text-gray-400 mt-4">Mentor profiles will appear here soon.</p>
    <?php else: ?>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-6">
      <?php foreach ($mentors as $m): ?>
      <div class="card p-5 text-center">
        <span class="inline-flex w-14 h-14 rounded-full bg-brand-100 text-brand-700 font-bold items-center justify-center text-lg">
          <?= e(strtoupper(substr($m['first_name'],0,1).substr($m['last_name'],0,1))) ?>
        </span>
        <div class="font-bold mt-3 text-sm"><?= e($m['first_name'] . ' ' . $m['last_name']) ?></div>
        <div class="text-xs text-gray-500"><?= e($m['profession'] ?? '') ?><?= $m['organisation'] ? ' · ' . e($m['organisation']) : '' ?></div>
        <?php if ($m['category']): ?><div class="mt-2 text-xs text-brand-700 font-semibold"><?= e($m['category']) ?></div><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
    <div class="text-center mt-12"><a href="<?= url('register.php') ?>" class="btn-primary px-10">Get a mentor</a></div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
