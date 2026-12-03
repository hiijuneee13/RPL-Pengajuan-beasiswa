<?php
// FITUR 2 (FR-03..FR-07): formulir, unggah berkas, validasi, simpan dengan status "Diajukan"
require __DIR__ . '/../src/bootstrap.php';

use App\Auth;
use App\PengajuanService;
use App\PengajuanValidator;
use App\ProgramRepository;

$user = Auth::require('mahasiswa');
$hari = date('Y-m-d');
$idProgram = (string) ($_GET['program'] ?? $_POST['id_program'] ?? '');

$programs = new ProgramRepository(db());
$program = $programs->cariById($idProgram);
if ($program === null || !$programs->isDibuka($program, $hari)) {
    Auth::flash('Program tidak tersedia atau pendaftaran sudah ditutup.', 'error');
    redirect('index.php');
}

$errors = [];
$old = ['ipk' => '', 'motivasi' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!Auth::csrfValid()) {
        $errors[] = 'Sesi form tidak valid, muat ulang halaman.';
    } else {
        $old = ['ipk' => (string) ($_POST['ipk'] ?? ''), 'motivasi' => (string) ($_POST['motivasi'] ?? '')];
        $hasil = (new PengajuanService(db(), UPLOAD_DIR))->kirim($user['id'], $idProgram, $_POST, $_FILES, $hari);
        if ($hasil['ok']) {
            Auth::flash('Pengajuan berhasil dikirim dengan status "Diajukan".');
            redirect('riwayat.php');
        }
        $errors = $hasil['errors'];
    }
}

$title = 'Formulir Pengajuan';
require __DIR__ . '/partials/header.php';
?>
<h1>Formulir Pengajuan</h1>
<div class="card">
    <h2><?= e($program['nama_program']) ?></h2>
    <p class="muted">Pendaftaran ditutup <?= e(tgl($program['tgl_tutup'])) ?></p>

    <?php if ($errors): ?>
        <div class="alert alert-error">
            <strong>Pengajuan belum bisa dikirim:</strong>
            <ul><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul>
        </div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data">
        <?= Auth::csrfField() ?>
        <input type="hidden" name="id_program" value="<?= e($idProgram) ?>">

        <label>NIM</label>
        <input type="text" value="<?= e($user['id']) ?> - <?= e($user['nama']) ?>" disabled>

        <label for="ipk">IPK terakhir</label>
        <input type="text" id="ipk" name="ipk" placeholder="contoh: 3,75" value="<?= e($old['ipk']) ?>" required>

        <label for="motivasi">Motivasi mengajukan beasiswa</label>
        <textarea id="motivasi" name="motivasi" required><?= e($old['motivasi']) ?></textarea>

        <?php foreach (PengajuanValidator::BERKAS_WAJIB as $key => $label): ?>
            <label for="<?= e($key) ?>"><?= e($label) ?> (PDF/JPG/PNG, maks. 2 MB)</label>
            <input type="file" id="<?= e($key) ?>" name="<?= e($key) ?>" accept=".pdf,.jpg,.jpeg,.png" required>
        <?php endforeach; ?>

        <p>
            <button class="btn" type="submit">Kirim Pengajuan</button>
            <a class="btn btn-abu" href="index.php">Batal</a>
        </p>
    </form>
</div>
<?php require __DIR__ . '/partials/footer.php'; ?>
