<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Icons_Manager;
use WP_Query;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlRankedCategoryTabsWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-ranked-category-tabs';
    }

    public function get_title() {
        return __('تب‌های رتبه‌بندی محصولات (۹ عددی)', 'dakhl');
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
     * Get WooCommerce Product Categories
     */
    protected function get_product_categories() {
        $options = ['' => __('— همه محصولات (بدون دسته) —', 'dakhl')];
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
     * Convert numbers to Persian digits
     */
    protected function to_persian_num($number) {
        $en = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        $fa = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        return str_replace($en, $fa, (string)$number);
    }

    protected function register_controls() {

        // ==================== CONTENT: HEADER ==================== //
        $this->start_controls_section(
            'section_header',
            [
                'label' => __('سربرگ و تیتر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_header',
            [
                'label'        => __('نمایش سربرگ بالای بخش', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'header_icon_type',
            [
                'label'   => __('نوع آیکون سربرگ', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'smile',
                'options' => [
                    'smile'  => __('صورتک لبخند اختصاصی (مشابه طرح)', 'dakhl'),
                    'custom' => __('انتخاب آیکون سفارشی از کتابخانه', 'dakhl'),
                    'none'   => __('بدون آیکون', 'dakhl'),
                ],
                'condition' => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'header_custom_icon',
            [
                'label'       => __('آیکون سفارشی', 'dakhl'),
                'type'        => Controls_Manager::ICONS,
                'default'     => [
                    'value'   => 'fas fa-fire',
                    'library' => 'fa-solid',
                ],
                'condition'   => [
                    'show_header'      => 'yes',
                    'header_icon_type' => 'custom',
                ],
            ]
        );

        $this->add_control(
            'subtitle_text',
            [
                'label'       => __('پیش‌عنوان سربرگ', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('بر اساس مخاطبان', 'dakhl'),
                'label_block' => true,
                'condition'   => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'title_highlight',
            [
                'label'       => __('بخش رنگی (هایلایت) عنوان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('پربازدید', 'dakhl'),
                'label_block' => true,
                'condition'   => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'title_suffix',
            [
                'label'       => __('متن اصلی عنوان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('محصولات', 'dakhl'),
                'label_block' => true,
                'condition'   => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'title_tag',
            [
                'label'   => __('تگ عنوان', 'dakhl'),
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
                'condition' => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'show_divider',
            [
                'label'        => __('نمایش نوار رنگی و خط‌چین جداکننده', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['show_header' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: VIEW MORE BUTTON ==================== //
        $this->start_controls_section(
            'section_view_more',
            [
                'label' => __('دکمه مشاهده بیشتر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_view_more',
            [
                'label'        => __('نمایش دکمه مشاهده بیشتر', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'view_more_text',
            [
                'label'       => __('متن دکمه', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('مشاهده بیشتر', 'dakhl'),
                'label_block' => true,
                'condition'   => ['show_view_more' => 'yes'],
            ]
        );

        $this->add_control(
            'view_more_default_link',
            [
                'label'         => __('لینک پیش‌فرض دکمه', 'dakhl'),
                'type'          => Controls_Manager::URL,
                'placeholder'   => __('https://example.com/shop', 'dakhl'),
                'show_external' => true,
                'default'       => [
                    'url'         => '#',
                    'is_external' => false,
                    'nofollow'    => false,
                ],
                'condition'     => ['show_view_more' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: TABS REPEATER ==================== //
        $this->start_controls_section(
            'section_tabs',
            [
                'label' => __('تب‌های دسته‌بندی', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'tab_title',
            [
                'label'       => __('عنوان تب', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('کنسول ها', 'dakhl'),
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
            'orderby',
            [
                'label'   => __('مرتب‌سازی محصولات', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'popularity',
                'options' => [
                    'popularity' => __('پرفروش‌ترین (محبوب)', 'dakhl'),
                    'views'      => __('بیشترین بازدید', 'dakhl'),
                    'date'       => __('جدیدترین', 'dakhl'),
                    'rating'     => __('بالاترین امتیاز', 'dakhl'),
                    'rand'       => __('تصادفی', 'dakhl'),
                ],
            ]
        );

        $repeater->add_control(
            'custom_link',
            [
                'label'       => __('لینک اختصاصی مشاهده بیشتر این تب (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('https://example.com/category/...', 'dakhl'),
                'description' => __('در صورت خالی بودن، لینک خود دسته ووکامرس اعمال می‌شود.', 'dakhl'),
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
                        'tab_title' => __('کنسول ها', 'dakhl'),
                        'orderby'   => 'popularity',
                    ],
                    [
                        'tab_title' => __('لپ‌تاپ ها', 'dakhl'),
                        'orderby'   => 'popularity',
                    ],
                    [
                        'tab_title' => __('موبایل', 'dakhl'),
                        'orderby'   => 'popularity',
                    ],
                    [
                        'tab_title' => __('لوازم جانبی', 'dakhl'),
                        'orderby'   => 'popularity',
                    ],
                ],
                'title_field' => '{{{ tab_title }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: QUERY & CARD SETTINGS ==================== //
        $this->start_controls_section(
            'section_query_settings',
            [
                'label' => __('تنظیمات کارت و تصاویر محصولات', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'products_count',
            [
                'label'       => __('تعداد محصولات هر تب', 'dakhl'),
                'type'        => Controls_Manager::NUMBER,
                'default'     => 9,
                'min'         => 3,
                'max'         => 21,
                'step'        => 3,
                'description' => __('پیشنهاد: عدد ۹ برای تکمیل ۳ ستون ۳ ردیفه.', 'dakhl'),
            ]
        );

        $this->add_control(
            'image_fit',
            [
                'label'   => __('پر کردن کادر تصویر', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'cover',
                'options' => [
                    'cover'   => __('پر کردن کامل بدون حاشیه خالی (توصیه شده)', 'dakhl'),
                    'contain' => __('نمایش کامل با تناسب ابعاد (Contain)', 'dakhl'),
                ],
            ]
        );

        $this->add_control(
            'show_price',
            [
                'label'        => __('نمایش قیمت در سمت چپ کارت', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_discount_badge',
            [
                'label'        => __('نمایش برچسب درصد تخفیف', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['show_price' => 'yes'],
            ]
        );

        $this->add_control(
            'show_category_tag',
            [
                'label'        => __('نمایش نام دسته‌بندی بالای عنوان', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_rank',
            [
                'label'        => __('نمایش شماره رتبه (۱ تا ۹)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_accent_arc',
            [
                'label'        => __('نمایش خط قرمز تزیینی لبه قاب عکس', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'hide_out_of_stock',
            [
                'label'        => __('مخفی‌سازی کالاهای ناموجود', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: CONTAINER ==================== //
        $this->start_controls_section(
            'section_style_container',
            [
                'label' => __('باکس اصلی المان', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'container_bg',
            [
                'label'     => __('رنگ پس‌زمینه باکس اصلی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-box' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'container_border',
                'selector' => '{{WRAPPER}} .dakhl-ranked-box',
            ]
        );

        $this->add_responsive_control(
            'container_border_radius',
            [
                'label'      => __('شعاع گوشه (Border Radius)', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-box' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'container_padding',
            [
                'label'      => __('پدینگ داخلی باکس', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'container_shadow',
                'selector' => '{{WRAPPER}} .dakhl-ranked-box',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: HEADER ==================== //
        $this->start_controls_section(
            'section_style_header',
            [
                'label'     => __('سربرگ، آیکون و تیتر', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_header' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'icon_size',
            [
                'label'      => __('اندازه آیکون', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', 'rem', 'em'],
                'range'      => [
                    'px' => [
                        'min' => 12,
                        'max' => 64,
                        'step' => 1,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 24,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-icon-badge i' => 'font-size: {{SIZE}}{{UNIT}} !important;',
                    '{{WRAPPER}} .dakhl-ranked-icon-badge svg' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'icon_color',
            [
                'label'     => __('رنگ آیکون', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-icon-badge' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ranked-icon-badge i' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ranked-icon-badge svg' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ranked-icon-badge svg:not(.dakhl-smiley-svg)' => 'fill: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ranked-icon-badge svg:not(.dakhl-smiley-svg) *' => 'fill: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ranked-icon-badge .dakhl-smiley-svg' => 'stroke: {{VALUE}} !important; fill: none !important;',
                    '{{WRAPPER}} .dakhl-ranked-icon-badge .dakhl-smiley-svg *' => 'stroke: {{VALUE}} !important; fill: none !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'icon_box_size',
            [
                'label'      => __('اندازه کادر باکس آیکون', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 28,
                        'max' => 90,
                        'step' => 1,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 46,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-icon-badge' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important; min-width: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'icon_box_radius',
            [
                'label'      => __('گردی گوشه‌های باکس آیکون', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 14,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-icon-badge' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'icon_box_bg',
            [
                'label'     => __('رنگ پس‌زمینه تک‌رنگ باکس آیکون', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-icon-badge' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'     => 'icon_box_bg_custom',
                'label'    => __('گرادینت یا پس‌زمینه باکس آیکون', 'dakhl'),
                'types'    => ['classic', 'gradient'],
                'selector' => '{{WRAPPER}} .dakhl-ranked-icon-badge',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'icon_box_shadow',
                'label'    => __('سایه باکس آیکون', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ranked-icon-badge',
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'subtitle_typography',
                'label'    => __('تایپوگرافی پیش‌عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ranked-subtitle',
            ]
        );

        $this->add_control(
            'subtitle_color',
            [
                'label'     => __('رنگ متن پیش‌عنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#64748b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-subtitle' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان اصلی', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ranked-main-title',
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ متن اصلی عنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1e293b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-title-suffix' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'title_highlight_color',
            [
                'label'     => __('رنگ بخش هایلایت عنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-title-highlight' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'divider_accent_color',
            [
                'label'     => __('رنگ نوار رنگی ممتد', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-accent-bar' => 'background: {{VALUE}} !important; background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'divider_dashed_color',
            [
                'label'     => __('رنگ خط‌چین جداکننده', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#e2e8f0',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-dashed-line' => 'border-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: TABS ==================== //
        $this->start_controls_section(
            'section_style_tabs',
            [
                'label' => __('تب‌های دسته‌بندی', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'tabs_typography',
                'selector' => '{{WRAPPER}} .dakhl-ranked-tab-btn',
            ]
        );

        $this->start_controls_tabs('tabs_pill_style_tabs');

        // NORMAL TAB
        $this->start_controls_tab(
            'tab_pill_normal',
            [
                'label' => __('عادی', 'dakhl'),
            ]
        );

        $this->add_control(
            'tab_normal_text_color',
            [
                'label'     => __('رنگ متن تب عادی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#475569',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-tab-btn:not(.is-active)' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'tab_normal_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه تب عادی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'transparent',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-tab-btn:not(.is-active)' => 'background-color: {{VALUE}} !important; background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'tab_normal_border_color',
            [
                'label'     => __('رنگ کادر دور تب عادی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#e2e8f0',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-tab-btn:not(.is-active)' => 'border-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        // ACTIVE TAB
        $this->start_controls_tab(
            'tab_pill_active',
            [
                'label' => __('فعال (Active)', 'dakhl'),
            ]
        );

        $this->add_control(
            'tab_active_text_color',
            [
                'label'     => __('رنگ متن تب فعال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1f2937',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-tab-btn.is-active' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'tab_active_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه تب فعال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#fef3c7',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-tab-btn.is-active' => 'background: {{VALUE}} !important; background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'tab_active_border_color',
            [
                'label'     => __('رنگ کادر دور تب فعال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#fde68a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-tab-btn.is-active' => 'border-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->end_controls_section();

        // ==================== STYLE: PRODUCT CARDS ==================== //
        $this->start_controls_section(
            'section_style_cards',
            [
                'label' => __('کارت‌ها و گرادینت محصولات تخفیف‌دار', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'heading_sale_card_gradient',
            [
                'label' => __('کارت‌های تخفیف‌دار (بدون نیاز به هاور)', 'dakhl'),
                'type'  => Controls_Manager::HEADING,
            ]
        );

        $this->add_control(
            'sale_card_bg_start',
            [
                'label'     => __('رنگ آغازین گرادینت تخفیف‌دار', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-card.is-on-sale' => '--dakhl-sale-bg-start: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'sale_card_bg_end',
            [
                'label'     => __('رنگ انتهایی گرادینت تخفیف‌دار', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-card.is-on-sale' => '--dakhl-sale-bg-end: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'sale_card_border',
            [
                'label'     => __('رنگ کادر کارت تخفیف‌دار', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-card.is-on-sale' => 'border-color: {{VALUE}} !important; --dakhl-sale-border: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'heading_normal_card_gradient',
            [
                'label'     => __('کارت‌های عادی (بدون تخفیف)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'normal_card_bg_start',
            [
                'label'     => __('رنگ آغازین گرادینت کارت عادی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-card:not(.is-on-sale)' => '--dakhl-normal-bg-start: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'normal_card_bg_end',
            [
                'label'     => __('رنگ انتهایی گرادینت کارت عادی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f8fafc',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-card:not(.is-on-sale)' => '--dakhl-normal-bg-end: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'normal_card_border',
            [
                'label'     => __('رنگ کادر کارت عادی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#edf1f7',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-card:not(.is-on-sale)' => 'border-color: {{VALUE}} !important; --dakhl-normal-border: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_radius',
            [
                'label'      => __('شعاع گوشه کارت‌ها', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 8, 'max' => 50],
                ],
                'default'    => ['unit' => 'px', 'size' => 24],
                'separator'  => 'before',
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: IMAGE & ACCENT LINE ==================== //
        $this->start_controls_section(
            'section_style_image',
            [
                'label' => __('تصویر محصول و خط قرمز دقیق', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'frame_size',
            [
                'label'      => __('اندازه قاب مربع تصویر (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 50, 'max' => 110],
                ],
                'default'    => ['unit' => 'px', 'size' => 76],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-img-frame' => 'width: {{SIZE}}{{UNIT}}; height: {{SIZE}}{{UNIT}}; min-width: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'frame_radius',
            [
                'label'      => __('شعاع گوشه قاب عکس', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 4, 'max' => 50],
                ],
                'default'    => ['unit' => 'px', 'size' => 20],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-img-frame' => 'border-radius: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .dakhl-ranked-arc' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'frame_border_color',
            [
                'label'     => __('رنگ کادر دور قاب عکس', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#e9edf4',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-img-frame' => 'border-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'accent_arc_heading',
            [
                'label'     => __('خط قرمز تزیینی لبه راست', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'accent_arc_color',
            [
                'label'     => __('رنگ خط قرمز تزیینی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-arc' => 'border-right-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'accent_arc_width',
            [
                'label'      => __('ضخامت خط تزیینی (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => ['min' => 1, 'max' => 6],
                ],
                'default'    => ['unit' => 'px', 'size' => 3],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-arc' => 'border-right-width: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: PRICE & TOMAN BADGE ==================== //
        $this->start_controls_section(
            'section_style_price',
            [
                'label'     => __('قیمت، تخفیف و بج تومان', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_price' => 'yes'],
            ]
        );

        $this->add_control(
            'price_val_color',
            [
                'label'     => __('رنگ عدد قیمت اصلی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-price-val' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'price_val_size',
            [
                'label'      => __('سایز فونت قیمت (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => ['min' => 12, 'max' => 26],
                ],
                'default'    => ['unit' => 'px', 'size' => 17],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-price-val' => 'font-size: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'toman_icon_color',
            [
                'label'     => __('رنگ آیکون و بج تومان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-toman-icon svg path' => 'fill: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ranked-toman-icon' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ranked-toman-icon svg' => 'color: {{VALUE}} !important; fill: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'toman_icon_size',
            [
                'label'      => __('اندازه آیکون تومان (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => ['min' => 10, 'max' => 22],
                ],
                'default'    => ['unit' => 'px', 'size' => 14],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ranked-toman-icon svg' => 'width: {{SIZE}}{{UNIT}} !important; height: auto !important;',
                ],
            ]
        );

        $this->add_control(
            'price_reg_color',
            [
                'label'     => __('رنگ قیمت خط‌خورده قبلی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#94a3b8',
                'separator' => 'before',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-price-reg' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'discount_pill_bg',
            [
                'label'     => __('رنگ پس‌زمینه برچسب درصد تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-discount-pill' => 'background-color: {{VALUE}} !important; background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'discount_pill_text_color',
            [
                'label'     => __('رنگ متن درصد تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-discount-pill' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: TITLE & CATEGORY ==================== //
        $this->start_controls_section(
            'section_style_title',
            [
                'label' => __('عنوان و برچسب دسته‌بندی', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'product_title_typography',
                'selector' => '{{WRAPPER}} .dakhl-ranked-title',
            ]
        );

        $this->add_control(
            'product_title_color',
            [
                'label'     => __('رنگ عنوان محصول', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1e293b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'product_title_hover_color',
            [
                'label'     => __('رنگ عنوان در حالت هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-card:hover .dakhl-ranked-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'category_tag_color',
            [
                'label'     => __('رنگ برچسب دسته کوچک', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#94a3b8',
                'separator' => 'before',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-cat-tag' => 'color: {{VALUE}} !important;',
                ],
                'condition' => ['show_category_tag' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: RANK NUMBER ==================== //
        $this->start_controls_section(
            'section_style_rank',
            [
                'label'     => __('شماره رتبه (۱ تا ۹)', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_rank' => 'yes'],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'rank_typography',
                'selector' => '{{WRAPPER}} .dakhl-ranked-num',
            ]
        );

        $this->add_control(
            'rank_color',
            [
                'label'     => __('رنگ شماره رتبه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-num' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: MOBILE HORIZONTAL SCROLL ==================== //
        $this->start_controls_section(
            'section_style_mobile',
            [
                'label' => __('تنظیمات اسکرول موبایل', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'mobile_col_width',
            [
                'label'      => __('عرض ستون در موبایل (% یا px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['%', 'px'],
                'range'      => [
                    '%'  => ['min' => 60, 'max' => 100],
                    'px' => ['min' => 240, 'max' => 380],
                ],
                'default'    => ['unit' => '%', 'size' => 86],
                'selectors'  => [
                    '@media (max-width: 1024px)' => [
                        '{{WRAPPER}} .dakhl-ranked-col' => 'flex: 0 0 {{SIZE}}{{UNIT}}; max-width: {{SIZE}}{{UNIT}};',
                    ],
                ],
            ]
        );

        $this->add_responsive_control(
            'mobile_col_gap',
            [
                'label'      => __('فاصله ستون‌ها در اسکرول موبایل (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 6, 'max' => 30],
                ],
                'default'    => ['unit' => 'px', 'size' => 14],
                'selectors'  => [
                    '@media (max-width: 1024px)' => [
                        '{{WRAPPER}} .dakhl-ranked-grid' => 'gap: {{SIZE}}{{UNIT}};',
                    ],
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: SKELETON PRELOADER ==================== //
        $this->start_controls_section(
            'section_style_skeleton',
            [
                'label' => __('پری‌لودر و اسکلت لودینگ (Skeleton)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'skeleton_bg_overlay',
            [
                'label'     => __('رنگ پس‌زمینه لایه اسکلت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.94)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ranked-skeleton' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'skeleton_shimmer_color',
            [
                'label'     => __('رنگ شیمر متحرک اسکلت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#e2e8f0',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-sk-shimmer' => 'background: linear-gradient(90deg, #f1f5f9 25%, {{VALUE}} 50%, #f1f5f9 75%) !important; background-size: 200% 100% !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Query Products for a Specific Tab
     */
    protected function query_tab_products($tab_settings, $count, $hide_out_of_stock) {
        $cat_id  = !empty($tab_settings['category_id']) ? intval($tab_settings['category_id']) : 0;
        $orderby = !empty($tab_settings['orderby']) ? sanitize_text_field($tab_settings['orderby']) : 'popularity';

        $args = [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $count,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ];

        if ($cat_id > 0) {
            $args['tax_query'] = [
                [
                    'taxonomy' => 'product_cat',
                    'field'    => 'term_id',
                    'terms'    => $cat_id,
                ],
            ];
        }

        if ($hide_out_of_stock) {
            $args['meta_query'][] = [
                'key'     => '_stock_status',
                'value'   => 'outofstock',
                'compare' => '!=',
            ];
        }

        switch ($orderby) {
            case 'popularity':
                $args['meta_key'] = 'total_sales';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'views':
                $args['meta_key'] = 'post_views_count';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'rating':
                $args['meta_key'] = '_wc_average_rating';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'rand':
                $args['orderby'] = 'rand';
                break;
            case 'date':
            default:
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
        }

        $query = new WP_Query($args);
        $product_ids = $query->posts;
        wp_reset_postdata();

        if (empty($product_ids) && in_array($orderby, ['popularity', 'views', 'rating'])) {
            unset($args['meta_key']);
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
            $query = new WP_Query($args);
            $product_ids = $query->posts;
            wp_reset_postdata();
        }

        return $product_ids;
    }

    /**
     * Get View More URL for Tab
     */
    protected function get_tab_more_url($tab_settings, $default_url) {
        if (!empty($tab_settings['custom_link'])) {
            return esc_url($tab_settings['custom_link']);
        }

        if (!empty($tab_settings['category_id'])) {
            $term_link = get_term_link(intval($tab_settings['category_id']), 'product_cat');
            if (!is_wp_error($term_link) && !empty($term_link)) {
                return esc_url($term_link);
            }
        }

        return esc_url($default_url);
    }

    /**
     * Render widget output on frontend
     */
    protected function render() {
        if (wp_script_is('swiper-js', 'registered')) {
            wp_enqueue_script('swiper-js');
        }
        if (wp_style_is('swiper-css', 'registered')) {
            wp_enqueue_style('swiper-css');
        }
        $settings = $this->get_settings_for_display();
        $widget_id = $this->get_id();

        $tabs = !empty($settings['tabs']) ? $settings['tabs'] : [];
        if (empty($tabs)) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div style="padding:20px;text-align:center;color:#64748b;background:#f8fafc;border-radius:12px;">' . __('لطفاً حداقل یک تب دسته‌بندی در تنظیمات ویجت اضافه کنید.', 'dakhl') . '</div>';
            }
            return;
        }

        $count               = !empty($settings['products_count']) ? intval($settings['products_count']) : 9;
        $image_fit           = !empty($settings['image_fit']) ? $settings['image_fit'] : 'cover';
        $show_rank           = ($settings['show_rank'] === 'yes');
        $show_accent_arc     = ($settings['show_accent_arc'] === 'yes');
        $show_price          = ($settings['show_price'] === 'yes');
        $show_discount_badge = ($settings['show_discount_badge'] === 'yes');
        $show_category_tag   = ($settings['show_category_tag'] === 'yes');
        $hide_out_of_stock   = ($settings['hide_out_of_stock'] === 'yes');

        $default_more_link = !empty($settings['view_more_default_link']['url']) ? $settings['view_more_default_link']['url'] : '#';
        $is_external = !empty($settings['view_more_default_link']['is_external']) ? ' target="_blank"' : '';
        $is_nofollow = !empty($settings['view_more_default_link']['nofollow']) ? ' rel="nofollow"' : '';

        $first_tab_more_link = $this->get_tab_more_url($tabs[0], $default_more_link);

        // Preload tab products data
        $tab_data = [];
        foreach ($tabs as $index => $tab) {
            $product_ids = $this->query_tab_products($tab, $count, $hide_out_of_stock);
            $more_url = $this->get_tab_more_url($tab, $default_more_link);

            $cols = [
                0 => [],
                1 => [],
                2 => [],
            ];

            foreach ($product_ids as $p_index => $p_id) {
                $col_target = $p_index % 3;
                $rank = $p_index + 1;
                $cols[$col_target][] = [
                    'id'   => $p_id,
                    'rank' => $rank,
                ];
            }

            $tab_data[] = [
                'tab_id'      => 'tab_' . $widget_id . '_' . $index,
                'title'       => !empty($tab['tab_title']) ? $tab['tab_title'] : __('دسته', 'dakhl'),
                'more_url'    => $more_url,
                'columns'     => $cols,
                'total_found' => count($product_ids),
            ];
        }

        $title_tag = !empty($settings['title_tag']) ? $settings['title_tag'] : 'h3';
        ?>
        <div class="dakhl-ranked-box" id="dakhl-ranked-<?php echo esc_attr($widget_id); ?>" dir="rtl">

            <?php if ($settings['show_header'] === 'yes'): ?>
                <div class="dakhl-ranked-header">

                    <!-- Right Block: Icon & Titles & Divider -->
                    <div class="dakhl-ranked-header-meta">
                        <?php if ($settings['header_icon_type'] !== 'none'): ?>
                            <div class="dakhl-ranked-badge-wrap">
                                <div class="dakhl-ranked-icon-badge">
                                    <?php if ($settings['header_icon_type'] === 'smile'): ?>
                                        <svg class="dakhl-smiley-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                            <circle cx="12" cy="12" r="10" />
                                            <path d="M8 14s1.5 2 4 2 4-2 4-2" />
                                            <line x1="9" y1="9" x2="9.01" y2="9" />
                                            <line x1="15" y1="9" x2="15.01" y2="9" />
                                        </svg>
                                    <?php elseif (!empty($settings['header_custom_icon']['value'])): ?>
                                        <?php Icons_Manager::render_icon($settings['header_custom_icon'], ['aria-hidden' => 'true']); ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="dakhl-ranked-title-wrap">
                            <?php if (!empty($settings['subtitle_text'])): ?>
                                <span class="dakhl-ranked-subtitle"><?php echo esc_html($settings['subtitle_text']); ?></span>
                            <?php endif; ?>

                            <<?php echo esc_html($title_tag); ?> class="dakhl-ranked-main-title">
                                <?php if (!empty($settings['title_highlight'])): ?>
                                    <span class="dakhl-ranked-title-highlight"><?php echo esc_html($settings['title_highlight']); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($settings['title_suffix'])): ?>
                                    <span class="dakhl-ranked-title-suffix"><?php echo esc_html($settings['title_suffix']); ?></span>
                                <?php endif; ?>
                            </<?php echo esc_html($title_tag); ?>>
                        </div>

                        <?php if ($settings['show_divider'] === 'yes'): ?>
                            <div class="dakhl-ranked-divider">
                                <span class="dakhl-accent-bar"></span>
                                <span class="dakhl-dashed-line"></span>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Center Block: Category Tabs Pills -->
                    <div class="dakhl-ranked-tabs-bar" role="tablist">
                        <?php foreach ($tab_data as $i => $tab_item): ?>
                            <button class="dakhl-ranked-tab-btn <?php echo ($i === 0) ? 'is-active' : ''; ?>"
                                    type="button"
                                    role="tab"
                                    aria-selected="<?php echo ($i === 0) ? 'true' : 'false'; ?>"
                                    data-tab-target="<?php echo esc_attr($tab_item['tab_id']); ?>"
                                    data-more-url="<?php echo esc_url($tab_item['more_url']); ?>">
                                <?php echo esc_html($tab_item['title']); ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <!-- Left Block: View More Button -->
                    <?php if ($settings['show_view_more'] === 'yes'): ?>
                        <div class="dakhl-ranked-header-action">
                            <a class="dakhl-ranked-view-more" href="<?php echo esc_url($first_tab_more_link); ?>"<?php echo $is_external . $is_nofollow; ?>>
                                <span><?php echo esc_html(!empty($settings['view_more_text']) ? $settings['view_more_text'] : __('مشاهده بیشتر', 'dakhl')); ?></span>
                                <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="M15 18l-6-6 6-6"/>
                                </svg>
                            </a>
                        </div>
                    <?php endif; ?>

                </div>
            <?php endif; ?>

            <!-- Products Tab Panes -->
            <div class="dakhl-ranked-panes-wrap">

                <!-- Tab Switching Skeleton Preloader -->
                <div class="dakhl-ranked-skeleton" aria-hidden="true">
                    <div class="dakhl-ranked-sk-grid">
                        <?php for ($sk_c = 0; $sk_c < 3; $sk_c++): ?>
                            <div class="dakhl-ranked-sk-col">
                                <?php for ($sk_r = 0; $sk_r < 3; $sk_r++): ?>
                                    <div class="dakhl-ranked-sk-card">
                                        <div class="dakhl-sk-num dakhl-sk-shimmer"></div>
                                        <div class="dakhl-sk-img dakhl-sk-shimmer"></div>
                                        <div class="dakhl-sk-body">
                                            <div class="dakhl-sk-tag dakhl-sk-shimmer"></div>
                                            <div class="dakhl-sk-title dakhl-sk-shimmer"></div>
                                            <div class="dakhl-sk-title-sub dakhl-sk-shimmer"></div>
                                        </div>
                                        <div class="dakhl-sk-price-block">
                                            <div class="dakhl-sk-old-price dakhl-sk-shimmer"></div>
                                            <div class="dakhl-sk-price-row">
                                                <div class="dakhl-sk-price-badge dakhl-sk-shimmer"></div>
                                                <div class="dakhl-sk-price-val dakhl-sk-shimmer"></div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endfor; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <?php foreach ($tab_data as $i => $tab_item): ?>
                    <div class="dakhl-ranked-pane <?php echo ($i === 0) ? 'is-active' : ''; ?>" 
                         id="<?php echo esc_attr($tab_item['tab_id']); ?>" 
                         role="tabpanel">

                        <?php if ($tab_item['total_found'] === 0): ?>
                            <div class="dakhl-ranked-empty">
                                <?php echo __('محصولی در این دسته‌بندی یافت نشد.', 'dakhl'); ?>
                            </div>
                        <?php else: ?>
                            <div class="dakhl-ranked-slider-wrap swiper dakhl-ranked-swiper" dir="rtl">
                                <div class="dakhl-ranked-grid swiper-wrapper">
                                    <?php for ($col_idx = 0; $col_idx < 3; $col_idx++): ?>
                                        <?php 
                                        $col_products = $tab_item['columns'][$col_idx]; 
                                        if (empty($col_products)) continue;
                                        ?>
                                        <div class="dakhl-ranked-col swiper-slide" data-col="<?php echo esc_attr($col_idx); ?>">
                                            <?php foreach ($col_products as $p_info): ?>
                                            <?php
                                             $product_id = $p_info['id'];
                                             $rank_num   = $p_info['rank'];
                                             $rank_fa    = $this->to_persian_num($rank_num);

                                             $title      = get_the_title($product_id);
                                             $permalink  = get_permalink($product_id);
                                             $thumb_url  = get_the_post_thumbnail_url($product_id, 'medium');

                                             if (empty($thumb_url) && function_exists('wc_placeholder_img_src')) {
                                                 $thumb_url = wc_placeholder_img_src('medium');
                                             }

                                             $product_obj = function_exists('wc_get_product') ? wc_get_product($product_id) : null;

                                             // Price Calculation
                                             $sale = 0;
                                             $reg  = 0;
                                             if ($product_obj) {
                                                 if ($product_obj->is_type('variable')) {
                                                     $sale = (float) $product_obj->get_variation_price('min', true);
                                                     $reg  = (float) $product_obj->get_variation_regular_price('min', true);
                                                 } else {
                                                     $sale = (float) $product_obj->get_sale_price();
                                                     $reg  = (float) $product_obj->get_regular_price();
                                                     if ($reg <= 0) {
                                                         $reg = (float) $product_obj->get_price();
                                                     }
                                                 }
                                             }

                                             $is_on_sale = ($product_obj && $product_obj->is_on_sale() && $reg > 0 && $sale > 0 && $reg > $sale);
                                             $discount_percent = 0;
                                             if ($is_on_sale) {
                                                 $discount_percent = round((($reg - $sale) / $reg) * 100);
                                             }
                                             $final_price = ($is_on_sale && $sale > 0) ? $sale : $reg;

                                             // Category name
                                             $primary_cat_name = '';
                                             if ($show_category_tag) {
                                                 $cats = get_the_terms($product_id, 'product_cat');
                                                 if (!empty($cats) && !is_wp_error($cats)) {
                                                     $primary_cat_name = $cats[0]->name;
                                                 }
                                             }

                                             $on_sale_class = $is_on_sale ? 'is-on-sale' : '';
                                             ?>
                                            <a href="<?php echo esc_url($permalink); ?>" 
                                               class="dakhl-ranked-card <?php echo esc_attr($on_sale_class); ?> dakhl-rank-item-<?php echo esc_attr($rank_num); ?>" 
                                               title="<?php echo esc_attr($title); ?>">

                                                <?php if ($show_rank): ?>
                                                    <span class="dakhl-ranked-num"><?php echo esc_html($rank_fa); ?></span>
                                                <?php endif; ?>

                                                <div class="dakhl-ranked-img-frame image-fit-<?php echo esc_attr($image_fit); ?>">
                                                    <?php if ($show_accent_arc): ?>
                                                        <span class="dakhl-ranked-arc"></span>
                                                    <?php endif; ?>
                                                    <img src="<?php echo esc_url($thumb_url); ?>" 
                                                         alt="<?php echo esc_attr($title); ?>" 
                                                         loading="lazy" />
                                                </div>

                                                <div class="dakhl-ranked-content">
                                                    <?php if ($show_category_tag && !empty($primary_cat_name)): ?>
                                                        <span class="dakhl-ranked-cat-tag"><?php echo esc_html($primary_cat_name); ?></span>
                                                    <?php endif; ?>

                                                    <h4 class="dakhl-ranked-title"><?php echo esc_html($title); ?></h4>
                                                </div>

                                                <?php if ($show_price && $final_price > 0): ?>
                                                    <div class="dakhl-ranked-price-block">
                                                        <?php if ($is_on_sale && $discount_percent > 0): ?>
                                                            <div class="dakhl-ranked-price-top">
                                                                <?php if ($show_discount_badge): ?>
                                                                    <span class="dakhl-ranked-discount-pill"><?php echo esc_html($this->to_persian_num($discount_percent)); ?>٪</span>
                                                                <?php endif; ?>
                                                                <del class="dakhl-ranked-price-reg"><?php echo esc_html($this->to_persian_num(number_format($reg))); ?></del>
                                                            </div>
                                                        <?php endif; ?>

                                                        <div class="dakhl-ranked-price-bottom">
                                                            <span class="dakhl-ranked-toman-icon">
                                                                <?php 
                                                                $toman_color = !empty($settings['toman_icon_color']) ? $settings['toman_icon_color'] : '#0f172a';
                                                                if (class_exists('\Dakhl\Core\DakhlCurrency')) {
                                                                    echo \Dakhl\Core\DakhlCurrency::get_toman_svg($toman_color, 'dakhl-card-toman');
                                                                } elseif (function_exists('dakhl_toman_svg')) {
                                                                    echo dakhl_toman_svg($toman_color, 'dakhl-card-toman');
                                                                } else {
                                                                    echo '<span class="dakhl-toman-txt">تومان</span>';
                                                                }
                                                                ?>
                                                            </span>
                                                            <span class="dakhl-ranked-price-val"><?php echo esc_html($this->to_persian_num(number_format($final_price))); ?></span>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>

                                            </a>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endfor; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                    </div>
                <?php endforeach; ?>
            </div>

        </div>

        <style>
            /* Base Box & Layout */
            .dakhl-ranked-box {
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                text-align: right;
            }
            .dakhl-ranked-box * {
                box-sizing: border-box;
            }

            /* Header Section */
            .dakhl-ranked-box .dakhl-ranked-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                margin-bottom: 24px;
            }
            .dakhl-ranked-box .dakhl-ranked-header-meta {
                display: flex;
                align-items: center;
                gap: 14px;
                flex: 1;
                min-width: 0;
            }

            /* Badge & Outer Decorative Element */
            .dakhl-ranked-box .dakhl-ranked-badge-wrap {
                position: relative;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }
            .dakhl-ranked-icon-badge {
                width: 46px;
                height: 46px;
                min-width: 46px;
                border-radius: 14px;
                background: var(--dakhl-primary, linear-gradient(135deg, #0284c7 0%, #0369a1 100%));
                display: flex;
                align-items: center;
                justify-content: center;
                color: #ffffff;
                box-shadow: 0 6px 16px rgba(2, 132, 199, 0.28);
                position: relative;
                z-index: 2;
                transition: transform 0.25s ease, box-shadow 0.25s ease;
            }
            .dakhl-ranked-icon-badge:hover {
                transform: scale(1.05);
            }
            .dakhl-ranked-icon-badge i {
                font-size: 24px;
                color: inherit;
                line-height: 1;
            }
            .dakhl-ranked-icon-badge svg {
                width: 24px;
                height: 24px;
                display: block;
            }
            .dakhl-ranked-icon-badge svg:not(.dakhl-smiley-svg) {
                fill: currentColor;
            }
            .dakhl-ranked-icon-badge .dakhl-smiley-svg {
                fill: none !important;
                stroke: currentColor;
            }
            .dakhl-smiley-svg {
                width: 24px;
                height: 24px;
                stroke: currentColor;
                fill: none;
            }

            /* Title Block */
            .dakhl-ranked-box .dakhl-ranked-title-wrap {
                display: flex;
                flex-direction: column;
                justify-content: center;
                gap: 2px;
                flex-shrink: 0;
            }
            .dakhl-ranked-box .dakhl-ranked-subtitle {
                font-size: 13px;
                font-weight: 500;
                color: #64748b;
                line-height: 1.2;
            }
            .dakhl-ranked-box .dakhl-ranked-main-title {
                margin: 0;
                padding: 0;
                font-size: 22px;
                font-weight: 800;
                line-height: 1.3;
                display: flex;
                align-items: center;
                gap: 6px;
            }
            .dakhl-ranked-box .dakhl-ranked-title-highlight {
                color: var(--dakhl-primary, #0284c7);
            }
            .dakhl-ranked-box .dakhl-ranked-title-suffix {
                color: #1e293b;
            }

            /* Divider */
            .dakhl-ranked-box .dakhl-ranked-divider {
                display: flex;
                align-items: center;
                gap: 10px;
                flex: 1;
                min-width: 30px;
                margin-right: 6px;
            }
            .dakhl-ranked-box .dakhl-accent-bar {
                width: 32px;
                height: 4px;
                background: var(--dakhl-primary, #0284c7);
                border-radius: 4px;
                flex-shrink: 0;
            }
            .dakhl-ranked-box .dakhl-dashed-line {
                flex: 1;
                height: 1px;
                border-bottom: 2px dashed #e2e8f0;
            }

            /* Category Tabs Bar */
            .dakhl-ranked-box .dakhl-ranked-tabs-bar {
                display: flex;
                align-items: center;
                gap: 10px;
                flex-shrink: 0;
            }
            .dakhl-ranked-box .dakhl-ranked-tab-btn {
                background: transparent;
                border: 1px solid #e2e8f0;
                border-radius: 999px;
                padding: 9px 22px;
                font-size: 14px;
                font-weight: 600;
                color: #475569;
                cursor: pointer;
                transition: all 0.22s ease;
                white-space: nowrap;
                outline: none;
                font-family: inherit;
            }
            .dakhl-ranked-box .dakhl-ranked-tab-btn:hover:not(.is-active) {
                background-color: #f8fafc;
                border-color: #cbd5e1;
                color: #1e293b;
            }
            .dakhl-ranked-box .dakhl-ranked-tab-btn.is-active {
                background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%);
                border-color: #fde68a;
                color: #1f2937;
                font-weight: 700;
                box-shadow: 0 3px 10px rgba(253, 230, 138, 0.4);
            }

            /* View More Button */
            .dakhl-ranked-box .dakhl-ranked-header-action {
                flex-shrink: 0;
            }
            .dakhl-ranked-box .dakhl-ranked-view-more {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 6px;
                background: var(--dakhl-primary, linear-gradient(135deg, #0284c7 0%, #0369a1 100%));
                color: #ffffff;
                text-decoration: none;
                border-radius: 999px;
                padding: 10px 22px;
                font-size: 13.5px;
                font-weight: 700;
                transition: all 0.25s ease;
                box-shadow: 0 4px 14px rgba(2, 132, 199, 0.28);
            }
            .dakhl-ranked-box .dakhl-ranked-view-more:hover {
                background: var(--dakhl-secondary, linear-gradient(135deg, #0369a1 0%, #0284c7 100%));
                transform: translateY(-2px);
                box-shadow: 0 8px 20px rgba(2, 132, 199, 0.35);
            }

            /* Tab Panes & Skeleton Wrap */
            .dakhl-ranked-box .dakhl-ranked-panes-wrap {
                position: relative;
                width: 100%;
                min-height: 280px;
            }
            .dakhl-ranked-box .dakhl-ranked-pane {
                display: none;
                opacity: 0;
            }
            .dakhl-ranked-box .dakhl-ranked-pane.is-active {
                display: block;
                opacity: 1;
            }

            /* Skeleton Preloader Overlay */
            .dakhl-ranked-box .dakhl-ranked-skeleton {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                width: 100%;
                height: 100%;
                z-index: 10;
                background: rgba(255, 255, 255, 0.94);
                backdrop-filter: blur(4px);
                -webkit-backdrop-filter: blur(4px);
                border-radius: 20px;
                opacity: 0;
                visibility: hidden;
                pointer-events: none;
                transition: opacity 0.14s ease, visibility 0.14s ease;
                overflow: hidden;
            }
            .dakhl-ranked-box .dakhl-ranked-skeleton.is-active {
                opacity: 1;
                visibility: visible;
                pointer-events: auto;
            }
            .dakhl-ranked-box .dakhl-ranked-sk-grid {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 20px;
                width: 100%;
                height: 100%;
            }
            .dakhl-ranked-box .dakhl-ranked-sk-col {
                display: flex;
                flex-direction: column;
                gap: 16px;
                min-width: 0;
            }
            .dakhl-ranked-box .dakhl-ranked-sk-card {
                position: relative;
                display: flex;
                align-items: center;
                background: linear-gradient(145deg, #ffffff 0%, #f8fafc 100%);
                border: 1px solid #edf1f7;
                border-radius: 24px;
                padding: 14px 18px;
                height: 104px;
                box-sizing: border-box;
                gap: 14px;
                overflow: hidden;
                box-shadow: 0 3px 10px -3px rgba(15, 23, 42, 0.04);
            }
            .dakhl-ranked-box .dakhl-sk-shimmer {
                background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
                background-size: 200% 100%;
                animation: dakhlRankedShimmer 1.4s ease-in-out infinite;
                border-radius: 6px;
            }
            @keyframes dakhlRankedShimmer {
                0% {
                    background-position: -200% 0;
                }
                100% {
                    background-position: 200% 0;
                }
            }
            .dakhl-ranked-box .dakhl-sk-num {
                width: 22px;
                height: 28px;
                border-radius: 6px;
                margin-left: 14px;
                flex-shrink: 0;
            }
            .dakhl-ranked-box .dakhl-sk-img {
                width: 76px;
                height: 76px;
                min-width: 76px;
                border-radius: 20px;
                flex-shrink: 0;
            }
            .dakhl-ranked-box .dakhl-sk-body {
                flex: 1;
                display: flex;
                flex-direction: column;
                gap: 8px;
                min-width: 0;
            }
            .dakhl-ranked-box .dakhl-sk-tag {
                width: 48px;
                height: 14px;
                border-radius: 4px;
            }
            .dakhl-ranked-box .dakhl-sk-title {
                width: 85%;
                height: 14px;
                border-radius: 6px;
            }
            .dakhl-ranked-box .dakhl-sk-title-sub {
                width: 55%;
                height: 12px;
                border-radius: 6px;
            }
            .dakhl-ranked-box .dakhl-sk-price-block {
                margin-right: auto;
                display: flex;
                flex-direction: column;
                align-items: flex-end;
                gap: 6px;
                flex-shrink: 0;
            }
            .dakhl-ranked-box .dakhl-sk-old-price {
                width: 48px;
                height: 12px;
                border-radius: 4px;
            }
            .dakhl-ranked-box .dakhl-sk-price-row {
                display: flex;
                align-items: center;
                gap: 5px;
            }
            .dakhl-ranked-box .dakhl-sk-price-val {
                width: 54px;
                height: 18px;
                border-radius: 6px;
            }
            .dakhl-ranked-box .dakhl-sk-price-badge {
                width: 18px;
                height: 18px;
                border-radius: 4px;
            }

            /* Waterfall / Domino Animation */
            @keyframes dakhlRankedWaterfall {
                0% {
                    opacity: 0;
                    transform: translateY(22px) scale(0.96);
                }
                60% {
                    opacity: 0.95;
                }
                100% {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }

            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card,
            .dakhl-ranked-box .dakhl-ranked-col.is-cascade .dakhl-ranked-card {
                animation: dakhlRankedWaterfall 0.44s cubic-bezier(0.16, 1, 0.3, 1) both;
            }

            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card.dakhl-rank-item-1 { animation-delay: 0.03s; }
            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card.dakhl-rank-item-2 { animation-delay: 0.07s; }
            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card.dakhl-rank-item-3 { animation-delay: 0.11s; }
            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card.dakhl-rank-item-4 { animation-delay: 0.15s; }
            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card.dakhl-rank-item-5 { animation-delay: 0.19s; }
            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card.dakhl-rank-item-6 { animation-delay: 0.23s; }
            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card.dakhl-rank-item-7 { animation-delay: 0.27s; }
            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card.dakhl-rank-item-8 { animation-delay: 0.31s; }
            .dakhl-ranked-box .dakhl-ranked-pane.is-domino .dakhl-ranked-card.dakhl-rank-item-9 { animation-delay: 0.35s; }

            .dakhl-ranked-box .dakhl-ranked-col.is-cascade .dakhl-ranked-card:nth-of-type(1) { animation-delay: 0.04s; }
            .dakhl-ranked-box .dakhl-ranked-col.is-cascade .dakhl-ranked-card:nth-of-type(2) { animation-delay: 0.12s; }
            .dakhl-ranked-box .dakhl-ranked-col.is-cascade .dakhl-ranked-card:nth-of-type(3) { animation-delay: 0.20s; }
            .dakhl-ranked-box .dakhl-ranked-col.is-cascade .dakhl-ranked-card:nth-of-type(4) { animation-delay: 0.28s; }

            /* Swiper Inlined Foundation Styles */
            .dakhl-ranked-box .dakhl-ranked-slider-wrap {
                position: relative;
                width: 100%;
                overflow: hidden;
                list-style: none;
                padding: 0;
                z-index: 1;
                touch-action: pan-y;
            }
            .dakhl-ranked-box .dakhl-ranked-grid.swiper-wrapper {
                position: relative;
                width: 100%;
                height: 100%;
                z-index: 1;
                display: flex;
                transition-property: transform;
                box-sizing: content-box;
            }
            .dakhl-ranked-box .dakhl-ranked-col.swiper-slide {
                flex-shrink: 0;
                position: relative;
                display: flex;
                flex-direction: column;
                gap: 16px;
                box-sizing: border-box;
            }

            /* Product Card Base */
            .dakhl-ranked-box .dakhl-ranked-card {
                display: flex;
                align-items: center;
                background: linear-gradient(145deg, var(--dakhl-normal-bg-start, #ffffff) 0%, var(--dakhl-normal-bg-end, #f8fafc) 100%);
                border: 1px solid var(--dakhl-normal-border, #edf1f7);
                border-radius: 24px;
                padding: 14px 18px;
                text-decoration: none;
                transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
                color: inherit;
                position: relative;
                box-shadow: 0 3px 10px -3px rgba(15, 23, 42, 0.04), 0 1px 3px rgba(15, 23, 42, 0.02);
            }
            .dakhl-ranked-box .dakhl-ranked-card:hover {
                transform: translateY(-3px);
                box-shadow: 0 16px 32px -8px color-mix(in srgb, var(--dakhl-primary, #0284c7) 14%, transparent), 0 4px 12px rgba(15, 23, 42, 0.04);
            }

            /* On-Sale Card Custom Gradient (Always Active Even Without Hover) */
            .dakhl-ranked-box .dakhl-ranked-card.is-on-sale {
                background: linear-gradient(145deg, var(--dakhl-sale-bg-start, #ffffff) 0%, var(--dakhl-sale-bg-end, color-mix(in srgb, var(--dakhl-primary, #0284c7) 7%, #ffffff)) 100%);
                border-color: var(--dakhl-sale-border, color-mix(in srgb, var(--dakhl-primary, #0284c7) 22%, #e2e8f0));
                box-shadow: 0 4px 14px -3px color-mix(in srgb, var(--dakhl-primary, #0284c7) 12%, transparent), 0 1px 3px rgba(15, 23, 42, 0.02);
            }
            .dakhl-ranked-box .dakhl-ranked-card.is-on-sale:hover {
                filter: brightness(0.98);
                border-color: var(--dakhl-sale-border, color-mix(in srgb, var(--dakhl-primary, #0284c7) 42%, transparent));
                box-shadow: 0 16px 32px -8px color-mix(in srgb, var(--dakhl-primary, #0284c7) 20%, transparent), 0 4px 12px rgba(15, 23, 42, 0.04);
            }

            /* Rank Number */
            .dakhl-ranked-box .dakhl-ranked-num {
                font-size: 24px;
                font-weight: 900;
                line-height: 1;
                margin-left: 14px;
                flex-shrink: 0;
                min-width: 22px;
                text-align: center;
                color: var(--dakhl-primary, #0284c7);
            }

            /* Product Image Frame: Exact Size & Clean Overflow */
            .dakhl-ranked-box .dakhl-ranked-img-frame {
                position: relative;
                width: 76px;
                height: 76px;
                min-width: 76px;
                border-radius: 20px;
                border: 1px solid #e9edf4;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                overflow: hidden;
                padding: 0 !important;
                background-color: #f8fafc;
            }

            /* Image Completely Fills Frame */
            .dakhl-ranked-box .dakhl-ranked-img-frame img {
                width: 100% !important;
                height: 100% !important;
                display: block !important;
                transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            }
            .dakhl-ranked-box .dakhl-ranked-img-frame.image-fit-cover img {
                object-fit: cover !important;
            }
            .dakhl-ranked-box .dakhl-ranked-img-frame.image-fit-contain img {
                object-fit: contain !important;
            }
            .dakhl-ranked-box .dakhl-ranked-card:hover .dakhl-ranked-img-frame img {
                transform: scale(1.08);
            }

            /* Precise Accent Line on Right Edge of Square Frame */
            .dakhl-ranked-box .dakhl-ranked-arc {
                position: absolute;
                inset: -1px;
                border-radius: inherit;
                border: 3px solid transparent;
                border-right-color: var(--dakhl-primary, #0284c7);
                pointer-events: none;
                z-index: 3;
            }

            /* Center: Category & Title */
            .dakhl-ranked-box .dakhl-ranked-content {
                flex: 1;
                min-width: 0;
                margin-right: 14px;
                margin-left: 12px;
                display: flex;
                flex-direction: column;
                justify-content: center;
                gap: 4px;
            }

            /* Category Tag */
            .dakhl-ranked-box .dakhl-ranked-cat-tag {
                font-size: 11px;
                font-weight: 600;
                color: #94a3b8;
                line-height: 1.2;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }

            /* Product Title */
            .dakhl-ranked-box .dakhl-ranked-title {
                margin: 0;
                padding: 0;
                font-size: 13.5px;
                font-weight: 700;
                color: #1e293b;
                line-height: 1.5;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                text-overflow: ellipsis;
                transition: color 0.2s ease;
            }
            .dakhl-ranked-box .dakhl-ranked-card:hover .dakhl-ranked-title {
                color: var(--dakhl-primary, #0284c7);
            }

            /* Left Side: Modern Price & Toman Badge Block */
            .dakhl-ranked-box .dakhl-ranked-price-block {
                display: flex;
                flex-direction: column;
                align-items: flex-end;
                justify-content: center;
                direction: ltr; /* Keeps price number and badge neatly aligned on the left */
                flex-shrink: 0;
                margin-right: auto;
                margin-left: 0;
                gap: 3px;
            }

            /* Top Row: Discount Pill & Regular Price */
            .dakhl-ranked-box .dakhl-ranked-price-top {
                display: flex;
                align-items: center;
                gap: 6px;
            }
            .dakhl-ranked-box .dakhl-ranked-discount-pill {
                background-color: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                font-size: 11px;
                font-weight: 800;
                padding: 2px 7px;
                border-radius: 999px;
                line-height: 1.4;
                box-shadow: 0 2px 6px rgba(2, 132, 199, 0.25);
            }
            .dakhl-ranked-box .dakhl-ranked-price-reg {
                color: #94a3b8;
                font-size: 12px;
                font-weight: 500;
                text-decoration: line-through;
            }

            /* Bottom Row: Final Price & Toman Icon */
            .dakhl-ranked-box .dakhl-ranked-price-bottom {
                display: flex;
                align-items: center;
                gap: 5px;
            }
            .dakhl-ranked-box .dakhl-ranked-price-val {
                font-size: 17px;
                font-weight: 900;
                color: #0f172a;
                line-height: 1;
            }
            .dakhl-ranked-box .dakhl-ranked-toman-icon {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                color: #0f172a;
            }
            .dakhl-ranked-box .dakhl-ranked-toman-icon svg {
                width: 14px;
                height: auto;
                display: block;
            }
            .dakhl-ranked-box .dakhl-toman-txt {
                font-size: 11px;
                font-weight: 700;
                color: #64748b;
            }

            .dakhl-ranked-box .dakhl-ranked-empty {
                padding: 30px;
                text-align: center;
                color: #94a3b8;
                background-color: #f8fafc;
                border-radius: 16px;
                font-size: 14px;
            }

            /* Desktop Grid Mode (>= 1025px) */
            @media (min-width: 1025px) {
                .dakhl-ranked-box .dakhl-ranked-slider-wrap {
                    overflow: visible !important;
                    padding: 0 !important;
                }
                .dakhl-ranked-box .dakhl-ranked-grid.swiper-wrapper {
                    display: grid !important;
                    grid-template-columns: repeat(3, 1fr) !important;
                    gap: 20px !important;
                    transform: none !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                }
                .dakhl-ranked-box .dakhl-ranked-col.swiper-slide {
                    width: auto !important;
                    max-width: none !important;
                    min-width: 0 !important;
                    transform: none !important;
                    opacity: 1 !important;
                    flex-shrink: 1 !important;
                    margin: 0 !important;
                    z-index: auto !important;
                }
            }

            /* Tablet & Mobile Optimization (< 1025px) */
            @media (max-width: 1024px) {
                /* Edge-to-Edge: stick to edges of mobile display */
                .dakhl-ranked-box {
                    position: relative !important;
                    margin-left: calc(-50vw + 50%) !important;
                    margin-right: calc(-50vw + 50%) !important;
                    width: 100vw !important;
                    max-width: 100vw !important;
                    overflow: hidden !important;
                    box-sizing: border-box !important;
                }

                /* Mobile Header */
                .dakhl-ranked-box .dakhl-ranked-header {
                    display: grid;
                    grid-template-columns: 1fr auto;
                    grid-template-areas: 
                        "meta action"
                        "tabs tabs";
                    gap: 12px;
                    margin-bottom: 14px;
                    padding-left: 15px;
                    padding-right: 15px;
                    align-items: center;
                }
                .dakhl-ranked-box .dakhl-ranked-header-meta {
                    grid-area: meta;
                    min-width: 0;
                    overflow: hidden;
                    gap: 10px;
                }
                .dakhl-ranked-box .dakhl-ranked-divider {
                    display: none !important;
                }
                .dakhl-ranked-box .dakhl-ranked-header-action {
                    grid-area: action;
                    flex-shrink: 0;
                }
                .dakhl-ranked-box .dakhl-ranked-view-more {
                    padding: 7px 14px;
                    font-size: 11.5px;
                    gap: 4px;
                    white-space: nowrap;
                    border-radius: 999px;
                }
                .dakhl-ranked-box .dakhl-ranked-title-wrap {
                    gap: 1px;
                    min-width: 0;
                }
                .dakhl-ranked-box .dakhl-ranked-subtitle {
                    font-size: 11px;
                }
                .dakhl-ranked-box .dakhl-ranked-main-title {
                    font-size: 16px;
                    white-space: nowrap;
                    overflow: hidden;
                    text-overflow: ellipsis;
                }
                .dakhl-ranked-box .dakhl-ranked-icon-badge {
                    width: 38px;
                    height: 38px;
                    min-width: 38px;
                    border-radius: 11px;
                }
                .dakhl-ranked-box .dakhl-ranked-icon-badge svg,
                .dakhl-ranked-box .dakhl-ranked-icon-badge i {
                    width: 19px;
                    height: 19px;
                    font-size: 19px;
                }

                /* Category Tabs Bar */
                .dakhl-ranked-box .dakhl-ranked-tabs-bar {
                    grid-area: tabs;
                    width: 100%;
                    overflow-x: auto;
                    overflow-y: hidden;
                    white-space: nowrap;
                    -webkit-overflow-scrolling: touch;
                    scrollbar-width: none;
                    padding-left: 15px;
                    padding-right: 15px;
                    padding-bottom: 4px;
                    gap: 8px;
                }
                .dakhl-ranked-box .dakhl-ranked-tabs-bar::-webkit-scrollbar {
                    display: none;
                }
                .dakhl-ranked-box .dakhl-ranked-tab-btn {
                    padding: 7px 16px;
                    font-size: 12.5px;
                }

                /* Mobile Panes and Curved Revolving Slider */
                .dakhl-ranked-box .dakhl-ranked-panes-wrap {
                    position: relative;
                    width: 100%;
                    min-height: 290px;
                    overflow: visible;
                }
                .dakhl-ranked-box .dakhl-ranked-slider-wrap {
                    position: relative !important;
                    width: 100% !important;
                    overflow: visible !important;
                    padding: 16px 0 28px !important;
                    touch-action: pan-y !important;
                }
                .dakhl-ranked-box .dakhl-ranked-grid.swiper-wrapper {
                    display: flex !important;
                    flex-direction: row !important;
                    grid-template-columns: none !important;
                    gap: 0 !important;
                    height: auto !important;
                    box-sizing: content-box !important;
                    transform-style: preserve-3d;
                }
                .dakhl-ranked-box .dakhl-ranked-col.swiper-slide {
                    display: flex !important;
                    flex-direction: column !important;
                    gap: 12px !important;
                    flex-shrink: 0 !important;
                    width: 78% !important;
                    max-width: 315px !important;
                    min-width: 265px !important;
                    margin-top: 0 !important;
                    margin-bottom: 0 !important;
                    box-sizing: border-box !important;
                    transform-origin: center center !important;
                    will-change: transform, opacity;
                    backface-visibility: hidden;
                    -webkit-backface-visibility: hidden;
                }
                .dakhl-ranked-box .dakhl-ranked-card {
                    padding: 10px 14px;
                    height: 84px;
                    border-radius: 18px;
                }
                .dakhl-ranked-box .dakhl-ranked-num {
                    font-size: 18px;
                    margin-left: 8px;
                    min-width: 18px;
                }
                .dakhl-ranked-box .dakhl-ranked-img-frame {
                    width: 58px;
                    height: 58px;
                    min-width: 58px;
                    border-radius: 14px;
                }
                .dakhl-ranked-box .dakhl-ranked-content {
                    margin-right: 10px;
                    margin-left: 8px;
                    gap: 2px;
                }
                .dakhl-ranked-box .dakhl-ranked-cat-tag {
                    font-size: 10.5px;
                }
                .dakhl-ranked-box .dakhl-ranked-title {
                    font-size: 12px;
                    line-height: 1.45;
                }
                .dakhl-ranked-box .dakhl-ranked-price-val {
                    font-size: 14.5px;
                }
                .dakhl-ranked-box .dakhl-ranked-price-reg {
                    font-size: 11px;
                }
                .dakhl-ranked-box .dakhl-ranked-discount-pill {
                    font-size: 10px;
                    padding: 1px 6px;
                }
                .dakhl-ranked-box .dakhl-ranked-toman-icon svg {
                    width: 12px;
                }

                /* Skeleton Preloader Mobile */
                .dakhl-ranked-box .dakhl-ranked-sk-grid {
                    display: flex;
                    flex-direction: row;
                    justify-content: center;
                    gap: 14px;
                    overflow: hidden;
                    padding: 10px 0 20px;
                }
                .dakhl-ranked-box .dakhl-ranked-sk-col {
                    width: 82%;
                    max-width: 340px;
                    min-width: 275px;
                    flex: 0 0 82%;
                }
                .dakhl-ranked-box .dakhl-ranked-sk-card {
                    padding: 10px 12px;
                    height: 84px;
                    border-radius: 18px;
                }
                .dakhl-ranked-box .dakhl-sk-num {
                    font-size: 18px;
                    margin-left: 8px;
                }
                .dakhl-ranked-box .dakhl-sk-img {
                    width: 58px;
                    height: 58px;
                    min-width: 58px;
                    border-radius: 14px;
                }
                .dakhl-ranked-box .dakhl-sk-title {
                    height: 12px;
                }
                .dakhl-ranked-box .dakhl-sk-price-val {
                    height: 15px;
                    width: 46px;
                }
            }
        </style>

        <script>
            (function($) {
                var initRankedWidget = function($scope) {
                    var $widget = ($scope && $scope.length) ? $scope.find('.dakhl-ranked-box') : $('#dakhl-ranked-<?php echo esc_attr($widget_id); ?>');
                    if (!$widget.length) {
                        $widget = $('#dakhl-ranked-<?php echo esc_attr($widget_id); ?>');
                    }
                    if (!$widget.length) return;

                    var $skeleton = $widget.find('.dakhl-ranked-skeleton');
                    var switchTimeout = null;
                    var dominoTimeout = null;

                    var getSwiperConstructor = function() {
                        if (typeof window.Swiper !== 'undefined') {
                            return window.Swiper;
                        }
                        return null;
                    };

                    var applyCurvedTransforms = function(s) {
                        if (!s || !s.slides || !s.slides.length) return;
                        for (var i = 0; i < s.slides.length; i++) {
                            var slide = s.slides[i];
                            var progress = slide.progress;
                            if (typeof progress === 'undefined' || isNaN(progress)) continue;

                            // Clamp progress between -2.5 and 2.5
                            var clamped = Math.max(Math.min(progress, 2.5), -2.5);
                            var absP = Math.abs(clamped);

                            // Curved rotation and drop elevation around circular table:
                            // At center (clamped = 0): rotate 0deg, translateY 0, scale 1, opacity 1
                            // At sides: tilt along circle tangent, drop 12px, scale 0.95, opacity 0.82
                            var rotate = clamped * 6.2;
                            var translateY = absP * 12;
                            var scale = 1 - Math.min(absP * 0.05, 0.12);
                            var opacity = 1 - Math.min(absP * 0.18, 0.35);
                            var zIndex = Math.max(20 - Math.round(absP * 5), 1);

                            slide.style.transform = 'translateY(' + translateY.toFixed(2) + 'px) rotate(' + rotate.toFixed(2) + 'deg) scale(' + scale.toFixed(3) + ')';
                            slide.style.opacity = opacity.toFixed(2);
                            slide.style.zIndex = zIndex;
                        }
                    };

                    var resetSlideTransforms = function($target) {
                        $target.find('.dakhl-ranked-col.swiper-slide').each(function() {
                            this.style.transform = '';
                            this.style.opacity = '';
                            this.style.transition = '';
                            this.style.zIndex = '';
                            this.classList.remove('is-cascade');
                        });
                    };

                    var initSwiperSlider = function($pane) {
                        if ($(window).width() > 1024) {
                            resetSlideTransforms($pane);
                            return null;
                        }

                        var $swiperEl = $pane.find('.dakhl-ranked-swiper');
                        if (!$swiperEl.length) return null;

                        var el = $swiperEl[0];

                        var totalSlides = $swiperEl.find('.dakhl-ranked-col.swiper-slide:not(.swiper-slide-duplicate)').length;
                        var enableLoop = totalSlides >= 3;

                        var cascadeTimer = null;
                        var triggerCascadeAnimation = function(s) {
                            if (!s || !s.slides || !s.slides.length) return;
                            var activeSlide = s.slides[s.activeIndex];
                            if (!activeSlide) return;

                            if (cascadeTimer) clearTimeout(cascadeTimer);

                            for (var i = 0; i < s.slides.length; i++) {
                                s.slides[i].classList.remove('is-cascade');
                            }

                            // Force layout reflow on active slide to re-trigger CSS keyframe cascade
                            void activeSlide.offsetWidth;

                            activeSlide.classList.add('is-cascade');

                            cascadeTimer = setTimeout(function() {
                                if (activeSlide) {
                                    activeSlide.classList.remove('is-cascade');
                                }
                            }, 750);
                        };

                        var snapToCenter = function(inst) {
                            if (!inst || inst.destroyed) return;
                            inst.update();
                            if (enableLoop && typeof inst.slideToLoop === 'function') {
                                inst.slideToLoop(0, 0, false);
                            } else if (typeof inst.slideTo === 'function') {
                                inst.slideTo(0, 0, false);
                            }
                            applyCurvedTransforms(inst);
                        };

                        // If already initialized on this element, update layout and snap to center
                        if (el.swiper && typeof el.swiper.update === 'function') {
                            snapToCenter(el.swiper);
                            return el.swiper;
                        }

                        var swiperOptions = {
                            slidesPerView: 'auto',
                            centeredSlides: true,
                            centeredSlidesBounds: false,
                            spaceBetween: 14,
                            loop: enableLoop,
                            loopedSlides: enableLoop ? 3 : 1,
                            initialSlide: 0,
                            normalizeSlideIndex: true,
                            watchSlidesProgress: true,
                            speed: 380,
                            grabCursor: true,
                            resistanceRatio: 0.85,
                            slideToClickedSlide: true,
                            observer: true,
                            observeParents: true,
                            on: {
                                init: function(s) {
                                    applyCurvedTransforms(s);
                                    if (enableLoop && typeof s.slideToLoop === 'function') {
                                        s.slideToLoop(0, 0, false);
                                    }
                                    triggerCascadeAnimation(s);
                                },
                                setTranslate: function(s) {
                                    applyCurvedTransforms(s);
                                },
                                setTransition: function(s, duration) {
                                    for (var i = 0; i < s.slides.length; i++) {
                                        s.slides[i].style.transition = duration > 0 ? (duration + 'ms cubic-bezier(0.25, 1, 0.5, 1)') : '';
                                    }
                                },
                                transitionEnd: function(s) {
                                    for (var i = 0; i < s.slides.length; i++) {
                                        s.slides[i].style.transition = '';
                                    }
                                },
                                slideChangeTransitionStart: function(s) {
                                    triggerCascadeAnimation(s);
                                }
                            }
                        };

                        var SwiperClass = getSwiperConstructor();
                        var swiperInstance = null;
                        if (SwiperClass) {
                            if (el.swiper && typeof el.swiper.destroy === 'function') {
                                el.swiper.destroy(true, true);
                            }
                            swiperInstance = new SwiperClass(el, swiperOptions);
                            snapToCenter(swiperInstance);
                            requestAnimationFrame(function() { snapToCenter(swiperInstance); });
                            setTimeout(function() { snapToCenter(swiperInstance); }, 60);
                            setTimeout(function() { snapToCenter(swiperInstance); }, 200);
                            setTimeout(function() { snapToCenter(swiperInstance); }, 450);
                            return swiperInstance;
                        } else if (window.elementorFrontend && window.elementorFrontend.utils && window.elementorFrontend.utils.swiper) {
                            new window.elementorFrontend.utils.swiper(el, swiperOptions).then(function(inst) {
                                snapToCenter(inst);
                                requestAnimationFrame(function() { snapToCenter(inst); });
                                setTimeout(function() { snapToCenter(inst); }, 60);
                                setTimeout(function() { snapToCenter(inst); }, 200);
                                setTimeout(function() { snapToCenter(inst); }, 450);
                            });
                        }

                        return null;
                    };

                    var updateResponsiveMode = function() {
                        var isMobile = $(window).width() <= 1024;
                        var $activePane = $widget.find('.dakhl-ranked-pane.is-active');
                        if (isMobile) {
                            if ($activePane.length) {
                                initSwiperSlider($activePane);
                            }
                        } else {
                            $widget.find('.dakhl-ranked-swiper').each(function() {
                                if (this.swiper && typeof this.swiper.destroy === 'function') {
                                    this.swiper.destroy(true, true);
                                }
                            });
                            resetSlideTransforms($widget);
                        }
                    };

                    // Initial state
                    var $initialPane = $widget.find('.dakhl-ranked-pane.is-active');
                    if ($initialPane.length) {
                        if ($(window).width() <= 1024) {
                            initSwiperSlider($initialPane);
                            setTimeout(function() {
                                initSwiperSlider($initialPane);
                            }, 60);
                            setTimeout(function() {
                                initSwiperSlider($initialPane);
                            }, 200);
                            setTimeout(function() {
                                initSwiperSlider($initialPane);
                            }, 450);
                        }
                        if ($initialPane[0]) void $initialPane[0].offsetWidth;
                        $initialPane.addClass('is-domino');
                        setTimeout(function() {
                            $initialPane.removeClass('is-domino');
                        }, 900);
                    }

                    // Window resize listener
                    $(window).off('resize.dakhlRanked_' + '<?php echo esc_attr($widget_id); ?>').on('resize.dakhlRanked_' + '<?php echo esc_attr($widget_id); ?>', function() {
                        clearTimeout(window['dakhlRankedTimer_' + '<?php echo esc_attr($widget_id); ?>']);
                        window['dakhlRankedTimer_' + '<?php echo esc_attr($widget_id); ?>'] = setTimeout(updateResponsiveMode, 150);
                    });

                    // Tab switching
                    $widget.off('click.dakhlRankedTab', '.dakhl-ranked-tab-btn').on('click.dakhlRankedTab', '.dakhl-ranked-tab-btn', function(e) {
                        e.preventDefault();
                        var $btn = $(this);
                        if ($btn.hasClass('is-active')) return;

                        var targetPaneId = $btn.attr('data-tab-target');
                        var moreUrl = $btn.attr('data-more-url');
                        var $container = $btn.closest('.dakhl-ranked-box');
                        var $targetPane = $container.find('#' + targetPaneId);

                        // Clear pending transitions
                        if (switchTimeout) clearTimeout(switchTimeout);
                        if (dominoTimeout) clearTimeout(dominoTimeout);

                        // Switch Active Tab Button
                        $container.find('.dakhl-ranked-tab-btn').removeClass('is-active').attr('aria-selected', 'false');
                        $btn.addClass('is-active').attr('aria-selected', 'true');

                        // Update More Button URL
                        if (moreUrl) {
                            $container.find('.dakhl-ranked-view-more').attr('href', moreUrl);
                        }

                        // Show Skeleton Preloader
                        $skeleton.addClass('is-active');

                        // Smooth transition to target category
                        switchTimeout = setTimeout(function() {
                            $skeleton.removeClass('is-active');
                            $container.find('.dakhl-ranked-pane').removeClass('is-active is-domino');

                            if ($targetPane.length) {
                                $targetPane.addClass('is-active');
                                if ($targetPane[0]) void $targetPane[0].offsetWidth;
                                $targetPane.addClass('is-domino');

                                if ($(window).width() <= 1024) {
                                    initSwiperSlider($targetPane);
                                    setTimeout(function() {
                                        initSwiperSlider($targetPane);
                                    }, 60);
                                    setTimeout(function() {
                                        initSwiperSlider($targetPane);
                                    }, 200);
                                }

                                dominoTimeout = setTimeout(function() {
                                    $targetPane.removeClass('is-domino');
                                }, 900);
                            }
                        }, 180);
                    });
                };

                $(document).ready(function() {
                    initRankedWidget($('#dakhl-ranked-<?php echo esc_attr($widget_id); ?>'));
                });

                if (window.elementorFrontend && window.elementorFrontend.hooks) {
                    window.elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-ranked-category-tabs.default', function($scope) {
                        initRankedWidget($scope);
                    });
                }
            })(jQuery);
        </script>
        <?php
    }
}
