<?php
/**
 * Thankyou page
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/checkout/thankyou.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.1.0
 *
 * @var WC_Order $order
 */

defined( 'ABSPATH' ) || exit;
?>

<div class="dakhl-bento-container">

	<?php if ( $order ) : ?>
		<?php do_action( 'woocommerce_before_thankyou', $order->get_id() ); ?>

		<?php if ( $order->has_status( 'failed' ) ) : ?>
			<!-- Failed Status Box (Full Width Bento) -->
			<div class="bento-box bento-status bento-failed span-full">
				<div class="bento-status-inner">
					<div class="bento-icon-wrap">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
					</div>
					<div class="bento-status-text">
						<h1>پرداخت ناموفق بود!</h1>
						<p>متاسفانه پرداخت شما توسط درگاه بانکی تایید نشد یا انصراف دادید. لطفاً مجدداً تلاش کنید.</p>
					</div>
				</div>
				<div class="bento-actions">
					<a href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>" class="dakhl-btn btn-primary">پرداخت مجدد</a>
					<?php if ( is_user_logged_in() ) : ?>
						<a href="<?php echo esc_url( wc_get_page_permalink( 'myaccount' ) ); ?>" class="dakhl-btn btn-secondary">حساب کاربری من</a>
					<?php endif; ?>
				</div>
			</div>
		<?php else : ?>
			
			<!-- Success Status Box (Full Width Bento) -->
			<div class="bento-box bento-status bento-success span-full">
				<div class="bento-status-inner">
					<div class="bento-icon-wrap">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
					</div>
					<div class="bento-status-text">
						<h1>سفارش شما با موفقیت ثبت شد</h1>
						<p>از خرید شما سپاسگزاریم. سفارش شما در سیستم ثبت شد و در حال پردازش است.</p>
					</div>
				</div>
			</div>

			<!-- Quick Info Boxes (Bento 3-col) -->
			<div class="bento-grid-3">
				<div class="bento-box bento-info-box">
					<div class="info-icon">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
					</div>
					<div class="info-content">
						<span>شماره سفارش</span>
						<strong><?php echo $order->get_order_number(); ?></strong>
					</div>
				</div>
				
				<div class="bento-box bento-info-box">
					<div class="info-icon">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
					</div>
					<div class="info-content">
						<span>تاریخ ثبت</span>
						<strong><?php echo wc_format_datetime( $order->get_date_created() ); ?></strong>
					</div>
				</div>
				
				<div class="bento-box bento-info-box">
					<div class="info-icon">
						<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
					</div>
					<div class="info-content">
						<span>روش پرداخت</span>
						<strong><?php echo wp_kses_post( $order->get_payment_method_title() ); ?></strong>
					</div>
				</div>
			</div>

		<?php endif; ?>

		<div class="bento-grid-2" style="display:block;">
			<?php 
			if ( $order->get_payment_method() !== 'cod' ) {
				echo '<div class="bento-payment-instructions" style="text-align:center; padding: 20px; background:#fff; border-radius:16px; margin-bottom:20px; box-shadow: 0 4px 15px rgba(0,0,0,0.03);">';
				do_action( 'woocommerce_thankyou_' . $order->get_payment_method(), $order->get_id() );
				echo '</div>';
			}
			?>
			<?php do_action( 'woocommerce_thankyou', $order->get_id() ); ?>
		</div>

	<?php else : ?>
		<div class="bento-box bento-status bento-success span-full">
			<div class="bento-status-inner">
				<div class="bento-icon-wrap">
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
				</div>
				<div class="bento-status-text">
					<h1>سفارش شما با موفقیت دریافت شد.</h1>
				</div>
			</div>
		</div>
	<?php endif; ?>

</div>
