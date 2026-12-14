<?php
namespace LuxeCommerce\Account;

defined( 'ABSPATH' ) || exit;

final class PersianDate {
	public static function format( \DateTimeInterface|int $date, string $pattern = 'yyyy/MM/dd' ): string {
		$timestamp = $date instanceof \DateTimeInterface ? $date->getTimestamp() : $date;
		$zone = new \DateTimeZone( 'Asia/Tehran' );
		if ( class_exists( \IntlDateFormatter::class ) ) {
			static $formatters = array();
			$formatters[ $pattern ] ??= new \IntlDateFormatter( 'fa_IR@calendar=persian', 0, 0, $zone, \IntlDateFormatter::TRADITIONAL, $pattern );
			$formatted = $formatters[ $pattern ]->format( $timestamp );
			if ( false !== $formatted ) {
				return $formatted;
			}
		}
		return wp_date( 'Y/m/d', $timestamp, $zone ) . ' ' . __( 'میلادی', 'luxe-commerce-core' );
	}
}
