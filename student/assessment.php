<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$sid     = (int)$student['id'];
$pageTitle = 'Career & Leadership Assessment';

$assessment = db()->query("SELECT * FROM career_assessments WHERE is_active = 1 ORDER BY id LIMIT 1")->fetch();
if (!$assessment) { flash('No assessment is currently available.', 'error'); redirect('student/'); }

// Latest result
$stmt = db()->prepare('SELECT * FROM assessment_results WHERE student_id = ? AND assessment_id = ? ORDER BY created_at DESC LIMIT 1');
$stmt->execute([$sid, $assessment['id']]);
$latest = $stmt->fetch() ?: null;

$retakeDays = (int)($assessment['retake_days'] ?: setting('assessment_retake_days', '90'));
$canRetake  = !$latest || (time() - strtotime($latest['created_at'])) > $retakeDays * 86400;
$nextRetake = $latest && !$canRetake ? date('d M Y', strtotime($latest['created_at']) + $retakeDays * 86400) : null;

// --- Handle submission ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canRetake) {
    csrf_verify();
    $answers = $_POST['q'] ?? [];          // question_id => option_id
    $questions = db()->prepare('SELECT COUNT(*) FROM assessment_questions WHERE assessment_id = ?');
    $questions->execute([$assessment['id']]);
    $qCount = (int)$questions->fetchColumn();

    if (count($answers) < $qCount) {
        flash('Please answer all questions before submitting.', 'error');
        redirect('student/assessment.php');
    }

    // Score: sum category weights from chosen options
    $scores = [];
    $optStmt = db()->prepare('SELECT ao.id, ao.weights FROM assessment_options ao JOIN assessment_questions aq ON aq.id = ao.question_id WHERE ao.id = ? AND aq.assessment_id = ?');
    $validAnswers = [];
    foreach ($answers as $qid => $oid) {
        $optStmt->execute([(int)$oid, $assessment['id']]);
        $opt = $optStmt->fetch();
        if (!$opt) continue;
        $validAnswers[] = [(int)$qid, (int)$oid];
        foreach ((json_decode($opt['weights'], true) ?: []) as $cat => $w) {
            $scores[$cat] = ($scores[$cat] ?? 0) + (int)$w;
        }
    }
    arsort($scores);

    // Build guidance payload
    $top = array_slice(array_keys($scores), 0, 3);
    $skillMap = [
        'ICT' => ['digital literacy', 'typing & productivity tools', 'introductory programming'],
        'Engineering' => ['mathematics practice', 'physics fundamentals', 'technical drawing'],
        'Medicine & Health' => ['biology study habits', 'first aid basics', 'community health awareness'],
        'Business & Finance' => ['bookkeeping basics', 'presentation skills', 'financial literacy'],
        'Agriculture' => ['agribusiness basics', 'record keeping', 'value addition'],
        'Education' => ['peer tutoring', 'lesson planning basics', 'public speaking'],
        'Law' => ['debate & argumentation', 'reading comprehension', 'civic education'],
        'Media & Communication' => ['writing skills', 'photography/video basics', 'social media literacy'],
        'Design & Creative Industries' => ['drawing & design tools', 'portfolio building', 'creative writing'],
        'Entrepreneurship' => ['business idea validation', 'savings & budgeting', 'sales skills'],
        'Skilled Trades' => ['workshop safety', 'tool handling', 'customer service'],
        'Environmental Careers' => ['conservation basics', 'community clean-up leadership', 'recycling projects'],
    ];
    $skills = [];
    foreach ($top as $cat) foreach ($skillMap[$cat] ?? [] as $s) $skills[] = $s;
    $skills = array_slice(array_unique($skills), 0, 6);

    $recommendations = [
        'interest_areas' => $top,
        'skills' => $skills,
        'activities' => [
            'Complete Level 1 — DISCOVER lessons in the Leadership Academy',
            'Read career profiles in your top interest areas on the Career Discovery page',
            'Join this week\'s Leadership Challenge',
            'Attend the next Mentor Thursday session',
        ],
        'disclaimer' => 'These results are guidance to help you explore — not a fixed decision about your future career.',
    ];

    try {
        db()->beginTransaction();
        db()->prepare('INSERT INTO assessment_results (student_id, assessment_id, scores, recommendations) VALUES (?,?,?,?)')
           ->execute([$sid, $assessment['id'], json_encode($scores), json_encode($recommendations)]);
        $resultId = (int)db()->lastInsertId();
        $ins = db()->prepare('INSERT INTO assessment_answers (result_id, question_id, option_id) VALUES (?,?,?)');
        foreach ($validAnswers as [$qid, $oid]) $ins->execute([$resultId, $qid, $oid]);
        db()->prepare("UPDATE students SET baseline_completed_at = COALESCE(baseline_completed_at, NOW()), onboarding_step = GREATEST(onboarding_step, 4), journey_stage = IF(journey_stage='registered','assessed',journey_stage) WHERE id = ?")
           ->execute([$sid]);
        db()->commit();
        award_points($sid, 50, 'Completed baseline assessment', 'assessment', $resultId);
        award_badge($sid, 'career_explorer');
        log_audit('assessment_submitted', 'assessment_results', $resultId);
        flash('Assessment complete! Here is your personalised guidance.');
        redirect('student/assessment.php');
    } catch (Throwable $ex) {
        db()->rollBack();
        error_log('assessment submit failed: ' . $ex->getMessage());
        flash('Could not save your assessment. Please try again.', 'error');
        redirect('student/assessment.php');
    }
}

// --- Load questions for the form ---
$questions = [];
if (!$latest || $canRetake) {
    $stmt = db()->prepare('SELECT * FROM assessment_questions WHERE assessment_id = ? ORDER BY sort_order, id');
    $stmt->execute([$assessment['id']]);
    $questions = $stmt->fetchAll();
    foreach ($questions as &$q) {
        $o = db()->prepare('SELECT id, label FROM assessment_options WHERE question_id = ? ORDER BY sort_order, id');
        $o->execute([$q['id']]);
        $q['options'] = $o->fetchAll();
    }
    unset($q);
}

$rec  = $latest ? (json_decode($latest['recommendations'], true) ?: []) : null;
$sc   = $latest ? (json_decode($latest['scores'], true) ?: []) : null;

include dirname(__DIR__) . '/includes/app_header.php';
?>

<?php if ($latest && !$canRetake): ?>
  <!-- RESULTS DASHBOARD -->
  <div class="card p-6">
    <div class="flex flex-wrap items-center justify-between gap-2">
      <h2 class="font-bold text-lg">🧭 Your results</h2>
      <span class="text-xs text-gray-400">Completed <?= e(date('d M Y', strtotime($latest['created_at']))) ?> · retake available <?= e($nextRetake) ?></span>
    </div>

    <div class="mt-5 rounded-xl bg-yellow-50 border border-yellow-200 p-4 text-sm text-yellow-800">
      ⚠️ <?= e($rec['disclaimer'] ?? 'These results are guidance, not a definitive determination of your future career.') ?>
    </div>

    <h3 class="font-bold mt-6 text-sm">Your interest areas</h3>
    <div class="space-y-2 mt-3 max-w-xl">
      <?php $max = $sc ? max($sc) : 1; foreach (array_slice($sc, 0, 5, true) as $cat => $val): ?>
      <div>
        <div class="flex justify-between text-xs mb-0.5"><span class="font-semibold"><?= e($cat) ?></span><span class="text-gray-400"><?= (int)$val ?> pts</span></div>
        <div class="progress-track"><div class="progress-fill" style="width: <?= round($val / $max * 100) ?>%"></div></div>
      </div>
      <?php endforeach; ?>
    </div>

    <div class="grid sm:grid-cols-2 gap-5 mt-6">
      <div class="rounded-2xl bg-brand-50 p-5">
        <h3 class="font-bold text-sm text-brand-800">Recommended career categories</h3>
        <ul class="mt-3 space-y-1.5 text-sm">
          <?php foreach (($rec['interest_areas'] ?? []) as $a): ?><li>🎯 <?= e($a) ?></li><?php endforeach; ?>
        </ul>
      </div>
      <div class="rounded-2xl bg-brand-50 p-5">
        <h3 class="font-bold text-sm text-brand-800">Skills to develop</h3>
        <ul class="mt-3 space-y-1.5 text-sm">
          <?php foreach (($rec['skills'] ?? []) as $s): ?><li>🛠️ <?= e(ucfirst($s)) ?></li><?php endforeach; ?>
        </ul>
      </div>
    </div>

    <div class="rounded-2xl border border-gray-100 p-5 mt-5">
      <h3 class="font-bold text-sm">Suggested next steps</h3>
      <ul class="mt-3 space-y-1.5 text-sm text-gray-600">
        <?php foreach (($rec['activities'] ?? []) as $a): ?><li>▶ <?= e($a) ?></li><?php endforeach; ?>
      </ul>
      <div class="mt-4 flex flex-wrap gap-2">
        <a href="<?= url('student/lessons.php') ?>" class="btn-primary text-sm">Go to lessons</a>
        <a href="<?= url('careers.php') ?>" class="btn-outline text-sm">Explore careers</a>
      </div>
    </div>
  </div>

<?php elseif ($latest && $canRetake): ?>
  <div class="card p-6 text-center">
    <h2 class="font-bold text-lg">Ready for a fresh look?</h2>
    <p class="text-sm text-gray-500 mt-2">Your last assessment was on <?= e(date('d M Y', strtotime($latest['created_at']))) ?>. You can retake it now.</p>
    <form method="post" action="<?= url('student/assessment.php?retake=1') ?>" class="mt-4"><?= csrf_field() ?><button class="btn-primary">Retake assessment</button></form>
  </div>
  <?php if (isset($_GET['retake'])): /* fall through to form below */ endif; ?>
<?php endif; ?>

<?php if ((!$latest) || ($canRetake && isset($_GET['retake'])) || (!$latest && $canRetake)): ?>
<?php if ($questions): ?>
  <div class="card p-6">
    <h2 class="font-bold text-lg"><?= e($assessment['title']) ?></h2>
    <p class="text-sm text-gray-500 mt-1"><?= e($assessment['description']) ?></p>
    <p class="text-xs text-gray-400 mt-1">Answer honestly — there are no right or wrong answers.</p>

    <form method="post" class="mt-6 space-y-8">
      <?= csrf_field() ?>
      <?php foreach ($questions as $i => $q): ?>
      <fieldset>
        <legend class="font-semibold text-sm"><span class="text-brand-600 font-black mr-1">Q<?= $i + 1 ?>.</span> <?= e($q['question']) ?></legend>
        <div class="mt-3 grid gap-2">
          <?php foreach ($q['options'] as $o): ?>
          <label for="q[<?= (int)$q['id'] ?>]" class="flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-3 cursor-pointer hover:border-brand-400 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 min-h-[44px]">
            <input id="q[<?= (int)$q['id'] ?>]" type="radio" name="q[<?= (int)$q['id'] ?>]" value="<?= (int)$o['id'] ?>" required class="w-4 h-4 accent-brand-600">
            <span class="text-sm"><?= e($o['label']) ?></span>
          </label>
          <?php endforeach; ?>
        </div>
      </fieldset>
      <?php endforeach; ?>
      <button class="btn-primary w-full sm:w-auto">Submit my assessment</button>
    </form>
  </div>
<?php endif; ?>
<?php endif; ?>

<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
