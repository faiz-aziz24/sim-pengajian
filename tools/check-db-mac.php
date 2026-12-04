<?php
// Read-only connection check; no tables/data modified.
require dirname(__DIR__) . '/common/config/bootstrap-mac.php';
try {
    $pdo = new PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'), [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_TIMEOUT => 5,
    ]);
    $version = $pdo->query('SELECT VERSION()')->fetchColumn();
    echo 'KONEKSI DATABASE BERHASIL (' . $version . ')' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'KONEKSI DATABASE GAGAL: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
