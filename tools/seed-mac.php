<?php
/** Idempotent example area bootstrap. Existing data is never modified. */
require dirname(__DIR__) . '/common/config/bootstrap-mac.php';
try {
    $db = new PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASSWORD'), [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
    $count = (int)$db->query('SELECT COUNT(*) FROM kelompok')->fetchColumn();
    if ($count === 0) {
        $db->beginTransaction();
        $q = $db->prepare('SELECT id FROM daerah WHERE kode_daerah = ?');
        $q->execute(['D-001']);
        $daerahId = $q->fetchColumn();
        if (!$daerahId) {
            $db->prepare('INSERT INTO daerah (kode_daerah,nama_daerah) VALUES (?,?)')->execute(['D-001','DAERAH CONTOH']);
            $daerahId = $db->lastInsertId();
        }
        $q = $db->prepare('SELECT id FROM desa WHERE kode_desa = ?');
        $q->execute(['DS-001']);
        $desaId = $q->fetchColumn();
        if (!$desaId) {
            $db->prepare('INSERT INTO desa (daerah_id,kode_desa,nama_desa) VALUES (?,?,?)')->execute([$daerahId,'DS-001','DESA CONTOH']);
            $desaId = $db->lastInsertId();
        }
        $db->prepare('INSERT INTO kelompok (desa_id,kode_kelompok,nama_kelompok,nama_masjid) VALUES (?,?,?,?)')
            ->execute([$desaId,'KL-001','KELOMPOK CONTOH','MASJID CONTOH']);
        $db->commit();
        echo "Data wilayah contoh dibuat (fiktif).\n";
    } else {
        echo "Data kelompok sudah tersedia: tidak ada seed tambahan.\n";
    }
    foreach ($db->query('SELECT id,nama_kelompok FROM kelompok ORDER BY id LIMIT 10') as $row) {
        echo 'KELOMPOK ' . $row['id'] . ': ' . $row['nama_kelompok'] . PHP_EOL;
    }
} catch (Throwable $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    fwrite(STDERR, 'SEED GAGAL: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
