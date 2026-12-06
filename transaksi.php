<?php
require 'includes/auth.php';
require_role(['kasir']);
unset($_SESSION['trx_aktif']); // kembali ke daftar = tidak ada form transaksi yang terbuka
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $st = $_POST['status'] ?? '';
    if (in_array($st, ['Antrean', 'Diproses', 'Selesai'], true)) {
        db()->prepare('UPDATE transaksi SET status = ? WHERE id_transaksi = ?')->execute([$st, (int)$_POST['id']]);
        flash('ok', 'Status laundry diperbarui menjadi ' . $st . '.');
    }
    redirect('transaksi.php');
}
$filter = $_GET['status'] ?? '';
$sql = 'SELECT t.*, p.nama pelanggan, k.nama_paket, b.status_bayar FROM transaksi t
        JOIN pelanggan p USING(id_pelanggan) JOIN paket_laundry k USING(id_paket) LEFT JOIN pembayaran b USING(id_transaksi)';
$par = [];
if (in_array($filter, ['Antrean', 'Diproses', 'Selesai'], true)) { $sql .= ' WHERE t.status = ?'; $par[] = $filter; }
$s = db()->prepare($sql . ' ORDER BY t.id_transaksi DESC LIMIT 200'); $s->execute($par); $rows = $s->fetchAll();
$title = 'Transaksi Laundry';
include 'includes/header.php';
?>
<div class="toolbar">
  <a class="btn" href="transaksi_form.php">+ Transaksi baru</a>
  <input class="grow" type="search" placeholder="Cari kode atau nama" data-filter="#tbl" aria-label="Cari transaksi">
  <form method="get"><select name="status" data-autosubmit aria-label="Filter status">
    <option value="">Semua status</option>
    <?php foreach (['Antrean','Diproses','Selesai'] as $o): ?><option <?= $filter === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?>
  </select></form>
</div>
<div class="table-wrap"><table class="table" id="tbl">
  <thead><tr><th>Kode</th><th>Pelanggan</th><th>Paket</th><th>Berat</th><th>Total</th><th>Bayar</th><th>Selesai</th><th>Status</th><th></th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
  <tr><td data-label="Kode"><b><?= e($r['kode_transaksi']) ?></b></td><td data-label="Pelanggan"><?= e($r['pelanggan']) ?></td><td data-label="Paket"><?= e($r['nama_paket']) ?></td>
    <td data-label="Berat"><?= e(rtrim(rtrim($r['berat'], '0'), '.')) ?> Kg</td><td data-label="Total"><?= rupiah($r['total_harga']) ?></td>
    <td data-label="Bayar"><?= status_badge($r['status_bayar'] ?? 'Belum Lunas') ?></td><td data-label="Selesai"><?= tgl($r['tgl_selesai']) ?></td>
    <td data-label="Status">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $r['id_transaksi'] ?>">
        <select name="status" data-autosubmit aria-label="Ubah status <?= e($r['kode_transaksi']) ?>">
          <?php foreach (['Antrean','Diproses','Selesai'] as $o): ?><option <?= $r['status'] === $o ? 'selected' : '' ?>><?= $o ?></option><?php endforeach; ?>
        </select></form></td>
    <td class="actions"><a class="btn btn-soft btn-sm" href="nota.php?id=<?= $r['id_transaksi'] ?>">Nota</a></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php if (!$rows): ?><div class="empty">Belum ada transaksi. Tekan "Transaksi baru".</div><?php endif; ?>
</div>
<?php include 'includes/footer.php'; ?>
