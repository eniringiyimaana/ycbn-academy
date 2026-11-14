<?php
// POST /api/challenges/submit.php  {challenge_id, body?, link?}  (text/link only; files use the page form)
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_post();
$user = require_role('student');
csrf_verify();
$student = student_for_user((int)$user['id']);
$payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$cid  = (int)($payload['challenge_id'] ?? 0);
$body = trim($payload['body'] ?? '');
$link = trim($payload['link'] ?? '');

$stmt = db()->prepare("SELECT * FROM leadership_challenges WHERE id = ? AND status = 'open'");
$stmt->execute([$cid]);
if (!$stmt->fetch()) json_response(false, 'Challenge not available.', [], 404);
if ($body === '' && $link === '') json_response(false, 'Provide a response or a link.');
if ($link !== '' && !filter_var($link, FILTER_VALIDATE_URL)) json_response(false, 'Invalid link.');

$ins = db()->prepare('INSERT IGNORE INTO challenge_submissions (challenge_id, student_id, body, link) VALUES (?,?,?,?)');
$ins->execute([$cid, $student['id'], $body ?: null, $link ?: null]);
if (!$ins->rowCount()) json_response(false, 'You already submitted this challenge.');
log_audit('challenge_submitted', 'leadership_challenges', $cid);
json_response(true, 'Challenge submitted for review.');
