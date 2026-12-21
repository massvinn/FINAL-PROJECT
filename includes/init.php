<?php
// Konfigurasi dan fungsi bantu. Ubah nilai $cfg jika MySQL Anda memakai password.
date_default_timezone_set('Asia/Jakarta');
session_start();

$cfg = ['host' => 'localhost', 'db' => 'peminjaman_lab', 'user' => 'root', 'pass' => ''];

// Sandi untuk mendaftar sebagai admin/laboran lewat register.php. GANTI sebelum dipakai sungguhan.
$sandi_daftar = ['admin' => 'AdminLab#2026', 'laboran' => 'LaboranLab#2026'];

try {
    $pdo = new PDO(
        "mysql:host={$cfg['host']};dbname={$cfg['db']};charset=utf8mb4",
        $cfg['user'], $cfg['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $ex) {
    die('Koneksi database gagal. Pastikan MySQL di XAMPP aktif dan database "peminjaman_lab" sudah di-import (database.sql).');
}

const STATUS_LABEL = [
    'diajukan'  => 'Menunggu verifikasi',
    'disetujui' => 'Disetujui',
    'ditolak'   => 'Ditolak',
    'dipinjam'  => 'Sedang dipinjam',
    'selesai'   => 'Selesai',
];

function e($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function redirect(string $url): void { header("Location: $url"); exit; }
function flash(string $type, string $msg): void { $_SESSION['flash'] = ['type' => $type, 'msg' => $msg]; }

function csrf_field(): string {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return '<input type="hidden" name="csrf" value="' . $_SESSION['csrf'] . '">';
}
function csrf_check(): void {
    if (!isset($_POST['csrf'], $_SESSION['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        http_response_code(419);
        die('Sesi formulir tidak valid. Kembali dan muat ulang halaman.');
    }
}

function user(): ?array { return $_SESSION['user'] ?? null; }
function is_role(string ...$roles): bool { return user() && in_array(user()['role'], $roles, true); }
function require_login(): void { if (!user()) redirect('login.php'); }
function require_role(array $roles): void {
    require_login();
    if (!in_array(user()['role'], $roles, true)) {
        http_response_code(403);
        die('Anda tidak punya akses ke halaman ini.');
    }
}

function fmt_tgl(?string $d): string {
    if (!$d) return '–';
    $b = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
    $t = strtotime($d);
    return date('j', $t) . ' ' . $b[(int)date('n', $t) - 1] . ' ' . date('Y', $t);
}
function rupiah($n): string { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

function badge(array $p): string {
    $s = $p['status'];
    $html = '<span class="badge b-' . e($s) . '">' . e(STATUS_LABEL[$s] ?? $s) . '</span>';
    if ($s === 'dipinjam' && $p['tgl_jatuh_tempo'] < date('Y-m-d')) {
        $html .= ' <span class="badge b-terlambat">Terlambat</span>';
    }
    return $html;
}

function aksi_form(int $id, string $aksi, string $label, string $class = '', ?string $confirm = null): string {
    $on = $confirm ? ' onsubmit="return confirm(\'' . e($confirm) . '\')"' : '';
    return '<form method="post" action="peminjaman_aksi.php" class="inline"' . $on . '>'
        . csrf_field()
        . '<input type="hidden" name="id" value="' . $id . '">'
        . '<input type="hidden" name="aksi" value="' . e($aksi) . '">'
        . '<button class="btn btn-sm ' . $class . '">' . e($label) . '</button></form>';
}
