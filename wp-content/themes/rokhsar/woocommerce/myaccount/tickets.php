<?php
/**
 * Customer My Account - Support Tickets Template
 * 
 * @package Dakhl
 */

if (!defined('ABSPATH')) {
    exit;
}

use Dakhl\Core\Helper;
use Dakhl\Core\Ticketing;
use Dakhl\Core\TicketingDB;
use Dakhl\Core\TicketingAjax;

$current_user = wp_get_current_user();
$user_id = $current_user->ID;

// Check if viewing a specific ticket
$view_ticket_id = isset($_GET['ticket_id']) ? intval($_GET['ticket_id']) : 0;
$active_ticket  = null;
$messages       = [];

global $wpdb;
$table_tickets  = TicketingDB::get_table('tickets');
$table_messages = TicketingDB::get_table('messages');

if ($view_ticket_id) {
    $active_ticket = $wpdb->get_row($wpdb->prepare("
        SELECT * FROM $table_tickets WHERE id = %d AND user_id = %d
    ", $view_ticket_id, $user_id));

    if ($active_ticket) {
        $messages = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM $table_messages 
            WHERE ticket_id = %d AND is_internal_note = 0 
            ORDER BY id ASC
        ", $view_ticket_id));

        // Mark admin messages as read
        $wpdb->query($wpdb->prepare("
            UPDATE $table_messages 
            SET is_read = 1 
            WHERE ticket_id = %d AND sender_type = 'admin' AND is_read = 0
        ", $view_ticket_id));
    }
}

// Fetch user orders for dropdown
$user_orders = [];
if (class_exists('WooCommerce')) {
    $orders = wc_get_orders([
        'customer' => $user_id,
        'limit'    => 15,
        'orderby'  => 'date',
        'order'    => 'DESC'
    ]);
    foreach ($orders as $ord) {
        $user_orders[] = [
            'id'     => $ord->get_id(),
            'number' => $ord->get_order_number(),
            'total'  => $ord->get_formatted_order_total(),
            'date'   => wc_format_datetime($ord->get_date_created())
        ];
    }
}

$departments = Ticketing::get_departments();
$priorities  = Ticketing::get_priorities();
?>

<div class="dakhl-ticketing-wrapper">

    <?php if ($active_ticket) : ?>
        <!-- ============================================== -->
        <!-- VIEW: SINGLE TICKET ONLINE CHAT CONVERSATION   -->
        <!-- ============================================== -->
        <div class="dakhl-tk-chat-screen" data-ticket-id="<?php echo esc_attr($active_ticket->id); ?>">
            
            <!-- Conversation Header -->
            <div class="dakhl-tk-chat-header">
                <div class="header-top-row">
                    <a href="<?php echo esc_url(wc_get_account_endpoint_url(Ticketing::ENDPOINT)); ?>" class="btn-back-to-list">
                        <span>←</span>
                        <span>بازگشت به لیست تیکت‌ها</span>
                    </a>

                    <div class="header-actions">
                        <?php if ($active_ticket->status !== 'closed') : ?>
                            <button type="button" id="dakhl-tk-user-close-btn" class="btn-close-ticket">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                <span>حل شد / بستن تیکت</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="header-main-meta">
                    <div class="subject-row">
                        <span class="ticket-code"><?php echo esc_html($active_ticket->ticket_number); ?></span>
                        <h2 class="ticket-subject"><?php echo esc_html($active_ticket->subject); ?></h2>
                    </div>

                    <div class="badges-row">
                        <span id="dakhl-tk-active-status-badge">
                            <?php echo Ticketing::get_status_badge($active_ticket->status); ?>
                        </span>
                        <?php echo Ticketing::get_priority_badge($active_ticket->priority); ?>
                        <span class="dakhl-tk-dep-badge">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                            <span><?php echo esc_html(Ticketing::get_department_title($active_ticket->department)); ?></span>
                        </span>
                        
                        <?php if (!empty($active_ticket->order_id)) : 
                            $order = wc_get_order($active_ticket->order_id);
                            if ($order) :
                        ?>
                            <a href="<?php echo esc_url($order->get_view_order_url()); ?>" class="dakhl-tk-order-badge" target="_blank">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                                <span>سفارش #<?php echo esc_html($order->get_order_number()); ?></span>
                            </a>
                        <?php endif; endif; ?>

                        <span class="dakhl-tk-date-badge">
                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            <span><?php echo esc_html(Ticketing::format_date($active_ticket->created_at)); ?></span>
                        </span>
                    </div>
                </div>
            </div>

            <!-- Chat Messages Stream -->
            <div class="dakhl-tk-chat-stream" id="dakhl-tk-user-messages-stream">
                <?php
                $last_msg_id = 0;
                if (!empty($messages)) {
                    foreach ($messages as $msg) {
                        $attachments = !empty($msg->attachments) ? json_decode($msg->attachments, true) : [];
                        echo TicketingAjax::render_message_html([
                            'id'               => $msg->id,
                            'sender_type'      => $msg->sender_type,
                            'sender_name'      => $msg->sender_name,
                            'message'          => $msg->message,
                            'attachments'      => $attachments,
                            'created_at'       => $msg->created_at,
                            'is_internal_note' => $msg->is_internal_note
                        ], true);
                        if ($msg->id > $last_msg_id) {
                            $last_msg_id = $msg->id;
                        }
                    }
                }
                ?>
            </div>

            <!-- Customer Rating Box (If Ticket is Closed) -->
            <div class="dakhl-tk-rating-box <?php echo ($active_ticket->status === 'closed') ? 'show' : ''; ?>" id="dakhl-tk-rating-widget" style="<?php echo ($active_ticket->status !== 'closed') ? 'display:none;' : ''; ?>">
                <?php if (intval($active_ticket->rating) > 0) : ?>
                    <div class="rating-done">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="#f59e0b" stroke="#f59e0b"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                        <span>امتیاز ثبت‌شده شما: <strong><?php echo intval($active_ticket->rating); ?> از ۵ ستاره</strong></span>
                    </div>
                <?php else : ?>
                    <div class="rating-form">
                        <h4>آیا از پاسخگویی پشتیبان رضایت داشتید؟</h4>
                        <p>لطفاً با ثبت امتیاز به ما در بهبود کیفیت خدمات کمک کنید:</p>
                        <div class="stars-picker" id="dakhl-tk-star-rating">
                            <span class="star" data-val="5">★</span>
                            <span class="star" data-val="4">★</span>
                            <span class="star" data-val="3">★</span>
                            <span class="star" data-val="2">★</span>
                            <span class="star" data-val="1">★</span>
                        </div>
                        <textarea id="dakhl-tk-rating-comment" rows="2" placeholder="نظر یا پیشنهادی دارید؟ (اختیاری)"></textarea>
                        <button type="button" id="dakhl-tk-submit-rate-btn" class="btn-submit-rate">ثبت امتیاز</button>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Chat Composer Area -->
            <div class="dakhl-tk-composer-wrap" id="dakhl-tk-user-composer" style="<?php echo ($active_ticket->status === 'closed') ? 'display:none;' : ''; ?>">
                <form id="dakhl-tk-user-reply-form" enctype="multipart/form-data">
                    <input type="hidden" name="ticket_id" value="<?php echo esc_attr($active_ticket->id); ?>">
                    <input type="hidden" id="dakhl-tk-last-msg-id" value="<?php echo esc_attr($last_msg_id); ?>">

                    <div class="composer-inner">
                        <textarea name="message" id="dakhl-tk-user-reply-textarea" rows="2" placeholder="پیام خود را بنویسید (Ctrl+Enter برای ارسال)..." required></textarea>

                        <div class="composer-actions">
                            <div class="attach-btn-wrap">
                                <input type="file" id="dakhl-tk-user-files" name="attachments[]" multiple style="display:none;">
                                <button type="button" class="btn-attach" onclick="document.getElementById('dakhl-tk-user-files').click();" title="پیوست تصویر یا سند">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg>
                                    <span>پیوست فایل</span>
                                </button>
                                <span id="dakhl-tk-user-file-summary" class="file-summary"></span>
                            </div>

                            <button type="submit" id="dakhl-tk-user-reply-btn" class="btn-send-reply">
                                <span>ارسال پاسخ</span>
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                            </button>
                        </div>
                    </div>

                    <div class="attachments-preview-chips" id="dakhl-tk-user-chips"></div>
                </form>
            </div>

            <?php if ($active_ticket->status === 'closed') : ?>
                <div class="dakhl-tk-closed-notice">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                    <span>این تیکت بسته شده است. در صورت نیاز می‌توانید یک تیکت جدید ثبت فرمایید.</span>
                </div>
            <?php endif; ?>

        </div>

    <?php else : ?>
        <!-- ============================================== -->
        <!-- VIEW: TICKETS LISTING & CREATE NEW MODAL       -->
        <!-- ============================================== -->
        <?php
        $active_count = Ticketing::get_user_active_count($user_id);
        $total_count  = Ticketing::get_user_total_count($user_id);
        $unread_count = Ticketing::get_user_unread_count($user_id);

        $filter = sanitize_text_field($_GET['filter'] ?? '');
        $where = "user_id = %d";
        $params = [$user_id];

        if ($filter === 'active') {
            $where .= " AND status != 'closed'";
        } elseif ($filter === 'answered') {
            $where .= " AND status = 'answered'";
        } elseif ($filter === 'closed') {
            $where .= " AND status = 'closed'";
        }

        $user_tickets = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM $table_tickets 
            WHERE $where 
            ORDER BY updated_at DESC
        ", $params));
        ?>

        <!-- Capsule Overview Header -->
        <div class="dakhl-tk-list-header">
            <div class="header-texts">
                <div class="title-wrap">
                    <span class="capsule-icon-wrap">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2z"></path></svg>
                    </span>
                    <h2 class="capsule-title">تیکت‌های پشتیبانی</h2>
                </div>
            </div>

            <div class="header-buttons">
                <button type="button" class="btn-open-new-ticket" id="dakhl-tk-open-modal-btn" onclick="dakhlOpenTicketModal();">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                    <span>ارسال تیکت جدید</span>
                </button>
            </div>
        </div>

        <!-- Filter Tabs -->
        <div class="dakhl-tk-tabs-nav">
            <a href="<?php echo esc_url(wc_get_account_endpoint_url(Ticketing::ENDPOINT)); ?>" class="tab-link <?php echo empty($filter) ? 'active' : ''; ?>">
                <span>همه تیکت‌ها</span>
                <span class="count"><?php echo Helper::to_persian_num($total_count); ?></span>
            </a>
            <a href="<?php echo esc_url(add_query_arg('filter', 'active', wc_get_account_endpoint_url(Ticketing::ENDPOINT))); ?>" class="tab-link <?php echo ($filter === 'active') ? 'active' : ''; ?>">
                <span>در حال پیگیری</span>
                <span class="count"><?php echo Helper::to_persian_num($active_count); ?></span>
            </a>
            <a href="<?php echo esc_url(add_query_arg('filter', 'answered', wc_get_account_endpoint_url(Ticketing::ENDPOINT))); ?>" class="tab-link <?php echo ($filter === 'answered') ? 'active' : ''; ?>">
                <span>پاسخ داده شده</span>
                <?php if ($unread_count > 0) : ?>
                    <span class="count highlight"><?php echo Helper::to_persian_num($unread_count); ?> جدید</span>
                <?php endif; ?>
            </a>
            <a href="<?php echo esc_url(add_query_arg('filter', 'closed', wc_get_account_endpoint_url(Ticketing::ENDPOINT))); ?>" class="tab-link <?php echo ($filter === 'closed') ? 'active' : ''; ?>">
                <span>بسته شده</span>
            </a>
        </div>

        <!-- Tickets Cards List -->
        <div class="dakhl-tk-cards-grid">
            <?php if (!empty($user_tickets)) : ?>
                <?php foreach ($user_tickets as $tk) : 
                    $view_url = add_query_arg('ticket_id', $tk->id, wc_get_account_endpoint_url(Ticketing::ENDPOINT));
                    $is_unread = ($tk->last_reply_by === 'admin' && $tk->status !== 'closed');
                ?>
                    <div class="dakhl-tk-ticket-card <?php echo $is_unread ? 'has-unread' : ''; ?>">
                        <div class="card-top">
                            <div class="num-and-dep">
                                <span class="ticket-code"><?php echo esc_html($tk->ticket_number); ?></span>
                                <span class="dep-name"><?php echo esc_html(Ticketing::get_department_title($tk->department)); ?></span>
                            </div>
                            <div class="status-and-priority">
                                <?php echo Ticketing::get_status_badge($tk->status); ?>
                                <?php echo Ticketing::get_priority_badge($tk->priority); ?>
                            </div>
                        </div>

                        <h3 class="card-subject">
                            <a href="<?php echo esc_url($view_url); ?>"><?php echo esc_html($tk->subject); ?></a>
                            <?php if ($is_unread) : ?>
                                <span class="unread-dot" title="پاسخ جدید دریافت شده"></span>
                            <?php endif; ?>
                        </h3>

                        <div class="card-bottom">
                            <div class="time-meta">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                <span><?php echo esc_html(Ticketing::time_ago($tk->updated_at)); ?></span>
                            </div>
                            
                            <a href="<?php echo esc_url($view_url); ?>" class="btn-view-ticket">
                                <span>مشاهده گفتگو</span>
                                <span>←</span>
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else : ?>
                <!-- Empty State -->
                <div class="dakhl-tk-empty-state">
                    <div class="empty-icon-wrap">
                        <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                    </div>
                    <h3>هنوز تیکتی ثبت نکرده‌اید</h3>
                    <p>در صورت نیاز به راهنمایی یا پشتیبانی، از دکمه «ارسال تیکت جدید» استفاده نمایید.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- ============================================== -->
        <!-- MODAL: CREATE NEW SUPPORT TICKET               -->
        <!-- ============================================== -->
        <div class="dakhl-tk-modal-overlay" id="dakhl-tk-create-modal" style="display:none;">
            <div class="dakhl-tk-modal-card">
                <div class="modal-header">
                    <div class="title-wrap">
                        <span class="capsule-icon-wrap">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                        </span>
                        <h3>ارسال تیکت جدید</h3>
                    </div>
                    <button type="button" class="modal-close" id="dakhl-tk-modal-close-btn">&times;</button>
                </div>

                <form id="dakhl-tk-create-form" enctype="multipart/form-data">
                    <div class="modal-body">
                        
                        <!-- Row 1: Subject -->
                        <div class="form-group">
                            <label for="tk-create-subject">موضوع تیکت <span class="req">*</span></label>
                            <input type="text" id="tk-create-subject" name="subject" placeholder="مثلاً: سوال در مورد نحوه ارسال سفارش یا گارانتی محصول" required>
                        </div>

                        <!-- Row 2: Department & Priority -->
                        <div class="form-row-2">
                            <div class="form-group">
                                <label for="tk-create-dep">دپارتمان مربوطه <span class="req">*</span></label>
                                <select id="tk-create-dep" name="department" required>
                                    <?php foreach ($departments as $dk => $dv) : ?>
                                        <option value="<?php echo esc_attr($dk); ?>"><?php echo esc_html($dv); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="tk-create-priority">اولویت</label>
                                <select id="tk-create-priority" name="priority">
                                    <?php foreach ($priorities as $pk => $pv) : ?>
                                        <option value="<?php echo esc_attr($pk); ?>" <?php selected($pk, 'medium'); ?>><?php echo esc_html($pv['label']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <!-- Row 3: Related Order (Optional) -->
                        <?php if (!empty($user_orders)) : ?>
                            <div class="form-group">
                                <label for="tk-create-order">سفارش مرتبط (اختیاری)</label>
                                <select id="tk-create-order" name="order_id">
                                    <option value="">— این تیکت مربوط به سفارش خاصی نیست —</option>
                                    <?php foreach ($user_orders as $ord) : ?>
                                        <option value="<?php echo esc_attr($ord['id']); ?>">
                                            سفارش #<?php echo esc_html($ord['number']); ?> (مبلغ: <?php echo strip_tags($ord['total']); ?> - تاریخ: <?php echo esc_html($ord['date']); ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <!-- Row 4: Message Body -->
                        <div class="form-group">
                            <label for="tk-create-msg">متن درخواست / پیام <span class="req">*</span></label>
                            <textarea id="tk-create-msg" name="message" rows="5" placeholder="لطفاً شرح کامل سوال یا مشکل خود را به همراه جزئیات بنویسید..." required></textarea>
                        </div>

                        <!-- Row 5: Attachments -->
                        <div class="form-group">
                            <label>پیوست فایل یا تصویر (اختیاری)</label>
                            <div class="file-drop-zone" id="dakhl-tk-drop-zone">
                                <input type="file" id="tk-create-files" name="attachments[]" multiple style="display:none;">
                                <div class="drop-content" onclick="document.getElementById('tk-create-files').click();">
                                    <svg width="26" height="26" viewBox="0 0 24 24" fill="none" stroke="#0ea5e9" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>
                                    <span>برای انتخاب فایل کلیک کنید یا فایل‌ها را اینجا بکشید</span>
                                    <small>عکس (JPG, PNG, WEBP)، اسناد PDF و ZIP</small>
                                </div>
                            </div>
                            <div class="attachments-preview-chips" id="dakhl-tk-create-chips"></div>
                        </div>

                    </div>

                    <div class="modal-footer">
                        <button type="button" class="btn-cancel" id="dakhl-tk-modal-cancel-btn">انصراف</button>
                        <button type="submit" id="dakhl-tk-create-submit-btn" class="btn-submit">
                            <span>ثبت و ارسال تیکت</span>
                            <span>←</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

    <?php endif; ?>

</div>
