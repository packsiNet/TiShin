<?php
defined( 'ABSPATH' ) || exit;
$reviews  = $args['reviews'];
$settings = $args['settings'];
$images   = array_values( array_filter( $settings['social_images'], 'wp_attachment_is_image' ) );
?>
<?php if ( $reviews ) : ?>
	<section class="luxe-home-reviews" aria-labelledby="luxe-reviews-title">
		<div class="luxe-container luxe-home-section">
			<header class="luxe-home-heading luxe-home-heading--center" data-home-reveal><h2 id="luxe-reviews-title"><?php esc_html_e( 'Customer reviews', 'luxe-lingerie' ); ?></h2></header>
			<div class="luxe-review-grid" data-home-stagger>
				<?php foreach ( $reviews as $review ) : ?>
					<figure class="luxe-review">
						<?php
						/* translators: %s: rating out of five. */
						$rating = sprintf( __( 'Rated %s out of 5', 'luxe-lingerie' ), number_format_i18n( $review['rating'] ) );
						?>
						<span class="luxe-review__stars" role="img" aria-label="<?php echo esc_attr( $rating ); ?>"><?php echo esc_html( str_repeat( '★', $review['rating'] ) . str_repeat( '☆', 5 - $review['rating'] ) ); ?></span>
						<blockquote><?php echo esc_html( $review['text'] ); ?></blockquote>
						<figcaption><?php echo esc_html( $review['name'] ); ?> <a href="<?php echo esc_url( $review['url'] ); ?>"><?php echo esc_html( $review['product'] ); ?></a></figcaption>
					</figure>
				<?php endforeach; ?>
			</div>
		</div>
	</section>
<?php endif; ?>
<?php if ( $images ) : ?>
	<section class="luxe-container luxe-home-section" aria-labelledby="luxe-gallery-title">
		<header class="luxe-home-heading" data-home-reveal>
			<h2 id="luxe-gallery-title"><?php esc_html_e( 'From the brand gallery', 'luxe-lingerie' ); ?></h2>
			<?php if ( $settings['social_url'] ) : ?><a class="luxe-text-link" href="<?php echo esc_url( $settings['social_url'] ); ?>"><?php esc_html_e( 'Follow the brand', 'luxe-lingerie' ); ?></a><?php endif; ?>
		</header>
		<div class="luxe-social-grid" data-home-stagger>
			<?php foreach ( $images as $image_id ) : ?>
				<?php get_template_part( 'template-parts/home/picture', null, array( 'image_id' => $image_id, 'size' => 'medium_large', 'sizes' => '(max-width: 767px) 44vw, 22vw' ) ); ?>
			<?php endforeach; ?>
		</div>
	</section>
<?php endif; ?>
<?php if ( $settings['newsletter_url'] ) : ?>
	<section class="luxe-newsletter" aria-labelledby="luxe-newsletter-title">
		<div class="luxe-container luxe-home-section" data-home-reveal>
			<h2 id="luxe-newsletter-title"><?php esc_html_e( 'The newsletter', 'luxe-lingerie' ); ?></h2>
			<?php if ( $settings['newsletter_text'] ) : ?><p><?php echo esc_html( $settings['newsletter_text'] ); ?></p><?php endif; ?>
			<?php get_template_part( 'template-parts/action', null, array( 'url' => $settings['newsletter_url'], 'label' => __( 'Subscribe to the newsletter', 'luxe-lingerie' ) ) ); ?>
		</div>
	</section>
<?php endif; ?>
