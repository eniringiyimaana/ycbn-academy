<?php
// ============================================================================
// Notification service — in-app now, email/SMS/WhatsApp adapters later.
// Keep notification logic separate from business logic: call these functions,
// never inline sending logic into controllers.
// ============================================================================

/** Create an in-app notification. */
function create_notification(int $userId, string $title, string $message = '', string $type = 'info', ?string $link = null): void
{
    $stmt = db()->prepare(
        'INSERT INTO notifications (user_id, title, message, type, link) VALUES (?,?,?,?,?)'
    );
    $stmt->execute([$userId, $title, $message, $type, $link]);
}

/**
 * Send an email. Stub ready for SMTP/API integration (PHPMailer, etc.).
 * Returns false until an adapter is configured.
 */
function sendEmail(string $to, string $subject, string $body): bool
{
    // TODO: integrate SMTP / transactional email provider.
    // mail($to, $subject, $body); // basic fallback — enable only if the server is configured
    error_log("sendEmail stub: to=$to subject=$subject");
    return false;
}

/**
 * Send an SMS. Stub ready for Africa's Talking / Twilio / etc.
 */
function sendSMS(string $phone, string $message): bool
{
    // TODO: integrate SMS gateway.
    error_log("sendSMS stub: to=$phone msg=$message");
    return false;
}

/** Unified notification entry point: in-app always, email/SMS optional. */
function sendNotification(int $userId, string $title, string $message, string $type = 'info', ?string $link = null, bool $alsoEmail = false): void
{
    create_notification($userId, $title, $message, $type, $link);
    if ($alsoEmail) {
        $stmt = db()->prepare('SELECT email, first_name FROM users WHERE id = ?');
        $stmt->execute([$userId]);
        if ($u = $stmt->fetch()) {
            sendEmail($u['email'], $title, "Hello {$u['first_name']},\n\n{$message}\n\n— " . ORG_NAME);
        }
    }
}
