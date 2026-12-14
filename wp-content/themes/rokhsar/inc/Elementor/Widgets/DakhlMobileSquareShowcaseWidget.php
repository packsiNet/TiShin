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

class DakhlMobileSquareShowcaseWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-mobile-square-showcase';
    }

    public function get_title() {
        return __('ویترین جادویی موبایل', 'dakhl');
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

    protected function register_controls() {

        // ==================== CONTENT: HEADER ==================== //
        $this->start_controls_section(
            'section_header',
            [
                'label' => __('سربرگ و عنوان (اختیاری)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'header_title',
            [
                'label'       => __('عنوان بالای ویترین', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('مثلاً: ویترین منتخب یا برندهای برتر', 'dakhl'),
                'label_block' => true,
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: ITEMS ==================== //
        $this->start_controls_section(
            'section_items',
            [
                'label' => __('کارت‌ها و آیتم‌های ویترین', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'image',
            [
                'label'   => __('تصویر کارت (مربعی / سه‌بعدی)', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'title',
            [
                'label'       => __('عنوان برند / محصول', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('نام برند', 'dakhl'),
                'placeholder' => __('مثلاً: فانوما یا هراند', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'subtitle',
            [
                'label'       => __('متن تخفیف یا زیرعنوان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('تا ۸۰٪ تخفیف', 'dakhl'),
                'placeholder' => __('مثلاً: تا ۲۵٪ تخفیف یا بهترین قیمت', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'btn_text',
            [
                'label'   => __('متن دکمه', 'dakhl'),
                'type'    => Controls_Manager::TEXT,
                'default' => __('مشاهده و خرید', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'       => __('لینک هدایت', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/brand',
                'default'     => [
                    'url' => '#',
                ],
            ]
        );

        $this->add_control(
            'items_list',
            [
                'label'       => __('لیست کارت‌ها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    [
                        'title'    => 'هراند',
                        'subtitle' => 'بهترین قیمت',
                        'btn_text' => 'مشاهده و خرید',
                    ],
                    [
                        'title'    => 'کنلامکس',
                        'subtitle' => 'تا ۲۵٪ تخفیف',
                        'btn_text' => 'مشاهده و خرید',
                    ],
                    [
                        'title'    => 'فانوما',
                        'subtitle' => 'تا ۸۰٪ تخفیف',
                        'btn_text' => 'مشاهده و خرید',
                    ],
                    [
                        'title'    => 'اشااونی',
                        'subtitle' => 'تا ۳۰٪ تخفیف',
                        'btn_text' => 'مشاهده و خرید',
                    ],
                ],
                'title_field' => '{{{ title }}} - {{{ subtitle }}}',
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
                    '{{WRAPPER}} .dakhl-mss-box.is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important;',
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

        $this->add_control(
            'show_btn',
            [
                'label'        => __('نمایش دکمه پایین کارت', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: CARDS ==================== //
        $this->start_controls_section(
            'style_section_card',
            [
                'label' => __('استایل کارت‌های ویترین', 'dakhl'),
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
                    '{{WRAPPER}} .dakhl-mss-card' => 'background-color: {{VALUE}} !important;',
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
                    '{{WRAPPER}} .dakhl-mss-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('حاشیه دور کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mss-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_shadow',
                'label'    => __('سایه کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mss-card',
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان برند', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mss-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mss-title',
            ]
        );

        $this->add_control(
            'subtitle_color',
            [
                'label'     => __('رنگ زیرعنوان / تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mss-subtitle' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'subtitle_typography',
                'label'    => __('تایپوگرافی زیرعنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mss-subtitle',
            ]
        );

        $this->add_control(
            'btn_bg',
            [
                'label'     => __('پس‌زمینه دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f1f5f9',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mss-btn' => 'background-color: {{VALUE}} !important;',
                ],
                'condition' => ['show_btn' => 'yes'],
            ]
        );

        $this->add_control(
            'btn_color',
            [
                'label'     => __('رنگ متن دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mss-btn' => 'color: {{VALUE}} !important;',
                ],
                'condition' => ['show_btn' => 'yes'],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'btn_typography',
                'label'     => __('تایپوگرافی دکمه', 'dakhl'),
                'selector'  => '{{WRAPPER}} .dakhl-mss-btn',
                'condition' => ['show_btn' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'btn_border_radius',
            [
                'label'     => __('گردی گوشه‌های دکمه', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => ['px' => ['min' => 0, 'max' => 30]],
                'default'   => ['size' => 8],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mss-btn' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
                'condition' => ['show_btn' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'btn_padding',
            [
                'label'      => __('پدینگ دکمه', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mss-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
                'condition'  => ['show_btn' => 'yes'],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $items = !empty($settings['items_list']) ? $settings['items_list'] : [];
        if (empty($items)) {
            return;
        }

        $id = 'dakhl-mss-' . $this->get_id();
        $edge_to_edge = ($settings['edge_to_edge'] === 'yes');
        $slides_count = !empty($settings['slides_to_show']['size']) ? floatval($settings['slides_to_show']['size']) : 2.3;
        $gap = isset($settings['card_gap']['size']) ? intval($settings['card_gap']['size']) : 10;
        $show_btn = ($settings['show_btn'] === 'yes');

        $box_classes = ['dakhl-mss-box'];
        if ($edge_to_edge) {
            $box_classes[] = 'is-edge-to-edge';
        }

        $swiper_settings = [
            'slidesPerView'             => $slides_count,
            'spaceBetween'              => $gap,
            'speed'                     => 350,
            'observer'                  => true,
            'observeParents'            => true,
            'a11y'                      => false,
            'preventClicks'             => false,
            'preventClicksPropagation'  => false,
            'touchStartPreventDefault'  => false,
            'watchOverflow'             => true,
        ];
        ?>

        <style>
            .dakhl-mss-box {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 16px auto;
                font-family: inherit;
            }

            .dakhl-mss-box.is-edge-to-edge {
                margin-left: -15px !important;
                margin-right: -15px !important;
                width: calc(100% + 30px) !important;
            }
            .dakhl-mss-box.is-edge-to-edge .dakhl-mss-header {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }
            .dakhl-mss-box.is-edge-to-edge .dakhl-mss-swiper {
                padding-left: 15px !important;
                padding-right: 15px !important;
            }

            /* Header */
            .dakhl-mss-header {
                padding: 0 4px 10px 4px;
            }
            .dakhl-mss-header-title {
                font-size: 16px;
                font-weight: 900;
                color: #0f172a;
                margin: 0;
                line-height: 1.3;
                letter-spacing: -0.3px;
            }

            /* Swiper Area */
            .dakhl-mss-swiper {
                width: 100%;
                overflow: hidden;
                padding: 4px 2px 8px 2px;
            }
            .dakhl-mss-swiper .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
            }

            /* Showcase Card */
            .dakhl-mss-card {
                background: #ffffff;
                border: 1px solid #f1f5f9;
                border-radius: 14px;
                padding: 10px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                width: 100%;
                text-decoration: none;
                box-sizing: border-box;
                position: relative;
                box-shadow: 0 2px 6px rgba(0,0,0,0.02);
            }

            .dakhl-mss-img-wrap {
                position: relative;
                width: 100%;
                aspect-ratio: 1 / 1;
                border-radius: 10px;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
                margin-bottom: 8px;
                background: #f8fafc;
            }
            .dakhl-mss-img-wrap img {
                width: 100%;
                height: 100%;
                object-fit: contain;
                display: block;
            }

            .dakhl-mss-info {
                display: flex;
                flex-direction: column;
                gap: 2px;
                margin-bottom: 8px;
                text-align: right;
            }
            .dakhl-mss-title {
                font-size: 13px;
                font-weight: 800;
                color: #0f172a;
                margin: 0;
                line-height: 1.3;
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .dakhl-mss-subtitle {
                font-size: 11px;
                font-weight: 700;
                color: var(--dakhl-primary, #0284c7);
                margin: 0;
                line-height: 1.3;
            }

            /* Action Button */
            .dakhl-mss-btn {
                width: 100%;
                background: #f1f5f9;
                color: #0f172a;
                font-size: 11px;
                font-weight: 700;
                padding: 6px 8px;
                border-radius: 8px;
                text-align: center;
                box-sizing: border-box;
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 4px;
                line-height: 1.2;
                white-space: nowrap;
            }
            .dakhl-mss-btn span {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
            }
            .dakhl-mss-btn svg {
                width: 12px;
                height: 12px;
                flex-shrink: 0;
            }
        </style>

        <div class="<?php echo esc_attr(implode(' ', $box_classes)); ?>" id="<?php echo esc_attr($id); ?>">
            
            <!-- Header -->
            <?php if (!empty($settings['header_title'])): ?>
                <div class="dakhl-mss-header">
                    <h3 class="dakhl-mss-header-title"><?php echo esc_html($settings['header_title']); ?></h3>
                </div>
            <?php endif; ?>

            <!-- Swiper Slider Area -->
            <div class="swiper swiper-container dakhl-mss-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                <div class="swiper-wrapper">
                    <?php foreach ($items as $item): 
                        $img_url = !empty($item['image']['url']) ? $item['image']['url'] : Utils::get_placeholder_image_src();
                        $title = !empty($item['title']) ? $item['title'] : '';
                        $subtitle = !empty($item['subtitle']) ? $item['subtitle'] : '';
                        $btn_text = !empty($item['btn_text']) ? $item['btn_text'] : __('مشاهده و خرید', 'dakhl');
                        $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '#';
                        $target = !empty($item['link']['is_external']) ? ' target="_blank"' : '';
                        $nofollow = !empty($item['link']['nofollow']) ? ' rel="nofollow"' : '';
                    ?>
                        <div class="swiper-slide">
                            <a href="<?php echo esc_url($link_url); ?>" class="dakhl-mss-card"<?php echo $target . $nofollow; ?>>
                                
                                <!-- Image -->
                                <div class="dakhl-mss-img-wrap">
                                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($title); ?>" width="300" height="300" loading="lazy" decoding="async">
                                </div>

                                <!-- Info -->
                                <div class="dakhl-mss-info">
                                    <?php if (!empty($title)): ?>
                                        <h4 class="dakhl-mss-title"><?php echo esc_html($title); ?></h4>
                                    <?php endif; ?>
                                    <?php if (!empty($subtitle)): ?>
                                        <span class="dakhl-mss-subtitle"><?php echo esc_html($subtitle); ?></span>
                                    <?php endif; ?>
                                </div>

                                <!-- Button -->
                                <?php if ($show_btn && !empty($btn_text)): ?>
                                    <div class="dakhl-mss-btn">
                                        <span><?php echo esc_html($btn_text); ?></span>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                                    </div>
                                <?php endif; ?>

                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

        </div>

        <script>
        (function($) {
            'use strict';
            var widgetId = '<?php echo esc_js($id); ?>';

            var initMobileSquareShowcase = function() {
                var $wrapper = $('#' + widgetId);
                if (!$wrapper.length) return;

                var $swiperContainer = $wrapper.find('.dakhl-mss-swiper');
                if (!$swiperContainer.length) return;

                $swiperContainer.each(function() {
                    var el = this;
                    if (el.swiper) {
                        el.swiper.update();
                        return;
                    }
                    var config = $(el).data('settings') || {};
                    config.a11y = false;
                    config.preventClicks = false;
                    if (typeof Swiper !== 'undefined') {
                        new Swiper(el, config);
                    }
                });
            };

            $(document).ready(function() {
                initMobileSquareShowcase();
            });

            $(window).on('elementor/frontend/init', function() {
                if (typeof elementorFrontend !== 'undefined' && elementorFrontend.hooks) {
                    elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-mobile-square-showcase.default', function($scope) {
                        initMobileSquareShowcase();
                    });
                }
            });
        })(jQuery);
        </script>
        <?php
    }
}
