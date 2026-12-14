<?php
defined( 'ABSPATH' ) || exit;

/**
 * Optional plugin dependency. Standalone use falls back to WordPress identity.
 */
function luxe_lingerie_brand(): array {
	$settings = class_exists( \LuxeCommerce\Brand::class ) ? \LuxeCommerce\Brand::get() : array();
	$name     = $settings['name'] ?? '';
	$logo_id  = $settings['logo_id'] ?? 0;
	$palette  = $settings['palette'] ?? 'foundation';

	return array(
		'name'             => $name ?: ( get_bloginfo( 'name', 'raw' ) ?: __( 'Storefront', 'luxe-lingerie' ) ),
		'logo_id'          => $logo_id && wp_attachment_is_image( $logo_id ) ? $logo_id : absint( get_theme_mod( 'custom_logo', 0 ) ),
		'palette'          => in_array( $palette, array( 'foundation', 'classic', 'modern', 'dark' ), true ) ? $palette : 'foundation',
		'announcement'     => $settings['announcement'] ?? '',
		'announcement_url' => $settings['announcement_url'] ?? '',
		'footer_note'      => $settings['footer_note'] ?? '',
		'support_phone'    => $settings['support_phone'] ?? '',
		'support_address'  => $settings['support_address'] ?? '',
	);
}

function luxe_lingerie_body_classes( array $classes ): array {
	$classes[] = 'luxe';
	$classes[] = 'luxe-palette-' . luxe_lingerie_brand()['palette'];
	return $classes;
}
add_filter( 'body_class', 'luxe_lingerie_body_classes' );

function luxe_lingerie_navigation( string $location, string $id ): void {
	$menu_location = 'footer' === $location && ! has_nav_menu( 'footer' ) ? 'primary' : $location;
	if ( has_nav_menu( $menu_location ) ) {
		wp_nav_menu(
			array(
				'theme_location' => $menu_location,
				'menu_id'        => $id,
				'menu_class'     => 'luxe-nav-list',
				'container'      => false,
				'depth'          => 'primary' === $location ? 2 : 1,
				'fallback_cb'    => false,
			)
		);
		return;
	}

	$shop = luxe_lingerie_shop_url();
	?>
	<ul id="<?php echo esc_attr( $id ); ?>" class="luxe-nav-list">
		<li><a href="<?php echo esc_url( home_url( '/' ) ); ?>"<?php echo is_front_page() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Home', 'luxe-lingerie' ); ?></a></li>
		<?php if ( $shop ) : ?>
			<li><a href="<?php echo esc_url( $shop ); ?>"<?php echo is_shop() ? ' aria-current="page"' : ''; ?>><?php esc_html_e( 'Shop', 'luxe-lingerie' ); ?></a></li>
		<?php endif; ?>
	</ul>
	<?php
}

function luxe_lingerie_menu_item_id( string $id, WP_Post $item, stdClass $args ): string {
	if ( in_array( $args->menu_id ?? '', array( 'luxe-mobile-menu', 'luxe-desktop-menu', 'luxe-footer-menu' ), true ) ) {
		return $args->menu_id . '-item-' . $item->ID;
	}
	return $id;
}
add_filter( 'nav_menu_item_id', 'luxe_lingerie_menu_item_id', 10, 3 );
