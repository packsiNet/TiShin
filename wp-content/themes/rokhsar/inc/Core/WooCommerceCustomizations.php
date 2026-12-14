<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

class WooCommerceCustomizations {
    public function __construct() {
        if (!class_exists('WooCommerce')) {
            return;
        }

        // Backend: Add English title field
        add_action('edit_form_after_title', [$this, 'add_english_title_field']);
        add_action('save_post', [$this, 'save_english_title_field']);

        // Backend: Dakhl Product Data Tab & Review Summary Fields
        add_filter('product_type_options', [$this, 'add_call_for_price_product_type_option']);
        add_filter('woocommerce_product_data_tabs', [$this, 'add_dakhl_product_data_tab']);
        add_action('woocommerce_product_data_panels', [$this, 'render_dakhl_product_data_panel']);
        add_action('woocommerce_process_product_meta', [$this, 'save_dakhl_product_data_fields']);
        add_action('admin_head', [$this, 'enqueue_dakhl_product_admin_styles']);

        // Restrictions for Call for Price
        add_filter('woocommerce_is_purchasable', [$this, 'dakhl_call_for_price_is_purchasable'], 10, 2);
        add_filter('woocommerce_add_to_cart_validation', [$this, 'dakhl_call_for_price_add_to_cart_validation'], 10, 3);

        // Remove default WooCommerce sale badge (حراج)
        remove_action('woocommerce_before_single_product_summary', 'woocommerce_show_product_sale_flash', 10);
        remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);
        add_filter('woocommerce_sale_flash', '__return_false');

        // Suppress duplicate default WooCommerce out-of-stock badge on single product
        add_filter('woocommerce_get_stock_html', [$this, 'suppress_single_product_stock_html'], 10, 2);

        // Remove default archive description from top (it is rendered at the bottom in custom SEO box)
        remove_action('woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10);
        remove_action('woocommerce_archive_description', 'woocommerce_product_archive_description', 10);

        // Frontend: Custom Title Output
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_title', 5);
        add_action('woocommerce_single_product_summary', [$this, 'custom_single_title'], 5);
        add_action('woocommerce_single_product_summary', [$this, 'dakhl_product_stats_row'], 6);
        add_action('woocommerce_single_product_summary', [$this, 'dakhl_desktop_trust_and_highlights'], 7);
        add_action('wp_footer', [$this, 'dakhl_ai_summary_modal']);
        add_action('wp_footer', [$this, 'dakhl_desktop_size_guide_modal']);
        add_action('wp_footer', [$this, 'dakhl_render_toast_fsp_source'], 99);

        // Layout: Split Summary into Left Buy Box and Middle Column
        $desktop_buy_box_enable = Helper::get_option('product_desktop_buy_box_enable', '1');
        if ((string)$desktop_buy_box_enable === '1') {
            add_action('woocommerce_single_product_summary', [$this, 'dakhl_left_buy_box'], 1);
        }
        add_action('woocommerce_single_product_summary', [$this, 'dakhl_middle_col_start'], 2);
        
        // Wonder Deal Banner
        add_action('woocommerce_single_product_summary', [$this, 'dakhl_wonder_deal_banner'], 3);
        
        // Fix Shamsi sale dates when saving in admin
        add_action('woocommerce_admin_process_variation_object', [$this, 'dakhl_fix_variation_sale_dates'], 10, 2);
        add_action('woocommerce_save_product_variation', [$this, 'dakhl_save_product_variation_dates'], 10, 2);
        add_action('woocommerce_ajax_save_product_variations', [$this, 'dakhl_ajax_save_variation_dates'], 101, 1);
        add_action('woocommerce_process_product_meta', [$this, 'dakhl_fix_product_sale_dates'], 99, 1);
        add_filter('woocommerce_available_variation', [$this, 'dakhl_add_variation_sale_data'], 10, 3);
        if (is_admin()) {
            add_action('current_screen', function($screen) {
                if ($screen && $screen->id === 'product' && method_exists($this, 'dakhl_admin_product_variation_fix_script')) {
                    add_action('admin_footer', [$this, 'dakhl_admin_product_variation_fix_script']);
                }
            });
        }
        
        // Add Brand above the title
        add_action('woocommerce_single_product_summary', [$this, 'dakhl_middle_col_brand'], 3);
        
        // Cart Fragments for AJAX Updates
        add_filter('woocommerce_add_to_cart_fragments', [$this, 'update_cart_badges']);
        add_filter('body_class', [$this, 'dakhl_product_body_classes']);

        // Fallback variable product images and gallery from variations if parent has none
        add_filter('woocommerce_product_get_image_id', [$this, 'fallback_variable_product_image_id'], 10, 2);
        add_filter('woocommerce_product_get_gallery_image_ids', [$this, 'fallback_variable_product_gallery_image_ids'], 10, 2);

        add_action('woocommerce_single_product_summary', [$this, 'dakhl_middle_col_end'], 100);

        if ((string)$desktop_buy_box_enable === '1') {
            // Move variations and simple add-to-cart to left column
            remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_add_to_cart', 30);
            add_action('dakhl_after_buy_box', 'woocommerce_template_single_add_to_cart', 10);
        }

        // Add Product Attributes List (Max 3)
        add_action('woocommerce_single_product_summary', [$this, 'dakhl_middle_col_attributes'], 25);

        // Move short description to the bottom of the middle column
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 20);
        add_action('woocommerce_single_product_summary', 'woocommerce_template_single_excerpt', 30);

        // Convert WooCommerce prices to Persian numbers
        add_filter('wc_price', [$this, 'dakhl_convert_to_persian_numbers'], 10, 4);

        // Shop loop columns (5 columns per row) and configurable products per page with pre-caching
        $dakhl_per_page_fn = function() {
            $configured = intval(Helper::get_option('shop_products_per_page', '15'));
            return $configured > 0 ? $configured : 15;
        };
        add_filter('loop_shop_columns', function() { return 5; }, 99);
        add_filter('loop_shop_per_page', $dakhl_per_page_fn, 99);
        add_action('woocommerce_product_query', function($q) use ($dakhl_per_page_fn) {
            if (!is_admin() && $q->is_main_query()) {
                $q->set('posts_per_page', $dakhl_per_page_fn());
                $q->set('update_post_meta_cache', true);
                $q->set('update_post_term_cache', true);
            }
        }, 99);
        add_action('pre_get_posts', function($q) use ($dakhl_per_page_fn) {
            if (!is_admin() && $q->is_main_query() && (function_exists('is_shop') && (is_shop() || is_product_taxonomy() || is_product_category() || is_product_tag()))) {
                $q->set('posts_per_page', $dakhl_per_page_fn());
                $q->set('update_post_meta_cache', true);
                $q->set('update_post_term_cache', true);
            }
        }, 99);

        // Auto-purge shop category pills transient cache on taxonomy/product changes
        $purge_cat_cache = function() {
            delete_transient('dakhl_shop_cats_pills_html');
        };
        add_action('created_product_cat', $purge_cat_cache);
        add_action('edited_product_cat', $purge_cat_cache);
        add_action('delete_product_cat', $purge_cat_cache);
        add_action('woocommerce_update_product', $purge_cat_cache);

        // Remove default WooCommerce data tabs
        add_filter('woocommerce_product_tabs', [$this, 'remove_default_tabs'], 98);


        add_filter('woocommerce_product_tabs', [$this, 'remove_description_tab'], 98);
        
        // Remove default tabs renderer completely
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_product_data_tabs', 10);
        // Hook our custom comments section
        add_action('woocommerce_after_single_product_summary', [$this, 'dakhl_custom_comments_section'], 10);

        // Allow product reviews to show in the main WP Comments menu
        add_action('admin_init', [$this, 'show_reviews_in_main_comments_menu']);

        // Replace default related products with custom swiper
        remove_action('woocommerce_after_single_product_summary', 'woocommerce_output_related_products', 20);
        add_action('woocommerce_after_single_product_summary', [$this, 'dakhl_custom_unified_info_section'], 5);
        add_action('woocommerce_after_single_product_summary', [$this, 'dakhl_desktop_product_description_box'], 6);
        add_action('woocommerce_after_single_product_summary', [$this, 'dakhl_custom_related_products_slider'], 15);

        // Track recently viewed products
        add_action('template_redirect', [$this, 'track_recently_viewed_products'], 20);

        // Display recently viewed carousel on cart page (active and empty cart)
        add_action('woocommerce_after_cart', [$this, 'dakhl_cart_recently_viewed_carousel']);
        add_action('woocommerce_cart_is_empty', [$this, 'dakhl_cart_recently_viewed_carousel'], 25);
        remove_action('woocommerce_cart_is_empty', 'wc_empty_cart_message', 10);

        // Multisite & Subfolder Classic Cart / Checkout Enforcement & Block Neutralization
        add_filter('woocommerce_create_pages', [$this, 'filter_woocommerce_create_pages'], 999);
        add_filter('pre_render_block', [$this, 'intercept_woocommerce_blocks_pre_render'], 10, 2);
        add_filter('the_content', [$this, 'filter_cart_checkout_page_content'], 1);
        add_action('wp_enqueue_scripts', [$this, 'ensure_classic_cart_checkout_assets'], 99);
        add_action('template_redirect', [$this, 'auto_heal_cart_checkout_on_visit'], 1);
        add_action('init', [$this, 'maybe_sync_multisite_cart_pages'], 20);
        add_action('wp_initialize_site', [$this, 'handle_new_multisite_subsite'], 20, 1);

        // Remove default breadcrumb
        remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);

        // Change Currency Symbol to Toman Custom Style
        add_filter('woocommerce_currency_symbol', [$this, 'change_currency_to_toman'], 10, 2);

        // Filter Attribute Labels to Persian
        add_filter('woocommerce_attribute_label', [$this, 'filter_woocommerce_attribute_label'], 10, 3);
        
        // Force Price Format (Amount then Symbol)
        add_filter('woocommerce_price_format', [$this, 'custom_price_format'], 10, 2);
        
        // Force Comma as Thousand Separator
        add_filter('wc_get_price_thousand_separator', [$this, 'dakhl_price_comma']);
        
        // Only show base price for variable products (remove range)
        add_filter('woocommerce_variable_sale_price_html', [$this, 'dakhl_variable_price_format'], 10, 2);
        add_filter('woocommerce_variable_price_html', [$this, 'dakhl_variable_price_format'], 10, 2);

        // Default WooCommerce rating is restored for desktop (hidden on mobile via CSS)
        remove_action('woocommerce_single_product_summary', 'woocommerce_template_single_rating', 10);
        
        // Remove loop default hooks (star rating and sale flash) since we have custom loop card
        remove_action('woocommerce_after_shop_loop_item_title', 'woocommerce_template_loop_rating', 5);
        remove_action('woocommerce_before_shop_loop_item_title', 'woocommerce_show_product_loop_sale_flash', 10);
        
        // Product Like System Hooks
        add_action('wp_ajax_dakhl_product_like', [$this, 'handle_product_like']);
        add_action('wp_ajax_nopriv_dakhl_product_like', [$this, 'handle_product_like']);
        add_action('woocommerce_after_main_content', [$this, 'dakhl_product_like_script']);
        add_action('woocommerce_after_main_content', [$this, 'dakhl_mobile_sticky_cart'], 999);

        // Dedicated Single Product AJAX Add to Cart
        add_action('wp_ajax_dakhl_ajax_add_to_cart', [$this, 'dakhl_ajax_add_to_cart_callback']);
        add_action('wp_ajax_nopriv_dakhl_ajax_add_to_cart', [$this, 'dakhl_ajax_add_to_cart_callback']);

        // Save Cart Address AJAX Hook
        add_action('wp_ajax_dakhl_save_cart_address', [$this, 'handle_save_cart_address']);
        add_action('wp_ajax_nopriv_dakhl_save_cart_address', [$this, 'handle_save_cart_address']);

        // Mobile Header PJAX fix
        add_action('woocommerce_before_main_content', [$this, 'render_single_product_mobile_header'], 1);
        
        // Switch active address
        add_action('wp_ajax_dakhl_set_active_address', [$this, 'handle_set_active_address']);
        add_action('wp_ajax_nopriv_dakhl_set_active_address', [$this, 'handle_set_active_address']);
        
        add_action('wp_ajax_dakhl_set_shipping_method', [$this, 'handle_set_shipping_method']);
        add_action('wp_ajax_nopriv_dakhl_set_shipping_method', [$this, 'handle_set_shipping_method']);

        add_action('wp_ajax_dakhl_submit_order', [$this, 'handle_submit_order']);
        add_action('wp_ajax_nopriv_dakhl_submit_order', [$this, 'handle_submit_order']);
        add_action('woocommerce_checkout_process', [$this, 'check_login_at_checkout']);

        // AJAX Update Cart Item Quantity & Remove
        add_action('wp_ajax_dakhl_ajax_update_cart_item', [$this, 'dakhl_ajax_update_cart_item_callback']);
        add_action('wp_ajax_nopriv_dakhl_ajax_update_cart_item', [$this, 'dakhl_ajax_update_cart_item_callback']);
        add_action('wp_ajax_dakhl_ajax_clear_cart', [$this, 'dakhl_ajax_clear_cart_callback']);
        add_action('wp_ajax_nopriv_dakhl_ajax_clear_cart', [$this, 'dakhl_ajax_clear_cart_callback']);

        // Make checkout postcode optional if configured
        add_filter('woocommerce_default_address_fields', [$this, 'filter_default_address_fields'], 999);
        add_filter('woocommerce_checkout_fields', [$this, 'filter_checkout_fields'], 9999);

        // Dedicated AJAX endpoint to fetch fresh shipping methods
        add_action('wp_ajax_dakhl_get_shipping_methods', [$this, 'handle_get_shipping_methods']);
        add_action('wp_ajax_nopriv_dakhl_get_shipping_methods', [$this, 'handle_get_shipping_methods']);

        // Dedicated AJAX endpoint to fetch cities for a province
        add_action('wp_ajax_dakhl_get_cities', [$this, 'handle_get_cities']);
        add_action('wp_ajax_nopriv_dakhl_get_cities', [$this, 'handle_get_cities']);

        // AJAX Apply & Remove Coupon Hooks
        add_action('wp_ajax_dakhl_apply_coupon', [$this, 'handle_ajax_apply_coupon']);
        add_action('wp_ajax_nopriv_dakhl_apply_coupon', [$this, 'handle_ajax_apply_coupon']);
        add_action('wp_ajax_dakhl_remove_coupon', [$this, 'handle_ajax_remove_coupon']);
        add_action('wp_ajax_nopriv_dakhl_remove_coupon', [$this, 'handle_ajax_remove_coupon']);

        // AJAX Search Hook
        add_action('wp_ajax_dakhl_ajax_search', [$this, 'handle_ajax_search']);
        add_action('wp_ajax_nopriv_dakhl_ajax_search', [$this, 'handle_ajax_search']);

        // Route /checkout/shipping/ and /checkout/payment/ to the Cart page without needing rewrite rules
        add_action('parse_request', [$this, 'route_checkout_steps_to_cart']);

        // Persian WooCommerce Shipping & Zone Compatibility
        add_filter('woocommerce_cart_shipping_packages', [$this, 'filter_shipping_packages_for_persian_plugins'], 99);
        add_filter('woocommerce_shipping_pws_methods_is_available', [$this, 'filter_pws_methods_is_available'], 99, 3);
        add_filter('woocommerce_package_rates', [$this, 'filter_package_rates_for_free_shipping'], 99, 2);

        // Normalize state codes for WooCommerce checkout validation
        add_filter('woocommerce_checkout_posted_data', [$this, 'filter_checkout_posted_data'], 999);

        // Guest checkout support when SMS authentication is disabled
        if (!class_exists(\LuxeCommerce\Commerce\CheckoutAccount::class) && \Dakhl\Core\Helper::get_option('auth_enable_sms', '1') !== '1') {
            add_filter('woocommerce_checkout_registration_required', '__return_false');
            add_filter('pre_option_woocommerce_enable_guest_checkout', function() { return 'yes'; });
        }

        // Custom Badge field for WooCommerce Shipping Method Instances
        add_filter('woocommerce_shipping_instance_form_fields_flat_rate', [self::class, 'add_shipping_instance_badge_field'], 20);
        add_filter('woocommerce_shipping_instance_form_fields_free_shipping', [self::class, 'add_shipping_instance_badge_field'], 20);
        add_filter('woocommerce_shipping_instance_form_fields_local_pickup', [self::class, 'add_shipping_instance_badge_field'], 20);

        // Dynamically register for any other shipping methods via woocommerce_shipping_methods filter
        add_filter('woocommerce_shipping_methods', function($methods) {
            if (is_array($methods)) {
                foreach (array_keys($methods) as $method_id) {
                    add_filter('woocommerce_shipping_instance_form_fields_' . $method_id, [\Dakhl\Core\WooCommerceCustomizations::class, 'add_shipping_instance_badge_field'], 20);
                }
            }
            return $methods;
        }, 9999);
    }

    /**
     * Suppress duplicate default WooCommerce out-of-stock badge on single product page
     * (Rokhsar handles stock indicators natively inside its unified buy box).
     */
    public function suppress_single_product_stock_html($html, $product) {
        if ((function_exists('is_product') && is_product()) || (function_exists('is_singular') && is_singular('product'))) {
            return '';
        }
        return $html;
    }

    public function render_single_product_mobile_header() {
        if (is_singular('product')) {
            echo '<div class="single-product-mobile-header-wrapper">';
            get_template_part('template-parts/single-product-mobile-header');
            echo '</div>';
        }
    }

    public function route_checkout_steps_to_cart($wp) {
        if (isset($wp->request) && preg_match('#^checkout/(shipping|payment)/?$#', $wp->request, $matches)) {
            $step = $matches[1] ?? '';
            if ($step === 'shipping' && function_exists('WC') && WC()->cart && !WC()->cart->needs_shipping()) {
                $checkout_base = function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/');
                wp_safe_redirect(rtrim($checkout_base, '/') . '/payment/');
                exit;
            }
            if (function_exists('wc_get_page_id')) {
                $cart_id = wc_get_page_id('cart');
                if ($cart_id) {
                    $cart_slug = get_post_field('post_name', $cart_id);
                    $wp->query_vars['pagename'] = $cart_slug;
                    $wp->query_vars['name'] = $cart_slug;
                    $wp->query_vars['page_id'] = $cart_id;
                    unset($wp->query_vars['error']);
                }
            }
        }
    }

    /**
     * Normalizes any input state representation (code, number, Persian name, variant)
     * into a valid WooCommerce IR state key matching WC()->countries->get_states('IR').
     */
    public static function normalize_iran_state($input_state) {
        $valid_states = function_exists('WC') && WC()->countries ? (array) WC()->countries->get_states('IR') : [];
        if (empty($valid_states)) {
            return !empty($input_state) ? $input_state : 'THR';
        }

        $input_state = trim((string) $input_state);
        if ($input_state === '') {
            $first_key = array_key_first($valid_states);
            return $first_key ?: 'THR';
        }

        // 1. Direct match with array keys
        if (array_key_exists($input_state, $valid_states)) {
            return $input_state;
        }

        // 2. Case-insensitive key match (e.g. 'thr' -> 'THR')
        foreach ($valid_states as $k => $v) {
            if (strcasecmp((string)$k, $input_state) === 0) {
                return $k;
            }
        }

        // Helper to normalize Persian characters (ی, ک, نیم‌فاصله, etc.)
        $normalize_fa = function($str) {
            $str = str_replace(['ي', 'ك', 'ة', '‌', ' '], ['ی', 'ک', 'ه', '', ''], (string)$str);
            return trim($str);
        };

        $clean_input = $normalize_fa($input_state);

        // 3. Direct match with array values (Persian names)
        foreach ($valid_states as $k => $v) {
            if ($normalize_fa($v) === $clean_input) {
                return $k;
            }
        }

        // 4. Comprehensive province mapping database (Codes, Numeric IDs, Standard Persian Names)
        $province_map = [
            'THR' => ['codes' => ['THR', 'TE', '30'], 'name' => 'تهران'],
            'ABZ' => ['codes' => ['ABZ', '31'], 'name' => 'البرز'],
            'EAZ' => ['codes' => ['EAZ', 'AE', '81'], 'name' => 'آذربایجان شرقی'],
            'WAZ' => ['codes' => ['WAZ', 'AW', '153'], 'name' => 'آذربایجان غربی'],
            'ADL' => ['codes' => ['ADL', 'AR', '268'], 'name' => 'اردبیل'],
            'ESF' => ['codes' => ['ESF', 'IS', '288'], 'name' => 'اصفهان'],
            'ILM' => ['codes' => ['ILM', 'IL', '339'], 'name' => 'ایلام'],
            'BHR' => ['codes' => ['BHR', 'BU', '417'], 'name' => 'بوشهر'],
            'CHB' => ['codes' => ['CHB', 'CB', '505'], 'name' => 'چهارمحال و بختیاری'],
            'SKH' => ['codes' => ['SKH', 'KJ', '622'], 'name' => 'خراسان جنوبی'],
            'RKH' => ['codes' => ['RKH', 'KV', '686'], 'name' => 'خراسان رضوی'],
            'NKH' => ['codes' => ['NKH', 'KS', '708'], 'name' => 'خراسان شمالی'],
            'KHZ' => ['codes' => ['KHZ', 'KZ', '743'], 'name' => 'خوزستان'],
            'ZJN' => ['codes' => ['ZJN', 'ZN', '771'], 'name' => 'زنجان'],
            'SMN' => ['codes' => ['SMN', 'SM', '811'], 'name' => 'سمنان'],
            'SBN' => ['codes' => ['SBN', 'SB', '855'], 'name' => 'سیستان و بلوچستان'],
            'FRS' => ['codes' => ['FRS', 'FA', '880'], 'name' => 'فارس'],
            'GZN' => ['codes' => ['GZN', 'QZ', '912'], 'name' => 'قزوین'],
            'QHM' => ['codes' => ['QHM', 'QM', '933'], 'name' => 'قم'],
            'KRD' => ['codes' => ['KRD', 'KD', '984'], 'name' => 'کردستان'],
            'KRN' => ['codes' => ['KRN', 'KR', '1011'], 'name' => 'کرمان'],
            'KRH' => ['codes' => ['KRH', 'KN', '1018'], 'name' => 'کرمانشاه'],
            'KBH' => ['codes' => ['KBH', 'KB', '1051'], 'name' => 'کهگیلویه و بویراحمد'],
            'GLS' => ['codes' => ['GLS', 'GO', '1129'], 'name' => 'گلستان'],
            'GIL' => ['codes' => ['GIL', 'GI', '1165'], 'name' => 'گیلان'],
            'LRS' => ['codes' => ['LRS', 'LO', '1186'], 'name' => 'لرستان'],
            'MZND'=> ['codes' => ['MZND', 'MZ', '1221'], 'name' => 'مازندران'],
            'MKZ' => ['codes' => ['MKZ', 'MR', '1277'], 'name' => 'مرکزی'],
            'HRZ' => ['codes' => ['HRZ', 'HZ', '1309'], 'name' => 'هرمزگان'],
            'HDN' => ['codes' => ['HDN', 'HD', '1348'], 'name' => 'همدان'],
            'YZD' => ['codes' => ['YZD', 'YA', '1395'], 'name' => 'یزد'],
        ];

        // Find matching province from our DB
        $matched_std_code = null;
        $matched_name = null;

        foreach ($province_map as $std_code => $info) {
            // Check codes & aliases
            foreach ($info['codes'] as $c) {
                if (strcasecmp((string)$c, $input_state) === 0) {
                    $matched_std_code = $std_code;
                    $matched_name = $info['name'];
                    break 2;
                }
            }
            // Check Persian name
            if ($normalize_fa($info['name']) === $clean_input || mb_stripos($clean_input, $normalize_fa($info['name'])) !== false || mb_stripos($normalize_fa($info['name']), $clean_input) !== false) {
                $matched_std_code = $std_code;
                $matched_name = $info['name'];
                break;
            }
        }

        if ($matched_std_code) {
            // If WC valid states has this standard code as key
            if (array_key_exists($matched_std_code, $valid_states)) {
                return $matched_std_code;
            }
            // If WC valid states has any alias code as key
            if (!empty($province_map[$matched_std_code]['codes'])) {
                foreach ($province_map[$matched_std_code]['codes'] as $alias_c) {
                    if (array_key_exists($alias_c, $valid_states)) {
                        return $alias_c;
                    }
                }
            }
            // If WC valid states uses Persian names as keys
            foreach ($valid_states as $k => $v) {
                if ($normalize_fa($k) === $normalize_fa($matched_name)) {
                    return $k;
                }
            }
            // If WC valid states has value matching matched name
            foreach ($valid_states as $k => $v) {
                if ($normalize_fa($v) === $normalize_fa($matched_name)) {
                    return $k;
                }
            }
        }

        // 5. Fallback: first available valid key
        $first_key = array_key_first($valid_states);
        return $first_key ?: 'THR';
    }

    public function filter_checkout_posted_data($data) {
        if (!empty($data['billing_country']) && $data['billing_country'] === 'IR') {
            $data['billing_state'] = self::normalize_iran_state($data['billing_state'] ?? '');
        }
        if (!empty($data['shipping_country']) && $data['shipping_country'] === 'IR') {
            $data['shipping_state'] = self::normalize_iran_state($data['shipping_state'] ?? '');
        }
        return $data;
    }

    public function filter_default_address_fields($fields) {
        if (\Dakhl\Core\Helper::get_option('checkout_postcode_required', '1') !== '1') {
            if (isset($fields['postcode'])) {
                $fields['postcode']['required'] = false;
            }
        }
        if (\Dakhl\Core\Helper::get_option('checkout_address_required', '1') !== '1') {
            if (isset($fields['address_1'])) {
                $fields['address_1']['required'] = false;
            }
        }
        if (\Dakhl\Core\Helper::get_option('checkout_name_required', '1') !== '1') {
            if (isset($fields['first_name'])) {
                $fields['first_name']['required'] = false;
            }
            if (isset($fields['last_name'])) {
                $fields['last_name']['required'] = false;
            }
        }
        if (\Dakhl\Core\Helper::get_option('checkout_city_required', '1') !== '1') {
            if (isset($fields['city'])) {
                $fields['city']['required'] = false;
            }
            if (isset($fields['state'])) {
                $fields['state']['required'] = false;
            }
        }
        return $fields;
    }

    public function filter_checkout_fields($fields) {
        $postcode_optional = (\Dakhl\Core\Helper::get_option('checkout_postcode_required', '1') !== '1');
        $address_optional  = (\Dakhl\Core\Helper::get_option('checkout_address_required', '1') !== '1');
        $name_optional     = (\Dakhl\Core\Helper::get_option('checkout_name_required', '1') !== '1');
        $city_optional     = (\Dakhl\Core\Helper::get_option('checkout_city_required', '1') !== '1');

        if ($postcode_optional) {
            if (isset($fields['billing']['billing_postcode'])) $fields['billing']['billing_postcode']['required'] = false;
            if (isset($fields['shipping']['shipping_postcode'])) $fields['shipping']['shipping_postcode']['required'] = false;
        }
        if ($address_optional) {
            if (isset($fields['billing']['billing_address_1'])) $fields['billing']['billing_address_1']['required'] = false;
            if (isset($fields['shipping']['shipping_address_1'])) $fields['shipping']['shipping_address_1']['required'] = false;
        }
        if ($name_optional) {
            if (isset($fields['billing']['billing_first_name'])) $fields['billing']['billing_first_name']['required'] = false;
            if (isset($fields['billing']['billing_last_name'])) $fields['billing']['billing_last_name']['required'] = false;
            if (isset($fields['shipping']['shipping_first_name'])) $fields['shipping']['shipping_first_name']['required'] = false;
            if (isset($fields['shipping']['shipping_last_name'])) $fields['shipping']['shipping_last_name']['required'] = false;
        }
        if ($city_optional) {
            if (isset($fields['billing']['billing_city'])) $fields['billing']['billing_city']['required'] = false;
            if (isset($fields['shipping']['shipping_city'])) $fields['shipping']['shipping_city']['required'] = false;
            if (isset($fields['billing']['billing_state'])) $fields['billing']['billing_state']['required'] = false;
            if (isset($fields['shipping']['shipping_state'])) $fields['shipping']['shipping_state']['required'] = false;
        }
        if (\Dakhl\Core\Helper::get_option('auth_enable_sms', '1') !== '1') {
            if (isset($fields['billing']['billing_phone'])) $fields['billing']['billing_phone']['required'] = false;
        }
        return $fields;
    }

    public function handle_save_cart_address() {
        $state            = isset($_POST['state']) ? sanitize_text_field($_POST['state']) : '';
        $normalized_state = self::normalize_iran_state($state);
        $city             = isset($_POST['city']) ? sanitize_text_field($_POST['city']) : '';
        $city_name        = isset($_POST['city_name']) ? sanitize_text_field($_POST['city_name']) : '';
        $first_name       = isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '';
        $last_name        = isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '';
        $full_address     = isset($_POST['full_address']) ? sanitize_text_field($_POST['full_address']) : '';
        $postcode         = isset($_POST['postcode']) ? sanitize_text_field($_POST['postcode']) : '';
        $national_code    = isset($_POST['national_code']) ? sanitize_text_field($_POST['national_code']) : '';
        $fida_code        = isset($_POST['fida_code']) ? sanitize_text_field($_POST['fida_code']) : '';
        $plaque           = isset($_POST['plaque']) ? sanitize_text_field($_POST['plaque']) : '';
        $unit             = isset($_POST['unit']) ? sanitize_text_field($_POST['unit']) : '';
        $is_foreign       = isset($_POST['is_foreign']) && $_POST['is_foreign'] === 'true';
        $other_recipient  = isset($_POST['other_recipient']) && $_POST['other_recipient'] === 'true';
        $recipient_name   = isset($_POST['recipient_name']) ? sanitize_text_field($_POST['recipient_name']) : '';
        $recipient_mobile = isset($_POST['recipient_mobile']) ? sanitize_text_field($_POST['recipient_mobile']) : '';

        // Tapin / PWS city name & ID mapping
        $is_tapin = class_exists('\\PWS_Tapin') && method_exists('\\PWS_Tapin', 'is_enable') && \PWS_Tapin::is_enable();
        if ($is_tapin) {
            if (is_numeric($city)) {
                if (empty($city_name) && method_exists('\\PWS_Tapin', 'get_city')) {
                    $city_name = (string) \PWS_Tapin::get_city(intval($city));
                }
            } else {
                if (empty($city_name)) {
                    $city_name = $city;
                }
                if (method_exists('\\PWS_Tapin', 'cities')) {
                    $st_int = intval($state ?: $normalized_state);
                    $tapin_c = \PWS_Tapin::cities($st_int);
                    $found_id = array_search($city, (array)$tapin_c, true);
                    if ($found_id !== false) {
                        $city = (string) $found_id;
                    }
                }
            }
        }
        if (empty($city_name)) {
            $city_name = $city;
        }

        $addr_data = [
            'state'            => $normalized_state,
            'city'             => $city,
            'city_name'        => $city_name,
            'first_name'       => $first_name,
            'last_name'        => $last_name,
            'full_address'     => $full_address,
            'postcode'         => $postcode,
            'national_code'    => $national_code,
            'fida_code'        => $fida_code,
            'plaque'           => $plaque,
            'unit'             => $unit,
            'is_foreign'       => $is_foreign,
            'other_recipient'  => $other_recipient,
            'recipient_name'   => $recipient_name,
            'recipient_mobile' => $recipient_mobile,
        ];

        if (function_exists('WC') && WC()->customer) {
            WC()->customer->set_billing_country('IR');
            if ($normalized_state) WC()->customer->set_billing_state($normalized_state);
            if ($city) WC()->customer->set_billing_city($city);
            if ($first_name) WC()->customer->set_billing_first_name($first_name);
            if ($last_name) WC()->customer->set_billing_last_name($last_name);
            if ($full_address) WC()->customer->set_billing_address_1($full_address);
            if ($postcode) WC()->customer->set_billing_postcode($postcode);

            WC()->customer->set_shipping_country('IR');
            if ($normalized_state) WC()->customer->set_shipping_state($normalized_state);
            if ($city) WC()->customer->set_shipping_city($city);

            $ship_first = ($other_recipient && $recipient_name) ? $recipient_name : $first_name;
            $ship_last  = ($other_recipient && $recipient_name) ? '' : $last_name;

            if ($ship_first) WC()->customer->set_shipping_first_name($ship_first);
            if ($ship_last) WC()->customer->set_shipping_last_name($ship_last);
            if ($full_address) WC()->customer->set_shipping_address_1($full_address);
            if ($postcode) WC()->customer->set_shipping_postcode($postcode);

            WC()->customer->save();
        }

        $addresses = [];
        $active_index = 0;
        $edit_index = isset($_POST['edit_index']) && $_POST['edit_index'] !== '' ? intval($_POST['edit_index']) : -1;

        if (is_user_logged_in()) {
            $user_id = get_current_user_id();
            $addresses = get_user_meta($user_id, 'dakhl_saved_addresses_list', true);
            if (!is_array($addresses)) $addresses = [];
            
            if ($edit_index >= 0 && isset($addresses[$edit_index])) {
                $addresses[$edit_index] = $addr_data;
                $active_index = $edit_index;
            } else {
                $addresses[] = $addr_data;
                $active_index = count($addresses) - 1;
            }
            
            update_user_meta($user_id, 'dakhl_saved_addresses_list', $addresses);
            
            if (function_exists('WC') && WC()->session) {
                WC()->session->set('dakhl_active_address_index', $active_index);
            }
        } else {
            if (function_exists('WC') && WC()->session) {
                $addresses = (array) WC()->session->get('dakhl_saved_addresses_list', []);
                
                if ($edit_index >= 0 && isset($addresses[$edit_index])) {
                    $addresses[$edit_index] = $addr_data;
                    $active_index = $edit_index;
                } else {
                    $addresses[] = $addr_data;
                    $active_index = count($addresses) - 1;
                }
                
                WC()->session->set('dakhl_saved_addresses_list', $addresses);
                WC()->session->set('dakhl_active_address_index', $active_index);
            }
        }

        if (function_exists('WC') && WC()->session) {
            WC()->session->set('dakhl_cart_address_data', $addr_data); // Legacy
            if (WC()->customer) {
                WC()->customer->set_shipping_country('IR');
                WC()->customer->set_billing_country('IR');
                $st = !empty($addr_data['province']) ? $addr_data['province'] : (!empty($addr_data['state']) ? $addr_data['state'] : '');
                $st = self::normalize_iran_state($st);
                if ($st) {
                    WC()->customer->set_shipping_state($st);
                    WC()->customer->set_billing_state($st);
                }
                if (!empty($addr_data['city'])) {
                    WC()->customer->set_shipping_city($addr_data['city']);
                    WC()->customer->set_billing_city($addr_data['city']);
                }
                if (!empty($addr_data['postcode'])) {
                    WC()->customer->set_shipping_postcode($addr_data['postcode']);
                    WC()->customer->set_billing_postcode($addr_data['postcode']);
                }
                WC()->customer->save();
            }
            if (WC()->cart) {
                WC()->cart->calculate_shipping();
                WC()->cart->calculate_totals();
            }
        }

        $shipping_html = $this->get_shipping_methods_html();
        $address_list_html = $this->get_address_list_html($addresses, $active_index);

        wp_send_json_success([
            'message' => 'آدرس با موفقیت ذخیره شد.', 
            'data' => $addr_data, 
            'active_index' => $active_index, 
            'addresses' => $addresses, 
            'shipping_html' => $shipping_html,
            'address_list_html' => $address_list_html
        ]);
    }

    public function handle_set_active_address() {
        $index = isset($_POST['index']) ? intval($_POST['index']) : 0;
        
        $addresses = [];
        if (is_user_logged_in()) {
            $addresses = get_user_meta(get_current_user_id(), 'dakhl_saved_addresses_list', true);
            if (!is_array($addresses)) $addresses = [];
        } else if (function_exists('WC') && WC()->session) {
            $addresses = (array) WC()->session->get('dakhl_saved_addresses_list', []);
        }

        if (isset($addresses[$index]) && function_exists('WC')) {
            $addr_data = $addresses[$index];
            
            if (WC()->session) {
                WC()->session->set('dakhl_active_address_index', $index);
                WC()->session->set('dakhl_cart_address_data', $addr_data); // Legacy fallback
            }

            // Set customer session info for accurate shipping calculation
            if (WC()->customer) {
                WC()->customer->set_shipping_country('IR');
                WC()->customer->set_billing_country('IR');
                $st = !empty($addr_data['province']) ? $addr_data['province'] : (!empty($addr_data['state']) ? $addr_data['state'] : '');
                $st = self::normalize_iran_state($st);
                if ($st) {
                    WC()->customer->set_shipping_state($st);
                    WC()->customer->set_billing_state($st);
                }
                if (!empty($addr_data['city'])) {
                    WC()->customer->set_shipping_city($addr_data['city']);
                    WC()->customer->set_billing_city($addr_data['city']);
                }
                if (!empty($addr_data['postcode'])) {
                    WC()->customer->set_shipping_postcode($addr_data['postcode']);
                    WC()->customer->set_billing_postcode($addr_data['postcode']);
                }
                WC()->customer->save();
            }

            if (WC()->cart) {
                WC()->cart->calculate_shipping();
                WC()->cart->calculate_totals();
            }

            $shipping_html = $this->get_shipping_methods_html();

            wp_send_json_success(['message' => 'آدرس با موفقیت انتخاب شد.', 'data' => $addr_data, 'active_index' => $index, 'shipping_html' => $shipping_html]);
        }

        wp_send_json_error(['message' => 'خطا در انتخاب آدرس.']);
    }

    public function handle_submit_order() {
        try {
            if (!defined('WOOCOMMERCE_CHECKOUT')) {
                define('WOOCOMMERCE_CHECKOUT', true);
            }

            $is_sms_auth_enabled = (\Dakhl\Core\Helper::get_option('auth_enable_sms', '1') === '1');
            if ($is_sms_auth_enabled && !is_user_logged_in()) {
                wp_send_json_error([
                    'message'       => __('برای تکمیل خرید و پرداخت، لطفاً ابتدا وارد حساب کاربری خود شوید.', 'dakhl'),
                    'require_login' => true,
                ]);
                wp_die();
            }
            
            $payment_method = isset($_POST['payment_method']) ? sanitize_text_field($_POST['payment_method']) : '';
            
            // Get selected address
            $active_index = WC()->session->get('dakhl_active_address_index', 0);
            $addresses = [];
            if (is_user_logged_in()) {
                $addresses = get_user_meta(get_current_user_id(), 'dakhl_saved_addresses_list', true);
                if (!is_array($addresses)) $addresses = [];
            } else if (WC()->session) {
                $addresses = (array) WC()->session->get('dakhl_saved_addresses_list', []);
            }
            
            $addr = isset($addresses[$active_index]) ? $addresses[$active_index] : null;
            
            if (!$addr) {
                if (function_exists('WC') && WC()->cart && !WC()->cart->needs_shipping()) {
                    $user = wp_get_current_user();
                    $user_phone = get_user_meta($user->ID, 'billing_phone', true) ?: (get_user_meta($user->ID, 'digits_phone', true) ?: '09000000000');
                    $addr = [
                        'first_name'       => $user->first_name ?: ($user->display_name ?: 'کاربر'),
                        'last_name'        => $user->last_name ?: '',
                        'address_1'        => 'سفارش آنلاین',
                        'city'             => 'تهران',
                        'state'            => 'THR',
                        'postcode'         => '1111111111',
                        'recipient_mobile' => $user_phone,
                    ];
                } else {
                    wp_send_json_error(['message' => 'آدرس انتخاب نشده است.']);
                }
            }
            
            $user = wp_get_current_user();
            $phone = !empty($addr['recipient_mobile']) ? $addr['recipient_mobile'] : get_user_meta($user->ID, 'billing_phone', true);
            if (empty($phone)) $phone = '09000000000';
            
            $email = $user->exists() && !empty($user->user_email) ? $user->user_email : $phone . '@dakhl.local';
            
            $first_name = $addr['first_name'] ?? '';
            $last_name = $addr['last_name'] ?? '';
            if (!empty($addr['other_recipient']) && !empty($addr['recipient_name'])) {
                $names = explode(' ', $addr['recipient_name'], 2);
                $first_name = $names[0];
                $last_name = $names[1] ?? '';
            }

            // Normalize state to a guaranteed valid WooCommerce state key
            $raw_state = !empty($addr['state']) ? $addr['state'] : (!empty($addr['province']) ? $addr['province'] : '');
            $state_val = self::normalize_iran_state($raw_state);

            // Try to map city name to ID for Persian WooCommerce Shipping / Tapin plugin
            $city_val = $addr['city'] ?? '';
            $is_tapin = class_exists('\\PWS_Tapin') && method_exists('\\PWS_Tapin', 'is_enable') && \PWS_Tapin::is_enable();
            
            if ($is_tapin) {
                if (!is_numeric($city_val) && method_exists('\\PWS_Tapin', 'cities')) {
                    $tapin_c = \PWS_Tapin::cities(intval($state_val));
                    $found_id = array_search($city_val, (array)$tapin_c, true);
                    if ($found_id !== false) {
                        $city_val = (string) $found_id;
                    }
                }
            } elseif (taxonomy_exists('state_city')) {
                $term = get_term_by('name', $city_val, 'state_city');
                if ($term && !is_wp_error($term)) {
                    $city_val = (string) $term->term_id;
                }
            }

            // Sync Customer Session
            if (function_exists('WC') && WC()->customer) {
                WC()->customer->set_billing_country('IR');
                WC()->customer->set_billing_state($state_val);
                WC()->customer->set_shipping_country('IR');
                WC()->customer->set_shipping_state($state_val);
            }

            // Prepare checkout data mimicking $_POST
            $_POST['billing_first_name'] = $first_name;
            $_POST['billing_last_name'] = $last_name;
            $_POST['billing_company'] = '';
            $_POST['billing_country'] = 'IR';
            $_POST['billing_address_1'] = $addr['full_address'] ?? '';
            $_POST['billing_address_2'] = ($addr['plaque'] ?? '') . ' - ' . ($addr['unit'] ?? '');
            $_POST['billing_city'] = $city_val;
            $_POST['billing_state'] = $state_val;
            $_POST['billing_postcode'] = $addr['postcode'] ?? '';
            $_POST['billing_phone'] = $phone;
            $_POST['billing_email'] = $email;
            
            $_POST['shipping_first_name'] = $first_name;
            $_POST['shipping_last_name'] = $last_name;
            $_POST['shipping_company'] = '';
            $_POST['shipping_country'] = 'IR';
            $_POST['shipping_address_1'] = $addr['full_address'] ?? '';
            $_POST['shipping_address_2'] = ($addr['plaque'] ?? '') . ' - ' . ($addr['unit'] ?? '');
            $_POST['shipping_city'] = $city_val;
            $_POST['shipping_state'] = $state_val;
            $_POST['shipping_postcode'] = $addr['postcode'] ?? '';
            
            if (function_exists('WC') && WC()->cart && !WC()->cart->needs_shipping()) {
                unset($_POST['shipping_method']);
                if (WC()->session) {
                    WC()->session->set('chosen_shipping_methods', array());
                }
            } else {
                $chosen_methods = (function_exists('WC') && WC()->session) ? (array) WC()->session->get('chosen_shipping_methods', array()) : array();
                if (!empty($chosen_methods)) {
                    $_POST['shipping_method'] = $chosen_methods;
                }
            }

            $_POST['payment_method'] = $payment_method;
            $_POST['terms'] = 1;
            $_POST['terms-field'] = 1;

            // Fake the nonce so WC process_checkout passes
            $_REQUEST['_wpnonce'] = wp_create_nonce('woocommerce-process_checkout');
            $_POST['_wpnonce'] = $_REQUEST['_wpnonce'];

            // Remove PWS validation hooks to prevent them from blocking the checkout
            global $wp_filter;
            if (isset($wp_filter['woocommerce_checkout_process'])) {
                foreach ($wp_filter['woocommerce_checkout_process']->callbacks as $priority => $callbacks) {
                    foreach ($callbacks as $key => $callback) {
                        if (is_array($callback['function']) && is_object($callback['function'][0]) && is_a($callback['function'][0], 'PWS_Core')) {
                            remove_action('woocommerce_checkout_process', $callback['function'], $priority);
                        }
                    }
                }
            }

            // Bypass city select validation from Persian plugins by forcing city fields to be text
            add_filter('woocommerce_checkout_fields', function($fields) {
                if (isset($fields['billing']['billing_city'])) {
                    $fields['billing']['billing_city']['type'] = 'text';
                    unset($fields['billing']['billing_city']['options']);
                }
                if (isset($fields['shipping']['shipping_city'])) {
                    $fields['shipping']['shipping_city']['type'] = 'text';
                    unset($fields['shipping']['shipping_city']['options']);
                }
                $sms_optional      = (\Dakhl\Core\Helper::get_option('auth_enable_sms', '1') !== '1');
                $postcode_optional = (\Dakhl\Core\Helper::get_option('checkout_postcode_required', '1') !== '1');
                $address_optional  = (\Dakhl\Core\Helper::get_option('checkout_address_required', '1') !== '1');
                $name_optional     = (\Dakhl\Core\Helper::get_option('checkout_name_required', '1') !== '1');
                $city_optional     = (\Dakhl\Core\Helper::get_option('checkout_city_required', '1') !== '1');

                if ($sms_optional) {
                    if (isset($fields['billing']['billing_phone'])) $fields['billing']['billing_phone']['required'] = false;
                }
                if ($postcode_optional) {
                    if (isset($fields['billing']['billing_postcode'])) $fields['billing']['billing_postcode']['required'] = false;
                    if (isset($fields['shipping']['shipping_postcode'])) $fields['shipping']['shipping_postcode']['required'] = false;
                }
                if ($address_optional) {
                    if (isset($fields['billing']['billing_address_1'])) $fields['billing']['billing_address_1']['required'] = false;
                    if (isset($fields['shipping']['shipping_address_1'])) $fields['shipping']['shipping_address_1']['required'] = false;
                }
                if ($name_optional) {
                    if (isset($fields['billing']['billing_first_name'])) $fields['billing']['billing_first_name']['required'] = false;
                    if (isset($fields['billing']['billing_last_name'])) $fields['billing']['billing_last_name']['required'] = false;
                    if (isset($fields['shipping']['shipping_first_name'])) $fields['shipping']['shipping_first_name']['required'] = false;
                    if (isset($fields['shipping']['shipping_last_name'])) $fields['shipping']['shipping_last_name']['required'] = false;
                }
                if ($city_optional) {
                    if (isset($fields['billing']['billing_city'])) $fields['billing']['billing_city']['required'] = false;
                    if (isset($fields['shipping']['shipping_city'])) $fields['shipping']['shipping_city']['required'] = false;
                    if (isset($fields['billing']['billing_state'])) $fields['billing']['billing_state']['required'] = false;
                    if (isset($fields['shipping']['shipping_state'])) $fields['shipping']['shipping_state']['required'] = false;
                }
                return $fields;
            }, 9999);

            // Clear any bogus validation errors for fields set to optional
            add_action('woocommerce_after_checkout_validation', function($data, $errors) use ($state_val) {
                if ($errors instanceof \WP_Error) {
                    $sms_optional      = (\Dakhl\Core\Helper::get_option('auth_enable_sms', '1') !== '1');
                    $postcode_optional = (\Dakhl\Core\Helper::get_option('checkout_postcode_required', '1') !== '1');
                    $address_optional  = (\Dakhl\Core\Helper::get_option('checkout_address_required', '1') !== '1');
                    $name_optional     = (\Dakhl\Core\Helper::get_option('checkout_name_required', '1') !== '1');
                    $err_codes = $errors->get_error_codes();
                    foreach ($err_codes as $code) {
                        $messages = $errors->get_error_messages($code);
                        $errors->remove($code);
                        foreach ($messages as $msg) {
                            $is_state_err = (stripos($msg, 'billing_state') !== false || stripos($msg, 'shipping_state') !== false || stripos($msg, 'صورتحساب استان') !== false || stripos($msg, 'حمل و نقل استان') !== false);
                            $is_postcode_err = ($postcode_optional && (stripos($msg, 'postcode') !== false || stripos($msg, 'کد پستی') !== false));
                            $is_address_err  = ($address_optional && (stripos($msg, 'address_1') !== false || stripos($msg, 'آدرس خیابان') !== false));
                            $is_name_err     = ($name_optional && (stripos($msg, 'first_name') !== false || stripos($msg, 'last_name') !== false || stripos($msg, 'نام') !== false));
                            $is_phone_err    = ($sms_optional && (stripos($msg, 'phone') !== false || stripos($msg, 'تلفن') !== false || stripos($msg, 'موبایل') !== false || stripos($msg, 'شماره') !== false));
                            if (!$is_state_err && !$is_postcode_err && !$is_address_err && !$is_name_err && !$is_phone_err) {
                                $errors->add($code, $msg);
                            }
                        }
                    }
                }
            }, 9999, 2);

            // Process checkout (this will call wp_send_json and exit)
            WC()->checkout()->process_checkout();
            
        } catch (\Exception $e) {
            wp_send_json_error(['message' => $e->getMessage()]);
        }
    }

    public function check_login_at_checkout() {
        $is_sms_auth_enabled = (\Dakhl\Core\Helper::get_option('auth_enable_sms', '1') === '1');
        if ($is_sms_auth_enabled && !is_user_logged_in()) {
            wc_add_notice(__('برای پرداخت، لطفاً ابتدا وارد حساب کاربری خود شوید.', 'dakhl'), 'error');
        }
    }

    public function handle_set_shipping_method() {
        $method_id = isset($_POST['shipping_method']) ? sanitize_text_field($_POST['shipping_method']) : '';
        if ($method_id && function_exists('WC') && WC()->session) {
            WC()->session->set('chosen_shipping_methods', array($method_id));

            // Always ensure customer country is IR and sync active customer address
            $active_index = (int) WC()->session->get('dakhl_active_address_index', 0);
            $addresses = [];
            if (is_user_logged_in()) {
                $addresses = (array) get_user_meta(get_current_user_id(), 'dakhl_saved_addresses_list', true);
            }
            if (empty($addresses)) {
                $addresses = (array) WC()->session->get('dakhl_saved_addresses_list', []);
            }
            $saved_addr = $addresses[$active_index] ?? [];
            if (WC()->customer) {
                WC()->customer->set_shipping_country('IR');
                WC()->customer->set_billing_country('IR');
                $st = !empty($saved_addr['province']) ? $saved_addr['province'] : (!empty($saved_addr['state']) ? $saved_addr['state'] : '');
                $st = self::normalize_iran_state($st);
                WC()->customer->set_shipping_state($st ?: 'THR');
                WC()->customer->set_billing_state($st ?: 'THR');
                if (!empty($saved_addr['city'])) {
                    WC()->customer->set_shipping_city($saved_addr['city']);
                    WC()->customer->set_billing_city($saved_addr['city']);
                }
                if (!empty($saved_addr['postcode'])) {
                    WC()->customer->set_shipping_postcode($saved_addr['postcode']);
                    WC()->customer->set_billing_postcode($saved_addr['postcode']);
                }
                WC()->customer->save();
            }

            // Hook filter so WooCommerce never overrides the user's chosen method during calculation
            add_filter('woocommerce_shipping_chosen_method', function($default, $rates, $chosen = '') use ($method_id) {
                if (!empty($method_id) && isset($rates[$method_id])) {
                    return $method_id;
                }
                return $default;
            }, 9999, 3);

            if (WC()->cart) {
                WC()->cart->calculate_totals();

                // Lock chosen shipping method in session
                WC()->session->set('chosen_shipping_methods', array($method_id));

                $shipping_total = (float) WC()->cart->get_shipping_total();

                // If packages have this rate, use its exact cost
                $packages = WC()->shipping() ? WC()->shipping()->get_packages() : [];
                if (!empty($packages[0]['rates'][$method_id])) {
                    $shipping_total = (float) $packages[0]['rates'][$method_id]->get_cost();
                } else if ($shipping_total == 0 && strpos($method_id, 'free_shipping') === false && class_exists('WC_Shipping_Zones')) {
                    $zones = \WC_Shipping_Zones::get_zones();
                    $zones[] = ['zone_id' => 0];
                    foreach ($zones as $z_data) {
                        $zid = is_array($z_data) ? ($z_data['zone_id'] ?? $z_data['id'] ?? 0) : 0;
                        $zone_obj = new \WC_Shipping_Zone($zid);
                        foreach ($zone_obj->get_shipping_methods(true) as $em) {
                            if (method_exists($em, 'get_rate_id') && $em->get_rate_id() === $method_id) {
                                $shipping_total = (float) ($em->cost ?? $em->get_option('cost', 0));
                                break 2;
                            }
                        }
                    }
                }

                if ($shipping_total > 0) {
                    $shipping_html = self::dakhl_fa_num_cart(number_format_i18n($shipping_total)) . ' ' . \Dakhl\Core\DakhlCurrency::get_toman_svg();
                } else {
                    $chosen_label = '';
                    if (!empty($packages[0]['rates'][$method_id])) {
                        $chosen_label = $packages[0]['rates'][$method_id]->get_label();
                    }
                    $badge_info = self::get_shipping_badge_info($method_id, $chosen_label, 0);
                    $shipping_html = !empty($badge_info['text']) ? $badge_info['text'] : 'رایگان';
                }

                $calculated_order_total = (float) WC()->cart->get_cart_contents_total() + $shipping_total - (float) WC()->cart->get_discount_total() + (float) WC()->cart->get_fee_total();
                $total_html = '<strong><span class="woocommerce-Price-amount amount"><bdi>' . self::dakhl_fa_num_cart(number_format_i18n($calculated_order_total)) . ' ' . \Dakhl\Core\DakhlCurrency::get_toman_svg() . '</bdi></span></strong>';

                ob_start();
                wc_cart_totals_subtotal_html();
                $subtotal_html = ob_get_clean();

                wp_send_json_success([
                    'message' => 'روش ارسال به روز شد.',
                    'shipping_total' => $shipping_total,
                    'shipping_html' => $shipping_html,
                    'total_html' => $total_html,
                    'subtotal_html' => $subtotal_html,
                ]);
            }
        }
        wp_send_json_error(['message' => 'خطا در به روزرسانی روش ارسال.']);
    }

    /**
     * Check if a given shipping method rate is genuine Free Shipping or Freight Collect (Pas-Kerayeh)
     */
    public static function is_rate_free_shipping($rate_id, $rate_label = '') {
        $label = (string) $rate_label;
        $id    = (string) $rate_id;

        // 1. Any pas-kerayeh / freight collect keywords mean NOT free, even if rate_id is free_shipping!
        $paskerayeh_keywords = ['پس کرایه', 'پس‌کرایه', 'پسکرایه', 'تیپاکس', 'چاپار', 'باربری', 'ماهکس', 'در مقصد'];
        foreach ($paskerayeh_keywords as $kw) {
            if (mb_stripos($label, $kw) !== false) {
                return false;
            }
        }

        // 2. Local pickup / store pickup is Free (in store pickup doesn't have shipping fee)
        if (mb_stripos($label, 'حضوری') !== false || mb_stripos($label, 'فروشگاه') !== false || strpos($id, 'local_pickup') !== false) {
            return true;
        }

        // 3. Free shipping method or label with 'رایگان'
        if (strpos($id, 'free_shipping') !== false || mb_stripos($label, 'رایگان') !== false || stripos($label, 'free') !== false) {
            return true;
        }

        return false;
    }

    /**
     * Add custom badge field to WooCommerce Shipping Method instance settings
     */
    public static function add_shipping_instance_badge_field($fields) {
        if (!is_array($fields)) {
            $fields = [];
        }

        if (isset($fields['dakhl_badge'])) {
            return $fields;
        }

        $badge_field = [
            'title'       => 'متن بج (اختیاری)',
            'type'        => 'text',
            'description' => 'در صورت تمایل می‌توانید عنوان یا بج دلخواه برای این شیوه ارسال بنویسید (مانند: پس کرایه، رایگان، تحویل حضوری و...). در صورتی که خالی باشد بر اساس عنوان یا هزینه به صورت خودکار تعیین می‌شود.',
            'default'     => '',
            'placeholder' => 'مثلاً: پس کرایه یا رایگان',
            'desc_tip'    => true,
        ];

        $new_fields = [];
        $inserted = false;

        if (isset($fields['cost'])) {
            foreach ($fields as $k => $v) {
                $new_fields[$k] = $v;
                if ($k === 'cost') {
                    $new_fields['dakhl_badge'] = $badge_field;
                    $inserted = true;
                }
            }
        } elseif (isset($fields['title'])) {
            foreach ($fields as $k => $v) {
                $new_fields[$k] = $v;
                if ($k === 'title') {
                    $new_fields['dakhl_badge'] = $badge_field;
                    $inserted = true;
                }
            }
        }

        if (!$inserted) {
            $fields['dakhl_badge'] = $badge_field;
            return $fields;
        }

        return $new_fields;
    }

    /**
     * Get custom badge configured for a shipping method
     */
    public static function get_shipping_method_custom_badge($rate_id) {
        if (empty($rate_id)) {
            return '';
        }

        if (is_object($rate_id) && method_exists($rate_id, 'get_id')) {
            $meta = method_exists($rate_id, 'get_meta_data') ? $rate_id->get_meta_data() : [];
            if (!empty($meta['dakhl_badge'])) {
                return trim($meta['dakhl_badge']);
            }
            $rate_id = $rate_id->get_id();
        }

        $parts = explode(':', (string) $rate_id);
        $method_id   = $parts[0] ?? '';
        $instance_id = isset($parts[1]) ? absint($parts[1]) : 0;

        if ($instance_id > 0) {
            $settings = get_option('woocommerce_' . $method_id . '_' . $instance_id . '_settings', []);
            if (is_array($settings)) {
                if (!empty($settings['dakhl_badge'])) {
                    return trim($settings['dakhl_badge']);
                }
                if (!empty($settings['badge'])) {
                    return trim($settings['badge']);
                }
            }
        }

        $global_settings = get_option('woocommerce_' . $method_id . '_settings', []);
        if (is_array($global_settings)) {
            if (!empty($global_settings['dakhl_badge'])) {
                return trim($global_settings['dakhl_badge']);
            }
            if (!empty($global_settings['badge'])) {
                return trim($global_settings['badge']);
            }
        }

        return '';
    }

    /**
     * Get badge details (text, css class, is_custom) for a shipping method rate
     */
    public static function get_shipping_badge_info($rate_id, $rate_label = '', $cost = 0) {
        $custom_badge = self::get_shipping_method_custom_badge($rate_id);

        if (!empty($custom_badge)) {
            if (mb_stripos($custom_badge, 'رایگان') !== false || stripos($custom_badge, 'free') !== false) {
                $class = 'dkca-ship-cost-free';
            } elseif (
                mb_stripos($custom_badge, 'پس کرایه') !== false || 
                mb_stripos($custom_badge, 'پس‌کرایه') !== false || 
                mb_stripos($custom_badge, 'پسکرایه') !== false || 
                mb_stripos($custom_badge, 'تیپاکس') !== false || 
                mb_stripos($custom_badge, 'باربری') !== false || 
                mb_stripos($custom_badge, 'چاپار') !== false
            ) {
                $class = 'dkca-ship-cost-paskerayeh';
            } else {
                $class = 'dkca-ship-cost-custom-badge';
            }

            return [
                'has_badge' => true,
                'text'      => $custom_badge,
                'class'     => $class,
                'is_custom' => true,
            ];
        }

        if ($cost <= 0) {
            $is_free = self::is_rate_free_shipping($rate_id, $rate_label);
            return [
                'has_badge' => true,
                'text'      => $is_free ? 'رایگان' : 'پس کرایه',
                'class'     => $is_free ? 'dkca-ship-cost-free' : 'dkca-ship-cost-paskerayeh',
                'is_custom' => false,
            ];
        }

        return [
            'has_badge' => false,
            'text'      => '',
            'class'     => '',
            'is_custom' => false,
        ];
    }

    /**
     * Get Free Shipping Threshold Calculation Data
     * 
     * @return array|null Returns threshold calculations array or null if disabled/not configured
     */
    public static function get_free_shipping_threshold_data() {
        if (!function_exists('WC') || !WC()->cart || WC()->cart->is_empty()) {
            return null;
        }

        $is_enabled = \Dakhl\Core\Helper::get_option('free_shipping_threshold_enable', '1');
        if ((string)$is_enabled !== '1') {
            return null;
        }

        // 1. Get threshold amount (from theme settings or auto-detect from WooCommerce Zones)
        $raw_threshold = \Dakhl\Core\Helper::get_option('free_shipping_threshold_amount', '');
        $threshold = 0;

        if (!empty($raw_threshold)) {
            $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
            $arabic  = ['٠', '١', '٢', '٣', '٤', '٥', '٦', '٧', '٨', '٩'];
            $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
            $raw_threshold = str_replace($persian, $english, (string)$raw_threshold);
            $raw_threshold = str_replace($arabic, $english, $raw_threshold);
            $raw_threshold = str_replace([',', ' '], '', $raw_threshold);
            $threshold = (float) $raw_threshold;
        }

        if ($threshold <= 0 && class_exists('\WC_Shipping_Zones')) {
            // Auto-detect from WC Shipping Zones only if method actually requires a minimum amount
            $zones = \WC_Shipping_Zones::get_zones();
            $zones[] = ['zone_id' => 0]; // Default "Locations not covered by other zones"
            foreach ($zones as $z_data) {
                $zid = is_array($z_data) ? ($z_data['zone_id'] ?? $z_data['id'] ?? 0) : 0;
                $zone_obj = new \WC_Shipping_Zone($zid);
                foreach ($zone_obj->get_shipping_methods(true) as $em) {
                    if ($em->id === 'free_shipping') {
                        $req = $em->get_option('requires', '');
                        if (in_array($req, ['min_amount', 'either', 'both'], true)) {
                            $min = (float) $em->get_option('min_amount', 0);
                            if ($min > 0) {
                                $threshold = $min;
                                break 2;
                            }
                        }
                    }
                }
            }
        }

        if ($threshold <= 0) {
            return null;
        }

        // 2. Current Cart Eligible Total
        $cart = WC()->cart;
        $current_total = (float) $cart->get_displayed_subtotal();

        // Check if discounts should be deducted or ignored
        $ignore_discounts = \Dakhl\Core\Helper::get_option('free_shipping_ignore_discounts', '0');
        if ((string)$ignore_discounts !== '1') {
            $discount_total = (float) $cart->get_discount_total();
            $current_total = max(0, $current_total - $discount_total);
        }

        $remaining = max(0, $threshold - $current_total);
        $percent = $threshold > 0 ? min(100, round(($current_total / $threshold) * 100)) : 100;
        $is_reached = ($remaining <= 0);

        return [
            'threshold'    => $threshold,
            'current'      => $current_total,
            'remaining'    => $remaining,
            'percent'      => $percent,
            'is_reached'   => $is_reached,
            'threshold_fa' => self::dakhl_fa_num_cart(number_format_i18n($threshold)),
            'current_fa'   => self::dakhl_fa_num_cart(number_format_i18n($current_total)),
            'remaining_fa' => self::dakhl_fa_num_cart(number_format_i18n($remaining)),
            'percent_fa'   => self::dakhl_fa_num_cart($percent),
        ];
    }

    /**
     * Filter WooCommerce Shipping Package Rates for Free Shipping Threshold
     */
    public function filter_package_rates_for_free_shipping($rates, $package) {
        $fs_data = self::get_free_shipping_threshold_data();
        if (!$fs_data) {
            return $rates;
        }

        if ($fs_data['is_reached']) {
            $has_free = false;
            foreach ($rates as $rate_id => $rate) {
                if (self::is_rate_free_shipping($rate_id, $rate->get_label())) {
                    $has_free = true;
                    if (method_exists($rate, 'set_cost')) {
                        $rate->set_cost(0);
                    }
                }
            }

            // If store doesn't have a free_shipping method configured in WC zones, inject a free shipping rate
            if (!$has_free) {
                $new_rate_id = 'free_shipping:dakhl_free';
                $rates[$new_rate_id] = new \WC_Shipping_Rate(
                    $new_rate_id,
                    'ارسال رایگان',
                    0,
                    [],
                    'free_shipping'
                );
            }
        }

        return $rates;
    }

    /**
     * Render Animated Free Shipping Progress Bar
     * 
     * @param string $context 'cart' or 'mini-cart'
     */
    public static function render_free_shipping_progress_bar($context = 'cart') {
        $fs_data = self::get_free_shipping_threshold_data();
        if (!$fs_data) {
            return;
        }

        $is_reached = $fs_data['is_reached'];
        $percent    = $fs_data['percent'];
        $context    = esc_attr($context);
        $toman_svg  = \Dakhl\Core\DakhlCurrency::get_toman_svg();
        ?>
        <div class="dakhl-free-shipping-progress-wrap <?php echo $is_reached ? 'is-reached' : ''; ?> context-<?php echo $context; ?>" data-percent="<?php echo esc_attr($percent); ?>" data-reached="<?php echo $is_reached ? 'true' : 'false'; ?>">
            <div class="dakhl-fsp-header">
                <div class="dakhl-fsp-header-start">
                    <div class="dakhl-fsp-icon-box">
                        <?php if ($is_reached) : ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                        <?php else : ?>
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.24-4.05a1 1 0 0 0-.78-.38H14v10"/><circle cx="7" cy="18" r="2.5"/><circle cx="17" cy="18" r="2.5"/></svg>
                        <?php endif; ?>
                    </div>
                    <div class="dakhl-fsp-text">
                        <?php if ($is_reached) : ?>
                            <span class="dakhl-fsp-title is-success">تبریک! سفارش شما شامل <strong>ارسال رایگان</strong> شد! 🎉</span>
                        <?php else : ?>
                            <span class="dakhl-fsp-title">
                                تنها <strong class="highlight-amt"><?php echo esc_html($fs_data['remaining_fa']); ?></strong> <span class="dakhl-fsp-unit">تومان</span> تا <strong>ارسال رایگان</strong> سفارش مانده است!
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="dakhl-fsp-badge">
                    <?php if ($is_reached) : ?>
                        <span>۱۰۰٪ تکمیل</span>
                    <?php else : ?>
                        <span class="dakhl-fsp-percent"><?php echo esc_html($fs_data['percent_fa']); ?>٪</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="dakhl-fsp-track">
                <div class="dakhl-fsp-bar" style="width: <?php echo esc_attr($percent); ?>%;">
                    <span class="dakhl-fsp-shimmer"></span>
                    <span class="dakhl-fsp-pin-icon" title="<?php echo esc_attr($percent); ?>٪"><?php if ($is_reached) : ?><svg class="dakhl-fsp-check-svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg><?php else : ?><svg class="dakhl-fsp-truck-svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.24-4.05a1 1 0 0 0-.78-.38H14v10"/><circle cx="7" cy="18" r="2.5"/><circle cx="17" cy="18" r="2.5"/></svg><?php endif; ?></span>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * Get modern SVG icon for shipping method based on method type and label
     */
    public static function get_shipping_method_icon_svg($rate_id, $rate_label = '') {
        $label = (string) $rate_label;
        $id    = (string) $rate_id;

        // Express / Bike courier (پیک، موتوری، اسنپ)
        if (mb_stripos($label, 'پیک') !== false || mb_stripos($label, 'موتور') !== false || mb_stripos($label, 'اسنپ') !== false) {
            return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="6" cy="17.5" r="3"/><circle cx="18" cy="17.5" r="3"/><path d="M14 7h-3.5L8 14.5h6l2-5h3"/><path d="M9 17.5h6"/><circle cx="11.5" cy="7" r="1"/></svg>';
        }

        // Local pickup (تحویل حضوری، فروشگاه)
        if (mb_stripos($label, 'حضوری') !== false || mb_stripos($label, 'فروشگاه') !== false || strpos($id, 'local_pickup') !== false) {
            return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/></svg>';
        }

        // Postal package / parcel (پست پیشتاز، سفارشی)
        if (mb_stripos($label, 'پست') !== false || mb_stripos($label, 'پیشتاز') !== false || mb_stripos($label, 'سفارشی') !== false) {
            return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>';
        }

        // Modern Delivery Van / Truck (تیپاکس، چاپار، ارسال رایگان و روش‌های عمومی)
        return '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M14 18V6a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2v11a1 1 0 0 0 1 1h2"/><path d="M15 18H9"/><path d="M19 18h2a1 1 0 0 0 1-1v-3.65a1 1 0 0 0-.22-.62l-3.24-4.05a1 1 0 0 0-.78-.38H14v10"/><circle cx="7" cy="18" r="2.5"/><circle cx="17" cy="18" r="2.5"/></svg>';
    }

    /**
     * AJAX handler to get fresh shipping methods HTML
     */
    public function handle_get_shipping_methods() {
        $shipping_html = $this->get_shipping_methods_html();
        wp_send_json_success([
            'shipping_html' => $shipping_html,
        ]);
        wp_die();
    }

    private function get_shipping_methods_html() {
        if (!function_exists('WC') || !WC()->shipping()) return '';

        $active_index = (int) (WC()->session ? WC()->session->get('dakhl_active_address_index', 0) : 0);
        $addresses = [];
        if (is_user_logged_in()) {
            $addresses = (array) get_user_meta(get_current_user_id(), 'dakhl_saved_addresses_list', true);
        }
        if (empty($addresses) && WC()->session) {
            $addresses = (array) WC()->session->get('dakhl_saved_addresses_list', []);
        }
        $saved_addr = $addresses[$active_index] ?? [];

        if (!empty($saved_addr) && WC()->customer) {
            WC()->customer->set_shipping_country('IR');
            WC()->customer->set_billing_country('IR');
            $st = !empty($saved_addr['province']) ? $saved_addr['province'] : (!empty($saved_addr['state']) ? $saved_addr['state'] : '');
            $st = self::normalize_iran_state($st);
            if ($st) {
                WC()->customer->set_shipping_state($st);
                WC()->customer->set_billing_state($st);
            }
            if (!empty($saved_addr['city'])) {
                WC()->customer->set_shipping_city($saved_addr['city']);
                WC()->customer->set_billing_city($saved_addr['city']);
            }
            if (!empty($saved_addr['postcode'])) {
                WC()->customer->set_shipping_postcode($saved_addr['postcode']);
                WC()->customer->set_billing_postcode($saved_addr['postcode']);
            }
            WC()->customer->save();
        }
        
        $chosen_methods = (function_exists('WC') && WC()->session) ? (array) WC()->session->get( 'chosen_shipping_methods', array() ) : array();
        $saved_chosen_id = !empty($chosen_methods) ? $chosen_methods[0] : '';
        if ( !empty($saved_chosen_id) ) {
            add_filter('woocommerce_shipping_chosen_method', function( $default, $rates, $chosen = '' ) use ($saved_chosen_id) {
                $target = !empty($chosen) ? $chosen : $saved_chosen_id;
                if ( !empty($target) && isset($rates[$target]) ) {
                    return $target;
                }
                return $default;
            }, 9999, 3);
        }

        if (WC()->shipping()) {
            WC()->shipping()->reset_shipping();
        }
        if (WC()->session) {
            for ($i = 0; $i < 5; $i++) {
                WC()->session->__unset('shipping_for_package_' . $i);
                WC()->session->set('shipping_for_package_' . $i, null);
            }
        }
        if (WC()->cart) {
            WC()->cart->calculate_shipping();
            WC()->cart->calculate_totals();
        }

        if ( !empty($saved_chosen_id) && WC()->session ) {
            WC()->session->set('chosen_shipping_methods', array($saved_chosen_id));
        }

        $shipping_packages = WC()->shipping()->get_packages();
        if (empty($shipping_packages) && WC()->cart) {
            $packages = WC()->cart->get_shipping_packages();
            $shipping_packages = WC()->shipping()->calculate_shipping($packages);
        }

        $shipping_rates = [];
        if (!empty($shipping_packages)) {
            foreach ($shipping_packages as $pkg) {
                if (!empty($pkg['rates'])) {
                    foreach ($pkg['rates'] as $r_id => $r_obj) {
                        $shipping_rates[$r_id] = $r_obj;
                    }
                }
            }
        }

        // Fallback: If no shipping rates found from matched packages, fetch all enabled methods from WooCommerce zones directly
        if (empty($shipping_rates) && class_exists('WC_Shipping_Zones') && WC()->cart) {
            $zones = \WC_Shipping_Zones::get_zones();
            $zones[] = ['zone_id' => 0]; // Include default zone (locations not covered)
            $dummy_pkg = [
                'contents' => WC()->cart->get_cart(),
                'contents_cost' => WC()->cart->get_cart_contents_total(),
                'applied_coupons' => WC()->cart->get_applied_coupons(),
                'user' => ['ID' => get_current_user_id()],
                'destination' => [
                    'country' => 'IR',
                    'state' => self::normalize_iran_state(!empty($saved_addr['province']) ? $saved_addr['province'] : (!empty($saved_addr['state']) ? $saved_addr['state'] : '')),
                    'postcode' => $saved_addr['postcode'] ?? '',
                    'city' => $saved_addr['city'] ?? '',
                    'address' => $saved_addr['full_address'] ?? '',
                    'address_2' => '',
                ],
            ];
            foreach ($zones as $z_data) {
                $zid = is_array($z_data) ? ($z_data['zone_id'] ?? $z_data['id'] ?? 0) : 0;
                $zone_obj = new \WC_Shipping_Zone($zid);
                $enabled_methods = $zone_obj->get_shipping_methods(true);
                foreach ($enabled_methods as $em) {
                    if ($em->is_available($dummy_pkg)) {
                        $em->calculate_shipping($dummy_pkg);
                        if (!empty($em->rates)) {
                            foreach ($em->rates as $em_rate) {
                                $shipping_rates[$em_rate->get_id()] = $em_rate;
                            }
                        }
                    }
                }
            }
        }

        if ( !empty($shipping_rates) ) {
            $shipping_rates = apply_filters('woocommerce_package_rates', $shipping_rates, isset($dummy_pkg) ? $dummy_pkg : []);
        }

        $chosen_methods = WC()->session ? WC()->session->get( 'chosen_shipping_methods', array() ) : array();
        $chosen_method_id = isset($chosen_methods[0]) ? $chosen_methods[0] : '';
        
        ob_start();
        if ( !empty($shipping_rates) ) {
            // If Free Shipping threshold is reached, prefer free shipping rate
            $fs_data = self::get_free_shipping_threshold_data();
            $free_rate_id = '';
            if ($fs_data && $fs_data['is_reached']) {
                foreach ($shipping_rates as $rid => $r_obj) {
                    if (self::is_rate_free_shipping($rid, $r_obj->get_label())) {
                        $free_rate_id = $rid;
                        break;
                    }
                }
            }

            $first_rate_id = !empty($free_rate_id) ? $free_rate_id : array_key_first($shipping_rates);
            $actual_chosen_id = (!empty($chosen_method_id) && isset($shipping_rates[$chosen_method_id])) ? $chosen_method_id : $first_rate_id;
            if (!empty($free_rate_id) && (!empty($chosen_method_id) && !self::is_rate_free_shipping($chosen_method_id, $shipping_rates[$chosen_method_id]->get_label() ?? ''))) {
                // If reached free shipping threshold, automatically select free shipping rate!
                $actual_chosen_id = $free_rate_id;
            }
            if ( function_exists('WC') && WC()->session ) {
                WC()->session->set('chosen_shipping_methods', array($actual_chosen_id));
            }
            foreach ( $shipping_rates as $rate_id => $rate ) {
                $is_checked = ($actual_chosen_id === $rate_id);
                $raw_label = $rate->get_label();
                if ( strtolower(trim($raw_label)) === 'free shipping' || strtolower(trim($raw_label)) === 'free_shipping' ) {
                    $rate_label = 'ارسال رایگان';
                } elseif ( strtolower(trim($raw_label)) === 'flat rate' || strtolower(trim($raw_label)) === 'flat_rate' ) {
                    $rate_label = 'پست پیشتاز';
                } elseif ( strtolower(trim($raw_label)) === 'local pickup' || strtolower(trim($raw_label)) === 'local_pickup' ) {
                    $rate_label = 'تحویل حضوری';
                } else {
                    $rate_label = $raw_label;
                }
                $cost = (float) $rate->get_cost();
                $badge_info = self::get_shipping_badge_info($rate_id, $rate_label, $cost);
                ?>
                <label class="dkca-ship-method-card <?php echo $is_checked ? 'active' : ''; ?>">
                    <input type="radio" name="dkca_shipping_method[0]" data-index="0" value="<?php echo esc_attr($rate_id); ?>" class="dkca-shipping-radio" <?php checked($is_checked, true); ?> style="display:none;" />
                    <div class="dkca-ship-method-right">
                        <div class="dkca-ship-icon-badge">
                            <?php echo self::get_shipping_method_icon_svg($rate_id, $rate_label); ?>
                        </div>
                        <div class="dkca-ship-method-info">
                            <div class="dkca-ship-method-title"><?php echo esc_html( $rate_label ); ?></div>
                        </div>
                    </div>
                    <div class="dkca-ship-cost">
                        <?php if ( ! empty($badge_info['has_badge']) && ! empty($badge_info['is_custom']) ) : ?>
                            <span class="<?php echo esc_attr($badge_info['class']); ?>"><?php echo esc_html($badge_info['text']); ?></span>
                        <?php endif; ?>
                        <?php if ( $cost > 0 ) : ?>
                            <span class="dkca-ship-cost-amount"><?php echo esc_html( self::dakhl_fa_num_cart( number_format_i18n( $cost ) ) ); ?></span>
                            <?php echo \Dakhl\Core\DakhlCurrency::get_toman_svg(); ?>
                        <?php elseif ( ! empty($badge_info['has_badge']) && empty($badge_info['is_custom']) ) : ?>
                            <span class="<?php echo esc_attr($badge_info['class']); ?>"><?php echo esc_html($badge_info['text']); ?></span>
                        <?php endif; ?>
                    </div>
                </label>
                <?php
            }
        } else {
            ?>
            <div class="dkca-ship-method-info" style="opacity: 0.6; margin-top: 15px;">
                <div class="dkca-ship-method-line">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="16" height="16"><rect x="1" y="3" width="15" height="13"/><circle cx="12" cy="12" r="3"/></svg>
                    <span>شیوه ارسالی برای این آدرس یافت نشد.</span>
                </div>
            </div>
            <?php
        }
        return ob_get_clean();
    }

    public function filter_shipping_packages_for_persian_plugins($packages) {
        if (!empty($packages) && is_array($packages)) {
            $is_tapin = class_exists('\\PWS_Tapin') && method_exists('\\PWS_Tapin', 'is_enable') && \PWS_Tapin::is_enable();
            foreach ($packages as &$package) {
                if (!isset($package['destination'])) continue;
                $package['destination']['country'] = 'IR';
                $st = $package['destination']['state'] ?? '';
                $package['destination']['state'] = self::normalize_iran_state($st);

                if ($is_tapin && !empty($package['destination']['city'])) {
                    $dest_city = $package['destination']['city'];
                    if (!is_numeric($dest_city) && method_exists('\\PWS_Tapin', 'cities')) {
                        $st_int = intval($package['destination']['state']);
                        $tapin_c = \PWS_Tapin::cities($st_int);
                        $found_id = array_search($dest_city, (array)$tapin_c, true);
                        if ($found_id !== false) {
                            $package['destination']['city'] = (string) $found_id;
                        }
                    }
                }
            }
        }
        return $packages;
    }

    public function handle_get_cities() {
        $state_id = isset($_POST['state_id']) ? sanitize_text_field($_POST['state_id']) : '';
        if (empty($state_id)) {
            wp_send_json_error(['message' => 'استان نامعتبر است.']);
        }

        $cities = [];
        if (class_exists('\\PWS_Tapin') && method_exists('\\PWS_Tapin', 'is_enable') && \PWS_Tapin::is_enable()) {
            $tapin_cities = \PWS_Tapin::cities(intval($state_id));
            if (!empty($tapin_cities) && is_array($tapin_cities)) {
                foreach ($tapin_cities as $id => $name) {
                    $cities[] = ['id' => (string) $id, 'name' => $name];
                }
            }
        } elseif (function_exists('PWS') && method_exists(\PWS(), 'cities')) {
            $pws_cities = \PWS()::cities(intval($state_id));
            if (!empty($pws_cities) && is_array($pws_cities)) {
                foreach ($pws_cities as $id => $name) {
                    $cities[] = ['id' => (string) $id, 'name' => $name];
                }
            }
        }

        wp_send_json_success(['cities' => $cities]);
    }

    public function filter_pws_methods_is_available($available, $package, $method) {
        if (!$available && is_object($method) && method_exists($method, 'is_enabled') && $method->is_enabled()) {
            $dest_country = $package['destination']['country'] ?? 'IR';
            if ($dest_country === 'IR' || empty($dest_country)) {
                return true;
            }
        }
        return $available;
    }

    private function get_address_list_html($addresses_list, $active_index) {
        if (empty($addresses_list)) return '';
        ob_start();
        foreach ($addresses_list as $index => $address) {
            $is_active = ($index === $active_index);
            $full_str = esc_html($address['full_address'] ?? '');
            if (!empty($address['plaque'])) $full_str .= '، پلاک ' . esc_html($this->dakhl_fa_num_cart($address['plaque']));
            if (!empty($address['unit'])) $full_str .= '، واحد ' . esc_html($this->dakhl_fa_num_cart($address['unit']));
            
            $rec_name = (!empty($address['other_recipient']) && !empty($address['recipient_name'])) ? $address['recipient_name'] : (($address['first_name'] ?? '') . ' ' . ($address['last_name'] ?? ''));
            $json_data = htmlspecialchars(wp_json_encode($address), ENT_QUOTES, 'UTF-8');
            ?>
            <div class="dkcal-addr-card <?php echo $is_active ? 'active' : ''; ?>" data-index="<?php echo esc_attr($index); ?>">
                <label class="dkcal-addr-card-label">
                    <div class="dkcp-gateway-radio">
                        <input type="radio" name="dkca_active_address" value="<?php echo esc_attr($index); ?>" <?php checked($is_active, true); ?> />
                        <span class="dkcp-radio-custom"></span>
                    </div>
                    <div class="dkcal-addr-info">
                        <div class="dkcal-addr-text"><?php echo $full_str; ?></div>
                    </div>
                </label>
                <div class="dkcal-addr-footer">
                    <button type="button" class="dkcal-addr-edit-btn" data-index="<?php echo esc_attr($index); ?>" data-address="<?php echo $json_data; ?>">ویرایش</button>
                    <div class="dkcal-addr-recipient">گیرنده: <?php echo esc_html($rec_name); ?></div>
                </div>
            </div>
            <?php
        }
        return ob_get_clean();
    }

    public static function dakhl_fa_num_cart($num) {
        $en = array( '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' );
        $fa = array( '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' );
        return str_replace( $en, $fa, (string) $num );
    }

    public function dakhl_price_comma($separator) {
        return ',';
    }

    public function dakhl_variable_price_format( $price, $product ) {
        $min_price_regular = $product->get_variation_regular_price( 'min', true );
        $min_price_sale    = $product->get_variation_sale_price( 'min', true );
        
        if ( $min_price_sale == $min_price_regular ) {
            $price = wc_price( $min_price_regular );
        } else {
            $price = wc_format_sale_price( wc_price( $min_price_regular ), wc_price( $min_price_sale ) );
        }
        
        return $price;
    }

    public function handle_product_like() {
        check_ajax_referer('dakhl_product_like_nonce', 'nonce');
        
        if (!is_user_logged_in()) {
            wp_send_json_error(['message' => 'لطفاً ابتدا وارد حساب کاربری خود شوید.', 'require_login' => true]);
        }

        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        if (!$product_id) {
            wp_send_json_error(['message' => 'محصول نامعتبر است.']);
        }
        
        $user_id = get_current_user_id();
        $identifier = 'user_' . $user_id;
        
        $liked_users = get_post_meta($product_id, '_dakhl_product_liked_users', true);
        if (!is_array($liked_users)) {
            $liked_users = [];
        }
        
        $current_likes = (int) get_post_meta($product_id, '_dakhl_product_likes', true);
        
        if (in_array($identifier, $liked_users)) {
            $liked_users = array_diff($liked_users, [$identifier]);
            update_post_meta($product_id, '_dakhl_product_liked_users', $liked_users);
            $new_likes = max(0, $current_likes - 1);
            update_post_meta($product_id, '_dakhl_product_likes', $new_likes);
            
            // Remove from user favorites
            $user_favs = get_user_meta($user_id, '_dakhl_user_favorites', true);
            if (!is_array($user_favs)) $user_favs = [];
            $user_favs = array_diff($user_favs, [$product_id]);
            update_user_meta($user_id, '_dakhl_user_favorites', array_values($user_favs));
            
            wp_send_json_success(['new_count' => $new_likes, 'liked' => false]);
        } else {
            $liked_users[] = $identifier;
            update_post_meta($product_id, '_dakhl_product_liked_users', $liked_users);
            $new_likes = $current_likes + 1;
            update_post_meta($product_id, '_dakhl_product_likes', $new_likes);
            
            // Add to user favorites
            $user_favs = get_user_meta($user_id, '_dakhl_user_favorites', true);
            if (!is_array($user_favs)) $user_favs = [];
            if (!in_array($product_id, $user_favs)) {
                $user_favs[] = $product_id;
                update_user_meta($user_id, '_dakhl_user_favorites', array_values($user_favs));
            }
            
            wp_send_json_success(['new_count' => $new_likes, 'liked' => true]);
        }
    }

    public function dakhl_product_like_script() {
        if (!function_exists('is_product') || !is_product()) return;
        ?>
        <script>
        jQuery(document).ready(function($) {
            $(document).on('click', '.dakhl-product-like-btn', function(e) {
                e.preventDefault();
                e.stopPropagation();

                // Check if user is logged in
                var isLoggedIn = document.body.classList.contains('logged-in') || (window.dakhl_params && window.dakhl_params.is_user_logged_in);
                if (!isLoggedIn) {
                    if (typeof window.dakhlOpenAuthModal === 'function') {
                        window.dakhlOpenAuthModal();
                    } else {
                        var modal = document.getElementById('dakhl-auth-modal');
                        if (modal) {
                            modal.style.display = 'flex';
                            void modal.offsetWidth;
                            modal.classList.add('show');
                            document.body.style.overflow = 'hidden';
                        }
                    }
                    return false;
                }

                var $btn = $(this);
                if ($btn.hasClass('loading')) return;
                
                var product_id = $btn.data('product-id');
                $btn.addClass('loading');
                
                $.ajax({
                    url: '<?php echo admin_url('admin-ajax.php'); ?>',
                    type: 'POST',
                    data: {
                        action: 'dakhl_product_like',
                        nonce: '<?php echo wp_create_nonce('dakhl_product_like_nonce'); ?>',
                        product_id: product_id
                    },
                    success: function(response) {
                        $btn.removeClass('loading');
                        if (response.success) {
                            if (response.data.liked) {
                                $('.dakhl-product-like-btn[data-product-id="' + product_id + '"]').addClass('liked');
                                $('.dakhl-product-like-display').addClass('liked');
                            } else {
                                $('.dakhl-product-like-btn[data-product-id="' + product_id + '"]').removeClass('liked');
                                $('.dakhl-product-like-display').removeClass('liked');
                            }
                            // Replace english numbers with persian ones inline to keep UI consistent
                            var persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                            var fa_count = response.data.new_count.toString().replace(/\d/g, function(d) { return persianDigits[d]; });
                            $('.dakhl-product-like-display .dakhl-like-count').text(fa_count);
                        } else {
                            if (response.data && response.data.require_login) {
                                if (typeof window.dakhlOpenAuthModal === 'function') {
                                    window.dakhlOpenAuthModal();
                                }
                            } else if (response.data && response.data.message) {
                                alert(response.data.message);
                            }
                        }
                    },
                    error: function() {
                        $btn.removeClass('loading');
                    }
                });
            });
        });
        </script>
        <?php
    }

    public function show_reviews_in_main_comments_menu() {
        if (class_exists('\Automattic\WooCommerce\Internal\Admin\ProductReviews\ReviewsUtil')) {
            remove_filter('comments_clauses', array('\Automattic\WooCommerce\Internal\Admin\ProductReviews\ReviewsUtil', 'comments_clauses_without_product_reviews'), 10);
        }
    }

    public function change_currency_to_toman($currency_symbol, $currency = '') {
        if (class_exists('\Dakhl\Core\DakhlCurrency')) {
            return \Dakhl\Core\DakhlCurrency::filter_currency_symbol($currency_symbol, $currency);
        }
        return 'تومان';
    }

    public function filter_woocommerce_attribute_label($label, $name, $product = null) {
        $dict = [
            'clothing-size' => 'سایز پوشاک',
            'clothing_size' => 'سایز پوشاک',
            'shoe-size'     => 'سایز کفش',
            'shoe_size'     => 'سایز کفش',
            'size'          => 'سایز',
            'color'         => 'رنگ',
            'material'      => 'جنس',
            'warranty'      => 'گارانتی',
            'storage'       => 'حافظه داخلی',
            'ram'           => 'حافظه رم',
            'volume-weight' => 'حجم و وزن',
            'connectivity'  => 'نوع اتصال',
            'brand'         => 'برند',
            'weight'        => 'وزن',
            'dimensions'    => 'ابعاد',
            'model'         => 'مدل',
            'country'       => 'کشور سازنده',
            'gender'        => 'جنسیت',
            'type'          => 'نوع',
            'volume'        => 'حجم',
            'origin'        => 'اصالت کالا',
            'screen-size'   => 'اندازه صفحه نمایش',
            'battery'       => 'ظرفیت باتری',
            'network'       => 'شبکه ارتباطی',
            'sim'           => 'تعداد سیم کارت',
            'os'            => 'سیستم عامل',
            'camera'        => 'کیفیت دوربین',
            'chipset'       => 'تراشه پردازنده',
            'resolution'    => 'رزولوشن',
            'season'        => 'فصل استفاده',
            'pattern'       => 'طرح',
        ];

        $clean_name  = strtolower(trim(str_replace(['pa_', ' '], ['', '-'], (string)$name)));
        $clean_label = strtolower(trim(str_replace(['pa_', ' '], ['', '-'], (string)$label)));

        if (isset($dict[$clean_name])) {
            return $dict[$clean_name];
        }
        if (isset($dict[$clean_label])) {
            return $dict[$clean_label];
        }

        return $label;
    }

    public function custom_price_format($format, $currency_pos) {
        // %1$s is symbol, %2$s is amount. For Persian, amount should be first, then symbol.
        return '%2$s %1$s';
    }



    public function add_english_title_field($post) {
        if ($post->post_type !== 'product') {
            return;
        }

        $english_title = get_post_meta($post->ID, '_english_title', true);
        ?>
        <div style="margin-top: 10px;">
            <input type="text" name="_english_title" id="_english_title" value="<?php echo esc_attr($english_title); ?>" placeholder="نام انگلیسی محصول (مثال: Sunsafe Maquisun Spf50 Sunshield Cream)" style="width: 100%; padding: 5px 8px; font-size: 14px; line-height: 1.5; direction: ltr; text-align: left;" />
        </div>
        <?php
    }

    public function save_english_title_field($post_id) {
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        if (isset($_POST['_english_title'])) {
            update_post_meta($post_id, '_english_title', sanitize_text_field($_POST['_english_title']));
        }
    }

    public function dakhl_middle_col_attributes() {
        global $product;
        
        $attributes = $product->get_attributes();
        if ( ! $attributes ) {
            return;
        }

        $display_attributes = array();

        foreach ( $attributes as $attribute ) {
            if ( $attribute->get_visible() ) {
                $attr_tax = urldecode( $attribute->get_name() );
                $name = wc_attribute_label( $attr_tax );
                if ( $attribute->is_taxonomy() ) {
                    $terms = wc_get_product_terms( $product->get_id(), $attr_tax, array( 'fields' => 'names' ) );
                    if ( empty( $terms ) ) {
                        $terms = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
                    }
                    $value = implode( '، ', $terms );
                } else {
                    $options = $attribute->get_options();
                    $value = implode( '، ', $options );
                }
                
                if ( ! empty( $value ) ) {
                    $display_attributes[] = array(
                        'label' => $name,
                        'value' => $value
                    );
                }
            }
        }

        if ( empty( $display_attributes ) ) {
            return;
        }

        $total_attrs = count( $display_attributes );
        $has_more = $total_attrs > 0;

        // Desktop Smart Layout
        echo '<div id="dakhl-specs-section-desktop" class="dakhl-product-short-attributes-v2 dakhl-desktop-only" style="margin-top: auto; margin-bottom: 0;">';
        echo '<div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 8px; margin-bottom: 0;">';

        if ( $total_attrs <= 3 ) {
            // Case 1: 3 or fewer attributes -> show in row 1, elongated full-width button below
            foreach ( $display_attributes as $attr ) {
                echo '<div class="dakhl-desktop-spec-box" style="min-width: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; justify-content: center; text-align: right; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">';
                echo '<span style="color: #64748b; font-size: 11px; margin-bottom: 4px; display: block; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">' . esc_html( $attr['label'] ) . '</span>';
                echo '<span style="color: #0f172a; font-size: 13px; font-weight: 700; display: block; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">' . esc_html( $attr['value'] ) . '</span>';
                echo '</div>';
            }
            if ( $has_more ) {
                echo '<button class="dakhl-open-unified-modal" data-tab="specs" style="grid-column: 1 / -1; background: rgba(59, 130, 246, 0.02); border: 1px dashed var(--dakhl-btn-specs-color, #3b82f6); color: var(--dakhl-btn-specs-color, #3b82f6); border-radius: 8px; font-size: 13px; font-weight: 700; font-family: inherit !important; display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; cursor: pointer; padding: 12px; min-height: 48px; box-sizing: border-box; transition: all 0.2s ease;">مشاهده همه <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></button>';
            }
        } elseif ( $total_attrs == 4 ) {
            // Case 2: exactly 4 attributes -> 3 top, 1 bottom + button spanning 2 columns
            foreach ( $display_attributes as $attr ) {
                echo '<div class="dakhl-desktop-spec-box" style="min-width: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; justify-content: center; text-align: right; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">';
                echo '<span style="color: #64748b; font-size: 11px; margin-bottom: 4px; display: block; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">' . esc_html( $attr['label'] ) . '</span>';
                echo '<span style="color: #0f172a; font-size: 13px; font-weight: 700; display: block; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">' . esc_html( $attr['value'] ) . '</span>';
                echo '</div>';
            }
            echo '<button class="dakhl-open-unified-modal" data-tab="specs" style="grid-column: span 2; background: rgba(59, 130, 246, 0.02); border: 1px dashed var(--dakhl-btn-specs-color, #3b82f6); color: var(--dakhl-btn-specs-color, #3b82f6); border-radius: 8px; font-size: 13px; font-weight: 700; font-family: inherit !important; display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; cursor: pointer; padding: 10px 12px; height: 100%; min-height: 54px; box-sizing: border-box; transition: all 0.2s ease;">مشاهده همه <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></button>';
        } else {
            // Case 3: 5 or more attributes -> 3 top, 2 bottom + button taking 3rd slot (span 1)
            $desktop_short_attributes = array_slice( $display_attributes, 0, 5 );
            foreach ( $desktop_short_attributes as $attr ) {
                echo '<div class="dakhl-desktop-spec-box" style="min-width: 0; background: #fff; border: 1px solid #e2e8f0; border-radius: 8px; padding: 10px 12px; display: flex; flex-direction: column; justify-content: center; text-align: right; box-shadow: 0 1px 2px rgba(0,0,0,0.02);">';
                echo '<span style="color: #64748b; font-size: 11px; margin-bottom: 4px; display: block; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">' . esc_html( $attr['label'] ) . '</span>';
                echo '<span style="color: #0f172a; font-size: 13px; font-weight: 700; display: block; width: 100%; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">' . esc_html( $attr['value'] ) . '</span>';
                echo '</div>';
            }
            echo '<button class="dakhl-open-unified-modal" data-tab="specs" style="grid-column: span 1; background: rgba(59, 130, 246, 0.02); border: 1px dashed var(--dakhl-btn-specs-color, #3b82f6); color: var(--dakhl-btn-specs-color, #3b82f6); border-radius: 8px; font-size: 13px; font-weight: 700; font-family: inherit !important; display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; cursor: pointer; padding: 10px 12px; height: 100%; min-height: 54px; box-sizing: border-box; transition: all 0.2s ease;">مشاهده همه <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></button>';
        }

        echo '</div>';
        echo '</div>';
        
        // Mobile Specs Section
        $mobile_short_attributes = array_slice( $display_attributes, 0, 3 );
        echo '<div id="dakhl-specs-section" class="dakhl-product-short-attributes-v2 dakhl-mobile-only">';
        
        // Header
        echo '<div class="dakhl-specs-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 14px;">';
        echo '<span class="dakhl-specs-title" style="font-weight: 700; font-size: 15px; color: #0f172a;">مشخصات کالا</span>';
        if ( $has_more ) {
            echo '<button class="dakhl-specs-more-link dakhl-open-unified-modal" data-tab="specs" id="dakhl-open-specs-modal" style="background:none; border:none; color: #64748b; font-size: 12px; font-weight: 600; font-family: inherit; display: inline-flex; align-items: center; gap: 4px; cursor: pointer; padding: 0;">مشاهده همه <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></button>';
        }
        echo '</div>';

        // Scroll Wrapper
        echo '<style>.dakhl-specs-scroll-wrapper::-webkit-scrollbar { display: none !important; } .dakhl-spec-box:active { transform: scale(0.97); }</style>';
        echo '<div class="dakhl-specs-scroll-wrapper" style="display: flex; flex-wrap: nowrap; overflow-x: auto; gap: 10px; padding: 2px 16px 10px 16px; margin: 0 -16px; scrollbar-width: none; -ms-overflow-style: none; -webkit-overflow-scrolling: touch;">';
        
        foreach ( $mobile_short_attributes as $attr ) {
            echo '<div class="dakhl-spec-box" data-open-specs-modal="true" style="flex: 0 0 auto; width: max-content; min-width: max-content; border: 1px solid #e2e8f0 !important; border-radius: 12px; padding: 10px 16px; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,0.03); cursor: pointer; text-align: right; user-select: none; transition: transform 0.15s ease, border-color 0.15s ease;">';
            echo '<div class="dakhl-spec-label" style="display: flex; align-items: center; justify-content: space-between; gap: 8px; color: #64748b !important; font-size: 11.5px; font-weight: 500; margin-bottom: 5px; white-space: nowrap;">';
            echo '<span style="white-space: nowrap; color: #64748b !important;">' . esc_html( $attr['label'] ) . '</span>';
            echo '<svg viewBox="0 0 24 24" width="12" height="12" stroke="#94a3b8" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round" style="opacity: 0.6; flex-shrink: 0; color: #94a3b8 !important;"><polyline points="15 18 9 12 15 6"></polyline></svg>';
            echo '</div>';
            echo '<div class="dakhl-spec-value" style="color: #0f172a !important; font-size: 13px; font-weight: 700; white-space: nowrap; line-height: 1.4;">' . esc_html( $attr['value'] ) . '</div>';
            echo '</div>';
        }
        
        echo '</div>';
        echo '</div>';
        

    }

    public function dakhl_convert_to_persian_numbers($return, $price, $args, $unformatted_price) {
        if (empty($return)) {
            return $return;
        }
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];

        // Split HTML into tags (<...>) and text nodes so SVG coordinates, attributes, and colors are never touched
        $parts = preg_split('/(<[^>]+>)/u', $return, -1, PREG_SPLIT_DELIM_CAPTURE);
        $result = '';
        foreach ($parts as $part) {
            if (isset($part[0]) && $part[0] === '<') {
                // HTML/SVG tag: preserve as-is
                $result .= $part;
            } else {
                // Text node: convert price digits to Persian
                $result .= str_replace($english, $persian, $part);
            }
        }
        return $result;
    }

    public function remove_description_tab($tabs) {
        unset($tabs['description']);
        unset($tabs['additional_information']);
        return $tabs;
    }

    public function render_buy_box_guarantees() {
        $guarantees_enable = Helper::get_option('product_guarantees_enable', '1');
        if ((string)$guarantees_enable === '0' || empty($guarantees_enable)) {
            return;
        }

        $guarantee_1_text = Helper::get_option('product_guarantee_1_text', 'ضمانت اصالت و سلامت کالا');
        $guarantee_1_icon = Helper::get_option('product_guarantee_1_icon', 'fi-sr-shield-check');
        $guarantee_2_text = Helper::get_option('product_guarantee_2_text', 'بازگشت کالا تا ۷ روز طبق شرایط مرجوعی');
        $guarantee_2_icon = Helper::get_option('product_guarantee_2_icon', 'fi-sr-undo');
        $guarantee_3_text = Helper::get_option('product_guarantee_3_text', 'پشتیبانی و مشاوره تخصصی خرید');
        $guarantee_3_icon = Helper::get_option('product_guarantee_3_icon', 'fi-sr-headset');
        $guarantee_4_text = Helper::get_option('product_guarantee_4_text', 'تحویل سریع و اکسپرس سفارشات');
        $guarantee_4_icon = Helper::get_option('product_guarantee_4_icon', 'fi-sr-truck-side');

        $items = [];
        if (!empty($guarantee_1_text)) {
            $items[] = [
                'text'  => $guarantee_1_text,
                'icon'  => $guarantee_1_icon ?: 'fi-sr-shield-check',
                'class' => 'dakhl-capsule-green',
            ];
        }
        if (!empty($guarantee_2_text)) {
            $items[] = [
                'text'  => $guarantee_2_text,
                'icon'  => $guarantee_2_icon ?: 'fi-sr-undo',
                'class' => 'dakhl-capsule-blue',
            ];
        }
        if (!empty($guarantee_3_text)) {
            $items[] = [
                'text'  => $guarantee_3_text,
                'icon'  => $guarantee_3_icon ?: 'fi-sr-headset',
                'class' => 'dakhl-capsule-purple',
            ];
        }
        if (!empty($guarantee_4_text)) {
            $items[] = [
                'text'  => $guarantee_4_text,
                'icon'  => $guarantee_4_icon ?: 'fi-sr-truck-side',
                'class' => 'dakhl-capsule-orange',
            ];
        }

        if (empty($items)) {
            return;
        }
        ?>
        <div class="dakhl-buy-box-guarantees">
            <div class="dakhl-guarantees-grid">
                <?php foreach ($items as $item) : ?>
                <div class="dakhl-guarantee-capsule <?php echo esc_attr($item['class']); ?>" title="<?php echo esc_attr($item['text']); ?>">
                    <span class="dakhl-capsule-text"><?php echo esc_html($item['text']); ?></span>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    public function dakhl_desktop_reassurance_strip() {
        return;
    }

    public function dakhl_desktop_product_description_box() {
        global $post;
        $content = apply_filters('the_content', $post->post_content);
        if (empty($content)) return;
        
        $read_more_text = Helper::get_option('product_read_more_text', 'مشاهده ادامه معرفی');
        $read_less_text = Helper::get_option('product_read_less_text', 'بستن');
        
        echo '<div class="dakhl-product-description-box dakhl-desktop-only">';
        echo '<div class="dakhl-desc-header">';
        echo '<div class="dakhl-desc-header-right">';
        echo '<span class="dakhl-desc-icon"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg></span>';
        echo '<h3 class="dakhl-desc-title">معرفی و بررسی محصول</h3>';
        echo '</div>';
        echo '</div>';
        echo '<div class="dakhl-desc-content">';
        echo $content;
        echo '<div class="dakhl-desc-gradient"></div>';
        echo '</div>';
        echo '<div class="dakhl-desc-footer">';
        echo '<button class="dakhl-show-more-desc">' . esc_html($read_more_text) . ' <svg viewBox="0 0 24 24" width="15" height="15" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg></button>';
        echo '</div>';
        echo '</div>';
        ?>
        <script>
        (function() {
            function initSingleDescExpander() {
                var descBox = document.querySelector('.dakhl-product-description-box.dakhl-desktop-only');
                if (!descBox) return;
                var content = descBox.querySelector('.dakhl-desc-content');
                var btn = descBox.querySelector('.dakhl-show-more-desc');
                var gradient = descBox.querySelector('.dakhl-desc-gradient');
                var moreText = <?php echo json_encode($read_more_text); ?>;
                var lessText = <?php echo json_encode($read_less_text); ?>;
                
                if (content.scrollHeight > 80) {
                    content.style.maxHeight = '80px';
                    if (!btn.dataset.initialized) {
                        btn.dataset.initialized = 'true';
                        btn.addEventListener('click', function() {
                            if (content.style.maxHeight === '80px') {
                                content.style.maxHeight = content.scrollHeight + 'px';
                                gradient.style.display = 'none';
                                btn.innerHTML = lessText + ' <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"></polyline></svg>';
                            } else {
                                content.style.maxHeight = '80px';
                                gradient.style.display = 'block';
                                btn.innerHTML = moreText + ' <svg viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"></polyline></svg>';
                            }
                        });
                    }
                } else {
                    gradient.style.display = 'none';
                    btn.style.display = 'none';
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initSingleDescExpander);
            } else {
                setTimeout(initSingleDescExpander, 100);
            }
        })();
        </script>
        <?php
    }

    public function dakhl_custom_unified_info_section() {
        global $product, $post;
        if (!$product) return;

        $raw_short_desc = $post ? $post->post_excerpt : '';
        $raw_content = $post ? $post->post_content : '';
        $short_desc = apply_filters('woocommerce_short_description', $raw_short_desc);
        $content = apply_filters('the_content', $raw_content);

        $has_short_desc = !empty(trim(strip_tags($raw_short_desc)));
        $has_long_desc = !empty(trim($raw_content));
        
        $attributes = $product ? $product->get_attributes() : array();
        $display_attributes = array();

        if ( $attributes ) {
            foreach ( $attributes as $attribute ) {
                if ( $attribute->get_visible() ) {
                    $name = wc_attribute_label( $attribute->get_name() );
                    if ( $attribute->is_taxonomy() ) {
                        $terms = wc_get_product_terms( $product->get_id(), $attribute->get_name(), array( 'fields' => 'names' ) );
                        $value = implode( '، ', $terms );
                    } else {
                        $options = $attribute->get_options();
                        $value = implode( '، ', $options );
                    }
                    if ( ! empty( $value ) ) {
                        $display_attributes[] = array('label' => $name, 'value' => $value);
                    }
                }
            }
        }
        
        $has_specs = !empty($display_attributes);
        $read_more_text = Helper::get_option('product_read_more_text', 'مشاهده ادامه معرفی');
        
        // Only show this section if we have intro content, expert review or attributes
        if (!$has_short_desc && !$has_long_desc && !$has_specs) {
            return;
        }

        // Active tab determination
        $active_tab = '';
        if ($has_short_desc) {
            $active_tab = 'intro';
        } elseif ($has_long_desc) {
            $active_tab = 'expert';
        } elseif ($has_specs) {
            $active_tab = 'specs';
        }

        if ($has_long_desc || $has_specs) {
            echo '<div id="dakhl-expert-review" class="dakhl-unified-info-section dakhl-mobile-only" style="margin-top: 8px; padding: 12px 16px 0; border-top: 1px solid #e2e8f0;">';
            
            // 1. Expert Review Preview (Long Description)
            if ($has_long_desc) {
                echo '<div class="dakhl-unified-expert-preview" style="margin-bottom: 22px;">';
                echo '<h3 style="font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 10px; display: flex; align-items: center; gap: 8px;"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg> بررسی تخصصی</h3>';
                echo '<div class="dakhl-unified-expert-excerpt" style="font-size: 13px; color: #475569; line-height: 1.85; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; text-align: justify; margin-bottom: 14px;">' . wp_strip_all_tags($content) . '</div>';
                echo '<button class="dakhl-open-unified-modal" data-tab="expert" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; color: #334155; font-size: 13px; font-weight: 700; font-family: inherit; display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; cursor: pointer; padding: 10px 14px; transition: all 0.2s ease;">مشاهده بررسی تخصصی <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></button>';
                echo '</div>';
            }

            // Separator before specs
            if ($has_long_desc && $has_specs) {
                echo '<div style="height: 1px; background: #f1f5f9; width: 100%; margin-bottom: 22px;"></div>';
            }

            // 2. Specs Preview
            if ($has_specs) {
                $preview_attributes = array_slice($display_attributes, 0, 4);
                echo '<div class="dakhl-unified-specs" style="margin-bottom: 24px;">';
                echo '<h3 style="font-size: 15px; font-weight: 700; color: #0f172a; margin-bottom: 14px; display: flex; align-items: center; gap: 8px;"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg> جدول مشخصات</h3>';
                
                echo '<div class="dakhl-full-specs-list" style="margin-bottom: 14px; border: 1px solid #f1f5f9; border-radius: 14px; overflow: hidden;">';
                foreach ($preview_attributes as $index => $attr) {
                    $bg = ($index % 2 === 0) ? '#fafbfc' : '#ffffff';
                    echo '<div style="display: flex; align-items: center; justify-content: space-between; padding: 11px 14px; background: ' . $bg . '; border-bottom: 1px solid #f1f5f9; font-size: 13px;">';
                    echo '<div style="width: 38%; min-width: 100px; color: #64748b; font-weight: 600; display: flex; align-items: center; gap: 6px;"><span style="width: 5px; height: 5px; border-radius: 50%; background: #cbd5e1; flex-shrink: 0;"></span>' . esc_html($attr['label']) . '</div>';
                    echo '<div style="flex: 1; color: #0f172a; font-weight: 600; text-align: right;">' . esc_html($attr['value']) . '</div>';
                    echo '</div>';
                }
                echo '</div>';
                
                echo '<button class="dakhl-open-unified-modal" data-tab="specs" style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; color: #334155; font-size: 13px; font-weight: 700; font-family: inherit; display: flex; align-items: center; justify-content: center; gap: 6px; width: 100%; cursor: pointer; padding: 10px 14px; transition: all 0.2s ease;">مشاهده ادامه مشخصات <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></button>';
                echo '</div>';
            }
            
            echo '</div>'; // End Section
        }

        // Modal Structure
        ?>
        <div class="dakhl-unified-modal-overlay" id="dakhlUnifiedModal">
            <div class="dakhl-unified-modal-content">
                <div class="dakhl-unified-modal-handle-bar">
                    <div class="dakhl-unified-modal-handle"></div>
                </div>
                <div class="dakhl-unified-modal-header">
                    <div class="dakhl-unified-modal-title">مشخصات و بررسی کالا</div>
                    <button class="dakhl-unified-modal-close" aria-label="بستن">
                        <svg viewBox="0 0 24 24" width="22" height="22" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>
                
                <div class="dakhl-unified-modal-tabs">
                    <div class="dakhl-tabs-track">
                        <?php if ($has_short_desc) : ?>
                            <button class="dakhl-tab-btn <?php echo ($active_tab === 'intro') ? 'active' : ''; ?>" data-target="unified-intro-tab">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"></path><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"></path></svg>
                                <span>معرفی کالا</span>
                            </button>
                        <?php endif; ?>
                        <?php if ($has_long_desc) : ?>
                            <button class="dakhl-tab-btn <?php echo ($active_tab === 'expert') ? 'active' : ''; ?>" data-target="unified-expert-tab">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                <span>بررسی تخصصی</span>
                            </button>
                        <?php endif; ?>
                        <?php if ($has_specs) : ?>
                            <button class="dakhl-tab-btn <?php echo ($active_tab === 'specs') ? 'active' : ''; ?>" data-target="unified-specs-tab">
                                <svg viewBox="0 0 24 24" width="15" height="15" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="4" y1="21" x2="4" y2="14"></line><line x1="4" y1="10" x2="4" y2="3"></line><line x1="12" y1="21" x2="12" y2="12"></line><line x1="12" y1="8" x2="12" y2="3"></line><line x1="20" y1="21" x2="20" y2="16"></line><line x1="20" y1="12" x2="20" y2="3"></line><line x1="1" y1="14" x2="7" y2="14"></line><line x1="9" y1="8" x2="15" y2="8"></line><line x1="17" y1="16" x2="23" y2="16"></line></svg>
                                <span>جدول مشخصات</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="dakhl-unified-modal-body">
                    <?php if ($has_short_desc) : ?>
                        <div class="dakhl-tab-content <?php echo ($active_tab === 'intro') ? 'active' : ''; ?>" id="unified-intro-tab">
                            <div class="dakhl-full-intro-card">
                                <div class="dakhl-tab-inner-header">
                                    <span class="dakhl-tab-inner-badge">
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
                                        خلاصه معرفی محصول
                                    </span>
                                </div>
                                <div class="dakhl-full-intro-body">
                                    <?php echo $short_desc; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($has_long_desc) : ?>
                        <div class="dakhl-tab-content <?php echo ($active_tab === 'expert') ? 'active' : ''; ?>" id="unified-expert-tab">
                            <div class="dakhl-expert-review-content">
                                <div class="dakhl-tab-inner-header">
                                    <span class="dakhl-tab-inner-badge dakhl-badge-expert">
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path></svg>
                                        نقد و بررسی موشکافانه کالا
                                    </span>
                                </div>
                                <div class="dakhl-expert-review-body">
                                    <?php echo $content; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <?php if ($has_specs) : ?>
                        <div class="dakhl-tab-content <?php echo ($active_tab === 'specs') ? 'active' : ''; ?>" id="unified-specs-tab">
                            <div class="dakhl-specs-modal-wrapper">
                                <div class="dakhl-tab-inner-header">
                                    <span class="dakhl-tab-inner-badge dakhl-badge-specs">
                                        <svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="8" y1="6" x2="21" y2="6"></line><line x1="8" y1="12" x2="21" y2="12"></line><line x1="8" y1="18" x2="21" y2="18"></line><line x1="3" y1="6" x2="3.01" y2="6"></line><line x1="3" y1="12" x2="3.01" y2="12"></line><line x1="3" y1="18" x2="3.01" y2="18"></line></svg>
                                        مشخصات فنی و ویژگی‌ها
                                    </span>
                                </div>
                                <div class="dakhl-full-specs-list">
                                    <?php foreach ($display_attributes as $index => $attr) : ?>
                                        <div class="dakhl-specs-row <?php echo ($index % 2 === 0) ? 'is-even' : 'is-odd'; ?>">
                                            <div class="dakhl-specs-label">
                                                <span class="dakhl-specs-dot"></span>
                                                <?php echo esc_html($attr['label']); ?>
                                            </div>
                                            <div class="dakhl-specs-value">
                                                <?php echo esc_html($attr['value']); ?>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <script>
        (function() {
            function initUnifiedInfoModal() {
            var modal = document.getElementById('dakhlUnifiedModal');
            if (modal && modal.parentNode !== document.body) {
                document.body.appendChild(modal);
            }
            
            var overlay = modal;
            var closeBtn = modal ? modal.querySelector('.dakhl-unified-modal-close') : null;
            var tabBtns = modal ? modal.querySelectorAll('.dakhl-tab-btn') : [];
            var tabContents = modal ? modal.querySelectorAll('.dakhl-tab-content') : [];
            var content = modal ? modal.querySelector('.dakhl-unified-modal-content') : null;

            function openModal(tabName) {
                if(!modal) return;
                modal.classList.add('active');
                
                var scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
                if (scrollbarWidth > 0) {
                    document.body.style.paddingRight = scrollbarWidth + 'px';
                }
                document.body.classList.add('dakhl-ph-modal-open');

                if (content) {
                    content.classList.remove('is-dragging', 'is-expanded');
                    content.style.removeProperty('transform');
                    var bodyEl = content.querySelector('.dakhl-unified-modal-body');
                    if (bodyEl) bodyEl.scrollTop = 0;
                }
                
                // Switch tab if specified
                if(tabName) {
                    var targetId = 'unified-' + tabName + '-tab';
                    var targetBtn = Array.from(tabBtns).find(function(btn) { return btn.getAttribute('data-target') === targetId; });
                    if (!targetBtn && tabBtns.length > 0) {
                        targetBtn = tabBtns[0];
                        targetId = targetBtn.getAttribute('data-target');
                    }
                    
                    if(targetBtn) {
                        tabBtns.forEach(function(b) { b.classList.remove('active'); });
                        tabContents.forEach(function(c) { c.classList.remove('active'); });
                        targetBtn.classList.add('active');
                        var contentBox = document.getElementById(targetId);
                        if(contentBox) contentBox.classList.add('active');
                    }
                }
            }
            
            function closeModal(e) {
                if (e && e.target !== modal && e.target !== closeBtn && (!closeBtn || !closeBtn.contains(e.target))) return;
                if(!modal) return;
                modal.classList.remove('active');
                document.body.classList.remove('dakhl-ph-modal-open');
                document.body.style.paddingRight = '';
                if (content) {
                    content.classList.remove('is-dragging', 'is-expanded');
                    content.style.removeProperty('transform');
                }
            }

            // Toggle between half-screen and expanded on handle bar or header click
            var handleBar = content ? content.querySelector('.dakhl-unified-modal-handle-bar') : null;
            var headerEl = content ? content.querySelector('.dakhl-unified-modal-header') : null;
            var hasMoved = false;

            function toggleExpand(e) {
                if (window.innerWidth > 768) return;
                if (hasMoved) {
                    hasMoved = false;
                    return;
                }
                if (e.target.closest('.dakhl-unified-modal-close, button, a')) return;
                e.preventDefault();
                content.classList.toggle('is-expanded');
            }

            if (handleBar) handleBar.addEventListener('click', toggleExpand);
            if (headerEl) headerEl.addEventListener('click', toggleExpand);

            // 1:1 Touch Dragging for Mobile Bottom Sheet (Half State <-> Expanded State)
            var touchStartY = 0;
            var touchStartX = 0;
            var touchCurrentY = 0;
            var touchStartTime = 0;
            var isDragging = false;
            var dragTouchTarget = null;
            var baseTranslateY = 0;

            if (content) {
                content.addEventListener('touchstart', function(e) {
                    if (window.innerWidth > 768) return;
                    if (e.target.closest('button, a, input, select, textarea')) return;
                    var touch = e.touches ? e.touches[0] : e;
                    touchStartY = touch.clientY;
                    touchStartX = touch.clientX;
                    touchCurrentY = touch.clientY;
                    touchStartTime = Date.now();
                    dragTouchTarget = e.target;
                    isDragging = false;
                    hasMoved = false;

                    var isExpanded = content.classList.contains('is-expanded');
                    var halfOffsetPx = window.innerHeight * 0.32;
                    baseTranslateY = isExpanded ? 0 : halfOffsetPx;
                }, { passive: true });
            }

            document.addEventListener('touchmove', function(e) {
                if (!touchStartY || window.innerWidth > 768) return;
                if (!modal || !modal.classList.contains('active')) return;

                var touch = e.touches ? e.touches[0] : e;
                touchCurrentY = touch.clientY;
                var deltaY = touchCurrentY - touchStartY;
                var deltaX = touch.clientX - touchStartX;

                if (!isDragging) {
                    if (Math.abs(deltaY) < 6) return;
                    if (Math.abs(deltaY) <= Math.abs(deltaX)) return;

                    var target = dragTouchTarget;
                    var isHandleOrHeader = target && target.closest('.dakhl-unified-modal-handle-bar, .dakhl-unified-modal-header');
                    var bodyEl = content ? content.querySelector('.dakhl-unified-modal-body') : null;
                    var isExpanded = content && content.classList.contains('is-expanded');

                    if (isHandleOrHeader) {
                        isDragging = true;
                    } else if (!isExpanded) {
                        // In Half State: ANY vertical drag moves the entire card together with content!
                        isDragging = true;
                    } else if (isExpanded && bodyEl) {
                        // In Expanded State: pull down at top moves the card down
                        if (bodyEl.scrollTop <= 2 && deltaY > 0) {
                            isDragging = true;
                        }
                    }

                    if (isDragging && content) {
                        content.classList.add('is-dragging');
                    }
                }

                if (isDragging && content) {
                    hasMoved = true;
                    var currentTranslateY = baseTranslateY + deltaY;
                    if (currentTranslateY < 0) {
                        currentTranslateY = currentTranslateY * 0.25;
                    }
                    content.style.setProperty('transform', 'translateY(' + currentTranslateY + 'px)', 'important');
                    if (e.cancelable) e.preventDefault();
                }
            }, { passive: false });

            var handleTouchEnd = function(e) {
                if (!touchStartY) return;

                if (isDragging && content) {
                    isDragging = false;
                    content.classList.remove('is-dragging');
                    void content.offsetHeight;
                    content.style.removeProperty('transform');

                    var deltaY = touchCurrentY - touchStartY;
                    var elapsed = Math.max(1, Date.now() - touchStartTime);
                    var velocity = deltaY / elapsed;
                    var isExpanded = content.classList.contains('is-expanded');

                    if (!isExpanded) {
                        // In Half State: Dragged UP -> expand to full screen
                        if (deltaY < -35 || velocity < -0.3) {
                            content.classList.add('is-expanded');
                        }
                        // Dragged DOWN -> close modal
                        else if (deltaY > 50 || velocity > 0.35) {
                            closeModal();
                        }
                    } else {
                        // In Expanded State: Dragged DOWN strongly -> close modal
                        if (deltaY > 160 || velocity > 0.65) {
                            closeModal();
                        }
                        // Dragged DOWN moderately -> collapse back to half-screen
                        else if (deltaY > 40 || velocity > 0.3) {
                            content.classList.remove('is-expanded');
                        }
                    }
                }

                touchStartY = 0;
                touchStartX = 0;
                touchCurrentY = 0;
                dragTouchTarget = null;
            };

            document.addEventListener('touchend', handleTouchEnd, { passive: true });
            document.addEventListener('touchcancel', handleTouchEnd, { passive: true });

            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape' && modal && modal.classList.contains('active')) {
                    closeModal();
                }
            });

            // Global click delegation for any .dakhl-open-unified-modal button
            if (!document.dataset || !document.dataset.dakhlModalDelegated) {
                if (document.dataset) document.dataset.dakhlModalDelegated = 'true';
                document.addEventListener('click', function(e) {
                    var btn = e.target.closest('.dakhl-open-unified-modal');
                    if (btn) {
                        e.preventDefault();
                        var tab = btn.getAttribute('data-tab');
                        openModal(tab);
                    }
                });
            }
            
            var specsBtn = document.getElementById('dakhl-open-specs-modal');
            if (specsBtn && !specsBtn.dataset.initialized) {
                specsBtn.dataset.initialized = 'true';
                specsBtn.addEventListener('click', function(e) {
                    e.preventDefault();
                    openModal('specs');
                });
            }
            
            var specTriggers = document.querySelectorAll('.dakhl-spec-box[data-open-specs-modal="true"]');
            specTriggers.forEach(function(box) {
                if (!box.dataset.initialized) {
                    box.dataset.initialized = 'true';
                    box.addEventListener('click', function(e) {
                        e.preventDefault();
                        openModal('specs');
                    });
                }
            });
            
            if(overlay) overlay.addEventListener('click', closeModal);
            if(closeBtn) closeBtn.addEventListener('click', closeModal);
            
            // Tab switching logic
            tabBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var target = this.getAttribute('data-target');
                    tabBtns.forEach(b => b.classList.remove('active'));
                    tabContents.forEach(c => c.classList.remove('active'));
                    
                    this.classList.add('active');
                    var contentBox = document.getElementById(target);
                    if(contentBox) contentBox.classList.add('active');
                });
            });

            // Accordion style boxes (How to Use)
            var toggles = document.querySelectorAll('.dakhl-accordion-toggle');
            toggles.forEach(function(toggle) {
                toggle.addEventListener('click', function() {
                    var wrapper = this.closest('.dakhl-accordion-box');
                    var icon = this.querySelector('svg');
                    
                    if(wrapper.classList.contains('is-expanded')) {
                        wrapper.classList.remove('is-expanded');
                        icon.style.transform = 'rotate(0deg)';
                    } else {
                        wrapper.classList.add('is-expanded');
                        icon.style.transform = 'rotate(180deg)';
                    }
                });
                });
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initUnifiedInfoModal);
            } else {
                initUnifiedInfoModal();
            }
        })();
        </script>
        <?php
    }

    public function dakhl_custom_comments_section() {
        global $product;
        if ( ! comments_open() ) {
            return;
        }
        $product_id  = $product->get_id();
        $is_in_stock = $product->is_in_stock();
        $title       = get_the_title();
        
        $image       = wp_get_attachment_image_src( get_post_thumbnail_id( $product_id ), 'woocommerce_thumbnail' );
        $image_url   = $image ? $image[0] : wc_placeholder_img_src();

        // Brand Chip
        $brand_name = '';
        $brand_taxonomies = array( 'product_brand', 'pwb-brand', 'yith_product_brand', 'pa_brand' );
        foreach ( $brand_taxonomies as $btax ) {
            if ( taxonomy_exists( $btax ) ) {
                $terms = get_the_terms( $product_id, $btax );
                if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                    $brand_name = $terms[0]->name;
                    break;
                }
            }
        }

        $guarantee_1 = Helper::get_option('product_guarantee_1_text', 'ضمانت اصالت و سلامت کالا');
        $guarantee_2 = Helper::get_option('product_guarantee_2_text', 'بازگشت کالا تا ۷ روز طبق شرایط مرجوعی');

        $btn_cart_text = Helper::get_option('product_btn_cart_text', 'افزودن به سبد خرید');
        $btn_var_text  = Helper::get_option('product_btn_variable_text', 'انتخاب گزینه‌ها');
        $button_text   = $is_in_stock ? ($product->is_type('variable') ? $btn_var_text : $btn_cart_text) : 'ناموجود';

        $call_data         = self::get_call_for_price_data($product);
        $is_call_for_price = $call_data['is_active'];
        $call_phone        = $call_data['phone'];
        $call_btn_text     = $call_data['button_text'];
        $call_price_text   = $call_data['price_text'];
        ?>
        <div class="dakhl-comments-layout-wrapper">
            <div class="dakhl-comments-main-col">
                <?php comments_template('woocommerce/single-product-reviews.php'); ?>
            </div>

            <div class="dakhl-comments-sidebar-col">
                <div class="dakhl-sticky-buy-box<?php echo $is_call_for_price ? ' is-call-for-price' : (!$is_in_stock ? ' is-out-of-stock' : ''); ?>" data-initial-in-stock="<?php echo $is_in_stock ? '1' : '0'; ?>" data-is-call-for-price="<?php echo $is_call_for_price ? '1' : '0'; ?>">
                    <!-- Top Product Identity: Compact Horizontal Header -->
                    <div class="dakhl-sbb-identity">
                        <div class="dakhl-sbb-thumb">
                            <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($title); ?>" data-main-img="<?php echo esc_url($image_url); ?>">
                        </div>
                        <div class="dakhl-sbb-info">
                            <?php if (!empty($brand_name)) : ?>
                                <span class="dakhl-sbb-tag"><?php echo esc_html($brand_name); ?></span>
                            <?php endif; ?>
                            <h4 class="dakhl-sbb-title" title="<?php echo esc_attr($title); ?>"><?php echo esc_html($title); ?></h4>
                            <?php if ($is_call_for_price) : ?>
                            <div class="dakhl-sbb-stock-status is-call-for-price">
                                <span class="dakhl-sbb-stock-dot"></span>
                                <span class="dakhl-sbb-stock-text">استعلام تلفنی موجودی و قیمت</span>
                            </div>
                            <?php else : ?>
                            <div class="dakhl-sbb-stock-status<?php echo !$is_in_stock ? ' is-out-of-stock' : ''; ?>">
                                <span class="dakhl-sbb-stock-dot"></span>
                                <span class="dakhl-sbb-stock-text"><?php echo $is_in_stock ? 'موجود در انبار' : 'ناموجود'; ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>


                    <!-- Price Row (Hidden when Out of Stock) -->
                    <div class="dakhl-sbb-price-row"<?php if (!$is_in_stock && !$is_call_for_price) echo ' style="display: none;"'; ?>>
                        <span class="dakhl-sbb-price-label">قیمت کالا:</span>
                        <div class="dakhl-sbb-price-val">
                            <?php echo $this->render_buy_box_price_html( $product ); ?>
                        </div>
                    </div>

                    <!-- Out of stock info alert banner (Shown only when Out of Stock) -->
                    <div class="dakhl-sbb-out-of-stock-alert"<?php if ($is_in_stock || $is_call_for_price) echo ' style="display: none;"'; ?>>
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                        <span>این کالا در حال حاضر ناموجود است</span>
                    </div>

                    <!-- Synced Action Button -->
                    <div class="dakhl-sbb-action">
                        <?php if ( $is_call_for_price ) : 
                            $phone_clean = preg_replace('/[^0-9+]/', '', (string)$call_phone);
                            $phone_href  = !empty($phone_clean) ? 'tel:' . esc_attr($phone_clean) : 'javascript:void(0);';
                        ?>
                            <a href="<?php echo $phone_href; ?>" class="dakhl-sticky-add-btn dakhl-call-for-price-btn button alt" <?php if (empty($phone_clean)) echo 'onclick="alert(\'شماره تماس جهت استعلام ثبت نشده است.\'); return false;"'; ?>>
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="dakhl-call-btn-icon"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                                <span><?php echo esc_html($call_btn_text); ?></span>
                            </a>
                        <?php elseif ( $is_in_stock ) : ?>
                            <button type="button" class="dakhl-sticky-add-btn dakhl-custom-add-to-cart-btn button alt" draggable="false" ondragstart="return false;" onselectstart="return false;" style="user-select: none; -webkit-user-select: none; -webkit-user-drag: none;">
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="dakhl-cart-btn-icon" draggable="false" style="pointer-events: none; user-select: none; -webkit-user-drag: none;"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                                <span class="dakhl-btn-text" draggable="false" ondragstart="return false;" onselectstart="return false;" style="pointer-events: none; user-select: none; -webkit-user-select: none; -webkit-user-drag: none;"><?php echo esc_html($button_text); ?></span>
                            </button>
                        <?php else : ?>
                            <button disabled class="dakhl-sticky-add-btn dakhl-custom-add-to-cart-btn button alt out-of-stock">
                                <span>ناموجود</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    public function dakhl_mobile_sticky_cart() {
        if (!is_singular('product')) return;
        global $product;
        if (!$product) return;
        
        $sticky_enable = Helper::get_option('product_mobile_sticky_buy_bar', '1');
        if ($sticky_enable !== '1') return;

        $btn_cart_text = Helper::get_option('product_btn_cart_text', 'افزودن به سبد خرید');
        $btn_var_text  = Helper::get_option('product_btn_variable_text', 'انتخاب گزینه‌ها');

        $quantity_enable      = Helper::get_option('product_quantity_input_enable', '1') === '1';
        $is_sold_individually = $product->is_sold_individually();
        $min_qty              = $product->get_min_purchase_quantity();
        $max_qty              = $product->get_max_purchase_quantity();
        $step                 = 1;
        $current_qty          = max(1, $min_qty);

        $call_data         = self::get_call_for_price_data($product);
        $is_call_for_price = $call_data['is_active'];
        $call_phone        = $call_data['phone'];
        $call_btn_text     = $call_data['button_text'];
        $call_price_text   = $call_data['price_text'];

        // Social Proof / Persuasive Nudges Settings
        $social_proof_enable          = Helper::get_option('social_proof_enable', '1');
        $social_proof_duration        = Helper::get_option('social_proof_duration', '4');
        $social_proof_pause_hover     = Helper::get_option('social_proof_pause_hover', '1');
        $social_proof_dynamic_numbers = Helper::get_option('social_proof_dynamic_numbers', '1');
        $social_proof_bg_color        = Helper::get_option('social_proof_bg_color', 'rgba(254, 242, 242, 0.95)');
        $social_proof_text_color      = Helper::get_option('social_proof_text_color', '#991b1b');
        $social_proof_border_color    = Helper::get_option('social_proof_border_color', 'rgba(254, 202, 202, 0.85)');
        $default_social_proof_messages = "🔥 تنها ۳ عدد در انبار باقیست\n😍 ۷ نفر در حال مشاهده کالا\n🔥 در سبد خرید ۴ نفر قرار دارد\n😍 رضایت کامل خریداران قبلی\n🔥 ارسال فوری برای سفارش امروز\n😍 ۵ خرید موفق در ۲ ساعت اخیر\n🔥 ۷۰٪ موجودی فروش رفته است\n😍 ضمانت ۷ روزه اصالت و بازگشت";
        $social_proof_messages_raw    = Helper::get_option('social_proof_messages', $default_social_proof_messages);
        $social_proof_list            = array_values(array_filter(array_map('trim', explode("\n", (string)$social_proof_messages_raw))));
        ?>
        <style>
        .dakhl-mobile-sticky-cart-wrapper {
            position: fixed !important;
            bottom: 12px !important;
            left: 12px !important;
            right: 12px !important;
            margin: 0 auto !important;
            width: calc(100% - 24px) !important;
            max-width: 480px !important;
            z-index: 999999 !important;
            pointer-events: none !important;
            box-sizing: border-box !important;
            direction: rtl !important;
        }
        .dakhl-mobile-sticky-cart-wrapper .dakhl-mobile-sticky-cart {
            position: relative !important;
            bottom: auto !important;
            left: auto !important;
            right: auto !important;
            margin: 0 !important;
            width: 100% !important;
            max-width: 100% !important;
            box-sizing: border-box !important;
            display: flex !important;
            flex-direction: column !important;
            justify-content: center !important;
            align-items: stretch !important;
            pointer-events: auto !important;
            background: rgba(255, 255, 255, 0.96) !important;
            border: 1px solid rgba(0, 0, 0, 0.08) !important;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.12) !important;
            backdrop-filter: blur(24px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(24px) saturate(180%) !important;
            direction: rtl !important;
            padding: 8px 12px 8px 18px !important;
            border-radius: 30px !important;
            transition: border-radius 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        padding 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        box-shadow 0.55s cubic-bezier(0.16, 1, 0.3, 1) !important;
            overflow: hidden !important;
            z-index: 10 !important;
        }
        .dakhl-mobile-sticky-cart-wrapper .dakhl-mobile-sticky-cart.dakhl-cart-expanded,
        .dakhl-mobile-sticky-cart-wrapper .dakhl-mobile-sticky-cart:has(.dakhl-mobile-sticky-nudge-slot.is-visible) {
            border-radius: 22px !important;
            padding: 10px 12px 10px 16px !important;
            box-shadow: 0 12px 36px rgba(0, 0, 0, 0.16) !important;
        }
        .dakhl-mobile-sticky-cart-main-row {
            display: flex !important;
            flex-direction: row !important;
            flex-wrap: nowrap !important;
            justify-content: space-between !important;
            align-items: center !important;
            gap: 12px !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        /* Mobile Ticker Slot (Inside the Buy Box - Silky Smooth Morphing) */
        .dakhl-mobile-sticky-cart .dakhl-mobile-sticky-nudge-slot {
            position: relative !important;
            width: 100% !important;
            max-width: 100% !important;
            height: 0 !important;
            min-height: 0 !important;
            max-height: 0 !important;
            opacity: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            border-radius: 14px !important;
            overflow: hidden !important;
            pointer-events: none !important;
            box-sizing: border-box !important;
            transform: translateY(-8px) !important;
            transition: max-height 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        height 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        min-height 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        opacity 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                        margin 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        transform 0.55s cubic-bezier(0.16, 1, 0.3, 1) !important;
            will-change: max-height, height, opacity, transform !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-mobile-sticky-nudge-slot.is-visible {
            height: 36px !important;
            min-height: 36px !important;
            max-height: 48px !important;
            opacity: 1 !important;
            margin-bottom: 8px !important;
            pointer-events: auto !important;
            transform: translateY(0) !important;
            transition: max-height 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        height 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        min-height 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        opacity 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                        margin 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                        transform 0.55s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-mobile-sticky-nudge-slot.is-hidden {
            height: 0 !important;
            min-height: 0 !important;
            max-height: 0 !important;
            opacity: 0 !important;
            margin: 0 !important;
            padding: 0 !important;
            border: none !important;
            pointer-events: none !important;
            transform: translateY(-8px) !important;
            transition: max-height 0.48s cubic-bezier(0.16, 1, 0.3, 1),
                        height 0.48s cubic-bezier(0.16, 1, 0.3, 1),
                        min-height 0.48s cubic-bezier(0.16, 1, 0.3, 1),
                        opacity 0.3s ease-out,
                        margin 0.48s cubic-bezier(0.16, 1, 0.3, 1),
                        transform 0.48s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-mobile-sticky-nudge-slot .dakhl-nudge-ticker-wrapper {
            width: 100% !important;
            height: 34px !important;
            min-height: 34px !important;
            max-height: 34px !important;
            border-radius: 14px !important;
            padding: 0 14px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-sizing: border-box !important;
            backdrop-filter: blur(16px) saturate(160%) !important;
            -webkit-backdrop-filter: blur(16px) saturate(160%) !important;
            transform: none !important;
            opacity: 1 !important;
            visibility: visible !important;
            transition: none !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-mobile-sticky-nudge-slot .dakhl-nudge-text {
            font-size: 12px !important;
            font-weight: 700 !important;
            line-height: 1 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            letter-spacing: -0.2px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 6px !important;
            color: inherit !important;
        }
        .dakhl-mobile-sticky-cart .sticky-buy-action {
            flex: 0 0 auto !important;
            text-align: right !important;
            display: flex !important;
            align-items: center !important;
            gap: 6px !important;
        }
        .dakhl-mobile-sticky-cart .sticky-buy-action.has-quantity .dakhl-sticky-add-btn {
            padding: 0 16px !important;
            font-size: 13.5px !important;
            height: 40px !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-stepper {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            flex: 0 0 84px !important;
            width: 84px !important;
            height: 40px !important;
            padding: 2px 4px !important;
            background: #ffffff !important;
            border: 1.5px solid #e2e8f0 !important;
            border-radius: 9999px !important;
            box-sizing: border-box !important;
            transition: all 0.2s ease !important;
            user-select: none !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-stepper:focus-within,
        .dakhl-mobile-sticky-cart .dakhl-product-qty-stepper:hover {
            border-color: #cbd5e1 !important;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05) !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-stepper.is-disabled,
        .dakhl-mobile-sticky-cart.is-out-of-stock .dakhl-product-qty-stepper,
        .dakhl-mobile-sticky-cart:has(.dakhl-sticky-add-btn.out-of-stock) .dakhl-product-qty-stepper,
        .dakhl-mobile-sticky-cart:has(.dakhl-sticky-add-btn[disabled]) .dakhl-product-qty-stepper {
            display: none !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-btn {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            width: 26px !important;
            height: 26px !important;
            padding: 0 !important;
            border: none !important;
            background: transparent !important;
            color: var(--dakhl-btn-cart-bg, #ef4056) !important;
            border-radius: 50% !important;
            cursor: pointer !important;
            transition: all 0.15s ease !important;
            flex-shrink: 0 !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-btn:hover:not([disabled]) {
            background: #fff1f2 !important;
            color: var(--dakhl-btn-cart-hover, #dc2626) !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-btn:active:not([disabled]) {
            transform: scale(0.9) !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-btn[disabled],
        .dakhl-mobile-sticky-cart .dakhl-product-qty-btn.is-disabled {
            color: #cbd5e1 !important;
            cursor: not-allowed !important;
            opacity: 0.45 !important;
            pointer-events: none !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-btn svg {
            display: block !important;
            pointer-events: none !important;
            stroke: currentColor !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-input {
            width: 26px !important;
            height: 100% !important;
            padding: 0 !important;
            margin: 0 !important;
            border: none !important;
            outline: none !important;
            background: transparent !important;
            text-align: center !important;
            font-family: 'Vazirmatn', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
            font-size: 13.5px !important;
            font-weight: 800 !important;
            color: #0f172a !important;
            -moz-appearance: textfield !important;
            box-shadow: none !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-product-qty-input::-webkit-outer-spin-button,
        .dakhl-mobile-sticky-cart .dakhl-product-qty-input::-webkit-inner-spin-button {
            -webkit-appearance: none !important;
            margin: 0 !important;
        }
        @media (max-width: 380px) {
            .dakhl-mobile-sticky-cart .dakhl-product-qty-stepper {
                flex: 0 0 74px !important;
                width: 74px !important;
                height: 38px !important;
            }
            .dakhl-mobile-sticky-cart .dakhl-product-qty-btn {
                width: 22px !important;
                height: 22px !important;
            }
            .dakhl-mobile-sticky-cart .dakhl-product-qty-input {
                width: 22px !important;
                font-size: 12px !important;
            }
            .dakhl-mobile-sticky-cart .sticky-buy-action.has-quantity .dakhl-sticky-add-btn {
                padding: 0 10px !important;
                font-size: 12.5px !important;
                height: 38px !important;
            }
        }
        .dakhl-mobile-sticky-cart .dakhl-sticky-add-btn {
            height: 42px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            margin: 0 !important;
            line-height: 1 !important;
            border-radius: 9999px !important;
            padding: 10px 22px !important;
            font-size: 13.5px !important;
            font-weight: 700 !important;
            background: var(--dakhl-btn-cart-bg, #e11d48) !important;
            background-image: none !important;
            color: var(--dakhl-btn-cart-color, #fff) !important;
            border: none !important;
            white-space: nowrap !important;
            box-shadow: 0 4px 14px -2px color-mix(in srgb, var(--dakhl-btn-cart-bg, #e11d48) 40%, transparent) !important;
            transition: all 0.25s ease !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-sticky-add-btn:hover {
            background: var(--dakhl-btn-cart-hover, #dc2626) !important;
            background-image: none !important;
            color: var(--dakhl-btn-cart-color, #fff) !important;
        }
        .dakhl-mobile-sticky-cart .sticky-buy-price-area {
            flex: 1 1 auto !important;
            min-width: 0 !important;
            text-align: left !important;
            display: flex !important;
            justify-content: flex-end !important;
            align-items: center !important;
            min-height: 42px !important;
            white-space: nowrap !important;
            direction: rtl !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-price-toman {
            display: inline-flex !important;
            flex-direction: column !important;
            align-items: flex-end !important;
            justify-content: center !important;
            direction: rtl !important;
            white-space: nowrap !important;
            flex-shrink: 0 !important;
            line-height: 1 !important;
            margin: 0 !important;
        }
        .dakhl-mobile-sticky-cart .price {
            display: inline-flex !important;
            flex-direction: column !important;
            align-items: flex-end !important;
            justify-content: center !important;
            gap: 2px !important;
            direction: rtl !important;
            line-height: 1.2 !important;
            margin: 0 !important;
            padding: 0 !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-price-old-row {
            display: inline-flex !important;
            align-items: center !important;
            gap: 6px !important;
            direction: rtl !important;
            line-height: 1 !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-discount-badge {
            background: #ef4444 !important;
            color: #ffffff !important;
            padding: 1px 6px !important;
            border-radius: 8px !important;
            font-size: 11px !important;
            font-weight: 700 !important;
            line-height: 1.3 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
        }
        .dakhl-mobile-sticky-cart del {
            color: #64748b !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            text-decoration: line-through !important;
            text-decoration-color: #ef4444 !important;
            text-decoration-thickness: 1.5px !important;
            opacity: 1 !important;
            position: relative !important;
            display: inline-block !important;
            line-height: 1.2 !important;
        }
        .dakhl-mobile-sticky-cart del::after {
            content: "" !important;
            position: absolute !important;
            left: -2px !important;
            right: -2px !important;
            top: 50% !important;
            height: 1.5px !important;
            background: #ef4444 !important;
            transform: translateY(-50%) !important;
            pointer-events: none !important;
        }
        .dakhl-mobile-sticky-cart del .woocommerce-Price-currencySymbol {
            display: none !important;
        }
        .dakhl-mobile-sticky-cart del .woocommerce-Price-amount,
        .dakhl-mobile-sticky-cart del bdi {
            color: #64748b !important;
            font-size: 12px !important;
            font-weight: 500 !important;
            line-height: 1 !important;
            display: inline !important;
        }
        .dakhl-mobile-sticky-cart ins {
            text-decoration: none !important;
            background: none !important;
            display: inline-flex !important;
            align-items: baseline !important;
        }
        .dakhl-mobile-sticky-cart ins,
        .dakhl-mobile-sticky-cart ins .woocommerce-Price-amount,
        .dakhl-mobile-sticky-cart ins bdi,
        .dakhl-mobile-sticky-cart .price > .amount,
        .dakhl-mobile-sticky-cart .price > .amount bdi {
            font-size: 18px !important;
            font-weight: 800 !important;
            color: #0f172a !important;
            display: inline-flex !important;
            align-items: baseline !important;
            white-space: nowrap !important;
            gap: 2px !important;
            line-height: 1 !important;
            text-decoration: none !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-toman-custom,
        .dakhl-mobile-sticky-cart .dakhl-toman-font-badge,
        .dakhl-mobile-sticky-cart .woocommerce-Price-currencySymbol {
            font-size: 18px !important;
            font-weight: 800 !important;
            color: inherit !important;
            display: inline-block !important;
            position: relative !important;
            padding: 0 !important;
            line-height: 1 !important;
            margin-right: 3px !important;
            margin-left: 0 !important;
            white-space: nowrap !important;
            vertical-align: baseline !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-toman-svg-badge svg,
        .dakhl-mobile-sticky-cart svg.dakhl-toman-svg {
            width: 19px !important;
            height: 17.5px !important;
            vertical-align: middle !important;
        }
        .dakhl-mobile-sticky-cart .dakhl-toman-n {
            position: absolute !important;
            top: -8px !important;
            left: 0.5px !important;
            font-size: 0.85em !important;
            font-weight: 800 !important;
            color: inherit !important;
            line-height: 1 !important;
        }
        .dakhl-mobile-sticky-cart.is-call-for-price {
            padding: 8px 10px !important;
        }
        .dakhl-mobile-sticky-cart.is-call-for-price .sticky-buy-action {
            width: 100% !important;
            flex: 1 1 100% !important;
        }
        .dakhl-mobile-sticky-cart.is-call-for-price .dakhl-sticky-add-btn.dakhl-call-for-price-btn {
            width: 100% !important;
            height: 46px !important;
            border-radius: 9999px !important;
            font-size: 14.5px !important;
            font-weight: 700 !important;
            padding: 0 20px !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 8px !important;
            box-sizing: border-box !important;
        }
        .dakhl-mobile-sticky-cart.is-call-for-price .sticky-buy-price-area {
            display: none !important;
        }
        @media (min-width: 769px) {
            .dakhl-mobile-sticky-cart-wrapper,
            .dakhl-mobile-sticky-cart {
                display: none !important;
            }
        }
        body.dakhl-modal-open .dakhl-mobile-sticky-cart-wrapper,
        body.dakhl-sg-modal-open .dakhl-mobile-sticky-cart-wrapper,
        body.dakhl-modal-zoomed .dakhl-mobile-sticky-cart-wrapper,
        body:has(#dakhlGalleryModal.active) .dakhl-mobile-sticky-cart-wrapper,
        body:has(.dakhl-gallery-modal.active) .dakhl-mobile-sticky-cart-wrapper,
        body:has(.dakhl-sg-modal-overlay.is-active) .dakhl-mobile-sticky-cart-wrapper,
        .dakhl-sg-modal-overlay.is-active ~ .dakhl-mobile-sticky-cart-wrapper,
        body.dakhl-modal-open .dakhl-mobile-sticky-cart,
        body.dakhl-sg-modal-open .dakhl-mobile-sticky-cart,
        body.dakhl-modal-zoomed .dakhl-mobile-sticky-cart,
        body:has(#dakhlGalleryModal.active) .dakhl-mobile-sticky-cart,
        body:has(.dakhl-gallery-modal.active) .dakhl-mobile-sticky-cart,
        body:has(.dakhl-sg-modal-overlay.is-active) .dakhl-mobile-sticky-cart,
        .dakhl-sg-modal-overlay.is-active ~ .dakhl-mobile-sticky-cart {
            display: none !important;
            opacity: 0 !important;
            visibility: hidden !important;
            pointer-events: none !important;
        }

        /* Synchronized lift for Size Guide Button */
        @media (max-width: 768px) {
            body.single-product #dakhl-size-guide-floating-btn,
            body.single-product.has-bottom-dock #dakhl-size-guide-floating-btn,
            body.has-mobile-sticky-cart #dakhl-size-guide-floating-btn,
            body:has(.dakhl-mobile-sticky-cart) #dakhl-size-guide-floating-btn {
                bottom: 92px !important;
                left: 16px !important;
                right: auto !important;
                display: inline-flex !important;
                z-index: 9999999 !important;
                transform: translate3d(0, 0, 0) !important;
                transition: transform 0.55s cubic-bezier(0.16, 1, 0.3, 1),
                            max-width 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                            padding 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                            gap 0.45s cubic-bezier(0.16, 1, 0.3, 1),
                            border-radius 0.45s cubic-bezier(0.16, 1, 0.3, 1) !important;
                will-change: transform !important;
            }
            body.single-product.dakhl-mobile-nudge-active #dakhl-size-guide-floating-btn,
            body.single-product:has(.dakhl-cart-expanded) #dakhl-size-guide-floating-btn,
            body.single-product:has(.dakhl-mobile-sticky-nudge-slot.is-visible) #dakhl-size-guide-floating-btn,
            body:has(.dakhl-mobile-sticky-cart.dakhl-cart-expanded) #dakhl-size-guide-floating-btn,
            #dakhl-size-guide-floating-btn.dakhl-nudge-up {
                transform: translate3d(0, -48px, 0) !important;
            }

            /* Out of stock state on Mobile Sticky Cart */
            .dakhl-mobile-sticky-cart.is-out-of-stock .sticky-buy-price-area,
            .dakhl-mobile-sticky-cart:has(.dakhl-sticky-add-btn.out-of-stock) .sticky-buy-price-area {
                display: none !important;
            }
            .dakhl-mobile-sticky-cart.is-out-of-stock .sticky-buy-action,
            .dakhl-mobile-sticky-cart:has(.dakhl-sticky-add-btn.out-of-stock) .sticky-buy-action {
                width: 100% !important;
                flex: 1 1 100% !important;
                text-align: center !important;
            }
            .dakhl-mobile-sticky-cart.is-out-of-stock .dakhl-sticky-add-btn,
            .dakhl-mobile-sticky-cart .dakhl-sticky-add-btn.out-of-stock,
            .dakhl-mobile-sticky-cart .dakhl-sticky-add-btn[disabled] {
                width: 100% !important;
                justify-content: center !important;
                text-align: center !important;
                background: #94a3b8 !important;
                background-image: none !important;
                color: #ffffff !important;
                box-shadow: none !important;
                cursor: not-allowed !important;
                transform: none !important;
                opacity: 0.9 !important;
            }
        }
        </style>

        <div class="dakhl-mobile-sticky-cart-wrapper">
            <div class="dakhl-mobile-sticky-cart<?php echo $is_call_for_price ? ' is-call-for-price' : (!$product->is_in_stock() ? ' is-out-of-stock' : ''); ?>" data-is-call-for-price="<?php echo $is_call_for_price ? '1' : '0'; ?>">
                <?php if (!$is_call_for_price && $product->is_in_stock() && (string) $social_proof_enable === '1' && !empty($social_proof_list)) : ?>
                <!-- Persuasive Nudge Ticker (Inside Mobile Sticky Buy Box Header) -->
                <div class="dakhl-nudge-ticker-slot dakhl-mobile-sticky-nudge-slot is-hidden">
                    <div class="dakhl-nudge-ticker-wrapper"
                         data-duration="<?php echo esc_attr($social_proof_duration); ?>"
                         data-pause-hover="<?php echo esc_attr($social_proof_pause_hover); ?>"
                         data-dynamic-numbers="<?php echo esc_attr($social_proof_dynamic_numbers); ?>"
                         style="background: <?php echo esc_attr($social_proof_bg_color); ?>; border: 1px solid <?php echo esc_attr($social_proof_border_color); ?>; color: <?php echo esc_attr($social_proof_text_color); ?>;">
                        <script type="application/json" class="dakhl-nudge-data"><?php echo wp_json_encode($social_proof_list); ?></script>
                        <span class="dakhl-nudge-text"><?php echo esc_html($social_proof_list[0]); ?></span>
                    </div>
                </div>
                <?php endif; ?>

                <div class="dakhl-mobile-sticky-cart-main-row">
                    <div class="sticky-buy-action<?php echo ($quantity_enable && !$is_sold_individually) ? ' has-quantity' : ''; ?>">
                        <?php if ( $is_call_for_price ) : 
                            $phone_clean = preg_replace('/[^0-9+]/', '', (string)$call_phone);
                            $phone_href  = !empty($phone_clean) ? 'tel:' . esc_attr($phone_clean) : 'javascript:void(0);';
                        ?>
                            <a href="<?php echo $phone_href; ?>" class="dakhl-sticky-add-btn dakhl-call-for-price-btn button alt" <?php if (empty($phone_clean)) echo 'onclick="alert(\'شماره تماس جهت استعلام ثبت نشده است.\'); return false;"'; ?>>
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="dakhl-call-btn-icon"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                                <span><?php echo esc_html($call_btn_text); ?></span>
                            </a>
                        <?php elseif ( $product->is_in_stock() ) : ?>
                            <?php if ( $quantity_enable && !$is_sold_individually ) : ?>
                            <div class="dakhl-product-qty-stepper dakhl-mobile-qty-stepper" data-min="<?php echo esc_attr($min_qty); ?>" data-max="<?php echo esc_attr($max_qty > 0 ? $max_qty : ''); ?>" data-initial-min="<?php echo esc_attr($min_qty); ?>" data-initial-max="<?php echo esc_attr($max_qty > 0 ? $max_qty : ''); ?>" data-step="<?php echo esc_attr($step); ?>">
                                <button type="button" class="dakhl-product-qty-btn dakhl-qty-plus" aria-label="افزایش تعداد"<?php echo ($max_qty > 0 && $current_qty >= $max_qty) ? ' disabled' : ''; ?>>
                                    <svg viewBox="0 0 24 24" width="13" height="13" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                </button>
                                <input type="text" inputmode="numeric" class="dakhl-product-qty-input" value="<?php echo esc_attr($current_qty); ?>" data-value="<?php echo esc_attr($current_qty); ?>" autocomplete="off" aria-label="تعداد محصول">
                                <button type="button" class="dakhl-product-qty-btn dakhl-qty-minus<?php echo ($current_qty <= $min_qty) ? ' is-disabled' : ''; ?>" aria-label="کاهش تعداد"<?php echo ($current_qty <= $min_qty) ? ' disabled' : ''; ?>>
                                    <svg viewBox="0 0 24 24" width="13" height="13" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                                </button>
                            </div>
                            <?php endif; ?>
                            <button type="button" class="dakhl-sticky-add-btn dakhl-custom-add-to-cart-btn button alt" draggable="false" ondragstart="return false;" onselectstart="return false;" style="user-select: none; -webkit-user-select: none; -webkit-user-drag: none;"><span class="dakhl-btn-text" draggable="false" ondragstart="return false;" onselectstart="return false;" style="pointer-events: none; user-select: none; -webkit-user-select: none; -webkit-user-drag: none;"><?php echo esc_html($product->is_type('variable') ? $btn_var_text : $btn_cart_text); ?></span></button>
                        <?php else : ?>
                            <button disabled class="dakhl-sticky-add-btn dakhl-custom-add-to-cart-btn button alt out-of-stock">
                                <span>ناموجود</span>
                            </button>
                        <?php endif; ?>
                    </div>
                    <?php if ( ! $is_call_for_price ) : ?>
                    <div class="sticky-buy-price-area"<?php if (!$product->is_in_stock()) echo ' style="display: none;"'; ?>>
                        <div class="dakhl-price-toman">
                            <?php echo $this->render_buy_box_price_html( $product ); ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    public function custom_single_title() {
        global $post;
        $english_title = get_post_meta($post->ID, '_english_title', true);

        echo '<div class="dakhl-title-wrapper">';
        
        if (!empty($english_title)) {
            echo '<h1 class="product_title entry-title dakhl-main-title dakhl-has-en-title">';
            echo get_the_title();
            echo ' <span class="dakhl-toggle-en-title" style="cursor:pointer; display:inline-flex; align-items:center; justify-content:center; padding: 4px; margin-right: 4px; color: #94a3b8;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="transition: transform 0.3s ease;"><polyline points="6 9 12 15 18 9"></polyline></svg></span>';
            echo '</h1>';
            echo '<div class="dakhl-english-title" style="display: none; transition: all 0.3s ease;">' . esc_html($english_title) . '</div>';
            ?>
        <script>
        (function() {
            function initMobileStickyCartTitle() {
                var toggleBtn = document.querySelector('.dakhl-toggle-en-title');
                var enTitle = document.querySelector('.dakhl-english-title');
                var icon = toggleBtn ? toggleBtn.querySelector('svg') : null;
                if(toggleBtn && enTitle && icon) {
                    if (!toggleBtn.dataset.initialized) {
                        toggleBtn.dataset.initialized = 'true';
                        toggleBtn.addEventListener('click', function() {
                            if (enTitle.style.display === 'none') {
                                enTitle.style.display = 'block';
                                icon.style.transform = 'rotate(180deg)';
                            } else {
                                enTitle.style.display = 'none';
                                icon.style.transform = 'rotate(0deg)';
                            }
                        });
                    }
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initMobileStickyCartTitle);
            } else {
                initMobileStickyCartTitle();
            }
        })();
        </script>
            <?php
        } else {
            echo '<h1 class="product_title entry-title dakhl-main-title">' . get_the_title() . '</h1>';
        }
        
        echo '</div>';
    }

    public function enqueue_dakhl_product_admin_styles() {
        $screen = get_current_screen();
        if ($screen && $screen->id === 'product') {
            ?>
            <style>
                #woocommerce-product-data ul.wc-tabs li.dakhl_options_tab a::before {
                    content: "\f111" !important;
                    font-family: dashicons !important;
                    color: #ec4899 !important;
                }
                .dakhl-product-meta-section {
                    padding: 16px 20px;
                    border-bottom: 1px solid #f1f5f9;
                    background: #ffffff;
                }
                .dakhl-product-meta-section:last-child {
                    border-bottom: none;
                }
                .dakhl-meta-section-title {
                    font-size: 13.5px;
                    font-weight: 700;
                    color: #1e293b;
                    margin: 0 0 12px 0;
                    display: flex;
                    align-items: center;
                    gap: 8px;
                }
                .dakhl-meta-repeater-list {
                    display: flex;
                    flex-direction: column;
                    gap: 8px;
                    margin-bottom: 10px;
                    max-width: 700px;
                }
                .dakhl-meta-repeater-item {
                    display: flex;
                    align-items: center;
                    gap: 8px;
                    background: #f8fafc;
                    padding: 6px 10px;
                    border-radius: 8px;
                    border: 1px solid #e2e8f0;
                }
                .dakhl-meta-repeater-item.is-pro {
                    border-right: 3px solid #10b981;
                }
                .dakhl-meta-repeater-item.is-con {
                    border-right: 3px solid #ef4444;
                }
                .dakhl-meta-repeater-item input[type="text"] {
                    flex: 1;
                    padding: 6px 10px;
                    font-size: 12.5px;
                    border-radius: 6px;
                    border: 1px solid #cbd5e1;
                }
                .dakhl-meta-repeater-btn-del {
                    background: #fee2e2;
                    color: #dc2626;
                    border: none;
                    width: 28px;
                    height: 28px;
                    border-radius: 6px;
                    cursor: pointer;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    font-size: 14px;
                    font-weight: bold;
                    transition: all 0.2s;
                }
                .dakhl-meta-repeater-btn-del:hover {
                    background: #fecaca;
                    color: #b91c1c;
                }
                .dakhl-meta-add-row-btn {
                    display: inline-flex;
                    align-items: center;
                    gap: 6px;
                    padding: 6px 14px;
                    font-size: 12px;
                    font-weight: 600;
                    border-radius: 6px;
                    cursor: pointer;
                    border: 1px solid transparent;
                    transition: all 0.2s;
                }
                .dakhl-meta-add-row-btn.btn-pro {
                    background: #ecfdf5;
                    color: #059669;
                    border-color: #a7f3d0;
                }
                .dakhl-meta-add-row-btn.btn-pro:hover {
                    background: #d1fae5;
                }
                .dakhl-meta-add-row-btn.btn-con {
                    background: #fef2f2;
                    color: #dc2626;
                    border-color: #fecaca;
                }
                .dakhl-meta-add-row-btn.btn-con:hover {
                    background: #fee2e2;
                }
            </style>
            <?php
        }
    }

    public function add_call_for_price_product_type_option($options) {
        $options['dakhl_call_for_price'] = [
            'id'            => '_dakhl_call_for_price',
            'wrapper_class' => 'show_if_simple show_if_variable show_if_grouped show_if_external',
            'label'         => 'استعلام قیمت تلفنی',
            'description'   => 'فعال‌سازی تماس برای استعلام قیمت به جای دکمه سبد خرید و قیمت آنلاین.',
            'default'       => 'no',
        ];
        return $options;
    }

    public static function is_call_for_price($product = null) {
        if (!$product) {
            global $product;
        }
        if (!$product) {
            return false;
        }
        $product_id = is_numeric($product) ? absint($product) : (is_a($product, 'WC_Product') ? $product->get_id() : absint($product));
        if (!$product_id) {
            return false;
        }
        return get_post_meta($product_id, '_dakhl_call_for_price', true) === 'yes';
    }

    public static function get_call_for_price_data($product = null) {
        if (!$product) {
            global $product;
        }
        if (!$product) {
            return [
                'is_active'   => false,
                'phone'       => '',
                'button_text' => 'تماس برای استعلام قیمت',
                'price_text'  => 'تماس بگیرید',
            ];
        }
        $product_id = is_numeric($product) ? absint($product) : (is_a($product, 'WC_Product') ? $product->get_id() : absint($product));
        if (!$product_id) {
            return [
                'is_active'   => false,
                'phone'       => '',
                'button_text' => 'تماس برای استعلام قیمت',
                'price_text'  => 'تماس بگیرید',
            ];
        }

        $is_active = get_post_meta($product_id, '_dakhl_call_for_price', true) === 'yes';

        $phone = get_post_meta($product_id, '_dakhl_call_phone', true);
        if (empty($phone)) {
            $phone = Helper::get_option('call_for_price_default_phone', '');
        }

        $btn_text = get_post_meta($product_id, '_dakhl_call_button_text', true);
        if (empty($btn_text)) {
            $btn_text = Helper::get_option('call_for_price_default_btn_text', 'تماس برای استعلام قیمت');
        }

        $price_text = get_post_meta($product_id, '_dakhl_call_price_text', true);
        if (empty($price_text)) {
            $price_text = Helper::get_option('call_for_price_default_price_text', 'تماس بگیرید');
        }

        return [
            'is_active'   => $is_active,
            'phone'       => $phone,
            'button_text' => $btn_text,
            'price_text'  => $price_text,
        ];
    }

    public function dakhl_call_for_price_is_purchasable($purchasable, $product) {
        if ($product && self::is_call_for_price($product)) {
            if (!is_admin() && ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout()))) {
                return false;
            }
        }
        return $purchasable;
    }

    public function dakhl_call_for_price_add_to_cart_validation($passed, $product_id, $quantity) {
        if (self::is_call_for_price($product_id)) {
            wc_add_notice(__('این محصول فقط از طریق تماس تلفنی قابل استعلام و سفارش است.', 'dakhl'), 'error');
            return false;
        }
        return $passed;
    }

    public function add_dakhl_product_data_tab($tabs) {
        $tabs['dakhl_options'] = [
            'label'    => 'تنظیمات رخسار',
            'target'   => 'dakhl_product_data_panel',
            'class'    => ['show_if_simple', 'show_if_variable', 'show_if_grouped', 'show_if_external'],
            'priority' => 70,
        ];
        return $tabs;
    }

    public function render_dakhl_product_data_panel() {
        global $post;

        $is_wonder_deal      = get_post_meta($post->ID, '_dakhl_is_wonder_deal', true);
        
        $enable_summary      = get_post_meta($post->ID, '_dakhl_enable_review_summary', true);
        if ($enable_summary === '') {
            $enable_summary = 'yes';
        }
        $summary_text        = get_post_meta($post->ID, '_dakhl_review_summary_text', true);
        
        $positive_points     = get_post_meta($post->ID, '_dakhl_positive_points', true);
        $negative_points     = get_post_meta($post->ID, '_dakhl_negative_points', true);

        if (!is_array($positive_points)) {
            $positive_points = !empty($positive_points) ? json_decode($positive_points, true) : [];
        }
        if (!is_array($negative_points)) {
            $negative_points = !empty($negative_points) ? json_decode($negative_points, true) : [];
        }

        $call_for_price  = get_post_meta($post->ID, '_dakhl_call_for_price', true);
        $call_phone      = get_post_meta($post->ID, '_dakhl_call_phone', true);
        $call_btn_text   = get_post_meta($post->ID, '_dakhl_call_button_text', true);
        $call_price_text = get_post_meta($post->ID, '_dakhl_call_price_text', true);

        // Tiered and Wholesale pricing variables
        $enable_tiered   = get_post_meta($post->ID, '_dakhl_enable_tiered_pricing', true);
        $tiered_rules    = class_exists('\Dakhl\Core\DynamicPricing') ? \Dakhl\Core\DynamicPricing::get_product_tiered_rules($post->ID) : [];
        $enable_wholesale= get_post_meta($post->ID, '_dakhl_enable_wholesale_price', true);
        $wholesale_price = get_post_meta($post->ID, '_dakhl_wholesale_price', true);
        $wholesale_min   = get_post_meta($post->ID, '_dakhl_wholesale_min_qty', true);
        $enable_bogo     = get_post_meta($post->ID, '_dakhl_enable_bogo', true);
        $bogo_buy_qty    = get_post_meta($post->ID, '_dakhl_bogo_buy_qty', true);
        $bogo_discount   = get_post_meta($post->ID, '_dakhl_bogo_discount_percent', true);
        ?>
        <div id="dakhl_product_data_panel" class="panel woocommerce_options_panel hidden">
            
            <!-- SECTION 1: PROMOTIONS -->
            <div class="dakhl-product-meta-section">
                <div class="dakhl-meta-section-title">
                    <span style="color: #f59e0b;">★</span>
                    <span>پیشنهاد شگفت‌انگیز رخسار</span>
                </div>
                
                <p class="form-field">
                    <label for="_dakhl_is_wonder_deal">محصول شگفت‌انگیز رخسار:</label>
                    <input type="checkbox" class="checkbox" name="_dakhl_is_wonder_deal" id="_dakhl_is_wonder_deal" value="yes" <?php checked($is_wonder_deal, 'yes'); ?>>
                    <span class="description">علامت‌گذاری این محصول به عنوان پیشنهاد شگفت‌انگیز و ویژه.</span>
                </p>
            </div>

            <!-- SECTION 2: REVIEW SUMMARY & PROS/CONS -->
            <div class="dakhl-product-meta-section">
                <div class="dakhl-meta-section-title">
                    <span style="color: #a855f7;">✦</span>
                    <span>خلاصه دیدگاه‌ها و تحلیل خریداران</span>
                </div>

                <p class="form-field">
                    <label for="_dakhl_enable_review_summary">نمایش خلاصه دیدگاه‌ها:</label>
                    <input type="checkbox" class="checkbox" name="_dakhl_enable_review_summary" id="_dakhl_enable_review_summary" value="yes" <?php checked($enable_summary, 'yes'); ?>>
                    <span class="description">نمایش دکمه و پنجره بازشوی خلاصه دیدگاه‌ها در صفحه این محصول.</span>
                </p>

                <p class="form-field">
                    <label for="_dakhl_review_summary_text">متن تحلیلی خلاصه دیدگاه‌ها:</label>
                    <textarea class="short" style="height: 120px; width: 100%; max-width: 700px;" name="_dakhl_review_summary_text" id="_dakhl_review_summary_text" placeholder="متن خلاصه دیدگاه‌ها و تجربه خریداران را اینجا بنویسید (این متن در پنجره بازشو با انیمیشن تایپ نمایش داده می‌شود)..."><?php echo esc_textarea($summary_text); ?></textarea>
                    <span class="description" style="display: block; margin-top: 4px;">می‌توانید خلاصه نظرات کاربران، کیفیت ساخت، عملکرد و نتیجه‌گیری نهایی را بنویسید.</span>
                </p>

                <!-- Positive Points (Pros) -->
                <div style="margin-top: 15px; margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; font-size: 12.5px; color: #065f46; margin-bottom: 6px;">
                        ✓ نقاط قوت و نکات مثبت (Positive Points):
                    </label>
                    <div id="dakhl-pros-list" class="dakhl-meta-repeater-list">
                        <?php 
                        if (!empty($positive_points) && is_array($positive_points)) {
                            foreach ($positive_points as $pro) {
                                if (trim($pro) === '') continue;
                                ?>
                                <div class="dakhl-meta-repeater-item is-pro">
                                    <input type="text" name="dakhl_pro_items[]" value="<?php echo esc_attr($pro); ?>" placeholder="مثال: طراحی شفاف و زیبا">
                                    <button type="button" class="dakhl-meta-repeater-btn-del" title="حذف">&times;</button>
                                </div>
                                <?php
                            }
                        }
                        ?>
                    </div>
                    <button type="button" id="dakhl-add-pro-btn" class="dakhl-meta-add-row-btn btn-pro">+ افزودن نکته مثبت</button>
                </div>

                <!-- Negative Points (Cons) -->
                <div style="margin-top: 15px; margin-bottom: 20px;">
                    <label style="display: block; font-weight: 700; font-size: 12.5px; color: #991b1b; margin-bottom: 6px;">
                        ✕ نقاط ضعف و نکات منفی (Negative Points):
                    </label>
                    <div id="dakhl-cons-list" class="dakhl-meta-repeater-list">
                        <?php 
                        if (!empty($negative_points) && is_array($negative_points)) {
                            foreach ($negative_points as $con) {
                                if (trim($con) === '') continue;
                                ?>
                                <div class="dakhl-meta-repeater-item is-con">
                                    <input type="text" name="dakhl_con_items[]" value="<?php echo esc_attr($con); ?>" placeholder="مثال: خش‌پذیری سریع">
                                    <button type="button" class="dakhl-meta-repeater-btn-del" title="حذف">&times;</button>
                                </div>
                                <?php
                            }
                        }
                        ?>
                    </div>
                    <button type="button" id="dakhl-add-con-btn" class="dakhl-meta-add-row-btn btn-con">+ افزودن نکته منفی</button>
                </div>
            </div>

            <!-- SECTION 3: CALL FOR PRICE (استعلام قیمت و تماس تلفنی) -->
            <div class="dakhl-product-meta-section" style="border-right: 4px solid #10b981; background: #fafdfb;">
                <div class="dakhl-meta-section-title">
                    <span style="color: #10b981;">📞</span>
                    <span>استعلام قیمت و تماس تلفنی (Call for Price)</span>
                </div>

                <p class="form-field">
                    <label for="_dakhl_call_for_price_tab">فعال‌سازی استعلام تلفنی:</label>
                    <input type="checkbox" class="checkbox" name="_dakhl_call_for_price_tab" id="_dakhl_call_for_price_tab" value="yes" <?php checked($call_for_price, 'yes'); ?>>
                    <span class="description">با فعال‌سازی این گزینه، به جای دکمه افزودن به سبد خرید و قیمت، دکمه تماس با کارشناس جهت استعلام قیمت نمایش داده می‌شود.</span>
                </p>

                <p class="form-field">
                    <label for="_dakhl_call_phone">شماره تماس اختصاصی:</label>
                    <input type="text" class="short" style="direction: ltr; text-align: left;" name="_dakhl_call_phone" id="_dakhl_call_phone" value="<?php echo esc_attr($call_phone); ?>" placeholder="مثال: 09123456789 یا 02188888888">
                    <span class="description">در صورت خالی بودن، از شماره تماس پیش‌فرض در تنظیمات رخسار استفاده می‌شود.</span>
                </p>

                <p class="form-field">
                    <label for="_dakhl_call_button_text">متن دکمه تماس:</label>
                    <input type="text" class="short" name="_dakhl_call_button_text" id="_dakhl_call_button_text" value="<?php echo esc_attr($call_btn_text); ?>" placeholder="پیش‌فرض: تماس برای استعلام قیمت">
                    <span class="description">متنی که روی دکمه تماس در صفحه محصول و نوار چسبان نمایش داده می‌شود.</span>
                </p>

                <p class="form-field">
                    <label for="_dakhl_call_price_text">متن وضعیت قیمت:</label>
                    <input type="text" class="short" name="_dakhl_call_price_text" id="_dakhl_call_price_text" value="<?php echo esc_attr($call_price_text); ?>" placeholder="پیش‌فرض: تماس بگیرید">
                    <span class="description">متنی که به جای قیمت ریالی/تومانی نمایش داده می‌شود (مثال: تماس بگیرید).</span>
                </p>
            </div>

            <!-- SECTION 4: DYNAMIC & TIERED PRICING (قیمت‌گذاری پلکانی و فروش عمده) -->
            <div class="dakhl-product-meta-section" style="border-right: 4px solid #a855f7; background: #faf5ff;">
                <div class="dakhl-meta-section-title">
                    <span style="color: #9333ea;">⚡</span>
                    <span>قیمت‌گذاری پویا و فروش پلکانی (عمده‌فروشی و تخفیف تیراژ)</span>
                </div>

                <!-- 1. Tiered Pricing Switch -->
                <p class="form-field">
                    <label for="_dakhl_enable_tiered_pricing">فعال‌سازی تخفیف پلکانی بر اساس تعداد:</label>
                    <input type="checkbox" class="checkbox" name="_dakhl_enable_tiered_pricing" id="_dakhl_enable_tiered_pricing" value="yes" <?php checked($enable_tiered, 'yes'); ?>>
                    <span class="description">با فعال کردن این گزینه، مشتری با خرید تعداد بیشتر از این محصول، تخفیف پلکانی دریافت می‌کند.</span>
                </p>

                <!-- Tiered Rules Repeater -->
                <div id="dakhl-tiered-rules-wrap" style="margin-top: 15px; margin-bottom: 25px; padding: 14px; background: #ffffff; border-radius: 10px; border: 1px solid #e9d5ff;">
                    <label style="display: block; font-weight: 700; font-size: 13px; color: #581c87; margin-bottom: 10px;">
                        ردیف‌های تخفیف پلکانی (پله‌های خرید):
                    </label>
                    
                    <div id="dakhl-tiered-rules-list" style="display: flex; flex-direction: column; gap: 10px;">
                        <?php 
                        if (!empty($tiered_rules)) :
                            foreach ($tiered_rules as $idx => $rule) :
                                $min_val = isset($rule['min_qty']) ? $rule['min_qty'] : '';
                                $max_val = isset($rule['max_qty']) ? $rule['max_qty'] : '';
                                $disc_t  = isset($rule['discount_type']) ? $rule['discount_type'] : 'percent';
                                $disc_v  = isset($rule['discount_val']) ? $rule['discount_val'] : '';
                                ?>
                                <div class="dakhl-tier-repeater-row" style="display: flex; gap: 10px; align-items: center; background: #f8fafc; padding: 8px 12px; border-radius: 8px; border: 1px solid #e2e8f0;">
                                    <span style="font-size: 12px; font-weight: 700; color: #475569;">حداقل تعداد (از):</span>
                                    <input type="number" name="dakhl_tier_min[]" value="<?php echo esc_attr($min_val); ?>" placeholder="مثلا ۵" style="width: 85px;" min="2">
                                    <span style="font-size: 12px; font-weight: 700; color: #475569;">نوع تخفیف:</span>
                                    <select name="dakhl_tier_type[]" style="width: 120px;">
                                        <option value="percent" <?php selected($disc_t, 'percent'); ?>>درصد (٪)</option>
                                        <option value="fixed" <?php selected($disc_t, 'fixed'); ?>>مبلغ ثابت (تومان)</option>
                                    </select>
                                    <span style="font-size: 12px; font-weight: 700; color: #475569;">مقدار:</span>
                                    <input type="number" step="any" name="dakhl_tier_val[]" value="<?php echo esc_attr($disc_v); ?>" placeholder="مثلا ۱۰" style="width: 100px;">
                                    <button type="button" class="button dakhl-tier-repeater-del" style="color: #ef4444; border-color: #fca5a5; margin-right: auto;">حذف</button>
                                </div>
                                <?php
                            endforeach;
                        endif;
                        ?>
                    </div>

                    <button type="button" id="dakhl-add-tier-btn" class="button" style="margin-top: 10px; background: #f3e8ff; color: #7e22ce; border-color: #d8b4fe; font-weight: 700;">+ افزودن پله جدید تخفیف</button>
                    <p class="description" style="margin-top: 6px;">می‌توانید برای هر بازه تعدادی، درصد یا مبلغ تخفیف مشخصی تعیین کنید.</p>
                </div>

                <!-- 2. Wholesale Partner Price -->
                <div style="border-top: 1px dashed #d8b4fe; padding-top: 15px; margin-top: 15px;">
                    <p class="form-field">
                        <label for="_dakhl_enable_wholesale_price">فعال‌سازی قیمت ویژه همکاران:</label>
                        <input type="checkbox" class="checkbox" name="_dakhl_enable_wholesale_price" id="_dakhl_enable_wholesale_price" value="yes" <?php checked($enable_wholesale, 'yes'); ?>>
                        <span class="description">تعیین قیمت اختصاصی که فقط به کاربران دارای نقش همکار نمایش داده می‌شود.</span>
                    </p>

                    <p class="form-field">
                        <label for="_dakhl_wholesale_price">قیمت همکار (تومان):</label>
                        <input type="number" step="any" class="short" name="_dakhl_wholesale_price" id="_dakhl_wholesale_price" value="<?php echo esc_attr($wholesale_price); ?>" placeholder="مثلا ۴۵۰۰۰۰">
                        <span class="description">این قیمت جایگزین قیمت عادی برای خریداران عمده و همکار می‌شود.</span>
                    </p>

                    <p class="form-field">
                        <label for="_dakhl_wholesale_min_qty">حداقل تیراژ خرید همکار:</label>
                        <input type="number" class="short" name="_dakhl_wholesale_min_qty" id="_dakhl_wholesale_min_qty" value="<?php echo esc_attr($wholesale_min ? $wholesale_min : '1'); ?>" min="1">
                        <span class="description">حداقل تعداد خریدی که همکار باید سفارش دهد تا این قیمت اعمال شود (پیش‌فرض ۱).</span>
                    </p>
                </div>

                <!-- 3. BOGO (Buy One Get One / Bundle) -->
                <div style="border-top: 1px dashed #d8b4fe; padding-top: 15px; margin-top: 15px;">
                    <p class="form-field">
                        <label for="_dakhl_enable_bogo">فعال‌سازی آفر خرید شرطی (یکی بخر دوتا ببر):</label>
                        <input type="checkbox" class="checkbox" name="_dakhl_enable_bogo" id="_dakhl_enable_bogo" value="yes" <?php checked($enable_bogo, 'yes'); ?>>
                        <span class="description">اعمال آفر جذاب خرید چندتایی روی این کالا.</span>
                    </p>

                    <p class="form-field">
                        <label for="_dakhl_bogo_buy_qty">به ازای خرید هر چند عدد؟:</label>
                        <input type="number" class="short" name="_dakhl_bogo_buy_qty" id="_dakhl_bogo_buy_qty" value="<?php echo esc_attr($bogo_buy_qty ? $bogo_buy_qty : '2'); ?>" min="2">
                        <span class="description">مثلا به ازای خرید هر ۲ عدد، قلم بعدی شامل تخفیف می‌شود.</span>
                    </p>

                    <p class="form-field">
                        <label for="_dakhl_bogo_discount_percent">درصد تخفیف قلم هدیه (٪):</label>
                        <input type="number" class="short" name="_dakhl_bogo_discount_percent" id="_dakhl_bogo_discount_percent" value="<?php echo esc_attr($bogo_discount !== '' ? $bogo_discount : '100'); ?>" min="1" max="100">
                        <span class="description">۱۰۰ درصد یعنی کاملاً رایگان (یکی بخر یکی ببر)، ۵۰ یعنی نصف قیمت.</span>
                    </p>
                </div>
            </div>

        </div>

        <script>
        jQuery(document).ready(function($) {
            // Sync header checkbox with tab checkbox
            $('#_dakhl_call_for_price, #_dakhl_call_for_price_tab').on('change', function() {
                var checked = $(this).is(':checked');
                $('#_dakhl_call_for_price, #_dakhl_call_for_price_tab').prop('checked', checked);
            });

            // Add Pro Item
            $('#dakhl-add-pro-btn').on('click', function(e) {
                e.preventDefault();
                var html = '<div class="dakhl-meta-repeater-item is-pro">' +
                           '<input type="text" name="dakhl_pro_items[]" value="" placeholder="مثال: کیفیت ساخت عالی">' +
                           '<button type="button" class="dakhl-meta-repeater-btn-del" title="حذف">&times;</button>' +
                           '</div>';
                $('#dakhl-pros-list').append(html);
            });

            // Add Con Item
            $('#dakhl-add-con-btn').on('click', function(e) {
                e.preventDefault();
                var html = '<div class="dakhl-meta-repeater-item is-con">' +
                           '<input type="text" name="dakhl_con_items[]" value="" placeholder="مثال: قیمت نسبتا بالا">' +
                           '<button type="button" class="dakhl-meta-repeater-btn-del" title="حذف">&times;</button>' +
                           '</div>';
                $('#dakhl-cons-list').append(html);
            });

            // Add Tier Row
            $('#dakhl-add-tier-btn').on('click', function(e) {
                e.preventDefault();
                var html = '<div class="dakhl-tier-repeater-row" style="display: flex; gap: 10px; align-items: center; background: #f8fafc; padding: 8px 12px; border-radius: 8px; border: 1px solid #e2e8f0;">' +
                           '<span style="font-size: 12px; font-weight: 700; color: #475569;">حداقل تعداد (از):</span>' +
                           '<input type="number" name="dakhl_tier_min[]" value="" placeholder="مثلا ۵" style="width: 85px;" min="2">' +
                           '<span style="font-size: 12px; font-weight: 700; color: #475569;">نوع تخفیف:</span>' +
                           '<select name="dakhl_tier_type[]" style="width: 120px;">' +
                           '<option value="percent">درصد (٪)</option>' +
                           '<option value="fixed">مبلغ ثابت (تومان)</option>' +
                           '</select>' +
                           '<span style="font-size: 12px; font-weight: 700; color: #475569;">مقدار:</span>' +
                           '<input type="number" step="any" name="dakhl_tier_val[]" value="" placeholder="مثلا ۱۰" style="width: 100px;">' +
                           '<button type="button" class="button dakhl-tier-repeater-del" style="color: #ef4444; border-color: #fca5a5; margin-right: auto;">حذف</button>' +
                           '</div>';
                $('#dakhl-tiered-rules-list').append(html);
            });

            // Delete Tier Row
            $(document).on('click', '.dakhl-tier-repeater-del', function(e) {
                e.preventDefault();
                $(this).closest('.dakhl-tier-repeater-row').fadeOut(150, function() {
                    $(this).remove();
                });
            });

            // Delete Item
            $(document).on('click', '.dakhl-meta-repeater-btn-del', function(e) {
                e.preventDefault();
                $(this).closest('.dakhl-meta-repeater-item').fadeOut(150, function() {
                    $(this).remove();
                });
            });
        });
        </script>
        <?php
    }

    public function save_dakhl_product_data_fields($post_id) {
        // Dynamic Tiered Pricing
        $enable_tiered = isset($_POST['_dakhl_enable_tiered_pricing']) ? 'yes' : 'no';

        $rules = [];
        if (isset($_POST['dakhl_tier_min']) && is_array($_POST['dakhl_tier_min'])) {
            $mins  = $_POST['dakhl_tier_min'];
            $types = isset($_POST['dakhl_tier_type']) ? $_POST['dakhl_tier_type'] : [];
            $vals  = isset($_POST['dakhl_tier_val']) ? $_POST['dakhl_tier_val'] : [];

            foreach ($mins as $i => $min_val) {
                $min_qty = intval($min_val);
                if ($min_qty >= 1) {
                    $type = isset($types[$i]) && in_array($types[$i], ['percent', 'fixed']) ? $types[$i] : 'percent';
                    $val  = isset($vals[$i]) ? floatval($vals[$i]) : 0;
                    if ($val > 0) {
                        $rules[] = [
                            'min_qty'       => $min_qty,
                            'discount_type' => $type,
                            'discount_val'  => $val,
                        ];
                    }
                }
            }

            // مرتب‌سازی صعودی بر اساس حداقل تعداد
            usort($rules, function($a, $b) {
                return intval($a['min_qty']) - intval($b['min_qty']);
            });
        }
        if (!empty($rules) && $enable_tiered === 'no') {
            $enable_tiered = 'yes';
        }
        update_post_meta($post_id, '_dakhl_enable_tiered_pricing', $enable_tiered);
        update_post_meta($post_id, '_dakhl_tiered_pricing_rules', $rules);

        // Wholesale Price
        $enable_wholesale = isset($_POST['_dakhl_enable_wholesale_price']) ? 'yes' : 'no';
        $ws_price = isset($_POST['_dakhl_wholesale_price']) ? sanitize_text_field($_POST['_dakhl_wholesale_price']) : '';
        if ($enable_wholesale === 'no' && !empty($ws_price) && (float)$ws_price > 0) {
            $enable_wholesale = 'yes';
        }
        update_post_meta($post_id, '_dakhl_enable_wholesale_price', $enable_wholesale);
        update_post_meta($post_id, '_dakhl_wholesale_price', $ws_price);
        if (isset($_POST['_dakhl_wholesale_min_qty'])) {
            update_post_meta($post_id, '_dakhl_wholesale_min_qty', intval($_POST['_dakhl_wholesale_min_qty']));
        }

        // BOGO Offer
        $enable_bogo = isset($_POST['_dakhl_enable_bogo']) ? 'yes' : 'no';
        update_post_meta($post_id, '_dakhl_enable_bogo', $enable_bogo);
        if (isset($_POST['_dakhl_bogo_buy_qty'])) {
            update_post_meta($post_id, '_dakhl_bogo_buy_qty', intval($_POST['_dakhl_bogo_buy_qty']));
        }
        if (isset($_POST['_dakhl_bogo_discount_percent'])) {
            update_post_meta($post_id, '_dakhl_bogo_discount_percent', floatval($_POST['_dakhl_bogo_discount_percent']));
        }
        // Wonder Deal Checkbox
        $is_wonder_deal = isset($_POST['_dakhl_is_wonder_deal']) ? 'yes' : 'no';
        update_post_meta($post_id, '_dakhl_is_wonder_deal', $is_wonder_deal);

        // Call for price
        $call_for_price = (isset($_POST['_dakhl_call_for_price']) || isset($_POST['_dakhl_call_for_price_tab'])) ? 'yes' : 'no';
        update_post_meta($post_id, '_dakhl_call_for_price', $call_for_price);

        if (isset($_POST['_dakhl_call_phone'])) {
            update_post_meta($post_id, '_dakhl_call_phone', sanitize_text_field($_POST['_dakhl_call_phone']));
        }
        if (isset($_POST['_dakhl_call_button_text'])) {
            update_post_meta($post_id, '_dakhl_call_button_text', sanitize_text_field($_POST['_dakhl_call_button_text']));
        }
        if (isset($_POST['_dakhl_call_price_text'])) {
            update_post_meta($post_id, '_dakhl_call_price_text', sanitize_text_field($_POST['_dakhl_call_price_text']));
        }

        // Enable Review Summary Checkbox
        $enable_summary = isset($_POST['_dakhl_enable_review_summary']) ? 'yes' : 'no';
        update_post_meta($post_id, '_dakhl_enable_review_summary', $enable_summary);

        // Review Summary Text
        if (isset($_POST['_dakhl_review_summary_text'])) {
            update_post_meta($post_id, '_dakhl_review_summary_text', wp_kses_post($_POST['_dakhl_review_summary_text']));
        }

        // Positive Points (Pros)
        if (isset($_POST['dakhl_pro_items']) && is_array($_POST['dakhl_pro_items'])) {
            $pros = array_filter(array_map('sanitize_text_field', $_POST['dakhl_pro_items']), function($item) {
                return trim($item) !== '';
            });
            update_post_meta($post_id, '_dakhl_positive_points', array_values($pros));
        } else {
            update_post_meta($post_id, '_dakhl_positive_points', []);
        }

        // Negative Points (Cons)
        if (isset($_POST['dakhl_con_items']) && is_array($_POST['dakhl_con_items'])) {
            $cons = array_filter(array_map('sanitize_text_field', $_POST['dakhl_con_items']), function($item) {
                return trim($item) !== '';
            });
            update_post_meta($post_id, '_dakhl_negative_points', array_values($cons));
        } else {
            update_post_meta($post_id, '_dakhl_negative_points', []);
        }
    }

    public function dakhl_product_stats_row() {
        global $product;
        if ( ! $product ) return;

        $rating_count = $product->get_rating_count();
        $review_count = $product->get_review_count();
        $average      = $product->get_average_rating();

        $persian_digits = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
        $english_digits = array('0', '1', '2', '3', '4', '5', '6', '7', '8', '9');
        $persian_avg = str_replace($english_digits, $persian_digits, number_format((float)$average, 1));
        $persian_count = str_replace($english_digits, $persian_digits, $review_count);

        $enable_summary = get_post_meta($product->get_id(), '_dakhl_enable_review_summary', true);
        $summary_text   = get_post_meta($product->get_id(), '_dakhl_review_summary_text', true);

        echo '<div class="dakhl-product-stats-scroll-row dakhl-mobile-only">';
        
        // Rating Pill (First / Right-most)
        if ( $rating_count >= 0 ) {
            echo '<div class="dakhl-stat-pill dakhl-rating-pill" title="' . esc_attr__('امتیاز محصول', 'dakhl') . '">';
            echo '<span class="dakhl-star-icon" style="display:flex;"><svg width="14" height="14" viewBox="0 0 24 24" fill="#f59e0b" stroke="#f59e0b" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg></span>';
            echo '<span class="dakhl-avg-rating">' . $persian_avg . '</span>';
            echo '<span class="dakhl-rating-count">(' . $persian_count . ')</span>';
            echo '</div>';
        }

        // Reviews Pill
        echo '<div class="dakhl-stat-pill dakhl-reviews-pill" title="' . esc_attr__('مشاهده دیدگاه‌ها', 'dakhl') . '">';
        echo '<span class="dakhl-reviews-text">' . $persian_count . ' دیدگاه</span>';
        echo '<span class="dakhl-chevron-left" style="display:flex;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></span>';
        echo '</div>';
        
        // AI Review Summary Pill (Only if enabled and has text)
        if ($enable_summary !== 'no' && !empty($summary_text)) {
            echo '<div class="dakhl-stat-pill dakhl-ai-summary-pill" title="' . esc_attr__('خلاصه دیدگاه‌های خریداران', 'dakhl') . '">';
            echo '<span class="dakhl-ai-text">خلاصه دیدگاه‌ها</span>';
            echo '<span class="dakhl-sparkle-icon" style="display:flex;"><svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"></path></svg></span>';
            echo '</div>';
        }

        echo '</div>';
    }

    public function dakhl_desktop_trust_and_highlights() {
        global $product;
        if (!$product) return;

        // Ratings and reviews summary for desktop
        $rating_count = $product->get_rating_count();
        $review_count = $product->get_review_count();
        $average      = $product->get_average_rating();
        $persian_digits = array('۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹');
        $english_digits = range(0, 9);
        $persian_avg = str_replace($english_digits, $persian_digits, number_format((float)$average, 1));
        $persian_count = str_replace($english_digits, $persian_digits, $review_count);

        $enable_summary = get_post_meta($product->get_id(), '_dakhl_enable_review_summary', true);
        $summary_text   = get_post_meta($product->get_id(), '_dakhl_review_summary_text', true);
        ?>
        <!-- Desktop Product Meta & Capsules Row -->
        <div class="dakhl-desktop-social-proof dakhl-desktop-only">
            <div class="dakhl-product-stats-scroll-row dakhl-desktop-stats-row">
                <!-- Rating Pill -->
                <?php if ( $rating_count >= 0 ) : ?>
                <div class="dakhl-stat-pill dakhl-rating-pill" title="<?php esc_attr_e('امتیاز محصول', 'dakhl'); ?>">
                    <span class="dakhl-star-icon" style="display:flex;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="#f59e0b" stroke="#f59e0b" stroke-width="1.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    </span>
                    <span class="dakhl-avg-rating"><?php echo $persian_avg; ?></span>
                    <span class="dakhl-rating-count">(<?php echo $persian_count; ?>)</span>
                </div>
                <?php endif; ?>

                <!-- Reviews Pill -->
                <div class="dakhl-stat-pill dakhl-reviews-pill" title="<?php esc_attr_e('مشاهده دیدگاه‌ها', 'dakhl'); ?>">
                    <span class="dakhl-reviews-text"><?php echo $persian_count; ?> دیدگاه</span>
                    <span class="dakhl-chevron-left" style="display:flex;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                    </span>
                </div>

                <!-- AI Review Summary Pill -->
                <?php if ($enable_summary !== 'no' && !empty($summary_text)) : ?>
                <div class="dakhl-stat-pill dakhl-ai-summary-pill" title="<?php esc_attr_e('خلاصه دیدگاه‌های خریداران', 'dakhl'); ?>">
                    <span class="dakhl-ai-text">خلاصه دیدگاه‌ها</span>
                    <span class="dakhl-sparkle-icon" style="display:flex;">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"></path></svg>
                    </span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function dakhl_desktop_size_guide_modal() {
        // Removed per user request
        return;
    }

    public function dakhl_ai_summary_modal() {
        if (!function_exists('is_product') || !is_product()) return;
        global $product;
        if (!$product || !is_a($product, 'WC_Product')) {
            $product_id = get_the_ID();
        } else {
            $product_id = $product->get_id();
        }
        if (!$product_id) return;

        $enable_summary = get_post_meta($product_id, '_dakhl_enable_review_summary', true);
        $summary_text   = get_post_meta($product_id, '_dakhl_review_summary_text', true);
        
        if ($enable_summary === 'no' || empty($summary_text)) {
            return;
        }

        $summary_title      = 'خلاصه دیدگاه‌های خریداران';
        $summary_disclaimer = 'این خلاصه ممکن است دقیق نباشد';
        $positive_points    = get_post_meta($product_id, '_dakhl_positive_points', true);
        $negative_points    = get_post_meta($product_id, '_dakhl_negative_points', true);

        if (!is_array($positive_points)) {
            $positive_points = !empty($positive_points) ? json_decode($positive_points, true) : [];
        }
        if (!is_array($negative_points)) {
            $negative_points = !empty($negative_points) ? json_decode($negative_points, true) : [];
        }
        ?>
        <div class="dakhl-ai-modal-overlay dakhl-unified-modal-overlay" id="aiSummaryModal">
            <div class="dakhl-ai-modal-content dakhl-unified-modal-content">
                <div class="dakhl-unified-modal-handle-bar">
                    <div class="dakhl-unified-modal-handle"></div>
                </div>
                <div class="dakhl-ai-modal-header">
                    <div class="dakhl-ai-modal-icon">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="#ffffff" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"></path></svg>
                    </div>
                    <div class="dakhl-ai-modal-title-box">
                        <div class="title"><?php echo esc_html($summary_title); ?></div>
                    </div>
                    <button class="dakhl-ai-modal-close"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg></button>
                </div>
                <div class="dakhl-ai-modal-body">
                    <div class="dakhl-ai-text-container" id="aiSummaryTextContainer"></div>
                    
                    <?php if (!empty($positive_points) || !empty($negative_points)) : ?>
                    <div class="dakhl-ai-pros-cons" id="aiSummaryProsCons">
                        <?php if (!empty($positive_points) && is_array($positive_points)) : ?>
                            <?php foreach ($positive_points as $pro) : if (empty(trim($pro))) continue; ?>
                                <div class="pro-con-item pro"><span class="icon" style="display:flex;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#22c55e" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span> <?php echo esc_html($pro); ?></div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        <?php if (!empty($negative_points) && is_array($negative_points)) : ?>
                            <?php foreach ($negative_points as $con) : if (empty(trim($con))) continue; ?>
                                <div class="pro-con-item con"><span class="icon" style="display:flex;"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#ef4444" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line></svg></span> <?php echo esc_html($con); ?></div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>

                    <div class="ai-disclaimer"><?php echo esc_html($summary_disclaimer); ?></div>
                </div>
                <div class="dakhl-ai-modal-footer">
                    <span>آیا این خلاصه برایتان مفید بود؟</span>
                    <div class="actions">
                        <button><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 9V5a3 3 0 0 0-3-3l-4 9v11h11.28a2 2 0 0 0 2-1.7l1.38-9a2 2 0 0 0-2-2.3zM7 22H4a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2h3"></path></svg></button>
                        <button><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3zm7-13h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"></path></svg></button>
                    </div>
                </div>
            </div>
        </div>
        <script>
        (function() {
            function initAiSummaryModal() {
                var modal = document.getElementById('aiSummaryModal');
                if (!modal) return;
                var content = modal.querySelector('.dakhl-ai-modal-content');
                var closeBtn = modal.querySelector('.dakhl-ai-modal-close');
                var textContainer = document.getElementById('aiSummaryTextContainer');
                var prosCons = document.getElementById('aiSummaryProsCons');
                
                var fullText = <?php echo json_encode($summary_text); ?>;
                var typeInterval;
                var isGenerated = false;

                function lockScroll() {
                    var scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;
                    if (scrollbarWidth > 0) {
                        document.body.style.paddingRight = scrollbarWidth + 'px';
                    }
                    document.body.classList.add('dakhl-ph-modal-open', 'dakhl-modal-open', 'dakhl-sg-modal-open');
                }

                function unlockScroll() {
                    if (!document.querySelectorAll('.dakhl-unified-modal-overlay.active:not(#aiSummaryModal)').length) {
                        document.body.classList.remove('dakhl-ph-modal-open', 'dakhl-modal-open', 'dakhl-sg-modal-open');
                        document.body.style.paddingRight = '';
                    }
                }

                function closeModal() {
                    modal.classList.remove('active');
                    unlockScroll();
                    if (content) {
                        content.classList.remove('is-dragging');
                        content.style.removeProperty('transform');
                    }
                }

                function openModal(e) {
                    if (e) e.preventDefault();
                    if (!modal) return;
                    if (modal.parentNode !== document.body) {
                        document.body.appendChild(modal);
                    }
                    modal.classList.add('active');
                    lockScroll();
                    
                    if (!isGenerated && textContainer) {
                        textContainer.innerHTML = '';
                        if (prosCons) prosCons.classList.remove('show');
                        
                        var i = 0;
                        clearInterval(typeInterval);
                        typeInterval = setInterval(function() {
                            var char = fullText.charAt(i);
                            if (char === '\n') {
                                textContainer.innerHTML += '<br><br>';
                            } else {
                                textContainer.innerHTML += char;
                            }
                            i++;
                            if (i >= fullText.length) {
                                clearInterval(typeInterval);
                                if (prosCons) prosCons.classList.add('show');
                                isGenerated = true;
                            }
                        }, 10);
                    }
                }

                var openBtns = document.querySelectorAll('.dakhl-ai-summary-pill, #openAiSummaryModal, #dakhlAiSummaryCardBtn');
                openBtns.forEach(function(btn) {
                    btn.addEventListener('click', openModal);
                });
                if (closeBtn) {
                    closeBtn.addEventListener('click', closeModal);
                }
                modal.addEventListener('click', function(e) {
                    if (e.target === modal) {
                        closeModal();
                    }
                });

                // Attach touch drag for mobile bottom sheet
                if (content) {
                    var touchStartY = 0, touchStartX = 0, touchCurrentY = 0, touchStartTime = 0, isDragging = false, dragTarget = null;
                    content.addEventListener('touchstart', function(e) {
                        if (window.innerWidth > 768) return;
                        var touch = e.touches ? e.touches[0] : e;
                        touchStartY = touch.clientY;
                        touchStartX = touch.clientX;
                        touchCurrentY = touch.clientY;
                        touchStartTime = Date.now();
                        dragTarget = e.target;
                        isDragging = false;
                    }, { passive: true });

                    document.addEventListener('touchmove', function(e) {
                        if (!touchStartY || window.innerWidth > 768) return;
                        if (!modal.classList.contains('active')) return;

                        var touch = e.touches ? e.touches[0] : e;
                        touchCurrentY = touch.clientY;
                        var deltaY = touchCurrentY - touchStartY;
                        var deltaX = touch.clientX - touchStartX;

                        if (!isDragging) {
                            if (deltaY < 6) return;
                            if (Math.abs(deltaY) <= Math.abs(deltaX)) return;

                            var target = dragTarget;
                            var isHandleOrHeader = target && target.closest('.dakhl-unified-modal-handle-bar, .dakhl-ai-modal-header');
                            var bodyEl = target && target.closest('.dakhl-ai-modal-body');

                            if (isHandleOrHeader) {
                                isDragging = true;
                            } else if (bodyEl && bodyEl.scrollTop <= 2 && deltaY > 0) {
                                isDragging = true;
                            }

                            if (isDragging) {
                                content.classList.add('is-dragging');
                            }
                        }

                        if (isDragging) {
                            var newTranslate = deltaY;
                            if (newTranslate < 0) {
                                newTranslate = newTranslate * 0.25;
                            }
                            content.style.setProperty('transform', 'translateY(' + newTranslate + 'px)', 'important');
                            if (e.cancelable) e.preventDefault();
                        }
                    }, { passive: false });

                    var handleTouchEnd = function(e) {
                        if (!touchStartY) return;
                        if (isDragging) {
                            isDragging = false;
                            content.classList.remove('is-dragging');
                            void content.offsetHeight;
                            content.style.removeProperty('transform');

                            var deltaY = touchCurrentY - touchStartY;
                            var elapsed = Math.max(1, Date.now() - touchStartTime);
                            var velocity = deltaY / elapsed;

                            if (deltaY > 90 || velocity > 0.38) {
                                closeModal();
                            }
                        }
                        touchStartY = 0;
                        touchStartX = 0;
                        touchCurrentY = 0;
                        dragTarget = null;
                    };

                    document.addEventListener('touchend', handleTouchEnd, { passive: true });
                    document.addEventListener('touchcancel', handleTouchEnd, { passive: true });
                }
            }
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initAiSummaryModal);
            } else {
                initAiSummaryModal();
            }
        })();
        </script>
        <?php
    }

    public function update_cart_badges($fragments) {
        if (!function_exists('WC') || !WC()->cart) return $fragments;
        
        $cart_count = WC()->cart->get_cart_contents_count();
        $cart_url = function_exists('wc_get_cart_url') ? esc_url(wc_get_cart_url()) : '#';
        $icon = class_exists('\Dakhl\Core\Helper') ? \Dakhl\Core\Helper::get_icon('cart') : '';
        $count_fa = class_exists('\Dakhl\Core\Helper') ? \Dakhl\Core\Helper::to_persian_num($cart_count) : $cart_count;
        
        // 1. Desktop Navbar 1 (a.dakhl-cart-btn)
        $badge1 = $cart_count > 0 ? '<span class="dakhl-cart-badge">' . esc_html($count_fa) . '</span>' : '';
        $fragments['a.dakhl-cart-btn'] = '<a href="' . $cart_url . '" class="dakhl-action-circle dakhl-cart-btn">' . $icon . $badge1 . '</a>';
        
        // 2. Desktop Navbar 2 (a.dakhl-cart-btn-glass)
        $badge2 = $cart_count > 0 ? '<span class="dakhl-badge-glass">' . esc_html($count_fa) . '</span>' : '';
        $fragments['a.dakhl-cart-btn-glass'] = '<a href="' . $cart_url . '" class="dakhl-cart-btn-glass">' . $icon . $badge2 . '</a>';
        
        // 3. Single Product Mobile Header (a.dakhl-sp-cart-btn)
        $badge3_display = $cart_count > 0 ? 'display:block;' : 'display:none;';
        $badge3 = '<span class="sp-cart-badge-dot" style="' . $badge3_display . '"></span>';
        $fragments['a.dakhl-sp-cart-btn'] = '<a href="' . $cart_url . '" class="dakhl-sp-cart-btn">' . $icon . $badge3 . '</a>';
        
        // 4. Mobile Nav Badge
        $fragments['span.cart-badge'] = $cart_count > 0 ? '<span class="cart-badge">' . esc_html($count_fa) . '</span>' : '<span class="cart-badge" style="display:none;"></span>';

        // 5. Desktop Pill Cart Button (a.dakhl-cart-btn-pill)
        $badge_pill = $cart_count > 0 ? '<span class="dakhl-cart-badge-dot"></span>' : '';
        $fragments['a.dakhl-cart-btn-pill'] = '<a href="' . $cart_url . '" class="dakhl-cart-btn-pill" title="مشاهده سبد خرید"><span class="dakhl-cart-pill-icon">' . $icon . $badge_pill . '</span><span class="dakhl-cart-pill-title">سبد خرید</span></a>';

        // 6. Header Mini Cart Expanded Panel Inner Content
        ob_start();
        get_template_part('template-parts/header/mini-cart-panel');
        $mini_cart_html = ob_get_clean();
        $fragments['.dakhl-header-cart-expanded-panel-inner'] = '<div class="dakhl-header-cart-expanded-panel-inner">' . $mini_cart_html . '</div>';
        
        // 7. Free Shipping Progress Bar (Cart Page)
        ob_start();
        self::render_free_shipping_progress_bar('cart');
        $fragments['.dakhl-free-shipping-progress-wrap.context-cart'] = ob_get_clean();

        // 8. Free Shipping Progress Bar for Toast Notification
        ob_start();
        self::render_free_shipping_progress_bar('toast');
        $toast_fsp = ob_get_clean();
        $fragments['.dakhl-fsp-toast-fragment'] = '<div class="dakhl-fsp-toast-fragment">' . $toast_fsp . '</div>';

        // 9. Free Shipping Progress Bar for Cross-Sell Modal
        ob_start();
        self::render_free_shipping_progress_bar('cross-sell');
        $cross_sell_fsp = ob_get_clean();
        $fragments['#dakhl-cs-fsp-container'] = '<div class="dakhl-cs-fsp-container" id="dakhl-cs-fsp-container">' . $cross_sell_fsp . '</div>';

        return $fragments;
    }

    public function dakhl_render_toast_fsp_source() {
        echo '<div id="dakhl-fsp-toast-source" class="dakhl-fsp-toast-fragment" style="display:none !important;">';
        self::render_free_shipping_progress_bar('toast');
        echo '</div>';
    }

    public function render_buy_box_price_html( $product ) {
        if ( ! $product ) {
            return '';
        }

        if ( self::is_call_for_price( $product ) ) {
            $call_data = self::get_call_for_price_data( $product );
            $price_text = !empty($call_data['price_text']) ? $call_data['price_text'] : 'تماس بگیرید';
            return '<span class="price dakhl-call-for-price-price-val"><span class="dakhl-call-for-price-badge">' . esc_html($price_text) . '</span></span>';
        }

        $regular_price = null;
        $sale_price    = null;
        $is_on_sale    = false;
        $final_price   = null;

        if ( $product->is_type('variable') ) {
            $children = $product->get_children();
            $min_var = null;
            $min_price = null;

            if ( ! empty( $children ) ) {
                foreach ( $children as $child_id ) {
                    $child = wc_get_product( $child_id );
                    if ( $child && $child->is_purchasable() ) {
                        $c_price = (float) $child->get_price();
                        if ( $min_price === null || $c_price < $min_price ) {
                            $min_price = $c_price;
                            $min_var = $child;
                        }
                    }
                }
            }

            if ( ! $min_var && ! empty( $children ) ) {
                $min_var = wc_get_product( $children[0] );
            }

            if ( $min_var ) {
                $regular_price = (float) $min_var->get_regular_price();
                $sale_price    = (float) $min_var->get_sale_price();
                $is_on_sale    = $min_var->is_on_sale() && $regular_price > $sale_price && $sale_price > 0;
                $final_price   = $min_var->get_price();
            } else {
                $final_price = $product->get_variation_price( 'min', true );
            }

            // Fallback: Check parent product regular and sale prices if variation has no sale price
            if ( ! $is_on_sale ) {
                $p_reg = (float) get_post_meta( $product->get_id(), '_regular_price', true );
                $p_sal = (float) get_post_meta( $product->get_id(), '_sale_price', true );
                if ( $p_reg > $p_sal && $p_sal > 0 ) {
                    $regular_price = $p_reg;
                    $sale_price    = $p_sal;
                    $is_on_sale    = true;
                    $final_price   = $p_sal;
                }
            }
        } else {
            $regular_price = (float) $product->get_regular_price();
            $sale_price    = (float) $product->get_sale_price();
            $is_on_sale    = $product->is_on_sale() && $regular_price > $sale_price && $sale_price > 0;
            $final_price   = $product->get_price();

            // Fallback: Check postmeta if not caught by WC getters
            if ( ! $is_on_sale ) {
                $p_reg = (float) get_post_meta( $product->get_id(), '_regular_price', true );
                $p_sal = (float) get_post_meta( $product->get_id(), '_sale_price', true );
                if ( $p_reg > $p_sal && $p_sal > 0 ) {
                    $regular_price = $p_reg;
                    $sale_price    = $p_sal;
                    $is_on_sale    = true;
                    $final_price   = $p_sal;
                }
            }
        }

        if ( $is_on_sale && $regular_price > 0 ) {
            $percent = round( ( ( $regular_price - $sale_price ) / $regular_price ) * 100 );
            $percent_fa = class_exists('\Dakhl\Core\Helper') ? \Dakhl\Core\Helper::to_persian_num($percent) : $percent;
            $reg_formatted = class_exists('\Dakhl\Core\Helper') ? \Dakhl\Core\Helper::to_persian_num(number_format($regular_price)) : number_format($regular_price);
            
            ob_start();
            ?>
            <span class="price">
                <div class="dakhl-price-old-row">
                    <del><span class="woocommerce-Price-amount amount"><bdi><?php echo esc_html($reg_formatted); ?></bdi></span></del>
                    <span class="dakhl-discount-badge">٪<?php echo esc_html($percent_fa); ?></span>
                </div>
                <ins><?php echo wc_price( $sale_price ); ?></ins>
            </span>
            <?php
            return ob_get_clean();
        } else {
            return '<span class="price">' . wc_price( $final_price ) . '</span>';
        }
    }

    public function dakhl_left_buy_box() {
        if ((string)Helper::get_option('product_desktop_buy_box_enable', '1') !== '1') {
            return;
        }
        global $product;
        $product_id = $product->get_id();
        
        $user_id = get_current_user_id();
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $identifier = $user_id ? 'user_' . $user_id : 'ip_' . $user_ip;
        
        $liked_users = get_post_meta($product_id, '_dakhl_product_liked_users', true);
        if (!is_array($liked_users)) {
            $liked_users = [];
        }
        $has_liked = in_array($identifier, $liked_users);
        $liked_class = $has_liked ? ' liked' : '';
        $guarantees_enable = Helper::get_option('product_guarantees_enable', '1');
        $guarantee_1_text  = Helper::get_option('product_guarantee_1_text', 'ضمانت اصالت و سلامت کالا');
        $guarantee_1_icon  = Helper::get_option('product_guarantee_1_icon', 'fi-sr-shield-check');
        $guarantee_2_text  = Helper::get_option('product_guarantee_2_text', 'بازگشت کالا تا ۷ روز طبق شرایط مرجوعی');
        $guarantee_2_icon  = Helper::get_option('product_guarantee_2_icon', 'fi-sr-undo');
        $btn_cart_text     = Helper::get_option('product_btn_cart_text', 'افزودن به سبد خرید');
        $btn_var_text      = Helper::get_option('product_btn_variable_text', 'انتخاب گزینه‌ها');
        $is_in_stock       = $product->is_in_stock();
        $button_text       = $is_in_stock ? ($product->is_type('variable') ? $btn_var_text : $btn_cart_text) : 'ناموجود';

        $quantity_enable      = (string) Helper::get_option('product_quantity_input_enable', '1') === '1';
        $is_sold_individually = $product->is_sold_individually();
        $min_qty              = apply_filters('woocommerce_quantity_input_min', $product->get_min_purchase_quantity(), $product);
        $max_qty              = apply_filters('woocommerce_quantity_input_max', $product->get_max_purchase_quantity(), $product);
        $step                 = apply_filters('woocommerce_quantity_input_step', 1, $product);

        if (empty($min_qty) || $min_qty < 1) {
            $min_qty = 1;
        }
        if (empty($step) || $step < 1) {
            $step = 1;
        }
        $current_qty = $min_qty;

        $call_data         = self::get_call_for_price_data($product);
        $is_call_for_price = $call_data['is_active'];
        $call_phone        = $call_data['phone'];
        $call_btn_text     = $call_data['button_text'];
        $call_price_text   = $call_data['price_text'];

        // Social Proof / Persuasive Nudges Settings
        $social_proof_enable          = Helper::get_option('social_proof_enable', '1');
        $social_proof_duration        = Helper::get_option('social_proof_duration', '4');
        $social_proof_pause_hover     = Helper::get_option('social_proof_pause_hover', '1');
        $social_proof_dynamic_numbers = Helper::get_option('social_proof_dynamic_numbers', '1');
        $social_proof_bg_color        = Helper::get_option('social_proof_bg_color', 'rgba(254, 242, 242, 0.9)');
        $social_proof_text_color      = Helper::get_option('social_proof_text_color', '#991b1b');
        $social_proof_border_color    = Helper::get_option('social_proof_border_color', 'rgba(254, 202, 202, 0.85)');
        $default_social_proof_messages = "🔥 تنها ۳ عدد در انبار باقیست\n😍 ۷ نفر در حال مشاهده کالا\n🔥 در سبد خرید ۴ نفر قرار دارد\n😍 رضایت کامل خریداران قبلی\n🔥 ارسال فوری برای سفارش امروز\n😍 ۵ خرید موفق در ۲ ساعت اخیر\n🔥 ۷۰٪ موجودی فروش رفته است\n😍 ضمانت ۷ روزه اصالت و بازگشت";
        $social_proof_messages_raw    = Helper::get_option('social_proof_messages', $default_social_proof_messages);
        $social_proof_list            = array_values(array_filter(array_map('trim', explode("\n", (string)$social_proof_messages_raw))));
        ?>
        <div class="dakhl-left-col-wrapper">
            <div class="dakhl-buy-box<?php echo $is_call_for_price ? ' is-call-for-price' : ''; ?>" data-initial-in-stock="<?php echo $is_in_stock ? '1' : '0'; ?>" data-is-call-for-price="<?php echo $is_call_for_price ? '1' : '0'; ?>">
                <!-- Buy Box Top Header: Stock Status + Share & Like -->
                <div class="dakhl-buy-box-header">
                    <?php if ($is_call_for_price) : ?>
                    <div class="dakhl-buy-box-stock-status is-call-for-price">
                        <span class="dakhl-stock-dot"></span>
                        <span class="dakhl-stock-text">استعلام تلفنی موجودی و قیمت</span>
                    </div>
                    <?php else : ?>
                    <div class="dakhl-buy-box-stock-status<?php echo !$is_in_stock ? ' is-out-of-stock' : ''; ?>">
                        <span class="dakhl-stock-dot"></span>
                        <span class="dakhl-stock-text"><?php echo $is_in_stock ? 'موجود در انبار' : 'ناموجود'; ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="dakhl-share-like">
                        <button class="dakhl-icon-btn dakhl-share-btn" title="اشتراک‌گذاری">
                            <svg viewBox="0 0 24 24" width="17" height="17" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg>
                        </button>
                        <button class="dakhl-icon-btn dakhl-like-btn dakhl-product-like-btn<?php echo $liked_class; ?>" data-product-id="<?php echo $product_id; ?>" title="افزودن به علاقه‌مندی‌ها">
                            <svg viewBox="0 0 24 24" width="17" height="17" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
                        </button>
                    </div>
                </div>

                <?php $this->render_buy_box_guarantees(); ?>

                <?php do_action('dakhl_buy_box_before_price', $product); ?>

                <div class="dakhl-buy-box-bottom">
                    <?php if (!$is_call_for_price && $is_in_stock && (string) $social_proof_enable === '1' && !empty($social_proof_list)) : ?>
                    <!-- Persuasive Nudge Ticker (Above Price Row) -->
                    <div class="dakhl-nudge-ticker-slot">
                        <div class="dakhl-nudge-ticker-wrapper"
                             data-duration="<?php echo esc_attr($social_proof_duration); ?>"
                             data-pause-hover="<?php echo esc_attr($social_proof_pause_hover); ?>"
                             data-dynamic-numbers="<?php echo esc_attr($social_proof_dynamic_numbers); ?>"
                             style="background: <?php echo esc_attr($social_proof_bg_color); ?>; border: 1px solid <?php echo esc_attr($social_proof_border_color); ?>; color: <?php echo esc_attr($social_proof_text_color); ?>;">
                            <script type="application/json" class="dakhl-nudge-data"><?php echo wp_json_encode($social_proof_list); ?></script>
                            <span class="dakhl-nudge-text"><?php echo esc_html($social_proof_list[0]); ?></span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <!-- Price Row with label on right, price on left -->
                    <div class="dakhl-buy-box-price-row"<?php if (!$is_in_stock && !$is_call_for_price) echo ' style="display: none;"'; ?>>
                        <span class="dakhl-price-label">قیمت کالا:</span>
                        <div class="dakhl-buy-box-price">
                            <?php echo $this->render_buy_box_price_html( $product ); ?>
                        </div>
                    </div>

                    <!-- Add to Cart or Call for Price Button -->
                    <?php if ( $is_call_for_price ) : 
                        $phone_clean = preg_replace('/[^0-9+]/', '', (string)$call_phone);
                        $phone_href  = !empty($phone_clean) ? 'tel:' . esc_attr($phone_clean) : 'javascript:void(0);';
                    ?>
                    <a href="<?php echo $phone_href; ?>" class="dakhl-call-for-price-btn button alt" <?php if (empty($phone_clean)) echo 'onclick="alert(\'شماره تماس جهت استعلام ثبت نشده است.\'); return false;"'; ?>>
                        <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="dakhl-call-btn-icon"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                        <span><?php echo esc_html($call_btn_text); ?></span>
                    </a>
                    <?php elseif ( $is_in_stock ) : ?>
                    <div class="dakhl-buy-box-actions<?php echo ($quantity_enable && !$is_sold_individually) ? ' has-quantity' : ''; ?>">
                        <?php if ( $quantity_enable && !$is_sold_individually ) : ?>
                        <div class="dakhl-product-qty-stepper" data-min="<?php echo esc_attr($min_qty); ?>" data-max="<?php echo esc_attr($max_qty > 0 ? $max_qty : ''); ?>" data-initial-min="<?php echo esc_attr($min_qty); ?>" data-initial-max="<?php echo esc_attr($max_qty > 0 ? $max_qty : ''); ?>" data-step="<?php echo esc_attr($step); ?>">
                            <button type="button" class="dakhl-product-qty-btn dakhl-qty-plus" aria-label="افزایش تعداد"<?php echo ($max_qty > 0 && $current_qty >= $max_qty) ? ' disabled' : ''; ?>>
                                <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            </button>
                            <input type="text" inputmode="numeric" class="dakhl-product-qty-input" value="<?php echo esc_attr($current_qty); ?>" data-value="<?php echo esc_attr($current_qty); ?>" autocomplete="off" aria-label="تعداد محصول">
                            <button type="button" class="dakhl-product-qty-btn dakhl-qty-minus<?php echo ($current_qty <= $min_qty) ? ' is-disabled' : ''; ?>" aria-label="کاهش تعداد"<?php echo ($current_qty <= $min_qty) ? ' disabled' : ''; ?>>
                                <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><line x1="5" y1="12" x2="19" y2="12"></line></svg>
                            </button>
                        </div>
                        <?php endif; ?>
                        <button type="button" class="dakhl-custom-add-to-cart-btn button alt" draggable="false" ondragstart="return false;" onselectstart="return false;" style="user-select: none; -webkit-user-select: none; -webkit-user-drag: none;">
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="dakhl-cart-btn-icon" draggable="false" style="pointer-events: none; user-select: none; -webkit-user-drag: none;"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                            <span class="dakhl-btn-text" draggable="false" ondragstart="return false;" onselectstart="return false;" style="pointer-events: none; user-select: none; -webkit-user-select: none; -webkit-user-drag: none;"><?php echo esc_html($button_text); ?></span>
                        </button>
                    </div>
                    <?php else : ?>
                    <button disabled class="dakhl-custom-add-to-cart-btn button alt out-of-stock">
                        <span>ناموجود</span>
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php do_action('dakhl_after_buy_box'); ?>
        </div>
        <?php
    }

    public function dakhl_product_body_classes($classes) {
        if (is_singular('product')) {
            global $product;
            if (!is_a($product, 'WC_Product')) {
                $product = function_exists('wc_get_product') ? wc_get_product(get_the_ID()) : null;
            }
            if ($product && is_a($product, 'WC_Product')) {
                if (!$product->is_in_stock()) {
                    $classes[] = 'dakhl-product-out-of-stock';
                }
                if (self::is_call_for_price($product)) {
                    $classes[] = 'dakhl-product-call-for-price';
                }
            }
            if ((string)Helper::get_option('product_desktop_buy_box_enable', '1') !== '1') {
                $classes[] = 'dakhl-no-desktop-buy-box';
            }
        }
        return $classes;
    }

    public function dakhl_middle_col_start() {
        echo '<div class="dakhl-middle-col-wrapper">';
    }

    public function dakhl_wonder_deal_banner() {
        global $product;
        if (!$product || self::is_call_for_price($product)) return;
        
        $product_id = $product->get_id();
        $is_wonder_deal = get_post_meta($product_id, '_dakhl_is_wonder_deal', true);
        $is_on_sale     = $product->is_on_sale();
        
        if ($is_wonder_deal !== 'yes' && !$is_on_sale) return;
        
        // Generate a consistent random percentage based on product ID (45-85%)
        $seed = abs(crc32('wonder_' . $product_id));
        $sold_percent = ($seed % 41) + 45; // 45 to 85
        
        // Convert to Persian
        $sold_percent_fa = class_exists('\Dakhl\Core\Helper') ? \Dakhl\Core\Helper::to_persian_num($sold_percent) : $sold_percent;
        
        // End time calculation
        $end_timestamp = null;
        $now_ts = current_time('timestamp');

        if ($product->is_type('variable')) {
            $children = $product->get_children();
            $future_dates = [];
            foreach ($children as $child_id) {
                $child = wc_get_product($child_id);
                if ($child && $child->is_on_sale()) {
                    $date_to = $child->get_date_on_sale_to();
                    if ($date_to) {
                        $ts = $date_to->getTimestamp();
                        if ($ts > $now_ts) {
                            $future_dates[] = $ts;
                        }
                    }
                }
            }
            if (!empty($future_dates)) {
                $end_timestamp = min($future_dates);
            }
        } else {
            $date_to = $product->get_date_on_sale_to();
            if ($date_to) {
                $ts = $date_to->getTimestamp();
                if ($ts > $now_ts) {
                    $end_timestamp = $ts;
                }
            }
        }

        // Fallback: end of current day (23:59:59) in Tehran timezone
        if (!$end_timestamp) {
            $tz = new \DateTimeZone('Asia/Tehran');
            $now = new \DateTime('now', $tz);
            $end = clone $now;
            $end->setTime(23, 59, 59);
            $end_timestamp = $end->getTimestamp();
        }
        
        ?>
        <div class="dakhl-wonder-banner" data-end-time="<?php echo esc_attr($end_timestamp); ?>" style="--sold-percent: <?php echo esc_attr($sold_percent); ?>%;">
            <div class="dakhl-wonder-top-track"></div>
            <div class="dakhl-wonder-stroke-active" style="width: <?php echo esc_attr($sold_percent); ?>%">
                <div class="dakhl-wonder-stroke-line"></div>
            </div>
            <div class="dakhl-wonder-right">
                <span class="dakhl-wonder-title">پیشنهاد شگفت‌انگیز</span>
                <span class="dakhl-wonder-mobile-badge"><?php echo $sold_percent_fa; ?>٪ فروش رفته</span>
            </div>
            <div class="dakhl-wonder-center">
                <span class="dakhl-wonder-progress-text"><strong><?php echo $sold_percent_fa; ?>%</strong> فروش رفته</span>
                <div class="dakhl-wonder-progress-bar">
                    <div class="dakhl-wonder-progress-fill" style="width: <?php echo esc_attr($sold_percent); ?>%"></div>
                </div>
            </div>
            <div class="dakhl-wonder-sep"></div>
            <div class="dakhl-wonder-left">
                <svg class="dakhl-wonder-clock-icon" viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <circle cx="12" cy="12" r="10"></circle>
                    <polyline points="12 6 12 12 16 14"></polyline>
                </svg>
                <div class="dakhl-wonder-timer">
                    <span class="wt-h">۰۰</span> : <span class="wt-m">۰۰</span> : <span class="wt-s">۰۰</span>
                </div>
            </div>
        </div>
        <div class="dakhl-wonder-white-card-top">
            <div class="dakhl-wonder-handle-bar"></div>
        </div>
        <?php
    }

    /**
     * Parse Shamsi (Jalali) or Gregorian date string to Unix timestamp
     */
    public function dakhl_parse_sale_date_to_timestamp( $date_str, $time_suffix = '23:59:59' ) {
        if ( empty( $date_str ) || ! is_string( $date_str ) ) {
            return null;
        }

        // Convert Persian/Arabic digits to English
        $date_str = strtr( trim( $date_str ), [
            '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
            '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
            '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
            '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        ] );

        $tz = function_exists('wp_timezone') ? wp_timezone() : new \DateTimeZone('Asia/Tehran');

        // Match YYYY-MM-DD or YYYY/MM/DD
        if ( preg_match( '/^(\d{4})[-\/](\d{1,2})[-\/](\d{1,2})/', $date_str, $matches ) ) {
            $year  = (int) $matches[1];
            $month = (int) $matches[2];
            $day   = (int) $matches[3];

            // If year is in Shamsi range (1300 - 1500)
            if ( $year >= 1300 && $year <= 1500 ) {
                if ( class_exists( '\Morilog\Jalali\Jalalian' ) ) {
                    try {
                        $jDate = \Morilog\Jalali\Jalalian::fromFormat( 'Y-m-d', sprintf( '%04d-%02d-%02d', $year, $month, $day ) );
                        $carbon = $jDate->toCarbon();
                        $dt = new \DateTime( $carbon->format( 'Y-m-d' ) . ' ' . $time_suffix, $tz );
                        return $dt->getTimestamp();
                    } catch ( \Exception $e ) {
                        // Fallback below
                    }
                }
            } else if ( $year >= 2000 ) {
                // Gregorian date
                try {
                    $dt = new \DateTime( sprintf( '%04d-%02d-%02d %s', $year, $month, $day, $time_suffix ), $tz );
                    return $dt->getTimestamp();
                } catch ( \Exception $e ) {
                }
            }
        }

        try {
            $dt = new \DateTime( $date_str . ' ' . $time_suffix, $tz );
            return $dt->getTimestamp();
        } catch ( \Exception $e ) {
            return strtotime( $date_str . ' ' . $time_suffix );
        }
    }

    /**
     * Intercept and properly convert Shamsi sale dates when saving variations in admin
     */
    public function dakhl_fix_variation_sale_dates( $variation_or_id, $i = 0 ) {
        if ( $variation_or_id instanceof \WC_Product_Variation ) {
            $variation = $variation_or_id;
            $var_id    = $variation->get_id();
        } else {
            $var_id    = absint( $variation_or_id );
            $variation = wc_get_product( $var_id );
        }

        if ( ! $variation ) {
            return;
        }

        $idx = $i;
        if ( isset( $_POST['variable_post_id'] ) && is_array( $_POST['variable_post_id'] ) ) {
            $found = array_search( (string) $var_id, array_map( 'strval', $_POST['variable_post_id'] ), true );
            if ( $found !== false ) {
                $idx = $found;
            }
        }

        if ( isset( $_POST['variable_sale_price_dates_from'][ $idx ] ) ) {
            $from_raw = wc_clean( wp_unslash( $_POST['variable_sale_price_dates_from'][ $idx ] ) );
            if ( ! empty( $from_raw ) ) {
                $from_ts = $this->dakhl_parse_sale_date_to_timestamp( $from_raw, '00:00:00' );
                if ( $from_ts ) {
                    $variation->set_date_on_sale_from( $from_ts );
                    update_post_meta( $var_id, '_sale_price_dates_from', $from_ts );
                }
            } else {
                $variation->set_date_on_sale_from( null );
                delete_post_meta( $var_id, '_sale_price_dates_from' );
            }
        }

        if ( isset( $_POST['variable_sale_price_dates_to'][ $idx ] ) ) {
            $to_raw = wc_clean( wp_unslash( $_POST['variable_sale_price_dates_to'][ $idx ] ) );
            if ( ! empty( $to_raw ) ) {
                $to_ts = $this->dakhl_parse_sale_date_to_timestamp( $to_raw, '23:59:59' );
                if ( $to_ts ) {
                    $variation->set_date_on_sale_to( $to_ts );
                    update_post_meta( $var_id, '_sale_price_dates_to', $to_ts );
                }
            } else {
                $variation->set_date_on_sale_to( null );
                delete_post_meta( $var_id, '_sale_price_dates_to' );
            }
        }
    }

    /**
     * Fallback to ensure variation postmeta dates are correctly saved after variation save
     */
    public function dakhl_save_product_variation_dates( $variation_id, $i = 0 ) {
        $idx = $i;
        if ( isset( $_POST['variable_post_id'] ) && is_array( $_POST['variable_post_id'] ) ) {
            $found = array_search( (string) $variation_id, array_map( 'strval', $_POST['variable_post_id'] ), true );
            if ( $found !== false ) {
                $idx = $found;
            }
        }

        $needs_meta_clean = false;

        if ( isset( $_POST['variable_sale_price_dates_from'][ $idx ] ) ) {
            $from_raw = wc_clean( wp_unslash( $_POST['variable_sale_price_dates_from'][ $idx ] ) );
            if ( ! empty( $from_raw ) ) {
                $from_ts = $this->dakhl_parse_sale_date_to_timestamp( $from_raw, '00:00:00' );
                if ( $from_ts ) {
                    update_post_meta( $variation_id, '_sale_price_dates_from', $from_ts );
                }
            } else {
                delete_post_meta( $variation_id, '_sale_price_dates_from' );
            }
            $needs_meta_clean = true;
        }

        if ( isset( $_POST['variable_sale_price_dates_to'][ $idx ] ) ) {
            $to_raw = wc_clean( wp_unslash( $_POST['variable_sale_price_dates_to'][ $idx ] ) );
            if ( ! empty( $to_raw ) ) {
                $to_ts = $this->dakhl_parse_sale_date_to_timestamp( $to_raw, '23:59:59' );
                if ( $to_ts ) {
                    update_post_meta( $variation_id, '_sale_price_dates_to', $to_ts );
                }
            } else {
                delete_post_meta( $variation_id, '_sale_price_dates_to' );
            }
            $needs_meta_clean = true;
        }

        if ( $needs_meta_clean ) {
            clean_post_cache( $variation_id );
            \WC_Cache_Helper::invalidate_cache_group( 'products' );
        }
    }

    /**
     * Intercept AJAX save for variations to ensure correct timezone timestamps
     */
    public function dakhl_ajax_save_variation_dates( $product_id ) {
        if ( ! isset( $_POST['variable_post_id'] ) || ! is_array( $_POST['variable_post_id'] ) ) {
            return;
        }

        foreach ( $_POST['variable_post_id'] as $idx => $var_id_raw ) {
            $var_id = absint( $var_id_raw );
            if ( ! $var_id ) {
                continue;
            }

            if ( isset( $_POST['variable_sale_price_dates_from'][ $idx ] ) ) {
                $from_raw = wc_clean( wp_unslash( $_POST['variable_sale_price_dates_from'][ $idx ] ) );
                if ( ! empty( $from_raw ) ) {
                    $from_ts = $this->dakhl_parse_sale_date_to_timestamp( $from_raw, '00:00:00' );
                    if ( $from_ts ) {
                        update_post_meta( $var_id, '_sale_price_dates_from', $from_ts );
                    }
                } else {
                    delete_post_meta( $var_id, '_sale_price_dates_from' );
                }
            }

            if ( isset( $_POST['variable_sale_price_dates_to'][ $idx ] ) ) {
                $to_raw = wc_clean( wp_unslash( $_POST['variable_sale_price_dates_to'][ $idx ] ) );
                if ( ! empty( $to_raw ) ) {
                    $to_ts = $this->dakhl_parse_sale_date_to_timestamp( $to_raw, '23:59:59' );
                    if ( $to_ts ) {
                        update_post_meta( $var_id, '_sale_price_dates_to', $to_ts );
                    }
                } else {
                    delete_post_meta( $var_id, '_sale_price_dates_to' );
                }
            }

            clean_post_cache( $var_id );
        }
        \WC_Cache_Helper::invalidate_cache_group( 'products' );
    }

    /**
     * Intercept and properly convert Shamsi sale dates when saving simple products in admin
     */
    public function dakhl_fix_product_sale_dates( $product_id ) {
        $product = wc_get_product( $product_id );
        if ( ! $product || $product->is_type( 'variable' ) ) {
            return;
        }

        $needs_save = false;

        if ( isset( $_POST['_sale_price_dates_from'] ) ) {
            $from_raw = wc_clean( wp_unslash( $_POST['_sale_price_dates_from'] ) );
            if ( ! empty( $from_raw ) ) {
                $from_ts = $this->dakhl_parse_sale_date_to_timestamp( $from_raw, '00:00:00' );
                if ( $from_ts ) {
                    $product->set_date_on_sale_from( $from_ts );
                    update_post_meta( $product_id, '_sale_price_dates_from', $from_ts );
                    $needs_save = true;
                }
            } else {
                $product->set_date_on_sale_from( null );
                delete_post_meta( $product_id, '_sale_price_dates_from' );
                $needs_save = true;
            }
        }

        if ( isset( $_POST['_sale_price_dates_to'] ) ) {
            $to_raw = wc_clean( wp_unslash( $_POST['_sale_price_dates_to'] ) );
            if ( ! empty( $to_raw ) ) {
                $to_ts = $this->dakhl_parse_sale_date_to_timestamp( $to_raw, '23:59:59' );
                if ( $to_ts ) {
                    $product->set_date_on_sale_to( $to_ts );
                    update_post_meta( $product_id, '_sale_price_dates_to', $to_ts );
                    $needs_save = true;
                }
            } else {
                $product->set_date_on_sale_to( null );
                delete_post_meta( $product_id, '_sale_price_dates_to' );
                $needs_save = true;
            }
        }

        if ( $needs_save ) {
            $product->save();
        }
    }

    /**
     * Admin Footer fix script to trigger WooCommerce variation change detection when using Persian Datepicker
     */
    public function dakhl_admin_product_variation_fix_script() {
        $screen = function_exists('get_current_screen') ? get_current_screen() : null;
        if ( ! $screen || $screen->id !== 'product' ) {
            return;
        }
        ?>
        <script type="text/javascript">
        jQuery(function($) {
            // When any date is selected in the Persian datepicker for variation sale dates
            $(document).on('click', '.pwt-datepicker-container td, .datepicker-plot-area td', function() {
                setTimeout(function() {
                    $('input.sale_price_dates_from, input.sale_price_dates_to, input[name*="variable_sale_price_dates"]').each(function() {
                        var $input = $(this);
                        var $row = $input.closest('.woocommerce_variation');
                        if ($row.length) {
                            $row.addClass('variation-needs-update');
                            $('button.save-variation-changes').prop('disabled', false);
                        }
                        $input.trigger('change').trigger('input');
                    });
                }, 80);
            });

            // Direct input / change listener on sale dates
            $(document).on('change input', 'input.sale_price_dates_from, input.sale_price_dates_to, input[name*="variable_sale_price_dates"]', function() {
                var $row = $(this).closest('.woocommerce_variation');
                if ($row.length) {
                    $row.addClass('variation-needs-update');
                    $('button.save-variation-changes').prop('disabled', false);
                }
            });

            // On form #post submit (e.g. clicking the main "بروزرسانی" button),
            // ensure any variation that has sale dates is marked as needing update
            $('form#post').on('submit', function() {
                $('input.sale_price_dates_from, input.sale_price_dates_to, input[name*="variable_sale_price_dates"]').each(function() {
                    var $row = $(this).closest('.woocommerce_variation');
                    if ($row.length && $(this).val()) {
                        $row.addClass('variation-needs-update');
                    }
                });
            });
        });
        </script>
        <?php
    }

    /**
     * Pass sale end timestamp and discount percent in variation JSON for frontend JS
     */
    public function dakhl_add_variation_sale_data( $data, $product, $variation ) {
        $date_to = $variation->get_date_on_sale_to();
        if ( $date_to ) {
            $data['dakhl_end_time'] = $date_to->getTimestamp();
        } else if ( $variation->is_on_sale() ) {
            $tz = new \DateTimeZone('Asia/Tehran');
            $now = new \DateTime('now', $tz);
            $end = clone $now;
            $end->setTime(23, 59, 59);
            $data['dakhl_end_time'] = $end->getTimestamp();
        } else {
            $p_date_to = $product->get_date_on_sale_to();
            if ( $p_date_to ) {
                $data['dakhl_end_time'] = $p_date_to->getTimestamp();
            } else if ( get_post_meta($product->get_id(), '_dakhl_is_wonder_deal', true) === 'yes' ) {
                $tz = new \DateTimeZone('Asia/Tehran');
                $now = new \DateTime('now', $tz);
                $end = clone $now;
                $end->setTime(23, 59, 59);
                $data['dakhl_end_time'] = $end->getTimestamp();
            } else {
                $data['dakhl_end_time'] = 0;
            }
        }

        $reg = (float) $variation->get_regular_price();
        $sal = (float) $variation->get_sale_price();
        if ( $variation->is_on_sale() && $reg > $sal && $sal > 0 ) {
            $data['dakhl_discount_percent'] = round( ( ( $reg - $sal ) / $reg ) * 100 );
        } else {
            $p_reg = (float) get_post_meta( $product->get_id(), '_regular_price', true );
            $p_sal = (float) get_post_meta( $product->get_id(), '_sale_price', true );
            if ( $p_reg > $p_sal && $p_sal > 0 ) {
                $data['display_regular_price']  = $p_reg;
                $data['display_price']          = $p_sal;
                $data['price_html']             = wc_format_sale_price( $p_reg, $p_sal );
                $data['dakhl_discount_percent'] = round( ( ( $p_reg - $p_sal ) / $p_reg ) * 100 );
            } else {
                $data['dakhl_discount_percent'] = 0;
            }
        }

        return $data;
    }

    public function dakhl_middle_col_brand() {
        global $product;
        if ( ! $product ) {
            return;
        }
        $product_id = $product->get_id();
        
        // Try to get brands
        $brand_terms = array();
        $brand_taxonomies = array( 'product_brand', 'pwb-brand', 'yith_product_brand', 'pa_brand' );
        foreach ( $brand_taxonomies as $btax ) {
            if ( taxonomy_exists( $btax ) ) {
                $terms = get_the_terms( $product_id, $btax );
                if ( ! empty( $terms ) && ! is_wp_error( $terms ) ) {
                    $brand_terms = $terms;
                    break;
                }
            }
        }
        
        $user_id = get_current_user_id();
        $user_ip = $_SERVER['REMOTE_ADDR'];
        $identifier = $user_id ? 'user_' . $user_id : 'ip_' . $user_ip;
        
        $liked_users = get_post_meta($product_id, '_dakhl_product_liked_users', true);
        if (!is_array($liked_users)) {
            $liked_users = [];
        }
        $has_liked = in_array($identifier, $liked_users);
        $liked_class = $has_liked ? ' liked' : '';

        $sku = $product->get_sku();
        $has_brand = ! empty( $brand_terms );
        $has_sku   = ! empty( $sku );
        $has_desktop_content = $has_brand || $has_sku;
        $top_row_class = 'dakhl-mobile-card-top-row' . ( ! $has_desktop_content ? ' dakhl-no-desktop-content' : '' );

        echo '<div class="' . esc_attr( $top_row_class ) . '">';
        
        // Output Brand
        if ( $has_brand ) {
            echo '<div class="dakhl-top-row-item dakhl-brand-item">';
            if ( count( $brand_terms ) === 1 ) {
                $b_term = reset( $brand_terms );
                $brand_link = get_term_link( $b_term );
                if ( is_wp_error( $brand_link ) || empty( $brand_link ) ) {
                    $shop_url = wc_get_page_permalink( 'shop' );
                    if ( $b_term->taxonomy === 'pa_brand' ) {
                        $brand_link = add_query_arg( 'filter_brand', $b_term->slug, $shop_url );
                    } else {
                        $brand_link = add_query_arg( $b_term->taxonomy, $b_term->slug, $shop_url );
                    }
                }
                echo '<a href="' . esc_url( $brand_link ) . '" class="dakhl-product-brand-title" title="' . esc_attr( $b_term->name ) . '">';
                echo '<span class="dakhl-brand-lbl">برند:</span> <span class="dakhl-brand-name">' . esc_html( $b_term->name ) . '</span>';
                echo '</a>';
            } else {
                $brand_links = array();
                foreach ( $brand_terms as $b_term ) {
                    $b_link = get_term_link( $b_term );
                    if ( is_wp_error( $b_link ) || empty( $b_link ) ) {
                        $shop_url = wc_get_page_permalink( 'shop' );
                        if ( $b_term->taxonomy === 'pa_brand' ) {
                            $b_link = add_query_arg( 'filter_brand', $b_term->slug, $shop_url );
                        } else {
                            $b_link = add_query_arg( $b_term->taxonomy, $b_term->slug, $shop_url );
                        }
                    }
                    $brand_links[] = '<a href="' . esc_url( $b_link ) . '" class="dakhl-brand-name-link">' . esc_html( $b_term->name ) . '</a>';
                }
                echo '<div class="dakhl-product-brand-title">';
                echo '<span class="dakhl-brand-lbl">برند:</span> <span class="dakhl-brand-name">' . implode( '، ', $brand_links ) . '</span>';
                echo '</div>';
            }
            echo '</div>';
        }
        
        // Output SKU tag on desktop if available
        $sku = $product->get_sku();
        if ( ! empty( $sku ) ) {
            echo '<div class="dakhl-top-row-item dakhl-sku-item dakhl-desktop-only"><span class="dakhl-sku-tag"><span class="dakhl-sku-lbl">شناسه کالا:</span> <span class="dakhl-sku-val">' . esc_html( $sku ) . '</span></span></div>';
        }
        
        // Output Share & Like Icons (Mobile only)
        echo '<div class="dakhl-top-row-item dakhl-share-item mobile-only-share">';
        echo '<div class="dakhl-share-like">';
        if (class_exists('\\Dakhl\\Core\\PriceHistory') && \Dakhl\Core\PriceHistory::is_enabled()) {
            \Dakhl\Core\PriceHistory::render_mobile_circle_button($product_id);
        }
        echo '<button class="dakhl-icon-btn dakhl-share-btn" title="اشتراک‌گذاری"><svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"></circle><circle cx="6" cy="12" r="3"></circle><circle cx="18" cy="19" r="3"></circle><line x1="8.59" y1="13.51" x2="15.42" y2="17.49"></line><line x1="15.41" y1="6.51" x2="8.59" y2="10.49"></line></svg></button>';
        echo '<button class="dakhl-icon-btn dakhl-like-btn dakhl-product-like-btn' . $liked_class . '" data-product-id="' . $product_id . '"><svg viewBox="0 0 24 24" width="20" height="20" stroke="currentColor" stroke-width="2" fill="none" stroke-linecap="round" stroke-linejoin="round"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg></button>';
        echo '</div>';
        echo '</div>';
        
        echo '</div>';
    }

    public function dakhl_middle_col_end() {
        echo '</div>'; // End dakhl-middle-col-wrapper
    }

    public function dakhl_custom_related_products_slider() {
        global $product;
        
        if ( ! $product ) {
            return;
        }

        $related_products = wc_get_related_products( $product->get_id(), 12 );

        if ( sizeof( $related_products ) === 0 ) {
            return;
        }

        echo '<div id="dakhl-related-products" class="dakhl-related-products-section dakhl-container">';
        echo '<div class="dakhl-related-header">';
        echo '<div class="dakhl-related-header-right">';
        echo '<span class="dakhl-related-header-icon"><svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg></span>';
        echo '<div class="dakhl-related-header-text">';
        echo '<h3 class="dakhl-related-title">محصولات مشابه</h3>';
        echo '<span class="dakhl-related-subtitle">پیشنهادات متناسب با سلیقه شما</span>';
        echo '</div>';
        echo '</div>';
        echo '<div class="dakhl-related-header-nav">';
        echo '<div class="dakhl-related-nav-btn dakhl-related-prev" title="قبلی"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></div>';
        echo '<div class="dakhl-related-nav-btn dakhl-related-next" title="بعدی"><svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg></div>';
        echo '</div>';
        echo '</div>'; // end header
        
        echo '<div class="swiper dakhl-related-swiper" dir="rtl">';
        echo '<div class="swiper-wrapper">';

        foreach ( $related_products as $related_product_id ) {
            $related_product = wc_get_product( $related_product_id );
            if ( ! $related_product ) continue;
            
            $img_id = $related_product->get_image_id();
            $img_url = $img_id ? wp_get_attachment_image_url($img_id, 'woocommerce_thumbnail') : wc_placeholder_img_src();
            if (!$img_url) {
                $img_url = wp_get_attachment_image_url($img_id, 'medium') ?: wc_placeholder_img_src();
            }
            $title = $related_product->get_name();
            $link = $related_product->get_permalink();

            // Brand
            $brand_name = '';
            $brand_taxonomies = array( 'product_brand', 'pwb-brand', 'yith_product_brand', 'pa_brand' );
            foreach ( $brand_taxonomies as $btax ) {
                if ( taxonomy_exists( $btax ) ) {
                    $bterms = get_the_terms( $related_product_id, $btax );
                    if ( ! empty( $bterms ) && ! is_wp_error( $bterms ) ) {
                        $brand_name = $bterms[0]->name;
                        break;
                    }
                }
            }

            // In Stock & Prices & Discount
            $is_in_stock = $related_product->is_in_stock();
            $reg_price   = $related_product->get_regular_price();
            $sale_price  = $related_product->get_price();
            if ( $related_product->is_type('variable') ) {
                $reg_price  = $related_product->get_variation_regular_price('min', true);
                $sale_price = $related_product->get_variation_sale_price('min', true);
            }

            $discount_percent = 0;
            if ( $is_in_stock && $related_product->is_on_sale() && floatval($reg_price) > 0 && floatval($sale_price) < floatval($reg_price) ) {
                $discount_percent = round(((floatval($reg_price) - floatval($sale_price)) / floatval($reg_price)) * 100);
            }

            echo '<div class="swiper-slide">';
            echo '<a href="' . esc_url( $link ) . '" class="dakhl-cp-card dakhl-related-card' . (!$is_in_stock ? ' is-out-of-stock' : '') . '">';
            
            // 1. Top Section: Image (Edge-to-Edge)
            echo '<div class="dakhl-cp-card-img">';
            echo '<img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( $title ) . '" loading="lazy">';
            if ( ! $is_in_stock ) {
                echo '<span class="dakhl-out-of-stock-tag">ناموجود</span>';
            }
            echo '</div>';

            // 2. Middle Section: Body
            echo '<div class="dakhl-cp-card-body">';
            if ( ! empty( $brand_name ) ) {
                echo '<div class="dakhl-cp-card-brand"><span>' . esc_html( $brand_name ) . '</span></div>';
            }
            echo '<h3 class="dakhl-cp-card-title">' . esc_html( $title ) . '</h3>';

            // 3. Bottom Section: Price Area (Digikala Style)
            echo '<div class="dakhl-cp-card-price-area">';
            if ( ! $is_in_stock ) {
                echo '<div class="dakhl-out-of-stock-price-lbl">ناموجود</div>';
            } elseif ( $discount_percent > 0 ) {
                echo '<div class="dakhl-cp-card-price-top">';
                echo '<span class="dakhl-cp-card-discount">' . \Dakhl\Core\Helper::to_persian_num($discount_percent) . '٪</span>';
                echo '<del class="dakhl-cp-card-reg-price">' . \Dakhl\Core\Helper::to_persian_num(number_format(floatval($reg_price))) . '</del>';
                echo '</div>';
                echo '<div class="dakhl-cp-card-price-bottom">';
                echo '<span class="dakhl-cp-card-final-num">' . \Dakhl\Core\Helper::to_persian_num(number_format(floatval($sale_price))) . '</span>';
                echo '<span class="dakhl-cp-card-toman-unit">' . \Dakhl\Core\DakhlCurrency::get_toman_svg() . '</span>';
                echo '</div>';
            } else {
                echo '<div class="dakhl-cp-card-price-top">';
                echo '<span class="dakhl-cp-card-price-empty"></span>';
                echo '</div>';
                echo '<div class="dakhl-cp-card-price-bottom">';
                echo '<span class="dakhl-cp-card-final-num">' . \Dakhl\Core\Helper::to_persian_num(number_format(floatval($sale_price))) . '</span>';
                echo '<span class="dakhl-cp-card-toman-unit">' . \Dakhl\Core\DakhlCurrency::get_toman_svg() . '</span>';
                echo '</div>';
            }
            echo '</div>'; // end price area

            echo '</div>'; // end body
            echo '</a>';
            echo '</div>'; // end slide
        }

        echo '</div>'; // end swiper-wrapper
        echo '</div>'; // end swiper
        echo '</div>'; // end section
        
        ?>
        <script>
        (function() {
            function initRelatedSwiper() {
                var el = document.querySelector('.dakhl-related-swiper');
                if (!el) return;
                if (el.swiper) return;
                if (typeof Swiper === 'undefined') return;

                try {
                    var relatedSwiper = new Swiper(el, {
                        slidesPerView: 2.3,
                        spaceBetween: 12,
                        grabCursor: true,
                        simulateTouch: true,
                        allowTouchMove: true,
                        watchOverflow: true,
                        observer: true,
                        observeParents: true,
                        navigation: {
                            nextEl: '.dakhl-related-next',
                            prevEl: '.dakhl-related-prev',
                        },
                        breakpoints: {
                            320:  { slidesPerView: 2.2, spaceBetween: 10, slidesOffsetBefore: 12, slidesOffsetAfter: 12 },
                            480:  { slidesPerView: 2.6, spaceBetween: 12, slidesOffsetBefore: 14, slidesOffsetAfter: 14 },
                            640:  { slidesPerView: 3,   spaceBetween: 14, slidesOffsetBefore: 0,  slidesOffsetAfter: 0 },
                            768:  { slidesPerView: 4,   spaceBetween: 14, slidesOffsetBefore: 0,  slidesOffsetAfter: 0 },
                            1024: { slidesPerView: 5,   spaceBetween: 14, slidesOffsetBefore: 0,  slidesOffsetAfter: 0 },
                            1280: { slidesPerView: 5,   spaceBetween: 16, slidesOffsetBefore: 0,  slidesOffsetAfter: 0 },
                        }
                    });

                    var nextBtn = document.querySelector('.dakhl-related-next');
                    var prevBtn = document.querySelector('.dakhl-related-prev');
                    if (nextBtn) {
                        nextBtn.addEventListener('click', function(e) {
                            e.preventDefault();
                            if (relatedSwiper && !relatedSwiper.destroyed) {
                                relatedSwiper.slideNext();
                            }
                        });
                    }
                    if (prevBtn) {
                        prevBtn.addEventListener('click', function(e) {
                            e.preventDefault();
                            if (relatedSwiper && !relatedSwiper.destroyed) {
                                relatedSwiper.slidePrev();
                            }
                        });
                    }
                } catch(e) {
                    console.error('Dakhl related swiper error:', e);
                }
            }

            initRelatedSwiper();
            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initRelatedSwiper);
            }
            window.addEventListener('load', initRelatedSwiper);

            var attempts = 0;
            var interval = setInterval(function() {
                attempts++;
                var el = document.querySelector('.dakhl-related-swiper');
                if ((el && el.swiper) || attempts > 25) {
                    clearInterval(interval);
                } else {
                    initRelatedSwiper();
                }
            }, 200);
        })();
        </script>
        <?php
    }

    public function handle_ajax_search() {
        $query = isset($_POST['s']) ? sanitize_text_field($_POST['s']) : '';
        if (mb_strlen($query, 'UTF-8') < 2) {
            wp_die();
        }

        $args = array(
            'post_type' => 'product',
            'post_status' => 'publish',
            's' => $query,
            'posts_per_page' => 6
        );

        $search_query = new \WP_Query($args);

        if ($search_query->have_posts()) {
            echo '<div class="dakhl-ajax-search-list">';
            while ($search_query->have_posts()) {
                $search_query->the_post();
                $product = wc_get_product(get_the_ID());
                $image = wp_get_attachment_image_url($product->get_image_id(), 'thumbnail');
                $image_html = $image ? '<img src="' . esc_url($image) . '" class="dakhl-ajax-search-img"/>' : '<div class="dakhl-ajax-search-img-placeholder"></div>';
                
                $price = $product->get_price();
                if ($price !== '' && is_numeric($price)) {
                    $formatted_price = number_format_i18n((float) $price);
                    $price_html = '<span class="dakhl-price-val">' . esc_html($formatted_price) . '</span> <span class="dakhl-price-toman">تومان</span>';
                } else {
                    $price_html = '<span class="dakhl-price-contact">تماس بگیرید</span>';
                }

                echo '<a href="' . get_permalink() . '" class="dakhl-ajax-search-item">';
                echo $image_html;
                echo '<div class="dakhl-ajax-search-info">';
                echo '<span class="dakhl-ajax-search-title">' . get_the_title() . '</span>';
                echo '<span class="dakhl-ajax-search-price">' . $price_html . '</span>';
                echo '</div>';
                echo '</a>';
            }
            echo '<div class="dakhl-ajax-search-more-wrap"><a href="' . esc_url(home_url('/?s=' . urlencode($query) . '&post_type=product')) . '" class="dakhl-ajax-search-more">مشاهده همه نتایج ←</a></div>';
            echo '</div>';
        } else {
            echo '<div class="dakhl-ajax-search-empty">محصولی یافت نشد.</div>';
        }
        
        wp_reset_postdata();
        wp_die();
    }

    public function track_recently_viewed_products() {
        if (!is_singular('product')) {
            return;
        }

        global $post;

        if (empty($_COOKIE['woocommerce_recently_viewed'])) {
            $viewed_products = array();
        } else {
            $viewed_products = wp_parse_id_list((array) explode('|', wp_unslash($_COOKIE['woocommerce_recently_viewed'])));
        }

        $keys = array_flip($viewed_products);

        if (isset($keys[$post->ID])) {
            unset($viewed_products[$keys[$post->ID]]);
        }

        $viewed_products[] = $post->ID;

        if (count($viewed_products) > 15) {
            array_shift($viewed_products);
        }

        wc_setcookie('woocommerce_recently_viewed', implode('|', $viewed_products));
    }

    public function dakhl_cart_recently_viewed_carousel() {
        $viewed_products = !empty($_COOKIE['woocommerce_recently_viewed']) ? wp_parse_id_list((array) explode('|', wp_unslash($_COOKIE['woocommerce_recently_viewed']))) : [];

        $title_text = 'اخیراً مشاهده کردید';
        if (empty($viewed_products)) {
            $args = array(
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'posts_per_page' => 10,
                'orderby'        => 'popularity',
                'no_found_rows'  => true,
            );
            $title_text = 'محصولات پیشنهادی برای شما';
        } else {
            $viewed_products = array_reverse($viewed_products);
            $args = array(
                'post_type'      => 'product',
                'post_status'    => 'publish',
                'post__in'       => $viewed_products,
                'orderby'        => 'post__in',
                'posts_per_page' => 10,
                'no_found_rows'  => true,
            );
        }

        $products = new \WP_Query($args);

        if ($products->have_posts()) {
            echo '<div id="dakhl-cart-recently-viewed" class="dakhl-related-products-section dakhl-container">';
            echo '<div class="dakhl-related-header">';
            echo '<h3 class="dakhl-related-title">' . esc_html($title_text) . '</h3>';
            echo '</div>'; // end header

            echo '<div class="swiper dakhl-related-swiper">';
            echo '<div class="swiper-wrapper">';

            while ($products->have_posts()) {
                $products->the_post();
                $product_id = get_the_ID();
                $related_product = wc_get_product($product_id);
                
                if ( ! $related_product ) continue;
                
                $img_id = $related_product->get_image_id();
                $img_url = $img_id ? wp_get_attachment_image_url($img_id, 'woocommerce_thumbnail') : wc_placeholder_img_src();
                if (!$img_url) {
                    $img_url = wp_get_attachment_image_url($img_id, 'medium') ?: wc_placeholder_img_src();
                }
                $title = $related_product->get_name();
                $link = $related_product->get_permalink();

                // Brand
                $brand_name = '';
                $brand_taxonomies = array( 'product_brand', 'pwb-brand', 'yith_product_brand', 'pa_brand' );
                foreach ( $brand_taxonomies as $btax ) {
                    if ( taxonomy_exists( $btax ) ) {
                        $bterms = get_the_terms( $product_id, $btax );
                        if ( ! empty( $bterms ) && ! is_wp_error( $bterms ) ) {
                            $brand_name = $bterms[0]->name;
                            break;
                        }
                    }
                }

                // Prices & Discount
                $reg_price  = $related_product->get_regular_price();
                $sale_price = $related_product->get_price();
                if ( $related_product->is_type('variable') ) {
                    $reg_price  = $related_product->get_variation_regular_price('min', true);
                    $sale_price = $related_product->get_variation_sale_price('min', true);
                }

                $discount_percent = 0;
                if ( $related_product->is_on_sale() && floatval($reg_price) > 0 && floatval($sale_price) < floatval($reg_price) ) {
                    $discount_percent = round(((floatval($reg_price) - floatval($sale_price)) / floatval($reg_price)) * 100);
                }

                echo '<div class="swiper-slide">';
                echo '<a href="' . esc_url( $link ) . '" class="dakhl-cp-card dakhl-related-card">';
                
                // 1. Top Section: Image (Edge-to-Edge)
                echo '<div class="dakhl-cp-card-img">';
                echo '<img src="' . esc_url( $img_url ) . '" alt="' . esc_attr( $title ) . '" loading="lazy">';
                echo '</div>';

                // 2. Middle Section: Body
                echo '<div class="dakhl-cp-card-body">';
                if ( ! empty( $brand_name ) ) {
                    echo '<div class="dakhl-cp-card-brand"><span>' . esc_html( $brand_name ) . '</span></div>';
                }
                echo '<h3 class="dakhl-cp-card-title">' . esc_html( $title ) . '</h3>';

                // 3. Bottom Section: Price Area (Digikala Style)
                echo '<div class="dakhl-cp-card-price-area">';
                if ( $discount_percent > 0 ) {
                    echo '<div class="dakhl-cp-card-price-top">';
                    echo '<span class="dakhl-cp-card-discount">' . \Dakhl\Core\Helper::to_persian_num($discount_percent) . '٪</span>';
                    echo '<del class="dakhl-cp-card-reg-price">' . \Dakhl\Core\Helper::to_persian_num(number_format(floatval($reg_price))) . '</del>';
                    echo '</div>';
                    echo '<div class="dakhl-cp-card-price-bottom">';
                    echo '<span class="dakhl-cp-card-final-num">' . \Dakhl\Core\Helper::to_persian_num(number_format(floatval($sale_price))) . '</span>';
                    echo '<span class="dakhl-cp-card-toman-unit">' . \Dakhl\Core\DakhlCurrency::get_toman_svg() . '</span>';
                    echo '</div>';
                } else {
                    echo '<div class="dakhl-cp-card-price-top">';
                    echo '<span class="dakhl-cp-card-price-empty"></span>';
                    echo '</div>';
                    echo '<div class="dakhl-cp-card-price-bottom">';
                    echo '<span class="dakhl-cp-card-final-num">' . \Dakhl\Core\Helper::to_persian_num(number_format(floatval($sale_price))) . '</span>';
                    echo '<span class="dakhl-cp-card-toman-unit">' . \Dakhl\Core\DakhlCurrency::get_toman_svg() . '</span>';
                    echo '</div>';
                }
                echo '</div>'; // end price area

                echo '</div>'; // end body
                echo '</a>';
                echo '</div>'; // end slide
            }

            echo '</div>'; // end swiper-wrapper
            
            echo '<div class="swiper-button-next dakhl-related-next">' . file_get_contents( get_template_directory() . '/assets/icons/arrow-right-2.svg' ) . '</div>';
            echo '<div class="swiper-button-prev dakhl-related-prev">' . file_get_contents( get_template_directory() . '/assets/icons/arrow-left-2.svg' ) . '</div>';
            
            echo '</div>'; // end swiper
            echo '</div>'; // end section

            ?>
            <script>
            (function() {
                function initRecentlyViewedSwiper() {
                    if(typeof Swiper !== 'undefined') {
                        new Swiper('#dakhl-cart-recently-viewed .dakhl-related-swiper', {
                            slidesPerView: 1.5,
                            spaceBetween: 14,
                            slidesOffsetBefore: 16,
                            slidesOffsetAfter: 16,
                            navigation: {
                                nextEl: '#dakhl-cart-recently-viewed .dakhl-related-next',
                                prevEl: '#dakhl-cart-recently-viewed .dakhl-related-prev',
                            },
                            breakpoints: {
                                480: { slidesPerView: 2.2, spaceBetween: 14 },
                                640: { slidesPerView: 3, spaceBetween: 14, slidesOffsetBefore: 0, slidesOffsetAfter: 0 },
                                768: { slidesPerView: 4, spaceBetween: 16, slidesOffsetBefore: 0, slidesOffsetAfter: 0 },
                                1024: { slidesPerView: 5, spaceBetween: 16, slidesOffsetBefore: 0, slidesOffsetAfter: 0 },
                            }
                        });
                    }
                }
                if (document.readyState === 'loading') {
                    document.addEventListener('DOMContentLoaded', initRecentlyViewedSwiper);
                } else {
                    setTimeout(initRecentlyViewedSwiper, 100);
                }
            })();
            </script>
            <?php

            wp_reset_postdata();
        }
    }

    /**
     * Dedicated AJAX Add to Cart Callback (Universal for Simple & Variable Products)
     */
    public function dakhl_ajax_add_to_cart_callback() {
        ob_start();

        $product_id   = isset($_POST['product_id']) ? absint($_POST['product_id']) : (isset($_POST['add-to-cart']) ? absint($_POST['add-to-cart']) : 0);
        $quantity     = isset($_POST['quantity']) ? wc_stock_amount(wp_unslash($_POST['quantity'])) : 1;
        $variation_id = isset($_POST['variation_id']) ? absint($_POST['variation_id']) : 0;
        $variations   = [];
        $added        = false;

        if ($quantity <= 0) {
            $quantity = 1;
        }

        if ($product_id) {
            $product = wc_get_product($product_id);
            if (!$product) {
                ob_end_clean();
                wp_send_json_error(['message' => 'محصول مورد نظر یافت نشد.']);
            }

            if ($product->is_type('variable')) {
                if (empty($variation_id)) {
                    ob_end_clean();
                    wp_send_json_error(['message' => 'لطفاً ابتدا تمام مشخصات و گزینه‌های محصول را انتخاب نمایید.']);
                }

                $variation_obj = wc_get_product($variation_id);
                if (!$variation_obj || (int) $variation_obj->get_parent_id() !== (int) $product_id) {
                    ob_end_clean();
                    wp_send_json_error(['message' => 'متغیر انتخابی برای این محصول نامعتبر است.']);
                }

                if (!$variation_obj->is_purchasable() || !$variation_obj->is_in_stock()) {
                    ob_end_clean();
                    wp_send_json_error(['message' => 'متغیر انتخاب شده در حال حاضر موجود نمی‌باشد.']);
                }

                // Collect any custom attributes passed for variation
                foreach ($_POST as $key => $value) {
                    if (strpos($key, 'attribute_') === 0) {
                        $variations[sanitize_title($key)] = wp_unslash($value);
                    }
                }

                // Verify that no required attributes are missing
                $product_attributes = $product->get_variation_attributes();
                if (!empty($product_attributes)) {
                    foreach ($product_attributes as $attr_name => $options) {
                        $sanitized_attr = 'attribute_' . sanitize_title($attr_name);
                        if (!isset($variations[$sanitized_attr]) || $variations[$sanitized_attr] === '') {
                            $var_attr_val = $variation_obj->get_attribute($attr_name);
                            if (empty($var_attr_val)) {
                                ob_end_clean();
                                wp_send_json_error(['message' => 'لطفاً تمام ویژگی‌ها و متغیرهای محصول را انتخاب نمایید.']);
                            }
                        }
                    }
                }

                $passed_validation = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity, $variation_id, $variations);
                if ($passed_validation) {
                    $cart_item_key = \WC()->cart->add_to_cart($product_id, $quantity, $variation_id, $variations);
                    if ($cart_item_key) {
                        $added = true;
                        do_action('woocommerce_ajax_added_to_cart', $product_id);
                    }
                }
            } else {
                $passed_validation = apply_filters('woocommerce_add_to_cart_validation', true, $product_id, $quantity);
                if ($passed_validation) {
                    $cart_item_key = \WC()->cart->add_to_cart($product_id, $quantity);
                    if ($cart_item_key) {
                        $added = true;
                        do_action('woocommerce_ajax_added_to_cart', $product_id);
                    }
                }
            }
        }

        $notices = wc_get_notices('error');
        if (!empty($notices) || !$added) {
            $error_msg = !empty($notices) ? wp_strip_all_tags($notices[0]['notice']) : 'خطا در افزودن به سبد خرید.';
            wc_clear_notices();
            ob_end_clean();
            wp_send_json_error(['message' => $error_msg]);
        } else {
            wc_clear_notices();
            ob_end_clean();
            \WC_AJAX::get_refreshed_fragments();
        }
        wp_die();
    }

    /**
     * AJAX Update Cart Item Quantity & Remove (Silent In-Place Update)
     */
    public function dakhl_ajax_update_cart_item_callback() {
        $cart_item_key = isset($_POST['cart_item_key']) ? sanitize_text_field($_POST['cart_item_key']) : '';
        $quantity      = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;

        if (empty($cart_item_key) || !isset(WC()->cart->get_cart()[$cart_item_key])) {
            wp_send_json_error(['message' => 'آیتم مورد نظر در سبد خرید یافت نشد.']);
        }

        if ($quantity <= 0) {
            WC()->cart->remove_cart_item($cart_item_key);
        } else {
            WC()->cart->set_quantity($cart_item_key, $quantity, true);
        }

        // Fresh shipping methods HTML (resets packages and recalculates shipping & totals)
        $shipping_html = $this->get_shipping_methods_html();

        wc_clear_notices(); // Suppress notice

        $count = WC()->cart->get_cart_contents_count();
        $count_fa = class_exists('\Dakhl\Core\Helper') ? \Dakhl\Core\Helper::to_persian_num($count) : $count;

        // Render Cart Totals HTML
        ob_start();
        woocommerce_cart_totals();
        $cart_totals_html = ob_get_clean();

        // Render Free Shipping Progress HTML
        ob_start();
        self::render_free_shipping_progress_bar('cart');
        $free_shipping_html = ob_get_clean();

        // Render individual item prices HTML for cart cards
        $item_prices = [];
        foreach (WC()->cart->get_cart() as $k => $item) {
            $_product = $item['data'] ?? null;
            if (!$_product || !is_a($_product, 'WC_Product') || !$_product->exists()) continue;

            $regular_price = (float) $_product->get_regular_price();
            $sale_price    = (float) $_product->get_price();
            $is_on_sale    = $regular_price > 0 && $sale_price > 0 && $regular_price > $sale_price;

            ob_start();
            if ($is_on_sale) {
                $pct = round((($regular_price - $sale_price) / $regular_price) * 100);
                ?>
                <div class="dkc-price-top">
                    <span class="dkc-badge"><?php echo self::dakhl_fa_num_cart($pct); ?>٪</span>
                    <del><?php echo wc_price($regular_price); ?></del>
                </div>
                <div class="dkc-price-bottom">
                    <ins><?php echo wc_price($sale_price); ?></ins>
                </div>
                <?php
            } else {
                ?>
                <div class="dkc-price-bottom">
                    <span class="dkc-price-single"><?php echo WC()->cart->get_product_price($_product); ?></span>
                </div>
                <?php
            }
            $item_prices[$k] = ob_get_clean();
        }

        // Get refreshed fragments safely without triggering exit
        $fragments = apply_filters('woocommerce_add_to_cart_fragments', []);

        wp_send_json_success([
            'cart_item_key'     => $cart_item_key,
            'quantity'          => $quantity,
            'cart_count'        => $count,
            'cart_count_fa'     => $count_fa,
            'is_empty'          => WC()->cart->is_empty(),
            'cart_totals_html'  => $cart_totals_html,
            'shipping_html'     => $shipping_html,
            'free_shipping_html'=> $free_shipping_html,
            'subtotal'          => WC()->cart->get_cart_subtotal(),
            'total'             => WC()->cart->get_total(),
            'fragments'         => $fragments,
            'item_prices'       => $item_prices,
        ]);
        wp_die();
    }

    /**
     * AJAX Clear Entire Cart Handler
     */
    public function dakhl_ajax_clear_cart_callback() {
        if (function_exists('WC') && WC()->cart) {
            WC()->cart->empty_cart();
            wc_clear_notices();

            $shipping_html = $this->get_shipping_methods_html();

            ob_start();
            woocommerce_cart_totals();
            $cart_totals_html = ob_get_clean();

            ob_start();
            self::render_free_shipping_progress_bar('cart');
            $free_shipping_html = ob_get_clean();

            $fragments = apply_filters('woocommerce_add_to_cart_fragments', []);

            wp_send_json_success([
                'is_empty'          => true,
                'cart_count'        => 0,
                'cart_count_fa'     => class_exists('\Dakhl\Core\Helper') ? \Dakhl\Core\Helper::to_persian_num(0) : '۰',
                'cart_totals_html'  => $cart_totals_html,
                'shipping_html'     => $shipping_html,
                'free_shipping_html'=> $free_shipping_html,
                'fragments'         => $fragments,
            ]);
            wp_die();
        }

        wp_send_json_error(['message' => 'سبد خرید در دسترس نیست.']);
        wp_die();
    }

    /**
     * AJAX Apply Coupon Handler
     */
    public function handle_ajax_apply_coupon() {
        $coupon_code = isset($_POST['coupon_code']) ? sanitize_text_field(wp_unslash($_POST['coupon_code'])) : '';

        if (empty($coupon_code)) {
            wp_send_json_error(['message' => 'لطفاً کد تخفیف را وارد کنید.']);
        }

        if (WC()->cart->has_discount($coupon_code)) {
            wp_send_json_error(['message' => 'این کد تخفیف قبلاً اعمال شده است.']);
        }

        $applied = WC()->cart->apply_coupon($coupon_code);

        WC()->cart->calculate_totals();

        $errors = wc_get_notices('error');
        if (!empty($errors)) {
            $raw_msg = html_entity_decode(wp_strip_all_tags($errors[0]['notice']), ENT_QUOTES, 'UTF-8');
            if (stripos($raw_msg, 'does not exist') !== false || stripos($raw_msg, 'cannot be applied') !== false) {
                $err_msg = 'کد تخفیف «' . esc_html($coupon_code) . '» وجود ندارد یا نامعتبر است.';
            } elseif (stripos($raw_msg, 'expired') !== false) {
                $err_msg = 'این کد تخفیف منقضی شده است.';
            } elseif (stripos($raw_msg, 'already applied') !== false) {
                $err_msg = 'این کد تخفیف قبلاً اعمال شده است.';
            } else {
                $err_msg = $raw_msg;
            }
            wc_clear_notices();
            wp_send_json_error(['message' => $err_msg]);
        }

        wc_clear_notices();

        $shipping_html = $this->get_shipping_methods_html();

        // Render Cart Totals HTML
        ob_start();
        woocommerce_cart_totals();
        $cart_totals_html = ob_get_clean();

        $fragments = apply_filters('woocommerce_add_to_cart_fragments', []);

        wp_send_json_success([
            'message'          => 'کد تخفیف با موفقیت اعمال شد.',
            'cart_totals_html' => $cart_totals_html,
            'shipping_html'    => $shipping_html,
            'fragments'        => $fragments,
        ]);
        wp_die();
    }

    /**
     * AJAX Remove Coupon Handler
     */
    public function handle_ajax_remove_coupon() {
        $coupon_code = isset($_POST['coupon_code']) ? sanitize_text_field(wp_unslash($_POST['coupon_code'])) : '';

        if (empty($coupon_code)) {
            wp_send_json_error(['message' => 'کد تخفیف مشخص نیست.']);
        }

        $removed = WC()->cart->remove_coupon($coupon_code);

        wc_clear_notices();

        $shipping_html = $this->get_shipping_methods_html();

        // Render Cart Totals HTML
        ob_start();
        woocommerce_cart_totals();
        $cart_totals_html = ob_get_clean();

        $fragments = apply_filters('woocommerce_add_to_cart_fragments', []);

        wp_send_json_success([
            'message'          => 'کد تخفیف حذف شد.',
            'cart_totals_html' => $cart_totals_html,
            'shipping_html'    => $shipping_html,
            'fragments'        => $fragments,
        ]);
        wp_die();
    }

    /**
     * Get all unique variation image IDs for a variable product
     *
     * @param \WC_Product $product
     * @return array
     */
    public static function get_variation_image_ids( $product ) {
        static $processing = false;
        if ( $processing ) {
            return array();
        }

        if ( ! $product || ! is_a( $product, 'WC_Product' ) || ! $product->is_type( 'variable' ) ) {
            return array();
        }

        $processing = true;
        $variation_image_ids = array();

        // Use get_children() which returns variation IDs in natural menu_order and does NOT trigger recursion
        $children = $product->get_children();
        if ( ! empty( $children ) && is_array( $children ) ) {
            foreach ( $children as $child_id ) {
                $child_img_id = (int) get_post_thumbnail_id( $child_id );
                if ( $child_img_id > 0 && ! in_array( $child_img_id, $variation_image_ids, true ) ) {
                    $variation_image_ids[] = $child_img_id;
                }

                // Check potential additional variation gallery plugin metas
                $extra_gallery = get_post_meta( $child_id, 'woo_variation_gallery_images', true );
                if ( empty( $extra_gallery ) ) {
                    $extra_gallery = get_post_meta( $child_id, '_wc_additional_variation_images', true );
                }
                if ( ! empty( $extra_gallery ) ) {
                    $extra_ids = is_array( $extra_gallery ) ? $extra_gallery : explode( ',', (string) $extra_gallery );
                    foreach ( $extra_ids as $e_id ) {
                        $e_id = (int) trim( $e_id );
                        if ( $e_id > 0 && ! in_array( $e_id, $variation_image_ids, true ) ) {
                            $variation_image_ids[] = $e_id;
                        }
                    }
                }
            }
        }

        $processing = false;
        return $variation_image_ids;
    }

    /**
     * Fallback main image ID for variable products with no featured image
     *
     * @param int|string $image_id
     * @param \WC_Product $product
     * @return int|string
     */
    public function fallback_variable_product_image_id( $image_id, $product ) {
        static $in_image_filter = false;
        if ( $in_image_filter ) {
            return $image_id;
        }

        if ( empty( $image_id ) && $product && is_a( $product, 'WC_Product' ) && $product->is_type( 'variable' ) ) {
            $in_image_filter = true;
            $variation_images = self::get_variation_image_ids( $product );
            $in_image_filter = false;
            if ( ! empty( $variation_images ) ) {
                return (int) $variation_images[0];
            }
        }
        return $image_id;
    }

    /**
     * Fallback gallery image IDs for variable products
     *
     * @param array $gallery_ids
     * @param \WC_Product $product
     * @return array
     */
    public function fallback_variable_product_gallery_image_ids( $gallery_ids, $product ) {
        static $in_gallery_filter = false;
        if ( $in_gallery_filter ) {
            return $gallery_ids;
        }

        if ( $product && is_a( $product, 'WC_Product' ) && $product->is_type( 'variable' ) ) {
            if ( empty( $gallery_ids ) ) {
                $in_gallery_filter = true;
                $variation_images = self::get_variation_image_ids( $product );
                $parent_thumb_id  = (int) get_post_thumbnail_id( $product->get_id() );
                $in_gallery_filter = false;

                if ( ! empty( $variation_images ) ) {
                    if ( $parent_thumb_id > 0 ) {
                        // Parent has featured image -> gallery is all variation images (excluding parent thumbnail if identical)
                        return array_values( array_diff( $variation_images, array( $parent_thumb_id ) ) );
                    } else {
                        // Parent has no featured image -> Slide 0 is $variation_images[0], remaining slides are array_slice(1)
                        return array_slice( $variation_images, 1 );
                    }
                }
            }
        }
        return $gallery_ids;
    }

    /**
     * Prevent WooCommerce from generating Gutenberg block cart/checkout on install or pages setup
     */
    public function filter_woocommerce_create_pages( $pages ) {
        if ( isset( $pages['cart'] ) ) {
            $pages['cart']['content'] = '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->';
        }
        if ( isset( $pages['checkout'] ) ) {
            $pages['checkout']['content'] = '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->';
        }
        return $pages;
    }

    /**
     * Intercept WooCommerce cart and checkout blocks before rendering and replace with classic shortcodes
     */
    public function intercept_woocommerce_blocks_pre_render( $pre_render, $parsed_block ) {
        if ( isset( $parsed_block['blockName'] ) ) {
            if ( $parsed_block['blockName'] === 'woocommerce/cart' ) {
                return do_shortcode( '[woocommerce_cart]' );
            }
            if ( $parsed_block['blockName'] === 'woocommerce/checkout' ) {
                return do_shortcode( '[woocommerce_checkout]' );
            }
        }
        return $pre_render;
    }

    /**
     * Filter post content on cart and checkout pages to ensure classic shortcode is rendered
     */
    public function filter_cart_checkout_page_content( $content ) {
        $is_cart_page = ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_page' ) && is_page( 'cart' ) );
        if ( $is_cart_page ) {
            if ( strpos( $content, 'wp:woocommerce/cart' ) !== false || ( function_exists( 'has_block' ) && has_block( 'woocommerce/cart', $content ) ) ) {
                return do_shortcode( '[woocommerce_cart]' );
            }
        }

        $is_checkout_page = ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) || ( function_exists( 'is_page' ) && is_page( 'checkout' ) );
        if ( $is_checkout_page ) {
            if ( strpos( $content, 'wp:woocommerce/checkout' ) !== false || ( function_exists( 'has_block' ) && has_block( 'woocommerce/checkout', $content ) ) ) {
                return do_shortcode( '[woocommerce_checkout]' );
            }
        }

        return $content;
    }

    /**
     * Ensure standard WooCommerce cart/checkout assets are enqueued and block React bundles dequeued
     */
    public function ensure_classic_cart_checkout_assets() {
        $is_cart = ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_page' ) && is_page( 'cart' ) );
        $is_checkout = ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) || ( function_exists( 'is_page' ) && is_page( 'checkout' ) );

        if ( $is_cart || $is_checkout ) {
            // Dequeue WooCommerce Block Cart/Checkout frontend React scripts and block stylesheets
            wp_dequeue_script( 'wc-cart-block-frontend' );
            wp_dequeue_script( 'wc-checkout-block-frontend' );
            wp_dequeue_style( 'wc-blocks-style' );
            wp_dequeue_style( 'wc-blocks-packages-style' );

            if ( $is_cart ) {
                wp_enqueue_script( 'wc-cart' );
            }
            if ( $is_checkout ) {
                wp_enqueue_script( 'wc-checkout' );
            }
        }
    }

    /**
     * Auto-heal cart and checkout pages when visited
     */
    public function auto_heal_cart_checkout_on_visit() {
        $is_cart = ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_page' ) && is_page( 'cart' ) );
        $is_checkout = ( function_exists( 'is_checkout' ) && is_checkout() && ! is_order_received_page() ) || ( function_exists( 'is_page' ) && is_page( 'checkout' ) );

        if ( $is_cart || $is_checkout ) {
            self::ensure_classic_pages_for_current_blog();
        }
    }

    /**
     * Synchronize multisite cart and checkout pages
     */
    public function maybe_sync_multisite_cart_pages() {
        if ( is_admin() || ( function_exists( 'is_cart' ) && is_cart() ) || ( function_exists( 'is_checkout' ) && is_checkout() ) ) {
            self::ensure_classic_pages_for_current_blog();
        }

        if ( is_multisite() ) {
            $transient_key = 'dakhl_ms_cart_pages_synced_v3';
            if ( ! get_site_transient( $transient_key ) ) {
                $site_ids = get_sites( array(
                    'fields' => 'ids',
                    'number' => 200,
                ) );

                if ( ! empty( $site_ids ) && is_array( $site_ids ) ) {
                    foreach ( $site_ids as $site_id ) {
                        switch_to_blog( (int) $site_id );
                        self::ensure_classic_pages_for_current_blog();
                        restore_current_blog();
                    }
                }
                set_site_transient( $transient_key, time(), 12 * HOUR_IN_SECONDS );
            }
        }
    }

    /**
     * Handler when a new multisite subsite is created
     */
    public function handle_new_multisite_subsite( $new_site ) {
        $site_id = is_object( $new_site ) && isset( $new_site->id ) ? (int) $new_site->id : (int) $new_site;
        if ( $site_id > 0 && is_multisite() ) {
            switch_to_blog( $site_id );
            self::ensure_classic_pages_for_current_blog();
            restore_current_blog();
        }
    }

    /**
     * Ensure classic cart and checkout pages exist with [woocommerce_cart] / [woocommerce_checkout]
     */
    public static function ensure_classic_pages_for_current_blog() {
        if ( ! function_exists( 'wc_get_page_id' ) ) {
            return;
        }

        // 1. Resolve and Fix Cart Page
        $cart_page_id = wc_get_page_id( 'cart' );
        if ( $cart_page_id <= 0 ) {
            $cart_page = get_page_by_path( 'cart' );
            if ( ! $cart_page ) {
                $cart_page = get_page_by_title( 'سبد خرید' );
            }
            if ( ! $cart_page ) {
                $cart_page = get_page_by_title( 'Cart' );
            }
            if ( $cart_page ) {
                update_option( 'woocommerce_cart_page_id', $cart_page->ID );
                $cart_page_id = $cart_page->ID;
            }
        }

        if ( $cart_page_id > 0 ) {
            $cart_post = get_post( $cart_page_id );
            if ( $cart_post instanceof \WP_Post ) {
                $raw_content   = $cart_post->post_content;
                $has_block     = strpos( $raw_content, 'wp:woocommerce/cart' ) !== false ||
                                 ( function_exists( 'has_block' ) && has_block( 'woocommerce/cart', $raw_content ) );
                $has_shortcode = strpos( $raw_content, '[woocommerce_cart]' ) !== false;

                if ( $has_block || ! $has_shortcode ) {
                    wp_update_post( array(
                        'ID'           => $cart_page_id,
                        'post_content' => '<!-- wp:shortcode -->[woocommerce_cart]<!-- /wp:shortcode -->',
                    ) );
                    clean_post_cache( $cart_page_id );
                }
            }
        }

        // 2. Resolve and Fix Checkout Page
        $checkout_page_id = wc_get_page_id( 'checkout' );
        if ( $checkout_page_id <= 0 ) {
            $checkout_page = get_page_by_path( 'checkout' );
            if ( ! $checkout_page ) {
                $checkout_page = get_page_by_title( 'تسویه حساب' );
            }
            if ( ! $checkout_page ) {
                $checkout_page = get_page_by_title( 'Checkout' );
            }
            if ( $checkout_page ) {
                update_option( 'woocommerce_checkout_page_id', $checkout_page->ID );
                $checkout_page_id = $checkout_page->ID;
            }
        }

        if ( $checkout_page_id > 0 ) {
            $checkout_post = get_post( $checkout_page_id );
            if ( $checkout_post instanceof \WP_Post ) {
                $raw_content   = $checkout_post->post_content;
                $has_block     = strpos( $raw_content, 'wp:woocommerce/checkout' ) !== false ||
                                 ( function_exists( 'has_block' ) && has_block( 'woocommerce/checkout', $raw_content ) );
                $has_shortcode = strpos( $raw_content, '[woocommerce_checkout]' ) !== false;

                if ( $has_block || ! $has_shortcode ) {
                    wp_update_post( array(
                        'ID'           => $checkout_page_id,
                        'post_content' => '<!-- wp:shortcode -->[woocommerce_checkout]<!-- /wp:shortcode -->',
                    ) );
                    clean_post_cache( $checkout_page_id );
                }
            }
        }
    }
}


