#!/usr/bin/env bash
set -euo pipefail
umask 027

root=${1:?Usage: bash release.sh /absolute/deployment/root [php] [staging|production]}
php_bin=${2:-php}
target=${3:-staging}
[[ "$target" == staging || "$target" == production ]] || { echo 'Dağıtım hedefi staging veya production olmalıdır.' >&2; exit 1; }
[[ "$root" = /* && -f "$root/shared/.env" ]] || { echo 'Dağıtım ortamının shared/.env dosyası eksik.' >&2; exit 1; }
grep -Eq "^APP_ENV=$target[[:space:]]*$" "$root/shared/.env" || { echo "Dağıtım ortamı $target olmalıdır." >&2; exit 1; }
[[ -r "$root/shared/deploy-signing-key" ]] || { echo 'Dağıtım imza anahtarı eksik.' >&2; exit 1; }
if [[ "$target" == staging ]]; then
    [[ -s "$root/shared/preview.htaccess" || "${MUMDER_LOCAL_REHEARSAL:-}" = true ]] || { echo 'Demo statik dosya erişim koruması eksik.' >&2; exit 1; }
else
    grep -Eq '^APP_DEBUG=false[[:space:]]*$' "$root/shared/.env" || { echo 'Üretim ortamında APP_DEBUG=false olmalıdır.' >&2; exit 1; }
fi
mkdir -p "$root/releases" "$root/inbox" "$root/shared/deployed" "$root/shared/storage/app/public" "$root/shared/storage/app/private" \
    "$root/shared/storage/framework/cache/data" "$root/shared/storage/framework/sessions" "$root/shared/storage/logs"
# LiteSpeed needs to traverse the release and media paths to serve public files.
chmod 0711 "$root/releases" "$root/shared" "$root/shared/storage" "$root/shared/storage/app"
chmod 0755 "$root/shared/storage/app/public"
exec 9>"$root/.deployment.lock"
flock -n 9 || exit 0

shopt -s nullglob
markers=("$root"/inbox/*.ready)
for marker in "${markers[@]}"; do
    revision=${marker##*/}
    revision=${revision%.ready}
    [[ "$revision" =~ ^[0-9a-f]{40}$ ]] || continue
    archive="$root/inbox/$revision.tar.gz"
    [[ -f "$archive" ]] || continue
    release="$root/releases/$revision"
    temporary=''
    trap 'if [[ -n "$temporary" ]]; then rm -rf -- "$temporary" "$root/.current-next"; fi; mv "$marker" "$marker.failed"' EXIT
    read -r expected signature < "$marker"
    [[ "$expected" =~ ^[0-9a-f]{64}$ && "$signature" =~ ^[0-9a-f]{64}$ ]] || { echo "Paket bildirimi geçersiz: $revision" >&2; exit 1; }
    "$php_bin" -r '
        $key = trim((string) file_get_contents($argv[1]));
        exit(preg_match("/\\A[0-9a-f]{64}\\z/", $key) && hash_equals(hash_hmac("sha256", $argv[2], $key), $argv[3]) ? 0 : 1);
    ' "$root/shared/deploy-signing-key" "$revision:$expected" "$signature" || { echo "Paket imzası geçersiz: $revision" >&2; exit 1; }
    printf '%s  %s\n' "$expected" "$archive" | sha256sum -c -

    if [[ -f "$root/shared/deployed/$revision" || -f "$release/.ready" ]]; then
        touch "$root/shared/deployed/$revision"
        trap - EXIT
        mv "$marker" "$marker.deployed"
        rm -f -- "$archive"
        continue
    fi
    temporary=$(mktemp -d "$root/releases/.unpack.XXXXXXXX")
    tar --no-same-owner --no-same-permissions -xzf "$archive" -C "$temporary"
    [[ -f "$temporary/artisan" && -f "$temporary/public/build/manifest.json" && -f "$temporary/vendor/autoload.php" ]]
    printf '%s\n' "$revision" > "$temporary/.release-revision"
    if [[ "$target" == staging && -e "$root/shared/preview.htaccess" ]]; then
        cat "$root/shared/preview.htaccess" >> "$temporary/public/.htaccess"
    fi
    find "$temporary/public" -type d -exec chmod 0755 {} +
    find "$temporary/public" -type f -exec chmod 0644 {} +
    ln -s "$root/shared/.env" "$temporary/.env"
    ln -s "$root/shared/storage" "$temporary/storage"
    mkdir -p "$temporary/bootstrap/cache"
    # Staged files must be readable by the account's PHP handler and writable for caches.
    chmod 0755 "$temporary"
    mv "$temporary" "$release"
    temporary="$release"
    (
        cd "$release"
        export VIEW_COMPILED_PATH="$release/bootstrap/cache/views"
        mkdir -p "$VIEW_COMPILED_PATH"
        "$php_bin" artisan migrate --force --no-interaction
        "$php_bin" artisan storage:link --no-interaction
        "$php_bin" artisan optimize --no-interaction
    )
    touch "$release/.ready"
    ln -s "$release" "$root/.current-next"
    mv -Tf "$root/.current-next" "$root/current"
    trap - EXIT
    touch "$root/shared/deployed/$revision"
    mv "$marker" "$marker.deployed"
    rm -f -- "$archive"
    echo "Yayında: $revision"
done

# Keep the active release and the three most recent successful releases.
current=$(readlink "$root/current" || true)
mapfile -t old_releases < <(find "$root/releases" -mindepth 2 -maxdepth 2 -name .ready -printf '%T@ %h\n' | sort -nr | tail -n +4 | cut -d ' ' -f 2-)
for release in "${old_releases[@]}"; do
    if [[ "$release" != "$current" && "${release##*/}" =~ ^[0-9a-f]{40}$ ]]; then
        rm -rf -- "$release"
    fi
done
