<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect(dashboard_url_for_role(current_user()['role_name']));

$pageTitle = 'Parent / Guardian Registration';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $first = trim($_POST['first_name'] ?? '');
    $last  = trim($_POST['last_name'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $phone = trim($_POST['phone'] ?? '');
    $pass  = (string)($_POST['password'] ?? '');
    $pass2 = (string)($_POST['password_confirm'] ?? '');
    $childEmail = strtolower(trim($_POST['child_email'] ?? ''));
    $relationship = trim($_POST['relationship'] ?? '');

    if ($first === '' || $last === '') $errors[] = 'Your name is required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    if ($relationship === '') $errors[] = 'Please state your relationship to the child.';

    $childStudent = null;
    if ($childEmail !== '') {
        $stmt = db()->prepare(
            'SELECT s.*, u.first_name, u.last_name FROM students s JOIN users u ON u.id = s.user_id WHERE u.email = ?'
        );
        $stmt->execute([$childEmail]);
        $childStudent = $stmt->fetch() ?: null;
        if (!$childStudent) $errors[] = 'No student account found with that email. Ask your child to register first.';
    }

    if (!$errors) {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn()) $errors[] = 'An account with this email already exists.';
    }

    if (!$errors) {
        try {
            db()->beginTransaction();
            $roleId = (int)db()->query("SELECT id FROM roles WHERE name='parent'")->fetchColumn();
            db()->prepare('INSERT INTO users (role_id, first_name, last_name, email, phone, password_hash) VALUES (?,?,?,?,?,?)')
               ->execute([$roleId, $first, $last, $email, $phone ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
            $userId = (int)db()->lastInsertId();
            db()->prepare('INSERT INTO parents_guardians (user_id) VALUES (?)')->execute([$userId]);
            $guardianId = (int)db()->lastInsertId();

            if ($childStudent) {
                // Link child — match or create the student_guardians record
                $link = db()->prepare(
                    "UPDATE student_guardians SET guardian_id = ?
                     WHERE student_id = ? AND guardian_id IS NULL
                       AND (guardian_email = ? OR guardian_phone = ?)"
                );
                $link->execute([$guardianId, $childStudent['id'], $email, $phone]);
                if ($link->rowCount() === 0) {
                    db()->prepare(
                        'INSERT IGNORE INTO student_guardians (student_id, guardian_id, guardian_name, guardian_phone, guardian_email, relationship, consent_status)
                         VALUES (?,?,?,?,?,?,\'pending\')'
                    )->execute([$childStudent['id'], $guardianId, $first . ' ' . $last, $phone ?: '—', $email, $relationship]);
                }
                create_notification((int)$childStudent['user_id'], 'Guardian linked',
                    "$first $last registered as your parent/guardian on the Academy.", 'info', url('student/profile.php'));
            }
            log_audit('parent_registered', 'parents_guardians', $guardianId);
            db()->commit();
            login_user(['id' => $userId]);
            flash('Welcome, ' . $first . '! Your parent account is ready.');
            redirect('parent/');
        } catch (Throwable $ex) {
            db()->rollBack();
            error_log('parent registration failed: ' . $ex->getMessage());
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-lg mx-auto px-4">
    <div class="card p-8">
      <h1 class="text-2xl font-black">Parent / Guardian Registration</h1>
      <p class="text-sm text-gray-500 mt-1">Create an account to give consent and follow your child's participation.</p>

      <?php foreach ($errors as $err): ?>
        <div class="mt-4 rounded-xl px-4 py-3 text-sm bg-red-50 text-red-700 border border-red-200" role="alert"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post" class="mt-6 space-y-4" novalidate>
        <?= csrf_field() ?>
        <div class="grid grid-cols-2 gap-4">
          <div><label for="first_name" class="label">First name *</label><input id="first_name" class="input" name="first_name" required maxlength="80" value="<?= e($_POST['first_name'] ?? '') ?>"></div>
          <div><label for="last_name" class="label">Last name *</label><input id="last_name" class="input" name="last_name" required maxlength="80" value="<?= e($_POST['last_name'] ?? '') ?>"></div>
        </div>
        <div><label for="email" class="label">Email *</label><input id="email" class="input" type="email" name="email" required maxlength="190" value="<?= e($_POST['email'] ?? '') ?>"></div>
        <div><label for="phone" class="label">Phone</label><input id="phone" class="input" name="phone" maxlength="30" value="<?= e($_POST['phone'] ?? '') ?>"></div>
        <div class="grid grid-cols-2 gap-4">
          <div><label for="password" class="label">Password *</label><input id="password" class="input" type="password" name="password" required minlength="8"></div>
          <div><label for="password_confirm" class="label">Confirm *</label><input id="password_confirm" class="input" type="password" name="password_confirm" required minlength="8"></div>
        </div>
        <div class="border-t pt-4">
          <label for="child_email" class="label">Child's student email (optional — link now)</label>
          <input id="child_email" class="input" type="email" name="child_email" maxlength="190" value="<?= e($_POST['child_email'] ?? '') ?>">
          <label for="relationship" class="label mt-3">Relationship to child *</label>
          <input id="relationship" class="input" name="relationship" required maxlength="60" placeholder="e.g. Mother" value="<?= e($_POST['relationship'] ?? '') ?>">
        </div>
        <button class="btn-primary w-full">Create parent account</button>
      </form>
      <p class="text-center text-sm text-gray-500 mt-4">Already have an account? <a href="<?= url('login.php') ?>" class="text-brand-700 font-semibold">Login</a></p>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
