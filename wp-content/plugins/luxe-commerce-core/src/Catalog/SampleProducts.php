<?php
namespace LuxeCommerce\Catalog;

defined( 'ABSPATH' ) || exit;

final class SampleProducts {
	public const META_KEY = '_tishin_sample_catalog';

	public static function register(): void {
		add_action( 'woocommerce_before_checkout_process', static function (): void {
			if ( WC()->cart && self::in_cart( WC()->cart ) ) {
				throw new \Exception( self::message() );
			}
		}, 9 );

		add_action( 'woocommerce_store_api_checkout_update_order_from_request', static function (): void {
			if ( WC()->cart && self::in_cart( WC()->cart ) ) {
				throw new \Automattic\WooCommerce\StoreApi\Exceptions\RouteException( 'tishin_sample_product', self::message(), 400 );
			}
		} );
	}

	private static function in_cart( \WC_Cart $cart ): bool {
		foreach ( $cart->get_cart() as $item ) {
			if ( 'yes' === get_post_meta( $item['product_id'], self::META_KEY, true ) ) {
				return true;
			}
		}
		return false;
	}

	private static function message(): string {
		return __( 'محصولات نمونه برای آزمایش سبد خرید هستند. برای ثبت سفارش، آن‌ها را از سبد حذف کنید.', 'luxe-commerce-core' );
	}
}
