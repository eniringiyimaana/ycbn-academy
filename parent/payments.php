<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('parent');
$stmt = db()->prepare('SELECT * FROM parents_guardians WHERE user_id = ?');
$stmt->execute([$user['id']]);
$parent = $stmt->fetch();
$pageTitle = 'Payment Records';

$payments = [];
if ($parent) {
    $stmt = db()->prepare("SELECT mp.*, u.first_name, u.last_name, p.name AS plan_name
                           FROM membership_payments mp
                           JOIN student_guardians sg ON sg.student_id = mp.student_id AND sg.guardian_id = ?
                           JOIN students s ON s.id = mp.student_id JOIN users u ON u.id = s.user_id
                           LEFT JOIN membership_plans p ON p.id = mp.plan_id
                           ORDER BY mp.created_at DESC");
    $stmt->execute([$parent['id']]);
    $payments = $stmt->fetchAll();
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card overflow-x-auto">
  <table class="table-app min-w-[680px]">
    <thead><tr><th>Reference</th><th>Child</th><th>For</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td class="font-mono text-xs"><?= e($p['payment_ref']) ?></td>
        <td class="text-sm"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
        <td class="text-sm"><?= e($p['plan_name'] ?? ucwords(str_replace('_', ' ', $p['category']))) ?></td>
        <td class="font-semibold"><?= format_money($p['amount'], $p['currency']) ?></td>
        <td><?= status_badge($p['status']) ?></td>
        <td class="text-xs text-gray-400"><?= e(date('d M Y', strtotime($p['created_at']))) ?></td>
        <td><?php if ($p['receipt_number']): ?><a class="text-brand-700 text-xs font-semibold" href="<?= url('receipt.php?ref=' . urlencode($p['payment_ref'])) ?>" target="_blank">🧾 Receipt</a><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="7" class="text-center text-gray-400 py-8">No payments recorded yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
