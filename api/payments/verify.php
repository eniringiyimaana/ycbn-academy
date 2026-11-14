<?php
// POST /api/payments/verify.php  {payment_id} — finance/admin verifies a submitted payment
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_post();
$user = require_role('finance_officer', 'super_admin');
csrf_verify();
$payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$payId = (int)($payload['payment_id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM membership_payments WHERE id = ?');
$stmt->execute([$payId]);
$payment = $stmt->fetch();
if (!$payment) json_response(false, 'Payment not found.', [], 404);
if (!in_array($payment['status'], ['submitted', 'pending'], true)) json_response(false, 'Payment cannot be verified from its current status.');

try {
    db()->beginTransaction();

    // Sequential receipt number
    $seq = (int)db()->query("SELECT COUNT(*) FROM payment_receipts")->fetchColumn() + 1;
    $receiptNo = sprintf('YCBN-RCT-%06d', $seq);

    db()->prepare("UPDATE membership_payments SET status='verified', verified_by=?, verified_at=NOW(), receipt_number=? WHERE id=?")
       ->execute([$user['id'], $receiptNo, $payId]);
    db()->prepare('INSERT INTO payment_receipts (receipt_number, payment_id, issued_by) VALUES (?,?,?)')
       ->execute([$receiptNo, $payId, $user['id']]);

    // Activate membership
    if ($payment['membership_id']) {
        $plan = db()->prepare('SELECT * FROM membership_plans WHERE id = ?');
        $plan->execute([$payment['plan_id']]);
        $planRow = $plan->fetch();
        $days = ($planRow && $planRow['billing_cycle'] === 'monthly') ? 30 : null;
        db()->prepare("UPDATE memberships SET status='active', starts_at=CURDATE(), ends_at=" . ($days ? 'DATE_ADD(CURDATE(), INTERVAL 30 DAY)' : 'NULL') . " WHERE id=?")
           ->execute([$payment['membership_id']]);
        db()->prepare('UPDATE students SET onboarding_step = GREATEST(onboarding_step, 7) WHERE id = ?')->execute([$payment['student_id']]);
    }

    db()->commit();
} catch (Throwable $e) {
    db()->rollBack();
    error_log('verify failed: ' . $e->getMessage());
    json_response(false, 'Verification failed.', [], 500);
}

$studentUser = db()->prepare('SELECT user_id FROM students WHERE id = ?');
$studentUser->execute([$payment['student_id']]);
sendNotification((int)$studentUser->fetchColumn(), 'Payment verified 🎉',
    'Your payment ' . $payment['payment_ref'] . ' has been verified. Receipt: ' . $receiptNo . '. Your membership is now active!',
    'payment', url('student/membership.php'));
log_audit('payment_verified', 'membership_payments', $payId);
json_response(true, 'Payment verified. Receipt ' . $receiptNo . ' issued.');
