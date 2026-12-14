<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Image Optimizer Class
 * Handles automatic conversion of uploaded images to WebP format,
 * smart max-dimension downscaling, EXIF stripping, and bulk library optimization.
 */
class ImageOptimizer {

    public static function init() {
        // Register AJAX actions for Bulk Optimizer (always available in wp-admin)
        add_action('wp_ajax_dakhl_image_optimizer_scan', [__CLASS__, 'ajax_scan_media_library']);
        add_action('wp_ajax_dakhl_image_optimizer_batch', [__CLASS__, 'ajax_optimize_batch']);

        $webp_enable = Helper::get_option('webp_enable', '1');
        
        if ($webp_enable === '1') {
            // Hook into the upload process to convert the original image
            add_filter('wp_handle_upload', [__CLASS__, 'convert_upload_to_webp'], 10, 2);
            
            // Force WordPress to generate WebP sub-sizes (thumbnails)
            add_filter('image_editor_output_format', [__CLASS__, 'force_webp_subsizes']);

            // Show admin notice if WebP is not supported by the server
            add_action('admin_notices', [__CLASS__, 'check_webp_support_notice']);
        }
    }

    /**
     * Check PHP Server capabilities for WebP and image processing.
     */
    public static function get_server_status() {
        $has_imagick = extension_loaded('imagick') && class_exists('\Imagick');
        $has_gd = extension_loaded('gd') && function_exists('gd_info');

        $has_webp = false;
        if (function_exists('wp_image_editor_supports') && wp_image_editor_supports(['mime_type' => 'image/webp'])) {
            $has_webp = true;
        } elseif ($has_gd && function_exists('imagewebp')) {
            $has_webp = true;
        } elseif ($has_imagick) {
            try {
                if (in_array('WEBP', \Imagick::queryFormats())) {
                    $has_webp = true;
                }
            } catch (\Exception $e) {
                // Ignore
            }
        }

        $engine = 'نامشخص';
        if ($has_imagick) {
            $engine = 'ImageMagick (Imagick)';
        } elseif ($has_gd) {
            $engine = 'PHP GD Library';
        }

        return [
            'supports_webp' => $has_webp,
            'engine'        => $engine,
            'has_imagick'   => $has_imagick,
            'has_gd'        => $has_gd,
        ];
    }

    /**
     * Display an admin notice if WebP is enabled but server doesn't support it.
     */
    public static function check_webp_support_notice() {
        if (!function_exists('wp_image_editor_supports')) {
            return;
        }

        if (!wp_image_editor_supports(['mime_type' => 'image/webp'])) {
            echo '<div class="notice notice-error is-dismissible">';
            echo '<p><strong>خطای بهینه‌ساز تصاویر رخسار:</strong> سرور شما (یا لوکال هاست) از فرمت WebP پشتیبانی نمی‌کند! لطفاً اکستنشن GD یا Imagick با قابلیت پشتیبانی از WebP را در PHP فعال کنید تا تصاویر به WebP تبدیل شوند.</p>';
            echo '</div>';
        }
    }

    /**
     * Converts the uploaded image to WebP format, resizes if too large, and replaces original.
     */
    public static function convert_upload_to_webp($upload, $context) {
        // If there was an error with the upload, do nothing
        if (isset($upload['error']) || empty($upload['file'])) {
            return $upload;
        }

        $file_path = $upload['file'];
        $mime_type = $upload['type'];

        // Only process JPEGs and PNGs
        if (!in_array($mime_type, ['image/jpeg', 'image/png'], true)) {
            return $upload;
        }

        // Check if server supports WebP through WP native editor
        if (!function_exists('wp_image_editor_supports') || !wp_image_editor_supports(['mime_type' => 'image/webp'])) {
            return $upload;
        }

        $quality = (int) Helper::get_option('webp_quality', '80');
        if ($quality < 1 || $quality > 100) {
            $quality = 80;
        }

        $resize_large = Helper::get_option('image_resize_large', '1') === '1';
        $max_width    = (int) Helper::get_option('image_max_width', '1920');
        if ($max_width < 600) {
            $max_width = 1920;
        }

        // Generate new file path and URL with .webp extension
        $path_info = pathinfo($file_path);
        $new_file_name = $path_info['filename'] . '.webp';
        
        $dir = $path_info['dirname'];
        $new_file_path = wp_unique_filename($dir, $new_file_name);
        $new_file_full_path = trailingslashit($dir) . $new_file_path;

        // Use WordPress native Image Editor
        $editor = wp_get_image_editor($file_path);
        
        if (!is_wp_error($editor)) {
            // 1. Auto-resize if image is larger than max_width
            if ($resize_large) {
                $size = $editor->get_size();
                if (!empty($size['width']) && $size['width'] > $max_width) {
                    $editor->resize($max_width, null, false);
                }
            }

            // 2. Set quality
            $editor->set_quality($quality);
            
            // 3. Save the image as WebP
            $saved = $editor->save($new_file_full_path, 'image/webp');
            
            if (!is_wp_error($saved)) {
                // Remove the original file (if not configured to backup)
                $backup_original = Helper::get_option('image_backup_original', '0') === '1';
                if (!$backup_original) {
                    @unlink($file_path);
                }

                // Update the upload array with the new WebP details
                $upload['file'] = $new_file_full_path;
                
                // Update URL by replacing the old filename with the new one
                $old_file_name = basename($file_path);
                $upload['url'] = str_replace($old_file_name, $new_file_path, $upload['url']);
                $upload['type'] = 'image/webp';
            }
        }

        return $upload;
    }

    /**
     * Forces WordPress to use WebP format for all generated sub-sizes.
     */
    public static function force_webp_subsizes($formats) {
        $formats['image/jpeg'] = 'image/webp';
        $formats['image/png']  = 'image/webp';
        return $formats;
    }

    /**
     * AJAX: Scan Media Library to find uncompressed JPEG/PNG images
     */
    public static function ajax_scan_media_library() {
        check_ajax_referer('dakhl_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        global $wpdb;
        $total_images = (int) $wpdb->get_var("
            SELECT COUNT(*) FROM {$wpdb->posts} 
            WHERE post_type = 'attachment' 
            AND post_mime_type IN ('image/jpeg', 'image/png', 'image/webp')
        ");

        $legacy_ids = $wpdb->get_col("
            SELECT ID FROM {$wpdb->posts} 
            WHERE post_type = 'attachment' 
            AND post_mime_type IN ('image/jpeg', 'image/png')
            ORDER BY ID DESC
        ");

        $legacy_count = count($legacy_ids);
        $optimized_count = $total_images - $legacy_count;

        wp_send_json_success([
            'total'          => $total_images,
            'legacy_count'   => $legacy_count,
            'optimized'      => $optimized_count,
            'legacy_ids'     => array_map('intval', $legacy_ids),
        ]);
    }

    /**
     * AJAX: Optimize a batch of legacy attachments to WebP
     */
    public static function ajax_optimize_batch() {
        check_ajax_referer('dakhl_admin_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'Unauthorized']);
        }

        $attachment_ids = isset($_POST['ids']) ? array_map('intval', (array)$_POST['ids']) : [];
        if (empty($attachment_ids)) {
            wp_send_json_error(['message' => 'No IDs provided']);
        }

        if (!function_exists('wp_image_editor_supports') || !wp_image_editor_supports(['mime_type' => 'image/webp'])) {
            wp_send_json_error(['message' => 'سرور شما از WebP پشتیبانی نمی‌کند.']);
        }

        $quality = (int) Helper::get_option('webp_quality', '80');
        if ($quality < 1 || $quality > 100) {
            $quality = 80;
        }

        $processed = 0;
        $saved_bytes = 0;

        require_once ABSPATH . 'wp-admin/includes/image.php';

        foreach ($attachment_ids as $att_id) {
            $file_path = get_attached_file($att_id);
            if (!$file_path || !file_exists($file_path)) {
                continue;
            }

            $mime_type = get_post_mime_type($att_id);
            if (!in_array($mime_type, ['image/jpeg', 'image/png'], true)) {
                continue;
            }

            $orig_size = filesize($file_path);
            $path_info = pathinfo($file_path);
            $new_file_name = $path_info['filename'] . '.webp';
            $dir = $path_info['dirname'];
            $new_file_full_path = trailingslashit($dir) . $new_file_name;

            $editor = wp_get_image_editor($file_path);
            if (!is_wp_error($editor)) {
                $editor->set_quality($quality);
                $saved = $editor->save($new_file_full_path, 'image/webp');
                
                if (!is_wp_error($saved)) {
                    $new_size = filesize($new_file_full_path);
                    if ($orig_size > $new_size) {
                        $saved_bytes += ($orig_size - $new_size);
                    }

                    // Remove old file
                    @unlink($file_path);

                    // Update attachment post
                    update_attached_file($att_id, $new_file_full_path);
                    wp_update_post([
                        'ID'             => $att_id,
                        'post_mime_type' => 'image/webp'
                    ]);

                    // Regenerate thumbnails in WebP
                    $metadata = wp_generate_attachment_metadata($att_id, $new_file_full_path);
                    wp_update_attachment_metadata($att_id, $metadata);

                    $processed++;
                }
            }
        }

        wp_send_json_success([
            'processed'   => $processed,
            'saved_kb'    => round($saved_bytes / 1024),
            'message'     => $processed . ' تصویر با موفقیت بهینه شد.'
        ]);
    }
}

