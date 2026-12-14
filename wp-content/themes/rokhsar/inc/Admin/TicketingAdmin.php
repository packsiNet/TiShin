<?php
namespace Dakhl\Admin;

use Dakhl\Core\Helper;
use Dakhl\Core\Ticketing;
use Dakhl\Core\TicketingDB;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Modern 2-Column WP Admin Ticketing Center
 */
class TicketingAdmin {

    public function __construct() {
        add_action('admin_menu', [$this, 'add_admin_menu'], 15);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
    }

    public function add_admin_menu() {
        global $wpdb;
        $table = TicketingDB::get_table('tickets');
        $unread_count = 0;
        
        // Count tickets awaiting admin action
        if ($wpdb->get_var("SHOW TABLES LIKE '$table'") === $table) {
            $unread_count = intval($wpdb->get_var("
                SELECT COUNT(id) FROM $table 
                WHERE status IN ('open', 'customer_reply', 'waiting_admin')
            "));
        }

        $badge_html = $unread_count > 0 ? sprintf(' <span class="awaiting-mod count-%d" style="background:#ef4444; color:#fff; border-radius:10px; padding:1px 7px; font-size:10px; font-weight:800; margin-right:4px;">%d</span>', $unread_count, $unread_count) : '';

        add_submenu_page(
            'dakhl-settings',
            __('مرکز تیکت‌های پشتیبانی', 'dakhl'),
            __('تیکت‌های پشتیبانی', 'dakhl') . $badge_html,
            'manage_options',
            'dakhl-tickets',
            [$this, 'render_admin_page']
        );
    }

    public function enqueue_assets($hook) {
        if (strpos($hook, 'dakhl-tickets') === false) {
            return;
        }

        remove_all_actions('admin_notices');
        remove_all_actions('all_admin_notices');

        wp_enqueue_style(
            'dakhl-admin-ticketing',
            get_template_directory_uri() . '/assets/css/ticketing.css',
            [],
            time()
        );

        wp_enqueue_script(
            'dakhl-admin-ticketing',
            get_template_directory_uri() . '/assets/js/admin-ticketing.js',
            ['jquery'],
            time(),
            true
        );

        $initial_ticket_id = isset($_GET['ticket_id']) ? max(0, intval($_GET['ticket_id'])) : 0;

        // Canned responses
        $canned = Helper::get_option('ticketing_canned_responses', '');
        $canned_list = [];
        if (!empty($canned)) {
            $lines = explode("\n", str_replace("\r", "", $canned));
            foreach ($lines as $line) {
                $line = trim($line);
                if (empty($line)) continue;
                if (strpos($line, ':') !== false) {
                    list($title, $text) = explode(':', $line, 2);
                    $canned_list[] = ['title' => trim($title), 'text' => trim($text)];
                } else {
                    $canned_list[] = ['title' => wp_trim_words($line, 4), 'text' => $line];
                }
            }
        }

        if (empty($canned_list)) {
            $canned_list = [
                ['title' => 'سلام و درود', 'text' => "سلام و احترام،\nدرخواست شما با موفقیت بررسی گردید."],
                ['title' => 'ارجاع به بخش فنی', 'text' => "سلام و درود،\nموضوع به کارشناس فنی ارجاع داده شد و پس از بررسی، نتیجه خدمت شما اعلام خواهد شد."],
                ['title' => 'درخواست اطلاعات تکمیلی', 'text' => "سلام و درود،\nجهت بررسی دقیق‌تر موضوع، لطفاً تصویر خطا یا اطلاعات تکمیلی بیشتری ارسال فرمایید."],
                ['title' => 'حل مشکل و بستن', 'text' => "سلام و احترام،\nمشکل مطرح‌شده برطرف گردید. در صورت وجود هرگونه سوال دیگر، در خدمت شما هستیم."]
            ];
        }

        wp_localize_script('dakhl-admin-ticketing', 'dakhl_admin_tk', [
            'ajax_url'          => admin_url('admin-ajax.php'),
            'nonce'             => wp_create_nonce('dakhl_admin_ticket_nonce'),
            'initial_ticket_id' => (int) $initial_ticket_id,
            'canned_responses'  => $canned_list,
            'departments'       => Ticketing::get_departments(),
            'priorities'        => Ticketing::get_priorities(),
            'statuses'          => Ticketing::get_statuses()
        ]);
    }

    public function render_admin_page() {
        if (!current_user_can('manage_options')) {
            return;
        }

        $departments = Ticketing::get_departments();
        $priorities  = Ticketing::get_priorities();
        $statuses    = Ticketing::get_statuses();
        ?>
        <div class="wrap dakhl-admin-wrapper dakhl-tk-admin-wrap" style="margin: 20px 20px 0 0; max-width: 1440px;">
            <h2 style="display:none;"></h2>

            <!-- Top Header Control Bar -->
            <div class="dakhl-tk-admin-header">
                <div class="header-right">
                    <div class="icon-blob">
                        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M2 9a3 3 0 0 1 3-3h14a3 3 0 0 1 3 3v6a3 3 0 0 1-3 3H5a3 3 0 0 1-3-3V9z"/><path d="M12 12h.01"/><path d="M8 12h.01"/><path d="M16 12h.01"/></svg>
                    </div>
                    <div>
                        <div class="title-row">
                            <h2>مرکز مدیریت و پاسخگویی به تیکت‌ها</h2>
                            <span id="dakhl-tk-total-counter" class="counter-badge">در حال همگام‌سازی...</span>
                        </div>
                        <p class="subtitle">میز کار مدرن پشتیبانی، پاسخگویی و مدیریت درخواست‌های مشتریان فروشگاه</p>
                    </div>
                </div>

                <div class="header-actions">
                    <button type="button" id="dakhl-tk-refresh-btn" class="btn-refresh" title="تازه‌سازی لیست">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21.5 2v6h-6M21.34 15.57a10 10 0 1 1-.57-8.38l5.67-5.67"/></svg>
                        <span>تازه‌سازی</span>
                    </button>
                    <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-settings')); ?>" class="btn-back">
                        <span>تنظیمات ظاهر تیکتینگ</span>
                        <span>←</span>
                    </a>
                </div>
            </div>

            <!-- Modern 2-Column Main Desk -->
            <div class="dakhl-tk-admin-desk">
                
                <!-- Right Column: Tickets List & Filters -->
                <div class="dakhl-tk-admin-list-col">
                    
                    <!-- Search & Quick Status Tabs -->
                    <div class="list-search-wrap">
                        <div class="search-box">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            <input type="text" id="dakhl-tk-search-input" placeholder="جستجوی شماره تیکت، کاربر، موضوع...">
                        </div>

                        <!-- Status Filter Tabs -->
                        <div class="status-tabs-row" id="dakhl-tk-status-tabs">
                            <button type="button" class="tab-btn active" data-status="">همه <span class="badge" id="stat-all">۰</span></button>
                            <button type="button" class="tab-btn" data-status="awaiting">نیازمند پاسخ <span class="badge highlight" id="stat-awaiting">۰</span></button>
                            <button type="button" class="tab-btn" data-status="answered">پاسخ داده <span class="badge" id="stat-answered">۰</span></button>
                            <button type="button" class="tab-btn" data-status="closed">بسته <span class="badge" id="stat-closed">۰</span></button>
                        </div>

                        <!-- Department & Priority Dropdowns -->
                        <div class="secondary-filters-row">
                            <select id="dakhl-tk-dep-filter">
                                <option value="">همه دپارتمان‌ها</option>
                                <?php foreach ($departments as $k => $v) : ?>
                                    <option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($v); ?></option>
                                <?php endforeach; ?>
                            </select>

                            <select id="dakhl-tk-pri-filter">
                                <option value="">همه اولویت‌ها</option>
                                <?php foreach ($priorities as $k => $v) : ?>
                                    <option value="<?php echo esc_attr($k); ?>"><?php echo esc_html($v['label']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Scrollable Tickets Container -->
                    <div class="tickets-scroll-container" id="dakhl-tk-tickets-container">
                        <div class="loading-placeholder">در حال بارگذاری لیست تیکت‌ها...</div>
                    </div>

                    <!-- Pagination -->
                    <div class="list-pagination" id="dakhl-tk-pagination" style="display:none;"></div>
                </div>

                <!-- Left Column: Active Conversation Desk -->
                <div class="dakhl-tk-admin-chat-col" id="dakhl-tk-chat-desk">
                    
                    <!-- Empty State Placeholder when no ticket is clicked -->
                    <div class="empty-conversation-screen" id="dakhl-tk-empty-screen">
                        <div class="empty-art">
                            <svg width="56" height="56" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                        </div>
                        <h3>یک تیکت را از لیست سمت راست انتخاب کنید</h3>
                        <p>جزئیات گفتگو، اطلاعات مشتری و امکان ارسال پاسخ یا یادداشت محرمانه همکاران در این بخش نمایش داده می‌شود.</p>
                    </div>

                    <!-- Active Ticket View (Hidden initially) -->
                    <div class="active-ticket-desk" id="dakhl-tk-active-desk" style="display:none;">
                        
                        <!-- Top Meta Bar -->
                        <div class="desk-meta-bar">
                            <div class="ticket-header-top">
                                <div class="ticket-num-badge">
                                    <span class="num" id="dakhl-active-ticket-num">#TK-0000</span>
                                    <span class="badge" id="dakhl-active-ticket-status"></span>
                                    <span class="badge" id="dakhl-active-ticket-priority"></span>
                                    <span class="dep-pill" id="dakhl-active-ticket-dep"></span>
                                </div>

                                <div class="quick-status-changers">
                                    <select id="dakhl-active-change-status" title="تغییر وضعیت تیکت">
                                        <?php foreach ($statuses as $sk => $sv) : ?>
                                            <option value="<?php echo esc_attr($sk); ?>"><?php echo esc_html($sv['label']); ?></option>
                                        <?php endforeach; ?>
                                    </select>

                                    <button type="button" id="dakhl-active-delete-btn" class="btn-delete-ticket" title="حذف کامل این تیکت">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path></svg>
                                    </button>
                                </div>
                            </div>

                            <h3 class="ticket-subject-title" id="dakhl-active-ticket-subject">عنوان تیکت</h3>

                            <!-- Customer & Order Cards Row -->
                            <div class="customer-order-strip">
                                <div class="customer-chip">
                                    <div class="cust-avatar" id="dakhl-active-cust-avatar">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                                    </div>
                                    <div class="cust-info">
                                        <div class="name-row">
                                            <strong id="dakhl-active-cust-name">نام کاربر</strong>
                                            <a href="#" target="_blank" id="dakhl-active-cust-link" class="profile-link">پروفایل کاربر ↗</a>
                                        </div>
                                        <div class="contact-row">
                                            <span id="dakhl-active-cust-email">email@domain.com</span>
                                            <span id="dakhl-active-cust-phone" class="phone-tag"></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="order-chip" id="dakhl-active-order-chip" style="display:none;">
                                    <div class="order-icon">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                                    </div>
                                    <div class="order-info">
                                        <div class="order-num-row">
                                            <span>سفارش متصل:</span>
                                            <strong id="dakhl-active-order-num">#0000</strong>
                                            <a href="#" target="_blank" id="dakhl-active-order-link">مشاهده فاکتور ↗</a>
                                        </div>
                                        <div class="order-meta-row">
                                            <span id="dakhl-active-order-total"></span>
                                            <span id="dakhl-active-order-status" class="order-status-badge"></span>
                                        </div>
                                    </div>
                                </div>

                                <div class="rating-chip" id="dakhl-active-rating-chip" style="display:none;">
                                    <span>امتیاز رضایت:</span>
                                    <div class="stars" id="dakhl-active-rating-stars"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Chat Messages Stream -->
                        <div class="desk-messages-stream" id="dakhl-tk-messages-stream">
                            <!-- Messages rendered by JS -->
                        </div>

                        <!-- Chat Composer Area -->
                        <div class="desk-composer-wrap">
                            
                            <!-- Composer Mode Switcher & Canned Responses -->
                            <div class="composer-toolbar">
                                <div class="mode-toggles">
                                    <label class="mode-label active">
                                        <input type="radio" name="admin_msg_mode" value="reply" checked>
                                        <span>پاسخ به مشتری</span>
                                    </label>
                                    <label class="mode-label internal">
                                        <input type="radio" name="admin_msg_mode" value="internal">
                                        <span>یادداشت محرمانه همکاران</span>
                                    </label>
                                </div>

                                <div class="canned-select-wrap">
                                    <select id="dakhl-tk-canned-select">
                                        <option value="">درج پاسخ آماده...</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Text Input Form -->
                            <form id="dakhl-tk-admin-form" enctype="multipart/form-data">
                                <textarea id="dakhl-tk-admin-textarea" rows="3" placeholder="پاسخ خود را اینجا بنویسید (Ctrl+Enter برای ارسال)..."></textarea>

                                <div class="attachments-preview-chips" id="dakhl-tk-admin-chips"></div>

                                <div class="composer-bottom-actions">
                                    <div class="file-pick-btn">
                                        <input type="file" id="dakhl-tk-admin-fileinput" multiple style="display:none;">
                                        <button type="button" class="btn-attach" onclick="document.getElementById('dakhl-tk-admin-fileinput').click();">
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                            <span>پیوست فایل</span>
                                        </button>
                                        <span id="dakhl-tk-admin-file-summary" class="file-summary"></span>
                                    </div>

                                    <div class="send-action-group">
                                        <select id="dakhl-tk-admin-after-status" title="وضعیت تیکت پس از ارسال">
                                            <option value="answered">ارسال و وضعیت: پاسخ داده شده</option>
                                            <option value="closed">ارسال و بستن تیکت</option>
                                            <option value="in_progress">ارسال و وضعیت: در حال بررسی</option>
                                        </select>
                                        <button type="submit" id="dakhl-tk-admin-submit-btn" class="btn-send">
                                            <span>ارسال پیام</span>
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>

                    </div>
                </div>

            </div>
        </div>
        <?php
    }
}
