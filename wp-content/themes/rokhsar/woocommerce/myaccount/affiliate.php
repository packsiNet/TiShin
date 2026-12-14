<?php
/**
 * پیشخوان همکاری در فروش در حساب کاربری
 */

if (!defined('ABSPATH')) {
    exit;
}

$default_ref_url = add_query_arg('ref', $user_id, home_url('/'));
$min_payout      = floatval(\Dakhl\Core\Helper::get_option('affiliate_min_payout', '100000'));
$rate_percent    = floatval(\Dakhl\Core\Helper::get_option('affiliate_rate', '10'));
?>

<div class="dakhl-affiliate-dashboard" data-user-id="<?php echo esc_attr($user_id); ?>" data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">

    <!-- سربرگ ساده و مدرن پیشخوان -->
    <div class="affiliate-header-bar">
        <div class="affiliate-header-texts">
            <h2 class="affiliate-header-title">پیشخوان همکاری در فروش</h2>
            <p class="affiliate-header-desc">با معرفی محصولات به دیگران، از هر خرید موفق آنها <?php echo esc_html($rate_percent); ?> درصد سهم دریافت کنید.</p>
        </div>
        <div class="affiliate-header-status">
            <span class="status-dot"></span>
            <span>حساب فعال</span>
        </div>
    </div>

    <!-- کارت‌های آمار و درآمد -->
    <div class="affiliate-stats-grid">
        <div class="bento-card stat-item-card stat-total">
            <div class="stat-icon-wrap">
                <img src="<?php echo esc_url(get_theme_file_uri('assets/icons/wallet.svg')); ?>" alt="کل درآمد" width="24" height="24">
            </div>
            <div class="stat-info">
                <span class="stat-title">کل درآمد کسب‌شده</span>
                <strong class="stat-number"><?php echo wc_price($total_earnings); ?></strong>
            </div>
        </div>

        <div class="bento-card stat-item-card stat-withdrawable">
            <div class="stat-icon-wrap">
                <img src="<?php echo esc_url(get_theme_file_uri('assets/icons/buy.svg')); ?>" alt="موجودی قابل تسویه" width="24" height="24">
            </div>
            <div class="stat-info">
                <span class="stat-title">موجودی قابل تسویه</span>
                <strong class="stat-number"><?php echo wc_price($withdrawable_balance); ?></strong>
            </div>
        </div>

        <div class="bento-card stat-item-card stat-pending">
            <div class="stat-icon-wrap">
                <img src="<?php echo esc_url(get_theme_file_uri('assets/icons/chart.svg')); ?>" alt="در انتظار تایید" width="24" height="24">
            </div>
            <div class="stat-info">
                <span class="stat-title">در انتظار تایید نهایی</span>
                <strong class="stat-number"><?php echo wc_price($pending_balance); ?></strong>
            </div>
        </div>

        <div class="bento-card stat-item-card stat-orders">
            <div class="stat-icon-wrap">
                <img src="<?php echo esc_url(get_theme_file_uri('assets/icons/bag-2.svg')); ?>" alt="سفارشات موفق" width="24" height="24">
            </div>
            <div class="stat-info">
                <span class="stat-title">تعداد خریدهای ارجاعی</span>
                <strong class="stat-number"><?php echo esc_html(number_format_i18n($total_orders)); ?></strong>
            </div>
        </div>
    </div>

    <!-- بخش ایجاد لینک بازاریابی -->
    <div class="bento-card affiliate-tool-card">
        <div class="block-header">
            <div class="title-wrap">
                <h3>لینک اختصاصی بازاریابی شما</h3>
                <span>می‌توانید لینک عمومی سایت را به اشتراک بگذارید یا برای یک محصول مشخص لینک اختصاصی بسازید.</span>
            </div>
        </div>

        <div class="affiliate-link-section">
            <label class="form-group-label">لینک عمومی فروشگاه با کد معرف شما:</label>
            <div class="affiliate-copy-box">
                <input type="text" id="dakhl-general-ref-link" class="affiliate-input-field" value="<?php echo esc_url($default_ref_url); ?>" readonly>
                <button type="button" class="affiliate-btn-copy" onclick="dakhlCopyLink('dakhl-general-ref-link', this)">
                    کپی لینک
                </button>
            </div>
        </div>

        <div class="affiliate-link-generator-section">
            <label class="form-group-label">ساخت لینک معرف برای یک محصول خاص:</label>
            <div class="affiliate-generator-form">
                <input type="url" id="dakhl-custom-page-url" class="affiliate-input-field" placeholder="نشانی صفحه محصول مورد نظر را اینجا وارد کنید..." onkeydown="if(event.key==='Enter'){event.preventDefault();dakhlGenerateProductLink();}">
                <button type="button" id="dakhl-btn-generate-action" class="affiliate-btn-generate" onclick="dakhlGenerateProductLink()">
                    تولید لینک اختصاصی
                </button>
            </div>
            
            <!-- جعبه اختصاصی نمایش نتیجه لینک با طراحی برجسته -->
            <div id="dakhl-generated-link-wrap" class="affiliate-generated-card" style="display: none;">
                <div class="generated-card-header">
                    <span class="generated-badge">لینک اختصاصی شما آماده شد</span>
                    <span class="generated-copied-hint">و در کلیپ‌بورد کپی گردید!</span>
                </div>
                <div class="generated-input-wrap">
                    <input type="text" id="dakhl-generated-result-input" class="affiliate-input-field generated-highlight" readonly>
                    <button type="button" class="affiliate-btn-copy generated-copy-btn" onclick="dakhlCopyLink('dakhl-generated-result-input', this)">
                        کپی مجدد
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- بخش درخواست تسویه حساب -->
    <div class="bento-card affiliate-payout-card">
        <div class="block-header">
            <div class="title-wrap">
                <h3>درخواست تسویه حساب و واریز درآمد</h3>
                <span>پس از ثبت درخواست، مبلغ به حساب بانکی اعلام‌شده واریز خواهد شد.</span>
            </div>
            <div class="header-extra-info">
                <span>حداقل مبلغ تسویه: <strong><?php echo wc_price($min_payout); ?></strong></span>
            </div>
        </div>

        <form id="dakhl-affiliate-payout-form" class="affiliate-payout-form">
            <?php wp_nonce_field('dakhl_payout_nonce', 'payout_nonce'); ?>
            
            <div class="payout-form-grid">
                <div class="form-field-item">
                    <label>مبلغ درخواستی (تومان یا ریال فروشگاه):</label>
                    <input type="number" name="payout_amount" id="payout_amount" class="affiliate-input-field" placeholder="مثال: 200000" min="<?php echo esc_attr($min_payout); ?>" max="<?php echo esc_attr($withdrawable_balance); ?>" required>
                    <small>موجودی در دسترس: <?php echo wc_price($withdrawable_balance); ?></small>
                </div>

                <div class="form-field-item">
                    <label>نام و نام خانوادگی صاحب حساب:</label>
                    <input type="text" name="payout_name" id="payout_name" class="affiliate-input-field" placeholder="نام مطابق با کارت بانکی" required>
                </div>

                <div class="form-field-item">
                    <label>شماره شبا (با IR یا بدون IR):</label>
                    <input type="text" name="payout_sheba" id="payout_sheba" class="affiliate-input-field" placeholder="IR000000000000000000000000" dir="ltr" required>
                </div>

                <div class="form-field-item">
                    <label>شماره کارت ۱۶ رقمی:</label>
                    <input type="text" name="payout_card" id="payout_card" class="affiliate-input-field" placeholder="0000-0000-0000-0000" dir="ltr">
                </div>

                <div class="form-field-item">
                    <label>نام بانک:</label>
                    <input type="text" name="payout_bank" id="payout_bank" class="affiliate-input-field" placeholder="مثال: ملی، ملت، سامان...">
                </div>
            </div>

            <div class="payout-form-actions">
                <button type="submit" id="dakhl-payout-submit-btn" class="affiliate-btn-submit" <?php echo ($withdrawable_balance < $min_payout) ? 'disabled' : ''; ?>>
                    ثبت درخواست تسویه
                </button>
                <div id="dakhl-payout-response" class="payout-feedback-message"></div>
            </div>
        </form>
    </div>

    <!-- جدول تاریخچه سفارشات ارجاعی -->
    <div class="bento-card affiliate-history-card">
        <div class="block-header">
            <div class="title-wrap">
                <h3>تاریخچه خریدهای ارجاعی و پورسانت‌ها</h3>
                <span>سفارش‌هایی که با پیوند شما ثبت شده‌اند</span>
            </div>
        </div>

        <?php if (!empty($commissions)) : ?>
            <div class="table-responsive">
                <table class="recent-orders-table affiliate-table">
                    <thead>
                        <tr>
                            <th>شماره سفارش</th>
                            <th>مبلغ خرید</th>
                            <th>درصد پورسانت</th>
                            <th>مبلغ پورسانت شما</th>
                            <th>وضعیت</th>
                            <th>تاریخ ثبت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($commissions as $item) : 
                            $status_class = 'status-pending';
                            $status_text  = 'در انتظار بررسی';
                            if ($item->status === 'approved') {
                                $status_class = 'status-approved';
                                $status_text  = 'تایید شده (قابل برداشت)';
                            } elseif ($item->status === 'paid') {
                                $status_class = 'status-paid';
                                $status_text  = 'تسویه و پرداخت شده';
                            } elseif ($item->status === 'cancelled') {
                                $status_class = 'status-cancelled';
                                $status_text  = 'لغو شده';
                            }
                        ?>
                            <tr>
                                <td>
                                    <strong class="order-id">#<?php echo esc_html($item->order_id); ?></strong>
                                </td>
                                <td><?php echo wc_price($item->order_amount); ?></td>
                                <td><?php echo esc_html($item->commission_rate); ?>%</td>
                                <td><strong class="commission-highlight"><?php echo wc_price($item->commission_amount); ?></strong></td>
                                <td>
                                    <span class="affiliate-badge <?php echo esc_attr($status_class); ?>">
                                        <?php echo esc_html($status_text); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="order-date">
                                        <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($item->created_at))); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="affiliate-empty-state">
                <p>هنوز سفارشی با کد معرفی شما ثبت نشده است. همین حالا لینک اختصاصی خود را با دوستانتان به اشتراک بگذارید!</p>
            </div>
        <?php endif; ?>
    </div>

    <!-- جدول درخواست‌های واریز گذشته -->
    <div class="bento-card affiliate-history-card">
        <div class="block-header">
            <div class="title-wrap">
                <h3>سوابق درخواست‌های تسویه‌حساب</h3>
                <span>وضعیت واریز مبالغ درخواستی شما به حساب بانکی</span>
            </div>
        </div>

        <?php if (!empty($payouts)) : ?>
            <div class="table-responsive">
                <table class="recent-orders-table affiliate-table">
                    <thead>
                        <tr>
                            <th>شماره درخواست</th>
                            <th>مبلغ تسویه</th>
                            <th>اطلاعات حساب</th>
                            <th>وضعیت درخواست</th>
                            <th>تاریخ ثبت</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payouts as $payout) : 
                            $p_class = 'status-pending';
                            $p_text  = 'در حال بررسی مالی';
                            if ($payout->status === 'completed') {
                                $p_class = 'status-paid';
                                $p_text  = 'واریز انجام شد';
                            } elseif ($payout->status === 'rejected') {
                                $p_class = 'status-cancelled';
                                $p_text  = 'عدم تایید';
                            }
                        ?>
                            <tr>
                                <td>#<?php echo esc_html($payout->id); ?></td>
                                <td><strong><?php echo wc_price($payout->amount); ?></strong></td>
                                <td>
                                    <span><?php echo esc_html($payout->account_name); ?></span>
                                    <?php if (!empty($payout->sheba_number)) : ?>
                                        <br><small dir="ltr"><?php echo esc_html($payout->sheba_number); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="affiliate-badge <?php echo esc_attr($p_class); ?>">
                                        <?php echo esc_html($p_text); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="order-date">
                                        <?php echo esc_html(date_i18n(get_option('date_format'), strtotime($payout->created_at))); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php else : ?>
            <div class="affiliate-empty-state">
                <p>شما تاکنون درخواست تسویه حسابی ثبت نکرده‌اید.</p>
            </div>
        <?php endif; ?>
    </div>

</div>

<!-- پیام بازخورد کپی لینک -->
<div id="dakhl-affiliate-toast" class="affiliate-toast">لینک با موفقیت در کلیپ‌بورد کپی شد!</div>

<style>
/* طراحی و استایل اختصاصی پیشخوان همکاری در فروش */
.dakhl-affiliate-dashboard {
    display: flex;
    flex-direction: column;
    gap: 24px;
    width: 100%;
}

.affiliate-header-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    background: #ffffff;
    border: 1px solid var(--mac-border, #e2e8f0);
    border-radius: var(--mac-radius, 18px);
    padding: 18px 24px;
    box-shadow: var(--mac-shadow-sm, 0 2px 8px rgba(0,0,0,0.02));
    box-sizing: border-box;
    width: 100%;
}

.affiliate-header-texts {
    display: flex;
    flex-direction: column;
    gap: 4px;
    text-align: right;
}

.affiliate-header-title {
    margin: 0;
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--mac-text-main, #0f172a);
    letter-spacing: -0.3px;
}

.affiliate-header-desc {
    margin: 0;
    font-size: 0.85rem;
    color: var(--mac-text-muted, #64748b);
    line-height: 1.5;
}

.affiliate-header-status {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: #ecfdf5;
    color: #047857;
    border: 1px solid rgba(16, 185, 129, 0.25);
    padding: 6px 14px;
    border-radius: 100px;
    font-size: 0.8rem;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
}

.affiliate-header-status .status-dot {
    width: 7px;
    height: 7px;
    background-color: #10b981;
    border-radius: 50%;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
}

/* شبکه آمار */
.affiliate-stats-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

@media (max-width: 992px) {
    .affiliate-stats-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 576px) {
    .affiliate-stats-grid {
        grid-template-columns: 1fr;
    }
    .affiliate-header-bar {
        flex-direction: column;
        align-items: flex-start;
        gap: 12px;
        padding: 14px 18px;
    }
}

.stat-item-card {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 20px;
    background: #ffffff;
    border-radius: var(--mac-radius, 20px);
    border: 1px solid var(--mac-border, #e2e8f0);
    box-shadow: var(--mac-shadow-sm, 0 4px 6px rgba(0,0,0,0.02));
}

.stat-icon-wrap {
    width: 50px;
    height: 50px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

.stat-total .stat-icon-wrap { background: #ecfdf5; }
.stat-withdrawable .stat-icon-wrap { background: #eff6ff; }
.stat-pending .stat-icon-wrap { background: #fffbeb; }
.stat-orders .stat-icon-wrap { background: #faf5ff; }

.stat-info {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.stat-title {
    font-size: 0.82rem;
    color: var(--mac-text-muted, #64748b);
    font-weight: 600;
}

.stat-number {
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--mac-text-main, #1e293b);
}

/* جعبه تولید لینک */
.affiliate-tool-card, .affiliate-payout-card, .affiliate-history-card {
    background: #ffffff;
    border-radius: var(--mac-radius, 20px);
    border: 1px solid var(--mac-border, #e2e8f0);
    padding: 26px;
    box-shadow: var(--mac-shadow-sm, 0 4px 6px rgba(0,0,0,0.02));
}

.form-group-label {
    display: block;
    font-weight: 700;
    font-size: 0.9rem;
    margin-bottom: 8px;
    color: var(--mac-text-main, #1e293b);
}

.affiliate-copy-box, .affiliate-generator-form {
    display: flex;
    gap: 10px;
    margin-bottom: 12px;
}

.affiliate-generated-card {
    background: #f0fdf4;
    border: 2px solid #86efac;
    border-radius: 16px;
    padding: 16px 20px;
    margin-top: 10px;
    margin-bottom: 20px;
    display: flex;
    flex-direction: column;
    gap: 10px;
    animation: dakhlFadeIn 0.3s ease;
}

@keyframes dakhlFadeIn {
    from { opacity: 0; transform: translateY(-8px); }
    to { opacity: 1; transform: translateY(0); }
}

.generated-card-header {
    display: flex;
    align-items: center;
    gap: 10px;
}

.generated-badge {
    background: #10b981;
    color: #ffffff;
    font-size: 0.82rem;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 20px;
}

.generated-copied-hint {
    color: #15803d;
    font-size: 0.85rem;
    font-weight: 600;
}

.generated-input-wrap {
    display: flex;
    gap: 10px;
}

.generated-highlight {
    background: #ffffff !important;
    border-color: #86efac !important;
    font-weight: 700;
    color: #15803d;
}

.generated-copy-btn {
    background: #10b981 !important;
}

.generated-copy-btn:hover {
    background: #059669 !important;
}

.affiliate-input-field {
    flex-grow: 1;
    padding: 12px 18px;
    border-radius: 12px;
    border: 1px solid #cbd5e1;
    background: #f8fafc;
    font-family: inherit;
    font-size: 0.9rem;
    outline: none;
    transition: all 0.2s;
}

.affiliate-input-field:focus {
    border-color: #3b82f6;
    background: #ffffff;
}

.affiliate-btn-copy, .affiliate-btn-generate, .affiliate-btn-submit {
    padding: 12px 22px;
    border-radius: 12px;
    border: none;
    background: #3b82f6;
    color: #ffffff;
    font-family: inherit;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    transition: background 0.2s;
    white-space: nowrap;
}

.affiliate-btn-copy:hover, .affiliate-btn-generate:hover, .affiliate-btn-submit:hover {
    background: #2563eb;
}

.affiliate-btn-submit:disabled {
    background: #94a3b8;
    cursor: not-allowed;
}

/* فرم تسویه */
.payout-form-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 16px;
    margin-top: 16px;
}

@media (max-width: 768px) {
    .payout-form-grid {
        grid-template-columns: 1fr;
    }
}

.form-field-item {
    display: flex;
    flex-direction: column;
    gap: 6px;
}

.form-field-item label {
    font-size: 0.85rem;
    font-weight: 700;
    color: var(--mac-text-main, #1e293b);
}

.form-field-item small {
    font-size: 0.78rem;
    color: var(--mac-text-muted, #64748b);
}

.payout-form-actions {
    margin-top: 20px;
    display: flex;
    align-items: center;
    gap: 16px;
}

.payout-feedback-message {
    font-size: 0.9rem;
    font-weight: 600;
}

.payout-feedback-message.success { color: #10b981; }
.payout-feedback-message.error { color: #ef4444; }

/* برچسب‌های وضعیت */
.affiliate-badge {
    display: inline-block;
    padding: 6px 12px;
    border-radius: 20px;
    font-size: 0.8rem;
    font-weight: 700;
}

.status-pending { background: #fef3c7; color: #b45309; }
.status-approved { background: #d1fae5; color: #047857; }
.status-paid { background: #dbeafe; color: #1d4ed8; }
.status-cancelled { background: #fee2e2; color: #b91c1c; }

.commission-highlight {
    color: #10b981;
    font-weight: 800;
}

.affiliate-empty-state {
    text-align: center;
    padding: 40px 20px;
    color: var(--mac-text-muted, #64748b);
    font-size: 0.95rem;
}

/* تست پیام کپی */
.affiliate-toast {
    position: fixed;
    bottom: 30px;
    left: 50%;
    transform: translateX(-50%) translateY(20px);
    background: #1e293b;
    color: #ffffff;
    padding: 12px 24px;
    border-radius: 12px;
    font-size: 0.9rem;
    font-weight: 600;
    box-shadow: 0 10px 25px rgba(0,0,0,0.15);
    opacity: 0;
    pointer-events: none;
    transition: all 0.3s ease;
    z-index: 99999;
}

.affiliate-toast.show {
    opacity: 1;
    transform: translateX(-50%) translateY(0);
}
</style>

<script>
// اسکریپت‌های سراسری پیشخوان همکاری در فروش
(function() {
    window.dakhlCopyLink = function(elementId, btnElement) {
        var input = document.getElementById(elementId);
        if (!input) return;
        input.select();
        input.setSelectionRange(0, 99999);
        
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(input.value).then(function() {
                window.dakhlShowToast('لینک در کلیپ‌بورد کپی شد!');
            }).catch(function() {
                document.execCommand('copy');
                window.dakhlShowToast('لینک در کلیپ‌بورد کپی شد!');
            });
        } else {
            document.execCommand('copy');
            window.dakhlShowToast('لینک در کلیپ‌بورد کپی شد!');
        }

        if (btnElement) {
            var prevText = btnElement.textContent;
            btnElement.textContent = 'کپی شد ✓';
            btnElement.style.background = '#10b981';
            setTimeout(function() {
                btnElement.textContent = prevText;
                btnElement.style.background = '';
            }, 2000);
        }
    };

    window.dakhlShowToast = function(message) {
        var toast = document.getElementById('dakhl-affiliate-toast');
        if (!toast) return;
        if (message) {
            toast.textContent = message;
        }
        toast.classList.add('show');
        setTimeout(function() {
            toast.classList.remove('show');
        }, 2800);
    };

    window.dakhlGenerateProductLink = function() {
        var inputField = document.getElementById('dakhl-custom-page-url');
        var rawUrl = inputField ? inputField.value.trim() : '';
        
        if (!rawUrl) {
            alert('لطفاً ابتدا نشانی محصول یا صفحه مورد نظر را در کادر وارد نمایید.');
            if (inputField) inputField.focus();
            return;
        }

        // تصحیح هوشمند نشانی در صورت عدم وجود پروتکل
        if (!rawUrl.startsWith('http://') && !rawUrl.startsWith('https://')) {
            if (rawUrl.startsWith('/')) {
                rawUrl = window.location.origin + rawUrl;
            } else {
                rawUrl = window.location.protocol + '//' + rawUrl;
            }
        }

        try {
            var dashboard = document.querySelector('.dakhl-affiliate-dashboard');
            var currentUserId = dashboard && dashboard.dataset.userId ? dashboard.dataset.userId : '<?php echo esc_js($user_id); ?>';
            
            var urlObj = new URL(rawUrl);
            urlObj.searchParams.set('ref', currentUserId);
            var finalUrl = urlObj.toString();

            var wrap = document.getElementById('dakhl-generated-link-wrap');
            var resultInput = document.getElementById('dakhl-generated-result-input');
            var generateBtn = document.getElementById('dakhl-btn-generate-action');

            if (resultInput) resultInput.value = finalUrl;
            if (wrap) wrap.style.display = 'flex';

            // تغییر وضعیت دکمه جهت نمایش بازخورد فوری
            if (generateBtn) {
                var origText = generateBtn.textContent;
                generateBtn.textContent = 'تولید شد ✓';
                generateBtn.style.background = '#10b981';
                setTimeout(function() {
                    generateBtn.textContent = origText;
                    generateBtn.style.background = '';
                }, 2500);
            }

            // کپی خودکار لینک اختصاصی تولیدشده
            if (resultInput) {
                window.dakhlCopyLink('dakhl-generated-result-input');
                window.dakhlShowToast('لینک اختصاصی با موفقیت تولید و کپی گردید!');
            }

            // اسکرول نرم به سمت باکس نتیجه
            if (wrap) {
                wrap.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

        } catch (e) {
            alert('نشانی وارد شده نامعتبر است. لطفاً یک آدرس معتبر وارد نمایید.');
        }
    };

    window.dakhlPayoutSubmitting = false;

    window.dakhlSubmitPayout = function(event) {
        if (event) {
            event.preventDefault();
            if (typeof event.stopImmediatePropagation === 'function') event.stopImmediatePropagation();
        }

        if (window.dakhlPayoutSubmitting) {
            return false;
        }

        var submitBtn = document.getElementById('dakhl-payout-submit-btn');
        var responseBox = document.getElementById('dakhl-payout-response');

        var amountInput = document.getElementById('payout_amount');
        var nameInput   = document.getElementById('payout_name');
        var shebaInput  = document.getElementById('payout_sheba');
        var cardInput   = document.getElementById('payout_card');
        var bankInput   = document.getElementById('payout_bank');
        var nonceInput  = document.querySelector('[name="payout_nonce"]');

        var amount = amountInput ? amountInput.value : '';
        var name   = nameInput ? nameInput.value : '';
        var sheba  = shebaInput ? shebaInput.value : '';
        var card   = cardInput ? cardInput.value : '';
        var bank   = bankInput ? bankInput.value : '';
        var nonce  = nonceInput ? nonceInput.value : '';

        window.dakhlPayoutSubmitting = true;

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.6';
            submitBtn.style.pointerEvents = 'none';
        }

        if (responseBox) {
            responseBox.className = 'payout-feedback-message';
            responseBox.textContent = 'در حال ارسال درخواست...';
        }

        var formData = new FormData();
        formData.append('action', 'dakhl_submit_payout_request');
        formData.append('nonce', nonce);
        formData.append('amount', amount);
        formData.append('name', name);
        formData.append('sheba', sheba);
        formData.append('card', card);
        formData.append('bank', bank);

        var dashboard = document.querySelector('.dakhl-affiliate-dashboard');
        var ajaxEndpoint = dashboard && dashboard.dataset.ajaxUrl ? dashboard.dataset.ajaxUrl : '<?php echo esc_url(admin_url('admin-ajax.php')); ?>';

        fetch(ajaxEndpoint, {
            method: 'POST',
            body: formData
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (responseBox) {
                if (data.success) {
                    responseBox.className = 'payout-feedback-message success';
                    responseBox.textContent = data.data.message;
                    var form = document.getElementById('dakhl-affiliate-payout-form');
                    if (form) form.reset();
                    setTimeout(function() {
                        window.location.reload();
                    }, 1500);
                } else {
                    window.dakhlPayoutSubmitting = false;
                    if (submitBtn) {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                        submitBtn.style.pointerEvents = 'auto';
                    }
                    responseBox.className = 'payout-feedback-message error';
                    responseBox.textContent = data.data.message || 'خطایی رخ داد.';
                }
            } else {
                window.dakhlPayoutSubmitting = false;
            }
        })
        .catch(function() {
            window.dakhlPayoutSubmitting = false;
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.pointerEvents = 'auto';
            }
            if (responseBox) {
                responseBox.className = 'payout-feedback-message error';
                responseBox.textContent = 'خطای ارتباط با سرور. لطفاً اتصال اینترنت خود را بررسی کنید.';
            }
        });
    };

    // اتصال رخدادهای سراسری روی کل سند برای کارکرد قطعی در تغییر تب‌های ایجکسی
    if (!window.dakhlAffiliateDelegationReady) {
        window.dakhlAffiliateDelegationReady = true;

        document.addEventListener('click', function(e) {
            var genBtn = e.target.closest('#dakhl-btn-generate-action, .affiliate-btn-generate');
            if (genBtn) {
                e.preventDefault();
                window.dakhlGenerateProductLink();
                return;
            }

            var copyBtn = e.target.closest('.affiliate-btn-copy');
            if (copyBtn) {
                var container = copyBtn.closest('.affiliate-copy-box, .generated-input-wrap');
                var input = container ? container.querySelector('input') : null;
                if (input && input.id) {
                    e.preventDefault();
                    window.dakhlCopyLink(input.id, copyBtn);
                }
            }
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Enter' && e.target && e.target.id === 'dakhl-custom-page-url') {
                e.preventDefault();
                window.dakhlGenerateProductLink();
            }
        });

        document.addEventListener('submit', function(e) {
            if (e.target && e.target.id === 'dakhl-affiliate-payout-form') {
                e.preventDefault();
                window.dakhlSubmitPayout(e);
            }
        });
    }
})();
</script>
