<?php
require __DIR__ . '/includes/init.php';
require_role(['admin', 'laboran']);
$halaman = 'alat';

$id = (int)($_GET['id'] ?? 0);
$d = ['kode_inventaris' => '', 'nama' => '', 'lab_id' => 0, 'kategori_id' => 0, 'stok_total' => 1, 'kondisi' => 'baik'];
$dipinjam = 0;
if ($id) {
    $st = $pdo->prepare("SELECT * FROM alat WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) { flash('error', 'Alat tidak ditemukan.'); redirect('alat.php'); }
    $d = $row;
    $dipinjam = (int)$row['stok_total'] - (int)$row['stok_tersedia'];
}
$judul = $id ? 'Ubah alat' : 'Tambah alat';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d['kode_inventaris'] = trim($_POST['kode_inventaris'] ?? '');
    $d['nama'] = trim($_POST['nama'] ?? '');
    $d['lab_id'] = (int)($_POST['lab_id'] ?? 0);
    $d['kategori_id'] = (int)($_POST['kategori_id'] ?? 0);
    $d['stok_total'] = (int)($_POST['stok_total'] ?? 0);
    $d['kondisi'] = $_POST['kondisi'] ?? 'baik';

    if ($d['kode_inventaris'] === '') $errors[] = 'Kode inventaris wajib diisi.';
    if ($d['nama'] === '') $errors[] = 'Nama alat wajib diisi.';
    if (!$d['lab_id']) $errors[] = 'Pilih laboratorium.';
    if (!$d['kategori_id']) $errors[] = 'Pilih kategori.';
    if (!in_array($d['kondisi'], ['baik', 'rusak ringan', 'rusak berat'], true)) $errors[] = 'Kondisi tidak valid.';
    if ($d['stok_total'] < 1) $errors[] = 'Stok total minimal 1.';
    if ($id && $d['stok_total'] < $dipinjam) $errors[] = "Stok total tidak boleh kurang dari jumlah yang sedang dipinjam ($dipinjam).";

    if (!$errors) {
        $st = $pdo->prepare("SELECT id FROM alat WHERE kode_inventaris = ? AND id <> ?");
        $st->execute([$d['kode_inventaris'], $id]);
        if ($st->fetch()) $errors[] = 'Kode inventaris sudah dipakai alat lain.';
    }
    if (!$errors) {
        if ($id) {
            $st = $pdo->prepare("UPDATE alat SET kode_inventaris=?, nama=?, lab_id=?, kategori_id=?, stok_total=?, stok_tersedia=?, kondisi=? WHERE id=?");
            $st->execute([$d['kode_inventaris'], $d['nama'], $d['lab_id'], $d['kategori_id'], $d['stok_total'], $d['stok_total'] - $dipinjam, $d['kondisi'], $id]);
            flash('ok', 'Data alat diperbarui.');
        } else {
            $st = $pdo->prepare("INSERT INTO alat (kode_inventaris, nama, lab_id, kategori_id, stok_total, stok_tersedia, kondisi) VALUES (?,?,?,?,?,?,?)");
            $st->execute([$d['kode_inventaris'], $d['nama'], $d['lab_id'], $d['kategori_id'], $d['stok_total'], $d['stok_total'], $d['kondisi']]);
            flash('ok', 'Alat ditambahkan.');
        }
        redirect('alat.php');
    }
}
$labs = $pdo->query("SELECT * FROM laboratorium ORDER BY nama")->fetchAll();
$kats = $pdo->query("SELECT * FROM kategori_alat ORDER BY nama")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<div class="panel">
<?php if ($errors): ?><div class="errors"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="field"><label for="kode">Kode inventaris</label><input type="text" id="kode" name="kode_inventaris" value="<?= e($d['kode_inventaris']) ?>" required></div>
  <div class="field"><label for="nama">Nama alat</label><input type="text" id="nama" name="nama" value="<?= e($d['nama']) ?>" required></div>
  <div class="row2">
    <div class="field"><label for="lab">Laboratorium</label>
      <select id="lab" name="lab_id" required><option value="">Pilih…</option>
        <?php foreach ($labs as $l): ?><option value="<?= (int)$l['id'] ?>" <?= (int)$d['lab_id'] === (int)$l['id'] ? 'selected' : '' ?>><?= e($l['nama']) ?></option><?php endforeach; ?>
      </select></div>
    <div class="field"><label for="kat">Kategori</label>
      <select id="kat" name="kategori_id" required><option value="">Pilih…</option>
        <?php foreach ($kats as $k): ?><option value="<?= (int)$k['id'] ?>" <?= (int)$d['kategori_id'] === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option><?php endforeach; ?>
      </select></div>
  </div>
  <div class="row2">
    <div class="field"><label for="stok">Stok total</label><input type="number" id="stok" name="stok_total" min="1" value="<?= (int)$d['stok_total'] ?>" required>
      <?php if ($id): ?><div class="hint">Sedang dipinjam: <?= $dipinjam ?> unit. Stok tersedia dihitung otomatis.</div><?php endif; ?></div>
    <div class="field"><label for="kondisi">Kondisi</label>
      <select id="kondisi" name="kondisi">
        <?php foreach (['baik', 'rusak ringan', 'rusak berat'] as $k): ?><option value="<?= $k ?>" <?= $d['kondisi'] === $k ? 'selected' : '' ?>><?= e(ucfirst($k)) ?></option><?php endforeach; ?>
      </select></div>
  </div>
  <button class="btn btn-primary">Simpan alat</button>
  <a class="btn" href="alat.php">Batal</a>
</form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
