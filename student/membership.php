<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$sid     = (int)$student['id'];
$pageTitle = 'Membership & Payments';

$plans = db()->query('SELECT * FROM membership_plans WHERE is_active = 1 ORDER BY sort_order')->fetchAll();
$current = active_membership($sid);

// --- Choose a plan / create payment record ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'choose_plan') {
        $planId = (int)($_POST['plan_id'] ?? 0);
        $stmt = db()->prepare('SELECT * FROM membership_plans WHERE id = ? AND is_active = 1');
        $stmt->execute([$planId]);
        $plan = $stmt->fetch();
        if (!$plan) { flash('Plan not found.', 'error'); redirect('student/membership.php'); }

        if ((float)$plan['price'] <= 0) {
            // Free plan activates immediately
            db()->prepare("INSERT INTO memberships (student_id, plan_id, status, starts_at) VALUES (?, ?, 'active', CURDATE())")
               ->execute([$sid, $planId]);
            db()->prepare('UPDATE students SET onboarding_step = GREATEST(onboarding_step, 5) WHERE id = ?')->execute([$sid]);
            flash('You are now on the ' . $plan['name'] . ' plan!');
        } else {
            // Create pending membership + payment with unique reference
            db()->prepare("INSERT INTO memberships (student_id, plan_id, status) VALUES (?, ?, 'pending')")
               ->execute([$sid, $planId]);
            $membershipId = (int)db()->lastInsertId();
            $ref = 'YCBN-PAY-' . strtoupper(bin2hex(random_bytes(4)));
            db()->prepare("INSERT INTO membership_payments (payment_ref, student_id, membership_id, plan_id, category, amount, currency, payer_reference, status)
                           VALUES (?,?,?,?,?,?,?,?, 'pending')")
               ->execute([$ref, $sid, $membershipId, $planId,
                          $plan['billing_cycle'] === 'one_off' ? ($plan['slug'] === 'holiday_bootcamp' ? 'bootcamp' : 'career_package') : 'membership',
                          $plan['price'], $plan['currency'], setting('merchant_reference', 'YCBN-ACADEMY')]);
            log_audit('payment_initiated', 'membership_payments', $ref);
            flash('Payment record created. Your payment reference is ' . $ref . ' — follow the instructions below.');
        }
        redirect('student/membership.php');
    }

    if ($action === 'submit_txid') {
        $payId = (int)($_POST['payment_id'] ?? 0);
        $txid  = trim($_POST['transaction_id'] ?? '');
        $method = $_POST['payment_method'] ?? '';
        $allowedMethods = ['mtn_momo','airtel_money','bank_transfer','cash','card','other'];
        $stmt = db()->prepare("SELECT * FROM membership_payments WHERE id = ? AND student_id = ? AND status = 'pending'");
        $stmt->execute([$payId, $sid]);
        $payment = $stmt->fetch();
        if (!$payment) { flash('Payment record not found.', 'error'); redirect('student/membership.php'); }
        if ($txid === '' || strlen($txid) < 4) { flash('Please enter a valid transaction ID / reference.', 'error'); redirect('student/membership.php'); }
        if (!in_array($method, $allowedMethods, true)) $method = 'mtn_momo';
        db()->prepare("UPDATE membership_payments SET transaction_id = ?, payment_method = ?, status = 'submitted', paid_at = NOW() WHERE id = ?")
           ->execute([$txid, $method, $payId]);
        // notify finance team
        $fin = db()->query("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name IN ('finance_officer','super_admin') AND u.status='active'")->fetchAll();
        foreach ($fin as $f) create_notification((int)$f['id'], 'Payment awaiting verification', 'Payment ' . $payment['payment_ref'] . ' (' . format_money($payment['amount']) . ') was submitted for verification.', 'payment', url('admin/payments.php'));
        flash('Transaction submitted! The finance team will verify it and activate your membership.');
        redirect('student/membership.php');
    }
}

// payment history
$stmt = db()->prepare("SELECT mp.*, p.name AS plan_name FROM membership_payments mp
                       LEFT JOIN membership_plans p ON p.id = mp.plan_id
                       WHERE mp.student_id = ? ORDER BY mp.created_at DESC");
$stmt->execute([$sid]);
$payments = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>

<div class="card p-5">
  <h2 class="font-bold">Current membership</h2>
  <?php if ($current): ?>
    <div class="mt-3 flex flex-wrap items-center gap-3">
      <span class="text-2xl font-black text-brand-700"><?= e($current['plan_name']) ?></span>
      <?= status_badge($current['status']) ?>
      <?php if ($current['ends_at']): ?><span class="text-sm text-gray-500">expires <?= e(date('d M Y', strtotime($current['ends_at']))) ?></span><?php endif; ?>
    </div>
  <?php else: ?>
    <p class="text-sm text-gray-500 mt-2">You are on the free <strong>Explorer</strong> plan. Upgrade to unlock weekly lessons, mentorship and challenges.</p>
  <?php endif; ?>
</div>

<h2 class="font-bold mt-8 mb-4">Choose a plan</h2>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
  <?php foreach ($plans as $plan):
    $isCurrent = $current && (int)$current['plan_id'] === (int)$plan['id']; ?>
  <div class="card p-6 flex flex-col <?= $isCurrent ? 'ring-2 ring-brand-600' : '' ?>">
    <h3 class="font-bold"><?= e($plan['name']) ?></h3>
    <div class="mt-1 text-2xl font-black text-brand-700">
      <?= $plan['price'] > 0 ? format_money($plan['price'], $plan['currency']) : 'FREE' ?>
      <?php if ($plan['billing_cycle'] === 'monthly'): ?><span class="text-xs font-medium text-gray-400">/month</span><?php endif; ?>
    </div>
    <ul class="mt-3 space-y-1.5 text-sm text-gray-600 flex-1">
      <?php foreach (array_filter(array_map('trim', explode("\n", (string)$plan['benefits']))) as $b): ?>
        <li class="flex gap-2"><span class="text-brand-600">✓</span><?= e($b) ?></li>
      <?php endforeach; ?>
    </ul>
    <?php if ($isCurrent): ?>
      <span class="btn-ghost mt-4 w-full pointer-events-none">Current plan</span>
    <?php else: ?>
    <form method="post" class="mt-4">
      <?= csrf_field() ?>
      <input type="hidden" name="action" value="choose_plan">
      <button name="plan_id" value="<?= (int)$plan['id'] ?>" class="btn-primary w-full"><?= $plan['price'] > 0 ? 'Select & pay' : 'Activate free plan' ?></button>
    </form>
    <?php endif; ?>
  </div>
  <?php endforeach; ?>
</div>

<h2 class="font-bold mt-10 mb-4">Payment history</h2>
<div class="card p-5 bg-brand-50 border-brand-100 mb-4">
  <p class="text-sm text-gray-700"><strong>💳 Payment instructions:</strong> <?= e(setting('payment_instructions')) ?></p>
</div>
<div class="card overflow-x-auto">
  <table class="table-app min-w-[640px]">
    <thead><tr><th>Reference</th><th>Plan</th><th>Amount</th><th>Status</th><th>Date</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td class="font-mono text-xs"><?= e($p['payment_ref']) ?></td>
        <td><?= e($p['plan_name'] ?? ucfirst(str_replace('_', ' ', $p['category']))) ?></td>
        <td><?= format_money($p['amount'], $p['currency']) ?></td>
        <td><?= status_badge($p['status']) ?></td>
        <td class="text-xs text-gray-400"><?= e(date('d M Y', strtotime($p['created_at']))) ?></td>
        <td>
          <?php if ($p['status'] === 'pending'): ?>
            <button class="btn-primary !px-3 !py-1.5 text-xs" data-modal-open="payModal<?= (int)$p['id'] ?>">Submit TxID</button>
          <?php elseif ($p['receipt_number']): ?>
            <a class="text-brand-700 text-xs font-semibold" href="<?= url('receipt.php?ref=' . urlencode($p['payment_ref'])) ?>" target="_blank">🧾 Receipt</a>
          <?php endif; ?>
        </td>
      </tr>
      <?php if ($p['status'] === 'pending'): ?>
      <div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="payModal<?= (int)$p['id'] ?>">
        <div class="bg-white rounded-2xl p-6 w-full max-w-md">
          <h3 class="font-bold">Submit payment transaction</h3>
          <p class="text-xs text-gray-500 mt-1">After paying <strong><?= format_money($p['amount'], $p['currency']) ?></strong> to the official YCBN merchant reference, enter the transaction ID from your mobile money / bank confirmation.</p>
          <form method="post" class="mt-4 space-y-4">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="submit_txid">
            <input type="hidden" name="payment_id" value="<?= (int)$p['id'] ?>">
            <div><label for="payment_method" class="label">Payment method</label>
              <select id="payment_method" class="input" name="payment_method">
                <option value="mtn_momo">MTN Mobile Money</option>
                <option value="airtel_money">Airtel Money</option>
                <option value="bank_transfer">Bank transfer</option>
                <option value="cash">Cash (office)</option>
                <option value="other">Other</option>
              </select>
            </div>
            <div><label for="transaction_id" class="label">Transaction ID / reference</label><input id="transaction_id" class="input" name="transaction_id" required maxlength="120" placeholder="e.g. MM12345678"></div>
            <div class="flex gap-2"><button class="btn-primary flex-1">Submit for verification</button>
            <button type="button" class="btn-ghost" data-modal-close>Close</button></div>
          </form>
        </div>
      </div>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php if (!$payments): ?><tr><td colspan="6" class="text-center text-gray-400 py-6">No payments yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
