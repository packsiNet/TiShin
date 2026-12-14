<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class LocalPaymentProvider implements PaymentProvider {
	public static function enabled(): bool {
		return defined( 'LUXE_ENABLE_TEST_GATEWAY' ) && true === LUXE_ENABLE_TEST_GATEWAY
			&& in_array( wp_get_environment_type(), array( 'local', 'development' ), true );
	}

	public function begin( \WC_Order $order, string $reference, int $rial ): string {
		return add_query_arg( array( 'order_id' => $order->get_id(), 'attempt' => $reference, 'key' => $order->get_order_key() ), WC()->api_request_url( 'luxe_sandbox' ) );
	}

	private function option( string $reference ): string {
		return 'luxe_local_receipt_' . $reference;
	}

	public function capture( string $reference, int $id, int $rial, bool $paid ): void {
		// The sandbox server accepts exactly one outcome for this attempt.
		add_option( $this->option( $reference ), array( 'order_id' => $id, 'rial' => $rial, 'paid' => $paid, 'refunded' => 0 ), '', false );
	}

	public function verify( string $reference ): ?PaymentReceipt {
		$saved = get_option( $this->option( $reference ) );
		return is_array( $saved ) ? new PaymentReceipt( 'local-' . $reference, $saved['order_id'], $saved['rial'], $saved['paid'] ) : null;
	}

	public function refund( string $reference, int $rial, string $reason ): bool {
		$key   = $this->option( $reference );
		$saved = get_option( $key );
		if ( ! is_array( $saved ) || ! $saved['paid'] || $rial <= 0 || $rial > $saved['rial'] - $saved['refunded'] ) {
			return false;
		}
		$saved['refunded'] += $rial;
		return update_option( $key, $saved, false );
	}
}
