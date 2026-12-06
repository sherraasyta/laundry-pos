<?php
require 'includes/auth.php';
require_role(['kasir']);
$pdo = db();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    check_csrf();
    $idp = (int)($_POST['id_pelanggan'] ?? 0); $idk = (int)($_POST['id_paket'] ?? 0);
    $berat = (float)str_replace(',', '.', $_POST['berat'] ?? '0');
    $masuk = $_POST['tgl_masuk'] ?? date('Y-m-d');
    $metode = in_array($_POST['metode_bayar'] ?? '', ['Tunai', 'Transfer'], true) ? $_POST['metode_bayar'] : 'Tunai';
    $s = $pdo->prepare('SELECT * FROM paket_laundry WHERE id_paket = ?'); $s->execute([$idk]); $paket = $s->fetch();
    $s = $pdo->prepare('SELECT 1 FROM pelanggan WHERE id_pelanggan = ?'); $s->execute([$idp]);
    if (!$paket || !$s->fetch() || $berat <= 0 || !strtotime($masuk)) {
        flash('error', 'Lengkapi pelanggan, paket, dan berat cucian (lebih dari 0 kg).');
        redirect('transaksi_form.php');
    }
    $total = round($berat * $paket['harga_perkg']);              // Hitung Biaya Laundry
    $selesai = date('Y-m-d', strtotime($masuk . ' +' . (int)$paket['estimasi'] . ' days'));
    $pdo->beginTransaction();
    $pdo->prepare("INSERT INTO transaksi (kode_transaksi,tgl_masuk,tgl_selesai,berat,total_harga,status,id_pelanggan,id_paket,id_user)
                   VALUES (?,?,?,?,?,'Diproses',?,?,?)")   // status awal 'Diproses' sesuai Activity Diagram
        ->execute(['TMP' . uniqid(), $masuk, $selesai, $berat, $total, $idp, $idk, me()['id']]);
    $id = (int)$pdo->lastInsertId();
    $pdo->prepare('UPDATE transaksi SET kode_transaksi = ? WHERE id_transaksi = ?')->execute(['INV-' . str_pad($id, 4, '0', STR_PAD_LEFT), $id]);
    $pdo->prepare("INSERT INTO pembayaran (tgl_bayar,jumlah_bayar,metode_bayar,status_bayar,id_transaksi) VALUES (CURDATE(),?,?, 'Lunas',?)")
        ->execute([$total, $metode, $id]);
    $pdo->commit();
    unset($_SESSION['trx_aktif']);
    flash('ok', 'Transaksi berhasil disimpan.');
    redirect('nota.php?id=' . $id . '&baru=1');
}
$_SESSION['trx_aktif'] = true;
$pelanggan = $pdo->query('SELECT id_pelanggan, nama, no_hp FROM pelanggan ORDER BY nama')->fetchAll();
$paket = $pdo->query('SELECT * FROM paket_laundry ORDER BY nama_paket')->fetchAll();
$title = 'Transaksi Baru';
include 'includes/header.php';
?>
<?php if (!$pelanggan || !$paket): ?>
  <div class="alert alert-error">Data pelanggan atau paket masih kosong. Minta admin menambahkannya terlebih dahulu.</div>
<?php endif; ?>
<form method="post" class="form-grid two">
  <?= csrf_field() ?>
  <div class="card">
    <h2>Data cucian</h2>
    <div class="field"><label for="id_pelanggan">Pelanggan</label>
      <select id="id_pelanggan" name="id_pelanggan" required><option value="">Pilih pelanggan</option>
        <?php foreach ($pelanggan as $p): ?><option value="<?= $p['id_pelanggan'] ?>"><?= e($p['nama'] . ' (' . $p['no_hp'] . ')') ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="paket">Paket laundry</label>
      <select id="paket" name="id_paket" required><option value="">Pilih paket</option>
        <?php foreach ($paket as $k): ?><option value="<?= $k['id_paket'] ?>" data-harga="<?= (int)$k['harga_perkg'] ?>" data-hari="<?= (int)$k['estimasi'] ?>"><?= e($k['nama_paket']) ?></option><?php endforeach; ?></select></div>
    <div class="field"><label for="berat">Berat cucian (Kg)</label><input id="berat" name="berat" type="number" min="0.1" step="0.1" inputmode="decimal" required></div>
    <div class="field"><label for="tgl_masuk">Tanggal masuk</label><input id="tgl_masuk" name="tgl_masuk" type="date" value="<?= date('Y-m-d') ?>" required></div>
    <div class="field"><label for="metode">Metode pembayaran</label><select id="metode" name="metode_bayar"><option>Tunai</option><option>Transfer</option></select></div>
  </div>
  <div>
    <div class="card"><h2>Ringkasan</h2>
      <div class="summary">
        <div><span>Harga / Kg</span><b id="s_harga">Rp 0</b></div>
        <div><span>Berat</span><b id="s_berat">0 Kg</b></div>
        <div class="total"><span>Total harga</span><span id="s_total">Rp 0</span></div>
      </div>
      <div class="hint">Estimasi selesai</div><b id="s_selesai">-</b>
    </div>
    <button class="btn btn-block" type="submit">Terima pembayaran &amp; simpan</button>
    <a class="btn btn-soft btn-block" style="margin-top:10px" href="transaksi.php">Batal</a>
  </div>
</form>
<?php include 'includes/footer.php'; ?>
