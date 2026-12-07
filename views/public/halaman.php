<?php
/** @var array $page */
view('partials/header', ['title' => $title, 'active' => 'page:' . $page['id']]);
$wa = wa_link();
$faqs = array_values(array_filter($page['faqs'] ?? [], function ($f) {
    return trim($f['q']) !== '' && trim($f['a']) !== '';
}));
?>
<?php if (($page['status'] ?? '') !== 'terbit'): ?>
  <div class="wrap"><p class="note-draft">Pratinjau admin: halaman ini masih draf dan belum bisa dilihat pengunjung.</p></div>
<?php endif; ?>
<section class="band">
  <div class="wrap band-in">
    <span class="crumb"><a href="<?= url() ?>">Beranda</a> / <?= e($page['title']) ?></span>
    <h1><?= e($page['title']) ?></h1>
    <span class="band-sm">Terakhir diperbarui: <?= e(tgl($page['updated_at'])) ?></span>
  </div>
</section>
<div class="wrap info">
  <article class="info-main">
    <?php if (($page['type'] ?? 'teks') === 'faq'): ?>
      <div class="faq">
        <?php foreach ($faqs as $i => $f): ?>
          <details class="faq-item"<?= $i === 0 ? ' open' : '' ?>>
            <summary><span><?= e($f['q']) ?></span><svg class="chev" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#52606D" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg></summary>
            <div class="faq-a"><?= nl2p($f['a']) ?></div>
          </details>
        <?php endforeach; ?>
        <?php if (!$faqs): ?><p class="muted">Pertanyaan dan jawaban sedang disiapkan.</p><?php endif; ?>
      </div>
    <?php else: ?>
      <div class="prose prose-lg"><?= markdown($page['body'] ?? '') ?></div>
    <?php endif; ?>
  </article>
  <aside class="info-side">
    <?php $list = array_filter($others, function ($p) use ($page) { return $p['id'] !== $page['id']; }); if ($list): ?>
    <nav class="card side-nav" aria-label="Halaman lain">
      <h2>Halaman lain</h2>
      <?php foreach ($list as $p): ?><a href="<?= page_url($p) ?>"><?= e($p['title']) ?></a><?php endforeach; ?>
    </nav>
    <?php endif; ?>
    <?php if ($wa !== ''): ?>
    <div class="peach-card">
      <h2>Masih ada pertanyaan?</h2>
      <p>Tim EduSupport siap membantu lewat WhatsApp.</p>
      <a href="<?= e($wa) ?>" class="btn btn-green btn-sm" target="_blank" rel="noopener">Chat WhatsApp</a>
    </div>
    <?php endif; ?>
  </aside>
</div>
<?php view('partials/footer'); ?>
