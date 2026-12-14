<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * WooCommerce Product Price History Tracker & Chart Visualizer
 */
class PriceHistory {

    /**
     * Singleton instance
     */
    protected static $instance = null;

    public static function init() {
        if (null === self::$instance) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function __construct() {
        // Price tracking hooks
        add_action('woocommerce_update_product', [$this, 'on_product_save'], 20, 2);
        add_action('woocommerce_save_product_variation', [$this, 'on_variation_save'], 20, 2);
        add_action('woocommerce_after_product_object_save', [$this, 'on_product_object_save'], 20, 2);

        // Frontend Scripts & Styles
        add_action('wp_enqueue_scripts', [$this, 'enqueue_assets']);

        // Render desktop buy box card above price row
        add_action('dakhl_buy_box_before_price', [$this, 'render_buy_box_box'], 12);

        // Frontend Modal
        add_action('wp_footer', [$this, 'render_modal']);

        // AJAX endpoints
        add_action('wp_ajax_dakhl_get_price_history', [$this, 'ajax_get_price_history']);
        add_action('wp_ajax_nopriv_dakhl_get_price_history', [$this, 'ajax_get_price_history']);

        // Admin Metabox & Management
        if (is_admin()) {
            add_action('add_meta_boxes', [$this, 'register_admin_metabox']);
            add_action('wp_ajax_dakhl_delete_price_history', [$this, 'ajax_delete_record']);
        }
    }

    /**
     * Check if price history feature is enabled
     */
    public static function is_enabled() {
        return (string)Helper::get_option('product_price_history_enable', '1') !== '0';
    }

    /**
     * Hook on product update (simple, external, grouped, variable parent)
     */
    public function on_product_save($product_id, $product = null) {
        if (!self::is_enabled()) {
            return;
        }

        if (!$product || !is_a($product, 'WC_Product')) {
            $product = wc_get_product($product_id);
        }

        if (!$product) {
            return;
        }

        // If variable product, check all child variations as well
        if ($product->is_type('variable')) {
            $variation_ids = $product->get_children();
            if (!empty($variation_ids)) {
                foreach ($variation_ids as $var_id) {
                    $variation = wc_get_product($var_id);
                    if ($variation) {
                        self::track_single_product_price($variation, $product_id, $var_id);
                    }
                }
            }
        }

        // Always track the main product
        self::track_single_product_price($product, $product_id, 0);
    }

    /**
     * Hook on variation save
     */
    public function on_variation_save($variation_id, $i = 0) {
        if (!self::is_enabled()) {
            return;
        }

        $variation = wc_get_product($variation_id);
        if ($variation && is_a($variation, 'WC_Product_Variation')) {
            $parent_id = $variation->get_parent_id();
            self::track_single_product_price($variation, $parent_id, $variation_id);
        }
    }

    /**
     * Hook on modern WC CRUD object save (catches REST API, Bulk edit, CLI)
     */
    public function on_product_object_save($product, $data_store) {
        if (!self::is_enabled()) {
            return;
        }

        if (!is_a($product, 'WC_Product')) {
            return;
        }

        $product_id = $product->get_id();
        $variation_id = 0;

        if ($product->is_type('variation')) {
            $variation_id = $product_id;
            $product_id = $product->get_parent_id();
        }

        self::track_single_product_price($product, $product_id, $variation_id);
    }

    /**
     * Track and record price changes with smart deduplication & daily compression
     *
     * @param \WC_Product $product
     * @param int $product_id
     * @param int $variation_id
     * @return bool
     */
    public static function track_single_product_price($product, $product_id, $variation_id = 0) {
        global $wpdb;

        if (!$product || !is_a($product, 'WC_Product')) {
            return false;
        }

        // Variable parents don't have a direct final price if they rely on variation prices
        $final_price = $product->get_price();
        if ($final_price === '' || $final_price === null) {
            return false;
        }

        $final_price = (float) $final_price;
        if ($final_price <= 0) {
            return false;
        }

        $regular_price = $product->get_regular_price();
        $regular_price = ($regular_price !== '' && $regular_price !== null) ? (float)$regular_price : $final_price;

        $sale_price = $product->get_sale_price();
        $sale_price = ($sale_price !== '' && $sale_price !== null) ? (float)$sale_price : null;

        $table_name = PriceHistoryDB::get_table_name();

        // 1. Fetch latest recorded price
        $last_record = $wpdb->get_row($wpdb->prepare(
            "SELECT id, final_price, recorded_at FROM $table_name 
             WHERE product_id = %d AND variation_id = %d 
             ORDER BY recorded_at DESC, id DESC LIMIT 1",
            $product_id,
            $variation_id
        ));

        $now_mysql = current_time('mysql');
        $today_date = current_time('Y-m-d');

        if ($last_record) {
            $last_final = (float) $last_record->final_price;

            // Strict Deduplication: If the price hasn't changed, do not add redundant points
            if (abs($last_final - $final_price) < 0.01) {
                return true;
            }

            // Daily Compression: If price changed multiple times on the same date, update today's record
            $last_record_date = substr($last_record->recorded_at, 0, 10);
            if ($last_record_date === $today_date) {
                $wpdb->update(
                    $table_name,
                    [
                        'regular_price' => $regular_price,
                        'sale_price'    => $sale_price,
                        'final_price'   => $final_price,
                        'recorded_at'   => $now_mysql,
                    ],
                    ['id' => $last_record->id],
                    ['%f', $sale_price !== null ? '%f' : null, '%f', '%s'],
                    ['%d']
                );
                return true;
            }
        }

        // Insert new record
        $wpdb->insert(
            $table_name,
            [
                'product_id'    => $product_id,
                'variation_id'  => $variation_id,
                'regular_price' => $regular_price,
                'sale_price'    => $sale_price,
                'final_price'   => $final_price,
                'recorded_at'   => $now_mysql,
            ],
            [
                '%d',
                '%d',
                '%f',
                $sale_price !== null ? '%f' : null,
                '%f',
                '%s',
            ]
        );

        return true;
    }

    /**
     * Ensure baseline record exists for product/variation so the chart has data immediately
     */
    public static function ensure_baseline($product_id, $variation_id = 0) {
        global $wpdb;
        $table_name = PriceHistoryDB::get_table_name();

        $count = (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(id) FROM $table_name WHERE product_id = %d AND variation_id = %d",
            $product_id,
            $variation_id
        ));

        if ($count === 0) {
            $target_id = $variation_id > 0 ? $variation_id : $product_id;
            $product = wc_get_product($target_id);
            if ($product) {
                self::track_single_product_price($product, $product_id, $variation_id);
            }
        }
    }

    /**
     * Enqueue Chart.js and custom Price History scripts/styles
     */
    public function enqueue_assets() {
        if (!is_singular('product') || !self::is_enabled()) {
            return;
        }

        // Chart.js local bundle
        wp_enqueue_script(
            'dakhl-chartjs',
            get_template_directory_uri() . '/assets/vendor/chartjs/chart.umd.min.js',
            [],
            '4.4.7',
            true
        );

        // Price History custom style with cache-busting
        $css_file = get_template_directory() . '/assets/css/dakhl-price-history.css';
        $css_ver  = file_exists($css_file) ? DAKHL_VERSION . '.' . filemtime($css_file) : DAKHL_VERSION . '.' . time();
        wp_enqueue_style(
            'dakhl-price-history',
            get_template_directory_uri() . '/assets/css/dakhl-price-history.css',
            [],
            $css_ver
        );

        $grad_start    = Helper::get_option('price_history_grad_start', '#e0f2fe');
        $grad_mid      = Helper::get_option('price_history_grad_mid', '#e0e7ff');
        $grad_end      = Helper::get_option('price_history_grad_end', '#f0fdf4');
        $border_color  = Helper::get_option('price_history_border_color', '#7dd3fc');
        $text_color    = Helper::get_option('price_history_text_color', '#0369a1');
        $subtext_color = Helper::get_option('price_history_subtext_color', '#0284c7');
        $accent        = Helper::get_option('price_history_accent', '#0284c7');

        $inline_css = ":root {
            --dakhl-ph-grad-start: {$grad_start};
            --dakhl-ph-grad-mid: {$grad_mid};
            --dakhl-ph-grad-end: {$grad_end};
            --dakhl-ph-border: {$border_color};
            --dakhl-ph-text: {$text_color};
            --dakhl-ph-subtext: {$subtext_color};
            --dakhl-ph-accent: {$accent};
        }
        .dakhl-ph-modal,
        .dakhl-ph-modal *,
        .dakhl-ph-modal button,
        .dakhl-ph-range-btn,
        .dakhl-buy-box-price-history-btn,
        .dakhl-buy-box-price-history-btn * {
            font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif !important;
        }
        .dakhl-buy-box-price-history-wrap,
        .dakhl-buy-box .dakhl-buy-box-price-history-wrap {
            margin-bottom: 4px !important;
            margin-top: 2px !important;
            width: 100% !important;
        }
        .dakhl-buy-box-price-history-btn,
        .dakhl-buy-box .dakhl-buy-box-price-history-btn {
            display: block !important;
            width: 100% !important;
            padding: 7px 12px !important;
            background: linear-gradient(135deg, {$grad_start} 0%, {$grad_mid} 50%, {$grad_end} 100%) !important;
            border: 1.5px solid {$border_color} !important;
            border-radius: 12px !important;
            cursor: pointer !important;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
            text-align: right !important;
            text-decoration: none !important;
            font-family: inherit !important;
            user-select: none !important;
            box-shadow: 0 4px 14px -3px rgba(2, 132, 199, 0.14) !important;
            box-sizing: border-box !important;
            position: relative !important;
            overflow: hidden !important;
            outline: none !important;
            appearance: none !important;
            -webkit-appearance: none !important;
        }
        .dakhl-buy-box-price-history-btn::before,
        .dakhl-buy-box .dakhl-buy-box-price-history-btn::before {
            content: '' !important;
            position: absolute !important;
            top: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            width: 4px !important;
            background: linear-gradient(180deg, {$accent} 0%, {$border_color} 100%) !important;
            border-radius: 4px 0 0 4px !important;
            opacity: 1 !important;
        }
        .dakhl-buy-box-price-history-btn:hover,
        .dakhl-buy-box .dakhl-buy-box-price-history-btn:hover {
            filter: brightness(0.97) !important;
            border-color: {$accent} !important;
            box-shadow: 0 8px 24px -4px rgba(2, 132, 199, 0.22) !important;
            transform: translateY(-2px) !important;
        }
        .dakhl-buy-box-price-history-btn:active,
        .dakhl-buy-box .dakhl-buy-box-price-history-btn:active {
            transform: translateY(0) scale(0.99) !important;
        }
        .dakhl-buy-box-ph-texts,
        .dakhl-buy-box .dakhl-buy-box-ph-texts {
            display: flex !important;
            flex-direction: column !important;
            text-align: right !important;
            gap: 2px !important;
            width: 100% !important;
        }
        .dakhl-buy-box-ph-title,
        .dakhl-buy-box .dakhl-buy-box-ph-title {
            font-size: 12px !important;
            font-weight: 800 !important;
            color: {$text_color} !important;
            letter-spacing: -0.2px !important;
            line-height: 1.35 !important;
            transition: color 0.2s ease !important;
            display: block !important;
        }
        .dakhl-buy-box-ph-sub,
        .dakhl-buy-box .dakhl-buy-box-ph-sub {
            font-size: 10px !important;
            font-weight: 600 !important;
            color: {$subtext_color} !important;
            line-height: 1.4 !important;
            transition: color 0.2s ease !important;
            display: block !important;
        }
        @media (max-width: 768px) {
            .dakhl-buy-box-price-history-wrap,
            .dakhl-buy-box .dakhl-buy-box-price-history-wrap {
                display: none !important;
            }
        }
        .dakhl-mobile-ph-circle-btn,
        .dakhl-mobile-card-top-row .dakhl-mobile-ph-circle-btn,
        .dakhl-share-like .dakhl-mobile-ph-circle-btn {
            width: 34px !important;
            height: 34px !important;
            min-width: 34px !important;
            min-height: 34px !important;
            border-radius: 50% !important;
            background: linear-gradient(135deg, {$grad_start} 0%, {$grad_mid} 50%, {$grad_end} 100%) !important;
            border: 1.5px solid {$border_color} !important;
            color: {$accent} !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            cursor: pointer !important;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.08), 0 1px 3px rgba(0, 0, 0, 0.05) !important;
            padding: 0 !important;
            flex-shrink: 0 !important;
            outline: none !important;
            appearance: none !important;
            -webkit-appearance: none !important;
        }
        .dakhl-mobile-ph-circle-btn:hover,
        .dakhl-mobile-card-top-row .dakhl-mobile-ph-circle-btn:hover,
        .dakhl-share-like .dakhl-mobile-ph-circle-btn:hover {
            filter: brightness(0.95) !important;
            transform: scale(1.08) !important;
            border-color: {$accent} !important;
            box-shadow: 0 4px 14px rgba(2, 132, 199, 0.2) !important;
        }
        .dakhl-mobile-ph-circle-btn svg,
        .dakhl-mobile-card-top-row .dakhl-mobile-ph-circle-btn svg,
        .dakhl-share-like .dakhl-mobile-ph-circle-btn svg {
            width: 18px !important;
            height: 18px !important;
            stroke: {$accent} !important;
            stroke-width: 2.2 !important;
        }
        .dakhl-mobile-ph-circle-btn svg circle,
        .dakhl-mobile-card-top-row .dakhl-mobile-ph-circle-btn svg circle,
        .dakhl-share-like .dakhl-mobile-ph-circle-btn svg circle {
            fill: {$accent} !important;
        }
        @media (min-width: 769px) {
            .dakhl-mobile-ph-circle-btn,
            .dakhl-mobile-card-top-row .dakhl-mobile-ph-circle-btn,
            .dakhl-share-like .dakhl-mobile-ph-circle-btn {
                display: none !important;
            }
        }";
        wp_add_inline_style('dakhl-price-history', $inline_css);

        // Price History custom script with cache-busting
        $js_file = get_template_directory() . '/assets/js/dakhl-price-history.js';
        $js_ver  = file_exists($js_file) ? DAKHL_VERSION . '.' . filemtime($js_file) : DAKHL_VERSION . '.' . time();
        wp_enqueue_script(
            'dakhl-price-history',
            get_template_directory_uri() . '/assets/js/dakhl-price-history.js',
            ['jquery', 'dakhl-chartjs'],
            $js_ver,
            true
        );

        global $product;
        $product_id = ($product instanceof \WC_Product) ? $product->get_id() : (int) get_the_ID();

        wp_localize_script('dakhl-price-history', 'dakhlPriceHistoryData', [
            'ajax_url'   => admin_url('admin-ajax.php'),
            'nonce'      => wp_create_nonce('dakhl_price_history_nonce'),
            'product_id' => $product_id,
            'currency'   => 'تومان',
            'strings'    => [
                'loading'          => 'در حال دریافت اطلاعات قیمت...',
                'no_data'          => 'تاریخچه قیمتی برای این بازه یافت نشد.',
                'lowest_label'     => 'کمترین قیمت:',
                'highest_label'    => 'بیشترین قیمت:',
                'current_label'    => 'قیمت فعلی:',
                'toman'            => 'تومان',
                'stable_price'     => 'قیمت پایدار',
            ],
        ]);
    }

    /**
     * AJAX endpoint to fetch price history data for chart
     */
    public function ajax_get_price_history() {
        check_ajax_referer('dakhl_price_history_nonce', 'nonce');

        $product_id   = isset($_GET['product_id']) ? absint($_GET['product_id']) : 0;
        $variation_id = isset($_GET['variation_id']) ? absint($_GET['variation_id']) : 0;
        $range        = isset($_GET['range']) ? sanitize_text_field($_GET['range']) : '30d';

        if (!$product_id) {
            wp_send_json_error(['message' => 'شناسه محصول نامعتبر است.']);
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(['message' => 'محصول یافت نشد.']);
        }

        // Ensure baseline exists
        self::ensure_baseline($product_id, $variation_id);

        global $wpdb;
        $table_name = PriceHistoryDB::get_table_name();

        // Build SQL date condition based on range
        $date_condition = '';
        if ($range === '30d') {
            $date_condition = "AND recorded_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
        } elseif ($range === '90d') {
            $date_condition = "AND recorded_at >= DATE_SUB(NOW(), INTERVAL 90 DAY)";
        } elseif ($range === '180d') {
            $date_condition = "AND recorded_at >= DATE_SUB(NOW(), INTERVAL 180 DAY)";
        }

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT id, regular_price, sale_price, final_price, recorded_at 
             FROM $table_name 
             WHERE product_id = %d AND variation_id = %d $date_condition 
             ORDER BY recorded_at ASC, id ASC",
            $product_id,
            $variation_id
        ));

        // If no records in this range, try getting the single latest record overall
        if (empty($rows)) {
            $rows = $wpdb->get_results($wpdb->prepare(
                "SELECT id, regular_price, sale_price, final_price, recorded_at 
                 FROM $table_name 
                 WHERE product_id = %d AND variation_id = %d 
                 ORDER BY recorded_at DESC, id DESC LIMIT 1",
                $product_id,
                $variation_id
            ));
        }

        $target_item = $variation_id > 0 ? wc_get_product($variation_id) : $product;
        $current_live_price = $target_item ? (float)$target_item->get_price() : 0;

        $labels         = [];
        $data_points    = [];
        $full_points    = [];
        $prices         = [];
        $min_price_item = null;
        $max_price_item = null;

        if (!empty($rows)) {
            foreach ($rows as $row) {
                $final = (float)$row->final_price;
                $prices[] = $final;

                $ts = strtotime($row->recorded_at);
                $jalali_short = self::format_jalali($ts, 'Y/m/d');
                $jalali_readable = self::format_jalali($ts, 'j F Y');

                $point_data = [
                    'date'            => $jalali_short,
                    'readable_date'   => $jalali_readable,
                    'price'           => $final,
                    'formatted_price' => self::format_number_persian($final) . ' تومان',
                    'timestamp'       => $ts,
                ];

                $labels[]      = $jalali_short;
                $data_points[] = $final;
                $full_points[] = $point_data;
            }
        }

        // If we only have 1 point (e.g. no fluctuations yet), add a start point so chart renders a nice horizontal baseline
        if (count($full_points) === 1) {
            $single = $full_points[0];
            $days_ago = ($range === '90d') ? 90 : (($range === '180d') ? 180 : (($range === 'all') ? 60 : 30));
            $past_ts = strtotime("-{$days_ago} days");
            $past_short = self::format_jalali($past_ts, 'Y/m/d');
            $past_readable = self::format_jalali($past_ts, 'j F Y');

            $start_point = [
                'date'            => $past_short,
                'readable_date'   => $past_readable,
                'price'           => $single['price'],
                'formatted_price' => $single['formatted_price'],
                'timestamp'       => $past_ts,
            ];

            array_unshift($full_points, $start_point);
            array_unshift($labels, $past_short);
            array_unshift($data_points, $single['price']);
        }

        // Stats calculation
        $min_price = !empty($prices) ? min($prices) : $current_live_price;
        $max_price = !empty($prices) ? max($prices) : $current_live_price;
        $current_price = !empty($prices) ? end($prices) : $current_live_price;

        // Find dates for min and max
        $min_date = '';
        $max_date = '';
        foreach ($full_points as $pt) {
            if ($pt['price'] == $min_price && empty($min_date)) {
                $min_date = $pt['readable_date'];
            }
            if ($pt['price'] == $max_price && empty($max_date)) {
                $max_date = $pt['readable_date'];
            }
        }

        // Product title / variation title
        $title = $product->get_name();
        if ($variation_id > 0 && $target_item && is_a($target_item, 'WC_Product_Variation')) {
            $attributes = $target_item->get_variation_attributes();
            $attr_strings = [];
            foreach ($attributes as $key => $val) {
                if (!empty($val)) {
                    $attr_strings[] = wc_attribute_label(str_replace('attribute_', '', $key)) . ': ' . $val;
                }
            }
            if (!empty($attr_strings)) {
                $title .= ' (' . implode(' - ', $attr_strings) . ')';
            }
        }

        wp_send_json_success([
            'title'          => $title,
            'labels'         => $labels,
            'data'           => $data_points,
            'points'         => $full_points,
            'min_price'      => $min_price,
            'min_formatted'  => self::format_number_persian($min_price) . ' تومان',
            'min_date'       => $min_date,
            'max_price'      => $max_price,
            'max_formatted'  => self::format_number_persian($max_price) . ' تومان',
            'max_date'       => $max_date,
            'current_price'  => $current_price,
            'current_formatted' => self::format_number_persian($current_price) . ' تومان',
            'is_stable'      => ($min_price === $max_price),
        ]);
    }

    /**
     * Render the desktop buy box card (like Size Guide, no icons or emojis, clean typography)
     */
    public function render_buy_box_box() {
        if (!function_exists('is_product') || !is_product() || !self::is_enabled()) {
            return;
        }

        global $product;
        $product_id = ($product instanceof \WC_Product) ? $product->get_id() : (int) get_the_ID();
        if (!$product_id) {
            return;
        }

        $box_title = Helper::get_option('price_history_box_title', 'نمودار تغییرات قیمت');
        $box_sub   = Helper::get_option('price_history_box_subtitle', 'مشاهده روند و سوابق قیمت کالا');
        ?>
        <div class="dakhl-buy-box-price-history-wrap">
            <button type="button" class="dakhl-buy-box-price-history-btn dakhl-price-history-trigger-btn" data-product-id="<?php echo esc_attr($product_id); ?>">
                <div class="dakhl-buy-box-ph-texts">
                    <span class="dakhl-buy-box-ph-title"><?php echo esc_html($box_title); ?></span>
                    <span class="dakhl-buy-box-ph-sub"><?php echo esc_html($box_sub); ?></span>
                </div>
            </button>
        </div>
        <?php
    }

    /**
     * Render the mobile round circle button next to Like and Share
     */
    public static function render_mobile_circle_button($product_id) {
        if (!self::is_enabled()) {
            return;
        }

        $grad_start    = Helper::get_option('price_history_grad_start', '#e0f2fe');
        $grad_mid      = Helper::get_option('price_history_grad_mid', '#e0e7ff');
        $grad_end      = Helper::get_option('price_history_grad_end', '#f0fdf4');
        $border_color  = Helper::get_option('price_history_border_color', '#7dd3fc');
        $accent        = Helper::get_option('price_history_accent', '#0284c7');
        ?>
        <button type="button" 
                class="dakhl-icon-btn dakhl-mobile-ph-circle-btn dakhl-price-history-trigger-btn" 
                data-product-id="<?php echo esc_attr($product_id); ?>" 
                style="background: linear-gradient(135deg, <?php echo esc_attr($grad_start); ?> 0%, <?php echo esc_attr($grad_mid); ?> 50%, <?php echo esc_attr($grad_end); ?> 100%) !important; border: 1.5px solid <?php echo esc_attr($border_color); ?> !important; color: <?php echo esc_attr($accent); ?> !important;"
                title="نمودار تغییرات قیمت" 
                aria-label="نمودار تغییرات قیمت">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="<?php echo esc_attr($accent); ?>" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M3 3v15a2 2 0 0 0 2 2h16"></path>
                <path d="m19 8-6 6-4-4-5 5"></path>
                <circle cx="19" cy="8" r="1.5" fill="<?php echo esc_attr($accent); ?>" stroke="none"></circle>
            </svg>
        </button>
        <?php
    }

    /**
     * Render the Price History Trigger button (can be icon or badge)
     */
    public static function render_trigger_button($product_id = 0, $variation_id = 0, $style = 'icon') {
        if (!self::is_enabled()) {
            return;
        }

        if (!$product_id) {
            global $product;
            $product_id = ($product instanceof \WC_Product) ? $product->get_id() : (int) get_the_ID();
        }

        if (!$product_id) {
            return;
        }

        if ($style === 'icon') {
            ?>
            <button type="button" 
                    class="dakhl-icon-btn dakhl-price-history-trigger-btn" 
                    data-product-id="<?php echo esc_attr($product_id); ?>" 
                    data-variation-id="<?php echo esc_attr($variation_id); ?>" 
                    title="نمودار تغییرات قیمت" 
                    aria-label="نمودار تغییرات قیمت">
                <svg viewBox="0 0 24 24" width="18" height="18" stroke="currentColor" stroke-width="2.2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 3v15a2 2 0 0 0 2 2h16"></path>
                    <path d="m19 8-6 6-4-4-5 5"></path>
                    <circle cx="19" cy="8" r="1.5" fill="currentColor"></circle>
                </svg>
            </button>
            <?php
        } else {
            ?>
            <button type="button" 
                    class="dakhl-price-history-pill-btn dakhl-price-history-trigger-btn" 
                    data-product-id="<?php echo esc_attr($product_id); ?>" 
                    data-variation-id="<?php echo esc_attr($variation_id); ?>">
                <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.2" fill="none" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 3v15a2 2 0 0 0 2 2h16"></path>
                    <path d="m19 8-6 6-4-4-5 5"></path>
                    <circle cx="19" cy="8" r="1.5" fill="currentColor"></circle>
                </svg>
                <span>نمودار قیمت</span>
            </button>
            <?php
        }
    }

    /**
     * Render the Price History Modal in Single Product Footer
     */
    public function render_modal() {
        if (!is_singular('product') || !self::is_enabled()) {
            return;
        }

        global $product;
        $product_title = ($product instanceof \WC_Product) ? $product->get_name() : get_the_title();
        ?>
        <div id="dakhl-price-history-modal" class="dakhl-ph-modal" aria-hidden="true" style="display: none;">
            <div class="dakhl-ph-backdrop"></div>
            <div class="dakhl-ph-dialog" role="dialog" aria-modal="true" aria-labelledby="dakhlPhTitle">
                <!-- iOS-style Drag Handle Bar for Mobile -->
                <div class="dakhl-ph-handle-bar">
                    <span class="dakhl-ph-handle"></span>
                </div>

                <!-- Modal Header -->
                <div class="dakhl-ph-header">
                    <div class="dakhl-ph-title-wrap">
                        <span class="dakhl-ph-icon">
                            <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M3 3v15a2 2 0 0 0 2 2h16"></path>
                                <path d="m19 8-6 6-4-4-5 5"></path>
                                <circle cx="19" cy="8" r="1.5" fill="currentColor"></circle>
                            </svg>
                        </span>
                        <div>
                            <h3 id="dakhlPhTitle" class="dakhl-ph-title">نمودار تغییرات قیمت</h3>
                            <span class="dakhl-ph-product-name"><?php echo esc_html($product_title); ?></span>
                        </div>
                    </div>
                    <button type="button" class="dakhl-ph-close" aria-label="بستن پنجره">
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="dakhl-ph-body">
                    <!-- Key Statistics Cards -->
                    <div class="dakhl-ph-stats">
                        <div class="dakhl-ph-stat-card dakhl-ph-stat-lowest">
                            <div class="dakhl-ph-stat-icon">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="6 9 12 15 18 9"></polyline></svg>
                            </div>
                            <div class="dakhl-ph-stat-info">
                                <span class="dakhl-ph-stat-label">کمترین قیمت</span>
                                <span class="dakhl-ph-stat-val dakhl-ph-lowest-val">---</span>
                                <span class="dakhl-ph-stat-date dakhl-ph-lowest-date"></span>
                            </div>
                        </div>

                        <div class="dakhl-ph-stat-card dakhl-ph-stat-highest">
                            <div class="dakhl-ph-stat-icon">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="18 15 12 9 6 15"></polyline></svg>
                            </div>
                            <div class="dakhl-ph-stat-info">
                                <span class="dakhl-ph-stat-label">بیشترین قیمت</span>
                                <span class="dakhl-ph-stat-val dakhl-ph-highest-val">---</span>
                                <span class="dakhl-ph-stat-date dakhl-ph-highest-date"></span>
                            </div>
                        </div>

                        <div class="dakhl-ph-stat-card dakhl-ph-stat-current">
                            <div class="dakhl-ph-stat-icon">
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                            </div>
                            <div class="dakhl-ph-stat-info">
                                <span class="dakhl-ph-stat-label">قیمت فعلی</span>
                                <span class="dakhl-ph-stat-val dakhl-ph-current-val">---</span>
                                <span class="dakhl-ph-stat-status">به‌روزرسانی شده</span>
                            </div>
                        </div>
                    </div>

                    <!-- Range Selector Bar -->
                    <div class="dakhl-ph-filter-bar">
                        <span class="dakhl-ph-filter-title">بازه زمانی:</span>
                        <div class="dakhl-ph-ranges">
                            <button type="button" class="dakhl-ph-range-btn active" data-range="30d">۳۰ روز اخیر</button>
                            <button type="button" class="dakhl-ph-range-btn" data-range="90d">۳ ماه اخیر</button>
                            <button type="button" class="dakhl-ph-range-btn" data-range="180d">۶ ماه اخیر</button>
                            <button type="button" class="dakhl-ph-range-btn" data-range="all">کل دوره</button>
                        </div>
                    </div>

                    <!-- Chart Container -->
                    <div class="dakhl-ph-chart-container">
                        <div class="dakhl-ph-loading">
                            <div class="dakhl-ph-spinner"></div>
                            <span>در حال دریافت اطلاعات تغییرات قیمت...</span>
                        </div>
                        <div class="dakhl-ph-empty" style="display:none;">
                            <svg viewBox="0 0 24 24" width="32" height="32" fill="none" stroke="#94a3b8" stroke-width="1.8"><circle cx="12" cy="12" r="10"></circle><line x1="8" y1="12" x2="16" y2="12"></line></svg>
                            <p>اطلاعاتی برای بازه زمانی انتخابی یافت نشد.</p>
                        </div>
                        <canvas id="dakhlPriceChartCanvas"></canvas>
                    </div>

                    <!-- Notice / Reassurance -->
                    <div class="dakhl-ph-footer-note">
                        <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <line x1="12" y1="16" x2="12" y2="12"></line>
                            <line x1="12" y1="8" x2="12.01" y2="8"></line>
                        </svg>
                        <span>تمامی قیمت‌ها بر اساس تغییرات رسمی ثبت‌شده در سیستم فروشگاه نمایش داده می‌شوند.</span>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Register Admin Meta Box on Product Edit page
     */
    public function register_admin_metabox() {
        add_meta_box(
            'dakhl_product_price_history_box',
            'تاریخچه قیمت‌های ثبت شده (قالب رخسار)',
            [$this, 'render_admin_metabox_content'],
            'product',
            'normal',
            'default'
        );
    }

    /**
     * Render Admin Meta Box Content
     */
    public function render_admin_metabox_content($post) {
        global $wpdb;
        $table_name = PriceHistoryDB::get_table_name();

        $rows = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM $table_name WHERE product_id = %d ORDER BY recorded_at DESC, id DESC LIMIT 50",
            $post->ID
        ));

        wp_nonce_field('dakhl_admin_ph_nonce_action', 'dakhl_admin_ph_nonce');
        ?>
        <div class="dakhl-admin-ph-wrap" style="padding: 10px 0;">
            <p style="color: #64748b; font-size: 13px; margin-bottom: 12px;">
                در جدول زیر لیست تاریخچه قیمت‌های ثبت شده برای این کالا و متغیرهای آن را مشاهده می‌کنید. در صورت وجود رکورد اشتباه می‌توانید آن را حذف نمایید.
            </p>
            <?php if (empty($rows)) : ?>
                <div style="padding: 12px; background: #f8fafc; border: 1px dashed #cbd5e1; border-radius: 6px; text-align: center; color: #64748b;">
                    هنوز رکوردی در تاریخچه قیمت این محصول ثبت نشده است. (با اولین ویرایش یا مشاهده محصول به صورت خودکار ثبت خواهد شد).
                </div>
            <?php else : ?>
                <table class="widefat fixed striped" style="border-radius: 6px; overflow: hidden; border: 1px solid #e2e8f0;">
                    <thead>
                        <tr>
                            <th style="width: 50px;">شناسه</th>
                            <th style="width: 130px;">تاریخ ثبت</th>
                            <th style="width: 90px;">نوع کالا</th>
                            <th>قیمت عادی</th>
                            <th>قیمت حراج</th>
                            <th>قیمت نهایی</th>
                            <th style="width: 80px; text-align: center;">عملیات</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $r) : 
                            $var_label = $r->variation_id > 0 ? ('متغیر #' . $r->variation_id) : 'محصول اصلی';
                            $ts = strtotime($r->recorded_at);
                            $jalali = self::format_jalali($ts, 'Y/m/d H:i');
                        ?>
                        <tr id="dakhl-ph-row-<?php echo esc_attr($r->id); ?>">
                            <td><?php echo esc_html($r->id); ?></td>
                            <td><?php echo esc_html($jalali); ?></td>
                            <td><span style="font-size: 11px; background: #f1f5f9; padding: 2px 6px; border-radius: 4px;"><?php echo esc_html($var_label); ?></span></td>
                            <td><?php echo esc_html(number_format((float)$r->regular_price)); ?> تومان</td>
                            <td><?php echo $r->sale_price !== null ? esc_html(number_format((float)$r->sale_price)) . ' تومان' : '-'; ?></td>
                            <td><strong style="color: #0f766e;"><?php echo esc_html(number_format((float)$r->final_price)); ?> تومان</strong></td>
                            <td style="text-align: center;">
                                <button type="button" 
                                        class="button button-small dakhl-del-ph-btn" 
                                        data-id="<?php echo esc_attr($r->id); ?>" 
                                        style="color: #ef4444; border-color: #fca5a5;">
                                    حذف
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <script>
                jQuery(document).ready(function($) {
                    $('.dakhl-del-ph-btn').on('click', function(e) {
                        e.preventDefault();
                        if (!confirm('آیا از حذف این رکورد از تاریخچه قیمت اطمینان دارید؟')) return;
                        var btn = $(this);
                        var recordId = btn.data('id');
                        btn.prop('disabled', true).text('...');
                        $.post(ajaxurl, {
                            action: 'dakhl_delete_price_history',
                            id: recordId,
                            nonce: $('#dakhl_admin_ph_nonce').val()
                        }, function(res) {
                            if (res.success) {
                                $('#dakhl-ph-row-' + recordId).fadeOut(300, function() { $(this).remove(); });
                            } else {
                                alert(res.data ? res.data.message : 'خطا در حذف رکورد');
                                btn.prop('disabled', false).text('حذف');
                            }
                        });
                    });
                });
                </script>
            <?php endif; ?>
        </div>
        <?php
    }

    /**
     * AJAX handler for admin deleting a record
     */
    public function ajax_delete_record() {
        if (!current_user_can('edit_products')) {
            wp_send_json_error(['message' => 'دسترسی غیرمجاز.']);
        }

        check_ajax_referer('dakhl_admin_ph_nonce_action', 'nonce');

        $id = isset($_POST['id']) ? absint($_POST['id']) : 0;
        if (!$id) {
            wp_send_json_error(['message' => 'شناسه رکورد نامعتبر است.']);
        }

        global $wpdb;
        $table_name = PriceHistoryDB::get_table_name();
        $deleted = $wpdb->delete($table_name, ['id' => $id], ['%d']);

        if ($deleted) {
            wp_send_json_success();
        } else {
            wp_send_json_error(['message' => 'حذف رکورد با شکست مواجه شد.']);
        }
    }

    /**
     * Format timestamp to Jalali string safely
     */
    public static function format_jalali($timestamp, $format = 'Y/m/d') {
        if (function_exists('jdate')) {
            return jdate($format, $timestamp);
        }
        if (function_exists('wp_date')) {
            return wp_date($format, $timestamp);
        }
        return date($format, $timestamp);
    }

    /**
     * Convert English digits to Persian digits with thousands separator
     */
    public static function format_number_persian($number) {
        $formatted = number_format((float)$number, 0, '.', ',');
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return str_replace($en, $fa, $formatted);
    }
}
