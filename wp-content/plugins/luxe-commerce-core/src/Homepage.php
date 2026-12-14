<?php
namespace LuxeCommerce;

defined( 'ABSPATH' ) || exit;

final class Homepage {
	public const OPTION = 'luxe_editorial_homepage';
	public const CAMPAIGN = 'luxe_campaign';

	public static function register(): void {
		register_post_type(
			self::CAMPAIGN,
			array(
				'labels' => array(
					'name'          => __( 'Campaigns', 'luxe-commerce-core' ),
					'singular_name' => __( 'Campaign', 'luxe-commerce-core' ),
					'add_new_item'  => __( 'Add campaign', 'luxe-commerce-core' ),
					'edit_item'     => __( 'Edit campaign', 'luxe-commerce-core' ),
				),
				'public'             => false,
				'show_ui'            => true,
				'show_in_menu'       => true,
				'menu_icon'          => 'dashicons-images-alt2',
				'supports'           => array( 'title', 'page-attributes' ),
				'capabilities'       => array_fill_keys(
					array( 'edit_post', 'read_post', 'delete_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts' ),
					'manage_options'
				),
				'map_meta_cap'       => false,
				'delete_with_user'   => false,
			)
		);
	}

	public static function placements(): array {
		return array(
			'hero'      => __( 'Hero slide', 'luxe-commerce-core' ),
			'feature'   => __( 'Featured collection banner', 'luxe-commerce-core' ),
			'editorial' => __( 'اسلایدر تصویری میان صفحه', 'luxe-commerce-core' ),
			'story'     => __( 'Brand story', 'luxe-commerce-core' ),
			'seasonal'  => __( 'Seasonal campaign', 'luxe-commerce-core' ),
		);
	}

	public static function settings(): array {
		$defaults = array(
			'enabled' => false, 'categories' => array(), 'highlights' => array(), 'social_images' => array(),
			'social_url' => '', 'newsletter_url' => '', 'newsletter_text' => '',
		);
		$stored = get_option( self::OPTION, array() );
		return is_array( $stored ) ? array_replace( $defaults, array_intersect_key( $stored, $defaults ) ) : $defaults;
	}

	public static function sanitize_settings( $input ): array {
		if ( ! is_array( $input ) ) {
			return self::settings();
		}

		return array(
			'enabled'         => ! empty( $input['enabled'] ),
			'categories'      => self::ids( $input['categories'] ?? '', 8, static function ( int $id ): bool {
				return taxonomy_exists( 'product_cat' ) && (bool) term_exists( $id, 'product_cat' );
			} ),
			'highlights'      => self::ids( $input['highlights'] ?? '', 8, static function ( int $id ): bool {
				return 'product' === get_post_type( $id );
			} ),
			'social_images'   => self::ids( $input['social_images'] ?? '', 8, 'wp_attachment_is_image' ),
			'social_url'      => self::link( $input, 'social_url' ),
			'newsletter_url'  => self::link( $input, 'newsletter_url' ),
			'newsletter_text' => sanitize_textarea_field( self::text( $input, 'newsletter_text' ) ),
		);
	}

	public static function campaign( int $id ): array {
		$stored = get_post_meta( $id, '_luxe_campaign', true );

		return array_replace(
			array(
				'placement' => 'hero', 'kicker' => '', 'description' => '', 'cta_label' => '', 'cta_url' => '',
				'image_id' => 0, 'mobile_id' => 0, 'video_id' => 0, 'start' => '', 'end' => '',
				'featured_ids' => array(), 'collection' => 0,
			),
			is_array( $stored ) ? $stored : array()
		);
	}

	/**
	 * Save typed editorial data and canonical UTC schedule boundaries.
	 * Invalid intervals are deliberately ineligible until corrected by an editor.
	 */
	public static function save_campaign( int $id, array $input ): void {
		$placement = self::text( $input, 'placement' );
		$image_id  = self::media_id( $input['image_id'] ?? 0, 'image' );
		$mobile_id = self::media_id( $input['mobile_id'] ?? 0, 'image' );
		$video_id  = self::media_id( $input['video_id'] ?? self::campaign( $id )['video_id'], 'video' );
		$start     = sanitize_text_field( self::text( $input, 'start' ) );
		$end       = sanitize_text_field( self::text( $input, 'end' ) );
		$from      = self::to_timestamp( $start, 0 );
		$until     = self::to_timestamp( $end, PHP_INT_MAX );
		$valid     = null !== $from && null !== $until && $from < $until;

		if ( ! isset( self::placements()[ $placement ] ) ) {
			$placement = 'hero';
		}

		update_post_meta(
			$id,
			'_luxe_campaign',
			array(
				'placement'   => $placement,
				'kicker'      => sanitize_text_field( self::text( $input, 'kicker' ) ),
				'description' => sanitize_textarea_field( self::text( $input, 'description' ) ),
				'cta_label'   => sanitize_text_field( self::text( $input, 'cta_label' ) ),
				'cta_url'     => self::link( $input, 'cta_url' ),
				'image_id'    => $image_id,
				'mobile_id'   => $mobile_id,
				'video_id'    => $video_id,
				'featured_ids' => self::ids( $input['featured_ids'] ?? '', 8, static fn ( int $product ): bool => 'product' === get_post_type( $product ) ),
				'collection' => taxonomy_exists( 'product_tag' ) && term_exists( absint( self::text( $input, 'collection' ) ), 'product_tag' ) ? absint( self::text( $input, 'collection' ) ) : 0,
				'start'       => $start,
				'end'         => $end,
			)
		);

		update_post_meta( $id, '_luxe_placement', $placement );
		update_post_meta( $id, '_luxe_start', $valid ? $from : PHP_INT_MAX );
		update_post_meta( $id, '_luxe_end', $valid ? $until : 0 );
	}

	public static function active_campaigns(): array {
		$now = time();
		$campaigns = array();

		foreach ( array_keys( self::placements() ) as $placement ) {
			$ids = get_posts( array(
				'post_type'              => self::CAMPAIGN,
				'post_status'            => 'publish',
				'posts_per_page'         => in_array( $placement, array( 'hero', 'editorial' ), true ) ? 6 : 1,
				'orderby'                => array( 'menu_order' => 'ASC', 'date' => 'DESC', 'ID' => 'DESC' ),
				'update_post_term_cache' => false,
				'meta_query'             => array(
					array( 'key' => '_luxe_placement', 'value' => $placement ),
					array( 'key' => '_luxe_start', 'value' => $now, 'compare' => '<=', 'type' => 'UNSIGNED' ),
					array( 'key' => '_luxe_end', 'value' => $now, 'compare' => '>', 'type' => 'UNSIGNED' ),
				),
			) );

			$campaigns[ $placement ] = array_map(
				static function ( \WP_Post $post ): array {
					return array_merge( self::campaign( $post->ID ), array( 'id' => $post->ID, 'title' => get_the_title( $post ) ) );
				},
				$ids
			);
		}

		return $campaigns;
	}

	public static function to_timestamp( string $text, int $default ): ?int {
		if ( '' === $text ) {
			return $default;
		}
		$date = \DateTimeImmutable::createFromFormat( '!Y-m-d\TH:i', $text, wp_timezone() );

		return $date && $date->format( 'Y-m-d\TH:i' ) === $text ? $date->getTimestamp() : null;
	}

	private static function ids( $value, int $limit, callable $validate ): array {
		$parts = is_string( $value ) ? preg_split( '/[\s,،]+/u', trim( $value ), -1, PREG_SPLIT_NO_EMPTY ) : $value;
		if ( ! is_array( $parts ) ) {
			return array();
		}
		$ids = array();
		foreach ( array_slice( $parts, 0, 40 ) as $part ) {
			$id = is_scalar( $part ) && ctype_digit( (string) $part ) ? (int) $part : 0;
			if ( $id > 0 && ! isset( $ids[ $id ] ) && $validate( $id ) ) {
				$ids[ $id ] = $id;
				if ( count( $ids ) === $limit ) {
					break;
				}
			}
		}
		return array_values( $ids );
	}

	private static function media_id( $input, string $kind ): int {
		$id = is_scalar( $input ) && ctype_digit( (string) $input ) ? (int) $input : 0;
		if ( ! $id || 'attachment' !== get_post_type( $id ) ) {
			return 0;
		}

		if ( 'image' === $kind ) {
			return wp_attachment_is_image( $id ) ? $id : 0;
		}

		return in_array( get_post_mime_type( $id ), array( 'video/mp4', 'video/webm' ), true ) ? $id : 0;
	}

	private static function text( array $input, string $key ): string {
		return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? $input[ $key ] : '';
	}

	private static function link( array $input, string $key ): string {
		$value = self::text( $input, $key );

		return preg_match( '~^https?://~i', $value ) ? esc_url_raw( $value, array( 'http', 'https' ) ) : '';
	}
}
