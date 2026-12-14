<?php
defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/inc/presentation.php';
require_once __DIR__ . '/inc/woocommerce.php';
require_once __DIR__ . '/inc/homepage.php';
require_once __DIR__ . '/inc/catalog.php';
require_once __DIR__ . '/inc/seo.php';

function luxe_lingerie_setup(): void {
	load_theme_textdomain( 'luxe-lingerie', get_template_directory() . '/languages' );
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support( 'automatic-feed-links' );
	add_theme_support( 'custom-logo', array( 'flex-width' => true, 'flex-height' => true ) );
	add_theme_support( 'align-wide' );
	add_theme_support( 'responsive-embeds' );
	add_theme_support( 'editor-styles' );
	add_editor_style( array( 'assets/css/tokens.css', 'assets/css/editor.css' ) );
	add_theme_support( 'html5', array( 'search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script' ) );

	register_nav_menus(
		array(
			'primary' => __( 'Primary navigation', 'luxe-lingerie' ),
			'footer'  => __( 'Footer navigation', 'luxe-lingerie' ),
		)
	);
}
add_action( 'after_setup_theme', 'luxe_lingerie_setup' );

function luxe_lingerie_assets(): void {
	$version = wp_get_theme( 'luxe-lingerie' )->get( 'Version' );
	wp_enqueue_style( 'luxe-lingerie-tokens', get_theme_file_uri( 'assets/css/tokens.css' ), array(), $version );
	wp_enqueue_style( 'luxe-lingerie-storefront', get_theme_file_uri( 'assets/css/storefront.css' ), array( 'luxe-lingerie-tokens' ), $version );
	wp_enqueue_script(
		'luxe-lingerie-storefront',
		get_theme_file_uri( 'assets/js/storefront.js' ),
		array(),
		$version,
		array( 'strategy' => 'defer', 'in_footer' => true )
	);

	if ( is_singular() && comments_open() && get_option( 'thread_comments' ) ) {
		wp_enqueue_script( 'comment-reply' );
	}
}
add_action( 'wp_enqueue_scripts', 'luxe_lingerie_assets' );

add_action( 'wp_enqueue_scripts', static function (): void {
	wp_enqueue_style(
		'luxe-glass',
		get_theme_file_uri( 'assets/css/glass.css' ),
		array( 'luxe-lingerie-storefront' ),
		wp_get_theme( 'luxe-lingerie' )->get( 'Version' )
	);
	if ( luxe_editorial_enabled() ) {
		wp_enqueue_style( 'luxe-boutique', get_theme_file_uri( 'assets/css/boutique.css' ), array( 'luxe-glass', 'luxe-editorial' ), wp_get_theme( 'luxe-lingerie' )->get( 'Version' ) );
	}
}, 60 );
