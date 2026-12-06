<?php
require 'includes/auth.php';
if (is_login()) redirect('dashboard.php');
$err = ''; $v = ['nama' => '', 'alamat' => '', 'no_hp' => '', 'username' => ''];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    foreach ($v as $k => $_) $v[$k] = trim($_POST[$k] ?? '');
    $pass = $_POST['password'] ?? '';
    if ($v['nama'] === '' || $v['alamat'] === '' || $v['no_hp'] === '' || $v['username'] === '' || $pass === '') {
        $err = 'Data belum lengkap. Isi semua kolom.';
    } elseif (strlen($pass) < 6) {
        $err = 'Password minimal 6 karakter.';
    } elseif (!preg_match('/^[0-9+]{8,20}$/', $v['no_hp'])) {
        $err = 'No. HP hanya berisi angka (8-20 digit).';
    } else {
        $cek = db()->prepare('SELECT 1 FROM user WHERE username = ?');
        $cek->execute([$v['username']]);
        if ($cek->fetch()) {
            $err = 'Username sudah dipakai. Pilih username lain.';
        } else {
            $pdo = db(); $pdo->beginTransaction();
            $pdo->prepare('INSERT INTO user (nama, username, password, role) VALUES (?,?,?,"pelanggan")')
                ->execute([$v['nama'], $v['username'], password_hash($pass, PASSWORD_DEFAULT)]);
            $pdo->prepare('INSERT INTO pelanggan (nama, alamat, no_hp, id_user) VALUES (?,?,?,?)')
                ->execute([$v['nama'], $v['alamat'], $v['no_hp'], $pdo->lastInsertId()]);
            $pdo->commit();
            flash('ok', 'Pendaftaran berhasil. Silakan masuk.');
            redirect('login.php');
        }
    }
}
$title = 'Daftar';
include 'includes/head.php';
?>
<body class="auth">
<div class="auth-card">
  <div class="brand"><span class="brand-dot">P</span>Daftar Pelanggan</div>
  <p class="sub">Buat akun untuk memantau status cucian Anda.</p>
  <?php if ($err): ?><div class="alert alert-error"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <div class="field"><label for="nama">Nama lengkap</label><input id="nama" name="nama" value="<?= e($v['nama']) ?>" required></div>
    <div class="field"><label for="alamat">Alamat</label><input id="alamat" name="alamat" value="<?= e($v['alamat']) ?>" required></div>
    <div class="field"><label for="no_hp">No. HP</label><input id="no_hp" name="no_hp" type="tel" inputmode="tel" value="<?= e($v['no_hp']) ?>" required></div>
    <div class="field"><label for="username">Username</label><input id="username" name="username" value="<?= e($v['username']) ?>" autocapitalize="none" required></div>
    <div class="field"><label for="password">Password</label><input id="password" name="password" type="password" minlength="6" autocomplete="new-password" required></div>
    <button class="btn btn-block" type="submit">Daftar</button>
  </form>
  <p class="auth-links">Sudah punya akun? <a href="login.php">Masuk</a></p>
</div>
</body></html>
