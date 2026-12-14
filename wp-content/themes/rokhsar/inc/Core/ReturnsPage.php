<?php
/**
 * Returns & Refund Policy Page Handler
 *
 * @package Dakhl
 */

namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class ReturnsPage {

    /**
     * Initialize Hooks
     */
    public static function init() {
        // Enqueue styles and scripts
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);

        // Register Shortcodes
        add_shortcode('rokhsar_returns', [__CLASS__, 'render_shortcode']);
        add_shortcode('dakhl_returns', [__CLASS__, 'render_shortcode']);
        add_shortcode('rokhsar_refund', [__CLASS__, 'render_shortcode']);
        add_shortcode('dakhl_refund', [__CLASS__, 'render_shortcode']);
        add_shortcode('rokhsar_rules', [__CLASS__, 'render_shortcode']);
        add_shortcode('dakhl_rules', [__CLASS__, 'render_shortcode']);

        // Register Page Template
        add_filter('theme_page_templates', [__CLASS__, 'register_returns_template']);
        add_filter('template_include', [__CLASS__, 'load_returns_template']);
    }

    /**
     * Check if current post or page content has returns shortcode
     */
    public static function has_returns_shortcode() {
        if (!is_singular()) {
            return false;
        }
        global $post;
        if (!$post || empty($post->post_content)) {
            return false;
        }
        $shortcodes = ['rokhsar_returns', 'dakhl_returns', 'rokhsar_refund', 'dakhl_refund'];
        foreach ($shortcodes as $sc) {
            if (has_shortcode($post->post_content, $sc)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Check if current page is returns page
     */
    public static function is_returns_page() {
        if (is_page_template('page-returns.php')) {
            return true;
        }

        if (is_page()) {
            global $post;
            if ($post) {
                $slug = urldecode($post->post_name);
                $title = $post->post_title;
                if (in_array($slug, ['returns', 'refund', 'return-policy', 'refund-policy', 'قوانین-مرجوعی', 'مرجوعی', 'ضمانت-بازگشت', 'شرایط-مرجوعی'], true) ||
                    mb_strpos($title, 'مرجوعی') !== false ||
                    mb_strpos($title, 'بازگشت کالا') !== false ||
                    mb_strpos($slug, 'returns') !== false ||
                    mb_strpos($slug, 'refund') !== false ||
                    mb_strpos($slug, 'مرجوعی') !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Enqueue Returns Page Assets
     */
    public static function enqueue_assets($force = false) {
        if ($force || self::is_returns_page() || self::has_returns_shortcode()) {
            $css_path = get_template_directory() . '/assets/css/page-returns.min.css';
            $js_path  = get_template_directory() . '/assets/js/page-returns.min.js';
            $css_ver  = file_exists($css_path) ? filemtime($css_path) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');
            $js_ver   = file_exists($js_path) ? filemtime($js_path) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');

            if (!wp_style_is('dakhl-returns-page', 'enqueued')) {
                wp_enqueue_style(
                    'dakhl-returns-page',
                    get_template_directory_uri() . '/assets/css/page-returns.min.css',
                    ['dakhl-theme-style'],
                    $css_ver
                );
            }

            if (!wp_script_is('dakhl-returns-page', 'enqueued')) {
                wp_enqueue_script(
                    'dakhl-returns-page',
                    get_template_directory_uri() . '/assets/js/page-returns.min.js',
                    ['jquery'],
                    $js_ver,
                    true
                );
            }
        }
    }

    /**
     * Register template in dropdown
     */
    public static function register_returns_template($templates) {
        $templates['page-returns.php'] = __('برگه اختصاصی قوانین مرجوعی رخسار', 'dakhl');
        return $templates;
    }

    /**
     * Load returns template automatically if matched
     */
    public static function load_returns_template($template) {
        if (self::is_returns_page()) {
            $returns_template = get_template_directory() . '/page-returns.php';
            if (file_exists($returns_template)) {
                return $returns_template;
            }
        }
        return $template;
    }

    /**
     * Get All Returns Page Settings with Defaults
     */
    public static function get_data() {
        return [
            // Hero
            'enable_hero'          => Helper::get_option('returns_page_enable_hero', '1'),
            'badge_text'           => Helper::get_option('returns_page_badge_text', 'ضمانت ۷ روزه اصالت و سلامت'),
            'title'                => Helper::get_option('returns_page_title', 'قوانین و رویه‌های مرجوعی کالا'),
            'subtitle'             => Helper::fix_newlines(Helper::get_option('returns_page_subtitle', 'رضایت کامل شما اولویت ماست. تمام جزئیات مربوط به شرایط، فرآیند و زمان‌بندی بازگشت سفارش‌ها را در این صفحه مطالعه فرمایید.')),

            // Bento Guarantees (Dynamic Repeater)
            'enable_bento'         => Helper::get_option('returns_page_enable_bento', '1'),
            'bento_items'          => (function() {
                $raw = Helper::get_option('returns_page_bento_items', '');
                $items = [];
                if (!empty($raw)) {
                    $decoded = is_array($raw) ? $raw : json_decode($raw, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        $items = Helper::fix_repeater_newlines($decoded);
                    }
                }
                if (empty($items)) {
                    $items = [
                        [
                            'title' => Helper::get_option('returns_page_bento_1_title', 'مهلت تست ۷ روزه'),
                            'desc'  => Helper::get_option('returns_page_bento_1_desc', 'امکان تست کالا و انصراف از خرید تا ۷ روز پس از تحویل سفارش طبق شرایط اعلام‌شده'),
                            'color' => '#10b981',
                            'icon'  => Helper::get_option('returns_page_bento_1_icon', 'sparkles')
                        ],
                        [
                            'title' => Helper::get_option('returns_page_bento_2_title', 'بازگشت وجه سریع'),
                            'desc'  => Helper::get_option('returns_page_bento_2_desc', 'واریز وجه سفارش مرجوعی ظرف حداکثر ۲۴ الی ۴۸ ساعت کاری پس از تحویل و تأیید انبار'),
                            'color' => '#3b82f6',
                            'icon'  => Helper::get_option('returns_page_bento_2_icon', 'check')
                        ],
                        [
                            'title' => Helper::get_option('returns_page_bento_3_title', 'پشتیبانی اختصاصی'),
                            'desc'  => Helper::get_option('returns_page_bento_3_desc', 'همراهی گام‌به‌گام کارشناسان واحد خدمات پس از فروش تا رضایت کامل شما'),
                            'color' => '#8b5cf6',
                            'icon'  => Helper::get_option('returns_page_bento_3_icon', 'user')
                        ]
                    ];
                }
                return $items;
            })(),

            // Steps (Dynamic Repeater)
            'enable_steps'         => Helper::get_option('returns_page_enable_steps', '1'),
            'steps_badge'          => Helper::get_option('returns_page_steps_badge', 'راهنمای گام‌به‌گام'),
            'steps_title'          => Helper::get_option('returns_page_steps_title', 'مراحل ثبت و پیگیری مرجوعی کالا'),
            'steps_desc'           => Helper::fix_newlines(Helper::get_option('returns_page_steps_desc', 'فرآیند بازگرداندن کالا در رخسار بسیار شفاف، منظم و در مراحل ساده انجام می‌شود:')),
            'steps_items'          => (function() {
                $raw = Helper::get_option('returns_page_steps_items', '');
                $items = [];
                if (!empty($raw)) {
                    $decoded = is_array($raw) ? $raw : json_decode($raw, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        $items = Helper::fix_repeater_newlines($decoded);
                    }
                }
                if (empty($items)) {
                    $items = [
                        [
                            'title' => Helper::get_option('returns_page_step_1_title', 'ثبت درخواست اولیه'),
                            'desc'  => Helper::get_option('returns_page_step_1_desc', 'از بخش سفارشات در پنل کاربری یا تماس با پشتیبانی، درخواست مرجوعی خود را ثبت نمایید.'),
                            'icon'  => 'file-text'
                        ],
                        [
                            'title' => Helper::get_option('returns_page_step_2_title', 'بررسی کارشناسان'),
                            'desc'  => Helper::get_option('returns_page_step_2_desc', 'کارشناسان فنی درخواست شما را بررسی کرده و هماهنگی لازم جهت دریافت کالا را انجام می‌دهند.'),
                            'icon'  => 'search'
                        ],
                        [
                            'title' => Helper::get_option('returns_page_step_3_title', 'ارسال به انبار مرکزی'),
                            'desc'  => Helper::get_option('returns_page_step_3_desc', 'کالا را در بسته‌بندی اصلی همراه فاکتور و کلیه متعلقات با پست یا پیک ارسال فرمایید.'),
                            'icon'  => 'truck'
                        ],
                        [
                            'title' => Helper::get_option('returns_page_step_4_title', 'تأیید و عودت وجه'),
                            'desc'  => Helper::get_option('returns_page_step_4_desc', 'پس از دریافت و بررسی سلامت فیزیکی، وجه ظرف ۲۴ تا ۴۸ ساعت کاری به حسابتان بازگردانده می‌شود.'),
                            'icon'  => 'check-circle'
                        ]
                    ];
                }
                return $items;
            })(),

            // Rules & Conditions (Dynamic Repeater)
            'enable_rules'         => Helper::get_option('returns_page_enable_rules', '1'),
            'rules_badge'          => Helper::get_option('returns_page_rules_badge', 'شرایط و ضوابط'),
            'rules_title'          => Helper::get_option('returns_page_rules_title', 'ضوابط عمومی بازگرداندن سفارش'),
            'rules_desc'           => Helper::fix_newlines(Helper::get_option('returns_page_rules_desc', 'برای حفظ حقوق تمامی مشتریان گرامی، پذیرش مرجوعی مستلزم رعایت موارد زیر است:')),
            'rules_items'          => (function() {
                $raw = Helper::get_option('returns_page_rules_items', '');
                $items = [];
                if (!empty($raw)) {
                    $decoded = is_array($raw) ? $raw : json_decode($raw, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        $items = Helper::fix_repeater_newlines($decoded);
                    }
                }
                if (empty($items)) {
                    $items = [
                        [
                            'title' => 'حفظ سلامت فیزیکی و بسته‌بندی اولیه',
                            'desc'  => 'کالا باید در بسته‌بندی اصلی کارخانه، بدون هرگونه پارگی، خط و خش، مخدوش شدن بارکد یا نوشته روی جعبه مرجوع گردد.'
                        ],
                        [
                            'title' => 'عدم استفاده از کالاهای بهداشتی و مصرفی',
                            'desc'  => 'کالاهای بهداشتی، آرایشی، عطر و ادکلن و لباس‌های زیر در صورت باز شدن پلمپ یا استفاده به هیچ عنوان قابل مرجوعی نیستند.'
                        ],
                        [
                            'title' => 'مغایرت ظاهری یا مشخصات فنی',
                            'desc'  => 'در صورت مغایرت کالای دریافتی با سفارش ثبت‌شده، حداکثر ظرف ۲۴ ساعت پس از تحویل، موضوع را به پشتیبانی اطلاع دهید.'
                        ],
                        [
                            'title' => 'ایراد یا نقص فنی دستگاه',
                            'desc'  => 'ایرادات فنی کالا باید نهایتاً ظرف ۷ روز کاری گزارش شود تا پس از بررسی کارشناسان، تعویض یا استرداد وجه انجام گیرد.'
                        ],
                        [
                            'title' => 'هزینه‌های ارسال مرجوعی',
                            'desc'  => 'در صورت اثبات ایراد فنی یا مغایرت از سمت فروشگاه، کلیه هزینه‌های پستی بازگشت کالا کاملاً بر عهده ما خواهد بود.'
                        ],
                        [
                            'title' => 'فاکتور خرید و اقلام همراه',
                            'desc'  => 'ارائه فاکتور یا شماره سفارش معتبر و بازگرداندن تمام متعلقات، کابل‌ها، دفترچه‌ها و هدایای ارسالی الزامی است.'
                        ]
                    ];
                }
                return $items;
            })(),

            // Warning Box
            'enable_warning'       => Helper::get_option('returns_page_enable_warning', '1'),
            'warning_title'        => Helper::get_option('returns_page_warning_title', 'کالاهایی که امکان مرجوعی ندارند'),
            'warning_desc'         => Helper::fix_newlines(Helper::get_option('returns_page_warning_desc', 'کالاهای دارای پلمپ باز شده در دسته‌بندی بهداشتی، لایسنس‌ها و کدهای فعال‌سازی نرم‌افزاری، کالاهای سفارشی و اقلام مصرفی استفاده‌شده، مطابق با قوانین تجارت الکترونیک شامل حق انصراف و مرجوعی نمی‌باشند.')),

            // FAQ (Dynamic Repeater)
            'faq_enable'           => Helper::get_option('returns_page_faq_enable', '1'),
            'faq_badge'            => Helper::get_option('returns_page_faq_badge', 'پرسش و پاسخ'),
            'faq_title'            => Helper::get_option('returns_page_faq_title', 'سوالات متداول درباره مرجوعی کالا'),
            'faq_desc'             => Helper::fix_newlines(Helper::get_option('returns_page_faq_desc', 'پاسخ به سوالات پرتکرار شما در مورد شرایط، زمان‌بندی و بازگشت وجه')),
            'faq_items'            => (function() {
                $raw = Helper::get_option('returns_page_faq_items', '');
                $items = [];
                if (!empty($raw)) {
                    $decoded = is_array($raw) ? $raw : json_decode($raw, true);
                    if (is_array($decoded) && !empty($decoded)) {
                        $items = Helper::fix_repeater_newlines($decoded);
                    }
                }
                if (empty($items)) {
                    $items = [
                        [
                            'q' => 'چگونه درخواست مرجوعی خود را ثبت کنم؟',
                            'a' => 'شما می‌توانید با ورود به حساب کاربری، بخش «سفارش‌های من» گزینه مرجوعی را انتخاب نمایید، یا مستقیماً با تلفن امور مشتریان تماس بگیرید.'
                        ],
                        [
                            'q' => 'هزینه ارسال کالای مرجوعی با چه کسی است؟',
                            'a' => 'چنانچه مرجوعی ناشی از اشکال فنی کالا یا ارسال اشتباه از طرف ما باشد، هزینه ارسال تماماً با ماست. در صورت انصراف سلیقه‌ای، هزینه پستی با مشتری محترم است.'
                        ],
                        [
                            'q' => 'مبلغ سفارش چه زمانی و چگونه عودت داده می‌شود؟',
                            'a' => 'پس از رسیدن بسته به انبار و تأیید اولیه کارشناسان، مبلغ طی ۲۴ الی ۴۸ ساعت کاری به شماره شبا یا کارت به نام سفارش‌دهنده واریز خواهد شد.'
                        ],
                        [
                            'q' => 'اگر کالای من در حین ارسال آسیب فیزیکی دید چه کنم؟',
                            'a' => 'باید حداکثر ظرف ۲۴ ساعت از زمان تحویل، تصاویر بسته‌بندی آسیب‌دیده و کالا را برای کارشناسان پشتیبانی ارسال کنید تا صورت‌جلسه خسارت پستی تنظیم شود.'
                        ]
                    ];
                }
                return $items;
            })(),

            // CTA / Contact Support
            'enable_cta'           => Helper::get_option('returns_page_enable_cta', '1'),
            'cta_title'            => Helper::get_option('returns_page_cta_title', 'نیاز به راهنمایی بیشتری دارید؟'),
            'cta_desc'             => Helper::get_option('returns_page_cta_desc', 'کارشناسان پشتیبانی و امور مشتریان در ساعات اداری پاسخگوی سوالات شما هستند.'),
            'cta_btn_text'         => Helper::get_option('returns_page_cta_btn_text', 'ارتباط با پشتیبانی مشتریان'),
            'cta_btn_url'          => Helper::get_option('returns_page_cta_btn_url', home_url('/contact/')),
        ];
    }

    /**
     * Shortcode Callback
     */
    public static function render_shortcode($atts = []) {
        self::enqueue_assets(true);
        return self::render_returns_page($atts);
    }

    /**
     * Render Complete Returns Page Layout
     */
    public static function render_returns_page($atts = []) {
        $data = self::get_data();

        // Process Shortcode Attributes if provided
        if (!empty($atts) && is_array($atts)) {
            if (isset($atts['hero'])) {
                $val = strtolower(trim((string)$atts['hero']));
                $data['enable_hero'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
            }
            if (isset($atts['bento'])) {
                $val = strtolower(trim((string)$atts['bento']));
                $data['enable_bento'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
            }
            if (isset($atts['steps'])) {
                $val = strtolower(trim((string)$atts['steps']));
                $data['enable_steps'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
            }
            if (isset($atts['rules'])) {
                $val = strtolower(trim((string)$atts['rules']));
                $data['enable_rules'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
            }
            if (isset($atts['warning'])) {
                $val = strtolower(trim((string)$atts['warning']));
                $data['enable_warning'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
            }
            if (isset($atts['faq'])) {
                $val = strtolower(trim((string)$atts['faq']));
                $data['faq_enable'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
            }
            if (isset($atts['cta'])) {
                $val = strtolower(trim((string)$atts['cta']));
                $data['enable_cta'] = in_array($val, ['0', 'no', 'false', 'off', 'hide'], true) ? '0' : '1';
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
        <div class="dakhl-returns-page" dir="rtl">
            <div class="dakhl-returns-container">

                <?php if ($data['enable_hero'] === '1') : ?>
                    <!-- 1. HERO SECTION -->
                    <div class="dakhl-returns-hero">
                        <?php if (!empty($data['badge_text'])) : ?>
                            <div class="dakhl-returns-badge">
                                <span>✨</span>
                                <span><?php echo esc_html($data['badge_text']); ?></span>
                            </div>
                        <?php endif; ?>
                        <h1><?php echo esc_html($data['title']); ?></h1>
                        <?php if (!empty($data['subtitle'])) : ?>
                            <p><?php echo nl2br(esc_html(Helper::fix_newlines($data['subtitle']))); ?></p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

                <?php if ($data['enable_bento'] === '1' && !empty($data['bento_items'])) : ?>
                    <!-- 2. GUARANTEE HIGHLIGHTS (BENTO REPEATER) -->
                    <div class="dakhl-returns-bento">
                        <?php foreach ($data['bento_items'] as $b_item) : 
                            $b_title = isset($b_item['title']) ? $b_item['title'] : '';
                            $b_desc  = isset($b_item['desc']) ? $b_item['desc'] : '';
                            $b_color = !empty($b_item['color']) ? $b_item['color'] : '#10b981';
                            $b_icon  = !empty($b_item['icon']) ? $b_item['icon'] : 'sparkles';
                            if (empty($b_title) && empty($b_desc)) continue;
                        ?>
                            <div class="dakhl-guarantee-card" style="--card-accent: <?php echo esc_attr($b_color); ?>; --icon-bg: <?php echo esc_attr($b_color); ?>18;">
                                <div class="dakhl-guarantee-icon-wrap">
                                    <?php echo Helper::get_icon($b_icon, 'w-6 h-6'); ?>
                                </div>
                                <h3><?php echo esc_html($b_title); ?></h3>
                                <p><?php echo nl2br(esc_html(Helper::fix_newlines($b_desc))); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($data['enable_steps'] === '1' && !empty($data['steps_items'])) : ?>
                    <!-- 3. STEP-BY-STEP PROCESS (DYNAMIC REPEATER) -->
                    <div class="dakhl-returns-steps-section">
                        <div class="dakhl-section-header">
                            <?php if (!empty($data['steps_badge'])) : ?>
                                <span class="dakhl-section-badge"><?php echo esc_html($data['steps_badge']); ?></span>
                            <?php endif; ?>
                            <h2><?php echo esc_html($data['steps_title']); ?></h2>
                            <?php if (!empty($data['steps_desc'])) : ?>
                                <p><?php echo nl2br(esc_html(Helper::fix_newlines($data['steps_desc']))); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="dakhl-steps-grid">
                            <?php 
                            $step_idx = 1;
                            foreach ($data['steps_items'] as $s_item) : 
                                $s_title = isset($s_item['title']) ? $s_item['title'] : '';
                                $s_desc  = isset($s_item['desc']) ? $s_item['desc'] : '';
                                $s_icon  = !empty($s_item['icon']) ? $s_item['icon'] : '';
                                $s_num_fa = Helper::to_persian_num($step_idx++);
                                if (empty($s_title) && empty($s_desc)) continue;
                            ?>
                                <div class="dakhl-step-card">
                                    <div class="dakhl-step-num" title="<?php echo esc_attr('مرحله ' . $s_num_fa); ?>">
                                        <?php if (!empty($s_icon)) : ?>
                                            <?php echo Helper::get_icon($s_icon, 'w-5 h-5'); ?>
                                        <?php else : ?>
                                            <?php echo esc_html($s_num_fa); ?>
                                        <?php endif; ?>
                                    </div>
                                    <h4><?php echo esc_html($s_title); ?></h4>
                                    <p><?php echo nl2br(esc_html(Helper::fix_newlines($s_desc))); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($data['enable_rules'] === '1' && !empty($data['rules_items'])) : ?>
                    <!-- 4. RULES & CONDITIONS SECTION -->
                    <div class="dakhl-returns-rules-section">
                        <div class="dakhl-section-header">
                            <?php if (!empty($data['rules_badge'])) : ?>
                                <span class="dakhl-section-badge"><?php echo esc_html($data['rules_badge']); ?></span>
                            <?php endif; ?>
                            <h2><?php echo esc_html($data['rules_title']); ?></h2>
                            <?php if (!empty($data['rules_desc'])) : ?>
                                <p><?php echo nl2br(esc_html(Helper::fix_newlines($data['rules_desc']))); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="dakhl-rules-grid">
                            <?php 
                            $rule_index = 1;
                            foreach ($data['rules_items'] as $rule) : 
                                $r_title = isset($rule['title']) ? $rule['title'] : '';
                                $r_desc  = isset($rule['desc']) ? $rule['desc'] : '';
                                if (empty($r_title) && empty($r_desc)) continue;
                            ?>
                                <div class="dakhl-rule-item-card">
                                    <div class="dakhl-rule-index-pill"><?php echo esc_html($rule_index++); ?></div>
                                    <div class="dakhl-rule-item-content">
                                        <h3><?php echo esc_html($r_title); ?></h3>
                                        <p><?php echo nl2br(esc_html(Helper::fix_newlines($r_desc))); ?></p>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($data['enable_warning'] === '1' && (!empty($data['warning_title']) || !empty($data['warning_desc']))) : ?>
                    <!-- 5. WARNING / NON-RETURNABLE BOX -->
                    <div class="dakhl-returns-warning-box">
                        <div class="dakhl-warning-icon">⚠️</div>
                        <div class="dakhl-warning-content">
                            <h4><?php echo esc_html($data['warning_title']); ?></h4>
                            <p><?php echo nl2br(esc_html(Helper::fix_newlines($data['warning_desc']))); ?></p>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($data['faq_enable'] === '1' && !empty($data['faq_items'])) : ?>
                    <!-- 6. FAQ ACCORDION -->
                    <div class="dakhl-returns-faq-section">
                        <div class="dakhl-section-header">
                            <?php if (!empty($data['faq_badge'])) : ?>
                                <span class="dakhl-section-badge"><?php echo esc_html($data['faq_badge']); ?></span>
                            <?php endif; ?>
                            <h2><?php echo esc_html($data['faq_title']); ?></h2>
                            <?php if (!empty($data['faq_desc'])) : ?>
                                <p><?php echo nl2br(esc_html(Helper::fix_newlines($data['faq_desc']))); ?></p>
                            <?php endif; ?>
                        </div>

                        <div class="dakhl-returns-faq-list">
                            <?php foreach ($data['faq_items'] as $faq) : 
                                $faq_q = isset($faq['q']) ? $faq['q'] : '';
                                $faq_a = isset($faq['a']) ? $faq['a'] : '';
                                if (empty($faq_q)) continue;
                            ?>
                                <div class="dakhl-faq-item">
                                    <button type="button" class="dakhl-faq-question" aria-expanded="false">
                                        <span class="dakhl-faq-q-text"><?php echo esc_html($faq_q); ?></span>
                                        <span class="dakhl-faq-arrow"><?php echo Helper::get_icon('chevron-down', 'w-4 h-4'); ?></span>
                                    </button>
                                    <div class="dakhl-faq-answer" style="display: none;">
                                        <div class="dakhl-faq-answer-inner">
                                            <p><?php echo nl2br(esc_html(Helper::fix_newlines($faq_a))); ?></p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($data['enable_cta'] === '1') : ?>
                    <!-- 7. CTA / CONTACT SUPPORT -->
                    <div class="dakhl-returns-cta-box">
                        <div class="dakhl-cta-info">
                            <div class="dakhl-cta-icon">
                                <?php echo Helper::get_icon('phone', 'w-6 h-6'); ?>
                            </div>
                            <div class="dakhl-cta-text">
                                <h4><?php echo esc_html($data['cta_title']); ?></h4>
                                <p><?php echo nl2br(esc_html(Helper::fix_newlines($data['cta_desc']))); ?></p>
                            </div>
                        </div>
                        <?php if (!empty($data['cta_btn_text'])) : ?>
                            <a href="<?php echo esc_url($data['cta_btn_url']); ?>" class="dakhl-cta-btn">
                                <span><?php echo esc_html($data['cta_btn_text']); ?></span>
                                <?php echo Helper::get_icon('chevron-left', 'w-4 h-4'); ?>
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </div>
        <?php
        return ob_get_clean();
    }
}
