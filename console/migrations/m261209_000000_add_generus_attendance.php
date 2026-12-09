<?php

use yii\db\Migration;

class m261209_000000_add_generus_attendance extends Migration
{
    private const ROLES = "'SEKRETARIS','KURIKULUM','KEUANGAN','PERNIKAHAN_TAARUF','KEMATIAN_SOSIAL','SUPERADMIN','KYAI','MUBALIGH_SETEMPAT','MUBALIGH_TUGASAN','PENEROBOS','KETUA_MUDA_MUDI'";

    public function up()
    {
        $this->alterColumn('operator_roles', 'role_type', "ENUM(" . self::ROLES . ",'PRESENSI') NOT NULL");
        $this->update('operator_roles', ['role_type'=>'PENEROBOS'], ['role_type'=>'PRESENSI']);
        $this->alterColumn('operator_roles', 'role_type', 'ENUM(' . self::ROLES . ') NOT NULL');

        if (!$this->db->getTableSchema('jadwal_pengajian', true)->getColumn('jenis_agenda')) {
            $this->addColumn('jadwal_pengajian', 'jenis_agenda', "ENUM('UMUM','GENERUS') NOT NULL DEFAULT 'UMUM'");
        }
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS peserta_pengajian_generus (
    jadwal_id BIGINT NOT NULL,
    jamaah_id BIGINT NOT NULL,
    kelas_ppg_id BIGINT UNSIGNED NOT NULL,
    periode_ppg_id BIGINT UNSIGNED NOT NULL,
    jenjang_nama VARCHAR(80) NOT NULL,
    PRIMARY KEY (jadwal_id, jamaah_id),
    CONSTRAINT fk_generus_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal_pengajian(id) ON DELETE CASCADE,
    CONSTRAINT fk_generus_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
    }

    public function down()
    {
        echo "Agenda Generus dan daftar peserta PPG memerlukan skema ini.\n";
        return false;
    }
}
