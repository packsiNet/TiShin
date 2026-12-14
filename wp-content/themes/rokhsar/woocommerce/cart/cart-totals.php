<?php
/**
 * Cart totals - Dakhl Custom Style (No shipping row initially, wizard button flow)
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 2.3.6
 */

defined( 'ABSPATH' ) || exit;

$discount_raw = WC()->cart->get_discount_total();
$has_discount = $discount_raw > 0 || ! empty( WC()->cart->get_coupons() );

// Convert numbers to Persian
function dakhl_fa_num( $num ) {
	$en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
	$fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
	return str_replace( $en, $fa, (string) $num );
}

$cart_count_fa = dakhl_fa_num( WC()->cart->get_cart_contents_count() );
?>

<div class="cart_totals <?php echo ( WC()->customer->has_calculated_shipping() ) ? 'calculated_shipping' : ''; ?>">
<div class="dkct-card">

	<?php do_action( 'woocommerce_before_cart_totals' ); ?>

	<div class="dkct-rows">
		<!-- Subtotal -->
		<div class="dkct-row">
			<span class="dkct-label">قیمت کالاها (<?php echo $cart_count_fa; ?>)</span>
			<span class="dkct-value"><?php wc_cart_totals_subtotal_html(); ?></span>
		</div>

		<?php foreach ( WC()->cart->get_coupons() as $code => $coupon ) : ?>
			<div class="dkct-row coupon-<?php echo esc_attr( sanitize_title( $code ) ); ?>">
				<span class="dkct-label"><?php wc_cart_totals_coupon_label( $coupon ); ?></span>
				<span class="dkct-value"><?php wc_cart_totals_coupon_html( $coupon ); ?></span>
			</div>
		<?php endforeach; ?>

		<?php foreach ( WC()->cart->get_fees() as $fee ) : ?>
		<div class="dkct-row">
			<span class="dkct-label"><?php echo esc_html( $fee->name ); ?></span>
			<span class="dkct-value"><?php wc_cart_totals_fee_html( $fee ); ?></span>
		</div>
		<?php endforeach; ?>

		<!-- هزینه ارسال (Hidden in Step 1, Shown in Step 2 & 3) -->
		<?php 
		$needs_shipping = function_exists('WC') && WC()->cart && WC()->cart->needs_shipping();
		$chosen_methods = (function_exists('WC') && WC()->session) ? (array) WC()->session->get('chosen_shipping_methods', array()) : array();
		$chosen_method_id = !empty($chosen_methods) ? $chosen_methods[0] : '';
		$packages = (function_exists('WC') && WC()->shipping()) ? WC()->shipping()->get_packages() : array();

		$ship_total = 0;
		if ( $needs_shipping ) {
			$ship_total = (float) WC()->cart->get_shipping_total();
			if (!empty($chosen_method_id) && !empty($packages[0]['rates'][$chosen_method_id])) {
				$ship_total = (float) $packages[0]['rates'][$chosen_method_id]->get_cost();
			} elseif ($ship_total == 0 && !empty($chosen_method_id) && strpos($chosen_method_id, 'free_shipping') === false) {
				if (class_exists('WC_Shipping_Zones')) {
					$zones = WC_Shipping_Zones::get_zones();
					$zones[] = array( 'zone_id' => 0 );
					foreach ($zones as $z_data) {
						$zid = is_array($z_data) ? ($z_data['zone_id'] ?? $z_data['id'] ?? 0) : 0;
						$zone_obj = new WC_Shipping_Zone($zid);
						foreach ($zone_obj->get_shipping_methods(true) as $em) {
							if (method_exists($em, 'get_rate_id') && $em->get_rate_id() === $chosen_method_id) {
								$ship_total = (float) ($em->cost ?? $em->get_option('cost', 0));
								break 2;
							}
						}
					}
				}
			}
		}
		?>
		<?php if ( $needs_shipping ) : ?>
		<div class="dkct-row" id="dkct-row-shipping">
			<span class="dkct-label" id="dkct-shipping-label">هزینه ارسال</span>
			<span class="dkct-value" id="dkct-shipping-val">
				<?php 
				$badge_info = null;
				$is_chosen_free = false;
				if ( !empty($chosen_method_id) ) {
					$c_label = !empty($packages[0]['rates'][$chosen_method_id]) ? $packages[0]['rates'][$chosen_method_id]->get_label() : '';
					if ( class_exists('\Dakhl\Core\WooCommerceCustomizations') ) {
						$badge_info = \Dakhl\Core\WooCommerceCustomizations::get_shipping_badge_info( $chosen_method_id, $c_label, $ship_total );
						$is_chosen_free = \Dakhl\Core\WooCommerceCustomizations::is_rate_free_shipping( $chosen_method_id, $c_label );
					} else {
						$is_chosen_free = ( strpos( $chosen_method_id, 'free_shipping' ) !== false || mb_stripos( $c_label, 'رایگان' ) !== false );
					}
				}
				if ( $ship_total > 0 ) {
					echo dakhl_fa_num( number_format_i18n( $ship_total ) ) . ' ' . (function_exists('dakhl_toman_svg') ? dakhl_toman_svg() : '<span class="dakhl-toman-custom">تومان</span>');
				} elseif ( $badge_info && !empty($badge_info['text']) ) {
					echo esc_html( $badge_info['text'] );
				} elseif ( $is_chosen_free ) {
					echo 'رایگان';
				} else {
					echo 'پس کرایه';
				}
				?>
			</span>
		</div>
		<?php endif; ?>

		<?php do_action( 'woocommerce_cart_totals_before_order_total' ); ?>

		<!-- جمع سبد خرید / مبلغ قابل پرداخت -->
		<div class="dkct-row dkct-row-total">
			<span class="dkct-label" id="dkct-total-label">جمع سبد خرید</span>
			<span class="dkct-value dkct-total-value">
				<?php 
				$custom_order_total = (float) WC()->cart->get_cart_contents_total() + $ship_total - (float) WC()->cart->get_discount_total() + (float) WC()->cart->get_fee_total();
				echo '<strong><span class="woocommerce-Price-amount amount"><bdi>' . dakhl_fa_num(number_format_i18n($custom_order_total)) . ' ' . (function_exists('dakhl_toman_svg') ? dakhl_toman_svg() : '<span class="dakhl-toman-custom">تومان</span>') . '</bdi></span></strong>';
				?>
			</span>
		</div>

		<?php do_action( 'woocommerce_cart_totals_after_order_total' ); ?>
	</div>

	<!-- Step 1 Button: ثبت سفارش -->
	<div class="dkct-checkout dkct-btn-step1" id="dkct-step1-btn">
		<button type="button" class="dkct-proceed-btn" id="dkc-proceed">ثبت سفارش</button>
	</div>

	<!-- Step 2a Button: افزودن آدرس (Show if empty address) -->
	<div class="dkct-checkout dkct-btn-step2-add" id="dkct-step2-add-btn">
		<button type="button" class="dkct-add-address-btn" id="dkc-open-modal-from-totals">افزودن آدرس</button>
	</div>

	<!-- Step 2b Button: ثبت سفارش (Show if address exists) -->
	<div class="dkct-checkout dkct-btn-step2-proceed" id="dkct-step2-proceed-btn">
		<button type="button" class="dkct-proceed-btn" id="dkc-proceed-to-payment">ثبت سفارش</button>
	</div>

	<!-- Step 3 Button: پرداخت -->
	<div class="dkct-checkout dkct-btn-step3" id="dkct-step3-pay-btn">
		<button type="button" class="dkct-proceed-btn" id="dkc-pay-now">پرداخت</button>
	</div>

	<?php do_action( 'woocommerce_after_cart_totals' ); ?>

</div> <!-- End .dkct-card -->

<!-- Coupon Box (Collapsible Modern Style) -->
<?php if ( wc_coupons_enabled() ) : ?>
<div class="dkct-coupon-card" id="dkct-coupon-card">
	<button type="button" class="dkct-coupon-toggle" id="dkct-coupon-toggle" aria-expanded="false">
		<div class="dkct-coupon-title">
			<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
				<path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path>
				<line x1="7" y1="7" x2="7.01" y2="7"></line>
			</svg>
			<span>کد تخفیف دارید؟</span>
		</div>
		<svg class="dkct-coupon-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
	</button>
	<div class="dkct-coupon-collapse">
		<form class="dkct-coupon-form" action="<?php echo esc_url( wc_get_cart_url() ); ?>" method="post">
			<div class="dkct-coupon-input-wrap">
				<input type="text" name="coupon_code" class="input-text" id="coupon_code" value="" placeholder="کد تخفیف را وارد کنید..." autocomplete="off" />
				<button type="submit" name="apply_coupon" value="<?php esc_attr_e( 'Apply coupon', 'woocommerce' ); ?>" class="dkct-coupon-btn">ثبت کد</button>
			</div>
			<div class="dkct-coupon-response"></div>
			<?php do_action( 'woocommerce_cart_coupon' ); ?>
			<?php wp_nonce_field( 'woocommerce-cart', 'woocommerce-cart-nonce' ); ?>
		</form>
	</div>
</div>
<?php endif; ?>

</div> <!-- End .cart_totals wrapper -->
