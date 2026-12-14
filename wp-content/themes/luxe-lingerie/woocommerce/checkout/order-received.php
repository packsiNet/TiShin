<?php
/**
 * Status of an order after returning to the store.
 *
 * @version 8.8.0
 * @var WC_Order|false $order Order passed after WooCommerce's checks.
 */
defined( 'ABSPATH' ) || exit;

$state = 'neutral';
$title = __( 'مشاهدهٔ وضعیت سفارش', 'luxe-lingerie' );
$message = __( 'برای مشاهدهٔ وضعیت و جزئیات، از لینک سفارش یا حساب کاربری خود استفاده کنید.', 'luxe-lingerie' );
if ( $order instanceof WC_Order ) {
	$title = __( 'سفارش دریافت شد', 'luxe-lingerie' );
	$message = __( 'جزئیات و وضعیت فعلی سفارش در پایین صفحه آمده است.', 'luxe-lingerie' );

	if ( $order->has_status( array( 'cancelled', 'refunded' ) ) ) {
		$state = 'attention';
		$title = wc_get_order_status_name( $order->get_status() );
	} elseif ( $order->needs_payment() ) {
		$state = 'attention';
		$title = __( 'سفارش ثبت شد و در انتظار پرداخت است', 'luxe-lingerie' );
		$message = __( 'پس از تأیید پرداخت، وضعیت سفارش به‌روزرسانی می‌شود.', 'luxe-lingerie' );
	} elseif ( $order->is_paid() && '' !== $order->get_transaction_id() ) {
		$state = 'complete';
		if ( 'luxe_sandbox' === $order->get_payment_method() ) {
			$title = __( 'سفارش آزمایشی تأیید شد', 'luxe-lingerie' );
			$message = __( 'نتیجهٔ آزمایشی ثبت شد. هیچ مبلغی منتقل نشده است.', 'luxe-lingerie' );
		} else {
			$title = __( 'پرداخت تأیید شد', 'luxe-lingerie' );
			$message = __( 'جزئیات سفارش و مبلغ ثبت‌شده را در پایین صفحه ببینید.', 'luxe-lingerie' );
		}
	} elseif ( $order->has_status( 'on-hold' ) ) {
		$state = 'attention';
		$title = __( 'سفارش در انتظار بررسی است', 'luxe-lingerie' );
	}
}
?>
<section class="luxe-purchase-result luxe-purchase-result--<?php echo esc_attr( $state ); ?>">
	<h2><?php echo esc_html( $title ); ?></h2>
	<p class="woocommerce-notice woocommerce-thankyou-order-received">
		<?php echo wp_kses_post( apply_filters( 'woocommerce_thankyou_order_received_text', esc_html( $message ), $order ) ); ?>
	</p>
	<?php if ( $order instanceof WC_Order ) : ?>
		<div class="luxe-purchase-result__actions">
			<?php if ( $order->needs_payment() ) : ?>
				<a class="luxe-button" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'ادامهٔ پرداخت', 'luxe-lingerie' ); ?></a>
			<?php elseif ( is_user_logged_in() && get_current_user_id() === $order->get_customer_id() ) : ?>
				<a class="luxe-button" href="<?php echo esc_url( $order->get_view_order_url() ); ?>"><?php esc_html_e( 'مشاهده در حساب کاربری', 'luxe-lingerie' ); ?></a>
			<?php endif; ?>
			<?php if ( luxe_lingerie_shop_url() ) : ?>
				<a class="luxe-button luxe-button--outline" href="<?php echo esc_url( luxe_lingerie_shop_url() ); ?>"><?php esc_html_e( 'بازگشت به فروشگاه', 'luxe-lingerie' ); ?></a>
			<?php endif; ?>
		</div>
	<?php endif; ?>
</section>
