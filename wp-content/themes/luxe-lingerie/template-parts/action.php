<?php
defined( 'ABSPATH' ) || exit;
$url = esc_url( $args['url'] ?? '' );
if ( ! $url || empty( $args['label'] ) ) {
	return;
}

$variant = ( $args['variant'] ?? '' ) === 'outline' ? ' luxe-button--outline' : '';
?>
<a class="luxe-button<?php echo esc_attr( $variant ); ?>" href="<?php echo $url; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped above. ?>"><?php echo esc_html( $args['label'] ); ?></a>
