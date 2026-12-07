<?php

use yii\db\Migration;

class m261207_000600_share_katalog_capaian_mengaji extends Migration
{
    public function up()
    {
        $pages = '{{capaian_mengaji_halaman}}';
        if (!$this->db->getTableSchema($pages, true)->getColumn('jamaah_id')) {
            $this->addColumn($pages, 'jamaah_id', $this->bigInteger());
        }
        if ($this->db->getTableSchema($pages, true)->getColumn('jamaah_id')->allowNull) {
            $this->execute(<<<'SQL'
UPDATE {{capaian_mengaji_halaman}} p
INNER JOIN {{capaian_mengaji_buku}} b ON b.id = p.buku_id
SET p.jamaah_id = b.jamaah_id
WHERE p.jamaah_id IS NULL
SQL);
            $this->execute(<<<'SQL'
ALTER TABLE {{capaian_mengaji_halaman}}
    MODIFY jamaah_id BIGINT NOT NULL,
    DROP PRIMARY KEY,
    ADD PRIMARY KEY (buku_id, jamaah_id, halaman),
    ADD KEY ix_mengaji_halaman_jamaah (jamaah_id, buku_id),
    ADD CONSTRAINT fk_mengaji_halaman_jamaah FOREIGN KEY (jamaah_id) REFERENCES {{jamaah}} (id) ON DELETE CASCADE
SQL);
        }

        if (!$this->db->getTableSchema('{{capaian_mengaji_buku}}', true)->getColumn('katalog_bersama')) {
            $this->execute(<<<'SQL'
ALTER TABLE {{capaian_mengaji_buku}}
    MODIFY jamaah_id BIGINT NULL,
    ADD katalog_bersama TINYINT GENERATED ALWAYS AS (CASE WHEN jamaah_id IS NULL THEN 1 ELSE NULL END) VIRTUAL,
    ADD UNIQUE KEY uq_mengaji_katalog_edisi (katalog_bersama, jenis, judul, edisi)
SQL);
        }
    }

    public function down()
    {
        echo "Katalog bersama dapat dipakai oleh beberapa jamaah dan tidak dapat dikembalikan ke skema pribadi.\n";
        return false;
    }
}
