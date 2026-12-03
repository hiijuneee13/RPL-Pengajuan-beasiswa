<?php
declare(strict_types=1);

namespace App;

use PDO;

/** FR-01 & FR-02: daftar program yang dibuka dan pemilihan program. */
final class ProgramRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    /** Program yang masa pendaftarannya masih dibuka pada tanggal $hari (Y-m-d). */
    public function daftarDibuka(string $hari): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM program_beasiswa WHERE tgl_buka <= :hari_a AND tgl_tutup >= :hari_b ORDER BY tgl_tutup'
        );
        $stmt->execute(['hari_a' => $hari, 'hari_b' => $hari]);
        return $stmt->fetchAll();
    }

    public function cariById(string $idProgram): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM program_beasiswa WHERE id_program = ?');
        $stmt->execute([$idProgram]);
        return $stmt->fetch() ?: null;
    }

    public function isDibuka(array $program, string $hari): bool
    {
        return $program['tgl_buka'] <= $hari && $program['tgl_tutup'] >= $hari;
    }
}
