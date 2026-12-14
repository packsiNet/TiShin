<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * مدیریت سیستم پیشنهاد محصولات مکمل در سبد خرید (مشابه دیجی‌کالا)
 * 
 * @package Dakhl
 */
class CartCrossSell {

    public static function init() {
        // فیلدهای دسته‌بندی در پیشخوان وردپرس
        add_action('product_cat_add_form_fields', [__CLASS__, 'add_category_fields'], 20, 1);
        add_action('product_cat_edit_form_fields', [__CLASS__, 'edit_category_fields'], 20, 1);
        add_action('created_product_cat', [__CLASS__, 'save_category_fields'], 20, 1);
        add_action('edited_product_cat', [__CLASS__, 'save_category_fields'], 20, 1);

        // بارگذاری استایل‌ها و اسکریپت‌های فرانت‌اند
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);

        // اسکلت پنجره در فوتر سایت
        add_action('wp_footer', [__CLASS__, 'render_drawer_skeleton'], 25);

        // هوک‌های ایجکس برای واکشی محصولات مکمل
        add_action('wp_ajax_dakhl_get_cart_cross_sell', [__CLASS__, 'ajax_get_cart_cross_sell']);
        add_action('wp_ajax_nopriv_dakhl_get_cart_cross_sell', [__CLASS__, 'ajax_get_cart_cross_sell']);

        // هوک‌های ایجکس برای افزودن سریع کالای مکمل به سبد
        add_action('wp_ajax_dakhl_quick_add_cross_sell', [__CLASS__, 'ajax_quick_add_cross_sell']);
        add_action('wp_ajax_nopriv_dakhl_quick_add_cross_sell', [__CLASS__, 'ajax_quick_add_cross_sell']);
    }

    /**
     * افزودن فیلد دسته‌بندی مکمل در فرم ثبت دسته جدید
     */
    public static function add_category_fields() {
        $categories = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);
        ?>
        <div class="form-field dakhl-cross-sell-field-wrap">
            <label for="dakhl_cross_sell_cats"><strong>دسته‌بندی‌های مکمل (لوازم جانبی و پیشنهادی)</strong></label>
            <p class="description" style="margin-bottom: 8px;">
                کالاهای این دسته‌ها هنگام افزودن محصولات این گروه به سبد خرید، به عنوان خرید تکمیلی پیشنهاد داده می‌شوند.
            </p>
            <select name="dakhl_cross_sell_cats[]" id="dakhl_cross_sell_cats" multiple="multiple" style="width: 100%; max-width: 450px; min-height: 120px; border-radius: 8px; padding: 6px;">
                <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
                    <?php foreach ($categories as $cat) : ?>
                        <option value="<?php echo esc_attr($cat->term_id); ?>">
                            <?php echo esc_html($cat->name); ?> (<?php echo esc_html($cat->count); ?> کالا)
                        </option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <p class="description">برای انتخاب چند دسته‌بندی، کلید کنترل (یا کامند در مک) را نگه دارید.</p>
        </div>
        <?php
    }

    /**
     * ویرایش فیلد دسته‌بندی مکمل در فرم ویرایش دسته موجود
     */
    public static function edit_category_fields($term) {
        $saved_cats = get_term_meta($term->term_id, '_dakhl_cross_sell_cats', true);
        if (!is_array($saved_cats)) {
            $saved_cats = !empty($saved_cats) ? [(int)$saved_cats] : [];
        } else {
            $saved_cats = array_map('intval', $saved_cats);
        }

        $categories = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
            'exclude'    => [$term->term_id], // حذف دسته فعلی از لیست مکمل‌های خودش
            'orderby'    => 'name',
            'order'      => 'ASC',
        ]);
        ?>
        <tr class="form-field dakhl-cross-sell-field-wrap">
            <th scope="row" valign="top">
                <label for="dakhl_cross_sell_cats">دسته‌بندی‌های مکمل (لوازم جانبی)</label>
            </th>
            <td>
                <select name="dakhl_cross_sell_cats[]" id="dakhl_cross_sell_cats" multiple="multiple" style="width: 100%; max-width: 480px; min-height: 140px; border-radius: 10px; padding: 8px; font-size: 13px;">
                    <?php if (!empty($categories) && !is_wp_error($categories)) : ?>
                        <?php foreach ($categories as $cat) : ?>
                            <option value="<?php echo esc_attr($cat->term_id); ?>" <?php selected(in_array((int)$cat->term_id, $saved_cats, true)); ?>>
                                <?php echo esc_html($cat->name); ?> (<?php echo esc_html($cat->count); ?> کالا)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
                <p class="description" style="margin-top: 6px;">
                    محصولات دسته‌های انتخابی، پس از افزودن کالاهای این دسته به سبد خرید، در پنجره «خریدت رو کامل‌تر کن» نمایش داده می‌شوند.<br>
                    (برای انتخاب چند مورد کلید کنترل یا کامند را نگه دارید)
                </p>
            </td>
        </tr>
        <?php
    }

    /**
     * ذخیره متادیتای دسته‌بندی مکمل
     */
    public static function save_category_fields($term_id) {
        if (isset($_POST['dakhl_cross_sell_cats'])) {
            $cats = array_map('intval', (array)$_POST['dakhl_cross_sell_cats']);
            $cats = array_filter($cats, function($id) use ($term_id) {
                return $id > 0 && $id !== (int)$term_id;
            });
            update_term_meta($term_id, '_dakhl_cross_sell_cats', array_values($cats));
        } else {
            // اگر در فرم ویرایش بود و هیچ گزینه‌ای انتخاب نشد
            if (isset($_POST['taxonomy']) && $_POST['taxonomy'] === 'product_cat') {
                delete_term_meta($term_id, '_dakhl_cross_sell_cats');
            }
        }
    }

    /**
     * بارگذاری فایل‌های استایل و اسکریپت
     */
    public static function enqueue_assets() {
        if (!class_exists('WooCommerce')) {
            return;
        }

        $css_ver = file_exists(get_template_directory() . '/assets/css/dakhl-cross-sell.css')
            ? (string)filemtime(get_template_directory() . '/assets/css/dakhl-cross-sell.css')
            : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');

        $js_ver = file_exists(get_template_directory() . '/assets/js/dakhl-cross-sell.js')
            ? (string)filemtime(get_template_directory() . '/assets/js/dakhl-cross-sell.js')
            : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');

        wp_enqueue_style(
            'dakhl-cross-sell-css',
            get_template_directory_uri() . '/assets/css/dakhl-cross-sell.css',
            [],
            $css_ver
        );

        wp_enqueue_script(
            'dakhl-cross-sell-js',
            get_template_directory_uri() . '/assets/js/dakhl-cross-sell.js',
            ['jquery'],
            $js_ver,
            true
        );

        wp_localize_script('dakhl-cross-sell-js', 'dakhlCrossSellData', [
            'ajaxUrl'   => admin_url('admin-ajax.php'),
            'cartUrl'   => function_exists('wc_get_cart_url') ? wc_get_cart_url() : '/cart/',
            'nonce'     => wp_create_nonce('dakhl_cross_sell_nonce'),
            'addedText' => 'کالا اضافه شد!',
            'tomanSvg'  => class_exists('\Dakhl\Core\DakhlCurrency') ? \Dakhl\Core\DakhlCurrency::get_toman_svg('currentColor') : 'تومان',
        ]);
    }

    /**
     * رندر اسکلت کلی پنجره کشویی در انتهای بدنه صفحه
     */
    public static function render_drawer_skeleton() {
        if (!class_exists('WooCommerce')) {
            return;
        }
        $cart_url = function_exists('wc_get_cart_url') ? wc_get_cart_url() : '/cart/';
        ?>
        <div id="dakhl-cross-sell-modal" class="dakhl-cs-modal-wrapper" aria-hidden="true" role="dialog">
            <div class="dakhl-cs-container is-hero-state" dir="rtl">
                <!-- نوار سربرگ -->
                <div class="dakhl-cs-header">
                    <button type="button" class="dakhl-cs-close-btn" aria-label="بستن">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="6" x2="6" y2="18"></line>
                            <line x1="6" y1="6" x2="18" y2="18"></line>
                        </svg>
                    </button>
                    <a href="<?php echo esc_url($cart_url); ?>" class="dakhl-cs-cart-link">
                        <span>برو به سبد خرید</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 18 9 12 15 6"></polyline>
                        </svg>
                    </a>
                </div>

                <!-- نوار مشخصات کالای افزوده شده به سبد خرید -->
                <div class="dakhl-cs-added-banner" id="dakhl-cs-added-banner" style="display:none;">
                    <div class="dakhl-cs-added-thumb">
                        <img id="dakhl-cs-added-img" src="" alt="" width="48" height="48">
                    </div>
                    <div class="dakhl-cs-added-meta">
                        <h4 class="dakhl-cs-added-name" id="dakhl-cs-added-name"></h4>
                        <div class="dakhl-cs-added-status">
                            <svg class="dakhl-cs-check-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#00a046" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="20 6 9 17 4 12"></polyline>
                            </svg>
                            <span>به سبد خرید شما افزوده شد</span>
                        </div>
                    </div>
                </div>

                <!-- نوار پیشرفت ارسال رایگان در پنجره پاپ‌آپ افزودن به سبد -->
                <div class="dakhl-cs-fsp-container" id="dakhl-cs-fsp-container">
                    <?php
                    if (class_exists('\\Dakhl\\Core\\WooCommerceCustomizations')) {
                        \Dakhl\Core\WooCommerceCustomizations::render_free_shipping_progress_bar('cross-sell');
                    }
                    ?>
                </div>

                <!-- بخش کالاهای مکمل (فقط زمانی که محصولات مکمل وجود دارند نمایش می‌یابد) -->
                <div class="dakhl-cs-cross-sell-section" id="dakhl-cs-cross-sell-section" style="display:none;">
                    <!-- سربرگ مشخص و ثابت بخش مکمل (خارج از اسکرول) -->
                    <div class="dakhl-cs-section-heading">
                        <div class="dakhl-cs-heading-top">
                            <div class="dakhl-cs-heading-title-wrap">
                                <svg class="dakhl-cs-heading-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#ef4056" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                    <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                                </svg>
                                <h3 class="dakhl-cs-heading-title">خریدت رو کامل‌تر کن!</h3>
                            </div>
                            <span class="dakhl-cs-heading-badge">پیشنهاد مکمل</span>
                        </div>
                        <p class="dakhl-cs-heading-sub">کالاهای متناسب با این محصول (افزودن مستقیم با +)</p>
                    </div>

                    <!-- بدنه اسکرول‌خور کارت‌ها -->
                    <div class="dakhl-cs-body" id="dakhl-cs-body">
                        <div class="dakhl-cs-items-list" id="dakhl-cs-items-list">
                            <!-- اقلام با ایجکس لود می‌شوند -->
                        </div>

                        <!-- وضعیت بارگذاری -->
                        <div class="dakhl-cs-loader" id="dakhl-cs-loader" style="display:none;">
                            <span class="dakhl-cs-spinner"></span>
                            <p>در حال دریافت پیشنهادهای مکمل...</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * واکشی و پاسخ ایجکس برای محصولات مکمل
     */
    public static function ajax_get_cart_cross_sell() {
        check_ajax_referer('dakhl_cross_sell_nonce', 'nonce');

        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        if ($product_id <= 0) {
            wp_send_json_error(['message' => 'شناسه محصول نامعتبر است.']);
        }

        $product = wc_get_product($product_id);
        if (!$product) {
            wp_send_json_error(['message' => 'محصول یافت نشد.']);
        }

        // اگر محصول از نوع متغیر فرعی بود، والدش را بگیریم تا دسته‌بندی و کراس‌سل والد تحلیل شود
        $parent_id = $product->get_parent_id();
        $main_product_id = $parent_id > 0 ? $parent_id : $product_id;
        $main_product = $parent_id > 0 ? wc_get_product($main_product_id) : $product;

        $recommended_products = [];
        $exclude_ids = [$product_id, $main_product_id];

        // ۱. بررسی محصولات مکمل اختصاصی که خود مدیر به صورت مستقیم برای کالا در ووکامرس تعریف کرده
        $direct_cross_sells = $main_product ? $main_product->get_cross_sell_ids() : [];
        if (!empty($direct_cross_sells) && is_array($direct_cross_sells)) {
            $recommended_products = wc_get_products([
                'include'      => $direct_cross_sells,
                'status'       => 'publish',
                'stock_status' => 'instock',
                'limit'        => 4,
            ]);
        }

        // ۲. اگر مکمل مستقیم نداشت یا تعداد کمتر از ۳ عدد بود، از دسته‌بندی‌های مکمل استفاده کن
        if (count($recommended_products) < 3) {
            $cat_ids = wc_get_product_term_ids($main_product_id, 'product_cat');
            $target_cross_cat_ids = [];

            if (!empty($cat_ids)) {
                foreach ($cat_ids as $cat_id) {
                    $saved_cats = get_term_meta($cat_id, '_dakhl_cross_sell_cats', true);
                    if (!empty($saved_cats) && is_array($saved_cats)) {
                        $target_cross_cat_ids = array_merge($target_cross_cat_ids, $saved_cats);
                    }
                    // بررسی دسته والد در صورت خالی بودن
                    $parent_term_id = wp_get_term_taxonomy_parent_id($cat_id, 'product_cat');
                    if ($parent_term_id > 0) {
                        $parent_saved_cats = get_term_meta($parent_term_id, '_dakhl_cross_sell_cats', true);
                        if (!empty($parent_saved_cats) && is_array($parent_saved_cats)) {
                            $target_cross_cat_ids = array_merge($target_cross_cat_ids, $parent_saved_cats);
                        }
                    }
                }
            }

            $target_cross_cat_ids = array_unique(array_filter($target_cross_cat_ids));

            if (!empty($target_cross_cat_ids)) {
                $needed_count = 4 - count($recommended_products);
                $already_included = array_map(function($p) { return $p->get_id(); }, $recommended_products);
                $final_exclude = array_unique(array_merge($exclude_ids, $already_included));

                $cat_products = wc_get_products([
                    'tax_query'    => [
                        [
                            'taxonomy' => 'product_cat',
                            'field'    => 'term_id',
                            'terms'    => array_values($target_cross_cat_ids),
                            'operator' => 'IN',
                        ],
                    ],
                    'status'       => 'publish',
                    'stock_status' => 'instock',
                    'exclude'      => $final_exclude,
                    'orderby'      => 'popularity',
                    'order'        => 'DESC',
                    'limit'        => $needed_count,
                ]);

                if (!empty($cat_products)) {
                    $recommended_products = array_merge($recommended_products, $cat_products);
                }
            }
        }

        $added_product_data = [
            'id'        => $product->get_id(),
            'title'     => $product->get_name(),
            'image_url' => $product->get_image_id() ? wp_get_attachment_image_url($product->get_image_id(), 'woocommerce_thumbnail') : wc_placeholder_img_src(),
        ];

        // رندر نوار پیشرفت ارسال رایگان متناسب با سبد خرید فعلی
        ob_start();
        if (class_exists('\\Dakhl\\Core\\WooCommerceCustomizations')) {
            \Dakhl\Core\WooCommerceCustomizations::render_free_shipping_progress_bar('cross-sell');
        }
        $fsp_html = ob_get_clean();

        // اگر هیچ کالای مکملی پیدا نشد
        if (empty($recommended_products)) {
            wp_send_json_success([
                'has_products'  => false,
                'html'          => '',
                'count'         => 0,
                'added_product' => $added_product_data,
                'fsp_html'      => $fsp_html,
            ]);
        }

        // رندر کارت‌های محصولات مشابه تصویر دیجی‌کالا
        ob_start();
        foreach ($recommended_products as $rec_prod) {
            self::render_single_cross_sell_card($rec_prod);
        }
        $html = ob_get_clean();

        wp_send_json_success([
            'has_products'  => true,
            'html'          => $html,
            'count'         => count($recommended_products),
            'added_product' => $added_product_data,
            'fsp_html'      => $fsp_html,
        ]);
    }

    /**
     * رندر ساختار یک کارت محصول مکمل
     * 
     * @param \WC_Product $prod
     */
    private static function render_single_cross_sell_card($prod) {
        $id         = $prod->get_id();
        $title      = $prod->get_name();
        $permalink  = $prod->get_permalink();
        $image_id   = $prod->get_image_id();
        $image_url  = $image_id ? wp_get_attachment_image_url($image_id, 'woocommerce_thumbnail') : wc_placeholder_img_src();
        $rating     = $prod->get_average_rating();
        $is_simple  = $prod->is_type('simple');

        // محاسبه قیمت و تخفیف به صورت اختصاصی برای جلوگیری از نمادهای تکراری
        $is_on_sale    = $prod->is_on_sale();
        $regular_price = (float) $prod->get_regular_price();
        $sale_price    = (float) $prod->get_sale_price();
        $current_price = (float) $prod->get_price();

        if ($prod->is_type('variable')) {
            $regular_price = (float) $prod->get_variation_regular_price('min', true);
            $sale_price    = (float) $prod->get_variation_sale_price('min', true);
            $current_price = (float) $prod->get_variation_price('min', true);
            $is_on_sale    = ($sale_price > 0 && $regular_price > $sale_price);
        }

        $discount_percent = 0;
        if ($is_on_sale && $regular_price > 0 && $sale_price > 0 && $regular_price > $sale_price) {
            $discount_percent = round((($regular_price - $sale_price) / $regular_price) * 100);
        }

        // استخراج رنگ یا ویژگی شاخص در صورت وجود
        $attribute_label = '';
        $attributes = $prod->get_attributes();
        if (!empty($attributes)) {
            foreach ($attributes as $attr) {
                if ($attr->is_taxonomy()) {
                    $terms = wc_get_product_terms($id, $attr->get_name(), ['fields' => 'names']);
                    if (!empty($terms) && !is_wp_error($terms)) {
                        $taxonomy_obj = get_taxonomy($attr->get_name());
                        $attr_name = $taxonomy_obj ? $taxonomy_obj->labels->singular_name : 'ویژگی';
                        $attribute_label = esc_html($attr_name) . ': ' . esc_html(implode('، ', array_slice($terms, 0, 2)));
                        break;
                    }
                }
            }
        }
        ?>
        <div class="dakhl-cs-item-card" data-product-id="<?php echo esc_attr($id); ?>">
            <!-- تصویر محصول و دکمه مثبت افزودن -->
            <div class="dakhl-cs-thumb-wrapper">
                <a href="<?php echo esc_url($permalink); ?>" class="dakhl-cs-thumb-link" target="_blank" rel="noopener">
                    <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy" width="80" height="80">
                </a>
                
                <?php if ($is_simple) : ?>
                    <button type="button" class="dakhl-cs-quick-add-btn" data-product-id="<?php echo esc_attr($id); ?>" title="افزودن مستقیم به سبد خرید" aria-label="افزودن به سبد">
                        <svg class="icon-plus" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                        <svg class="icon-check" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="display:none;">
                            <polyline points="20 6 9 17 4 12"></polyline>
                        </svg>
                        <span class="icon-spin" style="display:none;"></span>
                    </button>
                <?php else : ?>
                    <a href="<?php echo esc_url($permalink); ?>" class="dakhl-cs-quick-add-btn is-variable" title="مشاهده گزینه‌ها و انتخاب مدل" aria-label="انتخاب گزینه‌ها">
                        <svg class="icon-plus" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="12" y1="5" x2="12" y2="19"></line>
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                        </svg>
                    </a>
                <?php endif; ?>
            </div>

            <!-- جزئیات کالا -->
            <div class="dakhl-cs-info">
                <h4 class="dakhl-cs-title">
                    <a href="<?php echo esc_url($permalink); ?>" title="<?php echo esc_attr($title); ?>" target="_blank" rel="noopener">
                        <?php echo esc_html($title); ?>
                    </a>
                </h4>

                <div class="dakhl-cs-meta-row">
                    <?php if ($rating > 0) : ?>
                        <div class="dakhl-cs-rating">
                            <span class="dakhl-cs-rate-num"><?php echo esc_html(Helper::to_persian_num(number_format((float)$rating, 1, '.', ''))); ?></span>
                            <span class="dakhl-cs-star">★</span>
                        </div>
                    <?php endif; ?>

                    <?php if (!empty($attribute_label)) : ?>
                        <div class="dakhl-cs-attr-text">
                            <?php echo $attribute_label; ?>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="dakhl-cs-price-wrap">
                    <?php if ($discount_percent > 0) : ?>
                        <div class="dakhl-cs-price-box is-discounted">
                            <div class="dakhl-cs-discount-top">
                                <del class="dakhl-cs-regular-price"><?php echo Helper::to_persian_num(number_format($regular_price)); ?></del>
                                <span class="dakhl-cs-discount-badge"><?php echo Helper::to_persian_num($discount_percent); ?>٪</span>
                            </div>
                            <div class="dakhl-cs-current-price">
                                <span class="dakhl-cs-currency-unit"><?php echo class_exists('\Dakhl\Core\DakhlCurrency') ? \Dakhl\Core\DakhlCurrency::get_toman_svg('currentColor') : 'تومان'; ?></span>
                                <span class="dakhl-cs-price-val"><?php echo Helper::to_persian_num(number_format($sale_price)); ?></span>
                            </div>
                        </div>
                    <?php else : ?>
                        <div class="dakhl-cs-price-box">
                            <div class="dakhl-cs-current-price">
                                <span class="dakhl-cs-currency-unit"><?php echo class_exists('\Dakhl\Core\DakhlCurrency') ? \Dakhl\Core\DakhlCurrency::get_toman_svg('currentColor') : 'تومان'; ?></span>
                                <span class="dakhl-cs-price-val"><?php echo Helper::to_persian_num(number_format($current_price)); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <?php
    }

    /**
     * افزودن سریع کالای مکمل به سبد با ایجکس
     */
    public static function ajax_quick_add_cross_sell() {
        check_ajax_referer('dakhl_cross_sell_nonce', 'nonce');

        $product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
        if ($product_id <= 0) {
            wp_send_json_error(['message' => 'کالای نامعتبر است.']);
        }

        $cart_item_key = WC()->cart->add_to_cart($product_id, 1);
        if ($cart_item_key) {
            \WC_AJAX::get_refreshed_fragments();
        } else {
            wp_send_json_error(['message' => 'امکان افزودن کالا وجود ندارد.']);
        }
    }
}
