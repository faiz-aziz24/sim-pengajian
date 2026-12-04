<?php
/** Optional: create schema/user through DBA account; never drops existing objects. */
$host = getenv('SIM_DB_HOST') ?: '127.0.0.1';
$port = (int)(getenv('SIM_DB_PORT') ?: '3306');
$dbName = getenv('SIM_DB_NAME') ?: 'sim_pengajian';
$dbUser = getenv('SIM_DB_USER') ?: 'simpengajian';
$dbPass = getenv('SIM_DB_PASS');
$rootUser = getenv('SIM_DB_ADMIN_USER') ?: 'root';
$rootPass = getenv('SIM_DB_ADMIN_PASSWORD');
if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,63}$/D', $dbName)
    || !preg_match('/^[a-zA-Z_][a-zA-Z0-9_]{0,31}$/D', $dbUser)
    || !in_array($host, ['127.0.0.1', 'localhost'], true)
    || !$dbPass || $port < 1 || $port > 65535) {
    fwrite(STDERR, "Parameter database tidak valid. Provisioning hanya untuk MySQL lokal.\n");
    exit(1);
}
try {
    $pdo = new PDO("mysql:host={$host};port={$port};charset=utf8mb4", $rootUser, $rootPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 5,
    ]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . $dbName . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    // Existing accounts are deliberately NOT altered/reset.
    foreach (['localhost', '127.0.0.1'] as $clientHost) {
        $quotedUser = $pdo->quote($dbUser);
        $quotedHost = $pdo->quote($clientHost);
        $quotedPass = $pdo->quote($dbPass);
        $pdo->exec("CREATE USER IF NOT EXISTS {$quotedUser}@{$quotedHost} IDENTIFIED BY {$quotedPass}");
        $pdo->exec("GRANT ALL PRIVILEGES ON `{$dbName}`.* TO {$quotedUser}@{$quotedHost}");
    }
    echo "DATABASE DAN GRANT DIPERIKSA. User yang sudah ada tidak diganti password-nya.\n";
} catch (Throwable $e) {
    fwrite(STDERR, "PROVISIONING DATABASE GAGAL: {$e->getMessage()}\n");
    exit(1);
}
