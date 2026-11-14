<?php
// student/leaderboard.php — Privacy-safe points leaderboard.
// Shows only first name + last initial + points. Never emails, phones, schools of minors, or assessment data.
require_once __DIR__ . '/../includes/auth.php';
$user = require_role('student', 'school_ambassador');

$me = student_for_user($user['id']);

$board = db()->query(
    "SELECT u.first_name, u.last_name, s.points_total, s.academy_level
     FROM students s
     JOIN users u ON u.id = s.user_id
     WHERE u.status = 'active'
     ORDER BY s.points_total DESC, u.first_name ASC
     LIMIT 50"
)->fetchAll();

$myRank = null;
if ($me) {
    $r = db()->prepare("SELECT COUNT(*) + 1 FROM students WHERE points_total > ?");
    $r->execute([$me['points_total']]);
    $myRank = (int)$r->fetchColumn();
}

$pageTitle = 'Leaderboard';
require_once __DIR__ . '/../includes/app_header.php';
?>
<div class="mb-6">
  <h1 class="text-2xl font-bold text-gray-900">🏅 Leaderboard</h1>
  <p class="text-gray-500">Top 50 students by points. For privacy, only first names are shown.</p>
</div>

<?php if ($me && $myRank): ?>
<div class="card p-4 mb-6 bg-gradient-to-r from-brand-600 to-brand-700 text-white flex flex-wrap items-center justify-between gap-3">
  <div><div class="text-sm text-brand-200">Your position</div><div class="text-2xl font-bold">#<?= $myRank ?></div></div>
  <div class="text-right"><div class="text-sm text-brand-200">Your points</div><div class="text-2xl font-bold"><?= number_format($me['points_total']) ?></div></div>
</div>
<?php endif; ?>

<div class="card overflow-hidden">
  <table class="table-app">
    <thead><tr><th class="w-16">Rank</th><th>Student</th><th>Level</th><th class="text-right">Points</th></tr></thead>
    <tbody>
      <?php
      $medals = [1 => '🥇', 2 => '🥈', 3 => '🥉'];
      foreach ($board as $i => $row):
        $rank = $i + 1;
        $isMe = $me && $row['first_name'] === current_user()['first_name'] && $row['last_name'] === current_user()['last_name'] && (int)$row['points_total'] === (int)$me['points_total'];
        $display = e($row['first_name'] . ' ' . mb_substr($row['last_name'], 0, 1) . '.');
      ?>
      <tr class="<?= $isMe ? 'bg-brand-50' : '' ?>">
        <td class="font-semibold"><?= $medals[$rank] ?? $rank ?></td>
        <td><?= $display ?><?= $isMe ? ' <span class="text-xs text-brand-600 font-semibold">(you)</span>' : '' ?></td>
        <td><?= status_badge($row['academy_level']) ?></td>
        <td class="text-right font-semibold"><?= number_format($row['points_total']) ?></td>
      </tr>
      <?php endforeach; ?>
      <?php if (!$board): ?><tr><td colspan="4" class="text-center text-gray-400 py-8">No points awarded yet — be the first!</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php require_once __DIR__ . '/../includes/app_footer.php'; ?>
