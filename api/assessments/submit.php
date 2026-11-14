<?php
// POST /api/assessments/submit.php  {answers: {question_id: option_id}}
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_post();
$user = require_role('student');
csrf_verify();
$student = student_for_user((int)$user['id']);
$sid = (int)$student['id'];
$payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$answers = $payload['answers'] ?? [];

$assessment = db()->query("SELECT * FROM career_assessments WHERE is_active = 1 ORDER BY id LIMIT 1")->fetch();
if (!$assessment) json_response(false, 'No assessment available.');

$stmt = db()->prepare('SELECT created_at FROM assessment_results WHERE student_id = ? AND assessment_id = ? ORDER BY created_at DESC LIMIT 1');
$stmt->execute([$sid, $assessment['id']]);
$latest = $stmt->fetchColumn();
$retakeDays = (int)($assessment['retake_days'] ?: 90);
if ($latest && (time() - strtotime($latest)) < $retakeDays * 86400) {
    json_response(false, "You can retake the assessment after $retakeDays days.", [], 429);
}

$scores = [];
$valid = [];
$optStmt = db()->prepare('SELECT ao.weights FROM assessment_options ao JOIN assessment_questions aq ON aq.id = ao.question_id WHERE ao.id = ? AND aq.assessment_id = ?');
foreach ($answers as $qid => $oid) {
    $optStmt->execute([(int)$oid, $assessment['id']]);
    $w = $optStmt->fetchColumn();
    if ($w === false) continue;
    $valid[] = [(int)$qid, (int)$oid];
    foreach ((json_decode($w, true) ?: []) as $cat => $pts) $scores[$cat] = ($scores[$cat] ?? 0) + (int)$pts;
}
if (!$valid) json_response(false, 'No valid answers submitted.');
arsort($scores);
$top = array_slice(array_keys($scores), 0, 3);

try {
    db()->beginTransaction();
    db()->prepare('INSERT INTO assessment_results (student_id, assessment_id, scores, recommendations) VALUES (?,?,?,?)')
       ->execute([$sid, $assessment['id'], json_encode($scores), json_encode([
           'interest_areas' => $top,
           'disclaimer' => 'These results are guidance — not a definitive determination of your future career.',
       ])]);
    $resultId = (int)db()->lastInsertId();
    $ins = db()->prepare('INSERT INTO assessment_answers (result_id, question_id, option_id) VALUES (?,?,?)');
    foreach ($valid as [$qid, $oid]) $ins->execute([$resultId, $qid, $oid]);
    db()->prepare("UPDATE students SET baseline_completed_at = COALESCE(baseline_completed_at, NOW()), onboarding_step = GREATEST(onboarding_step, 4) WHERE id = ?")->execute([$sid]);
    db()->commit();
} catch (Throwable $e) {
    db()->rollBack();
    json_response(false, 'Could not save the assessment.', [], 500);
}
award_points($sid, 50, 'Completed baseline assessment', 'assessment', $resultId);
award_badge($sid, 'career_explorer');
json_response(true, 'Assessment submitted.', ['top_interests' => $top]);
