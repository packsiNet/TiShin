<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * سیستم همکاری در فروش پوسته رخسار
 */
class Affiliate {

    const COOKIE_NAME = 'dakhl_affiliate_ref';
    const ENDPOINT    = 'affiliate';

    public static function init() {
        $instance = new self();
        $instance->register_hooks();
    }

    public function register_hooks() {
        // ۱. بررسی لینک ارجاع و تنظیم کوکی
        add_action('init', [$this, 'track_referral_server']);
        add_action('wp_head', [$this, 'output_client_tracker_script'], 1);

        // ۲. اتصال به چرخه سفارش‌های ووکامرس
        add_action('woocommerce_checkout_order_processed', [$this, 'record_order_commission'], 20, 3);
        add_action('woocommerce_order_status_changed', [$this, 'handle_order_status_changed'], 20, 4);

        // ۳. یکپارچه‌سازی با حساب کاربری ووکامرس
        add_action('init', [$this, 'add_account_endpoint']);
        add_filter('query_vars', [$this, 'add_query_vars'], 0);
        add_filter('woocommerce_account_menu_items', [$this, 'add_account_menu_item']);
        add_action('woocommerce_account_' . self::ENDPOINT . '_endpoint', [$this, 'render_account_page']);

        // ۴. درخواست تسویه‌حساب با ایجکس
        add_action('wp_ajax_dakhl_submit_payout_request', [$this, 'ajax_submit_payout_request']);
    }

    /**
     * ثبت کوکی معرف سمت سرور
     */
    public function track_referral_server() {
        if (is_admin()) {
            return;
        }

        if (!empty($_GET['ref'])) {
            $ref_id = absint($_GET['ref']);
            if ($ref_id > 0 && get_userdata($ref_id)) {
                $days = $this->get_cookie_lifespan_days();
                $expire = time() + ($days * DAY_IN_SECONDS);
                setcookie(self::COOKIE_NAME, $ref_id, $expire, COOKIEPATH ? COOKIEPATH : '/', COOKIE_DOMAIN, is_ssl(), false);
                $_COOKIE[self::COOKIE_NAME] = $ref_id;
            }
        }
    }

    /**
     * ثبت فوری کوکی و حافظه محلی در مرورگر برای سازگاری کامل با سیستم‌های حافظه موقت (کش)
     */
    public function output_client_tracker_script() {
        if (is_admin()) {
            return;
        }
        $days = $this->get_cookie_lifespan_days();
        ?>
        <script>
        (function() {
            try {
                var urlParams = new URLSearchParams(window.location.search);
                var ref = urlParams.get('ref');
                if (ref && !isNaN(ref) && parseInt(ref, 10) > 0) {
                    var days = <?php echo (int) $days; ?>;
                    var date = new Date();
                    date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                    document.cookie = '<?php echo esc_js(self::COOKIE_NAME); ?>=' + ref + '; expires=' + date.toUTCString() + '; path=/; SameSite=Lax';
                    try {
                        localStorage.setItem('<?php echo esc_js(self::COOKIE_NAME); ?>', ref);
                    } catch(e) {}
                }
            } catch(e) {}
        })();
        </script>
        <?php
    }

    /**
     * ثبت کمیسیون در زمان ثبت نهایی سفارش
     */
    public function record_order_commission($order_id, $posted_data, $order) {
        if (!$this->is_enabled() || !$order) {
            return;
        }

        // استخراج شناسه بازاریاب از کوکی
        $affiliate_id = 0;
        if (!empty($_COOKIE[self::COOKIE_NAME])) {
            $affiliate_id = absint($_COOKIE[self::COOKIE_NAME]);
        } elseif (!empty($_REQUEST['ref'])) {
            $affiliate_id = absint($_REQUEST['ref']);
        }

        if ($affiliate_id <= 0) {
            return;
        }

        // اعتبارسنجی وجود حساب کاربری بازاریاب
        $affiliate_user = get_userdata($affiliate_id);
        if (!$affiliate_user) {
            return;
        }

        // بررسی شرایط ضدتقلب (جلوگیری از خرید خود بازاریاب با لینک خودش)
        $allow_self = Helper::get_option('affiliate_allow_self', '0');
        if ($allow_self !== '1') {
            $current_user_id = get_current_user_id();
            if ($current_user_id > 0 && $current_user_id === $affiliate_id) {
                return;
            }

            $billing_email = strtolower(trim($order->get_billing_email()));
            if (!empty($billing_email) && strtolower(trim($affiliate_user->user_email)) === $billing_email) {
                return;
            }

            $billing_phone = preg_replace('/\D/', '', $order->get_billing_phone());
            $affiliate_phone = preg_replace('/\D/', '', get_user_meta($affiliate_id, 'billing_phone', true));
            if (!empty($billing_phone) && !empty($affiliate_phone) && $billing_phone === $affiliate_phone) {
                return;
            }
        }

        // بررسی یکتایی سفارش برای جلوگیری از ثبت تکراری کمیسیون
        global $wpdb;
        $table_commissions = AffiliateDB::get_table('commissions');
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_commissions WHERE order_id = %d LIMIT 1",
            $order_id
        ));

        if ($existing) {
            return;
        }

        // محاسبه مبلغ خالص سبد خرید (منهای تخفیف‌ها، بدون مالیات و هزینه ارسال)
        $order_subtotal = floatval($order->get_subtotal());
        $discount_total = floatval($order->get_discount_total());
        $net_amount = max(0, $order_subtotal - $discount_total);

        if ($net_amount <= 0) {
            return;
        }

        // نرخ درصد کمیسیون
        $rate = floatval(Helper::get_option('affiliate_rate', '10'));
        if ($rate <= 0) {
            $rate = 10;
        }

        $commission_amount = round(($net_amount * $rate) / 100, 2);

        // درج در پایگاه داده
        $wpdb->insert(
            $table_commissions,
            [
                'affiliate_id'      => $affiliate_id,
                'order_id'          => $order_id,
                'customer_id'       => $order->get_customer_id(),
                'order_amount'      => $net_amount,
                'commission_rate'   => $rate,
                'commission_amount' => $commission_amount,
                'status'            => 'pending',
                'created_at'        => current_time('mysql'),
            ],
            ['%d', '%d', '%d', '%f', '%f', '%f', '%s', '%s']
        );

        // ذخیره اطلاعات متای سفارش
        $order->update_meta_data('_dakhl_affiliate_id', $affiliate_id);
        $order->update_meta_data('_dakhl_affiliate_commission', $commission_amount);
        $order->save_meta_data();

        // ثبت یادداشت در سفارش برای اطلاع مدیر
        $note = sprintf(
            'پورسانت همکاری در فروش به مبلغ %s برای بازاریاب با شناسه %d در وضعیت انتظار ثبت شد.',
            wc_price($commission_amount),
            $affiliate_id
        );
        $order->add_order_note($note);
    }

    /**
     * مدیریت تغییر وضعیت سفارش و هماهنگ‌سازی وضعیت کمیسیون
     */
    public function handle_order_status_changed($order_id, $old_status, $new_status, $order) {
        global $wpdb;
        $table_commissions = AffiliateDB::get_table('commissions');

        // دریافت کمیسیون ثبت‌شده برای این سفارش
        $commission = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table_commissions WHERE order_id = %d LIMIT 1",
            $order_id
        ));

        if (!$commission) {
            return;
        }

        // اگر قبلاً تسویه شده باشد، وضعیت تغییر نمی‌کند
        if ($commission->status === 'paid') {
            return;
        }

        $new_commission_status = $commission->status;

        if ($new_status === 'completed') {
            $new_commission_status = 'approved';
        } elseif (in_array($new_status, ['cancelled', 'refunded', 'failed'], true)) {
            $new_commission_status = 'cancelled';
        } elseif (in_array($new_status, ['processing', 'on-hold', 'pending'], true)) {
            $new_commission_status = 'pending';
        }

        if ($new_commission_status !== $commission->status) {
            $wpdb->update(
                $table_commissions,
                [
                    'status'     => $new_commission_status,
                    'updated_at' => current_time('mysql'),
                ],
                ['id' => $commission->id],
                ['%s', '%s'],
                ['%d']
            );
        }
    }

    /**
     * افزودن نقطه پایانی در حساب کاربری
     */
    public function add_account_endpoint() {
        add_rewrite_endpoint(self::ENDPOINT, EP_ROOT | EP_PAGES);

        // بازنویسی یکباره پیوندها در صورت نیاز
        if (get_option('dakhl_affiliate_flushed') !== '1') {
            flush_rewrite_rules(false);
            update_option('dakhl_affiliate_flushed', '1');
        }
    }

    public function add_query_vars($vars) {
        $vars[] = self::ENDPOINT;
        return $vars;
    }

    /**
     * اضافه کردن آیتم همکاری در فروش به منوی حساب کاربری
     */
    public function add_account_menu_item($items) {
        if (!$this->is_enabled()) {
            return $items;
        }

        $new_items = [];
        foreach ($items as $key => $label) {
            if ($key === 'customer-logout') {
                $new_items[self::ENDPOINT] = 'همکاری در فروش';
            }
            $new_items[$key] = $label;
        }

        if (!isset($new_items[self::ENDPOINT])) {
            $new_items[self::ENDPOINT] = 'همکاری در فروش';
        }

        return $new_items;
    }

    /**
     * بارگذاری نمای داشبورد بازاریاب در حساب کاربری
     */
    public function render_account_page() {
        if (!is_user_logged_in()) {
            echo '<p>برای دسترسی به این بخش لطفاً وارد حساب کاربری خود شوید.</p>';
            return;
        }

        $user_id = get_current_user_id();
        $total_earnings = self::get_total_earnings($user_id);
        $withdrawable_balance = self::get_withdrawable_balance($user_id);
        $pending_balance = self::get_pending_balance($user_id);
        $total_orders = self::get_referral_orders_count($user_id);

        $commissions = self::get_commissions_list($user_id, 30);
        $payouts = self::get_payouts_list($user_id, 20);

        $template_file = get_template_directory() . '/woocommerce/myaccount/affiliate.php';
        if (file_exists($template_file)) {
            include $template_file;
        }
    }

    /**
     * ثبت ایجکس درخواست تسویه‌حساب بازاریاب
     */
    public function ajax_submit_payout_request() {
        check_ajax_referer('dakhl_payout_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'لطفاً وارد حساب کاربری خود شوید.']);
        }

        $user_id = get_current_user_id();
        $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
        $sheba = isset($_POST['sheba']) ? sanitize_text_field($_POST['sheba']) : '';
        $card = isset($_POST['card']) ? sanitize_text_field($_POST['card']) : '';
        $name = isset($_POST['name']) ? sanitize_text_field($_POST['name']) : '';
        $bank = isset($_POST['bank']) ? sanitize_text_field($_POST['bank']) : '';

        $min_payout = floatval(Helper::get_option('affiliate_min_payout', '100000'));
        $withdrawable = self::get_withdrawable_balance($user_id);

        if ($amount < $min_payout) {
            wp_send_json_error(['message' => sprintf('حداقل مبلغ قابل درخواست تسویه حساب %s می‌باشد.', wc_price($min_payout))]);
        }

        if ($amount > $withdrawable) {
            wp_send_json_error(['message' => 'مبلغ درخواستی بیشتر از موجودی قابل تسویه شما می‌باشد.']);
        }

        if (empty($sheba) && empty($card)) {
            wp_send_json_error(['message' => 'لطفاً شماره شبا یا شماره کارت معتبر وارد نمایید.']);
        }

        if (empty($name)) {
            wp_send_json_error(['message' => 'لطفاً نام کامل صاحب حساب را وارد نمایید.']);
        }

        global $wpdb;
        $table_payouts = AffiliateDB::get_table('payouts');

        // جلوگیری از ثبت درخواست‌های تکراری و همزمان
        $recent_duplicate = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM $table_payouts WHERE affiliate_id = %d AND status = 'pending' AND amount = %f AND created_at >= %s LIMIT 1",
            $user_id,
            $amount,
            date('Y-m-d H:i:s', current_time('timestamp') - 15)
        ));
        if ($recent_duplicate) {
            wp_send_json_error(['message' => 'درخواست تسویه‌حساب شما پیش از این ثبت شده و در حال بررسی است.']);
        }

        $inserted = $wpdb->insert(
            $table_payouts,
            [
                'affiliate_id' => $user_id,
                'amount'       => $amount,
                'bank_name'    => $bank,
                'card_number'  => $card,
                'sheba_number' => $sheba,
                'account_name' => $name,
                'status'       => 'pending',
                'created_at'   => current_time('mysql'),
            ],
            ['%d', '%f', '%s', '%s', '%s', '%s', '%s', '%s']
        );

        if ($inserted) {
            wp_send_json_success([
                'message' => 'درخواست تسویه‌حساب شما با موفقیت ثبت شد و پس از بررسی حساب واریز خواهد گردید.',
            ]);
        } else {
            wp_send_json_error(['message' => 'خطایی در ثبت درخواست رخ داد. لطفاً مجدداً تلاش کنید.']);
        }
    }

    // متدهای محاسباتی و دریافت آمار مالی
    public static function get_total_earnings($user_id) {
        global $wpdb;
        $table = AffiliateDB::get_table('commissions');
        $sum = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(commission_amount) FROM $table WHERE affiliate_id = %d AND status IN ('approved', 'paid')",
            $user_id
        ));
        return floatval($sum);
    }

    public static function get_pending_balance($user_id) {
        global $wpdb;
        $table = AffiliateDB::get_table('commissions');
        $sum = $wpdb->get_var($wpdb->prepare(
            "SELECT SUM(commission_amount) FROM $table WHERE affiliate_id = %d AND status = 'pending'",
            $user_id
        ));
        return floatval($sum);
    }

    public static function get_withdrawable_balance($user_id) {
        global $wpdb;
        $table_commissions = AffiliateDB::get_table('commissions');
        $table_payouts = AffiliateDB::get_table('payouts');

        // مجموع کمیسیون‌های تایید شده
        $approved_commissions = floatval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(commission_amount) FROM $table_commissions WHERE affiliate_id = %d AND status = 'approved'",
            $user_id
        )));

        // مجموع تسویه‌های پرداخت شده یا در انتظار پرداخت
        $payouts_used = floatval($wpdb->get_var($wpdb->prepare(
            "SELECT SUM(amount) FROM $table_payouts WHERE affiliate_id = %d AND status IN ('pending', 'completed')",
            $user_id
        )));

        return max(0, $approved_commissions - $payouts_used);
    }

    public static function get_referral_orders_count($user_id) {
        global $wpdb;
        $table = AffiliateDB::get_table('commissions');
        $count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(id) FROM $table WHERE affiliate_id = %d AND status != 'cancelled'",
            $user_id
        ));
        return absint($count);
    }

    public static function get_commissions_list($user_id, $limit = 30) {
        global $wpdb;
        $table = AffiliateDB::get_table('commissions');
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE affiliate_id = %d ORDER BY id DESC LIMIT %d",
            $user_id,
            $limit
        ));
    }

    public static function get_payouts_list($user_id, $limit = 20) {
        global $wpdb;
        $table = AffiliateDB::get_table('payouts');
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table WHERE affiliate_id = %d ORDER BY id DESC LIMIT %d",
            $user_id,
            $limit
        ));
    }

    public function is_enabled() {
        return Helper::get_option('affiliate_enable', '1') === '1';
    }

    public function get_cookie_lifespan_days() {
        $days = absint(Helper::get_option('affiliate_cookie_days', '30'));
        return ($days > 0) ? $days : 30;
    }
}
