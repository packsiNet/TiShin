<?php
namespace Dakhl\Admin;

use Dakhl\Core\Helper;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * License Lock & Access Controller for Dakhl Theme
 * 
 * Blurs settings and displays activation lock overlay
 * across all Dakhl admin panels when theme license is not active.
 */
class LicenseLock {

    public function __construct() {
        add_action('admin_head', [$this, 'inject_lock_styles']);
        add_action('admin_footer', [$this, 'render_lock_overlay']);
    }

    /**
     * Check if the current admin screen is a Dakhl theme page
     * 
     * @return bool
     */
    public static function is_dakhl_page() {
        if (!is_admin()) {
            return false;
        }

        // 1. Check URL query parameters
        if (isset($_GET['page'])) {
            $page = sanitize_text_field($_GET['page']);
            $dakhl_pages = [
                'dakhl-settings',
                'dakhl-icons',
                'dakhl-newsletter',
                'dakhl-theme-builder',
                'dakhl-chat',
                'dakhl-live-chat',
                'dakhl-affiliates'
            ];
            if (in_array($page, $dakhl_pages, true) || strpos($page, 'dakhl') !== false) {
                // If it's the license activation page itself, don't lock it
                if (strpos($page, 'license') !== false && $page !== 'dakhl-settings') {
                    return false;
                }
                return true;
            }
        }

        // 2. Check Custom Post Type for Templates
        if (isset($_GET['post_type']) && $_GET['post_type'] === 'dakhl_template') {
            return true;
        }

        global $typenow, $pagenow;
        if ($typenow === 'dakhl_template') {
            return true;
        }
        if (isset($_GET['post']) && get_post_type(intval($_GET['post'])) === 'dakhl_template') {
            return true;
        }

        return false;
    }

    /**
     * Check if RTL-CareUnit is active
     * 
     * @return bool
     */
    public static function is_rsm_active() {
        if (defined('DAKHL_IS_RSM_ACTIVE')) {
            return (bool) DAKHL_IS_RSM_ACTIVE;
        }
        if (function_exists('is_plugin_active') && is_plugin_active('RTL-CareUnit/RTL-CareUnit.php')) {
            return true;
        }
        $active_plugins = (array) get_option('active_plugins', []);
        if (in_array('RTL-CareUnit/RTL-CareUnit.php', $active_plugins, true)) {
            return true;
        }
        if (is_multisite()) {
            $active_sitewide = (array) get_site_option('active_sitewide_plugins', []);
            if (isset($active_sitewide['RTL-CareUnit/RTL-CareUnit.php'])) {
                return true;
            }
        }
        return false;
    }

    /**
     * Output Blur CSS & Modal Styling in Admin Head
     */
    public function inject_lock_styles() {
        if (!self::is_dakhl_page() || Helper::is_license_active()) {
            return;
        }
        ?>
        <style id="dakhl-license-lock-css">
            /* Apply blur and lock interactions to all Dakhl admin wrappers */
            .dakhl-admin-wrapper,
            .dakhl-dashboard-main,
            .dakhl-vision-grid,
            .dakhl-icons-page-container,
            .dakhl-newsletter-page-container,
            .dakhl-chat-page-wrap,
            .dakhl-builder-wrapper,
            .wrap.dakhl-admin-wrapper,
            #posts-filter,
            .wrap > h1.wp-heading-inline ~ * {
                filter: blur(10px) saturate(0.6) !important;
                -webkit-filter: blur(10px) saturate(0.6) !important;
                pointer-events: none !important;
                user-select: none !important;
                -webkit-user-select: none !important;
                opacity: 0.55 !important;
                transition: filter 0.3s ease, opacity 0.3s ease !important;
            }

            /* Main Lock Screen Overlay */
            .dakhl-license-lock-overlay {
                position: fixed;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                z-index: 999990;
                display: flex;
                align-items: center;
                justify-content: center;
                background: rgba(15, 23, 42, 0.42);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                padding: 24px;
                box-sizing: border-box;
                animation: dakhlFadeIn 0.35s ease-out;
            }

            .dakhl-license-lock-card {
                position: relative;
                max-width: 500px;
                width: 100%;
                background: rgba(255, 255, 255, 0.96);
                backdrop-filter: blur(30px);
                -webkit-backdrop-filter: blur(30px);
                border: 1px solid rgba(255, 255, 255, 0.95);
                border-radius: 32px;
                padding: 40px 36px 34px;
                box-shadow: 0 30px 60px -12px rgba(15, 23, 42, 0.3), 0 0 0 1px rgba(255, 184, 0, 0.25);
                text-align: center;
                direction: rtl;
                font-family: 'Vazirmatn', Tahoma, sans-serif !important;
                animation: dakhlScaleUp 0.4s cubic-bezier(0.16, 1, 0.3, 1);
            }

            /* Icon badge with glow */
            .dakhl-lock-icon-badge {
                width: 76px;
                height: 76px;
                border-radius: 26px;
                background: linear-gradient(135deg, #FFB800, #F59E0B);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                margin-bottom: 22px;
                box-shadow: 0 12px 30px rgba(245, 158, 11, 0.38);
                color: #ffffff;
                position: relative;
            }

            .dakhl-lock-icon-badge::after {
                content: '';
                position: absolute;
                inset: -6px;
                border-radius: 32px;
                background: rgba(255, 184, 0, 0.2);
                z-index: -1;
                animation: dakhlPulse 2.5s infinite;
            }

            .dakhl-lock-icon-badge svg {
                width: 38px;
                height: 38px;
            }

            .dakhl-lock-title {
                font-size: 22px;
                font-weight: 900;
                color: #0f172a;
                margin: 0 0 12px 0;
                letter-spacing: -0.5px;
                line-height: 1.4;
            }

            .dakhl-lock-desc {
                font-size: 14px;
                color: #64748b;
                line-height: 1.8;
                margin: 0 0 28px 0;
                font-weight: 500;
            }

            .dakhl-lock-actions {
                display: flex;
                flex-direction: column;
                gap: 12px;
            }

            .dakhl-lock-btn-primary {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 10px;
                background: linear-gradient(135deg, #FFB800, #F59E0B);
                color: #ffffff !important;
                font-weight: 800;
                font-size: 14.5px;
                padding: 14px 24px;
                border-radius: 16px;
                text-decoration: none !important;
                box-shadow: 0 10px 24px rgba(245, 158, 11, 0.32);
                transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
                width: 100%;
                box-sizing: border-box;
                border: none;
                cursor: pointer;
            }

            .dakhl-lock-btn-primary,
            .dakhl-lock-btn-primary span,
            .dakhl-lock-btn-primary * {
                color: #ffffff !important;
            }

            .dakhl-lock-btn-primary:hover {
                transform: translateY(-2px);
                box-shadow: 0 14px 30px rgba(245, 158, 11, 0.45);
                color: #ffffff !important;
            }

            .dakhl-lock-footer-links {
                margin-top: 18px;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 20px;
                font-size: 13px;
            }

            .dakhl-lock-footer-links a {
                color: #6366f1;
                text-decoration: none;
                font-weight: 700;
                transition: all 0.2s ease;
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }

            .dakhl-lock-footer-links a:hover {
                color: #4f46e5;
                transform: translateY(-1px);
            }

            @keyframes dakhlFadeIn {
                from { opacity: 0; }
                to { opacity: 1; }
            }

            @keyframes dakhlScaleUp {
                from { opacity: 0; transform: scale(0.92) translateY(16px); }
                to { opacity: 1; transform: scale(1) translateY(0); }
            }

            @keyframes dakhlPulse {
                0%, 100% { transform: scale(1); opacity: 0.5; }
                50% { transform: scale(1.12); opacity: 0.15; }
            }
        </style>
        <?php
    }

    /**
     * Render the Lock Screen Overlay Modal in Admin Footer
     */
    public function render_lock_overlay() {
        if (!self::is_dakhl_page() || Helper::is_license_active()) {
            return;
        }

        $is_rsm_active = self::is_rsm_active();
        if (!$is_rsm_active) {
            $btn_url    = admin_url('plugins.php');
            $btn_label  = 'فعال‌سازی افزونه مدیریت هوشمند راست‌چین';
            $btn_target = '_self';
            $lock_desc  = 'برای دسترسی به تنظیمات قالب و امکانات رخسار، ابتدا باید افزونه «مدیریت هوشمند راست‌چین» را فعال نمایید.';
        } else {
            $btn_url    = admin_url('plugins.php');
            $btn_label  = 'فعال‌سازی لایسنس در افزونه راست‌چین';
            $btn_target = '_self';
            $lock_desc  = 'افزونه راست‌چین فعال است اما لایسنس قالب رخسار برای این دامنه هنوز ثبت یا فعال نشده است. لطفاً از طریق منوی مدیریت راست‌چین، لایسنس محصول را برای دامنه خود فعال کنید.';
        }

        $tutorial_url = 'https://www.rtl-theme.com/blog/smart-management-plugin/';
        ?>
        <div id="dakhl-license-lock-overlay" class="dakhl-license-lock-overlay">
            <div class="dakhl-license-lock-card">
                <!-- Glowing Lock Badge -->
                <div class="dakhl-lock-icon-badge">
                    <svg viewBox="0 0 24 24" fill="currentColor">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C8.68629 2 6 4.68629 6 8V10H5C3.89543 10 3 10.8954 3 12V20C3 21.1046 3.89543 22 5 22H19C20.1046 22 21 21.1046 21 20V12C21 10.8954 20.1046 10 19 10H18V8C18 4.68629 15.3137 2 12 2ZM8 8C8 5.79086 9.79086 4 12 4C14.2091 4 16 5.79086 16 8V10H8V8ZM12 14C12.8284 14 13.5 14.6716 13.5 15.5C13.5 16.037 13.2184 16.5074 12.8 16.7752V18.5C12.8 18.9418 12.4418 19.3 12 19.3C11.5582 19.3 11.2 18.9418 11.2 18.5V16.7752C10.7816 16.5074 10.5 16.037 10.5 15.5C10.5 14.6716 11.1716 14 12 14Z"/>
                    </svg>
                </div>

                <!-- Title & Explanatory Text -->
                <h2 class="dakhl-lock-title">لایسنس قالب رخسار فعال نیست</h2>
                <p class="dakhl-lock-desc">
                    <?php echo esc_html($lock_desc); ?>
                </p>

                <!-- Actions -->
                <div class="dakhl-lock-actions">
                    <a id="dakhl-btn-go-license" href="<?php echo esc_url($btn_url); ?>" target="<?php echo esc_attr($btn_target); ?>" rel="noopener noreferrer" class="dakhl-lock-btn-primary">
                        <span>🔑</span>
                        <span><?php echo esc_html($btn_label); ?></span>
                    </a>
                </div>

                <!-- Secondary Links -->
                <div class="dakhl-lock-footer-links">
                    <a href="<?php echo esc_url($tutorial_url); ?>" target="_blank" rel="noopener noreferrer">
                        <span>راهنمای فعال‌سازی در راست‌چین</span>
                        <span>📖</span>
                    </a>
                    <a href="https://www.rtl-theme.com/" target="_blank" rel="noopener noreferrer">
                        <span>خرید یا دریافت لایسنس</span>
                        <span>↗</span>
                    </a>
                </div>
            </div>
        </div>
        <?php
    }
}
