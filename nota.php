<?php
require 'includes/auth.php';
require_role(['kasir', 'admin', 'pemilik']);
$s = db()->prepare('SELECT t.*, p.nama pelanggan, p.no_hp, k.nama_paket, k.harga_perkg, b.metode_bayar, b.status_bayar, b.jumlah_bayar, u.nama kasir
    FROM transaksi t JOIN pelanggan p USING(id_pelanggan) JOIN paket_laundry k USING(id_paket) JOIN user u ON u.id_user = t.id_user
    LEFT JOIN pembayaran b USING(id_transaksi) WHERE t.id_transaksi = ?');
$s->execute([(int)($_GET['id'] ?? 0)]);
$t = $s->fetch();
if (!$t) { flash('error', 'Nota tidak ditemukan.'); redirect('dashboard.php'); }
$title = 'Nota ' . $t['kode_transaksi'];
include 'includes/header.php';
$rows = [['Kode', $t['kode_transaksi']], ['Pelanggan', $t['pelanggan']], ['No. HP', $t['no_hp']], ['Paket', $t['nama_paket']],
         ['Berat', (float)$t['berat'] . ' Kg'], ['Harga / Kg', rupiah($t['harga_perkg'])], ['Tgl masuk', tgl($t['tgl_masuk'])],
         ['Estimasi selesai', tgl($t['tgl_selesai'])], ['Metode', $t['metode_bayar'] ?? '-'], ['Status bayar', $t['status_bayar'] ?? '-'], ['Kasir', $t['kasir']]];
?>
<div class="nota">
  <h2>PRIME WASH</h2><div class="c">Laundry Cepat • Bersih • Wangi</div>
  <?php foreach ($rows as [$k, $v]): ?><div class="row"><span><?= e($k) ?></span><b><?= e($v) ?></b></div><?php endforeach; ?>
  <div class="row" style="font-size:18px;border:0;margin-top:8px"><span>Total</span><b><?= rupiah($t['total_harga']) ?></b></div>
  <div class="c" style="margin-top:12px">Simpan nota ini untuk mengambil cucian. Terima kasih!</div>
</div>
<div class="toolbar no-print" style="justify-content:center;margin-top:16px">
  <button class="btn" data-print>Cetak nota</button>
  <a class="btn btn-soft" href="transaksi.php"><?= isset($_GET['baru']) ? 'Selesai (tanpa cetak lagi)' : 'Kembali' ?></a>
</div>
<?php include 'includes/footer.php'; ?>
