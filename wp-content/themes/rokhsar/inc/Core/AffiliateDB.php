<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * مدیریت پایگاه داده سیستم همکاری در فروش
 */
class AffiliateDB {

    const DB_VERSION = '1.0';

    public static function init() {
        add_action('init', [__CLASS__, 'check_and_create_tables']);
    }

    public static function check_and_create_tables() {
        $current_version = get_option('dakhl_affiliate_db_version', '0');

        if (version_compare($current_version, self::DB_VERSION, '<')) {
            self::create_tables();
            update_option('dakhl_affiliate_db_version', self::DB_VERSION);
        }
    }

    private static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // 1. جدول ثبت کمیسیون‌ها
        $table_commissions = self::get_table('commissions');
        $sql_commissions = "CREATE TABLE $table_commissions (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            affiliate_id bigint(20) NOT NULL,
            order_id bigint(20) NOT NULL,
            customer_id bigint(20) DEFAULT 0,
            order_amount decimal(15,2) NOT NULL DEFAULT 0.00,
            commission_rate decimal(5,2) NOT NULL DEFAULT 0.00,
            commission_amount decimal(15,2) NOT NULL DEFAULT 0.00,
            status varchar(20) NOT NULL DEFAULT 'pending',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY order_id (order_id),
            KEY affiliate_id (affiliate_id),
            KEY status (status)
        ) $charset_collate;";

        // 2. جدول درخواست‌های تسویه‌حساب
        $table_payouts = self::get_table('payouts');
        $sql_payouts = "CREATE TABLE $table_payouts (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            affiliate_id bigint(20) NOT NULL,
            amount decimal(15,2) NOT NULL DEFAULT 0.00,
            bank_name varchar(100) DEFAULT '',
            card_number varchar(50) DEFAULT '',
            sheba_number varchar(50) DEFAULT '',
            account_name varchar(150) DEFAULT '',
            status varchar(20) NOT NULL DEFAULT 'pending',
            admin_notes text DEFAULT NULL,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY affiliate_id (affiliate_id),
            KEY status (status)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_commissions);
        dbDelta($sql_payouts);
    }

    /**
     * دریافت نام کامل جدول با پیشوند وردپرس
     */
    public static function get_table($name) {
        global $wpdb;
        return $wpdb->prefix . 'dakhl_affiliate_' . $name;
    }
}
