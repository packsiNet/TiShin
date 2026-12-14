# Architecture

## Runtime boundaries

| Component | Owns |
| --- | --- |
| WordPress | Routing, template hierarchy, users, capabilities, media, navigation, editor content and locale. |
| WooCommerce | Catalog, products, stock, prices, reviews, customer data, sessions, cart, order and payment lifecycle. |
| `luxe-commerce-core` | Identity, campaigns, catalog query rules, product specifications and size charts, Toman, Iranian checkout fields, and payment and shipping integration points. |
| `luxe-lingerie` | Classic PHP templates, editorial homepage and navigation, WooCommerce wrappers, and frontend interactions. |

The theme optionally reads the normalized snapshot exposed by `LuxeCommerce\Brand::get()`. Without the plugin it uses WordPress site title and custom logo. The plugin persists its configuration through theme changes. The theme conditionally links configured, published shop, cart and account pages. WooCommerce archive and product screens use native templates inside the theme's main landmark. Cart, checkout and account render their normal WordPress page content. No WooCommerce templates have been copied.

## Template entry points

- `front-page.php` renders the editorial homepage when enabled. Otherwise it renders the static homepage or native latest-posts view. A static page may supply fallback hero media and copy via its featured image and manual excerpt. The shop action only renders when the shop exists.
- `template-parts/home/` renders active campaign placements and content queried from WooCommerce and the WordPress Media Library. The theme conditionally enqueues a local GSAP and ScrollTrigger pair for this route.
- `index.php` renders post archives and search. `singular.php` preserves editor blocks, page shortcodes, standard comments and paginated content. `404.php` retains search and a home link.
- `template-parts/` contains the identity lockup, icon set, action link, section heading, hero, entry grid and entry card. Inputs come through `get_template_part()`. WordPress handles attachments and links. Project-supplied text and URLs are escaped at their output boundaries.
- `inc/woocommerce.php` delegates gallery and commerce behavior to WooCommerce and conditionally loads commerce styles on shop, product, cart, checkout and account routes.
- Both extensions ship Persian gettext catalogs. WordPress determines `lang` and `dir` from site locale, and WordPress and WooCommerce supply their own language packs.

## Runtime and versioning

The tested target uses WordPress 7.2, WooCommerce 11.3.1, PHP 8.5 and MySQL 8.4. The extensions declare WordPress 6.9 and PHP 8.3 as code floors. The lower floors need their own runtime verification before use. There is no application package build or Composer autoloader. WordPress enqueues the source CSS, local GSAP and ScrollTrigger 3.15.1, and deferred JavaScript directly. Both extensions carry an independent 0.5.0 version header. Bump the asset version when releasing changes.

Classic WooCommerce cart and checkout are the tested integration path, including issued orders and refunds with HPOS. Payment and shipping adapter code stays independent of the theme. Live provider and checkout-block compatibility await separate verification. [WooCommerce classic theme integration](https://developer.woocommerce.com/docs/theming/theme-development/classic-theme-developer-handbook) · [WordPress asset enqueues](https://developer.wordpress.org/themes/core-concepts/including-assets/)

## Account, operations and storefront policies

The business plugin owns account endpoints, order ownership, saved-product persistence, private support, provider dispatch, and WooCommerce operations. The theme styles the account navigation and the commerce dialogs. The operations report uses WooCommerce order APIs and the Analytics stock endpoint. Currency totals stay separated, with refund totals attributed to the date of the original payment. Campaign products are selected through WooCommerce product IDs or tag terms.

SMS delivery depends on a provider interface, with a configured HTTPS bridge as one implementation. Action Scheduler carries order IDs and event names. SMTP and carrier gateways remain environment integrations. The shared advisory lock uses the WordPress database and coordinates wishlist mutations and SMS worker claims. See [OPERATIONS.md](OPERATIONS.md), [SMS_INTEGRATION.md](SMS_INTEGRATION.md) and [SECURITY.md](SECURITY.md).

The theme owns public head metadata. The plugin owns cache exclusions and REST response headers. Cache layers in front of PHP need equivalent rules as described in [DEPLOYMENT.md](DEPLOYMENT.md).
