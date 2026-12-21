<?php
require __DIR__ . '/includes/init.php';
require_role(['admin']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('users.php');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
if ($id === (int)user()['id']) {
    flash('error', 'Anda tidak bisa menghapus akun sendiri.');
    redirect('users.php');
}
try {
    $st = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $st->execute([$id]);
    flash('ok', $st->rowCount() ? 'Pengguna dihapus.' : 'Pengguna tidak ditemukan.');
} catch (PDOException $ex) {
    flash('error', 'Pengguna tidak bisa dihapus karena punya riwayat peminjaman. Nonaktifkan akunnya saja.');
}
redirect('users.php');
