<?php
namespace Dakhl\Admin;

use Dakhl\Core\Helper;
use Dakhl\Core\AffiliateDB;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * مدیریت سیستم همکاری در فروش در پیشخوان مدیریت وردپرس
 */
class AffiliateAdmin {

    public static function init() {
        $instance = new self();
        $instance->register_hooks();
    }

    public function register_hooks() {
        add_action('admin_menu', [$this, 'add_admin_menu'], 100);
        add_action('admin_post_dakhl_save_affiliate_settings', [$this, 'handle_save_settings']);
        add_action('admin_post_dakhl_update_payout_status', [$this, 'handle_update_payout_status']);
        add_action('admin_post_dakhl_update_commission_status', [$this, 'handle_update_commission_status']);
    }

    public function add_admin_menu() {
        add_submenu_page(
            'dakhl-settings',
            'همکاری در فروش',
            'همکاری در فروش',
            'manage_options',
            'dakhl-affiliates',
            [$this, 'render_admin_page']
        );
    }

    /**
     * ذخیره تنظیمات سیستم همکاری در فروش
     */
    public function handle_save_settings() {
        if (!current_user_can('manage_options') || !check_admin_referer('dakhl_save_affiliate_nonce')) {
            wp_die('دسترسی غیرمجاز.');
        }

        $options = get_option('dakhl_theme_options', []);
        if (!is_array($options)) {
            $options = [];
        }

        $options['affiliate_enable']     = isset($_POST['affiliate_enable']) ? '1' : '0';
        $options['affiliate_rate']       = isset($_POST['affiliate_rate']) ? max(1, floatval($_POST['affiliate_rate'])) : '10';
        $options['affiliate_cookie_days'] = isset($_POST['affiliate_cookie_days']) ? max(1, absint($_POST['affiliate_cookie_days'])) : '30';
        $options['affiliate_min_payout']  = isset($_POST['affiliate_min_payout']) ? max(0, floatval($_POST['affiliate_min_payout'])) : '100000';
        $options['affiliate_allow_self']  = isset($_POST['affiliate_allow_self']) ? '1' : '0';

        update_option('dakhl_theme_options', $options);

        wp_safe_redirect(add_query_arg(['page' => 'dakhl-affiliates', 'tab' => 'settings', 'saved' => '1'], admin_url('admin.php')));
        exit;
    }

    /**
     * تغییر وضعیت درخواست تسویه‌حساب (پرداخت شده یا رد شده)
     */
    public function handle_update_payout_status() {
        if (!current_user_can('manage_options') || !check_admin_referer('dakhl_payout_action_nonce')) {
            wp_die('دسترسی غیرمجاز.');
        }

        $payout_id   = isset($_POST['payout_id']) ? absint($_POST['payout_id']) : 0;
        $new_status  = isset($_POST['new_status']) ? sanitize_text_field($_POST['new_status']) : '';
        $admin_notes = isset($_POST['admin_notes']) ? sanitize_textarea_field($_POST['admin_notes']) : '';

        if ($payout_id > 0 && in_array($new_status, ['pending', 'completed', 'rejected'], true)) {
            global $wpdb;
            $table_payouts = AffiliateDB::get_table('payouts');
            $wpdb->update(
                $table_payouts,
                [
                    'status'      => $new_status,
                    'admin_notes' => $admin_notes,
                    'updated_at'  => current_time('mysql'),
                ],
                ['id' => $payout_id],
                ['%s', '%s', '%s'],
                ['%d']
            );
        }

        wp_safe_redirect(add_query_arg(['page' => 'dakhl-affiliates', 'tab' => 'payouts', 'updated' => '1'], admin_url('admin.php')));
        exit;
    }

    /**
     * تغییر دستی وضعیت کمیسیون توسط مدیر
     */
    public function handle_update_commission_status() {
        if (!current_user_can('manage_options') || !check_admin_referer('dakhl_commission_action_nonce')) {
            wp_die('دسترسی غیرمجاز.');
        }

        $commission_id = isset($_POST['commission_id']) ? absint($_POST['commission_id']) : 0;
        $new_status    = isset($_POST['new_status']) ? sanitize_text_field($_POST['new_status']) : '';

        if ($commission_id > 0 && in_array($new_status, ['pending', 'approved', 'paid', 'cancelled'], true)) {
            global $wpdb;
            $table_commissions = AffiliateDB::get_table('commissions');
            $wpdb->update(
                $table_commissions,
                [
                    'status'     => $new_status,
                    'updated_at' => current_time('mysql'),
                ],
                ['id' => $commission_id],
                ['%s', '%s'],
                ['%d']
            );
        }

        wp_safe_redirect(add_query_arg(['page' => 'dakhl-affiliates', 'tab' => 'commissions', 'updated' => '1'], admin_url('admin.php')));
        exit;
    }

    /**
     * رندر صفحه مدیریت همکاری در فروش
     */
    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            wp_die('شما اجازه دسترسی به این برگه را ندارید.');
        }

        // اطمینان از ساخت جداول پایگاه داده در زمان بارگذاری صفحه
        AffiliateDB::check_and_create_tables();

        $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'commissions';
        ?>
        <div class="wrap dakhl-admin-wrapper" style="margin: 20px 20px 0 0; max-width: 1300px; direction: rtl;">
            <style>
                .dakhl-toggle, .dakhl-toggle-switch {
                    position: relative;
                    display: inline-block;
                    width: 50px;
                    height: 28px;
                    flex-shrink: 0;
                    cursor: pointer;
                }
                .dakhl-toggle input, .dakhl-toggle-switch input {
                    opacity: 0;
                    width: 0;
                    height: 0;
                    position: absolute;
                    margin: 0;
                    pointer-events: none;
                }
                .dakhl-toggle-slider {
                    position: absolute;
                    cursor: pointer;
                    top: 0;
                    left: 0;
                    right: 0;
                    bottom: 0;
                    background-color: #cbd5e1;
                    transition: 0.3s cubic-bezier(0.16, 1, 0.3, 1);
                    border-radius: 34px;
                    box-shadow: inset 0 2px 4px rgba(0,0,0,0.08);
                }
                .dakhl-toggle-slider:before {
                    position: absolute;
                    content: "";
                    height: 22px;
                    width: 22px;
                    left: 3px;
                    bottom: 3px;
                    background-color: white;
                    transition: 0.3s cubic-bezier(0.16, 1, 0.3, 1);
                    border-radius: 50%;
                    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
                }
                .dakhl-toggle input:checked + .dakhl-toggle-slider,
                .dakhl-toggle-switch input:checked + .dakhl-toggle-slider {
                    background: linear-gradient(135deg, #10b981, #059669);
                    box-shadow: 0 2px 10px rgba(16, 185, 129, 0.35);
                }
                .dakhl-toggle input:checked + .dakhl-toggle-slider:before,
                .dakhl-toggle-switch input:checked + .dakhl-toggle-slider:before {
                    transform: translateX(22px);
                }
            </style>
            <!-- نوار عنوان بالای صفحه -->
            <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; padding: 20px 28px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                <div>
                    <h2 style="margin: 0; font-size: 20px; font-weight: 800; color: #1e293b;">مدیریت سیستم همکاری در فروش</h2>
                    <p style="margin: 6px 0 0 0; color: #64748b; font-size: 13px;">مدیریت کمیسیون‌ها، درخواست‌های تسویه‌حساب و تنظیمات بازاریابی پوسته رخسار</p>
                </div>
                <div>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-settings')); ?>" style="text-decoration: none; background: #f1f5f9; padding: 10px 18px; border-radius: 12px; color: #475569; font-size: 13px; font-weight: 700; border: 1px solid #cbd5e1;">بازگشت به پیشخوان تنظیمات</a>
                </div>
            </div>

            <!-- تب‌های ناوبری -->
            <div style="display: flex; gap: 10px; margin-bottom: 24px;">
                <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-affiliates&tab=commissions')); ?>" style="text-decoration: none; padding: 12px 24px; border-radius: 14px; font-weight: 700; font-size: 14px; <?php echo ($current_tab === 'commissions') ? 'background: #3b82f6; color: #fff;' : 'background: #fff; color: #64748b; border: 1px solid #e2e8f0;'; ?>">
                    گزارش پورسانت‌ها و سفارش‌ها
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-affiliates&tab=payouts')); ?>" style="text-decoration: none; padding: 12px 24px; border-radius: 14px; font-weight: 700; font-size: 14px; <?php echo ($current_tab === 'payouts') ? 'background: #3b82f6; color: #fff;' : 'background: #fff; color: #64748b; border: 1px solid #e2e8f0;'; ?>">
                    درخواست‌های تسویه‌حساب
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-affiliates&tab=settings')); ?>" style="text-decoration: none; padding: 12px 24px; border-radius: 14px; font-weight: 700; font-size: 14px; <?php echo ($current_tab === 'settings') ? 'background: #3b82f6; color: #fff;' : 'background: #fff; color: #64748b; border: 1px solid #e2e8f0;'; ?>">
                    تنظیمات سیستم
                </a>
            </div>

            <?php if (isset($_GET['saved'])) : ?>
                <div style="background: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 14px 20px; border-radius: 12px; margin-bottom: 20px; font-weight: 700;">
                    تنظیمات با موفقیت ذخیره شدند.
                </div>
            <?php elseif (isset($_GET['updated'])) : ?>
                <div style="background: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 14px 20px; border-radius: 12px; margin-bottom: 20px; font-weight: 700;">
                    تغییرات با موفقیت اعمال گردید.
                </div>
            <?php endif; ?>

            <!-- محتوای تب‌ها -->
            <?php
            if ($current_tab === 'settings') {
                $this->render_settings_tab();
            } elseif ($current_tab === 'payouts') {
                $this->render_payouts_tab();
            } else {
                $this->render_commissions_tab();
            }
            ?>
        </div>
        <?php
    }

    /**
     * رندر تب تنظیمات
     */
    private function render_settings_tab() {
        $enabled     = Helper::get_option('affiliate_enable', '1');
        $rate        = Helper::get_option('affiliate_rate', '10');
        $cookie_days = Helper::get_option('affiliate_cookie_days', '30');
        $min_payout  = Helper::get_option('affiliate_min_payout', '100000');
        $allow_self  = Helper::get_option('affiliate_allow_self', '0');
        ?>
        <div style="background: #fff; border-radius: 20px; border: 1px solid #e2e8f0; padding: 30px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <input type="hidden" name="action" value="dakhl_save_affiliate_settings">
                <?php wp_nonce_field('dakhl_save_affiliate_nonce'); ?>

                <div style="display: flex; flex-direction: column; gap: 24px; max-width: 700px;">
                    
                    <div style="display: flex; align-items: center; justify-content: space-between; padding-bottom: 20px; border-bottom: 1px solid #f1f5f9;">
                        <div>
                            <strong style="font-size: 15px; color: #1e293b; display: block;">فعال بودن سیستم همکاری در فروش</strong>
                            <span style="font-size: 13px; color: #64748b;">با غیرفعال کردن این گزینه، منوی بازاریابی در حساب کاربری پنهان می‌شود و پورسانتی ثبت نخواهد شد.</span>
                        </div>
                        <label class="dakhl-toggle">
                            <input type="checkbox" name="affiliate_enable" value="1" <?php checked($enabled, '1'); ?>>
                            <span class="dakhl-toggle-slider"></span>
                        </label>
                    </div>

                    <div>
                        <label style="display: block; font-weight: 700; margin-bottom: 8px; color: #1e293b; font-size: 14px;">درصد پورسانت عمومی برای هر خرید (درصد):</label>
                        <input type="number" step="0.5" min="1" max="100" name="affiliate_rate" value="<?php echo esc_attr($rate); ?>" style="width: 100%; padding: 12px; border-radius: 12px; border: 1px solid #cbd5e1; font-family: inherit;">
                        <span style="font-size: 12px; color: #64748b; display: block; margin-top: 6px;">درصدی از مبلغ خالص سبد خرید که به بازاریاب تعلق می‌گیرد (پیش‌فرض: ۱۰ درصد).</span>
                    </div>

                    <div>
                        <label style="display: block; font-weight: 700; margin-bottom: 8px; color: #1e293b; font-size: 14px;">مدت زمان اعتبار کوکی بازاریابی (روز):</label>
                        <input type="number" min="1" max="365" name="affiliate_cookie_days" value="<?php echo esc_attr($cookie_days); ?>" style="width: 100%; padding: 12px; border-radius: 12px; border: 1px solid #cbd5e1; font-family: inherit;">
                        <span style="font-size: 12px; color: #64748b; display: block; margin-top: 6px;">اگر مشتری بعد از ورود از طریق لینک تا این تعداد روز خرید کند، پورسانت به بازاریاب تعلق می‌گیرد.</span>
                    </div>

                    <div>
                        <label style="display: block; font-weight: 700; margin-bottom: 8px; color: #1e293b; font-size: 14px;">حداقل موجودی مجاز جهت ثبت درخواست تسویه‌حساب:</label>
                        <input type="number" min="1000" step="1000" name="affiliate_min_payout" value="<?php echo esc_attr($min_payout); ?>" style="width: 100%; padding: 12px; border-radius: 12px; border: 1px solid #cbd5e1; font-family: inherit;">
                        <span style="font-size: 12px; color: #64748b; display: block; margin-top: 6px;">مبلغ بر اساس واحد پولی فعال در فروشگاه (مثلاً تومان یا ریال) محاسبه می‌شود.</span>
                    </div>

                    <div style="display: flex; align-items: center; justify-content: space-between; padding-top: 10px;">
                        <div>
                            <strong style="font-size: 15px; color: #1e293b; display: block;">اجازه خرید خود بازاریاب با لینک خودش</strong>
                            <span style="font-size: 13px; color: #64748b;">در صورت غیرفعال بودن، خریدهای انجام‌شده با ایمیل، شماره یا حساب خود بازاریاب مشمول پورسانت نمی‌شوند.</span>
                        </div>
                        <label class="dakhl-toggle">
                            <input type="checkbox" name="affiliate_allow_self" value="1" <?php checked($allow_self, '1'); ?>>
                            <span class="dakhl-toggle-slider"></span>
                        </label>
                    </div>

                    <div style="margin-top: 20px;">
                        <button type="submit" style="background: #3b82f6; color: #fff; padding: 12px 30px; border-radius: 12px; border: none; font-weight: 700; cursor: pointer; font-size: 14px;">
                            ذخیره تغییرات
                        </button>
                    </div>

                </div>
            </form>
        </div>
        <?php
    }

    /**
     * رندر تب گزارش کمیسیون‌ها
     */
    private function render_commissions_tab() {
        global $wpdb;
        $table = AffiliateDB::get_table('commissions');
        $items = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC LIMIT 100");
        ?>
        <div style="background: #fff; border-radius: 20px; border: 1px solid #e2e8f0; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
            <table class="wp-list-table widefat fixed striped" style="border: none; border-radius: 12px; overflow: hidden;">
                <thead>
                    <tr>
                        <th style="padding: 14px; font-weight: 700;">شناسه</th>
                        <th style="padding: 14px; font-weight: 700;">نام و شناسه بازاریاب</th>
                        <th style="padding: 14px; font-weight: 700;">شماره سفارش</th>
                        <th style="padding: 14px; font-weight: 700;">مبلغ خرید</th>
                        <th style="padding: 14px; font-weight: 700;">پورسانت</th>
                        <th style="padding: 14px; font-weight: 700;">وضعیت</th>
                        <th style="padding: 14px; font-weight: 700;">تاریخ</th>
                        <th style="padding: 14px; font-weight: 700;">عملیات مدیر</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($items)) : ?>
                        <?php foreach ($items as $item) : 
                            $user = get_userdata($item->affiliate_id);
                            $user_display = $user ? $user->display_name . ' (#' . $item->affiliate_id . ')' : 'کاربر شماره #' . $item->affiliate_id;
                        ?>
                            <tr>
                                <td style="padding: 14px;">#<?php echo esc_html($item->id); ?></td>
                                <td style="padding: 14px;"><strong><?php echo esc_html($user_display); ?></strong></td>
                                <td style="padding: 14px;">
                                    <a href="<?php echo esc_url(admin_url('post.php?post=' . $item->order_id . '&action=edit')); ?>" target="_blank" style="text-decoration: none; font-weight: 700; color: #3b82f6;">
                                        سفارش #<?php echo esc_html($item->order_id); ?>
                                    </a>
                                </td>
                                <td style="padding: 14px;"><?php echo wc_price($item->order_amount); ?></td>
                                <td style="padding: 14px; font-weight: 800; color: #10b981;"><?php echo wc_price($item->commission_amount); ?> (<?php echo esc_html($item->commission_rate); ?>%)</td>
                                <td style="padding: 14px;">
                                    <?php
                                    $color = '#b45309';
                                    $bg = '#fef3c7';
                                    $text = 'در انتظار بررسی';
                                    if ($item->status === 'approved') {
                                        $color = '#047857'; $bg = '#d1fae5'; $text = 'تایید شده';
                                    } elseif ($item->status === 'paid') {
                                        $color = '#1d4ed8'; $bg = '#dbeafe'; $text = 'تسویه شده';
                                    } elseif ($item->status === 'cancelled') {
                                        $color = '#b91c1c'; $bg = '#fee2e2'; $text = 'لغو شده';
                                    }
                                    ?>
                                    <span style="background: <?php echo esc_attr($bg); ?>; color: <?php echo esc_attr($color); ?>; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700;">
                                        <?php echo esc_html($text); ?>
                                    </span>
                                </td>
                                <td style="padding: 14px; color: #64748b; font-size: 13px;">
                                    <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($item->created_at))); ?>
                                </td>
                                <td style="padding: 14px;">
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="display: inline-block;">
                                        <input type="hidden" name="action" value="dakhl_update_commission_status">
                                        <input type="hidden" name="commission_id" value="<?php echo esc_attr($item->id); ?>">
                                        <?php wp_nonce_field('dakhl_commission_action_nonce'); ?>
                                        <select name="new_status" onchange="this.form.submit()" style="font-size: 12px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 4px 8px;">
                                            <option value="">تغییر وضعیت...</option>
                                            <option value="pending" <?php selected($item->status, 'pending'); ?>>در انتظار</option>
                                            <option value="approved" <?php selected($item->status, 'approved'); ?>>تایید شده</option>
                                            <option value="paid" <?php selected($item->status, 'paid'); ?>>تسویه و پرداخت</option>
                                            <option value="cancelled" <?php selected($item->status, 'cancelled'); ?>>لغو شده</option>
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="8" style="padding: 30px; text-align: center; color: #64748b;">
                                هنوز هیچ کمیسیونی ثبت نشده است.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }

    /**
     * رندر تب درخواست‌های تسویه حساب
     */
    private function render_payouts_tab() {
        global $wpdb;
        $table = AffiliateDB::get_table('payouts');
        $items = $wpdb->get_results("SELECT * FROM $table ORDER BY id DESC LIMIT 100");
        ?>
        <div style="background: #fff; border-radius: 20px; border: 1px solid #e2e8f0; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
            <table class="wp-list-table widefat fixed striped" style="border: none; border-radius: 12px; overflow: hidden;">
                <thead>
                    <tr>
                        <th style="padding: 14px; font-weight: 700;">شماره</th>
                        <th style="padding: 14px; font-weight: 700;">بازاریاب</th>
                        <th style="padding: 14px; font-weight: 700;">مبلغ درخواستی</th>
                        <th style="padding: 14px; font-weight: 700;">اطلاعات حساب بانکی</th>
                        <th style="padding: 14px; font-weight: 700;">وضعیت</th>
                        <th style="padding: 14px; font-weight: 700;">تاریخ درخواست</th>
                        <th style="padding: 14px; font-weight: 700;">تغییر وضعیت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($items)) : ?>
                        <?php foreach ($items as $item) : 
                            $user = get_userdata($item->affiliate_id);
                            $user_display = $user ? $user->display_name . ' (#' . $item->affiliate_id . ')' : 'کاربر شماره #' . $item->affiliate_id;
                        ?>
                            <tr>
                                <td style="padding: 14px;">#<?php echo esc_html($item->id); ?></td>
                                <td style="padding: 14px;"><strong><?php echo esc_html($user_display); ?></strong></td>
                                <td style="padding: 14px; font-weight: 800; font-size: 15px; color: #1e293b;"><?php echo wc_price($item->amount); ?></td>
                                <td style="padding: 14px;">
                                    <strong>نام صاحب حساب:</strong> <?php echo esc_html($item->account_name); ?><br>
                                    <?php if (!empty($item->sheba_number)) : ?>
                                        <strong>شماره شبا:</strong> <span dir="ltr"><?php echo esc_html($item->sheba_number); ?></span><br>
                                    <?php endif; ?>
                                    <?php if (!empty($item->card_number)) : ?>
                                        <strong>شماره کارت:</strong> <span dir="ltr"><?php echo esc_html($item->card_number); ?></span><br>
                                    <?php endif; ?>
                                    <?php if (!empty($item->bank_name)) : ?>
                                        <strong>بانک:</strong> <?php echo esc_html($item->bank_name); ?>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 14px;">
                                    <?php
                                    $p_color = '#b45309'; $p_bg = '#fef3c7'; $p_text = 'در حال بررسی';
                                    if ($item->status === 'completed') {
                                        $p_color = '#047857'; $p_bg = '#d1fae5'; $p_text = 'پرداخت شده';
                                    } elseif ($item->status === 'rejected') {
                                        $p_color = '#b91c1c'; $p_bg = '#fee2e2'; $p_text = 'رد شده';
                                    }
                                    ?>
                                    <span style="background: <?php echo esc_attr($p_bg); ?>; color: <?php echo esc_attr($p_color); ?>; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700;">
                                        <?php echo esc_html($p_text); ?>
                                    </span>
                                </td>
                                <td style="padding: 14px; color: #64748b; font-size: 13px;">
                                    <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($item->created_at))); ?>
                                </td>
                                <td style="padding: 14px;">
                                    <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                                        <input type="hidden" name="action" value="dakhl_update_payout_status">
                                        <input type="hidden" name="payout_id" value="<?php echo esc_attr($item->id); ?>">
                                        <?php wp_nonce_field('dakhl_payout_action_nonce'); ?>
                                        
                                        <select name="new_status" style="font-size: 12px; border-radius: 8px; border: 1px solid #cbd5e1; padding: 4px 8px; margin-bottom: 6px;">
                                            <option value="pending" <?php selected($item->status, 'pending'); ?>>در حال بررسی</option>
                                            <option value="completed" <?php selected($item->status, 'completed'); ?>>تایید و واریز شد</option>
                                            <option value="rejected" <?php selected($item->status, 'rejected'); ?>>رد درخواست</option>
                                        </select>
                                        <button type="submit" style="background: #3b82f6; color: #fff; border: none; padding: 5px 12px; border-radius: 8px; font-size: 12px; font-weight: 700; cursor: pointer;">
                                            ثبت
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <tr>
                            <td colspan="7" style="padding: 30px; text-align: center; color: #64748b;">
                                هنوز هیچ درخواست تسویه‌حسابی ثبت نشده است.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
