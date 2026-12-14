<?php
namespace Dakhl\Elementor\Widgets;

if (!defined('ABSPATH')) {
    exit;
}

use \Elementor\Widget_Base;
use \Elementor\Controls_Manager;

class DakhlMegaMenuWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-mega-menu';
    }

    public function get_title() {
        return __('مگامنو پیشرفته رخسار', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-nav-menu';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    protected function register_controls() {
        $this->start_controls_section(
            'content_section',
            [
                'label' => __('تنظیمات مگامنو', 'dakhl'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $menus = wp_get_nav_menus();
        $menu_options = ['' => __('— انتخاب فهرست —', 'dakhl')];
        foreach ($menus as $menu) {
            $menu_options[$menu->term_id] = $menu->name;
        }

        $this->add_control(
            'menu_id',
            [
                'label' => __('انتخاب فهرست وردپرس', 'dakhl'),
                'type' => Controls_Manager::SELECT,
                'options' => $menu_options,
                'default' => '',
                'description' => __('فهرستی که مایلید به صورت مگامنو نمایش داده شود را انتخاب کنید.', 'dakhl'),
            ]
        );

        $this->end_controls_section();

        // ------------------ STYLE TAB ------------------ //

        // 1. Main Menu Items Style
        $this->start_controls_section(
            'style_main_items_section',
            [
                'label' => __('آیتم‌های اصلی (لینک‌های هدر)', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'main_items_typography',
                'label' => __('تایپوگرافی', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list > li > a',
            ]
        );

        $this->start_controls_tabs('main_items_tabs');
        
        $this->start_controls_tab('main_items_normal_tab', ['label' => __('عادی', 'dakhl')]);
        $this->add_control(
            'main_items_color',
            [
                'label' => __('رنگ متن', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list > li > a' => 'color: {{VALUE}};',
                ],
            ]
        );
        $this->end_controls_tab();

        $this->start_controls_tab('main_items_hover_tab', ['label' => __('هاور / فعال', 'dakhl')]);
        $this->add_control(
            'main_items_hover_color',
            [
                'label' => __('رنگ متن', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list > li > a:hover' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list > li.current-menu-item > a' => 'color: {{VALUE}};',
                ],
            ]
        );
        $this->add_control(
            'main_items_hover_bg',
            [
                'label' => __('رنگ پس‌زمینه هاور', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list > li > a:hover' => 'background-color: {{VALUE}};',
                ],
            ]
        );
        $this->end_controls_tab();

        $this->end_controls_tabs();
        $this->end_controls_section();

        // 2. Mega Menu Box Style
        $this->start_controls_section(
            'style_mega_box_section',
            [
                'label' => __('باکس اصلی مگامنو', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Background::get_type(),
            [
                'name' => 'mega_box_background',
                'label' => __('پس‌زمینه', 'dakhl'),
                'types' => [ 'classic', 'gradient' ],
                'selector' => '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list > li.has-mega-menu > .sub-menu.dakhl-mega-menu-container',
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'mega_box_shadow',
                'label' => __('سایه باکس', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list > li.has-mega-menu > .sub-menu.dakhl-mega-menu-container',
            ]
        );

        $this->add_control(
            'mega_box_border_radius',
            [
                'label' => __('انحنای گوشه‌ها (Border Radius)', 'dakhl'),
                'type' => Controls_Manager::DIMENSIONS,
                'size_units' => [ 'px', '%', 'em' ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list > li.has-mega-menu > .sub-menu.dakhl-mega-menu-container' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_control(
            'mega_box_width',
            [
                'label' => __('عرض باکس مگامنو', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => [ 'px', 'vw', '%' ],
                'range' => [
                    'px' => [ 'min' => 400, 'max' => 1400 ],
                    'vw' => [ 'min' => 20, 'max' => 100 ],
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list > li.has-mega-menu > .sub-menu.dakhl-mega-menu-container' => 'width: {{SIZE}}{{UNIT}} !important; max-width: none !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // 3. Mega Menu Columns (Sub items) Style
        $this->start_controls_section(
            'style_mega_items_section',
            [
                'label' => __('آیتم‌های داخلی مگامنو', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'mega_column_title_heading',
            [
                'label' => __('عناوین ستون‌ها', 'dakhl'),
                'type' => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'mega_column_title_typography',
                'label' => __('تایپوگرافی عناوین', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list .mega-menu-column-title',
            ]
        );

        $this->add_control(
            'mega_column_title_color',
            [
                'label' => __('رنگ عناوین', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list .mega-menu-column-title' => 'color: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'mega_sub_items_heading',
            [
                'label' => __('زیر‌منوها (لینک‌ها)', 'dakhl'),
                'type' => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_group_control(
            \Elementor\Group_Control_Typography::get_type(),
            [
                'name' => 'mega_sub_items_typography',
                'label' => __('تایپوگرافی لینک‌ها', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list .dakhl-mega-menu-column .sub-menu > li > a',
            ]
        );

        $this->start_controls_tabs('mega_sub_items_tabs');

        $this->start_controls_tab('mega_sub_items_normal_tab', ['label' => __('عادی', 'dakhl')]);
        $this->add_control(
            'mega_sub_items_color',
            [
                'label' => __('رنگ لینک', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list .dakhl-mega-menu-column .sub-menu > li > a' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list .dakhl-mega-menu-column .sub-menu > li > a:before' => 'background: {{VALUE}};', // Bullet color
                ],
            ]
        );
        $this->end_controls_tab();

        $this->start_controls_tab('mega_sub_items_hover_tab', ['label' => __('هاور', 'dakhl')]);
        $this->add_control(
            'mega_sub_items_hover_color',
            [
                'label' => __('رنگ لینک (هاور)', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list .dakhl-mega-menu-column .sub-menu > li > a:hover' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .dakhl-main-nav .dakhl-main-menu-list .dakhl-mega-menu-column .sub-menu > li > a:hover:before' => 'background: {{VALUE}};',
                ],
            ]
        );
        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        
        if (empty($settings['menu_id'])) {
            echo '<div class="dakhl-alert dakhl-alert-warning">' . __('لطفاً یک فهرست انتخاب کنید.', 'dakhl') . '</div>';
            return;
        }

        echo '<nav class="dakhl-main-nav">';
        wp_nav_menu([
            'menu'            => $settings['menu_id'],
            'container'       => false,
            'menu_class'      => 'dakhl-main-menu-list',
            'walker'          => new \Dakhl\Core\MenuWalker(),
            'fallback_cb'     => false,
        ]);
        echo '</nav>';
    }
}
