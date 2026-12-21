<?php
require __DIR__ . '/includes/init.php';
require_login();
$halaman = 'index';
$judul = 'Dasbor';
$u = user();
$staff = is_role('admin', 'laboran');
$today = date('Y-m-d');

$alat = $pdo->query("SELECT COUNT(*) AS jenis, COALESCE(SUM(stok_tersedia),0) AS tersedia FROM alat")->fetch();

if ($staff) {
    $c = $pdo->prepare("SELECT
        SUM(status='diajukan') AS menunggu,
        SUM(status='disetujui') AS siap,
        SUM(status='dipinjam') AS dipinjam,
        SUM(status='dipinjam' AND tgl_jatuh_tempo < ?) AS terlambat
        FROM peminjaman");
    $c->execute([$today]);
    $stat = $c->fetch();
    $perlu = $pdo->query("SELECT p.*, a.nama AS alat_nama, us.nama AS peminjam
        FROM peminjaman p JOIN alat a ON a.id = p.alat_id JOIN users us ON us.id = p.peminjam_id
        WHERE p.status IN ('diajukan','disetujui','dipinjam')
        ORDER BY FIELD(p.status,'diajukan','disetujui','dipinjam'), p.tgl_jatuh_tempo LIMIT 8")->fetchAll();
} else {
    $c = $pdo->prepare("SELECT
        SUM(status='diajukan') AS menunggu,
        SUM(status='disetujui') AS siap,
        SUM(status='dipinjam') AS dipinjam,
        SUM(status='dipinjam' AND tgl_jatuh_tempo < ?) AS terlambat
        FROM peminjaman WHERE peminjam_id = ?");
    $c->execute([$today, $u['id']]);
    $stat = $c->fetch();
    $q = $pdo->prepare("SELECT p.*, a.nama AS alat_nama, us.nama AS peminjam
        FROM peminjaman p JOIN alat a ON a.id = p.alat_id JOIN users us ON us.id = p.peminjam_id
        WHERE p.peminjam_id = ? AND p.status IN ('diajukan','disetujui','dipinjam')
        ORDER BY p.tgl_jatuh_tempo LIMIT 8");
    $q->execute([$u['id']]);
    $perlu = $q->fetchAll();
}
foreach (['menunggu', 'siap', 'dipinjam', 'terlambat'] as $k) $stat[$k] = (int)$stat[$k];

include __DIR__ . '/includes/header.php';
?>
<div class="stats">
  <div class="stat"><b><?= (int)$alat['jenis'] ?></b><span>Jenis alat terdaftar</span></div>
  <div class="stat"><b><?= (int)$alat['tersedia'] ?></b><span>Unit tersedia sekarang</span></div>
  <div class="stat <?= $stat['menunggu'] ? 'warn' : '' ?>"><b><?= $stat['menunggu'] ?></b><span><?= $staff ? 'Pengajuan menunggu verifikasi' : 'Pengajuan saya menunggu' ?></span></div>
  <div class="stat"><b><?= $stat['dipinjam'] ?></b><span><?= $staff ? 'Alat sedang dipinjam' : 'Sedang saya pinjam' ?></span></div>
  <div class="stat <?= $stat['terlambat'] ? 'bad' : '' ?>"><b><?= $stat['terlambat'] ?></b><span>Terlambat dikembalikan</span></div>
</div>

<div class="panel">
  <h2><?= $staff ? 'Perlu ditindaklanjuti' : 'Peminjaman aktif saya' ?></h2>
  <?php if (!$perlu): ?>
    <div class="empty">Belum ada peminjaman aktif. <a href="alat.php">Lihat alat yang tersedia</a>.</div>
  <?php else: ?>
  <div class="tablewrap"><table>
    <tr><?php if ($staff): ?><th>Peminjam</th><?php endif; ?><th>Alat</th><th class="num">Jumlah</th><th>Jatuh tempo</th><th>Status</th></tr>
    <?php foreach ($perlu as $p): ?>
      <tr>
        <?php if ($staff): ?><td><?= e($p['peminjam']) ?></td><?php endif; ?>
        <td><?= e($p['alat_nama']) ?></td>
        <td class="num"><?= (int)$p['jumlah'] ?></td>
        <td><?= e(fmt_tgl($p['tgl_jatuh_tempo'])) ?></td>
        <td><?= badge($p) ?></td>
      </tr>
    <?php endforeach; ?>
  </table></div>
  <p class="muted" style="margin:.75rem 0 0"><a href="peminjaman.php">Buka semua peminjaman</a></p>
  <?php endif; ?>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
