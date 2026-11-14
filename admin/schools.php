<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'programme_admin');
$pageTitle = 'Schools';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    if ($action === 'save') {
        $id = (int)($_POST['school_id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        if ($name === '') { flash('School name is required.', 'error'); redirect('admin/schools.php'); }
        $fields = [trim($_POST['location'] ?? '') ?: null, trim($_POST['district'] ?? '') ?: null,
                   trim($_POST['contact_person'] ?? '') ?: null, trim($_POST['phone'] ?? '') ?: null,
                   trim($_POST['email'] ?? '') ?: null];
        $status = in_array($_POST['partnership_status'] ?? '', ['prospect','active','inactive'], true) ? $_POST['partnership_status'] : 'prospect';
        if ($id) {
            db()->prepare('UPDATE schools SET name=?, location=?, district=?, contact_person=?, phone=?, email=?, partnership_status=? WHERE id=?')
               ->execute([$name, ...$fields, $status, $id]);
            flash('School updated.');
        } else {
            db()->prepare('INSERT INTO schools (name, location, district, contact_person, phone, email, partnership_status, partnership_date)
                           VALUES (?,?,?,?,?,?,?, ?)')
               ->execute([$name, ...$fields, $status, $status === 'active' ? date('Y-m-d') : null]);
            flash('School added.');
        }
        log_audit('school_saved', 'schools', $id ?: db()->lastInsertId());
    }
    redirect('admin/schools.php');
}

$schools = db()->query(
    "SELECT s.*,
      (SELECT COUNT(*) FROM students st WHERE st.school_id = s.id AND st.status='active') AS students,
      (SELECT COUNT(*) FROM school_ambassadors sa WHERE sa.school_id = s.id AND sa.status='active') AS ambassadors
     FROM schools s ORDER BY s.name"
)->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="mb-5"><button class="btn-primary" data-modal-open="newSchoolModal">＋ Add school</button></div>
<div class="card overflow-x-auto">
  <table class="table-app min-w-[760px]">
    <thead><tr><th>School</th><th>District</th><th>Contact</th><th>Partnership</th><th>Students</th><th>Ambassadors</th><th></th></tr></thead>
    <tbody>
    <?php foreach ($schools as $s): ?>
      <tr>
        <td><div class="font-semibold"><?= e($s['name']) ?></div><div class="text-xs text-gray-400"><?= e($s['location'] ?? '') ?></div></td>
        <td><?= e($s['district'] ?? '—') ?></td>
        <td><div class="text-sm"><?= e($s['contact_person'] ?? '—') ?></div><div class="text-xs text-gray-400"><?= e($s['phone'] ?? '') ?></div></td>
        <td><?= status_badge($s['partnership_status']) ?><?= $s['partnership_date'] ? '<div class="text-xs text-gray-400 mt-0.5">' . e($s['partnership_date']) . '</div>' : '' ?></td>
        <td><?= (int)$s['students'] ?></td>
        <td><?= (int)$s['ambassadors'] ?>/5</td>
        <td><button class="text-brand-700 text-xs font-semibold" data-modal-open="editSchool<?= (int)$s['id'] ?>">Edit</button></td>
      </tr>
      <div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="editSchool<?= (int)$s['id'] ?>">
        <div class="bg-white rounded-2xl p-6 w-full max-w-md">
          <h3 class="font-bold">Edit school</h3>
          <form method="post" class="mt-4 space-y-3">
            <?= csrf_field() ?><input type="hidden" name="action" value="save"><input type="hidden" name="school_id" value="<?= (int)$s['id'] ?>">
            <div><label for="s_<?= (int)$s['id'] ?>_name" class="label">Name</label><input id="s_<?= (int)$s['id'] ?>_name" class="input" name="name" value="<?= e($s['name']) ?>" required></div>
            <div class="grid grid-cols-2 gap-3">
              <div><label for="s_<?= (int)$s['id'] ?>_location" class="label">Location</label><input id="s_<?= (int)$s['id'] ?>_location" class="input" name="location" value="<?= e($s['location'] ?? '') ?>"></div>
              <div><label for="s_<?= (int)$s['id'] ?>_district" class="label">District</label><input id="s_<?= (int)$s['id'] ?>_district" class="input" name="district" value="<?= e($s['district'] ?? '') ?>"></div>
            </div>
            <div><label for="s_<?= (int)$s['id'] ?>_contact_person" class="label">Contact person</label><input id="s_<?= (int)$s['id'] ?>_contact_person" class="input" name="contact_person" value="<?= e($s['contact_person'] ?? '') ?>"></div>
            <div class="grid grid-cols-2 gap-3">
              <div><label for="s_<?= (int)$s['id'] ?>_phone" class="label">Phone</label><input id="s_<?= (int)$s['id'] ?>_phone" class="input" name="phone" value="<?= e($s['phone'] ?? '') ?>"></div>
              <div><label for="s_<?= (int)$s['id'] ?>_email" class="label">Email</label><input id="s_<?= (int)$s['id'] ?>_email" class="input" name="email" value="<?= e($s['email'] ?? '') ?>"></div>
            </div>
            <div><label for="s_<?= (int)$s['id'] ?>_partnership_status" class="label">Partnership status</label>
              <select id="s_<?= (int)$s['id'] ?>_partnership_status" class="input" name="partnership_status">
                <?php foreach (['prospect','active','inactive'] as $st): ?><option value="<?= $st ?>" <?= $s['partnership_status'] === $st ? 'selected' : '' ?>><?= ucfirst($st) ?></option><?php endforeach; ?>
              </select></div>
            <div class="flex gap-2"><button class="btn-primary flex-1">Save</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
          </form>
        </div>
      </div>
    <?php endforeach; ?>
    <?php if (!$schools): ?><tr><td colspan="7" class="text-center text-gray-400 py-8">No schools yet.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newSchoolModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="font-bold">Add school</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save">
      <div><label for="ns_name" class="label">Name *</label><input id="ns_name" class="input" name="name" required maxlength="190"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label for="ns_location" class="label">Location</label><input id="ns_location" class="input" name="location" maxlength="190"></div>
        <div><label for="ns_district" class="label">District</label><input id="ns_district" class="input" name="district" maxlength="100"></div>
      </div>
      <div><label for="ns_contact_person" class="label">Contact person</label><input id="ns_contact_person" class="input" name="contact_person" maxlength="120"></div>
      <div class="grid grid-cols-2 gap-3">
        <div><label for="ns_phone" class="label">Phone</label><input id="ns_phone" class="input" name="phone" maxlength="30"></div>
        <div><label for="ns_email" class="label">Email</label><input id="ns_email" class="input" type="email" name="email" maxlength="190"></div>
      </div>
      <div><label for="ns_partnership_status" class="label">Partnership status</label>
        <select id="ns_partnership_status" class="input" name="partnership_status"><option value="prospect">Prospect</option><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Add school</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
