<?php
defined( 'ABSPATH' ) || exit;

$desktop = (int) ( $args['image_id'] ?? 0 );
$mobile  = (int) ( $args['mobile_id'] ?? 0 );
$eager   = ! empty( $args['eager'] );
$size    = $args['size'] ?? 'large';
$sizes   = $args['sizes'] ?? '(max-width: 767px) 100vw, 50vw';
$attributes = array( 'loading' => $eager ? 'eager' : 'lazy', 'decoding' => 'async', 'sizes' => $sizes );
if ( $eager ) {
	$attributes['fetchpriority'] = 'high';
}
if ( ! empty( $args['decorative'] ) ) {
	$attributes['alt'] = '';
}
$image   = wp_get_attachment_image( $desktop, $size, false, $attributes ) ?: wp_get_attachment_image( $mobile, $size, false, $attributes );
$srcset  = $mobile ? wp_get_attachment_image_srcset( $mobile, 'large' ) : false;

if ( ! $image ) {
	return;
}
?>
<picture>
	<?php if ( $srcset ) : ?>
		<source media="(max-width: 767px)" srcset="<?php echo esc_attr( $srcset ); ?>" sizes="100vw">
	<?php elseif ( $mobile && ( $source = wp_get_attachment_image_url( $mobile, 'large' ) ) ) : ?>
		<source media="(max-width: 767px)" srcset="<?php echo esc_url( $source ); ?>">
	<?php endif; ?>
	<?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WordPress attachment. ?>
</picture>
