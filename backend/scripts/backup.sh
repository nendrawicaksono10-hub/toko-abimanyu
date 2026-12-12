#!/usr/bin/env bash
# Backup harian basis data + folder unggahan (NFR-10). Simpan minimal 7 salinan.
# Contoh cron (setiap hari pukul 02.00):
#   0 2 * * * /path/ke/toko-abimanyu/backend/scripts/backup.sh >> /path/ke/backup.log 2>&1
# Salin hasil backup ke penyimpanan lain (Google Drive/komputer mitra) secara berkala.
set -euo pipefail
DB_NAME="toko_abimanyu"
DB_USER="root"
DB_PASS=""
TUJUAN="${HOME}/backup-toko-abimanyu"
SIMPAN=7
ROOT="$(cd "$(dirname "$0")/../.." && pwd)"
STAMP="$(date +%Y%m%d-%H%M)"
mkdir -p "$TUJUAN"
mysqldump --single-transaction --routines -u"$DB_USER" ${DB_PASS:+-p"$DB_PASS"} "$DB_NAME" | gzip > "$TUJUAN/db-$STAMP.sql.gz"
tar -czf "$TUJUAN/uploads-$STAMP.tar.gz" -C "$ROOT" public/uploads backend/storage/bukti
ls -1t "$TUJUAN"/db-*.sql.gz | tail -n +$((SIMPAN+1)) | xargs -r rm -f
ls -1t "$TUJUAN"/uploads-*.tar.gz | tail -n +$((SIMPAN+1)) | xargs -r rm -f
echo "[$(date)] Backup selesai: $TUJUAN/db-$STAMP.sql.gz"
