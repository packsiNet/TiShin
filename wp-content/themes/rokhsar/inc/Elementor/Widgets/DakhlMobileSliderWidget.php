<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Utils;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlMobileSliderWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-mobile-slider';
    }

    public function get_title() {
        return __('اسلایدر تصویر موبایل', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-slides';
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

        // ==================== CONTENT: SLIDES ==================== //
        $this->start_controls_section(
            'section_slides',
            [
                'label' => __('اسلایدهای بنر موبایل', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'image',
            [
                'label'   => __('تصویر اسلاید', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'       => __('لینک اسلاید', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/campaign',
                'default'     => ['url' => '#'],
            ]
        );

        $repeater->add_control(
            'alt_text',
            [
                'label'       => __('متن جایگزین (سئو)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('عنوان بنر', 'dakhl'),
            ]
        );

        $this->add_control(
            'slides_list',
            [
                'label'       => __('لیست اسلایدها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    ['image' => ['url' => Utils::get_placeholder_image_src()]],
                    ['image' => ['url' => Utils::get_placeholder_image_src()]],
                    ['image' => ['url' => Utils::get_placeholder_image_src()]],
                ],
                'title_field' => 'اسلاید شماره {{{ _id }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: SLIDER SETTINGS ==================== //
        $this->start_controls_section(
            'section_slider_settings',
            [
                'label' => __('تنظیمات اسلایدر و حالت چسبیده به لبه', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'edge_to_edge',
            [
                'label'        => __('چسبیدن به لبه‌های صفحه (حذف فاصله خالی)', 'dakhl'),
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
                'label'      => __('میزان نفوذ به لبه‌ها (Negative Margin px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'    => [
                    'size' => 15,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mobile-slider-wrap' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->add_control(
            'centered_slides',
            [
                'label'        => __('پیش‌نمایش اسلایدهای کناری (Peek Mode)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر (تمام‌عرض ۱۰۰٪)', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('در صورت خاموش بودن، هر اسلاید ۱۰۰٪ تمام‌عرض کادر را بدون پیش‌نمایش کناره‌ها پر می‌کند.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'slide_width_percent',
            [
                'label'   => __('عرض اسلاید وسط (درصد)', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    '%' => [
                        'min' => 60,
                        'max' => 100,
                    ],
                ],
                'default' => [
                    'unit' => '%',
                    'size' => 92,
                ],
                'tablet_default' => [
                    'unit' => '%',
                    'size' => 90,
                ],
                'mobile_default' => [
                    'unit' => '%',
                    'size' => 92,
                ],
                'condition' => ['centered_slides' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'space_between',
            [
                'label'   => __('فاصله بین اسلایدها (px)', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default' => [
                    'size' => 10,
                ],
            ]
        );

        $this->add_control(
            'loop',
            [
                'label'        => __('چرخش بی‌نهایت (Loop)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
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
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'autoplay_speed',
            [
                'label'     => __('سرعت اسلاید خودکار (میلی‌ثانیه)', 'dakhl'),
                'type'      => Controls_Manager::NUMBER,
                'default'   => 4000,
                'condition' => ['autoplay' => 'yes'],
            ]
        );

        $this->add_control(
            'show_pagination',
            [
                'label'        => __('نمایش نقطه‌های ناوبری (Pagination Dots)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: SLIDES ==================== //
        $this->start_controls_section(
            'style_slides_section',
            [
                'label' => __('استایل اسلاید و نقطه‌ها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'slide_aspect_ratio',
            [
                'label'   => __('نسبت ابعاد بنر (Aspect Ratio)', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'auto'   => __('طبیعی (اندازه و نسبت خودکار عکس)', 'dakhl'),
                    '2/1'    => __('استاندارد موبایل (۲:۱)', 'dakhl'),
                    '2.2/1'  => __('کشیده موبایل (۲.۲:۱)', 'dakhl'),
                    '16/9'   => __('عریض (۱۶:۹)', 'dakhl'),
                    'custom' => __('ارتفاع دستی به پیکسل (px)', 'dakhl'),
                ],
                'default' => 'auto',
            ]
        );

        $this->add_responsive_control(
            'slide_height',
            [
                'label'      => __('ارتفاع دستی اسلاید (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 100,
                        'max' => 500,
                    ],
                ],
                'default'    => [
                    'size' => 180,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ms-slide-inner' => 'height: {{SIZE}}{{UNIT}} !important; aspect-ratio: unset !important;',
                ],
                'condition'  => ['slide_aspect_ratio' => 'custom'],
            ]
        );

        $this->add_responsive_control(
            'slide_border_radius',
            [
                'label'     => __('گردی گوشه‌های بنر', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default'   => [
                    'size' => 16,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ms-slide-inner, {{WRAPPER}} .dakhl-ms-slide-inner img' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'slide_shadow',
                'label'    => __('سایه بنر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ms-slide-inner',
            ]
        );

        // Pagination Style
        $this->add_control(
            'pagination_style_heading',
            [
                'label'     => __('استایل نقطه‌های ناوبری (Dots)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
                'condition' => ['show_pagination' => 'yes'],
            ]
        );

        $this->add_control(
            'dot_active_color',
            [
                'label'     => __('رنگ نقطه فعال (Active Dot)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ms-pagination .swiper-pagination-bullet-active' => 'background: {{VALUE}} !important; opacity: 1 !important;',
                ],
                'condition' => ['show_pagination' => 'yes'],
            ]
        );

        $this->add_control(
            'dot_inactive_color',
            [
                'label'     => __('رنگ نقطه‌های غیرفعال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.45)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ms-pagination .swiper-pagination-bullet:not(.swiper-pagination-bullet-active)' => 'background: {{VALUE}} !important;',
                ],
                'condition' => ['show_pagination' => 'yes'],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $slides = !empty($settings['slides_list']) ? $settings['slides_list'] : [];
        if (empty($slides)) {
            return;
        }

        $id = 'dakhl-mobile-slider-' . $this->get_id();
        $edge_to_edge = ($settings['edge_to_edge'] === 'yes');
        $centered = ($settings['centered_slides'] === 'yes');
        $show_pagination = ($settings['show_pagination'] === 'yes');
        $space_between = isset($settings['space_between']['size']) ? intval($settings['space_between']['size']) : 10;
        $slide_width = !empty($settings['slide_width_percent']['size']) ? intval($settings['slide_width_percent']['size']) : 88;

        // Ratio css
        $ratio_css = '2 / 1';
        if (!empty($settings['slide_aspect_ratio'])) {
            if ($settings['slide_aspect_ratio'] === 'auto') {
                $ratio_css = 'auto';
            } elseif ($settings['slide_aspect_ratio'] === 'custom') {
                $ratio_css = 'unset';
            } else {
                $ratio_css = str_replace('/', ' / ', $settings['slide_aspect_ratio']);
            }
        }

        $swiper_settings = [
            'slidesPerView'  => $centered ? 'auto' : 1,
            'centeredSlides' => $centered,
            'spaceBetween'   => $space_between,
            'speed'          => 450,
            'loop'           => ($settings['loop'] === 'yes'),
            'observer'       => true,
            'observeParents' => true,
        ];

        if ($show_pagination) {
            $swiper_settings['pagination'] = [
                'el'        => '#' . $id . ' .dakhl-ms-pagination',
                'clickable' => true,
            ];
        }

        if ($settings['autoplay'] === 'yes') {
            $swiper_settings['autoplay'] = [
                'delay'                => absint($settings['autoplay_speed']),
                'disableOnInteraction' => false,
                'pauseOnMouseEnter'    => true,
            ];
        }
        ?>

        <style>
            .dakhl-mobile-slider-wrap {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 10px 0;
                overflow: hidden;
            }

            <?php if ($edge_to_edge): ?>
                .dakhl-mobile-slider-wrap {
                    margin-left: -15px !important;
                    margin-right: -15px !important;
                    width: calc(100% + 30px) !important;
                }
            <?php endif; ?>

            .dakhl-ms-swiper {
                position: relative;
                width: 100%;
                overflow: hidden;
                padding: 4px 0 16px 0;
            }
            .dakhl-ms-swiper:not(.swiper-initialized) .swiper-wrapper {
                display: flex;
                overflow: hidden;
            }
            .dakhl-ms-swiper:not(.swiper-initialized) .swiper-slide:not(:first-child) {
                display: none;
            }

            .dakhl-ms-swiper .swiper-slide {
                box-sizing: border-box;
                height: auto;
                display: flex;
                flex-shrink: 0;
                <?php if ($centered): ?>
                    width: <?php echo $slide_width; ?>% !important;
                <?php else: ?>
                    width: 100% !important;
                <?php endif; ?>
                transition: transform 0.3s ease, opacity 0.3s ease;
            }

            <?php if ($centered): ?>
                .dakhl-ms-swiper .swiper-slide:not(.swiper-slide-active) {
                    opacity: 0.85;
                }
            <?php endif; ?>

            .dakhl-ms-slide-inner {
                position: relative;
                width: 100%;
                display: block;
                overflow: hidden;
                border-radius: 16px;
                text-decoration: none;
                box-sizing: border-box;
                <?php if ($ratio_css !== 'auto' && $ratio_css !== 'unset'): ?>
                    aspect-ratio: <?php echo $ratio_css; ?>;
                <?php endif; ?>
                box-shadow: 0 4px 14px rgba(0,0,0,0.06);
            }

            .dakhl-ms-slide-inner img {
                width: 100%;
                display: block;
                border-radius: 16px;
                <?php if ($ratio_css === 'auto'): ?>
                    height: auto;
                    object-fit: contain;
                <?php else: ?>
                    height: 100%;
                    object-fit: cover;
                <?php endif; ?>
            }

            /* Pagination Bullets - Solid Fixed Center */
            .dakhl-ms-pagination {
                position: absolute;
                bottom: 24px !important;
                left: 0 !important;
                right: 0 !important;
                width: 100% !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                gap: 6px !important;
                z-index: 10;
                pointer-events: auto;
                margin: 0 auto !important;
                text-align: center !important;
                transform: none !important;
            }

            .dakhl-ms-pagination .swiper-pagination-bullet {
                width: 6px !important;
                height: 6px !important;
                background: rgba(255, 255, 255, 0.5) !important;
                border-radius: 10px !important;
                transition: width 0.3s ease, background 0.3s ease, opacity 0.3s ease !important;
                opacity: 1 !important;
                margin: 0 !important;
                display: inline-block !important;
                flex-shrink: 0;
            }

            .dakhl-ms-pagination .swiper-pagination-bullet-active {
                width: 18px !important;
                height: 6px !important;
                background: #ffffff !important;
                border-radius: 10px !important;
                opacity: 1 !important;
            }
        </style>

        <div class="dakhl-mobile-slider-wrap" id="<?php echo esc_attr($id); ?>">
            <div class="swiper swiper-container dakhl-ms-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                <div class="swiper-wrapper">
                    <?php foreach ($slides as $index => $item): 
                        $img_url = !empty($item['image']['url']) ? $item['image']['url'] : Utils::get_placeholder_image_src();
                        $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '';
                        $alt_text = !empty($item['alt_text']) ? $item['alt_text'] : 'اسلایدر موبایل';
                        $is_external = !empty($item['link']['is_external']) ? ' target="_blank"' : '';
                        $nofollow = !empty($item['link']['nofollow']) ? ' rel="nofollow"' : '';
                        $img_loading_attr = ($index === 0) ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"';
                    ?>
                        <div class="swiper-slide">
                            <?php if (!empty($link_url) && $link_url !== '#'): ?>
                                <a href="<?php echo esc_url($link_url); ?>" class="dakhl-ms-slide-inner"<?php echo $is_external . $nofollow; ?>>
                                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($alt_text); ?>" width="768" height="384" <?php echo $img_loading_attr; ?> decoding="async">
                                </a>
                            <?php else: ?>
                                <div class="dakhl-ms-slide-inner">
                                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($alt_text); ?>" width="768" height="384" <?php echo $img_loading_attr; ?> decoding="async">
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($show_pagination): ?>
                    <div class="dakhl-ms-pagination"></div>
                <?php endif; ?>
            </div>
        </div>

        <script>
        (function() {
            var initMobileSlider = function() {
                var $wrapper = jQuery('#<?php echo esc_js($id); ?>');
                if (!$wrapper.length) return;

                var $swiperContainer = $wrapper.find('.dakhl-ms-swiper');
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
                        initMobileSlider();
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
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-mobile-slider.default', function() {
                    runInit();
                });
            }
        })();
        </script>
        <?php
    }
}
