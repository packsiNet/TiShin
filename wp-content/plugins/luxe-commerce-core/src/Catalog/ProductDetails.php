<?php
namespace LuxeCommerce\Catalog;

use LuxeCommerce\Commerce\Money;

defined( 'ABSPATH' ) || exit;

final class ProductDetails {
	private const TERM_META = '_luxe_size_chart';

	public static function labels(): array {
		return array(
			'fabric' => __( 'جنس پارچه', 'luxe-commerce-core' ),
			'care' => __( 'روش نگهداری', 'luxe-commerce-core' ),
			'shipping' => __( 'اطلاعات ارسال', 'luxe-commerce-core' ),
			'returns' => __( 'شرایط بازگشت', 'luxe-commerce-core' ),
			'size_chart' => __( 'راهنمای اندازه', 'luxe-commerce-core' ),
			'video' => __( 'شناسه ویدیوی محصول در کتابخانه رسانه', 'luxe-commerce-core' ),
		);
	}

	public static function register(): void {
		add_action( 'woocommerce_product_options_general_product_data', static function (): void {
			foreach ( self::labels() as $key => $label ) {
				$attributes = array( 'id' => '_luxe_' . $key, 'label' => $label );
				if ( 'video' === $key ) {
					woocommerce_wp_text_input( $attributes + array( 'type' => 'number' ) );
				} else {
					woocommerce_wp_textarea_input( $attributes + ( 'size_chart' === $key ? array( 'description' => self::chart_help() ) : array() ) );
				}
			}
		} );

		add_action( 'woocommerce_admin_process_product_object', static function ( \WC_Product $product ): void {
			foreach ( self::labels() as $key => $label ) {
				$field = '_luxe_' . $key;
				if ( isset( $_POST[ $field ] ) && is_string( $_POST[ $field ] ) ) {
					$value = sanitize_textarea_field( wp_unslash( $_POST[ $field ] ) );
					$product->update_meta_data( $field, 'video' === $key ? absint( $value ) : $value );
				}
			}
		} );

		foreach ( array( 'product_cat', 'product_brand' ) as $taxonomy ) {
			add_action( $taxonomy . '_edit_form_fields', array( self::class, 'term_edit' ) );
			add_action( 'edited_' . $taxonomy, array( self::class, 'term_save' ) );
		}
		add_filter( 'woocommerce_product_tabs', array( self::class, 'tabs' ) );
	}

	public static function term_edit( \WP_Term $term ): void {
		?>
		<tr class="form-field">
			<th scope="row"><label for="luxe-size-chart"><?php esc_html_e( 'راهنمای اندازه', 'luxe-commerce-core' ); ?></label></th>
			<td>
				<?php wp_nonce_field( 'luxe_chart', 'luxe_chart_nonce' ); ?>
				<textarea id="luxe-size-chart" name="luxe_size_chart" rows="4"><?php echo esc_textarea( get_term_meta( $term->term_id, self::TERM_META, true ) ); ?></textarea>
				<p class="description"><?php echo esc_html( self::chart_help() ); ?></p>
			</td>
		</tr>
		<?php
	}

	public static function term_save( int $id ): void {
		if ( current_user_can( 'edit_term', $id ) && isset( $_POST['luxe_chart_nonce'], $_POST['luxe_size_chart'] ) && is_string( $_POST['luxe_chart_nonce'] ) && is_string( $_POST['luxe_size_chart'] )
			&& wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['luxe_chart_nonce'] ) ), 'luxe_chart' ) ) {
			update_term_meta( $id, self::TERM_META, sanitize_textarea_field( wp_unslash( $_POST['luxe_size_chart'] ) ) );
		}
	}

	public static function chart_help(): string {
		return __( 'هر سطر: اندازه، حداقل و حداکثر دور سینه (سانتی‌متر). جداکننده کامای انگلیسی. مثال: M,88,95', 'luxe-commerce-core' );
	}

	public static function parse_chart( string $value ): array {
		$rows = array();
		foreach ( array_slice( explode( "\n", $value ), 0, 60 ) as $line ) {
			$cols = array_map( 'trim', explode( ',', Money::ascii_digits( $line ) ) );
			if ( 3 !== count( $cols ) || '' === $cols[0] || ! is_numeric( $cols[1] ) || ! is_numeric( $cols[2] ) ) {
				continue;
			}
			$from = (float) $cols[1];
			$to   = (float) $cols[2];
			if ( $from > 0 && $to >= $from && $to <= 300 ) {
				$rows[] = array( 'size' => $cols[0], 'min' => $from, 'max' => $to );
			}
		}
		return $rows;
	}

	public static function chart( \WC_Product $product ): array {
		$rows = self::parse_chart( (string) $product->get_meta( self::TERM_META ) );
		if ( $rows ) {
			return $rows;
		}
		foreach ( array( 'product_cat', 'product_brand' ) as $taxonomy ) {
			$terms = get_the_terms( $product->get_id(), $taxonomy );
			if ( ! is_array( $terms ) ) {
				continue;
			}
			usort( $terms, static fn ( \WP_Term $a, \WP_Term $b ) => count( get_ancestors( $b->term_id, $taxonomy ) ) <=> count( get_ancestors( $a->term_id, $taxonomy ) ) ?: $a->term_id <=> $b->term_id );
			foreach ( $terms as $term ) {
				foreach ( array_merge( array( $term->term_id ), get_ancestors( $term->term_id, $taxonomy ) ) as $id ) {
					$rows = self::parse_chart( (string) get_term_meta( $id, self::TERM_META, true ) );
					if ( $rows ) {
						return $rows;
					}
				}
			}
		}
		return array();
	}

	public static function tabs( array $tabs ): array {
		global $product;
		if ( ! $product instanceof \WC_Product ) {
			return $tabs;
		}
		foreach ( array_intersect_key( self::labels(), array_flip( array( 'fabric', 'care', 'shipping', 'returns' ) ) ) as $key => $label ) {
			$copy = (string) $product->get_meta( '_luxe_' . $key );
			if ( '' !== $copy ) {
				$tabs[ 'luxe_' . $key ] = array(
					'title' => $label, 'priority' => 35,
					'callback' => static function () use ( $copy ): void {
						echo wp_kses_post( wpautop( esc_html( $copy ) ) );
					},
				);
			}
		}
		$id = (int) $product->get_meta( '_luxe_video' );
		if ( in_array( get_post_mime_type( $id ), array( 'video/mp4', 'video/webm' ), true ) && ( $url = wp_get_attachment_url( $id ) ) ) {
			$tabs['luxe_video'] = array(
				'title' => __( 'ویدیوی محصول', 'luxe-commerce-core' ), 'priority' => 38,
				'callback' => static function () use ( $url, $product ): void {
					printf( '<video controls muted playsinline preload="none" poster="%s" src="%s" style="max-width:100%%"></video>',
						esc_url( (string) wp_get_attachment_image_url( $product->get_image_id(), 'large' ) ), esc_url( $url ) );
				},
			);
		}
		return $tabs;
	}
}
