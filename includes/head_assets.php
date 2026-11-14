<?php
// ============================================================================
// YCBN Academy — shared <head> assets + design system. 100% offline.
//
// Brand system derived from the official site (ycbn.org):
//   primary  #0ea5e9 (sky)   secondary #14b8a6 (teal)   ink #0f172a / #1e293b
//   accent   #f59e0b (bulb)  nature   #16a34a (leaves)  gradient sky -> teal
//   headings Montserrat      body     Open Sans
//
// Everything is served from /assets/vendor — no internet required.
// Expects: asset() from includes/functions.php (config bootstrap already run).
// ============================================================================
?>
<?php include __DIR__ . '/head_brand.php'; ?>
<link rel="stylesheet" href="<?= asset('vendor/fontawesome/css/all.min.css') ?>">
<link rel="stylesheet" href="<?= asset('css/custom.css') ?>">
<style type="text/tailwindcss">
@layer base {
  body { @apply font-sans text-ink-700 antialiased bg-white; }
  h1,h2,h3,h4,h5 { @apply font-display font-bold tracking-tight text-ink-900; }
  ::selection { @apply bg-brand-500 text-white; }
}
@layer components {
  /* Layout helpers */
  .container-x   { @apply max-w-7xl mx-auto px-4 sm:px-6 lg:px-8; }
  .section       { @apply py-16 sm:py-24; }
  .eyebrow       { @apply inline-flex items-center gap-2 text-xs font-bold uppercase tracking-[0.18em] text-brand-600; }
  .display-1     { @apply font-display font-extrabold tracking-tight text-ink-900 text-4xl sm:text-6xl; }
  .display-2     { @apply font-display font-bold tracking-tight text-ink-900 text-3xl sm:text-4xl; }
  .lead          { @apply text-lg text-ink-500 leading-relaxed; }
  .grad-text     { @apply bg-gradient-to-r from-brand-600 to-teal-500 bg-clip-text text-transparent; }

  /* Cards */
  .card          { @apply bg-white rounded-2xl ring-1 ring-ink-900/5 shadow-card; }
  .card-hover    { @apply transition duration-300 hover:-translate-y-1 hover:shadow-lift; }

  /* Buttons */
  .btn           { @apply inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition duration-200 min-h-[44px] px-5 py-2.5 text-sm; }
  .btn-primary   { @apply inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition duration-200 min-h-[44px] px-5 py-2.5 text-sm text-white bg-gradient-to-r from-brand-500 to-teal-500 shadow-lg shadow-brand-600/25 hover:from-brand-600 hover:to-teal-600 hover:-translate-y-0.5; }
  .btn-outline   { @apply inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition duration-200 min-h-[44px] px-5 py-2.5 text-sm border-2 border-brand-100 text-brand-700 hover:border-brand-500 hover:bg-brand-50; }
  .btn-ghost     { @apply inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition duration-200 min-h-[44px] px-5 py-2.5 text-sm text-ink-600 hover:bg-ink-100; }
  .btn-danger    { @apply inline-flex items-center justify-center gap-2 rounded-xl font-semibold transition duration-200 min-h-[44px] px-5 py-2.5 text-sm bg-red-600 text-white hover:bg-red-700; }

  /* Forms */
  .input         { @apply w-full rounded-xl border border-ink-200 bg-white px-4 py-2.5 text-sm text-ink-800 placeholder:text-ink-400 focus:outline-none focus:ring-2 focus:ring-brand-500/40 focus:border-brand-500 min-h-[44px] transition; }
  .label         { @apply block text-sm font-semibold text-ink-700 mb-1.5; }
  .form-hint     { @apply text-xs text-ink-400 mt-1.5; }

  /* Tables */
  .table-app     { @apply w-full text-sm; }
  .table-app th  { @apply text-left text-[11px] font-bold text-ink-500 uppercase tracking-wider px-4 py-3 bg-ink-50 border-b border-ink-200/70; }
  .table-app td  { @apply px-4 py-3 border-b border-ink-100 align-top; }
  .table-app tbody tr { @apply transition-colors hover:bg-brand-50/40; }

  /* Misc */
  .chip          { @apply inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-brand-50 text-brand-700 ring-1 ring-brand-100; }
  .progress-track{ @apply w-full h-2.5 bg-ink-100 rounded-full overflow-hidden; }
  .progress-fill { @apply h-full rounded-full transition-all duration-500 bg-gradient-to-r from-brand-500 to-teal-500; }
  .level-step    { @apply flex flex-col items-center text-center; }
  .level-dot     { @apply w-11 h-11 rounded-full flex items-center justify-center font-bold text-sm border-2 transition; }
  .level-active  { @apply bg-gradient-to-br from-brand-500 to-teal-500 border-transparent text-white shadow-lg shadow-brand-600/30; }
  .level-done    { @apply bg-brand-50 border-brand-500 text-brand-700; }
  .level-todo    { @apply bg-white border-ink-200 text-ink-400; }
}
</style>
