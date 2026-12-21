<?php
require __DIR__ . '/includes/init.php';
require_role(['admin']);
$halaman = 'users';

$id = (int)($_GET['id'] ?? 0);
$self = $id === (int)user()['id'];
$d = ['nama' => '', 'email' => '', 'nim_nip' => '', 'no_hp' => '', 'role_id' => 0, 'aktif' => 1];
if ($id) {
    $st = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $st->execute([$id]);
    $row = $st->fetch();
    if (!$row) { flash('error', 'Pengguna tidak ditemukan.'); redirect('users.php'); }
    $d = $row;
}
$judul = $id ? 'Ubah pengguna' : 'Tambah pengguna';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $d['nama'] = trim($_POST['nama'] ?? '');
    $d['email'] = trim($_POST['email'] ?? '');
    $d['nim_nip'] = trim($_POST['nim_nip'] ?? '');
    $d['no_hp'] = trim($_POST['no_hp'] ?? '');
    if (!$self) {
        $d['role_id'] = (int)($_POST['role_id'] ?? 0);
        $d['aktif'] = isset($_POST['aktif']) ? 1 : 0;
    }
    $pw = $_POST['password'] ?? '';

    if ($d['nama'] === '') $errors[] = 'Nama wajib diisi.';
    if (!filter_var($d['email'], FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if (!$d['role_id']) $errors[] = 'Pilih role.';
    if (!$id && strlen($pw) < 8) $errors[] = 'Password minimal 8 karakter.';
    if ($id && $pw !== '' && strlen($pw) < 8) $errors[] = 'Password baru minimal 8 karakter.';
    if (!$errors) {
        $st = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id <> ?");
        $st->execute([$d['email'], $id]);
        if ($st->fetch()) $errors[] = 'Email sudah dipakai pengguna lain.';
    }
    if (!$errors) {
        if ($id) {
            $sql = "UPDATE users SET nama=?, email=?, nim_nip=?, no_hp=?, role_id=?, aktif=?";
            $par = [$d['nama'], $d['email'], $d['nim_nip'] ?: null, $d['no_hp'] ?: null, $d['role_id'], $d['aktif']];
            if ($pw !== '') { $sql .= ", password_hash=?"; $par[] = password_hash($pw, PASSWORD_DEFAULT); }
            $sql .= " WHERE id=?"; $par[] = $id;
            $pdo->prepare($sql)->execute($par);
            if ($self) { $_SESSION['user']['nama'] = $d['nama']; $_SESSION['user']['email'] = $d['email']; }
            flash('ok', 'Data pengguna diperbarui.');
        } else {
            $pdo->prepare("INSERT INTO users (nama, email, nim_nip, no_hp, password_hash, role_id, aktif) VALUES (?,?,?,?,?,?,?)")
                ->execute([$d['nama'], $d['email'], $d['nim_nip'] ?: null, $d['no_hp'] ?: null, password_hash($pw, PASSWORD_DEFAULT), $d['role_id'], $d['aktif']]);
            flash('ok', 'Pengguna ditambahkan.');
        }
        redirect('users.php');
    }
}
$roles = $pdo->query("SELECT * FROM roles ORDER BY id")->fetchAll();
include __DIR__ . '/includes/header.php';
?>
<div class="panel">
<?php if ($errors): ?><div class="errors"><ul><?php foreach ($errors as $er): ?><li><?= e($er) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
<form method="post">
  <?= csrf_field() ?>
  <div class="field"><label for="nama">Nama lengkap</label><input type="text" id="nama" name="nama" value="<?= e($d['nama']) ?>" required></div>
  <div class="field"><label for="email">Email</label><input type="email" id="email" name="email" value="<?= e($d['email']) ?>" required></div>
  <div class="row2">
    <div class="field"><label for="nim">NIM / NIP</label><input type="text" id="nim" name="nim_nip" value="<?= e($d['nim_nip']) ?>"></div>
    <div class="field"><label for="hp">No. HP</label><input type="text" id="hp" name="no_hp" value="<?= e($d['no_hp']) ?>"></div>
  </div>
  <div class="field"><label for="role">Role</label>
    <select id="role" name="role_id" <?= $self ? 'disabled' : '' ?> required><option value="">Pilih…</option>
      <?php foreach ($roles as $r): ?><option value="<?= (int)$r['id'] ?>" <?= (int)$d['role_id'] === (int)$r['id'] ? 'selected' : '' ?>><?= e(ucfirst($r['nama'])) ?></option><?php endforeach; ?>
    </select>
    <?php if ($self): ?><div class="hint">Anda tidak bisa mengubah role atau status akun sendiri.</div><?php endif; ?></div>
  <div class="field"><label class="check"><input type="checkbox" name="aktif" value="1" <?= $d['aktif'] ? 'checked' : '' ?> <?= $self ? 'disabled' : '' ?>> Akun aktif</label></div>
  <div class="field"><label for="pw">Password<?= $id ? ' baru' : '' ?></label><input type="password" id="pw" name="password" minlength="8" autocomplete="new-password" <?= $id ? '' : 'required' ?>>
    <div class="hint"><?= $id ? 'Kosongkan jika tidak ingin mengganti.' : 'Minimal 8 karakter.' ?></div></div>
  <button class="btn btn-primary">Simpan pengguna</button>
  <a class="btn" href="users.php">Batal</a>
</form>
</div>
<?php include __DIR__ . '/includes/footer.php'; ?>
