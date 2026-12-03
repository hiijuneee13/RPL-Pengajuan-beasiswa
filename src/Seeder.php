<?php
declare(strict_types=1);

namespace App;

use PDO;

/** Data awal untuk dev/testing. Password semua akun demo: password123 */
final class Seeder
{
    public static function runIfEmpty(PDO $pdo): void
    {
        $jumlah = (int) $pdo->query('SELECT COUNT(*) FROM program_beasiswa')->fetchColumn();
        if ($jumlah === 0) {
            self::run($pdo);
        }
    }

    public static function run(PDO $pdo): void
    {
        $hash = password_hash('password123', PASSWORD_DEFAULT);

        $mhs = $pdo->prepare('INSERT INTO mahasiswa (nim, nama, email, prodi, password) VALUES (?, ?, ?, ?, ?)');
        $mhs->execute(['254107060012', 'Rizal Maulana Hakimullah', 'rizal@example.test', 'Sistem Informasi Bisnis', $hash]);
        $mhs->execute(['254107060013', 'Mahasiswa Demo', 'demo@example.test', 'Sistem Informasi Bisnis', $hash]);

        $adm = $pdo->prepare('INSERT INTO admin (id_admin, nama, email, password) VALUES (?, ?, ?, ?)');
        $adm->execute(['ADM01', 'Admin Kemahasiswaan', 'admin@example.test', $hash]);

        $prg = $pdo->prepare(
            'INSERT INTO program_beasiswa (id_program, nama_program, deskripsi, tgl_buka, tgl_tutup) VALUES (?, ?, ?, ?, ?)'
        );
        $prg->execute([
            'BSW-01', 'Beasiswa Prestasi Akademik',
            'Untuk mahasiswa dengan prestasi akademik baik. Dana pendidikan per semester.',
            date('Y-m-d', strtotime('-10 days')), date('Y-m-d', strtotime('+20 days')),
        ]);
        $prg->execute([
            'BSW-02', 'Beasiswa Kurang Mampu',
            'Bantuan biaya kuliah untuk mahasiswa dari keluarga kurang mampu.',
            date('Y-m-d', strtotime('-5 days')), date('Y-m-d', strtotime('+30 days')),
        ]);
        $prg->execute([
            'BSW-03', 'Beasiswa Riset Mahasiswa',
            'Pendanaan penelitian mahasiswa. Pendaftaran sudah ditutup.',
            date('Y-m-d', strtotime('-60 days')), date('Y-m-d', strtotime('-5 days')),
        ]);
    }
}
