<?php
require 'includes/auth.php';
if (is_login()) redirect('dashboard.php');
$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $st = db()->prepare('SELECT * FROM user WHERE username = ?');
    $st->execute([trim($_POST['username'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => $u['id_user'], 'nama' => $u['nama'], 'username' => $u['username'], 'role' => $u['role']];
        redirect('dashboard.php');
    }
    $err = 'Username atau password salah. Periksa lalu coba lagi.';
}
$title = 'Masuk';
include 'includes/head.php';
?>
<body class="auth">
<div class="auth-card">
  <div class="brand"><span class="brand-dot">P</span>Prime Wash</div>
  <p class="sub">Masuk untuk mengelola transaksi, pelanggan, dan laporan laundry.</p>
  <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
  <?php if ($f = flash()): ?><div class="alert alert-<?= e($f[0]) ?>"><?= e($f[1]) ?></div><?php endif; ?>
  <form method="post" autocomplete="on">
    <?= csrf_field() ?>
    <div class="field"><label for="username">Username</label>
      <input id="username" name="username" required autocomplete="username" autocapitalize="none"></div>
    <div class="field"><label for="password">Password</label>
      <input id="password" name="password" type="password" required autocomplete="current-password"></div>
    <button class="btn btn-block" type="submit">Masuk</button>
  </form>
  <p class="auth-links">Pelanggan baru? <a href="register.php">Daftar sekarang</a></p>
</div>
</body></html>
