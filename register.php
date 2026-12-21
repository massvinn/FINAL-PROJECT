<?php
require __DIR__ . '/includes/init.php';
if (user()) redirect('index.php');

$errors = [];
$d = ['nama' => '', 'email' => '', 'nim_nip' => '', 'no_hp' => '', 'role' => 'peminjam'];
$maxCoba = 5;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['nama', 'email', 'nim_nip', 'no_hp'] as $k) $d[$k] = trim($_POST[$k] ?? '');
    $d['role'] = $_POST['role'] ?? 'peminjam';
    $pw = $_POST['password'] ?? '';
    $pw2 = $_POST['password2'] ?? '';
    $sandi = $_POST['sandi'] ?? '';

    if (!in_array($d['role'], ['peminjam', 'laboran', 'admin'], true)) $errors[] = 'Role tidak valid.';
    if ($d['nama'] === '') $errors[] = 'Nama wajib diisi.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (strlen($pw) < 8) $errors[] = 'Password minimal 8 karakter.';
    if ($pw !== $pw2) $errors[] = 'Konfirmasi password tidak sama.';

    // Admin dan laboran wajib memasukkan sandi pendaftaran lebih dulu.
    if (!$errors && in_array($d['role'], ['admin', 'laboran'], true)) {
        if (($_SESSION['gagal_sandi'] ?? 0) >= $maxCoba) {
            $errors[] = 'Terlalu banyak percobaan sandi yang salah. Tutup browser lalu coba lagi nanti.';
        } elseif ($sandi === '' || !hash_equals($sandi_daftar[$d['role']], $sandi)) {
            $_SESSION['gagal_sandi'] = ($_SESSION['gagal_sandi'] ?? 0) + 1;
            $errors[] = 'Sandi pendaftaran ' . $d['role'] . ' salah.';
        }
    }
    if (!$errors) {
        $st = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $st->execute([$d['email']]);
        if ($st->fetch()) $errors[] = 'Email sudah terdaftar.';
    }
    if (!$errors) {
        $st = $pdo->prepare("SELECT id FROM roles WHERE nama = ?");
        $st->execute([$d['role']]);
        $roleId = $st->fetchColumn();
        $st = $pdo->prepare("INSERT INTO users (nama, email, nim_nip, no_hp, password_hash, role_id) VALUES (?,?,?,?,?,?)");
        $st->execute([$d['nama'], $d['email'], $d['nim_nip'] ?: null, $d['no_hp'] ?: null, password_hash($pw, PASSWORD_DEFAULT), $roleId]);
        unset($_SESSION['gagal_sandi']);
        flash('ok', 'Akun ' . $d['role'] . ' dibuat. Silakan masuk.');
        redirect('login.php');
    }
}
$perluSandi = in_array($d['role'], ['admin', 'laboran'], true);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Daftar · Peminjaman alat lab</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="auth">
  <form class="authbox" method="post">
    <h1>Buat akun</h1>
    <p class="sub">Daftar sebagai peminjam, laboran, atau admin.</p>
    <?php if ($errors): ?><div class="errors"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
    <?= csrf_field() ?>
    <div class="field">
      <label for="role">Daftar sebagai</label>
      <select id="role" name="role">
        <?php foreach (['peminjam' => 'Peminjam', 'laboran' => 'Laboran', 'admin' => 'Admin'] as $v => $l): ?>
          <option value="<?= $v ?>" <?= $d['role'] === $v ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="field" id="boxSandi" <?= $perluSandi ? '' : 'hidden' ?>>
      <label for="sandi">Sandi pendaftaran</label>
      <input type="password" id="sandi" name="sandi" autocomplete="off" <?= $perluSandi ? 'required' : '' ?>>
      <div class="hint">Wajib untuk admin dan laboran. Minta sandi ini ke admin lab.</div>
    </div>
    <div class="field"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?= e($d['nama']) ?>" required></div>
    <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($d['email']) ?>" required></div>
    <div class="field"><label for="nim_nip">NIM / NIP</label><input type="text" id="nim_nip" name="nim_nip" value="<?= e($d['nim_nip']) ?>"></div>
    <div class="field"><label for="no_hp">No. HP</label><input type="text" id="no_hp" name="no_hp" value="<?= e($d['no_hp']) ?>"></div>
    <div class="field"><label for="password">Password</label><input type="password" id="password" name="password" minlength="8" required><div class="hint">Minimal 8 karakter.</div></div>
    <div class="field"><label for="password2">Ulangi password</label><input type="password" id="password2" name="password2" minlength="8" required></div>
    <button class="btn btn-primary">Daftar</button>
    <p class="alt">Sudah punya akun? <a href="login.php">Masuk</a></p>
  </form>
</div>
<script>
  // Tampilkan kolom sandi hanya untuk admin/laboran. Pengecekan sebenarnya tetap di server.
  const role = document.getElementById('role');
  const box = document.getElementById('boxSandi');
  const sandi = document.getElementById('sandi');
  function atur() {
    const perlu = role.value === 'admin' || role.value === 'laboran';
    box.hidden = !perlu;
    sandi.required = perlu;
    if (!perlu) sandi.value = '';
  }
  role.addEventListener('change', atur);
  atur();
</script>
</body>
</html>
