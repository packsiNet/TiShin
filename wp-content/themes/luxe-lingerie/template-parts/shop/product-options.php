<?php
defined( 'ABSPATH' ) || exit;
$options = luxe_home_product_options( $args['product'] );
?>
<?php if ( $options['color'] || $options['size'] ) : ?>
	<dl class="luxe-product-card__options">
		<?php foreach ( array( 'color' => __( 'رنگ', 'luxe-lingerie' ), 'size' => __( 'سایز', 'luxe-lingerie' ) ) as $kind => $label ) : ?>
			<?php if ( ! $options[ $kind ] ) { continue; } ?>
			<dt><?php echo esc_html( $label ); ?></dt>
			<dd class="luxe-product-card__values luxe-product-card__values--<?php echo esc_attr( $kind ); ?>">
				<?php foreach ( $options[ $kind ] as $value ) : ?>
					<span><?php if ( $value['hex'] ) : ?><span class="luxe-color-dot" aria-hidden="true" style="--swatch:<?php echo esc_attr( $value['hex'] ); ?>"></span><?php endif; ?><bdi><?php echo esc_html( $value['name'] ); ?></bdi></span>
				<?php endforeach; ?>
			</dd>
		<?php endforeach; ?>
	</dl>
<?php endif; ?>
