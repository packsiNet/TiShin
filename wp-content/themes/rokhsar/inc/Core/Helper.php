<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Helper Utilities Class for Dakhl Theme
 * Includes Solid Style SVG Icons & Option Getters
 */
class Helper {

    /**
     * Check if Dakhl theme license is active
     * 
     * @return bool
     */
    public static function is_license_active() {
        if (defined('DAKHL_IS_LICENSE_ACTIVE')) {
            return (bool) DAKHL_IS_LICENSE_ACTIVE;
        }

        $is_active = false;
        return apply_filters('dakhl_is_license_active', $is_active);
    }

    /**
     * Get theme option value with default fallback
     * 
     * @param string $key
     * @param mixed $default
     * @return mixed
     */
    public static function get_option($key, $default = '') {
        $options = get_option('dakhl_theme_options', []);
        
        if (isset($options[$key]) && $options[$key] !== '') {
            return $options[$key];
        }

        $defaults = self::get_default_options();
        return isset($defaults[$key]) ? $defaults[$key] : $default;
    }

    public static function storefront_menu($menu_class = '') {
        $links = [__('خانه', 'dakhl') => home_url('/')];
        if (function_exists('wc_get_page_permalink')) {
            $links[__('فروشگاه', 'dakhl')] = wc_get_page_permalink('shop');
            $links[__('سبد خرید', 'dakhl')] = wc_get_cart_url();
            $links[__('حساب کاربری', 'dakhl')] = wc_get_page_permalink('myaccount');
            $links[__('رهگیری مرسوله', 'dakhl')] = PostTracking::get_tracking_page_url();
        }

        echo '<ul class="' . esc_attr($menu_class) . '">';
        foreach ($links as $label => $url) {
            echo '<li class="menu-item"><a href="' . esc_url($url) . '">' . esc_html($label) . '</a></li>';
        }
        echo '</ul>';
    }

    /**
     * Fix corrupted newlines (e.g. nn or rnrn) caused by stripslashes on JSON strings
     * and normalize literal escaped newlines.
     *
     * @param string $text
     * @return string
     */
    public static function fix_newlines($text) {
        if (!is_string($text) || $text === '') {
            return $text;
        }

        // Replace literal escaped \r\n, \r, \n if present
        $text = str_replace(["\\r\\n", "\\r", "\\n"], "\n", $text);

        // Normalize CRLF and CR to standard LF
        $text = str_replace(["\r\n", "\r"], "\n", $text);

        // Fix stripped newlines (rnrn, rn, nn) between non-Latin characters or boundaries
        $pattern = '/(?<=[^\x{0041}-\x{005A}\x{0061}-\x{007A}0-9_]|^)\s*(?:rnrn|rn|nn)+\s*(?=[^\x{0041}-\x{005A}\x{0061}-\x{007A}0-9_]|$)/u';
        $text = preg_replace($pattern, "\n\n", $text);

        return $text;
    }

    /**
     * Recursively fix newlines in repeater arrays
     *
     * @param array $items
     * @return array
     */
    public static function fix_repeater_newlines($items) {
        if (!is_array($items)) {
            return $items;
        }

        foreach ($items as $k => $v) {
            if (is_array($v)) {
                $items[$k] = self::fix_repeater_newlines($v);
            } elseif (is_string($v)) {
                $items[$k] = self::fix_newlines($v);
            }
        }

        return $items;
    }

    /**
     * Safely and robustly decode JSON data, even if corrupted by WordPress magic_quotes (e.g. \')
     * or multiple escaping layers.
     *
     * @param mixed $json
     * @return array
     */
    public static function safe_json_decode($json) {
        if (is_array($json)) {
            return $json;
        }
        if (empty($json) || !is_string($json)) {
            return [];
        }
        $decoded = json_decode($json, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        // Fix invalid JSON single quote escape \' without touching valid escapes like \"
        $fixed = str_replace("\'", "'", $json);
        $decoded = json_decode($fixed, true);
        if (is_array($decoded)) {
            return $decoded;
        }
        // Fallback to wp_unslash
        $decoded = json_decode(wp_unslash($json), true);
        if (is_array($decoded)) {
            return $decoded;
        }
        // Fallback to stripslashes
        $decoded = json_decode(stripslashes($json), true);
        if (is_array($decoded)) {
            return $decoded;
        }
        return [];
    }

    /**
     * Clean and normalize badge HTML/script snippets (e.g. Enamad, Samandehi, Zibal)
     * Auto-fixes common copy-paste typos: malformed tags (<"a), unclosed attribute quotes (rel="noopener>, alt=" />),
     * and trims whitespace in URLs.
     *
     * @param string $html
     * @return string
     */
    public static function clean_badge_html($html) {
        if (!is_string($html) || trim($html) === '') {
            return '';
        }
        $h = trim($html);
        
        // 1. Fix malformed opening tags like <"a, <'a, <\a, < a
        $h = preg_replace('/<["\'\\\\\s]+([a-zA-Z0-9]+)/i', '<$1', $h);
        
        // 2. Fix malformed closing tags like </a >, </a   >
        $h = preg_replace('/<\/([a-zA-Z0-9]+)\s+>/i', '</$1>', $h);
        
        // 3. Fix unclosed attribute quotes before tag closing > or />:
        $h = preg_replace('/\balt=["\']\s*(\/?>)/i', 'alt="" $1', $h);
        $h = preg_replace('/\b([a-zA-Z\-]+)=([\'"])\s+([a-zA-Z\-]+=)/i', '$1="" $3', $h);
        $h = preg_replace('/=([\'"])([^>"\']*?)\s*(\/?>)/i', '=$1$2$1$3', $h);

        // 4. Trim leading/trailing whitespace inside quotes for href/src
        $h = preg_replace_callback('/(href|src)=([\'"])\s*([^\'"]+?)\s*([\'"])/i', function($m) {
            return $m[1] . '=' . $m[2] . trim($m[3]) . $m[4];
        }, $h);

        return $h;
    }

    /**
     * Default options map for Dakhl theme
     * 
     * @return array
     */
    public static function get_default_options() {
        return [
            // تنظیمات همکاری در فروش
            'affiliate_enable'          => '1',
            'affiliate_rate'            => '10',
            'affiliate_cookie_days'     => '30',
            'affiliate_min_payout'      => '100000',
            'affiliate_allow_self'      => '0',

            // تنظیمات سیستم تیکتینگ و پشتیبانی پیشرفته
            'ticketing_enable'            => '1',
            'ticketing_dashboard_card'    => '1',
            'ticketing_preset'            => 'ocean',
            'ticketing_accent_color'      => '#0ea5e9',
            'ticketing_user_bubble_bg'    => '#0ea5e9',
            'ticketing_user_bubble_txt'   => '#ffffff',
            'ticketing_admin_bubble_bg'   => '#f1f5f9',
            'ticketing_admin_bubble_txt'  => '#0f172a',
            'ticketing_bubble_radius'     => '18',
            'ticketing_max_file_size'     => '10',
            'ticketing_notify_admin'      => '1',
            'ticketing_notify_user'       => '1',
            'ticketing_departments'       => "support:پشتیبانی فنی\nsales:واحد مالی و فروش\norders:پیگیری سفارشات و ارسال\ngeneral:مشاوره خرید و امور عمومی",
            'ticketing_canned_responses'  => "سلام و درود:سلام و احترام،\nدرخواست شما با موفقیت بررسی گردید.\nارجاع به بخش فنی:سلام و درود،\nموضوع به کارشناس فنی ارجاع داده شد و پس از بررسی، نتیجه خدمت شما اعلام خواهد شد.\nدرخواست اطلاعات تکمیلی:سلام و درود،\nجهت بررسی دقیق‌تر موضوع، لطفاً تصویر خطا یا اطلاعات تکمیلی بیشتری ارسال فرمایید.\nحل مشکل و بستن:سلام و احترام،\nمشکل مطرح‌شده برطرف گردید. در صورت وجود هرگونه سوال دیگر، در خدمت شما هستیم.",

            // Header Options
            'header_style'              => 'style-1',
            'header_bg_color'           => 'rgba(255, 255, 255, 0.9)',
            'header_text_color'         => '#1f2937',
            'header_padding_top'        => '10',
            'header_padding_bottom'     => '10',
            'header_border_bottom'      => '1',
            'header_logo_type'          => 'text',
            'header_logo_text'          => 'نیکان‌شاپ',
            'header_logo_badge'         => 'N',
            'header_logo_badge_color'   => '#FFB800',
            'header_logo_image'         => '',
            'header_logo_height'        => '48',
            'header_search_placeholder' => 'جستجو در بین محصولات و مطالب...',
            'header_show_search'        => '1',
            'header_search_enable_banner'  => '1',
            'header_search_banner_image'   => '',
            'header_search_banner_url'     => '#',
            'header_search_enable_popular' => '1',
            'header_search_popular_keywords' => 'گوشی و موبایل, آیفون, اپل واچ, مک بوک سری ۸',
            'header_show_cart'          => '1',
            'header_cart_icon'          => 'cart',
            'header_show_phone'         => '1',
            'header_phone_number'       => '021-12345678',
            'header_phone_icon'         => 'phone',
            'header_show_user_panel'    => '1',
            'header_user_btn_text'      => 'ورود',
            'header_user_btn_url'       => '#',
            'header_user_icon'          => 'user',
            'header_sticky'             => '1',
            'header_blur_effect'        => '1',
            'header_push_content'       => '0',

            // Top Announcement / Promo Bar Options (GIF / Animated Text)
            'header_topbar_enable'         => '0',
            'header_topbar_type'           => 'gif', // 'gif', 'text'
            'header_topbar_image'          => '',
            'header_topbar_image_mobile'   => '',
            'header_topbar_height_desktop' => '55',
            'header_topbar_height_mobile'  => '45',
            'header_topbar_text'           => 'تخفیف ۴۵۰ هزار تومانی | تا ۹۹٪ تخفیف + ارسال رایگان',
            'header_topbar_badge_text'     => '🔥 پیشنهاد شگفت‌انگیز',
            'header_topbar_btn_text'       => 'مشاهده تخفیف‌ها >',
            'header_topbar_url'            => '#',
            'header_topbar_target'         => '_self', // '_self', '_blank'
            'header_topbar_animation'      => 'shimmer', // 'shimmer', 'marquee', 'pulse', 'slide', 'bounce', 'static'
            'header_topbar_bg_color'       => '#ef394e',
            'header_topbar_text_color'     => '#ffffff',
            'header_topbar_badge_bg'       => 'rgba(255, 255, 255, 0.2)',
            'header_topbar_badge_color'    => '#ffffff',
            'header_topbar_dismissible'    => '1',
            'header_topbar_display_pages'  => 'all', // 'all', 'home_only', 'shop_only'

            // Navigation & Menu Options
            'header_menu_hover_style'   => 'line', // 'line', 'capsule', 'glow'
            'header_menu_accent_color'  => '#FFB800',
            'header_category_btn_bg'    => '#008060',
            'header_category_btn_color' => '#ffffff',
            'header_category_btn_icon'  => 'category',
            'header_category_btn_style' => 'minimal', // 'minimal', 'capsule', 'outline'

            // Mega Menu Options
            'mega_menu_columns'         => '4',
            'mega_menu_style'           => 'glass', // 'glass', 'solid'
            'mega_menu_tab_accent_color'=> '#FFB800',
            'mega_menu_compact_mode'    => '1',
            'mega_menu_banner_enable'   => '',
            'mega_menu_banner_type'     => 'gradient_card', // 'gradient_card', 'image_banner'
            'mega_menu_banner_gradient' => 'theme', // 'theme', 'gold', 'aurora', 'cyber', 'emerald', 'ocean', 'sunset', 'ruby', 'obsidian', 'custom'
            'mega_menu_banner_custom_gradient' => '',
            'mega_menu_banner_title'    => 'فروش ویژه فصل',
            'mega_menu_banner_subtitle' => 'تا ۷۰٪ تخفیف روی کالاهای منتخب',
            'mega_menu_banner_link_text'=> 'مشاهده محصولات',
            'mega_menu_banner_link_url' => '#',
            'mega_menu_banner_image'    => '',
            'mega_menu_banner_image_url'=> '#',

            // Mobile Options
            'mobile_show_bottom_bar'                => '1',
            'mobile_bottom_nav_display_mode'        => 'all',
            'mobile_bottom_nav_specific_pages'      => '',
            'mobile_bottom_nav_hide_on_product'     => '1',
            'mobile_bottom_nav_hide_on_cart_checkout' => '0',
            'mobile_bottom_nav_style'               => 'style-1', // style-1 (کلاسیک و استاندارد), style-2 (مینیمال در یک خط با بج پشتیبانی)
            'mobile_bottom_nav_show_labels'         => '1',
            'mobile_bottom_nav_theme'               => 'default', // default, dark, glass, custom
            'mobile_bottom_nav_bg_color'            => '#ffffff',
            'mobile_bottom_nav_text_color'          => '#64748b',
            'mobile_bottom_nav_active_color'        => '#0f172a',
            'mobile_bottom_nav_badge_color'         => '#ef4444',
            'mobile_bottom_nav_badge_style'         => 'dot', // dot, count
            'mobile_bottom_nav_items'               => json_encode([
                [
                    'title'       => 'خانه',
                    'link'        => '[home]',
                    'icon_type'   => 'icon',
                    'icon'        => 'home',
                    'image'       => '',
                    'badge'       => 'none',
                    'active_rule' => 'home',
                ],
                [
                    'title'       => 'دسته‌بندی',
                    'link'        => '[shop]',
                    'icon_type'   => 'icon',
                    'icon'        => 'category',
                    'image'       => '',
                    'badge'       => 'none',
                    'active_rule' => 'shop',
                ],
                [
                    'title'       => 'سبد خرید',
                    'link'        => '[cart]',
                    'icon_type'   => 'icon',
                    'icon'        => 'buy',
                    'image'       => '',
                    'badge'       => 'cart_count',
                    'active_rule' => 'cart',
                ],
                [
                    'title'       => 'حساب کاربری',
                    'link'        => '[account]',
                    'icon_type'   => 'icon',
                    'icon'        => 'profile',
                    'image'       => '',
                    'badge'       => 'none',
                    'active_rule' => 'account',
                ],
            ], JSON_UNESCAPED_UNICODE),
            'mobile_header_services_enable' => '1',
            'mobile_header_search'          => '1',
            'mobile_header_primary_color'   => '#ef4444',
            'mobile_header_menu_icon'       => 'menu',
            'mobile_header_services_items'  => json_encode([
                ['title' => 'سرویس‌ها', 'icon_type' => 'icon', 'icon' => 'fi-sr-apps', 'image' => '', 'link' => '#', 'is_primary' => '0'],
                ['title' => 'فروشگاه', 'icon_type' => 'icon', 'icon' => 'fi-sr-shop', 'image' => '', 'link' => '/', 'is_primary' => '1'],
                ['title' => 'سوپرمارکت', 'icon_type' => 'icon', 'icon' => 'fi-sr-shopping-cart', 'image' => '', 'link' => '#', 'is_primary' => '0'],
                ['title' => 'طلا و نقره', 'icon_type' => 'icon', 'icon' => 'fi-sr-gem', 'image' => '', 'link' => '#', 'is_primary' => '0'],
                ['title' => 'تخفیف‌ها', 'icon_type' => 'icon', 'icon' => 'discount', 'image' => '', 'link' => '#', 'is_primary' => '0'],
                ['title' => 'بلیط', 'icon_type' => 'icon', 'icon' => 'ticket', 'image' => '', 'link' => '#', 'is_primary' => '0'],
                ['title' => 'گیمینگ', 'icon_type' => 'icon', 'icon' => 'fi-sr-gamepad', 'image' => '', 'link' => '#', 'is_primary' => '0'],
                ['title' => 'موبایل', 'icon_type' => 'icon', 'icon' => 'fi-sr-smartphone', 'image' => '', 'link' => '#', 'is_primary' => '0'],
                ['title' => 'دسته‌بندی', 'icon_type' => 'icon', 'icon' => 'category', 'image' => '', 'link' => '#', 'is_primary' => '0'],
            ], JSON_UNESCAPED_UNICODE),

            // Mobile Search Bar & Overlay Options
            'mobile_search_placeholder_text'=> 'جستجو در',
            'mobile_search_show_logo'       => '1',
            'mobile_search_logo_img'        => '',
            'mobile_search_logo_height'     => '20',
            'mobile_search_banner_image'    => '',
            'mobile_search_banner_url'      => '#',
            'mobile_search_popular_tags'    => json_encode([
                ['title' => 'آیفون ۱۷ پرومکس', 'link' => '/?s=آیفون+۱۷+پرومکس&post_type=product'],
                ['title' => 'شیائومی', 'link' => '/?s=شیائومی&post_type=product'],
                ['title' => 'جامدادی', 'link' => '/?s=جامدادی&post_type=product'],
                ['title' => 'A26', 'link' => '/?s=A26&post_type=product'],
            ], JSON_UNESCAPED_UNICODE),

            // Mobile Drawer Socials Options
            'mobile_drawer_socials_enable'  => '1',
            'mobile_drawer_socials_title'   => 'ما رو در شبکه‌های اجتماعی دنبال کنید',
            'mobile_drawer_socials_gradient'=> 'default',
            'mobile_drawer_socials_bg'      => '#f1f5f9',
            'mobile_drawer_socials_items'   => json_encode([
                ['title' => 'اینستاگرام', 'icon' => 'instagram', 'url' => '#', 'color' => '#E1306C'],
                ['title' => 'توییتر / X', 'icon' => 'twitter', 'url' => '#', 'color' => '#1DA1F2'],
                ['title' => 'تلگرام', 'icon' => 'telegram', 'url' => '#', 'color' => '#2AABEE'],
            ], JSON_UNESCAPED_UNICODE),

            // Login / Auth Options
            'auth_enable_sms'           => '1',
            'auth_terms_enable'         => '1',
            'auth_terms_page_id'        => '7471',
            'auth_terms_text'           => 'با ورود یا ثبت‌نام، <a href="%s" target="_blank" rel="noopener noreferrer">قوانین و مقررات</a> سایت را می‌پذیرید.',
            'auth_sms_provider'         => 'melipayamak',
            'auth_pattern_code'         => '',
            'auth_melipayamak_username' => '',
            'auth_melipayamak_password' => '',
            'auth_ippanel_username'     => '',
            'auth_ippanel_password'     => '',
            'auth_ippanel_apikey'       => '',
            'auth_ippanel_from'         => '+983000505',
            'auth_ippanel_pattern'      => '',
            'auth_ippanel_param'        => 'code',
            'auth_onlinepayamak_apikey'   => '',
            'auth_onlinepayamak_template' => '',
            'auth_onlinepayamak_param'    => 'token',
            'auth_onlinepayamak_type'     => 'sms',
            'auth_onlinepayamak_sender'   => '',

            // Custom Login URL / Hide WP-Login (WPS Hide Login Native)
            'custom_login_enable'                       => '0',
            'custom_login_slug'                         => 'my-login',
            'custom_login_redirect_slug'                => '404',
            'custom_login_disable_wp_admin_redirect'    => '1',

            // Footer Desktop & Mobile Options
            'footer_copyright'                  => 'تمامی حقوق مادی و معنوی برای این وب‌سایت محفوظ است.',
            'footer_desktop_accent_color'       => '',
            'footer_desktop_btn_color'          => '#ffffff',
            'footer_desktop_bg_color'           => '#ffffff',
            'footer_desktop_custom_logo'        => '0',
            'footer_desktop_logo_img'           => '',
            'footer_desktop_logo_height'        => '30',
            'footer_desktop_phone_text'         => 'تلفن پشتیبانی: ۶۱۹۳۰۰۰۰ - ۰۲۱',
            'footer_desktop_hours_text'         => '۷ روز هفته، ۲۴ ساعته پاسخگوی شما هستیم',
            'footer_desktop_back_to_top_enable' => '1',
            'footer_desktop_back_to_top_text'   => 'بازگشت به بالا',
            'footer_desktop_features_enable'    => '1',
            'footer_desktop_features_hover_color' => '#ef4056',
            'footer_desktop_features_items'     => json_encode([
                ['title' => 'امکان تحویل اکسپرس', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-truck-side', 'image' => ''],
                ['title' => '۷ روز هفته، ۲۴ ساعته', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-headset', 'image' => ''],
                ['title' => 'امکان پرداخت در محل', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-credit-card', 'image' => ''],
                ['title' => 'هفت روز ضمانت بازگشت کالا', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-undo', 'image' => ''],
                ['title' => 'ضمانت اصل بودن کالا', 'link' => '#', 'icon_type' => 'icon', 'icon' => 'fi-sr-shield-check', 'image' => ''],
            ], JSON_UNESCAPED_UNICODE),
            'footer_desktop_newsletter_enable'  => '1',
            'footer_desktop_social_title'       => 'همراه ما باشید!',
            'footer_desktop_social_items'       => json_encode([
                ['title' => 'اینستاگرام', 'url' => 'https://instagram.com', 'icon' => 'instagram', 'color' => '#E1306C'],
                ['title' => 'توییتر / X', 'url' => 'https://twitter.com', 'icon' => 'twitter', 'color' => '#1DA1F2'],
                ['title' => 'لینکدین', 'url' => 'https://linkedin.com', 'icon' => 'linkedin', 'color' => '#0A66C2'],
                ['title' => 'یوتیوب', 'url' => 'https://youtube.com', 'icon' => 'youtube', 'color' => '#FF0000'],
            ], JSON_UNESCAPED_UNICODE),
            'footer_desktop_newsletter_title'   => 'با ثبت ایمیل، از جدیدترین تخفیف‌ها باخبر شوید',
            'footer_desktop_badges_enable'      => '1',
            'footer_desktop_badges_items'       => json_encode([
                ['title' => 'اینماد', 'type' => 'html', 'html' => '', 'image' => '', 'link' => ''],
                ['title' => 'ساماندهی', 'type' => 'html', 'html' => '', 'image' => '', 'link' => ''],
                ['title' => 'عضو اتحادیه کسب‌وکارهای مجازی', 'type' => 'html', 'html' => '', 'image' => '', 'link' => ''],
            ], JSON_UNESCAPED_UNICODE),
            'footer_desktop_seo_enable'         => '1',
            'footer_desktop_seo_title'          => 'فروشگاه اینترنتی، بررسی، انتخاب و خرید آنلاین',
            'footer_desktop_seo_text'           => 'یک خرید اینترنتی مطمئن، نیازمند فروشگاهی است که بتواند کالاهایی متنوع، باکیفیت و دارای قیمت مناسب را در مدت زمانی کوتاه به دست مشتریان خود برساند و ضمانت بازگشت کالا هم داشته باشد؛ ویژگی‌هایی که فروشگاه ما سال‌هاست بر روی آن‌ها کار کرده و توانسته از این طریق مشتریان ثابت خود را داشته باشد.',
            'footer_mobile_contact_enable'      => '1',
            'footer_mobile_contact_title'       => 'تماس با پشتیبانی',
            'footer_mobile_contact_subtitle'    => '۷ روز هفته، ۲۴ ساعت',
            'footer_mobile_contact_phone'       => '02161930000',
            'footer_mobile_contact_btn_text'    => 'تماس',
            'footer_mobile_accordion_enable'    => '1',

            // Invoice Builder Pro Options (فاکتور ساز اختصاصی و رسمی)
            'invoice_enable'                    => '1',
            'invoice_shop_name'                 => '',
            'invoice_shop_label'                => '',
            'invoice_shop_logo'                 => '',
            'invoice_shop_state'                => 'تهران',
            'invoice_shop_city'                 => 'تهران',
            'invoice_shop_address'              => '',
            'invoice_shop_postcode'             => '',
            'invoice_shop_email'                => '',
            'invoice_shop_phone'                => '',
            'invoice_shop_economic_code'        => '',
            'invoice_shop_reg_number'           => '',
            'invoice_paper_size'                => 'A4',
            'invoice_paper_orientation'         => 'portrait',
            'invoice_print_margin'              => '8',
            'invoice_preview_enable'            => '1',
            'invoice_btn_order_list'            => '1',
            'invoice_btn_single_order'          => '1',
            'invoice_btn_bulk_action'           => '1',
            'invoice_btn_thankyou'              => '1',
            'invoice_btn_my_account'            => '1',
            'invoice_checkout_checkbox'         => '0',
            'invoice_checkout_checkbox_label'   => 'درخواست صدور فاکتور رسمی / چاپی',
            'invoice_show_logo'                 => '1',
            'invoice_show_title'                => '1',
            'invoice_title_text'                => 'فاکتور فروش کالا',
            'invoice_show_barcode'              => '1',
            'invoice_show_customer_ncode'       => '1',
            'invoice_ncode_meta_key'            => 'billing_ncode',
            'invoice_show_customer_note'        => '1',
            'invoice_show_product_image'        => '1',
            'invoice_show_total_in_words'       => '1',
            'invoice_show_discount_percent'     => '1',
            'invoice_footer_custom_text'        => "از همراهی شما سپاسگزاریم!\nامیدواریم از خرید خود لذت ببرید. برای اطلاع از تخفیف‌های ویژه به سایت ما سر بزنید.",
            'invoice_show_stamp_signature'      => '0',
            'invoice_stamp_signature_img'       => '',

            // Shipping Label Options (سیستم جامع چاپ برچسب پستی و بارنامه)
            'shipping_label_enable'                 => '1',
            'shipping_label_paper_size'             => '100x150',
            'shipping_label_paper_orientation'      => 'portrait',
            'shipping_label_print_margin'           => '4',
            'shipping_label_preview_enable'         => '1',
            'shipping_label_btn_order_list'         => '1',
            'shipping_label_btn_single_order'       => '1',
            'shipping_label_btn_bulk_action'        => '1',
            'shipping_label_show_logo'              => '1',
            'shipping_label_show_sender_address'    => '1',
            'shipping_label_show_sender_website'    => '1',
            'shipping_label_show_payment_method'    => '1',
            'shipping_label_show_shipping_method'   => '1',
            'shipping_label_show_order_id'          => '1',
            'shipping_label_show_print_date'        => '1',
            'shipping_label_show_customer_note'     => '1',
            'shipping_label_show_barcode'           => '1',
            'shipping_label_sender_name'            => '',
            'shipping_label_sender_address'         => '',
            'shipping_label_sender_postcode'        => '',
            'shipping_label_sender_phone'           => '',
            'shipping_label_sender_email'           => '',
            'shipping_label_sender_website'         => '',
            'shipping_label_sender_logo'            => '',

            // Checkout & Order Fields Options
            'checkout_postcode_required'            => '1',
            'checkout_national_code_enable'         => '1',
            'checkout_national_code_required'       => '1',
            'checkout_plaque_enable'                => '1',
            'checkout_plaque_required'              => '1',
            'checkout_unit_enable'                  => '1',
            'checkout_unit_required'                => '0',
            'checkout_address_required'             => '1',
            'checkout_city_required'                => '1',
            'checkout_name_required'                => '1',

            // Free Shipping Threshold Options
            'free_shipping_threshold_enable'        => '1',
            'free_shipping_threshold_amount'        => '',
            'free_shipping_ignore_discounts'        => '0',

            // Single Product Page Options
            'product_btn_cart_text'             => 'افزودن به سبد خرید',
            'product_btn_variable_text'         => 'انتخاب گزینه‌ها',
            'product_btn_cart_bg'               => '#ef4056',
            'product_btn_cart_color'            => '#ffffff',
            'product_btn_cart_hover_bg'         => '#dc2626',
            'product_btn_specs_text'            => 'مشاهده مشخصات بیشتر',
            'product_btn_specs_color'           => '#3b82f6',
            'product_read_more_text'            => 'مشاهده ادامه معرفی',
            'product_read_less_text'            => 'بستن',
            'product_read_more_color'           => '#64748b',
            'product_guarantees_enable'         => '1',
            'product_guarantee_1_text'          => 'ضمانت اصالت و سلامت کالا',
            'product_guarantee_1_icon'          => 'fi-sr-shield-check',
            'product_guarantee_2_text'          => 'بازگشت کالا تا ۷ روز طبق شرایط مرجوعی',
            'product_guarantee_2_icon'          => 'fi-sr-undo',
            'product_guarantee_3_text'          => 'پشتیبانی و مشاوره تخصصی خرید',
            'product_guarantee_3_icon'          => 'fi-sr-headset',
            'product_guarantee_4_text'          => 'تحویل سریع و اکسپرس سفارشات',
            'product_guarantee_4_icon'          => 'fi-sr-truck-side',
            'product_btn_add_review_text'       => 'افزودن دیدگاه',
            'product_btn_add_review_color'      => '#ef4056',
            'product_btn_submit_review_text'    => 'ثبت دیدگاه',
            'product_btn_submit_review_color'   => '#ef4056',
            'product_rating_stars_color'        => '#ef4056',
            'product_desktop_buy_box_enable'    => '1',
            'product_mobile_sticky_buy_bar'     => '1',
            'product_quantity_input_enable'     => '1',
            'product_video_banner_title'        => 'مشاهده ویدیوی بررسی',
            'product_video_banner_color'        => '#db2777',

            // Social Proof & Persuasive Nudges Options
            'social_proof_enable'               => '1',
            'social_proof_duration'             => '4',
            'social_proof_pause_hover'          => '1',
            'social_proof_dynamic_numbers'      => '1',
            'social_proof_bg_color'             => 'rgba(254, 242, 242, 0.9)',
            'social_proof_text_color'           => '#991b1b',
            'social_proof_border_color'         => 'rgba(254, 202, 202, 0.85)',
            'social_proof_messages'             => "🔥 تنها ۳ عدد در انبار باقیست\n😍 ۷ نفر در حال مشاهده کالا\n🔥 در سبد خرید ۴ نفر قرار دارد\n😍 رضایت کامل خریداران قبلی\n🔥 ارسال فوری برای سفارش امروز\n😍 ۵ خرید موفق در ۲ ساعت اخیر\n🔥 ۷۰٪ موجودی فروش رفته است\n😍 ضمانت ۷ روزه اصالت و بازگشت",

            // Live Sales Toast Popups (صفحه اصلی و داک موبایل)
            'live_sales_enable'                 => '1',
            'live_sales_display_scope'          => 'home',
            'live_sales_interval'               => '12',
            'live_sales_duration'               => '5',
            'live_sales_position'               => 'bottom-left',
            'live_sales_theme'                  => 'sunset',
            'live_sales_bg_custom'              => '',
            'live_sales_border_custom'          => '',
            'live_sales_items'                  => "سارا از تهران 😍 | کیف دوشی چرم طبیعی | | \nرضا از مشهد 🔥 | پالتو زمستانه فوتر کوبیده | | \nمریم از اصفهان 😍 | پلوشرت نخی مردانه | | \nعلی از تبریز 🔥 | نیم‌بوت مردانه چرم | | \nنیلوفر از شیراز 😍 | شال و کلاه بافت پاییزه | | ",

            // Preloader Options
            'preloader_enable'          => '0',
            'preloader_style'           => 'pulse-dot',
            'preloader_bg_color'        => '#000000',
            'preloader_accent_color'    => '#ffffff',
            'preloader_speed'           => 'normal',

            // Network Resilience Shield (سپر پایداری شبکه)
            'national_internet_enable'    => '0',
            'national_internet_mode'      => 'soft',
            'national_internet_timeout'   => '3',
            'national_block_google_fonts' => '1',
            'national_disable_gravatar'   => '1',
            'national_internet_whitelist' => "zarinpal.com\nmellat.ir\nkavenegar.com\npaying.ir\nsamanepay.com\nidpay.ir\nnextpay.org\nzibal.ir\nvandar.io\nsadadpsp.ir\nshaparak.ir",

            // Image Optimizer (بهینه‌ساز تصاویر)
            'webp_enable'                 => '1',
            'webp_quality'                => '80',
            'image_resize_large'          => '1',
            'image_max_width'             => '1920',
            'image_backup_original'       => '0',

            // Turbo Page Cache Engine (کش توربو و سپر دیسک هاست)
            'cache_enable'                => '1',
            'cache_ttl'                   => '10800',
            'cache_max_files'             => '3000',
            'cache_max_size_mb'           => '100',
            'cache_strip_query'           => '1',

            // Custom Codes (CSS, JS, PHP)
            'primary_color'             => '#ec4899',
            'secondary_color'           => '#6366f1',
            'accent_color'              => '#10b981',
            'custom_css'                => '',
            'custom_js_header'          => '',
            'custom_js_footer'          => '',
            'custom_php'                => '',
            'custom_php_enable'         => '1',

            // Custom Typography & Font
            'site_font_type'               => 'vazirmatn',
            'site_custom_font_name'        => '',
            'site_custom_font_woff2'       => '',
            'site_custom_font_woff'        => '',
            'site_custom_font_ttf'         => '',
            'site_custom_font_apply_admin' => '0',
            'site_font_toman_mode'         => 'auto', // 'auto', 'font', 'svg'
            'site_font_has_toman_badge'    => '0',    // '1' if detected/active, '0' otherwise

            // Size Guide (راهنمای جامع سایز بندی)
            'size_guide_enable'                 => '1',
            'size_guide_display_pages'          => 'shop_product',
            'size_guide_show_on_product'        => '1',
            'size_guide_btn_text'               => 'راهنمای سایزبندی',
            'size_guide_btn_bg'                 => '#1e293b',
            'size_guide_btn_color'              => '#ffffff',
            'size_guide_btn_hover_bg'           => '#0f172a',
            'size_guide_grad_start'             => '#eef2ff',
            'size_guide_grad_mid'               => '#ede9fe',
            'size_guide_grad_end'               => '#fae8ff',
            'size_guide_border_color'           => '#c4b5fd',
            'size_guide_text_color'             => '#312e81',
            'size_guide_subtext_color'          => '#6d28d9',
            'size_guide_btn_bottom'             => '85',
            'size_guide_btn_left'               => '24',
            'size_guide_btn_right'              => '24',
            'size_guide_show_mobile'            => '1',
            'size_guide_modal_title'            => 'راهنمای جامع اندازه‌گیری و انتخاب سایز',
            'size_guide_modal_subtitle'         => 'برای انتخاب دقیق‌ترین سایز، طول پای خود را به سانتی‌متر اندازه گرفته یا جدول ابعاد را مشاهده کنید.',
            'size_guide_modal_accent'           => '#6366f1',
            'size_guide_calc_enable'            => '1',
            'size_guide_calc_title'             => 'محاسبه‌گر هوشمند اندازه بر اساس طول پا',
            'size_guide_tab1_enable'            => '1',
            'size_guide_tab1_title'             => 'کفش و پای‌پوش',
            'size_guide_tab2_enable'            => '1',
            'size_guide_tab2_title'             => 'لباس و بالاتنه',
            'size_guide_tab3_enable'            => '1',
            'size_guide_tab3_title'             => 'شلوار و پایین‌تنه',
            'size_guide_steps_enable'           => '1',
            'size_guide_steps_title'            => 'روش صحیح اندازه‌گیری با خط‌کش و متر',
            'size_guide_step_1'                 => 'یک برگه کاغذ سفید را روی زمین صاف چسبانده و پای خود را طوری روی آن بگذارید که پاشنه به دیوار مماس باشد.',
            'size_guide_step_2'                 => 'با یک مداد یا خودکار، نوک بلندترین انگشت پا را روی کاغذ به دقت علامت بزنید.',
            'size_guide_step_3'                 => 'فاصله لبه کاغذ (محل پاشنه) تا خط علامت‌زده‌شده را با خط‌کش یا متر بر حسب سانتی‌متر اندازه بگیرید.',
            'size_guide_step_4'                 => 'برای راحتی حرکت انگشتان، نیم سانتی‌متر به عدد به دست آمده اضافه کنید و عدد نهایی را با جدول تطبیق دهید.',
            'size_guide_tips_enable'            => '1',
            'size_guide_tips_title'             => 'نکات طلایی برای انتخاب اندازه مناسب',
            'size_guide_tips_text'              => "۱. اندازه‌گیری را ترجیحاً در ساعات پایانی روز انجام دهید، زیرا پاها در طول روز بر اثر فعالیت کمی بزرگ‌تر می‌شوند.\n۲. اندازه پای چپ و راست اکثر افراد کمی با هم تفاوت دارد؛ حتماً اندازه پای بزرگ‌تر را مبنای انتخاب قرار دهید.\n۳. هنگام اندازه‌گیری، ضخامت جورابی را که معمولاً با این نوع کفش یا پوشاک می‌پوشید در نظر بگیرید.\n۴. در صورتی که اندازه شما میان دو سایز قرار گرفت، همواره سایز بزرگ‌تر را انتخاب نمایید.",
            'size_guide_preset'                 => 'lavender_aurora',

            // Live Chat (پشتیبانی آنلاین)
            'live_chat_enable'                  => '',
            'live_chat_display_pages'           => 'home_only',
            'live_chat_position'                => 'bottom-right',
            'live_chat_primary_color'           => '#0ea5e9',
            'live_chat_grad_start'              => '#0f172a',
            'live_chat_grad_mid'                => '#1e293b',
            'live_chat_grad_end'                => '#334155',
            'live_chat_border_color'            => '#475569',
            'live_chat_text_color'              => '#ffffff',
            'live_chat_icon_color'              => '#38bdf8',
            'live_chat_preset'                  => 'dark_luxury',
            'live_chat_agent_name'              => 'پشتیبانی آنلاین رخسار',
            'live_chat_welcome_msg'             => 'سلام! پیام یا سوالتان را بنویسید، همکاران ما به محض مشاهده و آنلاین شدن بررسی و پاسخ می‌دهند.',
            'live_chat_tooltip_enable'          => '1',
            'live_chat_tooltip_text'            => 'ارسال پیام به پشتیبانی ✉️',

            // Price History (نمودار تغییرات قیمت)
            'product_price_history_enable'      => '1',
            'price_history_box_title'           => 'نمودار تغییرات قیمت',
            'price_history_box_subtitle'        => 'مشاهده روند و سوابق قیمت کالا',
            'price_history_preset'              => 'ocean_breeze',
            'price_history_grad_start'          => '#e0f2fe',
            'price_history_grad_mid'            => '#e0e7ff',
            'price_history_grad_end'            => '#f0fdf4',
            'price_history_border_color'        => '#7dd3fc',
            'price_history_text_color'          => '#0369a1',
            'price_history_subtext_color'       => '#0284c7',
            'price_history_accent'              => '#0284c7',
        ];
    }

    private static $icon_cache = [];

    /**
     * Helper to render SVG icons dynamically from assets/icons
     */
    public static function get_icon($icon_name, $extra_class = '') {
        // Sanitize icon name to match file format (lowercase, hyphens)
        $raw_name = strtolower(preg_replace('/[^a-z0-9]+/', '-', $icon_name));
        $raw_name = trim($raw_name, '-');

        // Aliases for popular social platforms and common names
        $aliases = [
            'instagram'   => 'platform-instagram-color-negative',
            'telegram'    => 'platform-telegram-color-negative',
            'twitter'     => 'platform-x-twitter-color-negative',
            'x'           => 'platform-x-twitter-color-negative',
            'youtube'     => 'platform-youtube-color-negative',
            'whatsapp'    => 'platform-whatsapp-color-negative',
            'linkedin'    => 'platform-linkedin-color-negative',
            'threads'     => 'platform-threads-color-negative',
            'tiktok'      => 'platform-tiktok-color-negative',
            'pinterest'   => 'platform-pinterest-color-negative',
            'spotify'     => 'platform-spotify-color-negative',
            'facebook'    => 'platform-facebook-color-negative',
            'discord'     => 'platform-discord-color-negative',
            'github'      => 'platform-github-color-negative',
            'medium'      => 'platform-medium-color-negative',
            'header'      => 'fi-sr-browser',
            'search'      => 'fi-sr-search',
            'mobile'      => 'fi-sr-smartphone',
            'close'       => 'fi-sr-cross-small',
            'trash'       => 'fi-sr-trash',
            'sparkles'    => 'fi-sr-star',
            'badge-check' => 'fi-sr-shield-check',
            'fi-sr-badge-check' => 'fi-sr-shield-check',
            'badge'       => 'fi-sr-badge',
            'chevron-left'=> 'fi-sr-angle-small-left',
            'chevron-right'=>'fi-sr-angle-small-right',
        ];
        
        $file_name = isset($aliases[$raw_name]) ? $aliases[$raw_name] : $raw_name;

        if (!isset(self::$icon_cache[$file_name])) {
            $icon_path = get_template_directory() . '/assets/icons/' . $file_name . '.svg';
            if (!file_exists($icon_path)) {
                // Try with fi-sr- prefix
                $alt_path = get_template_directory() . '/assets/icons/fi-sr-' . $file_name . '.svg';
                if (file_exists($alt_path)) {
                    $icon_path = $alt_path;
                }
            }

            if (file_exists($icon_path)) {
                $svg_content = file_get_contents($icon_path);
                // Remove XML declaration and comments
                $svg_content = preg_replace('/<\?xml.*?\?>/i', '', $svg_content);
                $svg_content = preg_replace('/<!--.*?-->/s', '', $svg_content);
                // Remove defs and clipPath to prevent Figma masking bugs
                $svg_content = preg_replace('/<defs>.*?<\/defs>/s', '', $svg_content);
                $svg_content = preg_replace('/\s*clip-path="[^"]*"/i', '', $svg_content);
                // Normalize fill to currentColor so CSS styling works
                $svg_content = preg_replace('/fill="(?!none)[^"]*"/i', 'fill="currentColor"', $svg_content);
                self::$icon_cache[$file_name] = trim($svg_content);
            } else {
                self::$icon_cache[$file_name] = false;
            }
        }

        if (self::$icon_cache[$file_name]) {
            $svg_content = self::$icon_cache[$file_name];
            $class_string = trim('dakhl-icon ' . $extra_class);
            
            // Inject class into SVG tag
            if (preg_match('/<svg[^>]*class="([^"]*)"/i', $svg_content, $matches)) {
                $new_class = $matches[1] . ' ' . $class_string;
                $svg_content = preg_replace('/class="[^"]*"/i', 'class="' . esc_attr(trim($new_class)) . '"', $svg_content, 1);
            } else {
                $svg_content = preg_replace('/<svg/i', '<svg class="' . esc_attr($class_string) . '"', $svg_content, 1);
            }
            return $svg_content;
        }

        $icons = [
            // SOLID USER ICON
            'user' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>',
            
            // SOLID PHONE ICON
            'phone' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M6.62 10.79c1.44 2.83 3.76 5.14 6.59 6.59l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.33.57 3.57.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1-9.39 0-17-7.61-17-17 0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.25.2 2.45.57 3.57.11.35.03.74-.25 1.02l-2.2 2.2z"/></svg>',
            
            // SOLID SHOPPING BAG / CART ICON
            'cart' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M19 6h-2c0-2.76-2.24-5-5-5S7 3.24 7 6H5c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2zm-7-3c1.66 0 3 1.34 3 3H9c0-1.66 1.34-3 3-3zm0 10c-2.76 0-5-2.24-5-5h2c0 1.66 1.34 3 3 3s3-1.34 3-3h2c0 2.76-2.24 5-5 5z"/></svg>',
            
            // SOLID SEARCH ICON
            'search' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/></svg>',
            
            // SOLID GRID CATEGORY ICON
            'grid' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M4 11h6a1 1 0 0 0 1-1V4a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1zm10 0h6a1 1 0 0 0 1-1V4a1 1 0 0 0-1-1h-6a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1zM4 21h6a1 1 0 0 0 1-1v-6a1 1 0 0 0-1-1H4a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1zm10 0h6a1 1 0 0 0 1-1v-6a1 1 0 0 0-1-1h-6a1 1 0 0 0-1 1v6a1 1 0 0 0 1 1z"/></svg>',
            
            // SOLID CHEVRON DOWN ICON
            'chevron-down' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M7.41 8.59L12 13.17l4.59-4.58L18 10l-6 6-6-6 1.41-1.41z"/></svg>',
            
            // SOLID CHEVRON LEFT ICON (For RTL direction pointing to content)
            'chevron-left' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="16" height="16" fill="currentColor"><path d="M15.41 16.59L10.83 12l4.58-4.59L14 6l-6 6 6 6 1.41-1.41z"/></svg>',
            
            // SOLID HAMBURGER MENU ICON
            'menu' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M3 18h18v-2H3v2zm0-5h18v-2H3v2zm0-7v2h18V6H3z"/></svg>',
            
            // SOLID CLOSE X ICON
            'close' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="22" height="22" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>',
            
            // SOLID CHECKMARK ICON
            'check' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41z"/></svg>',
            
            // SOLID SPARKLES ICON
            'sparkles' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="20" height="20" fill="currentColor"><path d="M12 2L9.19 8.63 2 12l7.19 3.37L12 22l2.81-6.63L22 12l-7.19-3.37L12 2z"/></svg>',
            
            // SOLID HEADER ICON
            'header' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 4H5V5h14v2z"/></svg>',
            
            // SOLID PALETTE COLOR ICON
            'palette' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 3c-4.97 0-9 4.03-9 9 0 2.12.74 4.07 1.97 5.61.43.53.63 1.23.53 1.91-.12.87.56 1.63 1.44 1.63H8c.55 0 1-.45 1-1 0-.55.45-1 1-1h.5c2.48 0 4.5-2.02 4.5-4.5v-.5c0-.55.45-1 1-1s1 .45 1 1v.5c0 3.59-2.91 6.5-6.5 6.5H7.07c-.45 0-.82-.36-.82-.81 0-.15.04-.3.12-.42l.02-.03c.5-.72.63-1.63.36-2.48C5.55 15.09 5 13.61 5 12c0-3.87 3.13-7 7-7s7 3.13 7 7c0 .55.45 1 1 1s1-.45 1-1c0-4.97-4.03-9-9-9z"/></svg>',
            
            // SOLID MOBILE SMARTPHONE ICON
            'mobile' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M17 1.01L7 1c-1.1 0-2 .9-2 2v18c0 1.1.9 2 2 2h10c1.1 0 2-.9 2-2V3c0-1.1-.9-1.99-2-1.99zM17 19H7V5h10v14z"/></svg>',
            
            // SOLID LOCK / AUTH ICON
            'lock' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1 1.71 0 3.1 1.39 3.1 3.1v2z"/></svg>',
            
            // SOLID FOOTER ICON
            'footer' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 16H5v-4h14v4z"/></svg>',
            
            // SOLID CODE / CSS ICON
            'code' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M9.4 16.6L4.8 12l4.6-4.6L8 6l-6 6 6 6 1.4-1.4zm5.2 0l4.6-4.6-4.6-4.6L16 6l6 6-6 6-1.4-1.4z"/></svg>',
            
            // SOLID GEAR / SETTINGS ICON
            'settings' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M19.14 12.94c.04-.3.06-.61.06-.94 0-.32-.02-.64-.07-.94l2.03-1.58c.18-.14.23-.41.12-.61l-1.92-3.32c-.12-.22-.37-.29-.59-.22l-2.39.96c-.5-.38-1.03-.7-1.62-.94l-.36-2.54c-.04-.24-.24-.41-.48-.41h-3.84c-.24 0-.43.17-.47.41l-.36 2.54c-.59.24-1.13.57-1.62.94l-2.39-.96c-.22-.08-.47 0-.59.22L2.74 8.87c-.12.21-.08.47.12.61l2.03 1.58c-.05.3-.09.63-.09.94s.02.64.07.94l-2.03 1.58c-.18.14-.23.41-.12.61l1.92 3.32c.12.22.37.29.59.22l2.39-.96c.5.38 1.03.7 1.62.94l.36 2.54c.05.24.24.41.48.41h3.84c.24 0 .44-.17.47-.41l.36-2.54c.59-.24 1.13-.56 1.62-.94l2.39.96c.22.08.47 0 .59-.22l1.92-3.32c.12-.22.07-.47-.12-.61l-2.01-1.58zM12 15.6c-1.98 0-3.6-1.62-3.6-3.6s1.62-3.6 3.6-3.6 3.6 1.62 3.6 3.6-1.62 3.6-3.6 3.6z"/></svg>',
            
            // SOLID LAYOUT / THEME BUILDER ICON
            'layout' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M4 4h16v16H4V4zm2 4v10h12V8H6zm0-2h12V5H6v1z"/></svg>',
            
            // PLUS ICON
            'plus' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>',
            
            // TRASH ICON
            'trash' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M16 9v10H8V9h8m-1.5-6h-5l-1 1H5v2h14V4h-3.5l-1-1zM18 7H6v12c0 1.1.9 2 2 2h8c1.1 0 2-.9 2-2V7z"/></svg>',
            
            // CHECK CIRCLE ICON
            'check-circle' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/></svg>',
            
            // FIRE / HOT ICON
            'fire' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M13.5.67s.74 2.65.74 4.8c0 2.06-1.35 3.73-3.41 3.73-2.07 0-3.63-1.67-3.63-3.73l.03-.36C5.21 7.51 4 10.62 4 14c0 4.42 3.58 8 8 8s8-3.58 8-8C20 8.61 17.41 3.8 13.5.67zM11.71 19c-1.78 0-3.22-1.4-3.22-3.14 0-1.62 1.05-2.76 2.81-3.12 1.77-.36 3.6-1.21 4.62-2.58.39 1.29.59 2.65.59 4.04 0 2.65-2.15 4.8-4.8 4.8z"/></svg>',

            // TAG / SALE ICON
            'tag' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M21.41 11.58l-9-9C12.05 2.22 11.55 2 11 2H4c-1.1 0-2 .9-2 2v7c0 .55.22 1.05.59 1.42l9 9c.36.36.86.58 1.41.58.55 0 1.05-.22 1.41-.59l7-7c.37-.36.59-.86.59-1.41 0-.55-.23-1.06-.59-1.42zM5.5 7C4.67 7 4 6.33 4 5.5S4.67 4 5.5 4 7 4.67 7 5.5 6.33 7 5.5 7z"/></svg>',

            // STAR ICON
            'star' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/></svg>',

            // HEART ICON
            'heart' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/></svg>',

            // ZAP / FLASH ICON
            'zap' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M7 2v11h3v9l7-12h-4l4-8z"/></svg>',

            // GIFT ICON
            'gift' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M20 6h-2.18c.11-.31.18-.65.18-1 0-1.66-1.34-3-3-3-1.05 0-1.96.54-2.5 1.35l-.5.65-.5-.65C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1h-2.22l.8-1.07C13.86 4.38 14.4 4 15 4zM9 4c.6 0 1.14.38 1.42.93L11.22 6H9c-.55 0-1-.45-1-1s.45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h5.08L7 10.83 8.62 12 11 8.78V14h2V8.78l2.38 3.22L17 10.83 14.92 8H20v6z"/></svg>',

            // PERCENT ICON
            'percent' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M7.5 4C5.57 4 4 5.57 4 7.5S5.57 11 7.5 11 11 9.43 11 7.5 9.43 4 7.5 4zm0 5C6.67 9 6 8.33 6 7.5S6.67 6 7.5 6 9 6.67 9 7.5 8.33 9 7.5 9zm9 6c-1.93 0-3.5 1.57-3.5 3.5s1.57 3.5 3.5 3.5 3.5-1.57 3.5-3.5-1.57-3.5-3.5-3.5zm0 5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm3.79-14.71L5.29 20.29l1.41 1.41L21.71 6.71l-1.42-1.42z"/></svg>',

            // BOX / PACKAGE ICON
            'box' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zm0 4l-7 4.5L5 7V5l7 4.5L19 5v2z"/></svg>',

            // TRUCK / DELIVERY ICON
            'truck' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9l1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/></svg>',

            // SHIRT / FASHION ICON
            'shirt' => '<svg class="dakhl-icon dakhl-solid-icon '.$extra_class.'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" fill="currentColor"><path d="M20.9 5.86L17.14 2H6.86L3.1 5.86c-.39.39-.39 1.02 0 1.41l2.83 2.83c.39.39 1.02.39 1.41 0L9 8.44V20c0 .55.45 1 1 1h4c.55 0 1-.45 1-1V8.44l1.66 1.66c.39.39 1.02.39 1.41 0l2.83-2.83c.39-.39.39-1.02 0-1.41zM14 4c0 1.1-.9 2-2 2s-2-.9-2-2h4z"/></svg>',
        ];

        return isset($icons[$icon_name]) ? $icons[$icon_name] : '';
    }

    /**
     * WooCommerce Cart item count helper
     */
    public static function get_cart_count() {
        if (function_exists('WC') && WC()->cart) {
            return WC()->cart->get_cart_contents_count();
        }
        return 0; // Fallback to 0 if WC not active instead of fake 2
    }

    /**
     * Convert English digits to Persian digits
     */
    public static function to_persian_num($string) {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($english, $persian, $string);
    }

    /**
     * Convert Gregorian to Jalali (Persian) date
     */
    public static function gregorian_to_jalali($gy, $gm, $gd) {
        $g_d_m = [0, 31, 59, 90, 120, 151, 181, 212, 243, 273, 304, 334];
        if ($gy > 1600) {
            $jy = 979;
            $gy -= 1600;
        } else {
            $jy = 0;
            $gy -= 621;
        }
        $gy2 = ($gm > 2) ? ($gy + 1) : $gy;
        $days = (365 * $gy) + ((int)(($gy2 + 3) / 4)) - ((int)(($gy2 + 99) / 100)) + ((int)(($gy2 + 399) / 400)) - 80 + $gd + $g_d_m[$gm - 1];
        $jy += 33 * ((int)($days / 12053));
        $days %= 12053;
        $jy += 4 * ((int)($days / 1461));
        $days %= 1461;
        if ($days > 365) {
            $jy += (int)(($days - 1) / 365);
            $days = ($days - 1) % 365;
        }
        $jm = ($days < 186) ? 1 + (int)($days / 31) : 7 + (int)(($days - 186) / 30);
        $jd = 1 + (($days < 186) ? ($days % 31) : (($days - 186) % 30));
        return [$jy, $jm, $jd];
    }

    /**
     * Format timestamp to readable Persian date string
     */
    public static function format_persian_date($timestamp = null) {
        if (!$timestamp) {
            $timestamp = current_time('timestamp');
        }
        $months = [
            1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
            4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
            7 => 'مهر', 8 => 'آبان', 9 => 'آذر',
            10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
        ];

        $gy = (int) date('Y', $timestamp);
        $gm = (int) date('n', $timestamp);
        $gd = (int) date('j', $timestamp);
        $time = date('H:i', $timestamp);

        list($jy, $jm, $jd) = self::gregorian_to_jalali($gy, $gm, $gd);
        $month_name = isset($months[$jm]) ? $months[$jm] : '';

        $date_str = "{$jd} {$month_name} {$jy} - ساعت {$time}";
        return self::to_persian_num($date_str);
    }

    /**
     * Get all newsletter subscribers
     */
    public static function get_newsletter_subscribers() {
        $subs = get_option('dakhl_newsletter_subscribers', []);
        return is_array($subs) ? $subs : [];
    }

    /**
     * Add new newsletter subscriber
     */
    public static function add_newsletter_subscriber($email, $ip = '') {
        $email = sanitize_email($email);
        if (!is_email($email)) {
            return ['status' => 'error', 'message' => __('لطفاً یک آدرس ایمیل معتبر وارد نمایید.', 'dakhl')];
        }

        $subs = self::get_newsletter_subscribers();
        
        // Check for duplicates (case-insensitive)
        foreach ($subs as $sub) {
            if (isset($sub['email']) && strtolower($sub['email']) === strtolower($email)) {
                return ['status' => 'exists', 'message' => __('این آدرس ایمیل قبلاً در خبرنامه ثبت شده است.', 'dakhl')];
            }
        }

        if (empty($ip) && !empty($_SERVER['REMOTE_ADDR'])) {
            $ip = sanitize_text_field($_SERVER['REMOTE_ADDR']);
        }

        $new_entry = [
            'id'         => uniqid('sub_'),
            'email'      => $email,
            'ip'         => $ip,
            'timestamp'  => current_time('timestamp'),
            'created_at' => current_time('mysql'),
            'date_fa'    => self::format_persian_date(current_time('timestamp')),
        ];

        array_unshift($subs, $new_entry);
        update_option('dakhl_newsletter_subscribers', $subs, false);

        return ['status' => 'success', 'message' => __('ایمیل شما با موفقیت در خبرنامه ثبت شد!', 'dakhl')];
    }

    /**
     * Delete a subscriber by ID
     */
    public static function delete_newsletter_subscriber($id) {
        $subs = self::get_newsletter_subscribers();
        $filtered = array_values(array_filter($subs, function($item) use ($id) {
            return isset($item['id']) && $item['id'] !== $id;
        }));

        update_option('dakhl_newsletter_subscribers', $filtered, false);
        return true;
    }

    /**
     * Clear all subscribers
     */
    public static function clear_newsletter_subscribers() {
        update_option('dakhl_newsletter_subscribers', [], false);
        return true;
    }

    /**
     * Convert Hex to RGB array
     *
     * @param string $hex
     * @return array [r, g, b]
     */
    public static function hex_to_rgb($hex) {
        $hex = ltrim((string)$hex, '#');
        if (strlen($hex) === 3) {
            $r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
            $g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
            $b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
        } elseif (strlen($hex) === 6) {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
        } else {
            $r = 0; $g = 128; $b = 96;
        }
        return [$r, $g, $b];
    }

    /**
     * Convert RGB to Hex string
     *
     * @param float|int $r
     * @param float|int $g
     * @param float|int $b
     * @return string
     */
    public static function rgb_to_hex($r, $g, $b) {
        return sprintf('#%02x%02x%02x', max(0, min(255, (int)round($r))), max(0, min(255, (int)round($g))), max(0, min(255, (int)round($b))));
    }

    /**
     * Generate dynamic cohesive color palette and gradients from any base color
     *
     * @param string $hex
     * @return array
     */
    public static function get_color_palette($hex) {
        if (empty($hex)) {
            $hex = '#008060';
        }
        list($r, $g, $b) = self::hex_to_rgb($hex);
        $brightness = ($r * 299 + $g * 587 + $b * 114) / 1000;
        $is_light = ($brightness > 215);

        if ($is_light) {
            $start        = $hex;
            $end          = self::rgb_to_hex($r * 0.92, $g * 0.92, $b * 0.92);
            $hover_start  = self::rgb_to_hex($r * 0.94, $g * 0.94, $b * 0.94);
            $hover_end    = self::rgb_to_hex($r * 0.86, $g * 0.86, $b * 0.86);
            $shadow       = 'rgba(15, 23, 42, 0.08)';
            $shadow_hover = 'rgba(15, 23, 42, 0.14)';
            $badge_start  = '#475569';
            $badge_end    = '#0f172a';
            $accent       = '#0f172a';
            $accent_bg    = 'rgba(15, 23, 42, 0.05)';
            $accent_shadow= 'rgba(15, 23, 42, 0.12)';
            $accent_border= 'rgba(15, 23, 42, 0.15)';
        } else {
            $start        = $hex;
            $end          = self::rgb_to_hex($r * 0.80, $g * 0.80, $b * 0.80);
            $hover_start  = self::rgb_to_hex($r * 0.80, $g * 0.80, $b * 0.80);
            $hover_end    = self::rgb_to_hex($r * 0.60, $g * 0.60, $b * 0.60);
            $shadow       = "rgba({$r}, {$g}, {$b}, 0.30)";
            $shadow_hover = "rgba({$r}, {$g}, {$b}, 0.42)";
            $badge_start  = $hex;
            $badge_end    = self::rgb_to_hex($r + (255 - $r) * 0.35, $g + (255 - $g) * 0.35, $b + (255 - $b) * 0.35);
            $accent       = $hex;
            $accent_bg    = "rgba({$r}, {$g}, {$b}, 0.08)";
            $accent_shadow= "rgba({$r}, {$g}, {$b}, 0.18)";
            $accent_border= "rgba({$r}, {$g}, {$b}, 0.22)";
        }

        return [
            'start'         => $start,
            'end'           => $end,
            'hover_start'   => $hover_start,
            'hover_end'     => $hover_end,
            'shadow'        => $shadow,
            'shadow_hover'  => $shadow_hover,
            'badge_start'   => $badge_start,
            'badge_end'     => $badge_end,
            'accent'        => $accent,
            'accent_bg'     => $accent_bg,
            'accent_shadow' => $accent_shadow,
            'accent_border' => $accent_border,
        ];
    }

    /**
     * Send IPPanel / Faraz SMS Pattern
     * Supports:
     * 1. Official IPPanel REST API (rest.ippanel.com) via API Key
     * 2. IPPanel v2 REST API (api2.ippanel.com) via API Key
     * 3. IPPanel Edge REST API (edge.ippanel.com) via API Key or Token
     * 4. IPPanel Edge Token Login via Username + Password
     * 5. IPPanel SOAP WebService (sendPatternSms) fallback
     */
    public static function send_ippanel_sms($phone, $code, $username = '', $password = '', $from = '', $pattern = '', $param = '') {
        $username = !empty($username) ? trim($username) : self::get_option('auth_ippanel_username', '');
        $password = !empty($password) ? trim($password) : self::get_option('auth_ippanel_password', self::get_option('auth_ippanel_apikey', ''));
        $from     = !empty($from) ? trim($from) : self::get_option('auth_ippanel_from', '+983000505');
        $pattern  = !empty($pattern) ? trim($pattern) : self::get_option('auth_ippanel_pattern', '');
        $param    = !empty($param) ? trim($param) : self::get_option('auth_ippanel_param', 'code');

        if (empty($password)) {
            return ['success' => false, 'message' => 'کلید دسترسی (API Key) یا رمز عبور آی‌پی‌پنل وارد نشده است.'];
        }
        if (empty($pattern)) {
            return ['success' => false, 'message' => 'کد پترن یا شناسه الگوی پیامکی وارد نشده است.'];
        }

        // Normalize Persian/Arabic digits in phone and code
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $phone   = str_replace($persian, $english, (string)$phone);
        $phone   = str_replace($arabic, $english, $phone);
        $phone   = trim($phone);

        // Normalize phone number variants
        $raw_digits = preg_replace('/[^0-9]/', '', $phone);
        if (strpos($raw_digits, '98') === 0 && strlen($raw_digits) === 12) {
            $local_phone = '0' . substr($raw_digits, 2);
            $clean_phone = $raw_digits;
            $e164_phone  = '+' . $raw_digits;
        } elseif (strpos($raw_digits, '09') === 0 && strlen($raw_digits) === 11) {
            $local_phone = $raw_digits;
            $clean_phone = '98' . substr($raw_digits, 1);
            $e164_phone  = '+98' . substr($raw_digits, 1);
        } elseif (strpos($raw_digits, '9') === 0 && strlen($raw_digits) === 10) {
            $local_phone = '0' . $raw_digits;
            $clean_phone = '98' . $raw_digits;
            $e164_phone  = '+98' . $raw_digits;
        } else {
            $local_phone = $phone;
            $clean_phone = ltrim($phone, '+');
            $e164_phone  = (strpos($phone, '+') === 0) ? $phone : '+98' . ltrim($phone, '0');
        }

        // Normalize sender number
        if (empty($from)) {
            $from = '+983000505';
        } elseif (strpos($from, '+') !== 0 && strpos($from, '98') === 0) {
            $from = '+' . $from;
        } elseif (strpos($from, '+') !== 0 && is_numeric($from)) {
            $from = '+98' . ltrim($from, '0');
        }

        $param_key = trim($param, '%{}');
        if (empty($param_key)) {
            $param_key = 'code';
        }

        $last_error = '';

        // Helper to parse human-readable error from IPPanel responses
        $format_error = function($response_code, $raw_body) {
            if ($response_code === 502 || $response_code === 504 || strpos($raw_body, 'Bad Gateway') !== false) {
                return 'سرور درگاه آی‌پی‌پنل موقتاً پاسخگو نیست (خطای ۵۰۲ - Bad Gateway). لطفاً دقایقی دیگر مجدداً تلاش فرمایید.';
            }
            if (strpos($raw_body, 'PERMISSION_DENIED') !== false) {
                return 'کلید دسترسی (API Key) واردشده در سامانه آی‌پی‌پنل نامعتبر است یا منقضی شده است (PERMISSION_DENIED).';
            }
            if (strpos($raw_body, 'Invalid token') !== false) {
                return 'کلید دسترسی یا توکن واردشده نامعتبر است (Invalid token).';
            }

            $data = json_decode($raw_body, true);
            if (is_array($data)) {
                if (!empty($data['data']['error'])) {
                    $err = $data['data']['error'];
                    if (stripos($err, 'api key is not valid') !== false) {
                        return 'کلید وب‌سرویس واردشده در سامانه آی‌پی‌پنل نامعتبر است (api key is not valid). لطفاً کلید دسترسی (API Key) را از منوی توسعه‌دهندگان پنل آی‌پی‌پنل بررسی و دوباره کپی نمایید.';
                    }
                    if (stripos($err, 'pattern') !== false) {
                        return 'کد پترن یا متغیرهای آن در سامانه آی‌پی‌پنل تایید نشده یا یافت نشد (' . esc_html($err) . ').';
                    }
                    return sanitize_text_field($err);
                }
                if (!empty($data['message'])) {
                    $msg = $data['message'];
                    if (stripos($msg, 'Unauthorized') !== false) {
                        return 'عدم احراز هویت در سامانه آی‌پی‌پنل (Unauthorized). کلید API یا مشخصات کاربری نامعتبر است.';
                    }
                    return sanitize_text_field($msg);
                }
                if (!empty($data['meta']['message'])) {
                    return sanitize_text_field($data['meta']['message']);
                }
            }
            return '';
        };

        // -------------------------------------------------------------
        // Success Validator across all IPPanel API variants
        // -------------------------------------------------------------
        $check_success = function($code_num, $data, $raw_body) {
            if ($code_num !== 200 && $code_num !== 201) {
                return false;
            }
            if (is_numeric(trim($raw_body)) && (int)$raw_body > 0) {
                return (string)trim($raw_body);
            }
            if (!is_array($data)) {
                return false;
            }
            // 1. data is integer/numeric tracking code (api2 standard: {"status":"OK", "data": 1234567})
            if (isset($data['data']) && is_numeric($data['data']) && (int)$data['data'] > 0) {
                return (string)$data['data'];
            }
            // 2. data has message_id (rest standard: {"data":{"message_id": 123456}})
            if (!empty($data['data']['message_id'])) {
                return (string)$data['data']['message_id'];
            }
            // 3. direct message_id
            if (!empty($data['message_id'])) {
                return (string)$data['message_id'];
            }
            // 4. edge standard: message_outbox_ids
            if (!empty($data['data']['message_outbox_ids'][0])) {
                return (string)$data['data']['message_outbox_ids'][0];
            }
            // 5. status is OK / success and no error reported
            if (!empty($data['status']) && in_array(strtolower($data['status']), ['ok', 'success', '200'])) {
                return !empty($data['data']) && is_scalar($data['data']) ? (string)$data['data'] : 'OK';
            }
            // 6. meta status is true (edge standard)
            if (isset($data['meta']['status']) && $data['meta']['status'] === true) {
                return !empty($data['data']['message_outbox_ids'][0]) ? (string)$data['data']['message_outbox_ids'][0] : 'OK';
            }
            // 7. code is 200 and no error reported
            if (isset($data['code']) && (int)$data['code'] === 200 && empty($data['error'])) {
                return !empty($data['data']) && is_scalar($data['data']) ? (string)$data['data'] : 'OK';
            }
            return false;
        };

        // Helper to detect if IPPanel reported that the request is duplicate (already dispatched)
        $is_duplicate = function($error_msg, $raw_body) {
            return (stripos($error_msg, 'تکراری') !== false || 
                    stripos($error_msg, 'duplicate') !== false ||
                    stripos($raw_body, 'تکراری') !== false ||
                    stripos($raw_body, 'duplicate') !== false);
        };

        // Determine if credentials represent an API Key or regular account password
        $is_api_key = empty($username) || strlen($password) >= 20 || strpos($password, '=') !== false || strpos($password, '-') !== false;

        // -------------------------------------------------------------
        // Strategy 1: IPPanel v2 REST API (api2.ippanel.com) - Primary & Standard
        // -------------------------------------------------------------
        if ($is_api_key) {
            $api2_body = [
                'code'      => $pattern,
                'sender'    => $from,
                'recipient' => $local_phone,
                'variable'  => [
                    $param_key => (string) $code,
                ],
            ];

            $api2_res = wp_remote_post('https://api2.ippanel.com/api/v1/sms/pattern/normal/send', [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'apikey'       => $password,
                ],
                'body'    => wp_json_encode($api2_body),
                'timeout' => 3.5,
            ]);

            if (!is_wp_error($api2_res)) {
                $code_num = wp_remote_retrieve_response_code($api2_res);
                $body_raw = wp_remote_retrieve_body($api2_res);
                $data     = json_decode($body_raw, true);

                $tracking_id = $check_success($code_num, $data, $body_raw);
                if ($tracking_id !== false) {
                    return ['success' => true, 'tracking_id' => $tracking_id];
                }

                $err = $format_error($code_num, $body_raw);
                if (!empty($err)) {
                    $last_error = $err;
                }

                // If duplicate, the message was already queued/sent by IPPanel
                if ($is_duplicate($last_error, $body_raw)) {
                    return [
                        'success'      => true,
                        'tracking_id'  => 'DUPLICATE_ACCEPTED',
                        'is_duplicate' => true,
                        'message'      => 'کد تایید قبلاً برای شما ارسال شده است. لطفاً آن را وارد فرمایید.'
                    ];
                }

                // If api key specifically rejected, stop
                if (!empty($last_error) && stripos($last_error, 'api key is not valid') !== false) {
                    return ['success' => false, 'message' => $last_error];
                }
            } else {
                $last_error = $api2_res->get_error_message();
            }

            // -------------------------------------------------------------
            // Strategy 2: Official IPPanel REST API (rest.ippanel.com via HTTPS)
            // -------------------------------------------------------------
            $rest_body = [
                'pattern_code' => $pattern,
                'originator'   => $from,
                'recipient'    => $clean_phone,
                'values'       => [
                    $param_key => (string) $code,
                ],
            ];

            $rest_res = wp_remote_post('https://rest.ippanel.com/v1/messages/patterns/send', [
                'headers' => [
                    'Content-Type'  => 'application/json',
                    'Authorization' => 'AccessKey ' . $password,
                ],
                'body'    => wp_json_encode($rest_body),
                'timeout' => 3.5,
            ]);

            if (!is_wp_error($rest_res)) {
                $code_num = wp_remote_retrieve_response_code($rest_res);
                $body_raw = wp_remote_retrieve_body($rest_res);
                $data     = json_decode($body_raw, true);

                $tracking_id = $check_success($code_num, $data, $body_raw);
                if ($tracking_id !== false) {
                    return ['success' => true, 'tracking_id' => $tracking_id];
                }

                $err = $format_error($code_num, $body_raw);
                if (!empty($err)) {
                    $last_error = $err;
                }

                if ($is_duplicate($last_error, $body_raw)) {
                    return [
                        'success'      => true,
                        'tracking_id'  => 'DUPLICATE_ACCEPTED',
                        'is_duplicate' => true,
                        'message'      => 'کد تایید قبلاً برای شما ارسال شده است. لطفاً آن را وارد فرمایید.'
                    ];
                }

                if (!empty($last_error) && stripos($last_error, 'api key is not valid') !== false) {
                    return ['success' => false, 'message' => $last_error];
                }
            } else {
                $last_error = $rest_res->get_error_message();
            }

            // -------------------------------------------------------------
            // Strategy 3: IPPanel Edge REST API (edge.ippanel.com) via API Key
            // -------------------------------------------------------------
            $edge_body = [
                'sending_type' => 'pattern',
                'from_number'  => $from,
                'code'         => $pattern,
                'recipients'   => [$e164_phone],
                'variable'     => [
                    $param_key => (string) $code,
                ],
            ];

            $edge_res = wp_remote_post('https://edge.ippanel.com/v1/api/send', [
                'headers' => [
                    'Content-Type'  => 'application/json',
                    'Authorization' => $password,
                ],
                'body'    => wp_json_encode($edge_body),
                'timeout' => 3.5,
            ]);

            if (!is_wp_error($edge_res)) {
                $code_num = wp_remote_retrieve_response_code($edge_res);
                $body_raw = wp_remote_retrieve_body($edge_res);
                $data     = json_decode($body_raw, true);

                $tracking_id = $check_success($code_num, $data, $body_raw);
                if ($tracking_id !== false) {
                    return ['success' => true, 'tracking_id' => $tracking_id];
                }

                $err = $format_error($code_num, $body_raw);
                if (!empty($err)) {
                    $last_error = $err;
                }

                if ($is_duplicate($last_error, $body_raw)) {
                    return [
                        'success'      => true,
                        'tracking_id'  => 'DUPLICATE_ACCEPTED',
                        'is_duplicate' => true,
                        'message'      => 'کد تایید قبلاً برای شما ارسال شده است. لطفاً آن را وارد فرمایید.'
                    ];
                }
            }
        }

        // -------------------------------------------------------------
        // Strategy 4: Edge Login with Username & Password (when account credentials used)
        // -------------------------------------------------------------
        if (!empty($username) && !$is_api_key) {
            $transient_key = 'dakhl_ipp_tok_' . md5($username . $password);
            $cached_token  = get_transient($transient_key);
            $edge_token    = !empty($cached_token) ? $cached_token : '';

            if (empty($edge_token)) {
                $login_res = wp_remote_post('https://edge.ippanel.com/v1/api/acl/auth/login', [
                    'headers' => ['Content-Type' => 'application/json'],
                    'body'    => wp_json_encode([
                        'username' => $username,
                        'password' => $password,
                    ]),
                    'timeout' => 3.5,
                ]);

                if (!is_wp_error($login_res)) {
                    $login_body = wp_remote_retrieve_body($login_res);
                    $login_data = json_decode($login_body, true);
                    if (!empty($login_data['data']['token'])) {
                        $edge_token = $login_data['data']['token'];
                        set_transient($transient_key, $edge_token, 8 * HOUR_IN_SECONDS);
                    } elseif (isset($login_data['meta']['message'])) {
                        $last_error = sanitize_text_field($login_data['meta']['message']);
                    }
                }
            }

            if (!empty($edge_token)) {
                $edge_body = [
                    'sending_type' => 'pattern',
                    'from_number'  => $from,
                    'code'         => $pattern,
                    'recipients'   => [$e164_phone],
                    'variable'     => [
                        $param_key => (string) $code,
                    ],
                ];

                $edge_res = wp_remote_post('https://edge.ippanel.com/v1/api/send', [
                    'headers' => [
                        'Content-Type'  => 'application/json',
                        'Authorization' => $edge_token,
                    ],
                    'body'    => wp_json_encode($edge_body),
                    'timeout' => 3.5,
                ]);

                if (!is_wp_error($edge_res)) {
                    $code_num = wp_remote_retrieve_response_code($edge_res);
                    $body_raw = wp_remote_retrieve_body($edge_res);
                    $data     = json_decode($body_raw, true);

                    $tracking_id = $check_success($code_num, $data, $body_raw);
                    if ($tracking_id !== false) {
                        return ['success' => true, 'tracking_id' => $tracking_id];
                    }

                    if (isset($data['meta']['message_code']) && strpos($data['meta']['message_code'], '401') !== false) {
                        delete_transient($transient_key);
                    }

                    $err = $format_error($code_num, $body_raw);
                    if (!empty($err)) {
                        $last_error = $err;
                    }

                    if ($is_duplicate($last_error, $body_raw)) {
                        return [
                            'success'      => true,
                            'tracking_id'  => 'DUPLICATE_ACCEPTED',
                            'is_duplicate' => true,
                            'message'      => 'کد تایید قبلاً برای شما ارسال شده است. لطفاً آن را وارد فرمایید.'
                        ];
                    }
                }
            }
        }

        // -------------------------------------------------------------
        // Strategy 5: SOAP WebService Fallback (IPPANEL Classic)
        // -------------------------------------------------------------
        if (!empty($username) && class_exists('\SoapClient')) {
            try {
                ini_set("soap.wsdl_cache_enabled", "0");
                $soap_client = new \SoapClient("http://ippanel.com/class/sms/wsdlservice/server.php?wsdl", [
                    'connection_timeout' => 5,
                    'exceptions'         => true,
                ]);
                $clean_from  = ltrim($from, '+');
                $input_data  = [$param_key => (string) $code];
                $soap_result = $soap_client->sendPatternSms($clean_from, [$local_phone], $username, $password, $pattern, $input_data);
                if (is_numeric($soap_result) && intval($soap_result) > 0) {
                    return ['success' => true, 'tracking_id' => $soap_result];
                }
            } catch (\Throwable $e) {
                // SOAP failed
            }
        }

        // Return the precise error message captured directly from the provider API
        $final_error = !empty($last_error) ? $last_error : 'برقراری ارتباط با درگاه پیامکی آی‌پی‌پنل امکان‌پذیر نشد. لطفاً اطلاعات واردشده و اتصال شبکه را بررسی نمایید.';
        return ['success' => false, 'message' => $final_error];
    }

    /**
     * Send OTP Verification SMS via Online Payamak (onlinepayamak.com)
     * Supports verify/lookup.json with fallback to official endpoints
     *
     * @param string $phone Mobile number
     * @param string|int $code OTP code
     * @param string $apikey API Key
     * @param string $template Pattern / Template name
     * @param string $param Variable parameter (default 'token')
     * @param string $sender Line number (optional)
     * @return array ['success' => bool, 'tracking_id' => string, 'message' => string]
     */
    public static function send_onlinepayamak_sms($phone, $code, $apikey = '', $template = '', $param = 'token', $sender = '', $type = 'sms') {
        $apikey   = !empty($apikey) ? trim($apikey) : self::get_option('auth_onlinepayamak_apikey', '');
        $template = !empty($template) ? trim($template) : self::get_option('auth_onlinepayamak_template', '');
        $param    = !empty($param) ? trim($param) : self::get_option('auth_onlinepayamak_param', 'token');
        $type     = !empty($type) ? trim($type) : self::get_option('auth_onlinepayamak_type', 'sms');
        $sender   = !empty($sender) ? trim($sender) : self::get_option('auth_onlinepayamak_sender', '');

        // Normalize Persian/Arabic digits
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        $apikey   = str_replace($persian, $english, (string)$apikey);
        $apikey   = str_replace($arabic, $english, $apikey);
        $apikey   = trim($apikey);

        $template = str_replace($persian, $english, (string)$template);
        $template = str_replace($arabic, $english, $template);
        $template = trim($template);

        $param    = str_replace($persian, $english, (string)$param);
        $param    = str_replace($arabic, $english, $param);
        $param    = trim($param);

        if (empty($apikey)) {
            return ['success' => false, 'message' => 'کلید وب‌سرویس (API Key) آنلاین پیامک وارد نشده است.'];
        }
        if (empty($template)) {
            return ['success' => false, 'message' => 'نام الگو یا پترن پیامکی آنلاین پیامک وارد نشده است.'];
        }

        $phone   = str_replace($persian, $english, (string)$phone);
        $phone   = str_replace($arabic, $english, $phone);
        $phone   = trim($phone);

        $code    = str_replace($persian, $english, (string)$code);
        $code    = str_replace($arabic, $english, $code);
        $code    = trim($code);

        // Normalize phone number to Iranian standard 09xxxxxxxxx or international 00...
        $raw_digits = preg_replace('/[^0-9]/', '', $phone);
        if (strpos($raw_digits, '98') === 0 && strlen($raw_digits) === 12) {
            $local_phone = '0' . substr($raw_digits, 2);
        } elseif (strpos($raw_digits, '09') === 0 && strlen($raw_digits) === 11) {
            $local_phone = $raw_digits;
        } elseif (strpos($raw_digits, '9') === 0 && strlen($raw_digits) === 10) {
            $local_phone = '0' . $raw_digits;
        } elseif (strpos($phone, '+') === 0) {
            $local_phone = '00' . $raw_digits;
        } else {
            $local_phone = $raw_digits;
        }

        $param_key = trim($param, '%{}');
        if (empty($param_key)) {
            $param_key = 'token';
        }

        // Ensure mandatory 'token' is always passed per documentation, and secondary token param if specified
        $body = [
            'receptor' => $local_phone,
            'template' => $template,
            'token'    => (string) $code,
            'type'     => in_array($type, ['sms', 'call']) ? $type : 'sms',
        ];

        if ($param_key !== 'token') {
            $body[$param_key] = (string) $code;
        }

        // Format user-friendly error message from OnlinePayamak response
        $format_error = function($status_code, $message) use ($template, $param_key) {
            $status_code = intval($status_code);
            switch ($status_code) {
                case 400:
                    return 'پارامترهای ارسالی ناقص هستند (شماره گیرنده، متن یا نام الگو ارسال نشده است).';
                case 401:
                    return 'حساب کاربری شما در سامانه آنلاین پیامک غیرفعال شده است.';
                case 402:
                    return 'عملیات ارسال پیامک در سامانه آنلاین پیامک ناموفق بود.';
                case 403:
                    return 'کلید شناسایی وب‌سرویس (API Key) واردشده در سامانه آنلاین پیامک نامعتبر است.';
                case 404:
                    return 'آدرس یا متد وب‌سرویس در دسترس نیست یا متد هنوز فعال نشده است.';
                case 405:
                    return 'روش ارسال درخواست نامعتبر است (باید POST باشد).';
                case 406:
                    return 'پارامترهای اجباری خالی ارسال شده‌اند.';
                case 407:
                    return 'دسترسی غیرمجاز یا عدم تطابق IP سرور شما با لیست IPهای مجاز در پنل آنلاین پیامک.';
                case 409:
                    return 'سرور ارسال موقتاً قادر به پاسخ نیست؛ لطفاً دقایقی دیگر تلاش نمایید.';
                case 411:
                    return 'شماره موبایل گیرنده در سامانه آنلاین پیامک نامعتبر تشخیص داده شد.';
                case 412:
                    return 'خط فرستنده پیامک نامعتبر است یا به حساب شما تعلق ندارد.';
                case 413:
                    return 'متن پیامک خالی است یا طول آن از حد مجاز بیشتر است.';
                case 414:
                    return 'حجم یا تعداد گیرنده‌های درخواست بیشتر از حد مجاز است.';
                case 416:
                    return 'آی‌پی سرور با آی‌پی‌های مجاز ثبت‌شده در پنل مطابقت ندارد.';
                case 417:
                    return 'تاریخ ارسال نامعتبر است.';
                case 418:
                    return 'اعتبار ریالی حساب آنلاین پیامک شما برای ارسال پیامک کافی نیست. لطفاً پنل خود را شارژ نمایید.';
                case 422:
                    return 'داده‌ها یا کد حاوی نویسه‌های غیرمجاز است.';
                case 424:
                    return 'الگوی پیامک (Template) با نام «' . esc_html($template) . '» در سامانه آنلاین پیامک پیدا نشد یا هنوز تایید نشده است.';
                case 426:
                    return 'استفاده از این متد وب‌سرویس برای حساب کاربری شما فعال نیست.';
                case 428:
                    return 'ارسال صوتی ممکن نیست؛ کد فقط باید شامل ارقام عددی باشد.';
                case 431:
                    return 'ساختار کد تایید با الگوی تعریف‌شده همخوانی ندارد.';
                case 432:
                    return 'متغیر جای‌خالی ' . esc_html($param_key) . ' در متن الگوی آنلاین پیامک پیدا نشد.';
                default:
                    return !empty($message) ? sanitize_text_field($message) : "خطای وب‌سرویس با کد وضعیت $status_code";
            }
        };

        // Strategy 1: Active Production Gateway (api.kavenegar.com)
        // Strategy 2: Dedicated Domain (api.onlinepayamak.com)
        $endpoints = [
            'https://api.kavenegar.com/v1/' . rawurlencode($apikey) . '/verify/lookup.json',
            'https://api.onlinepayamak.com/v1/' . rawurlencode($apikey) . '/verify/lookup.json',
        ];

        $last_error = '';

        foreach ($endpoints as $api_url) {
            $response = wp_remote_post($api_url, [
                'body'    => $body,
                'timeout' => 4,
            ]);

            if (is_wp_error($response)) {
                $last_error = $response->get_error_message();
                continue;
            }

            $response_code = wp_remote_retrieve_response_code($response);
            $response_body = wp_remote_retrieve_body($response);
            $json = json_decode($response_body, true);

            // If this endpoint returned 404 (endpoint not active on this host), failover to next endpoint
            if ($response_code === 404) {
                $last_error = 'آدرس وب‌سرویس روی این سرور در دسترس نبود.';
                continue;
            }

            if (is_array($json) && isset($json['return']['status'])) {
                $status = intval($json['return']['status']);
                if ($status === 200) {
                    $tracking_id = 'OK';
                    if (!empty($json['entries'][0]['messageid'])) {
                        $tracking_id = $json['entries'][0]['messageid'];
                    } elseif (is_array($json['entries']) && !empty($json['entries']['messageid'])) {
                        $tracking_id = $json['entries']['messageid'];
                    }
                    return ['success' => true, 'tracking_id' => (string) $tracking_id];
                }

                if ($status === 404) {
                    $last_error = 'متد در وب‌سرویس این سرور در دسترس نبود.';
                    continue;
                }

                $msg = isset($json['return']['message']) ? $json['return']['message'] : '';
                return ['success' => false, 'message' => $format_error($status, $msg)];
            }

            if ($response_code === 200) {
                return ['success' => true, 'tracking_id' => 'OK'];
            }

            $last_error = "پاسخ نامعتبر از سرور (کد وضعیت $response_code)";
        }

        $final_error = !empty($last_error) ? $last_error : 'خطا در برقراری ارتباط با وب‌سرویس سامانه آنلاین پیامک.';
        return ['success' => false, 'message' => $final_error];
    }

    /**
     * Get clean formatted badges array for cart items (variations, custom attributes)
     *
     * @param array $cart_item
     * @return array Array of ['key' => label, 'value' => display_value]
     */
    public static function get_cart_item_badges($cart_item) {
        $item_data = [];

        if (!empty($cart_item['data']) && is_callable([$cart_item['data'], 'is_type']) && $cart_item['data']->is_type('variation') && !empty($cart_item['variation']) && is_array($cart_item['variation'])) {
            foreach ($cart_item['variation'] as $name => $value) {
                if (!is_scalar($value) || '' === (string) $value) {
                    continue;
                }
                $value = (string) $value;
                $taxonomy = function_exists('wc_attribute_taxonomy_name') ? wc_attribute_taxonomy_name(str_replace('attribute_pa_', '', urldecode($name))) : '';

                if ($taxonomy && taxonomy_exists($taxonomy)) {
                    $term = get_term_by('slug', $value, $taxonomy);
                    if (!is_wp_error($term) && $term && $term->name) {
                        $value = $term->name;
                    }
                    $label = function_exists('wc_attribute_label') ? wc_attribute_label($taxonomy) : $taxonomy;
                } else {
                    $value = apply_filters('woocommerce_variation_option_name', $value, null, $taxonomy, $cart_item['data']);
                    $label = function_exists('wc_attribute_label') ? wc_attribute_label(str_replace('attribute_', '', $name), $cart_item['data']) : str_replace('attribute_', '', $name);
                }

                $label = rtrim(trim($label), ':');
                if (strpos($label, 'pa_') === 0) {
                    $label = substr($label, 3);
                }

                $item_data[] = [
                    'key'   => $label,
                    'value' => rawurldecode((string) $value),
                ];
            }
        }

        $item_data = apply_filters('woocommerce_get_item_data', $item_data, $cart_item);

        $badges = [];
        if (is_array($item_data)) {
            foreach ($item_data as $data) {
                if (!is_array($data) || !empty($data['hidden'])) {
                    continue;
                }
                $label   = !empty($data['key']) ? $data['key'] : ($data['name'] ?? '');
                $display = !empty($data['display']) ? $data['display'] : ($data['value'] ?? '');
                if (!is_scalar($label) && (!is_object($label) || !method_exists($label, '__toString'))) {
                    continue;
                }
                if (!is_scalar($display) && (!is_object($display) || !method_exists($display, '__toString'))) {
                    continue;
                }
                $label = rtrim(trim(wp_strip_all_tags((string) $label)), ':');
                if (strpos($label, 'pa_') === 0) {
                    $label = substr($label, 3);
                }
                $display = trim(wp_strip_all_tags((string) $display));
                if ($label !== '' && $display !== '') {
                    $badges[] = [
                        'key'   => $label,
                        'value' => $display,
                    ];
                }
            }
        }

        return $badges;
    }

    /**
     * Check if the mobile bottom navigation bar should be displayed on the current page
     */
    public static function is_mobile_bottom_nav_visible() {
        // 1. Check Master switch
        $enable = self::get_option('mobile_show_bottom_bar', '1');
        if ($enable !== '1' && $enable !== 1 && $enable !== true) {
            return false;
        }

        // 2. Hide on single product if option set (default enabled)
        $hide_on_product = self::get_option('mobile_bottom_nav_hide_on_product', '1');
        if ($hide_on_product === '1' || $hide_on_product === 1 || $hide_on_product === true) {
            if ((function_exists('is_product') && is_product()) || is_singular('product')) {
                return false;
            }
        }

        // 3. Hide on cart / checkout if option set
        $hide_on_cart_checkout = self::get_option('mobile_bottom_nav_hide_on_cart_checkout', '0');
        if ($hide_on_cart_checkout === '1' || $hide_on_cart_checkout === 1 || $hide_on_cart_checkout === true) {
            if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout())) {
                return false;
            }
        }

        // 4. Display mode condition
        $mode = self::get_option('mobile_bottom_nav_display_mode', 'all');

        if ($mode === 'home_only') {
            return (is_front_page() || is_home());
        }

        if ($mode === 'shop_only') {
            return (function_exists('is_shop') && (is_shop() || is_product_category() || is_product_tag()));
        }

        if ($mode === 'specific_pages' || $mode === 'exclude_pages') {
            $pages_raw = self::get_option('mobile_bottom_nav_specific_pages', '');
            $selected_pages = [];
            if (is_array($pages_raw)) {
                $selected_pages = array_map('intval', $pages_raw);
            } elseif (is_string($pages_raw) && $pages_raw !== '') {
                $decoded = json_decode($pages_raw, true);
                if (is_array($decoded)) {
                    $selected_pages = array_map('intval', $decoded);
                } else {
                    $selected_pages = array_map('intval', array_filter(array_map('trim', explode(',', $pages_raw))));
                }
            }

            $current_page_id = get_queried_object_id();
            $in_list = in_array((int) $current_page_id, $selected_pages, true);

            if ($mode === 'specific_pages') {
                return $in_list;
            } elseif ($mode === 'exclude_pages') {
                return !$in_list;
            }
        }

        return true;
    }

}

