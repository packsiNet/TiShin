<?php
defined( 'ABSPATH' ) || exit;
$level = ( $args['level'] ?? 2 ) === 1 ? 'h1' : 'h2';
?>
<header class="luxe-section-heading">
	<<?php echo esc_attr( $level ); ?> class="luxe-display"><?php echo wp_kses_post( $args['title'] ); ?></<?php echo esc_attr( $level ); ?>>
	<?php if ( ! empty( $args['description'] ) ) : ?>
		<div class="luxe-section-heading__description"><?php echo wp_kses_post( $args['description'] ); ?></div>
	<?php endif; ?>
</header>
