<?php
/**
 * Add 50 clearly labeled sample products through WooCommerce.
 * Run explicitly with WP-CLI and TISHIN_SEED_SAMPLE_CATALOG=1.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'TISHIN_SEED_SAMPLE_CATALOG' ) || ! class_exists( 'WooCommerce' ) ) {
	throw new RuntimeException( 'Run this with WooCommerce and TISHIN_SEED_SAMPLE_CATALOG=1.' );
}

if ( ! class_exists( \LuxeCommerce\Catalog\SampleProducts::class ) ) {
	WP_CLI::error( 'Activate the version of Luxe Commerce Core that prevents sample items from being ordered.' );
}

$currency = get_woocommerce_currency();
if ( ! in_array( $currency, array( 'IRT', 'IRR' ), true ) ) {
	WP_CLI::error( 'The sample prices are defined in toman and require an IRT or IRR store.' );
}

require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';
require_once ABSPATH . 'wp-admin/includes/image.php';

$families = array(
	'ivory' => array( 'ست لباس خواب ساتن', 'sleepwear', 'product-ivory.webp', array( 'شیری', 'کرم' ), 1240000, 7 ),
	'rose'  => array( 'ست تاپ و شلوارک ساتن', 'loungewear', 'boutique-rose.webp', array( 'صورتی چرک', 'شیری' ), 890000, 7 ),
	'sage'  => array( 'ست لباس خواب نخی', 'sleepwear', 'boutique-sage.webp', array( 'سبز سدری', 'استخوانی' ), 1030000, 6 ),
	'robe'  => array( 'روبدوشامبر کمربنددار', 'sleepwear', 'product-robe.webp', array( 'آلویی', 'زرشکی' ), 1420000, 6 ),
	'modal' => array( 'ست راحتی بافت‌دار', 'loungewear', 'product-modal.webp', array( 'موکا', 'بژ' ), 1080000, 6 ),
	'cream' => array( 'روبدوشامبر وافل', 'loungewear', 'boutique-cream.webp', array( 'کرم', 'بژ' ), 1340000, 6 ),
	'lace'  => array( 'سوتین توری', 'intimates', 'product-lace.webp', array( 'زرشکی', 'مشکی' ), 590000, 6 ),
	'plum'  => array( 'نیم‌تنه بدون درز', 'intimates', 'boutique-plum.webp', array( 'آلویی', 'مشکی' ), 490000, 6 ),
);
$media_dir = getenv( 'TISHIN_SAMPLE_MEDIA_DIR' ) ?: dirname( __DIR__ ) . '/preview/media';
foreach ( $families as [ , , $filename ] ) {
	if ( ! is_readable( trailingslashit( $media_dir ) . $filename ) ) {
		WP_CLI::error( 'Missing sample image: ' . $filename );
	}
}

$ensure_term = static function ( $label, $taxonomy, $slug ): int {
	$term = get_term_by( 'slug', $slug, $taxonomy ) ?: get_term_by( 'name', $label, $taxonomy );
	if ( $term ) {
		return (int) $term->term_id;
	}

	$result = wp_insert_term( $label, $taxonomy, array( 'slug' => $slug ) );
	if ( is_wp_error( $result ) ) {
		WP_CLI::error( $result->get_error_message() );
	}
	return (int) $result['term_id'];
};

$categories = array(
	'sleepwear'  => $ensure_term( 'لباس خواب', 'product_cat', 'sleepwear' ),
	'loungewear' => $ensure_term( 'لباس راحتی', 'product_cat', 'loungewear' ),
	'intimates'  => $ensure_term( 'لباس زیر زنانه', 'product_cat', 'intimates' ),
);
$tag_id = $ensure_term( 'نمونه', 'product_tag', 'tishin-sample' );
$marker = \LuxeCommerce\Catalog\SampleProducts::META_KEY;
$factor = 'IRR' === $currency ? 10 : 1;
$ids = array();

foreach ( $families as $family => [ $name, $category, $filename, $colors, $base_price, $count ] ) {
	$attachments = get_posts( array(
		'post_type'      => 'attachment',
		'post_status'    => 'inherit',
		'fields'         => 'ids',
		'posts_per_page' => 1,
		'meta_key'       => '_tishin_sample_catalog_image',
		'meta_value'     => $filename,
	) );
	$image_id = (int) ( $attachments[0] ?? 0 );
	if ( ! $image_id ) {
		$copy = wp_tempnam( $filename );
		if ( ! $copy || ! copy( trailingslashit( $media_dir ) . $filename, $copy ) ) {
			WP_CLI::error( 'Cannot prepare image: ' . $filename );
		}
		$image_id = media_handle_sideload( array( 'name' => $filename, 'tmp_name' => $copy ), 0, $name );
		if ( is_wp_error( $image_id ) ) {
			wp_delete_file( $copy );
			WP_CLI::error( $image_id->get_error_message() );
		}
		update_post_meta( $image_id, '_tishin_sample_catalog_image', $filename );
		update_post_meta( $image_id, '_wp_attachment_image_alt', $name . ' نمونه' );
	}

	$sizes = 'lace' === $family ? array( '75B', '80B', '85B' ) : array( 'S', 'M', 'L' );
	$attributes = array();
	foreach ( array( 'رنگ' => $colors, 'سایز' => $sizes ) as $label => $choices ) {
		$attribute = new WC_Product_Attribute();
		$attribute->set_name( $label );
		$attribute->set_options( $choices );
		$attribute->set_position( count( $attributes ) );
		$attribute->set_variation( true );
		$attribute->set_visible( true );
		$attributes[] = $attribute;
	}

	for ( $model = 1; $model <= $count; $model++ ) {
		$sku = sprintf( 'TS-SAMPLE-%s-%02d', strtoupper( $family ), $model );
		$price = $base_price + ( $model - 1 ) * 45000;
		$existing_id = wc_get_product_id_by_sku( $sku );
		if ( $existing_id && 'yes' !== get_post_meta( $existing_id, $marker, true ) ) {
			WP_CLI::error( 'SKU belongs to an existing non-sample product: ' . $sku );
		}

		$product = new WC_Product_Variable( $existing_id ?: 0 );
		$product->set_name( sprintf( '%s مدل %02d (نمونه)', $name, $model ) );
		$product->set_sku( $sku );
		$product->set_slug( strtolower( $sku ) );
		$product->set_catalog_visibility( 'visible' );
		$product->set_category_ids( array( $categories[ $category ] ) );
		$product->set_tag_ids( array( $tag_id ) );
		$product->set_image_id( $image_id );
		$product->set_short_description( 'محصول نمونه برای بررسی فروشگاه. تصویر، قیمت و موجودی برای نمایش آزمایشی هستند.' );
		$product->set_description( 'رنگ و سایز دلخواه را انتخاب کنید تا ترکیب و قیمت آن را در سبد خرید آزمایش کنید. این محصول برای فروش یا ارسال عرضه نشده است.' );
		$product->set_attributes( $attributes );
		$product->update_meta_data( $marker, 'yes' );
		if ( ! $existing_id ) {
			$product->set_status( 'draft' );
		}
		$product_id = $product->save();

		foreach ( $colors as $color_index => $color ) {
			foreach ( $sizes as $size_index => $size ) {
				$variant_sku = sprintf( '%s-%d-%s', $sku, $color_index + 1, $size );
				$variation_id = wc_get_product_id_by_sku( $variant_sku );
				$variation = new WC_Product_Variation( $variation_id ?: 0 );
				if ( $variation_id && $variation->get_parent_id() !== $product_id ) {
					WP_CLI::error( 'Variation SKU belongs to a different product: ' . $variant_sku );
				}
				$variation->set_parent_id( $product_id );
				$variation->set_sku( $variant_sku );
				$variation->set_attributes( array( sanitize_title( 'رنگ' ) => $color, sanitize_title( 'سایز' ) => $size ) );
				$regular_price = $price + $color_index * 25000 + $size_index * 10000;
				$variation->set_regular_price( (string) ( $regular_price * $factor ) );
				$variation->set_sale_price( 0 === $model % 3 ? (string) ( ( $regular_price - 75000 ) * $factor ) : '' );
				$variation->set_manage_stock( true );
				$variation->set_stock_quantity( $color_index === 1 && $size_index === 2 ? 0 : 4 + $model + $size_index );
				$variation->set_status( 'publish' );
				$variation->save();
			}
		}

		$product = WC_Product_Variable::sync( $product_id );
		$product->set_status( 'publish' );
		$product->save();
		$ids[] = $product_id;
	}
}

WP_CLI::success( sprintf( 'Published %d sample products with color and size options.', count( $ids ) ) );
