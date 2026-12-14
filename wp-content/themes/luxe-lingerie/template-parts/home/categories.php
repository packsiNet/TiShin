<?php
defined( 'ABSPATH' ) || exit;

if ( empty( $args['categories'] ) ) {
	return;
}
?>
<nav id="luxe-categories" class="luxe-container luxe-collection-nav" aria-label="<?php esc_attr_e( 'دسته‌های فروشگاه', 'luxe-lingerie' ); ?>">
	<?php foreach ( $args['categories'] as $category ) : ?>
		<a class="luxe-collection-nav__link" href="<?php echo esc_url( $category['url'] ); ?>">
			<?php if ( $category['image_id'] ) : ?>
				<?php echo wp_get_attachment_image( $category['image_id'], 'thumbnail', false, array( 'alt' => '', 'sizes' => '46px' ) ); ?>
			<?php endif; ?>
			<span><?php echo esc_html( $category['name'] ); ?></span>
		</a>
	<?php endforeach; ?>
</nav>
