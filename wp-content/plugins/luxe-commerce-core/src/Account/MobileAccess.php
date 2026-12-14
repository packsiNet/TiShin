<?php
namespace LuxeCommerce\Account;

use LuxeCommerce\Commerce\Addresses;
use LuxeCommerce\Commerce\CheckoutAccount;
use LuxeCommerce\Commerce\Money;
use LuxeCommerce\Infrastructure\StoreLock;
use LuxeCommerce\Integrations\Sms;

defined( 'ABSPATH' ) || exit;

final class MobileAccess {
	private const SESSION = 'luxe_mobile_signin_number';
	private const MOBILE = '_luxe_login_mobile';

	public static function register(): void {
		add_action( 'template_redirect', array( self::class, 'handle' ) );
		add_action( 'woocommerce_before_customer_login_form', array( self::class, 'form' ), 20 );
		add_action( 'woocommerce_after_customer_login_form', static function (): void {
			if ( self::active() ) {
				echo '</details>';
			}
		} );
		foreach ( array( 'option_woocommerce_enable_myaccount_registration', 'default_option_woocommerce_enable_myaccount_registration' ) as $hook ) {
			add_filter( $hook, static function ( $value ) {
				$account_form = isset( $_POST['woocommerce-register-nonce'] ) || ( did_action( 'wp' ) && self::account_page() );
				return $account_form && ! is_user_logged_in() ? 'no' : $value;
			}, 50 );
		}
		add_filter( 'woocommerce_save_account_details_required_fields', static function ( array $fields ): array {
			if ( get_user_meta( get_current_user_id(), self::MOBILE, true ) ) {
				unset( $fields['account_email'] );
			}
			return $fields;
		} );
	}

	private static function account_page(): bool {
		return function_exists( 'is_account_page' ) && is_account_page() && ! is_wc_endpoint_url();
	}

	private static function active(): bool {
		return ! is_user_logged_in() && self::account_page() && WC()->session && Sms::ready();
	}

	private static function nonce_action(): string {
		return 'luxe_mobile_access:' . WC()->session->get_customer_id();
	}

	private static function key( string $phone ): string {
		return 'luxe_auth_code_' . wp_hash( $phone . '|' . WC()->session->get_customer_id() );
	}

	private static function code_hash( string $key, string $code ): string {
		return hash_hmac( 'sha256', $key . '|' . $code, wp_salt( 'nonce' ) );
	}

	public static function handle(): void {
		if ( ! self::active() ) {
			return;
		}
		if ( ! WC()->session->has_session() ) {
			WC()->session->set_customer_session_cookie( true );
		}
		$action = Customer::posted( 'luxe_mobile_access' );
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! in_array( $action, array( 'send', 'confirm', 'edit' ), true ) ) {
			return;
		}

		check_admin_referer( self::nonce_action(), 'luxe_mobile_nonce' );
		$resuming = CheckoutAccount::resuming();
		$url = wc_get_page_permalink( 'myaccount' );
		if ( $resuming ) {
			$url = add_query_arg( 'luxe_checkout', '1', $url );
		}

		if ( 'send' === $action ) {
			$phone = Addresses::iran_mobile( Customer::posted( 'luxe_mobile_number' ) );
			if ( $phone && self::send( $phone ) ) {
				WC()->session->set( self::SESSION, $phone );
				wc_add_notice( __( 'کد ورود پیامک شد.', 'luxe-commerce-core' ), 'success' );
			} else {
				wc_add_notice( __( 'ارسال کد ممکن نشد. شماره را بررسی کنید یا کمی بعد دوباره تلاش کنید.', 'luxe-commerce-core' ), 'error' );
			}
		} elseif ( 'edit' === $action ) {
			WC()->session->__unset( self::SESSION );
		} else {
			$phone = (string) WC()->session->get( self::SESSION );
			$code = Money::ascii_digits( Customer::posted( 'luxe_mobile_code' ) );
			$user = $phone && preg_match( '/\A[0-9]{6}\z/', $code ) ? self::confirm( $phone, $code ) : 0;
			if ( $user ) {
				WC()->session->__unset( self::SESSION );
				if ( is_callable( array( WC()->session, 'save_data' ) ) ) {
					WC()->session->save_data();
				}
				wc_set_customer_auth_cookie( $user );
				wp_safe_redirect( $resuming ? wc_get_checkout_url() : $url, 303 );
				exit;
			}
			wc_add_notice( __( 'کد معتبر نیست یا زمان آن گذشته است.', 'luxe-commerce-core' ), 'error' );
		}

		wp_safe_redirect( $url, 303 );
		exit;
	}

	private static function send( string $phone ): bool {
		$sent = false;
		$destination = wp_hash( $phone );
		$ip = wp_hash( (string) ( $_SERVER['REMOTE_ADDR'] ?? '' ) );
		StoreLock::run( 'mobile-access-ip:' . $ip, static function () use ( $phone, $destination, $ip, &$sent ): void {
			$ip_key = 'luxe_auth_ip_' . $ip;
			$count_ip = (int) get_transient( $ip_key );
			if ( $count_ip >= 12 ) {
				return;
			}
			StoreLock::run( 'otp-phone:' . $destination, static function () use ( $phone, $destination, $ip_key, $count_ip, &$sent ): void {
				$limit = 'luxe_otp_phone_' . $destination;
				$cooldown = 'luxe_auth_wait_' . $destination;
				$count = (int) get_transient( $limit );
				if ( $count >= 4 || get_transient( $cooldown ) ) {
					return;
				}
				set_transient( $limit, $count + 1, HOUR_IN_SECONDS );
				set_transient( $ip_key, $count_ip + 1, HOUR_IN_SECONDS );
				set_transient( $cooldown, 1, MINUTE_IN_SECONDS );
				$code = (string) random_int( 100000, 999999 );
				if ( Sms::send_access_code( $phone, $code ) ) {
					$key = self::key( $phone );
					$sent = set_transient( $key, array( 'hash' => self::code_hash( $key, $code ), 'tries' => 0, 'until' => time() + 5 * MINUTE_IN_SECONDS ), 5 * MINUTE_IN_SECONDS );
				}
			} );
		} );
		return $sent;
	}

	private static function confirm( string $phone, string $code ): int {
		$user = 0;
		StoreLock::run( 'otp-phone:' . wp_hash( $phone ), static function () use ( $phone, $code, &$user ): void {
			$key = self::key( $phone );
			$challenge = get_transient( $key );
			if ( ! is_array( $challenge ) || $challenge['until'] <= time() || $challenge['tries'] >= 5 ) {
				return;
			}

			if ( ! hash_equals( $challenge['hash'], self::code_hash( $key, $code ) ) ) {
				++$challenge['tries'];
				set_transient( $key, $challenge, max( 1, $challenge['until'] - time() ) );
				return;
			}
			if ( delete_transient( $key ) ) {
				$user = self::customer( $phone );
			}
		} );
		return $user;
	}

	private static function customer( string $phone ): int {
		foreach ( array( self::MOBILE, '_luxe_verified_mobile' ) as $field ) {
			$matches = get_users( array( 'role' => 'customer', 'meta_key' => $field, 'meta_value' => $phone, 'fields' => 'ID', 'number' => 2 ) );
			if ( $matches ) {
				if ( 1 !== count( $matches ) ) {
					return 0;
				}
				$account = get_userdata( (int) $matches[0] );
				if ( ! $account || array_diff( $account->roles, array( 'customer' ) ) || $account->has_cap( 'edit_users' ) || $account->has_cap( 'manage_woocommerce' ) || ( is_multisite() && is_super_admin( $account->ID ) ) ) {
					return 0;
				}
				// Do not replace an established login number with a different verified contact number.
				$linked = (string) get_user_meta( $account->ID, self::MOBILE, true );
				if ( $linked && $linked !== $phone ) {
					return 0;
				}
				if ( ! $linked && ! add_user_meta( $account->ID, self::MOBILE, $phone, true ) ) {
					return 0;
				}
				return $account->ID;
			}
		}

		$data = array(
			'user_login' => 'customer-' . wp_generate_uuid4(),
			'user_pass' => wp_generate_password( 48, true, true ),
			'display_name' => __( 'مشتری فروشگاه', 'luxe-commerce-core' ),
			'role' => 'customer',
			'meta_input' => array( self::MOBILE => $phone, '_luxe_verified_mobile' => $phone, 'billing_phone' => $phone ),
		);
		$id = wp_insert_user( $data );
		if ( is_wp_error( $id ) ) {
			return 0;
		}
		$data['user_email'] = '';
		do_action( 'woocommerce_created_customer', $id, $data, true );
		return $id;
	}

	public static function form(): void {
		if ( ! self::active() ) {
			if ( ! is_user_logged_in() && self::account_page() ) {
				echo '<p class="woocommerce-info">' . esc_html__( 'ورود و ثبت‌نام پیامکی در حال حاضر در دسترس نیست. اگر از قبل حساب و رمز عبور دارید، از فرم ورود استفاده کنید.', 'luxe-commerce-core' ) . '</p>';
			}
			return;
		}
		$phone = (string) WC()->session->get( self::SESSION );
		?>
		<section class="luxe-mobile-access" aria-labelledby="luxe-mobile-access-title">
			<h2 id="luxe-mobile-access-title"><?php esc_html_e( 'ورود و ثبت‌نام با موبایل', 'luxe-commerce-core' ); ?></h2>
			<?php if ( $phone ) : ?>
				<p><?php esc_html_e( 'کد پیامک‌شده به', 'luxe-commerce-core' ); ?> <bdi dir="ltr"><?php echo esc_html( $phone ); ?></bdi> <?php esc_html_e( 'را وارد کنید.', 'luxe-commerce-core' ); ?></p>
			<?php endif; ?>
			<form class="luxe-account-form" method="post">
				<?php wp_nonce_field( self::nonce_action(), 'luxe_mobile_nonce', false ); ?>
				<?php if ( CheckoutAccount::resuming() ) : ?><input type="hidden" name="luxe_checkout" value="1"><?php endif; ?>
				<?php if ( $phone ) : ?>
					<label for="luxe-access-code"><?php esc_html_e( 'کد یک‌بارمصرف', 'luxe-commerce-core' ); ?></label>
					<input id="luxe-access-code" name="luxe_mobile_code" autocomplete="one-time-code" inputmode="numeric" maxlength="6" dir="ltr" required>
					<button class="luxe-button" name="luxe_mobile_access" value="confirm"><?php esc_html_e( 'تأیید و ادامه', 'luxe-commerce-core' ); ?></button>
					<input type="hidden" name="luxe_mobile_number" value="<?php echo esc_attr( $phone ); ?>">
					<button class="luxe-button luxe-button--outline" name="luxe_mobile_access" value="send" formnovalidate><?php esc_html_e( 'ارسال دوباره', 'luxe-commerce-core' ); ?></button>
					<button class="luxe-button luxe-button--outline" name="luxe_mobile_access" value="edit" formnovalidate><?php esc_html_e( 'تغییر شماره', 'luxe-commerce-core' ); ?></button>
				<?php else : ?>
					<label for="luxe-access-phone"><?php esc_html_e( 'شمارهٔ موبایل ایران', 'luxe-commerce-core' ); ?></label>
					<input type="tel" id="luxe-access-phone" name="luxe_mobile_number" autocomplete="tel" maxlength="20" placeholder="۰۹۱۲۳۴۵۶۷۸۹" dir="ltr" required>
					<button class="luxe-button" name="luxe_mobile_access" value="send"><?php esc_html_e( 'دریافت کد پیامکی', 'luxe-commerce-core' ); ?></button>
				<?php endif; ?>
			</form>
		</section>
		<details class="luxe-mobile-legacy"<?php echo isset( $_POST['login'] ) ? ' open' : ''; ?>>
			<summary><?php esc_html_e( 'ورود با رمز حساب قبلی', 'luxe-commerce-core' ); ?></summary>
		<?php
	}
}
