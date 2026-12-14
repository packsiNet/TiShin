<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class ConfiguredShipping implements ShippingProvider {
	public function __construct( private readonly bool $city_only ) {}

	public function quote( array $package, array $settings ): ?ShippingQuote {
		$destination = $package['destination'] ?? array();
		if ( 'IR' !== ( $destination['country'] ?? '' ) || '' === $settings['cost'] ) {
			return null;
		}
		if ( $this->city_only ) {
			$cities = preg_split( '/[,،\r\n]+/u', $settings['cities'], -1, PREG_SPLIT_NO_EMPTY );
			$city = self::city_key( (string) ( $destination['city'] ?? '' ) );
			if ( '' === $city || ! in_array( $city, array_map( array( self::class, 'city_key' ), $cities ?: array() ), true ) ) {
				return null;
			}
		}
		return new ShippingQuote( $settings['cost'], $settings['estimate'] );
	}

	private static function city_key( string $city ): string {
		return mb_strtolower( trim( preg_replace( '/\s+/u', ' ', strtr( $city, array( 'ي' => 'ی', 'ك' => 'ک', '‌' => ' ' ) ) ) ?? '' ), 'UTF-8' );
	}
}
