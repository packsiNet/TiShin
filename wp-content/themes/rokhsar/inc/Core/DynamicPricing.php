<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * سامانه قیمت‌گذاری پویا، فروش پلکانی و نرخ ویژه همکاران در قالب رخسار
 * 
 * @package Dakhl
 */
class DynamicPricing {

    const WHOLESALE_ROLE = 'dakhl_wholesale';

    public static function init() {
        if (!class_exists('WooCommerce')) {
            return;
        }

        // ثبت نقش کاربری همکار در سیستم
        add_action('init', [__CLASS__, 'register_wholesale_role']);

        // فیلدهای سطح دسترسی همکار در پروفایل کاربر
        add_action('show_user_profile', [__CLASS__, 'render_user_profile_fields']);
        add_action('edit_user_profile', [__CLASS__, 'render_user_profile_fields']);
        add_action('personal_options_update', [__CLASS__, 'save_user_profile_fields']);
        add_action('edit_user_profile_update', [__CLASS__, 'save_user_profile_fields']);

        // محاسبه قطعی قیمت در سبد خرید منحصراً در سمت سرور
        add_action('woocommerce_before_calculate_totals', [__CLASS__, 'apply_cart_dynamic_pricing'], 20, 1);

        // نمایش قیمت قبل و بعد از تخفیف در جدول سبد خرید
        add_filter('woocommerce_cart_item_price', [__CLASS__, 'filter_cart_item_price_display'], 20, 3);
        add_filter('woocommerce_cart_item_subtotal', [__CLASS__, 'filter_cart_item_subtotal_display'], 20, 3);

        // ممانعت از تداخل و اعمال همزمان کوپن تخفیف با قیمت پلکانی (جهت امنیت و سودآوری)
        add_filter('woocommerce_coupon_is_valid_for_product', [__CLASS__, 'prevent_coupon_stacking'], 20, 4);

        // نمایش جدول تعاملی پله‌های تخفیف در بخش پایین ستون وسط معرفی محصول
        add_action('woocommerce_single_product_summary', [__CLASS__, 'render_single_product_tiered_table'], 35);

        // نوار پیشرفت پاداش در سبد خرید (جهت رفع تداخل با نوار پیشرفت اصلی غیرفعال شد)
        // add_action('woocommerce_before_cart_table', [__CLASS__, 'render_cart_reward_progress_bar'], 10);
        add_action('dakhl_mini_cart_top', [__CLASS__, 'render_cart_reward_progress_bar'], 10);

        // بارگذاری استایل‌ها و رفتارهای تعاملی سمت کاربر
        add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets'], 30);
    }

    /**
     * ثبت نقش کاربری ویژه همکاران در صورتی که تعریف نشده باشد
     */
    public static function register_wholesale_role() {
        if (!get_role(self::WHOLESALE_ROLE)) {
            $role_title = Helper::get_option('dynamic_pricing_wholesale_role_name', 'همکار و خریدار عمده');
            add_role(self::WHOLESALE_ROLE, $role_title, [
                'read' => true,
            ]);
        }
    }

    /**
     * بررسی اینکه آیا کاربر جاری سطح دسترسی همکار دارد یا خیر
     */
    public static function is_user_wholesale($user_id = null) {
        if (!$user_id) {
            $user_id = get_current_user_id();
        }

        if (!$user_id) {
            return false;
        }

        $user = get_userdata($user_id);
        if (!$user) {
            return false;
        }

        // بررسی نقش همکار یا مدیر فروشگاه
        if (in_array(self::WHOLESALE_ROLE, (array) $user->roles, true) || in_array('administrator', (array) $user->roles, true)) {
            return true;
        }

        // بررسی وضعیت دستی متادیتای کاربر
        $is_wholesale_meta = get_user_meta($user_id, '_dakhl_is_wholesale_customer', true);
        return $is_wholesale_meta === 'yes';
    }

    /**
     * افزودن فیلد تعیین سطح همکار در ویرایش کاربر پیشخوان وردپرس
     */
    public static function render_user_profile_fields($user) {
        if (!current_user_can('promote_users')) {
            return;
        }

        $is_wholesale = get_user_meta($user->ID, '_dakhl_is_wholesale_customer', true);
        ?>
        <div style="background: #faf5ff; border: 1px solid #e9d5ff; border-radius: 12px; padding: 18px 24px; margin: 25px 0; max-width: 800px;">
            <h3 style="margin-top: 0; color: #7e22ce; font-size: 16px; font-weight: 800; display: flex; align-items: center; gap: 8px;">
                <span>🏷️</span>
                <span>تنظیمات همکاری و فروش عمده رخسار</span>
            </h3>
            <table class="form-table" style="margin-bottom: 0;">
                <tr>
                    <th scope="row" style="font-weight: 700; color: #334155;">تأیید به عنوان خریدار همکار:</th>
                    <td>
                        <label for="_dakhl_is_wholesale_customer" style="font-weight: 600; cursor: pointer;">
                            <input type="checkbox" name="_dakhl_is_wholesale_customer" id="_dakhl_is_wholesale_customer" value="yes" <?php checked($is_wholesale, 'yes'); ?> />
                            فعال‌سازی قیمت‌های همکاری و عمده برای این حساب کاربری
                        </label>
                        <p class="description" style="margin-top: 6px; color: #64748b;">
                            با فعال بودن این گزینه، کاربر هنگام ورود به حساب خود قیمت‌های ویژه همکاران را روی محصولات دارای نرخ عمده مشاهده و خرید می‌نماید.
                        </p>
                    </td>
                </tr>
            </table>
        </div>
        <?php
    }

    /**
     * ذخیره فیلد همکار در پروفایل کاربر
     */
    public static function save_user_profile_fields($user_id) {
        if (!current_user_can('promote_users')) {
            return;
        }

        $is_wholesale = isset($_POST['_dakhl_is_wholesale_customer']) ? 'yes' : 'no';
        update_user_meta($user_id, '_dakhl_is_wholesale_customer', $is_wholesale);

        $user = get_userdata($user_id);
        if ($user) {
            if ($is_wholesale === 'yes') {
                if (!in_array(self::WHOLESALE_ROLE, (array)$user->roles, true)) {
                    $user->add_role(self::WHOLESALE_ROLE);
                }
            } else {
                $user->remove_role(self::WHOLESALE_ROLE);
            }
        }
    }

    /**
     * دریافت قوانین پلکانی محصول
     */
    public static function get_product_tiered_rules($product_id) {
        $rules_json = get_post_meta($product_id, '_dakhl_tiered_pricing_rules', true);
        if (empty($rules_json)) {
            return [];
        }

        if (is_array($rules_json)) {
            $rules = $rules_json;
        } else {
            $rules = json_decode($rules_json, true);
        }

        if (!is_array($rules)) {
            return [];
        }

        // مرتب‌سازی بر اساس حداقل تعداد صعودی
        usort($rules, function($a, $b) {
            $min_a = isset($a['min_qty']) ? intval($a['min_qty']) : 0;
            $min_b = isset($b['min_qty']) ? intval($b['min_qty']) : 0;
            return $min_a - $min_b;
        });

        return $rules;
    }

    /**
     * محاسبه واحد قیمت نهایی محصول بر اساس تیراژ، نقش کاربری و آفرهای شرطی
     */
    public static function calculate_item_unit_price($product, $qty, $user_id = null) {
        if (!$product || !is_a($product, 'WC_Product')) {
            return null;
        }

        $product_id = $product->get_id();
        $parent_id  = $product->is_type('variation') ? $product->get_parent_id() : $product_id;

        // دریافت قیمت اصلی پایدار از متای محصول جهت جلوگیری از اعمال مکرر تخفیف در حلقه‌های محاسبه توتال
        $db_price = (float) get_post_meta($product_id, '_price', true);
        $db_reg   = (float) get_post_meta($product_id, '_regular_price', true);
        $base_price = $db_price > 0 ? $db_price : ($db_reg > 0 ? $db_reg : (float) $product->get_price());
        if ($base_price <= 0 && $parent_id !== $product_id) {
            $parent_db_price = (float) get_post_meta($parent_id, '_price', true);
            $parent_db_reg   = (float) get_post_meta($parent_id, '_regular_price', true);
            $base_price = $parent_db_price > 0 ? $parent_db_price : $parent_db_reg;
        }

        if ($base_price <= 0) {
            return [
                'applied'       => false,
                'final_price'   => $base_price,
                'original_price'=> $base_price,
                'discount_type' => '',
                'label'         => '',
                'savings'       => 0,
            ];
        }

        $global_enable = Helper::get_option('dynamic_pricing_enable', '1');
        if ((string)$global_enable !== '1') {
            return [
                'applied'       => false,
                'final_price'   => $base_price,
                'original_price'=> $base_price,
                'discount_type' => '',
                'label'         => '',
                'savings'       => 0,
            ];
        }

        // ۱. بررسی قیمت همکار
        $wholesale_enabled = Helper::get_option('dynamic_pricing_wholesale_enable', '1');
        $wholesale_price = (float) get_post_meta($product_id, '_dakhl_wholesale_price', true);
        $wholesale_meta  = get_post_meta($product_id, '_dakhl_enable_wholesale_price', true);
        if ($wholesale_price <= 0 && $parent_id !== $product_id) {
            $wholesale_price = (float) get_post_meta($parent_id, '_dakhl_wholesale_price', true);
            $wholesale_meta  = get_post_meta($parent_id, '_dakhl_enable_wholesale_price', true);
        }
        $product_has_wholesale = ($wholesale_meta === 'yes') || ($wholesale_price > 0);

        if ((string)$wholesale_enabled === '1' && $product_has_wholesale && self::is_user_wholesale($user_id)) {
            $wholesale_min_qty = (int) get_post_meta($product_id, '_dakhl_wholesale_min_qty', true);
            if ($wholesale_min_qty <= 0 && $parent_id !== $product_id) {
                $wholesale_min_qty = (int) get_post_meta($parent_id, '_dakhl_wholesale_min_qty', true);
            }
            if ($wholesale_min_qty < 1) {
                $wholesale_min_qty = 1;
            }

            if ($wholesale_price > 0 && $qty >= $wholesale_min_qty && $wholesale_price < $base_price) {
                $savings = max(0, $base_price - $wholesale_price);
                return [
                    'applied'       => true,
                    'final_price'   => round($wholesale_price, 2),
                    'original_price'=> $base_price,
                    'discount_type' => 'wholesale',
                    'label'         => 'نرخ ویژه همکار',
                    'savings'       => $savings,
                ];
            }
        }

        // ۲. بررسی قیمت‌گذاری پلکانی بر اساس تیراژ خرید
        $rules = self::get_product_tiered_rules($product_id);
        if (empty($rules) && $parent_id !== $product_id) {
            $rules = self::get_product_tiered_rules($parent_id);
        }
        $tiered_meta = get_post_meta($product_id, '_dakhl_enable_tiered_pricing', true);
        if (empty($tiered_meta) && $parent_id !== $product_id) {
            $tiered_meta = get_post_meta($parent_id, '_dakhl_enable_tiered_pricing', true);
        }
        $tiered_enabled = ($tiered_meta === 'yes') || !empty($rules);

        if ($tiered_enabled && !empty($rules)) {
            // مرتب‌سازی نزولی بر اساس حداقل تعداد برای یافتن بالاترین پله منطبق
            $rules_desc = $rules;
            usort($rules_desc, function($a, $b) {
                return intval($b['min_qty']) - intval($a['min_qty']);
            });

            $matched_rule = null;
            foreach ($rules_desc as $rule) {
                $min = isset($rule['min_qty']) ? intval($rule['min_qty']) : 0;
                if ($qty >= $min) {
                    $matched_rule = $rule;
                    break;
                }
            }

            if ($matched_rule) {
                $disc_type = isset($matched_rule['discount_type']) ? $matched_rule['discount_type'] : 'percent';
                $disc_val  = isset($matched_rule['discount_val']) ? (float)$matched_rule['discount_val'] : 0;

                $calculated_price = $base_price;
                if ($disc_type === 'percent' && $disc_val > 0) {
                    $calculated_price = $base_price * (1 - ($disc_val / 100));
                } elseif ($disc_type === 'fixed' && $disc_val > 0) {
                    $calculated_price = max(0, $base_price - $disc_val);
                }

                // سقف ایمنی: قیمت نمی‌تواند منفی شود
                $calculated_price = max(0, round($calculated_price, 2));

                if ($calculated_price < $base_price) {
                    $savings = max(0, $base_price - $calculated_price);
                    return [
                        'applied'       => true,
                        'final_price'   => $calculated_price,
                        'original_price'=> $base_price,
                        'discount_type' => 'tiered',
                        'label'         => 'تخفیف تیراژ پلکانی',
                        'savings'       => $savings,
                        'tier_rule'     => $matched_rule,
                    ];
                }
            }
        }

        // ۳. بررسی آفر شرطی یکی بخر دو تا ببر (یا تخفیف روی تعداد زوج)
        $bogo_enabled = get_post_meta($product_id, '_dakhl_enable_bogo', true) === 'yes';
        if (!$bogo_enabled && $parent_id !== $product_id) {
            $bogo_enabled = get_post_meta($parent_id, '_dakhl_enable_bogo', true) === 'yes';
        }
        if ($bogo_enabled && $qty >= 2) {
            $bogo_buy = (int) get_post_meta($product_id, '_dakhl_bogo_buy_qty', true);
            if ($bogo_buy <= 0 && $parent_id !== $product_id) {
                $bogo_buy = (int) get_post_meta($parent_id, '_dakhl_bogo_buy_qty', true);
            }
            $bogo_disc = (float) get_post_meta($product_id, '_dakhl_bogo_discount_percent', true);
            if ($bogo_disc <= 0 && $parent_id !== $product_id) {
                $bogo_disc = (float) get_post_meta($parent_id, '_dakhl_bogo_discount_percent', true);
            }
            if ($bogo_buy < 2) $bogo_buy = 2;
            if ($bogo_disc <= 0) $bogo_disc = 100; // پیش‌فرض: قلم بعدی رایگان

            // محاسبه تعداد دفعات اعمال آفر
            $discounted_units = floor($qty / $bogo_buy);
            if ($discounted_units > 0) {
                $discount_per_unit = ($base_price * ($bogo_disc / 100));
                $total_discount = $discounted_units * $discount_per_unit;
                $effective_unit_discount = $total_discount / $qty;
                $effective_price = max(0, round($base_price - $effective_unit_discount, 2));

                return [
                    'applied'       => true,
                    'final_price'   => $effective_price,
                    'original_price'=> $base_price,
                    'discount_type' => 'bogo',
                    'label'         => 'آفر خرید چندتایی',
                    'savings'       => max(0, $base_price - $effective_price),
                ];
            }
        }

        return [
            'applied'       => false,
            'final_price'   => $base_price,
            'original_price'=> $base_price,
            'discount_type' => '',
            'label'         => '',
            'savings'       => 0,
        ];
    }

    /**
     * پردازش سبد خرید منحصراً در سمت سرور
     * قیمت محصولات بر اساس تعداد و هویت کاربر در هر درخواست بازنویسی می‌شود
     */
    public static function apply_cart_dynamic_pricing($cart) {
        if (is_admin() && !defined('DOING_AJAX')) {
            return;
        }

        static $is_calculating = false;
        if ($is_calculating) {
            return;
        }

        if ($cart->is_empty()) {
            return;
        }

        $is_calculating = true;
        $user_id = get_current_user_id();

        // تجمیع تعداد کالاها بر اساس شناسه محصول اصلی (جهت اعمال تخفیف تیراژ روی چند تنوع مختلف از یک کالا)
        $parent_quantities = [];
        foreach ($cart->get_cart() as $cart_item) {
            $p = $cart_item['data'];
            if (!$p || !is_a($p, 'WC_Product')) continue;
            $pid = $p->is_type('variation') ? $p->get_parent_id() : $p->get_id();
            $q = (int) $cart_item['quantity'];
            $parent_quantities[$pid] = ($parent_quantities[$pid] ?? 0) + $q;
        }

        foreach ($cart->get_cart() as $cart_item_key => $cart_item) {
            $product = $cart_item['data'];
            if (!$product || !is_a($product, 'WC_Product')) continue;

            $line_qty = (int) $cart_item['quantity'];
            $parent_id = $product->is_type('variation') ? $product->get_parent_id() : $product->get_id();
            $qualifying_qty = max($line_qty, $parent_quantities[$parent_id] ?? $line_qty);

            $calculation = self::calculate_item_unit_price($product, $qualifying_qty, $user_id);

            if ($calculation && $calculation['applied']) {
                $product->set_price($calculation['final_price']);
                $cart->cart_contents[$cart_item_key]['dakhl_tiered_applied']  = true;
                $cart->cart_contents[$cart_item_key]['dakhl_tiered_label']    = $calculation['label'];
                $cart->cart_contents[$cart_item_key]['dakhl_tiered_original'] = $calculation['original_price'];
                $cart->cart_contents[$cart_item_key]['dakhl_tiered_savings']  = $calculation['savings'];
            } else {
                $product->set_price($calculation['original_price']);
                unset(
                    $cart->cart_contents[$cart_item_key]['dakhl_tiered_applied'],
                    $cart->cart_contents[$cart_item_key]['dakhl_tiered_label'],
                    $cart->cart_contents[$cart_item_key]['dakhl_tiered_original'],
                    $cart->cart_contents[$cart_item_key]['dakhl_tiered_savings']
                );
            }
        }

        $is_calculating = false;
    }

    /**
     * نمایش شیک قیمت در جدول سبد خرید با خط زدن قیمت قبلی و برچسب تخفیف
     */
    public static function filter_cart_item_price_display($price_html, $cart_item, $cart_item_key) {
        if (isset($cart_item['dakhl_tiered_applied']) && $cart_item['dakhl_tiered_applied']) {
            $show_strikethrough = Helper::get_option('dynamic_pricing_cart_show_strikethrough', '1');
            if ((string)$show_strikethrough !== '1') {
                return $price_html;
            }

            $original_price = isset($cart_item['dakhl_tiered_original']) ? (float)$cart_item['dakhl_tiered_original'] : 0;
            $final_price    = (float)$cart_item['data']->get_price();
            $label          = isset($cart_item['dakhl_tiered_label']) ? $cart_item['dakhl_tiered_label'] : 'تخفیف تیراژ';

            if ($original_price > $final_price) {
                $html  = '<div class="dakhl-tiered-cart-price">';
                $html .= '<del class="dakhl-tiered-old-price">' . wc_price($original_price) . '</del>';
                $html .= '<ins class="dakhl-tiered-new-price">' . wc_price($final_price) . '</ins>';
                $html .= '<span class="dakhl-tiered-badge">' . esc_html($label) . '</span>';
                $html .= '</div>';
                return $html;
            }
        }
        return $price_html;
    }

    /**
     * نمایش ساب‌توتال خطی در سبد خرید با خط زدن قیمت اصلی
     */
    public static function filter_cart_item_subtotal_display($subtotal_html, $cart_item, $cart_item_key) {
        if (isset($cart_item['dakhl_tiered_applied']) && $cart_item['dakhl_tiered_applied']) {
            $show_strikethrough = Helper::get_option('dynamic_pricing_cart_show_strikethrough', '1');
            if ((string)$show_strikethrough !== '1') {
                return $subtotal_html;
            }

            $original_unit_price = isset($cart_item['dakhl_tiered_original']) ? (float)$cart_item['dakhl_tiered_original'] : 0;
            $qty = isset($cart_item['quantity']) ? (int)$cart_item['quantity'] : 1;
            $original_subtotal = $original_unit_price * $qty;
            $final_subtotal = (float)$cart_item['data']->get_price() * $qty;

            if ($original_subtotal > $final_subtotal) {
                $html  = '<div class="dakhl-tiered-cart-subtotal">';
                $html .= '<del class="dakhl-tiered-old-subtotal">' . wc_price($original_subtotal) . '</del>';
                $html .= '<ins class="dakhl-tiered-new-subtotal">' . wc_price($final_subtotal) . '</ins>';
                $html .= '</div>';
                return $html;
            }
        }
        return $subtotal_html;
    }

    /**
     * جلوگیری از تداخل کوپن تخفیف با قیمت‌های پلکانی
     */
    public static function prevent_coupon_stacking($valid, $product, $coupon, $values) {
        $prevent_stacking = Helper::get_option('dynamic_pricing_prevent_coupon_stacking', '1');
        if ((string)$prevent_stacking !== '1') {
            return $valid;
        }

        if (isset($values['dakhl_tiered_applied']) && $values['dakhl_tiered_applied']) {
            return false;
        }

        return $valid;
    }

    /**
     * نمایش جدول تعاملی پله‌های تخفیف در صفحه محصول
     */
    public static function render_single_product_tiered_table($passed_product = null, $is_mobile = false) {
        global $product;
        if ($passed_product && is_a($passed_product, 'WC_Product')) {
            $product = $passed_product;
        }
        if (!$product || !is_a($product, 'WC_Product')) {
            return;
        }

        $global_enable = Helper::get_option('dynamic_pricing_enable', '1');
        if ((string)$global_enable !== '1') {
            return;
        }

        $product_id = $product->get_id();
        $rules = self::get_product_tiered_rules($product_id);
        $tiered_meta = get_post_meta($product_id, '_dakhl_enable_tiered_pricing', true);
        $tiered_enabled = ($tiered_meta === 'yes') || !empty($rules);

        $wholesale_enabled = Helper::get_option('dynamic_pricing_wholesale_enable', '1');
        $wholesale_price = (float) get_post_meta($product_id, '_dakhl_wholesale_price', true);
        $wholesale_meta  = get_post_meta($product_id, '_dakhl_enable_wholesale_price', true);
        $has_wholesale = (string)$wholesale_enabled === '1' && (($wholesale_meta === 'yes') || ($wholesale_price > 0));

        if (!$tiered_enabled && !$has_wholesale) {
            return;
        }

        $current_price = (float)$product->get_price();
        $regular_price = (float)$product->get_regular_price();
        $base_price    = $current_price > 0 ? $current_price : $regular_price;
        if ($base_price <= 0 && $product->is_type('variable')) {
            $base_price = (float)$product->get_variation_price('min');
            if ($base_price <= 0) {
                $base_price = (float)$product->get_variation_regular_price('min');
            }
        }

        $is_user_wholesale = self::is_user_wholesale();
        $table_title = Helper::get_option('dynamic_pricing_table_title', 'جدول تخفیف پلکانی بر اساس تعداد');
        ?>
        <div class="dakhl-tiered-pricing-box" data-product-id="<?php echo esc_attr($product_id); ?>" data-base-price="<?php echo esc_attr($base_price); ?>">
            <div class="dakhl-tiered-header">
                <div class="dakhl-tiered-title">
                    <span class="dakhl-tiered-icon"><?php echo Helper::get_icon('discount'); ?></span>
                    <span><?php echo esc_html($table_title); ?></span>
                </div>
                <?php if ($has_wholesale && $is_user_wholesale) : ?>
                <div class="dakhl-tiered-partner-pill">
                    <span>👑</span>
                    <span>تعرفه ویژه همکار فعال است</span>
                </div>
                <?php endif; ?>
            </div>

            <div class="dakhl-tiered-table-wrap">
                <table class="dakhl-tiered-table">
                    <thead>
                        <tr>
                            <th>تعداد سفارش</th>
                            <th>قیمت هر عدد</th>
                            <th>میزان تخفیف</th>
                        </tr>
                    </thead>
                    <tbody>
                        <!-- ردیف خرید تکی عادی -->
                        <tr class="dakhl-tier-row active" data-min-qty="1" data-unit-price="<?php echo esc_attr($base_price); ?>" data-disc-percent="0" data-disc-type="none" data-disc-val="0">
                            <td class="dakhl-tier-qty">خرید تکی</td>
                            <td class="dakhl-tier-price"><?php echo Helper::to_persian_num(wc_price($base_price)); ?></td>
                            <td class="dakhl-tier-discount"><span class="dakhl-tier-base-label">قیمت پایه</span></td>
                        </tr>

                        <?php 
                        if (!empty($rules)) :
                            foreach ($rules as $rule) :
                                $min = isset($rule['min_qty']) ? intval($rule['min_qty']) : 1;
                                $type = isset($rule['discount_type']) ? $rule['discount_type'] : 'percent';
                                $val  = isset($rule['discount_val']) ? (float)$rule['discount_val'] : 0;

                                $unit_price = $base_price;
                                $disc_text = '';
                                if ($type === 'percent') {
                                    $unit_price = $base_price * (1 - ($val / 100));
                                    $disc_text = '٪' . Helper::to_persian_num($val);
                                } else {
                                    $unit_price = max(0, $base_price - $val);
                                    $disc_text = Helper::to_persian_num(number_format_i18n($val)) . ' تومان';
                                }
                                $qty_label = 'از ' . Helper::to_persian_num($min) . ' عدد به بالا';
                                ?>
                                <tr class="dakhl-tier-row" data-min-qty="<?php echo esc_attr($min); ?>" data-unit-price="<?php echo esc_attr($unit_price); ?>" data-disc-percent="<?php echo esc_attr($type === 'percent' ? $val : 0); ?>" data-disc-type="<?php echo esc_attr($type); ?>" data-disc-val="<?php echo esc_attr($val); ?>">
                                    <td class="dakhl-tier-qty"><?php echo esc_html($qty_label); ?></td>
                                    <td class="dakhl-tier-price"><?php echo Helper::to_persian_num(wc_price($unit_price)); ?></td>
                                    <td class="dakhl-tier-discount">
                                        <span class="dakhl-tier-badge"><?php echo esc_html($disc_text); ?></span>
                                    </td>
                                </tr>
                                <?php
                            endforeach;
                        endif;
                        ?>

                        <?php if ($has_wholesale && $is_user_wholesale) : 
                            $ws_price = (float) get_post_meta($product_id, '_dakhl_wholesale_price', true);
                            $ws_min   = (int) get_post_meta($product_id, '_dakhl_wholesale_min_qty', true);
                            if ($ws_min < 1) $ws_min = 1;
                        ?>
                        <tr class="dakhl-tier-row is-wholesale-row" data-min-qty="<?php echo esc_attr($ws_min); ?>" data-unit-price="<?php echo esc_attr($ws_price); ?>" data-disc-percent="0" data-disc-type="fixed" data-disc-val="<?php echo esc_attr(max(0, $base_price - $ws_price)); ?>">
                            <td class="dakhl-tier-qty"><?php echo esc_html('از ' . Helper::to_persian_num($ws_min) . ' عدد به بالا (همکار)'); ?></td>
                            <td class="dakhl-tier-price"><?php echo Helper::to_persian_num(wc_price($ws_price)); ?></td>
                            <td class="dakhl-tier-discount">
                                <span class="dakhl-tier-badge is-gold">قیمت همکار</span>
                            </td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            
            <div class="dakhl-tiered-footer">
                <span class="dakhl-tiered-hint">💡 برای اعمال هر پله، روی سطر مربوط به آن کلیک کنید.</span>
            </div>
        </div>
        <?php
    }

    /**
     * رندر جدول پلکانی ویژه نمایش در موبایل در فضای خالی میان بدنه محصول
     */
    public static function render_single_product_tiered_table_mobile() {
        self::render_single_product_tiered_table(null, true);
    }

    /**
     * اجرای پشتیبان برای قالب‌هایی که از باکس خرید اختصاصی استفاده نمی‌کنند
     */
    public static function render_single_product_tiered_table_fallback() {
        if ((string)Helper::get_option('product_desktop_buy_box_enable', '1') !== '1') {
            self::render_single_product_tiered_table();
        }
    }

    /**
     * نوار پیشرفت پاداش در سبد خرید (افزایش میانگین سبد و ترغیب به خرید بیشتر)
     */
    public static function render_cart_reward_progress_bar() {
        if (!function_exists('WC') || !WC()->cart) {
            return;
        }

        // اگر سبد خرید نیازی به ارسال فیزیکی ندارد (مثل شارژ کیف پول)، نوار ارسال رایگان نمایش داده نشود
        if (!WC()->cart->needs_shipping()) {
            return;
        }

        $enable = Helper::get_option('dynamic_pricing_cart_progress_enable', '1');
        if ((string)$enable !== '1') {
            return;
        }

        $threshold = (float) Helper::get_option('dynamic_pricing_cart_progress_threshold', '500000');
        if ($threshold <= 0) {
            return;
        }

        $subtotal = (float) WC()->cart->get_subtotal();
        $reward_text = Helper::get_option('dynamic_pricing_cart_progress_reward_text', 'ارسال رایگان کل سفارش');

        $remaining = max(0, $threshold - $subtotal);
        $percent = min(100, round(($subtotal / $threshold) * 100));
        ?>
        <div class="dakhl-cart-progress-box">
            <div class="dakhl-cart-progress-header">
                <?php if ($remaining <= 0) : ?>
                    <span class="dakhl-progress-congrats">🎉 تبریک! شما به پاداش <strong><?php echo esc_html($reward_text); ?></strong> دست یافتید!</span>
                <?php else : ?>
                    <span class="dakhl-progress-text">تنها <strong><?php echo wc_price($remaining); ?></strong> تا دریافت <strong><?php echo esc_html($reward_text); ?></strong> فاصله دارید!</span>
                <?php endif; ?>
                <span class="dakhl-progress-percent"><?php echo esc_html($percent . '٪'); ?></span>
            </div>
            <div class="dakhl-progress-track">
                <div class="dakhl-progress-bar" style="width: <?php echo esc_attr($percent); ?>%;"></div>
            </div>
        </div>
        <?php
    }

    /**
     * بارگذاری کدهای سبک استایل و جاوااسکریپت فرانت‌اند
     */
    public static function enqueue_assets() {
        if (!class_exists('WooCommerce')) {
            return;
        }

        $buy_btn_bg = Helper::get_option('product_btn_cart_bg', '');
        $tiered_accent = !empty($buy_btn_bg) ? esc_attr($buy_btn_bg) : 'var(--dakhl-primary, #ec4899)';

        $custom_css = ":root { --dakhl-tiered-accent: {$tiered_accent}; }\n" . <<<'CSS'
        .dakhl-tiered-pricing-box {
            background: linear-gradient(135deg, color-mix(in srgb, var(--dakhl-tiered-accent) 5%, #ffffff) 0%, color-mix(in srgb, var(--dakhl-tiered-accent) 9%, #ffffff) 50%, color-mix(in srgb, var(--dakhl-tiered-accent) 15%, #ffffff) 100%) !important;
            border: 1.5px solid color-mix(in srgb, var(--dakhl-tiered-accent) 32%, #cbd5e1) !important;
            border-radius: 16px !important;
            padding: 12px 14px !important;
            margin-bottom: 12px !important;
            box-shadow: 0 4px 16px -2px color-mix(in srgb, var(--dakhl-tiered-accent) 12%, transparent) !important;
            box-sizing: border-box !important;
            width: 100% !important;
            position: relative !important;
            overflow: hidden !important;
            font-feature-settings: "ss01", "ss02" !important;
        }
        .dakhl-tiered-pricing-box::before {
            content: "" !important;
            position: absolute !important;
            top: 0 !important;
            right: 0 !important;
            bottom: 0 !important;
            width: 4px !important;
            background: linear-gradient(180deg, var(--dakhl-tiered-accent) 0%, color-mix(in srgb, var(--dakhl-tiered-accent) 50%, transparent) 100%) !important;
            border-radius: 4px 0 0 4px !important;
            z-index: 2 !important;
        }
        .dakhl-tiered-header {
            display: flex !important;
            justify-content: space-between !important;
            align-items: center !important;
            margin-bottom: 10px !important;
        }
        .dakhl-tiered-title {
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
            font-size: 13px !important;
            font-weight: 800 !important;
            color: var(--dakhl-tiered-accent) !important;
            line-height: 1.2 !important;
        }
        .dakhl-tiered-icon {
            width: 18px !important;
            height: 18px !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            flex-shrink: 0 !important;
            color: var(--dakhl-tiered-accent) !important;
            margin-top: -3px !important; /* تراز دقیق اپتیکال با متن فونت فارسی */
        }
        .dakhl-tiered-icon svg {
            width: 18px !important;
            height: 18px !important;
            display: block !important;
        }
        .dakhl-tiered-partner-pill {
            background: #fef08a !important;
            color: #854d0e !important;
            font-size: 10px !important;
            font-weight: 700 !important;
            padding: 2px 8px !important;
            border-radius: 100px !important;
            display: flex !important;
            align-items: center !important;
            gap: 4px !important;
        }
        .dakhl-tiered-table-wrap {
            width: 100% !important;
            box-sizing: border-box !important;
            padding: 2px 1px !important;
            overflow: visible !important;
        }
        .dakhl-tiered-table {
            width: 100% !important;
            table-layout: fixed !important;
            border-collapse: separate !important;
            border-spacing: 0 5px !important;
            font-size: 11px !important;
            margin: 0 !important;
        }
        .dakhl-tiered-table th {
            text-align: right !important;
            padding: 3px 8px !important;
            color: #64748b !important;
            font-weight: 700 !important;
            border-bottom: 1px dashed color-mix(in srgb, var(--dakhl-tiered-accent) 25%, #cbd5e1) !important;
            white-space: nowrap !important;
            box-sizing: border-box !important;
            font-size: 10.5px !important;
        }
        .dakhl-tiered-table th:first-child,
        .dakhl-tiered-table td:first-child {
            width: 38% !important;
            text-align: right !important;
        }
        .dakhl-tiered-table th:nth-child(2),
        .dakhl-tiered-table td:nth-child(2) {
            width: 34% !important;
            text-align: center !important;
        }
        .dakhl-tiered-table th:nth-child(3),
        .dakhl-tiered-table td:nth-child(3) {
            width: 28% !important;
            text-align: left !important;
        }
        .dakhl-tier-row {
            cursor: pointer !important;
            transform: none !important;
            user-select: none !important;
            -webkit-tap-highlight-color: transparent !important;
        }
        .dakhl-tier-row:hover {
            transform: none !important;
        }
        .dakhl-tier-row td {
            padding: 8px 10px !important;
            color: #1e293b !important;
            vertical-align: middle !important;
            white-space: nowrap !important;
            box-sizing: border-box !important;
            background: rgba(255, 255, 255, 0.75) !important;
            border-top: 1.5px solid transparent !important;
            border-bottom: 1.5px solid transparent !important;
            border-left: none !important;
            border-right: none !important;
            transition: background 0.2s ease, border-color 0.2s ease !important;
        }
        .dakhl-tier-row:hover td {
            background: #ffffff !important;
        }
        .dakhl-tier-row td:first-child {
            border-radius: 0 9999px 9999px 0 !important;
            border-right: 1.5px solid transparent !important;
            border-left: none !important;
            padding-right: 14px !important;
        }
        .dakhl-tier-row td:nth-child(2) {
            border-left: none !important;
            border-right: none !important;
        }
        .dakhl-tier-row td:last-child {
            border-radius: 9999px 0 0 9999px !important;
            border-left: 1.5px solid transparent !important;
            border-right: none !important;
            padding-left: 14px !important;
        }
        .dakhl-tier-row.active td {
            background: color-mix(in srgb, var(--dakhl-tiered-accent) 12%, #ffffff) !important;
            border-top: 1.5px solid var(--dakhl-tiered-accent) !important;
            border-bottom: 1.5px solid var(--dakhl-tiered-accent) !important;
        }
        .dakhl-tier-row.active td:first-child {
            border-right: 1.5px solid var(--dakhl-tiered-accent) !important;
            border-left: none !important;
        }
        .dakhl-tier-row.active td:nth-child(2) {
            border-left: none !important;
            border-right: none !important;
        }
        .dakhl-tier-row.active td:last-child {
            border-left: 1.5px solid var(--dakhl-tiered-accent) !important;
            border-right: none !important;
        }
        .dakhl-tier-qty {
            font-size: 11px !important;
            font-weight: 700 !important;
            color: #1e293b !important;
        }
        td.dakhl-tier-price,
        .dakhl-tiered-table td.dakhl-tier-price {
            display: table-cell !important;
            text-align: center !important;
            vertical-align: middle !important;
            white-space: nowrap !important;
        }
        .dakhl-tier-price .amount,
        .dakhl-tier-price bdi {
            font-size: 13.5px !important;
            font-weight: 800 !important;
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            gap: 3px !important;
            color: inherit !important;
            white-space: nowrap !important;
            vertical-align: middle !important;
        }
        .dakhl-tier-row td.dakhl-tier-price,
        .dakhl-tier-row td.dakhl-tier-price * {
            color: #1e293b !important;
        }
        .dakhl-tier-row.active td.dakhl-tier-price,
        .dakhl-tier-row.active td.dakhl-tier-price * {
            color: var(--dakhl-tiered-accent) !important;
        }
        .dakhl-tier-price .woocommerce-Price-currencySymbol,
        .dakhl-tier-price .dakhl-toman-symbol,
        .dakhl-tier-price svg {
            font-size: 9px !important;
            width: 12px !important;
            height: 12px !important;
            opacity: 0.75 !important;
            transform: scale(0.8) !important; /* بج تومان ریزتر */
            display: inline-block !important;
            vertical-align: middle !important;
        }
        .dakhl-tier-badge {
            background: color-mix(in srgb, var(--dakhl-tiered-accent) 14%, #ffffff) !important;
            color: var(--dakhl-tiered-accent) !important;
            padding: 3px 9px !important;
            border-radius: 9999px !important; /* کپسولی */
            font-weight: 800 !important;
            font-size: 10px !important;
            display: inline-block !important;
            line-height: 1.2 !important;
            border: 1px solid color-mix(in srgb, var(--dakhl-tiered-accent) 25%, transparent) !important;
        }
        .dakhl-tier-badge.is-gold {
            background: #fef9c3 !important;
            color: #854d0e !important;
            border-color: #fde047 !important;
        }
        .dakhl-tier-base-label {
            color: #64748b !important;
            background: rgba(241, 245, 249, 0.85) !important;
            padding: 3px 8px !important;
            border-radius: 9999px !important; /* کپسولی */
            font-size: 10px !important;
            font-weight: 600 !important;
            border: 1px solid #e2e8f0 !important;
        }
        .dakhl-tiered-footer {
            margin-top: 8px !important;
            text-align: center !important;
        }
        .dakhl-tiered-hint {
            font-size: 10.5px !important;
            color: #64748b !important;
            font-weight: 600 !important;
        }

        /* جای‌گذاری کامل جدول تخفیف پلکانی در بخش پایینی ستون وسط محصول (دسکتاپ و موبایل) */
        .dakhl-buy-box .dakhl-tiered-pricing-box {
            display: none !important;
        }
        .dakhl-middle-col .dakhl-tiered-pricing-box,
        .dakhl-tiered-pricing-box {
            display: block !important;
            width: 100% !important;
            margin: 18px 0 20px !important;
            box-sizing: border-box !important;
        }

        .dakhl-cart-progress-box {
            background: #faf5ff;
            border: 1px solid #e9d5ff;
            border-radius: 12px;
            padding: 12px 16px;
            margin-bottom: 18px;
        }
        .dakhl-cart-progress-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 12.5px;
            margin-bottom: 8px;
            color: #4c1d95;
        }
        .dakhl-progress-track {
            height: 7px;
            background: #e9d5ff;
            border-radius: 100px;
            overflow: hidden;
        }
        .dakhl-progress-bar {
            height: 100%;
            background: linear-gradient(90deg, #a855f7, #7e22ce);
            border-radius: 100px;
            transition: width 0.4s ease;
        }

        /* بخش کپسول‌های ضمانت و نمادهای اعتماد داخل باکس خرید سمت چپ */
        @media (min-width: 992px) {
            .dakhl-buy-box .dakhl-guarantees {
                display: none !important;
            }
        }
        .dakhl-buy-box-guarantees {
            margin: 2px 0 8px 0 !important;
            padding: 0 !important;
            border: none !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        .dakhl-buy-box-guarantees .dakhl-guarantees-grid {
            display: flex !important;
            flex-direction: column !important;
            gap: 6px !important;
            width: 100% !important;
            box-sizing: border-box !important;
        }
        .dakhl-buy-box-guarantees .dakhl-guarantee-capsule {
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            height: 34px !important;
            min-height: 34px !important;
            max-height: 34px !important;
            padding: 0 12px !important;
            border-radius: 9px !important;
            border-width: 1px !important;
            border-style: solid !important;
            box-sizing: border-box !important;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
            user-select: none !important;
            text-align: center !important;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02) !important;
            width: 100% !important;
            min-width: 0 !important;
            cursor: default !important;
        }
        .dakhl-buy-box-guarantees .dakhl-guarantee-capsule:hover {
            transform: translateY(-1px) !important;
            box-shadow: 0 3px 8px rgba(15, 23, 42, 0.05) !important;
        }
        .dakhl-buy-box-guarantees .dakhl-capsule-text {
            font-size: 11.5px !important;
            font-weight: 700 !important;
            line-height: 1.2 !important;
            white-space: nowrap !important;
            overflow: hidden !important;
            text-overflow: ellipsis !important;
            color: inherit !important;
            text-align: center !important;
            width: 100% !important;
            min-width: 0 !important;
        }

        /* تم سبز (ضمانت شماره ۱) */
        .dakhl-guarantee-capsule.dakhl-capsule-green {
            background: #f0fdf4 !important;
            border-color: #86efac !important;
            color: #166534 !important;
        }
        .dakhl-guarantee-capsule.dakhl-capsule-green .dakhl-capsule-icon-wrap {
            border: 1.5px solid #bbf7d0 !important;
            color: #16a34a !important;
        }
        .dakhl-guarantee-capsule.dakhl-capsule-green:hover {
            border-color: #4ade80 !important;
            box-shadow: 0 6px 16px -2px rgba(22, 163, 74, 0.18) !important;
        }

        /* تم آبی (ضمانت شماره ۲) */
        .dakhl-guarantee-capsule.dakhl-capsule-blue {
            background: #f0f9ff !important;
            border-color: #7dd3fc !important;
            color: #0369a1 !important;
        }
        .dakhl-guarantee-capsule.dakhl-capsule-blue .dakhl-capsule-icon-wrap {
            border: 1.5px solid #bae6fd !important;
            color: #0284c7 !important;
        }
        .dakhl-guarantee-capsule.dakhl-capsule-blue:hover {
            border-color: #38bdf8 !important;
            box-shadow: 0 6px 16px -2px rgba(2, 132, 199, 0.18) !important;
        }

        /* تم بنفش (ضمانت شماره ۳) */
        .dakhl-guarantee-capsule.dakhl-capsule-purple {
            background: #faf5ff !important;
            border-color: #d8b4fe !important;
            color: #6b21a8 !important;
        }
        .dakhl-guarantee-capsule.dakhl-capsule-purple .dakhl-capsule-icon-wrap {
            border: 1.5px solid #e9d5ff !important;
            color: #9333ea !important;
        }
        .dakhl-guarantee-capsule.dakhl-capsule-purple:hover {
            border-color: #c084fc !important;
            box-shadow: 0 6px 16px -2px rgba(147, 51, 234, 0.18) !important;
        }

        /* تم نارنجی (ضمانت شماره ۴) */
        .dakhl-guarantee-capsule.dakhl-capsule-orange {
            background: #fff7ed !important;
            border-color: #fdba74 !important;
            color: #c2410c !important;
        }
        .dakhl-guarantee-capsule.dakhl-capsule-orange .dakhl-capsule-icon-wrap {
            border: 1.5px solid #fed7aa !important;
            color: #ea580c !important;
        }
        .dakhl-guarantee-capsule.dakhl-capsule-orange:hover {
            border-color: #fb923c !important;
            box-shadow: 0 6px 16px -2px rgba(234, 88, 12, 0.18) !important;
        }

        /* کادر گرادینتی باکس قیمت هنگام فعال شدن تخفیف پلکانی همگام با رنگ دکمه خرید */
        .dakhl-buy-box .dakhl-buy-box-price-row.is-discount-active,
        .dakhl-buy-box-price-row.is-discount-active {
            background: linear-gradient(135deg, #ffffff 0%, color-mix(in srgb, var(--dakhl-tiered-accent) 6%, #ffffff) 45%, color-mix(in srgb, var(--dakhl-tiered-accent) 15%, #ffffff) 100%) !important;
            border: 1.5px solid color-mix(in srgb, var(--dakhl-tiered-accent) 50%, transparent) !important;
            box-shadow: 0 4px 16px -2px color-mix(in srgb, var(--dakhl-tiered-accent) 25%, transparent), 0 0 0 3px color-mix(in srgb, var(--dakhl-tiered-accent) 8%, transparent) !important;
            border-radius: 14px !important;
            transform: translateY(-1px) !important;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        .dakhl-buy-box-price-row.is-discount-active .dakhl-price-label {
            color: var(--dakhl-tiered-accent) !important;
            font-weight: 800 !important;
            transition: color 0.3s ease !important;
        }
        .dakhl-tiered-active-pill {
            display: inline-flex !important;
            align-items: center !important;
            background: var(--dakhl-tiered-accent) !important;
            color: #ffffff !important;
            font-size: 10px !important;
            font-weight: 800 !important;
            padding: 2px 7px !important;
            border-radius: 6px !important;
            margin-right: 5px !important;
            line-height: 1.2 !important;
            letter-spacing: -0.2px !important;
            box-shadow: 0 2px 6px -1px color-mix(in srgb, var(--dakhl-tiered-accent) 45%, transparent) !important;
            animation: dakhlPillPop 0.3s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        @keyframes dakhlPillPop {
            0% { transform: scale(0.85); opacity: 0; }
            100% { transform: scale(1); opacity: 1; }
        }
        .dakhl-buy-box-price-row.is-discount-active .dakhl-buy-box-price .price ins,
        .dakhl-buy-box-price-row.is-discount-active .dakhl-buy-box-price .price > .amount,
        .dakhl-buy-box-price-row.is-discount-active .dakhl-buy-box-price .price bdi {
            color: var(--dakhl-tiered-accent) !important;
        }

        /* افکت گرادیانت رویایی و درخشان باکس خرید موبایل هنگام فعال شدن تخفیف پلکانی */
        .dakhl-mobile-sticky-cart-wrapper .dakhl-mobile-sticky-cart.is-discount-active,
        .dakhl-mobile-sticky-cart-wrapper.is-discount-active .dakhl-mobile-sticky-cart,
        .dakhl-mobile-sticky-cart.is-discount-active,
        div.dakhl-mobile-sticky-cart.is-discount-active {
            background: linear-gradient(135deg, #ffffff 0%, color-mix(in srgb, var(--dakhl-tiered-accent) 9%, #ffffff) 38%, color-mix(in srgb, var(--dakhl-tiered-accent) 18%, #ffffff) 100%) !important;
            border: 1.5px solid color-mix(in srgb, var(--dakhl-tiered-accent) 55%, transparent) !important;
            box-shadow: 0 10px 32px -4px color-mix(in srgb, var(--dakhl-tiered-accent) 35%, transparent),
                        0 0 0 3px color-mix(in srgb, var(--dakhl-tiered-accent) 15%, transparent),
                        0 0 25px 2px color-mix(in srgb, var(--dakhl-tiered-accent) 22%, transparent) !important;
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        .dakhl-mobile-sticky-cart.is-discount-active .dakhl-price-toman .price ins,
        .dakhl-mobile-sticky-cart.is-discount-active .dakhl-price-toman .price ins *,
        .dakhl-mobile-sticky-cart.is-discount-active .dakhl-price-toman .price ins .amount,
        .dakhl-mobile-sticky-cart.is-discount-active .dakhl-price-toman .price ins bdi {
            color: var(--dakhl-tiered-accent) !important;
        }
        .dakhl-sbb-price-row.is-discount-active {
            border-color: color-mix(in srgb, var(--dakhl-tiered-accent) 45%, transparent) !important;
            background: linear-gradient(135deg, #ffffff 0%, color-mix(in srgb, var(--dakhl-tiered-accent) 6%, #ffffff) 45%, color-mix(in srgb, var(--dakhl-tiered-accent) 14%, #ffffff) 100%) !important;
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1) !important;
        }
        .dakhl-sbb-price-row.is-discount-active .dakhl-sbb-price-label {
            color: var(--dakhl-tiered-accent) !important;
            font-weight: 700 !important;
        }
        .dakhl-sbb-price-row.is-discount-active .dakhl-sbb-price-val ins,
        .dakhl-sbb-price-row.is-discount-active .dakhl-sbb-price-val ins *,
        .dakhl-sbb-price-row.is-discount-active .dakhl-sbb-price-val .amount,
        .dakhl-sbb-price-row.is-discount-active .dakhl-sbb-price-val bdi {
            color: var(--dakhl-tiered-accent) !important;
        }
        .dakhl-sbb-price-row:not(.is-discount-active) .dakhl-sbb-price-val,
        .dakhl-sbb-price-row:not(.is-discount-active) .dakhl-sbb-price-val ins,
        .dakhl-sbb-price-row:not(.is-discount-active) .dakhl-sbb-price-val ins *,
        .dakhl-sbb-price-row:not(.is-discount-active) .dakhl-sbb-price-val .amount,
        .dakhl-sbb-price-row:not(.is-discount-active) .dakhl-sbb-price-val bdi {
            color: #0f172a !important;
            text-decoration: none !important;
        }
        .dakhl-sbb-price-row:not(.is-discount-active) .dakhl-sbb-price-label {
            color: #64748b !important;
            font-weight: 600 !important;
        }

        /* اصلاح کامل خط‌خوردگی قیمت قبل از تخفیف در سبد خرید و مینی‌کارت */
        .dakhl-mini-cart-card-price .dakhl-tiered-cart-subtotal,
        .dakhl-tiered-cart-subtotal,
        .dakhl-tiered-cart-price {
            display: inline-flex !important;
            flex-direction: column !important;
            align-items: flex-end !important;
            justify-content: center !important;
            gap: 2px !important;
            line-height: 1.1 !important;
        }
        .dakhl-mini-cart-card-price del.dakhl-tiered-old-subtotal,
        .dakhl-mini-cart-card-price .dakhl-tiered-old-subtotal,
        .dakhl-tiered-cart-subtotal del,
        .dakhl-tiered-cart-price del {
            font-size: 11.5px !important;
            font-weight: 500 !important;
            color: #94a3b8 !important;
            line-height: 1.2 !important;
            display: inline-flex !important;
            align-items: center !important;
            position: relative !important;
            opacity: 0.85 !important;
            text-decoration: line-through !important;
            text-decoration-color: #ef4444 !important;
            text-decoration-thickness: 1.5px !important;
        }
        .dakhl-mini-cart-card-price del.dakhl-tiered-old-subtotal *,
        .dakhl-mini-cart-card-price .dakhl-tiered-old-subtotal *,
        .dakhl-tiered-cart-subtotal del *,
        .dakhl-tiered-cart-price del * {
            font-size: 11.5px !important;
            font-weight: 500 !important;
            color: #94a3b8 !important;
            line-height: 1.2 !important;
            text-decoration: line-through !important;
            text-decoration-color: #ef4444 !important;
        }
        .dakhl-mini-cart-card-price del.dakhl-tiered-old-subtotal svg,
        .dakhl-mini-cart-card-price .dakhl-tiered-old-subtotal svg,
        .dakhl-tiered-cart-subtotal del svg,
        .dakhl-tiered-cart-price del svg {
            width: 12px !important;
            height: 11px !important;
            opacity: 0.45 !important;
            filter: grayscale(1) !important;
        }
        .dakhl-mini-cart-card-price ins.dakhl-tiered-new-subtotal,
        .dakhl-mini-cart-card-price .dakhl-tiered-new-subtotal,
        .dakhl-tiered-cart-subtotal ins,
        .dakhl-tiered-cart-price ins {
            font-size: 16.5px !important;
            font-weight: 900 !important;
            color: var(--dakhl-primary, #ec4899) !important;
            text-decoration: none !important;
            line-height: 1.2 !important;
            display: inline-flex !important;
            align-items: center !important;
        }
        .dakhl-mini-cart-card-price ins.dakhl-tiered-new-subtotal *,
        .dakhl-mini-cart-card-price .dakhl-tiered-new-subtotal *,
        .dakhl-tiered-cart-subtotal ins *,
        .dakhl-tiered-cart-price ins * {
            font-size: 16.5px !important;
            font-weight: 900 !important;
            color: var(--dakhl-primary, #ec4899) !important;
            text-decoration: none !important;
        }
CSS;

        $style_handle = wp_style_is('dakhl-theme-style', 'enqueued') ? 'dakhl-theme-style' : (wp_style_is('dakhl-theme', 'enqueued') ? 'dakhl-theme' : 'woocommerce-general');
        wp_add_inline_style($style_handle, $custom_css);
        add_action('wp_head', function() use ($custom_css) {
            echo "<style id='dakhl-tiered-pricing-custom-css'>\n{$custom_css}\n</style>\n";
        }, 999);

        $custom_js = <<<'JS'
        jQuery(document).ready(function($) {
            var faDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
            var arDigits = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩'];

            function parseToEnglishDigits(str) {
                if (!str) return '0';
                var s = String(str);
                for (var i = 0; i < 10; i++) {
                    s = s.split(faDigits[i]).join(i).split(arDigits[i]).join(i);
                }
                return s.replace(/[^0-9]/g, '');
            }

            function toPersianDigits(num) {
                return String(num).replace(/\d/g, function(d) {
                    return faDigits[d];
                });
            }

            function formatTomanPrice(num) {
                return toPersianDigits(Number(num).toLocaleString('en-US'));
            }

            var $priceBox = $('.dakhl-buy-box-price');
            var $priceRow = $('.dakhl-buy-box-price-row');
            var $priceLabel = $('.dakhl-price-label');
            var $mobilePrice = $('.dakhl-mobile-sticky-cart .dakhl-price-toman');
            var $sbbPrice = $('.dakhl-sticky-buy-box .dakhl-sbb-price-val');
            var $sbbPriceRow = $('.dakhl-sbb-price-row');
            var $sbbPriceLabel = $('.dakhl-sbb-price-label');
            var $tieredBox = $('.dakhl-tiered-pricing-box');

            // ذخیره قالب قیمت اولیه برای بازگشت هنگام خرید تکی
            if ($priceBox.length && !$priceBox.attr('data-default-html')) {
                $priceBox.attr('data-default-html', $priceBox.html());
            }
            if ($mobilePrice.length && !$mobilePrice.attr('data-default-html')) {
                $mobilePrice.attr('data-default-html', $mobilePrice.html());
            }
            if ($sbbPrice.length && !$sbbPrice.attr('data-default-html')) {
                $sbbPrice.attr('data-default-html', $sbbPrice.html());
            }
            $sbbPriceRow.removeClass('is-discount-active');

            // تابع به‌روزرسانی آنی قیمت در باکس خرید بر اساس پله‌های تخفیف
            window.dakhlUpdateTieredLivePrice = function(currentQty, $targetRow) {
                if (!$tieredBox.length) return;

                var qty = parseInt(currentQty, 10) || 1;
                var basePrice = parseFloat($tieredBox.attr('data-base-price')) || 0;
                var highestMatchedRow = null;

                if ($targetRow && $targetRow.length && $targetRow.hasClass('dakhl-tier-row')) {
                    highestMatchedRow = $targetRow;
                } else {
                    $('.dakhl-tier-row').each(function() {
                        var rowMin = parseInt($(this).attr('data-min-qty'), 10) || 1;
                        if (qty >= rowMin) {
                            if (!highestMatchedRow || rowMin > (parseInt($(highestMatchedRow).attr('data-min-qty'), 10) || 1)) {
                                highestMatchedRow = $(this);
                            }
                        }
                    });
                }

                var minQtyMatched = highestMatchedRow ? (parseInt(highestMatchedRow.attr('data-min-qty'), 10) || 1) : 1;
                $('.dakhl-tier-row').removeClass('active');
                if (highestMatchedRow) {
                    highestMatchedRow.addClass('active');
                } else {
                    $('.dakhl-tier-row[data-min-qty="' + minQtyMatched + '"]').addClass('active');
                }

                var unitPrice = highestMatchedRow ? (parseFloat(highestMatchedRow.attr('data-unit-price')) || 0) : basePrice;
                var discPercent = highestMatchedRow ? (parseInt(highestMatchedRow.attr('data-disc-percent'), 10) || 0) : 0;
                var isWholesale = highestMatchedRow && highestMatchedRow.hasClass('is-wholesale-row');
                var isDiscountType = highestMatchedRow ? highestMatchedRow.attr('data-disc-type') : 'none';

                // اگر پله دارای تخفیف پلکانی یا نرخ همکار فعال شده باشد
                var hasActiveDiscount = (isDiscountType !== 'none' || isWholesale || minQtyMatched > 1) && unitPrice > 0 && (basePrice <= 0 || unitPrice < basePrice);

                if (hasActiveDiscount) {
                    if (!discPercent && basePrice > 0) {
                        discPercent = Math.round(((basePrice - unitPrice) / basePrice) * 100);
                    }

                    var tomanBadge = (window.dakhl_params && window.dakhl_params.toman_svg) 
                        ? window.dakhl_params.toman_svg 
                        : '<span class="woocommerce-Price-currencySymbol">تومان</span>';

                    var badgeText = isWholesale ? 'قیمت همکار' : (discPercent > 0 ? '٪' + toPersianDigits(discPercent) : '');
                    var pillText  = isWholesale ? 'نرخ همکار' : 'تخفیف تیراژ';

                    var discountedPriceHtml = '<span class="price">' +
                        '<div class="dakhl-price-old-row">' +
                            '<del><span class="woocommerce-Price-amount amount"><bdi>' + formatTomanPrice(basePrice) + '</bdi></span></del>' +
                            (badgeText ? '<span class="dakhl-discount-badge' + (isWholesale ? ' is-gold' : '') + '">' + badgeText + '</span>' : '') +
                        '</div>' +
                        '<ins><span class="woocommerce-Price-amount amount"><bdi>' + formatTomanPrice(unitPrice) + '&nbsp;' + tomanBadge + '</bdi></span></ins>' +
                    '</span>';

                    $priceBox.html(discountedPriceHtml).show();
                    if ($mobilePrice.length) $mobilePrice.html(discountedPriceHtml);
                    if ($sbbPrice.length) $sbbPrice.html(discountedPriceHtml);

                    $priceRow.addClass('is-discount-active');
                    $sbbPriceRow.addClass('is-discount-active');
                    $priceLabel.html('قیمت هر عدد <span class="dakhl-tiered-active-pill">' + pillText + '</span>:');
                    $sbbPriceLabel.html('قیمت هر عدد <span class="dakhl-tiered-active-pill">' + pillText + '</span>:');
                    $('.dakhl-mobile-sticky-cart, .dakhl-mobile-sticky-cart-wrapper').addClass('is-discount-active');
                } else {
                    // بازگشت به قیمت تکی و پیش‌فرض
                    var defHtml = $priceBox.attr('data-default-html');
                    if (defHtml) {
                        $priceBox.html(defHtml).show();
                    }
                    var defMob = $mobilePrice.attr('data-default-html');
                    if (defMob) $mobilePrice.html(defMob);
                    var defSbb = $sbbPrice.attr('data-default-html');
                    if (defSbb) $sbbPrice.html(defSbb);

                    $priceRow.removeClass('is-discount-active');
                    $sbbPriceRow.removeClass('is-discount-active');
                    $priceLabel.text('قیمت کالا:');
                    $sbbPriceLabel.text('قیمت کالا:');
                    $('.dakhl-mobile-sticky-cart, .dakhl-mobile-sticky-cart-wrapper').removeClass('is-discount-active');
                }
            };

            // کلیک روی ردیف جدول تخفیف پلکانی
            $(document).on('click', '.dakhl-tier-row', function() {
                var $row = $(this);
                var minQty = parseInt($row.attr('data-min-qty'), 10) || 1;

                var $stepperInput = $('.dakhl-product-qty-input');
                var $stepper = $('.dakhl-product-qty-stepper');
                var $cartQty = $('form.cart input[name="quantity"], form.cart input.qty');

                if ($stepperInput.length) {
                    $stepperInput.val(minQty).attr('data-value', minQty);
                    if ($stepper.length && typeof window.dakhlUpdateQtyStepper === 'function') {
                        var minLimit = parseInt($stepper.attr('data-min'), 10) || 1;
                        var maxLimit = parseInt($stepper.attr('data-max'), 10) || 0;
                        $stepper.find('.dakhl-qty-minus').toggleClass('is-disabled', minQty <= minLimit).prop('disabled', minQty <= minLimit);
                        $stepper.find('.dakhl-qty-plus').toggleClass('is-disabled', maxLimit > 0 && minQty >= maxLimit).prop('disabled', maxLimit > 0 && minQty >= maxLimit);
                    }
                }

                if ($cartQty.length) {
                    $cartQty.val(minQty).trigger('change');
                } else {
                    var $newHidden = $('<input type="hidden" name="quantity" class="qty" value="' + minQty + '">');
                    $('form.cart').append($newHidden);
                    $newHidden.trigger('change');
                }

                window.dakhlUpdateTieredLivePrice(minQty, $row);
            });

            // اطمینان از اعمال تعداد ردیف فعال هنگام کلیک روی افزودن به سبد خرید
            $(document).on('click', '.dakhl-custom-add-to-cart-btn, .single_add_to_cart_button', function() {
                var $activeRow = $('.dakhl-tier-row.active');
                if ($activeRow.length) {
                    var tierQty = parseInt($activeRow.attr('data-min-qty'), 10) || 1;
                    var $cartQty = $('form.cart input[name="quantity"], form.cart input.qty');
                    if ($cartQty.length) {
                        var currentVal = parseInt(parseToEnglishDigits($cartQty.val()), 10) || 1;
                        if (tierQty > currentVal) {
                            $cartQty.val(tierQty);
                        }
                    } else {
                        $('form.cart').append('<input type="hidden" name="quantity" class="qty" value="' + tierQty + '">');
                    }
                }
            });

            // هماهنگی زنده هنگام تغییر دستی فیلد تعداد یا دکمه‌های استپر
            $(document).on('change input keyup', '.dakhl-product-qty-input, form.cart input[name="quantity"], form.cart input.qty', function() {
                var cleanVal = parseToEnglishDigits($(this).val());
                var currentQty = parseInt(cleanVal, 10) || 1;
                window.dakhlUpdateTieredLivePrice(currentQty);
            });

            // هماهنگی با تغییر متغیرها در فرم محصولات متغیر
            $('form.cart').on('found_variation', function(e, variation) {
                if (!variation || !$tieredBox.length) return;

                var regPrice = parseFloat(variation.display_regular_price || 0);
                var salePrice = parseFloat(variation.display_price || 0);
                var activePrice = salePrice > 0 ? salePrice : (regPrice > 0 ? regPrice : parseFloat(variation.price || 0));

                if (activePrice > 0) {
                    $tieredBox.attr('data-base-price', activePrice);

                    $('.dakhl-tier-row').each(function() {
                        var $row = $(this);
                        var rowMin = parseInt($row.attr('data-min-qty'), 10) || 1;
                        if (rowMin === 1) {
                            $row.attr('data-unit-price', activePrice);
                            $row.find('.dakhl-tier-price').html(formatTomanPrice(activePrice) + ' تومان');
                        } else {
                            var discType = $row.attr('data-disc-type') || 'percent';
                            var discVal = parseFloat($row.attr('data-disc-val')) || 0;
                            var newUnitPrice = activePrice;
                            if (discType === 'percent' && discVal > 0) {
                                newUnitPrice = Math.round(activePrice * (1 - (discVal / 100)));
                            } else if (discType === 'fixed' && discVal > 0) {
                                newUnitPrice = Math.max(0, activePrice - discVal);
                            }
                            $row.attr('data-unit-price', newUnitPrice);
                            $row.find('.dakhl-tier-price').html(formatTomanPrice(newUnitPrice) + ' تومان');
                        }
                    });

                    setTimeout(function() {
                        if (!$priceRow.hasClass('is-discount-active')) {
                            $priceBox.attr('data-default-html', $priceBox.html());
                            if ($mobilePrice.length) $mobilePrice.attr('data-default-html', $mobilePrice.html());
                            if ($sbbPrice.length) $sbbPrice.attr('data-default-html', $sbbPrice.html());
                        }
                        var currentQty = parseInt(parseToEnglishDigits($('.dakhl-product-qty-input').val() || $('form.cart input[name="quantity"]').val()), 10) || 1;
                        window.dakhlUpdateTieredLivePrice(currentQty);
                    }, 50);
                }
            });

            $('form.cart').on('reset_data', function() {
                setTimeout(function() {
                    $priceRow.removeClass('is-discount-active');
                    $sbbPriceRow.removeClass('is-discount-active');
                    $priceLabel.text('قیمت کالا:');
                    $sbbPriceLabel.text('قیمت کالا:');
                    $('.dakhl-mobile-sticky-cart, .dakhl-mobile-sticky-cart-wrapper').removeClass('is-discount-active');
                    $('.dakhl-tier-row').removeClass('active');
                    $('.dakhl-tier-row[data-min-qty="1"]').addClass('active');
                }, 50);
            });

            // اجرای اولیه برای تنظیم وضعیت هماهنگ باکس‌ها در بارگذاری صفحه
            var initialQty = parseInt(parseToEnglishDigits($('.dakhl-product-qty-input').val() || $('form.cart input[name="quantity"]').val()), 10) || 1;
            window.dakhlUpdateTieredLivePrice(initialQty);
        });
JS;

        $script_handle = wp_script_is('dakhl-swatches', 'enqueued') ? 'dakhl-swatches' : (wp_script_is('dakhl-theme-script', 'enqueued') ? 'dakhl-theme-script' : 'woocommerce');
        wp_add_inline_script($script_handle, $custom_js);
    }
}
