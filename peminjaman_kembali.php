<?php
require __DIR__ . '/includes/init.php';
require_role(['admin', 'laboran']);
$halaman = 'peminjaman';
$judul = 'Terima pengembalian';
$u = user();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$st = $pdo->prepare("SELECT p.*, a.nama AS alat_nama, us.nama AS peminjam
    FROM peminjaman p JOIN alat a ON a.id = p.alat_id JOIN users us ON us.id = p.peminjam_id WHERE p.id = ?");
$st->execute([$id]);
$p = $st->fetch();
if (!$p || $p['status'] !== 'dipinjam') { flash('error', 'Peminjaman ini tidak sedang dipinjam.'); redirect('peminjaman.php'); }

$hariTelat = max(0, (int)floor((strtotime(date('Y-m-d')) - strtotime($p['tgl_jatuh_tempo'])) / 86400));
$kondisiList = ['baik', 'rusak ringan', 'rusak berat', 'hilang'];
$errors = [];
$kondisi = 'baik'; $denda = 0; $catatan = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $kondisi = $_POST['kondisi'] ?? '';
    $denda = (float)($_POST['denda'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');
    if (!in_array($kondisi, $kondisiList, true)) $errors[] = 'Pilih kondisi alat saat kembali.';
    if ($denda < 0) $errors[] = 'Denda tidak boleh negatif.';

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $c = $pdo->prepare("SELECT status FROM peminjaman WHERE id = ? FOR UPDATE");
            $c->execute([$id]);
            if ($c->fetchColumn() !== 'dipinjam') throw new RuntimeException('Peminjaman ini sudah diproses.');

            if (in_array($kondisi, ['baik', 'rusak ringan'], true)) {
                // Unit kembali ke stok. Alat rusak ringan tetap bisa dipakai.
                $pdo->prepare("UPDATE alat SET stok_tersedia = stok_tersedia + ? WHERE id = ?")->execute([$p['jumlah'], $p['alat_id']]);
            } else {
                // Rusak berat atau hilang: unit dikeluarkan dari stok total.
                $pdo->prepare("UPDATE alat SET stok_total = GREATEST(stok_total - ?, 0) WHERE id = ?")->execute([$p['jumlah'], $p['alat_id']]);
            }
            $pdo->prepare("UPDATE peminjaman SET status='selesai', tgl_kembali=?, kondisi_kembali=?, denda=?, catatan=?, petugas_id=? WHERE id=?")
                ->execute([date('Y-m-d'), $kondisi, $denda, $catatan ?: null, $u['id'], $id]);
            $pdo->commit();
            flash('ok', 'Pengembalian dicatat.');
            redirect('peminjaman.php');
        } catch (RuntimeException $ex) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('error', $ex->getMessage());
            redirect('peminjaman.php');
        }
    }
}
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
  <p><strong><?= e($p['alat_nama']) ?></strong> × <?= (int)$p['jumlah'] ?>, dipinjam oleh <?= e($p['peminjam']) ?>.<br>
  <span class="muted">Jatuh tempo <?= e(fmt_tgl($p['tgl_jatuh_tempo'])) ?><?= $hariTelat ? " · terlambat $hariTelat hari" : '' ?></span></p>
  <?php if ($errors): ?><div class="errors"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>">
    <div class="field"><label for="kondisi">Kondisi alat saat kembali</label>
      <select id="kondisi" name="kondisi">
        <?php foreach ($kondisiList as $k): ?><option value="<?= $k ?>" <?= $kondisi === $k ? 'selected' : '' ?>><?= e(ucfirst($k)) ?></option><?php endforeach; ?>
      </select>
      <div class="hint">Alat rusak berat atau hilang dikeluarkan dari stok total.</div></div>
    <div class="field"><label for="denda">Denda (Rp)</label><input type="number" id="denda" name="denda" min="0" step="500" value="<?= e($denda) ?>"></div>
    <div class="field"><label for="catatan">Catatan</label><input type="text" id="catatan" name="catatan" maxlength="255" value="<?= e($catatan) ?>"></div>
    <button class="btn btn-primary">Simpan pengembalian</button>
    <a class="btn" href="peminjaman.php">Batal</a>
  </form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
