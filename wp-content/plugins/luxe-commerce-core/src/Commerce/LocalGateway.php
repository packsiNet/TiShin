<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class LocalGateway extends \WC_Payment_Gateway {
	public const ID = 'luxe_sandbox';

	public function __construct() {
		$this->id = self::ID;
		$this->method_title = __( 'درگاه پرداخت آزمایشی', 'luxe-commerce-core' );
		$this->method_description = __( 'فقط برای تست محلی. هیچ وجهی منتقل نمی‌شود.', 'luxe-commerce-core' );
		$this->has_fields = false;
		$this->supports = array( 'products', 'refunds' );
		$this->form_fields = array(
			'enabled' => array( 'title' => __( 'فعال‌سازی', 'luxe-commerce-core' ), 'type' => 'checkbox', 'default' => 'no' ),
			'title'   => array( 'title' => __( 'عنوان', 'luxe-commerce-core' ), 'type' => 'text', 'default' => $this->method_title ),
		);
		$this->init_settings();
		$this->title = $this->get_option( 'title' );
		$this->description = $this->method_description;
		$this->enabled = $this->get_option( 'enabled' );
		add_action( 'woocommerce_update_options_payment_gateways_' . self::ID, array( $this, 'process_admin_options' ) );
	}

	public function is_available() {
		return LocalPaymentProvider::enabled() && in_array( get_woocommerce_currency(), array( Money::TOMAN, 'IRR' ), true ) && parent::is_available();
	}

	public function process_payment( $order_id ) {
		try {
			if ( ! $this->is_available() ) {
				throw new \RuntimeException( 'Sandbox disabled.' );
			}
			return array( 'result' => 'success', 'redirect' => ( new PaymentService( self::ID, new LocalPaymentProvider() ) )->begin( (int) $order_id ) );
		} catch ( \Exception $exception ) {
			wc_add_notice( __( 'درخواست پرداخت ثبت نشد. دوباره تلاش کنید.', 'luxe-commerce-core' ), 'error' );
			return array( 'result' => 'failure' );
		}
	}

	public function process_refund( $order_id, $amount = null, $reason = '' ) {
		try {
			if ( LocalPaymentProvider::enabled() && null !== $amount && ( new PaymentService( self::ID, new LocalPaymentProvider() ) )->refund( (int) $order_id, wc_format_decimal( $amount ), $reason ) ) {
				return true;
			}
		} catch ( \Exception $exception ) {
			// Let WooCommerce roll back its refund record on failure.
		}
		return new \WP_Error( 'luxe_refund', __( 'بازپرداخت آزمایشی تأیید نشد.', 'luxe-commerce-core' ) );
	}
}
