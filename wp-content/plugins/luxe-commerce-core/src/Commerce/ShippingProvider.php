<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

interface ShippingProvider {
	/** Return a quote in the store currency, or null when this package is not serviceable. */
	public function quote( array $package, array $settings ): ?ShippingQuote;
}
