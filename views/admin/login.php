<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Masuk · Admin EduSupport</title>
<link rel="icon" href="<?= asset('img/favicon.png') ?>">
<link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="<?= asset('css/site.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="auth">
<form class="auth-card" method="post" action="<?= url('admin/login') ?>">
  <?= csrf_field() ?>
  <img src="<?= logo_url() ?>" alt="EduSupport" class="auth-logo">
  <span class="adm-tag">PANEL ADMIN</span>
  <h1>Masuk</h1>
  <?php if ($error !== ''): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
  <div class="field"><label for="u">Nama pengguna</label><input id="u" name="username" autocomplete="username" required autofocus></div>
  <div class="field"><label for="p">Kata sandi</label><input id="p" name="password" type="password" autocomplete="current-password" required></div>
  <button class="btn btn-blue btn-block" type="submit">Masuk</button>
  <a href="<?= url() ?>" class="auth-back">← Kembali ke website</a>
</form>
</body>
</html>
