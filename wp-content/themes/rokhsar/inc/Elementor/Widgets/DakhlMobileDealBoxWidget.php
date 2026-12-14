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

class DakhlMobileDealBoxWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-mobile-deal-box';
    }

    public function get_title() {
        return __('جعبه شگفت‌انگیز موبایل', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-flash';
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
        $options = ['' => __('همه دسته‌بندی‌ها', 'dakhl')];
        if (taxonomy_exists('product_cat')) {
            $categories = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
            ]);
            
            if (!is_wp_error($categories) && !empty($categories)) {
                foreach ($categories as $category) {
                    $options[(string)$category->term_id] = $category->name;
                }
            }
        }
        return $options;
    }

    private function to_persian_num($number) {
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return str_replace($en, $fa, (string)$number);
    }

    protected function register_controls() {

        // ==================== CONTENT: HEADER ==================== //
        $this->start_controls_section(
            'section_header',
            [
                'label' => __('سربرگ و عنوان جعبه', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'title',
            [
                'label'       => __('عنوان جعبه', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('جعبه صورتی', 'dakhl'),
                'placeholder' => __('مثلاً: جعبه صورتی یا تخفیف ویژه', 'dakhl'),
            ]
        );

        $this->add_control(
            'show_timer',
            [
                'label'        => __('نمایش شمارش معکوس', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'timer_type',
            [
                'label'     => __('نوع زمان‌بندی', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'evergreen' => __('تکرارشونده روزانه (مثلاً تا آخر امشب)', 'dakhl'),
                    'fixed'     => __('تاریخ و زمان مشخص (Fixed Date)', 'dakhl'),
                ],
                'default'   => 'evergreen',
                'condition' => ['show_timer' => 'yes'],
            ]
        );

        $this->add_control(
            'timer_target_date',
            [
                'label'       => __('تاریخ و زمان پایان', 'dakhl'),
                'type'        => Controls_Manager::DATE_TIME,
                'default'     => date('Y-m-d H:i', strtotime('+2 days')),
                'condition'   => [
                    'show_timer' => 'yes',
                    'timer_type' => 'fixed',
                ],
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
                'label'     => __('متن مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده همه', 'dakhl'),
                'condition' => ['show_see_all' => 'yes'],
            ]
        );

        $this->add_control(
            'see_all_link',
            [
                'label'       => __('آدرس لینک مشاهده همه', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/shop',
                'default'     => ['url' => '#'],
                'condition'   => ['show_see_all' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: PRODUCTS QUERY ==================== //
        $this->start_controls_section(
            'section_query',
            [
                'label' => __('فیلتر و انتخاب محصولات', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'filter_by',
            [
                'label'   => __('نوع فیلتر محصولات', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'on_sale'  => __('فقط محصولات تخفیف‌دار (شگفت‌انگیز)', 'dakhl'),
                    'featured' => __('محصولات ویژه (Featured)', 'dakhl'),
                    'latest'   => __('جدیدترین محصولات', 'dakhl'),
                    'popular'  => __('پرفروش‌ترین‌ها', 'dakhl'),
                ],
                'default' => 'on_sale',
            ]
        );

        $this->add_control(
            'product_cat',
            [
                'label'   => __('دسته‌بندی خاص (اختیاری)', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => $this->get_product_categories(),
                'default' => '',
            ]
        );

        $this->add_control(
            'posts_per_page',
            [
                'label'   => __('تعداد محصولات', 'dakhl'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 8,
                'min'     => 3,
                'max'     => 30,
            ]
        );

        $this->add_control(
            'orderby',
            [
                'label'   => __('مرتب‌سازی بر اساس', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'date'          => __('تاریخ انتشار', 'dakhl'),
                    'price'         => __('قیمت: کم به زیاد', 'dakhl'),
                    'price-desc'    => __('قیمت: زیاد به کم', 'dakhl'),
                    'popularity'    => __('محبوبیت و فروش', 'dakhl'),
                    'rand'          => __('تصادفی', 'dakhl'),
                ],
                'default' => 'date',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: MOBILE & LAYOUT ==================== //
        $this->start_controls_section(
            'section_layout',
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
                'default'      => 'yes',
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
                    '{{WRAPPER}} .dakhl-mdb-box.is-edge-to-edge, {{WRAPPER}} .is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important; border-radius: 0 !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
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
                'description'  => __('حرکت آزاد و روان کارت‌ها مشابه اسکرول عادی مرورگر بدون قفل شدن تکی روی هر کارت.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'slides_to_show',
            [
                'label'   => __('تعداد کارت در هر دید', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min'  => 1.5,
                        'max'  => 6,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'size' => 4.5,
                ],
                'tablet_default' => [
                    'size' => 3.2,
                ],
                'mobile_default' => [
                    'size' => 2.3,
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
                        'min' => 4,
                        'max' => 30,
                    ],
                ],
                'default' => [
                    'size' => 10,
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: BOX CONTAINER ==================== //
        $this->start_controls_section(
            'style_box_section',
            [
                'label' => __('استایل باکس جعبه', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'     => 'box_background',
                'label'    => __('پس‌زمینه باکس', 'dakhl'),
                'types'    => ['classic', 'gradient'],
                'selector' => '{{WRAPPER}} .dakhl-mdb-box',
                'fields_options' => [
                    'background' => [
                        'default' => 'classic',
                    ],
                    'color' => [
                        'default' => '',
                    ],
                ],
            ]
        );

        $this->add_responsive_control(
            'box_border_radius',
            [
                'label'     => __('گردی گوشه‌های باکس', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default'   => [
                    'size' => 18,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mdb-box' => 'border-radius: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'box_padding',
            [
                'label'      => __('پدینگ داخلی باکس', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'default'    => [
                    'top'      => 14,
                    'right'    => 14,
                    'bottom'   => 14,
                    'left'     => 14,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mdb-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: HEADER & TIMER ==================== //
        $this->start_controls_section(
            'style_header_section',
            [
                'label' => __('استایل سربرگ و تایمر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان جعبه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mdb-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mdb-title',
            ]
        );

        $this->add_control(
            'timer_digits_color',
            [
                'label'     => __('رنگ ارقام تایمر', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mdb-time-digit' => 'color: {{VALUE}} !important;',
                ],
                'condition' => ['show_timer' => 'yes'],
            ]
        );

        $this->add_control(
            'timer_bg_color',
            [
                'label'     => __('پس‌زمینه کادرهای تایمر', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mdb-time-digit' => 'background-color: {{VALUE}} !important;',
                ],
                'condition' => ['show_timer' => 'yes'],
            ]
        );

        $this->add_control(
            'see_all_color',
            [
                'label'     => __('رنگ لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mdb-see-all' => 'color: {{VALUE}} !important;',
                ],
                'condition' => ['show_see_all' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: PRODUCT CARD ==================== //
        $this->start_controls_section(
            'style_card_section',
            [
                'label' => __('استایل کارت محصول', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_bg_color',
            [
                'label'     => __('پس‌زمینه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mdb-card' => 'background-color: {{VALUE}} !important;',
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
                    '{{WRAPPER}} .dakhl-mdb-card-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_border_radius',
            [
                'label'     => __('گردی گوشه‌های کارت', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 4,
                        'max' => 30,
                    ],
                ],
                'default'   => [
                    'size' => 14,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mdb-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'discount_badge_color',
            [
                'label'     => __('رنگ پس‌زمینه نشان تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mdb-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $id = 'dakhl-mdb-' . $this->get_id();

        // Query Products
        $args = [
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => !empty($settings['posts_per_page']) ? intval($settings['posts_per_page']) : 8,
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => false,
        ];

        // Ordering
        switch ($settings['orderby']) {
            case 'price':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'ASC';
                break;
            case 'price-desc':
                $args['meta_key'] = '_price';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'popularity':
                $args['meta_key'] = 'total_sales';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'rand':
                $args['orderby']  = 'rand';
                break;
            default:
                $args['orderby']  = 'date';
                $args['order']    = 'DESC';
                break;
        }

        // Category filter
        $tax_query = [];
        if (!empty($settings['product_cat'])) {
            $tax_query[] = [
                'taxonomy'         => 'product_cat',
                'field'            => 'term_id',
                'terms'            => [intval($settings['product_cat'])],
                'include_children' => true,
                'operator'         => 'IN',
            ];
        }

        // Query Type
        if ($settings['filter_by'] === 'on_sale') {
            $on_sale_ids = wc_get_product_ids_on_sale();
            $args['post__in'] = !empty($on_sale_ids) ? $on_sale_ids : [0];
        } elseif ($settings['filter_by'] === 'featured') {
            $tax_query[] = [
                'taxonomy' => 'product_visibility',
                'field'    => 'name',
                'terms'    => 'featured',
                'operator' => 'IN',
            ];
        }

        if (!empty($tax_query)) {
            if (count($tax_query) > 1) {
                $tax_query['relation'] = 'AND';
            }
            $args['tax_query'] = $tax_query;
        }

        $query = new WP_Query($args);
        $has_products = $query->have_posts();

        // Target Date for Timer
        $target_timestamp = time() + (24 * 3600);
        if ($settings['show_timer'] === 'yes') {
            if ($settings['timer_type'] === 'fixed' && !empty($settings['timer_target_date'])) {
                $target_timestamp = strtotime($settings['timer_target_date']);
            } else {
                // Evergreen: until midnight tonight
                $target_timestamp = strtotime('tomorrow 00:00:00');
            }
        }

        $space_between = isset($settings['space_between']['size']) ? intval($settings['space_between']['size']) : 10;
        $slides_desktop = !empty($settings['slides_to_show']['size']) ? floatval($settings['slides_to_show']['size']) : 4.5;
        $slides_tablet = !empty($settings['slides_to_show_tablet']['size']) ? floatval($settings['slides_to_show_tablet']['size']) : 3.2;
        $slides_mobile = !empty($settings['slides_to_show_mobile']['size']) ? floatval($settings['slides_to_show_mobile']['size']) : 2.3;

        $is_free_mode = (!isset($settings['free_mode']) || $settings['free_mode'] === 'yes');

        $swiper_settings = [
            'slidesPerView'            => $slides_mobile,
            'spaceBetween'             => $space_between,
            'speed'                    => 400,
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

        $see_all_url = !empty($settings['see_all_link']['url']) ? $settings['see_all_link']['url'] : '#';
        $bleed_size = (isset($settings['edge_margin_bleed']['size']) && $settings['edge_margin_bleed']['size'] !== '') ? intval($settings['edge_margin_bleed']['size']) : 15;
        ?>

        <style>
            .dakhl-mdb-box {
                position: relative;
                width: 100%;
                background: var(--dakhl-primary, #0284c7);
                border-radius: 18px;
                padding: 14px;
                box-sizing: border-box;
                direction: rtl;
                margin: 15px auto;
            }

            .dakhl-mdb-box.is-edge-to-edge {
                margin-left: -<?php echo $bleed_size; ?>px !important;
                margin-right: -<?php echo $bleed_size; ?>px !important;
                width: calc(100% + <?php echo ($bleed_size * 2); ?>px) !important;
                border-radius: 0 !important;
                max-width: unset !important;
            }

            /* Header */
            .dakhl-mdb-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 8px;
                margin-bottom: 12px;
                flex-wrap: nowrap;
                width: 100%;
                box-sizing: border-box;
            }
            .dakhl-mdb-title-wrap {
                display: flex;
                align-items: center;
                gap: 6px;
                flex-shrink: 0;
            }
            .dakhl-mdb-title {
                color: #ffffff;
                font-size: 17px;
                font-weight: 900;
                margin: 0;
                line-height: 1.2;
                letter-spacing: -0.3px;
                white-space: nowrap;
            }

            /* Countdown Timer */
            .dakhl-mdb-timer {
                display: inline-flex;
                align-items: center;
                gap: 2px;
                direction: ltr;
                flex-shrink: 0;
                margin: 0 auto;
            }
            .dakhl-mdb-time-digit {
                background: #ffffff;
                color: #0f172a;
                font-size: 12px;
                font-weight: 800;
                padding: 0;
                border-radius: 6px;
                width: 22px;
                min-width: 22px;
                height: 22px;
                box-sizing: border-box;
                text-align: center;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            }
            .dakhl-mdb-time-sep {
                color: #ffffff;
                font-weight: 900;
                font-size: 12px;
                line-height: 1;
                margin: 0 1px;
            }

            /* See All */
            .dakhl-mdb-see-all {
                display: inline-flex;
                align-items: center;
                gap: 3px;
                color: #ffffff;
                font-size: 12px;
                font-weight: 700;
                text-decoration: none;
                white-space: nowrap;
                flex-shrink: 0;
            }
            .dakhl-mdb-see-all span {
                white-space: nowrap;
            }
            .dakhl-mdb-see-all svg {
                width: 13px;
                height: 13px;
                display: block;
                flex-shrink: 0;
            }

            @media (max-width: 380px) {
                .dakhl-mdb-title {
                    font-size: 15px;
                }
                .dakhl-mdb-time-digit {
                    width: 19px;
                    min-width: 19px;
                    font-size: 11px;
                    height: 20px;
                }
                .dakhl-mdb-see-all {
                    font-size: 11px;
                }
            }

            /* Swiper Container */
            .dakhl-mdb-swiper {
                width: 100%;
                overflow: hidden;
                padding: 2px 0;
                touch-action: pan-y pinch-zoom;
                -webkit-overflow-scrolling: touch;
            }
            .dakhl-mdb-swiper .swiper-wrapper {
                will-change: transform;
            }
            .dakhl-mdb-swiper .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
            }

            /* --- PRODUCT CARD (Clean 3-Section Layout) --- */
            div.elementor-widget-dakhl-mobile-deal-box .dakhl-mdb-card,
            .elementor-widget .dakhl-mdb-card,
            .dakhl-mdb-box .dakhl-mdb-card,
            #<?php echo esc_attr($id); ?> .dakhl-mdb-card,
            .dakhl-mdb-card {
                background: #ffffff;
                border-radius: 14px !important;
                padding: 0 !important;
                display: flex !important;
                flex-direction: column !important;
                width: 100% !important;
                height: 100% !important;
                aspect-ratio: auto !important;
                text-decoration: none;
                box-sizing: border-box !important;
                overflow: hidden !important;
                position: relative;
                box-shadow: 0 2px 8px rgba(0,0,0,0.04);
            }

            /* Section 1: Image (Edge-to-edge, 0 padding/margin) */
            div.elementor-widget-dakhl-mobile-deal-box .dakhl-mdb-card-img,
            .elementor-widget .dakhl-mdb-card-img,
            .dakhl-mdb-box .dakhl-mdb-card-img,
            #<?php echo esc_attr($id); ?> .dakhl-mdb-card-img,
            .dakhl-mdb-card-img {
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
            div.elementor-widget-dakhl-mobile-deal-box .dakhl-mdb-card-img img,
            .elementor-widget .dakhl-mdb-card-img img,
            .dakhl-mdb-box .dakhl-mdb-card-img img,
            #<?php echo esc_attr($id); ?> .dakhl-mdb-card-img img,
            .dakhl-mdb-card-img img {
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
            .dakhl-mdb-card-body {
                display: flex;
                flex-direction: column;
                flex: 1;
                padding: 6px 5px 8px 5px;
                box-sizing: border-box;
            }

            /* Brand */
            .dakhl-mdb-brand {
                font-size: 10.5px;
                color: #8e8e93;
                margin-bottom: 3px;
                text-align: right;
                font-weight: 500;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .dakhl-mdb-brand span {
                background: #f4f4f5;
                padding: 1px 5px;
                border-radius: 4px;
                display: inline-block;
            }

            /* Section 2: Product Title (Lighter font-weight 500) */
            .dakhl-mdb-card-title {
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
            .dakhl-mdb-price-wrap {
                margin-top: auto;
                display: flex;
                flex-direction: column;
                gap: 2px;
                width: 100%;
                direction: rtl;
            }
            .dakhl-mdb-price-top {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 4px;
                width: 100%;
                min-height: 18px;
            }
            .dakhl-mdb-price-empty {
                display: inline-block;
                height: 18px;
            }
            .dakhl-mdb-badge {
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
            .dakhl-mdb-reg-price {
                font-size: 11px;
                color: #a1a3a8;
                text-decoration: line-through;
                font-weight: 500;
                letter-spacing: -0.2px;
                margin: 0;
                line-height: 1;
            }
            .dakhl-mdb-price-bottom {
                display: flex;
                align-items: baseline;
                justify-content: flex-end;
                gap: 2px;
                width: 100%;
            }
            .dakhl-mdb-final-num {
                font-size: 15px;
                font-weight: 900;
                color: #0c0c0c;
                letter-spacing: -0.3px;
                line-height: 1.2;
                text-decoration: none;
            }
            .dakhl-mdb-toman-unit {
                display: inline-flex;
                align-items: baseline;
                line-height: 1;
                margin-right: 1px;
            }
            .dakhl-mdb-toman-unit .dakhl-toman-custom {
                display: inline-block !important;
                position: relative !important;
                font-size: 9.5px !important;
                color: #62666d !important;
                font-weight: 700 !important;
                padding-top: 3px !important;
                line-height: 1 !important;
            }
            .dakhl-mdb-toman-unit .dakhl-toman-n {
                position: absolute !important;
                top: -2.5px !important;
                left: 1px !important;
                font-size: 0.85em !important;
            }

            /* Last See All Slide */
            .dakhl-mdb-last-slide {
                background: rgba(255, 255, 255, 0.18);
                border: 2px dashed rgba(255, 255, 255, 0.6);
                border-radius: 14px;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 8px;
                width: 100%;
                text-decoration: none;
                color: #ffffff;
                padding: 16px;
                box-sizing: border-box;
                text-align: center;
            }
            .dakhl-mdb-last-icon {
                width: 36px;
                height: 36px;
                background: #ffffff;
                color: #db2777;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .dakhl-mdb-last-icon svg {
                width: 18px;
                height: 18px;
            }
            .dakhl-mdb-last-text {
                font-size: 13px;
                font-weight: 800;
            }
        </style>

        <?php
        $box_classes = ['dakhl-mdb-box'];
        if ($settings['edge_to_edge'] === 'yes') {
            $box_classes[] = 'is-edge-to-edge';
        }
        ?>
        <div class="<?php echo esc_attr(implode(' ', $box_classes)); ?>" id="<?php echo esc_attr($id); ?>">
            
            <!-- Header -->
            <div class="dakhl-mdb-header">
                
                <!-- Right: Title -->
                <div class="dakhl-mdb-title-wrap">
                    <?php if (!empty($settings['title'])): ?>
                        <h3 class="dakhl-mdb-title"><?php echo esc_html($settings['title']); ?></h3>
                    <?php endif; ?>
                </div>

                <!-- Center: Countdown Timer -->
                <?php if ($settings['show_timer'] === 'yes'): ?>
                    <div class="dakhl-mdb-timer" data-target="<?php echo esc_attr($target_timestamp); ?>">
                        <span class="dakhl-mdb-time-digit dakhl-mdb-sec">۰۰</span>
                        <span class="dakhl-mdb-time-sep">:</span>
                        <span class="dakhl-mdb-time-digit dakhl-mdb-min">۰۰</span>
                        <span class="dakhl-mdb-time-sep">:</span>
                        <span class="dakhl-mdb-time-digit dakhl-mdb-hour">۰۰</span>
                    </div>
                <?php endif; ?>

                <!-- Left: See All -->
                <?php if ($settings['show_see_all'] === 'yes' && !empty($settings['see_all_text'])): ?>
                    <a href="<?php echo esc_url($see_all_url); ?>" class="dakhl-mdb-see-all">
                        <span><?php echo esc_html($settings['see_all_text']); ?></span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                    </a>
                <?php endif; ?>

            </div>

            <!-- Swiper Carousel -->
            <div class="swiper swiper-container dakhl-mdb-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                <div class="swiper-wrapper">
                    
                    <?php if ($has_products): 
                        while ($query->have_posts()): $query->the_post();
                            $product_id = get_the_ID();
                            $product = wc_get_product($product_id);
                            if (!$product || !$product->is_visible()) continue;

                            $title = $product->get_name();
                            $link = get_permalink($product_id);
                            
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
                                    $brands = wp_get_post_terms($product_id, $btax);
                                    if (!empty($brands) && !is_wp_error($brands)) {
                                        $brand_name = $brands[0]->name;
                                        break;
                                    }
                                }
                            }

                            // Price & Discount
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
                            <a href="<?php echo esc_url($link); ?>" class="dakhl-mdb-card <?php echo !$is_in_stock ? 'is-out-of-stock' : ''; ?>">
                                <!-- 1. Top Section: Image -->
                                <div class="dakhl-mdb-card-img">
                                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($title); ?>" width="300" height="300" loading="lazy" decoding="async">
                                    <?php if (!$is_in_stock): ?>
                                        <span class="dakhl-out-of-stock-tag">ناموجود</span>
                                    <?php endif; ?>
                                </div>

                                <!-- Card Body -->
                                <div class="dakhl-mdb-card-body">
                                    <?php if (!empty($brand_name)): ?>
                                        <div class="dakhl-mdb-brand"><span><?php echo esc_html($brand_name); ?></span></div>
                                    <?php endif; ?>

                                    <!-- 2. Middle Section: Title -->
                                    <div class="dakhl-mdb-card-title"><?php echo esc_html($title); ?></div>

                                    <!-- 3. Bottom Section: Prices -->
                                    <div class="dakhl-mdb-price-wrap <?php echo !$is_in_stock ? 'is-out-of-stock' : ''; ?>">
                                        <?php if (!$is_in_stock): ?>
                                            <div class="dakhl-out-of-stock-price-lbl">ناموجود</div>
                                        <?php elseif ($discount_percent > 0): ?>
                                            <div class="dakhl-mdb-price-top">
                                                <span class="dakhl-mdb-badge"><?php echo $this->to_persian_num($discount_percent); ?>٪</span>
                                                <del class="dakhl-mdb-reg-price"><?php echo $this->to_persian_num(number_format(floatval($reg_price))); ?></del>
                                            </div>
                                            <div class="dakhl-mdb-price-bottom">
                                                <span class="dakhl-mdb-final-num"><?php echo $this->to_persian_num(number_format(floatval($sale_price))); ?></span>
                                                <span class="dakhl-mdb-toman-unit"><span class="dakhl-toman-custom">توما<span class="dakhl-toman-n">ن</span></span></span>
                                            </div>
                                        <?php else: ?>
                                            <div class="dakhl-mdb-price-top">
                                                <span class="dakhl-mdb-price-empty"></span>
                                            </div>
                                            <div class="dakhl-mdb-price-bottom">
                                                <span class="dakhl-mdb-final-num"><?php echo $this->to_persian_num(number_format(floatval($sale_price))); ?></span>
                                                <span class="dakhl-mdb-toman-unit"><span class="dakhl-toman-custom">توما<span class="dakhl-toman-n">ن</span></span></span>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </a>
                        </div>
                    <?php 
                        endwhile; 
                        wp_reset_postdata();
                    else: 
                    ?>
                        <div class="swiper-slide" style="width: 100%;">
                            <div style="color: #ffffff; padding: 25px 15px; font-weight: 700; font-size: 13px; text-align: center; width: 100%;">
                                محصولی در این دسته‌بندی یافت نشد.
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Last Slide: See All -->
                    <div class="swiper-slide">
                        <a href="<?php echo esc_url($see_all_url); ?>" class="dakhl-mdb-last-slide">
                            <div class="dakhl-mdb-last-icon">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>
                            </div>
                            <span class="dakhl-mdb-last-text">مشاهده همه محصولات</span>
                        </a>
                    </div>

                </div>
            </div>

        </div>

        <script>
        (function() {
            var id = '<?php echo esc_js($id); ?>';

            // Timer Logic
            var initTimer = function() {
                var $timer = jQuery('#' + id + ' .dakhl-mdb-timer');
                if (!$timer.length) return;

                var targetTs = parseInt($timer.data('target'), 10);
                if (!targetTs) return;

                var toFa = function(n) {
                    var s = n < 10 ? '0' + n : '' + n;
                    var en = ['0','1','2','3','4','5','6','7','8','9'];
                    var fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                    return s.replace(/[0-9]/g, function(w){ return fa[+w]; });
                };

                var updateTime = function() {
                    var now = Math.floor(Date.now() / 1000);
                    var diff = targetTs - now;
                    if (diff <= 0) {
                        diff = 0;
                    }
                    var hours = Math.floor(diff / 3600);
                    var mins = Math.floor((diff % 3600) / 60);
                    var secs = diff % 60;

                    $timer.find('.dakhl-mdb-hour').text(toFa(hours));
                    $timer.find('.dakhl-mdb-min').text(toFa(mins));
                    $timer.find('.dakhl-mdb-sec').text(toFa(secs));
                };

                updateTime();
                setInterval(updateTime, 1000);
            };

            // Swiper Init
            var initSwiper = function() {
                var $wrapper = jQuery('#' + id);
                if (!$wrapper.length) return;

                var $swiperContainer = $wrapper.find('.dakhl-mdb-swiper');
                if (!$swiperContainer.length) return;

                var swiperSettings = $swiperContainer.data('settings');
                if (typeof swiperSettings === 'string') {
                    try { swiperSettings = JSON.parse(swiperSettings); } catch(e){}
                }
                swiperSettings = swiperSettings || {};

                // Ensure compatibility with Swiper 5/6/7/8/9/10/11 for freeMode
                if (swiperSettings.freeMode) {
                    if (typeof Swiper !== 'undefined' && Swiper.version && parseInt(Swiper.version, 10) < 7) {
                        swiperSettings.freeMode = true;
                        swiperSettings.freeModeMomentum = true;
                        swiperSettings.freeModeSticky = false;
                    }
                }

                if ($swiperContainer[0]) {
                    if ($swiperContainer[0].swiper) {
                        $swiperContainer[0].swiper.destroy(true, true);
                    }
                    new Swiper($swiperContainer[0], swiperSettings);
                }
            };

            var runInit = function() {
                initTimer();
                var attempts = 0;
                var tryInit = function() {
                    if (typeof Swiper !== 'undefined') {
                        initSwiper();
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
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-mobile-deal-box.default', function() {
                    runInit();
                });
            }
        })();
        </script>
        <?php
    }
}
