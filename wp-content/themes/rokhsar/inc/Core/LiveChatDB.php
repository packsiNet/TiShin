<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages the custom database tables for the Live Chat system.
 */
class LiveChatDB {

    const DB_VERSION = '1.1';

    public static function init() {
        // Run DB creation if version changed or tables don't exist
        add_action('init', [__CLASS__, 'check_and_create_tables']);
    }

    public static function check_and_create_tables() {
        $current_version = get_option('dakhl_chat_db_version', '0');
        
        if (version_compare($current_version, self::DB_VERSION, '<')) {
            self::create_tables();
            self::run_migrations();
            update_option('dakhl_chat_db_version', self::DB_VERSION);
        }
    }

    private static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // 1. Sessions Table (Stores active chats)
        $table_sessions = $wpdb->prefix . 'dakhl_chat_sessions';
        $sql_sessions = "CREATE TABLE $table_sessions (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            session_token varchar(64) NOT NULL,
            user_id bigint(20) DEFAULT 0,
            user_name varchar(100) DEFAULT '',
            user_phone varchar(30) DEFAULT '',
            user_email varchar(100) DEFAULT '',
            status varchar(20) DEFAULT 'open',
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY session_token (session_token),
            KEY status (status)
        ) $charset_collate;";

        // 2. Messages Table
        $table_messages = $wpdb->prefix . 'dakhl_chat_messages';
        $sql_messages = "CREATE TABLE $table_messages (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            session_id bigint(20) NOT NULL,
            sender_type varchar(10) NOT NULL, /* 'user' or 'admin' */
            message_type varchar(20) DEFAULT 'text', /* 'text' or 'voice' */
            message text NOT NULL,
            attachment_url text DEFAULT NULL,
            duration int(11) DEFAULT 0,
            is_read tinyint(1) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY session_id (session_id)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_sessions);
        dbDelta($sql_messages);
    }

    /**
     * Resilient column migrations for existing tables
     */
    private static function run_migrations() {
        global $wpdb;
        $table_sessions = $wpdb->prefix . 'dakhl_chat_sessions';
        $table_messages = $wpdb->prefix . 'dakhl_chat_messages';

        // Check user_phone in sessions
        $col_phone = $wpdb->get_results("SHOW COLUMNS FROM `$table_sessions` LIKE 'user_phone'");
        if (empty($col_phone)) {
            $wpdb->query("ALTER TABLE `$table_sessions` ADD COLUMN `user_phone` varchar(30) DEFAULT '' AFTER `user_name`");
        }

        // Check message_type in messages
        $col_type = $wpdb->get_results("SHOW COLUMNS FROM `$table_messages` LIKE 'message_type'");
        if (empty($col_type)) {
            $wpdb->query("ALTER TABLE `$table_messages` ADD COLUMN `message_type` varchar(20) DEFAULT 'text' AFTER `sender_type`");
        }

        // Check attachment_url in messages
        $col_url = $wpdb->get_results("SHOW COLUMNS FROM `$table_messages` LIKE 'attachment_url'");
        if (empty($col_url)) {
            $wpdb->query("ALTER TABLE `$table_messages` ADD COLUMN `attachment_url` text DEFAULT NULL AFTER `message`");
        }

        // Check duration in messages
        $col_dur = $wpdb->get_results("SHOW COLUMNS FROM `$table_messages` LIKE 'duration'");
        if (empty($col_dur)) {
            $wpdb->query("ALTER TABLE `$table_messages` ADD COLUMN `duration` int(11) DEFAULT 0 AFTER `attachment_url`");
        }
    }
    
    /**
     * Helper to get table names
     */
    public static function get_table($name) {
        global $wpdb;
        return $wpdb->prefix . 'dakhl_chat_' . $name;
    }
}
