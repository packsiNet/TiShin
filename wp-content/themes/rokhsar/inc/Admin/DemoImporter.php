<?php
namespace Dakhl\Admin;

use Dakhl\Core\Helper;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dedicated Multi-Step Demo Importer for Dakhl Theme
 * Features capsule design, soft gradients, no emojis/icons, and robust chunked AJAX processing
 */
class DemoImporter {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_menu_page']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);

        // Multi-Step AJAX Handlers
        add_action('wp_ajax_dakhl_demo_step_init', [$this, 'ajax_step_init']);
        add_action('wp_ajax_dakhl_demo_step_options', [$this, 'ajax_step_options']);
        add_action('wp_ajax_dakhl_demo_step_posts', [$this, 'ajax_step_posts']);
        add_action('wp_ajax_dakhl_demo_step_media', [$this, 'ajax_step_media']);
        add_action('wp_ajax_dakhl_demo_step_finalize', [$this, 'ajax_step_finalize']);
        add_action('wp_ajax_dakhl_demo_refresh_catalog', [$this, 'ajax_refresh_catalog']);
        add_action('wp_ajax_dakhl_demo_sync_images', [$this, 'ajax_sync_images']);
    }

    /**
     * Register Submenu Page
     */
    public function add_menu_page() {
        add_submenu_page(
            'dakhl-settings',
            __('درون‌ریز دموها', 'dakhl'),
            __('درون‌ریز دموها', 'dakhl'),
            'manage_options',
            'dakhl-demos',
            [$this, 'render_page']
        );
    }

    /**
     * Enqueue CSS & JS for Demo Importer page
     */
    public function enqueue_assets($hook) {
        if (strpos($hook, 'dakhl-demos') === false) {
            return;
        }

        wp_enqueue_media();

        $css_ver = file_exists(get_template_directory() . '/assets/css/demo-importer.css')
            ? filemtime(get_template_directory() . '/assets/css/demo-importer.css')
            : '1.0.0';

        wp_enqueue_style(
            'dakhl-demo-importer',
            get_template_directory_uri() . '/assets/css/demo-importer.css',
            [],
            $css_ver
        );

        $js_ver = file_exists(get_template_directory() . '/assets/js/demo-importer.js')
            ? filemtime(get_template_directory() . '/assets/js/demo-importer.js')
            : '1.0.0';

        wp_enqueue_script(
            'dakhl-demo-importer',
            get_template_directory_uri() . '/assets/js/demo-importer.js',
            ['jquery'],
            $js_ver,
            true
        );

        wp_localize_script('dakhl-demo-importer', 'dakhl_demo_params', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('dakhl_demo_importer_nonce'),
            'text_step_init'     => __('دریافت فایل‌ها از سرور ابری و ثبت ویژگی‌ها', 'dakhl'),
            'text_step_options'  => __('اعمال تنظیمات، رنگ‌بندی و چیدمان قالب', 'dakhl'),
            'text_step_posts'    => __('درون‌ریزی محتوا، محصولات و برگه‌ها', 'dakhl'),
            'text_step_media'    => __('دریافت و اتصال تصاویر رسانه', 'dakhl'),
            'text_step_finalize' => __('تنظیم برگه نخست، فروشگاه و اتصال فهرست‌ها', 'dakhl'),
            'text_completed'     => __('نصب دمو با موفقیت کامل به پایان رسید', 'dakhl'),
            'text_confirm'       => __('آیا از استقرار خودکار این دمو اطمینان دارید؟ اطلاعات دمو مستقیماً از سرور دریافت و نصب خواهد شد.', 'dakhl'),
            'text_error'         => __('خطا در برقراری ارتباط با سرور. لطفاً مجدداً تلاش نمایید.', 'dakhl'),
        ]);
    }

    /**
     * Get Remote Demo Server Base URL
     */
    public static function get_remote_server_url() {
        return apply_filters('dakhl_demo_remote_server_base_url', 'https://dakhl-style.isseyed.ir/demos/');
    }

    /**
     * Get Remote Cloud Catalog JSON URL
     */
    public static function get_remote_catalog_url() {
        return trailingslashit(self::get_remote_server_url()) . 'demos.json';
    }

    /**
     * Get available predefined demos with Cloud Catalog synchronization and local fallback
     *
     * @param bool $force_refresh Whether to bypass transient cache
     * @return array
     */
    public static function get_available_demos($force_refresh = false) {
        $transient_key = 'dakhl_remote_demos_catalog';

        if (!$force_refresh) {
            $cached = get_transient($transient_key);
            if (!empty($cached) && is_array($cached)) {
                return $cached;
            }
        }

        $base_remote = trailingslashit(self::get_remote_server_url());

        $body = '';
        $local_catalog_candidates = [
            get_template_directory() . '/inc/demos/demos.json',
            get_template_directory() . '/demos.json',
            rtrim(ABSPATH, '/') . '/demos/demos.json',
            dirname(rtrim(ABSPATH, '/')) . '/demos/demos.json',
        ];
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $local_catalog_candidates[] = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . '/demos/demos.json';
            $local_catalog_candidates[] = dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/')) . '/demos/demos.json';
        }

        foreach ($local_catalog_candidates as $loc_cat) {
            if (file_exists($loc_cat) && is_file($loc_cat)) {
                $body = file_get_contents($loc_cat);
                break;
            }
        }

        // 1. Try to fetch remote cloud catalog if not read locally
        if (empty($body)) {
            $catalog_url = self::get_remote_catalog_url();
            $response = wp_remote_get($catalog_url, [
                'timeout'   => 15,
                'sslverify' => false,
                'headers'   => [
                    'Accept' => 'application/json',
                ],
            ]);

            if (!is_wp_error($response) && wp_remote_retrieve_response_code($response) === 200) {
                $body = wp_remote_retrieve_body($response);
            }
        }

        if (!empty($body)) {
            $data = json_decode($body, true);

            if (isset($data['demos']) && is_array($data['demos']) && !empty($data['demos'])) {
                $demos = [];
                foreach ($data['demos'] as $d) {
                    if (empty($d['slug'])) {
                        continue;
                    }
                    $slug = sanitize_key($d['slug']);

                    $xml_rel  = !empty($d['xml_file']) ? ltrim($d['xml_file'], '/') : $slug . '/content.xml';
                    $json_rel = !empty($d['json_file']) ? ltrim($d['json_file'], '/') : $slug . '/theme-options.json';

                    $remote_xml  = (strpos($xml_rel, 'http://') === 0 || strpos($xml_rel, 'https://') === 0) ? $xml_rel : $base_remote . $xml_rel;
                    $remote_json = (strpos($json_rel, 'http://') === 0 || strpos($json_rel, 'https://') === 0) ? $json_rel : $base_remote . $json_rel;

                    $xml_candidates = [
                        $remote_xml,
                        $base_remote . $slug . '/content.xml',
                        $base_remote . $slug . '/dakhl.WordPress.2026-10-31.xml',
                    ];
                    $json_candidates = [
                        $remote_json,
                        $base_remote . $slug . '/theme-options.json',
                        $base_remote . $slug . '/rokhsar-options-dakhl-2026-10-31.json',
                    ];

                    $preview_raw = !empty($d['preview_url']) ? $d['preview_url'] : 'https://dakhl-style.isseyed.ir/' . $slug . '/';
                    $preview_clean = str_replace('dakhl-style.isseyed.ir/demos/', 'dakhl-style.isseyed.ir/', $preview_raw);

                    $demos[$slug] = [
                        'slug'                   => $slug,
                        'title'                  => !empty($d['title']) ? sanitize_text_field($d['title']) : $slug,
                        'subtitle'               => !empty($d['subtitle']) ? sanitize_text_field($d['subtitle']) : '',
                        'category'               => !empty($d['category']) ? sanitize_text_field($d['category']) : 'فروشگاهی',
                        'color'                  => !empty($d['color']) ? sanitize_hex_color($d['color']) : '#0f172a',
                        'badge'                  => !empty($d['badge']) ? sanitize_text_field($d['badge']) : 'آماده استقرار',
                        'preview_url'            => esc_url_raw($preview_clean),
                        'remote_xml'             => $remote_xml,
                        'remote_json'            => $remote_json,
                        'remote_xml_candidates'  => array_unique($xml_candidates),
                        'remote_json_candidates' => array_unique($json_candidates),
                        'local_xml'              => get_template_directory() . '/inc/demos/' . $slug . '/content.xml',
                        'local_json'             => get_template_directory() . '/inc/demos/' . $slug . '/theme-options.json',
                    ];
                }

                if (!empty($demos)) {
                    set_transient($transient_key, $demos, 12 * HOUR_IN_SECONDS);
                    return $demos;
                }
            }
        }

        // 2. Fallback to built-in default demos if cloud catalog is offline or unreachable
        $fallback = self::get_default_fallback_demos($base_remote);
        set_transient($transient_key, $fallback, 1 * HOUR_IN_SECONDS);
        return $fallback;
    }

    /**
     * Default Fallback Demos when cloud server catalog is unreachable
     */
    private static function get_default_fallback_demos($base_remote) {
        $local_file = get_template_directory() . '/inc/demos/demos.json';
        if (!file_exists($local_file)) {
            $local_file = get_template_directory() . '/demos.json';
        }
        if (file_exists($local_file) && is_readable($local_file)) {
            $data = json_decode(file_get_contents($local_file), true);
            if (isset($data['demos']) && is_array($data['demos']) && !empty($data['demos'])) {
                $demos = [];
                foreach ($data['demos'] as $d) {
                    if (empty($d['slug'])) {
                        continue;
                    }
                    $slug = sanitize_key($d['slug']);
                    $xml_rel  = !empty($d['xml_file']) ? ltrim($d['xml_file'], '/') : $slug . '/content.xml';
                    $json_rel = !empty($d['json_file']) ? ltrim($d['json_file'], '/') : $slug . '/theme-options.json';

                    $remote_xml  = (strpos($xml_rel, 'http://') === 0 || strpos($xml_rel, 'https://') === 0) ? $xml_rel : $base_remote . $xml_rel;
                    $remote_json = (strpos($json_rel, 'http://') === 0 || strpos($json_rel, 'https://') === 0) ? $json_rel : $base_remote . $json_rel;

                    $preview_raw = !empty($d['preview_url']) ? $d['preview_url'] : 'https://dakhl-style.isseyed.ir/' . $slug . '/';
                    $preview_clean = str_replace('dakhl-style.isseyed.ir/demos/', 'dakhl-style.isseyed.ir/', $preview_raw);

                    $demos[$slug] = [
                        'slug'                   => $slug,
                        'title'                  => !empty($d['title']) ? sanitize_text_field($d['title']) : $slug,
                        'subtitle'               => !empty($d['subtitle']) ? sanitize_text_field($d['subtitle']) : '',
                        'category'               => !empty($d['category']) ? sanitize_text_field($d['category']) : 'فروشگاهی',
                        'color'                  => !empty($d['color']) ? sanitize_hex_color($d['color']) : '#0f172a',
                        'badge'                  => !empty($d['badge']) ? sanitize_text_field($d['badge']) : 'آماده استقرار',
                        'preview_url'            => esc_url_raw($preview_clean),
                        'remote_xml'             => $remote_xml,
                        'remote_json'            => $remote_json,
                        'remote_xml_candidates'  => [$remote_xml, $base_remote . $slug . '/content.xml'],
                        'remote_json_candidates' => [$remote_json, $base_remote . $slug . '/theme-options.json'],
                        'local_xml'              => get_template_directory() . '/inc/demos/' . $slug . '/content.xml',
                        'local_json'             => get_template_directory() . '/inc/demos/' . $slug . '/theme-options.json',
                    ];
                }
                if (!empty($demos)) {
                    return $demos;
                }
            }
        }

        // Hardcoded minimal 30-demo array in case files are missing
        $list = [
            'mobile-accessories' => ['دموی لوازم جانبی موبایل', 'فروش انواع قاب، گلس، شارژر، پاوربانک و هولدر', 'کالای دیجیتال و گجت‌ها', '#0284c7', 'پرفروش‌ترین'],
            'smart-wearables'    => ['دموی گجت‌های پوشیدنی و هوشمند', 'ساعت‌های هوشمند اقتصادی و طرح اپل‌واچ، ایرپاد و هندزفری', 'کالای دیجیتال و گجت‌ها', '#2563eb', 'ترند بازار'],
            'phones'             => ['دموی گوشی‌های موبایل اقتصادی', 'گوشی‌های پرفروش شیائومی و سامسونگ به همراه شرایط اقساطی', 'کالای دیجیتال و گجت‌ها', '#0ea5e9', 'منتخب بازار'],
            'gaming'             => ['دموی تجهیزات گیمینگ و استریم', 'کنسول بازی، کیبورد مکانیکال، هدست، صندلی گیمینگ', 'کالای دیجیتال و گجت‌ها', '#7c3aed', 'ویژه گیمرها'],
            'computer-office'    => ['دموی لوازم کامپیوتر و دورکاری', 'هارد اکسترنال، فلش مموری، وبکم، مودم و کول‌پد لپ‌تاپ', 'کالای دیجیتال و گجت‌ها', '#475569', 'اداری و خانگی'],
            'content-creation'   => ['دموی تجهیزات تولید محتوا', 'میکروفون‌های یقه‌ای بی‌سیم، رینگ‌لایت، سه‌پایه و گیمبال بلاگری', 'کالای دیجیتال و گجت‌ها', '#e11d48', 'ترند بلاگری'],
            'skincare'           => ['دموی مراقبت از پوست و روتین', 'انواع ضدآفتاب، سرم‌های پوستی، آبرسان و تونر تخصصی', 'زیبایی، آرایشی و سلامت', '#ec4899', 'پرطرفدار'],
            'cosmetics'          => ['دموی لوازم آرایشی ترند و سبک', 'تینت لب، رژگونه مایع، کانسیلر و محصولات ارگانیک', 'زیبایی، آرایشی و سلامت', '#f43f5e', 'آرایشی ترند'],
            'perfume'            => ['دموی عطر، ادکلن و بادی‌اسپلش', 'عطرهای شرکتی، دکانت‌های مینیاتوری و بادی‌اسپلش‌های اقتصادی', 'زیبایی، آرایشی و سلامت', '#d97706', 'لوکس و ماندگار'],
            'haircare'           => ['دموی تخصصی مراقبت از مو', 'شامپو بدون سولفات، ماسک مو، روغن آرگان و رزماری', 'زیبایی، آرایشی و سلامت', '#059669', 'مراقبت تخصصی'],
            'supplements'        => ['دموی مکمل‌های غذایی و ورزشی', 'انواع ویتامین‌ها، کلاژن، پروتئین وی و مکمل‌های تقویت ایمنی', 'زیبایی، آرایشی و سلامت', '#10b981', 'سلامت‌محور'],
            'women-loungewear'   => ['دموی پوشاک راحتی و خانگی زنانه', 'انواع ست‌های کراپ و شلوارک، هودی، لباس خواب نخ‌پنبه', 'مد، پوشاک و اکسسوری', '#db2777', 'پرفروش بانوان'],
            'streetwear'         => ['دموی استایل خیابانی و تیشرت چاپی', 'تیشرت‌های لش، لانگ، دورس و هودی‌های گنگ با طرح‌های گرافیکی', 'مد، پوشاک و اکسسوری', '#1e293b', 'استایل جوانان'],
            'jewelry-accessories'=> ['دموی اکسسوری و زیورآلات استیل', 'گردنبند، گوشواره، دستبند کارتیر، پیرسینگ و انگشتر مینیمال', 'مد، پوشاک و اکسسوری', '#b45309', 'رنگ ثابت و ضد حساسیت'],
            'bags-shoes'         => ['دموی کیف و کفش روزمره و اسپرت', 'کوله پشتی دانشجویی، کراس‌بادی، کتونی‌های ورزشی ونس و نایک', 'مد، پوشاک و اکسسوری', '#475569', 'اسپرت و دانشگاهی'],
            'scarves-hats'       => ['دموی شال، روسری و کلاه', 'مینی اسکارف، شال‌های پاییزه و موهر، کلاه بافت و کپ تابستانی', 'مد، پوشاک و اکسسوری', '#ca8a04', 'ترند فصلی'],
            'socks'              => ['دموی جوراب‌های فانتزی و طرح‌دار', 'جوراب‌های ساق‌دار و مچی تا به تا با بسته‌بندی‌های کادویی پک چندتایی', 'مد، پوشاک و اکسسوری', '#8b5cf6', 'کادویی و اقتصادی'],
            'home-decor'         => ['دموی دکوراسیون مینیمال و شمع', 'شمع‌های دست‌ساز موم عسلی، گلدان بتنی و مجسمه‌های مدرن', 'خانه، آشپزخانه و دکوراسیون', '#78350f', 'دکوراتیو مینیمال'],
            'organizers'         => ['دموی ارگانایزرها و نظم‌دهنده‌ها', 'باکس‌های تقسیم کشو، کمد، جاکفشی و ارگانایزر یخچال', 'خانه، آشپزخانه و دکوراسیون', '#0891b2', 'نظم و آرامش'],
            'kitchen-appliances' => ['دموی لوازم برقی کوچک آشپزخانه', 'سرخ‌کن بدون روغن، خردکن، مخلوط‌کن و گوشت‌کوب برقی', 'خانه، آشپزخانه و دکوراسیون', '#ea580c', 'جهیزیه و کاربردی'],
            'mugs-ceramics'      => ['دموی ماگ، تراول‌ماگ و ظروف سرامیکی', 'تراول‌ماگ استیل، فنجان‌های دست‌ساز سرامیکی و فرنچ پرس', 'خانه، آشپزخانه و دکوراسیون', '#9333ea', 'مناسب هدیه'],
            'lighting-led'       => ['دموی تجهیزات نورپردازی و ریسه LED', 'ریسه‌های نئون فلکسی، لامپ‌های هوشمند RGB و آباژورهای مدرن', 'خانه، آشپزخانه و دکوراسیون', '#0284c7', 'نورپردازی مدرن'],
            'petshop'            => ['دموی پت‌شاپ آنلاین', 'غذای خشک سگ و گربه، خاک گربه، تشویقی، باکس حمل و اسکرچر', 'فرهنگ، سرگرمی و سبک زندگی', '#16a34a', 'ویژه حیوانات خانگی'],
            'stationery'         => ['دموی لوازم‌التحریر فانتزی و پلنر', 'دفتر برنامه‌ریزی، بولت ژورنال، خودکارهای رنگی و روان‌نویس', 'فرهنگ، سرگرمی و سبک زندگی', '#d946ef', 'تحصیلی و فانتزی'],
            'books-boardgames'   => ['دموی کتاب و بازی‌های فکری', 'رمان‌های پرفروش، بازی‌های دورهمی، کارتی و بردگیم‌های خانوادگی', 'فرهنگ، سرگرمی و سبک زندگی', '#3b82f6', 'سرگرمی خانوادگی'],
            'camping'            => ['دموی لوازم کمپینگ و طبیعت‌گردی', 'چادر مسافرتی، فلاسک، هدلایت، چاقوی چندکاره و صندلی تاشو', 'فرهنگ، سرگرمی و سبک زندگی', '#15803d', 'سفر و کمپینگ'],
            'home-fitness'       => ['دموی تجهیزات ورزشی خانگی', 'مت یوگا، کش پیلاتس، دمبل متغیر، طناب سرعتی و میل بارفیکس', 'فرهنگ، سرگرمی و سبک زندگی', '#dc2626', 'ورزش در خانه'],
            'car-accessories'    => ['دموی لوازم یدکی و جانبی خودرو', 'خوشبوکننده، جاموبایلی مگنتی، پمپ باد فندکی، جارو شارژی خودرو', 'خودرو، خوراکی و مصرفی', '#334155', 'تجهیزات خودرو'],
            'coffee-tea'         => ['دموی فروشگاه تخصصی قهوه و دمنوش', 'دانه‌های قهوه تازه برشته، چای ماسالا، موکاپات و اکسسوری بار سرد', 'خودرو، خوراکی و مصرفی', '#713f12', 'کافه‌منزل'],
            'organic-food'       => ['دموی محصولات ارگانیک و محلی', 'عسل طبیعی، روغن زیتون فرابکر، کره مغزیجات و ترشی‌های خانگی', 'خودرو، خوراکی و مصرفی', '#4d7c0f', 'سالم و طبیعی'],
        ];

        $demos = [];
        foreach ($list as $slug => $item) {
            $demos[$slug] = [
                'slug'                   => $slug,
                'title'                  => $item[0],
                'subtitle'               => $item[1],
                'category'               => $item[2],
                'color'                  => $item[3],
                'badge'                  => $item[4],
                'preview_url'            => 'https://dakhl-style.isseyed.ir/' . $slug . '/',
                'remote_xml'             => $base_remote . $slug . '/content.xml',
                'remote_json'            => $base_remote . $slug . '/theme-options.json',
                'remote_xml_candidates'  => [$base_remote . $slug . '/content.xml'],
                'remote_json_candidates' => [$base_remote . $slug . '/theme-options.json'],
                'local_xml'              => get_template_directory() . '/inc/demos/' . $slug . '/content.xml',
                'local_json'             => get_template_directory() . '/inc/demos/' . $slug . '/theme-options.json',
            ];
        }
        return $demos;
    }

    /**
     * AJAX handler to refresh the cloud demos catalog
     */
    public function ajax_refresh_catalog() {
        check_ajax_referer('dakhl_demo_importer_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        delete_transient('dakhl_remote_demos_catalog');
        $demos = self::get_available_demos(true);

        wp_send_json_success([
            'message' => __('فهرست دموها با موفقیت از مخزن ابری بروزرسانی شد.', 'dakhl'),
            'count'   => count($demos),
        ]);
    }

    /**
     * AJAX handler to sync and attach selected media library images to seeded products
     */
    public function ajax_sync_images() {
        check_ajax_referer('dakhl_demo_importer_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        $explicit_ids_raw = isset($_POST['selected_media_ids']) ? sanitize_text_field($_POST['selected_media_ids']) : '';
        $explicit_ids = [];
        if (!empty($explicit_ids_raw)) {
            $parts = explode(',', $explicit_ids_raw);
            foreach ($parts as $p) {
                $val = (int)trim($p);
                if ($val > 0) {
                    $explicit_ids[] = $val;
                }
            }
        }

        if (class_exists('\Dakhl\Admin\DevDemoSeeder')) {
            $res = \Dakhl\Admin\DevDemoSeeder::sync_media_images_to_products('demo-digital', $explicit_ids);
            if (!empty($res['count'])) {
                wp_send_json_success([
                    'message'        => sprintf(__('تعداد %d تصویر از رسانه به %d محصول و %d دسته‌بندی متصل گردید.', 'dakhl'), $res['count'], $res['products'], $res['categories'] ?? 0),
                    'images_count'   => $res['count'],
                    'products_count' => $res['products'],
                ]);
            } else {
                wp_send_json_error([
                    'message' => __('هیچ تصویری در رسانه وردپرس انتخاب یا یافت نشد.', 'dakhl'),
                ]);
            }
        } else {
            wp_send_json_error(['message' => __('ماژول همگام‌ساز در دسترس نیست.', 'dakhl')]);
        }
    }

    /**
     * Render Demo Importer Admin Interface
     */
    public function render_page() {
        if (!current_user_can('manage_options')) {
            wp_die(__('شما اجازه دسترسی به این بخش را ندارید.', 'dakhl'));
        }

        $demos = self::get_available_demos();
        ?>
        <div class="dakhl-importer-wrap">

            <!-- Capsule Header Section -->
            <div class="dakhl-importer-hero">
                <div class="dakhl-importer-tag">مرکز درون‌ریز خودکار ابری</div>
                <h1 class="dakhl-importer-title">دموهای آماده قالب رخسار</h1>
                <p class="dakhl-importer-desc">تمامی دموها به صورت خودکار و مستقیم از مخزن ابری قالب دریافت شده و بدون نیاز به دانلود یا آپلود دستی فایل، روی سایت شما مستقر می‌گردند.</p>
                
                <div class="dakhl-importer-status-row">
                    <span class="dakhl-status-pill">دریافت خودکار از سرور ابری</span>
                    <span class="dakhl-status-pill">پردازش مرحله‌ای سازگار با هاست اشتراکی</span>
                    <span class="dakhl-status-pill">ثبت خودکار ویژگی‌های ووکامرس</span>
                    <button type="button" id="dakhl-btn-refresh-catalog" class="dakhl-btn-refresh-catalog" title="همگام‌سازی و دریافت دموهای تازه از سرور اصلی">
                        بروزرسانی فهرست دموها
                    </button>
                </div>
            </div>

            <!-- Media Library Picker & Product Image Sync Capsule -->
            <div class="dakhl-media-sync-panel" style="background: #ffffff; border: 1.5px solid #e2e8f0; border-radius: 20px; padding: 24px 28px; margin-bottom: 24px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04);">
                <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; flex-wrap: wrap; margin-bottom: 16px;">
                    <div style="max-width: 640px;">
                        <span style="display: inline-block; background: #e0f2fe; color: #0369a1; font-size: 11.5px; font-weight: 800; padding: 3px 12px; border-radius: 100px; margin-bottom: 8px;">اتصال هوشمند تصاویر رسانه</span>
                        <h3 style="font-size: 16px; font-weight: 800; color: #0f172a; margin: 0 0 6px 0;">مدیریت و اتصال تصاویر رسانه به محصولات دمو</h3>
                        <p style="font-size: 13px; color: #64748b; line-height: 1.8; margin: 0;">
                            تصاویر دلخواه خود را مستقیماً از کتابخانه رسانه وردپرس انتخاب نمایید. این تصاویر به عنوان تصویر شاخص، گالری ۴ تصویری و تصاویر متغیر محصولات دمو تنظیم خواهند شد.
                        </p>
                    </div>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <button type="button" id="dakhl-open-media-picker" class="dakhl-btn-media-picker" style="background: linear-gradient(135deg, #0284c7, #0369a1); color: #ffffff; border: none; padding: 11px 22px; border-radius: 12px; font-size: 13px; font-weight: 800; cursor: pointer; box-shadow: 0 4px 14px rgba(2, 132, 199, 0.2); transition: all 0.2s;">
                            انتخاب تصاویر از رسانه وردپرس
                        </button>
                        <button type="button" id="dakhl-sync-media-btn" class="dakhl-btn-sync-media" style="background: #ffffff; border: 1.5px solid #0284c7; color: #0284c7; padding: 11px 22px; border-radius: 12px; font-size: 13px; font-weight: 800; cursor: pointer; transition: all 0.2s;">
                            بروزرسانی و اتصال تصاویر رسانه به محصولات
                        </button>
                    </div>
                </div>

                <input type="hidden" id="dakhl-selected-media-ids" value="">

                <!-- Preview Grid for Selected Images -->
                <div id="dakhl-media-preview-box" style="display: none; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 14px; padding: 16px;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                        <span style="font-size: 12px; font-weight: 800; color: #334155;">
                            تصاویر انتخاب‌شده رسانه (<span id="dakhl-media-preview-count">۰</span> تصویر)
                        </span>
                        <button type="button" id="dakhl-clear-selected-media" style="background: none; border: none; color: #ef4444; font-size: 11.5px; font-weight: 700; cursor: pointer;">
                            پاکسازی انتخاب‌ها
                        </button>
                    </div>
                    <div id="dakhl-media-thumbnails-grid" style="display: flex; gap: 10px; overflow-x: auto; padding-bottom: 8px;"></div>
                </div>
            </div>

            <!-- Filter Bar: Search and Category Tabs -->
            <div class="dakhl-importer-filter-bar">
                <div class="dakhl-importer-tabs">
                    <button type="button" class="dakhl-tab-btn active" data-category="all">همه دموها (<?php echo count($demos); ?>)</button>
                    <button type="button" class="dakhl-tab-btn" data-category="کالای دیجیتال و گجت‌ها">کالای دیجیتال و گجت‌ها</button>
                    <button type="button" class="dakhl-tab-btn" data-category="زیبایی، آرایشی و سلامت">زیبایی و سلامت</button>
                    <button type="button" class="dakhl-tab-btn" data-category="مد، پوشاک و اکسسوری">مد و پوشاک</button>
                    <button type="button" class="dakhl-tab-btn" data-category="خانه، آشپزخانه و دکوراسیون">خانه و آشپزخانه</button>
                    <button type="button" class="dakhl-tab-btn" data-category="فرهنگ، سرگرمی و سبک زندگی">سرگرمی و سبک زندگی</button>
                    <button type="button" class="dakhl-tab-btn" data-category="خودرو، خوراکی و مصرفی">خودرو و خوراکی</button>
                </div>
                <div class="dakhl-importer-search-wrap">
                    <input type="text" id="dakhl-demo-search-input" class="dakhl-importer-search-input" placeholder="جستجوی سریع دمو بر اساس نام، دسته یا موضوع..." autocomplete="off">
                </div>
            </div>

            <!-- Demos Grid -->
            <div class="dakhl-importer-grid">
                <?php foreach ($demos as $slug => $demo): ?>
                    <div class="dakhl-demo-card" data-category="<?php echo esc_attr($demo['category']); ?>" data-title="<?php echo esc_attr($demo['title'] . ' ' . $demo['subtitle'] . ' ' . $slug); ?>">
                        <div class="dakhl-demo-card-head">
                            <span class="dakhl-demo-category"><?php echo esc_html($demo['category']); ?></span>
                            <span class="dakhl-demo-badge" style="<?php echo !empty($demo['color']) ? 'border-color: ' . esc_attr($demo['color']) . '33; color: ' . esc_attr($demo['color']) . ';' : ''; ?>"><?php echo esc_html($demo['badge']); ?></span>
                        </div>
                        <div class="dakhl-demo-card-body">
                            <h3 class="dakhl-demo-title"><?php echo esc_html($demo['title']); ?></h3>
                            <p class="dakhl-demo-subtitle"><?php echo esc_html($demo['subtitle']); ?></p>
                        </div>
                        <div class="dakhl-demo-card-foot">
                            <div class="dakhl-card-actions">
                                <a href="<?php echo esc_url($demo['preview_url']); ?>" target="_blank" class="dakhl-btn-preview-demo">
                                    مشاهده پیش‌نمایش
                                </a>
                                <button type="button" class="dakhl-btn-install-demo" data-demo-slug="<?php echo esc_attr($slug); ?>" data-demo-title="<?php echo esc_attr($demo['title']); ?>" data-demo-category="<?php echo esc_attr($demo['category']); ?>">
                                    نصب خودکار دمو
                                </button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div id="dakhl-no-demos-found" class="dakhl-no-demos-found" style="display: none;">
                دمویی با این مشخصات یافت نشد.
            </div>

            <!-- Demo Import Configuration & Selection Modal -->
            <div class="dakhl-importer-modal-overlay" id="dakhl-demo-config-modal" style="display: none;">
                <div class="dakhl-config-modal-box">
                    <div class="dakhl-config-modal-header">
                        <div class="dakhl-config-pill-row">
                            <span class="dakhl-config-badge" id="dakhl-config-demo-category">فروشگاهی</span>
                            <span class="dakhl-config-badge dakhl-config-badge-accent">استقرار گزینشی دمو</span>
                        </div>
                        <h2 class="dakhl-config-title" id="dakhl-config-demo-title">پیکربندی استقرار دمو</h2>
                        <p class="dakhl-config-subtitle">بخش‌های مورد نیاز خود را جهت درون‌ریزی روی سایت مشخص کنید یا همه موارد را به صورت یکجا نصب نمایید.</p>
                    </div>

                    <!-- Notice Capsule Regarding Banners and Images -->
                    <div class="dakhl-notice-capsule">
                        <div class="dakhl-notice-icon-box">
                            <span class="dakhl-notice-bullet"></span>
                        </div>
                        <div class="dakhl-notice-content">
                            <h4 class="dakhl-notice-heading">نکته در خصوص تصاویر محصولات و بنرهای نمایشی:</h4>
                            <p class="dakhl-notice-text">
                                دموهای قالب رخسار با استایل‌های چشم‌نواز، تایپوگرافی اختصاصی، پالت‌های رنگی و ویجت‌های المنتور مستقر می‌گردند. اما به دلیل رعایت حقوق ناشرین و حفظ سبکی بسته، <strong>تصاویر اختصاصی کالاها و بنرهای تبلیغاتی ژورنالی در پکیج درون‌ریزی وجود ندارند</strong>. شما می‌توانید با استفاده از بخش «اتصال هوشمند تصاویر رسانه» در بالای همین صفحه، تصاویر دلخواه خود را در چند ثانیه به محصولات متصل فرمایید.
                            </p>
                        </div>
                    </div>

                    <!-- Toolbar Actions -->
                    <div class="dakhl-config-toolbar">
                        <span class="dakhl-config-toolbar-title">بخش‌های مورد نظر جهت درون‌ریزی:</span>
                        <div class="dakhl-config-toolbar-actions">
                            <button type="button" class="dakhl-btn-config-action" id="dakhl-btn-select-all">انتخاب همه</button>
                            <button type="button" class="dakhl-btn-config-action" id="dakhl-btn-deselect-all">لغو همه</button>
                        </div>
                    </div>

                    <!-- Granular Components Checklist Grid -->
                    <div class="dakhl-config-grid">
                        <!-- 1. Colors -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="colors" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>رنگ‌بندی و پالت‌های المنتور</span>
                                    <span class="dakhl-config-mini-badge">پالت اختصاصی</span>
                                </div>
                                <div class="dakhl-config-card-desc">کدهای رنگی هدر، فوتر، دکمه‌ها و پالت‌های سراسری کیت المنتور</div>
                            </div>
                        </label>

                        <!-- 2. Options -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="options" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>تنظیمات و پیکربندی قالب</span>
                                    <span class="dakhl-config-mini-badge">تنظیمات رخسار</span>
                                </div>
                                <div class="dakhl-config-card-desc">تایپوگرافی، ساختار سربرگ، پابرگ، نوار کناری و تنظیمات پوسته</div>
                            </div>
                        </label>

                        <!-- 3. Homepage -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="homepage" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>چیدمان برگه صفحه اصلی</span>
                                    <span class="dakhl-config-mini-badge">طراحی المنتور</span>
                                </div>
                                <div class="dakhl-config-card-desc">ترتیب اختصاصی سکشن‌ها، اسلایدرها و ویجت‌های برگه نخست دمو</div>
                            </div>
                        </label>

                        <!-- 4. Categories -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="categories" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>ساختار دسته‌بندی کالاها</span>
                                    <span class="dakhl-config-mini-badge">۳ سطحی ووکامرس</span>
                                </div>
                                <div class="dakhl-config-card-desc">درخت دسته‌بندی‌های مادر، فرعی و نهایی هماهنگ با موضوع دمو</div>
                            </div>
                        </label>

                        <!-- 5. Brands & Swatches -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="brands" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>برندها و ویژگی‌های کالاها</span>
                                    <span class="dakhl-config-mini-badge">سواچ و مشخصات</span>
                                </div>
                                <div class="dakhl-config-card-desc">برندهای تجاری شاخص، رنگ‌ها، گارانتی و ویژگی‌های فنی فیلترساز</div>
                            </div>
                        </label>

                        <!-- 6. Products -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="products" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>محصولات نمونه فروشگاه</span>
                                    <span class="dakhl-config-mini-badge">۳۰ محصول نمونه</span>
                                </div>
                                <div class="dakhl-config-card-desc">محصولات کامل همراه با قیمت، ویژگی‌ها و تخفیف پلکانی ۳ مرحله‌ای</div>
                            </div>
                        </label>

                        <!-- 7. Articles -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="articles" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>مقالات و اخبار وبلاگ</span>
                                    <span class="dakhl-config-mini-badge">راهنمای خرید</span>
                                </div>
                                <div class="dakhl-config-card-desc">پست‌های بلاگ آموزشی، بررسی تخصصی و مقالات متناسب با دمو</div>
                            </div>
                        </label>

                        <!-- 8. Reviews -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="reviews" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>دیدگاه‌ها و نظرات خریداران</span>
                                    <span class="dakhl-config-mini-badge">امتیاز و بررسی</span>
                                </div>
                                <div class="dakhl-config-card-desc">دیدگاه‌های کاربران، امتیازدهی ستاره‌ای و سیستم رأی مفید بودن</div>
                            </div>
                        </label>

                        <!-- 9. Menu -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="menu" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>منوهای ناوبری و هدر</span>
                                    <span class="dakhl-config-mini-badge">مگامنو و فوتر</span>
                                </div>
                                <div class="dakhl-config-card-desc">ساختار فهرست اصلی سربرگ، دسته‌بندی مگامنو و پیوندهای فوتر</div>
                            </div>
                        </label>

                        <!-- 10. Widgets -->
                        <label class="dakhl-config-card">
                            <input type="checkbox" name="dakhl_parts[]" value="widgets" class="dakhl-config-checkbox" checked>
                            <span class="dakhl-checkbox-custom"></span>
                            <div class="dakhl-config-card-info">
                                <div class="dakhl-config-card-title">
                                    <span>ابزارک‌ها و فیلترهای فروشگاه</span>
                                    <span class="dakhl-config-mini-badge">سایدبار فروشگاه</span>
                                </div>
                                <div class="dakhl-config-card-desc">فیلترهای قیمت، برندها، وضعیت موجودی و ابزارک‌های ستون کناری</div>
                            </div>
                        </label>
                    </div>

                    <div id="dakhl-config-error" class="dakhl-config-error" style="display: none;">
                        لطفاً حداقل یک بخش را جهت درون‌ریزی انتخاب فرمایید.
                    </div>

                    <!-- Footer Buttons -->
                    <div class="dakhl-config-modal-footer">
                        <button type="button" class="dakhl-btn-cancel-config" id="dakhl-btn-cancel-config">
                            انصراف
                        </button>
                        <button type="button" class="dakhl-btn-confirm-import" id="dakhl-btn-confirm-import">
                            شروع درون‌ریزی بخش‌های انتخابی
                        </button>
                    </div>
                </div>
            </div>

            <!-- Progress Modal -->
            <div class="dakhl-importer-modal-overlay" id="dakhl-importer-modal">
                <div class="dakhl-importer-modal-box">
                    <div class="dakhl-modal-pill-tag" id="dakhl-modal-demo-tag">در حال استقرار دمو</div>
                    <h2 class="dakhl-modal-heading" id="dakhl-modal-title">در حال آماده‌سازی دمو</h2>
                    <p class="dakhl-modal-subheading" id="dakhl-modal-desc">لطفاً تا پایان پردازش کامل شکیبا باشید و پنجره مرورگر را نبندید.</p>

                    <!-- Progress Indicator -->
                    <div class="dakhl-progress-wrap">
                        <div class="dakhl-progress-bar">
                            <div class="dakhl-progress-fill" id="dakhl-progress-fill"></div>
                        </div>
                        <div class="dakhl-progress-meta">
                            <span class="dakhl-progress-stage" id="dakhl-progress-stage">در حال شروع فرآیند</span>
                            <span class="dakhl-progress-percent" id="dakhl-progress-percent">۰٪</span>
                        </div>
                    </div>

                    <!-- Steps List -->
                    <div class="dakhl-steps-list">
                        <div class="dakhl-step-item" id="step-badge-init">
                            <span class="dakhl-step-dot"></span>
                            <span class="dakhl-step-text">دریافت فایل‌ها از سرور و ثبت ویژگی‌ها</span>
                        </div>
                        <div class="dakhl-step-item" id="step-badge-options">
                            <span class="dakhl-step-dot"></span>
                            <span class="dakhl-step-text">پیکربندی استایل‌ها و تنظیمات قالب</span>
                        </div>
                        <div class="dakhl-step-item" id="step-badge-posts">
                            <span class="dakhl-step-dot"></span>
                            <span class="dakhl-step-text">درج صفحات، منوها و محصولات</span>
                        </div>
                        <div class="dakhl-step-item" id="step-badge-media">
                            <span class="dakhl-step-dot"></span>
                            <span class="dakhl-step-text">اتصال و دانلود بهینه تصاویر</span>
                        </div>
                        <div class="dakhl-step-item" id="step-badge-finalize">
                            <span class="dakhl-step-dot"></span>
                            <span class="dakhl-step-text">تنظیمات نهایی، برگه نخست و پاکسازی کش</span>
                        </div>
                    </div>

                    <div class="dakhl-modal-foot" id="dakhl-modal-foot" style="display: none;">
                        <a href="<?php echo esc_url(home_url('/')); ?>" target="_blank" class="dakhl-btn-complete-link">
                            مشاهده فروشگاه پس از استقرار
                        </a>
                        <button type="button" class="dakhl-btn-close-modal" id="dakhl-btn-close-modal">
                            بستن پنجره
                        </button>
                    </div>
                </div>
            </div>

        </div>
        <?php
    }

    /**
     * Download a remote demo file to local path with failover streaming and candidate fallback
     *
     * @param string|array $urls Remote file URL or array of candidate URLs
     * @param string $destination Local destination path
     * @return true|\WP_Error
     */
    private function download_remote_file($urls, $destination) {
        if (!is_array($urls)) {
            $urls = [$urls];
        }

        require_once ABSPATH . 'wp-admin/includes/file.php';

        $temp_dir = dirname($destination);
        if (!file_exists($temp_dir)) {
            wp_mkdir_p($temp_dir);
        }

        $ext = pathinfo($destination, PATHINFO_EXTENSION);

        // 1. Local filesystem check (if running on the same server, skip HTTP completely)
        foreach ($urls as $url) {
            $parsed_path = parse_url($url, PHP_URL_PATH);
            if (!empty($parsed_path)) {
                $possible_local_paths = [
                    rtrim(ABSPATH, '/') . $parsed_path,
                    dirname(rtrim(ABSPATH, '/')) . $parsed_path,
                    rtrim(ABSPATH, '/') . '/demos/' . basename(dirname($parsed_path)) . '/' . basename($parsed_path),
                ];

                if (!empty($_SERVER['DOCUMENT_ROOT'])) {
                    $possible_local_paths[] = rtrim($_SERVER['DOCUMENT_ROOT'], '/') . $parsed_path;
                    $possible_local_paths[] = dirname(rtrim($_SERVER['DOCUMENT_ROOT'], '/')) . $parsed_path;
                }

                foreach ($possible_local_paths as $local_file) {
                    if (file_exists($local_file) && is_file($local_file) && filesize($local_file) > 0) {
                        if (file_exists($destination)) {
                            @unlink($destination);
                        }
                        if (copy($local_file, $destination)) {
                            return true;
                        }
                    }

                    // Check if folder exists and has matching extension (e.g. dated xml/json)
                    $dir = dirname($local_file);
                    if (is_dir($dir)) {
                        $matches = glob(trailingslashit($dir) . '*.' . $ext);
                        if (!empty($matches)) {
                            foreach ($matches as $matched_file) {
                                if (is_file($matched_file) && filesize($matched_file) > 0) {
                                    if (file_exists($destination)) {
                                        @unlink($destination);
                                    }
                                    if (copy($matched_file, $destination)) {
                                        return true;
                                    }
                                }
                            }
                        }
                    }
                }
            }
        }

        // 2. Fallback check: if the requested demo folder does not exist on disk, look in demos/style/
        $style_local_dir = rtrim(ABSPATH, '/') . '/demos/style/';
        if (is_dir($style_local_dir)) {
            $matches = glob($style_local_dir . '*.' . $ext);
            if (!empty($matches)) {
                foreach ($matches as $matched_file) {
                    if (is_file($matched_file) && filesize($matched_file) > 0) {
                        if (file_exists($destination)) {
                            @unlink($destination);
                        }
                        if (copy($matched_file, $destination)) {
                            return true;
                        }
                    }
                }
            }
        }

        $last_error = null;

        // 3. HTTP Download (for external clients)
        foreach ($urls as $url) {
            if (empty($url)) {
                continue;
            }

            $temp_file = download_url($url, 45);

            if (!is_wp_error($temp_file)) {
                if (file_exists($destination)) {
                    @unlink($destination);
                }
                $moved = copy($temp_file, $destination);
                @unlink($temp_file);

                if ($moved && file_exists($destination) && filesize($destination) > 0) {
                    return true;
                }
            }

            // 2. Fallback to wp_remote_get with sslverify false (for shared host environments)
            $response = wp_remote_get($url, [
                'timeout'   => 45,
                'sslverify' => false,
                'headers'   => [
                    'Accept-Encoding' => 'gzip, deflate',
                ],
            ]);

            if (is_wp_error($response)) {
                $last_error = $response;
                continue;
            }

            $status = wp_remote_retrieve_response_code($response);
            if ($status !== 200) {
                $last_error = new \WP_Error(
                    'http_status_error',
                    sprintf(__('ارتباط با سرور دمو با وضعیت %s مواجه شد.', 'dakhl'), $status)
                );
                continue;
            }

            $body = wp_remote_retrieve_body($response);
            if (empty($body)) {
                $last_error = new \WP_Error(
                    'empty_body',
                    __('محتوای فایل دریافت شده از سرور ابری خالی است.', 'dakhl')
                );
                continue;
            }

            $saved = file_put_contents($destination, $body);
            if ($saved !== false && filesize($destination) > 0) {
                return true;
            }
        }

        return $last_error ? $last_error : new \WP_Error('file_not_found', __('فایل دمو در سرور یافت نشد.', 'dakhl'));
    }

    // =========================================================================
    // MULTI-STEP AJAX HANDLERS
    // =========================================================================

    /**
     * Step 1: Initialize, Download Remote Files, Parse XML, and Pre-Register Attributes
     */
    public function ajax_step_init() {
        check_ajax_referer('dakhl_demo_importer_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        $demo_slug = isset($_POST['demo_slug']) ? sanitize_key($_POST['demo_slug']) : '';
        if (empty($demo_slug)) {
            wp_send_json_error(['message' => __('دموی مورد نظر انتخاب نشده است.', 'dakhl')]);
        }

        $demos = self::get_available_demos();

        // Handle slug aliases bidirectional
        if ($demo_slug === 'style' && !isset($demos['style']) && isset($demos['fashion'])) {
            $demo_slug = 'fashion';
        } elseif ($demo_slug === 'fashion' && !isset($demos['fashion']) && isset($demos['style'])) {
            $demo_slug = 'style';
        }

        if (!isset($demos[$demo_slug])) {
            wp_send_json_error(['message' => __('دموی درخواستی معتبر نمی‌باشد.', 'dakhl')]);
        }

        // Enforce WooCommerce Iranian Toman defaults
        update_option('woocommerce_currency', 'IRT');
        update_option('woocommerce_currency_pos', 'left_space');
        update_option('woocommerce_price_thousand_sep', ',');
        update_option('woocommerce_price_decimal_sep', '.');
        update_option('woocommerce_price_num_decimals', 0);

        // Granular components selection
        $selected_parts = isset($_POST['selected_parts']) && is_array($_POST['selected_parts'])
            ? array_map('sanitize_key', $_POST['selected_parts'])
            : ['colors', 'options', 'homepage', 'categories', 'brands', 'products', 'articles', 'reviews', 'menu', 'widgets'];

        set_transient('dakhl_active_demo_parts', $selected_parts, 3600);

        // Check if demo is powered by a high-performance native PHP profile
        $profile_class = class_exists('\Dakhl\Admin\DevDemoSeeder') ? \Dakhl\Admin\DevDemoSeeder::get_profile_class($demo_slug) : null;
        if ($profile_class) {
            try {
                \Dakhl\Admin\DevDemoSeeder::cleanup_all_seeded_data($selected_parts);

                if (in_array('categories', $selected_parts, true)) {
                    \Dakhl\Admin\DevDemoSeeder::seed_categories($demo_slug);
                }

                if (in_array('brands', $selected_parts, true)) {
                    \Dakhl\Admin\DevDemoSeeder::seed_brands($demo_slug);
                }

                set_transient('dakhl_active_demo_profile', $demo_slug, 3600);

                $has_products = in_array('products', $selected_parts, true);
                $has_articles = in_array('articles', $selected_parts, true);
                $has_reviews  = in_array('reviews', $selected_parts, true);

                $total_posts = 0;
                if ($has_products) {
                    $total_posts = 30;
                } elseif ($has_articles || $has_reviews) {
                    $total_posts = 1;
                }

                $total_media = $has_products ? 1 : 0;

                wp_send_json_success([
                    'message'          => __('پیش‌نیازها و بخش‌های انتخابی اولیه با موفقیت ثبت شدند.', 'dakhl'),
                    'is_profile'       => true,
                    'total_posts'      => $total_posts,
                    'total_media'      => $total_media,
                    'post_batch_size'  => 15,
                    'media_batch_size' => 1,
                ]);
            } catch (\Throwable $e) {
                error_log('Dakhl Demo Importer init error: ' . $e->getMessage());
                wp_send_json_error(['message' => 'خطا در ثبت پیش‌نیازهای دمو: ' . $e->getMessage()]);
            }
        }

        $demo_info  = $demos[$demo_slug];
        $upload_dir = wp_upload_dir();
        $temp_dir   = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp/' . $demo_slug;
        if (!file_exists($temp_dir)) {
            wp_mkdir_p($temp_dir);
        }

        $xml_path  = $temp_dir . '/content.xml';
        $json_path = $temp_dir . '/theme-options.json';

        // 1. Resolve or Download XML Content
        if (!empty($demo_info['local_xml']) && file_exists($demo_info['local_xml'])) {
            $xml_path = $demo_info['local_xml'];
        } else {
            $xml_candidates = !empty($demo_info['remote_xml_candidates']) ? $demo_info['remote_xml_candidates'] : [$demo_info['remote_xml']];
            $download_xml = $this->download_remote_file($xml_candidates, $xml_path);
            if (is_wp_error($download_xml)) {
                wp_send_json_error([
                    'message' => __('خطا در دریافت خودکار فایل محتوای دمو: ', 'dakhl') . $download_xml->get_error_message()
                ]);
            }
        }

        // 2. Resolve or Download Options JSON
        if (empty($demo_info['local_json']) || !file_exists($demo_info['local_json'])) {
            $json_candidates = !empty($demo_info['remote_json_candidates']) ? $demo_info['remote_json_candidates'] : [$demo_info['remote_json']];
            $this->download_remote_file($json_candidates, $json_path);
        }

        if (!file_exists($xml_path) || filesize($xml_path) === 0) {
            wp_send_json_error([
                'message' => __('فایل محتوای دمو پس از دانلود یافت نشد یا خالی است.', 'dakhl')
            ]);
        }

        // Parse XML into cached manifest
        $manifest_summary = DemoContentParser::create_manifest($xml_path);
        if (!$manifest_summary) {
            wp_send_json_error([
                'message' => __('خطا در تحلیل ساختار فایل محتوای دمو.', 'dakhl')
            ]);
        }

        $manifest = DemoContentParser::get_manifest();
        if (!$manifest) {
            wp_send_json_error(['message' => __('خطا در بازیابی مانیفست دمو.', 'dakhl')]);
        }

        // Initialize ID map and Term ID map in temporary folder
        $upload_dir = wp_upload_dir();
        $temp_dir   = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp';
        file_put_contents($temp_dir . '/id_map.json', json_encode([]));
        file_put_contents($temp_dir . '/term_id_map.json', json_encode([]));

        // Enforce WooCommerce Iranian Toman defaults
        update_option('woocommerce_currency', 'IRT');
        update_option('woocommerce_currency_pos', 'left_space');
        update_option('woocommerce_price_thousand_sep', ',');
        update_option('woocommerce_price_decimal_sep', '.');
        update_option('woocommerce_price_num_decimals', 0);

        // Register WooCommerce Attributes Taxonomies, terms, and clean demo menus
        $nav_menus = isset($manifest['nav_menus']) ? $manifest['nav_menus'] : [];
        $this->register_wc_attributes($manifest['taxonomies'], $manifest['terms'], $nav_menus);

        $total_posts = count($manifest['posts']) + count($manifest['nav_items']);
        $total_media = count($manifest['media']);

        wp_send_json_success([
            'message'     => __('پیش‌نیازها و ویژگی‌های ووکامرس ثبت شدند.', 'dakhl'),
            'total_posts' => $total_posts,
            'total_media' => $total_media,
            'post_batch_size'  => 10,
            'media_batch_size' => 5,
        ]);
    }

    /**
     * Pre-register WooCommerce attribute taxonomies, terms, build term_id_map, and establish hierarchy
     */
    private function register_wc_attributes($taxonomies, $terms, $nav_menus = []) {
        global $wpdb;

        $attribute_table = $wpdb->prefix . 'woocommerce_attribute_taxonomies';
        $table_exists    = $wpdb->get_var("SHOW TABLES LIKE '{$attribute_table}'") === $attribute_table;

        foreach ($taxonomies as $tax) {
            if (strpos($tax, 'pa_') === 0) {
                $attr_name = substr($tax, 3);
                $attr_label = $this->beautify_attribute_label($attr_name);

                if ($table_exists) {
                    $existing = $wpdb->get_row($wpdb->prepare(
                        "SELECT * FROM {$attribute_table} WHERE attribute_name = %s",
                        $attr_name
                    ));

                    if (!$existing) {
                        $wpdb->insert(
                            $attribute_table,
                            [
                                'attribute_name'    => $attr_name,
                                'attribute_label'   => $attr_label,
                                'attribute_type'    => 'select',
                                'attribute_orderby' => 'menu_order',
                                'attribute_public'  => 0,
                            ],
                            ['%s', '%s', '%s', '%s', '%d']
                        );
                    } else {
                        $wpdb->update(
                            $attribute_table,
                            ['attribute_label' => $attr_label],
                            ['attribute_name' => $attr_name],
                            ['%s'],
                            ['%s']
                        );
                    }
                }

                // Register taxonomy at runtime
                register_taxonomy(
                    $tax,
                    apply_filters('woocommerce_taxonomy_objects_' . $tax, ['product']),
                    apply_filters('woocommerce_taxonomy_args_' . $tax, [
                        'hierarchical' => false,
                        'show_ui'      => false,
                        'query_var'    => true,
                        'rewrite'      => false,
                    ])
                );
            }
        }

        delete_transient('wc_attribute_taxonomies');

        $upload_dir = wp_upload_dir();
        $temp_dir   = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp';
        $term_map_file = $temp_dir . '/term_id_map.json';
        $term_id_map   = file_exists($term_map_file) ? json_decode(file_get_contents($term_map_file), true) : [];
        if (!is_array($term_id_map)) {
            $term_id_map = [];
        }

        $slug_to_id = [];

        // 1. Clean existing demo menus to prevent repeated/duplicate menu items
        $menu_identifiers = [];
        if (!empty($nav_menus)) {
            foreach ($nav_menus as $nm) {
                if (!empty($nm['name'])) {
                    $menu_identifiers[] = $nm['name'];
                }
                if (!empty($nm['slug'])) {
                    $menu_identifiers[] = $nm['slug'];
                }
            }
        }
        foreach ($terms as $t) {
            if ($t['taxonomy'] === 'nav_menu') {
                if (!empty($t['name'])) {
                    $menu_identifiers[] = $t['name'];
                }
                if (!empty($t['slug'])) {
                    $menu_identifiers[] = $t['slug'];
                }
            }
        }
        $menu_identifiers = array_unique(array_filter($menu_identifiers));

        foreach ($menu_identifiers as $menu_ident) {
            $existing_menu = wp_get_nav_menu_object($menu_ident);
            if ($existing_menu) {
                // Delete existing items in this menu so re-import doesn't duplicate them
                $old_items = wp_get_nav_menu_items($existing_menu->term_id, ['post_status' => 'any']);
                if (!empty($old_items)) {
                    foreach ($old_items as $oi) {
                        wp_delete_post($oi->ID, true);
                    }
                }
            } else {
                wp_create_nav_menu($menu_ident);
            }
        }

        // 2. Pass 1: Insert or retrieve term IDs and map import_id
        foreach ($terms as $t) {
            $taxonomy  = $t['taxonomy'];
            $slug      = $t['slug'];
            $name      = !empty($t['name']) ? $t['name'] : $slug;
            $import_id = isset($t['import_id']) ? (int)$t['import_id'] : 0;

            if ($taxonomy === 'nav_menu') {
                $menu_obj = wp_get_nav_menu_object($name);
                if (!$menu_obj && !empty($slug)) {
                    $menu_obj = wp_get_nav_menu_object($slug);
                }
                if ($menu_obj) {
                    $new_term_id = (int)$menu_obj->term_id;
                    if ($import_id > 0) {
                        $term_id_map[$import_id] = $new_term_id;
                    }
                    $slug_to_id[$taxonomy][$slug] = $new_term_id;
                    $slug_to_id[$taxonomy][$name] = $new_term_id;
                }
                continue;
            }

            if (taxonomy_exists($taxonomy)) {
                $new_term_id = 0;
                $existing = term_exists($slug, $taxonomy);
                if (!$existing && !empty($name)) {
                    $existing = term_exists($name, $taxonomy);
                }

                if (!$existing) {
                    $res = wp_insert_term($name, $taxonomy, ['slug' => $slug]);
                    if (!is_wp_error($res) && isset($res['term_id'])) {
                        $new_term_id = (int)$res['term_id'];
                    } else {
                        $by_name = get_term_by('name', $name, $taxonomy);
                        if ($by_name) {
                            $new_term_id = (int)$by_name->term_id;
                        }
                    }
                } else {
                    $new_term_id = is_array($existing) ? (int)$existing['term_id'] : (int)$existing;
                }

                if ($new_term_id > 0) {
                    if ($import_id > 0) {
                        $term_id_map[$import_id] = $new_term_id;
                    }
                    $slug_to_id[$taxonomy][$slug] = $new_term_id;
                    $slug_to_id[$taxonomy][$name] = $new_term_id;

                    if (!empty($t['meta']) && is_array($t['meta'])) {
                        foreach ($t['meta'] as $mk => $mv) {
                            update_term_meta($new_term_id, $mk, $mv);
                        }
                    }
                }
            }
        }

        // 3. Pass 2: Establish Parent Hierarchy for Categories and Product Categories
        foreach ($terms as $t) {
            if (empty($t['parent'])) {
                continue;
            }
            $taxonomy = $t['taxonomy'];
            if (!is_taxonomy_hierarchical($taxonomy)) {
                continue;
            }

            $slug        = $t['slug'];
            $parent_slug = $t['parent'];

            $current_term_id = isset($slug_to_id[$taxonomy][$slug]) ? $slug_to_id[$taxonomy][$slug] : 0;
            if (!$current_term_id) {
                $cur = term_exists($slug, $taxonomy);
                $current_term_id = is_array($cur) ? (int)$cur['term_id'] : (int)$cur;
            }

            $parent_term_id = isset($slug_to_id[$taxonomy][$parent_slug]) ? $slug_to_id[$taxonomy][$parent_slug] : 0;
            if (!$parent_term_id) {
                $par = term_exists($parent_slug, $taxonomy);
                $parent_term_id = is_array($par) ? (int)$par['term_id'] : (int)$par;
            }

            if ($current_term_id > 0 && $parent_term_id > 0 && $current_term_id !== $parent_term_id) {
                wp_update_term($current_term_id, $taxonomy, ['parent' => $parent_term_id]);
            }
        }

        // Save updated term ID map
        file_put_contents($term_map_file, json_encode($term_id_map));
    }

    /**
     * Generate readable Persian/English label for attribute slug
     */
    private function beautify_attribute_label($slug) {
        $labels = [
            'color'         => 'رنگ',
            'size'          => 'سایز',
            'clothing-size' => 'سایز پوشاک',
            'clothing_size' => 'سایز پوشاک',
            'shoe-size'     => 'سایز کفش',
            'shoe_size'     => 'سایز کفش',
            'storage'       => 'حافظه داخلی',
            'ram'           => 'حافظه رم',
            'warranty'      => 'گارانتی',
            'material'      => 'جنس',
            'volume-weight' => 'حجم و وزن',
            'connectivity'  => 'نوع اتصال',
            'brand'         => 'برند',
            'weight'        => 'وزن',
            'dimensions'    => 'ابعاد',
            'model'         => 'مدل',
            'country'       => 'کشور سازنده',
            'gender'        => 'جنسیت',
            'type'          => 'نوع',
            'volume'        => 'حجم',
            'origin'        => 'اصالت کالا',
            'screen-size'   => 'اندازه صفحه نمایش',
            'battery'       => 'ظرفیت باتری',
            'network'       => 'شبکه ارتباطی',
            'sim'           => 'تعداد سیم کارت',
            'os'            => 'سیستم عامل',
            'camera'        => 'کیفیت دوربین',
            'chipset'       => 'تراشه پردازنده',
            'resolution'    => 'رزولوشن',
            'season'        => 'فصل استفاده',
            'pattern'       => 'طرح',
        ];

        return isset($labels[$slug]) ? $labels[$slug] : ucfirst(str_replace(['-', '_'], ' ', $slug));
    }

    /**
     * Step 2: Import Theme Options
     */
    public function ajax_step_options() {
        check_ajax_referer('dakhl_demo_importer_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        $demo_slug = isset($_POST['demo_slug']) ? sanitize_key($_POST['demo_slug']) : get_transient('dakhl_active_demo_profile');
        $selected_parts = isset($_POST['selected_parts']) && is_array($_POST['selected_parts']) 
            ? array_map('sanitize_key', $_POST['selected_parts']) 
            : get_transient('dakhl_active_demo_parts');

        if (!is_array($selected_parts)) {
            $selected_parts = ['colors', 'options', 'homepage', 'categories', 'brands', 'products', 'articles', 'reviews', 'menu', 'widgets'];
        }

        $apply_options = in_array('options', $selected_parts, true);
        $apply_colors  = in_array('colors', $selected_parts, true);

        if ($apply_options) {
            // Apply DevDemoSeeder demo options
            if (!empty($demo_slug) && class_exists('\Dakhl\Admin\DevDemoSeeder')) {
                \Dakhl\Admin\DevDemoSeeder::apply_demo_options($demo_slug);
            }

            $json_path = '';
            if (!empty($demo_slug)) {
                $local_candidate = get_template_directory() . '/inc/demos/' . $demo_slug . '/theme-options.json';
                if (file_exists($local_candidate)) {
                    $json_path = $local_candidate;
                }
            }

            $upload_dir = wp_upload_dir();
            $downloaded_json = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp/' . $demo_slug . '/theme-options.json';

            if (empty($json_path) && file_exists($downloaded_json)) {
                $json_path = $downloaded_json;
            } elseif (empty($json_path)) {
                $alt_slug = ($demo_slug === 'style') ? 'fashion' : (($demo_slug === 'fashion') ? 'style' : '');
                if (!empty($alt_slug)) {
                    $alt_path = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp/' . $alt_slug . '/theme-options.json';
                    if (file_exists($alt_path)) {
                        $json_path = $alt_path;
                    }
                }
            }

            if (empty($json_path) && !empty($demo_slug)) {
                $demos = self::get_available_demos();
                if (isset($demos[$demo_slug]['local_json']) && file_exists($demos[$demo_slug]['local_json'])) {
                    $json_path = $demos[$demo_slug]['local_json'];
                }
            }

            if (!empty($json_path) && file_exists($json_path)) {
                $raw = file_get_contents($json_path);
                $decoded = json_decode($raw, true);

                if (is_array($decoded)) {
                    $opts = isset($decoded['options']) && is_array($decoded['options'])
                        ? $decoded['options']
                        : $decoded;

                    if (!empty($opts) && is_array($opts)) {
                        update_option('dakhl_theme_options', $opts);
                    }
                }
            }
        }

        if ($apply_colors && !empty($demo_slug)) {
            self::sync_elementor_colors_to_demo($demo_slug);
        }

        wp_send_json_success(['message' => __('تنظیمات و رنگ‌بندی‌های انتخابی اعمال شدند.', 'dakhl')]);
    }

    /**
     * Step 3: Import Posts, Pages, Products, Menus in Batch
     */
    public function ajax_step_posts() {
        check_ajax_referer('dakhl_demo_importer_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        $demo_slug = isset($_POST['demo_slug']) ? sanitize_key($_POST['demo_slug']) : get_transient('dakhl_active_demo_profile');
        $selected_parts = isset($_POST['selected_parts']) && is_array($_POST['selected_parts']) 
            ? array_map('sanitize_key', $_POST['selected_parts']) 
            : get_transient('dakhl_active_demo_parts');

        if (!is_array($selected_parts)) {
            $selected_parts = ['colors', 'options', 'homepage', 'categories', 'brands', 'products', 'articles', 'reviews', 'menu', 'widgets'];
        }

        $has_products = in_array('products', $selected_parts, true);
        $has_articles = in_array('articles', $selected_parts, true);
        $has_reviews  = in_array('reviews', $selected_parts, true);

        if (!$has_products && !$has_articles && !$has_reviews) {
            wp_send_json_success([
                'offset' => 0,
                'total'  => 0,
                'done'   => true,
            ]);
        }

        $profile_class = (!empty($demo_slug) && class_exists('\Dakhl\Admin\DevDemoSeeder'))
            ? \Dakhl\Admin\DevDemoSeeder::get_profile_class($demo_slug)
            : null;

        if ($profile_class) {
            $offset = isset($_POST['offset']) ? (int)$_POST['offset'] : 0;
            $selected_ids_raw = isset($_POST['selected_media_ids']) ? sanitize_text_field($_POST['selected_media_ids']) : '';
            $explicit_ids = [];
            if (!empty($selected_ids_raw)) {
                foreach (explode(',', $selected_ids_raw) as $p) {
                    $val = (int)trim($p);
                    if ($val > 0) {
                        $explicit_ids[] = $val;
                    }
                }
            }

            try {
                if ($has_products) {
                    if ($offset === 0) {
                        \Dakhl\Admin\DevDemoSeeder::seed_products(1, 15, 'demo-digital', $explicit_ids, $demo_slug);
                        wp_send_json_success([
                            'offset' => 15,
                            'total'  => 30,
                            'done'   => false,
                        ]);
                    } else {
                        \Dakhl\Admin\DevDemoSeeder::seed_products(16, 30, 'demo-digital', $explicit_ids, $demo_slug);
                        if ($has_articles) {
                            \Dakhl\Admin\DevDemoSeeder::seed_articles('demo-digital', $explicit_ids, $demo_slug);
                        }
                        if ($has_reviews) {
                            \Dakhl\Admin\DevDemoSeeder::seed_reviews('demo-digital', $explicit_ids, $demo_slug);
                        }
                        wp_send_json_success([
                            'offset' => 30,
                            'total'  => 30,
                            'done'   => true,
                        ]);
                    }
                } else {
                    // Products not selected, only articles and/or reviews
                    if ($has_articles) {
                        \Dakhl\Admin\DevDemoSeeder::seed_articles('demo-digital', $explicit_ids, $demo_slug);
                    }
                    if ($has_reviews) {
                        \Dakhl\Admin\DevDemoSeeder::seed_reviews('demo-digital', $explicit_ids, $demo_slug);
                    }
                    wp_send_json_success([
                        'offset' => 1,
                        'total'  => 1,
                        'done'   => true,
                    ]);
                }
            } catch (\Throwable $e) {
                error_log('Dakhl Demo Importer seed error: ' . $e->getMessage());
                wp_send_json_error(['message' => 'خطا در ثبت محصولات دمو: ' . $e->getMessage()]);
            }
        }

        $offset = isset($_POST['offset']) ? (int)$_POST['offset'] : 0;
        $limit  = isset($_POST['limit']) ? (int)$_POST['limit'] : 10;

        $manifest = DemoContentParser::get_manifest();
        if (!$manifest) {
            wp_send_json_error(['message' => __('مانیفست دمو یافت نشد.', 'dakhl')]);
        }

        $all_items = array_merge($manifest['posts'], $manifest['nav_items']);
        $total     = count($all_items);
        $batch     = array_slice($all_items, $offset, $limit);

        $upload_dir = wp_upload_dir();
        $map_file   = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp/id_map.json';
        $id_map     = file_exists($map_file) ? json_decode(file_get_contents($map_file), true) : [];

        foreach ($batch as $item) {
            $post_type = $item['post_type'];

            // Check if item was already inserted in this import session or exists by title
            $existing_id = 0;
            if (isset($id_map[$item['import_id']])) {
                $check_post = get_post($id_map[$item['import_id']]);
                if ($check_post) {
                    $existing_id = $check_post->ID;
                }
            }

            if (!$existing_id && ($post_type === 'page' || $post_type === 'product' || $post_type === 'post')) {
                $found = get_page_by_title($item['title'], OBJECT, $post_type);
                if ($found) {
                    $existing_id = $found->ID;
                }
            }

            $parent = 0;
            if (!empty($item['post_parent']) && isset($id_map[$item['post_parent']])) {
                $parent = $id_map[$item['post_parent']];
            }

            if ($existing_id > 0) {
                $new_id = $existing_id;
            } else {
                $post_args = [
                    'post_title'   => $item['title'],
                    'post_name'    => $item['post_name'],
                    'post_content' => $item['post_content'],
                    'post_excerpt' => $item['post_excerpt'],
                    'post_status'  => $item['post_status'],
                    'post_type'    => $post_type,
                    'post_parent'  => $parent,
                    'menu_order'   => $item['menu_order'],
                ];

                $new_id = wp_insert_post($post_args);
            }

            if (!is_wp_error($new_id) && $new_id > 0) {
                $id_map[$item['import_id']] = $new_id;

                // Save Meta
                if (!empty($item['meta'])) {
                    foreach ($item['meta'] as $mk => $mv) {
                        if ($mk === '_elementor_data') {
                            $decoded_json = json_decode($mv, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded_json)) {
                                $mv = json_encode($decoded_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                            }
                            $mv = wp_slash($mv);
                        } else {
                            $mv = maybe_unserialize($mv);
                        }
                        update_post_meta($new_id, $mk, $mv);
                    }
                }

                // Attach Terms
                if (!empty($item['terms'])) {
                    $grouped = [];
                    foreach ($item['terms'] as $t) {
                        $grouped[$t['taxonomy']][] = $t;
                    }
                    foreach ($grouped as $tax_name => $term_items) {
                        if (taxonomy_exists($tax_name)) {
                            if ($tax_name === 'nav_menu') {
                                foreach ($term_items as $ti) {
                                    $menu_obj = wp_get_nav_menu_object($ti['slug']);
                                    if (!$menu_obj && !empty($ti['name'])) {
                                        $menu_obj = wp_get_nav_menu_object($ti['name']);
                                    }
                                    if ($menu_obj) {
                                        wp_set_object_terms($new_id, [(int)$menu_obj->term_id], 'nav_menu', false);
                                    }
                                }
                            } else {
                                $slugs = array_column($term_items, 'slug');
                                wp_set_object_terms($new_id, $slugs, $tax_name, true);
                            }
                        }
                    }
                }
            }
        }

        // Save updated id map
        file_put_contents($map_file, json_encode($id_map));

        $next_offset = $offset + count($batch);
        $done = $next_offset >= $total;

        wp_send_json_success([
            'offset' => $next_offset,
            'total'  => $total,
            'done'   => $done,
        ]);
    }

    /**
     * Step 4: Import and Download Media Attachments in Batch
     */
    public function ajax_step_media() {
        check_ajax_referer('dakhl_demo_importer_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        $demo_slug = isset($_POST['demo_slug']) ? sanitize_key($_POST['demo_slug']) : get_transient('dakhl_active_demo_profile');
        $selected_parts = isset($_POST['selected_parts']) && is_array($_POST['selected_parts']) 
            ? array_map('sanitize_key', $_POST['selected_parts']) 
            : get_transient('dakhl_active_demo_parts');

        if (!is_array($selected_parts)) {
            $selected_parts = ['colors', 'options', 'homepage', 'categories', 'brands', 'products', 'articles', 'reviews', 'menu', 'widgets'];
        }

        if (!in_array('products', $selected_parts, true)) {
            wp_send_json_success([
                'offset' => 1,
                'total'  => 1,
                'done'   => true,
            ]);
        }

        if (!empty($demo_slug) && class_exists('\Dakhl\Admin\DevDemoSeeder') && \Dakhl\Admin\DevDemoSeeder::get_profile_class($demo_slug)) {
            $selected_ids_raw = isset($_POST['selected_media_ids']) ? sanitize_text_field($_POST['selected_media_ids']) : '';
            $explicit_ids = [];
            if (!empty($selected_ids_raw)) {
                foreach (explode(',', $selected_ids_raw) as $p) {
                    $val = (int)trim($p);
                    if ($val > 0) {
                        $explicit_ids[] = $val;
                    }
                }
            }
            \Dakhl\Admin\DevDemoSeeder::sync_media_images_to_products('demo-digital', $explicit_ids);
            wp_send_json_success([
                'offset' => 1,
                'total'  => 1,
                'done'   => true,
            ]);
        }

        $offset = isset($_POST['offset']) ? (int)$_POST['offset'] : 0;
        $limit  = isset($_POST['limit']) ? (int)$_POST['limit'] : 5;

        $manifest = DemoContentParser::get_manifest();
        if (!$manifest) {
            wp_send_json_error(['message' => __('مانیفست دمو یافت نشد.', 'dakhl')]);
        }

        $media_items = $manifest['media'];
        $total       = count($media_items);
        $batch       = array_slice($media_items, $offset, $limit);

        require_once ABSPATH . 'wp-admin/includes/file.php';
        require_once ABSPATH . 'wp-admin/includes/media.php';
        require_once ABSPATH . 'wp-admin/includes/image.php';

        $upload_dir = wp_upload_dir();
        $map_file   = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp/id_map.json';
        $id_map     = file_exists($map_file) ? json_decode(file_get_contents($map_file), true) : [];

        global $wpdb;

        foreach ($batch as $m) {
            $old_id = isset($m['import_id']) ? (int)$m['import_id'] : 0;
            if ($old_id > 0 && isset($id_map[$old_id]) && !empty($id_map[$old_id])) {
                continue;
            }

            $url = isset($m['attachment_url']) ? $m['attachment_url'] : '';
            if (empty($url)) {
                continue;
            }

            $filename = basename(parse_url($url, PHP_URL_PATH));
            if (empty($filename)) {
                $filename = 'demo-image-' . time() . '.jpg';
            }

            // Check if already in media library
            $existing_attach = $wpdb->get_var($wpdb->prepare(
                "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND guid LIKE %s LIMIT 1",
                '%' . $wpdb->esc_like($filename)
            ));
            if ($existing_attach) {
                if ($old_id > 0) {
                    $id_map[$old_id] = (int)$existing_attach;
                }
                continue;
            }

            // Download file with safe timeout and sslverify false
            $response = wp_remote_get($url, [
                'timeout'   => 25,
                'sslverify' => false,
            ]);

            if (is_wp_error($response) || wp_remote_retrieve_response_code($response) !== 200) {
                continue;
            }

            $bits = wp_remote_retrieve_body($response);

            $upload = wp_upload_bits($filename, null, $bits);
            if (!empty($upload['error'])) {
                continue;
            }

            $filetype = wp_check_filetype($upload['file'], null);
            $attachment = [
                'post_mime_type' => $filetype['type'],
                'post_title'     => preg_replace('/\.[^.]+$/', '', $filename),
                'post_content'   => '',
                'post_status'    => 'inherit',
            ];

            $attach_id = wp_insert_attachment($attachment, $upload['file']);
            if (!is_wp_error($attach_id) && $attach_id > 0) {
                $attach_data = wp_generate_attachment_metadata($attach_id, $upload['file']);
                wp_update_attachment_metadata($attach_id, $attach_data);
                $id_map[$m['import_id']] = $attach_id;
            }
        }

        file_put_contents($map_file, json_encode($id_map));

        $next_offset = $offset + count($batch);
        $done = $next_offset >= $total;

        wp_send_json_success([
            'offset' => $next_offset,
            'total'  => $total,
            'done'   => $done,
        ]);
    }

    /**
     * Step 5: Finalize Demo Setup (Pages, Menus, Cache)
     */
    public function ajax_step_finalize() {
        check_ajax_referer('dakhl_demo_importer_nonce', 'nonce');

        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => __('دسترسی غیرمجاز.', 'dakhl')]);
        }

        $demo_slug = isset($_POST['demo_slug']) ? sanitize_key($_POST['demo_slug']) : get_transient('dakhl_active_demo_profile');
        $selected_parts = isset($_POST['selected_parts']) && is_array($_POST['selected_parts']) 
            ? array_map('sanitize_key', $_POST['selected_parts']) 
            : get_transient('dakhl_active_demo_parts');

        if (!is_array($selected_parts)) {
            $selected_parts = ['colors', 'options', 'homepage', 'categories', 'brands', 'products', 'articles', 'reviews', 'menu', 'widgets'];
        }

        if (!empty($demo_slug) && class_exists('\Dakhl\Admin\DevDemoSeeder') && \Dakhl\Admin\DevDemoSeeder::get_profile_class($demo_slug)) {
            try {
                if (in_array('menu', $selected_parts, true)) {
                    \Dakhl\Admin\DevDemoSeeder::seed_menu($demo_slug);
                }

                if (in_array('widgets', $selected_parts, true)) {
                    \Dakhl\Admin\DevDemoSeeder::seed_shop_widgets($demo_slug);
                }

                // Assign Front Page if Homepage layout is selected
                $front_page = null;
                if (in_array('homepage', $selected_parts, true)) {
                    $front_page = get_page_by_title('صفحه اصلی');
                    if (!$front_page) {
                        $front_page = get_page_by_title('خانه');
                    }
                    if (!$front_page) {
                        $front_page = get_page_by_title('Home');
                    }
                    if (!$front_page) {
                        $fp_id = wp_insert_post([
                            'post_title'   => 'صفحه اصلی',
                            'post_name'    => 'home',
                            'post_status'  => 'publish',
                            'post_type'    => 'page',
                            'post_content' => '',
                        ]);
                        if (!is_wp_error($fp_id) && $fp_id > 0) {
                            $front_page = get_post($fp_id);
                        }
                    }
                    if ($front_page) {
                        update_option('show_on_front', 'page');
                        update_option('page_on_front', $front_page->ID);
                    }

                    // Seed tailored homepage layout and bindings
                    \Dakhl\Admin\DevDemoSeeder::seed_homepage_layout($demo_slug, $front_page ? $front_page->ID : null);
                }

                // Assign WooCommerce Pages
                $shop_page = get_page_by_title('فروشگاه');
                if ($shop_page) {
                    update_option('woocommerce_shop_page_id', $shop_page->ID);
                }
                $cart_page = get_page_by_title('سبد خرید');
                if ($cart_page) {
                    update_option('woocommerce_cart_page_id', $cart_page->ID);
                }
                $checkout_page = get_page_by_title('تسویه حساب');
                if ($checkout_page) {
                    update_option('woocommerce_checkout_page_id', $checkout_page->ID);
                }
                if (class_exists('\Dakhl\Core\WooCommerceCustomizations')) {
                    \Dakhl\Core\WooCommerceCustomizations::ensure_classic_pages_for_current_blog();
                }

                // Enforce Iranian Toman
                update_option('woocommerce_currency', 'IRT');
                update_option('woocommerce_currency_pos', 'left_space');
                update_option('woocommerce_price_thousand_sep', ',');
                update_option('woocommerce_price_decimal_sep', '.');
                update_option('woocommerce_price_num_decimals', 0);

                // Sync Elementor colors if colors were selected
                if (in_array('colors', $selected_parts, true)) {
                    self::sync_elementor_colors_to_demo($demo_slug, $front_page ? $front_page->ID : null);
                }

                // Purge caches
                if (class_exists('\Elementor\Plugin')) {
                    \Elementor\Plugin::$instance->files_manager->clear_cache();
                }
                if (class_exists('\Dakhl\Core\PageCache')) {
                    \Dakhl\Core\PageCache::purge_all();
                }

                delete_transient('dakhl_active_demo_profile');
                delete_transient('dakhl_active_demo_parts');

                wp_send_json_success([
                    'message' => __('بخش‌های انتخابی دمو با موفقیت استقرار یافتند.', 'dakhl'),
                ]);
            } catch (\Throwable $e) {
                error_log('Dakhl Demo Importer finalize error: ' . $e->getMessage());
                wp_send_json_error(['message' => 'خطا در تکمیل نهایی دمو: ' . $e->getMessage()]);
            }
        }

        // 1. Assign Front Page (Look for 'صفحه اصلی' or 'خانه' or 'Home')
        $front_page = get_page_by_title('صفحه اصلی');
        if (!$front_page) {
            $front_page = get_page_by_title('خانه');
        }
        if (!$front_page) {
            $front_page = get_page_by_title('Home');
        }
        if (!$front_page) {
            $fp_id = wp_insert_post([
                'post_title'   => 'صفحه اصلی',
                'post_name'    => 'home',
                'post_status'  => 'publish',
                'post_type'    => 'page',
                'post_content' => '',
            ]);
            if (!is_wp_error($fp_id) && $fp_id > 0) {
                $front_page = get_post($fp_id);
            }
        }

        if ($front_page) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', $front_page->ID);
        }

        // 2. Assign WooCommerce Pages
        $shop_page = get_page_by_title('فروشگاه');
        if ($shop_page) {
            update_option('woocommerce_shop_page_id', $shop_page->ID);
        }

        $cart_page = get_page_by_title('سبد خرید');
        if ($cart_page) {
            update_option('woocommerce_cart_page_id', $cart_page->ID);
        }

        $checkout_page = get_page_by_title('تسویه حساب');
        if ($checkout_page) {
            update_option('woocommerce_checkout_page_id', $checkout_page->ID);
        }
        if (class_exists('\Dakhl\Core\WooCommerceCustomizations')) {
            \Dakhl\Core\WooCommerceCustomizations::ensure_classic_pages_for_current_blog();
        }

        // 3. Assign Navigation Menus to Theme Locations
        $menus = wp_get_nav_menus();
        if (!empty($menus)) {
            $locations = get_theme_mod('nav_menu_locations', []);
            foreach ($menus as $menu) {
                $name_lower = mb_strtolower($menu->name);
                if (strpos($name_lower, 'هدر') !== false || strpos($name_lower, 'اصلی') !== false || strpos($name_lower, 'main') !== false || strpos($name_lower, 'header') !== false || strpos($name_lower, 'نازنازی') !== false) {
                    $locations['primary_menu'] = $menu->term_id;
                    $locations['categories_menu'] = $menu->term_id;
                } elseif (strpos($name_lower, 'دسته‌بندی') !== false || strpos($name_lower, 'دسته بندی') !== false || strpos($name_lower, 'category') !== false) {
                    $locations['categories_menu'] = $menu->term_id;
                } elseif (strpos($name_lower, 'فوتر') !== false || strpos($name_lower, 'footer') !== false || strpos($name_lower, 'ستون') !== false) {
                    $locations['footer_menu'] = $menu->term_id;
                }
            }
            if (empty($locations['primary_menu']) && isset($menus[0])) {
                $locations['primary_menu'] = $menus[0]->term_id;
            }
            set_theme_mod('nav_menu_locations', $locations);
        }

        // 4. Remap Navigation Menu items and Attachment IDs
        $upload_dir = wp_upload_dir();
        $temp_dir   = trailingslashit($upload_dir['basedir']) . 'dakhl-demo-temp';
        $map_file      = $temp_dir . '/id_map.json';
        $term_map_file = $temp_dir . '/term_id_map.json';

        $id_map      = file_exists($map_file) ? json_decode(file_get_contents($map_file), true) : [];
        $term_id_map = file_exists($term_map_file) ? json_decode(file_get_contents($term_map_file), true) : [];

        // Remap Menu Hierarchy and Target Objects (eliminates #3020 invalid tags and restores submenus)
        $this->remap_nav_menu_items($id_map, $term_id_map);

        // Remap Attachment IDs in Post Meta, Category Meta, and Elementor Widget Data
        $this->remap_imported_assets($id_map, $term_id_map);

        // Enforce WooCommerce Iranian Toman defaults
        update_option('woocommerce_currency', 'IRT');
        update_option('woocommerce_currency_pos', 'left_space');
        update_option('woocommerce_price_thousand_sep', ',');
        update_option('woocommerce_price_decimal_sep', '.');
        update_option('woocommerce_price_num_decimals', 0);

        // Seed tailored homepage layout and bindings
        if (class_exists('\Dakhl\Admin\DevDemoSeeder')) {
            \Dakhl\Admin\DevDemoSeeder::seed_homepage_layout($demo_slug, $front_page ? $front_page->ID : null);
        }

        // Sync Elementor colors with demo palette
        self::sync_elementor_colors_to_demo($demo_slug, $front_page ? $front_page->ID : null);

        // 5. Purge Elementor and Page Caches
        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }

        \Dakhl\Core\PageCache::purge_all();

        // 6. Cleanup temporary cache
        DemoContentParser::cleanup();

        wp_send_json_success([
            'message' => __('دمو با موفقیت کامل نصب و استقرار یافت.', 'dakhl'),
        ]);
    }

    /**
     * Remap Navigation Menu items: hierarchy (submenus), object IDs (terms/posts), and URLs
     */
    private function remap_nav_menu_items($id_map, $term_id_map) {
        $manifest = DemoContentParser::get_manifest();
        if (!$manifest || empty($manifest['nav_items'])) {
            return;
        }

        foreach ($manifest['nav_items'] as $item) {
            $old_id = $item['import_id'];
            if (!isset($id_map[$old_id])) {
                continue;
            }
            $new_id = (int)$id_map[$old_id];

            // 1. Remap Menu Hierarchy (Parent Submenu)
            $old_parent_menu = isset($item['meta']['_menu_item_menu_item_parent']) ? (int)$item['meta']['_menu_item_menu_item_parent'] : 0;
            if ($old_parent_menu > 0 && isset($id_map[$old_parent_menu])) {
                update_post_meta($new_id, '_menu_item_menu_item_parent', (string)$id_map[$old_parent_menu]);
            } else {
                update_post_meta($new_id, '_menu_item_menu_item_parent', '0');
            }

            // 2. Remap Target Object (Page, Post, or Taxonomy Term)
            $item_type   = isset($item['meta']['_menu_item_type']) ? $item['meta']['_menu_item_type'] : '';
            $item_object = isset($item['meta']['_menu_item_object']) ? $item['meta']['_menu_item_object'] : '';
            $old_obj_id  = isset($item['meta']['_menu_item_object_id']) ? (int)$item['meta']['_menu_item_object_id'] : 0;

            if ($item_type === 'post_type' && $old_obj_id > 0) {
                if (isset($id_map[$old_obj_id])) {
                    update_post_meta($new_id, '_menu_item_object_id', (string)$id_map[$old_obj_id]);
                }
            } elseif ($item_type === 'taxonomy' && $old_obj_id > 0) {
                if (isset($term_id_map[$old_obj_id])) {
                    update_post_meta($new_id, '_menu_item_object_id', (string)$term_id_map[$old_obj_id]);
                } else {
                    if (!empty($item_object) && taxonomy_exists($item_object)) {
                        if (!empty($item['title'])) {
                            $found_term = get_term_by('name', $item['title'], $item_object);
                            if ($found_term) {
                                update_post_meta($new_id, '_menu_item_object_id', (string)$found_term->term_id);
                            }
                        }
                    }
                }
            }

            // 3. Remap Custom URLs
            $menu_url = get_post_meta($new_id, '_menu_item_url', true);
            if (!empty($menu_url)) {
                $parsed = parse_url($menu_url);
                if (!empty($parsed['path']) && (empty($parsed['host']) || strpos($menu_url, 'isseyed.ir') !== false || strpos($menu_url, 'localhost') !== false)) {
                    $new_url = home_url($parsed['path']);
                    if (!empty($parsed['query'])) {
                        $new_url .= '?' . $parsed['query'];
                    }
                    update_post_meta($new_id, '_menu_item_url', esc_url_raw($new_url));
                }
            }
        }
    }

    /**
     * Remap Elementor Widget Attachment IDs, Category IDs, Galleries, and Featured Images
     */
    private function remap_imported_assets($id_map, $term_id_map = []) {
        global $wpdb;

        if (!is_array($id_map)) {
            $id_map = [];
        }
        if (!is_array($term_id_map)) {
            $term_id_map = [];
        }

        // 1. Remap _thumbnail_id (Featured Images)
        if (!empty($id_map)) {
            foreach ($id_map as $old_id => $new_id) {
                if ($old_id != $new_id) {
                    $wpdb->query($wpdb->prepare(
                        "UPDATE {$wpdb->postmeta} SET meta_value = %s WHERE meta_key = '_thumbnail_id' AND meta_value = %s",
                        (string)$new_id,
                        (string)$old_id
                    ));
                }
            }
        }

        // 2. Remap category thumbnails and meta in wp_termmeta
        if (!empty($id_map)) {
            foreach ($id_map as $old_id => $new_id) {
                if ($old_id != $new_id) {
                    $wpdb->query($wpdb->prepare(
                        "UPDATE {$wpdb->termmeta} SET meta_value = %s WHERE meta_key IN ('thumbnail_id', '_dakhl_cat_banner_id') AND meta_value = %s",
                        (string)$new_id,
                        (string)$old_id
                    ));
                }
            }
        }

        // 3. Remap WooCommerce product image gallery
        if (!empty($id_map)) {
            $gallery_rows = $wpdb->get_results("SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_product_image_gallery'");
            if (!empty($gallery_rows)) {
                foreach ($gallery_rows as $row) {
                    $old_gallery = explode(',', $row->meta_value);
                    $new_gallery = [];
                    $changed = false;
                    foreach ($old_gallery as $gid) {
                        $gid = trim($gid);
                        if (isset($id_map[$gid])) {
                            $new_gallery[] = $id_map[$gid];
                            $changed = true;
                        } else {
                            $new_gallery[] = $gid;
                        }
                    }
                    if ($changed) {
                        update_post_meta($row->post_id, '_product_image_gallery', implode(',', $new_gallery));
                    }
                }
            }
        }

        // 4. Remap Elementor Data
        $elementor_posts = $wpdb->get_results("SELECT post_id, meta_value FROM {$wpdb->postmeta} WHERE meta_key = '_elementor_data' AND meta_value != ''");
        if (!empty($elementor_posts)) {
            foreach ($elementor_posts as $ep) {
                $raw = $ep->meta_value;
                $decoded = json_decode($raw, true);

                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $this->recursive_remap_elementor_ids($decoded, $id_map, $term_id_map);
                    $new_json = json_encode($decoded, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    update_post_meta($ep->post_id, '_elementor_data', wp_slash($new_json));
                }
            }
        }
    }

    /**
     * Recursively traverse Elementor elements array and update attachment IDs, URLs, and Term/Category IDs
     */
    private function recursive_remap_elementor_ids(&$elements, $id_map, $term_id_map = []) {
        if (!is_array($elements)) {
            return;
        }

        $category_control_keys = [
            'category_id',
            'product_cat',
            'product_categories',
            'categories',
            'category',
            'cat_id',
            'tax_id',
        ];

        foreach ($elements as &$el) {
            if (!is_array($el)) {
                continue;
            }

            // Check widget settings
            if (isset($el['settings']) && is_array($el['settings'])) {
                foreach ($el['settings'] as $k => &$setting) {
                    // Single image control: ['id' => 123, 'url' => '...']
                    if (is_array($setting) && isset($setting['id']) && is_numeric($setting['id'])) {
                        $old_id = (int)$setting['id'];
                        if (isset($id_map[$old_id])) {
                            $new_id = $id_map[$old_id];
                            $setting['id'] = $new_id;
                            $new_url = wp_get_attachment_url($new_id);
                            if ($new_url) {
                                $setting['url'] = $new_url;
                            }
                        }
                    }

                    // Category/Term ID controls (e.g. product_cat, category_id, product_categories)
                    if (!empty($term_id_map) && in_array($k, $category_control_keys, true)) {
                        if (is_array($setting)) {
                            foreach ($setting as &$single_cat) {
                                if (is_numeric($single_cat) && isset($term_id_map[(int)$single_cat])) {
                                    $single_cat = is_string($single_cat) ? (string)$term_id_map[(int)$single_cat] : $term_id_map[(int)$single_cat];
                                }
                            }
                        } elseif (is_numeric($setting) && isset($term_id_map[(int)$setting])) {
                            $setting = is_string($setting) ? (string)$term_id_map[(int)$setting] : $term_id_map[(int)$setting];
                        }
                    }

                    // Repeater lists (e.g. stories_list, slides, icons, banners, tabs, category_tabs, items)
                    if (is_array($setting) && !empty($setting) && isset($setting[0]) && is_array($setting[0])) {
                        foreach ($setting as &$repeater_item) {
                            if (is_array($repeater_item)) {
                                foreach ($repeater_item as $rkey => &$rval) {
                                    // Media control inside repeater
                                    if (is_array($rval) && isset($rval['id']) && is_numeric($rval['id'])) {
                                        $old_id = (int)$rval['id'];
                                        if (isset($id_map[$old_id])) {
                                            $new_id = $id_map[$old_id];
                                            $rval['id'] = $new_id;
                                            $new_url = wp_get_attachment_url($new_id);
                                            if ($new_url) {
                                                $rval['url'] = $new_url;
                                            }
                                        }
                                    }

                                    // Category / Term ID inside repeater item (e.g. category tabs)
                                    if (!empty($term_id_map) && in_array($rkey, $category_control_keys, true)) {
                                        if (is_array($rval)) {
                                            foreach ($rval as &$s_cat) {
                                                if (is_numeric($s_cat) && isset($term_id_map[(int)$s_cat])) {
                                                    $s_cat = is_string($s_cat) ? (string)$term_id_map[(int)$s_cat] : $term_id_map[(int)$s_cat];
                                                }
                                            }
                                        } elseif (is_numeric($rval) && isset($term_id_map[(int)$rval])) {
                                            $rval = is_string($rval) ? (string)$term_id_map[(int)$rval] : $term_id_map[(int)$rval];
                                        }
                                    }
                                }
                            }
                        }
                    }
                }
            }

            // Check inner elements
            if (isset($el['elements']) && is_array($el['elements'])) {
                $this->recursive_remap_elementor_ids($el['elements'], $id_map, $term_id_map);
            }
        }
    }

    /**
     * Synchronize Elementor Widgets colors on front page and other pages with the active demo palette
     *
     * @param string $demo_slug
     * @param int|null $target_page_id
     * @return bool
     */
    public static function sync_elementor_colors_to_demo($demo_slug = '', $target_page_id = null) {
        if (empty($demo_slug)) {
            $demo_slug = get_transient('dakhl_active_demo_profile');
        }
        if (empty($demo_slug)) {
            $opts = get_option('dakhl_theme_options', []);
            $demo_slug = isset($opts['active_demo_slug']) ? $opts['active_demo_slug'] : 'mobile-accessories';
        }

        // 1. Resolve Demo Palette Colors
        $primary   = '#0284c7';
        $secondary = '#0369a1';
        $accent    = '#38bdf8';

        $local_json = get_template_directory() . '/inc/demos/' . $demo_slug . '/theme-options.json';
        if (file_exists($local_json)) {
            $raw_opts = json_decode(file_get_contents($local_json), true);
            $parsed_opts = isset($raw_opts['options']) ? $raw_opts['options'] : $raw_opts;
            if (!empty($parsed_opts['primary_color'])) {
                $primary = $parsed_opts['primary_color'];
            }
            if (!empty($parsed_opts['secondary_color'])) {
                $secondary = $parsed_opts['secondary_color'];
            }
            if (!empty($parsed_opts['accent_color'])) {
                $accent = $parsed_opts['accent_color'];
            }
        } else {
            $demos = self::get_available_demos();
            if (isset($demos[$demo_slug]['color'])) {
                $primary = $demos[$demo_slug]['color'];
            }
        }

        // Synchronize dakhl_theme_options with active demo palette
        $theme_opts = get_option('dakhl_theme_options', []);
        if (!is_array($theme_opts)) {
            $theme_opts = [];
        }
        $theme_opts['primary_color']                    = $primary;
        $theme_opts['secondary_color']                  = $secondary;
        $theme_opts['accent_color']                     = $accent;
        $theme_opts['footer_desktop_accent_color']      = $primary;
        $theme_opts['pwa_theme_color']                  = $primary;
        $theme_opts['header_category_btn_bg']           = $primary;
        $theme_opts['header_menu_accent_color']         = $primary;
        $theme_opts['header_logo_badge_color']          = $primary;
        $theme_opts['mobile_header_primary_color']      = $primary;
        $theme_opts['mobile_bottom_nav_active_color']   = $primary;
        $theme_opts['active_demo_slug']                 = $demo_slug;

        $gradient_map = [
            'smart-wearables'    => 'emerald',
            'gaming'             => 'cyber',
            'computer-office'    => 'ocean',
            'content-creation'   => 'sunset',
            'phones'             => 'ruby',
            'mobile-accessories' => 'aurora',
            'skincare'           => 'rose',
            'cosmetics'          => 'coral',
            'perfume'            => 'amber',
            'haircare'           => 'teal',
            'supplements'        => 'lime',
            'women-loungewear'   => 'orchid',
            'streetwear'         => 'charcoal',
            'jewelry-accessories'=> 'bronze',
            'bags-shoes'         => 'indigo',
            'scarves-hats'       => 'violet',
            'socks'              => 'tangerine',
            'home-decor'         => 'earth',
            'organizers'         => 'cyan',
            'kitchen-appliances' => 'crimson',
            'mugs-ceramics'      => 'ochre',
            'lighting-led'       => 'galaxy',
            'petshop'            => 'honey',
            'stationery'         => 'lavender',
            'books-boardgames'   => 'oxford',
            'camping'            => 'forest',
            'home-fitness'       => 'aqua',
            'car-accessories'    => 'carbon',
            'coffee-tea'         => 'espresso',
            'organic-food'       => 'olive',
        ];
        if (!empty($parsed_opts['mega_menu_banner_gradient'])) {
            $theme_opts['mega_menu_banner_gradient'] = $parsed_opts['mega_menu_banner_gradient'];
        } else {
            $theme_opts['mega_menu_banner_gradient'] = $gradient_map[$demo_slug] ?? 'theme';
        }
        update_option('dakhl_theme_options', $theme_opts);

        // 2. Identify Target Pages (Front page & Home pages)
        $pages_to_sync = [];
        if (!empty($target_page_id)) {
            $pages_to_sync[] = (int)$target_page_id;
        } else {
            $front_id = (int)get_option('page_on_front');
            if ($front_id > 0) {
                $pages_to_sync[] = $front_id;
            }
            $home_candidates = ['صفحه اصلی', 'خانه', 'Home'];
            foreach ($home_candidates as $title) {
                $p = get_page_by_title($title);
                if ($p && !in_array($p->ID, $pages_to_sync, true)) {
                    $pages_to_sync[] = (int)$p->ID;
                }
            }
        }

        if (empty($pages_to_sync)) {
            return false;
        }

        // Known previous demo colors to replace
        $replace_colors = [
            '#db0000' => $primary,
            '#d80000' => $secondary,
            '#ef4056' => $primary,
            '#e11d48' => $primary,
            '#d6004c' => $primary,
            '#e60049' => $primary,
            '#ef4444' => $primary,
            '#f43f5e' => $accent,
            '#db2777' => $primary,
            '#7895a7' => $primary,
        ];

        $updated_any = false;

        foreach ($pages_to_sync as $pid) {
            $meta_raw = get_post_meta($pid, '_elementor_data', true);
            if (empty($meta_raw) || !is_string($meta_raw)) {
                continue;
            }

            $elements = json_decode($meta_raw, true);
            if (!is_array($elements) || json_last_error() !== JSON_ERROR_NONE) {
                continue;
            }

            self::traverse_and_update_widget_colors($elements, $primary, $secondary, $accent, $replace_colors);

            $new_json = json_encode($elements, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            update_post_meta($pid, '_elementor_data', wp_slash($new_json));
            $updated_any = true;
        }

        // 3. Purge Elementor CSS cache
        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }

        // 4. Regenerate CSS files for synced pages
        if (class_exists('\Elementor\Core\Files\CSS\Post')) {
            foreach ($pages_to_sync as $pid) {
                $post_css = new \Elementor\Core\Files\CSS\Post($pid);
                $post_css->update();
            }
        }

        if (class_exists('\Dakhl\Core\PageCache')) {
            \Dakhl\Core\PageCache::purge_all();
        }

        return $updated_any;
    }

    /**
     * Recursively traverse Elementor elements and update widget colors
     */
    private static function traverse_and_update_widget_colors(&$elements, $primary, $secondary, $accent, $replace_colors) {
        if (!is_array($elements)) {
            return;
        }

        foreach ($elements as &$el) {
            if (!is_array($el)) {
                continue;
            }

            $widget_type = isset($el['widgetType']) ? $el['widgetType'] : (isset($el['elType']) ? $el['elType'] : '');

            if (isset($el['settings']) && is_array($el['settings'])) {
                // Specific widget logic
                if ($widget_type === 'dakhl-product-carousel') {
                    $el['settings']['main_bg_color'] = $primary;
                    $el['settings']['header_icon_bg'] = $secondary;
                    if (isset($el['settings']['product_discount_badge_bg'])) {
                        $el['settings']['product_discount_badge_bg'] = $primary;
                    }
                } elseif ($widget_type === 'dakhl-category-tabs-products') {
                    if (isset($el['settings']['tab_active_color'])) {
                        $el['settings']['tab_active_color'] = $primary;
                    }
                } elseif ($widget_type === 'dakhl-product-bundle-hotspot') {
                    if (isset($el['settings']['header_title_color'])) {
                        $el['settings']['header_title_color'] = $primary;
                    }
                    if (isset($el['settings']['active_indicator_color'])) {
                        $el['settings']['active_indicator_color'] = $primary;
                    }
                    if (isset($el['settings']['buy_btn_bg'])) {
                        $el['settings']['buy_btn_bg'] = $primary;
                    }
                } elseif ($widget_type === 'dakhl-ranked-category-tabs') {
                    if (isset($el['settings']['title_highlight_color'])) {
                        $el['settings']['title_highlight_color'] = $primary;
                    }
                    if (isset($el['settings']['divider_accent_color'])) {
                        $el['settings']['divider_accent_color'] = $primary;
                    }
                    if (isset($el['settings']['accent_bar_color'])) {
                        $el['settings']['accent_bar_color'] = $primary;
                    }
                    if (isset($el['settings']['accent_arc_color'])) {
                        $el['settings']['accent_arc_color'] = $primary;
                    }
                    if (isset($el['settings']['discount_pill_bg'])) {
                        $el['settings']['discount_pill_bg'] = $primary;
                    }
                    if (isset($el['settings']['rank_color'])) {
                        $el['settings']['rank_color'] = $primary;
                    }
                    // Clear hardcoded pink sale card colors so dynamic CSS color-mix adapts to demo primary
                    if (isset($el['settings']['sale_card_bg_start']) && in_array(strtolower(trim($el['settings']['sale_card_bg_start'])), ['#feeef3', '#fff1f2', '#fdf2f8'])) {
                        unset($el['settings']['sale_card_bg_start']);
                    }
                    if (isset($el['settings']['sale_card_bg_end']) && in_array(strtolower(trim($el['settings']['sale_card_bg_end'])), ['#ffffff', '#fff'])) {
                        unset($el['settings']['sale_card_bg_end']);
                    }
                    if (isset($el['settings']['sale_card_border']) && in_array(strtolower(trim($el['settings']['sale_card_border'])), ['#fcd9e5', '#fecdd3', '#fbcfe8'])) {
                        unset($el['settings']['sale_card_border']);
                    }
                } elseif ($widget_type === 'dakhl-triple-category-box') {
                    if (isset($el['settings']['sale_cell_border_color']) && strpos(strtolower($el['settings']['sale_cell_border_color']), '244, 63, 94') !== false) {
                        unset($el['settings']['sale_cell_border_color']);
                    }
                } elseif ($widget_type === 'dakhl-video-slider') {
                    if (isset($el['settings']['story_ring_color_1'])) {
                        $el['settings']['story_ring_color_1'] = $primary;
                    }
                    if (isset($el['settings']['story_ring_color_2'])) {
                        $c2_lower = strtolower(trim($el['settings']['story_ring_color_2']));
                        if (in_array($c2_lower, ['#8b5cf6', '#ec4899', '#f43f5e', ''])) {
                            unset($el['settings']['story_ring_color_2']);
                        }
                    }
                } elseif ($widget_type === 'dakhl-articles-bento') {
                    if (isset($el['settings']['color_title_highlight'])) {
                        $el['settings']['color_title_highlight'] = $primary;
                    }
                    if (isset($el['settings']['title_highlight_color'])) {
                        $el['settings']['title_highlight_color'] = $primary;
                    }
                    if (isset($el['settings']['color_accent_bar'])) {
                        $el['settings']['color_accent_bar'] = $primary;
                    }
                    if (isset($el['settings']['accent_bar_color'])) {
                        $el['settings']['accent_bar_color'] = $primary;
                    }
                    if (isset($el['settings']['btn_bg_color'])) {
                        $el['settings']['btn_bg_color'] = $primary;
                    }
                    if (isset($el['settings']['header_btn_bg'])) {
                        $el['settings']['header_btn_bg'] = $primary;
                    }
                } elseif ($widget_type === 'dakhl-category-products') {
                    if (isset($el['settings']['see_all_color'])) {
                        $el['settings']['see_all_color'] = $primary;
                    }
                    if (isset($el['settings']['discount_badge_bg'])) {
                        $el['settings']['discount_badge_bg'] = $primary;
                    }
                } elseif ($widget_type === 'dakhl-multi-row-products') {
                    if (isset($el['settings']['rank_bg_color'])) {
                        $el['settings']['rank_bg_color'] = $primary;
                    }
                } elseif ($widget_type === 'dakhl-brand-capsules') {
                    if (isset($el['settings']['see_all_color'])) {
                        $el['settings']['see_all_color'] = $primary;
                    }
                } elseif ($widget_type === 'dakhl-story') {
                    if (isset($el['settings']['ring_color_1'])) {
                        $el['settings']['ring_color_1'] = $primary;
                    }
                }

                // Generic replace of known demo color hexes
                foreach ($el['settings'] as $k => &$v) {
                    if (is_string($v)) {
                        $v_clean = strtolower(trim($v));
                        if (isset($replace_colors[$v_clean])) {
                            $v = $replace_colors[$v_clean];
                        }
                    }
                }
            }

            if (isset($el['elements']) && is_array($el['elements'])) {
                self::traverse_and_update_widget_colors($el['elements'], $primary, $secondary, $accent, $replace_colors);
            }
        }
    }
}

