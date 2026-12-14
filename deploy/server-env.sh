#!/usr/bin/env bash
set -euo pipefail
umask 077

state_dir=${1:?State directory is required}
app_url=${2:?Application URL is required}

if [[ "$app_url" != https://t-shin.ir ]]; then
    echo 'APP_URL must be https://t-shin.ir for these WordPress domains.' >&2
    exit 1
fi

mkdir -p -- "$state_dir"

if [[ ! -s "$state_dir/.env" ]]; then
    env_tmp=$(mktemp "$state_dir/.env.XXXXXX")
    trap 'rm -f -- "$env_tmp"' EXIT
    {
        printf 'APP_URL=%s\n' "$app_url"
        printf 'WP_ADMIN_EMAIL=admin@t-shin.ir\n'
        printf 'MARIADB_ROOT_PASSWORD=%s\n' "$(openssl rand -hex 32)"
        printf 'WORDPRESS_DB_PASSWORD=%s\n' "$(openssl rand -hex 32)"
        for key in AUTH_KEY SECURE_AUTH_KEY LOGGED_IN_KEY NONCE_KEY AUTH_SALT SECURE_AUTH_SALT LOGGED_IN_SALT NONCE_SALT; do
            printf 'WORDPRESS_%s=%s\n' "$key" "$(openssl rand -hex 40)"
        done
    } > "$env_tmp"
    mv -- "$env_tmp" "$state_dir/.env"
fi

if [[ ! -s "$state_dir/admin-password" ]]; then
    password_tmp=$(mktemp "$state_dir/.admin-password.XXXXXX")
    trap 'rm -f -- "$password_tmp"' EXIT
    openssl rand -hex 24 > "$password_tmp"
    mv -- "$password_tmp" "$state_dir/admin-password"
fi
