# Local installation

## Requirements

Use PHP 8.3 or later with MySQL support, a running MySQL database with an empty development schema, and WP-CLI. The reference stack uses PHP 8.5, MySQL 8.4, WordPress 7.2, and WooCommerce 11.3.1. Configure PHP with `mysqli`, image processing via GD or Imagick, `mbstring`, `curl`, XML, ZipArchive for the installer, and a 256 MB memory limit. The temporary verification runtime also included `intl`. Node is needed for the source and browser checks, and development infrastructure stays outside the project source.

## Install into an empty directory

Set `LUXE_WP_DB_NAME`, `LUXE_WP_DB_USER`, `LUXE_WP_DB_PASSWORD`, `LUXE_WP_ADMIN_PASSWORD` and `LUXE_WP_ADMIN_EMAIL` in your local shell from your development credentials. Give the database user access only to the development schema. Set `LUXE_WP_DB_HOST` if needed, for example `localhost:/path/to/mysql.sock`. The script uses a private temporary WP-CLI configuration and deletes it at exit. It links the custom theme and plugin into the new development install.

```bash
export LUXE_WP_URL=http://127.0.0.1:8782
tools/install-local.sh /path/to/empty/wordpress
php -S 127.0.0.1:8782 -t /path/to/empty/wordpress
```

The setup script installs Persian languages for WordPress and WooCommerce and sets the site timezone to `Asia/Tehran`. With the development server running, sign in at `/wp-admin/` using the configured administrator. The default local administrator username is `luxe-admin`.

## Configure content

1. Open **Settings → Store identity** to set the provisional name, choose a Media Library image, set a palette, and optionally add the announcement and footer note.
2. Use the native WordPress site icon setting for the favicon. Assign menus to **Primary navigation** and **Footer navigation**.
3. Under **Settings → Reading**, set a static homepage if desired. Use that page's title, featured image, manual excerpt, and editor content for the foundation hero and body.
4. Confirm WooCommerce's shop, cart, checkout and account assignments. For a logged-out local preview, set the disposable site's WooCommerce visibility to Live. For a classic cart and checkout test, set the assigned **test** pages to `[woocommerce_cart]` and `[woocommerce_checkout]`. The installer preserves the ordinary WooCommerce page formats and visibility settings.
5. Run the [verification steps](TESTING.md) on this disposable site. Start a separate deployment plan for shared staging or production.
