<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$pageTitle = 'My Profile';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? 'profile';

    if ($action === 'profile') {
        $eduLvl = $_POST['education_level'] ?? null;
        if ($eduLvl !== null && !in_array($eduLvl, ['primary','o_level','a_level','tertiary','university','other'], true)) $eduLvl = null;
        $entrep = in_array($_POST['entrepreneurship_interest'] ?? '', ['yes','no','maybe'], true) ? $_POST['entrepreneurship_interest'] : 'maybe';
        $digital = in_array($_POST['digital_skills_level'] ?? '', ['beginner','intermediate','advanced'], true) ? $_POST['digital_skills_level'] : 'beginner';

        db()->prepare('UPDATE students SET district=?, sub_county=?, class_level=?, education_level=?, career_interests=?,
                       subjects_of_interest=?, skills=?, hobbies=?, leadership_experience=?, entrepreneurship_interest=?,
                       digital_skills_level=?, emergency_contact_name=?, emergency_contact_phone=?, onboarding_step=GREATEST(onboarding_step,2)
                       WHERE id = ?')
           ->execute([
               trim($_POST['district'] ?? '') ?: null, trim($_POST['sub_county'] ?? '') ?: null,
               trim($_POST['class_level'] ?? '') ?: null, $eduLvl, trim($_POST['career_interests'] ?? '') ?: null,
               trim($_POST['subjects_of_interest'] ?? '') ?: null, trim($_POST['skills'] ?? '') ?: null,
               trim($_POST['hobbies'] ?? '') ?: null, trim($_POST['leadership_experience'] ?? '') ?: null,
               $entrep, $digital, trim($_POST['emergency_contact_name'] ?? '') ?: null,
               trim($_POST['emergency_contact_phone'] ?? '') ?: null, $student['id']]);
        db()->prepare('UPDATE users SET phone = ? WHERE id = ?')->execute([trim($_POST['phone'] ?? '') ?: null, $user['id']]);
        log_audit('profile_updated', 'students', $student['id']);
        flash('Profile updated.');
    }

    if ($action === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $new2    = (string)($_POST['new_password_confirm'] ?? '');
        if (!password_verify($current, $user['password_hash'])) {
            flash('Current password is incorrect.', 'error');
        } elseif (strlen($new) < 8 || $new !== $new2) {
            flash('New password must be at least 8 characters and match the confirmation.', 'error');
        } else {
            db()->prepare('UPDATE users SET password_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $user['id']]);
            log_audit('password_changed', 'users', $user['id']);
            flash('Password changed.');
        }
    }
    redirect('student/profile.php');
}

$guardians = db()->prepare('SELECT * FROM student_guardians WHERE student_id = ?');
$guardians->execute([$student['id']]);
$guardians = $guardians->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="grid lg:grid-cols-3 gap-5">
  <div class="card p-6 text-center">
    <span class="inline-flex w-20 h-20 rounded-full bg-brand-100 text-brand-700 font-black items-center justify-center text-2xl">
      <?= e(strtoupper(substr($user['first_name'],0,1).substr($user['last_name'],0,1))) ?>
    </span>
    <h2 class="font-bold mt-3"><?= e($user['first_name'] . ' ' . ($student['middle_name'] ? $student['middle_name'] . ' ' : '') . $user['last_name']) ?></h2>
    <p class="text-xs text-gray-400"><?= e($user['email']) ?></p>
    <div class="mt-3 flex justify-center gap-2 flex-wrap">
      <span class="text-xs px-2 py-1 rounded-full bg-brand-50 text-brand-700 font-semibold"><?= e(ucfirst($student['academy_level'])) ?></span>
      <span class="text-xs px-2 py-1 rounded-full bg-gray-100 text-gray-600"><?= number_format((int)$student['points_total']) ?> pts</span>
      <?php if ($student['date_of_birth']): ?><span class="text-xs px-2 py-1 rounded-full bg-gray-100 text-gray-600">Age <?= student_age($student['date_of_birth']) ?></span><?php endif; ?>
    </div>

    <h3 class="font-bold text-sm mt-6 text-left">Guardian &amp; consent</h3>
    <?php if (!$guardians): ?><p class="text-xs text-gray-400 mt-2 text-left">No guardian linked.</p><?php endif; ?>
    <?php foreach ($guardians as $g): ?>
      <div class="mt-2 text-left rounded-xl bg-gray-50 p-3 text-xs">
        <div class="font-semibold"><?= e($g['guardian_name']) ?> <span class="text-gray-400">(<?= e($g['relationship']) ?>)</span></div>
        <div class="mt-1 flex items-center gap-2">Consent: <?= status_badge($g['consent_status']) ?></div>
      </div>
    <?php endforeach; ?>
  </div>

  <form method="post" class="card p-6 lg:col-span-2 space-y-4">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="profile">
    <h3 class="font-bold">Edit profile</h3>
    <div class="grid sm:grid-cols-2 gap-4">
      <div><label for="phone" class="label">Phone</label><input id="phone" class="input" name="phone" maxlength="30" value="<?= e($user['phone'] ?? '') ?>"></div>
      <div><label for="class_level" class="label">Class / Level</label><input id="class_level" class="input" name="class_level" maxlength="60" value="<?= e($student['class_level'] ?? '') ?>"></div>
      <div><label for="district" class="label">District</label><input id="district" class="input" name="district" maxlength="100" value="<?= e($student['district'] ?? '') ?>"></div>
      <div><label for="sub_county" class="label">Sub-county</label><input id="sub_county" class="input" name="sub_county" maxlength="100" value="<?= e($student['sub_county'] ?? '') ?>"></div>
      <div><label for="education_level" class="label">Education level</label>
        <select id="education_level" class="input" name="education_level">
          <option value="">Select…</option>
          <?php foreach (['primary'=>'Primary','o_level'=>'O-Level','a_level'=>'A-Level','tertiary'=>'Tertiary','university'=>'University','other'=>'Other'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= ($student['education_level'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div><label for="digital_skills_level" class="label">Digital skills</label>
        <select id="digital_skills_level" class="input" name="digital_skills_level">
          <?php foreach (['beginner'=>'Beginner','intermediate'=>'Intermediate','advanced'=>'Advanced'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= ($student['digital_skills_level'] ?? 'beginner') === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div><label for="career_interests" class="label">Career interests</label><input id="career_interests" class="input" name="career_interests" value="<?= e($student['career_interests'] ?? '') ?>"></div>
      <div><label for="subjects_of_interest" class="label">Subjects of interest</label><input id="subjects_of_interest" class="input" name="subjects_of_interest" value="<?= e($student['subjects_of_interest'] ?? '') ?>"></div>
      <div><label for="skills" class="label">Skills</label><input id="skills" class="input" name="skills" value="<?= e($student['skills'] ?? '') ?>"></div>
      <div><label for="hobbies" class="label">Hobbies</label><input id="hobbies" class="input" name="hobbies" value="<?= e($student['hobbies'] ?? '') ?>"></div>
      <div class="sm:col-span-2"><label for="leadership_experience" class="label">Leadership experience</label><textarea id="leadership_experience" class="input" name="leadership_experience" rows="2"><?= e($student['leadership_experience'] ?? '') ?></textarea></div>
      <div><label for="entrepreneurship_interest" class="label">Entrepreneurship interest</label>
        <select id="entrepreneurship_interest" class="input" name="entrepreneurship_interest">
          <?php foreach (['yes'=>'Yes','no'=>'No','maybe'=>'Maybe'] as $v=>$l): ?>
            <option value="<?= $v ?>" <?= ($student['entrepreneurship_interest'] ?? 'maybe') === $v ? 'selected' : '' ?>><?= $l ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div></div>
      <div><label for="emergency_contact_name" class="label">Emergency contact name</label><input id="emergency_contact_name" class="input" name="emergency_contact_name" maxlength="120" value="<?= e($student['emergency_contact_name'] ?? '') ?>"></div>
      <div><label for="emergency_contact_phone" class="label">Emergency contact phone</label><input id="emergency_contact_phone" class="input" name="emergency_contact_phone" maxlength="30" value="<?= e($student['emergency_contact_phone'] ?? '') ?>"></div>
    </div>
    <button class="btn-primary">Save profile</button>
  </form>

  <form method="post" class="card p-6 lg:col-span-3 space-y-4 max-w-md">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="password">
    <h3 class="font-bold">Change password</h3>
    <div><label for="current_password" class="label">Current password</label><input id="current_password" class="input" type="password" name="current_password" required></div>
    <div><label for="new_password" class="label">New password (min 8 chars)</label><input id="new_password" class="input" type="password" name="new_password" required minlength="8"></div>
    <div><label for="new_password_confirm" class="label">Confirm new password</label><input id="new_password_confirm" class="input" type="password" name="new_password_confirm" required minlength="8"></div>
    <button class="btn-primary">Change password</button>
  </form>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
