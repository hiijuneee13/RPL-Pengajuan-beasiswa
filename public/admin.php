<?php
// FITUR 3 (bagian admin, FR-09): daftar pengajuan masuk + filter status
require __DIR__ . '/../src/bootstrap.php';

use App\Auth;
use App\VerifikasiService;

Auth::require('admin');
$status = $_GET['status'] ?? '';
$daftar = (new VerifikasiService(db()))->daftarMasuk($status);

$title = 'Pengajuan Masuk';
require __DIR__ . '/partials/header.php';
?>
<h1>Pengajuan Masuk</h1>
<p class="filter">
    Filter:
    <a href="admin.php">Semua</a>
    <?php foreach (VerifikasiService::STATUS as $s): ?>
        <a href="admin.php?status=<?= urlencode($s) ?>"><?= e($s) ?></a>
    <?php endforeach; ?>
</p>
<?php if ($daftar === []): ?>
    <div class="card">Tidak ada pengajuan.</div>
<?php else: ?>
<div class="table-scroll">
<table>
    <tr><th>No.</th><th>Mahasiswa</th><th>Program</th><th>Tanggal</th><th>Status</th><th></th></tr>
    <?php foreach ($daftar as $p): ?>
        <tr>
            <td>#<?= (int) $p['id_pengajuan'] ?></td>
            <td><?= e($p['nama']) ?><br><span class="muted"><?= e($p['nim']) ?></span></td>
            <td><?= e($p['nama_program']) ?></td>
            <td><?= e(tgl($p['tgl_pengajuan'])) ?></td>
            <td><?= badge($p['status']) ?></td>
            <td><a class="btn" href="admin_detail.php?id=<?= (int) $p['id_pengajuan'] ?>">Detail</a></td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
