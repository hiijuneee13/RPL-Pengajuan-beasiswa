<?php
declare(strict_types=1);

namespace App;

use PDO;
use Throwable;

/** FR-09, FR-10, FR-11: admin melihat pengajuan, memverifikasi, dan status diperbarui. */
final class VerifikasiService
{
    public const HASIL = ['Diverifikasi', 'Perlu Perbaikan'];
    public const STATUS = ['Diajukan', 'Diverifikasi', 'Perlu Perbaikan'];

    public function __construct(private PDO $pdo)
    {
    }

    /** FR-09: daftar pengajuan masuk, opsional difilter status. */
    public function daftarMasuk(?string $status = null): array
    {
        $sql = 'SELECT p.*, m.nama, pr.nama_program
                FROM pengajuan p
                JOIN mahasiswa m ON m.nim = p.nim
                JOIN program_beasiswa pr ON pr.id_program = p.id_program';
        $params = [];
        if ($status !== null && in_array($status, self::STATUS, true)) {
            $sql .= ' WHERE p.status = ?';
            $params[] = $status;
        }
        $stmt = $this->pdo->prepare($sql . ' ORDER BY p.id_pengajuan DESC');
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function detail(int $idPengajuan): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT p.*, m.nama, m.email, m.prodi, pr.nama_program, v.hasil, v.catatan, v.tgl_verifikasi
             FROM pengajuan p
             JOIN mahasiswa m ON m.nim = p.nim
             JOIN program_beasiswa pr ON pr.id_program = p.id_program
             LEFT JOIN verifikasi v ON v.id_pengajuan = p.id_pengajuan
             WHERE p.id_pengajuan = ?'
        );
        $stmt->execute([$idPengajuan]);
        return $stmt->fetch() ?: null;
    }

    /** FR-10 + FR-11: simpan hasil verifikasi dan perbarui status pengajuan. */
    public function verifikasi(int $idPengajuan, string $idAdmin, string $hasil, string $catatan, string $hari): array
    {
        $catatan = trim($catatan);
        $pengajuan = $this->detail($idPengajuan);

        if ($pengajuan === null) {
            return $this->gagal('Pengajuan tidak ditemukan.');
        }
        if (!in_array($hasil, self::HASIL, true)) {
            return $this->gagal('Hasil verifikasi tidak valid.');
        }
        if ($hasil === 'Perlu Perbaikan' && $catatan === '') {
            return $this->gagal('Catatan wajib diisi jika hasilnya Perlu Perbaikan.');
        }
        if ($pengajuan['status'] !== 'Diajukan') {
            return $this->gagal('Pengajuan ini sudah diverifikasi.');
        }

        $this->pdo->beginTransaction();
        try {
            $this->pdo->prepare(
                'INSERT INTO verifikasi (id_pengajuan, id_admin, hasil, catatan, tgl_verifikasi) VALUES (?, ?, ?, ?, ?)'
            )->execute([$idPengajuan, $idAdmin, $hasil, $catatan, $hari]);
            $this->pdo->prepare('UPDATE pengajuan SET status = ? WHERE id_pengajuan = ?')
                ->execute([$hasil, $idPengajuan]);
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            return $this->gagal('Verifikasi gagal disimpan, silakan coba lagi.');
        }
        return ['ok' => true, 'errors' => []];
    }

    private function gagal(string $pesan): array
    {
        return ['ok' => false, 'errors' => [$pesan]];
    }
}
