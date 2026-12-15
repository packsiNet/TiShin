<?php
defined( 'ABSPATH' ) || exit;

$products = do_shortcode( '[products limit="12" columns="4" orderby="date" order="DESC" visibility="visible"]' );
if ( ! str_contains( $products, 'dakhl-loop-product-card' ) ) {
	return;
}
?>
<section class="dakhl-shop-products-wrapper" aria-labelledby="tishin-home-products-title">
	<h2 id="tishin-home-products-title"><?php esc_html_e( 'تازه‌های فروشگاه', 'dakhl' ); ?></h2>
	<?php echo $products; // WooCommerce renders the product cards. ?>
	<a href="<?php echo esc_url( wc_get_page_permalink( 'shop' ) ); ?>"><?php esc_html_e( 'مشاهده همه محصولات', 'dakhl' ); ?></a>
</section>
