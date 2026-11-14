<?php
// POST /api/opportunities/bookmark.php  {opportunity_id, status}
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_post();
$user = require_role('student');
csrf_verify();
$student = student_for_user((int)$user['id']);
$payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;

$oid    = (int)($payload['opportunity_id'] ?? 0);
$status = $payload['status'] ?? 'bookmarked';
if (!in_array($status, ['bookmarked','interested','applied'], true)) json_response(false, 'Invalid status.');

db()->prepare('INSERT INTO opportunity_bookmarks (student_id, opportunity_id, status) VALUES (?,?,?)
               ON DUPLICATE KEY UPDATE status = VALUES(status)')
   ->execute([$student['id'], $oid, $status]);
if ($status === 'applied') award_badge((int)$student['id'], 'opportunity_seeker');
json_response(true, 'Opportunity updated.');
