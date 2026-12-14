<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class PaymentService {
	public function __construct( private readonly string $gateway, private readonly PaymentProvider $provider ) {}

	public function begin( int $id ): string {
		return $this->locked( $id, function () use ( $id ): string {
			$order = $this->order( $id );
			if ( ! $order->needs_payment() ) {
				throw new \RuntimeException( 'Order is not payable.' );
			}
			$rial = Money::to_rial( (string) $order->get_total(), $order->get_currency() );
			if ( $rial < 1 ) {
				throw new \RuntimeException( 'Order amount must be greater than zero.' );
			}
			$attempt = $this->attempt( $order );
			if ( ! $attempt || $attempt['rial'] !== $rial || $attempt['currency'] !== $order->get_currency() || $order->has_status( 'failed' ) ) {
				$attempt = array( 'reference' => wp_generate_uuid4(), 'rial' => $rial, 'currency' => $order->get_currency() );
				$order->update_meta_data( '_luxe_payment_attempt', $attempt );
				$order->save_meta_data();
			}
			return $this->provider->begin( $order, $attempt['reference'], $rial );
		} );
	}

	/** Returns paid, duplicate, declined, unverified or mismatch. */
	public function verify( int $id, string $reference, ?callable $sandbox_capture = null ): string {
		return $this->locked( $id, function () use ( $id, $reference, $sandbox_capture ): string {
			$order = $this->order( $id );
			$attempt = $this->attempt( $order );
			if ( ! $attempt || ! hash_equals( $attempt['reference'], $reference ) ) {
				return $this->record( $id, 'unverified' );
			}
			$receipt = $this->provider->verify( $reference );
			if ( ! $receipt && $sandbox_capture && $order->needs_payment()
				&& $attempt['currency'] === $order->get_currency()
				&& $attempt['rial'] === Money::to_rial( (string) $order->get_total(), $order->get_currency() ) ) {
				$sandbox_capture( $attempt['rial'] );
				$receipt = $this->provider->verify( $reference );
			}
			if ( ! $receipt ) {
				return $this->record( $id, 'unverified' );
			}
			if ( $receipt->order_id !== $id || $receipt->rial !== $attempt['rial'] || $attempt['currency'] !== $order->get_currency() || $receipt->rial !== Money::to_rial( (string) $order->get_total(), $order->get_currency() ) ) {
				return $this->record( $id, 'mismatch' );
			}
			if ( $order->is_paid() || $order->has_status( 'refunded' ) ) {
				return $order->get_transaction_id() === $receipt->transaction ? 'duplicate' : $this->record( $id, 'mismatch' );
			}
			if ( ! $order->needs_payment() ) {
				return $this->record( $id, 'unverified' );
			}
			if ( ! $receipt->paid ) {
				if ( ! $order->has_status( 'failed' ) ) {
					$order->update_status( 'failed', __( 'پرداخت در درگاه تأیید نشد.', 'luxe-commerce-core' ) );
				}
				return $this->record( $id, 'declined' );
			}
			if ( '' === $receipt->transaction || ! $order->payment_complete( $receipt->transaction ) ) {
				throw new \RuntimeException( 'WooCommerce did not complete the payment.' );
			}
			return $this->record( $id, 'paid' );
		} );
	}

	public function refund( int $id, string $amount, string $reason ): bool {
		return $this->locked( $id, function () use ( $id, $amount, $reason ): bool {
			$order   = $this->order( $id );
			$attempt = $this->attempt( $order );
			$receipt = $attempt ? $this->provider->verify( $attempt['reference'] ) : null;
			$units   = Money::to_rial( $amount, $order->get_currency() );
			return $units > 0 && $receipt && $receipt->paid && $receipt->order_id === $id
				&& $receipt->transaction === $order->get_transaction_id()
				&& $this->provider->refund( $attempt['reference'], $units, $reason );
		} );
	}

	private function order( int $id ): \WC_Order {
		$order = new \WC_Order( $id );
		if ( $id < 1 || $id !== $order->get_id() || $this->gateway !== $order->get_payment_method() ) {
			throw new \RuntimeException( 'Order does not belong to this gateway.' );
		}
		$order->read_meta_data( true );
		return $order;
	}

	private function attempt( \WC_Order $order ): array {
		$saved = $order->get_meta( '_luxe_payment_attempt' );
		return is_array( $saved ) && isset( $saved['reference'], $saved['rial'], $saved['currency'] ) ? $saved : array();
	}

	private function record( int $id, string $result ): string {
		wc_get_logger()->info( 'Payment verification: ' . $result, array( 'source' => 'luxe-payment', 'order_id' => $id ) );
		return $result;
	}

	private function locked( int $id, callable $operation ) {
		global $wpdb;
		$key = 'luxe_payment_' . substr( hash( 'sha256', DB_NAME . ':' . $wpdb->prefix . ':' . $id ), 0, 48 );
		// Serialize callbacks per order. Order fields use the WooCommerce data store.
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $key ) ) ) {
			throw new \RuntimeException( 'Could not lock the payment attempt.' );
		}
		try {
			return $operation();
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) );
		}
	}
}
