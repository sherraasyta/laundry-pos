<?php
require 'includes/auth.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'hapus') {
            db()->prepare('DELETE FROM paket_laundry WHERE id_paket = ?')->execute([(int)$_POST['id']]);
            flash('ok', 'Paket dihapus.');
        } else {
            $nama = trim($_POST['nama_paket'] ?? ''); $harga = (float)($_POST['harga_perkg'] ?? 0); $est = trim($_POST['estimasi'] ?? '');
            if ($nama === '' || $harga <= 0 || !preg_match('/^\d+/', $est)) {
                flash('error', 'Isi nama paket, harga per kg (lebih dari 0), dan estimasi diawali angka, mis. "2 Hari".');
            } elseif (!empty($_POST['id'])) {
                db()->prepare('UPDATE paket_laundry SET nama_paket=?, harga_perkg=?, estimasi=? WHERE id_paket=?')->execute([$nama, $harga, $est, (int)$_POST['id']]);
                flash('ok', 'Paket diperbarui.');
            } else {
                db()->prepare('INSERT INTO paket_laundry (nama_paket, harga_perkg, estimasi) VALUES (?,?,?)')->execute([$nama, $harga, $est]);
                flash('ok', 'Paket baru disimpan.');
            }
        }
    } catch (PDOException $x) {
        flash('error', 'Paket tidak dapat dihapus karena sudah dipakai pada transaksi.');
    }
    redirect('paket.php');
}
$rows = db()->query('SELECT * FROM paket_laundry ORDER BY nama_paket')->fetchAll();
$title = 'Paket Laundry';
include 'includes/header.php';
?>
<div class="toolbar"><button class="btn" data-open="dlg" data-title="Tambah paket">+ Tambah paket</button></div>
<div class="table-wrap"><table class="table">
  <thead><tr><th>Nama paket</th><th>Harga / Kg</th><th>Estimasi</th><th>Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
  <tr><td data-label="Paket"><b><?= e($r['nama_paket']) ?></b></td><td data-label="Harga / Kg"><?= rupiah($r['harga_perkg']) ?></td><td data-label="Estimasi"><?= e($r['estimasi']) ?></td>
    <td class="actions">
      <button class="btn btn-soft btn-sm" data-open="dlg" data-title="Edit paket" data-fill="<?= e(json_encode(['id'=>$r['id_paket'],'nama_paket'=>$r['nama_paket'],'harga_perkg'=>(int)$r['harga_perkg'],'estimasi'=>$r['estimasi']])) ?>">Edit</button>
      <form method="post" data-confirm="Hapus paket ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id_paket'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form>
    </td></tr>
  <?php endforeach; ?></tbody></table>
  <?php if (!$rows): ?><div class="empty">Belum ada paket.</div><?php endif; ?>
</div>
<dialog id="dlg"><form method="post" class="modal-body"><h2 class="modal-title"></h2><?= csrf_field() ?><input type="hidden" name="id" value="">
  <div class="field"><label for="f_np">Nama paket</label><input id="f_np" name="nama_paket" required></div>
  <div class="field"><label for="f_h">Harga per kg (Rp)</label><input id="f_h" name="harga_perkg" type="number" min="1" step="100" inputmode="numeric" required></div>
  <div class="field"><label for="f_e">Estimasi selesai</label><input id="f_e" name="estimasi" placeholder="2 Hari" required><div class="hint">Awali dengan angka hari, mis. "2 Hari".</div></div>
  <div class="modal-actions"><button type="button" class="btn btn-soft" data-close>Batal</button><button class="btn">Simpan</button></div>
</form></dialog>
<?php include 'includes/footer.php'; ?>
