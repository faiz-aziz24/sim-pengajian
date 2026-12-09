<?php

use yii\db\Migration;

class m261209_000400_add_musyawarah_muda_mudi extends Migration
{
    public function up()
    {
        $this->alterColumn('musyawarah', 'jenis_musyawarah',
            "ENUM('RUTIN_BULANAN','RUTIN_PEKANAN','MUSYAWARAH_5_UNSUR','MUSYAWARAH_PPG','INSIDENTAL_PROGRAM','MUSYAWARAH_MUDA_MUDI') NOT NULL");
        $this->alterColumn('peserta_musyawarah', 'status_kehadiran',
            "ENUM('UNDANGAN','HADIR','IZIN','ALPA','SAKIT') DEFAULT 'UNDANGAN'");
        if (!$this->db->getTableSchema('peserta_musyawarah', true)->getColumn('offline_event_id')) {
            $this->addColumn('peserta_musyawarah', 'offline_event_id', 'VARCHAR(64) NULL UNIQUE');
        }
    }

    public function down()
    {
        echo "Riwayat Musyawarah Muda-Mudi dan presensinya memerlukan skema ini.\n";
        return false;
    }
}
