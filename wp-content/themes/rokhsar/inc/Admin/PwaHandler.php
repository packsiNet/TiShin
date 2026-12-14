<?php
/**
 * PWA (Progressive Web App) Manager
 *
 * Full PWA implementation for Dakhl / Rokhsar theme:
 * Dynamic Web App Manifest, Service Worker, Offline Support,
 * Native-style mobile install prompt (Bottom Sheet) and iOS Guide.
 * Compatible with 100% of hosting providers (cPanel, DirectAdmin, etc.)
 *
 * @package Dakhl
 */

namespace Dakhl\Admin;

use Dakhl\Core\Helper;

if (!defined('ABSPATH')) {
    exit;
}

class PwaHandler {

    public static function init() {
        // PWA settings are managed directly inside Dakhl Settings Bento Grid
        add_action('wp_ajax_dakhl_save_pwa_settings', [__CLASS__, 'ajax_save_pwa_settings']);
        
        // PWA Endpoints: Manifest, Service Worker, Offline Page
        add_action('template_redirect', [__CLASS__, 'handle_pwa_endpoints']);

        // Frontend Head Integration (Manifest, Theme-color, Apple tags)
        add_action('wp_head', [__CLASS__, 'render_pwa_head_tags'], 2);

        // Enqueue PWA frontend scripts & styles
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_frontend_assets']);

        // Suppress notices on admin PWA page
        add_action('admin_print_styles', function() {
            if (isset($_GET['page']) && $_GET['page'] === 'dakhl-pwa-settings') {
                echo '<style>
                    .notice, .error, .updated, .update-nag, .is-dismissible,
                    #wpbody-content > .notice, #wpbody-content > .error,
                    #wpbody-content > .updated, #wpbody-content > .update-nag,
                    div[class*="notice"], div[class*="error"], div[class*="updated"],
                    div[class*="kl-admin-notice"], .kl-admin-notice,
                    .woocommerce-message, .woocommerce-error {
                        display: none !important;
                    }
                </style>';
            }
        }, 9999);
    }

    /**
     * Add admin submenu
     */
    public static function add_admin_menu() {
        $hook = add_submenu_page(
            'dakhl-settings',
            'مدیریت اپلیکیشن موبایل (PWA)',
            'اپلیکیشن موبایل (PWA)',
            'manage_options',
            'dakhl-pwa-settings',
            [__CLASS__, 'render_admin_page']
        );

        if ($hook) {
            add_action("load-{$hook}", function() {
                remove_all_actions('admin_notices');
                remove_all_actions('all_admin_notices');
                remove_all_actions('user_admin_notices');
                remove_all_actions('network_admin_notices');
            });
        }
    }

    /**
     * Handle PWA Dynamic Endpoints
     */
    public static function handle_pwa_endpoints() {
        if (isset($_GET['dakhl-pwa-manifest'])) {
            self::output_manifest();
            exit;
        }

        if (isset($_GET['dakhl-pwa-sw'])) {
            self::output_service_worker();
            exit;
        }

        if (isset($_GET['dakhl-pwa-offline'])) {
            self::output_offline_page();
            exit;
        }
    }

    /**
     * Dynamic Web App Manifest Output
     */
    public static function output_manifest() {
        header('Content-Type: application/manifest+json; charset=utf-8');
        header('Cache-Control: public, max-age=3600');

        $site_name = get_bloginfo('name');
        $name       = Helper::get_option('pwa_name', $site_name);
        $short_name = Helper::get_option('pwa_short_name', $site_name);
        $desc       = Helper::get_option('pwa_desc', get_bloginfo('description'));
        $theme_col  = Helper::get_option('pwa_theme_color', '#008060');
        $bg_col     = Helper::get_option('pwa_bg_color', '#ffffff');

        $icon_id  = intval(Helper::get_option('pwa_icon_id', 0));
        $icon_url = $icon_id ? wp_get_attachment_image_url($icon_id, 'full') : '';
        if (empty($icon_url)) {
            $icon_url = get_template_directory_uri() . '/coveRokhsar.png';
        }

        $icons = [
            [
                'src'     => $icon_url,
                'sizes'   => '192x192',
                'type'    => 'image/png',
                'purpose' => 'any maskable'
            ],
            [
                'src'     => $icon_url,
                'sizes'   => '512x512',
                'type'    => 'image/png',
                'purpose' => 'any maskable'
            ]
        ];

        $manifest = [
            'name'             => !empty($name) ? $name : $site_name,
            'short_name'       => !empty($short_name) ? $short_name : $site_name,
            'description'      => $desc,
            'start_url'        => home_url('/?source=pwa'),
            'scope'            => home_url('/'),
            'display'          => 'standalone',
            'orientation'      => 'portrait',
            'background_color' => $bg_col,
            'theme_color'      => $theme_col,
            'dir'              => 'rtl',
            'lang'             => 'fa-IR',
            'icons'            => $icons,
            'shortcuts'        => [
                [
                    'name'        => 'فروشگاه',
                    'short_name'  => 'محصولات',
                    'description' => 'مشاهده تمامی محصولات فروشگاه',
                    'url'         => (function_exists('wc_get_page_id') && wc_get_page_id('shop') > 0) ? get_permalink(wc_get_page_id('shop')) : home_url('/'),
                    'icons'       => [['src' => $icon_url, 'sizes' => '192x192']]
                ]
            ]
        ];

        echo wp_json_encode($manifest, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
    }

    /**
     * Dynamic Service Worker Output
     */
    public static function output_service_worker() {
        header('Content-Type: application/javascript; charset=utf-8');
        header('Service-Worker-Allowed: /');
        header('Cache-Control: no-cache, no-store, must-revalidate');

        $cache_version = 'dakhl-pwa-v' . date('YmdH');
        $offline_url   = home_url('/?dakhl-pwa-offline=1');
        $theme_uri     = get_template_directory_uri();

        ?>
const CACHE_NAME = '<?php echo esc_js($cache_version); ?>';
const OFFLINE_URL = '<?php echo esc_js($offline_url); ?>';

// Pre-cached critical assets
const PRECACHE_ASSETS = [
    OFFLINE_URL,
    '<?php echo esc_js($theme_uri . '/style.css'); ?>',
    '<?php echo esc_js($theme_uri . '/assets/css/dakhl-theme.css'); ?>'
];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(PRECACHE_ASSETS).catch(() => {});
        }).then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys.map((key) => {
                    if (key !== CACHE_NAME) {
                        return caches.delete(key);
                    }
                })
            );
        }).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    // Only handle GET requests
    if (event.request.method !== 'GET') return;

    // Skip admin, ajax, and preview URLs
    const url = new URL(event.request.url);
    if (url.pathname.includes('/wp-admin') || url.pathname.includes('/wp-login') || url.pathname.includes('admin-ajax.php')) {
        return;
    }

    // Navigation requests (HTML pages): Network-first with offline fallback
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request)
                .then((networkResponse) => {
                    return networkResponse;
                })
                .catch(() => {
                    return caches.match(OFFLINE_URL);
                })
        );
        return;
    }

    // Static assets (CSS, JS, Fonts, Images): Cache-first with network fallback
    if (
        event.request.destination === 'style' ||
        event.request.destination === 'script' ||
        event.request.destination === 'font' ||
        event.request.destination === 'image'
    ) {
        event.respondWith(
            caches.match(event.request).then((cachedResponse) => {
                if (cachedResponse) {
                    return cachedResponse;
                }
                return fetch(event.request).then((networkResponse) => {
                    if (networkResponse && networkResponse.status === 200) {
                        const responseToCache = networkResponse.clone();
                        caches.open(CACHE_NAME).then((cache) => {
                            cache.put(event.request, responseToCache);
                        });
                    }
                    return networkResponse;
                }).catch(() => {});
            })
        );
    }
});
        <?php
    }

    /**
     * Standalone Offline Page Output with Embedded Vazirmatn
     */
    public static function output_offline_page() {
        header('Content-Type: text/html; charset=utf-8');
        $site_name = get_bloginfo('name');
        $name      = Helper::get_option('pwa_name', $site_name);
        $icon_id   = intval(Helper::get_option('pwa_icon_id', 0));
        $icon_url  = $icon_id ? wp_get_attachment_image_url($icon_id, 'thumbnail') : '';
        ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>عدم دسترسی به اینترنت - <?php echo esc_html($name); ?></title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: system-ui, -apple-system, 'Vazirmatn', sans-serif;
            background: #0f172a;
            color: #ffffff;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 20px;
            direction: rtl;
            text-align: center;
        }
        .offline-card {
            background: #1e293b;
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 24px;
            padding: 38px 24px;
            width: 100%;
            max-width: 380px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.3);
        }
        .icon-wrap {
            width: 72px;
            height: 72px;
            border-radius: 20px;
            background: rgba(2, 132, 199, 0.15);
            color: #38bdf8;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
        }
        h1 { font-size: 20px; font-weight: 800; color: #f8fafc; margin-bottom: 10px; }
        p { font-size: 13.5px; color: #94a3b8; line-height: 1.7; margin-bottom: 26px; }
        .btn-retry {
            display: block;
            width: 100%;
            padding: 13px;
            background: #0284c7;
            color: #ffffff;
            text-decoration: none;
            font-size: 14px;
            font-weight: 800;
            border-radius: 14px;
            border: none;
            cursor: pointer;
            transition: .2s;
        }
        .btn-retry:active { background: #0369a1; transform: scale(0.98); }
    </style>
</head>
<body>
    <div class="offline-card">
        <div class="icon-wrap">
            <svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="1" y1="1" x2="23" y2="23"></line>
                <path d="M16.72 11.06A10.94 10.94 0 0 1 19 12.55"></path>
                <path d="M5 12.55a10.94 10.94 0 0 1 5.17-2.39"></path>
                <path d="M10.71 5.05A16 16 0 0 1 22.58 9"></path>
                <path d="M1.42 9a15.91 15.91 0 0 1 4.7-2.88"></path>
                <path d="M8.53 16.11a6 6 0 0 1 6.95 0"></path>
                <line x1="12" y1="20" x2="12.01" y2="20"></line>
            </svg>
        </div>
        <h1>ارتباط با اینترنت برقرار نیست</h1>
        <p>لطفاً اتصال اینترنت گوشی خود (وای‌فای یا داده همراه) را بررسی نموده و دوباره تلاش نمایید.</p>
        <button class="btn-retry" onclick="window.location.reload();">تلاش دوباره</button>
    </div>
</body>
</html>
        <?php
    }

    /**
     * Render PWA Head Meta Tags
     */
    public static function render_pwa_head_tags() {
        $pwa_enable = Helper::get_option('pwa_enable', '1');
        if ($pwa_enable !== '1') {
            return;
        }

        $site_name = get_bloginfo('name');
        $name      = Helper::get_option('pwa_name', $site_name);
        $theme_col = Helper::get_option('pwa_theme_color', '#008060');
        $icon_id   = intval(Helper::get_option('pwa_icon_id', 0));
        $icon_url  = $icon_id ? wp_get_attachment_image_url($icon_id, 'full') : '';
        if (empty($icon_url)) {
            $icon_url = get_template_directory_uri() . '/coveRokhsar.png';
        }

        $manifest_url = home_url('/?dakhl-pwa-manifest=1');
        ?>
        <!-- Dakhl PWA Tags -->
        <link rel="manifest" href="<?php echo esc_url($manifest_url); ?>">
        <meta name="theme-color" content="<?php echo esc_attr($theme_col); ?>">
        <meta name="mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-status-bar-style" content="default">
        <meta name="apple-mobile-web-app-title" content="<?php echo esc_attr($name); ?>">
        <link rel="apple-touch-icon" href="<?php echo esc_url($icon_url); ?>">
        <?php
    }

    /**
     * Enqueue Frontend PWA Assets
     */
    public static function enqueue_frontend_assets() {
        $pwa_enable = Helper::get_option('pwa_enable', '1');
        if ($pwa_enable !== '1') {
            return;
        }

        $theme_uri = get_template_directory_uri();
        $site_name = get_bloginfo('name');
        $name      = Helper::get_option('pwa_name', $site_name);
        $desc      = Helper::get_option('pwa_desc', 'تجربه سریع‌تر و آسان‌تر با اپلیکیشن وب فروشگاه');
        $icon_id   = intval(Helper::get_option('pwa_icon_id', 0));
        $icon_url  = $icon_id ? wp_get_attachment_image_url($icon_id, 'medium') : '';
        if (empty($icon_url)) {
            $icon_url = $theme_uri . '/coveRokhsar.png';
        }

        $is_home_page = (is_front_page() || is_home());

        $notice_icon_id  = intval(Helper::get_option('pwa_notice_icon_id', 0));
        $notice_icon_url = $notice_icon_id ? wp_get_attachment_image_url($notice_icon_id, 'medium') : '';

        $css_file = get_template_directory() . '/assets/css/pwa-install.css';
        $js_file  = get_template_directory() . '/assets/js/pwa-install.js';
        $css_ver  = file_exists($css_file) ? (string) filemtime($css_file) : '1.2.0';
        $js_ver   = file_exists($js_file) ? (string) filemtime($js_file) : '1.2.0';

        wp_enqueue_style(
            'dakhl-pwa-install-style',
            $theme_uri . '/assets/css/pwa-install.css',
            [],
            $css_ver
        );

        wp_enqueue_script(
            'dakhl-pwa-install-script',
            $theme_uri . '/assets/js/pwa-install.js',
            ['jquery'],
            $js_ver,
            true
        );

        wp_localize_script('dakhl-pwa-install-script', 'dakhlPwaData', [
            'swUrl'            => home_url('/?dakhl-pwa-sw=1'),
            'appName'          => $name,
            'appDesc'          => $desc,
            'appIcon'          => $icon_url,
            'promptEnable'     => Helper::get_option('pwa_prompt_enable', '1') === '1',
            'iosGuideEnable'   => Helper::get_option('pwa_ios_guide_enable', '1') === '1',
            'installedNotice'  => 'اپلیکیشن با موفقیت نصب شد.',
            'isAdmin'          => current_user_can('manage_options'),
            'isHomePage'       => $is_home_page,
            'noticeEnable'     => Helper::get_option('pwa_notice_enable', '1') === '1',
            'noticeIcon'       => $notice_icon_url,
            'noticeTitle'      => Helper::get_option('pwa_notice_title', 'تجربه سریع‌تر و بدون فیلتر خرید'),
            'noticeDesc'       => Helper::get_option('pwa_notice_desc', 'با نصب مستقیم اپلیکیشن، دسترسی سریع‌تری به تخفیف‌ها و حراج‌های روزانه داشته باشید.'),
            'noticeBtnText'    => Helper::get_option('pwa_notice_btn_text', 'نصب رایگان اپلیکیشن'),
            'noticeCookieDays' => intval(Helper::get_option('pwa_notice_cookie_days', '7')),
        ]);
    }

    /**
     * Handle AJAX: Save PWA Settings
     */
    public static function ajax_save_pwa_settings() {
        check_ajax_referer('dakhl_pwa_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'دسترسی غیرمجاز']);
        }

        $options = get_option('dakhl_theme_options', []);
        if (!is_array($options)) {
            $options = [];
        }

        $options['pwa_enable']             = isset($_POST['pwa_enable']) && $_POST['pwa_enable'] === '1' ? '1' : '0';
        $options['pwa_name']               = sanitize_text_field(wp_unslash($_POST['pwa_name'] ?? ''));
        $options['pwa_short_name']         = sanitize_text_field(wp_unslash($_POST['pwa_short_name'] ?? ''));
        $options['pwa_desc']               = sanitize_textarea_field(wp_unslash($_POST['pwa_desc'] ?? ''));
        $options['pwa_theme_color']        = sanitize_hex_color(wp_unslash($_POST['pwa_theme_color'] ?? '#008060'));
        $options['pwa_bg_color']           = sanitize_hex_color(wp_unslash($_POST['pwa_bg_color'] ?? '#ffffff'));
        $options['pwa_icon_id']            = intval($_POST['pwa_icon_id'] ?? 0);
        $options['pwa_prompt_enable']      = isset($_POST['pwa_prompt_enable']) && $_POST['pwa_prompt_enable'] === '1' ? '1' : '0';
        $options['pwa_ios_guide_enable']   = isset($_POST['pwa_ios_guide_enable']) && $_POST['pwa_ios_guide_enable'] === '1' ? '1' : '0';

        // Floating Notice Settings
        $options['pwa_notice_enable']      = isset($_POST['pwa_notice_enable']) && $_POST['pwa_notice_enable'] === '1' ? '1' : '0';
        $options['pwa_notice_title']       = sanitize_text_field(wp_unslash($_POST['pwa_notice_title'] ?? ''));
        $options['pwa_notice_desc']        = sanitize_textarea_field(wp_unslash($_POST['pwa_notice_desc'] ?? ''));
        $options['pwa_notice_btn_text']    = sanitize_text_field(wp_unslash($_POST['pwa_notice_btn_text'] ?? ''));
        $options['pwa_notice_cookie_days'] = intval($_POST['pwa_notice_cookie_days'] ?? 7);
        $options['pwa_notice_icon_id']     = intval($_POST['pwa_notice_icon_id'] ?? 0);
        
        // Footer App Section Settings
        $options['footer_pwa_enable']      = isset($_POST['footer_pwa_enable']) && $_POST['footer_pwa_enable'] === '1' ? '1' : '0';
        $options['footer_pwa_title']       = sanitize_text_field(wp_unslash($_POST['footer_pwa_title'] ?? ''));
        $options['footer_pwa_subtitle']    = sanitize_textarea_field(wp_unslash($_POST['footer_pwa_subtitle'] ?? ''));
        $options['footer_pwa_bazaar_url']  = esc_url_raw(wp_unslash($_POST['footer_pwa_bazaar_url'] ?? ''));
        $options['footer_pwa_myket_url']   = esc_url_raw(wp_unslash($_POST['footer_pwa_myket_url'] ?? ''));

        update_option('dakhl_theme_options', $options);

        wp_send_json_success(['message' => 'تنظیمات اپلیکیشن پیش‌رونده (PWA) با موفقیت ذخیره شد.']);
    }

    /**
     * Render the admin management page
     */
    public static function render_admin_page() {
        wp_enqueue_media();
        $nonce = wp_create_nonce('dakhl_pwa_admin_nonce');

        $site_name = get_bloginfo('name');
        $pwa_enable       = Helper::get_option('pwa_enable', '1');
        $pwa_name         = Helper::get_option('pwa_name', $site_name);
        $pwa_short_name   = Helper::get_option('pwa_short_name', $site_name);
        $pwa_desc         = Helper::get_option('pwa_desc', 'تجربه سریع‌تر و آسان‌تر با اپلیکیشن پیش‌رونده فروشگاه، تخفیف‌های ویژه و دسترسی بدون واسطه');
        $pwa_theme_color  = Helper::get_option('pwa_theme_color', '#008060');
        $pwa_bg_color     = Helper::get_option('pwa_bg_color', '#ffffff');
        $pwa_icon_id      = intval(Helper::get_option('pwa_icon_id', 0));
        $pwa_icon_url     = $pwa_icon_id ? wp_get_attachment_image_url($pwa_icon_id, 'medium') : '';
        $pwa_prompt_enable    = Helper::get_option('pwa_prompt_enable', '1');
        $pwa_ios_guide_enable = Helper::get_option('pwa_ios_guide_enable', '1');

        $footer_pwa_enable    = Helper::get_option('footer_pwa_enable', '1');
        $footer_pwa_title     = Helper::get_option('footer_pwa_title', 'خرید سریع‌تر');
        $footer_pwa_subtitle  = Helper::get_option('footer_pwa_subtitle', 'تخفیف‌های ویژه');
        $footer_pwa_bazaar    = Helper::get_option('footer_pwa_bazaar_url', '');
        $footer_pwa_myket     = Helper::get_option('footer_pwa_myket_url', '');

        $manifest_url = home_url('/?dakhl-pwa-manifest=1');
        ?>
        <div style="display:none;"><h1 class="wp-heading-inline"></h1><hr class="wp-header-end"></div>
        <div class="wrap dakhl-admin-wrap" style="max-width: 1140px; margin: 25px auto 40px; font-family: inherit;">
            
            <!-- Top Hero Banner -->
            <div style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); color: #ffffff; padding: 28px 32px; border-radius: 18px; margin-bottom: 24px; box-shadow: 0 10px 25px rgba(15,23,42,0.15); display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 16px;">
                <div>
                    <div style="display: inline-flex; align-items: center; gap: 8px; background: rgba(56,189,248,0.15); border: 1px solid rgba(56,189,248,0.3); padding: 4px 14px; border-radius: 100px; font-size: 12px; font-weight: 700; color: #38bdf8; margin-bottom: 12px;">
                        <span>مرکز مدیریت اپلیکیشن پیش‌رونده (PWA)</span>
                    </div>
                    <div style="color: #ffffff; font-size: 23px; font-weight: 800; margin: 0 0 6px;">اپلیکیشن مدرن وب فروشگاه (PWA)</div>
                    <p style="color: #94a3b8; font-size: 13.5px; margin: 0; line-height: 1.6;">
                        اجرای تمام‌صفحه بدون نوار مرورگر، نصب مستقیم روی صفحه اصلی گوشی‌های اندروید و آیفون، عملکرد آفلاین و سازگار با ۱۰۰٪ انواع هاست.
                    </p>
                </div>
                <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                    <a href="<?php echo esc_url($manifest_url); ?>" target="_blank" class="button" style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); color: #ffffff; border-radius: 12px; padding: 10px 18px; font-size: 12.5px; font-weight: 700; text-decoration: none;">
                        مشاهده فایل مانیفست زنده
                    </a>
                </div>
            </div>

            <!-- Features Highlights Card -->
            <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 18px; padding: 20px 24px; margin-bottom: 24px; display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 18px;">
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: #16a34a; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">✓</div>
                    <div>
                        <strong style="display: block; font-size: 13.5px; color: #166534; margin-bottom: 2px;">سازگاری کامل با هاست اشتراکی</strong>
                        <span style="font-size: 12px; color: #15803d; line-height: 1.5;">بدون نیاز به جاوا، کامپایلر یا دسترسی به شل سرور</span>
                    </div>
                </div>
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: #16a34a; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">✓</div>
                    <div>
                        <strong style="display: block; font-size: 13.5px; color: #166534; margin-bottom: 2px;">پشتیبانی همزمان اندروید و آیفون</strong>
                        <span style="font-size: 12px; color: #15803d; line-height: 1.5;">امکان نصب مستقیم با آیکون اختصاصی روی همه پلتفرم‌ها</span>
                    </div>
                </div>
                <div style="display: flex; align-items: flex-start; gap: 12px;">
                    <div style="width: 36px; height: 36px; border-radius: 10px; background: #16a34a; color: #fff; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">✓</div>
                    <div>
                        <strong style="display: block; font-size: 13.5px; color: #166534; margin-bottom: 2px;">به‌روزرسانی خودکار و آنی</strong>
                        <span style="font-size: 12px; color: #15803d; line-height: 1.5;">بدون نیاز به دانلود یا آپدیت مجدد برنامه توسط کاربران</span>
                    </div>
                </div>
            </div>

            <!-- Main Container -->
            <div style="display: grid; grid-template-columns: 1fr 340px; gap: 24px; align-items: start;">
                
                <!-- Left Column: Settings Form -->
                <div>
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 28px; box-shadow: 0 4px 20px rgba(0,0,0,0.03);">
                        <div style="font-size: 16px; font-weight: 800; color: #1e293b; margin: 0 0 20px;">
                            تنظیمات اپلیکیشن پیش‌رونده
                        </div>

                        <form id="dakhl-pwa-settings-form">
                            <!-- Toggle 1: PWA Active -->
                            <div style="margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; background: #f8fafc; padding: 12px 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
                                <div>
                                    <strong style="display: block; font-size: 13px; color: #1e293b;">فعال‌سازی سیستم اپلیکیشن (PWA):</strong>
                                    <span style="font-size: 11.5px; color: #64748b;">اجرای تمام‌صفحه و امکان نصب برای کاربران</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 44px; height: 24px;">
                                    <input type="checkbox" name="pwa_enable" value="1" <?php checked($pwa_enable, '1'); ?> style="opacity: 0; width: 0; height: 0;">
                                    <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .3s; border-radius: 24px;" class="toggle-slider-box"></span>
                                </label>
                            </div>

                            <!-- Toggle 2: Mobile Install Prompt (Bottom Sheet) -->
                            <div style="margin-bottom: 16px; display: flex; align-items: center; justify-content: space-between; background: #f8fafc; padding: 12px 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
                                <div>
                                    <strong style="display: block; font-size: 13px; color: #1e293b;">نمایش پنجره دعوت به نصب در موبایل:</strong>
                                    <span style="font-size: 11.5px; color: #64748b;">نمایش کادر مدرن کشویی پایین صفحه در گوشی‌های موبایل</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 44px; height: 24px;">
                                    <input type="checkbox" name="pwa_prompt_enable" value="1" <?php checked($pwa_prompt_enable, '1'); ?> style="opacity: 0; width: 0; height: 0;">
                                    <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .3s; border-radius: 24px;" class="toggle-slider-box"></span>
                                </label>
                            </div>

                            <!-- Toggle 3: iOS Safari Guide -->
                            <div style="margin-bottom: 20px; display: flex; align-items: center; justify-content: space-between; background: #f8fafc; padding: 12px 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
                                <div>
                                    <strong style="display: block; font-size: 13px; color: #1e293b;">راهنمای هوشمند آیفون (iOS):</strong>
                                    <span style="font-size: 11.5px; color: #64748b;">نمایش راهنمای دکمه اشتراک‌گذاری برای کاربران سافاری</span>
                                </div>
                                <label style="position: relative; display: inline-block; width: 44px; height: 24px;">
                                    <input type="checkbox" name="pwa_ios_guide_enable" value="1" <?php checked($pwa_ios_guide_enable, '1'); ?> style="opacity: 0; width: 0; height: 0;">
                                    <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .3s; border-radius: 24px;" class="toggle-slider-box"></span>
                                </label>
                            </div>

                            <!-- Icon Selector -->
                            <div style="margin-bottom: 20px; background: #f8fafc; padding: 16px; border-radius: 14px; border: 1px solid #e2e8f0;">
                                <label style="display: block; font-size: 13px; font-weight: 700; color: #1e293b; margin-bottom: 8px;">
                                    آیکون اختصاصی اپلیکیشن (App Icon):
                                </label>
                                <div style="display: flex; align-items: center; gap: 16px; flex-wrap: wrap;">
                                    <div id="pwa-icon-preview-wrap" style="width: 68px; height: 68px; border-radius: 16px; background: #0284c7; display: flex; align-items: center; justify-content: center; overflow: hidden; box-shadow: 0 4px 12px rgba(2,132,199,0.2); border: 1px solid #e2e8f0;">
                                        <?php if (!empty($pwa_icon_url)) : ?>
                                            <img id="pwa-icon-preview-img" src="<?php echo esc_url($pwa_icon_url); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                        <?php else : ?>
                                            <span id="pwa-icon-preview-default" style="font-size: 24px; font-weight: 800; color: #ffffff;">ر</span>
                                            <img id="pwa-icon-preview-img" src="" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                        <?php endif; ?>
                                    </div>
                                    <div style="flex: 1;">
                                        <input type="hidden" name="pwa_icon_id" id="pwa_icon_id" value="<?php echo esc_attr($pwa_icon_id); ?>">
                                        <button type="button" id="btn-select-pwa-icon" class="button" style="padding: 6px 14px; font-size: 12px; font-weight: 700; border-radius: 8px; margin-bottom: 4px;">
                                            انتخاب یا آپلود تصویر آیکون
                                        </button>
                                        <button type="button" id="btn-remove-pwa-icon" class="button" style="padding: 6px 12px; font-size: 12px; border-radius: 8px; margin-bottom: 4px; color: #b91c1c; <?php echo empty($pwa_icon_url) ? 'display:none;' : ''; ?>">
                                            حذف
                                        </button>
                                        <span style="display: block; font-size: 11px; color: #64748b;">پیشنهاد می‌شود یک تصویر مربعی با کیفیت (فرمت PNG یا WEBP حداقل ۵۱۲×۵۱۲ پیکسل) انتخاب نمایید.</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Name & Short Name -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 16px;">
                                <div>
                                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 5px;">نام کامل اپلیکیشن:</label>
                                    <input type="text" name="pwa_name" id="pwa_name_input" value="<?php echo esc_attr($pwa_name); ?>" placeholder="<?php echo esc_attr($site_name); ?>" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 12px; font-size: 12.5px;">
                                </div>
                                <div>
                                    <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 5px;">نام کوتاه (زیر آیکون گوشی):</label>
                                    <input type="text" name="pwa_short_name" value="<?php echo esc_attr($pwa_short_name); ?>" placeholder="مثلاً: دخل" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 12px; font-size: 12.5px;">
                                </div>
                            </div>

                            <!-- Description -->
                            <div style="margin-bottom: 16px;">
                                <label style="display: block; font-size: 12.5px; font-weight: 700; color: #334155; margin-bottom: 5px;">توضیحات اپلیکیشن:</label>
                                <textarea name="pwa_desc" rows="2" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 9px 12px; font-size: 12.5px; line-height: 1.6; resize: vertical;"><?php echo esc_textarea($pwa_desc); ?></textarea>
                            </div>

                            <!-- Colors -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 24px;">
                                <div>
                                    <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 5px;">رنگ نوار مرورگر (Theme Color):</label>
                                    <input type="color" name="pwa_theme_color" value="<?php echo esc_attr($pwa_theme_color); ?>" style="width: 100%; height: 38px; padding: 2px; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer;">
                                </div>
                                <div>
                                    <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 5px;">رنگ پس‌زمینه اسپلش (Background Color):</label>
                                    <input type="color" name="pwa_bg_color" value="<?php echo esc_attr($pwa_bg_color); ?>" style="width: 100%; height: 38px; padding: 2px; border: 1px solid #cbd5e1; border-radius: 8px; cursor: pointer;">
                                </div>
                            </div>

                            <!-- Footer App Banner Box Settings -->
                            <div style="border-top: 1px solid #e2e8f0; padding-top: 20px; margin-top: 20px;">
                                <div style="font-size: 14px; font-weight: 800; color: #1e293b; margin-bottom: 14px;">
                                    تنظیمات باکس اپلیکیشن در فوتر سایت
                                </div>

                                <div style="margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between; background: #f8fafc; padding: 12px 16px; border-radius: 12px; border: 1px solid #e2e8f0;">
                                    <div>
                                        <strong style="display: block; font-size: 13px; color: #1e293b;">نمایش کادر اپلیکیشن در فوتر:</strong>
                                        <span style="font-size: 11.5px; color: #64748b;">کادر جذاب دعوت به نصب در پایین سایت</span>
                                    </div>
                                    <label style="position: relative; display: inline-block; width: 44px; height: 24px;">
                                        <input type="checkbox" name="footer_pwa_enable" value="1" <?php checked($footer_pwa_enable, '1'); ?> style="opacity: 0; width: 0; height: 0;">
                                        <span style="position: absolute; cursor: pointer; top: 0; left: 0; right: 0; bottom: 0; background-color: #cbd5e1; transition: .3s; border-radius: 24px;" class="toggle-slider-box"></span>
                                    </label>
                                </div>

                                <div style="margin-bottom: 14px;">
                                    <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 5px;">عنوان باکس فوتر:</label>
                                    <input type="text" name="footer_pwa_title" value="<?php echo esc_attr($footer_pwa_title); ?>" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 12px; font-size: 12px;">
                                </div>

                                <div style="margin-bottom: 14px;">
                                    <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 5px;">زیرعنوان باکس فوتر:</label>
                                    <textarea name="footer_pwa_subtitle" rows="2" style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 12px; font-size: 12px; line-height: 1.6;"><?php echo esc_textarea($footer_pwa_subtitle); ?></textarea>
                                </div>

                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px; margin-bottom: 14px;">
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 5px;">لینک کافه بازار (اختیاری):</label>
                                        <input type="url" name="footer_pwa_bazaar_url" value="<?php echo esc_attr($footer_pwa_bazaar); ?>" placeholder="https://cafebazaar.ir/app/..." style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 12px; font-size: 12px; direction: ltr; text-align: left;">
                                    </div>
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 700; color: #334155; margin-bottom: 5px;">لینک مایکت (اختیاری):</label>
                                        <input type="url" name="footer_pwa_myket_url" value="<?php echo esc_attr($footer_pwa_myket); ?>" placeholder="https://myket.ir/app/..." style="width: 100%; border: 1px solid #cbd5e1; border-radius: 10px; padding: 8px 12px; font-size: 12px; direction: ltr; text-align: left;">
                                    </div>
                                </div>
                            </div>

                            <!-- Submit Button -->
                            <div style="display: flex; align-items: center; justify-content: space-between; border-top: 1px solid #f1f5f9; padding-top: 18px; margin-top: 16px;">
                                <span id="pwa-settings-status" style="font-size: 12.5px; font-weight: 700;"></span>
                                <button type="submit" id="save-pwa-settings-btn" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); color: #ffffff; border: none; border-radius: 10px; padding: 10px 26px; font-size: 13.5px; font-weight: 800; cursor: pointer; box-shadow: 0 4px 12px rgba(2,132,199,0.3);">
                                    ذخیره تنظیمات اپلیکیشن
                                </button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Right Column: Live Mobile Mockup Preview -->
                <div>
                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 22px; box-shadow: 0 4px 20px rgba(0,0,0,0.03); margin-bottom: 24px;">
                        <div style="font-size: 13px; font-weight: 800; color: #1e293b; margin-bottom: 14px; display: flex; align-items: center; justify-content: space-between;">
                            <span>پیش‌نمایش آیکون در صفحه گوشی</span>
                            <span style="font-size: 10.5px; color: #10b981; background: #ecfdf5; padding: 2px 7px; border-radius: 5px;">زنده</span>
                        </div>

                        <div style="background: #0f172a; border-radius: 24px; padding: 28px 16px; box-shadow: 0 10px 25px rgba(0,0,0,0.2); text-align: center;">
                            <div id="mockup-icon-box" style="width: 72px; height: 72px; border-radius: 18px; background: #0284c7; margin: 0 auto 10px; display: flex; align-items: center; justify-content: center; overflow: hidden; box-shadow: 0 6px 16px rgba(0,0,0,0.3);">
                                <?php if (!empty($pwa_icon_url)) : ?>
                                    <img id="mockup-icon-img" src="<?php echo esc_url($pwa_icon_url); ?>" style="width: 100%; height: 100%; object-fit: cover;">
                                <?php else : ?>
                                    <span id="mockup-icon-letter" style="font-size: 28px; font-weight: 800; color: #ffffff;">ر</span>
                                    <img id="mockup-icon-img" src="" style="width: 100%; height: 100%; object-fit: cover; display: none;">
                                <?php endif; ?>
                            </div>
                            <div id="mockup-app-title" style="font-size: 13px; font-weight: 700; color: #f8fafc;">
                                <?php echo esc_html($pwa_short_name); ?>
                            </div>
                            <span style="display: inline-block; font-size: 10px; color: #94a3b8; margin-top: 4px;">آماده نصب مستقل</span>
                        </div>
                    </div>

                    <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 18px; padding: 22px; box-shadow: 0 4px 20px rgba(0,0,0,0.03);">
                        <div style="font-size: 13px; font-weight: 800; color: #1e293b; margin-bottom: 8px;">
                            نحوه عملکرد در موبایل
                        </div>
                        <p style="font-size: 11.5px; color: #64748b; line-height: 1.7; margin: 0;">
                            کاربران با لمس گزینه نصب در سایت شما، برنامه را بدون نیاز به هیچ مارکت یا فایل نصبی، مستقیماً روی گوشی خود دریافت می‌کنند و سایت با تجربه تمام‌صفحه باز خواهد شد.
                        </p>
                    </div>
                </div>

            </div>
        </div>

        <style>
        .toggle-slider-box:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
        }
        input:checked + .toggle-slider-box {
            background-color: #10b981;
        }
        input:checked + .toggle-slider-box:before {
            transform: translateX(20px);
        }
        </style>

        <script>
        jQuery(document).ready(function($) {
            var nonce = '<?php echo esc_js($nonce); ?>';

            // Media Uploader for Icon
            var iconMediaFrame;
            $('#btn-select-pwa-icon').on('click', function(e) {
                e.preventDefault();
                if (iconMediaFrame) {
                    iconMediaFrame.open();
                    return;
                }
                iconMediaFrame = wp.media({
                    title: 'انتخاب تصویر آیکون اپلیکیشن',
                    button: { text: 'استفاده به عنوان آیکون برنامه' },
                    multiple: false,
                    library: { type: 'image' }
                });
                iconMediaFrame.on('select', function() {
                    var attachment = iconMediaFrame.state().get('selection').first().toJSON();
                    $('#pwa_icon_id').val(attachment.id);
                    var imgUrl = attachment.sizes && attachment.sizes.thumbnail ? attachment.sizes.thumbnail.url : attachment.url;
                    $('#pwa-icon-preview-img').attr('src', imgUrl).show();
                    $('#pwa-icon-preview-default').hide();
                    $('#btn-remove-pwa-icon').show();

                    // Mockup preview
                    $('#mockup-icon-img').attr('src', imgUrl).show();
                    $('#mockup-icon-letter').hide();
                });
                iconMediaFrame.open();
            });

            $('#btn-remove-pwa-icon').on('click', function() {
                $('#pwa_icon_id').val('0');
                $('#pwa-icon-preview-img').attr('src', '').hide();
                $('#pwa-icon-preview-default').show();
                $(this).hide();

                $('#mockup-icon-img').attr('src', '').hide();
                $('#mockup-icon-letter').show();
            });

            // Sync app name to mockup
            $('#pwa_name_input').on('input', function() {
                var val = $(this).val().trim();
                $('#mockup-app-title').text(val ? val : 'نام برنامه');
            });

            // Form Submit via AJAX
            $('#dakhl-pwa-settings-form').on('submit', function(e) {
                e.preventDefault();
                var $btn = $('#save-pwa-settings-btn');
                var $status = $('#pwa-settings-status');

                $btn.prop('disabled', true).text('در حال ذخیره...');
                $status.text('');

                var formData = $(this).serialize() + '&action=dakhl_save_pwa_settings&nonce=' + nonce;

                $.ajax({
                    url: ajaxurl,
                    type: 'POST',
                    dataType: 'json',
                    data: formData,
                    success: function(res) {
                        $btn.prop('disabled', false).text('ذخیره تنظیمات اپلیکیشن');
                        if (res.success) {
                            $status.css('color', '#10b981').text(res.data.message);
                            setTimeout(function() { $status.text(''); }, 3500);
                        } else {
                            $status.css('color', '#ef4444').text(res.data ? res.data.message : 'خطا در ذخیره');
                        }
                    },
                    error: function() {
                        $btn.prop('disabled', false).text('ذخیره تنظیمات اپلیکیشن');
                        $status.css('color', '#ef4444').text('خطا در برقراری ارتباط');
                    }
                });
            });
        });
        </script>
        <?php
    }
}
