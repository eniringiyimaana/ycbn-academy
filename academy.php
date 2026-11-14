<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Academy Overview';
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black">The Academy</h1>
    <p class="mt-4 text-gray-600 leading-relaxed">
      The YCBN Student Career &amp; Leadership Academy is a structured programme that takes students on a guided
      journey through three levels — <strong>DISCOVER</strong>, <strong>DEVELOP</strong> and <strong>LEAD</strong> —
      ending with a practical project, certification and entry into the YCBN Alumni Network.
    </p>

    <div class="mt-10 space-y-6">
      <div class="card p-6 border-l-4 border-brand-500">
        <h2 class="font-bold text-lg">🧭 Level 1 — DISCOVER</h2>
        <p class="text-sm text-gray-500 mt-2">Baseline career &amp; leadership assessment, career exploration, self-awareness and goal setting.</p>
      </div>
      <div class="card p-6 border-l-4 border-brand-600">
        <h2 class="font-bold text-lg">🛠️ Level 2 — DEVELOP</h2>
        <p class="text-sm text-gray-500 mt-2">Communication, digital and entrepreneurial skills; mentorship; weekly leadership challenges.</p>
      </div>
      <div class="card p-6 border-l-4 border-brand-700">
        <h2 class="font-bold text-lg">⭐ Level 3 — LEAD</h2>
        <p class="text-sm text-gray-500 mt-2">Student and community leadership, practical projects, career planning and certification.</p>
      </div>
    </div>

    <h2 class="font-bold text-xl mt-12">How the week works</h2>
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 mt-6">
      <?php
      $week = [['Mon','Career Monday'],['Tue','Skills Tuesday'],['Wed','Leadership Challenge'],['Thu','Mentor Thursday'],['Fri','Opportunity Friday'],['Sat','Academy Live'],['Sun','Reflection']];
      foreach ($week as [$d, $t]): ?>
        <div class="card p-4 text-center"><div class="text-xs font-bold text-brand-600 uppercase"><?= $d ?></div><div class="font-semibold text-xs mt-1"><?= $t ?></div></div>
      <?php endforeach; ?>
    </div>

    <div class="mt-12 text-center">
      <a href="<?= url('register.php') ?>" class="btn-primary px-10">Start your journey</a>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
