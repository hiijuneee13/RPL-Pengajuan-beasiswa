<?php
// FITUR 1 (FR-01, FR-02): daftar program yang dibuka & pilih program
require __DIR__ . '/../src/bootstrap.php';

use App\Auth;
use App\PengajuanService;
use App\ProgramRepository;

$user = Auth::user();
if ($user === null) {
    redirect('login.php');
}
if ($user['role'] === 'admin') {
    redirect('admin.php');
}

$programs = (new ProgramRepository(db()))->daftarDibuka(date('Y-m-d'));
$service = new PengajuanService(db(), UPLOAD_DIR);

$title = 'Program Beasiswa';
require __DIR__ . '/partials/header.php';
?>
<h1>Program Beasiswa yang Dibuka</h1>
<?php if ($programs === []): ?>
    <div class="card">Belum ada program beasiswa yang dibuka.</div>
<?php endif; ?>
<?php foreach ($programs as $p): ?>
    <div class="card">
        <h2><?= e($p['nama_program']) ?></h2>
        <p><?= e($p['deskripsi']) ?></p>
        <p class="muted">Pendaftaran: <?= e(tgl($p['tgl_buka'])) ?> s.d. <?= e(tgl($p['tgl_tutup'])) ?></p>
        <?php if ($service->sudahMengajukan($user['id'], $p['id_program'])): ?>
            <span class="btn off">Sudah diajukan</span>
            <a class="btn btn-abu" href="riwayat.php">Lihat status</a>
        <?php else: ?>
            <a class="btn" href="ajukan.php?program=<?= urlencode($p['id_program']) ?>">Pilih &amp; Ajukan</a>
        <?php endif; ?>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
