<?php
$judul = $judul ?? 'Peminjaman alat lab';
$halaman = $halaman ?? '';
$u = user();
$menu = [
    ['index', 'index.php', 'Dasbor', ['admin', 'laboran', 'peminjam']],
    ['alat', 'alat.php', 'Alat laboratorium', ['admin', 'laboran', 'peminjam']],
    ['peminjaman', 'peminjaman.php', 'Peminjaman', ['admin', 'laboran', 'peminjam']],
    ['users', 'users.php', 'Pengguna', ['admin']],
];
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($judul) ?> · Peminjaman alat lab</title>
<link rel="stylesheet" href="assets/style.css">
</head>
<body>
<div class="shell">
  <aside class="side">
    <a class="brand" href="index.php">Peminjaman<br>alat lab</a>
    <nav>
      <?php foreach ($menu as [$key, $href, $label, $roles]): if (!in_array($u['role'], $roles, true)) continue; ?>
        <a href="<?= $href ?>" class="<?= $halaman === $key ? 'on' : '' ?>"><?= e($label) ?></a>
      <?php endforeach; ?>
    </nav>
    <div class="me">
      <strong><?= e($u['nama']) ?></strong>
      <span><?= e(ucfirst($u['role'])) ?></span>
      <a href="logout.php">Keluar</a>
    </div>
  </aside>
  <main class="main">
    <h1><?= e($judul) ?></h1>
    <?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
      <div class="flash f-<?= e($f['type']) ?>"><?= e($f['msg']) ?></div>
    <?php endif; ?>
