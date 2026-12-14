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

class DakhlBrandCapsulesWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-brand-capsules';
    }

    public function get_title() {
        return __('کپسول برندهای رخسار', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-tags';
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
     * Get WooCommerce Brands taxonomy terms if available
     */
    private function get_wc_brand_options() {
        $options = ['' => __('— انتخاب دستی یا دلخواه —', 'dakhl')];
        $taxonomies = ['pwb-brand', 'yith_product_brand', 'product_brand', 'pa_brand'];
        foreach ($taxonomies as $tax) {
            if (taxonomy_exists($tax)) {
                $terms = get_terms(['taxonomy' => $tax, 'hide_empty' => false]);
                if (!is_wp_error($terms) && !empty($terms)) {
                    foreach ($terms as $t) {
                        $options[$t->term_id] = $t->name . ' (' . $t->count . ')';
                    }
                    break;
                }
            }
        }
        return $options;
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
                'label'        => __('نمایش سربرگ', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'header_title',
            [
                'label'       => __('عنوان بخش', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('محبوب‌ترین برندها', 'dakhl'),
                'condition'   => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'header_subtitle',
            [
                'label'       => __('توضیحات زیر عنوان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('خرید مستقیم از برندهای معتبر و اورجینال', 'dakhl'),
                'condition'   => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'show_see_all',
            [
                'label'        => __('نمایش لینک «مشاهده همه»', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'see_all_text',
            [
                'label'     => __('متن لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده همه برندها', 'dakhl'),
                'condition' => [
                    'show_header'  => 'yes',
                    'show_see_all' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'see_all_link',
            [
                'label'       => __('آدرس لینک مشاهده همه', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/brands',
                'default'     => ['url' => '#'],
                'condition'   => [
                    'show_header'  => 'yes',
                    'show_see_all' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: BRANDS REPEATER ==================== //
        $this->start_controls_section(
            'section_brands',
            [
                'label' => __('لیست کپسول‌های برند', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'logo',
            [
                'label'   => __('لوگوی برند', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'name',
            [
                'label'       => __('نام برند (فارسی / انگلیسی)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('برند پریمیوم', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'badge_text',
            [
                'label'       => __('متن نشان / تعداد کالا (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('مثلاً: +۱۲۰ کالا یا ویژه', 'dakhl'),
                'default'     => '',
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'       => __('لینک برند', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/brand/ardene',
                'default'     => ['url' => '#'],
            ]
        );

        $this->add_control(
            'brands_list',
            [
                'label'       => __('کپسول‌ها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    [
                        'name'       => 'Ardene',
                        'badge_text' => '+۸۵ کالا',
                    ],
                    [
                        'name'       => 'PRIME',
                        'badge_text' => '+۱۲۰ کالا',
                    ],
                    [
                        'name'       => 'CERITA',
                        'badge_text' => '+۶۰ کالا',
                    ],
                    [
                        'name'       => 'HYDRODERM',
                        'badge_text' => '+۹۵ کالا',
                    ],
                    [
                        'name'       => 'Vitalayer',
                        'badge_text' => '+۱۱۰ کالا',
                    ],
                    [
                        'name'       => 'FULICA',
                        'badge_text' => '+۷۰ کالا',
                    ],
                ],
                'title_field' => '{{{ name }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: LAYOUT SETTINGS ==================== //
        $this->start_controls_section(
            'section_layout',
            [
                'label' => __('تنظیمات نمایش و چیدمان', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'layout_type',
            [
                'label'   => __('حالت چیدمان', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'carousel' => __('اسلایدر متحرک (کاروسل لوکس)', 'dakhl'),
                    'grid'     => __('گرید شبکه‌ای ثابت (Grid)', 'dakhl'),
                ],
                'default' => 'carousel',
            ]
        );

        $this->add_responsive_control(
            'slides_to_show',
            [
                'label'   => __('تعداد کپسول در صفحه', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min'  => 2,
                        'max'  => 8,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'size' => 5.5,
                ],
                'tablet_default' => [
                    'size' => 3.5,
                ],
                'mobile_default' => [
                    'size' => 2.2,
                ],
                'condition' => ['layout_type' => 'carousel'],
            ]
        );

        $this->add_responsive_control(
            'grid_columns',
            [
                'label'   => __('تعداد ستون‌ها در گرید', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'auto' => __('خودکار (بر اساس تعداد آیتم‌ها)', 'dakhl'),
                    '2'    => '۲ ستون',
                    '3'    => '۳ ستون',
                    '4'    => '۴ ستون',
                    '5'    => '۵ ستون',
                    '6'    => '۶ ستون',
                ],
                'default'        => 'auto',
                'tablet_default' => '3',
                'mobile_default' => '2',
                'condition'      => ['layout_type' => 'grid'],
            ]
        );

        $this->add_responsive_control(
            'space_between',
            [
                'label'   => __('فاصله بین کپسول‌ها (px)', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default' => [
                    'size' => 16,
                ],
            ]
        );

        $this->add_control(
            'show_navigation',
            [
                'label'        => __('نمایش دکمه‌های ناوبری فلش', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['layout_type' => 'carousel'],
            ]
        );

        $this->add_control(
            'nav_icon_name',
            [
                'label'       => __('نام آیکون ناوبری', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'arrow-left',
                'condition'   => [
                    'layout_type'     => 'carousel',
                    'show_navigation' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: HEADER ==================== //
        $this->start_controls_section(
            'style_header_section',
            [
                'label'     => __('استایل سربرگ', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان اصلی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#18181b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bc-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bc-title',
            ]
        );

        $this->add_control(
            'subtitle_color',
            [
                'label'     => __('رنگ زیرعنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#71717a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bc-subtitle' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'subtitle_typography',
                'label'    => __('تایپوگرافی زیرعنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bc-subtitle',
            ]
        );

        $this->add_control(
            'see_all_color',
            [
                'label'     => __('رنگ لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bc-see-all' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'see_all_typography',
                'label'    => __('تایپوگرافی لینک مشاهده همه', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bc-see-all',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: CAPSULE CARD ==================== //
        $this->start_controls_section(
            'style_capsule_section',
            [
                'label' => __('استایل کپسول برند', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_bg_color',
            [
                'label'     => __('پس‌زمینه کپسول', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bc-card' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'card_hover_bg',
            [
                'label'     => __('پس‌زمینه در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bc-card:hover' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_border_radius',
            [
                'label'     => __('گردی کپسول (Border Radius)', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 10,
                        'max' => 50,
                    ],
                ],
                'default'   => [
                    'size' => 20,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bc-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('حاشیه دور کپسول', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bc-card',
                'fields_options' => [
                    'border' => [
                        'default' => 'solid',
                    ],
                    'width' => [
                        'default' => [
                            'top'      => '1',
                            'right'    => '1',
                            'bottom'   => '1',
                            'left'     => '1',
                            'isLinked' => true,
                        ],
                    ],
                    'color' => [
                        'default' => '#f1f5f9',
                    ],
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_shadow',
                'label'    => __('سایه کپسول (عادی)', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bc-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_shadow_hover',
                'label'    => __('سایه در حالت هاور', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bc-card:hover',
            ]
        );

        $this->add_responsive_control(
            'card_padding',
            [
                'label'      => __('پدینگ داخلی کپسول', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'default'    => [
                    'top'      => 18,
                    'right'    => 16,
                    'bottom'   => 18,
                    'left'     => 16,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-bc-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: LOGO & TYPOGRAPHY ==================== //
        $this->start_controls_section(
            'style_elements_section',
            [
                'label' => __('استایل لوگو، عنوان و نشان', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'logo_height',
            [
                'label'      => __('ارتفاع لوگوی برند (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 30,
                        'max' => 120,
                    ],
                ],
                'default'    => [
                    'size' => 54,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-bc-logo-wrap' => 'height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'brand_name_color',
            [
                'label'     => __('رنگ نام برند', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1f2937',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bc-name' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'brand_name_typography',
                'label'    => __('تایپوگرافی نام برند', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bc-name',
            ]
        );

        // Badge
        $this->add_control(
            'badge_heading',
            [
                'label'     => __('تنظیمات نشان / تعداد کالا', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'badge_bg_color',
            [
                'label'     => __('پس‌زمینه نشان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f8fafc',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bc-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'badge_text_color',
            [
                'label'     => __('رنگ متن نشان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#64748b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bc-badge' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'badge_typography',
                'label'    => __('تایپوگرافی نشان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bc-badge',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $brands = !empty($settings['brands_list']) ? $settings['brands_list'] : [];
        if (empty($brands)) {
            return;
        }

        $id = 'dakhl-brand-capsules-' . $this->get_id();
        $is_carousel = ($settings['layout_type'] === 'carousel');
        $show_nav = $is_carousel && ($settings['show_navigation'] === 'yes');

        // Navigation Icon SVG
        $icon_svg = '';
        if ($show_nav) {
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
        }

        $space_between = isset($settings['space_between']['size']) ? intval($settings['space_between']['size']) : 16;
        $slides_desktop = !empty($settings['slides_to_show']['size']) ? floatval($settings['slides_to_show']['size']) : 5.5;
        $slides_tablet = !empty($settings['slides_to_show_tablet']['size']) ? floatval($settings['slides_to_show_tablet']['size']) : 3.5;
        $slides_mobile = !empty($settings['slides_to_show_mobile']['size']) ? floatval($settings['slides_to_show_mobile']['size']) : 2.2;

        $swiper_settings = [
            'slidesPerView' => $slides_mobile,
            'spaceBetween'  => $space_between,
            'speed'         => 450,
            'observer'      => true,
            'observeParents'=> true,
            'breakpoints'   => [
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

        if ($show_nav) {
            $swiper_settings['navigation'] = [
                'nextEl' => '#' . $id . ' .dakhl-bc-next',
                'prevEl' => '#' . $id . ' .dakhl-bc-prev',
            ];
        }

        // Grid columns calculation
        $brands_count = count($brands);
        $grid_cols_desktop = !empty($settings['grid_columns']) ? $settings['grid_columns'] : 'auto';
        $cols_desktop = ($grid_cols_desktop === 'auto') ? min(max($brands_count, 1), 6) : intval($grid_cols_desktop);

        $grid_cols_tablet = !empty($settings['grid_columns_tablet']) ? $settings['grid_columns_tablet'] : '3';
        $cols_tablet = ($grid_cols_tablet === 'auto') ? min(max($brands_count, 1), 3) : intval($grid_cols_tablet);

        $grid_cols_mobile = !empty($settings['grid_columns_mobile']) ? $settings['grid_columns_mobile'] : '2';
        $cols_mobile = ($grid_cols_mobile === 'auto') ? 2 : intval($grid_cols_mobile);
        ?>

        <style>
            .dakhl-brand-capsules-box {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 20px 0;
            }
            .dakhl-bc-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                margin-bottom: 18px;
            }
            .dakhl-bc-title-wrap {
                display: flex;
                flex-direction: column;
            }
            .dakhl-bc-title {
                font-size: 20px;
                font-weight: 800;
                color: #18181b;
                margin: 0;
                letter-spacing: -0.5px;
            }
            .dakhl-bc-subtitle {
                font-size: 13px;
                color: #71717a;
                margin-top: 4px;
                margin-bottom: 0;
                font-weight: 500;
            }
            .dakhl-bc-see-all {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                color: var(--dakhl-primary, #0284c7);
                font-size: 14px;
                font-weight: 700;
                text-decoration: none;
                transition: all 0.2s ease;
                white-space: nowrap;
            }
            .dakhl-bc-see-all:hover {
                transform: translateX(-3px);
                color: var(--dakhl-secondary, #0369a1);
            }

            /* Bento Capsule Card */
            .dakhl-bc-card {
                background: #ffffff;
                border: 1px solid #f1f5f9;
                border-radius: 20px;
                padding: 18px 16px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                width: 100%;
                text-decoration: none;
                box-sizing: border-box;
                transition: all 0.3s cubic-bezier(0.2, 0, 0, 1);
                box-shadow: 0 2px 10px rgba(0,0,0,0.02);
                text-align: center;
                position: relative;
            }
            .dakhl-bc-card:hover {
                transform: translateY(-4px);
                box-shadow: 0 12px 30px rgba(0,0,0,0.06);
                border-color: #e2e8f0;
            }
            .dakhl-bc-logo-wrap {
                height: 54px;
                width: 100%;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-bottom: 12px;
                box-sizing: border-box;
                padding: 0 6px;
            }
            .dakhl-bc-logo-wrap img {
                max-height: 100%;
                max-width: 100%;
                width: auto;
                height: auto;
                object-fit: contain;
                display: block;
                margin: 0 auto;
                transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1), filter 0.3s ease;
            }
            .dakhl-bc-card:hover .dakhl-bc-logo-wrap img {
                transform: scale(1.08);
            }
            .dakhl-bc-name {
                font-size: 13.5px;
                font-weight: 700;
                color: #1f2937;
                margin: 0 0 6px 0;
                line-height: 1.3;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                max-width: 100%;
            }
            .dakhl-bc-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                font-size: 11px;
                font-weight: 600;
                color: #64748b;
                background: #f8fafc;
                border-radius: 20px;
                padding: 3px 8px;
                line-height: 1.2;
                border: 1px solid rgba(0,0,0,0.03);
            }

            /* Carousel Area */
            .dakhl-bc-carousel-area {
                position: relative;
                width: 100%;
            }
            .dakhl-bc-swiper {
                width: 100%;
                overflow: hidden;
                padding: 6px 0;
            }
            .dakhl-bc-swiper .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
            }

            /* Grid Area */
            .dakhl-bc-grid {
                display: grid;
                grid-template-columns: repeat(<?php echo $cols_desktop; ?>, 1fr);
                gap: <?php echo $space_between; ?>px;
                width: 100%;
                box-sizing: border-box;
            }
            @media (max-width: 1024px) {
                .dakhl-bc-grid {
                    grid-template-columns: repeat(<?php echo $cols_tablet; ?>, 1fr);
                }
            }
            @media (max-width: 640px) {
                .dakhl-bc-grid {
                    grid-template-columns: repeat(<?php echo $cols_mobile; ?>, 1fr);
                }
            }

            /* Navigation Buttons */
            .dakhl-bc-nav {
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                width: 40px;
                height: 40px;
                background: #ffffff;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                z-index: 10;
                box-shadow: 0 4px 16px rgba(0,0,0,0.12);
                transition: all 0.25s ease;
                color: #27272a;
                border: 1px solid rgba(0,0,0,0.04);
            }
            .dakhl-bc-nav:hover {
                transform: translateY(-50%) scale(1.08);
                box-shadow: 0 6px 20px rgba(0,0,0,0.18);
            }
            .dakhl-bc-nav svg {
                width: 18px;
                height: 18px;
                display: block;
            }
            .dakhl-bc-prev {
                right: -16px;
            }
            .dakhl-bc-next {
                left: -16px;
            }
            .dakhl-bc-prev svg {
                transform: scaleX(-1);
            }
            @media (max-width: 767px) {
                .dakhl-bc-nav {
                    display: none !important;
                }
            }
        </style>

        <div class="dakhl-brand-capsules-box" id="<?php echo esc_attr($id); ?>">
            
            <?php if ($settings['show_header'] === 'yes'): ?>
                <div class="dakhl-bc-header">
                    <div class="dakhl-bc-title-wrap">
                        <?php if (!empty($settings['header_title'])): ?>
                            <h3 class="dakhl-bc-title"><?php echo esc_html($settings['header_title']); ?></h3>
                        <?php endif; ?>
                        <?php if (!empty($settings['header_subtitle'])): ?>
                            <p class="dakhl-bc-subtitle"><?php echo esc_html($settings['header_subtitle']); ?></p>
                        <?php endif; ?>
                    </div>

                    <?php if ($settings['show_see_all'] === 'yes' && !empty($settings['see_all_text'])): 
                        $see_all_url = !empty($settings['see_all_link']['url']) ? $settings['see_all_link']['url'] : '#';
                    ?>
                        <a href="<?php echo esc_url($see_all_url); ?>" class="dakhl-bc-see-all">
                            <span><?php echo esc_html($settings['see_all_text']); ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($is_carousel): ?>
                <!-- Carousel Mode -->
                <div class="dakhl-bc-carousel-area">
                    <div class="swiper swiper-container dakhl-bc-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                        <div class="swiper-wrapper">
                            <?php foreach ($brands as $item): 
                                $logo_url = !empty($item['logo']['url']) ? $item['logo']['url'] : Utils::get_placeholder_image_src();
                                $brand_name = !empty($item['name']) ? $item['name'] : '';
                                $badge_text = !empty($item['badge_text']) ? $item['badge_text'] : '';
                                $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '#';
                            ?>
                                <div class="swiper-slide">
                                    <a href="<?php echo esc_url($link_url); ?>" class="dakhl-bc-card">
                                        <div class="dakhl-bc-logo-wrap">
                                            <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($brand_name); ?>" width="120" height="48" loading="lazy" decoding="async">
                                        </div>
                                        <?php if (!empty($brand_name)): ?>
                                            <span class="dakhl-bc-name"><?php echo esc_html($brand_name); ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($badge_text)): ?>
                                            <span class="dakhl-bc-badge"><?php echo esc_html($badge_text); ?></span>
                                        <?php endif; ?>
                                    </a>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <?php if ($show_nav): ?>
                        <div class="dakhl-bc-nav dakhl-bc-prev"><?php echo $icon_svg; ?></div>
                        <div class="dakhl-bc-nav dakhl-bc-next"><?php echo $icon_svg; ?></div>
                    <?php endif; ?>
                </div>

                <script>
                (function() {
                    var initBrandCapsules = function() {
                        var $wrapper = jQuery('#<?php echo esc_js($id); ?>');
                        if (!$wrapper.length) return;

                        var $swiperContainer = $wrapper.find('.dakhl-bc-swiper');
                        if (!$swiperContainer.length) return;

                        var swiperSettings = $swiperContainer.data('settings');
                        if (typeof swiperSettings === 'string') {
                            try { swiperSettings = JSON.parse(swiperSettings); } catch(e){}
                        }

                        if ($swiperContainer[0]) {
                            if ($swiperContainer[0].swiper) {
                                $swiperContainer[0].swiper.destroy(true, true);
                            }
                            new Swiper($swiperContainer[0], swiperSettings);
                        }
                    };

                    var runInit = function() {
                        var attempts = 0;
                        var tryInit = function() {
                            if (typeof Swiper !== 'undefined') {
                                initBrandCapsules();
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
                        elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-brand-capsules.default', function() {
                            runInit();
                        });
                    }
                })();
                </script>

            <?php else: ?>
                <!-- Grid Mode -->
                <div class="dakhl-bc-grid">
                    <?php foreach ($brands as $item): 
                        $logo_url = !empty($item['logo']['url']) ? $item['logo']['url'] : Utils::get_placeholder_image_src();
                        $brand_name = !empty($item['name']) ? $item['name'] : '';
                        $badge_text = !empty($item['badge_text']) ? $item['badge_text'] : '';
                        $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '#';
                    ?>
                        <a href="<?php echo esc_url($link_url); ?>" class="dakhl-bc-card">
                            <div class="dakhl-bc-logo-wrap">
                                <img src="<?php echo esc_url($logo_url); ?>" alt="<?php echo esc_attr($brand_name); ?>" width="120" height="48" loading="lazy" decoding="async">
                            </div>
                            <?php if (!empty($brand_name)): ?>
                                <span class="dakhl-bc-name"><?php echo esc_html($brand_name); ?></span>
                            <?php endif; ?>
                            <?php if (!empty($badge_text)): ?>
                                <span class="dakhl-bc-badge"><?php echo esc_html($badge_text); ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>
        <?php
    }
}
