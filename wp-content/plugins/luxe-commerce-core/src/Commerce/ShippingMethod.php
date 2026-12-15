<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class ShippingMethod extends \WC_Shipping_Method {
	public function __construct( $instance_id = 0 ) {
		$this->id = 'luxe_delivery';
		$this->instance_id = absint( $instance_id );
		$this->method_title = __( 'ارسال ایران', 'luxe-commerce-core' );
		$this->method_description = __( 'نرخ و زمان تحویل برای پیک شهری یا پست سراسری.', 'luxe-commerce-core' );
		$this->supports = array( 'shipping-zones', 'instance-settings', 'instance-settings-modal' );
		$this->instance_form_fields = array(
			'title'    => array( 'title' => __( 'عنوان', 'luxe-commerce-core' ), 'type' => 'text', 'default' => $this->method_title ),
			'provider' => array(
				'title' => __( 'روش ارسال', 'luxe-commerce-core' ), 'type' => 'select', 'default' => 'post',
				'options' => apply_filters( 'luxe_shipping_provider_labels', array( 'post' => __( 'پست سراسری', 'luxe-commerce-core' ), 'courier' => __( 'پیک شهری', 'luxe-commerce-core' ) ) ),
			),
			'cost'     => array( 'title' => __( 'هزینه در واحد فروشگاه', 'luxe-commerce-core' ), 'type' => 'price', 'default' => '' ),
			'cities'   => array( 'title' => __( 'شهرهای مجاز پیک (با ویرگول)', 'luxe-commerce-core' ), 'type' => 'textarea', 'default' => '' ),
			'estimate' => array( 'title' => __( 'زمان تقریبی تحویل', 'luxe-commerce-core' ), 'type' => 'text', 'default' => '' ),
			'tax_status' => array( 'title' => __( 'مالیات', 'luxe-commerce-core' ), 'type' => 'select', 'default' => 'none', 'options' => array( 'none' => __( 'ندارد', 'luxe-commerce-core' ), 'taxable' => __( 'مشمول مالیات', 'luxe-commerce-core' ) ) ),
		);
		$this->title = $this->get_option( 'title' );
		$this->tax_status = $this->get_option( 'tax_status' );
		add_action( 'woocommerce_update_options_shipping_' . $this->id, array( $this, 'process_admin_options' ) );
	}

	public function calculate_shipping( $package = array() ): void {
		$providers = apply_filters( 'luxe_shipping_providers', array( 'post' => new ConfiguredShipping( false ), 'courier' => new ConfiguredShipping( true ) ), $this->instance_id );
		$provider_id = $this->get_option( 'provider', 'post' );
		$provider = $providers[ $provider_id ] ?? null;
		if ( ! $provider instanceof ShippingProvider ) {
			return;
		}
		$quote = $provider->quote( $package, array(
			'cost' => (string) $this->get_option( 'cost', '' ),
			'cities' => (string) $this->get_option( 'cities', '' ),
			'estimate' => sanitize_text_field( $this->get_option( 'estimate', '' ) ),
		) );
		if ( ! $quote || ! preg_match( '/\A[0-9]+(?:\.[0-9]+)?\z/', $quote->amount ) ) {
			return;
		}
		if ( Money::TOMAN === get_woocommerce_currency() ) {
			try {
				Money::whole( $quote->amount );
			} catch ( \InvalidArgumentException | \OverflowException $exception ) {
				return;
			}
		}
		$rate_metadata = array( '_luxe_delivery_provider' => $provider_id );
		if ( $quote->estimate ) {
			$rate_metadata['_luxe_delivery_estimate'] = $quote->estimate;
		}

		$this->add_rate( array(
			'id' => $this->get_rate_id(), 'label' => $quote->estimate ? $this->title . ' · ' . $quote->estimate : $this->title,
			'cost' => $quote->amount, 'package' => $package, 'meta_data' => $rate_metadata,
		) );
	}
}
