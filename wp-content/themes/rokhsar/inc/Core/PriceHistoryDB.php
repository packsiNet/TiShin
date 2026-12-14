<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages the custom database table for WooCommerce Product Price History.
 */
class PriceHistoryDB {

    const DB_VERSION = '1.0';

    public static function init() {
        add_action('init', [__CLASS__, 'check_and_create_tables']);
    }

    /**
     * Get the price history table name with prefix
     *
     * @return string
     */
    public static function get_table_name() {
        global $wpdb;
        return $wpdb->prefix . 'dakhl_price_history';
    }

    /**
     * Run table creation or migration if version changed
     */
    public static function check_and_create_tables() {
        $current_version = get_option('dakhl_price_history_db_version', '0');

        if (version_compare($current_version, self::DB_VERSION, '<')) {
            self::create_tables();
            update_option('dakhl_price_history_db_version', self::DB_VERSION);
        }
    }

    /**
     * Create the custom table using dbDelta
     */
    public static function create_tables() {
        global $wpdb;
        $table_name = self::get_table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            product_id bigint(20) NOT NULL,
            variation_id bigint(20) DEFAULT 0,
            regular_price decimal(15,2) DEFAULT NULL,
            sale_price decimal(15,2) DEFAULT NULL,
            final_price decimal(15,2) NOT NULL,
            recorded_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY product_variation (product_id, variation_id),
            KEY recorded_at (recorded_at)
        ) $charset_collate;";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }
}
