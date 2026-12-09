# SIM-Pengajian v14 — Yii2 Advanced / Tabler UI

> **PENTING — pengguna XAMPP di `C:\xampp82`:** gunakan installer baru [README-XAMPP82.txt](README-XAMPP82.txt) dan [docs/INSTALL-XAMPP82.md](docs/INSTALL-XAMPP82.md). Ekstrak ke `C:\xampp82\htdocs`, lalu klik ganda `INSTALL-XAMPP82.cmd`. Panduan XAMPP lama yang memakai `C:\xampp` tidak berlaku untuk paket ini.


Implementasi kode sumber berdasarkan **SIM-Pengajian Master Blueprint v14** (dokumen terlampir). Paket ini adalah proyek Yii2 dengan pembagian `common`, `backend`, `frontend`, dan `console`, **tanpa folder `vendor`**; dependency harus diunduh pada server yang memiliki akses Composer.

> **Penting:** cetak biru memberi label "24 tabel", tetapi SQL dan daftar modelnya berisi **25 tabel**. Migrasi memasukkan seluruh 25 tabel asli. Perubahan struktur kecil yang ditambahkan untuk operasional dicatat di bawah.
>
> **Status uji:** sintaks PHP dan konsistensi struktur diperiksa secara statis. Tidak ada akses server MySQL 8 dan Composer online pada lingkungan pembuatan, sehingga **belum ada klaim aplikasi telah lolos instalasi, uji integrasi, audit keamanan, atau uji beban produksi**. Jalankan checklist QA sebelum go-live.

## 1. Isi paket

| Lapisan | Isi |
|---|---|
| `console/migrations/` | 1 migrasi Yii2 berisi DDL 25 tabel, foreign key, indeks, dan beberapa kolom tambahan operasional |
| `common/models/` | 25 ActiveRecord, model dasar, IdentityInterface untuk Jamaah |
| `common/search/` | 25 SearchModel dan BaseSearch untuk pencarian serta pembatasan wilayah |
| `common/behaviors/` | AuditBehavior yang mencatat perubahan data dan menyamarkan beberapa atribut sensitif |
| `common/services/` | ScopeAccess, MusyawarahService, InfaqRoutingService, WaGatewayService, TaarufService, QrCardService, PresensiSyncService |
| `backend/controllers/` | Login, role switch, master admin, dashboard, sekretaris, kurikulum, presensi, keuangan, taaruf, laporan |
| `backend/views/` | Tabler UI dashboard dan formulir, draf/pengesahan notulensi, QR presensi, cetak kartu, laporan |
| `backend/web/` | Entry point, Tabler asset registration, JS IndexedDB offline, service worker |
| `console/controllers/` | Setup admin pertama dan WA queue worker |
| `frontend/` | Halaman publik terpisah; tidak membuka data jamaah |

## 2. Prasyarat dan instalasi Linux

- PHP **8.2+** (ekstensi PDO MySQL, mbstring, cURL, fileinfo, GD, ZIP, DOM, XML dan dependensi Composer lain), MySQL **8.0+**, Apache/Nginx dengan HTTPS.
- Composer 2, izin tulis untuk `backend/runtime`, `backend/web/assets`, `console/runtime`.
- Gunakan **document root** `backend/web` untuk operator dan `frontend/web` untuk situs publik melalui virtual host terpisah. **Jangan ekspos root proyek, `.env`, `common`, `console`, `runtime`, atau `vendor`**.

```bash
# Salin dan ekstrak paket ke server, lalu:
cd /var/www/sim_pengajian_v14
composer install --no-dev --optimize-autoloader

# Contoh pembuatan database MySQL 8. Jalankan dengan akun DBA:
mysql -u root -p -e "CREATE DATABASE sim_pengajian CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
# Siapkan DB_USER dengan hak SELECT, INSERT, UPDATE, DELETE, CREATE, ALTER, INDEX, REFERENCES (saat migrasi).

# Ekspor variabel lingkungan dari secret manager / systemd, bukan file konfigurasi yang dapat diakses web.
export APP_ENV=prod
export APP_DEBUG=0
export DB_DSN='mysql:host=127.0.0.1;dbname=sim_pengajian'
export DB_USER='sim_pengajian'
export DB_PASSWORD='<secret>'
export FORCE_HTTPS=1
export COOKIE_VALIDATION_KEY="$(php -r 'echo bin2hex(random_bytes(32));')"
export FRONTEND_COOKIE_KEY="$(php -r 'echo bin2hex(random_bytes(32));')"
export QR_SIGNING_KEY="$(php -r 'echo bin2hex(random_bytes(32));')"

php yii migrate --interactive=0
mysql -u sim_pengajian -p sim_pengajian < docs/bootstrap.sql
php yii setup/admin operator_admin 1
# Password diminta secara interaktif tanpa menampilkan karakter.
```

Konfigurasi lingkungan di atas ilustrasi; **jangan membuat kunci acak baru pada setiap restart**. Simpan kunci secara permanen di secret manager atau systemd `EnvironmentFile` berizin `0600`. `COOKIE_VALIDATION_KEY` dan `FRONTEND_COOKIE_KEY` wajib >=32 karakter pada APP_ENV=prod. `QR_SIGNING_KEY` wajib >=32 karakter pada saat cetak/validasi QR. Mengganti QR_SIGNING_KEY akan membatalkan seluruh QR kartu sebelumnya.

### Konfigurasi VirtualHost

- Operator internal: `https://operator.example.id` → `/var/www/sim_pengajian_v14/backend/web`.
- Publik: `https://pengajian.example.id` → `/var/www/sim_pengajian_v14/frontend/web`.
- `backend/web/.htaccess` dan `frontend/web/.htaccess` berlaku jika Apache mengizinkan `AllowOverride` dan `mod_rewrite`. Untuk Nginx, gunakan `try_files $uri $uri/ /index.php?$query_string` pada masing-masing root.
- Terapkan TLS, HSTS, firewall, pembatasan IP/admin, limit body request dan rate limit login dari reverse proxy. Aktifkan backup terenkripsi dan retensi data sesuai kebijakan organisasi.

## 3. Role dan lingkup

Tabel `operator_roles` menyimpan peran `SEKRETARIS`, `PPG`, `PENEROBOS`, `BENDAHARA`, `KETUA_MUDA_MUDI`, `SEKRETARIS_MUDA_MUDI`, `BENDAHARA_MUDA_MUDI`, `PNKB`, `KEMATIAN_SOSIAL`, `KYAI`, `MUBALIGH_SETEMPAT`, `MUBALIGH_TUGASAN`, dan `SUPERADMIN`. Satu akun dapat memiliki beberapa peran pada cakupan dan wilayah yang sama. Cakupan yang tersedia adalah `KELOMPOK`, `DESA`, `DAERAH`, dan `GLOBAL`. Cakupan `GLOBAL` khusus `SUPERADMIN`. Aplikasi memeriksa peran dan wilayah melalui `ScopeAccess`.

Masuk sebagai Superadmin Global dan buka **Master Admin** untuk mengisi data dan memberi peran operator. Sidebar menampilkan modul sesuai seluruh peran akun pada wilayah tugasnya. Akun lama dengan penugasan di beberapa wilayah masih dapat memilih satu cakupan aktif dari sidebar.

**Konvensi**: URL untuk akses data memakai nama controller dan action Yii2 (`/sekretaris/index`, `/presensi/scan?id=...` dan sejenisnya). Model `Jamaah` merupakan identity login dan memiliki password hash dari `Yii::$app->security`.

## 4. Proses operasional

**Sekretaris**: membuat agenda sesuai tingkat dan wilayah → pilih peserta → antrekan undangan → input notulensi/keputusan/RTL (DRAFT) → klik **Sahkan dan Broadcast WA** → notulensi APPROVED & status musyawarah COMPLETED → kiriman WA disimpan terlebih dahulu di `notification_log`. Worker terjadwal yang melakukan request HTTP ke WA Gateway. Jika gateway mati, transaksi pengesahan tetap aman.

**Kurikulum**: pembuat target wilayah DAERAH; operator kelompok mengusulkan capaian rutin, transfer luar daerah, atau tasm'i mandiri; Desa/Daerah memverifikasi. Nilai masuk skor hanya jika sudah diverifikasi.

**Presensi**: buat jadwal dengan lokasi masjid dan pemateri jamaah opsional → buka Scan / PWA → scan QR atau tempel token → input status. Pada jaringan bermasalah event disimpan di IndexedDB dan disinkronkan setelah online; duplikasi dibatasi oleh `(jadwal_id, jamaah_id)` dan `offline_event_id`. Service worker hanya cache berkas statis, **tidak cache HTML yang memuat informasi pribadi**. BarcodeDetector belum didukung semua browser; gunakan pemindai eksternal sebagai fallback. Sinkronisasi terjadi saat halaman dibuka/online; jangan menghapus data browser sebelum antrean habis.

**Foto profil dan Ta’aruf** menggunakan JPG atau PNG hingga 5 MB dan memerlukan ekstensi GD. Setiap versi foto disimpan di `backend/runtime/private-foto-jamaah`. Sertakan folder ini bersama database saat mencadangkan atau memindahkan aplikasi agar riwayat tetap dapat dibuka.

**Bendahara**: buat master pos → operator Kelompok input shodaqoh per pos → transaksi awal membuat rute Kelompok ke Desa jika tingkat penerima bukan Kelompok → status PENDING → DISERAHKAN → DITERIMA → rute berikutnya otomatis (jika target Daerah/Pusat). Superadmin atau Bendahara tingkat penerima yang menandai `DITERIMA`. Pengeluaran menyimpan PDF/JPEG/PNG maksimum 5 MB pada `backend/runtime/private-nota`, tidak dalam document root; berkas hanya dapat diunduh melalui controller berizin. Saldo kas diperiksa per pos dan wilayah, diserialkan melalui lock database pada baris pos.

**PNKB**: calon harus dewasa (18+), aktif, belum menikah, berstatus siap, dan mengisi persetujuan melalui **Akun Saya → Privasi Saya**. Peringkat memakai Presensi 35%, Capaian Mengaji 35%, dan Kedisiplinan Shodaqoh 30%. Presensi dan shodaqoh memakai rentang 12 bulan. Jumlah nominal sumbangan tidak digunakan atau ditampilkan; untuk jamaah belum berpenghasilan mengikuti aturan pengecualian skor blueprint. Setelah satu calon dipilih, daftar pasangan diurutkan berdasarkan persentase kecocokan kriteria kedua pihak. Calon di bawah 100% tetap dapat dipilih, dan pasangan dari KK yang sama dikecualikan. Ini indikator administratif, **bukan** dasar tunggal penilaian martabat/kelayakan perkawinan. Hak akses dibatasi untuk PNKB dan SUPERADMIN, tanpa halaman publik. Keputusan dan catatan pembina tetap privat.

**Laporan dan kartu**: PDF via mPDF; Excel via PhpSpreadsheet (text disimpan sebagai string untuk mengurangi risiko formula injection); kartu via Endroid QR berisi ID dan HMAC, **bukan NIK atau nomor telepon**. Untuk contoh tautan: `/laporan/export?type=presensi&format=xlsx`, `/laporan/kartu?id=1` (harus login & punya akses yang sah).

## 5. Konfigurasi WA Gateway

Gateway **belum terhubung ke provider tertentu**, karena blueprint tidak menyebut API WA resmi yang digunakan. Adapter menggunakan HTTPS POST JSON:

```json
{"number":"628123456789","message":"..."}
```

Header: `Authorization: Bearer <WA_GATEWAY_TOKEN>`. Adaptasikan `common/services/WaGatewayService.php` jika provider menggunakan field, endpoint, atau format respons lain. Jangan menaruh token pada frontend.

```bash
export WA_GATEWAY_URL='https://gateway-provider.example/api/send'
export WA_GATEWAY_TOKEN='<secret>'
php yii wa-queue/run --limit=50
```

Jadwalkan cron dengan lock tunggal, misalnya setiap menit:

```cron
* * * * * cd /var/www/sim_pengajian_v14 && /usr/bin/flock -n /tmp/sim-pengajian-wa.lock /usr/bin/php yii wa-queue/run --limit=50 >> /var/log/sim-pengajian-wa.log 2>&1
```

Worker mencatat percobaan, backoff, retry maksimum 5 kali, dan pemulihan job macet. Pengiriman dapat menjadi **at-least-once** jika proses mati setelah provider menerima pesan tetapi sebelum status tersimpan; untuk jaminan pengiriman tepat-satu-kali provider harus mendukung idempotency key dan adapter diintegrasikan dengannya.

## 6. Penyesuaian blueprint yang disengaja

1. Tabel tetap **25**, tanpa menghapus satu pun struktur inti dalam dokumen.
2. `jamaah`: tambah `auth_key` untuk autentikasi Yii2 dan `taaruf_consent_at` agar pendaftaran ta'aruf benar-benar opt-in.
3. `operator_roles`: tambah `scope_key` dan unique `(jamaah_id,role_type,scope_key)` karena UNIQUE komposit nullable di MySQL tidak mencegah role duplikat pada scope yang sama.
4. `notulensi_musyawarah`: tambah `status_pengesahan`, `disahkan_by_jamaah_id`, `disahkan_at`, `broadcast_at` agar pengiriman baru berjalan setelah pengesahan eksplisit.
5. `notification_log`: tambah `SENDING` pada ENUM, `dedup_key`, `attempts`, `next_retry_at`.
6. `transaksi_infaq_jamaah`: tambah `client_reference` untuk idempotensi.
7. `presensi_jamaah`: tambah `offline_event_id`, serta Foreign Key `capaian_materi_individu.jadwal_id` yang ada pada skema namun belum ditautkan dalam cetak biru.
8. Skor Ta'aruf dibuat dengan agregasi terpisah untuk menghindari penggandaan skor akibat joins dari presensi/materi/infaq. Skor Materi memakai persentase total ayat dan halaman yang dicentang terhadap seluruh ayat Al-Qur’an dan halaman katalog bersama.
9. Scope `GLOBAL` untuk selain `SUPERADMIN` ditolak; persetujuan pribadi dan usia minimal 18 tahun diterapkan demi kerahasiaan dan pilihan sadar.
10. Blueprint mencantumkan MariaDB/PostgreSQL dalam komentar DDL, tetapi SQL memakai `ENUM` dan konstruksi MySQL. Paket migrasi ini **khusus MySQL 8+**; tidak mengklaim portabilitas ke PostgreSQL.

## 7. Pemeriksaan sebelum produksi

Jalankan terlebih dahulu:

```bash
php tests/verify.php
find common backend frontend console -name '*.php' -print0 | xargs -0 -n1 php -l
php yii migrate/history
```

Lanjutkan dengan pengujian integrasi manual/otomatis yang belum dapat dijalankan pada lingkungan pembuatan:

1. **Migrasi** pada MySQL 8 bersih; uji rollback hanya di DB disposable.
2. **Login dan otorisasi** — Uji login dengan dua peran pada wilayah yang sama, akses kedua modul, penolakan akses lintas wilayah, pencabutan peran, dan akun nonaktif.
3. **Musyawarah**: dokumen DRAFT tidak mengirim WA; APPROVED sekali hanya membuat satu antrean per peserta; undangan dan notulensi terpisah; worker dengan gateway tiruan.
4. **Keuangan**: debit tidak boleh melebihi saldo; 3-hop ke Pusat; dua operator bersamaan tidak menggandakan penerimaan/penyerahan/pengeluaran; validasi bukti nota dan hak akses unduh.
5. **PWA**: offline antrekan 100 event, refresh halaman, login ulang, lalu sync; idempotensi retry; akses kamera dan browser tanpa BarcodeDetector.
6. **Ta'aruf**: consent belum ada / dicabut, usia belum dewasa, tidak aktif, bukan dalam wilayah, kriteria berlawanan, no-match; uji privasi data dan pembatasan ekspor.
7. **Export**: PDF/Excel dengan data kosong, Unicode, formula-string seperti `=1+1`, 10.000 baris; cek Excel dan PDF pada versi package aktual.
8. **Keamanan**: rate limit endpoint login/API, UAT hak akses, kebijakan retensi/audit, penetration test, backup-restore, TLS/HSTS, CSP/CDN self-hosting.

### Catatan kelengkapan

Paket ini berisi **implementasi fungsional awal yang luas**, bukan hasil go-live tersertifikasi. Masih perlu penguatan operasional sebelum dinyatakan siap produksi penuh: pengujian integrasi dan migrasi MySQL nyata, adaptasi WA provider, revisi formulir pemilihan wilayah menjadi dropdown berjenjang, audit keamanan, self-host Tabler assets, tes beban, dan pengujian rekonsiliasi akuntansi sesuai SOP lembaga. Diagram/fitur khusus KEMATIAN_SOSIAL dan workflow laporan konsolidasi tingkat Pusat lebih rinci tidak tercantum sebagai controller wajib pada prompt keluaran; modelnya sudah tersedia, UI dedicated-nya perlu dikembangkan lebih lanjut jika akan digunakan.

## 8. Asal spesifikasi

Dokumen unggahan: `SIM_Pengajian_Dokumen_Cetak_Biru_Lengkap_v1.docx`, Master Blueprint v14. Matriks role terdapat pada Bagian 2; `MusyawarahService`, `InfaqRoutingService`, `TaarufService` dijelaskan Bagian 3; DDL seluruh 25 tabel pada Bagian 4; daftar deliverable pada Bagian 5.



## 9. Instalasi XAMPP pada macOS

Gunakan `INSTALL-XAMPP-MAC.command` dan `docs/INSTALL-XAMPP-MAC.md`.
Aplikasi macOS menggunakan `common/config/local.mac.json` yang dibaca oleh HTTP dan CLI, tidak menggunakan path Windows.
`vendor/` tidak termasuk; installer akan menjalankan Composer.
