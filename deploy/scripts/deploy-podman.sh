#!/usr/bin/env bash
# Deploy / rollback Nusawarga pada mode Podman rootless + Quadlet (standar VPS).
# Jalankan sebagai Linux user app (mis. `nusawarga`), setelah:
#   1. Backup DB (`sudo systemctl start vps-backup.service` atau `pg_dump -Fc`)
#   2. `podman login ghcr.io` (manual PAT `read:packages`), lalu logout selesai deploy.
#
# Pemakaian deploy (pin digest @sha256:... dari ringkasan CI GHCR):
#   ./deploy/scripts/deploy-podman.sh <APP_DIGEST> <WEB_DIGEST> [TAG_CATATAN]
# Contoh:
#   ./deploy/scripts/deploy-podman.sh sha256:aaaa... sha256:bbbb... sha-a1b2c3d4e5f6
#
# Pemakaian rollback ke salinan .bak-<STAMP>:
#   ./deploy/scripts/deploy-podman.sh --rollback <STAMP>

set -euo pipefail

QUADLET_DIR="${QUADLET_DIR:-$HOME/.config/containers/systemd}"
APP_PREFIX="${APP_PREFIX:-nusawarga}"
IMAGE_REGISTRY="${IMAGE_REGISTRY:-ghcr.io/andyhap}"
HEALTH_URL="${HEALTH_URL:-http://127.0.0.1:18110/up}"

APP_UNITS=(
    "${APP_PREFIX}-app.container"
    "${APP_PREFIX}-queue.container"
    "${APP_PREFIX}-scheduler.container"
    "${APP_PREFIX}-migrate.container"
)
WEB_UNIT="${APP_PREFIX}-web.container"
ALL_UNITS=("${APP_UNITS[@]}" "$WEB_UNIT")

smoke_test() {
    echo "==> Smoke test ${HEALTH_URL}"
    for attempt in 1 2 3 4 5 6 7 8 9 10; do
        if curl -fsS "$HEALTH_URL" >/dev/null 2>&1; then
            echo "OK: ${HEALTH_URL} mengembalikan 200."
            return 0
        fi
        sleep 2
    done
    echo "GAGAL: ${HEALTH_URL} tidak merespons 200." >&2
    return 1
}

if [ "${1:-}" = "--rollback" ]; then
    if [ "$#" -lt 2 ]; then
        echo "Pemakaian: $0 --rollback <STAMP>" >&2
        echo "Contoh stamp tersedia:" >&2
        ls -1 "$QUADLET_DIR/${APP_PREFIX}-app.container.bak-"* 2>/dev/null || true
        exit 1
    fi

    STAMP="$2"
    echo "==> Rollback unit Quadlet ke .bak-${STAMP}"
    for unit in "${ALL_UNITS[@]}"; do
        src="${QUADLET_DIR}/${unit}.bak-${STAMP}"
        dst="${QUADLET_DIR}/${unit}"
        if [ ! -f "$src" ]; then
            echo "File backup tidak ditemukan: $src" >&2
            exit 1
        fi
        cp -p "$src" "$dst"
    done

    systemctl --user daemon-reload
    systemctl --user restart \
        "${APP_PREFIX}-app.service" \
        "${APP_PREFIX}-web.service" \
        "${APP_PREFIX}-queue.service" \
        "${APP_PREFIX}-scheduler.service"

    smoke_test
    echo "Rollback selesai (stamp=${STAMP}). Bila migrasi tidak kompatibel mundur, pulihkan dump DB."
    exit 0
fi

if [ "$#" -lt 2 ]; then
    echo "Pemakaian: $0 <sha256:APP_DIGEST> <sha256:WEB_DIGEST> [TAG_CATATAN]" >&2
    echo "Rollback : $0 --rollback <STAMP>" >&2
    exit 1
fi

APP_DIGEST="$1"
WEB_DIGEST="$2"
TAG_NOTE="${3:-manual}"

if [[ ! "$APP_DIGEST" =~ ^sha256:[a-f0-9]{64}$ ]]; then
    echo "Format APP_DIGEST harus sha256:<64 hex>: $APP_DIGEST" >&2
    exit 1
fi

if [[ ! "$WEB_DIGEST" =~ ^sha256:[a-f0-9]{64}$ ]]; then
    echo "Format WEB_DIGEST harus sha256:<64 hex>: $WEB_DIGEST" >&2
    exit 1
fi

APP_IMAGE="${IMAGE_REGISTRY}/nusawarga-app@${APP_DIGEST}"
WEB_IMAGE="${IMAGE_REGISTRY}/nusawarga-web@${WEB_DIGEST}"
STAMP="$(date +%Y%m%d-%H%M%S)"

for unit in "${ALL_UNITS[@]}"; do
    if [ ! -f "${QUADLET_DIR}/${unit}" ]; then
        echo "Unit Quadlet tidak ditemukan: ${QUADLET_DIR}/${unit}" >&2
        exit 1
    fi
done

echo "==> [1/7] Pull image GHCR berdasarkan digest"
podman pull "$APP_IMAGE"
podman pull "$WEB_IMAGE"

echo "==> [2/7] Cadangkan unit Quadlet ke *.bak-${STAMP}"
for unit in "${ALL_UNITS[@]}"; do
    cp -p "${QUADLET_DIR}/${unit}" "${QUADLET_DIR}/${unit}.bak-${STAMP}"
done

echo "==> [3/7] Perbarui digest Image= di unit Quadlet (catatan: ${TAG_NOTE})"
for unit in "${APP_UNITS[@]}"; do
    sed -i "s|^Image=.*|Image=${APP_IMAGE}|" "${QUADLET_DIR}/${unit}"
    sed -i "s|^# Tag acuan:.*|# Tag acuan: ${TAG_NOTE} (${STAMP})|" "${QUADLET_DIR}/${unit}"
done
sed -i "s|^Image=.*|Image=${WEB_IMAGE}|" "${QUADLET_DIR}/${WEB_UNIT}"
sed -i "s|^# Tag acuan:.*|# Tag acuan: ${TAG_NOTE} (${STAMP})|" "${QUADLET_DIR}/${WEB_UNIT}"

echo "==> [4/7] Reload systemd --user"
systemctl --user daemon-reload

cleanup_down() {
    podman exec "${APP_PREFIX}-app" php artisan up >/dev/null 2>&1 || true
}

echo "==> [5/7] Aktifkan maintenance mode dan jalankan migrasi (${APP_PREFIX}-migrate.service)"
if systemctl --user is-active --quiet "${APP_PREFIX}-app.service"; then
    podman exec "${APP_PREFIX}-app" php artisan down --retry=60 || true
    trap cleanup_down EXIT
fi

systemctl --user start "${APP_PREFIX}-migrate.service"

echo "==> [6/7] Restart service aplikasi"
systemctl --user restart \
    "${APP_PREFIX}-app.service" \
    "${APP_PREFIX}-web.service" \
    "${APP_PREFIX}-queue.service" \
    "${APP_PREFIX}-scheduler.service"

podman exec "${APP_PREFIX}-app" php artisan up || true
trap - EXIT

echo "==> [7/7] Smoke test & catatan"
smoke_test

echo ""
echo "Deploy selesai (stamp=${STAMP}, tag=${TAG_NOTE})."
echo "Jangan lupa: podman logout ghcr.io"
echo "Bila perlu rollback: $0 --rollback ${STAMP}"
