<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Utils;
use WP_Query;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Dakhl Product Carousel Widget (عرشه پانورامیک شگفت‌انگیز - نسخه نوین، خلوت و فشرده)
 * 
 * بر اساس آخرین فیدبک کاربر:
 * - پایین باکس کاملاً جمع‌وجور و فشرده شده (حذف پدینگ‌ها و فضاهای خالی اضافه زیر کارت‌ها)
 * - حذف کامل بج شگفت‌انگیز از روی تصویر محصول
 * - قرارگیری تصویر محصول در کل بخش بالای کارت (لب‌به‌لب و یکپارچه، بدون باکس جداگانه یا مارجین داخلی)
 * - تک عنوان شیک در هدر (حذف متون اضافه و زیرعنوان‌ها - فقط یک عنوان اصلی پرابهت)
 * - استفاده مستقیم از آیکون رسمی شعله/تخفیف از پوشه تم (assets/icons/fi-sr-flame.svg)
 * - کپسول فرمان هدر با ترکیب مدرن دکمه‌های ناوبری و مشاهده همه در یک پیل شیشه‌ای پیوسته
 */
class DakhlProductCarouselWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-product-carousel';
    }

    public function get_title() {
        return __('جعبه شگفت‌انگیز دسکتاپ', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-posts-carousel';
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

    protected function get_product_categories() {
        $options = [];
        if (taxonomy_exists('product_cat')) {
            $categories = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
            ]);
            
            if (!is_wp_error($categories) && !empty($categories)) {
                foreach ($categories as $category) {
                    $options[$category->term_id] = $category->name;
                }
            }
        }
        return $options;
    }

    protected function to_persian_num($number) {
        if (class_exists('\\Dakhl\\Core\\Helper')) {
            return \Dakhl\Core\Helper::to_persian_num($number);
        }
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return str_replace($en, $fa, (string)$number);
    }

    protected function register_controls() {

        // ==================== TAB 1: CONTENT ==================== //

        // 1. Header Section (Clean & Impactful)
        $this->start_controls_section(
            'section_header_content',
            [
                'label' => __('هدر نوار فرمان شگفت‌انگیز', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'header_asset_icon',
            [
                'label'   => __('آیکون هدر (از پوشه assets تم)', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'fi-sr-flame'         => __('شعله آتش تم (fi-sr-flame)', 'dakhl'),
                    'discount'            => __('نشان تخفیف تم (discount)', 'dakhl'),
                    'ticket-star'         => __('بلیط ستاره‌دار تم (ticket-star)', 'dakhl'),
                    'fi-sr-star-octogram' => __('ستاره ویژه تم (star-octogram)', 'dakhl'),
                    'fi-sr-magic-wand'    => __('عصای جادویی تم (magic-wand)', 'dakhl'),
                    'fi-sr-gift'          => __('باکس هدیه تم (gift)', 'dakhl'),
                ],
                'default' => 'fi-sr-flame',
            ]
        );

        $this->add_control(
            'header_title',
            [
                'label'       => __('عنوان اصلی حراج (تک متن)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('حراج شگفت‌انگیز دَخل', 'dakhl'),
                'placeholder' => __('مثلاً: شگفت‌انگیزهای امروز', 'dakhl'),
            ]
        );

        $this->add_control(
            'show_timer',
            [
                'label'        => __('نمایش تایمر معکوس دیجیتال HUD', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'separator'    => 'before',
            ]
        );

        $this->add_control(
            'timer_label_text',
            [
                'label'       => __('عنوان تایمر', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('فرصت باقی‌مانده:', 'dakhl'),
                'condition'   => [
                    'show_timer' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'timer_type',
            [
                'label'     => __('نوع زمان‌بندی تایمر', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'options'   => [
                    'evergreen' => __('تکرارشونده خودکار روزانه (تا ساعت ۲۴:۰۰ امشب)', 'dakhl'),
                    'shamsi'    => __('تاریخ شمسی جلالی مشخص', 'dakhl'),
                    'gregorian' => __('تقوim میلادی مشخص', 'dakhl'),
                ],
                'default'   => 'evergreen',
                'condition' => [
                    'show_timer' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'timer_shamsi_date',
            [
                'label'       => __('تاریخ و ساعت شمسی', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => '1405/06/01 23:59',
                'placeholder' => '1405/06/01 23:59',
                'condition'   => [
                    'show_timer' => 'yes',
                    'timer_type' => 'shamsi',
                ],
            ]
        );

        $this->add_control(
            'timer_date',
            [
                'label'     => __('تاریخ پایان میلادی', 'dakhl'),
                'type'      => Controls_Manager::DATE_TIME,
                'condition' => [
                    'show_timer' => 'yes',
                    'timer_type' => 'gregorian',
                ],
            ]
        );

        $this->add_control(
            'show_nav_arrows',
            [
                'label'        => __('نمایش فلش‌های ناوبری اسلایدر در هدر', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'separator'    => 'before',
            ]
        );

        $this->add_control(
            'show_cat_pills',
            [
                'label'        => __('نمایش تب‌های دسته‌بندی سریع در هدر', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('در صورت انتخاب چند دسته‌بندی، تب‌های فیلتر در هدر ظاهر می‌شوند.', 'dakhl'),
            ]
        );

        $this->add_control(
            'show_header_btn',
            [
                'label'        => __('نمایش دکمه «مشاهده همه»', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'separator'    => 'before',
            ]
        );

        $this->add_control(
            'header_btn_text',
            [
                'label'     => __('متن دکمه', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده همه حراجی‌ها', 'dakhl'),
                'condition' => [
                    'show_header_btn' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'header_btn_link',
            [
                'label'         => __('لینک دکمه', 'dakhl'),
                'type'          => Controls_Manager::URL,
                'placeholder'   => __('https://your-site.com/shop', 'dakhl'),
                'show_external' => true,
                'default'       => [
                    'url'         => '',
                    'is_external' => false,
                    'nofollow'    => false,
                ],
                'condition'     => [
                    'show_header_btn' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // 2. Flexible Multi-Source Products Query
        $this->start_controls_section(
            'section_products_query',
            [
                'label' => __('منبع و فیلتر محصولات (چندمنظوره)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'filter_by',
            [
                'label'   => __('نوع منبع محصولات', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'on_sale'           => __('فقط محصولات تخفیف‌دار (شگفت‌انگیز)', 'dakhl'),
                    'featured'          => __('فقط محصولات ویژه (Featured)', 'dakhl'),
                    'on_sale_featured'  => __('محصولات هم ویژه و هم تخفیف‌دار', 'dakhl'),
                    'all'               => __('همه محصولات فروشگاه', 'dakhl'),
                    'latest'            => __('جدیدترین محصولات', 'dakhl'),
                    'popular'           => __('پرفروش‌ترین محصولات', 'dakhl'),
                    'manual'            => __('انتخاب دستی محصولات (بر اساس شناسه)', 'dakhl'),
                ],
                'default' => 'on_sale',
            ]
        );

        $this->add_control(
            'manual_product_ids',
            [
                'label'       => __('شناسه محصولات دلخواه (با کاما جدا کنید)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => 'مثلاً: 124, 856, 920',
                'condition'   => [
                    'filter_by' => 'manual',
                ],
            ]
        );

        $this->add_control(
            'product_categories',
            [
                'label'       => __('دسته‌بندی‌ها (امکان انتخاب همزمان چند دسته)', 'dakhl'),
                'type'        => Controls_Manager::SELECT2,
                'options'     => $this->get_product_categories(),
                'multiple'    => true,
                'label_block' => true,
                'description' => __('می‌توانید هر تعداد دسته‌بندی که می‌خواهید انتخاب کنید.', 'dakhl'),
            ]
        );

        $this->add_control(
            'product_count',
            [
                'label'   => __('حداکثر تعداد محصولات', 'dakhl'),
                'type'    => Controls_Manager::NUMBER,
                'min'     => 1,
                'max'     => 40,
                'step'    => 1,
                'default' => 8,
            ]
        );

        $this->add_control(
            'orderby',
            [
                'label'   => __('مرتب‌سازی بر اساس', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => [
                    'date'        => __('جدیدترین', 'dakhl'),
                    'price'       => __('ارزان‌ترین', 'dakhl'),
                    'price-desc'  => __('گران‌ترین', 'dakhl'),
                    'popularity'  => __('محبوب‌ترین / پرفروش', 'dakhl'),
                    'rand'        => __('تصادفی', 'dakhl'),
                ],
                'default' => 'date',
                'condition' => [
                    'filter_by!' => 'manual',
                ],
            ]
        );

        $this->add_control(
            'show_last_slide',
            [
                'label'        => __('نمایش کارت پورتال «مشاهده همه» در انتها', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'separator'    => 'before',
            ]
        );

        $this->add_control(
            'show_all_title',
            [
                'label'     => __('عنوان کارت انتهای اسلایدر', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('مشاهده همه', 'dakhl'),
                'condition' => [
                    'show_last_slide' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'show_all_subtitle',
            [
                'label'     => __('زیرعنوان کارت انتهای اسلایدر', 'dakhl'),
                'type'      => Controls_Manager::TEXT,
                'default'   => __('محصولات بیشتر', 'dakhl'),
                'condition' => [
                    'show_last_slide' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'show_all_link',
            [
                'label'       => __('لینک کارت مشاهده همه', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => __('https://your-site.com/shop', 'dakhl'),
                'default'     => [
                    'url' => '',
                ],
                'condition'   => [
                    'show_last_slide' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // 3. Carousel Settings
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

        $this->add_responsive_control(
            'slides_to_show',
            [
                'label'   => __('تعداد اسلاید در نما', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min'  => 1,
                        'max'  => 8,
                        'step' => 0.1,
                    ],
                ],
                'default' => [
                    'size' => 4.5,
                ],
                'tablet_default' => [
                    'size' => 3,
                ],
                'mobile_default' => [
                    'size' => 1.7,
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
                    'size' => 14,
                    'unit' => 'px',
                ],
            ]
        );

        $this->add_control(
            'autoplay',
            [
                'label'   => __('پخش خودکار', 'dakhl'),
                'type'    => Controls_Manager::SWITCHER,
                'default' => 'no',
            ]
        );

        $this->add_control(
            'autoplay_speed',
            [
                'label'     => __('سرعت پخش خودکار (میلی‌ثانیه)', 'dakhl'),
                'type'      => Controls_Manager::NUMBER,
                'default'   => 3500,
                'condition' => [
                    'autoplay' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'infinite',
            [
                'label'     => __('حلقه بی‌نهایت', 'dakhl'),
                'type'      => Controls_Manager::SWITCHER,
                'default'   => 'no',
                'condition' => [
                    'free_mode!' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // 4. Mobile Layout & Edge Bleed (تنظیمات نمایش موبایل و نفوذ به لبه)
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
                'description'  => __('حذف فاصله‌های خالی چپ و راست کانتینر برای نفوذ کامل به لبه‌ها در موبایل.', 'dakhl'),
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
                    '{{WRAPPER}} .dakhl-panoramic-lounge.is-edge-to-edge, {{WRAPPER}} .is-edge-to-edge' => 'margin-left: -{{SIZE}}{{UNIT}} !important; margin-right: -{{SIZE}}{{UNIT}} !important; width: calc(100% + ({{SIZE}}{{UNIT}} * 2)) !important; max-width: unset !important;',
                ],
                'condition'      => ['edge_to_edge' => 'yes'],
            ]
        );

        $this->end_controls_section();

        // ==================== TAB 2: STYLE ==================== //

        // 1. Lounge Container Style
        $this->start_controls_section(
            'style_lounge_section',
            [
                'label' => __('طرح و پس‌زمینه باکس شگفت‌انگیز', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'main_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه باکس', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-panoramic-lounge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'main_padding',
            [
                'label'      => __('فاصله داخلی (Padding)', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => 14,
                    'right'    => 16,
                    'bottom'   => 14,
                    'left'     => 16,
                    'unit'     => 'px',
                    'isLinked' => false,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-panoramic-lounge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'main_border_radius',
            [
                'label'      => __('گردی گوشه‌های باکس', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => 24,
                    'right'    => 24,
                    'bottom'   => 24,
                    'left'     => 24,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-panoramic-lounge' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'main_box_shadow',
                'label'    => __('سایه باکس', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-panoramic-lounge',
            ]
        );

        $this->end_controls_section();

        // 2. Header Style Section
        $this->start_controls_section(
            'style_header_section',
            [
                'label' => __('استایل نوار هدر و تایمر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'header_bar_bg',
            [
                'label'     => __('رنگ پس‌زمینه نوار هدر', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.14)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-header-bar' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'header_title_typography',
                'label'    => __('تایپوگرافی عنوان هدر', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pdl-header-title',
            ]
        );

        $this->add_control(
            'header_title_color',
            [
                'label'     => __('رنگ عنوان اصلی هدر', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-header-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'header_icon_bg',
            [
                'label'     => __('رنگ گرادیانت نشان آیکون', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-badge-icon' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'header_timer_bg',
            [
                'label'     => __('رنگ زمینه کپسول تایمر', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.22)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-hud-timer' => 'background: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // 3. Product Card Style
        $this->start_controls_section(
            'style_card_section',
            [
                'label' => __('استایل کارت‌های محصول و قیمت', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'card_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-card' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'card_border_radius',
            [
                'label'      => __('گردی گوشه‌های کارت', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => 18,
                    'right'    => 18,
                    'bottom'   => 18,
                    'left'     => 18,
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-pdl-card, {{WRAPPER}} .dakhl-pdl-last-slide' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                    '{{WRAPPER}} .dakhl-pdl-img-wrap' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} 0 0 !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'product_title_typography',
                'label'    => __('تایپوگرافی عنوان محصول', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-pdl-card-title',
            ]
        );

        $this->add_control(
            'product_title_color',
            [
                'label'     => __('رنگ عنوان محصول', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1e293b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-card-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'product_price_color',
            [
                'label'     => __('رنگ رقم قیمت نهایی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-final-num' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'product_regular_price_color',
            [
                'label'     => __('رنگ قیمت خط‌خورده', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#94a3b8',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-reg-price' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'product_discount_badge_bg',
            [
                'label'     => __('رنگ نشان درصد تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-discount-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        // Official Toman SVG Badge Styling (Left of Price, Balanced & Black)
        $this->add_control(
            'heading_toman_badge_style',
            [
                'label'     => __('بج اس‌وی‌جی تومان (سمت چپ قیمت - مشکی)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_responsive_control(
            'toman_icon_size',
            [
                'label'   => __('عرض آیکون تومان (px)', 'dakhl'),
                'type'    => Controls_Manager::SLIDER,
                'range'   => [
                    'px' => [
                        'min' => 12,
                        'max' => 28,
                    ],
                ],
                'default' => [
                    'size' => 16,
                    'unit' => 'px',
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-toman-box svg, {{WRAPPER}} .dakhl-pdl-toman-box .dakhl-toman-svg' => 'width: {{SIZE}}{{UNIT}} !important; height: auto !important;',
                ],
            ]
        );

        $this->add_control(
            'toman_icon_color',
            [
                'label'     => __('رنگ آیکون تومان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#000000',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-pdl-toman-box svg path, {{WRAPPER}} .dakhl-pdl-toman-box .dakhl-toman-svg path' => 'fill: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    protected function render() {
        $settings = $this->get_settings_for_display();

        if (!class_exists('WooCommerce')) {
            echo '<p>' . __('ووکامرس فعال نیست.', 'dakhl') . '</p>';
            return;
        }

        // 1. Build Query
        $args = [
            'post_type'              => 'product',
            'post_status'            => 'publish',
            'posts_per_page'         => !empty($settings['product_count']) ? intval($settings['product_count']) : 8,
            'no_found_rows'          => true,
            'update_post_meta_cache' => true,
            'update_post_term_cache' => false,
        ];

        $filter_by = !empty($settings['filter_by']) ? $settings['filter_by'] : 'on_sale';
        $tax_query = [];

        // Manual Selection by IDs
        if ($filter_by === 'manual' && !empty($settings['manual_product_ids'])) {
            $ids = array_map('intval', explode(',', $settings['manual_product_ids']));
            $ids = array_filter($ids);
            if (!empty($ids)) {
                $args['post__in'] = $ids;
                $args['orderby']  = 'post__in';
            }
        } else {
            // Standard Ordering
            $orderby = !empty($settings['orderby']) ? $settings['orderby'] : 'date';
            switch ($orderby) {
                case 'price':
                    $args['meta_key'] = '_price';
                    $args['orderby']  = 'meta_value_num';
                    $args['order']    = 'ASC';
                    break;
                case 'price-desc':
                    $args['meta_key'] = '_price';
                    $args['orderby']  = 'meta_value_num';
                    $args['order']    = 'DESC';
                    break;
                case 'popularity':
                    $args['meta_key'] = 'total_sales';
                    $args['orderby']  = 'meta_value_num';
                    $args['order']    = 'DESC';
                    break;
                case 'rand':
                    $args['orderby']  = 'rand';
                    break;
                default:
                    $args['orderby']  = 'date';
                    $args['order']    = 'DESC';
                    break;
            }

            // Filter Type (on_sale, featured, on_sale_featured)
            if ($filter_by === 'on_sale' || $filter_by === 'on_sale_featured') {
                $on_sale_ids = wc_get_product_ids_on_sale();
                $args['post__in'] = !empty($on_sale_ids) ? $on_sale_ids : [0];
            }

            if ($filter_by === 'featured' || $filter_by === 'on_sale_featured') {
                $tax_query[] = [
                    'taxonomy' => 'product_visibility',
                    'field'    => 'name',
                    'terms'    => 'featured',
                    'operator' => 'IN',
                ];
            }
        }

        // Multiple Categories Support
        $selected_categories = !empty($settings['product_categories']) ? (array)$settings['product_categories'] : [];
        if (!empty($selected_categories)) {
            $cat_ids = array_map('intval', $selected_categories);
            $tax_query[] = [
                'taxonomy'         => 'product_cat',
                'field'            => 'term_id',
                'terms'            => $cat_ids,
                'include_children' => true,
                'operator'         => 'IN',
            ];
        }

        if (!empty($tax_query)) {
            if (count($tax_query) > 1) {
                $tax_query['relation'] = 'AND';
            }
            $args['tax_query'] = $tax_query;
        }

        $query = new WP_Query($args);
        $id = 'dakhl-pdl-' . $this->get_id();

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

        // Timer Target Resolution
        $timer_mode = !empty($settings['timer_type']) ? $settings['timer_type'] : 'evergreen';
        $timer_date_val = '';
        if ($settings['show_timer'] === 'yes') {
            if ($timer_mode === 'evergreen') {
                $timer_date_val = 'evergreen';
            } elseif ($timer_mode === 'shamsi' && !empty($settings['timer_shamsi_date'])) {
                $timer_date_val = esc_attr($settings['timer_shamsi_date']);
            } elseif ($timer_mode === 'gregorian' && !empty($settings['timer_date'])) {
                $timer_date_val = esc_attr($settings['timer_date']);
            }
        }

        // Load Icon from Theme Assets
        $asset_icon_slug = !empty($settings['header_asset_icon']) ? $settings['header_asset_icon'] : 'fi-sr-flame';
        $asset_icon_file = get_template_directory() . '/assets/icons/' . sanitize_file_name($asset_icon_slug) . '.svg';
        $asset_icon_svg  = '';
        if (file_exists($asset_icon_file)) {
            $asset_icon_svg = file_get_contents($asset_icon_file);
            // Strip any clip-path wrapper and defs that collapse SVG
            $asset_icon_svg = preg_replace('/clip-path="[^"]*"/i', '', $asset_icon_svg);
            $asset_icon_svg = preg_replace('/<defs>.*?<\/defs>/is', '', $asset_icon_svg);
            $asset_icon_svg = preg_replace('/fill="#[a-zA-Z0-9]+"/i', 'fill="currentColor"', $asset_icon_svg);
        }
        if (empty($asset_icon_svg)) {
            $asset_icon_svg = '<svg viewBox="0 0 24 24" fill="currentColor"><path d="M16.63 2.9C15.84 2.23 15.02 1.53 14.18.77A2.8 2.8 0 0 0 11.8.03c-.41.05-.81.2-1.16.42a3.2 3.2 0 0 0-.87.88C8.58 3.32 7.73 5.5 7.28 7.78A9 9 0 0 0 3.5 6.49 9.5 9.5 0 0 0 .91 12.91a13 13 0 0 0 8.23 10.73c.9.23 1.84.35 2.77.35a9 9 0 0 1-3.28-1.22c-1.35-.95-2.03-2.39-2.35-3.94-.23-2.21.9-4.78 3.34-7.65a3.4 3.4 0 0 1 2.38-.89c.45 0 .9.1 1.3.29.41.19.78.47 1.07.81 1.54 1.83 3.37 4.54 3.37 7.06a6 6 0 0 1-1.55 3.92 7.8 7.8 0 0 1-3.81 1.81c2.87-.1 5.6-1.3 7.6-3.37C21.98 18.55 23.1 15.79 23.09 12.92c-.01-4.54-3-7.07-6.46-10.02z"/></svg>';
        }

        $space_between  = isset($settings['space_between']['size']) ? intval($settings['space_between']['size']) : 14;
        $slides_desktop = !empty($settings['slides_to_show']['size']) ? floatval($settings['slides_to_show']['size']) : 4.5;
        $slides_tablet  = !empty($settings['slides_to_show_tablet']['size']) ? floatval($settings['slides_to_show_tablet']['size']) : 3;
        $slides_mobile  = !empty($settings['slides_to_show_mobile']['size']) ? floatval($settings['slides_to_show_mobile']['size']) : 1.7;

        $is_free_mode   = (!isset($settings['free_mode']) || $settings['free_mode'] === 'yes');

        $swiper_settings = [
            'slidesPerView'            => $slides_mobile,
            'spaceBetween'             => $space_between,
            'speed'                    => 450,
            'loop'                     => (!$is_free_mode && $settings['infinite'] === 'yes'),
            'autoplay'                 => ($settings['autoplay'] === 'yes') ? ['delay' => intval($settings['autoplay_speed']), 'disableOnInteraction' => false] : false,
            'grabCursor'               => true,
            'simulateTouch'            => true,
            'allowTouchMove'           => true,
            'preventClicks'            => true,
            'preventClicksPropagation' => true,
            'touchRatio'               => 1,
            'resistance'               => true,
            'resistanceRatio'          => 0.85,
            'observer'                 => true,
            'observeParents'           => true,
            'watchOverflow'            => true,
            'navigation'               => [
                'nextEl' => '#' . $id . ' .dakhl-pdl-nav-next',
                'prevEl' => '#' . $id . ' .dakhl-pdl-nav-prev',
            ],
            'breakpoints'              => [
                '640'  => ['slidesPerView' => $slides_tablet, 'spaceBetween' => $space_between],
                '1024' => ['slidesPerView' => $slides_desktop, 'spaceBetween' => $space_between],
            ]
        ];

        if ($is_free_mode) {
            $swiper_settings['freeMode'] = [
                'enabled'               => true,
                'sticky'                => false,
                'momentum'              => true,
                'momentumRatio'         => 1,
                'momentumBounce'        => true,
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

        $lounge_classes = ['dakhl-panoramic-lounge'];
        $bleed_mobile = 15;
        if (isset($settings['edge_margin_bleed_mobile']['size']) && $settings['edge_margin_bleed_mobile']['size'] !== '') {
            $bleed_mobile = intval($settings['edge_margin_bleed_mobile']['size']);
        } elseif (isset($settings['edge_margin_bleed']['size']) && $settings['edge_margin_bleed']['size'] !== '') {
            $bleed_mobile = intval($settings['edge_margin_bleed']['size']);
        }

        if (!empty($settings['edge_to_edge']) && $settings['edge_to_edge'] === 'yes') {
            $lounge_classes[] = 'is-edge-to-edge';
        }

        $top_r    = !empty($settings['main_border_radius']['top']) ? $settings['main_border_radius']['top'] . ($settings['main_border_radius']['unit'] ?? 'px') : '24px';
        $right_r  = !empty($settings['main_border_radius']['right']) ? $settings['main_border_radius']['right'] . ($settings['main_border_radius']['unit'] ?? 'px') : '24px';
        $bottom_r = !empty($settings['main_border_radius']['bottom']) ? $settings['main_border_radius']['bottom'] . ($settings['main_border_radius']['unit'] ?? 'px') : '24px';
        $left_r   = !empty($settings['main_border_radius']['left']) ? $settings['main_border_radius']['left'] . ($settings['main_border_radius']['unit'] ?? 'px') : '24px';
        $desktop_radius = "{$top_r} {$right_r} {$bottom_r} {$left_r}";
        ?>
        <style>
            /* ==================== 1. PANORAMIC LOUNGE WRAPPER (COMPACT) ==================== */
            .dakhl-panoramic-lounge {
                background-color: var(--dakhl-primary, #0284c7);
                position: relative;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                gap: 12px;
                box-sizing: border-box;
                border-radius: 24px;
                border: 1px solid rgba(255, 255, 255, 0.22);
                box-shadow: 0 16px 45px -15px rgba(0, 0, 0, 0.15);
                direction: rtl;
                background-image: 
                    radial-gradient(circle at 92% 0%, rgba(255, 255, 255, 0.22) 0%, transparent 40%),
                    radial-gradient(circle at 8% 100%, rgba(255, 255, 255, 0.14) 0%, transparent 45%);
            }

            /* ==================== 2. INTEGRATED COMMAND BAR HEADER ==================== */
            .dakhl-pdl-header-bar {
                display: flex;
                align-items: center;
                justify-content: space-between;
                flex-wrap: wrap;
                gap: 12px;
                width: 100%;
                box-sizing: border-box;
                padding: 10px 18px;
                background: rgba(255, 255, 255, 0.14);
                backdrop-filter: blur(18px);
                -webkit-backdrop-filter: blur(18px);
                border: 1px solid rgba(255, 255, 255, 0.26);
                border-radius: 999px;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.05);
            }

            /* Right: Theme Asset Icon + Single Bold Title */
            .dakhl-pdl-identity {
                display: flex;
                align-items: center;
                gap: 10px;
                text-align: right;
                flex: 0 1 auto;
            }

            .dakhl-pdl-badge-icon {
                width: 36px;
                height: 36px;
                border-radius: 11px;
                background: var(--dakhl-secondary, var(--dakhl-primary, linear-gradient(135deg, #0284c7 0%, #0369a1 100%)));
                border: 1px solid rgba(255, 255, 255, 0.35);
                box-shadow: 0 3px 12px rgba(2, 132, 199, 0.25);
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
                position: relative;
                color: #ffffff;
            }
            .dakhl-pdl-badge-icon::after {
                content: '';
                position: absolute;
                inset: -2px;
                border-radius: 13px;
                background: linear-gradient(135deg, #ef4056, #f97316);
                opacity: 0.3;
                filter: blur(4px);
                z-index: -1;
                animation: dakhlPdlPulse 2.4s ease-in-out infinite alternate;
            }
            @keyframes dakhlPdlPulse {
                0% { transform: scale(0.95); opacity: 0.2; }
                100% { transform: scale(1.08); opacity: 0.5; }
            }
            .dakhl-pdl-badge-icon svg {
                width: 20px !important;
                height: 20px !important;
                max-width: 20px !important;
                max-height: 20px !important;
                fill: #ffffff !important;
                color: #ffffff !important;
                display: block !important;
            }
            .dakhl-pdl-badge-icon svg path,
            .dakhl-pdl-badge-icon svg g {
                fill: #ffffff !important;
            }

            .dakhl-pdl-header-title {
                font-size: 20px !important;
                font-weight: 900 !important;
                color: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
                line-height: 1.2 !important;
                letter-spacing: -0.3px !important;
                text-shadow: 0 2px 10px rgba(0, 0, 0, 0.2) !important;
                white-space: nowrap;
            }

            /* Center: Category Pills & Digital HUD Capsule */
            .dakhl-pdl-header-center {
                display: flex;
                align-items: center;
                justify-content: center;
                gap: 12px;
                flex: 1 1 auto;
                flex-wrap: wrap;
            }

            /* Category Quick Filter Pills */
            .dakhl-pdl-cat-tabs {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                background: rgba(15, 23, 42, 0.18);
                backdrop-filter: blur(12px);
                -webkit-backdrop-filter: blur(12px);
                padding: 3px;
                border-radius: 999px;
                border: 1px solid rgba(255, 255, 255, 0.16);
            }
            .dakhl-pdl-cat-tab {
                border: none;
                background: transparent;
                color: rgba(255, 255, 255, 0.85);
                font-size: 11px;
                font-weight: 700;
                padding: 4px 11px;
                border-radius: 999px;
                cursor: pointer;
                transition: all 0.25s ease;
                white-space: nowrap;
                line-height: 1.2;
            }
            .dakhl-pdl-cat-tab:hover {
                color: #ffffff;
                background: rgba(255, 255, 255, 0.12);
            }
            .dakhl-pdl-cat-tab.is-active {
                background: #ffffff;
                color: #0f172a;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.14);
            }

            /* Center Digital HUD Countdown Capsule (Luminous Chrono) */
            .dakhl-pdl-timer-center {
                display: flex;
                align-items: center;
                justify-content: center;
            }
            .dakhl-pdl-hud-timer {
                display: inline-flex;
                align-items: center;
                gap: 10px;
                background: rgba(255, 255, 255, 0.22);
                backdrop-filter: blur(20px);
                -webkit-backdrop-filter: blur(20px);
                padding: 6px 12px 6px 16px;
                border-radius: 999px;
                border: 1px solid rgba(255, 255, 255, 0.45);
                box-shadow: 0 4px 18px rgba(0, 0, 0, 0.08), inset 0 1px 0 rgba(255, 255, 255, 0.5);
                transition: background 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
                box-sizing: border-box;
                height: 48px;
            }
            .dakhl-pdl-hud-timer:hover {
                background: rgba(255, 255, 255, 0.3);
                border-color: rgba(255, 255, 255, 0.65);
                box-shadow: 0 6px 24px rgba(0, 0, 0, 0.12), inset 0 1px 0 rgba(255, 255, 255, 0.6);
            }

            /* Clean HUD Timer Label */
            .dakhl-pdl-timer-label-box {
                display: flex;
                align-items: center;
                gap: 4px;
                padding-left: 2px;
                flex-shrink: 0;
            }
            .dakhl-pdl-timer-txt {
                font-size: 13px;
                font-weight: 800;
                color: #ffffff;
                white-space: nowrap;
                letter-spacing: -0.2px;
                text-shadow: 0 1px 2px rgba(0, 0, 0, 0.2);
                line-height: 1;
            }

            .dakhl-pdl-timer-sep-line {
                width: 1.5px;
                height: 22px;
                background: rgba(255, 255, 255, 0.38);
                margin: 0 3px;
                flex-shrink: 0;
            }

            /* Digits Area (Fixed, Stable & No Jitter) */
            .dakhl-pdl-hud-digits {
                display: flex;
                align-items: center;
                gap: 4px;
                direction: ltr;
                flex-shrink: 0;
            }
            .dakhl-pdl-hud-block {
                display: flex;
                align-items: center;
                justify-content: center;
                flex-shrink: 0;
            }

            /* Clean High-Performance Digital Timer Plates (بدون انیمیشن، تغییر مستقیم و آنی اعداد) */
            .dakhl-pdl-chrono-plate {
                position: relative;
                width: 36px;
                height: 34px;
                min-width: 36px;
                max-width: 36px;
                min-height: 34px;
                max-height: 34px;
                flex: 0 0 36px;
                border-radius: 8px;
                background: #ffffff;
                box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1), inset 0 1px 0 rgba(255, 255, 255, 1);
                border: 1px solid rgba(255, 255, 255, 0.95);
                display: flex;
                align-items: center;
                justify-content: center;
                box-sizing: border-box;
            }

            .dakhl-pdl-num {
                display: flex;
                align-items: center;
                justify-content: center;
                font-weight: 800;
                font-size: 17.5px;
                line-height: 1;
                letter-spacing: -0.2px;
                font-variant-numeric: tabular-nums;
                color: #0f172a;
                text-align: center;
                user-select: none;
            }
            .dakhl-pdl-hud-block.is-seconds .dakhl-pdl-num {
                color: #ef4056; /* Urgency highlight for seconds */
            }

            /* Dual Jewel Dots Separator (Enlarged & Vertically Centered) */
            .dakhl-pdl-timer-colon {
                display: flex;
                flex-direction: column;
                gap: 5px;
                margin: 0 3px;
                flex-shrink: 0;
            }
            .dakhl-pdl-timer-colon i {
                width: 3.5px;
                height: 3.5px;
                border-radius: 50%;
                background: #ffffff;
                box-shadow: 0 0 6px rgba(255, 255, 255, 0.85);
                display: block;
                animation: dakhlJewelBlink 1.4s ease-in-out infinite;
            }
            @keyframes dakhlJewelBlink {
                0%, 100% { opacity: 1; transform: scale(1); }
                50% { opacity: 0.35; transform: scale(0.8); }
            }

            /* Left: Unified Action Capsule (Arrows & Show All in One Continuous Pill) */
            .dakhl-pdl-actions {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                flex: 0 1 auto;
            }
            .dakhl-pdl-action-capsule {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                background: rgba(255, 255, 255, 0.2);
                backdrop-filter: blur(14px);
                -webkit-backdrop-filter: blur(14px);
                padding: 3px 6px 3px 12px;
                border-radius: 999px;
                border: 1px solid rgba(255, 255, 255, 0.34);
                box-shadow: 0 3px 12px rgba(0, 0, 0, 0.08);
                transition: all 0.3s ease;
            }
            .dakhl-pdl-action-capsule:hover {
                background: rgba(255, 255, 255, 0.28);
                border-color: rgba(255, 255, 255, 0.55);
            }
            .dakhl-pdl-nav-pair {
                display: inline-flex;
                align-items: center;
                gap: 4px;
            }
            .dakhl-pdl-nav-btn {
                width: 28px;
                height: 28px;
                border-radius: 50%;
                background: rgba(255, 255, 255, 0.25);
                border: 1px solid rgba(255, 255, 255, 0.35);
                color: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                cursor: pointer;
                transition: all 0.2s ease;
                padding: 0;
            }
            .dakhl-pdl-nav-btn:hover {
                background: #ffffff;
                color: #0f172a;
                transform: scale(1.08);
            }
            .dakhl-pdl-nav-btn svg {
                width: 14px;
                height: 14px;
                stroke: currentColor;
                stroke-width: 2.6;
                fill: none;
            }
            .dakhl-pdl-nav-btn.swiper-button-disabled {
                opacity: 0.35;
                cursor: not-allowed;
                transform: none !important;
            }
            .dakhl-pdl-action-sep {
                width: 1px;
                height: 16px;
                background: rgba(255, 255, 255, 0.35);
                margin: 0 4px;
            }
            .dakhl-pdl-btn-link {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                color: #ffffff;
                text-decoration: none;
                font-size: 12px;
                font-weight: 800;
                white-space: nowrap;
                transition: transform 0.2s ease;
            }
            .dakhl-pdl-btn-text-desktop {
                display: inline;
            }
            .dakhl-pdl-btn-text-mobile {
                display: none;
            }
            .dakhl-pdl-btn-link svg {
                width: 13px;
                height: 13px;
                stroke: currentColor;
                stroke-width: 2.5;
                fill: none;
                transition: transform 0.25s ease;
            }
            .dakhl-pdl-action-capsule:hover .dakhl-pdl-btn-link svg {
                transform: translateX(-3px); /* Move forward in RTL */
            }

            /* ==================== 3. SWIPER AREA (COMPACT & NO CLIPPING) ==================== */
            .dakhl-pdl-swiper-wrap {
                width: 100%;
                position: relative;
                box-sizing: border-box;
                padding: 4px 2px 4px 2px;
                margin: -4px -2px -4px -2px;
                overflow: hidden;
            }
            .dakhl-pdl-swiper {
                width: 100%;
                height: 100%;
                overflow: visible !important;
                padding: 4px 2px 6px 2px;
                touch-action: pan-y pinch-zoom;
                -webkit-overflow-scrolling: touch;
            }
            .dakhl-panoramic-lounge .swiper-wrapper {
                display: flex;
                align-items: stretch;
                height: 100%;
                will-change: transform;
            }
            .dakhl-panoramic-lounge .swiper-slide {
                height: auto;
                display: flex;
                flex-shrink: 0;
                box-sizing: border-box;
                transition: opacity 0.3s ease;
            }
            .dakhl-panoramic-lounge .swiper-slide.is-hidden-by-cat {
                display: none !important;
            }

            /* ==================== 4. PRODUCT CARDS (SEAMLESS EDGE-TO-EDGE TOP IMAGE) ==================== */
            .dakhl-pdl-card {
                background: #ffffff;
                display: flex;
                flex-direction: column;
                padding: 0 !important;
                width: 100%;
                height: 100%;
                position: relative;
                text-decoration: none;
                box-sizing: border-box;
                border-radius: 18px;
                border: 1px solid rgba(15, 23, 42, 0.08);
                overflow: hidden;
                box-shadow: 0 3px 12px rgba(0, 0, 0, 0.04);
                transition: transform 0.35s cubic-bezier(0.2, 0.8, 0.2, 1), 
                            box-shadow 0.35s cubic-bezier(0.2, 0.8, 0.2, 1), 
                            border-color 0.35s ease;
                z-index: 1;
            }

            /* Wonder Deals Living Accent (NO RED LINE) */
            .dakhl-pdl-card.is-wonder-deal {
                border-color: rgba(239, 64, 86, 0.25);
                box-shadow: 0 4px 16px rgba(239, 64, 86, 0.08);
            }

            @media (min-width: 769px) {
                .dakhl-pdl-card:hover {
                    transform: translateY(-4px) scale(1.015);
                    box-shadow: 0 16px 36px -10px rgba(0, 0, 0, 0.14);
                    border-color: rgba(239, 64, 86, 0.4);
                    z-index: 10;
                }
                .dakhl-pdl-card.is-wonder-deal:hover {
                    box-shadow: 0 16px 36px -10px rgba(239, 64, 86, 0.22), 0 0 0 1px rgba(239, 64, 86, 0.35);
                }
            }

            /* Seamless Full-Width Top Image (No separate box, edge-to-edge) */
            .dakhl-pdl-img-wrap {
                position: relative;
                margin: 0 !important;
                text-align: center !important;
                width: 100% !important;
                aspect-ratio: 1 / 1 !important;
                height: auto !important;
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
                overflow: hidden !important;
                background: #f8fafc !important;
                padding: 0 !important;
                border-radius: 18px 18px 0 0 !important;
            }
            .dakhl-pdl-img-wrap img {
                width: 100% !important;
                height: 100% !important;
                max-width: 100% !important;
                max-height: 100% !important;
                aspect-ratio: 1 / 1 !important;
                object-fit: cover !important;
                display: block !important;
                transition: transform 0.45s cubic-bezier(0.2, 0.8, 0.2, 1);
            }
            @media (min-width: 769px) {
                .dakhl-pdl-card:hover .dakhl-pdl-img-wrap img {
                    transform: scale(1.06);
                }
            }

            /* Card Content Body (Compact) */
            .dakhl-pdl-body {
                display: flex;
                flex-direction: column;
                flex: 1;
                padding: 10px 12px 10px 12px;
                box-sizing: border-box;
                background: #ffffff;
                position: relative;
            }

            /* Product Card Title */
            .dakhl-pdl-card-title {
                font-size: 13px;
                font-weight: 700;
                line-height: 20px;
                color: #1e293b;
                margin: 0 0 8px 0;
                padding: 0;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                height: 40px;
                text-align: right;
                direction: rtl;
                transition: color 0.25s ease;
            }
            @media (min-width: 769px) {
                .dakhl-pdl-card:hover .dakhl-pdl-card-title {
                    color: #ef4056;
                }
            }

            /* Prices Area */
            .dakhl-pdl-price-wrap {
                margin-top: auto;
                display: flex;
                flex-direction: column;
                gap: 3px;
                width: 100%;
                direction: rtl;
            }

            /* Top Price Row: Regular Crossed Price + Discount Badge Beside It */
            .dakhl-pdl-price-top {
                display: flex;
                align-items: center;
                justify-content: flex-end;
                gap: 7px;
                width: 100%;
                min-height: 20px;
                direction: rtl;
            }
            .dakhl-pdl-price-empty {
                display: inline-block;
                height: 20px;
            }
            .dakhl-pdl-reg-price {
                text-decoration: line-through;
                color: #94a3b8;
                font-size: 11.5px;
                font-weight: 500;
                letter-spacing: -0.2px;
                margin: 0;
            }
            .dakhl-pdl-discount-badge {
                background: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                border-radius: 999px;
                padding: 1px 6px;
                font-size: 10.5px;
                font-weight: 800;
                line-height: 1.2;
                display: inline-flex;
                align-items: center;
                justify-content: center;
                box-shadow: 0 2px 6px rgba(0, 0, 0, 0.15);
            }

            /* Bottom Price Row: Final Price Number on Right, Toman SVG on Left */
            .dakhl-pdl-price-bottom {
                display: flex;
                align-items: flex-end;
                justify-content: flex-end;
                gap: 5px;
                width: 100%;
                direction: rtl;
            }
            .dakhl-pdl-final-num {
                font-weight: 900;
                font-size: 17.5px;
                color: #0f172a;
                letter-spacing: -0.4px;
                line-height: 1.1;
            }

            /* Official Dakhl Toman SVG Badge (Balanced 16px, Grounded Baseline Alignment & Pitch Black) */
            .dakhl-pdl-toman-box,
            .dakhl-pdl-toman-box .dakhl-toman-svg-badge,
            .dakhl-pdl-toman-box .dakhl-toman-custom {
                display: inline-flex !important;
                align-items: flex-end !important;
                vertical-align: baseline !important;
                line-height: 1 !important;
                padding: 0 !important;
                margin: 0 !important;
                margin-bottom: 2px !important;
                flex-shrink: 0 !important;
            }
            .dakhl-pdl-toman-box svg,
            .dakhl-pdl-toman-box .dakhl-toman-svg {
                display: inline-block !important;
                vertical-align: baseline !important;
                width: 16px !important;
                height: 15px !important;
                flex-shrink: 0 !important;
            }
            .dakhl-pdl-toman-box svg path,
            .dakhl-pdl-toman-box .dakhl-toman-svg path {
                fill: #000000 !important;
            }

            @media (min-width: 769px) {
                /* Beloved Hover Slide-up Button Over Price - Desktop Only */
                .dakhl-pdl-quick-buy {
                    position: absolute;
                    bottom: 0;
                    left: 0;
                    right: 0;
                    background: linear-gradient(180deg, rgba(239, 64, 86, 0.95), #dc2626);
                    color: #ffffff;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    gap: 6px;
                    padding: 9px 12px;
                    font-size: 11.5px;
                    font-weight: 800;
                    transform: translateY(100%);
                    opacity: 0;
                    transition: transform 0.3s cubic-bezier(0.2, 0.8, 0.2, 1), opacity 0.3s ease;
                    z-index: 6;
                    border-radius: 0 0 18px 18px;
                }
                .dakhl-pdl-quick-buy svg {
                    width: 14px;
                    height: 14px;
                    stroke: currentColor;
                    stroke-width: 2.5;
                    fill: none;
                }
                .dakhl-pdl-card:hover .dakhl-pdl-quick-buy {
                    transform: translateY(0);
                    opacity: 1;
                }
            }

            /* ==================== 5. 3 SCATTERED CARDS "SEE MORE" SLIDE (مشاهده بیشتر) ==================== */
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

            /* ==================== 6. RESPONSIVE BREAKPOINTS ==================== */
            /* Desktop Safety: strictly protect desktop from any bleed or corner sharpening */
            @media (min-width: 769px) {
                .dakhl-panoramic-lounge,
                .dakhl-panoramic-lounge.is-edge-to-edge,
                #<?php echo esc_attr($id); ?>.dakhl-panoramic-lounge.is-edge-to-edge,
                .elementor-widget-dakhl-product-carousel .dakhl-panoramic-lounge.is-edge-to-edge,
                .elementor-widget-dakhl-product-carousel .is-edge-to-edge {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    border-radius: <?php echo esc_attr($desktop_radius); ?> !important;
                    border: 1px solid rgba(255, 255, 255, 0.22) !important;
                }
                .dakhl-pdl-header-bar {
                    flex-direction: row;
                    align-items: center;
                    justify-content: space-between;
                }
            }

            /* Mobile Breakpoint: 1-line slim header & edge bleed only on mobile */
            @media (max-width: 768px) {
                #<?php echo esc_attr($id); ?>.dakhl-panoramic-lounge.is-edge-to-edge,
                .elementor-widget-dakhl-product-carousel .dakhl-panoramic-lounge.is-edge-to-edge,
                .dakhl-panoramic-lounge.is-edge-to-edge {
                    margin-left: -<?php echo $bleed_mobile; ?>px !important;
                    margin-right: -<?php echo $bleed_mobile; ?>px !important;
                    width: calc(100% + <?php echo ($bleed_mobile * 2); ?>px) !important;
                    border-radius: 0 !important;
                    border-left: none !important;
                    border-right: none !important;
                    max-width: unset !important;
                }

                #<?php echo esc_attr($id); ?>.dakhl-panoramic-lounge,
                .dakhl-panoramic-lounge {
                    padding: 10px 10px 14px 10px !important;
                    gap: 10px !important;
                }

                /* Header: Open, breathable, transparent, perfectly proportioned command strip */
                #<?php echo esc_attr($id); ?> .dakhl-pdl-header-bar,
                .elementor-widget-dakhl-product-carousel .dakhl-pdl-header-bar,
                .dakhl-panoramic-lounge .dakhl-pdl-header-bar,
                .dakhl-pdl-header-bar {
                    display: flex !important;
                    flex-direction: row !important;
                    flex-wrap: nowrap !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    padding: 0 0 8px 0 !important;
                    background: transparent !important;
                    background-color: transparent !important;
                    background-image: none !important;
                    border: none !important;
                    box-shadow: none !important;
                    backdrop-filter: none !important;
                    -webkit-backdrop-filter: none !important;
                    border-radius: 0 !important;
                    gap: 4px !important;
                    min-height: unset !important;
                    height: auto !important;
                    width: 100% !important;
                    box-sizing: border-box !important;
                }

                /* 1. Right: Bold Prominent Title (No badge icon on mobile) */
                #<?php echo esc_attr($id); ?> .dakhl-pdl-identity,
                .dakhl-pdl-identity {
                    display: flex !important;
                    align-items: center !important;
                    gap: 0 !important;
                    flex: 0 0 auto !important;
                    min-width: 0 !important;
                    text-align: right !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-badge-icon,
                .dakhl-pdl-badge-icon {
                    display: none !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-header-title,
                .dakhl-pdl-header-title {
                    font-size: 14px !important;
                    font-weight: 900 !important;
                    line-height: 1.2 !important;
                    white-space: nowrap !important;
                    overflow: visible !important;
                    text-overflow: clip !important;
                    color: #ffffff !important;
                    margin: 0 !important;
                    letter-spacing: -0.2px !important;
                    flex-shrink: 0 !important;
                }

                /* 2. Center: Countdown Timer (Prominent, clear digits) */
                #<?php echo esc_attr($id); ?> .dakhl-pdl-header-center,
                .dakhl-pdl-header-center {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    flex: 0 0 auto !important;
                    margin: 0 !important;
                    gap: 0 !important;
                }
                .dakhl-pdl-cat-tabs,
                .dakhl-pdl-timer-label-box,
                .dakhl-pdl-timer-sep-line {
                    display: none !important;
                }
                .dakhl-pdl-timer-center {
                    display: flex !important;
                    align-items: center !important;
                    margin: 0 !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-hud-timer,
                .dakhl-pdl-hud-timer {
                    background: transparent !important;
                    background-color: transparent !important;
                    border: none !important;
                    box-shadow: none !important;
                    padding: 0 !important;
                    height: auto !important;
                    gap: 2px !important;
                    backdrop-filter: none !important;
                    -webkit-backdrop-filter: none !important;
                }
                .dakhl-pdl-hud-digits {
                    display: flex !important;
                    direction: ltr !important;
                    align-items: center !important;
                    gap: 2px !important;
                }
                .dakhl-pdl-hud-block {
                    display: flex !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-chrono-plate,
                .dakhl-pdl-chrono-plate {
                    width: 23px !important;
                    height: 23px !important;
                    min-width: 23px !important;
                    max-width: 23px !important;
                    min-height: 23px !important;
                    max-height: 23px !important;
                    flex: 0 0 23px !important;
                    border-radius: 6px !important;
                    background: #ffffff !important;
                    box-shadow: 0 2px 5px rgba(0, 0, 0, 0.15) !important;
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    box-sizing: border-box !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-num,
                .dakhl-pdl-num {
                    font-size: 12px !important;
                    font-weight: 900 !important;
                    line-height: 1 !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-timer-colon,
                .dakhl-pdl-timer-colon {
                    display: flex !important;
                    flex-direction: column !important;
                    gap: 2px !important;
                    margin: 0 1px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-timer-colon i,
                .dakhl-pdl-timer-colon i {
                    width: 2.5px !important;
                    height: 2.5px !important;
                    border-radius: 50% !important;
                    background: #ffffff !important;
                    box-shadow: none !important;
                }

                /* 3. Left: Action Button (Compact Pill with "مشاهده همه" + Chevron on Mobile) */
                #<?php echo esc_attr($id); ?> .dakhl-pdl-actions,
                .dakhl-pdl-actions {
                    display: flex !important;
                    align-items: center !important;
                    justify-content: flex-end !important;
                    flex: 0 0 auto !important;
                    width: auto !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-action-capsule,
                .dakhl-pdl-action-capsule {
                    background: transparent !important;
                    background-color: transparent !important;
                    border: none !important;
                    box-shadow: none !important;
                    padding: 0 !important;
                    backdrop-filter: none !important;
                    -webkit-backdrop-filter: none !important;
                }
                .dakhl-pdl-nav-pair,
                .dakhl-pdl-action-sep,
                .dakhl-pdl-capsule-divider {
                    display: none !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-btn-link,
                .dakhl-pdl-btn-link {
                    display: inline-flex !important;
                    align-items: center !important;
                    justify-content: center !important;
                    gap: 4px !important;
                    width: auto !important;
                    height: 26px !important;
                    min-width: unset !important;
                    max-width: unset !important;
                    padding: 0 8px 0 6px !important;
                    border-radius: 999px !important;
                    background: rgba(255, 255, 255, 0.22) !important;
                    border: 1px solid rgba(255, 255, 255, 0.3) !important;
                    color: #ffffff !important;
                    text-decoration: none !important;
                    line-height: 1 !important;
                    transition: background 0.2s ease !important;
                    flex-shrink: 0 !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-btn-link:hover,
                .dakhl-pdl-btn-link:hover {
                    background: rgba(255, 255, 255, 0.35) !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-btn-link svg,
                .dakhl-pdl-btn-link svg {
                    width: 11px !important;
                    height: 11px !important;
                    stroke: #ffffff !important;
                    stroke-width: 2.5 !important;
                    fill: none !important;
                    display: inline-block !important;
                    margin: 0 !important;
                    flex-shrink: 0 !important;
                }
                .dakhl-pdl-btn-text-desktop {
                    display: none !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-btn-text-mobile,
                .dakhl-pdl-btn-text-mobile {
                    display: inline !important;
                    font-size: 11px !important;
                    font-weight: 700 !important;
                    color: #ffffff !important;
                    white-space: nowrap !important;
                    letter-spacing: -0.2px !important;
                    line-height: 1 !important;
                }

                /* 4. Product Cards: Completely remove red quick-buy bar & all hover effects on mobile */
                #<?php echo esc_attr($id); ?> .dakhl-pdl-quick-buy,
                .elementor-widget-dakhl-product-carousel .dakhl-pdl-quick-buy,
                .dakhl-panoramic-lounge .dakhl-pdl-quick-buy,
                .dakhl-pdl-quick-buy {
                    display: none !important;
                    visibility: hidden !important;
                    opacity: 0 !important;
                    transform: none !important;
                    pointer-events: none !important;
                }

                #<?php echo esc_attr($id); ?> .dakhl-pdl-card,
                .dakhl-pdl-card {
                    transition: none !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-card:hover,
                .dakhl-pdl-card:hover {
                    transform: none !important;
                    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.06) !important;
                    border-color: #f1f5f9 !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-card.is-wonder-deal:hover,
                .dakhl-pdl-card.is-wonder-deal:hover {
                    box-shadow: 0 4px 16px rgba(239, 64, 86, 0.08) !important;
                    border-color: rgba(239, 64, 86, 0.25) !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-card:hover .dakhl-pdl-img-wrap img,
                .dakhl-pdl-card:hover .dakhl-pdl-img-wrap img {
                    transform: none !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-card:hover .dakhl-pdl-card-title,
                .dakhl-pdl-card:hover .dakhl-pdl-card-title {
                    color: #1e293b !important;
                }
            }

            @media (max-width: 360px) {
                #<?php echo esc_attr($id); ?> .dakhl-pdl-header-title,
                .dakhl-pdl-header-title {
                    font-size: 13px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-chrono-plate,
                .dakhl-pdl-chrono-plate {
                    width: 21px !important;
                    height: 21px !important;
                    min-width: 21px !important;
                    max-width: 21px !important;
                    min-height: 21px !important;
                    max-height: 21px !important;
                    flex: 0 0 21px !important;
                    border-radius: 5px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-num,
                .dakhl-pdl-num {
                    font-size: 11px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-btn-link,
                .dakhl-pdl-btn-link {
                    width: auto !important;
                    min-width: unset !important;
                    max-width: unset !important;
                    height: 24px !important;
                    padding: 0 6px 0 5px !important;
                    gap: 3px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-btn-text-mobile,
                .dakhl-pdl-btn-text-mobile {
                    font-size: 10.5px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-pdl-btn-link svg,
                .dakhl-pdl-btn-link svg {
                    width: 10px !important;
                    height: 10px !important;
                }
            }
        </style>

        <div class="<?php echo esc_attr(implode(' ', $lounge_classes)); ?>" id="<?php echo esc_attr($id); ?>">
            
            <!-- 1. INTEGRATED COMMAND BAR HEADER -->
            <div class="dakhl-pdl-header-bar">
                
                <!-- Right: Theme Asset Icon + Single Bold Title -->
                <div class="dakhl-pdl-identity">
                    <div class="dakhl-pdl-badge-icon">
                        <?php if (!empty($asset_icon_svg)) : ?>
                            <?php echo $asset_icon_svg; ?>
                        <?php else : ?>
                            <svg viewBox="0 0 24 24"><path d="M12 2c1.5 3.5 4 6 4 9a6 6 0 1 1-12 0c0-3 2.5-5.5 4-9 1 2 2 3.5 4 0z"/></svg>
                        <?php endif; ?>
                    </div>
                    <?php if (!empty($settings['header_title'])) : ?>
                        <h3 class="dakhl-pdl-header-title"><?php echo esc_html($settings['header_title']); ?></h3>
                    <?php endif; ?>
                </div>

                <!-- Center: Category Pills & Digital HUD Capsule -->
                <div class="dakhl-pdl-header-center">
                    <?php if (!empty($selected_categories) && count($selected_categories) > 1 && $settings['show_cat_pills'] === 'yes') : ?>
                        <div class="dakhl-pdl-cat-tabs">
                            <button type="button" class="dakhl-pdl-cat-tab is-active" data-cat="all"><?php _e('همه', 'dakhl'); ?></button>
                            <?php foreach ($selected_categories as $cat_id) : 
                                $term = get_term(intval($cat_id), 'product_cat');
                                if ($term && !is_wp_error($term)) : ?>
                                    <button type="button" class="dakhl-pdl-cat-tab" data-cat="cat-<?php echo esc_attr($term->term_id); ?>"><?php echo esc_html($term->name); ?></button>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <?php if ($settings['show_timer'] === 'yes' && !empty($timer_date_val)) : ?>
                        <div class="dakhl-pdl-timer-center">
                            <div class="dakhl-pdl-hud-timer" data-type="<?php echo esc_attr($timer_mode); ?>" data-date="<?php echo esc_attr($timer_date_val); ?>">
                                <div class="dakhl-pdl-timer-label-box">
                                    <span class="dakhl-pdl-timer-txt"><?php echo esc_html(!empty($settings['timer_label_text']) ? $settings['timer_label_text'] : __('فرصت باقی‌مانده:', 'dakhl')); ?></span>
                                </div>
                                <span class="dakhl-pdl-timer-sep-line" aria-hidden="true"></span>
                                <div class="dakhl-pdl-hud-digits">
                                    <div class="dakhl-pdl-hud-block">
                                        <div class="dakhl-pdl-chrono-plate plate-h">
                                            <span class="dakhl-pdl-num">00</span>
                                        </div>
                                    </div>
                                    <div class="dakhl-pdl-timer-colon" aria-hidden="true"><i></i><i></i></div>
                                    <div class="dakhl-pdl-hud-block">
                                        <div class="dakhl-pdl-chrono-plate plate-m">
                                            <span class="dakhl-pdl-num">00</span>
                                        </div>
                                    </div>
                                    <div class="dakhl-pdl-timer-colon" aria-hidden="true"><i></i><i></i></div>
                                    <div class="dakhl-pdl-hud-block is-seconds">
                                        <div class="dakhl-pdl-chrono-plate plate-s">
                                            <span class="dakhl-pdl-num">00</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Left: Unified Action Capsule (Nav Arrows + Show All in One Pill) -->
                <div class="dakhl-pdl-actions">
                    <div class="dakhl-pdl-action-capsule">
                        <?php if ($settings['show_nav_arrows'] === 'yes') : ?>
                            <div class="dakhl-pdl-nav-pair">
                                <button type="button" class="dakhl-pdl-nav-btn dakhl-pdl-nav-prev" aria-label="<?php _e('قبلی', 'dakhl'); ?>" title="<?php _e('قبلی', 'dakhl'); ?>">
                                    <svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"></polyline></svg>
                                </button>
                                <button type="button" class="dakhl-pdl-nav-btn dakhl-pdl-nav-next" aria-label="<?php _e('بعدی', 'dakhl'); ?>" title="<?php _e('بعدی', 'dakhl'); ?>">
                                    <svg viewBox="0 0 24 24"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                </button>
                            </div>
                        <?php endif; ?>

                        <?php if ($settings['show_header_btn'] === 'yes') : 
                            $btn_link_attrs = '';
                            if (!empty($settings['header_btn_link']['url'])) {
                                $this->add_link_attributes('header_btn_link', $settings['header_btn_link']);
                                $btn_link_attrs = $this->get_render_attribute_string('header_btn_link');
                            }
                        ?>
                            <?php if ($settings['show_nav_arrows'] === 'yes') : ?>
                                <span class="dakhl-pdl-action-sep"></span>
                            <?php endif; ?>
                            <a href="<?php echo !empty($settings['header_btn_link']['url']) ? esc_url($settings['header_btn_link']['url']) : '#'; ?>" <?php echo $btn_link_attrs; ?> class="dakhl-pdl-btn-link">
                                <span class="dakhl-pdl-btn-text-desktop"><?php echo esc_html($settings['header_btn_text']); ?></span>
                                <span class="dakhl-pdl-btn-text-mobile"><?php _e('مشاهده همه', 'dakhl'); ?></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"></polyline></svg>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>

            </div>

            <!-- 2. FULL-WIDTH CAROUSEL AREA (Compact, generous space, no clipping) -->
            <div class="dakhl-pdl-swiper-wrap">
                <div class="swiper swiper-container dakhl-pdl-swiper" dir="rtl" data-settings="<?php echo esc_attr(json_encode($swiper_settings)); ?>">
                    <div class="swiper-wrapper">
                        
                        <!-- Product Slides -->
                        <?php if ($query->have_posts()) : while ($query->have_posts()) : $query->the_post(); 
                            global $product;
                            if (empty($product)) continue;
                            
                            $link        = get_permalink();
                            $title       = get_the_title();
                            $is_in_stock = $product->is_in_stock();
                            $is_on_sale  = $is_in_stock && $product->is_on_sale();
                            
                            $reg_price  = $product->get_regular_price();
                            $sale_price = $product->get_price();
                            
                            if ($product->is_type('variable')) {
                                $reg_price  = $product->get_variation_regular_price('min', true);
                                $sale_price = $product->get_variation_sale_price('min', true);
                            }
                            
                            $percentage = 0;
                            if ($is_on_sale && floatval($reg_price) > 0 && floatval($sale_price) < floatval($reg_price)) {
                                $percentage = round(((floatval($reg_price) - floatval($sale_price)) / floatval($reg_price)) * 100);
                            }

                            $card_classes = 'dakhl-pdl-card';
                            if ($is_on_sale) {
                                $card_classes .= ' is-wonder-deal';
                            }
                            if (!$is_in_stock) {
                                $card_classes .= ' is-out-of-stock';
                            }

                            // Extract category IDs for client-side category pill filtering
                            $prod_cat_ids = wp_get_post_terms(get_the_ID(), 'product_cat', ['fields' => 'ids']);
                            $cat_data_str = 'all';
                            if (!empty($prod_cat_ids) && !is_wp_error($prod_cat_ids)) {
                                foreach ($prod_cat_ids as $cid) {
                                    $cat_data_str .= ' cat-' . $cid;
                                }
                            }
                        ?>
                            <div class="swiper-slide" data-cats="<?php echo esc_attr($cat_data_str); ?>">
                                <a href="<?php echo esc_url($link); ?>" class="<?php echo esc_attr($card_classes); ?>">
                                    
                                    <!-- 1. Top Section: Edge-to-Edge Image (No badge on top, whole top section is image) -->
                                    <div class="dakhl-pdl-img-wrap">
                                        <?php echo woocommerce_get_product_thumbnail('woocommerce_thumbnail'); ?>
                                        <?php if (!$is_in_stock): ?>
                                            <span class="dakhl-out-of-stock-tag">ناموجود</span>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <!-- 2. Body Section -->
                                    <div class="dakhl-pdl-body">
                                        <!-- Title -->
                                        <h4 class="dakhl-pdl-card-title"><?php echo esc_html($title); ?></h4>

                                        <!-- Prices Area -->
                                        <div class="dakhl-pdl-price-wrap <?php echo !$is_in_stock ? 'is-out-of-stock' : ''; ?>">
                                            <?php if (!$is_in_stock): ?>
                                                <div class="dakhl-out-of-stock-price-lbl">ناموجود</div>
                                            <?php else: ?>
                                                <!-- Top Row: Crossed Price + Discount Badge Beside It -->
                                                <?php if ($is_on_sale && floatval($reg_price) > 0) : ?>
                                                    <div class="dakhl-pdl-price-top">
                                                        <del class="dakhl-pdl-reg-price"><?php echo esc_html($this->to_persian_num(number_format(floatval($reg_price)))); ?></del>
                                                        <?php if ($percentage > 0) : ?>
                                                            <span class="dakhl-pdl-discount-badge"><?php echo esc_html($this->to_persian_num($percentage)); ?>٪</span>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else : ?>
                                                    <div class="dakhl-pdl-price-top">
                                                        <span class="dakhl-pdl-price-empty"></span>
                                                    </div>
                                                <?php endif; ?>

                                                <!-- Bottom Row: Price Number on Right, Official Toman SVG on Left -->
                                                <div class="dakhl-pdl-price-bottom">
                                                    <span class="dakhl-pdl-final-num"><?php echo esc_html($this->to_persian_num(number_format(floatval($sale_price)))); ?></span>
                                                    
                                                    <span class="dakhl-pdl-toman-box">
                                                        <?php 
                                                        if (function_exists('dakhl_toman_svg')) {
                                                            echo dakhl_toman_svg('#000000', 'dakhl-pdl-toman-icon');
                                                        } elseif (class_exists('\\Dakhl\\Core\\DakhlCurrency')) {
                                                            echo \Dakhl\Core\DakhlCurrency::get_toman_svg('#000000', 'dakhl-pdl-toman-icon');
                                                        }
                                                        ?>
                                                    </span>
                                                </div>
                                            <?php endif; ?>
                                        </div>

                                        <?php if ($is_in_stock): ?>
                                        <!-- Beloved Hover Slide-up Button Over Price Area -->
                                        <div class="dakhl-pdl-quick-buy">
                                            <span><?php _e('مشاهده و خرید', 'dakhl'); ?></span>
                                            <svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </a>
                            </div>
                        <?php endwhile; wp_reset_postdata(); endif; ?>

                        <!-- 3. CREATIVE SHOW ALL PORTAL SLIDE -->
                        <?php if ($settings['show_last_slide'] === 'yes') : 
                            $portal_link = !empty($settings['show_all_link']['url']) ? $settings['show_all_link']['url'] : (!empty($settings['header_btn_link']['url']) ? $settings['header_btn_link']['url'] : '#');
                        ?>
                            <div class="swiper-slide dakhl-ct-more-slide" data-cats="all">
                                <a href="<?php echo esc_url($portal_link); ?>" class="dakhl-ct-more-card">
                                    <div class="dakhl-ct-more-inner">
                                        <div class="dakhl-ct-deck-stage">
                                            <div class="dakhl-ct-deck">
                                                <div class="dakhl-ct-deck-item is-card-1"><img src="<?php echo esc_url($preview_images[0]); ?>" alt="" loading="lazy" /></div>
                                                <div class="dakhl-ct-deck-item is-card-2"><img src="<?php echo esc_url($preview_images[1]); ?>" alt="" loading="lazy" /></div>
                                                <div class="dakhl-ct-deck-item is-card-3"><img src="<?php echo esc_url($preview_images[2]); ?>" alt="" loading="lazy" /></div>
                                            </div>
                                        </div>
                                        <div class="dakhl-ct-more-badge">
                                            <span class="dakhl-ct-more-title"><?php echo esc_html(!empty($settings['show_all_title']) ? $settings['show_all_title'] : __('مشاهده بیشتر', 'dakhl')); ?></span>
                                            <span class="dakhl-ct-more-arrow"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5M12 19l-7-7 7-7"/></svg></span>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        <?php endif; ?>

                    </div>
                </div>
            </div>

        </div>

        <!-- SCRIPT INITIALIZATION -->
        <script>
        (function() {
            function jalaliToGregorian(jy, jm, jd) {
                var gy = (jy <= 979) ? 621 : 1600;
                jy -= (jy <= 979) ? 0 : 979;
                var days = (365 * jy) + (Math.floor(jy / 33) * 8) + Math.floor(((jy % 33) + 3) / 4) + 78 + jd + ((jm < 7) ? (jm - 1) * 31 : ((jm - 7) * 30) + 186);
                gy += 400 * Math.floor(days / 146097);
                days %= 146097;
                if (days > 36524) {
                    gy += 100 * Math.floor(--days / 36524);
                    days %= 36524;
                    if (days >= 365) days++;
                }
                gy += 4 * Math.floor(days / 1461);
                days %= 1461;
                if (days > 365) {
                    gy += Math.floor((days - 1) / 365);
                    days = (days - 1) % 365;
                }
                var gd = days + 1;
                var sal_a = [0, 31, ((gy % 4 === 0 && gy % 100 !== 0) || (gy % 400 === 0)) ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
                var gm;
                for (gm = 0; gm < 13 && gd > sal_a[gm]; gm++) gd -= sal_a[gm];
                return [gy, gm, gd];
            }

            function toFaDigit(n) {
                var fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
                return String(n).replace(/[0-9]/g, function(d) { return fa[d]; });
            }

            function parseTargetDate(dateStr, timerType) {
                if (timerType === 'evergreen') {
                    var now = new Date();
                    return new Date(now.getFullYear(), now.getMonth(), now.getDate(), 23, 59, 59).getTime();
                }

                if (!dateStr) return null;
                var normalized = dateStr.replace(/[۰-۹]/g, function(d) {
                    return d.charCodeAt(0) - 1776;
                }).trim();

                var match = normalized.match(/^(\d{4})[\/\-](\d{1,2})[\/\-](\d{1,2})(?:\s+(\d{1,2}):(\d{1,2})(?::(\d{1,2}))?)?$/);
                if (match) {
                    var y = parseInt(match[1], 10);
                    var m = parseInt(match[2], 10);
                    var d = parseInt(match[3], 10);
                    var h = match[4] ? parseInt(match[4], 10) : 0;
                    var min = match[5] ? parseInt(match[5], 10) : 0;
                    var sec = match[6] ? parseInt(match[6], 10) : 0;

                    if (y >= 1300 && y <= 1500) {
                        var g = jalaliToGregorian(y, m, d);
                        return new Date(g[0], g[1] - 1, g[2], h, min, sec).getTime();
                    } else {
                        return new Date(y, m - 1, d, h, min, sec).getTime();
                    }
                }
                return new Date(normalized.replace(/-/g, "/")).getTime();
            }

            var initTimer = function($wrapper) {
                var $timer = $wrapper.find('.dakhl-pdl-hud-timer');
                if (!$timer.length) return;

                var existingInterval = $timer.data('timer-interval');
                if (existingInterval) {
                    clearInterval(existingInterval);
                }

                var timerType = $timer.data('type') || 'evergreen';
                var dateRaw = $timer.data('date');
                var targetTimestamp = parseTargetDate(dateRaw, timerType);

                var $numH = $timer.find('.plate-h .dakhl-pdl-num');
                var $numM = $timer.find('.plate-m .dakhl-pdl-num');
                var $numS = $timer.find('.plate-s .dakhl-pdl-num');

                if (targetTimestamp && !isNaN(targetTimestamp)) {
                    var updateTimer = function() {
                        var now = new Date().getTime();
                        var distance = targetTimestamp - now;
                        
                        if (distance <= 0) {
                            if (timerType === 'evergreen') {
                                targetTimestamp = parseTargetDate('evergreen', 'evergreen');
                                distance = targetTimestamp - now;
                            } else {
                                $numH.text('۰۰');
                                $numM.text('۰۰');
                                $numS.text('۰۰');
                                return;
                            }
                        }
                        
                        var hours   = Math.floor(distance / (1000 * 60 * 60));
                        var minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
                        var seconds = Math.floor((distance % (1000 * 60)) / 1000);

                        var hStr = toFaDigit(('0' + hours).slice(-2));
                        var mStr = toFaDigit(('0' + minutes).slice(-2));
                        var sStr = toFaDigit(('0' + seconds).slice(-2));

                        $numH.text(hStr);
                        $numM.text(mStr);
                        $numS.text(sStr);
                    };
                    
                    updateTimer();
                    var timerId = setInterval(updateTimer, 1000);
                    $timer.data('timer-interval', timerId);
                }
            };

            var initCarousel = function($wrapper) {
                var $container = $wrapper.find('.dakhl-pdl-swiper');
                if (!$container.length) return;
                
                var settings = $container.data('settings');
                if (typeof settings === 'string') {
                    try { settings = JSON.parse(settings); } catch(e){}
                }
                settings = settings || {};

                var nextBtn = $wrapper.find('.dakhl-pdl-nav-next')[0];
                var prevBtn = $wrapper.find('.dakhl-pdl-nav-prev')[0];
                if (nextBtn && prevBtn) {
                    settings.navigation = {
                        nextEl: nextBtn,
                        prevEl: prevBtn
                    };
                } else {
                    delete settings.navigation;
                }

                settings.observer = true;
                settings.observeParents = true;
                settings.grabCursor = true;
                settings.simulateTouch = true;
                settings.allowTouchMove = true;
                settings.preventClicks = true;
                settings.preventClicksPropagation = true;

                // Ensure compatibility with Swiper 5/6/7/8/9/10/11 for freeMode
                if (settings.freeMode) {
                    if (typeof Swiper !== 'undefined' && Swiper.version && parseInt(Swiper.version, 10) < 7) {
                        settings.freeMode = true;
                        settings.freeModeMomentum = true;
                        settings.freeModeSticky = false;
                    }
                }

                var swiperInstance = null;

                var setupNavigation = function(instance) {
                    if (!instance) return;

                    var $nextBtn = $wrapper.find('.dakhl-pdl-nav-next');
                    var $prevBtn = $wrapper.find('.dakhl-pdl-nav-prev');

                    $nextBtn.off('click.dakhlNav').on('click.dakhlNav', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        if (instance.slideNext) instance.slideNext();
                    });
                    $prevBtn.off('click.dakhlNav').on('click.dakhlNav', function(e) {
                        e.preventDefault();
                        e.stopPropagation();
                        if (instance.slidePrev) instance.slidePrev();
                    });

                    var updateArrows = function() {
                        if (!instance) return;
                        if (instance.params && instance.params.loop) {
                            $nextBtn.removeClass('swiper-button-disabled');
                            $prevBtn.removeClass('swiper-button-disabled');
                            return;
                        }
                        if (instance.isBeginning) {
                            $prevBtn.addClass('swiper-button-disabled');
                        } else {
                            $prevBtn.removeClass('swiper-button-disabled');
                        }
                        if (instance.isEnd) {
                            $nextBtn.addClass('swiper-button-disabled');
                        } else {
                            $nextBtn.removeClass('swiper-button-disabled');
                        }
                    };

                    if (instance.on) {
                        instance.on('slideChange', updateArrows);
                        instance.on('init', updateArrows);
                        instance.on('setTranslate', updateArrows);
                        instance.on('transitionEnd', updateArrows);
                        instance.on('reachBeginning', updateArrows);
                        instance.on('reachEnd', updateArrows);
                        instance.on('fromEdge', updateArrows);
                    }
                    updateArrows();
                };

                var setupFannedCards = function(instance) {
                    var $moreCard = $wrapper.find('.dakhl-ct-more-card');
                    var hasFanned = false;

                    var triggerFanned = function() {
                        if (hasFanned) return;
                        if (!$moreCard.length) $moreCard = $wrapper.find('.dakhl-ct-more-card');
                        if ($moreCard.length && !$moreCard.hasClass('is-fanned')) {
                            $moreCard.addClass('is-fanned');
                            hasFanned = true;
                            if ($container[0] && $container[0]._dakhlDeckObserver) {
                                try { $container[0]._dakhlDeckObserver.disconnect(); } catch(e){}
                            }
                        }
                    };

                    var checkFannedState = function() {
                        if (hasFanned || !instance) return;
                        if (instance.isEnd || (typeof instance.progress === 'number' && instance.progress >= 0.88)) {
                            triggerFanned();
                        }
                    };

                    if (instance && instance.on) {
                        instance.on('setTranslate', checkFannedState);
                        instance.on('transitionEnd', checkFannedState);
                        instance.on('reachEnd', triggerFanned);
                        instance.on('slideChange', checkFannedState);
                    }

                    // Hardware-accelerated IntersectionObserver: triggers instantly when slide begins entering view!
                    if ('IntersectionObserver' in window && $moreCard.length && $container[0]) {
                        if ($container[0]._dakhlDeckObserver) {
                            try { $container[0]._dakhlDeckObserver.disconnect(); } catch(e){}
                        }
                        var deckObserver = new IntersectionObserver(function(entries) {
                            entries.forEach(function(entry) {
                                if (!hasFanned && entry.isIntersecting && entry.intersectionRatio >= 0.15) {
                                    triggerFanned();
                                }
                            });
                        }, {
                            root: $container[0],
                            threshold: [0.15, 0.4]
                        });
                        deckObserver.observe($moreCard[0]);
                        $container[0]._dakhlDeckObserver = deckObserver;
                    }

                    checkFannedState();
                };

                var startSwiper = function() {
                    try {
                        if ($container[0] && $container[0].swiper) {
                            $container[0].swiper.destroy(true, true);
                        }
                        if (typeof Swiper !== 'undefined') {
                            swiperInstance = new Swiper($container[0], settings);
                            setupNavigation(swiperInstance);
                            setupFannedCards(swiperInstance);
                        } else if (window.elementorFrontend && elementorFrontend.utils && elementorFrontend.utils.swiper) {
                            new elementorFrontend.utils.swiper($container, settings).then(function(instance) {
                                swiperInstance = instance;
                                setupNavigation(swiperInstance);
                                setupFannedCards(swiperInstance);
                            });
                        }
                    } catch(err) {
                        console.error('Dakhl Swiper init error:', err);
                    }
                };

                startSwiper();

                // Category Quick Tabs Client-Side Filter
                $wrapper.find('.dakhl-pdl-cat-tab').off('click').on('click', function(e) {
                    e.preventDefault();
                    var $tab = jQuery(this);
                    var targetCat = $tab.data('cat');

                    $wrapper.find('.dakhl-pdl-cat-tab').removeClass('is-active');
                    $tab.addClass('is-active');

                    $container.find('.swiper-slide').each(function() {
                        var $slide = jQuery(this);
                        var cats = ($slide.data('cats') || '').split(' ');
                        if (targetCat === 'all' || cats.indexOf(targetCat) !== -1) {
                            $slide.removeClass('is-hidden-by-cat');
                        } else {
                            $slide.addClass('is-hidden-by-cat');
                        }
                    });

                    if (swiperInstance) {
                        if (swiperInstance.update) swiperInstance.update();
                        if (swiperInstance.slideTo) swiperInstance.slideTo(0, 300);
                    } else if ($container[0] && $container[0].swiper) {
                        $container[0].swiper.update();
                        $container[0].swiper.slideTo(0, 300);
                    }
                });
            };

            var initWidget = function() {
                var $wrapper = jQuery('#<?php echo esc_js($id); ?>');
                if (!$wrapper.length) return;

                initTimer($wrapper);
                initCarousel($wrapper);
            };

            var runInit = function() {
                initWidget();
            };

            jQuery(document).ready(runInit);
            jQuery(window).on('load', runInit);

            if (window.elementorFrontend && window.elementorFrontend.hooks) {
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-product-carousel.default', function() {
                    runInit();
                });
            }
        })();
        </script>
        <?php
    }
}
