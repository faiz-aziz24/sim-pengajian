<?php

use yii\db\Migration;
use yii\db\Query;

class m261207_000300_add_catatan_rapor_ppg extends Migration
{
    public function up()
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS ppg_catatan_rapor (
    anggota_id BIGINT UNSIGNED PRIMARY KEY,
    kelas_id BIGINT UNSIGNED NOT NULL,
    catatan TEXT NULL,
    nama_orang_tua VARCHAR(100) NULL,
    nama_ketua_ppg VARCHAR(100) NULL,
    revisi INT UNSIGNED NOT NULL,
    diperbarui_oleh BIGINT NOT NULL,
    diperbarui_at DATETIME NOT NULL,
    FOREIGN KEY (kelas_id, anggota_id) REFERENCES ppg_anggota_kelas(kelas_id, id),
    FOREIGN KEY (diperbarui_oleh) REFERENCES jamaah(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down()
    {
        if ((new Query())->from('ppg_catatan_rapor')->exists($this->db)) {
            echo "Tabel masih menyimpan catatan rapor PPG.\n";
            return false;
        }
        $this->dropTable('ppg_catatan_rapor');
    }
}
