<?php
require __DIR__ . '/includes/init.php';
require_login();
$halaman = 'peminjaman';
$judul = 'Peminjaman';
$u = user();
$staff = is_role('admin', 'laboran');

$status = $_GET['status'] ?? '';
$sql = "SELECT p.*, a.nama AS alat_nama, a.kode_inventaris, us.nama AS peminjam
        FROM peminjaman p JOIN alat a ON a.id = p.alat_id JOIN users us ON us.id = p.peminjam_id WHERE 1=1";
$params = [];
if (!$staff) { $sql .= " AND p.peminjam_id = ?"; $params[] = $u['id']; }
if (isset(STATUS_LABEL[$status])) { $sql .= " AND p.status = ?"; $params[] = $status; }
$sql .= " ORDER BY p.id DESC";
$st = $pdo->prepare($sql);
$st->execute($params);
$rows = $st->fetchAll();

include __DIR__ . '/includes/header.php';
?>
<form method="get" class="toolbar">
  <select name="status" style="max-width:220px" aria-label="Filter status" onchange="this.form.submit()">
    <option value="">Semua status</option>
    <?php foreach (STATUS_LABEL as $k => $l): ?><option value="<?= $k ?>" <?= $status === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
  </select>
  <noscript><button class="btn">Terapkan</button></noscript>
  <span class="grow"></span>
  <a class="btn btn-primary" href="peminjaman_form.php">Ajukan peminjaman</a>
</form>

<div class="panel" style="padding:0">
<?php if (!$rows): ?>
  <div class="empty">Belum ada peminjaman<?= $status ? ' dengan status ini' : '' ?>. <a href="peminjaman_form.php">Ajukan peminjaman pertama</a>.</div>
<?php else: ?>
<div class="tablewrap"><table>
  <tr><th>#</th><?php if ($staff): ?><th>Peminjam</th><?php endif; ?><th>Alat</th><th class="num">Jml</th><th>Pinjam</th><th>Jatuh tempo</th><th>Status</th><th>Kembali</th><th></th></tr>
  <?php foreach ($rows as $r):
      $milik = (int)$r['peminjam_id'] === (int)$u['id'];
      $s = $r['status']; ?>
    <tr>
      <td><?= (int)$r['id'] ?></td>
      <?php if ($staff): ?><td><?= e($r['peminjam']) ?></td><?php endif; ?>
      <td><?= e($r['alat_nama']) ?><div class="muted"><?= e($r['tujuan']) ?></div></td>
      <td class="num"><?= (int)$r['jumlah'] ?></td>
      <td><?= e(fmt_tgl($r['tgl_pinjam'])) ?></td>
      <td><?= e(fmt_tgl($r['tgl_jatuh_tempo'])) ?></td>
      <td><?= badge($r) ?></td>
      <td><?php if ($s === 'selesai'): ?><?= e(fmt_tgl($r['tgl_kembali'])) ?><div class="muted"><?= e(ucfirst($r['kondisi_kembali'])) ?><?= $r['denda'] > 0 ? ' · denda ' . e(rupiah($r['denda'])) : '' ?></div><?php else: ?>–<?php endif; ?></td>
      <td class="aksi">
        <?php if ($staff && $s === 'diajukan'): ?>
          <?= aksi_form((int)$r['id'], 'setujui', 'Setujui', 'btn-primary') ?>
          <?= aksi_form((int)$r['id'], 'tolak', 'Tolak', 'btn-danger', 'Tolak pengajuan ini?') ?>
        <?php endif; ?>
        <?php if ($staff && $s === 'disetujui'): ?>
          <?= aksi_form((int)$r['id'], 'serah', 'Serahkan alat', 'btn-primary') ?>
        <?php endif; ?>
        <?php if ($staff && $s === 'dipinjam'): ?>
          <a class="btn btn-sm btn-primary" href="peminjaman_kembali.php?id=<?= (int)$r['id'] ?>">Terima kembali</a>
        <?php endif; ?>
        <?php if ($s === 'diajukan' && ($milik || is_role('admin'))): ?>
          <a class="btn btn-sm" href="peminjaman_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
        <?php endif; ?>
        <?php if (($milik && in_array($s, ['diajukan', 'ditolak'], true)) || (is_role('admin') && $s !== 'dipinjam')): ?>
          <?= aksi_form((int)$r['id'], 'hapus', 'Hapus', 'btn-danger', 'Hapus data peminjaman ini?') ?>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table></div>
<?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
