<?php
require __DIR__ . '/includes/init.php';
require_login();
if ($_SERVER['REQUEST_METHOD'] !== 'POST') redirect('peminjaman.php');
csrf_check();

$u = user();
$id = (int)($_POST['id'] ?? 0);
$aksi = $_POST['aksi'] ?? '';

try {
    $pdo->beginTransaction();
    $st = $pdo->prepare("SELECT * FROM peminjaman WHERE id = ? FOR UPDATE");
    $st->execute([$id]);
    $p = $st->fetch();
    if (!$p) throw new RuntimeException('Data peminjaman tidak ditemukan.');
    $staff = is_role('admin', 'laboran');
    $milik = (int)$p['peminjam_id'] === (int)$u['id'];

    switch ($aksi) {
        case 'setujui':
        case 'tolak':
            if (!$staff) throw new RuntimeException('Hanya admin atau laboran yang bisa memverifikasi.');
            if ($p['status'] !== 'diajukan') throw new RuntimeException('Pengajuan ini sudah diproses.');
            $baru = $aksi === 'setujui' ? 'disetujui' : 'ditolak';
            $pdo->prepare("UPDATE peminjaman SET status = ?, petugas_id = ? WHERE id = ?")->execute([$baru, $u['id'], $id]);
            $pesan = $aksi === 'setujui' ? 'Pengajuan disetujui.' : 'Pengajuan ditolak.';
            break;

        case 'serah':
            if (!$staff) throw new RuntimeException('Hanya admin atau laboran yang bisa menyerahkan alat.');
            if ($p['status'] !== 'disetujui') throw new RuntimeException('Hanya pengajuan yang disetujui yang bisa diserahkan.');
            $a = $pdo->prepare("SELECT stok_tersedia FROM alat WHERE id = ? FOR UPDATE");
            $a->execute([$p['alat_id']]);
            $tersedia = (int)$a->fetchColumn();
            if ($tersedia < (int)$p['jumlah']) throw new RuntimeException("Stok tidak cukup. Tersedia $tersedia unit, diminta {$p['jumlah']}.");
            $pdo->prepare("UPDATE alat SET stok_tersedia = stok_tersedia - ? WHERE id = ?")->execute([$p['jumlah'], $p['alat_id']]);
            $pdo->prepare("UPDATE peminjaman SET status = 'dipinjam', petugas_id = ? WHERE id = ?")->execute([$u['id'], $id]);
            $pesan = 'Alat diserahkan. Stok berkurang.';
            break;

        case 'hapus':
            $boleh = ($milik && in_array($p['status'], ['diajukan', 'ditolak'], true))
                  || (is_role('admin') && $p['status'] !== 'dipinjam');
            if (!$boleh) throw new RuntimeException('Peminjaman ini tidak bisa dihapus.');
            $pdo->prepare("DELETE FROM peminjaman WHERE id = ?")->execute([$id]);
            $pesan = 'Data peminjaman dihapus.';
            break;

        default:
            throw new RuntimeException('Aksi tidak dikenal.');
    }
    $pdo->commit();
    flash('ok', $pesan);
} catch (RuntimeException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', $ex->getMessage());
} catch (PDOException $ex) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    flash('error', 'Terjadi kesalahan database. Coba lagi.');
}
redirect('peminjaman.php');
