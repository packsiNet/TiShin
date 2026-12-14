<?php
defined( 'ABSPATH' ) || exit;

$steps = array(
	'cart'     => __( 'سبد خرید', 'luxe-lingerie' ),
	'checkout' => __( 'تسویه حساب', 'luxe-lingerie' ),
	'received' => __( 'وضعیت سفارش', 'luxe-lingerie' ),
);
$current = is_cart() ? 'cart' : ( is_order_received_page() ? 'received' : 'checkout' );
$pay = is_wc_endpoint_url( 'order-pay' );
$title = $pay ? __( 'پرداخت سفارش', 'luxe-lingerie' ) : $steps[ $current ];
?>
<header class="luxe-purchase-heading">
	<h1><?php echo esc_html( $title ); ?></h1>
	<nav aria-label="<?php esc_attr_e( 'مراحل خرید', 'luxe-lingerie' ); ?>">
		<ol>
			<?php foreach ( $steps as $step => $label ) : ?>
				<li>
					<?php if ( 'cart' === $step && 'checkout' === $current && ! $pay && luxe_lingerie_woo_page_exists( 'cart' ) ) : ?>
						<a href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php echo esc_html( $label ); ?></a>
					<?php else : ?>
						<span<?php echo $step === $current ? ' aria-current="step"' : ''; ?>><?php echo esc_html( $label ); ?></span>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ol>
	</nav>
</header>
