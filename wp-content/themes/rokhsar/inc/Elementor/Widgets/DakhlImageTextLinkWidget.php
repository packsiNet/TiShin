<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Utils;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Image_Size;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlImageTextLinkWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-image-text-link';
    }

    public function get_title() {
        return __('لیست تصویر افقی دسکتاپ', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-gallery-grid';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    protected function register_controls() {

        $this->start_controls_section(
            'content_section',
            [
                'label' => __('آیتم‌ها', 'dakhl'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'image',
            [
                'label' => __('تصویر', 'dakhl'),
                'type' => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'title',
            [
                'label' => __('متن', 'dakhl'),
                'type' => Controls_Manager::TEXT,
                'default' => __('عنوان', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label' => __('لینک', 'dakhl'),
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
            'items',
            [
                'label' => __('لیست آیتم‌ها', 'dakhl'),
                'type' => Controls_Manager::REPEATER,
                'fields' => $repeater->get_controls(),
                'default' => [
                    [
                        'title' => __('عطر و ادکلن', 'dakhl'),
                        'image' => [
                            'url' => Utils::get_placeholder_image_src(),
                        ],
                    ],
                    [
                        'title' => __('مکمل غذایی و ورزشی', 'dakhl'),
                        'image' => [
                            'url' => Utils::get_placeholder_image_src(),
                        ],
                    ],
                    [
                        'title' => __('مراقبت پوست', 'dakhl'),
                        'image' => [
                            'url' => Utils::get_placeholder_image_src(),
                        ],
                    ],
                ],
                'title_field' => '{{{ title }}}',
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

        // ==================== CONTENT: MOBILE LAYOUT & EDGE BLEED ==================== //
        $this->start_controls_section(
            'section_mobile_layout',
            [
                'label' => __('تنظیمات نمایش موبایل و نفوذ به لبه', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'enable_mobile_scroll',
            [
                'label'        => __('اسکرول افقی در موبایل', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'render_type'  => 'template',
                'description'  => __('نمایش آیتم‌ها به صورت اسکرول افقی لمسی و روان در صفحه موبایل.', 'dakhl'),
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
                'render_type'  => 'template',
                'description'  => __('حذف فاصله‌های خالی چپ و راست کانتینر برای نفوذ کامل به لبه‌ها در موبایل.', 'dakhl'),
                'condition'    => [
                    'enable_mobile_scroll' => 'yes',
                ],
            ]
        );

        $this->add_responsive_control(
            'edge_margin_bleed',
            [
                'label'          => __('میزان نفوذ به لبه‌ها (px)', 'dakhl'),
                'type'           => Controls_Manager::SLIDER,
                'size_units'     => ['px'],
                'range'          => [
                    'px' => [
                        'min' => 0,
                        'max' => 60,
                    ],
                ],
                'default'        => [
                    'size' => 0,
                    'unit' => 'px',
                ],
                'tablet_default' => [
                    'size' => 0,
                    'unit' => 'px',
                ],
                'mobile_default' => [
                    'size' => 15,
                    'unit' => 'px',
                ],
                'selectors'      => [
                    '{{WRAPPER}}.is-edge-to-edge, {{WRAPPER}} .is-edge-to-edge, {{WRAPPER}} .dakhl-itl-wrapper.is-edge-to-edge' => 'margin-left: -{{SIZE}}px !important; margin-right: -{{SIZE}}px !important; width: calc(100% + ({{SIZE}}px * 2)) !important; max-width: unset !important;',
                ],
                'render_type'    => 'template',
                'condition'      => [
                    'enable_mobile_scroll' => 'yes',
                    'edge_to_edge'         => 'yes',
                ],
            ]
        );

        $this->add_responsive_control(
            'mobile_side_padding',
            [
                'label'          => __('فاصله داخلی از لبه‌ها (px)', 'dakhl'),
                'type'           => Controls_Manager::SLIDER,
                'size_units'     => ['px'],
                'range'          => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'        => [
                    'size' => 0,
                    'unit' => 'px',
                ],
                'tablet_default' => [
                    'size' => 0,
                    'unit' => 'px',
                ],
                'mobile_default' => [
                    'size' => 12,
                    'unit' => 'px',
                ],
                'selectors'      => [
                    '{{WRAPPER}} .dakhl-itl-wrapper.has-mobile-scroll' => 'padding-left: {{SIZE}}px !important; padding-right: {{SIZE}}px !important;',
                ],
                'render_type'    => 'template',
                'condition'      => [
                    'enable_mobile_scroll' => 'yes',
                ],
            ]
        );

        $this->add_responsive_control(
            'mobile_item_width',
            [
                'label'          => __('عرض هر آیتم در موبایل (px)', 'dakhl'),
                'type'           => Controls_Manager::SLIDER,
                'size_units'     => ['px'],
                'range'          => [
                    'px' => [
                        'min' => 40,
                        'max' => 200,
                    ],
                ],
                'default'        => [
                    'unit' => 'px',
                ],
                'mobile_default' => [
                    'size' => 76,
                    'unit' => 'px',
                ],
                'selectors'      => [
                    '{{WRAPPER}} .dakhl-itl-wrapper.has-mobile-scroll .dakhl-itl-item' => 'width: {{SIZE}}px !important; min-width: {{SIZE}}px !important; max-width: {{SIZE}}px !important; flex: 0 0 {{SIZE}}px !important;',
                ],
                'render_type'    => 'template',
                'condition'      => [
                    'enable_mobile_scroll' => 'yes',
                ],
            ]
        );

        $this->add_responsive_control(
            'mobile_gap',
            [
                'label'          => __('فاصله بین آیتم‌ها در موبایل (px)', 'dakhl'),
                'type'           => Controls_Manager::SLIDER,
                'size_units'     => ['px'],
                'range'          => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'        => [
                    'unit' => 'px',
                ],
                'mobile_default' => [
                    'size' => 14,
                    'unit' => 'px',
                ],
                'selectors'      => [
                    '{{WRAPPER}} .dakhl-itl-wrapper.has-mobile-scroll' => 'gap: {{SIZE}}px !important;',
                ],
                'render_type'    => 'template',
                'condition'      => [
                    'enable_mobile_scroll' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // Style Settings
        $this->start_controls_section(
            'style_section_layout',
            [
                'label' => __('چیدمان', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'gap',
            [
                'label' => __('فاصله بین آیتم‌ها', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 100,
                    ],
                ],
                'default' => [
                    'size' => 20,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-wrapper' => 'gap: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'alignment',
            [
                'label' => __('تراز بندی کل', 'dakhl'),
                'type' => Controls_Manager::CHOOSE,
                'options' => [
                    'flex-start' => [
                        'title' => __('راست', 'dakhl'),
                        'icon' => 'eicon-text-align-right',
                    ],
                    'center' => [
                        'title' => __('وسط', 'dakhl'),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'flex-end' => [
                        'title' => __('چپ', 'dakhl'),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'space-between' => [
                        'title' => __('فاصله برابر', 'dakhl'),
                        'icon' => 'eicon-justify-space-between',
                    ],
                ],
                'default' => 'center',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-wrapper' => 'justify-content: {{VALUE}} !important;',
                ],
            ]
        );
        
        $this->add_control(
            'wrap_items',
            [
                'label' => __('شکستن خط (Wrap)', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'wrap',
                'default' => 'wrap',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-wrapper' => 'flex-wrap: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // Image Style
        $this->start_controls_section(
            'style_section_image',
            [
                'label' => __('تصویر', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'image_width',
            [
                'label' => __('عرض تصویر', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px', '%', 'vw'],
                'range' => [
                    'px' => [
                        'min' => 20,
                        'max' => 300,
                    ],
                ],
                'default' => [
                    'size' => 80,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-img' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'image_border_radius',
            [
                'label' => __('انحنای حاشیه (Border Radius)', 'dakhl'),
                'type' => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default' => [
                    'top' => '50',
                    'right' => '50',
                    'bottom' => '50',
                    'left' => '50',
                    'unit' => '%',
                    'isLinked' => true,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-img img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                    '{{WRAPPER}} .dakhl-itl-img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name' => 'image_border',
                'label' => __('حاشیه', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-itl-img',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'image_box_shadow',
                'label' => __('سایه', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-itl-img',
            ]
        );
        
        $this->add_control(
            'image_background',
            [
                'label' => __('رنگ پس‌زمینه تصویر', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-img' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'image_spacing',
            [
                'label' => __('فاصله تصویر تا متن', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range' => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default' => [
                    'size' => 15,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-img' => 'margin-bottom: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // Text Style
        $this->start_controls_section(
            'style_section_text',
            [
                'label' => __('متن', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'text_color',
            [
                'label' => __('رنگ متن', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'text_hover_color',
            [
                'label' => __('رنگ متن در هاور', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-item:hover .dakhl-itl-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name' => 'text_typography',
                'label' => __('تایپوگرافی', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-itl-title',
            ]
        );

        $this->add_responsive_control(
            'text_alignment',
            [
                'label' => __('تراز متن', 'dakhl'),
                'type' => Controls_Manager::CHOOSE,
                'options' => [
                    'left' => [
                        'title' => __('چپ', 'dakhl'),
                        'icon' => 'eicon-text-align-left',
                    ],
                    'center' => [
                        'title' => __('وسط', 'dakhl'),
                        'icon' => 'eicon-text-align-center',
                    ],
                    'right' => [
                        'title' => __('راست', 'dakhl'),
                        'icon' => 'eicon-text-align-right',
                    ],
                ],
                'default' => 'center',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-itl-title' => 'text-align: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if (empty($settings['items'])) {
            return;
        }

        $id = $this->get_id();
        $enable_mobile_scroll = !isset($settings['enable_mobile_scroll']) || $settings['enable_mobile_scroll'] === 'yes';
        $edge_to_edge = $enable_mobile_scroll && (!isset($settings['edge_to_edge']) || $settings['edge_to_edge'] === 'yes');

        if ($edge_to_edge) {
            $this->add_render_attribute('_wrapper', 'class', 'is-edge-to-edge');
        }

        $bleed_size = 15;
        if (isset($settings['edge_margin_bleed_mobile']['size']) && $settings['edge_margin_bleed_mobile']['size'] !== '') {
            $bleed_size = intval($settings['edge_margin_bleed_mobile']['size']);
        } elseif (isset($settings['edge_margin_bleed']['size']) && $settings['edge_margin_bleed']['size'] !== '') {
            $bleed_size = intval($settings['edge_margin_bleed']['size']);
        }

        $side_padding = 12;
        if (isset($settings['mobile_side_padding_mobile']['size']) && $settings['mobile_side_padding_mobile']['size'] !== '') {
            $side_padding = intval($settings['mobile_side_padding_mobile']['size']);
        } elseif (isset($settings['mobile_side_padding']['size']) && $settings['mobile_side_padding']['size'] !== '') {
            $side_padding = intval($settings['mobile_side_padding']['size']);
        }

        $item_width = 76;
        if (isset($settings['mobile_item_width_mobile']['size']) && $settings['mobile_item_width_mobile']['size'] !== '') {
            $item_width = intval($settings['mobile_item_width_mobile']['size']);
        } elseif (isset($settings['mobile_item_width']['size']) && $settings['mobile_item_width']['size'] !== '') {
            $item_width = intval($settings['mobile_item_width']['size']);
        }

        $mobile_gap = 14;
        if (isset($settings['mobile_gap_mobile']['size']) && $settings['mobile_gap_mobile']['size'] !== '') {
            $mobile_gap = intval($settings['mobile_gap_mobile']['size']);
        } elseif (isset($settings['mobile_gap']['size']) && $settings['mobile_gap']['size'] !== '') {
            $mobile_gap = intval($settings['mobile_gap']['size']);
        }

        $wrapper_classes = ['dakhl-itl-wrapper'];
        if ($enable_mobile_scroll) {
            $wrapper_classes[] = 'has-mobile-scroll';
        }
        if ($edge_to_edge) {
            $wrapper_classes[] = 'is-edge-to-edge';
        }

        ?>
        <style>
            #dakhl-itl-<?php echo esc_attr($id); ?>.dakhl-itl-wrapper {
                display: flex;
                list-style: none;
                padding: 0;
                margin: 0;
                box-sizing: border-box;
            }
            #dakhl-itl-<?php echo esc_attr($id); ?> .dakhl-itl-item {
                display: flex;
                flex-direction: column;
                align-items: center;
                text-decoration: none;
                cursor: pointer;
                box-sizing: border-box;
                text-align: center;
                transition: transform 0.25s ease;
            }
            #dakhl-itl-<?php echo esc_attr($id); ?> .dakhl-itl-item:hover {
                transform: translateY(-3px);
            }
            #dakhl-itl-<?php echo esc_attr($id); ?> .dakhl-itl-img {
                display: flex;
                justify-content: center;
                align-items: center;
                overflow: hidden;
                box-sizing: border-box;
                transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            }
            #dakhl-itl-<?php echo esc_attr($id); ?> .dakhl-itl-item:hover .dakhl-itl-img {
                transform: scale(1.05);
            }
            #dakhl-itl-<?php echo esc_attr($id); ?> .dakhl-itl-img img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }
            #dakhl-itl-<?php echo esc_attr($id); ?> .dakhl-itl-title {
                margin: 0;
                transition: color 0.3s ease;
                word-break: break-word;
                max-width: 100%;
            }

            @media (min-width: 769px) {
                #dakhl-itl-<?php echo esc_attr($id); ?>.dakhl-itl-wrapper {
                    flex-wrap: <?php echo (!empty($settings['wrap_items']) && $settings['wrap_items'] === 'wrap') ? 'wrap' : 'nowrap'; ?> !important;
                }
                .elementor-element-<?php echo esc_attr($id); ?>,
                .elementor-element-<?php echo esc_attr($id); ?>.is-edge-to-edge,
                .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.is-edge-to-edge,
                #dakhl-itl-<?php echo esc_attr($id); ?>.is-edge-to-edge {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                    width: 100% !important;
                    max-width: 100% !important;
                }
            }

            <?php if ($enable_mobile_scroll) : ?>
            /* Mobile Horizontal Scroll & Edge Bleed */
            @media (max-width: 768px) {
                <?php if ($edge_to_edge) : ?>
                .elementor-element-<?php echo esc_attr($id); ?>,
                .elementor-element-<?php echo esc_attr($id); ?>.is-edge-to-edge,
                .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.is-edge-to-edge,
                #dakhl-itl-<?php echo esc_attr($id); ?>.is-edge-to-edge {
                    margin-left: -<?php echo $bleed_size; ?>px !important;
                    margin-right: -<?php echo $bleed_size; ?>px !important;
                    width: calc(100% + <?php echo ($bleed_size * 2); ?>px) !important;
                    max-width: unset !important;
                }
                <?php endif; ?>

                .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.has-mobile-scroll,
                #dakhl-itl-<?php echo esc_attr($id); ?>.has-mobile-scroll {
                    display: flex !important;
                    flex-direction: row !important;
                    flex-wrap: nowrap !important;
                    overflow-x: auto !important;
                    overflow-y: hidden !important;
                    justify-content: flex-start !important;
                    align-items: flex-start !important;
                    box-sizing: border-box !important;
                    direction: rtl !important;
                    -webkit-overflow-scrolling: touch !important;
                    scrollbar-width: none !important;
                    -ms-overflow-style: none !important;
                    overscroll-behavior-x: contain;
                    padding-top: 4px !important;
                    padding-bottom: 8px !important;
                    padding-left: <?php echo $side_padding; ?>px !important;
                    padding-right: <?php echo $side_padding; ?>px !important;
                    gap: <?php echo $mobile_gap; ?>px !important;
                }

                .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.has-mobile-scroll::-webkit-scrollbar,
                #dakhl-itl-<?php echo esc_attr($id); ?>.has-mobile-scroll::-webkit-scrollbar {
                    display: none !important;
                    width: 0 !important;
                    height: 0 !important;
                }

                .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.has-mobile-scroll .dakhl-itl-item,
                #dakhl-itl-<?php echo esc_attr($id); ?>.has-mobile-scroll .dakhl-itl-item {
                    flex-shrink: 0 !important;
                    flex-grow: 0 !important;
                    box-sizing: border-box !important;
                    width: <?php echo $item_width; ?>px !important;
                    min-width: <?php echo $item_width; ?>px !important;
                    max-width: <?php echo $item_width; ?>px !important;
                    flex: 0 0 <?php echo $item_width; ?>px !important;
                }

                .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.has-mobile-scroll .dakhl-itl-img,
                #dakhl-itl-<?php echo esc_attr($id); ?>.has-mobile-scroll .dakhl-itl-img {
                    max-width: 100% !important;
                }
            }

            /* Support for Elementor Live Editor Mobile Preview mode */
            <?php if ($edge_to_edge) : ?>
            body.elementor-device-mobile .elementor-element-<?php echo esc_attr($id); ?>,
            body.elementor-device-mobile .elementor-element-<?php echo esc_attr($id); ?>.is-edge-to-edge,
            body.elementor-device-mobile .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.is-edge-to-edge,
            body.elementor-device-mobile #dakhl-itl-<?php echo esc_attr($id); ?>.is-edge-to-edge {
                margin-left: -<?php echo $bleed_size; ?>px !important;
                margin-right: -<?php echo $bleed_size; ?>px !important;
                width: calc(100% + <?php echo ($bleed_size * 2); ?>px) !important;
                max-width: unset !important;
            }
            <?php endif; ?>

            body.elementor-device-mobile .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.has-mobile-scroll,
            body.elementor-device-mobile #dakhl-itl-<?php echo esc_attr($id); ?>.has-mobile-scroll {
                display: flex !important;
                flex-direction: row !important;
                flex-wrap: nowrap !important;
                overflow-x: auto !important;
                overflow-y: hidden !important;
                justify-content: flex-start !important;
                align-items: flex-start !important;
                box-sizing: border-box !important;
                direction: rtl !important;
                -webkit-overflow-scrolling: touch !important;
                scrollbar-width: none !important;
                -ms-overflow-style: none !important;
                overscroll-behavior-x: contain;
                padding-top: 4px !important;
                padding-bottom: 8px !important;
                padding-left: <?php echo $side_padding; ?>px !important;
                padding-right: <?php echo $side_padding; ?>px !important;
                gap: <?php echo $mobile_gap; ?>px !important;
            }

            body.elementor-device-mobile .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.has-mobile-scroll::-webkit-scrollbar,
            body.elementor-device-mobile #dakhl-itl-<?php echo esc_attr($id); ?>.has-mobile-scroll::-webkit-scrollbar {
                display: none !important;
                width: 0 !important;
                height: 0 !important;
            }

            body.elementor-device-mobile .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.has-mobile-scroll .dakhl-itl-item,
            body.elementor-device-mobile #dakhl-itl-<?php echo esc_attr($id); ?>.has-mobile-scroll .dakhl-itl-item {
                flex-shrink: 0 !important;
                flex-grow: 0 !important;
                box-sizing: border-box !important;
                width: <?php echo $item_width; ?>px !important;
                min-width: <?php echo $item_width; ?>px !important;
                max-width: <?php echo $item_width; ?>px !important;
                flex: 0 0 <?php echo $item_width; ?>px !important;
            }

            body.elementor-device-mobile .elementor-element-<?php echo esc_attr($id); ?> .dakhl-itl-wrapper.has-mobile-scroll .dakhl-itl-img,
            body.elementor-device-mobile #dakhl-itl-<?php echo esc_attr($id); ?>.has-mobile-scroll .dakhl-itl-img {
                max-width: 100% !important;
            }
            <?php endif; ?>
        </style>

        <div id="dakhl-itl-<?php echo esc_attr($id); ?>" class="<?php echo esc_attr(implode(' ', $wrapper_classes)); ?>">
            <?php foreach ($settings['items'] as $index => $item) : 
                $link_key = 'link_' . $index;
                $has_link = !empty($item['link']['url']);
                
                if ($has_link) {
                    $this->add_link_attributes($link_key, $item['link']);
                }
                
                $tag = $has_link ? 'a' : 'div';
                $link_attrs = $has_link ? $this->get_render_attribute_string($link_key) : '';
            ?>
                <<?php echo $tag; ?> <?php echo $link_attrs; ?> class="dakhl-itl-item elementor-repeater-item-<?php echo esc_attr($item['_id']); ?>">
                    <div class="dakhl-itl-img">
                        <?php 
                        if (!empty($item['image']['id'])) {
                            echo wp_get_attachment_image($item['image']['id'], $settings['image_size']);
                        } else {
                            echo '<img src="' . esc_url($item['image']['url']) . '" alt="' . esc_attr($item['title']) . '">';
                        }
                        ?>
                    </div>
                    <?php if (!empty($item['title'])) : ?>
                        <div class="dakhl-itl-title">
                            <?php echo esc_html($item['title']); ?>
                        </div>
                    <?php endif; ?>
                </<?php echo $tag; ?>>
            <?php endforeach; ?>
        </div>

        <script>
        (function() {
            function initDrag(id) {
                var el = document.getElementById(id);
                if (!el || el.dataset.dragReady) return;
                el.dataset.dragReady = 'true';
                var isDown = false, startX, scrollLeft, moved = false;

                el.addEventListener('mousedown', function(e) {
                    if (e.button !== 0) return;
                    isDown = true;
                    moved = false;
                    startX = e.pageX - el.offsetLeft;
                    scrollLeft = el.scrollLeft;
                });

                window.addEventListener('mouseup', function() {
                    isDown = false;
                });

                el.addEventListener('mousemove', function(e) {
                    if (!isDown) return;
                    var x = e.pageX - el.offsetLeft;
                    var walk = (x - startX);
                    if (Math.abs(walk) > 4) {
                        moved = true;
                        e.preventDefault();
                    }
                    el.scrollLeft = scrollLeft - (walk * 1.3);
                });

                el.addEventListener('click', function(e) {
                    if (moved) {
                        e.preventDefault();
                        e.stopPropagation();
                    }
                }, true);
            }

            initDrag('dakhl-itl-<?php echo esc_attr($id); ?>');
            if (window.jQuery) {
                window.jQuery(window).on('elementor/frontend/init', function() {
                    if (window.elementorFrontend && window.elementorFrontend.hooks) {
                        window.elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-image-text-link.default', function($scope) {
                            initDrag('dakhl-itl-<?php echo esc_attr($id); ?>');
                        });
                    }
                });
            }
        })();
        </script>
        <?php
    }
}
