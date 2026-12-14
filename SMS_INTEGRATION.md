# Iranian SMS integration

Open **WooCommerce → تنظیمات پیامک** as an administrator. SMS starts disabled. Enable individual events and review each Persian template. Order notifications support `{order}`; verification requires `{code}`. Keep body text discreet. The integration sends a normalized Iranian mobile number, the configured text, and an idempotency key.

- **Provider adapter** uses the `luxe_sms_transport` server-side filter to return an implementation of `LuxeCommerce\Integrations\SmsTransport`. Map the vendor’s documented response to `accepted`, `rejected`, or `retry`. The provider must deduplicate the same event key across ambiguous outcomes and retries.
- **HTTPS webhook** posts `{"to":"+989…","message":"…"}` with a Bearer token and `Idempotency-Key` header to an approved bridge. Define `LUXE_SMS_TOKEN` through server configuration. The bridge returns 2xx only when it has accepted the message, including a request deduplicated after earlier acceptance. Use a public HTTPS endpoint. URLs with credentials or query parameters are unsupported. Verify the vendor’s sender identity and rules before enabling this mode.

WooCommerce Action Scheduler runs order notices. Configure reliable cron and check the `luxe-sms` action group and WooCommerce log source. The integration retries transient transport failures twice with the same key and records a terminal result. Logs use event and result fields. Provider response bodies, tokens, full message text and mobile numbers are omitted.

Account verification uses a six-digit code, a five-minute expiration, five guesses, a one-minute account resend interval and a destination throttle. The verification proof is tied to the currently stored number. A customer-created event becomes eligible for registration SMS only when the number is verified. The store sends shipping SMS after staff explicitly records handoff to a carrier. Customers can opt out of order messages in their account. Order messages use the billing number supplied at checkout.

No production SMS, carrier or PSP account is connected. Review the approved providers’ documentation and credentials on staging. The test suite calls an in-process fake adapter and intercepts the webhook request before network access.

Storefront sign-in and registration use the configured transport and the verification template. A successful code proves the mobile number and signs in its linked customer, or creates a customer with no required email. Only verified numbers are eligible to link an existing account. Legacy customers can still sign in with their password. The delivery number supplied at checkout is independent of the number used to sign in.
