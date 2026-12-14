#!/usr/bin/env bash
set -euo pipefail
export HOME=/tmp

wp_cli() {
    wp --url="$APP_URL" "$@"
}

if ! wp_cli core is-installed; then
    # WP-CLI can echo the supplied password when reconstructing the prompted command.
    if ! wp_cli core install --url="$APP_URL" --title='تی‌شین' --admin_user=tishin-admin \
        --admin_email="$WP_ADMIN_EMAIL" --skip-email --prompt=admin_password >/dev/null 2>&1; then
        echo 'WordPress installation failed. Check MariaDB health and the WordPress connection settings.' >&2
        exit 1
    fi
    echo 'WordPress installed successfully.'
fi

wp_cli core update-db
wp_cli plugin activate luxe-commerce-core woocommerce elementor
wp_cli theme activate rokhsar
wp_cli eval-file /usr/local/share/tishin/provision.php
wp_cli eval-file /srv/wordpress/wp-content/themes/rokhsar/inc/tishin-install.php
wp_cli rewrite flush
