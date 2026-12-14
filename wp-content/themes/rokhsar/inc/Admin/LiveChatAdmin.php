<?php
namespace Dakhl\Admin;

use Dakhl\Core\Helper;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Renders the Modern Backend Admin Interface for Live Chat
 */
class LiveChatAdmin {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_admin_menu']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function add_admin_menu() {
        add_submenu_page(
            'dakhl-settings',
            __('پشتیبانی آنلاین', 'dakhl'),
            __('پشتیبانی آنلاین', 'dakhl'),
            'manage_options',
            'dakhl-chat',
            [$this, 'render_admin_page']
        );
    }

    public function enqueue_assets($hook) {
        if (strpos($hook, 'dakhl-chat') === false) return;

        // Clean out notices for chat page
        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');

        wp_enqueue_script(
            'dakhl-admin-chat',
            get_template_directory_uri() . '/assets/js/admin-chat.js',
            ['jquery'],
            time(),
            true
        );

        wp_localize_script('dakhl-admin-chat', 'dakhl_chat_admin', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('dakhl_chat_admin_nonce')
        ]);
    }

    public function render_admin_page() {
        if (!current_user_can('manage_options')) return;
        ?>
        <div class="wrap dakhl-admin-wrapper dakhl-chat-page-wrap" style="margin: 20px 20px 0 0; max-width: 1400px;">
            <h2 style="display:none;"></h2>

            <!-- Top Header Control Bar -->
            <div style="margin-bottom: 20px; display: flex; flex-direction: row; justify-content: space-between; align-items: center; padding: 18px 26px; background: rgba(255,255,255,0.85); backdrop-filter: blur(24px); -webkit-backdrop-filter: blur(24px); border: 1px solid rgba(226,232,240,0.9); border-radius: 24px; box-shadow: 0 10px 30px rgba(15,23,42,0.03);">
                <div style="display: flex; align-items: center; gap: 16px;">
                    <div style="width: 48px; height: 48px; background: linear-gradient(135deg, #0ea5e9, #38bdf8); border-radius: 16px; display: flex; justify-content: center; align-items: center; color: #ffffff; box-shadow: 0 8px 20px rgba(14,165,233,0.25);">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                    </div>
                    <div>
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <h2 style="margin: 0; font-size: 19px; font-weight: 900; color: #0f172a; letter-spacing: -0.4px;">مرکز پشتیبانی و گفتگوی آنلاین</h2>
                            <span id="dakhl-chat-total-badge" style="background: rgba(14,165,233,0.1); color: #0284c7; border: 1px solid rgba(14,165,233,0.2); font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 100px;">در حال همگام‌سازی...</span>
                        </div>
                        <p style="margin: 2px 0 0 0; font-size: 12.5px; color: #64748b;">پاسخگویی به پیام‌های زنده مشتریان و کاربران فروشگاه</p>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 10px;">
                    <button type="button" id="dakhl-chat-clear-all-btn" style="background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; padding: 8px 14px; border-radius: 12px; font-size: 12.5px; font-weight: 700; cursor: pointer; display: flex; align-items: center; gap: 6px; transition: all 0.2s;">
                        <span>🗑️</span>
                        <span>پاکسازی کل تاریخچه</span>
                    </button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-settings')); ?>" style="text-decoration: none; background: #ffffff; color: #334155; border: 1px solid #cbd5e1; padding: 8px 16px; border-radius: 12px; font-size: 12.5px; font-weight: 700; display: flex; align-items: center; gap: 6px; box-shadow: 0 2px 6px rgba(0,0,0,0.02); transition: all 0.2s;">
                        <span>بازگشت به تنظیمات رخسار</span>
                        <span>←</span>
                    </a>
                </div>
            </div>

            <!-- Modern 2-Column Chat Container -->
            <div class="dakhl-chat-admin-container">
                
                <!-- Sessions Sidebar -->
                <div class="dakhl-chat-sidebar">
                    <div class="dakhl-chat-sidebar-header">
                        <div style="display: flex; align-items: center; justify-content: space-between; width: 100%; margin-bottom: 12px;">
                            <h3 style="margin: 0; font-size: 15px; font-weight: 800; color: #0f172a;">گفتگوهای اخیر</h3>
                            <button id="dakhl-chat-refresh" class="dakhl-chat-icon-btn" title="تازه‌سازی لیست">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                            </button>
                        </div>
                        <!-- Search Sessions -->
                        <div class="dakhl-chat-search-wrap">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2.5"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="text" id="dakhl-chat-search-input" placeholder="جستجو بین گفتگوها...">
                        </div>
                    </div>

                    <div class="dakhl-chat-sessions-list" id="dakhl-chat-sessions-list">
                        <div class="dakhl-chat-loading">
                            <div class="dakhl-chat-spinner"></div>
                            <span>در حال دریافت گفتگوها...</span>
                        </div>
                    </div>
                </div>

                <!-- Chat Messages Area -->
                <div class="dakhl-chat-main">
                    
                    <!-- Chat Header -->
                    <div class="dakhl-chat-main-header" id="dakhl-chat-main-header" style="display: none;">
                        <div style="display: flex; align-items: center; gap: 14px;">
                            <div id="dakhl-chat-active-avatar" class="dakhl-user-avatar">د</div>
                            <div>
                                <h3 id="dakhl-chat-active-name" style="margin: 0; font-size: 16px; font-weight: 800; color: #0f172a;">کاربر</h3>
                                <div style="display: flex; align-items: center; gap: 6px; margin-top: 3px;">
                                    <span class="dakhl-status-dot"></span>
                                    <span style="font-size: 12px; color: #10b981; font-weight: 700;">کاربر آنلاین</span>
                                </div>
                            </div>
                        </div>

                        <!-- Dedicated User Contact Phone Section -->
                        <div class="dakhl-user-phone-box" id="dakhl-chat-active-phone-box" style="display: none;">
                            <div class="dakhl-phone-pill">
                                <span class="dakhl-phone-icon">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                                </span>
                                <span style="font-size: 12px; color: #64748b; font-weight: 700;">شماره تماس:</span>
                                <a href="#" id="dakhl-chat-active-phone" class="dakhl-phone-link" target="_blank" dir="ltr" title="تماس مستقیم">-</a>
                                <button type="button" id="dakhl-copy-phone-btn" class="dakhl-copy-btn" title="کپی شماره">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                                    <span class="dakhl-copy-text">کپی</span>
                                </button>
                            </div>
                        </div>

                        <!-- Actions -->
                        <div style="display: flex; align-items: center; gap: 8px;">
                            <button type="button" id="dakhl-btn-delete-active-chat" class="dakhl-chat-btn-delete" title="حذف این گفتگو">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                <span>حذف گفتگو</span>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Messages List -->
                    <div class="dakhl-chat-messages-area" id="dakhl-chat-admin-messages">
                        <div class="dakhl-chat-empty-state">
                            <div style="width: 80px; height: 80px; background: rgba(14,165,233,0.08); border-radius: 28px; display: flex; align-items: center; justify-content: center; color: #0ea5e9; margin-bottom: 16px;">
                                <svg width="40" height="40" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                            </div>
                            <h4 style="margin: 0 0 6px 0; font-size: 17px; font-weight: 800; color: #334155;">هیچ گفتگویی انتخاب نشده است</h4>
                            <p style="margin: 0; font-size: 13px; color: #94a3b8; max-width: 320px; line-height: 1.6;">برای مشاهده تاریخچه پیام‌ها و پاسخگویی آنلاین، یک کاربر را از ستون سمت راست انتخاب نمایید.</p>
                        </div>
                    </div>

                    <!-- Input Form & Voice Bar -->
                    <div class="dakhl-chat-input-area" id="dakhl-chat-input-area" style="display: none;">
                        <form id="dakhl-admin-chat-form">
                            <input type="hidden" id="dakhl-active-session-id" value="">
                            <button type="button" id="dakhl-admin-mic-btn" class="dakhl-chat-icon-btn" title="ضبط و ارسال پیام صوتی (ویس)" style="width: 44px; height: 44px; border-radius: 50%;">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 1a3 3 0 0 0-3 3v8a3 3 0 0 0 6 0V4a3 3 0 0 0-3-3z"></path><path d="M19 10v2a7 7 0 0 1-14 0v-2"></path><line x1="12" y1="19" x2="12" y2="23"></line><line x1="8" y1="23" x2="16" y2="23"></line></svg>
                            </button>
                            <input type="text" id="dakhl-admin-chat-input" placeholder="پاسخ خود را بنویسید... (Enter برای ارسال سریع)" autocomplete="off">
                            <button type="submit" id="dakhl-admin-chat-submit-btn" class="dakhl-chat-send-btn" title="ارسال پیام">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                                <span>ارسال</span>
                            </button>
                        </form>

                        <!-- Admin Voice Recording Bar -->
                        <div id="dakhl-admin-voice-bar" class="dakhl-chat-voice-bar" style="display: none; margin-top: 0;">
                            <button type="button" id="dakhl-admin-voice-cancel" class="dakhl-voice-btn-cancel" title="لغو ضبط">
                                <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                            </button>
                            <div class="dakhl-voice-recording-info">
                                <span class="dakhl-voice-pulse"></span>
                                <span id="dakhl-admin-voice-timer" class="dakhl-voice-timer">00:00</span>
                                <div class="dakhl-voice-waveform">
                                    <span></span><span></span><span></span><span></span><span></span>
                                </div>
                            </div>
                            <button type="button" id="dakhl-admin-voice-send" class="dakhl-voice-btn-send" title="ارسال ویس">
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                            </button>
                        </div>
                    </div>

                </div>

            </div>
        </div>
        
        <style>
            /* Hide ALL WordPress Notice Warnings on Chat Page */
            .dakhl-chat-page-wrap .notice,
            .dakhl-chat-page-wrap .error,
            .dakhl-chat-page-wrap .updated,
            .wrap > .notice,
            .wrap > .error,
            .wrap > .updated,
            #wpbody-content > .notice,
            #wpbody-content > .error,
            #wpbody-content > .updated {
                display: none !important;
            }

            .dakhl-chat-admin-container {
                display: flex;
                height: calc(100vh - 170px);
                min-height: 560px;
                background: #ffffff;
                border-radius: 28px;
                box-shadow: 0 15px 40px rgba(15,23,42,0.04);
                overflow: hidden;
                border: 1px solid #e2e8f0;
            }

            /* Sidebar */
            .dakhl-chat-sidebar {
                width: 350px;
                border-left: 1px solid #f1f5f9;
                display: flex;
                flex-direction: column;
                background: #fafbfc;
            }
            .dakhl-chat-sidebar-header {
                padding: 18px 20px;
                border-bottom: 1px solid #f1f5f9;
                background: #ffffff;
            }
            .dakhl-chat-search-wrap {
                display: flex;
                align-items: center;
                gap: 8px;
                background: #f1f5f9;
                padding: 8px 14px;
                border-radius: 12px;
                border: 1px solid transparent;
                transition: all 0.2s ease;
            }
            .dakhl-chat-search-wrap:focus-within {
                background: #ffffff;
                border-color: #0ea5e9;
                box-shadow: 0 0 0 3px rgba(14,165,233,0.12);
            }
            .dakhl-chat-search-wrap input {
                border: none;
                background: transparent;
                outline: none;
                font-size: 13px;
                width: 100%;
                color: #0f172a;
            }

            .dakhl-chat-sessions-list {
                flex-grow: 1;
                overflow-y: auto;
            }
            .dakhl-chat-session-item {
                padding: 14px 18px;
                border-bottom: 1px solid rgba(241,245,249,0.8);
                cursor: pointer;
                transition: all 0.2s ease;
                display: flex;
                align-items: center;
                gap: 12px;
            }
            .dakhl-chat-session-item:hover {
                background: #f1f5f9;
            }
            .dakhl-chat-session-item.active {
                background: #e0f2fe;
                border-right: 4px solid #0ea5e9;
            }
            .dakhl-user-avatar {
                width: 42px;
                height: 42px;
                border-radius: 14px;
                background: linear-gradient(135deg, #0ea5e9, #38bdf8);
                color: #ffffff;
                font-size: 16px;
                font-weight: 800;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                box-shadow: 0 4px 10px rgba(14,165,233,0.2);
            }
            .dakhl-chat-session-info {
                flex: 1;
                min-width: 0;
            }
            .dakhl-chat-session-top {
                display: flex;
                justify-content: space-between;
                align-items: center;
                margin-bottom: 4px;
            }
            .dakhl-chat-session-name {
                font-weight: 800;
                color: #0f172a;
                font-size: 13.5px;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .dakhl-chat-session-time {
                font-size: 11px;
                color: #94a3b8;
                font-weight: 600;
            }
            .dakhl-chat-session-preview {
                font-size: 12px;
                color: #64748b;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                margin: 0;
            }
            .dakhl-chat-unread-badge {
                background: #ef4444;
                color: #ffffff;
                padding: 1px 7px;
                border-radius: 100px;
                font-size: 10.5px;
                font-weight: 800;
                box-shadow: 0 2px 6px rgba(239,68,68,0.3);
            }

            /* Main Chat */
            .dakhl-chat-main {
                flex-grow: 1;
                display: flex;
                flex-direction: column;
                background: #ffffff;
            }
            .dakhl-chat-main-header {
                padding: 16px 24px;
                border-bottom: 1px solid #f1f5f9;
                display: flex;
                justify-content: space-between;
                align-items: center;
                background: #ffffff;
            }
            .dakhl-status-dot {
                width: 8px;
                height: 8px;
                background: #10b981;
                border-radius: 50%;
                box-shadow: 0 0 0 3px rgba(16,185,129,0.2);
            }
            
            .dakhl-chat-messages-area {
                flex-grow: 1;
                padding: 24px;
                overflow-y: auto;
                background: #f8fafc;
                display: flex;
                flex-direction: column;
                gap: 12px;
            }
            .dakhl-chat-empty-state {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                height: 100%;
                text-align: center;
            }
            
            /* Message Bubbles */
            .dakhl-chat-message {
                display: flex;
                flex-direction: column;
                max-width: 65%;
                animation: popInMsg 0.25s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            }
            @keyframes popInMsg {
                0% { opacity: 0; transform: translateY(8px); }
                100% { opacity: 1; transform: translateY(0); }
            }
            .dakhl-msg-admin {
                align-self: flex-start;
            }
            .dakhl-msg-user {
                align-self: flex-end;
            }
            
            .dakhl-msg-content {
                padding: 12px 18px;
                font-size: 13.5px;
                line-height: 1.6;
                position: relative;
                word-break: break-word;
            }
            .dakhl-msg-admin .dakhl-msg-content {
                background: linear-gradient(135deg, #0ea5e9, #0284c7);
                color: #ffffff;
                border-radius: 22px !important;
                box-shadow: 0 4px 14px rgba(14,165,233,0.25);
            }
            .dakhl-msg-user .dakhl-msg-content {
                background: #ffffff;
                color: #0f172a;
                border: 1px solid #e2e8f0;
                border-radius: 22px !important;
                box-shadow: 0 4px 12px rgba(15,23,42,0.03);
            }
            .dakhl-msg-voice .dakhl-msg-content,
            .dakhl-msg-content:has(.dakhl-voice-player) {
                border-radius: 30px !important;
                padding: 6px 16px !important;
            }

            .dakhl-msg-time {
                font-size: 10.5px;
                margin-top: 4px;
                font-weight: 600;
                display: flex;
                align-items: center;
                gap: 4px;
            }
            .dakhl-msg-admin .dakhl-msg-time {
                color: rgba(255,255,255,0.75);
                justify-content: flex-end;
            }
            .dakhl-msg-user .dakhl-msg-time {
                color: #94a3b8;
                justify-content: flex-end;
            }
            
            /* Input Area */
            .dakhl-chat-input-area {
                padding: 16px 20px;
                border-top: 1px solid #f1f5f9;
                background: #ffffff;
            }
            #dakhl-admin-chat-form {
                display: flex;
                gap: 12px;
                align-items: center;
            }
            #dakhl-admin-chat-input {
                flex-grow: 1;
                border: 1px solid #cbd5e1;
                border-radius: 100px;
                padding: 12px 20px;
                font-size: 13.5px;
                outline: none;
                transition: all 0.2s ease;
                background: #f8fafc;
            }
            #dakhl-admin-chat-input:focus {
                background: #ffffff;
                border-color: #0ea5e9;
                box-shadow: 0 0 0 3px rgba(14,165,233,0.12);
            }
            
            .dakhl-chat-send-btn {
                background: linear-gradient(135deg, #0ea5e9, #0284c7);
                color: #ffffff;
                border: none;
                padding: 12px 22px;
                border-radius: 100px;
                font-weight: 800;
                font-size: 13px;
                display: flex;
                align-items: center;
                gap: 8px;
                cursor: pointer;
                box-shadow: 0 4px 14px rgba(14,165,233,0.3);
                transition: all 0.2s ease;
            }
            .dakhl-chat-send-btn:hover {
                transform: translateY(-2px);
                box-shadow: 0 6px 18px rgba(14,165,233,0.4);
            }

            .dakhl-chat-icon-btn {
                width: 32px;
                height: 32px;
                border-radius: 10px;
                border: 1px solid #e2e8f0;
                background: #ffffff;
                color: #64748b;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: all 0.2s;
            }
            .dakhl-chat-icon-btn:hover {
                background: #f1f5f9;
                color: #0ea5e9;
                border-color: #cbd5e1;
            }

            .dakhl-chat-btn-delete {
                background: #fef2f2;
                color: #dc2626;
                border: 1px solid #fecaca;
                padding: 6px 12px;
                border-radius: 10px;
                font-size: 12px;
                font-weight: 700;
                cursor: pointer;
                display: flex;
                align-items: center;
                gap: 5px;
                transition: all 0.2s;
            }
            .dakhl-chat-btn-delete:hover {
                background: #fee2e2;
            }

            /* Dedicated User Phone Pill in Header */
            .dakhl-user-phone-box {
                display: flex;
                align-items: center;
            }
            .dakhl-phone-pill {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                padding: 6px 14px;
                border-radius: 100px;
                box-shadow: 0 2px 6px rgba(15,23,42,0.02);
            }
            .dakhl-phone-icon {
                color: #0ea5e9;
                display: flex;
                align-items: center;
            }
            .dakhl-phone-link {
                color: #0ea5e9;
                font-weight: 800;
                font-size: 13.5px;
                text-decoration: none;
                transition: color 0.2s;
            }
            .dakhl-phone-link:hover {
                color: #0284c7;
                text-decoration: underline;
            }
            .dakhl-copy-btn {
                background: #ffffff;
                border: 1px solid #cbd5e1;
                border-radius: 6px;
                padding: 3px 8px;
                font-size: 11px;
                font-weight: 700;
                color: #475569;
                cursor: pointer;
                display: inline-flex;
                align-items: center;
                gap: 4px;
                transition: all 0.2s;
            }
            .dakhl-copy-btn:hover {
                background: #f1f5f9;
                color: #0ea5e9;
                border-color: #0ea5e9;
            }

            .dakhl-chat-session-phone {
                display: inline-flex;
                align-items: center;
                gap: 3px;
                font-size: 11px;
                color: #64748b;
                font-weight: 600;
                direction: ltr;
                background: rgba(14,165,233,0.08);
                color: #0284c7;
                padding: 1px 6px;
                border-radius: 6px;
                margin-top: 2px;
            }

            /* Admin Voice Message Player */
            .dakhl-voice-player {
                display: flex;
                align-items: center;
                gap: 10px;
                min-width: 220px;
                padding: 4px 0;
            }
            .dakhl-voice-play-btn {
                width: 36px;
                height: 36px;
                border-radius: 50%;
                border: none;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                flex-shrink: 0;
                transition: transform 0.2s, background 0.2s;
            }
            .dakhl-msg-admin .dakhl-voice-play-btn {
                background: rgba(255,255,255,0.25);
                color: #ffffff;
            }
            .dakhl-msg-admin .dakhl-voice-play-btn:hover {
                background: rgba(255,255,255,0.4);
                transform: scale(1.06);
            }
            .dakhl-msg-user .dakhl-voice-play-btn {
                background: #0ea5e9;
                color: #ffffff;
            }
            .dakhl-msg-user .dakhl-voice-play-btn:hover {
                transform: scale(1.06);
            }
            .dakhl-voice-progress-wrap {
                flex-grow: 1;
                display: flex;
                flex-direction: column;
                gap: 4px;
            }
            .dakhl-voice-slider {
                width: 100%;
                height: 6px;
                -webkit-appearance: none;
                appearance: none;
                border-radius: 3px;
                outline: none;
                cursor: pointer;
            }
            .dakhl-msg-admin .dakhl-voice-slider {
                background: rgba(255,255,255,0.3);
            }
            .dakhl-msg-admin .dakhl-voice-slider::-webkit-slider-thumb {
                -webkit-appearance: none;
                width: 12px;
                height: 12px;
                border-radius: 50%;
                background: #ffffff;
                cursor: pointer;
            }
            .dakhl-msg-user .dakhl-voice-slider {
                background: rgba(15,23,42,0.12);
            }
            .dakhl-msg-user .dakhl-voice-slider::-webkit-slider-thumb {
                -webkit-appearance: none;
                width: 12px;
                height: 12px;
                border-radius: 50%;
                background: #0ea5e9;
                cursor: pointer;
            }
            .dakhl-voice-time-label {
                font-size: 11px;
                font-weight: 700;
                direction: ltr;
                display: flex;
                justify-content: space-between;
            }
            .dakhl-msg-admin .dakhl-voice-time-label {
                color: rgba(255,255,255,0.9);
            }
            .dakhl-msg-user .dakhl-voice-time-label {
                color: #64748b;
            }

            /* Admin Voice Recording Bar */
            .dakhl-chat-voice-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                width: 100%;
                background: #fef2f2;
                border: 1.5px solid #fecaca;
                border-radius: 100px;
                padding: 4px 6px 4px 8px;
                box-sizing: border-box;
                box-shadow: 0 4px 12px rgba(239, 68, 68, 0.08);
            }
            .dakhl-voice-btn-cancel {
                background: #fee2e2;
                color: #ef4444;
                border: none;
                width: 34px;
                height: 34px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: all 0.2s ease;
                flex-shrink: 0;
            }
            .dakhl-voice-btn-cancel:hover {
                background: #fecaca;
                transform: scale(1.08);
            }
            .dakhl-voice-recording-info {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            .dakhl-voice-pulse {
                width: 10px;
                height: 10px;
                background: #ef4444;
                border-radius: 50%;
                animation: dakhl-voice-pulsing 1.4s infinite;
            }
            @keyframes dakhl-voice-pulsing {
                0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7); }
                70% { transform: scale(1); box-shadow: 0 0 0 8px rgba(239, 68, 68, 0); }
                100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(239, 68, 68, 0); }
            }
            .dakhl-voice-timer {
                font-size: 13px;
                font-weight: 800;
                color: #b91c1c;
                direction: ltr;
            }
            .dakhl-voice-waveform {
                display: flex;
                align-items: center;
                gap: 3px;
                height: 16px;
            }
            .dakhl-voice-waveform span {
                width: 3px;
                background: #ef4444;
                border-radius: 2px;
                animation: waveBar 0.8s ease-in-out infinite alternate;
            }
            .dakhl-voice-waveform span:nth-child(1) { height: 6px; animation-delay: 0.1s; }
            .dakhl-voice-waveform span:nth-child(2) { height: 14px; animation-delay: 0.2s; }
            .dakhl-voice-waveform span:nth-child(3) { height: 16px; animation-delay: 0.3s; }
            .dakhl-voice-waveform span:nth-child(4) { height: 10px; animation-delay: 0.4s; }
            .dakhl-voice-waveform span:nth-child(5) { height: 6px; animation-delay: 0.5s; }
            @keyframes waveBar {
                0% { transform: scaleY(0.4); }
                100% { transform: scaleY(1); }
            }
            .dakhl-voice-btn-send {
                background: linear-gradient(135deg, #10b981, #059669);
                color: #ffffff;
                border: none;
                width: 34px;
                height: 34px;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                box-shadow: 0 4px 10px rgba(16, 185, 129, 0.3);
                transition: all 0.2s ease;
                flex-shrink: 0;
            }
            .dakhl-voice-btn-send:hover {
                transform: scale(1.08);
            }
        </style>
        <?php
    }
}

