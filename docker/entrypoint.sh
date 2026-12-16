#!/usr/bin/env bash
#
# Entrypoint container produksi "Platform Katalog Digital Produk Lokal".
# Dijalankan oleh Render Web Service (Docker) setiap kali container start.
# Render menyuntikkan variabel PORT; aplikasi WAJIB mendengarkan di
# 0.0.0.0:$PORT.
set -euo pipefail

cd /var/www/html

PORT="${PORT:-8080}"
export PORT

log() {
    echo "==> [entrypoint] $*"
}

if [ -z "${APP_KEY:-}" ]; then
    echo "==> [entrypoint] ERROR: APP_KEY belum diatur. Isi Environment Variable APP_KEY di Render (buat dengan: php artisan key:generate --show)." >&2
    exit 1
fi

# Pastikan direktori runtime tersedia (mis. saat Render Persistent Disk dipasang
# pada storage/app, struktur folder hasil build bisa tertutup oleh mount).
mkdir -p \
    storage/app/public \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache

log "Menjalankan migrasi database (php artisan migrate --force)"
php artisan migrate --force

# Opsional: isi data awal (akun default + produk contoh). Seeder bersifat
# idempotent. Aktifkan sekali dengan Environment Variable SEED_DATABASE=true.
if [ "${SEED_DATABASE:-false}" = "true" ]; then
    log "Mengisi data awal (php artisan db:seed --force)"
    php artisan db:seed --force
fi

log "Membuat tautan penyimpanan publik (php artisan storage:link)"
php artisan storage:link

log "Membangun cache konfigurasi, rute, dan view"
php artisan config:cache
php artisan route:cache
php artisan view:cache

log "Server HTTP mendengarkan di 0.0.0.0:${PORT} (PHP_CLI_SERVER_WORKERS=${PHP_CLI_SERVER_WORKERS:-1})"

# exec: proses PHP menggantikan shell sebagai PID 1 agar sinyal SIGTERM dari
# Render langsung diterima dan container berhenti dengan rapi.
exec php artisan serve --no-reload --host=0.0.0.0 --port="${PORT}"
