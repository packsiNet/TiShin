<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dakhl Theme - Shipping Label & Consignment Builder (چاپ برچسب پستی و بارنامه)
 * 
 * سیستم مستقل و پیشرفته چاپ برچسب پستی استاندارد، تیپاکس و چاپار
 * سازگار با پرینترهای لیبل حرارتی (100x150mm)، لیبل‌های A6 و برگه‌های A5/A4
 *
 * @package Dakhl
 */
class ShippingLabelBuilder {

    /**
     * Initialize hooks and listeners
     */
    public static function init() {
        // HTTP print request listener
        add_action('init', [__CLASS__, 'handle_print_request']);

        // Check if shipping label module is enabled
        if (Helper::get_option('shipping_label_enable', '1') !== '1') {
            return;
        }

        // 1. Order List Actions (Classic & HPOS)
        if (Helper::get_option('shipping_label_btn_order_list', '1') === '1') {
            add_filter('woocommerce_admin_order_actions', [__CLASS__, 'add_order_list_action_btn'], 15, 2);
            add_action('admin_head', [__CLASS__, 'output_admin_order_action_css']);
        }

        // 2. Single Order Page Actions & Meta Box
        if (Helper::get_option('shipping_label_btn_single_order', '1') === '1') {
            add_action('add_meta_boxes', [__CLASS__, 'add_single_order_metabox']);
            add_filter('woocommerce_order_actions', [__CLASS__, 'add_order_actions_menu_item']);
            add_action('woocommerce_order_action_dakhl_print_label', [__CLASS__, 'trigger_order_action_print']);
        }

        // 3. Bulk Actions (Classic & HPOS)
        if (Helper::get_option('shipping_label_btn_bulk_action', '1') === '1') {
            add_filter('bulk_actions-edit-shop_order', [__CLASS__, 'register_bulk_action']);
            add_filter('bulk_actions-woocommerce_page_wc-orders', [__CLASS__, 'register_bulk_action']);
            add_filter('handle_bulk_actions-edit-shop_order', [__CLASS__, 'handle_bulk_action'], 10, 3);
            add_filter('handle_bulk_actions-woocommerce_page_wc-orders', [__CLASS__, 'handle_bulk_action'], 10, 3);
        }
    }

    /**
     * Generate secure URL for printing shipping label
     */
    public static function get_label_url($order_id) {
        return add_query_arg([
            'dakhl_action' => 'print_label',
            'order_id'     => intval($order_id),
            '_wpnonce'     => wp_create_nonce('dakhl_print_label_' . $order_id)
        ], home_url('/'));
    }

    /**
     * Handle HTTP print requests (?dakhl_action=print_label)
     */
    public static function handle_print_request() {
        if (!isset($_GET['dakhl_action']) || $_GET['dakhl_action'] !== 'print_label') {
            return;
        }

        $order_ids = [];
        if (!empty($_GET['order_ids'])) {
            $raw_ids = explode(',', sanitize_text_field($_GET['order_ids']));
            foreach ($raw_ids as $rid) {
                if (intval($rid) > 0) {
                    $order_ids[] = intval($rid);
                }
            }
        } elseif (!empty($_GET['order_id'])) {
            $order_ids[] = intval($_GET['order_id']);
        }

        if (empty($order_ids)) {
            wp_die('شناسه سفارشی برای چاپ برچسب مشخص نشده است.', 'خطای برچسب پستی', ['response' => 400]);
        }

        // Permission and security check
        $is_admin = current_user_can('manage_woocommerce');
        $current_user_id = get_current_user_id();

        foreach ($order_ids as $oid) {
            $order = wc_get_order($oid);
            if (!$order) {
                wp_die('سفارش یافت نشد: #' . esc_html($oid), 'خطا', ['response' => 404]);
            }

            // Customer check if not admin
            if (!$is_admin) {
                $order_customer_id = $order->get_customer_id();
                $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field($_GET['_wpnonce']) : '';
                $valid_nonce = wp_verify_nonce($nonce, 'dakhl_print_label_' . $oid);

                if (!$valid_nonce && ($current_user_id === 0 || $current_user_id !== $order_customer_id)) {
                    wp_die('شما اجازه دسترسی به این برچسب را ندارید.', 'عدم دسترسی', ['response' => 403]);
                }
            }
        }

        // Render the full print-ready label document
        self::render_label_page($order_ids);
        exit;
    }

    /**
     * Render Order List action button (Classic & HPOS)
     */
    public static function add_order_list_action_btn($actions, $order) {
        $order_id = $order->get_id();
        $actions['dakhl_label'] = [
            'url'    => self::get_label_url($order_id),
            'name'   => 'چاپ برچسب پستی',
            'action' => 'dakhl-label-btn',
        ];
        return $actions;
    }

    /**
     * Admin head CSS for Order action icon
     */
    public static function output_admin_order_action_css() {
        echo '<style>
        .wc-action-button-dakhl-label-btn::after {
            content: "\f475" !important;
            font-family: Dashicons !important;
            color: #d97706 !important;
        }
        .wc-action-button-dakhl-label-btn:hover::after {
            color: #b45309 !important;
        }
        </style>';
    }

    /**
     * Single Order Metabox in admin sidebar
     */
    public static function add_single_order_metabox() {
        // If InvoiceBuilder metabox is already active, both buttons are neatly rendered together in one box
        if (Helper::get_option('invoice_enable', '1') === '1' && Helper::get_option('invoice_btn_single_order', '1') === '1') {
            return;
        }

        $screen_ids = ['shop_order'];
        if (function_exists('wc_get_page_screen_id')) {
            $screen_ids[] = wc_get_page_screen_id('shop-order');
        }

        foreach ($screen_ids as $screen) {
            add_meta_box(
                'dakhl_order_label_box',
                'برچسب پستی و بارنامه رخسار',
                [__CLASS__, 'render_single_order_metabox_content'],
                $screen,
                'side',
                'high'
            );
        }
    }

    /**
     * Content of single order sidebar metabox
     */
    public static function render_single_order_metabox_content($post_or_order) {
        $order = ($post_or_order instanceof \WC_Order) ? $post_or_order : wc_get_order($post_or_order->ID);
        if (!$order) {
            return;
        }

        $order_id = $order->get_id();
        $label_url = self::get_label_url($order_id);

        echo '<div style="padding: 4px 0; text-align: center;">';
        echo '<a href="' . esc_url($label_url) . '" target="_blank" class="button" style="background: #f59e0b; border-color: #d97706; color: #ffffff; width: 100%; display: flex; align-items: center; justify-content: center; gap: 6px; height: 36px; font-weight: 700; font-size: 13px;">';
        echo '<span class="dashicons dashicons-tag" style="font-size: 16px; line-height: 20px;"></span> چاپ برچسب پستی';
        echo '</a>';
        echo '</div>';
    }

    /**
     * Add to Order actions dropdown in single order
     */
    public static function add_order_actions_menu_item($actions) {
        $actions['dakhl_print_label'] = 'چاپ برچسب پستی رخسار';
        return $actions;
    }

    /**
     * Trigger print redirect from order action dropdown
     */
    public static function trigger_order_action_print($order) {
        wp_redirect(self::get_label_url($order->get_id()));
        exit;
    }

    /**
     * Register Bulk Action
     */
    public static function register_bulk_action($bulk_actions) {
        $bulk_actions['dakhl_bulk_label'] = 'چاپ برچسب پستی رخسار';
        return $bulk_actions;
    }

    /**
     * Handle Bulk Action redirect
     */
    public static function handle_bulk_action($redirect_to, $doaction, $order_ids) {
        if ($doaction !== 'dakhl_bulk_label' || empty($order_ids)) {
            return $redirect_to;
        }

        $print_url = add_query_arg([
            'dakhl_action' => 'print_label',
            'order_ids'    => implode(',', array_map('intval', $order_ids)),
            '_wpnonce'     => wp_create_nonce('dakhl_label_bulk')
        ], home_url('/'));

        return $print_url;
    }

    /**
     * Convert numbers to Persian digits
     */
    public static function to_persian_digits($num_string) {
        $persian_digits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english_digits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($english_digits, $persian_digits, (string)$num_string);
    }

    /**
     * Convert Gregorian date to Jalali
     */
    public static function format_jalali_date($timestamp) {
        if (function_exists('jdate')) {
            return jdate('Y/m/d', $timestamp);
        }
        if (function_exists('wp_date')) {
            return wp_date('Y/m/d', $timestamp);
        }
        return date('Y/m/d', $timestamp);
    }

    /**
     * Generate pure SVG Code128 barcode
     */
    public static function generate_code128_svg($code, $height = 36) {
        $code = (string)$code;
        if (empty($code)) {
            $code = '1001';
        }

        // Code128 patterns (Subset B)
        $patterns = [
            '212222', '222122', '222221', '121223', '121322', '131222', '122213', '122312', '132212', '221213',
            '221312', '231212', '112232', '122132', '122231', '113222', '123122', '123221', '223211', '221132',
            '221231', '213212', '223112', '312131', '311222', '321122', '321221', '312212', '322112', '322211',
            '212123', '212321', '232121', '111323', '131123', '131321', '112313', '132113', '132311', '211313',
            '231113', '231311', '112133', '112331', '132131', '113123', '113321', '133121', '313121', '211331',
            '231131', '213113', '213311', '213131', '311123', '311321', '331121', '312113', '312311', '332111',
            '314111', '221411', '431111', '111224', '111422', '121124', '121421', '141122', '141221', '112214',
            '112412', '122114', '122411', '142112', '142211', '241211', '221114', '413111', '241112', '134111',
            '111242', '121142', '121241', '114212', '124112', '124211', '411212', '421112', '421211', '212141',
            '214121', '412121', '111143', '111341', '131141', '114113', '114311', '411113', '411311', '113141',
            '114131', '311141', '411131', '211412', '211214', '211232', '2331112'
        ];

        $chars = str_split($code);
        $encoded = [104]; // Start B
        $checksum = 104;

        foreach ($chars as $pos => $char) {
            $val = ord($char) - 32;
            if ($val < 0 || $val > 95) {
                $val = 0;
            }
            $encoded[] = $val;
            $checksum += $val * ($pos + 1);
        }

        $encoded[] = $checksum % 103;
        $encoded[] = 106; // Stop

        $seq = '';
        foreach ($encoded as $val) {
            if (isset($patterns[$val])) {
                $seq .= $patterns[$val];
            }
        }

        $bar_width = 1.35;
        $total_units = 0;
        for ($i = 0; $i < strlen($seq); $i++) {
            $total_units += (int)$seq[$i];
        }

        $svg_width = $total_units * $bar_width;
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 ' . $svg_width . ' ' . $height . '" preserveAspectRatio="none">';

        $x = 0;
        for ($i = 0; $i < strlen($seq); $i++) {
            $width = (int)$seq[$i] * $bar_width;
            if ($i % 2 === 0) {
                $svg .= '<rect x="' . $x . '" y="0" width="' . $width . '" height="' . $height . '" fill="#000000"/>';
            }
            $x += $width;
        }
        $svg .= '</svg>';

        return $svg;
    }

    /**
     * Render the complete HTML shipping label document
     */
    public static function render_label_page($order_ids) {
        $paper_size        = Helper::get_option('shipping_label_paper_size', '100x150');
        $paper_orientation = Helper::get_option('shipping_label_paper_orientation', 'portrait');
        $print_margin      = intval(Helper::get_option('shipping_label_print_margin', '4'));
        $preview_enable    = (Helper::get_option('shipping_label_preview_enable', '1') === '1');

        // Content toggles
        $show_logo            = (Helper::get_option('shipping_label_show_logo', '1') === '1');
        $show_sender_address  = (Helper::get_option('shipping_label_show_sender_address', '1') === '1');
        $show_sender_website  = (Helper::get_option('shipping_label_show_sender_website', '1') === '1');
        $show_payment_method  = (Helper::get_option('shipping_label_show_payment_method', '1') === '1');
        $show_shipping_method = (Helper::get_option('shipping_label_show_shipping_method', '1') === '1');
        $show_order_id        = (Helper::get_option('shipping_label_show_order_id', '1') === '1');
        $show_print_date      = (Helper::get_option('shipping_label_show_print_date', '1') === '1');
        $show_customer_note   = (Helper::get_option('shipping_label_show_customer_note', '1') === '1');
        $show_barcode         = (Helper::get_option('shipping_label_show_barcode', '1') === '1');

        // Sender information (with fallbacks to invoice shop info or site info)
        $sender_name = Helper::get_option('shipping_label_sender_name', '');
        if (empty($sender_name)) {
            $sender_name = Helper::get_option('invoice_shop_name', get_bloginfo('name'));
        }

        $sender_logo = Helper::get_option('shipping_label_sender_logo', '');
        if (empty($sender_logo)) {
            $sender_logo = Helper::get_option('invoice_shop_logo', '');
        }

        $sender_address = Helper::get_option('shipping_label_sender_address', '');
        if (empty($sender_address)) {
            $sender_province = Helper::get_option('invoice_shop_state', '');
            $sender_city     = Helper::get_option('invoice_shop_city', '');
            $raw_addr        = Helper::get_option('invoice_shop_address', '');
            $addr_parts = array_filter([$sender_province, $sender_city, $raw_addr]);
            $sender_address = implode(' - ', $addr_parts);
        }

        $sender_postcode = Helper::get_option('shipping_label_sender_postcode', '');
        if (empty($sender_postcode)) {
            $sender_postcode = Helper::get_option('invoice_shop_postcode', '');
        }

        $sender_email = Helper::get_option('shipping_label_sender_email', '');
        if (empty($sender_email)) {
            $sender_email = Helper::get_option('invoice_shop_email', get_bloginfo('admin_email'));
        }

        $sender_phone = Helper::get_option('shipping_label_sender_phone', '');
        if (empty($sender_phone)) {
            $sender_phone = Helper::get_option('invoice_shop_phone', '');
        }

        $sender_website = Helper::get_option('shipping_label_sender_website', '');
        if (empty($sender_website)) {
            $site_url = home_url('/');
            $clean_site = preg_replace('#^https?://#', '', rtrim($site_url, '/'));
            $sender_website = $clean_site;
        }

        // Today Jalali print date
        $print_date_fa = self::to_persian_digits(self::format_jalali_date(current_time('timestamp')));

        // Page size CSS map
        $page_css_map = [
            '100x150' => '100mm 150mm',
            'A6'      => '105mm 148mm',
            'A5'      => '148mm 210mm',
            'A4'      => '210mm 297mm',
        ];
        $selected_page_size = isset($page_css_map[$paper_size]) ? $page_css_map[$paper_size] : '100mm 150mm';
        if ($paper_orientation === 'landscape') {
            $parts = explode(' ', $selected_page_size);
            if (count($parts) === 2) {
                $selected_page_size = $parts[1] . ' ' . $parts[0];
            }
        }

        $css_url = get_template_directory_uri() . '/assets/css/dakhl-shipping-label-print.css?ver=' . (defined('DAKHL_VERSION') ? DAKHL_VERSION : time());
        ?>
<!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>چاپ برچسب پستی - قالب رخسار</title>
    <link rel="stylesheet" href="<?php echo esc_url($css_url); ?>">
    <style>
        @page {
            size: <?php echo esc_attr($selected_page_size); ?>;
            margin: <?php echo esc_attr($print_margin); ?>mm;
        }
        @media print {
            body {
                padding: <?php echo esc_attr($print_margin); ?>mm !important;
            }
        }
    </style>
</head>
<body>

    <?php if ($preview_enable) : ?>
    <!-- FLOATING SCREEN TOOLBAR -->
    <div class="dakhl-label-toolbar">
        <button type="button" class="dakhl-label-toolbar-btn btn-print" onclick="window.print();">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
            <span>چاپ برچسب</span>
        </button>
        <button type="button" class="dakhl-label-toolbar-btn btn-close" onclick="window.close();">
            <span>بستن</span>
        </button>
    </div>
    <?php endif; ?>

    <div class="dakhl-label-page-wrap">
        <?php 
        foreach ($order_ids as $order_id) :
            $order = wc_get_order($order_id);
            if (!$order) {
                continue;
            }

            // Customer details
            $order_number = $order->get_order_number();
            $order_timestamp = $order->get_date_created() ? $order->get_date_created()->getTimestamp() : current_time('timestamp');
            $order_date_fa = self::to_persian_digits(self::format_jalali_date($order_timestamp));

            // Customer Name
            $customer_name = trim($order->get_formatted_shipping_full_name());
            if (empty($customer_name)) {
                $customer_name = trim($order->get_formatted_billing_full_name());
            }
            if (empty($customer_name)) {
                $customer_name = 'مشتری محترم';
            }

            // Customer Address
            $state_code = $order->get_shipping_state() ? $order->get_shipping_state() : $order->get_billing_state();
            $country_code = $order->get_shipping_country() ? $order->get_shipping_country() : $order->get_billing_country();
            $state_name = $state_code;
            if (function_exists('WC') && WC()->countries && isset(WC()->countries->get_states($country_code)[$state_code])) {
                $state_name = WC()->countries->get_states($country_code)[$state_code];
            }

            $city_name = $order->get_shipping_city() ? $order->get_shipping_city() : $order->get_billing_city();
            $address_1 = $order->get_shipping_address_1() ? $order->get_shipping_address_1() : $order->get_billing_address_1();
            $address_2 = $order->get_shipping_address_2() ? $order->get_shipping_address_2() : $order->get_billing_address_2();

            $full_address_parts = array_filter([$state_name, $city_name, $address_1, $address_2]);
            $full_address = implode(' - ', $full_address_parts);

            // Customer Postcode & Phone
            $postcode = $order->get_shipping_postcode() ? $order->get_shipping_postcode() : $order->get_billing_postcode();
            $phone = $order->get_billing_phone();

            // Customer Note
            $customer_note = $order->get_customer_note();

            // Shipping & Payment Methods
            $shipping_method = $order->get_shipping_method();
            if (empty($shipping_method)) {
                $shipping_method = 'پس کرایه';
            }
            $payment_method = $order->get_payment_method_title();
            if (empty($payment_method)) {
                $payment_method = 'پرداخت آنلاین';
            }

            // Sheet CSS classes
            $sheet_classes = ['dakhl-label-sheet'];
            if ($paper_size === '100x150') {
                $sheet_classes[] = 'paper-100x150';
            } elseif ($paper_size === 'A6') {
                $sheet_classes[] = 'paper-a6';
            } elseif ($paper_size === 'A5') {
                $sheet_classes[] = 'paper-a5';
            } elseif ($paper_size === 'A4') {
                $sheet_classes[] = 'paper-a4';
            }
            if ($paper_orientation === 'landscape') {
                $sheet_classes[] = 'paper-landscape';
            }
        ?>
        <div class="<?php echo esc_attr(implode(' ', $sheet_classes)); ?>">
            <div class="postal-label-card">
                
                <!-- 1. RECIPIENT SECTION (گیرنده) -->
                <div class="label-section-title">گیرنده</div>
                <div class="label-recipient-section">
                    <div class="label-info-row label-address-row">
                        <strong class="label-tag">نشانی:</strong>
                        <span class="label-val"><?php echo esc_html($full_address); ?></span>
                    </div>
                    <div class="label-info-row">
                        <strong class="label-tag">نام کامل:</strong>
                        <span class="label-val"><?php echo esc_html($customer_name); ?></span>
                    </div>
                    <?php if (!empty($postcode)) : ?>
                    <div class="label-info-row">
                        <strong class="label-tag">کد پستی:</strong>
                        <span class="label-val" style="direction: ltr;"><?php echo esc_html($postcode); ?></span>
                    </div>
                    <?php endif; ?>
                    <?php if (!empty($phone)) : ?>
                    <div class="label-info-row">
                        <strong class="label-tag">تلفن:</strong>
                        <span class="label-val" style="direction: ltr;"><?php echo esc_html($phone); ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="label-info-row">
                        <strong class="label-tag">تاریخ سفارش:</strong>
                        <span class="label-val"><?php echo esc_html($order_date_fa); ?></span>
                    </div>
                    <?php if ($show_customer_note && !empty($customer_note)) : ?>
                    <div class="label-info-row">
                        <strong class="label-tag">یادداشت:</strong>
                        <span class="label-val"><?php echo esc_html($customer_note); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($show_barcode) : ?>
                    <!-- BARCODE -->
                    <div class="label-barcode-wrapper">
                        <div class="label-barcode-svg-wrap">
                            <?php echo self::generate_code128_svg($order_number, 36); ?>
                        </div>
                        <div class="label-barcode-code-text"><?php echo esc_html($order_number); ?></div>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- 2. SENDER SECTION (فرستنده) -->
                <div class="label-section-title" style="border-top: 1.8px solid #0f172a;">فرستنده</div>
                <div class="label-sender-section">
                    <div class="label-sender-brand">
                        <?php if ($show_logo && !empty($sender_logo)) : ?>
                            <img src="<?php echo esc_url($sender_logo); ?>" alt="<?php echo esc_attr($sender_name); ?>" class="label-sender-logo">
                        <?php endif; ?>
                        <div class="label-sender-title">
                            <?php echo esc_html($sender_name); ?>
                            <?php if ($show_sender_website && !empty($sender_website)) : ?>
                                | <?php echo esc_html($sender_website); ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if ($show_sender_address && !empty($sender_address)) : ?>
                    <div class="label-info-row label-address-row">
                        <strong class="label-tag">نشانی:</strong>
                        <span class="label-val"><?php echo esc_html($sender_address); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($sender_postcode)) : ?>
                    <div class="label-info-row">
                        <strong class="label-tag">کد پستی:</strong>
                        <span class="label-val" style="direction: ltr;"><?php echo esc_html($sender_postcode); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($sender_email)) : ?>
                    <div class="label-info-row">
                        <strong class="label-tag">ایمیل:</strong>
                        <span class="label-val" style="direction: ltr;"><?php echo esc_html($sender_email); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if (!empty($sender_phone)) : ?>
                    <div class="label-info-row">
                        <strong class="label-tag">تلفن:</strong>
                        <span class="label-val" style="direction: ltr;"><?php echo esc_html($sender_phone); ?></span>
                    </div>
                    <?php endif; ?>

                    <?php if ($show_sender_website && !empty($sender_website)) : ?>
                    <div class="label-info-row">
                        <strong class="label-tag">وب‌سایت:</strong>
                        <span class="label-val" style="direction: ltr;"><?php echo esc_html($sender_website); ?></span>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- 3. FOOTER BAR (روش حمل، پرداخت، شناسه سفارش و تاریخ چاپ) -->
                <div class="label-footer-section">
                    <div class="label-footer-row-1">
                        <?php if ($show_shipping_method) : ?>
                            <div><strong>روش حمل‌ونقل:</strong> <?php echo esc_html($shipping_method); ?></div>
                        <?php endif; ?>

                        <?php if ($show_payment_method) : ?>
                            <div><strong>روش پرداخت:</strong> <?php echo esc_html($payment_method); ?></div>
                        <?php endif; ?>

                        <?php if ($show_order_id) : ?>
                            <div><strong>شناسه سفارش:</strong> <?php echo self::to_persian_digits($order_number); ?></div>
                        <?php endif; ?>
                    </div>
                    <?php if ($show_print_date) : ?>
                    <div class="label-footer-row-2">
                        <div><strong>تاریخ چاپ:</strong> <?php echo esc_html($print_date_fa); ?></div>
                    </div>
                    <?php endif; ?>
                </div>

            </div>
        </div>
        <?php endforeach; ?>
    </div>

</body>
</html>
        <?php
    }
}
