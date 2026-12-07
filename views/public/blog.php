<?php
view('partials/header', ['title' => $title, 'active' => 'blog']);
$labels = array_values(array_unique(array_map(function ($p) { return $p['label']; }, published_posts())));
?>
<section class="band">
  <div class="wrap band-in">
    <span class="crumb"><a href="<?= url() ?>">Beranda</a> / Blog</span>
    <h1>Berita &amp; Blog</h1>
    <p class="band-p">Kiat menulis, panduan menerbitkan, dan kabar terbaru dari EduSupport.</p>
  </div>
</section>
<section class="wrap sec">
  <?php if (count($labels) > 1): ?>
    <div class="chips chips-links">
      <a class="chip<?= $label === '' ? ' on' : '' ?>" href="<?= url('blog') ?>">Semua</a>
      <?php foreach ($labels as $l): ?><a class="chip<?= $label === $l ? ' on' : '' ?>" href="<?= url('blog') ?>?label=<?= rawurlencode($l) ?>"><?= e($l) ?></a><?php endforeach; ?>
    </div>
  <?php endif; ?>
  <?php if ($posts): ?>
    <div class="post-grid">
      <?php foreach ($posts as $i => $p) view('partials/post_card', ['p' => $p, 'i' => $i]); ?>
    </div>
  <?php else: ?>
    <div class="empty-box">Belum ada artikel. Nantikan kiat menulis dan kabar terbaru dari EduSupport.</div>
  <?php endif; ?>
</section>
<?php view('partials/footer'); ?>
