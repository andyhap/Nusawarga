#!/usr/bin/env bash
# Wrapper deploy universal Nusawarga (BE-60).
# Mendukung dua mode runtime container:
#   ./deploy.sh docker <IMAGE_TAG>
#   ./deploy.sh podman <sha256:APP_DIGEST> <sha256:WEB_DIGEST> [TAG_CATATAN]
#   ./deploy.sh podman --rollback <STAMP>

set -euo pipefail

SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"

if [ "$#" -lt 1 ]; then
    echo "Pemakaian:" >&2
    echo "  $0 docker <IMAGE_TAG>" >&2
    echo "  $0 podman <sha256:APP_DIGEST> <sha256:WEB_DIGEST> [TAG_CATATAN]" >&2
    echo "  $0 podman --rollback <STAMP>" >&2
    exit 1
fi

MODE="$1"
shift

case "$MODE" in
    docker)
        exec "${SCRIPT_DIR}/deploy/scripts/deploy-docker.sh" "$@"
        ;;
    podman)
        exec "${SCRIPT_DIR}/deploy/scripts/deploy-podman.sh" "$@"
        ;;
    *)
        echo "Mode tidak dikenal: ${MODE} (pilih: docker atau podman)" >&2
        exit 1
        ;;
esac
