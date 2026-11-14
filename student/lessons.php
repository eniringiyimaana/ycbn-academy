<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$sid     = (int)$student['id'];
$myPlan  = student_plan_slug($sid);
$pageTitle = 'My Learning';

// --- Mark lesson complete ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['complete_lesson'])) {
    csrf_verify();
    $lessonId = (int)$_POST['complete_lesson'];
    $stmt = db()->prepare("SELECT * FROM lessons WHERE id = ? AND status='published'");
    $stmt->execute([$lessonId]);
    $lesson = $stmt->fetch();
    if ($lesson && plan_allows($myPlan, $lesson['min_plan_slug'])) {
        db()->prepare('INSERT INTO lesson_progress (student_id, lesson_id, completed_at) VALUES (?,?,NOW())
                       ON DUPLICATE KEY UPDATE completed_at = COALESCE(completed_at, NOW())')
           ->execute([$sid, $lessonId]);
        award_points($sid, (int)setting('points_lesson', '10'), 'Completed lesson: ' . $lesson['title'], 'lesson', $lessonId);
        flash('Lesson completed! +' . (int)setting('points_lesson', '10') . ' points.');
    } else {
        flash('This lesson requires a higher membership plan.', 'error');
    }
    redirect('student/lessons.php' . (isset($_GET['id']) ? '?id=' . $lessonId : ''));
}

// --- Single lesson view ---
if (isset($_GET['id'])) {
    $stmt = db()->prepare("SELECT l.*, m.title AS module_title, c.title AS course_title FROM lessons l
                           LEFT JOIN modules m ON m.id = l.module_id LEFT JOIN courses c ON c.id = l.course_id
                           WHERE l.id = ? AND l.status = 'published'");
    $stmt->execute([(int)$_GET['id']]);
    $lesson = $stmt->fetch();
    if (!$lesson) { flash('Lesson not found.', 'error'); redirect('student/lessons.php'); }
    $locked = !plan_allows($myPlan, $lesson['min_plan_slug']);
    $done = db()->prepare('SELECT completed_at FROM lesson_progress WHERE student_id = ? AND lesson_id = ?');
    $done->execute([$sid, $lesson['id']]);
    $completed = (bool)$done->fetchColumn();

    // quiz
    $quiz = null; $quizQuestions = [];
    $q = db()->prepare('SELECT * FROM quizzes WHERE lesson_id = ? LIMIT 1');
    $q->execute([$lesson['id']]);
    if ($quiz = $q->fetch()) {
        $qq = db()->prepare('SELECT * FROM quiz_questions WHERE quiz_id = ? ORDER BY sort_order, id');
        $qq->execute([$quiz['id']]);
        $quizQuestions = $qq->fetchAll();
        foreach ($quizQuestions as &$question) {
            $qo = db()->prepare('SELECT id, label FROM quiz_options WHERE question_id = ?');
            $qo->execute([$question['id']]);
            $question['options'] = $qo->fetchAll();
        }
        unset($question);
    }

    // quiz submit
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['quiz_id']) && $quiz && !$locked) {
        csrf_verify();
        $answers = $_POST['quiz'] ?? [];
        $totalQ = count($quizQuestions); $correct = 0;
        foreach ($quizQuestions as $question) {
            $chosen = (int)($answers[$question['id']] ?? 0);
            $c = db()->prepare('SELECT is_correct FROM quiz_options WHERE id = ? AND question_id = ?');
            $c->execute([$chosen, $question['id']]);
            if ((int)$c->fetchColumn() === 1) $correct++;
        }
        $score = $totalQ ? (int)round($correct / $totalQ * 100) : 0;
        $passed = $score >= (int)$quiz['pass_mark'];
        db()->prepare('INSERT INTO quiz_attempts (student_id, quiz_id, score, passed) VALUES (?,?,?,?)')
           ->execute([$sid, $quiz['id'], $score, $passed ? 1 : 0]);
        if ($passed) award_points($sid, (int)setting('points_quiz', '15'), 'Passed quiz: ' . $quiz['title'], 'quiz', $quiz['id']);
        flash($passed ? "Quiz passed — {$score}%! Well done." : "You scored {$score}%. Pass mark is {$quiz['pass_mark']}% — review the lesson and try again.", $passed ? 'success' : 'error');
        redirect('student/lessons.php?id=' . (int)$lesson['id']);
    }

    include dirname(__DIR__) . '/includes/app_header.php';
    ?>
    <a href="<?= url('student/lessons.php') ?>" class="text-sm text-brand-700 font-semibold">← All lessons</a>
    <div class="card p-6 mt-3">
      <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs font-bold text-brand-600 uppercase tracking-wide"><?= e($lesson['course_title'] ?? 'Lesson') ?><?= $lesson['module_title'] ? ' · ' . e($lesson['module_title']) : '' ?></span>
        <span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-500">⏱ <?= (int)$lesson['estimated_minutes'] ?> min</span>
        <span class="text-xs px-2 py-0.5 rounded-full bg-brand-50 text-brand-700"><?= e(ucfirst($lesson['level'])) ?></span>
        <?php if ($completed): ?><span class="text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-700">✓ Completed</span><?php endif; ?>
      </div>
      <h2 class="text-2xl font-black mt-2"><?= e($lesson['title']) ?></h2>
      <p class="text-gray-500 text-sm mt-1"><?= e($lesson['description'] ?? '') ?></p>

      <?php if ($locked): ?>
        <div class="mt-6 rounded-2xl bg-brand-50 border border-brand-200 p-6 text-center">
          <div class="text-3xl">🔒</div>
          <p class="font-semibold text-brand-800 mt-2">This lesson requires a higher membership plan.</p>
          <a href="<?= url('student/membership.php') ?>" class="btn-primary mt-4">Upgrade membership</a>
        </div>
      <?php else: ?>
        <?php if ($lesson['video_url']): ?>
        <div class="mt-5 aspect-video rounded-2xl overflow-hidden bg-black">
          <iframe class="w-full h-full" src="<?= e($lesson['video_url']) ?>" title="<?= e($lesson['title']) ?>" frameborder="0" allowfullscreen></iframe>
        </div>
        <?php endif; ?>
        <div class="mt-6 prose prose-sm max-w-none text-gray-700 leading-relaxed"><?= $lesson['content'] /* admin-authored HTML */ ?></div>
        <?php if ($lesson['resource_url']): ?>
          <a href="<?= e($lesson['resource_url']) ?>" target="_blank" rel="noopener" class="btn-outline mt-4">📄 Download resource</a>
        <?php endif; ?>

        <?php if (!$completed): ?>
        <form method="post" class="mt-6"><?= csrf_field() ?>
          <button name="complete_lesson" value="<?= (int)$lesson['id'] ?>" class="btn-primary">✓ Mark as completed</button>
        </form>
        <?php endif; ?>

        <?php if ($quiz && $quizQuestions): ?>
        <div class="mt-10 border-t pt-8">
          <h3 class="font-bold text-lg">📝 <?= e($quiz['title']) ?></h3>
          <p class="text-xs text-gray-400 mt-1">Pass mark: <?= (int)$quiz['pass_mark'] ?>% · earns <?= (int)setting('points_quiz', '15') ?> points</p>
          <form method="post" class="mt-5 space-y-6">
            <?= csrf_field() ?>
            <input type="hidden" name="quiz_id" value="<?= (int)$quiz['id'] ?>">
            <?php foreach ($quizQuestions as $i => $question): ?>
            <fieldset>
              <legend class="font-semibold text-sm"><?= $i + 1 ?>. <?= e($question['question']) ?></legend>
              <div class="mt-2 grid gap-2">
                <?php foreach ($question['options'] as $o): ?>
                <label for="quiz[<?= (int)$question['id'] ?>]" class="flex items-center gap-3 rounded-xl border border-gray-200 px-4 py-2.5 cursor-pointer hover:border-brand-400 has-[:checked]:border-brand-600 has-[:checked]:bg-brand-50 min-h-[44px]">
                  <input id="quiz[<?= (int)$question['id'] ?>]" type="radio" name="quiz[<?= (int)$question['id'] ?>]" value="<?= (int)$o['id'] ?>" required class="w-4 h-4 accent-brand-600">
                  <span class="text-sm"><?= e($o['label']) ?></span>
                </label>
                <?php endforeach; ?>
              </div>
            </fieldset>
            <?php endforeach; ?>
            <button class="btn-primary">Submit quiz</button>
          </form>
        </div>
        <?php endif; ?>
      <?php endif; ?>
    </div>
    <?php
    include dirname(__DIR__) . '/includes/app_footer.php';
    exit;
}

// --- Lesson list ---
$level = $_GET['level'] ?? '';
$sql = "SELECT l.*, c.title AS course_title,
        (SELECT completed_at FROM lesson_progress lp WHERE lp.lesson_id = l.id AND lp.student_id = ?) AS completed_at
        FROM lessons l LEFT JOIN courses c ON c.id = l.course_id WHERE l.status = 'published'";
$params = [$sid];
if (in_array($level, ['discover','develop','lead'], true)) { $sql .= " AND (l.level = 'all' OR l.level = ?)"; $params[] = $level; }
$sql .= " ORDER BY l.created_at DESC";
$stmt = db()->prepare($sql);
$stmt->execute($params);
$lessons = $stmt->fetchAll();

$doneCount = count(array_filter($lessons, fn($l) => !empty($l['completed_at'])));
$pct = $lessons ? round($doneCount / count($lessons) * 100) : 0;

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card p-5">
  <div class="flex flex-wrap items-center justify-between gap-3">
    <div>
      <h2 class="font-bold">Learning library</h2>
      <p class="text-xs text-gray-400 mt-0.5"><?= $doneCount ?> of <?= count($lessons) ?> lessons completed</p>
    </div>
    <div class="flex gap-2">
      <?php foreach (['' => 'All', 'discover' => 'Discover', 'develop' => 'Develop', 'lead' => 'Lead'] as $v => $l): ?>
        <a href="<?= url('student/lessons.php' . ($v ? '?level=' . $v : '')) ?>"
           class="px-3 py-1.5 rounded-full text-xs font-semibold min-h-[36px] inline-flex items-center <?= $level === $v ? 'bg-brand-600 text-white' : 'bg-gray-100 text-gray-600' ?>"><?= $l ?></a>
      <?php endforeach; ?>
    </div>
  </div>
  <div class="progress-track mt-4"><div class="progress-fill" style="width: <?= $pct ?>%"></div></div>
</div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-5">
  <?php foreach ($lessons as $l):
    $locked = !plan_allows($myPlan, $l['min_plan_slug']); ?>
  <a href="<?= url('student/lessons.php?id=' . (int)$l['id']) ?>" class="card p-5 hover:shadow-md transition flex flex-col">
    <div class="flex items-center justify-between">
      <span class="text-xs font-bold text-brand-600 uppercase tracking-wide"><?= e($l['course_title'] ?? 'Lesson') ?></span>
      <?php if ($l['completed_at']): ?><span class="text-green-600 text-sm" title="Completed">✅</span>
      <?php elseif ($locked): ?><span class="text-gray-400" title="Requires upgrade">🔒</span><?php endif; ?>
    </div>
    <h3 class="font-bold mt-2 flex-1"><?= e($l['title']) ?></h3>
    <p class="text-xs text-gray-400 mt-1 line-clamp-2"><?= e($l['description'] ?? '') ?></p>
    <div class="mt-3 flex items-center justify-between text-xs text-gray-400">
      <span>⏱ <?= (int)$l['estimated_minutes'] ?> min</span>
      <span class="px-2 py-0.5 rounded-full bg-gray-100"><?= e(ucfirst($l['level'])) ?></span>
    </div>
  </a>
  <?php endforeach; ?>
  <?php if (!$lessons): ?><p class="text-gray-400 col-span-full">No lessons published yet.</p><?php endif; ?>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
