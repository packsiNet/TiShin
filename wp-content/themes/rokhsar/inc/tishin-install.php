<?php
/**
 * Install the Rokhsar demo homepage once through WP-CLI.
 */

if ( ! defined( 'WP_CLI' ) || ! WP_CLI ) {
	exit;
}

if ( 'rokhsar' !== get_stylesheet() || ! defined( 'ELEMENTOR_VERSION' ) || ! class_exists( 'WooCommerce' ) ) {
	WP_CLI::error( 'Activate Rokhsar, Elementor and WooCommerce before installing the storefront.' );
}

if ( home_url( '/?dakhl_tracking=1' ) === \Dakhl\Core\PostTracking::get_tracking_page_url() ) {
	$tracking_page_id = wp_insert_post(
		array(
			'post_type'     => 'page',
			'post_status'   => 'publish',
			'post_title'    => 'رهگیری مرسوله',
			'post_name'     => 'tracking',
			'page_template' => 'page-tracking.php',
		),
		true
	);
	if ( is_wp_error( $tracking_page_id ) || ! $tracking_page_id ) {
		WP_CLI::error( 'Could not create the shipment tracking page.' );
	}
}

if ( get_option( 'tishin_rokhsar_installed' ) ) {
	return;
}

$layout = json_decode( file_get_contents( __DIR__ . '/demos/tishin-home.json' ), true );
$style  = json_decode( file_get_contents( __DIR__ . '/demos/tishin-style.json' ), true );
if ( ! is_array( $layout ) || empty( $layout ) || ! is_array( $style ) || empty( $style ) ) {
	WP_CLI::error( 'The Rokhsar demo files are missing or invalid.' );
}

$media_url = get_theme_file_uri( 'assets/tishin-home' );
$shop_url  = wc_get_page_permalink( 'shop' );
$categories = array();
foreach ( array( 'تی‌شرت و شلوار' => 'ست بلوز و شلوار', 'تاپ و شورتک' => 'ست تاپ و شورتک', 'سرهمی' => 'سرهمی و رامپر' ) as $marker => $name ) {
	$term = get_term_by( 'name', $name, 'product_cat' );
	$categories[ '{{tishin_category:' . $marker . '}}' ] = $term ? (string) $term->term_id : '';
}
$term = get_term_by( 'slug', 'loungewear', 'product_cat' );
$categories['{{tishin_loungewear_category}}'] = $term ? (string) $term->term_id : '';
array_walk_recursive(
	$layout,
	static function ( &$value ) use ( $media_url, $shop_url, $categories ): void {
		if ( ! is_string( $value ) ) {
			return;
		}
		$value = strtr(
			$value,
			$categories + array(
				'{{tishin_home_media}}' => $media_url,
				'{{tishin_shop_url}}'   => $shop_url,
			)
		);
	}
);
$data = wp_json_encode( $layout, JSON_UNESCAPED_UNICODE );
if ( false === $data ) {
	WP_CLI::error( 'Could not encode the Rokhsar homepage layout.' );
}

$previous_mods = (array) get_option( 'theme_mods_luxe-lingerie', array() );
$menus         = (array) get_theme_mod( 'nav_menu_locations', array() );
foreach ( array( 'primary_menu' => 'primary', 'footer_menu' => 'footer' ) as $location => $previous_location ) {
	$menu_id = (int) ( $previous_mods['nav_menu_locations'][ $previous_location ] ?? 0 );
	if ( empty( $menus[ $location ] ) && $menu_id && wp_get_nav_menu_object( $menu_id ) ) {
		$menus[ $location ] = $menu_id;
	}
}
set_theme_mod( 'nav_menu_locations', $menus );

$defaults = $style + array(
	'header_logo_type'               => 'text',
	'header_logo_text'               => get_bloginfo( 'name' ),
	'header_logo_badge'              => 'ت',
	'header_show_phone'              => '0',
	'header_search_enable_banner'    => '0',
	'footer_mobile_contact_enable'   => '0',
	'footer_desktop_badges_enable'   => '0',
	'footer_desktop_seo_enable'      => '0',
	'footer_desktop_social_items'    => '[]',
	'mobile_drawer_socials_enable'   => '0',
	'mobile_header_services_items'   => wp_json_encode( array(
		array( 'title' => 'خانه', 'link' => '[home]', 'icon' => 'home' ),
		array( 'title' => 'فروشگاه', 'link' => '[shop]', 'icon' => 'fi-sr-shop', 'is_primary' => '1' ),
		array( 'title' => 'سبد خرید', 'link' => '[cart]', 'icon' => 'buy' ),
		array( 'title' => 'حساب کاربری', 'link' => '[account]', 'icon' => 'profile' ),
	), JSON_UNESCAPED_UNICODE ),
	'mobile_search_popular_tags'     => wp_json_encode( array(
		array( 'title' => 'لباس راحتی', 'link' => add_query_arg( array( 's' => 'لباس راحتی', 'post_type' => 'product' ), home_url( '/' ) ) ),
		array( 'title' => 'لباس خواب', 'link' => add_query_arg( array( 's' => 'لباس خواب', 'post_type' => 'product' ), home_url( '/' ) ) ),
	), JSON_UNESCAPED_UNICODE ),
	'footer_pwa_enable'              => '0',
	'pwa_enable'                     => '0',
	'live_chat_enable'               => '0',
	'live_sales_enable'              => '0',
	'social_proof_enable'            => '0',
	'auth_enable_sms'                => '0',
	'free_shipping_threshold_enable' => '0',
	'custom_php_enable'              => '0',
	'cache_enable'                   => '0',
);

$logo_id = (int) ( $previous_mods['custom_logo'] ?? 0 );
if ( $logo_id && wp_attachment_is_image( $logo_id ) ) {
	set_theme_mod( 'custom_logo', get_theme_mod( 'custom_logo' ) ?: $logo_id );
	$defaults['header_logo_type']  = 'image';
	$defaults['header_logo_image'] = wp_get_attachment_image_url( $logo_id, 'full' );
}
update_option( 'dakhl_theme_options', (array) get_option( 'dakhl_theme_options', array() ) + $defaults );

$pages = get_posts(
	array(
		'post_type'   => 'page',
		'post_status' => array( 'publish', 'draft' ),
		'meta_key'    => '_tishin_rokhsar_home',
		'meta_value'  => '1',
		'fields'      => 'ids',
		'numberposts' => 1,
	)
);
$page_id = $pages ? (int) $pages[0] : wp_insert_post(
	array(
		'post_type'   => 'page',
		'post_status' => 'draft',
		'post_title'  => 'صفحه اصلی',
		'post_name'   => 'rokhsar-home',
		'meta_input'  => array( '_tishin_rokhsar_home' => '1' ),
	),
	true
);
if ( is_wp_error( $page_id ) || ! $page_id ) {
	WP_CLI::error( 'Could not create the Rokhsar homepage.' );
}

update_post_meta( $page_id, '_elementor_edit_mode', 'builder' );
update_post_meta( $page_id, '_elementor_template_type', 'wp-page' );
update_post_meta( $page_id, '_elementor_version', ELEMENTOR_VERSION );
update_post_meta( $page_id, '_elementor_data', wp_slash( $data ) );
$result = wp_update_post( array( 'ID' => $page_id, 'post_status' => 'publish' ), true );
if ( is_wp_error( $result ) || ! $result ) {
	WP_CLI::error( 'Could not publish the Rokhsar homepage.' );
}

add_option(
	'tishin_rokhsar_previous_home',
	array(
		'show_on_front' => get_option( 'show_on_front' ),
		'page_on_front' => (int) get_option( 'page_on_front' ),
	),
	'',
	false
);
update_option( 'page_on_front', $page_id );
update_option( 'show_on_front', 'page' );
update_option( 'tishin_rokhsar_installed', $page_id, false );
WP_CLI::success( 'Installed the Rokhsar homepage.' );
