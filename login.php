<?php
require __DIR__ . '/includes/init.php';
if (user()) redirect('index.php');

$error = '';
$email = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $st = $pdo->prepare("SELECT u.*, r.nama AS role FROM users u JOIN roles r ON r.id = u.role_id WHERE u.email = ? LIMIT 1");
    $st->execute([$email]);
    $row = $st->fetch();

    if ($row && $row['aktif'] && password_verify($password, $row['password_hash'])) {
        session_regenerate_id(true);
        $_SESSION['user'] = ['id' => (int)$row['id'], 'nama' => $row['nama'], 'email' => $row['email'], 'role' => $row['role']];
        redirect('index.php');
    }
    // Pesan sama untuk email salah, password salah, atau akun nonaktif.
    $error = 'Email atau password salah, atau akun tidak aktif.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Masuk · Peminjaman alat lab</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="auth">
  <form class="authbox" method="post" autocomplete="on">
    <h1>Masuk</h1>
    <p class="sub">Pinjam dan kelola alat laboratorium.</p>
    <?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?><div class="flash f-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div><?php endif; ?>
    <?php if ($error): ?><div class="errors"><?= e($error) ?></div><?php endif; ?>
    <?= csrf_field() ?>
    <div class="field">
      <label for="email">Email</label>
      <input type="email" id="email" name="email" value="<?= e($email) ?>" required autofocus>
    </div>
    <div class="field">
      <label for="password">Password</label>
      <input type="password" id="password" name="password" required>
    </div>
    <button class="btn btn-primary">Masuk</button>
    <p class="alt">Belum punya akun? <a href="register.php">Daftar sebagai admin/laboran/peminjam</a></p>
  </form>
</div>
</body>
</html>
