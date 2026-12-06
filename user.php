<?php
require 'includes/auth.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $a = $_POST['aksi'] ?? '';
    try {
        if ($a === 'hapus') {
            if ((int)$_POST['id'] === (int)me()['id']) flash('error', 'Akun yang sedang dipakai tidak dapat dihapus.');
            else { db()->prepare('DELETE FROM user WHERE id_user = ?')->execute([(int)$_POST['id']]); flash('ok', 'Akun dihapus.'); }
        } else {
            $nama = trim($_POST['nama'] ?? ''); $un = trim($_POST['username'] ?? ''); $role = $_POST['role'] ?? ''; $pw = $_POST['password'] ?? '';
            $id = (int)($_POST['id'] ?? 0);
            if ($nama === '' || $un === '' || !in_array($role, ['admin','kasir','pemilik'], true)) {
                flash('error', 'Nama, username, dan role wajib diisi.');
            } elseif (!$id && strlen($pw) < 6) {
                flash('error', 'Password akun baru minimal 6 karakter.');
            } elseif ($id) {
                db()->prepare('UPDATE user SET nama=?, username=?, role=? WHERE id_user=?')->execute([$nama, $un, $role, $id]);
                if ($pw !== '') db()->prepare('UPDATE user SET password=? WHERE id_user=?')->execute([password_hash($pw, PASSWORD_DEFAULT), $id]);
                flash('ok', 'Akun diperbarui.');
            } else {
                db()->prepare('INSERT INTO user (nama, username, password, role) VALUES (?,?,?,?)')->execute([$nama, $un, password_hash($pw, PASSWORD_DEFAULT), $role]);
                flash('ok', 'Akun baru disimpan.');
            }
        }
    } catch (PDOException $x) {
        flash('error', 'Gagal menyimpan: username sudah dipakai atau akun masih terhubung ke transaksi/laporan.');
    }
    redirect('user.php');
}
$rows = db()->query('SELECT * FROM user ORDER BY role, nama')->fetchAll();
$title = 'Data User';
include 'includes/header.php';
?>
<div class="toolbar"><button class="btn" data-open="dlg" data-title="Tambah akun">+ Tambah akun</button></div>
<div class="table-wrap"><table class="table">
  <thead><tr><th>Nama</th><th>Username</th><th>Role</th><th>Aksi</th></tr></thead><tbody>
  <?php foreach ($rows as $r): ?>
  <tr><td data-label="Nama"><b><?= e($r['nama']) ?></b></td><td data-label="Username"><?= e($r['username']) ?></td><td data-label="Role"><span class="badge b-antre"><?= e($r['role']) ?></span></td>
    <td class="actions">
      <?php if ($r['role'] !== 'pelanggan'): ?>
      <button class="btn btn-soft btn-sm" data-open="dlg" data-title="Edit akun" data-fill="<?= e(json_encode(['id'=>$r['id_user'],'nama'=>$r['nama'],'username'=>$r['username'],'role'=>$r['role']])) ?>">Edit</button>
      <?php endif; ?>
      <form method="post" data-confirm="Hapus akun ini?"><?= csrf_field() ?><input type="hidden" name="aksi" value="hapus"><input type="hidden" name="id" value="<?= $r['id_user'] ?>"><button class="btn btn-danger btn-sm">Hapus</button></form>
    </td></tr>
  <?php endforeach; ?></tbody></table>
</div>
<dialog id="dlg"><form method="post" class="modal-body"><h2 class="modal-title"></h2><?= csrf_field() ?><input type="hidden" name="id" value="">
  <div class="field"><label for="f_n">Nama</label><input id="f_n" name="nama" required></div>
  <div class="field"><label for="f_u">Username</label><input id="f_u" name="username" autocapitalize="none" required></div>
  <div class="field"><label for="f_r">Role</label><select id="f_r" name="role"><option value="kasir">Kasir</option><option value="admin">Admin</option><option value="pemilik">Pemilik</option></select></div>
  <div class="field"><label for="f_p">Password</label><input id="f_p" name="password" type="password" autocomplete="new-password"><div class="hint">Kosongkan saat edit jika password tidak diganti.</div></div>
  <div class="modal-actions"><button type="button" class="btn btn-soft" data-close>Batal</button><button class="btn">Simpan</button></div>
</form></dialog>
<?php include 'includes/footer.php'; ?>
