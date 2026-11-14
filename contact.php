<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Contact';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $name    = trim($_POST['name'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        flash('Please fill in your name, a valid email and your message.', 'error');
    } else {
        // Record as an announcement-style notification to admins (email adapter comes later)
        $admins = db()->query("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name IN ('super_admin','programme_admin') AND u.status='active'")->fetchAll();
        foreach ($admins as $a) {
            create_notification((int)$a['id'], 'Contact form: ' . $name, "From: $email\n\n$message", 'contact');
        }
        log_audit('contact_form_submitted', null, $email);
        flash('Thank you, ' . $name . '! Your message has been received. We will get back to you soon.');
        redirect('contact.php');
    }
}
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-2 gap-10">
    <div>
      <h1 class="text-3xl font-black">Contact Us</h1>
      <p class="text-gray-500 mt-3">Questions about the Academy, partnerships or mentorship? We would love to hear from you.</p>
      <div class="mt-8 space-y-4 text-sm">
        <div class="flex gap-3"><span>📧</span><span><?= e(setting('contact_email')) ?></span></div>
        <div class="flex gap-3"><span>📞</span><span><?= e(setting('contact_phone')) ?></span></div>
        <div class="flex gap-3"><span>📍</span><span><?= e(setting('address')) ?></span></div>
        <div class="flex gap-3"><span>🛡️</span><span>Safeguarding: <?= e(setting('safeguarding_contact')) ?></span></div>
      </div>
    </div>
    <form method="post" class="card p-6 space-y-4">
      <?= csrf_field() ?>
      <div><label class="label" for="name">Your name</label><input class="input" id="name" name="name" required maxlength="120"></div>
      <div><label class="label" for="email">Email</label><input class="input" type="email" id="email" name="email" required maxlength="190"></div>
      <div><label class="label" for="message">Message</label><textarea class="input" id="message" name="message" rows="5" required maxlength="3000"></textarea></div>
      <button class="btn-primary w-full">Send message</button>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
