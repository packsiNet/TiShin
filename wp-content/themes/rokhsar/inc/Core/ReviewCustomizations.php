<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class ReviewCustomizations {
    public function __construct() {
        if (!class_exists('WooCommerce')) {
            return;
        }

        // Helpful Voting AJAX
        add_action('wp_ajax_dakhl_helpful_vote', [$this, 'handle_helpful_vote']);
        add_action('wp_ajax_nopriv_dakhl_helpful_vote', [$this, 'handle_helpful_vote']);

        // Handle Image Uploads on Review Submission
        add_action('comment_post', [$this, 'save_review_images'], 10, 3);
        
        // Enqueue scripts for AJAX voting
        add_action('wp_enqueue_scripts', [$this, 'enqueue_review_scripts']);
        
        // Ensure form allows file upload (adding enctype)
        
        // AJAX Load Buyer Images
        add_action('wp_ajax_dakhl_load_buyer_images', [$this, 'load_buyer_images']);
        add_action('wp_ajax_nopriv_dakhl_load_buyer_images', [$this, 'load_buyer_images']);
        
        // Force 4 comments per page for products
        add_filter('option_comments_per_page', function($val) {
            if (function_exists('is_product') && is_product()) {
                return 4;
            }
            return $val;
        });
        add_filter('option_page_comments', function($val) {
            if (function_exists('is_product') && is_product()) {
                return '1';
            }
            return $val;
        });
    }

    public function load_buyer_images() {
        check_ajax_referer('dakhl_reviews_nonce', 'nonce');
        
        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        $offset = isset($_POST['offset']) ? intval($_POST['offset']) : 0;
        
        if (!$product_id) {
            wp_send_json_error(['message' => 'Invalid product.']);
        }
        
        $comments = get_comments([
            'post_id' => $product_id,
            'status' => 'approve',
            'meta_query' => [
                [
                    'key' => '_review_images',
                    'compare' => 'EXISTS'
                ]
            ]
        ]);
        
        $all_images = [];
        foreach ($comments as $comment) {
            $images = get_comment_meta($comment->comment_ID, '_review_images', true);
            if (is_array($images)) {
                foreach ($images as $img_id) {
                    $all_images[] = [
                        'img_id' => $img_id,
                        'comment' => $comment
                    ];
                }
            }
        }
        
        $limit = 1;
        $sliced = array_slice($all_images, $offset, $limit);
        
        ob_start();
        $persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        foreach ($sliced as $item) {
            $img_id = $item['img_id'];
            $c = $item['comment'];
            $img_src = wp_get_attachment_image_src($img_id, 'thumbnail');
            $full_src = wp_get_attachment_image_src($img_id, 'full');
            if ($img_src) {
                $author = esc_attr($c->comment_author);
                $fa_date = self::get_formatted_comment_date($c);
                
                $is_buyer = function_exists('wc_customer_bought_product') ? wc_customer_bought_product($c->comment_author_email, $c->user_id, $c->comment_post_ID) : false;
                $badge = $is_buyer ? 'خریدار' : 'مهمان';
                $content = esc_attr($c->comment_content);
                $upvotes = (int) get_comment_meta($c->comment_ID, '_helpful_upvotes', true);
                
                echo '<a href="javascript:void(0);" role="button" class="dakhl-buyer-img-trigger" ';
                echo 'data-full-img="'.esc_url($full_src[0]).'" ';
                echo 'data-author="'.$author.'" ';
                echo 'data-date="'.$fa_date.'" ';
                echo 'data-badge="'.$badge.'" ';
                echo 'data-content="'.$content.'" ';
                echo 'data-upvotes="'.$upvotes.'" ';
                echo '<div class="dakhl-buyer-img-thumb-frame">';
                echo '<img src="' . esc_url($img_src[0]) . '" alt="تصویر خریدار" loading="lazy">';
                echo '<span class="dakhl-buyer-img-hover-badge"><svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 3 21 3 21 9"></polyline><polyline points="9 21 3 21 3 15"></polyline><line x1="21" y1="3" x2="14" y2="10"></line><line x1="3" y1="21" x2="10" y2="14"></line></svg></span>';
                echo '</div></a>';
            }
        }
        $html = ob_get_clean();
        
        wp_send_json_success([
            'html' => $html,
            'has_more' => ($offset + $limit) < count($all_images)
        ]);
    }



    public function enqueue_review_scripts() {
        if (function_exists('is_product') && is_product()) {
            $reviews_js_path = get_template_directory() . '/assets/js/reviews.js';
            $reviews_ver = file_exists($reviews_js_path) ? (string) filemtime($reviews_js_path) : '1.0';
            wp_enqueue_script('dakhl-reviews', get_template_directory_uri() . '/assets/js/reviews.js', ['jquery'], $reviews_ver, true);
            wp_localize_script('dakhl-reviews', 'dakhl_reviews_ajax', [
                'ajax_url' => admin_url('admin-ajax.php'),
                'nonce' => wp_create_nonce('dakhl_helpful_vote_nonce')
            ]);
        }
    }

    public function handle_helpful_vote() {
        check_ajax_referer('dakhl_helpful_vote_nonce', 'nonce');
        
        $comment_id = isset($_POST['comment_id']) ? intval($_POST['comment_id']) : 0;
        $vote_type = isset($_POST['vote_type']) ? sanitize_text_field($_POST['vote_type']) : '';
        
        if (!$comment_id || !in_array($vote_type, ['up', 'down'])) {
            wp_send_json_error(['message' => 'اطلاعات نامعتبر است.']);
        }

        // Get user identifier
        $user_id = get_current_user_id();
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $identifier = $user_id ? 'user_' . $user_id : 'ip_' . $user_ip;

        $voted_users = get_comment_meta($comment_id, '_helpful_voted_users', true);
        if (!is_array($voted_users)) {
            $voted_users = [];
        }

        if (in_array($identifier, $voted_users)) {
            // Remove user from voted list
            $voted_users = array_diff($voted_users, [$identifier]);
            update_comment_meta($comment_id, '_helpful_voted_users', $voted_users);

            // Decrease counts
            $meta_key = $vote_type === 'up' ? '_helpful_upvotes' : '_helpful_downvotes';
            $current_votes = (int) get_comment_meta($comment_id, $meta_key, true);
            $new_votes = max(0, $current_votes - 1);
            update_comment_meta($comment_id, $meta_key, $new_votes);

            wp_send_json_success([
                'new_count' => $new_votes,
                'voted' => false,
                'message' => 'رای شما برداشته شد.'
            ]);
        }

        // Add user to voted list
        $voted_users[] = $identifier;
        update_comment_meta($comment_id, '_helpful_voted_users', $voted_users);

        // Update counts
        $meta_key = $vote_type === 'up' ? '_helpful_upvotes' : '_helpful_downvotes';
        $current_votes = (int) get_comment_meta($comment_id, $meta_key, true);
        $new_votes = $current_votes + 1;
        update_comment_meta($comment_id, $meta_key, $new_votes);

        wp_send_json_success([
            'new_count' => $new_votes,
            'voted' => true,
            'message' => 'رای شما ثبت شد.'
        ]);
    }

    public static function gregorian_to_jalali($gy, $gm, $gd) {
        $g_d_m = array(0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334);
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = 355666 + (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) + $gd + $g_d_m[$gm - 1];
        $jy = -1595 + (33 * ((int)($days / 12053)));
        $days %= 12053;
        $jy += 4 * ((int)($days / 1461));
        $days %= 1461;
        if ($days > 365) {
            $jy += (int)(($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        if ($days < 186) {
            $jm = 1 + (int)($days / 31);
            $jd = 1 + ($days % 31);
        } else {
            $jm = 7 + (int)(($days - 186) / 30);
            $jd = 1 + (($days - 186) % 30);
        }
        return array($jy, $jm, $jd);
    }

    /**
     * Get properly formatted Jalali comment date with Persian digits.
     * Prevents double-conversion bugs when Persian date plugins are active.
     */
    public static function get_formatted_comment_date($comment, $format = 'j F Y') {
        if (is_numeric($comment)) {
            $comment = get_comment($comment);
        }
        if (!$comment) {
            return '';
        }

        $year = (int) get_comment_date('Y', $comment);
        if ($year > 1300 && $year < 1600) {
            // Already Jalali from WordPress / Persian WooCommerce
            $date_str = get_comment_date($format, $comment);
        } else {
            // Gregorian date from WP core, convert to Jalali
            $ts = strtotime($comment->comment_date);
            $gy = (int) date('Y', $ts);
            $gm = (int) date('n', $ts);
            $gd = (int) date('j', $ts);
            list($jy, $jm, $jd) = self::gregorian_to_jalali($gy, $gm, $gd);
            
            $months = [
                1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
                4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
                7 => 'مهر', 8 => 'آبان', 9 => 'آذر',
                10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
            ];
            $month_name = isset($months[$jm]) ? $months[$jm] : '';
            $date_str = "{$jd} {$month_name} {$jy}";
        }

        if (class_exists('\\Dakhl\\Core\\Helper') && method_exists('\\Dakhl\\Core\\Helper', 'to_persian_num')) {
            return \Dakhl\Core\Helper::to_persian_num($date_str);
        }
        $persian_digits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return str_replace(range(0, 9), $persian_digits, $date_str);
    }

    public function save_review_images($comment_id, $comment_approved, $commentdata) {
        $post_id = isset($commentdata['comment_post_ID']) ? intval($commentdata['comment_post_ID']) : 0;
        if (!$post_id || get_post_type($post_id) !== 'product') {
            return;
        }

        // Check if there are uploaded files
        if (!empty($_FILES['review_images']['name']) && is_array($_FILES['review_images']['name']) && !empty($_FILES['review_images']['name'][0])) {
            require_once(ABSPATH . 'wp-admin/includes/image.php');
            require_once(ABSPATH . 'wp-admin/includes/file.php');
            require_once(ABSPATH . 'wp-admin/includes/media.php');

            $attachment_ids = [];
            $allowed_extensions = ['jpg', 'jpeg', 'png', 'webp'];
            $allowed_mimes = ['image/jpeg', 'image/png', 'image/webp'];
            $max_file_size = 4 * 1024 * 1024; // 4 MB limit
            $max_allowed_uploads = 5; // Max 5 images per review

            $files = $_FILES['review_images'];
            $count = min(count($files['name']), $max_allowed_uploads);

            for ($i = 0; $i < $count; $i++) {
                if (empty($files['name'][$i]) || $files['error'][$i] !== UPLOAD_ERR_OK) {
                    continue;
                }

                // Check file size
                if ($files['size'][$i] <= 0 || $files['size'][$i] > $max_file_size) {
                    continue;
                }

                // Validate extension
                $file_name = sanitize_file_name($files['name'][$i]);
                $ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
                if (!in_array($ext, $allowed_extensions, true)) {
                    continue;
                }

                // Validate image binary header and mime type
                $tmp_path = $files['tmp_name'][$i];
                if (!file_exists($tmp_path) || !is_uploaded_file($tmp_path)) {
                    continue;
                }

                $image_info = @getimagesize($tmp_path);
                if (!$image_info || !isset($image_info['mime']) || !in_array($image_info['mime'], $allowed_mimes, true)) {
                    continue;
                }

                // Strict WordPress check
                $check = wp_check_filetype_and_ext($tmp_path, $file_name, [
                    'jpg|jpeg|jpe' => 'image/jpeg',
                    'png'          => 'image/png',
                    'webp'         => 'image/webp',
                ]);
                if (!$check['ext'] || !$check['type']) {
                    continue;
                }

                $file = [
                    'name'     => $file_name,
                    'type'     => $check['type'],
                    'tmp_name' => $tmp_path,
                    'error'    => $files['error'][$i],
                    'size'     => $files['size'][$i]
                ];

                $_FILES = ['upload' => $file];

                $attachment_id = media_handle_upload('upload', $post_id);

                if (!is_wp_error($attachment_id)) {
                    $attachment_ids[] = $attachment_id;
                }
            }

            if (!empty($attachment_ids)) {
                update_comment_meta($comment_id, '_review_images', $attachment_ids);
            }
        }
    }

    public static function custom_review_callback($comment, $args, $depth) {
        $GLOBALS['comment'] = $comment;
        $is_buyer = function_exists('wc_customer_bought_product') ? wc_customer_bought_product($comment->comment_author_email, $comment->user_id, $comment->comment_post_ID) : false;
        $badge = $is_buyer ? '<span class="dakhl-buyer-badge">خریدار</span>' : '<span class="dakhl-guest-badge">مهمان</span>';
        $upvotes = (int) get_comment_meta($comment->comment_ID, '_helpful_upvotes', true);
        
        $fa_date = self::get_formatted_comment_date($comment);

        $user_id = get_current_user_id();
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $identifier = $user_id ? 'user_' . $user_id : 'ip_' . $user_ip;
        $voted_users = get_comment_meta($comment->comment_ID, '_helpful_voted_users', true);
        if (!is_array($voted_users)) {
            $voted_users = [];
        }
        $has_voted = in_array($identifier, $voted_users);
        $voted_class = $has_voted ? ' voted' : '';
        ?>
        <li <?php comment_class('dakhl-review-item'); ?> id="li-comment-<?php comment_ID(); ?>">
            <div id="comment-<?php comment_ID(); ?>" class="dakhl-review-box">
                <div class="dakhl-review-header">
                    <div class="dakhl-review-author">
                        <span class="dakhl-author-name"><?php comment_author(); ?></span>
                        <span class="dakhl-author-separator"></span>
                        <?php echo $badge; ?>
                    </div>
                    <div class="dakhl-review-meta">
                        <time class="dakhl-review-date" datetime="<?php echo get_comment_date('c'); ?>"><?php echo $fa_date; ?></time>
                    </div>
                </div>
                
                <div class="dakhl-review-content">
                    <div class="dakhl-review-text">
                        <?php comment_text(); ?>
                    </div>
                    <div class="dakhl-review-read-more-btn dakhl-read-more-btn dakhl-mobile-only">مشاهده بیشتر</div>
                </div>

                <div class="dakhl-review-footer">
                    <div class="dakhl-helpful-vote" data-comment-id="<?php comment_ID(); ?>">
                        <span class="dakhl-helpful-text">این دیدگاه مفید بود؟</span>
                        <button type="button" class="dakhl-vote-btn upvote<?php echo $voted_class; ?>" data-type="up">
                            <?php
                                $persian_digits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                                $fa_upvotes = str_replace(range(0, 9), $persian_digits, $upvotes);
                            ?>
                            <span class="dakhl-vote-count"><?php echo $fa_upvotes; ?></span>
                            <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg>
                        </button>
                    </div>
                </div>
            </div>
        <?php
    }
}
