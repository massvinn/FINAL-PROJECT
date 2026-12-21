<?php
// Jalankan SEKALI untuk membuat akun contoh, lalu HAPUS file ini.
require __DIR__ . '/includes/init.php';

$akun = [
    ['Admin Lab',    'admin@lab.test',    'Admin123!',    'admin'],
    ['Laboran',      'laboran@lab.test',  'Laboran123!',  'laboran'],
    ['Peminjam Uji', 'peminjam@lab.test', 'Peminjam123!', 'peminjam'],
];
$dibuat = [];
if ((int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn() === 0) {
    $ins = $pdo->prepare("INSERT INTO users (nama, email, password_hash, role_id) VALUES (?,?,?,(SELECT id FROM roles WHERE nama = ?))");
    foreach ($akun as [$nama, $email, $pw, $role]) {
        $ins->execute([$nama, $email, password_hash($pw, PASSWORD_DEFAULT), $role]);
        $dibuat[] = [$email, $pw, $role];
    }
}
?>
<!DOCTYPE html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Instalasi</title><link rel="stylesheet" href="assets/style.css"></head>
<body><div class="auth"><div class="authbox">
<h1>Instalasi</h1>
<?php if ($dibuat): ?>
  <p class="sub">Akun contoh dibuat:</p>
  <div class="tablewrap"><table><tr><th>Email</th><th>Password</th><th>Role</th></tr>
  <?php foreach ($dibuat as [$em, $pw, $ro]): ?><tr><td><?= e($em) ?></td><td><?= e($pw) ?></td><td><?= e($ro) ?></td></tr><?php endforeach; ?></table></div>
  <p class="muted">Hapus file <code>install.php</code> dan ganti password ini sebelum dipakai sungguhan.</p>
<?php else: ?>
  <p class="sub">Tabel pengguna sudah berisi data, jadi tidak ada akun yang dibuat. Hapus file <code>install.php</code>.</p>
<?php endif; ?>
<p class="alt"><a href="login.php">Ke halaman masuk</a></p>
</div></div></body></html>
