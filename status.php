<?php
require 'includes/auth.php';
require_role(['pelanggan']);
$pdo = db();
$s = $pdo->prepare('SELECT id_pelanggan FROM pelanggan WHERE id_user = ?'); $s->execute([me()['id']]);
$idp = (int)$s->fetchColumn();
$sql = 'SELECT t.*, k.nama_paket FROM transaksi t JOIN paket_laundry k USING(id_paket) WHERE t.id_pelanggan = ?';
$kode = strtoupper(trim($_GET['kode'] ?? '')); $hasil = null; $cari = $kode !== '';
if ($cari) { $q = $pdo->prepare($sql . ' AND t.kode_transaksi = ?'); $q->execute([$idp, $kode]); $hasil = $q->fetch(); }
$q = $pdo->prepare($sql . ' ORDER BY t.id_transaksi DESC'); $q->execute([$idp]); $semua = $q->fetchAll();
$title = 'Status Laundry';
include 'includes/header.php';
?>
<form method="get" class="card"><h2>Cek dengan kode transaksi</h2>
  <div class="toolbar" style="margin:0"><input class="grow" name="kode" placeholder="Contoh: INV-0001" value="<?= e($kode) ?>" autocapitalize="characters"><button class="btn">Cari</button></div>
</form>
<?php if ($cari && !$hasil): ?>
  <div class="alert alert-error">Data tidak ditemukan. Periksa kode pada nota Anda.</div>
<?php elseif ($hasil): ?>
  <div class="card"><h2><?= e($hasil['kode_transaksi']) ?> <?= status_badge($hasil['status']) ?></h2>
    <div class="summary"><div><span>Paket</span><b><?= e($hasil['nama_paket']) ?></b></div><div><span>Berat</span><b><?= (float)$hasil['berat'] ?> Kg</b></div>
    <div><span>Tgl masuk</span><b><?= tgl($hasil['tgl_masuk']) ?></b></div><div><span>Estimasi selesai</span><b><?= tgl($hasil['tgl_selesai']) ?></b></div>
    <div class="total"><span>Total</span><span><?= rupiah($hasil['total_harga']) ?></span></div></div></div>
<?php endif; ?>
<div class="card"><h2>Semua cucian Anda</h2>
  <?php if (!$semua): ?><div class="empty">Belum ada cucian atas nama Anda.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Kode</th><th>Paket</th><th>Masuk</th><th>Estimasi</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($semua as $r): ?><tr><td data-label="Kode"><?= e($r['kode_transaksi']) ?></td><td data-label="Paket"><?= e($r['nama_paket']) ?></td>
    <td data-label="Masuk"><?= tgl($r['tgl_masuk']) ?></td><td data-label="Estimasi"><?= tgl($r['tgl_selesai']) ?></td><td data-label="Status"><?= status_badge($r['status']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
