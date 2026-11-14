<?php
// POST /api/lessons/progress.php  {lesson_id}  — mark a lesson complete (JSON)
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_post();
$user = require_role('student');
csrf_verify();
$student = student_for_user((int)$user['id']);
$payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$lessonId = (int)($payload['lesson_id'] ?? 0);

$stmt = db()->prepare("SELECT * FROM lessons WHERE id = ? AND status = 'published'");
$stmt->execute([$lessonId]);
$lesson = $stmt->fetch();
if (!$lesson) json_response(false, 'Lesson not found.', [], 404);
if (!plan_allows(student_plan_slug((int)$student['id']), $lesson['min_plan_slug'])) {
    json_response(false, 'This lesson requires a higher membership plan.', [], 403);
}

db()->prepare('INSERT INTO lesson_progress (student_id, lesson_id, completed_at) VALUES (?,?,NOW())
               ON DUPLICATE KEY UPDATE completed_at = COALESCE(completed_at, NOW())')
   ->execute([$student['id'], $lessonId]);
award_points((int)$student['id'], (int)setting('points_lesson', '10'), 'Completed lesson: ' . $lesson['title'], 'lesson', $lessonId);
json_response(true, 'Lesson marked complete.');
