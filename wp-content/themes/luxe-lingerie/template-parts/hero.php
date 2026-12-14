<?php
defined( 'ABSPATH' ) || exit;
$image_id = absint( $args['image_id'] ?? 0 );
$image    = $image_id ? wp_get_attachment_image( $image_id, 'large', false, array( 'loading' => 'eager', 'fetchpriority' => 'high' ) ) : '';
?>
<section class="luxe-hero<?php echo $image ? ' luxe-hero--media' : ''; ?>">
	<div class="luxe-hero__copy" data-luxe-motion="enter">
		<h1 class="luxe-display"><?php echo esc_html( $args['title'] ); ?></h1>
		<?php if ( ! empty( $args['description'] ) ) : ?>
			<div class="luxe-hero__description"><?php echo wp_kses_post( wpautop( $args['description'] ) ); ?></div>
		<?php endif; ?>
		<?php get_template_part( 'template-parts/action', null, $args['action'] ?? array() ); ?>
	</div>
	<?php if ( $image ) : ?>
		<div class="luxe-hero__media"><?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?></div>
	<?php endif; ?>
</section>
