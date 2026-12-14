<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * مدیریت پایگاه داده و گزارش‌های پیامک‌های ارسالی در قالب دخل
 */
class SmsLogDB {

    const DB_VERSION = '1.1';

    public static function init() {
        add_action('init', [__CLASS__, 'check_and_create_tables']);
    }

    public static function check_and_create_tables() {
        $current_version = get_option('dakhl_sms_logs_db_version', '0');

        if (version_compare($current_version, self::DB_VERSION, '<')) {
            self::create_tables();
            update_option('dakhl_sms_logs_db_version', self::DB_VERSION);
        }
    }

    private static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $table_name = self::get_table();
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            phone varchar(30) NOT NULL,
            recipient_role varchar(30) NOT NULL DEFAULT 'customer',
            event_key varchar(60) NOT NULL,
            provider varchar(40) NOT NULL,
            pattern_code varchar(100) DEFAULT '',
            message_text text DEFAULT NULL,
            variables text DEFAULT NULL,
            status varchar(20) NOT NULL DEFAULT 'success',
            response_message text DEFAULT NULL,
            tracking_id varchar(100) DEFAULT '',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY phone (phone),
            KEY event_key (event_key),
            KEY status (status),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * نام جدول لاگ پیامک‌ها
     */
    public static function get_table() {
        global $wpdb;
        return $wpdb->prefix . 'dakhl_sms_logs';
    }

    /**
     * ثبت لاگ پیامک
     */
    public static function insert_log($data) {
        global $wpdb;
        $table = self::get_table();

        $defaults = [
            'phone'            => '',
            'recipient_role'   => 'customer',
            'event_key'        => '',
            'provider'         => '',
            'pattern_code'     => '',
            'message_text'     => '',
            'variables'        => '',
            'status'           => 'success',
            'response_message' => '',
            'tracking_id'      => '',
            'created_at'       => current_time('mysql'),
        ];

        $entry = wp_parse_args($data, $defaults);

        if (is_array($entry['variables'])) {
            $entry['variables'] = wp_json_encode($entry['variables'], JSON_UNESCAPED_UNICODE);
        }

        return $wpdb->insert($table, $entry);
    }

    /**
     * دریافت لیست لاگ‌ها
     */
    public static function get_logs($limit = 50, $offset = 0, $event_filter = '', $status_filter = '') {
        global $wpdb;
        $table = self::get_table();

        $where = [];
        $params = [];

        if (!empty($event_filter)) {
            $where[] = "event_key = %s";
            $params[] = $event_filter;
        }

        if (!empty($status_filter)) {
            $where[] = "status = %s";
            $params[] = $status_filter;
        }

        $where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

        $query = "SELECT * FROM $table $where_sql ORDER BY id DESC LIMIT %d OFFSET %d";
        $params[] = $limit;
        $params[] = $offset;

        return $wpdb->get_results($wpdb->prepare($query, $params));
    }

    /**
     * شمارش کل لاگ‌ها
     */
    public static function get_total_count($event_filter = '', $status_filter = '') {
        global $wpdb;
        $table = self::get_table();

        $where = [];
        $params = [];

        if (!empty($event_filter)) {
            $where[] = "event_key = %s";
            $params[] = $event_filter;
        }

        if (!empty($status_filter)) {
            $where[] = "status = %s";
            $params[] = $status_filter;
        }

        $where_sql = !empty($where) ? "WHERE " . implode(" AND ", $where) : "";

        if (!empty($params)) {
            return (int) $wpdb->get_var($wpdb->prepare("SELECT COUNT(id) FROM $table $where_sql", $params));
        }

        return (int) $wpdb->get_var("SELECT COUNT(id) FROM $table");
    }

    /**
     * پاکسازی تمام لاگ‌ها
     */
    public static function clear_logs() {
        global $wpdb;
        $table = self::get_table();
        return $wpdb->query("TRUNCATE TABLE $table");
    }
}
