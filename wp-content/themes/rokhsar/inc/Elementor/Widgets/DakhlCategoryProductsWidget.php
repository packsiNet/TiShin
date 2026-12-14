<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Utils;
use WP_Query;

if (!defined('ABSPATH')) {
    exit;
}

class DakhlCategoryProductsWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-category-products';
    }

    public function get_title() {
        return __('کاروسل محصول دسکتاپ', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-products';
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

    /**
     * Get WooCommerce Categories for Select
     */
    private function get_product_categories() {
        $options = ['' => __('— همه دسته‌بندی‌ها —', 'dakhl')];
        if (taxonomy_exists('product_cat')) {
            $categories = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => false,
            ]);
            if (!is_wp_error($categories) && !empty($categories)) {
                foreach ($categories as $category) {
                    $options[$category->term_id] = $category->name . ' (' . $category->count . ')';
                }
            }
        }
        return $options;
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
                'default'     => __('محصولات ترند', 'dakhl'),
                'placeholder' => __('مثلاً: محصولات ترند یا پرفروش‌های هفته', 'dakhl'),
                'label_block' => true,
            ]
        );

        $this->add_control(
            'header_subtitle',
            [
                'label'       => __('توضیحات زیر عنوان (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('توضیح کوتاه در صورت تمایل', 'dakhl'),
                'label_block' => true,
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
            ]
        );

        $this->add_control(
            'see_all_text',
            [
                'label'       => __('متن لینک مشاهده همه', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('مشاهده همه', 'dakhl'),
                'condition'   => [
                    'show_see_all' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'see_all_type',
            [
                'label'     => __('نوع لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'auto'   => __('لینک خودکار به صفحه دسته‌بندی انتخابی', 'dakhl'),
                    'custom' => __('لینک دلخواه دستی', 'dakhl'),
                ],
                'default'   => 'auto',
                'condition' => [
                    'show_see_all' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'see_all_custom_link',
            [
                'label'       => __('آدرس لینک دلخواه', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/shop',
                'default'     => [
                    'url' => '#',
                ],
                'condition'   => [
                    'show_see_all' => 'yes',
                    'see_all_type' => 'custom',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: PRODUCT QUERY ==================== //
        $this->start_controls_section(
            'section_query',
            [
                'label' => __('فیلتر محصولات و دسته‌بندی', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'product_cat',
            [
                'label'       => __('انتخاب دسته‌بندی ووکامرس', 'dakhl'),
                'type'        => Controls_Manager::SELECT,
                'options'     => $this->get_product_categories(),
                'default'     => '',
                'label_block' => true,
            ]
        );

        $this->add_control(
            'product_source',
            [
                'label'   => __('نوع محصولات', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'latest'       => __('جدیدترین محصولات', 'dakhl'),
                    'on_sale'      => __('محصولات تخفیف‌دار (حراج)', 'dakhl'),
                    'featured'     => __('محصولات ویژه (ستاره‌دار)', 'dakhl'),
                    'best_selling' => __('پرفروش‌ترین محصولات', 'dakhl'),
                    'top_rated'    => __('محبوب‌ترین محصولات (امتیاز بالا)', 'dakhl'),
                    'custom'       => __('مرتب‌سازی دلخواه (پیشرفته)', 'dakhl'),
                ],
                'default' => 'latest',
            ]
        );

        $this->add_control(
            'orderby',
            [
                'label'     => __('مرتب‌سازی بر اساس', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'date'       => __('تاریخ انتشار', 'dakhl'),
                    'price'      => __('قیمت (ارزان‌ترین)', 'dakhl'),
                    'price_desc' => __('قیمت (گران‌ترین)', 'dakhl'),
                    'rand'       => __('تصادفی', 'dakhl'),
                    'title'      => __('عنوان محصول', 'dakhl'),
                    'menu_order' => __('ترتیب سفارشی منو', 'dakhl'),
                ],
                'default'   => 'date',
                'condition' => [
                    'product_source' => 'custom',
                ],
            ]
        );

        $this->add_control(
            'order',
            [
                'label'     => __('جهت مرتب‌سازی', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'DESC' => __('نزولی (DESC)', 'dakhl'),
                    'ASC'  => __('صعودی (ASC)', 'dakhl'),
                ],
                'default'   => 'DESC',
                'condition' => [
                    'product_source' => 'custom',
                ],
            ]
        );

        $this->add_control(
            'product_count',
            [
                'label'   => __('تعداد محصولات برای نمایش', 'dakhl'),
                'type'    => Controls_Manager::NUMBER,
                'min'     => 1,
                'max'     => 50,
                'default' => 10,
            ]
        );

        $this->add_control(
            'hide_out_of_stock',
            [
                'label'        => __('مخفی‌سازی محصولات ناموجود', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: LAST SLIDE (SHOW ALL) ==================== //
        $this->start_controls_section(
            'section_last_slide',
            [
                'label' => __('کارت «مشاهده همه» در انتهای اسلایدر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_last_slide',
            [
                'label'        => __('نمایش کارت انتهایی مشاهده همه', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'last_slide_title',
            [
                'label'     => __('عنوان کارت', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده همه', 'dakhl'),
                'condition' => [
                    'show_last_slide' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'last_slide_subtitle',
            [
                'label'     => __('زیرعنوان کارت', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('محصولات بیشتر این دسته', 'dakhl'),
                'condition' => [
                    'show_last_slide' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'last_slide_custom_link',
            [
                'label'       => __('لینک اختصاصی (در صورت خالی بودن خودکار تعیین می‌شود)', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://your-site.com/shop',
                'condition'   => [
                    'show_last_slide' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT: CAROUSEL SETTINGS ==================== //
        $this->start_controls_section(
            'section_carousel_settings',
            [
                'label' => __('تنظیمات کاروسل و اسلایدر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'free_mode',
            [
                'label'        => __('اسکرول آزاد و پیوسته (بدون توقف دانه دانه)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('حرکت آزاد، روان و طبیعی مشابه اسکرول عادی صفحات وب و اپلیکیشن‌ها، بدون قفل شدن تکی روی هر کارت.', 'dakhl'),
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
                    'size' => 4.2,
                ],
                'tablet_default' => [
                    'size' => 3,
                ],
                'mobile_default' => [
                    'size' => 2,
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
                    'size' => 8,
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

        // ==================== CONTENT: CARD TOGGLES ==================== //
        $this->start_controls_section(
            'section_card_elements',
            [
                'label' => __('اجزای کارت محصول', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_brand',
            [
                'label'        => __('نمایش برند / دسته‌بندی', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_discount_badge',
            [
                'label'        => __('نمایش درصد تخفیف', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_regular_price',
            [
                'label'        => __('نمایش قیمت خط‌خورده قبل از تخفیف', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'enable_secondary_image',
            [
                'label'        => __('تعویض نرم به تصویر دوم در هاور', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('در صورت وجود عکس دوم در گالری محصول، با قرار گرفتن ماوس تصویر دوم به نرمی ظاهر می‌شود.', 'dakhl'),
            ]
        );

        $this->end_controls_section();

        // ==================== CONTENT SECTION: MOBILE LAYOUT & EDGE BLEED ==================== //
        $this->start_controls_section(
            'section_mobile_layout',
            [
                'label' => __('تنظیمات نمایش موبایل و نفوذ به لبه', 'dakhl'),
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
                'render_type'  => 'template',
                'description'  => __('حذف فاصله‌های خالی چپ و راست کانتینر برای نفوذ کامل کاروسل به لبه‌ها در موبایل.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'edge_margin_bleed',
            [
                'label'          => __('میزان نفوذ به لبه‌ها (px)', 'dakhl'),
                'type'           => Controls_Manager::SLIDER,
                'range'          => [
                    'px' => [
                        'min' => 0,
                        'max' => 60,
                    ],
                ],
                'default'        => [
                    'size' => 0,
                ],
                'tablet_default' => [
                    'size' => 0,
                ],
                'mobile_default' => [
                    'size' => 15,
                ],
                'selectors'      => [
                    '{{WRAPPER}}' => '--cp-bleed: {{SIZE}}{{UNIT}} !important; margin-left: calc(-1 * {{SIZE}}{{UNIT}}) !important; margin-right: calc(-1 * {{SIZE}}{{UNIT}}) !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important; max-width: unset !important;',
                    '{{WRAPPER}} .dakhl-cat-products-box' => 'width: 100% !important; max-width: 100% !important; margin-left: 0 !important; margin-right: 0 !important;',
                    '{{WRAPPER}} .dakhl-cp-header' => 'width: 100% !important; box-sizing: border-box !important; padding-left: 2px !important; padding-right: 2px !important;',
                    '{{WRAPPER}} .dakhl-cp-swiper' => 'width: 100% !important; box-sizing: border-box !important; padding-left: 2px !important; padding-right: 2px !important;',
                ],
                'render_type'    => 'template',
                'condition'      => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: HEADER ==================== //
        $this->start_controls_section(
            'style_header_section',
            [
                'label' => __('استایل سربرگ', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان اصلی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#18181b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-cp-title',
            ]
        );

        $this->add_control(
            'subtitle_color',
            [
                'label'     => __('رنگ زیرعنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#71717a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-subtitle' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'subtitle_typography',
                'label'    => __('تایپوگرافی زیرعنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-cp-subtitle',
            ]
        );

        $this->add_control(
            'see_all_color',
            [
                'label'     => __('رنگ لینک «مشاهده همه»', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-see-all' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'see_all_hover_color',
            [
                'label'     => __('رنگ هاور لینک مشاهده همه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#be185d',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-see-all:hover' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'see_all_typography',
                'label'    => __('تایپوگرافی مشاهده همه', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-cp-see-all',
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: PRODUCT CARD ==================== //
        $this->start_controls_section(
            'style_card_section',
            [
                'label' => __('استایل کارت محصول (مینیمال و گوگولی)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_bg_color',
            [
                'label'     => __('پس‌زمینه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-card' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_img_max_height',
            [
                'label'      => __('حداکثر ارتفاع تصویر محصول (اختیاری)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => [
                        'min' => 100,
                        'max' => 400,
                    ],
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-cp-card-img' => 'max-height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'card_border_radius',
            [
                'label'     => __('انحنای گوشه کارت (Border Radius)', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 0,
                        'max' => 35,
                    ],
                ],
                'default'   => [
                    'size' => 16,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-card, {{WRAPPER}} .dakhl-cp-see-all-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('حاشیه دور کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-cp-card, {{WRAPPER}} .dakhl-cp-see-all-card',
                'fields_options' => [
                    'border' => [
                        'default' => 'solid',
                    ],
                    'width' => [
                        'default' => [
                            'top'      => '1',
                            'right'    => '1',
                            'bottom'   => '1',
                            'left'     => '1',
                            'isLinked' => true,
                        ],
                    ],
                    'color' => [
                        'default' => '#f1f5f9',
                    ],
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_shadow',
                'label'    => __('سایه کارت (Normal)', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-cp-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_shadow_hover',
                'label'    => __('سایه در حالت هاور (Hover)', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-cp-card:hover',
            ]
        );

        $this->add_responsive_control(
            'card_padding',
            [
                'label'      => __('فاصله داخلی متن و قیمت (Padding)', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'default'    => [
                    'top'      => 8,
                    'right'    => 6,
                    'bottom'   => 10,
                    'left'     => 6,
                    'unit'     => 'px',
                    'isLinked' => false,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-cp-card-body' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: TYPOGRAPHY & ELEMENTS ==================== //
        $this->start_controls_section(
            'style_elements_section',
            [
                'label' => __('استایل متون، قیمت و نشان تخفیف', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        // Brand
        $this->add_control(
            'brand_heading',
            [
                'label'     => __('برند / دسته‌بندی', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'condition' => [
                    'show_brand' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'brand_color',
            [
                'label'     => __('رنگ متن برند', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#9ca3af',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-brand' => 'color: {{VALUE}} !important;',
                ],
                'condition' => [
                    'show_brand' => 'yes',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'brand_typography',
                'label'     => __('تایپوگرافی برند', 'dakhl'),
                'selector'  => '{{WRAPPER}} .dakhl-cp-brand',
                'condition' => [
                    'show_brand' => 'yes',
                ],
            ]
        );

        // Product Title
        $this->add_control(
            'prod_title_heading',
            [
                'label'     => __('عنوان محصول', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'prod_title_color',
            [
                'label'     => __('رنگ عنوان محصول', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1f2937',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-prod-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'prod_title_typography',
                'label'    => __('تایپوگرافی عنوان محصول', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-cp-prod-title',
            ]
        );

        // Price
        $this->add_control(
            'price_heading',
            [
                'label'     => __('قیمت و تخفیف', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'price_color',
            [
                'label'     => __('رنگ قیمت اصلی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#111827',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-final-num, {{WRAPPER}} .dakhl-cp-price-val' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'price_typography',
                'label'    => __('تایپوگرافی قیمت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-cp-final-num, {{WRAPPER}} .dakhl-cp-price-val',
            ]
        );

        $this->add_control(
            'regular_price_color',
            [
                'label'     => __('رنگ قیمت قبل از تخفیف (خط خورده)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#9ca3af',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-regular-price' => 'color: {{VALUE}} !important;',
                ],
                'condition' => [
                    'show_regular_price' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'discount_badge_bg',
            [
                'label'     => __('رنگ پس‌زمینه نشان تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-badge, {{WRAPPER}} .dakhl-cp-discount-badge' => 'background-color: {{VALUE}} !important;',
                ],
                'condition' => [
                    'show_discount_badge' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'discount_badge_color',
            [
                'label'     => __('رنگ متن نشان تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-badge, {{WRAPPER}} .dakhl-cp-discount-badge' => 'color: {{VALUE}} !important;',
                ],
                'condition' => [
                    'show_discount_badge' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'toman_badge_heading',
            [
                'label'     => __('بج اختصاصی تومان SVG', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_responsive_control(
            'toman_svg_size',
            [
                'label'     => __('اندازه نماد تومان (SVG)', 'dakhl'),
                'type'      => Controls_Manager::SLIDER,
                'range'     => [
                    'px' => [
                        'min' => 12,
                        'max' => 40,
                    ],
                ],
                'default'   => [
                    'size' => 21,
                ],
                'tablet_default' => [
                    'size' => 19,
                ],
                'mobile_default' => [
                    'size' => 17,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-toman-badge svg, {{WRAPPER}} .dakhl-cp-card svg.dakhl-toman-svg, {{WRAPPER}} .dakhl-cp-card .dakhl-toman-svg-badge svg' => 'width: {{SIZE}}{{UNIT}} !important; height: auto !important;',
                ],
            ]
        );

        $this->add_control(
            'toman_svg_color',
            [
                'label'     => __('رنگ نماد تومان SVG', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-toman-badge svg path, {{WRAPPER}} .dakhl-cp-card svg.dakhl-toman-svg path' => 'fill: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // ==================== STYLE: NAVIGATION BUTTONS ==================== //
        $this->start_controls_section(
            'style_nav_section',
            [
                'label'     => __('استایل دکمه‌های ناوبری فلش', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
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
                    '{{WRAPPER}} .dakhl-cp-nav svg, {{WRAPPER}} .dakhl-cp-nav svg *' => 'fill: {{VALUE}} !important; color: {{VALUE}} !important; stroke: {{VALUE}} !important; filter: none !important;',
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
                    '{{WRAPPER}} .dakhl-cp-nav' => 'background-color: {{VALUE}} !important;',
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
                    '{{WRAPPER}} .dakhl-cp-nav:hover svg, {{WRAPPER}} .dakhl-cp-nav:hover svg *' => 'fill: {{VALUE}} !important; color: {{VALUE}} !important; stroke: {{VALUE}} !important; filter: none !important;',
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
                    '{{WRAPPER}} .dakhl-cp-nav:hover' => 'background-color: {{VALUE}} !important;',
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
                    'size' => 40,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-cp-nav' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Query Products
     */
    private function get_query_products($settings) {
        $args = [
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => !empty($settings['product_count']) ? intval($settings['product_count']) : 10,
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => false,
        ];

        // Hide out of stock
        if (isset($settings['hide_out_of_stock']) && $settings['hide_out_of_stock'] === 'yes') {
            $args['meta_query'][] = [
                'key'     => '_stock_status',
                'value'   => 'outofstock',
                'compare' => '!=',
            ];
        }

        // Category filter
        if (!empty($settings['product_cat'])) {
            $args['tax_query'][] = [
                'taxonomy' => 'product_cat',
                'field'    => 'term_id',
                'terms'    => [intval($settings['product_cat'])],
            ];
        }

        // Source / Ordering
        $source = !empty($settings['product_source']) ? $settings['product_source'] : 'latest';

        switch ($source) {
            case 'on_sale':
                $args['post__in'] = array_merge([0], wc_get_product_ids_on_sale());
                $args['orderby'] = 'date';
                $args['order'] = 'DESC';
                break;
            case 'featured':
                $args['tax_query'][] = [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'name',
                    'terms'    => 'featured',
                ];
                $args['orderby'] = 'date';
                $args['order'] = 'DESC';
                break;
            case 'best_selling':
                $args['meta_key'] = 'total_sales';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'top_rated':
                $args['meta_key'] = '_wc_average_rating';
                $args['orderby']  = 'meta_value_num';
                $args['order']    = 'DESC';
                break;
            case 'custom':
                $orderby = !empty($settings['orderby']) ? $settings['orderby'] : 'date';
                $order = !empty($settings['order']) ? $settings['order'] : 'DESC';
                if ($orderby === 'price') {
                    $args['meta_key'] = '_price';
                    $args['orderby']  = 'meta_value_num';
                    $args['order']    = 'ASC';
                } elseif ($orderby === 'price_desc') {
                    $args['meta_key'] = '_price';
                    $args['orderby']  = 'meta_value_num';
                    $args['order']    = 'DESC';
                } else {
                    $args['orderby'] = $orderby;
                    $args['order']   = $order;
                }
                break;
            case 'latest':
            default:
                $args['orderby'] = 'date';
                $args['order']   = 'DESC';
                break;
        }

        return new WP_Query($args);
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if (!class_exists('WooCommerce')) {
            echo '<p>' . __('ووکامرس فعال نیست.', 'dakhl') . '</p>';
            return;
        }

        $id = 'dakhl-cat-products-' . $this->get_id();
        $query = $this->get_query_products($settings);
        $show_nav = isset($settings['show_navigation']) && $settings['show_navigation'] === 'yes';

        // Extract up to 3 product thumbnail images for the scattered "See More" cards
        $preview_images = [];
        if ($query && $query->have_posts()) {
            foreach ($query->posts as $qp) {
                $img_id = get_post_thumbnail_id($qp->ID);
                if ($img_id) {
                    $img_src = wp_get_attachment_image_url($img_id, 'woocommerce_thumbnail');
                    if ($img_src && !in_array($img_src, $preview_images)) {
                        $preview_images[] = $img_src;
                    }
                }
                if (count($preview_images) >= 3) break;
            }
        }
        $placeholder_img = function_exists('wc_placeholder_img_src') ? wc_placeholder_img_src('woocommerce_thumbnail') : '';
        if (empty($preview_images)) {
            $preview_images = [$placeholder_img, $placeholder_img, $placeholder_img];
        } else {
            while (count($preview_images) < 3) {
                $preview_images[] = $preview_images[0];
            }
        }

        // View All URL resolution
        $see_all_url = '#';
        if ($settings['show_see_all'] === 'yes') {
            if ($settings['see_all_type'] === 'custom' && !empty($settings['see_all_custom_link']['url'])) {
                $see_all_url = $settings['see_all_custom_link']['url'];
            } elseif (!empty($settings['product_cat'])) {
                $cat_link = get_term_link(intval($settings['product_cat']), 'product_cat');
                if (!is_wp_error($cat_link)) {
                    $see_all_url = $cat_link;
                }
            } else {
                $see_all_url = wc_get_page_permalink('shop');
            }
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
        $slides_mobile = !empty($settings['slides_to_show_mobile']['size']) ? floatval($settings['slides_to_show_mobile']['size']) : 1.5;

        $is_free_mode = (!isset($settings['free_mode']) || $settings['free_mode'] === 'yes');

        $swiper_settings = [
            'slidesPerView'            => $slides_mobile,
            'spaceBetween'             => $space_between,
            'speed'                    => 450,
            'observer'                 => true,
            'observeParents'           => true,
            'watchOverflow'            => true,
            'grabCursor'               => true,
            'simulateTouch'            => true,
            'allowTouchMove'           => true,
            'preventClicks'            => true,
            'preventClicksPropagation' => true,
            'touchRatio'               => 1,
            'resistance'               => true,
            'resistanceRatio'          => 0.85,
            'breakpoints'              => [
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

        if ($is_free_mode) {
            $swiper_settings['freeMode'] = [
                'enabled'               => true,
                'sticky'                => false,
                'momentum'              => true,
                'momentumBounce'        => true,
                'momentumRatio'         => 1,
                'momentumBounceRatio'   => 1,
                'momentumVelocityRatio' => 1,
            ];
            $swiper_settings['freeModeMomentum']       = true;
            $swiper_settings['freeModeMomentumBounce'] = true;
            $swiper_settings['freeModeSticky']         = false;
            $swiper_settings['mousewheel'] = [
                'forceToAxis'    => true,
                'releaseOnEdges' => true,
                'sensitivity'    => 1,
            ];
        }

        if ($show_nav) {
            $swiper_settings['navigation'] = [
                'nextEl' => '#' . $id . ' .dakhl-cp-next',
                'prevEl' => '#' . $id . ' .dakhl-cp-prev',
            ];
        }

        if ($settings['autoplay'] === 'yes') {
            $swiper_settings['autoplay'] = [
                'delay'                => absint($settings['autoplay_speed']),
                'disableOnInteraction' => false,
                'pauseOnMouseEnter'    => true,
            ];
        }

        $enable_secondary_image = isset($settings['enable_secondary_image']) && $settings['enable_secondary_image'] === 'yes';
        $is_edge_to_edge = !empty($settings['edge_to_edge']) && $settings['edge_to_edge'] === 'yes';
        if ($is_edge_to_edge) {
            $this->add_render_attribute('_wrapper', 'class', 'is-edge-to-edge');
        }
        $bleed_mobile = 15;
        if (isset($settings['edge_margin_bleed_mobile']['size']) && $settings['edge_margin_bleed_mobile']['size'] !== '') {
            $bleed_mobile = intval($settings['edge_margin_bleed_mobile']['size']);
        } elseif (isset($settings['edge_margin_bleed']['size']) && $settings['edge_margin_bleed']['size'] !== '') {
            $bleed_mobile = intval($settings['edge_margin_bleed']['size']);
        }
        ?>

        <style>
            #<?php echo esc_attr($id); ?>.dakhl-cat-products-box {
                position: relative;
                width: 100%;
                box-sizing: border-box;
                direction: rtl;
                margin: 24px 0;
            }

            /* Header Styling */
            #<?php echo esc_attr($id); ?> .dakhl-cp-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 16px;
                margin-bottom: 20px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-title-wrap {
                display: flex;
                flex-direction: column;
                gap: 4px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-title-line {
                display: flex;
                align-items: center;
                gap: 10px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-title-accent {
                width: 4px;
                height: 22px;
                background: linear-gradient(180deg, var(--dakhl-primary, #0284c7) 0%, var(--dakhl-secondary, #0369a1) 100%);
                border-radius: 999px;
                display: inline-block;
                flex-shrink: 0;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-title {
                font-size: 22px;
                font-weight: 850;
                color: #0f172a;
                margin: 0;
                letter-spacing: -0.5px;
                line-height: 1.3;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-subtitle {
                font-size: 13px;
                color: #64748b;
                margin: 0 14px 0 0;
                font-weight: 500;
                line-height: 1.4;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-see-all {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                color: var(--dakhl-primary, #0284c7);
                font-size: 13.5px;
                font-weight: 700;
                text-decoration: none;
                padding: 7px 16px;
                background: rgba(2, 132, 199, 0.05);
                border: 1px solid rgba(2, 132, 199, 0.15);
                border-radius: 999px;
                transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
                white-space: nowrap;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-see-all:hover {
                background: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                border-color: var(--dakhl-primary, #0284c7);
                transform: translateX(-3px);
                box-shadow: 0 4px 16px rgba(2, 132, 199, 0.28);
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-see-all-arrow {
                width: 14px;
                height: 14px;
                stroke-width: 2.4;
                transition: transform 0.3s ease;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-see-all:hover .dakhl-cp-see-all-arrow {
                transform: translateX(-3px);
            }

            /* Carousel Area */
            #<?php echo esc_attr($id); ?> .dakhl-cp-carousel-area {
                position: relative;
                width: 100%;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-swiper {
                width: 100%;
                overflow: hidden;
                padding: 10px 2px 16px 2px;
                touch-action: pan-y pinch-zoom;
                -webkit-overflow-scrolling: touch;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-swiper .swiper-wrapper {
                will-change: transform;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-swiper .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
                transition: opacity 0.3s ease;
            }

            /* --- ULTRA-MODERN INSET STAGE PRODUCT CARD --- */
            #<?php echo esc_attr($id); ?> .dakhl-cp-card {
                background: #ffffff !important;
                border: 1px solid rgba(226, 232, 240, 0.8) !important;
                border-radius: 22px !important;
                padding: 10px 10px 14px 10px !important;
                display: flex !important;
                flex-direction: column !important;
                width: 100% !important;
                height: 100% !important;
                box-sizing: border-box !important;
                position: relative !important;
                box-shadow: 0 3px 12px rgba(15, 23, 42, 0.03) !important;
                transition: transform 0.35s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.35s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.35s ease !important;
                text-decoration: none !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-card:hover {
                transform: translateY(-6px) !important;
                box-shadow: 0 16px 36px -6px rgba(15, 23, 42, 0.09), 0 0 0 1px rgba(226, 232, 240, 0.9) !important;
                border-color: rgba(203, 213, 225, 0.9) !important;
            }

            /* Section 1: Inset Image Stage */
            #<?php echo esc_attr($id); ?> .dakhl-cp-card-img {
                width: 100% !important;
                aspect-ratio: 1 / 1 !important;
                position: relative !important;
                overflow: hidden !important;
                border-radius: 16px !important;
                background: #f8fafc !important;
                margin: 0 !important;
                padding: 0 !important;
                display: block !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-img-anchor {
                display: block !important;
                width: 100% !important;
                height: 100% !important;
                position: relative !important;
                overflow: hidden !important;
                text-decoration: none !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-main-img {
                position: absolute !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                display: block !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                transition: transform 0.5s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.4s ease !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-sec-img {
                position: absolute !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                object-fit: cover !important;
                display: block !important;
                opacity: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                border: none !important;
                transition: transform 0.5s cubic-bezier(0.16, 1, 0.3, 1), opacity 0.4s ease !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-card:hover .dakhl-cp-main-img {
                transform: scale(1.06) !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-card.has-sec-img:hover .dakhl-cp-main-img {
                opacity: 0 !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-card.has-sec-img:hover .dakhl-cp-sec-img {
                opacity: 1 !important;
                transform: scale(1.06) !important;
            }

            /* Floating Discount Pill */
            #<?php echo esc_attr($id); ?> .dakhl-cp-discount-pill {
                position: absolute !important;
                top: 8px !important;
                right: 8px !important;
                z-index: 3 !important;
                background: linear-gradient(135deg, var(--dakhl-primary, #0284c7) 0%, var(--dakhl-secondary, #0369a1) 100%) !important;
                color: #ffffff !important;
                border-radius: 999px !important;
                padding: 3px 8px !important;
                font-size: 11px !important;
                font-weight: 800 !important;
                line-height: 1.2 !important;
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                box-shadow: 0 4px 10px rgba(0, 0, 0, 0.15) !important;
                letter-spacing: -0.2px !important;
            }

            /* Section 2: Card Body */
            #<?php echo esc_attr($id); ?> .dakhl-cp-card-body {
                display: flex !important;
                flex-direction: column !important;
                flex: 1 1 auto !important;
                padding: 10px 4px 2px 4px !important;
                box-sizing: border-box !important;
                text-align: right !important;
                width: 100% !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-brand {
                margin-bottom: 5px !important;
                text-align: right !important;
                line-height: 1.2 !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-brand span {
                color: #94a3b8 !important;
                font-size: 11px !important;
                font-weight: 600 !important;
                white-space: nowrap !important;
                overflow: hidden !important;
                text-overflow: ellipsis !important;
                display: block !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-prod-title {
                font-size: 13.5px !important;
                font-weight: 700 !important;
                color: #1e293b !important;
                line-height: 1.55 !important;
                margin: 0 0 10px 0 !important;
                padding: 0 !important;
                text-align: right !important;
                display: -webkit-box !important;
                -webkit-line-clamp: 2 !important;
                -webkit-box-orient: vertical !important;
                overflow: hidden !important;
                height: 42px !important;
                direction: rtl !important;
                word-break: break-word !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-prod-title a {
                color: inherit !important;
                text-decoration: none !important;
                transition: color 0.2s ease !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-card:hover .dakhl-cp-prod-title a {
                color: #0f172a !important;
            }

            /* Section 3: Prices & Snug Custom Toman SVG (Desktop 21px, Mobile 17px) */
            #<?php echo esc_attr($id); ?> .dakhl-cp-price-wrap {
                margin-top: auto !important;
                display: flex !important;
                flex-direction: column !important;
                gap: 2px !important;
                width: 100% !important;
                direction: rtl !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-price-top {
                display: flex !important;
                align-items: center !important;
                justify-content: flex-end !important;
                width: 100% !important;
                min-height: 18px !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-price-spacer {
                display: block !important;
                min-height: 18px !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-regular-price {
                text-decoration: line-through !important;
                color: #94a3b8 !important;
                font-size: 12px !important;
                font-weight: 500 !important;
                margin: 0 !important;
                padding: 0 !important;
                letter-spacing: -0.2px !important;
                line-height: 1.2 !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-price-bottom {
                display: flex !important;
                align-items: center !important;
                justify-content: flex-end !important;
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-price-snug {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: flex-start !important;
                direction: rtl !important;
                gap: 4px !important;
                margin: 0 !important;
                padding: 0 !important;
                line-height: 1 !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-final-num {
                font-size: 18.5px !important;
                font-weight: 850 !important;
                color: #0f172a !important;
                letter-spacing: -0.4px !important;
                line-height: 1 !important;
                margin: 0 !important;
                padding: 0 !important;
                display: inline-block !important;
            }

            /* Dedicated Dakhl Toman SVG Badge Styling (Snug, Desktop 21px, Mobile 17px) */
            #<?php echo esc_attr($id); ?> .dakhl-cp-toman-badge {
                display: inline-flex !important;
                align-items: center !important;
                justify-content: center !important;
                margin: 0 !important;
                padding: 0 !important;
                line-height: 1 !important;
                vertical-align: middle !important;
                color: inherit !important;
                flex-shrink: 0 !important;
                border: none !important;
                background: none !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-toman-badge svg,
            #<?php echo esc_attr($id); ?> .dakhl-cp-card svg.dakhl-toman-svg {
                width: 21px !important;
                height: auto !important;
                display: inline-block !important;
                vertical-align: middle !important;
                flex-shrink: 0 !important;
                margin: 0 !important;
                padding: 0 !important;
                transition: transform 0.2s ease !important;
            }

            /* Desktop Safety: strictly protect desktop from any bleed */
            @media (min-width: 768px) {
                .elementor-element-<?php echo esc_attr($this->get_id()); ?>,
                #<?php echo esc_attr($id); ?>.is-edge-to-edge,
                #<?php echo esc_attr($id); ?> {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                    width: 100% !important;
                    max-width: 100% !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-header {
                    padding-left: 0 !important;
                    padding-right: 0 !important;
                }
            }

            /* Responsive Mobile Adjustments */
            @media (max-width: 767px) {
                #<?php echo esc_attr($id); ?> .dakhl-cp-header {
                    margin-bottom: 14px !important;
                    gap: 8px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-title-line {
                    gap: 6px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-title-accent {
                    width: 3.5px !important;
                    height: 16px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-title {
                    font-size: 15.5px !important;
                    font-weight: 800 !important;
                    letter-spacing: -0.3px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-subtitle {
                    font-size: 11px !important;
                    margin: 0 8px 0 0 !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-see-all {
                    font-size: 11.5px !important;
                    padding: 4px 10px !important;
                    gap: 4px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-see-all-arrow {
                    width: 12px !important;
                    height: 12px !important;
                    stroke-width: 2.2 !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-card {
                    border-radius: 18px !important;
                    padding: 8px 8px 12px 8px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-card-img {
                    border-radius: 14px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-toman-badge svg,
                #<?php echo esc_attr($id); ?> .dakhl-cp-card svg.dakhl-toman-svg {
                    width: 17px !important;
                    height: auto !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-final-num {
                    font-size: 15px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-nav {
                    display: none !important;
                }
                /* Mobile Edge Bleed */
                <?php if ($is_edge_to_edge): ?>
                .elementor-element-<?php echo esc_attr($this->get_id()); ?>,
                .elementor-element-<?php echo esc_attr($this->get_id()); ?>.is-edge-to-edge {
                    --cp-bleed: <?php echo $bleed_mobile; ?>px;
                    margin-left: calc(-1 * var(--cp-bleed, <?php echo $bleed_mobile; ?>px)) !important;
                    margin-right: calc(-1 * var(--cp-bleed, <?php echo $bleed_mobile; ?>px)) !important;
                    width: calc(100% + (var(--cp-bleed, <?php echo $bleed_mobile; ?>px) * 2)) !important;
                    max-width: unset !important;
                }
                #<?php echo esc_attr($id); ?>.is-edge-to-edge,
                #<?php echo esc_attr($id); ?> {
                    width: 100% !important;
                    max-width: 100% !important;
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-header {
                    padding-left: 2px !important;
                    padding-right: 2px !important;
                    box-sizing: border-box !important;
                    width: 100% !important;
                    display: flex !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-cp-swiper {
                    padding-left: 2px !important;
                    padding-right: 2px !important;
                    box-sizing: border-box !important;
                    width: 100% !important;
                }
                <?php endif; ?>
            }

            /* --- 3 SCATTERED CARDS "SEE MORE" SLIDE (مشاهده بیشتر) --- */
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-slide {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                background: transparent !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card {
                background: transparent !important;
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
                width: 100% !important;
                height: 100% !important;
                display: flex !important;
                flex-direction: column !important;
                align-items: center !important;
                justify-content: center !important;
                text-decoration: none !important;
                box-sizing: border-box !important;
                cursor: pointer !important;
                position: relative !important;
                overflow: visible !important;
                transition: transform 0.3s ease !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card:hover {
                transform: none !important;
                box-shadow: none !important;
                border: none !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-inner {
                width: 100%;
                height: 100%;
                display: flex;
                flex-direction: column;
                align-items: center;
                justify-content: center;
                gap: 22px;
                position: relative;
                box-sizing: border-box;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-deck-stage {
                position: relative;
                width: 140px;
                height: 120px;
                display: flex;
                align-items: center;
                justify-content: center;
                perspective: 1000px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-deck {
                position: relative;
                width: 84px;
                height: 84px;
                transform-style: preserve-3d;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-deck-item {
                position: absolute;
                top: 0;
                left: 0;
                width: 100%;
                height: 100%;
                border-radius: 14px;
                background: #ffffff;
                border: 2.5px solid #ffffff;
                box-shadow: 0 10px 22px rgba(15, 23, 42, 0.12), 0 2px 6px rgba(15, 23, 42, 0.06);
                overflow: hidden;
                box-sizing: border-box;
                opacity: 0;
                transform: translate3d(0, 45px, 0) scale(0.5);
                transition: transform 0.4s cubic-bezier(0.2, 0.8, 0.2, 1), box-shadow 0.4s ease;
                will-change: transform, opacity;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-deck-item img {
                width: 100%;
                height: 100%;
                object-fit: cover;
                display: block;
                border-radius: 11px;
                pointer-events: none;
                user-select: none;
                -webkit-user-drag: none;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-deck-item.is-card-1 {
                z-index: 1;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-deck-item.is-card-2 {
                z-index: 2;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-deck-item.is-card-3 {
                z-index: 3;
                box-shadow: 0 18px 36px rgba(15, 23, 42, 0.2), 0 6px 14px rgba(15, 23, 42, 0.1);
            }

            /* Asymmetric scatter animation like dropped photo cards */
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card.is-fanned .dakhl-ct-deck-item.is-card-1 {
                animation: dakhlCardScatter1 0.5s cubic-bezier(0.25, 1, 0.5, 1) 0s forwards;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card.is-fanned .dakhl-ct-deck-item.is-card-2 {
                animation: dakhlCardScatter2 0.5s cubic-bezier(0.25, 1, 0.5, 1) 0.06s forwards;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card.is-fanned .dakhl-ct-deck-item.is-card-3 {
                animation: dakhlCardScatter3 0.55s cubic-bezier(0.22, 1, 0.36, 1) 0.12s forwards;
            }

            @keyframes dakhlCardScatter1 {
                0% {
                    opacity: 0;
                    transform: translate3d(0, 45px, 0) rotate(10deg) scale(0.45);
                }
                55% {
                    opacity: 1;
                    transform: translate3d(-30px, 7px, 0) rotate(-28deg) scale(0.98);
                }
                80% {
                    transform: translate3d(-22px, 11px, 0) rotate(-20deg) scale(0.93);
                }
                100% {
                    opacity: 1;
                    transform: translate3d(-24px, 10px, 0) rotate(-22deg) scale(0.94);
                }
            }

            @keyframes dakhlCardScatter2 {
                0% {
                    opacity: 0;
                    transform: translate3d(0, 45px, 0) rotate(-10deg) scale(0.45);
                }
                55% {
                    opacity: 1;
                    transform: translate3d(30px, -16px, 0) rotate(20deg) scale(1.0);
                }
                80% {
                    transform: translate3d(22px, -10px, 0) rotate(13deg) scale(0.95);
                }
                100% {
                    opacity: 1;
                    transform: translate3d(24px, -12px, 0) rotate(15deg) scale(0.96);
                }
            }

            @keyframes dakhlCardScatter3 {
                0% {
                    opacity: 0;
                    transform: translate3d(0, -60px, 0) rotate(-16deg) scale(1.25);
                }
                55% {
                    opacity: 1;
                    transform: translate3d(-5px, 14px, 0) rotate(-3deg) scale(1.06);
                }
                75% {
                    transform: translate3d(-3px, 5px, 0) rotate(-8deg) scale(1.02);
                }
                100% {
                    opacity: 1;
                    transform: translate3d(-4px, 8px, 0) rotate(-6deg) scale(1.04);
                }
            }

            /* Hover states: cards react casually on hover */
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card.is-fanned:hover .dakhl-ct-deck-item.is-card-1 {
                transform: translate3d(-29px, 14px, 0) rotate(-27deg) scale(0.96);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card.is-fanned:hover .dakhl-ct-deck-item.is-card-2 {
                transform: translate3d(28px, -16px, 0) rotate(19deg) scale(0.98);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card.is-fanned:hover .dakhl-ct-deck-item.is-card-3 {
                transform: translate3d(-4px, 0px, 0) rotate(-2deg) scale(1.10);
                box-shadow: 0 22px 42px rgba(15, 23, 42, 0.25), 0 8px 18px rgba(15, 23, 42, 0.14);
            }

            /* Centered Pill Button */
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                padding: 10px 22px;
                border-radius: 9999px;
                background: #0f172a;
                color: #ffffff;
                box-shadow: 0 4px 16px rgba(15, 23, 42, 0.18);
                opacity: 0;
                transform: translateY(14px) scale(0.92);
                transition: opacity 0.3s ease 0.15s, transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1) 0.15s, background 0.3s ease, box-shadow 0.3s ease;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card.is-fanned .dakhl-ct-more-badge {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-title {
                font-size: 13.5px;
                font-weight: 800;
                letter-spacing: -0.2px;
                line-height: 1;
                white-space: nowrap;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-arrow {
                width: 16px;
                height: 16px;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-arrow svg {
                width: 15px;
                height: 15px;
                stroke: currentColor;
                display: block;
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card:hover .dakhl-ct-more-badge {
                background: var(--dakhl-primary, #0284c7);
                box-shadow: 0 8px 26px rgba(2, 132, 199, 0.38);
                transform: translateY(-2px) scale(1.03);
            }
            #<?php echo esc_attr($id); ?> .dakhl-ct-more-card:hover .dakhl-ct-more-arrow {
                transform: translateX(-4px);
            }

            @media (max-width: 767px) {
                #<?php echo esc_attr($id); ?> .dakhl-ct-more-inner {
                    gap: 14px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ct-deck-stage {
                    width: 110px !important;
                    height: 90px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ct-deck {
                    width: 64px !important;
                    height: 64px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ct-deck-item {
                    border-radius: 11px !important;
                    border-width: 2px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ct-deck-item img {
                    border-radius: 9px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ct-more-badge {
                    padding: 8px 16px !important;
                    gap: 6px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ct-more-title {
                    font-size: 11.5px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-ct-more-arrow {
                    width: 13px !important;
                    height: 13px !important;
                }
            }

            /* Modern Frosted Navigation Buttons */
            #<?php echo esc_attr($id); ?> .dakhl-cp-nav {
                position: absolute !important;
                top: calc(50% - 6px) !important;
                transform: translateY(-50%) !important;
                width: 44px !important;
                height: 44px !important;
                backdrop-filter: blur(14px) !important;
                -webkit-backdrop-filter: blur(14px) !important;
                background: rgba(255, 255, 255, 0.94) !important;
                border: 1px solid rgba(226, 232, 240, 0.85) !important;
                border-radius: 50% !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                cursor: pointer !important;
                z-index: 10 !important;
                box-shadow: 0 8px 24px rgba(15, 23, 42, 0.1) !important;
                transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
                color: #1e293b !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-nav:hover {
                transform: translateY(-50%) scale(1.08) !important;
                background: #ffffff !important;
                box-shadow: 0 12px 28px rgba(15, 23, 42, 0.16) !important;
                color: #db2777 !important;
                border-color: rgba(219, 39, 119, 0.3) !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-nav.swiper-button-disabled {
                opacity: 0.22 !important;
                cursor: not-allowed !important;
                pointer-events: none !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-nav svg {
                width: 18px !important;
                height: 18px !important;
                display: block !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-prev {
                right: -16px !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-next {
                left: -16px !important;
            }
            #<?php echo esc_attr($id); ?> .dakhl-cp-prev svg {
                transform: scaleX(-1) !important;
            }
        </style>

        <div class="dakhl-cat-products-box <?php echo $is_edge_to_edge ? 'is-edge-to-edge' : ''; ?>" id="<?php echo esc_attr($id); ?>">
            
            <!-- Header -->
            <div class="dakhl-cp-header">
                <div class="dakhl-cp-title-wrap">
                    <div class="dakhl-cp-title-line">
                        <span class="dakhl-cp-title-accent"></span>
                        <?php if (!empty($settings['header_title'])): ?>
                            <h3 class="dakhl-cp-title"><?php echo esc_html($settings['header_title']); ?></h3>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($settings['header_subtitle'])): ?>
                        <p class="dakhl-cp-subtitle"><?php echo esc_html($settings['header_subtitle']); ?></p>
                    <?php endif; ?>
                </div>

                <?php if ($settings['show_see_all'] === 'yes' && !empty($settings['see_all_text'])): ?>
                    <a href="<?php echo esc_url($see_all_url); ?>" class="dakhl-cp-see-all">
                        <span><?php echo esc_html($settings['see_all_text']); ?></span>
                        <svg class="dakhl-cp-see-all-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M19 12H5M12 19l-7-7 7-7"/>
                        </svg>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Carousel Area -->
            <div class="dakhl-cp-carousel-area">
                <div class="swiper swiper-container dakhl-cp-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                    <div class="swiper-wrapper">
                        
                        <?php 
                        if ($query->have_posts()) :
                            while ($query->have_posts()) : $query->the_post();
                                global $product;
                                if (!$product) continue;

                                $prod_id = $product->get_id();
                                $prod_title = $product->get_name();
                                $prod_link = $product->get_permalink();

                                // Primary Image
                                $image_url = '';
                                $image_id = $product->get_image_id();
                                if ($image_id) {
                                    $image_url = wp_get_attachment_image_url($image_id, 'medium_large');
                                }
                                if (empty($image_url)) {
                                    $image_url = wc_placeholder_img_src();
                                }

                                // Secondary Image on Hover
                                $secondary_image_url = '';
                                if ($enable_secondary_image) {
                                    $gallery_ids = $product->get_gallery_image_ids();
                                    if (!empty($gallery_ids) && is_array($gallery_ids)) {
                                        foreach ($gallery_ids as $gid) {
                                            if ($gid != $image_id) {
                                                $sec_src = wp_get_attachment_image_url($gid, 'medium_large');
                                                if ($sec_src) {
                                                    $secondary_image_url = $sec_src;
                                                    break;
                                                }
                                            }
                                        }
                                    }
                                }

                                // Stock & Prices & Discount
                                $is_in_stock = $product->is_in_stock();
                                $is_on_sale  = $product->is_on_sale();
                                $discount_percentage = 0;
                                $regular_price_val = 0;
                                $sale_price_val = 0;

                                if ($is_in_stock && $is_on_sale) {
                                    if ($product->is_type('variable')) {
                                        $regular_price_val = $product->get_variation_regular_price('max', true);
                                        $sale_price_val = $product->get_variation_sale_price('min', true);
                                    } else {
                                        $regular_price_val = (float) $product->get_regular_price();
                                        $sale_price_val = (float) $product->get_sale_price();
                                    }

                                    if ($regular_price_val > $sale_price_val && $regular_price_val > 0) {
                                        $discount_percentage = round((($regular_price_val - $sale_price_val) / $regular_price_val) * 100);
                                    }
                                } else {
                                    $sale_price_val = (float) $product->get_price();
                                }
                        ?>
                            <div class="swiper-slide">
                                <div class="dakhl-cp-card <?php echo !empty($secondary_image_url) ? 'has-sec-img' : ''; ?> <?php echo !$is_in_stock ? 'is-out-of-stock' : ''; ?>">
                                    <!-- 1. Top Section: Inset Image Stage -->
                                    <div class="dakhl-cp-card-img">
                                        <a href="<?php echo esc_url($prod_link); ?>" class="dakhl-cp-img-anchor" aria-label="<?php echo esc_attr($prod_title); ?>">
                                            <img src="<?php echo esc_url($image_url); ?>" 
                                                 alt="<?php echo esc_attr($prod_title); ?>" 
                                                 class="dakhl-cp-main-img" 
                                                 width="300" height="300" 
                                                 loading="lazy" decoding="async">
                                            <?php if (!empty($secondary_image_url)): ?>
                                                <img src="<?php echo esc_url($secondary_image_url); ?>" 
                                                 alt="<?php echo esc_attr($prod_title); ?>" 
                                                 class="dakhl-cp-sec-img" 
                                                 width="300" height="300" 
                                                 loading="lazy" decoding="async">
                                            <?php endif; ?>
                                        </a>

                                        <?php if (!$is_in_stock): ?>
                                            <span class="dakhl-out-of-stock-tag">ناموجود</span>
                                        <?php elseif ($is_on_sale && $discount_percentage > 0 && $settings['show_discount_badge'] === 'yes'): ?>
                                            <div class="dakhl-cp-discount-pill">
                                                <span><?php echo self::to_persian_num($discount_percentage); ?>٪</span>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- 2. Middle Section: Brand & Title -->
                                    <div class="dakhl-cp-card-body">
                                        <?php if (!empty($brand_name) && $settings['show_brand'] === 'yes'): ?>
                                            <div class="dakhl-cp-brand"><span><?php echo esc_html($brand_name); ?></span></div>
                                        <?php endif; ?>
                                        
                                        <h4 class="dakhl-cp-prod-title">
                                            <a href="<?php echo esc_url($prod_link); ?>">
                                                <?php echo esc_html($prod_title); ?>
                                            </a>
                                        </h4>

                                        <!-- 3. Bottom Section: Prices & Snug Toman SVG -->
                                        <div class="dakhl-cp-price-wrap <?php echo !$is_in_stock ? 'is-out-of-stock' : ''; ?>">
                                            <?php if (!$is_in_stock): ?>
                                                <div class="dakhl-out-of-stock-price-lbl">ناموجود</div>
                                            <?php else: ?>
                                                <?php if ($is_on_sale && $regular_price_val > 0 && $settings['show_regular_price'] === 'yes'): ?>
                                                    <div class="dakhl-cp-price-top">
                                                        <del class="dakhl-cp-regular-price"><?php echo self::to_persian_num(number_format($regular_price_val)); ?></del>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="dakhl-cp-price-top dakhl-cp-price-spacer"></div>
                                                <?php endif; ?>

                                                <div class="dakhl-cp-price-bottom">
                                                    <div class="dakhl-cp-price-snug">
                                                        <span class="dakhl-cp-final-num"><?php echo self::to_persian_num(number_format($sale_price_val)); ?></span><span class="dakhl-cp-toman-badge" aria-label="<?php esc_attr_e('تومان', 'dakhl'); ?>"><?php echo \Dakhl\Core\DakhlCurrency::get_raw_svg('currentColor'); ?></span>
                                                    </div>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php 
                            endwhile;
                            wp_reset_postdata();
                        endif;
                        ?>

                        <!-- Show All Last Slide -->
                        <?php if ($settings['show_last_slide'] === 'yes'): 
                            $last_slide_url = $see_all_url;
                            if (!empty($settings['last_slide_custom_link']['url'])) {
                                $last_slide_url = $settings['last_slide_custom_link']['url'];
                            }
                        ?>
                            <div class="swiper-slide dakhl-ct-more-slide">
                                <a href="<?php echo esc_url($last_slide_url); ?>" class="dakhl-ct-more-card">
                                    <div class="dakhl-ct-more-inner">
                                        <div class="dakhl-ct-deck-stage">
                                            <div class="dakhl-ct-deck">
                                                <div class="dakhl-ct-deck-item is-card-1"><img src="<?php echo esc_url($preview_images[0]); ?>" alt="" loading="lazy" /></div>
                                                <div class="dakhl-ct-deck-item is-card-2"><img src="<?php echo esc_url($preview_images[1]); ?>" alt="" loading="lazy" /></div>
                                                <div class="dakhl-ct-deck-item is-card-3"><img src="<?php echo esc_url($preview_images[2]); ?>" alt="" loading="lazy" /></div>
                                            </div>
                                        </div>
                                        <div class="dakhl-ct-more-badge">
                                            <span class="dakhl-ct-more-title"><?php echo esc_html(!empty($settings['last_slide_title']) ? $settings['last_slide_title'] : __('مشاهده بیشتر', 'dakhl')); ?></span>
                                            <span class="dakhl-ct-more-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></span>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>

                <?php if ($show_nav): ?>
                    <div class="dakhl-cp-nav dakhl-cp-prev" aria-label="<?php esc_attr_e('قبلی', 'dakhl'); ?>"><?php echo $icon_svg; ?></div>
                    <div class="dakhl-cp-nav dakhl-cp-next" aria-label="<?php esc_attr_e('بعدی', 'dakhl'); ?>"><?php echo $icon_svg; ?></div>
                <?php endif; ?>
            </div>

        </div>

        <script>
        (function() {
            var initCategoryProducts = function() {
                var $wrapper = jQuery('#<?php echo esc_js($id); ?>');
                if (!$wrapper.length) return;

                var $swiperContainer = $wrapper.find('.dakhl-cp-swiper');
                if (!$swiperContainer.length) return;

                var swiperSettings = $swiperContainer.data('settings');
                if (typeof swiperSettings === 'string') {
                    try { swiperSettings = JSON.parse(swiperSettings); } catch(e){}
                }
                if (typeof swiperSettings !== 'object' || !swiperSettings) {
                    swiperSettings = {};
                }

                // Ensure compatibility with Swiper 5/6/7/8/9/10/11 for freeMode
                if (swiperSettings.freeMode) {
                    if (typeof Swiper !== 'undefined' && Swiper.version && parseInt(Swiper.version, 10) < 7) {
                        swiperSettings.freeMode = true;
                        swiperSettings.freeModeMomentum = true;
                        swiperSettings.freeModeSticky = false;
                    }
                }

                if ($swiperContainer[0]) {
                    if ($swiperContainer[0].swiper) {
                        $swiperContainer[0].swiper.destroy(true, true);
                    }
                    var swiperInstance = new Swiper($swiperContainer[0], swiperSettings);

                    var $moreCard = $wrapper.find('.dakhl-ct-more-card');
                    var hasFanned = false;

                    var triggerFanned = function() {
                        if (hasFanned) return;
                        if (!$moreCard.length) $moreCard = $wrapper.find('.dakhl-ct-more-card');
                        if ($moreCard.length && !$moreCard.hasClass('is-fanned')) {
                            $moreCard.addClass('is-fanned');
                            hasFanned = true;
                            if ($swiperContainer[0]._dakhlDeckObserver) {
                                try { $swiperContainer[0]._dakhlDeckObserver.disconnect(); } catch(e){}
                            }
                        }
                    };

                    var checkFannedState = function() {
                        if (hasFanned || !swiperInstance) return;
                        if (swiperInstance.isEnd || (typeof swiperInstance.progress === 'number' && swiperInstance.progress >= 0.88)) {
                            triggerFanned();
                        }
                    };

                    if (swiperInstance && swiperInstance.on) {
                        var updateNav = function() {
                            if (swiperInstance.navigation && swiperInstance.navigation.update) {
                                swiperInstance.navigation.update();
                            }
                        };
                        swiperInstance.on('setTranslate', function() {
                            updateNav();
                            checkFannedState();
                        });
                        swiperInstance.on('transitionEnd', function() {
                            updateNav();
                            checkFannedState();
                        });
                        swiperInstance.on('reachBeginning', updateNav);
                        swiperInstance.on('reachEnd', function() {
                            updateNav();
                            triggerFanned();
                        });
                        swiperInstance.on('slideChange', checkFannedState);
                        swiperInstance.on('fromEdge', updateNav);
                    }

                    // Hardware-accelerated IntersectionObserver: triggers instantly when slide begins entering view!
                    if ('IntersectionObserver' in window && $moreCard.length) {
                        if ($swiperContainer[0]._dakhlDeckObserver) {
                            try { $swiperContainer[0]._dakhlDeckObserver.disconnect(); } catch(e){}
                        }
                        var deckObserver = new IntersectionObserver(function(entries) {
                            entries.forEach(function(entry) {
                                if (!hasFanned && entry.isIntersecting && entry.intersectionRatio >= 0.15) {
                                    triggerFanned();
                                }
                            });
                        }, {
                            root: $swiperContainer[0],
                            threshold: [0.15, 0.4]
                        });
                        deckObserver.observe($moreCard[0]);
                        $swiperContainer[0]._dakhlDeckObserver = deckObserver;
                    }

                    checkFannedState();
                }
            };

            var runInit = function() {
                var attempts = 0;
                var tryInit = function() {
                    if (typeof Swiper !== 'undefined') {
                        initCategoryProducts();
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
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-category-products.default', function() {
                    runInit();
                });
            }
        })();
        </script>
        <?php
    }
}
