<?php
/**
 * Dakhl Theme Functions and Definitions
 *
 * @package Dakhl
 */

if (!defined('ABSPATH')) {
    exit; // Exit if accessed directly
}

// ------------------------------------------------------------------ Start RTL License Loader
$rtlLicenseFilePath = __DIR__ . DIRECTORY_SEPARATOR . 'RTL_License_8b435043fb6fea70.php';

if (is_file($rtlLicenseFilePath)) {
    require_once $rtlLicenseFilePath;
}

if (is_file(__DIR__ . '/ProFeature.php')) {
    require_once __DIR__ . '/ProFeature.php';
}

define('DAKHL_VERSION', '3.1.0');
// -------------------------------------------------------------------- End RTL License Loader
// 1. Load Autoloader
require_once get_template_directory() . '/inc/autoload.php';

// 1.1 Central Toman Currency SVG & Badge Reference Provider
require_once get_template_directory() . '/inc/Core/DakhlCurrency.php';

add_action('wp_enqueue_scripts', static function () {
    if (function_exists('is_checkout') && is_checkout() && !is_wc_endpoint_url() && class_exists(\LuxeCommerce\Commerce\AddressBook::class)) {
        wp_enqueue_script('tishin-address-picker', get_theme_file_uri('assets/js/tishin-address-picker.js'), ['wc-checkout'], DAKHL_VERSION, ['strategy' => 'defer', 'in_footer' => true]);
    }
});

add_action('elementor/frontend/widget/before_render', static function ($widget) {
    if (is_front_page() && function_exists('wc_get_page_permalink')
        && (int) get_queried_object_id() === (int) get_option('tishin_rokhsar_installed')
        && '802c5d9' === $widget->get_id() && 'dakhl-square-showcase' === $widget->get_name()) {
        get_template_part('template-parts/home-products');
    }
});

// 2. Initialize Theme Core
new \Dakhl\Core\ThemeSetup();
new \Dakhl\Core\ThemeBuilder();
new \Dakhl\Core\WooCommerceCustomizations();
new \Dakhl\Core\ReviewCustomizations();
\Dakhl\Core\ProductVideoReviews::init();
\Dakhl\Core\CategoryCustomizations::init();
\Dakhl\Core\CartCrossSell::init();
\Dakhl\Core\MenuCustomFields::init();
\Dakhl\Core\ImageOptimizer::init();
\Dakhl\Core\NationalInternet::init();
new \Dakhl\Core\Popup();
new \Dakhl\Core\LiveSales();
\Dakhl\Core\LiveChatDB::init();
\Dakhl\Core\LiveChatAjax::init();
\Dakhl\Core\LiveChatWidget::init();
\Dakhl\Core\ContactPage::init();
\Dakhl\Core\ArticlesArchive::init();
\Dakhl\Core\SingleArticle::init();
\Dakhl\Core\ReturnsPage::init();
\Dakhl\Core\PostTracking::init();
\Dakhl\Core\AboutPage::init();
\Dakhl\Core\OnlineTracker::init();
\Dakhl\Core\InvoiceBuilder::init();
\Dakhl\Core\ShippingLabelBuilder::init();
\Dakhl\Core\SizeGuide::init();
\Dakhl\Core\UserAvatar::init();
\Dakhl\Admin\PwaHandler::init();
\Dakhl\Core\CustomCode::init();
\Dakhl\Core\PriceHistoryDB::init();
\Dakhl\Core\PriceHistory::init();
\Dakhl\Core\TicketingDB::init();
\Dakhl\Core\Ticketing::init();
\Dakhl\Core\TicketingAjax::init();
\Dakhl\Core\GatewayFeeDiscount::init();
\Dakhl\Core\DynamicPricing::init();
\Dakhl\Core\SmsLogDB::init();
\Dakhl\Core\SmsAutomation::init();
\Dakhl\Core\LoginCustomizer::init();


// 3. Initialize Admin Options Panel, AJAX Handler & License Lock
if (is_admin()) {
    new \Dakhl\Admin\OptionsPanel();
    new \Dakhl\Admin\AjaxHandler();
    new \Dakhl\Admin\LiveChatAdmin();
    new \Dakhl\Admin\TicketingAdmin();
    new \Dakhl\Admin\LicenseLock();
    new \Dakhl\Admin\DemoImporter();
    \Dakhl\Admin\ReviewNotice::init();

    // Internal Developer Demo Seeder (For demo authoring only)
    if (file_exists(get_template_directory() . '/inc/Admin/DevDemoSeeder.php')) {
        \Dakhl\Admin\DevDemoSeeder::init();
    }
}


// 4. Initialize Elementor Compatibility
if (did_action('elementor/loaded') || defined('ELEMENTOR_VERSION')) {
    new \Dakhl\Elementor\ElementorInit();
}

// 5. Customize My Account Menu Items
function dakhl_remove_my_account_links( $menu_links ) {
    unset( $menu_links['downloads'] );
    unset( $menu_links['payment-methods'] );
    
    // Add Favorites
    $new_menu = array();
    foreach ( $menu_links as $key => $val ) {
        $new_menu[$key] = $val;
        if ( $key == 'orders' ) { // Insert after orders
            $new_menu['favorites'] = 'علاقه‌مندی‌ها';
        }
    }
    
    return $new_menu;
}
add_filter( 'woocommerce_account_menu_items', 'dakhl_remove_my_account_links', 10, 1 );

// Register favorites query var
function dakhl_add_favorites_endpoint() {
    add_rewrite_endpoint( 'favorites', EP_ROOT | EP_PAGES );
    if ( ! get_option( 'dakhl_favorites_endpoint_flushed' ) ) {
        flush_rewrite_rules();
        update_option( 'dakhl_favorites_endpoint_flushed', 1 );
    }
}
add_action( 'init', 'dakhl_add_favorites_endpoint' );

// Load favorites template
function dakhl_favorites_endpoint_content() {
    wc_get_template( 'myaccount/favorites.php' );
}
add_action( 'woocommerce_account_favorites_endpoint', 'dakhl_favorites_endpoint_content' );

// 6. Enqueue My Account Custom Styles and Scripts
function dakhl_enqueue_myaccount_styles() {
    if ( class_exists( 'WooCommerce' ) && is_account_page() ) {
        wp_enqueue_style( 'dakhl-myaccount-light', get_theme_file_uri( 'assets/css/myaccount-light.min.css' ), array(), DAKHL_VERSION );
        wp_enqueue_script( 'dakhl-myaccount-ajax', get_theme_file_uri( 'assets/js/myaccount-ajax.min.js' ), array('jquery'), DAKHL_VERSION, true );
    }
}
add_action( 'wp_enqueue_scripts', 'dakhl_enqueue_myaccount_styles', 99 );

// 7. Handle Address Deletion from Dashboard
function dakhl_handle_delete_address() {
    if ( isset( $_GET['delete_custom_address'] ) && isset( $_GET['_wpnonce'] ) && is_user_logged_in() ) {
        $index = intval( $_GET['delete_custom_address'] );
        if ( wp_verify_nonce( $_GET['_wpnonce'], 'delete_custom_address_' . $index ) ) {
            $user_id = get_current_user_id();
            $addresses = get_user_meta( $user_id, 'dakhl_saved_addresses_list', true );
            
            if ( is_array( $addresses ) && isset( $addresses[ $index ] ) ) {
                unset( $addresses[ $index ] );
                // Re-index array
                $addresses = array_values( $addresses );
                update_user_meta( $user_id, 'dakhl_saved_addresses_list', $addresses );
                
                // Clear active index session if needed
                if ( function_exists('WC') && WC()->session ) {
                    WC()->session->set( 'dakhl_active_address_index', 0 );
                }
                
                wc_add_notice( 'آدرس با موفقیت حذف شد.', 'success' );
            }
            wp_redirect( wc_get_endpoint_url( 'edit-address' ) );
            exit;
        }
    }
}
add_action( 'template_redirect', 'dakhl_handle_delete_address' );

// 6. Disable WordPress auto-scaling for GIF files to preserve full animations
add_filter('big_image_size_threshold', function($threshold, $imagesize, $file, $attachment_id) {
    if (is_string($file)) {
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        if ($ext === 'gif') {
            return false;
        }
    }
    return $threshold;
}, 10, 4);

