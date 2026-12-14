<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Invoice Builder Pro (فاکتور ساز اختصاصی و رسمی رخسار)
 * 
 * Generates print-ready A4/A5 invoices with native Code128 barcodes,
 * Persian number-to-words conversion, and seamless WooCommerce integration.
 */
class InvoiceBuilder {

    /**
     * Initialize all hooks
     */
    public static function init() {
        // Request listener for printing single or bulk invoices
        add_action('init', [__CLASS__, 'handle_print_request']);

        // Check if invoice module is globally enabled
        if (Helper::get_option('invoice_enable', '1') !== '1') {
            return;
        }

        // 1. Order List Actions (Classic & HPOS)
        if (Helper::get_option('invoice_btn_order_list', '1') === '1') {
            add_filter('woocommerce_admin_order_actions', [__CLASS__, 'add_order_list_action_btn'], 10, 2);
            add_action('admin_head', [__CLASS__, 'output_admin_order_action_css']);
        }

        // 2. Single Order Page Actions & Meta Box
        if (Helper::get_option('invoice_btn_single_order', '1') === '1') {
            add_action('add_meta_boxes', [__CLASS__, 'add_single_order_metabox']);
            add_filter('woocommerce_order_actions', [__CLASS__, 'add_order_actions_menu_item']);
            add_action('woocommerce_order_action_dakhl_print_invoice', [__CLASS__, 'trigger_order_action_print']);
        }

        // 3. Bulk Actions (Classic & HPOS)
        if (Helper::get_option('invoice_btn_bulk_action', '1') === '1') {
            add_filter('bulk_actions-edit-shop_order', [__CLASS__, 'register_bulk_action']);
            add_filter('bulk_actions-woocommerce_page_wc-orders', [__CLASS__, 'register_bulk_action']);
            add_filter('handle_bulk_actions-edit-shop_order', [__CLASS__, 'handle_bulk_action'], 10, 3);
            add_filter('handle_bulk_actions-woocommerce_page_wc-orders', [__CLASS__, 'handle_bulk_action'], 10, 3);
        }

        // 4. Checkout Page: Request Invoice Checkbox
        if (Helper::get_option('invoice_checkout_checkbox', '0') === '1') {
            add_action('woocommerce_review_order_before_submit', [__CLASS__, 'render_checkout_invoice_checkbox']);
            add_action('woocommerce_checkout_update_order_meta', [__CLASS__, 'save_checkout_invoice_request']);
        }

        // 5. Thank You Page Button
        if (Helper::get_option('invoice_btn_thankyou', '1') === '1') {
            add_action('woocommerce_thankyou', [__CLASS__, 'render_thankyou_invoice_btn'], 20);
        }

        // 6. My Account Orders Actions
        if (Helper::get_option('invoice_btn_my_account', '1') === '1') {
            add_filter('woocommerce_my_account_my_orders_actions', [__CLASS__, 'add_my_account_order_action'], 10, 2);
        }
    }

    /**
     * Generate secure URL for printing invoice
     */
    public static function get_invoice_url($order_id) {
        return add_query_arg([
            'dakhl_action' => 'print_invoice',
            'order_id'     => intval($order_id),
            '_wpnonce'     => wp_create_nonce('dakhl_print_invoice_' . $order_id)
        ], home_url('/'));
    }

    /**
     * Handle HTTP print requests (?dakhl_action=print_invoice)
     */
    public static function handle_print_request() {
        if (!isset($_GET['dakhl_action']) || $_GET['dakhl_action'] !== 'print_invoice') {
            // Also support compatibility parameter ?print_factor=1&post=...
            if (isset($_GET['print_factor']) && $_GET['print_factor'] === '1' && !empty($_GET['post'])) {
                $_GET['order_id'] = $_GET['post'];
            } else {
                return;
            }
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
            wp_die('شناسه سفارشی برای صدور فاکتور مشخص نشده است.', 'خطای فاکتور', ['response' => 400]);
        }

        // Permission and security check
        $is_admin = current_user_can('manage_woocommerce');
        $current_user_id = get_current_user_id();

        foreach ($order_ids as $oid) {
            $order = wc_get_order($oid);
            if (!$order) {
                wp_die('سفارش مورد نظر یافت نشد.', 'خطا', ['response' => 404]);
            }

            if (!$is_admin) {
                // Customer access check
                $order_customer_id = $order->get_customer_id();
                $nonce = isset($_GET['_wpnonce']) ? sanitize_text_field($_GET['_wpnonce']) : '';
                $valid_nonce = wp_verify_nonce($nonce, 'dakhl_print_invoice_' . $oid);

                if (!$valid_nonce && ($current_user_id === 0 || $current_user_id !== $order_customer_id)) {
                    wp_die('شما اجازه دسترسی به این فاکتور را ندارید.', 'عدم دسترسی', ['response' => 403]);
                }
            }
        }

        // Force plain text currency symbol in invoice (remove custom SVG badge)
        remove_filter('woocommerce_currency_symbol', ['\Dakhl\Core\DakhlCurrency', 'filter_currency_symbol'], 20);
        add_filter('woocommerce_currency_symbol', function($symbol, $currency) {
            return 'تومان';
        }, 9999, 2);

        // Render the full print-ready invoice page
        self::render_invoice_page($order_ids);
        exit;
    }

    /**
     * Render Order List action button (Classic & HPOS)
     */
    public static function add_order_list_action_btn($actions, $order) {
        $order_id = $order->get_id();
        $actions['dakhl_invoice'] = [
            'url'    => self::get_invoice_url($order_id),
            'name'   => 'چاپ فاکتور',
            'action' => 'dakhl-invoice-btn',
        ];
        return $actions;
    }

    /**
     * Admin head CSS for Order action icon
     */
    public static function output_admin_order_action_css() {
        echo '<style>
        .wc-action-button-dakhl-invoice-btn::after {
            content: "\f498" !important;
            font-family: Dashicons !important;
            color: #008060 !important;
        }
        .wc-action-button-dakhl-invoice-btn:hover::after {
            color: #00664d !important;
        }
        </style>';
    }

    /**
     * Single Order Metabox in admin sidebar
     */
    public static function add_single_order_metabox() {
        $screen_ids = ['shop_order'];
        if (function_exists('wc_get_page_screen_id')) {
            $screen_ids[] = wc_get_page_screen_id('shop-order');
        }

        foreach ($screen_ids as $screen) {
            add_meta_box(
                'dakhl_order_invoice_box',
                'فاکتور ساز اختصاصی رخسار',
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
        $invoice_url = self::get_invoice_url($order_id);
        $has_request = ($order->get_meta('_dakhl_invoice_requested') === '1');

        echo '<div style="padding: 6px 0; display: flex; flex-direction: column; gap: 8px;">';
        if ($has_request) {
            echo '<div style="background: #ecfdf5; border: 1px solid #10b981; color: #065f46; border-radius: 8px; padding: 6px 10px; font-size: 11.5px; font-weight: 700; margin-bottom: 2px; display: flex; align-items: center; justify-content: center; gap: 6px;">
                <span style="font-size: 14px;">✔</span> مشتری درخواست فاکتور رسمی دارد
            </div>';
        }
        echo '<a href="' . esc_url($invoice_url) . '" target="_blank" class="button button-primary" style="background: #008060; border-color: #008060; width: 100%; display: flex; align-items: center; justify-content: center; gap: 6px; height: 36px; font-weight: 700; font-size: 13px;">';
        echo '<span class="dashicons dashicons-printer" style="font-size: 16px; line-height: 20px;"></span> چاپ فاکتور سفارش';
        echo '</a>';

        if (class_exists('\\Dakhl\\Core\\ShippingLabelBuilder') && Helper::get_option('shipping_label_enable', '1') === '1' && Helper::get_option('shipping_label_btn_single_order', '1') === '1') {
            $label_url = \Dakhl\Core\ShippingLabelBuilder::get_label_url($order_id);
            echo '<a href="' . esc_url($label_url) . '" target="_blank" class="button" style="background: #f59e0b; border-color: #d97706; color: #ffffff; width: 100%; display: flex; align-items: center; justify-content: center; gap: 6px; height: 36px; font-weight: 700; font-size: 13px;">';
            echo '<span class="dashicons dashicons-tag" style="font-size: 16px; line-height: 20px;"></span> چاپ برچسب پستی';
            echo '</a>';
        }
        echo '</div>';
    }

    /**
     * Add to Order actions dropdown in single order
     */
    public static function add_order_actions_menu_item($actions) {
        $actions['dakhl_print_invoice'] = 'چاپ فاکتور اختصاصی رخسار';
        return $actions;
    }

    /**
     * Trigger print redirect from order action dropdown
     */
    public static function trigger_order_action_print($order) {
        wp_redirect(self::get_invoice_url($order->get_id()));
        exit;
    }

    /**
     * Register Bulk Action
     */
    public static function register_bulk_action($bulk_actions) {
        $bulk_actions['dakhl_bulk_invoice'] = 'چاپ فاکتور اختصاصی رخسار';
        return $bulk_actions;
    }

    /**
     * Handle Bulk Action redirect
     */
    public static function handle_bulk_action($redirect_to, $doaction, $order_ids) {
        if ($doaction !== 'dakhl_bulk_invoice' || empty($order_ids)) {
            return $redirect_to;
        }

        $print_url = add_query_arg([
            'dakhl_action' => 'print_invoice',
            'order_ids'    => implode(',', array_map('intval', $order_ids)),
            '_wpnonce'     => wp_create_nonce('dakhl_invoice_bulk')
        ], home_url('/'));

        return $print_url;
    }

    /**
     * Checkout page checkbox for invoice request
     */
    public static function render_checkout_invoice_checkbox() {
        $label = Helper::get_option('invoice_checkout_checkbox_label', 'درخواست صدور فاکتور رسمی / چاپی');
        echo '<div class="dakhl-checkout-invoice-request-box" style="margin: 14px 0; padding: 12px 14px; background: #f8fafc; border: 1.5px dashed #cbd5e1; border-radius: 12px;">';
        echo '<label class="checkbox" style="display: flex; align-items: center; gap: 8px; cursor: pointer; font-size: 13.5px; font-weight: 700; color: #0f172a; margin: 0;">';
        echo '<input type="checkbox" name="dakhl_request_invoice" id="dakhl_request_invoice" value="1" style="width: 18px; height: 18px; border-radius: 4px; border: 1.5px solid #94a3b8; cursor: pointer;">';
        echo '<span>' . esc_html($label) . '</span>';
        echo '</label>';
        echo '</div>';
    }

    /**
     * Save checkout invoice request meta
     */
    public static function save_checkout_invoice_request($order_id) {
        if (isset($_POST['dakhl_request_invoice']) && $_POST['dakhl_request_invoice'] === '1') {
            $order = wc_get_order($order_id);
            if ($order) {
                $order->update_meta_data('_dakhl_invoice_requested', '1');
                $order->save();
            }
        }
    }

    /**
     * Thank You page button
     */
    public static function render_thankyou_invoice_btn($order_id) {
        if (!$order_id) {
            return;
        }
        $invoice_url = self::get_invoice_url($order_id);
        echo '<div class="dakhl-thankyou-invoice-wrap" style="margin: 20px 0; text-align: center;">';
        echo '<a href="' . esc_url($invoice_url) . '" target="_blank" class="button" style="display: inline-flex; align-items: center; gap: 8px; background: #008060; color: #ffffff; padding: 12px 24px; border-radius: 10px; font-weight: 800; font-size: 14px; text-decoration: none; box-shadow: 0 4px 14px rgba(0,128,96,0.25);">';
        echo '<svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 9V2h12v7"></path><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><path d="M6 14h12v8H6z"></path></svg>';
        echo '<span>مشاهده و چاپ فاکتور خرید</span>';
        echo '</a>';
        echo '</div>';
    }

    /**
     * My Account order table action
     */
    public static function add_my_account_order_action($actions, $order) {
        $actions['dakhl_invoice'] = [
            'url'  => self::get_invoice_url($order->get_id()),
            'name' => 'فاکتور'
        ];
        return $actions;
    }

    /**
     * Convert numbers to Persian words
     */
    public static function number_to_persian_words($number) {
        $number = preg_replace('/[^0-9]/', '', (string)$number);
        if ($number === '' || $number === '0') {
            return 'صفر';
        }

        $units = ['', 'یک', 'دو', 'سه', 'چهار', 'پنج', 'شش', 'هفت', 'هشت', 'نه'];
        $teens = ['ده', 'یازده', 'دوازده', 'سیزده', 'چهارده', 'پانزده', 'شانزده', 'هفده', 'هجده', 'نوزده'];
        $tens  = ['', '', 'بیست', 'سی', 'چهل', 'پنجاه', 'شصت', 'هفتاد', 'هشتاد', 'نود'];
        $hundreds = ['', 'صد', 'دویست', 'سیصد', 'چهارصد', 'پانصد', 'ششصد', 'هفتصد', 'هشتصد', 'نهصد'];
        $scales = ['', 'هزار', 'میلیون', 'میلیارد', 'تریلیون'];

        $len = strlen($number);
        $padded = str_pad($number, ceil($len / 3) * 3, '0', STR_PAD_LEFT);
        $groups = str_split($padded, 3);
        $total_groups = count($groups);

        $words = [];
        foreach ($groups as $index => $group) {
            $group_num = (int)$group;
            if ($group_num === 0) {
                continue;
            }

            $h = (int)$group[0];
            $t = (int)$group[1];
            $u = (int)$group[2];

            $group_words = [];
            if ($h > 0) {
                $group_words[] = $hundreds[$h];
            }

            if ($t === 1) {
                $group_words[] = $teens[$u];
            } else {
                if ($t > 1) {
                    $group_words[] = $tens[$t];
                }
                if ($u > 0) {
                    $group_words[] = $units[$u];
                }
            }

            $scale_idx = $total_groups - $index - 1;
            $scale_word = isset($scales[$scale_idx]) ? $scales[$scale_idx] : '';

            $part = implode(' و ', $group_words);
            if (!empty($scale_word)) {
                $part .= ' ' . $scale_word;
            }

            $words[] = $part;
        }

        $res = implode(' و ', $words);
        return $res;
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
            '114131', '311141', '411131', '211412', '211214', '211232', '2331112' // 106 is stop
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
     * Format clean invoice price with Persian digits and plain text toman (no SVG)
     */
    public static function format_invoice_price($amount, $order = null) {
        $currency_label = 'تومان';

        $num = floatval($amount);
        $formatted_number = number_format($num, 0, '.', ',');

        // Persian digits conversion
        $persian_digits = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english_digits = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $persian_number = str_replace($english_digits, $persian_digits, $formatted_number);

        return '<span class="invoice-price-wrap"><span class="invoice-price-amount">' . $persian_number . '</span> <span class="invoice-price-currency">' . $currency_label . '</span></span>';
    }

    /**
     * Render the complete HTML invoice document
     */
    public static function render_invoice_page($order_ids) {
        $paper_size        = Helper::get_option('invoice_paper_size', 'A4');
        $paper_orientation = Helper::get_option('invoice_paper_orientation', 'portrait');
        $print_margin      = intval(Helper::get_option('invoice_print_margin', '8'));
        $preview_enable    = (Helper::get_option('invoice_preview_enable', '1') === '1');

        $shop_name         = Helper::get_option('invoice_shop_name', get_bloginfo('name'));
        $shop_label        = Helper::get_option('invoice_shop_label', '');
        $shop_logo         = Helper::get_option('invoice_shop_logo', '');
        if (empty($shop_logo)) {
            $custom_logo_id = get_theme_mod('custom_logo');
            if ($custom_logo_id) {
                $logo_src = wp_get_attachment_image_src($custom_logo_id, 'full');
                if ($logo_src) {
                    $shop_logo = $logo_src[0];
                }
            }
        }

        $shop_state        = Helper::get_option('invoice_shop_state', 'تهران');
        $shop_city         = Helper::get_option('invoice_shop_city', 'تهران');
        $shop_address      = Helper::get_option('invoice_shop_address', '');
        $shop_postcode     = Helper::get_option('invoice_shop_postcode', '');
        $shop_email        = Helper::get_option('invoice_shop_email', get_bloginfo('admin_email'));
        $shop_phone        = Helper::get_option('invoice_shop_phone', '');
        $shop_eco_code     = Helper::get_option('invoice_shop_economic_code', '');
        $shop_reg_num      = Helper::get_option('invoice_shop_reg_number', '');

        $show_logo         = (Helper::get_option('invoice_show_logo', '1') === '1');
        $show_title        = (Helper::get_option('invoice_show_title', '1') === '1');
        $title_text        = Helper::get_option('invoice_title_text', 'فاکتور فروش کالا');
        $show_barcode      = (Helper::get_option('invoice_show_barcode', '1') === '1');
        $show_customer_nc  = (Helper::get_option('invoice_show_customer_ncode', '1') === '1');
        $ncode_meta_key    = Helper::get_option('invoice_ncode_meta_key', 'billing_ncode');
        $show_customer_note= (Helper::get_option('invoice_show_customer_note', '1') === '1');
        $show_product_img  = (Helper::get_option('invoice_show_product_image', '1') === '1');
        $show_total_words  = (Helper::get_option('invoice_show_total_in_words', '1') === '1');
        $show_discount     = (Helper::get_option('invoice_show_discount_percent', '1') === '1');
        $footer_text       = Helper::get_option('invoice_footer_custom_text', "از همراهی شما سپاسگزاریم!\nامیدواریم از خرید خود لذت ببرید.");
        $show_stamp        = (Helper::get_option('invoice_show_stamp_signature', '0') === '1');
        $stamp_img         = Helper::get_option('invoice_stamp_signature_img', '');

        $currency_label    = 'تومان';

        ?><!DOCTYPE html>
<html lang="fa" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>چاپ فاکتور فروشگاه <?php echo esc_html($shop_name); ?></title>
    <link rel="stylesheet" href="<?php echo esc_url(get_template_directory_uri() . '/assets/css/dakhl-invoice-print.css?v=' . DAKHL_VERSION); ?>">
    <style>
        :root {
            --dakhl-paper-size: <?php echo esc_attr($paper_size); ?>;
            --dakhl-paper-orientation: <?php echo esc_attr($paper_orientation); ?>;
            --dakhl-print-margin: <?php echo intval($print_margin); ?>mm;
        }
    </style>
</head>
<body class="dakhl-invoice-body">

    <!-- Screen Preview Toolbar (Hidden when printing) -->
    <div class="dakhl-invoice-toolbar no-print">
        <div class="dakhl-invoice-toolbar-right">
            <button type="button" class="dakhl-invoice-toolbar-btn" onclick="window.print();">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M6 9V2h12v7"></path><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><path d="M6 14h12v8H6z"></path></svg>
                <span>چاپ فاکتور</span>
            </button>
            <button type="button" class="dakhl-invoice-toolbar-btn secondary-btn" onclick="window.print();">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                <span>خروجی / PDF</span>
            </button>
        </div>
        <div class="dakhl-invoice-toolbar-left">
            <?php 
            $first_order = wc_get_order($order_ids[0]);
            if ($first_order && $first_order->get_meta('_dakhl_invoice_requested') === '1') : ?>
                <div class="dakhl-invoice-status-badge has-request">
                    <span>درخواست صدور فاکتور</span>
                </div>
            <?php endif; ?>
            <button type="button" class="dakhl-invoice-close-btn" onclick="window.close();" title="بستن صفحه">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
            </button>
        </div>
    </div>

    <div class="dakhl-invoice-container">
        <?php foreach ($order_ids as $order_id) : 
            $order = wc_get_order($order_id);
            if (!$order) continue;

            $order_number   = $order->get_order_number();
            $order_date     = self::format_jalali_date($order->get_date_created() ? $order->get_date_created()->getTimestamp() : time());
            $customer_name  = trim($order->get_billing_first_name() . ' ' . $order->get_billing_last_name());
            if (empty($customer_name)) {
                $customer_name = 'مشتری گرامی';
            }
            $customer_state = $order->get_billing_state();
            if (function_exists('WC') && WC()->countries) {
                $states = WC()->countries->get_states('IR');
                if (isset($states[$customer_state])) {
                    $customer_state = $states[$customer_state];
                }
            }
            $customer_city     = $order->get_billing_city();
            $customer_address  = trim($order->get_billing_address_1() . ' ' . $order->get_billing_address_2());
            $customer_postcode = $order->get_billing_postcode();
            $customer_phone    = $order->get_billing_phone();
            $customer_email    = $order->get_billing_email();
            $customer_note     = $order->get_customer_note();

            // National Code Lookup
            $customer_ncode = '';
            if ($show_customer_nc) {
                $possible_keys = [$ncode_meta_key, 'billing_ncode', '_billing_ncode', 'billing_national_code', 'national_code', 'melli_code', 'billing_melli_code'];
                foreach ($possible_keys as $k) {
                    if (!empty($k)) {
                        $val = $order->get_meta($k);
                        if (!empty($val)) {
                            $customer_ncode = $val;
                            break;
                        }
                    }
                }
            }
            
            $shipping_method = $order->get_shipping_method();
            if (empty($shipping_method)) {
                $shipping_method = 'پس کرایه';
            }
            $payment_method = $order->get_payment_method_title();
            if (empty($payment_method)) {
                $payment_method = 'پرداخت آنلاین';
            }
            $total_amount = $order->get_total();
            $words_amount = self::number_to_persian_words($total_amount);
            $currency_label = 'تومان';
            $sheet_classes = ['dakhl-invoice-sheet'];
            if ($paper_size === 'A5') {
                $sheet_classes[] = 'paper-a5';
            }
            if ($paper_orientation === 'landscape') {
                $sheet_classes[] = 'paper-landscape';
            }
        ?>
        <div class="<?php echo esc_attr(implode(' ', $sheet_classes)); ?>">
            
            <!-- HEADER -->
            <div class="invoice-header">
                <div class="invoice-header-meta">
                    <?php if ($show_barcode) : ?>
                    <div class="invoice-barcode-wrap">
                        <?php echo self::generate_code128_svg($order_number, 32); ?>
                    </div>
                    <?php endif; ?>
                    <div class="invoice-meta-row">شماره فاکتور: <strong><?php echo esc_html($order_number); ?></strong></div>
                    <div class="invoice-meta-row">تاریخ سفارش: <strong><?php echo esc_html($order_date); ?></strong></div>
                </div>

                <div class="invoice-header-center">
                    <?php if ($show_title) : ?>
                    <h1 class="invoice-title"><?php echo esc_html($title_text); ?></h1>
                    <?php endif; ?>
                </div>

                <div class="invoice-header-logo">
                    <?php if ($show_logo && !empty($shop_logo)) : ?>
                        <img src="<?php echo esc_url($shop_logo); ?>" alt="<?php echo esc_attr($shop_name); ?>">
                    <?php elseif (!empty($shop_name)) : ?>
                        <div class="store-text-logo"><?php echo esc_html($shop_name); ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- PARTIES TABLE (Seller vs Buyer) -->
            <table class="invoice-parties-table">
                <colgroup>
                    <col style="width: 50%;">
                    <col style="width: 50%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="seller-col">فروشنده</th>
                        <th class="buyer-col">خریدار</th>
                    </tr>
                </thead>
                    <tbody>
                        <tr>
                            <!-- Seller Details -->
                            <td class="seller-col">
                                <div class="party-item-row">
                                    <strong>فروشنده:</strong>
                                    <span><?php echo !empty($shop_label) ? esc_html($shop_label) . ' ' : ''; ?><?php echo esc_html($shop_name); ?></span>
                                    <?php if (!empty($shop_state)) : ?>
                                        <span style="margin-right: 12px;"><strong>استان:</strong> <?php echo esc_html($shop_state); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($shop_city) || !empty($shop_postcode)) : ?>
                                <div class="party-item-row">
                                    <?php if (!empty($shop_city)) : ?>
                                        <span><strong>شهر:</strong> <?php echo esc_html($shop_city); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($shop_postcode)) : ?>
                                        <span style="margin-right: 12px;"><strong>کد پستی:</strong> <?php echo esc_html($shop_postcode); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($shop_address)) : ?>
                                <div class="party-item-row">
                                    <strong>نشانی:</strong>
                                    <span><?php echo esc_html($shop_address); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($shop_phone) || !empty($shop_email)) : ?>
                                <div class="party-item-row">
                                    <?php if (!empty($shop_phone)) : ?>
                                        <span><strong>تلفن:</strong> <?php echo esc_html($shop_phone); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($shop_email)) : ?>
                                        <span style="margin-right: 12px;"><strong>ایمیل:</strong> <?php echo esc_html($shop_email); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($shop_eco_code) || !empty($shop_reg_num)) : ?>
                                <div class="party-item-row">
                                    <?php if (!empty($shop_eco_code)) : ?>
                                        <span><strong>کد اقتصادی:</strong> <?php echo esc_html($shop_eco_code); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($shop_reg_num)) : ?>
                                        <span style="margin-right: 12px;"><strong>شماره ثبت:</strong> <?php echo esc_html($shop_reg_num); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                            </td>

                            <!-- Buyer Details -->
                            <td class="buyer-col">
                                <div class="party-item-row">
                                    <strong>خریدار:</strong>
                                    <span><?php echo esc_html($customer_name); ?></span>
                                    <?php if (!empty($customer_state)) : ?>
                                        <span style="margin-right: 12px;"><strong>استان:</strong> <?php echo esc_html($customer_state); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($customer_city)) : ?>
                                        <span style="margin-right: 8px;"><strong>شهر:</strong> <?php echo esc_html($customer_city); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="party-item-row">
                                    <?php if (!empty($customer_postcode)) : ?>
                                        <span><strong>کد پستی:</strong> <?php echo esc_html($customer_postcode); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($customer_phone)) : ?>
                                        <span style="margin-right: 12px;"><strong>شماره تماس:</strong> <?php echo esc_html($customer_phone); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($customer_email) || (!empty($customer_ncode) && $show_customer_nc)) : ?>
                                <div class="party-item-row">
                                    <?php if (!empty($customer_email)) : ?>
                                        <span><strong>ایمیل:</strong> <?php echo esc_html($customer_email); ?></span>
                                    <?php endif; ?>
                                    <?php if (!empty($customer_ncode) && $show_customer_nc) : ?>
                                        <span style="margin-right: 12px;"><strong>کد ملی:</strong> <?php echo esc_html($customer_ncode); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($customer_address)) : ?>
                                <div class="party-item-row">
                                    <strong>نشانی:</strong>
                                    <span><?php echo esc_html($customer_address); ?></span>
                                </div>
                                <?php endif; ?>
                                <?php if (!empty($customer_note) && $show_customer_note) : ?>
                                <div class="party-item-row" style="color: #64748b; font-style: italic;">
                                    <strong>یادداشت:</strong>
                                    <span><?php echo esc_html($customer_note); ?></span>
                                </div>
                                <?php endif; ?>
                            </td>
                        </tr>
                    </tbody>
                </table>

            <!-- ITEMS TABLE -->
            <table class="invoice-items-table">
                <colgroup>
                    <col style="width: 6%;">
                    <col style="width: 12%;">
                    <col style="width: 44%;">
                    <col style="width: 8%;">
                    <col style="width: 15%;">
                    <col style="width: 15%;">
                </colgroup>
                <thead>
                    <tr>
                        <th>ردیف</th>
                        <th>کد کالا</th>
                        <th style="text-align: right; padding-right: 12px;">شرح کالا یا خدمات</th>
                        <th>تعداد</th>
                        <th>مبلغ واحد (تومان)</th>
                        <th>مبلغ کل (تومان)</th>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $row_index = 1;
                    $items = $order->get_items();
                    foreach ($items as $item_id => $item) :
                        $product = $item->get_product();
                        $sku = $product ? $product->get_sku() : '';
                        if (empty($sku)) {
                            $sku = $item->get_product_id();
                        }
                        $product_name = $item->get_name();
                        $qty = $item->get_quantity();
                        $unit_price = ($qty > 0) ? ($order->get_item_subtotal($item, false, true) / $qty) : 0;
                        $total_line = $order->get_item_subtotal($item, false, true);
                        
                        $thumb_url = '';
                        if ($show_product_img && $product) {
                            $thumb_id = $product->get_image_id();
                            if ($thumb_id) {
                                $src = wp_get_attachment_image_src($thumb_id, 'thumbnail');
                                if ($src) {
                                    $thumb_url = $src[0];
                                }
                            }
                        }
                    ?>
                    <tr>
                        <td><?php echo $row_index++; ?></td>
                        <td><?php echo esc_html($sku); ?></td>
                        <td class="product-desc-cell">
                            <div class="product-desc-wrap">
                                <?php if ($show_product_img && !empty($thumb_url)) : ?>
                                    <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr($product_name); ?>" class="product-thumb-img">
                                <?php endif; ?>
                                <div class="product-info-wrap">
                                    <span class="product-title-text"><?php echo esc_html($product_name); ?></span>
                                    <?php 
                                    $item_meta_data = $item->get_formatted_meta_data('');
                                    if (!empty($item_meta_data)) {
                                        $meta_strings = [];
                                        foreach ($item_meta_data as $meta) {
                                            $meta_strings[] = esc_html($meta->display_key) . ': ' . esc_html(wp_strip_all_tags($meta->display_value));
                                        }
                                        echo '<span class="product-meta-text">' . implode(' | ', $meta_strings) . '</span>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </td>
                        <td><strong><?php echo esc_html($qty); ?></strong></td>
                        <td><?php echo self::format_invoice_price($unit_price, $order); ?></td>
                        <td><strong><?php echo self::format_invoice_price($total_line, $order); ?></strong></td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- SUMMARY TABLE -->
            <table class="invoice-summary-table">
                <colgroup>
                    <col style="width: 16%;">
                    <col style="width: 34%;">
                    <col style="width: 16%;">
                    <col style="width: 34%;">
                </colgroup>
                <tbody>
                    <tr>
                        <td class="summary-label">حمل و نقل:</td>
                        <td class="summary-val"><?php echo esc_html($shipping_method); ?></td>
                        <td class="summary-label">روش پرداخت:</td>
                        <td class="summary-val"><?php echo esc_html($payment_method); ?></td>
                    </tr>
                    <?php 
                    $discount_total = floatval($order->get_discount_total());
                    $shipping_total = floatval($order->get_shipping_total());
                    $has_discount   = ($show_discount && $discount_total > 0);
                    $has_shipping   = ($shipping_total > 0);

                    if ($has_discount && $has_shipping) : ?>
                    <tr>
                        <td class="summary-label">تخفیف:</td>
                        <td class="summary-val" style="color: #dc2626;"><?php echo self::format_invoice_price($discount_total, $order); ?></td>
                        <td class="summary-label">هزینه ارسال:</td>
                        <td class="summary-val"><?php echo self::format_invoice_price($shipping_total, $order); ?></td>
                    </tr>
                    <?php elseif ($has_discount) : ?>
                    <tr>
                        <td class="summary-label">تخفیف:</td>
                        <td class="summary-val" colspan="3" style="color: #dc2626;"><?php echo self::format_invoice_price($discount_total, $order); ?></td>
                    </tr>
                    <?php elseif ($has_shipping) : ?>
                    <tr>
                        <td class="summary-label">هزینه ارسال:</td>
                        <td class="summary-val" colspan="3"><?php echo self::format_invoice_price($shipping_total, $order); ?></td>
                    </tr>
                    <?php endif; ?>
                    <tr>
                        <td class="summary-label" style="font-size: 12.5px;">مبلغ کل:</td>
                        <td class="summary-val summary-total-val" colspan="3">
                            <?php echo self::format_invoice_price($total_amount, $order); ?>
                        </td>
                    </tr>
                    <?php if ($show_total_words && !empty($words_amount)) : ?>
                    <tr class="invoice-words-row">
                        <td colspan="4">
                            جمع کل به حروف: <strong><?php echo esc_html($words_amount); ?> <?php echo esc_html($currency_label); ?></strong>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>

            <!-- FOOTER -->
            <div class="invoice-footer">
                <div class="invoice-footer-content">
                    <?php echo nl2br(wp_kses_post($footer_text)); ?>
                    <?php if (!empty($shop_phone)) : ?>
                        <div style="margin-top: 6px;"><strong>سوالی دارید؟ با ما تماس بگیرید:</strong> <?php echo esc_html($shop_phone); ?></div>
                    <?php endif; ?>
                </div>

                <?php if ($show_stamp) : ?>
                <div class="invoice-stamp-signature-wrap">
                    <div class="invoice-stamp-title">مهر و امضای فروشنده</div>
                    <div class="invoice-stamp-box">
                        <?php if (!empty($stamp_img)) : ?>
                            <img src="<?php echo esc_url($stamp_img); ?>" alt="مهر و امضا">
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

        </div>
        <?php endforeach; ?>
    </div>

    <?php if (!$preview_enable) : ?>
    <script>
        window.addEventListener('load', function() {
            window.print();
        });
    </script>
    <?php endif; ?>
</body>
</html><?php
    }
}
