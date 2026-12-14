<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dakhl Real-Time & Secure Online Users Tracker
 * 
 * Provides atomic, deduplicated, and high-performance tracking for online users,
 * strictly separating registered members from guest visitors without security flaws.
 */
class OnlineTracker {

    const DB_VERSION        = '1.0';
    const DEFAULT_CUTOFF    = 300; // 300 seconds (5 minutes) standard active window
    const GUEST_COOKIE_NAME = 'dakhl_online_token';

    /**
     * Initialize Tracker
     */
    public static function init() {
        // Ensure table exists
        add_action('init', [__CLASS__, 'check_and_create_tables'], 5);

        // Auto-track on regular page loads (both frontend and admin)
        add_action('template_redirect', [__CLASS__, 'on_template_redirect'], 5);
        add_action('admin_init', [__CLASS__, 'on_admin_init'], 5);

        // AJAX endpoints for client heartbeat tracking
        add_action('wp_ajax_dakhl_track_online', [__CLASS__, 'ajax_track_online']);
        add_action('wp_ajax_nopriv_dakhl_track_online', [__CLASS__, 'ajax_track_online']);

        // AJAX endpoints for client offline / tab close tracking (sendBeacon)
        add_action('wp_ajax_dakhl_track_offline', [__CLASS__, 'ajax_track_offline']);
        add_action('wp_ajax_nopriv_dakhl_track_offline', [__CLASS__, 'ajax_track_offline']);

        // Admin AJAX endpoint for live stats & user stream
        add_action('wp_ajax_dakhl_get_online_users_stats', [__CLASS__, 'ajax_get_online_stats']);
    }

    /**
     * Handle page load tracking on frontend
     */
    public static function on_template_redirect() {
        if (wp_doing_ajax() || (defined('DOING_CRON') && DOING_CRON) || (defined('REST_REQUEST') && REST_REQUEST)) {
            return;
        }
        self::track_activity();
    }

    /**
     * Handle page load tracking on admin
     */
    public static function on_admin_init() {
        if (wp_doing_ajax() || (defined('DOING_CRON') && DOING_CRON)) {
            return;
        }
        self::track_activity();
    }

    /**
     * Get Database Table Name
     */
    public static function get_table_name() {
        global $wpdb;
        return $wpdb->prefix . 'dakhl_online_users';
    }

    /**
     * Check and create database table if missing
     */
    public static function check_and_create_tables() {
        $installed_ver = get_option('dakhl_online_tracker_db_ver', '0');
        if (version_compare($installed_ver, self::DB_VERSION, '<')) {
            self::create_tables();
            update_option('dakhl_online_tracker_db_ver', self::DB_VERSION);
        }
    }

    /**
     * Create the database table with optimal indexes
     */
    private static function create_tables() {
        global $wpdb;
        $table_name = self::get_table_name();
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE {$table_name} (
            id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
            tracker_key varchar(100) NOT NULL,
            user_id bigint(20) unsigned NOT NULL DEFAULT 0,
            user_name varchar(100) NOT NULL DEFAULT '',
            user_role varchar(50) NOT NULL DEFAULT 'guest',
            ip_hash varchar(100) NOT NULL DEFAULT '',
            current_url varchar(255) NOT NULL DEFAULT '',
            last_activity datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY  (id),
            UNIQUE KEY uq_tracker_key (tracker_key),
            KEY idx_last_activity (last_activity),
            KEY idx_user_id (user_id)
        ) {$charset_collate};";

        require_once ABSPATH . 'wp-admin/includes/upgrade.php';
        dbDelta($sql);
    }

    /**
     * Check if the incoming request is from a search engine bot / crawler
     */
    public static function is_bot() {
        if (empty($_SERVER['HTTP_USER_AGENT'])) {
            return true;
        }

        $user_agent = strtolower($_SERVER['HTTP_USER_AGENT']);
        $bot_patterns = [
            'bot', 'crawl', 'spider', 'slurp', 'googlebot', 'bingbot', 'yandex',
            'duckduckgo', 'baidu', 'semrush', 'ahrefs', 'mj12bot', 'curl', 'python',
            'wget', 'lighthouse', 'chrome-lighthouse', 'headlesschrome', 'facebookexternalhit',
            'uptime', 'pingdom', 'screaming frog'
        ];

        foreach ($bot_patterns as $pattern) {
            if (strpos($user_agent, $pattern) !== false) {
                return true;
            }
        }

        return false;
    }

    /**
     * Resolve and validate client IP safely
     */
    public static function get_client_ip() {
        $ip = '';

        if (!empty($_SERVER['HTTP_CF_CONNECTING_IP'])) {
            $ip = $_SERVER['HTTP_CF_CONNECTING_IP'];
        } elseif (!empty($_SERVER['HTTP_X_REAL_IP'])) {
            $ip = $_SERVER['HTTP_X_REAL_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            $ip = trim($parts[0]);
        } elseif (!empty($_SERVER['REMOTE_ADDR'])) {
            $ip = $_SERVER['REMOTE_ADDR'];
        }

        $ip = filter_var($ip, FILTER_VALIDATE_IP);
        return $ip ? $ip : '127.0.0.1';
    }

    /**
     * Generate secure HMAC hash of IP for privacy compliance
     */
    public static function get_ip_hash() {
        $ip = self::get_client_ip();
        return hash_hmac('sha256', $ip, wp_salt('auth'));
    }

    /**
     * Get or initialize guest token from cookie / client request
     */
    public static function get_guest_token() {
        $token = '';

        if (!empty($_COOKIE[self::GUEST_COOKIE_NAME])) {
            $cookie_val = sanitize_text_field($_COOKIE[self::GUEST_COOKIE_NAME]);
            if (preg_match('/^[a-zA-Z0-9_-]{16,64}$/', $cookie_val)) {
                $token = $cookie_val;
            }
        }

        if (empty($token) && !empty($_POST['guest_token'])) {
            $post_val = sanitize_text_field($_POST['guest_token']);
            if (preg_match('/^[a-zA-Z0-9_-]{16,64}$/', $post_val)) {
                $token = $post_val;
            }
        }

        if (empty($token)) {
            $token = bin2hex(random_bytes(16));
            $_COOKIE[self::GUEST_COOKIE_NAME] = $token;
            if (!headers_sent()) {
                $secure = is_ssl();
                $cookie_path = !empty(COOKIEPATH) ? COOKIEPATH : '/';
                @setcookie(self::GUEST_COOKIE_NAME, $token, time() + 86400 * 30, $cookie_path, '', $secure, false);
            }
        }

        return $token;
    }

    /**
     * Record or update online user activity (Heartbeat)
     *
     * @param string $current_url
     * @return bool
     */
    public static function track_activity($current_url = '') {
        // Disregard bots completely
        if (self::is_bot()) {
            return false;
        }

        global $wpdb;
        $table_name = self::get_table_name();

        $user_id   = 0;
        $user_name = '';
        $user_role = 'guest';

        if (is_user_logged_in()) {
            $current_user = wp_get_current_user();
            $user_id   = $current_user->ID;
            $user_name = $current_user->display_name ? $current_user->display_name : $current_user->user_login;
            $user_role = !empty($current_user->roles) ? reset($current_user->roles) : 'customer';
            $tracker_key = 'user_' . $user_id;

            // If the user previously had a guest token in this browser, purge their old guest record
            if (!empty($_COOKIE[self::GUEST_COOKIE_NAME])) {
                $old_token = sanitize_text_field($_COOKIE[self::GUEST_COOKIE_NAME]);
                $old_key   = 'guest_' . hash_hmac('sha256', $old_token, wp_salt('auth'));
                $wpdb->delete($table_name, ['tracker_key' => $old_key]);
            }
        } else {
            $guest_token = self::get_guest_token();
            $tracker_key = 'guest_' . hash_hmac('sha256', $guest_token, wp_salt('auth'));
            $user_name   = __('کاربر مهمان', 'dakhl');
            $user_role   = 'guest';
        }

        // Sanitize URL
        if (empty($current_url)) {
            $current_url = isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        }
        $current_url = esc_url_raw($current_url);
        if (strlen($current_url) > 250) {
            $current_url = substr($current_url, 0, 250);
        }

        $ip_hash = self::get_ip_hash();
        $now = current_time('mysql');

        // Debounce: prevent duplicate queries within 60 seconds for same tracker key
        $transient_key = 'dakhl_online_db_' . md5($tracker_key);
        if (get_transient($transient_key)) {
            return true;
        }
        set_transient($transient_key, 1, 60);

        // Atomic Upsert
        $sql = $wpdb->prepare(
            "INSERT INTO {$table_name} 
            (tracker_key, user_id, user_name, user_role, ip_hash, current_url, last_activity)
            VALUES (%s, %d, %s, %s, %s, %s, %s)
            ON DUPLICATE KEY UPDATE 
            user_id = VALUES(user_id),
            user_name = VALUES(user_name),
            user_role = VALUES(user_role),
            current_url = VALUES(current_url),
            last_activity = VALUES(last_activity)",
            $tracker_key,
            $user_id,
            $user_name,
            $user_role,
            $ip_hash,
            $current_url,
            $now
        );

        $result = $wpdb->query($sql);

        // Cleanup expired records with 1-in-100 probability
        if (mt_rand(1, 100) === 1) {
            self::cleanup_expired_records();
        }

        return $result !== false;
    }

    /**
     * Delete records inactive for more than 2 minutes
     */
    public static function cleanup_expired_records() {
        global $wpdb;
        $table_name = self::get_table_name();
        $expired_cutoff = date('Y-m-d H:i:s', current_time('timestamp') - 120); // 2 minutes ago
        $wpdb->query($wpdb->prepare("DELETE FROM {$table_name} WHERE last_activity < %s", $expired_cutoff));
    }

    /**
     * AJAX Heartbeat handler from frontend visitors
     */
    public static function ajax_track_online() {
        check_ajax_referer('dakhl_nonce', 'nonce');

        $current_url = isset($_POST['current_url']) ? sanitize_text_field($_POST['current_url']) : '';
        self::track_activity($current_url);

        wp_send_json_success([
            'tracked' => true,
            'token'   => self::get_guest_token(),
        ]);
    }

    /**
     * AJAX handler when user unloads / closes tab or browser (via sendBeacon)
     */
    public static function ajax_track_offline() {
        $nonce = isset($_POST['nonce']) ? sanitize_text_field($_POST['nonce']) : '';
        if (!wp_verify_nonce($nonce, 'dakhl_nonce') && !wp_verify_nonce($nonce, 'dakhl_admin_nonce')) {
            wp_send_json_error(['message' => 'Invalid nonce'], 403);
        }

        global $wpdb;
        $table_name = self::get_table_name();

        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
            $wpdb->delete($table_name, ['tracker_key' => 'user_' . $user_id]);
        } else {
            $guest_token = isset($_POST['guest_token']) ? sanitize_text_field($_POST['guest_token']) : '';
            if (empty($guest_token) && !empty($_COOKIE[self::GUEST_COOKIE_NAME])) {
                $guest_token = sanitize_text_field($_COOKIE[self::GUEST_COOKIE_NAME]);
            }
            if (!empty($guest_token) && preg_match('/^[a-zA-Z0-9_-]{16,64}$/', $guest_token)) {
                $tracker_key = 'guest_' . hash_hmac('sha256', $guest_token, wp_salt('auth'));
                $wpdb->delete($table_name, ['tracker_key' => $tracker_key]);
            }
        }

        wp_send_json_success(['offline' => true]);
    }

    /**
     * Human readable role label in Persian
     */
    public static function get_localized_role($role) {
        $roles = [
            'administrator' => __('مدیر کل', 'dakhl'),
            'editor'        => __('ویرایشگر', 'dakhl'),
            'author'        => __('نویسنده', 'dakhl'),
            'contributor'   => __('مشارکت‌کننده', 'dakhl'),
            'subscriber'    => __('مشترک', 'dakhl'),
            'customer'      => __('مشتری', 'dakhl'),
            'shop_manager'  => __('مدیر فروشگاه', 'dakhl'),
            'guest'         => __('مهمان', 'dakhl'),
        ];
        return isset($roles[$role]) ? $roles[$role] : $role;
    }

    /**
     * Calculate human-readable Persian time diff
     */
    public static function get_persian_time_diff($datetime_str) {
        $timestamp = strtotime($datetime_str);
        $diff = max(0, current_time('timestamp') - $timestamp);

        if ($diff < 15) {
            return __('چند ثانیه پیش', 'dakhl');
        } elseif ($diff < 60) {
            return sprintf(__('%d ثانیه پیش', 'dakhl'), $diff);
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return sprintf(__('%d دقیقه پیش', 'dakhl'), $mins);
        } else {
            $hours = floor($diff / 3600);
            return sprintf(__('%d ساعت پیش', 'dakhl'), $hours);
        }
    }

    /**
     * Get real-time stats separated by registered vs guest
     *
     * @param int $cutoff_seconds
     * @return array
     */
    public static function get_stats($cutoff_seconds = self::DEFAULT_CUTOFF) {
        global $wpdb;
        $table_name = self::get_table_name();

        // Calculate cutoff timestamp in site's timezone
        $cutoff_time = date('Y-m-d H:i:s', current_time('timestamp') - $cutoff_seconds);

        // Deduplicated Registered count (user_id > 0)
        $registered = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(DISTINCT user_id) FROM {$table_name} 
             WHERE last_activity >= %s AND user_id > 0",
            $cutoff_time
        ));

        // Deduplicated Guest count (user_id = 0)
        $guests = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$table_name} 
             WHERE last_activity >= %s AND user_id = 0",
            $cutoff_time
        ));

        $total = $registered + $guests;
        $ratio_registered = ($total > 0) ? round(($registered / $total) * 100) : 0;
        $ratio_guests     = ($total > 0) ? (100 - $ratio_registered) : 0;

        // Fetch recent active online stream (up to 25 records)
        $recent_rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$table_name} 
             WHERE last_activity >= %s 
             ORDER BY last_activity DESC 
             LIMIT 25",
            $cutoff_time
        ));

        $recent_users = [];
        if (!empty($recent_rows)) {
            foreach ($recent_rows as $row) {
                $is_registered = ($row->user_id > 0);
                $avatar_url = '';

                if ($is_registered) {
                    $avatar_url = get_avatar_url($row->user_id, ['size' => 64]);
                }

                $page_title = $row->current_url;
                if ($row->current_url === '/' || empty($row->current_url) || $row->current_url === '/dakhl/') {
                    $page_title = __('صفحه اصلی', 'dakhl');
                } elseif (strpos($row->current_url, 'page=dakhl-settings') !== false) {
                    $page_title = __('تنظیمات رخسار', 'dakhl');
                } elseif (strpos($row->current_url, 'wp-admin') !== false) {
                    $page_title = __('پیشخوان مدیریت', 'dakhl');
                }

                $recent_users[] = [
                    'id'            => (int) $row->id,
                    'user_id'       => (int) $row->user_id,
                    'name'          => esc_html($row->user_name),
                    'is_registered' => $is_registered,
                    'role_slug'     => esc_attr($row->user_role),
                    'role_label'    => esc_html(self::get_localized_role($row->user_role)),
                    'avatar'        => esc_url($avatar_url),
                    'url'           => esc_url($row->current_url),
                    'url_display'   => esc_html($page_title),
                    'last_active'   => self::get_persian_time_diff($row->last_activity),
                    'time_raw'      => $row->last_activity,
                ];
            }
        }

        return [
            'total'            => $total,
            'registered'       => $registered,
            'guests'           => $guests,
            'ratio_registered' => $ratio_registered,
            'ratio_guests'     => $ratio_guests,
            'cutoff_seconds'   => $cutoff_seconds,
            'recent_users'     => $recent_users,
            'timestamp'        => current_time('H:i:s'),
        ];
    }

    /**
     * AJAX endpoint for Admin Dashboard Stats
     */
    public static function ajax_get_online_stats() {
        check_ajax_referer('dakhl_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error([
                'message' => __('دسترسی غیرمجاز. فقط مدیران سایت مجاز به مشاهده آمار هستند.', 'dakhl')
            ], 403);
        }

        // Active admin inspecting the stats is online!
        self::track_activity(admin_url('admin.php?page=dakhl-settings'));

        $cutoff = isset($_POST['cutoff']) ? absint($_POST['cutoff']) : self::DEFAULT_CUTOFF;
        if ($cutoff < 30 || $cutoff > 1800) {
            $cutoff = self::DEFAULT_CUTOFF;
        }

        $stats = self::get_stats($cutoff);
        wp_send_json_success($stats);
    }
}
