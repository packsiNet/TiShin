<?php
use LuxeCommerce\Admin\Operations;

if ( 'local' !== wp_get_environment_type() || '1' !== getenv( 'LUXE_ALLOW_TEST_FIXTURES' ) || ! get_option( 'luxe_qa_commerce' ) ) {
	throw new RuntimeException( 'Use the disposable commerce fixture.' );
}

require_once WP_PLUGIN_DIR . '/luxe-commerce-core/src/Admin/Operations.php';

$manager_password = getenv( 'LUXE_QA_SHOP_MANAGER_PASSWORD' );
if ( $manager_password ) {
	$manager = get_user_by( 'login', 'luxe-qa-operations' );
	$id = wp_insert_user( array(
		'ID' => $manager ? $manager->ID : 0, 'user_login' => 'luxe-qa-operations',
		'user_email' => 'luxe-qa-operations@example.test', 'user_pass' => $manager_password, 'role' => 'shop_manager',
	) );
	if ( is_wp_error( $id ) ) {
		throw new RuntimeException( $id->get_error_message() );
	}
	wp_set_password( $manager_password, $id );
	$sku = 'luxe-qa-low-stock';
	$product_id = wc_get_product_id_by_sku( $sku );
	$product = $product_id ? wc_get_product( $product_id ) : new WC_Product_Simple();
	$product->set_name( 'محصول کم‌موجودی آزمون مدیریت' );
	$product->set_sku( $sku );
	$product->set_status( 'publish' );
	$product->set_catalog_visibility( 'hidden' );
	$product->set_manage_stock( true );
	$product->set_stock_quantity( 1 );
	$product->set_low_stock_amount( 2 );
	$product->save();
}


$today = current_datetime()->setTime( 0, 0 );
$before = Operations::report( $today )['totals'];
$orders = array();
try {
	foreach ( array( 'IRT' => '257000', 'IRR' => '125', 'USD' => '12.34' ) as $currency => $total ) {
		$order = wc_create_order();
		$orders[] = $order;
		$order->set_currency( $currency );
		// Imported orders already carry the precision of their original store currency.
		$historical_precision = static fn (): int => 2;
		if ( 'USD' === $currency ) {
			add_filter( 'wc_get_price_decimals', $historical_precision, 99 );
		}
		try {
			$order->set_total( $total );
			$order->set_status( 'processing' );
			$order->set_date_paid( $today->getTimestamp() + 1 );
			$order->save();
		} finally {
			remove_filter( 'wc_get_price_decimals', $historical_precision, 99 );
		}
	}
	$refund = wc_create_refund( array( 'order_id' => $orders[0]->get_id(), 'amount' => '8000', 'refund_payment' => false ) );
	if ( is_wp_error( $refund ) ) {
		throw new RuntimeException( $refund->get_error_message() );
	}
	$after = Operations::report( $today )['totals'];
	$day = $today->format( 'Y-m-d' );
	foreach ( array( 'IRT' => 249000, 'IRR' => 125, 'USD' => 1234 ) as $currency => $expected ) {
		if ( $expected !== $after[ $currency ]['month'] - ( $before[ $currency ]['month'] ?? 0 )
			|| $expected !== $after[ $currency ]['days'][ $day ] - ( $before[ $currency ]['days'][ $day ] ?? 0 )
			|| 1 !== $after[ $currency ]['count'] - ( $before[ $currency ]['count'] ?? 0 ) ) {
			throw new RuntimeException( "Unexpected report delta for {$currency}: " . wp_json_encode( array( $after[ $currency ] ?? null, $before[ $currency ] ?? null, wc_get_order( $orders[2]->get_id() )->get_total() ) ) );
		}
		WP_CLI::log( "PASS operations paid count and net daily/monthly amount for {$currency}" );
	}
} finally {
	foreach ( $orders as $order ) {
		foreach ( $order->get_refunds() as $refund ) {
			$refund->delete( true );
		}
		$order->delete( true );
	}
}
