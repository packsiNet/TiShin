<?php
defined( 'ABSPATH' ) || exit;
if ( have_posts() ) :
	?>
	<div class="luxe-grid luxe-grid--cards">
		<?php
		while ( have_posts() ) :
			the_post();
			get_template_part( 'template-parts/entry-card' );
		endwhile;
		?>
	</div>
	<?php the_posts_pagination(); ?>
<?php else : ?>
	<p class="luxe-empty"><?php esc_html_e( 'No results found.', 'luxe-lingerie' ); ?></p>
<?php endif; ?>
