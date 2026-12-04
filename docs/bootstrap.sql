-- Contoh data wilayah (FIKTIF). Jalankan setelah migrasi pada database baru.
-- Ganti dengan kode dan wilayah organisasi sebenarnya sebelum go-live.
INSERT INTO daerah (kode_daerah,nama_daerah) VALUES ('D-001','DAERAH CONTOH');
INSERT INTO desa (daerah_id,kode_desa,nama_desa) VALUES (1,'DS-001','DESA CONTOH');
INSERT INTO kelompok (desa_id,kode_kelompok,nama_kelompok,nama_masjid) VALUES (1,'KL-001','KELOMPOK CONTOH','MASJID CONTOH');
