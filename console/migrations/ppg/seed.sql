-- Contoh rancangan untuk diskusi. Target, batas bacaan, JPL, dan indikator berikut
-- adalah contoh pengisian. Cocokkan dengan matriks resmi sebelum penerbitan.
-- Dijalankan oleh migrasi Master PPG sesudah schema.sql.

SET NAMES utf8mb4;

INSERT INTO mst_ppg_fase (kode, nama, urutan) VALUES
    ('CABERAWIT', 'Caberawit', 1),
    ('PRAREMAJA', 'Praremaja', 2),
    ('REMAJA', 'Remaja', 3),
    ('PRA_NIKAH', 'Pra Nikah', 4);

INSERT INTO mst_ppg_jenjang (kode, fase_kode, nama, urutan) VALUES
    ('PAUD', 'CABERAWIT', 'PAUD', 1),
    ('CABERAWIT_1', 'CABERAWIT', 'Caberawit 1 (Kelas I)', 2),
    ('CABERAWIT_2', 'CABERAWIT', 'Caberawit 2 (Kelas II)', 3),
    ('CABERAWIT_3', 'CABERAWIT', 'Caberawit 3 (Kelas III)', 4),
    ('CABERAWIT_4', 'CABERAWIT', 'Caberawit 4 (Kelas IV)', 5),
    ('CABERAWIT_5', 'CABERAWIT', 'Caberawit 5 (Kelas V)', 6),
    ('CABERAWIT_6', 'CABERAWIT', 'Caberawit 6 (Kelas VI)', 7),
    ('PRAREMAJA_1', 'PRAREMAJA', 'Praremaja 1 (Kelas VII)', 8),
    ('PRAREMAJA_2', 'PRAREMAJA', 'Praremaja 2 (Kelas VIII)', 9),
    ('PRAREMAJA_3', 'PRAREMAJA', 'Praremaja 3 (Kelas IX)', 10),
    ('REMAJA_1', 'REMAJA', 'Remaja 1 (Kelas X)', 11),
    ('REMAJA_2', 'REMAJA', 'Remaja 2 (Kelas XI)', 12),
    ('REMAJA_3', 'REMAJA', 'Remaja 3 (Kelas XII)', 13),
    ('PRA_NIKAH_1', 'PRA_NIKAH', 'Pra Nikah 1', 14),
    ('PRA_NIKAH_2', 'PRA_NIKAH', 'Pra Nikah 2', 15),
    ('PRA_NIKAH_3', 'PRA_NIKAH', 'Pra Nikah 3', 16),
    ('PRA_NIKAH_4', 'PRA_NIKAH', 'Pra Nikah 4', 17);

INSERT INTO mst_ppg_aspek (kode, nama) VALUES
    ('A', 'Alim-Fakih'), ('B', 'Akhlaqul Karimah'), ('C', 'Kemandirian');

INSERT INTO mst_ppg_komponen (kode, aspek_kode, nama) VALUES
    ('BACAAN', 'A', 'Bacaan Al-Qur’an'),
    ('MENULIS', 'A', 'Menulis'),
    ('MAKNA_QURAN', 'A', 'Makna Al-Qur’an'),
    ('MAKNA_HADITS', 'A', 'Makna Hadits'),
    ('HAFALAN', 'A', 'Hafalan'),
    ('KEILMUAN', 'A', 'Keilmuan'),
    ('KEFAHAMAN', 'A', 'Kefahaman Agama'),
    ('PRAKTIK_IBADAH', 'B', 'Praktek Ibadah'),
    ('AKHLAK', 'B', 'Akhlak'),
    ('ADAB', 'B', 'Adab/Tatakrama'),
    ('KEMANDIRIAN', 'C', 'Kemandirian'),
    ('ORAS', 'C', 'Kegiatan Ekstra ORAS');

INSERT INTO mst_ppg_domain_rapor (kode, nama, urutan) VALUES
    ('ALIM', 'Alim', 1),
    ('FAQIH', 'Faqih', 2),
    ('AKHLAQ', 'Akhlaq', 3),
    ('ADAB', 'Adab/Tatakrama', 4),
    ('KEMANDIRIAN', 'Kemandirian', 5);

INSERT INTO mst_ppg_materi (kode, komponen_kode, nama) VALUES
    ('TILAWATY_PAUD', 'BACAAN', 'Tilawaty PAUD'),
    ('KITABATY_PAUD', 'MENULIS', 'Kitabaty PAUD'),
    ('BACAAN_MUSHAF', 'BACAAN', 'Bacaan Al-Qur’an dari mushaf'),
    ('MAKNA_MUSHAF', 'MAKNA_QURAN', 'Makna Al-Qur’an'),
    ('HIMPUNAN_SHOLAH', 'MAKNA_HADITS', 'Kitab Himpunan Sholah'),
    ('SURAT_PENDEK', 'HAFALAN', 'Surat pendek'),
    ('DOA_HARIAN', 'HAFALAN', 'Doa harian'),
    ('THAHARAH', 'KEILMUAN', 'Thaharah'),
    ('WUDHU', 'PRAKTIK_IBADAH', 'Praktik wudhu'),
    ('JUJUR', 'AKHLAK', 'Akhlak pribadi'),
    ('ADAB_HARIAN', 'ADAB', 'Adab dan tatakrama harian'),
    ('MANDIRI_PRIBADI', 'KEMANDIRIAN', 'Kemandirian pribadi'),
    ('MANDIRI_KELOMPOK', 'KEMANDIRIAN', 'Kemandirian di lingkungan jamaah'),
    ('SENAM', 'ORAS', 'Senam');

INSERT INTO mst_ppg_kurikulum (kode_versi, judul, rujukan, status) VALUES
    ('PPG-2022-DRAF-1', 'Draf Kurikulum dan Evaluasi PPG', 'GBMTPG/BGMTPG 2022', 'DRAF');

SET @ppg_versi := LAST_INSERT_ID();

INSERT INTO mst_ppg_jenjang_semester (kurikulum_id, jenjang_kode, semester)
SELECT @ppg_versi, j.kode, s.semester
FROM mst_ppg_jenjang j
CROSS JOIN (SELECT 1 AS semester UNION ALL SELECT 2) s;

-- PAUD. JPL kosong karena alokasi PAUD belum ditetapkan dalam contoh ini.
INSERT INTO mst_target_materi
    (kurikulum_id, jenjang_kode, semester, kode_target, materi_kode, judul, target_capaian, strategi_penyampaian)
VALUES
    (@ppg_versi, 'PAUD', 1, 'BACAAN', 'TILAWATY_PAUD', 'Pengenalan bacaan',
        'Mengenali huruf hijaiyah pada unit awal yang disepakati pengajar.', 'Tatap muka dengan metode Tilawaty dan kartu huruf.'),
    (@ppg_versi, 'PAUD', 1, 'MENULIS', 'KITABATY_PAUD', 'Menebalkan huruf',
        'Menebalkan huruf contoh sesuai arah goresan.', 'Demonstrasi dan latihan singkat dengan lembar Kitabaty.'),
    (@ppg_versi, 'PAUD', 1, 'ADAB', 'ADAB_HARIAN', 'Salam dan antre',
        'Menyapa dan bergantian saat mengambil alat belajar.', 'Pembiasaan saat masuk kelas dan bermain.'),
    (@ppg_versi, 'PAUD', 1, 'MANDIRI', 'MANDIRI_PRIBADI', 'Merapikan perlengkapan',
        'Mengembalikan perlengkapan pribadi ke tempatnya.', 'Pembiasaan setelah kelas.'),
    (@ppg_versi, 'PAUD', 2, 'BACAAN', 'TILAWATY_PAUD', 'Membaca rangkaian pendek',
        'Membaca contoh sederhana dari unit lanjutan yang disepakati pengajar.', 'Tatap muka dengan metode Tilawaty dan latihan berpasangan.'),
    (@ppg_versi, 'PAUD', 2, 'HAFALAN', 'DOA_HARIAN', 'Doa sebelum makan',
        'Melafalkan doa sebelum makan pada kegiatan bersama.', 'Pembiasaan pada waktu makan dan pengulangan singkat.'),
    (@ppg_versi, 'PAUD', 2, 'IBADAH', 'WUDHU', 'Pengenalan urutan wudhu',
        'Menirukan gerakan wudhu yang diperagakan pengajar.', 'Demonstrasi dan praktik terbimbing.'),
    (@ppg_versi, 'PAUD', 2, 'MANDIRI', 'MANDIRI_PRIBADI', 'Menyiapkan alat belajar',
        'Mengambil dan menyiapkan alat tulis sebelum kegiatan dimulai.', 'Pembiasaan awal kelas dan penguatan pada Sambung Caberawit bulanan.');

-- Praremaja 1. Contoh KBM formal tiap semester sebesar 7 JPL/minggu.
-- Bacaan 1, Makna Al-Qur’an 2, Makna Hadits 2, Hafalan 2.
INSERT INTO mst_target_materi
    (kurikulum_id, jenjang_kode, semester, kode_target, materi_kode, judul, target_capaian, strategi_penyampaian, bobot_jpl, basis_jpl)
VALUES
    (@ppg_versi, 'PRAREMAJA_1', 1, 'BACAAN', 'BACAAN_MUSHAF', 'Bacaan Juz 12–13',
        'Membaca bagian yang ditetapkan dan memperbaiki tajwid yang dikoreksi.', 'KBM formal dan setoran bacaan.', 1, 'PER_MINGGU'),
    (@ppg_versi, 'PRAREMAJA_1', 1, 'MAKNA_QURAN', 'MAKNA_MUSHAF', 'Makna Juz 1',
        'Menjelaskan makna bagian yang telah dipelajari.', 'KBM formal, diskusi makna, dan catatan belajar.', 2, 'PER_MINGGU'),
    (@ppg_versi, 'PRAREMAJA_1', 1, 'MAKNA_HADITS', 'HIMPUNAN_SHOLAH', 'Makna Kitab Sholah bagian awal',
        'Menjelaskan kembali pokok makna bagian yang dibahas.', 'KBM formal dengan telaah teks dan diskusi contoh.', 2, 'PER_MINGGU'),
    (@ppg_versi, 'PRAREMAJA_1', 1, 'HAFALAN', 'SURAT_PENDEK', 'Hafalan surat pilihan semester 1',
        'Menyetorkan surat yang dicantumkan dalam rincian target.', 'KBM formal dan tasmi individual.', 2, 'PER_MINGGU'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'BACAAN', 'BACAAN_MUSHAF', 'Bacaan Juz 14–15',
        'Membaca bagian lanjutan dengan makhraj dan tajwid yang diperiksa.', 'KBM formal dan setoran bacaan.', 1, 'PER_MINGGU'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'MAKNA_QURAN', 'MAKNA_MUSHAF', 'Makna Juz 2',
        'Menjelaskan makna bagian yang telah dipelajari dengan contoh sederhana.', 'KBM formal, diskusi makna, dan presentasi singkat.', 2, 'PER_MINGGU'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'MAKNA_HADITS', 'HIMPUNAN_SHOLAH', 'Makna Kitab Sholah bagian lanjutan',
        'Merangkum pokok makna dan contoh penerapan bagian lanjutan.', 'KBM formal dengan diskusi kasus sederhana.', 2, 'PER_MINGGU'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'HAFALAN', 'SURAT_PENDEK', 'Hafalan surat pilihan semester 2',
        'Menyetorkan surat lanjutan dan menjaga hafalan sebelumnya.', 'KBM formal, tasmi individual, dan menderes hafalan.', 2, 'PER_MINGGU');

INSERT INTO mst_target_materi
    (kurikulum_id, jenjang_kode, semester, kode_target, materi_kode, judul, target_capaian, strategi_penyampaian)
VALUES
    (@ppg_versi, 'PRAREMAJA_1', 1, 'IBADAH', 'WUDHU', 'Praktik wudhu',
        'Mempraktikkan urutan wudhu dan menjelaskan salah satu pembatalnya.', 'Demonstrasi, unjuk kerja, dan umpan balik.'),
    (@ppg_versi, 'PRAREMAJA_1', 1, 'AKHLAK', 'JUJUR', 'Tanggung jawab dalam tugas',
        'Melaporkan pelaksanaan tugas sesuai yang dikerjakan.', 'Pembiasaan dan refleksi pada kegiatan PROGRES.'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'ADAB', 'ADAB_HARIAN', 'Adab diskusi',
        'Menyampaikan pendapat dan menanggapi teman dengan santun.', 'Simulasi diskusi dan Nasehat 5 Unsur satu kali sebulan.'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'MANDIRI', 'MANDIRI_KELOMPOK', 'Tanggung jawab perlengkapan',
        'Menyiapkan, memeriksa, dan mengembalikan perlengkapan sesuai tugas.', 'Praktik saat kegiatan Sako Pramuka.'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'ORAS', 'SENAM', 'Senam bersama',
        'Mengikuti pemanasan dan pendinginan dengan urutan yang benar.', 'Kegiatan ekstra ORAS.');

-- Satu target dapat memiliki beberapa rentang Juz atau surat yang terpisah.
INSERT INTO mst_target_rincian_materi (target_id, urutan, jenis, nomor_mulai, nomor_sampai, keterangan)
SELECT t.id, d.urutan, d.jenis, d.awal, d.akhir, d.catatan
FROM mst_target_materi t
INNER JOIN (
    SELECT 1 AS semester, 'BACAAN' AS kode_target, 1 AS urutan, 'JUZ' AS jenis, 12 AS awal, 13 AS akhir, NULL AS catatan
    UNION ALL SELECT 2, 'BACAAN', 1, 'JUZ', 14, 15, NULL
    UNION ALL SELECT 1, 'MAKNA_QURAN', 1, 'JUZ', 1, 1, NULL
    UNION ALL SELECT 2, 'MAKNA_QURAN', 1, 'JUZ', 2, 2, NULL
    UNION ALL SELECT 1, 'HAFALAN', 1, 'SURAT', 103, 104, 'Al-Asr sampai Al-Humazah'
    UNION ALL SELECT 1, 'HAFALAN', 2, 'SURAT', 108, 108, 'Al-Kautsar'
    UNION ALL SELECT 2, 'HAFALAN', 1, 'SURAT', 105, 107, 'Al-Fil sampai Al-Maun'
    UNION ALL SELECT 1, 'MAKNA_HADITS', 1, 'RINCIAN', NULL, NULL, 'Bab awal sesuai edisi yang dipakai pengajar'
    UNION ALL SELECT 2, 'MAKNA_HADITS', 1, 'RINCIAN', NULL, NULL, 'Bab lanjutan sesuai edisi yang dipakai pengajar'
) d ON d.semester = t.semester AND d.kode_target = t.kode_target
WHERE t.kurikulum_id = @ppg_versi AND t.jenjang_kode = 'PRAREMAJA_1' AND t.cakupan = 'ACUAN';

-- Satu indikator contoh per domain untuk tiap kombinasi jenjang dan semester.
INSERT INTO mst_indikator_prestasi
    (kurikulum_id, jenjang_kode, semester, kode_indikator, domain_kode, urutan, indikator, metode_penilaian)
VALUES
    (@ppg_versi, 'PAUD', 1, 'ALIM_01', 'ALIM', 1, 'Menyebutkan huruf ketika pengajar menunjukkan lima kartu dari unit yang dipelajari.', 'LISAN'),
    (@ppg_versi, 'PAUD', 1, 'FAQIH_01', 'FAQIH', 1, 'Menunjukkan kapan perlu mencuci tangan sebelum makan melalui gambar kegiatan.', 'LISAN'),
    (@ppg_versi, 'PAUD', 1, 'AKHLAQ_01', 'AKHLAQ', 1, 'Mau berbagi alat mewarnai dengan teman saat kegiatan kelompok.', 'OBSERVASI'),
    (@ppg_versi, 'PAUD', 1, 'ADAB_01', 'ADAB', 1, 'Menunggu giliran saat mengambil perlengkapan kelas.', 'OBSERVASI'),
    (@ppg_versi, 'PAUD', 1, 'MANDIRI_01', 'KEMANDIRIAN', 1, 'Mengembalikan alat tulis ke tempatnya setelah kegiatan selesai.', 'OBSERVASI'),
    (@ppg_versi, 'PAUD', 2, 'ALIM_01', 'ALIM', 1, 'Melafalkan doa sebelum makan saat kegiatan makan bersama.', 'LISAN'),
    (@ppg_versi, 'PAUD', 2, 'FAQIH_01', 'FAQIH', 1, 'Menirukan tahapan wudhu yang dicontohkan pengajar.', 'UNJUK_KERJA'),
    (@ppg_versi, 'PAUD', 2, 'AKHLAQ_01', 'AKHLAQ', 1, 'Menawarkan bantuan saat teman kesulitan merapikan alat belajar.', 'OBSERVASI'),
    (@ppg_versi, 'PAUD', 2, 'ADAB_01', 'ADAB', 1, 'Mengucapkan terima kasih setelah menerima bantuan.', 'OBSERVASI'),
    (@ppg_versi, 'PAUD', 2, 'MANDIRI_01', 'KEMANDIRIAN', 1, 'Menyiapkan perlengkapan menggambar sebelum diminta satu per satu.', 'OBSERVASI'),
    (@ppg_versi, 'PRAREMAJA_1', 1, 'ALIM_01', 'ALIM', 1, 'Membaca bagian yang dipilih pengajar dan memperbaiki bacaan setelah mendapat koreksi.', 'UNJUK_KERJA'),
    (@ppg_versi, 'PRAREMAJA_1', 1, 'FAQIH_01', 'FAQIH', 1, 'Menjelaskan satu contoh pembatal wudhu dan memperagakan urutan wudhu.', 'UNJUK_KERJA'),
    (@ppg_versi, 'PRAREMAJA_1', 1, 'AKHLAQ_01', 'AKHLAQ', 1, 'Melaporkan hasil tugas sesuai pekerjaan yang benar-benar diselesaikan.', 'OBSERVASI'),
    (@ppg_versi, 'PRAREMAJA_1', 1, 'ADAB_01', 'ADAB', 1, 'Meminta izin sebelum meminjam barang milik teman.', 'OBSERVASI'),
    (@ppg_versi, 'PRAREMAJA_1', 1, 'MANDIRI_01', 'KEMANDIRIAN', 1, 'Menyiapkan perlengkapan pribadi sesuai daftar sebelum kegiatan dimulai.', 'OBSERVASI'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'ALIM_01', 'ALIM', 1, 'Menjelaskan kembali pokok makna bagian yang dipilih dari materi semester ini.', 'LISAN'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'FAQIH_01', 'FAQIH', 1, 'Menjelaskan tindakan yang perlu diambil pada satu contoh kasus thaharah.', 'LISAN'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'AKHLAQ_01', 'AKHLAQ', 1, 'Menuntaskan tugas kelompok yang disepakati dan memberi kabar saat ada kendala.', 'OBSERVASI'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'ADAB_01', 'ADAB', 1, 'Menunggu teman selesai berbicara sebelum menanggapi pendapatnya dengan santun.', 'OBSERVASI'),
    (@ppg_versi, 'PRAREMAJA_1', 2, 'MANDIRI_01', 'KEMANDIRIAN', 1, 'Mencatat dan mengembalikan perlengkapan kegiatan sesuai tanggung jawab yang diberikan.', 'OBSERVASI');


-- Referensi materi pilihan. Pemetaan ke kelas dan semester ditetapkan dalam Master Target.
INSERT INTO mst_ppg_materi (kode, komponen_kode, nama) VALUES
    ('TILAWATY_1', 'BACAAN', 'Tilawaty 1'), ('TILAWATY_2', 'BACAAN', 'Tilawaty 2'),
    ('TILAWATY_3', 'BACAAN', 'Tilawaty 3'), ('TILAWATY_4', 'BACAAN', 'Tilawaty 4'),
    ('TILAWATY_5', 'BACAAN', 'Tilawaty 5'), ('TILAWATY_6', 'BACAAN', 'Tilawaty 6'),
    ('MENDERES', 'BACAAN', 'Menderes'),
    ('KITABATY_1', 'MENULIS', 'Kitabaty 1'), ('KITABATY_2', 'MENULIS', 'Kitabaty 2'),
    ('KITABATY_3', 'MENULIS', 'Kitabaty 3'), ('KITABATY_4', 'MENULIS', 'Kitabaty 4'),
    ('PENGENALAN_PEGON', 'MENULIS', 'Pengenalan Pegon'), ('MENULIS_PEGON', 'MENULIS', 'Menulis Pegon'),
    ('HIMPUNAN_ADAB', 'MAKNA_HADITS', 'Kitab Himpunan Adab'),
    ('HIMPUNAN_SHOLATIL_NAWAFIL', 'MAKNA_HADITS', 'Kitab Himpunan Sholatil Nawafil'),
    ('HIMPUNAN_DAAWAT', 'MAKNA_HADITS', 'Kitab Himpunan Daawat'),
    ('HIMPUNAN_ADILAH', 'MAKNA_HADITS', 'Kitab Himpunan Adilah'),
    ('HIMPUNAN_SIFATIL_JANNAH_WANNAR', 'MAKNA_HADITS', 'Kitab Himpunan Sifatil Jannah Wannar'),
    ('HIMPUNAN_JANAIZ', 'MAKNA_HADITS', 'Kitab Himpunan Janaiz'),
    ('HIMPUNAN_IMAROH', 'MAKNA_HADITS', 'Kitab Himpunan Imaroh'),
    ('HIMPUNAN_AHKAM', 'MAKNA_HADITS', 'Kitab Himpunan Ahkam'),
    ('HIMPUNAN_JIHAD', 'MAKNA_HADITS', 'Kitab Himpunan Jihad'),
    ('HIMPUNAN_MANASIK_WAL_JIHAD', 'MAKNA_HADITS', 'Kitab Himpunan Manasik Wal Jihad'),
    ('HIMPUNAN_SHOUM', 'MAKNA_HADITS', 'Kitab Himpunan Shoum'),
    ('HIMPUNAN_NIKAH', 'MAKNA_HADITS', 'Kitab Himpunan Nikah'),
    ('HIMPUNAN_KANZIL_UMAL', 'MAKNA_HADITS', 'Kitab Himpunan Kanzil Umal'),
    ('HIMPUNAN_FAROIDL', 'MAKNA_HADITS', 'Kitab Himpunan Faroidl'),
    ('IBNU_MAJAH_1', 'MAKNA_HADITS', 'Sunan Ibnu Majah Jilid 1'),
    ('IBNU_MAJAH_2', 'MAKNA_HADITS', 'Sunan Ibnu Majah Jilid 2'),
    ('IBNU_MAJAH_3', 'MAKNA_HADITS', 'Sunan Ibnu Majah Jilid 3'),
    ('IBNU_MAJAH_4', 'MAKNA_HADITS', 'Sunan Ibnu Majah Jilid 4'),
    ('SURAT_PILIHAN', 'HAFALAN', 'Surat pilihan'),
    ('ASMAUL_HUSNA', 'HAFALAN', 'Asmaul Husna 1–99'),
    ('DALIL_POKOK', 'HAFALAN', 'Dalil-dalil pokok'),
    ('AQIDAH', 'KEILMUAN', 'Aqidah'), ('SHOLAT', 'KEILMUAN', 'Sholat'), ('PUASA', 'KEILMUAN', 'Puasa'),
    ('MAHRAM_AURAT', 'KEILMUAN', 'Hukum Mahram dan Aurat'),
    ('FAHAM_SURGA_NERAKA', 'KEFAHAMAN', 'Faham Surga Neraka'),
    ('FAHAM_QURAN_HADITS', 'KEFAHAMAN', 'Faham Al-Qur’an dan Al-Hadits'),
    ('FAHAM_JAMAAH', 'KEFAHAMAN', 'Faham Jamaah'),
    ('AKHLAK_KELUARGA', 'AKHLAK', 'Akhlak dalam keluarga'),
    ('AKHLAK_ULIL_AMRI', 'AKHLAK', 'Akhlak kepada Ulil Amri, guru, dan muballigh'),
    ('AKHLAK_MASYARAKAT', 'AKHLAK', 'Akhlak di masyarakat'),
    ('AKHLAK_LINGKUNGAN', 'AKHLAK', 'Akhlak terhadap lingkungan'),
    ('ADAB_RUMAH_TANGGA', 'ADAB', 'Adab berumah tangga'), ('ADAB_KERJA', 'ADAB', 'Adab lingkungan kerja'),
    ('MANDIRI_KELUARGA', 'KEMANDIRIAN', 'Kemandirian dalam keluarga'),
    ('MANDIRI_SEKOLAH', 'KEMANDIRIAN', 'Kemandirian di sekolah'),
    ('KETERAMPILAN_PUTRA', 'KEMANDIRIAN', 'Keterampilan Generus Putra'),
    ('KETERAMPILAN_PUTRI', 'KEMANDIRIAN', 'Keterampilan Generus Putri'),
    ('PERSINAS_ASAD', 'ORAS', 'Persinas ASAD'),
    ('JALAN_SANTAI', 'ORAS', 'Jalan Santai'),
    ('SEPAKBOLA', 'ORAS', 'Sepakbola');
