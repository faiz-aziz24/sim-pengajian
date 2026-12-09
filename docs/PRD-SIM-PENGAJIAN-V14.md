# Project Requirements Document SIM Pengajian v14

**Status** Draf untuk validasi pengurus · **Tanggal** 4 Desember 2026

SIM Pengajian membantu pengurus Kelompok, Desa, dan Daerah mengelola data jamaah, kegiatan pengajian, musyawarah, kurikulum, dan infaq dalam satu aplikasi internal. Pengurus bekerja sesuai peran dan wilayah yang ditugaskan. Sebagian alur, seperti presensi, perlu tetap berjalan ketika koneksi di lokasi kegiatan terputus.

Dokumen ini menjadi acuan UAT (*user acceptance testing*) untuk v14. Kriteria penerimaan adalah hasil yang perlu dibuktikan lewat pengujian bersama pengurus. Bagian bertanda **Usulan untuk pilot** memerlukan persetujuan pengurus sebelum dijadikan acuan implementasi.

## Tujuan dan ukuran keberhasilan

- **Presensi dapat direkap setelah kegiatan.** Ukur waktu dari kegiatan selesai hingga rekap siap, jumlah catatan ganda, dan jumlah catatan yang masih tertunda setelah koneksi pulih.
- **Keputusan musyawarah dapat ditelusuri.** Ukur proporsi musyawarah selesai yang memiliki notulensi sah, keputusan, dan rencana tindak lanjut (RTL). Pantau status pengiriman WhatsApp secara terpisah.
- **Jamaah dapat memantau bacaan dan makna.** Cocokkan jumlah ayat atau halaman yang ditandai serta persentasenya dengan catatan jamaah setelah halaman dimuat ulang.
- **Dana bisa direkonsiliasi per pos dan wilayah.** Bandingkan saldo aplikasi dengan catatan kas serta daftar serah terima dan bukti pengeluaran pada akhir periode.

Gunakan hasil pilot sebagai pengukuran awal. Catat waktu penyelesaian, jumlah data yang diuji, dan selisih hasil terhadap catatan pembanding. Pengurus menetapkan target waktu dan volume berdasarkan kondisi lapangan. Skenario penolakan akses di luar wewenang dan pencegahan pencatatan ganda harus lulus.

## Pengguna dan kewenangan

| Pengguna | Pekerjaan utama |
| --- | --- |
| Superadmin Global | Menyiapkan wilayah, akun jamaah, peran operator, dan pos infaq. Mencatat perubahan status jamaah. |
| Kyai | Melihat data jamaah dan mengelola peran operator sesuai wilayah. Kyai Kelompok menambah dan mengubah profil jamaah di kelompoknya. |
| Sekretaris | Menjadwalkan musyawarah, memilih peserta, mengantrekan undangan, mencatat kehadiran, dan mengesahkan notulensi. |
| Operator Kurikulum | Melihat kurikulum PPG serta menjalankan operasional dan monitoring PPG sesuai cakupan dan penugasan. |
| Penerobos | Menjadwalkan pengajian umum pada tingkat penugasan dan mencatat presensi sesuai cakupan wilayah. |
| Ketua Muda-Mudi | Menjadwalkan pengajian Generus pada tingkat penugasan, memilih peserta dari kelas PPG aktif, dan mencatat presensi. |
| Operator Keuangan | Mencatat penerimaan di Kelompok, menyerahkan atau mengonfirmasi penerimaan dana, dan mencatat pengeluaran sesuai tingkat kas. |
| Petugas Ta’aruf | Mengelola kriteria, rekomendasi, dan perkembangan proses secara privat untuk kandidat yang memenuhi syarat dan menyetujui pencantuman. |
| Jamaah dengan akun | Mencatat bacaan dan makna pribadi di **Capaian Mengaji** serta mengelola persetujuan Ta’aruf lewat **Privasi Saya**. |

Satu akun bisa memiliki beberapa peran pada cakupan dan wilayah yang sama. Seluruh peran dalam cakupan tersebut dapat dipakai dari satu sesi. Cakupan yang tersedia adalah Kelompok, Desa, Daerah, dan Global. Global dikhususkan bagi Superadmin. Pusat adalah tingkat tujuan penyaluran infaq, sementara konfirmasi penerimaan di Pusat pada v14 ditangani petugas Keuangan dengan cakupan Daerah atau Superadmin sesuai aturan aplikasi. [Aturan akses](../common/services/ScopeAccess.php) · [Aturan penyaluran](../common/services/InfaqRoutingService.php)

## Ruang lingkup v14

Aplikasi internal mencakup Master Admin, Dashboard, Sekretaris, Capaian Mengaji, Kurikulum & Evaluasi PPG, Presensi, Keuangan, Ta’aruf, serta Laporan dan Kartu QR. Halaman publik terpisah berisi informasi umum tentang aplikasi. Modul khusus Kematian dan Sosial serta laporan konsolidasi Pusat adalah ruang lingkup lanjutan. Peran `KEMATIAN_SOSIAL` sudah tercantum pada daftar peran. Keuangan sudah menyediakan kategori Santunan Kematian dan Bantuan Sosial. [Ringkasan paket](../README.md) · [Halaman publik](../frontend/views/site/index.php)

## Usulan tahap pilot

Mulai dengan satu Desa yang mencakup dua Kelompok dan melibatkan petugas Daerah untuk monitoring PPG dan serah terima infaq. Gunakan akun uji dari luar wilayah untuk memeriksa pembatasan akses. Uji rute ke Pusat dengan transaksi uji dan gunakan data fiktif untuk Ta’aruf sampai kebijakan persetujuan disahkan.

| Tahap | Pelaksana UAT | Syarat lulus |
| --- | --- | --- |
| 1. Data induk dan akses | Superadmin dan perwakilan operator | Wilayah, akun, peran, dan pos siap. Operator dapat membuka semua modul yang ditugaskan pada cakupannya. Alamat publik dapat dibuka tanpa akun dan hanya menampilkan informasi umum. Uji akses lintas wilayah lulus. |
| 2. Presensi dan laporan | Operator Presensi dan perwakilan pengurus | Selesaikan satu kegiatan dari cetak kartu hingga ekspor. Jumlah catatan untuk setiap status cocok dengan catatan pembanding setelah sinkronisasi, termasuk ketika koneksi terputus dan catatan dikirim ulang. |
| 3. Infaq | Petugas Keuangan dari tingkat yang ikut penyaluran | Selesaikan satu siklus penerimaan, penyaluran, pengeluaran dengan nota, dan rekap periode. Cocokkan saldo serta dana dalam perjalanan dengan catatan pembanding per pos dan tingkat kas. |
| 4. Musyawarah dan capaian mengaji | Sekretaris dan perwakilan jamaah | Selesaikan satu musyawarah dari undangan hingga notulensi dan periksa hasil kirim WhatsApp. Uji pencatatan ayat dan halaman dari akun jamaah. |
| 5. Ta’aruf | Petugas Ta’aruf dan perwakilan jamaah | Akun jamaah tanpa peran operator dapat memberi dan mencabut persetujuan. Rekomendasi hanya tersedia bagi kandidat yang memenuhi syarat. Perilaku proses berjalan dan akses catatan sesuai kebijakan yang disahkan. |

Untuk setiap tahap, catat perangkat dan volume data, skenario yang dijalankan, hasil yang diharapkan dan hasil aktual, bukti, serta nama pemeriksa. Tetapkan perwakilan pengurus yang menerima hasil UAT. Jika ada masalah yang membuat data hilang, saldo keliru, atau akses melampaui wewenang, perbaiki masalah dan ulangi skenarionya sebelum memakai modul dengan data nyata.

## Kebutuhan fungsional dan kriteria penerimaan

### F01 Akun, data induk, dan dashboard

Superadmin Global dapat menambah Daerah, Desa, Kelompok atau masjid, akun jamaah, peran, dan pos infaq. Perubahan status jamaah tercatat dalam histori. Dashboard merangkum jumlah jamaah, jadwal pengajian, musyawarah, dan transaksi infaq sesuai cakupan peran aktif.

Master Keluarga menyimpan satu data per nomor KK beserta anggota dan kepala keluarga. KK bersifat opsional pada formulir Jamaah. Superadmin dapat memilih KK yang sudah ada atau memasukkan KK baru dari modal dan menyimpannya bersama data jamaah. Foto profil opsional untuk pendataan. Penggantian foto menambahkan riwayat bertanggal yang tersedia bagi pemilik akun dan Superadmin Global.

- **Uji penerimaan** — Superadmin dapat membuat wilayah dari Daerah hingga Kelompok, membuat akun, dan memberi akun tersebut dua peran di wilayah yang sama. Akun dapat membuka kedua modul dalam satu sesi. Penugasan peran baru dengan cakupan atau wilayah berbeda ditolak.
- **Uji penerimaan** — Operator yang mencoba membuka atau mengubah data di wilayah di luar penugasannya ditolak. Setelah Superadmin mengubah status jamaah menjadi nonaktif melalui mutasi, histori menyimpan status lama dan baru, lalu akun tersebut kehilangan akses.

[Master Admin](../backend/controllers/AdminController.php) · [Akun dan peran](../backend/controllers/SiteController.php) · [Dashboard](../backend/controllers/DashboardController.php)

### F01a Jamaah dan dashboard Kyai

Kyai Kelompok dapat menambah dan mengubah profil jamaah di kelompok penugasannya, serta membuat akun login opsional dengan username unik dan kata sandi awal yang disimpan dalam bentuk hash. Pengelolaan kredensial yang sudah ada dan akun dengan peran Kyai, Superadmin, atau cakupan di luar kelompok menjadi wewenang Superadmin. Kyai Desa dan Kyai Daerah dapat melihat daftar dan detail jamaah di wilayahnya. Dashboard menampilkan jumlah jamaah, jadwal pengajian mendatang yang mencakup wilayahnya, undangan musyawarah untuk akun Kyai sendiri, serta jumlah transaksi infaq bulan berjalan berdasarkan wilayah jamaah.

- **Uji penerimaan** — Buat satu Kyai di tiap tingkat. Pastikan daftar dan detail mengikuti wilayah, serta hanya Kyai Kelompok yang dapat menyimpan profil jamaah dalam kelompoknya. Kirim undangan kepada akun Kyai dan akun lain, lalu periksa agenda yang muncul di masing-masing dashboard.

Menu **Peran Operator** dapat digunakan Kyai untuk menambah, mengubah, dan menghapus penugasan operator di wilayahnya dan wilayah bawahannya. Penugasan Kyai dikelola berjenjang. Superadmin Global menunjuk Kyai Daerah, Kyai Daerah menunjuk Kyai Desa di daerahnya, dan Kyai Desa menunjuk Kyai Kelompok di desanya. Superadmin Global mengelola penugasan Superadmin.

- **Uji penerimaan** — Uji penunjukan Kyai satu tingkat ke bawah dan kelola peran operator di wilayah sendiri. Uji penolakan saat memilih wilayah lain, memberi peran Superadmin sebagai Kyai, atau mengubah penugasan Kyai di luar jenjang yang berwenang.

### F02 Musyawarah dan notulensi

Sekretaris membuat agenda, memilih peserta, mengantrekan undangan WhatsApp, dan mencatat status Hadir, Izin, atau Alpa. Draf notulensi memuat pembahasan, keputusan, serta RTL. Setelah pengesahan, sistem menandai musyawarah selesai dan mengantrekan ringkasan untuk peserta aktif dengan nomor telepon.

- **Uji penerimaan** — Simpan draf dan pastikan antrean ringkasan masih kosong. Pengesahan mensyaratkan keputusan dan RTL. Setelah pengesahan, notulensi terkunci dan musyawarah berstatus `COMPLETED`.
- **Uji penerimaan** — Pengesahan ulang menghasilkan paling banyak satu entri ringkasan per peserta. Saat gateway gagal, status pengesahan tetap tersimpan dan percobaan pengiriman tercatat. Uji undangan dan ringkasan sebagai dua jenis pesan.

**Usulan untuk pilot** — Sekretaris dapat memeriksa hasil kirim per peserta dan membedakan pesan yang masuk antrean, sudah dikirim, dan gagal. Jika keputusan atau RTL yang sudah sah perlu dikoreksi, tambahkan koreksi yang merujuk notulensi asli. Pengurus menetapkan pihak yang boleh mengesahkan koreksi dan kapan ringkasan pembaruan dikirim.

- **Uji penerimaan usulan** — Buat kiriman yang gagal pada pengujian gateway dan periksa bahwa sekretaris dapat mengenali penerima serta kegagalannya tanpa mengulang pengesahan. Setelah koreksi RTL disahkan, tampilan musyawarah memperlihatkan naskah awal, koreksi, serta identitas dan waktu pengesahan koreksi.

[Alur Sekretaris](../backend/controllers/SekretarisController.php) · [Pengesahan dan antrean](../common/services/MusyawarahService.php) · [Worker WhatsApp](../console/controllers/WaQueueController.php)

### F03 Capaian Mengaji

Setiap jamaah dengan akun dapat menandai capaian mengajinya sendiri. Tilawati dicatat per halaman tiap jilid. Al-Qur’an dicatat per ayat dalam satu surat. Kumpulan Hadis dan Kutubus Sittah dicatat per halaman tiap kitab. Superadmin mengelola katalog bersama, termasuk edisi dan jumlah halaman. Skor Materi Ta’aruf memakai persentase total ayat dan halaman yang ditandai terhadap seluruh ayat Al-Qur’an dan halaman katalog bersama.

- **Uji penerimaan** — Tandai ayat 1, 2, dan 5 dari Al-Fatihah. Pastikan daftar surat dan rincian sama-sama menampilkan 42,9% serta filter Belum menampilkan ayat 3, 4, 6, dan 7. Lepas tanda satu ayat dan muat ulang halaman untuk memeriksa hasilnya.
- **Uji penerimaan** — Sebagai Superadmin, tambahkan kitab dengan edisi dan jumlah halaman. Masuk sebagai jamaah dan tandai beberapa halaman pada kitab tersebut. Pastikan jamaah lain melihat kitab yang sama dengan checklist masing-masing. Permintaan langsung dari akun jamaah untuk menambah materi ditolak.

[Capaian Mengaji](../backend/controllers/KurikulumController.php) · [Perhitungan skor materi Ta’aruf](../common/services/TaarufService.php)

### F03a Kurikulum & Evaluasi PPG

Modul PPG menyediakan master 17 jenjang dalam 4 fase, Semester 1 dan 2, katalog materi Tri Sukses Generus, dan lima domain indikator rapor. Pengelolaan Master Target, Indikator Rapor, Katalog Materi, dan Versi Kurikulum menjadi wewenang Superadmin Global. Operator Kurikulum melihat daftar dan rincian data master. Jika ada target wilayah yang sudah tersimpan, target Kelompok didahulukan, disusul target Daerah dan acuan.

- **Uji penerimaan** — Masuk sebagai Operator Kurikulum dan pilih versi, jenjang, serta semester. Buka rincian target melalui tombol Lihat. Pastikan permintaan tambah, ubah, dan hapus melalui URL langsung ditolak. Masuk sebagai Superadmin Global untuk mengelola data master.
- **Uji penerimaan** — Simpan target dengan strategi, basis JPL, dan rincian Tilawaty, Al-Qur’an, Kumpulan Hadis, Kutubus Sittah, atau Rincian Teks. Periksa batas surat dan ayat untuk juz, rentang ayat pada satu surat, serta rentang halaman untuk Tilawaty dan kitab hadis. Verifikasi bahwa indikator rapor dikelompokkan per jenjang, semester, dan domain. Contoh PAUD dan Praremaja 1 berstatus draf untuk pemeriksaan pedoman.

**Operasional kelas PPG.** Superadmin menerbitkan versi kurikulum dan mengaktifkan satu periode tahun ajaran dan semester. Pengelola Kelompok membuat kelas, menetapkan wali atau muballigh dari kelompok yang sama, lalu menautkan jamaah aktif berstatus Belum Menikah. Setiap jamaah memiliki paling banyak satu kelas per periode. Saat kelas dibuat, target efektif dan indikator disalin sebagai acuan kelas. Acuan dapat disegarkan sebelum jurnal, progres, atau nilai dicatat.

- **Uji penerimaan** — Plot beberapa generus sekaligus. Uji penolakan jamaah di luar kelompok, jamaah menikah atau pernah menikah menurut status tersimpan, dan jamaah yang sudah diplotting di kelas lain pada semester yang sama. Pengampu yang ditugaskan dapat membuka kelas dan mengisi jurnal serta matriks dari akunnya.
- **Uji penerimaan** — Catat jurnal harian untuk target kelas dan jurnal mingguan untuk kegiatan suplementer. Perbarui progres Hafalan, Bacaan, atau Makna melalui matriks Belum Mulai, Proses, dan Lancar/Tuntas. Masukkan nilai Likert 1–5 pada beberapa generus sekaligus dan periksa hasil setelah halaman dimuat ulang. Satu sel di luar kelas atau di luar skala membatalkan seluruh penyimpanan. Periode nonaktif tersedia untuk membaca catatan.

**Monitoring dan rapor.** Operator Kurikulum memantau persentase Bacaan, Makna, dan Hafalan di wilayah tugasnya. Ketuntasan dihitung dari butir Lancar/Tuntas dibandingkan seluruh pasangan generus dan butir yang ditugaskan. Grafik membandingkan rata-rata nilai terisi per domain, jenjang atau fase, dan semester. Indikator dengan skor 1–2 ditampilkan dalam bentuk agregat untuk pembinaan.

- **Uji penerimaan** — Unduh Lembar Prestasi per generus dari kelas. PDF menampilkan identitas, kolom skor 5–1, rekap per aspek, presensi pengajian, catatan perkembangan, dan tiga kolom tanda tangan. Rekap Hadir, Izin, Sakit, dan Alpa mengikuti tanggal jadwal dalam periode kelas dan mengecualikan kegiatan yang dibatalkan. PDF ditandai draf sampai semua indikator di kelima aspek terisi. Predikat memakai pembulatan rata-rata dari lima aspek berbobot sama. Periksa bahwa akses ke laporan dan PDF mengikuti wilayah serta penugasan kelas.

[Master PPG](../backend/controllers/PpgController.php) · [Skema](../console/migrations/ppg/schema.sql) · [Data awal](../console/migrations/ppg/seed.sql) · [Monitoring dan rapor](../backend/controllers/PpgLaporanController.php)

### F04 Jadwal pengajian dan presensi

Jadwal dapat memuat beberapa sesi dengan pemateri opsional dari data jamaah. Sesi Al-Qur’an dan Hadis memakai peran **Mubaligh Setempat** atau **Mubaligh Tugasan** dengan cakupan yang menaungi agenda, termasuk tingkat induk. Pilihan pemateri menunjukkan kategori Mubaligh. Ceramah memakai jamaah aktif dengan peran operator yang sesuai wilayah agenda. Setiap jamaah muncul sekali dalam pencarian. Sesi Lainnya dapat memakai jamaah aktif di wilayah agenda yang berusia minimal 17 tahun pada tanggal pengajian. Sistem menolak penugasan pada agenda lain yang waktunya tumpang tindih. Pemeriksaan memakai jam mulai dan selesai agenda. Jadwal lama mempertahankan nama pemateri melalui referensi ke jamaah.

- **Uji penerimaan** — Pilih Mubaligh Desa pada jadwal Kelompok di desanya. Pastikan ia dikecualikan dari pencarian dan ditolak saat penyimpanan apabila sudah mengisi agenda lain di waktu yang sama. Pastikan operator dengan beberapa peran muncul sekali ketika memilih pemateri Ceramah dan jamaah yang genap 17 tahun pada hari agenda dapat dipilih untuk Lainnya.

Penerobos mengelola pengajian umum. Ketua Muda-Mudi mengelola pengajian Generus dan memilih peserta dari kelas PPG periode aktif dari PAUD sampai Pra Nikah. Agenda menyimpan daftar pesertanya. Pemilihan peserta baru mengikuti kelas yang aktif saat pemilihan. Tingkat dan wilayah agenda mengikuti peran operator dengan masjid Kelompok terisi otomatis. Operator Desa dan Daerah memilih masjid dalam wilayahnya.

Operator yang berwenang membuka agenda dan memilih Hadir, Izin, Sakit, atau Alpa. Presensi manual, pemindaian QR, dan sinkronisasi offline untuk agenda Generus memakai daftar peserta yang sama. Pemindai mencatat status Hadir. Catatan QR yang tertunda dapat disinkronkan setelah koneksi pulih.

- **Uji penerimaan** — Buat agenda Generus sebagai Ketua Muda-Mudi Desa. Uji penolakan agenda Kelompok dari akun tersebut. Pilih Generus dari jenjang dan kelompok berbeda dalam Desa yang sama. Uji bahwa jamaah yang belum masuk kelas PPG dan Generus yang belum dipilih tidak bisa dipresensi. Pastikan akun Penerobos memiliki akses ke agenda umum sesuai wilayah.

- **Uji penerimaan** — Pindai QR untuk jamaah dalam cakupan dan periksa bahwa status Hadir langsung tercatat. Setiap jamaah memiliki satu catatan per jadwal. Pemindaian ulang atau pengiriman ulang antrean mempertahankan catatan yang tersimpan. Token tidak sah dan presensi pada jadwal yang dibatalkan ditolak.
- **Uji penerimaan** — Buka halaman pindai saat online, putuskan koneksi, dan catat presensi. Setelah koneksi pulih, catatan yang diterima server tampil di daftar dan hilang dari antrean perangkat. Cabut izin kamera untuk memeriksa bahwa input token tetap dapat digunakan.
- **Uji penerimaan** — Buka QR Saya dari akun jamaah. Uji pencarian nama pada agenda Kelompok, Desa, dan Daerah. Pilih salah satu status secara manual, lalu pindai QR jamaah yang sama dan periksa bahwa hanya ada satu catatan. Percobaan mencatat jamaah di luar wilayah agenda ditolak.

**Usulan untuk pilot** — Operator Presensi yang ditugaskan boleh mengubah status yang salah dengan mencatat alasannya. Simpan status lama dan baru, pelaku, dan waktu koreksi. Pengiriman ulang catatan lama mempertahankan hasil koreksi. Jika sinkronisasi menolak suatu catatan, tampilkan alasan dan beri operator cara menanganinya.

- **Uji penerimaan usulan** — Ubah satu catatan Sakit menjadi Izin. Periksa histori koreksi dan pastikan daftar serta ekspor menampilkan satu baris berstatus Izin, termasuk setelah catatan awal dikirim ulang.
- **Uji penerimaan usulan** — Gunakan volume kegiatan terbesar di wilayah pilot. Jika antrean bisa melebihi 100 catatan, uji sinkronisasi 101 catatan sah dalam beberapa permintaan, termasuk percobaan ulang setelah koneksi putus di tengah proses. Setiap catatan harus muncul satu kali. Uji juga satu token tidak sah dan periksa bahwa alasan penolakan terlihat.

[Validasi presensi](../common/services/PresensiSyncService.php) · [Antrean perangkat](../backend/web/js/presensi-offline.js)

### F05 Penerimaan, penyaluran, dan pengeluaran infaq

Superadmin Global membuat Pos Infaq per Daerah. Sistem menetapkan kode dengan urutan tersendiri per tingkat penerima akhir di seluruh Daerah (`KLP-001`, `DS-001`, `DRH-001`, atau `PST-001`). Daerah dan tingkat penerima akhir terkunci setelah pos digunakan untuk transaksi.

Operator Keuangan Kelompok mencatat shodaqoh berdasarkan jamaah dan pos. Untuk pos dengan tujuan di atas Kelompok, sistem membuat penyaluran melalui Desa dan, sesuai tujuan, Daerah serta Pusat. Desa dan Kelompok pada jalur penyaluran mengikuti wilayah jamaah. Setiap tahap bergerak dari `PENDING` ke `DISERAHKAN` lalu `DITERIMA`. Pengeluaran mengurangi saldo pada pos dan tingkat kas terkait dan memerlukan nota PDF, JPEG, atau PNG dengan ukuran maksimal 5 MB.

Menu Keuangan memisahkan **Catat Sodaqoh** dan **Pengeluaran Kas**. Kedua daftar dan tab Penyaluran Berjenjang memakai DataTables. Penerimaan dapat dikoreksi atau dihapus selama dana belum diserahkan dan saldo mencukupi. Setelah penyerahan, periode dan keterangan masih bisa diperbarui. Pengeluaran kas ditambah atau diedit melalui dialog di halaman daftar. Pos Infaq yang dapat dipilih mengikuti tingkat penerima akhir dan wilayah kas. Tingkat dan wilayah kas operator terisi dari penugasan. Superadmin Global memilih tingkat dan wilayahnya mengikuti asal jamaah akun tersebut untuk pengeluaran baru.

**Program Infaq** mengatur pos penerima, wilayah, periode, dan skema kontribusi. Bendahara Kelompok mengesahkan tagihan jamaah menggunakan acuan IR terakhir yang berlaku. Acuan tersimpan bersama tagihan. Target per Kelompok dapat dibagi menurut bobot golongan dengan pembulatan ke atas. Pokok, selisih kas Kelompok, dana bantuan, dan kontribusi sukarela dicatat terpisah. Jamaah melihat rincian pembayaran pada **Tagihan Saya**. Desa dan Daerah melihat rekap per Kelompok. Program rutin disahkan untuk tiap periode yang dibuat oleh petugas.

**Infaq Pengajian** menerima beberapa baris infaq per sesi. Operator Keuangan mencatat penerimaan pada tingkat dan wilayah agenda. Pos dapat berakhir di tingkat asal atau yang lebih tinggi. Program dan sesi menggunakan **Penyaluran Berjenjang** untuk mencatat penyerahan dan konfirmasi penerimaan dana.

- **Uji penerimaan** — Sahkan target Rp2 juta yang menghasilkan selisih pembulatan Rp15.000. Pastikan perubahan IR berikutnya tidak mengubah tagihan lama. Catat cicilan, dana bantuan, alokasi pada tagihan lain, dan infaq sukarela jamaah tanpa tagihan. Uji penerimaan dua pos pada satu sesi agenda Desa serta penyaluran dari Desa ke Daerah.

- **Uji penerimaan** — Penerimaan yang dikirim ulang dengan referensi transaksi sama menghasilkan satu transaksi. Untuk pos tujuan Pusat, konfirmasi penerimaan Desa dan Daerah masing-masing membuat satu tahap berikutnya. Petugas tujuan dapat mengonfirmasi setelah penyerahan tercatat.
- **Uji penerimaan** — Pengeluaran melebihi saldo atau tanpa nota yang valid ditolak. Setelah pengeluaran sah dicatat, saldo berkurang sesuai nominal. Unduhan nota hanya tersedia untuk pengguna dengan peran dan cakupan yang sesuai.
- **Uji penerimaan** — Hapus penerimaan yang salah pos saat rute masih `PENDING`, lalu catat pada pos yang benar. Pastikan rute lama hilang dari daftar dan saldo hanya memuat transaksi pengganti.

**Usulan untuk pilot** — Setelah dana diserahkan, sediakan koreksi melalui penyesuaian yang merujuk transaksi asal. Simpan alasan, pihak yang menyetujui, dan waktu koreksi. Jika pihak asal dan tujuan mencatat nominal berbeda, selisih diselesaikan sebelum tahap berikutnya dibuat.

Rekap periode memuat saldo awal, penerimaan yang tercatat, dana yang diserahkan, pengeluaran, penyesuaian, dan saldo akhir per pos serta tingkat kas. Dana yang sudah diserahkan dan menunggu konfirmasi ditampilkan sebagai dana dalam perjalanan. Petugas yang ditunjuk pengurus memeriksa rekap terhadap catatan kas dan bukti serah terima sebelum menutup periode.

- **Uji penerimaan usulan** — Simulasikan selisih saat penerimaan dan pastikan sistem menahan rute berikutnya sampai selisih diselesaikan. Uji penyesuaian atas transaksi yang sudah diterima, lalu cocokkan histori, saldo akhir, dan dana dalam perjalanan pada setiap tingkat dengan bukti yang sesuai. Pengajuan penyesuaian yang dikirim ulang tidak membukukan koreksi ganda.

[Aturan kas dan penyaluran](../common/services/InfaqRoutingService.php) · [Bukti pengeluaran](../backend/controllers/KeuanganController.php)

### F06 Persetujuan dan proses Ta’aruf

Jamaah berusia 18 tahun ke atas memberi persetujuan melalui **Privasi Saya** dengan mengisi rentang usia pasangan, persentase minimal presensi, dan persentase minimal Capaian Mengaji. Persetujuan dapat dicabut melalui halaman yang sama. Calon tampil jika aktif, belum menikah, memiliki foto profil aktif, memberikan persetujuan, dan melengkapi kriteria pribadi. Setelah petugas memilih salah satu calon, daftar lawan jenis diurutkan dari persentase kecocokan tertinggi. Persentase dihitung dari jumlah kriteria yang terpenuhi dibagi enam, dengan tiga kriteria berbobot sama dari masing-masing pihak. Calon dengan kecocokan di bawah 100% tetap dapat dipilih. Jamaah satu KK dikecualikan. Skor yang dipakai v14 terdiri dari presensi 35%, Capaian Mengaji 35%, dan kedisiplinan shodaqoh rutin 30%. Komponen terakhir memakai jumlah bulan tercatat untuk jamaah berpenghasilan dan memberi skor penuh bagi jamaah tanpa penghasilan. Nominal sumbangan dikecualikan dari perhitungan.

- **Uji penerimaan** — Kandidat yang belum dewasa, nonaktif, sudah menikah, tanpa persetujuan atau foto profil aktif, atau di luar cakupan petugas tidak muncul pada daftar yang bersangkutan. Setelah persetujuan dicabut, kandidat tidak dapat digunakan untuk rekomendasi baru.
- **Uji penerimaan** — Login sebagai jamaah dewasa tanpa peran operator, unggah foto, dan periksa bahwa persetujuan memerlukan kriteria lengkap. Simpan kriteria, lalu cabut persetujuan. Ganti foto dan periksa riwayatnya dari akun pemilik.
Tab **Jamaah Siap Ta’aruf** menampilkan laki-laki dan perempuan dalam satu daftar. **Detail** memuat data diri serta anggota keluarga dalam cakupan petugas. **Riwayat** menampilkan pasangan terdahulu, tahap terakhir, serta alasan dan pihak yang membatalkan jika tercatat. Begitu rekomendasi disimpan, kedua calon disembunyikan dari daftar dan Select2 sampai proses dibatalkan. Calon dapat tampil kembali jika masih memenuhi syarat. Tab **Timeline Proses Rahasia** menampilkan detail pasangan, tindakan sesuai tahap, serta waktu, petugas, dan catatan pada setiap perpindahan tahap yang dicatat.

Setelah `DISETUJUI`, petugas dapat mencatat tanggal akad atau membatalkan dengan alasan dan pihak pengambil keputusan. Pencatatan akad menutup proses dengan status `MENIKAH` dan memperbarui status pernikahan kedua jamaah. Keanggotaan KK yang ada tetap tercatat. Timeline menampilkan **Menunggu KK baru** sampai nomor KK bersama tersedia dan kedua jamaah ditempatkan pada KK tersebut melalui Master Keluarga dan Master Jamaah.

- **Uji penerimaan** — Pilih calon pria lalu ulangi dari calon wanita. Calon tampil dari persentase kecocokan tertinggi ke terendah. Simpan pasangan dengan kecocokan di bawah 100% sebagai `REKOMENDASI`. Pastikan pasangan satu KK dikecualikan dari daftar dan ditolak saat disimpan. Lanjutkan hingga `DISETUJUI`, lalu uji pencatatan akad dan perubahan status kedua jamaah tanpa memindah KK. Pada proses lain, uji pembatalan dan tampilkan alasannya pada riwayat calon. Catatan pembina dan keputusan hanya dapat diakses petugas berwenang.

**Usulan untuk pilot** — Saat salah satu pihak mencabut persetujuan, hentikan kemajuan proses aktif dan beri petugas berwenang cara menutupnya. Batasi akses riwayat proses sesuai kebijakan retensi yang disahkan pengurus.

- **Uji penerimaan usulan** — Cabut persetujuan salah satu kandidat pada tahap `PENGAJUAN`. Pastikan rekomendasi baru dan kelanjutan kasus tersebut ditolak serta petugas berwenang dapat menutup kasus sesuai prosedur.

[Persetujuan akun](../backend/controllers/SiteController.php) · [Layout backend](../backend/views/layouts/main.php) · [Kandidat dan skor](../common/services/TaarufService.php) · [Proses Ta’aruf](../backend/controllers/TaarufController.php)

### F07 Laporan dan kartu jamaah

Petugas Presensi dan Kurikulum dapat mengekspor laporan Presensi. Sekretaris dan Kurikulum dapat mengekspor laporan Musyawarah. Petugas Keuangan dapat mengekspor laporan Infaq. Superadmin dapat mengakses ketiganya sesuai cakupan. Semua laporan tersedia dalam PDF atau Excel, memakai filter rentang tanggal dan cakupan peran, serta dibatasi hingga 10.000 baris data. Petugas Presensi, Sekretaris, atau Superadmin dapat mencetak kartu jamaah dalam cakupannya. Token QR hanya memuat identitas internal dan tanda tangan verifikasi.

- **Uji penerimaan** — PDF dan Excel dapat dibuka serta memuat baris dalam cakupan dan rentang tanggal pilihan. Untuk rentang kosong, berkas tetap dapat dibuka dan menampilkan judul kolom. Operator tanpa izin, termasuk operator di luar peran Keuangan yang berwenang, ditolak saat meminta laporan Infaq.
- **Uji penerimaan** — Kartu tercetak dapat dibaca pada halaman presensi. Pemeriksaan isi token menunjukkan ID internal dan tanda tangan, tanpa NIK atau nomor telepon.

**Usulan untuk pilot** — Filter rekap presensi mengikuti tanggal mulai kegiatan di zona waktu operasional. Dengan begitu, semua status dari kegiatan yang sama masuk ke periode yang sama saat laporannya diekspor. Saat ini filter memakai waktu pencatatan server, sementara Izin, Sakit, dan Alpa tersimpan tanpa waktu presensi.

- **Uji penerimaan usulan** — Buat satu kegiatan dengan catatan Hadir, Izin, Sakit, dan Alpa. Sinkronkan catatan Hadir sehari setelah kegiatan. Ekspor untuk tanggal kegiatan harus memuat keempat status, dengan jumlah yang sama antara PDF, Excel, dan catatan pembanding.

[Ekspor dan cetak kartu](../backend/controllers/LaporanController.php) · [Format token QR](../common/services/QrCardService.php)

## Kebutuhan operasional dan syarat rilis

| Area | Syarat penerimaan sebelum produksi |
| --- | --- |
| Instalasi | Jalankan migrasi dan inisialisasi akun admin pada PHP 8.2+ dan MySQL 8 dengan dependensi Composer terpasang. Pastikan backend internal dan halaman publik memiliki direktori web terpisah. |
| Keamanan dan privasi | Uji HTTPS, isolasi data lintas peran dan wilayah, akses nota privat, serta pembatasan ekspor. Verifikasi bahwa audit menyimpan pelaku dan perubahan data yang relevan serta menyamarkan atribut sensitif. Tetapkan masa retensi data, termasuk antrean presensi di perangkat dan catatan Ta’aruf. |
| WhatsApp | Pilih provider, konfigurasi adapter, dan jadwalkan worker. Buktikan keberhasilan kirim dan percobaan ulang ketika gateway gagal. Jika kiriman tepat satu kali dibutuhkan, verifikasi dukungan idempotensi dari provider dan adapter. |
| Keandalan data | Uji sinkronisasi setelah koneksi terputus, percobaan pengiriman ulang, penyaluran oleh dua petugas secara bersamaan, dan pemulihan database beserta nota dari cadangan. |
| Kesiapan penggunaan | Uji kamera pada perangkat operator, ekspor pada volume yang disepakati, dan rekonsiliasi kas dengan SOP pengurus. Catat hasil UAT per modul sebelum menyetujui rilisnya. |

[Prasyarat dan checklist QA](../README.md#7-pemeriksaan-sebelum-produksi) · [Audit data](../common/behaviors/AuditBehavior.php) · [Adapter WhatsApp](../common/services/WaGatewayService.php)

## Keputusan yang perlu dikonfirmasi pengurus

1. **Pelaksanaan pilot.** Pilih wilayah, kegiatan uji, perangkat operator, dan penanggung jawab penerimaan hasil UAT. Tetapkan volume data serta batas waktu yang dianggap wajar untuk rekap, verifikasi, dan rekonsiliasi.
2. **Presensi dan laporan.** Sahkan petugas yang boleh mengoreksi presensi serta pemakaian tanggal mulai kegiatan untuk rekap. Tetapkan kapasitas antrean perangkat yang dibutuhkan. Server saat ini menerima hingga 100 catatan per permintaan, sementara browser mengirim seluruh antrean sekaligus. [Batas server](../common/services/PresensiSyncService.php) · [Pengiriman antrean](../backend/web/js/presensi-offline.js)
3. **Infaq.** Tetapkan siapa yang memeriksa selisih, menyetujui pembatalan atau penyesuaian, menerima dana di Pusat, dan menutup periode. Sahkan bukti yang diperlukan untuk masing-masing tindakan. [Aturan penyaluran](../common/services/InfaqRoutingService.php)
4. **Musyawarah.** Tentukan pihak yang mengesahkan koreksi notulensi, penerima ringkasan pembaruan, dan cara sekretaris menindaklanjuti kiriman WhatsApp yang gagal. [Pengesahan notulensi](../common/services/MusyawarahService.php) · [Worker WhatsApp](../console/controllers/WaQueueController.php)
5. **Ta’aruf.** Sahkan aturan pencabutan persetujuan, pihak yang boleh melihat skor dan catatan pembina, masa retensi, serta komponen skor yang layak digunakan. Presensi dan shodaqoh rutin memakai rentang 12 bulan. Skor Materi memakai seluruh checklist Capaian Mengaji terhadap katalog bersama saat dihitung. Konfirmasi apakah kedisiplinan shodaqoh tetap dipakai. [Aturan operasional](../README.md#4-proses-operasional) · [Perhitungan skor](../common/services/TaarufService.php)

## Status verifikasi

Pemeriksaan statis kode v14 yang dicatat pada draf awal lulus untuk 25 model, 25 SearchModel, 25 tabel migrasi, serta sintaks 103 berkas PHP. Pengujian instalasi, integrasi, dan UAT lapangan masih diperlukan. Skenario berlabel usulan akan diuji setelah kebutuhan disahkan dan diterapkan. [Pemeriksaan statis](../tests/verify.php)
