<?php
defined( 'ABSPATH' ) || exit;

get_header();

if ( luxe_editorial_enabled() ) {
	get_template_part( 'template-parts/home/main' );
	get_footer();
	return;
}

$brand = luxe_lingerie_brand();
$shop  = luxe_lingerie_shop_url();
?>
<main id="main-content" tabindex="-1" class="luxe-container luxe-main luxe-front">
	<?php
	if ( is_home() ) :
		get_template_part(
			'template-parts/hero',
			null,
			array(
				'title'  => $brand['name'],
				'action' => array( 'url' => $shop, 'label' => __( 'Explore the shop', 'luxe-lingerie' ) ),
			)
		);
		get_template_part( 'template-parts/entries' );
	else :
		while ( have_posts() ) :
			the_post();
			$protected = post_password_required();
			get_template_part(
				'template-parts/hero',
				null,
				array(
					'title'       => get_the_title() ?: $brand['name'],
					'description' => ! $protected && has_excerpt() ? get_the_excerpt() : '',
					'image_id'    => $protected ? 0 : get_post_thumbnail_id(),
					'action'      => array( 'url' => $shop, 'label' => __( 'Explore the shop', 'luxe-lingerie' ) ),
				)
			);
			if ( $protected || '' !== trim( get_post_field( 'post_content', get_the_ID(), 'raw' ) ) ) :
				?>
				<div class="luxe-prose">
					<?php the_content(); ?>
					<?php wp_link_pages(); ?>
				</div>
				<?php
			endif;
		endwhile;
	endif;
	?>
</main>
<?php get_footer(); ?>
