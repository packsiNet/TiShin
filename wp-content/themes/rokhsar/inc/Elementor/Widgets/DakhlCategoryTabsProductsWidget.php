<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlCategoryTabsProductsWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-category-tabs-products';
    }

    public function get_title() {
        return __('محصول با دسته‌بندی دسکتاپ', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-tabs';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    public function get_script_depends() {
        return ['swiper', 'swiper-js', 'elementor-frontend'];
    }

    public function get_style_depends() {
        return ['swiper-css', 'e-swiper'];
    }

    /**
     * Get WooCommerce Categories for Select
     */
    private function get_product_categories() {
        $options = ['' => __('— همه محصولات (بدون فیلتر دسته) —', 'dakhl')];
        if (taxonomy_exists('product_cat')) {
            $categories = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
            ]);
            if (!is_wp_error($categories) && !empty($categories)) {
                foreach ($categories as $category) {
                    $options[$category->term_id] = $category->name . ' (' . $category->count . ')';
                }
            }
        }
        return $options;
    }

    /**
     * Convert English digits to Persian
     */
    public static function to_persian_num($string) {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($english, $persian, (string)$string);
    }

    protected function register_controls() {

        // ==================== CONTENT SECTION: HEADER ==================== //
        $this->start_controls_section(
            'section_header',
            [
                'label' => __('سربرگ و تیتر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'header_title',
            [
                'label'       => __('عنوان بالای المان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('منتخب رخسار', 'dakhl'),
                'placeholder' => __('مثلاً: منتخب رخسار یا برگزیده‌ها', 'dakhl'),
                'label_block' => true,
            ]
        );

        $this->add_control(
            'header_title_tag',
            [
                'label'   => __('تگ HTML عنوان', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'h3',
                'options' => [
                    'h2'   => 'H2',
                    'h3'   => 'H3',
                    'h4'   => 'H4',
                    'h5'   => 'H5',
                    'div'  => 'div',
                    'span' => 'span',
                ],
            ]
        );

        $this->add_control(
            'tab_style_type',
            [
                'label'   => __('طرح تب‌ها', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'underline',
                'options' => [
                    'underline' => __('خط زیرین مدرن (Minimal Underline)', 'dakhl'),
                    'pill'      => __('کپسولی گوگولی (Cute Pill)', 'dakhl'),
                    'soft'      => __('پاستلی نرم (Soft Pastel)', 'dakhl'),
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT SECTION: TABS ==================== //
        $this->start_controls_section(
            'section_tabs',
            [
                'label' => __('تب‌های دسته‌بندی', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'title',
            [
                'label'       => __('عنوان تب', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('دئودورانت', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'category_id',
            [
                'label'       => __('دسته‌بندی ووکامرس', 'dakhl'),
                'type'        => Controls_Manager::SELECT,
                'options'     => $this->get_product_categories(),
                'default'     => '',
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'products_count',
            [
                'label'   => __('تعداد محصولات این تب', 'dakhl'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 8,
                'min'     => 2,
                'max'     => 30,
            ]
        );

        $repeater->add_control(
            'orderby',
            [
                'label'   => __('مرتب‌سازی محصولات', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'date',
                'options' => [
                    'date'       => __('جدیدترین', 'dakhl'),
                    'popularity' => __('پرفروش‌ترین', 'dakhl'),
                    'rating'     => __('بالاترین امتیاز', 'dakhl'),
                    'on_sale'    => __('تخفیف‌دارترین‌ها', 'dakhl'),
                    'rand'       => __('تصادفی', 'dakhl'),
                ],
            ]
        );

        $repeater->add_control(
            'custom_link',
            [
                'label'       => __('لینک مشاهده همه (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('https://your-site.com/shop/...', 'dakhl'),
                'description' => __('در صورت خالی بودن، لینک خود دسته‌بندی قرار می‌گیرد.', 'dakhl'),
                'label_block' => true,
            ]
        );

        $this->add_control(
            'tabs',
            [
                'label'       => __('لیست تب‌ها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    [
                        'title'          => __('دئودورانت', 'dakhl'),
                        'products_count' => 8,
                        'orderby'        => 'date',
                    ],
                    [
                        'title'          => __('مراقبت از مو', 'dakhl'),
                        'products_count' => 8,
                        'orderby'        => 'popularity',
                    ],
                    [
                        'title'          => __('برترین‌های سان سیف', 'dakhl'),
                        'products_count' => 8,
                        'orderby'        => 'on_sale',
                    ],
                ],
                'title_field' => '{{{ title }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT SECTION: CAROUSEL SETTINGS ==================== //
        $this->start_controls_section(
            'section_carousel_settings',
            [
                'label' => __('تنظیمات کاروسل', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'free_mode',
            [
                'label'        => __('اسکرول آزاد و پیوسته (بدون توقف دانه دانه)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('حرکت آزاد، روان و طبیعی مشابه اسکرول عادی صفحات وب و اپلیکیشن‌ها، بدون قفل شدن تکی روی هر کارت.', 'dakhl'),
            ]
        );

        $this->add_control(
            'show_navigation',
            [
                'label'        => __('نمایش دکمه‌های ناوبری (فلش‌ها)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_responsive_control(
            'slides_to_show',
            [
                'label'   => __('تعداد اسلاید در صفحه', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min'  => 1,
                        'max'  => 8,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'size' => 4.2,
                ],
                'tablet_default' => [
                    'size' => 2.5,
                ],
                'mobile_default' => [
                    'size' => 1.4,
                ],
            ]
        );

        $this->add_responsive_control(
            'space_between',
            [
                'label'   => __('فاصله بین کارت‌ها (px)', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default' => [
                    'size' => 14,
                ],
            ]
        );

        $this->add_control(
            'autoplay',
            [
                'label'        => __('پخش خودکار', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->add_control(
            'autoplay_speed',
            [
                'label'     => __('سرعت پخش خودکار (میلی‌ثانیه)', 'dakhl'),
                'type'      => Controls_Manager::NUMBER,
                'default'   => 3500,
                'condition' => [
                    'autoplay' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'nav_icon_name',
            [
                'label'       => __('نام آیکون ناوبری (کتابخانه آیکون‌ها)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'مثلاً: arrow-left-2 یا arrow-left',
                'description' => __('نام آیکون را از «تنظیمات رخسار > کتابخانه آیکون‌ها» کپی کنید.', 'dakhl'),
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT SECTION: MOBILE LAYOUT & EDGE BLEED ==================== //
        $this->start_controls_section(
            'section_mobile_layout',
            [
                'label' => __('تنظیمات نمایش موبایل و نفوذ به لبه', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'edge_to_edge',
            [
                'label'        => __('چسبیدن به لبه‌های صفحه در گوشی', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
                'render_type'  => 'template',
                'description'  => __('حذف فاصله‌های خالی چپ و راست کانتینر برای نفوذ کامل کاروسل به لبه‌ها در موبایل.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'edge_margin_bleed',
            [
                'label'          => __('میزان نفوذ به لبه‌ها (px)', 'dakhl'),
                'type'           => Controls_Manager::SLIDER,
                'range'          => [
                    'px' => [
                        'min' => 0,
                        'max' => 60,
                    ],
                ],
                'default'        => [
                    'size' => 0,
                ],
                'tablet_default' => [
                    'size' => 0,
                ],
                'mobile_default' => [
                    'size' => 15,
                ],
                'selectors'      => [
                    '{{WRAPPER}} .dakhl-cat-tabs-wrapper.is-edge-to-edge, {{WRAPPER}} .is-edge-to-edge' => 'margin-left: calc(-1 * {{SIZE}}{{UNIT}}) !important; margin-right: calc(-1 * {{SIZE}}{{UNIT}}) !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important; max-width: unset !important;',
                    '{{WRAPPER}} .dakhl-cat-tabs-wrapper.is-edge-to-edge .dakhl-ct-header, {{WRAPPER}} .is-edge-to-edge .dakhl-ct-header' => 'padding-left: 12px !important; padding-right: 12px !important;',
                ],
                'condition'      => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE SECTION: HEADER & TITLE ==================== //
        $this->start_controls_section(
            'style_header_section',
            [
                'label' => __('استایل تیتر بالا', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ تیتر', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#09090b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی تیتر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ct-title',
            ]
        );

        $this->add_responsive_control(
            'title_margin_bottom',
            [
                'label'      => __('فاصله تیتر تا تب‌ها (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 60,
                    ],
                ],
                'default'    => [
                    'size' => 14,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ct-title-row' => 'margin-bottom: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE SECTION: TABS ==================== //
        $this->start_controls_section(
            'style_tabs_section',
            [
                'label' => __('استایل تب‌ها و رنگ تم', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'tab_text_color',
            [
                'label'     => __('رنگ تب غیرفعال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#71717a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-tab-btn' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'tab_active_color',
            [
                'label'     => __('رنگ تم فعال / تاکیدی (Accent)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-tab-btn.is-active, {{WRAPPER}} .dakhl-ct-tab-btn:hover' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ct-tab-btn::after' => 'background-color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ct-sparkle' => 'background-color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ct-kicker' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .style-pill .dakhl-ct-tab-btn.is-active' => 'background-color: {{VALUE}} !important; color: #ffffff !important;',
                    '{{WRAPPER}} .style-soft .dakhl-ct-tab-btn.is-active' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ct-badge-float, {{WRAPPER}} .dakhl-ct-discount-badge' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'tab_typography',
                'label'    => __('تایپوگرافی تب‌ها', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ct-tab-btn',
            ]
        );

        $this->add_responsive_control(
            'tab_gap',
            [
                'label'     => __('فاصله بین تب‌ها (px)', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 4,
                        'max' => 60,
                    ],
                ],
                'default'   => [
                    'size' => 16,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-tabs-nav' => 'gap: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE SECTION: PRODUCT CARD ==================== //
        $this->start_controls_section(
            'style_card_section',
            [
                'label' => __('استایل کارت محصولات', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'card_img_max_height',
            [
                'label'      => __('حداکثر ارتفاع تصویر محصول (اختیاری)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 100,
                        'max' => 400,
                    ],
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ct-card-img' => 'max-height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'card_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-card' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'card_border_radius',
            [
                'label'     => __('انحنای حاشیه (Border Radius)', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 30,
                    ],
                ],
                'default'   => [
                    'size' => 16,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-card, {{WRAPPER}} .dakhl-ct-see-all-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('حاشیه کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ct-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_box_shadow',
                'label'    => __('سایه کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ct-card',
            ]
        );

        $this->add_control(
            'heading_card_details',
            [
                'label'     => __('متن و قیمت‌های کارت', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'brand_color',
            [
                'label'     => __('رنگ برند / دسته‌بندی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#8e8e93',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-brand' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'product_title_color',
            [
                'label'     => __('رنگ عنوان محصول', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1f2937',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-prod-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'price_color',
            [
                'label'     => __('رنگ قیمت نهایی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#111827',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-sale-price' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE SECTION: NAVIGATION BUTTONS ==================== //
        $this->start_controls_section(
            'style_nav_section',
            [
                'label' => __('استایل دکمه‌های ناوبری فلش', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->start_controls_tabs('tabs_nav_style');

        $this->start_controls_tab('tab_nav_normal', ['label' => __('عادی', 'dakhl')]);

        $this->add_control(
            'nav_icon_color',
            [
                'label'     => __('رنگ آیکون', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#27272a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-nav svg, {{WRAPPER}} .dakhl-ct-nav svg *' => 'fill: {{VALUE}} !important; color: {{VALUE}} !important; stroke: {{VALUE}} !important; filter: none !important;',
                ],
            ]
        );

        $this->add_control(
            'nav_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-nav' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->start_controls_tab('tab_nav_hover', ['label' => __('هاور', 'dakhl')]);

        $this->add_control(
            'nav_hover_icon_color',
            [
                'label'     => __('رنگ آیکون در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-nav:hover svg, {{WRAPPER}} .dakhl-ct-nav:hover svg *' => 'fill: {{VALUE}} !important; color: {{VALUE}} !important; stroke: {{VALUE}} !important; filter: none !important;',
                ],
            ]
        );

        $this->add_control(
            'nav_hover_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-nav:hover' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_responsive_control(
            'nav_btn_size',
            [
                'label'     => __('اندازه دکمه ناوبری', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 24,
                        'max' => 60,
                    ],
                ],
                'default'   => [
                    'size' => 40,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ct-nav' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Helper to render product slides
     */
    public static function render_product_slides($category_id = '', $count = 8, $orderby = 'date', $see_all_link = '', $icon_svg = '') {
        if (!function_exists('wc_get_products')) {
            return '<div class="swiper-slide"><div class="dakhl-ct-empty">ووکامرس فعال نیست.</div></div>';
        }

        $args = [
            'status' => 'publish',
            'limit'  => absint($count) > 0 ? absint($count) : 8,
        ];

        // Ordering
        switch ($orderby) {
            case 'popularity':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = 'total_sales';
                $args['order'] = 'DESC';
                break;
            case 'rating':
                $args['orderby'] = 'meta_value_num';
                $args['meta_key'] = '_wc_average_rating';
                $args['order'] = 'DESC';
                break;
            case 'on_sale':
                $args['include'] = wc_get_product_ids_on_sale();
                $args['orderby'] = 'date';
                $args['order'] = 'DESC';
                break;
            case 'rand':
                $args['orderby'] = 'rand';
                break;
            case 'date':
            default:
                $args['orderby'] = 'date';
                $args['order'] = 'DESC';
                break;
        }

        if (!empty($category_id)) {
            $cat = get_term($category_id, 'product_cat');
            if ($cat && !is_wp_error($cat)) {
                $args['category'] = [$cat->slug];
                if (empty($see_all_link)) {
                    $see_all_link = get_term_link($cat);
                }
            }
        }

        if (empty($see_all_link)) {
            $see_all_link = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : '#';
        }

        $products = wc_get_products($args);
        $output = '';

        if (empty($products)) {
            return '<div class="swiper-slide" style="width:100%; text-align:center; padding:40px 20px;"><div class="dakhl-ct-empty" style="color:#a1a1aa; font-size:14px; font-weight:600;">🌸 هنوز محصولی در این دسته اضافه نشده است.</div></div>';
        }

        foreach ($products as $product) {
            if (!$product) continue;

            $product_id = $product->get_id();
            $permalink  = $product->get_permalink();
            $title      = $product->get_name();
            $image_html = $product->get_image('medium');

            // Brand
            $brand_name = '';
            $brands = wc_get_product_terms($product_id, 'product_brand', ['fields' => 'names']);
            if (is_wp_error($brands) || empty($brands)) {
                $brands = wc_get_product_terms($product_id, 'pwb-brand', ['fields' => 'names']);
            }
            if (!is_wp_error($brands) && !empty($brands)) {
                $brand_name = implode('، ', $brands);
            } else {
                $terms = get_the_terms($product_id, 'product_cat');
                if ($terms && !is_wp_error($terms)) {
                    $brand_name = $terms[0]->name;
                }
            }

            // Stock & Discount calculation with Persian numbers
            $is_in_stock = $product->is_in_stock();
            $is_on_sale  = $product->is_on_sale();
            $reg = 0;
            $sale = 0;
            $pct = 0;

            if ($product->is_type('variable')) {
                $sale = (float) $product->get_variation_price('min', true);
                $reg  = (float) $product->get_variation_regular_price('min', true);
            } else {
                $sale = (float) $product->get_sale_price();
                $reg  = (float) $product->get_regular_price();
                if ($reg <= 0) {
                    $reg = (float) $product->get_price();
                }
            }

            if ($is_in_stock && $is_on_sale && $reg > 0 && $sale > 0 && $reg > $sale) {
                $pct = round((($reg - $sale) / $reg) * 100);
            }

            $toman_badge = class_exists('\Dakhl\Core\DakhlCurrency') 
                ? \Dakhl\Core\DakhlCurrency::get_toman_svg('#0f172a', 'dakhl-ct-toman-badge') 
                : (function_exists('dakhl_toman_svg') ? dakhl_toman_svg('#0f172a', 'dakhl-ct-toman-badge') : '<span class="dakhl-toman-custom">تومان</span>');

            $output .= '<div class="swiper-slide">';
            $output .= '<a href="' . esc_url($permalink) . '" class="dakhl-ct-card' . (!$is_in_stock ? ' is-out-of-stock' : '') . '">';
            
            // 1. Floating Podium Image Window
            $output .= '<div class="dakhl-ct-podium">';
            $output .= '<div class="dakhl-ct-podium-bg"></div>';

            if (!$is_in_stock) {
                $output .= '<span class="dakhl-out-of-stock-tag">ناموجود</span>';
            } elseif ($is_on_sale && $pct > 0) {
                $output .= '<div class="dakhl-ct-badge-origami">';
                $output .= '<span class="dakhl-ct-badge-val">' . self::to_persian_num($pct) . '٪</span>';
                $output .= '</div>';
            }

            $output .= '<div class="dakhl-ct-quick-action">';
            $output .= '<span role="button" tabindex="0" class="dakhl-ct-action-btn dakhl-ct-quick-view-btn" data-product-id="' . esc_attr($product_id) . '" title="' . esc_attr__('مشاهده سریع', 'dakhl') . '" aria-label="' . esc_attr__('مشاهده سریع', 'dakhl') . '">';
            $output .= '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
            $output .= '</span>';
            $output .= '</div>';

            $output .= '<div class="dakhl-ct-img-frame">' . $image_html . '</div>';
            $output .= '</div>'; // .dakhl-ct-podium

            // 2. Information Area
            $output .= '<div class="dakhl-ct-info">';
            if (!empty($brand_name)) {
                $output .= '<div class="dakhl-ct-brand-row">';
                $output .= '<span class="dakhl-ct-brand-pill">' . esc_html($brand_name) . '</span>';
                $output .= '</div>';
            }
            $output .= '<h4 class="dakhl-ct-prod-title" title="' . esc_attr($title) . '">' . esc_html($title) . '</h4>';

            // 3. Novel Price Capsule with SVG Toman Badge
            $output .= '<div class="dakhl-ct-price-capsule' . (!$is_in_stock ? ' is-out-of-stock' : '') . '">';
            if (!$is_in_stock) {
                $output .= '<div class="dakhl-out-of-stock-price-lbl">ناموجود</div>';
            } else {
                $output .= '<div class="dakhl-ct-price-meta">';
                if ($is_on_sale && $pct > 0) {
                    $output .= '<del class="dakhl-ct-price-orig">' . self::to_persian_num(number_format($reg)) . '</del>';
                } else {
                    $output .= '<span class="dakhl-ct-price-orig-space"></span>';
                }
                $output .= '</div>'; // .dakhl-ct-price-meta

                $final_price = ($sale > 0) ? $sale : $reg;
                $output .= '<div class="dakhl-ct-price-final-row">';
                $output .= '<span class="dakhl-ct-price-num">' . self::to_persian_num(number_format($final_price)) . '</span>';
                $output .= '<span class="dakhl-ct-toman-icon">' . $toman_badge . '</span>';
                $output .= '</div>'; // .dakhl-ct-price-final-row
            }
            $output .= '</div>'; // .dakhl-ct-price-capsule

            $output .= '</div>'; // .dakhl-ct-info
            $output .= '</a>';
            $output .= '</div>'; // .swiper-slide
        }

        // Last Slide: 3-Card Fanned "See More" Card (مشاهده بیشتر)
        $preview_images = [];
        if (!empty($products)) {
            foreach ($products as $p) {
                if (!$p) continue;
                $img_id = $p->get_image_id();
                if ($img_id) {
                    $img_src = wp_get_attachment_image_url($img_id, 'woocommerce_thumbnail');
                    if ($img_src && !in_array($img_src, $preview_images)) {
                        $preview_images[] = $img_src;
                    }
                }
                if (count($preview_images) >= 3) {
                    break;
                }
            }
        }

        $placeholder_img = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src('woocommerce_thumbnail') : '';
        if (empty($preview_images)) {
            $preview_images = [$placeholder_img, $placeholder_img, $placeholder_img];
        } else {
            while (count($preview_images) < 3) {
                $preview_images[] = $preview_images[0];
            }
        }

        $output .= '<div class="swiper-slide dakhl-ct-more-slide">';
        $output .= '<a href="' . esc_url($see_all_link) . '" class="dakhl-ct-more-card">';
        $output .= '<div class="dakhl-ct-more-inner">';

        $output .= '<div class="dakhl-ct-deck-stage">';
        $output .= '<div class="dakhl-ct-deck">';
        $output .= '<div class="dakhl-ct-deck-item is-card-1"><img src="' . esc_url($preview_images[0]) . '" alt="" loading="lazy" /></div>';
        $output .= '<div class="dakhl-ct-deck-item is-card-2"><img src="' . esc_url($preview_images[1]) . '" alt="" loading="lazy" /></div>';
        $output .= '<div class="dakhl-ct-deck-item is-card-3"><img src="' . esc_url($preview_images[2]) . '" alt="" loading="lazy" /></div>';
        $output .= '</div>'; // .dakhl-ct-deck
        $output .= '</div>'; // .dakhl-ct-deck-stage

        $output .= '<div class="dakhl-ct-more-badge">';
        $output .= '<span class="dakhl-ct-more-title">' . esc_html__('مشاهده بیشتر', 'dakhl') . '</span>';
        $output .= '<span class="dakhl-ct-more-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></span>';
        $output .= '</div>'; // .dakhl-ct-more-badge

        $output .= '</div>'; // .dakhl-ct-more-inner
        $output .= '</a>';
        $output .= '</div>';

        return $output;
    }

    /**
     * AJAX Endpoint to return product slides HTML for tabs
     */
    public static function ajax_get_tab_products() {
        $category_id  = isset($_POST['category_id']) ? sanitize_text_field($_POST['category_id']) : '';
        $count        = isset($_POST['count']) ? intval($_POST['count']) : 8;
        $orderby      = isset($_POST['orderby']) ? sanitize_text_field($_POST['orderby']) : 'date';
        $see_all_link = isset($_POST['see_all_link']) ? esc_url_raw($_POST['see_all_link']) : '';
        $icon_name    = isset($_POST['icon_name']) ? sanitize_file_name($_POST['icon_name']) : '';

        $icon_svg = '';
        if (!empty($icon_name)) {
            $icon_path = get_template_directory() . '/assets/icons/' . $icon_name . '.svg';
            if (file_exists($icon_path)) {
                $icon_svg = file_get_contents($icon_path);
            }
        }

        $html = self::render_product_slides($category_id, $count, $orderby, $see_all_link, $icon_svg);

        wp_send_json_success(['html' => $html]);
    }

    /**
     * AJAX Endpoint to return Fast Product Quick View Modal HTML
     */
    public static function ajax_get_quick_view() {
        $product_id = isset($_POST['product_id']) ? absint($_POST['product_id']) : 0;
        if (!$product_id) {
            wp_send_json_error(['message' => __('شناسه محصول نامعتبر است.', 'dakhl')]);
        }

        $product = wc_get_product($product_id);
        if (!$product || !$product->is_visible()) {
            wp_send_json_error(['message' => __('محصول یافت نشد.', 'dakhl')]);
        }

        $title       = $product->get_name();
        $permalink   = $product->get_permalink();
        $is_in_stock = $product->is_in_stock();
        $is_variable = $product->is_type('variable');
        $is_on_sale  = $product->is_on_sale();
        $short_desc  = $product->get_short_description();
        $is_call_for_price = class_exists('\\Dakhl\\Core\\WooCommerceCustomizations') && \Dakhl\Core\WooCommerceCustomizations::is_call_for_price($product);
        $cfp_data          = $is_call_for_price ? \Dakhl\Core\WooCommerceCustomizations::get_call_for_price_data($product) : [];
        $cfp_phone         = !empty($cfp_data['phone']) ? $cfp_data['phone'] : '';
        $cfp_btn_text      = !empty($cfp_data['button_text']) ? $cfp_data['button_text'] : __('تماس برای استعلام قیمت', 'dakhl');
        $cfp_price_text    = !empty($cfp_data['price_text']) ? $cfp_data['price_text'] : __('تماس بگیرید', 'dakhl');
        $image_id    = $product->get_image_id();
        $image_url   = $image_id ? wp_get_attachment_image_url($image_id, 'medium_large') : wc_placeholder_img_src();

        $gallery_image_ids = $product->get_gallery_image_ids();
        $all_images = [];

        if ($image_id) {
            $img_src = wp_get_attachment_image_url($image_id, 'large') ?: wp_get_attachment_image_url($image_id, 'medium_large');
            if ($img_src) {
                $all_images[] = [
                    'id'  => $image_id,
                    'src' => $img_src,
                ];
            }
        }

        if (!empty($gallery_image_ids) && is_array($gallery_image_ids)) {
            foreach ($gallery_image_ids as $gid) {
                if ($gid == $image_id) continue;
                $g_src = wp_get_attachment_image_url($gid, 'large') ?: wp_get_attachment_image_url($gid, 'medium_large');
                if ($g_src) {
                    $all_images[] = [
                        'id'  => $gid,
                        'src' => $g_src,
                    ];
                }
            }
        }

        if (empty($all_images)) {
            $all_images[] = [
                'id'  => 0,
                'src' => $image_url,
            ];
        }

        $brand_name = '';
        $brand_terms = get_the_terms($product_id, 'pwb-brand');
        if (!empty($brand_terms) && !is_wp_error($brand_terms)) {
            $brand_name = $brand_terms[0]->name;
        } else {
            $brand_terms = get_the_terms($product_id, 'product_brand');
            if (!empty($brand_terms) && !is_wp_error($brand_terms)) {
                $brand_name = $brand_terms[0]->name;
            }
        }

        // Price resolution
        $reg   = 0;
        $sale  = 0;
        $price = 0;
        $pct   = 0;

        $variations_json = [];
        $initial_variation_id = 0;
        $variation_attributes = [];

        if ($is_variable) {
            $variation_attributes = $product->get_variation_attributes();
            $available_variations = $product->get_available_variations();

            foreach ($available_variations as $var) {
                $var_id = $var['variation_id'];
                $var_display_price = $var['display_price'];
                $var_regular_price = $var['display_regular_price'];
                $var_is_on_sale    = ($var_regular_price > $var_display_price);
                $var_discount_pct  = ($var_is_on_sale && $var_regular_price > 0)
                    ? round((($var_regular_price - $var_display_price) / $var_regular_price) * 100)
                    : 0;

                $variations_json[] = [
                    'variation_id'             => $var_id,
                    'attributes'               => $var['attributes'],
                    'price'                    => $var_display_price,
                    'price_formatted'          => self::to_persian_num(number_format($var_display_price)),
                    'regular_price'            => $var_regular_price,
                    'regular_price_formatted'  => self::to_persian_num(number_format($var_regular_price)),
                    'is_on_sale'               => $var_is_on_sale,
                    'discount_pct'             => $var_discount_pct,
                    'is_in_stock'              => !empty($var['is_in_stock']),
                    'image_src'                => (!empty($var['image']['src'])) ? $var['image']['src'] : $image_url,
                ];

                if (!$initial_variation_id && !empty($var['is_in_stock'])) {
                    $initial_variation_id = $var_id;
                }
            }

            if (!$initial_variation_id && !empty($variations_json)) {
                $initial_variation_id = $variations_json[0]['variation_id'];
            }

            // Set initial display price & regular price based on initial variation
            if (!empty($variations_json)) {
                $found_init = null;
                foreach ($variations_json as $vj) {
                    if ($vj['variation_id'] === $initial_variation_id) {
                        $found_init = $vj;
                        break;
                    }
                }
                if ($found_init) {
                    $price = $found_init['price'];
                    $reg   = $found_init['regular_price'];
                    $pct   = $found_init['discount_pct'];
                }
            }
        } else {
            $reg   = floatval($product->get_regular_price());
            $sale  = floatval($product->get_sale_price());
            $price = floatval($product->get_price());
            if ($is_on_sale && $reg > 0 && $price > 0 && $reg > $price) {
                $pct = round((($reg - $price) / $reg) * 100);
            }
        }

        $toman_badge = class_exists('\Dakhl\Core\DakhlCurrency') 
            ? \Dakhl\Core\DakhlCurrency::get_toman_svg('#0f172a', 'dakhl-qv-toman-badge') 
            : '<span class="dakhl-toman-custom dakhl-qv-toman-badge">تومان</span>';

        ob_start();
        ?>
        <div class="dakhl-qv-content" dir="rtl">
            <div class="dakhl-qv-gallery">
                <div class="dakhl-qv-image-box">
                    <?php if ($is_in_stock && $pct > 0): ?>
                        <div class="dakhl-qv-sale-badge">
                            <span><?php echo self::to_persian_num($pct); ?>٪ تخفیف</span>
                        </div>
                    <?php endif; ?>
                    <div class="swiper dakhl-qv-swiper" dir="rtl">
                        <div class="swiper-wrapper">
                            <?php foreach ($all_images as $img): ?>
                                <div class="swiper-slide dakhl-qv-slide" data-src="<?php echo esc_url($img['src']); ?>">
                                    <img src="<?php echo esc_url($img['src']); ?>" alt="<?php echo esc_attr($title); ?>" class="dakhl-qv-main-img" />
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <?php if (count($all_images) > 1): ?>
                            <div class="dakhl-qv-swiper-button-prev" aria-label="<?php esc_attr_e('قبلی', 'dakhl'); ?>" role="button" tabindex="0">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg>
                            </div>
                            <div class="dakhl-qv-swiper-button-next" aria-label="<?php esc_attr_e('بعدی', 'dakhl'); ?>" role="button" tabindex="0">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                            </div>
                            <div class="dakhl-qv-swiper-pagination"></div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="dakhl-qv-details">
                <?php if (!empty($brand_name)): ?>
                    <div class="dakhl-qv-brand"><?php echo esc_html($brand_name); ?></div>
                <?php endif; ?>

                <h3 class="dakhl-qv-title">
                    <a href="<?php echo esc_url($permalink); ?>"><?php echo esc_html($title); ?></a>
                </h3>

                <div class="dakhl-qv-stock-row">
                    <?php if ($is_call_for_price): ?>
                        <span class="dakhl-qv-stock in-stock" style="color:#059669;"><i class="dakhl-qv-stock-dot" style="background:#10b981;"></i> <?php _e('استعلام تلفنی موجودی و قیمت', 'dakhl'); ?></span>
                    <?php elseif ($is_in_stock): ?>
                        <span class="dakhl-qv-stock in-stock"><i class="dakhl-qv-stock-dot"></i> <?php _e('موجود در انبار', 'dakhl'); ?></span>
                    <?php else: ?>
                        <span class="dakhl-qv-stock out-stock"><i class="dakhl-qv-stock-dot"></i> <?php _e('ناموجود', 'dakhl'); ?></span>
                    <?php endif; ?>
                </div>

                <div class="dakhl-qv-price-section">
                    <?php if ($is_call_for_price): ?>
                        <div class="dakhl-card-call-price-lbl" style="font-size:15px;"><?php echo esc_html($cfp_price_text); ?></div>
                    <?php elseif (!$is_in_stock): ?>
                        <div class="dakhl-out-of-stock-price-lbl">ناموجود</div>
                    <?php else: ?>
                        <div class="dakhl-qv-orig-price" <?php if ($pct <= 0 || $reg <= 0) echo 'style="display:none;"'; ?>>
                            <del><?php echo self::to_persian_num(number_format($reg)); ?></del>
                        </div>
                        <div class="dakhl-qv-final-price">
                            <span class="dakhl-qv-price-amount"><?php echo self::to_persian_num(number_format($price)); ?></span>
                            <span class="dakhl-qv-toman-wrap"><?php echo $toman_badge; ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($short_desc)): ?>
                    <div class="dakhl-qv-desc">
                        <?php echo wpautop(wp_strip_all_tags($short_desc)); ?>
                    </div>
                <?php endif; ?>

                <?php if ($is_variable && !empty($variation_attributes)): ?>
                    <div class="dakhl-qv-variations-box" data-variations="<?php echo esc_attr(wp_json_encode($variations_json, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)); ?>">
                        <?php foreach ($variation_attributes as $attr_name => $options): 
                            $attr_label = wc_attribute_label($attr_name, $product);
                            $sanitized_attr = 'attribute_' . sanitize_title($attr_name);
                        ?>
                            <div class="dakhl-qv-attr-group" data-attribute="<?php echo esc_attr($sanitized_attr); ?>">
                                <div class="dakhl-qv-attr-header">
                                    <span class="dakhl-qv-attr-title"><?php echo esc_html($attr_label); ?>:</span>
                                    <span class="dakhl-qv-attr-selected-val"></span>
                                </div>
                                <div class="dakhl-qv-pills">
                                    <?php 
                                    $opt_idx = 0;
                                    foreach ($options as $opt_slug):
                                        if (taxonomy_exists($attr_name)) {
                                            $term = get_term_by('slug', $opt_slug, $attr_name);
                                            $opt_title = $term ? $term->name : $opt_slug;
                                        } else {
                                            $opt_title = $opt_slug;
                                        }
                                        $is_first = ($opt_idx === 0);
                                        $opt_idx++;
                                    ?>
                                        <button type="button" 
                                                class="dakhl-qv-pill <?php echo $is_first ? 'is-selected' : ''; ?>" 
                                                data-value="<?php echo esc_attr($opt_slug); ?>"
                                                data-label="<?php echo esc_attr($opt_title); ?>">
                                            <?php echo esc_html($opt_title); ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($is_call_for_price): 
                    $phone_clean = preg_replace('/[^0-9+]/', '', (string)$cfp_phone);
                    $phone_href  = !empty($phone_clean) ? 'tel:' . esc_attr($phone_clean) : 'javascript:void(0);';
                ?>
                    <div class="dakhl-qv-actions">
                        <a href="<?php echo $phone_href; ?>" class="dakhl-call-for-price-btn button alt" style="flex:1; border-radius:9999px !important;" <?php if (empty($phone_clean)) echo 'onclick="alert(\'شماره تماس جهت استعلام ثبت نشده است.\'); return false;"'; ?>>
                            <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" class="dakhl-call-btn-icon"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                            <span><?php echo esc_html($cfp_btn_text); ?></span>
                        </a>
                    </div>
                <?php elseif ($is_in_stock): ?>
                    <div class="dakhl-qv-actions">
                        <div class="dakhl-qv-qty-wrap">
                            <button type="button" class="dakhl-qv-qty-btn dakhl-qv-qty-plus" aria-label="افزایش">+</button>
                            <input type="number" class="dakhl-qv-qty-input" value="1" min="1" max="99" />
                            <button type="button" class="dakhl-qv-qty-btn dakhl-qv-qty-minus" aria-label="کاهش">−</button>
                        </div>
                        <button type="button" 
                                class="dakhl-qv-submit-cart" 
                                data-product-id="<?php echo esc_attr($product_id); ?>"
                                data-is-variable="<?php echo $is_variable ? '1' : '0'; ?>"
                                data-variation-id="<?php echo esc_attr($initial_variation_id); ?>"
                                data-is-logged-in="<?php echo is_user_logged_in() ? '1' : '0'; ?>">
                            <svg class="dakhl-qv-cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>
                            <span class="dakhl-qv-btn-text"><?php _e('افزودن به سبد خرید', 'dakhl'); ?></span>
                            <span class="dakhl-qv-btn-loader" style="display:none;"></span>
                        </button>
                    </div>
                <?php endif; ?>

                <div class="dakhl-qv-footer-link">
                    <a href="<?php echo esc_url($permalink); ?>" class="dakhl-qv-more-link">
                        <span><?php _e('مشاهده صفحه کامل محصول', 'dakhl'); ?></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                    </a>
                </div>
            </div>
        </div>
        <?php
        $html = ob_get_clean();
        wp_send_json_success(['html' => $html]);
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if (empty($settings['tabs'])) {
            return;
        }

        $id = 'dakhl-cat-tabs-' . $this->get_id();
        $tabs = $settings['tabs'];
        $first_tab = $tabs[0];
        $tab_style = !empty($settings['tab_style_type']) ? $settings['tab_style_type'] : 'underline';

        // Icon SVG Resolution
        $icon_svg = '';
        if (!empty($settings['nav_icon_name'])) {
            $icon_name = sanitize_file_name($settings['nav_icon_name']);
            $icon_path = get_template_directory() . '/assets/icons/' . $icon_name . '.svg';
            if (file_exists($icon_path)) {
                $icon_svg = file_get_contents($icon_path);
            }
        }
        if (empty($icon_svg)) {
            $default_path = get_template_directory() . '/assets/icons/arrow-left.svg';
            if (file_exists($default_path)) {
                $icon_svg = file_get_contents($default_path);
            } else {
                $icon_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>';
            }
        }

        $space_between = isset($settings['space_between']['size']) ? intval($settings['space_between']['size']) : 14;
        $slides_desktop = !empty($settings['slides_to_show']['size']) ? floatval($settings['slides_to_show']['size']) : 4.2;
        $slides_tablet = !empty($settings['slides_to_show_tablet']['size']) ? floatval($settings['slides_to_show_tablet']['size']) : 2.5;
        $slides_mobile = !empty($settings['slides_to_show_mobile']['size']) ? floatval($settings['slides_to_show_mobile']['size']) : 1.4;

        $sk_gap_desktop = round($space_between * max(0, $slides_desktop - 1), 2);
        $sk_gap_tablet  = round($space_between * max(0, $slides_tablet - 1), 2);
        $sk_gap_mobile  = round($space_between * max(0, $slides_mobile - 1), 2);

        $show_nav     = isset($settings['show_navigation']) && $settings['show_navigation'] === 'yes';
        $is_free_mode = (!isset($settings['free_mode']) || $settings['free_mode'] === 'yes');

        $swiper_settings = [
            'slidesPerView'            => $slides_mobile,
            'spaceBetween'             => $space_between,
            'speed'                    => 450,
            'observer'                 => true,
            'observeParents'           => true,
            'watchOverflow'            => true,
            'grabCursor'               => true,
            'simulateTouch'            => true,
            'allowTouchMove'           => true,
            'preventClicks'            => true,
            'preventClicksPropagation' => true,
            'touchRatio'               => 1,
            'resistance'               => true,
            'resistanceRatio'          => 0.85,
            'breakpoints'              => [
                640 => [
                    'slidesPerView' => $slides_tablet,
                    'spaceBetween'  => $space_between,
                ],
                1024 => [
                    'slidesPerView' => $slides_desktop,
                    'spaceBetween'  => $space_between,
                ],
            ],
        ];

        if ($is_free_mode) {
            $swiper_settings['freeMode'] = [
                'enabled'               => true,
                'sticky'                => false,
                'momentum'              => true,
                'momentumBounce'        => true,
                'momentumRatio'         => 1,
                'momentumBounceRatio'   => 1,
                'momentumVelocityRatio' => 1,
            ];
            $swiper_settings['freeModeMomentum']       = true;
            $swiper_settings['freeModeMomentumBounce'] = true;
            $swiper_settings['freeModeSticky']         = false;
            $swiper_settings['mousewheel'] = [
                'forceToAxis'    => true,
                'releaseOnEdges' => true,
                'sensitivity'    => 1,
            ];
        }

        if ($show_nav) {
            $swiper_settings['navigation'] = [
                'nextEl' => '#' . $id . ' .dakhl-ct-next',
                'prevEl' => '#' . $id . ' .dakhl-ct-prev',
            ];
        }

        if ($settings['autoplay'] === 'yes') {
            $swiper_settings['autoplay'] = [
                'delay' => absint($settings['autoplay_speed']),
                'disableOnInteraction' => false,
                'pauseOnMouseEnter' => true,
            ];
        }

        // Render first tab products initially
        $first_category_id = isset($first_tab['category_id']) ? $first_tab['category_id'] : '';
        $first_count = isset($first_tab['products_count']) ? $first_tab['products_count'] : 8;
        $first_orderby = isset($first_tab['orderby']) ? $first_tab['orderby'] : 'date';
        $first_link = isset($first_tab['custom_link']) ? $first_tab['custom_link'] : '';
        $initial_slides_html = self::render_product_slides($first_category_id, $first_count, $first_orderby, $first_link, $icon_svg);

        $is_edge_to_edge = !empty($settings['edge_to_edge']) && $settings['edge_to_edge'] === 'yes';
        $bleed_mobile = 15;
        if (!empty($settings['edge_margin_bleed']['size'])) {
            $bleed_mobile = intval($settings['edge_margin_bleed']['size']);
        }
        if (!empty($settings['edge_margin_bleed_mobile']['size'])) {
            $bleed_mobile = intval($settings['edge_margin_bleed_mobile']['size']);
        }
        if ($bleed_mobile <= 0) {
            $bleed_mobile = 15;
        }

        $wrapper_classes = ['dakhl-cat-tabs-wrapper', 'style-' . $tab_style];
        if ($is_edge_to_edge) {
            $wrapper_classes[] = 'is-edge-to-edge';
        }

        ?>
        <style>
            .dakhl-cat-tabs-wrapper {
                position: relative;
                width: 100%;
                margin: 28px 0;
                box-sizing: border-box;
                direction: rtl;
            }
            .dakhl-ct-header {
                display: flex;
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 22px;
                gap: 16px;
                flex-wrap: wrap;
            }
            .dakhl-ct-title-col {
                display: flex;
                flex-direction: column;
                gap: 3px;
                flex-shrink: 0;
            }
            .dakhl-ct-kicker {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                font-size: 11px;
                font-weight: 800;
                color: var(--dakhl-primary, #0284c7);
                letter-spacing: 0.2px;
            }
            .dakhl-ct-sparkle {
                display: inline-block;
                width: 7px !important;
                height: 7px !important;
                border-radius: 50% !important;
                background-color: var(--dakhl-primary, #0284c7);
                box-shadow: 0 0 10px var(--dakhl-primary, rgba(2, 132, 199, 0.7));
                flex-shrink: 0;
            }
            .dakhl-ct-title {
                font-size: 21px;
                font-weight: 900;
                color: #0f172a;
                margin: 0;
                letter-spacing: -0.4px;
                line-height: 1.25;
            }

            /* --- FLOATING TAB DOCK --- */
            .dakhl-ct-tabs-nav-wrap {
                position: relative;
                max-width: 100%;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                display: flex;
                align-items: center;
                scrollbar-width: none;
            }
            .dakhl-ct-tabs-nav-wrap::-webkit-scrollbar {
                display: none;
            }
            .dakhl-ct-dock {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                padding: 4px;
                background: #f1f5f9;
                border-radius: 9999px;
                border: 1px solid rgba(226, 232, 240, 0.9);
                white-space: nowrap;
            }
            .dakhl-ct-tab-btn {
                background: none;
                border: none;
                padding: 7px 18px;
                border-radius: 9999px;
                font-size: 13.5px;
                font-weight: 600;
                color: #64748b;
                cursor: pointer;
                transition: all 0.24s cubic-bezier(0.2, 0.8, 0.2, 1);
                position: relative;
                outline: none;
                font-family: inherit;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                user-select: none;
                -webkit-tap-highlight-color: transparent;
            }
            .dakhl-ct-tab-btn:hover {
                color: #0f172a;
            }
            .dakhl-ct-tab-btn.is-active {
                background: #ffffff !important;
                color: #0f172a !important;
                font-weight: 800;
                box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
            }

            /* Carousel Area */
            .dakhl-ct-carousel-area {
                position: relative;
                width: 100%;
            }
            .dakhl-ct-swiper {
                position: relative;
                width: 100%;
                overflow: hidden;
                padding: 8px 4px 18px 4px;
                touch-action: pan-y pinch-zoom;
                -webkit-overflow-scrolling: touch;
            }
            .dakhl-ct-products-wrapper {
                display: flex;
                align-items: stretch;
                will-change: transform;
            }
            .dakhl-ct-swiper .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
                transition: opacity 0.3s ease;
            }

            /* --- FLOATING PODIUM PRODUCT CARD --- */
            .dakhl-ct-card {
                background: #ffffff;
                border: 1.5px solid #edf2f7;
                border-radius: 24px;
                padding: 12px !important;
                display: flex;
                flex-direction: column;
                width: 100%;
                height: 100%;
                text-decoration: none;
                box-sizing: border-box;
                overflow: hidden;
                position: relative;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03);
                transition: transform 0.32s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.32s cubic-bezier(0.2, 0.8, 0.2, 1), border-color 0.32s ease;
            }
            .dakhl-ct-card:hover {
                transform: translateY(-6px);
                border-color: rgba(225, 29, 72, 0.25);
                box-shadow: 0 16px 36px -6px rgba(15, 23, 42, 0.09), 0 0 0 1px rgba(225, 29, 72, 0.08);
            }

            /* 1. Inner Podium Image Spotlight */
            .dakhl-ct-podium {
                position: relative;
                width: 100%;
                aspect-ratio: 1 / 1;
                border-radius: 18px;
                background: #f8fafc;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-bottom: 12px;
            }
            .dakhl-ct-podium-bg {
                position: absolute;
                inset: 0;
                background: radial-gradient(circle at 50% 120%, rgba(226, 232, 240, 0.6) 0%, transparent 70%);
                pointer-events: none;
            }
            .dakhl-ct-img-frame {
                width: 100%;
                height: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .dakhl-ct-img-frame img {
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                display: block !important;
                transition: transform 0.5s cubic-bezier(0.2, 0.8, 0.2, 1);
            }
            .dakhl-ct-card:hover .dakhl-ct-img-frame img {
                transform: scale(1.07);
            }

            /* Designer Origami Ribbon Discount Badge */
            .dakhl-ct-badge-origami {
                position: absolute;
                top: 10px;
                right: 10px;
                z-index: 3;
                background: #ef4056;
                color: #ffffff;
                padding: 4px 9px;
                border-radius: 9px;
                font-size: 11.5px;
                font-weight: 900;
                letter-spacing: -0.3px;
                box-shadow: 0 4px 12px rgba(239, 64, 86, 0.35);
                direction: rtl;
                line-height: 1.1;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }

            /* Floating Quick Action Button on Hover */
            .dakhl-ct-quick-action {
                position: absolute;
                bottom: 12px;
                left: 50%;
                transform: translateX(-50%) translateY(12px);
                opacity: 0;
                transition: all 0.28s cubic-bezier(0.2, 0.8, 0.2, 1);
                z-index: 10;
                pointer-events: none;
            }
            .dakhl-ct-card:hover .dakhl-ct-quick-action {
                transform: translateX(-50%) translateY(0);
                opacity: 1;
                pointer-events: auto !important;
            }
            .dakhl-ct-action-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 38px;
                height: 38px;
                border-radius: 50%;
                background: #ffffff !important;
                border: none !important;
                border-width: 0 !important;
                outline: none !important;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.14) !important;
                color: #0f172a !important;
                cursor: pointer !important;
                pointer-events: auto !important;
                padding: 0 !important;
                margin: 0 !important;
                line-height: 1;
                transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
            }
            .dakhl-ct-action-btn:hover {
                background: #0f172a !important;
                color: #ffffff !important;
                transform: scale(1.1);
                box-shadow: 0 6px 20px rgba(15, 23, 42, 0.25) !important;
            }
            .dakhl-ct-action-btn svg {
                width: 19px;
                height: 19px;
                display: block;
                stroke: currentColor !important;
                fill: none !important;
            }

            /* 2. Card Info Area */
            .dakhl-ct-info {
                display: flex;
                flex-direction: column;
                flex: 1;
                padding: 2px 4px 4px 4px;
                box-sizing: border-box;
                text-align: right;
            }
            .dakhl-ct-brand-row {
                display: flex;
                align-items: center;
                justify-content: flex-start;
                margin-bottom: 6px;
            }
            .dakhl-ct-brand-pill {
                font-size: 11px;
                font-weight: 700;
                color: #64748b;
                background: #f1f5f9;
                padding: 2px 9px;
                border-radius: 6px;
                display: inline-block;
                max-width: 100%;
                overflow: hidden;
                text-overflow: ellipsis;
                white-space: nowrap;
            }
            .dakhl-ct-prod-title {
                font-size: 13.5px;
                font-weight: 600;
                color: #1e293b;
                line-height: 22px;
                height: 44px;
                margin: 0 0 10px 0;
                padding: 0;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                direction: rtl;
                word-break: break-word;
            }

            /* 3. Novel Price Capsule with Official SVG Toman Badge */
            .dakhl-ct-price-capsule {
                margin-top: auto;
                display: flex;
                flex-direction: column;
                gap: 4px;
                padding-top: 8px;
                border-top: 1px dashed rgba(226, 232, 240, 0.8);
            }
            .dakhl-ct-price-meta {
                min-height: 16px;
                display: flex;
                justify-content: flex-end !important;
                align-items: center;
                direction: rtl !important;
                text-align: left !important;
            }
            .dakhl-ct-price-orig {
                font-size: 12px;
                color: #94a3b8;
                text-decoration: line-through;
                font-weight: 500;
                margin: 0;
                text-align: left !important;
            }
            .dakhl-ct-price-orig-space {
                display: inline-block;
                height: 16px;
            }
            .dakhl-ct-price-final-row {
                display: flex;
                align-items: center;
                justify-content: flex-end !important;
                gap: 5px;
                direction: rtl !important;
                text-align: left !important;
            }
            .dakhl-ct-price-num {
                font-size: 18px;
                font-weight: 900;
                color: #0f172a;
                letter-spacing: -0.4px;
                line-height: 1;
            }

            /* Official SVG Toman Badge Styling */
            .dakhl-ct-toman-icon {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                line-height: 1;
            }
            .dakhl-ct-toman-icon .dakhl-toman-svg-badge,
            .dakhl-ct-toman-icon .dakhl-toman-custom {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                line-height: 1 !important;
                position: static !important;
                padding: 0 !important;
            }
            .dakhl-ct-toman-icon svg.dakhl-toman-svg,
            .dakhl-ct-toman-icon .dakhl-toman-svg,
            .dakhl-ct-toman-badge,
            .dakhl-ct-toman-badge svg,
            .dakhl-qv-toman-badge,
            .dakhl-qv-toman-badge svg {
                width: 21px !important;
                height: 19.5px !important;
                display: block !important;
                color: #0f172a !important;
                fill: #0f172a !important;
            }
            .dakhl-ct-toman-badge path,
            .dakhl-qv-toman-badge path,
            .dakhl-toman-svg path {
                fill: #0f172a !important;
            }
            .dakhl-ct-card:hover .dakhl-ct-toman-icon svg.dakhl-toman-svg {
                color: #0f172a !important;
                fill: #0f172a !important;
            }

            /* --- 3 SCATTERED CARDS "SEE MORE" SLIDE (مشاهده بیشتر) --- */
            .dakhl-ct-more-slide {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                background: transparent !important;
            }
            .dakhl-ct-more-card {
                background: transparent !important;
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                height: 100% !important;
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                text-decoration: none !important;
                box-sizing: border-box !important;
                cursor: pointer !important;
                position: relative !important;
                overflow: visible !important;
                transition: transform 0.3s ease !important;
            }
            .dakhl-ct-more-card:hover {
                transform: none !important;
                box-shadow: none !important;
                border: none !important;
            }
            .dakhl-ct-more-inner {
                width: 100%;
                height: 100%;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 22px;
                position: relative;
                box-sizing: border-box;
            }
            .dakhl-ct-deck-stage {
                position: relative;
                width: 140px;
                height: 120px;
                display: flex;
                align-items: center;
                justify-content: center;
                perspective: 1000px;
            }
            .dakhl-ct-deck {
                position: relative;
                width: 84px;
                height: 84px;
                transform-style: preserve-3d;
            }
            .dakhl-ct-deck-item {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                border-radius: 14px;
                background: #ffffff;
                border: 2.5px solid #ffffff;
                box-shadow: 0 10px 22px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(15, 23, 42, 0.06);
                overflow: hidden;
                box-sizing: border-box;
                opacity: 0;
                transform: translate3d(0, 45px, 0) scale(0.5);
                transition: transform 0.4s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.4s ease;
                will-change: transform, opacity;
            }
            .dakhl-ct-deck-item img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                border-radius: 11px;
                pointer-events: none;
                user-select: none;
                -webkit-user-drag: none;
            }
            .dakhl-ct-deck-item.is-card-1 {
                z-index: 1;
            }
            .dakhl-ct-deck-item.is-card-2 {
                z-index: 2;
            }
            .dakhl-ct-deck-item.is-card-3 {
                z-index: 3;
                box-shadow: 0 18px 36px rgba(15, 23, 42, 0.2), 0 6px 14px rgba(15, 23, 42, 0.1);
            }

            /* Asymmetric scatter animation like dropped photo cards */
            .dakhl-ct-more-card.is-fanned .dakhl-ct-deck-item.is-card-1 {
                animation: dakhlCardScatter1 0.5s cubic-bezier(0.25, 1, 0.5, 1) 0s forwards;
            }
            .dakhl-ct-more-card.is-fanned .dakhl-ct-deck-item.is-card-2 {
                animation: dakhlCardScatter2 0.5s cubic-bezier(0.25, 1, 0.5, 1) 0.06s forwards;
            }
            .dakhl-ct-more-card.is-fanned .dakhl-ct-deck-item.is-card-3 {
                animation: dakhlCardScatter3 0.55s cubic-bezier(0.22, 1, 0.36, 1) 0.12s forwards;
            }

            @keyframes dakhlCardScatter1 {
                0% {
                    opacity: 0;
                    transform: translate3d(0, 45px, 0) rotate(10deg) scale(0.45);
                }
                55% {
                    opacity: 1;
                    transform: translate3d(-30px, 7px, 0) rotate(-28deg) scale(0.98);
                }
                80% {
                    transform: translate3d(-22px, 11px, 0) rotate(-20deg) scale(0.93);
                }
                100% {
                    opacity: 1;
                    transform: translate3d(-24px, 10px, 0) rotate(-22deg) scale(0.94);
                }
            }

            @keyframes dakhlCardScatter2 {
                0% {
                    opacity: 0;
                    transform: translate3d(0, 45px, 0) rotate(-10deg) scale(0.45);
                }
                55% {
                    opacity: 1;
                    transform: translate3d(30px, -16px, 0) rotate(20deg) scale(1.0);
                }
                80% {
                    transform: translate3d(22px, -10px, 0) rotate(13deg) scale(0.95);
                }
                100% {
                    opacity: 1;
                    transform: translate3d(24px, -12px, 0) rotate(15deg) scale(0.96);
                }
            }

            @keyframes dakhlCardScatter3 {
                0% {
                    opacity: 0;
                    transform: translate3d(0, -60px, 0) rotate(-16deg) scale(1.25);
                }
                55% {
                    opacity: 1;
                    transform: translate3d(-5px, 14px, 0) rotate(-3deg) scale(1.06);
                }
                75% {
                    transform: translate3d(-3px, 5px, 0) rotate(-8deg) scale(1.02);
                }
                100% {
                    opacity: 1;
                    transform: translate3d(-4px, 8px, 0) rotate(-6deg) scale(1.04);
                }
            }

            /* Hover states: cards react casually on hover */
            .dakhl-ct-more-card.is-fanned:hover .dakhl-ct-deck-item.is-card-1 {
                transform: translate3d(-29px, 14px, 0) rotate(-27deg) scale(0.96);
            }
            .dakhl-ct-more-card.is-fanned:hover .dakhl-ct-deck-item.is-card-2 {
                transform: translate3d(28px, -16px, 0) rotate(19deg) scale(0.98);
            }
            .dakhl-ct-more-card.is-fanned:hover .dakhl-ct-deck-item.is-card-3 {
                transform: translate3d(-4px, 0px, 0) rotate(-2deg) scale(1.10);
                box-shadow: 0 22px 42px rgba(15, 23, 42, 0.25), 0 8px 18px rgba(15, 23, 42, 0.14);
            }

            /* Centered Pill Button */
            .dakhl-ct-more-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                padding: 10px 22px;
                border-radius: 9999px;
                background: #0f172a;
                color: #ffffff;
                box-shadow: 0 4px 16px rgba(15, 23, 42, 0.18);
                opacity: 0;
                transform: translateY(14px) scale(0.92);
                transition: opacity 0.3s ease 0.15s, transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) 0.15s, background 0.3s ease, box-shadow 0.3s ease;
            }
            .dakhl-ct-more-card.is-fanned .dakhl-ct-more-badge {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            .dakhl-ct-more-title {
                font-size: 13.5px;
                font-weight: 800;
                letter-spacing: -0.2px;
                line-height: 1;
                white-space: nowrap;
            }
            .dakhl-ct-more-arrow {
                width: 16px;
                height: 16px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            }
            .dakhl-ct-more-arrow svg {
                width: 15px;
                height: 15px;
                stroke: currentColor;
                display: block;
            }
            .dakhl-ct-more-card:hover .dakhl-ct-more-badge {
                background: var(--dakhl-primary, #0284c7);
                box-shadow: 0 8px 26px rgba(2, 132, 199, 0.38);
                transform: translateY(-2px) scale(1.03);
            }
            .dakhl-ct-more-card:hover .dakhl-ct-more-arrow {
                transform: translateX(-4px);
            }

            /* --- NAV ARROWS --- */
            .dakhl-ct-nav {
                position: absolute;
                top: 48%;
                transform: translateY(-50%);
                width: 44px;
                height: 44px;
                background: rgba(255, 255, 255, 0.95);
                backdrop-filter: blur(8px);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                z-index: 10;
                box-shadow: 0 4px 16px rgba(0, 0, 0, 0.1);
                transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
                color: #1e293b;
                border: 1px solid rgba(0, 0, 0, 0.06);
            }
            .dakhl-ct-nav:hover {
                transform: translateY(-50%) scale(1.08);
                box-shadow: 0 8px 24px rgba(0, 0, 0, 0.16);
                color: var(--dakhl-primary, #0284c7);
                background: #ffffff;
            }
            .dakhl-ct-nav svg {
                width: 20px;
                height: 20px;
                display: block;
            }
            .dakhl-ct-nav:hover svg {
                filter: none !important;
                color: var(--dakhl-primary, #0284c7) !important;
                fill: var(--dakhl-primary, #0284c7) !important;
                stroke: var(--dakhl-primary, #0284c7) !important;
            }
            .dakhl-ct-prev {
                right: -18px;
            }
            .dakhl-ct-next {
                left: -18px;
            }
            .dakhl-ct-prev svg {
                transform: scaleX(-1);
            }

            /* --- TAB SWITCHING SKELETON LOADER --- */
            .dakhl-ct-skeleton {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                z-index: 15;
                background: rgba(255, 255, 255, 0.98);
                border-radius: 24px;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: opacity 0.22s ease, visibility 0.22s ease;
                display: flex;
                align-items: stretch;
                overflow: hidden;
            }
            .dakhl-ct-skeleton.is-active {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }
            .dakhl-ct-sk-track {
                display: flex;
                gap: <?php echo $space_between; ?>px;
                width: 100%;
                height: 100%;
                box-sizing: border-box;
                padding: 8px 4px 18px 4px;
                align-items: stretch;
            }
            .dakhl-ct-sk-card {
                flex: 0 0 calc((100% - <?php echo $sk_gap_desktop; ?>px) / <?php echo $slides_desktop; ?>);
                max-width: calc((100% - <?php echo $sk_gap_desktop; ?>px) / <?php echo $slides_desktop; ?>);
                background: #ffffff !important;
                border: 1.5px solid #edf2f7 !important;
                border-radius: 18px !important;
                padding: 8px !important;
                box-sizing: border-box !important;
                display: flex !important;
                flex-direction: column !important;
                height: 100% !important;
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03) !important;
            }
            @media (max-width: 1024px) {
                .dakhl-ct-sk-track {
                    gap: <?php echo $space_between; ?>px;
                }
                .dakhl-ct-sk-card {
                    flex: 0 0 calc((100% - <?php echo $sk_gap_tablet; ?>px) / <?php echo $slides_tablet; ?>);
                    max-width: calc((100% - <?php echo $sk_gap_tablet; ?>px) / <?php echo $slides_tablet; ?>);
                }
            }
            @media (max-width: 768px) {
                .dakhl-ct-skeleton {
                    border-radius: 0 !important;
                }
                .dakhl-ct-sk-track {
                    padding-top: 4px !important;
                    padding-bottom: 8px !important;
                    gap: <?php echo $space_between; ?>px !important;
                }
                .dakhl-cat-tabs-wrapper.is-edge-to-edge .dakhl-ct-sk-track {
                    padding-left: 12px !important;
                    padding-right: 12px !important;
                }
                .dakhl-ct-sk-card {
                    flex: 0 0 calc((100% - <?php echo $sk_gap_mobile; ?>px) / <?php echo $slides_mobile; ?>) !important;
                    max-width: calc((100% - <?php echo $sk_gap_mobile; ?>px) / <?php echo $slides_mobile; ?>) !important;
                    border-radius: 16px !important;
                    padding: 8px !important;
                }
                .dakhl-ct-sk-podium {
                    border-radius: 12px !important;
                    margin-bottom: 6px !important;
                    padding: 6px !important;
                }
                .dakhl-ct-sk-brand {
                    margin-bottom: 4px !important;
                }
                .dakhl-ct-sk-title {
                    margin-bottom: 3px !important;
                }
                .dakhl-ct-sk-title-short {
                    margin-bottom: 4px !important;
                }
                .dakhl-ct-sk-price-capsule {
                    margin-top: 6px !important;
                    padding-top: 5px !important;
                    gap: 2px !important;
                }
                .dakhl-ct-sk-price-val {
                    height: 13px !important;
                }
                .dakhl-ct-sk-price-badge {
                    width: 15px !important;
                    height: 14px !important;
                }
            }
            .dakhl-ct-sk-shimmer {
                background: linear-gradient(90deg, #f1f5f9 0%, #e2e8f0 50%, #f1f5f9 100%);
                background-size: 200% 100%;
                animation: dakhlSkShimmer 1.15s cubic-bezier(0.4, 0, 0.2, 1) infinite;
            }
            @keyframes dakhlSkShimmer {
                0% { background-position: -200% 0; }
                100% { background-position: 200% 0; }
            }
            .dakhl-ct-sk-podium {
                width: 100%;
                aspect-ratio: 1 / 1;
                flex-shrink: 0;
                border-radius: 14px;
                background: #f8fafc;
                margin-bottom: 6px;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 8px;
                box-sizing: border-box;
            }
            .dakhl-ct-sk-img-box {
                width: 80%;
                height: 80%;
                border-radius: 10px;
            }
            .dakhl-ct-sk-info {
                display: flex;
                flex-direction: column;
                flex: 1;
                padding: 2px 2px 2px 2px;
                box-sizing: border-box;
            }
            .dakhl-ct-sk-brand {
                width: 42px;
                height: 12px;
                border-radius: 4px;
                margin-bottom: 5px;
            }
            .dakhl-ct-sk-title {
                width: 90%;
                height: 11px;
                border-radius: 4px;
                margin-bottom: 4px;
            }
            .dakhl-ct-sk-title-short {
                width: 55%;
                height: 11px;
                border-radius: 4px;
                margin-bottom: 6px;
            }
            .dakhl-ct-sk-price-capsule {
                margin-top: auto;
                display: flex;
                flex-direction: column;
                gap: 4px;
                padding-top: 6px;
                border-top: 1px dashed rgba(226, 232, 240, 0.8);
                align-items: flex-end;
            }
            .dakhl-ct-sk-price-orig {
                width: 36px;
                height: 10px;
                border-radius: 4px;
                align-self: flex-end;
            }
            .dakhl-ct-sk-price-row {
                display: flex;
                align-items: center;
                gap: 4px;
                direction: rtl;
                justify-content: flex-end;
                width: 100%;
            }
            .dakhl-ct-sk-price-val {
                width: 58px;
                height: 15px;
                border-radius: 4px;
            }
            .dakhl-ct-sk-price-badge {
                width: 16px;
                height: 15px;
                border-radius: 4px;
            }

            /* --- TAB SWITCHING & DOMINO CASCADE ANIMATION --- */
            .dakhl-ct-products-wrapper {
                transition: opacity 0.2s cubic-bezier(0.4, 0, 0.2, 1), transform 0.2s cubic-bezier(0.4, 0, 0.2, 1);
            }
            .dakhl-ct-products-wrapper.is-leaving {
                opacity: 0 !important;
                transform: translateY(12px) scale(0.98);
                pointer-events: none;
            }
            
            @keyframes dakhlDominoCascade {
                0% {
                    opacity: 0;
                    transform: translateY(24px) scale(0.92);
                }
                65% {
                    opacity: 0.95;
                    transform: translateY(-2px) scale(1.01);
                }
                100% {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }

            .dakhl-ct-products-wrapper.is-domino .swiper-slide {
                animation: dakhlDominoCascade 0.45s cubic-bezier(0.2, 0.8, 0.2, 1) both;
            }
            .dakhl-ct-products-wrapper.is-domino .swiper-slide:nth-child(1) { animation-delay: 0.02s; }
            .dakhl-ct-products-wrapper.is-domino .swiper-slide:nth-child(2) { animation-delay: 0.06s; }
            .dakhl-ct-products-wrapper.is-domino .swiper-slide:nth-child(3) { animation-delay: 0.10s; }
            .dakhl-ct-products-wrapper.is-domino .swiper-slide:nth-child(4) { animation-delay: 0.14s; }
            .dakhl-ct-products-wrapper.is-domino .swiper-slide:nth-child(5) { animation-delay: 0.18s; }
            .dakhl-ct-products-wrapper.is-domino .swiper-slide:nth-child(6) { animation-delay: 0.22s; }
            .dakhl-ct-products-wrapper.is-domino .swiper-slide:nth-child(7) { animation-delay: 0.26s; }
            .dakhl-ct-products-wrapper.is-domino .swiper-slide:nth-child(8) { animation-delay: 0.30s; }
            .dakhl-ct-products-wrapper.is-domino .swiper-slide:nth-child(n+9) { animation-delay: 0.34s; }

            /* --- FAST QUICK VIEW MODAL --- */
            .dakhl-ct-qv-modal {
                position: fixed;
                top: 0;
                left: 0;
                width: 100vw;
                height: 100vh;
                z-index: 999999;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 24px;
                box-sizing: border-box;
                opacity: 0;
                visibility: hidden;
                transition: opacity 0.25s cubic-bezier(0.2, 0.8, 0.2, 1), visibility 0.25s;
                font-family: inherit;
                direction: rtl;
            }
            .dakhl-ct-qv-modal.is-open {
                opacity: 1;
                visibility: visible;
            }
            .dakhl-ct-qv-backdrop {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                background: rgba(15, 23, 42, 0.62);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
            }
            .dakhl-ct-qv-dialog {
                position: relative;
                background: #ffffff;
                border-radius: 28px;
                width: 100%;
                max-width: 680px;
                max-height: 88vh;
                overflow-y: auto;
                scrollbar-width: thin;
                scrollbar-color: #cbd5e1 transparent;
                box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
                z-index: 2;
                transform: translateY(20px) scale(0.96);
                transition: transform 0.28s cubic-bezier(0.2, 0.8, 0.2, 1);
                box-sizing: border-box;
                border: 1px solid rgba(226, 232, 240, 0.8);
            }
            .dakhl-ct-qv-dialog::-webkit-scrollbar {
                width: 5px;
            }
            .dakhl-ct-qv-dialog::-webkit-scrollbar-thumb {
                background: #cbd5e1;
                border-radius: 999px;
            }
            .dakhl-ct-qv-dialog::-webkit-scrollbar-track {
                background: transparent;
            }
            .dakhl-ct-qv-modal.is-open .dakhl-ct-qv-dialog {
                transform: translateY(0) scale(1);
            }
            .dakhl-ct-qv-close {
                position: absolute;
                top: 18px;
                left: 18px;
                width: 36px;
                height: 36px;
                border-radius: 50%;
                background: #f1f5f9;
                border: none;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                color: #64748b;
                z-index: 10;
                transition: all 0.2s ease;
            }
            .dakhl-ct-qv-close:hover {
                background: #e2e8f0;
                color: #0f172a;
                transform: rotate(90deg);
            }
            .dakhl-ct-qv-close svg {
                width: 18px;
                height: 18px;
            }
            .dakhl-ct-qv-body {
                padding: 24px;
                box-sizing: border-box;
                min-height: 260px;
                display: flex;
                flex-direction: column;
                justify-content: center;
            }

            /* Quick View Internal Content */
            .dakhl-qv-content {
                display: flex;
                flex-direction: row;
                gap: 24px;
                align-items: stretch;
                width: 100%;
                box-sizing: border-box;
            }
            .dakhl-qv-gallery {
                flex: 0 0 260px;
                max-width: 260px;
                display: flex;
                flex-direction: column;
            }
            .dakhl-qv-image-box {
                position: relative;
                width: 100%;
                aspect-ratio: 1 / 1;
                border-radius: 20px;
                background: #f8fafc;
                overflow: hidden;
                border: 1px solid #f1f5f9;
            }
            .dakhl-qv-swiper {
                width: 100%;
                height: 100%;
                position: absolute;
                top: 0;
                left: 0;
                overflow: hidden;
            }
            .dakhl-qv-swiper .swiper-wrapper {
                height: 100%;
                display: flex;
            }
            .dakhl-qv-slide {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                width: 100% !important;
                height: 100% !important;
                box-sizing: border-box !important;
                padding: 12px !important;
                background: #f8fafc;
            }
            .dakhl-qv-main-img {
                max-width: 92%;
                max-height: 92%;
                object-fit: contain;
                display: block;
                margin: auto;
            }
            .dakhl-qv-swiper-button-prev,
            .dakhl-qv-swiper-button-next {
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                width: 32px;
                height: 32px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.92);
                backdrop-filter: blur(6px);
                -webkit-backdrop-filter: blur(6px);
                border: 1px solid rgba(0, 0, 0, 0.08);
                box-shadow: 0 3px 10px rgba(0, 0, 0, 0.12);
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                z-index: 7;
                color: #0f172a;
                transition: all 0.2s ease;
                padding: 0;
                outline: none;
            }
            .dakhl-qv-swiper-button-prev:hover,
            .dakhl-qv-swiper-button-next:hover {
                background: #0f172a;
                color: #ffffff;
                border-color: #0f172a;
            }
            .dakhl-qv-swiper-button-prev {
                right: 8px;
            }
            .dakhl-qv-swiper-button-next {
                left: 8px;
            }
            .dakhl-qv-swiper-button-prev.swiper-button-disabled,
            .dakhl-qv-swiper-button-next.swiper-button-disabled {
                opacity: 0.25;
                cursor: default;
                pointer-events: none;
            }
            .dakhl-qv-swiper-button-prev svg,
            .dakhl-qv-swiper-button-next svg {
                width: 16px;
                height: 16px;
            }
            .dakhl-qv-swiper-pagination {
                position: absolute;
                bottom: 8px !important;
                left: 0;
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 5px;
                z-index: 7;
            }
            .dakhl-qv-swiper-pagination .swiper-pagination-bullet {
                width: 6px;
                height: 6px;
                background: #94a3b8;
                opacity: 0.5;
                border-radius: 9999px;
                transition: all 0.25s ease;
                cursor: pointer;
                margin: 0 !important;
            }
            .dakhl-qv-swiper-pagination .swiper-pagination-bullet-active {
                opacity: 1;
                background: #ef4056;
                width: 16px;
            }
            .dakhl-qv-sale-badge {
                position: absolute;
                top: 12px;
                right: 12px;
                background: #ef4056;
                color: #ffffff;
                font-size: 11.5px;
                font-weight: 800;
                padding: 4px 10px;
                border-radius: 9999px;
                box-shadow: 0 3px 10px rgba(239, 64, 86, 0.4);
                z-index: 8;
            }
            .dakhl-qv-details {
                flex: 1;
                display: flex;
                flex-direction: column;
                justify-content: flex-start;
                text-align: right;
            }
            .dakhl-qv-brand {
                font-size: 11.5px;
                font-weight: 700;
                color: #64748b;
                background: #f1f5f9;
                padding: 2px 10px;
                border-radius: 6px;
                display: inline-block;
                width: fit-content;
                margin-bottom: 8px;
            }
            .dakhl-qv-title {
                font-size: 16px;
                font-weight: 800;
                color: #0f172a;
                line-height: 1.45;
                margin: 0 0 10px 0;
            }
            .dakhl-qv-title a {
                color: inherit;
                text-decoration: none;
                transition: color 0.2s;
            }
            .dakhl-qv-title a:hover {
                color: var(--dakhl-primary, #0284c7);
            }
            .dakhl-qv-stock-row {
                margin-bottom: 12px;
            }
            .dakhl-qv-stock {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                font-size: 11.5px;
                font-weight: 700;
                padding: 3px 10px;
                border-radius: 9999px;
            }
            .dakhl-qv-stock.in-stock {
                background: #ecfdf5;
                color: #059669;
            }
            .dakhl-qv-stock.out-stock {
                background: #fef2f2;
                color: #dc2626;
            }
            .dakhl-qv-stock-dot {
                width: 6px;
                height: 6px;
                border-radius: 50%;
                background: currentColor;
            }
            .dakhl-qv-price-section {
                display: flex;
                flex-direction: column;
                gap: 2px;
                margin-bottom: 14px;
                padding-bottom: 12px;
                border-bottom: 1px dashed #e2e8f0;
                align-items: flex-end !important;
                text-align: left !important;
                direction: rtl !important;
                width: 100%;
            }
            .dakhl-qv-orig-price {
                display: flex;
                justify-content: flex-end !important;
                text-align: left !important;
                direction: rtl !important;
                width: 100%;
            }
            .dakhl-qv-orig-price del {
                font-size: 13px;
                color: #94a3b8;
                font-weight: 500;
                text-align: left !important;
            }
            .dakhl-qv-final-price {
                display: flex;
                align-items: center;
                justify-content: flex-end !important;
                gap: 6px;
                direction: rtl !important;
                text-align: left !important;
                width: 100%;
            }
            .dakhl-qv-price-amount {
                font-size: 22px;
                font-weight: 900;
                color: #0f172a;
                letter-spacing: -0.5px;
                line-height: 1;
            }
            .dakhl-qv-toman-wrap {
                display: inline-flex;
                align-items: center;
            }
            .dakhl-qv-desc {
                font-size: 12.5px;
                line-height: 1.8;
                color: #64748b;
                margin-bottom: 16px;
                max-height: 80px;
                overflow-y: auto;
            }

            /* Quick View Variation Options */
            .dakhl-qv-variations-box {
                display: flex;
                flex-direction: column;
                gap: 12px;
                margin-bottom: 16px;
                padding-bottom: 12px;
                border-bottom: 1px dashed #e2e8f0;
            }
            .dakhl-qv-attr-group {
                display: flex;
                flex-direction: column;
                gap: 6px;
            }
            .dakhl-qv-attr-header {
                display: flex;
                align-items: center;
                gap: 6px;
                font-size: 12px;
                font-weight: 700;
                color: #475569;
            }
            .dakhl-qv-attr-title {
                color: #64748b;
            }
            .dakhl-qv-attr-selected-val {
                color: #0f172a;
                font-weight: 800;
            }
            .dakhl-qv-pills {
                display: flex;
                flex-wrap: wrap;
                gap: 8px;
            }
            .dakhl-qv-pill {
                padding: 6px 14px;
                border-radius: 10px;
                background: #f8fafc;
                border: 1.5px solid #e2e8f0;
                color: #334155;
                font-size: 12.5px;
                font-weight: 700;
                cursor: pointer;
                transition: all 0.2s cubic-bezier(0.2, 0.8, 0.2, 1);
                outline: none;
                line-height: 1.2;
            }
            .dakhl-qv-pill:hover {
                background: #f1f5f9;
                border-color: #cbd5e1;
                color: #0f172a;
            }
            .dakhl-qv-pill.is-selected {
                background: #0f172a !important;
                border-color: #0f172a !important;
                color: #ffffff !important;
                box-shadow: 0 4px 12px rgba(15, 23, 42, 0.2);
            }

            .dakhl-qv-actions {
                display: flex;
                align-items: center;
                gap: 12px;
                margin-top: auto;
                margin-bottom: 14px;
                flex-wrap: wrap;
            }
            .dakhl-qv-qty-wrap {
                display: inline-flex;
                align-items: center;
                background: #f8fafc;
                border: 1.5px solid #e2e8f0;
                border-radius: 14px;
                padding: 3px 6px;
                gap: 4px;
            }
            .dakhl-qv-qty-btn {
                background: none;
                border: none;
                width: 30px;
                height: 30px;
                border-radius: 8px;
                font-size: 16px;
                font-weight: 700;
                color: #334155;
                cursor: pointer;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: background 0.2s, color 0.2s;
            }
            .dakhl-qv-qty-btn:hover {
                background: #e2e8f0;
                color: #0f172a;
            }
            .dakhl-qv-qty-input {
                width: 36px;
                border: none;
                background: transparent;
                text-align: center;
                font-weight: 800;
                font-size: 15px;
                color: #0f172a;
                outline: none;
                -moz-appearance: textfield;
            }
            .dakhl-qv-qty-input::-webkit-outer-spin-button,
            .dakhl-qv-qty-input::-webkit-inner-spin-button {
                -webkit-appearance: none;
                margin: 0;
            }
            .dakhl-ct-qv-dialog,
            .dakhl-ct-qv-dialog *,
            .dakhl-qv-submit-cart,
            .dakhl-qv-submit-cart *,
            .dakhl-qv-btn-text,
            .dakhl-qv-pill,
            .dakhl-qv-attr-title,
            .dakhl-qv-attr-selected-val,
            .dakhl-qv-qty-input,
            .dakhl-qv-qty-btn,
            .dakhl-qv-more-link {
                font-family: var(--dakhl-font-body, 'Vazirmatn', Tahoma, sans-serif) !important;
            }
            .dakhl-qv-submit-cart {
                flex: 1;
                min-width: 170px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                padding: 12px 20px;
                border-radius: 14px;
                background: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                border: none;
                font-size: 14px !important;
                font-weight: 800 !important;
                cursor: pointer;
                transition: all 0.25s cubic-bezier(0.2, 0.8, 0.2, 1);
                box-shadow: 0 4px 16px rgba(2, 132, 199, 0.35);
                text-decoration: none;
                box-sizing: border-box;
            }
            .dakhl-qv-submit-cart:hover {
                filter: brightness(0.9);
                transform: translateY(-2px);
                box-shadow: 0 8px 24px rgba(2, 132, 199, 0.45);
            }
            .dakhl-qv-submit-cart.is-success {
                background: #059669 !important;
                box-shadow: 0 4px 16px rgba(5, 150, 105, 0.35) !important;
            }
            .dakhl-qv-submit-cart svg,
            .dakhl-qv-cart-icon {
                width: 18px !important;
                height: 18px !important;
                max-width: 18px !important;
                max-height: 18px !important;
                flex-shrink: 0 !important;
            }
            .dakhl-qv-btn-loader {
                width: 18px;
                height: 18px;
                border: 2px solid rgba(255, 255, 255, 0.3);
                border-top-color: #ffffff;
                border-radius: 50%;
                animation: dakhlQvSpin 0.7s infinite linear;
                display: inline-block;
            }
            @keyframes dakhlQvSpin {
                0% { transform: rotate(0deg); }
                100% { transform: rotate(360deg); }
            }
            .dakhl-qv-footer-link {
                text-align: left;
                padding-top: 8px;
            }
            .dakhl-qv-more-link {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                font-size: 12px;
                font-weight: 700;
                color: #64748b;
                text-decoration: none;
                transition: color 0.2s;
            }
            .dakhl-qv-more-link svg {
                width: 14px;
                height: 14px;
                transition: transform 0.2s;
            }
            .dakhl-qv-more-link:hover {
                color: var(--dakhl-primary, #0284c7);
            }
            .dakhl-qv-more-link:hover svg {
                transform: translateX(-4px);
            }
            .dakhl-qv-loading {
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 14px;
                padding: 40px 0;
                color: #64748b;
                font-size: 13.5px;
                font-weight: 600;
            }
            .dakhl-qv-spinner {
                width: 36px;
                height: 36px;
                border: 3px solid #f1f5f9;
                border-top-color: var(--dakhl-primary, #0284c7);
                border-radius: 50%;
                animation: dakhlQvSpin 0.7s infinite linear;
            }
            .dakhl-qv-error {
                text-align: center;
                padding: 30px;
                color: #dc2626;
                font-size: 13.5px;
                font-weight: 700;
            }
            body.dakhl-qv-no-scroll {
                overflow: hidden !important;
            }

            /* --- DESKTOP SAFETY: Protected from edge bleed & corner sharpening --- */
            @media (min-width: 769px) {
                .dakhl-cat-tabs-wrapper.is-edge-to-edge {
                    margin-left: 0;
                    margin-right: 0;
                    width: 100%;
                    max-width: 100%;
                }
            }

            /* --- MOBILE RESPONSIVE & ADJUSTABLE EDGE BLEED --- */
            @media (max-width: 768px) {
                .dakhl-cat-tabs-wrapper.is-edge-to-edge {
                    margin-left: -<?php echo $bleed_mobile; ?>px !important;
                    margin-right: -<?php echo $bleed_mobile; ?>px !important;
                    width: calc(100% + <?php echo ($bleed_mobile * 2); ?>px) !important;
                    max-width: unset !important;
                }

                .dakhl-cat-tabs-wrapper.is-edge-to-edge .dakhl-ct-header {
                    padding-left: 12px !important;
                    padding-right: 12px !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                }

                .dakhl-cat-tabs-wrapper.is-edge-to-edge .dakhl-ct-swiper {
                    padding-left: 12px !important;
                    padding-right: 12px !important;
                    box-sizing: border-box;
                }

                .dakhl-ct-swiper {
                    min-height: auto !important;
                    height: auto !important;
                    padding-top: 4px !important;
                    padding-bottom: 8px !important;
                }
                .dakhl-ct-products-wrapper {
                    height: auto !important;
                }

                .dakhl-ct-header {
                    flex-direction: column;
                    align-items: flex-start;
                    gap: 12px;
                    margin-bottom: 14px;
                }
                .dakhl-ct-title {
                    font-size: 18px;
                }
                .dakhl-ct-tabs-nav-wrap {
                    width: 100%;
                    padding-bottom: 4px;
                }
                .dakhl-ct-dock .dakhl-ct-tab-btn {
                    padding: 6px 14px;
                    font-size: 12.5px;
                }
                .dakhl-ct-card {
                    border-radius: 16px;
                    padding: 8px !important;
                    height: 100% !important;
                }
                .dakhl-ct-card:hover {
                    transform: none !important;
                    box-shadow: 0 4px 18px rgba(0, 0, 0, 0.03) !important;
                }
                .dakhl-ct-podium {
                    border-radius: 12px;
                    margin-bottom: 6px;
                }
                .dakhl-ct-info {
                    padding: 0 2px;
                }
                .dakhl-ct-brand-row {
                    margin-bottom: 4px;
                }
                .dakhl-ct-brand-pill {
                    font-size: 10px;
                    padding: 2px 6px;
                }
                .dakhl-ct-prod-title {
                    font-size: 12px;
                    line-height: 17px;
                    height: 34px;
                    margin-bottom: 4px;
                }
                .dakhl-ct-price-capsule {
                    margin-top: 6px !important;
                    padding-top: 5px !important;
                    gap: 2px !important;
                }
                .dakhl-ct-price-meta {
                    min-height: 13px !important;
                }
                .dakhl-ct-price-orig {
                    font-size: 11px;
                }
                .dakhl-ct-price-num {
                    font-size: 15px;
                }
                .dakhl-ct-price-final-row {
                    gap: 4px !important;
                }
                .dakhl-ct-toman-icon svg.dakhl-toman-svg,
                .dakhl-ct-toman-icon .dakhl-toman-svg,
                .dakhl-ct-toman-badge,
                .dakhl-ct-toman-badge svg {
                    width: 15px !important;
                    height: 14px !important;
                }
                .dakhl-ct-toman-icon .dakhl-toman-custom {
                    font-size: 11px !important;
                }
                .dakhl-ct-more-card {
                    background: transparent !important;
                    border: none !important;
                    box-shadow: none !important;
                    border-radius: 0 !important;
                    padding: 0 !important;
                    min-height: auto !important;
                    height: 100% !important;
                }
                .dakhl-ct-more-inner {
                    justify-content: center !important;
                    gap: 14px !important;
                    padding: 0 !important;
                }
                .dakhl-ct-deck-stage {
                    width: 110px !important;
                    height: 90px !important;
                    margin-bottom: 0 !important;
                }
                .dakhl-ct-deck {
                    width: 64px !important;
                    height: 64px !important;
                }
                .dakhl-ct-deck-item {
                    border-radius: 11px !important;
                    border-width: 2px !important;
                }
                .dakhl-ct-deck-item img {
                    border-radius: 9px !important;
                }
                @keyframes dakhlCardScatter1 {
                    0% {
                        opacity: 0;
                        transform: translate3d(0, 30px, 0) rotate(10deg) scale(0.45);
                    }
                    55% {
                        opacity: 1;
                        transform: translate3d(-22px, 5px, 0) rotate(-26deg) scale(0.98);
                    }
                    80% {
                        transform: translate3d(-16px, 9px, 0) rotate(-18deg) scale(0.93);
                    }
                    100% {
                        opacity: 1;
                        transform: translate3d(-18px, 8px, 0) rotate(-20deg) scale(0.94);
                    }
                }
                @keyframes dakhlCardScatter2 {
                    0% {
                        opacity: 0;
                        transform: translate3d(0, 30px, 0) rotate(-10deg) scale(0.45);
                    }
                    55% {
                        opacity: 1;
                        transform: translate3d(22px, -11px, 0) rotate(19deg) scale(1.0);
                    }
                    80% {
                        transform: translate3d(16px, -7px, 0) rotate(12deg) scale(0.95);
                    }
                    100% {
                        opacity: 1;
                        transform: translate3d(18px, -8px, 0) rotate(14deg) scale(0.96);
                    }
                }
                @keyframes dakhlCardScatter3 {
                    0% {
                        opacity: 0;
                        transform: translate3d(0, -42px, 0) rotate(-16deg) scale(1.22);
                    }
                    55% {
                        opacity: 1;
                        transform: translate3d(-4px, 10px, 0) rotate(-3deg) scale(1.06);
                    }
                    75% {
                        transform: translate3d(-2px, 4px, 0) rotate(-7deg) scale(1.02);
                    }
                    100% {
                        opacity: 1;
                        transform: translate3d(-3px, 6px, 0) rotate(-5deg) scale(1.04);
                    }
                }
                .dakhl-ct-more-card.is-fanned:hover .dakhl-ct-deck-item.is-card-1 {
                    transform: translate3d(-22px, 10px, 0) rotate(-24deg) scale(0.96) !important;
                }
                .dakhl-ct-more-card.is-fanned:hover .dakhl-ct-deck-item.is-card-2 {
                    transform: translate3d(21px, -11px, 0) rotate(17deg) scale(0.98) !important;
                }
                .dakhl-ct-more-card.is-fanned:hover .dakhl-ct-deck-item.is-card-3 {
                    transform: translate3d(-3px, 0px, 0) rotate(-2deg) scale(1.08) !important;
                }
                .dakhl-ct-more-badge {
                    padding: 8px 16px !important;
                    gap: 6px !important;
                }
                .dakhl-ct-more-title {
                    font-size: 11.5px !important;
                }
                .dakhl-ct-more-arrow {
                    width: 13px !important;
                    height: 13px !important;
                }
                .dakhl-ct-more-arrow svg {
                    width: 12px !important;
                    height: 12px !important;
                }
                .dakhl-ct-quick-action {
                    display: flex !important;
                    position: absolute !important;
                    top: 6px !important;
                    left: 6px !important;
                    bottom: auto !important;
                    right: auto !important;
                    transform: none !important;
                    opacity: 1 !important;
                    pointer-events: auto !important;
                    z-index: 8 !important;
                }
                .dakhl-ct-action-btn {
                    width: 28px !important;
                    height: 28px !important;
                    border-radius: 50% !important;
                    background: rgba(255, 255, 255, 0.95) !important;
                    backdrop-filter: blur(6px) !important;
                    -webkit-backdrop-filter: blur(6px) !important;
                    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.12) !important;
                    color: #0f172a !important;
                    cursor: pointer !important;
                    pointer-events: auto !important;
                    border: 1px solid rgba(255, 255, 255, 0.8) !important;
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    transition: transform 0.15s ease, background 0.15s ease !important;
                }
                .dakhl-ct-action-btn:active {
                    transform: scale(0.9) !important;
                    background: #f1f5f9 !important;
                }
                .dakhl-ct-action-btn svg {
                    width: 14px !important;
                    height: 14px !important;
                }
                .dakhl-ct-nav {
                    display: none !important;
                }
                .dakhl-ct-prev, .dakhl-ct-next {
                    display: none !important;
                }

                /* Mobile modal adjustments */
                .dakhl-ct-qv-modal {
                    padding: 12px;
                    align-items: flex-end;
                }
                .dakhl-ct-qv-dialog {
                    max-height: 85vh;
                    border-radius: 24px 24px 16px 16px;
                }
                .dakhl-qv-content {
                    flex-direction: column;
                    gap: 14px;
                }
                .dakhl-qv-gallery {
                    max-width: 100%;
                    width: 100%;
                    flex: none;
                }
                .dakhl-qv-image-box {
                    max-height: 240px;
                    width: 100%;
                    border-radius: 16px;
                }
                .dakhl-qv-slide {
                    padding: 8px !important;
                }
                .dakhl-qv-swiper-button-prev,
                .dakhl-qv-swiper-button-next {
                    width: 28px !important;
                    height: 28px !important;
                }
                .dakhl-qv-swiper-button-prev svg,
                .dakhl-qv-swiper-button-next svg {
                    width: 14px !important;
                    height: 14px !important;
                }
            }
        </style>

        <div class="<?php echo esc_attr(implode(' ', $wrapper_classes)); ?>" id="<?php echo esc_attr($id); ?>" data-ajax-url="<?php echo esc_url(admin_url('admin-ajax.php')); ?>">
            
            <!-- Editorial Runway Header with Title & Tab Dock -->
            <div class="dakhl-ct-header">
                <?php if (!empty($settings['header_title'])): ?>
                    <div class="dakhl-ct-title-col">
                        <span class="dakhl-ct-kicker">
                            <span class="dakhl-ct-sparkle"></span>
                            <?php _e('کالکشن منتخب', 'dakhl'); ?>
                        </span>
                        <<?php echo esc_attr($settings['header_title_tag']); ?> class="dakhl-ct-title">
                            <?php echo esc_html($settings['header_title']); ?>
                        </<?php echo esc_attr($settings['header_title_tag']); ?>>
                    </div>
                <?php endif; ?>

                <div class="dakhl-ct-tabs-nav-wrap">
                    <div class="dakhl-ct-dock">
                        <?php foreach ($tabs as $index => $tab): 
                            $tab_cat_id = isset($tab['category_id']) ? $tab['category_id'] : '';
                            $tab_count = isset($tab['products_count']) ? $tab['products_count'] : 8;
                            $tab_orderby = isset($tab['orderby']) ? $tab['orderby'] : 'date';
                            $tab_custom_link = isset($tab['custom_link']) ? $tab['custom_link'] : '';
                        ?>
                            <button type="button" 
                                    class="dakhl-ct-tab-btn <?php echo $index === 0 ? 'is-active' : ''; ?>"
                                    data-tab-index="<?php echo esc_attr($index); ?>"
                                    data-category-id="<?php echo esc_attr($tab_cat_id); ?>"
                                    data-count="<?php echo esc_attr($tab_count); ?>"
                                    data-orderby="<?php echo esc_attr($tab_orderby); ?>"
                                    data-see-all-link="<?php echo esc_attr($tab_custom_link); ?>"
                                    data-icon-name="<?php echo esc_attr($settings['nav_icon_name']); ?>">
                                <span><?php echo esc_html($tab['title']); ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>

            <!-- Carousel Area -->
            <div class="dakhl-ct-carousel-area">
                <!-- Tab Switching Shimmer Skeleton State -->
                <div class="dakhl-ct-skeleton" aria-hidden="true">
                    <div class="dakhl-ct-sk-track">
                        <?php for ($sk = 0; $sk < 7; $sk++): ?>
                            <div class="dakhl-ct-sk-card" aria-hidden="true">
                                <div class="dakhl-ct-sk-podium">
                                    <div class="dakhl-ct-sk-img-box dakhl-ct-sk-shimmer"></div>
                                </div>
                                <div class="dakhl-ct-sk-info">
                                    <div class="dakhl-ct-sk-brand dakhl-ct-sk-shimmer"></div>
                                    <div class="dakhl-ct-sk-title dakhl-ct-sk-shimmer"></div>
                                    <div class="dakhl-ct-sk-title-short dakhl-ct-sk-shimmer"></div>
                                    <div class="dakhl-ct-sk-price-capsule">
                                        <div class="dakhl-ct-sk-price-orig dakhl-ct-sk-shimmer"></div>
                                        <div class="dakhl-ct-sk-price-row">
                                            <div class="dakhl-ct-sk-price-val dakhl-ct-sk-shimmer"></div>
                                            <div class="dakhl-ct-sk-price-badge dakhl-ct-sk-shimmer"></div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <div class="swiper swiper-container dakhl-ct-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                    <div class="swiper-wrapper dakhl-ct-products-wrapper">
                        <?php echo $initial_slides_html; ?>
                    </div>
                </div>

                <?php if ($show_nav): ?>
                    <div class="dakhl-ct-nav dakhl-ct-prev"><?php echo $icon_svg; ?></div>
                    <div class="dakhl-ct-nav dakhl-ct-next"><?php echo $icon_svg; ?></div>
                <?php endif; ?>
            </div>

        </div>

        <!-- Fast Product Quick View Modal -->
        <div id="dakhl-ct-qv-modal" class="dakhl-ct-qv-modal" style="display:none;" aria-hidden="true">
            <div class="dakhl-ct-qv-backdrop"></div>
            <div class="dakhl-ct-qv-dialog">
                <button type="button" class="dakhl-ct-qv-close" aria-label="<?php esc_attr_e('بستن', 'dakhl'); ?>">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
                <div class="dakhl-ct-qv-body"></div>
            </div>
        </div>

        <script>
        (function() {
            var initWidget = function() {
                var $wrapper = jQuery('#<?php echo esc_js($id); ?>');
                if (!$wrapper.length) return;

                var $swiperContainer = $wrapper.find('.dakhl-ct-swiper');
                if (!$swiperContainer.length) return;

                var $productsWrapper = $wrapper.find('.dakhl-ct-products-wrapper');
                var $skeleton = $wrapper.find('.dakhl-ct-skeleton');
                var $tabBtns = $wrapper.find('.dakhl-ct-tab-btn');
                var ajaxUrl = $wrapper.data('ajax-url') || '/wp-admin/admin-ajax.php';
                var swiperInstance = null;
                var cache = {};

                var swiperSettings = $swiperContainer.data('settings');
                if (typeof swiperSettings === 'string') {
                    try { swiperSettings = JSON.parse(swiperSettings); } catch(e){}
                }

                // Sync skeleton geometry directly with active swiper slides
                var syncSkeleton = function() {
                    var $slides = $productsWrapper.find('.swiper-slide');
                    if ($slides.length) {
                        var firstSlide = $slides.first()[0];
                        if (firstSlide) {
                            var slideRect = firstSlide.getBoundingClientRect();
                            var slideW = slideRect.width;
                            if (slideW > 30) {
                                $skeleton.find('.dakhl-ct-sk-card').css({
                                    'flex': '0 0 ' + slideW + 'px',
                                    'max-width': slideW + 'px',
                                    'width': slideW + 'px'
                                });
                            }
                        }
                    }
                    var $skTrack = $skeleton.find('.dakhl-ct-sk-track');
                    var pR = $swiperContainer.css('padding-right');
                    var pL = $swiperContainer.css('padding-left');
                    var pT = $swiperContainer.css('padding-top');
                    var pB = $swiperContainer.css('padding-bottom');
                    if (pR) {
                        $skTrack.css({
                            'padding-right': pR,
                            'padding-left': pL,
                            'padding-top': pT,
                            'padding-bottom': pB
                        });
                    }
                };

                // Initialize Swiper
                var buildSwiper = function() {
                    var el = $swiperContainer[0];
                    if (!el) return;
                    if (el.swiper) {
                        el.swiper.destroy(true, true);
                    }

                    // Ensure compatibility with Swiper 5/6/7/8/9/10/11 for freeMode
                    if (swiperSettings && swiperSettings.freeMode) {
                        if (typeof Swiper !== 'undefined' && Swiper.version && parseInt(Swiper.version, 10) < 7) {
                            swiperSettings.freeMode = true;
                            swiperSettings.freeModeMomentum = true;
                            swiperSettings.freeModeSticky = false;
                        }
                    }

                    swiperInstance = new Swiper(el, swiperSettings);

                    var $moreCard = jQuery(el).find('.dakhl-ct-more-card');
                    var hasFanned = false;

                    var triggerFanned = function() {
                        if (hasFanned) return;
                        if (!$moreCard.length) $moreCard = jQuery(el).find('.dakhl-ct-more-card');
                        if ($moreCard.length && !$moreCard.hasClass('is-fanned')) {
                            $moreCard.addClass('is-fanned');
                            hasFanned = true;
                            if (el._dakhlDeckObserver) {
                                try { el._dakhlDeckObserver.disconnect(); } catch(e){}
                            }
                        }
                    };

                    var checkFannedState = function() {
                        if (hasFanned || !swiperInstance) return;
                        if (swiperInstance.isEnd || (typeof swiperInstance.progress === 'number' && swiperInstance.progress >= 0.88)) {
                            triggerFanned();
                        }
                    };

                    if (swiperInstance && swiperInstance.on) {
                        var updateNav = function() {
                            if (swiperInstance.navigation && swiperInstance.navigation.update) {
                                swiperInstance.navigation.update();
                            }
                        };
                        swiperInstance.on('setTranslate', function() {
                            updateNav();
                            checkFannedState();
                        });
                        swiperInstance.on('transitionEnd', function() {
                            updateNav();
                            checkFannedState();
                        });
                        swiperInstance.on('reachBeginning', updateNav);
                        swiperInstance.on('reachEnd', function() {
                            updateNav();
                            triggerFanned();
                        });
                        swiperInstance.on('slideChange', checkFannedState);
                        swiperInstance.on('fromEdge', updateNav);
                    }

                    // Hardware-accelerated IntersectionObserver: triggers instantly when slide enters view!
                    if ('IntersectionObserver' in window && $moreCard.length) {
                        if (el._dakhlDeckObserver) {
                            try { el._dakhlDeckObserver.disconnect(); } catch(e){}
                        }
                        var deckObserver = new IntersectionObserver(function(entries) {
                            entries.forEach(function(entry) {
                                if (!hasFanned && entry.isIntersecting && entry.intersectionRatio >= 0.15) {
                                    triggerFanned();
                                }
                            });
                        }, {
                            root: el,
                            threshold: [0.15, 0.4]
                        });
                        deckObserver.observe($moreCard[0]);
                        el._dakhlDeckObserver = deckObserver;
                    }

                    checkFannedState();

                    setTimeout(syncSkeleton, 50);
                };

                // Initialize first active tab & swiper
                var $initialActive = $tabBtns.filter('.is-active');
                if ($initialActive.length) {
                    var firstKey = $initialActive.data('category-id') + '_' + $initialActive.data('orderby');
                    cache[firstKey] = $productsWrapper.html();
                }
                buildSwiper();
                setTimeout(syncSkeleton, 100);

                jQuery(window).on('resize.dakhlCtSync_<?php echo esc_js($id); ?>', function() {
                    syncSkeleton();
                });

                // Handle Tab Clicks with Domino Cascade Animation & Shimmer Skeleton
                $tabBtns.on('click', function(e) {
                    e.preventDefault();
                    var $this = jQuery(this);
                    if ($this.hasClass('is-active')) return;

                    $tabBtns.removeClass('is-active');
                    $this.addClass('is-active');

                    var catId = $this.data('category-id');
                    var count = $this.data('count');
                    var orderby = $this.data('orderby');
                    var seeAllLink = $this.data('see-all-link');
                    var iconName = $this.data('icon-name');
                    var cacheKey = catId + '_' + orderby;

                    var applyDomino = function(html) {
                        $skeleton.removeClass('is-active');
                        $productsWrapper.removeClass('is-leaving');
                        $productsWrapper.html(html);
                        $productsWrapper.addClass('is-domino');
                        buildSwiper();
                        setTimeout(function() {
                            $productsWrapper.removeClass('is-domino');
                            syncSkeleton();
                        }, 800);
                    };

                    // Show skeleton shimmer and smooth exit of current cards
                    syncSkeleton();
                    $productsWrapper.addClass('is-leaving');
                    $skeleton.addClass('is-active');

                    var requestStartTime = Date.now();
                    var minSkeletonDisplayMs = 320;

                    var displayResult = function(html) {
                        var elapsed = Date.now() - requestStartTime;
                        var remaining = Math.max(0, minSkeletonDisplayMs - elapsed);
                        setTimeout(function() {
                            applyDomino(html);
                        }, remaining);
                    };

                    // If cached, smooth transition
                    if (cache[cacheKey]) {
                        displayResult(cache[cacheKey]);
                        return;
                    }

                    jQuery.ajax({
                        url: ajaxUrl,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'dakhl_get_category_tab_products',
                            category_id: catId,
                            count: count,
                            orderby: orderby,
                            see_all_link: seeAllLink,
                            icon_name: iconName
                        },
                        success: function(res) {
                            if (res && res.success && res.data && res.data.html) {
                                cache[cacheKey] = res.data.html;
                                displayResult(res.data.html);
                            } else {
                                $skeleton.removeClass('is-active');
                                $productsWrapper.removeClass('is-leaving');
                            }
                        },
                        error: function() {
                            $skeleton.removeClass('is-active');
                            $productsWrapper.removeClass('is-leaving');
                        }
                    });
                });

                // Prevent card link navigation when clicking inside quick action button
                jQuery(document).off('click.dakhlCardStop', '.dakhl-ct-card').on('click.dakhlCardStop', '.dakhl-ct-card', function(e) {
                    if (jQuery(e.target).closest('.dakhl-ct-quick-view-btn, .dakhl-ct-action-btn, .dakhl-ct-quick-action').length) {
                        e.preventDefault();
                        e.stopPropagation();
                        return false;
                    }
                });

                // Quick View Modal Handlers
                var closeModal = function() {
                    var $modal = jQuery('#dakhl-ct-qv-modal');
                    var qvSwiper = $modal.find('.dakhl-qv-swiper').data('swiperInstance');
                    if (qvSwiper && qvSwiper.destroy) {
                        try { qvSwiper.destroy(true, true); } catch(e){}
                    }
                    $modal.removeClass('is-open');
                    jQuery('body').removeClass('dakhl-qv-no-scroll');
                    setTimeout(function() {
                        $modal.hide();
                    }, 260);
                };

                // Open Quick View
                jQuery(document).off('click.dakhlQvOpen').on('click.dakhlQvOpen', '.dakhl-ct-quick-view-btn', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();
                    var productId = jQuery(this).data('product-id');
                    if (!productId) return false;

                    var $modal = jQuery('#dakhl-ct-qv-modal');
                    if (!$modal.parent().is('body')) {
                        $modal.appendTo('body');
                    }

                    var $body = $modal.find('.dakhl-ct-qv-body');
                    $body.html('<div class="dakhl-qv-loading"><div class="dakhl-qv-spinner"></div><span>در حال دریافت اطلاعات محصول...</span></div>');
                    $modal.show();
                    setTimeout(function() { $modal.addClass('is-open'); }, 10);
                    jQuery('body').addClass('dakhl-qv-no-scroll');

                    jQuery.ajax({
                        url: ajaxUrl,
                        type: 'POST',
                        dataType: 'json',
                        data: {
                            action: 'dakhl_get_product_quick_view',
                            product_id: productId
                        },
                        success: function(res) {
                            if (res && res.success && res.data && res.data.html) {
                                $body.html(res.data.html);
                                initModalVariations($body);
                                initModalGallery($body);
                            } else {
                                var err = (res && res.data && res.data.message) ? res.data.message : 'خطا در بارگذاری اطلاعات محصول.';
                                $body.html('<div class="dakhl-qv-error">' + err + '</div>');
                            }
                        },
                        error: function() {
                            $body.html('<div class="dakhl-qv-error">خطا در برقراری ارتباط با سرور.</div>');
                        }
                    });
                });

                // Helpers for Persian numbers & formatting
                var toPersianDigits = function(str) {
                    if (str === null || str === undefined) return '';
                    var id = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
                    return String(str).replace(/[0-9]/g, function(w) {
                        return id[+w];
                    });
                };

                var formatNumber = function(num) {
                    return num.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ",");
                };

                // Variable products variation controller
                var initModalVariations = function($container) {
                    var $varBox = $container.find('.dakhl-qv-variations-box');
                    if (!$varBox.length) return;

                    var variations = $varBox.data('variations');
                    if (typeof variations === 'string') {
                        try { variations = JSON.parse(variations); } catch(e){}
                    }
                    if (!Array.isArray(variations) || !variations.length) return;

                    var $btn = $container.find('.dakhl-qv-submit-cart');
                    var $priceAmount = $container.find('.dakhl-qv-price-amount');
                    var $origPriceWrap = $container.find('.dakhl-qv-orig-price');
                    var $saleBadge = $container.find('.dakhl-qv-sale-badge');
                    var $mainImg = $container.find('.dakhl-qv-main-img');
                    var $stockRow = $container.find('.dakhl-qv-stock-row');

                    var updateSelection = function() {
                        var currentAttrs = {};
                        $varBox.find('.dakhl-qv-attr-group').each(function() {
                            var $grp = jQuery(this);
                            var attrKey = $grp.data('attribute');
                            var $selectedPill = $grp.find('.dakhl-qv-pill.is-selected');
                            if ($selectedPill.length) {
                                currentAttrs[attrKey] = String($selectedPill.data('value')).toLowerCase();
                                $grp.find('.dakhl-qv-attr-selected-val').text($selectedPill.data('label'));
                            }
                        });

                        // Match variation
                        var matched = variations.find(function(v) {
                            if (!v.attributes) return false;
                            for (var k in currentAttrs) {
                                var vVal = v.attributes[k];
                                if (vVal !== undefined && vVal !== '' && String(vVal).toLowerCase() !== currentAttrs[k]) {
                                    return false;
                                }
                            }
                            return true;
                        });

                        if (matched) {
                            $btn.attr('data-variation-id', matched.variation_id).data('variation-id', matched.variation_id);
                            $priceAmount.text(matched.price_formatted || toPersianDigits(formatNumber(matched.price)));

                            if (matched.is_on_sale && matched.regular_price > matched.price) {
                                var regFormatted = matched.regular_price_formatted || toPersianDigits(formatNumber(matched.regular_price));
                                $origPriceWrap.html('<del>' + regFormatted + '</del>').show();
                                if (matched.discount_pct > 0) {
                                    if (!$saleBadge.length) {
                                        $container.find('.dakhl-qv-image-box').prepend('<div class="dakhl-qv-sale-badge"></div>');
                                        $saleBadge = $container.find('.dakhl-qv-sale-badge');
                                    }
                                    $saleBadge.html('<span>' + toPersianDigits(matched.discount_pct) + '٪ تخفیف</span>').show();
                                }
                            } else {
                                $origPriceWrap.hide();
                                if ($saleBadge.length) $saleBadge.hide();
                            }

                            if (matched.image_src) {
                                var qvSwiper = $container.find('.dakhl-qv-swiper').data('swiperInstance');
                                var $matchedSlide = $container.find('.dakhl-qv-slide[data-src="' + matched.image_src + '"]');
                                if ($matchedSlide.length && qvSwiper) {
                                    qvSwiper.slideTo($matchedSlide.index());
                                } else {
                                    $container.find('.dakhl-qv-main-img').first().attr('src', matched.image_src);
                                }
                            }

                            if (matched.is_in_stock) {
                                $stockRow.html('<span class="dakhl-qv-stock in-stock"><i class="dakhl-qv-stock-dot"></i> موجود در انبار</span>');
                                $btn.prop('disabled', false).css('opacity', '1').find('.dakhl-qv-btn-text').text('افزودن به سبد خرید');
                            } else {
                                $stockRow.html('<span class="dakhl-qv-stock out-stock"><i class="dakhl-qv-stock-dot"></i> ناموجود</span>');
                                $btn.prop('disabled', true).css('opacity', '0.6').find('.dakhl-qv-btn-text').text('ناموجود');
                            }
                        }
                    };

                    // Pill click
                    $varBox.off('click', '.dakhl-qv-pill').on('click', '.dakhl-qv-pill', function(e) {
                        e.preventDefault();
                        var $pill = jQuery(this);
                        $pill.closest('.dakhl-qv-pills').find('.dakhl-qv-pill').removeClass('is-selected');
                        $pill.addClass('is-selected');
                        updateSelection();
                    });

                    // Initial execution
                    updateSelection();
                };

                // Initialize Swiper gallery inside Quick View Modal
                var initModalGallery = function($container) {
                    var $gallerySwiper = $container.find('.dakhl-qv-swiper');
                    if (!$gallerySwiper.length) return;

                    if (typeof Swiper !== 'undefined' && $gallerySwiper.find('.swiper-slide').length > 1) {
                        var qvSwiper = new Swiper($gallerySwiper[0], {
                            slidesPerView: 1,
                            spaceBetween: 0,
                            loop: false,
                            speed: 300,
                            observer: true,
                            observeParents: true,
                            navigation: {
                                nextEl: $gallerySwiper.find('.dakhl-qv-swiper-button-next')[0],
                                prevEl: $gallerySwiper.find('.dakhl-qv-swiper-button-prev')[0]
                            },
                            pagination: {
                                el: $gallerySwiper.find('.dakhl-qv-swiper-pagination')[0],
                                clickable: true
                            }
                        });
                        $gallerySwiper.data('swiperInstance', qvSwiper);
                    }
                };

                // Close Modal on Close Button or Backdrop Click
                jQuery(document).off('click.dakhlQvClose').on('click.dakhlQvClose', '.dakhl-ct-qv-close, .dakhl-ct-qv-backdrop', function(e) {
                    e.preventDefault();
                    closeModal();
                });

                // Close Modal on ESC key
                jQuery(document).off('keydown.dakhlQvEsc').on('keydown.dakhlQvEsc', function(e) {
                    if (e.key === 'Escape' || e.keyCode === 27) {
                        closeModal();
                    }
                });

                // Quantity Selectors in Modal
                jQuery(document).off('click.dakhlQvQtyPlus').on('click.dakhlQvQtyPlus', '.dakhl-qv-qty-plus', function(e) {
                    e.preventDefault();
                    var $input = jQuery(this).siblings('.dakhl-qv-qty-input');
                    var val = parseInt($input.val(), 10) || 1;
                    $input.val(val + 1);
                });

                jQuery(document).off('click.dakhlQvQtyMinus').on('click.dakhlQvQtyMinus', '.dakhl-qv-qty-minus', function(e) {
                    e.preventDefault();
                    var $input = jQuery(this).siblings('.dakhl-qv-qty-input');
                    var val = parseInt($input.val(), 10) || 1;
                    if (val > 1) {
                        $input.val(val - 1);
                    }
                });

                // AJAX Add to Cart in Modal (Simple & Variable Products)
                jQuery(document).off('click.dakhlQvCart').on('click.dakhlQvCart', '.dakhl-qv-submit-cart', function(e) {
                    e.preventDefault();
                    var $btn = jQuery(this);
                    if ($btn.hasClass('is-loading') || $btn.hasClass('is-success') || $btn.prop('disabled')) return;

                    // Require login before adding to cart
                    var isSmsAuthEnabled = !window.dakhl_params || window.dakhl_params.auth_enable_sms === undefined || window.dakhl_params.auth_enable_sms === '1' || window.dakhl_params.auth_enable_sms === true || window.dakhl_params.auth_enable_sms === 1;
                    var isLoggedIn = $btn.attr('data-is-logged-in') === '1' || document.body.classList.contains('logged-in') || (window.dakhl_params && window.dakhl_params.is_user_logged_in);
                    if (isSmsAuthEnabled && !isLoggedIn) {
                        closeModal();
                        if (typeof window.dakhlOpenAuthModal === 'function') {
                            window.dakhlOpenAuthModal();
                        } else {
                            var modalAuth = document.getElementById('dakhl-auth-modal');
                            if (modalAuth) {
                                modalAuth.style.display = 'flex';
                                modalAuth.offsetWidth;
                                modalAuth.classList.add('show');
                                document.body.style.overflow = 'hidden';
                            } else {
                                window.location.href = '/my-account/';
                            }
                        }
                        return false;
                    }

                    var productId = $btn.data('product-id');
                    var isVariable = $btn.data('is-variable') == '1';
                    var variationId = $btn.data('variation-id') || 0;
                    var $qtyInput = $btn.closest('.dakhl-qv-actions').find('.dakhl-qv-qty-input');
                    var quantity = parseInt($qtyInput.val(), 10) || 1;

                    var postData = {
                        action: 'dakhl_ajax_add_to_cart',
                        product_id: productId,
                        quantity: quantity
                    };

                    if (isVariable && variationId) {
                        postData.variation_id = variationId;
                        var $varBox = $btn.closest('.dakhl-qv-content').find('.dakhl-qv-variations-box');
                        if ($varBox.length) {
                            $varBox.find('.dakhl-qv-attr-group').each(function() {
                                var attrKey = jQuery(this).data('attribute');
                                var pillVal = jQuery(this).find('.dakhl-qv-pill.is-selected').data('value');
                                if (attrKey && pillVal !== undefined) {
                                    postData[attrKey] = pillVal;
                                }
                            });
                        }
                    }

                    $btn.addClass('is-loading');
                    $btn.find('.dakhl-qv-btn-text').hide();
                    $btn.find('.dakhl-qv-btn-loader').show();

                    jQuery.ajax({
                        url: ajaxUrl,
                        type: 'POST',
                        dataType: 'json',
                        data: postData,
                        success: function(res) {
                            $btn.removeClass('is-loading');
                            $btn.find('.dakhl-qv-btn-loader').hide();

                            if (res && res.data && res.data.require_login) {
                                closeModal();
                                if (typeof window.dakhlOpenAuthModal === 'function') {
                                    window.dakhlOpenAuthModal();
                                }
                                return;
                            }

                            if (res && res.success === false) {
                                $btn.find('.dakhl-qv-btn-text').show();
                                alert(res.data && res.data.message ? res.data.message : 'خطا در افزودن به سبد خرید.');
                                return;
                            }

                            $btn.addClass('is-success');
                            $btn.find('.dakhl-qv-btn-text').text('به سبد خرید اضافه شد ✓').show();

                            // Refresh WooCommerce Fragments
                            if (res && res.fragments) {
                                jQuery.each(res.fragments, function(key, value) {
                                    jQuery(key).replaceWith(value);
                                });
                            }
                            jQuery(document.body).trigger('wc_fragment_refresh');
                            jQuery(document.body).trigger('added_to_cart', [res ? res.fragments : null, res ? res.cart_hash : null, $btn]);

                            // Creative Toast notification if function exists
                            var prodTitle = $btn.closest('.dakhl-qv-details').find('.dakhl-qv-title').text();
                            var prodImg = $btn.closest('.dakhl-qv-content').find('.dakhl-qv-main-img').attr('src');
                            if (typeof window.showDakhlCreativeToast === 'function') {
                                window.showDakhlCreativeToast(prodTitle, prodImg);
                            }

                            setTimeout(function() {
                                closeModal();
                            }, 1100);
                        },
                        error: function() {
                            $btn.removeClass('is-loading');
                            $btn.find('.dakhl-qv-btn-loader').hide();
                            $btn.find('.dakhl-qv-btn-text').show();
                            alert('خطا در افزودن به سبد خرید.');
                        }
                    });
                });
            };

            var runInit = function() {
                var attempts = 0;
                var tryInit = function() {
                    if (typeof Swiper !== 'undefined') {
                        initWidget();
                    } else if (attempts < 80) {
                        attempts++;
                        setTimeout(tryInit, 50);
                    }
                };
                tryInit();
            };

            jQuery(document).ready(runInit);
            jQuery(window).on('load', runInit);

            if (window.elementorFrontend && window.elementorFrontend.hooks) {
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-category-tabs-products.default', function() {
                    runInit();
                });
            }
        })();
        </script>
        <?php
    }
}
