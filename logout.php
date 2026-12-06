<?php
require 'includes/auth.php';
if (!is_login()) redirect('login.php');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('dashboard.php');
check_csrf();
// Sesuai Activity Diagram Logout: blokir jika masih ada transaksi aktif
if (!empty($_SESSION['trx_aktif'])) {
    unset($_SESSION['trx_aktif']);
    flash('error', 'Selesaikan transaksi terlebih dahulu.');
    redirect('dashboard.php');
}
$_SESSION = [];
session_destroy();
session_start();
flash('ok', 'Anda telah keluar.');
redirect('login.php');
