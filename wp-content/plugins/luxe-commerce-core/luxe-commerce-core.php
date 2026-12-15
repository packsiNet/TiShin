<?php
/**
 * Plugin Name: Luxe Commerce Core
 * Description: Brand configuration and shared business foundations for the Persian storefront.
 * Version: 0.11.0
 * Requires at least: 6.9
 * Requires PHP: 8.3
 * Text Domain: luxe-commerce-core
 * Domain Path: /languages
 * License: GPL-2.0-or-later
 */

namespace LuxeCommerce;

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/src/Infrastructure/SiteDomains.php';
Infrastructure\SiteDomains::register();

require_once __DIR__ . '/src/Brand.php';
require_once __DIR__ . '/src/BrandSettings.php';
require_once __DIR__ . '/src/Homepage.php';
require_once __DIR__ . '/src/HomepageAdmin.php';

add_action( 'before_woocommerce_init', static function (): void {
	if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
		\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
	}
} );

add_action( 'init', static function () {
	load_plugin_textdomain( 'luxe-commerce-core', false, dirname( plugin_basename( __FILE__ ) ) . '/languages' );
	Homepage::register();
} );

if ( is_admin() ) {
	BrandSettings::register( plugin_dir_url( __FILE__ ) );
	HomepageAdmin::register( plugin_dir_url( __FILE__ ) );
}

foreach ( array( 'Money', 'IranCities', 'Addresses', 'AddressBook', 'CheckoutAccount', 'ShippingProvider', 'ShippingQuote', 'ConfiguredShipping', 'Shipments', 'PaymentProvider', 'PaymentReceipt', 'PaymentService', 'LocalPaymentProvider', 'Payments' ) as $module ) {
	require_once __DIR__ . '/src/Commerce/' . $module . '.php';
}

Commerce\Money::register();
Commerce\Addresses::register();
Commerce\AddressBook::register();
Commerce\CheckoutAccount::register();
Commerce\Shipments::register();
Commerce\Payments::register();

require_once __DIR__ . '/src/Catalog/Filters.php';
require_once __DIR__ . '/src/Catalog/PublicProducts.php';
require_once __DIR__ . '/src/Catalog/ProductDetails.php';
require_once __DIR__ . '/src/Catalog/SampleProducts.php';
Catalog\Filters::register();
Catalog\PublicProducts::register();
Catalog\ProductDetails::register();
Catalog\SampleProducts::register();

require_once __DIR__ . '/src/Infrastructure/StoreLock.php';
require_once __DIR__ . '/src/Account/PersianDate.php';
require_once __DIR__ . '/src/Account/Customer.php';
Account\Customer::register();

require_once __DIR__ . '/src/Admin/Operations.php';
if ( is_admin() ) {
	Admin\Operations::register( plugin_dir_url( __FILE__ ) );
}

foreach ( array( 'SmsTransport', 'SmsWebhook', 'Sms' ) as $module ) {
	require_once __DIR__ . '/src/Integrations/' . $module . '.php';
}
Integrations\Sms::register();
require_once __DIR__ . '/src/Account/MobileAccess.php';
Account\MobileAccess::register();

if ( is_admin() ) {
	require_once __DIR__ . '/src/Admin/SmsSettings.php';
	Admin\SmsSettings::register();
}

require_once __DIR__ . '/src/Infrastructure/StorefrontPolicy.php';
Infrastructure\StorefrontPolicy::register();

foreach ( array( 'StoreContent', 'StoreOperations', 'StorePortal' ) as $module ) {
	require_once __DIR__ . '/src/Admin/' . $module . '.php';
}
Admin\StorePortal::register();
