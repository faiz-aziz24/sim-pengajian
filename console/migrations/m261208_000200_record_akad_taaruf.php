<?php

use yii\db\Migration;
use yii\db\Query;

class m261208_000200_record_akad_taaruf extends Migration
{
    private const STATUSES = "'REKOMENDASI', 'PENGAJUAN', 'PROSES_TAARUF', 'DISETUJUI', 'BATAL'";

    public function up()
    {
        if (!$this->db->getTableSchema('{{proses_taaruf}}', true)->getColumn('tanggal_akad')) {
            $statuses = self::STATUSES . ", 'MENIKAH'";
            $this->execute(<<<SQL
ALTER TABLE {{proses_taaruf}}
    MODIFY status_proses ENUM($statuses) DEFAULT 'REKOMENDASI',
    ADD tanggal_akad DATE NULL
SQL);
        }

        if (!$this->db->getTableSchema('{{riwayat_proses_taaruf}}', true)->getColumn('alasan_keputusan')) {
            $this->execute(<<<'SQL'
ALTER TABLE {{riwayat_proses_taaruf}}
    ADD pihak_pengambil_keputusan VARCHAR(20) NULL,
    ADD alasan_keputusan TEXT NULL
SQL);
        }

        $this->db->schema->refreshTableSchema('{{proses_taaruf}}');
        $this->db->schema->refreshTableSchema('{{riwayat_proses_taaruf}}');
        $this->execute(<<<'SQL'
UPDATE {{riwayat_proses_taaruf}} r
JOIN {{proses_taaruf}} p ON p.id = r.proses_id AND p.status_proses = r.status_ke
SET r.pihak_pengambil_keputusan = p.pihak_pengambil_keputusan, r.alasan_keputusan = p.alasan_keputusan
WHERE r.status_ke IN ('DISETUJUI', 'BATAL') AND r.alasan_keputusan IS NULL
SQL);
    }

    public function down()
    {
        $marriage = (new Query())->from('{{proses_taaruf}}')->where(['or',
            ['status_proses' => 'MENIKAH'], ['is not', 'tanggal_akad', null],
        ]);
        $decision = (new Query())->from('{{riwayat_proses_taaruf}}')->where(['or',
            ['is not', 'alasan_keputusan', null], ['is not', 'pihak_pengambil_keputusan', null],
        ]);
        if ($marriage->exists($this->db) || $decision->exists($this->db)) {
            echo "Data akad atau riwayat keputusan Ta’aruf sudah tercatat.\n";
            return false;
        }

        $this->dropColumn('{{riwayat_proses_taaruf}}', 'alasan_keputusan');
        $this->dropColumn('{{riwayat_proses_taaruf}}', 'pihak_pengambil_keputusan');
        $this->dropColumn('{{proses_taaruf}}', 'tanggal_akad');
        $this->alterColumn('{{proses_taaruf}}', 'status_proses', 'ENUM(' . self::STATUSES . ") DEFAULT 'REKOMENDASI'");
    }
}
