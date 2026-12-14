<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Repeater;
use Elementor\Utils;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlVideoSliderWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-video-slider';
    }

    public function get_title() {
        return __('جعبه ویدیو', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-video-camera';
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

    /**
     * Convert digits to Persian
     */
    public static function to_persian_num($string) {
        $persian = ['۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹'];
        $english = ['0', '1', '2', '3', '4', '5', '6', '7', '8', '9'];
        return str_replace($english, $persian, (string)$string);
    }

    protected function register_controls() {

        // ==================== CONTENT: HEADER ==================== //
        $this->start_controls_section(
            'section_header',
            [
                'label' => __('سربرگ و تیتر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'header_title',
            [
                'label'       => __('عنوان بخش (سمت راست)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('جعبه جادویی', 'dakhl'),
                'placeholder' => __('مثلاً: جعبه جادویی', 'dakhl'),
                'label_block' => true,
            ]
        );

        $this->add_control(
            'header_subtitle',
            [
                'label'       => __('توضیحات سربرگ (سمت چپ)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('جدیدترین ویدیوها از محصولات و ترفندهای زیبایی', 'dakhl'),
                'label_block' => true,
            ]
        );

        $this->add_control(
            'show_sparkle',
            [
                'label'        => __('نمایش آیکون کنار عنوان', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'sparkle_icon_name',
            [
                'label'       => __('نام آیکون تیتر (کتابخانه آیکون‌ها)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'مثلاً: star یا magic-star یا sparkle',
                'description' => __('نام آیکون را از «تنظیمات رخسار > کتابخانه آیکون‌ها» کپی کرده و قرار دهید.', 'dakhl'),
                'condition'   => [
                    'show_sparkle' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: VIDEOS REPEATER ==================== //
        $this->start_controls_section(
            'section_videos',
            [
                'label' => __('لیست ویدیوها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'video_title',
            [
                'label'       => __('عنوان ویدیو (نمایش در مودال)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('ترفند رژگونه زدن و ماندگاری بالا', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'badge_text',
            [
                'label'       => __('برچسب روی کارت (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('ترفند رژگونه زدن', 'dakhl'),
                'description' => __('متنی که در پایین پوستر ویدیو در کاروسل دیده می‌شود.', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'video_desc',
            [
                'label'       => __('توضیحات ویدیو', 'dakhl'),
                'type'        => Controls_Manager::TEXTAREA,
                'default'     => __('در این ویدیو با نحوه استفاده صحیح از رژگونه مایع و افزایش ماندگاری آن در طول روز آشنا می‌شوید.', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'poster_image',
            [
                'label'   => __('تصویر کاور / پوستر عمودی (Story)', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'video_file',
            [
                'label'       => __('فایل ویدیو (از رسانه‌های وردپرس)', 'dakhl'),
                'type'        => Controls_Manager::MEDIA,
                'media_type'  => 'video',
                'description' => __('فایل ویدیوی خود را مستقیماً از کتابخانه پرونده‌های چندرسانه‌ای وردپرس انتخاب یا آپلود کنید.', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'video_url_custom',
            [
                'label'       => __('یا لینک مستقیم ویدیو (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'https://example.com/video.mp4',
                'description' => __('در صورت تمایل به بارگذاری از لینک خارجی یا هاست دانلود.', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'heading_product',
            [
                'label'     => __('محصول متصل به این ویدیو (پایین مودال)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $repeater->add_control(
            'linked_product_id',
            [
                'label'       => __('شناسه (ID) محصول ووکامرس', 'dakhl'),
                'type'        => Controls_Manager::NUMBER,
                'placeholder' => 'مثلاً: 125',
                'description' => __('شناسه محصول را وارد کنید تا اطلاعات (عکس، عنوان، قیمت و لینک) خودکار پر شود.', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'custom_prod_title',
            [
                'label'       => __('عنوان محصول دلخواه (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('در صورت خالی بودن از ووکامرس خوانده می‌شود', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'custom_prod_price',
            [
                'label'       => __('قیمت محصول دلخواه (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('مثلاً: ۲۳,۲۲۳ تومان', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'custom_prod_link',
            [
                'label'       => __('لینک محصول دلخواه (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'https://example.com/product/...',
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'custom_prod_img',
            [
                'label'   => __('عکس محصول دلخواه (اختیاری)', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
            ]
        );

        $this->add_control(
            'videos_list',
            [
                'label'       => __('ویدیوها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    [
                        'video_title' => __('ترفند رژگونه زدن و زاویه‌سازی صورت', 'dakhl'),
                        'badge_text'  => __('ترفند رژگونه زدن', 'dakhl'),
                        'video_desc'  => __('آموزش کاربردی رژگونه زدن برای انواع فرم صورت به زبان ساده.', 'dakhl'),
                    ],
                    [
                        'video_title' => __('معرفی پیشگامان ستاره‌شناسی نوین', 'dakhl'),
                        'badge_text'  => __('آلنوش طریان', 'dakhl'),
                        'video_desc'  => __('بررسی ویژه سرگذشت و دستاوردهای علمی.', 'dakhl'),
                    ],
                    [
                        'video_title' => __('راهنمای انتخاب ضد آفتاب مناسب پوست چرب', 'dakhl'),
                        'badge_text'  => __('مسیر تابستون اینجاست!', 'dakhl'),
                        'video_desc'  => __('بهترین کرم‌های ضد آفتاب با بافت سبک و فاقد چربی.', 'dakhl'),
                    ],
                ],
                'title_field' => '{{{ badge_text || video_title }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: TIKTOK / REELS FEATURES ==================== //
        $this->start_controls_section(
            'section_reels_features',
            [
                'label' => __('امکانات مدرن ریلز و تیک‌تاک', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'enable_hover_preview',
            [
                'label'        => __('پیش‌نمایش خودکار ویدیو در هاور', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'description'  => __('پخش خودکار و بی‌صدا ویدیوی همان کارت با نگه داشتن ماوس روی آن (مشابه تیک‌تاک)', 'dakhl'),
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'enable_story_ring',
            [
                'label'        => __('حلقه استوری گرادینتی دور کارت‌ها', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'description'  => __('حاشیه نوری گرادینت شبیه استوری اینستاگرام و تیک‌تاک با درخشش ملایم در هاور', 'dakhl'),
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'enable_live_badge',
            [
                'label'        => __('نشان زنده (REEL) بالای کارت', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'badge_style',
            [
                'label'   => __('استایل برچسب پایین کارت', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'glass',
                'options' => [
                    'glass' => __('گلس‌مورفیک شیشه‌ای مدرن (پیشنهادی)', 'dakhl'),
                    'solid' => __('سفید کلاسیک', 'dakhl'),
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: CAROUSEL SETTINGS ==================== //
        $this->start_controls_section(
            'section_carousel_settings',
            [
                'label' => __('تنظیمات کاروسل', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_navigation',
            [
                'label'        => __('نمایش دکمه‌های ناوبری (فلش‌ها)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_responsive_control(
            'slides_to_show',
            [
                'label'   => __('تعداد اسلاید در صفحه', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min'  => 1,
                        'max'  => 8,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'size' => 4.8,
                ],
                'tablet_default' => [
                    'size' => 3.2,
                ],
                'mobile_default' => [
                    'size' => 1.6,
                ],
            ]
        );

        $this->add_responsive_control(
            'card_height',
            [
                'label'      => __('ارتفاع کارت‌های ویدیو (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 200,
                        'max' => 500,
                    ],
                ],
                'default'    => [
                    'size' => 320,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-vs-card' => 'height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'space_between',
            [
                'label'   => __('فاصله بین کارت‌ها (px)', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min' => 0,
                        'max' => 40,
                    ],
                ],
                'default' => [
                    'size' => 16,
                ],
            ]
        );

        $this->add_control(
            'autoplay',
            [
                'label'        => __('پخش خودکار اسلایدر', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->add_control(
            'autoplay_speed',
            [
                'label'     => __('سرعت اسلاید خودکار (میلی‌ثانیه)', 'dakhl'),
                'type'      => Controls_Manager::NUMBER,
                'default'   => 4000,
                'condition' => [
                    'autoplay' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'nav_icon_name',
            [
                'label'       => __('نام آیکون ناوبری (کتابخانه آیکون‌ها)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'مثلاً: arrow-left-2 یا arrow-left',
                'description' => __('نام آیکون را از «تنظیمات رخسار > کتابخانه آیکون‌ها» کپی کنید.', 'dakhl'),
                'condition'   => [
                    'show_navigation' => 'yes',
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
                    '{{WRAPPER}} .dakhl-video-slider-box.is-edge-to-edge, {{WRAPPER}} .is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important; max-width: unset !important;',
                ],
                'condition'  => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: CONTAINER BOX ==================== //
        $this->start_controls_section(
            'style_box_section',
            [
                'label' => __('استایل باکس کلی (بک‌گراند و حاشیه)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'box_style_preset',
            [
                'label'   => __('طرح مدرن باکس کلی', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'luxe_white',
                'options' => [
                    'luxe_white'   => __('سفید مدرن و لوکس استودیویی (پیشنهادی)', 'dakhl'),
                    'glass_mesh'   => __('شیشه‌ای با هاله نوری (Glassmorphism)', 'dakhl'),
                    'dark_neon'    => __('تیره نئونی تیک‌تاک (Dark Luxe)', 'dakhl'),
                    'soft_pink'    => __('صورتی ملایم (کلاسیک)', 'dakhl'),
                    'custom'       => __('سفارشی از تنظیمات زیر', 'dakhl'),
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'     => 'box_background',
                'label'    => __('پس‌زمینه باکس', 'dakhl'),
                'types'    => ['classic', 'gradient'],
                'selector' => '{{WRAPPER}} .dakhl-video-slider-box',
                'fields_options' => [
                    'background' => [
                        'default' => 'classic',
                    ],
                    'color' => [
                        'default' => '#ffffff',
                    ],
                ],
                'condition' => [
                    'box_style_preset' => 'custom',
                ],
            ]
        );

        $this->add_responsive_control(
            'box_padding',
            [
                'label'      => __('پدینگ داخلی باکس', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'default'    => [
                    'top'      => 24,
                    'right'    => 24,
                    'bottom'   => 24,
                    'left'     => 24,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-video-slider-box' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'box_border_radius',
            [
                'label'     => __('انحنای باکس (Border Radius)', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'   => [
                    'size' => 24,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-video-slider-box, {{WRAPPER}} .dakhl-video-slider-box.is-edge-to-edge' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'box_border',
                'label'    => __('حاشیه دور باکس', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-video-slider-box',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'box_shadow',
                'label'    => __('سایه باکس', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-video-slider-box',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: HEADER ==================== //
        $this->start_controls_section(
            'style_header_section',
            [
                'label' => __('استایل متون سربرگ', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان اصلی (سمت راست)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#18181b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-vs-title',
            ]
        );

        $this->add_control(
            'subtitle_color',
            [
                'label'     => __('رنگ توضیحات (سمت چپ)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#71717a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-subtitle' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'subtitle_typography',
                'label'    => __('تایپوگرافی توضیحات', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-vs-subtitle',
            ]
        );

        $this->add_control(
            'sparkle_color',
            [
                'label'     => __('رنگ آیکون تزیینی کنار عنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f472b6',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-sparkle svg, {{WRAPPER}} .dakhl-vs-sparkle svg *' => 'fill: {{VALUE}} !important; stroke: {{VALUE}} !important; color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: VIDEO CARDS ==================== //
        $this->start_controls_section(
            'style_card_section',
            [
                'label' => __('استایل کارت‌های ویدیو', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_border_radius',
            [
                'label'     => __('انحنای گوشه کارت‌ها', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 35,
                    ],
                ],
                'default'   => [
                    'size' => 20,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'story_ring_heading',
            [
                'label'     => __('رنگ‌های حلقه استوری (گرادینت دور کارت)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
                'condition' => [
                    'enable_story_ring' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'story_ring_color_1',
            [
                'label'     => __('رنگ گرادینت اول', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-card' => '--dakhl-ring-c1: {{VALUE}};',
                ],
                'condition' => [
                    'enable_story_ring' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'story_ring_color_2',
            [
                'label'     => __('رنگ گرادینت دوم', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-card' => '--dakhl-ring-c2: {{VALUE}};',
                ],
                'condition' => [
                    'enable_story_ring' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'play_btn_heading',
            [
                'label'     => __('دکمه پخش شناور (Play)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'play_btn_bg',
            [
                'label'     => __('رنگ پس‌زمینه دکمه پلی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.22)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-play-btn' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'play_btn_hover_bg',
            [
                'label'     => __('رنگ دکمه پلی در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-card:hover .dakhl-vs-play-btn, {{WRAPPER}} .dakhl-vs-card.is-playing-preview .dakhl-vs-play-btn' => 'background-color: {{VALUE}} !important; border-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'play_btn_color',
            [
                'label'     => __('رنگ مثلث و اکولایزر', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-play-btn svg, {{WRAPPER}} .dakhl-vs-play-btn svg *' => 'fill: {{VALUE}} !important; color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-eq-bar' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'badge_heading',
            [
                'label'     => __('برچسب کارت', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'badge_bg',
            [
                'label'     => __('رنگ پس‌زمینه برچسب کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.88)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'badge_text_color',
            [
                'label'     => __('رنگ متن برچسب کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#09090b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-badge' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-vs-badge-arrow' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: NAVIGATION BUTTONS ==================== //
        $this->start_controls_section(
            'style_nav_section',
            [
                'label' => __('استایل دکمه‌های ناوبری فلش', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
                'condition' => [
                    'show_navigation' => 'yes',
                ],
            ]
        );

        $this->start_controls_tabs('tabs_nav_style');

        $this->start_controls_tab('tab_nav_normal', ['label' => __('عادی', 'dakhl')]);

        $this->add_control(
            'nav_icon_color',
            [
                'label'     => __('رنگ آیکون', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#27272a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-nav svg, {{WRAPPER}} .dakhl-vs-nav svg *' => 'fill: {{VALUE}} !important; color: {{VALUE}} !important; stroke: {{VALUE}} !important; filter: none !important;',
                ],
            ]
        );

        $this->add_control(
            'nav_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-nav' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->start_controls_tab('tab_nav_hover', ['label' => __('هاور', 'dakhl')]);

        $this->add_control(
            'nav_hover_icon_color',
            [
                'label'     => __('رنگ آیکون در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-nav:hover svg, {{WRAPPER}} .dakhl-vs-nav:hover svg *' => 'fill: {{VALUE}} !important; color: {{VALUE}} !important; stroke: {{VALUE}} !important; filter: none !important;',
                ],
            ]
        );

        $this->add_control(
            'nav_hover_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-nav:hover' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_responsive_control(
            'nav_btn_size',
            [
                'label'     => __('اندازه دکمه ناوبری', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 24,
                        'max' => 60,
                    ],
                ],
                'default'   => [
                    'size' => 42,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-vs-nav' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if (empty($settings['videos_list'])) {
            return;
        }

        $id = 'dakhl-video-slider-' . $this->get_id();
        $videos = $settings['videos_list'];
        $show_nav = isset($settings['show_navigation']) && $settings['show_navigation'] === 'yes';

        // Header Sparkle Icon Resolution from custom icon library
        $sparkle_svg = '';
        if (!empty($settings['sparkle_icon_name'])) {
            $s_icon_name = sanitize_file_name($settings['sparkle_icon_name']);
            $s_icon_path = get_template_directory() . '/assets/icons/' . $s_icon_name . '.svg';
            if (file_exists($s_icon_path)) {
                $sparkle_svg = file_get_contents($s_icon_path);
            }
        }
        if (empty($sparkle_svg)) {
            $sparkle_svg = '<svg viewBox="0 0 24 24"><path d="M12 2L14.4 9.6L22 12L14.4 14.4L12 22L9.6 14.4L2 12L9.6 9.6L12 2Z"/></svg>';
        }

        // Navigation Icon SVG Resolution
        $icon_svg = '';
        if ($show_nav) {
            if (!empty($settings['nav_icon_name'])) {
                $icon_name = sanitize_file_name($settings['nav_icon_name']);
                $icon_path = get_template_directory() . '/assets/icons/' . $icon_name . '.svg';
                if (file_exists($icon_path)) {
                    $icon_svg = file_get_contents($icon_path);
                }
            }
            if (empty($icon_svg)) {
                $default_path = get_template_directory() . '/assets/icons/arrow-left.svg';
                if (file_exists($default_path)) {
                    $icon_svg = file_get_contents($default_path);
                } else {
                    $icon_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg>';
                }
            }
        }

        $space_between = isset($settings['space_between']['size']) ? intval($settings['space_between']['size']) : 16;
        $slides_desktop = !empty($settings['slides_to_show']['size']) ? floatval($settings['slides_to_show']['size']) : 4.8;
        $slides_tablet = !empty($settings['slides_to_show_tablet']['size']) ? floatval($settings['slides_to_show_tablet']['size']) : 3.2;
        $slides_mobile = !empty($settings['slides_to_show_mobile']['size']) ? floatval($settings['slides_to_show_mobile']['size']) : 1.6;

        $swiper_settings = [
            'slidesPerView' => $slides_mobile,
            'spaceBetween'  => $space_between,
            'speed'         => 500,
            'observer'      => true,
            'observeParents'=> true,
            'breakpoints'   => [
                640 => [
                    'slidesPerView' => $slides_tablet,
                    'spaceBetween'  => $space_between,
                ],
                1024 => [
                    'slidesPerView' => $slides_desktop,
                    'spaceBetween'  => $space_between,
                ],
            ],
        ];

        if ($show_nav) {
            $swiper_settings['navigation'] = [
                'nextEl' => '#' . $id . ' .dakhl-vs-next',
                'prevEl' => '#' . $id . ' .dakhl-vs-prev',
            ];
        }

        if ($settings['autoplay'] === 'yes') {
            $swiper_settings['autoplay'] = [
                'delay' => absint($settings['autoplay_speed']),
                'disableOnInteraction' => false,
                'pauseOnMouseEnter' => true,
            ];
        }

        $box_preset = !empty($settings['box_style_preset']) ? $settings['box_style_preset'] : 'luxe_white';
        $box_classes = ['dakhl-video-slider-box', 'preset-' . $box_preset];
        $bleed_size = (isset($settings['edge_margin_bleed']['size']) && $settings['edge_margin_bleed']['size'] !== '') ? intval($settings['edge_margin_bleed']['size']) : 15;
        if (isset($settings['edge_to_edge']) && $settings['edge_to_edge'] === 'yes') {
            $box_classes[] = 'is-edge-to-edge';
        }

        $enable_hover_preview = isset($settings['enable_hover_preview']) ? $settings['enable_hover_preview'] : 'yes';
        $enable_story_ring = isset($settings['enable_story_ring']) ? $settings['enable_story_ring'] : 'yes';
        $enable_live_badge = isset($settings['enable_live_badge']) ? $settings['enable_live_badge'] : 'yes';
        $badge_style = !empty($settings['badge_style']) ? $settings['badge_style'] : 'glass';
        $story_ring_c1 = !empty($settings['story_ring_color_1']) ? $settings['story_ring_color_1'] : 'var(--dakhl-primary, #0284c7)';
        $story_ring_c2 = !empty($settings['story_ring_color_2']) ? $settings['story_ring_color_2'] : 'var(--dakhl-accent, color-mix(in srgb, var(--dakhl-primary, #0284c7) 45%, #ffffff))';
        ?>

        <style>
            .dakhl-video-slider-box {
                position: relative;
                width: 100%;
                background: #ffffff;
                border-radius: 28px;
                padding: 26px 30px 22px 30px;
                box-sizing: border-box;
                direction: rtl;
                margin: 24px 0;
                border: 1px solid #eef2f6;
                box-shadow: 0 14px 38px -12px rgba(15, 23, 42, 0.06), 0 2px 6px rgba(15, 23, 42, 0.02);
                overflow: hidden;
            }

            .dakhl-video-slider-box.preset-luxe_white {
                background: #ffffff !important;
                border: 1px solid #edf2f7 !important;
                box-shadow: 0 16px 40px -12px rgba(15, 23, 42, 0.06), 0 2px 6px rgba(15, 23, 42, 0.02) !important;
            }

            .dakhl-video-slider-box.preset-glass_mesh {
                background: rgba(255, 255, 255, 0.9) !important;
                backdrop-filter: blur(20px) !important;
                -webkit-backdrop-filter: blur(20px) !important;
                border: 1px solid rgba(255, 255, 255, 0.9) !important;
                box-shadow: 0 20px 50px -15px color-mix(in srgb, var(--dakhl-primary, #0284c7) 12%, transparent) !important;
            }

            .dakhl-video-slider-box.preset-dark_neon {
                background: #090d16 !important;
                border: 1px solid rgba(255, 255, 255, 0.1) !important;
                box-shadow: 0 20px 50px -10px rgba(0, 0, 0, 0.6) !important;
            }
            .dakhl-video-slider-box.preset-dark_neon .dakhl-vs-title {
                color: #ffffff !important;
            }
            .dakhl-video-slider-box.preset-dark_neon .dakhl-vs-subtitle {
                color: #94a3b8 !important;
                background: rgba(255, 255, 255, 0.08) !important;
                border-color: rgba(255, 255, 255, 0.12) !important;
            }

            .dakhl-video-slider-box.preset-soft_pink {
                background: linear-gradient(135deg, color-mix(in srgb, var(--dakhl-primary, #0284c7) 5%, #ffffff) 0%, color-mix(in srgb, var(--dakhl-accent, #38bdf8) 8%, #ffffff) 100%) !important;
                border-color: color-mix(in srgb, var(--dakhl-primary, #0284c7) 15%, transparent) !important;
            }

            .dakhl-video-slider-box::before {
                content: '';
                position: absolute;
                top: -60px;
                right: -40px;
                width: 280px;
                height: 280px;
                background: radial-gradient(circle, color-mix(in srgb, var(--dakhl-primary, #0284c7) 7%, transparent) 0%, color-mix(in srgb, var(--dakhl-secondary, #0369a1) 3%, transparent) 50%, transparent 70%);
                border-radius: 50%;
                pointer-events: none;
                filter: blur(28px);
                z-index: 0;
            }
            .dakhl-video-slider-box::after {
                content: '';
                position: absolute;
                bottom: -60px;
                left: -40px;
                width: 280px;
                height: 280px;
                background: radial-gradient(circle, color-mix(in srgb, var(--dakhl-accent, #38bdf8) 6%, transparent) 0%, color-mix(in srgb, var(--dakhl-primary, #0284c7) 3%, transparent) 50%, transparent 70%);
                border-radius: 50%;
                pointer-events: none;
                filter: blur(28px);
                z-index: 0;
            }

            .dakhl-video-slider-box.is-edge-to-edge {
                margin-left: -<?php echo $bleed_size; ?>px !important;
                margin-right: -<?php echo $bleed_size; ?>px !important;
                width: calc(100% + <?php echo ($bleed_size * 2); ?>px) !important;
                max-width: unset !important;
            }
            .dakhl-vs-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                margin-bottom: 22px;
                position: relative;
                z-index: 1;
            }
            .dakhl-vs-title-wrap {
                display: inline-flex;
                align-items: center;
                gap: 12px;
            }
            .dakhl-vs-sparkle {
                width: 36px;
                height: 36px;
                border-radius: 12px;
                background: linear-gradient(135deg, color-mix(in srgb, var(--dakhl-primary, #0284c7) 12%, transparent) 0%, color-mix(in srgb, var(--dakhl-accent, #38bdf8) 8%, transparent) 100%);
                border: 1px solid color-mix(in srgb, var(--dakhl-primary, #0284c7) 18%, transparent);
                display: inline-flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                box-shadow: 0 4px 12px color-mix(in srgb, var(--dakhl-primary, #0284c7) 10%, transparent);
            }
            .dakhl-vs-sparkle svg {
                width: 18px;
                height: 18px;
                fill: var(--dakhl-primary, #0284c7);
                display: block;
                animation: dakhlSparkleShimmer 3s ease-in-out infinite;
            }
            @keyframes dakhlSparkleShimmer {
                0%, 100% { transform: scale(1) rotate(0deg); opacity: 0.9; }
                50% { transform: scale(1.18) rotate(12deg); opacity: 1; filter: drop-shadow(0 0 5px var(--dakhl-primary, #0284c7)); }
            }
            .dakhl-vs-title {
                font-size: 21px;
                font-weight: 850;
                color: #0f172a;
                margin: 0;
                letter-spacing: -0.5px;
                white-space: nowrap;
            }
            .dakhl-vs-subtitle {
                font-size: 13px;
                color: #64748b;
                font-weight: 600;
                margin: 0;
                text-align: left;
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                padding: 6px 16px;
                border-radius: 100px;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02);
            }

            /* Carousel Area */
            .dakhl-vs-carousel-area {
                position: relative;
                width: 100%;
                z-index: 1;
            }
            .dakhl-vs-swiper {
                width: 100%;
                overflow: hidden;
                padding: 10px 4px 14px 4px;
            }
            .dakhl-vs-swiper .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
            }

            /* Video Card (TikTok / Reels Luxe Architecture - Stationary on Hover) */
            .dakhl-vs-card {
                position: relative;
                width: 100%;
                height: 320px;
                border-radius: 20px;
                overflow: hidden;
                cursor: pointer;
                box-shadow: 0 8px 24px -4px rgba(0, 0, 0, 0.12);
                background: #090d16;
                user-select: none;
                display: block;
                transition: box-shadow 0.35s ease;
                --dakhl-ring-c1: <?php echo esc_attr($story_ring_c1); ?>;
                --dakhl-ring-c2: <?php echo esc_attr($story_ring_c2); ?>;
            }

            /* Story / Reels Gradient Live Ring (Ultra-Soft, Smooth, Adaptive to Active Demo) */
            .dakhl-vs-card.has-story-ring::before {
                content: '';
                position: absolute;
                inset: 0;
                border-radius: inherit;
                padding: 2px;
                background: linear-gradient(145deg, 
                    var(--dakhl-ring-c1, var(--dakhl-primary, #0284c7)) 0%, 
                    color-mix(in srgb, var(--dakhl-ring-c1, var(--dakhl-primary, #0284c7)) 55%, var(--dakhl-ring-c2, var(--dakhl-accent, #38bdf8))) 50%, 
                    var(--dakhl-ring-c2, var(--dakhl-accent, #38bdf8)) 100%
                );
                -webkit-mask: linear-gradient(#fff 0 0) content-box, linear-gradient(#fff 0 0);
                -webkit-mask-composite: xor;
                mask-composite: exclude;
                z-index: 5;
                opacity: 0.72;
                transition: opacity 0.35s ease, filter 0.35s ease;
                pointer-events: none;
            }
            .dakhl-vs-card:hover {
                transform: none !important;
                box-shadow: 0 12px 30px -4px rgba(0, 0, 0, 0.22);
            }
            .dakhl-vs-card:hover.has-story-ring::before {
                opacity: 1;
                filter: drop-shadow(0 4px 12px color-mix(in srgb, var(--dakhl-ring-c1, var(--dakhl-primary, #0284c7)) 35%, transparent));
            }

            /* Poster Image */
            .dakhl-vs-poster {
                position: absolute;
                top: 0;
                left: 0;
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                display: block;
                transition: opacity 0.4s ease;
                z-index: 1;
            }
            .dakhl-vs-card.is-playing-preview .dakhl-vs-poster {
                opacity: 0;
            }

            /* Hover Live Video Preview */
            .dakhl-vs-preview-video {
                position: absolute;
                top: 0;
                left: 0;
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                opacity: 0;
                transition: opacity 0.35s ease;
                z-index: 2;
                pointer-events: none;
            }
            .dakhl-vs-card.is-playing-preview .dakhl-vs-preview-video {
                opacity: 1;
            }

            /* Cinematic Scrim Overlay (Smooth & Seamless) */
            .dakhl-vs-overlay {
                position: absolute;
                inset: 0;
                background: linear-gradient(180deg, 
                    rgba(0, 0, 0, 0.25) 0%, 
                    transparent 35%, 
                    rgba(0, 0, 0, 0.12) 60%, 
                    rgba(0, 0, 0, 0.65) 100%
                );
                pointer-events: none;
                z-index: 3;
                transition: opacity 0.35s ease;
            }
            .dakhl-vs-card.is-playing-preview .dakhl-vs-overlay {
                opacity: 0 !important;
            }

            /* Top Micro Badges */
            .dakhl-vs-top-badges {
                position: absolute;
                top: 12px;
                left: 12px;
                right: 12px;
                display: flex;
                align-items: center;
                justify-content: space-between;
                z-index: 4;
                pointer-events: none;
            }
            .dakhl-vs-reel-badge {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                background: rgba(15, 23, 42, 0.55);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.22);
                color: #fff;
                font-size: 10px;
                font-weight: 800;
                padding: 3px 8px;
                border-radius: 100px;
                letter-spacing: 0.5px;
                box-shadow: 0 4px 12px rgba(0,0,0,0.25);
            }
            .dakhl-vs-live-dot {
                width: 6px;
                height: 6px;
                border-radius: 50%;
                background: #f43f5e;
                box-shadow: 0 0 8px #f43f5e;
                animation: dakhlLiveDotPulse 1.8s infinite;
            }
            @keyframes dakhlLiveDotPulse {
                0%, 100% { opacity: 1; transform: scale(1); }
                50% { opacity: 0.4; transform: scale(1.35); }
            }
            .dakhl-vs-prod-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 26px;
                height: 26px;
                background: rgba(255, 255, 255, 0.22);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                border: 1px solid rgba(255, 255, 255, 0.4);
                color: #fff;
                border-radius: 50%;
                box-shadow: 0 4px 10px rgba(0,0,0,0.2);
                transition: all 0.25s ease;
            }
            .dakhl-vs-card:hover .dakhl-vs-prod-badge {
                background: #ffffff;
                color: #0f172a;
                transform: scale(1.08);
                box-shadow: 0 6px 14px rgba(0,0,0,0.3);
            }

            /* Center Liquid Glass Play Button - Hidden completely on hover & preview */
            .dakhl-vs-play-btn {
                position: absolute;
                top: 50%;
                left: 50%;
                transform: translate(-50%, -50%) scale(0.95);
                width: 52px;
                height: 52px;
                background: rgba(255, 255, 255, 0.22);
                backdrop-filter: blur(16px);
                -webkit-backdrop-filter: blur(16px);
                border: 1.5px solid rgba(255, 255, 255, 0.55);
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
                box-shadow: 0 8px 24px rgba(0,0,0,0.35);
                z-index: 4;
                box-sizing: border-box;
                opacity: 1;
                visibility: visible;
            }
            .dakhl-vs-play-svg {
                width: 18px;
                height: 18px;
                fill: #ffffff;
                display: block;
                margin-right: -2px; /* optical centering */
            }

            /* HIDE PLAY BUTTON COMPLETELY ON HOVER OR PREVIEW */
            .dakhl-vs-card:hover .dakhl-vs-play-btn,
            .dakhl-vs-card.is-playing-preview .dakhl-vs-play-btn {
                opacity: 0 !important;
                visibility: hidden !important;
                transform: translate(-50%, -50%) scale(0.5) !important;
                pointer-events: none !important;
            }

            /* Sleek Floating Bottom Badge */
            .dakhl-vs-badge-wrapper {
                position: absolute;
                bottom: 12px;
                right: 12px;
                left: 12px;
                z-index: 4;
                pointer-events: none;
            }
            .dakhl-vs-badge {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-direction: row;
                direction: rtl;
                gap: 8px;
                font-size: 12px;
                font-weight: 700;
                padding: 8px 14px;
                border-radius: 12px;
                box-sizing: border-box;
                transition: all 0.25s ease;
            }
            .dakhl-vs-badge.is-glass {
                background: rgba(255, 255, 255, 0.9);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                border: 1px solid rgba(255, 255, 255, 0.75);
                color: #0f172a;
                box-shadow: 0 6px 18px rgba(0,0,0,0.14);
            }
            .dakhl-vs-badge.is-solid {
                background: #ffffff;
                color: #09090b;
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
                border: 1px solid rgba(0,0,0,0.04);
            }
            .dakhl-vs-badge-text {
                white-space: nowrap;
                overflow: hidden;
                text-overflow: ellipsis;
                flex: 1;
                min-width: 0;
                text-align: right;
            }
            .dakhl-vs-badge-arrow {
                flex-shrink: 0;
                color: rgba(15, 23, 42, 0.55);
                transition: transform 0.25s ease, color 0.25s ease;
                display: block;
            }
            .dakhl-vs-card:hover .dakhl-vs-badge-arrow {
                transform: translateX(-3px);
                color: var(--dakhl-primary, #0284c7);
            }

            /* Navigation Buttons */
            .dakhl-vs-nav {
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
                box-shadow: 0 6px 20px rgba(0, 0, 0, 0.08), 0 0 0 1px rgba(0, 0, 0, 0.04);
                transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
                color: #1e293b;
                border: 1px solid rgba(255, 255, 255, 0.9);
            }
            .dakhl-vs-nav:hover {
                transform: translateY(-50%) scale(1.08);
                background: #0f172a;
                color: #ffffff;
                box-shadow: 0 10px 25px rgba(15, 23, 42, 0.2);
            }
            .dakhl-vs-nav:hover svg,
            .dakhl-vs-nav:hover svg * {
                fill: #ffffff !important;
                stroke: #ffffff !important;
                color: #ffffff !important;
            }
            .dakhl-vs-prev {
                right: -16px;
            }
            .dakhl-vs-next {
                left: -16px;
            }
            .dakhl-vs-prev svg {
                transform: scaleX(-1);
            }

            @media (max-width: 767px) {
                .dakhl-video-slider-box {
                    padding: 20px 16px 18px 16px;
                    border-radius: 20px;
                }
                .dakhl-vs-header {
                    flex-direction: column;
                    align-items: flex-start;
                    gap: 8px;
                }
                .dakhl-vs-subtitle {
                    text-align: right;
                }
                .dakhl-vs-nav {
                    display: none !important;
                }
            }
        </style>

        <div class="<?php echo esc_attr(implode(' ', $box_classes)); ?>" id="<?php echo esc_attr($id); ?>">
            
            <!-- Header: Title on Right, Subtitle on Left -->
            <div class="dakhl-vs-header">
                <div class="dakhl-vs-title-wrap">
                    <?php if ($settings['show_sparkle'] === 'yes'): ?>
                        <span class="dakhl-vs-sparkle">
                            <?php echo $sparkle_svg; ?>
                        </span>
                    <?php endif; ?>
                    <?php if (!empty($settings['header_title'])): ?>
                        <h3 class="dakhl-vs-title"><?php echo esc_html($settings['header_title']); ?></h3>
                    <?php endif; ?>
                </div>

                <?php if (!empty($settings['header_subtitle'])): ?>
                    <p class="dakhl-vs-subtitle"><?php echo esc_html($settings['header_subtitle']); ?></p>
                <?php endif; ?>
            </div>

            <!-- Carousel Area -->
            <div class="dakhl-vs-carousel-area">
                <div class="swiper swiper-container dakhl-vs-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                    <div class="swiper-wrapper">
                        <?php foreach ($videos as $item): 
                            $poster_url = !empty($item['poster_image']['url']) ? $item['poster_image']['url'] : Utils::get_placeholder_image_src();
                            
                            // Video URL from Media Library or custom URL
                            $video_url = '';
                            if (!empty($item['video_file']['url'])) {
                                $video_url = $item['video_file']['url'];
                            } elseif (!empty($item['video_url_custom'])) {
                                $video_url = $item['video_url_custom'];
                            }

                            $video_title = !empty($item['video_title']) ? $item['video_title'] : '';
                            $video_desc = !empty($item['video_desc']) ? $item['video_desc'] : '';
                            $badge_text = !empty($item['badge_text']) ? $item['badge_text'] : '';

                            // Product details resolution
                            $prod_id = !empty($item['linked_product_id']) ? intval($item['linked_product_id']) : 0;
                            $prod_title = !empty($item['custom_prod_title']) ? $item['custom_prod_title'] : '';
                            $prod_price = !empty($item['custom_prod_price']) ? $item['custom_prod_price'] : '';
                            $prod_link = !empty($item['custom_prod_link']) ? $item['custom_prod_link'] : '';
                            $prod_img = !empty($item['custom_prod_img']['url']) ? $item['custom_prod_img']['url'] : '';

                            if ($prod_id > 0 && function_exists('wc_get_product')) {
                                $product = wc_get_product($prod_id);
                                if ($product) {
                                    if (empty($prod_title)) {
                                        $prod_title = $product->get_name();
                                    }
                                    if (empty($prod_link)) {
                                        $prod_link = $product->get_permalink();
                                    }
                                    if (empty($prod_img)) {
                                        $thumb_url = wp_get_attachment_image_url($product->get_image_id(), 'thumbnail');
                                        if ($thumb_url) $prod_img = $thumb_url;
                                    }
                                    if (empty($prod_price)) {
                                        if ($product->is_type('variable')) {
                                            $min_p = $product->get_variation_price('min', true);
                                            $prod_price = self::to_persian_num(number_format((float)$min_p)) . ' تومان';
                                        } else {
                                            $prod_price = self::to_persian_num(number_format((float)$product->get_price())) . ' تومان';
                                        }
                                    }
                                }
                            }

                            $card_classes = ['dakhl-vs-card', 'dakhl-vr-trigger'];
                            if ($enable_story_ring === 'yes') {
                                $card_classes[] = 'has-story-ring';
                            }
                        ?>
                            <div class="swiper-slide">
                                <div class="<?php echo esc_attr(implode(' ', $card_classes)); ?>"
                                     data-video-url="<?php echo esc_url($video_url); ?>"
                                     data-video-title="<?php echo esc_attr($video_title); ?>"
                                     data-video-desc="<?php echo esc_attr($video_desc); ?>"
                                     data-product-title="<?php echo esc_attr($prod_title); ?>"
                                     data-product-price="<?php echo esc_attr($prod_price); ?>"
                                     data-product-link="<?php echo esc_url($prod_link); ?>"
                                     data-product-img="<?php echo esc_url($prod_img); ?>">
                                    
                                    <!-- Top Micro Badges -->
                                    <div class="dakhl-vs-top-badges">
                                        <?php if ($enable_live_badge === 'yes'): ?>
                                            <div class="dakhl-vs-reel-badge">
                                                <span class="dakhl-vs-live-dot"></span>
                                                <span>REEL</span>
                                            </div>
                                        <?php else: ?>
                                            <div></div>
                                        <?php endif; ?>

                                        <?php if (!empty($prod_title) || !empty($prod_link)): ?>
                                            <div class="dakhl-vs-prod-badge" title="<?php echo esc_attr($prod_title ?: __('مشاهده محصول', 'dakhl')); ?>">
                                                <svg viewBox="0 0 24 24" width="13" height="13" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Media (Poster & Hover Video Preview) -->
                                    <img src="<?php echo esc_url($poster_url); ?>" alt="<?php echo esc_attr($video_title); ?>" class="dakhl-vs-poster" loading="lazy">
                                    
                                    <?php if ($enable_hover_preview === 'yes' && !empty($video_url)): ?>
                                        <video class="dakhl-vs-preview-video" muted playsinline loop preload="none" data-src="<?php echo esc_url($video_url); ?>"></video>
                                    <?php endif; ?>

                                    <!-- Cinematic Multi-stop Overlay -->
                                    <div class="dakhl-vs-overlay"></div>
                                    
                                    <!-- Center Glassmorphic Play Button -->
                                    <div class="dakhl-vs-play-btn">
                                        <svg class="dakhl-vs-play-svg" viewBox="0 0 24 24"><path d="M8 5v14l11-7z"/></svg>
                                    </div>

                                    <!-- Sleek Floating Bottom Badge with Correct Left-Facing Chevron in RTL -->
                                    <?php if (!empty($badge_text) || !empty($video_title)): 
                                        $display_badge_text = !empty($badge_text) ? $badge_text : $video_title;
                                    ?>
                                        <div class="dakhl-vs-badge-wrapper">
                                            <div class="dakhl-vs-badge is-<?php echo esc_attr($badge_style); ?>">
                                                <span class="dakhl-vs-badge-text"><?php echo esc_html($display_badge_text); ?></span>
                                                <svg class="dakhl-vs-badge-arrow" viewBox="0 0 24 24" width="13" height="13" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                            </div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($show_nav): ?>
                    <div class="dakhl-vs-nav dakhl-vs-prev"><?php echo $icon_svg; ?></div>
                    <div class="dakhl-vs-nav dakhl-vs-next"><?php echo $icon_svg; ?></div>
                <?php endif; ?>
            </div>

        </div>

        <script>
        (function() {
            var initVideoSlider = function() {
                var $wrapper = jQuery('#<?php echo esc_js($id); ?>');
                if (!$wrapper.length) return;

                var $swiperContainer = $wrapper.find('.dakhl-vs-swiper');
                if (!$swiperContainer.length) return;

                var swiperSettings = $swiperContainer.data('settings');
                if (typeof swiperSettings === 'string') {
                    try { swiperSettings = JSON.parse(swiperSettings); } catch(e){}
                }

                if ($swiperContainer[0]) {
                    if ($swiperContainer[0].swiper) {
                        $swiperContainer[0].swiper.destroy(true, true);
                    }
                    new Swiper($swiperContainer[0], swiperSettings);
                }

                // Desktop Hover Live Video Preview (TikTok / Reels style)
                if (window.matchMedia('(hover: hover) and (pointer: fine)').matches) {
                    $wrapper.find('.dakhl-vs-card').each(function() {
                        var $card = jQuery(this);
                        var $previewVideo = $card.find('.dakhl-vs-preview-video');
                        if (!$previewVideo.length) return;

                        var hoverTimer = null;
                        $card.off('mouseenter.dakhlPreview mouseleave.dakhlPreview')
                            .on('mouseenter.dakhlPreview', function() {
                                var vSrc = $previewVideo.data('src');
                                if (!vSrc) return;

                                hoverTimer = setTimeout(function() {
                                    if (!$previewVideo.attr('src')) {
                                        $previewVideo.attr('src', vSrc);
                                    }
                                    var videoEl = $previewVideo[0];
                                    if (videoEl) {
                                        videoEl.muted = true;
                                        videoEl.currentTime = 0;
                                        var playP = videoEl.play();
                                        if (playP !== undefined) {
                                            playP.then(function() {
                                                $card.addClass('is-playing-preview');
                                            }).catch(function() {});
                                        }
                                    }
                                }, 180);
                            })
                            .on('mouseleave.dakhlPreview', function() {
                                clearTimeout(hoverTimer);
                                $card.removeClass('is-playing-preview');
                                var videoEl = $previewVideo[0];
                                if (videoEl) {
                                    videoEl.pause();
                                }
                            });
                    });
                }

                // Ensure Global TikTok Modal exists in DOM
                if (!jQuery('#dakhl-video-review-modal').length) {
                    var modalHtml = '<div id="dakhl-video-review-modal" class="dakhl-modal dakhl-vr-modal-wrapper" role="dialog" aria-modal="true" aria-label="ویدیوی بررسی محصول">' +
                        '<div class="dakhl-modal-overlay"></div>' +
                        '<div class="dakhl-modal-content dakhl-vr-modal-content">' +
                            '<div class="dakhl-vr-header">' +
                                '<div class="dakhl-vr-header-info">' +
                                    '<div class="dakhl-vr-badge">' +
                                        '<span class="dakhl-vr-badge-dot"></span>' +
                                        '<span>بررسی ویدئویی</span>' +
                                    '</div>' +
                                    '<h3 class="dakhl-vr-modal-title"></h3>' +
                                '</div>' +
                                '<div class="dakhl-vr-header-actions">' +
                                    '<button type="button" class="dakhl-vr-btn-action dakhl-vr-mute-toggle" aria-label="قطع و وصل صدا" title="صدا">' +
                                        '<svg class="dakhl-vr-icon-unmuted" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                                            '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>' +
                                            '<path d="M19.07 4.93a10 10 0 0 1 0 14.14M15.54 8.46a5 5 0 0 1 0 7.07"></path>' +
                                        '</svg>' +
                                        '<svg class="dakhl-vr-icon-muted" style="display:none;" viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">' +
                                            '<polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"></polygon>' +
                                            '<line x1="23" y1="9" x2="17" y2="15"></line>' +
                                            '<line x1="17" y1="9" x2="23" y2="15"></line>' +
                                        '</svg>' +
                                    '</button>' +
                                    '<button type="button" class="dakhl-vr-btn-action dakhl-vr-close" aria-label="بستن">' +
                                        '<svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">' +
                                            '<line x1="18" y1="6" x2="6" y2="18"></line>' +
                                            '<line x1="6" y1="6" x2="18" y2="18"></line>' +
                                        '</svg>' +
                                    '</button>' +
                                '</div>' +
                            '</div>' +
                            '<div class="dakhl-vr-video-container">' +
                                '<video id="dakhl-vr-player" playsinline preload="auto"></video>' +
                                '<div class="dakhl-vr-play-pause-btn">' +
                                    '<svg class="dakhl-vr-play-icon" viewBox="0 0 24 24" width="34" height="34" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"></polygon></svg>' +
                                '</div>' +
                                '<div class="dakhl-vr-bottom-area">' +
                                    '<div class="dakhl-vr-description">' +
                                        '<p class="dakhl-vr-desc-text"></p>' +
                                        '<button type="button" class="dakhl-vr-read-more">مشاهده بیشتر</button>' +
                                    '</div>' +
                                    '<div class="dakhl-vr-progress-wrapper">' +
                                        '<div class="dakhl-vr-progress-bar">' +
                                            '<div class="dakhl-vr-progress-filled">' +
                                                '<span class="dakhl-vr-progress-thumb"></span>' +
                                            '</div>' +
                                        '</div>' +
                                        '<div class="dakhl-vr-time-display">' +
                                            '<span class="dakhl-vr-time-current">۰۰:۰۰</span> / <span class="dakhl-vr-time-total">۰۰:۰۰</span>' +
                                        '</div>' +
                                    '</div>' +
                                    '<a href="#" class="dakhl-vr-product-card" id="dakhl-vr-product-link">' +
                                        '<div class="dakhl-vr-product-img-wrap">' +
                                            '<img id="dakhl-vr-product-img" src="" alt="">' +
                                        '</div>' +
                                        '<div class="dakhl-vr-product-info">' +
                                            '<h4 class="dakhl-vr-product-title" id="dakhl-vr-product-title"></h4>' +
                                            '<div class="dakhl-vr-product-price" id="dakhl-vr-product-price"></div>' +
                                        '</div>' +
                                        '<div class="dakhl-vr-product-cta">' +
                                            '<span>خرید</span>' +
                                            '<svg class="dakhl-vr-product-arrow" viewBox="0 0 24 24" width="16" height="16" stroke="currentColor" stroke-width="2.5" fill="none" stroke-linecap="round" stroke-linejoin="round">' +
                                                '<polyline points="15 18 9 12 15 6"></polyline>' +
                                            '</svg>' +
                                        '</div>' +
                                    '</a>' +
                                '</div>' +
                            '</div>' +
                        '</div>' +
                    '</div>';
                    jQuery('body').append(modalHtml);
                }

                // Global Video Modal Handler
                var $vrModal = jQuery('#dakhl-video-review-modal');
                var $vrVideo = jQuery('#dakhl-vr-player');
                var vrVideoEl = $vrVideo[0];
                var $vrProgress = jQuery('.dakhl-vr-progress-filled');
                var $vrProgressBar = jQuery('.dakhl-vr-progress-bar');

                function formatVrTime(seconds) {
                    if (isNaN(seconds) || seconds < 0) return '۰۰:۰۰';
                    var mins = Math.floor(seconds / 60);
                    var secs = Math.floor(seconds % 60);
                    var formatted = (mins < 10 ? '0' + mins : mins) + ':' + (secs < 10 ? '0' + secs : secs);
                    var persianDigits = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                    return formatted.replace(/\d/g, function(d) { return persianDigits[d]; });
                }

                function updateVrMuteUI() {
                    if (!vrVideoEl) return;
                    if (vrVideoEl.muted) {
                        $vrModal.find('.dakhl-vr-icon-unmuted').hide();
                        $vrModal.find('.dakhl-vr-icon-muted').show();
                    } else {
                        $vrModal.find('.dakhl-vr-icon-unmuted').show();
                        $vrModal.find('.dakhl-vr-icon-muted').hide();
                    }
                }

                function toggleVrPlay() {
                    if (!vrVideoEl) return;
                    if (vrVideoEl.paused) {
                        vrVideoEl.play().catch(function() {});
                        $vrVideo.parent().removeClass('paused');
                    } else {
                        vrVideoEl.pause();
                        $vrVideo.parent().addClass('paused');
                    }
                }

                function closeVrModal() {
                    $vrModal.removeClass('active');
                    jQuery('body').css('overflow', '');
                    jQuery('body').removeClass('dakhl-modal-open');
                    if (vrVideoEl) {
                        vrVideoEl.pause();
                    }
                    $vrVideo.attr('src', '');
                }

                // Trigger click on video card
                $wrapper.find('.dakhl-vr-trigger').off('click').on('click', function(e) {
                    e.preventDefault();

                    // Pause all hover preview videos immediately
                    $wrapper.find('.dakhl-vs-card').removeClass('is-playing-preview');
                    $wrapper.find('.dakhl-vs-preview-video').each(function() {
                        this.pause();
                    });

                    var videoUrl = jQuery(this).data('video-url');
                    var videoTitle = jQuery(this).data('video-title');
                    var videoDesc = jQuery(this).data('video-desc');

                    var prodTitle = jQuery(this).data('product-title');
                    var prodPrice = jQuery(this).data('product-price');
                    var prodLink = jQuery(this).data('product-link');
                    var prodImg = jQuery(this).data('product-img');

                    $vrModal.find('.dakhl-vr-modal-title').text(videoTitle || '');
                    $vrModal.find('.dakhl-vr-desc-text').text(videoDesc || '');
                    $vrModal.find('.dakhl-vr-desc-text').removeClass('expanded');
                    $vrModal.find('.dakhl-vr-read-more').show();
                    $vrProgress.css('width', '0%');
                    $vrModal.find('.dakhl-vr-time-current').text('۰۰:۰۰');
                    $vrModal.find('.dakhl-vr-time-total').text('۰۰:۰۰');

                    // Product Box in Modal
                    var $prodBox = $vrModal.find('#dakhl-vr-product-link');
                    if (prodTitle || prodLink) {
                        $prodBox.show();
                        $prodBox.attr('href', prodLink || '#');
                        $vrModal.find('#dakhl-vr-product-title').text(prodTitle || '');
                        $vrModal.find('#dakhl-vr-product-price').html(prodPrice || '');
                        if (prodImg) {
                            $vrModal.find('#dakhl-vr-product-img').attr('src', prodImg).show();
                        } else {
                            $vrModal.find('#dakhl-vr-product-img').hide();
                        }
                    } else {
                        $prodBox.hide();
                    }

                    if (videoUrl) {
                        $vrVideo.attr('src', videoUrl);
                        $vrModal.addClass('active');
                        jQuery('body').css('overflow', 'hidden');
                        jQuery('body').addClass('dakhl-modal-open');
                        if (vrVideoEl) {
                            vrVideoEl.currentTime = 0;
                            vrVideoEl.muted = false;
                            updateVrMuteUI();
                            var playPromise = vrVideoEl.play();
                            if (playPromise !== undefined) {
                                playPromise.catch(function(){
                                    vrVideoEl.muted = true;
                                    updateVrMuteUI();
                                    vrVideoEl.play().catch(function(){});
                                });
                            }
                        }
                        $vrVideo.parent().removeClass('paused');
                    }
                });

                // Close Modal
                jQuery(document).off('click', '.dakhl-vr-close, #dakhl-video-review-modal .dakhl-modal-overlay').on('click', '.dakhl-vr-close, #dakhl-video-review-modal .dakhl-modal-overlay', function(e) {
                    e.preventDefault();
                    closeVrModal();
                });

                // Mute toggle
                jQuery(document).off('click', '.dakhl-vr-mute-toggle').on('click', '.dakhl-vr-mute-toggle', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if (vrVideoEl) {
                        vrVideoEl.muted = !vrVideoEl.muted;
                        updateVrMuteUI();
                    }
                });

                // Toggle Play/Pause on Video Click
                $vrVideo.off('click').on('click', function(e) {
                    e.stopPropagation();
                    toggleVrPlay();
                });

                // Video Time Update for Progress Bar & Time Display
                $vrVideo.off('timeupdate').on('timeupdate', function() {
                    if (vrVideoEl && vrVideoEl.duration) {
                        var percentage = (vrVideoEl.currentTime / vrVideoEl.duration) * 100;
                        $vrProgress.css('width', percentage + '%');
                        $vrModal.find('.dakhl-vr-time-current').text(formatVrTime(vrVideoEl.currentTime));
                        $vrModal.find('.dakhl-vr-time-total').text(formatVrTime(vrVideoEl.duration));
                    }
                });

                $vrVideo.off('loadedmetadata').on('loadedmetadata', function() {
                    if (vrVideoEl && vrVideoEl.duration) {
                        $vrModal.find('.dakhl-vr-time-total').text(formatVrTime(vrVideoEl.duration));
                    }
                });

                // Scrub Seek Bar
                $vrProgressBar.off('click').on('click', function(e) {
                    e.stopPropagation();
                    if (!vrVideoEl || !vrVideoEl.duration) return;
                    var rect = this.getBoundingClientRect();
                    var x = e.clientX - rect.left;
                    var percent = Math.max(0, Math.min(1, x / rect.width));
                    vrVideoEl.currentTime = percent * vrVideoEl.duration;
                });

                // Read more toggle
                $vrModal.find('.dakhl-vr-read-more').off('click').on('click', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    var $desc = $vrModal.find('.dakhl-vr-desc-text');
                    if ($desc.hasClass('expanded')) {
                        $desc.removeClass('expanded');
                        jQuery(this).text('مشاهده بیشتر');
                    } else {
                        $desc.addClass('expanded');
                        jQuery(this).text('بستن');
                    }
                });

                // Keyboard Shortcuts
                jQuery(document).off('keydown.dakhlVr').on('keydown.dakhlVr', function(e) {
                    if (!$vrModal.hasClass('active')) return;
                    if (e.key === 'Escape') {
                        closeVrModal();
                    } else if (e.key === ' ' || e.key === 'k' || e.key === 'K') {
                        e.preventDefault();
                        toggleVrPlay();
                    } else if (e.key === 'm' || e.key === 'M') {
                        e.preventDefault();
                        if (vrVideoEl) {
                            vrVideoEl.muted = !vrVideoEl.muted;
                            updateVrMuteUI();
                        }
                    }
                });
            };

            var runInit = function() {
                var attempts = 0;
                var tryInit = function() {
                    if (typeof Swiper !== 'undefined') {
                        initVideoSlider();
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
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-video-slider.default', function() {
                    runInit();
                });
            }
        })();
        </script>
        <?php
    }
}
