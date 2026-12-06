<?php
require 'includes/auth.php';
require_role(['admin', 'pemilik']);
$pdo = db();
$dari = $_GET['dari'] ?? date('Y-m-01'); $sampai = $_GET['sampai'] ?? date('Y-m-d');
if (!strtotime($dari) || !strtotime($sampai) || $dari > $sampai) { $dari = date('Y-m-01'); $sampai = date('Y-m-d'); }

$s = $pdo->prepare('SELECT t.*, p.nama pelanggan, k.nama_paket, b.metode_bayar, b.status_bayar, COALESCE(b.jumlah_bayar,0) bayar
    FROM transaksi t JOIN pelanggan p USING(id_pelanggan) JOIN paket_laundry k USING(id_paket) LEFT JOIN pembayaran b USING(id_transaksi)
    WHERE t.tgl_masuk BETWEEN ? AND ? ORDER BY t.tgl_masuk DESC, t.id_transaksi DESC');
$s->execute([$dari, $sampai]); $rows = $s->fetchAll();
$jml = count($rows); $pendapatan = 0; $selesai = 0; $harian = []; $metode = [];
foreach ($rows as $r) {
    $pendapatan += $r['bayar']; $selesai += $r['status'] === 'Selesai';
    $harian[$r['tgl_masuk']] = ($harian[$r['tgl_masuk']] ?? 0) + $r['bayar'];
    if ($r['bayar'] > 0) $metode[$r['metode_bayar']] = ($metode[$r['metode_bayar']] ?? 0) + $r['bayar'];
}
ksort($harian); $maks = max($harian ?: [1]) ?: 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {   // Generate: simpan ringkasan ke tabel laporan
    check_csrf();
    $pdo->prepare('INSERT INTO laporan (periode,total_transaksi,total_pendapatan,id_user) VALUES (?,?,?,?)')
        ->execute([tgl($dari) . ' - ' . tgl($sampai), $jml, $pendapatan, me()['id']]);
    flash('ok', 'Ringkasan laporan disimpan ke riwayat.');
    redirect('laporan.php?dari=' . $dari . '&sampai=' . $sampai);
}
$riwayat = $pdo->query('SELECT l.*, u.nama FROM laporan l JOIN user u USING(id_user) ORDER BY id_laporan DESC LIMIT 10')->fetchAll();
$title = 'Laporan';
include 'includes/header.php';
?>
<form method="get" class="card no-print"><h2>Periode laporan</h2>
  <div class="form-grid two">
    <div class="field"><label for="dari">Tanggal awal</label><input id="dari" type="date" name="dari" value="<?= e($dari) ?>"></div>
    <div class="field"><label for="sampai">Tanggal akhir</label><input id="sampai" type="date" name="sampai" value="<?= e($sampai) ?>"></div>
  </div><button class="btn">Tampilkan laporan</button>
</form>

<div class="grid-stats">
  <div class="stat hero"><small>Total pendapatan</small><b><?= rupiah($pendapatan) ?></b></div>
  <div class="stat"><small>Total transaksi</small><b><?= $jml ?></b></div>
  <div class="stat"><small>Rata-rata transaksi</small><b><?= rupiah($jml ? $pendapatan / $jml : 0) ?></b></div>
  <div class="stat"><small>Selesai</small><b><?= $selesai ?></b></div>
</div>

<div class="card"><h2>Laporan pendapatan harian</h2>
  <?php if (!$harian): ?><div class="empty">Tidak ada transaksi pada periode ini.</div><?php else: ?>
  <div class="bars"><?php foreach ($harian as $d => $v): ?>
    <div class="bar" title="<?= e(tgl($d) . ': ' . rupiah($v)) ?>"><i style="--h:<?= round($v / $maks * 100) ?>%"></i><span><?= date('d/m', strtotime($d)) ?></span></div>
  <?php endforeach; ?></div>
  <p class="hint">Per metode: <?= $metode ? e(implode(' • ', array_map(fn($k, $v) => $k . ' ' . rupiah($v), array_keys($metode), $metode))) : '-' ?></p><?php endif; ?>
</div>

<h2 style="margin-bottom:10px">Laporan transaksi</h2>
<div class="table-wrap"><table class="table">
  <thead><tr><th>Tanggal</th><th>Kode</th><th>Pelanggan</th><th>Paket</th><th>Berat</th><th>Total</th><th>Metode</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
  <tr><td data-label="Tanggal"><?= tgl($r['tgl_masuk']) ?></td><td data-label="Kode"><?= e($r['kode_transaksi']) ?></td><td data-label="Pelanggan"><?= e($r['pelanggan']) ?></td>
    <td data-label="Paket"><?= e($r['nama_paket']) ?></td><td data-label="Berat"><?= (float)$r['berat'] ?> Kg</td><td data-label="Total"><?= rupiah($r['total_harga']) ?></td>
    <td data-label="Metode"><?= e($r['metode_bayar'] ?? '-') ?></td><td data-label="Status"><?= status_badge($r['status']) ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php if (!$rows): ?><div class="empty">Tidak ada data.</div><?php endif; ?>
</div>

<div class="toolbar no-print" style="margin-top:14px">
  <button class="btn" data-print>Cetak laporan</button>
  <form method="post"><?= csrf_field() ?><button class="btn btn-soft">Simpan ringkasan</button></form>
</div>

<div class="card no-print"><h2>Riwayat ringkasan tersimpan</h2>
  <div class="table-wrap"><table class="table"><thead><tr><th>Periode</th><th>Transaksi</th><th>Pendapatan</th><th>Dibuat oleh</th></tr></thead><tbody>
  <?php foreach ($riwayat as $l): ?><tr><td data-label="Periode"><?= e($l['periode']) ?></td><td data-label="Transaksi"><?= $l['total_transaksi'] ?></td>
    <td data-label="Pendapatan"><?= rupiah($l['total_pendapatan']) ?></td><td data-label="Dibuat oleh"><?= e($l['nama']) ?></td></tr><?php endforeach; ?>
  </tbody></table></div>
</div>
<?php include 'includes/footer.php'; ?>
