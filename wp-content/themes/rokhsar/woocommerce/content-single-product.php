<?php
/**
 * The template for displaying product content in the single-product.php template
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 */

defined( 'ABSPATH' ) || exit;

global $product;

/**
 * Hook: woocommerce_before_single_product.
 */
do_action( 'woocommerce_before_single_product' );

if ( post_password_required() ) {
	echo get_the_password_form(); // WPCS: XSS ok.
	return;
}
?>
<div id="product-<?php the_ID(); ?>" <?php wc_product_class( 'dakhl-product-layout', $product ); ?>>

	<?php
	/**
	 * Hook: woocommerce_before_single_product_summary.
	 *
	 * @hooked woocommerce_show_product_sale_flash - 10
	 * @hooked woocommerce_show_product_images - 20
	 */
	do_action( 'woocommerce_before_single_product_summary' );
	?>
	
	<div class="dakhl-mobile-unified-bottom-sheet">
		<!-- Mobile Sticky Section Nav -->
		<div class="dakhl-mobile-sticky-nav dakhl-mobile-only">
			<ul class="dakhl-sticky-nav-list">
				<li><a href="#dakhl-specs-section">مشخصات</a></li>
				<li><a href="#dakhl-expert-review">بررسی تخصصی</a></li>
				<li><a href="#reviews">دیدگاه و پرسش</a></li>
				<li><a href="#dakhl-related-products">پیشنهاد ما</a></li>
			</ul>
		</div>

		<div class="summary entry-summary">
			<?php
			/**
			 * Hook: woocommerce_single_product_summary.
			 */
			do_action( 'woocommerce_single_product_summary' );
			?>
		</div>

		<?php
		/**
		 * Hook: woocommerce_after_single_product_summary.
		 */
		do_action( 'woocommerce_after_single_product_summary' );
		?>
	</div>
</div>

<?php do_action( 'woocommerce_after_single_product' ); ?>
