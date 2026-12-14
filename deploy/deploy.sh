#!/usr/bin/env bash
set -Eeuo pipefail
umask 077

release_sha=${1:?Release SHA is required}
app_url=${2:?Application URL is required}
incoming_dir=${3:?Uploaded release directory is required}
[[ "$release_sha" =~ ^[a-f0-9]{40}$ && "$app_url" == https://t-shin.ir && "$EUID" == 0 ]]

state_dir=/opt/tishin
release_dir="$state_dir/releases/$release_sha"
install -m 0700 -d "$state_dir" "$state_dir/releases" "$state_dir/backups"
exec 9>"$state_dir/deploy.lock"
flock 9

bash "$incoming_dir/deploy/bootstrap-docker.sh"
bash "$incoming_dir/deploy/server-env.sh" "$state_dir" "$app_url"

if [[ -f "$state_dir/edge" ]]; then
    edge=$(< "$state_dir/edge")
elif systemctl is-active --quiet nginx; then
    edge=nginx
else
    edge=caddy
fi
[[ "$edge" == caddy || "$edge" == nginx ]]

compose() {
    local directory=$1
    shift
    local edge_options=(--profile caddy)
    if [[ "$edge" == nginx ]]; then
        edge_options=(-f "$directory/deploy/compose.nginx.yml")
    fi
    RELEASE_SHA="${directory##*/}" docker compose --project-name tishin \
        --env-file "$state_dir/.env" -f "$directory/deploy/compose.yml" "${edge_options[@]}" "$@"
}

previous=$(readlink "$state_dir/current" || true)
if [[ "$edge" == caddy && -z "$previous" ]] && [[ -n $(ss -H -ltn '( sport = :80 or sport = :443 )') ]] &&
    [[ -z $(docker ps --quiet --filter label=com.docker.compose.project=tishin --filter label=com.docker.compose.service=caddy) ]]; then
    echo 'A different service already owns TCP port 80 or 443. Move it before deploying TiShin.' >&2
    exit 1
fi
printf '%s\n' "$edge" > "$state_dir/edge"

if [[ ! -d "$release_dir" ]]; then
    mv -- "$incoming_dir" "$release_dir"
fi

compose "$release_dir" config --quiet
compose "$release_dir" build --pull wordpress
if [[ "$edge" == caddy ]]; then
    compose "$release_dir" run --rm --no-deps caddy caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile
fi

if [[ -n "$previous" ]]; then
    backup=$(mktemp "$state_dir/backups/$(date -u +%Y%m%dT%H%M%SZ)-${previous##*/}.XXXXXX.sql.gz")
    if ! compose "$previous" exec -T db sh -eu -c \
        'exec mariadb-dump --single-transaction --quick --user=root --password="$MARIADB_ROOT_PASSWORD" wordpress' | gzip > "$backup"; then
        rm -f -- "$backup"
        echo 'Database backup failed. The running release was kept.' >&2
        exit 1
    fi
fi

on_failure() {
    local status=$?
    trap - ERR
    compose "$release_dir" logs --tail=70 >&2 || true
    if [[ -n "$previous" && "$previous" != "$release_dir" ]]; then
        echo "Restoring the previous containers (${previous##*/}); the database backup remains available." >&2
        compose "$previous" up -d --no-build --wait --wait-timeout 150 || true
    fi
    exit "$status"
}
trap on_failure ERR

compose "$release_dir" up -d --no-build --wait --wait-timeout 150 db wordpress
compose "$release_dir" exec -T --user www-data wordpress tishin-initialize < "$state_dir/admin-password"
compose "$release_dir" up -d --no-build --wait --wait-timeout 150
if [[ "$edge" == nginx ]]; then
    bash "$release_dir/deploy/nginx-edge.sh"
fi
bash "$release_dir/deploy/smoke.sh" "$release_sha" 127.0.0.1

ln -sfnT "$release_dir" "$state_dir/current.next"
mv -Tf -- "$state_dir/current.next" "$state_dir/current"
