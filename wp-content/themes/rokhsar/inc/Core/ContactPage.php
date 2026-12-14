<?php
/**
 * Contact Page Handler
 *
 * @package Dakhl
 */

namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class ContactPage {

    public static function init() {
        // Enqueue styles and scripts
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);

        // Register Shortcodes
        add_shortcode('rokhsar_contact', [__CLASS__, 'render_shortcode']);
        add_shortcode('dakhl_contact', [__CLASS__, 'render_shortcode']);
        add_shortcode('rokhsar_contact_page', [__CLASS__, 'render_shortcode']);
        add_shortcode('dakhl_contact_page', [__CLASS__, 'render_shortcode']);

        // Register Page Template
        add_filter('theme_page_templates', [__CLASS__, 'register_contact_template']);
        add_filter('template_include', [__CLASS__, 'load_contact_template']);

        // AJAX Form Submission
        add_action('wp_ajax_dakhl_submit_contact_form', [__CLASS__, 'handle_form_submission']);
        add_action('wp_ajax_nopriv_dakhl_submit_contact_form', [__CLASS__, 'handle_form_submission']);
    }

    /**
     * Check if current post or page content has contact shortcode
     */
    public static function has_contact_shortcode() {
        if (!is_singular()) {
            return false;
        }
        global $post;
        if (!$post || empty($post->post_content)) {
            return false;
        }
        $shortcodes = ['rokhsar_contact', 'dakhl_contact', 'rokhsar_contact_page', 'dakhl_contact_page'];
        foreach ($shortcodes as $sc) {
            if (has_shortcode($post->post_content, $sc)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Enqueue Contact Page Assets
     */
    public static function enqueue_assets($force = false) {
        if ($force || self::is_contact_page() || self::has_contact_shortcode()) {
            $css_path = get_template_directory() . '/assets/css/page-contact.min.css';
            $js_path  = get_template_directory() . '/assets/js/page-contact.min.js';
            $css_ver  = file_exists($css_path) ? filemtime($css_path) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');
            $js_ver   = file_exists($js_path) ? filemtime($js_path) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');

            if (!wp_style_is('dakhl-contact-page', 'enqueued')) {
                wp_enqueue_style(
                    'dakhl-contact-page',
                    get_template_directory_uri() . '/assets/css/page-contact.min.css',
                    ['dakhl-theme-style'],
                    $css_ver
                );
            }

            if (!wp_script_is('dakhl-contact-page', 'enqueued')) {
                wp_enqueue_script(
                    'dakhl-contact-page',
                    get_template_directory_uri() . '/assets/js/page-contact.min.js',
                    ['jquery'],
                    $js_ver,
                    true
                );

                wp_localize_script('dakhl-contact-page', 'dakhlContactData', [
                    'ajaxUrl' => admin_url('admin-ajax.php'),
                    'nonce'   => wp_create_nonce('dakhl_contact_nonce'),
                    'copied'  => __('در حافظه کپی شد! ✅', 'dakhl'),
                ]);
            }
        }
    }

    /**
     * Check if the current page is contact page
     */
    public static function is_contact_page() {
        if (is_page_template('page-contact.php')) {
            return true;
        }

        if (is_page()) {
            global $post;
            if ($post) {
                $slug = urldecode($post->post_name);
                $title = $post->post_title;
                if (in_array($slug, ['contact', 'contact-us', 'contact_us', 'تماس-با-ما', 'تماس-با-رخسار', 'تماس-با-دخل', 'تماس'], true) || 
                    mb_strpos($title, 'تماس') !== false || 
                    mb_strpos($slug, 'contact') !== false ||
                    mb_strpos($slug, 'تماس') !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Register template in dropdown
     */
    public static function register_contact_template($templates) {
        $templates['page-contact.php'] = __('برگه اختصاصی تماس با ما رخسار', 'dakhl');
        return $templates;
    }

    /**
     * Load contact template automatically if matched
     */
    public static function load_contact_template($template) {
        if (self::is_contact_page()) {
            $contact_template = get_template_directory() . '/page-contact.php';
            if (file_exists($contact_template)) {
                return $contact_template;
            }
        }
        return $template;
    }

    /**
     * Handle AJAX Form Submission
     */
    public static function handle_form_submission() {
        check_ajax_referer('dakhl_contact_nonce', 'nonce');

        $name       = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
        $mobile     = isset($_POST['mobile']) ? sanitize_text_field($_POST['mobile']) : '';
        $email      = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';
        $department = isset($_POST['department']) ? sanitize_text_field($_POST['department']) : __('پشتیبانی عمومی', 'dakhl');
        $subject    = isset($_POST['subject']) ? sanitize_text_field($_POST['subject']) : '';
        $message    = isset($_POST['message']) ? sanitize_textarea_field($_POST['message']) : '';

        // Validation
        if (empty($name)) {
            wp_send_json_error(['message' => __('لطفاً نام و نام‌خانوادگی خود را وارد کنید.', 'dakhl')]);
        }

        if (empty($mobile) && empty($email)) {
            wp_send_json_error(['message' => __('لطفاً شماره موبایل یا ایمیل خود را برای پاسخگویی وارد کنید.', 'dakhl')]);
        }

        if (!empty($mobile) && !preg_match('/^09[0-9]{9}$/', $mobile)) {
            wp_send_json_error(['message' => __('شماره موبایل وارد شده نامعتبر است (مثال: 09123456789).', 'dakhl')]);
        }

        if (empty($message) || mb_strlen($message) < 5) {
            wp_send_json_error(['message' => __('لطفاً متن پیام خود را کامل‌تر وارد کنید.', 'dakhl')]);
        }

        // Save submission to database log
        $submissions = get_option('dakhl_contact_submissions', []);
        if (!is_array($submissions)) {
            $submissions = [];
        }

        $new_entry = [
            'id'         => uniqid('msg_'),
            'name'       => $name,
            'mobile'     => $mobile,
            'email'      => $email,
            'department' => $department,
            'subject'    => $subject,
            'message'    => $message,
            'date'       => current_time('mysql'),
            'ip'         => sanitize_text_field($_SERVER['REMOTE_ADDR'] ?? ''),
        ];

        // Keep last 50 entries
        array_unshift($submissions, $new_entry);
        $submissions = array_slice($submissions, 0, 50);
        update_option('dakhl_contact_submissions', $submissions);

        // Send Email Notification
        $recipient = Helper::get_option('contact_page_form_email_recipient', '');
        if (empty($recipient) || !is_email($recipient)) {
            $recipient = get_option('admin_email');
        }

        $site_name = get_bloginfo('name');
        $email_subject = sprintf('[%s] پیام جدید از برگه تماس با ما: %s', $site_name, !empty($subject) ? $subject : $department);

        $body  = "<h2>پیام جدید از فرم تماس با ما سایت $site_name</h2>";
        $body .= "<p><strong>نام فرستنده:</strong> " . esc_html($name) . "</p>";
        if (!empty($mobile)) {
            $body .= "<p><strong>شماره تماس:</strong> <a href='tel:" . esc_attr($mobile) . "'>" . esc_html($mobile) . "</a></p>";
        }
        if (!empty($email)) {
            $body .= "<p><strong>ایمیل:</strong> <a href='mailto:" . esc_attr($email) . "'>" . esc_html($email) . "</a></p>";
        }
        $body .= "<p><strong>دپارتمان:</strong> " . esc_html($department) . "</p>";
        if (!empty($subject)) {
            $body .= "<p><strong>موضوع:</strong> " . esc_html($subject) . "</p>";
        }
        $body .= "<hr><p><strong>متن پیام:</strong></p>";
        $body .= "<blockquote style='background:#f8fafc; padding:15px; border-radius:8px; border-right:4px solid #FFB800;'>" . nl2br(esc_html($message)) . "</blockquote>";
        $body .= "<p><small>تاریخ ارسال: " . date_i18n('Y/m/d H:i') . "</small></p>";

        $headers = ['Content-Type: text/html; charset=UTF-8'];
        if (!empty($email)) {
            $headers[] = 'Reply-To: ' . $name . ' <' . $email . '>';
        }

        @wp_mail($recipient, $email_subject, $body, $headers);

        wp_send_json_success([
            'message' => __('پیام شما با موفقیت ارسال شد! کارشناسان ما به زودی با شما تماس خواهند گرفت. ✨', 'dakhl')
        ]);
    }

    /**
     * Get All Contact Page Settings with Defaults
     */
    public static function get_data() {
        return [
            'enable_hero'          => Helper::get_option('contact_page_enable_hero', '1'),
            'badge_text'           => Helper::get_option('contact_page_badge_text', 'مرکز پشتیبانی و ارتباط با مشتریان'),
            'title'                => Helper::get_option('contact_page_title', 'همیشه در کنارتان هستیم، با ما در ارتباط باشید'),
            'subtitle'             => Helper::fix_newlines(Helper::get_option('contact_page_subtitle', 'برای پیگیری سفارشات، دریافت مشاوره تخصصی قبل از خرید یا انتقادات و پیشنهادات، همکاران ما آماده پاسخگویی به شما هستند.')),
            
            // Phones & Hours
            'phone_1'              => Helper::get_option('contact_page_phone_1', '۰۲۱-۸۸۸۸۹۹۹۹'),
            'phone_1_label'        => Helper::get_option('contact_page_phone_1_label', 'خط ویژه پشتیبانی و فروش'),
            'phone_2'              => Helper::get_option('contact_page_phone_2', '۰۲۱-۸۸۸۸۷۷۷۷'),
            'phone_2_label'        => Helper::get_option('contact_page_phone_2_label', 'امور مالی و اداری'),
            'mobile'               => Helper::get_option('contact_page_mobile', '۰۹۱۲۳۴۵۶۷۸۹'),
            'mobile_label'         => Helper::get_option('contact_page_mobile_label', 'پشتیبانی اضطراری و واتس‌اپ'),
            'work_hours_weekday'   => Helper::get_option('contact_page_work_hours_weekday', 'شنبه تا چهارشنبه: ۹:۰۰ الی ۱۸:۰۰'),
            'work_hours_weekend'   => Helper::get_option('contact_page_work_hours_weekend', 'پنج‌شنبه‌ها: ۹:۰۰ الی ۱۴:۰۰ (جمعه‌ها تعطیل)'),
            
            // Address & Emails
            'address'              => Helper::fix_newlines(Helper::get_option('contact_page_address', 'تهران، خیابان ولیعصر، نرسیده به میدان ونک، برج نگین، طبقه ۵، واحد ۲۰۲')),
            'postal_code'          => Helper::get_option('contact_page_postal_code', '۱۹۹۴۸۳۳۱۱۱'),
            'province_city'        => Helper::get_option('contact_page_province_city', 'تهران، ونک'),
            'email_support'        => Helper::get_option('contact_page_email_support', 'support@' . ($_SERVER['HTTP_HOST'] ?? 'dakhl.ir')),
            'email_sales'          => Helper::get_option('contact_page_email_sales', 'sales@' . ($_SERVER['HTTP_HOST'] ?? 'dakhl.ir')),

            // Socials
            'social_telegram'      => Helper::get_option('contact_page_social_telegram', 'https://t.me/dakhl'),
            'social_whatsapp'      => Helper::get_option('contact_page_social_whatsapp', 'https://wa.me/989123456789'),
            'social_instagram'     => Helper::get_option('contact_page_social_instagram', 'https://instagram.com/dakhl'),
            'social_eitaa'         => Helper::get_option('contact_page_social_eitaa', 'https://eitaa.com/dakhl'),
            'social_bale'          => Helper::get_option('contact_page_social_bale', 'https://ble.ir/dakhl'),
            'social_rubika'        => Helper::get_option('contact_page_social_rubika', 'https://rubika.ir/dakhl'),
            'socials_items'        => (function() {
                $raw = Helper::get_option('contact_page_socials_items', '');
                $items = [];
                if (!empty($raw)) {
                    $decoded = is_array($raw) ? $raw : json_decode($raw, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        $items = $decoded;
                    }
                }
                if (empty($items)) {
                    $tg = Helper::get_option('contact_page_social_telegram', 'https://t.me/dakhl');
                    $wa = Helper::get_option('contact_page_social_whatsapp', 'https://wa.me/989123456789');
                    $ig = Helper::get_option('contact_page_social_instagram', 'https://instagram.com/dakhl');
                    $ei = Helper::get_option('contact_page_social_eitaa', 'https://eitaa.com/dakhl');
                    $bl = Helper::get_option('contact_page_social_bale', 'https://ble.ir/dakhl');
                    $rb = Helper::get_option('contact_page_social_rubika', 'https://rubika.ir/dakhl');

                    if (!empty($tg)) $items[] = ['title' => 'تلگرام', 'url' => $tg, 'icon' => 'telegram', 'color' => '#0284c7'];
                    if (!empty($wa)) $items[] = ['title' => 'واتس‌اپ', 'url' => $wa, 'icon' => 'whatsapp', 'color' => '#16a34a'];
                    if (!empty($ig)) $items[] = ['title' => 'اینستاگرام', 'url' => $ig, 'icon' => 'instagram', 'color' => '#d946ef'];
                    if (!empty($ei)) $items[] = ['title' => 'ایتا', 'url' => $ei, 'icon' => 'eitaa', 'color' => '#ea580c'];
                    if (!empty($bl)) $items[] = ['title' => 'بله', 'url' => $bl, 'icon' => 'bale', 'color' => '#0284c7'];
                    if (!empty($rb)) $items[] = ['title' => 'روبیکا', 'url' => $rb, 'icon' => 'rubika', 'color' => '#9333ea'];
                }
                return $items;
            })(),

            // Smart Form
            'form_enable'          => Helper::get_option('contact_page_form_enable', '1'),
            'form_title'           => Helper::get_option('contact_page_form_title', 'ارسال مستقیم پیام به مدیریت و پشتیبانی'),
            'form_desc'            => Helper::fix_newlines(Helper::get_option('contact_page_form_desc', 'پیام شما مستقیماً توسط کارشناسان دپارتمان مربوطه بررسی شده و حداکثر تا ۲ ساعت کاری پاسخ داده خواهد شد.')),

            // Map
            'map_enable'           => Helper::get_option('contact_page_map_enable', '1'),
            'map_iframe'           => Helper::get_option('contact_page_map_iframe', ''),
            'map_neshan_url'       => Helper::get_option('contact_page_map_neshan_url', 'https://neshan.org'),
            'map_balad_url'        => Helper::get_option('contact_page_map_balad_url', 'https://balad.ir'),
            'map_google_url'       => Helper::get_option('contact_page_map_google_url', 'https://maps.google.com'),

            // FAQ
            'faq_enable'           => Helper::get_option('contact_page_faq_enable', '1'),
            'faq_items'            => (function() {
                $raw = Helper::get_option('contact_page_faq_items', '');
                $items = [];
                if (!empty($raw)) {
                    $decoded = is_array($raw) ? $raw : json_decode($raw, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        $items = Helper::fix_repeater_newlines($decoded);
                    }
                }
                if (empty($items)) {
                    for ($i = 1; $i <= 4; $i++) {
                        $q = Helper::get_option("contact_page_faq_q{$i}", '');
                        $a = Helper::fix_newlines(Helper::get_option("contact_page_faq_a{$i}", ''));
                        if (!empty($q)) {
                            $items[] = ['q' => $q, 'a' => $a];
                        }
                    }
                }
                if (empty($items)) {
                    $items = [
                        [
                            'q' => 'چگونه می‌توانم وضعیت سفارش خود را پیگیری کنم؟',
                            'a' => 'پس از ثبت سفارش، کد رهگیری پستی از طریق پیامک برای شما ارسال می‌شود. همچنین از بخش «حساب کاربری > سفارش‌های من» می‌توانید وضعیت لحظه‌ای مرسوله را مشاهده کنید.'
                        ],
                        [
                            'q' => 'سفارش‌ها در تهران و شهرستان‌ها طی چه مدت تحویل داده می‌شوند؟',
                            'a' => 'در شهر تهران سفارش‌ها در همان روز یا نهایتاً ۲۴ ساعت توسط پیک اختصاصی تحویل داده می‌شوند. برای شهرستان‌ها ارسال با پست پیشتاز و تیپاکس ظرف ۲ الی ۳ روز کاری تحویل می‌گردد.'
                        ],
                        [
                            'q' => 'شرایط مرجوعی و ضمانت ۷ روزه بازگشت کالا چگونه است؟',
                            'a' => 'تمامی کالاها شامل ۷ روز ضمانت بازگشت بی‌قید و شرط در صورت وجود هرگونه نقص فنی یا عدم تطابق با توضیحات هستند. کافیست با واحد پشتیبانی تماس بگیرید.'
                        ],
                        [
                            'q' => 'آیا امکان خرید حضوری یا مراجعه به دفتر مرکزی وجود دارد؟',
                            'a' => 'بله، در ساعات کاری رسمی با هماهنگی قبلی می‌توانید جهت دریافت حضوری سفارشات و مشاوره به دفتر مرکزی مراجعه فرمایید.'
                        ]
                    ];
                }
                return $items;
            })(),
            'faq_q1'               => Helper::get_option('contact_page_faq_q1', 'چگونه می‌توانم وضعیت سفارش خود را پیگیری کنم؟'),
            'faq_a1'               => Helper::fix_newlines(Helper::get_option('contact_page_faq_a1', 'پس از ثبت سفارش، کد رهگیری پستی از طریق پیامک برای شما ارسال می‌شود. همچنین از بخش «حساب کاربری > سفارش‌های من» می‌توانید وضعیت لحظه‌ای مرسوله را مشاهده کنید.')),
            'faq_q2'               => Helper::get_option('contact_page_faq_q2', 'سفارش‌ها در تهران و شهرستان‌ها طی چه مدت تحویل داده می‌شوند؟'),
            'faq_a2'               => Helper::fix_newlines(Helper::get_option('contact_page_faq_a2', 'در شهر تهران سفارش‌ها در همان روز یا نهایتاً ۲۴ ساعت توسط پیک اختصاصی تحویل داده می‌شوند. برای شهرستان‌ها ارسال با پست پیشتاز و تیپاکس ظرف ۲ الی ۳ روز کاری تحویل می‌گردد.')),
            'faq_q3'               => Helper::get_option('contact_page_faq_q3', 'شرایط مرجوعی و ضمانت ۷ روزه بازگشت کالا چگونه است؟'),
            'faq_a3'               => Helper::fix_newlines(Helper::get_option('contact_page_faq_a3', 'تمامی کالاها شامل ۷ روز ضمانت بازگشت بی‌قید و شرط در صورت وجود هرگونه نقص فنی یا عدم تطابق با توضیحات هستند. کافیست با واحد پشتیبانی تماس بگیرید.')),
            'faq_q4'               => Helper::get_option('contact_page_faq_q4', 'آیا امکان خرید حضوری یا مراجعه به دفتر مرکزی وجود دارد؟'),
            'faq_a4'               => Helper::fix_newlines(Helper::get_option('contact_page_faq_a4', 'بله، در ساعات کاری رسمی با هماهنگی قبلی می‌توانید جهت دریافت حضوری سفارشات و مشاوره به دفتر مرکزی مراجعه فرمایید.')),
        ];
    }

    /**
     * Shortcode Callback
     */
    public static function render_shortcode($atts = []) {
        self::enqueue_assets(true);
        return self::render_contact_page($atts);
    }

    /**
     * Render Complete Contact Page Layout
     */
    public static function render_contact_page($atts = []) {
        $data = self::get_data();

        // Process Shortcode Attributes if provided
        if (!empty($atts) && is_array($atts)) {
            if (isset($atts['hero'])) {
                $val = strtolower(trim((string)$atts['hero']));
                $data['enable_hero'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
            }
            if (isset($atts['faq'])) {
                $val = strtolower(trim((string)$atts['faq']));
                $data['faq_enable'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
            }
            if (isset($atts['map'])) {
                $val = strtolower(trim((string)$atts['map']));
                $data['map_enable'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
            }
            if (!empty($atts['title'])) {
                $data['title'] = sanitize_text_field($atts['title']);
            }
            if (!empty($atts['subtitle'])) {
                $data['subtitle'] = sanitize_text_field($atts['subtitle']);
            }
            if (!empty($atts['badge'])) {
                $data['badge_text'] = sanitize_text_field($atts['badge']);
            }
        }

        ob_start();
        ?>
        <div class="dakhl-contact-page">
            <div class="dakhl-contact-container">

                <!-- 1. HERO BANNER -->
                <?php if ($data['enable_hero'] === '1') : ?>
                    <section class="dakhl-contact-hero">
                        <?php if (!empty($data['badge_text'])) : ?>
                            <div class="dakhl-contact-badge">
                                <span>🤝</span>
                                <span><?php echo esc_html($data['badge_text']); ?></span>
                            </div>
                        <?php endif; ?>
                        <h1><?php echo esc_html($data['title']); ?></h1>
                        <?php if (!empty($data['subtitle'])) : ?>
                            <p><?php echo nl2br(esc_html(Helper::fix_newlines($data['subtitle']))); ?></p>
                        <?php endif; ?>
                    </section>
                <?php endif; ?>

                <!-- 2. BALANCED 3-COLUMN CONTACT CARDS -->
                <section class="dakhl-contact-bento">

                    <!-- Card 1: Phone & Working Hours -->
                    <div class="dakhl-contact-card card-phone">
                        <div class="dakhl-card-main">
                            <div class="dakhl-card-header">
                                <div class="dakhl-card-icon-wrap phone-icon">
                                    <?php echo Helper::get_icon('calling'); ?>
                                </div>
                                <div class="dakhl-status-pill">
                                    <span class="dakhl-status-dot"></span>
                                    <span>پاسخگویی فعال</span>
                                </div>
                            </div>
                            <h3 class="dakhl-card-title">تماس تلفنی و مشاوره</h3>
                            <p class="dakhl-card-subtitle">پاسخگویی سریع در ساعات کاری رسمی</p>

                            <div class="dakhl-contact-numbers">
                                <div class="dakhl-contact-item-row">
                                    <span class="dakhl-contact-info-label"><?php echo esc_html($data['phone_1_label']); ?>:</span>
                                    <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $data['phone_1'])); ?>" class="dakhl-contact-info-val">
                                        <span>📞</span>
                                        <span><?php echo esc_html($data['phone_1']); ?></span>
                                    </a>
                                </div>

                                <?php if (!empty($data['phone_2'])) : ?>
                                    <div class="dakhl-contact-item-row">
                                        <span class="dakhl-contact-info-label"><?php echo esc_html($data['phone_2_label']); ?>:</span>
                                        <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $data['phone_2'])); ?>" class="dakhl-contact-info-val">
                                            <span>☎️</span>
                                            <span><?php echo esc_html($data['phone_2']); ?></span>
                                        </a>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($data['mobile'])) : ?>
                                    <div class="dakhl-contact-item-row">
                                        <span class="dakhl-contact-info-label"><?php echo esc_html($data['mobile_label']); ?>:</span>
                                        <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $data['mobile'])); ?>" class="dakhl-contact-info-val">
                                            <span>📱</span>
                                            <span><?php echo esc_html($data['mobile']); ?></span>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="dakhl-hours-footer">
                            <div class="dakhl-hours-row">
                                <span>⏰</span>
                                <strong>ساعات کاری:</strong>
                                <span><?php echo esc_html($data['work_hours_weekday']); ?></span>
                            </div>
                            <?php if (!empty($data['work_hours_weekend'])) : ?>
                                <div class="dakhl-hours-row">
                                    <span>🗓️</span>
                                    <span><?php echo esc_html($data['work_hours_weekend']); ?></span>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Card 2: Socials & Messengers -->
                    <div class="dakhl-contact-card card-social">
                        <div class="dakhl-card-main">
                            <div class="dakhl-card-header">
                                <div class="dakhl-card-icon-wrap chat-icon">
                                    <?php echo Helper::get_icon('chat'); ?>
                                </div>
                                <a href="javascript:void(0);" onclick="if(window.dakhlOpenLiveChat){dakhlOpenLiveChat();}else{var el=document.getElementById('dakhl-live-chat-toggle');if(el)el.click();}" class="dakhl-status-pill online-pill">
                                    <span>💬</span>
                                    <span>گفتگوی آنلاین</span>
                                </a>
                            </div>
                            <h3 class="dakhl-card-title">پیام‌رسان‌ها و شبکه‌ها</h3>
                            <p class="dakhl-card-subtitle">ارتباط آنلاین در اپلیکیشن‌های پیام‌رسان</p>

                            <div class="dakhl-social-pills-grid">
                                <?php if (!empty($data['socials_items']) && is_array($data['socials_items'])) : ?>
                                    <?php foreach ($data['socials_items'] as $s_item) :
                                        $s_title = !empty($s_item['title']) ? $s_item['title'] : '';
                                        $s_url   = !empty($s_item['url']) ? $s_item['url'] : '';
                                        $s_icon  = !empty($s_item['icon']) ? $s_item['icon'] : 'paper-plane';
                                        $s_color = !empty($s_item['color']) ? $s_item['color'] : '#0284c7';
                                        if (empty($s_url) && empty($s_title)) continue;
                                    ?>
                                        <a href="<?php echo esc_url($s_url); ?>" target="_blank" rel="noopener" class="dakhl-social-pill" style="--pill-color: <?php echo esc_attr($s_color); ?>;">
                                            <span class="dakhl-social-pill-icon" style="background: <?php echo esc_attr($s_color); ?>18; color: <?php echo esc_attr($s_color); ?>;">
                                                <?php echo Helper::get_icon($s_icon); ?>
                                            </span>
                                            <span><?php echo esc_html($s_title); ?></span>
                                        </a>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Central Office & Physical Address -->
                    <div class="dakhl-contact-card card-address">
                        <div class="dakhl-card-main">
                            <div class="dakhl-card-header">
                                <div class="dakhl-card-icon-wrap address-icon">
                                    <?php echo Helper::get_icon('fi-sr-truck-side'); ?>
                                </div>
                                <?php if (!empty($data['province_city'])) : ?>
                                    <span class="dakhl-status-pill city-pill">
                                        <span>📍</span>
                                        <span><?php echo esc_html($data['province_city']); ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <h3 class="dakhl-card-title">دفتر مرکزی و نشانی</h3>
                            <p class="dakhl-card-subtitle">جهت مراجعات حضوری هماهنگ‌شده یا مرسولات</p>

                            <div class="dakhl-address-box">
                                <div class="dakhl-address-content-wrap">
                                    <div>
                                        <span class="dakhl-address-label">نشانی پستی:</span>
                                        <p class="dakhl-address-text"><?php echo nl2br(esc_html(Helper::fix_newlines($data['address']))); ?></p>
                                    </div>
                                    <button type="button" class="dakhl-copy-btn" data-copy-text="<?php echo esc_attr($data['address']); ?>" title="کپی نشانی">
                                        <span>📋</span>
                                        <span>کپی آدرس</span>
                                    </button>
                                </div>
                            </div>

                            <?php if (!empty($data['postal_code'])) : ?>
                                <div class="dakhl-postal-box">
                                    <div class="dakhl-postal-inner">
                                        <span class="dakhl-postal-label">کد پستی:</span>
                                        <strong class="dakhl-postal-num"><?php echo esc_html($data['postal_code']); ?></strong>
                                    </div>
                                    <button type="button" class="dakhl-copy-btn" data-copy-text="<?php echo esc_attr($data['postal_code']); ?>" title="کپی کد پستی">
                                        <span>کپی کد پستی</span>
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>

                        <div class="dakhl-address-note">
                            <span>📌 مراجعه حضوری تنها با هماهنگی قبلی امکان‌پذیر است.</span>
                        </div>
                    </div>

                </section>

                <!-- 3. FAQ ACCORDION SECTION (MINIMAL & CENTERED) -->
                <?php if ($data['faq_enable'] === '1') : ?>
                    <section class="dakhl-faq-section">
                        <div class="dakhl-faq-header">
                            <div class="dakhl-faq-badge">
                                <span>💡</span>
                                <span>پاسخ به سوالات متداول</span>
                            </div>
                            <h2>پرسش‌های پرتکرار کاربران</h2>
                        </div>

                        <div class="dakhl-faq-list">
                            <?php 
                            $faq_items = !empty($data['faq_items']) ? $data['faq_items'] : [];
                            if (!empty($faq_items)) :
                                foreach ($faq_items as $index => $item) :
                                    $q = isset($item['q']) ? $item['q'] : (isset($item['question']) ? $item['question'] : '');
                                    $a = isset($item['a']) ? $item['a'] : (isset($item['answer']) ? $item['answer'] : '');
                                    if (empty($q)) continue;
                                    $is_first = ($index === 0);
                            ?>
                                <div class="dakhl-faq-item <?php echo $is_first ? 'is-open' : ''; ?>">
                                    <button type="button" class="dakhl-faq-question" aria-expanded="<?php echo $is_first ? 'true' : 'false'; ?>">
                                        <span class="dakhl-faq-q-text"><?php echo esc_html($q); ?></span>
                                        <span class="dakhl-faq-arrow">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>
                                        </span>
                                    </button>
                                    <div class="dakhl-faq-answer" style="<?php echo $is_first ? 'display: block;' : 'display: none;'; ?>">
                                        <div class="dakhl-faq-answer-inner">
                                            <p><?php echo nl2br(esc_html(Helper::fix_newlines($a))); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php 
                                endforeach;
                            endif; 
                            ?>
                        </div>
                    </section>
                <?php endif; ?>

                <!-- 4. INTERACTIVE MAP & ROUTING SECTION -->
                <?php if ($data['map_enable'] === '1') : ?>
                    <section class="dakhl-map-section">
                        <div class="dakhl-map-header">
                            <div class="dakhl-map-title">
                                <h3>📍 موقعیت مکانی و مسیریابی</h3>
                                <p>مسیریابی با یک کلیک از طریق اپلیکیشن‌های نقشه</p>
                            </div>

                            <div class="dakhl-map-routes">
                                <?php if (!empty($data['map_neshan_url'])) : ?>
                                    <a href="<?php echo esc_url($data['map_neshan_url']); ?>" target="_blank" rel="noopener" class="dakhl-map-route-btn neshan">
                                        <span class="dakhl-route-icon">🗺️</span>
                                        <span>مسیریابی با نشان</span>
                                    </a>
                                <?php endif; ?>

                                <?php if (!empty($data['map_balad_url'])) : ?>
                                    <a href="<?php echo esc_url($data['map_balad_url']); ?>" target="_blank" rel="noopener" class="dakhl-map-route-btn balad">
                                        <span class="dakhl-route-icon">📍</span>
                                        <span>مسیریابی با بلد</span>
                                    </a>
                                <?php endif; ?>

                                <?php if (!empty($data['map_google_url'])) : ?>
                                    <a href="<?php echo esc_url($data['map_google_url']); ?>" target="_blank" rel="noopener" class="dakhl-map-route-btn google">
                                        <span class="dakhl-route-icon">🌐</span>
                                        <span>Google Maps</span>
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="dakhl-map-frame-wrapper">
                            <?php if (!empty($data['map_iframe'])) : ?>
                                <?php echo $data['map_iframe']; ?>
                            <?php else : ?>
                                <div class="dakhl-map-placeholder">
                                    <div class="dakhl-map-pin-icon">🗺️</div>
                                    <strong class="dakhl-map-addr-text"><?php echo esc_html($data['address']); ?></strong>
                                    <p class="dakhl-map-hint">جهت مراجعه حضوری می‌توانید با کلیک روی گزینه‌های بالا، مستقیماً مسیر را در اپ‌های نقشه باز کنید.</p>
                                </div>
                            <?php endif; ?>
                        </div>
                    </section>
                <?php endif; ?>

            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
