<?php
namespace LuxeCommerce\Catalog;

use LuxeCommerce\Commerce\Money;

defined( 'ABSPATH' ) || exit;

final class Filters {
	public const ATTRIBUTES = array( 'size' => 'pa_size', 'color' => 'pa_color', 'cup' => 'pa_cup-size', 'fabric' => 'pa_fabric' );

	public static function register(): void {
		add_action( 'woocommerce_product_query', array( self::class, 'query' ) );
		add_filter( 'posts_where', array( self::class, 'where' ), 20, 2 );
	}

	public static function values(): array {
		$values = array();
		foreach ( self::ATTRIBUTES + array( 'category' => 'product_cat', 'collection' => 'product_tag' ) as $key => $taxonomy ) {
			$slug = sanitize_title( self::input( $key ) );
			if ( $slug && taxonomy_exists( $taxonomy ) ) {
				$term = get_term_by( 'slug', $slug, $taxonomy );
				if ( $term ) {
					$values[ $key ] = $term->slug;
				}
			}
		}
		foreach ( array( 'min', 'max' ) as $key ) {
			$amount = Money::ascii_digits( self::input( $key ) );
			if ( preg_match( '/\A[0-9]{1,12}\z/', $amount ) ) {
				$values[ $key ] = (int) $amount;
			}
		}
		if ( isset( $values['min'], $values['max'] ) && $values['min'] > $values['max'] ) {
			[ $values['max'], $values['min'] ] = array( $values['min'], $values['max'] );
		}
		$stock = self::input( 'stock' );
		if ( in_array( $stock, array( 'instock', 'onbackorder', 'outofstock' ), true ) ) {
			$values['stock'] = $stock;
		}
		if ( '1' === self::input( 'sale' ) ) {
			$values['sale'] = true;
		}
		return $values;
	}

	private static function input( string $name ): string {
		$key = 'luxe_' . $name;
		return isset( $_GET[ $key ] ) && is_string( $_GET[ $key ] ) ? substr( wp_unslash( $_GET[ $key ] ), 0, 200 ) : '';
	}

	public static function query( \WP_Query $query ): void {
		if ( ! $query->is_main_query() ) {
			return;
		}
		$values = self::values();
		$tax    = $query->get( 'tax_query', array() );
		foreach ( array( 'category' => 'product_cat', 'collection' => 'product_tag' ) as $key => $taxonomy ) {
			if ( isset( $values[ $key ] ) ) {
				$tax = array( 'relation' => 'AND', $tax, array( 'taxonomy' => $taxonomy, 'field' => 'slug', 'terms' => array( $values[ $key ] ) ) );
				unset( $values[ $key ] );
			}
		}
		$query->set( 'tax_query', $tax );
		$query->set( 'luxe_variant_filters', $values );
	}

	/** Scope this check to the native WooCommerce main query and reuse its price and stock lookup. */
	public static function where( string $where, \WP_Query $query ): string {
		$values = $query->get( 'luxe_variant_filters' );
		if ( ! $values ) {
			return $where;
		}

		global $wpdb;
		$parent = $wpdb->posts . '.ID';
		$lookup = $wpdb->prefix . 'wc_product_meta_lookup';
		$parent_terms = array();
		$child_terms  = array();
		foreach ( self::ATTRIBUTES as $key => $taxonomy ) {
			if ( ! isset( $values[ $key ] ) ) {
				continue;
			}
			$term = $wpdb->prepare(
				"EXISTS (SELECT 1 FROM {$wpdb->term_relationships} tr
				JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id=tr.term_taxonomy_id
				JOIN {$wpdb->terms} t ON t.term_id=tt.term_id
				WHERE tr.object_id={$parent} AND tt.taxonomy=%s AND t.slug=%s)",
				$taxonomy, $values[ $key ]
			);
			$parent_terms[] = $term;
			// An omitted or wildcard option can match only values assigned to its parent.
			$child_terms[]  = $wpdb->prepare(
				"NOT EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id=v.ID AND m.meta_key=%s AND m.meta_value NOT IN ('', %s))",
				'attribute_' . $taxonomy, $values[ $key ]
			);
			$child_terms[] = $term;
		}
		$limits = array( '1=1' );
		if ( isset( $values['min'] ) ) {
			$limits[] = $wpdb->prepare( 'price.max_price >= %d', $values['min'] );
		}
		if ( isset( $values['max'] ) ) {
			$limits[] = $wpdb->prepare( 'price.min_price <= %d', $values['max'] );
		}
		if ( isset( $values['stock'] ) ) {
			$limits[] = $wpdb->prepare( 'price.stock_status = %s', $values['stock'] );
		} elseif ( 'yes' === get_option( 'woocommerce_hide_out_of_stock_items' ) ) {
			$limits[] = "price.stock_status <> 'outofstock'";
		}
		if ( ! empty( $values['sale'] ) ) {
			$limits[] = 'price.onsale = 1';
		}
		$match   = implode( ' AND ', $limits );
		$simple  = implode( ' AND ', array_merge( array( $match ), $parent_terms ) );
		$variant = implode( ' AND ', array_merge( array( $match ), $child_terms ) );
		$variable_type = "EXISTS (SELECT 1 FROM {$wpdb->term_relationships} ptype
			JOIN {$wpdb->term_taxonomy} ptt ON ptt.term_taxonomy_id=ptype.term_taxonomy_id
			JOIN {$wpdb->terms} pt ON pt.term_id=ptt.term_id
			WHERE ptype.object_id={$parent} AND ptt.taxonomy='product_type' AND pt.slug='variable')";
		return $where . " AND (
			(NOT {$variable_type} AND EXISTS (SELECT 1 FROM {$lookup} price WHERE price.product_id={$parent} AND {$simple}))
			OR EXISTS (SELECT 1 FROM {$wpdb->posts} v JOIN {$lookup} price ON price.product_id=v.ID
				WHERE v.post_parent={$parent} AND v.post_type='product_variation' AND v.post_status='publish' AND {$variant})
		)";
	}
}
