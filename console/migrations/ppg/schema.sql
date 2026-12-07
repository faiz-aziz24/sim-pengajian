-- Draf master Kurikulum dan Evaluasi PPG untuk MySQL 8.0.16+ atau MariaDB.
-- Jalankan sesudah skema inti SIM Pengajian. Mengacu pada daerah(id) dan kelompok(id).
-- Tabel Kurikulum SIM yang sudah ada tetap dipakai oleh modul tersebut.

CREATE TABLE IF NOT EXISTS mst_ppg_fase (
    kode VARCHAR(20) PRIMARY KEY,
    nama VARCHAR(60) NOT NULL,
    urutan TINYINT UNSIGNED NOT NULL UNIQUE,
    CONSTRAINT ck_ppg_fase_urutan CHECK (urutan >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_ppg_jenjang (
    kode VARCHAR(24) PRIMARY KEY,
    fase_kode VARCHAR(20) NOT NULL,
    nama VARCHAR(80) NOT NULL,
    urutan TINYINT UNSIGNED NOT NULL UNIQUE,
    CONSTRAINT ck_ppg_jenjang_urutan CHECK (urutan >= 1),
    CONSTRAINT fk_ppg_jenjang_fase FOREIGN KEY (fase_kode) REFERENCES mst_ppg_fase(kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_ppg_aspek (
    kode CHAR(1) PRIMARY KEY,
    nama VARCHAR(80) NOT NULL,
    CONSTRAINT ck_ppg_aspek_kode CHECK (kode IN ('A', 'B', 'C'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_ppg_komponen (
    kode VARCHAR(32) PRIMARY KEY,
    aspek_kode CHAR(1) NOT NULL,
    nama VARCHAR(100) NOT NULL,
    CONSTRAINT fk_ppg_komponen_aspek FOREIGN KEY (aspek_kode) REFERENCES mst_ppg_aspek(kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_ppg_materi (
    kode VARCHAR(48) PRIMARY KEY,
    komponen_kode VARCHAR(32) NOT NULL,
    nama VARCHAR(150) NOT NULL,
    CONSTRAINT fk_ppg_materi_komponen FOREIGN KEY (komponen_kode) REFERENCES mst_ppg_komponen(kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_ppg_kurikulum (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kode_versi VARCHAR(40) NOT NULL UNIQUE,
    judul VARCHAR(150) NOT NULL,
    rujukan VARCHAR(255) NOT NULL,
    status ENUM('DRAF', 'TERBIT', 'ARSIP') NOT NULL DEFAULT 'DRAF',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_ppg_jenjang_semester (
    kurikulum_id BIGINT UNSIGNED NOT NULL,
    jenjang_kode VARCHAR(24) NOT NULL,
    semester TINYINT UNSIGNED NOT NULL,
    PRIMARY KEY (kurikulum_id, jenjang_kode, semester),
    CONSTRAINT ck_ppg_jenjang_semester CHECK (semester IN (1, 2)),
    CONSTRAINT fk_ppg_semester_kurikulum FOREIGN KEY (kurikulum_id) REFERENCES mst_ppg_kurikulum(id),
    CONSTRAINT fk_ppg_semester_jenjang FOREIGN KEY (jenjang_kode) REFERENCES mst_ppg_jenjang(kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_target_materi (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kurikulum_id BIGINT UNSIGNED NOT NULL,
    jenjang_kode VARCHAR(24) NOT NULL,
    semester TINYINT UNSIGNED NOT NULL,
    kode_target VARCHAR(48) NOT NULL,
    materi_kode VARCHAR(48) NOT NULL,
    judul VARCHAR(180) NOT NULL,
    target_capaian TEXT NOT NULL,
    strategi_penyampaian TEXT NOT NULL,
    bobot_jpl DECIMAL(6,2) NULL,
    basis_jpl ENUM('PER_MINGGU', 'PER_SEMESTER') NULL,
    cakupan ENUM('ACUAN', 'DAERAH', 'KELOMPOK') NOT NULL DEFAULT 'ACUAN',
    daerah_id BIGINT NULL,
    kelompok_id BIGINT NULL,
    cakupan_id BIGINT GENERATED ALWAYS AS (COALESCE(kelompok_id, daerah_id, 0)) STORED,
    is_active TINYINT UNSIGNED NOT NULL DEFAULT 1,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT uq_ppg_target_cakupan UNIQUE (kurikulum_id, jenjang_kode, semester, kode_target, cakupan, cakupan_id),
    CONSTRAINT ck_ppg_target_cakupan CHECK (
        (cakupan = 'ACUAN' AND daerah_id IS NULL AND kelompok_id IS NULL)
        OR (cakupan = 'DAERAH' AND daerah_id IS NOT NULL AND kelompok_id IS NULL)
        OR (cakupan = 'KELOMPOK' AND kelompok_id IS NOT NULL AND daerah_id IS NULL)
    ),
    CONSTRAINT ck_ppg_target_jpl CHECK (
        (bobot_jpl IS NULL AND basis_jpl IS NULL)
        OR (bobot_jpl IS NOT NULL AND bobot_jpl > 0 AND basis_jpl IS NOT NULL)
    ),
    CONSTRAINT ck_ppg_target_aktif CHECK (is_active IN (0, 1)),
    CONSTRAINT fk_ppg_target_semester FOREIGN KEY (kurikulum_id, jenjang_kode, semester)
        REFERENCES mst_ppg_jenjang_semester(kurikulum_id, jenjang_kode, semester),
    CONSTRAINT fk_ppg_target_materi FOREIGN KEY (materi_kode) REFERENCES mst_ppg_materi(kode),
    CONSTRAINT fk_ppg_target_daerah FOREIGN KEY (daerah_id) REFERENCES daerah(id),
    CONSTRAINT fk_ppg_target_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_target_rincian_materi (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    target_id BIGINT UNSIGNED NOT NULL,
    urutan SMALLINT UNSIGNED NOT NULL,
    jenis ENUM('JUZ', 'SURAT', 'RINCIAN') NOT NULL,
    nomor_mulai TINYINT UNSIGNED NULL,
    nomor_sampai TINYINT UNSIGNED NULL,
    keterangan VARCHAR(250) NULL,
    CONSTRAINT uq_ppg_rincian_urutan UNIQUE (target_id, urutan),
    CONSTRAINT ck_ppg_rincian_urutan CHECK (urutan >= 1),
    CONSTRAINT ck_ppg_rincian_batas CHECK (
        (jenis IN ('JUZ', 'SURAT') AND nomor_mulai IS NOT NULL AND nomor_sampai IS NOT NULL
            AND nomor_mulai >= 1 AND nomor_sampai >= nomor_mulai
            AND nomor_sampai <= CASE jenis WHEN 'JUZ' THEN 30 ELSE 114 END)
        OR (jenis = 'RINCIAN' AND nomor_mulai IS NULL AND nomor_sampai IS NULL
            AND keterangan IS NOT NULL AND CHAR_LENGTH(TRIM(keterangan)) > 0)
    ),
    CONSTRAINT fk_ppg_rincian_target FOREIGN KEY (target_id) REFERENCES mst_target_materi(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_ppg_domain_rapor (
    kode VARCHAR(24) PRIMARY KEY,
    nama VARCHAR(80) NOT NULL,
    urutan TINYINT UNSIGNED NOT NULL UNIQUE,
    CONSTRAINT ck_ppg_domain_urutan CHECK (urutan >= 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS mst_indikator_prestasi (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kurikulum_id BIGINT UNSIGNED NOT NULL,
    jenjang_kode VARCHAR(24) NOT NULL,
    semester TINYINT UNSIGNED NOT NULL,
    kode_indikator VARCHAR(48) NOT NULL,
    domain_kode VARCHAR(24) NOT NULL,
    urutan SMALLINT UNSIGNED NOT NULL,
    indikator TEXT NOT NULL,
    metode_penilaian ENUM('OBSERVASI', 'UNJUK_KERJA', 'LISAN', 'PORTOFOLIO', 'TERTULIS') NOT NULL,
    catatan_rubrik TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_ppg_indikator_kode UNIQUE (kurikulum_id, jenjang_kode, semester, kode_indikator),
    CONSTRAINT uq_ppg_indikator_urutan UNIQUE (kurikulum_id, jenjang_kode, semester, domain_kode, urutan),
    CONSTRAINT ck_ppg_indikator_urutan CHECK (urutan >= 1),
    CONSTRAINT fk_ppg_indikator_semester FOREIGN KEY (kurikulum_id, jenjang_kode, semester)
        REFERENCES mst_ppg_jenjang_semester(kurikulum_id, jenjang_kode, semester),
    CONSTRAINT fk_ppg_indikator_domain FOREIGN KEY (domain_kode) REFERENCES mst_ppg_domain_rapor(kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
