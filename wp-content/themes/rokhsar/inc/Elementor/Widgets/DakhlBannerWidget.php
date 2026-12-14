<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Icons_Manager;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlBannerWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-banner';
    }

    public function get_title() {
        return __('تک بنر دسکتاپ', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-image-box';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'content_section',
            [
                'label' => __('محتوا', 'dakhl'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'image',
            [
                'label' => __('تصویر بنر', 'dakhl'),
                'type' => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Image_Size::get_type(),
            [
                'name' => 'image',
                'default' => 'full',
            ]
        );

        $this->add_control(
            'link',
            [
                'label' => __('لینک بنر', 'dakhl'),
                'type' => Controls_Manager::URL,
                'placeholder' => __('https://your-link.com', 'dakhl'),
                'show_external' => true,
                'default' => [
                    'url' => '',
                    'is_external' => false,
                    'nofollow' => false,
                ],
            ]
        );

        $this->add_control(
            'show_button',
            [
                'label' => __('نمایش دکمه روی بنر', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'button_text',
            [
                'label' => __('متن دکمه', 'dakhl'),
                'type' => Controls_Manager::TEXT,
                'default' => __('مشاهده و خرید', 'dakhl'),
                'condition' => [
                    'show_button' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'button_icon_name',
            [
                'label' => __('نام آیکون (از کتابخانه آیکون‌های رخسار)', 'dakhl'),
                'type' => Controls_Manager::TEXT,
                'default' => 'arrow-left-2',
                'description' => __('نام آیکون را وارد کنید (مثلا: arrow-left-2)', 'dakhl'),
                'condition' => [
                    'show_button' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'button_link',
            [
                'label' => __('لینک دکمه (اختیاری)', 'dakhl'),
                'type' => Controls_Manager::URL,
                'placeholder' => __('https://your-link.com', 'dakhl'),
                'show_external' => true,
                'default' => [
                    'url' => '',
                    'is_external' => false,
                    'nofollow' => false,
                ],
                'condition' => [
                    'show_button' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // Banner Style
        $this->start_controls_section(
            'style_banner_section',
            [
                'label' => __('بنر', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'banner_border_radius',
            [
                'label' => __('انحنای حاشیه (Border Radius)', 'dakhl'),
                'type' => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-wrap' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                    '{{WRAPPER}} .dakhl-banner-wrap img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'banner_box_shadow',
                'label' => __('سایه بنر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-banner-wrap',
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name' => 'banner_border',
                'label' => __('حاشیه بنر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-banner-wrap',
            ]
        );
        
        $this->add_control(
            'hover_animation',
            [
                'label' => __('افکت هاور (بزرگ‌نمایی)', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->end_controls_section();

        // Button Style
        $this->start_controls_section(
            'style_button_section',
            [
                'label' => __('دکمه', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
                'condition' => [
                    'show_button' => 'yes',
                ],
            ]
        );

        $this->add_responsive_control(
            'button_position_x',
            [
                'label' => __('موقعیت افقی', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range' => [
                    'px' => ['min' => 0, 'max' => 1000],
                    '%' => ['min' => 0, 'max' => 100],
                ],
                'default' => [
                    'unit' => '%',
                    'size' => 10,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-btn' => 'left: {{SIZE}}{{UNIT}}; right: auto;',
                    'body.rtl {{WRAPPER}} .dakhl-banner-btn' => 'right: auto; left: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'button_position_y',
            [
                'label' => __('موقعیت عمودی', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range' => [
                    'px' => ['min' => 0, 'max' => 1000],
                    '%' => ['min' => 0, 'max' => 100],
                ],
                'default' => [
                    'unit' => '%',
                    'size' => 50,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-btn' => 'top: {{SIZE}}{{UNIT}}; transform: translateY(-50%);',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name' => 'button_typography',
                'label' => __('تایپوگرافی', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-banner-btn',
            ]
        );

        $this->start_controls_tabs('button_style_tabs');

        $this->start_controls_tab(
            'button_normal',
            [
                'label' => __('عادی', 'dakhl'),
            ]
        );

        $this->add_control(
            'button_text_color',
            [
                'label' => __('رنگ متن', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-btn' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'button_bg_color',
            [
                'label' => __('رنگ پس‌زمینه', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-btn' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'button_icon_color',
            [
                'label' => __('رنگ آیکون', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-btn svg, {{WRAPPER}} .dakhl-banner-btn svg *' => 'fill: {{VALUE}} !important; stroke: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-banner-btn i' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->start_controls_tab(
            'button_hover',
            [
                'label' => __('هاور', 'dakhl'),
            ]
        );

        $this->add_control(
            'button_hover_text_color',
            [
                'label' => __('رنگ متن', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-wrap:hover .dakhl-banner-btn' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'button_hover_bg_color',
            [
                'label' => __('رنگ پس‌زمینه', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-wrap:hover .dakhl-banner-btn' => 'background-color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'button_hover_icon_color',
            [
                'label' => __('رنگ آیکون', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-wrap:hover .dakhl-banner-btn svg, {{WRAPPER}} .dakhl-banner-wrap:hover .dakhl-banner-btn svg *' => 'fill: {{VALUE}} !important; stroke: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-banner-wrap:hover .dakhl-banner-btn i' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_responsive_control(
            'button_padding',
            [
                'label' => __('فاصله داخلی (Padding)', 'dakhl'),
                'type' => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'button_border_radius',
            [
                'label' => __('انحنای حاشیه دکمه', 'dakhl'),
                'type' => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-btn' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_responsive_control(
            'button_icon_space',
            [
                'label' => __('فاصله آیکون', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-banner-btn i' => 'margin-right: {{SIZE}}{{UNIT}}; margin-left: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .dakhl-banner-btn svg' => 'margin-right: {{SIZE}}{{UNIT}}; margin-left: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if (empty($settings['image']['url'])) {
            return;
        }

        $hover_class = ($settings['hover_animation'] === 'yes') ? 'has-hover-anim' : '';

        ?>
        <style>
            .dakhl-banner-wrap {
                position: relative;
                display: block;
                overflow: hidden;
            }
            .dakhl-banner-wrap img {
                width: 100%;
                height: auto;
                display: block;
                transition: transform 0.4s ease;
            }
            .dakhl-banner-wrap.has-hover-anim:hover img {
                transform: scale(1.03);
            }
            .dakhl-banner-link-overlay {
                position: absolute;
                inset: 0;
                z-index: 1;
            }
            .dakhl-banner-btn {
                position: absolute;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: all 0.3s ease;
                z-index: 2;
                white-space: nowrap;
                text-decoration: none;
            }
            .dakhl-banner-btn i, .dakhl-banner-btn svg {
                font-size: 1.1em;
            }
            .dakhl-banner-btn svg {
                width: 1em;
                height: 1em;
                fill: currentColor;
            }
        </style>

        <div class="dakhl-banner-wrap <?php echo esc_attr($hover_class); ?>">
            <?php 
            Group_Control_Image_Size::print_attachment_image_html($settings, 'image'); 
            
            if (!empty($settings['link']['url'])) {
                $this->add_link_attributes('banner_link', $settings['link']);
                echo '<a ' . $this->get_render_attribute_string('banner_link') . ' class="dakhl-banner-link-overlay"></a>';
            }
            
            if ($settings['show_button'] === 'yes') : 
                $btn_tag = 'div';
                if (!empty($settings['button_link']['url'])) {
                    $btn_tag = 'a';
                    $this->add_link_attributes('btn_link', $settings['button_link']);
                }
                $btn_attrs = ($btn_tag === 'a') ? $this->get_render_attribute_string('btn_link') : '';
            ?>
                <<?php echo $btn_tag; ?> <?php echo $btn_attrs; ?> class="dakhl-banner-btn">
                    <span><?php echo esc_html($settings['button_text']); ?></span>
                    <?php 
                    if (!empty($settings['button_icon_name'])) {
                        $icon_name = sanitize_text_field($settings['button_icon_name']);
                        $icon_path = get_template_directory() . '/assets/icons/' . $icon_name . '.svg';
                        if (file_exists($icon_path)) {
                            echo file_get_contents($icon_path);
                        }
                    }
                    ?>
                </<?php echo $btn_tag; ?>>
            <?php endif; ?>
        </div>
        <?php
    }
}
