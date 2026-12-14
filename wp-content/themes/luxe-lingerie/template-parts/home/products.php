<?php
defined( 'ABSPATH' ) || exit;

if ( empty( $args['products'] ) ) {
	return;
}
$heading_id = 'luxe-' . $args['id'] . '-heading';
?>
<section id="<?php echo esc_attr( 'luxe-' . $args['id'] ); ?>" class="luxe-container luxe-home-section luxe-products-section" aria-labelledby="<?php echo esc_attr( $heading_id ); ?>">
	<header class="luxe-home-heading">
		<h2 id="<?php echo esc_attr( $heading_id ); ?>"><?php echo esc_html( $args['title'] ); ?></h2>
		<?php if ( ! empty( $args['url'] ) ) : ?>
			<a class="luxe-text-link" href="<?php echo esc_url( $args['url'] ); ?>"><?php esc_html_e( 'مشاهدهٔ همه محصولات', 'luxe-lingerie' ); ?><?php get_template_part( 'template-parts/icon', null, array( 'name' => 'arrow' ) ); ?></a>
		<?php endif; ?>
	</header>
	<div class="luxe-product-grid" data-home-stagger>
		<?php foreach ( $args['products'] as $product ) : ?>
			<?php
			$price   = $product->get_price_html();
			$url     = $product->get_permalink();
			$name    = $product->get_name();
			?>
			<article class="luxe-product-card">
				<div class="luxe-product-card__media">
					<a class="luxe-product-card__image-link" href="<?php echo esc_url( $url ); ?>" aria-label="<?php echo esc_attr( $name ); ?>">
						<?php echo $product->get_image( 'woocommerce_single', array( 'loading' => 'lazy', 'alt' => '', 'sizes' => '(max-width: 767px) 46vw, 25vw' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce image. ?>
					</a>
					<?php if ( $product->is_on_sale() ) : ?><span class="luxe-product-card__badge"><?php esc_html_e( 'Sale', 'luxe-lingerie' ); ?></span><?php endif; ?>
					<button type="button" class="luxe-icon-button luxe-card-save" hidden aria-pressed="false" data-luxe-save="<?php echo esc_attr( (string) $product->get_id() ); ?>" aria-label="<?php echo esc_attr( sprintf( __( 'علاقه‌مندی: %s', 'luxe-lingerie' ), $name ) ); ?>">
						<?php get_template_part( 'template-parts/icon', null, array( 'name' => 'heart' ) ); ?>
					</button>
				</div>
				<div class="luxe-product-card__details">
					<h3><a href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $name ); ?></a></h3>
					<?php if ( $price ) : ?><div class="luxe-product-card__price"><?php echo wp_kses_post( $price ); ?></div><?php endif; ?>
					<?php get_template_part( 'template-parts/shop/product-options', null, array( 'product' => $product ) ); ?>
					<a class="luxe-product-card__action" href="<?php echo esc_url( $url ); ?>"><?php echo esc_html( $product->is_type( 'variable' ) ? __( 'انتخاب رنگ و سایز', 'luxe-lingerie' ) : __( 'مشاهده محصول', 'luxe-lingerie' ) ); ?><?php get_template_part( 'template-parts/icon', null, array( 'name' => 'arrow' ) ); ?></a>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
</section>
