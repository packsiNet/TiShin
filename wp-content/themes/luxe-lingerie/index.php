<?php
defined( 'ABSPATH' ) || exit;
get_header();

if ( is_search() ) {
	/* translators: %s: search query. */
	$title = sprintf( __( 'Search results for “%s”', 'luxe-lingerie' ), esc_html( get_search_query( false ) ) );
} elseif ( is_archive() ) {
	$title = get_the_archive_title();
} else {
	$title = get_the_title( (int) get_option( 'page_for_posts' ) ) ?: __( 'Journal', 'luxe-lingerie' );
}
?>
<main id="main-content" tabindex="-1" class="luxe-container luxe-main">
	<?php
	get_template_part( 'template-parts/section-heading', null, array( 'title' => $title, 'level' => 1, 'description' => is_archive() ? get_the_archive_description() : '' ) );
	get_template_part( 'template-parts/entries' );
	?>
</main>
<?php get_footer(); ?>
