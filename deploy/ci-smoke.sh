#!/usr/bin/env bash
set -euo pipefail
state_dir=${1:?CI state directory is required}

compose() {
    docker compose --env-file "$state_dir/.env" -f deploy/compose.yml "$@"
}

wordpress() {
    compose exec -T --user www-data wordpress "$@"
}

request() {
    local host=$1 path=$2
    shift 2
    wordpress curl --silent --show-error --fail -H "Host: $host" -H 'X-Forwarded-Proto: https' "$@" "http://127.0.0.1$path"
}

compose run --rm --no-deps caddy caddy validate --config /etc/caddy/Caddyfile --adapter caddyfile
compose up -d --no-build --wait --wait-timeout 150 db wordpress
wordpress tishin-initialize < "$state_dir/admin-password"

[[ $(request t-shin.ir /.well-known/tishin-release) == "$RELEASE_SHA" ]]
request t-shin.ir / | awk '/\/wp-content\/themes\/rokhsar\// { theme=1 } /elementor-widget-dakhl-image-slider/ { homepage=1 } END { exit !(theme && homepage) }'
[[ $(request admin.t-shin.ir / -o /dev/null -w '%{redirect_url}') == https://admin.t-shin.ir/store-admin/ ]]
request admin.t-shin.ir /store-admin/ | awk '/name="login_token"/ { portal=1 } END { exit !portal }'
[[ $(request admin.t-shin.ir /wp-admin/ -o /dev/null -w '%{redirect_url}') == https://admin.t-shin.ir/wp-login.php* ]]
panel=$(request panel.t-shin.ir / -o /dev/null -w '%{redirect_url}')
[[ "$panel" == https://panel.t-shin.ir/* && "$panel" != https://panel.t-shin.ir/ ]]
[[ $(request panel.t-shin.ir "${panel#https://panel.t-shin.ir}" -o /dev/null -w '%{http_code}') == 200 ]]

wordpress wp option update blogdescription 'CI persistence check' --quiet
wordpress sh -c 'printf persistent > wp-content/uploads/ci-persistence.txt'
compose up -d --force-recreate --no-build --wait --wait-timeout 150 wordpress
wordpress tishin-initialize < "$state_dir/admin-password"
[[ $(wordpress wp option get blogdescription) == 'CI persistence check' ]]
[[ $(request t-shin.ir /wp-content/uploads/ci-persistence.txt) == persistent ]]
