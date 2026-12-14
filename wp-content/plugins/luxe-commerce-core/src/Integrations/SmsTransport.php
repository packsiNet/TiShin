<?php
namespace LuxeCommerce\Integrations;

defined( 'ABSPATH' ) || exit;

interface SmsTransport {
	/** Return accepted, retry (using the same deduplication key), or rejected. */
	public function send( string $mobile, string $text, string $key ): string;
}
