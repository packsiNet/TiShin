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

/**
 * Rokhsar Bento Grid Articles Widget for Elementor
 */
class DakhlArticlesBentoWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-articles-bento';
    }

    public function get_title() {
        return __('بنتو گرید مقالات رخسار', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-gallery-grid';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    public function get_keywords() {
        return ['مقاله', 'پست', 'وبلاگ', 'بنتو', 'گرید', 'اخبار', 'bento', 'articles', 'blog', 'posts'];
    }

    /**
     * Get Categories for Selection
     */
    private function get_post_categories() {
        $options = ['' => __('— همه دسته‌بندی‌ها —', 'dakhl')];
        $categories = get_categories([
            'orderby'    => 'name',
            'order'      => 'ASC',
            'hide_empty' => false,
        ]);
        if (!empty($categories) && !is_wp_error($categories)) {
            foreach ($categories as $cat) {
                $options[$cat->term_id] = $cat->name . ' (' . $cat->count . ')';
            }
        }
        return $options;
    }

    /**
     * Format timestamp or post date to Persian Date (e.g. ۱۱ شهریور ۱۴۰۵)
     */
    public static function get_persian_date($post_id = null) {
        if (!$post_id) {
            $post_id = get_the_ID();
        }
        $timestamp = get_post_time('U', false, $post_id);

        if (function_exists('jdate')) {
            $formatted = jdate('j F Y', $timestamp);
            if (class_exists('\Dakhl\Core\Helper')) {
                return \Dakhl\Core\Helper::to_persian_num($formatted);
            }
            return $formatted;
        }

        $gy = (int) date('Y', $timestamp);
        $gm = (int) date('n', $timestamp);
        $gd = (int) date('j', $timestamp);

        if (class_exists('\Dakhl\Core\Helper') && method_exists('\Dakhl\Core\Helper', 'gregorian_to_jalali')) {
            list($jy, $jm, $jd) = \Dakhl\Core\Helper::gregorian_to_jalali($gy, $gm, $gd);
            $months = [
                1 => 'فروردین', 2 => 'اردیبهشت', 3 => 'خرداد',
                4 => 'تیر', 5 => 'مرداد', 6 => 'شهریور',
                7 => 'مهر', 8 => 'آبان', 9 => 'آذر',
                10 => 'دی', 11 => 'بهمن', 12 => 'اسفند'
            ];
            $month_name = isset($months[$jm]) ? $months[$jm] : '';
            $date_str = "{$jd} {$month_name} {$jy}";
            return \Dakhl\Core\Helper::to_persian_num($date_str);
        }

        return get_the_date('j F Y', $post_id);
    }

    /**
     * Register Widget Controls
     */
    protected function register_controls() {

        // =========================================================================
        // TAB: CONTENT -> SECTION: HEADER
        // =========================================================================
        $this->start_controls_section(
            'section_header',
            [
                'label' => __('سربرگ و عنوان', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_header',
            [
                'label'        => __('نمایش سربرگ', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'title_highlight',
            [
                'label'       => __('کلمه شاخص عنوان (رنگ متمایز)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'برترین',
                'placeholder' => 'برترین',
                'condition'   => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'title_regular',
            [
                'label'       => __('متن اصلی عنوان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'اخبار',
                'placeholder' => 'اخبار و مقالات',
                'condition'   => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'subtitle',
            [
                'label'       => __('متن زیرعنوان / شعار', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'ضمانت قیمت و کیفیت',
                'placeholder' => 'توضیح کوتاه کنار عنوان',
                'condition'   => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'show_dashed_line',
            [
                'label'        => __('نمایش خط‌چین جداکننده', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'show_header_btn',
            [
                'label'        => __('نمایش دکمه سربرگ (مشاهده بیشتر)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'header_btn_text',
            [
                'label'       => __('متن دکمه سربرگ', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'مشاهده بیشتر',
                'condition'   => [
                    'show_header'     => 'yes',
                    'show_header_btn' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'header_btn_link',
            [
                'label'       => __('لینک دکمه سربرگ', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => 'https://example.com/blog',
                'default'     => [
                    'url' => get_permalink(get_option('page_for_posts')) ?: home_url('/blog'),
                ],
                'condition'   => [
                    'show_header'     => 'yes',
                    'show_header_btn' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB: CONTENT -> SECTION: QUERY
        // =========================================================================
        $this->start_controls_section(
            'section_query',
            [
                'label' => __('فیلتر و کوئری مقالات', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'category_id',
            [
                'label'   => __('انتخاب دسته‌بندی', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'options' => $this->get_post_categories(),
                'default' => '',
            ]
        );

        $this->add_control(
            'posts_count',
            [
                'label'       => __('تعداد مقالات', 'dakhl'),
                'type'        => Controls_Manager::NUMBER,
                'min'         => 3,
                'max'         => 20,
                'step'        => 1,
                'default'     => 5,
                'description' => __('برای ساختار بنتو ۵ کارته استاندارد پیشنهاد می‌شود عدد ۵ یا ۱۰ انتخاب شود.', 'dakhl'),
            ]
        );

        $this->add_control(
            'orderby',
            [
                'label'   => __('مرتب‌سازی بر اساس', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'date',
                'options' => [
                    'date'          => __('تاریخ انتشار (جدیدترین)', 'dakhl'),
                    'title'         => __('عنوان نوشته', 'dakhl'),
                    'comment_count' => __('تعداد دیدگاه‌ها', 'dakhl'),
                    'rand'          => __('تصادفی (رندوم)', 'dakhl'),
                    'modified'      => __('آخرین به‌روزرسانی', 'dakhl'),
                ],
            ]
        );

        $this->add_control(
            'order',
            [
                'label'   => __('ترتیب چیدمان', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'DESC',
                'options' => [
                    'DESC' => __('نزولی (از جدید به قدیم)', 'dakhl'),
                    'ASC'  => __('صعودی (از قدیم به جدید)', 'dakhl'),
                ],
            ]
        );

        $this->add_control(
            'exclude_current',
            [
                'label'        => __('عدم نمایش نوشته فعلی (در صفحه مقاله)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'fallback_image',
            [
                'label'       => __('تصویر جایگزین (اگر مقاله عکس شاخص نداشت)', 'dakhl'),
                'type'        => Controls_Manager::MEDIA,
                'default'     => [
                    'url' => Utils::get_placeholder_image_src(),
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB: CONTENT -> SECTION: BENTO LAYOUT & SIZING
        // =========================================================================
        $this->start_controls_section(
            'section_bento_layout',
            [
                'label' => __('تنظیمات ساختار و ابعاد بنتو گرید', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'bento_style',
            [
                'label'   => __('الگوی چیدمان بنتو دسکتاپ', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'screenshot',
                'options' => [
                    'screenshot'  => __('الگوی ۵ کارته نامتقارن (مطابق عکس - پوشش ۱۰۰٪)', 'dakhl'),
                    'alternating' => __('الگوی متناوب نامتقارن (معکوس در تکرار ۵ تایی دوم)', 'dakhl'),
                ],
            ]
        );

        $this->add_responsive_control(
            'grid_height',
            [
                'label'      => __('ارتفاع هر بلوک بنتو دسکتاپ (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 400,
                        'max' => 900,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 540,
                ],
                'tablet_default' => [
                    'unit' => 'px',
                    'size' => 480,
                ],
            ]
        );

        $this->add_responsive_control(
            'grid_gap',
            [
                'label'      => __('فاصله بین کارت‌ها (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 6,
                        'max' => 40,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 16,
                ],
                'tablet_default' => [
                    'unit' => 'px',
                    'size' => 12,
                ],
                'mobile_default' => [
                    'unit' => 'px',
                    'size' => 12,
                ],
            ]
        );

        $this->add_control(
            'mobile_mode',
            [
                'label'        => __('حالت نمایش در موبایل', 'dakhl'),
                'type'         => Controls_Manager::SELECT,
                'default'      => 'scroll',
                'options'      => [
                    'scroll' => __('اسکرول افقی روان (مشابه تصویر)', 'dakhl'),
                    'grid'   => __('ستون‌های ساده عمودی', 'dakhl'),
                ],
            ]
        );

        $this->add_control(
            'edge_to_edge',
            [
                'label'        => __('چسبیدن به لبه‌های صفحه در گوشی (Edge to Edge)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('گسترش ویجت به تمام‌عرض صفحه نمایش (100vw) و خنثی کردن فاصله‌های خالی کانتینر در موبایل.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'mobile_side_padding',
            [
                'label'       => __('فاصله شروع کارت‌ها از لبه صفحه در موبایل (px)', 'dakhl'),
                'type'        => Controls_Manager::SLIDER,
                'range'       => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'     => [
                    'size' => 12,
                ],
                'tablet_default' => [
                    'size' => 12,
                ],
                'mobile_default' => [
                    'size' => 12,
                ],
                'description' => __('برای چسبیدن کامل کارت‌ها به لبه صفحه، این مقدار را روی 0 قرار دهید.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'mobile_header_side_padding',
            [
                'label'       => __('فاصله کناره‌های هدر در موبایل (px)', 'dakhl'),
                'type'        => Controls_Manager::SLIDER,
                'range'       => [
                    'px' => [
                        'min' => 0,
                        'max' => 50,
                    ],
                ],
                'default'     => [
                    'size' => 16,
                ],
                'tablet_default' => [
                    'size' => 16,
                ],
                'mobile_default' => [
                    'size' => 16,
                ],
                'description' => __('فاصله عنوان و دکمه هدر از لبه صفحه نمایش در موبایل.', 'dakhl'),
            ]
        );

        $this->add_responsive_control(
            'mobile_card_width',
            [
                'label'      => __('عرض کارت در اسکرول موبایل', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['%', 'px', 'vw'],
                'range'      => [
                    '%'  => ['min' => 50, 'max' => 100],
                    'px' => ['min' => 200, 'max' => 450],
                    'vw' => ['min' => 50, 'max' => 95],
                ],
                'default' => [
                    'unit' => '%',
                    'size' => 82,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-articles-container.mobile-scroll .dakhl-bento-card' => 'flex: 0 0 {{SIZE}}{{UNIT}} !important; width: {{SIZE}}{{UNIT}} !important; min-width: {{SIZE}}{{UNIT}} !important;',
                ],
                'condition' => [
                    'mobile_mode' => 'scroll',
                ],
            ]
        );

        $this->add_responsive_control(
            'mobile_card_height',
            [
                'label'      => __('ارتفاع کارت در اسکرول موبایل (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => [
                        'min' => 180,
                        'max' => 500,
                    ],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 260,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-articles-container.mobile-scroll .dakhl-bento-card' => 'height: {{SIZE}}{{UNIT}} !important; min-height: {{SIZE}}{{UNIT}} !important;',
                ],
                'condition' => [
                    'mobile_mode' => 'scroll',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB: CONTENT -> SECTION: CARD ELEMENTS
        // =========================================================================
        $this->start_controls_section(
            'section_elements',
            [
                'label' => __('المان‌ها و جزئیات روی کارت‌ها', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'show_badge',
            [
                'label'        => __('نمایش برچسب دسته‌بندی', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_title',
            [
                'label'        => __('نمایش عنوان مقاله', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'title_tag',
            [
                'label'   => __('تگ عنوان (HTML Tag)', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'h3',
                'options' => [
                    'h2'   => 'H2',
                    'h3'   => 'H3',
                    'h4'   => 'H4',
                    'h5'   => 'H5',
                    'div'  => 'div',
                    'span' => 'span',
                ],
                'condition' => ['show_title' => 'yes'],
            ]
        );

        $this->add_control(
            'show_author',
            [
                'label'        => __('نمایش نام نویسنده', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_avatar',
            [
                'label'        => __('نمایش آواتار نویسنده', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['show_author' => 'yes'],
            ]
        );

        $this->add_control(
            'show_date',
            [
                'label'        => __('نمایش تاریخ انتشار', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'show_card_button',
            [
                'label'        => __('نمایش دکمه مشاهده در کارت تمام‌قد چپ', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'card_button_text',
            [
                'label'       => __('متن دکمه روی کارت', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => 'مشاهده بیشتر',
                'condition'   => ['show_card_button' => 'yes'],
            ]
        );

        $this->add_control(
            'open_new_tab',
            [
                'label'        => __('باز شدن لینک در برگه جدید', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'no',
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB: STYLE -> SECTION: HEADER STYLE
        // =========================================================================
        $this->start_controls_section(
            'section_style_header',
            [
                'label'     => __('استایل سربرگ و تیتر', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'color_title_highlight',
            [
                'label'     => __('رنگ کلمه شاخص عنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-title-highlight' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'color_title_regular',
            [
                'label'     => __('رنگ متن اصلی عنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1e293b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-title-regular' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bento-title',
            ]
        );

        $this->add_control(
            'color_subtitle',
            [
                'label'     => __('رنگ زیرعنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#64748b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-subtitle' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'subtitle_typography',
                'label'    => __('تایپوگرافی زیرعنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bento-subtitle',
            ]
        );

        $this->add_control(
            'color_dashed_line',
            [
                'label'     => __('رنگ خط‌چین جداکننده', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#cbd5e1',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-dashed-line' => 'border-color: {{VALUE}} !important;',
                ],
                'condition' => ['show_dashed_line' => 'yes'],
            ]
        );

        $this->add_control(
            'color_accent_bar',
            [
                'label'     => __('رنگ خط نشانگر کنار دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-accent-bar' => 'background-color: {{VALUE}} !important;',
                ],
                'condition' => ['show_header_btn' => 'yes'],
            ]
        );

        $this->add_control(
            'heading_header_btn_style',
            [
                'label'     => __('استایل دکمه مشاهده بیشتر', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
                'condition' => ['show_header_btn' => 'yes'],
            ]
        );

        $this->add_control(
            'btn_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-header-btn' => 'background-color: {{VALUE}} !important;',
                ],
                'condition' => ['show_header_btn' => 'yes'],
            ]
        );

        $this->add_control(
            'btn_text_color',
            [
                'label'     => __('رنگ متن دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-header-btn' => 'color: {{VALUE}} !important;',
                ],
                'condition' => ['show_header_btn' => 'yes'],
            ]
        );

        $this->add_control(
            'btn_hover_bg',
            [
                'label'     => __('رنگ هاور دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#be123c',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-header-btn:hover' => 'background-color: {{VALUE}} !important;',
                ],
                'condition' => ['show_header_btn' => 'yes'],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'      => 'header_btn_typography',
                'label'     => __('تایپوگرافی دکمه', 'dakhl'),
                'selector'  => '{{WRAPPER}} .dakhl-bento-header-btn',
                'condition' => ['show_header_btn' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'btn_padding',
            [
                'label'      => __('فاصله داخلی دکمه (Padding)', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em'],
                'default'    => [
                    'top'      => '8',
                    'right'    => '20',
                    'bottom'   => '8',
                    'left'     => '20',
                    'unit'     => 'px',
                    'isLinked' => false,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-bento-header-btn' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
                'condition'  => ['show_header_btn' => 'yes'],
            ]
        );

        $this->add_responsive_control(
            'header_margin_bottom',
            [
                'label'      => __('فاصله سربرگ تا کارت‌ها (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 60],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 24,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-header' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB: STYLE -> SECTION: CARDS GENERAL STYLE
        // =========================================================================
        $this->start_controls_section(
            'section_style_cards',
            [
                'label' => __('استایل کلی کارت‌ها و تصاویر', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_responsive_control(
            'card_border_radius',
            [
                'label'      => __('گردی گوشه‌های کارت (Border Radius)', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', '%'],
                'default'    => [
                    'top'      => '24',
                    'right'    => '24',
                    'bottom'   => '24',
                    'left'     => '24',
                    'unit'     => 'px',
                    'isLinked' => true,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-bento-card' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                    '{{WRAPPER}} .dakhl-bento-card-bg img' => 'border-radius: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'overlay_gradient_start',
            [
                'label'     => __('رنگ شروع گرادینت تیره (بالا)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(0, 0, 0, 0.05)',
                'selectors' => [
                    '{{WRAPPER}}' => '--dakhl-bento-grad-start: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'overlay_gradient_mid',
            [
                'label'     => __('رنگ میانه گرادینت تیره', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(0, 0, 0, 0.45)',
                'selectors' => [
                    '{{WRAPPER}}' => '--dakhl-bento-grad-mid: {{VALUE}};',
                ],
            ]
        );

        $this->add_control(
            'overlay_gradient_end',
            [
                'label'     => __('رنگ انتهای گرادینت تیره (پایین)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(0, 0, 0, 0.92)',
                'selectors' => [
                    '{{WRAPPER}}' => '--dakhl-bento-grad-end: {{VALUE}};',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('کادر دور کارت‌ها', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bento-card',
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_box_shadow',
                'label'    => __('سایه کارت‌ها', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bento-card',
            ]
        );

        $this->add_control(
            'card_hover_effect',
            [
                'label'   => __('افکت هاور کارت', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'zoom',
                'options' => [
                    'zoom' => __('بزرگ‌نمایی ملایم تصویر (Zoom)', 'dakhl'),
                    'lift' => __('شناور شدن و بالا آمدن کارت (Lift)', 'dakhl'),
                    'glow' => __('درخشش لبه‌ها (Glow)', 'dakhl'),
                    'none' => __('بدون افکت', 'dakhl'),
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB: STYLE -> SECTION: TITLE STYLE
        // =========================================================================
        $this->start_controls_section(
            'section_style_title',
            [
                'label'     => __('استایل عنوان مقالات', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_title' => 'yes'],
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان مقاله', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-card-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'title_hover_color',
            [
                'label'     => __('رنگ عنوان در حالت هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#fca5a5',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-card:hover .dakhl-bento-card-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'card_title_typography',
                'label'    => __('تایپوگرافی عنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bento-card-title',
            ]
        );

        $this->add_control(
            'title_line_clamp',
            [
                'label'   => __('حداکثر تعداد خطوط عنوان', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => '2',
                'options' => [
                    '1'    => '۱ خط',
                    '2'    => '۲ خط',
                    '3'    => '۳ خط',
                    'none' => 'بدون محدودیت',
                ],
            ]
        );

        $this->add_responsive_control(
            'title_margin_bottom',
            [
                'label'      => __('فاصله عنوان تا متادیتا (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 4, 'max' => 30],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 12,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-card-title' => 'margin-bottom: {{SIZE}}{{UNIT}};',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB: STYLE -> SECTION: BADGE STYLE
        // =========================================================================
        $this->start_controls_section(
            'section_style_badge',
            [
                'label'     => __('استایل نشان دسته‌بندی (Badge)', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_badge' => 'yes'],
            ]
        );

        $this->add_control(
            'badge_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه نشان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(0, 0, 0, 0.45)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-badge' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'badge_text_color',
            [
                'label'     => __('رنگ متن نشان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-badge' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'badge_blur',
            [
                'label'      => __('میزان تاری شیشه‌ای (Backdrop Blur px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => ['min' => 0, 'max' => 25],
                ],
                'default' => [
                    'size' => 8,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-badge' => 'backdrop-filter: blur({{SIZE}}px) !important; -webkit-backdrop-filter: blur({{SIZE}}px) !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'badge_typography',
                'label'    => __('تایپوگرافی نشان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bento-badge',
            ]
        );

        $this->add_responsive_control(
            'badge_border_radius',
            [
                'label'      => __('گردی گوشه‌های نشان', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 50],
                ],
                'default' => [
                    'unit' => 'px',
                    'size' => 20,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-badge' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'badge_padding',
            [
                'label'      => __('فاصله داخلی (Padding)', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px'],
                'default'    => [
                    'top'      => '6',
                    'right'    => '14',
                    'bottom'   => '6',
                    'left'     => '14',
                    'unit'     => 'px',
                    'isLinked' => false,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-bento-badge' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB: STYLE -> SECTION: META (AUTHOR & DATE) STYLE
        // =========================================================================
        $this->start_controls_section(
            'section_style_meta',
            [
                'label' => __('استایل نویسنده و تاریخ', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'meta_color',
            [
                'label'     => __('رنگ متادیتا (نویسنده و تاریخ)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.75)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-author-name' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-bento-date' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'meta_typography',
                'label'    => __('تایپوگرافی متادیتا', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bento-author-name, {{WRAPPER}} .dakhl-bento-date',
            ]
        );

        $this->add_responsive_control(
            'avatar_size',
            [
                'label'      => __('اندازه آواتار (px)', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'range'      => [
                    'px' => ['min' => 16, 'max' => 48],
                ],
                'default' => [
                    'size' => 24,
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-avatar' => 'width: {{SIZE}}px !important; height: {{SIZE}}px !important;',
                ],
                'condition' => [
                    'show_author' => 'yes',
                    'show_avatar' => 'yes',
                ],
            ]
        );

        $this->end_controls_section();

        // =========================================================================
        // TAB: STYLE -> SECTION: CARD BUTTON STYLE
        // =========================================================================
        $this->start_controls_section(
            'section_style_card_button',
            [
                'label'     => __('استایل دکمه روی کارت', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_card_button' => 'yes'],
            ]
        );

        $this->add_control(
            'card_btn_bg_color',
            [
                'label'     => __('رنگ پس‌زمینه دکمه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(0, 0, 0, 0.45)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-card-btn' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'card_btn_text_color',
            [
                'label'     => __('رنگ متن دکمه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-card-btn' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'card_btn_border_color',
            [
                'label'     => __('رنگ کادر دکمه کارت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(255, 255, 255, 0.25)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-bento-card-btn' => 'border-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'card_btn_typography',
                'label'    => __('تایپوگرافی دکمه کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-bento-card-btn',
            ]
        );

        $this->end_controls_section();
    }

    /**
     * Render Widget
     */
    protected function render() {
        $settings = $this->get_settings_for_display();
        $id = 'dakhl-bento-' . $this->get_id();

        // Query Arguments
        $args = [
            'post_type'      => 'post',
            'post_status'    => 'publish',
            'posts_per_page' => !empty($settings['posts_count']) ? intval($settings['posts_count']) : 5,
            'orderby'        => !empty($settings['orderby']) ? $settings['orderby'] : 'date',
            'order'          => !empty($settings['order']) ? $settings['order'] : 'DESC',
        ];

        // Category Filter
        if (!empty($settings['category_id'])) {
            $args['cat'] = intval($settings['category_id']);
        }

        // Exclude Current Post
        if (isset($settings['exclude_current']) && $settings['exclude_current'] === 'yes' && is_singular()) {
            $args['post__not_in'] = [get_the_ID()];
        }

        $query = new WP_Query($args);

        if (!$query->have_posts()) {
            if (\Elementor\Plugin::$instance->editor->is_edit_mode()) {
                echo '<div style="padding: 30px; text-align: center; background: #f8fafc; border: 2px dashed #cbd5e1; border-radius: 12px; direction: rtl; font-family: inherit;">'
                    . __('هیچ مقاله‌ای با شرایط فیلتر انتخابی یافت نشد. لطفاً در بخش تنظیمات کوئری دسته‌بندی دیگری انتخاب نمایید.', 'dakhl')
                    . '</div>';
            }
            return;
        }

        $posts = $query->posts;
        $total_posts = count($posts);

        // Header Settings
        $show_header       = !empty($settings['show_header']) && $settings['show_header'] === 'yes';
        $title_highlight   = !empty($settings['title_highlight']) ? $settings['title_highlight'] : '';
        $title_regular     = !empty($settings['title_regular']) ? $settings['title_regular'] : '';
        $subtitle          = !empty($settings['subtitle']) ? $settings['subtitle'] : '';
        $show_dashed_line  = !empty($settings['show_dashed_line']) && $settings['show_dashed_line'] === 'yes';
        $show_header_btn   = !empty($settings['show_header_btn']) && $settings['show_header_btn'] === 'yes';
        $header_btn_text   = !empty($settings['header_btn_text']) ? $settings['header_btn_text'] : 'مشاهده بیشتر';
        $header_btn_url    = !empty($settings['header_btn_link']['url']) ? $settings['header_btn_link']['url'] : '#';
        $header_btn_target = !empty($settings['header_btn_link']['is_external']) ? ' target="_blank"' : '';
        $header_btn_rel    = !empty($settings['header_btn_link']['nofollow']) ? ' rel="nofollow"' : '';

        // Layout & Size Calculations
        $bento_style         = !empty($settings['bento_style']) ? $settings['bento_style'] : 'screenshot';
        $grid_height_desktop = !empty($settings['grid_height']['size']) ? intval($settings['grid_height']['size']) : 540;
        $gap_desktop         = isset($settings['grid_gap']['size']) ? intval($settings['grid_gap']['size']) : 16;
        $gap_tablet          = isset($settings['grid_gap_tablet']['size']) ? intval($settings['grid_gap_tablet']['size']) : 12;
        $gap_mobile          = isset($settings['grid_gap_mobile']['size']) ? intval($settings['grid_gap_mobile']['size']) : 10;
        $mobile_mode         = !empty($settings['mobile_mode']) ? $settings['mobile_mode'] : 'scroll';
        $hover_effect        = !empty($settings['card_hover_effect']) ? $settings['card_hover_effect'] : 'zoom';

        // Edge Bleed & Padding for Mobile
        $edge_to_edge        = !empty($settings['edge_to_edge']) && $settings['edge_to_edge'] === 'yes';
        if ($edge_to_edge) {
            $this->add_render_attribute('_wrapper', 'class', 'is-edge-to-edge');
        }
        $bleed_mobile        = isset($settings['edge_margin_bleed_mobile']['size']) && $settings['edge_margin_bleed_mobile']['size'] !== ''
            ? intval($settings['edge_margin_bleed_mobile']['size'])
            : (isset($settings['edge_margin_bleed']['size']) ? intval($settings['edge_margin_bleed']['size']) : 15);
        $side_pad_mobile     = isset($settings['mobile_side_padding_mobile']['size']) && $settings['mobile_side_padding_mobile']['size'] !== ''
            ? intval($settings['mobile_side_padding_mobile']['size'])
            : (isset($settings['mobile_side_padding']['size']) ? intval($settings['mobile_side_padding']['size']) : 12);
        $header_pad_mobile   = isset($settings['mobile_header_side_padding_mobile']['size']) && $settings['mobile_header_side_padding_mobile']['size'] !== ''
            ? intval($settings['mobile_header_side_padding_mobile']['size'])
            : (isset($settings['mobile_header_side_padding']['size']) ? intval($settings['mobile_header_side_padding']['size']) : 16);

        // Calculate total 5-card blocks and dynamic grid-template-areas
        $total_blocks = max(1, (int) ceil($total_posts / 5));
        $total_rows_desktop = $total_blocks * 2;
        $total_height_desktop = ($grid_height_desktop * $total_blocks) + ($gap_desktop * ($total_blocks - 1));

        $area_rows = [];
        for ($b = 0; $b < $total_blocks; $b++) {
            $c0 = "bento-c{$b}-0";
            $c1 = "bento-c{$b}-1";
            $c2 = "bento-c{$b}-2";
            $c3 = "bento-c{$b}-3";
            $c4 = "bento-c{$b}-4";

            // In RTL: First token is Far-Right column, Last token is Far-Left column
            if ($bento_style === 'alternating' && ($b % 2 === 1)) {
                $area_rows[] = "\"{$c1} {$c1} {$c0} {$c4}\"";
                $area_rows[] = "\"{$c2} {$c3} {$c0} {$c4}\"";
            } else {
                // Screenshot exact pattern:
                // Column 1 (Right): c0 (Tall)
                // Columns 2 & 3 (Center): c1 (Wide, Row 1), c2 & c3 (Row 2)
                // Column 4 (Left): c4 (Tall)
                $area_rows[] = "\"{$c0} {$c1} {$c1} {$c4}\"";
                $area_rows[] = "\"{$c0} {$c2} {$c3} {$c4}\"";
            }
        }
        $areas_css_string = implode(' ', $area_rows);

        // Card Elements Visibility
        $show_badge       = !empty($settings['show_badge']) && $settings['show_badge'] === 'yes';
        $show_title       = !empty($settings['show_title']) && $settings['show_title'] === 'yes';
        $title_tag        = !empty($settings['title_tag']) ? $settings['title_tag'] : 'h3';
        $show_author      = !empty($settings['show_author']) && $settings['show_author'] === 'yes';
        $show_avatar      = !empty($settings['show_avatar']) && $settings['show_avatar'] === 'yes';
        $show_date        = !empty($settings['show_date']) && $settings['show_date'] === 'yes';
        $show_card_button = !empty($settings['show_card_button']) && $settings['show_card_button'] === 'yes';
        $card_button_text = !empty($settings['card_button_text']) ? $settings['card_button_text'] : 'مشاهده بیشتر';
        $open_new_tab     = !empty($settings['open_new_tab']) && $settings['open_new_tab'] === 'yes';
        $clamp_class      = !empty($settings['title_line_clamp']) && $settings['title_line_clamp'] !== 'none' ? 'clamp-' . $settings['title_line_clamp'] : '';

        $fallback_img = !empty($settings['fallback_image']['url']) ? $settings['fallback_image']['url'] : Utils::get_placeholder_image_src();

        $wrapper_classes = ['dakhl-bento-articles-wrapper'];
        if ($edge_to_edge) {
            $wrapper_classes[] = 'is-edge-to-edge';
        }
        ?>
        <div class="<?php echo esc_attr(implode(' ', $wrapper_classes)); ?>" id="<?php echo esc_attr($id); ?>">
            
            <?php if ($show_header): ?>
                <div class="dakhl-bento-header">
                    <div class="dakhl-bento-header-right">
                        <div class="dakhl-bento-title-wrap">
                            <h2 class="dakhl-bento-title">
                                <?php if (!empty($title_highlight)): ?>
                                    <span class="dakhl-bento-title-highlight"><?php echo esc_html($title_highlight); ?></span>
                                <?php endif; ?>
                                <?php if (!empty($title_regular)): ?>
                                    <span class="dakhl-bento-title-regular"><?php echo esc_html($title_regular); ?></span>
                                <?php endif; ?>
                            </h2>
                        </div>
                        <?php if (!empty($subtitle)): ?>
                            <span class="dakhl-bento-subtitle"><?php echo esc_html($subtitle); ?></span>
                        <?php endif; ?>
                    </div>

                    <?php if ($show_dashed_line): ?>
                        <div class="dakhl-bento-dashed-line"></div>
                    <?php endif; ?>

                    <?php if ($show_header_btn): ?>
                        <div class="dakhl-bento-header-left">
                            <span class="dakhl-bento-accent-bar"></span>
                            <a href="<?php echo esc_url($header_btn_url); ?>" class="dakhl-bento-header-btn"<?php echo $header_btn_target . $header_btn_rel; ?>>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="15 18 9 12 15 6"></polyline>
                                </svg>
                                <span><?php echo esc_html($header_btn_text); ?></span>
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

            <div class="dakhl-bento-articles-container desktop-bento mobile-<?php echo esc_attr($mobile_mode); ?> hover-<?php echo esc_attr($hover_effect); ?> bento-style-<?php echo esc_attr($bento_style); ?>">
                <?php
                foreach ($posts as $index => $post_item):
                    setup_postdata($post_item);
                    $p_id = $post_item->ID;
                    $p_link = get_permalink($p_id);
                    $p_title = get_the_title($p_id);

                    // Image
                    $thumb_url = get_the_post_thumbnail_url($p_id, 'large');
                    if (empty($thumb_url)) {
                        $thumb_url = $fallback_img;
                    }

                    // Category
                    $cat_name = '';
                    $categories = get_the_category($p_id);
                    if (!empty($categories) && !is_wp_error($categories)) {
                        $cat_name = $categories[0]->name;
                    }

                    // Author & Avatar
                    $author_name = get_the_author_meta('display_name', $post_item->post_author);
                    $avatar_url = get_avatar_url($post_item->post_author, ['size' => 64]);

                    // Persian Date
                    $persian_date = self::get_persian_date($p_id);

                    // Explicit Bento Cell Area Mapping (Guarantees zero holes)
                    $block_idx = (int) floor($index / 5);
                    $pos_idx   = $index % 5;
                    $cell_area_name = "bento-c{$block_idx}-{$pos_idx}";
                    $show_this_card_btn = ($show_card_button && $pos_idx === 4);
                ?>
                    <article class="dakhl-bento-card bento-pos-<?php echo esc_attr($pos_idx); ?> bento-block-<?php echo esc_attr($block_idx); ?>" style="grid-area: <?php echo esc_attr($cell_area_name); ?>;">
                        <a href="<?php echo esc_url($p_link); ?>" class="dakhl-bento-card-link" <?php echo $open_new_tab ? 'target="_blank"' : ''; ?>>
                            
                            <!-- Background Image -->
                            <div class="dakhl-bento-card-bg">
                                <img src="<?php echo esc_url($thumb_url); ?>" alt="<?php echo esc_attr($p_title); ?>" loading="lazy" decoding="async">
                            </div>

                            <!-- Gradient Dark Overlay -->
                            <div class="dakhl-bento-card-overlay"></div>

                            <!-- Top Category Badge -->
                            <?php if ($show_badge && !empty($cat_name)): ?>
                                <div class="dakhl-bento-badge-wrap">
                                    <span class="dakhl-bento-badge"><?php echo esc_html($cat_name); ?></span>
                                </div>
                            <?php endif; ?>

                            <!-- Bottom Content & Meta -->
                            <div class="dakhl-bento-card-content">
                                <?php if ($show_title): ?>
                                    <<?php echo esc_attr($title_tag); ?> class="dakhl-bento-card-title <?php echo esc_attr($clamp_class); ?>">
                                        <?php echo esc_html($p_title); ?>
                                    </<?php echo esc_attr($title_tag); ?>>
                                <?php endif; ?>

                                <div class="dakhl-bento-card-footer">
                                    <div class="dakhl-bento-meta-wrap">
                                        <?php if ($show_author): ?>
                                            <div class="dakhl-bento-author">
                                                <?php if ($show_avatar && !empty($avatar_url)): ?>
                                                    <img src="<?php echo esc_url($avatar_url); ?>" alt="<?php echo esc_attr($author_name); ?>" class="dakhl-bento-avatar" loading="lazy">
                                                <?php endif; ?>
                                                <span class="dakhl-bento-author-name"><?php echo esc_html($author_name); ?></span>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($show_date): ?>
                                            <span class="dakhl-bento-date"><?php echo esc_html($persian_date); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <?php if ($show_this_card_btn): ?>
                                        <span class="dakhl-bento-card-btn">
                                            <?php echo esc_html($card_button_text); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                            </div>

                        </a>
                    </article>
                <?php endforeach; wp_reset_postdata(); ?>
            </div>

        </div>

        <style>
            /* Root Container */
            #<?php echo esc_attr($id); ?> {
                direction: rtl !important;
                width: 100%;
                box-sizing: border-box;
            }

            /* Header Section */
            #<?php echo esc_attr($id); ?> .dakhl-bento-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                width: 100%;
                margin-bottom: 24px;
                gap: 16px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-header-right {
                display: flex;
                align-items: center;
                gap: 14px;
                flex-shrink: 0;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-title {
                margin: 0;
                font-size: 20px;
                font-weight: 800;
                line-height: 1.3;
                display: flex;
                align-items: center;
                gap: 6px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-title-highlight {
                color: var(--dakhl-primary, #0284c7);
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-title-regular {
                color: #1e293b;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-subtitle {
                font-size: 13px;
                color: #64748b;
                font-weight: 500;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-dashed-line {
                flex-grow: 1;
                border-bottom: 1.5px dashed #cbd5e1;
                height: 1px;
                margin: 0 8px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-header-left {
                display: flex;
                align-items: center;
                gap: 12px;
                flex-shrink: 0;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-accent-bar {
                display: inline-block;
                width: 24px;
                height: 3.5px;
                border-radius: 4px;
                background-color: var(--dakhl-primary, #0284c7);
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-header-btn {
                display: inline-flex;
                align-items: center;
                gap: 8px;
                background-color: var(--dakhl-primary, #0284c7);
                color: #ffffff;
                padding: 8px 18px;
                border-radius: 9999px;
                text-decoration: none;
                font-size: 13px;
                font-weight: 600;
                transition: all 0.25s ease;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-header-btn:hover {
                filter: brightness(0.9);
                color: #ffffff;
                transform: translateY(-1px);
            }

            /* Bento Grid Container (Desktop) */
            #<?php echo esc_attr($id); ?> .dakhl-bento-articles-container.desktop-bento {
                display: grid !important;
                direction: rtl !important;
                grid-template-columns: 1.15fr 1fr 1fr 1.15fr !important;
                grid-template-rows: repeat(<?php echo esc_attr($total_rows_desktop); ?>, 1fr) !important;
                grid-template-areas: <?php echo $areas_css_string; ?> !important;
                height: <?php echo esc_attr($total_height_desktop); ?>px !important;
                min-height: <?php echo esc_attr($total_height_desktop); ?>px !important;
                gap: <?php echo esc_attr($gap_desktop); ?>px !important;
                width: 100% !important;
                box-sizing: border-box !important;
            }

            /* Bento Card Structure - 100% Stretch into Grid Area */
            #<?php echo esc_attr($id); ?> .dakhl-bento-card {
                position: relative !important;
                width: 100% !important;
                height: 100% !important;
                min-height: 100% !important;
                border-radius: 24px;
                overflow: hidden;
                box-sizing: border-box;
                background-color: #0f172a;
                display: flex !important;
                flex-direction: column !important;
                transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.4s ease;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-link {
                display: flex !important;
                flex-direction: column !important;
                justify-content: space-between !important;
                width: 100% !important;
                height: 100% !important;
                min-height: 100% !important;
                flex-grow: 1 !important;
                text-decoration: none;
                position: relative;
                padding: 18px;
                box-sizing: border-box;
                z-index: 2;
            }

            /* Background Image */
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-bg {
                position: absolute !important;
                inset: 0 !important;
                width: 100% !important;
                height: 100% !important;
                overflow: hidden;
                z-index: 0;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-bg img {
                width: 100% !important;
                height: 100% !important;
                min-height: 100% !important;
                object-fit: cover !important;
                display: block;
                border-radius: inherit;
                transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1), filter 0.4s ease;
            }

            /* Hover Effects */
            #<?php echo esc_attr($id); ?> .hover-zoom .dakhl-bento-card:hover .dakhl-bento-card-bg img {
                transform: scale(1.06);
            }
            #<?php echo esc_attr($id); ?> .hover-lift .dakhl-bento-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 16px 32px rgba(0, 0, 0, 0.25);
            }
            #<?php echo esc_attr($id); ?> .hover-glow .dakhl-bento-card:hover {
                box-shadow: 0 0 24px rgba(230, 0, 73, 0.4);
            }

            /* Overlay Gradient */
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-overlay {
                position: absolute !important;
                inset: 0 !important;
                background: linear-gradient(180deg, var(--dakhl-bento-grad-start, rgba(0, 0, 0, 0.05)) 0%, var(--dakhl-bento-grad-mid, rgba(0, 0, 0, 0.45)) 50%, var(--dakhl-bento-grad-end, rgba(0, 0, 0, 0.92)) 100%);
                z-index: 1;
                pointer-events: none;
                transition: opacity 0.3s ease;
            }

            /* Badge (Category) */
            #<?php echo esc_attr($id); ?> .dakhl-bento-badge-wrap {
                position: relative;
                z-index: 3;
                align-self: flex-start;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-badge {
                display: inline-block;
                background: rgba(0, 0, 0, 0.45);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
                color: #ffffff;
                font-size: 12px;
                font-weight: 500;
                padding: 6px 14px;
                border-radius: 9999px;
                border: 1px solid rgba(255, 255, 255, 0.12);
                transition: all 0.25s ease;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-card:hover .dakhl-bento-badge {
                background: rgba(0, 0, 0, 0.65);
                border-color: rgba(255, 255, 255, 0.25);
            }

            /* Content & Title */
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-content {
                position: relative;
                z-index: 3;
                margin-top: auto;
                width: 100%;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-title {
                color: #ffffff;
                font-size: 15px;
                font-weight: 700;
                line-height: 1.5;
                margin: 0 0 12px 0;
                transition: color 0.25s ease;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-title.clamp-1 {
                display: -webkit-box;
                -webkit-line-clamp: 1;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-title.clamp-2 {
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-title.clamp-3 {
                display: -webkit-box;
                -webkit-line-clamp: 3;
                -webkit-box-orient: vertical;
                overflow: hidden;
            }

            /* Meta & Author */
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-footer {
                display: flex;
                align-items: center;
                justify-content: space-between;
                gap: 12px;
                width: 100%;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-meta-wrap {
                display: flex;
                align-items: center;
                gap: 12px;
                flex-wrap: wrap;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-author {
                display: inline-flex;
                align-items: center;
                gap: 6px;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-avatar {
                width: 24px;
                height: 24px;
                border-radius: 9999px;
                object-fit: cover;
                border: 1px solid rgba(255, 255, 255, 0.3);
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-author-name {
                font-size: 12px;
                color: rgba(255, 255, 255, 0.75);
                font-weight: 500;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-date {
                font-size: 11px;
                color: rgba(255, 255, 255, 0.65);
                font-weight: 400;
            }

            /* In-Card Button (on Tall Card) */
            #<?php echo esc_attr($id); ?> .dakhl-bento-card-btn {
                display: inline-flex;
                align-items: center;
                padding: 6px 14px;
                font-size: 12px;
                font-weight: 500;
                color: #ffffff;
                background: rgba(0, 0, 0, 0.45);
                backdrop-filter: blur(4px);
                -webkit-backdrop-filter: blur(4px);
                border: 1px solid rgba(255, 255, 255, 0.25);
                border-radius: 9999px;
                transition: all 0.25s ease;
            }
            #<?php echo esc_attr($id); ?> .dakhl-bento-card:hover .dakhl-bento-card-btn {
                background: rgba(255, 255, 255, 0.2);
                border-color: #ffffff;
            }

            /* Responsive: Tablet (768px - 1024px) */
            @media (max-width: 1024px) and (min-width: 768px) {
                #<?php echo esc_attr($id); ?> .dakhl-bento-articles-container.desktop-bento {
                    grid-template-columns: repeat(2, 1fr) !important;
                    grid-template-rows: auto !important;
                    grid-auto-rows: 240px !important;
                    grid-template-areas: none !important;
                    gap: <?php echo esc_attr($gap_tablet); ?>px !important;
                    height: auto !important;
                    min-height: unset !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-bento-card {
                    grid-area: auto !important;
                    grid-column: span 1 !important;
                    grid-row: span 1 !important;
                    height: 240px !important;
                    min-height: 240px !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-bento-card.bento-pos-1 {
                    grid-column: span 2 !important; /* Wide card spans full 2 columns on tablet */
                }
            }

            /* Desktop / Tablet Safety (Prevent Bleed on Non-Mobile) */
            @media (min-width: 768px) {
                .elementor-element-<?php echo esc_attr($this->get_id()); ?>,
                .elementor-element-<?php echo esc_attr($this->get_id()); ?>.is-edge-to-edge,
                #<?php echo esc_attr($id); ?>.is-edge-to-edge {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                    width: 100% !important;
                    max-width: 100% !important;
                }
            }

            /* Responsive: Mobile (< 768px) */
            @media (max-width: 767px) {
                <?php if ($edge_to_edge): ?>
                /* True Edge-to-Edge Viewport Breakout */
                .elementor-element-<?php echo esc_attr($this->get_id()); ?>,
                .elementor-element-<?php echo esc_attr($this->get_id()); ?>.is-edge-to-edge,
                .elementor-element-<?php echo esc_attr($this->get_id()); ?> > .elementor-widget-container,
                #<?php echo esc_attr($id); ?>.is-edge-to-edge {
                    margin-left: calc(50% - 50vw) !important;
                    margin-right: calc(50% - 50vw) !important;
                    margin-inline: calc(50% - 50vw) !important;
                    width: 100vw !important;
                    max-width: 100vw !important;
                    position: relative !important;
                    box-sizing: border-box !important;
                    overflow: visible !important;
                }
                .elementor-element-<?php echo esc_attr($this->get_id()); ?> > .elementor-widget-container {
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                    width: 100% !important;
                    max-width: 100% !important;
                    padding-left: 0 !important;
                    padding-right: 0 !important;
                }
                #<?php echo esc_attr($id); ?> {
                    width: 100% !important;
                    max-width: 100% !important;
                    margin-left: 0 !important;
                    margin-right: 0 !important;
                    overflow: visible !important;
                }
                <?php endif; ?>

                #<?php echo esc_attr($id); ?> .dakhl-bento-header {
                    display: flex !important;
                    flex-direction: row !important;
                    align-items: center !important;
                    justify-content: space-between !important;
                    gap: 10px !important;
                    padding-right: <?php echo esc_attr($header_pad_mobile); ?>px !important;
                    padding-left: <?php echo esc_attr($header_pad_mobile); ?>px !important;
                    box-sizing: border-box !important;
                    width: 100% !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-bento-subtitle {
                    display: none;
                }
                #<?php echo esc_attr($id); ?> .dakhl-bento-header-btn {
                    padding: 6px 14px !important;
                    font-size: 12px !important;
                }

                /* Mobile Horizontal Scroll Carousel */
                #<?php echo esc_attr($id); ?> .dakhl-bento-articles-container.desktop-bento {
                    grid-template-areas: none !important;
                    height: auto !important;
                    min-height: unset !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-bento-articles-container.mobile-scroll {
                    display: flex !important;
                    flex-direction: row !important;
                    overflow-x: auto !important;
                    overflow-y: hidden !important;
                    scroll-snap-type: x mandatory !important;
                    -webkit-overflow-scrolling: touch;
                    padding-bottom: 12px !important;
                    padding-right: <?php echo esc_attr($side_pad_mobile); ?>px !important;
                    padding-left: <?php echo esc_attr($side_pad_mobile); ?>px !important;
                    scroll-padding-right: <?php echo esc_attr($side_pad_mobile); ?>px !important;
                    gap: <?php echo esc_attr($gap_mobile); ?>px !important;
                    scrollbar-width: none;
                    box-sizing: border-box !important;
                    width: 100% !important;
                    max-width: 100% !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-bento-articles-container.mobile-scroll::-webkit-scrollbar {
                    display: none;
                }
                #<?php echo esc_attr($id); ?> .dakhl-bento-articles-container.mobile-scroll .dakhl-bento-card {
                    grid-area: auto !important;
                    flex: 0 0 82%;
                    width: 82%;
                    min-width: 82%;
                    height: 260px;
                    min-height: 260px;
                    scroll-snap-align: start !important;
                    border-radius: 20px;
                }
                #<?php echo esc_attr($id); ?> .dakhl-bento-articles-container.mobile-scroll .dakhl-bento-card-bg img {
                    border-radius: 20px;
                }

                /* Mobile Grid Mode */
                #<?php echo esc_attr($id); ?> .dakhl-bento-articles-container.mobile-grid {
                    display: flex !important;
                    flex-direction: column !important;
                    height: auto !important;
                    padding-right: <?php echo esc_attr($side_pad_mobile); ?>px !important;
                    padding-left: <?php echo esc_attr($side_pad_mobile); ?>px !important;
                    gap: <?php echo esc_attr($gap_mobile); ?>px !important;
                    box-sizing: border-box !important;
                    width: 100% !important;
                }
                #<?php echo esc_attr($id); ?> .dakhl-bento-articles-container.mobile-grid .dakhl-bento-card {
                    grid-area: auto !important;
                    width: 100% !important;
                    height: 240px !important;
                    border-radius: 18px;
                }
            }
        </style>
        <?php
    }
}
