<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Main Ticketing Core Class
 * Handles WooCommerce endpoint, frontend template loading, and helper methods.
 */
class Ticketing {

    const ENDPOINT = 'tickets';

    public static function init() {
        $instance = new self();
        add_action('init', [$instance, 'add_account_endpoint']);
        add_filter('query_vars', [$instance, 'add_query_vars'], 0);
        add_filter('woocommerce_account_menu_items', [$instance, 'add_account_menu_item'], 30);
        add_action('woocommerce_account_' . self::ENDPOINT . '_endpoint', [$instance, 'render_account_page']);
        add_action('wp_enqueue_scripts', [$instance, 'enqueue_frontend_assets'], 50);
    }

    public static function is_enabled() {
        return Helper::get_option('ticketing_enable', '1') === '1';
    }

    /**
     * Add endpoint in WooCommerce My Account
     */
    public function add_account_endpoint() {
        add_rewrite_endpoint(self::ENDPOINT, EP_ROOT | EP_PAGES);

        if (get_option('dakhl_tickets_endpoint_flushed') !== '1') {
            flush_rewrite_rules(false);
            update_option('dakhl_tickets_endpoint_flushed', '1');
        }
    }

    public function add_query_vars($vars) {
        $vars[] = self::ENDPOINT;
        return $vars;
    }

    /**
     * Add Tickets link to My Account navigation
     */
    public function add_account_menu_item($items) {
        if (!self::is_enabled()) {
            return $items;
        }

        $new_items = [];
        $inserted = false;

        foreach ($items as $key => $label) {
            // Insert before customer-logout
            if ($key === 'customer-logout' && !$inserted) {
                $new_items[self::ENDPOINT] = __('تیکت‌های پشتیبانی', 'dakhl');
                $inserted = true;
            }
            $new_items[$key] = $label;
        }

        if (!$inserted) {
            $new_items[self::ENDPOINT] = __('تیکت‌های پشتیبانی', 'dakhl');
        }

        return $new_items;
    }

    /**
     * Enqueue CSS & JS for Ticketing
     */
    public function enqueue_frontend_assets() {
        if (!class_exists('WooCommerce') || !is_account_page()) {
            return;
        }

        if (!self::is_enabled()) {
            return;
        }

        wp_enqueue_style(
            'dakhl-ticketing',
            get_template_directory_uri() . '/assets/css/ticketing.css',
            [],
            time()
        );

        // Inject dynamic custom colors from OptionsPanel
        $custom_css = self::get_custom_css();
        if (!empty($custom_css)) {
            wp_add_inline_style('dakhl-ticketing', $custom_css);
        }

        wp_enqueue_script(
            'dakhl-ticketing',
            get_template_directory_uri() . '/assets/js/ticketing.js',
            ['jquery'],
            time(),
            true
        );

        wp_localize_script('dakhl-ticketing', 'dakhl_ticketing_data', [
            'ajax_url'     => admin_url('admin-ajax.php'),
            'nonce'        => wp_create_nonce('dakhl_ticketing_nonce'),
            'endpoint_url' => wc_get_account_endpoint_url(self::ENDPOINT),
            'max_file_size'=> intval(Helper::get_option('ticketing_max_file_size', '10')) * 1024 * 1024,
            'i18n'         => [
                'sending'          => __('در حال ارسال...', 'dakhl'),
                'empty_msg'        => __('لطفاً متن پیام را وارد کنید.', 'dakhl'),
                'upload_failed'    => __('خطا در آپلود فایل.', 'dakhl'),
                'confirm_close'    => __('آیا از بستن این تیکت اطمینان دارید؟', 'dakhl'),
                'ticket_closed'    => __('تیکت با موفقیت بسته شد.', 'dakhl'),
                'rate_success'     => __('با تشکر! امتیاز شما با موفقیت ثبت شد.', 'dakhl')
            ]
        ]);
    }

    /**
     * Render ticketing page template in My Account
     */
    public function render_account_page() {
        if (!is_user_logged_in()) {
            echo '<div class="woocommerce-info">' . esc_html__('برای مشاهده تیکت‌های پشتیبانی لطفاً ابتدا وارد حساب کاربری خود شوید.', 'dakhl') . '</div>';
            return;
        }

        // Look for template in theme
        $template = locate_template('woocommerce/myaccount/tickets.php');
        if ($template) {
            include $template;
        } else {
            echo '<p>' . esc_html__('قالب صفحه تیکتینگ یافت نشد.', 'dakhl') . '</p>';
        }
    }

    /**
     * Get dynamic custom CSS from theme settings
     */
    public static function get_custom_css() {
        $preset = Helper::get_option('ticketing_preset', 'ocean');
        $accent_color    = Helper::get_option('ticketing_accent_color', '#0ea5e9');
        $user_bubble_bg  = Helper::get_option('ticketing_user_bubble_bg', '#0ea5e9');
        $user_bubble_txt = Helper::get_option('ticketing_user_bubble_txt', '#ffffff');
        $admin_bubble_bg = Helper::get_option('ticketing_admin_bubble_bg', '#f1f5f9');
        $admin_bubble_txt= Helper::get_option('ticketing_admin_bubble_txt', '#0f172a');
        $bubble_radius   = Helper::get_option('ticketing_bubble_radius', '18');

        return "
        :root {
            --dakhl-tk-accent: {$accent_color};
            --dakhl-tk-user-bg: {$user_bubble_bg};
            --dakhl-tk-user-txt: {$user_bubble_txt};
            --dakhl-tk-admin-bg: {$admin_bubble_bg};
            --dakhl-tk-admin-txt: {$admin_bubble_txt};
            --dakhl-tk-radius: {$bubble_radius}px;
        }";
    }

    /**
     * Available departments
     */
    public static function get_departments() {
        $raw = Helper::get_option('ticketing_departments', '');
        if (!empty($raw)) {
            $lines = explode("\n", str_replace("\r", "", $raw));
            $departments = [];
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                if (strpos($line, ':') !== false) {
                    list($key, $title) = explode(':', $line, 2);
                    $departments[trim($key)] = trim($title);
                } else {
                    $departments[sanitize_title($line)] = $line;
                }
            }
            if (!empty($departments)) {
                return $departments;
            }
        }

        return [
            'support' => __('پشتیبانی فنی', 'dakhl'),
            'sales'   => __('واحد مالی و فروش', 'dakhl'),
            'orders'  => __('پیگیری سفارشات و ارسال', 'dakhl'),
            'general' => __('مشاوره خرید و امور عمومی', 'dakhl')
        ];
    }

    /**
     * Available priorities
     */
    public static function get_priorities() {
        return [
            'low'    => ['label' => __('کم', 'dakhl'), 'color' => '#64748b', 'bg' => '#f1f5f9'],
            'medium' => ['label' => __('متوسط', 'dakhl'), 'color' => '#0284c7', 'bg' => '#e0f2fe'],
            'high'   => ['label' => __('بالا', 'dakhl'), 'color' => '#d97706', 'bg' => '#fef3c7'],
            'urgent' => ['label' => __('فوری', 'dakhl'), 'color' => '#dc2626', 'bg' => '#fee2e2']
        ];
    }

    /**
     * Available statuses
     */
    public static function get_statuses() {
        return [
            'open'           => ['label' => __('باز / جدید', 'dakhl'), 'color' => '#2563eb', 'bg' => '#dbeafe'],
            'waiting_admin'  => ['label' => __('در انتظار پاسخ پشتیبان', 'dakhl'), 'color' => '#d97706', 'bg' => '#fef3c7'],
            'answered'       => ['label' => __('پاسخ داده شده', 'dakhl'), 'color' => '#059669', 'bg' => '#d1fae5'],
            'customer_reply' => ['label' => __('پاسخ مشتری', 'dakhl'), 'color' => '#7c3aed', 'bg' => '#ede9fe'],
            'in_progress'    => ['label' => __('در حال بررسی', 'dakhl'), 'color' => '#0284c7', 'bg' => '#e0f2fe'],
            'closed'         => ['label' => __('بسته شده', 'dakhl'), 'color' => '#64748b', 'bg' => '#f1f5f9']
        ];
    }

    /**
     * Status badge HTML
     */
    public static function get_status_badge($status) {
        $statuses = self::get_statuses();
        $info = $statuses[$status] ?? ['label' => $status, 'color' => '#64748b', 'bg' => '#f1f5f9'];
        return sprintf(
            '<span class="dakhl-tk-badge dakhl-tk-status-%s" style="color:%s; background:%s;">%s</span>',
            esc_attr($status),
            esc_attr($info['color']),
            esc_attr($info['bg']),
            esc_html($info['label'])
        );
    }

    /**
     * Priority badge HTML
     */
    public static function get_priority_badge($priority) {
        $priorities = self::get_priorities();
        $info = $priorities[$priority] ?? ['label' => $priority, 'color' => '#64748b', 'bg' => '#f1f5f9'];
        return sprintf(
            '<span class="dakhl-tk-badge dakhl-tk-priority-%s" style="color:%s; background:%s;">%s</span>',
            esc_attr($priority),
            esc_attr($info['color']),
            esc_attr($info['bg']),
            esc_html($info['label'])
        );
    }

    /**
     * Department title helper
     */
    public static function get_department_title($dep) {
        $deps = self::get_departments();
        return $deps[$dep] ?? $dep;
    }

    /**
     * Format Persian Date / Relative Time
     */
    public static function format_date($datetime) {
        if (empty($datetime)) return '—';
        $timestamp = strtotime($datetime);

        if (function_exists('jdate')) {
            return jdate('j F Y - H:i', $timestamp);
        }

        return date_i18n('Y/m/d - H:i', $timestamp);
    }

    /**
     * Format Human Relative Time
     */
    public static function time_ago($datetime) {
        if (empty($datetime)) return '';
        $timestamp = strtotime($datetime);
        $diff = time() - $timestamp;

        if ($diff < 60) {
            return __('چند لحظه پیش', 'dakhl');
        } elseif ($diff < 3600) {
            $mins = round($diff / 60);
            return sprintf(__('%s دقیقه پیش', 'dakhl'), Helper::to_persian_num($mins));
        } elseif ($diff < 86400) {
            $hours = round($diff / 3600);
            return sprintf(__('%s ساعت پیش', 'dakhl'), Helper::to_persian_num($hours));
        } elseif ($diff < 604800) {
            $days = round($diff / 86400);
            return sprintf(__('%s روز پیش', 'dakhl'), Helper::to_persian_num($days));
        }

        if (function_exists('jdate')) {
            return jdate('j F Y', $timestamp);
        }

        return date_i18n('Y/m/d', $timestamp);
    }

    /**
     * Get unread count for current user
     */
    public static function get_user_unread_count($user_id) {
        global $wpdb;
        $table_tickets  = TicketingDB::get_table('tickets');
        $table_messages = TicketingDB::get_table('messages');

        $count = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(m.id) 
            FROM $table_messages m
            INNER JOIN $table_tickets t ON m.ticket_id = t.id
            WHERE t.user_id = %d
              AND m.sender_type = 'admin'
              AND m.is_internal_note = 0
              AND m.is_read = 0
        ", $user_id));

        return intval($count);
    }

    /**
     * Get user active tickets count
     */
    public static function get_user_active_count($user_id) {
        global $wpdb;
        $table = TicketingDB::get_table('tickets');
        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(id) FROM $table WHERE user_id = %d AND status != 'closed'",
            $user_id
        )));
    }

    /**
     * Get total tickets count for user
     */
    public static function get_user_total_count($user_id) {
        global $wpdb;
        $table = TicketingDB::get_table('tickets');
        return intval($wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(id) FROM $table WHERE user_id = %d",
            $user_id
        )));
    }

    /**
     * Get user's latest ticket
     */
    public static function get_user_latest_ticket($user_id) {
        global $wpdb;
        $table = TicketingDB::get_table('tickets');
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE user_id = %d ORDER BY updated_at DESC LIMIT 1",
            $user_id
        ));
    }
}
