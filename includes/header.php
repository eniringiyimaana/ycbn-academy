<?php
// Public site header. Expects $pageTitle (string) and optional $pageDescription.
$pageTitle = $pageTitle ?? APP_NAME;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="description" content="<?= e($pageDescription ?? 'A practical career guidance, leadership and mentorship programme helping young people discover opportunities, develop skills and prepare to lead.') ?>">
<title><?= e($pageTitle) ?> — YCBN Academy</title>
<?php include __DIR__ . '/head_assets.php'; ?>
<link rel="icon" href="<?= asset('images/favicon.svg') ?>" type="image/svg+xml">
</head>
<body class="bg-white text-ink-700 antialiased flex flex-col min-h-screen">

<a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:z-[100] focus:top-3 focus:left-3 focus:px-4 focus:py-2.5 focus:rounded-xl focus:bg-brand-700 focus:text-white focus:font-semibold focus:shadow-lg">Skip to main content</a>

<!-- Utility top bar -->
<div class="hidden sm:block bg-gradient-to-r from-brand-600 via-brand-500 to-teal-500 text-white text-xs">
  <div class="container-x flex items-center justify-between h-9">
    <p class="flex items-center gap-2 font-medium tracking-wide">
      <span class="inline-flex h-1.5 w-1.5 rounded-full bg-accent-400"></span>
      <?= e(setting('strapline', 'Sustainable WASH & youth empowerment for communities and schools in Uganda.')) ?>
    </p>
    <div class="flex items-center gap-5">
      <a class="inline-flex items-center gap-1.5 hover:text-white/80 transition" href="mailto:<?= e(setting('contact_email', ORG_CONTACT_EMAIL)) ?>"><i class="fa-regular fa-envelope"></i><?= e(setting('contact_email', ORG_CONTACT_EMAIL)) ?></a>
      <a class="inline-flex items-center gap-1.5 hover:text-white/80 transition" href="tel:<?= preg_replace('/\s+/', '', setting('contact_phone', ORG_CONTACT_PHONE)) ?>"><i class="fa-solid fa-phone"></i><?= e(setting('contact_phone', ORG_CONTACT_PHONE)) ?></a>
    </div>
  </div>
</div>

<header class="sticky top-0 z-40 bg-white/90 backdrop-blur-xl border-b border-ink-100">
  <nav class="container-x">
    <div class="flex items-center justify-between h-[68px]">
      <a href="<?= url('index.php') ?>" class="flex items-center gap-2.5 group">
        <img src="<?= asset('images/logo-mark.png') ?>" alt="<?= e(setting('org_name', ORG_NAME)) ?>" class="h-11 w-auto transition-transform duration-300 group-hover:scale-105">
        <span class="leading-none">
          <span class="block font-display font-extrabold text-xl text-ink-900 tracking-tight">YCBN</span>
          <span class="block text-[10px] font-bold uppercase tracking-[0.18em] text-brand-600 mt-0.5">Academy</span>
        </span>
      </a>

      <?php
      $navLinks = ['about.php'=>'About','academy.php'=>'Academy','programmes.php'=>'Programmes','membership.php'=>'Membership','careers.php'=>'Careers','mentorship.php'=>'Mentorship','opportunities.php'=>'Opportunities','events.php'=>'Events','contact.php'=>'Contact'];
      ?>
      <div class="hidden lg:flex items-center gap-0.5 text-sm font-semibold text-ink-600">
        <?php foreach ($navLinks as $href => $label): ?>
          <a href="<?= url($href) ?>" class="px-3 py-2 rounded-lg hover:text-brand-700 hover:bg-brand-50 transition"><?= e($label) ?></a>
        <?php endforeach; ?>
      </div>

      <div class="hidden lg:flex items-center gap-2">
        <?php if (is_logged_in()): $u = current_user(); ?>
          <a href="<?= url(dashboard_url_for_role($u['role_name'])) ?>" class="btn-primary !min-h-[40px] !px-4"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
        <?php else: ?>
          <a href="<?= url('login.php') ?>" class="px-4 py-2 rounded-xl text-sm font-semibold text-ink-600 hover:text-brand-700 hover:bg-brand-50 transition">Login</a>
          <a href="<?= url('register.php') ?>" class="btn-primary !min-h-[40px] !px-5">Join the Academy <i class="fa-solid fa-arrow-right text-xs"></i></a>
        <?php endif; ?>
      </div>

      <button id="mobileMenuBtn" class="lg:hidden inline-flex items-center justify-center w-11 h-11 rounded-xl border border-ink-200 text-ink-600" aria-label="Open menu" aria-expanded="false">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/></svg>
      </button>
    </div>
  </nav>

  <div id="mobileMenu" class="hidden lg:hidden border-t border-ink-100 bg-white shadow-2xl">
    <div class="px-4 py-4 space-y-1 text-sm font-semibold">
      <?php foreach ($navLinks as $href => $label): ?>
        <a href="<?= url($href) ?>" class="block px-3 py-3 rounded-xl text-ink-700 hover:bg-brand-50 hover:text-brand-700 transition"><?= e($label) ?></a>
      <?php endforeach; ?>
      <div class="pt-3 mt-2 border-t border-ink-100 flex gap-2">
        <?php if (is_logged_in()): ?>
          <a href="<?= url(dashboard_url_for_role(current_user()['role_name'])) ?>" class="flex-1 text-center btn-primary">Dashboard</a>
        <?php else: ?>
          <a href="<?= url('login.php') ?>" class="flex-1 text-center btn-outline">Login</a>
          <a href="<?= url('register.php') ?>" class="flex-1 text-center btn-primary">Join</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</header>

<main id="main" tabindex="-1" class="flex-1 focus:outline-none">
<?php foreach (get_flashes() as $f): ?>
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-4">
    <div class="rounded-xl px-4 py-3 text-sm font-medium" role="status" aria-live="polite" <?= $f['type'] === 'error' ? 'bg-red-50 text-red-700 border border-red-200' : 'bg-green-50 text-green-700 border border-green-200' ?>>
      <?= e($f['message']) ?>
    </div>
  </div>
<?php endforeach; ?>
