<?php
// App (dashboard) shell header. Expects $pageTitle and $user (from require_role).
require_once __DIR__ . '/sidebar.php';
$pageTitle = $pageTitle ?? 'Dashboard';
$unread = 0;
try {
    $stmt = db()->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0');
    $stmt->execute([$user['id']]);
    $unread = (int)$stmt->fetchColumn();
} catch (Throwable $e) {}
$menu = sidebar_menu($user['role_name']);
$currentPath = trim(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');
$base = trim(BASE_URL, '/');
if ($base !== '' && str_starts_with($currentPath, $base)) $currentPath = trim(substr($currentPath, strlen($base)), '/');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
<title><?= e($pageTitle) ?> — YCBN Academy</title>
<?php include __DIR__ . '/head_assets.php'; ?>
<link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
</head>
<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-[100] focus:top-3 focus:left-3 focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-brand-700 focus:text-white focus:font-semibold focus:shadow-lg">Skip to main content</a>
<body class="bg-ink-50 text-ink-700 antialiased">
<div class="min-h-screen lg:flex">

  <!-- Sidebar (desktop) -->
  <aside id="appSidebar" class="fixed inset-y-0 left-0 z-40 w-64 bg-ink-900 transform -translate-x-full lg:translate-x-0 lg:static transition-transform duration-200 overflow-y-auto flex flex-col">
    <div class="p-4 flex items-center gap-2.5 border-b border-white/10">
      <img src="<?= asset('images/logo-mark-light.png') ?>" alt="YCBN" class="h-9 w-auto">
      <div class="leading-none">
        <div class="font-display font-extrabold text-white tracking-tight">YCBN</div>
        <div class="text-[10px] uppercase tracking-[0.16em] text-brand-300 mt-1"><?= e($user['role_label']) ?></div>
      </div>
    </div>
    <nav class="p-3 space-y-1 flex-1">
      <?php foreach ($menu as [$label, $href, $icon]):
        $hrefNorm = trim($href, '/');
        $active = ($hrefNorm === rtrim($currentPath,'/')) || ($hrefNorm !== '' && str_ends_with($currentPath, basename($href)));
      ?>
        <a href="<?= url($href) ?>"
           class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold min-h-[44px] transition
                  <?= $active ? 'bg-gradient-to-r from-brand-500 to-teal-500 text-white shadow-lg shadow-brand-900/50' : 'text-ink-300 hover:bg-white/5 hover:text-white' ?>">
          <span aria-hidden="true" class="w-5 text-center"><?= $icon ?></span> <?= e($label) ?>
        </a>
      <?php endforeach; ?>
    </nav>
    <div class="p-3 border-t border-white/10 space-y-1">
      <a href="<?= url('index.php') ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-ink-400 hover:bg-white/5 hover:text-white min-h-[44px] transition"><i class="fa-solid fa-globe w-5 text-center"></i> Public site</a>
      <a href="<?= url('logout.php') ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm text-red-300 hover:bg-red-500/10 hover:text-red-200 min-h-[44px] transition"><i class="fa-solid fa-arrow-right-from-bracket w-5 text-center"></i> Logout</a>
    </div>
  </aside>
  <div id="sidebarBackdrop" class="fixed inset-0 bg-ink-900/50 backdrop-blur-sm z-30 hidden lg:hidden"></div>

  <!-- Main column -->
  <div class="flex-1 flex flex-col min-w-0">
    <header class="sticky top-0 z-20 bg-white/85 backdrop-blur-xl border-b border-ink-100">
      <div class="flex items-center justify-between px-4 sm:px-6 h-16">
        <div class="flex items-center gap-3">
          <button id="sidebarToggle" class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl border border-ink-200 text-ink-600" aria-label="Open menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
          </button>
          <h1 class="text-lg font-display font-bold text-ink-900 truncate"><?= e($pageTitle) ?></h1>
        </div>
        <div class="flex items-center gap-2 sm:gap-3">
          <?php if ($user['role_name'] === 'student'): ?>
          <a href="<?= url('student/notifications.php') ?>" class="relative inline-flex items-center justify-center w-11 h-11 rounded-xl hover:bg-ink-100 transition" aria-label="Notifications">
            <svg class="w-6 h-6 text-ink-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.4-1.4A2 2 0 0118 14.2V11a6 6 0 10-12 0v3.2a2 2 0 01-.6 1.4L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9"/></svg>
            <?php if ($unread > 0): ?>
              <span class="absolute top-1.5 right-1.5 min-w-[18px] h-[18px] px-1 rounded-full bg-accent-500 text-white text-[10px] font-bold flex items-center justify-center"><?= $unread > 99 ? '99+' : $unread ?></span>
            <?php endif; ?>
          </a>
          <?php endif; ?>
          <div class="hidden sm:block text-right">
            <div class="text-sm font-semibold text-ink-800"><?= e($user['first_name'] . ' ' . $user['last_name']) ?></div>
            <div class="text-xs text-ink-400"><?= e($user['role_label']) ?></div>
          </div>
          <span class="inline-flex items-center justify-center w-10 h-10 rounded-full bg-gradient-to-br from-brand-500 to-teal-500 text-white font-bold text-sm shadow-md shadow-brand-600/25">
            <?= e(strtoupper(substr($user['first_name'], 0, 1) . substr($user['last_name'], 0, 1))) ?>
          </span>
        </div>
      </div>
    </header>

    <main id="main" tabindex="-1" class="flex-1 p-4 sm:p-6 max-w-7xl w-full mx-auto pb-24 lg:pb-10 focus:outline-none">
      <?php foreach (get_flashes() as $f): ?>
        <div class="mb-4 rounded-xl px-4 py-3 text-sm font-medium" role="status" aria-live="polite" <?= $f['type'] === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-green-50 text-green-700 border border-green-200' ?>>
          <?= e($f['message']) ?>
        </div>
      <?php endforeach; ?>
