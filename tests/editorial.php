<?php
use LuxeCommerce\Homepage;

if ( ! defined( 'WP_CLI' ) || ! WP_CLI || 'local' !== wp_get_environment_type()
	|| '1' !== getenv( 'LUXE_ALLOW_TEST_FIXTURES' ) || ! get_option( 'luxe_editorial_preview_seeded' ) ) {
	throw new RuntimeException( 'Use the disposable editorial preview and explicitly enable fixtures.' );
}

function luxe_editorial_assert( bool $condition, string $message ): void {
	if ( ! $condition ) {
		throw new RuntimeException( $message );
	}
	WP_CLI::log( 'PASS ' . $message );
}

luxe_editorial_assert( 'fa_IR' === get_locale() && 'کمپین‌ها' === __( 'Campaigns', 'luxe-commerce-core' ), 'Persian campaign admin catalog loads' );
luxe_editorial_assert( ! is_post_type_viewable( Homepage::CAMPAIGN ), 'Campaign editor records have no public single route' );
luxe_editorial_assert( null === Homepage::to_timestamp( '2026-02-30T12:00', 0 ), 'Invalid scheduling dates are rejected' );
luxe_editorial_assert( ( new DateTimeImmutable( '2026-12-10T08:30:00Z' ) )->getTimestamp() === Homepage::to_timestamp( '2026-12-10T12:00', 0 ), 'Tehran editorial time converts to UTC' );

$existing = Homepage::active_campaigns();
luxe_editorial_assert( 2 === count( $existing['hero'] ), 'Only two published hero campaigns are in the preview' );
luxe_editorial_assert( 3 === count( $existing['editorial'] ) && wp_attachment_is_image( $existing['editorial'][0]['image_id'] ), 'Editorial slider resolves ordered Media Library banners' );
luxe_editorial_assert( 'لباس خواب و راحتی زنانه' === $existing['hero'][0]['title'], 'Page order determines the initial hero' );

$now = new DateTimeImmutable( 'now', wp_timezone() );
$fixtures = array(
	array( 'publish', $now->modify( '-1 day' )->format( 'Y-m-d\TH:i' ), $now->modify( '-1 hour' )->format( 'Y-m-d\TH:i' ) ),
	array( 'publish', $now->modify( '+1 day' )->format( 'Y-m-d\TH:i' ), '' ),
	array( 'draft', '', '' ),
	array( 'publish', '2026-02-30T12:00', '' ),
	array( 'publish', '', '' ),
);
$created = array();
try {
	foreach ( $fixtures as $index => [$status, $start, $end] ) {
		$id = wp_insert_post( array(
			'post_type' => Homepage::CAMPAIGN, 'post_title' => 'Scheduling check', 'post_status' => $status, 'menu_order' => -10 - $index,
		), true );
		if ( is_wp_error( $id ) ) {
			throw new RuntimeException( $id->get_error_message() );
		}
		$created[] = $id;
		Homepage::save_campaign( $id, array( 'placement' => 'hero', 'start' => $start, 'end' => $end, 'cta_url' => 'javascript:alert(1)', 'image_id' => get_option( 'page_on_front' ) ) );
	}

	$active_ids = array_column( Homepage::active_campaigns()['hero'], 'id' );
	$active_test = end( $created );
	luxe_editorial_assert( $active_test === $active_ids[0] && 1 === count( array_intersect( $active_ids, $created ) ), 'Future, expired, invalid and draft campaigns stay hidden' );
	$sanitized = Homepage::campaign( $active_test );
	luxe_editorial_assert( '' === $sanitized['cta_url'] && 0 === $sanitized['image_id'], 'Campaigns reject invalid media and link protocols' );
} finally {
	foreach ( $created as $id ) {
		wp_delete_post( $id, true );
	}
}

$bestsellers = luxe_editorial_products( 'bestsellers' );
$sales = array_map( static fn ( WC_Product $product ): int => (int) $product->get_total_sales(), $bestsellers );
luxe_editorial_assert( array( 8, 5, 3 ) === $sales, 'Bestsellers use positive WooCommerce sales counts in descending order' );
luxe_editorial_assert( 4 === count( luxe_editorial_products( 'highlights', Homepage::settings()['highlights'] ) ), 'Homepage highlights resolve to selected WooCommerce products' );
$highlight = Homepage::settings()['highlights'][0];
$term = wp_insert_term( 'Campaign QA collection ' . wp_generate_uuid4(), 'product_tag' );
if ( is_wp_error( $term ) ) {
	throw new RuntimeException( $term->get_error_message() );
}
$tag = (int) $term['term_id'];
try {
	wp_set_object_terms( $highlight, $tag, 'product_tag', true );
	$selection = luxe_editorial_products( 'highlights', array(), $tag );
	luxe_editorial_assert( 1 === count( $selection ) && $highlight === $selection[0]->get_id(), 'Campaign tag selection resolves only that collection' );
} finally {
	wp_delete_term( $tag, 'product_tag' );
}
luxe_editorial_assert( array() === luxe_editorial_reviews(), 'The preview has no fabricated customer reviews' );

$product = $bestsellers[0];
$review_id = wp_insert_comment(
	array(
		'comment_post_ID' => $product->get_id(), 'comment_type' => 'review', 'comment_approved' => 1,
		'comment_author' => 'Editorial QA fixture', 'comment_content' => 'Temporary review used to verify the approved review feed.',
		'comment_meta' => array( 'rating' => 5 ),
	)
);
try {
	luxe_editorial_assert( $review_id && 'Editorial QA fixture' === ( luxe_editorial_reviews()[0]['name'] ?? '' ), 'Approved reviews resolve from WooCommerce and the published product' );
	wp_set_comment_status( $review_id, 'hold' );
	luxe_editorial_assert( array() === luxe_editorial_reviews(), 'Unapproved reviews stay out of the homepage' );
} finally {
	if ( $review_id ) {
		wp_delete_comment( $review_id, true );
	}
}
