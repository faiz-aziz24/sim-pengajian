<?php

use yii\db\Migration;

class m261208_000500_add_program_infaq_and_session_receipts extends Migration
{
    public function up()
    {
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS ir_jamaah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT NOT NULL,
    berlaku DATE NOT NULL,
    golongan TINYINT UNSIGNED NOT NULL,
    kategori VARCHAR(12) NOT NULL,
    nominal BIGINT UNSIGNED NOT NULL DEFAULT 0,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_ir_riwayat (jamaah_id, berlaku, id),
    FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS program_infaq (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(150) NOT NULL,
    pos_infaq_id BIGINT NOT NULL,
    pos_pembulatan_id BIGINT NULL,
    tingkat VARCHAR(10) NOT NULL,
    daerah_id BIGINT NOT NULL,
    desa_id BIGINT NULL,
    kelompok_id BIGINT NULL,
    skema VARCHAR(16) NOT NULL,
    nominal BIGINT UNSIGNED NOT NULL DEFAULT 0,
    tarif TEXT NULL,
    pembulatan INT UNSIGNED NOT NULL DEFAULT 0,
    mulai DATE NOT NULL,
    jatuh_tempo DATE NULL,
    periode CHAR(7) NULL,
    referensi CHAR(40) NOT NULL,
    dicatat_by BIGINT NOT NULL,
    UNIQUE KEY uq_program_infaq_referensi (referensi),
    FOREIGN KEY (pos_infaq_id) REFERENCES pos_infaq(id) ON DELETE RESTRICT,
    FOREIGN KEY (pos_pembulatan_id) REFERENCES pos_infaq(id) ON DELETE RESTRICT,
    FOREIGN KEY (daerah_id) REFERENCES daerah(id) ON DELETE RESTRICT,
    FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE RESTRICT,
    FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE RESTRICT,
    FOREIGN KEY (dicatat_by) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS program_infaq_kelompok (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    program_id BIGINT NOT NULL,
    kelompok_id BIGINT NOT NULL,
    desa_id BIGINT NOT NULL,
    daerah_id BIGINT NOT NULL,
    disahkan_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    disahkan_by BIGINT NOT NULL,
    UNIQUE KEY uq_program_kelompok (program_id, kelompok_id),
    FOREIGN KEY (program_id) REFERENCES program_infaq(id) ON DELETE RESTRICT,
    FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE RESTRICT,
    FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE RESTRICT,
    FOREIGN KEY (daerah_id) REFERENCES daerah(id) ON DELETE RESTRICT,
    FOREIGN KEY (disahkan_by) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS tagihan_infaq (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    program_kelompok_id BIGINT NOT NULL,
    jamaah_id BIGINT NOT NULL,
    ir_id BIGINT NULL,
    nominal_ir BIGINT UNSIGNED NULL,
    golongan TINYINT UNSIGNED NOT NULL,
    kategori VARCHAR(12) NOT NULL,
    pokok BIGINT UNSIGNED NOT NULL,
    pembulatan INT UNSIGNED NOT NULL,
    UNIQUE KEY uq_tagihan_jamaah (program_kelompok_id, jamaah_id),
    FOREIGN KEY (program_kelompok_id) REFERENCES program_infaq_kelompok(id) ON DELETE RESTRICT,
    FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE RESTRICT,
    FOREIGN KEY (ir_id) REFERENCES ir_jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        $this->execute(<<<'SQL'
CREATE TABLE IF NOT EXISTS bayar_program_infaq (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    tagihan_id BIGINT NOT NULL,
    jenis ENUM('BAYAR','SUKARELA','BANTUAN','ALOKASI') NOT NULL,
    pokok BIGINT UNSIGNED NOT NULL DEFAULT 0,
    pembulatan BIGINT UNSIGNED NOT NULL DEFAULT 0,
    dana_bantuan BIGINT UNSIGNED NOT NULL DEFAULT 0,
    sukarela BIGINT UNSIGNED NOT NULL DEFAULT 0,
    referensi CHAR(40) NOT NULL,
    dicatat_by BIGINT NOT NULL,
    dicatat_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_bayar_program_ref (referensi),
    FOREIGN KEY (tagihan_id) REFERENCES tagihan_infaq(id) ON DELETE RESTRICT,
    FOREIGN KEY (dicatat_by) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL);
        if (!$this->db->getTableSchema('transaksi_infaq_jamaah', true)->getColumn('sumber')) {
            $this->execute(<<<'SQL'
ALTER TABLE transaksi_infaq_jamaah
    DROP FOREIGN KEY fk_tij_jamaah,
    MODIFY jamaah_id BIGINT NULL,
    ADD sumber ENUM('SODAQOH','PROGRAM','PENGAJIAN') NOT NULL DEFAULT 'SODAQOH',
    ADD tingkat_asal ENUM('KELOMPOK','DESA','DAERAH') NULL,
    ADD asal_daerah_id BIGINT NULL,
    ADD asal_desa_id BIGINT NULL,
    ADD asal_kelompok_id BIGINT NULL,
    ADD pembayaran_program_id BIGINT NULL,
    ADD INDEX idx_transaksi_asal (pos_infaq_id, tingkat_asal, asal_daerah_id, asal_desa_id, asal_kelompok_id),
    ADD FOREIGN KEY (pembayaran_program_id) REFERENCES bayar_program_infaq(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (asal_daerah_id) REFERENCES daerah(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (asal_desa_id) REFERENCES desa(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (asal_kelompok_id) REFERENCES kelompok(id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_tij_pembayar FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE RESTRICT
SQL);
        }
        if (!$this->db->getTableSchema('infaq_pengajian', true)->getColumn('materi_id')) {
            $this->execute(<<<'SQL'
ALTER TABLE infaq_pengajian
    DROP FOREIGN KEY fk_infaq_jadwal,
    ADD materi_id BIGINT NULL,
    ADD pos_infaq_id BIGINT NULL,
    ADD transaksi_id BIGINT NULL,
    ADD UNIQUE KEY uq_infaq_pengajian_transaksi (transaksi_id),
    ADD FOREIGN KEY (materi_id) REFERENCES materi_jadwal_pengajian(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (pos_infaq_id) REFERENCES pos_infaq(id) ON DELETE RESTRICT,
    ADD FOREIGN KEY (transaksi_id) REFERENCES transaksi_infaq_jamaah(id) ON DELETE RESTRICT,
    ADD CONSTRAINT fk_infaq_agenda FOREIGN KEY (jadwal_id) REFERENCES jadwal_pengajian(id) ON DELETE RESTRICT
SQL);
        }
        $this->db->schema->refreshTableSchema('transaksi_infaq_jamaah');
        $this->db->schema->refreshTableSchema('infaq_pengajian');
    }

    public function down()
    {
        echo "Skema ini menyimpan catatan tagihan, pembagian dana, dan transaksi keuangan.\n";
        return false;
    }
}
