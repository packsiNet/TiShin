<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class Money {
	public const TOMAN = 'IRT';

	public static function register(): void {
		add_filter( 'woocommerce_currencies', static function ( array $currencies ): array {
			$currencies[ self::TOMAN ] = __( 'تومان ایران', 'luxe-commerce-core' );
			return $currencies;
		} );
		add_filter( 'woocommerce_currency_symbol', static fn ( $symbol, $code ) => self::TOMAN === $code ? __( 'تومان', 'luxe-commerce-core' ) : $symbol, 10, 2 );
		add_filter( 'wc_get_price_decimals', static fn ( $decimals ) => self::TOMAN === get_woocommerce_currency() ? 0 : $decimals );
		add_filter( 'woocommerce_price_format', static fn ( $format ) => self::TOMAN === get_woocommerce_currency() ? '%2$s&nbsp;%1$s' : $format );
		add_filter( 'formatted_woocommerce_price', static function ( string $number ): string {
			return ! is_admin() && 'fa_IR' === determine_locale() ? strtr( $number, array_combine( str_split( '0123456789' ), preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹', -1, PREG_SPLIT_NO_EMPTY ) ) ) : $number;
		} );
		add_filter( 'woocommerce_structured_data_product', static function ( array $data ): array {
			if ( self::TOMAN === get_woocommerce_currency() ) {
				unset( $data['offers'] ); // IRT is a store code and not an ISO currency for structured offers.
			}
			return $data;
		} );
	}

	public static function ascii_digits( string $value ): string {
		return strtr( $value, array_combine( preg_split( '//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY ), str_split( '01234567890123456789' ) ) );
	}

	/** Exact non-negative whole units, with optional all-zero fractional part. */
	public static function whole( string $amount ): int {
		if ( ! preg_match( '/\A([0-9]+)(?:\.0+)?\z/', $amount, $parts ) ) {
			throw new \InvalidArgumentException( 'Expected a whole, non-negative amount.' );
		}
		$digits = ltrim( $parts[1], '0' ) ?: '0';
		$max    = (string) PHP_INT_MAX;
		if ( strlen( $digits ) > strlen( $max ) || ( strlen( $digits ) === strlen( $max ) && strcmp( $digits, $max ) > 0 ) ) {
			throw new \OverflowException( 'Amount exceeds the supported integer range.' );
		}
		return (int) $digits;
	}

	/** Provider conversion happens exactly once, after WooCommerce has calculated the order. */
	public static function to_rial( string $amount, string $currency ): int {
		$units = self::whole( $amount );
		if ( 'IRR' === $currency ) {
			return $units;
		}
		if ( self::TOMAN !== $currency || $units > intdiv( PHP_INT_MAX, 10 ) ) {
			throw new \InvalidArgumentException( 'Unsupported currency or amount for a rial gateway.' );
		}
		return $units * 10;
	}
}
