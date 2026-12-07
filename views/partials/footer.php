<?php
$f = settings()['footer'];
$socials = array_filter($f['socials'] ?? [], function ($u) {
    return preg_match('~^https?://~i', (string)$u);
});
$waConsult = wa_link('Halo EduSupport, saya ingin konsultasi naskah.');
?>
</main>
<footer class="site-foot">
  <div class="wrap">
    <div class="foot-grid">
      <div class="foot-id">
        <img src="<?= logo_url() ?>" alt="EduSupport" width="203" height="40">
        <span>
          <?php if ($f['alamat'] !== ''): ?><?= nl2br(e($f['alamat'])) ?><br><?php endif; ?>
          <?php if ($f['wa'] !== ''): ?><a href="<?= e(wa_link()) ?>"><?= e($f['wa']) ?></a><br><?php endif; ?>
          <?php if ($f['email'] !== ''): ?><a href="mailto:<?= e($f['email']) ?>"><?= e($f['email']) ?></a><?php endif; ?>
        </span>
      </div>
      <?php foreach ($f['cols'] as $col): ?>
        <div class="foot-col">
          <span class="foot-title"><?= e($col['title']) ?></span>
          <?php foreach ($col['links'] as $l):
              $href = link_target($l);
              if ($href === null || trim($l['text']) === '') continue;
              $ext = preg_match('~^https?://~', $href) && strpos($href, $_SERVER['HTTP_HOST'] ?? '#') === false; ?>
            <a href="<?= e($href) ?>"<?= $ext ? ' target="_blank" rel="noopener"' : '' ?>><?= e($l['text']) ?></a>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
    <div class="foot-bottom">
      <span><?= e($f['copy']) ?></span>
      <?php if ($socials): ?>
        <span class="foot-social">
          <?php foreach ($socials as $name => $u): ?><a href="<?= e($u) ?>" target="_blank" rel="noopener"><?= e($name) ?></a><?php endforeach; ?>
        </span>
      <?php endif; ?>
    </div>
  </div>
</footer>
<?php if (!empty($floatWa) && $waConsult !== ''): ?>
<a class="float-wa" href="<?= e($waConsult) ?>" target="_blank" rel="noopener">
  <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round" aria-hidden="true"><path d="M20 12a8 8 0 0 1-11.8 7L4 20l1.1-4A8 8 0 1 1 20 12Z"/></svg>Konsultasi gratis
</a>
<?php endif; ?>
<script>window.ES_BASE = <?= json_encode(BASE) ?>;</script>
<script src="<?= asset('js/site.js') ?>" defer></script>
</body>
</html>
