<?php
namespace Dakhl\Elementor\Widgets;

use Elementor\Widget_Base;
use Elementor\Controls_Manager;
use Elementor\Repeater;
use Elementor\Group_Control_Typography;
use Elementor\Group_Control_Border;
use Elementor\Group_Control_Box_Shadow;
use Elementor\Group_Control_Background;
use Elementor\Icons_Manager;
use Elementor\Utils;
use WP_Query;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * ویجت المنتوری باکس‌های سه‌تایی دسته‌بندی و ویترین ۴ تایی محصولات
 * Dakhl Triple Category Box Widget
 */
class DakhlTripleCategoryBoxWidget extends Widget_Base {

    public function get_name() {
        return 'dakhl-triple-category-box';
    }

    public function get_title() {
        return __('باکس‌های دسته‌بندی سه‌گانه (ویترین ۳ تایی)', 'dakhl');
    }

    public function get_icon() {
        return 'eicon-inner-section';
    }

    public function get_categories() {
        return ['dakhl-elements'];
    }

    public function get_keywords() {
        return ['category', 'box', 'product', 'grid', 'showcase', 'دسته‌بندی', 'محصولات', 'ویترین', 'باکس'];
    }

    public function get_script_depends() {
        return ['swiper', 'swiper-js', 'elementor-frontend'];
    }

    public function get_style_depends() {
        return ['swiper-css', 'e-swiper'];
    }

    /**
     * دریافت لیست دسته‌بندی‌های محصولات جهت انتخاب در تنظیمات
     */
    protected function get_product_categories() {
        $categories = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ]);

        $options = [];
        if (!is_wp_error($categories) && !empty($categories)) {
            foreach ($categories as $cat) {
                $options[$cat->term_id] = $cat->name . ' (' . $cat->count . ')';
            }
        }
        return $options;
    }

    /**
     * تبدیل اعداد انگلیسی به فارسی
     */
    protected static function to_persian_num($number) {
        $en = ['0','1','2','3','4','5','6','7','8','9'];
        $fa = ['۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
        return str_replace($en, $fa, (string)$number);
    }

    /**
     * ثبت کنترل‌های المنتور
     */
    protected function register_controls() {

        // ==========================================
        // 1. تب محتوا: سربرگ خلاقانه ویترین
        // ==========================================
        $this->start_controls_section(
            'section_top_header',
            [
                'label' => __('سربرگ و تیتر بالای ویترین', 'dakhl'),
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
                'default'      => 'yes',
            ]
        );

        $this->add_control(
            'header_title',
            [
                'label'       => __('عنوان اصلی', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('باکس سلیقه شما', 'dakhl'),
                'label_block' => true,
                'condition'   => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'header_show_side_lines',
            [
                'label'        => __('نمایش خطوط متقارن امتدادیافته در طرفین', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'condition'    => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'header_decorative_lines',
            [
                'label'     => __('طرح خطوط هنری متقارن تیتر', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'default'   => 'burst_rays_both',
                'options'   => [
                    'burst_rays_both' => __('خطوط سه‌گانه متقارن در دو طرف تیتر (\\\ و ///)', 'dakhl'),
                    'burst_rays_side' => __('خطوط سه‌گانه در یک طرف', 'dakhl'),
                    'none'            => __('بدون خطوط تزئینی', 'dakhl'),
                ],
                'condition' => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'show_header_subtitle',
            [
                'label'        => __('نمایش زیرعنوان سربرگ', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => '',
                'condition'    => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'header_subtitle',
            [
                'label'       => __('متن زیرعنوان', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => '',
                'placeholder' => __('با محصولات ما بروز باشید *', 'dakhl'),
                'label_block' => true,
                'condition'   => [
                    'show_header'          => 'yes',
                    'show_header_subtitle' => 'yes',
                ],
            ]
        );

        $this->add_control(
            'header_align',
            [
                'label'   => __('تراز سربرگ', 'dakhl'),
                'type'    => Controls_Manager::CHOOSE,
                'options' => [
                    'right'  => [
                        'title' => __('راست', 'dakhl'),
                        'icon'  => 'eicon-text-align-right',
                    ],
                    'center' => [
                        'title' => __('وسط', 'dakhl'),
                        'icon'  => 'eicon-text-align-center',
                    ],
                    'left'   => [
                        'title' => __('چپ', 'dakhl'),
                        'icon'  => 'eicon-text-align-left',
                    ],
                ],
                'default'   => 'center',
                'condition' => ['show_header' => 'yes'],
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 2. تب محتوا: آیتم‌ها و باکس‌های دسته‌بندی
        // ==========================================
        $this->start_controls_section(
            'section_boxes_content',
            [
                'label' => __('باکس‌های دسته‌بندی', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $repeater = new Repeater();

        $repeater->add_control(
            'category_id',
            [
                'label'       => __('انتخاب دسته‌بندی', 'dakhl'),
                'type'        => Controls_Manager::SELECT,
                'options'     => $this->get_product_categories(),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'custom_title',
            [
                'label'       => __('عنوان اختصاصی باکس (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'placeholder' => __('در صورت خالی بودن نام دسته نمایش داده می‌شود', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'custom_subtitle',
            [
                'label'       => __('زیرعنوان باکس', 'dakhl'),
                'type'        => Controls_Manager::TEXT,
                'default'     => __('محصولات پیشنهادی از دسته', 'dakhl'),
                'label_block' => true,
            ]
        );

        $repeater->add_control(
            'query_type',
            [
                'label'   => __('مرتب‌سازی و فیلتر محصولات', 'dakhl'),
                'type'    => Controls_Manager::SELECT,
                'default' => 'popularity',
                'options' => [
                    'popularity' => __('محبوب‌ترین و پرفروش‌ترین‌ها', 'dakhl'),
                    'top_rated'  => __('بالاترین امتیاز خریداران', 'dakhl'),
                    'latest'     => __('جدیدترین محصولات', 'dakhl'),
                    'on_sale'    => __('محصولات تخفیف‌دار و ویژه', 'dakhl'),
                ],
            ]
        );

        $repeater->add_control(
            'products_count',
            [
                'label'   => __('تعداد محصولات داخل باکس', 'dakhl'),
                'type'    => Controls_Manager::NUMBER,
                'default' => 4,
                'min'     => 2,
                'max'     => 8,
                'step'    => 2,
            ]
        );

        $repeater->add_control(
            'custom_link',
            [
                'label'       => __('لینک دکمه باکس (اختیاری)', 'dakhl'),
                'type'        => Controls_Manager::URL,
                'placeholder' => __('در صورت خالی بودن لینک خود دسته قرار می‌گیرد', 'dakhl'),
                'default'     => [
                    'url'         => '',
                    'is_external' => false,
                    'nofollow'    => false,
                ],
            ]
        );

        $this->add_control(
            'boxes_list',
            [
                'label'       => __('لیست باکس‌ها', 'dakhl'),
                'type'        => Controls_Manager::REPEATER,
                'fields'      => $repeater->get_controls(),
                'default'     => [
                    [
                        'custom_title'    => __('بازی های کنسول خانگی', 'dakhl'),
                        'custom_subtitle' => __('محصولات پیشنهادی از دسته', 'dakhl'),
                        'query_type'      => 'popularity',
                        'products_count'  => 4,
                    ],
                    [
                        'custom_title'    => __('موبایل', 'dakhl'),
                        'custom_subtitle' => __('محصولات پیشنهادی از دسته', 'dakhl'),
                        'query_type'      => 'popularity',
                        'products_count'  => 4,
                    ],
                    [
                        'custom_title'    => __('کالای دیجیتال', 'dakhl'),
                        'custom_subtitle' => __('محصولات پیشنهادی از دسته', 'dakhl'),
                        'query_type'      => 'popularity',
                        'products_count'  => 4,
                    ],
                ],
                'title_field' => '{{{ custom_title || "باکس دسته‌بندی" }}}',
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 3. تب محتوا: تنظیمات موبایل و اسکرول لبه‌به‌لبه
        // ==========================================
        $this->start_controls_section(
            'section_mobile_settings',
            [
                'label' => __('تنظیمات واکنش‌گرایی و موبایل', 'dakhl'),
                'tab'   => Controls_Manager::TAB_CONTENT,
            ]
        );

        $this->add_control(
            'mobile_full_bleed',
            [
                'label'        => __('نفوذ کامل به لبه صفحه (Full Bleed)', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('فعال', 'dakhl'),
                'label_off'    => __('غیرفعال', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
                'description'  => __('در حالت موبایل کارت‌ها با عبور از حاشیه به لبه صفحه نفوذ می‌کنند.', 'dakhl'),
            ]
        );

        $this->add_control(
            'mobile_card_width',
            [
                'label'      => __('درصد عرض کارت در موبایل', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['%'],
                'range'      => [
                    '%' => [
                        'min'  => 60,
                        'max'  => 100,
                        'step' => 1,
                    ],
                ],
                'default'    => [
                    'unit' => '%',
                    'size' => 86,
                ],
                'description' => __('تنظیم روی ۸۶٪ باعث دیده شدن لبه کارت بعدی و ترغیب کاربر به سوایپ می‌شود.', 'dakhl'),
            ]
        );

        $this->add_control(
            'mobile_show_dots',
            [
                'label'        => __('نمایش نقطه‌های ناوبری در موبایل', 'dakhl'),
                'type'         => Controls_Manager::SWITCHER,
                'label_on'     => __('بله', 'dakhl'),
                'label_off'    => __('خیر', 'dakhl'),
                'return_value' => 'yes',
                'default'      => 'yes',
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 4. تب استایل: استایل سربرگ و خطوط
        // ==========================================
        $this->start_controls_section(
            'style_section_header',
            [
                'label'     => __('استایل سربرگ و خطوط دکوراتیو', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['show_header' => 'yes'],
            ]
        );

        $this->add_control(
            'title_color',
            [
                'label'     => __('رنگ عنوان اصلی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-header-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'title_typography',
                'label'    => __('تایپوگرافی عنوان اصلی', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-tcb-header-title',
            ]
        );

        $this->add_control(
            'decor_lines_color',
            [
                'label'     => __('رنگ خطوط هنری دو طرف تیتر (\\\ و ///)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-header-rays svg path' => 'stroke: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-tcb-header-rays' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'decor_lines_size',
            [
                'label'      => __('اندازه خطوط هنری تیتر', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 16, 'max' => 50],
                ],
                'default'    => ['unit' => 'px', 'size' => 26],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-header-rays svg' => 'width: {{SIZE}}{{UNIT}} !important; height: auto !important;',
                ],
            ]
        );

        $this->add_control(
            'side_lines_color',
            [
                'label'     => __('رنگ خطوط افقی امتدادیافته طرفین سربرگ', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => 'rgba(203, 213, 225, 0.75)',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-line-right' => 'background: linear-gradient(to left, {{VALUE}}, transparent) !important;',
                    '{{WRAPPER}} .dakhl-tcb-line-left' => 'background: linear-gradient(to right, {{VALUE}}, transparent) !important;',
                ],
            ]
        );

        $this->add_control(
            'header_subtitle_heading',
            [
                'label'     => __('زیرعنوان سربرگ', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'header_subtitle_color',
            [
                'label'     => __('رنگ زیرعنوان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#64748b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-header-subtitle' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'header_subtitle_typography',
                'label'    => __('تایپوگرافی زیرعنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-tcb-header-subtitle',
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 5. تب استایل: استایل کارت باکس‌ها
        // ==========================================
        $this->start_controls_section(
            'style_section_card',
            [
                'label' => __('استایل کارت باکس‌ها', 'dakhl'),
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
                    '{{WRAPPER}} .dakhl-tcb-box-card' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Border::get_type(),
            [
                'name'     => 'card_border',
                'label'    => __('کادر دور کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-tcb-box-card',
            ]
        );

        $this->add_control(
            'card_radius',
            [
                'label'      => __('گردی گوشه‌ها', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px', '%'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 50],
                ],
                'default'    => ['unit' => 'px', 'size' => 28],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-box-card' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Box_Shadow::get_type(),
            [
                'name'     => 'card_shadow',
                'label'    => __('سایه کارت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-tcb-box-card',
            ]
        );

        $this->add_responsive_control(
            'card_padding',
            [
                'label'      => __('فاصله درونی (Padding)', 'dakhl'),
                'type'       => Controls_Manager::DIMENSIONS,
                'size_units' => ['px', 'em', '%'],
                'default'    => [
                    'top'      => '24',
                    'right'    => '20',
                    'bottom'   => '20',
                    'left'     => '20',
                    'unit'     => 'px',
                    'isLinked' => false,
                ],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-box-card' => 'padding: {{TOP}}{{UNIT}} {{RIGHT}}{{UNIT}} {{BOTTOM}}{{UNIT}} {{LEFT}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_responsive_control(
            'cards_gap',
            [
                'label'      => __('فاصله بین باکس‌ها', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 50],
                ],
                'default'    => ['unit' => 'px', 'size' => 22],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-boxes-container' => 'gap: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 6. تب استایل: سربرگ کارت و دکمه دایره‌ای
        // ==========================================
        $this->start_controls_section(
            'style_section_card_header',
            [
                'label' => __('سربرگ کارت و دکمه لینک', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'box_title_color',
            [
                'label'     => __('رنگ عنوان دسته‌بندی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-box-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'box_title_typography',
                'label'    => __('تایپوگرافی عنوان دسته‌بندی', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-tcb-box-title',
            ]
        );

        $this->add_control(
            'box_subtitle_color',
            [
                'label'     => __('رنگ زیرعنوان دسته‌بندی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#94a3b8',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-box-subtitle' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'box_subtitle_typography',
                'label'    => __('تایپوگرافی زیرعنوان', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-tcb-box-subtitle',
            ]
        );

        $this->add_control(
            'action_btn_heading',
            [
                'label'     => __('دکمه دایره‌ای مشاهده دسته‌بندی', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'action_btn_size',
            [
                'label'      => __('قطر دکمه', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 28, 'max' => 60],
                ],
                'default'    => ['unit' => 'px', 'size' => 44],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-action-btn' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important; min-width: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'     => 'action_btn_bg',
                'label'    => __('پس‌زمینه دکمه', 'dakhl'),
                'types'    => ['classic', 'gradient'],
                'selector' => '{{WRAPPER}} .dakhl-tcb-action-btn',
            ]
        );

        $this->add_control(
            'action_btn_color',
            [
                'label'     => __('رنگ فلش دکمه', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-action-btn' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-tcb-action-btn svg' => 'stroke: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 7. تب استایل: گرید ۲×۲، کادر عکس و خطوط جداکننده
        // ==========================================
        $this->start_controls_section(
            'style_section_grid',
            [
                'label' => __('گرید محصولات، کادر عکس و خطوط', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'divider_heading',
            [
                'label'     => __('خطوط صاف جداکننده بین ۴ مورد', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
            ]
        );

        $this->add_control(
            'divider_color',
            [
                'label'     => __('رنگ خطوط جداکننده محصولات', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f1f5f9',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-cell-divider-v' => 'background-color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-tcb-cell-divider-h' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'divider_thickness',
            [
                'label'      => __('ضخامت خطوط جداکننده', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 1, 'max' => 4],
                ],
                'default'    => ['unit' => 'px', 'size' => 1],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-cell-divider-v' => 'width: {{SIZE}}{{UNIT}} !important;',
                    '{{WRAPPER}} .dakhl-tcb-cell-divider-h' => 'height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'img_box_heading',
            [
                'label'     => __('کادر تصویر محصول (مربع و پوشش کامل)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'image_fit_mode',
            [
                'label'     => __('نحوه نمایش عکس داخل کادر مربع', 'dakhl'),
                'type'      => Controls_Manager::SELECT,
                'default'   => 'cover',
                'options'   => [
                    'cover'   => __('پوشش کامل کادر (Cover - بدون حاشیه سفید)', 'dakhl'),
                    'contain' => __('نمایش کامل محصول (Contain)', 'dakhl'),
                ],
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-prod-img-wrap img' => 'object-fit: {{VALUE}} !important; position: absolute !important; inset: 0 !important; width: 100% !important; height: 100% !important;',
                ],
            ]
        );

        $this->add_control(
            'thumb_plate_bg',
            [
                'label'     => __('رنگ پس‌زمینه کادر مربع عکس', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f8fafc',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-prod-img-wrap' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'thumb_plate_border',
            [
                'label'     => __('رنگ کادر دور باکس عکس', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f1f5f9',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-prod-img-wrap' => 'border-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'thumb_plate_radius',
            [
                'label'      => __('گردی گوشه‌های کادر مربع عکس', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 0, 'max' => 32],
                ],
                'default'    => ['unit' => 'px', 'size' => 18],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-prod-img-wrap' => 'border-radius: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'prod_title_heading',
            [
                'label'     => __('تایپوگرافی عنوان محصول', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'prod_title_color',
            [
                'label'     => __('رنگ عنوان محصول', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#1e293b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-prod-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'prod_title_hover_color',
            [
                'label'     => __('رنگ عنوان در حالت هاور', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-title' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'prod_title_typography',
                'label'    => __('تایپوگرافی عنوان محصول', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-tcb-prod-title',
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 8. تب استایل: استایل و گرادینت لوکس محصولات تخفیف‌دار
        // ==========================================
        $this->start_controls_section(
            'style_section_on_sale',
            [
                'label' => __('استایل و گرادینت محصولات تخفیف‌دار', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'     => 'sale_cell_bg',
                'label'    => __('گرادینت پس‌زمینه کارت تخفیف‌دار', 'dakhl'),
                'types'    => ['classic', 'gradient'],
                'selector' => '{{WRAPPER}} .dakhl-tcb-product-cell.is-on-sale',
            ]
        );

        $this->add_control(
            'sale_cell_border_color',
            [
                'label'     => __('رنگ کادر ظریف محصول تخفیف‌دار', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-product-cell.is-on-sale' => 'border-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Background::get_type(),
            [
                'name'     => 'sale_badge_bg',
                'label'    => __('رنگ برچسب درصد تخفیف', 'dakhl'),
                'types'    => ['classic', 'gradient'],
                'selector' => '{{WRAPPER}} .dakhl-tcb-discount-badge',
            ]
        );

        $this->add_control(
            'sale_badge_text_color',
            [
                'label'     => __('رنگ متن درصد تخفیف', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#ffffff',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-discount-badge' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 9. تب استایل: قیمت و نماد تومان در سمت چپ
        // ==========================================
        $this->start_controls_section(
            'style_section_price',
            [
                'label' => __('قیمت و نماد تومان (پایین سمت چپ)', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'price_color',
            [
                'label'     => __('رنگ عدد قیمت', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#0f172a',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-price-val' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_group_control(
            Group_Control_Typography::get_type(),
            [
                'name'     => 'price_typography',
                'label'    => __('تایپوگرافی قیمت', 'dakhl'),
                'selector' => '{{WRAPPER}} .dakhl-tcb-price-val',
            ]
        );

        $this->add_control(
            'old_price_color',
            [
                'label'     => __('رنگ قیمت خط‌خورده قبلی', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#94a3b8',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-old-price' => 'color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'toman_badge_heading',
            [
                'label'     => __('بج نماد تومان (سمت چپ رقم)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
                'separator' => 'before',
            ]
        );

        $this->add_control(
            'toman_svg_size',
            [
                'label'      => __('اندازه آیکون تومان', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 10, 'max' => 26],
                ],
                'default'    => ['unit' => 'px', 'size' => 14],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-toman-badge svg' => 'width: {{SIZE}}{{UNIT}} !important; max-height: {{SIZE}}{{UNIT}} !important; height: auto !important;',
                ],
            ]
        );

        $this->add_control(
            'toman_svg_color',
            [
                'label'     => __('رنگ آیکون تومان', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#64748b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-toman-badge' => 'color: {{VALUE}} !important;',
                    '{{WRAPPER}} .dakhl-tcb-toman-badge svg path' => 'fill: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'toman_spacing',
            [
                'label'      => __('فاصله بین قیمت و نماد تومان', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 2, 'max' => 16],
                ],
                'default'    => ['unit' => 'px', 'size' => 5],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-final-price' => 'gap: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 10. تب استایل: نقاط متغیر رنگ و ستاره امتیاز
        // ==========================================
        $this->start_controls_section(
            'style_section_badges',
            [
                'label' => __('نقاط رنگ متغیرها و امتیاز', 'dakhl'),
                'tab'   => Controls_Manager::TAB_STYLE,
            ]
        );

        $this->add_control(
            'color_dots_heading',
            [
                'label'     => __('نقاط رنگی متغیرها (بدون سایه)', 'dakhl'),
                'type'      => Controls_Manager::HEADING,
            ]
        );

        $this->add_control(
            'dot_size',
            [
                'label'      => __('قطر هر نقطه رنگی', 'dakhl'),
                'type'       => Controls_Manager::SLIDER,
                'size_units' => ['px'],
                'range'      => [
                    'px' => ['min' => 4, 'max' => 14],
                ],
                'default'    => ['unit' => 'px', 'size' => 6.5],
                'selectors'  => [
                    '{{WRAPPER}} .dakhl-tcb-color-dot' => 'width: {{SIZE}}{{UNIT}} !important; height: {{SIZE}}{{UNIT}} !important;',
                ],
            ]
        );

        $this->add_control(
            'star_color',
            [
                'label'     => __('رنگ ستاره امتیاز', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#f59e0b',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-star-icon' => 'color: {{VALUE}} !important; fill: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();


        // ==========================================
        // 11. تب استایل: نقطه‌های ناوبری در موبایل
        // ==========================================
        $this->start_controls_section(
            'style_section_mobile_dots',
            [
                'label'     => __('استایل نقطه‌های اسکرول در موبایل', 'dakhl'),
                'tab'       => Controls_Manager::TAB_STYLE,
                'condition' => ['mobile_show_dots' => 'yes'],
            ]
        );

        $this->add_control(
            'mobile_active_dot_color',
            [
                'label'     => __('رنگ نقطه فعال (کپسولی)', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-nav-dot.is-active' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->add_control(
            'mobile_inactive_dot_color',
            [
                'label'     => __('رنگ نقطه‌های غیرفعال', 'dakhl'),
                'type'      => Controls_Manager::COLOR,
                'default'   => '#e2e8f0',
                'selectors' => [
                    '{{WRAPPER}} .dakhl-tcb-nav-dot' => 'background-color: {{VALUE}} !important;',
                ],
            ]
        );

        $this->end_controls_section();
    }

    /**
     * واکشی رنگ‌های متغیر یک محصول با سازگاری کامل
     * برگرداندن ۳ رنگ آخر طبق درخواست کاربر
     */
    protected function get_product_color_variations($product) {
        if (!$product) {
            return [];
        }

        $colors = [];
        $attributes = $product->get_attributes();

        // فرهنگ لغت رنگ‌های فارسی و انگلیسی
        $color_map = [
            'مشکی' => '#18181b', 'سیاه' => '#18181b', 'black' => '#18181b',
            'سفید' => '#f8fafc', 'white' => '#ffffff',
            'قرمز' => '#ef4444', 'red' => '#ef4444',
            'آبی' => '#2563eb', 'blue' => '#2563eb',
            'سرمه ای' => '#1e3a8a', 'سرمه‌ای' => '#1e3a8a', 'navy' => '#1e3a8a',
            'سبز' => '#22c55e', 'green' => '#22c55e',
            'زرد' => '#eab308', 'yellow' => '#eab308',
            'نارنجی' => '#f97316', 'orange' => '#f97316',
            'بنفش' => '#8b5cf6', 'purple' => '#8b5cf6',
            'صورتی' => '#ec4899', 'pink' => '#ec4899',
            'طوسی' => '#64748b', 'خاکستری' => '#6b7280', 'grey' => '#64748b', 'gray' => '#64748b',
            'نقره ای' => '#94a3b8', 'نقره‌ای' => '#94a3b8', 'silver' => '#94a3b8',
            'طلایی' => '#d97706', 'gold' => '#d97706',
            'کرمی' => '#fef08a', 'کرم' => '#fef08a', 'cream' => '#fef08a', 'beige' => '#fef08a',
            'قهوه ای' => '#78350f', 'قهوه‌ای' => '#78350f', 'brown' => '#78350f',
            'تیتانیوم' => '#71717a', 'titanium' => '#71717a',
            'فیروزه ای' => '#06b6d4', 'cyan' => '#06b6d4',
        ];

        if (!empty($attributes)) {
            foreach ($attributes as $attribute_name => $attribute) {
                $is_color_attr = false;
                $name_lower = strtolower((string)$attribute_name);
                if (strpos($name_lower, 'color') !== false || strpos($name_lower, 'rang') !== false || strpos($name_lower, 'رنگ') !== false) {
                    $is_color_attr = true;
                }

                if (is_object($attribute) && method_exists($attribute, 'is_taxonomy') && $attribute->is_taxonomy()) {
                    $terms = $attribute->get_terms();
                    if (!empty($terms)) {
                        foreach ($terms as $term) {
                            $hex = get_term_meta($term->term_id, 'product_attribute_color', true);
                            if (empty($hex)) {
                                $hex = get_term_meta($term->term_id, 'color', true);
                            }
                            if (empty($hex)) {
                                $slug = strtolower($term->slug);
                                $tname = strtolower($term->name);
                                foreach ($color_map as $key => $val) {
                                    if (strpos($slug, $key) !== false || strpos($tname, $key) !== false) {
                                        $hex = $val;
                                        break;
                                    }
                                }
                            }

                            if (!empty($hex)) {
                                $colors[] = sanitize_hex_color($hex) ?: $hex;
                            } elseif ($is_color_attr) {
                                $colors[] = '#94a3b8';
                            }
                        }
                    }
                } elseif (is_object($attribute) && method_exists($attribute, 'get_options')) {
                    $options = $attribute->get_options();
                    if ($is_color_attr && !empty($options)) {
                        foreach ($options as $opt) {
                            $opt_lower = strtolower(trim((string)$opt));
                            $hex = '';
                            foreach ($color_map as $key => $val) {
                                if (strpos($opt_lower, $key) !== false) {
                                    $hex = $val;
                                    break;
                                }
                            }
                            if (!empty($hex)) {
                                $colors[] = $hex;
                            }
                        }
                    }
                }
            }
        }

        $colors = array_values(array_unique(array_filter($colors)));

        // طبق خواسته کاربر: سه تای آخر متغیر رنگ نشون داده شود
        if (count($colors) > 3) {
            $colors = array_slice($colors, -3);
        }

        return $colors;
    }

    /**
     * رندر خروجی ویجت در فرانت‌اند
     */
    protected function render() {
        $settings = $this->get_settings_for_display();
        $widget_id = 'dakhl-tcb-' . $this->get_id();
        $boxes = !empty($settings['boxes_list']) ? $settings['boxes_list'] : [];

        if (empty($boxes)) {
            return;
        }

        $mobile_bleed_class = ($settings['mobile_full_bleed'] === 'yes') ? 'dakhl-tcb-bleed-active' : '';
        ?>

        <style>
            /* Base reset with zero specificity (:where) so Elementor styles always win */
            :where(#<?php echo esc_attr($widget_id); ?>) {
                position: relative;
                width: 100%;
                direction: rtl;
                box-sizing: border-box;
            }

            /* 1. Creative Symmetrical Section Header (No clumsy white box!) */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-showcase {
                display: flex;
                align-items: center;
                justify-content: center;
                width: 100%;
                margin-bottom: 28px;
                box-sizing: border-box;
                gap: 16px;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-showcase.align-right {
                justify-content: flex-start;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-showcase.align-left {
                justify-content: flex-end;
            }

            /* Flanking Architectural Extended Lines with soft fade */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-line-side {
                flex: 1;
                height: 1.5px;
                display: block;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-line-side.dakhl-tcb-line-right {
                background: linear-gradient(to left, rgba(203, 213, 225, 0.75), transparent);
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-line-side.dakhl-tcb-line-left {
                background: linear-gradient(to right, rgba(203, 213, 225, 0.75), transparent);
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-core {
                display: inline-flex;
                flex-direction: column;
                align-items: center;
                text-align: center;
                gap: 4px;
                flex-shrink: 0;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-showcase.align-right .dakhl-tcb-header-core {
                align-items: flex-start;
                text-align: right;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-showcase.align-left .dakhl-tcb-header-core {
                align-items: flex-end;
                text-align: left;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-title-row {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 12px;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-title {
                font-size: 26px;
                font-weight: 900;
                color: #0f172a;
                margin: 0;
                line-height: 1.25;
                letter-spacing: -0.5px;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-rays {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                color: #0f172a;
                line-height: 1;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-rays svg {
                width: 26px;
                height: auto;
                display: block;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-subtitle {
                font-size: 13.5px;
                font-weight: 500;
                color: #64748b;
                margin: 2px 0 0 0;
                line-height: 1.5;
            }

            /* 2. Boxes Container Grid */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-boxes-container {
                display: grid;
                grid-template-columns: repeat(3, 1fr);
                gap: 22px;
                width: 100%;
                box-sizing: border-box;
            }

            /* Single Box Card */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-box-card {
                background: #ffffff;
                border: 1px solid #f1f5f9;
                border-radius: 28px;
                padding: 24px 18px 18px 18px;
                box-shadow: 0 4px 20px -2px rgba(0, 0, 0, 0.03), 0 2px 6px -1px rgba(0, 0, 0, 0.02);
                display: flex;
                flex-direction: column;
                box-sizing: border-box;
                position: relative;
                transition: all 0.35s cubic-bezier(0.34, 1.56, 0.64, 1);
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-box-card:hover {
                transform: translateY(-6px);
                box-shadow: 0 22px 45px -10px rgba(0, 0, 0, 0.08), 0 4px 12px rgba(0, 0, 0, 0.02);
                border-color: #e2e8f0;
            }

            /* Box Card Header */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-card-header {
                display: flex;
                align-items: center;
                justify-content: space-between;
                margin-bottom: 14px;
                padding-bottom: 4px;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-text {
                display: flex;
                flex-direction: column;
                gap: 3px;
                text-align: right;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-box-title {
                font-size: 20px;
                font-weight: 800;
                color: #0f172a;
                margin: 0;
                line-height: 1.3;
                letter-spacing: -0.3px;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-box-subtitle {
                font-size: 12px;
                color: #94a3b8;
                font-weight: 500;
                margin: 0;
                line-height: 1.4;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-action-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: 44px;
                height: 44px;
                min-width: 44px;
                border-radius: 50%;
                background: linear-gradient(135deg, #ff0055 0%, #e11d48 100%);
                color: #ffffff;
                text-decoration: none;
                transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
                box-shadow: 0 4px 14px rgba(225, 29, 72, 0.35);
                flex-shrink: 0;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-action-btn:hover {
                background: linear-gradient(135deg, #e11d48 0%, #be123c 100%);
                transform: scale(1.1) translateX(-3px);
                box-shadow: 0 8px 20px rgba(225, 29, 72, 0.45);
                color: #ffffff;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-action-btn svg {
                width: 17px;
                height: 17px;
                stroke: currentColor;
                stroke-width: 2.8;
                stroke-linecap: round;
                stroke-linejoin: round;
                fill: none;
                transition: transform 0.2s ease;
            }

            /* Products 2x2 Grid Stage */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-grid-stage {
                position: relative;
                width: 100%;
                display: grid;
                grid-template-columns: repeat(2, 1fr);
                grid-template-rows: auto;
                box-sizing: border-box;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-grid-stage.dakhl-tcb-has-multi-rows {
                grid-template-rows: repeat(2, 1fr);
            }

            /* 
             * Straight Clean Divider Lines:
             * Pure straight cross lines between the 4 items (NOT strokes around cards!)
             */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-cell-divider-v {
                position: absolute;
                top: 6px;
                bottom: 6px;
                left: 50%;
                width: 1px;
                background-color: #f1f5f9;
                transform: translateX(-50%);
                z-index: 1;
                pointer-events: none;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-cell-divider-h {
                position: absolute;
                left: 6px;
                right: 6px;
                top: 50%;
                height: 1px;
                background-color: #f1f5f9;
                transform: translateY(-50%);
                z-index: 1;
                pointer-events: none;
            }

            /* Individual Product Cell: Clean, NO surrounding card strokes */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell {
                position: relative;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                text-decoration: none;
                background: transparent;
                border: none !important; /* NO stroke around cards! */
                border-radius: 20px;
                padding: 12px 10px;
                margin: 3px;
                box-sizing: border-box;
                z-index: 2;
                transition: all 0.28s ease;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell:not(.is-on-sale):hover {
                background: rgba(248, 250, 252, 0.85);
            }

            /* 
             * Gorgeous, High-Fashion Luxury Soft Gradient for On-Sale Products
             */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell.is-on-sale {
                background: linear-gradient(165deg, color-mix(in srgb, var(--dakhl-primary, #0284c7) 8%, #ffffff) 0%, color-mix(in srgb, var(--dakhl-primary, #0284c7) 3%, #ffffff) 50%, #ffffff 100%) !important;
                border: 1px solid color-mix(in srgb, var(--dakhl-primary, #0284c7) 18%, transparent) !important;
                box-shadow: 0 4px 18px -4px color-mix(in srgb, var(--dakhl-primary, #0284c7) 12%, transparent), inset 0 1px 0 rgba(255, 255, 255, 0.9) !important;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell.is-on-sale:hover {
                background: linear-gradient(165deg, color-mix(in srgb, var(--dakhl-primary, #0284c7) 12%, #ffffff) 0%, color-mix(in srgb, var(--dakhl-primary, #0284c7) 5%, #ffffff) 50%, #ffffff 100%) !important;
                border-color: color-mix(in srgb, var(--dakhl-primary, #0284c7) 32%, transparent) !important;
                box-shadow: 0 8px 24px -4px color-mix(in srgb, var(--dakhl-primary, #0284c7) 18%, transparent), inset 0 1px 0 rgba(255, 255, 255, 1) !important;
            }

            /* 
             * Square & Large Image Box with FULL COVER (پوشش کامل کل کادر مربع و گوشه‌ها بدون کادر سفید)
             */
            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-prod-img-wrap,
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-prod-img-wrap {
                position: relative;
                width: 100%;
                aspect-ratio: 1 / 1;
                background-color: #f8fafc;
                border: 1px solid #f1f5f9;
                border-radius: 18px;
                display: block !important;
                overflow: hidden !important;
                box-sizing: border-box;
                margin: 0 0 10px 0;
                -webkit-mask-image: -webkit-radial-gradient(white, black);
                mask-image: radial-gradient(white, black);
                transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            }
            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-img-wrap,
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-img-wrap {
                border-color: #e2e8f0;
                transform: translateY(-2px);
                box-shadow: 0 6px 16px rgba(0, 0, 0, 0.04);
            }

            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-prod-img-wrap img,
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-prod-img-wrap img {
                position: absolute !important;
                top: 0 !important;
                left: 0 !important;
                right: 0 !important;
                bottom: 0 !important;
                width: 100% !important;
                height: 100% !important;
                min-width: 100% !important;
                min-height: 100% !important;
                max-width: 100% !important;
                max-height: 100% !important;
                object-fit: cover !important; /* پوشش کامل تصویر در کل کادر مربع و گوشه‌ها */
                object-position: center !important;
                border-radius: inherit !important;
                padding: 0 !important;
                margin: 0 !important;
                display: block !important;
                border: none !important;
                transition: transform 0.4s cubic-bezier(0.2, 0.8, 0.2, 1);
            }
            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-img-wrap img,
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-img-wrap img {
                transform: scale(1.06);
            }

            /* Color Variation Dots: Top-Right of cell */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-color-dots {
                position: absolute;
                top: 8px;
                right: 8px;
                display: inline-grid;
                grid-template-columns: repeat(2, 6.5px);
                gap: 3.5px;
                align-items: center;
                justify-items: center;
                z-index: 5;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-color-dot {
                width: 6.5px;
                height: 6.5px;
                border-radius: 50%;
                box-shadow: none !important;
                border: 0.8px solid rgba(0, 0, 0, 0.1);
                box-sizing: border-box;
                display: inline-block;
                transition: transform 0.2s ease;
            }

            /* Star Rating: Top-Left of cell */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-corner-rating {
                position: absolute;
                top: 8px;
                left: 8px;
                display: inline-flex;
                align-items: center;
                gap: 3px;
                font-size: 11px;
                font-weight: 700;
                color: #475569;
                z-index: 5;
                line-height: 1;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-star-icon {
                width: 12px;
                height: 12px;
                fill: #f59e0b;
                color: #f59e0b;
                flex-shrink: 0;
            }

            /* Product Title */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-prod-title {
                font-size: 12.5px;
                font-weight: 600;
                color: #1e293b;
                margin: 0 0 8px 0;
                line-height: 20px;
                display: -webkit-box;
                -webkit-line-clamp: 2;
                -webkit-box-orient: vertical;
                overflow: hidden;
                text-overflow: ellipsis;
                text-align: right;
                min-height: 40px;
                transition: color 0.2s ease;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-title {
                color: var(--dakhl-primary, #0284c7);
            }

            /* Bottom Row: Rating/Discount on Right, Price strictly on Left */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-cell-bottom {
                display: flex;
                align-items: center;
                justify-content: space-between;
                width: 100%;
                min-height: 24px;
                margin-top: auto;
                direction: rtl;
                box-sizing: border-box;
                gap: 6px;
            }

            /* Discount Badge (Right Side) */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-bottom-right {
                display: flex;
                align-items: center;
                gap: 4px;
                flex-shrink: 0;
                min-height: 22px;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-discount-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                background: linear-gradient(135deg, #ff0055 0%, #e11d48 100%);
                color: #ffffff;
                font-size: 11px;
                font-weight: 800;
                padding: 2.5px 7px;
                border-radius: 8px;
                line-height: 1.2;
                box-shadow: 0 2px 8px rgba(225, 29, 72, 0.28);
            }

            /* Price Container: GUARANTEED TO BE ON THE LEFT EDGE */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-bottom-left {
                display: flex !important;
                flex-direction: row !important;
                align-items: center !important;
                margin-right: auto !important;
                margin-left: 0 !important;
                text-align: left !important;
                direction: ltr !important;
                flex-shrink: 0;
                min-height: 22px;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-old-price {
                font-size: 10.5px;
                color: #94a3b8;
                text-decoration: line-through;
                margin-bottom: 2px;
                line-height: 1;
                font-weight: 500;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-final-price {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                line-height: 1;
                direction: ltr !important;
            }

            /* Toman SVG Badge */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-toman-badge {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                line-height: 1;
                flex-shrink: 0;
                overflow: visible !important;
                color: #64748b;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-toman-badge svg {
                width: 14px;
                height: auto;
                max-height: 14px;
                overflow: visible !important;
                display: inline-block;
                vertical-align: middle;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-toman-badge svg path {
                fill: currentColor;
            }

            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-price-val {
                font-size: 14.5px;
                font-weight: 800;
                color: #0f172a;
                line-height: 1.2;
                direction: rtl;
                letter-spacing: -0.3px;
            }

            /* Mobile Pagination Dots */
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-mobile-dots {
                display: none;
                align-items: center;
                justify-content: center;
                gap: 6px;
                margin-top: 20px;
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-nav-dot {
                width: 7px;
                height: 7px;
                border-radius: 50%;
                background-color: #e2e8f0;
                cursor: pointer;
                transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            }
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-nav-dot.is-active {
                width: 24px;
                border-radius: 10px;
                background-color: var(--dakhl-primary, #0284c7);
            }

            /* Waterfall / Cascade Animation for Products in Active Card */
            @keyframes dakhlTcbWaterfall {
                0% {
                    opacity: 0;
                    transform: translateY(18px) scale(0.95);
                }
                60% {
                    opacity: 0.95;
                }
                100% {
                    opacity: 1;
                    transform: translateY(0) scale(1);
                }
            }

            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell,
            .elementor .elementor-element.elementor-element-<?php echo esc_attr($this->get_id()); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell,
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell {
                animation: dakhlTcbWaterfall 0.44s cubic-bezier(0.16, 1, 0.3, 1) both;
            }

            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell.cell-pos-0,
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell.cell-pos-0,
            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell:nth-of-type(1) { animation-delay: 0.04s; }

            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell.cell-pos-1,
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell.cell-pos-1,
            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell:nth-of-type(2) { animation-delay: 0.10s; }

            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell.cell-pos-2,
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell.cell-pos-2,
            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell:nth-of-type(3) { animation-delay: 0.16s; }

            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell.cell-pos-3,
            :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell.cell-pos-3,
            #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.is-cascade .dakhl-tcb-product-cell:nth-of-type(4) { animation-delay: 0.22s; }

            /* Desktop Breakpoint (>= 1025px): 3-column Grid */
            @media (min-width: 1025px) {
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-swiper-container {
                    overflow: visible !important;
                    width: 100% !important;
                    margin: 0 !important;
                    padding: 0 !important;
                }
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-boxes-container.swiper-wrapper {
                    display: grid !important;
                    grid-template-columns: repeat(3, 1fr) !important;
                    gap: 22px !important;
                    width: 100% !important;
                    transform: none !important;
                    height: auto !important;
                    box-sizing: border-box !important;
                }
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-slide {
                    width: 100% !important;
                    max-width: 100% !important;
                    height: auto !important;
                    transform: none !important;
                    display: block !important;
                    flex-shrink: 1 !important;
                    box-sizing: border-box !important;
                }
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-box-card {
                    width: 100% !important;
                    max-width: 100% !important;
                    transform: none !important;
                    opacity: 1 !important;
                }
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-mobile-dots {
                    display: none !important;
                }
            }

            /* Tablet & Mobile Optimization (<= 1024px): Circular Curved Revolving Carousel */
            @media (max-width: 1024px) {
                /* Edge-to-Edge: stick to edges of mobile display */
                #<?php echo esc_attr($widget_id); ?>.dakhl-tcb-wrapper,
                :where(#<?php echo esc_attr($widget_id); ?>).dakhl-tcb-wrapper {
                    position: relative !important;
                    margin-left: calc(-50vw + 50%) !important;
                    margin-right: calc(-50vw + 50%) !important;
                    width: 100vw !important;
                    max-width: 100vw !important;
                    overflow: hidden !important;
                    box-sizing: border-box !important;
                }

                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-header-showcase {
                    padding-left: 15px !important;
                    padding-right: 15px !important;
                    box-sizing: border-box !important;
                    margin-bottom: 18px !important;
                }

                /* Mobile Responsive: Completely Remove All Hover Effects (حذف کامل حالت هاور در موبایل) */
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-box-card:hover {
                    transform: none !important;
                    box-shadow: 0 8px 24px -6px rgba(0, 0, 0, 0.05), 0 2px 8px -2px rgba(0, 0, 0, 0.03) !important;
                }

                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-action-btn:hover {
                    background: #f1f5f9 !important;
                    color: #475569 !important;
                    transform: none !important;
                }

                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell:not(.is-on-sale):hover {
                    background: transparent !important;
                    transform: none !important;
                    box-shadow: none !important;
                }

                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell.is-on-sale:hover {
                    background: linear-gradient(165deg, color-mix(in srgb, var(--dakhl-primary, #0284c7) 8%, #ffffff) 0%, color-mix(in srgb, var(--dakhl-primary, #0284c7) 3%, #ffffff) 50%, #ffffff 100%) !important;
                    border-color: color-mix(in srgb, var(--dakhl-primary, #0284c7) 18%, transparent) !important;
                    box-shadow: 0 4px 18px -4px color-mix(in srgb, var(--dakhl-primary, #0284c7) 12%, transparent), inset 0 1px 0 rgba(255, 255, 255, 0.9) !important;
                    transform: none !important;
                }

                #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-img-wrap,
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-img-wrap {
                    border-color: #f1f5f9 !important;
                    transform: none !important;
                    box-shadow: none !important;
                }

                #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-img-wrap img,
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-img-wrap img {
                    transform: none !important;
                }

                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-title,
                .elementor-element-<?php echo esc_attr($this->get_id()); ?> .dakhl-tcb-product-cell:hover .dakhl-tcb-prod-title {
                    color: #1e293b !important;
                }

                /* Curved Infinite Slider Stage on Mobile */
                #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-swiper-container,
                .elementor .elementor-element.elementor-element-<?php echo esc_attr($this->get_id()); ?> .dakhl-tcb-swiper-container,
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-swiper-container {
                    position: relative !important;
                    width: 100% !important;
                    padding: 16px 0 28px 0 !important;
                    overflow: visible !important;
                    box-sizing: border-box !important;
                    touch-action: pan-y !important;
                }

                #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-boxes-container,
                .elementor .elementor-element.elementor-element-<?php echo esc_attr($this->get_id()); ?> .dakhl-tcb-boxes-container,
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-boxes-container.swiper-wrapper {
                    display: flex !important;
                    flex-direction: row !important;
                    grid-template-columns: none !important;
                    gap: 0 !important;
                    column-gap: 0 !important;
                    row-gap: 0 !important;
                    height: auto !important;
                    box-sizing: content-box !important;
                    transform-style: preserve-3d;
                }

                #<?php echo esc_attr($widget_id); ?> .dakhl-tcb-slide.swiper-slide,
                .elementor .elementor-element.elementor-element-<?php echo esc_attr($this->get_id()); ?> .dakhl-tcb-slide.swiper-slide,
                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-slide.swiper-slide {
                    display: flex !important;
                    flex-direction: column !important;
                    flex-shrink: 0 !important;
                    width: 78% !important;
                    max-width: 320px !important;
                    min-width: 265px !important;
                    margin-top: 0 !important;
                    margin-bottom: 0 !important;
                    padding: 0 !important;
                    box-sizing: border-box !important;
                    transform-origin: center center !important;
                    will-change: transform, opacity;
                    backface-visibility: hidden;
                    -webkit-backface-visibility: hidden;
                }

                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-box-card {
                    width: 100% !important;
                    max-width: 100% !important;
                    margin: 0 !important;
                    box-sizing: border-box !important;
                    cursor: grab;
                    -webkit-font-smoothing: antialiased;
                    -moz-osx-font-smoothing: grayscale;
                    text-rendering: optimizeLegibility;
                    position: relative !important;
                    border-radius: 24px !important;
                    padding: 18px 14px 14px 14px !important;
                }

                :where(#<?php echo esc_attr($widget_id); ?>) .dakhl-tcb-mobile-dots {
                    display: flex !important;
                    align-items: center;
                    justify-content: center;
                    gap: 6px;
                    margin-top: 10px !important;
                    position: relative;
                    z-index: 25;
                }
            }
        </style>

        <div id="<?php echo esc_attr($widget_id); ?>" class="dakhl-tcb-wrapper <?php echo esc_attr($mobile_bleed_class); ?>">

            <!-- 1. Creative Symmetrical Section Header -->
            <?php if ($settings['show_header'] === 'yes'): 
                $align_class = 'align-' . ($settings['header_align'] ?? 'center');
                $show_lines = ($settings['header_show_side_lines'] ?? 'yes') === 'yes';
            ?>
                <div class="dakhl-tcb-header-showcase <?php echo esc_attr($align_class); ?>">
                    
                    <!-- Right Flanking Extended Line -->
                    <?php if ($show_lines): ?>
                        <div class="dakhl-tcb-header-line-side dakhl-tcb-line-right" aria-hidden="true"></div>
                    <?php endif; ?>

                    <div class="dakhl-tcb-header-core">
                        
                        <!-- Title with Symmetrical Creative Rays (\\\ and ///) -->
                        <?php if (!empty($settings['header_title'])): ?>
                            <div class="dakhl-tcb-title-row">
                                
                                <!-- Right Decorative Rays (\\\ in RTL is on the right) -->
                                <?php if (($settings['header_decorative_lines'] ?? 'burst_rays_both') === 'burst_rays_both'): ?>
                                    <span class="dakhl-tcb-header-rays dakhl-tcb-rays-right" aria-hidden="true">
                                        <svg viewBox="0 0 28 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                            <path d="M4 20L11 3" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                            <path d="M12 21L19 7" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                            <path d="M20 21L25 12" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                        </svg>
                                    </span>
                                <?php endif; ?>

                                <h2 class="dakhl-tcb-header-title"><?php echo esc_html($settings['header_title']); ?></h2>

                                <!-- Left Decorative Rays (/// in RTL is on the left) -->
                                <?php if (in_array($settings['header_decorative_lines'] ?? 'burst_rays_both', ['burst_rays_both', 'burst_rays_side'])): ?>
                                    <span class="dakhl-tcb-header-rays dakhl-tcb-rays-left" aria-hidden="true">
                                        <svg viewBox="0 0 28 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="transform: scaleX(-1);">
                                            <path d="M4 20L11 3" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                            <path d="M12 21L19 7" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                            <path d="M20 21L25 12" stroke="currentColor" stroke-width="3" stroke-linecap="round"/>
                                        </svg>
                                    </span>
                                <?php endif; ?>

                            </div>
                        <?php endif; ?>

                        <!-- Subtitle -->
                        <?php if (($settings['show_header_subtitle'] ?? '') === 'yes' && !empty($settings['header_subtitle'])): ?>
                            <p class="dakhl-tcb-header-subtitle">
                                <?php echo esc_html($settings['header_subtitle']); ?>
                            </p>
                        <?php endif; ?>

                    </div>

                    <!-- Left Flanking Extended Line -->
                    <?php if ($show_lines): ?>
                        <div class="dakhl-tcb-header-line-side dakhl-tcb-line-left" aria-hidden="true"></div>
                    <?php endif; ?>

                </div>
            <?php endif; ?>

            <!-- 2. The 3 Boxes Stage with Swiper Infinite Carousel Support -->
            <div class="dakhl-tcb-swiper-container swiper" dir="rtl">
                <div class="dakhl-tcb-boxes-container swiper-wrapper">
                    <?php 
                    foreach ($boxes as $box_idx => $box): 
                        $cat_id = !empty($box['category_id']) ? absint($box['category_id']) : 0;
                        $term = $cat_id ? get_term($cat_id, 'product_cat') : null;
                        
                        // Box Title & Subtitle
                        $box_title = !empty($box['custom_title']) ? $box['custom_title'] : ($term ? $term->name : __('دسته‌بندی محصولات', 'dakhl'));
                        $box_subtitle = !empty($box['custom_subtitle']) ? $box['custom_subtitle'] : __('محصولات پیشنهادی از دسته', 'dakhl');

                        // Link
                        $box_link = '';
                        if (!empty($box['custom_link']['url'])) {
                            $box_link = $box['custom_link']['url'];
                        } elseif ($term && !is_wp_error($term)) {
                            $box_link = get_term_link($term);
                        }
                        if (empty($box_link) || is_wp_error($box_link)) {
                            $box_link = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : '#';
                        }

                        // Query products
                        $p_count = !empty($box['products_count']) ? absint($box['products_count']) : 4;
                        $query_args = [
                            'post_type'           => 'product',
                            'post_status'         => 'publish',
                            'ignore_sticky_posts' => 1,
                            'posts_per_page'      => $p_count,
                        ];

                        if ($cat_id > 0) {
                            $query_args['tax_query'] = [
                                [
                                    'taxonomy' => 'product_cat',
                                    'field'    => 'term_id',
                                    'terms'    => $cat_id,
                                ],
                            ];
                        }

                        switch ($box['query_type'] ?? 'popularity') {
                            case 'top_rated':
                                $query_args['meta_key'] = '_wc_average_rating';
                                $query_args['orderby']  = 'meta_value_num';
                                $query_args['order']    = 'DESC';
                                break;
                            case 'latest':
                                $query_args['orderby'] = 'date';
                                $query_args['order']   = 'DESC';
                                break;
                            case 'on_sale':
                                $sale_ids = function_exists('wc_get_product_ids_on_sale') ? wc_get_product_ids_on_sale() : [];
                                $query_args['post__in'] = !empty($sale_ids) ? $sale_ids : [0];
                                break;
                            case 'popularity':
                            default:
                                $query_args['meta_key'] = 'total_sales';
                                $query_args['orderby']  = 'meta_value_num';
                                $query_args['order']    = 'DESC';
                                break;
                        }

                        $prod_query = new WP_Query($query_args);
                        $products = $prod_query->posts;

                        // Fallback in Elementor edit mode if category has no products
                        if (empty($products) && class_exists('\Elementor\Plugin') && \Elementor\Plugin::$instance->editor->is_edit_mode()) {
                            unset($query_args['tax_query']);
                            $fallback_query = new WP_Query($query_args);
                            $products = $fallback_query->posts;
                        }

                        $total_products = count($products);
                        $has_multi_rows = $total_products > 2;
                        $grid_rows_class = $has_multi_rows ? 'dakhl-tcb-has-multi-rows' : 'dakhl-tcb-single-row';
                    ?>

                        <div class="swiper-slide dakhl-tcb-slide" data-slide-index="<?php echo esc_attr($box_idx); ?>">
                            <div class="dakhl-tcb-box-card" data-box-index="<?php echo esc_attr($box_idx); ?>">
                                
                                <!-- Box Header -->
                                <div class="dakhl-tcb-card-header">
                                    <div class="dakhl-tcb-header-text">
                                        <h3 class="dakhl-tcb-box-title"><?php echo esc_html($box_title); ?></h3>
                                        <?php if (!empty($box_subtitle)): ?>
                                            <span class="dakhl-tcb-box-subtitle"><?php echo esc_html($box_subtitle); ?></span>
                                        <?php endif; ?>
                                    </div>

                                    <a href="<?php echo esc_url($box_link); ?>" class="dakhl-tcb-action-btn" title="<?php echo esc_attr($box_title); ?>" aria-label="<?php echo esc_attr($box_title); ?>">
                                        <svg viewBox="0 0 24 24">
                                            <path d="M15 19l-7-7 7-7"/>
                                        </svg>
                                    </a>
                                </div>

                                <!-- 2x2 Products Grid Stage -->
                                <div class="dakhl-tcb-grid-stage <?php echo esc_attr($grid_rows_class); ?>">

                                    <!-- Straight Clean Divider Lines (Centered between items, never cutting across content) -->
                                    <?php if ($total_products > 1): ?>
                                        <div class="dakhl-tcb-cell-divider-v" aria-hidden="true"></div>
                                    <?php endif; ?>

                                    <?php if ($total_products > 2): ?>
                                        <div class="dakhl-tcb-cell-divider-h" aria-hidden="true"></div>
                                    <?php endif; ?>

                                    <?php 
                                    if (!empty($products)):
                                        foreach ($products as $cell_idx => $post_item):
                                            $product = wc_get_product($post_item->ID);
                                            if (!$product) continue;

                                            $prod_permalink = get_permalink($product->get_id());
                                            $prod_name      = $product->get_name();
                                            $img_id         = $product->get_image_id();
                                            $img_url        = $img_id ? wp_get_attachment_image_url($img_id, 'medium_large') : wc_placeholder_img_src('medium_large');
                                            
                                            // Ratings & Discount
                                            $avg_rating = (float) $product->get_average_rating();
                                            $is_on_sale = $product->is_on_sale();
                                            $regular_p  = (float) $product->get_regular_price();
                                            $sale_p     = (float) $product->get_price();
                                            
                                            $discount_percent = 0;
                                            if ($is_on_sale && $regular_p > 0 && $regular_p > $sale_p) {
                                                $discount_percent = round((($regular_p - $sale_p) / $regular_p) * 100);
                                            }

                                            // Color variations (Last 3)
                                            $colors = $this->get_product_color_variations($product);
                                            
                                            $cell_class = "cell-pos-{$cell_idx}";
                                            if ($discount_percent > 0) {
                                                $cell_class .= ' is-on-sale';
                                            }
                                    ?>

                                        <a href="<?php echo esc_url($prod_permalink); ?>" class="dakhl-tcb-product-cell <?php echo esc_attr($cell_class); ?>">
                                            
                                            <!-- Image Box Container (LARGE 1:1 SQUARE WITH FULL COVER FIT) -->
                                            <div class="dakhl-tcb-prod-img-wrap">
                                                <img src="<?php echo esc_url($img_url); ?>" alt="<?php echo esc_attr($prod_name); ?>" loading="lazy" decoding="async" style="position: absolute; inset: 0; width: 100%; height: 100%; min-width: 100%; min-height: 100%; object-fit: cover; object-position: center; border-radius: inherit; display: block; border: none; padding: 0; margin: 0;" />
                                                
                                                <!-- Top-Right: Color Variations Dots (FLAT, NO SHADOW) -->
                                                <?php if (!empty($colors)): ?>
                                                    <div class="dakhl-tcb-color-dots" title="<?php esc_attr_e('رنگ‌بندی متنوع', 'dakhl'); ?>">
                                                        <?php foreach ($colors as $c_hex): ?>
                                                            <span class="dakhl-tcb-color-dot" style="background-color: <?php echo esc_attr($c_hex); ?>;"></span>
                                                        <?php endforeach; ?>
                                                    </div>
                                                <?php endif; ?>

                                                <!-- Top-Left: Star Rating Badge -->
                                                <?php if ($avg_rating > 0): ?>
                                                    <div class="dakhl-tcb-corner-rating">
                                                        <svg class="dakhl-tcb-star-icon" viewBox="0 0 20 20">
                                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"/>
                                                        </svg>
                                                        <span class="dakhl-tcb-rating-text"><?php echo self::to_persian_num(number_format($avg_rating, 1)); ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>

                                            <!-- Product Title -->
                                            <h4 class="dakhl-tcb-prod-title"><?php echo esc_html($prod_name); ?></h4>

                                            <!-- Bottom Row: Discount on Right, Price on Left with Toman Badge on its Left -->
                                            <div class="dakhl-tcb-cell-bottom">
                                                
                                                <!-- Right side: Discount badge only -->
                                                <div class="dakhl-tcb-bottom-right">
                                                    <?php if ($discount_percent > 0): ?>
                                                        <span class="dakhl-tcb-discount-badge"><?php echo self::to_persian_num($discount_percent); ?>٪</span>
                                                    <?php endif; ?>
                                                </div>

                                                <!-- Left side: Final Price & Toman Badge strictly on the LEFT -->
                                                <div class="dakhl-tcb-bottom-left">
                                                    <div class="dakhl-tcb-final-price">
                                                        <span class="dakhl-tcb-toman-badge" aria-label="<?php esc_attr_e('تومان', 'dakhl'); ?>">
                                                            <?php echo \Dakhl\Core\DakhlCurrency::get_raw_svg('currentColor'); ?>
                                                        </span>
                                                        <span class="dakhl-tcb-price-val"><?php echo self::to_persian_num(number_format($sale_p)); ?></span>
                                                    </div>
                                                </div>

                                            </div>

                                        </a>

                                    <?php 
                                        endforeach;
                                        wp_reset_postdata();
                                    endif;
                                    ?>

                                </div>

                            </div>
                        </div>

                    <?php endforeach; ?>
                </div>
            </div>

            <!-- 3. Mobile Navigation Dots -->
            <?php if ($settings['mobile_show_dots'] === 'yes' && count($boxes) > 1): ?>
                <div class="dakhl-tcb-mobile-dots">
                    <?php for ($d = 0; $d < count($boxes); $d++): ?>
                        <span class="dakhl-tcb-nav-dot <?php echo $d === 0 ? 'is-active' : ''; ?>" data-index="<?php echo esc_attr($d); ?>"></span>
                    <?php endfor; ?>
                </div>
            <?php endif; ?>

        </div>

        <!-- 4. Circular Curved Revolving Carousel for Mobile (اسلایدر دور میز گرد بی‌نهایت) -->
        <script>
        (function() {
            var getSwiperConstructor = function() {
                if (typeof window.Swiper !== 'undefined') {
                    return window.Swiper;
                }
                if (window.elementorFrontend && window.elementorFrontend.utils && window.elementorFrontend.utils.swiper) {
                    return window.elementorFrontend.utils.swiper;
                }
                return null;
            };

            var applyCurvedTransforms = function(s) {
                if (!s || !s.slides || !s.slides.length) return;
                for (var i = 0; i < s.slides.length; i++) {
                    var slide = s.slides[i];
                    var progress = slide.progress;
                    if (typeof progress === 'undefined' || isNaN(progress)) continue;

                    // Clamp progress between -2.5 and 2.5
                    var clamped = Math.max(Math.min(progress, 2.5), -2.5);
                    var absP = Math.abs(clamped);

                    // Circular table curvature (دور میز / گرد) matching ranked widget
                    var rotate = clamped * 6.2;
                    var translateY = absP * 12;
                    var scale = 1 - Math.min(absP * 0.05, 0.12);
                    var opacity = 1 - Math.min(absP * 0.18, 0.35);
                    var zIndex = Math.max(20 - Math.round(absP * 5), 1);

                    slide.style.transform = 'translateY(' + translateY.toFixed(2) + 'px) rotate(' + rotate.toFixed(2) + 'deg) scale(' + scale.toFixed(3) + ')';
                    slide.style.opacity = opacity.toFixed(2);
                    slide.style.zIndex = zIndex;
                }
            };

            var resetSlideTransforms = function(root) {
                var slides = root.querySelectorAll('.dakhl-tcb-slide');
                slides.forEach(function(slide) {
                    slide.style.transform = '';
                    slide.style.opacity = '';
                    slide.style.zIndex = '';
                    slide.style.transition = '';
                });
            };

            var initWidget = function() {
                var root = document.getElementById('<?php echo esc_js($widget_id); ?>');
                if (!root) return;

                var isMobile = window.innerWidth <= 1024;
                var swiperContainer = root.querySelector('.dakhl-tcb-swiper-container');
                if (!swiperContainer) return;

                if (!isMobile) {
                    if (swiperContainer.swiper && typeof swiperContainer.swiper.destroy === 'function') {
                        try { swiperContainer.swiper.destroy(true, true); } catch(e) {}
                    }
                    resetSlideTransforms(root);
                    return;
                }

                var originalCards = swiperContainer.querySelectorAll('.dakhl-tcb-boxes-container > .dakhl-tcb-slide:not(.swiper-slide-duplicate)');
                var totalCards = originalCards.length;
                if (totalCards < 2) return;

                var enableLoop = totalCards >= 3;

                var updateDots = function(s) {
                    if (!s) return;
                    var dotsContainer = root.querySelector('.dakhl-tcb-mobile-dots');
                    if (!dotsContainer) return;
                    var dots = dotsContainer.querySelectorAll('.dakhl-tcb-nav-dot');
                    if (!dots.length) return;
                    var activeIdx = typeof s.realIndex !== 'undefined' ? s.realIndex : (s.activeIndex % totalCards);
                    for (var d = 0; d < dots.length; d++) {
                        if (d === activeIdx) {
                            dots[d].classList.add('is-active');
                        } else {
                            dots[d].classList.remove('is-active');
                        }
                    }
                };

                var cascadeTimer = null;
                var triggerCascadeAnimation = function(s) {
                    if (!s || !s.slides || !s.slides.length) return;
                    var activeSlide = s.slides[s.activeIndex];
                    if (!activeSlide) return;

                    if (cascadeTimer) clearTimeout(cascadeTimer);

                    for (var i = 0; i < s.slides.length; i++) {
                        s.slides[i].classList.remove('is-cascade');
                    }

                    // Force reflow on active slide to restart CSS animation cleanly
                    void activeSlide.offsetWidth;

                    activeSlide.classList.add('is-cascade');

                    cascadeTimer = setTimeout(function() {
                        if (activeSlide) {
                            activeSlide.classList.remove('is-cascade');
                        }
                    }, 750);
                };

                var snapToCenter = function(inst) {
                    if (!inst || inst.destroyed) return;
                    inst.update();
                    if (enableLoop && typeof inst.slideToLoop === 'function') {
                        inst.slideToLoop(0, 0, false);
                    } else if (typeof inst.slideTo === 'function') {
                        inst.slideTo(0, 0, false);
                    }
                    applyCurvedTransforms(inst);
                    updateDots(inst);
                };

                if (swiperContainer.swiper && typeof swiperContainer.swiper.update === 'function') {
                    snapToCenter(swiperContainer.swiper);
                    return swiperContainer.swiper;
                }

                var SwiperClass = getSwiperConstructor();
                if (!SwiperClass) {
                    var attempts = 0;
                    var pollTimer = setInterval(function() {
                        attempts++;
                        var SwiperReady = getSwiperConstructor();
                        if (SwiperReady || attempts > 50) {
                            clearInterval(pollTimer);
                            if (SwiperReady) initWidget();
                        }
                    }, 50);
                    return;
                }

                var swiperOptions = {
                    direction: 'horizontal',
                    slidesPerView: 'auto',
                    centeredSlides: true,
                    centeredSlidesBounds: false,
                    spaceBetween: 14,
                    loop: enableLoop,
                    loopedSlides: enableLoop ? 3 : 1,
                    initialSlide: 0,
                    normalizeSlideIndex: true,
                    watchSlidesProgress: true,
                    speed: 380,
                    grabCursor: true,
                    resistanceRatio: 0.85,
                    slideToClickedSlide: true,
                    observer: true,
                    observeParents: true,
                    on: {
                        init: function(s) {
                            applyCurvedTransforms(s);
                            if (enableLoop && typeof s.slideToLoop === 'function') {
                                s.slideToLoop(0, 0, false);
                            }
                            updateDots(s);
                            triggerCascadeAnimation(s);
                        },
                        setTranslate: function(s) {
                            applyCurvedTransforms(s);
                        },
                        setTransition: function(s, duration) {
                            for (var i = 0; i < s.slides.length; i++) {
                                s.slides[i].style.transition = duration > 0 ? (duration + 'ms cubic-bezier(0.25, 1, 0.5, 1)') : '';
                            }
                        },
                        transitionEnd: function(s) {
                            for (var i = 0; i < s.slides.length; i++) {
                                s.slides[i].style.transition = '';
                            }
                            updateDots(s);
                        },
                        slideChangeTransitionStart: function(s) {
                            updateDots(s);
                            triggerCascadeAnimation(s);
                        },
                        slideChange: function(s) {
                            updateDots(s);
                        }
                    }
                };

                var dotsContainer = root.querySelector('.dakhl-tcb-mobile-dots');
                if (dotsContainer && !dotsContainer._tcbClickBound) {
                    dotsContainer._tcbClickBound = true;
                    dotsContainer.addEventListener('click', function(e) {
                        var dot = e.target.closest('.dakhl-tcb-nav-dot');
                        if (!dot) return;
                        var idx = parseInt(dot.getAttribute('data-index'), 10);
                        if (isNaN(idx)) return;
                        var s = swiperContainer.swiper;
                        if (!s) return;
                        if (enableLoop && typeof s.slideToLoop === 'function') {
                            s.slideToLoop(idx, 380);
                        } else if (typeof s.slideTo === 'function') {
                            s.slideTo(idx, 380);
                        }
                    });
                }

                var swiperInstance = null;
                if (typeof SwiperClass === 'function' && typeof window.Swiper !== 'undefined') {
                    if (swiperContainer.swiper && typeof swiperContainer.swiper.destroy === 'function') {
                        swiperContainer.swiper.destroy(true, true);
                    }
                    swiperInstance = new SwiperClass(swiperContainer, swiperOptions);
                    snapToCenter(swiperInstance);
                    requestAnimationFrame(function() { snapToCenter(swiperInstance); });
                    setTimeout(function() { snapToCenter(swiperInstance); }, 60);
                    setTimeout(function() { snapToCenter(swiperInstance); }, 200);
                    setTimeout(function() { snapToCenter(swiperInstance); }, 450);
                    return swiperInstance;
                } else if (window.elementorFrontend && window.elementorFrontend.utils && window.elementorFrontend.utils.swiper) {
                    new window.elementorFrontend.utils.swiper(swiperContainer, swiperOptions).then(function(inst) {
                        snapToCenter(inst);
                        requestAnimationFrame(function() { snapToCenter(inst); });
                        setTimeout(function() { snapToCenter(inst); }, 60);
                        setTimeout(function() { snapToCenter(inst); }, 200);
                        setTimeout(function() { snapToCenter(inst); }, 450);
                    });
                }
            };

            var resizeTimer = null;
            window.addEventListener('resize', function() {
                clearTimeout(resizeTimer);
                resizeTimer = setTimeout(initWidget, 120);
            }, { passive: true });

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', initWidget);
            } else {
                initWidget();
            }

            if (window.elementorFrontend && window.elementorFrontend.hooks) {
                elementorFrontend.hooks.addAction('frontend/element_ready/dakhl-triple-category-box.default', initWidget);
            }
        })();
        </script>
        <?php
    }
}
