<?php
namespace LuxeCommerce\Infrastructure;

defined( 'ABSPATH' ) || exit;

final class StorefrontPolicy {
	public static function register(): void {
		add_action( 'send_headers', array( self::class, 'headers' ) );
		add_action( 'template_redirect', array( self::class, 'cache_policy' ), 0 );
		add_filter( 'rest_post_dispatch', array( self::class, 'rest_headers' ), 10, 3 );
	}

	public static function headers(): void {
		if ( ! headers_sent() ) {
			header( 'X-Content-Type-Options: nosniff' );
			header( 'Referrer-Policy: strict-origin-when-cross-origin' );
		}
	}

	public static function private_page(): bool {
		return function_exists( 'is_account_page' ) && ( is_account_page() || is_cart() || is_checkout() );
	}

	public static function cache_policy(): void {
		if ( self::private_page() || is_user_logged_in() || isset( $_COOKIE['woocommerce_items_in_cart'] ) || isset( $_COOKIE['woocommerce_cart_hash'] ) || isset( $_GET['add-to-cart'] ) ) {
			if ( ! defined( 'DONOTCACHEPAGE' ) ) {
				define( 'DONOTCACHEPAGE', true );
			}
			nocache_headers();
		}
	}

	public static function rest_headers( \WP_REST_Response $response, \WP_REST_Server $server, \WP_REST_Request $request ): \WP_REST_Response {
		if ( preg_match( '~^/luxe/v1/(?:wishlist|products)(?:/|$)~', $request->get_route() ) ) {
			// Prices and availability can depend on WooCommerce session geography and account data.
			$response->header( 'Cache-Control', 'private, no-store' );
			$response->header( 'X-Robots-Tag', 'noindex' );
		}
		return $response;
	}
}
