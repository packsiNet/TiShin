# Payment integration

The business plugin defines a provider interface for initiating an attempt, verifying a receipt server-side, and requesting a refund. The current adapter is a sandbox simulator. A live gateway requires the owner's selected provider, official specification, merchant credentials, currency contract, verification endpoint and refund procedure.

## Amount and order lifecycle

WooCommerce is authoritative. The payment service passes the exact order amount to the adapter in rial. An order stored as `IRT` is multiplied by ten. An existing `IRR` order passes through unchanged. For example, 272,500 Toman becomes 2,725,000 rial. The same conversion applies to refunds. Fractional and overflowing amounts are rejected at this boundary.

Each attempt stores an opaque reference, expected amount and order currency in WooCommerce order metadata. Under a per-order MySQL advisory lock the service reloads the order and verifies the processor reference, transaction ID, order identity, currency and amount. WooCommerce completes payment only after a matching authorized receipt. A duplicate callback with the same transaction is acknowledged without repeating payment completion. Payment logs contain verification outcomes and order IDs.

## Local test gateway

Set `LUXE_ENABLE_TEST_GATEWAY` to boolean true in a local or development WordPress environment and enable **Sandbox payment** in WooCommerce Payments settings. The simulator is unavailable in production. Opening the payment screen and selecting Return without payment leaves the order unpaid. Rejected attempts return to the order payment page and a retry opens a new attempt. An explicit POST with the WooCommerce order key and nonce records the sandbox decision. Tests cover both approved and declined outcomes. The adapter does not request card information or move money.

A live integration must implement provider-authenticated callbacks, independent server-to-server verification and provider idempotency, and use credentials supplied through infrastructure or protected configuration. Provider-specific settlement, sandbox network behavior and currency contracts await the selected provider.

[WooCommerce Payment Gateway API](https://developer.woocommerce.com/docs/features/payments/payment-gateway-api/)
