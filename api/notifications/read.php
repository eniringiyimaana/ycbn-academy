<?php
// POST /api/notifications/read.php  {id?} — mark one (or all) notifications read
require_once dirname(__DIR__, 2) . '/includes/auth.php';
require_post();
$user = require_login();
csrf_verify();
$payload = json_decode(file_get_contents('php://input'), true) ?? $_POST;

if (!empty($payload['id'])) {
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?')
       ->execute([(int)$payload['id'], $user['id']]);
} else {
    db()->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = ?')->execute([$user['id']]);
}
json_response(true, 'Notifications updated.');
