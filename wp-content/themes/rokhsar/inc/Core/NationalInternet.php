<?php
namespace Dakhl\Core;

class NationalInternet {
    
    private $is_enabled;
    private $mode;
    private $timeout;
    private $whitelist;
    private $block_google_fonts;
    private $disable_gravatar;
    
    // Known problematic/filtered foreign CDNs to block in active modes
    private $blacklisted_cdns = [
        'fonts.googleapis.com',
        'fonts.gstatic.com',
        'cdn.jsdelivr.net',
        'cdnjs.cloudflare.com',
        'use.fontawesome.com',
        'ajax.googleapis.com',
        'maps.googleapis.com',
        'www.google-analytics.com',
        'connect.facebook.net',
        'elementor.com',
        'unpkg.com',
        'secure.gravatar.com',
        'gravatar.com'
    ];

    public static function init() {
        new self();
    }

    public function __construct() {
        // Register AJAX live test connection handler always (for admin panel)
        add_action('wp_ajax_dakhl_test_national_connection', [$this, 'ajax_test_connection']);

        $this->is_enabled = Helper::get_option('national_internet_enable', '0') === '1';
        
        if (!$this->is_enabled) {
            return;
        }

        $this->mode               = Helper::get_option('national_internet_mode', 'soft');
        $this->timeout            = max(10, (int) Helper::get_option('national_internet_timeout', '10'));
        $this->block_google_fonts = Helper::get_option('national_block_google_fonts', '1') === '1';
        $this->disable_gravatar   = Helper::get_option('national_disable_gravatar', '1') === '1';

        $whitelist_raw = Helper::get_option('national_internet_whitelist', '');
        
        // Always allow localhost and the site's own domain
        $site_domain = parse_url(site_url(), PHP_URL_HOST);
        
        $this->whitelist = array_merge(
            ['localhost', '127.0.0.1', '::1', $site_domain],
            array_filter(array_map('trim', explode("\n", $whitelist_raw)))
        );

        $this->init_hooks();
    }

    private function init_hooks() {
        // 1. Reduce Timeout aggressively (prevents site from hanging on unreachable foreign servers)
        add_filter('http_request_args', [$this, 'reduce_http_timeout'], 999, 1);
        add_filter('http_request_timeout', function() { return $this->timeout; }, 999);
        
        // 2. HTTP Request Blocker
        add_filter('pre_http_request', [$this, 'block_external_requests'], 999, 3);
        
        // 3. Asset (CSS/JS) Blocker
        add_filter('style_loader_src', [$this, 'block_external_assets'], 999, 2);
        add_filter('script_loader_src', [$this, 'block_external_assets'], 999, 2);

        // 4. Block Google Fonts tags in HTML
        if ($this->block_google_fonts) {
            add_filter('style_loader_tag', [$this, 'filter_google_font_tags'], 999, 4);
        }

        // 5. Disable Gravatar to prevent continuous fallback lookups
        if ($this->disable_gravatar) {
            add_filter('pre_get_avatar', [$this, 'disable_gravatar_callback'], 999, 3);
            add_filter('pre_get_avatar_data', [$this, 'disable_gravatar_data_callback'], 999, 2);
            add_filter('get_avatar_url', [$this, 'disable_gravatar_url_callback'], 999, 1);
        }
        
        // 6. Disable WP Updates (if strict or lockdown)
        if (in_array($this->mode, ['strict', 'lockdown'], true)) {
            add_filter('site_transient_update_core', '__return_null');
            add_filter('site_transient_update_plugins', '__return_null');
            add_filter('site_transient_update_themes', '__return_null');
        }
    }

    /**
     * Reduces the HTTP request timeout.
     */
    public function reduce_http_timeout($args) {
        $args['timeout'] = $this->timeout;
        return $args;
    }

    /**
     * Intercepts outgoing HTTP requests from WordPress (wp_remote_get, etc.)
     */
    public function block_external_requests($preempt, $parsed_args, $url) {
        $host = parse_url($url, PHP_URL_HOST);
        if (!$host) {
            return $preempt;
        }

        // Check if host is in whitelist
        foreach ($this->whitelist as $allowed_host) {
            if (!empty($allowed_host) && strpos($host, $allowed_host) !== false) {
                return $preempt; // Allow
            }
        }

        // If lockdown mode, block everything external
        if ($this->mode === 'lockdown') {
            return new \WP_Error('national_shield_blocked', 'Request blocked by Dakhl Network Resilience Shield (Lockdown Mode).');
        }

        // If strict mode, block everything not in whitelist
        if ($this->mode === 'strict') {
            return new \WP_Error('national_shield_blocked', 'Request blocked by Dakhl Network Resilience Shield (Strict Mode).');
        }

        // If soft mode, block only known problematic CDN domains
        if ($this->mode === 'soft') {
            foreach ($this->blacklisted_cdns as $blocked_host) {
                if (strpos($host, $blocked_host) !== false) {
                    return new \WP_Error('national_shield_blocked', 'Request blocked by Dakhl Network Resilience Shield (Soft Mode).');
                }
            }
        }

        return $preempt;
    }

    /**
     * Intercepts CSS and JS file enqueues.
     */
    public function block_external_assets($src, $handle) {
        if (!$src) {
            return $src;
        }

        $host = parse_url($src, PHP_URL_HOST);
        
        // If it's a relative URL or local, allow it
        if (!$host) {
            return $src;
        }

        // Check whitelist
        foreach ($this->whitelist as $allowed_host) {
            if (!empty($allowed_host) && strpos($host, $allowed_host) !== false) {
                return $src;
            }
        }

        // If lockdown or strict mode, block foreign assets not in whitelist
        if (in_array($this->mode, ['strict', 'lockdown'], true)) {
            return false;
        }

        // If soft mode, block only known CDN domains
        if ($this->mode === 'soft') {
            foreach ($this->blacklisted_cdns as $blocked_host) {
                if (strpos($host, $blocked_host) !== false) {
                    return false;
                }
            }
        }

        return $src;
    }

    /**
     * Filters out Google Fonts style tags from head.
     */
    public function filter_google_font_tags($html, $handle, $href, $media) {
        if (strpos($href, 'fonts.googleapis.com') !== false || strpos($href, 'fonts.gstatic.com') !== false) {
            return '';
        }
        return $html;
    }

    /**
     * Disables Gravatar and returns a local placeholder (checks for custom user avatar first).
     */
    public function disable_gravatar_callback($avatar, $id_or_email, $args) {
        $custom_url = class_exists('\Dakhl\Core\UserAvatar') ? \Dakhl\Core\UserAvatar::get_custom_avatar_url($id_or_email) : false;
        $size = isset($args['size']) ? (int)$args['size'] : 48;
        if ($custom_url) {
            return '<img alt="" src="' . esc_url($custom_url) . '" class="avatar avatar-' . $size . ' photo" height="' . $size . '" width="' . $size . '" loading="lazy" decoding="async" style="border-radius:50%;object-fit:cover;" />';
        }
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="#94a3b8" style="background:#f1f5f9;border-radius:50%;padding:4px;"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>';
        return $svg;
    }

    public function disable_gravatar_data_callback($args, $id_or_email) {
        $custom_url = class_exists('\Dakhl\Core\UserAvatar') ? \Dakhl\Core\UserAvatar::get_custom_avatar_url($id_or_email) : false;
        if ($custom_url) {
            $args['url'] = $custom_url;
            $args['found_avatar'] = true;
            return $args;
        }
        $args['url'] = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' width='64' height='64' fill='%2394a3b8' style='background:%23f1f5f9;border-radius:50%;padding:4px;'%3E%3Cpath d='M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z'/%3E%3C/svg%3E";
        return $args;
    }

    public function disable_gravatar_url_callback($url) {
        if (strpos($url, 'gravatar.com') !== false) {
            return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' width='64' height='64' fill='%2394a3b8' style='background:%23f1f5f9;border-radius:50%;padding:4px;'%3E%3Cpath d='M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z'/%3E%3C/svg%3E";
        }
        return $url;
    }

    /**
     * AJAX Live connection check for whitelisted domains.
     */
    public function ajax_test_connection() {
        check_ajax_referer('dakhl_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $domain = isset($_POST['domain']) ? sanitize_text_field(wp_unslash($_POST['domain'])) : '';
        if (empty($domain)) {
            wp_send_json_error(['message' => 'Domain is empty']);
        }

        // Clean protocol
        $clean_domain = preg_replace('#^https?://#', '', trim($domain));
        $clean_domain = rtrim($clean_domain, '/');
        $url = 'https://' . $clean_domain;

        $start_time = microtime(true);
        $response = wp_remote_head($url, [
            'timeout'     => 4,
            'sslverify'   => false,
            'redirection' => 2,
        ]);
        $duration = round((microtime(true) - $start_time) * 1000); // ms

        if (is_wp_error($response)) {
            // Try HTTP fallback
            $url_http = 'http://' . $clean_domain;
            $start_time = microtime(true);
            $response = wp_remote_head($url_http, [
                'timeout'     => 4,
                'sslverify'   => false,
                'redirection' => 2,
            ]);
            $duration = round((microtime(true) - $start_time) * 1000);

            if (is_wp_error($response)) {
                wp_send_json_success([
                    'status'   => 'error',
                    'domain'   => $clean_domain,
                    'latency'  => $duration,
                    'message'  => $response->get_error_message()
                ]);
                return;
            }
        }

        $code = wp_remote_retrieve_response_code($response);
        wp_send_json_success([
            'status'   => ($code >= 200 && $code < 400) ? 'online' : 'warning',
            'code'     => $code,
            'domain'   => $clean_domain,
            'latency'  => $duration,
            'message'  => 'OK (' . $code . ')'
        ]);
    }
}

