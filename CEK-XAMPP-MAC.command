#!/bin/bash
set -u
X='/Applications/XAMPP/xamppfiles'
PROJECT="$(cd "$(dirname "$0")" && pwd -P)"
echo '=== XAMPP macOS / SIM-Pengajian ==='
[[ -x "$X/bin/php" ]] && "$X/bin/php" -v | head -n 2 || echo "PHP tidak ditemukan di $X/bin/php"
[[ -x "$X/bin/httpd" ]] && "$X/bin/httpd" -t -f "$X/etc/httpd.conf" || echo 'Apache perlu diperiksa di XAMPP Manager'
echo '--- TCP :3306 ---'
(lsof -nP -iTCP:3306 -sTCP:LISTEN || true)
echo '--- TCP :80 ---'
(lsof -nP -iTCP:80 -sTCP:LISTEN || true)
echo '--- TCP :8080 ---'
(lsof -nP -iTCP:8080 -sTCP:LISTEN || true)
echo '--- Database ---'
if [[ -f "$PROJECT/common/config/local.mac.json" && -x "$X/bin/php" ]]; then
  "$X/bin/php" "$PROJECT/tools/check-db-mac.php"
else
  echo 'Belum ada konfigurasi local.mac.json'
fi
echo '--- Last Yii errors ---'
if [[ -f "$PROJECT/backend/runtime/logs/app.log" ]]; then
  tail -n 35 "$PROJECT/backend/runtime/logs/app.log"
else
  echo 'Yii2 log belum ada'
fi
