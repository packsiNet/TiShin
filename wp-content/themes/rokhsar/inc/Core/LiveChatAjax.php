<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Handles AJAX requests for the Live Chat system (both frontend and admin).
 */
class LiveChatAjax {

    public static function init() {
        // Frontend Actions
        add_action('wp_ajax_dakhl_chat_send', [__CLASS__, 'user_send_message']);
        add_action('wp_ajax_nopriv_dakhl_chat_send', [__CLASS__, 'user_send_message']);

        add_action('wp_ajax_dakhl_chat_register_lead', [__CLASS__, 'user_register_lead']);
        add_action('wp_ajax_nopriv_dakhl_chat_register_lead', [__CLASS__, 'user_register_lead']);

        add_action('wp_ajax_dakhl_chat_send_voice', [__CLASS__, 'user_send_voice']);
        add_action('wp_ajax_nopriv_dakhl_chat_send_voice', [__CLASS__, 'user_send_voice']);
        
        add_action('wp_ajax_dakhl_chat_poll', [__CLASS__, 'user_poll_messages']);
        add_action('wp_ajax_nopriv_dakhl_chat_poll', [__CLASS__, 'user_poll_messages']);

        // Admin Actions
        add_action('wp_ajax_dakhl_admin_chat_sessions', [__CLASS__, 'admin_get_sessions']);
        add_action('wp_ajax_dakhl_admin_chat_messages', [__CLASS__, 'admin_get_messages']);
        add_action('wp_ajax_dakhl_admin_chat_send', [__CLASS__, 'admin_send_message']);
        add_action('wp_ajax_dakhl_admin_chat_send_voice', [__CLASS__, 'admin_send_voice']);
        add_action('wp_ajax_dakhl_admin_chat_delete', [__CLASS__, 'admin_delete_session']);
        add_action('wp_ajax_dakhl_admin_chat_clear_all', [__CLASS__, 'admin_clear_all']);
    }

    /**
     * User registers name and phone before starting chat
     */
    public static function user_register_lead() {
        check_ajax_referer('dakhl_chat_nonce', 'nonce');

        global $wpdb;
        $token = sanitize_text_field($_POST['session_token'] ?? '');
        $name  = sanitize_text_field($_POST['user_name'] ?? '');
        $phone = sanitize_text_field($_POST['user_phone'] ?? '');

        if (empty($token) || empty($name) || empty($phone)) {
            wp_send_json_error(['message' => 'لطفاً نام و شماره همراه خود را به درستی وارد نمایید.']);
        }

        $session_table = LiveChatDB::get_table('sessions');
        $session = $wpdb->get_row($wpdb->prepare("SELECT id FROM $session_table WHERE session_token = %s", $token));

        $user_id = is_user_logged_in() ? get_current_user_id() : 0;
        $now = current_time('mysql');

        if (!$session) {
            $wpdb->insert($session_table, [
                'session_token' => $token,
                'user_id'       => $user_id,
                'user_name'     => $name,
                'user_phone'    => $phone,
                'status'        => 'open',
                'created_at'    => $now,
                'updated_at'    => $now
            ]);
            $session_id = $wpdb->insert_id;
        } else {
            $session_id = $session->id;
            $wpdb->update($session_table, [
                'user_name'  => $name,
                'user_phone' => $phone,
                'updated_at' => $now,
                'status'     => 'open'
            ], ['id' => $session_id]);
        }

        wp_send_json_success([
            'session_id' => $session_id,
            'user_name'  => $name,
            'user_phone' => $phone
        ]);
    }

    /**
     * User sends a text message from frontend
     */
    public static function user_send_message() {
        check_ajax_referer('dakhl_chat_nonce', 'nonce');
        
        global $wpdb;
        $msg_text = sanitize_textarea_field($_POST['message'] ?? '');
        $token    = sanitize_text_field($_POST['session_token'] ?? '');
        $name     = sanitize_text_field($_POST['user_name'] ?? '');
        $phone    = sanitize_text_field($_POST['user_phone'] ?? '');

        if (empty($msg_text) || empty($token)) {
            wp_send_json_error(['message' => 'پیام نمی‌تواند خالی باشد.']);
        }

        $session_table = LiveChatDB::get_table('sessions');
        $msg_table     = LiveChatDB::get_table('messages');

        // Check if session exists
        $session = $wpdb->get_row($wpdb->prepare("SELECT id, user_name, user_phone FROM $session_table WHERE session_token = %s", $token));
        $now = current_time('mysql');
        
        if (!$session) {
            $user_id = is_user_logged_in() ? get_current_user_id() : 0;
            if (empty($name) && is_user_logged_in()) {
                $user = wp_get_current_user();
                $name = $user->display_name;
            }
            if (empty($name)) {
                $name = 'کاربر مهمان';
            }
            
            $wpdb->insert($session_table, [
                'session_token' => $token,
                'user_id'       => $user_id,
                'user_name'     => $name,
                'user_phone'    => $phone,
                'status'        => 'open',
                'created_at'    => $now,
                'updated_at'    => $now
            ]);
            $session_id = $wpdb->insert_id;
        } else {
            $session_id = $session->id;
            $update_data = [
                'updated_at' => $now,
                'status'     => 'open'
            ];
            if (!empty($name)) {
                $update_data['user_name'] = $name;
            }
            if (!empty($phone)) {
                $update_data['user_phone'] = $phone;
            }
            $wpdb->update($session_table, $update_data, ['id' => $session_id]);
        }

        // Insert message
        $wpdb->insert($msg_table, [
            'session_id'     => $session_id,
            'sender_type'    => 'user',
            'message_type'   => 'text',
            'message'        => $msg_text,
            'attachment_url' => null,
            'duration'       => 0,
            'is_read'        => 0,
            'created_at'     => $now
        ]);
        $msg_id = $wpdb->insert_id;

        wp_send_json_success([
            'id'           => $msg_id,
            'session_id'   => $session_id,
            'message'      => $msg_text,
            'message_type' => 'text',
            'sender_type'  => 'user',
            'created_at'   => $now
        ]);
    }

    /**
     * User sends a voice audio message from frontend
     */
    public static function user_send_voice() {
        check_ajax_referer('dakhl_chat_nonce', 'nonce');

        global $wpdb;
        $token    = sanitize_text_field($_POST['session_token'] ?? '');
        $duration = intval($_POST['duration'] ?? 0);
        $name     = sanitize_text_field($_POST['user_name'] ?? '');
        $phone    = sanitize_text_field($_POST['user_phone'] ?? '');

        if (empty($token) || empty($_FILES['voice_file'])) {
            wp_send_json_error(['message' => 'فایل صوتی نامعتبر است.']);
        }

        $session_table = LiveChatDB::get_table('sessions');
        $msg_table     = LiveChatDB::get_table('messages');

        $session = $wpdb->get_row($wpdb->prepare("SELECT id FROM $session_table WHERE session_token = %s", $token));
        $now = current_time('mysql');

        if (!$session) {
            $user_id = is_user_logged_in() ? get_current_user_id() : 0;
            if (empty($name)) $name = 'کاربر مهمان';
            $wpdb->insert($session_table, [
                'session_token' => $token,
                'user_id'       => $user_id,
                'user_name'     => $name,
                'user_phone'    => $phone,
                'status'        => 'open',
                'created_at'    => $now,
                'updated_at'    => $now
            ]);
            $session_id = $wpdb->insert_id;
        } else {
            $session_id = $session->id;
            $wpdb->update($session_table, ['updated_at' => $now, 'status' => 'open'], ['id' => $session_id]);
        }

        // Handle audio file upload safely
        $upload_res = self::handle_audio_upload($_FILES['voice_file']);
        if (is_wp_error($upload_res)) {
            wp_send_json_error(['message' => $upload_res->get_error_message()]);
        }

        $voice_url = $upload_res['url'];

        // Insert message
        $wpdb->insert($msg_table, [
            'session_id'     => $session_id,
            'sender_type'    => 'user',
            'message_type'   => 'voice',
            'message'        => '🎤 پیام صوتی',
            'attachment_url' => $voice_url,
            'duration'       => $duration,
            'is_read'        => 0,
            'created_at'     => $now
        ]);
        $msg_id = $wpdb->insert_id;

        wp_send_json_success([
            'id'             => $msg_id,
            'session_id'     => $session_id,
            'message'        => '🎤 پیام صوتی',
            'message_type'   => 'voice',
            'attachment_url' => $voice_url,
            'duration'       => $duration,
            'sender_type'    => 'user',
            'created_at'     => $now
        ]);
    }

    /**
     * Helper to safely upload voice recordings
     */
    private static function handle_audio_upload($file) {
        if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return new \WP_Error('upload_err', 'خطا در بارگذاری فایل صوتی.');
        }

        // Max file size: 8MB
        if ($file['size'] > 8 * 1024 * 1024) {
            return new \WP_Error('size_limit', 'حجم فایل صوتی بیش از حد مجاز (۸ مگابایت) است.');
        }

        // Allowed audio extensions & mime types
        $allowed_mimes = [
            'webm' => 'audio/webm',
            'ogg'  => 'audio/ogg',
            'oga'  => 'audio/ogg',
            'mp3'  => 'audio/mpeg',
            'm4a'  => 'audio/mp4',
            'wav'  => 'audio/wav',
            'aac'  => 'audio/aac'
        ];

        $file_name = sanitize_file_name($file['name']);
        $file_ext  = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
        if (empty($file_ext) || !array_key_exists($file_ext, $allowed_mimes)) {
            $file_ext = 'webm';
        }

        $upload_dir = wp_upload_dir();
        $target_dir = $upload_dir['basedir'] . '/dakhl-chat-voice';
        $target_url = $upload_dir['baseurl'] . '/dakhl-chat-voice';

        if (!file_exists($target_dir)) {
            wp_mkdir_p($target_dir);
            // Protect directory against PHP script execution
            @file_put_contents($target_dir . '/index.php', '<?php // Silence is golden');
            @file_put_contents($target_dir . '/.htaccess', "<Files *>\nOrder Deny,Allow\nAllow from all\n</Files>\n<FilesMatch \"\.(php|phtml|php3|php4|php5|pl|py|jsp|asp|sh|cgi)$\">\nDeny from all\n</FilesMatch>");
        }

        $unique_name = 'voice_' . wp_generate_password(12, false) . '_' . time() . '.' . $file_ext;
        $target_file = $target_dir . '/' . $unique_name;

        if (!move_uploaded_file($file['tmp_name'], $target_file)) {
            return new \WP_Error('move_err', 'ذخیره‌سازی فایل صوتی روی سرور با شکست مواجه شد.');
        }

        return [
            'file' => $target_file,
            'url'  => $target_url . '/' . $unique_name
        ];
    }

    /**
     * User polls for new messages from admin
     */
    public static function user_poll_messages() {
        check_ajax_referer('dakhl_chat_nonce', 'nonce');
        
        global $wpdb;
        $token   = sanitize_text_field($_POST['session_token'] ?? '');
        $last_id = intval($_POST['last_id'] ?? 0);

        if (empty($token)) {
            wp_send_json_error(['message' => 'توکن نامعتبر است.']);
        }

        $session_table = LiveChatDB::get_table('sessions');
        $msg_table     = LiveChatDB::get_table('messages');

        $session_id = $wpdb->get_var($wpdb->prepare("SELECT id FROM $session_table WHERE session_token = %s", $token));
        
        if (!$session_id) {
            wp_send_json_success([]);
        }

        // Get messages newer than last_id
        $messages = $wpdb->get_results($wpdb->prepare("
            SELECT id, message, message_type, attachment_url, duration, created_at, sender_type 
            FROM $msg_table 
            WHERE session_id = %d AND id > %d
            ORDER BY id ASC
        ", $session_id, $last_id));

        wp_send_json_success($messages ?: []);
    }

    /**
     * Admin gets list of sessions with search
     */
    public static function admin_get_sessions() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'عدم دسترسی']);
        }

        global $wpdb;
        $session_table = LiveChatDB::get_table('sessions');
        $msg_table     = LiveChatDB::get_table('messages');
        $search        = sanitize_text_field($_POST['search'] ?? '');

        $where = "1=1";
        if (!empty($search)) {
            $like = '%' . $wpdb->esc_like($search) . '%';
            $where .= $wpdb->prepare(" AND (s.user_name LIKE %s OR s.user_phone LIKE %s OR EXISTS(SELECT 1 FROM $msg_table WHERE session_id = s.id AND message LIKE %s))", $like, $like, $like);
        }

        // Fetch sessions with latest message preview, phone, and unread count
        $sessions = $wpdb->get_results("
            SELECT s.*, 
                   (SELECT message FROM $msg_table WHERE session_id = s.id ORDER BY id DESC LIMIT 1) as last_msg,
                   (SELECT message_type FROM $msg_table WHERE session_id = s.id ORDER BY id DESC LIMIT 1) as last_msg_type,
                   (SELECT created_at FROM $msg_table WHERE session_id = s.id ORDER BY id DESC LIMIT 1) as last_msg_time,
                   (SELECT COUNT(*) FROM $msg_table WHERE session_id = s.id AND is_read = 0 AND sender_type = 'user') as unread_count
            FROM $session_table s
            WHERE $where
            ORDER BY s.updated_at DESC
            LIMIT 100
        ");

        wp_send_json_success($sessions ?: []);
    }

    /**
     * Admin gets messages for a specific session
     */
    public static function admin_get_messages() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'عدم دسترسی']);
        }

        global $wpdb;
        $session_id = intval($_POST['session_id'] ?? 0);
        $last_id    = intval($_POST['last_id'] ?? 0);
        
        $msg_table = LiveChatDB::get_table('messages');
        
        // Mark user messages as read
        $wpdb->update($msg_table, ['is_read' => 1], ['session_id' => $session_id, 'sender_type' => 'user', 'is_read' => 0]);

        if ($last_id > 0) {
            $messages = $wpdb->get_results($wpdb->prepare("
                SELECT id, message, message_type, attachment_url, duration, created_at, sender_type 
                FROM $msg_table 
                WHERE session_id = %d AND id > %d
                ORDER BY id ASC
            ", $session_id, $last_id));
        } else {
            $messages = $wpdb->get_results($wpdb->prepare("
                SELECT id, message, message_type, attachment_url, duration, created_at, sender_type 
                FROM $msg_table 
                WHERE session_id = %d 
                ORDER BY id ASC
            ", $session_id));
        }

        wp_send_json_success($messages ?: []);
    }

    /**
     * Admin sends a text message
     */
    public static function admin_send_message() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'عدم دسترسی']);
        }
        
        global $wpdb;
        $session_id = intval($_POST['session_id'] ?? 0);
        $msg_text   = sanitize_textarea_field($_POST['message'] ?? '');

        if ($session_id <= 0 || empty($msg_text)) {
            wp_send_json_error(['message' => 'پیام نامعتبر است.']);
        }

        $session_table = LiveChatDB::get_table('sessions');
        $msg_table     = LiveChatDB::get_table('messages');
        $now = current_time('mysql');

        $wpdb->insert($msg_table, [
            'session_id'     => $session_id,
            'sender_type'    => 'admin',
            'message_type'   => 'text',
            'message'        => $msg_text,
            'attachment_url' => null,
            'duration'       => 0,
            'is_read'        => 1,
            'created_at'     => $now
        ]);
        $msg_id = $wpdb->insert_id;

        // Update session timestamp
        $wpdb->update($session_table, ['updated_at' => $now], ['id' => $session_id]);

        wp_send_json_success([
            'id'           => $msg_id,
            'session_id'   => $session_id,
            'message'      => $msg_text,
            'message_type' => 'text',
            'sender_type'  => 'admin',
            'created_at'   => $now
        ]);
    }

    /**
     * Admin sends a voice message
     */
    public static function admin_send_voice() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'عدم دسترسی']);
        }

        global $wpdb;
        $session_id = intval($_POST['session_id'] ?? 0);
        $duration   = intval($_POST['duration'] ?? 0);

        if ($session_id <= 0 || empty($_FILES['voice_file'])) {
            wp_send_json_error(['message' => 'فایل صوتی نامعتبر است.']);
        }

        $upload_res = self::handle_audio_upload($_FILES['voice_file']);
        if (is_wp_error($upload_res)) {
            wp_send_json_error(['message' => $upload_res->get_error_message()]);
        }

        $session_table = LiveChatDB::get_table('sessions');
        $msg_table     = LiveChatDB::get_table('messages');
        $now = current_time('mysql');

        $voice_url = $upload_res['url'];

        $wpdb->insert($msg_table, [
            'session_id'     => $session_id,
            'sender_type'    => 'admin',
            'message_type'   => 'voice',
            'message'        => '🎤 پیام صوتی',
            'attachment_url' => $voice_url,
            'duration'       => $duration,
            'is_read'        => 1,
            'created_at'     => $now
        ]);
        $msg_id = $wpdb->insert_id;

        $wpdb->update($session_table, ['updated_at' => $now], ['id' => $session_id]);

        wp_send_json_success([
            'id'             => $msg_id,
            'session_id'     => $session_id,
            'message'        => '🎤 پیام صوتی',
            'message_type'   => 'voice',
            'attachment_url' => $voice_url,
            'duration'       => $duration,
            'sender_type'    => 'admin',
            'created_at'     => $now
        ]);
    }

    /**
     * Admin deletes a specific session and its messages
     */
    public static function admin_delete_session() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'عدم دسترسی']);
        }

        global $wpdb;
        $session_id = intval($_POST['session_id'] ?? 0);

        if ($session_id <= 0) {
            wp_send_json_error(['message' => 'شناسه نامعتبر است.']);
        }

        $session_table = LiveChatDB::get_table('sessions');
        $msg_table     = LiveChatDB::get_table('messages');

        $wpdb->delete($msg_table, ['session_id' => $session_id]);
        $wpdb->delete($session_table, ['id' => $session_id]);

        wp_send_json_success(['message' => 'گفتگو با موفقیت حذف شد.']);
    }

    /**
     * Admin clears all sessions
     */
    public static function admin_clear_all() {
        if (!current_user_can('manage_options')) {
            wp_send_json_error(['message' => 'عدم دسترسی']);
        }

        global $wpdb;
        $session_table = LiveChatDB::get_table('sessions');
        $msg_table     = LiveChatDB::get_table('messages');

        $wpdb->query("TRUNCATE TABLE $msg_table");
        $wpdb->query("TRUNCATE TABLE $session_table");

        wp_send_json_success(['message' => 'تمامی گفتگوها پاک شدند.']);
    }
}

