<?php
/**
 * پیشخوان کیف پول مشتری در حساب کاربری
 * 
 * @package Dakhl
 */

if (!defined('ABSPATH')) {
    exit;
}

use Dakhl\Core\Helper;
use Dakhl\Core\Wallet;
use Dakhl\Core\WalletDB;

$current_user = wp_get_current_user();
$user_id      = $current_user->ID;

$balance      = isset($balance) ? $balance : WalletDB::get_balance($user_id);
$total_credit = isset($total_credit) ? $total_credit : WalletDB::get_total_credit($user_id);
$total_spent  = isset($total_spent) ? $total_spent : WalletDB::get_total_spent($user_id);
$min_topup    = isset($min_topup) ? $min_topup : Wallet::get_min_topup_amount();
$max_topup    = isset($max_topup) ? $max_topup : Wallet::get_max_topup_amount();
?>

<div class="dakhl-wallet-dashboard">

    <!-- بنتو کارت‌های آماری -->
    <div class="wallet-stats-grid">
        <div class="wallet-bento-card wallet-stat-balance">
            <div class="wallet-stat-icon-wrap">
                <img src="<?php echo esc_url(get_theme_file_uri('assets/icons/wallet.svg')); ?>" alt="موجودی" width="26" height="26">
            </div>
            <div class="wallet-stat-info">
                <span class="wallet-stat-title">موجودی قابل استفاده</span>
                <strong class="wallet-stat-number"><?php echo wc_price($balance); ?></strong>
            </div>
        </div>

        <div class="wallet-bento-card wallet-stat-credits">
            <div class="wallet-stat-icon-wrap">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2.2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
            </div>
            <div class="wallet-stat-info">
                <span class="wallet-stat-title">کل شارژ و اعتبارات</span>
                <strong class="wallet-stat-number"><?php echo wc_price($total_credit); ?></strong>
            </div>
        </div>

        <div class="wallet-bento-card wallet-stat-spent">
            <div class="wallet-stat-icon-wrap">
                <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2.2"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
            </div>
            <div class="wallet-stat-info">
                <span class="wallet-stat-title">کل خریدهای با کیف پول</span>
                <strong class="wallet-stat-number"><?php echo wc_price($total_spent); ?></strong>
            </div>
        </div>
    </div>

    <!-- کادر فرم افزایش موجودی (شارژ سریع) -->
    <div class="wallet-topup-card">
        <div class="wallet-card-header">
            <div class="wallet-card-title-group">
                <div class="wallet-card-badge-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                </div>
                <div>
                    <h3 class="wallet-card-title">افزایش موجودی کیف پول</h3>
                    <p class="wallet-card-subtitle">مبلغ دلخواه را وارد کرده یا از مبالغ پیشنهادی انتخاب کنید تا مستقیماً به درگاه بانکی متصل شوید.</p>
                </div>
            </div>
        </div>

        <form method="post" action="" class="wallet-topup-form" id="dakhl-wallet-topup-form">
            <?php wp_nonce_field('dakhl_wallet_topup_action', '_dakhl_wallet_nonce'); ?>
            <input type="hidden" name="dakhl_action" value="topup_wallet">

            <!-- مبالغ آماده و پیشنهادی -->
            <div class="wallet-preset-amounts">
                <button type="button" class="wallet-preset-btn" data-amount="50000" onclick="dakhlSelectWalletAmount(50000, this);">۵۰,۰۰۰ تومان</button>
                <button type="button" class="wallet-preset-btn" data-amount="100000" onclick="dakhlSelectWalletAmount(100000, this);">۱۰۰,۰۰۰ تومان</button>
                <button type="button" class="wallet-preset-btn" data-amount="200000" onclick="dakhlSelectWalletAmount(200000, this);">۲۰۰,۰۰۰ تومان</button>
                <button type="button" class="wallet-preset-btn" data-amount="500000" onclick="dakhlSelectWalletAmount(500000, this);">۵۰۰,۰۰۰ تومان</button>
                <button type="button" class="wallet-preset-btn" data-amount="1000000" onclick="dakhlSelectWalletAmount(1000000, this);">۱,۰۰۰,۰۰۰ تومان</button>
            </div>

            <div class="wallet-form-row">
                <div class="wallet-input-wrap">
                    <label for="dakhl_wallet_amount" class="wallet-input-label">مبلغ دلخواه برای شارژ (تومان):</label>
                    <div class="wallet-input-container">
                        <input type="text" 
                               id="dakhl_wallet_amount" 
                               name="amount" 
                               class="wallet-amount-input" 
                               placeholder="مثلاً: ۱۰۰,۰۰۰" 
                               required 
                               autocomplete="off">
                        <span class="wallet-input-currency">تومان</span>
                    </div>
                    <span class="wallet-input-hint">
                        حداقل شارژ: <?php echo Helper::to_persian_num(number_format_i18n($min_topup)); ?> تومان — حداکثر: <?php echo Helper::to_persian_num(number_format_i18n($max_topup)); ?> تومان
                    </span>
                </div>

                <div class="wallet-submit-wrap">
                    <button type="submit" class="wallet-submit-btn" id="dakhl-wallet-topup-btn">
                        <span>پرداخت آنلاین و شارژ کیف پول</span>
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- جدول ریزتراکنش‌ها -->
    <div class="wallet-history-card">
        <div class="wallet-card-header">
            <div class="wallet-card-title-group">
                <div class="wallet-card-badge-icon">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                </div>
                <div>
                    <h3 class="wallet-card-title">دفتر ریزتراکنش‌های کیف پول</h3>
                    <p class="wallet-card-subtitle">گزارش شفاف و دقیق تمامی واریزها، برداشت‌ها و خریدهای انجام‌شده</p>
                </div>
            </div>
            <div class="wallet-trans-count">
                مجموع تراکنش‌ها: <strong><?php echo Helper::to_persian_num($total_trans); ?></strong>
            </div>
        </div>

        <?php if (!empty($transactions)) : ?>
            <div class="wallet-table-responsive">
                <table class="wallet-table">
                    <thead>
                        <tr>
                            <th>شناسه</th>
                            <th>نوع عملیات</th>
                            <th>مبلغ</th>
                            <th>مانده پس از تراکنش</th>
                            <th>سفارش مرتبط</th>
                            <th>توضیحات</th>
                            <th>تاریخ و زمان</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($transactions as $trans) : 
                            $is_credit = ($trans->type === 'credit');
                            $sign      = $is_credit ? '+' : '-';
                            $row_class = $is_credit ? 'trans-credit' : 'trans-debit';
                            $action_title = Wallet::get_action_title($trans->action);
                        ?>
                            <tr class="<?php echo esc_attr($row_class); ?>">
                                <td class="trans-col-id">
                                    <span class="trans-id-tag">#<?php echo Helper::to_persian_num($trans->id); ?></span>
                                </td>
                                <td>
                                    <span class="trans-action-badge action-<?php echo esc_attr($trans->action); ?>">
                                        <?php echo esc_html($action_title); ?>
                                    </span>
                                </td>
                                <td class="trans-col-amount">
                                    <span class="trans-amount <?php echo $is_credit ? 'amount-plus' : 'amount-minus'; ?>">
                                        <?php echo esc_html($sign); ?> <?php echo wc_price($trans->amount); ?>
                                    </span>
                                </td>
                                <td class="trans-col-balance">
                                    <strong><?php echo wc_price($trans->balance_after); ?></strong>
                                </td>
                                <td>
                                    <?php if (!empty($trans->order_id)) : 
                                        $order = wc_get_order($trans->order_id);
                                        if ($order) :
                                    ?>
                                        <a href="<?php echo esc_url($order->get_view_order_url()); ?>" class="trans-order-link" target="_blank">
                                            سفارش #<?php echo Helper::to_persian_num($order->get_order_number()); ?>
                                        </a>
                                    <?php else : ?>
                                        <span class="text-muted">#<?php echo Helper::to_persian_num($trans->order_id); ?></span>
                                    <?php endif; else : ?>
                                        <span class="text-muted">—</span>
                                    <?php endif; ?>
                                </td>
                                <td class="trans-col-desc">
                                    <span><?php echo esc_html($trans->description ? $trans->description : '—'); ?></span>
                                </td>
                                <td class="trans-col-date">
                                    <span class="trans-date-val">
                                        <?php echo esc_html(Wallet::format_date($trans->created_at)); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- صفحه‌بندی -->
            <?php
            $total_pages = ceil($total_trans / $per_page);
            if ($total_pages > 1) :
            ?>
                <div class="wallet-pagination">
                    <?php
                    echo paginate_links([
                        'base'      => add_query_arg('paged', '%#%'),
                        'format'    => '',
                        'current'   => $paged,
                        'total'     => $total_pages,
                        'prev_text' => '&larr; قبلی',
                        'next_text' => 'بعدی &rarr;',
                    ]);
                    ?>
                </div>
            <?php endif; ?>

        <?php else : ?>
            <div class="wallet-empty-state">
                <div class="empty-icon-wrap">
                    <img src="<?php echo esc_url(get_theme_file_uri('assets/icons/wallet.svg')); ?>" alt="تراکنشی یافت نشد" width="48" height="48" style="opacity: 0.4;">
                </div>
                <h4 class="empty-title">هنوز هیچ تراکنشی در کیف پول شما ثبت نشده است</h4>
                <p class="empty-subtitle">به محض اولین شارژ یا پرداخت سفارش از طریق کیف پول، گزارش کامل آن در این بخش نمایش داده خواهد شد.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<style>
/* فونت یکدست فارسی برای همه دکمه‌ها و فیلدها */
.dakhl-wallet-dashboard,
.dakhl-wallet-dashboard button,
.dakhl-wallet-dashboard input,
.dakhl-wallet-dashboard select,
.dakhl-wallet-dashboard textarea,
.wallet-preset-btn,
.wallet-amount-input,
.wallet-submit-btn,
.wallet-card-title,
.wallet-stat-number,
.wallet-table {
    font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
}

.dakhl-wallet-dashboard {
    display: flex;
    flex-direction: column;
    gap: 24px;
    direction: rtl;
}

/* بنتو کارت‌های آماری */
.wallet-stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(260px, 1fr));
    gap: 18px;
}

.wallet-bento-card {
    background: #ffffff;
    border: 1px solid #edf2f7;
    border-radius: 20px;
    padding: 22px;
    display: flex;
    align-items: center;
    gap: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}

.wallet-bento-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(0, 0, 0, 0.04);
}

/* کارت آبی موجودی */
.wallet-stat-balance {
    background: linear-gradient(135deg, #021959 0%, #0a3299 100%) !important;
    color: #ffffff !important;
    border: none;
}

.wallet-stat-balance .wallet-stat-icon-wrap {
    background: rgba(255, 255, 255, 0.15);
}

.wallet-stat-balance .wallet-stat-icon-wrap img {
    filter: brightness(0) invert(1);
}

.wallet-stat-balance .wallet-stat-title {
    color: rgba(255, 255, 255, 0.85) !important;
}

.wallet-stat-balance .wallet-stat-number,
.wallet-stat-balance .wallet-stat-number *,
.wallet-stat-balance .woocommerce-Price-amount,
.wallet-stat-balance .woocommerce-Price-currencySymbol {
    color: #ffffff !important;
}

/* سفید کردن آیکون تومان در کادر آبی */
.wallet-stat-balance svg.dakhl-toman-svg path,
.wallet-stat-balance .dakhl-toman-svg-badge svg path,
.wallet-stat-balance .dakhl-toman-custom svg path,
.wallet-stat-balance .dakhl-toman-svg path,
.wallet-stat-balance svg.dakhl-toman-svg,
.wallet-stat-balance .dakhl-toman-svg-badge svg {
    fill: #ffffff !important;
    color: #ffffff !important;
}

.wallet-stat-icon-wrap {
    width: 54px;
    height: 54px;
    border-radius: 16px;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.wallet-stat-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.wallet-stat-title {
    font-size: 13px;
    color: #64748b;
    font-weight: 600;
}

.wallet-stat-number {
    font-size: 20px;
    font-weight: 800;
    color: #0f172a;
}

/* کارت فرم افزایش موجودی */
.wallet-topup-card,
.wallet-history-card {
    background: #ffffff;
    border: 1px solid #edf2f7;
    border-radius: 20px;
    padding: 26px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.02);
}

.wallet-card-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 22px;
    padding-bottom: 18px;
    border-bottom: 1px solid #f1f5f9;
}

.wallet-card-title-group {
    display: flex;
    align-items: center;
    gap: 14px;
}

.wallet-card-badge-icon {
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: #eff6ff;
    color: #021959;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.wallet-card-title {
    font-size: 16px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 4px 0;
}

.wallet-card-subtitle {
    font-size: 13px;
    color: #64748b;
    margin: 0;
}

/* دکمه‌های مبالغ پیشنهادی */
.wallet-preset-amounts {
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
    margin-bottom: 20px;
}

.wallet-preset-btn {
    padding: 10px 18px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 12px;
    font-size: 13.5px;
    font-weight: 700;
    color: #334155;
    cursor: pointer;
    transition: all 0.2s ease;
    outline: none;
    line-height: 1.5;
}

.wallet-preset-btn:hover {
    background: #eff6ff;
    border-color: #93c5fd;
    color: #021959;
    transform: translateY(-1px);
}

.wallet-preset-btn.active {
    background: #021959 !important;
    border-color: #021959 !important;
    color: #ffffff !important;
}

.wallet-form-row {
    display: flex;
    align-items: flex-end;
    gap: 18px;
    flex-wrap: wrap;
}

.wallet-input-wrap {
    flex: 1;
    min-width: 260px;
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.wallet-input-label {
    font-size: 13.5px;
    font-weight: 700;
    color: #1e293b;
}

.wallet-input-container {
    position: relative;
    display: flex;
    align-items: center;
}

.wallet-amount-input {
    width: 100%;
    height: 52px;
    padding: 0 16px 0 60px;
    border: 1.5px solid #cbd5e1;
    border-radius: 14px;
    font-size: 16px;
    font-weight: 700;
    color: #0f172a;
    transition: all 0.2s ease;
    outline: none;
    box-sizing: border-box;
}

.wallet-amount-input:focus {
    border-color: #021959;
    box-shadow: 0 0 0 3px rgba(2, 25, 89, 0.1);
}

.wallet-input-currency {
    position: absolute;
    left: 16px;
    font-size: 13.5px;
    font-weight: 700;
    color: #64748b;
    pointer-events: none;
}

.wallet-input-hint {
    font-size: 12px;
    color: #94a3b8;
}

.wallet-submit-wrap {
    flex-shrink: 0;
}

.wallet-submit-btn {
    height: 52px;
    padding: 0 28px;
    background: #021959;
    color: #ffffff;
    border: none;
    border-radius: 14px;
    font-size: 14px;
    font-weight: 800;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 10px;
    transition: all 0.2s ease;
    box-shadow: 0 4px 15px rgba(2, 25, 89, 0.2);
}

.wallet-submit-btn:hover {
    background: #0a3299;
    transform: translateY(-2px);
    box-shadow: 0 8px 25px rgba(2, 25, 89, 0.28);
}

/* جدول تراکنش‌ها */
.wallet-trans-count {
    font-size: 13px;
    color: #64748b;
    background: #f8fafc;
    padding: 6px 14px;
    border-radius: 10px;
    border: 1px solid #e2e8f0;
}

.wallet-table-responsive {
    overflow-x: auto;
    width: 100%;
}

.wallet-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 13.5px;
}

.wallet-table th {
    background: #f8fafc;
    color: #475569;
    font-weight: 700;
    padding: 14px 16px;
    border-bottom: 1.5px solid #e2e8f0;
    text-align: right;
    white-space: nowrap;
}

.wallet-table th:first-child {
    border-top-right-radius: 10px;
    border-bottom-right-radius: 10px;
}

.wallet-table th:last-child {
    border-top-left-radius: 10px;
    border-bottom-left-radius: 10px;
}

.wallet-table td {
    padding: 16px;
    border-bottom: 1px solid #f1f5f9;
    color: #1e293b;
    vertical-align: middle;
    white-space: nowrap;
}

.trans-id-tag {
    font-weight: 700;
    color: #64748b;
    background: #f1f5f9;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 12px;
}

.trans-action-badge {
    display: inline-block;
    padding: 5px 12px;
    border-radius: 8px;
    font-size: 12px;
    font-weight: 700;
}

.action-topup {
    background: #ecfdf5;
    color: #047857;
}

.action-checkout {
    background: #eff6ff;
    color: #1d4ed8;
}

.action-refund {
    background: #fef3c7;
    color: #b45309;
}

.action-admin_adjustment {
    background: #f5f3ff;
    color: #6d28d9;
}

.action-cashback {
    background: #fdf2f8;
    color: #be185d;
}

.trans-amount {
    font-weight: 800;
    font-size: 14px;
    display: inline-block;
    direction: ltr;
}

.amount-plus {
    color: #15803d;
}

.amount-minus {
    color: #dc2626;
}

.trans-order-link {
    color: #021959;
    font-weight: 700;
    text-decoration: none;
    background: #f1f5f9;
    padding: 4px 10px;
    border-radius: 8px;
    font-size: 12px;
    transition: all 0.2s ease;
}

.trans-order-link:hover {
    background: #e2e8f0;
    color: #0a3299;
}

.text-muted {
    color: #94a3b8;
}

.trans-date-val {
    font-size: 12.5px;
    color: #64748b;
}

/* حالت خالی */
.wallet-empty-state {
    text-align: center;
    padding: 48px 20px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 12px;
}

.empty-icon-wrap {
    width: 80px;
    height: 80px;
    border-radius: 50%;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 6px;
}

.empty-title {
    font-size: 16px;
    font-weight: 800;
    color: #1e293b;
    margin: 0;
}

.empty-subtitle {
    font-size: 13.5px;
    color: #64748b;
    margin: 0;
    max-width: 440px;
    line-height: 1.7;
}

/* صفحه‌بندی */
.wallet-pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 24px;
}

.wallet-pagination .page-numbers {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 38px;
    height: 38px;
    padding: 0 12px;
    border-radius: 10px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    color: #334155;
    text-decoration: none;
    font-size: 13px;
    font-weight: 700;
    transition: all 0.2s ease;
}

.wallet-pagination .page-numbers.current {
    background: #021959;
    border-color: #021959;
    color: #ffffff;
}

.wallet-pagination .page-numbers:hover:not(.current) {
    background: #eff6ff;
    border-color: #93c5fd;
    color: #021959;
}
</style>

<script>
// تابع سراسری و بدون تاخیر برای انتخاب سریع مبالغ پیشنهادی
function dakhlSelectWalletAmount(amount, btnElement) {
    var input = document.getElementById('dakhl_wallet_amount');
    if (input) {
        input.value = Number(amount).toLocaleString('en-US');
    }
    var buttons = document.querySelectorAll('.wallet-preset-btn');
    buttons.forEach(function(b) {
        b.classList.remove('active');
    });
    if (btnElement) {
        btnElement.classList.add('active');
    }
}

(function() {
    function initWalletEvents() {
        var input = document.getElementById('dakhl_wallet_amount');
        if (!input) return;

        // هنگام تایپ دستی کاربر، کلاس فعال دکمه‌های مبالغ پیش‌فرض برداشته شود و کاماها تنظیم گردند
        input.addEventListener('input', function() {
            var buttons = document.querySelectorAll('.wallet-preset-btn');
            buttons.forEach(function(b) {
                b.classList.remove('active');
            });

            // حذف کاراکترهای غیرعددی به جز ارقام
            var raw = input.value.replace(/[^0-9۰-۹٠-٩]/g, '');
            if (raw) {
                // تبدیل ارقام فارسی یا عربی به انگلیسی برای جداکننده سه‌رقمی
                var persian = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                var arabic  = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];
                var english = ['0','1','2','3','4','5','6','7','8','9'];
                for (var i = 0; i < 10; i++) {
                    raw = raw.split(persian[i]).join(english[i]);
                    raw = raw.split(arabic[i]).join(english[i]);
                }
                var num = parseInt(raw, 10);
                if (!isNaN(num) && num > 0) {
                    input.value = num.toLocaleString('en-US');
                }
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initWalletEvents);
    } else {
        initWalletEvents();
    }
})();
</script>
