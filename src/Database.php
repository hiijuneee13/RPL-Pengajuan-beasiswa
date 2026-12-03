<?php
declare(strict_types=1);

namespace App;

use PDO;

final class Database
{
    public static function connect(?string $path = null): PDO
    {
        $path ??= __DIR__ . '/../data/beasiswa.sqlite';
        if ($path === ':memory:') {
            $dsn = 'sqlite::memory:';
        } else {
            if (!is_dir(dirname($path))) {
                mkdir(dirname($path), 0775, true);
            }
            $dsn = 'sqlite:' . $path;
        }
        $pdo = new PDO($dsn);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        $pdo->exec('PRAGMA foreign_keys = ON');
        return $pdo;
    }

    public static function migrate(PDO $pdo): void
    {
        $pdo->exec((string) file_get_contents(__DIR__ . '/../database/schema.sql'));
    }
}
