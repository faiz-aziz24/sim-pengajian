<?php
require dirname(__DIR__) . '/common/config/bootstrap-mac.php';
try {
    $db = new PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $stmt = $db->prepare('SELECT COUNT(*) FROM jamaah WHERE username=?');
    $stmt->execute([getenv('SIM_BOOTSTRAP_USERNAME') ?: 'operator_admin']);
    echo ($stmt->fetchColumn() ? 'ADA' : 'BELUM') . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
