<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('mentor');
$stmt = db()->prepare('SELECT * FROM mentors WHERE user_id = ?');
$stmt->execute([$user['id']]);
$mentor = $stmt->fetch();
$pageTitle = 'My Mentor Profile';
$categories = db()->query('SELECT id, name FROM career_categories ORDER BY name')->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $catId = (int)($_POST['career_category_id'] ?? 0) ?: null;
    db()->prepare('UPDATE mentors SET profession=?, organisation=?, biography=?, career_category_id=?, availability=? WHERE id=?')
       ->execute([trim($_POST['profession'] ?? '') ?: null, trim($_POST['organisation'] ?? '') ?: null,
                  trim($_POST['biography'] ?? '') ?: null, $catId, trim($_POST['availability'] ?? '') ?: null, $mentor['id']]);
    // expertise tags
    db()->prepare('DELETE FROM mentor_expertise WHERE mentor_id = ?')->execute([$mentor['id']]);
    foreach (array_filter(array_map('trim', explode(',', $_POST['expertise'] ?? ''))) as $tag) {
        db()->prepare('INSERT IGNORE INTO mentor_expertise (mentor_id, expertise) VALUES (?,?)')->execute([$mentor['id'], mb_substr($tag, 0, 120)]);
    }
    log_audit('mentor_profile_updated', 'mentors', $mentor['id']);
    flash('Profile saved.');
    redirect('mentor/profile.php');
}

$expertise = db()->prepare('SELECT expertise FROM mentor_expertise WHERE mentor_id = ?');
$expertise->execute([$mentor['id']]);
$expertise = array_column($expertise->fetchAll(), 'expertise');

include dirname(__DIR__) . '/includes/app_header.php';
?>
<form method="post" class="card p-6 max-w-2xl space-y-4">
  <?= csrf_field() ?>
  <div class="flex items-center justify-between">
    <h3 class="font-bold">Mentor profile</h3>
    <?= status_badge($mentor['verification_status']) ?>
  </div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label for="profession" class="label">Profession</label><input id="profession" class="input" name="profession" maxlength="120" value="<?= e($mentor['profession'] ?? '') ?>"></div>
    <div><label for="organisation" class="label">Organisation</label><input id="organisation" class="input" name="organisation" maxlength="160" value="<?= e($mentor['organisation'] ?? '') ?>"></div>
  </div>
  <div><label for="biography" class="label">Biography</label><textarea id="biography" class="input" name="biography" rows="4" maxlength="2000"><?= e($mentor['biography'] ?? '') ?></textarea></div>
  <div class="grid sm:grid-cols-2 gap-4">
    <div><label for="career_category_id" class="label">Career category</label>
      <select id="career_category_id" class="input" name="career_category_id"><option value="">—</option>
        <?php foreach ($categories as $c): ?><option value="<?= (int)$c['id'] ?>" <?= (int)$mentor['career_category_id'] === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
      </select></div>
    <div><label for="availability" class="label">Availability</label><input id="availability" class="input" name="availability" maxlength="190" value="<?= e($mentor['availability'] ?? '') ?>" placeholder="e.g. Thursdays 4–6pm"></div>
  </div>
  <div><label for="expertise" class="label">Areas of expertise (comma separated)</label><input id="expertise" class="input" name="expertise" value="<?= e(implode(', ', $expertise)) ?>"></div>
  <button class="btn-primary">Save profile</button>
  <p class="form-hint">🛡️ YCBN verifies all mentor profiles before mentors can schedule sessions with students.</p>
</form>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
