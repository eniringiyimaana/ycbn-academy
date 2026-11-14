<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'finance_officer');
$pageTitle = 'Finance Dashboard';

// CSV export
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    $rows = db()->query("SELECT mp.payment_ref, u.first_name, u.last_name, mp.category, mp.amount, mp.currency,
                          mp.payment_method, mp.transaction_id, mp.status, mp.receipt_number, mp.created_at, mp.verified_at
                         FROM membership_payments mp JOIN students s ON s.id=mp.student_id JOIN users u ON u.id=s.user_id
                         ORDER BY mp.created_at DESC")->fetchAll();
    export_csv('ycbn-payments-' . date('Y-m-d') . '.csv',
        ['Payment Ref','First Name','Last Name','Category','Amount','Currency','Method','TxID','Status','Receipt','Created','Verified'],
        array_map('array_values', $rows));
}

$total    = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM membership_payments WHERE status='verified'")->fetchColumn();
$thisMonth= (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM membership_payments WHERE status='verified' AND MONTH(verified_at)=MONTH(NOW()) AND YEAR(verified_at)=YEAR(NOW())")->fetchColumn();
$pending  = (float)db()->query("SELECT COALESCE(SUM(amount),0) FROM membership_payments WHERE status='submitted'")->fetchColumn();
$pendingN = (int)db()->query("SELECT COUNT(*) FROM membership_payments WHERE status='submitted'")->fetchColumn();

// Revenue by category
$byCat = db()->query("SELECT category, COALESCE(SUM(amount),0) total, COUNT(*) n FROM membership_payments WHERE status='verified' GROUP BY category")->fetchAll();

// Monthly revenue, last 12 months
$months = []; $monthly = [];
for ($i = 11; $i >= 0; $i--) {
    $key = date('Y-m', strtotime("first day of -$i months"));
    $months[] = date('M y', strtotime($key . '-01'));
    $stmt = db()->prepare("SELECT COALESCE(SUM(amount),0) FROM membership_payments WHERE status='verified' AND DATE_FORMAT(verified_at,'%Y-%m') = ?");
    $stmt->execute([$key]);
    $monthly[] = (float)$stmt->fetchColumn();
}

// Year-1 planning scenario (admin reference; assumptions editable via stored settings)
$scenarioJson = setting('revenue_scenario');
$scenario = $scenarioJson ? json_decode($scenarioJson, true) : [
    50, 65, 80, 100, 120, 145, 170, 195, 220, 245, 275, 300,
];
$avgSpend = (float)setting('scenario_avg_spend', '14500'); // UGX per member per month (assumption)
$scenarioRows = [];
foreach ($scenario as $i => $members) $scenarioRows[] = [$i + 1, $members, $members * $avgSpend];

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="flex flex-wrap items-center justify-between gap-3 mb-5">
  <p class="text-sm text-gray-500">All figures from verified payments in the database.</p>
  <a href="<?= url('admin/finance.php?export=csv') ?>" class="btn-outline text-sm">⬇ Export CSV</a>
</div>

<div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
  <div class="card p-5"><div class="text-xs text-gray-400">Total revenue</div><div class="text-2xl font-black mt-1"><?= format_money($total) ?></div></div>
  <div class="card p-5"><div class="text-xs text-gray-400">This month</div><div class="text-2xl font-black mt-1"><?= format_money($thisMonth) ?></div></div>
  <div class="card p-5"><div class="text-xs text-gray-400">Pending verification</div><div class="text-2xl font-black mt-1"><?= format_money($pending) ?></div><div class="text-xs text-gray-400"><?= $pendingN ?> payments</div></div>
  <div class="card p-5"><div class="text-xs text-gray-400">Currency</div><div class="text-2xl font-black mt-1"><?= e(setting('currency', 'UGX')) ?></div></div>
</div>

<div class="grid lg:grid-cols-2 gap-5 mt-6">
  <div class="card p-5"><h3 class="font-bold text-sm mb-3">Monthly revenue (12 months)</h3><canvas id="financeRevenueChart" height="200"></canvas></div>
  <div class="card p-5"><h3 class="font-bold text-sm mb-3">Revenue by category</h3><canvas id="categoryRevenueChart" height="200"></canvas></div>
</div>

<div class="card p-5 mt-6">
  <h3 class="font-bold text-sm mb-3">Revenue breakdown</h3>
  <div class="overflow-x-auto">
  <table class="table-app min-w-[480px]">
    <thead><tr><th>Category</th><th>Payments</th><th>Verified total</th></tr></thead>
    <tbody>
      <?php foreach ($byCat as $c): ?>
      <tr><td><?= e(ucwords(str_replace('_', ' ', $c['category']))) ?></td><td><?= (int)$c['n'] ?></td><td class="font-semibold"><?= format_money($c['total']) ?></td></tr>
      <?php endforeach; ?>
      <?php if (!$byCat): ?><tr><td colspan="3" class="text-center text-gray-400 py-4">No verified revenue yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
  </div>
</div>

<div class="card p-5 mt-6">
  <h3 class="font-bold text-sm">Year-1 membership revenue planning scenario</h3>
  <p class="text-xs text-yellow-700 bg-yellow-50 border border-yellow-200 rounded-xl p-3 mt-2">
    ⚠️ This is a planning scenario, not a guaranteed forecast. Assumption: average UGX <?= number_format($avgSpend) ?> per paying member per month.
    Edit assumptions under Settings.
  </p>
  <div class="overflow-x-auto mt-3">
  <table class="table-app min-w-[420px]">
    <thead><tr><th>Month</th><th>Paying members</th><th>Projected revenue</th></tr></thead>
    <tbody>
      <?php $sum = 0; foreach ($scenarioRows as [$m, $members, $rev]): $sum += $rev; ?>
      <tr><td>Month <?= $m ?></td><td><?= number_format($members) ?></td><td><?= format_money($rev) ?></td></tr>
      <?php endforeach; ?>
      <tr class="font-bold bg-brand-50"><td>Total Year 1</td><td>—</td><td><?= format_money($sum) ?></td></tr>
    </tbody>
  </table>
  </div>
</div>

<script>
window.CHART_DATA = {
  financeMonths: <?= json_encode($months) ?>,
  financeRevenue: <?= json_encode($monthly) ?>,
  categoryLabels: <?= json_encode(array_map(fn($c) => ucwords(str_replace('_',' ',$c['category'])), $byCat)) ?>,
  categoryTotals: <?= json_encode(array_map(fn($c) => (float)$c['total'], $byCat)) ?>
};
</script>
<script src="<?= asset('vendor/chartjs/chart.umd.min.js') ?>"></script>
<script src="<?= asset('js/charts.js') ?>"></script>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
