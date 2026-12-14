<?php
use LuxeCommerce\Homepage;

defined( 'ABSPATH' ) || exit;
$settings  = Homepage::settings();
$campaigns = Homepage::active_campaigns();
$shop = luxe_lingerie_shop_url();
$feature = $campaigns['feature'][0] ?? array();
$tag = (int) ( $feature['collection'] ?? 0 );
$highlight_ids = $feature['featured_ids'] ?? array();
if ( ! $highlight_ids && ! $tag ) {
	$highlight_ids = $settings['highlights'];
}
$highlight_url = $tag && ! $highlight_ids ? get_term_link( $tag, 'product_tag' ) : $shop;
$brand = luxe_lingerie_brand();
$new_products = luxe_editorial_products( 'new', array(), 0, 8 );
$first_products = array_slice( $new_products, 0, 4 );
$remaining_products = array_slice( $new_products, 4 );
$shown = array_fill_keys( array_map( static fn ( WC_Product $product ): int => $product->get_id(), $new_products ), true );
$unseen = static function ( array $products ) use ( &$shown ): array {
	$result = array();
	foreach ( $products as $product ) {
		if ( ! isset( $shown[ $product->get_id() ] ) ) {
			$result[] = $product;
			$shown[ $product->get_id() ] = true;
		}
	}
	return $result;
};
?>
<main id="main-content" tabindex="-1" class="luxe-home">
	<?php if ( $campaigns['hero'] ) : ?>
		<h1 class="screen-reader-text"><?php echo esc_html( $brand['name'] ); ?></h1>
		<?php get_template_part( 'template-parts/home/hero', null, array( 'slides' => $campaigns['hero'], 'show_products_link' => (bool) $new_products ) ); ?>
	<?php else : ?>
		<div class="luxe-container luxe-home-section">
		<?php get_template_part( 'template-parts/hero', null, array(
			'title' => ! is_home() && get_the_title( get_queried_object_id() ) ? get_the_title( get_queried_object_id() ) : $brand['name'],
			'description' => ! is_home() && has_excerpt( get_queried_object_id() ) ? get_the_excerpt( get_queried_object_id() ) : '',
			'image_id' => ! is_home() ? get_post_thumbnail_id( get_queried_object_id() ) : 0,
			'action' => array( 'url' => $shop, 'label' => __( 'Explore the shop', 'luxe-lingerie' ) ),
		) ); ?>
		</div>
	<?php endif; ?>
	<?php get_template_part( 'template-parts/home/categories', null, array( 'categories' => luxe_editorial_categories() ) ); ?>

	<?php if ( $feature || ! empty( $campaigns['seasonal'][0] ) ) : ?>
		<div class="luxe-container luxe-paired-campaigns">
			<?php
			get_template_part( 'template-parts/home/campaign', null, array( 'campaign' => $feature ) );
			get_template_part( 'template-parts/home/campaign', null, array( 'campaign' => $campaigns['seasonal'][0] ?? null ) );
			?>
		</div>
	<?php endif; ?>

	<?php
	get_template_part( 'template-parts/home/products', null, array(
		'id' => 'new-arrivals', 'title' => __( 'New arrivals', 'luxe-lingerie' ), 'products' => $first_products, 'url' => $shop,
	) );
	if ( $campaigns['editorial'] ) {
		get_template_part( 'template-parts/home/hero', null, array( 'slides' => $campaigns['editorial'], 'editorial' => true ) );
	}
	get_template_part( 'template-parts/home/products', null, array(
		'id' => 'the-edit', 'title' => __( 'برای لحظه‌های خودت', 'luxe-lingerie' ), 'products' => $remaining_products, 'url' => $shop,
	) );
	get_template_part( 'template-parts/home/products', null, array(
		'id' => 'bestsellers', 'title' => __( 'Bestsellers', 'luxe-lingerie' ), 'products' => $unseen( luxe_editorial_products( 'bestsellers' ) ), 'url' => $shop,
	) );
	get_template_part( 'template-parts/home/products', null, array(
		'id' => 'highlights', 'title' => __( 'Product highlights', 'luxe-lingerie' ), 'products' => $unseen( luxe_editorial_products( 'highlights', $highlight_ids, $tag ) ), 'url' => is_wp_error( $highlight_url ) ? $shop : $highlight_url,
	) );
	get_template_part( 'template-parts/home/campaign', null, array( 'campaign' => $campaigns['story'][0] ?? null ) );
	get_template_part( 'template-parts/home/community', null, array( 'settings' => $settings, 'reviews' => luxe_editorial_reviews() ) );
	?>

</main>
