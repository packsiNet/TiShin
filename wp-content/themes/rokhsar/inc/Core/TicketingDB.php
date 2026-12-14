<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Manages the custom database tables for the Ticketing system.
 */
class TicketingDB {

    const DB_VERSION = '1.0';

    public static function init() {
        add_action('init', [__CLASS__, 'check_and_create_tables']);
    }

    public static function check_and_create_tables() {
        $current_version = get_option('dakhl_ticketing_db_version', '0');

        if (version_compare($current_version, self::DB_VERSION, '<')) {
            self::create_tables();
            update_option('dakhl_ticketing_db_version', self::DB_VERSION);
        }
    }

    private static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        // 1. Tickets Table
        $table_tickets = self::get_table('tickets');
        $sql_tickets = "CREATE TABLE $table_tickets (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            ticket_number varchar(32) NOT NULL,
            user_id bigint(20) NOT NULL DEFAULT 0,
            user_name varchar(120) DEFAULT '',
            user_email varchar(120) DEFAULT '',
            user_phone varchar(30) DEFAULT '',
            subject varchar(255) NOT NULL,
            department varchar(60) NOT NULL DEFAULT 'support',
            priority varchar(20) NOT NULL DEFAULT 'medium',
            status varchar(30) NOT NULL DEFAULT 'open',
            order_id bigint(20) DEFAULT NULL,
            assigned_to bigint(20) DEFAULT NULL,
            rating tinyint(1) DEFAULT 0,
            rating_comment text DEFAULT NULL,
            last_reply_by varchar(20) NOT NULL DEFAULT 'user',
            last_reply_at datetime DEFAULT CURRENT_TIMESTAMP,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY ticket_number (ticket_number),
            KEY user_id (user_id),
            KEY status (status),
            KEY department (department),
            KEY priority (priority),
            KEY order_id (order_id)
        ) $charset_collate;";

        // 2. Ticket Messages Table
        $table_messages = self::get_table('messages');
        $sql_messages = "CREATE TABLE $table_messages (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            ticket_id bigint(20) NOT NULL,
            sender_id bigint(20) NOT NULL DEFAULT 0,
            sender_type varchar(10) NOT NULL DEFAULT 'user',
            sender_name varchar(120) DEFAULT '',
            message longtext NOT NULL,
            attachments text DEFAULT NULL,
            is_internal_note tinyint(1) NOT NULL DEFAULT 0,
            is_read tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY ticket_id (ticket_id),
            KEY sender_type (sender_type),
            KEY is_read (is_read)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql_tickets);
        dbDelta($sql_messages);
    }

    /**
     * Helper to get table names
     */
    public static function get_table($name) {
        global $wpdb;
        return $wpdb->prefix . 'dakhl_ticket_' . $name;
    }

    /**
     * Generate unique ticket number (e.g. TK-10482)
     */
    public static function generate_ticket_number() {
        global $wpdb;
        $table = self::get_table('tickets');

        do {
            $number = 'TK-' . mt_rand(10000, 99999);
            $exists = $wpdb->get_var($wpdb->prepare("SELECT id FROM $table WHERE ticket_number = %s", $number));
        } while ($exists);

        return $number;
    }
}
