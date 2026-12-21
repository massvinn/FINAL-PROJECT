<?php
require __DIR__ . '/includes/init.php';
require_role(['admin']);
$halaman = 'users';
$judul = 'Pengguna';

$rows = $pdo->query("SELECT u.*, r.nama AS role FROM users u JOIN roles r ON r.id = u.role_id ORDER BY u.nama")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="toolbar"><span class="grow"></span><a class="btn btn-primary" href="user_form.php">Tambah pengguna</a></div>
<div class="panel" style="padding:0">
<div class="tablewrap"><table>
  <tr><th>Nama</th><th>Email</th><th>NIM / NIP</th><th>Role</th><th>Status</th><th></th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['nama']) ?></td>
      <td><?= e($r['email']) ?></td>
      <td><?= e($r['nim_nip'] ?: '–') ?></td>
      <td><?= e(ucfirst($r['role'])) ?></td>
      <td><span class="badge <?= $r['aktif'] ? 'k-baik' : 'k-rusak' ?>"><?= $r['aktif'] ? 'Aktif' : 'Nonaktif' ?></span></td>
      <td class="aksi">
        <a class="btn btn-sm" href="user_form.php?id=<?= (int)$r['id'] ?>">Ubah</a>
        <?php if ((int)$r['id'] !== (int)user()['id']): ?>
        <form class="inline" method="post" action="user_hapus.php" onsubmit="return confirm('Hapus pengguna ini?')">
          <?= csrf_field() ?><input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
          <button class="btn btn-sm btn-danger">Hapus</button>
        </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
</table></div>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
