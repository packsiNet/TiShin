<?php
defined( 'ABSPATH' ) || exit;
?>
<div hidden id="luxe-shop-config"
	data-products="<?php echo esc_url( rest_url( 'luxe/v1/products' ) ); ?>"
	<?php if ( is_user_logged_in() && class_exists( \LuxeCommerce\Account\Customer::class ) ) : ?>
		data-wishlist="<?php echo esc_url( rest_url( 'luxe/v1/wishlist' ) ); ?>"
		data-wishlist-nonce="<?php echo esc_attr( wp_create_nonce( 'wp_rest' ) ); ?>"
	<?php endif; ?>
	data-cart="<?php echo esc_url( WC_AJAX::get_endpoint( 'luxe_drawer' ) ); ?>"
	data-loading="<?php esc_attr_e( 'در حال دریافت…', 'luxe-lingerie' ); ?>"
	data-error="<?php esc_attr_e( 'دریافت اطلاعات ممکن نشد. دوباره تلاش کنید.', 'luxe-lingerie' ); ?>"
	data-empty="<?php esc_attr_e( 'موردی پیدا نشد.', 'luxe-lingerie' ); ?>"></div>
<?php
foreach ( array(
	'quick' => __( 'نمای سریع محصول', 'luxe-lingerie' ), 'saved' => __( 'علاقه‌مندی‌ها', 'luxe-lingerie' ), 'cart' => __( 'سبد خرید', 'luxe-lingerie' ),
) as $name => $title ) :
	?>
	<dialog id="luxe-<?php echo esc_attr( $name ); ?>-dialog" class="luxe-shop-dialog <?php echo 'cart' === $name ? 'luxe-cart-drawer' : ''; ?>" aria-labelledby="luxe-shop-<?php echo esc_attr( $name ); ?>-title">
		<header>
			<h2 id="luxe-shop-<?php echo esc_attr( $name ); ?>-title"><?php echo esc_html( $title ); ?></h2>
			<form method="dialog"><button class="luxe-icon-button" autofocus type="submit"><?php get_template_part( 'template-parts/icon', null, array( 'name' => 'close' ) ); ?><span class="screen-reader-text"><?php esc_html_e( 'بستن', 'luxe-lingerie' ); ?></span></button></form>
		</header>
		<p class="screen-reader-text" role="status" data-shop-status></p>
		<div data-shop-body></div>
		<?php if ( 'cart' === $name ) : ?><a class="luxe-drawer-cart-link" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php esc_html_e( 'نمایش صفحه سبد خرید', 'luxe-lingerie' ); ?></a><?php endif; ?>
	</dialog>
<?php endforeach; ?>
