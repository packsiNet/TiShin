# Local installation

## Requirements

The reference stack uses PHP 8.5, a MySQL-compatible database, WordPress 7.2, WooCommerce 11.3.1, and Elementor 4.4.0. Use WP-CLI and an empty development schema. Configure PHP with `mysqli`, GD or Imagick, `mbstring`, `curl`, XML, ZipArchive, a 256 MB memory limit, and the [ionCube Loader](https://www.ioncube.com/loaders.php) for the PHP runtimes that run WordPress and WP-CLI.

## Install into an empty directory

Set `LUXE_WP_DB_NAME`, `LUXE_WP_DB_USER`, `LUXE_WP_DB_PASSWORD`, `LUXE_WP_ADMIN_PASSWORD` and `LUXE_WP_ADMIN_EMAIL` in your local shell from your development credentials. Give the database user access only to the development schema. Set `LUXE_WP_DB_HOST` if needed, for example `localhost:/path/to/mysql.sock`. The script uses a private temporary WP-CLI configuration and deletes it at exit. It links the custom theme and plugin into the new development install.

```bash
export LUXE_WP_URL=http://127.0.0.1:8782
tools/install-local.sh /path/to/empty/wordpress
php -S 127.0.0.1:8782 -t /path/to/empty/wordpress
```

The setup script installs Persian languages for WordPress and WooCommerce and sets the site timezone to `Asia/Tehran`. With the development server running, sign in at `/wp-admin/` using the configured administrator. The default local administrator username is `luxe-admin`.

## Configure content

1. Edit the installed **صفحه اصلی** page in Elementor. It uses the supplied demo layout and the store's preview photography in the main sliders. The product widgets query the local catalog. Select the store's own products for the story links and bundle hotspots in the editor.
2. Assign menus to **منوی اصلی هدر**, **منوی دسته‌بندی محصولات**, and **منوی فوتر**. For Rokhsar's licensed admin panels, use the RTL Care Unit plugin and activate a valid license for the site.
3. Confirm the shop, cart, checkout and account pages under WooCommerce settings. The project provisions classic shortcode pages for cart, checkout and account.
4. For a theme rollback, activate `luxe-lingerie` and restore the previous **Settings → Reading** selection. The first Rokhsar install records it in `tishin_rokhsar_previous_home`.
