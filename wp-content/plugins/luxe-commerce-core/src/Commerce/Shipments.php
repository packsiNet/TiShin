<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class Shipments {
	public static function register(): void {
		add_action( 'woocommerce_shipping_init', static function (): void {
			require_once __DIR__ . '/ShippingMethod.php';
		} );
		add_filter( 'woocommerce_shipping_methods', static function ( array $methods ): array {
			$methods['luxe_delivery'] = ShippingMethod::class;
			return $methods;
		} );
		add_action( 'woocommerce_admin_order_data_after_shipping_address', static function ( \WC_Order $order ): void {
			wp_nonce_field( 'luxe_update_shipment', 'luxe_shipment_nonce' );
			woocommerce_wp_text_input( array(
				'id' => '_luxe_tracking_number', 'value' => $order->get_meta( '_luxe_tracking_number' ),
				'label' => __( 'شماره پیگیری مرسوله', 'luxe-commerce-core' ),
			) );
			if ( ! $order->get_meta( '_luxe_shipped_at' ) ) {
				woocommerce_wp_checkbox( array(
					'id' => '_luxe_mark_dispatched', 'label' => __( 'تأیید تحویل مرسوله به حمل‌کننده', 'luxe-commerce-core' ),
				) );
			}
		} );
		add_action( 'woocommerce_process_shop_order_meta', static function ( int $id ): void {
			if ( ! current_user_can( 'edit_shop_order', $id ) || ! isset( $_POST['luxe_shipment_nonce'], $_POST['_luxe_tracking_number'] ) || ! is_string( $_POST['luxe_shipment_nonce'] ) || ! is_string( $_POST['_luxe_tracking_number'] ) || ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['luxe_shipment_nonce'] ) ), 'luxe_update_shipment' ) ) {
				return;
			}
			$order = wc_get_order( $id );
			if ( $order ) {
				self::save_tracking( $order, sanitize_text_field( wp_unslash( $_POST['_luxe_tracking_number'] ) ), 'yes' === ( $_POST['_luxe_mark_dispatched'] ?? '' ) );
			}
		} );
		add_action( 'woocommerce_order_details_after_order_table', static function ( \WC_Order $order ): void {
			$number = $order->get_meta( '_luxe_tracking_number' );
			if ( (int) $order->get_meta( '_luxe_shipped_at' ) ) {
				echo '<p>' . esc_html__( 'تحویل مرسوله به حمل‌کننده ثبت شد.', 'luxe-commerce-core' ) . '</p>';
			}
			if ( $number ) {
				echo '<p>' . esc_html__( 'شماره پیگیری مرسوله', 'luxe-commerce-core' ) . ' <bdi>' . esc_html( $number ) . '</bdi></p>';
			}
		} );
	}

	public static function save_tracking( \WC_Order $order, string $number, bool $dispatch ): void {
		$order->update_meta_data( '_luxe_tracking_number', $number );
		$dispatch = $dispatch && ! $order->get_meta( '_luxe_shipped_at' ) && ! $order->has_status( array( 'cancelled', 'failed', 'refunded' ) );
		if ( $dispatch ) {
			$order->update_meta_data( '_luxe_shipped_at', time() );
		}
		$order->save_meta_data();
		if ( $dispatch ) {
			$order->add_order_note( __( 'تحویل مرسوله به حمل‌کننده ثبت شد.', 'luxe-commerce-core' ) );
			do_action( 'luxe_order_dispatched', $order->get_id() );
		}
	}
}
