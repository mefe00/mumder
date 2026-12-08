#!/usr/bin/env bash
set -euo pipefail

url=${1:?Missing health URL}
expected=${2:-}
if [[ "$url" == https://* ]]; then
    protocol='=https'
elif [[ "$url" =~ ^http://127\.0\.0\.1:[0-9]+/up$ ]]; then
    protocol='=http'
else
    echo 'Sağlık kontrolü için HTTPS adresi kullanın.' >&2
    exit 1
fi
[[ -z "$expected" || "$expected" =~ ^[0-9a-f]{40}$ ]]

auth=()
if [[ -n "${HEALTH_USER:-}" || -n "${HEALTH_PASSWORD:-}" ]]; then
    auth=(--user "${HEALTH_USER:?Missing health user}:${HEALTH_PASSWORD:?Missing health password}")
fi

temporary=$(mktemp -d)
trap 'rm -rf -- "$temporary"' EXIT

attempts=1
if [[ -n "$expected" ]]; then
    # LiteSpeed can keep serving the previous release briefly after the current symlink switches.
    attempts=20
fi
for ((attempt = 1; attempt <= attempts; attempt++)); do
    if ! code=$(curl --silent --show-error --proto "$protocol" --connect-timeout 5 --max-time 12 \
        --retry 2 --retry-delay 3 --retry-all-errors --header 'Accept: application/json' \
        --dump-header "$temporary/headers" --output "$temporary/body" --write-out '%{http_code}' \
        "${auth[@]}" --url "$url"); then
        echo 'HTTP sağlık kontrolünde sunucuya ulaşılamadı.' >&2
        exit 1
    fi

    if [[ "$code" != 200 ]]; then
        if [[ "$code" == 503 ]] && grep -Eq '"component"[[:space:]]*:[[:space:]]*"database"' "$temporary/body"; then
            echo 'Veritabanı sağlık kontrolü başarısız (HTTP 503).' >&2
        else
            printf 'Site sağlık kontrolü başarısız (HTTP %s).\n' "$code" >&2
        fi
        exit 1
    fi

    if ! grep -Eq '"status"[[:space:]]*:[[:space:]]*"up"' "$temporary/body"; then
        echo 'Sağlık adresinden uygulama yanıtı alınamadı.' >&2
        exit 1
    fi

    if [[ -z "$expected" ]] || tr -d '\r' < "$temporary/headers" | grep -Eiq "^X-Mumder-Revision: $expected$"; then
        echo 'Site ve veritabanı erişilebilir.'
        exit 0
    fi

    if ((attempt < attempts)); then
        sleep 5
    fi
done

echo 'Sağlık kontrolünde beklenen sürüm doğrulanamadı.' >&2
exit 1
