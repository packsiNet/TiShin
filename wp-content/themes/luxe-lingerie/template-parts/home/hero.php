<?php
defined( 'ABSPATH' ) || exit;
$slides = $args['slides'];
$total  = count( $slides );
$editorial = ! empty( $args['editorial'] );
?>
<section id="<?php echo $editorial ? 'luxe-editorial' : 'luxe-hero'; ?>" class="luxe-cinema<?php echo $editorial ? ' luxe-cinema--panorama' : ''; ?>" data-luxe-cinema aria-label="<?php echo esc_attr( $editorial ? __( 'گالری بنرهای مجموعه', 'luxe-lingerie' ) : __( 'بنرهای اصلی فروشگاه', 'luxe-lingerie' ) ); ?>">
	<div class="luxe-cinema__track" data-cinema-track>
		<?php foreach ( $slides as $index => $campaign ) : ?>
			<article class="luxe-cinema__slide" data-cinema-slide id="luxe-slide-<?php echo esc_attr( (string) $campaign['id'] ); ?>">
				<div class="luxe-cinema__media">
					<?php get_template_part( 'template-parts/home/picture', null, array_merge( $campaign, array( 'eager' => ! $editorial && 0 === $index, 'size' => 'full', 'sizes' => '(min-width: 96rem) 1440px, 94vw', 'decorative' => true ) ) ); ?>
				</div>
				<div class="luxe-cinema__content">
					<div class="luxe-cinema__copy">
						<?php if ( $campaign['kicker'] ) : ?><p class="luxe-home-kicker"><?php echo esc_html( $campaign['kicker'] ); ?></p><?php endif; ?>
						<h2 class="luxe-cinema__title"><?php echo esc_html( $campaign['title'] ); ?></h2>
						<?php if ( $campaign['description'] ) : ?><p class="luxe-cinema__description"><?php echo esc_html( $campaign['description'] ); ?></p><?php endif; ?>
						<div class="luxe-cinema__actions">
							<?php
							get_template_part( 'template-parts/action', null, array( 'url' => $campaign['cta_url'], 'label' => $campaign['cta_label'] ) );
							if ( 0 === $index && ! empty( $args['show_products_link'] ) ) {
								echo '<a class="luxe-cinema__browse" href="#luxe-new-arrivals">' . esc_html__( 'تازه‌رسیده‌ها', 'luxe-lingerie' ) . '</a>';
							}
							?>
						</div>
					</div>
				</div>
			</article>
		<?php endforeach; ?>
	</div>
	<?php if ( $total > 1 ) : ?>
		<nav class="luxe-container luxe-cinema__navigation" aria-label="<?php esc_attr_e( 'Choose a campaign', 'luxe-lingerie' ); ?>">
			<button type="button" class="luxe-rotation" data-rotation hidden data-pause="<?php esc_attr_e( 'مکث نمایش خودکار', 'luxe-lingerie' ); ?>" data-resume="<?php esc_attr_e( 'ادامهٔ نمایش خودکار', 'luxe-lingerie' ); ?>">
				<span class="luxe-rotation__pause"><?php esc_html_e( 'مکث', 'luxe-lingerie' ); ?></span>
				<span class="luxe-rotation__resume"><?php esc_html_e( 'ادامه', 'luxe-lingerie' ); ?></span>
			</button>
			<ol>
			<?php foreach ( $slides as $index => $campaign ) : ?>
				<li><a href="#luxe-slide-<?php echo esc_attr( (string) $campaign['id'] ); ?>" data-cinema-index="<?php echo esc_attr( (string) $index ); ?>"<?php echo 0 === $index ? ' aria-current="true"' : ''; ?>>
					<?php if ( $editorial ) : ?>
						<?php echo wp_get_attachment_image( $campaign['image_id'] ?: $campaign['mobile_id'], 'thumbnail', false, array( 'alt' => '', 'sizes' => '60px', 'loading' => 'lazy' ) ); ?>
					<?php endif; ?>
					<span class="luxe-cinema__dot" aria-hidden="true"></span>
					<span class="screen-reader-text"><?php echo esc_html( $campaign['title'] ); ?></span>
				</a></li>
			<?php endforeach; ?>
			</ol>
			<p class="screen-reader-text" aria-live="polite" data-cinema-status></p>
		</nav>
	<?php endif; ?>
</section>
