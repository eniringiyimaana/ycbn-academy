<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Membership Plans';
include __DIR__ . '/includes/header.php';
$plans = [];
try { $plans = db()->query('SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY sort_order')->fetchAll(); } catch (Throwable $e) {}
?>
<section class="py-16 bg-gray-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black text-center">Membership Plans</h1>
    <p class="text-center text-gray-500 mt-2">Transparent pricing. Start free — upgrade any time.</p>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 mt-12">
      <?php foreach ($plans as $plan):
        $popular = $plan['slug'] === 'academy_member'; ?>
      <div class="card p-6 flex flex-col relative <?= $popular ? 'ring-2 ring-brand-600' : '' ?>">
        <?php if ($popular): ?><span class="absolute -top-3 left-1/2 -translate-x-1/2 bg-brand-600 text-white text-xs font-bold px-3 py-1 rounded-full">MOST POPULAR</span><?php endif; ?>
        <h3 class="font-bold text-lg"><?= e($plan['name']) ?></h3>
        <div class="mt-2 text-3xl font-black text-brand-700">
          <?= $plan['price'] > 0 ? format_money($plan['price'], $plan['currency']) : 'FREE' ?>
          <?php if ($plan['billing_cycle'] === 'monthly'): ?><span class="text-sm font-medium text-gray-400">/month</span>
          <?php elseif ($plan['billing_cycle'] === 'one_off'): ?><span class="text-sm font-medium text-gray-400">one-off</span><?php endif; ?>
        </div>
        <p class="text-sm text-gray-500 mt-2"><?= e($plan['description'] ?? '') ?></p>
        <ul class="mt-4 space-y-2 text-sm text-gray-600 flex-1">
          <?php foreach (array_filter(array_map('trim', explode("\n", (string)$plan['benefits']))) as $b): ?>
            <li class="flex gap-2"><span class="text-brand-600 font-bold">✓</span><?= e($b) ?></li>
          <?php endforeach; ?>
        </ul>
        <a href="<?= url('register.php?plan=' . urlencode($plan['slug'])) ?>" class="btn-primary mt-6 w-full">JOIN NOW</a>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="card p-6 mt-10 max-w-3xl mx-auto bg-brand-50">
      <h3 class="font-bold text-brand-800">💳 How payment works</h3>
      <p class="text-sm text-gray-600 mt-2 leading-relaxed"><?= e(setting('payment_instructions', '')) ?></p>
      <p class="text-xs text-gray-500 mt-2">All payments are made to official organisational merchant references — never to personal accounts. Every verified payment receives a printable receipt.</p>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
