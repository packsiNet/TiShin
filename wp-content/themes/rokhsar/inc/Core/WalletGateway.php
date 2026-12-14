<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * درگاه پرداخت کیف پول دخل در ووکامرس
 * 
 * به مشتریان اجازه می‌دهد سفارش‌های خود را مستقیماً از موجودی کیف پول پرداخت کنند.
 * 
 * @package Dakhl
 */
class WalletGateway extends \WC_Payment_Gateway {

    public function __construct() {
        $this->id                 = 'rokhsar_wallet';
        $this->icon               = '';
        $this->has_fields         = true;
        $this->method_title       = 'کیف پول رخسار';
        $this->method_description = 'پرداخت مستقیم فاکتور با استفاده از موجودی کیف پول کاربر';
        $this->supports           = ['products'];

        $this->init_form_fields();
        $this->init_settings();

        $this->title       = $this->get_option('title', 'پرداخت با کیف پول');
        $this->description = $this->get_option('description', 'کسر آنی مبلغ سفارش از موجودی کیف پول.');

        add_action('woocommerce_update_options_payment_gateways_' . $this->id, [$this, 'process_admin_options']);
    }

    /**
     * تنظیمات درگاه در پیشخوان ووکامرس
     */
    public function init_form_fields() {
        $this->form_fields = [
            'enabled' => [
                'title'   => 'فعال‌سازی',
                'type'    => 'checkbox',
                'label'   => 'فعال‌سازی روش پرداخت با کیف پول',
                'default' => 'yes',
            ],
            'title' => [
                'title'       => 'عنوان درگاه',
                'type'        => 'text',
                'description' => 'عنوانی که مشتری در صفحه تسویه حساب مشاهده می‌کند.',
                'default'     => 'پرداخت با کیف پول',
                'desc_tip'    => true,
            ],
            'description' => [
                'title'       => 'توضیحات درگاه',
                'type'        => 'textarea',
                'description' => 'توضیحاتی که پس از انتخاب این روش پرداخت برای مشتری نمایش داده می‌شود.',
                'default'     => 'کسر آنی مبلغ سفارش از موجودی کیف پول.',
            ],
        ];
    }

    /**
     * بررسی در دسترس بودن درگاه
     */
    public function is_available() {
        if (!parent::is_available()) {
            return false;
        }

        // بررسی فعال بودن کیف پول در تنظیمات قالب
        $wallet_enabled = Helper::get_option('wallet_enable', '1');
        if ($wallet_enabled === '0') {
            return false;
        }

        // پرداخت با کیف پول فقط برای کاربران وارد شده فعال است
        if (!is_user_logged_in()) {
            return false;
        }

        // جلوگیری از شارژ کیف پول با خودِ کیف پول!
        if (WC()->cart) {
            foreach (WC()->cart->get_cart() as $cart_item) {
                if (!empty($cart_item['dakhl_wallet_topup'])) {
                    return false;
                }
            }
        }

        return true;
    }

    /**
     * نمایش وضعیت موجودی و فیلدها در صفحه تسویه حساب
     */
    public function payment_fields() {
        $user_id = get_current_user_id();
        $balance = WalletDB::get_balance($user_id);
        $cart_total = WC()->cart ? floatval(WC()->cart->total) : 0;
        $wallet_url = wc_get_account_endpoint_url('wallet');

        ?>
        <div class="dakhl-wallet-checkout-box" style="padding: 16px; border-radius: 14px; background: #f8fafc; border: 1px solid #e2e8f0; margin-top: 10px; font-size: 13.5px; line-height: 1.8;">
            <?php if (!empty($this->description)) : ?>
                <p style="margin-bottom: 12px; color: #475569;"><?php echo esc_html($this->description); ?></p>
            <?php endif; ?>

            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; padding: 10px 14px; border-radius: 10px; background: #ffffff; border: 1px solid #edf2f7;">
                <span style="font-weight: 600; color: #1e293b;">موجودی فعلی کیف پول شما:</span>
                <span style="font-weight: 800; font-size: 15px; color: #021959; direction: ltr; display: inline-block;">
                    <?php echo wc_price($balance); ?>
                </span>
            </div>

            <?php if ($balance >= $cart_total) : ?>
                <div style="margin-top: 12px; color: #15803d; font-size: 12.5px; display: flex; align-items: center; gap: 6px;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    <span>موجودی شما برای پرداخت این سفارش کافی است و پس از ثبت، سفارش فوراً تسویه خواهد شد.</span>
                </div>
            <?php else : 
                $needed = $cart_total - $balance;
            ?>
                <div style="margin-top: 12px; color: #b91c1c; font-size: 12.5px; background: #fef2f2; border: 1px solid #fecaca; border-radius: 8px; padding: 10px;">
                    <div style="font-weight: 700; margin-bottom: 4px;">موجودی کیف پول شما کافی نیست!</div>
                    <div>کسری موجودی برای این سفارش: <strong><?php echo wc_price($needed); ?></strong></div>
                    <div style="margin-top: 8px;">
                        <a href="<?php echo esc_url($wallet_url); ?>" target="_blank" style="display: inline-block; padding: 4px 12px; background: #021959; color: #fff; border-radius: 6px; text-decoration: none; font-size: 11.5px; font-weight: 700;">
                            افزایش موجودی کیف پول
                        </a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * اعتبارسنجی قبل از پردازش نهایی سفارش
     */
    public function validate_fields() {
        $user_id = get_current_user_id();
        if (!$user_id) {
            wc_add_notice('برای استفاده از روش پرداخت کیف پول، لطفاً ابتدا وارد حساب کاربری خود شوید.', 'error');
            return false;
        }

        $balance = WalletDB::get_balance($user_id);
        $cart_total = WC()->cart ? floatval(WC()->cart->total) : 0;

        if ($balance < $cart_total) {
            wc_add_notice('موجودی کیف پول شما برای پرداخت این سفارش کافی نیست. لطفاً کیف پول خود را شارژ کنید یا روش پرداخت دیگری را برگزینید.', 'error');
            return false;
        }

        return true;
    }

    /**
     * پردازش پرداخت سفارش با کیف پول
     * 
     * @param int $order_id
     * @return array
     */
    public function process_payment($order_id) {
        $order = wc_get_order($order_id);
        if (!$order) {
            wc_add_notice('سفارش مورد نظر یافت نشد.', 'error');
            return ['result' => 'failure'];
        }

        $user_id = $order->get_user_id();
        if (!$user_id || $user_id !== get_current_user_id()) {
            wc_add_notice('دسترسی به اطلاعات پرداخت این سفارش غیرمجاز است.', 'error');
            return ['result' => 'failure'];
        }

        $order_total = floatval($order->get_total());
        $current_balance = WalletDB::get_balance($user_id);

        if ($current_balance < $order_total) {
            wc_add_notice('موجودی کیف پول شما کافی نیست.', 'error');
            return ['result' => 'failure'];
        }

        // ثبت سند کسر موجودی به صورت اتمیک
        $desc = sprintf('پرداخت سفارش شماره %s', $order->get_order_number());
        $trans_id = WalletDB::add_transaction(
            $user_id,
            $order_total,
            'debit',
            'checkout',
            $order_id,
            $desc,
            $user_id
        );

        if (is_wp_error($trans_id)) {
            wc_add_notice($trans_id->get_error_message(), 'error');
            return ['result' => 'failure'];
        }

        // علامت‌گذاری سفارش به عنوان تسویه شده با موفقیت
        $order->payment_complete($trans_id);
        $order->add_order_note(sprintf(
            'مبلغ %s با موفقیت از موجودی کیف پول مشتری کسر شد. (شناسه سند تراکنش کیف پول: %d)',
            wc_price($order_total),
            $trans_id
        ));

        // خالی کردن سبد خرید و ارجاع به صفحه تشکر
        WC()->cart->empty_cart();

        return [
            'result'   => 'success',
            'redirect' => $this->get_return_url($order),
        ];
    }
}
