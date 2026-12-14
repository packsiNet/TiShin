<?php

namespace Dakhl\Core;

class ProductVideoReviews {
    public static function init() {
        add_action('add_meta_boxes', array(__CLASS__, 'add_video_review_meta_box'));
        add_action('woocommerce_process_product_meta', array(__CLASS__, 'save_video_review_meta_box'));
        add_action('admin_enqueue_scripts', array(__CLASS__, 'enqueue_admin_scripts'));
        add_action('woocommerce_single_product_summary', array(__CLASS__, 'display_video_review_button'), 24);
    }

    public static function display_video_review_button() {
        global $product;
        if (!is_a($product, 'WC_Product')) return;
        
        $video_url = get_post_meta($product->get_id(), '_dakhl_video_url', true);
        $video_poster = get_post_meta($product->get_id(), '_dakhl_video_poster', true);
        $video_title = get_post_meta($product->get_id(), '_dakhl_video_title', true);
        $video_desc = get_post_meta($product->get_id(), '_dakhl_video_desc', true);

        if (!empty($video_url) && !empty($video_poster)) {
            $banner_title = Helper::get_option('product_video_banner_title', 'مشاهده ویدیوی بررسی');
            ?>
            <div class="dakhl-vr-summary-banner dakhl-vr-thumbnail" data-video-url="<?php echo esc_url($video_url); ?>" data-video-title="<?php echo esc_attr($video_title); ?>" data-video-desc="<?php echo esc_attr($video_desc); ?>">
                <div class="dakhl-vr-banner-content">
                    <div class="dakhl-vr-banner-icon">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="currentColor" stroke="none"><polygon points="6 4 18 12 6 20"></polygon></svg>
                    </div>
                    <div class="dakhl-vr-banner-text">
                        <span class="dakhl-vr-banner-title"><?php echo esc_html($banner_title); ?></span>
                    </div>
                </div>
                <div class="dakhl-vr-banner-img">
                    <img src="<?php echo esc_url($video_poster); ?>" alt="Video Cover">
                    <svg class="dakhl-vr-arrow" viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.2" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </div>
            </div>
            <?php
        }
    }

    public static function enqueue_admin_scripts($hook) {
        global $post;
        if (($hook == 'post.php' || $hook == 'post-new.php') && isset($post) && $post->post_type == 'product') {
            wp_enqueue_media();
        }
    }

    public static function add_video_review_meta_box() {
        add_meta_box(
            'dakhl_video_review_meta',
            'بررسی ویدیویی محصول (تیک‌تاک استایل)',
            array(__CLASS__, 'render_video_review_meta_box'),
            'product',
            'normal',
            'default'
        );
    }

    public static function render_video_review_meta_box($post) {
        $video_url = get_post_meta($post->ID, '_dakhl_video_url', true);
        $video_poster = get_post_meta($post->ID, '_dakhl_video_poster', true);
        $video_title = get_post_meta($post->ID, '_dakhl_video_title', true);
        $video_desc = get_post_meta($post->ID, '_dakhl_video_desc', true);

        wp_nonce_field('dakhl_save_video_review', 'dakhl_video_review_nonce');
        ?>
        <style>
            .dakhl-vr-row { margin-bottom: 15px; }
            .dakhl-vr-row label { display: block; font-weight: bold; margin-bottom: 5px; }
            .dakhl-vr-row .dakhl-input-group { display: flex; gap: 10px; max-width: 800px; }
            .dakhl-vr-row .dakhl-input-group input[type="text"] { flex: 1; padding: 8px; }
            .dakhl-vr-row textarea { width: 100%; max-width: 800px; padding: 8px; height: 100px; }
            .dakhl-vr-desc { color: #666; font-size: 12px; font-style: italic; margin-top: 5px; }
            .dakhl-vr-btn { padding: 0 15px; background: #2271b1; color: #fff; border: none; border-radius: 3px; cursor: pointer; }
            .dakhl-vr-btn:hover { background: #135e96; }
        </style>
        <div class="dakhl-vr-wrapper">
            <div class="dakhl-vr-row">
                <label for="dakhl_video_url">لینک ویدیو (MP4)</label>
                <div class="dakhl-input-group">
                    <input type="text" id="dakhl_video_url" name="dakhl_video_url" value="<?php echo esc_attr($video_url); ?>">
                    <button type="button" class="dakhl-vr-btn dakhl-upload-video-btn">انتخاب ویدیو</button>
                </div>
                <p class="dakhl-vr-desc">آدرس فایل ویدیو با فرمت mp4 را اینجا وارد کنید یا از دکمه انتخاب استفاده کنید.</p>
            </div>
            
            <div class="dakhl-vr-row">
                <label for="dakhl_video_poster">تصویر کاور ویدیو (پوستر)</label>
                <div class="dakhl-input-group">
                    <input type="text" id="dakhl_video_poster" name="dakhl_video_poster" value="<?php echo esc_attr($video_poster); ?>">
                    <button type="button" class="dakhl-vr-btn dakhl-upload-image-btn">انتخاب تصویر</button>
                </div>
                <p class="dakhl-vr-desc">لینک تصویر عمودی برای کاور ویدیو را قرار دهید.</p>
            </div>

            <div class="dakhl-vr-row">
                <label for="dakhl_video_title">عنوان ویدیو</label>
                <input type="text" id="dakhl_video_title" name="dakhl_video_title" value="<?php echo esc_attr($video_title); ?>">
            </div>

            <div class="dakhl-vr-row">
                <label for="dakhl_video_desc">توضیحات ویدیو</label>
                <textarea id="dakhl_video_desc" name="dakhl_video_desc"><?php echo esc_textarea($video_desc); ?></textarea>
                <p class="dakhl-vr-desc">توضیحاتی که زیر ویدیو نمایش داده می‌شود. اگر طولانی باشد، دکمه مشاهده بیشتر خواهد داشت.</p>
            </div>
        </div>
        <script>
        jQuery(document).ready(function($){
            var videoFrame;
            $('.dakhl-upload-video-btn').on('click', function(e) {
                e.preventDefault();
                if (videoFrame) {
                    videoFrame.open();
                    return;
                }
                videoFrame = wp.media({
                    title: 'انتخاب ویدیو',
                    button: { text: 'انتخاب این ویدیو' },
                    library: { type: 'video' },
                    multiple: false
                });
                videoFrame.on('select', function() {
                    var attachment = videoFrame.state().get('selection').first().toJSON();
                    $('#dakhl_video_url').val(attachment.url);
                });
                videoFrame.open();
            });

            var imageFrame;
            $('.dakhl-upload-image-btn').on('click', function(e) {
                e.preventDefault();
                if (imageFrame) {
                    imageFrame.open();
                    return;
                }
                imageFrame = wp.media({
                    title: 'انتخاب تصویر کاور',
                    button: { text: 'انتخاب این تصویر' },
                    library: { type: 'image' },
                    multiple: false
                });
                imageFrame.on('select', function() {
                    var attachment = imageFrame.state().get('selection').first().toJSON();
                    $('#dakhl_video_poster').val(attachment.url);
                });
                imageFrame.open();
            });
        });
        </script>
        <?php
    }

    public static function save_video_review_meta_box($post_id) {
        if (!isset($_POST['dakhl_video_review_nonce']) || !wp_verify_nonce($_POST['dakhl_video_review_nonce'], 'dakhl_save_video_review')) {
            return;
        }

        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }

        if (!current_user_can('edit_post', $post_id)) {
            return;
        }

        if (isset($_POST['dakhl_video_url'])) {
            update_post_meta($post_id, '_dakhl_video_url', sanitize_text_field($_POST['dakhl_video_url']));
        }
        if (isset($_POST['dakhl_video_poster'])) {
            update_post_meta($post_id, '_dakhl_video_poster', sanitize_text_field($_POST['dakhl_video_poster']));
        }
        if (isset($_POST['dakhl_video_title'])) {
            update_post_meta($post_id, '_dakhl_video_title', sanitize_text_field($_POST['dakhl_video_title']));
        }
        if (isset($_POST['dakhl_video_desc'])) {
            update_post_meta($post_id, '_dakhl_video_desc', sanitize_textarea_field($_POST['dakhl_video_desc']));
        }
    }
}
