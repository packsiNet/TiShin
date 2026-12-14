<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Utils;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlProductBundleHotspotWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-product-bundle-hotspot';
    }

    public function get_title() {
        return __('پکیج محصول و هات‌اسپات', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-hotspot';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    public function get_keywords() {
        return ['پکیج', 'باندل', 'هات اسپات', 'محصول', 'تخفیف', 'bundle', 'hotspot', 'product'];
    }

    protected function to_persian_num($number) {
        if (class_exists('\\Dakhl\\Core\\Helper')) {
            return \Dakhl\Core\Helper::to_persian_num($number);
        }
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return str_replace($en, $fa, (string)$number);
    }

    /**
     * Render theme official Toman SVG badge
     */
    protected function render_toman_badge($color = 'currentColor') {
        if (class_exists('\\Dakhl\\Core\\DakhlCurrency')) {
            return \Dakhl\Core\DakhlCurrency::get_toman_svg($color);
        }
        return '<span class="dakhl-pbh-currency">تومان</span>';
    }

    /**
     * Helper to get list of WooCommerce products for controls dropdown
     */
    protected function get_products_options() {
        $options = ['' => __('— انتخاب محصول ووکامرس —', 'dakhl')];
        if (!function_exists('wc_get_products')) {
            return $options;
        }

        $products = wc_get_products([
            'limit'   => 300,
            'status'  => 'publish',
            'orderby' => 'title',
            'order'   => 'ASC',
        ]);

        if (!empty($products)) {
            foreach ($products as $prod) {
                $options[$prod->get_id()] = $prod->get_name() . ' (#' . $prod->get_id() . ')';
            }
        }

        return $options;
    }

    protected function register_controls() {

        // =========================================================================
        // TAB_CONTENT: 1. اطلاعات و تصویر پکیج
        // =========================================================================
        $this->start_controls_section(
            'section_bundle_general',
            [
                'label' => __('اطلاعات و تصویر پکیج', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'bundle_title',
            [
                'label'       => __('عنوان برند / پکیج', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'کالا پک',
                'placeholder' => 'مثلاً: کالا پک یا نام فروشگاه',
            ]
        );

        $this->add_control(
            'bundle_subtitle',
            [
                'label'       => __('دسته‌بندی یا برچسب فرعی', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'محصول گیم',
                'placeholder' => 'مثلاً: محصول گیم، کالکشن بهاره',
            ]
        );

        $this->add_control(
            'bundle_main_image',
            [
                'label'   => __('تصویر شاخص پکیج (پس‌زمینه هات‌اسپات)', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $this->add_control(
            'image_col_width',
            [
                'label'      => __('عرض ستون تصویر در دسکتاپ (درصد)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['%'],
                'range'      => [
                    '%' => ['min' => 30, 'max' => 85, 'step' => 1],
                ],
                'default'    => [
                    'unit' => '%',
                    'size' => 65,
                ],
                'selectors'  => [
                    '{{WRAPPER}}' => '--dakhl-pbh-image-width: {{SIZE}}%;',
                ],
            ]
        );

        $this->add_control(
            'image_vertical_align',
            [
                'label'     => __('موقعیت عمودی بنر در ستون', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'default'   => 'center',
                'options'   => [
                    'center'     => __('وسط‌چین دقیق (پیش‌فرض)', 'dakhl'),
                    'flex-start' => __('بالاچین', 'dakhl'),
                    'flex-end'   => __('پایین‌چین', 'dakhl'),
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-col-image' => 'justify-content: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'image_horizontal_align',
            [
                'label'     => __('موقعیت افقی بنر در ستون', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'default'   => 'center',
                'options'   => [
                    'center'     => __('وسط‌چین دقیق (پیش‌فرض)', 'dakhl'),
                    'flex-start' => __('راست‌چین', 'dakhl'),
                    'flex-end'   => __('چپ‌چین', 'dakhl'),
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-col-image' => 'align-items: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'image_max_width',
            [
                'label'      => __('حداکثر عرض تصویر (درصد)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['%'],
                'range'      => [
                    '%' => ['min' => 40, 'max' => 100, 'step' => 1],
                ],
                'default'    => [
                    'unit' => '%',
                    'size' => 100,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-image-wrap' => 'max-width: {{SIZE}}% !important;',
                ],
            ]
        );

        $this->add_control(
            'bundle_max_height',
            [
                'label'       => __('حداکثر ارتفاع قاب پکیج در دسکتاپ (پیکسل)', 'dakhl'),
                'description' => __('محدود کردن ارتفاع کل قاب متناسب با ۴ محصول و جلوگیری از کش آمدن بیش‌از‌حد تصویر در دسکتاپ', 'dakhl'),
                'type'        => Controls_Manager::SLIDER,
                'size_units'  => ['px', 'vh'],
                'range'       => [
                    'px' => ['min' => 380, 'max' => 900, 'step' => 10],
                    'vh' => ['min' => 40, 'max' => 100, 'step' => 1],
                ],
                'default'     => [
                    'unit' => 'px',
                    'size' => 520,
                ],
                'selectors'   => [
                    '{{WRAPPER}}' => '--dakhl-pbh-max-height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'reverse_layout',
            [
                'label'        => __('معکوس کردن جایگاه ستون‌ها', 'dakhl'),
                'description'  => __('جابجایی ستون لیست محصولات و ستون تصویر', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => '',
            ]
        );

        $this->add_control(
            'hotspot_trigger',
            [
                'label'   => __('نحوه فعال‌سازی پاپ‌آپ در دسکتاپ', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'hover',
                'options' => [
                    'hover' => __('هاور (حرکت ماوس روی نقطه)', 'dakhl'),
                    'click' => __('کلیک روی نقطه', 'dakhl'),
                ],
            ]
        );

        $this->add_control(
            'edge_to_edge',
            [
                'label'        => __('چسبیدن به لبه‌ها (Edge to Edge)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->add_responsive_control(
            'edge_margin_bleed',
            [
                'label'      => __('میزان نفوذ به لبه‌ها (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 60,
                    ],
                ],
                'default'    => [
                    'size' => 15,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-card.is-edge-to-edge, {{WRAPPER}} .is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important; max-width: unset !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB_CONTENT: 2. اقلام پکیج (Repeater)
        // =========================================================================
        $this->start_controls_section(
            'section_bundle_items',
            [
                'label' => __('اقلام و محصولات پکیج', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'item_badge_num',
            [
                'label'       => __('شماره / ترتیب آیتم', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => '۱',
                'placeholder' => 'مثلاً: ۱ یا A',
            ]
        );

        $repeater->add_control(
            'wc_product_id',
            [
                'label'       => __('انتخاب محصول ووکامرس', 'dakhl'),
                'type'        => Controls_Manager::SELECT2,
                'options'     => $this->get_products_options(),
                'label_block' => true,
                'description' => __('با انتخاب محصول، نام، عکس، قیمت، تخفیف و امتیاز خودکار استخراج می‌شود.', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'manual_product_id',
            [
                'label'       => __('یا وارد کردن شناسه (ID) دستی محصول', 'dakhl'),
                'type'        => Controls_Manager::NUMBER,
                'description' => __('اگر محصول در لیست بالا نبود، شناسه عددی آن را وارد کنید.', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'override_custom',
            [
                'label'        => __('بازنویسی دستی اطلاعات (تغییر دلخواه نام یا عکس)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => '',
            ]
        );

        $repeater->add_control(
            'custom_title',
            [
                'label'       => __('عنوان دلخواه محصول', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'label_block' => true,
                'condition'   => ['override_custom' => 'yes'],
            ]
        );

        $repeater->add_control(
            'custom_image',
            [
                'label'     => __('تصویر بندانگشتی دلخواه', 'dakhl'),
                'type'      => Controls_Manager::MEDIA,
                'condition' => ['override_custom' => 'yes'],
            ]
        );

        $repeater->add_control(
            'custom_rating',
            [
                'label'       => __('امتیاز محصول (از ۵)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'مثلاً: ۴.۵',
                'condition'   => ['override_custom' => 'yes'],
            ]
        );

        $repeater->add_control(
            'custom_price',
            [
                'label'       => __('قیمت دلخواه (تومان)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'مثلاً: ۴,۳۶۲,۵۰۰',
                'condition'   => ['override_custom' => 'yes'],
            ]
        );

        $repeater->add_control(
            'custom_regular_price',
            [
                'label'       => __('قیمت قبل تخفیف دلخواه (تومان)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'مثلاً: ۵,۰۰۰,۰۰۰',
                'condition'   => ['override_custom' => 'yes'],
            ]
        );

        $repeater->add_control(
            'custom_link',
            [
                'label'       => __('لینک اختصاصی محصول', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://...',
                'condition'   => ['override_custom' => 'yes'],
            ]
        );

        $repeater->add_control(
            'hotspot_coords_heading',
            [
                'label'     => __('مختصات نقطه روی تصویر (هات‌اسپات)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $repeater->add_responsive_control(
            'hotspot_x',
            [
                'label'      => __('موقعیت افقی - درصد از راست (X)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['%'],
                'range'      => [
                    '%' => [
                        'min'  => 0,
                        'max'  => 100,
                        'step' => 0.5,
                    ],
                ],
                'default'    => [
                    'unit' => '%',
                    'size' => 30,
                ],
            ]
        );

        $repeater->add_responsive_control(
            'hotspot_y',
            [
                'label'      => __('موقعیت عمودی - درصد از بالا (Y)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['%'],
                'range'      => [
                    '%' => [
                        'min'  => 0,
                        'max'  => 100,
                        'step' => 0.5,
                    ],
                ],
                'default'    => [
                    'unit' => '%',
                    'size' => 40,
                ],
            ]
        );

        $repeater->add_control(
            'hotspot_badge_text',
            [
                'label'       => __('نشان درصد تخفیف روی نقطه', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => '٪۳۲',
                'placeholder' => 'مثلاً: ٪۳۲',
            ]
        );

        $repeater->add_control(
            'hotspot_badge_direction',
            [
                'label'   => __('جهت برچسب نسبت به نقطه', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'top-left',
                'options' => [
                    'top-left'     => __('بالا و چپ', 'dakhl'),
                    'top-right'    => __('بالا و راست', 'dakhl'),
                    'bottom-left'  => __('پایین و چپ', 'dakhl'),
                    'bottom-right' => __('پایین و راست', 'dakhl'),
                    'center'       => __('روی خود نقطه', 'dakhl'),
                ],
            ]
        );

        $repeater->add_control(
            'tooltip_position',
            [
                'label'   => __('جهت باز شدن پاپ‌آپ محصول', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'top',
                'options' => [
                    'auto'   => __('خودکار هوشمند', 'dakhl'),
                    'top'    => __('بالای نقطه', 'dakhl'),
                    'bottom' => __('پایین نقطه', 'dakhl'),
                    'left'   => __('سمت چپ نقطه', 'dakhl'),
                    'right'  => __('سمت راست نقطه', 'dakhl'),
                ],
            ]
        );

        $this->add_control(
            'bundle_items',
            [
                'label'       => __('لیست اقلام پکیج', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'title_field' => '{{{ item_badge_num }}} - {{{ custom_title || "محصول انتخابی" }}}',
                'default'     => [
                    [
                        'item_badge_num'     => '۱',
                        'hotspot_x'          => ['size' => 75, 'unit' => '%'],
                        'hotspot_y'          => ['size' => 38, 'unit' => '%'],
                        'hotspot_badge_text' => '٪۳۲',
                    ],
                    [
                        'item_badge_num'     => '۲',
                        'hotspot_x'          => ['size' => 68, 'unit' => '%'],
                        'hotspot_y'          => ['size' => 62, 'unit' => '%'],
                        'hotspot_badge_text' => '٪۳۲',
                    ],
                    [
                        'item_badge_num'     => '۳',
                        'hotspot_x'          => ['size' => 32, 'unit' => '%'],
                        'hotspot_y'          => ['size' => 65, 'unit' => '%'],
                        'hotspot_badge_text' => '٪۲۵',
                    ],
                    [
                        'item_badge_num'     => '۴',
                        'hotspot_x'          => ['size' => 20, 'unit' => '%'],
                        'hotspot_y'          => ['size' => 80, 'unit' => '%'],
                        'hotspot_badge_text' => '٪۱۵',
                    ],
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB_CONTENT: 3. قیمت کل و دکمه خرید پکیج
        // =========================================================================
        $this->start_controls_section(
            'section_bundle_pricing',
            [
                'label' => __('قیمت کل پکیج و دکمه خرید', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'pricing_mode',
            [
                'label'   => __('نحوه محاسبه قیمت کل پکیج', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'auto',
                'options' => [
                    'auto'   => __('محاسبه خودکار (مجموع قیمت محصولات)', 'dakhl'),
                    'manual' => __('دستی (وارد کردن قیمت دلخواه پکیج)', 'dakhl'),
                ],
            ]
        );

        $this->add_control(
            'bundle_total_sale_price',
            [
                'label'       => __('قیمت نهایی پکیج (تومان)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => '۲۳,۶۰۱,۵۰۰',
                'condition'   => ['pricing_mode' => 'manual'],
            ]
        );

        $this->add_control(
            'bundle_total_reg_price',
            [
                'label'       => __('قیمت خط‌خورده پکیج (تومان)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => '۲۵,۸۹۰,۶۰۰',
                'condition'   => ['pricing_mode' => 'manual'],
            ]
        );

        $this->add_control(
            'bundle_discount_badge_text',
            [
                'label'       => __('نشان درصد تخفیف کل', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => '٪۹',
                'placeholder' => 'مثلاً: ٪۹',
            ]
        );

        $this->add_control(
            'show_items_count_badge',
            [
                'label'        => __('نمایش برچسب تعداد کالا (سمت راست)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'items_count_label',
            [
                'label'       => __('متن برچسب تعداد کالا', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'کالا',
                'condition'   => ['show_items_count_badge' => 'yes'],
            ]
        );

        $this->add_control(
            'show_buy_btn',
            [
                'label'        => __('نمایش دکمه خرید پکیج', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'buy_btn_text',
            [
                'label'       => __('متن دکمه خرید', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'خرید یکجای پکیج',
                'condition'   => ['show_buy_btn' => 'yes'],
            ]
        );

        $this->add_control(
            'buy_btn_type',
            [
                'label'     => __('نوع عملکرد دکمه خرید', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'default'   => 'ajax_cart',
                'options'   => [
                    'ajax_cart' => __('افزودن همزمان تمام محصولات به سبد خرید (ایجکس)', 'dakhl'),
                    'link'      => __('لینک اختصاصی به صفحه دلخواه', 'dakhl'),
                ],
                'condition' => ['show_buy_btn' => 'yes'],
            ]
        );

        $this->add_control(
            'buy_btn_url',
            [
                'label'       => __('آدرس لینک دلخواه', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://...',
                'condition'   => [
                    'show_buy_btn' => 'yes',
                    'buy_btn_type' => 'link',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB_STYLE: 1. کانتینر اصلی و تصویر
        // =========================================================================
        $this->start_controls_section(
            'section_style_container',
            [
                'label' => __('کانتینر اصلی و تصویر پکیج', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'     => 'container_bg',
                'types'    => ['classic', 'gradient'],
                'selector' => '{{WRAPPER}} .dakhl-pbh-card',
            ]
        );

        $this->add_control(
            'container_border_radius',
            [
                'label'      => __('شعاع گوشه‌های کانتینر در دسکتاپ', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => '32',
                    'right'    => '32',
                    'bottom'   => '32',
                    'left'     => '32',
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}}' => '--dakhl-pbh-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'container_border',
                'selector' => '{{WRAPPER}} .dakhl-pbh-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'container_shadow',
                'selector' => '{{WRAPPER}} .dakhl-pbh-card',
            ]
        );

        $this->add_control(
            'container_padding',
            [
                'label'      => __('فاصله داخلی کانتینر در دسکتاپ (Padding)', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'default'    => [
                    'top'      => '24',
                    'right'    => '24',
                    'bottom'   => '24',
                    'left'     => '24',
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}}' => '--dakhl-pbh-padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'columns_gap',
            [
                'label'      => __('فاصله بین دو ستون در دسکتاپ', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 60, 'step' => 2],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 20,
                ],
                'selectors'  => [
                    '{{WRAPPER}}' => '--dakhl-pbh-gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'image_style_heading',
            [
                'label'     => __('استایل کادر تصویر پکیج', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_responsive_control(
            'image_border_radius',
            [
                'label'      => __('شعاع گوشه‌های تصویر', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => '24',
                    'right'    => '24',
                    'bottom'   => '24',
                    'left'     => '24',
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-image-wrap, {{WRAPPER}} .dakhl-pbh-main-img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'image_shadow',
                'label'    => __('سایه دور تصویر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pbh-image-wrap',
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB_STYLE: 2. سربرگ لیست اقلام (عنوان و نشان)
        // =========================================================================
        $this->start_controls_section(
            'section_style_header',
            [
                'label' => __('سربرگ لیست اقلام', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'header_title_color',
            [
                'label'     => __('رنگ عنوان پکیج', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-brand-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'header_title_typo',
                'label'    => __('تایپوگرافی عنوان پکیج', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pbh-brand-title',
            ]
        );

        $this->add_control(
            'header_sub_color',
            [
                'label'     => __('رنگ زیرعنوان / برچسب فرعی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#94a3b8',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-sub-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'header_sub_typo',
                'label'    => __('تایپوگرافی زیرعنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pbh-sub-title',
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB_STYLE: 3. آیتم‌های لیست محصولات
        // =========================================================================
        $this->start_controls_section(
            'section_style_items',
            [
                'label' => __('آیتم‌های لیست محصولات', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'active_indicator_color',
            [
                'label'     => __('رنگ خط نشانگر انتخاب (اکتیو)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-item.is-active::before' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'active_indicator_width',
            [
                'label'      => __('عرض خط نشانگر (پیکسل)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 1, 'max' => 10],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 4,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-item::before' => 'width: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'item_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه آیتم عادی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'transparent',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-item' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'item_active_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه در حالت انتخاب / هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.75)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-item:hover, {{WRAPPER}} .dakhl-pbh-item.is-active' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'item_border_radius',
            [
                'label'      => __('شعاع گوشه آیتم', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px'],
                'default'    => [
                    'top'      => '12',
                    'right'    => '12',
                    'bottom'   => '12',
                    'left'     => '12',
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-item' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'item_title_color',
            [
                'label'     => __('رنگ عنوان محصول', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1e293b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-item-title, {{WRAPPER}} .dakhl-pbh-item-title a' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'item_title_typo',
                'label'    => __('تایپوگرافی عنوان محصول', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pbh-item-title, {{WRAPPER}} .dakhl-pbh-item-title a',
            ]
        );

        $this->add_control(
            'item_badge_bg',
            [
                'label'     => __('رنگ پس‌زمینه نشان شماره', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-item-num' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'item_badge_text_color',
            [
                'label'     => __('رنگ متن نشان شماره', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-item-num' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'item_thumb_size',
            [
                'label'      => __('اندازه تصویر محصول در لیست (پیکسل)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 36, 'max' => 90],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 52,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-item-thumb' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'rating_star_color',
            [
                'label'     => __('رنگ ستاره‌های امتیاز', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f59e0b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-star-icon' => 'color: {{VALUE}} !important; fill: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'rating_text_color',
            [
                'label'     => __('رنگ متن امتیاز (مثلاً ۳/۵)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#64748b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-rating-val' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB_STYLE: 4. قیمت کل و دکمه خرید پکیج
        // =========================================================================
        $this->start_controls_section(
            'section_style_pricing',
            [
                'label' => __('باکس قیمت کل و دکمه خرید', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'total_sale_price_color',
            [
                'label'     => __('رنگ قیمت نهایی کل', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-final-price'                         => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-pbh-currency-wrap'                       => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-pbh-currency-wrap svg.dakhl-toman-svg path' => 'fill: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'total_sale_price_typo',
                'label'    => __('تایپوگرافی قیمت نهایی', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pbh-final-price',
            ]
        );

        $this->add_control(
            'total_reg_price_color',
            [
                'label'     => __('رنگ قیمت خط‌خورده کل', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#94a3b8',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-reg-price' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'total_discount_badge_bg',
            [
                'label'     => __('رنگ پس‌زمینه نشان تخفیف کل', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-total-discount-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'total_discount_badge_color',
            [
                'label'     => __('رنگ متن نشان تخفیف کل', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-total-discount-badge' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'items_count_num_color',
            [
                'label'     => __('رنگ عدد تعداد کالا', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-items-count-num' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'buy_button_heading',
            [
                'label'     => __('استایل دکمه خرید پکیج', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'buy_btn_bg',
            [
                'label'     => __('رنگ پس‌زمینه دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-buy-btn' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'buy_btn_hover_bg',
            [
                'label'     => __('رنگ پس‌زمینه در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#be123c',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-buy-btn:hover' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'buy_btn_text_color',
            [
                'label'     => __('رنگ متن و آیکون دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-buy-btn, {{WRAPPER}} .dakhl-pbh-btn-text, {{WRAPPER}} .dakhl-pbh-buy-btn svg' => 'color: {{VALUE}} !important; fill: currentColor !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'buy_btn_typo',
                'label'    => __('تایپوگرافی دکمه', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pbh-buy-btn, {{WRAPPER}} .dakhl-pbh-btn-text',
            ]
        );

        $this->add_responsive_control(
            'buy_btn_border_radius',
            [
                'label'      => __('شعاع گوشه دکمه', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => '50',
                    'right'    => '50',
                    'bottom'   => '50',
                    'left'     => '50',
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-buy-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB_STYLE: 5. استایل نقاط هات‌اسپات روی عکس
        // =========================================================================
        $this->start_controls_section(
            'section_style_hotspots',
            [
                'label' => __('نقاط هات‌اسپات روی تصویر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'hotspot_pin_color',
            [
                'label'     => __('رنگ مرکز نقطه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-pin-dot' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'hotspot_pulse_color',
            [
                'label'     => __('رنگ حلقه پالس نوری', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.75)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-pin-pulse' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'hotspot_pin_size',
            [
                'label'      => __('اندازه نقطه (پیکسل)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 12, 'max' => 36],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 18,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-pin-dot'   => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                    '{{WRAPPER}} .dakhl-pbh-pin-pulse' => 'width: calc({{SIZE}}{{UNIT}} * 2.2) !important; height: calc({{SIZE}}{{UNIT}} * 2.2) !important;',
                ],
            ]
        );

        $this->add_control(
            'hotspot_badge_bg',
            [
                'label'     => __('رنگ پس‌زمینه برچسب روی نقطه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-pin-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'hotspot_badge_text_color',
            [
                'label'     => __('رنگ متن برچسب روی نقطه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-pin-badge' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'hotspot_line_color',
            [
                'label'     => __('رنگ خط‌چین اتصال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.75)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-connector-line line' => 'stroke: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB_STYLE: 6. استایل پاپ‌آپ شناور محصول (Tooltip)
        // =========================================================================
        $this->start_controls_section(
            'section_style_tooltip',
            [
                'label' => __('کارت پاپ‌آپ محصول (Tooltip)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'tooltip_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه پاپ‌آپ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-tooltip' => 'background: {{VALUE}} !important; background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'tooltip_border_radius',
            [
                'label'      => __('شعاع گوشه‌های پاپ‌آپ', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px'],
                'default'    => [
                    'top'      => '22',
                    'right'    => '22',
                    'bottom'   => '22',
                    'left'     => '22',
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-tooltip' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'tooltip_shadow',
                'label'    => __('سایه پاپ‌آپ', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pbh-tooltip',
            ]
        );

        $this->add_responsive_control(
            'tooltip_thumb_size',
            [
                'label'      => __('اندازه تصویر گرد محصول در پاپ‌آپ', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 40, 'max' => 100],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 64,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pbh-tt-img-ring' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'tooltip_ring_accent_color',
            [
                'label'     => __('رنگ نوار هایلایت دور عکس پاپ‌آپ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-tt-img-ring' => 'border-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'tooltip_title_color',
            [
                'label'     => __('رنگ عنوان در پاپ‌آپ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-tt-title, {{WRAPPER}} .dakhl-pbh-tt-title a' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'tooltip_title_typo',
                'label'    => __('تایپوگرافی عنوان در پاپ‌آپ', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pbh-tt-title, {{WRAPPER}} .dakhl-pbh-tt-title a',
            ]
        );

        $this->add_control(
            'tooltip_price_color',
            [
                'label'     => __('رنگ قیمت در پاپ‌آپ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pbh-tt-price-val'                         => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-pbh-tt-currency-wrap'                    => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-pbh-tt-currency-wrap svg.dakhl-toman-svg path' => 'fill: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'tooltip_price_typo',
                'label'    => __('تایپوگرافی قیمت در پاپ‌آپ', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pbh-tt-price-val',
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Resolve product data from WooCommerce or custom inputs
     */
    protected function resolve_item_data($item, $default_idx = 1) {
        $data = [
            'product_id'    => 0,
            'title'         => '',
            'thumb_url'     => '',
            'price'         => '',
            'regular_price' => '',
            'price_raw'     => 0,
            'rating'        => '۵',
            'link'          => '',
            'is_in_stock'   => true,
        ];

        // Determine product ID
        $prod_id = 0;
        if (!empty($item['wc_product_id'])) {
            $prod_id = intval($item['wc_product_id']);
        } elseif (!empty($item['manual_product_id'])) {
            $prod_id = intval($item['manual_product_id']);
        }

        $is_override = (!empty($item['override_custom']) && $item['override_custom'] === 'yes');

        // 1. اگر محصول ووکامرس انتخاب شده بود، اطلاعات را کامل و خودکار از آن بخوان
        if ($prod_id > 0 && function_exists('wc_get_product')) {
            $product = wc_get_product($prod_id);
            if ($product) {
                $data['product_id']  = $prod_id;
                $data['is_in_stock'] = $product->is_in_stock();
                $data['title']       = $product->get_name();
                $data['link']        = $product->get_permalink();

                $img_id = $product->get_image_id();
                if ($img_id) {
                    $thumb = wp_get_attachment_image_url($img_id, 'medium');
                    if ($thumb) {
                        $data['thumb_url'] = $thumb;
                    }
                }

                $raw_p = (float)$product->get_price();
                $data['price_raw'] = $raw_p;
                $data['price'] = $this->to_persian_num(number_format($raw_p));

                if ($product->is_on_sale()) {
                    $raw_reg = (float)$product->get_regular_price();
                    if ($raw_reg > $raw_p) {
                        $data['regular_price'] = $this->to_persian_num(number_format($raw_reg));
                    }
                }

                $avg = (float)$product->get_average_rating();
                if ($avg > 0) {
                    $data['rating'] = $this->to_persian_num(number_format($avg, 1, '.', ''));
                }
            }
        }

        // 2. در صورت فعال بودن بازنویسی دستی یا نبود محصول ووکامرس
        if ($is_override || $prod_id === 0) {
            if (!empty($item['custom_title'])) {
                $data['title'] = $item['custom_title'];
            }
            if (!empty($item['custom_image']['url'])) {
                $data['thumb_url'] = $item['custom_image']['url'];
            }
            if (!empty($item['custom_price'])) {
                $data['price'] = $this->to_persian_num($item['custom_price']);
            }
            if (!empty($item['custom_regular_price'])) {
                $data['regular_price'] = $this->to_persian_num($item['custom_regular_price']);
            }
            if (!empty($item['custom_rating'])) {
                $data['rating'] = $this->to_persian_num($item['custom_rating']);
            }
            if (!empty($item['custom_link']['url'])) {
                $data['link'] = $item['custom_link']['url'];
            }
        }

        // فال‌بک نهایی در صورتی که هیچ عنوانی تنظیم نشده باشد
        if (empty($data['title'])) {
            $data['title'] = sprintf(__('محصول شماره %s', 'dakhl'), $this->to_persian_num($default_idx));
        }

        if (empty($data['thumb_url'])) {
            $data['thumb_url'] = Utils::get_placeholder_image_src();
        }

        return $data;
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $items = !empty($settings['bundle_items']) ? $settings['bundle_items'] : [];
        if (empty($items)) {
            return;
        }

        $widget_id = 'dakhl-pbh-' . $this->get_id();
        $is_reversed = (!empty($settings['reverse_layout']) && $settings['reverse_layout'] === 'yes');
        $trigger_mode = !empty($settings['hotspot_trigger']) ? $settings['hotspot_trigger'] : 'hover';

        // Prepare resolved items
        $resolved_items = [];
        $total_auto_price = 0;
        $all_prod_ids = [];

        foreach ($items as $idx => $item) {
            $res = $this->resolve_item_data($item, $idx + 1);
            $res['orig_item'] = $item;
            $res['index'] = $idx;
            $resolved_items[] = $res;

            if ($res['price_raw'] > 0) {
                $total_auto_price += $res['price_raw'];
            }
            if ($res['product_id'] > 0) {
                $all_prod_ids[] = $res['product_id'];
            }
        }

        // Bundle pricing calculations
        $pricing_mode = !empty($settings['pricing_mode']) ? $settings['pricing_mode'] : 'auto';
        if ($pricing_mode === 'auto' && $total_auto_price > 0) {
            $display_sale_price = $this->to_persian_num(number_format($total_auto_price));
            $display_reg_price  = '';
        } else {
            $display_sale_price = !empty($settings['bundle_total_sale_price']) ? $this->to_persian_num($settings['bundle_total_sale_price']) : '';
            $display_reg_price  = !empty($settings['bundle_total_reg_price']) ? $this->to_persian_num($settings['bundle_total_reg_price']) : '';
        }

        $discount_badge = !empty($settings['bundle_discount_badge_text']) ? $this->to_persian_num($settings['bundle_discount_badge_text']) : '';
        $items_count_fa = $this->to_persian_num(count($resolved_items));
        $main_img_url   = !empty($settings['bundle_main_image']['url']) ? esc_url($settings['bundle_main_image']['url']) : Utils::get_placeholder_image_src();

        $main_classes = ['dakhl-pbh-card'];
        if ($is_reversed) {
            $main_classes[] = 'dakhl-pbh-reversed';
        }
        if (!empty($settings['edge_to_edge']) && $settings['edge_to_edge'] === 'yes') {
            $main_classes[] = 'is-edge-to-edge';
        }
        ?>
        <div id="<?php echo esc_attr($widget_id); ?>" class="<?php echo esc_attr(implode(' ', $main_classes)); ?>" data-trigger="<?php echo esc_attr($trigger_mode); ?>" data-bundle-ids="<?php echo esc_attr(implode(',', $all_prod_ids)); ?>">
            
            <div class="dakhl-pbh-inner">
                
                <!-- STACK 1: ستون لیست محصولات و اطلاعات پکیج -->
                <div class="dakhl-pbh-col-list">
                    
                    <!-- سربرگ پکیج -->
                    <div class="dakhl-pbh-header">
                        <?php if (!empty($settings['bundle_title'])): ?>
                            <h3 class="dakhl-pbh-brand-title"><?php echo esc_html($settings['bundle_title']); ?></h3>
                        <?php endif; ?>
                        
                        <?php if (!empty($settings['bundle_subtitle'])): ?>
                            <span class="dakhl-pbh-sub-title"><?php echo esc_html($settings['bundle_subtitle']); ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- فهرست محصولات -->
                    <div class="dakhl-pbh-items-list">
                        <?php foreach ($resolved_items as $idx => $item_data): 
                            $badge_num = !empty($item_data['orig_item']['item_badge_num']) ? $this->to_persian_num($item_data['orig_item']['item_badge_num']) : $this->to_persian_num($idx + 1);
                        ?>
                            <div class="dakhl-pbh-item" data-index="<?php echo esc_attr($idx); ?>" tabindex="0">
                                
                                <div class="dakhl-pbh-item-content">
                                    <h4 class="dakhl-pbh-item-title">
                                        <?php if (!empty($item_data['link'])): ?>
                                            <a href="<?php echo esc_url($item_data['link']); ?>" target="_blank" rel="noopener">
                                                <?php echo esc_html($item_data['title']); ?>
                                            </a>
                                        <?php else: ?>
                                            <?php echo esc_html($item_data['title']); ?>
                                        <?php endif; ?>
                                    </h4>
                                </div>

                                <div class="dakhl-pbh-thumb-wrap">
                                    <div class="dakhl-pbh-item-thumb">
                                        <img src="<?php echo esc_url($item_data['thumb_url']); ?>" alt="<?php echo esc_attr($item_data['title']); ?>" loading="lazy" />
                                    </div>
                                    <span class="dakhl-pbh-item-num"><?php echo esc_html($badge_num); ?></span>
                                </div>

                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- بخش قیمت کل پکیج و خرید -->
                    <div class="dakhl-pbh-footer-box">
                        <div class="dakhl-pbh-price-row">
                            
                            <!-- سمت راست: تعداد کالا -->
                            <?php if (!empty($settings['show_items_count_badge']) && $settings['show_items_count_badge'] === 'yes'): ?>
                                <div class="dakhl-pbh-items-count-badge">
                                    <span class="dakhl-pbh-items-count-num"><?php echo esc_html($items_count_fa); ?></span>
                                    <span class="dakhl-pbh-items-count-lbl"><?php echo esc_html(!empty($settings['items_count_label']) ? $settings['items_count_label'] : 'کالا'); ?></span>
                                </div>
                            <?php endif; ?>

                            <!-- سمت چپ: قیمت و نشان تخفیف کل -->
                            <div class="dakhl-pbh-price-info">
                                <?php if (!empty($display_reg_price)): ?>
                                    <div class="dakhl-pbh-reg-row">
                                        <del class="dakhl-pbh-reg-price"><?php echo esc_html($display_reg_price); ?></del>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($display_sale_price)): ?>
                                    <div class="dakhl-pbh-final-row">
                                        <span class="dakhl-pbh-final-price"><?php echo esc_html($display_sale_price); ?></span>
                                        <span class="dakhl-pbh-currency-wrap">
                                            <?php echo $this->render_toman_badge('currentColor'); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                            </div>

                        </div>

                        <?php if (!empty($settings['show_buy_btn']) && $settings['show_buy_btn'] === 'yes'): 
                            $btn_type = !empty($settings['buy_btn_type']) ? $settings['buy_btn_type'] : 'ajax_cart';
                            $btn_url  = !empty($settings['buy_btn_url']['url']) ? $settings['buy_btn_url']['url'] : '#';
                        ?>
                            <div class="dakhl-pbh-action-row">
                                <?php if ($btn_type === 'link'): ?>
                                    <a href="<?php echo esc_url($btn_url); ?>" class="dakhl-pbh-buy-btn">
                                        <span class="dakhl-pbh-btn-text"><?php echo esc_html(!empty($settings['buy_btn_text']) ? $settings['buy_btn_text'] : 'خرید یکجای پکیج'); ?></span>
                                    </a>
                                <?php else: ?>
                                    <button type="button" class="dakhl-pbh-buy-btn dakhl-pbh-ajax-buy dakhl-custom-add-to-cart-btn">
                                        <span class="dakhl-pbh-btn-text"><?php echo esc_html(!empty($settings['buy_btn_text']) ? $settings['buy_btn_text'] : 'خرید یکجای پکیج'); ?></span>
                                        <span class="dakhl-pbh-btn-spinner" style="display:none;"></span>
                                    </button>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

                <!-- STACK 2: ستون تصویر پکیج با نقاط هات‌اسپات (کاملاً وسط‌چین و دقیق) -->
                <div class="dakhl-pbh-col-image">
                    
                    <div class="dakhl-pbh-image-wrap">
                        <img src="<?php echo esc_url($main_img_url); ?>" alt="<?php echo esc_attr(!empty($settings['bundle_title']) ? $settings['bundle_title'] : 'پکیج'); ?>" class="dakhl-pbh-main-img" />

                        <!-- هات‌اسپات‌های تعاملی کاملاً منطبق بر ابعاد تصویر -->
                        <div class="dakhl-pbh-hotspots-layer">
                            <?php foreach ($resolved_items as $idx => $item_data): 
                                $orig = $item_data['orig_item'];
                                $x_desk = (isset($orig['hotspot_x']['size']) && is_numeric($orig['hotspot_x']['size'])) ? floatval($orig['hotspot_x']['size']) : 50;
                                $y_desk = (isset($orig['hotspot_y']['size']) && is_numeric($orig['hotspot_y']['size'])) ? floatval($orig['hotspot_y']['size']) : 50;

                                $x_tab  = (isset($orig['hotspot_x_tablet']['size']) && is_numeric($orig['hotspot_x_tablet']['size'])) ? floatval($orig['hotspot_x_tablet']['size']) : $x_desk;
                                $y_tab  = (isset($orig['hotspot_y_tablet']['size']) && is_numeric($orig['hotspot_y_tablet']['size'])) ? floatval($orig['hotspot_y_tablet']['size']) : $y_desk;

                                $x_mob  = (isset($orig['hotspot_x_mobile']['size']) && is_numeric($orig['hotspot_x_mobile']['size'])) ? floatval($orig['hotspot_x_mobile']['size']) : $x_tab;
                                $y_mob  = (isset($orig['hotspot_y_mobile']['size']) && is_numeric($orig['hotspot_y_mobile']['size'])) ? floatval($orig['hotspot_y_mobile']['size']) : $y_tab;

                                $badge_text = !empty($orig['hotspot_badge_text']) ? $this->to_persian_num($orig['hotspot_badge_text']) : '';
                                $badge_dir  = !empty($orig['hotspot_badge_direction']) ? $orig['hotspot_badge_direction'] : 'top-left';
                                $raw_tt_pos = !empty($orig['tooltip_position']) ? $orig['tooltip_position'] : 'auto';
                                if ($raw_tt_pos === 'auto') {
                                    $tt_pos = ($y_desk > 48) ? 'top' : 'bottom';
                                } else {
                                    $tt_pos = in_array($raw_tt_pos, ['top', 'bottom', 'left', 'right']) ? $raw_tt_pos : 'top';
                                }

                                if ($x_desk <= 32) {
                                    $h_align = 'align-edge-right';
                                } elseif ($x_desk >= 68) {
                                    $h_align = 'align-edge-left';
                                } else {
                                    $h_align = 'align-center';
                                }

                                $is_active  = '';
                            ?>
                                <div class="dakhl-pbh-pin<?php echo esc_attr($is_active); ?> dir-<?php echo esc_attr($badge_dir); ?>" 
                                     data-index="<?php echo esc_attr($idx); ?>" 
                                     data-tt-pos="<?php echo esc_attr($tt_pos); ?>"
                                     style="--pin-x-desk: <?php echo esc_attr($x_desk); ?>%; --pin-y-desk: <?php echo esc_attr($y_desk); ?>%; --pin-x-tab: <?php echo esc_attr($x_tab); ?>%; --pin-y-tab: <?php echo esc_attr($y_tab); ?>%; --pin-x-mob: <?php echo esc_attr($x_mob); ?>%; --pin-y-mob: <?php echo esc_attr($y_mob); ?>%;">
                                    
                                    <!-- نقطه مرکزی با پالس نوری -->
                                    <div class="dakhl-pbh-pin-anchor" tabindex="0" role="button" aria-label="<?php echo esc_attr($item_data['title']); ?>">
                                        <span class="dakhl-pbh-pin-pulse"></span>
                                        <span class="dakhl-pbh-pin-dot"></span>
                                    </div>


                                    <!-- کارت پاپ‌آپ شناور (Tooltip) -->
                                    <div class="dakhl-pbh-tooltip pos-<?php echo esc_attr($tt_pos); ?> <?php echo esc_attr($h_align); ?>" role="tooltip">
                                        <div class="dakhl-pbh-tooltip-inner">
                                            
                                            <div class="dakhl-pbh-tt-details">
                                                <h5 class="dakhl-pbh-tt-title">
                                                    <?php if (!empty($item_data['link'])): ?>
                                                        <a href="<?php echo esc_url($item_data['link']); ?>" target="_blank" rel="noopener">
                                                            <?php echo esc_html($item_data['title']); ?>
                                                        </a>
                                                    <?php else: ?>
                                                        <?php echo esc_html($item_data['title']); ?>
                                                    <?php endif; ?>
                                                </h5>
                                                
                                                <?php if (!empty($item_data['price'])): ?>
                                                    <div class="dakhl-pbh-tt-price-row">
                                                        <span class="dakhl-pbh-tt-price-val"><?php echo esc_html($item_data['price']); ?></span>
                                                        <span class="dakhl-pbh-tt-currency-wrap">
                                                            <?php echo $this->render_toman_badge('currentColor'); ?>
                                                        </span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <div class="dakhl-pbh-tt-img-ring">
                                                <img src="<?php echo esc_url($item_data['thumb_url']); ?>" alt="<?php echo esc_attr($item_data['title']); ?>" loading="lazy" />
                                            </div>

                                        </div>
                                    </div>

                                </div>
                            <?php endforeach; ?>
                        </div>

                    </div>

                </div>

            </div>

        </div>

        <style>
            .dakhl-pbh-card,
            .dakhl-pbh-card button,
            .dakhl-pbh-card input,
            .dakhl-pbh-card select,
            .dakhl-pbh-card textarea,
            .dakhl-pbh-buy-btn,
            .dakhl-pbh-btn-text {
                font-family: var(--dakhl-font, inherit) !important;
            }

            .dakhl-pbh-card {
                position: relative;
                width: 100%;
                direction: rtl;
                box-sizing: border-box;
            }

            .dakhl-pbh-card * {
                box-sizing: border-box;
            }

            .dakhl-pbh-inner {
                display: flex;
                width: 100%;
            }

            /* استایل‌های اختصاصی نسخه دسکتاپ */
            @media (min-width: 992px) {
                .dakhl-pbh-card {
                    background-color: #f1f5f9;
                    border-radius: var(--dakhl-pbh-radius, 32px);
                    padding: var(--dakhl-pbh-padding, 24px);
                    max-height: var(--dakhl-pbh-max-height, 520px);
                }

                .dakhl-pbh-inner {
                    flex-direction: row;
                    align-items: stretch;
                    gap: var(--dakhl-pbh-gap, 20px);
                    max-height: var(--dakhl-pbh-max-height, 520px);
                }

                .dakhl-pbh-reversed .dakhl-pbh-inner {
                    flex-direction: row-reverse;
                }

                .dakhl-pbh-col-list {
                    flex: 0 0 calc(100% - var(--dakhl-pbh-image-width, 65%) - var(--dakhl-pbh-gap, 20px));
                    max-width: calc(100% - var(--dakhl-pbh-image-width, 65%) - var(--dakhl-pbh-gap, 20px));
                    width: calc(100% - var(--dakhl-pbh-image-width, 65%) - var(--dakhl-pbh-gap, 20px));
                    max-height: var(--dakhl-pbh-max-height, 520px);
                    overflow: hidden;
                    padding: 14px 18px;
                }

                .dakhl-pbh-col-image {
                    flex: 0 0 var(--dakhl-pbh-image-width, 65%);
                    max-width: var(--dakhl-pbh-image-width, 65%);
                    width: var(--dakhl-pbh-image-width, 65%);
                    max-height: var(--dakhl-pbh-max-height, 520px);
                    overflow: visible;
                    padding: 8px;
                }

                .dakhl-pbh-image-wrap {
                    max-height: var(--dakhl-pbh-max-height, 520px);
                }

                .dakhl-pbh-main-img {
                    object-fit: contain;
                    max-height: var(--dakhl-pbh-max-height, 520px);
                }
            }

            /* ستون لیست محصولات (پایه‌ای) */
            .dakhl-pbh-col-list {
                display: flex;
                flex-direction: column;
                justify-content: flex-start;
            }

            /* ستون عکس پکیج (پایه‌ای) */
            .dakhl-pbh-col-image {
                display: flex;
                flex-direction: column;
                justify-content: center;
                align-items: center;
                position: relative;
            }

            /* سربرگ */
            .dakhl-pbh-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 12px;
                padding-bottom: 6px;
                flex-shrink: 0;
            }

            .dakhl-pbh-brand-title {
                margin: 0;
                font-size: 20px;
                font-weight: 900;
                color: var(--dakhl-primary, #0284c7);
                letter-spacing: -0.5px;
            }

            .dakhl-pbh-sub-title {
                font-size: 13px;
                font-weight: 600;
                color: #94a3b8;
            }

            /* لیست محصولات با اسکرول نامحسوس در صورت ازدیاد اقلام */
            .dakhl-pbh-items-list {
                display: flex;
                flex-direction: column;
                gap: 8px;
                margin-bottom: 10px;
                overflow-y: auto;
                overflow-x: hidden;
                scrollbar-width: thin;
                scrollbar-color: rgba(148, 163, 184, 0.3) transparent;
                padding: 6px 8px;
            }

            .dakhl-pbh-items-list::-webkit-scrollbar {
                width: 4px;
            }

            .dakhl-pbh-items-list::-webkit-scrollbar-thumb {
                background: rgba(148, 163, 184, 0.4);
                border-radius: 4px;
            }

            .dakhl-pbh-item {
                position: relative;
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                padding: 9px 12px 9px 14px;
                background: #f8fafc;
                border: 1.5px solid rgba(226, 232, 240, 0.85);
                border-radius: 16px;
                transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
                cursor: pointer;
                box-sizing: border-box;
            }

            .dakhl-pbh-item:hover,
            .dakhl-pbh-item.is-active {
                background: #ffffff;
                border-color: var(--dakhl-primary, #0284c7);
                box-shadow: 0 4px 14px rgba(2, 132, 199, 0.15);
                transform: translateY(-2px);
            }

            .dakhl-pbh-item-content {
                flex: 1;
                min-width: 0;
            }

            .dakhl-pbh-item-title {
                margin: 0;
                font-size: 13px;
                font-weight: 700;
                color: #1e293b;
                line-height: 1.45;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }

            .dakhl-pbh-item-title a {
                color: inherit;
                text-decoration: none;
                transition: color 0.2s;
            }

            .dakhl-pbh-item-title a:hover {
                color: var(--dakhl-primary, #0284c7);
            }

            .dakhl-pbh-thumb-wrap {
                position: relative;
                flex-shrink: 0;
            }

            .dakhl-pbh-item-thumb {
                width: 48px;
                height: 48px;
                border-radius: 14px;
                overflow: hidden;
                background: #ffffff;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
                border: 1px solid rgba(226, 232, 240, 0.7);
            }

            .dakhl-pbh-item-thumb img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }

            .dakhl-pbh-item-num {
                position: absolute;
                bottom: -3px;
                left: 50%;
                transform: translateX(-50%);
                background: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                font-size: 10.5px;
                font-weight: 800;
                line-height: 1;
                padding: 2.5px 7px;
                border-radius: 20px;
                box-shadow: 0 2px 6px rgba(2, 132, 199, 0.3);
                border: 1.5px solid #ffffff;
            }

            /* بخش قیمت و فوتر */
            .dakhl-pbh-footer-box {
                margin-top: auto;
                padding-top: 16px;
                border-top: 1px dashed rgba(148, 163, 184, 0.35);
            }

            /* ردیف قیمت: تعداد سمت راست، قیمت سمت چپ */
            .dakhl-pbh-price-row {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 14px;
                direction: rtl;
            }

            /* نشان تعداد کالا - سمت راست */
            .dakhl-pbh-items-count-badge {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                min-width: 44px;
                order: 1;
            }

            .dakhl-pbh-items-count-num {
                font-size: 24px;
                font-weight: 900;
                color: var(--dakhl-primary, #0284c7);
                line-height: 1;
            }

            .dakhl-pbh-items-count-lbl {
                font-size: 11.5px;
                font-weight: 700;
                color: #64748b;
            }

            /* قیمت کل و تخفیف - سمت چپ */
            .dakhl-pbh-price-info {
                display: flex;
                flex-direction: column;
                align-items: flex-end;
                gap: 4px;
                order: 2;
                margin-right: auto;
            }

            .dakhl-pbh-reg-row {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 8px;
            }

            .dakhl-pbh-total-discount-badge {
                display: inline-block;
                background: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                font-size: 11.5px;
                font-weight: 800;
                padding: 2px 7px;
                border-radius: 8px;
            }

            .dakhl-pbh-reg-price {
                font-size: 13px;
                color: #94a3b8;
                text-decoration: line-through;
            }

            .dakhl-pbh-final-row {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 6px;
            }

            .dakhl-pbh-final-price {
                font-size: 21px;
                font-weight: 900;
                color: #0f172a;
                letter-spacing: -0.5px;
            }

            /* بج اختصاصی تومان قالب رخسار */
            .dakhl-pbh-currency-wrap,
            .dakhl-pbh-tt-currency-wrap {
                display: inline-flex;
                align-items: center;
                line-height: 1;
                vertical-align: middle;
            }

            .dakhl-pbh-currency-wrap .dakhl-toman-custom,
            .dakhl-pbh-currency-wrap .dakhl-toman-svg-badge,
            .dakhl-pbh-tt-currency-wrap .dakhl-toman-custom,
            .dakhl-pbh-tt-currency-wrap .dakhl-toman-svg-badge {
                display: inline-flex;
                align-items: center;
                line-height: 1;
            }

            .dakhl-pbh-currency-wrap svg.dakhl-toman-svg {
                width: 16px;
                height: 15px;
                display: inline-block;
                vertical-align: middle;
            }

            .dakhl-pbh-tt-currency-wrap svg.dakhl-toman-svg {
                width: 14px;
                height: 13px;
                display: inline-block;
                vertical-align: middle;
            }

            .dakhl-pbh-currency-wrap svg.dakhl-toman-svg path,
            .dakhl-pbh-tt-currency-wrap svg.dakhl-toman-svg path {
                fill: currentColor;
            }

            /* دکمه خرید پکیج (کپسولی و مینیمال) */
            .dakhl-pbh-buy-btn {
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                background: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                border: none;
                outline: none;
                font-size: 13.5px;
                font-weight: 800;
                height: 40px;
                padding: 0 24px;
                border-radius: 50px;
                cursor: pointer;
                text-decoration: none;
                transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
                box-shadow: 0 4px 14px rgba(2, 132, 199, 0.28);
                box-sizing: border-box;
            }

            .dakhl-pbh-buy-btn:hover {
                filter: brightness(0.9);
                transform: translateY(-1.5px);
                box-shadow: 0 6px 18px rgba(2, 132, 199, 0.38);
            }

            .dakhl-pbh-buy-btn:active {
                transform: translateY(0);
            }

            /* مخفی کردن متن پیش‌فرض مشاهده سبد خرید ووکامرس زیر دکمه */
            .dakhl-pbh-action-row .added_to_cart,
            .dakhl-pbh-card .added_to_cart {
                display: none !important;
            }

            .dakhl-pbh-btn-spinner {
                width: 16px;
                height: 16px;
                border: 2px solid rgba(255, 255, 255, 0.4);
                border-top-color: #ffffff;
                border-radius: 50%;
                animation: dakhl-pbh-spin 0.6s linear infinite;
            }

            @keyframes dakhl-pbh-spin {
                to { transform: rotate(360deg); }
            }

            /* کادر تصویر پکیج - دقیقاً منطبق بر ابعاد عکس و محدود به ارتفاع قاب */
            .dakhl-pbh-image-wrap {
                position: relative;
                display: inline-flex;
                justify-content: center;
                align-items: center;
                width: auto;
                max-width: 100%;
                max-height: 520px;
                margin: 0 auto;
                border-radius: 24px;
                overflow: visible;
            }

            .dakhl-pbh-main-img {
                width: auto;
                max-width: 100%;
                height: auto;
                max-height: 520px;
                object-fit: contain;
                border-radius: 24px;
                display: block;
                margin: 0 auto;
            }

            .dakhl-pbh-hotspots-layer {
                position: absolute;
                inset: 0;
                pointer-events: none;
                line-height: normal;
            }

            /* پین و هات‌اسپات */
            .dakhl-pbh-pin {
                position: absolute;
                top: var(--pin-y-desk);
                right: var(--pin-x-desk);
                transform: translate(50%, -50%);
                pointer-events: auto;
                z-index: 10;
                transition: z-index 0.2s ease;
            }

            .dakhl-pbh-pin.is-active,
            .dakhl-pbh-pin:hover {
                z-index: 40;
            }

            .dakhl-pbh-pin-anchor {
                position: relative;
                width: 24px;
                height: 24px;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                outline: none;
                animation: dakhl-pbh-pin-float 3s ease-in-out infinite;
                transition: transform 0.25s ease;
            }

            .dakhl-pbh-pin:nth-child(2n) .dakhl-pbh-pin-anchor {
                animation-delay: 0.6s;
            }

            .dakhl-pbh-pin:nth-child(3n) .dakhl-pbh-pin-anchor {
                animation-delay: 1.2s;
            }

            .dakhl-pbh-pin:nth-child(4n) .dakhl-pbh-pin-anchor {
                animation-delay: 1.8s;
            }

            .dakhl-pbh-pin:hover .dakhl-pbh-pin-anchor,
            .dakhl-pbh-pin.is-active .dakhl-pbh-pin-anchor {
                animation-play-state: paused;
            }

            @keyframes dakhl-pbh-pin-float {
                0%, 100% {
                    transform: translateY(0);
                }
                50% {
                    transform: translateY(-5px);
                }
            }

            .dakhl-pbh-pin-pulse {
                position: absolute;
                width: 36px;
                height: 36px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.45);
                animation: dakhl-pbh-radar 2.4s cubic-bezier(0.25, 0.8, 0.25, 1) infinite;
                pointer-events: none !important;
            }

            .dakhl-pbh-pin.is-active .dakhl-pbh-pin-pulse {
                background: rgba(225, 29, 72, 0.45);
                animation-duration: 1.2s;
                pointer-events: none !important;
            }

            @keyframes dakhl-pbh-radar {
                0% {
                    transform: scale(0.6);
                    opacity: 0.9;
                }
                100% {
                    transform: scale(2.2);
                    opacity: 0;
                }
            }

            .dakhl-pbh-pin-dot {
                position: relative;
                width: 15px;
                height: 15px;
                border-radius: 50%;
                background: #ffffff;
                box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.6), 0 2px 10px rgba(0, 0, 0, 0.3);
                transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            }

            .dakhl-pbh-pin.is-active .dakhl-pbh-pin-dot,
            .dakhl-pbh-pin:hover .dakhl-pbh-pin-dot {
                background: var(--dakhl-primary, #0284c7);
                box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.4), 0 0 16px rgba(2, 132, 199, 0.6);
                transform: scale(1.18);
            }

            /* نشان تخفیف روی نقطه و خط راهنما - شیشه‌ای و دارای انیمیشن */
            .dakhl-pbh-pin-badge-wrap {
                position: absolute;
                display: flex;
                align-items: center;
                pointer-events: none;
            }

            .dakhl-pbh-pin.dir-top-left .dakhl-pbh-pin-badge-wrap {
                bottom: 100%;
                right: 100%;
                flex-direction: column-reverse;
                align-items: flex-start;
                margin-bottom: 2px;
                margin-right: 4px;
            }

            .dakhl-pbh-pin.dir-top-right .dakhl-pbh-pin-badge-wrap {
                bottom: 100%;
                left: 100%;
                flex-direction: column-reverse;
                align-items: flex-end;
                margin-bottom: 2px;
                margin-left: 4px;
            }

            .dakhl-pbh-pin.dir-bottom-left .dakhl-pbh-pin-badge-wrap {
                top: 100%;
                right: 100%;
                flex-direction: column;
                align-items: flex-start;
                margin-top: 2px;
                margin-right: 4px;
            }

            .dakhl-pbh-pin.dir-bottom-right .dakhl-pbh-pin-badge-wrap {
                top: 100%;
                left: 100%;
                flex-direction: column;
                align-items: flex-end;
                margin-top: 2px;
                margin-left: 4px;
            }

            .dakhl-pbh-pin.dir-center .dakhl-pbh-pin-badge-wrap {
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%);
            }

            /* پنهان‌سازی کامل نشان‌های تخفیف */
            .dakhl-pbh-pin-badge-wrap,
            .dakhl-pbh-total-discount-badge {
                display: none !important;
            }

            /* پاپ‌آپ شناور کادر سفید (Solid White Tooltip Card) */
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tooltip,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tooltip,
            .dakhl-pbh-tooltip {
                position: absolute;
                z-index: 50;
                opacity: 0;
                visibility: hidden;
                transform: scale(0.92) translateY(8px);
                transition: opacity 0.22s cubic-bezier(0.16, 1, 0.3, 1),
                            transform 0.22s cubic-bezier(0.16, 1, 0.3, 1),
                            visibility 0.22s;
                pointer-events: none;
                width: 240px;
                max-width: 85vw;
                background: #ffffff !important;
                background-color: #ffffff !important;
                backdrop-filter: none !important;
                -webkit-backdrop-filter: none !important;
                border: 1px solid #e2e8f0 !important;
                border-radius: 18px !important;
                padding: 10px 14px;
                box-shadow: 0 10px 25px -3px rgba(0, 0, 0, 0.12), 0 4px 6px -2px rgba(0, 0, 0, 0.05) !important;
            }

            /* پل نامرئی جهت حفظ هاور حین جابجایی موس به سمت پاپ‌آپ */
            .dakhl-pbh-tooltip::before {
                content: '';
                position: absolute;
                inset: -14px -10px -14px -10px;
                z-index: -1;
                pointer-events: auto;
            }

            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip {
                opacity: 1 !important;
                visibility: visible !important;
                pointer-events: auto !important;
            }

            /* جهات باز شدن پاپ‌آپ و تراز هوشمند بر اساس موقعیت نقطه */
            .dakhl-pbh-tooltip.pos-top,
            .dakhl-pbh-tooltip.pos-top.align-center,
            .dakhl-pbh-tooltip.pos-auto {
                bottom: calc(100% + 14px);
                right: 50%;
                left: auto;
                transform: translateX(50%) scale(0.92) translateY(8px);
                transform-origin: bottom center;
            }
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top.align-center,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-auto,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top.align-center,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-auto,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top.align-center,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top.align-center,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top.align-center,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top.align-center {
                transform: translateX(50%) scale(1) translateY(0) !important;
            }

            /* تراز پاپ‌آپ زمانی که نقطه در سمت چپ کادر قرار دارد */
            .dakhl-pbh-tooltip.pos-top.align-edge-left {
                bottom: calc(100% + 14px);
                left: -12px;
                right: auto;
                transform: scale(0.92) translateY(8px);
                transform-origin: bottom left;
            }
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top.align-edge-left,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top.align-edge-left,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top.align-edge-left,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top.align-edge-left,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top.align-edge-left,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top.align-edge-left {
                transform: scale(1) translateY(0) !important;
            }

            /* تراز پاپ‌آپ زمانی که نقطه در سمت راست کادر قرار دارد */
            .dakhl-pbh-tooltip.pos-top.align-edge-right {
                bottom: calc(100% + 14px);
                right: -12px;
                left: auto;
                transform: scale(0.92) translateY(8px);
                transform-origin: bottom right;
            }
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top.align-edge-right,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top.align-edge-right,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top.align-edge-right,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top.align-edge-right,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-top.align-edge-right,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-top.align-edge-right {
                transform: scale(1) translateY(0) !important;
            }

            .dakhl-pbh-tooltip.pos-bottom,
            .dakhl-pbh-tooltip.pos-bottom.align-center {
                top: calc(100% + 14px);
                right: 50%;
                left: auto;
                transform: translateX(50%) scale(0.92) translateY(-8px);
                transform-origin: top center;
            }
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom.align-center,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom.align-center,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom {
                transform: translateX(50%) scale(1) translateY(0) !important;
            }

            .dakhl-pbh-tooltip.pos-bottom.align-edge-left {
                top: calc(100% + 14px);
                left: -12px;
                right: auto;
                transform: scale(0.92) translateY(-8px);
                transform-origin: top left;
            }
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom.align-edge-left,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom.align-edge-left,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom.align-edge-left,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom.align-edge-left,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom.align-edge-left,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom.align-edge-left {
                transform: scale(1) translateY(0) !important;
            }

            .dakhl-pbh-tooltip.pos-bottom.align-edge-right {
                top: calc(100% + 14px);
                right: -12px;
                left: auto;
                transform: scale(0.92) translateY(-8px);
                transform-origin: top right;
            }
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom.align-edge-right,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom.align-edge-right,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom.align-edge-right,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom.align-edge-right,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-bottom.align-edge-right,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-bottom.align-edge-right {
                transform: scale(1) translateY(0) !important;
            }

            .dakhl-pbh-tooltip.pos-left {
                top: 50%;
                left: calc(100% + 14px);
                transform: translateY(-50%) scale(0.92) translateX(8px);
            }
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-left,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-left,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-left,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-left,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-left,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-left {
                transform: translateY(-50%) scale(1) translateX(0) !important;
            }

            .dakhl-pbh-tooltip.pos-right {
                top: 50%;
                right: calc(100% + 14px);
                transform: translateY(-50%) scale(0.92) translateX(-8px);
            }
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-right,
            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-right,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-right,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-right,
            .dakhl-pbh-pin.is-active .dakhl-pbh-tooltip.pos-right,
            .dakhl-pbh-pin:hover .dakhl-pbh-tooltip.pos-right {
                transform: translateY(-50%) scale(1) translateX(0) !important;
            }

            /* فلش اشاره‌گر متصل به پاپ‌آپ و معطوف به نقطه */
            .dakhl-pbh-tooltip::after {
                content: '';
                position: absolute;
                width: 10px;
                height: 10px;
                background: #ffffff !important;
                border: 1px solid #e2e8f0 !important;
                transform: rotate(45deg);
                pointer-events: none;
                z-index: 1;
            }
            .dakhl-pbh-tooltip.pos-top::after {
                bottom: -5px;
                border-top: none !important;
                border-left: none !important;
            }
            .dakhl-pbh-tooltip.pos-bottom::after {
                top: -5px;
                border-bottom: none !important;
                border-right: none !important;
            }
            .dakhl-pbh-tooltip.align-center::after {
                right: calc(50% - 5px);
                left: auto;
            }
            .dakhl-pbh-tooltip.align-edge-right::after {
                right: 20px;
                left: auto;
            }
            .dakhl-pbh-tooltip.align-edge-left::after {
                left: 20px;
                right: auto;
            }

            .dakhl-pbh-tooltip-inner {
                display: flex;
                align-items: center;
                gap: 12px;
                direction: rtl;
            }

            .dakhl-pbh-tt-details {
                flex: 1;
                min-width: 0;
            }

            .dakhl-pbh-tt-title {
                margin: 0 0 6px 0;
                font-size: 13px;
                font-weight: 800;
                color: #0f172a;
                line-height: 1.4;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                text-shadow: 0 1px 2px rgba(255, 255, 255, 0.85);
            }

            .dakhl-pbh-tt-title a {
                color: inherit;
                text-decoration: none;
            }

            .dakhl-pbh-tt-price-row {
                display: flex;
                align-items: center;
                gap: 6px;
            }

            .dakhl-pbh-tt-price-val {
                font-size: 14.5px;
                font-weight: 900;
                color: #0f172a;
            }

            body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-img-ring,
            #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-img-ring,
            .dakhl-pbh-tt-img-ring {
                position: relative;
                flex-shrink: 0;
                width: 48px;
                height: 48px;
                border-radius: 14px;
                overflow: hidden;
                padding: 2px;
                background: #f8fafc !important;
                background-color: #f8fafc !important;
                border: 1px solid #e2e8f0 !important;
                box-shadow: none !important;
            }

            .dakhl-pbh-tt-img-ring img {
                width: 100%;
                height: 100%;
                border-radius: 12px;
                object-fit: cover;
                display: block;
            }

            /* ریسپانسیو - تبدیل به ۲ باکس مجزا در تبلت و موبایل */
            @media (max-width: 991px) {
                body #<?php echo esc_attr($widget_id); ?>.dakhl-pbh-card,
                #<?php echo esc_attr($widget_id); ?>.dakhl-pbh-card,
                .dakhl-pbh-card {
                    background: transparent !important;
                    background-color: transparent !important;
                    border: none !important;
                    box-shadow: none !important;
                    padding: 0 !important;
                    margin-top: 0 !important;
                    margin-bottom: 24px !important;
                    max-height: none !important;
                    height: auto !important;
                    overflow: visible !important;
                    width: 100% !important;
                    max-width: 100% !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-inner,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-inner,
                .dakhl-pbh-inner,
                body #<?php echo esc_attr($widget_id); ?>.dakhl-pbh-reversed .dakhl-pbh-inner,
                #<?php echo esc_attr($widget_id); ?>.dakhl-pbh-reversed .dakhl-pbh-inner,
                .dakhl-pbh-reversed .dakhl-pbh-inner {
                    display: flex !important;
                    flex-direction: column !important;
                    gap: 16px !important;
                    max-height: none !important;
                    height: auto !important;
                    width: 100% !important;
                    overflow: visible !important;
                }

                /* باکس بالایی: لیست و مشخصات محصولات */
                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-col-list,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-col-list,
                .dakhl-pbh-col-list {
                    order: 1 !important;
                    flex: 1 1 100% !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    min-width: 100% !important;
                    max-height: none !important;
                    height: auto !important;
                    overflow: visible !important;
                    background: #ffffff !important;
                    border-radius: 20px !important;
                    padding: 18px 16px !important;
                    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06) !important;
                    border: 1px solid rgba(0, 0, 0, 0.06) !important;
                    box-sizing: border-box !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-header,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-header,
                .dakhl-pbh-header {
                    margin-bottom: 12px !important;
                    padding-bottom: 8px !important;
                    border-bottom: 1px dashed rgba(148, 163, 184, 0.25) !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-brand-title,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-brand-title,
                .dakhl-pbh-brand-title {
                    font-size: 18px !important;
                    line-height: 1.3 !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-sub-title,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-sub-title,
                .dakhl-pbh-sub-title {
                    font-size: 12px !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-items-list,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-items-list,
                .dakhl-pbh-items-list {
                    max-height: none !important;
                    height: auto !important;
                    overflow: visible !important;
                    gap: 10px !important;
                    margin-bottom: 14px !important;
                    padding: 4px 6px !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item,
                .dakhl-pbh-item {
                    padding: 9px 12px 9px 14px !important;
                    border-radius: 16px !important;
                    background: #ffffff !important;
                    border: 1px solid #e2e8f0 !important;
                    box-shadow: 0 1px 3px rgba(0, 0, 0, 0.04) !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item.is-active,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item.is-active,
                .dakhl-pbh-item.is-active {
                    background: #ffffff !important;
                    border-color: var(--dakhl-primary, #0284c7) !important;
                    box-shadow: 0 4px 14px rgba(2, 132, 199, 0.15) !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item-title,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item-title,
                .dakhl-pbh-item-title {
                    font-size: 13px !important;
                    line-height: 1.4 !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-footer-box,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-footer-box,
                .dakhl-pbh-footer-box {
                    margin-top: 14px !important;
                    padding-top: 14px !important;
                    border-top: 1px dashed rgba(148, 163, 184, 0.35) !important;
                    width: 100% !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-action-row,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-action-row {
                    display: flex !important;
                    justify-content: center !important;
                    width: 100% !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-buy-btn,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-buy-btn,
                .dakhl-pbh-buy-btn {
                    width: 100% !important;
                    max-width: 240px !important;
                    border-radius: 50px !important;
                    height: 40px !important;
                    padding: 0 20px !important;
                    font-size: 13.5px !important;
                    font-weight: 800 !important;
                    margin: 0 auto !important;
                }

                /* باکس پایینی: تصویر، هات‌اسپات‌ها و کادر اختصاصی */
                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-col-image,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-col-image,
                .dakhl-pbh-col-image {
                    order: 2 !important;
                    flex: 1 1 100% !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    min-width: 100% !important;
                    max-height: none !important;
                    height: auto !important;
                    overflow: visible !important;
                    background: #ffffff !important;
                    border-radius: 20px !important;
                    padding: 16px 12px !important;
                    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.06) !important;
                    border: 1px solid rgba(0, 0, 0, 0.06) !important;
                    position: relative !important;
                    display: flex !important;
                    flex-direction: column !important;
                    justify-content: center !important;
                    align-items: center !important;
                    box-sizing: border-box !important;
                    margin-bottom: 28px !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-image-wrap,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-image-wrap,
                .dakhl-pbh-image-wrap {
                    display: inline-flex !important;
                    width: auto !important;
                    max-width: 100% !important;
                    max-height: 460px !important;
                    border-radius: 16px !important;
                    margin: 0 auto !important;
                    position: relative !important;
                    overflow: visible !important;
                    line-height: 0 !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-main-img,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-main-img,
                .dakhl-pbh-main-img {
                    width: auto !important;
                    max-width: 100% !important;
                    height: auto !important;
                    max-height: 440px !important;
                    object-fit: contain !important;
                    border-radius: 16px !important;
                    display: block !important;
                    margin: 0 auto !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin,
                .dakhl-pbh-pin {
                    position: absolute !important;
                    top: var(--pin-y-tab) !important;
                    right: var(--pin-x-tab) !important;
                    transform: translate(50%, -50%) !important;
                    display: block !important;
                    visibility: visible !important;
                    opacity: 1 !important;
                    z-index: 15 !important;
                    pointer-events: auto !important;
                }
            }

            @media (max-width: 767px) {
                /* اتصال کامل کارت به لبه‌های نمایشگر در موبایل */
                body #<?php echo esc_attr($widget_id); ?>.dakhl-pbh-card,
                #<?php echo esc_attr($widget_id); ?>.dakhl-pbh-card,
                .elementor-widget-dakhl-product-bundle-hotspot #<?php echo esc_attr($widget_id); ?>.dakhl-pbh-card {
                    margin-left: calc(-50vw + 50%) !important;
                    margin-right: calc(-50vw + 50%) !important;
                    width: 100vw !important;
                    max-width: 100vw !important;
                    box-sizing: border-box !important;
                    margin-top: 0 !important;
                    margin-bottom: 24px !important;
                    padding-left: 0 !important;
                    padding-right: 0 !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-inner,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-inner,
                .dakhl-pbh-inner,
                body #<?php echo esc_attr($widget_id); ?>.dakhl-pbh-reversed .dakhl-pbh-inner,
                #<?php echo esc_attr($widget_id); ?>.dakhl-pbh-reversed .dakhl-pbh-inner,
                .dakhl-pbh-reversed .dakhl-pbh-inner {
                    gap: 14px !important;
                    width: 100% !important;
                    max-width: 100% !important;
                }

                /* باکس بالایی محصولات در موبایل - کاملاً چسبیده به لبه‌ها */
                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-col-list,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-col-list,
                .dakhl-pbh-col-list {
                    border-radius: 0 !important;
                    border-left: none !important;
                    border-right: none !important;
                    border-top: 1px solid rgba(0, 0, 0, 0.06) !important;
                    border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
                    padding: 16px 14px !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    box-sizing: border-box !important;
                    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04) !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-brand-title,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-brand-title,
                .dakhl-pbh-brand-title {
                    font-size: 16.5px !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item,
                .dakhl-pbh-item {
                    padding: 8px 10px 8px 12px !important;
                    border-radius: 14px !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item-thumb,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item-thumb,
                .dakhl-pbh-item-thumb {
                    width: 44px !important;
                    height: 44px !important;
                    border-radius: 12px !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item-title,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-item-title,
                .dakhl-pbh-item-title {
                    font-size: 12px !important;
                    line-height: 1.35 !important;
                }

                /* دکمه خرید جمع‌وجور و مینیمال در موبایل */
                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-buy-btn,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-buy-btn,
                .dakhl-pbh-buy-btn {
                    height: 38px !important;
                    padding: 0 18px !important;
                    font-size: 13px !important;
                    font-weight: 800 !important;
                    border-radius: 50px !important;
                    width: 100% !important;
                    max-width: 200px !important;
                    margin: 0 auto !important;
                    box-shadow: 0 3px 10px rgba(225, 29, 72, 0.25) !important;
                }

                /* باکس پایینی تصویر در موبایل - کاملاً چسبیده به لبه‌ها */
                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-col-image,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-col-image,
                .dakhl-pbh-col-image {
                    border-radius: 0 !important;
                    border-left: none !important;
                    border-right: none !important;
                    border-top: 1px solid rgba(0, 0, 0, 0.06) !important;
                    border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
                    padding: 16px 10px !important;
                    margin-bottom: 24px !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    box-sizing: border-box !important;
                    box-shadow: 0 4px 16px rgba(0, 0, 0, 0.04) !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-image-wrap,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-image-wrap,
                .dakhl-pbh-image-wrap {
                    display: inline-flex !important;
                    width: auto !important;
                    max-width: 100% !important;
                    max-height: 400px !important;
                    position: relative !important;
                    margin: 0 auto !important;
                    overflow: visible !important;
                    line-height: 0 !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-main-img,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-main-img,
                .dakhl-pbh-main-img {
                    width: auto !important;
                    max-width: 100% !important;
                    height: auto !important;
                    max-height: 380px !important;
                    object-fit: contain !important;
                    border-radius: 14px !important;
                    display: block !important;
                    margin: 0 auto !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin,
                .dakhl-pbh-pin {
                    position: absolute !important;
                    top: var(--pin-y-mob) !important;
                    right: var(--pin-x-mob) !important;
                    transform: translate(50%, -50%) !important;
                    display: block !important;
                    visibility: visible !important;
                    opacity: 1 !important;
                    z-index: 15 !important;
                    pointer-events: auto !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin-anchor,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin-anchor,
                .dakhl-pbh-pin-anchor {
                    width: 22px !important;
                    height: 22px !important;
                    display: flex !important;
                    visibility: visible !important;
                    opacity: 1 !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin-dot,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin-dot,
                .dakhl-pbh-pin-dot {
                    width: 14px !important;
                    height: 14px !important;
                    display: block !important;
                    visibility: visible !important;
                    background-color: #ffffff !important;
                    box-shadow: 0 0 0 3px rgba(255, 255, 255, 0.6), 0 2px 8px rgba(0, 0, 0, 0.3) !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin-pulse,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin-pulse,
                .dakhl-pbh-pin-pulse {
                    width: 32px !important;
                    height: 32px !important;
                    display: block !important;
                    visibility: visible !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin-badge,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-pin-badge,
                .dakhl-pbh-pin-badge {
                    font-size: 9.5px !important;
                    padding: 2.5px 7px !important;
                    border-radius: 20px !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tooltip,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tooltip,
                .dakhl-pbh-tooltip {
                    width: 215px !important;
                    max-width: 80vw !important;
                    padding: 8px 10px !important;
                    border-radius: 16px !important;
                    background: #ffffff !important;
                    background-color: #ffffff !important;
                    backdrop-filter: none !important;
                    -webkit-backdrop-filter: none !important;
                    border: 1px solid #e2e8f0 !important;
                    box-shadow: 0 10px 25px -3px rgba(0, 0, 0, 0.12), 0 4px 6px -2px rgba(0, 0, 0, 0.05) !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-img-ring,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-img-ring,
                .dakhl-pbh-tt-img-ring {
                    width: 42px !important;
                    height: 42px !important;
                    border-radius: 12px !important;
                    background: #f8fafc !important;
                    border: 1px solid #e2e8f0 !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-img-ring img,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-img-ring img,
                .dakhl-pbh-tt-img-ring img {
                    border-radius: 10px !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-title,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-title,
                .dakhl-pbh-tt-title {
                    font-size: 11.5px !important;
                }

                body #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-price-val,
                #<?php echo esc_attr($widget_id); ?> .dakhl-pbh-tt-price-val,
                .dakhl-pbh-tt-price-val {
                    font-size: 13px !important;
                }
            }
        </style>

        <script>
        (function() {
            var initWidget = function() {
                var $container = jQuery('#<?php echo esc_js($widget_id); ?>');
                if (!$container.length || $container.data('pbh-initialized')) return;
                $container.data('pbh-initialized', true);

                var isTouch = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0);

                var $items = $container.find('.dakhl-pbh-item');
                var $pins  = $container.find('.dakhl-pbh-pin');
                var hoverTimer = null;
                var userLocked = false;

                // تابع غیرفعال‌سازی همه موارد
                var deactivateAll = function() {
                    userLocked = false;
                    $items.removeClass('is-active');
                    $pins.removeClass('is-active');
                };

                // تابع فعال‌سازی آیتم و نقطه متناظر
                var activateIndex = function(idx) {
                    $items.removeClass('is-active');
                    $pins.removeClass('is-active');

                    var $activeItem = $items.filter('[data-index="' + idx + '"]');
                    var $activePin  = $pins.filter('[data-index="' + idx + '"]');

                    $activeItem.addClass('is-active');
                    $activePin.addClass('is-active');
                };

                // رفتار هاور دسکتاپ: در هاور پاپ‌آپ باز می‌شود و با خروج موس با تاخیر نرم بسته می‌شود
                $items.on('mouseenter', function() {
                    if (hoverTimer) clearTimeout(hoverTimer);
                    var idx = jQuery(this).data('index');
                    activateIndex(idx);
                });

                $items.on('mouseleave', function() {
                    if (!userLocked) {
                        if (hoverTimer) clearTimeout(hoverTimer);
                        hoverTimer = setTimeout(function() {
                            if (!userLocked) deactivateAll();
                        }, 250);
                    }
                });

                $pins.on('mouseenter', function() {
                    if (hoverTimer) clearTimeout(hoverTimer);
                    var idx = jQuery(this).data('index');
                    activateIndex(idx);
                });

                $pins.on('mouseleave', function() {
                    if (!userLocked) {
                        if (hoverTimer) clearTimeout(hoverTimer);
                        hoverTimer = setTimeout(function() {
                            if (!userLocked) deactivateAll();
                        }, 250);
                    }
                });

                // وقتی موس روی پاپ‌آپ قرار دارد بسته نشود
                $container.on('mouseenter', '.dakhl-pbh-tooltip', function() {
                    if (hoverTimer) clearTimeout(hoverTimer);
                });

                $container.on('mouseleave', '.dakhl-pbh-tooltip', function() {
                    if (!userLocked) {
                        if (hoverTimer) clearTimeout(hoverTimer);
                        hoverTimer = setTimeout(function() {
                            if (!userLocked) deactivateAll();
                        }, 250);
                    }
                });

                // رفتار کلیک در دسکتاپ و تاچ در موبایل: قابلیت انتخاب و ثابت ماندن (Lock)
                $items.on('click', function(e) {
                    if (jQuery(e.target).closest('a').length) return;
                    e.stopPropagation();
                    if (hoverTimer) clearTimeout(hoverTimer);
                    var idx = jQuery(this).data('index');
                    if (jQuery(this).hasClass('is-active') && userLocked) {
                        deactivateAll();
                    } else {
                        activateIndex(idx);
                        userLocked = true;
                    }
                });

                // کلیک اختصاصی روی خود نقطه هات‌اسپات
                $pins.find('.dakhl-pbh-pin-anchor').on('click', function(e) {
                    e.stopPropagation();
                    if (hoverTimer) clearTimeout(hoverTimer);
                    var $pin = jQuery(this).closest('.dakhl-pbh-pin');
                    var idx = $pin.data('index');
                    if ($pin.hasClass('is-active') && userLocked) {
                        deactivateAll();
                    } else {
                        activateIndex(idx);
                        userLocked = true;
                    }
                });

                // اگر در تصویر جایی به جز خود نقطه کلیک شد، کارت بسته شود
                $container.find('.dakhl-pbh-col-image').on('click', function(e) {
                    var $target = jQuery(e.target);
                    if ($target.closest('.dakhl-pbh-pin-anchor').length) return;
                    if ($target.closest('.dakhl-pbh-tooltip a').length) return;
                    deactivateAll();
                });

                // اگر در هر جای دیگر صفحه کلیک شد، کارت بسته شود
                jQuery(document).on('click', function(e) {
                    var $target = jQuery(e.target);
                    if ($target.closest('.dakhl-pbh-pin-anchor').length) return;
                    if ($target.closest('.dakhl-pbh-item').length) return;
                    if ($target.closest('.dakhl-pbh-tooltip a').length) return;
                    deactivateAll();
                });

                // دکمه خرید پکیج با AJAX و بررسی ورود کاربر طبق قوانین قالب رخسار
                var $buyBtn = $container.find('.dakhl-pbh-ajax-buy');
                $buyBtn.on('click', function(e) {
                    e.preventDefault();
                    var $btn = jQuery(this);

                    // بررسی لاگین بودن کاربر
                    var isSmsAuthEnabled = !window.dakhl_params || window.dakhl_params.auth_enable_sms === undefined || window.dakhl_params.auth_enable_sms === '1' || window.dakhl_params.auth_enable_sms === true || window.dakhl_params.auth_enable_sms === 1;
                    var isUserLoggedIn = document.body.classList.contains('logged-in') || 
                                         (window.dakhl_params && (window.dakhl_params.is_user_logged_in === true || window.dakhl_params.is_user_logged_in === '1' || window.dakhl_params.is_user_logged_in === 1));

                    if (isSmsAuthEnabled && !isUserLoggedIn) {
                        if (typeof window.dakhlOpenAuthModal === 'function') {
                            window.dakhlOpenAuthModal();
                        } else {
                            var $authModal = jQuery('#dakhl-auth-modal');
                            if ($authModal.length) {
                                $authModal.css('display', 'flex').addClass('show');
                                document.body.style.overflow = 'hidden';
                            } else {
                                alert('برای افزودن به سبد خرید لطفاً ابتدا وارد حساب کاربری خود شوید.');
                            }
                        }
                        return false;
                    }

                    if ($btn.hasClass('is-loading')) return;

                    var idsStr = $container.data('bundle-ids');
                    if (!idsStr) {
                        alert('هیچ محصولی برای افزودن به سبد خرید یافت نشد.');
                        return;
                    }

                    var prodIds = idsStr.toString().split(',').filter(Boolean);
                    if (!prodIds.length) {
                        alert('محصولات ووکامرس این پکیج معتبر نیستند.');
                        return;
                    }

                    $btn.addClass('is-loading');
                    $btn.find('.dakhl-pbh-btn-spinner').show();
                    $btn.find('.dakhl-pbh-btn-text').hide();

                    var ajaxUrl = (typeof dakhlCartData !== 'undefined' && dakhlCartData.ajaxUrl) ? dakhlCartData.ajaxUrl : 
                                  ((typeof dakhl_params !== 'undefined' && dakhl_params.ajax_url) ? dakhl_params.ajax_url : '/wp-admin/admin-ajax.php');

                    jQuery.ajax({
                        url: ajaxUrl,
                        type: 'POST',
                        data: {
                            action: 'dakhl_add_bundle_to_cart',
                            product_ids: prodIds
                        },
                        success: function(resp) {
                            $btn.removeClass('is-loading');
                            $btn.find('.dakhl-pbh-btn-spinner').hide();
                            $btn.find('.dakhl-pbh-btn-text').show();

                            if (resp && resp.data && resp.data.require_login) {
                                if (typeof window.dakhlOpenAuthModal === 'function') {
                                    window.dakhlOpenAuthModal();
                                } else {
                                    var $authModal = jQuery('#dakhl-auth-modal');
                                    if ($authModal.length) {
                                        $authModal.css('display', 'flex').addClass('show');
                                        document.body.style.overflow = 'hidden';
                                    }
                                }
                                return;
                            }

                            if (resp && resp.success) {
                                if (resp.data && resp.data.fragments) {
                                    jQuery.each(resp.data.fragments, function(key, val) {
                                        jQuery(key).replaceWith(val);
                                    });
                                }

                                jQuery(document.body).trigger('added_to_cart', [resp.data.fragments, resp.data.cart_hash]);
                                jQuery(document.body).trigger('wc_fragment_refresh');

                                // حذف هرگونه لینک مشاهده سبد خرید زیر دکمه
                                $btn.siblings('.added_to_cart').remove();
                                $btn.parent().find('.added_to_cart').remove();

                                var $miniCart = jQuery('#dakhl-mini-cart, .dakhl-mini-cart-drawer, .dakhl-header-cart-drawer');
                                if ($miniCart.length) {
                                    $miniCart.addClass('is-open is-active show');
                                }

                                var $btnText = $btn.find('.dakhl-pbh-btn-text');
                                var origText = $btnText.text();
                                $btnText.text('به سبد خرید افزوده شد');
                                setTimeout(function() {
                                    $btnText.text(origText);
                                }, 2500);
                            } else {
                                alert((resp && resp.data && resp.data.message) ? resp.data.message : 'خطا در افزودن به سبد خرید.');
                            }
                        },
                        error: function() {
                            $btn.removeClass('is-loading');
                            $btn.find('.dakhl-pbh-btn-spinner').hide();
                            $btn.find('.dakhl-pbh-btn-text').show();
                            alert('خطا در برقراری ارتباط با سرور.');
                        }
                    });
                });
            };

            jQuery(document).ready(initWidget);
            jQuery(window).on('load', initWidget);

            if (window.elementorFrontend && window.elementorFrontend.hooks) {
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-product-bundle-hotspot.default', function() {
                    initWidget();
                });
            }
        })();
        </script>
        <?php
    }
}
