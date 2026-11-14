<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Home';
include __DIR__ . '/includes/header.php';

// Live public stats (safe aggregates only)
$stats = ['students' => 0, 'schools' => 0, 'mentors' => 0, 'opportunities' => 0, 'events' => 0];
try {
    $stats['students']      = (int)db()->query("SELECT COUNT(*) FROM students WHERE status='active'")->fetchColumn();
    $stats['schools']       = (int)db()->query("SELECT COUNT(*) FROM schools WHERE partnership_status='active'")->fetchColumn();
    $stats['mentors']       = (int)db()->query("SELECT COUNT(*) FROM mentors WHERE verification_status='verified'")->fetchColumn();
    $stats['opportunities'] = (int)db()->query("SELECT COUNT(*) FROM opportunities WHERE status='published'")->fetchColumn();
    $stats['events']        = (int)db()->query("SELECT COUNT(*) FROM events WHERE status='published' AND event_date >= CURDATE()")->fetchColumn();
} catch (Throwable $e) {}

$plans = [];
$upcoming = [];
$weekly = [];
try {
    $plans = db()->query('SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY sort_order')->fetchAll();
    $upcoming = db()->query("SELECT * FROM events WHERE status='published' AND event_date >= CURDATE() ORDER BY event_date LIMIT 3")->fetchAll();
    $weekly = db()->query("SELECT * FROM weekly_activities WHERE status='published' ORDER BY day_of_week")->fetchAll();
} catch (Throwable $e) {}
?>

<!-- HERO -->
<section class="relative overflow-hidden bg-ink-900 text-white">
  <div class="absolute inset-0 bg-gradient-to-br from-brand-700 via-brand-600 to-teal-600"></div>
  <div class="absolute -top-24 -right-24 w-96 h-96 rounded-full bg-brand-300/25 blur-3xl"></div>
  <div class="absolute -bottom-32 -left-24 w-96 h-96 rounded-full bg-teal-300/20 blur-3xl"></div>
  <div class="relative container-x py-20 sm:py-28">
    <div class="grid lg:grid-cols-12 gap-12 items-center">
      <div class="lg:col-span-7">
        <span class="inline-flex items-center gap-2 rounded-full bg-white/10 ring-1 ring-white/20 px-4 py-1.5 text-[11px] font-bold uppercase tracking-[0.16em] backdrop-blur">
          <span class="h-1.5 w-1.5 rounded-full bg-accent-400"></span> Youth Capacity Building Network
        </span>
        <h1 class="mt-6 font-display font-extrabold tracking-tight text-4xl sm:text-6xl leading-[1.05]">
          Student Career &amp; <span class="bg-gradient-to-r from-white via-brand-100 to-teal-200 bg-clip-text text-transparent">Leadership Academy</span>
        </h1>
        <p class="mt-6 text-lg sm:text-xl font-semibold text-white/95">“<?= e(setting('slogan', 'Discover Your Path. Build Your Skills. Lead Your Future.')) ?>”</p>
        <p class="mt-4 max-w-2xl text-white/75">
          A practical career guidance, leadership and mentorship programme helping young people in Uganda discover opportunities, develop real skills and prepare to lead.
        </p>
        <div class="mt-8 flex flex-col sm:flex-row gap-3">
          <a href="<?= url('register.php') ?>" class="btn bg-white text-brand-700 hover:bg-brand-50 text-base px-8 shadow-xl">Join the Academy <i class="fa-solid fa-arrow-right text-xs"></i></a>
          <a href="<?= url('academy.php') ?>" class="btn border-2 border-white/40 text-white hover:bg-white/10 text-base px-8">Explore Programme</a>
        </div>
      </div>
      <div class="lg:col-span-5 hidden lg:flex justify-center">
        <div class="relative">
          <div class="absolute inset-0 rounded-full bg-white/10 blur-2xl"></div>
          <img src="<?= asset('images/logo-full-light.png') ?>" alt="<?= e(setting('org_name', ORG_NAME)) ?>" class="relative h-72 w-auto drop-shadow-2xl">
        </div>
      </div>
    </div>

    <dl class="mt-16 grid grid-cols-2 sm:grid-cols-5 gap-4">
      <?php foreach ([['Students', $stats['students']], ['Partner Schools', $stats['schools']], ['Verified Mentors', $stats['mentors']], ['Opportunities', $stats['opportunities']], ['Upcoming Events', $stats['events']]] as [$label, $val]): ?>
      <div class="rounded-2xl bg-white/10 ring-1 ring-white/15 backdrop-blur px-4 py-5 text-center">
        <dd class="font-display font-extrabold text-3xl"><?= number_format($val) ?></dd>
        <dt class="mt-1 text-[11px] uppercase tracking-wider text-white/70"><?= e($label) ?></dt>
      </div>
      <?php endforeach; ?>
    </dl>
  </div>
</section>

<!-- WHY YCBN -->
<section class="py-16 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h2 class="text-2xl sm:text-3xl font-bold text-center">Why YCBN Academy?</h2>
    <p class="text-center text-gray-500 mt-2 max-w-xl mx-auto">Everything a young person needs to move from confusion to a clear career path.</p>
    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-5 mt-10">
      <?php
      $why = [
        ['🧭', 'Career Discovery', 'Explore careers, subjects and pathways with guided assessments and real career profiles.'],
        ['⭐', 'Leadership Academy', 'Twelve practical modules from self-leadership to community leadership.'],
        ['🧑‍🏫', 'Mentorship Hub', 'Connect with verified professionals who guide your journey.'],
        ['🔭', 'Opportunities Hub', 'Scholarships, competitions, internships and youth programmes in one place.'],
      ];
      foreach ($why as [$icon, $title, $text]): ?>
      <div class="card p-6 hover:shadow-md transition">
        <div class="text-3xl"><?= $icon ?></div>
        <h3 class="font-bold mt-3"><?= e($title) ?></h3>
        <p class="text-sm text-gray-500 mt-2 leading-relaxed"><?= e($text) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- WEEKLY ACADEMY -->
<section class="py-16 bg-gray-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h2 class="text-2xl sm:text-3xl font-bold text-center">The Weekly Academy</h2>
    <p class="text-center text-gray-500 mt-2">A simple rhythm that keeps every student growing, every single week.</p>
    <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 mt-10">
      <?php
      $days = ['Mon','Tue','Wed','Thu','Fri','Sat','Sun'];
      foreach ($weekly as $w): ?>
      <div class="card p-4 text-center">
        <div class="text-xs font-bold text-brand-600 uppercase tracking-wide"><?= e($days[$w['day_of_week'] - 1] ?? '') ?></div>
        <div class="font-bold text-sm mt-1"><?= e($w['theme']) ?></div>
        <p class="text-xs text-gray-500 mt-1 hidden sm:block"><?= e($w['description']) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- MEMBERSHIP PLANS (teaser) -->
<section class="py-16 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h2 class="text-2xl sm:text-3xl font-bold text-center">Membership Plans</h2>
    <p class="text-center text-gray-500 mt-2">Start free. Upgrade when you are ready for more.</p>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mt-10">
      <?php foreach (array_slice($plans, 0, 3) as $plan): ?>
      <div class="card p-6 flex flex-col <?= $plan['slug'] === 'academy_member' ? 'ring-2 ring-brand-600' : '' ?>">
        <h3 class="font-bold text-lg"><?= e($plan['name']) ?></h3>
        <div class="mt-2 text-3xl font-black text-brand-700">
          <?= $plan['price'] > 0 ? format_money($plan['price'], $plan['currency']) : 'FREE' ?>
          <?php if ($plan['billing_cycle'] === 'monthly'): ?><span class="text-sm font-medium text-gray-400">/month</span><?php endif; ?>
        </div>
        <ul class="mt-4 space-y-2 text-sm text-gray-600 flex-1">
          <?php foreach (array_filter(array_map('trim', explode("\n", (string)$plan['benefits']))) as $b): ?>
            <li class="flex gap-2"><span class="text-brand-600">✓</span><?= e($b) ?></li>
          <?php endforeach; ?>
        </ul>
        <a href="<?= url('register.php?plan=' . urlencode($plan['slug'])) ?>" class="btn-primary mt-6 w-full">JOIN NOW</a>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="text-center mt-8"><a href="<?= url('membership.php') ?>" class="btn-outline">View all plans</a></div>
  </div>
</section>

<!-- STUDENT JOURNEY -->
<section class="py-16 bg-gray-50">
  <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
    <h2 class="text-2xl sm:text-3xl font-bold">Your Journey</h2>
    <div class="mt-10 flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-0">
      <?php
      $journey = ['Register', 'Assessment', 'DISCOVER', 'DEVELOP', 'LEAD', 'Project', 'Certificate', 'Alumni'];
      foreach ($journey as $i => $step): ?>
        <div class="flex items-center">
          <div class="flex flex-col items-center">
            <div class="w-11 h-11 rounded-full <?= $i < 2 ? 'bg-brand-100 text-brand-700' : ($i >= 2 && $i <= 4 ? 'bg-brand-600 text-white' : 'bg-gray-800 text-white') ?> flex items-center justify-center font-bold text-xs"><?= $i + 1 ?></div>
            <span class="text-[11px] font-semibold mt-1.5 whitespace-nowrap"><?= e($step) ?></span>
          </div>
          <?php if ($i < count($journey) - 1): ?><div class="hidden sm:block w-6 lg:w-10 h-0.5 bg-gray-300 mx-1 mb-5"></div><?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- AMBASSADORS -->
<section class="py-16 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid lg:grid-cols-2 gap-10 items-center">
    <div>
      <h2 class="text-2xl sm:text-3xl font-bold">School Ambassador Programme</h2>
      <p class="text-gray-500 mt-4 leading-relaxed">
        Every partner school nominates 2–5 student ambassadors who mobilise fellow students, share opportunities,
        coordinate challenges and report on school engagement. Ambassadors build real leadership experience while
        opening doors for their schoolmates.
      </p>
      <a href="<?= url('schools.php') ?>" class="btn-primary mt-6">Partner with us</a>
    </div>
    <div class="card p-6 bg-gradient-to-br from-brand-50 to-white">
      <h3 class="font-bold text-brand-800">What ambassadors do</h3>
      <ul class="mt-4 space-y-3 text-sm text-gray-600">
        <li class="flex gap-3"><span>📣</span> Mobilise students to join and stay active in the Academy</li>
        <li class="flex gap-3"><span>🔭</span> Share scholarships, competitions and events with their school</li>
        <li class="flex gap-3"><span>🏆</span> Coordinate weekly leadership challenges on campus</li>
        <li class="flex gap-3"><span>📑</span> Submit monthly school engagement reports</li>
      </ul>
    </div>
  </div>
</section>

<!-- TESTIMONIALS -->
<section class="py-16 bg-gray-50">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h2 class="text-2xl sm:text-3xl font-bold text-center">What Students Say</h2>
    <div class="grid sm:grid-cols-3 gap-5 mt-10">
      <?php
      $testimonials = [
        ['“The baseline assessment helped me see that engineering fits how I think. I finally have a plan.”', 'S.4 Student, Kampala'],
        ['“Mentor Thursday is my favourite day. My mentor helped me write my first CV.”', 'Academy Member, Jinja'],
        ['“I led my first study group through the weekly challenge. I never thought I could lead.”', 'Leadership Plus Member, Mbarara'],
      ];
      foreach ($testimonials as [$quote, $who]): ?>
      <div class="card p-6">
        <p class="text-gray-600 text-sm leading-relaxed"><?= e($quote) ?></p>
        <p class="mt-4 text-xs font-semibold text-brand-700"><?= e($who) ?></p>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<!-- UPCOMING EVENTS -->
<?php if ($upcoming): ?>
<section class="py-16 bg-white">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h2 class="text-2xl sm:text-3xl font-bold text-center">Upcoming Events</h2>
    <div class="grid sm:grid-cols-3 gap-5 mt-10">
      <?php foreach ($upcoming as $ev): ?>
      <div class="card p-6">
        <span class="text-xs font-bold text-brand-600 uppercase tracking-wide"><?= e($ev['category'] ?? 'Event') ?> · <?= e(ucfirst($ev['mode'])) ?></span>
        <h3 class="font-bold mt-2"><?= e($ev['title']) ?></h3>
        <p class="text-sm text-gray-500 mt-1"><?= e(date('D, d M Y', strtotime($ev['event_date']))) ?><?= $ev['start_time'] ? ' · ' . e(substr($ev['start_time'], 0, 5)) : '' ?></p>
        <a href="<?= url('events.php') ?>" class="btn-outline mt-4 w-full">Details</a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>

<!-- CTA -->
<section class="py-16 bg-gradient-to-br from-brand-700 to-brand-900 text-white text-center">
  <div class="max-w-3xl mx-auto px-4">
    <h2 class="text-2xl sm:text-3xl font-bold">Ready to discover your path?</h2>
    <p class="mt-3 text-brand-100">Join the YCBN Student Career &amp; Leadership Academy today — it starts free.</p>
    <a href="<?= url('register.php') ?>" class="btn bg-white text-brand-700 hover:bg-brand-50 mt-6 text-base px-10">JOIN THE ACADEMY</a>
  </div>
</section>

<?php include __DIR__ . '/includes/footer.php'; ?>
