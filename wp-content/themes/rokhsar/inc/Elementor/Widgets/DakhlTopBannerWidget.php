<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Utils;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlTopBannerWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-top-banner';
    }

    public function get_title() {
        return __('نوار اعلان و گیف متحرک بالای هدر رخسار', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-announcement';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    protected function register_controls() {

        // ==================== CONTENT SECTION ==================== //
        $this->start_controls_section(
            'section_content',
            [
                'label' => __('محتوای بنر و اعلان', 'dakhl'),
                'tab' => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'banner_mode',
            [
                'label' => __('نوع بنر', 'dakhl'),
                'type' => Controls_Manager::SELECT,
                'default' => 'gif',
                'options' => [
                    'gif' => __('بنر تصویری یا گیف باریک (GIF / Image)', 'dakhl'),
                    'text' => __('متن و اعلان متحرک (Animated Text)', 'dakhl'),
                ],
            ]
        );

        // --- GIF MODE CONTROLS ---
        $this->add_control(
            'desktop_image',
            [
                'label' => __('تصویر یا گیف دسکتاپ', 'dakhl'),
                'type' => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
                'condition' => [
                    'banner_mode' => 'gif',
                ],
            ]
        );

        $this->add_control(
            'mobile_image',
            [
                'label' => __('تصویر یا گیف موبایل (اختیاری)', 'dakhl'),
                'type' => Controls_Manager::MEDIA,
                'default' => [
                    'url' => '',
                ],
                'description' => __('در صورت خالی بودن از تصویر دسکتاپ استفاده می‌شود.', 'dakhl'),
                'condition' => [
                    'banner_mode' => 'gif',
                ],
            ]
        );

        $this->add_responsive_control(
            'banner_height',
            [
                'label' => __('ارتفاع بنر (پیکسل)', 'dakhl'),
                'type' => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range' => [
                    'px' => [
                        'min' => 20,
                        'max' => 200,
                        'step' => 1,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 55,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-topbar-type-gif' => 'height: {{SIZE}}{{UNIT}};',
                    '{{WRAPPER}} .dakhl-topbar-type-text' => 'min-height: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        // --- TEXT MODE CONTROLS ---
        $this->add_control(
            'announcement_text',
            [
                'label' => __('متن اصلی اعلان', 'dakhl'),
                'type' => Controls_Manager::TEXTAREA,
                'rows' => 2,
                'default' => __('تخفیف ۴۵۰ هزار تومانی | تا ۹۹٪ تخفیف + ارسال رایگان', 'dakhl'),
                'condition' => [
                    'banner_mode' => 'text',
                ],
            ]
        );

        $this->add_control(
            'badge_text',
            [
                'label' => __('برچسب / بج کناری', 'dakhl'),
                'type' => Controls_Manager::TEXT,
                'default' => __('🔥 پیشنهاد شگفت‌انگیز', 'dakhl'),
                'condition' => [
                    'banner_mode' => 'text',
                ],
            ]
        );

        $this->add_control(
            'button_text',
            [
                'label' => __('متن دکمه اقدام (اختیاری)', 'dakhl'),
                'type' => Controls_Manager::TEXT,
                'default' => __('مشاهده تخفیف‌ها >', 'dakhl'),
                'condition' => [
                    'banner_mode' => 'text',
                ],
            ]
        );

        $this->add_control(
            'animation_style',
            [
                'label' => __('افکت انیمیشن متن', 'dakhl'),
                'type' => Controls_Manager::SELECT,
                'default' => 'shimmer',
                'options' => [
                    'shimmer' => __('✨ درخشش متالیک عبوری (Shimmer)', 'dakhl'),
                    'marquee' => __('📢 متن روان رونده و بی‌پایان (Marquee)', 'dakhl'),
                    'pulse' => __('💡 نئونی و پالس نورانی (Pulse Glow)', 'dakhl'),
                    'slide' => __('🌊 اسلاید و محوشدگی نرم (Soft Slide)', 'dakhl'),
                    'bounce' => __('💓 ضربان تپنده جذاب (Heartbeat)', 'dakhl'),
                    'static' => __('⏹️ ساده و ثابت (Static)', 'dakhl'),
                ],
                'condition' => [
                    'banner_mode' => 'text',
                ],
            ]
        );

        // --- GENERAL CONTROLS ---
        $this->add_control(
            'link',
            [
                'label' => __('لینک مقصد', 'dakhl'),
                'type' => Controls_Manager::URL,
                'placeholder' => __('https://yoursite.com/deals/', 'dakhl'),
                'show_external' => true,
                'default' => [
                    'url' => '#',
                    'is_external' => false,
                    'nofollow' => false,
                ],
            ]
        );

        $this->add_control(
            'dismissible',
            [
                'label' => __('دکمه بستن (✕)', 'dakhl'),
                'type' => Controls_Manager::SWITCHER,
                'label_on' => __('بله', 'dakhl'),
                'label_off' => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default' => 'yes',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE SECTION: COLORS ==================== //
        $this->start_controls_section(
            'section_style_colors',
            [
                'label' => __('رنگ‌بندی و پس‌زمینه', 'dakhl'),
                'tab' => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'bg_color',
            [
                'label' => __('رنگ پس‌زمینه نوار', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => '#ef394e',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-top-announcement-bar' => 'background: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'text_color',
            [
                'label' => __('رنگ متن', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-top-announcement-bar' => 'color: {{VALUE}};',
                    '{{WRAPPER}} .dakhl-topbar-text-link' => 'color: {{VALUE}};',
                ],
                'condition' => [
                    'banner_mode' => 'text',
                ],
            ]
        );

        $this->add_control(
            'badge_bg_color',
            [
                'label' => __('پس‌زمینه برچسب / بج', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => 'rgba(255, 255, 255, 0.2)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-topbar-badge' => 'background: {{VALUE}};',
                ],
                'condition' => [
                    'banner_mode' => 'text',
                ],
            ]
        );

        $this->add_control(
            'badge_text_color',
            [
                'label' => __('رنگ متن بج', 'dakhl'),
                'type' => Controls_Manager::COLOR,
                'default' => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-topbar-badge' => 'color: {{VALUE}};',
                ],
                'condition' => [
                    'banner_mode' => 'text',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name' => 'text_typography',
                'label' => __('تایپوگرافی متن', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-topbar-static-wrap, {{WRAPPER}} .dakhl-topbar-marquee-content',
                'condition' => [
                    'banner_mode' => 'text',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name' => 'bar_border',
                'selector' => '{{WRAPPER}} .dakhl-top-announcement-bar',
            ]
        );

        $this->add_responsive_control(
            'bar_border_radius',
            [
                'label' => __('گوشه‌های مدور (Border Radius)', 'dakhl'),
                'type' => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-top-announcement-bar' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name' => 'bar_box_shadow',
                'selector' => '{{WRAPPER}} .dakhl-top-announcement-bar',
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        $mode        = $settings['banner_mode'];
        $url         = !empty($settings['link']['url']) ? $settings['link']['url'] : '';
        $target      = !empty($settings['link']['is_external']) ? '_blank' : '_self';
        $nofollow    = !empty($settings['link']['nofollow']) ? 'nofollow' : '';
        $dismissible = ($settings['dismissible'] === 'yes') ? '1' : '0';

        $text        = !empty($settings['announcement_text']) ? $settings['announcement_text'] : '';
        $badge       = !empty($settings['badge_text']) ? $settings['badge_text'] : '';
        $btn_text    = !empty($settings['button_text']) ? $settings['button_text'] : '';
        $anim        = !empty($settings['animation_style']) ? $settings['animation_style'] : 'shimmer';

        $img_desktop = !empty($settings['desktop_image']['url']) ? $settings['desktop_image']['url'] : '';
        $img_mobile  = !empty($settings['mobile_image']['url']) ? $settings['mobile_image']['url'] : $img_desktop;
        ?>

        <div class="dakhl-top-announcement-bar dakhl-topbar-type-<?php echo esc_attr($mode); ?>" data-dismissible="<?php echo esc_attr($dismissible); ?>">
            
            <?php if ($mode === 'gif' && !empty($img_desktop)) : ?>
                <!-- GIF / Image Banner -->
                <?php if (!empty($url) && $url !== '#') : ?>
                    <a href="<?php echo esc_url($url); ?>" target="<?php echo esc_attr($target); ?>" rel="<?php echo esc_attr($nofollow); ?>" class="dakhl-topbar-img-link">
                <?php else : ?>
                    <div class="dakhl-topbar-img-link">
                <?php endif; ?>

                    <picture class="dakhl-topbar-picture">
                        <?php if (!empty($img_mobile)) : ?>
                            <source media="(max-width: 768px)" srcset="<?php echo esc_url($img_mobile); ?>">
                        <?php endif; ?>
                        <img src="<?php echo esc_url($img_desktop); ?>" alt="<?php echo esc_attr($text); ?>" class="dakhl-topbar-img" loading="eager" fetchpriority="high" decoding="async">
                    </picture>

                <?php if (!empty($url) && $url !== '#') : ?>
                    </a>
                <?php else : ?>
                    </div>
                <?php endif; ?>

            <?php else : ?>
                <!-- Animated Text Promo -->
                <div class="dakhl-topbar-text-container">
                    <?php if (!empty($url) && $url !== '#') : ?>
                        <a href="<?php echo esc_url($url); ?>" target="<?php echo esc_attr($target); ?>" rel="<?php echo esc_attr($nofollow); ?>" class="dakhl-topbar-text-link">
                    <?php else : ?>
                        <div class="dakhl-topbar-text-link">
                    <?php endif; ?>

                        <?php if ($anim === 'marquee') : ?>
                            <div class="dakhl-topbar-marquee-track">
                                <div class="dakhl-topbar-marquee-content">
                                    <?php if (!empty($badge)) : ?>
                                        <span class="dakhl-topbar-badge"><?php echo esc_html($badge); ?></span>
                                    <?php endif; ?>
                                    <span class="dakhl-topbar-msg"><?php echo esc_html($text); ?></span>
                                    <?php if (!empty($btn_text)) : ?>
                                        <span class="dakhl-topbar-btn"><?php echo esc_html($btn_text); ?></span>
                                    <?php endif; ?>
                                </div>
                                <div class="dakhl-topbar-marquee-content" aria-hidden="true">
                                    <?php if (!empty($badge)) : ?>
                                        <span class="dakhl-topbar-badge"><?php echo esc_html($badge); ?></span>
                                    <?php endif; ?>
                                    <span class="dakhl-topbar-msg"><?php echo esc_html($text); ?></span>
                                    <?php if (!empty($btn_text)) : ?>
                                        <span class="dakhl-topbar-btn"><?php echo esc_html($btn_text); ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php else : ?>
                            <div class="dakhl-topbar-static-wrap dakhl-topbar-anim-<?php echo esc_attr($anim); ?>">
                                <?php if (!empty($badge)) : ?>
                                    <span class="dakhl-topbar-badge"><?php echo esc_html($badge); ?></span>
                                <?php endif; ?>
                                <span class="dakhl-topbar-msg"><?php echo esc_html($text); ?></span>
                                <?php if (!empty($btn_text)) : ?>
                                    <span class="dakhl-topbar-btn"><?php echo esc_html($btn_text); ?></span>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>

                    <?php if (!empty($url) && $url !== '#') : ?>
                        </a>
                    <?php else : ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($dismissible === '1') : ?>
                <button type="button" class="dakhl-topbar-close-btn" aria-label="<?php esc_attr_e('بستن اعلان', 'dakhl'); ?>">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="6" x2="6" y2="18"></line>
                        <line x1="6" y1="6" x2="18" y2="18"></line>
                    </svg>
                </button>
            <?php endif; ?>

        </div>
        <?php
    }
}
