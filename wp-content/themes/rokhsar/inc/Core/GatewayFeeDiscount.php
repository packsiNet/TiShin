<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * سیستم مدیریت کارمزد و تخفیف دستی درگاه‌های پرداخت رخسار
 * 
 * امکان تعیین کارمزد یا تخفیف به صورت ثابت یا درصدی برای هر درگاه،
 * با رعایت تدابیر امنیتی و به‌روزرسانی آنی در صفحه تسویه‌حساب.
 * 
 * @package Dakhl
 */
class GatewayFeeDiscount {

    const OPTION_KEY = 'dakhl_gateway_rules';
    const NONCE_ACTION = 'dakhl_save_gateway_fees_action';
    const NONCE_NAME = 'dakhl_gateway_fees_nonce';

    /**
     * راه‌اندازی و ثبت قلاب‌ها
     */
    public static function init() {
        if (!class_exists('WooCommerce')) {
            return;
        }

        // قلاب‌های بخش مدیریت
        if (is_admin()) {
            add_action('admin_menu', [__CLASS__, 'register_admin_menu'], 70);
            add_action('admin_post_dakhl_save_gateway_fees', [__CLASS__, 'handle_save_settings']);
        }

        // قلاب‌های ایجکس تغییر درگاه پرداخت در فرانت‌اند
        add_action('wp_ajax_dakhl_select_payment_gateway', [__CLASS__, 'ajax_select_payment_gateway']);
        add_action('wp_ajax_nopriv_dakhl_select_payment_gateway', [__CLASS__, 'ajax_select_payment_gateway']);

        // قلاب‌های بخش سبد خرید و تسویه‌حساب
        add_action('woocommerce_cart_calculate_fees', [__CLASS__, 'apply_gateway_fee_or_discount'], 20, 1);
        add_action('wp_footer', [__CLASS__, 'enqueue_checkout_script']);
        add_action('wp_head', [__CLASS__, 'output_frontend_styles']);
    }

    /**
     * ثبت زیرمنوی تنظیمات در پیشخوان ووکامرس و قالب
     */
    public static function register_admin_menu() {
        // افزودن در منوی ووکامرس
        add_submenu_page(
            'woocommerce',
            'کارمزد و تخفیف درگاه‌ها',
            'کارمزد و تخفیف درگاه‌ها',
            'manage_woocommerce',
            'dakhl-gateway-fees',
            [__CLASS__, 'render_admin_page']
        );

        // افزودن در منوی تنظیمات قالب رخسار
        add_submenu_page(
            'dakhl-settings',
            'کارمزد و تخفیف درگاه‌ها',
            'کارمزد و تخفیف درگاه‌ها',
            'manage_woocommerce',
            'dakhl-gateway-fees',
            [__CLASS__, 'render_admin_page']
        );
    }

    /**
     * دریافت تنظیمات ذخیره‌شده با مقادیر پیش‌فرض
     */
    public static function get_settings() {
        $defaults = [
            'global_enabled' => '1',
            'show_badge'     => '1',
            'gateways'       => [],
        ];
        $settings = get_option(self::OPTION_KEY, []);
        return wp_parse_args($settings, $defaults);
    }

    /**
     * پاک‌سازی ایمن شناسه درگاه با حفظ حروف بزرگ و کوچک
     */
    public static function clean_gateway_id($id) {
        return preg_replace('/[^a-zA-Z0-9_\-]/', '', (string) $id);
    }

    /**
     * دریافت قاعده برای درگاه به صورت تطابق دقیق یا غیرحساس به حروف
     */
    public static function get_gateway_rule($gateway_id) {
        $settings = self::get_settings();
        if (empty($settings['gateways']) || !is_array($settings['gateways'])) {
            return [];
        }

        // ۱. بررسی تطابق مستقیم
        if (isset($settings['gateways'][$gateway_id])) {
            return (array) $settings['gateways'][$gateway_id];
        }

        // ۲. بررسی تطابق بدون حساسیت به حروف بزرگ و کوچک
        $target_lower = strtolower((string) $gateway_id);
        foreach ($settings['gateways'] as $key => $rule) {
            if (strtolower((string) $key) === $target_lower) {
                return (array) $rule;
            }
        }

        return [];
    }

    /**
     * بررسی فعال بودن درگاه در درگاه‌های فعال ووکامرس
     */
    public static function is_gateway_available($gateway_id) {
        if (!function_exists('WC') || !WC()->payment_gateways) {
            return false;
        }

        $available = WC()->payment_gateways->get_available_payment_gateways();
        if (isset($available[$gateway_id])) {
            return true;
        }

        $target_lower = strtolower((string) $gateway_id);
        foreach ($available as $key => $gw) {
            if (strtolower((string) $key) === $target_lower) {
                return true;
            }
        }

        return false;
    }

    /**
     * رندر صفحه تنظیمات در پیشخوان وردپرس
     */
    public static function render_admin_page() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('دسترسی شما به این بخش محدود شده است.');
        }

        $settings = self::get_settings();
        $gateways = WC()->payment_gateways ? WC()->payment_gateways->payment_gateways() : [];
        $currency_symbol = function_exists('get_woocommerce_currency_symbol') ? wp_strip_all_tags(get_woocommerce_currency_symbol()) : 'تومان';
        $currency_symbol = !empty($currency_symbol) ? $currency_symbol : 'تومان';
        $is_updated = isset($_GET['updated']) && $_GET['updated'] === 'true';
        ?>
        <div class="wrap dakhl-admin-gateway-wrap" style="max-width: 1100px; margin-top: 20px; direction: rtl; font-family: inherit;">
            
            <h1 class="wp-heading-inline" style="margin-bottom: 15px; font-weight: 800; font-size: 22px;">
                تنظیمات کارمزد و تخفیف درگاه‌های پرداخت
            </h1>
            <hr class="wp-header-end" style="margin-bottom: 20px;">

            <?php if ($is_updated) : ?>
                <div class="notice notice-success is-dismissible" style="border-radius: 6px; padding: 12px 18px; margin-bottom: 20px;">
                    <p style="margin: 0; font-size: 14px; font-weight: 600; color: #065f46;">
                        تنظیمات کارمزد و تخفیف درگاه‌های پرداخت با موفقیت ذخیره شد.
                    </p>
                </div>
            <?php endif; ?>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top: 15px;">
                <input type="hidden" name="action" value="dakhl_save_gateway_fees">
                <?php wp_nonce_field(self::NONCE_ACTION, self::NONCE_NAME); ?>

                <!-- تنظیمات عمومی -->
                <div style="background: #ffffff; border-radius: 10px; border: 1px solid #e2e8f0; padding: 20px 24px; margin-bottom: 25px; display: flex; flex-wrap: wrap; gap: 30px;">
                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; user-select: none;">
                        <input type="checkbox" name="global_enabled" value="1" <?php checked($settings['global_enabled'], '1'); ?> style="width: 18px; height: 18px; accent-color: #2563eb;">
                        <span style="font-weight: 700; color: #1e293b; font-size: 14px;">فعال‌سازی کلی سیستم کارمزد و تخفیف</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 10px; cursor: pointer; user-select: none;">
                        <input type="checkbox" name="show_badge" value="1" <?php checked($settings['show_badge'], '1'); ?> style="width: 18px; height: 18px; accent-color: #2563eb;">
                        <span style="font-weight: 700; color: #1e293b; font-size: 14px;">نمایش برچسب میزان تخفیف یا کارمزد کنار عنوان درگاه در تسویه‌حساب</span>
                    </label>
                </div>

                <!-- راهنمای ورودی‌ها -->
                <div style="background: #eff6ff; border-radius: 10px; border-right: 4px solid #3b82f6; padding: 15px 20px; margin-bottom: 25px; font-size: 13px; color: #1e40af; line-height: 1.7;">
                    <strong>نحوه تنظیم مقادیر:</strong>
                    <ul style="margin: 6px 0 0 0; padding-right: 20px; list-style-type: disc;">
                        <li>جهت اعمال <strong>کارمزد</strong>، عدد را به صورت مثبت وارد کنید (مثال: ۵۰۰۰ یا ۳).</li>
                        <li>جهت اعمال <strong>تخفیف</strong>، عدد را با علامت منفی وارد کنید (مثال: ۵۰۰۰- یا ۲-).</li>
                        <li>در حالت درصدی، درصد بر روی مجموع بهای کالاهای سبد خرید محاسبه می‌شود و هرگز فاکتور منفی نخواهد شد.</li>
                    </ul>
                </div>

                <!-- فهرست درگاه‌های پرداخت -->
                <div style="display: flex; flex-direction: column; gap: 20px;">
                    <?php if (empty($gateways)) : ?>
                        <div style="padding: 25px; text-align: center; color: #64748b; background: #f8fafc; border-radius: 10px;">
                            هیچ درگاه پرداختی در ووکامرس یافت نشد.
                        </div>
                    <?php else : ?>
                        <?php foreach ($gateways as $gateway_id => $gateway) : 
                            $rule = self::get_gateway_rule($gateway_id);
                            $is_active = !empty($rule['enabled']);
                            $type = isset($rule['type']) ? $rule['type'] : 'percentage';
                            $amount = isset($rule['amount']) ? $rule['amount'] : '';
                            $title = isset($rule['title']) ? $rule['title'] : '';
                            $min_total = isset($rule['min_total']) ? $rule['min_total'] : '';
                            $max_discount = isset($rule['max_discount']) ? $rule['max_discount'] : '';
                            $gw_enabled = $gateway->enabled === 'yes';
                        ?>
                            <div style="background: #ffffff; border: 1px solid <?php echo $is_active ? '#93c5fd' : '#e2e8f0'; ?>; border-radius: 12px; padding: 22px; transition: all 0.2s ease;">
                                <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 15px; margin-bottom: 18px; padding-bottom: 14px; border-bottom: 1px solid #f1f5f9;">
                                    <div style="display: flex; align-items: center; gap: 12px;">
                                        <span style="display: inline-block; width: 10px; height: 10px; border-radius: 50%; background: <?php echo $gw_enabled ? '#10b981' : '#cbd5e1'; ?>;"></span>
                                        <strong style="font-size: 16px; color: #0f172a;">
                                            <?php 
                                            $raw_gw_title = !empty($gateway->title) ? $gateway->title : (!empty($gateway->method_title) ? $gateway->method_title : $gateway_id);
                                            echo esc_html(wp_strip_all_tags($raw_gw_title)); 
                                            ?>
                                        </strong>
                                        <span style="font-size: 12px; color: #64748b; background: #f1f5f9; padding: 3px 8px; border-radius: 6px;">
                                            <?php echo esc_html($gateway_id); ?>
                                        </span>
                                        <?php if (!$gw_enabled) : ?>
                                            <span style="font-size: 11px; color: #dc2626; background: #fee2e2; padding: 2px 7px; border-radius: 5px;">
                                                غیرفعال در ووکامرس
                                            </span>
                                        <?php endif; ?>
                                    </div>

                                    <label style="display: flex; align-items: center; gap: 8px; cursor: pointer;">
                                        <input type="checkbox" name="gateways[<?php echo esc_attr($gateway_id); ?>][enabled]" value="1" <?php checked($is_active); ?> style="width: 17px; height: 17px; accent-color: #2563eb;">
                                        <span style="font-size: 13px; font-weight: 700; color: <?php echo $is_active ? '#2563eb' : '#64748b'; ?>;">
                                            فعال بودن روی این درگاه
                                        </span>
                                    </label>
                                </div>

                                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 16px;">
                                    <!-- نوع اعمال -->
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">
                                            نوع اعمال
                                        </label>
                                        <select name="gateways[<?php echo esc_attr($gateway_id); ?>][type]" style="width: 100%; border-radius: 8px; border-color: #cbd5e1; padding: 6px 10px; font-size: 13px;">
                                            <option value="percentage" <?php selected($type, 'percentage'); ?>>درصدی (%)</option>
                                            <option value="fixed" <?php selected($type, 'fixed'); ?>>مبلغ ثابت (<?php echo esc_html($currency_symbol); ?>)</option>
                                        </select>
                                    </div>

                                    <!-- مقدار -->
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">
                                            مقدار (مثبت: کارمزد | منفی: تخفیف)
                                        </label>
                                        <input type="number" step="any" name="gateways[<?php echo esc_attr($gateway_id); ?>][amount]" value="<?php echo esc_attr($amount); ?>" placeholder="مثال: -2 یا 5000" style="width: 100%; border-radius: 8px; border-color: #cbd5e1; padding: 6px 10px; font-size: 13px; text-align: left; direction: ltr;">
                                    </div>

                                    <!-- عنوان در فاکتور -->
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">
                                            عنوان نمایشی در فاکتور
                                        </label>
                                        <input type="text" name="gateways[<?php echo esc_attr($gateway_id); ?>][title]" value="<?php echo esc_attr($title); ?>" placeholder="مثال: تخفیف پرداخت آنلاین" style="width: 100%; border-radius: 8px; border-color: #cbd5e1; padding: 6px 10px; font-size: 13px;">
                                    </div>

                                    <!-- حداقل مبلغ سفارش -->
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">
                                            حداقل مبلغ سفارش (اختیاری)
                                        </label>
                                        <input type="number" step="any" min="0" name="gateways[<?php echo esc_attr($gateway_id); ?>][min_total]" value="<?php echo esc_attr($min_total); ?>" placeholder="صفر یا خالی برای همه مبالغ" style="width: 100%; border-radius: 8px; border-color: #cbd5e1; padding: 6px 10px; font-size: 13px; text-align: left; direction: ltr;">
                                    </div>

                                    <!-- سقف حداکثر تخفیف -->
                                    <div>
                                        <label style="display: block; font-size: 12px; font-weight: 700; color: #475569; margin-bottom: 6px;">
                                            سقف حداکثر تخفیف (اختیاری - <?php echo esc_html($currency_symbol); ?>)
                                        </label>
                                        <input type="number" step="any" min="0" name="gateways[<?php echo esc_attr($gateway_id); ?>][max_discount]" value="<?php echo esc_attr($max_discount); ?>" placeholder="محدودیت سقف تخفیف درصدی" style="width: 100%; border-radius: 8px; border-color: #cbd5e1; padding: 6px 10px; font-size: 13px; text-align: left; direction: ltr;">
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <!-- دکمه ذخیره -->
                <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
                    <button type="submit" class="button button-primary" style="background: #2563eb; border-color: #2563eb; padding: 8px 30px; font-size: 14px; font-weight: 700; border-radius: 8px; box-shadow: 0 2px 8px rgba(37,99,235,0.3); height: auto;">
                        ذخیره تغییرات
                    </button>
                </div>
            </form>
        </div>
        <?php
    }

    /**
     * ذخیره‌سازی ایمن تنظیمات کارمزد و تخفیف
     */
    public static function handle_save_settings() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die('دسترسی غیرمجاز.');
        }

        check_admin_referer(self::NONCE_ACTION, self::NONCE_NAME);

        $clean_settings = [
            'global_enabled' => !empty($_POST['global_enabled']) ? '1' : '0',
            'show_badge'     => !empty($_POST['show_badge']) ? '1' : '0',
            'gateways'       => [],
        ];

        if (!empty($_POST['gateways']) && is_array($_POST['gateways'])) {
            foreach ($_POST['gateways'] as $gw_id => $data) {
                $gw_key = self::clean_gateway_id($gw_id);
                if (empty($gw_key)) {
                    continue;
                }

                $enabled = !empty($data['enabled']) ? 1 : 0;
                $type = (!empty($data['type']) && in_array($data['type'], ['percentage', 'fixed'], true)) ? $data['type'] : 'percentage';
                $amount = isset($data['amount']) && $data['amount'] !== '' ? floatval($data['amount']) : 0;
                $title = !empty($data['title']) ? sanitize_text_field($data['title']) : '';
                $min_total = !empty($data['min_total']) ? max(0, floatval($data['min_total'])) : 0;
                $max_discount = !empty($data['max_discount']) ? max(0, floatval($data['max_discount'])) : 0;

                $rule_entry = [
                    'enabled'      => $enabled,
                    'type'         => $type,
                    'amount'       => $amount,
                    'title'        => $title,
                    'min_total'    => $min_total,
                    'max_discount' => $max_discount,
                ];

                // ذخیره با شناسه دقیق درگاه
                $clean_settings['gateways'][$gw_key] = $rule_entry;

                // همچنین با شناسه کوچک جهت اطمینان از تطابق صددرصدی
                $clean_settings['gateways'][strtolower($gw_key)] = $rule_entry;
            }
        }

        update_option(self::OPTION_KEY, $clean_settings);

        wp_safe_redirect(add_query_arg([
            'page'    => 'dakhl-gateway-fees',
            'updated' => 'true',
        ], admin_url('admin.php')));
        exit;
    }

    /**
     * ایجکس به‌روزرسانی روش پرداخت و محاسبه مجدد فاکتور
     */
    public static function ajax_select_payment_gateway() {
        $gateway_id = !empty($_POST['gateway_id']) ? self::clean_gateway_id($_POST['gateway_id']) : '';

        if (!empty($gateway_id) && function_exists('WC') && WC()->session) {
            WC()->session->set('chosen_payment_method', $gateway_id);
            if (WC()->cart) {
                if (WC()->cart->needs_shipping()) {
                    WC()->cart->calculate_shipping();
                }
                WC()->cart->calculate_totals();
            }
        }

        $cart_totals_html = '';
        if (function_exists('woocommerce_cart_totals')) {
            ob_start();
            woocommerce_cart_totals();
            $cart_totals_html = ob_get_clean();
        }

        wp_send_json_success([
            'chosen_gateway'   => $gateway_id,
            'cart_totals_html' => $cart_totals_html,
        ]);
    }

    /**
     * اعمال کارمزد یا تخفیف روی سبد خرید و فاکتور تسویه‌حساب
     *
     * @param \WC_Cart $cart
     */
    public static function apply_gateway_fee_or_discount($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        if (!$cart || $cart->is_empty()) {
            return;
        }

        $settings = self::get_settings();
        if ($settings['global_enabled'] !== '1') {
            return;
        }

        // تشخیص روش پرداخت انتخابی با اولویت ارسال فرم نسبت به نشست کاربر
        $chosen_gateway = '';
        if (!empty($_POST['payment_method'])) {
            $chosen_gateway = self::clean_gateway_id($_POST['payment_method']);
        } elseif (!empty($_POST['payment_gateway'])) {
            $chosen_gateway = self::clean_gateway_id($_POST['payment_gateway']);
        } elseif (WC()->session && WC()->session->get('chosen_payment_method')) {
            $chosen_gateway = self::clean_gateway_id(WC()->session->get('chosen_payment_method'));
        }

        // در صورت خالی بودن، اولین درگاه پیش‌فرض فعال را به کار می‌گیریم
        if (empty($chosen_gateway) && WC()->payment_gateways) {
            $available = WC()->payment_gateways->get_available_payment_gateways();
            if (!empty($available)) {
                $chosen_gateway = key($available);
            }
        }

        if (empty($chosen_gateway)) {
            return;
        }

        // بررسی فعال بودن درگاه
        if (!self::is_gateway_available($chosen_gateway)) {
            return;
        }

        // بررسی وجود قاعده برای این درگاه
        $rule = self::get_gateway_rule($chosen_gateway);
        if (empty($rule) || empty($rule['enabled'])) {
            return;
        }

        $amount = (float) $rule['amount'];
        if ($amount == 0.0) {
            return;
        }

        $subtotal = (float) $cart->get_subtotal();

        // بررسی شرط حداقل مبلغ سفارش
        if (!empty($rule['min_total']) && (float) $rule['min_total'] > 0) {
            if ($subtotal < (float) $rule['min_total']) {
                return;
            }
        }

        // محاسبه مقدار هزینه یا تخفیف
        $type = $rule['type'] ?? 'percentage';
        $fee = 0.0;

        if ($type === 'percentage') {
            $fee = ($subtotal * $amount) / 100.0;
        } else {
            $fee = $amount;
        }

        // بررسی امنیتی ۱: اعمال سقف تخفیف در صورت تنظیم
        if ($fee < 0 && !empty($rule['max_discount']) && (float) $rule['max_discount'] > 0) {
            $max_discount = (float) $rule['max_discount'];
            if (abs($fee) > $max_discount) {
                $fee = -$max_discount;
            }
        }

        // بررسی امنیتی ۲: جلوگیری از منفی شدن کل مبلغ سفارش
        if ($fee < 0) {
            $subtotal_cap = max(0.0, $subtotal);
            if (abs($fee) >= $subtotal_cap) {
                // سقف تخفیف نمی‌تواند از مجموع بهای کالاها فراتر رود
                $fee = -$subtotal_cap;
            }
        }

        $decimals = function_exists('wc_get_price_decimals') ? wc_get_price_decimals() : 0;
        $fee = round($fee, $decimals);

        if ($fee == 0.0) {
            return;
        }

        // عنوان نمایشی در فاکتور
        $title = !empty($rule['title']) ? $rule['title'] : ($fee < 0 ? 'تخفیف روش پرداخت' : 'کارمزد روش پرداخت');

        // ثبت به عنوان هزینه در فاکتور ووکامرس
        $cart->add_fee($title, $fee, false);
    }

    /**
     * تبدیل ارقام انگلیسی به فارسی
     */
    public static function fa_num($num) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string) $num);
    }

    /**
     * تولید کد اچ‌تی‌ام‌ال نشان کارمزد یا تخفیف
     */
    public static function get_badge_html($gateway_id) {
        $settings = self::get_settings();
        if ($settings['global_enabled'] !== '1' || $settings['show_badge'] !== '1') {
            return '';
        }

        $rule = self::get_gateway_rule($gateway_id);
        if (empty($rule) || empty($rule['enabled'])) {
            return '';
        }

        $amount = (float) $rule['amount'];
        if ($amount == 0.0) {
            return '';
        }

        $is_discount = $amount < 0;
        $abs_amount = abs($amount);

        if ($rule['type'] === 'percentage') {
            $formatted_num = ($abs_amount == (int) $abs_amount) ? (string) (int) $abs_amount : (string) $abs_amount;
            $fa_amount = self::fa_num($formatted_num);
            $badge_text = $is_discount ? ('٪' . $fa_amount . ' تخفیف') : ('٪' . $fa_amount . ' کارمزد');
        } else {
            $formatted_num = self::fa_num(number_format_i18n($abs_amount));
            $badge_text = $is_discount ? ($formatted_num . ' تومان تخفیف') : ($formatted_num . ' تومان کارمزد');
        }

        $badge_class = $is_discount ? 'dakhl-gw-badge-discount' : 'dakhl-gw-badge-fee';
        return ' <span class="dakhl-gw-badge ' . esc_attr($badge_class) . '">' . esc_html($badge_text) . '</span>';
    }

    /**
     * افزودن برچسب میزان تخفیف یا کارمزد به عنوان درگاه در تسویه‌حساب
     */
    public static function append_gateway_badge($title, $gateway_id) {
        if (is_admin()) {
            return $title;
        }
        return $title . self::get_badge_html($gateway_id);
    }

    /**
     * استایل‌های ظاهری برچسب‌ها در فرانت‌اند
     */
    public static function output_frontend_styles() {
        ?>
        <style>
            .dakhl-gw-badge {
                display: inline-block;
                vertical-align: middle;
                font-size: 11px;
                font-weight: 700;
                padding: 2px 8px;
                border-radius: 6px;
                margin-right: 6px;
                line-height: 1.5;
            }
            .dakhl-gw-badge-discount {
                background-color: #ecfdf5;
                color: #059669;
                border: 1px solid #a7f3d0;
            }
            .dakhl-gw-badge-fee {
                background-color: #fef2f2;
                color: #dc2626;
                border: 1px solid #fecaca;
            }
        </style>
        <?php
    }

    /**
     * اسکریپت جاوااسکریپت برای به‌روزرسانی آنی تسویه‌حساب هنگام تغییر درگاه
     */
    public static function enqueue_checkout_script() {
        ?>
        <script type="text/javascript">
            jQuery(function($) {
                $(document).on('click', '.dkcp-gateway-card', function(e) {
                    if ($(e.target).is('input[type="radio"]')) return;
                    var $radio = $(this).find('input[type="radio"]');
                    if ($radio.length && !$radio.prop('checked')) {
                        $radio.prop('checked', true).trigger('change');
                    }
                });

                $(document).on('change', 'input[name="payment_gateway"], input[name="payment_method"], .dkcp-gateways-list input[type="radio"]', function() {
                    var gw = $(this).val();
                    if (!gw) return;

                    var $sidebar = $('.dakhl-cart-sidebar, .woocommerce-checkout-review-order');
                    $sidebar.css('opacity', '0.6');

                    $.ajax({
                        url: '<?php echo esc_url(admin_url("admin-ajax.php")); ?>',
                        type: 'POST',
                        data: {
                            action: 'dakhl_select_payment_gateway',
                            gateway_id: gw
                        },
                        success: function(res) {
                            $sidebar.css('opacity', '1');
                            if (res && res.success && res.data && res.data.cart_totals_html) {
                                $('.dakhl-cart-sidebar').html(res.data.cart_totals_html);
                            }
                            $(document.body).trigger('update_checkout');
                        },
                        error: function() {
                            $sidebar.css('opacity', '1');
                        }
                    });
                });
            });
        </script>
        <?php
    }
}
