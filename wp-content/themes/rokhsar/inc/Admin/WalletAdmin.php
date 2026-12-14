<?php
namespace Dakhl\Admin;

use Dakhl\Core\Helper;
use Dakhl\Core\Wallet;
use Dakhl\Core\WalletDB;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * مدیریت سیستم کیف پول دخل در پیشخوان مدیریت وردپرس
 * 
 * شامل:
 * - مدیریت موجودی کاربران و شارژ/کسر دستی توسط مدیر
 * - دفتر کل ریزتراکنش‌های تمامی مشتریان فروشگاه
 * - تنظیمات اختصاصی کیف پول و محدودیت‌های مالی
 * 
 * @package Dakhl
 */
class WalletAdmin {

    public static function init() {
        $instance = new self();
        $instance->register_hooks();
    }

    public function register_hooks() {
        add_action('admin_menu', [$this, 'add_admin_menu'], 105);
        add_action('admin_post_dakhl_save_wallet_settings', [$this, 'handle_save_settings']);
        add_action('admin_post_dakhl_wallet_admin_adjust', [$this, 'handle_admin_adjust']);
    }

    public function add_admin_menu() {
        add_submenu_page(
            'dakhl-settings',
            'کیف پول رخسار',
            'کیف پول رخسار',
            'manage_options',
            'dakhl-wallet',
            [$this, 'render_admin_page']
        );
    }

    /**
     * ذخیره تنظیمات عمومی کیف پول
     */
    public function handle_save_settings() {
        if (!current_user_can('manage_options') || !check_admin_referer('dakhl_save_wallet_nonce')) {
            wp_die('دسترسی غیرمجاز.');
        }

        $options = get_option('dakhl_theme_options', []);
        if (!is_array($options)) {
            $options = [];
        }

        $options['wallet_enable']      = isset($_POST['wallet_enable']) ? '1' : '0';
        $options['wallet_min_topup']   = isset($_POST['wallet_min_topup']) ? max(1000, floatval($_POST['wallet_min_topup'])) : '5000';
        $options['wallet_max_topup']   = isset($_POST['wallet_max_topup']) ? max(10000, floatval($_POST['wallet_max_topup'])) : '50000000';
        $options['wallet_auto_refund'] = isset($_POST['wallet_auto_refund']) ? '1' : '0';

        update_option('dakhl_theme_options', $options);

        wp_safe_redirect(add_query_arg(['page' => 'dakhl-wallet', 'tab' => 'settings', 'saved' => '1'], admin_url('admin.php')));
        exit;
    }

    /**
     * شارژ یا کسر دستی موجودی کاربر توسط مدیر
     */
    public function handle_admin_adjust() {
        if (!current_user_can('manage_options') || !check_admin_referer('dakhl_wallet_adjust_nonce')) {
            wp_die('دسترسی غیرمجاز.');
        }

        $user_id = isset($_POST['user_id']) ? absint($_POST['user_id']) : 0;
        $type    = isset($_POST['adjust_type']) && in_array($_POST['adjust_type'], ['credit', 'debit']) ? $_POST['adjust_type'] : '';
        $raw_amount = isset($_POST['amount']) ? sanitize_text_field($_POST['amount']) : '';
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $clean_amount = str_replace($persian, $english, $raw_amount);
        $clean_amount = str_replace($arabic, $english, $clean_amount);
        $clean_amount = preg_replace('/[^0-9.]/', '', $clean_amount);
        $amount = floatval($clean_amount);
        $reason  = isset($_POST['reason']) ? sanitize_text_field($_POST['reason']) : 'تغییر دستی توسط مدیریت';

        if (!$user_id || !$type || $amount <= 0) {
            wp_safe_redirect(add_query_arg(['page' => 'dakhl-wallet', 'tab' => 'users', 'error' => 'invalid_params'], admin_url('admin.php')));
            exit;
        }

        $res = WalletDB::add_transaction(
            $user_id,
            $amount,
            $type,
            'admin_adjustment',
            null,
            $reason,
            get_current_user_id()
        );

        if (is_wp_error($res)) {
            wp_die('خطا: ' . esc_html($res->get_error_message()));
        }

        wp_safe_redirect(add_query_arg(['page' => 'dakhl-wallet', 'tab' => 'users', 'adjusted' => '1'], admin_url('admin.php')));
        exit;
    }

    /**
     * رندر صفحه اصلی پیشخوان مدیریت کیف پول
     */
    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            wp_die('شما اجازه دسترسی به این برگه را ندارید.');
        }

        WalletDB::check_and_create_tables();

        $current_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'users';
        ?>
        <div class="wrap dakhl-admin-wrapper" style="margin: 20px 20px 0 0; max-width: 1350px; direction: rtl;">
            <style>
                .dakhl-toggle-switch {
                    position: relative;
                    display: inline-block;
                    width: 50px;
                    height: 28px;
                    flex-shrink: 0;
                    cursor: pointer;
                }
                .dakhl-toggle-switch input {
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
                .dakhl-toggle-switch input:checked + .dakhl-toggle-slider {
                    background: linear-gradient(135deg, #10b981, #059669);
                    box-shadow: 0 2px 10px rgba(16, 185, 129, 0.35);
                }
                .dakhl-toggle-switch input:checked + .dakhl-toggle-slider:before {
                    transform: translateX(22px);
                }
                .dakhl-badge {
                    display: inline-block;
                    padding: 4px 10px;
                    border-radius: 8px;
                    font-size: 11.5px;
                    font-weight: 700;
                }
                .badge-credit { background: #ecfdf5; color: #047857; }
                .badge-debit  { background: #fef2f2; color: #b91c1c; }
            </style>

            <!-- نوار عنوان بالای صفحه -->
            <div style="margin-bottom: 24px; display: flex; justify-content: space-between; align-items: center; padding: 20px 28px; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; box-shadow: 0 4px 12px rgba(0,0,0,0.03);">
                <div>
                    <h2 style="margin: 0; font-size: 20px; font-weight: 800; color: #1e293b;">مدیریت سامانه کیف پول رخسار</h2>
                    <p style="margin: 6px 0 0 0; color: #64748b; font-size: 13px;">مدیریت موجودی مشتریان، دفتر کل ریزتراکنش‌ها، واریز/کسر دستی و پیکربندی درگاه در پوسته رخسار</p>
                </div>
                <div>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-settings')); ?>" style="text-decoration: none; background: #f1f5f9; padding: 10px 18px; border-radius: 12px; color: #475569; font-size: 13px; font-weight: 700; border: 1px solid #cbd5e1;">بازگشت به پیشخوان تنظیمات</a>
                </div>
            </div>

            <!-- تب‌های ناوبری -->
            <div style="display: flex; gap: 10px; margin-bottom: 24px;">
                <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-wallet&tab=users')); ?>" style="text-decoration: none; padding: 12px 24px; border-radius: 14px; font-weight: 700; font-size: 14px; <?php echo ($current_tab === 'users') ? 'background: #021959; color: #fff;' : 'background: #fff; color: #64748b; border: 1px solid #e2e8f0;'; ?>">
                    کاربران و موجودی‌ها
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-wallet&tab=transactions')); ?>" style="text-decoration: none; padding: 12px 24px; border-radius: 14px; font-weight: 700; font-size: 14px; <?php echo ($current_tab === 'transactions') ? 'background: #021959; color: #fff;' : 'background: #fff; color: #64748b; border: 1px solid #e2e8f0;'; ?>">
                    دفتر کل تراکنش‌ها
                </a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-wallet&tab=settings')); ?>" style="text-decoration: none; padding: 12px 24px; border-radius: 14px; font-weight: 700; font-size: 14px; <?php echo ($current_tab === 'settings') ? 'background: #021959; color: #fff;' : 'background: #fff; color: #64748b; border: 1px solid #e2e8f0;'; ?>">
                    تنظیمات کیف پول
                </a>
            </div>

            <?php if (isset($_GET['saved'])) : ?>
                <div style="background: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 14px 20px; border-radius: 12px; margin-bottom: 20px; font-weight: 700;">
                    تنظیمات کیف پول با موفقیت ذخیره شد.
                </div>
            <?php elseif (isset($_GET['adjusted'])) : ?>
                <div style="background: #ecfdf5; border: 1px solid #10b981; color: #065f46; padding: 14px 20px; border-radius: 12px; margin-bottom: 20px; font-weight: 700;">
                    تغییر موجودی کاربر با موفقیت در دفتر کل تراکنش‌ها ثبت شد.
                </div>
            <?php endif; ?>

            <!-- محتوای تب‌ها -->
            <?php
            if ($current_tab === 'users') {
                $this->render_users_tab();
            } elseif ($current_tab === 'transactions') {
                $this->render_transactions_tab();
            } else {
                $this->render_settings_tab();
            }
            ?>
        </div>
        <?php
    }

    /**
     * تب مدیریت کاربران و موجودی‌ها
     */
    private function render_users_tab() {
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $paged  = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $limit  = 15;
        $offset = ($paged - 1) * $limit;

        $user_args = [
            'number' => $limit,
            'offset' => $offset,
            'search' => $search ? '*' . $search . '*' : '',
        ];

        $user_query = new \WP_User_Query($user_args);
        $users      = $user_query->get_results();
        $total_users = $user_query->get_total();
        ?>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
            
            <!-- کادر جستجو -->
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; flex-wrap: wrap; gap: 12px;">
                <form method="get" action="" style="display: flex; gap: 8px;">
                    <input type="hidden" name="page" value="dakhl-wallet">
                    <input type="hidden" name="tab" value="users">
                    <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="جستجوی کاربر (نام، ایمیل، شناسه)..." style="width: 280px; padding: 8px 14px; border-radius: 10px; border: 1px solid #cbd5e1;">
                    <button type="submit" class="button button-primary" style="border-radius: 10px; background: #021959; border-color: #021959;">جستجو</button>
                    <?php if ($search) : ?>
                        <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-wallet&tab=users')); ?>" class="button" style="border-radius: 10px;">نمایش همه</a>
                    <?php endif; ?>
                </form>
                <div style="color: #64748b; font-size: 13px;">
                    تعداد کل کاربران: <strong><?php echo Helper::to_persian_num($total_users); ?></strong>
                </div>
            </div>

            <!-- جدول کاربران -->
            <table class="wp-list-table widefat fixed striped table-view-list" style="border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;">
                <thead>
                    <tr>
                        <th style="width: 60px;">شناسه</th>
                        <th>نام کاربر</th>
                        <th>شماره تماس / ایمیل</th>
                        <th>موجودی فعلی</th>
                        <th>مجموع شارژ</th>
                        <th>مجموع خرید</th>
                        <th style="width: 140px; text-align: center;">عملیات مالی</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($users)) : 
                        foreach ($users as $user) : 
                            $uid     = $user->ID;
                            $balance = WalletDB::get_balance($uid);
                            $credits = WalletDB::get_total_credit($uid);
                            $spent   = WalletDB::get_total_spent($uid);
                            $phone   = get_user_meta($uid, 'billing_phone', true);
                            if (!$phone) {
                                $phone = get_user_meta($uid, 'digits_phone', true);
                            }
                    ?>
                        <tr>
                            <td>#<?php echo Helper::to_persian_num($uid); ?></td>
                            <td>
                                <strong><?php echo esc_html($user->display_name); ?></strong>
                                <div style="font-size: 11px; color: #94a3b8;"><?php echo esc_html($user->user_login); ?></div>
                            </td>
                            <td>
                                <div><?php echo esc_html($user->user_email); ?></div>
                                <?php if ($phone) : ?>
                                    <div style="font-size: 11.5px; color: #64748b; direction: ltr; text-align: right;"><?php echo esc_html($phone); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong style="font-size: 14px; color: #021959;"><?php echo wc_price($balance); ?></strong>
                            </td>
                            <td><span style="color: #047857; font-weight: 700;"><?php echo wc_price($credits); ?></span></td>
                            <td><span style="color: #6366f1; font-weight: 700;"><?php echo wc_price($spent); ?></span></td>
                            <td style="text-align: center;">
                                <button type="button" 
                                        class="button button-secondary dakhl-open-adjust-modal" 
                                        data-user-id="<?php echo esc_attr($uid); ?>" 
                                        data-user-name="<?php echo esc_attr($user->display_name); ?>"
                                        data-current-balance="<?php echo esc_attr($balance); ?>"
                                        style="border-radius: 8px; font-size: 12px; font-weight: 700;">
                                    تغییر موجودی
                                </button>
                            </td>
                        </tr>
                    <?php endforeach; else : ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 24px; color: #94a3b8;">هیچ کاربری یافت نشد.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- صفحه‌بندی -->
            <?php
            $total_pages = ceil($total_users / $limit);
            if ($total_pages > 1) :
            ?>
                <div style="margin-top: 20px; display: flex; justify-content: center;">
                    <?php
                    echo paginate_links([
                        'base'    => add_query_arg('paged', '%#%'),
                        'format'  => '',
                        'current' => $paged,
                        'total'   => $total_pages,
                    ]);
                    ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- پنجره پاپ‌آپ تغییر موجودی کاربر -->
        <div id="dakhl-adjust-modal" style="display: none; position: fixed; z-index: 99999; top: 0; right: 0; bottom: 0; left: 0; background: rgba(15, 23, 42, 0.5); backdrop-filter: blur(4px); align-items: center; justify-content: center;">
            <div style="background: #ffffff; width: 440px; border-radius: 20px; padding: 28px; box-shadow: 0 20px 40px rgba(0,0,0,0.15); border: 1px solid #e2e8f0; direction: rtl;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h3 style="margin: 0; font-size: 17px; font-weight: 800; color: #0f172a;">تغییر دستی موجودی کاربر</h3>
                    <button type="button" id="dakhl-close-adjust-modal" style="background: none; border: none; font-size: 22px; cursor: pointer; color: #94a3b8;">&times;</button>
                </div>

                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <?php wp_nonce_field('dakhl_wallet_adjust_nonce'); ?>
                    <input type="hidden" name="action" value="dakhl_wallet_admin_adjust">
                    <input type="hidden" name="user_id" id="modal-user-id" value="">

                    <div style="margin-bottom: 16px; background: #f8fafc; padding: 12px 16px; border-radius: 12px; font-size: 13px;">
                        <div>کاربر: <strong id="modal-user-name" style="color: #021959;">—</strong></div>
                        <div style="margin-top: 4px;">موجودی فعلی: <strong id="modal-current-balance">—</strong> تومان</div>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display: block; font-weight: 700; margin-bottom: 8px; font-size: 13px;">نوع عملیات:</label>
                        <select name="adjust_type" id="modal-adjust-type" style="width: 100%; height: 42px; border-radius: 10px; border: 1px solid #cbd5e1; padding: 0 12px; font-size: 13px;" required>
                            <option value="credit">واریز (افزایش موجودی کیف پول)</option>
                            <option value="debit">برداشت (کسر از موجودی کیف پول)</option>
                        </select>
                    </div>

                    <div style="margin-bottom: 16px;">
                        <label style="display: block; font-weight: 700; margin-bottom: 8px; font-size: 13px;">مبلغ (تومان):</label>
                        <input type="number" step="any" min="1" name="amount" id="modal-amount" placeholder="مثلاً: ۵۰۰۰۰" style="width: 100%; height: 42px; border-radius: 10px; border: 1px solid #cbd5e1; padding: 0 12px; font-size: 14px; font-weight: 700;" required>
                    </div>

                    <div style="margin-bottom: 22px;">
                        <label style="display: block; font-weight: 700; margin-bottom: 8px; font-size: 13px;">دلیل یا یادداشت تراکنش:</label>
                        <textarea name="reason" rows="2" style="width: 100%; border-radius: 10px; border: 1px solid #cbd5e1; padding: 8px 12px; font-size: 13px;" placeholder="مثلاً: پاداش ثبت‌نام، مرجوعی کالا، تنظیم دستی مدیر..."></textarea>
                    </div>

                    <div style="display: flex; gap: 10px; justify-content: flex-end;">
                        <button type="button" id="dakhl-cancel-adjust-modal" class="button" style="border-radius: 10px; padding: 6px 16px;">انصراف</button>
                        <button type="submit" class="button button-primary" style="border-radius: 10px; background: #021959; border-color: #021959; padding: 6px 20px; font-weight: 700;">ثبت سند تراکنش</button>
                    </div>
                </form>
            </div>
        </div>

        <script>
        document.addEventListener('DOMContentLoaded', function() {
            var modal = document.getElementById('dakhl-adjust-modal');
            var openBtns = document.querySelectorAll('.dakhl-open-adjust-modal');
            var closeBtn = document.getElementById('dakhl-close-adjust-modal');
            var cancelBtn = document.getElementById('dakhl-cancel-adjust-modal');

            openBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    document.getElementById('modal-user-id').value = btn.getAttribute('data-user-id');
                    document.getElementById('modal-user-name').textContent = btn.getAttribute('data-user-name');
                    var bal = parseFloat(btn.getAttribute('data-current-balance'));
                    document.getElementById('modal-current-balance').textContent = bal.toLocaleString('fa-IR');
                    document.getElementById('modal-amount').value = '';
                    modal.style.display = 'flex';
                });
            });

            function closeModal() {
                modal.style.display = 'none';
            }

            if (closeBtn) closeBtn.addEventListener('click', closeModal);
            if (cancelBtn) cancelBtn.addEventListener('click', closeModal);
            modal.addEventListener('click', function(e) {
                if (e.target === modal) closeModal();
            });
        });
        </script>
        <?php
    }

    /**
     * تب دفتر کل تمامی تراکنش‌ها
     */
    private function render_transactions_tab() {
        $paged  = isset($_GET['paged']) ? max(1, absint($_GET['paged'])) : 1;
        $type   = isset($_GET['filter_type']) ? sanitize_text_field($_GET['filter_type']) : '';
        $action = isset($_GET['filter_action']) ? sanitize_text_field($_GET['filter_action']) : '';
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $limit  = 20;
        $offset = ($paged - 1) * $limit;

        $data = WalletDB::get_all_transactions([
            'limit'  => $limit,
            'offset' => $offset,
            'type'   => $type,
            'action' => $action,
            'search' => $search,
        ]);

        $transactions = $data['transactions'];
        $total        = $data['total'];
        ?>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 24px; box-shadow: 0 4px 12px rgba(0,0,0,0.02);">
            
            <!-- فیلترها -->
            <form method="get" action="" style="display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; align-items: center;">
                <input type="hidden" name="page" value="dakhl-wallet">
                <input type="hidden" name="tab" value="transactions">

                <input type="text" name="s" value="<?php echo esc_attr($search); ?>" placeholder="جستجو در توضیحات یا شناسه سفارش..." style="width: 250px; padding: 8px 14px; border-radius: 10px; border: 1px solid #cbd5e1;">

                <select name="filter_type" style="border-radius: 10px; border: 1px solid #cbd5e1; height: 38px; padding: 0 12px;">
                    <option value="">همه انواع تراکنش</option>
                    <option value="credit" <?php selected($type, 'credit'); ?>>فقط واریزها (شارژ و اعتبار)</option>
                    <option value="debit" <?php selected($type, 'debit'); ?>>فقط برداشت‌ها (خرید و کسر)</option>
                </select>

                <select name="filter_action" style="border-radius: 10px; border: 1px solid #cbd5e1; height: 38px; padding: 0 12px;">
                    <option value="">همه عملیات‌ها</option>
                    <option value="topup" <?php selected($action, 'topup'); ?>>شارژ آنلاین</option>
                    <option value="checkout" <?php selected($action, 'checkout'); ?>>پرداخت سفارش</option>
                    <option value="refund" <?php selected($action, 'refund'); ?>>استرداد وجه</option>
                    <option value="admin_adjustment" <?php selected($action, 'admin_adjustment'); ?>>تغییر دستی توسط مدیر</option>
                </select>

                <button type="submit" class="button button-primary" style="border-radius: 10px; background: #021959; border-color: #021959; height: 38px;">اعمال فیلتر</button>
                <div style="margin-right: auto; color: #64748b; font-size: 13px;">
                    کل تراکنش‌ها: <strong><?php echo Helper::to_persian_num($total); ?></strong>
                </div>
            </form>

            <!-- جدول -->
            <table class="wp-list-table widefat fixed striped table-view-list" style="border-radius: 12px; overflow: hidden; border: 1px solid #e2e8f0;">
                <thead>
                    <tr>
                        <th style="width: 60px;">شناسه</th>
                        <th>کاربر</th>
                        <th>نوع عملیات</th>
                        <th>مبلغ تراکنش</th>
                        <th>مانده پس از تراکنش</th>
                        <th>سفارش</th>
                        <th>توضیحات</th>
                        <th>تاریخ و ساعت</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($transactions)) : 
                        foreach ($transactions as $t) : 
                            $user = get_userdata($t->user_id);
                            $uname = $user ? $user->display_name : 'کاربر حذف شده (' . $t->user_id . ')';
                            $is_credit = ($t->type === 'credit');
                            $sign = $is_credit ? '+' : '-';
                    ?>
                        <tr>
                            <td>#<?php echo Helper::to_persian_num($t->id); ?></td>
                            <td>
                                <strong><?php echo esc_html($uname); ?></strong>
                            </td>
                            <td>
                                <span class="dakhl-badge <?php echo $is_credit ? 'badge-credit' : 'badge-debit'; ?>">
                                    <?php echo esc_html(Wallet::get_action_title($t->action)); ?>
                                </span>
                            </td>
                            <td>
                                <strong style="color: <?php echo $is_credit ? '#059669' : '#dc2626'; ?>; direction: ltr; display: inline-block;">
                                    <?php echo esc_html($sign); ?> <?php echo wc_price($t->amount); ?>
                                </strong>
                            </td>
                            <td>
                                <strong><?php echo wc_price($t->balance_after); ?></strong>
                            </td>
                            <td>
                                <?php if (!empty($t->order_id)) : ?>
                                    <a href="<?php echo esc_url(get_edit_post_link($t->order_id)); ?>" target="_blank" style="text-decoration: none; font-weight: 700;">
                                        سفارش #<?php echo Helper::to_persian_num($t->order_id); ?>
                                    </a>
                                <?php else : ?>
                                    <span style="color: #94a3b8;">—</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="font-size: 12.5px; color: #475569;"><?php echo esc_html($t->description ? $t->description : '—'); ?></span>
                            </td>
                            <td>
                                <span style="font-size: 12px; color: #64748b;"><?php echo esc_html(Wallet::format_date($t->created_at)); ?></span>
                            </td>
                        </tr>
                    <?php endforeach; else : ?>
                        <tr>
                            <td colspan="8" style="text-align: center; padding: 24px; color: #94a3b8;">هیچ تراکنشی با این شرایط یافت نشد.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- صفحه‌بندی -->
            <?php
            $total_pages = ceil($total / $limit);
            if ($total_pages > 1) :
            ?>
                <div style="margin-top: 20px; display: flex; justify-content: center;">
                    <?php
                    echo paginate_links([
                        'base'    => add_query_arg('paged', '%#%'),
                        'format'  => '',
                        'current' => $paged,
                        'total'   => $total_pages,
                    ]);
                    ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * تب تنظیمات کیف پول
     */
    private function render_settings_tab() {
        $enabled     = Helper::get_option('wallet_enable', '1');
        $min_topup   = Helper::get_option('wallet_min_topup', '5000');
        $max_topup   = Helper::get_option('wallet_max_topup', '50000000');
        $auto_refund = Helper::get_option('wallet_auto_refund', '1');
        ?>
        <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 28px; box-shadow: 0 4px 12px rgba(0,0,0,0.02); max-width: 800px;">
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                <?php wp_nonce_field('dakhl_save_wallet_nonce'); ?>
                <input type="hidden" name="action" value="dakhl_save_wallet_settings">

                <!-- سوییچ فعال‌سازی -->
                <div style="display: flex; justify-content: space-between; align-items: center; padding-bottom: 20px; border-bottom: 1px solid #f1f5f9; margin-bottom: 22px;">
                    <div>
                        <div style="font-weight: 800; font-size: 15px; color: #0f172a;">فعال‌سازی سیستم کیف پول</div>
                        <div style="font-size: 12.5px; color: #64748b; margin-top: 4px;">با خاموش کردن این گزینه، منوی کیف پول در حساب کاربری و درگاه کیف پول در تسویه حساب مخفی می‌شوند.</div>
                    </div>
                    <label class="dakhl-toggle-switch">
                        <input type="checkbox" name="wallet_enable" value="1" <?php checked($enabled, '1'); ?>>
                        <span class="dakhl-toggle-slider"></span>
                    </label>
                </div>

                <!-- حداقل مبلغ شارژ -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; font-size: 13.5px; margin-bottom: 8px; color: #1e293b;">حداقل مبلغ مجاز برای افزایش اعتبار (تومان):</label>
                    <input type="number" step="any" min="1000" name="wallet_min_topup" value="<?php echo esc_attr($min_topup); ?>" style="width: 100%; height: 42px; border-radius: 12px; border: 1px solid #cbd5e1; padding: 0 14px; font-weight: 700;">
                    <span style="font-size: 12px; color: #94a3b8; margin-top: 4px; display: block;">مشتریان نمی‌توانند مبالغ کمتر از این مقدار را در فرم شارژ آنلاین وارد کنند.</span>
                </div>

                <!-- حداکثر مبلغ شارژ -->
                <div style="margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; font-size: 13.5px; margin-bottom: 8px; color: #1e293b;">حداکثر مبلغ مجاز برای افزایش اعتبار در هر تراکنش (تومان):</label>
                    <input type="number" step="any" min="10000" name="wallet_max_topup" value="<?php echo esc_attr($max_topup); ?>" style="width: 100%; height: 42px; border-radius: 12px; border: 1px solid #cbd5e1; padding: 0 14px; font-weight: 700;">
                    <span style="font-size: 12px; color: #94a3b8; margin-top: 4px; display: block;">سقف مجاز برای هر بار اتصال به درگاه بانکی جهت شارژ کیف پول.</span>
                </div>

                <!-- استرداد خودکار سفارش به کیف پول -->
                <div style="display: flex; justify-content: space-between; align-items: center; padding: 18px 0; border-top: 1px solid #f1f5f9; border-bottom: 1px solid #f1f5f9; margin-bottom: 24px;">
                    <div>
                        <div style="font-weight: 800; font-size: 14.5px; color: #0f172a;">استرداد خودکار وجه به کیف پول مشتری</div>
                        <div style="font-size: 12.5px; color: #64748b; margin-top: 4px;">در صورت تغییر وضعیت سفارش به «مسترد شده» در ووکامرس، مبلغ سفارش خودکار به موجودی کیف پول کاربر افزوده شود.</div>
                    </div>
                    <label class="dakhl-toggle-switch">
                        <input type="checkbox" name="wallet_auto_refund" value="1" <?php checked($auto_refund, '1'); ?>>
                        <span class="dakhl-toggle-slider"></span>
                    </label>
                </div>

                <button type="submit" class="button button-primary" style="height: 44px; padding: 0 28px; border-radius: 12px; background: #021959; border-color: #021959; font-weight: 800; font-size: 14px;">
                    ذخیره تنظیمات کیف پول
                </button>
            </form>
        </div>
        <?php
    }
}
