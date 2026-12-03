<?php
/** @var string $title */
$navUser = App\Auth::user();
$flash = App\Auth::pullFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'Pengajuan Beasiswa') ?> - Pengajuan Beasiswa</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
<header class="top">
    <div class="wrap">
        <a class="brand" href="./">Pengajuan Beasiswa</a>
        <nav>
            <?php if ($navUser && $navUser['role'] === 'mahasiswa'): ?>
                <a href="index.php">Program</a>
                <a href="riwayat.php">Riwayat Pengajuan</a>
            <?php elseif ($navUser && $navUser['role'] === 'admin'): ?>
                <a href="admin.php">Pengajuan Masuk</a>
            <?php endif; ?>
            <?php if ($navUser): ?>
                <a href="logout.php">Keluar (<?= e($navUser['nama']) ?>)</a>
            <?php endif; ?>
        </nav>
    </div>
</header>
<main class="wrap">
<?php if ($flash): ?>
    <div class="alert alert-<?= e($flash['tipe']) ?>"><?= e($flash['pesan']) ?></div>
<?php endif; ?>
