<?php
declare(strict_types=1);

namespace App;

use PDO;

/** Login sederhana berbasis session (modul login aslinya terpisah; ini hanya pengganti untuk demo). */
final class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }

    public static function attempt(PDO $pdo, string $id, string $password): bool
    {
        self::start();
        $cari = [
            ['SELECT nim AS id, nama, password FROM mahasiswa WHERE nim = ?', 'mahasiswa'],
            ['SELECT id_admin AS id, nama, password FROM admin WHERE id_admin = ?', 'admin'],
        ];
        foreach ($cari as [$sql, $role]) {
            $stmt = $pdo->prepare($sql);
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if ($row && password_verify($password, $row['password'])) {
                session_regenerate_id(true);
                $_SESSION['user'] = ['id' => $row['id'], 'nama' => $row['nama'], 'role' => $role];
                return true;
            }
        }
        return false;
    }

    public static function user(): ?array
    {
        self::start();
        return $_SESSION['user'] ?? null;
    }

    /** Wajib login dengan role tertentu, kalau tidak diarahkan ke halaman login. */
    public static function require(string $role): array
    {
        $user = self::user();
        if ($user === null) {
            redirect('login.php');
        }
        if ($user['role'] !== $role) {
            redirect($user['role'] === 'admin' ? 'admin.php' : 'index.php');
        }
        return $user;
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        session_destroy();
    }

    public static function flash(string $pesan, string $tipe = 'success'): void
    {
        self::start();
        $_SESSION['flash'] = ['pesan' => $pesan, 'tipe' => $tipe];
    }

    public static function pullFlash(): ?array
    {
        self::start();
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return $flash;
    }

    public static function csrfField(): string
    {
        self::start();
        $_SESSION['csrf'] ??= bin2hex(random_bytes(16));
        return '<input type="hidden" name="csrf" value="' . e($_SESSION['csrf']) . '">';
    }

    public static function csrfValid(): bool
    {
        self::start();
        return isset($_SESSION['csrf'], $_POST['csrf']) && hash_equals($_SESSION['csrf'], (string) $_POST['csrf']);
    }
}
