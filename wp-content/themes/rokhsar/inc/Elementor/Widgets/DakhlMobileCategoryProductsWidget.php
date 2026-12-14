<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Utils;
use WP_Query;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlMobileCategoryProductsWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-mobile-category-products';
    }

    public function get_title() {
        return __('کاروسل محصول موبایل', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-products';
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

    public static function to_persian_num($string) {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($english, $persian, (string)$string);
    }

    private function get_product_categories() {
        $options = ['' => __('— همه دسته‌بندی‌ها —', 'dakhl')];
        if (taxonomy_exists('product_cat')) {
            $categories = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
            ]);
            if (!is_wp_error($categories) && !empty($categories)) {
                foreach ($categories as $category) {
                    $options[(string)$category->term_id] = $category->name . ' (' . $category->count . ')';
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
            'header_title',
            [
                'label'       => __('عنوان بخش', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('محصولات ترند', 'dakhl'),
                'placeholder' => __('مثلاً: محصولات ترند یا پرفروش‌های هفته', 'dakhl'),
                'label_block' => true,
            ]
        );

        $this->add_control(
            'header_subtitle',
            [
                'label'       => __('توضیحات زیر عنوان (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('توضیح کوتاه در صورت تمایل', 'dakhl'),
                'label_block' => true,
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
            ]
        );

        $this->add_control(
            'see_all_text',
            [
                'label'       => __('متن لینک مشاهده همه', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('مشاهده همه', 'dakhl'),
                'condition'   => [
                    'show_see_all' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'see_all_type',
            [
                'label'     => __('نوع لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'auto'   => __('لینک خودکار به دسته‌بندی انتخابی', 'dakhl'),
                    'custom' => __('لینک دلخواه دستی', 'dakhl'),
                ],
                'default'   => 'auto',
                'condition' => [
                    'show_see_all' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'see_all_custom_link',
            [
                'label'       => __('آدرس لینک دلخواه', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/shop',
                'default'     => [
                    'url' => '#',
                ],
                'condition'   => [
                    'show_see_all' => 'yes',
                    'see_all_type' => 'custom',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: QUERY ==================== //
        $this->start_controls_section(
            'section_query',
            [
                'label' => __('فیلتر محصولات و دسته‌بندی', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'product_cat',
            [
                'label'       => __('انتخاب دسته‌بندی ووکامرس', 'dakhl'),
                'type'        => Controls_Manager::SELECT,
                'options'     => $this->get_product_categories(),
                'default'     => '',
                'label_block' => true,
            ]
        );

        $this->add_control(
            'product_source',
            [
                'label'   => __('نوع محصولات', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'latest'       => __('جدیدترین محصولات', 'dakhl'),
                    'on_sale'      => __('محصولات تخفیف‌دار (حراج)', 'dakhl'),
                    'featured'     => __('محصولات ویژه (ستاره‌دار)', 'dakhl'),
                    'best_selling' => __('پرفروش‌ترین محصولات', 'dakhl'),
                    'top_rated'    => __('محبوب‌ترین محصولات (امتیاز بالا)', 'dakhl'),
                    'custom'       => __('مرتب‌سازی سفارشی', 'dakhl'),
                ],
                'default' => 'latest',
            ]
        );

        $this->add_control(
            'orderby',
            [
                'label'     => __('مرتب‌سازی بر اساس', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'date'       => __('تاریخ انتشار', 'dakhl'),
                    'price'      => __('قیمت (ارزان‌ترین)', 'dakhl'),
                    'price_desc' => __('قیمت (گران‌ترین)', 'dakhl'),
                    'rand'       => __('تصادفی', 'dakhl'),
                    'title'      => __('عنوان محصول', 'dakhl'),
                ],
                'default'   => 'date',
                'condition' => [
                    'product_source' => 'custom',
                ],
            ]
        );

        $this->add_control(
            'product_count',
            [
                'label'   => __('تعداد محصولات برای نمایش', 'dakhl'),
                'type'    => Controls_Manager::NUMBER,
                'min'     => 1,
                'max'     => 40,
                'default' => 10,
            ]
        );

        $this->add_control(
            'hide_out_of_stock',
            [
                'label'        => __('مخفی‌سازی محصولات ناموجود', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: LAST SLIDE ==================== //
        $this->start_controls_section(
            'section_last_slide',
            [
                'label' => __('کارت «مشاهده همه» در انتهای اسلایدر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_last_slide',
            [
                'label'        => __('نمایش کارت انتهایی مشاهده همه', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'last_slide_title',
            [
                'label'     => __('عنوان کارت', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده همه', 'dakhl'),
                'condition' => [
                    'show_last_slide' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'last_slide_subtitle',
            [
                'label'     => __('زیرعنوان کارت', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('محصولات بیشتر', 'dakhl'),
                'condition' => [
                    'show_last_slide' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: MOBILE LAYOUT & BLEED ==================== //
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
                'default'      => 'yes',
                'description'  => __('حذف فاصله‌های خالی چپ و راست کانتینر برای نفوذ کامل به لبه‌ها در موبایل.', 'dakhl'),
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
                    '{{WRAPPER}} .dakhl-mcp-box.is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'slides_to_show',
            [
                'label'   => __('تعداد کارت‌های قابل مشاهده', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min'  => 1.5,
                        'max'  => 4,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'size' => 2.3,
                ],
                'mobile_default' => [
                    'size' => 2.3,
                ],
            ]
        );

        $this->add_responsive_control(
            'card_gap',
            [
                'label'   => __('فاصله بین کارت‌ها (px)', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min' => 4,
                        'max' => 24,
                    ],
                ],
                'default' => [
                    'size' => 10,
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: HEADER ==================== //
        $this->start_controls_section(
            'style_section_header',
            [
                'label' => __('استایل سربرگ', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان بخش', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mcp-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mcp-title',
            ]
        );

        $this->add_control(
            'see_all_color',
            [
                'label'     => __('رنگ لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mcp-see-all' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: CARDS ==================== //
        $this->start_controls_section(
            'style_section_card',
            [
                'label' => __('استایل کارت‌های محصول', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_bg',
            [
                'label'     => __('پس‌زمینه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mcp-card, {{WRAPPER}} .dakhl-mcp-last-card' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_padding',
            [
                'label'      => __('فاصله داخلی متن و قیمت (Padding)', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => 6,
                    'right'    => 5,
                    'bottom'   => 8,
                    'left'     => 5,
                    'unit'     => 'px',
                    'isLinked' => false,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mcp-card-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_border_radius',
            [
                'label'     => __('گردی گوشه‌های کارت', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => ['px' => ['min' => 0, 'max' => 30]],
                'default'   => ['size' => 14],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mcp-card, {{WRAPPER}} .dakhl-mcp-last-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('حاشیه دور کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mcp-card, {{WRAPPER}} .dakhl-mcp-last-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_shadow',
                'label'    => __('سایه کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mcp-card, {{WRAPPER}} .dakhl-mcp-last-card',
            ]
        );

        $this->add_control(
            'discount_badge_color',
            [
                'label'     => __('رنگ بج تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mcp-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $id = 'dakhl-mcp-' . $this->get_id();
        $edge_to_edge = ($settings['edge_to_edge'] === 'yes');
        $slides_count = !empty($settings['slides_to_show']['size']) ? floatval($settings['slides_to_show']['size']) : 2.3;
        $gap = isset($settings['card_gap']['size']) ? intval($settings['card_gap']['size']) : 10;

        $box_classes = ['dakhl-mcp-box'];
        if ($edge_to_edge) {
            $box_classes[] = 'is-edge-to-edge';
        }

        // Query WooCommerce products
        $cat_id = !empty($settings['product_cat']) ? $settings['product_cat'] : '';
        $source = !empty($settings['product_source']) ? $settings['product_source'] : 'latest';
        $count  = !empty($settings['product_count']) ? intval($settings['product_count']) : 10;
        $hide_out = ($settings['hide_out_of_stock'] === 'yes');

        $args = [
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => $count,
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => false,
        ];

        if ($hide_out) {
            $args['meta_query'] = [
                [
                    'key'     => '_stock_status',
                    'value'   => 'outofstock',
                    'compare' => '!=',
                ],
            ];
        }

        // Category filter
        if (!empty($cat_id)) {
            $args['tax_query'] = [
                [
                    'taxonomy'         => 'product_cat',
                    'field'            => 'term_id',
                    'terms'            => [intval($cat_id)],
                    'include_children' => true,
                    'operator'         => 'IN',
                ],
            ];
        }

        // Source order logic
        switch ($source) {
            case 'on_sale':
                $on_sale_ids = wc_get_product_ids_on_sale();
                $args['post__in'] = !empty($on_sale_ids) ? $on_sale_ids : [0];
                $args['orderby']  = 'date';
                $args['order']    = 'DESC';
                break;
            case 'featured':
                $args['tax_query'] = isset($args['tax_query']) ? $args['tax_query'] : [];
                $args['tax_query'][] = [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'name',
                    'terms'    => 'featured',
                    'operator' => 'IN',
                ];
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
            case 'best_selling':
                $args['meta_key'] = 'total_sales';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'top_rated':
                $args['meta_key'] = '_wc_average_rating';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'custom':
                $orderby = !empty($settings['orderby']) ? $settings['orderby'] : 'date';
                if ($orderby === 'price') {
                    $args['meta_key'] = '_price';
                    $args['orderby']  = 'meta_value_num';
                    $args['order']    = 'ASC';
                } elseif ($orderby === 'price_desc') {
                    $args['meta_key'] = '_price';
                    $args['orderby']  = 'meta_value_num';
                    $args['order']    = 'DESC';
                } else {
                    $args['orderby'] = $orderby;
                    $args['order']   = !empty($settings['order']) ? $settings['order'] : 'DESC';
                }
                break;
            case 'latest':
            default:
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
        }

        $query = new WP_Query($args);

        // See All URL
        $see_all_url = '#';
        if ($settings['see_all_type'] === 'custom' && !empty($settings['see_all_custom_link']['url'])) {
            $see_all_url = $settings['see_all_custom_link']['url'];
        } elseif (!empty($cat_id)) {
            $term = get_term(intval($cat_id), 'product_cat');
            if ($term && !is_wp_error($term)) {
                $see_all_url = get_term_link($term);
            }
        } elseif (function_exists('wc_get_page_permalink')) {
            $see_all_url = wc_get_page_permalink('shop');
        }

        $swiper_settings = [
            'slidesPerView'             => $slides_count,
            'spaceBetween'              => $gap,
            'speed'                     => 400,
            'observer'                  => true,
            'observeParents'            => true,
            'grabCursor'                => true,
            'simulateTouch'             => true,
            'allowTouchMove'            => true,
            'preventClicks'             => true,
            'preventClicksPropagation'  => true,
            'touchRatio'                => 1,
            'resistance'                => true,
            'resistanceRatio'           => 0.85,
            'watchOverflow'             => true,
            'freeMode'                  => [
                'enabled'               => true,
                'sticky'                => false,
                'momentum'              => true,
                'momentumBounce'        => true,
                'momentumRatio'         => 1,
                'momentumBounceRatio'   => 1,
                'momentumVelocityRatio' => 1,
            ],
            'freeModeMomentum'          => true,
            'freeModeMomentumBounce'    => true,
            'freeModeSticky'            => false,
            'mousewheel'                => [
                'forceToAxis'           => true,
                'releaseOnEdges'        => true,
                'sensitivity'           => 1,
            ],
        ];
        ?>

        <style>
            .dakhl-mcp-box {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 16px auto;
                font-family: inherit;
            }

            .dakhl-mcp-box.is-edge-to-edge {
                margin-left: -15px !important;
                margin-right: -15px !important;
                width: calc(100% + 30px) !important;
            }
            .dakhl-mcp-box.is-edge-to-edge .dakhl-mcp-header {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }
            .dakhl-mcp-box.is-edge-to-edge .dakhl-mcp-swiper {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }

            /* Header */
            .dakhl-mcp-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 0 4px 10px 4px;
            }
            .dakhl-mcp-title-wrap {
                display: flex;
                flex-direction: column;
                gap: 2px;
            }
            .dakhl-mcp-title {
                font-size: 16px;
                font-weight: 900;
                color: #0f172a;
                margin: 0;
                line-height: 1.3;
                letter-spacing: -0.3px;
            }
            .dakhl-mcp-subtitle {
                font-size: 11px;
                color: #64748b;
                margin: 0;
            }
            .dakhl-mcp-see-all {
                font-size: 12px;
                font-weight: 700;
                color: var(--dakhl-primary, #0284c7);
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 2px;
            }
            .dakhl-mcp-see-all svg {
                width: 12px;
                height: 12px;
            }

            /* Swiper Area */
            .dakhl-mcp-swiper {
                width: 100%;
                overflow: hidden;
                padding: 4px 2px 8px 2px;
                touch-action: pan-y pinch-zoom;
                -webkit-overflow-scrolling: touch;
            }
            .dakhl-mcp-swiper .swiper-wrapper {
                will-change: transform;
            }
            .dakhl-mcp-swiper .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
            }

            /* --- PRODUCT CARD (Clean 3-Section Layout) --- */
            div.elementor-widget-dakhl-mobile-category-products .dakhl-mcp-card,
            .elementor-widget .dakhl-mcp-card,
            .dakhl-mcp-box .dakhl-mcp-card,
            #<?php echo esc_attr($id); ?> .dakhl-mcp-card,
            .dakhl-mcp-card {
                background: #ffffff;
                border: 1px solid #f1f5f9;
                border-radius: 14px !important;
                padding: 0 !important;
                display: flex !important;
                flex-direction: column !important;
                width: 100% !important;
                height: 100% !important;
                text-decoration: none;
                box-sizing: border-box !important;
                overflow: hidden !important;
                position: relative;
                box-shadow: 0 2px 6px rgba(0,0,0,0.02);
            }

            /* Section 1: Image (Edge-to-edge, 0 padding/margin) */
            div.elementor-widget-dakhl-mobile-category-products .dakhl-mcp-card-img,
            .elementor-widget .dakhl-mcp-card-img,
            .dakhl-mcp-box .dakhl-mcp-card-img,
            #<?php echo esc_attr($id); ?> .dakhl-mcp-card-img,
            .dakhl-mcp-card-img {
                width: 100% !important;
                max-width: 100% !important;
                aspect-ratio: 1 / 1 !important;
                height: auto !important;
                min-height: 0 !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                margin: 0 !important;
                overflow: hidden !important;
                position: relative !important;
                background: #fbfbfb !important;
                padding: 0 !important;
                box-sizing: border-box !important;
                border-radius: 0 !important;
            }
            div.elementor-widget-dakhl-mobile-category-products .dakhl-mcp-card-img img,
            .elementor-widget .dakhl-mcp-card-img img,
            .dakhl-mcp-box .dakhl-mcp-card-img img,
            #<?php echo esc_attr($id); ?> .dakhl-mcp-card-img img,
            .dakhl-mcp-card-img img {
                width: 100% !important;
                height: 100% !important;
                max-width: 100% !important;
                max-height: 100% !important;
                aspect-ratio: 1 / 1 !important;
                object-fit: cover !important;
                display: block !important;
                margin: 0 auto !important;
                padding: 0 !important;
                border: none !important;
            }

            /* Card Body (Section 2 & 3: Brand, Title, Price) */
            .dakhl-mcp-card-body {
                display: flex;
                flex-direction: column;
                flex: 1;
                padding: 6px 5px 8px 5px;
                box-sizing: border-box;
            }

            /* Brand */
            .dakhl-mcp-brand {
                font-size: 10.5px;
                color: #8e8e93;
                margin-bottom: 3px;
                text-align: right;
                font-weight: 500;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .dakhl-mcp-brand span {
                background: #f4f4f5;
                padding: 1px 5px;
                border-radius: 4px;
                display: inline-block;
            }

            /* Section 2: Product Title (Lighter font-weight 500 & 13.5px) */
            .dakhl-mcp-card-title {
                font-size: 13.5px;
                font-weight: 500;
                color: #3f4064;
                line-height: 20px;
                height: 40px;
                overflow: hidden;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                margin: 0 0 4px 0;
                padding: 0;
                text-align: right;
                direction: rtl;
            }

            /* Section 3: Prices & Discount (Digikala Style) */
            .dakhl-mcp-price-wrap {
                margin-top: auto;
                display: flex;
                flex-direction: column;
                gap: 2px;
                width: 100%;
                direction: rtl;
            }
            .dakhl-mcp-price-top {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 4px;
                width: 100%;
                min-height: 18px;
            }
            .dakhl-mcp-price-empty {
                display: inline-block;
                height: 18px;
            }
            .dakhl-mcp-badge {
                background: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                font-size: 11px;
                font-weight: 800;
                padding: 1px 5px;
                border-radius: 10px;
                line-height: 1.2;
                display: inline-flex;
                align-items: center;
                justify-content: center;
            }
            .dakhl-mcp-reg-price {
                font-size: 11px;
                color: #a1a3a8;
                text-decoration: line-through;
                font-weight: 500;
                letter-spacing: -0.2px;
                margin: 0;
                line-height: 1;
            }
            .dakhl-mcp-price-bottom {
                display: flex;
                align-items: baseline;
                justify-content: flex-end;
                gap: 2px;
                width: 100%;
            }
            .dakhl-mcp-final-num {
                font-size: 15px;
                font-weight: 900;
                color: #0c0c0c;
                letter-spacing: -0.3px;
                line-height: 1.2;
                text-decoration: none;
            }
            .dakhl-mcp-toman-unit {
                display: inline-flex;
                align-items: baseline;
                line-height: 1;
                margin-right: 1px;
            }
            .dakhl-mcp-toman-unit .dakhl-toman-custom {
                display: inline-block !important;
                position: relative !important;
                font-size: 9.5px !important;
                color: #62666d !important;
                font-weight: 700 !important;
                padding-top: 3px !important;
                line-height: 1 !important;
            }
            .dakhl-mcp-toman-unit .dakhl-toman-n {
                position: absolute !important;
                top: -2.5px !important;
                left: 1px !important;
                font-size: 0.85em !important;
            }

            /* Last Card (See All Slide) */
            .dakhl-mcp-last-card {
                background: #ffffff;
                border: 1.5px dashed #cbd5e1;
                border-radius: 14px;
                padding: 20px 12px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                text-align: center;
                gap: 8px;
                width: 100%;
                text-decoration: none;
                box-sizing: border-box;
            }
            .dakhl-mcp-last-icon {
                width: 36px;
                height: 36px;
                border-radius: 50%;
                background: #fdf2f8;
                color: #e11d48;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .dakhl-mcp-last-icon svg {
                width: 16px;
                height: 16px;
            }
            .dakhl-mcp-last-title {
                font-size: 12px;
                font-weight: 800;
                color: #0f172a;
                margin: 0;
            }
            .dakhl-mcp-last-sub {
                font-size: 10px;
                color: #94a3b8;
                margin: 0;
            }
        </style>

        <div class="<?php echo esc_attr(implode(' ', $box_classes)); ?>" id="<?php echo esc_attr($id); ?>">
            
            <!-- Header -->
            <div class="dakhl-mcp-header">
                <div class="dakhl-mcp-title-wrap">
                    <?php if (!empty($settings['header_title'])): ?>
                        <h3 class="dakhl-mcp-title"><?php echo esc_html($settings['header_title']); ?></h3>
                    <?php endif; ?>
                    <?php if (!empty($settings['header_subtitle'])): ?>
                        <p class="dakhl-mcp-subtitle"><?php echo esc_html($settings['header_subtitle']); ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($settings['show_see_all'] === 'yes' && !empty($settings['see_all_text'])): ?>
                    <a href="<?php echo esc_url($see_all_url); ?>" class="dakhl-mcp-see-all">
                        <span><?php echo esc_html($settings['see_all_text']); ?></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Swiper Slider Area -->
            <div class="swiper swiper-container dakhl-mcp-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                <div class="swiper-wrapper">
                    <?php if ($query->have_posts()): 
                        while ($query->have_posts()): $query->the_post();
                            $product_id = get_the_ID();
                            $product = wc_get_product($product_id);
                            if (!$product || !$product->is_visible()) continue;

                            $title = $product->get_name();
                            $link = get_permalink($product_id);

                            // Product Image
                            $image_id = $product->get_image_id();
                            if ($image_id) {
                                $img_url = wp_get_attachment_image_url($image_id, 'woocommerce_thumbnail');
                                if (!$img_url) {
                                    $img_url = wp_get_attachment_image_url($image_id, 'medium');
                                }
                            } else {
                                $img_url = wc_placeholder_img_src();
                            }

                            // Brand
                            $brand_name = '';
                            $brand_taxonomies = ['product_brand', 'pwb-brand', 'yith_product_brand', 'pa_brand'];
                            foreach ($brand_taxonomies as $btax) {
                                if (taxonomy_exists($btax)) {
                                    $bterms = wp_get_post_terms($product_id, $btax);
                                    if (!empty($bterms) && !is_wp_error($bterms)) {
                                        $brand_name = $bterms[0]->name;
                                        break;
                                    }
                                }
                            }

                            // Prices & Discount
                            $is_in_stock = $product->is_in_stock();
                            $reg_price = $product->get_regular_price();
                            $sale_price = $product->get_price();
                            if ($product->is_type('variable')) {
                                $reg_price = $product->get_variation_regular_price('min', true);
                                $sale_price = $product->get_variation_sale_price('min', true);
                            }

                            $discount_percent = 0;
                            if ($is_in_stock && $product->is_on_sale() && floatval($reg_price) > 0 && floatval($sale_price) < floatval($reg_price)) {
                                $discount_percent = round(((floatval($reg_price) - floatval($sale_price)) / floatval($reg_price)) * 100);
                            }
                        ?>
                            <div class="swiper-slide">
                                <a href="<?php echo esc_url($link); ?>" class="dakhl-mcp-card <?php echo !$is_in_stock ? 'is-out-of-stock' : ''; ?>">
                                    <!-- 1. Top Section: Image -->
                                    <div class="dakhl-mcp-card-img">
                                        <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($title); ?>" width="300" height="300" loading="lazy" decoding="async">
                                        <?php if (!$is_in_stock): ?>
                                            <span class="dakhl-out-of-stock-tag">ناموجود</span>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Card Body -->
                                    <div class="dakhl-mcp-card-body">
                                        <?php if (!empty($brand_name)): ?>
                                            <div class="dakhl-mcp-brand"><span><?php echo esc_html($brand_name); ?></span></div>
                                        <?php endif; ?>

                                        <!-- 2. Middle Section: Title -->
                                        <div class="dakhl-mcp-card-title"><?php echo esc_html($title); ?></div>

                                        <!-- 3. Bottom Section: Prices -->
                                        <div class="dakhl-mcp-price-wrap <?php echo !$is_in_stock ? 'is-out-of-stock' : ''; ?>">
                                            <?php if (!$is_in_stock): ?>
                                                <div class="dakhl-out-of-stock-price-lbl">ناموجود</div>
                                            <?php elseif ($discount_percent > 0): ?>
                                                <div class="dakhl-mcp-price-top">
                                                    <span class="dakhl-mcp-badge"><?php echo self::to_persian_num($discount_percent); ?>٪</span>
                                                    <del class="dakhl-mcp-reg-price"><?php echo self::to_persian_num(number_format(floatval($reg_price))); ?></del>
                                                </div>
                                                <div class="dakhl-mcp-price-bottom">
                                                    <span class="dakhl-mcp-final-num"><?php echo self::to_persian_num(number_format(floatval($sale_price))); ?></span>
                                                    <span class="dakhl-mcp-toman-unit"><span class="dakhl-toman-custom">توما<span class="dakhl-toman-n">ن</span></span></span>
                                                </div>
                                            <?php else: ?>
                                                <div class="dakhl-mcp-price-top">
                                                    <span class="dakhl-mcp-price-empty"></span>
                                                </div>
                                                <div class="dakhl-mcp-price-bottom">
                                                    <span class="dakhl-mcp-final-num"><?php echo self::to_persian_num(number_format(floatval($sale_price))); ?></span>
                                                    <span class="dakhl-mcp-toman-unit"><span class="dakhl-toman-custom">توما<span class="dakhl-toman-n">ن</span></span></span>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endwhile; 
                        wp_reset_postdata();
                    endif; ?>

                    <!-- Last Slide (See All) -->
                    <?php if ($settings['show_last_slide'] === 'yes'): ?>
                        <div class="swiper-slide">
                            <a href="<?php echo esc_url($see_all_url); ?>" class="dakhl-mcp-last-card">
                                <div class="dakhl-mcp-last-icon">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                                </div>
                                <h4 class="dakhl-mcp-last-title"><?php echo esc_html($settings['last_slide_title']); ?></h4>
                                <p class="dakhl-mcp-last-sub"><?php echo esc_html($settings['last_slide_subtitle']); ?></p>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </div>

        <script>
        (function($) {
            'use strict';
            var widgetId = '<?php echo esc_js($id); ?>';

            var initMobileCategoryProducts = function() {
                var $wrapper = $('#' + widgetId);
                if (!$wrapper.length) return;

                var $swiperContainer = $wrapper.find('.dakhl-mcp-swiper');
                if (!$swiperContainer.length) return;

                $swiperContainer.each(function() {
                    var el = this;
                    if (el.swiper) {
                        el.swiper.update();
                        return;
                    }
                    var config = $(el).data('settings') || {};
                    if (config.freeMode) {
                        if (typeof Swiper !== 'undefined' && Swiper.version && parseInt(Swiper.version, 10) < 7) {
                            config.freeMode = true;
                            config.freeModeMomentum = true;
                            config.freeModeSticky = false;
                        }
                    }
                    if (typeof Swiper !== 'undefined') {
                        new Swiper(el, config);
                    }
                });
            };

            $(document).ready(function() {
                initMobileCategoryProducts();
            });

            $(window).on('elementor/frontend/init', function() {
                if (typeof elementorFrontend !== 'undefined' && elementorFrontend.hooks) {
                    elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-mobile-category-products.default', function($scope) {
                        initMobileCategoryProducts();
                    });
                }
            });
        })(jQuery);
        </script>
        <?php
    }
}
