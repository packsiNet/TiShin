<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * مدیریت مرکزی سیستم کیف پول دخل
 * 
 * شامل:
 * - مدیریت نقطه پایانی در حساب کاربری ووکامرس
 * - ثبت درگاه پرداخت اختصاصی
 * - فرآیند شارژ آنلاین کیف پول و اتصال امن به درگاه بانکی
 * - تسویه و واریز خودکار اعتبار به حساب مشتری
 * 
 * @package Dakhl
 */
class Wallet {

    const ENDPOINT = 'wallet';

    public static function init() {
        $instance = new self();
        $instance->register_hooks();
    }

    public function register_hooks() {
        // ۱. ثبت نقطه پایانی در حساب کاربری
        add_action('init', [$this, 'add_account_endpoint']);
        add_filter('query_vars', [$this, 'add_query_vars'], 0);
        add_filter('woocommerce_account_menu_items', [$this, 'add_account_menu_item'], 15);
        add_action('woocommerce_account_' . self::ENDPOINT . '_endpoint', [$this, 'render_account_page']);

        // ۲. ثبت درگاه پرداخت کیف پول
        add_filter('woocommerce_payment_gateways', [$this, 'register_payment_gateway']);

        // ۳. فرآیند شارژ کیف پول
        add_action('template_redirect', [$this, 'handle_topup_submission']);
        add_action('woocommerce_before_calculate_totals', [$this, 'set_topup_cart_item_price'], 20, 1);
        add_action('woocommerce_checkout_create_order_line_item', [$this, 'add_topup_order_item_meta'], 10, 4);

        // ۴. واریز وجه پس از پرداخت موفق سفارش شارژ
        add_action('woocommerce_order_status_completed', [$this, 'process_topup_credit_on_order'], 10, 1);
        add_action('woocommerce_order_status_processing', [$this, 'process_topup_credit_on_order'], 10, 1);

        // ۵. بازگشت وجه خودکار در صورت استرداد سفارش
        add_action('woocommerce_order_status_refunded', [$this, 'handle_order_refund_to_wallet'], 10, 1);
    }

    /**
     * ثبت آدرس نقطه پایانی کیف پول
     */
    public function add_account_endpoint() {
        add_rewrite_endpoint(self::ENDPOINT, EP_ROOT | EP_PAGES);
        if (!get_option('dakhl_wallet_endpoint_flushed', false)) {
            flush_rewrite_rules(false);
            update_option('dakhl_wallet_endpoint_flushed', true);
        }
    }

    /**
     * افزودن متغیر کوئری به وردپرس
     */
    public function add_query_vars($vars) {
        $vars[] = self::ENDPOINT;
        return $vars;
    }

    /**
     * افزودن آیتم «کیف پول من» به منوی حساب کاربری ووکامرس
     */
    public function add_account_menu_item($items) {
        $wallet_enabled = Helper::get_option('wallet_enable', '1');
        if ($wallet_enabled === '0') {
            return $items;
        }

        $new_items = [];
        foreach ($items as $key => $value) {
            $new_items[$key] = $value;
            // قرارگیری دقیق بعد از سفارش‌ها یا در ابتدای منو
            if ($key === 'orders') {
                $new_items[self::ENDPOINT] = 'کیف پول من';
            }
        }

        if (!isset($new_items[self::ENDPOINT])) {
            $new_items[self::ENDPOINT] = 'کیف پول من';
        }

        return $new_items;
    }

    /**
     * نمایش برگه کیف پول من در حساب کاربری
     */
    public function render_account_page() {
        $user_id = get_current_user_id();
        if (!$user_id) {
            return;
        }

        $balance       = WalletDB::get_balance($user_id);
        $total_credit  = WalletDB::get_total_credit($user_id);
        $total_spent   = WalletDB::get_total_spent($user_id);
        $min_topup     = self::get_min_topup_amount();
        $max_topup     = self::get_max_topup_amount();

        // دریافت لیست تراکنش‌ها با صفحه‌بندی
        $paged        = max(1, get_query_var('paged', 1));
        $per_page     = 15;
        $offset       = ($paged - 1) * $per_page;
        $total_trans  = WalletDB::count_transactions($user_id);
        $transactions = WalletDB::get_transactions($user_id, [
            'limit'  => $per_page,
            'offset' => $offset,
        ]);

        $template_path = get_theme_file_path('woocommerce/myaccount/wallet.php');
        if (file_exists($template_path)) {
            include $template_path;
        }
    }

    /**
     * ثبت کلاس درگاه در لیست درگاه‌های ووکامرس
     */
    public function register_payment_gateway($gateways) {
        $gateways[] = '\Dakhl\Core\WalletGateway';
        return $gateways;
    }

    /**
     * حداقل مبلغ قابل شارژ به تومان
     */
    public static function get_min_topup_amount() {
        $val = Helper::get_option('wallet_min_topup', '5000');
        return max(1000, floatval($val));
    }

    /**
     * حداکثر مبلغ قابل شارژ به تومان
     */
    public static function get_max_topup_amount() {
        $val = Helper::get_option('wallet_max_topup', '50000000');
        return max(10000, floatval($val));
    }

    /**
     * دریافت یا ساخت خودکار محصول نامحسوس شارژ کیف پول در ووکامرس
     */
    public static function get_or_create_topup_product_id() {
        $product_id = absint(get_option('dakhl_wallet_topup_product_id', 0));

        if ($product_id > 0) {
            $post = get_post($product_id);
            if ($post && $post->post_status !== 'trash') {
                return $product_id;
            }
        }

        // ساخت محصول سیستمی و مجازی برای شارژ
        $product = new \WC_Product_Simple();
        $product->set_name('شارژ کیف پول');
        $product->set_slug('dakhl-wallet-topup');
        $product->set_status('publish');
        $product->set_catalog_visibility('hidden');
        $product->set_virtual(true);
        $product->set_sold_individually(true);
        $product->set_price(10000);
        $product->set_regular_price(10000);
        $product->set_description('محصول سیستمی جهت شارژ آنلاین کیف پول کاربر.');
        $new_id = $product->save();

        if ($new_id) {
            update_option('dakhl_wallet_topup_product_id', $new_id);
            return $new_id;
        }

        return 0;
    }

    /**
     * دریافت و پردازش فرم درخواست شارژ کیف پول
     */
    public function handle_topup_submission() {
        if (!isset($_POST['dakhl_action']) || $_POST['dakhl_action'] !== 'topup_wallet') {
            return;
        }

        if (!is_user_logged_in()) {
            wc_add_notice('برای شارژ کیف پول ابتدا باید وارد حساب کاربری خود شوید.', 'error');
            wp_safe_redirect(wc_get_page_permalink('myaccount'));
            exit;
        }

        if (!isset($_POST['_dakhl_wallet_nonce']) || !wp_verify_nonce($_POST['_dakhl_wallet_nonce'], 'dakhl_wallet_topup_action')) {
            wc_add_notice('اعتبارسنجی فرم با خطا مواجه شد. لطفاً دوباره تلاش کنید.', 'error');
            wp_safe_redirect(wc_get_account_endpoint_url(self::ENDPOINT));
            exit;
        }

        $raw_amount = isset($_POST['amount']) ? sanitize_text_field($_POST['amount']) : '';
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $clean_amount = str_replace($persian, $english, $raw_amount);
        $clean_amount = str_replace($arabic, $english, $clean_amount);
        $clean_amount = preg_replace('/[^0-9.]/', '', $clean_amount);
        $amount = floatval($clean_amount);
        $min = self::get_min_topup_amount();
        $max = self::get_max_topup_amount();

        if ($amount < $min) {
            wc_add_notice(sprintf('حداقل مبلغ برای شارژ کیف پول %s تومان است.', number_format_i18n($min)), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url(self::ENDPOINT));
            exit;
        }

        if ($amount > $max) {
            wc_add_notice(sprintf('حداکثر مبلغ برای شارژ کیف پول %s تومان است.', number_format_i18n($max)), 'error');
            wp_safe_redirect(wc_get_account_endpoint_url(self::ENDPOINT));
            exit;
        }

        $product_id = self::get_or_create_topup_product_id();
        if (!$product_id) {
            wc_add_notice('خطا در راه‌اندازی درگاه شارژ. لطفاً با مدیر سایت تماس بگیرید.', 'error');
            wp_safe_redirect(wc_get_account_endpoint_url(self::ENDPOINT));
            exit;
        }

        // خالی کردن سبد قبلی جهت تمرکز صرف روی شارژ کیف پول
        WC()->cart->empty_cart();

        // افزودن محصول شارژ با متادیتای اختصاصی مبلغ به سبد خرید
        $cart_item_data = [
            'dakhl_wallet_topup' => true,
            'topup_amount'       => $amount,
        ];

        WC()->cart->add_to_cart($product_id, 1, 0, [], $cart_item_data);

        // هدایت مستقیم کاربر به صفحه سبد خرید و خرید سه مرحله‌ای
        wp_safe_redirect(wc_get_cart_url());
        exit;
    }

    /**
     * تنظیم قیمت محصول شارژ در سبد خرید با مبلغ درخواستی کاربر
     */
    public function set_topup_cart_item_price($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        foreach ($cart->get_cart() as $cart_item) {
            if (!empty($cart_item['dakhl_wallet_topup']) && isset($cart_item['topup_amount'])) {
                $amount = floatval($cart_item['topup_amount']);
                $cart_item['data']->set_price($amount);
                $cart_item['data']->set_name(sprintf('شارژ کیف پول رخسار (%s)', wc_price($amount)));
            }
        }
    }

    /**
     * ثبت اطلاعات محصول شارژ در فاکتور سفارش نهایی
     */
    public function add_topup_order_item_meta($item, $cart_item_key, $values, $order) {
        if (!empty($values['dakhl_wallet_topup'])) {
            $amount = floatval($values['topup_amount']);
            $item->add_meta_data('_dakhl_wallet_topup', '1', true);
            $item->add_meta_data('_dakhl_topup_amount', $amount, true);
            $order->update_meta_data('_dakhl_is_wallet_topup', '1');
            $order->update_meta_data('_dakhl_topup_amount', $amount);
        }
    }

    /**
     * واریز قطعی اعتبار به حساب کاربر پس از پرداخت موفقیت‌آمیز فاکتور شارژ
     * 
     * @param int $order_id
     */
    public function process_topup_credit_on_order($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        $is_topup = $order->get_meta('_dakhl_is_wallet_topup');
        if ($is_topup !== '1') {
            return;
        }

        // جلوگیری حیاتی از واریز دوگانه وجه
        $already_credited = $order->get_meta('_dakhl_wallet_topup_credited');
        if ($already_credited === '1') {
            return;
        }

        $user_id = $order->get_user_id();
        if (!$user_id) {
            return;
        }

        $topup_amount = floatval($order->get_meta('_dakhl_topup_amount'));
        if ($topup_amount <= 0) {
            $topup_amount = floatval($order->get_total());
        }

        if ($topup_amount <= 0) {
            return;
        }

        $desc = sprintf('شارژ آنلاین کیف پول از طریق سفارش شماره %s', $order->get_order_number());
        $trans_id = WalletDB::add_transaction(
            $user_id,
            $topup_amount,
            'credit',
            'topup',
            $order_id,
            $desc,
            $user_id
        );

        if (!is_wp_error($trans_id)) {
            $order->update_meta_data('_dakhl_wallet_topup_credited', '1');
            $order->update_meta_data('_dakhl_wallet_trans_id', $trans_id);
            $order->add_order_note(sprintf(
                'مبلغ %s با موفقیت به عنوان شارژ آنلاین به کیف پول کاربر اضافه شد. (شناسه تراکنش: %d)',
                wc_price($topup_amount),
                $trans_id
            ));
            $order->save();

            // چون محصول کاملاً مجازی است، سفارش فوراً تکمیل می‌شود
            if ($order->get_status() !== 'completed') {
                $order->update_status('completed', 'تکمیل خودکار سفارش شارژ کیف پول.');
            }
        }
    }

    /**
     * بازگشت وجه به کیف پول کاربر در صورت استرداد سفارش
     * 
     * @param int $order_id
     */
    public function handle_order_refund_to_wallet($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        $refund_to_wallet_enabled = Helper::get_option('wallet_auto_refund', '1');
        if ($refund_to_wallet_enabled !== '1') {
            return;
        }

        // سفارش‌های شارژ نباید دوباره به عنوان استرداد شارژ شوند
        if ($order->get_meta('_dakhl_is_wallet_topup') === '1') {
            return;
        }

        // جلوگیری از واریز مکرر
        if ($order->get_meta('_dakhl_wallet_refund_credited') === '1') {
            return;
        }

        $user_id = $order->get_user_id();
        if (!$user_id) {
            return;
        }

        $refund_amount = floatval($order->get_total_refunded());
        if ($refund_amount <= 0) {
            $refund_amount = floatval($order->get_total());
        }

        if ($refund_amount <= 0) {
            return;
        }

        $desc = sprintf('استرداد وجه سفارش شماره %s به کیف پول', $order->get_order_number());
        $trans_id = WalletDB::add_transaction(
            $user_id,
            $refund_amount,
            'credit',
            'refund',
            $order_id,
            $desc,
            0
        );

        if (!is_wp_error($trans_id)) {
            $order->update_meta_data('_dakhl_wallet_refund_credited', '1');
            $order->add_order_note(sprintf(
                'مبلغ %s بابت مرجوعی سفارش به موجودی کیف پول کاربر افزوده شد. (شناسه تراکنش: %d)',
                wc_price($refund_amount),
                $trans_id
            ));
            $order->save();
        }
    }

    /**
     * قالب‌بندی تاریخ شمسی برای نمایش در جداول و رابط کاربری
     * 
     * @param string $datetime
     * @return string
     */
    public static function format_date($datetime) {
        if (empty($datetime)) {
            return '—';
        }
        $timestamp = strtotime($datetime);

        if (function_exists('jdate')) {
            return Helper::to_persian_num(jdate('j F Y - H:i', $timestamp));
        }

        return Helper::to_persian_num(date_i18n('Y/m/d - H:i', $timestamp));
    }

    /**
     * عنوان فارسی عملیات تراکنش
     * 
     * @param string $action
     * @return string
     */
    public static function get_action_title($action) {
        $labels = [
            'topup'            => 'شارژ آنلاین',
            'checkout'         => 'پرداخت سفارش',
            'refund'           => 'استرداد وجه',
            'admin_adjustment' => 'تغییر توسط مدیر',
            'cashback'         => 'پاداش و تخفیف',
        ];
        return $labels[$action] ?? $action;
    }
}

