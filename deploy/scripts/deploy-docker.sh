#!/usr/bin/env bash
# Deploy / rollback Nusawarga pada mode Docker Compose (compose.prod.yaml).
# Pemakaian:
#   ./deploy/scripts/deploy-docker.sh <IMAGE_TAG>
# Contoh:
#   ./deploy/scripts/deploy-docker.sh sha-a1b2c3d4e5f6
# Rollback:
#   ./deploy/scripts/deploy-docker.sh <IMAGE_TAG_SEBELUMNYA>

set -euo pipefail

if [ "$#" -lt 1 ]; then
    echo "Pemakaian: $0 <IMAGE_TAG>" >&2
    exit 1
fi

IMAGE_TAG="$1"
COMPOSE_FILE="${COMPOSE_FILE:-compose.prod.yaml}"
ENV_FILE="${ENV_FILE:-.env}"
HEALTH_URL="${HEALTH_URL:-}"
SKIP_DB_BACKUP="${SKIP_DB_BACKUP:-0}"

if [ ! -f "$COMPOSE_FILE" ]; then
    echo "File compose tidak ditemukan: $COMPOSE_FILE" >&2
    exit 1
fi

if [ ! -f "$ENV_FILE" ]; then
    echo "File env tidak ditemukan: $ENV_FILE" >&2
    exit 1
fi

export IMAGE_TAG

# Baca APP_PORT dan DB_DATABASE dari .env secara aman tanpa eksekusi shell.
read_env() {
    local key="$1"
    grep -E "^${key}=" "$ENV_FILE" | tail -n 1 | cut -d'=' -f2- | tr -d '"' | tr -d "'"
}

APP_PORT="$(read_env APP_PORT)"
APP_PORT="${APP_PORT:-8080}"
DB_DATABASE="$(read_env DB_DATABASE)"
DB_DATABASE="${DB_DATABASE:-nusawarga}"
HEALTH_URL="${HEALTH_URL:-http://127.0.0.1:${APP_PORT}/up}"

dc() {
    docker compose --env-file "$ENV_FILE" -f "$COMPOSE_FILE" "$@"
}

cleanup_down() {
    dc exec -T app php artisan up >/dev/null 2>&1 || true
}

echo "==> [1/7] Pull image GHCR tag: ${IMAGE_TAG}"
dc pull app web queue scheduler

if [ "$SKIP_DB_BACKUP" != "1" ] && dc ps --status running db 2>/dev/null | grep -q db; then
    echo "==> [2/7] Backup cepat database sebelum migrasi"
    mkdir -p backups
    STAMP="$(date +%Y%m%d-%H%M%S)"
    dc exec -T db pg_dump -U postgres -Fc "$DB_DATABASE" > "backups/pre-deploy-${STAMP}.dump"
    chmod 600 "backups/pre-deploy-${STAMP}.dump"
    echo "    Tersimpan di backups/pre-deploy-${STAMP}.dump"
else
    echo "==> [2/7] Lewati backup lokal db (SKIP_DB_BACKUP=${SKIP_DB_BACKUP} atau db belum berjalan)"
fi

echo "==> [3/7] Aktifkan maintenance mode (bila container app sudah berjalan)"
if dc ps --status running app 2>/dev/null | grep -q app; then
    dc exec -T app php artisan down --retry=60 || true
    trap cleanup_down EXIT
fi

echo "==> [4/7] Pastikan service db sehat"
dc up -d db

echo "==> [5/7] Jalankan migrasi database lewat koneksi pgsql_migrate"
dc run --rm --no-deps migrate

echo "==> [6/7] Mulai ulang container app, web, queue, scheduler"
dc up -d --remove-orphans app web queue scheduler
dc exec -T app php artisan up
trap - EXIT

# Perbarui IMAGE_TAG di .env agar restart berikutnya memakai tag aktif.
if grep -qE '^IMAGE_TAG=' "$ENV_FILE"; then
    sed -i "s|^IMAGE_TAG=.*|IMAGE_TAG=${IMAGE_TAG}|" "$ENV_FILE"
else
    printf '\nIMAGE_TAG=%s\n' "$IMAGE_TAG" >> "$ENV_FILE"
fi

echo "==> [7/7] Smoke test ${HEALTH_URL}"
for attempt in 1 2 3 4 5 6 7 8 9 10; do
    if curl -fsS "$HEALTH_URL" >/dev/null 2>&1; then
        echo "OK: ${HEALTH_URL} mengembalikan 200 (tag=${IMAGE_TAG})."
        exit 0
    fi
    sleep 2
done

echo "GAGAL: ${HEALTH_URL} tidak merespons 200 setelah deploy." >&2
exit 1
