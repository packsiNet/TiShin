<?php
defined( 'ABSPATH' ) || exit;
$id = wp_unique_id( 'luxe-search-' );
?>
<form class="luxe-search" role="search" action="<?php echo esc_url( home_url( '/' ) ); ?>" method="get">
	<label class="screen-reader-text" for="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'Search the site', 'luxe-lingerie' ); ?></label>
	<input id="<?php echo esc_attr( $id ); ?>" type="search" name="s" value="<?php echo esc_attr( get_search_query( false ) ); ?>" placeholder="<?php esc_attr_e( 'Search the site', 'luxe-lingerie' ); ?>" required>
	<button class="luxe-button" type="submit"><?php esc_html_e( 'Search', 'luxe-lingerie' ); ?></button>
</form>
