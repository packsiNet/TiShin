# Data ownership

Phase 2 uses one WordPress option, `luxe_commerce_brand`, and the native WordPress and WooCommerce stores. The business plugin registers the option through the Settings API and keeps it through theme or plugin deactivation. No custom tables or activation-time writes are needed.

| Field | Type | Interpretation |
| --- | --- | --- |
| `name` | String | Optional storefront display label. A blank value falls back to WordPress's site title. |
| `logo_id` | Integer | Optional WordPress image attachment. Zero or an unavailable image falls back to the theme custom logo, then to text. |
| `palette` | String | One of `foundation`, `classic`, `modern` or `dark`. |
| `announcement` | String | Optional plain-text banner. |
| `announcement_url` | String | Optional HTTP(S) link for a banner with text. |
| `footer_note` | String | Optional plain text with line breaks. |

A capability-protected settings form submits through WordPress `options.php`. The sanitizer rejects non-image attachment IDs and unknown palettes, filters URLs, and strips markup from text. Reads merge known, correctly typed fields with defaults for forward-compatible additions. The native site icon, privacy page, menus and featured images remain WordPress settings or content.

WooCommerce owns all commerce records. The commerce layer reads published page assignments and renders native transactions and forms. Orders and refunds use WooCommerce objects and their metadata APIs. The plugin declares HPOS compatibility for the tested classic checkout path.

## Homepage records

Phase 3 adds the `luxe_editorial_homepage` option for enablement, ordered category, product and gallery selections, social URL and hosted newsletter settings. The private `luxe_campaign` post type stores campaign titles, post publication status and order in WordPress. Its `_luxe_campaign` metadata stores copy, placement, Media Library IDs and editor date fields. Campaign queries use companion metadata for placement and canonical UTC start and end bounds. The public homepage reads published campaigns that are active at request time.

There are no new database tables. WooCommerce still owns item prices, sales, products and reviews. Phase 3 does not store newsletter subscribers. [Homepage editing guide](HOMEPAGE.md)

## Catalog and commerce records

Product attributes, tags, prices, inventory, and variations stay in WooCommerce. Product details use WooCommerce product metadata. Category and brand size charts use term metadata. The archive filters use WooCommerce lookup prices, stock and sale state, paired with WordPress attributes on the same variation. Browser wishlist and recent views store only product IDs in local storage.

The checkout records building number and shipment tracking on the order. Payment attempt metadata stores the expected amount and order currency. The local simulator stores its independent receipt in non-autoloaded options. A per-order MySQL named lock serializes verification and refund calls. Prices and order amounts use the WooCommerce store and order currencies. The rial conversion happens at the gateway boundary.

## Account and operations data

Customer wishlist, SMS preferences and mobile verification use user meta. The account stores saved product IDs, a verified mobile number, and an expiring hashed verification challenge. Support tickets are private `luxe_support` posts scoped to the post author and WooCommerce managers. Reply and linked-order IDs use private post meta. The packaging note lives in `luxe_customer_privacy`.

WooCommerce order meta stores carrier handoff time, the existing tracking reference, and SMS event result/attempt markers. The SMS option `luxe_sms_options` stores mode, endpoint, enabled events and copy. The webhook token resides in server configuration. Action Scheduler owns queued SMS work. No new project-specific tables are required.

Campaign `_luxe_campaign` metadata adds ranked product IDs and an optional product-tag term ID. Campaigns created before this change use empty defaults automatically. Sales figures are calculated from WooCommerce source data and are not stored separately.
