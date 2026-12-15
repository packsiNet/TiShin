<?php
$first_install = ! get_option( 'tishin_production_initialized' );
if ( $first_install ) {
	update_option( 'WPLANG', 'fa_IR' );
	update_option( 'timezone_string', 'Asia/Tehran' );
	update_option( 'permalink_structure', '/%postname%/' );
	update_option( 'woocommerce_default_country', 'IR' );
	update_option( 'woocommerce_currency', 'IRT' );
}

$missing_pages = array();
foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $page ) {
	$id = wc_get_page_id( $page );
	if ( $id <= 0 || 'page' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		$missing_pages[] = $page;
		delete_option( 'woocommerce_' . $page . '_page_id' );
	}
}

if ( $first_install || $missing_pages ) {
	$published_page = static function ( $id ) {
		return $id && 'publish' === get_post_status( $id ) ? $id : 0;
	};
	add_filter( 'woocommerce_create_page_id', $published_page );
	WC_Install::create_pages();
	remove_filter( 'woocommerce_create_page_id', $published_page );
}

foreach ( array( 'shop', 'cart', 'checkout', 'myaccount' ) as $page ) {
	$id = wc_get_page_id( $page );
	if ( $id <= 0 || 'page' !== get_post_type( $id ) || 'publish' !== get_post_status( $id ) ) {
		WP_CLI::error( 'A published WooCommerce page is required for ' . $page );
	}

	if ( 'shop' === $page || ( ! $first_install && ! in_array( $page, $missing_pages, true ) ) ) {
		continue;
	}

	$shortcode = 'myaccount' === $page ? 'my_account' : $page;
	$result = wp_update_post(
		array(
			'ID'           => $id,
			'post_content' => '[woocommerce_' . $shortcode . ']',
		),
		true
	);
	if ( is_wp_error( $result ) || ! $result ) {
		WP_CLI::error( 'Could not configure the WooCommerce page for ' . $page );
	}
}

if ( $first_install ) {
	update_option( 'woocommerce_coming_soon', 'no' );
	update_option( 'tishin_production_initialized', true );
}
