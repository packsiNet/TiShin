<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class Addresses {
	public static function register(): void {
		add_filter( 'woocommerce_get_country_locale', array( self::class, 'locale' ) );
		add_filter( 'woocommerce_checkout_fields', array( self::class, 'fields' ) );
		add_filter( 'woocommerce_checkout_get_value', array( self::class, 'checkout_value' ), 20, 2 );
		add_filter( 'woocommerce_checkout_posted_data', array( self::class, 'normalize' ) );
		add_action( 'woocommerce_after_checkout_validation', array( self::class, 'validate' ), 10, 2 );
		add_action( 'woocommerce_checkout_create_order', static function ( \WC_Order $order, array $data ): void {
			foreach ( array( 'billing', 'shipping' ) as $type ) {
				if ( 'IR' !== ( $data[ $type . '_country' ] ?? '' ) ) {
					continue;
				}
				$order->update_meta_data( '_luxe_' . $type . '_building', $data[ $type . '_luxe_building' ] ?? '' );
				if ( 'shipping' === $type && ! empty( $data['shipping_phone'] ) ) {
					$order->set_shipping_phone( $data['shipping_phone'] );
				}
			}
		}, 10, 2 );
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			add_filter( 'woocommerce_order_formatted_' . $type . '_address', static function ( array $address, \WC_Order $order ) use ( $type ): array {
				$building = (string) $order->get_meta( '_luxe_' . $type . '_building' );
				if ( $building ) {
					$address['address_1'] .= '، ' . self::format_building( $building );
				}
				return $address;
			}, 10, 2 );
		}
	}

	public static function locale( array $countries ): array {
		$countries['IR']['postcode']  = array( 'required' => true, 'hidden' => false, 'priority' => 55, 'label' => __( 'کد پستی ده‌رقمی', 'luxe-commerce-core' ) );
		$countries['IR']['state']     = array( 'required' => true, 'label' => __( 'استان', 'luxe-commerce-core' ) );
		$countries['IR']['city']      = array( 'required' => true, 'label' => __( 'شهر', 'luxe-commerce-core' ) );
		$countries['IR']['address_1'] = array( 'priority' => 50, 'label' => __( 'آدرس پستی', 'luxe-commerce-core' ) );
		return $countries;
	}

	public static function fields( array $fields ): array {
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			if ( empty( $fields[ $type ] ) ) {
				continue;
			}
			$group = &$fields[ $type ];
			$group[ $type . '_company' ] = $group[ $type . '_company' ] ?? array(
				'label' => __( 'نام شرکت', 'luxe-commerce-core' ), 'priority' => 30,
				'class' => array( 'form-row-wide' ), 'autocomplete' => 'organization',
			);
			foreach ( array( 'country', 'state', 'city', 'address_2' ) as $hidden ) {
				$group[ $type . '_' . $hidden ] = array( 'type' => 'hidden', 'priority' => 1, 'class' => array( 'luxe-checkout-hidden' ) );
			}
			$group[ $type . '_luxe_location' ] = array(
				'type' => 'select', 'label' => __( 'شهر', 'luxe-commerce-core' ), 'priority' => 40,
				'required' => true, 'class' => array( 'form-row-wide' ), 'input_class' => array( 'luxe-iran-city' ),
				'options' => IranCities::options(),
			);
			$group[ $type . '_address_1' ]['label'] = __( 'آدرس پستی', 'luxe-commerce-core' );
			$group[ $type . '_address_1' ]['priority'] = 50;
			$group[ $type . '_postcode' ]['priority'] = 55;
			$group[ $type . '_postcode' ]['class'] = array( 'form-row-wide', 'validate-postcode' );
			$group[ $type . '_postcode' ]['custom_attributes']['inputmode'] = 'numeric';
			$group[ $type . '_luxe_building' ] = self::building_field();
			$group[ $type . '_luxe_building' ]['label'] = __( 'پلاک و واحد', 'luxe-commerce-core' );
			$group[ $type . '_luxe_building' ]['placeholder'] = __( 'مثلاً پلاک ۱۲، واحد ۳', 'luxe-commerce-core' );
			$group[ $type . '_luxe_building' ]['priority'] = 60;
			$group[ $type . '_luxe_building' ]['class'] = array( 'form-row-wide' );
			unset( $group[ $type . '_luxe_building' ]['custom_attributes'] );

			$group[ $type . '_phone' ] = $group[ $type . '_phone' ] ?? array( 'type' => 'tel', 'autocomplete' => 'tel' );
			$group[ $type . '_phone' ]['label'] = __( 'تلفن همراه', 'luxe-commerce-core' );
			$group[ $type . '_phone' ]['required'] = true;
			$group[ $type . '_phone' ]['priority'] = 70;
			$group[ $type . '_phone' ]['class'] = array( 'form-row-wide' );
			if ( isset( $group[ $type . '_email' ] ) ) {
				$group[ $type . '_email' ]['required'] = false;
				$group[ $type . '_email' ]['priority'] = 80;
			}
			unset( $group );
		}
		return $fields;
	}

	public static function checkout_value( $value, string $input ) {
		if ( in_array( $input, array( 'billing_country', 'shipping_country' ), true ) ) {
			return 'IR';
		}
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			if ( $input === $type . '_luxe_location' ) {
				return $value ?? IranCities::saved_choice(
					(string) WC()->checkout()->get_value( $type . '_state' ),
					(string) WC()->checkout()->get_value( $type . '_city' )
				);
			}
			if ( $input === $type . '_luxe_building' ) {
				$unit = (string) WC()->checkout()->get_value( $type . '_address_2' );
				if ( $unit ) {
					$building = $value ?? ( is_user_logged_in() ? get_user_meta( get_current_user_id(), $input, true ) : '' );
					return self::combine_building( (string) $building, $unit );
				}
			}
		}
		return $value;
	}

	public static function building_field(): array {
		return array(
			'label' => __( 'شماره ساختمان', 'luxe-commerce-core' ), 'priority' => 51,
			'required' => true, 'class' => array( 'form-row-first', 'luxe-iran-field' ),
			'custom_attributes' => array( 'inputmode' => 'numeric' ),
		);
	}

	public static function combine_building( string $building, string $unit ): string {
		if ( '' === $unit ) {
			return $building;
		}
		$unit = preg_match( '/^واحد/u', $unit ) ? $unit : sprintf( __( 'واحد %s', 'luxe-commerce-core' ), $unit );
		return $building ? $building . '، ' . $unit : $unit;
	}

	public static function format_building( string $building ): string {
		return preg_match( '/^(پلاک|واحد)/u', $building ) ? $building : sprintf( __( 'پلاک %s', 'luxe-commerce-core' ), $building );
	}

	public static function iran_mobile( string $input ): ?string {
		$number = preg_replace( '/[\s()\-]+/u', '', Money::ascii_digits( $input ) );
		return preg_match( '/\A(?:0|\+98)(9[0-9]{9})\z/', $number ?? '', $match ) ? '+98' . $match[1] : null;
	}

	public static function normalize( array $data ): array {
		$options = IranCities::options();
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			$source = 'shipping' === $type && empty( $data['ship_to_different_address'] ) ? 'billing' : $type;
			$location = $data[ $source . '_luxe_location' ] ?? '';
			$data[ $type . '_country' ] = 'IR';
			$data[ $type . '_state' ] = '';
			$data[ $type . '_city' ] = '';
			$data[ $type . '_address_2' ] = '';
			if ( is_string( $location ) && '' !== $location && isset( $options[ $location ] ) ) {
				[ $data[ $type . '_state' ], $data[ $type . '_city' ] ] = explode( '|', $location, 2 );
			}
			$phone = $type . '_phone';
			if ( isset( $data[ $phone ] ) ) {
				$raw = is_string( $data[ $phone ] ) ? $data[ $phone ] : '';
				$data[ $phone ] = self::iran_mobile( $raw ) ?? Money::ascii_digits( $raw );
			}
			$postcode = $type . '_postcode';
			if ( isset( $data[ $postcode ] ) ) {
				$data[ $postcode ] = is_string( $data[ $postcode ] ) ? Money::ascii_digits( trim( $data[ $postcode ] ) ) : '';
			}
		}
		return $data;
	}

	public static function validate( array $data, \WP_Error $errors ): void {
		foreach ( empty( $data['ship_to_different_address'] ) ? array( 'billing' ) : array( 'billing', 'shipping' ) as $type ) {
			if ( empty( $data[ $type . '_city' ] ) ) {
				$errors->add( $type . '_luxe_location', __( 'شهر را از فهرست انتخاب کنید.', 'luxe-commerce-core' ), array( 'id' => $type . '_luxe_location' ) );
			}
			if ( ! self::iran_mobile( (string) ( $data[ $type . '_phone' ] ?? '' ) ) ) {
				$errors->add( $type . '_luxe_phone', __( 'شماره همراه ایران را با ۰۹ یا ‎+۹۸ وارد کنید.', 'luxe-commerce-core' ), array( 'id' => $type . '_phone' ) );
			}
			if ( ! preg_match( '/\A[0-9]{10}\z/', (string) ( $data[ $type . '_postcode' ] ?? '' ) ) ) {
				$errors->add( $type . '_luxe_postcode', __( 'کد پستی باید ده رقم باشد.', 'luxe-commerce-core' ), array( 'id' => $type . '_postcode' ) );
			}
		}
	}
}
