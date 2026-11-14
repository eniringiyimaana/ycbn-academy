<?php http_response_code(500); $__b = defined('BASE_URL') ? BASE_URL : ''; ?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0"><title>Something went wrong — YCBN Academy</title>
<link rel="stylesheet" href="<?= $__b ?>/assets/vendor/fonts/fonts.css">
<script src="<?= $__b ?>/assets/vendor/tailwind/tailwind.min.js"></script>
<script>tailwind.config={theme:{extend:{colors:{brand:{50:'#f0f9ff',100:'#e0f2fe',200:'#bae6fd',300:'#7dd3fc',400:'#38bdf8',500:'#0ea5e9',600:'#0284c7',700:'#0369a1',800:'#075985',900:'#0c4a6e'},ink:{50:'#f8fafc',500:'#64748b',700:'#334155',900:'#0f172a'}},fontFamily:{sans:['"Open Sans"','system-ui','sans-serif'],display:['Montserrat','system-ui','sans-serif']}}}};</script>
<link rel="icon" href="<?= $__b ?>/assets/images/favicon.svg" type="image/svg+xml">
</head>
<body class="min-h-screen flex items-center justify-center bg-ink-50 text-center p-6 font-sans text-ink-700">
<div class="max-w-md">
  <img src="<?= $__b ?>/assets/images/logo-mark.png" alt="YCBN" class="h-24 w-auto mx-auto">
  <div class="mt-5 font-display font-extrabold text-6xl bg-gradient-to-r from-brand-600 to-teal-500 bg-clip-text text-transparent">500</div>
  <h1 class="text-xl font-display font-bold mt-3 text-ink-900">Something went wrong</h1>
  <p class="text-ink-500 mt-2">We are working to fix it. Please try again later.</p>
  <a href="<?= $__b ?>/index.php" class="inline-block mt-6 px-6 py-3 rounded-xl bg-gradient-to-r from-brand-500 to-teal-500 text-white font-semibold shadow-lg shadow-brand-600/25">Back to home</a>
</div>
</body></html>
