#!/usr/bin/env bash
# Deploy RakitIde ke staging (cPanel/CloudLinux). Node di server hanya untuk menjalankan SSR.
# Pemakaian: scripts/deploy-staging.sh   (butuh alias SSH "rakitide" atau DEPLOY_HOST)
# Yang dideploy selalu origin/main; aset Vite dibuild di lokal lalu diunggah.
set -euo pipefail

HOST="${DEPLOY_HOST:-rakitide}"
APP_DIR="${DEPLOY_APP_DIR:-/home/rakitide/rakitide-app}"
PHP="${DEPLOY_PHP:-/usr/local/bin/php}"
# Putus dengan jelas bila koneksi mati (server shared kadang sangat sibuk), jangan menggantung.
SSH=(ssh -o BatchMode=yes -o ConnectTimeout=20 -o ServerAliveInterval=15 -o ServerAliveCountMax=4)

cd "$(dirname "$0")/.."

git fetch -q origin main
if [ -n "$(git status --porcelain)" ] || [ "$(git rev-parse HEAD)" != "$(git rev-parse origin/main)" ]; then
    echo "Checkout main yang bersih dan sama dengan origin/main sebelum deploy." >&2
    exit 1
fi
REVISION="$(git rev-parse --short HEAD)"

echo "==> Build aset ($REVISION)"
npm run build >/dev/null

echo "==> Maintenance mode + tarik kode"
"${SSH[@]}" "$HOST" "set -e; cd '$APP_DIR'; $PHP artisan down --retry=15 >/dev/null; git fetch -q origin main; git reset -q --hard origin/main; test \"\$(git rev-parse --short HEAD)\" = '$REVISION'"

# Bila langkah berikutnya gagal, situs tetap di maintenance mode: perbaiki lalu jalankan ulang skrip ini
# (atau di server: php artisan migrate --force && php artisan optimize && php artisan up).
echo "==> Composer"
"${SSH[@]}" "$HOST" "cd '$APP_DIR' && composer install --no-dev --optimize-autoloader --no-interaction --no-progress -q"

echo "==> Unggah aset"
tar czf - public/build bootstrap/ssr | "${SSH[@]}" "$HOST" "cd '$APP_DIR' && rm -rf public/build bootstrap/ssr && tar xzf -"

echo "==> Migrate, cache, restart queue + SSR"
"${SSH[@]}" "$HOST" "set -e; cd '$APP_DIR'; $PHP artisan migrate --force --no-interaction; $PHP artisan optimize -q; $PHP artisan queue:restart -q; scripts/ssr-supervise.sh restart || echo 'PERINGATAN: SSR gagal start, cek storage/logs/ssr.log'; $PHP artisan up >/dev/null"

echo "==> Health check"
URL="${DEPLOY_URL:-https://rakitide.my.id}"
for path in / /login; do
    status="$(curl -s -o /dev/null -w '%{http_code}' "$URL$path")"
    if [ "$status" != "200" ]; then
        echo "GAGAL: $URL$path mengembalikan $status. Cek storage/logs di server." >&2
        exit 1
    fi
done

if ! curl -s "$URL/" | grep -q 'data-server-rendered'; then
    echo "PERINGATAN: beranda tidak ter-render SSR (situs tetap jalan tanpa SSR). Cek storage/logs/ssr.log." >&2
fi

echo "==> Selesai: $REVISION live di staging"
