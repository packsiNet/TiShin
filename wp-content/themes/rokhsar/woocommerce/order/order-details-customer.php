<?php
/**
 * Order Customer Details
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/order/order-details-customer.php.
 *
 * HOWEVER, on occasion WooCommerce will need to update template files and you
 * (the theme developer) will need to copy the new files to your theme to
 * maintain compatibility. We try to do this as little as possible, but it does
 * happen. When this occurs the version of the template file will be bumped and
 * the readme will list any important changes.
 *
 * @see     https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 8.7.0
 */

defined( 'ABSPATH' ) || exit;

$show_shipping = ! wc_ship_to_billing_address_only() && $order->needs_shipping_address();
?>
<section class="woocommerce-customer-details bento-customer-details">

<?php
	// Decide which address to show (Prefer shipping, fallback to billing)
	$address_to_show = $show_shipping ? $order->get_formatted_shipping_address( esc_html__( 'N/A', 'woocommerce' ) ) : $order->get_formatted_billing_address( esc_html__( 'N/A', 'woocommerce' ) );
	$phone_to_show = $order->get_shipping_phone() ? $order->get_shipping_phone() : $order->get_billing_phone();
	$email_to_show = $order->get_billing_email(); // Usually only billing has email
	?>

	<?php do_action( 'woocommerce_order_details_after_customer_details', $order ); ?>

</section>
