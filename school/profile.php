<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('school_admin');
$stmt = db()->prepare('SELECT * FROM schools WHERE admin_user_id = ?');
$stmt->execute([$user['id']]);
$school = $stmt->fetch();
$pageTitle = 'School Profile';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    db()->prepare('UPDATE schools SET location=?, district=?, contact_person=?, phone=?, email=? WHERE id=?')
       ->execute([trim($_POST['location'] ?? '') ?: null, trim($_POST['district'] ?? '') ?: null,
                  trim($_POST['contact_person'] ?? '') ?: null, trim($_POST['phone'] ?? '') ?: null,
                  trim($_POST['email'] ?? '') ?: null, $school['id']]);
    flash('School profile updated.');
    redirect('school/profile.php');
}
include dirname(__DIR__) . '/includes/app_header.php';
?>
<form method="post" class="card p-6 max-w-xl space-y-4">
  <?= csrf_field() ?>
  <h3 class="font-bold">School profile</h3>
  <div><label for="school_name" class="label">School name</label><input id="school_name" class="input bg-gray-50" value="<?= e($school['name']) ?>" disabled><p class="form-hint">Contact YCBN to change the registered school name.</p></div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label for="location" class="label">Location</label><input id="location" class="input" name="location" maxlength="190" value="<?= e($school['location'] ?? '') ?>"></div>
    <div><label for="district" class="label">District</label><input id="district" class="input" name="district" maxlength="100" value="<?= e($school['district'] ?? '') ?>"></div>
    <div><label for="contact_person" class="label">Contact person</label><input id="contact_person" class="input" name="contact_person" maxlength="120" value="<?= e($school['contact_person'] ?? '') ?>"></div>
    <div><label for="phone" class="label">Phone</label><input id="phone" class="input" name="phone" maxlength="30" value="<?= e($school['phone'] ?? '') ?>"></div>
  </div>
  <div><label for="email" class="label">Email</label><input id="email" class="input" type="email" name="email" maxlength="190" value="<?= e($school['email'] ?? '') ?>"></div>
  <button class="btn-primary">Save</button>
</form>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
