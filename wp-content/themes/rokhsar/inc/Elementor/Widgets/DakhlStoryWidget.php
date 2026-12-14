<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Utils;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlStoryWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-stories';
    }

    public function get_title() {
        return __('استوری', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-circle-o';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    public function get_script_depends() {
        return ['swiper', 'swiper-js', 'elementor-frontend'];
    }

    public function get_style_depends() {
        return ['swiper-css', 'e-swiper'];
    }

    public static function to_persian_num($string) {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($english, $persian, (string)$string);
    }

    public static function format_views_count($number) {
        $num = intval($number);
        if ($num >= 1000000) {
            $formatted = round($num / 1000000, 1) . 'M';
        } elseif ($num >= 1000) {
            $formatted = round($num / 1000, 1) . 'k';
        } else {
            $formatted = number_format($num);
        }
        return self::to_persian_num($formatted);
    }

    public static function get_story_views($story_id, $initial_views = 0) {
        $views_map = get_option('dakhl_story_views', []);
        $current_real = isset($views_map[$story_id]) ? intval($views_map[$story_id]) : 0;
        return $current_real + intval($initial_views);
    }

    public static function ajax_record_view() {
        $story_id = isset($_POST['story_id']) ? sanitize_text_field($_POST['story_id']) : '';
        $initial = isset($_POST['initial_views']) ? intval($_POST['initial_views']) : 0;
        $is_unique = isset($_POST['is_unique']) ? intval($_POST['is_unique']) : 0;
        
        if (!empty($story_id)) {
            $views_map = get_option('dakhl_story_views', []);
            if (!is_array($views_map)) {
                $views_map = [];
            }
            $current = isset($views_map[$story_id]) ? intval($views_map[$story_id]) : 0;

            // Check if cookie already exists for this story (prevent duplicate increments)
            $cookie_name = 'dakhl_story_viewed_' . substr(md5($story_id), 0, 10);
            $has_viewed_cookie = isset($_COOKIE[$cookie_name]);

            if ($is_unique === 1 && !$has_viewed_cookie) {
                $current++;
                $views_map[$story_id] = $current;
                update_option('dakhl_story_views', $views_map);
                // Set cookie for 7 days
                @setcookie($cookie_name, '1', time() + (7 * 86400), '/');
            }

            $total = $current + $initial;
            wp_send_json_success([
                'count'     => $total,
                'formatted' => self::format_views_count($total),
            ]);
        }
        wp_send_json_error();
    }

    public static function get_story_likes($story_id, $initial_likes = 0) {
        $likes_map = get_option('dakhl_story_likes', []);
        $current_real = isset($likes_map[$story_id]) ? intval($likes_map[$story_id]) : 0;
        return $current_real + intval($initial_likes);
    }

    public static function is_story_liked_by_current_user($story_id) {
        $user_id = get_current_user_id();
        if ($user_id > 0) {
            $user_liked = get_user_meta($user_id, '_dakhl_liked_stories', true);
            if (is_array($user_liked) && in_array($story_id, $user_liked)) {
                return true;
            }
        }
        $cookie_name = 'dakhl_story_liked_' . substr(md5($story_id), 0, 10);
        return isset($_COOKIE[$cookie_name]);
    }

    public static function ajax_toggle_like() {
        $story_id = isset($_POST['story_id']) ? sanitize_text_field($_POST['story_id']) : '';
        $initial = isset($_POST['initial_likes']) ? intval($_POST['initial_likes']) : 0;

        if (empty($story_id)) {
            wp_send_json_error(['message' => __('شناسه استوری معتبر نیست.', 'dakhl')]);
        }

        $likes_map = get_option('dakhl_story_likes', []);
        if (!is_array($likes_map)) {
            $likes_map = [];
        }
        $current = isset($likes_map[$story_id]) ? intval($likes_map[$story_id]) : 0;

        $user_id = get_current_user_id();
        $cookie_name = 'dakhl_story_liked_' . substr(md5($story_id), 0, 10);
        $is_liked = false;

        if ($user_id > 0) {
            $user_liked = get_user_meta($user_id, '_dakhl_liked_stories', true);
            if (!is_array($user_liked)) {
                $user_liked = [];
            }
            if (in_array($story_id, $user_liked)) {
                // Unlike
                $user_liked = array_diff($user_liked, [$story_id]);
                update_user_meta($user_id, '_dakhl_liked_stories', array_values($user_liked));
                $current = max(0, $current - 1);
                $is_liked = false;
                @setcookie($cookie_name, '', time() - 3600, '/');
            } else {
                // Like
                $user_liked[] = $story_id;
                update_user_meta($user_id, '_dakhl_liked_stories', array_values($user_liked));
                $current++;
                $is_liked = true;
                @setcookie($cookie_name, '1', time() + (365 * 86400), '/');
            }
        } else {
            if (isset($_COOKIE[$cookie_name])) {
                // Unlike
                $current = max(0, $current - 1);
                $is_liked = false;
                @setcookie($cookie_name, '', time() - 3600, '/');
            } else {
                // Like
                $current++;
                $is_liked = true;
                @setcookie($cookie_name, '1', time() + (365 * 86400), '/');
            }
        }

        $likes_map[$story_id] = $current;
        update_option('dakhl_story_likes', $likes_map);

        $total = $current + $initial;
        wp_send_json_success([
            'count'     => $total,
            'formatted' => self::format_views_count($total),
            'liked'     => $is_liked,
        ]);
    }

    public static function get_story_comments_count($story_id) {
        global $wpdb;
        $count = $wpdb->get_var($wpdb->prepare("
            SELECT COUNT(c.comment_ID)
            FROM {$wpdb->comments} c
            INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id
            WHERE cm.meta_key = 'dakhl_story_id'
              AND cm.meta_value = %s
              AND c.comment_approved = '1'
        ", $story_id));
        return intval($count);
    }

    public static function get_story_latest_comment($story_id) {
        global $wpdb;
        $row = $wpdb->get_row($wpdb->prepare("
            SELECT c.comment_ID, c.comment_author, c.comment_author_email, c.user_id, c.comment_content
            FROM {$wpdb->comments} c
            INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id
            WHERE cm.meta_key = 'dakhl_story_id'
              AND cm.meta_value = %s
              AND c.comment_approved = '1'
            ORDER BY c.comment_date_gmt DESC
            LIMIT 1
        ", $story_id));

        if (!$row) {
            return null;
        }

        $avatar_url = get_avatar_url($row->user_id ? $row->user_id : $row->comment_author_email, ['size' => 64]);

        return [
            'text'   => wp_strip_all_tags($row->comment_content),
            'author' => !empty($row->comment_author) ? esc_html($row->comment_author) : __('کاربر مهمان', 'dakhl'),
            'avatar' => esc_url($avatar_url),
        ];
    }

    public static function ajax_get_comments() {
        $story_id = isset($_POST['story_id']) ? sanitize_text_field($_POST['story_id']) : '';
        if (empty($story_id)) {
            wp_send_json_error();
        }

        $comments = get_comments([
            'meta_key'   => 'dakhl_story_id',
            'meta_value' => $story_id,
            'status'     => 'approve',
            'order'      => 'ASC',
            'number'     => 100,
        ]);

        $list = [];
        foreach ($comments as $c) {
            $author_name = !empty($c->comment_author) ? $c->comment_author : __('کاربر مهمان', 'dakhl');
            $time_diff = human_time_diff(strtotime($c->comment_date), current_time('timestamp')) . ' ' . __('پیش', 'dakhl');
            $time_diff = self::to_persian_num($time_diff);
            $avatar_url = get_avatar_url($c->user_id ? $c->user_id : $c->comment_author_email, ['size' => 64]);

            $list[] = [
                'id'     => $c->comment_ID,
                'author' => esc_html($author_name),
                'avatar' => esc_url($avatar_url),
                'text'   => nl2br(esc_html($c->comment_content)),
                'time'   => esc_html($time_diff),
            ];
        }

        wp_send_json_success([
            'comments' => $list,
            'count'    => count($list),
            'count_f'  => self::to_persian_num(count($list)),
        ]);
    }

    public static function ajax_add_comment() {
        $story_id = isset($_POST['story_id']) ? sanitize_text_field($_POST['story_id']) : '';
        $text = isset($_POST['comment_text']) ? trim(sanitize_textarea_field($_POST['comment_text'])) : '';
        $author_name = isset($_POST['author_name']) ? trim(sanitize_text_field($_POST['author_name'])) : '';
        $post_id = isset($_POST['post_id']) ? intval($_POST['post_id']) : 0;
        $story_title = isset($_POST['story_title']) ? sanitize_text_field($_POST['story_title']) : '';

        if (empty($story_id) || empty($text)) {
            wp_send_json_error(['message' => __('متن دیدگاه نمی‌تواند خالی باشد.', 'dakhl')]);
        }

        $user_id = get_current_user_id();
        $user = $user_id ? get_userdata($user_id) : null;
        $author_email = '';

        if ($user) {
            $author_name = !empty($user->display_name) ? $user->display_name : $user->user_login;
            $author_email = $user->user_email;
        } else {
            if (empty($author_name)) {
                $author_name = __('کاربر مهمان', 'dakhl');
            }
            $author_email = 'guest_' . substr(md5($author_name . microtime()), 0, 8) . '@dakhl.local';
        }

        $comment_data = [
            'comment_post_ID'      => $post_id,
            'comment_author'       => $author_name,
            'comment_author_email' => $author_email,
            'comment_content'      => $text,
            'comment_type'         => 'dakhl_story',
            'user_id'              => $user_id,
            'comment_approved'     => 1, // Auto-approved immediately
            'comment_date'         => current_time('mysql'),
        ];

        $comment_id = wp_insert_comment($comment_data);
        if (!$comment_id) {
            wp_send_json_error(['message' => __('خطا در ثبت دیدگاه. لطفاً مجدداً تلاش کنید.', 'dakhl')]);
        }

        add_comment_meta($comment_id, 'dakhl_story_id', $story_id, true);
        if (!empty($story_title)) {
            add_comment_meta($comment_id, 'dakhl_story_title', $story_title, true);
        }

        $total_count = self::get_story_comments_count($story_id);
        $avatar_url = get_avatar_url($user_id ? $user_id : $author_email, ['size' => 64]);

        wp_send_json_success([
            'message' => __('دیدگاه شما با موفقیت ثبت شد.', 'dakhl'),
            'comment' => [
                'id'     => $comment_id,
                'author' => esc_html($author_name),
                'avatar' => esc_url($avatar_url),
                'text'   => nl2br(esc_html($text)),
                'time'   => __('همین الان', 'dakhl'),
            ],
            'count'   => $total_count,
            'count_f' => self::to_persian_num($total_count),
        ]);
    }

    public static function register_comment_columns($columns) {
        $columns['dakhl_story_badge'] = __('نوع دیدگاه', 'dakhl');
        return $columns;
    }

    public static function render_comment_columns($column, $comment_id) {
        if ($column === 'dakhl_story_badge') {
            $story_id = get_comment_meta($comment_id, 'dakhl_story_id', true);
            if ($story_id) {
                $story_title = get_comment_meta($comment_id, 'dakhl_story_title', true);
                echo '<span style="background:#e11d48;color:#fff;padding:2px 8px;border-radius:10px;font-size:11px;font-weight:bold;">' . esc_html__('استوری', 'dakhl') . '</span>';
                if ($story_title) {
                    echo '<br><small style="color:#64748b;">' . esc_html($story_title) . '</small>';
                }
            } else {
                echo '<span style="color:#94a3b8;font-size:11px;">' . esc_html__('عادی', 'dakhl') . '</span>';
            }
        }
    }

    protected function register_controls() {

        // ==================== CONTENT: STORIES REPEATER ==================== //
        $this->start_controls_section(
            'section_stories',
            [
                'label' => __('لیست استوری‌ها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'story_title',
            [
                'label'       => __('عنوان زیر آواتار', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('تخفیف ویژه', 'dakhl'),
                'placeholder' => __('مثلاً: تخفیف روز یا مراقبت مو', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'cover_image',
            [
                'label'   => __('تصویر کاور آواتار (دایره‌ای)', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'media_type',
            [
                'label'   => __('نوع محتوای استوری', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'video'   => __('ویدیو', 'dakhl'),
                    'image'   => __('تصویر (عکس تمام‌صفحه)', 'dakhl'),
                    'gallery' => __('گالری چند عکس (انتخاب همزمان چند تصویر)', 'dakhl'),
                ],
                'default' => 'video',
            ]
        );

        // Video Controls
        $repeater->add_control(
            'video_file',
            [
                'label'       => __('فایل ویدیو (رسانه‌های وردپرس)', 'dakhl'),
                'type'        => Controls_Manager::MEDIA,
                'media_type'  => 'video',
                'description' => __('فایل ویدیوی عمودی خود را انتخاب یا آپلود کنید.', 'dakhl'),
                'condition'   => ['media_type' => 'video'],
            ]
        );

        $repeater->add_control(
            'video_url_custom',
            [
                'label'       => __('یا لینک مستقیم ویدیو', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'https://example.com/story.mp4',
                'condition'   => ['media_type' => 'video'],
                'label_block' => true,
            ]
        );

        // Image Controls
        $repeater->add_control(
            'story_image',
            [
                'label'     => __('تصویر استوری (عمودی)', 'dakhl'),
                'type'      => Controls_Manager::MEDIA,
                'default'   => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
                'condition' => ['media_type' => 'image'],
            ]
        );

        $repeater->add_control(
            'image_duration',
            [
                'label'     => __('مدت زمان نمایش عکس (ثانیه)', 'dakhl'),
                'type'      => Controls_Manager::NUMBER,
                'default'   => 5,
                'min'       => 2,
                'max'       => 20,
                'condition' => ['media_type' => 'image'],
            ]
        );

        // Gallery Controls
        $repeater->add_control(
            'story_gallery',
            [
                'label'       => __('تصاویر گالری استوری (انتخاب همزمان چند عکس)', 'dakhl'),
                'type'        => Controls_Manager::GALLERY,
                'default'     => [],
                'description' => __('تصاویر مورد نظر برای این استوری را انتخاب کنید. هر تصویر به یک اسلاید مجزا تبدیل می‌شود.', 'dakhl'),
                'condition'   => ['media_type' => 'gallery'],
            ]
        );

        $repeater->add_control(
            'gallery_duration',
            [
                'label'     => __('مدت زمان نمایش هر عکس (ثانیه)', 'dakhl'),
                'type'      => Controls_Manager::NUMBER,
                'default'   => 5,
                'min'       => 2,
                'max'       => 20,
                'condition' => ['media_type' => 'gallery'],
            ]
        );

        // Extra Slides (Slide 2 to 6)
        $repeater->add_control(
            'heading_extra_slides',
            [
                'label'     => __('اسلایدهای بیشتر در این استوری (اختیاری)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $repeater->add_control(
            'enable_extra_slides',
            [
                'label'        => __('افزودن اسلایدهای بیشتر (ویدیو یا عکس)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
                'description'  => __('با روشن کردن این گزینه می‌توانید ویدیوها و عکس‌های بیشتری به این استوری بیفزایید.', 'dakhl'),
            ]
        );

        for ($s = 2; $s <= 6; $s++) {
            $repeater->add_control(
                "slide_{$s}_heading",
                [
                    'label'     => sprintf(__('اسلاید شماره %d', 'dakhl'), $s),
                    'type'      => Controls_Manager::HEADING,
                    'separator' => 'before',
                    'condition' => ['enable_extra_slides' => 'yes'],
                ]
            );
            $repeater->add_control(
                "slide_{$s}_type",
                [
                    'label'     => __('نوع رسانه', 'dakhl'),
                    'type'      => Controls_Manager::SELECT,
                    'options'   => [
                        'image' => __('تصویر', 'dakhl'),
                        'video' => __('ویدیو', 'dakhl'),
                    ],
                    'default'   => 'image',
                    'condition' => ['enable_extra_slides' => 'yes'],
                ]
            );
            $repeater->add_control(
                "slide_{$s}_image",
                [
                    'label'     => __('تصویر اسلاید', 'dakhl'),
                    'type'      => Controls_Manager::MEDIA,
                    'condition' => [
                        'enable_extra_slides' => 'yes',
                        "slide_{$s}_type"     => 'image',
                    ],
                ]
            );
            $repeater->add_control(
                "slide_{$s}_video",
                [
                    'label'      => __('فایل ویدیوی اسلاید', 'dakhl'),
                    'type'       => Controls_Manager::MEDIA,
                    'media_type' => 'video',
                    'condition'  => [
                        'enable_extra_slides' => 'yes',
                        "slide_{$s}_type"     => 'video',
                    ],
                ]
            );
            $repeater->add_control(
                "slide_{$s}_video_url",
                [
                    'label'       => __('یا لینک مستقیم ویدیو', 'dakhl'),
                    'type'        => Controls_Manager::TEXT,
                    'placeholder' => 'https://...',
                    'label_block' => true,
                    'condition'   => [
                        'enable_extra_slides' => 'yes',
                        "slide_{$s}_type"     => 'video',
                    ],
                ]
            );
            $repeater->add_control(
                "slide_{$s}_prod_id",
                [
                    'label'       => __('شناسه محصول این اسلاید (اختیاری)', 'dakhl'),
                    'type'        => Controls_Manager::NUMBER,
                    'placeholder' => __('مثلاً: 142', 'dakhl'),
                    'condition'   => ['enable_extra_slides' => 'yes'],
                ]
            );
        }

        // Views Counter
        $repeater->add_control(
            'initial_views',
            [
                'label'       => __('تعداد بازدید اولیه (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 0,
                'min'         => 0,
                'description' => __('تعداد بازدید اولیه را تعیین کنید که با بازدیدهای واقعی جمع شود.', 'dakhl'),
            ]
        );

        // Likes Controls
        $repeater->add_control(
            'allow_likes',
            [
                'label'        => __('امکان لایک کردن این استوری', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $repeater->add_control(
            'initial_likes',
            [
                'label'       => __('تعداد لایک اولیه (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 0,
                'min'         => 0,
                'condition'   => ['allow_likes' => 'yes'],
            ]
        );

        // Comments Controls
        $repeater->add_control(
            'allow_comments',
            [
                'label'        => __('امکان ارسال دیدگاه (کامنت)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('بسته', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('با خاموش کردن این گزینه، ثبت دیدگاه برای این استوری بسته خواهد شد.', 'dakhl'),
            ]
        );

        // Story Badge / Tag under circle
        $repeater->add_control(
            'story_badge_heading',
            [
                'label'     => __('برچسب / تگ زیر تصویر استوری (اختیاری)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $repeater->add_control(
            'story_badge_text',
            [
                'label'       => __('متن تگ زیر تصویر استوری', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('مثلاً: تخفیف ویژه، جدید', 'dakhl'),
                'description' => __('متنی کوتاه که زیر تصویر دایره‌ای استوری نمایش داده می‌شود.', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'story_badge_bg',
            [
                'label'     => __('رنگ پس‌زمینه تگ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'condition' => [
                    'story_badge_text!' => '',
                ],
            ]
        );

        $repeater->add_control(
            'story_badge_color',
            [
                'label'     => __('رنگ متن تگ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'condition' => [
                    'story_badge_text!' => '',
                ],
            ]
        );

        // Product Link
        $repeater->add_control(
            'heading_product',
            [
                'label'     => __('محصول متصل به استوری (اختیاری)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $repeater->add_control(
            'linked_product_id',
            [
                'label'       => __('شناسه (ID) محصول ووکامرس', 'dakhl'),
                'type'        => Controls_Manager::NUMBER,
                'placeholder' => 'مثلاً: 142',
                'description' => __('شناسه محصول را وارد کنید تا اطلاعات خودکار لود شود.', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'custom_prod_title',
            [
                'label'       => __('عنوان محصول دلخواه (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'custom_prod_price',
            [
                'label'       => __('قیمت محصول دلخواه (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('مثلاً: ۴۵,۰۰۰ تومان', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'custom_prod_link',
            [
                'label'       => __('لینک محصول دلخواه (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'https://your-site.com/product/...',
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'custom_prod_img',
            [
                'label' => __('عکس محصول دلخواه (اختیاری)', 'dakhl'),
                'type'  => Controls_Manager::MEDIA,
            ]
        );

        $this->add_control(
            'stories_list',
            [
                'label'       => __('استوری‌ها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    [
                        'story_title'   => __('تخفیف روز', 'dakhl'),
                        'media_type'    => 'video',
                        'initial_views' => 120,
                    ],
                    [
                        'story_title'   => __('آموزش آرایش', 'dakhl'),
                        'media_type'    => 'video',
                        'initial_views' => 345,
                    ],
                    [
                        'story_title'   => __('پرفروش‌ها', 'dakhl'),
                        'media_type'    => 'image',
                        'initial_views' => 580,
                    ],
                    [
                        'story_title'   => __('برند برتر', 'dakhl'),
                        'media_type'    => 'video',
                        'initial_views' => 210,
                    ],
                ],
                'title_field' => '{{{ story_title }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: LAYOUT & ALIGNMENT ==================== //
        $this->start_controls_section(
            'section_layout',
            [
                'label' => __('تنظیمات چیدمان و هم‌ترازی', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_responsive_control(
            'alignment',
            [
                'label'     => __('هم‌ترازی استوری‌ها', 'dakhl'),
                'type'      => Controls_Manager::CHOOSE,
                'options'   => [
                    'flex-start' => [
                        'title' => __('راست', 'dakhl'),
                        'icon'  => 'eicon-text-align-right',
                    ],
                    'center'     => [
                        'title' => __('وسط', 'dakhl'),
                        'icon'  => 'eicon-text-align-center',
                    ],
                    'flex-end'   => [
                        'title' => __('چپ', 'dakhl'),
                        'icon'  => 'eicon-text-align-left',
                    ],
                ],
                'default'   => 'center',
            ]
        );

        $this->add_control(
            'show_views_badge',
            [
                'label'        => __('نمایش تعداد بازدید (ویو)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_likes_button',
            [
                'label'        => __('نمایش دکمه لایک در استوری', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_comments_bar',
            [
                'label'        => __('نمایش بخش ارسال دیدگاه در استوری', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'edge_to_edge',
            [
                'label'        => __('چسبیدن به لبه‌های صفحه در موبایل', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_responsive_control(
            'edge_margin_bleed',
            [
                'label'      => __('میزان نفوذ به لبه‌ها (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 60,
                    ],
                ],
                'default'    => [
                    'size' => 15,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-stories-wrap.is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'avatar_size',
            [
                'label'      => __('اندازه دایره استوری (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 45,
                        'max' => 110,
                    ],
                ],
                'default'    => [
                    'size' => 72,
                ],
                'tablet_default' => [
                    'size' => 66,
                ],
                'mobile_default' => [
                    'size' => 60,
                ],
                'selectors'  => [
                    '{{WRAPPER}}' => '--dakhl-story-size: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'items_gap',
            [
                'label'   => __('فاصله بین استوری‌ها (px)', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min' => 4,
                        'max' => 30,
                    ],
                ],
                'default' => [
                    'size' => 14,
                ],
                'tablet_default' => [
                    'size' => 12,
                ],
                'mobile_default' => [
                    'size' => 10,
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: RINGS & COLORS ==================== //
        $this->start_controls_section(
            'style_section_visuals',
            [
                'label' => __('استایل حلقه‌ها، متن و مودال', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'ring_color_1',
            [
                'label'     => __('رنگ اول حلقه استوری جدید', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}}' => '--dakhl-story-ring-1: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'ring_color_2',
            [
                'label'     => __('رنگ دوم حلقه استوری جدید', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f59e0b',
                'selectors' => [
                    '{{WRAPPER}}' => '--dakhl-story-ring-2: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'seen_ring_color',
            [
                'label'     => __('رنگ حلقه استوری دیده‌شده (خاکستری)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#cbd5e1',
                'selectors' => [
                    '{{WRAPPER}}' => '--dakhl-story-seen-ring: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'ring_thickness',
            [
                'label'      => __('ضخامت رینگ دور استوری', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min'  => 1.5,
                        'max'  => 6,
                        'step' => 0.1,
                    ],
                ],
                'default'    => [
                    'size' => 2.8,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-story-svg-circle' => 'stroke-width: {{SIZE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ متن زیر آواتار', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1e293b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-story-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی متن زیر آواتار', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-story-title',
            ]
        );

        $this->add_control(
            'badge_font_size',
            [
                'label'      => __('اندازه فونت تگ زیر آواتار', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min'  => 8,
                        'max'  => 20,
                        'step' => 0.5,
                    ],
                ],
                'default'    => [
                    'size' => 11,
                    'unit' => 'px',
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-story-badge-tag' => 'font-size: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'backdrop_color',
            [
                'label'     => __('رنگ تاری پس‌زمینه مودال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(15, 23, 42, 0.60)',
                'selectors' => [
                    '#dakhl-global-story-modal .dakhl-story-backdrop' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: COMMENTS DRAWER ==================== //
        $this->start_controls_section(
            'style_section_comments_box',
            [
                'label' => __('استایل باکس دیدگاه‌ها (کامنت‌ها)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'drawer_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه باکس دیدگاه‌ها', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '#dakhl-global-story-modal .dakhl-story-comments-drawer' => 'background: {{VALUE}} !important;',
                    '#dakhl-global-story-modal .dakhl-sc-footer' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'drawer_title_color',
            [
                'label'     => __('رنگ عنوان سربرگ دیدگاه‌ها', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '#dakhl-global-story-modal .dakhl-sc-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'drawer_capsule_bg',
            [
                'label'     => __('رنگ پس‌زمینه کپسول دیدگاه‌ها', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '#dakhl-global-story-modal .dakhl-comment-item' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'drawer_comment_text_color',
            [
                'label'     => __('رنگ متن دیدگاه‌ها', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '#dakhl-global-story-modal .dakhl-comment-msg' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'drawer_comment_author_color',
            [
                'label'     => __('رنگ نام نویسنده دیدگاه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '#dakhl-global-story-modal .dakhl-comment-author' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'drawer_input_bg',
            [
                'label'     => __('رنگ پس‌زمینه کادر نوشتن پیام', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '#dakhl-global-story-modal .dakhl-sc-input-text' => 'background-color: {{VALUE}} !important;',
                    '#dakhl-global-story-modal .dakhl-sc-guest-row input' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'drawer_input_text_color',
            [
                'label'     => __('رنگ متن کادر نوشتن پیام', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '#dakhl-global-story-modal .dakhl-sc-input-text' => 'color: {{VALUE}} !important;',
                    '#dakhl-global-story-modal .dakhl-sc-guest-row input' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'drawer_accent_color',
            [
                'label'     => __('رنگ دکمه ارسال و نشان تعداد', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '#dakhl-global-story-modal .dakhl-sc-send-btn' => 'background: {{VALUE}} !important;',
                    '#dakhl-global-story-modal .dakhl-sc-count' => 'background: {{VALUE}} !important;',
                    '#dakhl-global-story-modal .dakhl-story-comment-badge' => 'background: {{VALUE}} !important;',
                    '#dakhl-global-story-modal .dakhl-sc-input-text:focus' => 'border-color: {{VALUE}} !important; box-shadow: 0 0 0 3px {{VALUE}}33 !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $stories = !empty($settings['stories_list']) ? $settings['stories_list'] : [];
        if (empty($stories)) {
            return;
        }

        $id = 'dakhl-stories-' . $this->get_id();
        $edge_to_edge = ($settings['edge_to_edge'] === 'yes');
        $show_views = ($settings['show_views_badge'] === 'yes');
        $show_likes = (!isset($settings['show_likes_button']) || $settings['show_likes_button'] === 'yes');
        $show_comments = (!isset($settings['show_comments_bar']) || $settings['show_comments_bar'] === 'yes');
        $wrap_classes = ['dakhl-stories-wrap'];
        if ($edge_to_edge) {
            $wrap_classes[] = 'is-edge-to-edge';
        }

        $gap_desktop = isset($settings['items_gap']['size']) ? intval($settings['items_gap']['size']) : 14;
        $gap_tablet  = isset($settings['items_gap_tablet']['size']) ? intval($settings['items_gap_tablet']['size']) : min($gap_desktop, 12);
        $gap_mobile  = isset($settings['items_gap_mobile']['size']) ? intval($settings['items_gap_mobile']['size']) : min($gap_desktop, 10);

        $align_desktop = !empty($settings['alignment']) ? $settings['alignment'] : 'center';
        $swiper_settings = [
            'slidesPerView'             => 'auto',
            'spaceBetween'              => $gap_mobile,
            'speed'                     => 350,
            'observer'                  => true,
            'observeParents'            => true,
            'slidesOffsetBefore'        => 12,
            'slidesOffsetAfter'         => 12,
            'breakpoints'               => [
                640 => [
                    'spaceBetween'       => $gap_tablet,
                    'slidesOffsetBefore' => 14,
                    'slidesOffsetAfter'  => 14,
                ],
                1025 => [
                    'spaceBetween'       => $gap_desktop,
                    'slidesOffsetBefore' => 16,
                    'slidesOffsetAfter'  => 16,
                ],
            ],
            'freeMode'                  => [
                'enabled'        => true,
                'sticky'         => false,
                'momentumBounce' => true,
            ],
            'watchOverflow'             => true,
        ];

        // Product Resolution Helper
        $resolve_product = function($prod_id, $custom_title = '', $custom_price = '', $custom_link = '', $custom_img = '') {
            $prod_title = $custom_title;
            $prod_price = $custom_price;
            $prod_link = $custom_link;
            $prod_img = $custom_img;

            if ($prod_id > 0 && function_exists('wc_get_product')) {
                $product = wc_get_product($prod_id);
                if ($product) {
                    if (empty($prod_title)) {
                        $prod_title = $product->get_name();
                    }
                    if (empty($prod_link)) {
                        $prod_link = $product->get_permalink();
                    }
                    if (empty($prod_img)) {
                        $thumb_url = wp_get_attachment_image_url($product->get_image_id(), 'thumbnail');
                        if ($thumb_url) $prod_img = $thumb_url;
                    }
                    if (empty($prod_price)) {
                        if ($product->is_type('variable')) {
                            $min_p = $product->get_variation_price('min', true);
                            $prod_price = self::to_persian_num(number_format((float)$min_p)) . ' تومان';
                        } else {
                            $prod_price = self::to_persian_num(number_format((float)$product->get_price())) . ' تومان';
                        }
                    }
                }
            }
            return [
                'title' => $prod_title,
                'price' => $prod_price,
                'link'  => $prod_link,
                'img'   => $prod_img,
            ];
        };

        // Prepare structured JSON data for the stories modal
        $stories_data = [];
        foreach ($stories as $idx => $item) {
            $media_type = !empty($item['media_type']) ? $item['media_type'] : 'video';
            $cover_url = !empty($item['cover_image']['url']) ? $item['cover_image']['url'] : Utils::get_placeholder_image_src();
            $story_title = !empty($item['story_title']) ? $item['story_title'] : '';

            $prod_id = !empty($item['linked_product_id']) ? intval($item['linked_product_id']) : 0;
            $custom_title = !empty($item['custom_prod_title']) ? $item['custom_prod_title'] : '';
            $custom_price = !empty($item['custom_prod_price']) ? $item['custom_prod_price'] : '';
            $custom_link = !empty($item['custom_prod_link']) ? $item['custom_prod_link'] : '';
            $custom_img = !empty($item['custom_prod_img']['url']) ? $item['custom_prod_img']['url'] : '';
            $default_prod = $resolve_product($prod_id, $custom_title, $custom_price, $custom_link, $custom_img);

            $slides = [];

            if ($media_type === 'gallery') {
                $gallery_duration = !empty($item['gallery_duration']) ? intval($item['gallery_duration']) : 5;
                $gallery_items = !empty($item['story_gallery']) && is_array($item['story_gallery']) ? $item['story_gallery'] : [];
                if (!empty($gallery_items)) {
                    foreach ($gallery_items as $g_item) {
                        $g_url = !empty($g_item['url']) ? $g_item['url'] : '';
                        if ($g_url) {
                            $slides[] = [
                                'type'     => 'image',
                                'url'      => $g_url,
                                'duration' => $gallery_duration,
                                'product'  => $default_prod,
                            ];
                        }
                    }
                }
                if (empty($slides)) {
                    $slides[] = [
                        'type'     => 'image',
                        'url'      => $cover_url,
                        'duration' => $gallery_duration,
                        'product'  => $default_prod,
                    ];
                }
            } else {
                $media_url = '';
                if ($media_type === 'video') {
                    if (!empty($item['video_file']['url'])) {
                        $media_url = $item['video_file']['url'];
                    } elseif (!empty($item['video_url_custom'])) {
                        $media_url = $item['video_url_custom'];
                    }
                } else {
                    if (!empty($item['story_image']['url'])) {
                        $media_url = $item['story_image']['url'];
                    } else {
                        $media_url = $cover_url;
                    }
                }
                $duration = !empty($item['image_duration']) ? intval($item['image_duration']) : 5;
                $slides[] = [
                    'type'     => $media_type,
                    'url'      => $media_url,
                    'duration' => $duration,
                    'product'  => $default_prod,
                ];
            }

            // Extra Slides (Slide 2 to 6)
            if (!empty($item['enable_extra_slides']) && $item['enable_extra_slides'] === 'yes') {
                for ($s = 2; $s <= 6; $s++) {
                    $s_type = !empty($item["slide_{$s}_type"]) ? $item["slide_{$s}_type"] : 'image';
                    $s_url = '';
                    if ($s_type === 'video') {
                        if (!empty($item["slide_{$s}_video"]['url'])) {
                            $s_url = $item["slide_{$s}_video"]['url'];
                        } elseif (!empty($item["slide_{$s}_video_url"])) {
                            $s_url = $item["slide_{$s}_video_url"];
                        }
                    } else {
                        if (!empty($item["slide_{$s}_image"]['url'])) {
                            $s_url = $item["slide_{$s}_image"]['url'];
                        }
                    }

                    if (!empty($s_url)) {
                        $s_prod_id = !empty($item["slide_{$s}_prod_id"]) ? intval($item["slide_{$s}_prod_id"]) : 0;
                        $s_prod = ($s_prod_id > 0) ? $resolve_product($s_prod_id) : $default_prod;
                        $slides[] = [
                            'type'     => $s_type,
                            'url'      => $s_url,
                            'duration' => !empty($item['image_duration']) ? intval($item['image_duration']) : 5,
                            'product'  => $s_prod,
                        ];
                    }
                }
            }

            $first_slide = $slides[0];
            $media_url = $first_slide['url'];
            $media_type = $first_slide['type'];
            $duration = $first_slide['duration'];
            $prod_title = $first_slide['product']['title'];
            $prod_price = $first_slide['product']['price'];
            $prod_link = $first_slide['product']['link'];
            $prod_img = $first_slide['product']['img'];

            $item_id = !empty($item['_id']) ? $item['_id'] : md5($story_title . '_' . $idx . '_' . $this->get_id());
            $unique_story_key = 'dakhl_story_' . $item_id;
            $current_views = self::get_story_views($unique_story_key, !empty($item['initial_views']) ? intval($item['initial_views']) : 0);

            $item_allow_likes = (!isset($item['allow_likes']) || $item['allow_likes'] === 'yes' || $item['allow_likes'] === '' || $item['allow_likes'] === true || $item['allow_likes'] === '1') && $show_likes;
            $item_allow_comments = (!isset($item['allow_comments']) || $item['allow_comments'] === 'yes' || $item['allow_comments'] === '' || $item['allow_comments'] === true || $item['allow_comments'] === '1') && $show_comments;
            $initial_likes = !empty($item['initial_likes']) ? intval($item['initial_likes']) : 0;
            $current_likes = self::get_story_likes($unique_story_key, $initial_likes);
            $is_liked = self::is_story_liked_by_current_user($unique_story_key);
            $comments_count = self::get_story_comments_count($unique_story_key);
            $latest_comment = self::get_story_latest_comment($unique_story_key);

            $badge_text = !empty($item['story_badge_text']) ? trim($item['story_badge_text']) : '';
            $badge_bg = !empty($item['story_badge_bg']) ? $item['story_badge_bg'] : '#e11d48';
            $badge_color = !empty($item['story_badge_color']) ? $item['story_badge_color'] : '#ffffff';

            $stories_data[] = [
                'id'               => $unique_story_key,
                'title'            => $story_title,
                'badge_text'       => $badge_text,
                'badge_bg'         => $badge_bg,
                'badge_color'      => $badge_color,
                'type'             => $media_type,
                'url'              => $media_url,
                'cover'            => $cover_url,
                'duration'         => $duration,
                'slides'           => $slides,
                'slides_count'     => count($slides),
                'initial_views'    => !empty($item['initial_views']) ? intval($item['initial_views']) : 0,
                'views'            => $current_views,
                'views_f'          => self::format_views_count($current_views),
                'allow_likes'      => $item_allow_likes,
                'initial_likes'    => $initial_likes,
                'likes'            => $current_likes,
                'likes_f'          => self::format_views_count($current_likes),
                'is_liked'         => $is_liked,
                'allow_comments'   => $item_allow_comments,
                'comments_count'   => $comments_count,
                'comments_count_f' => self::to_persian_num($comments_count),
                'latest_comment'   => $latest_comment,
                'product'          => [
                    'title' => $prod_title,
                    'price' => $prod_price,
                    'link'  => $prod_link,
                    'img'   => $prod_img,
                ],
            ];
        }

        $ajax_url = admin_url('admin-ajax.php');

        $drawer_bg = !empty($settings['drawer_bg_color']) ? $settings['drawer_bg_color'] : '';
        $drawer_title_col = !empty($settings['drawer_title_color']) ? $settings['drawer_title_color'] : '';
        $drawer_capsule_bg = !empty($settings['drawer_capsule_bg']) ? $settings['drawer_capsule_bg'] : '';
        $drawer_comment_txt = !empty($settings['drawer_comment_text_color']) ? $settings['drawer_comment_text_color'] : '';
        $drawer_author_col = !empty($settings['drawer_comment_author_color']) ? $settings['drawer_comment_author_color'] : '';
        $drawer_input_bg = !empty($settings['drawer_input_bg']) ? $settings['drawer_input_bg'] : '';
        $drawer_input_txt = !empty($settings['drawer_input_text_color']) ? $settings['drawer_input_text_color'] : '';
        $drawer_accent = !empty($settings['drawer_accent_color']) ? $settings['drawer_accent_color'] : '';
        ?>

        <style>
            :root {
                --dakhl-story-size: 72px;
                --dakhl-story-ring-1: var(--dakhl-primary, #0284c7);
                --dakhl-story-ring-2: #f59e0b;
                --dakhl-story-seen-ring: #cbd5e1;
            }

            .dakhl-stories-wrap {
                position: relative;
                width: 100%;
                min-height: 108px;
                box-sizing: border-box;
                direction: rtl;
                margin: 16px auto;
                font-family: inherit;
            }

            .dakhl-stories-wrap.is-edge-to-edge {
                margin-left: -15px !important;
                margin-right: -15px !important;
                width: calc(100% + 30px) !important;
            }

            .dakhl-stories-swiper {
                width: 100%;
                min-height: 108px;
                overflow: hidden;
                padding: 8px 12px;
                box-sizing: border-box;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }
            .dakhl-stories-swiper::-webkit-scrollbar {
                display: none !important;
                width: 0 !important;
                height: 0 !important;
            }
            .dakhl-stories-swiper .swiper-wrapper {
                display: flex;
                align-items: center;
                box-sizing: border-box;
            }
            .dakhl-stories-swiper .swiper-slide {
                width: auto !important;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
            }

            /* Desktop Alignment */
            @media (min-width: 1025px) {
                .dakhl-stories-wrap[data-align="center"] .swiper-wrapper {
                    justify-content: center !important;
                    transform: none !important;
                }
                .dakhl-stories-wrap[data-align="flex-start"] .swiper-wrapper {
                    justify-content: flex-start !important;
                    transform: none !important;
                }
                .dakhl-stories-wrap[data-align="flex-end"] .swiper-wrapper {
                    justify-content: flex-end !important;
                    transform: none !important;
                }
            }

            @media (max-width: 1024px) {
                .dakhl-stories-wrap.is-locked[data-align="center"] .swiper-wrapper {
                    justify-content: center !important;
                    transform: none !important;
                }
            }

            /* Story Avatar Circle - Centered Concentric Ring */
            .dakhl-story-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                gap: 6px;
                cursor: pointer;
                text-decoration: none;
                user-select: none;
                width: calc(var(--dakhl-story-size) + 16px);
                max-width: 96px;
                box-sizing: border-box;
                position: relative;
            }

            .dakhl-story-ring {
                position: relative;
                width: var(--dakhl-story-size);
                height: var(--dakhl-story-size);
                margin: 0 auto;
                flex-shrink: 0;
                box-sizing: border-box;
                display: block;
            }

            .dakhl-story-ring-svg {
                width: 100%;
                height: 100%;
                display: block;
                overflow: visible;
                user-select: none;
            }

            .dakhl-story-svg-circle {
                transition: stroke 0.3s ease;
            }

            /* Seen State (Gray Ring) */
            .dakhl-story-item.is-seen .dakhl-story-svg-circle {
                stroke: var(--dakhl-story-seen-ring, #cbd5e1) !important;
            }

            /* Story Badge Tag under circle */
            .dakhl-story-badge-tag {
                position: absolute;
                bottom: -7px;
                left: 50%;
                transform: translateX(-50%);
                font-size: 11px !important;
                font-weight: 500 !important;
                line-height: 1.25;
                padding: 2.5px 10px;
                border-radius: 14px;
                white-space: nowrap;
                z-index: 5;
                box-shadow: 0 2px 8px rgba(0,0,0,0.22);
                border: 1.5px solid #ffffff;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
                pointer-events: none;
                letter-spacing: normal;
            }
            .dakhl-story-item.has-badge-tag .dakhl-story-title {
                margin-top: 7px;
            }

            .dakhl-story-title {
                font-size: 11.5px;
                font-weight: 700;
                color: #1e293b;
                text-align: center;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                width: 100%;
                line-height: 1.3;
                margin: 0;
            }

            /* Views Badge on Avatar */
            .dakhl-story-views-badge {
                font-size: 10px;
                font-weight: 600;
                color: #94a3b8;
                display: inline-flex;
                align-items: center;
                gap: 3px;
                line-height: 1;
                margin-top: -2px;
            }
            .dakhl-story-views-badge svg {
                width: 11px;
                height: 11px;
                stroke: #94a3b8;
            }

            @media (max-width: 640px) {
                .dakhl-story-item {
                    width: calc(var(--dakhl-story-size) + 12px);
                    max-width: 76px;
                    gap: 4px;
                }
                .dakhl-story-title {
                    font-size: 10.5px;
                }
                .dakhl-story-views-badge {
                    font-size: 9px;
                    gap: 2px;
                }
                .dakhl-story-views-badge svg {
                    width: 10px;
                    height: 10px;
                }
            }

            @media (max-width: 380px) {
                .dakhl-story-item {
                    width: calc(var(--dakhl-story-size) + 8px);
                    max-width: 66px;
                    gap: 3px;
                }
                .dakhl-story-title {
                    font-size: 10px;
                }
            }

            /* ==================== INSTAGRAM STORY MODAL ==================== */
            .dakhl-story-modal {
                position: fixed;
                inset: 0;
                z-index: 9999999;
                display: none;
                align-items: center;
                justify-content: center;
                direction: rtl;
                overflow: hidden;
                -webkit-font-smoothing: antialiased !important;
                -moz-osx-font-smoothing: grayscale !important;
                text-rendering: optimizeLegibility !important;
            }
            .dakhl-story-modal.active {
                display: flex;
            }
            .dakhl-story-backdrop {
                position: absolute;
                inset: 0;
                background-color: rgba(15, 23, 42, 0.60);
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
            }

            /* 2D Viewport Dialog */
            .dakhl-story-dialog {
                position: relative;
                width: 100%;
                max-width: 420px;
                height: 94vh;
                max-height: 780px;
                background: transparent;
                z-index: 2;
                user-select: none !important;
                -webkit-user-select: none !important;
                touch-action: none !important;
                cursor: grab;
                -webkit-font-smoothing: antialiased !important;
                -moz-osx-font-smoothing: grayscale !important;
                text-rendering: optimizeLegibility !important;
            }
            .dakhl-story-dialog:active {
                cursor: grabbing;
            }

            /* Holding State - Fades out UI controls */
            .dakhl-story-dialog.is-holding .dakhl-story-top-bar,
            .dakhl-story-dialog.is-holding .dakhl-story-bottom-bar,
            .dakhl-story-dialog.is-holding .dakhl-story-nav-btn {
                opacity: 0 !important;
                pointer-events: none !important;
                transition: opacity 0.15s ease;
            }

            /* ==================== 2D SLIDES TRACK CONTAINER ==================== */
            .dakhl-story-slides-track {
                position: relative;
                width: 100%;
                height: 100%;
                overflow: hidden;
                border-radius: 20px;
                box-shadow: 0 20px 60px rgba(0,0,0,0.55);
            }

            .dakhl-story-slide {
                position: absolute;
                inset: 0;
                width: 100%;
                height: 100%;
                border-radius: 20px;
                overflow: hidden;
                background: #000000;
            }
            .dakhl-slide-current {
                transform: translateX(0);
                z-index: 2;
            }
            .dakhl-slide-next {
                transform: translateX(-100%);
                z-index: 1;
            }
            .dakhl-slide-prev {
                transform: translateX(100%);
                z-index: 1;
            }

            /* Full Story Card on Each Slide */
            .dakhl-story-card {
                position: relative;
                width: 100%;
                height: 100%;
                background: #000000;
                border-radius: 20px;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                box-sizing: border-box;
                -webkit-font-smoothing: antialiased !important;
                -moz-osx-font-smoothing: grayscale !important;
                text-rendering: optimizeLegibility !important;
            }

            /* Progress Bar at Top */
            .dakhl-story-progress-container {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                padding: 10px 10px 4px 10px;
                display: flex;
                gap: 4px;
                z-index: 20;
                background: linear-gradient(180deg, rgba(0,0,0,0.65) 0%, transparent 100%);
            }
            .dakhl-story-progress-seg {
                flex: 1;
                min-width: 0;
                height: 3px;
                background: rgba(255, 255, 255, 0.35);
                border-radius: 3px;
                overflow: hidden;
                position: relative;
            }
            .dakhl-story-progress-fill {
                position: absolute;
                top: 0;
                right: 0;
                bottom: 0;
                width: 0%;
                background: #ffffff;
                border-radius: 3px;
            }

            /* Top Bar */
            .dakhl-story-top-bar {
                position: absolute;
                top: 18px;
                left: 0;
                right: 0;
                padding: 0 12px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                z-index: 20;
                transition: opacity 0.2s ease;
            }
            .dakhl-story-top-info {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .dakhl-story-top-avatar {
                width: 32px !important;
                height: 32px !important;
                min-width: 32px !important;
                border-radius: 50% !important;
                object-fit: cover !important;
                border: 1.5px solid #ffffff !important;
                display: block !important;
            }
            .dakhl-story-top-meta {
                display: flex;
                flex-direction: column;
                gap: 1px;
            }
            .dakhl-story-top-name {
                color: #ffffff;
                font-size: 13px;
                font-weight: 800;
                margin: 0;
                text-shadow: 0 1px 3px rgba(0,0,0,0.8);
                -webkit-font-smoothing: antialiased !important;
                -moz-osx-font-smoothing: grayscale !important;
                text-rendering: optimizeLegibility !important;
            }
            .dakhl-story-top-views {
                color: rgba(255,255,255,0.85);
                font-size: 10.5px;
                font-weight: 600;
                display: inline-flex;
                align-items: center;
                gap: 3px;
                -webkit-font-smoothing: antialiased !important;
                -moz-osx-font-smoothing: grayscale !important;
                text-rendering: optimizeLegibility !important;
            }
            .dakhl-story-top-views svg {
                width: 12px;
                height: 12px;
                stroke: currentColor;
            }

            .dakhl-story-close-btn {
                background: rgba(15, 23, 42, 0.75);
                border: 1.5px solid rgba(255, 255, 255, 0.35);
                color: #ffffff;
                width: 36px;
                height: 36px;
                min-width: 36px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.45);
                transition: transform 0.2s ease, background 0.2s ease, border-color 0.2s ease;
                padding: 0;
            }
            .dakhl-story-close-btn:hover {
                background: rgba(15, 23, 42, 0.95);
                border-color: rgba(255, 255, 255, 0.6);
                transform: scale(1.08);
            }
            .dakhl-story-close-btn:active {
                transform: scale(0.94);
            }
            .dakhl-story-close-btn svg {
                width: 18px;
                height: 18px;
                stroke: #ffffff;
                stroke-width: 2.5;
                display: block;
            }

            /* Media View Inside Card */
            .dakhl-story-media-view {
                position: relative;
                width: 100%;
                height: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                background: #000000;
                overflow: hidden;
            }
            .dakhl-story-ambient-bg {
                position: absolute;
                inset: -20px;
                background-size: cover;
                background-position: center center;
                background-repeat: no-repeat;
                filter: blur(35px) brightness(0.65);
                transform: scale(1.15);
                z-index: 1;
                pointer-events: none;
                opacity: 0;
                transition: opacity 0.3s ease;
            }
            .dakhl-story-ambient-bg.active {
                opacity: 1;
            }
            .dakhl-story-media-view video,
            .dakhl-story-media-view img {
                position: relative;
                z-index: 2;
                width: 100%;
                height: 100%;
                object-fit: cover;
                object-position: center center;
                display: none;
                pointer-events: none !important;
                -webkit-user-drag: none !important;
                user-drag: none !important;
                -webkit-user-select: none !important;
                user-select: none !important;
            }
            .dakhl-story-media-view img.is-contained,
            .dakhl-story-media-view video.is-contained {
                width: auto !important;
                height: auto !important;
                max-width: 100% !important;
                max-height: 85% !important;
                object-fit: contain !important;
                margin: auto !important;
            }
            .dakhl-story-media-view video.active,
            .dakhl-story-media-view img.active {
                display: block !important;
            }

            /* Bottom Product Bar */
            .dakhl-story-bottom-bar {
                position: absolute;
                bottom: 0 !important;
                left: 0;
                right: 0;
                padding: 24px 12px 14px 12px;
                z-index: 20;
                background: linear-gradient(0deg, rgba(0,0,0,0.92) 0%, rgba(0,0,0,0.8) 35%, rgba(0,0,0,0.45) 70%, transparent 100%);
                transition: opacity 0.2s ease;
                box-sizing: border-box;
            }
            .dakhl-story-prod-pill {
                background: #ffffff !important;
                border-radius: 14px;
                padding: 8px 10px;
                display: flex;
                align-items: center;
                gap: 10px;
                text-decoration: none;
                box-shadow: 0 6px 22px rgba(0,0,0,0.35);
                box-sizing: border-box;
                max-width: 100%;
            }
            .dakhl-story-prod-img {
                width: 42px !important;
                height: 42px !important;
                min-width: 42px !important;
                max-width: 42px !important;
                border-radius: 10px !important;
                object-fit: cover !important;
                background: #ffffff;
                display: block !important;
                flex-shrink: 0 !important;
            }
            .dakhl-story-prod-info {
                display: flex;
                flex-direction: column;
                gap: 2px;
                flex-grow: 1;
                overflow: hidden;
                min-width: 0;
            }
            .dakhl-story-prod-title {
                font-size: 11.5px;
                font-weight: 700;
                color: #0f172a;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                margin: 0;
                line-height: 1.3;
                -webkit-font-smoothing: antialiased !important;
                -moz-osx-font-smoothing: grayscale !important;
                text-rendering: optimizeLegibility !important;
            }
            .dakhl-story-prod-price {
                font-size: 11.5px;
                font-weight: 800;
                color: #e11d48;
                line-height: 1.2;
                -webkit-font-smoothing: antialiased !important;
                -moz-osx-font-smoothing: grayscale !important;
                text-rendering: optimizeLegibility !important;
            }
            .dakhl-story-prod-btn {
                background: #e11d48;
                color: #ffffff;
                font-size: 11px;
                font-weight: 700;
                padding: 6px 12px;
                border-radius: 8px;
                white-space: nowrap;
                flex-shrink: 0;
                -webkit-font-smoothing: antialiased !important;
                -moz-osx-font-smoothing: grayscale !important;
                text-rendering: optimizeLegibility !important;
            }

            /* Desktop Arrows */
            .dakhl-story-nav-btn {
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                width: 42px;
                height: 42px;
                background: rgba(255, 255, 255, 0.25);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                color: #ffffff;
                cursor: pointer;
                z-index: 30;
                backdrop-filter: blur(6px);
                border: 1px solid rgba(255, 255, 255, 0.35);
                transition: background 0.2s ease, opacity 0.2s ease;
            }
            .dakhl-story-nav-btn:hover {
                background: rgba(255, 255, 255, 0.45);
            }
            .dakhl-story-nav-btn.prev-btn {
                right: -60px;
            }
            .dakhl-story-nav-btn.next-btn {
                left: -60px;
            }
            .dakhl-story-nav-btn svg {
                width: 20px;
                height: 20px;
            }

            @media (max-width: 768px) {
                .dakhl-story-modal {
                    padding: 0 !important;
                    margin: 0 !important;
                    width: 100vw !important;
                    height: 100vh !important;
                    height: 100dvh !important;
                    box-sizing: border-box;
                    border-radius: 0 !important;
                    align-items: stretch !important;
                    justify-content: stretch !important;
                }
                .dakhl-story-backdrop {
                    display: none !important;
                }
                .dakhl-story-dialog {
                    width: 100vw !important;
                    max-width: 100vw !important;
                    height: 100vh !important;
                    height: 100dvh !important;
                    max-height: none !important;
                    margin: 0 !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                }
                .dakhl-story-slides-track {
                    width: 100% !important;
                    height: 100% !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                }
                .dakhl-story-slide {
                    width: 100% !important;
                    height: 100% !important;
                    border-radius: 0 !important;
                }
                .dakhl-story-card {
                    width: 100% !important;
                    height: 100% !important;
                    border-radius: 0 !important;
                    box-shadow: none !important;
                }
                .dakhl-story-top-bar {
                    top: max(12px, env(safe-area-inset-top, 12px));
                    padding: 0 14px;
                }
                .dakhl-story-progress-container {
                    top: env(safe-area-inset-top, 0px);
                    padding: max(8px, env(safe-area-inset-top, 8px)) 12px 4px 12px;
                }
                .dakhl-story-bottom-bar {
                    bottom: 0 !important;
                    padding: 24px 14px max(14px, env(safe-area-inset-bottom, 14px)) 14px !important;
                }
                .dakhl-story-nav-btn {
                    display: none !important;
                }
                .dakhl-story-comments-drawer {
                    border-top-left-radius: 22px;
                    border-top-right-radius: 22px;
                    max-height: 80%;
                    bottom: 0;
                }
                .dakhl-sc-footer {
                    padding-bottom: max(12px, env(safe-area-inset-bottom, 12px));
                }
            }

            /* ==================== ACTIONS BAR & LIKES & COMMENTS ==================== */
            /* Floating subtle hearts animation */
            .dakhl-story-floating-hearts {
                position: absolute;
                inset: 0;
                pointer-events: none;
                overflow: hidden;
                z-index: 18;
            }
            .dakhl-floating-heart {
                position: absolute;
                bottom: 58px;
                left: 28px;
                pointer-events: none;
                animation: dakhlFloatHeartRise 2.4s cubic-bezier(0.2, 0.8, 0.4, 1) forwards;
                will-change: transform, opacity;
            }
            .dakhl-floating-heart svg {
                width: 100%;
                height: 100%;
                display: block;
                fill: #f43f5e;
                filter: drop-shadow(0 2px 6px rgba(244, 63, 94, 0.45));
            }
            @keyframes dakhlFloatHeartRise {
                0% {
                    opacity: 0;
                    transform: translate3d(0, 0, 0) scale(0.5) rotate(0deg);
                }
                18% {
                    opacity: 0.55;
                    transform: translate3d(var(--heart-x1, -6px), -40px, 0) scale(1) rotate(var(--heart-rot1, -12deg));
                }
                55% {
                    opacity: 0.35;
                    transform: translate3d(var(--heart-x2, 8px), -120px, 0) scale(1.08) rotate(var(--heart-rot2, 10deg));
                }
                85% {
                    opacity: 0.15;
                }
                100% {
                    opacity: 0;
                    transform: translate3d(var(--heart-x3, -4px), -210px, 0) scale(0.85) rotate(var(--heart-rot3, -6deg));
                }
            }

            /* Sleek floating latest comment bubble (Aligned Left) */
            .dakhl-story-latest-cmt-bubble {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                max-width: 86%;
                align-self: flex-end; /* Aligns to LEFT in RTL */
                margin-bottom: 8px;
                background: rgba(15, 23, 42, 0.80);
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
                border: 1px solid rgba(255, 255, 255, 0.22);
                border-radius: 22px;
                padding: 4px 5px 4px 12px;
                color: #ffffff;
                font-size: 11.5px;
                font-weight: 500;
                line-height: 1.3;
                cursor: pointer;
                user-select: none;
                box-shadow: 0 6px 18px rgba(0, 0, 0, 0.35), inset 0 1px 0 rgba(255, 255, 255, 0.12);
                animation: dakhlCommentSlideUp 0.75s cubic-bezier(0.16, 1, 0.3, 1) both;
                transform-origin: bottom left;
                transition: transform 0.25s ease, background 0.2s ease, box-shadow 0.25s ease;
                box-sizing: border-box;
            }
            .dakhl-story-latest-cmt-bubble:hover {
                background: rgba(15, 23, 42, 0.92);
                transform: translateY(-2px);
                box-shadow: 0 8px 24px rgba(0, 0, 0, 0.45);
            }
            .dakhl-story-latest-cmt-bubble:active {
                transform: scale(0.97);
            }
            @keyframes dakhlCommentSlideUp {
                0% {
                    opacity: 0;
                    transform: translateY(22px) scale(0.92);
                    filter: blur(4px);
                }
                60% {
                    opacity: 0.95;
                    filter: blur(0);
                }
                100% {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                    filter: blur(0);
                }
            }
            .dakhl-story-latest-cmt-avatar {
                width: 24px;
                height: 24px;
                border-radius: 50%;
                object-fit: cover;
                background: #1e293b;
                border: 1.5px solid rgba(255, 255, 255, 0.45);
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.3);
                flex-shrink: 0;
                display: block;
            }
            .dakhl-story-latest-cmt-text {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
                font-weight: 500;
                color: #f1f5f9;
            }

            .dakhl-story-actions-row {
                display: flex;
                align-items: center;
                gap: 8px;
                margin-top: 2px;
                width: 100%;
                box-sizing: border-box;
            }
            .dakhl-story-comment-trigger {
                flex: 1;
                display: flex;
                align-items: center;
                justify-content: space-between;
                background: rgba(255, 255, 255, 0.16);
                border: 1px solid rgba(255, 255, 255, 0.28);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                border-radius: 20px;
                height: 38px;
                padding: 0 12px;
                color: #ffffff;
                font-size: 11.5px;
                font-weight: 600;
                cursor: pointer;
                user-select: none;
                transition: background 0.2s, transform 0.15s;
                box-sizing: border-box;
            }
            .dakhl-story-comment-trigger:active {
                transform: scale(0.98);
                background: rgba(255, 255, 255, 0.25);
            }
            .dakhl-story-comment-trigger.is-disabled {
                opacity: 0.7;
            }
            .dakhl-story-comment-trigger-right {
                display: flex;
                align-items: center;
                gap: 6px;
                overflow: hidden;
                min-width: 0;
                flex: 1;
            }
            .dakhl-story-comment-text {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            }
            .dakhl-story-comment-trigger svg {
                width: 16px;
                height: 16px;
                stroke: #ffffff;
                flex-shrink: 0;
            }
            .dakhl-story-comment-badge {
                background: rgba(255, 255, 255, 0.28);
                color: #ffffff;
                font-size: 10.5px;
                font-weight: 700;
                padding: 2px 7px;
                border-radius: 10px;
                line-height: 1.2;
            }
            .dakhl-story-like-btn {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 5px;
                background: rgba(255, 255, 255, 0.16);
                border: 1px solid rgba(255, 255, 255, 0.28);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                border-radius: 20px;
                height: 38px;
                padding: 0 14px;
                color: #ffffff;
                font-size: 11.5px;
                font-weight: 700;
                cursor: pointer;
                user-select: none;
                transition: background 0.2s, transform 0.15s, border-color 0.2s;
                box-sizing: border-box;
                flex-shrink: 0;
            }
            .dakhl-story-like-btn:active {
                transform: scale(0.95);
            }
            .dakhl-story-like-icon {
                width: 18px;
                height: 18px;
                stroke: #ffffff;
                fill: transparent;
                transition: fill 0.2s, stroke 0.2s, transform 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275);
            }
            .dakhl-story-like-btn.is-liked {
                background: rgba(225, 29, 72, 0.25);
                border-color: rgba(225, 29, 72, 0.5);
            }
            .dakhl-story-like-btn.is-liked .dakhl-story-like-icon {
                fill: #e11d48;
                stroke: #e11d48;
                transform: scale(1.15);
            }
            .dakhl-story-like-btn.pop .dakhl-story-like-icon {
                animation: dakhlHeartBeat 0.35s ease;
            }
            @keyframes dakhlHeartBeat {
                0% { transform: scale(1); }
                50% { transform: scale(1.4); }
                100% { transform: scale(1.15); }
            }
            /* Center Big Heart Double-Tap Animation */
            .dakhl-story-big-heart {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%) scale(0);
                z-index: 28;
                pointer-events: none;
                display: flex;
                align-items: center;
                justify-content: center;
                width: 90px;
                height: 90px;
            }
            .dakhl-story-big-heart svg {
                width: 100%;
                height: 100%;
                fill: #e11d48;
                filter: drop-shadow(0 4px 20px rgba(225, 29, 72, 0.8));
            }
            .dakhl-story-big-heart.animating {
                animation: dakhlBigHeartPop 0.8s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
            }
            @keyframes dakhlBigHeartPop {
                0% { opacity: 0; transform: translate(-50%, -50%) scale(0.2); }
                35% { opacity: 1; transform: translate(-50%, -50%) scale(1.25); }
                65% { opacity: 1; transform: translate(-50%, -50%) scale(1); }
                100% { opacity: 0; transform: translate(-50%, -50%) scale(1.4); }
            }
            /* Comments Drawer Backdrop & Overlay */
            .dakhl-sc-backdrop {
                position: absolute;
                inset: 0;
                background: rgba(0, 0, 0, 0.55);
                backdrop-filter: blur(3px);
                -webkit-backdrop-filter: blur(3px);
                z-index: 45;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: opacity 0.28s ease, visibility 0.28s ease;
                border-radius: 20px;
            }
            .dakhl-story-dialog.is-comments-open .dakhl-sc-backdrop {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
                cursor: pointer;
            }

            /* Comments Drawer */
            .dakhl-story-comments-drawer {
                position: absolute;
                bottom: 0;
                left: 0;
                right: 0;
                height: 72%;
                max-height: 520px;
                background: #0f172a;
                background: linear-gradient(180deg, #131d33 0%, #0b1120 100%);
                border-top-left-radius: 22px;
                border-top-right-radius: 22px;
                box-shadow: 0 -12px 40px rgba(0,0,0,0.75);
                border-top: 1px solid rgba(255,255,255,0.18);
                display: flex;
                flex-direction: column;
                z-index: 50;
                transform: translateY(105%);
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: transform 0.32s cubic-bezier(0.2, 0.9, 0.3, 1), opacity 0.25s ease, visibility 0.32s;
                user-select: auto !important;
                -webkit-user-select: auto !important;
                touch-action: auto !important;
                overflow: hidden;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            }
            .dakhl-story-comments-drawer,
            .dakhl-story-comments-drawer * {
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            }
            .dakhl-story-comments-drawer.is-open {
                transform: translateY(0);
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }
            .dakhl-sc-handle-bar {
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 10px 0 6px 0;
                cursor: pointer;
                flex-shrink: 0;
            }
            .dakhl-sc-handle {
                width: 40px;
                height: 4px;
                background: rgba(255,255,255,0.3);
                border-radius: 4px;
                transition: background 0.2s;
            }
            .dakhl-sc-handle-bar:hover .dakhl-sc-handle {
                background: rgba(255,255,255,0.55);
            }
            .dakhl-sc-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 6px 16px 12px 16px;
                border-bottom: 1px solid rgba(255,255,255,0.08);
                flex-shrink: 0;
            }
            .dakhl-sc-title-wrap {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .dakhl-sc-title {
                color: #ffffff;
                font-size: 14px;
                font-weight: 800;
                margin: 0;
                letter-spacing: -0.2px;
            }
            .dakhl-sc-count {
                background: #e11d48;
                color: #ffffff;
                font-size: 11px;
                font-weight: 700;
                padding: 2px 9px;
                border-radius: 12px;
                box-shadow: 0 2px 8px rgba(225, 29, 72, 0.4);
            }
            .dakhl-sc-close-btn {
                background: rgba(255, 255, 255, 0.12);
                border: none;
                color: #ffffff;
                width: 28px;
                height: 28px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                font-size: 18px;
                line-height: 1;
                transition: all 0.2s ease;
            }
            .dakhl-sc-close-btn:hover {
                background: rgba(255, 255, 255, 0.25);
                transform: scale(1.08);
            }
            .dakhl-sc-body {
                flex: 1 1 auto;
                min-height: 0;
                overflow-y: auto;
                overflow-x: hidden;
                padding: 14px 16px;
                box-sizing: border-box;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                -ms-overflow-style: none;
            }
            .dakhl-sc-body::-webkit-scrollbar {
                display: none !important;
                width: 0 !important;
                height: 0 !important;
            }
            .dakhl-sc-loading {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 35px 0;
                gap: 10px;
                color: #94a3b8;
                font-size: 12px;
            }
            .dakhl-sc-spinner {
                width: 26px;
                height: 26px;
                border: 2.5px solid rgba(255,255,255,0.18);
                border-top-color: #f43f5e;
                border-radius: 50%;
                animation: dakhlSpin 0.75s linear infinite;
            }
            @keyframes dakhlSpin {
                to { transform: rotate(360deg); }
            }
            .dakhl-sc-empty {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                padding: 35px 20px;
                text-align: center;
                gap: 8px;
            }
            .dakhl-sc-empty-icon-box {
                width: 52px;
                height: 52px;
                border-radius: 50%;
                background: rgba(225, 29, 72, 0.12);
                border: 1px solid rgba(225, 29, 72, 0.25);
                display: flex;
                align-items: center;
                justify-content: center;
                margin-bottom: 2px;
            }
            .dakhl-sc-empty-icon-box svg {
                width: 24px;
                height: 24px;
                stroke: #fb7185;
            }
            .dakhl-sc-empty-title {
                color: #ffffff;
                font-size: 13.5px;
                font-weight: 700;
                margin: 0;
            }
            .dakhl-sc-empty-desc {
                color: #94a3b8;
                font-size: 11.5px;
                margin: 0;
                line-height: 1.5;
            }
            .dakhl-sc-list {
                display: flex;
                flex-direction: column;
                gap: 10px;
            }
            .dakhl-comment-item {
                display: flex;
                gap: 10px;
                align-items: center;
                background: rgba(255, 255, 255, 0.08);
                border: 1px solid rgba(255, 255, 255, 0.12);
                border-radius: 26px;
                padding: 7px 12px;
                box-sizing: border-box;
                animation: dakhlFadeIn 0.25s ease;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
            }
            @keyframes dakhlFadeIn {
                from { opacity: 0; transform: translateY(6px); }
                to { opacity: 1; transform: translateY(0); }
            }
            .dakhl-comment-avatar {
                width: 34px;
                height: 34px;
                border-radius: 50%;
                object-fit: cover;
                background: #1e293b;
                border: 1.5px solid rgba(255,255,255,0.22);
                flex-shrink: 0;
            }
            .dakhl-comment-bubble {
                flex: 1;
                min-width: 0;
                background: transparent !important;
                border: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                display: flex;
                flex-direction: column;
                gap: 2px;
            }
            .dakhl-comment-header-info {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
            }
            .dakhl-comment-author {
                color: #ffffff;
                font-size: 12px;
                font-weight: 700;
                margin: 0;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            }
            .dakhl-comment-time {
                color: rgba(255, 255, 255, 0.55);
                font-size: 10px;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            }
            .dakhl-comment-msg {
                color: #f1f5f9;
                font-size: 12px;
                line-height: 1.45;
                margin: 0;
                word-break: break-word;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            }
            .dakhl-story-comments-drawer .dakhl-sc-footer {
                display: block !important;
                opacity: 1 !important;
                visibility: visible !important;
                transform: none !important;
                flex-shrink: 0 !important;
                position: relative !important;
                z-index: 10 !important;
                padding: 12px 14px !important;
                background: #090d16 !important;
                border-top: 1px solid rgba(255,255,255,0.12) !important;
                box-sizing: border-box !important;
                margin: 0 !important;
            }
            .dakhl-sc-closed-msg {
                background: rgba(255, 255, 255, 0.06);
                border: 1px dashed rgba(255, 255, 255, 0.18);
                color: #94a3b8;
                padding: 10px;
                border-radius: 12px;
                text-align: center;
                font-size: 11.5px;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            }
            .dakhl-sc-form {
                display: flex !important;
                flex-direction: column;
                gap: 8px;
                margin: 0;
                width: 100%;
            }
            .dakhl-sc-guest-row input {
                width: 100%;
                background: rgba(255,255,255,0.08);
                border: 1px solid rgba(255,255,255,0.16);
                border-radius: 12px;
                padding: 8px 12px;
                color: #ffffff;
                font-size: 12px;
                font-weight: 500 !important;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
                box-sizing: border-box;
                outline: none;
                transition: border-color 0.2s, background 0.2s;
                user-select: text !important;
                -webkit-user-select: text !important;
                touch-action: manipulation !important;
                direction: rtl !important;
            }
            .dakhl-sc-guest-row input:focus {
                border-color: #e11d48;
                background: rgba(255,255,255,0.12);
            }
            .dakhl-sc-input-row {
                display: flex;
                align-items: center;
                gap: 8px;
                width: 100%;
            }
            .dakhl-sc-input-text {
                flex: 1;
                background: rgba(255,255,255,0.09);
                border: 1px solid rgba(255,255,255,0.2);
                border-radius: 22px;
                padding: 9px 16px;
                color: #ffffff;
                font-size: 13px;
                font-weight: 500 !important;
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
                outline: none;
                box-sizing: border-box;
                transition: border-color 0.2s, background 0.2s, box-shadow 0.2s;
                user-select: text !important;
                -webkit-user-select: text !important;
                touch-action: manipulation !important;
                direction: rtl !important;
            }
            .dakhl-sc-input-text:focus {
                border-color: #e11d48;
                background: rgba(255,255,255,0.15);
                box-shadow: 0 0 0 3px rgba(225, 29, 72, 0.25);
            }
            .dakhl-sc-input-text::placeholder,
            .dakhl-sc-guest-row input::placeholder {
                font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
                font-weight: 400 !important;
                font-size: 12.5px !important;
                color: rgba(255,255,255,0.45);
                direction: rtl !important;
            }
            .dakhl-sc-send-btn {
                width: 38px;
                height: 38px;
                background: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%);
                border: none;
                border-radius: 50%;
                color: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                flex-shrink: 0;
                transition: transform 0.15s, box-shadow 0.2s, opacity 0.2s;
                box-shadow: 0 4px 14px rgba(225, 29, 72, 0.4);
            }
            .dakhl-sc-send-btn:hover {
                transform: scale(1.05);
                box-shadow: 0 6px 18px rgba(225, 29, 72, 0.55);
            }
            .dakhl-sc-send-btn:active {
                transform: scale(0.92);
            }
            .dakhl-sc-send-btn svg {
                width: 19px;
                height: 19px;
                stroke: #ffffff;
                transition: transform 0.2s ease;
            }
            .dakhl-sc-send-btn:hover svg {
                transform: translateX(-2px);
            }
            .dakhl-sc-send-btn:disabled {
                opacity: 0.5;
                cursor: not-allowed;
                transform: none;
                box-shadow: none;
            }

            /* Custom Comments Drawer Colors from Elementor */
            <?php if ($drawer_bg): ?>
            #dakhl-global-story-modal .dakhl-story-comments-drawer,
            #dakhl-global-story-modal .dakhl-sc-footer {
                background: <?php echo esc_attr($drawer_bg); ?> !important;
            }
            <?php endif; ?>
            <?php if ($drawer_title_col): ?>
            #dakhl-global-story-modal .dakhl-sc-title {
                color: <?php echo esc_attr($drawer_title_col); ?> !important;
            }
            <?php endif; ?>
            <?php if ($drawer_capsule_bg): ?>
            #dakhl-global-story-modal .dakhl-comment-item {
                background-color: <?php echo esc_attr($drawer_capsule_bg); ?> !important;
            }
            <?php endif; ?>
            <?php if ($drawer_comment_txt): ?>
            #dakhl-global-story-modal .dakhl-comment-msg {
                color: <?php echo esc_attr($drawer_comment_txt); ?> !important;
            }
            <?php endif; ?>
            <?php if ($drawer_author_col): ?>
            #dakhl-global-story-modal .dakhl-comment-author {
                color: <?php echo esc_attr($drawer_author_col); ?> !important;
            }
            <?php endif; ?>
            <?php if ($drawer_input_bg): ?>
            #dakhl-global-story-modal .dakhl-sc-input-text,
            #dakhl-global-story-modal .dakhl-sc-guest-row input {
                background-color: <?php echo esc_attr($drawer_input_bg); ?> !important;
            }
            <?php endif; ?>
            <?php if ($drawer_input_txt): ?>
            #dakhl-global-story-modal .dakhl-sc-input-text,
            #dakhl-global-story-modal .dakhl-sc-guest-row input {
                color: <?php echo esc_attr($drawer_input_txt); ?> !important;
            }
            <?php endif; ?>
            <?php if ($drawer_accent): ?>
            #dakhl-global-story-modal .dakhl-sc-send-btn,
            #dakhl-global-story-modal .dakhl-sc-count,
            #dakhl-global-story-modal .dakhl-story-comment-badge {
                background: <?php echo esc_attr($drawer_accent); ?> !important;
            }
            #dakhl-global-story-modal .dakhl-sc-input-text:focus {
                border-color: <?php echo esc_attr($drawer_accent); ?> !important;
            }
            <?php endif; ?>
        </style>

        <div class="<?php echo esc_attr(implode(' ', $wrap_classes)); ?>" id="<?php echo esc_attr($id); ?>" data-align="<?php echo esc_attr($align_desktop); ?>" data-stories="<?php echo esc_attr(wp_json_encode($stories_data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>" data-ajax-url="<?php echo esc_url($ajax_url); ?>" data-post-id="<?php echo esc_attr(get_the_ID()); ?>">
            
            <!-- Swiper Carousel of Avatars -->
            <div class="swiper swiper-container dakhl-stories-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                <div class="swiper-wrapper">
                    <?php foreach ($stories_data as $index => $item): ?>
                        <div class="swiper-slide">
                            <div class="dakhl-story-item <?php echo !empty($item['badge_text']) ? 'has-badge-tag' : ''; ?>" data-index="<?php echo esc_attr($index); ?>" data-story-id="<?php echo esc_attr($item['id']); ?>" data-initial-views="<?php echo esc_attr($item['initial_views']); ?>">
                                <div class="dakhl-story-ring">
                                    <svg class="dakhl-story-ring-svg" viewBox="0 0 100 100" aria-hidden="true">
                                        <defs>
                                            <linearGradient id="dakhl-sg-<?php echo esc_attr($this->get_id() . '-' . $index); ?>" x1="0%" y1="0%" x2="100%" y2="100%">
                                                <stop offset="0%" stop-color="var(--dakhl-story-ring-1, #e11d48)" />
                                                <stop offset="100%" stop-color="var(--dakhl-story-ring-2, #f59e0b)" />
                                            </linearGradient>
                                            <clipPath id="dakhl-clip-<?php echo esc_attr($this->get_id() . '-' . $index); ?>">
                                                <circle cx="50" cy="50" r="44.2" />
                                            </clipPath>
                                        </defs>
                                        <circle cx="50" cy="50" r="47" fill="#ffffff" />
                                        <circle class="dakhl-story-svg-circle" cx="50" cy="50" r="48.5" fill="none" stroke="url(#dakhl-sg-<?php echo esc_attr($this->get_id() . '-' . $index); ?>)" stroke-width="2.8" />
                                        <image href="<?php echo esc_url($item['cover']); ?>" xlink:href="<?php echo esc_url($item['cover']); ?>" x="5.8" y="5.8" width="88.4" height="88.4" clip-path="url(#dakhl-clip-<?php echo esc_attr($this->get_id() . '-' . $index); ?>)" preserveAspectRatio="xMidYMid slice" />
                                    </svg>
                                    <?php if (!empty($item['badge_text'])): ?>
                                        <span class="dakhl-story-badge-tag" style="background-color: <?php echo esc_attr($item['badge_bg']); ?>; color: <?php echo esc_attr($item['badge_color']); ?>;">
                                            <?php echo esc_html($item['badge_text']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($item['title'])): ?>
                                    <span class="dakhl-story-title"><?php echo esc_html($item['title']); ?></span>
                                <?php endif; ?>
                                <?php if ($show_views): ?>
                                    <span class="dakhl-story-views-badge">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12C1 12 5 4 12 4C19 4 23 12 23 12C23 12 19 20 12 20C5 20 1 12 1 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                        <span class="view-num"><?php echo esc_html($item['views_f']); ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>

        <script>
        (function($) {
            'use strict';
            var widgetId = '<?php echo esc_js($id); ?>';

            var initDakhlStories = function() {
                var $wrapper = $('#' + widgetId);
                if (!$wrapper.length) return;

                var rawData = $wrapper.data('stories');
                var stories = typeof rawData === 'string' ? JSON.parse(rawData) : rawData;
                if (!stories || !stories.length) return;

                stories.forEach(function(sItem) {
                    if (!sItem.slides || !sItem.slides.length) {
                        sItem.slides = [{
                            type: sItem.type || 'image',
                            url: sItem.url || sItem.cover,
                            duration: sItem.duration || 5,
                            product: sItem.product || {}
                        }];
                    }
                });

                var ajaxUrl = $wrapper.data('ajax-url');

                // 1. Swiper Init for Avatar Circles
                var $swiperEl = $wrapper.find('.dakhl-stories-swiper');
                if ($swiperEl.length && typeof Swiper !== 'undefined') {
                    var swiperInstance = new Swiper($swiperEl[0], $swiperEl.data('settings') || {});
                    
                    var updateLockState = function() {
                        if (swiperInstance && swiperInstance.isLocked) {
                            $wrapper.addClass('is-locked');
                        } else {
                            $wrapper.removeClass('is-locked');
                        }
                    };
                    updateLockState();
                    swiperInstance.on('resize', updateLockState);
                    swiperInstance.on('observerUpdate', updateLockState);
                }

                // 2. Read Seen Stories from LocalStorage
                var getSeenStories = function() {
                    try {
                        var stored = localStorage.getItem('dakhl_seen_stories');
                        return stored ? JSON.parse(stored) : {};
                    } catch(e) {
                        return {};
                    }
                };

                var markStorySeen = function(storyKey) {
                    try {
                        var seen = getSeenStories();
                        seen[storyKey] = true;
                        localStorage.setItem('dakhl_seen_stories', JSON.stringify(seen));
                    } catch(e) {}
                };

                var updateSeenUI = function() {
                    var seen = getSeenStories();
                    $wrapper.find('.dakhl-story-item').each(function() {
                        var sid = $(this).data('story-id');
                        if (seen[sid]) {
                            $(this).addClass('is-seen');
                        }
                    });
                };
                updateSeenUI();

                // Helper to create a single complete story card HTML
                var createCardMarkup = function(prefix) {
                    return '<div class="dakhl-story-card ' + prefix + '-card">' +
                        '<div class="dakhl-story-floating-hearts"></div>' +
                        '<div class="dakhl-story-progress-container"></div>' +
                        '<div class="dakhl-story-top-bar">' +
                            '<div class="dakhl-story-top-info">' +
                                '<img class="dakhl-story-top-avatar" src="" alt="" draggable="false">' +
                                '<div class="dakhl-story-top-meta">' +
                                    '<h4 class="dakhl-story-top-name"></h4>' +
                                    '<span class="dakhl-story-top-views"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12C1 12 5 4 12 4C19 4 23 12 23 12C23 12 19 20 12 20C5 20 1 12 1 12Z"></path><circle cx="12" cy="12" r="3"></circle></svg><span class="modal-view-num">۰</span></span>' +
                                '</div>' +
                            '</div>' +
                            '<button class="dakhl-story-close-btn" type="button" aria-label="بستن استوری">' +
                                '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">' +
                                    '<line x1="18" y1="6" x2="6" y2="18"></line>' +
                                    '<line x1="6" y1="6" x2="18" y2="18"></line>' +
                                '</svg>' +
                            '</button>' +
                        '</div>' +
                        '<div class="dakhl-story-media-view">' +
                            '<div class="dakhl-story-ambient-bg"></div>' +
                            '<video class="' + prefix + '-video" playsinline preload="auto"></video>' +
                            '<img class="' + prefix + '-img" src="" alt="" draggable="false">' +
                            '<div class="dakhl-story-big-heart">' +
                                '<svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>' +
                            '</div>' +
                        '</div>' +
                        '<div class="dakhl-story-bottom-bar">' +
                            '<a href="#" class="dakhl-story-prod-pill" target="_blank">' +
                                '<img class="dakhl-story-prod-img" src="" alt="" draggable="false">' +
                                '<div class="dakhl-story-prod-info">' +
                                    '<h5 class="dakhl-story-prod-title"></h5>' +
                                    '<div class="dakhl-story-prod-price"></div>' +
                                '</div>' +
                                '<span class="dakhl-story-prod-btn">مشاهده و خرید</span>' +
                            '</a>' +
                            '<div class="dakhl-story-latest-cmt-bubble" style="display:none;" role="button">' +
                                '<img class="dakhl-story-latest-cmt-avatar" src="" alt="" draggable="false">' +
                                '<span class="dakhl-story-latest-cmt-text"></span>' +
                            '</div>' +
                            '<div class="dakhl-story-actions-row">' +
                                '<div class="dakhl-story-comment-trigger" role="button">' +
                                    '<div class="dakhl-story-comment-trigger-right">' +
                                        '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>' +
                                        '<span class="dakhl-story-comment-text">ارسال دیدگاه...</span>' +
                                    '</div>' +
                                    '<span class="dakhl-story-comment-badge">۰</span>' +
                                '</div>' +
                                '<button class="dakhl-story-like-btn" type="button" aria-label="پسندیدن">' +
                                    '<svg class="dakhl-story-like-icon" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                                        '<path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>' +
                                    '</svg>' +
                                    '<span class="dakhl-story-like-num">۰</span>' +
                                '</button>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
                };

                // 3. Ensure Global Modal Exists in DOM with 2D Slides Track
                if (!$('#dakhl-global-story-modal').length) {
                    var modalMarkup = '<div id="dakhl-global-story-modal" class="dakhl-story-modal">' +
                        '<div class="dakhl-story-backdrop"></div>' +
                        '<div class="dakhl-story-dialog">' +
                            '<div class="dakhl-story-slides-track">' +
                                '<div class="dakhl-story-slide dakhl-slide-prev">' + createCardMarkup('dakhl-prev') + '</div>' +
                                '<div class="dakhl-story-slide dakhl-slide-current">' + createCardMarkup('dakhl-cur') + '</div>' +
                                '<div class="dakhl-story-slide dakhl-slide-next">' + createCardMarkup('dakhl-next') + '</div>' +
                                '<div class="dakhl-sc-backdrop"></div>' +
                                '<div class="dakhl-story-comments-drawer">' +
                                    '<div class="dakhl-sc-handle-bar"><div class="dakhl-sc-handle"></div></div>' +
                                    '<div class="dakhl-sc-header">' +
                                        '<div class="dakhl-sc-title-wrap">' +
                                            '<h4 class="dakhl-sc-title">دیدگاه‌ها</h4>' +
                                            '<span class="dakhl-sc-count">۰</span>' +
                                        '</div>' +
                                        '<button type="button" class="dakhl-sc-close-btn">&times;</button>' +
                                    '</div>' +
                                    '<div class="dakhl-sc-body">' +
                                        '<div class="dakhl-sc-loading">' +
                                            '<div class="dakhl-sc-spinner"></div>' +
                                            '<span>در حال دریافت دیدگاه‌ها...</span>' +
                                        '</div>' +
                                        '<div class="dakhl-sc-empty" style="display:none;">' +
                                            '<div class="dakhl-sc-empty-icon-box">' +
                                                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>' +
                                            '</div>' +
                                            '<h5 class="dakhl-sc-empty-title">دیدگاهی ثبت نشده است</h5>' +
                                            '<p class="dakhl-sc-empty-desc">اولین دیدگاه را شما بنویسید!</p>' +
                                        '</div>' +
                                        '<div class="dakhl-sc-list"></div>' +
                                    '</div>' +
                                    '<div class="dakhl-sc-footer">' +
                                        '<div class="dakhl-sc-closed-msg" style="display:none;">' +
                                            '<span>دیدگاه‌ها برای این استوری غیرفعال شده است.</span>' +
                                        '</div>' +
                                        '<form class="dakhl-sc-form">' +
                                            <?php if (!is_user_logged_in()): ?>
                                            '<div class="dakhl-sc-guest-row">' +
                                                '<input type="text" class="dakhl-sc-input-name" placeholder="نام شما (اختیاری)" maxlength="60">' +
                                            '</div>' +
                                            <?php endif; ?>
                                            '<div class="dakhl-sc-input-row">' +
                                                '<input type="text" class="dakhl-sc-input-text" placeholder="دیدگاه خود را بنویسید..." maxlength="500" required autocomplete="off">' +
                                                '<button type="submit" class="dakhl-sc-send-btn" aria-label="ارسال دیدگاه">' +
                                                    '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">' +
                                                        '<line x1="19" y1="12" x2="5" y2="12"></line>' +
                                                        '<polyline points="12 19 5 12 12 5"></polyline>' +
                                                    '</svg>' +
                                                '</button>' +
                                            '</div>' +
                                        '</form>' +
                                    '</div>' +
                                '</div>' +
                            '</div>' +
                            '<div class="dakhl-story-nav-btn prev-btn">' +
                                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>' +
                            '</div>' +
                            '<div class="dakhl-story-nav-btn next-btn">' +
                                '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
                    $('body').append(modalMarkup);
                }

                var $modal = $('#dakhl-global-story-modal');
                var $dialog = $modal.find('.dakhl-story-dialog');
                
                var $slideCur = $modal.find('.dakhl-slide-current');
                var $slideNext = $modal.find('.dakhl-slide-next');
                var $slidePrev = $modal.find('.dakhl-slide-prev');

                var $curVideo = $slideCur.find('.dakhl-cur-video');
                var curVideoEl = $curVideo[0];
                var $curImg = $slideCur.find('.dakhl-cur-img');

                // Prevent native browser image ghost dragging
                $dialog.off('dragstart selectstart').on('dragstart selectstart', function(e) {
                    e.preventDefault();
                    return false;
                });

                var currentIndex = 0;
                var currentSlideIndex = 0;
                var currentStoryList = [];
                var storyDurationMs = 5000;
                var storyElapsedMs = 0;
                var lastFrameTimestamp = 0;
                var imageProgressAnim = null;
                var isPaused = false;
                var isTransitioning = false;

                // Record View AJAX (Unique Views Tracking)
                var getViewedStoryMap = function() {
                    try {
                        var stored = localStorage.getItem('dakhl_viewed_story_ids');
                        return stored ? JSON.parse(stored) : {};
                    } catch(e) {
                        return {};
                    }
                };

                var recordStoryViewInDb = function(item, $avatarEl, $face) {
                    if (!ajaxUrl || !item.id) return;
                    
                    var viewedMap = getViewedStoryMap();
                    var isUnique = !viewedMap[item.id] ? 1 : 0;

                    if (isUnique) {
                        viewedMap[item.id] = Date.now();
                        try {
                            localStorage.setItem('dakhl_viewed_story_ids', JSON.stringify(viewedMap));
                        } catch(e) {}
                    }

                    $.post(ajaxUrl, {
                        action: 'dakhl_story_record_view',
                        story_id: item.id,
                        initial_views: item.initial_views || 0,
                        is_unique: isUnique
                    }, function(res) {
                        if (res && res.success && res.data) {
                            item.views_f = res.data.formatted;
                            $face.find('.modal-view-num').text(res.data.formatted);
                            $wrapper.find('.dakhl-story-item[data-story-id="' + item.id + '"]').find('.view-num').text(res.data.formatted);
                        }
                    });
                };

                // LocalStorage Helper for Story Likes
                var getLikedStoriesLocal = function() {
                    try {
                        var stored = localStorage.getItem('dakhl_liked_story_ids');
                        return stored ? JSON.parse(stored) : {};
                    } catch(e) {
                        return {};
                    }
                };

                var isStoryLikedLocal = function(storyKey) {
                    var map = getLikedStoriesLocal();
                    return !!map[storyKey];
                };

                var setStoryLikedLocal = function(storyKey, state) {
                    try {
                        var map = getLikedStoriesLocal();
                        if (state) {
                            map[storyKey] = true;
                        } else {
                            delete map[storyKey];
                        }
                        localStorage.setItem('dakhl_liked_story_ids', JSON.stringify(map));
                    } catch(e) {}
                };

                // Floating subtle hearts animation if story has likes
                var spawnFloatingHearts = function($card, count) {
                    var $container = $card.find('.dakhl-story-floating-hearts');
                    if (!$container.length) return;
                    $container.empty();

                    var numHearts = count || 3;
                    var heartSvg = '<svg viewBox="0 0 24 24"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>';

                    for (var h = 0; h < numHearts; h++) {
                        (function(idx) {
                            setTimeout(function() {
                                if (!$card.hasClass('dakhl-cur-card') && !$card.closest('.dakhl-slide-current').length) return;
                                var size = Math.floor(Math.random() * 8) + 14;
                                var x1 = (Math.random() * 24 - 12) + 'px';
                                var x2 = (Math.random() * 32 - 16) + 'px';
                                var x3 = (Math.random() * 24 - 12) + 'px';
                                var rot1 = (Math.random() * 26 - 13) + 'deg';
                                var rot2 = (Math.random() * 26 - 13) + 'deg';
                                var rot3 = (Math.random() * 26 - 13) + 'deg';

                                var $heart = $('<div class="dakhl-floating-heart">' + heartSvg + '</div>');
                                $heart.css({
                                    'width': size + 'px',
                                    'height': size + 'px',
                                    '--heart-x1': x1,
                                    '--heart-x2': x2,
                                    '--heart-x3': x3,
                                    '--heart-rot1': rot1,
                                    '--heart-rot2': rot2,
                                    '--heart-rot3': rot3
                                });

                                $container.append($heart);

                                setTimeout(function() {
                                    $heart.remove();
                                }, 2500);
                            }, idx * 320);
                        })(h);
                    }
                };

                // Helper to populate an entire Story Card Face
                var populateCardFace = function($face, item, isMainFace, activeSlideIdx) {
                    if (!item) {
                        $face.hide();
                        return;
                    }
                    $face.show();

                    var slideIdx = (typeof activeSlideIdx === 'number') ? activeSlideIdx : 0;
                    var slides = item.slides || [{ type: item.type || 'image', url: item.url || item.cover, duration: item.duration || 5, product: item.product }];
                    if (slideIdx < 0) slideIdx = 0;
                    if (slideIdx >= slides.length) slideIdx = slides.length - 1;
                    var curSlide = slides[slideIdx];

                    // Header Info
                    $face.find('.dakhl-story-top-avatar').attr('src', item.cover || '');
                    $face.find('.dakhl-story-top-name').text(item.title || '');
                    $face.find('.modal-view-num').text(item.views_f || '۰');

                    // Progress Segments
                    var $progContainer = $face.find('.dakhl-story-progress-container');
                    $progContainer.empty();
                    for (var s = 0; s < slides.length; s++) {
                        var $seg = $('<div class="dakhl-story-progress-seg"><div class="dakhl-story-progress-fill"></div></div>');
                        var $fill = $seg.find('.dakhl-story-progress-fill');
                        if (s < slideIdx) {
                            $fill.css({ width: '100%', transition: 'none' });
                        } else {
                            $fill.css({ width: '0%', transition: 'none' });
                        }
                        $progContainer.append($seg);
                    }

                    // Product Pill
                    var prod = curSlide.product || item.product;
                    var $pill = $face.find('.dakhl-story-prod-pill');
                    if (prod && (prod.title || prod.link)) {
                        $pill.show();
                        $pill.attr('href', prod.link || '#');
                        $pill.find('.dakhl-story-prod-title').text(prod.title || '');
                        $pill.find('.dakhl-story-prod-price').text(prod.price || '');
                        if (prod.img) {
                            $pill.find('.dakhl-story-prod-img').attr('src', prod.img).show();
                        } else {
                            $pill.find('.dakhl-story-prod-img').hide();
                        }
                    } else {
                        $pill.hide();
                    }

                    // Likes Button
                    var $likeBtn = $face.find('.dakhl-story-like-btn');
                    if (item.allow_likes) {
                        $likeBtn.show();
                        $likeBtn.find('.dakhl-story-like-num').text(item.likes_f || '۰');
                        var isLiked = item.is_liked || isStoryLikedLocal(item.id);
                        if (isLiked) {
                            $likeBtn.addClass('is-liked');
                        } else {
                            $likeBtn.removeClass('is-liked');
                        }
                    } else {
                        $likeBtn.hide();
                    }

                    // Floating Latest Comment Bubble
                    var $cmtBubble = $face.find('.dakhl-story-latest-cmt-bubble');
                    var cmt = item.latest_comment;
                    var cmtText = '';
                    var cmtAvatar = '';

                    if (cmt) {
                        if (typeof cmt === 'object') {
                            cmtText = cmt.text || '';
                            cmtAvatar = cmt.avatar || '';
                        } else if (typeof cmt === 'string') {
                            cmtText = cmt;
                        }
                    }

                    if (cmtText && cmtText.trim().length > 0) {
                        $cmtBubble.find('.dakhl-story-latest-cmt-text').text(cmtText);
                        var $cmtImg = $cmtBubble.find('.dakhl-story-latest-cmt-avatar');
                        if (cmtAvatar) {
                            $cmtImg.attr('src', cmtAvatar).show();
                        } else {
                            $cmtImg.hide();
                        }
                        $cmtBubble.show();
                        $cmtBubble.css('animation', 'none');
                        if ($cmtBubble[0]) {
                            void $cmtBubble[0].offsetHeight;
                        }
                        $cmtBubble.css('animation', '');
                    } else {
                        $cmtBubble.hide();
                    }

                    // Comments Trigger Button
                    var $cmtTrigger = $face.find('.dakhl-story-comment-trigger');
                    if (item.allow_comments) {
                        $cmtTrigger.show().removeClass('is-disabled');
                        $cmtTrigger.find('.dakhl-story-comment-text').text('ارسال دیدگاه...');
                        $cmtTrigger.find('.dakhl-story-comment-badge').text(item.comments_count_f || '۰');
                    } else {
                        // Comments closed for this story
                        $cmtTrigger.show().addClass('is-disabled');
                        $cmtTrigger.find('.dakhl-story-comment-text').text('دیدگاه‌ها بسته است');
                        $cmtTrigger.find('.dakhl-story-comment-badge').text(item.comments_count_f || '۰');
                    }

                    // Actions Row Visibility
                    var $actionsRow = $face.find('.dakhl-story-actions-row');
                    if (!item.allow_likes && !item.allow_comments && !item.comments_count) {
                        $actionsRow.hide();
                    } else {
                        $actionsRow.show();
                    }

                    // Floating Subtle Hearts if story has likes
                    if (isMainFace && parseInt(item.likes, 10) > 0) {
                        setTimeout(function() {
                            spawnFloatingHearts($face, 3);
                        }, 350);
                    }

                    // Media (Preview for non-main faces)
                    if (!isMainFace) {
                        var $v = $face.find('video');
                        var $i = $face.find('img:not(.dakhl-story-top-avatar):not(.dakhl-story-prod-img):not(.dakhl-story-latest-cmt-avatar)');
                        var $ambBg = $face.find('.dakhl-story-ambient-bg');
                        var mediaSrc = curSlide.url || item.cover || '';

                        $v.removeClass('active is-contained').attr('src', '');
                        $i.removeClass('active is-contained').attr('src', '');

                        if (mediaSrc) {
                            $ambBg.css('background-image', 'url(' + mediaSrc + ')').addClass('active');
                        } else {
                            $ambBg.removeClass('active').css('background-image', 'none');
                        }

                        if (curSlide.type === 'video' && curSlide.url) {
                            $v.addClass('active').attr('src', curSlide.url);
                        } else if (mediaSrc) {
                            $i.addClass('active').attr('src', mediaSrc);
                            var checkImg = new Image();
                            checkImg.onload = function() {
                                var r = this.naturalHeight / this.naturalWidth;
                                if (r < 1.25) {
                                    $i.addClass('is-contained');
                                } else {
                                    $i.removeClass('is-contained');
                                }
                            };
                            checkImg.src = mediaSrc;
                        }
                    }
                };

                // Play Specific Slide inside the Current Story
                var playCurrentSlide = function() {
                    var item = currentStoryList[currentIndex];
                    if (!item || !item.slides || !item.slides.length) return;

                    if (currentSlideIndex < 0) currentSlideIndex = 0;
                    if (currentSlideIndex >= item.slides.length) {
                        slideToStory(1);
                        return;
                    }

                    cancelAnimationFrame(imageProgressAnim);
                    if (curVideoEl) curVideoEl.pause();

                    var curSlide = item.slides[currentSlideIndex];

                    // Update progress segments
                    var $segs = $slideCur.find('.dakhl-story-progress-seg');
                    $segs.each(function(sIdx) {
                        var $fill = $(this).find('.dakhl-story-progress-fill');
                        if (sIdx < currentSlideIndex) {
                            $fill.css({ width: '100%', transition: 'none' });
                        } else {
                            $fill.css({ width: '0%', transition: 'none' });
                        }
                    });

                    var $activeProgress = $segs.eq(currentSlideIndex).find('.dakhl-story-progress-fill');

                    // Update product pill for this slide
                    var prod = curSlide.product || item.product;
                    var $pill = $slideCur.find('.dakhl-story-prod-pill');
                    if (prod && (prod.title || prod.link)) {
                        $pill.show();
                        $pill.attr('href', prod.link || '#');
                        $pill.find('.dakhl-story-prod-title').text(prod.title || '');
                        $pill.find('.dakhl-story-prod-price').text(prod.price || '');
                        if (prod.img) {
                            $pill.find('.dakhl-story-prod-img').attr('src', prod.img).show();
                        } else {
                            $pill.find('.dakhl-story-prod-img').hide();
                        }
                    } else {
                        $pill.hide();
                    }

                    // Update Media
                    var $v = $slideCur.find('.dakhl-cur-video');
                    var $i = $slideCur.find('.dakhl-cur-img');
                    var $ambBg = $slideCur.find('.dakhl-story-ambient-bg');
                    var mediaSrc = curSlide.url || item.cover || '';

                    $v.removeClass('active is-contained').attr('src', '');
                    $i.removeClass('active is-contained').attr('src', '');

                    if (mediaSrc) {
                        $ambBg.css('background-image', 'url(' + mediaSrc + ')').addClass('active');
                    } else {
                        $ambBg.removeClass('active').css('background-image', 'none');
                    }

                    isPaused = false;
                    storyElapsedMs = 0;
                    lastFrameTimestamp = performance.now();
                    $dialog.removeClass('is-holding');

                    if (curSlide.type === 'video' && curSlide.url) {
                        $v.addClass('active').attr('src', curSlide.url);
                        if (curVideoEl) {
                            curVideoEl.currentTime = 0;
                            curVideoEl.play().catch(function(){});
                        }
                    } else if (mediaSrc) {
                        $i.addClass('active').attr('src', mediaSrc);
                        var checkImg = new Image();
                        checkImg.onload = function() {
                            var r = this.naturalHeight / this.naturalWidth;
                            if (r < 1.25) {
                                $i.addClass('is-contained');
                            } else {
                                $i.removeClass('is-contained');
                            }
                        };
                        checkImg.src = mediaSrc;

                        storyDurationMs = (curSlide.duration || 5) * 1000;
                        var updateImageProgress = function(now) {
                            if (!lastFrameTimestamp) lastFrameTimestamp = now;
                            var delta = now - lastFrameTimestamp;
                            lastFrameTimestamp = now;

                            if (!isPaused && !isTransitioning) {
                                storyElapsedMs += delta;
                                var pct = Math.min((storyElapsedMs / storyDurationMs) * 100, 100);
                                $activeProgress.css('width', pct + '%');

                                if (storyElapsedMs >= storyDurationMs) {
                                    advanceSlide(1);
                                    return;
                                }
                            }
                            imageProgressAnim = requestAnimationFrame(updateImageProgress);
                        };
                        imageProgressAnim = requestAnimationFrame(updateImageProgress);
                    }
                };

                // Advance Slide within current story or navigate to adjacent story
                var advanceSlide = function(direction) {
                    if (isTransitioning) return;
                    var item = currentStoryList[currentIndex];
                    if (!item || !item.slides || !item.slides.length) return;

                    if (direction > 0) {
                        if (currentSlideIndex + 1 < item.slides.length) {
                            currentSlideIndex++;
                            playCurrentSlide();
                        } else {
                            slideToStory(1);
                        }
                    } else {
                        if (currentSlideIndex > 0) {
                            currentSlideIndex--;
                            playCurrentSlide();
                        } else {
                            slideToStory(-1);
                        }
                    }
                };

                // Play Specific Story & Setup 2D Card Faces
                var showStory = function(index, startSlideIdx) {
                    if (index < 0) return;
                    if (index >= currentStoryList.length) {
                        closeStoryModal();
                        return;
                    }

                    currentIndex = index;
                    currentSlideIndex = (typeof startSlideIdx === 'number') ? startSlideIdx : 0;
                    isTransitioning = false;
                    var item = currentStoryList[index];
                    var nextItem = (index + 1 < currentStoryList.length) ? currentStoryList[index + 1] : null;
                    var prevItem = (index - 1 >= 0) ? currentStoryList[index - 1] : null;

                    var $avatarEl = $wrapper.find('.dakhl-story-item').eq(index);

                    // Mark Seen
                    markStorySeen(item.id);
                    updateSeenUI();

                    // Record View in Database
                    recordStoryViewInDb(item, $avatarEl, $slideCur);

                    // Reset Slide Positions in 2D
                    $slideCur.css({ transform: 'translateX(0)', transition: 'none', zIndex: 2 });
                    $slideNext.css({ transform: 'translateX(-100%)', transition: 'none', zIndex: 1 });
                    $slidePrev.css({ transform: 'translateX(100%)', transition: 'none', zIndex: 1 });

                    // Setup Full Story Cards
                    populateCardFace($slideCur, item, true, currentSlideIndex);
                    populateCardFace($slideNext, nextItem, false, 0);
                    populateCardFace($slidePrev, prevItem, false, 0);

                    // Start playing active slide
                    playCurrentSlide();
                };

                // Video Events
                $curVideo.off('timeupdate.story').on('timeupdate.story', function() {
                    if (curVideoEl && curVideoEl.duration && !isTransitioning) {
                        var pct = (curVideoEl.currentTime / curVideoEl.duration) * 100;
                        var $activeProgress = $slideCur.find('.dakhl-story-progress-seg').eq(currentSlideIndex).find('.dakhl-story-progress-fill');
                        $activeProgress.css('width', pct + '%');
                    }
                });

                $curVideo.off('ended.story').on('ended.story', function() {
                    advanceSlide(1);
                });

                // Hold to Pause Logic
                var pauseStory = function() {
                    if (isPaused || isTransitioning) return;
                    isPaused = true;
                    $dialog.addClass('is-holding');

                    var item = currentStoryList[currentIndex];
                    var curSlide = (item && item.slides) ? item.slides[currentSlideIndex] : item;
                    if (curSlide && curSlide.type === 'video' && curVideoEl) {
                        curVideoEl.pause();
                    }
                };

                var resumeStory = function() {
                    if (!isPaused || isTransitioning) return;
                    isPaused = false;
                    lastFrameTimestamp = performance.now();
                    $dialog.removeClass('is-holding');

                    var item = currentStoryList[currentIndex];
                    var curSlide = (item && item.slides) ? item.slides[currentSlideIndex] : item;
                    if (curSlide && curSlide.type === 'video' && curVideoEl) {
                        curVideoEl.play().catch(function(){});
                    }
                };

                // Smooth 2D Slide to Next (+1) or Prev (-1)
                var slideToStory = function(direction) {
                    if (isTransitioning) return;
                    var targetIdx = (direction > 0) ? currentIndex + 1 : currentIndex - 1;

                    if (targetIdx < 0 || targetIdx >= currentStoryList.length) {
                        if (targetIdx >= currentStoryList.length) {
                            closeStoryModal();
                        }
                        return;
                    }

                    isTransitioning = true;
                    cancelAnimationFrame(imageProgressAnim);
                    if (curVideoEl) curVideoEl.pause();

                    if (direction > 0) {
                        // Next Story: Current slides to Right (100%), Next slides in from Left (0%)
                        $slideCur.css({
                            transform: 'translateX(100%)',
                            transition: 'transform 0.30s cubic-bezier(0.25, 1, 0.5, 1)'
                        });
                        $slideNext.css({
                            transform: 'translateX(0)',
                            transition: 'transform 0.30s cubic-bezier(0.25, 1, 0.5, 1)',
                            zIndex: 3
                        });
                    } else {
                        // Prev Story: Current slides to Left (-100%), Prev slides in from Right (0%)
                        $slideCur.css({
                            transform: 'translateX(-100%)',
                            transition: 'transform 0.30s cubic-bezier(0.25, 1, 0.5, 1)'
                        });
                        $slidePrev.css({
                            transform: 'translateX(0)',
                            transition: 'transform 0.30s cubic-bezier(0.25, 1, 0.5, 1)',
                            zIndex: 3
                        });
                    }

                    setTimeout(function() {
                        showStory(targetIdx, 0);
                    }, 300);
                };

                // Drawer Reference & Variables
                var $drawer = $modal.find('.dakhl-story-comments-drawer');
                var postId = $wrapper.data('post-id') || 0;
                var lastTapTime = 0, lastTapX = 0, lastTapY = 0;
                var singleTapTimeout = null;

                // Toggle Like Function
                var toggleLike = function(item, $btn) {
                    if (!ajaxUrl || !item || !item.id || !item.allow_likes) return;

                    $btn.addClass('pop');
                    setTimeout(function() { $btn.removeClass('pop'); }, 400);

                    var currentlyLiked = $btn.hasClass('is-liked');
                    var newLiked = !currentlyLiked;

                    if (newLiked) {
                        $btn.addClass('is-liked');
                        setStoryLikedLocal(item.id, true);
                        item.is_liked = true;
                    } else {
                        $btn.removeClass('is-liked');
                        setStoryLikedLocal(item.id, false);
                        item.is_liked = false;
                    }

                    $.post(ajaxUrl, {
                        action: 'dakhl_story_toggle_like',
                        story_id: item.id,
                        initial_likes: item.initial_likes || 0
                    }, function(res) {
                        if (res && res.success && res.data) {
                            item.likes = res.data.count;
                            item.likes_f = res.data.formatted;
                            item.is_liked = res.data.liked;
                            setStoryLikedLocal(item.id, res.data.liked);
                            $btn.find('.dakhl-story-like-num').text(res.data.formatted);
                            if (res.data.liked) {
                                $btn.addClass('is-liked');
                                spawnFloatingHearts($slideCur, 4);
                            } else {
                                $btn.removeClass('is-liked');
                            }
                        }
                    });
                };

                // Double-Tap Big Heart Animation
                var triggerDoubleTapHeart = function() {
                    var item = currentStoryList[currentIndex];
                    if (!item) return;

                    var $heart = $slideCur.find('.dakhl-story-big-heart');
                    $heart.removeClass('animating');
                    if ($heart[0]) {
                        void $heart[0].offsetWidth; // Trigger reflow
                        $heart.addClass('animating');
                    }

                    var $btn = $slideCur.find('.dakhl-story-like-btn');
                    if (!$btn.hasClass('is-liked') && item.allow_likes) {
                        toggleLike(item, $btn);
                    }
                };

                // Open Comments Drawer
                var openCommentsDrawer = function() {
                    var item = currentStoryList[currentIndex];
                    if (!item) return;

                    pauseStory();
                    $dialog.addClass('is-comments-open');
                    $drawer.addClass('is-open');
                    $drawer.data('story-id', item.id);
                    $drawer.find('.dakhl-sc-count').text(item.comments_count_f || '۰');

                    // If user previously entered a name, auto-fill and hide the name input row!
                    var savedAuthor = '';
                    try {
                        savedAuthor = localStorage.getItem('dakhl_story_comment_author') || '';
                    } catch(e) {}

                    var $guestRow = $drawer.find('.dakhl-sc-guest-row');
                    var $nameInput = $drawer.find('.dakhl-sc-input-name');
                    if (savedAuthor && savedAuthor.trim().length > 0) {
                        $nameInput.val(savedAuthor.trim());
                        $guestRow.hide();
                    } else {
                        $guestRow.show();
                    }

                    var $form = $drawer.find('.dakhl-sc-form');
                    var $closedMsg = $drawer.find('.dakhl-sc-closed-msg');

                    if (item.allow_comments !== false) {
                        $form.css('display', 'flex');
                        $closedMsg.hide();
                    } else {
                        $form.hide();
                        $closedMsg.show();
                    }

                    loadComments(item.id);
                };

                // Close Comments Drawer
                var closeCommentsDrawer = function() {
                    $drawer.removeClass('is-open');
                    $dialog.removeClass('is-comments-open');
                    resumeStory();
                };

                // Load Comments AJAX
                var loadComments = function(storyId) {
                    var $loading = $drawer.find('.dakhl-sc-loading');
                    var $empty = $drawer.find('.dakhl-sc-empty');
                    var $list = $drawer.find('.dakhl-sc-list');

                    $loading.show();
                    $empty.hide();
                    $list.empty();

                    $.post(ajaxUrl, {
                        action: 'dakhl_story_get_comments',
                        story_id: storyId
                    }, function(res) {
                        $loading.hide();
                        if (res && res.success && res.data) {
                            var comments = res.data.comments || [];
                            if (comments.length === 0) {
                                $empty.show();
                            } else {
                                var html = '';
                                for (var k = 0; k < comments.length; k++) {
                                    var c = comments[k];
                                    html += '<div class="dakhl-comment-item">' +
                                        '<img class="dakhl-comment-avatar" src="' + c.avatar + '" alt="" draggable="false">' +
                                        '<div class="dakhl-comment-bubble">' +
                                            '<div class="dakhl-comment-header-info">' +
                                                '<h5 class="dakhl-comment-author">' + c.author + '</h5>' +
                                                '<span class="dakhl-comment-time">' + c.time + '</span>' +
                                            '</div>' +
                                            '<p class="dakhl-comment-msg">' + c.text + '</p>' +
                                        '</div>' +
                                    '</div>';
                                }
                                $list.html(html);
                                $drawer.find('.dakhl-sc-body').scrollTop(0);
                            }
                        } else {
                            $empty.show();
                        }
                    }).fail(function() {
                        $loading.hide();
                        $empty.show();
                    });
                };

                // Submit Comment AJAX
                var submitComment = function(e) {
                    e.preventDefault();
                    var item = currentStoryList[currentIndex];
                    if (!item) return;

                    var $textInput = $drawer.find('.dakhl-sc-input-text');
                    var $nameInput = $drawer.find('.dakhl-sc-input-name');
                    var $btn = $drawer.find('.dakhl-sc-send-btn');

                    var text = $.trim($textInput.val());
                    var name = '';
                    try {
                        name = localStorage.getItem('dakhl_story_comment_author') || '';
                    } catch(e) {}

                    if ($nameInput.length && $nameInput.is(':visible')) {
                        var enteredName = $.trim($nameInput.val());
                        if (enteredName.length > 0) {
                            name = enteredName;
                            try {
                                localStorage.setItem('dakhl_story_comment_author', enteredName);
                            } catch(e) {}
                            $drawer.find('.dakhl-sc-guest-row').slideUp(180);
                        }
                    } else if (!name && $nameInput.length) {
                        name = $.trim($nameInput.val());
                    }

                    if (!text) return;

                    $btn.prop('disabled', true);

                    $.post(ajaxUrl, {
                        action: 'dakhl_story_add_comment',
                        story_id: item.id,
                        story_title: item.title || '',
                        comment_text: text,
                        author_name: name,
                        post_id: postId
                    }, function(res) {
                        $btn.prop('disabled', false);
                        if (res && res.success && res.data) {
                            $textInput.val('');
                            var c = res.data.comment;
                            var itemHtml = '<div class="dakhl-comment-item">' +
                                '<img class="dakhl-comment-avatar" src="' + c.avatar + '" alt="" draggable="false">' +
                                '<div class="dakhl-comment-bubble">' +
                                    '<div class="dakhl-comment-header-info">' +
                                        '<h5 class="dakhl-comment-author">' + c.author + '</h5>' +
                                        '<span class="dakhl-comment-time">' + c.time + '</span>' +
                                    '</div>' +
                                    '<p class="dakhl-comment-msg">' + c.text + '</p>' +
                                '</div>' +
                            '</div>';

                            var $list = $drawer.find('.dakhl-sc-list');
                            $drawer.find('.dakhl-sc-empty').hide();
                            $list.prepend(itemHtml);
                            $drawer.find('.dakhl-sc-body').scrollTop(0);

                            item.comments_count = res.data.count;
                            item.comments_count_f = res.data.count_f;
                            item.latest_comment = {
                                text: text,
                                author: c.author,
                                avatar: c.avatar
                            };
                            $drawer.find('.dakhl-sc-count').text(res.data.count_f);
                            $slideCur.find('.dakhl-story-comment-badge').text(res.data.count_f);
                            
                            // Update floating bubble
                            var $curBubble = $slideCur.find('.dakhl-story-latest-cmt-bubble');
                            $curBubble.find('.dakhl-story-latest-cmt-text').text(text);
                            if (c.avatar) {
                                $curBubble.find('.dakhl-story-latest-cmt-avatar').attr('src', c.avatar).show();
                            }
                            $curBubble.show();
                            $curBubble.css('animation', 'none');
                            if ($curBubble[0]) {
                                void $curBubble[0].offsetHeight;
                            }
                            $curBubble.css('animation', '');
                        } else {
                            alert(res && res.data && res.data.message ? res.data.message : 'خطا در ثبت دیدگاه.');
                        }
                    }).fail(function() {
                        $btn.prop('disabled', false);
                        alert('خطا در برقراری ارتباط با سرور.');
                    });
                };

                // ==================== INTERACTIVE REAL-TIME 2D DRAG & HOLD ==================== //
                var startX = 0, startY = 0, currentX = 0, currentY = 0;
                var isDragging = false, isMoving = false, startTime = 0;
                var isTouchAction = false;

                $dialog.off('touchstart.dSlide mousedown.dSlide').on('touchstart.dSlide mousedown.dSlide', function(e) {
                    if (isTransitioning) return;
                    if ($dialog.hasClass('is-comments-open') || $(e.target).closest('.dakhl-story-close-btn, .dakhl-story-prod-pill, .dakhl-story-nav-btn, .dakhl-story-comments-drawer, .dakhl-story-actions-row, .dakhl-story-latest-cmt-bubble').length) return;
                    
                    if (e.type === 'touchstart') {
                        isTouchAction = true;
                    } else if (e.type === 'mousedown') {
                        if (isTouchAction) return; // Ignore synthetic mouse event
                        e.preventDefault();
                    }

                    var pt = e.originalEvent.touches ? e.originalEvent.touches[0] : e;
                    startX = pt.clientX;
                    startY = pt.clientY;
                    currentX = pt.clientX;
                    currentY = pt.clientY;
                    startTime = Date.now();
                    isDragging = true;
                    isMoving = false;

                    pauseStory();
                });

                $(document).off('touchmove.dSlide mousemove.dSlide').on('touchmove.dSlide mousemove.dSlide', function(e) {
                    if (!isDragging || isTransitioning) return;
                    if (e.type === 'mousemove' && isTouchAction) return;

                    var pt = e.originalEvent.touches ? e.originalEvent.touches[0] : e;
                    currentX = pt.clientX;
                    currentY = pt.clientY;
                    var dx = currentX - startX;
                    var dy = currentY - startY;

                    if (Math.abs(dx) > 6 && Math.abs(dx) > Math.abs(dy)) {
                        isMoving = true;

                        // Elastic resistance at boundaries
                        if (currentIndex === 0 && dx < 0) {
                            dx = dx * 0.2; // Trying to drag left on first story
                        }
                        if (currentIndex === currentStoryList.length - 1 && dx > 0) {
                            dx = dx * 0.2; // Trying to drag right on last story
                        }

                        $slideCur.css({ transform: 'translateX(' + dx + 'px)', transition: 'none', zIndex: 2 });
                        if (dx > 0) {
                            // Dragging Right -> Revealing Next Story from the Left (-100% + dx)
                            $slideNext.css({ transform: 'translateX(calc(-100% + ' + dx + 'px))', transition: 'none', zIndex: 3 });
                            $slidePrev.css({ transform: 'translateX(100%)', transition: 'none', zIndex: 1 });
                        } else {
                            // Dragging Left -> Revealing Prev Story from the Right (100% + dx)
                            $slidePrev.css({ transform: 'translateX(calc(100% + ' + dx + 'px))', transition: 'none', zIndex: 3 });
                            $slideNext.css({ transform: 'translateX(-100%)', transition: 'none', zIndex: 1 });
                        }
                    }
                });

                $(document).off('touchend.dSlide mouseup.dSlide touchcancel.dSlide').on('touchend.dSlide mouseup.dSlide touchcancel.dSlide', function(e) {
                    if (!isDragging || isTransitioning) return;
                    if (e.type === 'mouseup' && isTouchAction) return;

                    isDragging = false;
                    if (e.type === 'touchend' || e.type === 'touchcancel') {
                        setTimeout(function() { isTouchAction = false; }, 400);
                    }

                    var dx = currentX - startX;
                    var dy = currentY - startY;
                    var duration = Date.now() - startTime;
                    var dialogW = $dialog.width() || 400;
                    var threshold = dialogW * 0.18; // distance required to snap

                    if (isMoving) {
                        if (dx > threshold && currentIndex + 1 < currentStoryList.length) {
                            // Dragged Right -> Snap to Next Story
                            slideToStory(1);
                        } else if (dx < -threshold && currentIndex - 1 >= 0) {
                            // Dragged Left -> Snap to Prev Story
                            slideToStory(-1);
                        } else {
                            // Spring back to current story card
                            $slideCur.css({ transform: 'translateX(0)', transition: 'transform 0.28s cubic-bezier(0.25, 1, 0.5, 1)' });
                            $slideNext.css({ transform: 'translateX(-100%)', transition: 'transform 0.28s cubic-bezier(0.25, 1, 0.5, 1)' });
                            $slidePrev.css({ transform: 'translateX(100%)', transition: 'transform 0.28s cubic-bezier(0.25, 1, 0.5, 1)' });
                            setTimeout(function() {
                                resumeStory();
                            }, 280);
                        }
                    } else if (duration < 320 && Math.abs(dx) < 12 && Math.abs(dy) < 12) {
                        // Quick Tap (less than 320ms) - Check for Double Tap (Instagram Style)
                        var now = Date.now();
                        if (now - lastTapTime < 280 && Math.abs(currentX - lastTapX) < 30 && Math.abs(currentY - lastTapY) < 30) {
                            // Double Tap detected!
                            clearTimeout(singleTapTimeout);
                            lastTapTime = 0;
                            triggerDoubleTapHeart();
                            resumeStory();
                        } else {
                            lastTapTime = now;
                            lastTapX = currentX;
                            lastTapY = currentY;
                            var dialogOffset = $dialog.offset();
                            var clickX = startX - (dialogOffset ? dialogOffset.left : 0);
                            clearTimeout(singleTapTimeout);
                            singleTapTimeout = setTimeout(function() {
                                if (clickX < dialogW * 0.5) {
                                    // Tapped Left Side -> Next (Forward in RTL)
                                    advanceSlide(1);
                                } else {
                                    // Tapped Right Side -> Prev (Backward in RTL)
                                    advanceSlide(-1);
                                }
                            }, 260);
                        }
                    } else {
                        // Long Press / Hold completed -> Resume playback
                        resumeStory();
                    }
                });

                // Comments & Likes Interaction Handlers
                $modal.off('click.storyLike').on('click.storyLike', '.dakhl-story-like-btn', function(e) {
                    e.stopPropagation();
                    e.preventDefault();
                    var item = currentStoryList[currentIndex];
                    if (item) {
                        toggleLike(item, $(this));
                    }
                });

                $modal.off('click.storyComment').on('click.storyComment', '.dakhl-story-comment-trigger, .dakhl-story-latest-cmt-bubble', function(e) {
                    e.stopPropagation();
                    e.preventDefault();
                    openCommentsDrawer();
                });

                // Close Comments Drawer on Drawer Backdrop Click
                $modal.off('click.drawerBackdrop touchend.drawerBackdrop').on('click.drawerBackdrop touchend.drawerBackdrop', '.dakhl-sc-backdrop', function(e) {
                    e.stopPropagation();
                    e.preventDefault();
                    closeCommentsDrawer();
                });

                $dialog.off('click.dialogCommentsClose').on('click.dialogCommentsClose', function(e) {
                    if ($dialog.hasClass('is-comments-open')) {
                        if (!$(e.target).closest('.dakhl-story-comments-drawer').length) {
                            e.stopPropagation();
                            e.preventDefault();
                            closeCommentsDrawer();
                        }
                    }
                });

                $drawer.find('.dakhl-sc-close-btn, .dakhl-sc-handle-bar').off('click').on('click', function(e) {
                    e.stopPropagation();
                    e.preventDefault();
                    closeCommentsDrawer();
                });

                // Swipe Down on Header or Handle to Dismiss Drawer
                var drawerTouchStartY = 0, drawerTouchCurrentY = 0, isDrawerDragging = false;
                $drawer.find('.dakhl-sc-handle-bar, .dakhl-sc-header').off('touchstart.drw touchmove.drw touchend.drw')
                    .on('touchstart.drw', function(e) {
                        var pt = e.originalEvent.touches ? e.originalEvent.touches[0] : e;
                        drawerTouchStartY = pt.clientY;
                        drawerTouchCurrentY = pt.clientY;
                        isDrawerDragging = true;
                    })
                    .on('touchmove.drw', function(e) {
                        if (!isDrawerDragging) return;
                        var pt = e.originalEvent.touches ? e.originalEvent.touches[0] : e;
                        drawerTouchCurrentY = pt.clientY;
                        var dy = drawerTouchCurrentY - drawerTouchStartY;
                        if (dy > 0) {
                            $drawer.css({ transform: 'translateY(' + dy + 'px)', transition: 'none' });
                        }
                    })
                    .on('touchend.drw', function() {
                        if (!isDrawerDragging) return;
                        isDrawerDragging = false;
                        var dy = drawerTouchCurrentY - drawerTouchStartY;
                        $drawer.css({ transition: 'transform 0.25s cubic-bezier(0.2, 0.9, 0.3, 1)' });
                        if (dy > 60) {
                            closeCommentsDrawer();
                        } else {
                            $drawer.css({ transform: 'translateY(0)' });
                        }
                    });

                $drawer.find('.dakhl-sc-form').off('submit').on('submit', function(e) {
                    submitComment(e);
                });

                // Arrow Buttons Navigation
                $dialog.find('.prev-btn').off('click').on('click', function(e) {
                    e.stopPropagation();
                    advanceSlide(-1);
                });
                $dialog.find('.next-btn').off('click').on('click', function(e) {
                    e.stopPropagation();
                    advanceSlide(1);
                });

                // Close Modal
                var closeStoryModal = function() {
                    closeCommentsDrawer();
                    clearTimeout(singleTapTimeout);
                    $modal.removeClass('active');
                    $('body').css('overflow', '');
                    cancelAnimationFrame(imageProgressAnim);
                    $modal.find('video').each(function() {
                        this.pause();
                        $(this).attr('src', '');
                    });
                    $modal.find('img').each(function() {
                        if (!$(this).hasClass('dakhl-story-top-avatar') && !$(this).hasClass('dakhl-story-prod-img')) {
                            $(this).attr('src', '');
                        }
                    });
                };

                $modal.find('.dakhl-story-close-btn, .dakhl-story-backdrop').off('click').on('click', function(e) {
                    e.preventDefault();
                    if ($dialog.hasClass('is-comments-open')) {
                        closeCommentsDrawer();
                        return;
                    }
                    closeStoryModal();
                });

                // Open Modal on Story Avatar Click
                $wrapper.find('.dakhl-story-item').off('click.openStory').on('click.openStory', function(e) {
                    e.preventDefault();
                    var startIdx = parseInt($(this).data('index'), 10) || 0;
                    currentStoryList = stories;
                    $modal.addClass('active');
                    $('body').css('overflow', 'hidden');
                    showStory(startIdx, 0);
                });
            };

            $(document).ready(function() {
                initDakhlStories();
            });

            $(window).on('elementor/frontend/init', function() {
                if (typeof elementorFrontend !== 'undefined' && elementorFrontend.hooks) {
                    elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-stories.default', function($scope) {
                        initDakhlStories();
                    });
                }
            });
        })(jQuery);
        </script>
        <?php
    }
}

// Hook AJAX Actions
add_action('wp_ajax_dakhl_story_record_view', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'ajax_record_view']);
add_action('wp_ajax_nopriv_dakhl_story_record_view', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'ajax_record_view']);

add_action('wp_ajax_dakhl_story_toggle_like', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'ajax_toggle_like']);
add_action('wp_ajax_nopriv_dakhl_story_toggle_like', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'ajax_toggle_like']);

add_action('wp_ajax_dakhl_story_get_comments', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'ajax_get_comments']);
add_action('wp_ajax_nopriv_dakhl_story_get_comments', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'ajax_get_comments']);

add_action('wp_ajax_dakhl_story_add_comment', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'ajax_add_comment']);
add_action('wp_ajax_nopriv_dakhl_story_add_comment', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'ajax_add_comment']);

// Admin Comment Columns and Filter
add_filter('manage_edit-comments_columns', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'register_comment_columns']);
add_action('manage_comments_custom_column', ['\Dakhl\Elementor\Widgets\DakhlStoryWidget', 'render_comment_columns'], 10, 2);
add_filter('admin_comment_types_dropdown', function($types) {
    if (!is_array($types)) {
        $types = [];
    }
    $types['dakhl_story'] = __('دیدگاه‌های استوری', 'dakhl');
    return $types;
});

