<?php
require __DIR__ . '/includes/init.php';
require_login();
$halaman = 'peminjaman';
$u = user();
$today = date('Y-m-d');

$id = (int)($_GET['id'] ?? 0);
$d = [
    'alat_id' => (int)($_GET['alat_id'] ?? 0), 'jumlah' => 1,
    'tgl_pinjam' => $today, 'tgl_jatuh_tempo' => date('Y-m-d', strtotime('+3 days')), 'tujuan' => '',
];
if ($id) {
    $st = $pdo->prepare("SELECT * FROM peminjaman WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row || $row['status'] !== 'diajukan' || ((int)$row['peminjam_id'] !== (int)$u['id'] && !is_role('admin'))) {
        flash('error', 'Pengajuan ini tidak bisa diubah.');
        redirect('peminjaman.php');
    }
    $d = $row;
}
$judul = $id ? 'Ubah pengajuan' : 'Ajukan peminjaman';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d['alat_id'] = (int)($_POST['alat_id'] ?? 0);
    $d['jumlah'] = (int)($_POST['jumlah'] ?? 0);
    $d['tgl_pinjam'] = $_POST['tgl_pinjam'] ?? '';
    $d['tgl_jatuh_tempo'] = $_POST['tgl_jatuh_tempo'] ?? '';
    $d['tujuan'] = trim($_POST['tujuan'] ?? '');

    $st = $pdo->prepare("SELECT * FROM alat WHERE id = ?");
    $st->execute([$d['alat_id']]);
    $alat = $st->fetch();

    if (!$alat) $errors[] = 'Pilih alat yang akan dipinjam.';
    elseif ($alat['kondisi'] === 'rusak berat') $errors[] = 'Alat ini sedang rusak berat dan tidak bisa dipinjam.';
    elseif ($d['jumlah'] < 1) $errors[] = 'Jumlah minimal 1.';
    elseif ($d['jumlah'] > (int)$alat['stok_tersedia']) $errors[] = 'Stok tersedia hanya ' . (int)$alat['stok_tersedia'] . ' unit.';

    $ok = fn($t) => (bool)preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) && strtotime($t) !== false;
    if (!$ok($d['tgl_pinjam']) || !$ok($d['tgl_jatuh_tempo'])) $errors[] = 'Tanggal tidak valid.';
    else {
        if ($d['tgl_pinjam'] < $today) $errors[] = 'Tanggal pinjam tidak boleh sebelum hari ini.';
        if ($d['tgl_jatuh_tempo'] < $d['tgl_pinjam']) $errors[] = 'Tanggal jatuh tempo tidak boleh sebelum tanggal pinjam.';
    }
    if ($d['tujuan'] === '') $errors[] = 'Tujuan peminjaman wajib diisi.';

    if (!$errors) {
        if ($id) {
            $st = $pdo->prepare("UPDATE peminjaman SET alat_id=?, jumlah=?, tgl_pinjam=?, tgl_jatuh_tempo=?, tujuan=? WHERE id=? AND status='diajukan'");
            $st->execute([$d['alat_id'], $d['jumlah'], $d['tgl_pinjam'], $d['tgl_jatuh_tempo'], $d['tujuan'], $id]);
            flash('ok', 'Pengajuan diperbarui.');
        } else {
            $st = $pdo->prepare("INSERT INTO peminjaman (peminjam_id, alat_id, jumlah, tgl_pinjam, tgl_jatuh_tempo, tujuan) VALUES (?,?,?,?,?,?)");
            $st->execute([$u['id'], $d['alat_id'], $d['jumlah'], $d['tgl_pinjam'], $d['tgl_jatuh_tempo'], $d['tujuan']]);
            flash('ok', 'Pengajuan terkirim. Tunggu verifikasi laboran.');
        }
        redirect('peminjaman.php');
    }
}
$alatList = $pdo->query("SELECT a.id, a.nama, a.kode_inventaris, a.stok_tersedia, l.nama AS lab
    FROM alat a JOIN laboratorium l ON l.id = a.lab_id
    WHERE a.stok_tersedia > 0 AND a.kondisi <> 'rusak berat' ORDER BY a.nama")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="panel">
<?php if ($errors): ?><div class="errors"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="field"><label for="alat">Alat</label>
    <select id="alat" name="alat_id" required><option value="">Pilih alat…</option>
      <?php foreach ($alatList as $a): ?>
        <option value="<?= (int)$a['id'] ?>" <?= (int)$d['alat_id'] === (int)$a['id'] ? 'selected' : '' ?>><?= e($a['nama']) ?> (<?= e($a['lab']) ?>, tersedia <?= (int)$a['stok_tersedia'] ?>)</option>
      <?php endforeach; ?>
    </select></div>
  <div class="field"><label for="jumlah">Jumlah</label><input type="number" id="jumlah" name="jumlah" min="1" value="<?= (int)$d['jumlah'] ?>" required></div>
  <div class="row2">
    <div class="field"><label for="tp">Tanggal pinjam</label><input type="date" id="tp" name="tgl_pinjam" min="<?= $today ?>" value="<?= e($d['tgl_pinjam']) ?>" required></div>
    <div class="field"><label for="tj">Tanggal kembali</label><input type="date" id="tj" name="tgl_jatuh_tempo" min="<?= $today ?>" value="<?= e($d['tgl_jatuh_tempo']) ?>" required></div>
  </div>
  <div class="field"><label for="tujuan">Tujuan peminjaman</label><input type="text" id="tujuan" name="tujuan" maxlength="255" value="<?= e($d['tujuan']) ?>" placeholder="Contoh: praktikum fisika dasar modul 3" required></div>
  <button class="btn btn-primary"><?= $id ? 'Simpan perubahan' : 'Kirim pengajuan' ?></button>
  <a class="btn" href="peminjaman.php">Batal</a>
</form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
