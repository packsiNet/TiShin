<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Repeater;
use Elementor\Utils;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlFullBannerWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-full-banner';
    }

    public function get_title() {
        return __('اسلایدر تصویر عریض', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-banner';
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
            'slides_section',
            [
                'label' => __('اسلایدها و بنرها', 'dakhl'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'desktop_image',
            [
                'label' => __('تصویر دسکتاپ (عریض)', 'dakhl'),
                'type' => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'mobile_image',
            [
                'label' => __('تصویر موبایل (اختیاری)', 'dakhl'),
                'type' => Controls_Manager::MEDIA,
                'default' => [
                    'url' => '',
                ],
                'description' => __('در صورت خالی بودن، تصویر دسکتاپ به صورت خودکار رسپانسیو می‌شود.', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label' => __('لینک بنر', 'dakhl'),
                'type' => Controls_Manager::URL,
                'placeholder' => __('https://example.com', 'dakhl'),
                'show_external' => true,
                'default' => [
                    'url' => '',
                    'is_external' => false,
                    'nofollow' => false,
                ],
            ]
        );

        $repeater->add_control(
            'title',
            [
                'label' => __('عنوان بنر (Alt Tag)', 'dakhl'),
                'type' => Controls_Manager::TEXT,
                'default' => __('بنر ویژه رخسار', 'dakhl'),
            ]
        );

        $this->add_control(
            'slides',
            [
                'label' => __('لیست بنرها', 'dakhl'),
                'type' => Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'title_field' => '{{{ title }}}',
                'default' => [
                    [
                        'title' => __('بنر اول', 'dakhl'),
                        'desktop_image' => [
                            'url' => Utils::get_placeholder_image_src(),
                        ],
                    ],
                    [
                        'title' => __('بنر دوم', 'dakhl'),
                        'desktop_image' => [
                            'url' => Utils::get_placeholder_image_src(),
                        ],
                    ],
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: SLIDER SETTINGS ==================== //
        $this->start_controls_section(
            'slider_settings_section',
            [
                'label' => __('تنظیمات اسلایدر', 'dakhl'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'effect',
            [
                'label' => __('افکت جابجایی', 'dakhl'),
                'type' => Controls_Manager::SELECT,
                'default' => 'slide',
                'options' => [
                    'slide' => __('اسلاید افقی (Slide)', 'dakhl'),
                    'fade'  => __('محو شونده نرم (Fade)', 'dakhl'),
                ],
            ]
        );

        $this->add_control(
            'autoplay',
            [
                'label' => __('پخش خودکار (Autoplay)', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('فعال', 'dakhl'),
                'label_off' => __('غیرفعال', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->add_control(
            'autoplay_speed',
            [
                'label' => __('مدت زمان هر اسلاید (میلی‌ثانیه)', 'dakhl'),
                'type' => Controls_Manager::NUMBER,
                'default' => 5000,
                'min' => 1500,
                'max' => 15000,
                'step' => 500,
                'condition' => [
                    'autoplay' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'pause_on_hover',
            [
                'label' => __('توقف با بردن ماوس روی بنر', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
                'condition' => [
                    'autoplay' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'speed',
            [
                'label' => __('سرعت انیمیشن (میلی‌ثانیه)', 'dakhl'),
                'type' => Controls_Manager::NUMBER,
                'default' => 600,
                'min' => 200,
                'max' => 2000,
                'step' => 100,
            ]
        );

        $this->add_control(
            'loop',
            [
                'label' => __('تکرار بی‌نهایت (Loop)', 'dakhl'),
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
                'label' => __('نمایش نقاط صفحه‌بندی (Bullets)', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'show_arrows',
            [
                'label' => __('نمایش فلش‌های ناوبری (Desktop Arrows)', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: BANNER CONTAINER ==================== //
        $this->start_controls_section(
            'banner_style_section',
            [
                'label' => __('طراحی و ابعاد بنر', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'full_width_breakout',
            [
                'label' => __('کشیدگی تمام‌عرض صفحه (100vw Full Width)', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('فعال', 'dakhl'),
                'label_off' => __('غیرفعال', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
                'description' => __('با فعال بودن این گزینه، بنر از محدوده کادر خارج شده و دقیقاً از لبه تا لبه صفحه نمایش کشیده می‌شود.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'banner_height',
            [
                'label' => __('ارتفاع بنر', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px', 'vh', '%'],
                'range' => [
                    'px' => [
                        'min' => 120,
                        'max' => 800,
                        'step' => 5,
                    ],
                    'vh' => [
                        'min' => 15,
                        'max' => 90,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 400,
                ],
                'tablet_default' => [
                    'unit' => 'px',
                    'size' => 300,
                ],
                'mobile_default' => [
                    'unit' => 'px',
                    'size' => 180,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-full-banner-wrap' => 'height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'border_radius',
            [
                'label' => __('گردی گوشه‌ها (Border Radius)', 'dakhl'),
                'type' => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default' => [
                    'top' => '0',
                    'right' => '0',
                    'bottom' => '0',
                    'left' => '0',
                    'unit' => 'px',
                    'isLinked' => true,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-full-banner-wrap' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    '{{WRAPPER}} .dakhl-full-banner-slide' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'banner_shadow',
                'selector' => '{{WRAPPER}} .dakhl-full-banner-wrap',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: PAGINATION BULLETS ==================== //
        $this->start_controls_section(
            'pagination_style_section',
            [
                'label' => __('نقاط صفحه‌بندی', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
                'condition' => [
                    'show_pagination' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'bullet_active_color',
            [
                'label' => __('رنگ نقطه فعال (Active)', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => '#2b2b2b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-pagination .swiper-pagination-bullet-active' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'bullet_inactive_color',
            [
                'label' => __('رنگ نقاط غیرفعال', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => 'rgba(0, 0, 0, 0.25)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-pagination .swiper-pagination-bullet:not(.swiper-pagination-bullet-active)' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'pagination_bottom_offset',
            [
                'label' => __('فاصله از پایین (Bottom Offset)', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 60,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 14,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-pagination' => 'bottom: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: NAVIGATION ARROWS ==================== //
        $this->start_controls_section(
            'arrows_style_section',
            [
                'label' => __('فلش‌های ناوبری دسکتاپ', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
                'condition' => [
                    'show_arrows' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'arrow_bg',
            [
                'label' => __('پس‌زمینه فلش', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => 'rgba(255, 255, 255, 0.90)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-nav-btn' => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'arrow_color',
            [
                'label' => __('رنگ آیکون فلش', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => '#1e293b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-nav-btn svg' => 'stroke: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'arrow_hover_bg',
            [
                'label' => __('پس‌زمینه در حالت هاور', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-nav-btn:hover' => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $slides = !empty($settings['slides']) ? $settings['slides'] : [];

        if (empty($slides)) {
            return;
        }

        $id = 'dakhl-full-banner-' . $this->get_id();
        $is_loop = ($settings['loop'] === 'yes' && count($slides) > 1);
        $is_autoplay = ($settings['autoplay'] === 'yes' && count($slides) > 1);
        $effect = !empty($settings['effect']) ? $settings['effect'] : 'slide';
        $speed = !empty($settings['speed']) ? intval($settings['speed']) : 600;
        $autoplay_speed = !empty($settings['autoplay_speed']) ? intval($settings['autoplay_speed']) : 5000;
        $pause_on_hover = ($settings['pause_on_hover'] === 'yes');

        $swiper_settings = [
            'direction' => 'horizontal',
            'loop' => $is_loop,
            'speed' => $speed,
            'effect' => $effect,
            'slidesPerView' => 1,
            'slidesPerGroup' => 1,
            'spaceBetween' => 0,
            'grabCursor' => true,
            'allowTouchMove' => true,
            'simulateTouch' => true,
            'touchRatio' => 1,
            'preventClicks' => true,
            'preventClicksPropagation' => true,
            'touchStartPreventDefault' => false,
            'rtl' => true,
        ];

        if ($effect === 'fade') {
            $swiper_settings['fadeEffect'] = [
                'crossFade' => true,
            ];
        }

        if ($is_autoplay) {
            $swiper_settings['autoplay'] = [
                'delay' => $autoplay_speed,
                'disableOnInteraction' => false,
                'pauseOnMouseEnter' => $pause_on_hover,
            ];
        }

        $is_breakout = (!empty($settings['full_width_breakout']) && $settings['full_width_breakout'] === 'yes');
        $wrap_classes = ['dakhl-full-banner-wrap'];
        if ($is_breakout) {
            $wrap_classes[] = 'is-breakout';
        }
        ?>

        <?php
        $b_height = !empty($settings['banner_height']['size']) ? $settings['banner_height']['size'] . ($settings['banner_height']['unit'] ?? 'px') : '400px';
        $b_height_tablet = !empty($settings['banner_height_tablet']['size']) ? $settings['banner_height_tablet']['size'] . ($settings['banner_height_tablet']['unit'] ?? 'px') : '300px';
        $b_height_mobile = !empty($settings['banner_height_mobile']['size']) ? $settings['banner_height_mobile']['size'] . ($settings['banner_height_mobile']['unit'] ?? 'px') : '180px';
        ?>
        <style>
            #<?php echo esc_attr($id); ?>.dakhl-full-banner-wrap {
                position: relative;
                width: 100%;
                height: <?php echo esc_attr($b_height); ?>;
                min-height: <?php echo esc_attr($b_height); ?>;
                overflow: hidden;
                box-sizing: border-box;
                direction: rtl;
                user-select: none;
                -webkit-user-select: none;
            }
            @media (max-width: 1024px) {
                #<?php echo esc_attr($id); ?>.dakhl-full-banner-wrap {
                    height: <?php echo esc_attr($b_height_tablet); ?>;
                    min-height: <?php echo esc_attr($b_height_tablet); ?>;
                }
            }
            @media (max-width: 767px) {
                #<?php echo esc_attr($id); ?>.dakhl-full-banner-wrap {
                    height: <?php echo esc_attr($b_height_mobile); ?>;
                    min-height: <?php echo esc_attr($b_height_mobile); ?>;
                }
            }

            /* 100vw Edge-to-Edge Full Width Breakout (Guaranteed 100% Screen Width) */
            #<?php echo esc_attr($id); ?>.dakhl-full-banner-wrap.is-breakout {
                width: 100vw !important;
                position: relative !important;
                left: 50% !important;
                right: 50% !important;
                margin-left: -50vw !important;
                margin-right: -50vw !important;
                max-width: 100vw !important;
                box-sizing: border-box !important;
            }

            #<?php echo esc_attr($id); ?> .swiper {
                width: 100%;
                height: 100%;
                cursor: grab;
            }
            #<?php echo esc_attr($id); ?> .swiper:active {
                cursor: grabbing;
            }
            #<?php echo esc_attr($id); ?> .swiper:not(.swiper-initialized) .swiper-wrapper {
                display: flex;
                overflow: hidden;
            }
            #<?php echo esc_attr($id); ?> .swiper:not(.swiper-initialized) .swiper-slide:first-child {
                flex-shrink: 0;
                width: 100%;
                display: block;
            }
            #<?php echo esc_attr($id); ?> .swiper:not(.swiper-initialized) .swiper-slide:not(:first-child) {
                display: none;
            }

            #<?php echo esc_attr($id); ?> .dakhl-full-banner-slide {
                position: relative;
                width: 100%;
                height: 100%;
                overflow: hidden;
                display: block;
                text-decoration: none;
                -webkit-user-drag: none;
                -khtml-user-drag: none;
                -moz-user-drag: none;
                -o-user-drag: none;
                user-drag: none;
                user-select: none;
                -webkit-user-select: none;
            }

            #<?php echo esc_attr($id); ?> .dakhl-full-banner-img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                border: none;
                -webkit-user-drag: none;
                -khtml-user-drag: none;
                -moz-user-drag: none;
                -o-user-drag: none;
                user-drag: none;
                user-select: none;
                -webkit-user-select: none;
                pointer-events: none;
            }

            /* Responsive Mobile & Desktop image switching */
            #<?php echo esc_attr($id); ?> .dakhl-img-desktop {
                display: block;
            }
            #<?php echo esc_attr($id); ?> .dakhl-img-mobile {
                display: none;
            }

            @media (max-width: 767px) {
                #<?php echo esc_attr($id); ?> .has-mobile-img .dakhl-img-desktop {
                    display: none !important;
                }
                #<?php echo esc_attr($id); ?> .has-mobile-img .dakhl-img-mobile {
                    display: block !important;
                }
            }

            /* Modern Active Pill Pagination (Centered) */
            #<?php echo esc_attr($id); ?> .dakhl-banner-pagination {
                position: absolute;
                bottom: 18px;
                left: 50%;
                transform: translateX(-50%);
                z-index: 25;
                display: flex !important;
                align-items: center;
                justify-content: center;
                gap: 6px;
                pointer-events: auto !important;
                width: auto;
                max-width: fit-content;
            }
            #<?php echo esc_attr($id); ?> .dakhl-banner-pagination .dakhl-bullet {
                display: inline-block;
                pointer-events: auto !important;
                width: 7px;
                height: 7px;
                margin: 0 !important;
                border-radius: 10px;
                background: rgba(0, 0, 0, 0.30);
                opacity: 1 !important;
                transition: width 0.3s cubic-bezier(0.25, 1, 0.5, 1), background 0.3s ease, transform 0.2s ease;
                cursor: pointer;
            }
            #<?php echo esc_attr($id); ?> .dakhl-banner-pagination .dakhl-bullet:hover {
                transform: scale(1.2);
            }
            #<?php echo esc_attr($id); ?> .dakhl-banner-pagination .dakhl-bullet-active {
                width: 24px !important;
                background: #2b2b2b !important;
                border-radius: 10px;
            }

            /* Bottom-Right Desktop Navigation Group (Revealed on Hover) */
            #<?php echo esc_attr($id); ?> .dakhl-banner-nav-wrap {
                position: absolute;
                bottom: 18px;
                right: 24px;
                display: flex !important;
                align-items: center;
                gap: 8px;
                z-index: 25;
                opacity: 0;
                transform: translateY(4px);
                transition: opacity 0.3s ease, transform 0.3s ease;
                pointer-events: none;
            }

            #<?php echo esc_attr($id); ?>:hover .dakhl-banner-nav-wrap {
                opacity: 1;
                transform: translateY(0);
                pointer-events: auto;
            }

            #<?php echo esc_attr($id); ?> .dakhl-banner-nav-btn {
                width: 38px;
                height: 38px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.90);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
                box-shadow: 0 4px 14px rgba(0, 0, 0, 0.12);
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                border: 1px solid rgba(0, 0, 0, 0.06);
                transition: all 0.25s ease;
                user-select: none;
            }

            #<?php echo esc_attr($id); ?> .dakhl-banner-nav-btn:hover {
                background: #ffffff;
                transform: scale(1.08);
                box-shadow: 0 6px 18px rgba(0, 0, 0, 0.18);
            }

            #<?php echo esc_attr($id); ?> .dakhl-banner-nav-btn svg {
                width: 20px;
                height: 20px;
                stroke: #1e293b;
                transition: transform 0.2s ease;
            }

            #<?php echo esc_attr($id); ?> .dakhl-banner-btn-prev:hover svg {
                transform: translateX(2px);
            }
            #<?php echo esc_attr($id); ?> .dakhl-banner-btn-next:hover svg {
                transform: translateX(-2px);
            }

            #<?php echo esc_attr($id); ?> .dakhl-banner-nav-btn.swiper-button-disabled {
                opacity: 0.35 !important;
                cursor: not-allowed;
                pointer-events: none;
            }

            @media (max-width: 767px) {
                #<?php echo esc_attr($id); ?> .dakhl-banner-nav-wrap {
                    display: none !important;
                }
            }
        </style>

        <div class="<?php echo esc_attr(implode(' ', $wrap_classes)); ?>" id="<?php echo esc_attr($id); ?>" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
            <div class="swiper dakhl-full-banner-swiper" dir="rtl">
                <div class="swiper-wrapper">
                    <?php foreach ($slides as $index => $slide): 
                        $desktop_img = !empty($slide['desktop_image']['url']) ? $slide['desktop_image']['url'] : '';
                        if (!empty($slide['desktop_image']['id'])) {
                            $orig_d = function_exists('wp_get_original_image_url') ? wp_get_original_image_url($slide['desktop_image']['id']) : wp_get_attachment_url($slide['desktop_image']['id']);
                            if ($orig_d) {
                                $desktop_img = $orig_d;
                            }
                        }
                        if (strpos($desktop_img, '-scaled.gif') !== false) {
                            $desktop_img = str_replace('-scaled.gif', '.gif', $desktop_img);
                        }

                        $mobile_img = !empty($slide['mobile_image']['url']) ? $slide['mobile_image']['url'] : '';
                        if (!empty($slide['mobile_image']['id'])) {
                            $orig_m = function_exists('wp_get_original_image_url') ? wp_get_original_image_url($slide['mobile_image']['id']) : wp_get_attachment_url($slide['mobile_image']['id']);
                            if ($orig_m) {
                                $mobile_img = $orig_m;
                            }
                        }
                        if (strpos($mobile_img, '-scaled.gif') !== false) {
                            $mobile_img = str_replace('-scaled.gif', '.gif', $mobile_img);
                        }

                        $title = !empty($slide['title']) ? $slide['title'] : '';
                        $link_url = !empty($slide['link']['url']) ? $slide['link']['url'] : '';
                        $is_external = !empty($slide['link']['is_external']) ? ' target="_blank"' : '';
                        $nofollow = !empty($slide['link']['nofollow']) ? ' rel="nofollow"' : '';
                        $tag = !empty($link_url) ? 'a' : 'div';
                        $has_mobile_class = !empty($mobile_img) ? ' has-mobile-img' : '';
                        $is_gif = (strpos(strtolower($desktop_img), '.gif') !== false || strpos(strtolower($mobile_img), '.gif') !== false);
                    ?>
                        <div class="swiper-slide">
                            <<?php echo esc_attr($tag); ?> class="dakhl-full-banner-slide<?php echo esc_attr($has_mobile_class); ?>" <?php if (!empty($link_url)): ?>href="<?php echo esc_url($link_url); ?>"<?php echo $is_external . $nofollow; ?><?php endif; ?>>
                                <?php if (!empty($desktop_img)): ?>
                                    <img class="dakhl-full-banner-img dakhl-img-desktop" src="<?php echo esc_url($desktop_img); ?>" alt="<?php echo esc_attr($title); ?>" width="1920" height="400" <?php if ($index === 0): ?>loading="eager" fetchpriority="high"<?php else: ?>loading="lazy"<?php endif; ?> decoding="async">
                                <?php endif; ?>
                                <?php if (!empty($mobile_img)): ?>
                                    <img class="dakhl-full-banner-img dakhl-img-mobile" src="<?php echo esc_url($mobile_img); ?>" alt="<?php echo esc_attr($title); ?>" width="768" height="300" <?php if ($index === 0): ?>loading="eager" fetchpriority="high"<?php else: ?>loading="lazy"<?php endif; ?> decoding="async">
                                <?php endif; ?>
                            </<?php echo esc_attr($tag); ?>>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($settings['show_pagination'] === 'yes' && count($slides) > 1): ?>
                    <div class="dakhl-banner-pagination">
                        <?php foreach ($slides as $i => $s): ?>
                            <span class="dakhl-bullet<?php echo ($i === 0) ? ' dakhl-bullet-active' : ''; ?>" data-bullet-index="<?php echo esc_attr($i); ?>"></span>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($settings['show_arrows'] === 'yes' && count($slides) > 1): ?>
                    <div class="dakhl-banner-nav-wrap">
                        <div class="dakhl-banner-nav-btn dakhl-banner-btn-prev" aria-label="Previous" title="<?php esc_attr_e('قبلی', 'dakhl'); ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="9 18 15 12 9 6"></polyline>
                            </svg>
                        </div>
                        <div class="dakhl-banner-nav-btn dakhl-banner-btn-next" aria-label="Next" title="<?php esc_attr_e('بعدی', 'dakhl'); ?>">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="15 18 9 12 15 6"></polyline>
                            </svg>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <script>
        (function($) {
            'use strict';
            var initFullBannerSwiper = function() {
                var $container = $('#<?php echo esc_js($id); ?>');
                if (!$container.length) return;
                var $swiperEl = $container.find('.dakhl-full-banner-swiper');
                if (!$swiperEl.length || typeof Swiper === 'undefined') return;

                // Destroy existing swiper instance if already initialized to prevent duplicate event triggers (double slide jumps)
                var existingSwiper = $swiperEl.data('dakhl_swiper');
                if (existingSwiper && typeof existingSwiper.destroy === 'function') {
                    existingSwiper.destroy(true, true);
                }
                if ($swiperEl[0] && $swiperEl[0].swiper && typeof $swiperEl[0].swiper.destroy === 'function') {
                    $swiperEl[0].swiper.destroy(true, true);
                }

                var settings = $container.data('settings') || {};

                if ($container.find('.dakhl-banner-btn-next').length && $container.find('.dakhl-banner-btn-prev').length) {
                    settings.navigation = {
                        nextEl: $container.find('.dakhl-banner-btn-next')[0],
                        prevEl: $container.find('.dakhl-banner-btn-prev')[0]
                    };
                }

                var updateActiveBullet = function(realIdx) {
                    $container.find('.dakhl-bullet').removeClass('dakhl-bullet-active').eq(realIdx).addClass('dakhl-bullet-active');
                };

                var swiper = new Swiper($swiperEl[0], settings);
                $swiperEl.data('dakhl_swiper', swiper);

                swiper.on('init', function() {
                    updateActiveBullet(typeof swiper.realIndex !== 'undefined' ? swiper.realIndex : (swiper.activeIndex || 0));
                });
                swiper.on('slideChange', function() {
                    updateActiveBullet(typeof swiper.realIndex !== 'undefined' ? swiper.realIndex : (swiper.activeIndex || 0));
                });
                updateActiveBullet(typeof swiper.realIndex !== 'undefined' ? swiper.realIndex : 0);

                $container.off('click.bullet', '.dakhl-bullet').on('click.bullet', '.dakhl-bullet', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var idx = parseInt($(this).data('bullet-index'), 10);
                    if (!isNaN(idx) && swiper) {
                        if (settings.loop && typeof swiper.slideToLoop === 'function') {
                            swiper.slideToLoop(idx);
                        } else if (typeof swiper.slideTo === 'function') {
                            swiper.slideTo(idx);
                        }
                        updateActiveBullet(idx);
                    }
                });
            };

            $(document).ready(function() {
                initFullBannerSwiper();
            });

            $(window).on('elementor/frontend/init', function() {
                if (typeof elementorFrontend !== 'undefined' && elementorFrontend.hooks) {
                    elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-full-banner.default', function() {
                        initFullBannerSwiper();
                    });
                }
            });
        })(jQuery);
        </script>
        <?php
    }
}
