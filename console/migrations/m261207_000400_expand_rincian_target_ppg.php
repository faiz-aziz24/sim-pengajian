<?php

use common\services\PpgRincianTarget;
use yii\db\Migration;
use yii\db\Query;

class m261207_000400_expand_rincian_target_ppg extends Migration
{
    public function up()
    {
        $table = '{{mst_target_rincian_materi}}';
        if (!$this->db->getTableSchema($table, true)->getColumn('ayat_mulai')) {
            $dropCheck = stripos($this->db->getServerVersion(), 'mariadb') !== false ? 'DROP CONSTRAINT' : 'DROP CHECK';
            $this->execute(<<<SQL
ALTER TABLE $table
    $dropCheck ck_ppg_rincian_batas,
    MODIFY jenis ENUM('JUZ', 'SURAT', 'RINCIAN', 'TILAWATY', 'KUMPULAN_HADIS', 'KUTUBUS_SITTAH') NOT NULL,
    MODIFY nomor_mulai SMALLINT UNSIGNED NULL,
    MODIFY nomor_sampai SMALLINT UNSIGNED NULL,
    ADD surat_mulai TINYINT UNSIGNED NULL,
    ADD ayat_mulai SMALLINT UNSIGNED NULL,
    ADD surat_sampai TINYINT UNSIGNED NULL,
    ADD ayat_sampai SMALLINT UNSIGNED NULL,
    ADD jilid VARCHAR(30) NULL,
    ADD nama_kitab VARCHAR(150) NULL,
    ADD CONSTRAINT ck_ppg_rincian_isi CHECK (
        (
            jenis IN ('JUZ', 'SURAT', 'TILAWATY', 'KUMPULAN_HADIS', 'KUTUBUS_SITTAH')
            AND nomor_mulai IS NOT NULL AND nomor_sampai IS NOT NULL
            AND nomor_mulai >= 1 AND nomor_sampai >= nomor_mulai
            AND nomor_sampai <= CASE jenis WHEN 'JUZ' THEN 30 WHEN 'SURAT' THEN 114 ELSE 65535 END
        )
        OR (jenis = 'RINCIAN' AND nomor_mulai IS NULL AND nomor_sampai IS NULL
            AND keterangan IS NOT NULL AND CHAR_LENGTH(TRIM(keterangan)) > 0)
    ),
    ADD CONSTRAINT ck_ppg_rincian_ayat CHECK (
        (surat_mulai IS NULL AND surat_sampai IS NULL AND ayat_mulai IS NULL AND ayat_sampai IS NULL)
        OR (
            jenis IN ('JUZ', 'SURAT') AND ayat_mulai IS NOT NULL AND ayat_sampai IS NOT NULL
            AND ayat_mulai BETWEEN 1 AND 286 AND ayat_sampai BETWEEN 1 AND 286
            AND (
                (jenis = 'JUZ' AND surat_mulai IS NOT NULL AND surat_sampai IS NOT NULL
                    AND surat_mulai BETWEEN 1 AND 114 AND surat_sampai BETWEEN surat_mulai AND 114
                    AND (surat_sampai > surat_mulai OR ayat_sampai >= ayat_mulai))
                OR (jenis = 'SURAT' AND surat_mulai IS NULL AND surat_sampai IS NULL
                    AND (nomor_sampai > nomor_mulai OR ayat_sampai >= ayat_mulai))
            )
        )
    ),
    ADD CONSTRAINT ck_ppg_rincian_kitab CHECK (
        (jenis = 'TILAWATY' AND jilid IS NOT NULL AND CHAR_LENGTH(TRIM(jilid)) > 0 AND nama_kitab IS NULL)
        OR (jenis IN ('KUMPULAN_HADIS', 'KUTUBUS_SITTAH') AND nama_kitab IS NOT NULL
            AND CHAR_LENGTH(TRIM(nama_kitab)) > 0 AND jilid IS NULL)
        OR (jenis IN ('JUZ', 'SURAT', 'RINCIAN') AND jilid IS NULL AND nama_kitab IS NULL)
    )
SQL);
        }

        $this->alterColumn('{{ppg_butir_progres}}', 'uraian', $this->string(600)->notNull());
        $this->db->transaction(function () use ($table) {
            $bounds = array_fill_keys(['surat_mulai', 'ayat_mulai', 'surat_sampai', 'ayat_sampai'], null);
            $ranges = (new Query())->select(['jenis', 'nomor_mulai', 'nomor_sampai'])->distinct()->from($table)
                ->where(['jenis' => ['JUZ', 'SURAT'], 'ayat_mulai' => null])->all($this->db);
            foreach ($ranges as $range) {
                $values = array_intersect_key(PpgRincianTarget::withQuranBoundaries($range + $bounds), $bounds);
                $this->update($table, $values, $range + ['ayat_mulai' => null]);
            }
        });
    }

    public function down()
    {
        echo "Rincian target PPG dapat memuat batas ayat, jilid, dan halaman yang tidak didukung skema lama.\n";
        return false;
    }
}
