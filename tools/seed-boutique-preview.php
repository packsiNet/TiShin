<?php
/** Add photographed variable products to the disposable editorial preview. */
use LuxeCommerce\Brand;
use LuxeCommerce\Homepage;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || '1' !== getenv( 'LUXE_ALLOW_TEST_FIXTURES' )
	|| ! in_array( wp_parse_url( home_url(), PHP_URL_HOST ), array( 'localhost', '127.0.0.1' ), true )
	|| ! get_option( 'luxe_editorial_preview_seeded' ) || ! function_exists( 'WC' ) ) {
	throw new RuntimeException( 'Run this only on the disposable editorial preview.' );
}

if ( get_option( 'luxe_boutique_preview_seeded' ) ) {
	return;
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

function luxe_boutique_media( string $key, string $alt ): int {
	$existing = get_posts( array(
		'post_type' => 'attachment', 'post_status' => 'inherit', 'fields' => 'ids', 'numberposts' => 1,
		'meta_key' => '_luxe_demo_asset', 'meta_value' => $key,
	) );
	if ( $existing ) {
		return (int) $existing[0];
	}
	$filename = 'boutique-' . $key . '.webp';
	$source   = dirname( __DIR__ ) . '/preview/media/' . $filename;
	$copy     = wp_tempnam( $filename );
	if ( ! $copy || ! is_readable( $source ) || ! copy( $source, $copy ) ) {
		throw new RuntimeException( 'Cannot prepare ' . $filename );
	}
	$id = media_handle_sideload( array( 'name' => $filename, 'tmp_name' => $copy ), 0 );
	if ( is_wp_error( $id ) ) {
		wp_delete_file( $copy );
		throw new RuntimeException( $id->get_error_message() );
	}
	update_post_meta( $id, '_luxe_demo_asset', $key );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return $id;
}

$terms = array(
	'color' => array( 'رنگ', array( 'ivory' => 'شیری', 'black' => 'مشکی', 'wine' => 'زرشکی', 'plum' => 'آلویی', 'mocha' => 'موکا', 'beige' => 'بژ', 'sage' => 'سبز سدری', 'rose' => 'صورتی چرک', 'cream' => 'کرم' ) ),
	'size'  => array( 'سایز', array( 's' => 'S', 'm' => 'M', 'l' => 'L', 'xl' => 'XL', '75b' => '۷۵B', '80b' => '۸۰B', '85b' => '۸۵B' ) ),
);
$attributes = array();
foreach ( $terms as $slug => [ $label, $values ] ) {
	$id = wc_attribute_taxonomy_id_by_name( $slug ) ?: wc_create_attribute( array( 'name' => $label, 'slug' => $slug, 'type' => 'select', 'order_by' => 'id' ) );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	$taxonomy = wc_attribute_taxonomy_name( $slug );
	if ( ! taxonomy_exists( $taxonomy ) ) {
		// The permanent taxonomy will be registered by WooCommerce on the next request.
		register_taxonomy( $taxonomy, 'product', array( 'label' => $label ) );
	}
	$attributes[ $slug ] = array( 'id' => (int) $id, 'taxonomy' => $taxonomy, 'terms' => array() );
	foreach ( $values as $key => $name ) {
		$term = term_exists( $key, $taxonomy ) ?: wp_insert_term( $name, $taxonomy, array( 'slug' => $key ) );
		if ( is_wp_error( $term ) ) {
			throw new RuntimeException( $term->get_error_message() );
		}
		$attributes[ $slug ]['terms'][ $key ] = (int) $term['term_id'];
	}
}

$catalog = array(
	'ivory' => array( 'ست لباس خواب ساتن شیری', 'sleepwear', 1420000, array( 'ivory', 'black' ), array( 's', 'm', 'l' ) ),
	'rose'  => array( 'ست تاپ و شلوارک ساتن رز', 'sleepwear', 1180000, array( 'rose', 'ivory' ), array( 's', 'm', 'l' ) ),
	'robe'  => array( 'روبدوشامبر ساتن آلویی', 'sleepwear', 1630000, array( 'plum', 'wine' ), array( 's', 'm', 'l', 'xl' ) ),
	'modal' => array( 'ست راحتی بافت‌دار موکا', 'lounge', 1210000, array( 'mocha', 'beige' ), array( 's', 'm', 'l' ) ),
	'sage'  => array( 'ست لباس خواب نخی سدری', 'sleepwear', 1490000, array( 'sage', 'ivory' ), array( 's', 'm', 'l', 'xl' ) ),
	'lace'  => array( 'سوتین توری زرشکی', 'intimates', 870000, array( 'wine', 'black' ), array( '75b', '80b', '85b' ) ),
	'cream' => array( 'روبدوشامبر وافل کرم', 'lounge', 1860000, array( 'cream', 'beige' ), array( 'm', 'l', 'xl' ) ),
	'plum'  => array( 'نیم‌تنه بدون درز آلویی', 'intimates', 760000, array( 'plum', 'black' ), array( 's', 'm', 'l' ) ),
);
if ( 'IRR' === get_woocommerce_currency() ) {
	update_option( 'woocommerce_currency', 'IRT' );
}
$currency = get_woocommerce_currency();
if ( 'IRT' !== $currency ) {
	throw new RuntimeException( 'The disposable boutique preview expects Toman.' );
}

$rank = 0;
foreach ( $catalog as $key => [ $name, $category, $price, $colors, $sizes ] ) {
	$sku = 'editorial-preview-' . $key;
	$id  = wc_get_product_id_by_sku( $sku );
	$product = new WC_Product_Variable( $id ?: 0 );
	$product->set_sku( $sku );
	$product->set_name( $name );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'visible' );
	$product->set_date_created( time() - HOUR_IN_SECONDS * ++$rank );
	$product->set_description( 'محصول نمونهٔ این پیش‌نمایش فروشگاه با امکان انتخاب رنگ و سایز.' );
	if ( ! $id ) {
		$product->set_image_id( luxe_boutique_media( $key, $name ) );
	}
	$category_term = get_term_by( 'slug', 'preview-' . $category, 'product_cat' );
	if ( $category_term ) {
		$product->set_category_ids( array( $category_term->term_id ) );
	}
	$product_attributes = array();
	foreach ( array( 'color' => $colors, 'size' => $sizes ) as $slug => $values ) {
		$definition = $attributes[ $slug ];
		$attribute = new WC_Product_Attribute();
		$attribute->set_id( $definition['id'] );
		$attribute->set_name( $definition['taxonomy'] );
		$attribute->set_options( array_map( static fn ( string $value ): int => $definition['terms'][ $value ], $values ) );
		$attribute->set_variation( true );
		$attribute->set_visible( true );
		$product_attributes[] = $attribute;
	}
	$product->set_attributes( $product_attributes );
	$product_id = $product->save();

	foreach ( $colors as $color ) {
		foreach ( $sizes as $size ) {
			$variant_sku = $sku . '-' . $color . '-' . $size;
			$variation = new WC_Product_Variation( wc_get_product_id_by_sku( $variant_sku ) ?: 0 );
			$variation->set_parent_id( $product_id );
			$variation->set_sku( $variant_sku );
			$variation->set_attributes( array( 'pa_color' => $color, 'pa_size' => $size ) );
			$variation->set_regular_price( (string) $price );
			$variation->set_sale_price( 'lace' === $key ? '745000' : '' );
			$variation->set_manage_stock( true );
			$variation->set_stock_quantity( 12 );
			$variation->set_status( 'publish' );
			$variation->save();
		}
	}
	WC_Product_Variable::sync( $product_id );
	wc_delete_product_transients( $product_id );
}

$foundation_id = wc_get_product_id_by_sku( 'luxe-foundation-qa' );
if ( $foundation_id && ( $foundation = wc_get_product( $foundation_id ) ) ) {
	$foundation->set_catalog_visibility( 'hidden' );
	$foundation->save();
}

$hero = Homepage::active_campaigns()['hero'][0] ?? null;
if ( $hero && 'زیبایی در خلوت شب' === $hero['title'] ) {
	$hero_image = luxe_boutique_media( 'hero', 'روبدوشامبر زرشکی و لباس خواب ساتن روی صندلی کرم' );
	wp_update_post( array( 'ID' => $hero['id'], 'post_title' => 'لباس خواب و راحتی زنانه' ) );
	Homepage::save_campaign( $hero['id'], array_replace( $hero, array(
		'kicker' => 'کالکشن ساتن و نخی', 'description' => 'ست‌های خواب، روبدوشامبر و لباس زیر زنانه را در رنگ‌ها و سایزهای مختلف ببینید.',
		'cta_label' => 'مشاهده محصولات', 'cta_url' => luxe_lingerie_shop_url(), 'image_id' => $hero_image, 'mobile_id' => 0,
	) ) );
}
$brand = Brand::get();
if ( 'نام برند' === $brand['name'] ) {
	update_option( Brand::OPTION, Brand::sanitize( array_replace( $brand, array(
		'name' => 'فروشگاه', 'announcement' => '', 'announcement_url' => '',
	) ) ) );
}
update_option( 'luxe_boutique_preview_seeded', true );
WP_CLI::success( 'Boutique preview now has eight products with selectable colors and sizes.' );
