# Shipping integration

Set up Iran zones in **WooCommerce → Settings → Shipping**. Native Flat Rate and Free Shipping are available through WooCommerce. Add **Shipping for Iran** for configurable national post or city courier. Per instance, set the customer-facing title, rate in store currency, delivery estimate, tax treatment and, for courier, the cities that the instance serves. The zone limits the provinces or postal ranges as needed.

The courier compares normalized destination city names against the instance list. The national post method uses the configured zone rate. An estimate is shown only when entered. Free shipping uses WooCommerce's configured threshold and coupon conditions. Order editors can set a tracking reference, which appears in the standard WooCommerce order details. A tracking reference does not imply a shipment status.

The shipping provider interface receives a WooCommerce package and instance settings and returns an amount and optional estimated delivery description, or no quote. Register real carrier adapters through `luxe_shipping_providers` and `luxe_shipping_provider_labels`. Carrier APIs and shipment status feeds await provider selection and credentials.

[WooCommerce Shipping Method API](https://developer.woocommerce.com/docs/features/shipping/shipping-method-api/)

## Dispatch status

On the HPOS order editor, enter the tracking reference and explicitly record handoff to the carrier when dispatch occurs. This action records a timestamp and emits `luxe_order_dispatched` for the configured SMS workflow. Entering a reference by itself does not imply dispatch. The production carrier still requires a selected provider and sandbox certification.
