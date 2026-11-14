<?php
// ============================================================================
// YCBN brand <head> bundle — self-hosted fonts + Tailwind engine + brand config.
// 100% offline. Used by includes/head_assets.php (main layouts) and by the
// standalone pages (receipt.php, certificate print view, installer).
// Expects: asset() from includes/functions.php.
// ============================================================================
?>
<link rel="preload" as="font" type="font/woff2" href="<?= asset('vendor/fonts/open-sans-400.woff2') ?>" crossorigin>
<link rel="stylesheet" href="<?= asset('vendor/fonts/fonts.css') ?>">
<script src="<?= asset('vendor/tailwind/tailwind.min.js') ?>"></script>
<script>
tailwind.config = {
  theme: {
    extend: {
      colors: {
        brand: {50:'#f0f9ff',100:'#e0f2fe',200:'#bae6fd',300:'#7dd3fc',400:'#38bdf8',500:'#0ea5e9',600:'#0284c7',700:'#0369a1',800:'#075985',900:'#0c4a6e'},
        ink:   {50:'#f8fafc',100:'#f1f5f9',200:'#e2e8f0',300:'#cbd5e1',400:'#94a3b8',500:'#64748b',600:'#475569',700:'#334155',800:'#1e293b',900:'#0f172a'},
        accent:{50:'#fffbeb',100:'#fef3c7',300:'#fcd34d',400:'#fbbf24',500:'#f59e0b',600:'#d97706',700:'#b45309'},
        leaf:  {50:'#f0fdf4',100:'#dcfce7',300:'#86efac',400:'#4ade80',500:'#22c55e',600:'#16a34a',700:'#15803d'}
      },
      fontFamily: {
        sans: ['"Open Sans"','ui-sans-serif','system-ui','sans-serif'],
        display: ['Montserrat','ui-sans-serif','system-ui','sans-serif']
      },
      boxShadow: {
        card: '0 1px 2px rgba(15,23,42,.04), 0 10px 30px -14px rgba(15,23,42,.14)',
        lift: '0 20px 45px -20px rgba(2,132,199,.5)'
      }
    }
  }
};
</script>
