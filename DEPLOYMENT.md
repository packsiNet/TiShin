# Deployment and rollback

Deploy the theme and business plugin directories as a matched release. Keep test and preview fixtures outside the WordPress document root. Use the tested baseline in [INSTALLATION.md](INSTALLATION.md) and retest after changing a runtime version. Production installation and provider changes are separate from the local verification.

## Docker deployment with GitHub Actions

The `TiShin CI/CD` workflow runs PHP and JavaScript source checks and installs WordPress into an empty Docker database on pull requests and pushes to `main`. A successful push to `main` starts the production job. You can also rerun deployment from **Actions → TiShin CI/CD → Run workflow** on `main`.

1. Use an Ubuntu or Debian server reachable from GitHub Actions. Install the public key for the Actions SSH credential in `/root/.ssh/authorized_keys` and allow TCP ports 22 (or the selected SSH port), 80 and 443 in the provider firewall. Point `t-shin.ir`, `admin.t-shin.ir` and `panel.t-shin.ir` to the server. Remove any stale AAAA records if the server lacks public IPv6. The bootstrap installs Docker Engine and Compose v2 from Docker's signed APT repository. [Docker Engine installation](https://docs.docker.com/engine/install/ubuntu/)
2. In GitHub Actions, set `SERVER_SSH_KEY` as a repository secret containing the private key. The workflow accepts `APP_URL`, `SERVER_HOST`, `SERVER_PORT` and `SERVER_USER` as secrets or variables and defaults to `https://t-shin.ir`, `t-shin.ir`, `22` and `root`. An SSH port other than 22 or a replacement server needs `SERVER_KNOWN_HOSTS` with the new server's public host key. Get it from the provider console or another trusted connection, using `t-shin.ir` for the standard port and `[t-shin.ir]:PORT` for a custom port. The bundled pin matches the previously trusted SSH key for the current server. [GitHub Actions secrets](https://docs.github.com/en/actions/security-for-github-actions/security-guides/using-secrets-in-github-actions)
3. The workflow builds WordPress, PHP 8.5, WooCommerce, their Persian translations and the site packages into a versioned image. It starts MariaDB, installs WordPress with Persian settings, enables the storefront homepage, configures WooCommerce pages and starts the WordPress cron worker. With ports 80 and 443 free, Caddy obtains and renews public certificates. When nginx runs as a host service, the deploy adds TiShin virtual hosts and uses Certbot with its systemd renewal timer. On the shared Vakil24 server, the deploy attaches WordPress to the existing ingress network, adds a separate TiShin config, and issues the certificate with the shared Certbot service. Its existing timer renews the TiShin certificate alongside the other sites. If an existing nginx virtual host explicitly names a TiShin domain or an unrecognized service owns the public ports, deployment stops with a diagnostic. [Caddy Automatic HTTPS](https://caddyserver.com/docs/automatic-https)
4. The job verifies the deployed commit, storefront markup, admin login page and customer-panel redirect across the three HTTPS hosts. After the first successful release, sign in as `tishin-admin` on `https://admin.t-shin.ir/wp-admin/`. Retrieve the generated first password from `/opt/tishin/admin-password` through your trusted server console or SSH session. Change the password and the initial `admin@t-shin.ir` email to addresses and credentials you control. Provider accounts, live product data and media are configured separately using the existing commerce and integration guides.

The database, uploads and Caddy certificate state are named Docker volumes. Root-only deployment configuration and pre-release compressed database backups live under `/opt/tishin`. With nginx, Certbot stores certificates under `/etc/letsencrypt`. For server migration or disaster recovery, back up the database, uploads and `/opt/tishin/.env` off-host. A fresh server creates a new store unless those backups are restored. A failed production health check restarts the previous application containers when available. Database backups remain available for an explicit, coordinated restoration that accounts for orders placed after the backup.

## Staging

1. Back up the database, uploads, active extensions and hosting configuration. Rehearse restoration and verify privileges, PHP extensions including Intl, image format support, TLS and an isolated cron worker.
2. Install WordPress and WooCommerce, deploy both project packages, and activate the plugin and theme. Use Persian locale and the Tehran time zone. Check that WooCommerce owns the cart, checkout and account pages. Use the classic cart and checkout shortcodes documented in [COMMERCE.md](COMMERCE.md). Configure HPOS and allow any synchronization to complete before switching authoritative tables. Save permalinks or flush rewrites once so the account endpoints resolve.
3. Set store address, catalog, tax, stock, store currency and delivery zones. Validate Tehran courier and national rates against published policies. Keep real capacity and dispatch procedures aligned with delivery promises.
4. Enter approved brand identity, policies, campaign and product media, contact details, newsletter destination and packaging copy. Set up SEO metadata and indexing. Run stakeholder review while staging remains private.
5. Put provider secrets in server configuration. Enable only approved providers. Use gateway, SMS and carrier sandboxes with test identities. Reconcile amounts, currency, duplicate and out-of-order callbacks, refunds, delivery rates, real dispatch tracking and SMS suppression when opted out. [Payment guide](PAYMENT_INTEGRATION.md) · [Shipping guide](SHIPPING_INTEGRATION.md) · [SMS guide](SMS_INTEGRATION.md).
6. Configure authenticated and session cache bypass for `wordpress_logged_in_*`, `wp_woocommerce_session_*`, `woocommerce_items_in_cart` and `woocommerce_cart_hash`. Exclude account, cart, checkout, order-pay, checkout confirmations, `wc-ajax`, payment callbacks, mutations and the Luxe REST namespace. Serve fingerprints for static assets and invalidate HTML around campaign boundaries. Verify both logged-in and guest cache behavior at the CDN.
7. Run [release QA](TESTING.md) on staging with representative content and devices. Verify real email delivery, action scheduling, browser compatibility, visibility rules, no test adapter availability, privacy headers and sitemap visibility. Use production-style throttling and run Web Vitals and Lighthouse against real media and infrastructure.

## Production domains for a manual WordPress installation

| Host | Entry point |
| --- | --- |
| `t-shin.ir` | Public storefront, catalog, cart, checkout and provider callbacks |
| `panel.t-shin.ir` | WooCommerce My Account. `/` redirects to the assigned account page, and its endpoints stay on this host. |
| `admin.t-shin.ir` | WordPress and WooCommerce administration. `/` redirects to `/wp-admin/`, and the WordPress login uses this host. |

1. Point all three DNS names at the production web server or CDN. Add all three HTTPS hostnames to the same WordPress document root and database. Preserve the original `Host` at the WordPress origin, forward requests for each hostname to WordPress using the same permalink rules, and redirect HTTP to HTTPS on its original hostname. If TLS terminates at a proxy, configure WordPress to recognize HTTPS from that trusted proxy.
2. Confirm the assigned My Account page is published and uses the `[woocommerce_my_account]` shortcode. Give it its own permalink and save the site's pretty permalink settings.
3. After all three HTTPS hostnames reach the installation, set these values in the production `wp-config.php` before WordPress loads. Update any existing definitions of these constants in place.

   ```php
   define( 'WP_HOME', 'https://t-shin.ir' );
   define( 'WP_SITEURL', 'https://t-shin.ir' );
   define( 'FORCE_SSL_ADMIN', true );
   define( 'COOKIE_DOMAIN', 't-shin.ir' );
   define( 'LUXE_SITE_DOMAINS', true );
   ```

   The parent cookie domain maintains authentication and the WooCommerce checkout session across the storefront and account panel. Keep subdomains under the same trusted hosting control. During cutover, clear old host-only login and WooCommerce cookies in the test browser before signing in again. [WordPress cookie constants](https://developer.wordpress.org/reference/functions/wp_cookie_constants/) · [WooCommerce cookie settings](https://woocommerce.github.io/code-reference/files/woocommerce-includes-wc-core-functions.html)
4. Bypass page/CDN caching on the panel and admin hosts. Allow `/wp-admin/admin-ajax.php`, the WordPress REST API and WooCommerce AJAX to reach WordPress on the host used by the browser. If fonts are served from the storefront host or a CDN, configure its static font responses to allow loading on the panel and admin hosts.
5. Verify the admin login and password reset, dashboard and editor, and redirect from the former `/wp-admin/` URL. Follow the storefront account link and test login, logout, account endpoints and the redirect from the old account URL. Start checkout as a guest, sign in on the panel and confirm the cart and draft return to checkout on `t-shin.ir`. Verify payment and SMS callbacks still use the public host.

To roll back domain routing, remove `LUXE_SITE_DOMAINS` or set it to `false` in `wp-config.php`, then purge the affected caches. The dashboard and account links return to the configured WordPress URLs.

## Release and rollback

Back up again before the release window. Disable WordPress debug display and local simulation features, confirm provider mode and recipient settings, and verify the environment-specific cron and secrets. Smoke-test browsing, account, cart, checkout and alerts before opening traffic.

If checkout, callback reconciliation, or privacy fails, suspend checkout or the affected integration and record order IDs and processor references in the private incident log. Preserve confirmed orders and refunds. Revert to the prior matched theme and plugin release and purge page/CDN caches. Leave order tables and uploads in place when rolling back code. Restore the database only as part of a coordinated recovery with order and payment reconciliation. Check inventory counts, payment records and pending notification jobs before resuming checkout.
