# Verification

## Phase 3 · Editorial homepage

Phase 3 passed PHP, Node and Bash source checks, fifteen WordPress/WooCommerce integration assertions, and three Chromium tests on WordPress 7.2, WooCommerce 11.3.1, PHP 8.5.4 and MySQL 8.4.13. Chromium covered 320, 390, 768, 1024 and 1440 px widths, the mobile hero artwork and all catalog sections, screen-direction keyboard carousel navigation, the collections menu, reduced motion and missing-script fallbacks. It verified automatic banner changes, pause and resume, Media Library selection and thumbnail clearing, the hosted newsletter link when configured, and an actual WordPress campaign edit reflected on the homepage.

Two Phase 2 browser regressions also passed on the earlier test site with the editorial homepage disabled. These covered the Persian foundation and the native WooCommerce path through classic checkout. The [desktop](preview/homepage-desktop.jpg) and [mobile](preview/homepage-mobile.jpg) screenshots were visually inspected after rendering.

Run these checks against the disposable [editorial preview](HOMEPAGE.md#recreate-the-local-preview).

```bash
tools/check.sh
LUXE_ALLOW_TEST_FIXTURES=1 wp --path=/path/to/local/wordpress eval-file "$PWD/tests/editorial.php"
LUXE_EDITORIAL_URL=http://127.0.0.1:8784 node --test tests/editorial.cjs
```

Provide `LUXE_EDITORIAL_ADMIN_PASSWORD` in your shell to exercise the actual WordPress forms. The browser test temporarily changes and restores a preview campaign label and newsletter URL. The integration check creates and removes local schedule cases and one explicitly temporary review. Production inventory, banner images, customer reviews and a newsletter destination depend on store-owner content. A production performance audit remains for Phase 9.

## Phase 2 · Foundation

## Run locally

Run the syntax checks with PHP and Node available.

```bash
tools/check.sh
```

Start a disposable installation using [INSTALLATION.md](INSTALLATION.md). The integration fixture changes the local homepage, creates a product and menu, replaces the local cart and checkout editor content with their classic shortcodes, and saves test identity settings. Run it only against a disposable local site.

```bash
export LUXE_ALLOW_TEST_FIXTURES=1
export LUXE_FIXTURE_MEDIA="$PWD/brand/assets/classic-luxury.png"
wp --path=/path/to/disposable/wordpress eval-file "$PWD/tests/foundation.php"
```

Install Playwright 1.62.1 in a temporary tool directory or supply an existing Playwright installation. Set `LUXE_PLAYWRIGHT_MODULE` to the module path if Node cannot find it and `LUXE_CHROMIUM_BIN` if using an existing Chromium executable. Keep Playwright outside the deployable WordPress packages.

```bash
export LUXE_WP_URL=http://127.0.0.1:8782
node --test tests/storefront.cjs
```

Set `LUXE_TEST_ADMIN_PASSWORD` in the shell to enable the settings form check. If the local username differs from `luxe-admin`, also set `LUXE_WP_ADMIN_USER`. Without the password the administrator check is reported as skipped. Use `wp i18n make-mo <languages-directory>` after editing a PO catalog.

## Coverage boundary

This phase exercises the theme/plugin boundary, native WooCommerce products and basic navigation through checkout. It never submits a payment or creates a test order. HPOS, custom Persian checkout validation, Toman reconciliation, inventory reservation, provider verification, and production performance require their respective later phases.

## Verification record

The pinned WordPress 7.2 and WooCommerce 11.3.1 installer ran successfully on a fresh local MySQL 8.4.13 database with PHP 8.5.4 and WP-CLI 3.0.1. The run verified the loopback URLs, activated both extensions, and installed the WordPress and WooCommerce Persian packs. A theme switch preserved the brand option. Both components also loaded as intended with the optional counterpart unavailable.

- **Source checks** — PHP lint, Node syntax checks, Bash syntax, and both compiled Persian catalogs passed.
- **Integration checks** — Verified theme support, Persian locale, Tehran timezone, translated strings, option validation, WooCommerce page ownership, real product setup, and the theme reading persisted plugin data.
- **Browser checks** — Three Chromium tests passed with no skips. They covered the Persian storefront from 320 to 1440 px, keyboard navigation, search, reduced motion, no-JavaScript fallback, the native WooCommerce product-to-checkout path, and administrator palette and Media Library logo changes.
- **Palette checks** — Sampled text, action and focus color pairs across all four presets. The lowest sampled ratio was 5.04:1.
- **Visual checks** — Inspected rendered WordPress homepage screenshots at 390 and 1440 px. The garments and copy were fixtures on the disposable site.

WooCommerce logged an attribute-table query before schema creation and an early translation notice during first CLI activation. Neither recurred during subsequent integration or browser traffic. An early installer run printed disposable credentials through the WP-CLI prompt. The associated database account was locked, and the final installer hands credentials to WP-CLI through a permission-restricted temporary file.

## Phases 4 and 5 · Catalog and commerce

Install a fresh, disposable local site using [INSTALLATION.md](INSTALLATION.md), then install the test catalog. Set `LUXE_ENABLE_TEST_GATEWAY` to boolean true in that local WordPress configuration before running the browser suite.

```bash
LUXE_ALLOW_CATALOG_SETUP=1 wp --path=/path/to/wordpress eval-file "$PWD/tools/catalog-taxonomies.php"
LUXE_ALLOW_TEST_FIXTURES=1 wp --path=/path/to/wordpress eval-file "$PWD/tests/commerce-fixtures.php"
LUXE_COMMERCE_URL=http://127.0.0.1:8786 node --test tests/commerce.cjs
LUXE_ALLOW_TEST_FIXTURES=1 wp --path=/path/to/wordpress eval-file "$PWD/tests/commerce.php"
```

Use the Playwright settings above. With `LUXE_COMMERCE_ADMIN_PASSWORD` in the shell the browser suite also checks shipment tracking from the HPOS admin editor. The PHP checks inspect and partially refund the sandbox order created by Chromium. Run the sequence on a fresh fixture for repeatable stock, order, and refund assertions.

Verified on WordPress 7.2, WooCommerce 11.3.1, PHP 8.5.4, MySQL 8.4.13 and Chromium. Two browser tests and 19 PHP assertions passed. The browser verified archival filter results, native variation selection and add from quick view, cart removal and quantity, coupon, invalid Iranian mobile rejection, guest checkout, duplicate callback handling, and a tracking edit in HPOS admin. The catalog, mobile cart drawer, and mobile checkout were also visually inspected.

The persisted two-unit order had a 250,000 Toman subtotal, a 25,000 Toman coupon, 25,000 Toman shipping and 22,500 Toman tax. WooCommerce stored a 272,500 Toman order and reconciled to exactly 2,725,000 rial in the processor receipt. A 32,500 Toman partial refund reconciled to 325,000 rial. Over-refunds and incorrect callback amounts were refused. Stock decreased once. Local checks covered shipping zone, city, and free threshold behavior. The test runtime did not have an email transport.

## Phases 6–10 · Account, operations, integrations and technical QA

Use the disposable commerce installation described above. Configure a separate editorial preview for the homepage timing measurements. Export temporary test passwords through the shell or your local secret manager.

```bash
export LUXE_ALLOW_TEST_FIXTURES=1
export LUXE_COMMERCE_URL=http://127.0.0.1:8786
export LUXE_EDITORIAL_URL=http://127.0.0.1:8791
# Supply LUXE_QA_CUSTOMER_PASSWORD and LUXE_QA_ADMIN_PASSWORD in your local shell.
tools/check.sh
wp --path=/path/to/commerce eval-file "$PWD/tests/account-fixtures.php"
wp --path=/path/to/commerce eval-file "$PWD/tests/operations.php"
wp --path=/path/to/commerce eval-file "$PWD/tests/sms.php"
node --test tests/account.cjs tests/operations.cjs tests/policy.cjs
```

Optionally export `LUXE_QA_SHOP_MANAGER_PASSWORD` before running the operations fixture and browser check to exercise the store manager role and the low-stock preview. Set `LUXE_QA_ADMIN_USER` if the administrator login differs from `luxe-admin`. Pass the ID of a disposable password-protected product as `LUXE_QA_PROTECTED_ID` to exercise public REST rejection. Run the foundation and editorial suites above on the separate local preview with their respective administrator passwords. Run the assembly on separate WordPress table prefixes or separate databases so catalog, stock, and homepage fixture counts remain deterministic.

The release suite verified a fresh theme/plugin activation, desktop and mobile RTL layouts, native classic checkout, HPOS tracking and carrier handoff, mobile account navigation, cross-account isolation, CSRF rejection, personal coupon visibility, saved product removal, private support, role checks for administrators, shop managers and customers, the low-stock preview, campaign schedule and collection selection. The operations report verified the paid-order count and daily/monthly totals independently for Toman, rial, and a historical fractional USD order, including attribution of a refund.

SMS checks used a fake transport for verification, cooldown, retry scheduling, event deduplication, dispatch, opt-out, and privacy-conscious text. An intercepted HTTP test exercised the webhook contract without sending data outside the local runtime. The policy checks verified shop and product canonical tags, noindex for filtered and utility pages, protected-catalog REST rejection, sitemap exclusion and no-store responses.

The phase reran the guest checkout and payment callback smoke tests. It confirmed the same 272,500 Toman total and 2,725,000 rial receipt, a 32,500 Toman partial refund, and one stock movement despite duplicate callbacks. The local runtime lacked an email transport.

### Cold-load Chromium sample

Local loopback, cold contexts, reduced motion, and no throttling. Transfer sizes include the full cold page and are sensitive to fixture media. The heading font dropped from 175,792 bytes in TrueType to 63,128 bytes in WOFF2. Each sampled page transferred about 110 KiB less after the font change.

| Page | LCP in a sampled run | Cold transfer | Resources |
| --- | ---: | ---: | ---: |
| Editorial, 390 px | 1,188 ms | 1,022 KiB | 31 |
| Editorial, 1,440 px | 156 ms | 1,418 KiB | 32 |
| Catalog, 390 px | 104 ms | 573 KiB | 25 |

Chromium confirmed that the catalog omits GSAP and media does not request video on initial load in reduced-motion mode. Staging still needs live-provider certification, mail delivery, cross-browser and assistive-technology review, production-style load and CDN checks, and an actual Lighthouse run. See [DEPLOYMENT.md](DEPLOYMENT.md).
