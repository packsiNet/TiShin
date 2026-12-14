<?php
defined( 'ABSPATH' ) || exit;
if ( empty( $args['campaign'] ) ) {
	return;
}
$campaign = $args['campaign'];
$slot = $campaign['placement'];
$has_media = wp_attachment_is_image( $campaign['image_id'] ) || wp_attachment_is_image( $campaign['mobile_id'] );
?>
<section id="<?php echo esc_attr( 'luxe-' . $slot ); ?>" class="luxe-campaign luxe-campaign--<?php echo esc_attr( $slot ); ?><?php echo $has_media ? '' : ' luxe-campaign--text'; ?>" aria-labelledby="<?php echo esc_attr( 'luxe-campaign-title-' . $campaign['id'] ); ?>">
	<?php if ( $has_media ) : ?>
		<div class="luxe-campaign__media" data-home-reveal>
			<?php get_template_part( 'template-parts/home/picture', null, array_merge( $campaign, array( 'sizes' => '(max-width: 767px) 100vw, 55vw' ) ) ); ?>
		</div>
	<?php endif; ?>
	<div class="luxe-campaign__content" data-home-reveal>
		<?php if ( $campaign['kicker'] ) : ?><p class="luxe-home-kicker"><?php echo esc_html( $campaign['kicker'] ); ?></p><?php endif; ?>
		<h2 id="<?php echo esc_attr( 'luxe-campaign-title-' . $campaign['id'] ); ?>"><?php echo esc_html( $campaign['title'] ); ?></h2>
		<?php if ( $campaign['description'] ) : ?><div class="luxe-campaign__description"><?php echo wp_kses_post( wpautop( esc_html( $campaign['description'] ) ) ); ?></div><?php endif; ?>
		<div class="luxe-campaign__actions">
			<?php
			get_template_part( 'template-parts/action', null, array( 'url' => $campaign['cta_url'], 'label' => $campaign['cta_label'], 'variant' => 'outline' ) );
			?>
		</div>
	</div>
</section>
