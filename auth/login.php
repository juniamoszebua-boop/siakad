<?php
require_once __DIR__.'/../includes/auth.php';
if (user()) { header('Location: '.dashboard_url(user()['role'])); exit; }
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $un = trim($_POST['username'] ?? '');
    $pw = $_POST['password'] ?? '';
    if ($un === '' || $pw === '') $err = 'Username dan password wajib diisi.';
    elseif (!login($un, $pw)) $err = 'Username atau password salah.';
    else { header('Location: '.dashboard_url(user()['role'])); exit; }
}
?><!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk | SIAKAD</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="../assets/css/login.css" rel="stylesheet">
</head>
<body class="login-page">
<main class="login-shell">
  <section class="login-intro">
    <div class="intro-top"><span class="brand-mark">S</span><span class="brand-name">SIAKAD</span></div>
    <div class="intro-content">
      <span class="eyebrow">PORTAL AKADEMIK TERPADU</span>
      <h1>Semua urusan akademik, <span>dalam satu tempat.</span></h1>
      <p>Kelola kegiatan akademik dengan lebih mudah, teratur, dan terintegrasi.</p>
      <div class="intro-visual" aria-hidden="true">
        <div class="visual-orbit orbit-one"></div><div class="visual-orbit orbit-two"></div>
        <div class="visual-card card-main"><div class="visual-card-line wide"></div><div class="visual-card-line"></div><div class="visual-card-row"><i></i><i></i><i></i></div></div>
        <div class="visual-card card-small"><span class="visual-dot"></span><div class="visual-card-line"></div><div class="visual-card-line short"></div></div>
      </div>
    </div>
    <div class="intro-footer">Sistem Informasi Akademik Terintegrasi</div>
  </section>
  <section class="login-panel">
    <div class="login-form-wrap">
      <div class="mobile-brand"><span class="brand-mark">S</span><span class="brand-name">SIAKAD</span></div>
      <div class="form-heading"><span class="eyebrow">SELAMAT DATANG</span><h2>Masuk ke akun Anda</h2><p>Gunakan akun yang telah diberikan oleh administrator.</p></div>
      <?php if ($err): ?><div class="alert alert-danger" role="alert"><?= e($err) ?></div><?php endif; ?>
      <form method="post">
        <?= csrf_field() ?>
        <div class="mb-3"><label for="username" class="form-label">Username</label><input id="username" name="username" class="form-control" placeholder="Masukkan username" autocomplete="username" required autofocus></div>
        <div class="mb-4"><label for="password" class="form-label">Password</label><input id="password" type="password" name="password" class="form-control" placeholder="Masukkan password" autocomplete="current-password" required></div>
        <button class="btn btn-primary w-100" type="submit">Masuk ke SIAKAD <span aria-hidden="true">→</span></button>
      </form>
      <p class="form-note">Jika mengalami kendala saat masuk, silakan hubungi Admin Akademik.</p>
    </div>
    <div class="panel-footer">© <?= date('Y') ?> SIAKAD · Sistem Informasi Akademik</div>
  </section>
</main>
</body>
</html>
