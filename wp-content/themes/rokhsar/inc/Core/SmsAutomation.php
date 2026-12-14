<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * سامانه اتوماسیون هوشمند پیامکی قالب دخل و رخسار
 * مدیریت و ارسال خودکار پیامک‌های رویدادهای مشتری و مدیر
 */
class SmsAutomation {

    public static function init() {
        // رویدادهای مربوط به سفارش‌های ووکامرس
        add_action('woocommerce_thankyou', [__CLASS__, 'on_order_placed'], 20, 1);
        add_action('woocommerce_order_status_changed', [__CLASS__, 'on_order_status_changed'], 20, 4);

        // رویدادهای انبارداری و موجودی
        add_action('woocommerce_low_stock', [__CLASS__, 'on_low_stock'], 20, 1);
        add_action('woocommerce_no_stock', [__CLASS__, 'on_no_stock'], 20, 1);

        // رویداد ثبت نام کاربر
        add_action('user_register', [__CLASS__, 'on_user_registered'], 20, 1);

        // قلاب‌های اختصاصی قالب دخل
        add_action('dakhl_post_tracking_code_saved', [__CLASS__, 'on_tracking_code_saved'], 20, 3);
        add_action('dakhl_ticket_replied_by_admin', [__CLASS__, 'on_ticket_replied_by_admin'], 20, 2);
        add_action('dakhl_ticket_created_by_user', [__CLASS__, 'on_ticket_created_by_user'], 20, 3);
    }

    /**
     * دریافت لیست شماره‌های مدیران سایت
     */
    public static function get_admin_phones() {
        $raw = Helper::get_option('sms_admin_phones', '');
        if (empty($raw)) {
            return [];
        }

        $parts = preg_split('/[\s,]+/', $raw);
        $phones = [];
        foreach ($parts as $p) {
            $norm = SmsGateways::normalize_phone($p);
            if (!empty($norm) && strlen($norm) >= 10) {
                $phones[] = $norm;
            }
        }
        return array_unique($phones);
    }

    /**
     * دریافت متن پیش‌فرض فارسی برای هر رویداد پیامکی
     */
    public static function get_default_message_template($event_key) {
        $defaults = [
            'customer_order_placed' => 'سلام {نام} عزیز، سفارش شما به شماره {شماره_سفارش} با مبلغ {مبلغ} تومان در {نام_سایت} ثبت گردید و در نوبت بررسی قرار گرفت. با تشکر از خرید شما.',
            'customer_order_processing' => 'سلام {نام} عزیز، پرداخت سفارش {شماره_سفارش} با موفقیت تایید شد و هم‌اکنون در مرحله پردازش و آماده‌سازی مرسوله قرار دارد.',
            'customer_order_completed' => '{نام} گرامی، سفارش شماره {شماره_سفارش} شما آماده و تحویل شد. از اعتماد و خرید شما بسیار سپاسگزاریم.',
            'customer_order_cancelled' => '{نام} گرامی، سفارش شماره {شماره_سفارش} لغو شد. در صورتی که وجهی کسر شده باشد ظرف ۷۲ ساعت به حساب شما بازخواهد گشت.',
            'customer_order_shipped' => 'سلام {نام} عزیز، بسته سفارش شما به شماره {شماره_سفارش} به پست تحویل شد. کد رهگیری مرسوله: {کد_رهگیری}',
            'customer_ticket_reply' => 'سلام {نام} گرامی، پاسخ جدیدی برای تیکت پشتیبانی شماره {شماره_تیکت} با موضوع «{موضوع}» ثبت شد. لطفاً به بخش تیکت‌های خود در سایت مراجعه نمایید.',
            'customer_welcome_register' => 'سلام {نام} گرامی، عضویت شما در {نام_سایت} با موفقیت انجام شد. از همراهی شما خرسندیم.',
            'admin_order_placed' => 'مدیر گرامی، سفارش جدید شماره {شماره_سفارش} به مبلغ {مبلغ} تومان توسط {نام} ثبت شد. لطفاً جهت آماده‌سازی بررسی فرمایید.',
            'admin_ticket_created' => 'مدیر گرامی، تیکت پشتیبانی جدیدی با شناسه {شماره_تیکت} و موضوع «{موضوع}» توسط {نام} ارسال شد. لطفاً پاسخ دهید.',
            'admin_low_stock' => 'هشدار انبارداری: موجودی کالای «{نام_کالا}» کاهش یافته و تنها {موجودی} عدد در انبار باقی مانده است.',
            'admin_no_stock' => 'هشدار انبارداری: موجودی کالای «{نام_کالا}» به اتمام رسید و در سایت ناموجود شد.',
        ];

        return isset($defaults[$event_key]) ? $defaults[$event_key] : '';
    }

    /**
     * جایگزینی متغیرهای فارسی در متن قالب پیامک
     */
    public static function format_message_text($template, $variables = []) {
        if (empty($template)) {
            return '';
        }

        $replace_pairs = [];
        foreach ($variables as $key => $val) {
            if ($key === '_tokens' || is_array($val)) {
                continue;
            }
            $val_str = (string)$val;
            $k = trim($key, '%{} ');
            $replace_pairs['{' . $k . '}'] = $val_str;
            $replace_pairs['%' . $k . '%'] = $val_str;
        }

        // متغیرهای فارسی پیش‌فرض
        $aliases = [
            '{نام}'          => isset($variables['name']) ? $variables['name'] : (isset($variables['نام']) ? $variables['نام'] : ''),
            '{شماره_سفارش}' => isset($variables['order_id']) ? $variables['order_id'] : (isset($variables['شماره_سفارش']) ? $variables['شماره_سفارش'] : ''),
            '{مبلغ}'        => isset($variables['total']) ? $variables['total'] : (isset($variables['مبلغ']) ? $variables['مبلغ'] : ''),
            '{کد_رهگیری}'    => isset($variables['tracking_code']) ? $variables['tracking_code'] : (isset($variables['کد_رهگیری']) ? $variables['کد_رهگیری'] : ''),
            '{نام_سایت}'     => isset($variables['site_name']) ? $variables['site_name'] : (isset($variables['نام_سایت']) ? $variables['نام_سایت'] : ''),
            '{موضوع}'       => isset($variables['subject']) ? $variables['subject'] : (isset($variables['موضوع']) ? $variables['موضوع'] : ''),
            '{شماره_تیکت}'   => isset($variables['ticket_number']) ? $variables['ticket_number'] : (isset($variables['شماره_تیکت']) ? $variables['شماره_تیکت'] : ''),
            '{نام_کالا}'     => isset($variables['product_name']) ? $variables['product_name'] : (isset($variables['نام_کالا']) ? $variables['نام_کالا'] : ''),
            '{موجودی}'      => isset($variables['stock_qty']) ? $variables['stock_qty'] : (isset($variables['موجودی']) ? $variables['موجودی'] : ''),
        ];

        foreach ($aliases as $tag => $val) {
            if ($val !== '') {
                $replace_pairs[$tag] = (string)$val;
            }
        }

        return strtr($template, $replace_pairs);
    }

    /**
     * متد مرکزی ارسال رویداد پیامکی با جلوگیری از تکرار
     */
    public static function dispatch_event($event_key, $phone, $variables = [], $role = 'customer') {
        $phone = SmsGateways::normalize_phone($phone);
        if (empty($phone)) {
            return [
                'success' => false,
                'message' => 'شماره تلفن خالی است.'
            ];
        }

        $enabled_option = 'sms_event_' . $event_key . '_enabled';
        $pattern_option = 'sms_event_' . $event_key . '_pattern';
        $text_option    = 'sms_event_' . $event_key . '_text';

        $is_enabled = Helper::get_option($enabled_option, '0');
        if ($is_enabled !== '1') {
            return [
                'success' => false,
                'message' => 'رویداد پیامکی غیرفعال است.'
            ];
        }

        $pattern = trim(Helper::get_option($pattern_option, ''));
        if (empty($pattern)) {
            return [
                'success' => false,
                'message' => 'کد الگوی پیامک (پترن) برای این رویداد تنظیم نشده است.'
            ];
        }

        // پردازش متن کامل پیامک بر اساس متغیرهای فارسی
        $raw_template = Helper::get_option($text_option, '');
        if (empty($raw_template)) {
            $raw_template = self::get_default_message_template($event_key);
        }
        $formatted_text = self::format_message_text($raw_template, $variables);

        // استانداردسازی متغیرها برای درگاه‌های مختلف
        $prepared_vars = self::prepare_variables($variables);

        $provider = SmsGateways::get_active_provider();
        $result   = SmsGateways::send_pattern($phone, $pattern, $prepared_vars, $provider);

        // ثبت در جدول تاریخچه پیامک‌ها همراه با متن کامل ارسالی
        SmsLogDB::insert_log([
            'phone'            => $phone,
            'recipient_role'   => $role,
            'event_key'        => $event_key,
            'provider'         => !empty($result['provider']) ? $result['provider'] : $provider,
            'pattern_code'     => $pattern,
            'message_text'     => $formatted_text,
            'variables'        => $prepared_vars,
            'status'           => !empty($result['success']) ? 'success' : 'error',
            'response_message' => !empty($result['message']) ? $result['message'] : '',
            'tracking_id'      => !empty($result['tracking_id']) ? (string)$result['tracking_id'] : '',
        ]);

        return $result;
    }

    /**
     * استانداردسازی متغیرها، نگاشت فارسی و انگلیسی و توکن‌ها برای درگاه‌ها
     */
    private static function prepare_variables($variables) {
        if (!is_array($variables)) {
            $variables = ['code' => (string)$variables];
        }

        $clean = [];
        $raw_tokens = [];
        foreach ($variables as $key => $val) {
            if ($key === '_tokens') {
                continue;
            }
            if (is_array($val)) {
                continue;
            }
            $k = trim($key, '%{} ');
            $val_str = (string)$val;
            $clean[$k] = $val_str;
            $raw_tokens[] = $val_str;
        }

        // نگاشت متقابل کلیدهای فارسی و انگلیسی
        $map = [
            'name'          => 'نام',
            'order_id'      => 'شماره_سفارش',
            'total'         => 'مبلغ',
            'tracking_code' => 'کد_رهگیری',
            'site_name'     => 'نام_سایت',
            'subject'       => 'موضوع',
            'ticket_number' => 'شماره_تیکت',
            'product_name'  => 'نام_کالا',
            'stock_qty'     => 'موجودی',
        ];

        foreach ($map as $en => $fa) {
            if (isset($clean[$en]) && !isset($clean[$fa])) {
                $clean[$fa] = $clean[$en];
            } elseif (isset($clean[$fa]) && !isset($clean[$en])) {
                $clean[$en] = $clean[$fa];
            }
        }

        // اگر آرایه اختصاصی _tokens از قبل تعیین شده بود، از همان استفاده می‌کنیم
        if (!empty($variables['_tokens']) && is_array($variables['_tokens'])) {
            $clean['_tokens'] = array_values(array_filter($variables['_tokens'], 'is_scalar'));
        } else {
            $clean['_tokens'] = array_values($raw_tokens);
        }

        // افزودن توکن‌های ترتیبی برای کاوه‌نگار و وب‌سرویس‌ها
        if (isset($clean['_tokens'][0]) && !isset($clean['token'])) {
            $clean['token'] = (string)$clean['_tokens'][0];
        }
        if (isset($clean['_tokens'][1]) && !isset($clean['token2'])) {
            $clean['token2'] = (string)$clean['_tokens'][1];
        }
        if (isset($clean['_tokens'][2]) && !isset($clean['token3'])) {
            $clean['token3'] = (string)$clean['_tokens'][2];
        }
        if (isset($clean['_tokens'][3]) && !isset($clean['token10'])) {
            $clean['token10'] = (string)$clean['_tokens'][3];
        }

        return $clean;
    }

    /**
     * استخراج متغیرهای استاندارد از سفارش ووکامرس
     */
    public static function extract_order_variables($order) {
        if (!$order instanceof \WC_Order) {
            return [];
        }

        $order_id = $order->get_order_number() ?: $order->get_id();
        $first_name = $order->get_billing_first_name();
        $last_name  = $order->get_billing_last_name();
        $full_name  = trim($first_name . ' ' . $last_name);
        if (empty($full_name)) {
            $full_name = 'مشتری گرامی';
        }

        $total = number_format((float)$order->get_total());
        $site_name = get_bloginfo('name');
        $status_name = wc_get_order_status_name($order->get_status());
        $tracking_code = PostTracking::get_order_tracking_code($order);

        return [
            'name'          => $full_name,
            'order_id'      => (string)$order_id,
            'total'         => $total,
            'site_name'     => $site_name,
            'tracking_code' => !empty($tracking_code) ? $tracking_code : '---',
            'status'        => $status_name,
            'date'          => wp_date('Y/m/d'),
            '_tokens'       => [
                $full_name,
                (string)$order_id,
                $total,
                $site_name,
            ],
        ];
    }

    /**
     * رویداد ثبت سفارش جدید
     */
    public static function on_order_placed($order_id) {
        if (!$order_id) {
            return;
        }

        $order = wc_get_order($order_id);
        if (!$order) {
            return;
        }

        // بررسی عدم ارسال تکراری پیامک سفارش به مشتری
        $already_sent_customer = $order->get_meta('_dakhl_sms_sent_new_order_customer');
        if (empty($already_sent_customer)) {
            $customer_phone = $order->get_billing_phone();
            if (empty($customer_phone) && $order->get_user_id()) {
                $u = get_userdata($order->get_user_id());
                if ($u && preg_match('/^09[0-9]{9}$/', $u->user_login)) {
                    $customer_phone = $u->user_login;
                }
            }
            if (!empty($customer_phone)) {
                $vars = self::extract_order_variables($order);
                self::dispatch_event('customer_order_placed', $customer_phone, $vars, 'customer');
                $order->update_meta_data('_dakhl_sms_sent_new_order_customer', current_time('mysql'));
                $order->save();
            }
        }

        // بررسی عدم ارسال تکراری پیامک به مدیر
        $already_sent_admin = $order->get_meta('_dakhl_sms_sent_new_order_admin');
        if (empty($already_sent_admin)) {
            $admin_phones = self::get_admin_phones();
            if (!empty($admin_phones)) {
                $vars = self::extract_order_variables($order);
                foreach ($admin_phones as $admin_phone) {
                    self::dispatch_event('admin_order_placed', $admin_phone, $vars, 'admin');
                }
                $order->update_meta_data('_dakhl_sms_sent_new_order_admin', current_time('mysql'));
                $order->save();
            }
        }
    }

    /**
     * رویداد تغییر وضعیت سفارش
     */
    public static function on_order_status_changed($order_id, $old_status, $new_status, $order) {
        if (!$order instanceof \WC_Order) {
            $order = wc_get_order($order_id);
        }
        if (!$order) {
            return;
        }

        $meta_flag = '_dakhl_sms_sent_status_' . $new_status;
        if (!empty($order->get_meta($meta_flag))) {
            return;
        }

        $phone = $order->get_billing_phone();
        if (empty($phone) && $order->get_user_id()) {
            $u = get_userdata($order->get_user_id());
            if ($u && preg_match('/^09[0-9]{9}$/', $u->user_login)) {
                $phone = $u->user_login;
            }
        }

        if (empty($phone)) {
            return;
        }

        $vars = self::extract_order_variables($order);

        // نگاشت وضعیت‌ها به رویدادهای اختصاصی
        switch ($new_status) {
            case 'processing':
                self::dispatch_event('customer_order_processing', $phone, $vars, 'customer');
                break;

            case 'completed':
                self::dispatch_event('customer_order_completed', $phone, $vars, 'customer');
                break;

            case 'cancelled':
            case 'failed':
                self::dispatch_event('customer_order_cancelled', $phone, $vars, 'customer');
                break;
        }

        $order->update_meta_data($meta_flag, current_time('mysql'));
        $order->save();
    }

    /**
     * رویداد ذخیره کد رهگیری پستی مرسوله
     */
    public static function on_tracking_code_saved($order_id, $code, $order) {
        if (empty($code)) {
            return;
        }

        if (!$order instanceof \WC_Order) {
            $order = wc_get_order($order_id);
        }
        if (!$order) {
            return;
        }

        $sent_code = $order->get_meta('_dakhl_sms_sent_tracking_code');
        if ($sent_code === $code) {
            return; // قبلاً برای همین کد ارسال شده
        }

        $phone = $order->get_billing_phone();
        if (empty($phone) && $order->get_user_id()) {
            $u = get_userdata($order->get_user_id());
            if ($u && preg_match('/^09[0-9]{9}$/', $u->user_login)) {
                $phone = $u->user_login;
            }
        }

        if (empty($phone)) {
            return;
        }

        $first_name = $order->get_billing_first_name();
        $last_name  = $order->get_billing_last_name();
        $full_name  = trim($first_name . ' ' . $last_name);
        if (empty($full_name)) {
            $full_name = 'مشتری گرامی';
        }
        $oid = $order->get_order_number() ?: $order->get_id();
        $site_name = get_bloginfo('name');
        $tracking_page_url = home_url('/post-tracking/?code=' . urlencode($code));

        $vars = [
            'name'          => $full_name,
            'order_id'      => (string)$oid,
            'tracking_code' => (string)$code,
            'site_name'     => $site_name,
            'tracking_url'  => $tracking_page_url,
            '_tokens'       => [
                $full_name,
                (string)$oid,
                (string)$code,
                $site_name,
            ],
        ];

        $res = self::dispatch_event('customer_order_shipped', $phone, $vars, 'customer');

        if (!empty($res['success'])) {
            $order->update_meta_data('_dakhl_sms_sent_tracking_code', $code);
            $order->save();
        }
    }

    /**
     * رویداد پاسخ مدیر به تیکت پشتیبانی
     */
    public static function on_ticket_replied_by_admin($ticket, $message) {
        if (!$ticket) {
            return;
        }

        $phone = !empty($ticket->user_phone) ? $ticket->user_phone : '';

        // اگر شماره در تیکت نبود، از متای کاربر یا نام کاربری پیدا می‌کنیم
        if (empty($phone) && !empty($ticket->user_id)) {
            $u = get_userdata($ticket->user_id);
            if ($u && preg_match('/^09[0-9]{9}$/', $u->user_login)) {
                $phone = $u->user_login;
            } else {
                $phone = get_user_meta($ticket->user_id, 'billing_phone', true);
                if (empty($phone)) {
                    $phone = get_user_meta($ticket->user_id, 'mobile', true);
                }
            }
        }

        if (empty($phone)) {
            return;
        }

        $user_name = !empty($ticket->user_name) ? $ticket->user_name : 'کاربر گرامی';
        $ticket_no = (string)$ticket->ticket_number;
        $subject   = (string)$ticket->subject;
        $site_name = get_bloginfo('name');

        $vars = [
            'name'          => $user_name,
            'ticket_number' => $ticket_no,
            'subject'       => $subject,
            'site_name'     => $site_name,
            '_tokens'       => [
                $user_name,
                $ticket_no,
                $subject,
                $site_name,
            ],
        ];

        self::dispatch_event('customer_ticket_reply', $phone, $vars, 'customer');
    }

    /**
     * رویداد ثبت تیکت جدید توسط مشتری
     */
    public static function on_ticket_created_by_user($ticket_id, $ticket_data, $user) {
        $admin_phones = self::get_admin_phones();
        if (empty($admin_phones)) {
            return;
        }

        $user_name = !empty($user->display_name) ? $user->display_name : 'کاربر';
        $ticket_no = !empty($ticket_data['ticket_number']) ? (string)$ticket_data['ticket_number'] : (string)$ticket_id;
        $subject   = !empty($ticket_data['subject']) ? (string)$ticket_data['subject'] : 'پشتیبانی';
        $site_name = get_bloginfo('name');

        $vars = [
            'name'          => $user_name,
            'ticket_number' => $ticket_no,
            'subject'       => $subject,
            'site_name'     => $site_name,
            '_tokens'       => [
                $user_name,
                $ticket_no,
                $subject,
                $site_name,
            ],
        ];

        foreach ($admin_phones as $admin_phone) {
            self::dispatch_event('admin_ticket_created', $admin_phone, $vars, 'admin');
        }
    }

    /**
     * رویداد کاهش موجودی انبار به حداقل
     */
    public static function on_low_stock($product) {
        self::handle_stock_alert($product, 'admin_low_stock');
    }

    /**
     * رویداد اتمام موجودی انبار
     */
    public static function on_no_stock($product) {
        self::handle_stock_alert($product, 'admin_no_stock');
    }

    private static function handle_stock_alert($product, $event_key) {
        if (!$product instanceof \WC_Product) {
            return;
        }

        $admin_phones = self::get_admin_phones();
        if (empty($admin_phones)) {
            return;
        }

        $product_id = $product->get_id();
        $cooldown_key = 'dakhl_stock_sms_cooldown_' . $product_id . '_' . $event_key;

        // محدودیت ارسال هر ۲۴ ساعت یکبار برای هر کالا
        if (get_transient($cooldown_key)) {
            return;
        }

        $pname = $product->get_name();
        $qty   = (string)$product->get_stock_quantity();
        $sname = get_bloginfo('name');

        $vars = [
            'product_name' => $pname,
            'stock_qty'    => $qty,
            'site_name'    => $sname,
            '_tokens'      => [
                $pname,
                $qty,
                $sname,
            ],
        ];

        foreach ($admin_phones as $admin_phone) {
            self::dispatch_event($event_key, $admin_phone, $vars, 'admin');
        }

        set_transient($cooldown_key, 1, 24 * HOUR_IN_SECONDS);
    }

    /**
     * رویداد ثبت‌نام و عضویت کاربر
     */
    public static function on_user_registered($user_id) {
        if (!$user_id) {
            return;
        }

        $user = get_userdata($user_id);
        if (!$user) {
            return;
        }

        $phone = '';
        if (preg_match('/^09[0-9]{9}$/', $user->user_login)) {
            $phone = $user->user_login;
        } else {
            $phone = get_user_meta($user_id, 'billing_phone', true);
            if (empty($phone)) {
                $phone = get_user_meta($user_id, 'mobile', true);
            }
        }

        if (empty($phone)) {
            return;
        }

        $name = !empty($user->display_name) ? $user->display_name : 'همراه گرامی';
        $sname = get_bloginfo('name');

        $vars = [
            'name'      => $name,
            'site_name' => $sname,
            '_tokens'   => [
                $name,
                $sname,
            ],
        ];

        self::dispatch_event('customer_welcome_register', $phone, $vars, 'customer');
    }
}
