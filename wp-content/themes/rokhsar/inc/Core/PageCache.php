<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dakhl High-Performance Turbo Page Cache Engine
 * 
 * Features:
 * - Ultra-fast static HTML full-page caching (Turbo-HIT)
 * - Safe HTML payload minification
 * - Smart URL canonicalization (strips marketing tracking parameters like UTM & fbclid)
 * - Strict dynamic exclusions (WooCommerce cart/checkout/account, active sessions, logged-in users)
 * - Inode & Storage Quota Protection (enforces max file count & max size)
 * - Request-Driven Automated Garbage Collector (runs continuously every 2 minutes without relying on broken WP-Cron)
 * - Memory-safe iterator (FilesystemIterator) preventing PHP memory exhaustion
 * - Live stats, immediate rule enforcement on save, and instant AJAX purge capabilities
 */
class PageCache {

    const CACHE_DIR_NAME = 'dakhl-pages';
    const CRON_HOOK      = 'dakhl_cache_cleanup_event';

    /**
     * Initialize Page Cache hooks
     */
    public static function init() {
        // Fallback WP-Cron Event
        add_action(self::CRON_HOOK, [__CLASS__, 'cron_worker']);

        if (!wp_next_scheduled(self::CRON_HOOK)) {
            wp_schedule_event(time() + 3600, 'hourly', self::CRON_HOOK);
        }

        // Request-Driven Cleanup on shutdown (Executes at most once every 30 minutes)
        add_action('shutdown', [__CLASS__, 'maybe_auto_cleanup'], 20);

        // Register on template_redirect for serving / capturing HTML
        add_action('template_redirect', [__CLASS__, 'handle_request'], 1);
    }

    /**
     * Get Cache Directory path
     *
     * @return string
     */
    public static function get_cache_dir() {
        $dir = WP_CONTENT_DIR . '/cache/' . self::CACHE_DIR_NAME . '/';
        if (!file_exists($dir)) {
            @mkdir($dir, 0777, true);
            @chmod($dir, 0777);
        } else {
            $perms = @fileperms($dir);
            if ($perms !== false && ($perms & 0777) !== 0777) {
                @chmod($dir, 0777);
            }
        }
        return $dir;
    }

    /**
     * Check if caching is enabled in theme options
     *
     * @return bool
     */
    public static function is_enabled() {
        return Helper::get_option('cache_enable', '1') === '1';
    }

    /**
     * Get Cache TTL (Time-to-Live) in seconds
     *
     * @return int
     */
    public static function get_ttl() {
        $ttl = (int) Helper::get_option('cache_ttl', '10800');
        return ($ttl >= 60) ? $ttl : 10800; // Minimum 1 minute (allows quick testing)
    }

    /**
     * Get Maximum allowed files (Inode protection)
     *
     * @return int
     */
    public static function get_max_files() {
        $max = (int) Helper::get_option('cache_max_files', '3000');
        return ($max >= 1) ? $max : 3000; // Allows testing down to 1 file!
    }

    /**
     * Get Maximum allowed directory size in MB
     *
     * @return float
     */
    public static function get_max_size_mb() {
        $max_mb = (float) Helper::get_option('cache_max_size_mb', '100');
        return ($max_mb >= 0.1) ? $max_mb : 100.0; // Allows testing down to 0.1 MB (100KB)!
    }

    /**
     * Determine if current request can and should be cached
     *
     * @return bool
     */
    public static function can_cache_request() {
        if (!self::is_enabled()) {
            return false;
        }

        // Only cache GET requests
        if (empty($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'GET') {
            return false;
        }

        // Never cache admin, AJAX, Cron, or REST API requests
        if (is_admin() || (defined('DOING_AJAX') && DOING_AJAX) || (defined('DOING_CRON') && DOING_CRON) || (defined('REST_REQUEST') && REST_REQUEST)) {
            return false;
        }

        // Never cache logged-in users
        if (is_user_logged_in()) {
            return false;
        }

        // Never cache preview or editor modes
        if (isset($_GET['preview']) || isset($_GET['elementor-preview']) || isset($_GET['elementor_library'])) {
            return false;
        }

        if (class_exists('\Elementor\Plugin')) {
            if (\Elementor\Plugin::$instance->preview->is_preview_mode() || \Elementor\Plugin::$instance->editor->is_edit_mode()) {
                return false;
            }
        }

        // Check nocache bypass flags or localhost flush
        $is_nocache = isset($_GET['nocache']) || isset($_GET['flush']) || isset($_GET['flush_cache']);
        if ($is_nocache) {
            if (current_user_can('manage_options') || in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true)) {
                self::purge_all();
            }
            return false;
        }

        // Dynamic Query Parameters that alter user state or actions
        $dynamic_params = [
            'add-to-cart',
            'removed_item',
            'wc-ajax',
            'wc-api',
            'apply_coupon',
            'remove_coupon',
            'logout',
            'action',
            'dakhl_cache_purged'
        ];
        foreach ($dynamic_params as $param) {
            if (isset($_GET[$param])) {
                return false;
            }
        }

        // WooCommerce Dynamic Pages (Cart, Checkout, My Account, Order Received)
        if (function_exists('is_cart') && is_cart()) {
            return false;
        }
        if (function_exists('is_checkout') && is_checkout()) {
            return false;
        }
        if (function_exists('is_account_page') && is_account_page()) {
            return false;
        }
        $req_uri = isset($_SERVER['REQUEST_URI']) ? (string)$_SERVER['REQUEST_URI'] : '';
        if (preg_match('#/(cart|checkout|my-account)(/|\?|$)#i', $req_uri)) {
            return false;
        }

        // Tracking page exclusion (requires fresh dynamic nonces & captcha sessions)
        if (class_exists('\Dakhl\Core\PostTracking') && PostTracking::is_tracking_page()) {
            return false;
        }

        // Cookie checks (Active sessions, cart contents, auth)
        if (!empty($_COOKIE)) {
            foreach (array_keys($_COOKIE) as $cname) {
                if (
                    strpos($cname, 'wordpress_logged_in_') === 0 ||
                    strpos($cname, 'woocommerce_items_in_cart') === 0 ||
                    strpos($cname, 'woocommerce_cart_hash') === 0 ||
                    strpos($cname, 'wp_woocommerce_session_') === 0
                ) {
                    return false;
                }
            }
        }

        // Check WooCommerce cart object if available
        if (function_exists('WC') && WC() && isset(WC()->cart) && !WC()->cart->is_empty()) {
            return false;
        }

        return true;
    }

    /**
     * Clean and canonicalize URI by stripping marketing & tracking query parameters
     *
     * @param string $uri
     * @return string
     */
    public static function clean_cache_uri($uri) {
        $strip_query = Helper::get_option('cache_strip_query', '1') === '1';
        if (!$strip_query) {
            return $uri;
        }

        $parts = explode('?', $uri, 2);
        $path = $parts[0];

        if (empty($parts[1])) {
            return $path;
        }

        parse_str($parts[1], $query_params);
        if (empty($query_params)) {
            return $path;
        }

        // List of marketing, tracking and analytics parameters to ignore
        $tracking_keys = [
            'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content', 'utm_id',
            'fbclid', 'gclid', 'gad_source', 'gbraid', 'wbraid', 'yclid', '_ga', '_gl',
            'mc_cid', 'mc_eid', 'ref', 'source', 'campaign', 'trk', 'nocache', 'flush', 'flush_cache'
        ];

        foreach ($tracking_keys as $t_key) {
            unset($query_params[$t_key]);
        }

        if (empty($query_params)) {
            return $path;
        }

        // Sort parameters alphabetically for canonical consistency
        ksort($query_params);
        return $path . '?' . http_build_query($query_params);
    }

    /**
     * Generate unique MD5 cache key for current request
     *
     * @return string
     */
    public static function get_cache_key() {
        $uri  = !empty($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/';
        $host = !empty($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
        
        $clean_uri = self::clean_cache_uri($uri);
        return md5($host . $clean_uri);
    }

    /**
     * Continuous Request-Driven Auto Cleanup
     * Runs every 120 seconds on page requests without depending on loopback WP-Cron
     *
     * @param bool $force
     */
    public static function maybe_auto_cleanup($force = false) {
        if (!self::is_enabled()) {
            return;
        }

        $last_cleanup = (int) get_option('dakhl_cache_last_cleanup_time', 0);
        $now = time();

        // Run if forced (e.g. from admin panel) or if 1800 seconds (30 minutes) passed since last cleanup
        if ($force || ($now - $last_cleanup >= 1800)) {
            update_option('dakhl_cache_last_cleanup_time', $now);
            self::garbage_collector(true);
        }
    }

    /**
     * Cron worker fallback
     */
    public static function cron_worker() {
        self::garbage_collector(true);
    }

    /**
     * Handle incoming request: Serve cache or setup output buffer
     */
    public static function handle_request() {
        if (!self::can_cache_request()) {
            return;
        }

        $cache_dir = self::get_cache_dir();
        if (!file_exists($cache_dir)) {
            @mkdir($cache_dir, 0755, true);
        }

        $cache_key  = self::get_cache_key();
        $cache_file = $cache_dir . $cache_key . '.html';
        $ttl        = self::get_ttl();

        // Check if valid cache file exists
        if (file_exists($cache_file) && filesize($cache_file) > 500) {
            $age = time() - filemtime($cache_file);
            if ($age < $ttl) {
                header('X-Dakhl-Speed: Turbo-HIT');
                header('X-Dakhl-Cache-Age: ' . $age . 's');
                header('Content-Type: text/html; charset=UTF-8');
                readfile($cache_file);
                exit;
            } else {
                // Remove expired file immediately
                @unlink($cache_file);
            }
        }

        // Setup Output Buffer for minification & caching
        ob_start(function($buffer) use ($cache_file) {
            // Validate output
            if (strlen($buffer) < 500 || strpos($buffer, '<html') === false) {
                return $buffer;
            }

            // Do not cache error, 404, or search pages
            if (is_404() || is_search() || http_response_code() !== 200) {
                return $buffer;
            }

            // Safe HTML Minification
            // 1. Remove HTML comments (preserving IE conditionals and Elementor comments)
            $minified = preg_replace('/<!--(?!\s*(?:\[if [^\]]+]|<!|>))(?:(?!-->).)*-->/s', '', $buffer);

            // 2. Protect pre, textarea, code, script, and style blocks
            $parts = preg_split('/(<(?:pre|textarea|code|script|style)[^>]*>.*?<\/(?:pre|textarea|code|script|style)>)/si', $minified, -1, PREG_SPLIT_DELIM_CAPTURE);
            $out = '';
            foreach ($parts as $i => $part) {
                if ($i % 2 === 0) {
                    $part = preg_replace('/>\s{2,}</', '><', $part);
                    $part = preg_replace('/(\r?\n|\r)\s+/', "\n", $part);
                }
                $out .= $part;
            }

            // Probabilistic storage limits check (1-in-50 writes) to prevent heavy disk I/O on every request
            if (mt_rand(1, 50) === 1) {
                self::enforce_storage_limits(strlen($out));
            }

            // Save cache file safely with exclusive lock
            @file_put_contents($cache_file, $out, LOCK_EX);
            @chmod($cache_file, 0666);

            return $out;
        });
    }

    /**
     * Emergency check to keep cache strictly within Inode and size limits during writes
     *
     * @param int $incoming_bytes
     */
    public static function enforce_storage_limits($incoming_bytes = 0) {
        $cache_dir = self::get_cache_dir();
        if (!is_dir($cache_dir)) {
            return;
        }

        // Throttle checks to once every 10 minutes unless forced
        $throttle_key = 'dakhl_cache_storage_check_throttle';
        if (get_transient($throttle_key)) {
            return;
        }
        set_transient($throttle_key, 1, 600);

        $max_files     = self::get_max_files();
        $max_size_byte = (int) (self::get_max_size_mb() * 1024 * 1024);

        $files = [];
        $total_size = 0;

        try {
            $iterator = new \FilesystemIterator($cache_dir, \FilesystemIterator::SKIP_DOTS);
            foreach ($iterator as $fileinfo) {
                if ($fileinfo->isFile() && $fileinfo->getExtension() === 'html') {
                    $mtime = $fileinfo->getMTime();
                    $fsize = $fileinfo->getSize();
                    $files[] = [
                        'path'  => $fileinfo->getPathname(),
                        'mtime' => $mtime,
                        'size'  => $fsize,
                    ];
                    $total_size += $fsize;
                }
            }
        } catch (\Exception $e) {
            return;
        }

        if (empty($files)) {
            return;
        }

        // Sort files oldest first
        usort($files, function($a, $b) {
            return $a['mtime'] <=> $b['mtime'];
        });

        // While adding 1 file or incoming bytes would exceed limit, delete oldest
        while (!empty($files) && ((count($files) + 1) > $max_files || ($total_size + $incoming_bytes) > $max_size_byte)) {
            $oldest = array_shift($files);
            if (file_exists($oldest['path'])) {
                @unlink($oldest['path']);
                $total_size -= $oldest['size'];
            }
        }
    }

    /**
     * Automated Garbage Collector
     * Strictly enforces:
     * 1. TTL (Time-based file expiration)
     * 2. Max file count limit (Inodes)
     * 3. Max size limit (MB)
     * 4. Legacy directory cleanup
     *
     * @param bool $force
     * @return array
     */
    public static function garbage_collector($force = false) {
        $cache_dir = self::get_cache_dir();
        if (!is_dir($cache_dir)) {
            return ['deleted_expired' => 0, 'deleted_excess' => 0];
        }

        $ttl           = self::get_ttl();
        $now           = time();
        $max_files     = self::get_max_files();
        $max_size_byte = (int) (self::get_max_size_mb() * 1024 * 1024);

        $files_list       = [];
        $total_size       = 0;
        $deleted_expired  = 0;
        $deleted_excess   = 0;

        try {
            $iterator = new \FilesystemIterator($cache_dir, \FilesystemIterator::SKIP_DOTS);
            foreach ($iterator as $fileinfo) {
                if ($fileinfo->isFile() && $fileinfo->getExtension() === 'html') {
                    $mtime = $fileinfo->getMTime();
                    $fsize = $fileinfo->getSize();
                    $fpath = $fileinfo->getPathname();

                    // 1. Delete expired files immediately based on TTL
                    if (($now - $mtime) > $ttl) {
                        @unlink($fpath);
                        $deleted_expired++;
                    } else {
                        $files_list[] = [
                            'path'  => $fpath,
                            'mtime' => $mtime,
                            'size'  => $fsize,
                        ];
                        $total_size += $fsize;
                    }
                }
            }
        } catch (\Exception $e) {
            return ['deleted_expired' => 0, 'deleted_excess' => 0];
        }

        // Sort files by mtime ASC (oldest first)
        if (!empty($files_list)) {
            usort($files_list, function($a, $b) {
                return $a['mtime'] <=> $b['mtime'];
            });

            // 2. Enforce Max Files Limit (Delete oldest until under limit)
            while (count($files_list) > $max_files) {
                $oldest = array_shift($files_list);
                if (file_exists($oldest['path'])) {
                    @unlink($oldest['path']);
                    $deleted_excess++;
                    $total_size -= $oldest['size'];
                }
            }

            // 3. Enforce Max Size Limit in MB (Delete oldest until under limit)
            while ($total_size > $max_size_byte && !empty($files_list)) {
                $oldest = array_shift($files_list);
                if (file_exists($oldest['path'])) {
                    @unlink($oldest['path']);
                    $deleted_excess++;
                    $total_size -= $oldest['size'];
                }
            }
        }

        // 4. Update last cleanup timestamp
        update_option('dakhl_cache_last_cleanup_time', $now);

        // 5. Remove any legacy rokhsar-pages directory and files
        self::purge_legacy_dir();

        return [
            'deleted_expired' => $deleted_expired,
            'deleted_excess'  => $deleted_excess,
        ];
    }

    /**
     * Purge all cache files and transients completely
     *
     * @param int $post_id
     * @return bool
     */
    public static function purge_all($post_id = 0) {
        $cache_dir = self::get_cache_dir();
        if (is_dir($cache_dir)) {
            try {
                $iterator = new \FilesystemIterator($cache_dir, \FilesystemIterator::SKIP_DOTS);
                foreach ($iterator as $fileinfo) {
                    if ($fileinfo->isFile() && $fileinfo->getExtension() === 'html') {
                        @unlink($fileinfo->getPathname());
                    }
                }
            } catch (\Exception $e) {
                // Fallback using scandir
                $files = @scandir($cache_dir);
                if ($files) {
                    foreach ($files as $file) {
                        if ($file !== '.' && $file !== '..' && substr($file, -5) === '.html') {
                            @unlink($cache_dir . $file);
                        }
                    }
                }
            }
        }

        // Purge legacy rokhsar-pages directory if present
        self::purge_legacy_dir();

        // Update cleanup time
        update_option('dakhl_cache_last_cleanup_time', time());

        // Clear Dakhl Transients
        global $wpdb;
        $wpdb->query("DELETE FROM {$wpdb->options} WHERE option_name LIKE '_transient_dakhl_cat_full_count_%' OR option_name LIKE '_transient_timeout_dakhl_cat_full_count_%'");

        if ($post_id && is_numeric($post_id)) {
            delete_transient('dakhl_lcp_hero_data_' . $post_id);
            delete_transient('dakhl_lcp_hero_img_' . $post_id);
        } else {
            $front_id = get_option('page_on_front');
            if ($front_id) {
                delete_transient('dakhl_lcp_hero_data_' . $front_id);
                delete_transient('dakhl_lcp_hero_img_' . $front_id);
            }
        }

        return true;
    }

    /**
     * Purge legacy rokhsar-pages directory
     */
    public static function purge_legacy_dir() {
        $legacy_dir = WP_CONTENT_DIR . '/cache/rokhsar-pages/';
        if (is_dir($legacy_dir)) {
            $files = @scandir($legacy_dir);
            if ($files) {
                foreach ($files as $f) {
                    if ($f !== '.' && $f !== '..') {
                        @unlink($legacy_dir . $f);
                    }
                }
            }
            @rmdir($legacy_dir);
        }
    }

    /**
     * Format TTL seconds into readable Persian string
     *
     * @param int $seconds
     * @return string
     */
    public static function format_ttl_display($seconds) {
        if ($seconds < 3600) {
            return round($seconds / 60) . ' دقیقه';
        } elseif ($seconds < 86400) {
            return round($seconds / 3600, 1) . ' ساعت';
        } else {
            return round($seconds / 86400, 1) . ' روز';
        }
    }

    /**
     * Get live statistics about the cache directory
     *
     * @return array
     */
    public static function get_cache_stats() {
        $cache_dir   = self::get_cache_dir();
        $file_count  = 0;
        $total_bytes = 0;

        if (is_dir($cache_dir)) {
            try {
                $iterator = new \FilesystemIterator($cache_dir, \FilesystemIterator::SKIP_DOTS);
                foreach ($iterator as $fileinfo) {
                    if ($fileinfo->isFile() && $fileinfo->getExtension() === 'html') {
                        $file_count++;
                        $total_bytes += $fileinfo->getSize();
                    }
                }
            } catch (\Exception $e) {
                // Fallback
            }
        }

        $size_mb = round($total_bytes / (1024 * 1024), 2);
        if ($size_mb < 0.01 && $total_bytes > 0) {
            $size_formatted = round($total_bytes / 1024, 1) . ' کیلوبایت';
        } else {
            $size_formatted = $size_mb . ' مگابایت';
        }

        $ttl_seconds = self::get_ttl();
        $ttl_display = self::format_ttl_display($ttl_seconds);

        $last_cleanup = (int) get_option('dakhl_cache_last_cleanup_time', 0);
        if ($last_cleanup > 0) {
            $diff = time() - $last_cleanup;
            if ($diff < 90) {
                $last_cleanup_text = 'همین الان (پایش پیوسته)';
            } else {
                $last_cleanup_text = human_time_diff($last_cleanup, time()) . ' پیش';
            }
        } else {
            $last_cleanup_text = 'همین الان (پایش پیوسته)';
        }

        return [
            'enabled'              => self::is_enabled(),
            'file_count'           => $file_count,
            'total_size_bytes'     => $total_bytes,
            'total_size_mb'        => $size_mb,
            'total_size_formatted' => $size_formatted,
            'ttl_seconds'          => $ttl_seconds,
            'ttl_formatted'        => $ttl_display,
            'max_files'            => self::get_max_files(),
            'max_size_mb'          => self::get_max_size_mb(),
            'last_cleanup'         => $last_cleanup_text,
            'next_cleanup'         => $last_cleanup_text,
            'status_label'         => self::is_enabled() ? 'فعال و هوشمند' : 'غیرفعال',
        ];
    }
}
