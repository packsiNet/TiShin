<?php
defined( 'ABSPATH' ) || exit;
$account_page = function_exists( 'is_account_page' ) && is_account_page();
$purchase_page = function_exists( 'is_cart' ) && ( is_cart() || is_checkout() );
$article_class = $account_page ? 'luxe-prose luxe-account-page' : 'luxe-prose';
if ( $purchase_page ) {
	$article_class .= ' luxe-purchase-page';
}
get_header();
?>
<main id="main-content" tabindex="-1" class="luxe-container luxe-main">
	<?php while ( have_posts() ) : ?>
		<?php the_post(); ?>
		<article <?php post_class( $article_class ); ?>>
			<?php
			if ( $purchase_page ) {
				get_template_part( 'template-parts/shop/purchase-heading' );
			} else {
				get_template_part( 'template-parts/section-heading', null, array( 'title' => get_the_title(), 'level' => 1 ) );
			}
			if ( is_singular( 'post' ) && ! post_password_required() && has_post_thumbnail() ) {
				the_post_thumbnail( 'large' );
			}
			the_content();
			wp_link_pages();

			if ( comments_open() || get_comments_number() ) {
				comments_template();
			}
			?>
		</article>
	<?php endwhile; ?>
</main>
<?php get_footer(); ?>
