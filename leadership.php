<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Leadership Academy';
include __DIR__ . '/includes/header.php';
$modules = ['Self-leadership','Communication','Public speaking','Teamwork','Decision-making','Problem-solving','Conflict management','Ethics','Student leadership','Community leadership','Entrepreneurship','Digital leadership'];
?>
<section class="py-16">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black">Leadership Academy</h1>
    <p class="text-gray-500 mt-2 max-w-2xl">Twelve practical modules, each with video, text lessons, resources, quizzes and assignments — growing students from self-leadership to community leadership.</p>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-10">
      <?php foreach ($modules as $i => $m): ?>
      <div class="card p-5 flex items-start gap-3">
        <span class="w-9 h-9 shrink-0 rounded-xl bg-brand-100 text-brand-700 font-bold flex items-center justify-center text-sm"><?= $i + 1 ?></span>
        <div><div class="font-semibold text-sm"><?= e($m) ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-12"><a href="<?= url('register.php') ?>" class="btn-primary px-10">Start learning</a></div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
