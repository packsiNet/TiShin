<?php
namespace LuxeCommerce\Integrations;

use LuxeCommerce\Account\Customer;
use LuxeCommerce\Commerce\Addresses;
use LuxeCommerce\Commerce\Money;
use LuxeCommerce\Infrastructure\StoreLock;

defined( 'ABSPATH' ) || exit;

final class Sms {
	public const OPTION = 'luxe_sms_options';
	public const JOB = 'luxe_sms_notify';
	private const GROUP = 'luxe-sms';
	private const MAX_TRIES = 3;

	public static function templates(): array {
		return array(
			'registered' => 'حساب کاربری شما ایجاد شد.',
			'verify' => 'کد تأیید شماره همراه شما: {code}',
			'received' => 'سفارش شماره {order} ثبت شد.',
			'paid' => 'پرداخت سفارش شماره {order} تأیید شد.',
			'failed' => 'پرداخت سفارش شماره {order} ناموفق بود.',
			'processing' => 'سفارش شماره {order} در حال آماده‌سازی است.',
			'shipped' => 'سفارش شماره {order} ارسال شد.',
			'completed' => 'سفارش شماره {order} تکمیل شد.',
			'cancelled' => 'سفارش شماره {order} لغو شد.',
		);
	}

	public static function register(): void {
		add_action( 'woocommerce_created_customer', static fn ( int $id ) => self::queue( $id, 'registered' ) );
		add_action( 'woocommerce_checkout_order_created', static fn ( \WC_Order $order ) => self::queue( $order->get_id(), 'received' ) );
		add_action( 'woocommerce_store_api_checkout_order_processed', static fn ( \WC_Order $order ) => self::queue( $order->get_id(), 'received' ) );
		add_action( 'woocommerce_payment_complete', static fn ( int $id ) => self::queue( $id, 'paid' ) );
		add_action( 'luxe_order_dispatched', static fn ( int $id ) => self::queue( $id, 'shipped' ) );
		foreach ( array( 'failed', 'processing', 'completed', 'cancelled' ) as $status ) {
			add_action( 'woocommerce_order_status_' . $status, static fn ( int $id ) => self::queue( $id, $status ) );
		}
		add_action( self::JOB, array( self::class, 'deliver' ), 10, 3 );
		add_action( 'woocommerce_after_edit_account_form', array( self::class, 'form' ) );
		add_action( 'template_redirect', array( self::class, 'handle_otp' ) );
	}

	public static function settings(): array {
		$saved = (array) get_option( self::OPTION, array() );
		return $saved + array( 'mode' => 'off', 'url' => '', 'events' => array(), 'templates' => array() );
	}

	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$mode = $input['mode'] ?? 'off';
		$url = is_string( $input['url'] ?? null ) ? esc_url_raw( $input['url'], array( 'https' ) ) : '';
		$parsed = wp_parse_url( $url );
		if ( ! $parsed || 'https' !== ( $parsed['scheme'] ?? '' ) || isset( $parsed['user'] ) || isset( $parsed['pass'] ) || empty( $parsed['host'] ) || isset( $parsed['query'] ) || isset( $parsed['fragment'] ) ) {
			$url = '';
		}
		$templates = array();
		$events = array();
		foreach ( self::templates() as $key => $default ) {
			$text = $input['templates'][ $key ] ?? '';
			$text = is_string( $text ) ? mb_substr( sanitize_text_field( $text ), 0, 300 ) : '';
			$templates[ $key ] = $text && ( 'verify' !== $key || str_contains( $text, '{code}' ) ) ? $text : $default;
			if ( ! empty( $input['events'][ $key ] ) ) {
				$events[ $key ] = true;
			}
		}
		return array(
			'mode' => 'webhook' === $mode && $url && ! empty( $input['dedup'] ) ? 'webhook' : ( 'adapter' === $mode ? 'adapter' : 'off' ),
			'url' => $url, 'events' => $events, 'templates' => $templates,
		);
	}

	private static function transport( array $settings ): ?SmsTransport {
		if ( 'adapter' === $settings['mode'] ) {
			$adapter = apply_filters( 'luxe_sms_transport', null );
			return $adapter instanceof SmsTransport ? $adapter : null;
		}
		$token = defined( 'LUXE_SMS_TOKEN' ) && is_string( LUXE_SMS_TOKEN ) ? LUXE_SMS_TOKEN : '';
		if ( 'webhook' === $settings['mode'] && $settings['url'] && $token ) {
			return new SmsWebhook( $settings['url'], $token );
		}
		return null;
	}

	public static function ready(): bool {
		return null !== self::transport( self::settings() );
	}

	public static function send_access_code( string $phone, string $code ): bool {
		$settings = self::settings();
		$transport = self::transport( $settings );
		return $transport && 'accepted' === self::send( $transport, $phone, self::template( $settings, 'verify', array( '{code}' => $code ) ), wp_generate_uuid4() );
	}

	private static function template( array $settings, string $event, array $values ): string {
		$text = $settings['templates'][ $event ] ?? self::templates()[ $event ];
		return strtr( $text, $values );
	}

	public static function queue( int $id, string $event ): void {
		$settings = self::settings();
		if ( $id > 0 && 'verify' !== $event && isset( self::templates()[ $event ] ) && ! empty( $settings['events'][ $event ] ) && self::transport( $settings ) && function_exists( 'as_enqueue_async_action' ) ) {
			as_enqueue_async_action( self::JOB, array( $id, $event, 1 ), self::GROUP, true );
		}
	}

	public static function deliver( int $id, string $event, int $attempt ): void {
		if ( $attempt < 1 || $attempt > self::MAX_TRIES || 'verify' === $event || ! isset( self::templates()[ $event ] ) ) {
			return;
		}
		$settings = self::settings();
		$transport = self::transport( $settings );
		if ( empty( $settings['events'][ $event ] ) || ! $transport ) {
			return;
		}
		$handled = StoreLock::run( 'sms:' . $id . ':' . $event, static function () use ( $id, $event, $attempt, $settings, $transport ): void {
			$order = 'registered' === $event ? false : wc_get_order( $id );
			if ( ! $order && ( 'registered' !== $event || ! get_userdata( $id ) ) ) {
				return;
			}
			$user = $order ? $order->get_customer_id() : $id;
			if ( $user && 'yes' === get_user_meta( $user, '_luxe_sms_optout', true ) ) {
				return;
			}
			$phone = Addresses::iran_mobile( $order ? $order->get_billing_phone() : (string) get_user_meta( $user, '_luxe_verified_mobile', true ) );
			if ( ! $phone || ( ! $order && $phone !== Addresses::iran_mobile( (string) get_user_meta( $user, 'billing_phone', true ) ) ) ) {
				return;
			}
			if ( $order && (
				( in_array( $event, array( 'failed', 'processing', 'completed', 'cancelled' ), true ) && ! $order->has_status( $event ) )
				|| ( 'paid' === $event && ! $order->get_date_paid() )
				|| ( 'shipped' === $event && ! $order->get_meta( '_luxe_shipped_at' ) )
			) ) {
				return;
			}
			$meta = '_luxe_sms_' . $event;
			$state = (array) ( $order ? $order->get_meta( $meta ) : get_user_meta( $user, $meta, true ) );
			if ( in_array( $state['result'] ?? '', array( 'accepted', 'rejected', 'exhausted' ), true ) || $attempt <= ( $state['attempt'] ?? 0 ) ) {
				return;
			}
			$number = $order ? sanitize_text_field( $order->get_order_number() ) : '';
			$key = hash( 'sha256', home_url( '/' ) . '|luxe-sms|' . $id . '|' . $event );
			$result = self::send( $transport, $phone, self::template( $settings, $event, array( '{order}' => $number ) ), $key );
			if ( 'retry' === $result && $attempt === self::MAX_TRIES ) {
				$result = 'exhausted';
			}
			$state = array( 'attempt' => $attempt, 'result' => $result );
			if ( $order ) {
				$order->update_meta_data( $meta, $state );
				$order->save_meta_data();
			} else {
				update_user_meta( $user, $meta, $state );
			}
			if ( 'retry' === $result ) {
				self::retry( $id, $event, $attempt + 1 );
			}
			if ( 'accepted' !== $result ) {
				wc_get_logger()->warning( 'SMS transport result.', array( 'source' => 'luxe-sms', 'event' => $event, 'result' => $result, 'attempt' => $attempt, 'object_id' => $id ) );
			}
		} );
		if ( ! $handled ) {
			// Concurrent workers share the same remote idempotency key.
			self::retry( $id, $event, $attempt + 1 );
		}
	}

	private static function send( SmsTransport $transport, string $phone, string $text, string $key ): string {
		try {
			$result = $transport->send( $phone, $text, $key );
			return in_array( $result, array( 'accepted', 'retry', 'rejected' ), true ) ? $result : 'rejected';
		} catch ( \Throwable $error ) {
			return 'retry';
		}
	}

	private static function retry( int $id, string $event, int $attempt ): void {
		if ( $attempt <= self::MAX_TRIES && function_exists( 'as_schedule_single_action' ) ) {
			as_schedule_single_action( time() + 60 * $attempt ** 2, self::JOB, array( $id, $event, $attempt ), self::GROUP, true );
		}
	}

	public static function form(): void {
		$settings = self::settings();
		$id = get_current_user_id();
		$phone = Addresses::iran_mobile( (string) get_user_meta( $id, 'billing_phone', true ) );
		if ( ! $phone || empty( $settings['events']['verify'] ) || ! self::transport( $settings ) ) {
			return;
		}
		if ( $phone === get_user_meta( $id, '_luxe_verified_mobile', true ) ) {
			echo '<p>شماره همراه تأیید شده است.</p>';
			return;
		}
		?>
		<form class="luxe-account-form" method="post" action="<?php echo esc_url( wc_get_account_endpoint_url( 'edit-account' ) ); ?>">
			<?php wp_nonce_field( 'luxe_verify_mobile', 'luxe_verify_nonce' ); ?>
			<button class="luxe-button" type="submit" name="luxe_verify" value="send">ارسال کد تأیید همراه</button>
			<label for="luxe-mobile-code">کد شش‌رقمی تأیید</label>
			<input name="luxe_code" id="luxe-mobile-code" type="text" dir="ltr" inputmode="numeric" autocomplete="one-time-code" maxlength="6">
			<button class="luxe-button" type="submit" name="luxe_verify" value="confirm">تأیید شماره همراه</button>
		</form>
		<?php
	}

	public static function handle_otp(): void {
		$step = Customer::posted( 'luxe_verify' );
		if ( ! $step || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! function_exists( 'is_account_page' ) || ! is_account_page() || ! is_wc_endpoint_url( 'edit-account' ) || ! is_user_logged_in() ) {
			return;
		}
		check_admin_referer( 'luxe_verify_mobile', 'luxe_verify_nonce' );
		$id = get_current_user_id();
		$info = self::verify( $id, $step, Money::ascii_digits( Customer::posted( 'luxe_code' ) ) );
		wc_add_notice( $info[0], $info[1] );
		wp_safe_redirect( wc_get_account_endpoint_url( 'edit-account' ), 303 );
		exit;
	}

	public static function verify( int $id, string $step, string $code ): array {
		$error = array( 'تأیید شماره ممکن نشد. کد، شماره و زمان اعتبار را بررسی کنید.', 'error' );
		$settings = self::settings();
		$transport = self::transport( $settings );
		$phone = Addresses::iran_mobile( (string) get_user_meta( $id, 'billing_phone', true ) );
		if ( ! $id || ! $phone || empty( $settings['events']['verify'] ) || ! $transport ) {
			return $error;
		}
		$response = $error;
		StoreLock::run( 'otp-user:' . $id, static function () use ( $id, $step, $code, $phone, $settings, $transport, &$response ): void {
			$meta = '_luxe_mobile_challenge';
			$challenge = (array) get_user_meta( $id, $meta, true );
			$phone_hash = wp_hash( $phone );
			if ( 'confirm' === $step ) {
				if ( ( $challenge['expires'] ?? 0 ) <= time() || ( $challenge['tries'] ?? 0 ) >= 5 || $phone_hash !== ( $challenge['phone'] ?? '' ) ) {
					return;
				}
				if ( ! preg_match( '/\A[0-9]{6}\z/', $code ) || ! hash_equals( $challenge['hash'], wp_hash( $id . '|' . $phone . '|' . $code ) ) ) {
					++$challenge['tries'];
					update_user_meta( $id, $meta, $challenge );
					return;
				}
				update_user_meta( $id, '_luxe_verified_mobile', $phone );
				delete_user_meta( $id, $meta );
				self::queue( $id, 'registered' );
				$response = array( 'شماره همراه تأیید شد.', 'success' );
				return;
			}
			if ( 'send' !== $step || $phone === get_user_meta( $id, '_luxe_verified_mobile', true ) || get_transient( 'luxe_otp_user_' . $id ) ) {
				return;
			}
			StoreLock::run( 'otp-phone:' . $phone_hash, static function () use ( $id, $meta, $phone, $phone_hash, $settings, $transport, &$response ): void {
				$limit_key = 'luxe_otp_phone_' . $phone_hash;
				$count = (int) get_transient( $limit_key );
				if ( $count >= 4 || ! function_exists( 'wc_get_logger' ) ) {
					return;
				}
				set_transient( $limit_key, $count + 1, HOUR_IN_SECONDS );
				set_transient( 'luxe_otp_user_' . $id, 1, MINUTE_IN_SECONDS );
				$pin = (string) random_int( 100000, 999999 );
				$result = self::send( $transport, $phone, self::template( $settings, 'verify', array( '{code}' => $pin ) ), wp_generate_uuid4() );
				if ( 'accepted' !== $result ) {
					wc_get_logger()->warning( 'Verification transport failed.', array( 'source' => 'luxe-sms', 'result' => $result ) );
					return;
				}
				update_user_meta( $id, $meta, array(
					'hash' => wp_hash( $id . '|' . $phone . '|' . $pin ), 'phone' => $phone_hash,
					'expires' => time() + 5 * MINUTE_IN_SECONDS, 'tries' => 0,
				) );
				$response = array( 'کد تأیید ارسال شد.', 'success' );
			} );
		} );
		return $response;
	}
}
