#!/usr/bin/env bash
set -euo pipefail
umask 077

project_dir=$(CDPATH='' cd -- "$(dirname -- "$0")/.." && pwd)
wp_cli=${WP_CLI_BIN:-wp}
php_bin=${PHP_BIN:-php}
target=${1:?Usage: tools/install-local.sh /path/to/empty/directory}
: "${LUXE_WP_URL:?Set the loopback WordPress URL}"
: "${LUXE_WP_DB_NAME:?Set the name of a new development database}"
: "${LUXE_WP_DB_USER:?Set the development database user}"
: "${LUXE_WP_DB_PASSWORD:?Set the development database password}"
: "${LUXE_WP_ADMIN_PASSWORD:?Set a local administrator password}"
: "${LUXE_WP_ADMIN_EMAIL:?Set a local administrator email}"

if [[ ! $LUXE_WP_URL =~ ^http://(127\.0\.0\.1|localhost):[0-9]+/?$ ]]; then
	echo "Use a loopback URL with an explicit port for this installer." >&2
	exit 1
fi
if ! "$php_bin" -r 'exit(class_exists("ZipArchive") ? 0 : 1);'; then
	echo "Enable the PHP ZipArchive extension for WP-CLI downloads." >&2
	exit 1
fi
if ! "$php_bin" -r 'exit(function_exists("ioncube_loader_version") ? 0 : 1);'; then
	echo "Enable ionCube Loader for the PHP executable used by WP-CLI before installing Rokhsar." >&2
	exit 1
fi

mkdir -p -- "$target"
target=$(cd -- "$target" && pwd -P)
if [[ -n $(find "$target" -mindepth 1 -maxdepth 1 -print -quit) ]]; then
	echo "Choose an empty directory for the local WordPress install." >&2
	exit 1
fi

wp_local() {
	WP_CLI_CONFIG_PATH="$install_config" "$wp_cli" --path="$target" "$@"
}

install_config=$(mktemp "${TMPDIR:-/tmp}/luxe-wp-cli.XXXXXX")
trap 'rm -f -- "$install_config"' EXIT
"$php_bin" -r '
	$host = getenv("LUXE_WP_DB_HOST") ?: "127.0.0.1";
	$config = [
		"config create" => ["dbpass" => getenv("LUXE_WP_DB_PASSWORD"), "dbhost" => $host],
		"core install" => ["admin_password" => getenv("LUXE_WP_ADMIN_PASSWORD")],
	];
	foreach ($config as $command => $values) {
		echo $command, ":\n";
		foreach ($values as $key => $value) {
			echo "  ", $key, ": ", json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), "\n";
		}
	}
' > "$install_config"

wp_local core download --version=7.2 --locale=en_US
wp_local config create --dbname="$LUXE_WP_DB_NAME" --dbuser="$LUXE_WP_DB_USER" --dbcharset=utf8mb4 --skip-check
wp_local config set WP_ENVIRONMENT_TYPE local
wp_local config set WP_DEBUG true --raw
wp_local config set WP_DEBUG_LOG true --raw
wp_local config set WP_DEBUG_DISPLAY false --raw
wp_local core install \
	--url="$LUXE_WP_URL" --title="${LUXE_WP_TITLE:-فروشگاه}" \
	--admin_user="${LUXE_WP_ADMIN_USER:-luxe-admin}" --admin_email="$LUXE_WP_ADMIN_EMAIL" \
	--skip-email
site_url=${LUXE_WP_URL%/}
wp_local option update home "$site_url"
wp_local option update siteurl "$site_url"

ln -s -- "$project_dir/wp-content/themes/luxe-lingerie" "$target/wp-content/themes/luxe-lingerie"
ln -s -- "$project_dir/wp-content/themes/rokhsar" "$target/wp-content/themes/rokhsar"
ln -s -- "$project_dir/wp-content/plugins/luxe-commerce-core" "$target/wp-content/plugins/luxe-commerce-core"
wp_local language core install fa_IR --activate
wp_local option update timezone_string Asia/Tehran
wp_local language core list --status=active --field=language
wp_local plugin install woocommerce --version=11.3.1 --activate
wp_local language plugin install woocommerce fa_IR
wp_local plugin install elementor --version=4.4.0 --activate
wp_local plugin activate luxe-commerce-core
wp_local theme activate rokhsar
wp_local eval-file "$project_dir/deploy/provision.php"
wp_local eval-file "$project_dir/wp-content/themes/rokhsar/inc/tishin-install.php"
wp_local rewrite flush
wp_local plugin is-active luxe-commerce-core
wp_local theme is-active rokhsar
