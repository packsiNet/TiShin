<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use WP_Query;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlMultiRowProductsWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-multi-row-products';
    }

    public function get_title() {
        return __('اسلایدر ۳ ردیفه', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-gallery-grid';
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

    protected function get_product_categories() {
        $categories = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => true,
        ]);
        
        $options = [];
        if (!is_wp_error($categories) && !empty($categories)) {
            foreach ($categories as $category) {
                $options[$category->term_id] = $category->name;
            }
        }
        return $options;
    }

    protected function to_persian_num($number) {
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return str_replace($en, $fa, (string)$number);
    }

    protected function register_controls() {

        // ==================== CONTENT: HEADER ==================== //
        $this->start_controls_section(
            'header_section',
            [
                'label' => __('سربرگ و عنوان', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'title',
            [
                'label'   => __('عنوان بخش', 'dakhl'),
                'type'    => Controls_Manager::TEXT,
                'default' => __('پرفروش‌ترین کالاها', 'dakhl'),
            ]
        );

        $this->add_control(
            'show_view_all',
            [
                'label'        => __('نمایش دکمه «مشاهده همه»', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'view_all_text',
            [
                'label'     => __('متن لینک', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده همه', 'dakhl'),
                'condition' => [
                    'show_view_all' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'view_all_link',
            [
                'label'       => __('لینک مشاهده همه', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => __('https://your-shop.com/shop', 'dakhl'),
                'default'     => [
                    'url'         => '',
                    'is_external' => false,
                    'nofollow'    => false,
                ],
                'condition' => [
                    'show_view_all' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: QUERY ==================== //
        $this->start_controls_section(
            'query_section',
            [
                'label' => __('کوئری و فیلتر محصولات', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'product_source',
            [
                'label'   => __('منبع محصولات', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'bestselling',
                'options' => [
                    'bestselling' => __('پرفروش‌ترین‌ها (بر اساس آمار فروش)', 'dakhl'),
                    'latest'      => __('جدیدترین محصولات', 'dakhl'),
                    'top_rated'   => __('محبوب‌ترین / بالاترین امتیاز', 'dakhl'),
                    'on_sale'     => __('محصولات تخفیف‌دار و ویژه', 'dakhl'),
                    'featured'    => __('محصولات ستاره‌دار / ویژه', 'dakhl'),
                    'category'    => __('بر اساس دسته‌بندی خاص', 'dakhl'),
                ],
            ]
        );

        $this->add_control(
            'categories',
            [
                'label'       => __('انتخاب دسته‌بندی‌ها', 'dakhl'),
                'type'        => Controls_Manager::SELECT2,
                'multiple'    => true,
                'options'     => $this->get_product_categories(),
                'label_block' => true,
                'condition'   => [
                    'product_source' => 'category',
                ],
            ]
        );

        $this->add_control(
            'posts_per_page',
            [
                'label'   => __('تعداد کل محصولات', 'dakhl'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 15,
                'min'     => 6,
                'max'     => 45,
                'step'    => 3,
                'description' => __('پیشنهاد: مضربی از ۳ (مثلاً ۱۲، ۱۵، ۱۸ یا ۲۱ کالا)', 'dakhl'),
            ]
        );

        $this->add_control(
            'rows_count',
            [
                'label'   => __('تعداد ردیف در هر ستون', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => '3',
                'options' => [
                    '2' => __('۲ ردیف', 'dakhl'),
                    '3' => __('۳ ردیف (استاندارد)', 'dakhl'),
                    '4' => __('۴ ردیف', 'dakhl'),
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: SLIDER SETTINGS ==================== //
        $this->start_controls_section(
            'slider_settings_section',
            [
                'label' => __('تنظیمات اسلایدر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'autoplay',
            [
                'label'        => __('پخش خودکار (Autoplay)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('فعال', 'dakhl'),
                'label_off'    => __('غیرفعال', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->add_control(
            'autoplay_speed',
            [
                'label'     => __('زمان توقف (میلی‌ثانیه)', 'dakhl'),
                'type'      => Controls_Manager::NUMBER,
                'default'   => 4000,
                'min'       => 1500,
                'max'       => 10000,
                'step'      => 500,
                'condition' => [
                    'autoplay' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'show_arrows',
            [
                'label'        => __('نمایش فلش‌های ناوبری', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: MOBILE & LAYOUT ==================== //
        $this->start_controls_section(
            'section_mobile_layout',
            [
                'label' => __('تنظیمات نمایش موبایل', 'dakhl'),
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
                    '{{WRAPPER}} .dakhl-multi-row-box.is-edge-to-edge, {{WRAPPER}} .is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important; border-radius: 0 !important; max-width: unset !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: CONTAINER ==================== //
        $this->start_controls_section(
            'container_style_section',
            [
                'label' => __('باکس اصلی ویجت', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'container_bg',
            [
                'label'     => __('رنگ پس‌زمینه باکس', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-multi-row-box' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'container_border',
                'selector' => '{{WRAPPER}} .dakhl-multi-row-box',
                'fields_options' => [
                    'border' => [
                        'default' => 'solid',
                    ],
                    'width' => [
                        'default' => [
                            'top'    => '1',
                            'right'  => '1',
                            'bottom' => '1',
                            'left'   => '1',
                            'unit'   => 'px',
                        ],
                    ],
                    'color' => [
                        'default' => '#f1f2f4',
                    ],
                ],
            ]
        );

        $this->add_responsive_control(
            'container_radius',
            [
                'label'      => __('گردی گوشه‌ها', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => '16',
                    'right'    => '16',
                    'bottom'   => '16',
                    'left'     => '16',
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-multi-row-box' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'container_padding',
            [
                'label'      => __('پدینگ داخلی', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'default'    => [
                    'top'      => '20',
                    'right'    => '20',
                    'bottom'   => '20',
                    'left'     => '20',
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-multi-row-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'container_shadow',
                'selector' => '{{WRAPPER}} .dakhl-multi-row-box',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: HEADER ==================== //
        $this->start_controls_section(
            'header_style_section',
            [
                'label' => __('طراحی سربرگ', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0c0c0c',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mr-header-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'selector' => '{{WRAPPER}} .dakhl-mr-header-title',
            ]
        );

        $this->add_control(
            'view_all_color',
            [
                'label'     => __('رنگ لینک «مشاهده همه»', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#19bfd3',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mr-view-all' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-mr-view-all span' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-mr-view-all svg' => 'stroke: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: RANK BADGE ==================== //
        $this->start_controls_section(
            'rank_style_section',
            [
                'label' => __('نشان رتبه (شماره کالاها)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'rank_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه نشان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mr-rank' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'rank_text_color',
            [
                'label'     => __('رنگ عدد', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mr-rank' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'rank_size',
            [
                'label'      => __('اندازه دایره رتبه', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min'  => 16,
                        'max'  => 36,
                        'step' => 1,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 20,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mr-rank' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important; min-width: {{SIZE}}{{UNIT}} !important; font-size: calc({{SIZE}}{{UNIT}} * 0.55) !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: PRODUCT ITEMS ==================== //
        $this->start_controls_section(
            'product_item_style_section',
            [
                'label' => __('کارت محصولات', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'image_size',
            [
                'label'      => __('اندازه تصویر محصول', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min'  => 50,
                        'max'  => 120,
                        'step' => 2,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 84,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mr-img-wrap' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important; min-width: {{SIZE}}{{UNIT}} !important; max-width: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'product_title_color',
            [
                'label'     => __('رنگ عنوان محصول', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#3f4064',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mr-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'product_title_hover_color',
            [
                'label'     => __('رنگ عنوان محصول در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#19bfd3',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mr-item:hover .dakhl-mr-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'product_title_typography',
                'selector' => '{{WRAPPER}} .dakhl-mr-title',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $id = 'dakhl-mr-' . $this->get_id();

        // 1. Build Query
        $source = !empty($settings['product_source']) ? $settings['product_source'] : 'bestselling';
        $count  = !empty($settings['posts_per_page']) ? intval($settings['posts_per_page']) : 15;
        $rows_per_col = !empty($settings['rows_count']) ? intval($settings['rows_count']) : 3;

        $args = [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $count,
            'fields'         => 'ids',
            'no_found_rows'  => true,
        ];

        switch ($source) {
            case 'bestselling':
                $args['meta_key'] = 'total_sales';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'latest':
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
            case 'top_rated':
                $args['meta_key'] = '_wc_average_rating';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'on_sale':
                $args['post__in'] = array_merge([0], wc_get_product_ids_on_sale());
                break;
            case 'featured':
                $args['tax_query'][] = [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'name',
                    'terms'    => 'featured',
                    'operator' => 'IN',
                ];
                break;
            case 'category':
                if (!empty($settings['categories'])) {
                    $args['tax_query'][] = [
                        'taxonomy' => 'product_cat',
                        'field'    => 'term_id',
                        'terms'    => $settings['categories'],
                        'operator' => 'IN',
                    ];
                }
                break;
        }

        $query = new WP_Query($args);
        $product_ids = $query->posts;
        wp_reset_postdata();

        if (empty($product_ids)) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div style="padding: 20px; text-align: center; color: #64748b; background: #f8fafc; border-radius: 12px;">محصولی برای نمایش یافت نشد. لطفاً تنظیمات کوئری را بررسی کنید.</div>';
            }
            return;
        }

        // Chunk products into columns of 3 (or $rows_per_col)
        $columns = array_chunk($product_ids, $rows_per_col);

        // Slider config
        $is_autoplay = ($settings['autoplay'] === 'yes');
        $autoplay_speed = !empty($settings['autoplay_speed']) ? intval($settings['autoplay_speed']) : 4000;

        $swiper_settings = [
            'direction'     => 'horizontal',
            'slidesPerView' => 1.15,
            'spaceBetween'  => 12,
            'grabCursor'    => true,
            'rtl'           => true,
            'breakpoints'   => [
                576 => [
                    'slidesPerView' => 1.8,
                    'spaceBetween'  => 16,
                ],
                768 => [
                    'slidesPerView' => 2.3,
                    'spaceBetween'  => 16,
                ],
                992 => [
                    'slidesPerView' => 3.2,
                    'spaceBetween'  => 20,
                ],
                1200 => [
                    'slidesPerView' => 4,
                    'spaceBetween'  => 24,
                ],
            ],
        ];

        if ($is_autoplay) {
            $swiper_settings['autoplay'] = [
                'delay'                => $autoplay_speed,
                'disableOnInteraction' => false,
                'pauseOnMouseEnter'    => true,
            ];
        }

        if ($settings['show_arrows'] === 'yes') {
            $swiper_settings['navigation'] = [
                'nextEl' => '#' . $id . ' .dakhl-mr-btn-next',
                'prevEl' => '#' . $id . ' .dakhl-mr-btn-prev',
            ];
        }

        $box_classes = ['dakhl-multi-row-box'];
        $bleed_size = (isset($settings['edge_margin_bleed']['size']) && $settings['edge_margin_bleed']['size'] !== '') ? intval($settings['edge_margin_bleed']['size']) : 15;
        if (isset($settings['edge_to_edge']) && $settings['edge_to_edge'] === 'yes') {
            $box_classes[] = 'is-edge-to-edge';
        }
        ?>

        <style>
            .dakhl-multi-row-box {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                user-select: none;
                -webkit-user-select: none;
                overflow: hidden;
            }

            .dakhl-multi-row-box.is-edge-to-edge {
                margin-left: -<?php echo $bleed_size; ?>px !important;
                margin-right: -<?php echo $bleed_size; ?>px !important;
                width: calc(100% + <?php echo ($bleed_size * 2); ?>px) !important;
                border-radius: 0 !important;
                max-width: unset !important;
            }

            /* Header Bar */
            .dakhl-multi-row-box .dakhl-mr-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 20px;
                padding-bottom: 12px;
                border-bottom: 1px solid #f2f2f2;
            }
            .dakhl-multi-row-box .dakhl-mr-header-right {
                display: flex;
                align-items: center;
                gap: 8px;
            }
            .dakhl-multi-row-box .dakhl-mr-header-title {
                font-size: 18px;
                font-weight: 800;
                margin: 0;
                line-height: 1.3;
            }
            .dakhl-multi-row-box .dakhl-mr-view-all {
                display: inline-flex;
                align-items: center;
                gap: 4px;
                font-size: 13px;
                font-weight: 700;
                text-decoration: none;
                transition: opacity 0.2s ease;
            }
            .dakhl-multi-row-box .dakhl-mr-view-all:hover {
                opacity: 0.8;
            }
            .dakhl-multi-row-box .dakhl-mr-view-all svg {
                width: 14px;
                height: 14px;
                stroke: currentColor;
                transition: transform 0.2s ease;
            }
            .dakhl-multi-row-box .dakhl-mr-view-all:hover svg {
                transform: translateX(-3px);
            }

            /* Swiper Track */
            .dakhl-multi-row-box .dakhl-mr-swiper {
                width: 100%;
                overflow: hidden;
                position: relative;
            }

            /* Column Slide (containing 3 items stacked) */
            .dakhl-multi-row-box .dakhl-mr-column {
                display: flex !important;
                flex-direction: column !important;
                gap: 16px !important;
                height: auto !important;
                box-sizing: border-box;
            }

            /* Single Product Row Item */
            .dakhl-multi-row-box .dakhl-mr-item {
                display: flex !important;
                flex-direction: row !important;
                align-items: center !important;
                gap: 12px !important;
                text-decoration: none !important;
                box-sizing: border-box !important;
                padding: 8px 0 !important;
                border-bottom: 1px solid #f6f6f6;
                transition: transform 0.2s ease;
                direction: rtl !important;
                text-align: right !important;
            }
            .dakhl-multi-row-box .dakhl-mr-item:last-child {
                border-bottom: none;
            }
            .dakhl-multi-row-box .dakhl-mr-item:hover {
                transform: translateX(-3px);
            }

            /* Product Image */
            .dakhl-multi-row-box .dakhl-mr-img-wrap {
                width: 84px;
                height: 84px;
                min-width: 84px;
                max-width: 84px;
                border-radius: 12px;
                overflow: hidden;
                background: #fbfbfb;
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }
            .dakhl-multi-row-box .dakhl-mr-img-wrap img {
                width: 100%;
                height: 100%;
                object-fit: contain;
                display: block;
                transition: transform 0.3s ease;
            }
            .dakhl-multi-row-box .dakhl-mr-item:hover .dakhl-mr-img-wrap img {
                transform: scale(1.06);
            }

            /* Product Info & Floating Rank Badge */
            .dakhl-multi-row-box .dakhl-mr-info {
                flex: 1;
                min-width: 0;
                text-align: right !important;
                direction: rtl !important;
            }

            .dakhl-multi-row-box .dakhl-mr-title {
                font-size: 12px;
                font-weight: 500;
                margin: 0;
                line-height: 24px !important;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                text-overflow: ellipsis;
                transition: color 0.2s ease;
                text-align: right !important;
                direction: rtl !important;
            }

            .dakhl-multi-row-box .dakhl-mr-rank {
                float: right;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 20px;
                height: 20px;
                min-width: 20px;
                border-radius: 50%;
                background-color: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                font-size: 11.5px;
                font-weight: 800;
                line-height: 1;
                margin-left: 6px;
                margin-right: 0;
                margin-top: 2px;
                margin-bottom: 0px;
                box-shadow: 0 2px 5px rgba(0, 0, 0, 0.12);
            }

            /* Navigation Buttons */
            .dakhl-multi-row-box .dakhl-mr-nav-btn {
                position: absolute;
                top: 55%;
                transform: translateY(-50%);
                width: 38px;
                height: 38px;
                border-radius: 50%;
                background: #ffffff;
                border: 1px solid #e2e8f0;
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.08);
                display: flex;
                align-items: center;
                justify-content: center;
                z-index: 10;
                cursor: pointer;
                transition: all 0.25s ease;
            }
            .dakhl-multi-row-box .dakhl-mr-nav-btn:hover {
                background: #f8fafc;
                box-shadow: 0 6px 18px rgba(0, 0, 0, 0.14);
                transform: translateY(-50%) scale(1.05);
            }
            .dakhl-multi-row-box .dakhl-mr-btn-prev {
                right: -6px;
            }
            .dakhl-multi-row-box .dakhl-mr-btn-next {
                left: -6px;
            }
            .dakhl-multi-row-box .dakhl-mr-nav-btn svg {
                width: 18px;
                height: 18px;
                stroke: #334155;
            }
            .dakhl-multi-row-box .dakhl-mr-nav-btn.swiper-button-disabled {
                opacity: 0;
                pointer-events: none;
            }

            @media (max-width: 767px) {
                .dakhl-multi-row-box .dakhl-mr-nav-btn {
                    display: none !important;
                }
                .dakhl-multi-row-box .dakhl-mr-img-wrap {
                    width: 70px;
                    height: 70px;
                    min-width: 70px;
                    max-width: 70px;
                }
                .dakhl-multi-row-box .dakhl-mr-title {
                    font-size: 11.5px;
                    line-height: 22px !important;
                }
                .dakhl-multi-row-box .dakhl-mr-rank {
                    width: 18px;
                    height: 18px;
                    min-width: 18px;
                    font-size: 10.5px;
                    margin-top: 2px;
                    margin-bottom: 0px;
                }
            }
        </style>

        <div class="<?php echo esc_attr(implode(' ', $box_classes)); ?>" id="<?php echo esc_attr($id); ?>" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
            
            <!-- Header Bar -->
            <div class="dakhl-mr-header">
                <div class="dakhl-mr-header-right">
                    <h2 class="dakhl-mr-header-title"><?php echo esc_html($settings['title']); ?></h2>
                </div>
                <?php if ($settings['show_view_all'] === 'yes' && !empty($settings['view_all_link']['url'])): ?>
                    <a href="<?php echo esc_url($settings['view_all_link']['url']); ?>" class="dakhl-mr-view-all" <?php echo (!empty($settings['view_all_link']['is_external']) ? ' target="_blank"' : ''); ?>>
                        <span><?php echo esc_html($settings['view_all_text']); ?></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 18 9 12 15 6"></polyline>
                        </svg>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Swiper Multi-Row Carousel -->
            <div class="swiper dakhl-mr-swiper" dir="rtl">
                <div class="swiper-wrapper">
                    <?php 
                    $rank = 1;
                    foreach ($columns as $column_products): 
                    ?>
                        <div class="swiper-slide dakhl-mr-column">
                            <?php foreach ($column_products as $pid): 
                                $product = wc_get_product($pid);
                                if (!$product) continue;

                                $title       = $product->get_name();
                                $permalink   = $product->get_permalink();
                                $is_in_stock = $product->is_in_stock();
                                $img_id      = $product->get_image_id();
                                $img_url     = $img_id ? wp_get_attachment_image_url($img_id, 'woocommerce_thumbnail') : wc_placeholder_img_src('woocommerce_thumbnail');
                                $item_classes = 'dakhl-mr-item' . (!$is_in_stock ? ' is-out-of-stock' : '');
                            ?>
                                <a href="<?php echo esc_url($permalink); ?>" class="<?php echo esc_attr($item_classes); ?>">
                                    <div class="dakhl-mr-img-wrap">
                                        <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($title); ?>" loading="lazy">
                                        <?php if (!$is_in_stock): ?>
                                            <span class="dakhl-out-of-stock-tag">ناموجود</span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="dakhl-mr-info">
                                        <h3 class="dakhl-mr-title">
                                            <span class="dakhl-mr-rank"><?php echo esc_html($this->to_persian_num($rank)); ?></span>
                                            <?php echo esc_html($title); ?>
                                        </h3>
                                    </div>
                                </a>
                            <?php 
                                $rank++;
                            endforeach; 
                            ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($settings['show_arrows'] === 'yes'): ?>
                    <div class="dakhl-mr-nav-btn dakhl-mr-btn-prev" aria-label="Previous">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="9 18 15 12 9 6"></polyline>
                        </svg>
                    </div>
                    <div class="dakhl-mr-nav-btn dakhl-mr-btn-next" aria-label="Next">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="15 18 9 12 15 6"></polyline>
                        </svg>
                    </div>
                <?php endif; ?>
            </div>

        </div>

        <script>
        (function($) {
            'use strict';
            var initMultiRowSwiper = function() {
                var $container = $('#<?php echo esc_js($id); ?>');
                if (!$container.length) return;
                var $swiperEl = $container.find('.dakhl-mr-swiper');
                if (!$swiperEl.length || typeof Swiper === 'undefined') return;

                var settings = $container.data('settings') || {};

                if ($container.find('.dakhl-mr-btn-next').length && $container.find('.dakhl-mr-btn-prev').length) {
                    settings.navigation = {
                        nextEl: $container.find('.dakhl-mr-btn-next')[0],
                        prevEl: $container.find('.dakhl-mr-btn-prev')[0]
                    };
                }

                new Swiper($swiperEl[0], settings);
            };

            $(document).ready(function() {
                initMultiRowSwiper();
            });

            $(window).on('elementor/frontend/init', function() {
                if (typeof elementorFrontend !== 'undefined' && elementorFrontend.hooks) {
                    elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-multi-row-products.default', function() {
                        initMultiRowSwiper();
                    });
                }
            });
        })(jQuery);
        </script>
        <?php
    }
}
