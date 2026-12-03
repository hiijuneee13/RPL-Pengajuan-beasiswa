<?php
// FITUR 3 (bagian mahasiswa, FR-12): status & riwayat pengajuan sendiri
require __DIR__ . '/../src/bootstrap.php';

use App\Auth;
use App\PengajuanService;

$user = Auth::require('mahasiswa');
$service = new PengajuanService(db(), UPLOAD_DIR);
$riwayat = $service->riwayat($user['id']);

$title = 'Riwayat Pengajuan';
require __DIR__ . '/partials/header.php';
?>
<h1>Riwayat Pengajuan</h1>
<?php if ($riwayat === []): ?>
    <div class="card">Anda belum pernah mengajukan beasiswa. <a href="index.php">Lihat program</a>.</div>
<?php else: ?>
<div class="table-scroll">
<table>
    <tr><th>No. Pengajuan</th><th>Program</th><th>Tanggal</th><th>Status</th><th>Catatan Admin</th><th>Berkas</th></tr>
    <?php foreach ($riwayat as $r): ?>
        <tr>
            <td>#<?= (int) $r['id_pengajuan'] ?></td>
            <td><?= e($r['nama_program']) ?></td>
            <td><?= e(tgl($r['tgl_pengajuan'])) ?></td>
            <td><?= badge($r['status']) ?></td>
            <td><?= e($r['catatan'] ?: '-') ?></td>
            <td>
                <?php foreach ($service->berkasPengajuan((int) $r['id_pengajuan']) as $b): ?>
                    <a href="berkas.php?id=<?= (int) $b['id_berkas'] ?>" target="_blank"><?= e($b['jenis_berkas']) ?></a><br>
                <?php endforeach; ?>
            </td>
        </tr>
    <?php endforeach; ?>
</table>
</div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
