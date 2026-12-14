<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class IranCities {
	public static function options(): array {
		static $options = null;
		if ( null === $options ) {
			$options = array( '' => __( 'شهر را انتخاب کنید', 'luxe-commerce-core' ) );
			$data = require __DIR__ . '/../Data/iran-cities.php';
			foreach ( $data as $state => [ $province, $cities ] ) {
				foreach ( $cities as $city ) {
					$options[ $state . '|' . $city ] = $city === $province ? $city : $city . ' — ' . $province;
				}
			}
		}
		return $options;
	}

	public static function saved_choice( string $state, string $city ): string {
		if ( '' === $city ) {
			return '';
		}
		$choice = $state . '|' . $city;
		$options = self::options();
		if ( isset( $options[ $choice ] ) ) {
			return $choice;
		}
		$name = self::normalize_name( $city );
		foreach ( array_keys( $options ) as $option ) {
			if ( '' === $option ) {
				continue;
			}
			[ $option_state, $option_city ] = explode( '|', $option, 2 );
			if ( ( ! $state || $option_state === $state ) && self::normalize_name( $option_city ) === $name ) {
				return $option;
			}
		}
		return '';
	}

	private static function normalize_name( string $name ): string {
		return str_replace( array( 'ي', 'ك', ' ', '‌' ), array( 'ی', 'ک', '', '' ), $name );
	}
}
