<?php

namespace Dakhl\Core;

class CategoryCustomizations {

    public static function init() {
        // Taxonomy Add/Edit hooks
        add_action('product_cat_add_form_fields', [__CLASS__, 'add_category_fields'], 10, 1);
        add_action('product_cat_edit_form_fields', [__CLASS__, 'edit_category_fields'], 10, 1);
        
        // Save hooks
        add_action('created_product_cat', [__CLASS__, 'save_category_fields'], 10, 1);
        add_action('edited_product_cat', [__CLASS__, 'save_category_fields'], 10, 1);
        
        // Admin Scripts
        add_action('admin_enqueue_scripts', [__CLASS__, 'enqueue_admin_scripts']);
        
        // Frontend Display
        add_action('woocommerce_archive_description', [__CLASS__, 'display_category_banner'], 5);
    }

    public static function enqueue_admin_scripts($hook) {
        if ($hook === 'edit-tags.php' || $hook === 'term.php') {
            if (isset($_GET['taxonomy']) && $_GET['taxonomy'] === 'product_cat') {
                wp_enqueue_media();
                add_action('admin_footer', [__CLASS__, 'admin_media_js']);
            }
        }
    }

    public static function add_category_fields() {
        ?>
        <div class="form-field">
            <label for="dakhl_cat_banner_id">بنر اختصاصی دسته بندی (تصویر عریض)</label>
            <input type="hidden" id="dakhl_cat_banner_id" name="dakhl_cat_banner_id" value="">
            <div id="dakhl_cat_banner_preview" style="margin: 10px 0; max-width: 100%;"></div>
            <button type="button" class="button dakhl_upload_image_btn" data-target="dakhl_cat_banner_id" data-preview="dakhl_cat_banner_preview">آپلود/انتخاب تصویر</button>
            <button type="button" class="button dakhl_remove_image_btn" data-target="dakhl_cat_banner_id" data-preview="dakhl_cat_banner_preview" style="display:none; color: red;">حذف تصویر</button>
            <p class="description" style="margin-top: 5px;">سایز پیشنهادی برای فیکس شدن دقیق: <strong>1200 در 220 پیکسل</strong> (تصاویر بزرگتر یا کوچکتر به صورت خودکار فیکس باکس می‌شوند).</p>
        </div>

        <h3>متن‌های تبلیغاتی (اختیاری)</h3>
        <?php for ($i = 1; $i <= 2; $i++) : ?>
            <div class="form-field">
                <label for="dakhl_promo_<?php echo $i; ?>_text">متن تبلیغاتی <?php echo $i; ?></label>
                <input type="text" name="dakhl_promo_<?php echo $i; ?>_text" id="dakhl_promo_<?php echo $i; ?>_text" value="">
            </div>
            <div class="form-field">
                <label for="dakhl_promo_<?php echo $i; ?>_link">لینک تبلیغاتی <?php echo $i; ?></label>
                <input type="text" name="dakhl_promo_<?php echo $i; ?>_link" id="dakhl_promo_<?php echo $i; ?>_link" value="" dir="ltr">
            </div>
            <hr style="opacity:0.3; margin:15px 0;">
        <?php endfor; ?>
        <?php
    }

    public static function edit_category_fields($term) {
        $banner_id = get_term_meta($term->term_id, '_dakhl_cat_banner_id', true);
        ?>
        <tr class="form-field">
            <th scope="row" valign="top"><label for="dakhl_cat_banner_id">بنر اختصاصی دسته بندی</label></th>
            <td>
                <input type="hidden" id="dakhl_cat_banner_id" name="dakhl_cat_banner_id" value="<?php echo esc_attr($banner_id); ?>">
                <div id="dakhl_cat_banner_preview" style="margin: 10px 0; max-width: 100%;">
                    <?php if ($banner_id) : ?>
                        <?php echo wp_get_attachment_image($banner_id, 'medium', false, ['style' => 'max-width: 100%; height: auto;']); ?>
                    <?php endif; ?>
                </div>
                <button type="button" class="button dakhl_upload_image_btn" data-target="dakhl_cat_banner_id" data-preview="dakhl_cat_banner_preview">آپلود/انتخاب تصویر</button>
                <button type="button" class="button dakhl_remove_image_btn" data-target="dakhl_cat_banner_id" data-preview="dakhl_cat_banner_preview" style="<?php echo $banner_id ? '' : 'display:none;'; ?> color: red;">حذف تصویر</button>
                <p class="description">سایز پیشنهادی و ایده‌آل: 850x300 پیکسل. (تصاویر بزرگتر یا کوچکتر به صورت خودکار برش خورده و فیت می‌شوند)</p>
            </td>
        </tr>

        <tr><th colspan="2"><h3>متن‌های تبلیغاتی (اختیاری)</h3></th></tr>
        
        <?php for ($i = 1; $i <= 2; $i++) : 
            $text = get_term_meta($term->term_id, "_dakhl_promo_{$i}_text", true);
            $link = get_term_meta($term->term_id, "_dakhl_promo_{$i}_link", true);
        ?>
            <tr class="form-field">
                <th scope="row"><label for="dakhl_promo_<?php echo $i; ?>_text">متن تبلیغاتی <?php echo $i; ?></label></th>
                <td>
                    <input type="text" name="dakhl_promo_<?php echo $i; ?>_text" id="dakhl_promo_<?php echo $i; ?>_text" value="<?php echo esc_attr($text); ?>">
                </td>
            </tr>
            <tr class="form-field">
                <th scope="row"><label for="dakhl_promo_<?php echo $i; ?>_link">لینک تبلیغاتی <?php echo $i; ?></label></th>
                <td>
                    <input type="text" name="dakhl_promo_<?php echo $i; ?>_link" id="dakhl_promo_<?php echo $i; ?>_link" value="<?php echo esc_attr($link); ?>" dir="ltr">
                </td>
            </tr>
        <?php endfor; ?>
        <?php
    }

    public static function save_category_fields($term_id) {
        if (isset($_POST['dakhl_cat_banner_id'])) {
            $old_banner = get_term_meta($term_id, '_dakhl_cat_banner_id', true);
            $new_banner = sanitize_text_field($_POST['dakhl_cat_banner_id']);
            update_term_meta($term_id, '_dakhl_cat_banner_id', $new_banner);
            if ($old_banner !== $new_banner) {
                delete_term_meta($term_id, '_dakhl_cat_banner_colors');
            }
        }
        for ($i = 1; $i <= 2; $i++) {
            if (isset($_POST["dakhl_promo_{$i}_text"])) {
                update_term_meta($term_id, "_dakhl_promo_{$i}_text", sanitize_text_field($_POST["dakhl_promo_{$i}_text"]));
            }
            if (isset($_POST["dakhl_promo_{$i}_link"])) {
                update_term_meta($term_id, "_dakhl_promo_{$i}_link", sanitize_text_field($_POST["dakhl_promo_{$i}_link"]));
            }
        }
    }

    public static function admin_media_js() {
        ?>
        <script>
        jQuery(document).ready(function($){
            var custom_uploader;
            $('.dakhl_upload_image_btn').click(function(e) {
                e.preventDefault();
                var btn = $(this);
                var target_id = btn.data('target');
                var preview_id = btn.data('preview');

                if (custom_uploader) {
                    custom_uploader.open();
                    return;
                }

                custom_uploader = wp.media.frames.file_frame = wp.media({
                    title: 'انتخاب تصویر',
                    button: { text: 'انتخاب' },
                    multiple: false
                });

                custom_uploader.on('select', function() {
                    var attachment = custom_uploader.state().get('selection').first().toJSON();
                    $('#' + target_id).val(attachment.id);
                    $('#' + preview_id).html('<img src="'+attachment.url+'" style="max-width:100%;height:auto;"/>');
                    btn.siblings('.dakhl_remove_image_btn').show();
                });

                custom_uploader.open();
            });

            $('.dakhl_remove_image_btn').click(function(e){
                e.preventDefault();
                var btn = $(this);
                var target_id = btn.data('target');
                var preview_id = btn.data('preview');

                $('#' + target_id).val('');
                $('#' + preview_id).html('');
                btn.hide();
            });
        });
        </script>
        <?php
    }

    private static function get_image_dominant_colors($attachment_id) {
        $file_path = get_attached_file($attachment_id);
        if (!$file_path || !file_exists($file_path)) return false;

        $ext = strtolower(pathinfo($file_path, PATHINFO_EXTENSION));
        
        $img = null;
        if (in_array($ext, ['jpg', 'jpeg'])) {
            $img = @imagecreatefromjpeg($file_path);
        } elseif ($ext == 'png') {
            $img = @imagecreatefrompng($file_path);
        } elseif ($ext == 'webp') {
            $img = @imagecreatefromwebp($file_path);
        }

        if (!$img) return false;

        $thumb = imagecreatetruecolor(2, 1);
        imagecopyresampled($thumb, $img, 0, 0, 0, 0, 2, 1, imagesx($img), imagesy($img));

        $colors = [];
        for ($i = 0; $i < 2; $i++) {
            $rgb = imagecolorat($thumb, $i, 0);
            $r = ($rgb >> 16) & 0xFF;
            $g = ($rgb >> 8) & 0xFF;
            $b = $rgb & 0xFF;
            $colors[] = "$r, $g, $b";
        }

        imagedestroy($img);
        imagedestroy($thumb);

        return $colors;
    }

    public static function display_category_banner() {
        if (function_exists('is_product_category') && is_product_category()) {
            $term = get_queried_object();
            if (!$term) return;

            $banner_id = get_term_meta($term->term_id, '_dakhl_cat_banner_id', true);
            $promos = [];
            for ($i = 1; $i <= 2; $i++) {
                $text = get_term_meta($term->term_id, "_dakhl_promo_{$i}_text", true);
                $link = get_term_meta($term->term_id, "_dakhl_promo_{$i}_link", true);
                if (!empty($text)) {
                    $promos[] = ['text' => $text, 'link' => $link];
                }
            }

            if ($banner_id || !empty($promos)) {
                $colors = get_term_meta($term->term_id, '_dakhl_cat_banner_colors', true);
                if ($banner_id && empty($colors)) {
                    $colors = self::get_image_dominant_colors($banner_id);
                    if ($colors) {
                        update_term_meta($term->term_id, '_dakhl_cat_banner_colors', $colors);
                    }
                }
                
                $style_attr = '';
                if ($colors && is_array($colors) && count($colors) == 2) {
                    $style_attr = ' style="--promo-color-1: ' . esc_attr($colors[0]) . '; --promo-color-2: ' . esc_attr($colors[1]) . ';"';
                }

                echo '<div class="dakhl-category-top-banner-wrapper"' . $style_attr . '>';
                
                if ($banner_id) {
                    echo '<div class="dakhl-category-banner">';
                    echo wp_get_attachment_image($banner_id, 'full', false, ['class' => 'dakhl-cat-banner-img']);
                    echo '</div>';
                }

                if (!empty($promos)) {
                    echo '<div class="dakhl-category-promos">';
                    foreach ($promos as $promo) {
                        $href = !empty($promo['link']) ? esc_url($promo['link']) : '#';
                        echo '<a href="' . $href . '" class="dakhl-cat-promo-link">' . esc_html($promo['text']) . '</a>';
                    }
                    echo '</div>';
                }

                echo '</div>';
            }
        }
    }
}
