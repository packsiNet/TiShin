<?php
defined( 'ABSPATH' ) || exit;

function luxe_lingerie_woocommerce_setup(): void {
	add_theme_support( 'woocommerce' );
	add_theme_support( 'wc-product-gallery-zoom' );
	add_theme_support( 'wc-product-gallery-lightbox' );
	add_theme_support( 'wc-product-gallery-slider' );
}
add_action( 'after_setup_theme', 'luxe_lingerie_woocommerce_setup' );

function luxe_lingerie_woo_page_exists( string $page ): bool {
	if ( ! function_exists( 'wc_get_page_id' ) ) {
		return false;
	}
	$id = wc_get_page_id( $page );
	return $id > 0 && 'publish' === get_post_status( $id );
}

function luxe_lingerie_shop_url(): string {
	if ( ! luxe_lingerie_woo_page_exists( 'shop' ) ) {
		return '';
	}
	// WooCommerce redirects the shop page ID to the product archive on plain permalinks.
	return get_option( 'permalink_structure' ) ? (string) wc_get_page_permalink( 'shop' ) : add_query_arg( 'post_type', 'product', home_url( '/' ) );
}

function luxe_lingerie_store_wrappers(): void {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}
	remove_action( 'woocommerce_before_main_content', 'woocommerce_output_content_wrapper', 10 );
	remove_action( 'woocommerce_after_main_content', 'woocommerce_output_content_wrapper_end', 10 );
	remove_action( 'woocommerce_sidebar', 'woocommerce_get_sidebar', 10 );

	add_action( 'woocommerce_before_main_content', 'luxe_lingerie_open_store', 10 );
	add_action( 'woocommerce_after_main_content', 'luxe_lingerie_close_store', 10 );
}
add_action( 'wp', 'luxe_lingerie_store_wrappers' );

function luxe_lingerie_woocommerce_assets(): void {
	if ( ! function_exists( 'is_woocommerce' ) || ! ( is_woocommerce() || is_cart() || is_checkout() || is_account_page() ) ) {
		return;
	}
	wp_enqueue_style(
		'luxe-lingerie-commerce',
		get_theme_file_uri( 'assets/css/woocommerce.css' ),
		array( 'luxe-lingerie-storefront' ),
		wp_get_theme( 'luxe-lingerie' )->get( 'Version' )
	);
	if ( is_cart() || is_checkout() ) {
		wp_enqueue_style( 'luxe-purchase', get_theme_file_uri( 'assets/css/purchase.css' ), array( 'luxe-lingerie-commerce', 'luxe-shop-interface', 'luxe-glass' ), wp_get_theme( 'luxe-lingerie' )->get( 'Version' ) );
	}
	if ( is_checkout() && ! is_wc_endpoint_url() ) {
		wp_enqueue_script( 'luxe-address-picker', get_theme_file_uri( 'assets/js/address-picker.js' ), array( 'wc-checkout' ), wp_get_theme( 'luxe-lingerie' )->get( 'Version' ), array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	if ( is_account_page() ) {
		$version = wp_get_theme( 'luxe-lingerie' )->get( 'Version' );
		wp_enqueue_style( 'luxe-account', get_theme_file_uri( 'assets/css/account.css' ), array( 'luxe-lingerie-commerce', 'luxe-shop-interface', 'luxe-glass' ), $version );
		wp_enqueue_script( 'luxe-account', get_theme_file_uri( 'assets/js/account.js' ), array(), $version, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
}
add_action( 'wp_enqueue_scripts', 'luxe_lingerie_woocommerce_assets', 20 );

add_action( 'woocommerce_checkout_before_order_review_heading', static function (): void {
	echo '<section class="luxe-checkout-summary" aria-labelledby="order_review_heading">';
}, 0 );
add_action( 'woocommerce_checkout_after_order_review', static function (): void {
	echo '</section>';
}, PHP_INT_MAX );

add_action( 'before_woocommerce_pay_form', static function ( WC_Order $order ): void {
	if ( $order->has_status( 'failed' ) ) {
		echo '<p role="alert" class="luxe-purchase-result luxe-purchase-result--attention">' . esc_html__( 'پرداخت قبلی تأیید نشد. در صورت تمایل می‌توانید پرداخت همین سفارش را دوباره امتحان کنید.', 'luxe-lingerie' ) . '</p>';
	} elseif ( $order->has_status( 'pending' ) ) {
		echo '<p class="luxe-purchase-result luxe-purchase-result--attention">' . esc_html__( 'این سفارش در انتظار پرداخت است.', 'luxe-lingerie' ) . '</p>';
	}
} );

add_filter( 'the_title', static function ( string $title, int $id = 0 ): string {
	if ( $id < 1 || is_admin() || 'fa_IR' !== determine_locale() || ! function_exists( 'wc_get_page_id' ) ) {
		return $title;
	}
	// WordPress stores initial WooCommerce page titles as content, which translation packs do not replace.
	$defaults = array(
		'shop' => array( 'Shop', __( 'فروشگاه', 'luxe-lingerie' ) ),
		'cart' => array( 'Cart', __( 'سبد خرید', 'luxe-lingerie' ) ),
		'checkout' => array( 'Checkout', __( 'تسویه حساب', 'luxe-lingerie' ) ),
		'myaccount' => array( 'My account', __( 'حساب کاربری', 'luxe-lingerie' ) ),
	);
	foreach ( $defaults as $page => [ $original, $localized ] ) {
		if ( 0 === strcasecmp( $title, $original ) && $id === wc_get_page_id( $page ) ) {
			return $localized;
		}
	}
	return $title;
}, 10, 2 );

function luxe_lingerie_open_store(): void {
	$classes = is_product() ? 'luxe-container luxe-main luxe-store luxe-store--product' : 'luxe-container luxe-main luxe-store';
	printf( '<main id="main-content" tabindex="-1" class="%s">', esc_attr( $classes ) );
}

function luxe_lingerie_close_store(): void {
	echo '</main>';
}

add_action( 'wc_ajax_luxe_drawer', static function (): void {
	nocache_headers();
	if ( ! WC()->cart ) {
		wp_send_json_error( null, 503 );
	}
	wc_maybe_define_constant( 'WOOCOMMERCE_CART', true );
	WC()->cart->calculate_totals();
	ob_start();
	get_template_part( 'template-parts/shop/drawer' );
	wp_send_json_success( ob_get_clean() );
} );
