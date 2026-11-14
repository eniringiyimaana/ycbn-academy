<?php
// student/concern.php — Confidential safeguarding concern form.
// Students may report anonymously (reporter_id NULL). Reports are visible ONLY to
// super_admin / programme_admin in the Safeguarding section — never to mentors,
// school admins, ambassadors, or other students.
require_once __DIR__ . '/../includes/auth.php';
require_role('student', 'school_ambassador', 'parent');

$user = current_user();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $subject   = trim($_POST['subject'] ?? '');
    $details   = trim($_POST['details'] ?? '');
    $anonymous = !empty($_POST['anonymous']);
    if ($subject === '' || $details === '') {
        flash('error', 'Please provide both a subject and details.');
    } else {
        db()->prepare("INSERT INTO safeguarding_reports (reporter_id, subject, details) VALUES (?, ?, ?)")
            ->execute([$anonymous ? null : $user['id'], mb_substr($subject, 0, 190), $details]);
        log_audit('safeguarding_report', 'safeguarding_reports', null, $anonymous ? 'anonymous' : 'user:' . $user['id']);
        // Notify safeguarding contact (super admins) without exposing reporter identity.
        $admins = db()->query("SELECT u.id FROM users u JOIN roles r ON r.id = u.role_id WHERE r.name IN ('super_admin','programme_admin') AND u.status='active'")->fetchAll();
        foreach ($admins as $a) {
            create_notification($a['id'], 'New safeguarding concern', 'A new safeguarding concern has been submitted and requires review.', 'warning', 'admin/safeguarding.php');
        }
        flash('success', 'Thank you. Your concern has been submitted confidentially to the safeguarding team.');
        redirect('student/concern.php');
    }
}

$safeguardingContact = setting('safeguarding_contact', '');
$pageTitle = 'Report a Concern';
require_once __DIR__ . '/../includes/app_header.php';
?>
<div class="max-w-2xl">
  <div class="mb-6">
    <h1 class="text-2xl font-bold text-gray-900">🛡️ Report a Safeguarding Concern</h1>
    <p class="text-gray-500 mt-1">If you or another student feels unsafe, is being treated badly, or something is worrying you — tell us here. This goes <strong>only</strong> to the safeguarding team, never to mentors, schools, or other students.</p>
  </div>

  <?php if ($safeguardingContact): ?>
  <div class="card p-4 mb-6 border-l-4 border-brand-500 bg-brand-50 text-sm text-gray-700">
    Prefer to talk to someone directly? Safeguarding contact: <strong><?= e($safeguardingContact) ?></strong>
  </div>
  <?php endif; ?>

  <div class="card p-6">
    <form method="post" class="space-y-4">
      <?= csrf_field() ?>
      <div>
        <label for="subject" class="label">What is this about? *</label>
        <input id="subject" type="text" name="subject" class="input" maxlength="190" required placeholder="Short summary, e.g. someone is being bullied">
      </div>
      <div>
        <label for="details" class="label">Tell us what happened *</label>
        <textarea id="details" name="details" class="input" rows="7" required placeholder="Share as much detail as you feel comfortable with — who, what, when, where."></textarea>
      </div>
      <label for="anonymous" class="flex items-start gap-3 p-4 rounded-xl bg-gray-50">
        <input id="anonymous" type="checkbox" name="anonymous" value="1" class="mt-1 w-4 h-4 text-brand-600 rounded">
        <span class="text-sm text-gray-700"><strong>Submit anonymously.</strong> We will not record your name with this report. (If you want us to follow up with you directly, leave this unchecked.)</span>
      </label>
      <button class="btn-primary w-full sm:w-auto">Submit confidentially</button>
    </form>
  </div>

  <p class="text-xs text-gray-400 mt-4">In an emergency or if you are in immediate danger, please also contact local emergency services or a trusted adult right away.</p>
</div>
<?php require_once __DIR__ . '/../includes/app_footer.php'; ?>
