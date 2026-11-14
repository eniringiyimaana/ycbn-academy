<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Opportunities';
$cat = trim($_GET['category'] ?? '');
$q = trim($_GET['q'] ?? '');
$allowed = ['scholarship','competition','internship','volunteering','youth_programme','entrepreneurship','training','fellowship','event'];
$opps = [];
try {
    $sql = "SELECT * FROM opportunities WHERE status='published'";
    $params = [];
    if ($cat && in_array($cat, $allowed, true)) { $sql .= " AND category = ?"; $params[] = $cat; }
    if ($q !== '') { $sql .= " AND (title LIKE ? OR organisation LIKE ? OR description LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; $params[] = "%$q%"; }
    $sql .= " ORDER BY (deadline IS NULL), deadline ASC LIMIT 60";
    $stmt = db()->prepare($sql); $stmt->execute($params);
    $opps = $stmt->fetchAll();
} catch (Throwable $e) {}
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black">Opportunities Hub</h1>
    <p class="text-gray-500 mt-2">Scholarships, competitions, internships and youth programmes — curated every Friday.</p>

    <form method="get" class="mt-8 flex flex-col sm:flex-row gap-3">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search opportunities…" class="input flex-1">
      <select name="category" class="input sm:w-60">
        <option value="">All categories</option>
        <?php foreach ($allowed as $c): ?>
          <option value="<?= $c ?>" <?= $cat === $c ? 'selected' : '' ?>><?= e(ucwords(str_replace('_', ' ', $c))) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn-primary">Filter</button>
    </form>

    <?php if (!$opps): ?>
      <p class="text-gray-400 mt-8">No opportunities found.</p>
    <?php else: ?>
    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5 mt-8">
      <?php foreach ($opps as $o): ?>
      <div class="card p-6 flex flex-col">
        <div class="flex items-center justify-between">
          <span class="text-xs font-bold text-brand-600 uppercase tracking-wide"><?= e(ucwords(str_replace('_', ' ', $o['category']))) ?></span>
          <?php if ($o['deadline']): $left = (strtotime($o['deadline']) - time()) / 86400; ?>
            <span class="text-xs <?= $left < 7 ? 'text-red-500' : 'text-gray-400' ?>">⏳ <?= e(date('d M Y', strtotime($o['deadline']))) ?></span>
          <?php endif; ?>
        </div>
        <h3 class="font-bold mt-2"><?= e($o['title']) ?></h3>
        <p class="text-xs text-gray-400 mt-0.5"><?= e($o['organisation'] ?? '') ?><?= $o['location'] ? ' · ' . e($o['location']) : '' ?></p>
        <p class="text-sm text-gray-500 mt-2 flex-1"><?= e(mb_strimwidth((string)$o['description'], 0, 140, '…')) ?></p>
        <div class="mt-4 flex gap-2">
          <?php if ($o['application_url']): ?>
            <a href="<?= e($o['application_url']) ?>" target="_blank" rel="noopener" class="btn-primary flex-1 text-center">Apply</a>
          <?php endif; ?>
          <a href="<?= url(is_logged_in() ? 'student/opportunities.php' : 'login.php') ?>" class="btn-outline flex-1 text-center">Track</a>
        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
