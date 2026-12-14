<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * مدیریت پایگاه داده و تراکنش‌های امن کیف پول دخل
 * 
 * ویژگی‌ها:
 * - نگهداری دفتر کل ریزتراکنش‌ها
 * - قفل موقت پایگاه داده و تراکنش‌های اتمیک جهت جلوگیری از خطای همزمانی و کسر تکراری
 * - همگام‌سازی مانده حساب با فراداده‌های کاربر برای افزایش سرعت
 * 
 * @package Dakhl
 */
class WalletDB {

    const DB_VERSION = '1.0';

    public static function init() {
        add_action('init', [__CLASS__, 'check_and_create_tables']);
    }

    /**
     * بررسی نسخه و ایجاد جداول مورد نیاز
     */
    public static function check_and_create_tables() {
        $current_version = get_option('dakhl_wallet_db_version', '0');

        if (version_compare($current_version, self::DB_VERSION, '<')) {
            self::create_tables();
            update_option('dakhl_wallet_db_version', self::DB_VERSION);
        }
    }

    /**
     * ساخت جدول اختصاصی تراکنش‌های کیف پول
     */
    private static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();

        $table_name = self::get_table_name();
        $sql = "CREATE TABLE $table_name (
            id bigint(20) NOT NULL AUTO_INCREMENT,
            user_id bigint(20) NOT NULL,
            type varchar(20) NOT NULL,
            amount decimal(15,2) NOT NULL DEFAULT 0.00,
            balance_after decimal(15,2) NOT NULL DEFAULT 0.00,
            action varchar(50) NOT NULL,
            order_id bigint(20) DEFAULT NULL,
            description text DEFAULT NULL,
            created_by bigint(20) DEFAULT 0,
            created_at datetime DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            KEY user_id (user_id),
            KEY type (type),
            KEY action (action),
            KEY order_id (order_id),
            KEY created_at (created_at)
        ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }

    /**
     * نام کامل جدول تراکنش‌های کیف پول
     */
    public static function get_table_name() {
        global $wpdb;
        return $wpdb->prefix . 'dakhl_wallet_transactions';
    }

    /**
     * دریافت موجودی معتبر کاربر
     * 
     * @param int $user_id
     * @return float
     */
    public static function get_balance($user_id) {
        $user_id = absint($user_id);
        if ($user_id <= 0) {
            return 0.00;
        }

        global $wpdb;
        $table_name = self::get_table_name();

        // بررسی آخرین مانده حساب ثبت شده در دفتر کل تراکنش‌ها
        $latest_balance = $wpdb->get_var($wpdb->prepare(
            "SELECT balance_after FROM $table_name WHERE user_id = %d ORDER BY id DESC LIMIT 1",
            $user_id
        ));

        if ($latest_balance !== null) {
            $balance = floatval($latest_balance);
        } else {
            $balance = 0.00;
        }

        // به‌روزرسانی متای کاربر جهت دسترسی فوق‌العاده سریع
        update_user_meta($user_id, '_dakhl_wallet_balance', $balance);

        return $balance;
    }

    /**
     * ثبت تراکنش جدید به صورت اتمیک و کاملاً امن
     * 
     * @param int $user_id شناسه کاربر
     * @param float $amount مبلغ تراکنش (همیشه مثبت)
     * @param string $type نوع تراکنش: 'credit' (واریز) یا 'debit' (برداشت)
     * @param string $action عنوان عملیات: topup, checkout, refund, admin_adjustment, cashback
     * @param int|null $order_id شناسه سفارش ووکامرس در صورت وجود
     * @param string $description توضیح تراکنش
     * @param int $created_by شناسه ثبت‌کننده (کاربر جاری یا مدیر)
     * @return int|\WP_Error شناسه تراکنش یا خطای سیستمی
     */
    public static function add_transaction($user_id, $amount, $type, $action, $order_id = null, $description = '', $created_by = 0) {
        $user_id = absint($user_id);
        $amount  = floatval($amount);

        if ($user_id <= 0) {
            return new \WP_Error('invalid_user', 'شناسه کاربر نامعتبر است.');
        }

        if ($amount <= 0) {
            return new \WP_Error('invalid_amount', 'مبلغ تراکنش باید بزرگتر از صفر باشد.');
        }

        if (!in_array($type, ['credit', 'debit'])) {
            return new \WP_Error('invalid_type', 'نوع تراکنش نامعتبر است.');
        }

        if (empty($created_by)) {
            $created_by = get_current_user_id();
        }

        global $wpdb;
        $table_name = self::get_table_name();

        // شروع تراکنش پایگاه داده جهت امنیت مطلق
        $wpdb->query('START TRANSACTION');

        try {
            // قفل کردن آخرین سطر تراکنش کاربر برای جلوگیری از تغییر همزمان موجودی
            $latest_balance = $wpdb->get_var($wpdb->prepare(
                "SELECT balance_after FROM $table_name WHERE user_id = %d ORDER BY id DESC LIMIT 1 FOR UPDATE",
                $user_id
            ));

            $current_balance = ($latest_balance !== null) ? floatval($latest_balance) : 0.00;

            if ($type === 'debit') {
                if ($current_balance < $amount) {
                    $wpdb->query('ROLLBACK');
                    return new \WP_Error('insufficient_funds', 'موجودی کیف پول برای انجام این تراکنش کافی نیست.');
                }
                $new_balance = $current_balance - $amount;
            } else {
                $new_balance = $current_balance + $amount;
            }

            // گرد کردن تا دو رقم اعشار جهت دقت مالی
            $new_balance = round($new_balance, 2);

            $inserted = $wpdb->insert(
                $table_name,
                [
                    'user_id'       => $user_id,
                    'type'          => $type,
                    'amount'        => $amount,
                    'balance_after' => $new_balance,
                    'action'        => sanitize_key($action),
                    'order_id'      => $order_id ? absint($order_id) : null,
                    'description'   => sanitize_text_field($description),
                    'created_by'    => absint($created_by),
                    'created_at'    => current_time('mysql'),
                ],
                [
                    '%d',
                    '%s',
                    '%f',
                    '%f',
                    '%s',
                    '%d',
                    '%s',
                    '%d',
                    '%s'
                ]
            );

            if ($inserted === false) {
                $wpdb->query('ROLLBACK');
                return new \WP_Error('db_insert_failed', 'خطا در ثبت سند تراکنش در پایگاه داده.');
            }

            $transaction_id = $wpdb->insert_id;

            // ثبت موفق؛ تایید و اعمال نهایی در پایگاه داده
            $wpdb->query('COMMIT');

            // به‌روزرسانی حافظه متای کاربر
            update_user_meta($user_id, '_dakhl_wallet_balance', $new_balance);

            do_action('dakhl_wallet_transaction_created', $transaction_id, $user_id, $type, $amount, $new_balance, $action);

            return $transaction_id;

        } catch (\Exception $e) {
            $wpdb->query('ROLLBACK');
            return new \WP_Error('transaction_exception', $e->getMessage());
        }
    }

    /**
     * دریافت لیست تراکنش‌های یک کاربر
     * 
     * @param int $user_id
     * @param array $args
     * @return array
     */
    public static function get_transactions($user_id, $args = []) {
        global $wpdb;
        $table_name = self::get_table_name();

        $defaults = [
            'limit'  => 20,
            'offset' => 0,
            'type'   => '',
            'order'  => 'DESC',
        ];

        $args = wp_parse_args($args, $defaults);
        $user_id = absint($user_id);

        $where = "WHERE user_id = " . $user_id;

        if (!empty($args['type']) && in_array($args['type'], ['credit', 'debit'])) {
            $where .= $wpdb->prepare(" AND type = %s", $args['type']);
        }

        $order = (strtoupper($args['order']) === 'ASC') ? 'ASC' : 'DESC';
        $limit = absint($args['limit']);
        $offset = absint($args['offset']);

        $sql = "SELECT * FROM $table_name $where ORDER BY id $order LIMIT $limit OFFSET $offset";
        return $wpdb->get_results($sql);
    }

    /**
     * دریافت تعداد کل تراکنش‌های یک کاربر
     * 
     * @param int $user_id
     * @return int
     */
    public static function count_transactions($user_id) {
        global $wpdb;
        $table_name = self::get_table_name();
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(id) FROM $table_name WHERE user_id = %d",
            absint($user_id)
        ));
    }

    /**
     * مجموع مبالغ واریز شده به کیف پول کاربر (شارژها و پاداش‌ها)
     * 
     * @param int $user_id
     * @return float
     */
    public static function get_total_credit($user_id) {
        global $wpdb;
        $table_name = self::get_table_name();
        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(amount) FROM $table_name WHERE user_id = %d AND type = 'credit'",
            absint($user_id)
        ));
        return floatval($total);
    }

    /**
     * مجموع مبالغ خرج شده از کیف پول کاربر (خریدهای انجام شده)
     * 
     * @param int $user_id
     * @return float
     */
    public static function get_total_spent($user_id) {
        global $wpdb;
        $table_name = self::get_table_name();
        $total = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(amount) FROM $table_name WHERE user_id = %d AND type = 'debit' AND action = 'checkout'",
            absint($user_id)
        ));
        return floatval($total);
    }

    /**
     * دریافت تمام تراکنش‌ها برای پنل مدیریت با قابلیت فیلتر و جستجو
     * 
     * @param array $args
     * @return array ['transactions' => array, 'total' => int]
     */
    public static function get_all_transactions($args = []) {
        global $wpdb;
        $table_name = self::get_table_name();

        $defaults = [
            'limit'   => 20,
            'offset'  => 0,
            'user_id' => 0,
            'type'    => '',
            'action'  => '',
            'search'  => '',
        ];

        $args = wp_parse_args($args, $defaults);
        $where = ["1=1"];

        if (!empty($args['user_id'])) {
            $where[] = $wpdb->prepare("user_id = %d", absint($args['user_id']));
        }

        if (!empty($args['type']) && in_array($args['type'], ['credit', 'debit'])) {
            $where[] = $wpdb->prepare("type = %s", $args['type']);
        }

        if (!empty($args['action'])) {
            $where[] = $wpdb->prepare("action = %s", sanitize_key($args['action']));
        }

        if (!empty($args['search'])) {
            $search = '%' . $wpdb->esc_like(sanitize_text_field($args['search'])) . '%';
            $where[] = $wpdb->prepare("(description LIKE %s OR order_id LIKE %s)", $search, $search);
        }

        $where_sql = implode(' AND ', $where);
        $limit     = absint($args['limit']);
        $offset    = absint($args['offset']);

        $total = (int) $wpdb->get_var("SELECT COUNT(id) FROM $table_name WHERE $where_sql");
        $results = $wpdb->get_results("SELECT * FROM $table_name WHERE $where_sql ORDER BY id DESC LIMIT $limit OFFSET $offset");

        return [
            'transactions' => $results,
            'total'        => $total,
        ];
    }
}
