<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final readonly class PaymentReceipt {
	public function __construct(
		public string $transaction,
		public int $order_id,
		public int $rial,
		public bool $paid
	) {}
}
