<?php
/**
 * Integration assertions and fixtures for a disposable local WordPress installation.
 * Run using WP-CLI eval-file with LUXE_ALLOW_TEST_FIXTURES=1.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || '1' !== getenv( 'LUXE_ALLOW_TEST_FIXTURES' ) ) {
	throw new RuntimeException( 'Use a disposable local site and explicitly enable fixtures.' );
}
if ( ! class_exists( \LuxeCommerce\Brand::class ) || ! function_exists( 'WC' ) || 'luxe-lingerie' !== get_stylesheet() ) {
	WP_CLI::error( 'Activate the custom theme, business plugin, and WooCommerce first.' );
}

function luxe_verify( bool $result, string $label ): void {
	if ( ! $result ) {
		WP_CLI::error( $label );
	}
	WP_CLI::log( 'PASS ' . $label );
}

luxe_verify( current_theme_supports( 'woocommerce' ), 'Theme declares WooCommerce presentation support' );
luxe_verify( is_rtl() && 'fa_IR' === get_locale(), 'Installed Persian locale is RTL' );
luxe_verify( 'Asia/Tehran' === wp_timezone_string(), 'WordPress timezone is Tehran' );
luxe_verify( 'پرش به محتوا' === __( 'Skip to content', 'luxe-lingerie' ), 'Bundled theme catalog loads' );
luxe_verify( 'هویت فروشگاه' === __( 'Store identity', 'luxe-commerce-core' ), 'Bundled plugin catalog loads' );

$invalid = \LuxeCommerce\Brand::sanitize(
	array(
		'name'             => array( 'unexpected' ),
		'logo_id'          => -2,
		'palette'          => 'unknown',
		'announcement'     => '<b>پیام</b>',
		'announcement_url' => 'javascript:alert(1)',
		'footer_note'      => "یک\nدو",
	)
);
luxe_verify(
	'' === $invalid['name'] && 0 === $invalid['logo_id'] && 'foundation' === $invalid['palette']
	&& 'پیام' === $invalid['announcement'] && '' === $invalid['announcement_url'] && "یک\nدو" === $invalid['footer_note'],
	'Settings reject invalid types, attachment IDs, palettes and URL protocols'
);

$previous = \LuxeCommerce\Brand::get();
luxe_verify( $previous === \LuxeCommerce\Brand::sanitize( null ), 'A malformed option submission preserves its stored value' );

if ( ! wc_get_page_id( 'shop' ) || wc_get_page_id( 'shop' ) < 0 ) {
	WC_Install::create_pages();
}
foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $page ) {
	luxe_verify( luxe_lingerie_woo_page_exists( $page ), "WooCommerce owns a published $page page" );
}

foreach ( array( 'cart' => 'woocommerce_cart', 'checkout' => 'woocommerce_checkout' ) as $page => $shortcode ) {
	wp_update_post( array( 'ID' => wc_get_page_id( $page ), 'post_content' => '[' . $shortcode . ']' ) );
}
update_option( 'woocommerce_enable_guest_checkout', 'yes' );
update_option( 'woocommerce_coming_soon', 'no' );

$front = get_page_by_path( 'foundation-home' );
$front_id = wp_insert_post(
	array(
		'ID'           => $front->ID ?? 0,
		'post_name'    => 'foundation-home',
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => 'خانه آزمایشی',
		'post_content' => '<p>یادداشت نمونه برای بررسی پوسته.</p>',
		'post_excerpt' => 'نمونه‌ای برای بررسی چیدمان فروشگاه.',
	),
	true
);
luxe_verify( is_int( $front_id ) && $front_id > 0, 'A local homepage fixture exists' );
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $front_id );

$media_path = getenv( 'LUXE_FIXTURE_MEDIA' );
if ( $media_path && is_readable( $media_path ) && ! has_post_thumbnail( $front_id ) ) {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$temporary = wp_tempnam( basename( $media_path ) );
	copy( $media_path, $temporary );
	$image_id = media_handle_sideload( array( 'name' => basename( $media_path ), 'tmp_name' => $temporary ), $front_id );
	luxe_verify( is_int( $image_id ) && $image_id > 0 && wp_attachment_is_image( $image_id ), 'WordPress imported optional local hero media' );
	update_post_meta( $image_id, '_wp_attachment_image_alt', 'نمونه تصویر برای آزمایش چیدمان' );
	set_post_thumbnail( $front_id, $image_id );
}

$menu = wp_get_nav_menu_object( 'Phase 2 QA' );
if ( ! $menu ) {
	$menu_id = wp_create_nav_menu( 'Phase 2 QA' );
	luxe_verify( is_int( $menu_id ) && $menu_id > 0, 'The local primary menu exists' );
	$parent = wp_update_nav_menu_item( $menu_id, 0, array(
		'menu-item-title'  => 'فروشگاه',
		'menu-item-url'    => wc_get_page_permalink( 'shop' ),
		'menu-item-status' => 'publish',
	) );
	wp_update_nav_menu_item( $menu_id, 0, array(
		'menu-item-title'     => 'حساب کاربری',
		'menu-item-url'       => wc_get_page_permalink( 'myaccount' ),
		'menu-item-parent-id' => $parent,
		'menu-item-status'    => 'publish',
	) );
	$locations = get_nav_menu_locations();
	$locations['primary'] = $menu_id;
	set_theme_mod( 'nav_menu_locations', $locations );
}

$sku = 'luxe-foundation-qa';
$product_id = wc_get_product_id_by_sku( $sku );
$product = $product_id ? wc_get_product( $product_id ) : new WC_Product_Simple();
$product->set_name( 'محصول آزمایشی' );
$product->set_sku( $sku );
$product->set_status( 'publish' );
$product->set_regular_price( '125000' );
$product->set_virtual( true );
$product->set_manage_stock( true );
$product->set_stock_quantity( 3 );
$product->set_stock_status( 'instock' );
$product->save();
luxe_verify( wc_get_product( $product->get_id() )->is_purchasable(), 'WooCommerce owns the purchasable fixture' );

$settings = \LuxeCommerce\Brand::sanitize( array(
	'name' => 'فروشگاه آزمایشی',
	'palette' => 'foundation',
	'announcement' => 'اطلاعیه نمونه',
	'announcement_url' => wc_get_page_permalink( 'shop' ),
	'footer_note' => 'یادداشت آزمایشی',
) );
update_option( \LuxeCommerce\Brand::OPTION, $settings );
luxe_verify( \LuxeCommerce\Brand::get() === luxe_lingerie_brand(), 'Theme reads the saved business configuration' );
WP_CLI::success( 'Foundation integration checks and fixture setup completed.' );
