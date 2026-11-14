<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Programme Pillars';
include __DIR__ . '/includes/header.php';
$pillars = [
  ['🧭','Career Discovery','Career exploration, subject and course selection, university and TVET pathways, employability, digital and emerging careers.','careers.php'],
  ['⭐','Leadership Academy','Self-leadership, communication, public speaking, teamwork, decision-making, ethics, student and community leadership.','leadership.php'],
  ['🧑‍🏫','Mentorship','Verified professionals guide students through one-to-one and small-group sessions with safeguarding built in.','mentorship.php'],
  ['🔭','Opportunities','Scholarships, competitions, internships, volunteering, fellowships and youth programmes — curated weekly.','opportunities.php'],
  ['🏫','School Partnerships','Schools join the Academy, nominate ambassadors and track participation of their students.','schools.php'],
  ['🎪','Events & Masterclasses','Weekly virtual masterclasses, workshops and career talks — virtual, physical and hybrid.','events.php'],
];
?>
<section class="py-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black text-center">Programme Pillars</h1>
    <p class="text-center text-gray-500 mt-2 max-w-xl mx-auto">Six pillars that work together to move a student from uncertainty to leadership.</p>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mt-10">
      <?php foreach ($pillars as [$icon, $title, $text, $link]): ?>
      <a href="<?= url($link) ?>" class="card p-6 hover:shadow-md transition block">
        <div class="text-3xl"><?= $icon ?></div>
        <h3 class="font-bold mt-3"><?= e($title) ?></h3>
        <p class="text-sm text-gray-500 mt-2 leading-relaxed"><?= e($text) ?></p>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
