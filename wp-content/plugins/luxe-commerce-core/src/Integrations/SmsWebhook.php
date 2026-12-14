<?php
namespace LuxeCommerce\Integrations;

defined( 'ABSPATH' ) || exit;

final class SmsWebhook implements SmsTransport {
	public function __construct( private string $url, private string $token ) {}

	public function send( string $mobile, string $text, string $key ): string {
		$result = wp_safe_remote_post( $this->url, array(
			'timeout' => 6, 'redirection' => 0, 'limit_response_size' => 1024,
			'headers' => array(
				'Content-Type' => 'application/json', 'Authorization' => 'Bearer ' . $this->token,
				'Idempotency-Key' => $key,
			),
			'body' => wp_json_encode( array( 'to' => $mobile, 'message' => $text ), JSON_UNESCAPED_UNICODE ),
		) );
		if ( is_wp_error( $result ) ) {
			return 'retry';
		}
		$status = wp_remote_retrieve_response_code( $result );
		return match ( true ) {
			$status >= 200 && $status < 300 => 'accepted',
			408 === $status || 429 === $status || $status >= 500 => 'retry',
			default => 'rejected',
		};
	}
}
