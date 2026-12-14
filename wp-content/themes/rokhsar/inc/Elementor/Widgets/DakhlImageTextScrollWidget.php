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

class DakhlImageTextScrollWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-image-text-scroll';
    }

    public function get_title() {
        return __('لیست تصویر افقی موبایل', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-h-align-right';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    protected function register_controls() {

        // ==================== CONTENT: ITEMS ==================== //
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('آیتم‌ها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'image',
            [
                'label'   => __('تصویر یا آیکون', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'title',
            [
                'label'       => __('متن عنوان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('عنوان دسته‌بندی', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'       => __('لینک مقصد', 'dakhl'),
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
            'items',
            [
                'label'       => __('لیست دایره‌ها / آیتم‌ها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    [
                        'title' => __('عطر و ادکلن', 'dakhl'),
                        'image' => ['url' => Utils::get_placeholder_image_src()],
                    ],
                    [
                        'title' => __('مکمل غذایی و ورزشی', 'dakhl'),
                        'image' => ['url' => Utils::get_placeholder_image_src()],
                    ],
                    [
                        'title' => __('مراقبت پوست', 'dakhl'),
                        'image' => ['url' => Utils::get_placeholder_image_src()],
                    ],
                    [
                        'title' => __('آرایش و گریم', 'dakhl'),
                        'image' => ['url' => Utils::get_placeholder_image_src()],
                    ],
                    [
                        'title' => __('مراقبت مو', 'dakhl'),
                        'image' => ['url' => Utils::get_placeholder_image_src()],
                    ],
                    [
                        'title' => __('بهداشت فردی', 'dakhl'),
                        'image' => ['url' => Utils::get_placeholder_image_src()],
                    ],
                ],
                'title_field' => '{{{ title }}}',
            ]
        );

        $this->add_group_control(
            Group_Control_Image_Size::get_type(),
            [
                'name'    => 'image',
                'default' => 'full',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: SCROLL LAYOUT ==================== //
        $this->start_controls_section(
            'section_scroll_layout',
            [
                'label' => __('تنظیمات اسکرول افقی', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'edge_to_edge',
            [
                'label'        => __('چسبیدن تمام‌عرض به لبه‌های گوشی', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('حذف فاصله‌های خالی چپ و راست برای نفوذ کامل به لبه‌ها در موبایل.', 'dakhl'),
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
                    '@media (max-width: 768px) { {{WRAPPER}} .dakhl-its-container' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'item_width',
            [
                'label'      => __('عرض هر آیتم (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 50,
                        'max' => 200,
                    ],
                ],
                'default'    => [
                    'size' => 88,
                ],
                'mobile_default' => [
                    'size' => 80,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-its-item' => 'width: {{SIZE}}{{UNIT}} !important; min-width: {{SIZE}}{{UNIT}} !important; max-width: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'gap',
            [
                'label'      => __('فاصله بین آیتم‌ها (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 4,
                        'max' => 60,
                    ],
                ],
                'default'    => [
                    'size' => 16,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-its-container' => 'gap: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: IMAGE / CIRCLE ==================== //
        $this->start_controls_section(
            'style_section_image',
            [
                'label' => __('استایل تصویر / دایره', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'image_size_dim',
            [
                'label'      => __('اندازه تصویر (قطر دایره)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 30,
                        'max' => 200,
                    ],
                ],
                'default'    => [
                    'size' => 68,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-its-img' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'image_border_radius',
            [
                'label'      => __('گردی گوشه‌ها (Border Radius)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => ['min' => 0, 'max' => 100],
                    '%'  => ['min' => 0, 'max' => 50],
                ],
                'default'    => [
                    'size' => 50,
                    'unit' => '%',
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-its-img, {{WRAPPER}} .dakhl-its-img img' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'image_border',
                'label'    => __('حاشیه دور تصویر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-its-img',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'image_box_shadow',
                'label'    => __('سایه تصویر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-its-img',
            ]
        );

        $this->add_control(
            'image_background',
            [
                'label'     => __('رنگ پس‌زمینه تصویر', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'transparent',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-its-img' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'image_spacing',
            [
                'label'      => __('فاصله تصویر تا متن (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default'    => [
                    'size' => 8,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-its-img' => 'margin-bottom: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: TITLE ==================== //
        $this->start_controls_section(
            'style_section_title',
            [
                'label' => __('استایل متن عنوان', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ متن', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1e293b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-its-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'title_color_hover',
            [
                'label'     => __('رنگ متن در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-its-item:hover .dakhl-its-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی متن', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-its-title',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $items = !empty($settings['items']) ? $settings['items'] : [];
        if (empty($items)) {
            return;
        }

        $id = 'dakhl-its-' . $this->get_id();
        ?>

        <style>
            .dakhl-its-wrap {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 10px 0;
            }

            .dakhl-its-container {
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
                padding: 6px 16px 12px 16px !important;
                margin: 0 auto;
                width: 100%;
            }

            .dakhl-its-container::-webkit-scrollbar {
                display: none !important;
                width: 0 !important;
                height: 0 !important;
            }

            .dakhl-its-item {
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: flex-start !important;
                text-decoration: none !important;
                cursor: pointer;
                box-sizing: border-box !important;
                flex: 0 0 auto !important;
                flex-shrink: 0 !important;
                text-align: center !important;
                transition: transform 0.25s ease;
            }

            .dakhl-its-item:hover {
                transform: translateY(-3px);
            }

            .dakhl-its-img {
                display: flex;
                align-items: center;
                justify-content: center;
                overflow: hidden;
                box-sizing: border-box;
                margin: 0 auto;
                transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            }

            .dakhl-its-item:hover .dakhl-its-img {
                transform: scale(1.06);
            }

            .dakhl-its-img img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
            }

            .dakhl-its-title {
                font-size: 12px;
                font-weight: 700;
                color: #1e293b;
                line-height: 1.4;
                margin: 0;
                text-align: center;
                word-wrap: break-word;
                max-width: 100%;
                transition: color 0.2s ease;
            }
        </style>

        <div class="dakhl-its-wrap" id="<?php echo esc_attr($id); ?>">
            <div class="dakhl-its-container">
                <?php foreach ($items as $index => $item): 
                    $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '';
                    $title = !empty($item['title']) ? $item['title'] : '';
                    $is_external = !empty($item['link']['is_external']) ? ' target="_blank"' : '';
                    $nofollow = !empty($item['link']['nofollow']) ? ' rel="nofollow"' : '';
                ?>
                    <?php if (!empty($link_url) && $link_url !== '#'): ?>
                        <a href="<?php echo esc_url($link_url); ?>" class="dakhl-its-item"<?php echo $is_external . $nofollow; ?>>
                            <div class="dakhl-its-img">
                                <?php 
                                if (!empty($item['image']['id'])) {
                                    echo wp_get_attachment_image($item['image']['id'], $settings['image_size']);
                                } else {
                                    $img_src = !empty($item['image']['url']) ? $item['image']['url'] : Utils::get_placeholder_image_src();
                                    echo '<img src="' . esc_url($img_src) . '" alt="' . esc_attr($title) . '" loading="lazy">';
                                }
                                ?>
                            </div>
                            <?php if (!empty($title)): ?>
                                <span class="dakhl-its-title"><?php echo esc_html($title); ?></span>
                            <?php endif; ?>
                        </a>
                    <?php else: ?>
                        <div class="dakhl-its-item">
                            <div class="dakhl-its-img">
                                <?php 
                                if (!empty($item['image']['id'])) {
                                    echo wp_get_attachment_image($item['image']['id'], $settings['image_size']);
                                } else {
                                    $img_src = !empty($item['image']['url']) ? $item['image']['url'] : Utils::get_placeholder_image_src();
                                    echo '<img src="' . esc_url($img_src) . '" alt="' . esc_attr($title) . '" loading="lazy">';
                                }
                                ?>
                            </div>
                            <?php if (!empty($title)): ?>
                                <span class="dakhl-its-title"><?php echo esc_html($title); ?></span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }
}
