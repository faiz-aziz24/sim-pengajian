<?php

use yii\db\Migration;

class m261208_000300_add_mubaligh_and_jamaah_speakers extends Migration
{
    public function up()
    {
        $this->alterColumn('{{operator_roles}}', 'role_type',
            "ENUM('SEKRETARIS','KURIKULUM','PRESENSI','KEUANGAN','PERNIKAHAN_TAARUF','KEMATIAN_SOSIAL','SUPERADMIN','KYAI','MUBALIGH') NOT NULL");
        if (!$this->db->getTableSchema('{{materi_jadwal_pengajian}}', true)->getColumn('pemateri_jamaah_id')) {
            $this->execute(<<<'SQL'
ALTER TABLE {{materi_jadwal_pengajian}}
    ADD pemateri_jamaah_id BIGINT NULL,
    ADD INDEX idx_materi_pemateri_jamaah (pemateri_jamaah_id, jadwal_id),
    ADD CONSTRAINT fk_materi_pemateri_jamaah FOREIGN KEY (pemateri_jamaah_id) REFERENCES {{jamaah}} (id) ON DELETE SET NULL
SQL);
            $this->db->schema->refreshTableSchema('{{materi_jadwal_pengajian}}');
        }
        $this->execute(<<<'SQL'
UPDATE {{materi_jadwal_pengajian}} m
JOIN {{penceramah}} p ON p.id = m.pemateri_id
SET m.pemateri_jamaah_id = p.jamaah_id
WHERE m.pemateri_jamaah_id IS NULL
SQL);
    }

    public function down()
    {
        echo "Peran Mubaligh dan penugasan pemateri langsung ke jamaah memerlukan skema ini.\n";
        return false;
    }
}
