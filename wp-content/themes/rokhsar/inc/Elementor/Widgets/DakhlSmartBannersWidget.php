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

class DakhlSmartBannersWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-smart-banners';
    }

    public function get_title() {
        return __('بنرهای هوشمند رخسار', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-image-box';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    protected function register_controls() {

        // ==================== CONTENT: BANNERS ==================== //
        $this->start_controls_section(
            'section_banners',
            [
                'label' => __('بنرها و تصاویر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'image',
            [
                'label'   => __('تصویر بنر', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'       => __('لینک بنر', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/campaign',
                'default'     => [
                    'url' => '#',
                ],
            ]
        );

        $repeater->add_control(
            'alt_text',
            [
                'label'       => __('متن جایگزین (Alt برای سئو)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('توضیح کوتاه بنر', 'dakhl'),
            ]
        );

        $this->add_control(
            'banners_list',
            [
                'label'       => __('لیست بنرها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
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
                'title_field' => 'بنر شماره {{{ _id }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: LAYOUT SETTINGS ==================== //
        $this->start_controls_section(
            'section_layout',
            [
                'label' => __('تنظیمات هوشمند چیدمان', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_responsive_control(
            'grid_columns',
            [
                'label'     => __('تعداد ستون‌ها', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'auto' => __('خودکار (هوشمند بر اساس تعداد بنرها)', 'dakhl'),
                    '1'    => '۱ ستون (تمام‌عرض)',
                    '2'    => '۲ ستون (نصف صفحه)',
                    '3'    => '۳ ستون',
                    '4'    => '۴ ستون',
                    '5'    => '۵ ستون',
                    '6'    => '۶ ستون',
                ],
                'default'        => 'auto',
                'tablet_default' => 'auto',
                'mobile_default' => 'auto',
            ]
        );

        $this->add_responsive_control(
            'space_between',
            [
                'label'   => __('فاصله بین بنرها (px)', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default' => [
                    'size' => 16,
                ],
                'tablet_default' => [
                    'size' => 12,
                ],
                'mobile_default' => [
                    'size' => 10,
                ],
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
                    '{{WRAPPER}} .dakhl-smart-banners-grid.is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important; max-width: unset !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: BANNERS ==================== //
        $this->start_controls_section(
            'style_banners_section',
            [
                'label' => __('استایل و جلوه‌های بنر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'banner_aspect_ratio',
            [
                'label'   => __('نسبت ابعاد کادر (Aspect Ratio)', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'auto'   => __('طبیعی (اندازه اصلی تصویر)', 'dakhl'),
                    '3/1'    => __('بسیار کشیده (۳:۱)', 'dakhl'),
                    '21/9'   => __('سینمایی (۲۱:۹)', 'dakhl'),
                    '16/9'   => __('عریض استاندارد (۱۶:۹)', 'dakhl'),
                    '4/3'    => __('افقی استاندارد (۴:۳)', 'dakhl'),
                    '1/1'    => __('مربع (۱:۱)', 'dakhl'),
                    'custom' => __('ارتفاع دستی به پیکسل (px)', 'dakhl'),
                ],
                'default' => 'auto',
            ]
        );

        $this->add_responsive_control(
            'banner_height',
            [
                'label'      => __('ارتفاع دستی بنر (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 80,
                        'max' => 600,
                    ],
                ],
                'default'    => [
                    'size' => 180,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-sb-item' => 'height: {{SIZE}}{{UNIT}} !important; aspect-ratio: unset !important;',
                ],
                'condition'  => [
                    'banner_aspect_ratio' => 'custom',
                ],
            ]
        );

        $this->add_control(
            'image_fit',
            [
                'label'     => __('نحوه نمایش عکس داخل کادر', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'cover'   => __('پوشش کامل کادر (Cover)', 'dakhl'),
                    'contain' => __('نمایش کامل بدون برش (Contain)', 'dakhl'),
                ],
                'default'   => 'cover',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-sb-item img' => 'object-fit: {{VALUE}} !important;',
                ],
                'condition' => [
                    'banner_aspect_ratio!' => 'auto',
                ],
            ]
        );

        $this->add_responsive_control(
            'banner_border_radius',
            [
                'label'     => __('گردی گوشه‌ها (Border Radius)', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'   => [
                    'size' => 14,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-sb-item, {{WRAPPER}} .dakhl-sb-item img' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'hover_effect',
            [
                'label'   => __('افکت هاور (جلوه تعاملی)', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'zoom'  => __('زوم ملایم تصویر (Zoom In)', 'dakhl'),
                    'lift'  => __('بالا آمدن کادر (Lift Up)', 'dakhl'),
                    'shine' => __('افکت نوری براق (Shine)', 'dakhl'),
                    'none'  => __('بدون افکت', 'dakhl'),
                ],
                'default' => 'zoom',
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'banner_border',
                'label'    => __('حاشیه دور بنر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-sb-item',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'banner_shadow',
                'label'    => __('سایه بنر (عادی)', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-sb-item',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'banner_shadow_hover',
                'label'    => __('سایه در حالت هاور', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-sb-item:hover',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $banners = !empty($settings['banners_list']) ? $settings['banners_list'] : [];
        if (empty($banners)) {
            return;
        }

        $id = 'dakhl-smart-banners-' . $this->get_id();
        $banners_count = count($banners);

        // Smart column resolution
        $grid_cols_desktop = !empty($settings['grid_columns']) ? $settings['grid_columns'] : 'auto';
        $cols_desktop = ($grid_cols_desktop === 'auto') ? min(max($banners_count, 1), 6) : intval($grid_cols_desktop);

        $grid_cols_tablet = !empty($settings['grid_columns_tablet']) ? $settings['grid_columns_tablet'] : 'auto';
        $cols_tablet = ($grid_cols_tablet === 'auto') ? min(max($banners_count, 1), 2) : intval($grid_cols_tablet);

        $grid_cols_mobile = !empty($settings['grid_columns_mobile']) ? $settings['grid_columns_mobile'] : 'auto';
        $cols_mobile = ($grid_cols_mobile === 'auto') ? min(max($banners_count, 1), 2) : intval($grid_cols_mobile);

        $space_between_desktop = isset($settings['space_between']['size']) ? intval($settings['space_between']['size']) : 16;
        $space_between_tablet  = isset($settings['space_between_tablet']['size']) ? intval($settings['space_between_tablet']['size']) : min($space_between_desktop, 12);
        $space_between_mobile  = isset($settings['space_between_mobile']['size']) ? intval($settings['space_between_mobile']['size']) : min($space_between_desktop, 10);
        $hover_effect = !empty($settings['hover_effect']) ? $settings['hover_effect'] : 'zoom';

        // Aspect ratio handling
        $ratio_css = 'auto';
        if (!empty($settings['banner_aspect_ratio']) && $settings['banner_aspect_ratio'] !== 'auto' && $settings['banner_aspect_ratio'] !== 'custom') {
            $ratio_css = str_replace('/', ' / ', $settings['banner_aspect_ratio']);
        }

        $grid_classes = ['dakhl-smart-banners-grid'];
        $bleed_size = (isset($settings['edge_margin_bleed']['size']) && $settings['edge_margin_bleed']['size'] !== '') ? intval($settings['edge_margin_bleed']['size']) : 15;
        if (isset($settings['edge_to_edge']) && $settings['edge_to_edge'] === 'yes') {
            $grid_classes[] = 'is-edge-to-edge';
        }
        ?>

        <style>
            #<?php echo esc_attr($id); ?>.dakhl-smart-banners-grid {
                display: grid !important;
                grid-template-columns: repeat(<?php echo $cols_desktop; ?>, 1fr) !important;
                gap: <?php echo $space_between_desktop; ?>px;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 15px 0;
            }

            @media (min-width: 769px) {
                #<?php echo esc_attr($id); ?>.dakhl-smart-banners-grid,
                .dakhl-smart-banners-grid.is-edge-to-edge {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                    width: 100% !important;
                    max-width: 100% !important;
                }
            }

            @media (max-width: 768px) {
                .dakhl-smart-banners-grid.is-edge-to-edge {
                    margin-left: -<?php echo $bleed_size; ?>px !important;
                    margin-right: -<?php echo $bleed_size; ?>px !important;
                    width: calc(100% + <?php echo ($bleed_size * 2); ?>px) !important;
                    max-width: unset !important;
                }
            }
            @media (max-width: 1024px) {
                #<?php echo esc_attr($id); ?>.dakhl-smart-banners-grid {
                    grid-template-columns: repeat(<?php echo $cols_tablet; ?>, 1fr) !important;
                    gap: <?php echo $space_between_tablet; ?>px;
                }
            }
            @media (max-width: 640px) {
                #<?php echo esc_attr($id); ?>.dakhl-smart-banners-grid {
                    grid-template-columns: repeat(<?php echo $cols_mobile; ?>, 1fr) !important;
                    gap: <?php echo $space_between_mobile; ?>px;
                }
            }

            #<?php echo esc_attr($id); ?> .dakhl-sb-item {
                position: relative;
                display: block;
                width: 100%;
                overflow: hidden;
                box-sizing: border-box;
                text-decoration: none;
                border-radius: 14px;
                background-color: transparent;
                <?php if ($ratio_css !== 'auto'): ?>
                    aspect-ratio: <?php echo $ratio_css; ?>;
                <?php endif; ?>
                transition: transform 0.3s cubic-bezier(0.2, 0, 0, 1), box-shadow 0.3s ease;
            }

            #<?php echo esc_attr($id); ?> .dakhl-sb-item img {
                width: 100%;
                height: 100%;
                display: block;
                border-radius: 14px;
                <?php if ($ratio_css === 'auto'): ?>
                    height: auto;
                <?php else: ?>
                    object-fit: cover;
                <?php endif; ?>
                transition: transform 0.4s cubic-bezier(0.2, 0, 0, 1), filter 0.3s ease;
            }

            /* Hover: Zoom */
            <?php if ($hover_effect === 'zoom'): ?>
                #<?php echo esc_attr($id); ?> .dakhl-sb-item:hover img {
                    transform: scale(1.03);
                }
            <?php endif; ?>

            /* Hover: Lift */
            <?php if ($hover_effect === 'lift'): ?>
                #<?php echo esc_attr($id); ?> .dakhl-sb-item:hover {
                    transform: translateY(-4px);
                }
            <?php endif; ?>

            /* Hover: Shine Effect */
            <?php if ($hover_effect === 'shine'): ?>
                #<?php echo esc_attr($id); ?> .dakhl-sb-item::after {
                    content: '';
                    position: absolute;
                    top: 0;
                    left: -100%;
                    width: 60%;
                    height: 100%;
                    background: linear-gradient(to right, rgba(255,255,255,0) 0%, rgba(255,255,255,0.25) 50%, rgba(255,255,255,0) 100%);
                    transform: skewX(-25deg);
                    transition: all 0.75s ease;
                    pointer-events: none;
                }
                #<?php echo esc_attr($id); ?> .dakhl-sb-item:hover::after {
                    left: 140%;
                }
            <?php endif; ?>
        </style>

        <div class="<?php echo esc_attr(implode(' ', $grid_classes)); ?>" id="<?php echo esc_attr($id); ?>">
            <?php foreach ($banners as $item): 
                $img_url = !empty($item['image']['url']) ? $item['image']['url'] : Utils::get_placeholder_image_src();
                $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '';
                $alt_text = !empty($item['alt_text']) ? $item['alt_text'] : 'بنر تبلیغاتی';
                $is_external = !empty($item['link']['is_external']) ? ' target="_blank"' : '';
                $nofollow = !empty($item['link']['nofollow']) ? ' rel="nofollow"' : '';
            ?>
                <?php if (!empty($link_url) && $link_url !== '#'): ?>
                    <a href="<?php echo esc_url($link_url); ?>" class="dakhl-sb-item"<?php echo $is_external . $nofollow; ?>>
                        <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($alt_text); ?>" width="600" height="300" loading="lazy" decoding="async">
                    </a>
                <?php else: ?>
                    <div class="dakhl-sb-item">
                        <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($alt_text); ?>" width="600" height="300" loading="lazy" decoding="async">
                    </div>
                <?php endif; ?>
            <?php endforeach; ?>
        </div>
        <?php
    }
}
