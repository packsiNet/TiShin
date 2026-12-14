<?php
use LuxeCommerce\Catalog\Filters;
use LuxeCommerce\Catalog\ProductDetails;

defined( 'ABSPATH' ) || exit;

add_action( 'woocommerce_shop_loop_header', static function (): void {
	if ( class_exists( Filters::class ) ) {
		get_template_part( 'template-parts/shop/filters' );
	}
}, 20 );

add_action( 'woocommerce_before_shop_loop_item_title', static function (): void {
	global $product;
	if ( $product instanceof WC_Product && $product->get_date_created() && $product->get_date_created()->getTimestamp() >= time() - 21 * DAY_IN_SECONDS ) {
		echo '<span class="luxe-new-badge">' . esc_html__( 'تازه‌رسیده', 'luxe-lingerie' ) . '</span>';
	}
}, 9 );

add_action( 'woocommerce_after_shop_loop_item_title', static function (): void {
	global $product;
	if ( $product instanceof WC_Product && ! get_post_field( 'post_password', $product->get_id() ) ) {
		get_template_part( 'template-parts/shop/product-options', null, array( 'product' => $product ) );
	}
}, 11 );

add_action( 'woocommerce_after_shop_loop_item', static function (): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	?>
	<div class="luxe-product-controls">
		<button type="button" hidden data-luxe-quick="<?php echo esc_attr( (string) $product->get_id() ); ?>"><?php esc_html_e( 'نمای سریع', 'luxe-lingerie' ); ?></button>
		<button type="button" hidden data-luxe-save="<?php echo esc_attr( (string) $product->get_id() ); ?>" aria-pressed="false"><?php esc_html_e( 'علاقه‌مندی', 'luxe-lingerie' ); ?></button>
	</div>
	<?php if ( ! $product->is_in_stock() ) : ?>
		<p class="luxe-stock-note"><?php esc_html_e( 'ناموجود', 'luxe-lingerie' ); ?></p>
	<?php endif;
}, 12 );

add_action( 'woocommerce_single_product_summary', static function (): void {
	global $product;
	if ( ! $product instanceof WC_Product ) {
		return;
	}
	$availability = $product->get_availability();
	if ( ! $product->is_type( 'variable' ) && ! empty( $availability['availability'] ) ) {
		echo '<p class="luxe-stock-note">' . esc_html( $availability['availability'] ) . '</p>';
	}
	if ( class_exists( ProductDetails::class ) ) {
		$chart = ProductDetails::chart( $product );
		if ( $chart ) {
			get_template_part( 'template-parts/shop/size-guide', null, array( 'chart' => $chart ) );
		}
	}
	?>
	<button type="button" class="luxe-product-save" hidden data-luxe-save="<?php echo esc_attr( (string) $product->get_id() ); ?>" aria-pressed="false"><?php esc_html_e( 'ذخیره در علاقه‌مندی‌ها', 'luxe-lingerie' ); ?></button>
	<?php
}, 29 );

add_action( 'woocommerce_after_single_product_summary', static function (): void {
	if ( is_product() ) {
		?>
		<section hidden data-luxe-recent="<?php echo esc_attr( (string) get_queried_object_id() ); ?>" class="luxe-recent">
			<h2><?php esc_html_e( 'بازدیدهای اخیر', 'luxe-lingerie' ); ?></h2>
			<div class="luxe-mini-grid" data-luxe-items></div>
		</section>
		<?php
	}
}, 35 );

add_action( 'woocommerce_before_variations_form', static function (): void {
	global $product;
	if ( ! $product instanceof WC_Product_Variable ) {
		return;
	}

	$swatches = array();
	foreach ( luxe_home_product_options( $product )['color'] as $color ) {
		if ( $color['hex'] ) {
			$swatches[ $color['attribute'] ][ $color['value'] ] = $color['hex'];
		}
	}
	if ( $swatches ) {
		printf( '<template data-luxe-swatches="%s"></template>', esc_attr( wp_json_encode( $swatches ) ) );
	}
} );

add_action( 'wp_enqueue_scripts', static function (): void {
	if ( ! function_exists( 'WC' ) ) {
		return;
	}
	$version = wp_get_theme( 'luxe-lingerie' )->get( 'Version' );
	wp_enqueue_style( 'luxe-shop-interface', get_theme_file_uri( 'assets/css/commerce.css' ), array( 'luxe-lingerie-storefront' ), $version );
	$dependencies = array();
	$product = is_product() ? wc_get_product( get_queried_object_id() ) : null;
	if ( $product instanceof WC_Product_Variable || is_shop() || is_product_taxonomy() || ( is_search() && 'product' === get_query_var( 'post_type' ) ) ) {
		$dependencies[] = 'wc-add-to-cart-variation';
	}
	if ( is_product() ) {
		wp_enqueue_style( 'luxe-product', get_theme_file_uri( 'assets/css/product.css' ), array( 'luxe-shop-interface', 'luxe-lingerie-commerce', 'luxe-glass' ), $version );
	}
	wp_enqueue_script( 'luxe-shop-interface', get_theme_file_uri( 'assets/js/commerce.js' ), $dependencies, $version, array( 'strategy' => 'defer', 'in_footer' => true ) );
}, 35 );

add_action( 'wp_footer', static function (): void {
	if ( function_exists( 'WC' ) ) {
		get_template_part( 'template-parts/shop/dialogs' );
	}
}, 9 );
