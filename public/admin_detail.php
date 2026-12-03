<?php
// FITUR 3 (FR-10, FR-11): admin memverifikasi berkas, status pengajuan diperbarui
require __DIR__ . '/../src/bootstrap.php';

use App\Auth;
use App\PengajuanService;
use App\VerifikasiService;

$admin = Auth::require('admin');
$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
$verifikasi = new VerifikasiService(db());

$pengajuan = $verifikasi->detail($id);
if ($pengajuan === null) {
    Auth::flash('Pengajuan tidak ditemukan.', 'error');
    redirect('admin.php');
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::csrfValid()) {
        $errors[] = 'Sesi form tidak valid, muat ulang halaman.';
    } else {
        $hasil = $verifikasi->verifikasi(
            $id, $admin['id'], (string) ($_POST['hasil'] ?? ''), (string) ($_POST['catatan'] ?? ''), date('Y-m-d')
        );
        if ($hasil['ok']) {
            Auth::flash('Hasil verifikasi tersimpan, status pengajuan diperbarui.');
            redirect('admin.php');
        }
        $errors = $hasil['errors'];
    }
}

$berkas = (new PengajuanService(db(), UPLOAD_DIR))->berkasPengajuan($id);

$title = 'Detail Pengajuan';
require __DIR__ . '/partials/header.php';
?>
<h1>Detail Pengajuan #<?= (int) $pengajuan['id_pengajuan'] ?></h1>
<div class="card">
    <table>
        <tr><th>Mahasiswa</th><td><?= e($pengajuan['nama']) ?> (<?= e($pengajuan['nim']) ?>)</td></tr>
        <tr><th>Prodi / Email</th><td><?= e($pengajuan['prodi']) ?> / <?= e($pengajuan['email']) ?></td></tr>
        <tr><th>Program</th><td><?= e($pengajuan['nama_program']) ?></td></tr>
        <tr><th>Tanggal</th><td><?= e(tgl($pengajuan['tgl_pengajuan'])) ?></td></tr>
        <tr><th>IPK</th><td><?= e(number_format((float) $pengajuan['ipk'], 2, ',', '.')) ?></td></tr>
        <tr><th>Motivasi</th><td><?= nl2br(e($pengajuan['motivasi'])) ?></td></tr>
        <tr><th>Status</th><td><?= badge($pengajuan['status']) ?></td></tr>
        <tr><th>Berkas</th><td>
            <?php foreach ($berkas as $b): ?>
                <a href="berkas.php?id=<?= (int) $b['id_berkas'] ?>" target="_blank"><?= e($b['jenis_berkas']) ?></a><br>
            <?php endforeach; ?>
        </td></tr>
    </table>
</div>

<?php if ($pengajuan['status'] === 'Diajukan'): ?>
<div class="card">
    <h2>Verifikasi Berkas</h2>
    <?php if ($errors): ?>
        <div class="alert alert-error"><ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
    <?php endif; ?>
    <form method="post">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">
        <label for="hasil">Hasil</label>
        <select id="hasil" name="hasil">
            <?php foreach (VerifikasiService::HASIL as $h): ?><option><?= e($h) ?></option><?php endforeach; ?>
        </select>
        <label for="catatan">Catatan (wajib jika Perlu Perbaikan)</label>
        <textarea id="catatan" name="catatan"></textarea>
        <p><button class="btn" type="submit">Simpan Verifikasi</button>
           <a class="btn btn-abu" href="admin.php">Kembali</a></p>
    </form>
</div>
<?php else: ?>
<div class="card">
    <h2>Hasil Verifikasi</h2>
    <p><?= badge($pengajuan['status']) ?> pada <?= e(tgl((string) $pengajuan['tgl_verifikasi'])) ?></p>
    <p>Catatan: <?= e($pengajuan['catatan'] ?: '-') ?></p>
    <a class="btn btn-abu" href="admin.php">Kembali</a>
</div>
<?php endif; ?>
<?php require __DIR__ . '/partials/footer.php'; ?>
