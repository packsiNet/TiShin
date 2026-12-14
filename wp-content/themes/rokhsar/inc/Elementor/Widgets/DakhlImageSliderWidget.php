<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Control_Media;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlImageSliderWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-image-slider';
    }

    public function get_title() {
        return __('اسلایدر تصویر دسکتاپ', 'dakhl');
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

        $this->start_controls_section(
            'content_section',
            [
                'label' => __('اسلایدها', 'dakhl'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'image',
            [
                'label' => __('انتخاب تصویر', 'dakhl'),
                'type' => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label' => __('لینک (اختیاری)', 'dakhl'),
                'type' => Controls_Manager::URL,
                'placeholder' => __('https://your-link.com', 'dakhl'),
                'show_external' => true,
                'default' => [
                    'url' => '',
                    'is_external' => true,
                    'nofollow' => true,
                ],
            ]
        );

        $this->add_control(
            'slides',
            [
                'label' => __('لیست اسلایدها', 'dakhl'),
                'type' => Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'default' => [
                    [
                        'image' => [
                            'url' => Utils::get_placeholder_image_src(),
                        ],
                    ],
                    [
                        'image' => [
                            'url' => Utils::get_placeholder_image_src(),
                        ],
                    ],
                    [
                        'image' => [
                            'url' => Utils::get_placeholder_image_src(),
                        ],
                    ],
                ],
                'title_field' => __('اسلاید تصویر', 'dakhl'),
            ]
        );

        $this->add_group_control(
            Group_Control_Image_Size::get_type(),
            [
                'name' => 'image',
                'default' => 'full',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'settings_section',
            [
                'label' => __('تنظیمات اسلایدر', 'dakhl'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'nav_icon_name',
            [
                'label' => __('نام آیکون دکمه‌های ناوبری', 'dakhl'),
                'type' => Controls_Manager::TEXT,
                'placeholder' => 'مثلاً: arrow-left-2 یا fi-sr-arrow-small-left',
                'description' => __('نام آیکون را از بخش «تنظیمات رخسار > کتابخانه آیکون‌ها» کپی کرده و اینجا قرار دهید (جهت آیکون برای دکمه مخالف به صورت خودکار برعکس می‌شود).', 'dakhl'),
            ]
        );

        $this->add_control(
            'autoplay',
            [
                'label' => __('پخش خودکار', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'autoplay_speed',
            [
                'label' => __('سرعت پخش خودکار (میلی‌ثانیه)', 'dakhl'),
                'type' => Controls_Manager::NUMBER,
                'default' => 3000,
                'condition' => [
                    'autoplay' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'infinite',
            [
                'label' => __('حلقه بی‌نهایت', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_navigation',
            [
                'label' => __('نمایش دکمه‌های ناوبری (فلش‌ها)', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'show_pagination',
            [
                'label' => __('نمایش نقطه‌ها (Pagination)', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->end_controls_section();

        $this->start_controls_section(
            'style_section',
            [
                'label' => __('استایل اسلایدر', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'slide_width',
            [
                'label' => __('عرض اسلاید مرکزی', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px', '%', 'vw'],
                'range' => [
                    'px' => [
                        'min' => 200,
                        'max' => 1600,
                        'step' => 10,
                    ],
                    '%' => [
                        'min' => 10,
                        'max' => 100,
                    ],
                ],
                'default' => [
                    'unit' => '%',
                    'size' => 87,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-swiper-container .swiper-slide' => 'width: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );
        
        $this->add_responsive_control(
            'space_between',
            [
                'label' => __('فاصله بین اسلایدها (px)', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 100,
                    ],
                ],
                'default' => [
                    'size' => 15,
                ],
            ]
        );

        $this->add_responsive_control(
            'nav_position',
            [
                'label' => __('فاصله دکمه‌ها از کناره', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range' => [
                    'px' => [
                        'min' => -50,
                        'max' => 300,
                        'step' => 5,
                    ],
                    '%' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 20,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-swiper-prev' => 'right: {{SIZE}}{{UNIT}} !important;',
                    '{{WRAPPER}} .dakhl-swiper-next' => 'left: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'opacity_inactive',
            [
                'label' => __('شفافیت اسلایدهای کناری', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 1,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'size' => 0.5,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-swiper-container .swiper-slide:not(.swiper-slide-active)' => 'opacity: {{SIZE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'heading_nav_style',
            [
                'label' => __('استایل دکمه‌های ناوبری', 'dakhl'),
                'type' => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->start_controls_tabs('nav_style_tabs');

        // Normal Tab
        $this->start_controls_tab(
            'nav_style_normal_tab',
            [
                'label' => __('عادی', 'dakhl'),
            ]
        );

        $this->add_control(
            'nav_icon_color',
            [
                'label' => __('رنگ آیکون', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => '#27272a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-swiper-nav svg, {{WRAPPER}} .dakhl-swiper-nav svg *' => 'fill: {{VALUE}} !important; color: {{VALUE}} !important; stroke: {{VALUE}} !important; filter: none !important;',
                ],
            ]
        );

        $this->add_control(
            'nav_bg_color',
            [
                'label' => __('رنگ پس‌زمینه دکمه', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-swiper-nav' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        // Hover Tab
        $this->start_controls_tab(
            'nav_style_hover_tab',
            [
                'label' => __('هاور', 'dakhl'),
            ]
        );

        $this->add_control(
            'nav_hover_icon_color',
            [
                'label' => __('رنگ آیکون در هاور', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-swiper-nav:hover svg, {{WRAPPER}} .dakhl-swiper-nav:hover svg *' => 'fill: {{VALUE}} !important; color: {{VALUE}} !important; stroke: {{VALUE}} !important; filter: none !important;',
                ],
            ]
        );

        $this->add_control(
            'nav_hover_bg_color',
            [
                'label' => __('رنگ پس‌زمینه دکمه در هاور', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-swiper-nav:hover' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_responsive_control(
            'nav_btn_size',
            [
                'label' => __('اندازه دکمه ناوبری', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 24,
                        'max' => 80,
                    ],
                ],
                'default' => [
                    'size' => 44,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-swiper-nav' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'nav_icon_size',
            [
                'label' => __('اندازه آیکون', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 12,
                        'max' => 50,
                    ],
                ],
                'default' => [
                    'size' => 20,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-swiper-nav svg' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if (empty($settings['slides'])) {
            return;
        }

        $id = 'swiper-' . $this->get_id();

        // Custom icon resolution
        $icon_svg = '';

        if (!empty($settings['nav_icon_name'])) {
            $icon_name = sanitize_file_name($settings['nav_icon_name']);
            $icon_path = get_template_directory() . '/assets/icons/' . $icon_name . '.svg';
            if (file_exists($icon_path)) {
                $icon_svg = file_get_contents($icon_path);
            }
        }

        // Fallback default SVG arrow
        if (empty($icon_svg)) {
            $default_path = get_template_directory() . '/assets/icons/arrow-left.svg';
            if (file_exists($default_path)) {
                $icon_svg = file_get_contents($default_path);
            } else {
                $icon_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>';
            }
        }

        $space_between = isset($settings['space_between']['size']) ? intval($settings['space_between']['size']) : 15;
        $slides = $settings['slides'];

        // If loop is enabled and slides count is less than 6, duplicate slides to ensure smooth infinite centered loop without gaps
        $is_loop = ($settings['infinite'] === 'yes' && count($slides) > 1);
        if ($is_loop && count($slides) < 6) {
            $original_slides = $slides;
            while (count($slides) < 6) {
                $slides = array_merge($slides, $original_slides);
            }
        }

        // Swiper Settings
        $show_nav = ($settings['show_navigation'] === 'yes');

        $swiper_settings = [
            'slidesPerView' => 'auto',
            'centeredSlides' => true,
            'spaceBetween' => $space_between,
            'speed' => 600,
            'observer' => true,
            'observeParents' => true,
            'loop' => $is_loop,
            'loopedSlides' => count($slides),
            'loopAdditionalSlides' => 2,
        ];

        if ($show_nav) {
            $swiper_settings['navigation'] = [
                'nextEl' => '#' . $id . ' .dakhl-swiper-next',
                'prevEl' => '#' . $id . ' .dakhl-swiper-prev',
            ];
        }

        if ($settings['autoplay'] === 'yes') {
            $swiper_settings['autoplay'] = [
                'delay' => absint($settings['autoplay_speed']),
                'disableOnInteraction' => false,
                'pauseOnMouseEnter' => true,
            ];
        }

        if ($settings['show_pagination'] === 'yes') {
            $swiper_settings['pagination'] = [
                'el' => '#' . $id . ' .swiper-pagination',
                'clickable' => true,
            ];
        }

        ?>
        <style>
            .dakhl-image-slider-wrapper {
                position: relative;
                width: 100%;
                overflow: hidden;
                box-sizing: border-box;
                min-height: 100px;
            }
            .dakhl-swiper-container {
                width: 100%;
                overflow: hidden;
                position: relative;
            }
            .dakhl-swiper-container .swiper-wrapper {
                display: flex;
                align-items: center;
            }
            .dakhl-swiper-container .swiper-slide {
                width: 87%;
                flex-shrink: 0;
                box-sizing: border-box;
                transition: opacity 0.4s ease, transform 0.4s ease;
            }
            .dakhl-slide-inner {
                width: 100%;
                border-radius: 16px;
                overflow: hidden;
                position: relative;
            }
            .dakhl-slide-inner img {
                width: 100%;
                height: auto;
                display: block;
                border-radius: 16px;
                object-fit: cover;
            }
            .dakhl-swiper-nav {
                position: absolute;
                top: 50%;
                transform: translateY(-50%);
                width: 44px;
                height: 44px;
                background: #ffffff;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                z-index: 10;
                box-shadow: 0 4px 15px rgba(0, 0, 0, 0.15);
                transition: all 0.3s ease;
                color: #27272a;
            }
            .dakhl-swiper-nav:hover {
                transform: translateY(-50%) scale(1.1);
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.2);
            }
            .dakhl-swiper-nav svg {
                width: 20px;
                height: 20px;
                display: block;
                transition: color 0.3s ease, fill 0.3s ease;
            }
            .dakhl-swiper-nav:hover svg {
                filter: none !important;
            }
            .dakhl-swiper-prev {
                right: 20px;
            }
            .dakhl-swiper-next {
                left: 20px;
            }
            /* Automatically flip opposite button */
            .dakhl-swiper-prev svg {
                transform: scaleX(-1);
            }
            @media (max-width: 767px) {
                .dakhl-swiper-container .swiper-slide {
                    width: 88% !important;
                }
                .dakhl-swiper-nav {
                    width: 36px;
                    height: 36px;
                }
                .dakhl-swiper-nav svg {
                    width: 16px;
                    height: 16px;
                }
            }
        </style>

        <div class="dakhl-image-slider-wrapper" id="<?php echo esc_attr($id); ?>">
            <div class="swiper swiper-container dakhl-swiper-container" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                <div class="swiper-wrapper">
                    <?php foreach ($slides as $index => $slide) : ?>
                        <div class="swiper-slide">
                            <div class="dakhl-slide-inner">
                                <?php 
                                    $link_key = 'link_' . $index;
                                    if ( ! empty( $slide['link']['url'] ) ) {
                                        $this->add_link_attributes( $link_key, $slide['link'] );
                                        echo '<a ' . $this->get_render_attribute_string( $link_key ) . '>';
                                    }
                                    
                                    if ( ! empty( $slide['image']['id'] ) ) {
                                        echo wp_get_attachment_image( $slide['image']['id'], $settings['image_size'] );
                                    } elseif ( ! empty( $slide['image']['url'] ) ) {
                                        $img_load = ($index === 0) ? 'loading="eager" fetchpriority="high"' : 'loading="lazy"';
                                        echo '<img src="' . esc_url( $slide['image']['url'] ) . '" alt="" ' . $img_load . ' decoding="async">';
                                    } else {
                                        echo '<img src="' . esc_url( Utils::get_placeholder_image_src() ) . '" alt="" loading="lazy" decoding="async">';
                                    }

                                    if ( ! empty( $slide['link']['url'] ) ) {
                                        echo '</a>';
                                    }
                                ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <?php if ($settings['show_pagination'] === 'yes') : ?>
                    <div class="swiper-pagination"></div>
                <?php endif; ?>
            </div>
            
            <?php if ($show_nav) : ?>
                <div class="dakhl-swiper-nav dakhl-swiper-prev">
                    <?php echo $icon_svg; ?>
                </div>
                <div class="dakhl-swiper-nav dakhl-swiper-next">
                    <?php echo $icon_svg; ?>
                </div>
            <?php endif; ?>
        </div>

        <script>
        (function() {
            var initSlider = function() {
                var $wrapper = jQuery('#<?php echo esc_js($id); ?>');
                if (!$wrapper.length) return;

                var $container = $wrapper.find('.dakhl-swiper-container');
                if(!$container.length) return;
                
                var settings = $container.data('settings');
                if (typeof settings === 'string') {
                    try { settings = JSON.parse(settings); } catch(e){}
                }

                var runSwiper = function() {
                    var el = $container[0];
                    if (!el) return;
                    if (el.swiper) {
                        el.swiper.destroy(true, true);
                    }
                    var swiperInstance = new Swiper(el, settings);
                    if (settings.autoplay && swiperInstance.autoplay && !swiperInstance.autoplay.running) {
                        swiperInstance.autoplay.start();
                    }
                };

                if ( typeof Swiper === 'undefined' && window.elementorFrontend && elementorFrontend.utils && elementorFrontend.utils.swiper ) {
                    new elementorFrontend.utils.swiper( $container, settings ).then( function(swiperInstance) {
                        if (settings.autoplay && swiperInstance.autoplay && !swiperInstance.autoplay.running) {
                            swiperInstance.autoplay.start();
                        }
                    } );
                } else if ( typeof Swiper !== 'undefined' ) {
                    runSwiper();
                } else {
                    setTimeout(runSwiper, 200);
                }
            };

            var runInit = function() {
                var attempts = 0;
                var tryInit = function() {
                    if (typeof Swiper !== 'undefined') {
                        initSlider();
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
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-image-slider.default', function() {
                    runInit();
                });
            }
        })();
        </script>
        <?php
    }
}
