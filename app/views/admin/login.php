<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<title>Masuk · Admin EduSupport</title>
<link rel="stylesheet" href="<?= e(url('assets/admin.css')) ?>?v=2">
<link rel="icon" href="<?= e(url('assets/favicon.ico')) ?>?v=2" sizes="any">
<link rel="icon" type="image/png" sizes="32x32" href="<?= e(url('assets/favicon-32.png')) ?>?v=2">
</head>
<body>
<div class="login">
  <form class="card" method="post" action="<?= e(url('/admin/login')) ?>">
    <img src="<?= e(url('assets/logo.png')) ?>" alt="EduSupport">
    <h1 style="font-size:22px;text-align:center">Masuk panel admin</h1>
    <?php if (!empty($error)): ?><div class="alert error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <label>Nama pengguna<input type="text" name="username" autocomplete="username" required autofocus></label>
    <label>Kata sandi<input type="password" name="password" autocomplete="current-password" required></label>
    <button class="btn" type="submit">Masuk</button>
  </form>
</div>
</body>
</html>
