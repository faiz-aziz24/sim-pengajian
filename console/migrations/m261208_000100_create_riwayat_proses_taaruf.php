<?php

use yii\db\Migration;
use yii\db\Query;

class m261208_000100_create_riwayat_proses_taaruf extends Migration
{
    public function up()
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS {{riwayat_proses_taaruf}} (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    proses_id BIGINT NOT NULL,
    aktor_jamaah_id BIGINT NULL,
    status_dari VARCHAR(20) NULL,
    status_ke VARCHAR(20) NOT NULL,
    catatan TEXT NULL,
    dicatat_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_riwayat_taaruf_proses (proses_id, id),
    CONSTRAINT fk_riwayat_taaruf_proses FOREIGN KEY (proses_id) REFERENCES {{proses_taaruf}} (id) ON DELETE CASCADE,
    CONSTRAINT fk_riwayat_taaruf_aktor FOREIGN KEY (aktor_jamaah_id) REFERENCES {{jamaah}} (id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    }

    public function down()
    {
        if ((new Query())->from('riwayat_proses_taaruf')->exists($this->db)) {
            echo "Riwayat proses Ta’aruf masih berisi data.\n";
            return false;
        }
        $this->dropTable('{{riwayat_proses_taaruf}}');
    }
}
