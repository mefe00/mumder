#!/usr/bin/env bash
# Helpers for the old site's database copy (mumder_legacy) used by "php artisan mumder:import".
#
#   docker/legacy-db.sh dump-local         Dump the old local stack's database (container mumder-db-1)
#                                          to storage/legacy/dumps/local-YYYYMMDD.sql.
#   docker/legacy-db.sh load <dump.sql>    Drop and recreate mumder_legacy in this project's db service,
#                                          load the dump and give the app user SELECT only.
#
# The old stack is touched by exactly one command: mariadb-dump --single-transaction (a read).
# Dumps hold personal data: they stay under storage/legacy/ (git-ignored) and never get committed.
set -euo pipefail

OLD_CONTAINER="mumder-db-1"
LEGACY_DB="mumder_legacy"

cd "$(dirname "${BASH_SOURCE[0]}")/.."

usage() {
    cat >&2 <<'USAGE'
Usage:
  docker/legacy-db.sh dump-local
  docker/legacy-db.sh load <dump.sql>
USAGE
    exit 64
}

# Runs the mariadb client as root inside the db service. The root password comes from the
# container's own environment, so it never shows up on this host's command line.
root_mariadb() {
    docker compose exec -T db sh -c 'MYSQL_PWD="$MARIADB_ROOT_PASSWORD" exec mariadb -uroot "$@"' sh "$@"
}

dump_local() {
    local dir="storage/legacy/dumps"
    local out="${dir}/local-$(date +%Y%m%d).sql"
    local tmp="${out}.partial"

    mkdir -p "$dir"
    trap 'rm -f "$tmp"' EXIT

    # The only command sent to the old container. Credentials are read inside it from its own environment.
    docker exec "$OLD_CONTAINER" sh -c \
        'MYSQL_PWD="$MARIADB_PASSWORD" exec mariadb-dump --single-transaction --default-character-set=utf8mb4 -u"$MARIADB_USER" "$MARIADB_DATABASE"' \
        > "$tmp"

    if [[ ! -s "$tmp" ]]; then
        echo "Döküm boş geldi: ${out} yazılmadı." >&2
        exit 1
    fi

    mv "$tmp" "$out"
    trap - EXIT
    echo "Döküm yazıldı: ${out}"
}

load() {
    local dump="${1:-}"

    [[ -n "$dump" ]] || usage

    if [[ ! -f "$dump" ]]; then
        echo "Döküm dosyası bulunamadı: ${dump}" >&2
        exit 66
    fi

    root_mariadb -e "DROP DATABASE IF EXISTS \`${LEGACY_DB}\`; CREATE DATABASE \`${LEGACY_DB}\` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
    root_mariadb --default-character-set=utf8mb4 "$LEGACY_DB" < "$dump"
    # Read only on purpose: the importer must never be able to change the old data.
    root_mariadb -e "GRANT SELECT ON \`${LEGACY_DB}\`.* TO 'mumder'@'%'; FLUSH PRIVILEGES;"
    echo "Yüklendi: ${LEGACY_DB} (mumder kullanıcısı yalnız SELECT yapabilir)."
}

case "${1:-}" in
    dump-local) dump_local ;;
    load) shift; load "$@" ;;
    *) usage ;;
esac
