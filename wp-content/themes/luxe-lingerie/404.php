<?php
defined( 'ABSPATH' ) || exit;
get_header();
?>
<main id="main-content" tabindex="-1" class="luxe-container luxe-main">
	<?php get_template_part( 'template-parts/section-heading', null, array( 'title' => __( 'Page not found', 'luxe-lingerie' ), 'level' => 1 ) ); ?>
	<div class="luxe-empty">
		<?php
		get_search_form();
		get_template_part( 'template-parts/action', null, array( 'url' => home_url( '/' ), 'label' => __( 'Back to home', 'luxe-lingerie' ), 'variant' => 'outline' ) );
		?>
	</div>
</main>
<?php get_footer(); ?>
