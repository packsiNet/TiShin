<?php
/**
 * Single Article Controller & Gutenberg Meta Manager - Dakhl Theme
 *
 * @package Dakhl
 */

namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class SingleArticle {

    public static function init() {
        // Register Post Meta in REST for Gutenberg
        add_action('init', [__CLASS__, 'register_post_meta_fields']);

        // Gutenberg Block Editor Script & Sidebar Panel
        add_action('enqueue_block_editor_assets', [__CLASS__, 'enqueue_gutenberg_assets']);

        // Save post hook for both Classic MetaBox and Gutenberg background updates
        add_action('save_post', [__CLASS__, 'save_meta_boxes'], 10, 2);

        // REST API Post Save Hook (Gutenberg)
        add_action('rest_after_insert_post', [__CLASS__, 'save_rest_meta'], 10, 3);
    }

    /**
     * Register Meta Fields for Gutenberg REST API
     */
    public static function register_post_meta_fields() {
        $fields = [
            '_dakhl_post_highlights'       => 'string',
            '_dakhl_post_reading_time'     => 'string',
            '_dakhl_post_layout'           => 'string',
            '_dakhl_post_hide_toc'         => 'string',
            '_dakhl_post_video_url'        => 'string',
            '_dakhl_is_featured_spotlight' => 'string',
        ];

        foreach ($fields as $field => $type) {
            register_post_meta('post', $field, [
                'show_in_rest'  => true,
                'single'        => true,
                'type'          => $type,
                'auth_callback' => '__return_true',
            ]);
        }
    }

    /**
     * Enqueue Gutenberg Sidebar Settings Panel Script
     */
    public static function enqueue_gutenberg_assets() {
        wp_enqueue_script(
            'dakhl-gutenberg-article-settings',
            get_template_directory_uri() . '/assets/js/gutenberg-article-settings.js',
            ['wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-data', 'wp-compose'],
            time(),
            true
        );
    }

    /**
     * Register Classic Meta Box
     */
    public static function register_meta_boxes() {
        add_meta_box(
            'dakhl_single_post_settings',
            '⚙️ تنظیمات و چکیده مقاله رخسار',
            [__CLASS__, 'render_meta_box'],
            'post',
            'normal',
            'high',
            ['__back_compat_meta_box' => false]
        );
    }

    /**
     * Render Classic Meta Box
     */
    public static function render_meta_box($post) {
        wp_nonce_field('dakhl_save_post_settings', 'dakhl_post_settings_nonce');

        $reading_time = get_post_meta($post->ID, '_dakhl_post_reading_time', true);
        $highlights   = get_post_meta($post->ID, '_dakhl_post_highlights', true);
        $layout       = get_post_meta($post->ID, '_dakhl_post_layout', true) ?: 'default';
        $hide_toc     = get_post_meta($post->ID, '_dakhl_post_hide_toc', true);
        $video_url    = get_post_meta($post->ID, '_dakhl_post_video_url', true);
        $is_featured  = get_post_meta($post->ID, '_dakhl_is_featured_spotlight', true);
        ?>
        <style>
            .dakhl-mb-wrap { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; direction: rtl; padding: 10px 0; }
            .dakhl-mb-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px; }
            .dakhl-mb-field { display: flex; flex-direction: column; gap: 6px; }
            .dakhl-mb-label { font-weight: 700; font-size: 13px; color: #1e293b; }
            .dakhl-mb-desc { font-size: 11.5px; color: #64748b; margin: 0; }
            .dakhl-mb-input, .dakhl-mb-select, .dakhl-mb-textarea {
                border: 1px solid #cbd5e1; border-radius: 8px; padding: 8px 12px; font-size: 13px; outline: none; background: #ffffff; width: 100%; box-sizing: border-box;
            }
            .dakhl-mb-input:focus, .dakhl-mb-textarea:focus { border-color: #2563eb; box-shadow: 0 0 0 2px rgba(37,99,235,0.15); }
            .dakhl-mb-full { grid-column: 1 / -1; }
        </style>

        <div class="dakhl-mb-wrap">
            <div class="dakhl-mb-grid">
                
                <!-- 1. Highlights / Key Takeaways -->
                <div class="dakhl-mb-field dakhl-mb-full">
                    <label class="dakhl-mb-label" for="dakhl_post_highlights">✨ چکیده و پیام کلیدی مقاله (هایلایت بالای متن):</label>
                    <textarea id="dakhl_post_highlights" name="dakhl_post_highlights" class="dakhl-mb-textarea" rows="3" placeholder="نکات کلیدی یا خلاصه ۳ خطی این مقاله را اینجا بنویسید..."><?php echo esc_textarea($highlights); ?></textarea>
                    <p class="dakhl-mb-desc">این متن به صورت یک کارت چشم‌نواز با آیکون ستاره در بالای محتوا قرار می‌گیرد. (در صورت خالی بودن، از چکیده گوتنبرگ استفاده می‌شود).</p>
                </div>

                <!-- 2. Custom Reading Time -->
                <div class="dakhl-mb-field">
                    <label class="dakhl-mb-label" for="dakhl_post_reading_time">⏱️ زمان مطالعه سفارشی:</label>
                    <input type="text" id="dakhl_post_reading_time" name="dakhl_post_reading_time" class="dakhl-mb-input" value="<?php echo esc_attr($reading_time); ?>" placeholder="مثال: ۵ دقیقه">
                    <p class="dakhl-mb-desc">اگر خالی باشد خودکار بر اساس کلمات محاسبه می‌شود.</p>
                </div>

                <!-- 3. Post Layout -->
                <div class="dakhl-mb-field">
                    <label class="dakhl-mb-label" for="dakhl_post_layout">📐 ساختار نمایش و سایدبار:</label>
                    <select id="dakhl_post_layout" name="dakhl_post_layout" class="dakhl-mb-select">
                        <option value="default" <?php selected($layout, 'default'); ?>>پیش‌فرض (سایدبار چسبان)</option>
                        <option value="fullwidth" <?php selected($layout, 'fullwidth'); ?>>تمام‌عرض بدون سایدبار (Full Width)</option>
                    </select>
                </div>

                <!-- 4. Video / Media URL -->
                <div class="dakhl-mb-field">
                    <label class="dakhl-mb-label" for="dakhl_post_video_url">🎥 لینک ویدیو یا صوت شاخص (اختیاری):</label>
                    <input type="url" id="dakhl_post_video_url" name="dakhl_post_video_url" class="dakhl-mb-input" value="<?php echo esc_attr($video_url); ?>" placeholder="لینک آپارات / یوتیوب / MP4" dir="ltr">
                </div>

                <!-- 5. Hide Table of Contents -->
                <div class="dakhl-mb-field">
                    <label class="dakhl-mb-label" for="dakhl_post_hide_toc">📑 فهرست عناوین (TOC):</label>
                    <label style="display: flex; align-items: center; gap: 8px; margin-top: 6px; cursor: pointer;">
                        <input type="checkbox" id="dakhl_post_hide_toc" name="dakhl_post_hide_toc" value="1" <?php checked($hide_toc, '1'); ?>>
                        <span style="font-size: 13px; font-weight: 600; color: #334155;">مخفی‌سازی فهرست عناوین برای این مقاله</span>
                    </label>
                </div>

                <!-- 6. Featured Spotlight Checkbox -->
                <div class="dakhl-mb-field dakhl-mb-full" style="background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 12px;">
                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer; margin: 0;">
                        <input type="checkbox" id="dakhl_is_featured_spotlight" name="dakhl_is_featured_spotlight" value="1" <?php checked($is_featured, '1'); ?>>
                        <strong style="font-size: 13px; color: #92400e;">⭐ تنظیم به عنوان مقاله ویژه سردبیر (Spotlight) در برگه مقالات</strong>
                    </label>
                </div>

            </div>
        </div>
        <?php
    }

    /**
     * Save Meta Box Fields via POST
     */
    public static function save_meta_boxes($post_id, $post = null) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        // Process POST data from Classic / Gutenberg Meta Box
        if (isset($_POST['dakhl_post_highlights'])) {
            update_post_meta($post_id, '_dakhl_post_highlights', sanitize_textarea_field(wp_unslash($_POST['dakhl_post_highlights'])));
        }

        if (isset($_POST['dakhl_post_reading_time'])) {
            update_post_meta($post_id, '_dakhl_post_reading_time', sanitize_text_field(wp_unslash($_POST['dakhl_post_reading_time'])));
        }

        if (isset($_POST['dakhl_post_layout'])) {
            update_post_meta($post_id, '_dakhl_post_layout', sanitize_text_field(wp_unslash($_POST['dakhl_post_layout'])));
        }

        if (isset($_POST['dakhl_post_video_url'])) {
            update_post_meta($post_id, '_dakhl_post_video_url', esc_url_raw(wp_unslash($_POST['dakhl_post_video_url'])));
        }

        if (isset($_POST['dakhl_post_hide_toc'])) {
            update_post_meta($post_id, '_dakhl_post_hide_toc', '1');
        } elseif (isset($_POST['dakhl_post_settings_nonce'])) {
            update_post_meta($post_id, '_dakhl_post_hide_toc', '0');
        }

        if (isset($_POST['dakhl_is_featured_spotlight'])) {
            update_post_meta($post_id, '_dakhl_is_featured_spotlight', '1');
        } elseif (isset($_POST['dakhl_post_settings_nonce'])) {
            update_post_meta($post_id, '_dakhl_is_featured_spotlight', '0');
        }
    }

    /**
     * Save REST Meta (Gutenberg)
     */
    public static function save_rest_meta($post, $request, $creating) {
        $meta = $request->get_param('meta');
        if (is_array($meta)) {
            foreach ($meta as $k => $v) {
                if (strpos($k, '_dakhl_') === 0) {
                    if ($k === '_dakhl_post_highlights') {
                        update_post_meta($post->ID, $k, sanitize_textarea_field($v));
                    } elseif ($k === '_dakhl_post_video_url') {
                        update_post_meta($post->ID, $k, esc_url_raw($v));
                    } else {
                        update_post_meta($post->ID, $k, sanitize_text_field($v));
                    }
                }
            }
        }
    }

    /**
     * Get Single Post Settings (with Theme Options Fallback)
     */
    public static function get_single_settings() {
        return [
            'enable_reading_progress' => Helper::get_option('single_post_enable_progress', '1'),
            'enable_toc'              => Helper::get_option('single_post_enable_toc', '1'),
            'enable_author_box'       => Helper::get_option('single_post_enable_author_box', '1'),
            'enable_feedback_box'     => Helper::get_option('single_post_enable_feedback_box', '1'),
            'enable_social_share'     => Helper::get_option('single_post_enable_social_share', '1'),
            'enable_post_nav'         => Helper::get_option('single_post_enable_post_nav', '1'),
            'enable_related_posts'    => Helper::get_option('single_post_enable_related_posts', '1'),
            'enable_sidebar'          => Helper::get_option('single_post_enable_sidebar', '1'),
        ];
    }
}
