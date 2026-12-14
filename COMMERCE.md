# Phases 4 and 5 · Catalog and commerce

## Catalog

The shop and category landings use the WooCommerce archive query, sorting, pagination, and product visibility. The optional filter form offers category, collection, price range, stock status, sale, size, color, cup size and fabric. Collections use WooCommerce product tags. Size, color, cup size and fabric use global product attributes with slugs `size`, `color`, `cup-size` and `fabric`.

Create the proposed Persian category hierarchy and standard attributes with the explicit setup command below. The importer adds missing records and preserves existing categories and attributes.

```bash
LUXE_ALLOW_CATALOG_SETUP=1 wp --path=/path/to/wordpress eval-file "$PWD/tools/catalog-taxonomies.php"
```

Set category descriptions and thumbnails under **Products → Categories**. Assign the global attributes under **Product data → Attributes**, mark the attributes that vary, then set each variation's SKU, price, stock and image on the **Variations** tab. Native catalog eligibility and checkout validation remain active.

Attribute, price, sale and stock filters must match a single published variation. A variation with an “any” term may match a term assigned to its parent. The query uses WooCommerce's product lookup table and indexed WordPress taxonomy and metadata relationships. If an import changes data through external tools, rebuild WooCommerce's product lookup tables before validating filters. A production latency audit with the full launch catalog remains pending.

The theme adds live suggestions, quick view with WooCommerce purchase controls, wishlist, recent product links, stock labels and new-arrival badges. Wishlist and recent views persist in the current browser. Product search suggestions and quick views only resolve visible published products. The browser cannot set prices or stock. Standard links and the native product page remain available without JavaScript.

## Product detail

Use the WooCommerce gallery and variation editors for thumbnails, zoom and full-screen images. Enter fabric, care, delivery and returns text in the additional fields under **Product data → General**. Add an optional Media Library MP4 or WebM attachment ID. The rendered page retains native reviews, related products and upsells. Product pages and quick view show variation options as selectable tiles. WooCommerce still resolves compatible attributes, the variation image, price, and stock.

Enter an optional size chart in the product or in **Products → Categories** or **Products → Brands** after creating the term. Each line uses an English comma as its separator and contains the size label, minimum bust circumference and maximum bust circumference in centimeters. For example, `M,88,95`. The product chart overrides a chart on its most specific category and then a brand chart. The size suggestion is indicative and runs in the browser without saving measurements.

## Toman and Iranian checkout

Choose **Iranian Toman (IRT)** in WooCommerce General settings before entering a Toman catalog. Enter product prices, percentage or fixed coupons, flat rates, free-shipping thresholds and refunds in the store currency. Iranian Toman uses whole units. WooCommerce owns calculation and rounding for orders, taxes and discounts. The thousands separator remains a WooCommerce setting. Persian digits apply to storefront display. The underlying order amounts and exported numeric values remain machine-readable.

Review existing prices and currency before switching an established store. Changing the currency setting does not migrate numeric prices, and existing orders retain their order currency. Product offer schema is omitted for IRT because it is an internal store code. Existing ISO currencies retain the standard offer output.

Assign the native cart and checkout pages with `[woocommerce_cart]` and `[woocommerce_checkout]`. Visitors can use the cart and fill the classic checkout as guests. On submission, WooCommerce pauses before order creation and offers mobile sign-in or registration with an SMS code. After authentication, it restores the cart and checkout address draft. Signed-in shoppers can choose a saved address or enter another one. Valid new checkout addresses are saved to the customer address book. Checkout fixes the country to Iran. The searchable city list provides the canonical city and WooCommerce province code for shipping. Iranian mobile input accepts local and international mobile formats and stores `+98`. Persian and Arabic-Indic postcode digits normalize to a ten-digit ASCII postcode. The billing form captures the company, city, street, postcode, combined building and unit, and mobile number. Email is optional.

The cart drawer and full cart use WooCommerce for quantity changes, removal, coupons and shipping selections. The classic checkout shows the address form alongside the live order summary. The return page distinguishes an order waiting for payment, an order under review, and a confirmed payment. Checkout, stock reduction and refunds use the WooCommerce lifecycle.

[Shipping settings](SHIPPING_INTEGRATION.md) · [Payment adapters](PAYMENT_INTEGRATION.md) · [Verification](TESTING.md)
