<?php
defined( 'ABSPATH' ) || exit;
$cart = WC()->cart;
if ( $cart->is_empty() ) :
	?>
	<p class="luxe-empty"><?php esc_html_e( 'سبد خرید خالی است.', 'luxe-lingerie' ); ?></p>
	<?php
	return;
endif;
?>
<form method="post" action="<?php echo esc_url( wc_get_cart_url() ); ?>">
	<ul class="luxe-drawer-items">
		<?php foreach ( $cart->get_cart() as $key => $item ) : ?>
			<?php $product = $item['data']; ?>
			<li>
				<?php echo $product->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
				<div>
					<a href="<?php echo esc_url( $product->get_permalink() ); ?>"><?php echo esc_html( $product->get_name() ); ?></a>
					<?php echo wc_get_formatted_cart_item_data( $item ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
					<?php echo wp_kses_post( $cart->get_product_subtotal( $product, $item['quantity'] ) ); ?>
					<div class="luxe-drawer-item-actions">
						<?php
						woocommerce_quantity_input( array(
							'input_name' => 'cart[' . $key . '][qty]', 'input_value' => $item['quantity'],
							'min_value' => 0, 'max_value' => $product->get_max_purchase_quantity(), 'product_name' => $product->get_name(),
						), $product );
						?>
						<a href="<?php echo esc_url( wc_get_cart_remove_url( $key ) ); ?>" data-drawer-remove><?php esc_html_e( 'حذف', 'luxe-lingerie' ); ?></a>
					</div>
				</div>
			</li>
		<?php endforeach; ?>
	</ul>
	<button type="submit" name="update_cart" value="1" class="luxe-button"><?php esc_html_e( 'به‌روزرسانی سبد', 'luxe-lingerie' ); ?></button>
	<?php if ( wc_coupons_enabled() ) : ?>
		<div class="luxe-drawer-coupon">
			<label><?php esc_html_e( 'کد تخفیف', 'luxe-lingerie' ); ?> <input type="text" name="coupon_code" autocomplete="off"></label>
			<button type="submit" name="apply_coupon" value="1" class="luxe-button"><?php esc_html_e( 'اعمال کد', 'luxe-lingerie' ); ?></button>
		</div>
	<?php endif; ?>
	<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
</form>
<?php
if ( $cart->needs_shipping() ) {
	foreach ( $cart->get_shipping_packages() as $package ) {
		$zone = WC_Shipping_Zones::get_zone_matching_package( $package );
		foreach ( $zone->get_shipping_methods( true ) as $method ) {
			if ( 'free_shipping' === $method->id && 'min_amount' === $method->get_option( 'requires' ) ) {
				printf( '<p class="luxe-shipping-threshold">%s %s</p>', esc_html__( 'آستانه ارسال رایگان', 'luxe-lingerie' ), wp_kses_post( wc_price( $method->get_option( 'min_amount' ) ) ) );
				break 2;
			}
		}
	}
}
?>
<div class="woocommerce" data-drawer-ship-url="<?php echo esc_url( WC_AJAX::get_endpoint( 'update_shipping_method' ) ); ?>" data-drawer-ship-nonce="<?php echo esc_attr( wp_create_nonce( 'update-shipping-method' ) ); ?>"><?php woocommerce_cart_totals(); ?></div>
