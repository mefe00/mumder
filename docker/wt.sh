#!/usr/bin/env bash
# Run a command inside the mumder-v2 app image against the current git worktree,
# using an isolated test database (mumder_test_t<N>) on the shared mumder-v2 DB.
#
# Usage: docker/wt.sh <N> <command...>
#   e.g. docker/wt.sh 3 composer install
#        docker/wt.sh 3 ./vendor/bin/pest
set -euo pipefail

if [[ $# -lt 2 || ! "$1" =~ ^[0-9]+$ ]]; then
    echo "Usage: docker/wt.sh <N> <command...>" >&2
    exit 64
fi

n="$1"
shift

root="$(git rev-parse --show-toplevel)"
database="mumder_test_t${n}"

tty_flag=()
if [[ -t 0 && -t 1 ]]; then
    tty_flag=(-t)
fi

run=(
    docker run --rm -i "${tty_flag[@]}"
    --network mumder-v2_default
    --user "$(id -u):$(id -g)"
    -v "${root}:/app"
    -w /app
    -e HOME=/tmp
    -e DB_HOST=db
    -e "DB_DATABASE=${database}"
    mumder-v2-app
)

# Make sure the per-worktree database exists (the app user holds the
# GRANT ALL on `mumder\_test%`.* needed to create it).
if [[ -f "${root}/.env" ]]; then
    "${run[@]}" php -r '
        $env = parse_ini_file("/app/.env", false, INI_SCANNER_RAW) ?: [];
        $pdo = new PDO(
            "mysql:host=db;port=".($env["DB_PORT"] ?? 3306),
            $env["DB_USERNAME"] ?? "mumder",
            trim($env["DB_PASSWORD"] ?? "", "\"\x27")
        );
        $db = getenv("DB_DATABASE");
        $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db` CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci");
    '
fi

exec "${run[@]}" "$@"
