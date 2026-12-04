<?php
/** MySQL 8.0+ initial schema from Master Blueprint v14; DDL is non-transactional. */
use yii\db\Migration;
class m261021_000000_init_sim_pengajian extends Migration
{
    public function up()
    {
        if ($this->db->driverName !== 'mysql') { throw new \RuntimeException('Migration requires MySQL 8.0+'); }
        $this->execute(<<<'SQL'
CREATE TABLE daerah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    kode_daerah VARCHAR(20) UNIQUE NOT NULL,
    nama_daerah VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE desa (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    daerah_id BIGINT NOT NULL,
    kode_desa VARCHAR(20) UNIQUE NOT NULL,
    nama_desa VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_desa_daerah FOREIGN KEY (daerah_id) REFERENCES daerah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE kelompok (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    desa_id BIGINT NOT NULL,
    kode_kelompok VARCHAR(20) UNIQUE NOT NULL,
    nama_kelompok VARCHAR(100) NOT NULL,
    nama_masjid VARCHAR(100) NOT NULL,
    alamat_masjid TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_kelompok_desa FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE keluarga (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    no_kk VARCHAR(20) UNIQUE NOT NULL,
    kepala_keluarga_id BIGINT NULL,
    alamat_domisili TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE jamaah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    keluarga_id BIGINT NULL,
    kelompok_id BIGINT NOT NULL,
    nik VARCHAR(16) UNIQUE,
    nama_lengkap VARCHAR(100) NOT NULL,
    jenis_kelamin ENUM('L', 'P') NOT NULL,
    tanggal_lahir DATE,
    no_telepon VARCHAR(20),
    foto_profil VARCHAR(255) NULL,
    hubungan_keluarga ENUM('KEPALA_KELUARGA', 'ISTRI', 'ANAK', 'FAMILI_LAIN') NOT NULL,
    status_pernikahan ENUM('BELUM_MENIKAH', 'MENIKAH', 'JANDA_DUDA') DEFAULT 'BELUM_MENIKAH',
    is_berpenghasilan BOOLEAN DEFAULT FALSE,
    status_jamaah ENUM('AKTIF', 'MERANTAU', 'KELUAR_DAERAH', 'MENINGGAL', 'PINDAH_FAHAM', 'PENCERAMAH_LUAR') DEFAULT 'AKTIF',
    is_active BOOLEAN DEFAULT TRUE,
    is_ready_taaruf BOOLEAN DEFAULT FALSE,
    username VARCHAR(50) UNIQUE NULL,
    password_hash VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jamaah_keluarga FOREIGN KEY (keluarga_id) REFERENCES keluarga(id) ON DELETE SET NULL,
    CONSTRAINT fk_jamaah_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE operator_roles (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT NOT NULL,
    role_type ENUM('SEKRETARIS', 'KURIKULUM', 'PRESENSI', 'KEUANGAN', 'PERNIKAHAN_TAARUF', 'KEMATIAN_SOSIAL', 'SUPERADMIN') NOT NULL,
    scope_level ENUM('GLOBAL', 'DAERAH', 'DESA', 'KELOMPOK') NOT NULL,
    daerah_id BIGINT NULL,
    desa_id BIGINT NULL,
    kelompok_id BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_role_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE,
    CONSTRAINT fk_role_daerah FOREIGN KEY (daerah_id) REFERENCES daerah(id) ON DELETE CASCADE,
    CONSTRAINT fk_role_desa FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE CASCADE,
    CONSTRAINT fk_role_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE CASCADE,
    UNIQUE KEY uq_jamaah_role_scope (jamaah_id, role_type, scope_level, daerah_id, desa_id, kelompok_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE musyawarah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    tingkat_wilayah ENUM('DAERAH', 'DESA', 'KELOMPOK') NOT NULL,
    daerah_id BIGINT NULL,
    desa_id BIGINT NULL,
    kelompok_id BIGINT NULL,
    jenis_musyawarah ENUM('RUTIN_BULANAN', 'RUTIN_PEKANAN', 'MUSYAWARAH_5_UNSUR', 'MUSYAWARAH_PPG', 'INSIDENTAL_PROGRAM') NOT NULL,
    judul_musyawarah VARCHAR(150) NOT NULL,
    waktu_mulai DATETIME NOT NULL,
    waktu_selesai DATETIME NOT NULL,
    lokasi_tempat VARCHAR(150) NOT NULL,
    status_musyawarah ENUM('PLANNED', 'ONGOING', 'COMPLETED', 'CANCELLED') DEFAULT 'PLANNED',
    created_by_jamaah_id BIGINT NOT NULL, -- Dibuat oleh Sekretaris
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_musy_daerah FOREIGN KEY (daerah_id) REFERENCES daerah(id) ON DELETE CASCADE,
    CONSTRAINT fk_musy_desa FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE CASCADE,
    CONSTRAINT fk_musy_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE CASCADE,
    CONSTRAINT fk_musy_creator FOREIGN KEY (created_by_jamaah_id) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE peserta_musyawarah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    musyawarah_id BIGINT NOT NULL,
    jamaah_id BIGINT NOT NULL,
    status_kehadiran ENUM('UNDANGAN', 'HADIR', 'IZIN', 'ALPA') DEFAULT 'UNDANGAN',
    waktu_presensi DATETIME NULL,
    keterangan VARCHAR(255) NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pm_musyawarah FOREIGN KEY (musyawarah_id) REFERENCES musyawarah(id) ON DELETE CASCADE,
    CONSTRAINT fk_pm_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE,
    UNIQUE KEY uq_musyawarah_jamaah (musyawarah_id, jamaah_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE notulensi_musyawarah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    musyawarah_id BIGINT UNIQUE NOT NULL,
    pembahasan TEXT NOT NULL,
    keputusan TEXT NOT NULL,
    rencana_tindak_lanjut TEXT NOT NULL,
    notulis_jamaah_id BIGINT NOT NULL, -- Diisi oleh Sekretaris
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_nm_musyawarah FOREIGN KEY (musyawarah_id) REFERENCES musyawarah(id) ON DELETE CASCADE,
    CONSTRAINT fk_nm_notulis FOREIGN KEY (notulis_jamaah_id) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE pos_infaq (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    kode_pos VARCHAR(30) UNIQUE NOT NULL,
    nama_pos VARCHAR(150) NOT NULL,
    jenis_pos ENUM('RUTIN_BULANAN', 'INSIDENTAL_PROGRAM') NOT NULL,
    tingkat_penerima ENUM('KELOMPOK', 'DESA', 'DAERAH', 'PUSAT') NOT NULL,
    daerah_id BIGINT NULL,
    desa_id BIGINT NULL,
    kelompok_id BIGINT NULL,
    deskripsi TEXT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pos_daerah FOREIGN KEY (daerah_id) REFERENCES daerah(id) ON DELETE CASCADE,
    CONSTRAINT fk_pos_desa FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE CASCADE,
    CONSTRAINT fk_pos_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE transaksi_infaq_jamaah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT NOT NULL,
    pos_infaq_id BIGINT NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    periode_bulan VARCHAR(7) NULL,
    tanggal_transaksi DATETIME NOT NULL,
    keterangan VARCHAR(255) NULL,
    dicatat_by_jamaah_id BIGINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_tij_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE,
    CONSTRAINT fk_tij_pos FOREIGN KEY (pos_infaq_id) REFERENCES pos_infaq(id) ON DELETE RESTRICT,
    CONSTRAINT fk_tij_operator FOREIGN KEY (dicatat_by_jamaah_id) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE penyaluran_infaq_berjenjang (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    transaksi_infaq_id BIGINT NOT NULL,
    tingkat_asal ENUM('KELOMPOK', 'DESA', 'DAERAH') NOT NULL,
    tingkat_tujuan ENUM('DESA', 'DAERAH', 'PUSAT') NOT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    status_penyaluran ENUM('PENDING', 'DISERAHKAN', 'DITERIMA') DEFAULT 'PENDING',
    tanggal_penyerahan DATETIME NULL,
    diserahkan_by_jamaah_id BIGINT NULL,
    diterima_by_jamaah_id BIGINT NULL,
    catatan_penyaluran TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pib_transaksi FOREIGN KEY (transaksi_infaq_id) REFERENCES transaksi_infaq_jamaah(id) ON DELETE CASCADE,
    CONSTRAINT fk_pib_diserahkan FOREIGN KEY (diserahkan_by_jamaah_id) REFERENCES jamaah(id) ON DELETE SET NULL,
    CONSTRAINT fk_pib_diterima FOREIGN KEY (diterima_by_jamaah_id) REFERENCES jamaah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE pengeluaran_infaq (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    pos_infaq_id BIGINT NOT NULL,
    tingkat_wilayah ENUM('KELOMPOK', 'DESA', 'DAERAH', 'PUSAT') NOT NULL,
    daerah_id BIGINT NULL,
    desa_id BIGINT NULL,
    kelompok_id BIGINT NULL,
    nominal DECIMAL(12,2) NOT NULL,
    kategori_pengeluaran ENUM('RENOVASI_FISIK', 'PEMBANGUNAN_MASJID', 'PEMBELIAN_ASET_TANAH', 'OPERASIONAL_PENGAJIAN', 'SANTUNAN_KEMATIAN', 'BANTUAN_SOSIAL', 'LAINNYA') NOT NULL,
    judul_pengeluaran VARCHAR(150) NOT NULL,
    rincian_penggunaan TEXT NULL,
    bukti_nota_path VARCHAR(255) NULL,
    tanggal_pengeluaran DATE NOT NULL,
    dicatat_by_jamaah_id BIGINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pi_pos FOREIGN KEY (pos_infaq_id) REFERENCES pos_infaq(id) ON DELETE RESTRICT,
    CONSTRAINT fk_pi_daerah FOREIGN KEY (daerah_id) REFERENCES daerah(id) ON DELETE CASCADE,
    CONSTRAINT fk_pi_desa FOREIGN KEY (desa_id) REFERENCES desa(id) ON DELETE CASCADE,
    CONSTRAINT fk_pi_kelompok FOREIGN KEY (kelompok_id) REFERENCES kelompok(id) ON DELETE CASCADE,
    CONSTRAINT fk_pi_operator FOREIGN KEY (dicatat_by_jamaah_id) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE penceramah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT NOT NULL UNIQUE,
    is_penceramah_luar BOOLEAN DEFAULT FALSE,
    spesialisasi_materi VARCHAR(150) NULL,
    catatan TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_penceramah_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE histori_mutasi_jamaah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT NOT NULL,
    status_lama ENUM('AKTIF', 'MERANTAU', 'KELUAR_DAERAH', 'MENINGGAL', 'PINDAH_FAHAM', 'PENCERAMAH_LUAR') NOT NULL,
    status_baru ENUM('AKTIF', 'MERANTAU', 'KELUAR_DAERAH', 'MENINGGAL', 'PINDAH_FAHAM', 'PENCERAMAH_LUAR') NOT NULL,
    tanggal_mutasi DATE NOT NULL,
    alasan_mutasi TEXT NULL,
    dicatat_by_jamaah_id BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_hm_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE,
    CONSTRAINT fk_hm_operator FOREIGN KEY (dicatat_by_jamaah_id) REFERENCES jamaah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE target_materi (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    daerah_id BIGINT NOT NULL,
    kategori ENUM('ALQURAN', 'HADITS', 'FIQIH', 'AKHLAK', 'LAINNYA') NOT NULL,
    judul_materi VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    satuan_target ENUM('AYAT', 'HALAMAN', 'BAB', 'HADITS') NOT NULL,
    total_volume INT NOT NULL,
    target_deadline DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_target_daerah FOREIGN KEY (daerah_id) REFERENCES daerah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE capaian_materi_individu (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT NOT NULL,
    target_materi_id BIGINT NOT NULL,
    volume_tercapai INT NOT NULL,
    sumber_capaian ENUM('PENGAJIAN_RUTIN', 'TRANSFER_LUAR_DAERAH', 'BELAJAR_MANDIRI_TASMI') NOT NULL,
    jadwal_id BIGINT NULL,
    tanggal_pencapaian DATE NOT NULL,
    keterangan TEXT NULL,
    verified_by_jamaah_id BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_cmi_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE,
    CONSTRAINT fk_cmi_target FOREIGN KEY (target_materi_id) REFERENCES target_materi(id) ON DELETE RESTRICT,
    CONSTRAINT fk_cmi_verifier FOREIGN KEY (verified_by_jamaah_id) REFERENCES jamaah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE jadwal_pengajian (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    tingkat ENUM('DAERAH', 'DESA', 'KELOMPOK') NOT NULL,
    daerah_id BIGINT NULL,
    desa_id BIGINT NULL,
    kelompok_id BIGINT NULL,
    penceramah_id BIGINT NULL,
    judul_kegiatan VARCHAR(150) NOT NULL,
    waktu_mulai DATETIME NOT NULL,
    waktu_selesai DATETIME NOT NULL,
    lokasi_masjid_id BIGINT NOT NULL,
    status_kegiatan ENUM('PLANNED', 'ONGOING', 'COMPLETED', 'CANCELLED') DEFAULT 'PLANNED',
    created_by_jamaah_id BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_jadwal_penceramah FOREIGN KEY (penceramah_id) REFERENCES penceramah(id) ON DELETE SET NULL,
    CONSTRAINT fk_jadwal_lokasi FOREIGN KEY (lokasi_masjid_id) REFERENCES kelompok(id) ON DELETE RESTRICT,
    CONSTRAINT fk_jadwal_creator FOREIGN KEY (created_by_jamaah_id) REFERENCES jamaah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE realisasi_materi (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jadwal_id BIGINT NOT NULL,
    target_materi_id BIGINT NOT NULL,
    volume_tercapai INT NOT NULL,
    catatan_pembelajaran TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_realisasi_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal_pengajian(id) ON DELETE CASCADE,
    CONSTRAINT fk_realisasi_target FOREIGN KEY (target_materi_id) REFERENCES target_materi(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE presensi_jamaah (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jadwal_id BIGINT NOT NULL,
    jamaah_id BIGINT NOT NULL,
    status_kehadiran ENUM('HADIR', 'IZIN', 'SAKIT', 'ALPA') NOT NULL,
    waktu_presensi DATETIME,
    keterangan VARCHAR(255),
    is_offline_sync BOOLEAN DEFAULT FALSE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_presensi_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal_pengajian(id) ON DELETE CASCADE,
    CONSTRAINT fk_presensi_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE,
    UNIQUE KEY uq_jadwal_jamaah (jadwal_id, jamaah_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE infaq_pengajian (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jadwal_id BIGINT NOT NULL,
    jumlah_infaq DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    catatan VARCHAR(255),
    dicatat_by_jamaah_id BIGINT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_infaq_jadwal FOREIGN KEY (jadwal_id) REFERENCES jadwal_pengajian(id) ON DELETE CASCADE,
    CONSTRAINT fk_infaq_jamaah FOREIGN KEY (dicatat_by_jamaah_id) REFERENCES jamaah(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE kriteria_taaruf (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT UNIQUE NOT NULL,
    min_usia INT DEFAULT 17,
    max_usia INT DEFAULT 40,
    min_presensi_pct DECIMAL(5,2) DEFAULT 75.00,
    min_materi_pct DECIMAL(5,2) DEFAULT 75.00,
    catatan_kriteria TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_taaruf_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE proses_taaruf (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    pria_jamaah_id BIGINT NOT NULL,
    wanita_jamaah_id BIGINT NOT NULL,
    score_presensi_pria DECIMAL(5,2),
    score_materi_pria DECIMAL(5,2),
    score_shodaqoh_pria DECIMAL(5,2),
    score_presensi_wanita DECIMAL(5,2),
    score_materi_wanita DECIMAL(5,2),
    score_shodaqoh_wanita DECIMAL(5,2),
    status_proses ENUM('REKOMENDASI', 'PENGAJUAN', 'PROSES_TAARUF', 'DISETUJUI', 'BATAL') DEFAULT 'REKOMENDASI',
    pembina_jamaah_id BIGINT NULL,
    tanggal_mulai DATE NULL,
    tanggal_selesai DATE NULL,
    pihak_pengambil_keputusan ENUM('PRIA', 'WANITA', 'PEMBINA', 'KELUARGA_PRIA', 'KELUARGA_WANITA') NULL,
    alasan_keputusan TEXT NULL,
    catatan_pembina TEXT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_taaruf_pria FOREIGN KEY (pria_jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE,
    CONSTRAINT fk_taaruf_wanita FOREIGN KEY (wanita_jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE,
    CONSTRAINT fk_taaruf_pembina FOREIGN KEY (pembina_jamaah_id) REFERENCES jamaah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE notification_log (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT NOT NULL,
    jenis_notifikasi ENUM('WA_REMINDER', 'WA_OTP', 'WA_TAARUF', 'SYSTEM_BROADCAST') NOT NULL,
    nomor_tujuan VARCHAR(20) NOT NULL,
    isi_pesan TEXT NOT NULL,
    status_kirim ENUM('PENDING', 'SENDING', 'SENT', 'FAILED') DEFAULT 'PENDING',
    response_gateway TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_notif_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        $this->execute(<<<'SQL'
CREATE TABLE audit_log (
    id BIGINT AUTO_INCREMENT PRIMARY KEY,
    jamaah_id BIGINT NULL,
    action_name VARCHAR(100) NOT NULL,
    module_name VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    old_values JSON,
    new_values JSON,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_audit_jamaah FOREIGN KEY (jamaah_id) REFERENCES jamaah(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
SQL
        );
        // Security/operational additions beyond blueprint to support real workflows.
        $this->addForeignKey('fk_keluarga_kepala','keluarga','kepala_keluarga_id','jamaah','id','SET NULL','CASCADE');
        $this->addColumn('jamaah','auth_key',$this->string(64)->null());
        $this->addColumn('jamaah','taaruf_consent_at',$this->dateTime()->null());
        $this->addColumn('operator_roles','scope_key',$this->string(100)->notNull()->defaultValue('UNSET'));
        $this->createIndex('uq_operator_exact_scope','operator_roles',['jamaah_id','role_type','scope_key'],true);
        $this->addColumn('notulensi_musyawarah','status_pengesahan',$this->string(20)->notNull()->defaultValue('DRAFT'));
        $this->addColumn('notulensi_musyawarah','disahkan_by_jamaah_id',$this->bigInteger()->null());
        $this->addColumn('notulensi_musyawarah','disahkan_at',$this->dateTime()->null());
        $this->addColumn('notulensi_musyawarah','broadcast_at',$this->dateTime()->null());
        $this->addColumn('notification_log','dedup_key',$this->string(128)->null());
        $this->addColumn('notification_log','attempts',$this->integer()->notNull()->defaultValue(0));
        $this->addColumn('notification_log','next_retry_at',$this->dateTime()->null());
        $this->createIndex('uq_notification_dedup','notification_log','dedup_key',true);
        $this->createIndex('idx_notification_queue','notification_log',['status_kirim','next_retry_at']);
        $this->addColumn('transaksi_infaq_jamaah','client_reference',$this->string(64)->null());
        $this->createIndex('uq_infaq_reference','transaksi_infaq_jamaah','client_reference',true);
        $this->addColumn('presensi_jamaah','offline_event_id',$this->string(64)->null());
        $this->createIndex('uq_presensi_offline_event','presensi_jamaah','offline_event_id',true);
        $this->addForeignKey('fk_cmi_jadwal','capaian_materi_individu','jadwal_id','jadwal_pengajian','id','SET NULL','CASCADE');
        $this->createIndex('idx_jamaah_scope','jamaah',['kelompok_id','status_jamaah']);
        $this->createIndex('idx_tij_period','transaksi_infaq_jamaah',['jamaah_id','periode_bulan']);
        $this->createIndex('idx_presensi_jadwal_status','presensi_jamaah',['jadwal_id','status_kehadiran']);
    }
    public function down()
    {
        $this->dropForeignKey('fk_cmi_jadwal','capaian_materi_individu');
        $this->dropForeignKey('fk_keluarga_kepala','keluarga');
        $this->dropTable('audit_log');
        $this->dropTable('notification_log');
        $this->dropTable('proses_taaruf');
        $this->dropTable('kriteria_taaruf');
        $this->dropTable('infaq_pengajian');
        $this->dropTable('presensi_jamaah');
        $this->dropTable('realisasi_materi');
        $this->dropTable('jadwal_pengajian');
        $this->dropTable('capaian_materi_individu');
        $this->dropTable('target_materi');
        $this->dropTable('histori_mutasi_jamaah');
        $this->dropTable('penceramah');
        $this->dropTable('pengeluaran_infaq');
        $this->dropTable('penyaluran_infaq_berjenjang');
        $this->dropTable('transaksi_infaq_jamaah');
        $this->dropTable('pos_infaq');
        $this->dropTable('notulensi_musyawarah');
        $this->dropTable('peserta_musyawarah');
        $this->dropTable('musyawarah');
        $this->dropTable('operator_roles');
        $this->dropTable('jamaah');
        $this->dropTable('keluarga');
        $this->dropTable('kelompok');
        $this->dropTable('desa');
        $this->dropTable('daerah');
    }
}
