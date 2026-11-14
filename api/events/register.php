<?php
// POST /api/events/register.php  {event_id} — register for an event
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_post();
$user = require_role('student');
csrf_verify();
$student = student_for_user((int)$user['id']);
$payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$eid = (int)($payload['event_id'] ?? 0);

$stmt = db()->prepare("SELECT * FROM events WHERE id = ? AND status = 'published'");
$stmt->execute([$eid]);
$ev = $stmt->fetch();
if (!$ev) json_response(false, 'Event not found.', [], 404);
if (!plan_allows(student_plan_slug((int)$student['id']), $ev['min_plan_slug'])) json_response(false, 'This event requires a higher membership plan.', [], 403);
if ($ev['registration_deadline'] && strtotime($ev['registration_deadline']) < time()) json_response(false, 'Registration has closed.');
if ($ev['max_participants']) {
    $cnt = db()->prepare("SELECT COUNT(*) FROM event_registrations WHERE event_id = ? AND status='registered'");
    $cnt->execute([$eid]);
    if ((int)$cnt->fetchColumn() >= (int)$ev['max_participants']) json_response(false, 'This event is full.');
}
$ins = db()->prepare('INSERT IGNORE INTO event_registrations (event_id, student_id) VALUES (?, ?)');
$ins->execute([$eid, $student['id']]);
if (!$ins->rowCount()) json_response(false, 'Already registered.');
create_notification((int)$user['id'], 'Event registration confirmed', 'You are registered for "' . $ev['title'] . '".', 'event', url('student/events.php'));
json_response(true, 'Registered for the event.');
