<?php
declare(strict_types=1);

// Test runner sederhana tanpa dependency: php tests/run.php
require __DIR__ . '/../src/bootstrap.php';

use App\Database;
use App\PengajuanService;
use App\PengajuanValidator;
use App\ProgramRepository;
use App\Seeder;
use App\VerifikasiService;

$lulus = 0;
$gagal = 0;

function test(string $nama, callable $fn): void
{
    global $lulus, $gagal;
    try {
        $fn();
        $lulus++;
        echo "[PASS] $nama\n";
    } catch (Throwable $e) {
        $gagal++;
        echo "[FAIL] $nama\n       " . $e->getMessage() . "\n";
    }
}

function assertTrue(bool $kondisi, string $pesan = 'Kondisi seharusnya true'): void
{
    if (!$kondisi) {
        throw new RuntimeException($pesan);
    }
}

function assertSame(mixed $harapan, mixed $hasil, string $pesan = ''): void
{
    if ($harapan !== $hasil) {
        throw new RuntimeException(
            ($pesan !== '' ? $pesan . ': ' : '') . 'harapan ' . var_export($harapan, true) . ', hasil ' . var_export($hasil, true)
        );
    }
}

function dbBaru(): PDO
{
    $pdo = Database::connect(':memory:');
    Database::migrate($pdo);
    Seeder::run($pdo);
    return $pdo;
}

function layanan(PDO $pdo): PengajuanService
{
    // mover palsu: tidak memindahkan file sungguhan
    return new PengajuanService($pdo, sys_get_temp_dir() . '/beasiswa_test', fn() => true);
}

function inputValid(): array
{
    return ['ipk' => '3,75', 'motivasi' => 'Saya membutuhkan dukungan biaya agar bisa fokus kuliah.'];
}

function berkasValid(): array
{
    $f = ['name' => 'dokumen.pdf', 'size' => 1000, 'error' => UPLOAD_ERR_OK, 'tmp_name' => '/tmp/x'];
    return ['transkrip' => $f, 'surat_aktif' => $f];
}

$hari = date('Y-m-d');
$nim = '254107060012';

// ---------- Fitur 1: daftar & pilih program ----------
test('TC-01 daftar program hanya menampilkan yang masih dibuka', function () use ($hari) {
    $daftar = (new ProgramRepository(dbBaru()))->daftarDibuka($hari);
    $ids = array_column($daftar, 'id_program');
    assertSame(2, count($daftar));
    assertTrue(!in_array('BSW-03', $ids, true), 'BSW-03 sudah ditutup, tidak boleh tampil');
});

test('TC-02 program yang sudah ditutup tidak bisa diajukan', function () use ($hari, $nim) {
    $hasil = layanan(dbBaru())->kirim($nim, 'BSW-03', inputValid(), berkasValid(), $hari);
    assertSame(false, $hasil['ok']);
});

// ---------- Fitur 2: kirim pengajuan + validasi ----------
test('TC-06 validasi: data dan berkas lengkap lolos', function () {
    assertSame([], PengajuanValidator::validate(inputValid(), berkasValid()));
});

test('TC-06 validasi: berkas wajib belum diunggah ditolak', function () {
    $berkas = berkasValid();
    $berkas['surat_aktif'] = ['name' => '', 'size' => 0, 'error' => UPLOAD_ERR_NO_FILE, 'tmp_name' => ''];
    $errors = PengajuanValidator::validate(inputValid(), $berkas);
    assertSame(1, count($errors));
    assertTrue(str_contains($errors[0], 'Surat Keterangan Aktif Kuliah'), 'pesan harus menyebut berkas yang kurang');
});

test('TC-06 validasi: format berkas selain PDF/JPG/PNG ditolak', function () {
    $berkas = berkasValid();
    $berkas['transkrip']['name'] = 'virus.exe';
    assertSame(1, count(PengajuanValidator::validate(inputValid(), $berkas)));
});

test('TC-06 validasi: ukuran berkas di atas 2 MB ditolak', function () {
    $berkas = berkasValid();
    $berkas['transkrip']['size'] = 3 * 1024 * 1024;
    assertSame(1, count(PengajuanValidator::validate(inputValid(), $berkas)));
});

test('TC-06 validasi: IPK di luar 0-4 ditolak', function () {
    $input = inputValid();
    $input['ipk'] = '4,5';
    assertSame(1, count(PengajuanValidator::validate($input, berkasValid())));
});

test('TC-07 pengajuan lengkap tersimpan dengan status Diajukan dan 2 berkas', function () use ($hari, $nim) {
    $pdo = dbBaru();
    $svc = layanan($pdo);
    $hasil = $svc->kirim($nim, 'BSW-01', inputValid(), berkasValid(), $hari);
    assertSame(true, $hasil['ok']);
    $riwayat = $svc->riwayat($nim);
    assertSame(1, count($riwayat));
    assertSame('Diajukan', $riwayat[0]['status']);
    assertSame(2, count($svc->berkasPengajuan((int) $hasil['id'])));
});

test('TC-05 pengajuan ganda ke program yang sama ditolak', function () use ($hari, $nim) {
    $svc = layanan(dbBaru());
    $svc->kirim($nim, 'BSW-01', inputValid(), berkasValid(), $hari);
    $kedua = $svc->kirim($nim, 'BSW-01', inputValid(), berkasValid(), $hari);
    assertSame(false, $kedua['ok']);
});

test('TC-06 pengajuan tidak lengkap tidak disimpan ke database', function () use ($hari, $nim) {
    $svc = layanan(dbBaru());
    $hasil = $svc->kirim($nim, 'BSW-01', inputValid(), [], $hari);
    assertSame(false, $hasil['ok']);
    assertSame(0, count($svc->riwayat($nim)));
});

// ---------- Fitur 3: verifikasi admin & status ----------
test('TC-10 verifikasi Diverifikasi memperbarui status pengajuan', function () use ($hari, $nim) {
    $pdo = dbBaru();
    $id = (int) layanan($pdo)->kirim($nim, 'BSW-01', inputValid(), berkasValid(), $hari)['id'];
    $hasil = (new VerifikasiService($pdo))->verifikasi($id, 'ADM01', 'Diverifikasi', '', $hari);
    assertSame(true, $hasil['ok']);
    assertSame('Diverifikasi', layanan($pdo)->riwayat($nim)[0]['status']);
});

test('TC-10 Perlu Perbaikan tanpa catatan ditolak', function () use ($hari, $nim) {
    $pdo = dbBaru();
    $id = (int) layanan($pdo)->kirim($nim, 'BSW-01', inputValid(), berkasValid(), $hari)['id'];
    $hasil = (new VerifikasiService($pdo))->verifikasi($id, 'ADM01', 'Perlu Perbaikan', '   ', $hari);
    assertSame(false, $hasil['ok']);
    assertSame('Diajukan', layanan($pdo)->riwayat($nim)[0]['status']);
});

test('TC-11 pengajuan yang sudah diverifikasi tidak bisa diverifikasi ulang', function () use ($hari, $nim) {
    $pdo = dbBaru();
    $id = (int) layanan($pdo)->kirim($nim, 'BSW-01', inputValid(), berkasValid(), $hari)['id'];
    $ver = new VerifikasiService($pdo);
    $ver->verifikasi($id, 'ADM01', 'Diverifikasi', '', $hari);
    assertSame(false, $ver->verifikasi($id, 'ADM01', 'Perlu Perbaikan', 'coba lagi', $hari)['ok']);
});

test('TC-09 admin bisa memfilter pengajuan berdasarkan status', function () use ($hari, $nim) {
    $pdo = dbBaru();
    $svc = layanan($pdo);
    $id1 = (int) $svc->kirim($nim, 'BSW-01', inputValid(), berkasValid(), $hari)['id'];
    $svc->kirim($nim, 'BSW-02', inputValid(), berkasValid(), $hari);
    $ver = new VerifikasiService($pdo);
    $ver->verifikasi($id1, 'ADM01', 'Diverifikasi', '', $hari);
    assertSame(2, count($ver->daftarMasuk()));
    assertSame(1, count($ver->daftarMasuk('Diajukan')));
    assertSame(1, count($ver->daftarMasuk('Diverifikasi')));
});

test('TC-12 riwayat hanya menampilkan pengajuan milik mahasiswa itu sendiri', function () use ($hari, $nim) {
    $svc = layanan(dbBaru());
    $svc->kirim($nim, 'BSW-01', inputValid(), berkasValid(), $hari);
    assertSame(1, count($svc->riwayat($nim)));
    assertSame(0, count($svc->riwayat('254107060013')));
});

echo "\nHasil: $lulus lulus, $gagal gagal\n";
exit($gagal > 0 ? 1 : 0);
