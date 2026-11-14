<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'About YCBN';
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black">About <?= e(setting('org_name', ORG_NAME)) ?></h1>
    <p class="mt-6 text-gray-600 leading-relaxed">
      <?= e(setting('org_description', 'Youth Capacity Building Network (YCBN) is a youth-led organisation working with young people, communities and schools in Uganda.')) ?>
    </p>
    <p class="mt-4 text-gray-600 leading-relaxed">
      The <strong>YCBN Student Career &amp; Leadership Academy</strong> is our flagship programme: a structured,
      week-by-week journey combining career discovery, leadership training, mentorship, real opportunities and
      recognised certification.
    </p>
    <div class="grid sm:grid-cols-3 gap-5 mt-10">
      <div class="card p-6"><div class="text-3xl">🎯</div><h3 class="font-bold mt-3">Our Mission</h3><p class="text-sm text-gray-500 mt-2"><?= e(setting('mission', 'Equip every young person with the clarity, skills and confidence to lead their future.')) ?></p></div>
      <div class="card p-6"><div class="text-3xl">👁️</div><h3 class="font-bold mt-3">Our Vision</h3><p class="text-sm text-gray-500 mt-2"><?= e(setting('vision', 'A generation of purpose-driven young leaders transforming their communities.')) ?></p></div>
      <div class="card p-6"><div class="text-3xl">🛡️</div><h3 class="font-bold mt-3">Safeguarding</h3><p class="text-sm text-gray-500 mt-2">The safety of minors comes first. All mentors are verified, and guardian consent is required for students under 18.</p></div>
    </div>
    <div class="card p-6 mt-8 bg-brand-50">
      <h3 class="font-bold text-brand-800">Contact us</h3>
      <p class="text-sm text-gray-600 mt-2"><?= e(setting('contact_email')) ?> · <?= e(setting('contact_phone')) ?> · <?= e(setting('address')) ?></p>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
