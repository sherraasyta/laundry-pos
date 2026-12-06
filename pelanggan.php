<?php
require 'includes/auth.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'hapus') {
            db()->prepare('DELETE FROM pelanggan WHERE id_pelanggan = ?')->execute([(int)$_POST['id']]);
            flash('ok', 'Data pelanggan dihapus.');
        } else {
            $nama = trim($_POST['nama'] ?? ''); $alamat = trim($_POST['alamat'] ?? ''); $hp = trim($_POST['no_hp'] ?? '');
            if ($nama === '' || $hp === '') {
                flash('error', 'Nama dan No. HP wajib diisi.');
            } elseif (!empty($_POST['id'])) {
                db()->prepare('UPDATE pelanggan SET nama=?, alamat=?, no_hp=? WHERE id_pelanggan=?')->execute([$nama, $alamat, $hp, (int)$_POST['id']]);
                flash('ok', 'Data pelanggan diperbarui.');
            } else {
                db()->prepare('INSERT INTO pelanggan (nama, alamat, no_hp) VALUES (?,?,?)')->execute([$nama, $alamat, $hp]);
                flash('ok', 'Pelanggan baru disimpan.');
            }
        }
    } catch (PDOException $x) {
        flash('error', 'Pelanggan tidak dapat dihapus karena sudah memiliki transaksi.');
    }
    redirect('pelanggan.php');
}
$rows = db()->query('SELECT * FROM pelanggan ORDER BY nama')->fetchAll();
$title = 'Data Pelanggan';
include 'includes/header.php';
?>
<div class="toolbar">
  <input class="grow" type="search" placeholder="Cari nama atau no. HP" data-filter="#tbl" aria-label="Cari pelanggan">
  <button class="btn" data-open="dlg" data-title="Tambah pelanggan">+ Tambah</button>
</div>
<div class="table-wrap"><table class="table" id="tbl">
  <thead><tr><th>Nama</th><th>Alamat</th><th>No. HP</th><th>Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
  <tr><td data-label="Nama"><b><?= e($r['nama']) ?></b></td><td data-label="Alamat"><?= e($r['alamat']) ?></td><td data-label="No. HP"><?= e($r['no_hp']) ?></td>
    <td class="actions">
      <button class="btn btn-soft btn-sm" data-open="dlg" data-title="Edit pelanggan" data-fill="<?= e(json_encode(['id'=>$r['id_pelanggan'],'nama'=>$r['nama'],'alamat'=>$r['alamat'],'no_hp'=>$r['no_hp']])) ?>">Edit</button>
      <form method="post" data-confirm="Hapus pelanggan ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id_pelanggan'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form>
    </td></tr>
  <?php endforeach; ?></tbody></table>
  <?php if (!$rows): ?><div class="empty">Belum ada pelanggan. Tekan Tambah untuk memulai.</div><?php endif; ?>
</div>
<dialog id="dlg"><form method="post" class="modal-body"><h2 class="modal-title"></h2><?= csrf_field() ?><input type="hidden" name="id" value="">
  <div class="field"><label for="f_nama">Nama</label><input id="f_nama" name="nama" required></div>
  <div class="field"><label for="f_alamat">Alamat</label><input id="f_alamat" name="alamat"></div>
  <div class="field"><label for="f_hp">No. HP</label><input id="f_hp" name="no_hp" type="tel" inputmode="tel" required></div>
  <div class="modal-actions"><button type="button" class="btn btn-soft" data-close>Batal</button><button class="btn">Simpan</button></div>
</form></dialog>
<?php include 'includes/footer.php'; ?>
