<?php
use LuxeCommerce\Catalog\Filters;

defined( 'ABSPATH' ) || exit;

$values = Filters::values();
$shop   = luxe_lingerie_shop_url() ?: home_url( '/' );
$base   = ( is_product_taxonomy() && get_queried_object() instanceof WP_Term ) ? get_term_link( get_queried_object() ) : $shop;
$base   = is_wp_error( $base ) ? $shop : $base;
$uri    = wp_parse_url( $base );
parse_str( $uri['query'] ?? '', $base_query );
if ( is_search() ) {
	$base_query['s'] = get_search_query( false );
	$base_query['post_type'] = 'product';
}
$clean = add_query_arg( $base_query, strtok( $base, '?' ) );
$labels = array(
	'category' => __( 'دسته‌بندی', 'luxe-lingerie' ), 'size' => __( 'اندازه', 'luxe-lingerie' ),
	'color' => __( 'رنگ', 'luxe-lingerie' ), 'cup' => __( 'اندازه کاپ', 'luxe-lingerie' ),
	'fabric' => __( 'جنس پارچه', 'luxe-lingerie' ), 'collection' => __( 'مجموعه', 'luxe-lingerie' ),
);
$term = get_queried_object();
if ( $term instanceof WP_Term && 'product_cat' === $term->taxonomy ) {
	$hero_id = (int) get_term_meta( $term->term_id, 'thumbnail_id', true );
	if ( $hero_id ) {
		echo '<div class="luxe-category-heading">';
		echo wp_get_attachment_image( $hero_id, 'large', false, array( 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '</div>';
	}
}
?>
<details class="luxe-filter-panel" <?php echo $values ? 'open' : ''; ?>>
	<summary><?php esc_html_e( 'فیلتر محصولات', 'luxe-lingerie' ); ?><?php if ( $values ) : ?> <span>(<?php echo esc_html( number_format_i18n( count( $values ) ) ); ?>)</span><?php endif; ?></summary>
	<form class="luxe-filters" method="get" action="<?php echo esc_url( strtok( $base, '?' ) ); ?>">
		<?php foreach ( $base_query as $name => $value ) : ?>
			<?php if ( is_scalar( $value ) ) : ?><input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( (string) $value ); ?>"><?php endif; ?>
		<?php endforeach; ?>
		<?php if ( isset( $_GET['orderby'] ) && is_string( $_GET['orderby'] ) ) : ?><input type="hidden" name="orderby" value="<?php echo esc_attr( sanitize_text_field( wp_unslash( $_GET['orderby'] ) ) ); ?>"><?php endif; ?>
		<?php foreach ( Filters::ATTRIBUTES + array( 'category' => 'product_cat', 'collection' => 'product_tag' ) as $key => $taxonomy ) : ?>
			<?php
			if ( ! taxonomy_exists( $taxonomy ) || ( 'category' === $key && is_product_category() ) ) {
				continue;
			}
			$terms = get_terms( array( 'taxonomy' => $taxonomy, 'hide_empty' => true, 'number' => 100 ) );
			if ( ! is_array( $terms ) || ! $terms ) {
				continue;
			}
			?>
			<label><?php echo esc_html( $labels[ $key ] ); ?>
				<select name="<?php echo esc_attr( 'luxe_' . $key ); ?>">
					<option value=""><?php esc_html_e( 'همه', 'luxe-lingerie' ); ?></option>
					<?php foreach ( $terms as $option ) : ?>
						<option value="<?php echo esc_attr( $option->slug ); ?>" <?php selected( $values[ $key ] ?? '', $option->slug ); ?>><?php echo esc_html( $option->name ); ?></option>
					<?php endforeach; ?>
				</select>
			</label>
		<?php endforeach; ?>
		<label><?php esc_html_e( 'کمترین قیمت', 'luxe-lingerie' ); ?><input type="text" inputmode="numeric" name="luxe_min" value="<?php echo esc_attr( $values['min'] ?? '' ); ?>"></label>
		<label><?php esc_html_e( 'بیشترین قیمت', 'luxe-lingerie' ); ?><input type="text" inputmode="numeric" name="luxe_max" value="<?php echo esc_attr( $values['max'] ?? '' ); ?>"></label>
		<label><?php esc_html_e( 'موجودی', 'luxe-lingerie' ); ?>
			<select name="luxe_stock">
				<option value=""><?php esc_html_e( 'همه', 'luxe-lingerie' ); ?></option>
				<?php foreach ( array( 'instock' => __( 'موجود', 'luxe-lingerie' ), 'onbackorder' => __( 'قابل پیش‌سفارش', 'luxe-lingerie' ), 'outofstock' => __( 'ناموجود', 'luxe-lingerie' ) ) as $key => $name ) : ?>
					<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $values['stock'] ?? '', $key ); ?>><?php echo esc_html( $name ); ?></option>
				<?php endforeach; ?>
			</select>
		</label>
		<label class="luxe-filter-sale"><input type="checkbox" name="luxe_sale" value="1" <?php checked( ! empty( $values['sale'] ) ); ?>> <?php esc_html_e( 'فقط تخفیف‌دار', 'luxe-lingerie' ); ?></label>
		<div class="luxe-filter-actions">
			<button type="submit" class="luxe-button"><?php esc_html_e( 'اعمال فیلتر', 'luxe-lingerie' ); ?></button>
			<?php if ( $values ) : ?><a href="<?php echo esc_url( $clean ); ?>"><?php esc_html_e( 'پاک کردن فیلترها', 'luxe-lingerie' ); ?></a><?php endif; ?>
		</div>
	</form>
</details>
