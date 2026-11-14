<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Admin Dashboard';
$withCharts = true;

// --- KPI stats (all from the database) ---
$q = fn(string $sql, ...$p) => (function ($sql, $p) { $s = db()->prepare($sql); $s->execute($p); return (int)$s->fetchColumn(); })($sql, $p);
$stats = [
    'students'      => $q("SELECT COUNT(*) FROM students"),
    'active'        => $q("SELECT COUNT(*) FROM students WHERE status='active'"),
    'free'          => $q("SELECT COUNT(DISTINCT s.id) FROM students s WHERE NOT EXISTS (SELECT 1 FROM memberships m JOIN membership_plans p ON p.id=m.plan_id WHERE m.student_id=s.id AND m.status='active' AND p.price>0)"),
    'academy'       => $q("SELECT COUNT(*) FROM memberships m JOIN membership_plans p ON p.id=m.plan_id WHERE m.status='active' AND p.slug='academy_member'"),
    'plus'          => $q("SELECT COUNT(*) FROM memberships m JOIN membership_plans p ON p.id=m.plan_id WHERE m.status='active' AND p.slug='leadership_plus'"),
    'revenue_month' => $q("SELECT COALESCE(SUM(amount),0) FROM membership_payments WHERE status='verified' AND MONTH(verified_at)=MONTH(NOW()) AND YEAR(verified_at)=YEAR(NOW())"),
    'revenue_total' => $q("SELECT COALESCE(SUM(amount),0) FROM membership_payments WHERE status='verified'"),
    'pending_pay'   => $q("SELECT COUNT(*) FROM membership_payments WHERE status='submitted'"),
    'assessments'   => $q("SELECT COUNT(*) FROM assessment_results"),
    'lessons_done'  => $q("SELECT COUNT(*) FROM lesson_progress WHERE completed_at IS NOT NULL"),
    'mentors'       => $q("SELECT COUNT(*) FROM mentors WHERE verification_status='verified'"),
    'schools'       => $q("SELECT COUNT(*) FROM schools WHERE partnership_status='active'"),
    'ambassadors'   => $q("SELECT COUNT(*) FROM school_ambassadors WHERE status='active'"),
    'events'        => $q("SELECT COUNT(*) FROM events WHERE status='published' AND event_date >= CURDATE()"),
    'certificates'  => $q("SELECT COUNT(*) FROM certificates WHERE status='valid'"),
    'opportunities' => $q("SELECT COUNT(*) FROM opportunities WHERE status='published'"),
];

// --- Chart data: last 6 months ---
$months = []; $growth = []; $revenue = [];
for ($i = 5; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i months"));
    $months[] = date('M', strtotime($key . '-01'));
    $growth[] = $q("SELECT COUNT(*) FROM students WHERE DATE_FORMAT(created_at, '%Y-%m') <= ?", $key) ;
    $revenue[] = $q("SELECT COALESCE(SUM(amount),0) FROM membership_payments WHERE status='verified' AND DATE_FORMAT(verified_at, '%Y-%m') = ?", $key);
}
$planDist = db()->query(
    "SELECT p.name, COUNT(*) c FROM memberships m JOIN membership_plans p ON p.id = m.plan_id WHERE m.status='active' GROUP BY p.name"
)->fetchAll();

$pendingPayments = db()->query("SELECT mp.*, u.first_name, u.last_name FROM membership_payments mp JOIN students s ON s.id=mp.student_id JOIN users u ON u.id=s.user_id WHERE mp.status='submitted' ORDER BY mp.created_at DESC LIMIT 5")->fetchAll();
$recentStudents  = db()->query("SELECT s.id, u.first_name, u.last_name, s.created_at FROM students s JOIN users u ON u.id=s.user_id ORDER BY s.created_at DESC LIMIT 5")->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-6 gap-4">
  <?php
  $cards = [
      ['Registered students', $stats['students'], '🎓'],
      ['Active students', $stats['active'], '✅'],
      ['Free members', $stats['free'], '🆓'],
      ['Academy Members', $stats['academy'], '💳'],
      ['Leadership Plus', $stats['plus'], '⭐'],
      ['Pending payments', $stats['pending_pay'], '⏳'],
      ['Revenue (this month)', format_money($stats['revenue_month']), '💰'],
      ['Total revenue', format_money($stats['revenue_total']), '📈'],
      ['Assessments done', $stats['assessments'], '🧭'],
      ['Lessons completed', $stats['lessons_done'], '📚'],
      ['Active mentors', $stats['mentors'], '🧑‍🏫'],
      ['Partner schools', $stats['schools'], '🏫'],
      ['Ambassadors', $stats['ambassadors'], '📣'],
      ['Upcoming events', $stats['events'], '🎪'],
      ['Certificates issued', $stats['certificates'], '📜'],
      ['Opportunities live', $stats['opportunities'], '🔭'],
  ];
  foreach ($cards as [$label, $val, $icon]): ?>
  <div class="card p-4">
    <div class="text-lg"><?= $icon ?></div>
    <div class="text-xl font-black mt-1"><?= is_string($val) ? e($val) : number_format($val) ?></div>
    <div class="text-xs text-gray-400 mt-0.5"><?= e($label) ?></div>
  </div>
  <?php endforeach; ?>
</div>

<div class="grid lg:grid-cols-2 gap-5 mt-6">
  <div class="card p-5"><h3 class="font-bold text-sm mb-3">Student growth (6 months)</h3><canvas id="growthChart" height="180"></canvas></div>
  <div class="card p-5"><h3 class="font-bold text-sm mb-3">Membership distribution</h3><canvas id="planChart" height="180"></canvas></div>
  <div class="card p-5"><h3 class="font-bold text-sm mb-3">Monthly revenue (UGX)</h3><canvas id="revenueChart" height="180"></canvas></div>
  <div class="card p-5">
    <h3 class="font-bold text-sm mb-3">Needs attention</h3>
    <h4 class="text-xs font-semibold text-gray-400 uppercase mb-2">Payments awaiting verification</h4>
    <?php if (!$pendingPayments): ?><p class="text-sm text-gray-400">Nothing pending. 🎉</p><?php endif; ?>
    <?php foreach ($pendingPayments as $p): ?>
      <div class="flex items-center justify-between py-2 border-b border-gray-50 text-sm">
        <div><span class="font-semibold"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></span>
          <span class="text-xs text-gray-400 font-mono"><?= e($p['payment_ref']) ?></span></div>
        <a href="<?= url('admin/payments.php') ?>" class="text-brand-700 text-xs font-semibold"><?= format_money($p['amount']) ?> →</a>
      </div>
    <?php endforeach; ?>
    <h4 class="text-xs font-semibold text-gray-400 uppercase mt-4 mb-2">Newest students</h4>
    <?php foreach ($recentStudents as $s): ?>
      <div class="flex items-center justify-between py-2 border-b border-gray-50 text-sm">
        <span class="font-semibold"><?= e($s['first_name'] . ' ' . $s['last_name']) ?></span>
        <a href="<?= url('admin/student-view.php?id=' . (int)$s['id']) ?>" class="text-brand-700 text-xs font-semibold">View</a>
      </div>
    <?php endforeach; ?>
  </div>
</div>

<script>
window.CHART_DATA = {
  months: <?= json_encode($months) ?>,
  growth: <?= json_encode($growth) ?>,
  revenue: <?= json_encode($revenue) ?>,
  planLabels: <?= json_encode(array_column($planDist, 'name')) ?>,
  planCounts: <?= json_encode(array_map('intval', array_column($planDist, 'c'))) ?>
};
</script>
<script src="<?= asset('vendor/chartjs/chart.umd.min.js') ?>"></script>
<script src="<?= asset('js/charts.js') ?>"></script>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
