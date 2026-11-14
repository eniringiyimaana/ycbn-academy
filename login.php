<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect(dashboard_url_for_role(current_user()['role_name']));

$pageTitle = 'Login';
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email    = strtolower(trim($_POST['email'] ?? ''));
    $password = (string)($_POST['password'] ?? '');

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $errors[] = 'Please enter a valid email and password.';
    } elseif (login_throttled($email)) {
        $errors[] = 'Too many failed attempts. Please wait 15 minutes and try again.';
    } else {
        $stmt = db()->prepare('SELECT * FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            if ($user['status'] !== 'active') {
                $errors[] = 'Your account is not active. Please contact the Academy.';
            } else {
                record_login_attempt($email, true);
                login_user($user);
                flash('Welcome back, ' . $user['first_name'] . '!');
                $stmt = db()->prepare('SELECT r.name FROM roles r WHERE r.id = ?');
                $stmt->execute([$user['role_id']]);
                redirect(dashboard_url_for_role($stmt->fetchColumn() ?: 'student'));
            }
        } else {
            record_login_attempt($email, false);
            $errors[] = 'Incorrect email or password.';
        }
    }
}
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-md mx-auto px-4">
    <div class="card p-8">
      <h1 class="text-2xl font-black text-center">Welcome back</h1>
      <p class="text-center text-gray-500 text-sm mt-1">Login to your YCBN Academy account</p>

      <?php if (isset($_GET['expired'])): ?>
        <div class="mt-4 rounded-xl px-4 py-3 text-sm bg-yellow-50 text-yellow-700 border border-yellow-200">Your session expired. Please log in again.</div>
      <?php endif; ?>
      <?php foreach ($errors as $err): ?>
        <div class="mt-4 rounded-xl px-4 py-3 text-sm bg-red-50 text-red-700 border border-red-200" role="alert"><?= e($err) ?></div>
      <?php endforeach; ?>

      <form method="post" class="mt-6 space-y-4" novalidate>
        <?= csrf_field() ?>
        <div>
          <label class="label" for="email">Email</label>
          <input class="input" type="email" id="email" name="email" required autocomplete="email" value="<?= e($_POST['email'] ?? '') ?>">
        </div>
        <div>
          <label class="label" for="password">Password</label>
          <input class="input" type="password" id="password" name="password" required autocomplete="current-password">
        </div>
        <button class="btn-primary w-full">Login</button>
      </form>

      <p class="text-center text-sm text-gray-500 mt-6">
        New here? <a href="<?= url('register.php') ?>" class="text-brand-700 font-semibold">Create a student account</a>
        · <a href="<?= url('register-parent.php') ?>" class="text-brand-700 font-semibold">Parent/Guardian</a>
      </p>
    </div>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
