CREATE TABLE IF NOT EXISTS ppg_periode (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    tahun_ajaran CHAR(9) NOT NULL,
    semester TINYINT UNSIGNED NOT NULL,
    kurikulum_id BIGINT UNSIGNED NOT NULL,
    mulai DATE NOT NULL,
    selesai DATE NOT NULL,
    is_active TINYINT UNSIGNED NOT NULL DEFAULT 0,
    slot_aktif TINYINT GENERATED ALWAYS AS (CASE WHEN is_active = 1 THEN 1 ELSE NULL END) STORED,
    UNIQUE KEY uq_ppg_periode_semester (tahun_ajaran, semester),
    UNIQUE KEY uq_ppg_periode_aktif (slot_aktif),
    CONSTRAINT ck_ppg_periode CHECK (semester IN (1, 2) AND mulai <= selesai AND is_active IN (0, 1)),
    FOREIGN KEY (kurikulum_id) REFERENCES mst_ppg_kurikulum(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ppg_kelas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    periode_id BIGINT UNSIGNED NOT NULL,
    kelompok_id BIGINT NOT NULL,
    jenjang_kode VARCHAR(24) NOT NULL,
    wali_id BIGINT NULL,
    muballigh_id BIGINT NULL,
    UNIQUE KEY uq_ppg_kelas (periode_id, kelompok_id, jenjang_kode),
    UNIQUE KEY uq_ppg_kelas_periode (id, periode_id),
    FOREIGN KEY (periode_id) REFERENCES ppg_periode(id),
    FOREIGN KEY (kelompok_id) REFERENCES kelompok(id),
    FOREIGN KEY (jenjang_kode) REFERENCES mst_ppg_jenjang(kode),
    FOREIGN KEY (wali_id) REFERENCES jamaah(id) ON DELETE SET NULL,
    FOREIGN KEY (muballigh_id) REFERENCES jamaah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ppg_anggota_kelas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kelas_id BIGINT UNSIGNED NOT NULL,
    periode_id BIGINT UNSIGNED NOT NULL,
    jamaah_id BIGINT NOT NULL,
    UNIQUE KEY uq_ppg_plotting (periode_id, jamaah_id),
    UNIQUE KEY uq_ppg_kelas_anggota (kelas_id, id),
    FOREIGN KEY (kelas_id, periode_id) REFERENCES ppg_kelas(id, periode_id),
    FOREIGN KEY (jamaah_id) REFERENCES jamaah(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ppg_target_kelas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kelas_id BIGINT UNSIGNED NOT NULL,
    kode_target VARCHAR(48) NOT NULL,
    komponen_kode VARCHAR(32) NOT NULL,
    judul VARCHAR(180) NOT NULL,
    target_capaian TEXT NOT NULL,
    strategi_penyampaian TEXT NOT NULL,
    UNIQUE KEY uq_ppg_target_kelas_kode (kelas_id, kode_target),
    UNIQUE KEY uq_ppg_target_kelas_id (kelas_id, id),
    FOREIGN KEY (kelas_id) REFERENCES ppg_kelas(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ppg_butir_progres (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kelas_id BIGINT UNSIGNED NOT NULL,
    target_kelas_id BIGINT UNSIGNED NOT NULL,
    uraian VARCHAR(280) NOT NULL,
    UNIQUE KEY uq_ppg_butir_kelas_id (kelas_id, id),
    FOREIGN KEY (kelas_id, target_kelas_id) REFERENCES ppg_target_kelas(kelas_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ppg_indikator_kelas (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kelas_id BIGINT UNSIGNED NOT NULL,
    kode_indikator VARCHAR(48) NOT NULL,
    domain_kode VARCHAR(24) NOT NULL,
    urutan SMALLINT UNSIGNED NOT NULL,
    indikator TEXT NOT NULL,
    metode_penilaian VARCHAR(16) NOT NULL,
    catatan_rubrik TEXT NULL,
    UNIQUE KEY uq_ppg_indikator_kelas_kode (kelas_id, kode_indikator),
    UNIQUE KEY uq_ppg_indikator_kelas_id (kelas_id, id),
    FOREIGN KEY (kelas_id) REFERENCES ppg_kelas(id),
    FOREIGN KEY (domain_kode) REFERENCES mst_ppg_domain_rapor(kode)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ppg_jurnal_kbm (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    kelas_id BIGINT UNSIGNED NOT NULL,
    target_kelas_id BIGINT UNSIGNED NULL,
    kegiatan ENUM('PROGRES','NASEHAT_5_UNSUR','KMM_KEPUTRIAN','LAINNYA') NULL,
    frekuensi ENUM('HARIAN','MINGGUAN') NOT NULL,
    mulai DATE NOT NULL,
    selesai DATE NOT NULL,
    materi_disampaikan TEXT NOT NULL,
    catatan TEXT NULL,
    jpl DECIMAL(6,2) NULL,
    dicatat_oleh BIGINT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT ck_ppg_jurnal_tanggal CHECK (selesai >= mulai AND
        ((frekuensi = 'HARIAN' AND mulai = selesai) OR (frekuensi = 'MINGGUAN' AND DATEDIFF(selesai, mulai) <= 6))),
    CONSTRAINT ck_ppg_jurnal_jenis CHECK ((target_kelas_id IS NULL) <> (kegiatan IS NULL)),
    CONSTRAINT ck_ppg_jurnal_jpl CHECK (jpl IS NULL OR jpl > 0),
    FOREIGN KEY (kelas_id) REFERENCES ppg_kelas(id),
    FOREIGN KEY (kelas_id, target_kelas_id) REFERENCES ppg_target_kelas(kelas_id, id),
    FOREIGN KEY (dicatat_oleh) REFERENCES jamaah(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ppg_progres_individu (
    kelas_id BIGINT UNSIGNED NOT NULL,
    anggota_id BIGINT UNSIGNED NOT NULL,
    butir_id BIGINT UNSIGNED NOT NULL,
    status TINYINT UNSIGNED NOT NULL,
    dinilai_oleh BIGINT NOT NULL,
    diperbarui_at DATETIME NOT NULL,
    PRIMARY KEY (kelas_id, anggota_id, butir_id),
    CONSTRAINT ck_ppg_status_progres CHECK (status BETWEEN 0 AND 2),
    FOREIGN KEY (kelas_id, anggota_id) REFERENCES ppg_anggota_kelas(kelas_id, id),
    FOREIGN KEY (kelas_id, butir_id) REFERENCES ppg_butir_progres(kelas_id, id),
    FOREIGN KEY (dinilai_oleh) REFERENCES jamaah(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS ppg_nilai_prestasi (
    kelas_id BIGINT UNSIGNED NOT NULL,
    anggota_id BIGINT UNSIGNED NOT NULL,
    indikator_id BIGINT UNSIGNED NOT NULL,
    nilai TINYINT UNSIGNED NOT NULL,
    dinilai_oleh BIGINT NOT NULL,
    diperbarui_at DATETIME NOT NULL,
    PRIMARY KEY (kelas_id, anggota_id, indikator_id),
    CONSTRAINT ck_ppg_nilai_likert CHECK (nilai BETWEEN 1 AND 5),
    FOREIGN KEY (kelas_id, anggota_id) REFERENCES ppg_anggota_kelas(kelas_id, id),
    FOREIGN KEY (kelas_id, indikator_id) REFERENCES ppg_indikator_kelas(kelas_id, id),
    FOREIGN KEY (dinilai_oleh) REFERENCES jamaah(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
