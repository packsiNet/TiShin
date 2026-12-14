<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dakhl Theme - Custom WordPress Login Page Experience
 * Soft Warm Aesthetic: Orange & White Pastel Gradients & Ultra-Pill Capsule Design
 * Bento Grid Footer Dock & iOS Switch Toggle
 *
 * @package Dakhl
 */
class LoginCustomizer {

    public static function init() {
        // Enqueue styles & fonts on the login screen
        add_action('login_enqueue_scripts', [__CLASS__, 'enqueue_assets'], 20);

        // Logo link URL & title
        add_filter('login_headerurl', [__CLASS__, 'filter_header_url']);
        add_filter('login_headertext', [__CLASS__, 'filter_header_text']);

        // Form header pill tags
        add_action('login_form', [__CLASS__, 'render_form_header_login']);
        add_action('lostpassword_form', [__CLASS__, 'render_form_header_lostpassword']);
        add_action('register_form', [__CLASS__, 'render_form_header_register']);
        add_action('resetpass_form', [__CLASS__, 'render_form_header_resetpass']);

        // Bento Grid Footer Enhancements
        add_action('login_footer', [__CLASS__, 'render_bento_footer'], 10);
    }

    /**
     * Enqueue Vazirmatn font, login stylesheet, and custom logo inline styles
     */
    public static function enqueue_assets() {
        // 1. Local Vazirmatn Font
        wp_enqueue_style(
            'dakhl-vazirmatn-login',
            get_template_directory_uri() . '/assets/fonts/vazirmatn/Vazirmatn-font-face.css',
            [],
            DAKHL_VERSION
        );

        // 2. Custom Login Stylesheet
        wp_enqueue_style(
            'dakhl-login-custom',
            get_template_directory_uri() . '/assets/css/dakhl-login.css',
            ['dakhl-vazirmatn-login'],
            DAKHL_VERSION . '.' . time() // Cache-busting for instant update
        );

        // 3. Dynamic Logo or Site Icon
        $logo_image = Helper::get_option('header_logo_image', '');
        if (empty($logo_image)) {
            $custom_logo_id = get_theme_mod('custom_logo');
            if ($custom_logo_id) {
                $logo_src = wp_get_attachment_image_src($custom_logo_id, 'full');
                if (!empty($logo_src[0])) {
                    $logo_image = $logo_src[0];
                }
            }
        }

        if (!empty($logo_image)) {
            $custom_logo_css = "
                #login h1 a {
                    background-image: url('" . esc_url($logo_image) . "') !important;
                    background-size: contain !important;
                    background-position: center !important;
                    background-repeat: no-repeat !important;
                    width: 100% !important;
                    max-width: 200px !important;
                    height: 54px !important;
                    box-shadow: none !important;
                    border: none !important;
                    border-radius: 0 !important;
                    background-color: transparent !important;
                }
                #login h1 a::after {
                    display: none !important;
                }
            ";
            wp_add_inline_style('dakhl-login-custom', $custom_logo_css);
        }
    }

    /**
     * Set login logo link to home URL
     */
    public static function filter_header_url() {
        return home_url('/');
    }

    /**
     * Set login logo title to blog name
     */
    public static function filter_header_text() {
        return get_bloginfo('name') . ' - ' . get_bloginfo('description');
    }

    /**
     * Render capsule pill header on login form
     */
    public static function render_form_header_login() {
        echo '<div class="dakhl-login-header-pill"><span class="dot"></span><span>ورود به پنل مدیریت</span></div>';
    }

    /**
     * Render capsule pill header on lost password form
     */
    public static function render_form_header_lostpassword() {
        echo '<div class="dakhl-login-header-pill"><span class="dot"></span><span>بازیابی کلمه عبور</span></div>';
    }

    /**
     * Render capsule pill header on register form
     */
    public static function render_form_header_register() {
        echo '<div class="dakhl-login-header-pill"><span class="dot"></span><span>ثبت‌نام در سامانه</span></div>';
    }

    /**
     * Render capsule pill header on reset password form
     */
    public static function render_form_header_resetpass() {
        echo '<div class="dakhl-login-header-pill"><span class="dot"></span><span>تعیین رمز عبور جدید</span></div>';
    }

    /**
     * Get dynamic greeting based on current hour
     */
    public static function get_time_greeting() {
        $hour = (int) current_time('G');
        if ($hour >= 5 && $hour < 12) {
            return [
                'icon'    => '☀️',
                'title'   => 'صبح بخیر',
                'bento'   => 'صبح بخیر، روزتون پربرکت',
                'tag'     => 'صبح بخیر، خوش آمدید ☀️'
            ];
        } elseif ($hour >= 12 && $hour < 17) {
            return [
                'icon'    => '🌤',
                'title'   => 'روز بخیر',
                'bento'   => 'روز بخیر، پرانرژی باشید',
                'tag'     => 'روز بخیر، خوش آمدید 🌤'
            ];
        } elseif ($hour >= 17 && $hour < 21) {
            return [
                'icon'    => '☕',
                'title'   => 'عصر بخیر',
                'bento'   => 'عصر بخیر، خسته نباشید',
                'tag'     => 'عصر بخیر، خوش آمدید ☕'
            ];
        } else {
            return [
                'icon'    => '🌙',
                'title'   => 'شب بخیر',
                'bento'   => 'شب بخیر، لحظاتتون آرام',
                'tag'     => 'شب بخیر، خوش آمدید 🌙'
            ];
        }
    }

    /**
     * Render Native Bento Grid Dock at bottom of login page
     */
    public static function render_bento_footer() {
        $lost_url  = wp_lostpassword_url();
        $home_url  = home_url('/');
        $greeting  = self::get_time_greeting();
        ?>
        <div id="dakhl-bento-dock-container" class="dakhl-bento-dock">
            <!-- Bento Row 1: Action Tiles (2 Equal 50/50 Symmetrical Capsules) -->
            <div class="dakhl-bento-row bento-row-top">
                <!-- Tile 1: Lost Password -->
                <a href="<?php echo esc_url($lost_url); ?>" class="dakhl-bento-tile bento-tile-btn bento-tile-lost">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="7.5" cy="15.5" r="5.5"/>
                        <path d="m21 2-9.6 9.6"/>
                        <path d="m15.5 7.5 3 3L22 7l-3-3"/>
                    </svg>
                    <span>بازیابی رمز عبور</span>
                </a>

                <!-- Tile 2: Back to Site -->
                <a href="<?php echo esc_url($home_url); ?>" class="dakhl-bento-tile bento-tile-btn bento-tile-back">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/>
                        <polyline points="9 22 9 12 15 12 15 22"/>
                    </svg>
                    <span>بازگشت به سایت</span>
                </a>
            </div>

            <!-- Bento Row 2: Dynamic Greeting & Language -->
            <div class="dakhl-bento-row bento-row-bottom">
                <!-- Tile 3: Dynamic Greeting (Replacing "سامانه ورود امن") -->
                <div class="dakhl-bento-tile bento-tile-greeting">
                    <div class="dakhl-greeting-inner">
                        <span class="dakhl-greeting-icon"><?php echo $greeting['icon']; ?></span>
                        <span class="dakhl-greeting-text"><?php echo esc_html($greeting['bento']); ?></span>
                    </div>
                </div>

                <!-- Tile 4: Language Switcher Slot -->
                <div id="dakhl-bento-lang-slot" class="dakhl-bento-tile bento-tile-lang">
                </div>
            </div>
        </div>

        <script>
        (function() {
            function organizeLoginLayout() {
                // 1. Move Bento Dock inside #login right after form
                var bento = document.getElementById('dakhl-bento-dock-container');
                var form = document.querySelector('#login form');
                if (bento && form) {
                    form.insertAdjacentElement('afterend', bento);
                }

                // 2. Move Language Switcher into Bento Slot and handle auto-change
                var lang = document.querySelector('.language-switcher');
                var slot = document.getElementById('dakhl-bento-lang-slot');
                if (lang && slot) {
                    slot.appendChild(lang);
                    var select = lang.querySelector('select');
                    if (select) {
                        select.addEventListener('change', function() {
                            if (this.form) this.form.submit();
                        });
                    }
                } else if (slot && !lang) {
                    slot.style.display = 'none';
                    var sec = document.querySelector('.bento-tile-greeting') || document.querySelector('.bento-tile-security');
                    if (sec) sec.style.flex = '1';
                }

                // 3. Make entire Remember Me pill clickable
                var forgetPill = document.querySelector('.forgetmenot');
                var chk = document.getElementById('rememberme');
                if (forgetPill && chk) {
                    forgetPill.addEventListener('click', function(e) {
                        if (e.target !== chk && e.target.tagName !== 'LABEL') {
                            chk.checked = !chk.checked;
                            chk.dispatchEvent(new Event('change', { bubbles: true }));
                        }
                    });
                }

                // 4. Sync Greeting with Visitor Local Time
                try {
                    var hour = new Date().getHours();
                    var g = { icon: '🌙', bento: 'شب بخیر، لحظاتتون آرام' };
                    if (hour >= 5 && hour < 12) {
                        g = { icon: '☀️', bento: 'صبح بخیر، روز پربرکتی داشته باشید' };
                    } else if (hour >= 12 && hour < 17) {
                        g = { icon: '🌤', bento: 'روز بخیر، پرانرژی باشید' };
                    } else if (hour >= 17 && hour < 21) {
                        g = { icon: '☕', bento: 'عصر بخیر، خسته نباشید' };
                    }
                    var iconEl = document.querySelector('.dakhl-greeting-icon');
                    var textEl = document.querySelector('.dakhl-greeting-text');
                    if (iconEl && textEl) {
                        iconEl.textContent = g.icon;
                        textEl.textContent = g.bento;
                    }
                } catch(e) {}
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', organizeLoginLayout);
            } else {
                organizeLoginLayout();
            }
        })();
        </script>
        <?php
    }
}
