<?php
/** @var array $post */
view('partials/header', ['title' => $title, 'active' => 'blog', 'metaDesc' => $metaDesc,
    'ogImage' => !empty($post['cover']) ? full_url($post['cover']) : '']);
?>
<?php if (($post['status'] ?? '') !== 'terbit'): ?>
  <div class="wrap"><p class="note-draft">Pratinjau admin: artikel ini masih draf.</p></div>
<?php endif; ?>
<article class="wrap article">
  <div class="crumb-line crumb-tight"><a href="<?= url() ?>">Beranda</a> / <a href="<?= url('blog') ?>">Blog</a> / <span><?= e($post['label']) ?></span></div>
  <span class="tag"><?= e($post['label']) ?></span>
  <h1><?= e($post['title']) ?></h1>
  <span class="muted"><?= e(tgl($post['date'])) ?></span>
  <?php if (!empty($post['cover'])): ?><img class="article-cover" src="<?= url($post['cover']) ?>" alt=""><?php endif; ?>
  <div class="prose prose-lg"><?= markdown($post['body'] ?? '') ?></div>
</article>
<?php if ($more): ?>
<section class="soft">
  <div class="wrap sec">
    <div class="sec-head"><h2 class="h-sm">Artikel lainnya</h2><a href="<?= url('blog') ?>" class="link-b">Semua artikel</a></div>
    <div class="post-grid">
      <?php foreach ($more as $i => $p) view('partials/post_card', ['p' => $p, 'i' => $i]); ?>
    </div>
  </div>
</section>
<?php endif; ?>
<?php view('partials/footer'); ?>
