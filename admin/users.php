<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin');
$pageTitle = 'Users';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'create') {
        $first = trim($_POST['first_name'] ?? '');
        $last  = trim($_POST['last_name'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $pass  = (string)($_POST['password'] ?? '');
        $roleId = (int)($_POST['role_id'] ?? 0);
        if (!$first || !$last || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($pass) < 8 || !$roleId) {
            flash('Fill in all fields. Password needs 8+ characters.', 'error');
        } else {
            $chk = db()->prepare('SELECT 1 FROM users WHERE email = ?'); $chk->execute([$email]);
            if ($chk->fetchColumn()) { flash('Email already in use.', 'error'); redirect('admin/users.php'); }
            db()->prepare('INSERT INTO users (role_id, first_name, last_name, email, phone, password_hash) VALUES (?,?,?,?,?,?)')
               ->execute([$roleId, $first, $last, $email, trim($_POST['phone'] ?? '') ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
            $newId = (int)db()->lastInsertId();
            // Mentor accounts get a pending mentor profile automatically
            $roleName = db()->prepare('SELECT name FROM roles WHERE id = ?'); $roleName->execute([$roleId]);
            if ($roleName->fetchColumn() === 'mentor') {
                db()->prepare('INSERT INTO mentors (user_id) VALUES (?)')->execute([$newId]);
            }
            if ($roleName === null) {}
            log_audit('user_created', 'users', $newId);
            flash('User created.');
        }
    }
    if ($action === 'toggle') {
        $uid = (int)$_POST['user_id'];
        if ($uid !== (int)$user['id']) {
            db()->prepare("UPDATE users SET status = IF(status='active','suspended','active') WHERE id = ?")->execute([$uid]);
            log_audit('user_status_toggled', 'users', $uid);
            flash('User status updated.');
        } else {
            flash('You cannot suspend your own account.', 'error');
        }
    }
    if ($action === 'reset_password') {
        $uid = (int)$_POST['user_id'];
        $new = bin2hex(random_bytes(4)); // 8-char temporary password
        db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
        log_audit('password_reset_by_admin', 'users', $uid);
        flash('Temporary password: ' . $new . ' — share it securely and ask the user to change it.');
    }
    redirect('admin/users.php');
}

$q = trim($_GET['q'] ?? '');
$where = '1=1'; $params = [];
if ($q !== '') { $where = "(u.first_name LIKE ? OR u.last_name LIKE ? OR u.email LIKE ?)"; $params = ["%$q%","%$q%","%$q%"]; }
$stmt = db()->prepare("SELECT u.*, r.label AS role_label FROM users u JOIN roles r ON r.id=u.role_id WHERE $where ORDER BY u.created_at DESC LIMIT 200");
$stmt->execute($params);
$users = $stmt->fetchAll();
$roles = db()->query('SELECT * FROM roles ORDER BY id')->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="flex flex-col sm:flex-row gap-3 sm:items-center sm:justify-between mb-5">
  <form method="get" class="flex gap-2 flex-1 max-w-md">
    <input class="input" type="search" name="q" value="<?= e($q) ?>" placeholder="Search users…">
    <button class="btn-primary">Search</button>
  </form>
  <button class="btn-primary" data-modal-open="newUserModal">＋ Create user</button>
</div>

<div class="card overflow-x-auto">
  <table class="table-app min-w-[760px]">
    <thead><tr><th>User</th><th>Role</th><th>Status</th><th>Last login</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($users as $u): ?>
      <tr>
        <td><div class="font-semibold"><?= e($u['first_name'] . ' ' . $u['last_name']) ?></div><div class="text-xs text-gray-400"><?= e($u['email']) ?></div></td>
        <td><span class="text-xs px-2 py-0.5 rounded-full bg-brand-50 text-brand-700 font-semibold"><?= e($u['role_label']) ?></span></td>
        <td><?= status_badge($u['status']) ?></td>
        <td class="text-xs text-gray-400"><?= $u['last_login_at'] ? e(time_ago($u['last_login_at'])) : 'never' ?></td>
        <td class="whitespace-nowrap">
          <form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
            <button name="action" value="toggle" class="text-xs font-semibold text-gray-500" data-confirm="Change this user's status?"><?= $u['status'] === 'active' ? 'Suspend' : 'Activate' ?></button></form>
          <form method="post" class="inline ml-2"><?= csrf_field() ?><input type="hidden" name="user_id" value="<?= (int)$u['id'] ?>">
            <button name="action" value="reset_password" class="text-xs font-semibold text-brand-700" data-confirm="Generate a new temporary password?">Reset password</button></form>
        </td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newUserModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="font-bold">Create user</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="create">
      <div class="grid grid-cols-2 gap-3">
        <div><label for="first_name" class="label">First name</label><input id="first_name" class="input" name="first_name" required maxlength="80"></div>
        <div><label for="last_name" class="label">Last name</label><input id="last_name" class="input" name="last_name" required maxlength="80"></div>
      </div>
      <div><label for="email" class="label">Email</label><input id="email" class="input" type="email" name="email" required maxlength="190"></div>
      <div><label for="phone" class="label">Phone</label><input id="phone" class="input" name="phone" maxlength="30"></div>
      <div><label for="role_id" class="label">Role</label>
        <select id="role_id" class="input" name="role_id"><?php foreach ($roles as $r): ?><option value="<?= (int)$r['id'] ?>"><?= e($r['label']) ?></option><?php endforeach; ?></select></div>
      <div><label for="password" class="label">Temporary password</label><input id="password" class="input" name="password" required minlength="8"><p class="form-hint">User should change it after first login.</p></div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Create</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
