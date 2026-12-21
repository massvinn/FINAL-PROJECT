<?php
require __DIR__ . '/includes/init.php';
require_login();
$halaman = 'alat';
$judul = 'Alat laboratorium';
$staff = is_role('admin', 'laboran');

$q = trim($_GET['q'] ?? '');
$kat = (int)($_GET['kategori'] ?? 0);
$sql = "SELECT a.*, l.nama AS lab, k.nama AS kategori
        FROM alat a JOIN laboratorium l ON l.id = a.lab_id JOIN kategori_alat k ON k.id = a.kategori_id WHERE 1=1";
$p = [];
if ($q !== '') { $sql .= " AND (a.nama LIKE ? OR a.kode_inventaris LIKE ?)"; $p[] = "%$q%"; $p[] = "%$q%"; }
if ($kat) { $sql .= " AND a.kategori_id = ?"; $p[] = $kat; }
$sql .= " ORDER BY a.nama";
$st = $pdo->prepare($sql);
$st->execute($p);
$rows = $st->fetchAll();
$kategori = $pdo->query("SELECT * FROM kategori_alat ORDER BY nama")->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<form method="get" class="toolbar">
  <input type="text" name="q" value="<?= e($q) ?>" placeholder="Cari nama atau kode alat" style="max-width:260px" aria-label="Cari alat">
  <select name="kategori" style="max-width:200px" aria-label="Kategori">
    <option value="0">Semua kategori</option>
    <?php foreach ($kategori as $k): ?>
      <option value="<?= (int)$k['id'] ?>" <?= $kat === (int)$k['id'] ? 'selected' : '' ?>><?= e($k['nama']) ?></option>
    <?php endforeach; ?>
  </select>
  <button class="btn">Cari</button>
  <span class="grow"></span>
  <?php if ($staff): ?><a class="btn btn-primary" href="alat_form.php">Tambah alat</a><?php endif; ?>
</form>

<div class="panel" style="padding:0">
<?php if (!$rows): ?>
  <div class="empty">Tidak ada alat yang cocok<?= $q !== '' || $kat ? '. Coba ubah kata kunci atau kategori.' : '. Tambahkan alat pertama.' ?></div>
<?php else: ?>
<div class="tablewrap"><table>
  <tr><th>Kode</th><th>Nama alat</th><th>Lab</th><th>Kategori</th><th>Kondisi</th><th class="num">Tersedia</th><th></th></tr>
  <?php foreach ($rows as $r):
      $kc = $r['kondisi'] === 'baik' ? 'k-baik' : ($r['kondisi'] === 'rusak ringan' ? 'k-ringan' : 'k-rusak'); ?>
    <tr>
      <td><?= e($r['kode_inventaris']) ?></td>
      <td><?= e($r['nama']) ?></td>
      <td><?= e($r['lab']) ?></td>
      <td><?= e($r['kategori']) ?></td>
      <td><span class="badge <?= $kc ?>"><?= e(ucfirst($r['kondisi'])) ?></span></td>
      <td class="num"><?= (int)$r['stok_tersedia'] ?> / <?= (int)$r['stok_total'] ?></td>
      <td class="aksi">
        <?php if ($r['stok_tersedia'] > 0 && $r['kondisi'] !== 'rusak berat'): ?>
          <a class="btn btn-sm btn-primary" href="peminjaman_form.php?alat_id=<?= (int)$r['id'] ?>">Ajukan pinjam</a>
        <?php endif; ?>
        <?php if ($staff): ?>
          <a class="btn btn-sm" href="alat_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
          <form class="inline" method="post" action="alat_hapus.php" onsubmit="return confirm('Hapus alat ini?')">
            <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
            <button class="btn btn-sm btn-danger">Hapus</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
