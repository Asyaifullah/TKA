#!/usr/bin/env bash
# =====================================================================
#  SITLAKEB TKA - atur kepemilikan & izin file di server Linux
#
#  Pakai (sebagai root):  sudo bash scripts/set-permissions.sh [user_web]
#  user_web default: www-data (Debian/Ubuntu). CentOS/RHEL: apache.
#
#  Prinsip: kode HANYA bisa dibaca web server, tidak bisa diubahnya.
#  Web server hanya boleh MENULIS ke uploads/, application/cache, application/logs.
# =====================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
WEB_USER="${1:-www-data}"
OWNER="${SUDO_USER:-root}"   # pemilik kode = akun admin yang deploy

cd "$APP_DIR"

# Semua kode milik admin, grup web server: folder 750, file 640
chown -R "$OWNER":"$WEB_USER" .
find . -path ./.git -prune -o -type d -exec chmod 750 {} +
find . -path ./.git -prune -o -type f -exec chmod 640 {} +

# Rahasia: hanya pemilik + web server yang bisa baca, tidak ada yang lain
[ -f .env ] && chmod 640 .env

# Folder yang memang perlu ditulis web server
for d in uploads application/cache application/logs; do
    mkdir -p "$d"
    chown -R "$WEB_USER":"$WEB_USER" "$d"
    find "$d" -type d -exec chmod 770 {} +
    find "$d" -type f -exec chmod 660 {} +
done

# Skrip server boleh dijalankan admin
chmod 750 scripts/*.sh

echo "Selesai. Pemilik kode: $OWNER, web server: $WEB_USER"
