<?php
/**
 * About Us Page Handler
 *
 * @package Dakhl
 */

namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class AboutPage {

    /**
     * Initialize Hooks & Shortcodes
     */
    public static function init() {
        // Enqueue styles and scripts
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);

        // Register Shortcodes
        add_shortcode('rokhsar_about', [__CLASS__, 'render_shortcode']);
        add_shortcode('dakhl_about', [__CLASS__, 'render_shortcode']);
        add_shortcode('rokhsar_about_us', [__CLASS__, 'render_shortcode']);
        add_shortcode('dakhl_about_us', [__CLASS__, 'render_shortcode']);

        // Register Page Template
        add_filter('theme_page_templates', [__CLASS__, 'register_about_template']);
        add_filter('template_include', [__CLASS__, 'load_about_template']);
    }

    /**
     * Check if current post or page content has about shortcode
     */
    public static function has_about_shortcode() {
        if (!is_singular()) {
            return false;
        }
        global $post;
        if (!$post) {
            return false;
        }
        $content = !empty($post->post_content) ? $post->post_content : '';
        $shortcodes = ['rokhsar_about', 'dakhl_about', 'rokhsar_about_us', 'dakhl_about_us'];
        foreach ($shortcodes as $sc) {
            if (has_shortcode($content, $sc) || strpos($content, '[' . $sc) !== false) {
                return true;
            }
        }
        // Also check Elementor meta if page is built with Elementor
        $elementor_data = get_post_meta($post->ID, '_elementor_data', true);
        if (!empty($elementor_data)) {
            foreach ($shortcodes as $sc) {
                if (strpos($elementor_data, $sc) !== false) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Check if current page is about page
     */
    public static function is_about_page() {
        if (is_page_template('page-about.php')) {
            return true;
        }

        if (is_page()) {
            global $post;
            if ($post) {
                $slug = urldecode($post->post_name);
                $title = $post->post_title;
                if (in_array($slug, ['about', 'about-us', 'about_us', 'درباره-ما', 'درباره_ما', 'درباره', 'داستان-ما'], true) ||
                    mb_strpos($title, 'درباره ما') !== false ||
                    mb_strpos($title, 'درباره‌ی ما') !== false ||
                    mb_strpos($slug, 'about') !== false ||
                    mb_strpos($slug, 'درباره') !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Enqueue About Page Assets
     */
    public static function enqueue_assets($force = false) {
        if ($force || self::is_about_page() || self::has_about_shortcode()) {
            $css_path = get_template_directory() . '/assets/css/page-about.min.css';
            $js_path  = get_template_directory() . '/assets/js/page-about.min.js';
            $css_ver  = file_exists($css_path) ? filemtime($css_path) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');
            $js_ver   = file_exists($js_path) ? filemtime($js_path) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');

            if (!wp_style_is('dakhl-about-page', 'enqueued')) {
                wp_enqueue_style(
                    'dakhl-about-page',
                    get_template_directory_uri() . '/assets/css/page-about.min.css',
                    ['dakhl-theme-style'],
                    $css_ver
                );
            }

            if (!wp_script_is('dakhl-about-page', 'enqueued')) {
                wp_enqueue_script(
                    'dakhl-about-page',
                    get_template_directory_uri() . '/assets/js/page-about.min.js',
                    ['jquery'],
                    $js_ver,
                    true
                );
            }
        }
    }

    /**
     * Register Custom Page Template in WordPress
     */
    public static function register_about_template($templates) {
        $templates['page-about.php'] = __('برگه اختصاصی درباره ما رخسار', 'dakhl');
        return $templates;
    }

    /**
     * Load Template File
     */
    public static function load_about_template($template) {
        if (is_page_template('page-about.php')) {
            $file = get_template_directory() . '/page-about.php';
            if (file_exists($file)) {
                return $file;
            }
        }

        // Auto-assign template for about slug if no other custom template is selected
        if (is_page() && self::is_about_page()) {
            $current_template = get_page_template_slug();
            if (empty($current_template) || $current_template === 'default') {
                $file = get_template_directory() . '/page-about.php';
                if (file_exists($file)) {
                    return $file;
                }
            }
        }

        return $template;
    }

    /**
     * Get All About Page Settings with Defaults
     */
    public static function get_data() {
        return [
            // 1. Hero & Brand Story
            'enable_hero'                 => Helper::get_option('about_page_enable_hero', '1'),
            'badge_text'                  => Helper::get_option('about_page_badge_text', 'داستان ما و مسیر رشد'),
            'title'                       => Helper::get_option('about_page_title', 'درباره فروشگاه رخسار؛ خرید هوشمندانه و با اصالت'),
            'subtitle'                    => Helper::fix_newlines(Helper::get_option('about_page_subtitle', 'ما با اشتیاقی عمیق برای ارائه اصیل‌ترین کالاها با قیمتی شفاف و خدماتی فراتر از انتظار متولد شدیم و امروز مفتخریم که همراه مطمئن خانواده‌های ایرانی هستیم.')),
            'story_text'                  => Helper::fix_newlines(Helper::get_option('about_page_story_text', "رخسار از سال ۱۳۹۷ با یک مأموریت بنیادین آغاز شد: ایجاد فضایی امن، تخصصی و خوش‌قیمت برای انتخاب و خرید بدون دغدغه کالاها. ما اعتقاد داریم اعتماد مشتری گرانبهاترین سرمایه ماست، از این رو تمام تلاش خود را برای بررسی اصالت و کیفیت بی‌قیدوشرط کالاها به کار می‌بندیم.\n\nتیم متخصصان و انبار مرکزی ما مجهز به مدرن‌ترین سامانه‌های نگهداری و کنترل کیفی است تا سفارش شما با بالاترین سرعت و بهترین بسته‌بندی در اختیارتان قرار گیرد.")),
            'hero_image'                  => Helper::get_option('about_page_hero_image', ''),
            'visual_tag_title'            => Helper::get_option('about_page_visual_tag_title', 'فروشگاه اینترنتی رخسار'),
            'visual_tag_subtitle'         => Helper::get_option('about_page_visual_tag_subtitle', 'پیشرو در کیفیت، اصالت و شفافیت'),
            'visual_tag_icon'             => Helper::get_option('about_page_visual_tag_icon', 'fi-sr-gem'),
            'exp_years'                   => Helper::get_option('about_page_exp_years', '۷+'),
            'exp_label'                   => Helper::get_option('about_page_exp_label', 'سال تجربه و همراهی پایدار'),

            // Hero Highlights (Quick Badges - Dynamic Repeater)
            'enable_highlights'           => Helper::get_option('about_page_enable_highlights', '1'),
            'highlights_items'            => (function() {
                $raw = Helper::get_option('about_page_highlights_items', '');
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
                            'title' => 'تضمین اصالت کالا',
                            'desc'  => '۱۰۰٪ اورجینال با فاکتور',
                            'icon'  => 'check',
                            'color' => '#10b981'
                        ],
                        [
                            'title' => 'ارسال سریع و مطمئن',
                            'desc'  => 'تحویل اکسپرس کشوری',
                            'icon'  => 'truck',
                            'color' => '#3b82f6'
                        ],
                        [
                            'title' => 'پشتیبانی متعهد',
                            'desc'  => 'پاسخگویی سریع و دائم',
                            'icon'  => 'calling',
                            'color' => '#8b5cf6'
                        ]
                    ];
                }
                return $items;
            })(),

            // 2. Key Statistics & Counters (Dynamic Repeater)
            'enable_stats'        => Helper::get_option('about_page_enable_stats', '1'),
            'stats_items'         => (function() {
                $raw = Helper::get_option('about_page_stats_items', '');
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
                            'number' => '۵۰,۰۰۰',
                            'suffix' => '+',
                            'title'  => 'خریدار وفادار',
                            'desc'   => 'در سراسر استان‌ها و شهرهای ایران',
                            'icon'   => 'user',
                            'color'  => '#3b82f6'
                        ],
                        [
                            'number' => '۹۸.۶',
                            'suffix' => '٪',
                            'title'  => 'رضایت‌مندی مشتریان',
                            'desc'   => 'بر اساس نظرسنجی‌های ثبت‌شده خریداران',
                            'icon'   => 'check',
                            'color'  => '#10b981'
                        ],
                        [
                            'number' => '۱۰,۰۰۰',
                            'suffix' => '+',
                            'title'  => 'کالای اصل و دارای ضمانت',
                            'desc'   => 'از معتبرترین برندهای داخلی و جهانی',
                            'icon'   => 'fi-sr-box-open',
                            'color'  => '#f59e0b'
                        ],
                        [
                            'number' => '۲۴',
                            'suffix' => '/۷',
                            'title'  => 'پشتیبانی و همراهی',
                            'desc'   => 'پاسخگویی سریع در تمامی روزهای هفته',
                            'icon'   => 'calling',
                            'color'  => '#8b5cf6'
                        ]
                    ];
                }
                return $items;
            })(),

            // 3. Core Values / Bento Pillars (Dynamic Repeater)
            'enable_values'       => Helper::get_option('about_page_enable_values', '1'),
            'values_badge'        => Helper::get_option('about_page_values_badge', 'ارزش‌ها و منشور اخلاقی'),
            'values_title'        => Helper::get_option('about_page_values_title', 'اصولی که به آن متعهدیم'),
            'values_desc'         => Helper::fix_newlines(Helper::get_option('about_page_values_desc', 'ما تجربه خرید شما را با پایبندی سخت‌گیرانه به این اصول تضمین می‌کنیم:')),
            'values_items'        => (function() {
                $raw = Helper::get_option('about_page_values_items', '');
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
                            'title' => 'تضمین اصالت ۱۰۰٪ کالا',
                            'desc'  => 'کلیه اقلام مستقیماً از نمایندگی‌ها و مبادی معتبر تأمین شده و دارای ضمانت سلامت و اصالت فیزیکی هستند.',
                            'icon'  => 'check-circle',
                            'color' => '#10b981'
                        ],
                        [
                            'title' => 'قیمت‌گذاری شفاف و منصفانه',
                            'desc'  => 'حذف واسطه‌های غیرضروری و ارائه کمترین حاشیه سود به منظور بهره‌مندی مصرف‌کننده نهایی از بهترین قیمت بازار.',
                            'icon'  => 'sparkles',
                            'color' => '#3b82f6'
                        ],
                        [
                            'title' => 'تحویل اکسپرس و بسته‌بندی ایمن',
                            'desc'  => 'بسته‌بندی ضربه‌گیر ویژه و ارسال فوری با ناوگان اختصاصی و پست پیشتاز به تمام نقاط کشور.',
                            'icon'  => 'truck',
                            'color' => '#f59e0b'
                        ],
                        [
                            'title' => 'پشتیبانی دلسوزانه و همراهی دائم',
                            'desc'  => 'خدمات مشتریان ما تا پس از تحویل سفارش در کنار شماست و فرآیند بازگشت کالا را کاملاً ساده نموده است.',
                            'icon'  => 'calling',
                            'color' => '#8b5cf6'
                        ]
                    ];
                }
                return $items;
            })(),

            // 4. Milestones & Timeline (Dynamic Repeater)
            'enable_timeline'     => Helper::get_option('about_page_enable_timeline', '1'),
            'timeline_badge'      => Helper::get_option('about_page_timeline_badge', 'خط زمانی افتخارات'),
            'timeline_title'      => Helper::get_option('about_page_timeline_title', 'مسیر رشد و تحول رخسار'),
            'timeline_desc'       => Helper::fix_newlines(Helper::get_option('about_page_timeline_desc', 'نگاهی گذرا به مهم‌ترین ایستگاه‌های رشد ما در طول این سال‌ها:')),
            'timeline_items'      => (function() {
                $raw = Helper::get_option('about_page_timeline_items', '');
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
                            'year'  => '۱۳۹۷',
                            'title' => 'آغاز مسیر و تولد ایده رخسار',
                            'desc'  => 'شروع به کار با تیمی کوچک اما باانگیزه و عرضه اولیه کالاهای منتخب در فضای دیجیتال.',
                            'icon'  => 'sparkles'
                        ],
                        [
                            'year'  => '۱۳۹۹',
                            'title' => 'توسعه انبار مرکزی و تنوع محصولات',
                            'desc'  => 'افزایش ۱۰ برابری دسته‌بندی‌ها و راه‌اندازی سامانه پردازش مکانیزه سفارش‌ها.',
                            'icon'  => 'fi-sr-box-open'
                        ],
                        [
                            'year'  => '۱۴۰۱',
                            'title' => 'خدمات پس از فروش و بازگشت ۷ روزه',
                            'desc'  => 'تثبیت ضمانت‌های معتبر اصالت کالا و راه‌اندازی ناوگان اختصاصی تحویل سریع.',
                            'icon'  => 'check'
                        ],
                        [
                            'year'  => 'امروز',
                            'title' => 'پلتفرم جامع و هوشمند خرید آنلاین',
                            'desc'  => 'ارائه خدمات به بیش از ۵۰ هزار مشتری وفادار با فناوری‌های پیشرفته تجربه کاربری.',
                            'icon'  => 'fi-sr-gem'
                        ]
                    ];
                }
                return $items;
            })(),

            // 5. Team Members (Dynamic Repeater)
            'enable_team'         => Helper::get_option('about_page_enable_team', '1'),
            'team_badge'          => Helper::get_option('about_page_team_badge', 'سرمایه انسانی ما'),
            'team_title'          => Helper::get_option('about_page_team_title', 'تیم متخصص و پرتلاش رخسار'),
            'team_desc'           => Helper::fix_newlines(Helper::get_option('about_page_team_desc', 'افرادی پرانرژی که هر روز با عشق برای رضایت و تجربه خریدی بی‌نقص تلاش می‌کنند:')),
            'team_items'          => (function() {
                $raw = Helper::get_option('about_page_team_items', '');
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
                            'name'   => 'سید علی حسینی',
                            'role'   => 'بنیان‌گذار و مدیرعامل',
                            'image'  => '',
                            'bio'    => 'با بیش از ۱۰ سال تجربه در بازارهای نوین و مدیریت کسب‌وکارهای الکترونیک',
                            'link'   => ''
                        ],
                        [
                            'name'   => 'مهندس مریم رضایی',
                            'role'   => 'مدیر ارشد عملیات و زنجیره تأمین',
                            'image'  => '',
                            'bio'    => 'متخصص کنترل کیفیت، بهینه‌سازی انبارداری و تحویل اکسپرس کالاها',
                            'link'   => ''
                        ],
                        [
                            'name'   => 'رضا کمالی',
                            'role'   => 'مدیر امور مشتریان و پشتیبانی',
                            'image'  => '',
                            'bio'    => 'مسئول مستقیم رضایت‌سنجی، پیگیری سفارش‌ها و خدمات پس از فروش',
                            'link'   => ''
                        ]
                    ];
                }
                return $items;
            })(),

            // 6. Certificates & Trust Symbols (Image 3)
            'enable_certs'        => Helper::get_option('about_page_enable_certs', '1'),
            'certs_badge'         => Helper::get_option('about_page_certs_badge', 'اعتبار و شفافیت قانونی'),
            'certs_title'         => Helper::get_option('about_page_certs_title', 'مجوزها و نمادهای اعتماد رسمی'),
            'certs_desc'          => Helper::fix_newlines(Helper::get_option('about_page_certs_desc', 'فروشگاه رخسار با اخذ کلیه مجوزهای قانونی زیر، بستری کاملاً قانونی و امن فراهم ساخته است:')),
            'certs_custom_html'   => Helper::get_option('about_page_certs_custom_html', ''),
            'certs_items'         => (function() {
                $raw = Helper::get_option('about_page_certs_items', '');
                $items = Helper::safe_json_decode($raw);
                if (!empty($items)) {
                    $items = Helper::fix_repeater_newlines($items);
                }
                if (empty($items)) {
                    $items = [
                        [
                            'title' => 'اینماد (نماد اعتماد الکترونیکی)',
                            'type'  => 'html',
                            'html'  => '<a referrerpolicy="origin" target="_blank" href="https://trustseal.enamad.ir/"><div class="dakhl-mock-seal"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path><path d="m9 12 2 2 4-4"></path></svg><span>اینماد رسمی</span></div></a>',
                            'image' => '',
                            'link'  => ''
                        ],
                        [
                            'title' => 'نشان ملی ساماندهی',
                            'type'  => 'html',
                            'html'  => '<a referrerpolicy="origin" target="_blank" href="https://samandehi.ir/"><div class="dakhl-mock-seal"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#16a34a" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg><span>ساماندهی دیجیتال</span></div></a>',
                            'image' => '',
                            'link'  => ''
                        ],
                        [
                            'title' => 'عضو نظام صنفی رایانه‌ای',
                            'type'  => 'html',
                            'html'  => '<a referrerpolicy="origin" target="_blank" href="#"><div class="dakhl-mock-seal"><svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="#ea580c" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg><span>نظام صنفی</span></div></a>',
                            'image' => '',
                            'link'  => ''
                        ]
                    ];
                }
                return $items;
            })(),

            // 7. Call To Action (CTA)
            'enable_cta'          => Helper::get_option('about_page_enable_cta', '1'),
            'cta_title'           => Helper::get_option('about_page_cta_title', 'آماده‌اید تجربه خریدی متفاوت داشته باشید؟'),
            'cta_desc'            => Helper::fix_newlines(Helper::get_option('about_page_cta_desc', 'محصولات متنوع و باکیفیت ما را مشاهده کنید یا در صورت وجود هرگونه پرسش، با کارشناسان ما گفتگو فرمایید.')),
            'cta_btn_text'        => Helper::get_option('about_page_cta_btn_text', 'مشاهده فروشگاه و خرید آنلاین'),
            'cta_btn_url'         => Helper::get_option('about_page_cta_btn_url', function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop')),
            'cta_btn2_text'       => Helper::get_option('about_page_cta_btn2_text', 'تماس با پشتیبانی مشتریان'),
            'cta_btn2_url'        => Helper::get_option('about_page_cta_btn2_url', home_url('/contact/')),
        ];
    }

    /**
     * Render Complete About Us HTML Output
     */
    public static function render_about_page() {
        $d = self::get_data();
        ob_start();
        ?>
        <div class="dakhl-about-page" dir="rtl">
            <div class="dakhl-about-container">

                <!-- 1. HERO & BRAND STORY -->
                <?php if ($d['enable_hero'] === '1'): ?>
                <section class="dakhl-about-hero-section">
                    <div class="dakhl-about-hero-grid">
                        
                        <!-- Main Column: Text & Story -->
                        <div class="dakhl-about-hero-text">
                            <?php if (!empty($d['badge_text'])): ?>
                                <div class="dakhl-about-badge">
                                    <span class="dakhl-badge-dot"></span>
                                    <span><?php echo esc_html($d['badge_text']); ?></span>
                                </div>
                            <?php endif; ?>

                            <h1 class="dakhl-about-hero-title"><?php echo esc_html($d['title']); ?></h1>
                            
                            <?php if (!empty($d['subtitle'])): ?>
                                <p class="dakhl-about-hero-lead"><?php echo nl2br(esc_html(Helper::fix_newlines($d['subtitle']))); ?></p>
                            <?php endif; ?>

                            <?php if (!empty($d['story_text'])): ?>
                                <div class="dakhl-about-story-content">
                                    <?php echo nl2br(esc_html(Helper::fix_newlines($d['story_text']))); ?>
                                </div>
                            <?php endif; ?>

                            <?php if ($d['enable_highlights'] === '1' && !empty($d['highlights_items'])): ?>
                                <div class="dakhl-about-hero-highlights">
                                    <?php foreach ($d['highlights_items'] as $hl): 
                                        $hl_title = isset($hl['title']) ? $hl['title'] : '';
                                        $hl_desc  = isset($hl['desc']) ? $hl['desc'] : '';
                                        $hl_icon  = !empty($hl['icon']) ? $hl['icon'] : 'check';
                                        $hl_col   = !empty($hl['color']) ? $hl['color'] : '#3b82f6';
                                    ?>
                                    <div class="dakhl-hero-hl-item">
                                        <div class="dakhl-hl-icon" style="background: <?php echo esc_attr($hl_col); ?>1a; color: <?php echo esc_attr($hl_col); ?>;">
                                            <?php echo Helper::get_icon($hl_icon); ?>
                                        </div>
                                        <div class="dakhl-hl-info">
                                            <strong><?php echo esc_html($hl_title); ?></strong>
                                            <span><?php echo nl2br(esc_html(Helper::fix_newlines($hl_desc))); ?></span>
                                        </div>
                                    </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Side Column: Visual Card / Experience Floating Badge -->
                        <div class="dakhl-about-hero-visual">
                            <div class="dakhl-about-visual-card">
                                <?php if (!empty($d['hero_image'])): ?>
                                    <img src="<?php echo esc_url($d['hero_image']); ?>" alt="<?php echo esc_attr($d['title']); ?>" class="dakhl-about-img" loading="lazy">
                                <?php else: ?>
                                    <!-- Default Aesthetic Graphic -->
                                    <div class="dakhl-about-visual-placeholder">
                                        <div class="dakhl-visual-art-bg">
                                            <div class="dakhl-art-circle c1"></div>
                                            <div class="dakhl-art-circle c2"></div>
                                        </div>
                                        <div class="dakhl-visual-icon-center">
                                            <?php echo Helper::get_icon(!empty($d['visual_tag_icon']) ? $d['visual_tag_icon'] : 'fi-sr-gem'); ?>
                                        </div>
                                        <div class="dakhl-visual-tagline">
                                            <strong><?php echo esc_html(!empty($d['visual_tag_title']) ? $d['visual_tag_title'] : 'فروشگاه اینترنتی رخسار'); ?></strong>
                                            <span><?php echo esc_html(!empty($d['visual_tag_subtitle']) ? $d['visual_tag_subtitle'] : 'پیشرو در کیفیت، اصالت و شفافیت'); ?></span>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Floating Experience Badge -->
                                <?php if (!empty($d['exp_years'])): ?>
                                <div class="dakhl-about-exp-float">
                                    <div class="dakhl-exp-num"><?php echo esc_html($d['exp_years']); ?></div>
                                    <div class="dakhl-exp-text"><?php echo esc_html($d['exp_label']); ?></div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                    </div>
                </section>
                <?php endif; ?>

                <!-- 2. KEY METRICS & STATISTICS -->
                <?php if ($d['enable_stats'] === '1' && !empty($d['stats_items'])): ?>
                <section class="dakhl-about-stats-section">
                    <div class="dakhl-about-stats-grid">
                        <?php foreach ($d['stats_items'] as $stat): 
                            $color = !empty($stat['color']) ? $stat['color'] : '#3b82f6';
                            $icon  = !empty($stat['icon']) ? $stat['icon'] : 'check';
                        ?>
                            <div class="dakhl-stat-card" style="--stat-accent: <?php echo esc_attr($color); ?>;">
                                <div class="dakhl-stat-icon-wrap" style="background: <?php echo esc_attr($color); ?>18; color: <?php echo esc_attr($color); ?>;">
                                    <?php echo Helper::get_icon($icon); ?>
                                </div>
                                <div class="dakhl-stat-main">
                                    <div class="dakhl-stat-number-wrap">
                                        <span class="dakhl-stat-number" data-target="<?php echo esc_attr(str_replace([',', ' '], '', $stat['number'])); ?>"><?php echo esc_html($stat['number']); ?></span>
                                        <?php if (!empty($stat['suffix'])): ?>
                                            <span class="dakhl-stat-suffix"><?php echo esc_html($stat['suffix']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <h4 class="dakhl-stat-title"><?php echo esc_html($stat['title']); ?></h4>
                                    <?php if (!empty($stat['desc'])): ?>
                                        <p class="dakhl-stat-desc"><?php echo nl2br(esc_html(Helper::fix_newlines($stat['desc']))); ?></p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <!-- 3. CORE VALUES & BENTO PILLARS -->
                <?php if ($d['enable_values'] === '1' && !empty($d['values_items'])): ?>
                <section class="dakhl-about-values-section">
                    <div class="dakhl-section-header">
                        <?php if (!empty($d['values_badge'])): ?>
                            <span class="dakhl-section-badge"><?php echo esc_html($d['values_badge']); ?></span>
                        <?php endif; ?>
                        <h2 class="dakhl-section-title"><?php echo esc_html($d['values_title']); ?></h2>
                        <?php if (!empty($d['values_desc'])): ?>
                            <p class="dakhl-section-subtitle"><?php echo nl2br(esc_html(Helper::fix_newlines($d['values_desc']))); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="dakhl-values-bento-grid">
                        <?php foreach ($d['values_items'] as $idx => $val): 
                            $val_color = !empty($val['color']) ? $val['color'] : '#10b981';
                            $val_icon  = !empty($val['icon']) ? $val['icon'] : 'sparkles';
                        ?>
                            <div class="dakhl-value-card" style="--val-accent: <?php echo esc_attr($val_color); ?>;">
                                <div class="dakhl-value-top">
                                    <div class="dakhl-value-icon" style="background: <?php echo esc_attr($val_color); ?>18; color: <?php echo esc_attr($val_color); ?>;">
                                        <?php echo Helper::get_icon($val_icon); ?>
                                    </div>
                                    <span class="dakhl-value-step">۰<?php echo esc_html($idx + 1); ?></span>
                                </div>
                                <h3 class="dakhl-value-title"><?php echo esc_html($val['title']); ?></h3>
                                <p class="dakhl-value-desc"><?php echo nl2br(esc_html(Helper::fix_newlines($val['desc']))); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <!-- 4. TIMELINE & MILESTONES -->
                <?php if ($d['enable_timeline'] === '1' && !empty($d['timeline_items'])): ?>
                <section class="dakhl-about-timeline-section">
                    <div class="dakhl-section-header">
                        <?php if (!empty($d['timeline_badge'])): ?>
                            <span class="dakhl-section-badge"><?php echo esc_html($d['timeline_badge']); ?></span>
                        <?php endif; ?>
                        <h2 class="dakhl-section-title"><?php echo esc_html($d['timeline_title']); ?></h2>
                        <?php if (!empty($d['timeline_desc'])): ?>
                            <p class="dakhl-section-subtitle"><?php echo nl2br(esc_html(Helper::fix_newlines($d['timeline_desc']))); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="dakhl-timeline-track">
                        <?php foreach ($d['timeline_items'] as $idx => $item): 
                            $t_icon = !empty($item['icon']) ? $item['icon'] : 'check';
                        ?>
                            <div class="dakhl-timeline-node <?php echo ($idx % 2 === 0) ? 'is-right' : 'is-left'; ?>">
                                <div class="dakhl-timeline-badge-year"><?php echo esc_html($item['year']); ?></div>
                                <div class="dakhl-timeline-bullet">
                                    <?php echo Helper::get_icon($t_icon); ?>
                                </div>
                                <div class="dakhl-timeline-card">
                                    <h4 class="dakhl-timeline-card-title"><?php echo esc_html($item['title']); ?></h4>
                                    <p class="dakhl-timeline-card-desc"><?php echo nl2br(esc_html(Helper::fix_newlines($item['desc']))); ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <!-- 5. TEAM MEMBERS -->
                <?php if ($d['enable_team'] === '1' && !empty($d['team_items'])): ?>
                <section class="dakhl-about-team-section">
                    <div class="dakhl-section-header">
                        <?php if (!empty($d['team_badge'])): ?>
                            <span class="dakhl-section-badge"><?php echo esc_html($d['team_badge']); ?></span>
                        <?php endif; ?>
                        <h2 class="dakhl-section-title"><?php echo esc_html($d['team_title']); ?></h2>
                        <?php if (!empty($d['team_desc'])): ?>
                            <p class="dakhl-section-subtitle"><?php echo nl2br(esc_html(Helper::fix_newlines($d['team_desc']))); ?></p>
                        <?php endif; ?>
                    </div>

                    <div class="dakhl-team-grid">
                        <?php foreach ($d['team_items'] as $member): ?>
                            <div class="dakhl-team-card">
                                <div class="dakhl-team-avatar-wrap">
                                    <?php if (!empty($member['image'])): ?>
                                        <img src="<?php echo esc_url($member['image']); ?>" alt="<?php echo esc_attr($member['name']); ?>" class="dakhl-team-avatar" loading="lazy">
                                    <?php else: ?>
                                        <div class="dakhl-team-avatar-placeholder">
                                            <?php echo Helper::get_icon('user'); ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="dakhl-team-info">
                                    <h4 class="dakhl-team-name"><?php echo esc_html($member['name']); ?></h4>
                                    <span class="dakhl-team-role"><?php echo esc_html($member['role']); ?></span>
                                    <?php if (!empty($member['bio'])): ?>
                                        <p class="dakhl-team-bio"><?php echo nl2br(esc_html(Helper::fix_newlines($member['bio']))); ?></p>
                                    <?php endif; ?>
                                    <?php if (!empty($member['link'])): ?>
                                        <a href="<?php echo esc_url($member['link']); ?>" target="_blank" rel="noopener noreferrer" class="dakhl-team-social-link" title="ارتباط">
                                            <?php echo Helper::get_icon('fi-sr-arrow-up-right'); ?>
                                            <span>صفحه ارتباطی</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
                <?php endif; ?>

                <!-- 6. CERTIFICATES & TRUST SYMBOLS -->
                <?php if ($d['enable_certs'] === '1'): ?>
                <section class="dakhl-about-certs-section">
                    <div class="dakhl-certs-box">
                        <div class="dakhl-certs-info">
                            <?php if (!empty($d['certs_badge'])): ?>
                                <span class="dakhl-section-badge"><?php echo esc_html($d['certs_badge']); ?></span>
                            <?php endif; ?>
                            <h3 class="dakhl-certs-title"><?php echo esc_html($d['certs_title']); ?></h3>
                            <?php if (!empty($d['certs_desc'])): ?>
                                <p class="dakhl-certs-desc"><?php echo nl2br(esc_html(Helper::fix_newlines($d['certs_desc']))); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="dakhl-certs-badges">
                            <?php if (!empty($d['certs_items'])): ?>
                                <?php foreach ($d['certs_items'] as $c_idx => $c_item): 
                                    $c_title = isset($c_item['title']) ? $c_item['title'] : '';
                                    $c_type  = isset($c_item['type']) ? $c_item['type'] : 'html';
                                    $c_html  = isset($c_item['html']) ? wp_unslash($c_item['html']) : '';
                                    $c_image = isset($c_item['image']) ? $c_item['image'] : '';
                                    $c_link  = isset($c_item['link']) ? $c_item['link'] : '';
                                ?>
                                <div class="dakhl-cert-symbol-card" title="<?php echo esc_attr($c_title); ?>">
                                    <?php if ($c_type === 'image' && !empty($c_image)): ?>
                                        <div class="dakhl-cert-symbol-inner">
                                            <?php if (!empty($c_link)): ?>
                                                <a href="<?php echo esc_url($c_link); ?>" target="_blank" rel="noopener noreferrer">
                                                    <img src="<?php echo esc_url($c_image); ?>" alt="<?php echo esc_attr($c_title); ?>" loading="lazy">
                                                </a>
                                            <?php else: ?>
                                                <img src="<?php echo esc_url($c_image); ?>" alt="<?php echo esc_attr($c_title); ?>" loading="lazy">
                                            <?php endif; ?>
                                        </div>
                                    <?php elseif (!empty($c_html)): 
                                        $clean_c_html = preg_replace('/<["\'\\\\]+([a-zA-Z])/i', '<$1', $c_html);
                                        $clean_c_html = preg_replace('/\balt="\s+/i', 'alt="" ', $clean_c_html);
                                        $clean_c_html = preg_replace('/="([^">]+)>/i', '="$1">', $clean_c_html);
                                    ?>
                                        <div class="dakhl-cert-html-wrapper">
                                            <?php echo $clean_c_html; ?>
                                        </div>
                                    <?php else: ?>
                                        <div class="dakhl-cert-symbol-placeholder">
                                            <span><?php echo esc_html(!empty($c_title) ? $c_title : 'نماد ' . ($c_idx + 1)); ?></span>
                                        </div>
                                    <?php endif; ?>

                                    <?php if (!empty($c_title)): ?>
                                        <span class="dakhl-cert-symbol-title"><?php echo esc_html($c_title); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>

                            <?php if (!empty($d['certs_custom_html'])): ?>
                                <div class="dakhl-certs-extra-html" style="width: 100%; display: flex; justify-content: center; align-items: center; gap: 12px; margin-top: 10px;">
                                    <?php echo $d['certs_custom_html']; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
                <?php endif; ?>

                <!-- 7. CALL TO ACTION (CTA) BANNER -->
                <?php if ($d['enable_cta'] === '1'): ?>
                <section class="dakhl-about-cta-section">
                    <div class="dakhl-about-cta-card">
                        <div class="dakhl-about-cta-content">
                            <h2 class="dakhl-about-cta-title"><?php echo esc_html($d['cta_title']); ?></h2>
                            <?php if (!empty($d['cta_desc'])): ?>
                                <p class="dakhl-about-cta-desc"><?php echo nl2br(esc_html(Helper::fix_newlines($d['cta_desc']))); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="dakhl-about-cta-buttons">
                            <?php if (!empty($d['cta_btn_text']) && !empty($d['cta_btn_url'])): ?>
                                <a href="<?php echo esc_url($d['cta_btn_url']); ?>" class="dakhl-about-btn-primary">
                                    <span><?php echo esc_html($d['cta_btn_text']); ?></span>
                                    <?php echo Helper::get_icon('fi-sr-angle-left'); ?>
                                </a>
                            <?php endif; ?>

                            <?php if (!empty($d['cta_btn2_text']) && !empty($d['cta_btn2_url'])): ?>
                                <a href="<?php echo esc_url($d['cta_btn2_url']); ?>" class="dakhl-about-btn-secondary">
                                    <span><?php echo esc_html($d['cta_btn2_text']); ?></span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </section>
                <?php endif; ?>

            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Render Shortcode Handler
     */
    public static function render_shortcode($atts = []) {
        self::enqueue_assets(true);
        $output = '';
        if (did_action('wp_head') && !wp_style_is('dakhl-about-page', 'done')) {
            $css_path = get_template_directory() . '/assets/css/page-about.min.css';
            $css_ver  = file_exists($css_path) ? filemtime($css_path) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');
            $css_url  = get_template_directory_uri() . '/assets/css/page-about.min.css?ver=' . $css_ver;
            $output  .= '<link rel="stylesheet" id="dakhl-about-page-fallback-css" href="' . esc_url($css_url) . '" type="text/css" media="all" />' . "\n";
        }
        $output .= self::render_about_page();
        return $output;
    }
}
