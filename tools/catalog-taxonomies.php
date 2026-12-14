<?php
/**
 * Add the standard Persian categories and WooCommerce filter attributes.
 * Explicit WP-CLI command, safe to repeat on an existing catalog.
 */
if ( ! defined( 'WP_CLI' ) || ! WP_CLI || '1' !== getenv( 'LUXE_ALLOW_CATALOG_SETUP' ) || ! function_exists( 'wc_create_attribute' ) ) {
	throw new RuntimeException( 'Run with WooCommerce and LUXE_ALLOW_CATALOG_SETUP=1.' );
}

$groups = array(
	'intimates' => array( 'لباس زیر زنانه', array(
		'bras' => 'سوتین', 'briefs' => 'شورت', 'intimate-sets' => 'ست لباس زیر',
		'bodysuits' => 'بادی', 'fantasy' => 'لباس فانتزی', 'cotton-intimates' => 'لباس زیر نخی', 'seamless' => 'لباس زیر بدون درز',
	) ),
	'sleepwear' => array( 'لباس خواب', array( 'nightgowns' => 'پیراهن خواب', 'robes' => 'روبدوشامبر' ) ),
	'loungewear' => array( 'لباس راحتی', array() ),
	'collections' => array( 'کالکشن‌های ویژه', array() ),
);

foreach ( $groups as $slug => [$label, $children] ) {
	$parent = term_exists( $slug, 'product_cat' ) ?: wp_insert_term( $label, 'product_cat', array( 'slug' => $slug ) );
	if ( is_wp_error( $parent ) ) {
		WP_CLI::error( $parent->get_error_message() );
	}
	foreach ( $children as $child_slug => $child_label ) {
		if ( term_exists( $child_slug, 'product_cat' ) ) {
			continue;
		}
		$child = wp_insert_term( $child_label, 'product_cat', array( 'slug' => $child_slug, 'parent' => (int) $parent['term_id'] ) );
		if ( is_wp_error( $child ) ) {
			WP_CLI::error( $child->get_error_message() );
		}
	}
}

foreach ( array( 'size' => 'اندازه', 'color' => 'رنگ', 'cup-size' => 'اندازه کاپ', 'fabric' => 'جنس پارچه' ) as $slug => $label ) {
	if ( wc_attribute_taxonomy_id_by_name( $slug ) ) {
		continue;
	}
	$attribute = wc_create_attribute( array( 'name' => $label, 'slug' => $slug, 'type' => 'select' ) );
	if ( is_wp_error( $attribute ) ) {
		WP_CLI::error( $attribute->get_error_message() );
	}
}
WP_CLI::success( 'Persian categories and WooCommerce attributes are available.' );
