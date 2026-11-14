<?php
require_once __DIR__ . '/includes/auth.php';
$pageTitle = 'Verify Certificate';
$code  = strtoupper(trim($_GET['code'] ?? ''));
$cert  = null;
$checked = false;

if ($code !== '') {
    $checked = true;
    $stmt = db()->prepare(
        "SELECT c.*, u.first_name, u.last_name FROM certificates c
         JOIN students s ON s.id = c.student_id JOIN users u ON u.id = s.user_id
         WHERE c.certificate_number = ?"
    );
    $stmt->execute([$code]);
    $cert = $stmt->fetch() ?: null;
    // Log every verification attempt (audit trail)
    $log = db()->prepare('INSERT INTO certificate_verifications (certificate_number, ip_address) VALUES (?, ?)');
    $log->execute([$code, $_SERVER['REMOTE_ADDR'] ?? null]);
}
include __DIR__ . '/includes/header.php';
?>
<section class="py-16">
  <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
    <h1 class="text-3xl font-black text-center">Certificate Verification</h1>
    <p class="text-center text-gray-500 mt-2">Enter a YCBN certificate number (e.g. YCBN-2026-000001) to confirm it is genuine.</p>

    <form method="get" class="mt-8 flex gap-3">
      <input class="input flex-1" name="code" value="<?= e($code) ?>" placeholder="YCBN-2026-000001" required pattern="[A-Za-z0-9\-]+" maxlength="40">
      <button class="btn-primary">Verify</button>
    </form>

    <?php if ($checked): ?>
      <?php if ($cert && $cert['status'] === 'valid'): ?>
      <div class="card p-6 mt-8 border-l-4 border-green-500">
        <div class="flex items-center gap-3">
          <span class="w-12 h-12 rounded-full bg-green-100 text-green-600 flex items-center justify-center text-2xl">✓</span>
          <div>
            <h2 class="font-bold text-green-700">Valid certificate</h2>
            <p class="text-xs text-gray-400">Verified on <?= e(date('d M Y, H:i')) ?></p>
          </div>
        </div>
        <dl class="mt-5 grid sm:grid-cols-2 gap-x-6 gap-y-3 text-sm">
          <div><dt class="text-gray-400 text-xs">Holder</dt><dd class="font-semibold"><?= e($cert['first_name'] . ' ' . $cert['last_name']) ?></dd></div>
          <div><dt class="text-gray-400 text-xs">Certificate</dt><dd class="font-semibold"><?= e($cert['title']) ?></dd></div>
          <div><dt class="text-gray-400 text-xs">Number</dt><dd class="font-mono"><?= e($cert['certificate_number']) ?></dd></div>
          <div><dt class="text-gray-400 text-xs">Issued</dt><dd><?= e(date('d M Y', strtotime($cert['issued_at']))) ?></dd></div>
          <div><dt class="text-gray-400 text-xs">Programme level</dt><dd><?= e($cert['programme_level'] ?? '—') ?></dd></div>
          <div><dt class="text-gray-400 text-xs">Signatory</dt><dd><?= e($cert['signatory'] ?? '—') ?></dd></div>
        </dl>
      </div>
      <?php elseif ($cert): ?>
      <div class="card p-6 mt-8 border-l-4 border-red-500">
        <h2 class="font-bold text-red-600">Certificate revoked</h2>
        <p class="text-sm text-gray-500 mt-1">Certificate <span class="font-mono"><?= e($code) ?></span> exists but is no longer valid. Contact <?= e(setting('contact_email')) ?> for details.</p>
      </div>
      <?php else: ?>
      <div class="card p-6 mt-8 border-l-4 border-red-500">
        <h2 class="font-bold text-red-600">Not found</h2>
        <p class="text-sm text-gray-500 mt-1">No certificate matches <span class="font-mono"><?= e($code) ?></span>. Check the number and try again.</p>
      </div>
      <?php endif; ?>
    <?php endif; ?>
  </div>
</section>
<?php include __DIR__ . '/includes/footer.php'; ?>
