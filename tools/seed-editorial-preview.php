<?php
/**
 * Populate a disposable local install with editorial artwork and illustrative catalog records.
 * The script creates no customers, reviews, transactions or subscriptions.
 */

use LuxeCommerce\Brand;
use LuxeCommerce\Homepage;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || '1' !== getenv( 'LUXE_ALLOW_TEST_FIXTURES' ) ) {
	throw new RuntimeException( 'Use a disposable local site with LUXE_ALLOW_TEST_FIXTURES=1.' );
}
if ( ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true ) || ! class_exists( Homepage::class ) || ! function_exists( 'WC' ) ) {
	WP_CLI::error( 'Activate the project extensions and WooCommerce on a loopback site first.' );
}
if ( get_option( 'luxe_editorial_preview_seeded' ) ) {
	WP_CLI::error( 'This preview has already been populated. Edit its campaigns in WordPress or use a fresh local site.' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

function luxe_preview_attachment( string $filename, string $alt ): int {
	$path = dirname( __DIR__ ) . '/preview/media/' . $filename;
	$copy = wp_tempnam( $filename );
	if ( ! $copy || ! is_readable( $path ) || ! copy( $path, $copy ) ) {
		WP_CLI::error( 'Cannot prepare ' . $filename );
	}
	$id = media_handle_sideload( array( 'name' => $filename, 'tmp_name' => $copy ), 0 );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $copy );
		WP_CLI::error( $id->get_error_message() );
	}
	if ( $alt ) {
		update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	}
	return $id;
}

$artwork = array(
	'hero-wide.webp'         => 'روبدوشامبر ساتن زرشکی در نور گرم',
	'hero-mobile.webp'       => 'روبدوشامبر زرشکی در یک قاب عمودی',
	'editorial.webp'          => 'نمای نزدیک ساتن شامپاینی و تور زرشکی',
	'category-sleepwear.webp' => 'لباس خواب ساتن شیری روی صندلی چوبی',
	'category-intimates.webp' => 'ست لباس زیر توری زرشکی',
	'category-lounge.webp'    => 'لباس راحتی بافت‌دار قهوه‌ای',
	'product-ivory.webp'     => 'ست لباس خواب شیری با دوردوزی تیره',
	'product-lace.webp'      => 'سوتین توری زرشکی',
	'product-robe.webp'      => 'روبدوشامبر کمربنددار آلویی',
	'product-modal.webp'     => 'ست راحتی بافت‌دار موکا',
);
$media = array();
foreach ( $artwork as $filename => $alt ) {
	$media[ $filename ] = luxe_preview_attachment( $filename, $alt );
}

$terms = array();
foreach ( array( 'sleepwear' => 'لباس خواب', 'intimates' => 'لباس زیر', 'lounge' => 'لباس راحتی' ) as $key => $label ) {
	$term = wp_insert_term( $label, 'product_cat', array( 'slug' => 'preview-' . $key ) );
	if ( is_wp_error( $term ) ) {
		WP_CLI::error( $term->get_error_message() );
	}
	$terms[ $key ] = (int) $term['term_id'];
	update_term_meta( $terms[ $key ], 'thumbnail_id', $media[ "category-$key.webp" ] );
}

update_option( 'woocommerce_currency', 'IRR' );
update_option( 'woocommerce_price_num_decimals', '0' );
update_option( 'woocommerce_default_country', 'IR' );
update_option( 'woocommerce_coming_soon', 'no' );

$products = array();
$catalog = array(
	'ivory' => array( 'ست لباس خواب ساتن شیری', 'sleepwear', '14200000', 5 ),
	'lace'  => array( 'سوتین توری زرشکی', 'intimates', '8700000', 8 ),
	'robe'  => array( 'روبدوشامبر ساتن آلویی', 'sleepwear', '16300000', 3 ),
	'modal' => array( 'ست راحتی بافت‌دار موکا', 'lounge', '12100000', 0 ),
);
$age = 0;
foreach ( $catalog as $key => [$name, $category, $price, $sample_sales] ) {
	$product = new WC_Product_Simple();
	$product->set_name( $name );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_description( 'این محصول دادهٔ نمونه برای پیش‌نمایش فروشگاه است.' );
	$product->set_sku( 'editorial-preview-' . $key );
	$product->set_regular_price( $price );
	$product->set_category_ids( array( $terms[ $category ] ) );
	$product->set_image_id( $media[ "product-$key.webp" ] );
	$product->set_featured( in_array( $key, array( 'ivory', 'lace' ), true ) );
	$product->set_date_created( time() - DAY_IN_SECONDS * ++$age );
	$product->set_total_sales( $sample_sales );
	$products[ $key ] = $product->save();
}

$front = wp_insert_post( array(
	'post_type' => 'page', 'post_status' => 'publish', 'post_title' => 'خانه', 'post_name' => 'editorial-preview',
), true );
if ( is_wp_error( $front ) ) {
	WP_CLI::error( $front->get_error_message() );
}
update_option( 'show_on_front', 'page' );
update_option( 'page_on_front', $front );

$sleepwear_url = get_term_link( $terms['sleepwear'], 'product_cat' );
$intimates_url = get_term_link( $terms['intimates'], 'product_cat' );
$lounge_url    = get_term_link( $terms['lounge'], 'product_cat' );
$catalog_url   = wc_get_page_permalink( 'shop' );

$campaigns = array(
	array( 'زیبایی در خلوت شب', 'hero', 'مجموعه‌ی شب', 'لباس خواب و لباس زیر زنانه با بافت‌های لطیف و رنگ‌های عمیق.', 'مشاهده مجموعه', $sleepwear_url, 'hero-wide.webp', 'hero-mobile.webp', 0 ),
	array( 'بافتِ لحظه‌های آرام', 'hero', 'از نزدیک', 'نگاهی نزدیک به بافت پارچه و جزئیات دوخت.', 'لباس راحتی', $lounge_url, 'editorial.webp', '', 1 ),
	array( 'ظرافتِ هر شب', 'feature', 'مجموعه منتخب', 'تور ظریف و رنگ زرشکی در مجموعه لباس زیر زنانه.', 'مشاهده لباس زیر', $intimates_url, 'category-intimates.webp', '', 0 ),
	array( 'بافت، نور و حرکت', 'editorial', 'قاب نزدیک', 'درخشش ساتن و بافت تور در حرکت آرام نور.', '', '', 'editorial.webp', '', 0 ),
	array( 'روشنای صبح', 'editorial', 'ساتن شیری', 'لباس خواب ساتن با لبه‌دوزی ظریف.', 'مشاهده لباس خواب', $sleepwear_url, 'category-sleepwear.webp', '', 1 ),
	array( 'آرامشِ یک عصر', 'editorial', 'بافت‌های نرم', 'مجموعهٔ لباس راحتی با رنگ‌های گرم.', 'مشاهده لباس راحتی', $lounge_url, 'category-lounge.webp', '', 2 ),
	array( 'جزئیاتی که حس می‌شوند', 'story', 'داستان ما', 'پارچه، رنگ و دوخت کنار هم تعیین می‌کنند که یک لباس چه حسی دارد. این مجموعه از همین جزئیات شروع می‌شود.', '', '', 'category-lounge.webp', '', 0 ),
	array( 'شب‌های بلند، پارچه‌های نرم', 'seasonal', 'منتخب فصل', 'لباس خواب برای شب‌های آرام و صبح‌های بی‌عجله.', 'مشاهده لباس خواب', $sleepwear_url, 'category-sleepwear.webp', '', 0 ),
);

foreach ( $campaigns as [$title, $placement, $kicker, $description, $label, $url, $image, $mobile, $order] ) {
	$id = wp_insert_post( array( 'post_type' => Homepage::CAMPAIGN, 'post_status' => 'publish', 'post_title' => $title, 'menu_order' => $order ), true );
	if ( is_wp_error( $id ) ) {
		WP_CLI::error( $id->get_error_message() );
	}
	Homepage::save_campaign( $id, array(
		'placement'   => $placement, 'kicker' => $kicker, 'description' => $description,
		'cta_label'   => $label, 'cta_url' => $url,
		'image_id'    => $media[ $image ],
		'mobile_id'   => $media[ $mobile ] ?? 0,
	) );
}

update_option( Homepage::OPTION, Homepage::sanitize_settings( array(
	'enabled' => true,
	'categories' => array_values( $terms ),
	'highlights' => array( $products['robe'], $products['lace'], $products['ivory'], $products['modal'] ),
	'social_images' => array( $media['category-sleepwear.webp'], $media['product-lace.webp'], $media['editorial.webp'], $media['product-modal.webp'] ),
) ) );
update_option( Brand::OPTION, Brand::sanitize( array(
	'name' => 'نام برند', 'announcement' => 'پیش‌نمایش مجموعهٔ لباس خواب و لباس زیر زنانه', 'announcement_url' => $catalog_url,
	'footer_note' => 'پیش‌نمایش فروشگاه با محصولات و تصاویر نمونه',
) ) );

$menu = wp_create_nav_menu( 'Editorial preview' );
if ( is_wp_error( $menu ) ) {
	WP_CLI::error( $menu->get_error_message() );
}
foreach ( array( 'فروشگاه' => $catalog_url, 'داستان ما' => home_url( '/#luxe-story' ) ) as $label => $url ) {
	wp_update_nav_menu_item( $menu, 0, array( 'menu-item-title' => $label, 'menu-item-url' => $url, 'menu-item-status' => 'publish' ) );
}
set_theme_mod( 'nav_menu_locations', array( 'primary' => $menu, 'footer' => $menu ) );

update_option( 'luxe_editorial_preview_seeded', true );
WP_CLI::success( 'Editable editorial preview created. Products, prices and sales counts are local fixtures.' );

require __DIR__ . '/seed-boutique-preview.php';
