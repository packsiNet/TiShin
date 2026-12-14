<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use Elementor\Utils;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlMobileCategoryTabsWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-mobile-category-tabs';
    }

    public function get_title() {
        return __('محصول با دسته‌بندی موبایل', 'dakhl');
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

    private function get_product_categories() {
        $options = ['' => __('— همه محصولات (بدون فیلتر دسته) —', 'dakhl')];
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
                'label' => __('سربرگ و عنوان بخش', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'header_title',
            [
                'label'       => __('عنوان بالای المان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('منتخب خانومی', 'dakhl'),
                'placeholder' => __('مثلاً: منتخب خانومی یا برگزیده‌ها', 'dakhl'),
                'label_block' => true,
            ]
        );

        $this->add_control(
            'show_see_all',
            [
                'label'        => __('نمایش دکمه مشاهده همه', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->add_control(
            'see_all_text',
            [
                'label'     => __('متن مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده همه', 'dakhl'),
                'condition' => ['show_see_all' => 'yes'],
            ]
        );

        $this->add_control(
            'tab_style_type',
            [
                'label'   => __('طرح تب‌ها', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'underline',
                'options' => [
                    'underline' => __('خط زیرین مدرن (Modern Underline)', 'dakhl'),
                    'pill'      => __('کپسولی گوگولی (Cute Pill)', 'dakhl'),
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
                        'orderby'        => 'date',
                    ],
                    [
                        'title'          => __('برترین‌های آردن', 'dakhl'),
                        'products_count' => 8,
                        'orderby'        => 'popularity',
                    ],
                ],
                'title_field' => '{{{ title }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT SECTION: MOBILE & BLEED ==================== //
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
                    '{{WRAPPER}} .dakhl-mct-wrap.is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'slides_to_show',
            [
                'label'   => __('تعداد کارت قابل مشاهده', 'dakhl'),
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
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mct-swiper' => '--dakhl-mct-gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: HEADER & TABS ==================== //
        $this->start_controls_section(
            'style_section_header',
            [
                'label' => __('استایل سربرگ و تب‌ها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'header_title_color',
            [
                'label'     => __('رنگ عنوان سربرگ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mct-header-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'header_title_typography',
                'label'    => __('تایپوگرافی عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mct-header-title',
            ]
        );

        $this->add_control(
            'active_tab_color',
            [
                'label'     => __('رنگ تب فعال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mct-tab.active' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-mct-tab.active::after' => 'background-color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-mct-tabs.is-pill .dakhl-mct-tab.active' => 'background-color: {{VALUE}} !important; color: #ffffff !important;',
                ],
            ]
        );

        $this->add_control(
            'inactive_tab_color',
            [
                'label'     => __('رنگ تب‌های غیرفعال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#64748b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mct-tab' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: PRODUCT CARD ==================== //
        $this->start_controls_section(
            'style_section_card',
            [
                'label' => __('استایل کارت‌های گوگولی محصول', 'dakhl'),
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
                    '{{WRAPPER}} .dakhl-mct-card' => 'background-color: {{VALUE}} !important;',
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
                    '{{WRAPPER}} .dakhl-mct-card-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_border_radius',
            [
                'label'      => __('گردی گوشه‌های کارت', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => ['px' => ['min' => 0, 'max' => 30]],
                'default'    => ['size' => 14],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mct-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('حاشیه دور کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mct-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_shadow',
                'label'    => __('سایه کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mct-card',
            ]
        );

        $this->add_control(
            'discount_badge_color',
            [
                'label'     => __('رنگ پس‌زمینه نشان تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mct-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    private function get_tab_products_html($tab_data, $settings) {
        $category_id = !empty($tab_data['category_id']) ? $tab_data['category_id'] : '';
        $count = !empty($tab_data['products_count']) ? intval($tab_data['products_count']) : 8;
        $orderby_val = !empty($tab_data['orderby']) ? $tab_data['orderby'] : 'date';

        $args = [
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'posts_per_page' => $count,
            'meta_query'     => [
                [
                    'key'     => '_stock_status',
                    'value'   => 'outofstock',
                    'compare' => '!=',
                ],
            ],
        ];

        // Category filter
        if (!empty($category_id)) {
            $args['tax_query'] = [
                [
                    'taxonomy'         => 'product_cat',
                    'field'            => 'term_id',
                    'terms'            => [intval($category_id)],
                    'include_children' => true,
                    'operator'         => 'IN',
                ],
            ];
        }

        // Orderby logic
        switch ($orderby_val) {
            case 'popularity':
                $args['meta_key'] = 'total_sales';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'rating':
                $args['meta_key'] = '_wc_average_rating';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'on_sale':
                $on_sale_ids = wc_get_product_ids_on_sale();
                $args['post__in'] = !empty($on_sale_ids) ? $on_sale_ids : [0];
                $args['orderby']  = 'date';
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

        $query = new \WP_Query($args);
        $output = '';

        if (!$query->have_posts()) {
            return '<div class="swiper-slide" style="width: 100%; text-align: center; padding: 30px 15px;"><div style="color: #94a3b8; font-size: 13px; font-weight: 600;">🌸 هنوز محصولی در این بخش اضافه نشده است.</div></div>';
        }

        while ($query->have_posts()) {
            $query->the_post();
            $product_id = get_the_ID();
            $product = wc_get_product($product_id);
            if (!$product || !$product->is_visible()) continue;

            $title = $product->get_name();
            $link = get_permalink($product_id);

            // Image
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

            $card_class = 'dakhl-mct-card' . (!$is_in_stock ? ' is-out-of-stock' : '');
            $output .= '<div class="swiper-slide">';
            $output .= '<a href="' . esc_url($link) . '" class="' . esc_attr($card_class) . '">';
            
            // 1. Top Section: Product Image (Edge-to-Edge)
            $output .= '<div class="dakhl-mct-card-img">';
            $output .= '<img src="' . esc_url($img_url) . '" alt="' . esc_attr($title) . '" loading="lazy">';
            if (!$is_in_stock) {
                $output .= '<span class="dakhl-out-of-stock-tag">ناموجود</span>';
            }
            $output .= '</div>';

            // Card Body
            $output .= '<div class="dakhl-mct-card-body">';

            // Brand Name
            if (!empty($brand_name)) {
                $output .= '<div class="dakhl-mct-brand"><span>' . esc_html($brand_name) . '</span></div>';
            }

            // 2. Middle Section: Product Title
            $output .= '<div class="dakhl-mct-title">' . esc_html($title) . '</div>';

            // 3. Bottom Section: Price Area (Digikala Style)
            $output .= '<div class="dakhl-mct-price-wrap' . (!$is_in_stock ? ' is-out-of-stock' : '') . '">';
            
            if (!$is_in_stock) {
                $output .= '<div class="dakhl-out-of-stock-price-lbl">ناموجود</div>';
            } elseif ($discount_percent > 0) {
                $output .= '<div class="dakhl-mct-price-top">';
                $output .= '<span class="dakhl-mct-badge">' . self::to_persian_num($discount_percent) . '٪</span>';
                $output .= '<del class="dakhl-mct-reg-price">' . self::to_persian_num(number_format(floatval($reg_price))) . '</del>';
                $output .= '</div>';
                $output .= '<div class="dakhl-mct-price-bottom">';
                $output .= '<span class="dakhl-mct-final-num">' . self::to_persian_num(number_format(floatval($sale_price))) . '</span>';
                $output .= '<span class="dakhl-mct-toman-unit"><span class="dakhl-toman-custom">توما<span class="dakhl-toman-n">ن</span></span></span>';
                $output .= '</div>';
            } else {
                $output .= '<div class="dakhl-mct-price-top">';
                $output .= '<span class="dakhl-mct-price-empty"></span>';
                $output .= '</div>';
                $output .= '<div class="dakhl-mct-price-bottom">';
                $output .= '<span class="dakhl-mct-final-num">' . self::to_persian_num(number_format(floatval($sale_price))) . '</span>';
                $output .= '<span class="dakhl-mct-toman-unit"><span class="dakhl-toman-custom">توما<span class="dakhl-toman-n">ن</span></span></span>';
                $output .= '</div>';
            }

            $output .= '</div>'; // end price wrap
            $output .= '</div>'; // end card body

            $output .= '</a>';
            $output .= '</div>'; // end swiper-slide
        }

        wp_reset_postdata();
        return $output;
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $tabs = !empty($settings['tabs']) ? $settings['tabs'] : [];
        if (empty($tabs)) {
            return;
        }

        $id = 'dakhl-mct-' . $this->get_id();
        $tab_style = !empty($settings['tab_style_type']) ? $settings['tab_style_type'] : 'underline';
        $edge_to_edge = ($settings['edge_to_edge'] === 'yes');
        $slides_count = !empty($settings['slides_to_show']['size']) ? floatval($settings['slides_to_show']['size']) : 2.3;
        $gap = isset($settings['card_gap']['size']) ? intval($settings['card_gap']['size']) : 10;

        $wrap_classes = ['dakhl-mct-wrap'];
        if ($edge_to_edge) {
            $wrap_classes[] = 'is-edge-to-edge';
        }
        ?>

        <style>
            .dakhl-mct-wrap {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 16px auto;
                font-family: inherit;
            }

            .dakhl-mct-wrap.is-edge-to-edge {
                margin-left: -15px !important;
                margin-right: -15px !important;
                width: calc(100% + 30px) !important;
            }

            .dakhl-mct-wrap.is-edge-to-edge .dakhl-mct-header,
            .dakhl-mct-wrap.is-edge-to-edge .dakhl-mct-tabs-bar {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }

            .dakhl-mct-wrap.is-edge-to-edge .dakhl-mct-swiper {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }

            /* Header */
            .dakhl-mct-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                padding: 0 4px 10px 4px;
            }
            .dakhl-mct-header-title {
                font-size: 16px;
                font-weight: 900;
                color: #0f172a;
                margin: 0;
                line-height: 1.3;
                letter-spacing: -0.3px;
            }
            .dakhl-mct-see-all {
                font-size: 12px;
                font-weight: 700;
                color: #e11d48;
                text-decoration: none;
                display: inline-flex;
                align-items: center;
                gap: 2px;
            }
            .dakhl-mct-see-all svg {
                width: 12px;
                height: 12px;
            }

            /* Tabs Bar (Horizontal Swipeable) */
            .dakhl-mct-tabs-bar {
                width: 100%;
                overflow-x: auto;
                overflow-y: hidden;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                margin-bottom: 12px;
                border-bottom: 1px solid #f1f5f9;
                padding: 0 4px;
            }
            .dakhl-mct-tabs-bar::-webkit-scrollbar {
                display: none;
                width: 0;
                height: 0;
            }
            .dakhl-mct-tabs {
                display: inline-flex;
                align-items: center;
                gap: 16px;
                white-space: nowrap;
            }
            .dakhl-mct-tab {
                font-size: 13px;
                font-weight: 700;
                color: #64748b;
                padding: 6px 4px 10px 4px;
                cursor: pointer;
                position: relative;
                transition: color 0.2s ease;
                user-select: none;
            }
            .dakhl-mct-tab.active {
                color: var(--dakhl-primary, #0284c7);
                font-weight: 900;
            }
            .dakhl-mct-tab.active::after {
                content: '';
                position: absolute;
                bottom: -1px;
                left: 0;
                right: 0;
                height: 2.5px;
                background-color: var(--dakhl-primary, #0284c7);
                border-radius: 4px 4px 0 0;
            }

            /* Pill Style Variant */
            .dakhl-mct-tabs.is-pill {
                border-bottom: none;
                gap: 8px;
                padding: 4px 0;
            }
            .dakhl-mct-tabs.is-pill .dakhl-mct-tab {
                background: #f1f5f9;
                color: #64748b;
                padding: 6px 14px;
                border-radius: 20px;
            }
            .dakhl-mct-tabs.is-pill .dakhl-mct-tab.active {
                background: var(--dakhl-primary, #0284c7);
                color: #ffffff;
            }
            .dakhl-mct-tabs.is-pill .dakhl-mct-tab.active::after {
                display: none;
            }

            /* Panes Container */
            .dakhl-mct-panes {
                position: relative;
                width: 100%;
            }
            .dakhl-mct-pane {
                display: none;
                width: 100%;
            }
            .dakhl-mct-pane.active {
                display: block;
            }

            /* Swiper Container */
            .dakhl-mct-swiper {
                width: 100%;
                overflow: hidden;
                padding: 4px 2px 8px 2px;
                touch-action: pan-y pinch-zoom;
                -webkit-overflow-scrolling: touch;
            }
            .dakhl-mct-swiper .swiper-wrapper {
                will-change: transform;
            }
            .dakhl-mct-swiper .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
            }

            /* --- PRODUCT CARD (Clean 3-Section Layout) --- */
            div.elementor-widget-dakhl-mobile-category-tabs .dakhl-mct-card,
            .elementor-widget .dakhl-mct-card,
            .dakhl-mct-box .dakhl-mct-card,
            #<?php echo esc_attr($id); ?> .dakhl-mct-card,
            .dakhl-mct-card {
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
            div.elementor-widget-dakhl-mobile-category-tabs .dakhl-mct-card-img,
            .elementor-widget .dakhl-mct-card-img,
            .dakhl-mct-box .dakhl-mct-card-img,
            #<?php echo esc_attr($id); ?> .dakhl-mct-card-img,
            .dakhl-mct-card-img {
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
            div.elementor-widget-dakhl-mobile-category-tabs .dakhl-mct-card-img img,
            .elementor-widget .dakhl-mct-card-img img,
            .dakhl-mct-box .dakhl-mct-card-img img,
            #<?php echo esc_attr($id); ?> .dakhl-mct-card-img img,
            .dakhl-mct-card-img img {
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
            .dakhl-mct-card-body {
                display: flex;
                flex-direction: column;
                flex: 1;
                padding: 6px 5px 8px 5px;
                box-sizing: border-box;
            }

            /* Brand */
            .dakhl-mct-brand {
                font-size: 10.5px;
                color: #8e8e93;
                margin-bottom: 3px;
                text-align: right;
                font-weight: 500;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .dakhl-mct-brand span {
                background: #f4f4f5;
                padding: 1px 5px;
                border-radius: 4px;
                display: inline-block;
            }

            /* Section 2: Product Title (Lighter font-weight 500 & 13.5px) */
            .dakhl-mct-title {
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
            .dakhl-mct-price-wrap {
                margin-top: auto;
                display: flex;
                flex-direction: column;
                gap: 2px;
                width: 100%;
                direction: rtl;
            }
            .dakhl-mct-price-top {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 4px;
                width: 100%;
                min-height: 18px;
            }
            .dakhl-mct-price-empty {
                display: inline-block;
                height: 18px;
            }
            .dakhl-mct-badge {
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
            .dakhl-mct-reg-price {
                font-size: 11px;
                color: #a1a3a8;
                text-decoration: line-through;
                font-weight: 500;
                letter-spacing: -0.2px;
                margin: 0;
                line-height: 1;
            }
            .dakhl-mct-price-bottom {
                display: flex;
                align-items: baseline;
                justify-content: flex-end;
                gap: 2px;
                width: 100%;
            }
            .dakhl-mct-final-num {
                font-size: 15px;
                font-weight: 900;
                color: #0c0c0c;
                letter-spacing: -0.3px;
                line-height: 1.2;
                text-decoration: none;
            }
            .dakhl-mct-toman-unit {
                display: inline-flex;
                align-items: baseline;
                line-height: 1;
                margin-right: 1px;
            }
            .dakhl-mct-toman-unit .dakhl-toman-custom {
                display: inline-block !important;
                position: relative !important;
                font-size: 9.5px !important;
                color: #62666d !important;
                font-weight: 700 !important;
                padding-top: 3px !important;
                line-height: 1 !important;
            }
            .dakhl-mct-toman-unit .dakhl-toman-n {
                position: absolute !important;
                top: -2.5px !important;
                left: 1px !important;
                font-size: 0.85em !important;
            }

            /* --- SKELETON LOADER --- */
            .dakhl-mct-panes-wrapper {
                position: relative;
                width: 100%;
                min-height: 250px;
            }
            .dakhl-mct-pane {
                display: none;
                width: 100%;
                min-height: 245px;
            }
            .dakhl-mct-pane.active {
                display: block;
            }
            .dakhl-mct-skeleton {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: #ffffff;
                z-index: 10;
                overflow: hidden;
                padding: 4px 2px 8px 2px;
                pointer-events: none;
            }
            .dakhl-mct-skeleton-row {
                display: flex;
                gap: 10px;
                width: 100%;
                overflow: hidden;
            }
            .dakhl-mct-skeleton-card {
                flex: 0 0 calc((100% - 20px) / 2.3);
                min-width: 135px;
                border: 1px solid #f1f5f9;
                border-radius: 14px;
                padding: 10px 8px;
                box-sizing: border-box;
                background: #ffffff;
                display: flex;
                flex-direction: column;
                gap: 6px;
            }
            .dakhl-mct-sk-img {
                width: 100%;
                height: 105px;
                border-radius: 8px;
                background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
                background-size: 200% 100%;
                animation: dakhlMctShimmer 1.4s infinite ease-in-out;
                margin-bottom: 4px;
            }
            .dakhl-mct-sk-brand {
                width: 45%;
                height: 10px;
                border-radius: 4px;
                background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
                background-size: 200% 100%;
                animation: dakhlMctShimmer 1.4s infinite ease-in-out;
            }
            .dakhl-mct-sk-title {
                width: 90%;
                height: 11px;
                border-radius: 4px;
                background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
                background-size: 200% 100%;
                animation: dakhlMctShimmer 1.4s infinite ease-in-out;
            }
            .dakhl-mct-sk-title.short {
                width: 60%;
            }
            .dakhl-mct-sk-bottom {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-top: 8px;
            }
            .dakhl-mct-sk-badge {
                width: 28px;
                height: 18px;
                border-radius: 6px;
                background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
                background-size: 200% 100%;
                animation: dakhlMctShimmer 1.4s infinite ease-in-out;
            }
            .dakhl-mct-sk-price {
                width: 50px;
                height: 14px;
                border-radius: 4px;
                background: linear-gradient(90deg, #f1f5f9 25%, #e2e8f0 50%, #f1f5f9 75%);
                background-size: 200% 100%;
                animation: dakhlMctShimmer 1.4s infinite ease-in-out;
            }
            @keyframes dakhlMctShimmer {
                0% { background-position: 200% 0; }
                100% { background-position: -200% 0; }
            }
        </style>

        <div class="<?php echo esc_attr(implode(' ', $wrap_classes)); ?>" id="<?php echo esc_attr($id); ?>">
            
            <!-- Header -->
            <?php if (!empty($settings['header_title'])): ?>
                <div class="dakhl-mct-header">
                    <h3 class="dakhl-mct-header-title"><?php echo esc_html($settings['header_title']); ?></h3>
                    <?php if ($settings['show_see_all'] === 'yes' && !empty($settings['see_all_text'])): ?>
                        <a href="#" class="dakhl-mct-see-all">
                            <span><?php echo esc_html($settings['see_all_text']); ?></span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <!-- Tabs Navigation Bar -->
            <div class="dakhl-mct-tabs-bar">
                <div class="dakhl-mct-tabs <?php echo ($tab_style === 'pill') ? 'is-pill' : ''; ?>">
                    <?php foreach ($tabs as $index => $tab): 
                        $tab_title = !empty($tab['title']) ? $tab['title'] : __('تب ' . ($index + 1), 'dakhl');
                    ?>
                        <div class="dakhl-mct-tab <?php echo ($index === 0) ? 'active' : ''; ?>" data-target-pane="<?php echo esc_attr($id . '-pane-' . $index); ?>">
                            <?php echo esc_html($tab_title); ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Panes Wrapper & Skeleton Loader -->
            <div class="dakhl-mct-panes-wrapper">
                
                <!-- Animated Skeleton Loader -->
                <div class="dakhl-mct-skeleton" style="display:none;">
                    <div class="dakhl-mct-skeleton-row">
                        <?php for ($s = 0; $s < 3; $s++): ?>
                            <div class="dakhl-mct-skeleton-card">
                                <div class="dakhl-mct-sk-img"></div>
                                <div class="dakhl-mct-sk-brand"></div>
                                <div class="dakhl-mct-sk-title"></div>
                                <div class="dakhl-mct-sk-title short"></div>
                                <div class="dakhl-mct-sk-bottom">
                                    <div class="dakhl-mct-sk-badge"></div>
                                    <div class="dakhl-mct-sk-price"></div>
                                </div>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

                <!-- Tab Panes -->
                <div class="dakhl-mct-panes">
                    <?php foreach ($tabs as $index => $tab): 
                        $pane_id = $id . '-pane-' . $index;
                        $swiper_cfg = [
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
                        <div class="dakhl-mct-pane <?php echo ($index === 0) ? 'active' : ''; ?>" id="<?php echo esc_attr($pane_id); ?>">
                            <div class="swiper swiper-container dakhl-mct-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_cfg)); ?>">
                                <div class="swiper-wrapper">
                                    <?php echo $this->get_tab_products_html($tab, $settings); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>

        </div>

        <script>
        (function($) {
            'use strict';
            var widgetId = '<?php echo esc_js($id); ?>';

            var initSwiper = function($container) {
                if (!$container || !$container.length) return;
                var $swiperEls = $container.find('.dakhl-mct-swiper');
                if (!$swiperEls.length) return;

                $swiperEls.each(function() {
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

            var initTabs = function() {
                var $wrap = $('#' + widgetId);
                if (!$wrap.length) return;

                var $skeleton = $wrap.find('.dakhl-mct-skeleton');

                // Pre-initialize swipers for all panes on load
                initSwiper($wrap.find('.dakhl-mct-pane'));

                $wrap.find('.dakhl-mct-tab').off('click.dakhlTabs').on('click.dakhlTabs', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    e.stopImmediatePropagation();

                    var $tab = $(this);
                    if ($tab.hasClass('active')) return;

                    $wrap.find('.dakhl-mct-tab').removeClass('active');
                    $tab.addClass('active');

                    var targetId = $tab.data('target-pane');
                    var $targetPane = $('#' + targetId);
                    var $otherPanes = $wrap.find('.dakhl-mct-pane').not($targetPane);

                    // Show skeleton overlay smoothly
                    $skeleton.stop(true, true).fadeIn(50);

                    // Activate target pane and hide others
                    $targetPane.addClass('active');
                    $otherPanes.removeClass('active');

                    var swiperEl = $targetPane.find('.dakhl-mct-swiper')[0];
                    if (swiperEl && swiperEl.swiper) {
                        swiperEl.swiper.update();
                    } else {
                        initSwiper($targetPane);
                    }

                    setTimeout(function() {
                        $skeleton.stop(true, true).fadeOut(120);
                    }, 60);
                });
            };

            $(document).ready(function() {
                initTabs();
            });

            $(window).on('elementor/frontend/init', function() {
                if (typeof elementorFrontend !== 'undefined' && elementorFrontend.hooks) {
                    elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-mobile-category-tabs.default', function($scope) {
                        initTabs();
                    });
                }
            });
        })(jQuery);
        </script>
        <?php
    }
}
