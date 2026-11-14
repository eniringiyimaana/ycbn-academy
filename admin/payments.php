<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'finance_officer', 'programme_admin');
$pageTitle = 'Payments';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $payId  = (int)($_POST['payment_id'] ?? 0);

    if ($action === 'verify' && has_permission('verify_payments')) {
        // Reuse the same logic as the API for consistency
        $stmt = db()->prepare('SELECT * FROM membership_payments WHERE id = ?');
        $stmt->execute([$payId]);
        $payment = $stmt->fetch();
        if ($payment && in_array($payment['status'], ['submitted','pending'], true)) {
            try {
                db()->beginTransaction();
                $seq = (int)db()->query('SELECT COUNT(*) FROM payment_receipts')->fetchColumn() + 1;
                $receiptNo = sprintf('YCBN-RCT-%06d', $seq);
                db()->prepare("UPDATE membership_payments SET status='verified', verified_by=?, verified_at=NOW(), receipt_number=? WHERE id=?")
                   ->execute([$user['id'], $receiptNo, $payId]);
                db()->prepare('INSERT INTO payment_receipts (receipt_number, payment_id, issued_by) VALUES (?,?,?)')->execute([$receiptNo, $payId, $user['id']]);
                if ($payment['membership_id']) {
                    $plan = db()->prepare('SELECT billing_cycle FROM membership_plans WHERE id = ?');
                    $plan->execute([$payment['plan_id']]);
                    $monthly = $plan->fetchColumn() === 'monthly';
                    db()->prepare("UPDATE memberships SET status='active', starts_at=CURDATE(), ends_at=" . ($monthly ? 'DATE_ADD(CURDATE(), INTERVAL 30 DAY)' : 'NULL') . ' WHERE id=?')
                       ->execute([$payment['membership_id']]);
                    db()->prepare('UPDATE students SET onboarding_step = GREATEST(onboarding_step, 7) WHERE id = ?')->execute([$payment['student_id']]);
                }
                db()->commit();
                $su = db()->prepare('SELECT user_id FROM students WHERE id = ?'); $su->execute([$payment['student_id']]);
                sendNotification((int)$su->fetchColumn(), 'Payment verified 🎉', 'Payment ' . $payment['payment_ref'] . ' verified. Receipt ' . $receiptNo . '.', 'payment', url('student/membership.php'));
                log_audit('payment_verified', 'membership_payments', $payId);
                flash('Payment verified. Receipt ' . $receiptNo . ' issued.');
            } catch (Throwable $e) { db()->rollBack(); flash('Verification failed.', 'error'); }
        }
    }
    if ($action === 'fail' && has_permission('verify_payments')) {
        db()->prepare("UPDATE membership_payments SET status='failed', verified_by=?, verified_at=NOW() WHERE id=? AND status IN ('submitted','pending')")
           ->execute([$user['id'], $payId]);
        log_audit('payment_failed', 'membership_payments', $payId);
        flash('Payment marked as failed.');
    }
    // Manual payment record (cash/bank received at office)
    if ($action === 'record' && has_permission('manage_payments')) {
        $sid = (int)($_POST['student_id'] ?? 0);
        $amount = (float)($_POST['amount'] ?? 0);
        $cat = $_POST['category'] ?? 'membership';
        if ($sid && $amount > 0 && in_array($cat, ['membership','bootcamp','career_package','school_contract','sponsorship','grant'], true)) {
            $ref = 'YCBN-PAY-' . strtoupper(bin2hex(random_bytes(4)));
            db()->prepare("INSERT INTO membership_payments (payment_ref, student_id, category, amount, currency, payment_method, transaction_id, status, payer_reference, notes)
                           VALUES (?,?,?,?, 'UGX', ?, ?, 'submitted', ?, ?)")
               ->execute([$ref, $sid, $cat, $amount, $_POST['payment_method'] ?? 'cash', trim($_POST['transaction_id'] ?? '') ?: null,
                          setting('merchant_reference', 'YCBN-ACADEMY'), trim($_POST['notes'] ?? '') ?: null]);
            log_audit('payment_recorded', 'membership_payments', $ref);
            flash('Payment ' . $ref . ' recorded (submitted). Verify it to issue a receipt.');
        } else {
            flash('Please provide a valid student and amount.', 'error');
        }
    }
    redirect('admin/payments.php');
}

// Filters
$fStatus = $_GET['status'] ?? '';
$fMethod = $_GET['method'] ?? '';
$fSearch = trim($_GET['q'] ?? '');
$fFrom   = $_GET['from'] ?? '';
$fTo     = $_GET['to'] ?? '';
$where = '1=1'; $params = [];
$statuses = ['pending','submitted','verified','failed','cancelled','refunded'];
$methods  = ['mtn_momo','airtel_money','bank_transfer','cash','card','other'];
if (in_array($fStatus, $statuses, true)) { $where .= ' AND mp.status = ?'; $params[] = $fStatus; }
if (in_array($fMethod, $methods, true)) { $where .= ' AND mp.payment_method = ?'; $params[] = $fMethod; }
if ($fFrom && strtotime($fFrom)) { $where .= ' AND mp.created_at >= ?'; $params[] = $fFrom . ' 00:00:00'; }
if ($fTo && strtotime($fTo)) { $where .= ' AND mp.created_at <= ?'; $params[] = $fTo . ' 23:59:59'; }
if ($fSearch !== '') { $where .= ' AND (mp.payment_ref LIKE ? OR u.first_name LIKE ? OR u.last_name LIKE ? OR mp.transaction_id LIKE ?)'; array_push($params, "%$fSearch%", "%$fSearch%", "%$fSearch%", "%$fSearch%"); }

$page = max(1, (int)($_GET['page'] ?? 1));
$countStmt = db()->prepare("SELECT COUNT(*) FROM membership_payments mp JOIN students s ON s.id=mp.student_id JOIN users u ON u.id=s.user_id WHERE $where");
$countStmt->execute($params);
$pg = paginate((int)$countStmt->fetchColumn(), $page, 15);

$stmt = db()->prepare("SELECT mp.*, u.first_name, u.last_name, p.name AS plan_name
    FROM membership_payments mp JOIN students s ON s.id=mp.student_id JOIN users u ON u.id=s.user_id
    LEFT JOIN membership_plans p ON p.id=mp.plan_id
    WHERE $where ORDER BY mp.created_at DESC LIMIT {$pg['per']} OFFSET {$pg['offset']}");
$stmt->execute($params);
$payments = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card p-5 mb-5">
  <form method="get" class="grid grid-cols-2 md:grid-cols-6 gap-3">
    <input class="input md:col-span-2" type="search" name="q" value="<?= e($fSearch) ?>" placeholder="Ref, name or TxID…">
    <select class="input" name="status"><option value="">All statuses</option>
      <?php foreach ($statuses as $st): ?><option value="<?= $st ?>" <?= $fStatus === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
    </select>
    <select class="input" name="method"><option value="">All methods</option>
      <?php foreach ($methods as $m): ?><option value="<?= $m ?>" <?= $fMethod === $m ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $m)) ?></option><?php endforeach; ?>
    </select>
    <input class="input" type="date" name="from" value="<?= e($fFrom) ?>" title="From">
    <div class="flex gap-2"><input class="input" type="date" name="to" value="<?= e($fTo) ?>" title="To"><button class="btn-primary">Filter</button></div>
  </form>
</div>

<?php if (has_permission('manage_payments')): ?>
<div class="mb-5"><button class="btn-outline" data-modal-open="recordPaymentModal">＋ Record offline payment</button></div>
<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="recordPaymentModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="font-bold">Record offline payment</h3>
    <form method="post" class="mt-4 space-y-4">
      <?= csrf_field() ?><input type="hidden" name="action" value="record">
      <div><label for="student_id" class="label">Student ID *</label><input id="student_id" class="input" type="number" name="student_id" required min="1"><p class="form-hint">Find IDs on the Students page.</p></div>
      <div><label for="amount" class="label">Amount (UGX) *</label><input id="amount" class="input" type="number" name="amount" required min="500" step="500"></div>
      <div><label for="category" class="label">Category</label>
        <select id="category" class="input" name="category">
          <?php foreach (['membership','bootcamp','career_package','school_contract','sponsorship','grant'] as $c): ?>
            <option value="<?= $c ?>"><?= ucwords(str_replace('_', ' ', $c)) ?></option>
          <?php endforeach; ?>
        </select></div>
      <div><label for="payment_method" class="label">Method</label>
        <select id="payment_method" class="input" name="payment_method">
          <?php foreach ($methods as $m): ?><option value="<?= $m ?>"><?= ucwords(str_replace('_', ' ', $m)) ?></option><?php endforeach; ?>
        </select></div>
      <div><label for="transaction_id" class="label">Transaction ID</label><input id="transaction_id" class="input" name="transaction_id" maxlength="120"></div>
      <div><label for="notes" class="label">Notes</label><input id="notes" class="input" name="notes" maxlength="255"></div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Record</button><button type="button" class="btn-ghost" data-modal-close>Close</button></div>
    </form>
  </div>
</div>
<?php endif; ?>

<div class="card overflow-x-auto">
  <table class="table-app min-w-[900px]">
    <thead><tr><th>Reference</th><th>Student</th><th>For</th><th>Amount</th><th>Method</th><th>TxID</th><th>Status</th><th>Date</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td class="font-mono text-xs"><?= e($p['payment_ref']) ?></td>
        <td class="text-sm"><?= e($p['first_name'] . ' ' . $p['last_name']) ?></td>
        <td class="text-sm"><?= e($p['plan_name'] ?? ucwords(str_replace('_', ' ', $p['category']))) ?></td>
        <td class="font-semibold"><?= format_money($p['amount'], $p['currency']) ?></td>
        <td class="text-xs"><?= e(ucwords(str_replace('_', ' ', $p['payment_method']))) ?></td>
        <td class="font-mono text-xs"><?= e($p['transaction_id'] ?? '—') ?></td>
        <td><?= status_badge($p['status']) ?></td>
        <td class="text-xs text-gray-400"><?= e(date('d M y', strtotime($p['created_at']))) ?></td>
        <td class="whitespace-nowrap">
          <?php if (in_array($p['status'], ['submitted','pending'], true) && has_permission('verify_payments')): ?>
            <form method="post" class="inline-flex gap-1">
              <?= csrf_field() ?><input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
              <button name="action" value="verify" class="text-xs font-bold text-green-600" data-confirm="Verify this payment and issue a receipt?">Verify</button>
              <button name="action" value="fail" class="text-xs font-bold text-red-500 ml-2" data-confirm="Mark as failed?">Fail</button>
            </form>
          <?php elseif ($p['receipt_number']): ?>
            <a class="text-brand-700 text-xs font-semibold" href="<?= url('receipt.php?ref=' . urlencode($p['payment_ref'])) ?>" target="_blank">🧾 <?= e($p['receipt_number']) ?></a>
          <?php endif; ?>
        </td>
      </tr>
    <?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="9" class="text-center text-gray-400 py-8">No payments match the filters.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php
$qs = $_GET; unset($qs['page']);
render_pagination($pg, url('admin/payments.php' . ($qs ? '?' . http_build_query($qs) : '')));
include dirname(__DIR__) . '/includes/app_footer.php';
?>
