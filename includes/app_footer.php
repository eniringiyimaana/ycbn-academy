    </main>
  </div>
</div>

<?php if (($user['role_name'] ?? '') === 'student'): ?>
<!-- Mobile bottom navigation (student) -->
<nav class="lg:hidden fixed bottom-0 inset-x-0 z-40 bg-white border-t border-gray-200 grid grid-cols-5 text-[10px] font-medium" style="padding-bottom: env(safe-area-inset-bottom)">
  <?php
  $bottom = [
      ['Home', 'student/', '🏠'],
      ['Learn', 'student/lessons.php', '📚'],
      ['Challenges', 'student/challenges.php', '🏆'],
      ['Opportunities', 'student/opportunities.php', '🔭'],
      ['Profile', 'student/profile.php', '👤'],
  ];
  foreach ($bottom as [$label, $href, $icon]): ?>
    <a href="<?= url($href) ?>" class="flex flex-col items-center justify-center py-2 min-h-[52px] text-gray-500 hover:text-brand-700">
      <span class="text-lg" aria-hidden="true"><?= $icon ?></span><?= e($label) ?>
    </a>
  <?php endforeach; ?>
</nav>
<?php endif; ?>

<div id="toastContainer" class="fixed bottom-4 right-4 z-50 space-y-2"></div>
<script>window.CSRF_TOKEN = <?= json_encode(csrf_token()) ?>; window.BASE_URL = <?= json_encode(BASE_URL) ?>;</script>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
