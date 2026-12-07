<?php

use yii\db\Migration;
use yii\db\Query;

class m261207_000500_create_capaian_mengaji extends Migration
{
    public function up()
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS {{capaian_mengaji_ayat}} (
    jamaah_id BIGINT NOT NULL,
    surat TINYINT UNSIGNED NOT NULL,
    ayat SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (jamaah_id, surat, ayat),
    CONSTRAINT fk_mengaji_ayat_jamaah FOREIGN KEY (jamaah_id) REFERENCES {{jamaah}} (id) ON DELETE CASCADE,
    CONSTRAINT ck_mengaji_ayat CHECK (surat BETWEEN 1 AND 114 AND ayat BETWEEN 1 AND 286)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS {{capaian_mengaji_buku}} (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT NOT NULL,
    jenis ENUM('tilawati', 'kumpulan-hadis', 'kutubus-sittah') NOT NULL,
    judul VARCHAR(150) NOT NULL,
    edisi VARCHAR(100) NOT NULL DEFAULT '',
    jumlah_halaman SMALLINT UNSIGNED NOT NULL,
    UNIQUE KEY uq_mengaji_buku_edisi (jamaah_id, jenis, judul, edisi),
    CONSTRAINT fk_mengaji_buku_jamaah FOREIGN KEY (jamaah_id) REFERENCES {{jamaah}} (id) ON DELETE CASCADE,
    CONSTRAINT ck_mengaji_buku_halaman CHECK (jumlah_halaman > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS {{capaian_mengaji_halaman}} (
    buku_id BIGINT UNSIGNED NOT NULL,
    halaman SMALLINT UNSIGNED NOT NULL,
    PRIMARY KEY (buku_id, halaman),
    CONSTRAINT fk_mengaji_halaman_buku FOREIGN KEY (buku_id) REFERENCES {{capaian_mengaji_buku}} (id) ON DELETE CASCADE,
    CONSTRAINT ck_mengaji_halaman CHECK (halaman > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
SQL);
    }

    public function down()
    {
        foreach (['capaian_mengaji_buku', 'capaian_mengaji_ayat'] as $table) {
            if ((new Query())->from($table)->exists($this->db)) {
                echo "Data capaian mengaji masih tersedia.\n";
                return false;
            }
        }
        $this->dropTable('{{capaian_mengaji_halaman}}');
        $this->dropTable('{{capaian_mengaji_buku}}');
        $this->dropTable('{{capaian_mengaji_ayat}}');
    }
}
