#!/usr/bin/env bash
set -euo pipefail
umask 077

archive=${1:?Usage: bash deploy/demo.sh /path/to/release.tar.gz}
project=$(cd "$(dirname "$0")/.." && pwd)
root=${MUMDER_DEMO_ROOT:-"$project/storage/demo"}
[[ "$root" = /* && -f "$archive" ]]
mkdir -p "$root/inbox" "$root/shared"

if [[ ! -f "$root/compose.env" ]]; then
    db_password=$(openssl rand -hex 24)
    demo_password=$(openssl rand -hex 14)
    port=${MUMDER_DEMO_PORT:-8092}
    {
        printf 'DEMO_RELEASE_ROOT=%s\n' "$root"
        printf 'DEMO_PORT=%s\n' "$port"
        printf 'DB_PASSWORD=%s\n' "$db_password"
    } > "$root/compose.env"
    cat > "$root/shared/.env" <<EOF
APP_NAME=MÜMDER
APP_ENV=staging
APP_KEY=base64:$(openssl rand -base64 32)
APP_DEBUG=false
APP_URL=http://127.0.0.1:$port
DEMO_USERNAME=onizleme
DEMO_PASSWORD=$demo_password
DB_CONNECTION=mariadb
DB_HOST=db
DB_DATABASE=mumder_demo
DB_USERNAME=mumder_demo
DB_PASSWORD=$db_password
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
MUMDER_SCHEDULE_QUEUE=true
MAIL_MAILER=array
EOF
fi

if [[ ! -f "$root/shared/deploy-signing-key" ]]; then
    openssl rand -hex 32 > "$root/shared/deploy-signing-key"
fi

compose=(docker compose --env-file "$root/compose.env" -f "$project/deploy/compose.demo.yaml")
"${compose[@]}" up -d --wait
revision=$(sha1sum "$archive" | cut -d ' ' -f 1)
cp -- "$archive" "$root/inbox/$revision.tar.gz"
digest=$(sha256sum "$archive" | cut -d ' ' -f 1)
signature=$("${compose[@]}" exec -T app php -r 'echo hash_hmac("sha256", $argv[1], trim((string) file_get_contents("/demo/shared/deploy-signing-key")));' "$revision:$digest")
printf '%s %s\n' "$digest" "$signature" > "$root/inbox/$revision.ready"
cp -- "$project/deploy/release.sh" "$root/release.sh"
"${compose[@]}" exec -T app bash /demo/release.sh /demo
"${compose[@]}" restart app
if [[ ! -f "$root/shared/.seeded" ]]; then
    "${compose[@]}" exec -T app php /demo/current/artisan db:seed --force --no-interaction
    touch "$root/shared/.seeded"
fi
demo_url=$(sed -n 's/^APP_URL=//p' "$root/shared/.env")
HEALTH_USER=$(sed -n 's/^DEMO_USERNAME=//p' "$root/shared/.env") \
    HEALTH_PASSWORD=$(sed -n 's/^DEMO_PASSWORD=//p' "$root/shared/.env") \
    bash "$project/deploy/check-health.sh" "${demo_url%/}/up" "$revision"
grep -E '^APP_URL=|^DEMO_USERNAME=' "$root/shared/.env"
printf 'Tarayıcı erişim parolası %s dosyasındaki DEMO_PASSWORD alanında.\n' "$root/shared/.env"
