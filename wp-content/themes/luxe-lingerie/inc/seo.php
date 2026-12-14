<?php
defined( 'ABSPATH' ) || exit;

/** Keep utility pages out of the index even when a dedicated SEO plugin owns their head tags. */
function luxe_seo_private(): bool {
	return function_exists( 'is_account_page' ) && ( is_account_page() || is_cart() || is_checkout() );
}

function luxe_seo_is_faceted(): bool {
	if ( ! function_exists( 'is_shop' ) || ! ( is_shop() || is_product_taxonomy() ) ) {
		return false;
	}
	foreach ( array_keys( $_GET ) as $key ) {
		if ( preg_match( '/\A(?:luxe_|filter_|query_type_)/', (string) $key ) || in_array( $key, array( 'min_price', 'max_price', 'rating_filter', 'orderby' ), true ) ) {
			return true;
		}
	}
	return false;
}

add_filter( 'wp_robots', static function ( array $robots ): array {
	if ( luxe_seo_private() || luxe_seo_is_faceted() || is_search() ) {
		unset( $robots['index'] );
		$robots['noindex'] = true;
	}
	return $robots;
} );

add_filter( 'wp_sitemaps_posts_query_args', static function ( array $args, string $type ): array {
	if ( 'page' === $type && function_exists( 'wc_get_page_id' ) ) {
		$args['post__not_in'] = array_merge( $args['post__not_in'] ?? array(), array_filter( array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount' ) ), static fn ( int $id ): bool => $id > 0 ) );
	}
	$args['has_password'] = false;
	return $args;
}, 10, 2 );

function luxe_seo_archive_url(): string {
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		$link = luxe_lingerie_shop_url();
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$link = get_term_link( get_queried_object() );
	} elseif ( is_post_type_archive() ) {
		$link = get_post_type_archive_link( get_queried_object()->name );
	} elseif ( is_home() ) {
		$link = get_option( 'page_for_posts' ) ? get_permalink( (int) get_option( 'page_for_posts' ) ) : home_url( '/' );
	} else {
		return '';
	}
	if ( ! is_string( $link ) ) {
		return '';
	}

	$page = max( 1, (int) get_query_var( 'paged' ) );
	if ( $page > 1 && ! luxe_seo_is_faceted() ) {
		global $wp_rewrite;
		if ( $wp_rewrite->using_permalinks() && ! str_contains( $link, '?' ) ) {
			return trailingslashit( $link ) . user_trailingslashit( $wp_rewrite->pagination_base . '/' . $page, 'paged' );
		}
		$link = add_query_arg( 'paged', $page, $link );
	}
	return $link;
}

function luxe_seo_text( string $value ): string {
	$text = html_entity_decode( wp_strip_all_tags( strip_shortcodes( $value ), true ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	return wp_html_excerpt( trim( preg_replace( '/\s+/u', ' ', $text ) ?? '' ), 158, '…' );
}

add_action( 'wp', static function (): void {
	if ( function_exists( 'is_shop' ) && is_shop() && ! defined( 'WPSEO_VERSION' ) && ! defined( 'RANK_MATH_VERSION' ) && ! defined( 'AIOSEO_VERSION' ) ) {
		remove_action( 'wp_head', 'rel_canonical' );
	}
} );

add_action( 'wp_head', static function (): void {
	$enabled = ! defined( 'WPSEO_VERSION' ) && ! defined( 'RANK_MATH_VERSION' ) && ! defined( 'AIOSEO_VERSION' );
	if ( ! apply_filters( 'luxe_seo_emit_meta', $enabled ) || is_404() || is_search() || is_feed() || is_preview() || luxe_seo_private() ) {
		return;
	}
	$shop_archive = function_exists( 'is_shop' ) && is_shop();
	$singular = is_singular() && ! $shop_archive;
	$url = $singular ? (string) wp_get_canonical_url() : luxe_seo_archive_url();
	if ( ! $url ) {
		return;
	}
	$description = '';
	$image = 0;
	$type = 'website';
	if ( $singular && ! post_password_required() && ! get_post_field( 'post_password', get_queried_object_id() ) ) {
		$post = get_queried_object();
		$description = $post->post_excerpt ?: $post->post_content;
		$image = get_post_thumbnail_id( $post );
		if ( 'post' === $post->post_type ) {
			$type = 'article';
		}
	} elseif ( is_tax() || is_category() || is_tag() ) {
		$term = get_queried_object();
		$description = $term->description;
		$image = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	} elseif ( is_home() || is_front_page() || $shop_archive ) {
		$shop = $shop_archive ? get_post( wc_get_page_id( 'shop' ) ) : null;
		$description = $shop ? $shop->post_excerpt : '';
	}
	if ( ! $description && ( is_front_page() || is_home() || $shop_archive ) ) {
		$description = get_bloginfo( 'description' );
	}
	$description = luxe_seo_text( $description );
	$image_url = $image ? wp_get_attachment_image_url( $image, 'large' ) : false;

	if ( ! $singular ) {
		printf( "<link rel=\"canonical\" href=\"%s\">\n", esc_url( $url ) );
	}
	if ( $description ) {
		printf( "<meta name=\"description\" content=\"%s\">\n", esc_attr( $description ) );
	}
	$properties = array(
		'og:title' => wp_get_document_title(), 'og:site_name' => luxe_lingerie_brand()['name'],
		'og:type' => $type, 'og:url' => $url, 'og:locale' => get_locale(),
		'og:description' => $description, 'og:image' => $image_url,
		'og:image:alt' => $image_url ? get_post_meta( $image, '_wp_attachment_image_alt', true ) : '',
	);
	foreach ( array_filter( $properties ) as $name => $value ) {
		printf( "<meta property=\"%s\" content=\"%s\">\n", esc_attr( $name ), esc_attr( $value ) );
	}
}, 5 );

add_action( 'template_redirect', static function (): void {
	if ( luxe_seo_private() || luxe_seo_is_faceted() || is_search() || ( is_singular() && get_post_field( 'post_password', get_queried_object_id() ) ) ) {
		header( 'X-Robots-Tag: noindex' );
	}
} );

add_action( 'init', static function (): void {
	register_block_pattern( 'luxe-lingerie/faq', array(
		'title' => __( 'پرسش‌های متداول فروشگاه', 'luxe-lingerie' ),
		'categories' => array( 'text' ),
		'content' => '<!-- wp:heading --><h2 class="wp-block-heading">پرسش‌های متداول</h2><!-- /wp:heading -->'
			. '<!-- wp:details --><details class="wp-block-details"><summary>اندازه مناسب را چگونه انتخاب کنم؟</summary>'
			. '<!-- wp:paragraph --><p>در صفحه محصول، راهنمای اندازه را بررسی کنید.</p><!-- /wp:paragraph --></details><!-- /wp:details -->',
	) );
} );
