<?php

use yii\db\Migration;
use yii\db\Query;

class m261204_000300_create_materi_jadwal_pengajian extends Migration
{
    public function up()
    {
        if ($this->db->getTableSchema('materi_jadwal_pengajian', true) === null) {
            $this->createTable('materi_jadwal_pengajian', [
                'id' => $this->bigPrimaryKey(),
                'jadwal_id' => $this->bigInteger()->notNull(),
                'urutan' => $this->integer()->notNull(),
                'jenis' => $this->string(16)->notNull(),
                'judul' => $this->text()->null(),
                'surat' => $this->string(120)->null(),
                'ayat' => $this->string(100)->null(),
                'pemateri_id' => $this->bigInteger()->null(),
                'INDEX idx_materi_jadwal_urutan (jadwal_id, urutan)',
                'CONSTRAINT fk_materi_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal_pengajian(id) ON DELETE CASCADE',
                'CONSTRAINT fk_materi_pemateri FOREIGN KEY (pemateri_id) REFERENCES penceramah(id) ON DELETE SET NULL',
            ], 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
        }

        $legacyColumns = [
            'ALQURAN' => ['NULL', 'j.surat_alquran', 'j.ayat_alquran', 'j.pemateri_alquran_id'],
            'HADIS' => ['j.materi_hadis', 'NULL', 'NULL', 'j.pemateri_hadis_id'],
            'CERAMAH' => ['j.materi_ceramah', 'NULL', 'NULL', 'j.penceramah_id'],
        ];
        $position = 0;
        foreach ($legacyColumns as $kind => [$title, $surah, $verses, $speaker]) {
            $this->execute("INSERT INTO {{materi_jadwal_pengajian}} (jadwal_id, urutan, jenis, judul, surat, ayat, pemateri_id)
                SELECT j.id, :urut, :jenis, $title, $surah, $verses, $speaker
                FROM {{jadwal_pengajian}} j
                LEFT JOIN {{materi_jadwal_pengajian}} m ON m.jadwal_id = j.id AND m.urutan = :posisi
                WHERE ($title IS NOT NULL OR $surah IS NOT NULL OR $verses IS NOT NULL OR $speaker IS NOT NULL)
                  AND m.id IS NULL", [
                ':urut' => ++$position,
                ':jenis' => $kind,
                ':posisi' => $position,
            ]);
        }
    }

    public function down()
    {
        if ($this->db->getTableSchema('materi_jadwal_pengajian', true) === null) {
            return;
        }
        if ((new Query())->from('materi_jadwal_pengajian')->exists($this->db)) {
            echo "Masih ada sesi materi yang tersimpan.\n";
            return false;
        }
        $this->dropTable('materi_jadwal_pengajian');
    }
}
