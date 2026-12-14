<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final readonly class ShippingQuote {
	public function __construct( public string $amount, public string $estimate = '' ) {}
}
