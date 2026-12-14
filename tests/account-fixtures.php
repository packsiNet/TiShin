<?php
if ( 'local' !== wp_get_environment_type() || '1' !== getenv( 'LUXE_ALLOW_TEST_FIXTURES' ) || ! get_option( 'luxe_qa_commerce' ) ) {
	throw new RuntimeException( 'Use the disposable local commerce fixture.' );
}
$users = array();
foreach ( array( 'luxe-qa-account-a', 'luxe-qa-account-b' ) as $name ) {
	$user = get_user_by( 'login', $name );
	$id = wp_insert_user( array(
		'ID' => $user ? $user->ID : 0, 'user_login' => $name,
		'user_email' => $name . '@example.test', 'role' => 'customer',
		'user_pass' => getenv( 'LUXE_QA_CUSTOMER_PASSWORD' ), 'display_name' => $name,
	) );
	if ( is_wp_error( $id ) ) WP_CLI::error( $id->get_error_message() );
	wp_set_password( getenv( 'LUXE_QA_CUSTOMER_PASSWORD' ), $id );
	$users[] = $id;
}
$order = wc_get_order( (int) get_option( 'luxe_qa_account_order' ) ) ?: wc_create_order( array( 'customer_id' => $users[0] ) );
$order->set_currency( 'IRT' );
$order->set_total( '250000' );
$order->update_meta_data( '_luxe_tracking_number', 'LUXE-ACCOUNT-TEST' );
$order->save();
wp_set_current_user( $users[1] );
if ( \LuxeCommerce\Account\Customer::owned_order( $order->get_id() ) ) {
	throw new RuntimeException( 'Cross-account order access.' );
}
wp_set_current_user( $users[0] );
if ( ! \LuxeCommerce\Account\Customer::owned_order( $order->get_id() ) || '۱۴۰۳/۰۱/۰۱' !== \LuxeCommerce\Account\PersianDate::format( new DateTimeImmutable( '2024-03-20T10:00:00Z' ) ) ) {
	throw new RuntimeException( 'Order ownership or Persian date failed.' );
}
update_option( 'luxe_qa_account_order', $order->get_id() );
$coupon = new WC_Coupon( 'phase6-personal' );
$coupon->set_code( 'phase6-personal' );
$coupon->set_email_restrictions( array( 'luxe-qa-account-a@example.test' ) );
$coupon->set_discount_type( 'percent' );
$coupon->set_amount( '10' );
$coupon->save();
$id = (int) get_option( 'luxe_qa_commerce' )['product'];
update_user_meta( $users[0], '_luxe_wishlist', array( $id ) );
delete_user_meta( $users[1], '_luxe_wishlist' );
WP_CLI::log( 'PASS order ownership and known Nowruz date' );
