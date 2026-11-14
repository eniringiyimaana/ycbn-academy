<?php
// Printable payment receipt — accessible to the paying student, their guardian,
// finance officers and admins.
require_once __DIR__ . '/includes/auth.php';
$user = require_login();

$ref = trim($_GET['ref'] ?? '');
$stmt = db()->prepare("SELECT mp.*, p.name AS plan_name, u.first_name, u.last_name, u.email, s.id AS sid, s.user_id AS student_user_id
                       FROM membership_payments mp
                       LEFT JOIN membership_plans p ON p.id = mp.plan_id
                       JOIN students s ON s.id = mp.student_id
                       JOIN users u ON u.id = s.user_id
                       WHERE mp.payment_ref = ? AND mp.status = 'verified'");
$stmt->execute([$ref]);
$payment = $stmt->fetch();

// Authorization: student themself, linked guardian, finance/admin roles
$allowed = false;
if ($payment) {
    if (in_array($user['role_name'], ['super_admin','programme_admin','finance_officer'], true)) $allowed = true;
    if ((int)$payment['student_user_id'] === (int)$user['id']) $allowed = true;
    if ($user['role_name'] === 'parent') {
        $chk = db()->prepare('SELECT 1 FROM student_guardians sg JOIN parents_guardians pg ON pg.id = sg.guardian_id
                              WHERE sg.student_id = ? AND pg.user_id = ?');
        $chk->execute([$payment['sid'], $user['id']]);
        $allowed = (bool)$chk->fetchColumn();
    }
}
if (!$payment || !$allowed) { http_response_code(404); include __DIR__ . '/errors/404.php'; exit; }
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Receipt <?= e($payment['receipt_number']) ?> — YCBN Academy</title>
<?php include __DIR__ . '/includes/head_brand.php'; ?>
<style>@media print { .no-print { display: none !important; } body { background: white !important; } }</style>
</head>
<body class="bg-ink-100 p-4 sm:p-8">
<div class="max-w-2xl mx-auto no-print mb-4 flex gap-2">
  <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-brand-600 text-white font-semibold text-sm">🖨 Print / Save as PDF</button>
  <button onclick="history.back()" class="px-5 py-2.5 rounded-xl bg-white border font-semibold text-sm">← Back</button>
</div>
<div class="max-w-2xl mx-auto bg-white rounded-2xl shadow-lg p-8 sm:p-10">
  <div class="flex items-center justify-between">
    <div class="flex items-center gap-2">
      <img src="<?= asset('images/logo-mark.png') ?>" alt="YCBN" class="h-12 w-auto">
      <div><div class="font-display font-extrabold text-brand-700">YCBN Academy</div><div class="text-[10px] text-ink-400"><?= e(setting('org_name', ORG_NAME)) ?></div></div>
    </div>
    <div class="text-right">
      <div class="font-black text-lg">RECEIPT</div>
      <div class="font-mono text-sm text-brand-700"><?= e($payment['receipt_number']) ?></div>
    </div>
  </div>
  <hr class="my-6">
  <dl class="grid sm:grid-cols-2 gap-x-8 gap-y-4 text-sm">
    <div><dt class="text-xs text-gray-400">Received from</dt><dd class="font-semibold"><?= e($payment['first_name'] . ' ' . $payment['last_name']) ?></dd></div>
    <div><dt class="text-xs text-gray-400">Payment reference</dt><dd class="font-mono"><?= e($payment['payment_ref']) ?></dd></div>
    <div><dt class="text-xs text-gray-400">For</dt><dd><?= e($payment['plan_name'] ?? ucfirst(str_replace('_', ' ', $payment['category']))) ?></dd></div>
    <div><dt class="text-xs text-gray-400">Payment method</dt><dd><?= e(ucwords(str_replace('_', ' ', $payment['payment_method']))) ?></dd></div>
    <div><dt class="text-xs text-gray-400">Transaction ID</dt><dd class="font-mono"><?= e($payment['transaction_id'] ?? '—') ?></dd></div>
    <div><dt class="text-xs text-gray-400">Date verified</dt><dd><?= e(date('d M Y', strtotime($payment['verified_at'] ?? $payment['created_at']))) ?></dd></div>
  </dl>
  <div class="mt-8 rounded-2xl bg-brand-50 p-6 flex items-center justify-between">
    <span class="font-semibold text-brand-900">Total received</span>
    <span class="text-3xl font-black text-brand-700"><?= format_money($payment['amount'], $payment['currency']) ?></span>
  </div>
  <p class="text-xs text-gray-400 mt-8 text-center">
    Official receipt of <?= e(setting('org_name', ORG_NAME)) ?> · <?= e(setting('contact_email')) ?> · <?= e(setting('contact_phone')) ?><br>
    Verify payments only against official YCBN merchant references. Never pay into personal accounts.
  </p>
</div>
</body></html>
