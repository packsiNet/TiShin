<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles all AJAX endpoints for the Ticketing system (both frontend and admin).
 */
class TicketingAjax {

    public static function init() {
        // Frontend Customer Actions
        add_action('wp_ajax_dakhl_ticket_create', [__CLASS__, 'user_create_ticket']);
        add_action('wp_ajax_dakhl_ticket_reply', [__CLASS__, 'user_reply_ticket']);
        add_action('wp_ajax_dakhl_ticket_poll', [__CLASS__, 'user_poll_ticket']);
        add_action('wp_ajax_dakhl_ticket_close', [__CLASS__, 'user_close_ticket']);
        add_action('wp_ajax_dakhl_ticket_rate', [__CLASS__, 'user_rate_ticket']);

        // Admin Management Actions
        add_action('wp_ajax_dakhl_admin_get_tickets', [__CLASS__, 'admin_get_tickets']);
        add_action('wp_ajax_dakhl_admin_get_ticket', [__CLASS__, 'admin_get_ticket']);
        add_action('wp_ajax_dakhl_admin_reply_ticket', [__CLASS__, 'admin_reply_ticket']);
        add_action('wp_ajax_dakhl_admin_change_status', [__CLASS__, 'admin_change_status']);
        add_action('wp_ajax_dakhl_admin_change_priority', [__CLASS__, 'admin_change_priority']);
        add_action('wp_ajax_dakhl_admin_change_department', [__CLASS__, 'admin_change_department']);
        add_action('wp_ajax_dakhl_admin_assign_ticket', [__CLASS__, 'admin_assign_ticket']);
        add_action('wp_ajax_dakhl_admin_delete_ticket', [__CLASS__, 'admin_delete_ticket']);
        add_action('wp_ajax_dakhl_admin_poll_tickets', [__CLASS__, 'admin_poll_tickets']);
    }

    /**
     * Customer: Create a new ticket
     */
    public static function user_create_ticket() {
        check_ajax_referer('dakhl_ticketing_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('برای ارسال تیکت لطفاً وارد حساب کاربری خود شوید.', 'dakhl')]);
        }

        $user = wp_get_current_user();
        $subject    = sanitize_text_field($_POST['subject'] ?? '');
        $department = sanitize_text_field($_POST['department'] ?? 'support');
        $priority   = sanitize_text_field($_POST['priority'] ?? 'medium');
        $order_id   = !empty($_POST['order_id']) ? intval($_POST['order_id']) : null;
        $message    = wp_kses_post(trim($_POST['message'] ?? ''));

        if (empty($subject) || empty($message)) {
            wp_send_json_error(['message' => __('لطفاً موضوع و متن پیام را تکمیل فرمایید.', 'dakhl')]);
        }

        // Handle File Attachments
        $attachments = self::handle_file_uploads();
        if (is_wp_error($attachments)) {
            wp_send_json_error(['message' => $attachments->get_error_message()]);
        }

        global $wpdb;
        $table_tickets  = TicketingDB::get_table('tickets');
        $table_messages = TicketingDB::get_table('messages');

        $ticket_number = TicketingDB::generate_ticket_number();
        $now = current_time('mysql');

        // Insert Ticket
        $ticket_data = [
            'ticket_number' => $ticket_number,
            'user_id'       => $user->ID,
            'user_name'     => !empty($user->display_name) ? $user->display_name : $user->user_login,
            'user_email'    => $user->user_email,
            'user_phone'    => get_user_meta($user->ID, 'billing_phone', true),
            'subject'       => $subject,
            'department'    => $department,
            'priority'      => $priority,
            'status'        => 'open',
            'order_id'      => $order_id,
            'last_reply_by' => 'user',
            'last_reply_at' => $now,
            'created_at'    => $now,
            'updated_at'    => $now
        ];

        $inserted = $wpdb->insert($table_tickets, $ticket_data);
        if (!$inserted) {
            wp_send_json_error(['message' => __('خطا در ثبت تیکت. لطفاً مجدداً تلاش نمایید.', 'dakhl')]);
        }

        $ticket_id = $wpdb->insert_id;

        // Insert First Message
        $msg_data = [
            'ticket_id'        => $ticket_id,
            'sender_id'        => $user->ID,
            'sender_type'      => 'user',
            'sender_name'      => !empty($user->display_name) ? $user->display_name : $user->user_login,
            'message'          => $message,
            'attachments'      => !empty($attachments) ? wp_json_encode($attachments) : null,
            'is_internal_note' => 0,
            'is_read'          => 0,
            'created_at'       => $now
        ];
        $wpdb->insert($table_messages, $msg_data);

        // Notify Admin Email if enabled
        self::maybe_notify_admin_new_ticket($ticket_id, $ticket_number, $subject, $message, $user);

        // Notify Admin SMS if enabled
        do_action('dakhl_ticket_created_by_user', $ticket_id, $ticket_data, $user);

        $view_url = add_query_arg(['ticket_id' => $ticket_id], wc_get_account_endpoint_url(Ticketing::ENDPOINT));

        wp_send_json_success([
            'message'   => __('تیکت شما با موفقیت ثبت شد و به زودی بررسی خواهد شد.', 'dakhl'),
            'ticket_id' => $ticket_id,
            'redirect'  => $view_url
        ]);
    }

    /**
     * Customer: Reply to existing ticket
     */
    public static function user_reply_ticket() {
        check_ajax_referer('dakhl_ticketing_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => __('لطفاً ابتدا وارد شوید.', 'dakhl')]);
        }

        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $message   = wp_kses_post(trim($_POST['message'] ?? ''));

        if (!$ticket_id || empty($message)) {
            wp_send_json_error(['message' => __('متن پیام نمی‌تواند خالی باشد.', 'dakhl')]);
        }

        global $wpdb;
        $table_tickets  = TicketingDB::get_table('tickets');
        $table_messages = TicketingDB::get_table('messages');

        $user = wp_get_current_user();
        $ticket = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_tickets WHERE id = %d AND user_id = %d", $ticket_id, $user->ID));

        if (!$ticket) {
            wp_send_json_error(['message' => __('تیکت مورد نظر یافت نشد یا شما دسترسی به آن را ندارید.', 'dakhl')]);
        }

        // Handle File Attachments
        $attachments = self::handle_file_uploads();
        if (is_wp_error($attachments)) {
            wp_send_json_error(['message' => $attachments->get_error_message()]);
        }

        $now = current_time('mysql');

        // Insert Reply Message
        $msg_data = [
            'ticket_id'        => $ticket_id,
            'sender_id'        => $user->ID,
            'sender_type'      => 'user',
            'sender_name'      => !empty($user->display_name) ? $user->display_name : $user->user_login,
            'message'          => $message,
            'attachments'      => !empty($attachments) ? wp_json_encode($attachments) : null,
            'is_internal_note' => 0,
            'is_read'          => 0,
            'created_at'       => $now
        ];

        $wpdb->insert($table_messages, $msg_data);
        $msg_id = $wpdb->insert_id;

        // Update Ticket: set status to customer_reply and update reply time
        $new_status = ($ticket->status === 'closed') ? 'open' : 'customer_reply';
        $wpdb->update($table_tickets, [
            'status'        => $new_status,
            'last_reply_by' => 'user',
            'last_reply_at' => $now,
            'updated_at'    => $now
        ], ['id' => $ticket_id]);

        // HTML for immediate frontend insertion
        $html = self::render_message_html([
            'id'               => $msg_id,
            'sender_type'      => 'user',
            'sender_name'      => $msg_data['sender_name'],
            'message'          => $message,
            'attachments'      => $attachments,
            'created_at'       => $now,
            'is_internal_note' => 0
        ], true);

        wp_send_json_success([
            'message_id' => $msg_id,
            'html'       => $html,
            'status'     => $new_status,
            'status_html'=> Ticketing::get_status_badge($new_status)
        ]);
    }

    /**
     * Customer: Poll for new messages in active chat
     */
    public static function user_poll_ticket() {
        check_ajax_referer('dakhl_ticketing_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error();
        }

        $ticket_id       = intval($_POST['ticket_id'] ?? 0);
        $last_message_id = intval($_POST['last_message_id'] ?? 0);

        if (!$ticket_id) {
            wp_send_json_error();
        }

        global $wpdb;
        $table_tickets  = TicketingDB::get_table('tickets');
        $table_messages = TicketingDB::get_table('messages');
        $user_id = get_current_user_id();

        $ticket = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_tickets WHERE id = %d AND user_id = %d", $ticket_id, $user_id));
        if (!$ticket) {
            wp_send_json_error();
        }

        $new_messages = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM $table_messages 
            WHERE ticket_id = %d 
              AND id > %d 
              AND is_internal_note = 0
            ORDER BY id ASC
        ", $ticket_id, $last_message_id));

        $html = '';
        $max_id = $last_message_id;

        if (!empty($new_messages)) {
            foreach ($new_messages as $msg) {
                $attachments = !empty($msg->attachments) ? json_decode($msg->attachments, true) : [];
                $html .= self::render_message_html([
                    'id'               => $msg->id,
                    'sender_type'      => $msg->sender_type,
                    'sender_name'      => $msg->sender_name,
                    'message'          => $msg->message,
                    'attachments'      => $attachments,
                    'created_at'       => $msg->created_at,
                    'is_internal_note' => $msg->is_internal_note
                ], true);
                if ($msg->id > $max_id) {
                    $max_id = $msg->id;
                }
            }

            // Mark admin messages as read
            $wpdb->query($wpdb->prepare("
                UPDATE $table_messages 
                SET is_read = 1 
                WHERE ticket_id = %d AND sender_type = 'admin' AND is_read = 0
            ", $ticket_id));
        }

        wp_send_json_success([
            'html'            => $html,
            'last_message_id' => $max_id,
            'status'          => $ticket->status,
            'status_html'     => Ticketing::get_status_badge($ticket->status),
            'rating'          => intval($ticket->rating)
        ]);
    }

    /**
     * Customer: Close Ticket
     */
    public static function user_close_ticket() {
        check_ajax_referer('dakhl_ticketing_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error();
        }

        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        global $wpdb;
        $table_tickets  = TicketingDB::get_table('tickets');
        $table_messages = TicketingDB::get_table('messages');
        $user_id = get_current_user_id();

        $ticket = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_tickets WHERE id = %d AND user_id = %d", $ticket_id, $user_id));
        if (!$ticket) {
            wp_send_json_error(['message' => __('تیکت یافت نشد.', 'dakhl')]);
        }

        $now = current_time('mysql');
        $wpdb->update($table_tickets, ['status' => 'closed', 'updated_at' => $now], ['id' => $ticket_id]);

        // System message
        $wpdb->insert($table_messages, [
            'ticket_id'        => $ticket_id,
            'sender_id'        => 0,
            'sender_type'      => 'system',
            'sender_name'      => __('سیستم', 'dakhl'),
            'message'          => __('این تیکت توسط کاربر بسته شد.', 'dakhl'),
            'is_internal_note' => 0,
            'is_read'          => 1,
            'created_at'       => $now
        ]);

        wp_send_json_success([
            'message'     => __('تیکت با موفقیت بسته شد.', 'dakhl'),
            'status_html' => Ticketing::get_status_badge('closed')
        ]);
    }

    /**
     * Customer: Rate Ticket
     */
    public static function user_rate_ticket() {
        check_ajax_referer('dakhl_ticketing_nonce', 'nonce');

        if (!is_user_logged_in()) {
            wp_send_json_error();
        }

        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $rating    = max(1, min(5, intval($_POST['rating'] ?? 5)));
        $comment   = sanitize_textarea_field($_POST['comment'] ?? '');

        global $wpdb;
        $table_tickets = TicketingDB::get_table('tickets');
        $user_id = get_current_user_id();

        $updated = $wpdb->update($table_tickets, [
            'rating'         => $rating,
            'rating_comment' => $comment,
            'updated_at'     => current_time('mysql')
        ], ['id' => $ticket_id, 'user_id' => $user_id]);

        if ($updated !== false) {
            wp_send_json_success(['message' => __('با تشکر از شما! امتیاز با موفقیت ثبت شد.', 'dakhl')]);
        } else {
            wp_send_json_error(['message' => __('خطا در ثبت امتیاز.', 'dakhl')]);
        }
    }

    /**
     * Admin: Get Tickets list with filters
     */
    public static function admin_get_tickets() {
        check_ajax_referer('dakhl_admin_ticket_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'دسترسی غیرمجاز']);
        }

        global $wpdb;
        $table_tickets = TicketingDB::get_table('tickets');

        $status     = sanitize_text_field($_POST['status'] ?? '');
        $department = sanitize_text_field($_POST['department'] ?? '');
        $priority   = sanitize_text_field($_POST['priority'] ?? '');
        $search     = sanitize_text_field($_POST['search'] ?? '');
        $page       = max(1, intval($_POST['page'] ?? 1));
        $per_page   = 20;
        $offset     = ($page - 1) * $per_page;

        $where = ["1=1"];
        $params = [];

        if (!empty($status)) {
            if ($status === 'awaiting') {
                $where[] = "status IN ('open', 'customer_reply', 'waiting_admin')";
            } else {
                $where[] = "status = %s";
                $params[] = $status;
            }
        }

        if (!empty($department)) {
            $where[] = "department = %s";
            $params[] = $department;
        }

        if (!empty($priority)) {
            $where[] = "priority = %s";
            $params[] = $priority;
        }

        if (!empty($search)) {
            $where[] = "(ticket_number LIKE %s OR subject LIKE %s OR user_name LIKE %s OR user_email LIKE %s OR user_phone LIKE %s)";
            $like = '%' . $wpdb->esc_like($search) . '%';
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
            $params[] = $like;
        }

        $where_sql = implode(' AND ', $where);
        
        // Count Query
        $count_sql = "SELECT COUNT(id) FROM $table_tickets WHERE $where_sql";
        $total = !empty($params) ? $wpdb->get_var($wpdb->prepare($count_sql, $params)) : $wpdb->get_var($count_sql);

        // Tickets Query
        $sql = "SELECT * FROM $table_tickets WHERE $where_sql ORDER BY updated_at DESC LIMIT %d, %d";
        $query_params = array_merge($params, [$offset, $per_page]);
        $tickets = $wpdb->get_results($wpdb->prepare($sql, $query_params));

        // Global stats for filter pills
        $stats = [
            'all'      => intval($wpdb->get_var("SELECT COUNT(id) FROM $table_tickets")),
            'awaiting' => intval($wpdb->get_var("SELECT COUNT(id) FROM $table_tickets WHERE status IN ('open', 'customer_reply', 'waiting_admin')")),
            'answered' => intval($wpdb->get_var("SELECT COUNT(id) FROM $table_tickets WHERE status = 'answered'")),
            'closed'   => intval($wpdb->get_var("SELECT COUNT(id) FROM $table_tickets WHERE status = 'closed'"))
        ];

        // Format items
        $items = [];
        foreach ($tickets as $t) {
            $items[] = [
                'id'            => $t->id,
                'ticket_number' => $t->ticket_number,
                'subject'       => $t->subject,
                'user_name'     => $t->user_name,
                'user_email'    => $t->user_email,
                'department'    => $t->department,
                'department_txt'=> Ticketing::get_department_title($t->department),
                'priority'      => $t->priority,
                'priority_html' => Ticketing::get_priority_badge($t->priority),
                'status'        => $t->status,
                'status_html'   => Ticketing::get_status_badge($t->status),
                'time_ago'      => Ticketing::time_ago($t->updated_at),
                'rating'        => intval($t->rating),
                'is_unread'     => ($t->last_reply_by === 'user' && $t->status !== 'closed')
            ];
        }

        wp_send_json_success([
            'tickets'    => $items,
            'total'      => intval($total),
            'page'       => $page,
            'total_pages'=> ceil($total / $per_page),
            'stats'      => $stats
        ]);
    }

    /**
     * Admin: Get single ticket details and conversation
     */
    public static function admin_get_ticket() {
        check_ajax_referer('dakhl_admin_ticket_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }

        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        if (!$ticket_id) {
            wp_send_json_error();
        }

        global $wpdb;
        $table_tickets  = TicketingDB::get_table('tickets');
        $table_messages = TicketingDB::get_table('messages');

        $ticket = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_tickets WHERE id = %d", $ticket_id));
        if (!$ticket) {
            wp_send_json_error(['message' => __('تیکت یافت نشد.', 'dakhl')]);
        }

        // Fetch messages
        $messages_raw = $wpdb->get_results($wpdb->prepare("
            SELECT * FROM $table_messages WHERE ticket_id = %d ORDER BY id ASC
        ", $ticket_id));

        // Mark user messages as read
        $wpdb->update($table_messages, ['is_read' => 1], ['ticket_id' => $ticket_id, 'sender_type' => 'user']);

        $messages = [];
        foreach ($messages_raw as $msg) {
            $attachments = !empty($msg->attachments) ? json_decode($msg->attachments, true) : [];
            $messages[] = [
                'id'               => $msg->id,
                'sender_type'      => $msg->sender_type,
                'sender_name'      => $msg->sender_name,
                'message'          => $msg->message,
                'attachments'      => $attachments,
                'is_internal_note' => intval($msg->is_internal_note),
                'created_at_fmt'   => Ticketing::format_date($msg->created_at),
                'time_ago'         => Ticketing::time_ago($msg->created_at),
                'html'             => self::render_message_html([
                    'id'               => $msg->id,
                    'sender_type'      => $msg->sender_type,
                    'sender_name'      => $msg->sender_name,
                    'message'          => $msg->message,
                    'attachments'      => $attachments,
                    'created_at'       => $msg->created_at,
                    'is_internal_note' => $msg->is_internal_note
                ], false)
            ];
        }

        // Customer Details
        $customer = [
            'name'       => $ticket->user_name,
            'email'      => $ticket->user_email,
            'phone'      => $ticket->user_phone,
            'avatar_url' => get_avatar_url($ticket->user_email, ['size' => 80]),
            'user_id'    => $ticket->user_id,
            'user_link'  => $ticket->user_id ? get_edit_user_link($ticket->user_id) : '#'
        ];

        // WooCommerce Meta if available
        $order_info = null;
        if (!empty($ticket->order_id) && class_exists('WooCommerce')) {
            $order = wc_get_order($ticket->order_id);
            if ($order) {
                $order_info = [
                    'id'          => $order->get_id(),
                    'number'      => $order->get_order_number(),
                    'total'       => $order->get_formatted_order_total(),
                    'status'      => wc_get_order_status_name($order->get_status()),
                    'status_slug' => $order->get_status(),
                    'view_url'    => $order->get_edit_order_url(),
                    'date'        => wc_format_datetime($order->get_date_created())
                ];
            }
        }

        // Staff members for assignment dropdown
        $staff_members = [];
        $admins = get_users(['role__in' => ['administrator', 'shop_manager']]);
        foreach ($admins as $adm) {
            $staff_members[] = [
                'id'   => $adm->ID,
                'name' => !empty($adm->display_name) ? $adm->display_name : $adm->user_login
            ];
        }

        wp_send_json_success([
            'ticket'       => $ticket,
            'status_badge' => Ticketing::get_status_badge($ticket->status),
            'priority_badge'=> Ticketing::get_priority_badge($ticket->priority),
            'department_txt'=> Ticketing::get_department_title($ticket->department),
            'messages'     => $messages,
            'customer'     => $customer,
            'order'        => $order_info,
            'staff'        => $staff_members
        ]);
    }

    /**
     * Admin: Reply or add internal note
     */
    public static function admin_reply_ticket() {
        check_ajax_referer('dakhl_admin_ticket_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }

        $ticket_id       = intval($_POST['ticket_id'] ?? 0);
        $message         = wp_kses_post(trim($_POST['message'] ?? ''));
        $is_internal     = !empty($_POST['is_internal_note']) ? 1 : 0;
        $status_action   = sanitize_text_field($_POST['status_action'] ?? 'answered');

        if (!$ticket_id || empty($message)) {
            wp_send_json_error(['message' => __('لطفاً متن پیام را وارد نمایید.', 'dakhl')]);
        }

        global $wpdb;
        $table_tickets  = TicketingDB::get_table('tickets');
        $table_messages = TicketingDB::get_table('messages');

        $ticket = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table_tickets WHERE id = %d", $ticket_id));
        if (!$ticket) {
            wp_send_json_error(['message' => __('تیکت یافت نشد.', 'dakhl')]);
        }

        $current_user = wp_get_current_user();
        $admin_name   = !empty($current_user->display_name) ? $current_user->display_name : $current_user->user_login;
        $now = current_time('mysql');

        // File attachments
        $attachments = self::handle_file_uploads();
        if (is_wp_error($attachments)) {
            wp_send_json_error(['message' => $attachments->get_error_message()]);
        }

        // Insert Message
        $msg_data = [
            'ticket_id'        => $ticket_id,
            'sender_id'        => $current_user->ID,
            'sender_type'      => 'admin',
            'sender_name'      => $admin_name,
            'message'          => $message,
            'attachments'      => !empty($attachments) ? wp_json_encode($attachments) : null,
            'is_internal_note' => $is_internal,
            'is_read'          => 1,
            'created_at'       => $now
        ];
        $wpdb->insert($table_messages, $msg_data);
        $msg_id = $wpdb->insert_id;

        // If not internal note, update ticket status and notify user
        $new_status = $ticket->status;
        if (!$is_internal) {
            $new_status = in_array($status_action, ['answered', 'closed', 'in_progress']) ? $status_action : 'answered';
            $wpdb->update($table_tickets, [
                'status'        => $new_status,
                'last_reply_by' => 'admin',
                'last_reply_at' => $now,
                'updated_at'    => $now
            ], ['id' => $ticket_id]);

            // Send Email to Customer if enabled
            self::maybe_notify_user_reply($ticket, $message);

            // Send SMS to Customer if enabled
            do_action('dakhl_ticket_replied_by_admin', $ticket, $message);
        }

        $html = self::render_message_html([
            'id'               => $msg_id,
            'sender_type'      => 'admin',
            'sender_name'      => $admin_name,
            'message'          => $message,
            'attachments'      => $attachments,
            'created_at'       => $now,
            'is_internal_note' => $is_internal
        ], false);

        wp_send_json_success([
            'message_id'  => $msg_id,
            'html'        => $html,
            'status'      => $new_status,
            'status_html' => Ticketing::get_status_badge($new_status)
        ]);
    }

    /**
     * Admin: Change status
     */
    public static function admin_change_status() {
        check_ajax_referer('dakhl_admin_ticket_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }

        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $status    = sanitize_text_field($_POST['status'] ?? '');

        if (!$ticket_id || empty($status)) {
            wp_send_json_error();
        }

        global $wpdb;
        $table_tickets = TicketingDB::get_table('tickets');
        $wpdb->update($table_tickets, [
            'status'     => $status,
            'updated_at' => current_time('mysql')
        ], ['id' => $ticket_id]);

        wp_send_json_success([
            'status'      => $status,
            'status_html' => Ticketing::get_status_badge($status)
        ]);
    }

    /**
     * Admin: Change Priority
     */
    public static function admin_change_priority() {
        check_ajax_referer('dakhl_admin_ticket_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }

        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $priority  = sanitize_text_field($_POST['priority'] ?? 'medium');

        global $wpdb;
        $table = TicketingDB::get_table('tickets');
        $wpdb->update($table, ['priority' => $priority, 'updated_at' => current_time('mysql')], ['id' => $ticket_id]);

        wp_send_json_success(['priority_html' => Ticketing::get_priority_badge($priority)]);
    }

    /**
     * Admin: Change Department
     */
    public static function admin_change_department() {
        check_ajax_referer('dakhl_admin_ticket_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }

        $ticket_id  = intval($_POST['ticket_id'] ?? 0);
        $department = sanitize_text_field($_POST['department'] ?? 'support');

        global $wpdb;
        $table = TicketingDB::get_table('tickets');
        $wpdb->update($table, ['department' => $department, 'updated_at' => current_time('mysql')], ['id' => $ticket_id]);

        wp_send_json_success(['department_txt' => Ticketing::get_department_title($department)]);
    }

    /**
     * Admin: Assign ticket
     */
    public static function admin_assign_ticket() {
        check_ajax_referer('dakhl_admin_ticket_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }

        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        $assign_to = intval($_POST['assigned_to'] ?? 0);

        global $wpdb;
        $table = TicketingDB::get_table('tickets');
        $wpdb->update($table, ['assigned_to' => $assign_to ? $assign_to : null, 'updated_at' => current_time('mysql')], ['id' => $ticket_id]);

        wp_send_json_success();
    }

    /**
     * Admin: Delete Ticket
     */
    public static function admin_delete_ticket() {
        check_ajax_referer('dakhl_admin_ticket_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }

        $ticket_id = intval($_POST['ticket_id'] ?? 0);
        if (!$ticket_id) {
            wp_send_json_error();
        }

        global $wpdb;
        $table_tickets  = TicketingDB::get_table('tickets');
        $table_messages = TicketingDB::get_table('messages');

        $wpdb->delete($table_messages, ['ticket_id' => $ticket_id]);
        $wpdb->delete($table_tickets, ['id' => $ticket_id]);

        wp_send_json_success(['message' => __('تیکت با موفقیت حذف شد.', 'dakhl')]);
    }

    /**
     * Admin: Poll updates (stats & new messages)
     */
    public static function admin_poll_tickets() {
        check_ajax_referer('dakhl_admin_ticket_nonce', 'nonce');
        if (!current_user_can('manage_options')) {
            wp_send_json_error();
        }

        global $wpdb;
        $table_tickets  = TicketingDB::get_table('tickets');
        $table_messages = TicketingDB::get_table('messages');

        $active_ticket_id = intval($_POST['active_ticket_id'] ?? 0);
        $last_msg_id      = intval($_POST['last_message_id'] ?? 0);

        $stats = [
            'all'      => intval($wpdb->get_var("SELECT COUNT(id) FROM $table_tickets")),
            'awaiting' => intval($wpdb->get_var("SELECT COUNT(id) FROM $table_tickets WHERE status IN ('open', 'customer_reply', 'waiting_admin')")),
            'answered' => intval($wpdb->get_var("SELECT COUNT(id) FROM $table_tickets WHERE status = 'answered'")),
            'closed'   => intval($wpdb->get_var("SELECT COUNT(id) FROM $table_tickets WHERE status = 'closed'"))
        ];

        $new_html = '';
        $max_id = $last_msg_id;

        if ($active_ticket_id && $last_msg_id) {
            $new_msgs = $wpdb->get_results($wpdb->prepare("
                SELECT * FROM $table_messages 
                WHERE ticket_id = %d AND id > %d 
                ORDER BY id ASC
            ", $active_ticket_id, $last_msg_id));

            foreach ($new_msgs as $msg) {
                $attachments = !empty($msg->attachments) ? json_decode($msg->attachments, true) : [];
                $new_html .= self::render_message_html([
                    'id'               => $msg->id,
                    'sender_type'      => $msg->sender_type,
                    'sender_name'      => $msg->sender_name,
                    'message'          => $msg->message,
                    'attachments'      => $attachments,
                    'created_at'       => $msg->created_at,
                    'is_internal_note' => $msg->is_internal_note
                ], false);
                if ($msg->id > $max_id) {
                    $max_id = $msg->id;
                }
            }
        }

        wp_send_json_success([
            'stats'           => $stats,
            'new_html'        => $new_html,
            'last_message_id' => $max_id
        ]);
    }

    /**
     * File Upload Handler
     */
    private static function handle_file_uploads() {
        if (empty($_FILES['attachments']) || empty($_FILES['attachments']['name'][0])) {
            return [];
        }

        require_once(ABSPATH . 'wp-admin/includes/file.php');
        require_once(ABSPATH . 'wp-admin/includes/image.php');

        $max_size_mb = intval(Helper::get_option('ticketing_max_file_size', '10'));
        $max_bytes = $max_size_mb * 1024 * 1024;

        $allowed_mimes = [
            'jpg|jpeg|jpe' => 'image/jpeg',
            'png'          => 'image/png',
            'webp'         => 'image/webp',
            'pdf'          => 'application/pdf',
            'zip'          => 'application/zip',
            'rar'          => 'application/x-rar-compressed'
        ];

        $uploaded = [];
        $files = $_FILES['attachments'];
        $count = count($files['name']);

        for ($i = 0; $i < $count; $i++) {
            if ($files['error'][$i] !== UPLOAD_ERR_OK) {
                continue;
            }

            if ($files['size'][$i] > $max_bytes) {
                return new \WP_Error('file_too_large', sprintf(__('حجم فایل %s بیشتر از حد مجاز (%s مگابایت) است.', 'dakhl'), esc_html($files['name'][$i]), $max_size_mb));
            }

            $file_array = [
                'name'     => $files['name'][$i],
                'type'     => $files['type'][$i],
                'tmp_name' => $files['tmp_name'][$i],
                'error'    => $files['error'][$i],
                'size'     => $files['size'][$i]
            ];

            $upload = wp_handle_upload($file_array, [
                'test_form' => false,
                'mimes'     => $allowed_mimes
            ]);

            if (isset($upload['error'])) {
                return new \WP_Error('upload_error', $upload['error']);
            }

            $ext = strtolower(pathinfo($file_array['name'], PATHINFO_EXTENSION));
            $is_img = in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']);

            $uploaded[] = [
                'url'      => $upload['url'],
                'name'     => $file_array['name'],
                'size_fmt' => size_format($file_array['size']),
                'is_image' => $is_img
            ];
        }

        return $uploaded;
    }

    /**
     * Render Single Message HTML (Shared between Ajax and Templates)
     */
    public static function render_message_html($msg, $is_customer_view = true) {
        $id          = $msg['id'] ?? 0;
        $sender_type = $msg['sender_type'] ?? 'user';
        $sender_name = $msg['sender_name'] ?? '';
        $message     = $msg['message'] ?? '';
        $attachments = $msg['attachments'] ?? [];
        $created_at  = $msg['created_at'] ?? '';
        $is_internal = !empty($msg['is_internal_note']);
        $time_str    = Ticketing::time_ago($created_at);

        if ($sender_type === 'system') {
            return sprintf(
                '<div class="dakhl-tk-msg-row system-msg" data-id="%d"><div class="dakhl-tk-system-pill">%s <span class="time">%s</span></div></div>',
                $id,
                esc_html($message),
                esc_html($time_str)
            );
        }

        // Hide internal notes from customer view
        if ($is_internal && $is_customer_view) {
            return '';
        }

        $row_class = 'dakhl-tk-msg-row ';
        if ($is_internal) {
            $row_class .= 'internal-note';
        } elseif ($is_customer_view) {
            $row_class .= ($sender_type === 'user') ? 'from-me' : 'from-them';
        } else {
            // Admin View
            $row_class .= ($sender_type === 'admin') ? 'from-me' : 'from-them';
        }

        $avatar_char = (!empty($sender_name)) ? mb_substr(trim($sender_name), 0, 1, 'UTF-8') : '';
        $role_badge = '';
        if ($sender_type === 'admin') {
            $role_badge = '<span class="dakhl-tk-role-badge">' . esc_html__('پشتیبان', 'dakhl') . '</span>';
        } elseif ($is_internal) {
            $role_badge = '<span class="dakhl-tk-role-badge internal">' . esc_html__('یادداشت محرمانه همکاران', 'dakhl') . '</span>';
        }

        // Render Attachments
        $attach_html = '';
        if (!empty($attachments) && is_array($attachments)) {
            $attach_html .= '<div class="dakhl-tk-attachments-grid">';
            foreach ($attachments as $att) {
                $att_url  = esc_url($att['url'] ?? '#');
                $att_name = esc_html($att['name'] ?? 'فایل');
                $att_size = esc_html($att['size_fmt'] ?? '');
                $is_img   = !empty($att['is_image']);

                if ($is_img) {
                    $attach_html .= sprintf(
                        '<a href="%s" target="_blank" class="dakhl-tk-attach-img" title="%s"><img src="%s" alt="%s"></a>',
                        $att_url, $att_name, $att_url, $att_name
                    );
                } else {
                    $attach_html .= sprintf(
                        '<a href="%s" download class="dakhl-tk-attach-file"><span class="icon"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21.44 11.05l-9.19 9.19a6 6 0 0 1-8.49-8.49l9.19-9.19a4 4 0 0 1 5.66 5.66l-9.2 9.19a2 2 0 0 1-2.83-2.83l8.49-8.48"/></svg></span><div class="meta"><span class="name">%s</span><span class="size">%s</span></div></a>',
                        $att_url, $att_name, $att_size
                    );
                }
            }
            $attach_html .= '</div>';
        }

        ob_start();
        ?>
        <div class="<?php echo esc_attr($row_class); ?>" data-id="<?php echo esc_attr($id); ?>">
            <div class="dakhl-tk-avatar">
                <?php if (!empty($avatar_char)) : ?>
                    <?php echo esc_html($avatar_char); ?>
                <?php else : ?>
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                <?php endif; ?>
            </div>
            <div class="dakhl-tk-bubble-wrap">
                <div class="dakhl-tk-bubble-meta">
                    <span class="sender"><?php echo esc_html($sender_name); ?></span>
                    <?php echo $role_badge; ?>
                    <span class="time"><?php echo esc_html($time_str); ?></span>
                </div>
                <div class="dakhl-tk-bubble">
                    <div class="text"><?php echo nl2br(esc_html($message)); ?></div>
                    <?php echo $attach_html; ?>
                </div>
            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    /**
     * Send email notifications
     */
    private static function maybe_notify_admin_new_ticket($ticket_id, $ticket_number, $subject, $message, $user) {
        if (Helper::get_option('ticketing_notify_admin', '1') !== '1') {
            return;
        }

        $admin_email = get_option('admin_email');
        $site_name   = get_bloginfo('name');
        $subject_mail= sprintf(__('[%s] تیکت جدید: %s (#%s)', 'dakhl'), $site_name, $subject, $ticket_number);
        $manage_url  = admin_url('admin.php?page=dakhl-tickets&ticket_id=' . $ticket_id);

        $body = sprintf(
            __("سلام مدیر عزیز،\n\nیک تیکت جدید توسط %s (%s) ثبت گردید.\n\nشماره تیکت: %s\nموضوع: %s\n\nمتن پیام:\n%s\n\nبرای مشاهده و پاسخگویی به لینک زیر مراجعه نمایید:\n%s\n\nبا احترام،\nتیم پشتیبانی %s", 'dakhl'),
            $user->display_name,
            $user->user_email,
            $ticket_number,
            $subject,
            $message,
            $manage_url,
            $site_name
        );

        wp_mail($admin_email, $subject_mail, $body);
    }

    private static function maybe_notify_user_reply($ticket, $message) {
        if (Helper::get_option('ticketing_notify_user', '1') !== '1') {
            return;
        }

        if (empty($ticket->user_email)) {
            return;
        }

        $site_name    = get_bloginfo('name');
        $subject_mail = sprintf(__('پاسخ جدید برای تیکت %s (#%s) در %s', 'dakhl'), $ticket->subject, $ticket->ticket_number, $site_name);
        $view_url     = add_query_arg(['ticket_id' => $ticket->id], wc_get_account_endpoint_url(Ticketing::ENDPOINT));

        $body = sprintf(
            __("سلام %s عزیز،\n\nپاسخ جدیدی برای تیکت شما با شماره #%s ثبت گردید.\n\nمتن پاسخ پشتیبان:\n%s\n\nجهت مشاهده کامل گفتگو و ارسال پاسخ به لینک زیر مراجعه نمایید:\n%s\n\nبا احترام،\n%s", 'dakhl'),
            $ticket->user_name,
            $ticket->ticket_number,
            $message,
            $view_url,
            $site_name
        );

        wp_mail($ticket->user_email, $subject_mail, $body);
    }
}
