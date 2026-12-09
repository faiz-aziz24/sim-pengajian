<?php

use yii\db\Migration;

class m261209_000100_add_muda_mudi_treasury extends Migration
{
    private const ROLES = "'SEKRETARIS','KURIKULUM','BENDAHARA','PERNIKAHAN_TAARUF','KEMATIAN_SOSIAL','SUPERADMIN','KYAI','MUBALIGH_SETEMPAT','MUBALIGH_TUGASAN','PENEROBOS','KETUA_MUDA_MUDI','SEKRETARIS_MUDA_MUDI','BENDAHARA_MUDA_MUDI'";

    public function up()
    {
        $this->alterColumn('operator_roles', 'role_type', 'ENUM(' . self::ROLES . ",'KEUANGAN') NOT NULL");
        $this->update('operator_roles', ['role_type' => 'BENDAHARA'], ['role_type' => 'KEUANGAN']);
        $this->alterColumn('operator_roles', 'role_type', 'ENUM(' . self::ROLES . ') NOT NULL');

        foreach (['transaksi_infaq_jamaah', 'pengeluaran_infaq'] as $table) {
            if (!$this->db->getTableSchema($table, true)->getColumn('jenis_kas')) {
                $this->addColumn($table, 'jenis_kas', "ENUM('UMUM','MUDA_MUDI') NOT NULL DEFAULT 'UMUM'");
            }
        }

        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS alokasi_kas_muda_mudi (
    id BIGINT NOT NULL AUTO_INCREMENT,
    pos_infaq_id BIGINT NOT NULL,
    tingkat ENUM('KELOMPOK','DESA','DAERAH') NOT NULL,
    kelompok_id BIGINT NULL,
    desa_id BIGINT NULL,
    daerah_id BIGINT NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    catatan VARCHAR(255) NULL,
    referensi VARCHAR(40) NOT NULL,
    diserahkan_by_jamaah_id BIGINT NOT NULL,
    diserahkan_at DATETIME NOT NULL,
    diterima_by_jamaah_id BIGINT NULL,
    diterima_at DATETIME NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_alokasi_referensi (referensi),
    KEY idx_alokasi_saldo (pos_infaq_id, tingkat),
    CONSTRAINT fk_alokasi_pos FOREIGN KEY (pos_infaq_id) REFERENCES pos_infaq(id),
    CONSTRAINT fk_alokasi_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok(id),
    CONSTRAINT fk_alokasi_desa FOREIGN KEY (desa_id) REFERENCES desa(id),
    CONSTRAINT fk_alokasi_daerah FOREIGN KEY (daerah_id) REFERENCES daerah(id),
    CONSTRAINT fk_alokasi_pengirim FOREIGN KEY (diserahkan_by_jamaah_id) REFERENCES jamaah(id),
    CONSTRAINT fk_alokasi_penerima FOREIGN KEY (diterima_by_jamaah_id) REFERENCES jamaah(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    }

    public function down()
    {
        echo "Riwayat kas dan penugasan Muda-Mudi memerlukan skema ini.\n";
        return false;
    }
}
