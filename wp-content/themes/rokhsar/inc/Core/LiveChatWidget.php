<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Renders the Modern Live Chat floating widget on the frontend.
 */
class LiveChatWidget {

    public static function init() {
        $chat_enable = Helper::get_option('live_chat_enable', '');
        if ($chat_enable === '1') {
            add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
            add_action('wp_footer', [__CLASS__, 'render_widget']);
        }
    }

    public static function should_render() {
        $chat_enable = Helper::get_option('live_chat_enable', '');
        if ($chat_enable !== '1') {
            return false;
        }

        $display_pages = Helper::get_option('live_chat_display_pages', 'home_only');
        if ($display_pages === 'home_only') {
            return (is_front_page() || is_home());
        }

        return true;
    }

    public static function enqueue_assets() {
        if (!self::should_render()) {
            return;
        }

        $chat_css = '/assets/css/live-chat.css';
        $chat_js  = '/assets/js/live-chat.js';

        wp_enqueue_style(
            'dakhl-live-chat',
            get_template_directory_uri() . $chat_css,
            [],
            defined('DAKHL_VERSION') ? DAKHL_VERSION . '.' . time() : time()
        );

        $colors = self::get_resolved_colors();
        $primary_color = $colors['primary'];
        $grad_start    = $colors['grad_start'];
        $grad_mid      = $colors['grad_mid'];
        $grad_end      = $colors['grad_end'];
        $border_color  = $colors['border_color'];
        $text_color    = $colors['text_color'];
        $icon_color    = $colors['icon_color'];
        $agent_name    = Helper::get_option('live_chat_agent_name', 'پشتیبانی آنلاین رخسار');

        $inline_css = "
            :root {
                --dakhl-chat-primary: {$primary_color};
                --dakhl-chat-grad-start: {$grad_start};
                --dakhl-chat-grad-mid: {$grad_mid};
                --dakhl-chat-grad-end: {$grad_end};
                --dakhl-chat-border: {$border_color};
                --dakhl-chat-text: {$text_color};
                --dakhl-chat-icon: {$icon_color};
            }
        ";
        wp_add_inline_style('dakhl-live-chat', $inline_css);

        wp_enqueue_script(
            'dakhl-live-chat',
            get_template_directory_uri() . $chat_js,
            ['jquery'],
            defined('DAKHL_VERSION') ? DAKHL_VERSION . '.' . time() : time(),
            true
        );

        $current_user_name = '';
        $current_user_phone = '';
        if (is_user_logged_in()) {
            $user = wp_get_current_user();
            $current_user_name = $user->display_name;
            $current_user_phone = get_user_meta($user->ID, 'billing_phone', true) ?: '';
        }

        wp_localize_script('dakhl-live-chat', 'dakhl_chat', [
            'ajax_url'           => admin_url('admin-ajax.php'),
            'nonce'              => wp_create_nonce('dakhl_chat_nonce'),
            'is_logged_in'       => is_user_logged_in() ? 1 : 0,
            'current_user_name'  => $current_user_name,
            'current_user_phone' => $current_user_phone,
            'agent_name'         => $agent_name
        ]);
    }

    public static function render_widget() {
        if (!self::should_render()) {
            return;
        }

        $position       = Helper::get_option('live_chat_position', 'bottom-right');
        $colors         = self::get_resolved_colors();
        $primary_color  = $colors['primary'];
        $grad_start     = $colors['grad_start'];
        $grad_mid       = $colors['grad_mid'];
        $grad_end       = $colors['grad_end'];
        $border_color   = $colors['border_color'];
        $text_color     = $colors['text_color'];
        $icon_color     = $colors['icon_color'];
        $agent_name     = Helper::get_option('live_chat_agent_name', 'پشتیبانی آنلاین دخل');
        $welcome_msg    = Helper::get_option('live_chat_welcome_msg', 'سلام! پیام یا سوالتان را بنویسید، همکاران ما به محض مشاهده و آنلاین شدن بررسی و پاسخ می‌دهند.');
        $tooltip_enable = Helper::get_option('live_chat_tooltip_enable', '1');
        $tooltip_text   = Helper::get_option('live_chat_tooltip_text', 'ارسال پیام به پشتیبانی ✉️');

        $btn_text = '';
        if ($tooltip_enable === '1' && !empty($tooltip_text)) {
            $btn_text = $tooltip_text;
        }

        $is_left = ($position === 'bottom-left');
        $wrapper_class = $is_left ? 'pos-left' : 'pos-right';
        ?>
        <style>
            :root {
                --dakhl-chat-primary: <?php echo esc_attr($primary_color); ?>;
                --dakhl-chat-grad-start: <?php echo esc_attr($grad_start); ?>;
                --dakhl-chat-grad-mid: <?php echo esc_attr($grad_mid); ?>;
                --dakhl-chat-grad-end: <?php echo esc_attr($grad_end); ?>;
                --dakhl-chat-border: <?php echo esc_attr($border_color); ?>;
                --dakhl-chat-text: <?php echo esc_attr($text_color); ?>;
                --dakhl-chat-icon: <?php echo esc_attr($icon_color); ?>;
            }
            #dakhl-live-chat-wrapper {
                position: fixed;
                bottom: 24px;
                z-index: 998;
                font-family: inherit;
                direction: rtl;
            }
            #dakhl-live-chat-wrapper.pos-right { right: 24px; }
            #dakhl-live-chat-wrapper.pos-left { left: 24px; }
        </style>

        <div id="dakhl-live-chat-wrapper" class="<?php echo esc_attr($wrapper_class); ?>">
            <!-- Floating Button with Headset Icon & Smooth Collapsible Text -->
            <button id="dakhl-chat-toggle" class="dakhl-chat-toggle<?php echo empty($btn_text) ? ' is-icon-only' : ''; ?>" aria-label="<?php echo esc_attr($agent_name); ?>">
                <span class="dakhl-chat-pulse-ring"></span>
                <span class="dakhl-chat-btn-icon dakhl-chat-icon-open">
                    <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                        <path d="M5 22C5.53045 22 6.03915 21.7889 6.41423 21.4138C6.7893 21.0388 7 20.5301 7 20V14C7 13.4692 6.7893 12.9605 6.41423 12.5854C6.03915 12.2103 5.53045 12 5 12V11C5 9.14312 5.73751 7.36264 7.05026 6.04989C8.36302 4.73713 10.1435 4 12 4C13.8565 4 15.637 4.73713 16.9498 6.04989C18.2625 7.36264 19 9.14312 19 11V12C18.4696 12 17.9609 12.2103 17.5858 12.5854C17.2107 12.9605 17 13.4692 17 14V20H14C13.7348 20 13.4804 20.105 13.2929 20.2925C13.1054 20.4801 13 20.7344 13 21C13 21.2649 13.1054 21.5192 13.2929 21.7067C13.4804 21.8943 13.7348 22 14 22H19C20.146 21.9962 21.2561 21.5992 22.1443 20.8751C23.0326 20.151 23.6452 19.1437 23.8795 18.0219C24.1138 16.9001 23.9556 15.7318 23.4314 14.7127C22.9072 13.6936 22.0489 12.8855 21 12.4236V11C21 8.61269 20.0518 6.3235 18.364 4.63567C16.6761 2.94785 14.387 2 12 2C9.61306 2 7.32388 2.94785 5.63605 4.63567C3.94822 6.3235 3 8.61269 3 11V12.4236C1.95117 12.8855 1.09281 13.6936 0.568633 14.7127C0.0444543 15.7318 -0.113727 16.9001 0.120569 18.0219C0.354866 19.1437 0.967419 20.151 1.85568 20.8751C2.74394 21.5992 3.854 21.9962 5 22Z" fill="currentColor"/>
                    </svg>
                </span>
                <?php if (!empty($btn_text)): ?>
                    <span class="dakhl-chat-btn-text-wrap">
                        <span class="dakhl-chat-btn-text"><?php echo esc_html($btn_text); ?></span>
                    </span>
                <?php endif; ?>
                <span class="dakhl-chat-icon-close">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </span>
                <span class="dakhl-chat-unread-badge" style="display: none;">0</span>
            </button>

            <!-- Chat Window -->
            <div id="dakhl-chat-window" class="dakhl-chat-window dakhl-hidden">
                <!-- Header with Theme Gradient -->
                <div class="dakhl-chat-header">
                    <div class="dakhl-chat-header-info">
                        <div class="dakhl-chat-agent-avatar">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            <span class="dakhl-agent-online-dot"></span>
                        </div>
                        <div>
                            <h3 class="dakhl-chat-agent-title"><?php echo esc_html($agent_name); ?></h3>
                            <span class="dakhl-chat-status-text">پاسخگویی به محض آنلاین شدن پشتیبان</span>
                        </div>
                    </div>
                    <button id="dakhl-chat-close" class="dakhl-chat-header-close" aria-label="بستن">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <!-- Pre-chat Lead Form (Displayed before first message if name/phone missing) -->
                <div id="dakhl-chat-preform" class="dakhl-chat-preform" style="display: none;">
                    <div class="dakhl-preform-inner">
                        <h4 class="dakhl-preform-title">شروع گفتگوی آنلاین</h4>
                        <p class="dakhl-preform-desc">جهت ارتباط بهتر و پیگیری سریع پیام‌ها، لطفاً مشخصات خود را وارد نمایید:</p>

                        <form id="dakhl-preform-form">
                            <div class="dakhl-preform-field">
                                <label for="dakhl-pre-name">نام و نام خانوادگی</label>
                                <div class="dakhl-input-icon-wrap">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                    <input type="text" id="dakhl-pre-name" placeholder="مثلاً: علی رضایی" required autocomplete="name">
                                </div>
                            </div>

                            <div class="dakhl-preform-field">
                                <label for="dakhl-pre-phone">شماره همراه</label>
                                <div class="dakhl-input-icon-wrap">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                                    <input type="tel" id="dakhl-pre-phone" placeholder="۰۹۱۲۳۴۵۶۷۸۹" required autocomplete="tel" dir="ltr">
                                </div>
                            </div>

                            <button type="submit" id="dakhl-pre-submit" class="dakhl-preform-btn">
                                <span>شروع گفتگو</span>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                            </button>
                        </form>
                    </div>
                </div>
                
                <!-- Messages Body -->
                <div class="dakhl-chat-body" id="dakhl-chat-messages">
                    <?php if (!empty($welcome_msg)): ?>
                        <div class="dakhl-chat-message dakhl-msg-admin dakhl-msg-welcome">
                            <div class="dakhl-msg-content"><?php echo esc_html($welcome_msg); ?></div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Footer Input Bar -->
                <div class="dakhl-chat-footer" id="dakhl-chat-footer">
                    <form id="dakhl-chat-form">
                        <button type="button" id="dakhl-chat-mic-btn" class="dakhl-chat-action-btn" aria-label="ارسال پیام صوتی" title="ضبط و ارسال پیام صوتی">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>
                        </button>
                        <input type="text" id="dakhl-chat-input" placeholder="پیام خود را بنویسید..." autocomplete="off">
                        <button type="submit" id="dakhl-chat-submit" aria-label="ارسال">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        </button>
                    </form>

                    <!-- Live Voice Recording UI -->
                    <div id="dakhl-chat-voice-bar" class="dakhl-chat-voice-bar" style="display: none;">
                        <button type="button" id="dakhl-chat-voice-cancel" class="dakhl-voice-btn-cancel" title="لغو و حذف ضبط">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                        </button>
                        <div class="dakhl-voice-recording-info">
                            <span class="dakhl-voice-pulse"></span>
                            <span id="dakhl-voice-timer" class="dakhl-voice-timer">00:00</span>
                            <div class="dakhl-voice-waveform">
                                <span></span><span></span><span></span><span></span><span></span>
                            </div>
                        </div>
                        <button type="button" id="dakhl-chat-voice-send" class="dakhl-voice-btn-send" title="ارسال ویس">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        </button>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Curated Gradient Presets matching Rokhsar Theme Options
     */
    public static function get_preset_colors($preset_id) {
        $presets = [
            'lavender_aurora' => [
                'start'  => '#eef2ff',
                'mid'    => '#ede9fe',
                'end'    => '#fae8ff',
                'border' => '#c4b5fd',
                'text'   => '#312e81',
                'icon'   => '#7c3aed',
            ],
            'ocean_breeze' => [
                'start'  => '#e0f2fe',
                'mid'    => '#e0e7ff',
                'end'    => '#f0fdf4',
                'border' => '#7dd3fc',
                'text'   => '#0369a1',
                'icon'   => '#0284c7',
            ],
            'rose_peach' => [
                'start'  => '#fff1f2',
                'mid'    => '#ffe4e6',
                'end'    => '#fae8ff',
                'border' => '#f43f5e',
                'text'   => '#881337',
                'icon'   => '#e11d48',
            ],
            'mint_aurora' => [
                'start'  => '#ecfdf5',
                'mid'    => '#d1fae5',
                'end'    => '#e0f2fe',
                'border' => '#6ee7b7',
                'text'   => '#064e3b',
                'icon'   => '#059669',
            ],
            'golden_sunset' => [
                'start'  => '#fffbeb',
                'mid'    => '#fef3c7',
                'end'    => '#ffedd5',
                'border' => '#fcd34d',
                'text'   => '#78350f',
                'icon'   => '#d97706',
            ],
            'dark_luxury' => [
                'start'  => '#0f172a',
                'mid'    => '#1e1b4b',
                'end'    => '#311042',
                'border' => '#6366f1',
                'text'   => '#ffffff',
                'icon'   => '#818cf8',
            ],
            'midnight_slate' => [
                'start'  => '#020617',
                'mid'    => '#0f172a',
                'end'    => '#1e293b',
                'border' => '#38bdf8',
                'text'   => '#ffffff',
                'icon'   => '#38bdf8',
            ],
            'pearl_crystal' => [
                'start'  => '#f8fafc',
                'mid'    => '#f1f5f9',
                'end'    => '#e2e8f0',
                'border' => '#cbd5e1',
                'text'   => '#0f172a',
                'icon'   => '#64748b',
            ],
        ];
        return $presets[$preset_id] ?? null;
    }

    /**
     * Resolve final chat colors from selected preset or manual customizer
     */
    public static function get_resolved_colors() {
        $preset_id   = Helper::get_option('live_chat_preset', 'midnight_slate');
        $preset_data = self::get_preset_colors($preset_id);

        $default_start  = $preset_data ? $preset_data['start']  : '#020617';
        $default_mid    = $preset_data ? $preset_data['mid']    : '#0f172a';
        $default_end    = $preset_data ? $preset_data['end']    : '#1e293b';
        $default_border = $preset_data ? $preset_data['border'] : '#38bdf8';
        $default_text   = $preset_data ? $preset_data['text']   : '#ffffff';
        $default_icon   = $preset_data ? $preset_data['icon']   : '#38bdf8';

        $primary_color = Helper::get_option('live_chat_primary_color', '#0ea5e9');
        $grad_start    = Helper::get_option('live_chat_grad_start', $default_start);
        $grad_mid      = Helper::get_option('live_chat_grad_mid', $default_mid);
        $grad_end      = Helper::get_option('live_chat_grad_end', $default_end);
        $border_color  = Helper::get_option('live_chat_border_color', $default_border);
        $text_color    = Helper::get_option('live_chat_text_color', $default_text);
        $icon_color    = Helper::get_option('live_chat_icon_color', $default_icon);

        // If a preset is chosen and colors are unreadable (e.g. icon equals background), heal to preset definition
        if ($preset_data && (empty($grad_start) || $icon_color === $grad_mid || $icon_color === $grad_start)) {
            $grad_start   = $preset_data['start'];
            $grad_mid     = $preset_data['mid'];
            $grad_end     = $preset_data['end'];
            $border_color = $preset_data['border'];
            $text_color   = $preset_data['text'];
            $icon_color   = $preset_data['icon'];
        }

        return [
            'primary'      => $primary_color,
            'grad_start'   => $grad_start,
            'grad_mid'     => $grad_mid,
            'grad_end'     => $grad_end,
            'border_color' => $border_color,
            'text_color'   => $text_color,
            'icon_color'   => $icon_color,
        ];
    }
}

