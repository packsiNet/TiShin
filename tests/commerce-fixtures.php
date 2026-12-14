<?php
/**
 * Prepare ordinary WooCommerce data on the disposable, local test installation.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || '1' !== getenv( 'LUXE_ALLOW_TEST_FIXTURES' ) || ! function_exists( 'WC' ) ) {
	throw new RuntimeException( 'Use an explicitly authorized disposable local site.' );
}
if ( get_option( 'luxe_qa_commerce' ) ) {
	WP_CLI::error( 'Commerce fixtures are already installed.' );
}

update_option( 'woocommerce_currency', 'IRT' );
update_option( 'woocommerce_price_thousand_sep', ',' );
update_option( 'woocommerce_price_num_decimals', '0' );
update_option( 'woocommerce_default_country', 'IR:THR' );
update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'woocommerce_enable_guest_checkout', 'yes' );
if ( ! email_exists( 'qa-shopper@example.test' ) ) {
	$buyer = wc_create_new_customer( 'qa-shopper@example.test', 'luxe-qa-shopper', 'luxe-local-purchase-test' );
	if ( is_wp_error( $buyer ) ) {
		WP_CLI::error( $buyer->get_error_message() );
	}
}
update_option( 'woocommerce_enable_coupons', 'yes' );
update_option( 'woocommerce_enable_shipping_calc', 'yes' );
update_option( 'woocommerce_tax_display_cart', 'excl' );
update_option( 'woocommerce_calc_taxes', 'yes' );
update_option( 'woocommerce_prices_include_tax', 'no' );
update_option( 'woocommerce_price_display_suffix', '' );
update_option( 'woocommerce_custom_orders_table_enabled', 'yes' );
update_option( 'woocommerce_luxe_sandbox_settings', array( 'enabled' => 'yes', 'title' => 'پرداخت آزمایشی' ) );
WC_Install::create_pages();
foreach ( array( 'cart' => 'woocommerce_cart', 'checkout' => 'woocommerce_checkout' ) as $name => $shortcode ) {
	wp_update_post( array( 'ID' => wc_get_page_id( $name ), 'post_content' => '[' . $shortcode . ']' ) );
}

function luxe_qa_media( string $name ): int {
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	$file = wp_tempnam( $name );
	copy( dirname( __DIR__ ) . '/preview/media/' . $name, $file );
	$id = media_handle_sideload( array( 'name' => $name, 'tmp_name' => $file ), 0 );
	if ( is_wp_error( $id ) ) WP_CLI::error( $id->get_error_message() );
	return $id;
}

$media = array(
	'rose' => luxe_qa_media( 'product-robe.webp' ), 'plum' => luxe_qa_media( 'product-lace.webp' ),
	'ivory' => luxe_qa_media( 'product-ivory.webp' ), 'video' => luxe_qa_media( 'editorial-motion.webm' ),
);
$sleep = get_term_by( 'slug', 'sleepwear', 'product_cat' );
update_term_meta( $sleep->term_id, 'thumbnail_id', $media['rose'] );
update_term_meta( $sleep->term_id, '_luxe_size_chart', "S,75,87\nL,88,105" );
$collection = wp_insert_term( 'منتخب شب', 'product_tag', array( 'slug' => 'night' ) );

$data = array(
	'pa_size' => array( 'small' => 'کوچک', 'large' => 'بزرگ' ),
	'pa_color' => array( 'rose' => 'زرشکی', 'plum' => 'آلویی' ),
	'pa_cup-size' => array( 'a' => 'A', 'b' => 'B' ),
	'pa_fabric' => array( 'satin' => 'ساتن', 'modal' => 'مودال' ),
);
$attributes = array();
foreach ( $data as $taxonomy => $terms ) {
	$term_ids = array();
	foreach ( $terms as $slug => $label ) {
		$result = wp_insert_term( $label, $taxonomy, array( 'slug' => $slug ) );
		if ( is_wp_error( $result ) ) WP_CLI::error( $result->get_error_message() );
		$term_ids[] = (int) $result['term_id'];
	}
	$attribute = new WC_Product_Attribute();
	$attribute->set_id( wc_attribute_taxonomy_id_by_name( $taxonomy ) );
	$attribute->set_name( $taxonomy );
	$attribute->set_options( $term_ids );
	$attribute->set_visible( true );
	$attribute->set_variation( true );
	$attributes[] = $attribute;
}
$variable = new WC_Product_Variable();
$variable->set_name( 'روبدوشامبر ساتن آزمایشی' );
$variable->set_slug( 'qa-variable-robe' );
$variable->set_status( 'publish' );
$variable->set_sku( 'QA-ROBE' );
$variable->set_image_id( $media['rose'] );
$variable->set_gallery_image_ids( array( $media['plum'], $media['ivory'] ) );
$variable->set_category_ids( array( $sleep->term_id ) );
$variable->set_tag_ids( array( (int) $collection['term_id'] ) );
$variable->set_attributes( $attributes );
$variable->set_short_description( 'روبدوشامبر کمربنددار از پارچه ساتن. این کالا برای بررسی محلی فروشگاه درج شده است.' );
$variable->set_description( 'نمونهٔ محلی برای آزمایش قیمت، موجودی، تصویر و انتخاب ترکیب اندازه و رنگ.' );
$variable->update_meta_data( '_luxe_video', $media['video'] );
$variable->update_meta_data( '_luxe_fabric', 'ساتن نرم با بافت سبک' );
$variable->update_meta_data( '_luxe_care', 'شست‌وشو با آب سرد' );
$variable->update_meta_data( '_luxe_shipping', 'روش و هزینه ارسال در تسویه حساب نمایش داده می‌شود.' );
$variable->update_meta_data( '_luxe_returns', 'متن سیاست بازگشت برای پیش‌نمایش محلی.' );
$variable->save();

$ids = array( 'product' => $variable->get_id() );
foreach ( array(
	'rose' => array( 'small', 'rose', 'a', 'satin', '150000', '125000', 5 ),
	'plum' => array( 'large', 'plum', 'b', 'modal', '200000', '', 4 ),
	'sold' => array( 'small', 'plum', 'a', 'satin', '100000', '', 0 ),
) as $key => [$size, $color, $cup, $fabric, $regular, $sale, $stock] ) {
	$variation = new WC_Product_Variation();
	$variation->set_parent_id( $variable->get_id() );
	$variation->set_status( 'publish' );
	$variation->set_attributes( array( 'pa_size' => $size, 'pa_color' => $color, 'pa_cup-size' => $cup, 'pa_fabric' => $fabric ) );
	$variation->set_sku( 'QA-ROBE-' . strtoupper( $key ) );
	$variation->set_regular_price( $regular );
	$variation->set_sale_price( $sale );
	$variation->set_manage_stock( true );
	$variation->set_stock_quantity( $stock );
	$variation->set_stock_status( $stock ? 'instock' : 'outofstock' );
	$variation->set_image_id( 'rose' === $key ? $media['rose'] : $media['plum'] );
	$ids[ $key ] = $variation->save();
}
WC_Product_Variable::sync( $variable->get_id() );

$simple = new WC_Product_Simple();
$simple->set_name( 'ست ساتن شیری آزمایشی' );
$simple->set_slug( 'qa-simple-satin' );
$simple->set_status( 'publish' );
$simple->set_image_id( $media['ivory'] );
$simple->set_regular_price( '80000' );
$simple->set_category_ids( array( $sleep->term_id ) );
$simple->set_catalog_visibility( 'visible' );
$ids['simple'] = $simple->save();
$variable->set_upsell_ids( array( $ids['simple'] ) );
$variable->save();

$coupon = new WC_Coupon();
$coupon->set_code( 'phase5test' );
$coupon->set_discount_type( 'percent' );
$coupon->set_amount( '10' );
$coupon->save();

WC_Tax::_insert_tax_rate( array(
	'tax_rate_country' => 'IR', 'tax_rate_state' => '', 'tax_rate' => '10.0000',
	'tax_rate_name' => 'مالیات آزمایشی', 'tax_rate_priority' => 1, 'tax_rate_compound' => 0, 'tax_rate_shipping' => 0, 'tax_rate_class' => '',
) );

$zone = new WC_Shipping_Zone();
$zone->set_zone_name( 'ایران آزمایشی' );
$zone->add_location( 'IR', 'country' );
$zone->save();
foreach ( array(
	array( 'luxe_delivery', array( 'title' => 'پست سراسری', 'provider' => 'post', 'cost' => '25000', 'estimate' => '۳ تا ۵ روز', 'tax_status' => 'none' ) ),
	array( 'luxe_delivery', array( 'title' => 'پیک تهران', 'provider' => 'courier', 'cost' => '45000', 'cities' => 'تهران', 'estimate' => '۱ تا ۲ روز', 'tax_status' => 'none' ) ),
	array( 'flat_rate', array( 'title' => 'نرخ ثابت', 'cost' => '30000', 'tax_status' => 'none' ) ),
	array( 'free_shipping', array( 'title' => 'ارسال رایگان', 'requires' => 'min_amount', 'min_amount' => '300000' ) ),
) as [$method, $settings] ) {
	$instance = $zone->add_shipping_method( $method );
	update_option( 'woocommerce_' . $method . '_' . $instance . '_settings', $settings );
	$ids[ $settings['title'] ] = $method . ':' . $instance;
}

update_option( 'luxe_qa_commerce', $ids );
WP_CLI::success( 'Local variable, simple, tax, coupon and shipping fixtures created.' );
