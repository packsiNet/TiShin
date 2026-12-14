<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

interface PaymentProvider {
	/** Initiate an attempt using the store-generated reference and the exact amount in rial. */
	public function begin( \WC_Order $order, string $reference, int $rial ): string;
	/** Verify against the processor, independent of browser claims. */
	public function verify( string $reference ): ?PaymentReceipt;
	public function refund( string $reference, int $rial, string $reason ): bool;
}
