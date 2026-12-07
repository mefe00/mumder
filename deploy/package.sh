#!/usr/bin/env bash
set -euo pipefail

archive=${1:?Usage: bash deploy/package.sh /absolute/path/to/release.tar.gz}
[[ "$archive" = /* ]] || { echo 'Paket yolu mutlak olmalıdır.' >&2; exit 1; }
[[ -f public/build/manifest.json && -f vendor/autoload.php ]] || { echo 'Composer ve Vite çıktısı eksik.' >&2; exit 1; }

tar --exclude='bootstrap/cache/*.php' --exclude='public/hot' --exclude='public/storage' \
    -czf "$archive" artisan composer.json composer.lock app bootstrap config database lang public resources routes vendor
