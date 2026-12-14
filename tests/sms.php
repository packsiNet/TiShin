<?php
use LuxeCommerce\Integrations\Sms;
use LuxeCommerce\Integrations\SmsTransport;
use LuxeCommerce\Integrations\SmsWebhook;

if ( 'local' !== wp_get_environment_type() || '1' !== getenv( 'LUXE_ALLOW_TEST_FIXTURES' ) || ! get_option( 'luxe_qa_commerce' ) ) {
	throw new RuntimeException( 'Use a disposable commerce fixture.' );
}

function qa_sms_assert( bool $ok, string $name ): void {
	if ( ! $ok ) {
		throw new RuntimeException( $name );
	}
	WP_CLI::log( 'PASS ' . $name );
}

$previous = get_option( Sms::OPTION, false );
$adapter = new class implements SmsTransport {
	public array $calls = array();
	public string $result = 'accepted';
	public function send( string $mobile, string $text, string $key ): string {
		$this->calls[] = compact( 'mobile', 'text', 'key' );
		return $this->result;
	}
};
add_filter( 'luxe_sms_transport', static fn () => $adapter );
$user = get_user_by( 'login', 'luxe-qa-account-a' );
if ( ! $user ) {
	throw new RuntimeException( 'Run the Phase 6 account fixtures first.' );
}
$phone = '+989000010101';
$old_phone = get_user_meta( $user->ID, 'billing_phone', true );
$old_verified = get_user_meta( $user->ID, '_luxe_verified_mobile', true );
$old_optout = get_user_meta( $user->ID, '_luxe_sms_optout', true );
$order = null;

try {
	qa_sms_assert( 'off' === Sms::sanitize( array( 'mode' => 'webhook', 'url' => 'https://user@invalid.example/a', 'dedup' => '1' ) )['mode'], 'reject credential-bearing URL' );
	qa_sms_assert( 'off' === Sms::sanitize( array( 'mode' => 'webhook', 'url' => 'https://messages.example/a' ) )['mode'], 'webhook requires confirmed idempotency' );
	update_option( Sms::OPTION, Sms::sanitize( array( 'mode' => 'adapter', 'events' => array( 'verify' => true, 'received' => true, 'shipped' => true, 'failed' => true ) ) ) );
	delete_user_meta( $user->ID, '_luxe_verified_mobile' );
	delete_user_meta( $user->ID, '_luxe_sms_optout' );
	update_user_meta( $user->ID, 'billing_phone', $phone );
	delete_transient( 'luxe_otp_user_' . $user->ID );
	delete_transient( 'luxe_otp_phone_' . wp_hash( $phone ) );

	qa_sms_assert( 'success' === Sms::verify( $user->ID, 'send', '' )[1], 'verification through selected fake adapter' );
	qa_sms_assert( 'error' === Sms::verify( $user->ID, 'send', '' )[1] && 1 === count( $adapter->calls ), 'verification cooldown avoids a second send' );
	qa_sms_assert( 1 === preg_match( '/[0-9]{6}/', $adapter->calls[0]['text'], $code ), 'adapter receives six-digit challenge' );
	qa_sms_assert( ! str_contains( wp_json_encode( get_user_meta( $user->ID, '_luxe_mobile_challenge', true ) ), '"' . $code[0] . '"' ), 'challenge metadata contains no plaintext OTP' );
	qa_sms_assert( 'error' === Sms::verify( $user->ID, 'confirm', '000000' )[1], 'wrong code rejected' );
	qa_sms_assert( 'success' === Sms::verify( $user->ID, 'confirm', $code[0] )[1], 'current number verified' );
	qa_sms_assert( 'error' === Sms::verify( $user->ID, 'confirm', $code[0] )[1], 'OTP cannot be replayed' );

	$order = wc_create_order( array( 'customer_id' => $user->ID ) );
	$order->set_billing_phone( $phone );
	$order->save();
	$id = $order->get_id();
	qa_sms_assert( ! as_has_scheduled_action( Sms::JOB, array( $id, 'received', 1 ), 'luxe-sms' ), 'no received event on blank order creation' );
	Sms::queue( $id, 'received' );
	qa_sms_assert( as_has_scheduled_action( Sms::JOB, array( $id, 'received', 1 ), 'luxe-sms' ), 'configured event reaches Action Scheduler' );
	$adapter->result = 'retry';
	Sms::deliver( $id, 'received', 1 );
	qa_sms_assert( as_has_scheduled_action( Sms::JOB, array( $id, 'received', 2 ), 'luxe-sms' ), 'transient send result schedules bounded retry' );
	$adapter->result = 'accepted';
	Sms::deliver( $id, 'received', 2 );
	Sms::deliver( $id, 'received', 2 );
	Sms::deliver( $id, 'received', 1 );
	qa_sms_assert( 3 === count( $adapter->calls ) && $adapter->calls[1]['key'] === $adapter->calls[2]['key'], 'event deduplication and retry key stability' );
	qa_sms_assert( str_contains( $adapter->calls[2]['text'], $order->get_order_number() ) && ! str_contains( $adapter->calls[2]['text'], '@' ), 'privacy-conscious default order copy' );
	Sms::deliver( $id, 'shipped', 1 );
	Sms::deliver( $id, 'failed', 1 );
	qa_sms_assert( 3 === count( $adapter->calls ), 'stale failure and unconfirmed shipment skipped' );
	$order->update_meta_data( '_luxe_shipped_at', time() );
	$order->save_meta_data();
	update_user_meta( $user->ID, '_luxe_sms_optout', 'yes' );
	Sms::deliver( $id, 'shipped', 1 );
	qa_sms_assert( 3 === count( $adapter->calls ), 'registered customer SMS opt-out enforced' );
	delete_user_meta( $user->ID, '_luxe_sms_optout' );
	Sms::deliver( $id, 'shipped', 1 );
	qa_sms_assert( 4 === count( $adapter->calls ), 'confirmed carrier dispatch sends once' );

	$intercept = static function ( $pre, array $args, string $url ) {
		qa_sms_assert( 'https://messages.example/send' === $url && true === $args['reject_unsafe_urls'] && 0 === $args['redirection'], 'webhook uses safe HTTPS request without redirects' );
		qa_sms_assert( 'key-for-qa' === $args['headers']['Idempotency-Key'] && '+989000010101' === json_decode( $args['body'], true )['to'], 'webhook request mapping' );
		return array( 'response' => array( 'code' => 429 ) );
	};
	add_filter( 'pre_http_request', $intercept, 10, 3 );
	try {
		qa_sms_assert( 'retry' === ( new SmsWebhook( 'https://messages.example/send', 'fake-qa-token' ) )->send( $phone, 'آزمون', 'key-for-qa' ), 'provider throttling classified as retry' );
	} finally {
		remove_filter( 'pre_http_request', $intercept, 10 );
	}
} finally {
	if ( $order ) {
		foreach ( array( 1, 2, 3 ) as $attempt ) {
			as_unschedule_all_actions( Sms::JOB, array( $order->get_id(), 'received', $attempt ), 'luxe-sms' );
		}
		$order->delete( true );
	}
	delete_user_meta( $user->ID, '_luxe_mobile_challenge' );
	update_user_meta( $user->ID, 'billing_phone', $old_phone );
	update_user_meta( $user->ID, '_luxe_verified_mobile', $old_verified );
	update_user_meta( $user->ID, '_luxe_sms_optout', $old_optout );
	delete_transient( 'luxe_otp_user_' . $user->ID );
	delete_transient( 'luxe_otp_phone_' . wp_hash( $phone ) );
	if ( false === $previous ) {
		delete_option( Sms::OPTION );
	} else {
		update_option( Sms::OPTION, $previous );
	}
}
