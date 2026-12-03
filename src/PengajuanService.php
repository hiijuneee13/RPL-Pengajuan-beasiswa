<?php
declare(strict_types=1);

namespace App;

use PDO;
use RuntimeException;
use Throwable;

/** FR-03..FR-07 (kirim pengajuan) dan FR-12 (riwayat/status mahasiswa). */
final class PengajuanService
{
    /** @var callable */
    private $mover;

    /** $mover boleh diganti (mis. saat unit test) agar tidak butuh upload sungguhan. */
    public function __construct(private PDO $pdo, private string $uploadDir, ?callable $mover = null)
    {
        $this->mover = $mover ?? 'move_uploaded_file';
    }

    /** @return array{ok: bool, errors: string[], id: ?int} */
    public function kirim(string $nim, string $idProgram, array $input, array $files, string $hari): array
    {
        $programs = new ProgramRepository($this->pdo);
        $program = $programs->cariById($idProgram);
        if ($program === null || !$programs->isDibuka($program, $hari)) {
            return $this->gagal('Program beasiswa tidak tersedia atau pendaftaran sudah ditutup.');
        }
        if ($this->sudahMengajukan($nim, $idProgram)) {
            return $this->gagal('Anda sudah mengajukan program beasiswa ini.');
        }

        $errors = PengajuanValidator::validate($input, $files);
        if ($errors !== []) {
            return ['ok' => false, 'errors' => $errors, 'id' => null];
        }

        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0775, true);
        }

        $tersimpan = [];
        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'INSERT INTO pengajuan (nim, id_program, tgl_pengajuan, ipk, motivasi, status)
                 VALUES (?, ?, ?, ?, ?, ?)'
            )->execute([
                $nim,
                $idProgram,
                $hari,
                (float) str_replace(',', '.', trim((string) $input['ipk'])),
                trim((string) $input['motivasi']),
                'Diajukan',
            ]);
            $id = (int) $this->pdo->lastInsertId();

            $insertBerkas = $this->pdo->prepare(
                'INSERT INTO berkas (id_pengajuan, jenis_berkas, path_file) VALUES (?, ?, ?)'
            );
            foreach (PengajuanValidator::BERKAS_WAJIB as $key => $label) {
                $ext = strtolower(pathinfo((string) $files[$key]['name'], PATHINFO_EXTENSION));
                $nama = sprintf('%d_%s_%s.%s', $id, $key, bin2hex(random_bytes(4)), $ext);
                $tujuan = rtrim($this->uploadDir, '/') . '/' . $nama;
                if (!($this->mover)($files[$key]['tmp_name'], $tujuan)) {
                    throw new RuntimeException('Gagal menyimpan berkas.');
                }
                $tersimpan[] = $tujuan;
                $insertBerkas->execute([$id, $label, $nama]);
            }

            $this->pdo->commit();
            return ['ok' => true, 'errors' => [], 'id' => $id];
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            foreach ($tersimpan as $path) {
                @unlink($path);
            }
            return $this->gagal('Pengajuan gagal disimpan, silakan coba lagi.');
        }
    }

    public function sudahMengajukan(string $nim, string $idProgram): bool
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM pengajuan WHERE nim = ? AND id_program = ?');
        $stmt->execute([$nim, $idProgram]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /** FR-12: riwayat pengajuan milik satu mahasiswa. */
    public function riwayat(string $nim): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, pr.nama_program, v.hasil, v.catatan
             FROM pengajuan p
             JOIN program_beasiswa pr ON pr.id_program = p.id_program
             LEFT JOIN verifikasi v ON v.id_pengajuan = p.id_pengajuan
             WHERE p.nim = ?
             ORDER BY p.id_pengajuan DESC'
        );
        $stmt->execute([$nim]);
        return $stmt->fetchAll();
    }

    public function berkasPengajuan(int $idPengajuan): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM berkas WHERE id_pengajuan = ? ORDER BY id_berkas');
        $stmt->execute([$idPengajuan]);
        return $stmt->fetchAll();
    }

    /** Berkas beserta NIM pemiliknya (untuk cek hak akses saat unduh). */
    public function cariBerkas(int $idBerkas): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT b.*, p.nim FROM berkas b JOIN pengajuan p ON p.id_pengajuan = b.id_pengajuan WHERE b.id_berkas = ?'
        );
        $stmt->execute([$idBerkas]);
        return $stmt->fetch() ?: null;
    }

    private function gagal(string $pesan): array
    {
        return ['ok' => false, 'errors' => [$pesan], 'id' => null];
    }
}
