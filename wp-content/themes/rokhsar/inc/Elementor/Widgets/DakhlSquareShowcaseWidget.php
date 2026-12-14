<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Utils;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlSquareShowcaseWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-square-showcase';
    }

    public function get_title() {
        return __('ویترین دسکتاپ', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-gallery-grid';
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

        // ==================== CONTENT: SECTION HEADER ==================== //
        $this->start_controls_section(
            'section_header',
            [
                'label' => __('سربرگ ویترین (اختیاری)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_header',
            [
                'label'        => __('نمایش سربرگ بالای بخش', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => '',
                'render_type'  => 'template',
            ]
        );

        $this->add_control(
            'header_badge',
            [
                'label'       => __('نشان بالای تیتر', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('مثلاً: کالکشن جدید یا ویژه', 'dakhl'),
                'condition'   => ['show_header' => 'yes'],
                'render_type' => 'template',
            ]
        );

        $this->add_control(
            'header_title',
            [
                'label'       => __('عنوان اصلی ویترین', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('ویترین منتخب استایل و برندها', 'dakhl'),
                'condition'   => ['show_header' => 'yes'],
                'render_type' => 'template',
            ]
        );

        $this->add_control(
            'header_subtitle',
            [
                'label'       => __('زیرعنوان و توضیحات کوتاه', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => '',
                'placeholder' => __('مثلاً: مجموعه‌ای از برترین محصولات با تخفیف‌های استثنایی', 'dakhl'),
                'condition'   => ['show_header' => 'yes'],
                'render_type' => 'template',
            ]
        );

        $this->add_control(
            'show_see_all',
            [
                'label'        => __('نمایش لینک «مشاهده همه»', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['show_header' => 'yes'],
                'render_type'  => 'template',
            ]
        );

        $this->add_control(
            'see_all_text',
            [
                'label'     => __('متن لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده همه', 'dakhl'),
                'condition' => [
                    'show_header'  => 'yes',
                    'show_see_all' => 'yes',
                ],
                'render_type' => 'template',
            ]
        );

        $this->add_control(
            'see_all_link',
            [
                'label'       => __('آدرس لینک مشاهده همه', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/shop',
                'default'     => [
                    'url' => '#',
                ],
                'condition'   => [
                    'show_header'  => 'yes',
                    'show_see_all' => 'yes',
                ],
                'render_type' => 'template',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: ITEMS ==================== //
        $this->start_controls_section(
            'section_items',
            [
                'label' => __('کارت‌ها و آیتم‌ها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'image',
            [
                'label'   => __('تصویر بنر (مربعی / عمودی / ۳D)', 'dakhl'),
                'type'    => Controls_Manager::MEDIA,
                'default' => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $repeater->add_control(
            'badge_text',
            [
                'label'       => __('نشان / برچسب کارت (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('مثلاً: تا ۸۰٪ تخفیف یا ویژه', 'dakhl'),
                'description' => __('نشان شیک و معلق در گوشه بالای کارت', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'title',
            [
                'label'       => __('عنوان برند / محصول', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('نام برند', 'dakhl'),
                'placeholder' => __('مثلاً: فانوما یا هراند', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'subtitle',
            [
                'label'       => __('متن تخفیف یا زیرعنوان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('تا ۸۰٪ تخفیف', 'dakhl'),
                'placeholder' => __('مثلاً: تا ۲۵٪ تخفیف یا بهترین قیمت', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'btn_text',
            [
                'label'   => __('متن دکمه', 'dakhl'),
                'type'    => Controls_Manager::TEXT,
                'default' => __('مشاهده و خرید', 'dakhl'),
            ]
        );

        $repeater->add_control(
            'link',
            [
                'label'       => __('لینک هدایت', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/brand',
                'default'     => [
                    'url' => '#',
                ],
            ]
        );

        $repeater->add_control(
            'badge_bg',
            [
                'label'     => __('رنگ پس‌زمینه نشان (اختیاری)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} {{CURRENT_ITEM}} .dakhl-ss-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $repeater->add_control(
            'badge_color',
            [
                'label'     => __('رنگ متن نشان (اختیاری)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} {{CURRENT_ITEM}} .dakhl-ss-badge' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $repeater->add_control(
            'card_bg_color_item',
            [
                'label'     => __('رنگ پس‌زمینه کارت این آیتم (اختیاری)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'selectors' => [
                    '{{WRAPPER}} {{CURRENT_ITEM}}.dakhl-ss-card' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'items_list',
            [
                'label'       => __('لیست کارت‌ها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    [
                        'title'      => 'هراند',
                        'subtitle'   => 'بهترین قیمت',
                        'badge_text' => 'پیشنهاد ویژه',
                        'btn_text'   => 'مشاهده و خرید',
                    ],
                    [
                        'title'      => 'کنلامکس',
                        'subtitle'   => 'تا ۲۵٪ تخفیف',
                        'badge_text' => 'تا ۲۵٪',
                        'btn_text'   => 'مشاهده و خرید',
                    ],
                    [
                        'title'      => 'فانوما',
                        'subtitle'   => 'تا ۸۰٪ تخفیف',
                        'badge_text' => 'حراج فصل',
                        'btn_text'   => 'مشاهده و خرید',
                    ],
                    [
                        'title'      => 'اشااونی',
                        'subtitle'   => 'تا ۳۰٪ تخفیف',
                        'badge_text' => 'پرفروش',
                        'btn_text'   => 'مشاهده و خرید',
                    ],
                ],
                'title_field' => '{{{ title }}} - {{{ subtitle }}}',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: LAYOUT SETTINGS ==================== //
        $this->start_controls_section(
            'section_layout',
            [
                'label' => __('تنظیمات چیدمان و رسپانسیو', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'layout_mode',
            [
                'label'       => __('حالت نمایش در دسکتاپ', 'dakhl'),
                'type'        => Controls_Manager::SELECT,
                'options'     => [
                    'grid'     => __('گرید شبکه‌ای (ثابت)', 'dakhl'),
                    'carousel' => __('اسلایدر متحرک (کاروسل)', 'dakhl'),
                ],
                'default'     => 'grid',
                'render_type' => 'template',
            ]
        );

        $this->add_control(
            'mobile_layout',
            [
                'label'       => __('نحوه نمایش در موبایل', 'dakhl'),
                'type'        => Controls_Manager::SELECT,
                'options'     => [
                    'scroll' => __('اسکرول افقی روان لمسی (پیشنهادی)', 'dakhl'),
                    'grid'   => __('شبکه‌ای ستونی عادی', 'dakhl'),
                ],
                'default'     => 'scroll',
                'description' => __('در حالت اسکرول افقی، گزینه‌ها در موبایل کوچک‌تر شده و کاربر می‌تواند به نرمی با سوایپ افقی بین آن‌ها جابجا شود.', 'dakhl'),
                'render_type' => 'template',
            ]
        );

        $this->add_responsive_control(
            'mobile_card_width',
            [
                'label'      => __('عرض کارت‌ها در اسکرول موبایل (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 120,
                        'max' => 300,
                    ],
                ],
                'default'    => [
                    'unit' => 'px',
                    'size' => 155,
                ],
                'selectors'  => [
                    '{{WRAPPER}}' => '--dss-mobile-card-w: {{SIZE}}{{UNIT}};',
                ],
                'condition'  => [
                    'mobile_layout' => 'scroll',
                ],
            ]
        );

        $this->add_control(
            'mobile_edge_bleed',
            [
                'label'        => __('چسبیدن به لبه صفحه در موبایل (Edge-to-Edge)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'render_type'  => 'template',
                'condition'    => [
                    'mobile_layout' => 'scroll',
                ],
                'description'  => __('حذف حاشیه اضافی برای اسکرول تمام‌عرض و مشخص بودن ادامه کارت‌ها در لبه صفحه.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'grid_columns',
            [
                'label'     => __('تعداد ستون‌ها در گرید', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'auto' => __('خودکار (بر اساس تعداد آیتم‌ها)', 'dakhl'),
                    '1'    => '۱ ستون',
                    '2'    => '۲ ستون',
                    '3'    => '۳ ستون',
                    '4'    => '۴ ستون',
                    '5'    => '۵ ستون',
                    '6'    => '۶ ستون',
                ],
                'default'        => 'auto',
                'tablet_default' => '2',
                'mobile_default' => '1',
                'render_type'    => 'template',
                'condition'      => [
                    'layout_mode' => 'grid',
                ],
            ]
        );

        $this->add_responsive_control(
            'slides_to_show',
            [
                'label'   => __('تعداد اسلاید در کاروسل', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min'  => 1,
                        'max'  => 6,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'size' => 4,
                ],
                'tablet_default' => [
                    'size' => 2.3,
                ],
                'mobile_default' => [
                    'size' => 2.2,
                ],
                'render_type' => 'template',
                'condition'   => [
                    'layout_mode' => 'carousel',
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
                        'max' => 60,
                    ],
                ],
                'default' => [
                    'size' => 20,
                ],
                'mobile_default' => [
                    'size' => 12,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-grid' => 'gap: {{SIZE}}{{UNIT}} !important;',
                ],
                'render_type' => 'template',
            ]
        );

        $this->add_control(
            'show_btn',
            [
                'label'        => __('نمایش دکمه پایین کارت', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'render_type'  => 'template',
            ]
        );

        $this->add_control(
            'btn_style_type',
            [
                'label'       => __('مدل دکمه اقدام', 'dakhl'),
                'type'        => Controls_Manager::SELECT,
                'options'     => [
                    'pill'       => __('دکمه کپسولی با متن و آیکون فلش', 'dakhl'),
                    'icon_round' => __('دایره‌ای آیکونی مینیمال (مدرن و فشرده)', 'dakhl'),
                ],
                'default'     => 'pill',
                'render_type' => 'template',
                'condition'   => [
                    'show_btn' => 'yes',
                ],
            ]
        );

        $this->add_responsive_control(
            'btn_layout',
            [
                'label'       => __('چیدمان دکمه و متون', 'dakhl'),
                'type'        => Controls_Manager::SELECT,
                'options'     => [
                    'column' => __('عمودی (متن بالا، دکمه تمام‌عرض زیر متون - پیشنهادی)', 'dakhl'),
                    'row'    => __('افقی (متن و دکمه در یک ردیف کنار هم)', 'dakhl'),
                ],
                'default'        => 'column',
                'tablet_default' => 'column',
                'mobile_default' => 'column',
                'selectors_dictionary' => [
                    'column' => 'flex-direction: column !important; align-items: stretch !important;',
                    'row'    => 'flex-direction: row !important; align-items: center !important;',
                ],
                'selectors'      => [
                    '{{WRAPPER}} .dakhl-ss-footer' => '{{VALUE}}',
                ],
                'condition'      => [
                    'show_btn' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'show_navigation',
            [
                'label'        => __('نمایش فلش‌های ناوبری (در حالت اسلایدر)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'render_type'  => 'template',
                'condition'    => [
                    'layout_mode' => 'carousel',
                ],
            ]
        );

        $this->add_control(
            'nav_icon_name',
            [
                'label'       => __('نام آیکون ناوبری', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'arrow-left',
                'render_type' => 'template',
                'condition'   => [
                    'layout_mode'     => 'carousel',
                    'show_navigation' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: SECTION HEADER ==================== //
        $this->start_controls_section(
            'style_header_section',
            [
                'label'     => __('استایل سربرگ ویترین', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'header_title_color',
            [
                'label'     => __('رنگ عنوان سربرگ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-header-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'header_title_typography',
                'label'    => __('تایپوگرافی عنوان سربرگ', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ss-header-title',
            ]
        );

        $this->add_control(
            'header_subtitle_color',
            [
                'label'     => __('رنگ زیرعنوان سربرگ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#64748b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-header-subtitle' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'header_subtitle_typography',
                'label'    => __('تایپوگرافی زیرعنوان سربرگ', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ss-header-subtitle',
            ]
        );

        $this->add_control(
            'see_all_color',
            [
                'label'     => __('رنگ لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-see-all' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'see_all_hover_color',
            [
                'label'     => __('رنگ هاور لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-see-all:hover' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: CARD & CONTAINER ==================== //
        $this->start_controls_section(
            'style_card_section',
            [
                'label' => __('استایل کارت‌ها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'transparent',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-card' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_padding',
            [
                'label'      => __('پدینگ داخلی کارت', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'default'    => [
                    'top'      => 0,
                    'right'    => 0,
                    'bottom'   => 0,
                    'left'     => 0,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ss-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_border_radius',
            [
                'label'      => __('انحنای گوشه کارت', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'   => [
                    'size' => 18,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('کادر دور کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ss-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_box_shadow',
                'label'    => __('سایه کارت (اختیاری)', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ss-card',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: IMAGE ==================== //
        $this->start_controls_section(
            'style_image_section',
            [
                'label' => __('استایل تصویر بنر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'image_aspect_ratio',
            [
                'label'       => __('نسبت ابعاد تصویر', 'dakhl'),
                'type'        => Controls_Manager::SELECT,
                'options'     => [
                    '1/1'    => __('مربع کامل (۱:۱)', 'dakhl'),
                    '4/5'    => __('عمودی فشن / پرتره (۴:۵)', 'dakhl'),
                    '3/4'    => __('عمودی استاندارد (۳:۴)', 'dakhl'),
                    '4/3'    => __('افقی (۴:۳)', 'dakhl'),
                    '16/9'   => __('عریض (۱۶:۹)', 'dakhl'),
                    'custom' => __('ارتفاع سفارشی دستی (px)', 'dakhl'),
                ],
                'default'     => '1/1',
                'render_type' => 'template',
                'selectors_dictionary' => [
                    '1/1'    => '1 / 1',
                    '4/5'    => '4 / 5',
                    '3/4'    => '3 / 4',
                    '4/3'    => '4 / 3',
                    '16/9'   => '16 / 9',
                    'custom' => 'unset',
                ],
                'selectors'   => [
                    '{{WRAPPER}} .dakhl-ss-img-wrap' => 'aspect-ratio: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'image_height',
            [
                'label'      => __('ارتفاع کادر تصویر (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 100,
                        'max' => 700,
                    ],
                ],
                'default'    => [
                    'size' => 240,
                ],
                'tablet_default' => [
                    'size' => 200,
                ],
                'mobile_default' => [
                    'size' => 180,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ss-img-wrap' => 'height: {{SIZE}}{{UNIT}} !important; aspect-ratio: unset !important;',
                ],
                'condition'  => [
                    'image_aspect_ratio' => 'custom',
                ],
            ]
        );

        $this->add_control(
            'image_fit',
            [
                'label'   => __('حالت نمایش عکس (Object Fit)', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'cover'   => __('پر کردن کامل بدون حاشیه خالی (Cover - پیش‌فرض)', 'dakhl'),
                    'contain' => __('کامل با حفظ نسبت (Contain)', 'dakhl'),
                ],
                'default'   => 'cover',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-img-wrap img' => 'object-fit: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'image_border_radius',
            [
                'label'      => __('انحنای گوشه تصویر', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'   => [
                    'size' => 18,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-img-wrap, {{WRAPPER}} .dakhl-ss-img-wrap img' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'image_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه کادر عکس', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'transparent',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-img-wrap' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: BADGE ==================== //
        $this->start_controls_section(
            'style_badge_section',
            [
                'label' => __('استایل نشان / برچسب کارت', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'badge_bg_color_global',
            [
                'label'     => __('پس‌زمینه نشان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.92)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-badge' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'badge_text_color_global',
            [
                'label'     => __('رنگ متن نشان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-badge' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'badge_border_radius',
            [
                'label'      => __('انحنای گوشه نشان', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 30,
                    ],
                ],
                'default'   => [
                    'size' => 20,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-badge' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'badge_typography',
                'label'    => __('تایپوگرافی نشان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ss-badge',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: TYPOGRAPHY & BUTTON ==================== //
        $this->start_controls_section(
            'style_content_section',
            [
                'label' => __('استایل متون و دکمه', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        // Title
        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان برند', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان برند', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ss-title',
            ]
        );

        // Subtitle
        $this->add_control(
            'subtitle_color',
            [
                'label'     => __('رنگ زیرعنوان / تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#475569',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-subtitle' => 'color: {{VALUE}} !important;',
                ],
                'separator' => 'before',
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'subtitle_typography',
                'label'    => __('تایپوگرافی زیرعنوان / تخفیف', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-ss-subtitle',
            ]
        );

        // Button Style
        $this->add_control(
            'btn_style_heading',
            [
                'label'     => __('تنظیمات دکمه اقدام', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
                'condition' => [
                    'show_btn' => 'yes',
                ],
            ]
        );

        $this->start_controls_tabs('tabs_btn_style');

        $this->start_controls_tab('tab_btn_normal', ['label' => __('عادی', 'dakhl'), 'condition' => ['show_btn' => 'yes']]);

        $this->add_control(
            'btn_bg_color',
            [
                'label'     => __('پس‌زمینه دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#09090b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-btn, {{WRAPPER}} .dakhl-ss-btn--pill, {{WRAPPER}} .dakhl-ss-btn--icon' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'btn_text_color',
            [
                'label'     => __('رنگ متن و آیکون دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-btn, {{WRAPPER}} .dakhl-ss-btn--pill, {{WRAPPER}} .dakhl-ss-btn--icon' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ss-btn svg, {{WRAPPER}} .dakhl-ss-btn--pill svg, {{WRAPPER}} .dakhl-ss-btn--icon svg' => 'stroke: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->start_controls_tab('tab_btn_hover', ['label' => __('هاور', 'dakhl'), 'condition' => ['show_btn' => 'yes']]);

        $this->add_control(
            'btn_hover_bg',
            [
                'label'     => __('پس‌زمینه در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-btn:hover, {{WRAPPER}} .dakhl-ss-card:hover .dakhl-ss-btn' => 'background-color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ss-btn--pill:hover, {{WRAPPER}} .dakhl-ss-card:hover .dakhl-ss-btn--pill' => 'background-color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ss-btn--icon:hover, {{WRAPPER}} .dakhl-ss-card:hover .dakhl-ss-btn--icon' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'btn_hover_color',
            [
                'label'     => __('رنگ متن و آیکون در هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-btn:hover, {{WRAPPER}} .dakhl-ss-card:hover .dakhl-ss-btn' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ss-btn--pill:hover, {{WRAPPER}} .dakhl-ss-card:hover .dakhl-ss-btn--pill' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ss-btn--icon:hover, {{WRAPPER}} .dakhl-ss-card:hover .dakhl-ss-btn--icon' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-ss-btn:hover svg, {{WRAPPER}} .dakhl-ss-card:hover .dakhl-ss-btn svg' => 'stroke: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_tab();

        $this->end_controls_tabs();

        $this->add_responsive_control(
            'btn_border_radius',
            [
                'label'      => __('انحنای گوشه دکمه', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'   => [
                    'size' => 12,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-ss-btn, {{WRAPPER}} .dakhl-ss-btn--pill, {{WRAPPER}} .dakhl-ss-btn--icon' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
                'condition' => [
                    'show_btn' => 'yes',
                ],
            ]
        );

        $this->add_responsive_control(
            'btn_padding',
            [
                'label'      => __('پدینگ دکمه', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-ss-btn--pill' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
                'condition'  => [
                    'show_btn'       => 'yes',
                    'btn_style_type' => 'pill',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'btn_typography',
                'label'     => __('تایپوگرافی دکمه', 'dakhl'),
                'selector'  => '{{WRAPPER}} .dakhl-ss-btn',
                'condition' => [
                    'show_btn' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();
        $items = !empty($settings['items_list']) ? $settings['items_list'] : [];
        if (empty($items)) {
            return;
        }

        $id = 'dakhl-square-showcase-' . $this->get_id();
        $is_carousel = ($settings['layout_mode'] === 'carousel');
        $show_nav = $is_carousel && ($settings['show_navigation'] === 'yes');
        $mobile_layout = !empty($settings['mobile_layout']) ? $settings['mobile_layout'] : 'scroll';
        $mobile_edge_bleed = !empty($settings['mobile_edge_bleed']) && $settings['mobile_edge_bleed'] === 'yes';
        $btn_style = !empty($settings['btn_style_type']) ? $settings['btn_style_type'] : 'pill';
        $btn_layout = !empty($settings['btn_layout']) ? $settings['btn_layout'] : 'column';

        // Navigation Icon SVG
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

        // Swiper Settings
        $space_between_desk = isset($settings['space_between']['size']) ? intval($settings['space_between']['size']) : 20;
        $space_between_tab = isset($settings['space_between_tablet']['size']) ? intval($settings['space_between_tablet']['size']) : $space_between_desk;
        $space_between_mob = isset($settings['space_between_mobile']['size']) ? intval($settings['space_between_mobile']['size']) : 12;

        $slides_desktop = !empty($settings['slides_to_show']['size']) ? floatval($settings['slides_to_show']['size']) : 4;
        $slides_tablet = !empty($settings['slides_to_show_tablet']['size']) ? floatval($settings['slides_to_show_tablet']['size']) : 2.3;
        $slides_mobile = !empty($settings['slides_to_show_mobile']['size']) ? floatval($settings['slides_to_show_mobile']['size']) : 2.2;

        $swiper_settings = [
            'slidesPerView' => $slides_mobile,
            'spaceBetween'  => $space_between_mob,
            'speed'         => 450,
            'observer'      => true,
            'observeParents'=> true,
            'breakpoints'   => [
                640 => [
                    'slidesPerView' => $slides_tablet,
                    'spaceBetween'  => $space_between_tab,
                ],
                1024 => [
                    'slidesPerView' => $slides_desktop,
                    'spaceBetween'  => $space_between_desk,
                ],
            ],
        ];

        if ($show_nav) {
            $swiper_settings['navigation'] = [
                'nextEl' => '#' . $id . ' .dakhl-ss-next',
                'prevEl' => '#' . $id . ' .dakhl-ss-prev',
            ];
        }

        // Grid Columns calculation
        $items_count = count($items);
        $grid_cols_desktop = !empty($settings['grid_columns']) ? $settings['grid_columns'] : 'auto';
        $cols_desktop = ($grid_cols_desktop === 'auto') ? min(max($items_count, 1), 6) : intval($grid_cols_desktop);

        $grid_cols_tablet = !empty($settings['grid_columns_tablet']) ? $settings['grid_columns_tablet'] : '2';
        $cols_tablet = ($grid_cols_tablet === 'auto') ? min(max($items_count, 1), 3) : intval($grid_cols_tablet);

        $grid_cols_mobile = !empty($settings['grid_columns_mobile']) ? $settings['grid_columns_mobile'] : '1';
        $cols_mobile = ($grid_cols_mobile === 'auto') ? 1 : intval($grid_cols_mobile);

        // Aspect Ratio
        $aspect_ratio_val = '1 / 1';
        $is_custom_aspect = (!empty($settings['image_aspect_ratio']) && $settings['image_aspect_ratio'] === 'custom');

        if (!empty($settings['image_aspect_ratio'])) {
            if ($settings['image_aspect_ratio'] === '4/5') {
                $aspect_ratio_val = '4 / 5';
            } elseif ($settings['image_aspect_ratio'] === '3/4') {
                $aspect_ratio_val = '3 / 4';
            } elseif ($settings['image_aspect_ratio'] === '4/3') {
                $aspect_ratio_val = '4 / 3';
            } elseif ($settings['image_aspect_ratio'] === '16/9') {
                $aspect_ratio_val = '16 / 9';
            } elseif ($settings['image_aspect_ratio'] === 'custom') {
                $aspect_ratio_val = 'unset';
            }
        }

        // Wrapper Classes
        $wrap_classes = ['dakhl-square-showcase-wrap'];
        if ($mobile_layout === 'scroll') {
            $wrap_classes[] = 'has-mobile-scroll';
        }
        if ($mobile_edge_bleed) {
            $wrap_classes[] = 'is-edge-bleed';
        }

        // Read mobile card width correctly from mobile or fallback
        $mobile_w = 155;
        if (!empty($settings['mobile_card_width_mobile']['size'])) {
            $mobile_w = intval($settings['mobile_card_width_mobile']['size']);
        } elseif (!empty($settings['mobile_card_width']['size'])) {
            $mobile_w = intval($settings['mobile_card_width']['size']);
        }

        // Calculate compact mobile image height
        $mobile_img_h = 180;
        if (!empty($settings['image_height_mobile']['size'])) {
            $mobile_img_h = intval($settings['image_height_mobile']['size']);
        } elseif (!empty($settings['image_height']['size'])) {
            $mobile_img_h = min(intval($settings['image_height']['size']), 200);
        }

        // Read mobile gap correctly
        $mobile_gap = 12;
        if (!empty($settings['space_between_mobile']['size'])) {
            $mobile_gap = intval($settings['space_between_mobile']['size']);
        } elseif (!empty($settings['space_between']['size'])) {
            $mobile_gap = intval($settings['space_between']['size']);
        }
        ?>

        <style>
            #<?php echo esc_attr($id); ?> {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 20px 0;
                --dss-mobile-card-w: <?php echo $mobile_w; ?>px;
            }

            /* Optional Header */
            #<?php echo esc_attr($id); ?> .dakhl-ss-header {
                display: flex;
                align-items: flex-end;
                justify-content: space-between;
                gap: 16px;
                margin-bottom: 20px;
                padding: 0 4px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-header-start {
                display: flex;
                flex-direction: column;
                gap: 4px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-header-badge {
                display: inline-block;
                align-self: flex-start;
                font-size: 11.5px;
                font-weight: 700;
                color: #db2777;
                background: rgba(219, 39, 119, 0.08);
                padding: 3px 10px;
                border-radius: 20px;
                margin-bottom: 2px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-header-title {
                font-size: 20px;
                font-weight: 800;
                color: #0f172a;
                margin: 0;
                line-height: 1.3;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-header-subtitle {
                font-size: 13px;
                font-weight: 500;
                color: #64748b;
                margin: 0;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-see-all {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                font-size: 13px;
                font-weight: 700;
                color: #0f172a;
                text-decoration: none;
                transition: all 0.25s ease;
                white-space: nowrap;
                padding-bottom: 2px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-see-all svg {
                width: 14px;
                height: 14px;
                transition: transform 0.25s ease;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-see-all:hover {
                color: var(--dakhl-primary, #0284c7);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-see-all:hover svg {
                transform: translateX(-4px);
            }

            /* Desktop Grid Layout: Cards expand evenly to 100% of cell */
            #<?php echo esc_attr($id); ?> .dakhl-ss-grid {
                display: grid;
                grid-template-columns: repeat(<?php echo $cols_desktop; ?>, 1fr);
                gap: <?php echo $space_between_desk; ?>px;
                width: 100%;
                box-sizing: border-box;
            }
            @media (max-width: 1024px) {
                #<?php echo esc_attr($id); ?> .dakhl-ss-grid {
                    grid-template-columns: repeat(<?php echo $cols_tablet; ?>, 1fr);
                    gap: <?php echo $space_between_tab; ?>px;
                }
            }
            @media (max-width: 640px) {
                #<?php echo esc_attr($id); ?> .dakhl-ss-grid {
                    grid-template-columns: repeat(<?php echo $cols_mobile; ?>, 1fr);
                    gap: <?php echo $mobile_gap; ?>px;
                }
            }

            /* Card: Clean, Flat & Shadow-Free. Fills 100% width on Desktop */
            #<?php echo esc_attr($id); ?> .dakhl-ss-card {
                display: flex;
                flex-direction: column;
                text-decoration: none;
                width: 100% !important;
                max-width: 100% !important;
                min-width: 0 !important;
                box-sizing: border-box;
                transition: transform 0.3s cubic-bezier(0.22, 1, 0.36, 1);
                position: relative;
                border-radius: 18px;
                background-color: transparent;
                box-shadow: none !important;
                padding: 0;
                margin: 0;
                border: none;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-card:hover {
                transform: translateY(-4px);
                box-shadow: none !important;
            }

            /* Image Container: Fills Card Width 100%, NO Empty Sides, NO Shadow */
            #<?php echo esc_attr($id); ?> .dakhl-ss-img-wrap {
                position: relative;
                width: 100% !important;
                max-width: 100% !important;
                aspect-ratio: <?php echo $aspect_ratio_val; ?>;
                border-radius: 18px;
                overflow: hidden;
                display: flex;
                align-items: center;
                justify-content: center;
                box-sizing: border-box;
                margin: 0 0 10px 0;
                background: transparent;
                box-shadow: none !important;
                padding: 0 !important;
                border: none;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-img-wrap::after {
                content: '';
                position: absolute;
                top: 0;
                left: -130%;
                width: 70%;
                height: 100%;
                background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.28), transparent);
                transform: skewX(-25deg);
                transition: left 0.75s ease;
                pointer-events: none;
                z-index: 1;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-card:hover .dakhl-ss-img-wrap::after {
                left: 150%;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-card:hover .dakhl-ss-img-wrap {
                box-shadow: none !important;
            }

            /* Image covers entire container edge-to-edge with ZERO empty margins */
            #<?php echo esc_attr($id); ?> .dakhl-ss-img-wrap img {
                width: 100% !important;
                min-width: 100% !important;
                max-width: 100% !important;
                height: 100% !important;
                object-fit: cover;
                object-position: center top;
                display: block !important;
                transform: none !important;
                transition: none !important;
                border-radius: inherit;
                box-shadow: none !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-card:hover .dakhl-ss-img-wrap img {
                transform: none !important;
            }

            /* Floating Badge */
            #<?php echo esc_attr($id); ?> .dakhl-ss-badge {
                position: absolute;
                top: 10px;
                right: 10px;
                background: rgba(255, 255, 255, 0.92);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
                color: #0f172a;
                font-size: 11px;
                font-weight: 700;
                padding: 4px 10px;
                border-radius: 20px;
                box-shadow: 0 2px 8px rgba(0,0,0,0.08);
                border: 1px solid rgba(255,255,255,0.6);
                z-index: 2;
                pointer-events: none;
                line-height: 1.2;
                letter-spacing: -0.2px;
            }

            /* Footer & Info: Column (Stacked) by default so Title and Subtitle get 100% width and NEVER shatter */
            #<?php echo esc_attr($id); ?> .dakhl-ss-footer {
                display: flex;
                flex-direction: <?php echo ($btn_layout === 'row') ? 'row' : 'column'; ?>;
                align-items: <?php echo ($btn_layout === 'row') ? 'center' : 'stretch'; ?>;
                justify-content: space-between;
                gap: 8px;
                padding: 4px 2px 0 2px;
                width: 100%;
                box-sizing: border-box;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-info {
                display: flex;
                flex-direction: column;
                align-items: flex-start;
                text-align: right;
                width: 100%;
                box-sizing: border-box;
                gap: 3px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-title {
                font-size: 16px;
                font-weight: 800;
                color: #0f172a;
                margin: 0;
                line-height: 1.35;
                letter-spacing: -0.2px;
                width: 100%;
                word-break: normal;
                overflow-wrap: break-word;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-subtitle {
                font-size: 13px;
                font-weight: 600;
                color: #475569;
                margin: 0;
                line-height: 1.35;
                width: 100%;
                word-break: normal;
                overflow-wrap: break-word;
            }

            /* Buttons */
            #<?php echo esc_attr($id); ?> .dakhl-ss-btn {
                text-decoration: none;
                transition: all 0.3s cubic-bezier(0.2, 0.8, 0.2, 1);
                box-sizing: border-box;
                box-shadow: none !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-btn--pill {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 5px;
                background-color: #09090b;
                color: #ffffff;
                font-size: 12px;
                font-weight: 700;
                padding: 8px 14px;
                border-radius: 12px;
                white-space: nowrap;
                box-sizing: border-box;
                margin-top: 2px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-footer[style*="column"] .dakhl-ss-btn--pill,
            #<?php echo esc_attr($id); ?> .dakhl-ss-btn--pill {
                width: 100%;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-btn--pill svg {
                width: 12px;
                height: 12px;
                stroke-width: 2.5;
                display: block;
                transition: transform 0.25s ease;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-card:hover .dakhl-ss-btn--pill {
                background-color: #db2777;
                color: #ffffff;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-card:hover .dakhl-ss-btn--pill svg {
                transform: translateX(-3px);
            }

            #<?php echo esc_attr($id); ?> .dakhl-ss-btn--icon {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 32px;
                height: 32px;
                background-color: #f1f5f9;
                color: #0f172a;
                border-radius: 50%;
                border: 1px solid rgba(0,0,0,0.04);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-card:hover .dakhl-ss-btn--icon {
                background-color: #09090b;
                color: #ffffff;
                transform: scale(1.08);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-card:hover .dakhl-ss-btn--icon svg {
                transform: translateX(-2px);
            }

            /* Swiper Carousel */
            #<?php echo esc_attr($id); ?> .dakhl-ss-swiper {
                width: 100%;
                overflow: hidden;
                padding: 6px 0;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-swiper .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
            }

            /* Navigation Arrows */
            #<?php echo esc_attr($id); ?> .dakhl-ss-nav {
                position: absolute;
                top: 45%;
                transform: translateY(-50%);
                width: 40px;
                height: 40px;
                background: #ffffff;
                border-radius: 50%;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                z-index: 10;
                box-shadow: 0 4px 16px rgba(0,0,0,0.12);
                transition: all 0.25s ease;
                color: #27272a;
                border: 1px solid rgba(0,0,0,0.06);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-nav:hover {
                transform: translateY(-50%) scale(1.08);
                box-shadow: 0 6px 20px rgba(0,0,0,0.18);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-nav svg {
                width: 18px;
                height: 18px;
                display: block;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ss-prev { right: -16px; }
            #<?php echo esc_attr($id); ?> .dakhl-ss-next { left: -16px; }
            #<?php echo esc_attr($id); ?> .dakhl-ss-prev svg { transform: scaleX(-1); }

            @media (max-width: 767px) {
                #<?php echo esc_attr($id); ?> .dakhl-ss-nav {
                    display: none !important;
                }
            }

            /* ==================== MOBILE RESPONSIVE: COMPACT SIZING ==================== */
            @media (max-width: 767px) {
                #<?php echo esc_attr($id); ?>.has-mobile-scroll {
                    margin: 14px 0;
                }

                #<?php echo esc_attr($id); ?>.has-mobile-scroll.is-edge-bleed {
                    margin-left: -15px !important;
                    margin-right: -15px !important;
                    width: calc(100% + 30px) !important;
                }

                #<?php echo esc_attr($id); ?>.has-mobile-scroll .dakhl-ss-grid {
                    display: flex !important;
                    flex-direction: row !important;
                    flex-wrap: nowrap !important;
                    overflow-x: auto !important;
                    overflow-y: hidden !important;
                    scroll-snap-type: x mandatory;
                    -webkit-overflow-scrolling: touch;
                    overscroll-behavior-x: contain;
                    gap: <?php echo $mobile_gap; ?>px !important;
                    padding: 4px 15px 14px 15px !important;
                    scrollbar-width: none !important;
                    -ms-overflow-style: none !important;
                }
                #<?php echo esc_attr($id); ?>.has-mobile-scroll .dakhl-ss-grid::-webkit-scrollbar {
                    display: none !important;
                }

                /* Mobile Card Width: Compact card size (default ~155px-160px) for swipeable mobile showcase */
                #<?php echo esc_attr($id); ?>.has-mobile-scroll .dakhl-ss-grid .dakhl-ss-card {
                    flex: 0 0 var(--dss-mobile-card-w, <?php echo $mobile_w; ?>px) !important;
                    width: var(--dss-mobile-card-w, <?php echo $mobile_w; ?>px) !important;
                    min-width: var(--dss-mobile-card-w, <?php echo $mobile_w; ?>px) !important;
                    max-width: var(--dss-mobile-card-w, <?php echo $mobile_w; ?>px) !important;
                    scroll-snap-align: start;
                    box-shadow: none !important;
                }

                /* Mobile Edge Bleed for Swiper mode */
                #<?php echo esc_attr($id); ?>.is-edge-bleed .dakhl-ss-swiper {
                    margin-left: -15px !important;
                    margin-right: -15px !important;
                    width: calc(100% + 30px) !important;
                    padding-left: 15px !important;
                    padding-right: 15px !important;
                }

                /* Compact Image Container on Mobile: Never allow giant 400px posters */
                #<?php echo esc_attr($id); ?> .dakhl-ss-img-wrap {
                    <?php if ($is_custom_aspect): ?>
                    height: <?php echo $mobile_img_h; ?>px !important;
                    max-height: 210px !important;
                    aspect-ratio: unset !important;
                    <?php else: ?>
                    aspect-ratio: <?php echo $aspect_ratio_val; ?> !important;
                    height: auto !important;
                    max-height: 210px !important;
                    <?php endif; ?>
                    margin-bottom: 8px !important;
                    border-radius: 14px !important;
                    box-shadow: none !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ss-img-wrap img {
                    width: 100% !important;
                    height: 100% !important;
                    object-fit: cover !important;
                    border-radius: 14px !important;
                }

                /* Mobile Footer: Stacked layout so Title & Subtitle get full width and NEVER get cut off */
                #<?php echo esc_attr($id); ?> .dakhl-ss-footer {
                    flex-direction: column !important;
                    align-items: stretch !important;
                    gap: 5px !important;
                    padding: 0 2px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ss-info {
                    width: 100% !important;
                    display: flex !important;
                    flex-direction: column !important;
                    align-items: flex-start !important;
                    gap: 2px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ss-title {
                    font-size: 13.5px;
                    margin: 0 !important;
                    line-height: 1.35 !important;
                    white-space: normal !important;
                    text-overflow: unset !important;
                    overflow: visible !important;
                    width: 100% !important;
                    word-break: normal !important;
                    overflow-wrap: break-word !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ss-subtitle {
                    font-size: 11.5px;
                    margin: 0 !important;
                    line-height: 1.35 !important;
                    white-space: normal !important;
                    text-overflow: unset !important;
                    overflow: visible !important;
                    width: 100% !important;
                    word-break: normal !important;
                    overflow-wrap: break-word !important;
                }

                /* Buttons on Mobile: full width */
                #<?php echo esc_attr($id); ?> .dakhl-ss-btn {
                    width: 100% !important;
                    box-sizing: border-box !important;
                    box-shadow: none !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ss-btn--pill {
                    width: 100% !important;
                    display: flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    padding: 7px 10px !important;
                    gap: 4px !important;
                    margin-top: 2px !important;
                    font-size: 11.5px !important;
                    box-sizing: border-box !important;
                    box-shadow: none !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ss-btn--pill svg {
                    width: 11px !important;
                    height: 11px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ss-btn--icon {
                    width: 100% !important;
                    height: 30px !important;
                    box-shadow: none !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ss-btn--icon svg {
                    width: 12px !important;
                    height: 12px !important;
                }

                /* Compact Badge on Mobile */
                #<?php echo esc_attr($id); ?> .dakhl-ss-badge {
                    top: 6px !important;
                    right: 6px !important;
                    padding: 2.5px 7px !important;
                    font-size: 10px !important;
                }

                /* Header on Mobile */
                #<?php echo esc_attr($id); ?> .dakhl-ss-header {
                    padding: 0 15px;
                    margin-bottom: 12px;
                }
            }
        </style>

        <div class="<?php echo esc_attr(implode(' ', $wrap_classes)); ?>" id="<?php echo esc_attr($id); ?>">
            
            <!-- Optional Header -->
            <?php if (!empty($settings['show_header']) && $settings['show_header'] === 'yes'): ?>
                <div class="dakhl-ss-header">
                    <div class="dakhl-ss-header-start">
                        <?php if (!empty($settings['header_badge'])): ?>
                            <span class="dakhl-ss-header-badge"><?php echo esc_html($settings['header_badge']); ?></span>
                        <?php endif; ?>
                        <?php if (!empty($settings['header_title'])): ?>
                            <h3 class="dakhl-ss-header-title"><?php echo esc_html($settings['header_title']); ?></h3>
                        <?php endif; ?>
                        <?php if (!empty($settings['header_subtitle'])): ?>
                            <p class="dakhl-ss-header-subtitle"><?php echo esc_html($settings['header_subtitle']); ?></p>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($settings['show_see_all']) && $settings['show_see_all'] === 'yes' && !empty($settings['see_all_text'])): 
                        $see_all_url = !empty($settings['see_all_link']['url']) ? $settings['see_all_link']['url'] : '#';
                        $see_all_target = !empty($settings['see_all_link']['is_external']) ? ' target="_blank"' : '';
                        $see_all_nofollow = !empty($settings['see_all_link']['nofollow']) ? ' rel="nofollow"' : '';
                    ?>
                        <a href="<?php echo esc_url($see_all_url); ?>" class="dakhl-ss-see-all"<?php echo $see_all_target . $see_all_nofollow; ?>>
                            <span><?php echo esc_html($settings['see_all_text']); ?></span>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <?php if ($is_carousel): ?>
                <!-- Carousel Mode -->
                <div class="swiper swiper-container dakhl-ss-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                    <div class="swiper-wrapper">
                        <?php foreach ($items as $index => $item): 
                            $img_url = !empty($item['image']['url']) ? $item['image']['url'] : Utils::get_placeholder_image_src();
                            $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '#';
                            $title = !empty($item['title']) ? $item['title'] : '';
                            $subtitle = !empty($item['subtitle']) ? $item['subtitle'] : '';
                            $badge_text = !empty($item['badge_text']) ? $item['badge_text'] : '';
                            $btn_text = !empty($item['btn_text']) ? $item['btn_text'] : __('مشاهده و خرید', 'dakhl');
                            $target = !empty($item['link']['is_external']) ? ' target="_blank"' : '';
                            $nofollow = !empty($item['link']['nofollow']) ? ' rel="nofollow"' : '';
                        ?>
                            <div class="swiper-slide">
                                <a href="<?php echo esc_url($link_url); ?>" class="dakhl-ss-card elementor-repeater-item-<?php echo esc_attr($item['_id'] ?? $index); ?>"<?php echo $target . $nofollow; ?>>
                                    <div class="dakhl-ss-img-wrap">
                                        <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($title); ?>" width="400" height="400" loading="lazy" decoding="async">
                                        <?php if (!empty($badge_text)): ?>
                                            <span class="dakhl-ss-badge"><?php echo esc_html($badge_text); ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="dakhl-ss-footer">
                                        <div class="dakhl-ss-info">
                                            <?php if (!empty($title)): ?>
                                                <h4 class="dakhl-ss-title"><?php echo esc_html($title); ?></h4>
                                            <?php endif; ?>
                                            <?php if (!empty($subtitle)): ?>
                                                <span class="dakhl-ss-subtitle"><?php echo esc_html($subtitle); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <?php if ($settings['show_btn'] === 'yes'): ?>
                                            <?php if ($btn_style === 'icon_round'): ?>
                                                <span class="dakhl-ss-btn dakhl-ss-btn--icon" title="<?php echo esc_attr($btn_text); ?>">
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M15 18l-6-6 6-6"/>
                                                    </svg>
                                                </span>
                                            <?php elseif (!empty($btn_text)): ?>
                                                <span class="dakhl-ss-btn dakhl-ss-btn--pill">
                                                    <span><?php echo esc_html($btn_text); ?></span>
                                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                        <path d="M15 18l-6-6 6-6"/>
                                                    </svg>
                                                </span>
                                            <?php endif; ?>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <?php if ($show_nav): ?>
                    <div class="dakhl-ss-nav dakhl-ss-prev"><?php echo $icon_svg; ?></div>
                    <div class="dakhl-ss-nav dakhl-ss-next"><?php echo $icon_svg; ?></div>
                <?php endif; ?>

            <?php else: ?>
                <!-- Grid Mode -->
                <div class="dakhl-ss-grid">
                    <?php foreach ($items as $index => $item): 
                        $img_url = !empty($item['image']['url']) ? $item['image']['url'] : Utils::get_placeholder_image_src();
                        $link_url = !empty($item['link']['url']) ? $item['link']['url'] : '#';
                        $title = !empty($item['title']) ? $item['title'] : '';
                        $subtitle = !empty($item['subtitle']) ? $item['subtitle'] : '';
                        $badge_text = !empty($item['badge_text']) ? $item['badge_text'] : '';
                        $btn_text = !empty($item['btn_text']) ? $item['btn_text'] : __('مشاهده و خرید', 'dakhl');
                        $target = !empty($item['link']['is_external']) ? ' target="_blank"' : '';
                        $nofollow = !empty($item['link']['nofollow']) ? ' rel="nofollow"' : '';
                    ?>
                        <a href="<?php echo esc_url($link_url); ?>" class="dakhl-ss-card elementor-repeater-item-<?php echo esc_attr($item['_id'] ?? $index); ?>"<?php echo $target . $nofollow; ?>>
                            <div class="dakhl-ss-img-wrap">
                                <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($title); ?>" width="400" height="400" loading="lazy" decoding="async">
                                <?php if (!empty($badge_text)): ?>
                                    <span class="dakhl-ss-badge"><?php echo esc_html($badge_text); ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="dakhl-ss-footer">
                                <div class="dakhl-ss-info">
                                    <?php if (!empty($title)): ?>
                                        <h4 class="dakhl-ss-title"><?php echo esc_html($title); ?></h4>
                                    <?php endif; ?>
                                    <?php if (!empty($subtitle)): ?>
                                        <span class="dakhl-ss-subtitle"><?php echo esc_html($subtitle); ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php if ($settings['show_btn'] === 'yes'): ?>
                                    <?php if ($btn_style === 'icon_round'): ?>
                                        <span class="dakhl-ss-btn dakhl-ss-btn--icon" title="<?php echo esc_attr($btn_text); ?>">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M15 18l-6-6 6-6"/>
                                            </svg>
                                        </span>
                                    <?php elseif (!empty($btn_text)): ?>
                                        <span class="dakhl-ss-btn dakhl-ss-btn--pill">
                                            <span><?php echo esc_html($btn_text); ?></span>
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                                <path d="M15 18l-6-6 6-6"/>
                                            </svg>
                                        </span>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

        </div>

        <?php if ($is_carousel): ?>
        <script>
        (function() {
            var initSquareShowcase = function() {
                var $wrapper = jQuery('#<?php echo esc_js($id); ?>');
                if (!$wrapper.length) return;

                var $swiperContainer = $wrapper.find('.dakhl-ss-swiper');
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
            };

            var runInit = function() {
                var attempts = 0;
                var tryInit = function() {
                    if (typeof Swiper !== 'undefined') {
                        initSquareShowcase();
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
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-square-showcase.default', function() {
                    runInit();
                });
            }
        })();
        </script>
        <?php endif; ?>
        <?php
    }
}
