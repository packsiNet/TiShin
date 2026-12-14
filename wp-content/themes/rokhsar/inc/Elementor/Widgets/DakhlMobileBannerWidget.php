<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Typography;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlMobileBannerWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-mobile-banner';
    }

    public function get_title() {
        return __('تک بنر موبایل', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-banner';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    protected function register_controls() {

        // ==================== CONTENT: BANNER ==================== //
        $this->start_controls_section(
            'section_content',
            [
                'label' => __('تصویر و لینک بنر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'image',
            [
                'label'   => __('تصویر بنر', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Image_Size::get_type(),
            [
                'name'    => 'image',
                'default' => 'full',
            ]
        );

        $this->add_control(
            'link',
            [
                'label'       => __('لینک بنر', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => __('https://your-link.com', 'dakhl'),
                'default'     => [
                    'url'         => '',
                    'is_external' => false,
                    'nofollow'    => false,
                ],
            ]
        );

        $this->add_control(
            'alt_text',
            [
                'label'       => __('متن جایگزین (سئو)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('عنوان بنر', 'dakhl'),
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: MOBILE & BLEED ==================== //
        $this->start_controls_section(
            'section_layout',
            [
                'label' => __('تنظیمات نفوذ به لبه‌ها و چیدمان', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'edge_to_edge',
            [
                'label'        => __('چسبیدن تمام‌عرض به لبه‌های صفحه در گوشی', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('حذف فاصله‌های خالی چپ و راست کانتینر برای نمایش تمام‌صفحه و چسبیده در موبایل.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'edge_margin_bleed',
            [
                'label'      => __('میزان نفوذ به لبه‌ها (Negative Margin)', 'dakhl'),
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
                    '@media (max-width: 768px) { {{WRAPPER}} .dakhl-mb-wrap' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->add_control(
            'banner_aspect_ratio',
            [
                'label'   => __('نسبت ابعاد بنر (Aspect Ratio)', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'auto'   => __('طبیعی (اندازه و نسبت خودکار عکس)', 'dakhl'),
                    '2/1'    => __('استاندارد موبایل (۲:۱)', 'dakhl'),
                    '2.2/1'  => __('کشیده موبایل (۲.۲:۱)', 'dakhl'),
                    '16/9'   => __('عریض (۱۶:۹)', 'dakhl'),
                    '3/1'    => __('نوار باریک (۳:۱)', 'dakhl'),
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
                    'size' => 160,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mb-card' => 'height: {{SIZE}}{{UNIT}} !important; aspect-ratio: unset !important;',
                ],
                'condition'  => ['banner_aspect_ratio' => 'custom'],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: OVERLAY BUTTON (OPTIONAL) ==================== //
        $this->start_controls_section(
            'section_overlay',
            [
                'label' => __('دکمه روی بنر (اختیاری)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_button',
            [
                'label'        => __('نمایش دکمه شناور روی بنر', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->add_control(
            'button_text',
            [
                'label'     => __('متن دکمه', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده و خرید', 'dakhl'),
                'condition' => ['show_button' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'button_pos_bottom',
            [
                'label'      => __('فاصله از پایین (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => ['px' => ['min' => 4, 'max' => 100]],
                'default'    => ['size' => 14],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mb-btn' => 'bottom: {{SIZE}}{{UNIT}} !important;',
                ],
                'condition'  => ['show_button' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'button_pos_left',
            [
                'label'      => __('فاصله از چپ (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => ['px' => ['min' => 4, 'max' => 100]],
                'default'    => ['size' => 14],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mb-btn' => 'left: {{SIZE}}{{UNIT}} !important;',
                ],
                'condition'  => ['show_button' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: BANNER ==================== //
        $this->start_controls_section(
            'style_section_banner',
            [
                'label' => __('استایل بنر و گوشه‌ها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'border_radius',
            [
                'label'      => __('گردی گوشه‌های بنر', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default'    => [
                    'size' => 16,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-mb-card, {{WRAPPER}} .dakhl-mb-card img' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'box_shadow',
                'label'    => __('سایه بنر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mb-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('حاشیه دور بنر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mb-card',
            ]
        );

        $this->add_control(
            'hover_effect',
            [
                'label'   => __('افکت تعاملی در لمس / هاور', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'zoom' => __('زوم نرم تصویر (Zoom)', 'dakhl'),
                    'lift' => __('شناور شدن و بالا آمدن (Lift)', 'dakhl'),
                    'none' => __('بدون افکت', 'dakhl'),
                ],
                'default' => 'zoom',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: BUTTON ==================== //
        $this->start_controls_section(
            'style_section_button',
            [
                'label'     => __('استایل دکمه شناور', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_button' => 'yes'],
            ]
        );

        $this->add_control(
            'btn_bg_color',
            [
                'label'     => __('پس‌زمینه دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#18181b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mb-btn' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'btn_text_color',
            [
                'label'     => __('رنگ متن دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-mb-btn' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'btn_typography',
                'label'    => __('تایپوگرافی دکمه', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-mb-btn',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $id = 'dakhl-mb-' . $this->get_id();

        $img_src = !empty($settings['image']['url']) ? $settings['image']['url'] : Utils::get_placeholder_image_src();
        $link_url = !empty($settings['link']['url']) ? $settings['link']['url'] : '';
        $alt_text = !empty($settings['alt_text']) ? $settings['alt_text'] : 'بنر موبایل رخسار';
        $is_external = !empty($settings['link']['is_external']) ? ' target="_blank"' : '';
        $nofollow = !empty($settings['link']['nofollow']) ? ' rel="nofollow"' : '';
        $show_btn = ($settings['show_button'] === 'yes') && !empty($settings['button_text']);
        $hover_effect = !empty($settings['hover_effect']) ? $settings['hover_effect'] : 'zoom';

        // Ratio css
        $ratio_css = 'auto';
        if (!empty($settings['banner_aspect_ratio'])) {
            if ($settings['banner_aspect_ratio'] === 'auto') {
                $ratio_css = 'auto';
            } elseif ($settings['banner_aspect_ratio'] === 'custom') {
                $ratio_css = 'unset';
            } else {
                $ratio_css = str_replace('/', ' / ', $settings['banner_aspect_ratio']);
            }
        }
        ?>

        <style>
            .dakhl-mb-wrap {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 10px 0;
            }

            .dakhl-mb-card {
                position: relative;
                width: 100%;
                display: block;
                overflow: hidden;
                border-radius: 16px;
                text-decoration: none;
                box-sizing: border-box;
                box-shadow: 0 4px 14px rgba(0,0,0,0.06);
                <?php if ($ratio_css !== 'auto' && $ratio_css !== 'unset'): ?>
                    aspect-ratio: <?php echo $ratio_css; ?>;
                <?php endif; ?>
                transition: transform 0.3s cubic-bezier(0.2, 0, 0, 1), box-shadow 0.3s ease;
            }

            <?php if ($hover_effect === 'lift'): ?>
                .dakhl-mb-card:hover {
                    transform: translateY(-4px);
                    box-shadow: 0 12px 28px rgba(0,0,0,0.12);
                }
            <?php endif; ?>

            .dakhl-mb-card img {
                width: 100%;
                display: block;
                border-radius: 16px;
                transition: transform 0.4s cubic-bezier(0.2, 0, 0, 1);
                <?php if ($ratio_css === 'auto'): ?>
                    height: auto;
                    object-fit: contain;
                <?php else: ?>
                    height: 100%;
                    object-fit: cover;
                <?php endif; ?>
            }

            <?php if ($hover_effect === 'zoom'): ?>
                .dakhl-mb-card:hover img {
                    transform: scale(1.04);
                }
            <?php endif; ?>

            /* Floating Button */
            .dakhl-mb-btn {
                position: absolute;
                bottom: 14px;
                left: 14px;
                background: #18181b;
                color: #ffffff;
                font-size: 12px;
                font-weight: 700;
                padding: 6px 14px;
                border-radius: 8px;
                display: inline-flex;
                align-items: center;
                gap: 5px;
                z-index: 5;
                box-shadow: 0 4px 12px rgba(0,0,0,0.25);
                transition: all 0.25s ease;
            }
            .dakhl-mb-btn svg {
                width: 13px;
                height: 13px;
                display: block;
                transition: transform 0.2s ease;
            }
            .dakhl-mb-card:hover .dakhl-mb-btn {
                background: #000000;
                transform: scale(1.03);
            }
            .dakhl-mb-card:hover .dakhl-mb-btn svg {
                transform: translateX(-2px);
            }
        </style>

        <div class="dakhl-mb-wrap" id="<?php echo esc_attr($id); ?>">
            <?php if (!empty($link_url) && $link_url !== '#'): ?>
                <a href="<?php echo esc_url($link_url); ?>" class="dakhl-mb-card"<?php echo $is_external . $nofollow; ?>>
                    <?php 
                    if (!empty($settings['image']['id'])) {
                        echo wp_get_attachment_image($settings['image']['id'], $settings['image_size']);
                    } else {
                        echo '<img src="' . esc_url($img_src) . '" alt="' . esc_attr($alt_text) . '" width="768" height="320" loading="lazy" decoding="async">';
                    }
                    ?>
                    <?php if ($show_btn): ?>
                        <span class="dakhl-mb-btn">
                            <span><?php echo esc_html($settings['button_text']); ?></span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                        </span>
                    <?php endif; ?>
                </a>
            <?php else: ?>
                <div class="dakhl-mb-card">
                    <?php 
                    if (!empty($settings['image']['id'])) {
                        echo wp_get_attachment_image($settings['image']['id'], $settings['image_size']);
                    } else {
                        echo '<img src="' . esc_url($img_src) . '" alt="' . esc_attr($alt_text) . '" width="768" height="320" loading="lazy" decoding="async">';
                    }
                    ?>
                    <?php if ($show_btn): ?>
                        <span class="dakhl-mb-btn">
                            <span><?php echo esc_html($settings['button_text']); ?></span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }
}
