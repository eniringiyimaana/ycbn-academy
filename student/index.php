<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
if (!$student) { flash('Student profile not found.', 'error'); redirect('logout.php'); }
$pageTitle = 'Dashboard';
$sid = (int)$student['id'];

// --- Gather dashboard data ---
$membership  = active_membership($sid);
$planSlug    = student_plan_slug($sid);
$isMinorBlocked = minor_without_consent($student);

$totalLessons = (int)db()->query("SELECT COUNT(*) FROM lessons WHERE status='published'")->fetchColumn();
$stmt = db()->prepare('SELECT COUNT(*) FROM lesson_progress WHERE student_id = ? AND completed_at IS NOT NULL');
$stmt->execute([$sid]);
$doneLessons = (int)$stmt->fetchColumn();
$lessonPct = $totalLessons > 0 ? round($doneLessons / $totalLessons * 100) : 0;

$stmt = db()->prepare("SELECT COUNT(*) FROM assignments a WHERE a.status='published' AND (a.level='all' OR a.level = ?)
                       AND NOT EXISTS (SELECT 1 FROM assignment_submissions s WHERE s.assignment_id = a.id AND s.student_id = ?)");
$stmt->execute([$student['academy_level'], $sid]);
$pendingAssignments = (int)$stmt->fetchColumn();

$stmt = db()->prepare("SELECT * FROM events WHERE status='published' AND event_date >= CURDATE() ORDER BY event_date LIMIT 3");
$stmt->execute();
$upcomingEvents = $stmt->fetchAll();

$stmt = db()->prepare("SELECT ms.*, u.first_name, u.last_name FROM mentor_sessions ms
                       JOIN mentors m ON m.id = ms.mentor_id JOIN users u ON u.id = m.user_id
                       WHERE ms.mentor_id IN (SELECT mentor_id FROM mentorship_members WHERE student_id = ?)
                         AND ms.status = 'scheduled' AND ms.scheduled_at >= NOW() ORDER BY ms.scheduled_at LIMIT 3");
$stmt->execute([$sid]);
$mentorSessions = $stmt->fetchAll();

$stmt = db()->prepare("SELECT * FROM leadership_challenges WHERE status='open' ORDER BY end_date LIMIT 3");
$stmt->execute();
$challenges = $stmt->fetchAll();

$stmt = db()->prepare("SELECT * FROM opportunities WHERE status='published' ORDER BY posted_at DESC LIMIT 3");
$stmt->execute();
$opps = $stmt->fetchAll();

$stmt = db()->prepare("SELECT * FROM certificates WHERE student_id = ? ORDER BY issued_at DESC");
$stmt->execute([$sid]);
$certs = $stmt->fetchAll();

$stmt = db()->prepare("SELECT b.*, sb.awarded_at FROM student_badges sb JOIN badges b ON b.id = sb.badge_id WHERE sb.student_id = ?");
$stmt->execute([$sid]);
$badges = $stmt->fetchAll();

// level progress
$t2 = (int)setting('level2_threshold', '300');
$t3 = (int)setting('level3_threshold', '800');
$pts = (int)$student['points_total'];
$levels = [
    ['discover', 'LEVEL 1 — DISCOVER', 0, $t2],
    ['develop', 'LEVEL 2 — DEVELOP', $t2, $t3],
    ['lead', 'LEVEL 3 — LEAD', $t3, max($t3, $pts)],
];
$levelIdx = ['discover' => 0, 'develop' => 1, 'lead' => 2][$student['academy_level']];
[$lk, $levelName, $lo, $hi] = $levels[$levelIdx];
$levelPct = $hi > $lo ? min(100, round(($pts - $lo) / ($hi - $lo) * 100)) : 100;

// onboarding checklist
$onboarding = [
    ['Create account', true],
    ['Complete profile', (int)$student['onboarding_step'] >= 2],
    ['Guardian consent', !minor_without_consent($student)],
    ['Baseline assessment', !empty($student['baseline_completed_at'])],
    ['Select membership', $membership !== null],
    ['Access dashboard', true],
];
$onboardingDone = count(array_filter(array_column($onboarding, 1)));

include dirname(__DIR__) . '/includes/app_header.php';
?>

<?php if ($isMinorBlocked): ?>
<div class="mb-5 rounded-2xl border-2 border-yellow-300 bg-yellow-50 p-4 text-sm text-yellow-800">
  🛡️ <strong>Safeguarding notice:</strong> because you are under 18, mentorship features unlock after your parent/guardian approves consent.
  Share this with your guardian: they can register at <a class="underline font-semibold" href="<?= url('register-parent.php') ?>">the parent page</a>.
</div>
<?php endif; ?>

<!-- Welcome -->
<div class="card p-6 bg-gradient-to-br from-brand-600 to-brand-800 text-white">
  <div class="flex flex-col sm:flex-row sm:items-center gap-4">
    <span class="w-16 h-16 rounded-2xl bg-white/15 flex items-center justify-center text-2xl font-black shrink-0">
      <?= e(strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1))) ?>
    </span>
    <div class="flex-1">
      <h2 class="text-xl sm:text-2xl font-black">Welcome, <?= e($user['first_name']) ?>! 👋</h2>
      <p class="text-brand-100 text-sm mt-1">
        <?php if ($membership): ?>
          <strong><?= e($membership['plan_name']) ?></strong>
          <?= $membership['ends_at'] ? ' · expires ' . e(date('d M Y', strtotime($membership['ends_at']))) : '' ?>
        <?php else: ?>
          Explorer (free) plan · <a class="underline font-semibold" href="<?= url('student/membership.php') ?>">upgrade to unlock more</a>
        <?php endif; ?>
      </p>
    </div>
    <div class="text-center sm:text-right">
      <div class="text-3xl font-black"><?= number_format($pts) ?></div>
      <div class="text-xs text-brand-100">points earned</div>
    </div>
  </div>
</div>

<!-- Onboarding -->
<?php if ($onboardingDone < count($onboarding)): ?>
<div class="card p-5 mt-5">
  <div class="flex items-center justify-between">
    <h3 class="font-bold text-sm">Getting started</h3>
    <span class="text-xs text-gray-400"><?= $onboardingDone ?>/<?= count($onboarding) ?> done</span>
  </div>
  <div class="progress-track mt-3"><div class="progress-fill" style="width: <?= round($onboardingDone / count($onboarding) * 100) ?>%"></div></div>
  <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2 mt-4 text-xs">
    <?php foreach ($onboarding as [$label, $done]): ?>
      <div class="flex items-center gap-1.5 <?= $done ? 'text-green-600' : 'text-gray-400' ?>">
        <span><?= $done ? '✅' : '⬜' ?></span><?= e($label) ?>
      </div>
    <?php endforeach; ?>
  </div>
  <?php if (empty($student['baseline_completed_at'])): ?>
    <a href="<?= url('student/assessment.php') ?>" class="btn-primary mt-4 text-sm">Take the baseline assessment →</a>
  <?php endif; ?>
</div>
<?php endif; ?>

<!-- Level journey -->
<div class="card p-6 mt-5">
  <h3 class="font-bold text-sm mb-4">Programme level</h3>
  <div class="flex items-center justify-between max-w-xl mx-auto">
    <?php foreach ($levels as $i => [$key, $name, , ]): ?>
      <div class="level-step flex-1">
        <div class="level-dot <?= $i < $levelIdx ? 'level-done' : ($i === $levelIdx ? 'level-active' : 'level-todo') ?>">
          <?= $i < $levelIdx ? '✓' : $i + 1 ?>
        </div>
        <span class="text-[10px] font-semibold mt-1.5 <?= $i === $levelIdx ? 'text-brand-700' : 'text-gray-400' ?>"><?= e(explode('—', $name)[1] ?? $name) ?></span>
      </div>
      <?php if ($i < 2): ?><div class="flex-1 h-0.5 <?= $i < $levelIdx ? 'bg-brand-600' : 'bg-gray-200' ?> -mt-5"></div><?php endif; ?>
    <?php endforeach; ?>
  </div>
  <div class="mt-5 max-w-xl mx-auto">
    <div class="flex justify-between text-xs text-gray-500 mb-1"><span><?= e($levelName) ?></span><span><?= $levelPct ?>%</span></div>
    <div class="progress-track"><div class="progress-fill" style="width: <?= $levelPct ?>%"></div></div>
    <?php if ($student['academy_level'] !== 'lead'): ?>
      <p class="text-xs text-gray-400 mt-2 text-center"><?= number_format(max(0, $hi - $pts)) ?> more points to reach the next level</p>
    <?php endif; ?>
  </div>
</div>

<!-- Quick stats -->
<div class="grid grid-cols-2 lg:grid-cols-4 gap-4 mt-5">
  <div class="card p-4"><div class="text-xs text-gray-400">Learning progress</div><div class="text-2xl font-black mt-1"><?= $lessonPct ?>%</div>
    <div class="progress-track mt-2"><div class="progress-fill" style="width: <?= $lessonPct ?>%"></div></div>
    <div class="text-xs text-gray-400 mt-1"><?= $doneLessons ?>/<?= $totalLessons ?> lessons</div></div>
  <a href="<?= url('student/assignments.php') ?>" class="card p-4 hover:shadow-md transition"><div class="text-xs text-gray-400">Pending assignments</div><div class="text-2xl font-black mt-1"><?= $pendingAssignments ?></div></a>
  <a href="<?= url('student/certificates.php') ?>" class="card p-4 hover:shadow-md transition"><div class="text-xs text-gray-400">Certificates</div><div class="text-2xl font-black mt-1"><?= count($certs) ?></div></a>
  <div class="card p-4"><div class="text-xs text-gray-400">Badges</div><div class="text-2xl font-black mt-1"><?= count($badges) ?></div>
    <div class="mt-1 text-sm"><?php foreach (array_slice($badges, 0, 5) as $b) echo e($b['icon'] ?? '🏅') . ' '; ?></div></div>
</div>

<div class="grid lg:grid-cols-2 gap-5 mt-5">
  <!-- Upcoming events -->
  <div class="card p-5">
    <div class="flex justify-between items-center mb-3"><h3 class="font-bold text-sm">Upcoming events</h3><a class="text-xs text-brand-700 font-semibold" href="<?= url('student/events.php') ?>">View all</a></div>
    <?php if (!$upcomingEvents): ?><p class="text-sm text-gray-400">No upcoming events.</p><?php endif; ?>
    <div class="space-y-3">
      <?php foreach ($upcomingEvents as $ev): ?>
      <div class="flex gap-3 items-center">
        <div class="w-11 h-11 rounded-xl bg-brand-50 text-brand-700 flex flex-col items-center justify-center shrink-0">
          <span class="text-sm font-black leading-none"><?= date('d', strtotime($ev['event_date'])) ?></span>
          <span class="text-[9px] font-bold uppercase"><?= date('M', strtotime($ev['event_date'])) ?></span>
        </div>
        <div class="min-w-0"><div class="text-sm font-semibold truncate"><?= e($ev['title']) ?></div>
          <div class="text-xs text-gray-400"><?= e(ucfirst($ev['mode'])) ?><?= $ev['start_time'] ? ' · ' . e(substr($ev['start_time'], 0, 5)) : '' ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- Mentor sessions -->
  <div class="card p-5">
    <div class="flex justify-between items-center mb-3"><h3 class="font-bold text-sm">Upcoming mentor sessions</h3><a class="text-xs text-brand-700 font-semibold" href="<?= url('student/mentorship.php') ?>">Mentorship</a></div>
    <?php if ($isMinorBlocked): ?>
      <p class="text-sm text-gray-400">🔒 Locked until guardian consent is approved.</p>
    <?php elseif (!$mentorSessions): ?>
      <p class="text-sm text-gray-400">No sessions scheduled yet.</p>
    <?php else: ?>
    <div class="space-y-3">
      <?php foreach ($mentorSessions as $ms): ?>
      <div class="flex gap-3 items-center">
        <span class="text-xl">🧑‍🏫</span>
        <div class="min-w-0"><div class="text-sm font-semibold truncate"><?= e($ms['title']) ?></div>
          <div class="text-xs text-gray-400"><?= e($ms['first_name'] . ' ' . $ms['last_name']) ?> · <?= e(date('D d M, H:i', strtotime($ms['scheduled_at']))) ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Active challenges -->
  <div class="card p-5">
    <div class="flex justify-between items-center mb-3"><h3 class="font-bold text-sm">Active challenges</h3><a class="text-xs text-brand-700 font-semibold" href="<?= url('student/challenges.php') ?>">View all</a></div>
    <?php if (!$challenges): ?><p class="text-sm text-gray-400">No open challenges right now.</p><?php endif; ?>
    <div class="space-y-3">
      <?php foreach ($challenges as $c): ?>
      <div class="flex gap-3 items-center">
        <span class="text-xl">🏆</span>
        <div class="min-w-0 flex-1"><div class="text-sm font-semibold truncate"><?= e($c['title']) ?></div>
          <div class="text-xs text-gray-400"><?= (int)$c['points'] ?> pts<?= $c['end_date'] ? ' · ends ' . e(date('d M', strtotime($c['end_date']))) : '' ?></div></div>
        <a href="<?= url('student/challenges.php#challenge-' . (int)$c['id']) ?>" class="text-xs btn-outline !min-h-[36px] !px-3 !py-1.5">Join</a>
      </div>
      <?php endforeach; ?>
    </div>
  </div>

  <!-- New opportunities -->
  <div class="card p-5">
    <div class="flex justify-between items-center mb-3"><h3 class="font-bold text-sm">New opportunities</h3><a class="text-xs text-brand-700 font-semibold" href="<?= url('student/opportunities.php') ?>">View all</a></div>
    <?php if (!$opps): ?><p class="text-sm text-gray-400">No opportunities posted yet.</p><?php endif; ?>
    <div class="space-y-3">
      <?php foreach ($opps as $o): ?>
      <div class="flex gap-3 items-center">
        <span class="text-xl">🔭</span>
        <div class="min-w-0"><div class="text-sm font-semibold truncate"><?= e($o['title']) ?></div>
          <div class="text-xs text-gray-400"><?= e(ucwords(str_replace('_', ' ', $o['category']))) ?><?= $o['deadline'] ? ' · deadline ' . e(date('d M', strtotime($o['deadline']))) : '' ?></div></div>
      </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>

<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
