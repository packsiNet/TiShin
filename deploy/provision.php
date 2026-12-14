<?php
if ( get_option( 'tishin_production_initialized' ) ) {
	return;
}

update_option( 'WPLANG', 'fa_IR' );
update_option( 'timezone_string', 'Asia/Tehran' );
update_option( 'permalink_structure', '/%postname%/' );
update_option( 'woocommerce_default_country', 'IR' );
update_option( 'woocommerce_currency', 'IRT' );
add_option( \LuxeCommerce\Homepage::OPTION, array( 'enabled' => true ) );

WC_Install::create_pages();

foreach ( array( 'cart', 'checkout', 'myaccount' ) as $page ) {
	$id = wc_get_page_id( $page );
	if ( $id <= 0 || 'publish' !== get_post_status( $id ) ) {
		WP_CLI::error( 'A published WooCommerce page is required for ' . $page );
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

update_option( 'woocommerce_coming_soon', 'no' );
update_option( 'tishin_production_initialized', true );
