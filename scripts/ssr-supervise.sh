#!/usr/bin/env bash
# Penjaga server SSR Inertia di hosting bersama tanpa process manager (RTD-050).
# Cron setiap menit:  * * * * * $HOME/rakitide-app/scripts/ssr-supervise.sh >/dev/null 2>&1
# Setelah deploy:     scripts/ssr-supervise.sh restart
#
# Server SSR mendengarkan di Unix socket dari INERTIA_SSR_SOCKET di .env (izin 600), jadi akun
# lain di server yang sama tidak bisa memanggil atau menyamar sebagai server ini.
# Tanpa INERTIA_SSR_SOCKET di .env, skrip ini tidak melakukan apa pun.
set -uo pipefail

APP_DIR="$(cd "$(dirname "$0")/.." && pwd)"
NODE_BIN="${NODE_BIN:-/opt/alt/alt-nodejs22/root/usr/bin/node}"
PIDFILE="$APP_DIR/storage/framework/ssr.pid"
LOG="$APP_DIR/storage/logs/ssr.log"

SOCKET="$(grep -E '^INERTIA_SSR_SOCKET=' "$APP_DIR/.env" 2>/dev/null | tail -1 | cut -d= -f2- | tr -d '"'"'"' ')"
[ -n "$SOCKET" ] || exit 0

# Satu penjaga dalam satu waktu (cron dan deploy bisa bersamaan).
exec 9>"$APP_DIR/storage/framework/ssr.lock"
flock -w 30 9 || exit 1

ssr_pid() {
    local pid
    pid="$(cat "$PIDFILE" 2>/dev/null)" || return 1
    [ -r "/proc/$pid/cmdline" ] || return 1
    # Pastikan PID masih milik server SSR ini, bukan proses lain yang mendapat nomor yang sama.
    tr '\0' ' ' < "/proc/$pid/cmdline" | grep -q "bootstrap/ssr/ssr.js" && echo "$pid"
}

stop_ssr() {
    local pid
    pid="$(ssr_pid)" || return 0
    kill "$pid" 2>/dev/null
    for _ in $(seq 1 20); do
        kill -0 "$pid" 2>/dev/null || return 0
        sleep 0.5
    done
    kill -9 "$pid" 2>/dev/null
}

healthy() {
    curl -s -m 5 --unix-socket "$SOCKET" http://localhost/health 2>/dev/null | grep -q '"OK"'
}

if [ "${1:-}" = "restart" ]; then
    stop_ssr
elif healthy; then
    exit 0
else
    # Proses ada tetapi tidak menjawab: mulai ulang.
    stop_ssr
fi

cd "$APP_DIR" || exit 1
INERTIA_SSR_SOCKET="$SOCKET" setsid nohup "$NODE_BIN" bootstrap/ssr/ssr.js >> "$LOG" 2>&1 < /dev/null 9>&- &
echo $! > "$PIDFILE"

for _ in $(seq 1 20); do
    healthy && exit 0
    sleep 0.5
done
echo "[$(date -Is)] SSR tidak sehat setelah start" >> "$LOG"
exit 1
