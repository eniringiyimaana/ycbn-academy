</main>

<footer class="mt-24 bg-ink-900 text-ink-400">
  <div class="container-x py-16">
    <div class="grid gap-12 lg:grid-cols-12">
      <div class="lg:col-span-4">
        <img src="<?= asset('images/logo-full-light.png') ?>" alt="<?= e(setting('org_name', ORG_NAME)) ?>" class="h-24 w-auto">
        <p class="mt-5 text-sm leading-relaxed max-w-sm"><?= e(setting('slogan', 'Discover Your Path. Build Your Skills. Lead Your Future.')) ?></p>
        <div class="mt-6 flex items-center gap-2">
          <span class="text-xs uppercase tracking-widest text-ink-500 font-bold">Follow</span>
          <span class="h-px w-8 bg-white/15"></span>
        </div>
        <div class="mt-3 flex items-center gap-2">
          <?php
          // Official YCBN profiles (editable in Admin -> Settings -> Social links).
          // Icons with no configured URL are hidden rather than dead-linking.
          $socials = [
              'facebook-f' => ['social_facebook',  'Facebook'],
              'x-twitter'  => ['social_twitter',   'X (Twitter)'],
              'linkedin-in'=> ['social_linkedin', 'LinkedIn'],
              'instagram'  => ['social_instagram', 'Instagram'],
              'youtube'    => ['social_youtube',   'YouTube'],
              'tiktok'     => ['social_tiktok',    'TikTok'],
          ];
          foreach ($socials as $icon => [$key, $label]):
              $href = trim((string)setting($key, ''));
              if ($href === '') continue; ?>
            <a href="<?= e($href) ?>" target="_blank" rel="noopener noreferrer" aria-label="YCBN on <?= e($label) ?>" title="<?= e($label) ?>" class="inline-flex items-center justify-center w-9 h-9 rounded-xl bg-white/5 ring-1 ring-white/10 hover:bg-brand-500 hover:text-white transition"><i class="fa-brands fa-<?= $icon ?> text-sm"></i></a>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="lg:col-span-2">
        <h4 class="text-white text-sm font-display font-bold mb-4">Programme</h4>
        <ul class="space-y-2.5 text-sm">
          <li><a class="hover:text-white transition" href="<?= url('academy.php') ?>">Academy Overview</a></li>
          <li><a class="hover:text-white transition" href="<?= url('programmes.php') ?>">Programme Pillars</a></li>
          <li><a class="hover:text-white transition" href="<?= url('membership.php') ?>">Membership Plans</a></li>
          <li><a class="hover:text-white transition" href="<?= url('leadership.php') ?>">Leadership Academy</a></li>
        </ul>
      </div>

      <div class="lg:col-span-2">
        <h4 class="text-white text-sm font-display font-bold mb-4">Discover</h4>
        <ul class="space-y-2.5 text-sm">
          <li><a class="hover:text-white transition" href="<?= url('careers.php') ?>">Career Discovery</a></li>
          <li><a class="hover:text-white transition" href="<?= url('opportunities.php') ?>">Opportunities</a></li>
          <li><a class="hover:text-white transition" href="<?= url('events.php') ?>">Events</a></li>
          <li><a class="hover:text-white transition" href="<?= url('verify-certificate.php') ?>">Verify a Certificate</a></li>
        </ul>
      </div>

      <div class="lg:col-span-4">
        <h4 class="text-white text-sm font-display font-bold mb-4">Contact</h4>
        <ul class="space-y-3 text-sm">
          <li class="flex items-start gap-3"><i class="fa-solid fa-location-dot mt-1 text-brand-400"></i><span><?= e(setting('address', 'P.O Box 117751, Wakiso, Uganda')) ?></span></li>
          <li class="flex items-start gap-3"><i class="fa-regular fa-envelope mt-1 text-brand-400"></i><a class="hover:text-white transition" href="mailto:<?= e(setting('contact_email', ORG_CONTACT_EMAIL)) ?>"><?= e(setting('contact_email', ORG_CONTACT_EMAIL)) ?></a></li>
          <li class="flex items-start gap-3"><i class="fa-solid fa-phone mt-1 text-brand-400"></i><a class="hover:text-white transition" href="tel:<?= preg_replace('/\s+/', '', setting('contact_phone', ORG_CONTACT_PHONE)) ?>"><?= e(setting('contact_phone', ORG_CONTACT_PHONE)) ?></a></li>
          <li class="flex items-start gap-3"><i class="fa-solid fa-shield-halved mt-1 text-brand-400"></i><span class="text-xs">Safeguarding: <?= e(setting('safeguarding_contact', setting('contact_email', ORG_CONTACT_EMAIL))) ?></span></li>
          <?php $wa = preg_replace('/\D+/', '', (string)setting('whatsapp_number', '')); if ($wa !== ''): ?>
          <li class="flex items-start gap-3"><i class="fa-brands fa-whatsapp mt-1 text-brand-400"></i><a class="hover:text-white transition" href="https://wa.me/<?= e($wa) ?>" target="_blank" rel="noopener noreferrer">WhatsApp <?= e(setting('whatsapp_number')) ?></a></li>
          <?php endif; ?>
          <li class="flex items-start gap-3"><i class="fa-solid fa-globe mt-1 text-brand-400"></i><a class="hover:text-white transition" href="<?= e(setting('website', ORG_WEBSITE)) ?>" target="_blank" rel="noopener noreferrer"><?= e(setting('website', ORG_WEBSITE)) ?></a></li>
        </ul>
      </div>
    </div>

    <div class="mt-14 pt-8 border-t border-white/10 flex flex-col sm:flex-row items-center justify-between gap-4 text-xs text-ink-500">
      <p>&copy; <?= date('Y') ?> <?= e(setting('org_name', ORG_NAME)) ?>. All rights reserved.</p>
      <div class="flex items-center gap-5">
        <a class="hover:text-white transition" href="<?= url('contact.php') ?>">Privacy Policy</a>
        <a class="hover:text-white transition" href="<?= url('contact.php') ?>">Terms of Use</a>
        <a class="hover:text-white transition" href="<?= url('verify-certificate.php') ?>">Verify a Certificate</a>
      </div>
    </div>
  </div>
</footer>
<script src="<?= asset('js/app.js') ?>"></script>
</body>
</html>
