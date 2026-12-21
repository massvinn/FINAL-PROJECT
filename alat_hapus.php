<?php
require __DIR__ . '/includes/init.php';
require_role(['admin', 'laboran']);
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('alat.php');
csrf_check();

$id = (int)($_POST['id'] ?? 0);
try {
    $st = $pdo->prepare("DELETE FROM alat WHERE id = ?");
    $st->execute([$id]);
    flash('ok', $st->rowCount() ? 'Alat dihapus.' : 'Alat tidak ditemukan.');
} catch (PDOException $ex) {
    flash('error', 'Alat tidak bisa dihapus karena sudah punya riwayat peminjaman. Ubah kondisinya menjadi "rusak berat" bila tidak dipakai lagi.');
}
redirect('alat.php');
