#!/usr/bin/env bash
set -euo pipefail
umask 077

archive=${1:?Missing release archive}
revision=${2:?Missing release revision}
mode=${DEPLOY_TRANSPORT:?Missing deployment transport}
[[ "$revision" =~ ^[0-9a-f]{40}$ && -f "$archive" ]]
[[ "${DEPLOY_HOST:?Missing host}" =~ ^[A-Za-z0-9.-]+$ ]]
: "${DEPLOY_USER:?Missing user}"
[[ "${DEPLOY_PORT:?Missing port}" =~ ^[0-9]+$ && "${DEPLOY_PATH:?Missing path}" =~ ^/[A-Za-z0-9_./-]*$ && "$DEPLOY_PATH" != *..* ]]

temporary=$(mktemp -d)
trap 'rm -rf -- "$temporary"' EXIT
[[ "${DEPLOY_SIGNING_KEY:?Missing deployment signing key}" =~ ^[0-9a-f]{64}$ ]]
digest=$(sha256sum "$archive" | cut -d ' ' -f 1)
signature=$(php -r 'echo hash_hmac("sha256", $argv[1], (string) getenv("DEPLOY_SIGNING_KEY"));' "$revision:$digest")
printf '%s %s\n' "$digest" "$signature" > "$temporary/$revision.ready"

case "$mode" in
    ssh)
        [[ "$DEPLOY_USER" =~ ^[A-Za-z0-9._-]+$ ]]
        [[ "$DEPLOY_PATH" != / && "${DEPLOY_PHP:-php}" =~ ^[A-Za-z0-9_./-]+$ ]]
        printf '%s\n' "${DEPLOY_SSH_KEY:?Missing SSH key}" > "$temporary/key"
        printf '%s\n' "${DEPLOY_KNOWN_HOSTS:?Missing SSH fingerprint}" > "$temporary/known_hosts"
        options=(-i "$temporary/key" -o BatchMode=yes -o StrictHostKeyChecking=yes -o "UserKnownHostsFile=$temporary/known_hosts")
        target="$DEPLOY_USER@$DEPLOY_HOST"
        scp "${options[@]}" -P "$DEPLOY_PORT" "$archive" "$target:$DEPLOY_PATH/inbox/$revision.tar.gz"
        scp "${options[@]}" -P "$DEPLOY_PORT" "$temporary/$revision.ready" "$target:$DEPLOY_PATH/inbox/$revision.pending"
        ssh "${options[@]}" -p "$DEPLOY_PORT" "$target" "mv '$DEPLOY_PATH/inbox/$revision.pending' '$DEPLOY_PATH/inbox/$revision.ready' && bash '$DEPLOY_PATH/release.sh' '$DEPLOY_PATH' '${DEPLOY_PHP:-php}'"
        ;;
    ftps)
        [[ "$DEPLOY_USER" =~ ^[A-Za-z0-9._-]+(@[A-Za-z0-9.-]+)?$ ]]
        endpoint="ftp://$DEPLOY_HOST:$DEPLOY_PORT${DEPLOY_PATH%/}"
        ftp=(curl --silent --show-error --fail --ssl-reqd --connect-timeout 20 --max-time 300 --user "$DEPLOY_USER:${DEPLOY_FTP_PASSWORD:?Missing FTPS password}")
        "${ftp[@]}" --upload-file "$archive" "$endpoint/$revision.tar.gz"
        "${ftp[@]}" --upload-file "$temporary/$revision.ready" --quote "-RNFR $revision.pending" --quote "-RNTO $revision.ready" "$endpoint/$revision.pending"
        for ((attempt = 0; attempt < 36; attempt++)); do
            if "${ftp[@]}" --max-time 12 --output "$temporary/result" "$endpoint/$revision.ready.deployed" 2>/dev/null \
                && cmp -s "$temporary/result" "$temporary/$revision.ready"; then
                echo "Yayında: $revision"
                exit 0
            fi
            if "${ftp[@]}" --max-time 12 --output "$temporary/result" "$endpoint/$revision.ready.failed" 2>/dev/null \
                && cmp -s "$temporary/result" "$temporary/$revision.ready"; then
                echo "Sunucuda dağıtım başarısız: $revision" >&2
                exit 1
            fi
            sleep 10
        done
        echo "Sunucudan dağıtım onayı alınamadı: $revision" >&2
        exit 1
        ;;
    *) echo 'Dağıtım türü ssh veya ftps olmalıdır.' >&2; exit 1 ;;
esac
