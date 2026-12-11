#!/usr/bin/env bash
# =====================================================================
#  SITLAKEB TKA - backup database + berkas unggahan (server Linux)
#
#  Pakai:   bash scripts/backup.sh [folder_tujuan]
#  Default: /var/backups/sitlakeb   (simpan DI LUAR folder web!)
#
#  Jadwal harian jam 01:30 (crontab -e):
#    30 1 * * * cd /var/www/sitlakeb && bash scripts/backup.sh >> /var/log/sitlakeb-backup.log 2>&1
#
#  Pulihkan:
#    gunzip -c db-YYYYmmdd-HHMM.sql.gz | mysql -u USER -p NAMA_DB
#    tar -xzf uploads-YYYYmmdd-HHMM.tar.gz -C /var/www/sitlakeb
#
#  Salin juga hasil backup ke tempat lain (server/cloud lain) agar selamat
#  bila server ini rusak total, mis. dengan rclone / rsync.
# =====================================================================
set -euo pipefail

APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
DEST="${1:-/var/backups/sitlakeb}"
KEEP_DAYS="${KEEP_DAYS:-14}"
STAMP="$(date +%Y%m%d-%H%M)"

# Baca nilai dari .env tanpa menjalankan isinya
env_get() {
    grep -E "^$1=" "$APP_DIR/.env" 2>/dev/null | tail -n1 | cut -d= -f2- | sed -e 's/^["'\'']//' -e 's/["'\'']$//'
}
DB_HOST="${DB_HOST:-$(env_get DB_HOST)}"
DB_PORT="${DB_PORT:-$(env_get DB_PORT)}"
DB_USER="${DB_USER:-$(env_get DB_USER)}"
DB_PASS="${DB_PASS:-$(env_get DB_PASS)}"
DB_NAME="${DB_NAME:-$(env_get DB_NAME)}"

umask 077   # berkas backup hanya bisa dibaca pemiliknya (berisi data pribadi)
mkdir -p "$DEST"

# Kata sandi lewat file sementara, bukan argumen (agar tidak terlihat di `ps`)
CNF="$(mktemp)"
trap 'rm -f "$CNF"' EXIT
printf '[client]\nhost=%s\nport=%s\nuser=%s\npassword=%s\n' \
    "${DB_HOST:-localhost}" "${DB_PORT:-3306}" "$DB_USER" "$DB_PASS" > "$CNF"

echo "[$(date '+%F %T')] Backup database $DB_NAME"
mysqldump --defaults-extra-file="$CNF" --single-transaction --routines --triggers \
    "$DB_NAME" | gzip > "$DEST/db-$STAMP.sql.gz"

echo "[$(date '+%F %T')] Backup folder uploads/"
tar -czf "$DEST/uploads-$STAMP.tar.gz" -C "$APP_DIR" uploads

# Uji cepat: arsip harus bisa dibaca utuh
gzip -t "$DEST/db-$STAMP.sql.gz"
tar -tzf "$DEST/uploads-$STAMP.tar.gz" > /dev/null

echo "[$(date '+%F %T')] Hapus backup lebih dari $KEEP_DAYS hari"
find "$DEST" -name 'db-*.sql.gz' -mtime +"$KEEP_DAYS" -delete
find "$DEST" -name 'uploads-*.tar.gz' -mtime +"$KEEP_DAYS" -delete

echo "[$(date '+%F %T')] Selesai: $DEST"
