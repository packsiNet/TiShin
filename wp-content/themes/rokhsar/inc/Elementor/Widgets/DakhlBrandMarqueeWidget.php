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

class DakhlBrandMarqueeWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-brand-marquee';
    }

    public function get_title() {
        return __('نوار متحرک برندهای رخسار', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-animation';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    protected function register_controls() {

        // ==================== CONTENT: BRANDS REPEATER ==================== //
        $this->start_controls_section(
            'section_brands',
            [
                'label' => __('لوگوهای برندها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'logo',
            [
                'label'   => __('تصویر لوگو', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'name',
            [
                'label'       => __('نام برند', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('برند معتبر', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'       => __('لینک برند (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/brand/prime',
                'default'     => ['url' => '#'],
            ]
        );

        $this->add_control(
            'brands_list',
            [
                'label'       => __('لیست برندها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    ['name' => 'Ardene'],
                    ['name' => 'PRIME'],
                    ['name' => 'CERITA'],
                    ['name' => 'Revival'],
                    ['name' => 'HYDRODERM'],
                    ['name' => 'Vitalayer'],
                    ['name' => 'BRANOUS'],
                    ['name' => 'SYNSKIN'],
                    ['name' => 'JUTE'],
                    ['name' => 'SunSafe'],
                    ['name' => 'Dermalog'],
                    ['name' => 'FULICA'],
                ],
                'title_field' => '{{{ name }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: MARQUEE SETTINGS ==================== //
        $this->start_controls_section(
            'section_marquee_settings',
            [
                'label' => __('تنظیمات حرکت پیوسته (Marquee)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'scroll_speed',
            [
                'label'       => __('سرعت حرکت (ثانیه برای یک دور کامل)', 'dakhl'),
                'type'        => Controls_Manager::SLIDER,
                'range'       => [
                    'px' => [
                        'min'  => 5,
                        'max'  => 80,
                        'step' => 1,
                    ],
                ],
                'default'     => [
                    'size' => 25,
                ],
                'description' => __('عدد کمتر = حرکت سریع‌تر، عدد بیشتر = حرکت روان‌تر و آرام‌تر.', 'dakhl'),
            ]
        );

        $this->add_control(
            'scroll_direction',
            [
                'label'   => __('جهت حرکت نوار', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'rtl' => __('راست به چپ (RTL)', 'dakhl'),
                    'ltr' => __('چپ به راست (LTR)', 'dakhl'),
                ],
                'default' => 'rtl',
            ]
        );

        $this->add_control(
            'pause_on_hover',
            [
                'label'        => __('توقف نوار با قرارگیری ماوس (Pause on Hover)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'fade_edges',
            [
                'label'        => __('افکت محوشدگی لبه‌های کناری (Fade Edges)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'fade_color',
            [
                'label'     => __('رنگ پس‌زمینه محوشدگی لبه‌ها', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'condition' => ['fade_edges' => 'yes'],
            ]
        );

        $this->add_control(
            'dual_rows',
            [
                'label'        => __('نمایش دو ردیفه (جهت مخالف)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: CARDS & LOGOS ==================== //
        $this->start_controls_section(
            'style_cards_section',
            [
                'label' => __('استایل کارت و لوگوها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_style',
            [
                'label'   => __('سبک نمایش آیتم‌ها', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'capsule' => __('کپسولی لوکس با حاشیه گرد (Capsule)', 'dakhl'),
                    'minimal' => __('لوگوی خالص شناور (Minimal Logo)', 'dakhl'),
                    'box'     => __('کادر مستطیلی کلاسیک (Box)', 'dakhl'),
                ],
                'default' => 'capsule',
            ]
        );

        $this->add_responsive_control(
            'logo_height',
            [
                'label'      => __('ارتفاع لوگو (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 20,
                        'max' => 100,
                    ],
                ],
                'default'    => [
                    'size' => 46,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-bm-item img' => 'height: {{SIZE}}{{UNIT}} !important; max-height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'items_gap',
            [
                'label'      => __('فاصله بین آیتم‌ها (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 10,
                        'max' => 60,
                    ],
                ],
                'default'    => [
                    'size' => 20,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-bm-track' => 'gap: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'filter_effect',
            [
                'label'   => __('جلوه رنگ لوگوها', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'none'               => __('رنگی کامل و طبیعی', 'dakhl'),
                    'grayscale_to_color' => __('سیاه/سفید ⬅️ تبدیل به رنگی در هاور', 'dakhl'),
                    'dim_to_bright'      => __('کمی کم‌رنگ ⬅️ شفاف و درخشان در هاور', 'dakhl'),
                ],
                'default' => 'none',
            ]
        );

        $this->add_control(
            'card_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bm-item' => 'background-color: {{VALUE}} !important;',
                ],
                'condition' => ['card_style!' => 'minimal'],
            ]
        );

        $this->add_responsive_control(
            'card_border_radius',
            [
                'label'     => __('گردی گوشه‌ها', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'   => [
                    'size' => 18,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bm-item' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
                'condition' => ['card_style!' => 'minimal'],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'      => 'card_border',
                'label'     => __('حاشیه دور کارت', 'dakhl'),
                'selector'  => '{{WRAPPER}} .dakhl-bm-item',
                'condition' => ['card_style!' => 'minimal'],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'      => 'card_shadow',
                'label'     => __('سایه کارت', 'dakhl'),
                'selector'  => '{{WRAPPER}} .dakhl-bm-item',
                'condition' => ['card_style!' => 'minimal'],
            ]
        );

        $this->add_responsive_control(
            'item_padding',
            [
                'label'      => __('پدینگ داخلی آیتم', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'default'    => [
                    'top'      => 14,
                    'right'    => 24,
                    'bottom'   => 14,
                    'left'     => 24,
                    'unit'     => 'px',
                    'isLinked' => false,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-bm-item' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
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

        $id = 'dakhl-brand-marquee-' . $this->get_id();
        $speed = !empty($settings['scroll_speed']['size']) ? intval($settings['scroll_speed']['size']) : 25;
        $direction = !empty($settings['scroll_direction']) ? $settings['scroll_direction'] : 'rtl';
        $pause_hover = ($settings['pause_on_hover'] === 'yes');
        $fade_edges = ($settings['fade_edges'] === 'yes');
        $fade_color = !empty($settings['fade_color']) ? $settings['fade_color'] : '#ffffff';
        $dual_rows = ($settings['dual_rows'] === 'yes');
        $filter_effect = !empty($settings['filter_effect']) ? $settings['filter_effect'] : 'none';
        $card_style = !empty($settings['card_style']) ? $settings['card_style'] : 'capsule';

        // Half split for dual rows
        $row1_brands = $brands;
        $row2_brands = [];
        if ($dual_rows && count($brands) >= 4) {
            $half = ceil(count($brands) / 2);
            $row1_brands = array_slice($brands, 0, $half);
            $row2_brands = array_slice($brands, $half);
        }
        ?>

        <style>
            .dakhl-brand-marquee-box {
                position: relative;
                width: 100%;
                overflow: hidden;
                box-sizing: border-box;
                direction: ltr;
                margin: 20px 0;
                padding: 10px 0;
            }

            <?php if ($fade_edges): ?>
                .dakhl-brand-marquee-box::before,
                .dakhl-brand-marquee-box::after {
                    content: '';
                    position: absolute;
                    top: 0;
                    bottom: 0;
                    width: 120px;
                    z-index: 5;
                    pointer-events: none;
                }
                .dakhl-brand-marquee-box::before {
                    left: 0;
                    background: linear-gradient(to right, <?php echo esc_attr($fade_color); ?> 0%, rgba(255,255,255,0) 100%);
                }
                .dakhl-brand-marquee-box::after {
                    right: 0;
                    background: linear-gradient(to left, <?php echo esc_attr($fade_color); ?> 0%, rgba(255,255,255,0) 100%);
                }
                @media (max-width: 767px) {
                    .dakhl-brand-marquee-box::before,
                    .dakhl-brand-marquee-box::after {
                        width: 50px;
                    }
                }
            <?php endif; ?>

            .dakhl-bm-row {
                display: flex;
                width: 100%;
                overflow: hidden;
                user-select: none;
                margin-bottom: <?php echo $dual_rows ? '16px' : '0'; ?>;
            }
            .dakhl-bm-row:last-child {
                margin-bottom: 0;
            }

            .dakhl-bm-track {
                display: flex;
                flex-shrink: 0;
                align-items: center;
                justify-content: space-around;
                min-width: 100%;
                gap: 20px;
                animation: dakhlMarqueeScroll-<?php echo esc_attr($direction); ?> <?php echo $speed; ?>s linear infinite;
            }

            .dakhl-bm-track-reverse {
                animation: dakhlMarqueeScroll-<?php echo ($direction === 'rtl') ? 'ltr' : 'rtl'; ?> <?php echo $speed; ?>s linear infinite;
            }

            <?php if ($pause_hover): ?>
                .dakhl-brand-marquee-box:hover .dakhl-bm-track {
                    animation-play-state: paused;
                }
            <?php endif; ?>

            @keyframes dakhlMarqueeScroll-rtl {
                0% {
                    transform: translateX(0%);
                }
                100% {
                    transform: translateX(-100%);
                }
            }

            @keyframes dakhlMarqueeScroll-ltr {
                0% {
                    transform: translateX(-100%);
                }
                100% {
                    transform: translateX(0%);
                }
            }

            .dakhl-bm-item {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                text-decoration: none;
                box-sizing: border-box;
                transition: all 0.3s cubic-bezier(0.2, 0, 0, 1);
                <?php if ($card_style === 'capsule'): ?>
                    background: #ffffff;
                    border: 1px solid #f1f5f9;
                    border-radius: 50px;
                    padding: 12px 24px;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.02);
                <?php elseif ($card_style === 'box'): ?>
                    background: #ffffff;
                    border: 1px solid #f1f5f9;
                    border-radius: 14px;
                    padding: 12px 20px;
                    box-shadow: 0 2px 8px rgba(0,0,0,0.02);
                <?php else: ?>
                    background: transparent;
                    padding: 8px 16px;
                <?php endif; ?>
            }

            .dakhl-bm-item:hover {
                transform: translateY(-3px) scale(1.03);
                <?php if ($card_style !== 'minimal'): ?>
                    box-shadow: 0 8px 24px rgba(0,0,0,0.06);
                    border-color: #e2e8f0;
                <?php endif; ?>
            }

            .dakhl-bm-item img {
                height: 46px;
                max-height: 46px;
                width: auto;
                max-width: 140px;
                object-fit: contain;
                display: block;
                transition: all 0.3s ease;
                <?php if ($filter_effect === 'grayscale_to_color'): ?>
                    filter: grayscale(100%) opacity(70%);
                <?php elseif ($filter_effect === 'dim_to_bright'): ?>
                    filter: opacity(65%);
                <?php endif; ?>
            }

            .dakhl-bm-item:hover img {
                filter: grayscale(0%) opacity(100%);
            }
        </style>

        <div class="dakhl-brand-marquee-box" id="<?php echo esc_attr($id); ?>">
            
            <!-- Row 1 -->
            <div class="dakhl-bm-row">
                <div class="dakhl-bm-track">
                    <?php foreach ($row1_brands as $item): 
                        $img_url = !empty($item['logo']['url']) ? $item['logo']['url'] : Utils::get_placeholder_image_src();
                        $name = !empty($item['name']) ? $item['name'] : '';
                        $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '';
                    ?>
                        <?php if (!empty($link_url) && $link_url !== '#'): ?>
                            <a href="<?php echo esc_url($link_url); ?>" class="dakhl-bm-item" title="<?php echo esc_attr($name); ?>">
                                <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" width="140" height="50" loading="lazy" decoding="async">
                            </a>
                        <?php else: ?>
                            <div class="dakhl-bm-item" title="<?php echo esc_attr($name); ?>">
                                <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" width="140" height="50" loading="lazy" decoding="async">
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>

                <!-- Duplicate Track for Seamless Loop -->
                <div class="dakhl-bm-track" aria-hidden="true">
                    <?php foreach ($row1_brands as $item): 
                        $img_url = !empty($item['logo']['url']) ? $item['logo']['url'] : Utils::get_placeholder_image_src();
                        $name = !empty($item['name']) ? $item['name'] : '';
                        $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '';
                    ?>
                        <?php if (!empty($link_url) && $link_url !== '#'): ?>
                            <a href="<?php echo esc_url($link_url); ?>" class="dakhl-bm-item" tabindex="-1">
                                <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" width="140" height="50" loading="lazy" decoding="async">
                            </a>
                        <?php else: ?>
                            <div class="dakhl-bm-item">
                                <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" width="140" height="50" loading="lazy" decoding="async">
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Optional Row 2 (Dual Stream Reverse) -->
            <?php if ($dual_rows && !empty($row2_brands)): ?>
                <div class="dakhl-bm-row">
                    <div class="dakhl-bm-track dakhl-bm-track-reverse">
                        <?php foreach ($row2_brands as $item): 
                            $img_url = !empty($item['logo']['url']) ? $item['logo']['url'] : Utils::get_placeholder_image_src();
                            $name = !empty($item['name']) ? $item['name'] : '';
                            $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '';
                        ?>
                            <?php if (!empty($link_url) && $link_url !== '#'): ?>
                                <a href="<?php echo esc_url($link_url); ?>" class="dakhl-bm-item" title="<?php echo esc_attr($name); ?>">
                                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" width="140" height="50" loading="lazy" decoding="async">
                                </a>
                            <?php else: ?>
                                <div class="dakhl-bm-item" title="<?php echo esc_attr($name); ?>">
                                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" width="140" height="50" loading="lazy" decoding="async">
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>

                    <!-- Duplicate Track 2 for Seamless Loop -->
                    <div class="dakhl-bm-track dakhl-bm-track-reverse" aria-hidden="true">
                        <?php foreach ($row2_brands as $item): 
                            $img_url = !empty($item['logo']['url']) ? $item['logo']['url'] : Utils::get_placeholder_image_src();
                            $name = !empty($item['name']) ? $item['name'] : '';
                            $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '';
                        ?>
                            <?php if (!empty($link_url) && $link_url !== '#'): ?>
                                <a href="<?php echo esc_url($link_url); ?>" class="dakhl-bm-item" tabindex="-1">
                                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" width="140" height="50" loading="lazy" decoding="async">
                                </a>
                            <?php else: ?>
                                <div class="dakhl-bm-item">
                                    <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($name); ?>" width="140" height="50" loading="lazy" decoding="async">
                                </div>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
        <?php
    }
}
