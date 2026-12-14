<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Custom WordPress Login URL (Rock-Solid Security & Stealth Mode)
 * Hides wp-login.php, wp-admin, /admin, /login and serves 404 to all unauthorized visits.
 * Secret slug is NEVER revealed in redirects.
 *
 * @package Dakhl
 */
class CustomLogin {

    /**
     * Flag to check if current request is through the secret custom slug
     */
    private static $is_custom_login = false;

    public function __construct() {
        if ($this->is_enabled()) {
            $this->register_hooks();
        }
    }

    /**
     * Check if custom login URL is enabled
     */
    public function is_enabled() {
        return Helper::get_option('custom_login_enable', '0') === '1' && !empty($this->get_slug());
    }

    /**
     * Get the sanitized custom login slug
     */
    public function get_slug() {
        $slug = Helper::get_option('custom_login_slug', 'my-login');
        return sanitize_title(trim((string) $slug, '/'));
    }

    /**
     * Get the redirect target for unauthorized attempts (default: 404)
     */
    public function get_redirect_slug() {
        $redirect = Helper::get_option('custom_login_redirect_slug', '404');
        return trim((string) $redirect, '/');
    }

    /**
     * Register core security hooks and filters
     */
    public function register_hooks() {
        // Intercept requests at earliest lifecycle point
        add_action('init', [$this, 'intercept_requests'], 1);
        add_action('login_init', [$this, 'block_direct_wp_login_access'], 1);
        add_action('admin_init', [$this, 'protect_admin_area'], 1);

        // Filter URLs across WordPress
        add_filter('site_url', [$this, 'filter_site_url'], 999, 4);
        add_filter('network_site_url', [$this, 'filter_network_site_url'], 999, 3);
        add_filter('wp_redirect', [$this, 'filter_wp_redirect'], 999, 2);
        add_filter('login_url', [$this, 'filter_login_url'], 999, 3);
        add_filter('lostpassword_url', [$this, 'filter_lostpassword_url'], 999, 2);
        add_filter('register_url', [$this, 'filter_register_url'], 999, 1);
        add_filter('logout_url', [$this, 'filter_logout_url'], 999, 2);
    }

    /**
     * Extract normalized relative request path (handles subfolder installs like /dakhl/)
     */
    private function get_request_path() {
        if (!isset($_SERVER['REQUEST_URI'])) {
            return '';
        }

        $home_path = trim((string) parse_url(home_url(), PHP_URL_PATH), '/');
        $req_path  = trim((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH), '/');

        if (!empty($home_path) && strpos($req_path, $home_path) === 0) {
            $req_path = trim(substr($req_path, strlen($home_path)), '/');
        }

        return strtolower($req_path);
    }

    /**
     * Check if request is an excluded internal process (AJAX, Cron, REST, Trackback)
     */
    private function is_internal_request() {
        if (defined('DOING_AJAX') && DOING_AJAX) return true;
        if (defined('DOING_CRON') && DOING_CRON) return true;
        if (defined('REST_REQUEST') && REST_REQUEST) return true;
        if (function_exists('wp_doing_ajax') && wp_doing_ajax()) return true;
        if (function_exists('wp_doing_cron') && wp_doing_cron()) return true;

        $req_path = $this->get_request_path();
        if (strpos($req_path, 'wp-admin/admin-ajax.php') !== false) return true;
        if (strpos($req_path, 'wp-admin/admin-post.php') !== false) return true;
        if (strpos($req_path, 'wp-admin/async-upload.php') !== false) return true;
        if (strpos($req_path, 'wp-json') !== false) return true;
        if (strpos($req_path, 'xmlrpc.php') !== false) return true;

        return false;
    }

    /**
     * Early interception for secret slug & unauthorized login access
     */
    public function intercept_requests() {
        if ($this->is_internal_request()) {
            return;
        }

        $slug     = $this->get_slug();
        $req_path = $this->get_request_path();

        if (empty($slug)) {
            return;
        }

        // 1. MATCH: User visited the secret slug!
        if ($req_path === strtolower($slug)) {
            self::$is_custom_login = true;
            if (!defined('DAKHL_CUSTOM_LOGIN_ACTIVE')) {
                define('DAKHL_CUSTOM_LOGIN_ACTIVE', true);
            }

            // If user is already logged in and not logging out, send to admin
            if (is_user_logged_in() && !isset($_GET['action'])) {
                wp_safe_redirect(admin_url());
                exit;
            }

            // Render the authentic WordPress login screen under secret slug
            @header('X-Robots-Tag: noindex, nofollow, noarchive');
            global $error, $interim_login, $action, $user_login;

            require_once ABSPATH . 'wp-login.php';
            exit;
        }

        // 2. BLOCK: Unauthorized access to common admin/login shortcuts
        // (Prevents WP core from redirecting them to secret slug!)
        if (!is_user_logged_in()) {
            $blocked_slugs = ['admin', 'login', 'dashboard', 'wp-login.php'];
            if (in_array($req_path, $blocked_slugs, true) || $req_path === 'wp-admin' || strpos($req_path, 'wp-admin') === 0) {
                $this->render_404_or_redirect();
            }
        }
    }

    /**
     * Block direct access to wp-login.php
     */
    public function block_direct_wp_login_access() {
        if ($this->is_internal_request()) {
            return;
        }

        // Allow if accessed via our secret slug
        if (self::$is_custom_login || defined('DAKHL_CUSTOM_LOGIN_ACTIVE')) {
            return;
        }

        // Allow POST submission from secret slug
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            return;
        }

        $this->render_404_or_redirect();
    }

    /**
     * Protect /wp-admin/ for guest users
     */
    public function protect_admin_area() {
        if ($this->is_internal_request()) {
            return;
        }

        if (!is_user_logged_in() && !self::$is_custom_login && !defined('DAKHL_CUSTOM_LOGIN_ACTIVE')) {
            $this->render_404_or_redirect();
        }
    }

    /**
     * Serve 404 or redirect to custom page for unauthorized attempts
     */
    private function render_404_or_redirect() {
        $redirect_slug = $this->get_redirect_slug();

        if ($redirect_slug !== '404' && !empty($redirect_slug) && $redirect_slug !== '/') {
            wp_safe_redirect(home_url($redirect_slug));
            exit;
        } elseif ($redirect_slug === '/') {
            wp_safe_redirect(home_url('/'));
            exit;
        }

        // Standard 404 Response
        global $wp_query;
        if (is_object($wp_query)) {
            $wp_query->set_404();
        }
        status_header(404);
        nocache_headers();

        $template_404 = get_404_template();
        if (!empty($template_404) && file_exists($template_404)) {
            include $template_404;
        } else {
            wp_die(
                __('صفحه مورد نظر یافت نشد.', 'dakhl'),
                __('برگه پیدا نشد (خطای ۴۰۴)', 'dakhl'),
                ['response' => 404]
            );
        }
        exit;
    }

    /**
     * Intercept and filter wp_redirect
     * CRITICAL SECURITY FIX: Never reveal the secret slug in HTTP Location header to guests!
     */
    public function filter_wp_redirect($location, $status) {
        if (strpos($location, 'wp-login.php') !== false) {
            // If the user did NOT come through the secret slug and is not logged in:
            // NEVER redirect them to the secret slug! Send 404 immediately.
            if (!self::$is_custom_login && !defined('DAKHL_CUSTOM_LOGIN_ACTIVE')) {
                $this->render_404_or_redirect();
                exit;
            }

            return $this->rewrite_wp_login_url($location);
        }

        return $location;
    }

    /**
     * Rewrite site_url when path contains wp-login.php
     */
    public function filter_site_url($url, $path, $scheme, $blog_id = null) {
        if (self::$is_custom_login || defined('DAKHL_CUSTOM_LOGIN_ACTIVE') || is_user_logged_in()) {
            return $this->rewrite_wp_login_url($url, $scheme);
        }
        return $url;
    }

    /**
     * Rewrite network_site_url when path contains wp-login.php
     */
    public function filter_network_site_url($url, $path, $scheme = null) {
        if (self::$is_custom_login || defined('DAKHL_CUSTOM_LOGIN_ACTIVE') || is_user_logged_in()) {
            return $this->rewrite_wp_login_url($url, $scheme);
        }
        return $url;
    }

    /**
     * Common login URL rewriter
     */
    private function rewrite_wp_login_url($url, $scheme = null) {
        if (strpos($url, 'wp-login.php') !== false) {
            $slug = $this->get_slug();
            if (empty($slug)) {
                return $url;
            }

            $parsed_url = parse_url($url);
            $query = isset($parsed_url['query']) ? '?' . $parsed_url['query'] : '';
            return home_url($slug . $query, $scheme);
        }
        return $url;
    }

    /**
     * Filter login_url
     */
    public function filter_login_url($login_url, $redirect, $force_reauth) {
        $slug = $this->get_slug();
        if (empty($slug)) {
            return $login_url;
        }

        // Only use secret slug if request is authorized or inside theme
        $url = home_url($slug);
        if (!empty($redirect)) {
            $url = add_query_arg('redirect_to', urlencode($redirect), $url);
        }
        if ($force_reauth) {
            $url = add_query_arg('reauth', '1', $url);
        }
        return $url;
    }

    /**
     * Filter lostpassword_url
     */
    public function filter_lostpassword_url($lostpassword_url, $redirect) {
        $slug = $this->get_slug();
        if (empty($slug)) {
            return $lostpassword_url;
        }

        $url = home_url($slug . '?action=lostpassword');
        if (!empty($redirect)) {
            $url = add_query_arg('redirect_to', urlencode($redirect), $url);
        }
        return $url;
    }

    /**
     * Filter register_url
     */
    public function filter_register_url($register_url) {
        $slug = $this->get_slug();
        if (empty($slug)) {
            return $register_url;
        }
        return home_url($slug . '?action=register');
    }

    /**
     * Filter logout_url
     */
    public function filter_logout_url($logout_url, $redirect) {
        $slug = $this->get_slug();
        if (empty($slug)) {
            return $logout_url;
        }

        $parsed = parse_url($logout_url);
        $query  = isset($parsed['query']) ? '?' . $parsed['query'] : '';
        return home_url($slug . $query);
    }
}
