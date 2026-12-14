<?php
/**
 * Edit account form
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/myaccount/form-edit-account.php.
 *
 * @see https://woocommerce.com/document/template-structure/
 * @package WooCommerce\Templates
 * @version 10.5.0
 */

defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_edit_account_form' );

$user_id = $user->ID;
$custom_avatar_url = class_exists('\Dakhl\Core\UserAvatar') ? \Dakhl\Core\UserAvatar::get_custom_avatar_url($user_id) : false;
$current_avatar_url = $custom_avatar_url ? $custom_avatar_url : get_avatar_url($user_id, ['size' => 120]);
$has_custom_avatar = !empty($custom_avatar_url);
?>

<style>
/* Account Details Dashboard Container */
.dakhl-account-details-wrapper {
    width: 100%;
    background: #ffffff;
    padding: 36px 40px;
    border-radius: 24px;
    box-shadow: 0 4px 25px rgba(15, 23, 42, 0.03);
    border: 1px solid #f1f5f9;
    box-sizing: border-box;
}

.dakhl-account-details-header {
    margin-bottom: 28px;
    padding-bottom: 20px;
    border-bottom: 1px solid #f1f5f9;
}

.dakhl-account-details-title {
    font-size: 22px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 6px;
    letter-spacing: -0.02em;
}

.dakhl-account-details-subtitle {
    font-size: 13.5px;
    color: #64748b;
    margin: 0;
    line-height: 1.6;
}

/* Avatar Uploader Section */
.dakhl-avatar-uploader-card {
    background: #f8fafc;
    border: 1.5px dashed #cbd5e1;
    border-radius: 18px;
    padding: 22px 26px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 20px;
    margin-bottom: 32px;
    flex-wrap: wrap;
    transition: all 0.25s ease;
}

.dakhl-avatar-uploader-card:hover {
    border-color: #94a3b8;
    background: #f1f5f9;
}

.dakhl-avatar-profile-info {
    display: flex;
    align-items: center;
    gap: 20px;
}

.dakhl-avatar-preview-box {
    position: relative;
    width: 84px;
    height: 84px;
    min-width: 84px;
    border-radius: 50%;
    background: #ffffff;
    padding: 3px;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
    border: 2px solid #e2e8f0;
}

.dakhl-avatar-preview-box img {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
    display: block;
}

.dakhl-avatar-camera-badge {
    position: absolute;
    bottom: -2px;
    left: -2px;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    background: #ec4899;
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 2.5px solid #ffffff;
    box-shadow: 0 2px 8px rgba(236, 72, 153, 0.35);
    cursor: pointer;
    transition: transform 0.2s, background 0.2s;
    padding: 0;
}

.dakhl-avatar-camera-badge:hover {
    transform: scale(1.1);
    background: #db2777;
}

.dakhl-avatar-texts {
    display: flex;
    flex-direction: column;
}

.dakhl-avatar-title {
    font-size: 15px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 4px;
}

.dakhl-avatar-hint {
    font-size: 12px;
    color: #64748b;
    margin: 0;
}

.dakhl-avatar-status-msg {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 600;
    margin-top: 6px;
    padding: 4px 10px;
    border-radius: 8px;
    display: none;
}
.dakhl-avatar-status-msg.is-success {
    display: inline-flex;
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
}
.dakhl-avatar-status-msg.is-error {
    display: inline-flex;
    background: #fef2f2;
    color: #dc2626;
    border: 1px solid #fecaca;
}
.dakhl-avatar-status-msg.is-loading {
    display: inline-flex;
    background: #f0f9ff;
    color: #0284c7;
    border: 1px solid #bae6fd;
}

.dakhl-avatar-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.dakhl-btn-upload-avatar {
    background: #0f172a;
    color: #ffffff;
    padding: 10px 20px;
    border-radius: 12px;
    font-size: 13.5px;
    font-weight: 700;
    border: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
    font-family: inherit;
}
.dakhl-btn-upload-avatar:hover {
    background: #1e293b;
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(15, 23, 42, 0.15);
}

.dakhl-btn-delete-avatar {
    background: #ffffff;
    color: #ef4444;
    border: 1.5px solid #fee2e2;
    padding: 9px 18px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: all 0.2s ease;
    font-family: inherit;
}
.dakhl-btn-delete-avatar:hover {
    background: #fef2f2;
    border-color: #fca5a5;
    color: #dc2626;
}

/* Form Styles */
.dakhl-account-form .form-row {
    margin-bottom: 22px;
}
.dakhl-account-form label {
    display: block;
    font-size: 13.5px;
    font-weight: 700;
    color: #334155;
    margin-bottom: 8px;
}
.dakhl-account-form label .required {
    color: #ef4444;
    text-decoration: none;
    font-weight: 800;
    margin-right: 3px;
}
.dakhl-account-form .input-text {
    width: 100%;
    height: 50px;
    padding: 0 16px;
    background: #f8fafc;
    border: 1.5px solid #e2e8f0;
    border-radius: 14px;
    font-size: 14px;
    color: #0f172a;
    transition: all 0.2s ease;
    font-family: inherit;
    box-sizing: border-box;
}
.dakhl-account-form .input-text:focus {
    background: #ffffff;
    border-color: #ec4899;
    outline: none;
    box-shadow: 0 0 0 4px rgba(236, 72, 153, 0.12);
}
.dakhl-account-form .input-text:hover {
    border-color: #cbd5e1;
    background: #ffffff;
}

/* Grid Layout */
.dakhl-account-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
}

/* Password Section */
.dakhl-password-section {
    margin-top: 36px;
    padding: 28px 30px;
    background: #f8fafc;
    border-radius: 20px;
    border: 1px solid #f1f5f9;
}
.dakhl-password-header {
    margin-bottom: 22px;
}
.dakhl-password-title {
    font-size: 16px;
    font-weight: 800;
    color: #0f172a;
    margin: 0 0 6px;
    display: flex;
    align-items: center;
    gap: 8px;
}
.dakhl-password-subtitle {
    font-size: 12.5px;
    color: #64748b;
    margin: 0;
}
.dakhl-field-note {
    font-size: 12px;
    color: #94a3b8;
    margin-top: 6px;
    display: block;
    line-height: 1.5;
}

/* Password Input Wrapper with Eye Toggle */
.dakhl-password-input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}
.dakhl-password-input-wrap .input-text {
    padding-left: 44px;
}
.dakhl-toggle-pwd-btn {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    background: transparent;
    border: none;
    padding: 4px;
    cursor: pointer;
    color: #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    transition: color 0.2s, background 0.2s;
}
.dakhl-toggle-pwd-btn:hover {
    color: #0f172a;
    background: #f1f5f9;
}

/* Submit Button */
.dakhl-account-submit-wrap {
    margin-top: 32px;
    display: flex;
    justify-content: flex-end;
    align-items: center;
}
.dakhl-account-submit-wrap .button {
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
    color: #ffffff;
    border: none;
    padding: 14px 40px;
    border-radius: 14px;
    font-size: 15px;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.16);
    display: inline-flex;
    align-items: center;
    gap: 10px;
    font-family: inherit;
}
.dakhl-account-submit-wrap .button:hover {
    background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(15, 23, 42, 0.25);
}

@media (max-width: 768px) {
    .dakhl-account-grid-2 {
        grid-template-columns: 1fr;
        gap: 0;
    }
    .dakhl-account-details-wrapper {
        padding: 22px 20px;
        border-radius: 18px;
    }
    .dakhl-avatar-uploader-card {
        padding: 18px;
        flex-direction: column;
        align-items: flex-start;
    }
    .dakhl-avatar-actions {
        width: 100%;
        justify-content: flex-start;
    }
    .dakhl-password-section {
        padding: 20px 16px;
    }
}
</style>

<div class="dakhl-account-details-wrapper">
    <div class="dakhl-account-details-header">
        <h3 class="dakhl-account-details-title">اطلاعات حساب کاربری</h3>
        <p class="dakhl-account-details-subtitle">مشخصات فردی، تصویر نمایه و رمز عبور حساب خود را در این بخش مدیریت کنید.</p>
    </div>

    <!-- Avatar Uploader Section -->
    <div class="dakhl-avatar-uploader-card">
        <div class="dakhl-avatar-profile-info">
            <div class="dakhl-avatar-preview-box">
                <img id="dakhl-avatar-img" src="<?php echo esc_url( $current_avatar_url ); ?>" alt="<?php echo esc_attr( $user->display_name ); ?>">
                <button type="button" class="dakhl-avatar-camera-badge" id="dakhl-avatar-camera-btn" title="تغییر تصویر نمایه">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M23 19a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h4l2-3h6l2 3h4a2 2 0 0 1 2 2z"></path>
                        <circle cx="12" cy="13" r="4"></circle>
                    </svg>
                </button>
            </div>
            <div class="dakhl-avatar-texts">
                <h4 class="dakhl-avatar-title">تصویر نمایه حساب</h4>
                <p class="dakhl-avatar-hint">فرمت‌های مجاز: JPG، PNG یا WEBP (حداکثر ۳ مگابایت)</p>
                <span id="dakhl-avatar-status" class="dakhl-avatar-status-msg"></span>
            </div>
        </div>

        <div class="dakhl-avatar-actions">
            <input type="file" id="dakhl-avatar-file-input" accept="image/jpeg,image/png,image/webp" style="display:none;" />
            <input type="hidden" id="dakhl-avatar-nonce" value="<?php echo esc_attr( wp_create_nonce( 'dakhl_avatar_nonce' ) ); ?>" />
            
            <button type="button" class="dakhl-btn-upload-avatar" id="dakhl-upload-avatar-btn">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="17 8 12 3 7 8"></polyline>
                    <line x1="12" y1="3" x2="12" y2="15"></line>
                </svg>
                بارگذاری تصویر جدید
            </button>

            <button type="button" class="dakhl-btn-delete-avatar" id="dakhl-delete-avatar-btn" style="<?php echo $has_custom_avatar ? '' : 'display:none;'; ?>">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <polyline points="3 6 5 6 21 6"></polyline>
                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                </svg>
                حذف تصویر
            </button>
        </div>
    </div>

    <form class="woocommerce-EditAccountForm edit-account dakhl-account-form" action="" method="post" <?php do_action( 'woocommerce_edit_account_form_tag' ); ?> >
        
        <?php do_action( 'woocommerce_edit_account_form_start' ); ?>

        <div class="dakhl-account-grid-2">
            <p class="woocommerce-form-row form-row">
                <label for="account_first_name"><?php esc_html_e( 'First name', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
                <input type="text" class="woocommerce-Input input-text" name="account_first_name" id="account_first_name" autocomplete="given-name" value="<?php echo esc_attr( $user->first_name ); ?>" aria-required="true" />
            </p>
            <p class="woocommerce-form-row form-row">
                <label for="account_last_name"><?php esc_html_e( 'Last name', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
                <input type="text" class="woocommerce-Input input-text" name="account_last_name" id="account_last_name" autocomplete="family-name" value="<?php echo esc_attr( $user->last_name ); ?>" aria-required="true" />
            </p>
        </div>

        <div class="dakhl-account-grid-2">
            <p class="woocommerce-form-row form-row">
                <label for="account_display_name"><?php esc_html_e( 'Display name', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
                <input type="text" class="woocommerce-Input input-text" name="account_display_name" id="account_display_name" value="<?php echo esc_attr( $user->display_name ); ?>" aria-required="true" />
                <span class="dakhl-field-note"><?php esc_html_e( 'This will be how your name will be displayed in the account section and in reviews', 'woocommerce' ); ?></span>
            </p>
            <p class="woocommerce-form-row form-row">
                <label for="account_email"><?php esc_html_e( 'Email address', 'woocommerce' ); ?>&nbsp;<span class="required" aria-hidden="true">*</span></label>
                <input type="email" class="woocommerce-Input input-text" name="account_email" id="account_email" autocomplete="email" value="<?php echo esc_attr( $user->user_email ); ?>" aria-required="true" dir="ltr" style="text-align: left;" />
            </p>
        </div>

        <?php do_action( 'woocommerce_edit_account_form_fields' ); ?>

        <div class="dakhl-password-section">
            <div class="dakhl-password-header">
                <h4 class="dakhl-password-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                        <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                    </svg>
                    تغییر رمز عبور
                </h4>
                <p class="dakhl-password-subtitle">در صورتی که قصد تغییر رمز عبور را ندارید، این بخش را خالی بگذارید.</p>
            </div>
            
            <p class="woocommerce-form-row form-row">
                <label for="password_current">رمز عبور پیشین</label>
                <div class="dakhl-password-input-wrap">
                    <input type="password" class="woocommerce-Input input-text" name="password_current" id="password_current" autocomplete="current-password" dir="ltr" />
                    <button type="button" class="dakhl-toggle-pwd-btn" data-target="password_current" title="نمایش/پنهان‌سازی رمز عبور">
                        <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                        <svg class="eye-closed" style="display:none;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                    </button>
                </div>
            </p>
            
            <div class="dakhl-account-grid-2">
                <p class="woocommerce-form-row form-row">
                    <label for="password_1">رمز عبور جدید</label>
                    <div class="dakhl-password-input-wrap">
                        <input type="password" class="woocommerce-Input input-text" name="password_1" id="password_1" autocomplete="new-password" dir="ltr" />
                        <button type="button" class="dakhl-toggle-pwd-btn" data-target="password_1" title="نمایش/پنهان‌سازی رمز عبور">
                            <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <svg class="eye-closed" style="display:none;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                        </button>
                    </div>
                </p>
                <p class="woocommerce-form-row form-row">
                    <label for="password_2">تایید رمز عبور جدید</label>
                    <div class="dakhl-password-input-wrap">
                        <input type="password" class="woocommerce-Input input-text" name="password_2" id="password_2" autocomplete="new-password" dir="ltr" />
                        <button type="button" class="dakhl-toggle-pwd-btn" data-target="password_2" title="نمایش/پنهان‌سازی رمز عبور">
                            <svg class="eye-open" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                            <svg class="eye-closed" style="display:none;" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
                        </button>
                    </div>
                </p>
            </div>
        </div>

        <?php do_action( 'woocommerce_edit_account_form' ); ?>

        <div class="dakhl-account-submit-wrap">
            <?php wp_nonce_field( 'save_account_details', 'save-account-details-nonce' ); ?>
            <button type="submit" class="woocommerce-Button button" name="save_account_details" value="ذخیره تغییرات">
                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                    <polyline points="17 21 17 13 7 13 7 21"></polyline>
                    <polyline points="7 3 7 8 15 8"></polyline>
                </svg>
                ذخیره تغییرات
            </button>
            <input type="hidden" name="action" value="save_account_details" />
        </div>

        <?php do_action( 'woocommerce_edit_account_form_end' ); ?>
    </form>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('dakhl-avatar-file-input');
    const uploadBtn = document.getElementById('dakhl-upload-avatar-btn');
    const cameraBtn = document.getElementById('dakhl-avatar-camera-btn');
    const deleteBtn = document.getElementById('dakhl-delete-avatar-btn');
    const avatarImg = document.getElementById('dakhl-avatar-img');
    const statusMsg = document.getElementById('dakhl-avatar-status');
    const nonceEl = document.getElementById('dakhl-avatar-nonce');
    const nonce = nonceEl ? nonceEl.value : '';
    const ajaxUrl = '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>';

    function setStatus(text, type) {
        if (!statusMsg) return;
        statusMsg.className = 'dakhl-avatar-status-msg' + (type ? ' is-' + type : '');
        statusMsg.textContent = text;
        statusMsg.style.display = text ? 'inline-flex' : 'none';
    }

    if (uploadBtn && fileInput) {
        uploadBtn.addEventListener('click', function() {
            fileInput.click();
        });
    }

    if (cameraBtn && fileInput) {
        cameraBtn.addEventListener('click', function() {
            fileInput.click();
        });
    }

    if (fileInput) {
        fileInput.addEventListener('change', function() {
            if (!this.files || !this.files[0]) return;
            const file = this.files[0];

            if (file.size > 3 * 1024 * 1024) {
                setStatus('حجم فایل انتخابی بیش از ۳ مگابایت است.', 'error');
                this.value = '';
                return;
            }

            const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!validTypes.includes(file.type)) {
                setStatus('فرمت فایل نامعتبر است. لطفاً فایل JPG، PNG یا WEBP انتخاب کنید.', 'error');
                this.value = '';
                return;
            }

            // Local preview
            const reader = new FileReader();
            reader.onload = function(e) {
                if (avatarImg) avatarImg.src = e.target.result;
            };
            reader.readAsDataURL(file);

            // Upload via AJAX
            setStatus('در حال بارگذاری تصویر...', 'loading');
            if (uploadBtn) uploadBtn.disabled = true;

            const formData = new FormData();
            formData.append('action', 'dakhl_upload_avatar');
            formData.append('nonce', nonce);
            formData.append('avatar', file);

            fetch(ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                if (uploadBtn) uploadBtn.disabled = false;
                if (data.success && data.data) {
                    if (avatarImg && data.data.avatar_url) {
                        avatarImg.src = data.data.avatar_url;
                    }
                    setStatus(data.data.message || 'تصویر نمایه با موفقیت ثبت شد.', 'success');
                    if (deleteBtn) deleteBtn.style.display = 'inline-flex';

                    // Update any existing avatar images in dashboard or header
                    document.querySelectorAll('.user-avatar img, .dakhl-user-avatar img').forEach(function(el) {
                        el.src = data.data.avatar_url;
                    });
                } else {
                    const err = (data.data && data.data.message) ? data.data.message : 'خطا در بارگذاری تصویر.';
                    setStatus(err, 'error');
                }
            })
            .catch(function() {
                if (uploadBtn) uploadBtn.disabled = false;
                setStatus('خطا در ارتباط با سرور. لطفاً دوباره تلاش کنید.', 'error');
            });
        });
    }

    if (deleteBtn) {
        deleteBtn.addEventListener('click', function() {
            if (!confirm('آیا از حذف تصویر نمایه خود مطمئن هستید؟')) return;

            setStatus('در حال حذف تصویر...', 'loading');
            deleteBtn.disabled = true;

            const formData = new FormData();
            formData.append('action', 'dakhl_delete_avatar');
            formData.append('nonce', nonce);

            fetch(ajaxUrl, {
                method: 'POST',
                body: formData
            })
            .then(function(res) { return res.json(); })
            .then(function(data) {
                deleteBtn.disabled = false;
                if (data.success && data.data) {
                    if (avatarImg && data.data.avatar_url) {
                        avatarImg.src = data.data.avatar_url;
                    }
                    setStatus(data.data.message || 'تصویر نمایه با موفقیت حذف شد.', 'success');
                    deleteBtn.style.display = 'none';
                    if (fileInput) fileInput.value = '';

                    document.querySelectorAll('.user-avatar img, .dakhl-user-avatar img').forEach(function(el) {
                        el.src = data.data.avatar_url;
                    });
                } else {
                    const err = (data.data && data.data.message) ? data.data.message : 'خطا در حذف تصویر.';
                    setStatus(err, 'error');
                }
            })
            .catch(function() {
                deleteBtn.disabled = false;
                setStatus('خطا در ارتباط با سرور.', 'error');
            });
        });
    }

    // Toggle password visibility
    document.querySelectorAll('.dakhl-toggle-pwd-btn').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const targetId = this.getAttribute('data-target');
            const input = document.getElementById(targetId);
            if (!input) return;

            const eyeOpen = this.querySelector('.eye-open');
            const eyeClosed = this.querySelector('.eye-closed');

            if (input.type === 'password') {
                input.type = 'text';
                if (eyeOpen) eyeOpen.style.display = 'none';
                if (eyeClosed) eyeClosed.style.display = 'block';
            } else {
                input.type = 'password';
                if (eyeOpen) eyeOpen.style.display = 'block';
                if (eyeClosed) eyeClosed.style.display = 'none';
            }
        });
    });
});
</script>

<?php do_action( 'woocommerce_after_edit_account_form' ); ?>
