<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user = require_role('super_admin', 'finance_officer');
$pageTitle = 'Membership Plans';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';

    if ($action === 'save_plan') {
        $id    = (int)($_POST['plan_id'] ?? 0);
        $name  = trim($_POST['name'] ?? '');
        $price = max(0, (float)($_POST['price'] ?? 0));
        $cycle = in_array($_POST['billing_cycle'] ?? '', ['free','monthly','one_off'], true) ? $_POST['billing_cycle'] : 'monthly';
        $benefits = trim($_POST['benefits'] ?? '');
        $desc  = trim($_POST['description'] ?? '');
        if ($name === '') { flash('Plan name is required.', 'error'); redirect('admin/memberships.php'); }

        if ($id) {
            db()->prepare('UPDATE membership_plans SET name=?, price=?, billing_cycle=?, benefits=?, description=? WHERE id=?')
               ->execute([$name, $price, $cycle, $benefits, $desc, $id]);
            flash('Plan updated.');
        } else {
            $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $name));
            db()->prepare('INSERT INTO membership_plans (name, slug, description, price, currency, billing_cycle, benefits) VALUES (?,?,?,?,?,?,?)')
               ->execute([$name, $slug, $desc, $price, setting('currency', 'UGX'), $cycle, $benefits]);
            flash('Plan created.');
        }
        log_audit('plan_saved', 'membership_plans', $id ?: db()->lastInsertId());
    }
    if ($action === 'toggle') {
        db()->prepare('UPDATE membership_plans SET is_active = 1 - is_active WHERE id = ?')->execute([(int)$_POST['plan_id']]);
        flash('Plan status changed.');
    }
    redirect('admin/memberships.php');
}

$plans = db()->query(
    "SELECT p.*, (SELECT COUNT(*) FROM memberships m WHERE m.plan_id = p.id AND m.status='active') AS subscribers
     FROM membership_plans p ORDER BY p.sort_order"
)->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="mb-5"><button class="btn-primary" data-modal-open="newPlanModal">＋ New plan</button></div>

<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">
<?php foreach ($plans as $p): ?>
  <div class="card p-6 flex flex-col <?= $p['is_active'] ? '' : 'opacity-50' ?>">
    <div class="flex items-center justify-between">
      <h3 class="font-bold"><?= e($p['name']) ?></h3>
      <?= $p['is_active'] ? '<span class="text-xs px-2 py-0.5 rounded-full bg-green-100 text-green-700 font-semibold">Active</span>' : '<span class="text-xs px-2 py-0.5 rounded-full bg-gray-100 text-gray-500">Inactive</span>' ?>
    </div>
    <div class="text-2xl font-black text-brand-700 mt-1"><?= $p['price'] > 0 ? format_money($p['price'], $p['currency']) : 'FREE' ?>
      <span class="text-xs text-gray-400 font-medium"><?= e($p['billing_cycle']) ?></span></div>
    <p class="text-xs text-gray-400 mt-1"><?= (int)$p['subscribers'] ?> active subscriber(s)</p>
    <ul class="mt-3 space-y-1 text-sm text-gray-600 flex-1">
      <?php foreach (array_filter(array_map('trim', explode("\n", (string)$p['benefits']))) as $b): ?><li>✓ <?= e($b) ?></li><?php endforeach; ?>
    </ul>
    <div class="flex gap-2 mt-4">
      <button class="btn-outline !px-3 !py-1.5 text-xs flex-1" data-modal-open="editPlan<?= (int)$p['id'] ?>">Edit</button>
      <form method="post" class="flex-1"><?= csrf_field() ?>
        <input type="hidden" name="plan_id" value="<?= (int)$p['id'] ?>">
        <button name="action" value="toggle" class="btn-ghost !px-3 !py-1.5 text-xs w-full"><?= $p['is_active'] ? 'Deactivate' : 'Activate' ?></button>
      </form>
    </div>
  </div>

  <div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="editPlan<?= (int)$p['id'] ?>">
    <div class="bg-white rounded-2xl p-6 w-full max-w-md max-h-[90vh] overflow-y-auto">
      <h3 class="font-bold">Edit plan</h3>
      <form method="post" class="mt-4 space-y-3">
        <?= csrf_field() ?><input type="hidden" name="action" value="save_plan"><input type="hidden" name="plan_id" value="<?= (int)$p['id'] ?>">
        <div><label for="p_<?= (int)$p['id'] ?>_name" class="label">Name</label><input id="p_<?= (int)$p['id'] ?>_name" class="input" name="name" value="<?= e($p['name']) ?>" required></div>
        <div><label for="p_<?= (int)$p['id'] ?>_price" class="label">Price (<?= e(setting('currency', 'UGX')) ?>)</label><input id="p_<?= (int)$p['id'] ?>_price" class="input" type="number" name="price" min="0" step="500" value="<?= (float)$p['price'] ?>"></div>
        <div><label for="p_<?= (int)$p['id'] ?>_billing_cycle" class="label">Billing cycle</label>
          <select id="p_<?= (int)$p['id'] ?>_billing_cycle" class="input" name="billing_cycle">
            <?php foreach (['free'=>'Free','monthly'=>'Monthly','one_off'=>'One-off'] as $v=>$l): ?>
              <option value="<?= $v ?>" <?= $p['billing_cycle'] === $v ? 'selected' : '' ?>><?= $l ?></option><?php endforeach; ?>
          </select></div>
        <div><label for="p_<?= (int)$p['id'] ?>_description" class="label">Description</label><input id="p_<?= (int)$p['id'] ?>_description" class="input" name="description" value="<?= e($p['description'] ?? '') ?>"></div>
        <div><label for="p_<?= (int)$p['id'] ?>_benefits" class="label">Benefits (one per line)</label><textarea id="p_<?= (int)$p['id'] ?>_benefits" class="input" name="benefits" rows="5"><?= e($p['benefits'] ?? '') ?></textarea></div>
        <div class="flex gap-2"><button class="btn-primary flex-1">Save</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
      </form>
    </div>
  </div>
<?php endforeach; ?>
</div>

<div class="modal hidden fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50" id="newPlanModal">
  <div class="bg-white rounded-2xl p-6 w-full max-w-md">
    <h3 class="font-bold">New membership plan</h3>
    <form method="post" class="mt-4 space-y-3">
      <?= csrf_field() ?><input type="hidden" name="action" value="save_plan">
      <div><label for="np_name" class="label">Name</label><input id="np_name" class="input" name="name" required maxlength="100"></div>
      <div><label for="np_price" class="label">Price (<?= e(setting('currency', 'UGX')) ?>)</label><input id="np_price" class="input" type="number" name="price" min="0" step="500" value="0"></div>
      <div><label for="np_billing_cycle" class="label">Billing cycle</label>
        <select id="np_billing_cycle" class="input" name="billing_cycle"><option value="monthly">Monthly</option><option value="one_off">One-off</option><option value="free">Free</option></select></div>
      <div><label for="np_description" class="label">Description</label><input id="np_description" class="input" name="description" maxlength="255"></div>
      <div><label for="np_benefits" class="label">Benefits (one per line)</label><textarea id="np_benefits" class="input" name="benefits" rows="4"></textarea></div>
      <div class="flex gap-2"><button class="btn-primary flex-1">Create plan</button><button type="button" class="btn-ghost" data-modal-close>Cancel</button></div>
    </form>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
