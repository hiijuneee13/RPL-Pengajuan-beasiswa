<?php
declare(strict_types=1);

// Autoloader sederhana: App\Foo -> src/Foo.php
spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

date_default_timezone_set('Asia/Jakarta');

const UPLOAD_DIR = __DIR__ . '/../storage/uploads';

/** Koneksi database (dibuat sekali). Tabel & data demo dibuat otomatis saat pertama kali jalan. */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $pdo = App\Database::connect();
        App\Database::migrate($pdo);
        App\Seeder::runIfEmpty($pdo);
    }
    return $pdo;
}

/** Escape output HTML. */
function e(?string $text): string
{
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function redirect(string $url): never
{
    header('Location: ' . $url);
    exit;
}

/** Format tanggal Y-m-d menjadi d/m/Y. */
function tgl(string $date): string
{
    $t = strtotime($date);
    return $t ? date('d/m/Y', $t) : $date;
}

/** Label status berwarna. */
function badge(string $status): string
{
    $class = strtolower(str_replace(' ', '-', $status));
    return '<span class="badge badge-' . e($class) . '">' . e($status) . '</span>';
}
