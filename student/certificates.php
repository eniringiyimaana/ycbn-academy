<?php
require_once dirname(__DIR__) . '/includes/auth.php';
$user    = require_role('student');
$student = student_for_user((int)$user['id']);
$sid     = (int)$student['id'];

// --- Printable certificate view ---
if (isset($_GET['view'])) {
    $stmt = db()->prepare("SELECT c.*, u.first_name, u.last_name FROM certificates c
                           JOIN students s ON s.id = c.student_id JOIN users u ON u.id = s.user_id
                           WHERE c.id = ? AND c.student_id = ? AND c.status = 'valid'");
    $stmt->execute([(int)$_GET['view'], $sid]);
    $cert = $stmt->fetch();
    if (!$cert) { flash('Certificate not found.', 'error'); redirect('student/certificates.php'); }
    $verifyUrl = (isset($_SERVER['HTTP_HOST']) ? (empty($_SERVER['HTTPS']) ? 'http://' : 'https://') . $_SERVER['HTTP_HOST'] : '') . url('verify-certificate.php?code=' . urlencode($cert['certificate_number']));
    ?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
<title><?= e($cert['title']) ?></title>
<?php include dirname(__DIR__) . '/includes/head_brand.php'; ?>
<style>
@media print { .no-print { display: none !important; } body { background: white !important; } }
.certificate-frame { border: 10px double #0284c7; }
</style></head>
<body class="bg-gray-100 p-4 sm:p-8">
  <div class="max-w-4xl mx-auto no-print mb-4 flex gap-2">
    <button onclick="window.print()" class="px-5 py-2.5 rounded-xl bg-brand-600 text-white font-semibold text-sm">🖨 Print / Save as PDF</button>
    <a href="<?= url('student/certificates.php') ?>" class="px-5 py-2.5 rounded-xl bg-white border font-semibold text-sm">← Back</a>
  </div>
  <div class="max-w-4xl mx-auto certificate-frame bg-white rounded-lg p-8 sm:p-14 text-center shadow-xl">
    <div class="flex items-center justify-center gap-2">
      <img src="<?= asset('images/logo-mark.png') ?>" alt="YCBN" class="h-14 w-auto">
      <div class="text-left"><div class="font-display font-extrabold text-brand-700 leading-tight">YCBN</div>
        <div class="text-[10px] text-ink-500 leading-tight"><?= e(setting('org_name', ORG_NAME)) ?></div></div>
    </div>
    <p class="mt-6 text-xs tracking-[0.3em] uppercase text-gray-400">Certificate of Achievement</p>
    <h1 class="mt-3 text-2xl sm:text-3xl font-black text-gray-800"><?= e($cert['title']) ?></h1>
    <p class="mt-8 text-sm text-gray-500">This is proudly presented to</p>
    <p class="mt-2 text-3xl sm:text-4xl font-black text-brand-700" style="font-family: Georgia, serif;"><?= e($cert['first_name'] . ' ' . $cert['last_name']) ?></p>
    <p class="mt-6 text-sm text-gray-600 max-w-xl mx-auto">for successfully completing the <?= e($cert['programme_level'] ?? 'programme') ?> of the YCBN Student Career &amp; Leadership Academy.</p>
    <div class="mt-12 flex items-end justify-between text-left text-xs text-gray-500">
      <div>
        <div class="border-t border-gray-400 pt-1 pr-8 font-semibold text-gray-700"><?= e($cert['signatory'] ?? 'Executive Director') ?></div>
        <div>Authorised Signatory</div>
      </div>
      <div class="text-center">
        <div class="font-mono font-bold text-gray-700"><?= e($cert['certificate_number']) ?></div>
        <div>Issued <?= e(date('d M Y', strtotime($cert['issued_at']))) ?></div>
      </div>
      <div class="text-right">
        <div class="inline-block bg-gray-900 text-white font-mono text-[10px] px-2 py-1 rounded">VERIFY</div>
        <div class="mt-1 max-w-[180px] break-all"><?= e($verifyUrl) ?></div>
      </div>
    </div>
  </div>
</body></html>
    <?php
    exit;
}

$pageTitle = 'My Certificates';
$stmt = db()->prepare('SELECT * FROM certificates WHERE student_id = ? ORDER BY issued_at DESC');
$stmt->execute([$sid]);
$certs = $stmt->fetchAll();

// badges
$stmt = db()->prepare("SELECT b.*, sb.awarded_at FROM badges b LEFT JOIN student_badges sb ON sb.badge_id = b.id AND sb.student_id = ? ORDER BY b.id");
$stmt->execute([$sid]);
$badges = $stmt->fetchAll();

include dirname(__DIR__) . '/includes/app_header.php';
?>
<div class="card p-6">
  <h2 class="font-bold">Certificates earned</h2>
  <?php if (!$certs): ?>
    <p class="text-sm text-gray-400 mt-3">No certificates yet. Complete programme levels to earn them!</p>
  <?php else: ?>
  <div class="grid sm:grid-cols-2 gap-4 mt-4">
    <?php foreach ($certs as $c): ?>
    <div class="rounded-2xl border border-brand-100 bg-brand-50/50 p-5">
      <div class="text-2xl">📜</div>
      <h3 class="font-bold mt-2 text-sm"><?= e($c['title']) ?></h3>
      <p class="text-xs text-gray-500 mt-1 font-mono"><?= e($c['certificate_number']) ?></p>
      <p class="text-xs text-gray-400">Issued <?= e(date('d M Y', strtotime($c['issued_at']))) ?> · <?= status_badge($c['status']) ?></p>
      <div class="flex gap-2 mt-3">
        <?php if ($c['status'] === 'valid'): ?>
          <a href="<?= url('student/certificates.php?view=' . (int)$c['id']) ?>" class="btn-primary !px-3 !py-1.5 text-xs">View / Print</a>
        <?php endif; ?>
        <a href="<?= url('verify-certificate.php?code=' . urlencode($c['certificate_number'])) ?>" target="_blank" class="btn-outline !px-3 !py-1.5 text-xs">Verify link</a>
      </div>
    </div>
    <?php endforeach; ?>
  </div>
  <?php endif; ?>
</div>

<div class="card p-6 mt-5">
  <h2 class="font-bold">Badges</h2>
  <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mt-4">
    <?php foreach ($badges as $b): $earned = !empty($b['awarded_at']); ?>
    <div class="rounded-2xl border p-4 text-center <?= $earned ? 'border-brand-200 bg-brand-50/50' : 'border-gray-100 opacity-40' ?>">
      <div class="text-3xl"><?= e($b['icon'] ?? '🏅') ?></div>
      <div class="font-semibold text-xs mt-1"><?= e($b['name']) ?></div>
      <div class="text-[10px] text-gray-400 mt-0.5"><?= $earned ? 'Earned ' . e(date('d M Y', strtotime($b['awarded_at']))) : e($b['description'] ?? '') ?></div>
    </div>
    <?php endforeach; ?>
  </div>
</div>
<?php include dirname(__DIR__) . '/includes/app_footer.php'; ?>
