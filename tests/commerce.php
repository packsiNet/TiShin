<?php
use LuxeCommerce\Commerce\Addresses;
use LuxeCommerce\Commerce\ConfiguredShipping;
use LuxeCommerce\Commerce\LocalPaymentProvider;
use LuxeCommerce\Commerce\Money;
use LuxeCommerce\Commerce\PaymentService;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type() || '1' !== getenv( 'LUXE_ALLOW_TEST_FIXTURES' ) || ! ( $fixtures = get_option( 'luxe_qa_commerce' ) ) ) {
	throw new RuntimeException( 'Use the authorized disposable commerce fixture.' );
}
function luxe_commerce_check( bool $passed, string $label ): void {
	if ( ! $passed ) {
		throw new RuntimeException( $label );
	}
	WP_CLI::log( 'PASS ' . $label );
}

luxe_commerce_check( 'IRT' === get_woocommerce_currency() && 0 === wc_get_price_decimals() && str_contains( wp_strip_all_tags( wc_price( 125000 ) ), '۱۲۵,۰۰۰' ), 'Toman displays with Persian grouping and zero decimal places' );
luxe_commerce_check( 1250000 === Money::to_rial( '125000.00', 'IRT' ) && 125000 === Money::to_rial( '125000', 'IRR' ), 'Toman converts once, and historical rial stays unchanged' );
luxe_commerce_check( 0 === Money::whole( '000.000' ) && PHP_INT_MAX === Money::whole( (string) PHP_INT_MAX ), 'Whole-unit parsing is exact at its bounds' );
foreach ( array( '12.5', '-1', '1e3', (string) PHP_INT_MAX . '0' ) as $invalid ) {
	try {
		Money::to_rial( $invalid, 'IRT' );
		throw new LogicException( 'Accepted an unsupported amount.' );
	} catch ( InvalidArgumentException | OverflowException $expected ) {
		continue;
	}
}
luxe_commerce_check( true, 'Fractional, negative, encoded and overflowing gateway amounts are rejected' );
luxe_commerce_check( '+989123456789' === Addresses::iran_mobile( '۰۹۱۲ ۳۴۵-۶۷۸۹' ) && '+989123456789' === Addresses::iran_mobile( '+۹۸۹۱۲۳۴۵۶۷۸۹' ) && null === Addresses::iran_mobile( '۰۲۱۳۳۴۴۵۵۶۶' ), 'Both Iranian mobile formats normalize and an invalid phone is rejected' );

$irl = array( 'destination' => array( 'country' => 'IR', 'city' => 'تهران' ) );
$other = array( 'destination' => array( 'country' => 'IR', 'city' => 'شیراز' ) );
$settings = array( 'cost' => '45000', 'cities' => 'تهران، كرج', 'estimate' => '۱ تا ۲ روز' );
luxe_commerce_check( '45000' === ( new ConfiguredShipping( true ) )->quote( $irl, $settings )->amount && null === ( new ConfiguredShipping( true ) )->quote( $other, $settings ) && null !== ( new ConfiguredShipping( false ) )->quote( $other, $settings ), 'Courier excludes unmatched cities and configured national post serves Iran' );

$orders = wc_get_orders( array( 'limit' => 5, 'orderby' => 'date', 'order' => 'DESC', 'payment_method' => 'luxe_sandbox', 'status' => array( 'processing', 'completed' ) ) );
$shopper = get_user_by( 'email', 'qa-shopper@example.test' );
$order = current( array_filter( $orders, static fn ( WC_Order $item ): bool => '272500' === wc_format_decimal( $item->get_total(), 0 ) && $shopper && $shopper->ID === $item->get_customer_id() ) );
luxe_commerce_check( $order instanceof WC_Order && $order->is_paid() && 'IRT' === $order->get_currency(), 'Browser order is paid in WooCommerce' );
luxe_commerce_check( Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled(), 'Browser order is stored with HPOS active' );
luxe_commerce_check( 250000 === (int) $order->get_subtotal() && 25000 === (int) $order->get_discount_total() && 25000 === (int) $order->get_shipping_total() && 22500 === (int) $order->get_total_tax() && 272500 === (int) $order->get_total(), 'Persisted subtotal 250000, coupon 25000, shipping 25000, tax 22500 and total 272500 reconcile' );
$attempt = $order->get_meta( '_luxe_payment_attempt' );
$provider = new LocalPaymentProvider();
$verified = $provider->verify( $attempt['reference'] );
luxe_commerce_check( $verified && 2725000 === $verified->rial && $order->get_id() === $verified->order_id && $order->get_transaction_id() === $verified->transaction, 'Processor receipt matches the exact rial amount and order transaction' );
luxe_commerce_check( '+989123456789' === $order->get_billing_phone() && '1111111111' === $order->get_billing_postcode() && '۱۲، واحد ۳' === $order->get_meta( '_luxe_billing_building' ) && '' === $order->get_billing_email(), 'Iranian mobile, postcode and building persist on the order' );
luxe_commerce_check( 3 === (int) wc_get_product( $fixtures['rose'] )->get_stock_quantity(), 'Duplicate callback does not reduce the two ordered units twice' );

$refund = wc_create_refund( array( 'order_id' => $order->get_id(), 'amount' => '32500', 'reason' => 'QA partial refund', 'refund_payment' => true, 'restock_items' => false ) );
luxe_commerce_check( ! is_wp_error( $refund ) && 32500 === (int) $refund->get_amount() && 325000 === get_option( 'luxe_local_receipt_' . $attempt['reference'] )['refunded'], 'WooCommerce partial refund converts exactly to rial' );
$over_refund = wc_create_refund( array( 'order_id' => $order->get_id(), 'amount' => '272500', 'refund_payment' => true ) );
luxe_commerce_check( is_wp_error( $over_refund ), 'A refund greater than the remaining order balance is refused' );

$service = new PaymentService( 'luxe_sandbox', $provider );
$test_order = wc_create_order();
$test_order->set_currency( 'IRT' );
$test_order->set_total( '1000' );
$test_order->set_payment_method( 'luxe_sandbox' );
$test_order->save();
$service->begin( $test_order->get_id() );
$first_ref = ( new WC_Order( $test_order->get_id() ) )->get_meta( '_luxe_payment_attempt' )['reference'];
luxe_commerce_check( 'unverified' === $service->verify( $test_order->get_id(), $first_ref ), 'An attempt with no processor receipt remains unpaid' );
$provider->capture( $first_ref, $test_order->get_id(), 9999, true );
luxe_commerce_check( 'mismatch' === $service->verify( $test_order->get_id(), $first_ref ) && ! ( new WC_Order( $test_order->get_id() ) )->is_paid(), 'Mismatched processor amount remains unpaid' );

$failed_order = wc_create_order();
$failed_order->set_currency( 'IRR' );
$failed_order->set_total( '1000' );
$failed_order->set_payment_method( 'luxe_sandbox' );
$failed_order->save();
$service->begin( $failed_order->get_id() );
$declined = ( new WC_Order( $failed_order->get_id() ) )->get_meta( '_luxe_payment_attempt' )['reference'];
$provider->capture( $declined, $failed_order->get_id(), 1000, false );
luxe_commerce_check( 'declined' === $service->verify( $failed_order->get_id(), $declined ) && ( new WC_Order( $failed_order->get_id() ) )->has_status( 'failed' ), 'Decline is verified and recorded as a failed order' );
$service->begin( $failed_order->get_id() );
$retry = ( new WC_Order( $failed_order->get_id() ) )->get_meta( '_luxe_payment_attempt' )['reference'];
$provider->capture( $retry, $failed_order->get_id(), 1000, true );
luxe_commerce_check( $retry !== $declined && 'paid' === $service->verify( $failed_order->get_id(), $retry ), 'Retry rotates the attempt and a historical rial order pays unchanged' );

wc_load_cart();
WC()->customer->set_shipping_country( 'IR' );
WC()->customer->set_shipping_state( 'THR' );
WC()->customer->set_shipping_city( 'تهران' );
WC()->customer->set_calculated_shipping( true );
WC()->cart->empty_cart();
WC()->cart->add_to_cart( $fixtures['simple'], 4 );
WC()->cart->calculate_totals();
$rates = WC()->shipping()->get_packages()[0]['rates'];
luxe_commerce_check( isset( $rates[ $fixtures['ارسال رایگان'] ], $rates[ $fixtures['پست سراسری'] ], $rates[ $fixtures['پیک تهران'] ], $rates[ $fixtures['نرخ ثابت'] ] ) && 0 === (int) $rates[ $fixtures['ارسال رایگان'] ]->get_cost(), 'Native free shipping qualifies above its threshold beside local, flat and national rates' );
WC()->cart->empty_cart();
