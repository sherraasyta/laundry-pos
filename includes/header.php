<?php
require_once __DIR__ . '/auth.php';
if (!is_login()) redirect('login.php');
$u = me();
$cur = basename($_SERVER['SCRIPT_NAME']);
$menus = [
  'admin'     => [['dashboard.php','🏠','Dashboard'],['pelanggan.php','👥','Data Pelanggan'],['paket.php','🧺','Paket Laundry'],['user.php','🔑','Data User'],['laporan.php','📊','Laporan']],
  'kasir'     => [['dashboard.php','🏠','Dashboard'],['transaksi.php','🧾','Transaksi Laundry']],
  'pemilik'   => [['dashboard.php','🏠','Dashboard'],['laporan.php','📊','Laporan']],
  'pelanggan' => [['dashboard.php','🏠','Dashboard'],['status.php','🔍','Status Laundry']],
][$u['role']];
if ($cur === 'transaksi_form.php') $cur = 'transaksi.php';
include __DIR__ . '/head.php';
$f = flash();
?>
<body>
<header class="topbar">
  <button class="icon-btn" id="menuBtn" aria-label="Buka menu">☰</button>
  <a class="brand" href="dashboard.php"><span class="brand-dot">P</span>Prime Wash</a>
  <div class="user-chip"><b><?= e($u['nama']) ?></b><small><?= e(ucfirst($u['role'])) ?></small></div>
</header>
<div class="scrim" id="scrim"></div>
<aside class="sidebar" id="sidebar">
  <nav>
    <?php foreach ($menus as [$href, $ic, $label]): ?>
      <a href="<?= $href ?>" class="<?= $cur === $href ? 'active' : '' ?>"><span><?= $ic ?></span><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <form method="post" action="logout.php" data-confirm="Keluar dari akun ini?">
    <?= csrf_field() ?>
    <button class="nav-logout" type="submit"><span>🚪</span>Logout</button>
  </form>
</aside>
<main class="content">
<?php if ($f): ?><div class="alert alert-<?= e($f[0]) ?>" role="alert"><?= e($f[1]) ?></div><?php endif; ?>
<h1 class="page-title"><?= e($title ?? '') ?></h1>
