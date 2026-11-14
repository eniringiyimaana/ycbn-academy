<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Career Discovery';
$q = trim($_GET['q'] ?? '');
$catId = (int)($_GET['category'] ?? 0);
$categories = $profiles = [];
try {
    $categories = db()->query('SELECT * FROM career_categories ORDER BY name')->fetchAll();
    $sql = "SELECT cp.*, cc.name AS category_name FROM career_profiles cp
            JOIN career_categories cc ON cc.id = cp.category_id WHERE cp.status='published'";
    $params = [];
    if ($q !== '') { $sql .= " AND (cp.title LIKE ? OR cp.summary LIKE ?)"; $params[] = "%$q%"; $params[] = "%$q%"; }
    if ($catId) { $sql .= " AND cp.category_id = ?"; $params[] = $catId; }
    $sql .= " ORDER BY cp.created_at DESC LIMIT 60";
    $stmt = db()->prepare($sql);
    $stmt->execute($params);
    $profiles = $stmt->fetchAll();
} catch (Throwable $e) {}
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black">Career Discovery</h1>
    <p class="text-gray-500 mt-2 max-w-2xl">Explore career fields, pathways and real career profiles. Topics include career exploration, subject &amp; course selection, university and TVET pathways, employability, entrepreneurship, digital and emerging careers.</p>

    <form method="get" class="mt-8 flex flex-col sm:flex-row gap-3">
      <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search careers…" class="input flex-1">
      <select name="category" class="input sm:w-64">
        <option value="0">All categories</option>
        <?php foreach ($categories as $c): ?>
          <option value="<?= (int)$c['id'] ?>" <?= $catId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
        <?php endforeach; ?>
      </select>
      <button class="btn-primary">Search</button>
    </form>

    <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4 mt-8">
      <?php foreach ($categories as $c): ?>
        <a href="<?= url('careers.php?category=' . (int)$c['id']) ?>" class="card p-4 flex items-center gap-3 hover:shadow-md transition">
          <span class="text-2xl"><?= e($c['icon'] ?? '💼') ?></span>
          <div><div class="font-semibold text-sm"><?= e($c['name']) ?></div><div class="text-xs text-gray-400 line-clamp-1"><?= e($c['description'] ?? '') ?></div></div>
        </a>
      <?php endforeach; ?>
    </div>

    <h2 class="font-bold text-xl mt-12"><?= $q || $catId ? 'Results' : 'Featured career profiles' ?></h2>
    <?php if (!$profiles): ?>
      <p class="text-gray-400 mt-4">No career content found. Try a different search.</p>
    <?php else: ?>
    <div class="grid sm:grid-cols-2 gap-5 mt-6">
      <?php foreach ($profiles as $p): ?>
      <div class="card p-6">
        <span class="text-xs font-bold text-brand-600 uppercase tracking-wide"><?= e($p['category_name']) ?> · <?= e(ucfirst($p['content_type'])) ?></span>
        <h3 class="font-bold mt-1"><?= e($p['title']) ?></h3>
        <p class="text-sm text-gray-500 mt-2 leading-relaxed"><?= e($p['summary'] ?? '') ?></p>
        <?php if ($p['body']): ?><p class="text-sm text-gray-600 mt-3 leading-relaxed"><?= nl2br(e(mb_strimwidth($p['body'], 0, 260, '…'))) ?></p><?php endif; ?>
        <?php if ($p['video_url']): ?><a class="text-brand-700 text-sm font-semibold mt-3 inline-block" href="<?= e($p['video_url']) ?>" target="_blank" rel="noopener">▶ Watch video</a><?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
