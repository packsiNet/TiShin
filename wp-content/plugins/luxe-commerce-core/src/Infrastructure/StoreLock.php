<?php
namespace LuxeCommerce\Infrastructure;

defined( 'ABSPATH' ) || exit;

final class StoreLock {
	public static function run( string $scope, callable $operation ): bool {
		global $wpdb;
		$key = 'luxe_' . substr( hash( 'sha256', $wpdb->prefix . ':' . $scope ), 0, 56 );
		if ( '1' !== (string) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 1)', $key ) ) ) {
			return false;
		}
		try {
			$operation();
			return true;
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $key ) );
		}
	}
}
