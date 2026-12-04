#!/bin/bash
# SIM-Pengajian v14 — XAMPP for macOS
# Does not delete/overwrite existing MySQL data or reset MySQL users.
set -euo pipefail

XAMPP='/Applications/XAMPP/xamppfiles'
PROJECT="$(cd "$(dirname "$0")" && pwd -P)"
EXPECTED="$XAMPP/htdocs/sim_pengajian_v14"
PHP="$XAMPP/bin/php"
HTTPD_CONF="$XAMPP/etc/httpd.conf"
APACHE_BIN="$XAMPP/bin/httpd"
VHOST_CONF="$XAMPP/etc/extra/sim-pengajian-v14-mac.conf"
CONFIG="$PROJECT/common/config/local.mac.json"
SITE_HOST='sim-pengajian.localhost'
export PATH="$XAMPP/bin:$PATH"

title() { printf '\n========== %s ==========\n' "$*"; }
fatal() { printf '\nERROR: %s\n' "$*" >&2; exit 1; }
ask() { local prompt="$1" default="$2" value; read -r -p "$prompt [$default]: " value || true; printf '%s' "${value:-$default}"; }
ask_secret() { local label="$1"; printf '%s' "$label" >&2; local v=''; IFS= read -r -s v || true; printf '\n' >&2; printf '%s' "$v"; }

if [[ "$(id -u)" -eq 0 ]]; then fatal 'Jangan jalankan seluruh installer menggunakan sudo. Jalankan sebagai akun macOS biasa; installer akan meminta sudo untuk konfigurasi Apache.'; fi
[[ -x "$PHP" ]] || fatal "PHP XAMPP tidak ditemukan: $PHP"
[[ -f "$HTTPD_CONF" ]] || fatal "Apache XAMPP tidak ditemukan: $HTTPD_CONF"
[[ "$PROJECT" == "$EXPECTED" ]] || fatal "Ekstrak proyek ke: $EXPECTED (lokasi saat ini: $PROJECT)"
cd "$PROJECT"
[[ -w "$PROJECT" ]] || fatal 'Tidak ada izin menulis direktori proyek. Periksa kepemilikan folder htdocs terlebih dahulu.'

title 'SIM-PENGAJIAN V14 / INSTALLER XAMPP macOS'
"$PHP" -v | head -n 2
"$PHP" -r 'if (PHP_VERSION_ID < 80200) {fwrite(STDERR,"PHP 8.2 atau lebih baru diperlukan.\n");exit(1);}' || exit 1
"$PHP" -r '$required=["pdo_mysql","curl","mbstring","gd","fileinfo","zip","dom","xml"]; $missing=array_filter($required,fn($s)=>!extension_loaded($s)); if($missing){fwrite(STDERR,"PHP extensions missing: ".implode(", ",$missing)."\n");exit(1);} echo "Ekstensi PHP: OK\n";'
if ! command -v composer >/dev/null 2>&1; then
  fatal 'Composer 2 belum tersedia. Instal dari https://getcomposer.org/download/ atau brew install composer. Pastikan perintah composer berjalan di Terminal.'
fi

title '1 / Composer dependency'
composer install --no-interaction --prefer-dist
[[ -f vendor/yiisoft/yii2/Yii.php ]] || fatal 'Dependensi Yii2 tidak ditemukan setelah composer install'
[[ -d vendor/bower-asset/jquery/dist ]] || fatal 'jQuery tidak tersedia di vendor/bower-asset/jquery/dist'

title '2 / Pemeriksaan MySQL XAMPP'
DB_HOST='127.0.0.1'
DB_PORT="$(ask 'Port MySQL/MariaDB lokal' '3306')"
[[ "$DB_PORT" =~ ^[0-9]+$ ]] && (( DB_PORT >= 1 && DB_PORT <= 65535 )) || fatal 'Port MySQL tidak valid'
"$PHP" -r '$s=@fsockopen("127.0.0.1",(int)$argv[1],$e,$m,3); if (!$s) { fwrite(STDERR,"MySQL tidak menerima koneksi di 127.0.0.1:".$argv[1]." ($m)\n"); exit(1);} fclose($s);' "$DB_PORT" || fatal 'Jalankan MySQL/MariaDB dari XAMPP Manager dahulu. Installer tidak mengubah file database.'
DB_NAME="$(ask 'Nama database' 'sim_pengajian')"
DB_USER="$(ask 'Username database aplikasi' 'simpengajian')"
[[ "$DB_NAME" =~ ^[A-Za-z_][A-Za-z0-9_]{0,63}$ ]] || fatal 'Nama database tidak valid'
[[ "$DB_USER" =~ ^[A-Za-z_][A-Za-z0-9_]{0,31}$ ]] || fatal 'Username database tidak valid'
DB_PASSWORD="$(ask_secret 'Password database aplikasi: ')"
[[ -n "$DB_PASSWORD" ]] || fatal 'Password database aplikasi tidak boleh kosong'
export DB_DSN="mysql:host=127.0.0.1;port=$DB_PORT;dbname=$DB_NAME;charset=utf8mb4"
export DB_USER DB_PASSWORD APP_ENV=dev APP_DEBUG=1 FORCE_HTTPS=0

if ! "$PHP" tools/check-db-mac.php; then
  printf '\nDatabase/user mungkin belum dibuat.\n'
  answer="$(ask 'Coba buat database dan user menggunakan akun DBA MySQL lokal? (y/N)' 'N')"
  if [[ "$answer" != 'y' && "$answer" != 'Y' ]]; then
    fatal 'Koneksi gagal. Periksa akun, database, atau port. Tidak ada data yang diubah.'
  fi
  export SIM_DB_HOST=127.0.0.1 SIM_DB_PORT="$DB_PORT" SIM_DB_NAME="$DB_NAME" SIM_DB_USER="$DB_USER" SIM_DB_PASS="$DB_PASSWORD"
  SIM_DB_ADMIN_USER="$(ask 'Username DBA MySQL' 'root')"
  SIM_DB_ADMIN_PASSWORD="$(ask_secret 'Password DBA MySQL (boleh kosong): ')"
  export SIM_DB_ADMIN_USER SIM_DB_ADMIN_PASSWORD
  "$PHP" tools/provision-db-mac.php || fatal 'Gagal membuat database/user, periksa izin administrator DB'
  unset SIM_DB_ADMIN_PASSWORD SIM_DB_ADMIN_USER
  "$PHP" tools/check-db-mac.php || fatal 'Database masih gagal diakses setelah provisioning'
fi

# MySQL 8 is supported. MariaDB may work, but schema/migrations are not certified for MariaDB.
DB_VERSION="$("$PHP" -r '$p=new PDO(getenv("DB_DSN"),getenv("DB_USER"),getenv("DB_PASSWORD"));echo $p->query("SELECT VERSION()")->fetchColumn();')"
printf 'Versi database: %s\n' "$DB_VERSION"
if [[ "$DB_VERSION" == *MariaDB* || "$DB_VERSION" == *mariadb* ]]; then
  echo 'PERINGATAN: Server Anda MariaDB; migrasi ditargetkan untuk MySQL 8+. Uji pada DB disposable terlebih dahulu.'
  CONFIRM="$(ask 'Tetap lanjut migrasi pada database ini? (ketik LANJUT untuk setuju)' 'BATAL')"
  [[ "$CONFIRM" == 'LANJUT' ]] || fatal 'Instalasi berhenti untuk mencegah perubahan database yang belum teruji'
fi

title '3 / Konfigurasi bersama web dan CLI'
# Atomic, idempotent: keep existing cookie and QR signing keys.
"$PHP" -r '
$path=$argv[1]; $previous=[];
if (is_file($path)) {
  $previous=json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR);
  if(!is_array($previous))throw new RuntimeException("File config rusak");
  copy($path, $path.".bak.".date("Ymd-His"));
}
$key=fn($n)=>isset($previous[$n]) && strlen($previous[$n])>=32 ? $previous[$n] : bin2hex(random_bytes(32));
$data=["APP_ENV"=>"dev","APP_DEBUG"=>"1","FORCE_HTTPS"=>"0","DB_DSN"=>getenv("DB_DSN"),"DB_USER"=>getenv("DB_USER"),"DB_PASSWORD"=>getenv("DB_PASSWORD"),"COOKIE_VALIDATION_KEY"=>$key("COOKIE_VALIDATION_KEY"),"FRONTEND_COOKIE_KEY"=>$key("FRONTEND_COOKIE_KEY"),"QR_SIGNING_KEY"=>$key("QR_SIGNING_KEY")];
$tmp=$path.".tmp.".getmypid();
if(file_put_contents($tmp,json_encode($data,JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES|JSON_THROW_ON_ERROR))===false)throw new RuntimeException("Gagal menulis konfigurasi");
chmod($tmp,0640);rename($tmp,$path);
echo "Konfigurasi lokal tersimpan: ".$path.PHP_EOL;
' "$CONFIG"
# Apache on XAMPP macOS commonly runs as daemon; read actual Group directive.
APACHE_GROUP="$(sed -nE 's/^[[:space:]]*Group[[:space:]]+([[:alnum:]_\-]+).*/\1/p' "$HTTPD_CONF" | head -1)"
APACHE_GROUP="${APACHE_GROUP:-daemon}"
echo "Mengatur izin baca untuk grup Apache ($APACHE_GROUP); macOS mungkin meminta password sudo."
sudo chgrp "$APACHE_GROUP" "$CONFIG" || fatal 'Gagal memberi Apache akses baca file konfigurasi'
chmod 640 "$CONFIG"
for item in backend/runtime backend/web/assets frontend/runtime frontend/web/assets console/runtime; do
  mkdir -p "$item"
  sudo chgrp -R "$APACHE_GROUP" "$item" || fatal "Gagal mengatur grup $item"
  sudo chmod -R ug+rwX "$item" || fatal "Gagal mengatur permission $item"
done

# Never print credentials, never place them inside public web root.
unset DB_PASSWORD

title '4 / Apache VirtualHost dan nama host'
APACHE_PORT="$(ask 'Port Apache XAMPP' '80')"
[[ "$APACHE_PORT" =~ ^[0-9]+$ ]] && (( APACHE_PORT >= 1 && APACHE_PORT <= 65535 )) || fatal 'Port Apache tidak valid'
TMP_VHOST="$(mktemp /tmp/sim-pengajian-vhost.XXXXXX)"
trap 'rm -f "$TMP_VHOST"' EXIT
cat > "$TMP_VHOST" <<EOF
# SIM-Pengajian v14 - XAMPP macOS - localhost only
# Keep XAMPP default dashboard/phpMyAdmin at http://localhost.
<VirtualHost *:$APACHE_PORT>
    ServerName localhost
    DocumentRoot "$XAMPP/htdocs"
    <Directory "$XAMPP/htdocs">
        Options FollowSymLinks
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
<VirtualHost *:$APACHE_PORT>
    ServerName $SITE_HOST
    DocumentRoot "$PROJECT/backend/web"
    <Directory "$PROJECT/backend/web">
        Options FollowSymLinks
        AllowOverride All
        Require local
    </Directory>
</VirtualHost>
EOF
sudo mkdir -p "$XAMPP/etc/extra"
sudo install -m 644 "$TMP_VHOST" "$VHOST_CONF"
if ! grep -Fq "sim-pengajian-v14-mac.conf" "$HTTPD_CONF"; then
  sudo cp -p "$HTTPD_CONF" "$HTTPD_CONF.bak.sim-pengajian.$(date +%Y%m%d-%H%M%S)"
  printf '\nInclude "%s"\n' "$VHOST_CONF" | sudo tee -a "$HTTPD_CONF" >/dev/null
fi
if ! grep -Eq '^[[:space:]]*127\.0\.0\.1[[:space:]]+.*sim-pengajian\.localhost' /etc/hosts; then
  printf '\n127.0.0.1 %s\n' "$SITE_HOST" | sudo tee -a /etc/hosts >/dev/null
fi
if [[ -x "$APACHE_BIN" ]]; then
  "$APACHE_BIN" -t -f "$HTTPD_CONF" || fatal 'Sintaks Apache bermasalah. Lihat pesan di atas dan restore .bak jika perlu.'
else
  echo 'Biner Apache tidak ada di bin/httpd; pemeriksaan httpd -t dilewati.'
fi

title '5 / Migrasi dan data awal'
"$PHP" yii migrate --interactive=0 || fatal 'Migration gagal; jangan hapus tabel. Periksa error migrasi lebih dahulu.'
"$PHP" tools/seed-mac.php

title '6 / SUPERADMIN'
if [[ "$("$PHP" tools/check-admin-mac.php)" == 'ADA' ]]; then
  echo 'Akun operator_admin sudah ada: dilewati, tidak direset.'
else
  GROUP_ID="$(ask 'ID kelompok untuk akun SUPERADMIN (lihat daftar dari seed)' '1')"
  [[ "$GROUP_ID" =~ ^[0-9]+$ ]] || fatal 'ID kelompok harus angka'
  SIM_BOOTSTRAP_PASSWORD="$(ask_secret 'Password baru SUPERADMIN (minimal 12 karakter): ')"
  export SIM_BOOTSTRAP_PASSWORD
  "$PHP" yii setup/admin operator_admin "$GROUP_ID" || fatal 'Pembuatan SUPERADMIN gagal; periksa tabel jamaah, operator_roles dan ID kelompok.'
  unset SIM_BOOTSTRAP_PASSWORD
fi

title 'SELESAI'
if [[ "$APACHE_PORT" == '80' ]]; then
  echo "Restart Apache di XAMPP Manager, lalu buka http://$SITE_HOST/site/login"
else
  echo "Restart Apache di XAMPP Manager, lalu buka http://$SITE_HOST:$APACHE_PORT/site/login"
fi
printf 'Username admin: operator_admin\nDatabase tidak dihapus dan akun lama tidak direset.\n'
