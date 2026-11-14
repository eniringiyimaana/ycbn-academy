<?php
// POST /api/payments/create.php  {plan_id} — student initiates a payment for a plan
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_post();
$user = require_role('student');
csrf_verify();
$student = student_for_user((int)$user['id']);
$payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$planId = (int)($payload['plan_id'] ?? 0);

$stmt = db()->prepare('SELECT * FROM membership_plans WHERE id = ? AND is_active = 1');
$stmt->execute([$planId]);
$plan = $stmt->fetch();
if (!$plan) json_response(false, 'Plan not found.', [], 404);

if ((float)$plan['price'] <= 0) {
    db()->prepare("INSERT INTO memberships (student_id, plan_id, status, starts_at) VALUES (?,?,'active',CURDATE())")
       ->execute([$student['id'], $planId]);
    json_response(true, 'Free plan activated.');
}

db()->prepare("INSERT INTO memberships (student_id, plan_id, status) VALUES (?,?,'pending')")->execute([$student['id'], $planId]);
$membershipId = (int)db()->lastInsertId();
$ref = 'YCBN-PAY-' . strtoupper(bin2hex(random_bytes(4)));
db()->prepare("INSERT INTO membership_payments (payment_ref, student_id, membership_id, plan_id, category, amount, currency, payer_reference, status)
               VALUES (?,?,?,?,?,?,?,?,'pending')")
   ->execute([$ref, $student['id'], $membershipId, $planId,
              $plan['billing_cycle'] === 'one_off' ? ($plan['slug'] === 'holiday_bootcamp' ? 'bootcamp' : 'career_package') : 'membership',
              $plan['price'], $plan['currency'], setting('merchant_reference', 'YCBN-ACADEMY')]);
log_audit('payment_initiated', 'membership_payments', $ref);
json_response(true, 'Payment created. Pay to the official YCBN merchant reference, then submit your transaction ID.', [
    'payment_ref' => $ref,
    'amount' => (float)$plan['price'],
    'currency' => $plan['currency'],
    'instructions' => setting('payment_instructions', ''),
]);
