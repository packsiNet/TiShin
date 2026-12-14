<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class CheckoutAccount {
	private const SESSION = 'luxe_checkout_address_draft';

	public static function register(): void {
		add_filter( 'woocommerce_checkout_registration_required', '__return_true' );
		add_filter( 'woocommerce_checkout_registration_enabled', '__return_false' );
		add_filter( 'woocommerce_order_button_text', static fn ( string $label ): string => is_user_logged_in() ? $label : __( 'ورود یا ثبت‌نام و ادامهٔ سفارش', 'luxe-commerce-core' ) );
		add_action( 'woocommerce_before_checkout_process', array( self::class, 'authenticate' ) );
		add_filter( 'woocommerce_checkout_must_be_logged_in_message', static fn (): string => __( 'برای ثبت سفارش وارد حساب خود شوید یا ثبت‌نام کنید.', 'luxe-commerce-core' ) );

		add_action( 'woocommerce_login_form', static function (): void {
			if ( self::resuming() ) {
				echo '<input type="hidden" name="luxe_checkout" value="1">';
			}
		} );
		add_filter( 'woocommerce_login_redirect', static fn ( string $url ): string => self::resuming() ? wc_get_checkout_url() : $url );
		add_action( 'woocommerce_before_customer_login_form', static function (): void {
			if ( self::resuming() ) {
				echo '<p class="woocommerce-info">' . esc_html__( 'سبد خرید شما محفوظ است. برای ادامهٔ سفارش وارد شوید یا حساب بسازید.', 'luxe-commerce-core' ) . '</p>';
			}
		} );
		add_filter( 'woocommerce_checkout_get_value', array( self::class, 'checkout_value' ), 10, 2 );
		add_filter( 'woocommerce_ship_to_different_address_checked', static function ( $checked ) {
			$draft = self::draft();
			return $draft ? ! empty( $draft['ship_to_different_address'] ) : $checked;
		} );
		add_action( 'woocommerce_checkout_order_created', static function (): void {
			WC()->session?->__unset( self::SESSION );
		}, 20 );
	}

	public static function authenticate(): void {
		if ( is_user_logged_in() || ! WC()->session || ! WC()->cart || WC()->cart->is_empty() ) {
			return;
		}

		$data = WC()->checkout()->get_posted_data();
		$draft = array( 'ship_to_different_address' => ! empty( $data['ship_to_different_address'] ) );
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			foreach ( AddressBook::FIELDS as $field ) {
				$key = $type . '_' . $field;
				if ( isset( $data[ $key ] ) && is_string( $data[ $key ] ) ) {
					$draft[ $key ] = wc_clean( $data[ $key ] );
				}
			}
		}
		foreach ( array( 'billing_email', 'order_comments' ) as $field ) {
			if ( isset( $data[ $field ] ) && is_string( $data[ $field ] ) ) {
				$draft[ $field ] = $data[ $field ];
			}
		}
		WC()->session->set( self::SESSION, $draft );

		$url = add_query_arg( 'luxe_checkout', '1', wc_get_page_permalink( 'myaccount' ) );
		if ( wp_doing_ajax() ) {
			wp_send_json( array( 'result' => 'success', 'redirect' => $url ) );
		}

		wp_safe_redirect( $url, 303 );
		exit;
	}

	public static function resuming(): bool {
		return ( '1' === ( $_GET['luxe_checkout'] ?? '' ) || '1' === ( $_POST['luxe_checkout'] ?? '' ) )
			&& function_exists( 'WC' ) && WC()->session && is_array( WC()->session->get( self::SESSION ) );
	}

	private static function draft(): array {
		return is_user_logged_in() ? (array) ( WC()->session?->get( self::SESSION ) ?? array() ) : array();
	}

	public static function checkout_value( $value, string $input ) {
		$draft = self::draft();
		return $value ?? $draft[ $input ] ?? null;
	}
}
