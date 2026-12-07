<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Buat akun admin · EduSupport</title>
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="auth">
<form class="auth-card" method="post" action="<?= url('admin') ?>">
  <?= csrf_field() ?>
  <img src="<?= logo_url() ?>" alt="EduSupport" class="auth-logo">
  <span class="adm-tag">PANEL ADMIN</span>
  <h1>Buat akun admin</h1>
  <p class="muted">Website baru dipasang. Buat nama pengguna dan kata sandi untuk masuk ke panel admin. Langkah ini hanya muncul sekali.</p>
  <?php foreach ($errors as $er): ?><div class="alert alert-error" role="alert"><?= e($er) ?></div><?php endforeach; ?>
  <?php if (!empty($needCode)): ?>
  <div class="field"><label for="k">Kode pemasangan</label><input id="k" name="kode" value="<?= e(input('kode')) ?>" autocomplete="off" required autofocus><span class="hint">Kode ini diberikan saat website dipasang.</span></div>
  <?php endif; ?>
  <div class="field"><label for="u">Nama pengguna</label><input id="u" name="username" value="<?= e(input('username')) ?>" autocomplete="username" required></div>
  <div class="field"><label for="p">Kata sandi (minimal 8 karakter)</label><input id="p" name="password" type="password" autocomplete="new-password" minlength="8" required></div>
  <div class="field"><label for="p2">Ulangi kata sandi</label><input id="p2" name="password2" type="password" autocomplete="new-password" minlength="8" required></div>
  <button class="btn btn-blue btn-block" type="submit">Buat akun &amp; masuk</button>
</form>
</body>
</html>
