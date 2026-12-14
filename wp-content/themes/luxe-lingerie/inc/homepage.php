<?php
use LuxeCommerce\Homepage;

defined( 'ABSPATH' ) || exit;

function luxe_editorial_enabled(): bool {
	return is_front_page() && ! is_paged() && ! post_password_required( get_queried_object_id() ?: null )
		&& class_exists( Homepage::class ) && ! empty( Homepage::settings()['enabled'] );
}

function luxe_editorial_categories(): array {
	static $categories = null;
	if ( null !== $categories ) {
		return $categories;
	}

	$categories = array();
	if ( ! luxe_editorial_enabled() || ! taxonomy_exists( 'product_cat' ) ) {
		return $categories;
	}

	$ids = Homepage::settings()['categories'];
	$args = array( 'taxonomy' => 'product_cat', 'number' => 8 );
	if ( $ids ) {
		$args += array( 'include' => $ids, 'orderby' => 'include', 'hide_empty' => false );
	} else {
		$args += array( 'parent' => 0, 'orderby' => 'count', 'order' => 'DESC' );
	}
	$terms = get_terms( $args );

	foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
		$url = get_term_link( $term );
		if ( ! is_wp_error( $url ) ) {
			$categories[] = array(
				'name' => $term->name,
				'url' => $url,
				'image_id' => (int) get_term_meta( $term->term_id, 'thumbnail_id', true ),
			);
		}
	}

	return $categories;
}

function luxe_editorial_products( string $collection, array $selected = array(), int $tag = 0, int $limit = 4 ): array {
	if ( ! function_exists( 'wc_get_products' ) ) {
		return array();
	}

	$args = array( 'status' => 'publish', 'limit' => $limit, 'visibility' => 'catalog', 'orderby' => 'date', 'order' => 'DESC' );

	if ( 'highlights' === $collection ) {
		if ( $selected ) {
			$args['include'] = $selected;
		} elseif ( $tag ) {
			$args['product_tag_id'] = array( $tag );
		} else {
			$args['featured'] = true;
		}
		if ( $selected ) {
			$args['limit'] = count( $selected );
			$args['orderby'] = 'post__in';
		}
	}

	if ( 'bestsellers' === $collection ) {
		$by_sales = static function ( array $query ): array {
			// Follow WooCommerce's native bestseller ordering and require at least one sale.
			$query['meta_key'] = 'total_sales';
			$query['orderby'] = array( 'meta_value_num' => 'DESC', 'date' => 'DESC' );
			$query['meta_query'][] = array(
				'key' => 'total_sales', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC',
			);
			return $query;
		};

		add_filter( 'woocommerce_product_data_store_cpt_get_products_query', $by_sales );
		try {
			$products = wc_get_products( $args );
		} finally {
			remove_filter( 'woocommerce_product_data_store_cpt_get_products_query', $by_sales );
		}
	} else {
		$products = wc_get_products( $args );
	}

	return array_values( array_filter( $products, static function ( WC_Product $product ) use ( $collection ): bool {
		return $product->is_visible() && ! get_post_field( 'post_password', $product->get_id() ) && ( 'bestsellers' !== $collection || $product->get_total_sales() > 0 );
	} ) );
}

/** Read the same WooCommerce color and size attributes used on product pages. */
function luxe_home_product_options( WC_Product $product ): array {
	$options = array( 'color' => array(), 'size' => array() );
	$aliases = array(
		'color' => array_map( 'sanitize_title', array( 'pa_color', 'color', 'colour', 'رنگ', 'رنگ‌بندی' ) ),
		'size'  => array_map( 'sanitize_title', array( 'pa_size', 'size', 'سایز', 'اندازه' ) ),
	);
	$palette = array(
		'ivory' => '#e4d6bc', 'beige' => '#d2b79d', 'champagne' => '#dac2a5', 'wine' => '#681f36',
		'burgundy' => '#681f36', 'rose' => '#bd8390', 'blush' => '#dcb2b1', 'plum' => '#583246',
		'black' => '#252124', 'mocha' => '#866554', 'sage' => '#8a977d', 'cream' => '#ede3cb',
	);
	foreach ( $product->get_attributes() as $attribute ) {
		foreach ( $aliases as $kind => $names ) {
			if ( ! in_array( sanitize_title( $attribute->get_name() ), $names, true ) || $options[ $kind ] ) {
				continue;
			}
			$variation_attribute = wc_variation_attribute_name( $attribute->get_name() );
			if ( $attribute->is_taxonomy() ) {
				foreach ( $attribute->get_terms() ?: array() as $term ) {
					$hex = sanitize_hex_color( get_term_meta( $term->term_id, '_luxe_color_hex', true ) );
					$options[ $kind ][] = array( 'name' => $term->name, 'attribute' => $variation_attribute, 'value' => $term->slug, 'hex' => 'color' === $kind ? ( $hex ?: ( $palette[ $term->slug ] ?? '' ) ) : '' );
				}
			} else {
				foreach ( $attribute->get_options() as $name ) {
					$options[ $kind ][] = array( 'name' => $name, 'attribute' => $variation_attribute, 'value' => $name, 'hex' => 'color' === $kind ? ( $palette[ sanitize_title( $name ) ] ?? '' ) : '' );
				}
			}
		}
	}
	return $options;
}

function luxe_editorial_reviews(): array {
	if ( ! function_exists( 'wc_get_product' ) || 'yes' !== get_option( 'woocommerce_enable_reviews', 'yes' ) ) {
		return array();
	}

	$reviews = array();
	foreach ( get_comments( array(
		'number'      => 6,
		'status'      => 'approve',
		'type'        => 'review',
		'post_type'   => 'product',
		'post_status' => 'publish',
		'meta_query'  => array(
			array( 'key' => 'rating', 'value' => array( 1, 5 ), 'compare' => 'BETWEEN', 'type' => 'NUMERIC' ),
		),
	) ) as $review ) {
		$product = wc_get_product( $review->comment_post_ID );
		$quote   = trim( wp_strip_all_tags( $review->comment_content ) );
		if ( ! $product || ! $product->is_visible() || '' === $quote ) {
			continue;
		}

		$reviews[] = array(
			'text' => wp_html_excerpt( $quote, 170, '…' ),
			'name' => get_comment_author( $review ),
			'product' => $product->get_name(),
			'url' => $product->get_permalink() . '#reviews',
			'rating' => (int) get_comment_meta( $review->comment_ID, 'rating', true ),
		);
		if ( count( $reviews ) === 3 ) {
			break;
		}
	}
	return $reviews;
}

function luxe_editorial_assets(): void {
	if ( ! luxe_editorial_enabled() ) {
		return;
	}
	$version = wp_get_theme( 'luxe-lingerie' )->get( 'Version' );
	$defer   = array( 'strategy' => 'defer', 'in_footer' => true );
	wp_enqueue_style( 'luxe-editorial', get_theme_file_uri( 'assets/css/homepage.css' ), array( 'luxe-lingerie-storefront' ), $version );
	wp_enqueue_script( 'luxe-gsap', get_theme_file_uri( 'assets/vendor/gsap.min.js' ), array(), '3.15.1', $defer );
	wp_enqueue_script( 'luxe-scroll-trigger', get_theme_file_uri( 'assets/vendor/ScrollTrigger.min.js' ), array( 'luxe-gsap' ), '3.15.1', $defer );
	wp_enqueue_script( 'luxe-editorial', get_theme_file_uri( 'assets/js/homepage.js' ), array( 'luxe-scroll-trigger' ), $version, $defer );
}
add_action( 'wp_enqueue_scripts', 'luxe_editorial_assets', 30 );

add_filter( 'body_class', static function ( array $classes ): array {
	if ( luxe_editorial_enabled() ) {
		$classes[] = 'luxe-editorial-page';
	}
	return $classes;
} );
