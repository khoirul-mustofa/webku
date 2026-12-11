#!/usr/bin/env bash
# Salin backup staging (RTD-051) dari server ke komputer ini; hanya file yang belum ada.
# Pemakaian: scripts/pull-backups.sh [folder-tujuan]   (default ~/RakitIde-backups)
# Backup berisi data pelanggan: simpan di folder pribadi, jangan di dalam repo atau folder sinkron publik.
set -euo pipefail

HOST="${DEPLOY_HOST:-rakitide}"
REMOTE_DIR="${BACKUP_REMOTE_DIR:-backups}"
LOCAL_DIR="${1:-$HOME/RakitIde-backups}"
SSH=(ssh -o BatchMode=yes -o ConnectTimeout=20 -o ServerAliveInterval=15 -o ServerAliveCountMax=4)

mkdir -p "$LOCAL_DIR"
chmod 700 "$LOCAL_DIR"

mapfile -t remote < <("${SSH[@]}" "$HOST" "cd '$REMOTE_DIR' && ls -1 | grep -E '^(db-.*\.sql\.gz|uploads-.*\.tar\.gz)$'" || true)
missing=()
for file in "${remote[@]}"; do
    [ -e "$LOCAL_DIR/$file" ] || missing+=("$file")
done

if [ "${#missing[@]}" -eq 0 ]; then
    echo "Tidak ada backup baru (${#remote[@]} file di server, semua sudah ada di $LOCAL_DIR)."
    exit 0
fi

# Satu koneksi untuk semua file; nama file dikirim lewat stdin, bukan argumen shell.
printf '%s\n' "${missing[@]}" | "${SSH[@]}" "$HOST" "cd '$REMOTE_DIR' && tar cf - -T -" | (umask 077 && tar xf - -C "$LOCAL_DIR")

for file in "${missing[@]}"; do
    case "$file" in
        *.gz) gzip -t "$LOCAL_DIR/$file" || { echo "RUSAK: $file" >&2; exit 1; } ;;
    esac
done
echo "Disalin ${#missing[@]} file ke $LOCAL_DIR."
