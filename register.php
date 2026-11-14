<?php
require_once __DIR__ . '/includes/auth.php';
if (is_logged_in()) redirect(dashboard_url_for_role(current_user()['role_name']));

$pageTitle = 'Join the Academy';
$errors = [];
$old = $_POST;

$schoolsList = [];
try { $schoolsList = db()->query("SELECT id, name, district FROM schools ORDER BY name")->fetchAll(); } catch (Throwable $e) {}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    // --- collect + validate ---
    $first  = trim($_POST['first_name'] ?? '');
    $middle = trim($_POST['middle_name'] ?? '');
    $last   = trim($_POST['last_name'] ?? '');
    $dob    = trim($_POST['date_of_birth'] ?? '');
    $gender = $_POST['gender'] ?? null;
    $phone  = trim($_POST['phone'] ?? '');
    $email  = strtolower(trim($_POST['email'] ?? ''));
    $pass   = (string)($_POST['password'] ?? '');
    $pass2  = (string)($_POST['password_confirm'] ?? '');
    $country   = trim($_POST['country'] ?? 'Uganda');
    $district  = trim($_POST['district'] ?? '');
    $subcounty = trim($_POST['sub_county'] ?? '');
    $schoolId  = (int)($_POST['school_id'] ?? 0) ?: null;
    $classLvl  = trim($_POST['class_level'] ?? '');
    $eduLvl    = $_POST['education_level'] ?? null;
    $career    = trim($_POST['career_interests'] ?? '');
    $subjects  = trim($_POST['subjects_of_interest'] ?? '');
    $skills    = trim($_POST['skills'] ?? '');
    $hobbies   = trim($_POST['hobbies'] ?? '');
    $leadExp   = trim($_POST['leadership_experience'] ?? '');
    $entrep    = $_POST['entrepreneurship_interest'] ?? 'maybe';
    $digital   = $_POST['digital_skills_level'] ?? 'beginner';
    $emName    = trim($_POST['emergency_contact_name'] ?? '');
    $emPhone   = trim($_POST['emergency_contact_phone'] ?? '');
    $gName  = trim($_POST['guardian_name'] ?? '');
    $gPhone = trim($_POST['guardian_phone'] ?? '');
    $gEmail = trim($_POST['guardian_email'] ?? '');
    $gRel   = trim($_POST['relationship'] ?? '');

    if ($first === '' || $last === '') $errors[] = 'First and last name are required.';
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email address is required.';
    if (strlen($pass) < 8) $errors[] = 'Password must be at least 8 characters.';
    if ($pass !== $pass2) $errors[] = 'Passwords do not match.';
    $dobValid = $dob !== '' && strtotime($dob) && strtotime($dob) < time();
    if (!$dobValid) $errors[] = 'A valid date of birth is required.';
    if (!in_array($gender, ['male','female','other'], true)) $errors[] = 'Please select your gender.';
    if ($eduLvl !== null && !in_array($eduLvl, ['primary','o_level','a_level','tertiary','university','other'], true)) $errors[] = 'Invalid education level.';
    if (!in_array($entrep, ['yes','no','maybe'], true)) $entrep = 'maybe';
    if (!in_array($digital, ['beginner','intermediate','advanced'], true)) $digital = 'beginner';

    // Minor check → guardian required (server-side enforcement, not just JS)
    $age = $dobValid ? (int)date_diff(date_create($dob), date_create('today'))->y : 99;
    if ($age < 18) {
        if ($gName === '' || $gPhone === '' || $gRel === '') {
            $errors[] = 'Students under 18 must provide parent/guardian name, phone and relationship.';
        }
        if ($gEmail !== '' && !filter_var($gEmail, FILTER_VALIDATE_EMAIL)) $errors[] = 'Guardian email is invalid.';
    }

    // unique email
    if (!$errors) {
        $stmt = db()->prepare('SELECT 1 FROM users WHERE email = ?');
        $stmt->execute([$email]);
        if ($stmt->fetchColumn()) $errors[] = 'An account with this email already exists. Try logging in.';
    }

    if (!$errors) {
        try {
            db()->beginTransaction();
            $roleId = (int)db()->query("SELECT id FROM roles WHERE name='student'")->fetchColumn();
            $stmt = db()->prepare('INSERT INTO users (role_id, first_name, last_name, email, phone, password_hash) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$roleId, $first, $last, $email, $phone ?: null, password_hash($pass, PASSWORD_DEFAULT)]);
            $userId = (int)db()->lastInsertId();

            $stmt = db()->prepare(
                'INSERT INTO students (user_id, middle_name, date_of_birth, gender, country, district, sub_county,
                  school_id, class_level, education_level, career_interests, subjects_of_interest, skills, hobbies,
                  leadership_experience, entrepreneurship_interest, digital_skills_level,
                  emergency_contact_name, emergency_contact_phone, onboarding_step)
                 VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,2)'
            );
            $stmt->execute([$userId, $middle ?: null, $dob, $gender, $country, $district ?: null, $subcounty ?: null,
                $schoolId, $classLvl ?: null, $eduLvl, $career ?: null, $subjects ?: null, $skills ?: null, $hobbies ?: null,
                $leadExp ?: null, $entrep, $digital, $emName ?: null, $emPhone ?: null]);
            $studentId = (int)db()->lastInsertId();

            if ($age < 18) {
                // Link to an existing guardian account if one exists for this phone/email
                $gid = null;
                $gst = db()->prepare(
                    'SELECT pg.id FROM parents_guardians pg JOIN users u ON u.id = pg.user_id
                     WHERE u.email = ? OR u.phone = ? LIMIT 1'
                );
                $gst->execute([$gEmail ?: '—', $gPhone]);
                $gid = $gst->fetchColumn() ?: null;
                db()->prepare(
                    'INSERT INTO student_guardians (student_id, guardian_id, guardian_name, guardian_phone, guardian_email, relationship, consent_status)
                     VALUES (?,?,?,?,?,?,\'pending\')'
                )->execute([$studentId, $gid, $gName, $gPhone, $gEmail ?: null, $gRel]);
            }

            log_audit('student_registered', 'students', $studentId);
            db()->commit();

            login_user(['id' => $userId]);
            create_notification($userId, 'Welcome to YCBN Academy! 🎉',
                'Your account is ready. Next: complete the baseline assessment, then choose your membership.',
                'registration', url('student/'));
            flash('Welcome to the Academy, ' . $first . '! Let us get you started.');
            redirect('student/');
        } catch (Throwable $ex) {
            db()->rollBack();
            error_log('registration failed: ' . $ex->getMessage());
            $errors[] = 'Registration failed. Please try again.';
        }
    }
}
include __DIR__ . '/includes/header.php';
?>
<section class="py-12 sm:py-16">
  <div class="max-w-3xl mx-auto px-4">
    <div class="text-center mb-8">
      <h1 class="text-3xl font-black">Join the Academy</h1>
      <p class="text-gray-500 mt-2 text-sm">Create your student account. Fields marked * are required.</p>
    </div>

    <?php foreach ($errors as $err): ?>
      <div class="mb-3 rounded-xl px-4 py-3 text-sm bg-red-50 text-red-700 border border-red-200" role="alert"><?= e($err) ?></div>
    <?php endforeach; ?>

    <form method="post" class="space-y-8" novalidate>
      <?= csrf_field() ?>

      <div class="card p-6">
        <h2 class="font-bold mb-4">1. Personal details</h2>
        <div class="grid sm:grid-cols-3 gap-4">
          <div><label for="first_name" class="label">First name *</label><input id="first_name" class="input" name="first_name" required maxlength="80" value="<?= e($old['first_name'] ?? '') ?>"></div>
          <div><label for="middle_name" class="label">Middle name</label><input id="middle_name" class="input" name="middle_name" maxlength="80" value="<?= e($old['middle_name'] ?? '') ?>"></div>
          <div><label for="last_name" class="label">Last name *</label><input id="last_name" class="input" name="last_name" required maxlength="80" value="<?= e($old['last_name'] ?? '') ?>"></div>
          <div><label for="date_of_birth" class="label">Date of birth *</label><input class="input" type="date" id="date_of_birth" name="date_of_birth" required max="<?= date('Y-m-d') ?>" value="<?= e($old['date_of_birth'] ?? '') ?>"></div>
          <div><label for="gender" class="label">Gender *</label>
            <select id="gender" class="input" name="gender" required>
              <option value="">Select…</option>
              <?php foreach (['male'=>'Male','female'=>'Female','other'=>'Other'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= ($old['gender'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div><label for="phone" class="label">Phone</label><input id="phone" class="input" name="phone" maxlength="30" value="<?= e($old['phone'] ?? '') ?>"></div>
        </div>
      </div>

      <div class="card p-6">
        <h2 class="font-bold mb-4">2. Account</h2>
        <div class="grid sm:grid-cols-2 gap-4">
          <div><label for="email" class="label">Email *</label><input id="email" class="input" type="email" name="email" required maxlength="190" value="<?= e($old['email'] ?? '') ?>"></div>
          <div></div>
          <div><label for="password" class="label">Password *</label><input id="password" class="input" type="password" name="password" required minlength="8" autocomplete="new-password"><p class="form-hint">Minimum 8 characters.</p></div>
          <div><label for="password_confirm" class="label">Confirm password *</label><input id="password_confirm" class="input" type="password" name="password_confirm" required minlength="8" autocomplete="new-password"></div>
        </div>
      </div>

      <div class="card p-6">
        <h2 class="font-bold mb-4">3. Location &amp; school</h2>
        <div class="grid sm:grid-cols-3 gap-4">
          <div><label for="country" class="label">Country</label><input id="country" class="input" name="country" maxlength="80" value="<?= e($old['country'] ?? 'Uganda') ?>"></div>
          <div><label for="district" class="label">District</label><input id="district" class="input" name="district" maxlength="100" value="<?= e($old['district'] ?? '') ?>"></div>
          <div><label for="sub_county" class="label">Sub-county</label><input id="sub_county" class="input" name="sub_county" maxlength="100" value="<?= e($old['sub_county'] ?? '') ?>"></div>
          <div><label for="school_id" class="label">School</label>
            <select id="school_id" class="input" name="school_id">
              <option value="">— Select school —</option>
              <?php foreach ($schoolsList as $s): ?>
                <option value="<?= (int)$s['id'] ?>" <?= (int)($old['school_id'] ?? 0) === (int)$s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?><?= $s['district'] ? ' (' . e($s['district']) . ')' : '' ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div><label for="class_level" class="label">Class / Level</label><input id="class_level" class="input" name="class_level" maxlength="60" placeholder="e.g. S.3" value="<?= e($old['class_level'] ?? '') ?>"></div>
          <div><label for="education_level" class="label">Education level</label>
            <select id="education_level" class="input" name="education_level">
              <option value="">Select…</option>
              <?php foreach (['primary'=>'Primary','o_level'=>'O-Level','a_level'=>'A-Level','tertiary'=>'Tertiary','university'=>'University','other'=>'Other'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= ($old['education_level'] ?? '') === $v ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div class="card p-6">
        <h2 class="font-bold mb-4">4. Interests &amp; background</h2>
        <div class="grid sm:grid-cols-2 gap-4">
          <div><label for="career_interests" class="label">Career interests</label><input id="career_interests" class="input" name="career_interests" maxlength="255" placeholder="e.g. ICT, Medicine" value="<?= e($old['career_interests'] ?? '') ?>"></div>
          <div><label for="subjects_of_interest" class="label">Subjects of interest</label><input id="subjects_of_interest" class="input" name="subjects_of_interest" maxlength="255" value="<?= e($old['subjects_of_interest'] ?? '') ?>"></div>
          <div><label for="skills" class="label">Skills</label><input id="skills" class="input" name="skills" maxlength="255" value="<?= e($old['skills'] ?? '') ?>"></div>
          <div><label for="hobbies" class="label">Hobbies</label><input id="hobbies" class="input" name="hobbies" maxlength="255" value="<?= e($old['hobbies'] ?? '') ?>"></div>
          <div class="sm:col-span-2"><label for="leadership_experience" class="label">Leadership experience</label><textarea id="leadership_experience" class="input" name="leadership_experience" rows="2" maxlength="1000"><?= e($old['leadership_experience'] ?? '') ?></textarea></div>
          <div><label for="entrepreneurship_interest" class="label">Interested in entrepreneurship?</label>
            <select id="entrepreneurship_interest" class="input" name="entrepreneurship_interest">
              <?php foreach (['yes'=>'Yes','no'=>'No','maybe'=>'Maybe'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= ($old['entrepreneurship_interest'] ?? 'maybe') === $v ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
          <div><label for="digital_skills_level" class="label">Digital skills level</label>
            <select id="digital_skills_level" class="input" name="digital_skills_level">
              <?php foreach (['beginner'=>'Beginner','intermediate'=>'Intermediate','advanced'=>'Advanced'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= ($old['digital_skills_level'] ?? 'beginner') === $v ? 'selected' : '' ?>><?= $l ?></option>
              <?php endforeach; ?>
            </select>
          </div>
        </div>
      </div>

      <div class="card p-6">
        <h2 class="font-bold mb-4">5. Emergency contact</h2>
        <div class="grid sm:grid-cols-2 gap-4">
          <div><label for="emergency_contact_name" class="label">Name</label><input id="emergency_contact_name" class="input" name="emergency_contact_name" maxlength="120" value="<?= e($old['emergency_contact_name'] ?? '') ?>"></div>
          <div><label for="emergency_contact_phone" class="label">Phone</label><input id="emergency_contact_phone" class="input" name="emergency_contact_phone" maxlength="30" value="<?= e($old['emergency_contact_phone'] ?? '') ?>"></div>
        </div>
      </div>

      <!-- Guardian block — shown automatically when DOB indicates under 18 -->
      <div id="guardianSection" class="card p-6 border-2 border-brand-200 hidden">
        <h2 class="font-bold mb-1">6. Parent / Guardian details <span class="text-xs font-semibold text-brand-600">(required — student is under 18)</span></h2>
        <p class="text-xs text-gray-500 mb-4">🛡️ Safeguarding: mentorship and other restricted features unlock only after your parent/guardian gives consent. We never share guardian or student contact details publicly.</p>
        <div class="grid sm:grid-cols-2 gap-4">
          <div><label for="guardian_name" class="label">Guardian name *</label><input id="guardian_name" class="input" name="guardian_name" maxlength="120" value="<?= e($old['guardian_name'] ?? '') ?>"></div>
          <div><label for="guardian_phone" class="label">Guardian phone *</label><input id="guardian_phone" class="input" name="guardian_phone" maxlength="30" value="<?= e($old['guardian_phone'] ?? '') ?>"></div>
          <div><label for="guardian_email" class="label">Guardian email</label><input id="guardian_email" class="input" type="email" name="guardian_email" maxlength="190" value="<?= e($old['guardian_email'] ?? '') ?>"></div>
          <div><label for="relationship" class="label">Relationship *</label><input id="relationship" class="input" name="relationship" maxlength="60" placeholder="e.g. Mother, Uncle" value="<?= e($old['relationship'] ?? '') ?>"></div>
        </div>
      </div>

      <div class="card p-6 bg-gray-50">
        <label class="flex items-start gap-3 text-sm text-gray-600">
          <input type="checkbox" required class="mt-1 w-4 h-4 accent-brand-600">
          <span>I agree to the <a class="text-brand-700 underline" href="#" onclick="alert(<?= json_encode(setting('terms', '')) ?>);return false;">programme terms</a> and understand the <a class="text-brand-700 underline" href="#" onclick="alert(<?= json_encode(setting('privacy_policy', '')) ?>);return false;">privacy policy</a>. *</span>
        </label>
      </div>

      <button class="btn-primary w-full text-base">Create my account</button>
      <p class="text-center text-sm text-gray-500">Already registered? <a href="<?= url('login.php') ?>" class="text-brand-700 font-semibold">Login</a></p>
    </form>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
