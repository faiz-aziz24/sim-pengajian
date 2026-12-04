# Panduan SIM-Pengajian v14 pada XAMPP macOS

Ini adalah edisi macOS untuk instalasi pengembangan **lokal**, bukan XAMPP82 Windows. Tidak memakai skrip `.cmd`, PowerShell, atau path `C:\xampp`.

## Lokasi standar

| Elemen | Path |
|---|---|
| Instalasi XAMPP | `/Applications/XAMPP/xamppfiles` |
| Proyek | `/Applications/XAMPP/xamppfiles/htdocs/sim_pengajian_v14` |
| PHP bawaan XAMPP | `/Applications/XAMPP/xamppfiles/bin/php` |
| SQL client | `/Applications/XAMPP/xamppfiles/bin/mysql` (jika tersedia) |
| Apache utama | `/Applications/XAMPP/xamppfiles/etc/httpd.conf` |
| Vhost installer | `/Applications/XAMPP/xamppfiles/etc/extra/sim-pengajian-v14-mac.conf` |
| Config lokal web + CLI | `common/config/local.mac.json` (tidak berada di document root) |
| Yii2 log | `backend/runtime/logs/app.log` |

## Sebelum mulai

1. Instal XAMPP untuk Mac yang memiliki **PHP 8.2+**, aktifkan Apache dan MySQL/MariaDB via XAMPP Manager.
2. Pastikan **Composer 2** tersedia (`composer --version`). Jika belum, instal dari https://getcomposer.org/download/ atau Homebrew (`brew install composer`).
3. **MySQL 8.0+ direkomendasikan**; XAMPP macOS bisa menyertakan MariaDB. Migrasi dibuat untuk MySQL 8; jika menemukan MariaDB, installer memperingatkan dan meminta konfirmasi eksplisit untuk melanjutkan pengujian. Jangan lakukan uji coba pertama pada database produksi.
4. Cadangkan proyek/database lama sebelum menimpa file apa pun. Tidak ada tindakan otomatis menghapus database, tabel, akun existing, atau file InnoDB.
5. Periksa folder XAMPP: `ls /Applications/XAMPP/xamppfiles/bin/php`.

## Instalasi otomatis

Ekstrak ZIP berisi **folder** `sim_pengajian_v14` ke dalam `htdocs`, bukan ke dalam folder `htdocs/sim_pengajian_v14/sim_pengajian_v14`.

Di Terminal:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/sim_pengajian_v14
chmod +x INSTALL-XAMPP-MAC.command CEK-XAMPP-MAC.command
./INSTALL-XAMPP-MAC.command
```

Installer meminta data berikut: port MySQL lokal (umumnya `3306`), nama database (`sim_pengajian`), username aplikasi (`simpengajian`), password akun MySQL, lalu jika perlu akun administrator DB untuk **membuat database/user baru**. Password tidak muncul pada layar. File config yang dihasilkan memiliki izin `0640` dan digunakan oleh Apache maupun terminal. Installer menggunakan `sudo` hanya untuk memberi akses Apache dan mengatur VirtualHost/`/etc/hosts`.

Langkah berikut otomatis dijalankan (jika prasyarat benar):

- `composer install` menggunakan PHP XAMPP lewat `PATH`;
- uji koneksi MySQL sebelum migrasi;
- pembuatan konfigurasi bersama HTTP/CLI (kunci cookie/QR lama dipertahankan jika file config lama masih ada);
- konfigurasi VirtualHost `sim-pengajian.localhost`, tanpa memindahkan document root ke folder proyek;
- migrasi Yii2 (25 tabel utama); seed wilayah **hanya jika tabel kelompok kosong**;
- pembuatan `operator_admin` jika belum ada.

Setelah selesai, restart **Apache** di XAMPP Manager (Stop lalu Start). Akses:

`http://sim-pengajian.localhost/site/login`

Apabila Apache berjalan di `8080`, pilih port itu saat installer ditanya, kemudian gunakan `http://sim-pengajian.localhost:8080/site/login`. Port VirtualHost harus sama dengan `Listen` Apache.

## Instalasi manual bila tidak ingin menjalankan installer

1. Pasang dependencies:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/sim_pengajian_v14
export PATH="/Applications/XAMPP/xamppfiles/bin:$PATH"
composer install
```

2. Buat MySQL database/user menggunakan akun DBA pada MySQL **yang benar** (pastikan host dan port, terutama jika ada Homebrew MySQL):

```sql
CREATE DATABASE IF NOT EXISTS sim_pengajian
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER IF NOT EXISTS 'simpengajian'@'localhost' IDENTIFIED BY 'PASSWORD_KUAT_UNIK';
CREATE USER IF NOT EXISTS 'simpengajian'@'127.0.0.1' IDENTIFIED BY 'PASSWORD_KUAT_UNIK';
GRANT ALL PRIVILEGES ON sim_pengajian.* TO 'simpengajian'@'localhost';
GRANT ALL PRIVILEGES ON sim_pengajian.* TO 'simpengajian'@'127.0.0.1';
```

Jika akun sudah ada, `CREATE USER IF NOT EXISTS` **tidak mengubah passwordnya**. Jangan mengubah akun lama tanpa memastikan penggunaannya.

3. Isi `common/config/local.mac.json` (di luar document root) dengan objek JSON, misalnya:

```json
{
  "APP_ENV": "dev",
  "APP_DEBUG": "1",
  "FORCE_HTTPS": "0",
  "DB_DSN": "mysql:host=127.0.0.1;port=3306;dbname=sim_pengajian;charset=utf8mb4",
  "DB_USER": "simpengajian",
  "DB_PASSWORD": "ISI_PASSWORD_ASLI",
  "COOKIE_VALIDATION_KEY": "ISI_HEX_ACAK_SEPANJANG_64_KARAKTER",
  "FRONTEND_COOKIE_KEY": "ISI_HEX_ACAK_SEPANJANG_64_KARAKTER",
  "QR_SIGNING_KEY": "ISI_HEX_ACAK_SEPANJANG_64_KARAKTER_LAIN"
}
```

Hasilkan tiga kunci **berbeda** lewat:

```bash
/Applications/XAMPP/xamppfiles/bin/php -r 'echo bin2hex(random_bytes(32)), PHP_EOL;'
```

Jangan sertakan JSON config di repository. Pastikan pengguna Apache (`Group` di httpd.conf) bisa membacanya. Otomatisasi installer mengatur permission ini.

4. Buat `VirtualHost` yang mengarah ke `backend/web`, bukan root aplikasi. Contoh Apache (port `80`):

```apache
<VirtualHost *:80>
    ServerName sim-pengajian.localhost
    DocumentRoot "/Applications/XAMPP/xamppfiles/htdocs/sim_pengajian_v14/backend/web"
    <Directory "/Applications/XAMPP/xamppfiles/htdocs/sim_pengajian_v14/backend/web">
        Options FollowSymLinks
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
```

Simpan di `/Applications/XAMPP/xamppfiles/etc/extra/sim-pengajian-v14-mac.conf`, tambahkan `Include` file tersebut ke `httpd.conf`, dan tambahkan ke `/etc/hosts`:

```text
127.0.0.1 sim-pengajian.localhost
```

Pastikan modul Apache `rewrite` dan `headers` aktif; `.htaccess` proyek memerlukan keduanya. Restart Apache.

5. Migrasi dan inisialisasi:

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/sim_pengajian_v14
/Applications/XAMPP/xamppfiles/bin/php tools/check-db-mac.php
/Applications/XAMPP/xamppfiles/bin/php yii migrate --interactive=0
/Applications/XAMPP/xamppfiles/bin/php tools/seed-mac.php
/Applications/XAMPP/xamppfiles/bin/php yii setup/admin operator_admin 1
```

Perintah terakhir meminta kata sandi admin interaktif di terminal; pastikan `kelompok.id = 1` benar. Jika bukan, gunakan ID dari tabel `kelompok`.

## Diagnostik

```bash
cd /Applications/XAMPP/xamppfiles/htdocs/sim_pengajian_v14
./CEK-XAMPP-MAC.command
# atau
lsof -nP -iTCP:3306 -sTCP:LISTEN
/Applications/XAMPP/xamppfiles/bin/php tools/check-db-mac.php
tail -n 80 backend/runtime/logs/app.log
```

Jika koneksi ke `127.0.0.1:3306` ditolak, database mungkin mati, menggunakan port lain, atau berasal dari server Homebrew. XAMPP Mac dapat menjalankan Apache/MySQL di port berbeda dari standar; cek port di XAMPP Manager. HTTP 500 tidak selalu disebabkan masalah database, periksa exception teratas dari log Yii2.

## Batasan

Paket sudah dicek **sintaks** PHP/shell, tetapi belum diuji langsung di mesin macOS dengan Apache, MySQL, Composer, dan XAMPP asli. Tidak ada jaminan migrasi akan berhasil pada MariaDB bawaan XAMPP; gunakan MySQL 8.0+ atau uji migrasi pada database cadangan terpisah. Pengaturan APP_DEBUG=1 hanya untuk lokal, jangan ekspos situs ke jaringan luar. PWA kamera/QR bisa membutuhkan HTTPS pada browser tertentu; localhost dengan hostname khusus tidak selalu dianggap secure context.
