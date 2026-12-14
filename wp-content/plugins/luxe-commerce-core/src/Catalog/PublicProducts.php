<?php
namespace LuxeCommerce\Catalog;

defined( 'ABSPATH' ) || exit;

final class PublicProducts {
	public static function register(): void {
		add_action( 'rest_api_init', static function (): void {
			register_rest_route( 'luxe/v1', '/products', array(
				'methods' => \WP_REST_Server::READABLE, 'permission_callback' => '__return_true',
				'callback' => array( self::class, 'items' ),
			) );
			register_rest_route( 'luxe/v1', '/products/(?P<id>[0-9]+)', array(
				'methods' => \WP_REST_Server::READABLE, 'permission_callback' => '__return_true',
				'callback' => array( self::class, 'detail' ),
			) );
		} );
	}

	public static function items( \WP_REST_Request $request ): \WP_REST_Response {
		$query = $request->get_param( 'q' );
		$raw_ids = $request->get_param( 'ids' );
		$items = array();
		if ( ! function_exists( 'wc_get_product' ) ) {
			return rest_ensure_response( $items );
		}
		if ( is_string( $raw_ids ) && preg_match( '/\A[0-9,]{1,128}\z/', $raw_ids ) ) {
			$ids = array_slice( array_unique( array_map( 'absint', explode( ',', $raw_ids ) ) ), 0, 12 );
		} elseif ( is_string( $query ) && mb_strlen( trim( $query ) ) >= 2 ) {
			$terms = array( 'exclude-from-search' );
			if ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
				$terms[] = 'outofstock';
			}
			$ids = get_posts( array(
				'post_type' => 'product', 'post_status' => 'publish', 'has_password' => false, 's' => mb_substr( sanitize_text_field( $query ), 0, 70 ),
				'posts_per_page' => 6, 'fields' => 'ids', 'update_post_meta_cache' => false,
				'tax_query' => array( array( 'taxonomy' => 'product_visibility', 'field' => 'slug', 'terms' => $terms, 'operator' => 'NOT IN' ) ),
			) );
		} else {
			$ids = array();
		}
		foreach ( $ids as $id ) {
			$product = self::visible( (int) $id, ! is_string( $raw_ids ) );
			if ( $product ) {
				$items[] = self::data( $product );
			}
		}
		return rest_ensure_response( $items );
	}

	public static function detail( \WP_REST_Request $request ) {
		$product = function_exists( 'wc_get_product' ) ? self::visible( (int) $request['id'] ) : null;
		if ( ! $product ) {
			return new \WP_Error( 'luxe_product_missing', __( 'محصول پیدا نشد.', 'luxe-commerce-core' ), array( 'status' => 404 ) );
		}

		$result = self::data( $product );
		$result['description'] = wp_html_excerpt( wp_strip_all_tags( $product->get_short_description() ?: $product->get_description() ), 280, '…' );
		// The standard WooCommerce form keeps validation, stock and price on the native path.
		global $post;
		$previous_post    = $post;
		$previous_product = $GLOBALS['product'] ?? null;
		$post = get_post( $product->get_id() );
		$GLOBALS['product'] = $product;
		ob_start();
		try {
			woocommerce_template_single_add_to_cart();
			$result['form'] = ob_get_contents();
		} finally {
			ob_end_clean();
			$post = $previous_post;
			$GLOBALS['product'] = $previous_product;
		}
		return rest_ensure_response( $result );
	}

	private static function visible( int $id, bool $search = false ): ?\WC_Product {
		$product = wc_get_product( $id );
		if ( ! $product || $product->is_type( 'variation' ) || 'publish' !== $product->get_status() || '' !== (string) get_post_field( 'post_password', $id ) ) {
			return null;
		}
		if ( ! in_array( $product->get_catalog_visibility(), array( 'visible', $search ? 'search' : 'catalog' ), true ) ) {
			return null;
		}
		return 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) && ! $product->is_in_stock() ? null : $product;
	}

	private static function data( \WC_Product $product ): array {
		return array(
			'id' => $product->get_id(), 'title' => $product->get_name(), 'url' => $product->get_permalink(),
			'image' => wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_thumbnail' ) ?: '',
			'price' => html_entity_decode( wp_strip_all_tags( $product->get_price_html() ), ENT_QUOTES, 'UTF-8' ),
		);
	}
}
