<?php
require 'includes/auth.php';
require_role(['admin', 'kasir', 'pemilik', 'pelanggan']);
$pdo = db(); $u = me(); $role = $u['role'];
$one = fn($sql, $p = []) => (function () use ($pdo, $sql, $p) { $s = $pdo->prepare($sql); $s->execute($p); return $s->fetchColumn(); })();
$stats = []; $recent = [];
$base = 'SELECT t.*, p.nama pelanggan, k.nama_paket FROM transaksi t JOIN pelanggan p USING(id_pelanggan) JOIN paket_laundry k USING(id_paket)';

if ($role === 'admin') {
    $stats = [['Pelanggan', $one('SELECT COUNT(*) FROM pelanggan')], ['Paket laundry', $one('SELECT COUNT(*) FROM paket_laundry')],
              ['Pengguna sistem', $one('SELECT COUNT(*) FROM user')], ['Total transaksi', $one('SELECT COUNT(*) FROM transaksi')]];
} elseif ($role === 'kasir') {
    $stats = [['Transaksi hari ini', $one('SELECT COUNT(*) FROM transaksi WHERE tgl_masuk = CURDATE()')], ['Antrean', $one("SELECT COUNT(*) FROM transaksi WHERE status='Antrean'")],
              ['Diproses', $one("SELECT COUNT(*) FROM transaksi WHERE status='Diproses'")], ['Selesai', $one("SELECT COUNT(*) FROM transaksi WHERE status='Selesai'")]];
    $recent = $pdo->query($base . ' ORDER BY t.id_transaksi DESC LIMIT 5')->fetchAll();
} elseif ($role === 'pemilik') {
    $stats = [['Pendapatan bulan ini', rupiah($one("SELECT COALESCE(SUM(jumlah_bayar),0) FROM pembayaran WHERE status_bayar='Lunas' AND DATE_FORMAT(tgl_bayar,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')"))],
              ['Transaksi bulan ini', $one("SELECT COUNT(*) FROM transaksi WHERE DATE_FORMAT(tgl_masuk,'%Y-%m')=DATE_FORMAT(CURDATE(),'%Y-%m')")],
              ['Sedang diproses', $one("SELECT COUNT(*) FROM transaksi WHERE status IN ('Antrean','Diproses')")], ['Selesai', $one("SELECT COUNT(*) FROM transaksi WHERE status='Selesai'")]];
    $recent = $pdo->query($base . ' ORDER BY t.id_transaksi DESC LIMIT 5')->fetchAll();
} else {
    $idp = $one('SELECT id_pelanggan FROM pelanggan WHERE id_user = ?', [$u['id']]) ?: 0;
    $stats = [['Total cucian', $one('SELECT COUNT(*) FROM transaksi WHERE id_pelanggan=?', [$idp])], ['Antrean', $one("SELECT COUNT(*) FROM transaksi WHERE id_pelanggan=? AND status='Antrean'", [$idp])],
              ['Diproses', $one("SELECT COUNT(*) FROM transaksi WHERE id_pelanggan=? AND status='Diproses'", [$idp])], ['Selesai', $one("SELECT COUNT(*) FROM transaksi WHERE id_pelanggan=? AND status='Selesai'", [$idp])]];
    $s = $pdo->prepare($base . ' WHERE t.id_pelanggan=? ORDER BY t.id_transaksi DESC LIMIT 5'); $s->execute([$idp]); $recent = $s->fetchAll();
}
$title = 'Halo, ' . explode(' ', $u['nama'])[0];
include 'includes/header.php';
?>
<div class="grid-stats">
  <?php foreach ($stats as $i => [$label, $val]): ?>
    <div class="stat <?= $i === 0 ? 'hero' : '' ?>"><small><?= e($label) ?></small><b><?= e($val) ?></b></div>
  <?php endforeach; ?>
</div>

<?php if ($role === 'kasir'): ?>
  <div class="toolbar"><a class="btn" href="transaksi_form.php">+ Transaksi baru</a><a class="btn btn-soft" href="transaksi.php">Lihat semua transaksi</a></div>
<?php elseif ($role === 'pelanggan'): ?>
  <div class="toolbar"><a class="btn" href="status.php">Cek status laundry</a></div>
<?php endif; ?>

<?php if ($recent || in_array($role, ['kasir','pemilik','pelanggan'])): ?>
<div class="card"><h2><?= $role === 'pelanggan' ? 'Cucian terakhir Anda' : 'Transaksi terbaru' ?></h2>
  <?php if (!$recent): ?><div class="empty">Belum ada data cucian.</div><?php else: ?>
  <div class="table-wrap"><table class="table"><thead><tr><th>Kode</th><th>Pelanggan</th><th>Paket</th><th>Total</th><th>Status</th></tr></thead><tbody>
  <?php foreach ($recent as $r): ?>
    <tr><td data-label="Kode"><?= e($r['kode_transaksi']) ?></td><td data-label="Pelanggan"><?= e($r['pelanggan']) ?></td>
    <td data-label="Paket"><?= e($r['nama_paket']) ?></td><td data-label="Total"><?= rupiah($r['total_harga']) ?></td>
    <td data-label="Status"><?= status_badge($r['status']) ?></td></tr>
  <?php endforeach; ?></tbody></table></div><?php endif; ?>
</div>
<?php endif; ?>
<?php include 'includes/footer.php'; ?>
