<?php
session_start();
require_once __DIR__ . '/../config/database.php';

function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }
function tgl($d) { return $d ? date('d/m/Y', strtotime($d)) : '-'; }
function redirect($url) { header('Location: ' . $url); exit; }
function is_login() { return isset($_SESSION['user']); }
function me() { return $_SESSION['user'] ?? null; }

function flash($type = null, $msg = null) {
    if ($type !== null) { $_SESSION['flash'] = [$type, $msg]; return null; }
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

function require_role(array $roles) {
    if (!is_login()) redirect('login.php');
    if (!in_array(me()['role'], $roles, true)) {
        flash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
        redirect('dashboard.php');
    }
}

function csrf() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(16));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf() . '">'; }
function check_csrf() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        exit('Sesi formulir kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

function status_badge($s) {
    $c = ['Antrean' => 'b-antre', 'Diproses' => 'b-proses', 'Selesai' => 'b-selesai',
          'Lunas' => 'b-selesai', 'Belum Lunas' => 'b-antre'][$s] ?? '';
    return '<span class="badge ' . $c . '">' . e($s) . '</span>';
}
