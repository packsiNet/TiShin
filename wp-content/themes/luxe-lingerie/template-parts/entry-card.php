<?php
defined( 'ABSPATH' ) || exit;
$title = get_the_title() ?: __( 'Read more', 'luxe-lingerie' );
?>
<article <?php post_class( 'luxe-card' ); ?>>
	<?php if ( ! post_password_required() && has_post_thumbnail() ) : ?>
		<div class="luxe-card__media"><?php the_post_thumbnail( 'medium_large' ); ?></div>
	<?php endif; ?>
	<h2 class="luxe-card__title"><a href="<?php the_permalink(); ?>"><?php echo esc_html( $title ); ?></a></h2>
	<?php the_excerpt(); ?>
</article>
