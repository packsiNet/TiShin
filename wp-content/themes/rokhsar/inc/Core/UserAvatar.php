<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class UserAvatar {

    public static function init() {
        // AJAX endpoints for avatar management
        add_action('wp_ajax_dakhl_upload_avatar', [__CLASS__, 'ajax_upload_avatar']);
        add_action('wp_ajax_dakhl_delete_avatar', [__CLASS__, 'ajax_delete_avatar']);

        // Hook avatar filters
        add_filter('pre_get_avatar_data', [__CLASS__, 'filter_pre_get_avatar_data'], 10, 2);
        add_filter('pre_get_avatar', [__CLASS__, 'filter_pre_get_avatar'], 10, 3);
    }

    /**
     * Resolves the custom avatar URL for a given identifier (user ID, email, object).
     *
     * @param mixed $id_or_email
     * @return string|false
     */
    public static function get_custom_avatar_url($id_or_email) {
        $user_id = 0;

        if (is_numeric($id_or_email)) {
            $user_id = (int) $id_or_email;
        } elseif (is_string($id_or_email) && is_email($id_or_email)) {
            $user = get_user_by('email', $id_or_email);
            if ($user) {
                $user_id = $user->ID;
            }
        } elseif (is_object($id_or_email)) {
            if (isset($id_or_email->user_id) && (int)$id_or_email->user_id > 0) {
                $user_id = (int) $id_or_email->user_id;
            } elseif (isset($id_or_email->ID) && (int)$id_or_email->ID > 0) {
                $user_id = (int) $id_or_email->ID;
            } elseif (isset($id_or_email->post_author) && (int)$id_or_email->post_author > 0) {
                $user_id = (int) $id_or_email->post_author;
            } elseif (!empty($id_or_email->comment_author_email)) {
                $user = get_user_by('email', $id_or_email->comment_author_email);
                if ($user) {
                    $user_id = $user->ID;
                }
            }
        }

        if ($user_id > 0) {
            $custom_url = get_user_meta($user_id, 'dakhl_user_avatar', true);
            if (!empty($custom_url)) {
                return esc_url_raw($custom_url);
            }
        }

        return false;
    }

    /**
     * Filter for pre_get_avatar_data.
     */
    public static function filter_pre_get_avatar_data($args, $id_or_email) {
        $custom_url = self::get_custom_avatar_url($id_or_email);
        if ($custom_url) {
            $args['url'] = $custom_url;
            $args['found_avatar'] = true;
        }
        return $args;
    }

    /**
     * Filter for pre_get_avatar.
     */
    public static function filter_pre_get_avatar($avatar, $id_or_email, $args) {
        $custom_url = self::get_custom_avatar_url($id_or_email);
        if ($custom_url) {
            $size = isset($args['size']) ? (int)$args['size'] : 64;
            $class = isset($args['class']) ? (array)$args['class'] : [];
            $class[] = 'avatar';
            $class[] = 'avatar-' . $size;
            $class[] = 'photo';
            $class_str = esc_attr(implode(' ', array_unique($class)));
            $alt = isset($args['alt']) ? esc_attr($args['alt']) : '';
            return sprintf(
                '<img alt="%s" src="%s" class="%s" height="%d" width="%d" loading="lazy" decoding="async" style="object-fit:cover;border-radius:50%%;" />',
                $alt,
                esc_url($custom_url),
                $class_str,
                $size,
                $size
            );
        }
        return $avatar;
    }

    /**
     * Secure AJAX handler for avatar upload.
     */
    public static function ajax_upload_avatar() {
        check_ajax_referer('dakhl_avatar_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'لطفاً ابتدا وارد حساب کاربری خود شوید.']);
        }

        $user_id = get_current_user_id();

        if (empty($_FILES['avatar']) || !isset($_FILES['avatar']['error']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
            wp_send_json_error(['message' => 'خطایی در ارسال فایل رخ داد. لطفاً مجدداً تلاش کنید.']);
        }

        $file = $_FILES['avatar'];

        // Size limit: 3MB
        $max_size = 3 * 1024 * 1024;
        if ($file['size'] > $max_size) {
            wp_send_json_error(['message' => 'حجم فایل انتخابی بیش از ۳ مگابایت است.']);
        }

        // Validate image content via getimagesize
        $image_info = @getimagesize($file['tmp_name']);
        if ($image_info === false) {
            wp_send_json_error(['message' => 'فایل انتخابی یک تصویر معتبر نمی‌باشد.']);
        }

        // Check MIME type
        $allowed_mimes = [
            'image/jpeg' => 'jpg',
            'image/pjpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        $mime_type = $image_info['mime'];
        if (!array_key_exists($mime_type, $allowed_mimes)) {
            wp_send_json_error(['message' => 'تنها فرمت‌های تصویری معتبر (JPG, PNG, WEBP) قابل بارگذاری هستند.']);
        }

        // File extension validation
        $file_ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $valid_extensions = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($file_ext, $valid_extensions, true)) {
            wp_send_json_error(['message' => 'پسوند فایل مجاز نمی‌باشد.']);
        }

        // Include WordPress media handlers
        require_once(ABSPATH . 'wp-admin/includes/image.php');
        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/media.php');

        // Delete old avatar attachment if exists
        $old_attachment_id = (int) get_user_meta($user_id, 'dakhl_user_avatar_id', true);
        if ($old_attachment_id > 0) {
            wp_delete_attachment($old_attachment_id, true);
        }

        // Upload and attach
        $attachment_id = media_handle_upload('avatar', 0, [
            'post_title' => 'User Avatar ' . $user_id,
        ]);

        if (is_wp_error($attachment_id)) {
            wp_send_json_error(['message' => 'خطا در ذخیره‌سازی تصویر: ' . $attachment_id->get_error_message()]);
        }

        $avatar_url = wp_get_attachment_image_url($attachment_id, 'full');
        if (!$avatar_url) {
            $avatar_url = wp_get_attachment_url($attachment_id);
        }

        update_user_meta($user_id, 'dakhl_user_avatar', $avatar_url);
        update_user_meta($user_id, 'dakhl_user_avatar_id', $attachment_id);

        wp_send_json_success([
            'avatar_url' => $avatar_url,
            'message'    => 'تصویر نمایه با موفقیت بارگذاری و ذخیره شد.',
        ]);
    }

    /**
     * AJAX handler for deleting user avatar.
     */
    public static function ajax_delete_avatar() {
        check_ajax_referer('dakhl_avatar_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'لطفاً ابتدا وارد حساب کاربری خود شوید.']);
        }

        $user_id = get_current_user_id();

        $old_attachment_id = (int) get_user_meta($user_id, 'dakhl_user_avatar_id', true);
        if ($old_attachment_id > 0) {
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/media.php');
            wp_delete_attachment($old_attachment_id, true);
        }

        delete_user_meta($user_id, 'dakhl_user_avatar');
        delete_user_meta($user_id, 'dakhl_user_avatar_id');

        $default_avatar = get_avatar_url($user_id, ['size' => 120]);

        wp_send_json_success([
            'avatar_url' => $default_avatar,
            'message'    => 'تصویر نمایه با موفقیت حذف شد.',
        ]);
    }
}
