<?php
namespace Dakhl\Core {

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dakhl Theme Currency Reference & Toman Badge Provider
 * 
 * مرجع رسمی و مرکزی آیکون و بج «تومان» در قالب رخسار
 * 
 * نحوه استفاده در هر کجای قالب:
 * 1. با تابع سراسری: <?php echo dakhl_toman_svg(); ?>
 * 2. با متد کلاس: <?php echo \Dakhl\Core\DakhlCurrency::get_toman_svg(); ?>
 * 3. با تغییر رنگ دلخواه: <?php echo dakhl_toman_svg('#008060'); ?> یا <?php echo dakhl_toman_svg('currentColor'); ?>
 * 
 * @package Dakhl
 */
class DakhlCurrency {

    /**
     * کد خام SVG بج تومان
     */
    const TOMAN_SVG_TEMPLATE = '<svg class="dakhl-toman-svg" width="13" height="12" viewBox="0 0 13 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.32 6.118c.315-.154.552-.308.789-.539l.473-.692c.079-.308.158-.616.158-.924h7.492c.473 0 .867-.154 1.183-.385.236-.308.394-.692.394-1.231V.5h-1.025v1.77c0 .385-.237.616-.631.616H3.74V2.5c0-.385-.08-.616-.158-.924 0-.23-.158-.461-.316-.615a1.654 1.654 0 0 0-.473-.308C2.557.577 2.32.5 2.163.5c-.316 0-.553.077-.79.154C1.217.808.98.884.9 1.116c-.157.154-.315.307-.315.538-.079.231-.158.462-.158.693 0 .23 0 .462.08.693.078.23.157.384.236.538.157.077.315.231.552.308.236.077.473.077.867.077h.631c0 .154-.079.308-.079.462-.079.154-.236.308-.315.462-.079.076-.237.153-.473.23a1.515 1.515 0 0 1-.631.154H.27V6.35h1.025c.394-.077.71-.154 1.025-.231zm-.158-3.232c-.315 0-.473 0-.63-.154-.08-.077-.158-.231-.158-.462 0-.23.079-.462.157-.539.158-.077.316-.154.552-.154.237 0 .395.077.552.231.158.154.158.385.158.693v.462h-.63v-.077z" fill="{COLOR}"/><path d="M10.442.5H7.445v.923h2.997V.5zM12.73 8.504c-.08-.231-.158-.385-.316-.539-.157-.154-.315-.308-.552-.385a1.515 1.515 0 0 0-.63-.154c-.237 0-.474.077-.71.154-.237.077-.395.231-.552.385-.158.154-.237.308-.316.539-.079.23-.079.462-.079.692v.231c0 .231-.079.308-.158.462-.157.077-.315.154-.552.154H8.55a.61.61 0 0 1-.394-.154c-.08-.154-.158-.308-.158-.462V5.733H6.973v3.848c0 .308 0 .539.079.693.078.154.157.308.315.462.158.076.237.23.473.23.158.077.316.077.552.077h.552c.158 0 .395-.077.552-.153.158-.078.395-.231.474-.462.157.23.315.384.552.461.236.077.473.154.788.154.473 0 .947-.153 1.183-.461.316-.308.473-.77.473-1.309a9.513 9.513 0 0 0-.236-.77zM11.23 9.966c-.236 0-.394-.077-.473-.154-.236-.154-.236-.308-.236-.539 0-.23.078-.384.157-.538.08-.154.316-.231.552-.231.237 0 .474.077.552.23.08.155.158.309.158.54-.079.461-.315.692-.71.692zM4.923 8.504c0 .23 0 .384-.08.615l-.236.462c-.158.154-.315.23-.473.308a1.607 1.607 0 0 1-.71.154h-.71c-.236 0-.473 0-.71-.077-.157-.154-.315-.231-.394-.385-.079-.154-.236-.308-.236-.462-.08-.154-.08-.384-.08-.615v-.847H.27v.924c0 .77.236 1.385.63 1.847.395.461.947.692 1.735.692h.79c.393 0 .709-.077 1.024-.23.316-.155.552-.309.789-.54.237-.23.394-.538.473-.846.08-.308.158-.616.158-1v-2.77l-1.025-.078.079 2.848z" fill="{COLOR}"/><path d="M3.74 7.426H2.557v1.077H3.74V7.426z" fill="{COLOR}"/></svg>';

    /**
     * دریافت کد SVG بج تومان
     * 
    /**
     * بررسی فعال بودن نماد اختصاصی تومان از فونت بارگذاری شده
     *
     * @return bool
     */
    public static function is_font_toman_active() {
        if (!class_exists('\\Dakhl\\Core\\Helper')) {
            return false;
        }

        $site_font_type = \Dakhl\Core\Helper::get_option('site_font_type', 'vazirmatn');
        if ($site_font_type !== 'custom') {
            return false;
        }

        $mode = \Dakhl\Core\Helper::get_option('site_font_toman_mode', 'auto');
        if ($mode === 'svg') {
            return false;
        }
        if ($mode === 'font') {
            return true;
        }

        // Mode is 'auto': check if font has detected Toman badge
        $has_badge = \Dakhl\Core\Helper::get_option('site_font_has_toman_badge', '0');
        return ($has_badge === '1');
    }

    /**
     * تولید یا دریافت تگ بج SVG تومان
     * 
     * @param string $color رنگ دلخواه آیکون (پیش‌فرض: #021959)
     * @param string $extra_classes کلاس‌های اضافی برای کانتینر
     * @return string
     */
    public static function get_toman_svg($color = '#021959', $extra_classes = '') {
        if (self::is_font_toman_active()) {
            $classes = 'dakhl-toman-custom dakhl-toman-font-badge';
            if (!empty($extra_classes)) {
                $classes .= ' ' . esc_attr($extra_classes);
            }
            return '<span class="' . $classes . '">تومان</span>';
        }

        $fill_color = !empty($color) ? esc_attr($color) : '#021959';
        $svg = str_replace('{COLOR}', $fill_color, self::TOMAN_SVG_TEMPLATE);
        
        $classes = 'dakhl-toman-custom dakhl-toman-svg-badge';
        if (!empty($extra_classes)) {
            $classes .= ' ' . esc_attr($extra_classes);
        }

        return '<span class="' . $classes . '">' . $svg . '</span>';
    }

    /**
     * دریافت کد خام SVG بدون هیچ تگ اضافی
     * 
     * @param string $color رنگ دلخواه آیکون (پیش‌فرض: #021959)
     * @return string
     */
    public static function get_raw_svg($color = '#021959') {
        $fill_color = !empty($color) ? esc_attr($color) : '#021959';
        return str_replace('{COLOR}', $fill_color, self::TOMAN_SVG_TEMPLATE);
    }

    /**
     * چاپ مستقیم بج تومان
     * 
     * @param string $color
     * @param string $extra_classes
     */
    public static function render($color = '#021959', $extra_classes = '') {
        echo self::get_toman_svg($color, $extra_classes);
    }

    /**
     * بررسی اینکه آیا زمینه فعلی مربوط به افزونه منوفا (Menufa) است یا خیر
     * منوفا در جاوااسکریپت از textContent استفاده می‌کند و نماد واحد پول باید متنی باشد تا کد خام SVG چاپ نشود
     * 
     * @return bool
     */
    public static function is_menufa_context() {
        // 1. بررسی درخواست‌های REST مربوط به منوفا
        if (!empty($_SERVER['REQUEST_URI'])) {
            if (strpos($_SERVER['REQUEST_URI'], '/menufa/') !== false || strpos($_SERVER['REQUEST_URI'], '/wp-json/menufa/') !== false) {
                return true;
            }
        }

        // 2. بررسی پشته فراخوانی (debug_backtrace) جهت تشخیص هرگونه صدا زدن از سمت کدهای افزونه منوفا
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 25);
        foreach ($trace as $frame) {
            if (isset($frame['file']) && (strpos($frame['file'], 'plugins/menufa') !== false || strpos($frame['file'], 'plugins\\menufa') !== false)) {
                return true;
            }
        }

        // 3. بررسی صفحه منوی آنلاین منوفا
        if (class_exists('\MenuFa\Core\MenuPageSettings') && \MenuFa\Core\MenuPageSettings::is_current_request()) {
            return true;
        }

        if (function_exists('is_singular') && is_singular()) {
            $post = get_post();
            if ($post && has_shortcode($post->post_content, 'menufa_menu')) {
                return true;
            }
        }

        $menufa_page_id = (int) get_option('menufa_menu_page_id', 0);
        if ($menufa_page_id > 0 && function_exists('get_the_ID') && get_the_ID() === $menufa_page_id) {
            return true;
        }

        return false;
    }

    /**
     * بررسی اینکه آیا زمینه فعلی مربوط به پیشخوان وردپرس است یا خیر
     * در پیشخوان وردپرس نماد باید متنی ساده باشد تا از خرابی در اینپوت‌ها و جداول جلوگیری شود
     * 
     * @return bool
     */
    public static function is_admin_request() {
        if (!is_admin()) {
            return false;
        }

        // در صورت اجرای ایجکس، بررسی می‌کنیم درخواست از پیشخوان ارسال شده یا فرانت‌اند
        if (defined('DOING_AJAX') && DOING_AJAX) {
            if (!is_user_logged_in()) {
                return false;
            }

            $referer = wp_get_referer();
            if ($referer && strpos($referer, '/wp-admin/') === false) {
                return false;
            }

            if (isset($_GET['wc-ajax']) || isset($_POST['wc-ajax'])) {
                return false;
            }
        }

        return true;
    }

    /**
     * فیلتر نماد پول ووکامرس برای بازگرداندن بج SVG تومان
     * 
     * @param string $currency_symbol
     * @param string $currency
     * @return string
     */
    public static function filter_currency_symbol($currency_symbol, $currency = '') {
        // در پیشخوان مدیریت وردپرس همواره متن ساده بازگردانده می‌شود تا تداخل ایجاد نشود
        if (self::is_admin_request()) {
            return ($currency === 'IRR' || $currency_symbol === 'ریال') ? 'ریال' : 'تومان';
        }

        // در منوفا نماد پول باید متنی باشد چون menufa-frontend در JS از textContent استفاده می‌کند
        if (self::is_menufa_context()) {
            return 'تومان';
        }

        if (self::is_font_toman_active()) {
            return '<span class="woocommerce-Price-currencySymbol dakhl-toman-font-badge">تومان</span>';
        }

        if (strpos($currency_symbol, 'dakhl-toman-svg') !== false) {
            return $currency_symbol;
        }
        return self::get_toman_svg();
    }

    /**
     * تزریق استایل و اسکریپت سازگاری با افزونه منوفا
     * جایگزینی تمیز و بلادرنگ نماد متنی تومان با آیکون SVG در فرانت‌اند منوفا
     */
    public static function enqueue_menufa_compatibility() {
        if (!self::is_menufa_context() && !wp_script_is('menufa-frontend', 'enqueued') && !wp_script_is('menufa-frontend', 'registered')) {
            return;
        }

        $custom_css = '
            .menufa-app .dakhl-toman-custom,
            .menufa-product-modal .dakhl-toman-custom {
                color: inherit !important;
                padding: 0 !important;
                margin: 0 !important;
                line-height: 1 !important;
                font-size: inherit !important;
            }
            .menufa-app .dakhl-toman-svg-badge,
            .menufa-product-modal .dakhl-toman-svg-badge {
                display: inline-flex !important;
                align-items: center !important;
                vertical-align: middle !important;
                line-height: 1 !important;
                margin: 0 4px !important;
                color: inherit !important;
            }
            .menufa-app .dakhl-toman-svg-badge svg,
            .menufa-product-modal .dakhl-toman-svg-badge svg,
            .menufa-app svg.dakhl-toman-svg,
            .menufa-product-modal svg.dakhl-toman-svg {
                display: inline-block !important;
                vertical-align: middle !important;
                width: 18px !important;
                height: 16.5px !important;
                flex-shrink: 0 !important;
            }
            .menufa-app .dakhl-toman-svg-badge svg path,
            .menufa-product-modal .dakhl-toman-svg-badge svg path,
            .menufa-app svg.dakhl-toman-svg path,
            .menufa-product-modal svg.dakhl-toman-svg path {
                fill: currentColor !important;
            }

            /* Product modal footer price styling */
            .menufa-product-modal__footer .menufa-product-card__price {
                display: inline-flex !important;
                align-items: center !important;
                vertical-align: middle !important;
                line-height: 1 !important;
                gap: 5px !important;
                color: var(--dm-color-price, #ffffff) !important;
                font-size: 17px !important;
            }
            .menufa-product-modal__footer .woocommerce-Price-amount {
                display: inline-flex !important;
                align-items: center !important;
                gap: 5px !important;
                color: inherit !important;
            }
            .menufa-product-modal__footer .woocommerce-Price-currencySymbol {
                display: inline-flex !important;
                align-items: center !important;
                vertical-align: middle !important;
                color: inherit !important;
                line-height: 1 !important;
                margin: 0 !important;
            }
            .menufa-product-modal__footer .dakhl-toman-svg-badge svg {
                width: 19px !important;
                height: 17.5px !important;
            }
            .menufa-product-modal__footer .dakhl-toman-svg-badge svg path {
                fill: currentColor !important;
            }

            /* Floating cart toggle */
            .menufa-floating-cart__toggle .dakhl-toman-svg-badge svg {
                fill: #ffffff !important;
                width: 17px !important;
                height: 15.5px !important;
            }
            .menufa-floating-cart__toggle .dakhl-toman-svg-badge svg path {
                fill: #ffffff !important;
            }

            .menufa-product-card__price .dakhl-toman-svg-badge svg path {
                fill: currentColor !important;
            }
        ';
        $target_style = wp_style_is('menufa-frontend', 'enqueued') ? 'menufa-frontend' : (wp_style_is('dakhl-theme-style', 'enqueued') ? 'dakhl-theme-style' : '');
        if ($target_style) {
            wp_add_inline_style($target_style, $custom_css);
        }

        $svg_html = self::get_raw_svg('currentColor');
        $custom_js = '(function() {
            var svgToman = \'<span class="dakhl-toman-svg-badge" style="color:inherit!important;display:inline-flex!important;align-items:center!important;vertical-align:middle!important;margin:0 4px!important;"><svg class="dakhl-toman-svg" width="18" height="16.5" viewBox="0 0 13 12" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M2.32 6.118c.315-.154.552-.308.789-.539l.473-.692c.079-.308.158-.616.158-.924h7.492c.473 0 .867-.154 1.183-.385.236-.308.394-.692.394-1.231V.5h-1.025v1.77c0 .385-.237.616-.631.616H3.74V2.5c0-.385-.08-.616-.158-.924 0-.23-.158-.461-.316-.615a1.654 1.654 0 0 0-.473-.308C2.557.577 2.32.5 2.163.5c-.316 0-.553.077-.79.154C1.217.808.98.884.9 1.116c-.157.154-.315.307-.315.538-.079.231-.158.462-.158.693 0 .23 0 .462.08.693.078.23.157.384.236.538.157.077.315.231.552.308.236.077.473.077.867.077h.631c0 .154-.079.308-.079.462-.079.154-.236.308-.315.462-.079.076-.237.153-.473.23a1.515 1.515 0 0 1-.631.154H.27V6.35h1.025c.394-.077.71-.154 1.025-.231zm-.158-3.232c-.315 0-.473 0-.63-.154-.08-.077-.158-.231-.158-.462 0-.23.079-.462.157-.539.158-.077.316-.154.552-.154.237 0 .395.077.552.231.158.154.158.385.158.693v.462h-.63v-.077z" fill="currentColor"/><path d="M10.442.5H7.445v.923h2.997V.5zM12.73 8.504c-.08-.231-.158-.385-.316-.539-.157-.154-.315-.308-.552-.385a1.515 1.515 0 0 0-.63-.154c-.237 0-.474.077-.71.154-.237.077-.395.231-.552.385-.158.154-.237.308-.316.539-.079.23-.079.462-.079.692v.231c0 .231-.079.308-.158.462-.157.077-.315.154-.552.154H8.55a.61.61 0 0 1-.394-.154c-.08-.154-.158-.308-.158-.462V5.733H6.973v3.848c0 .308 0 .539.079.693.078.154.157.308.315.462.158.076.237.23.473.23.158.077.316.077.552.077h.552c.158 0 .395-.077.552-.153.158-.078.395-.231.474-.462.157.23.315.384.552.461.236.077.473.154.788.154.473 0 .947-.153 1.183-.461.316-.308.473-.77.473-1.309a9.513 9.513 0 0 0-.236-.77zM11.23 9.966c-.236 0-.394-.077-.473-.154-.236-.154-.236-.308-.236-.539 0-.23.078-.384.157-.538.08-.154.316-.231.552-.231.237 0 .474.077.552.23.08.155.158.309.158.54-.079.461-.315.692-.71.692zM4.923 8.504c0 .23 0 .384-.08.615l-.236.462c-.158.154-.315.23-.473.308a1.607 1.607 0 0 1-.71.154h-.71c-.236 0-.473 0-.71-.077-.157-.154-.315-.231-.394-.385-.079-.154-.236-.308-.236-.462-.08-.154-.08-.384-.08-.615v-.847H.27v.924c0 .77.236 1.385.63 1.847.395.461.947.692 1.735.692h.79c.393 0 .709-.077 1.024-.23.316-.155.552-.309.789-.54.237-.23.394-.538.473-.846.08-.308.158-.616.158-1v-2.77l-1.025-.078.079 2.848z" fill="currentColor"/><path d="M3.74 7.426H2.557v1.077H3.74V7.426z" fill="currentColor"/></svg></span>\';
            var isUpdating = false;

            function fixElement(el) {
                if (!el || isUpdating) return;
                var text = el.textContent || "";
                
                if (el.querySelector(".dakhl-toman-svg-badge") && text.indexOf("تومان") === -1 && text.indexOf("dakhl-toman") === -1) {
                    return;
                }

                // If element has raw HTML string dumped by textContent
                if (text.indexOf("dakhl-toman") !== -1 || text.indexOf("<svg") !== -1 || text.indexOf("svg class=") !== -1) {
                    var digits = text.replace(/<[^>]*>/g, "").replace(/span\s+class=[^>]*>/g, "").replace(/svg[^>]*>.*?<\/svg>/g, "");
                    digits = digits.replace(/[a-zA-Z0-9_="-.:;{}#]+/g, "").trim();
                    digits = digits.replace(/[^۰-۹0-9,،\s]/g, "").trim();
                    if (digits) {
                        isUpdating = true;
                        el.innerHTML = digits + " " + svgToman;
                        isUpdating = false;
                        return;
                    }
                }

                // If element has plain text "تومان"
                if (text.indexOf("تومان") !== -1) {
                    isUpdating = true;
                    if (el.classList.contains("woocommerce-Price-currencySymbol")) {
                        el.innerHTML = svgToman;
                    } else {
                        var num = text.replace(/تومان/g, "").trim();
                        el.innerHTML = (num ? num + " " : "") + svgToman;
                    }
                    isUpdating = false;
                }
            }

            function scan() {
                var selector = "[data-menufa-cart-total], [data-menufa-cart-summary], .menufa-floating-cart__item-total, .menufa-orders-modal__item-total, .menufa-orders-modal__order-total, .menufa-product-card__price .woocommerce-Price-currencySymbol, .menufa-product-modal .woocommerce-Price-currencySymbol, .menufa-product-modal__footer .woocommerce-Price-currencySymbol";
                var els = document.querySelectorAll(selector);
                for (var i = 0; i < els.length; i++) {
                    fixElement(els[i]);
                }
            }

            function setup() {
                scan();
                var observer = new MutationObserver(function() {
                    if (isUpdating) return;
                    scan();
                });
                observer.observe(document.body, { childList: true, subtree: true, characterData: true });
            }

            if (document.readyState === "loading") {
                document.addEventListener("DOMContentLoaded", setup);
            } else {
                setup();
            }
        })();';

        $target_script = wp_script_is('menufa-frontend', 'enqueued') ? 'menufa-frontend' : (wp_script_is('dakhl-theme-script', 'enqueued') ? 'dakhl-theme-script' : '');
        if ($target_script) {
            wp_add_inline_script($target_script, $custom_js);
        }
    }

    /**
     * اصلاح اعداد فارسی در تگ‌های SVG به اعداد انگلیسی استاندارد
     * این متد از خراب شدن viewBox و path و رنگ‌های SVG توسط افزونه‌های فارسی‌ساز جلوگیری می‌کند
     * 
     * @param string $html
     * @return string
     */
    public static function fix_svg_digits($html) {
        if (empty($html) || !is_string($html) || strpos($html, '<svg') === false) {
            return $html;
        }
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹', '٫'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9', '.'];

        return preg_replace_callback('/<svg\b[^>]*>.*?<\/svg>/su', function($matches) use ($persian, $english) {
            return str_replace($persian, $english, $matches[0]);
        }, $html);
    }
} // end class DakhlCurrency
} // end namespace Dakhl\Core

namespace {
    // Global helper functions in root namespace for simple theme-wide usage
    if (!function_exists('dakhl_toman_svg')) {
        /**
         * تابع سراسری کمکی برای دریافت بج SVG تومان در هر کجای قالب
         * 
         * @param string $color رنگ دلخواه آیکون (پیش‌فرض #021959 یا مثلا #008060)
         * @param string $extra_classes کلاس‌های دلخواه
         * @return string
         */
        function dakhl_toman_svg($color = '#021959', $extra_classes = '') {
            return \Dakhl\Core\DakhlCurrency::get_toman_svg($color, $extra_classes);
        }
    }

    if (!function_exists('dakhl_toman_badge')) {
        /**
         * نام مستعار تابع سراسری بج تومان جهت سهولت بیشتر
         * 
         * @param string $color رنگ دلخواه آیکون
         * @param string $extra_classes کلاس‌های دلخواه
         * @return string
         */
        function dakhl_toman_badge($color = '#021959', $extra_classes = '') {
            return \Dakhl\Core\DakhlCurrency::get_toman_svg($color, $extra_classes);
        }
    }

    // Auto hook into WooCommerce currency symbol
    add_filter('woocommerce_currency_symbol', ['\Dakhl\Core\DakhlCurrency', 'filter_currency_symbol'], 20, 2);

    // Enforce Iranian Toman Currency and remove decimals across the theme
    add_filter('woocommerce_currency', function($currency) {
        if (empty($currency) || $currency === 'USD') {
            return 'IRT';
        }
        return $currency;
    }, 20);

    add_filter('wc_get_price_decimals', function($decimals) {
        return 0;
    }, 20);

    add_filter('woocommerce_price_num_decimals', function($decimals) {
        return 0;
    }, 20);

    // Auto hook Menufa compatibility assets
    add_action('wp_enqueue_scripts', ['\Dakhl\Core\DakhlCurrency', 'enqueue_menufa_compatibility'], 99);

    // Protect all SVG tags across WooCommerce prices and totals from being corrupted by Persian number filters
    $price_filters = [
        'wc_price',
        'woocommerce_get_price_html',
        'woocommerce_cart_item_price',
        'woocommerce_cart_item_subtotal',
        'woocommerce_cart_subtotal',
        'woocommerce_cart_shipping_method_full_label',
        'woocommerce_cart_total',
        'woocommerce_order_formatted_line_subtotal',
    ];
    foreach ($price_filters as $filter) {
        add_filter($filter, ['\Dakhl\Core\DakhlCurrency', 'fix_svg_digits'], 99999);
    }
}
