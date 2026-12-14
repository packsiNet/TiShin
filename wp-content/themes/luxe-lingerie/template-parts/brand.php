<?php
defined( 'ABSPATH' ) || exit;
$logo = empty( $args['logo_id'] ) ? '' : wp_get_attachment_image( $args['logo_id'], 'medium', false, array( 'alt' => '' ) );
?>
<a class="luxe-brand" href="<?php echo esc_url( home_url( '/' ) ); ?>">
	<?php if ( $logo ) : ?>
		<?php echo $logo; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment markup. ?>
		<span class="screen-reader-text"><?php echo esc_html( $args['name'] ); ?></span>
	<?php else : ?>
		<bdi><?php echo esc_html( $args['name'] ); ?></bdi>
	<?php endif; ?>
</a>
