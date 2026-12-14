<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Size Guide (راهنمای جامع سایز بندی)
 * Floating Widget & Modal for Shop and Product Pages
 */
class SizeGuide {

    public static function init() {
        $size_guide_enable = Helper::get_option('size_guide_enable', '1');
        if ($size_guide_enable === '1') {
            add_action('wp_enqueue_scripts', [__CLASS__, 'enqueue_assets']);
            add_action('wp_footer', [__CLASS__, 'render_widget']);
            
            // Render inside desktop buy box above price row
            add_action('dakhl_buy_box_before_price', [__CLASS__, 'render_buy_box_btn']);
        }
    }

    /**
     * Determine if size guide should render on current page
     */
    public static function should_render() {
        if (is_admin()) {
            return false;
        }

        $size_guide_enable = Helper::get_option('size_guide_enable', '1');
        if ($size_guide_enable !== '1') {
            return false;
        }

        $display_pages = Helper::get_option('size_guide_display_pages', 'shop_product');
        if ($display_pages === 'all') {
            return true;
        }

        // Shop archive or single product page
        if (function_exists('is_shop')) {
            if (is_shop() || is_product_taxonomy() || is_product_category() || is_product_tag() || is_product()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Enqueue styles and scripts
     */
    public static function enqueue_assets() {
        if (!self::should_render()) {
            return;
        }

        $css_file = file_exists(get_template_directory() . '/assets/css/size-guide.min.css') ? '/assets/css/size-guide.min.css' : '/assets/css/size-guide.css';
        $js_file  = file_exists(get_template_directory() . '/assets/js/size-guide.min.js') ? '/assets/js/size-guide.min.js' : '/assets/js/size-guide.js';

        $css_ver = file_exists(get_template_directory() . $css_file) ? (string) filemtime(get_template_directory() . $css_file) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');
        $js_ver  = file_exists(get_template_directory() . $js_file) ? (string) filemtime(get_template_directory() . $js_file) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');

        wp_enqueue_style(
            'dakhl-size-guide',
            get_template_directory_uri() . $css_file,
            [],
            $css_ver
        );

        $grad_start    = Helper::get_option('size_guide_grad_start', '#eef2ff');
        $grad_mid      = Helper::get_option('size_guide_grad_mid', '#ede9fe');
        $grad_end      = Helper::get_option('size_guide_grad_end', '#fae8ff');
        $border_color  = Helper::get_option('size_guide_border_color', '#c4b5fd');
        $text_color    = Helper::get_option('size_guide_text_color', '#312e81');
        $subtext_color = Helper::get_option('size_guide_subtext_color', '#6d28d9');
        $modal_accent  = Helper::get_option('size_guide_modal_accent', '#6366f1');
        $btn_bottom    = Helper::get_option('size_guide_btn_bottom', '85');
        $btn_left      = Helper::get_option('size_guide_btn_left', '24');

        $inline_css = ":root {
            --dakhl-sg-grad-start: {$grad_start};
            --dakhl-sg-grad-mid: {$grad_mid};
            --dakhl-sg-grad-end: {$grad_end};
            --dakhl-sg-border: {$border_color};
            --dakhl-sg-text: {$text_color};
            --dakhl-sg-subtext: {$subtext_color};
            --dakhl-sg-accent: {$modal_accent};
            --dakhl-sg-bottom: " . intval($btn_bottom) . "px;
            --dakhl-sg-left: " . intval($btn_left) . "px;
        }";
        wp_add_inline_style('dakhl-size-guide', $inline_css);

        wp_enqueue_script(
            'dakhl-size-guide',
            get_template_directory_uri() . $js_file,
            ['jquery'],
            $js_ver,
            true
        );
    }

    /**
     * Render size guide card/button inside desktop buy box (above price row)
     */
    public static function render_buy_box_btn() {
        if (!function_exists('is_product') || !is_product()) {
            return;
        }

        $show_on_product = Helper::get_option('size_guide_show_on_product', '1');
        if ($show_on_product !== '1') {
            return;
        }

        $btn_text = Helper::get_option('size_guide_btn_text', 'راهنمای سایزبندی');
        ?>
        <div class="dakhl-buy-box-size-guide-wrap">
            <button type="button" class="dakhl-buy-box-size-guide-btn" data-open-size-guide>
                <div class="dakhl-buy-box-sg-texts">
                    <span class="dakhl-buy-box-sg-title"><?php echo esc_html($btn_text); ?></span>
                    <span class="dakhl-buy-box-sg-sub">محاسبه‌گر سانتی‌متر و جدول دقیق ابعاد</span>
                </div>
            </button>
        </div>
        <?php
    }

    /**
     * Render floating widget button & modal popup
     */
    public static function render_widget() {
        if (!self::should_render()) {
            return;
        }

        // Options
        $btn_text         = Helper::get_option('size_guide_btn_text', 'راهنمای سایزبندی');
        $btn_bg           = Helper::get_option('size_guide_btn_bg', '#1e293b');
        $btn_color        = Helper::get_option('size_guide_btn_color', '#ffffff');
        $btn_hover_bg     = Helper::get_option('size_guide_btn_hover_bg', '#0f172a');
        $modal_accent     = Helper::get_option('size_guide_modal_accent', '#6366f1');
        $btn_bottom       = Helper::get_option('size_guide_btn_bottom', '85');
        $btn_left         = Helper::get_option('size_guide_btn_left', '24');
        $show_mobile      = Helper::get_option('size_guide_show_mobile', '1');

        $modal_title      = Helper::get_option('size_guide_modal_title', 'راهنمای اندازه‌گیری و انتخاب سایز');
        $modal_subtitle   = Helper::get_option('size_guide_modal_subtitle', 'برای انتخاب دقیق‌ترین سایز، طول پای خود را به سانتی‌متر اندازه گرفته یا جدول ابعاد را مشاهده کنید.');
        $calc_enable      = Helper::get_option('size_guide_calc_enable', '1');
        $calc_title       = Helper::get_option('size_guide_calc_title', 'محاسبه‌گر هوشمند طول پا و سایز دقیق');
        $tab1_enable      = Helper::get_option('size_guide_tab1_enable', '1');
        $tab1_title       = Helper::get_option('size_guide_tab1_title', 'کفش و پای‌پوش');
        $tab2_enable      = Helper::get_option('size_guide_tab2_enable', '1');
        $tab2_title       = Helper::get_option('size_guide_tab2_title', 'لباس و بالاتنه');
        $tab3_enable      = Helper::get_option('size_guide_tab3_enable', '1');
        $tab3_title       = Helper::get_option('size_guide_tab3_title', 'شلوار و پایین‌تنه');

        $steps_enable     = Helper::get_option('size_guide_steps_enable', '1');
        $steps_title      = Helper::get_option('size_guide_steps_title', 'روش صحیح اندازه‌گیری با خط‌کش و متر');
        $step_1           = Helper::get_option('size_guide_step_1', 'یک برگه کاغذ سفید را روی زمین صاف چسبانده و پای خود را طوری روی آن بگذارید که پاشنه به دیوار مماس باشد.');
        $step_2           = Helper::get_option('size_guide_step_2', 'با یک مداد یا خودکار، نوک بلندترین انگشت پا را روی کاغذ به دقت علامت بزنید.');
        $step_3           = Helper::get_option('size_guide_step_3', 'فاصله لبه کاغذ (محل پاشنه) تا خط علامت‌زده‌شده را با خط‌کش یا متر بر حسب سانتی‌متر اندازه بگیرید.');
        $step_4           = Helper::get_option('size_guide_step_4', 'برای راحتی حرکت انگشتان، نیم سانتی‌متر به عدد به دست آمده اضافه کنید و عدد نهایی را با جدول تطبیق دهید.');

        $tips_enable      = Helper::get_option('size_guide_tips_enable', '1');
        $tips_title       = Helper::get_option('size_guide_tips_title', 'نکات طلایی برای انتخاب اندازه مناسب');
        $tips_text        = Helper::get_option('size_guide_tips_text', "۱. اندازه‌گیری را ترجیحاً در ساعات پایانی روز انجام دهید، زیرا پاها در طول روز بر اثر فعالیت کمی بزرگ‌تر می‌شوند.\n۲. اندازه پای چپ و راست اکثر افراد کمی با هم تفاوت دارد؛ حتماً اندازه پای بزرگ‌تر را مبنای انتخاب قرار دهید.\n۳. هنگام اندازه‌گیری، ضخامت جورابی را که معمولاً با این نوع کفش یا پوشاک می‌پوشید در نظر بگیرید.\n۴. در صورتی که اندازه شما میان دو سایز قرار گرفت، همواره سایز بزرگ‌تر را انتخاب نمایید.");

        // Table Rows Data (Default Fallbacks)
        $shoes_rows = [
          ['cm' => '22.5', 'size' => '۳۶', 'intl' => '۴', 'gender' => 'زنانه'],
          ['cm' => '23.0', 'size' => '۳۶.۵', 'intl' => '۴.۵', 'gender' => 'زنانه'],
          ['cm' => '23.5', 'size' => '۳۷', 'intl' => '۵', 'gender' => 'زنانه'],
          ['cm' => '24.0', 'size' => '۳۸', 'intl' => '۵.۵', 'gender' => 'زنانه / مردانه'],
          ['cm' => '24.5', 'size' => '۳۸.۵', 'intl' => '۶', 'gender' => 'زنانه / مردانه'],
          ['cm' => '25.0', 'size' => '۳۹', 'intl' => '۶.۵', 'gender' => 'زنانه / مردانه'],
          ['cm' => '25.5', 'size' => '۴۰', 'intl' => '۷.۵', 'gender' => 'مردانه / زنانه'],
          ['cm' => '26.0', 'size' => '۴۱', 'intl' => '۸', 'gender' => 'مردانه'],
          ['cm' => '26.5', 'size' => '۴۲', 'intl' => '۸.۵', 'gender' => 'مردانه'],
          ['cm' => '27.0', 'size' => '۴۲.۵', 'intl' => '۹', 'gender' => 'مردانه'],
          ['cm' => '27.5', 'size' => '۴۳', 'intl' => '۹.۵', 'gender' => 'مردانه'],
          ['cm' => '28.0', 'size' => '۴۴', 'intl' => '۱۰', 'gender' => 'مردانه'],
          ['cm' => '28.5', 'size' => '۴۴.۵', 'intl' => '۱۰.۵', 'gender' => 'مردانه'],
          ['cm' => '29.0', 'size' => '۴۵', 'intl' => '۱۱', 'gender' => 'مردانه'],
          ['cm' => '29.5', 'size' => '۴۵.۵', 'intl' => '۱۱.۵', 'gender' => 'مردانه'],
          ['cm' => '30.0', 'size' => '۴۶', 'intl' => '۱۲', 'gender' => 'مردانه'],
        ];

        $clothes_rows = [
          ['size' => 'مدیوم (متوسط)', 'chest' => '۹۲ تا ۹۶', 'waist' => '۸۰ تا ۸۴', 'length' => '۶۸ تا ۷۰'],
          ['size' => 'لارج (بزرگ)', 'chest' => '۹۷ تا ۱۰۱', 'waist' => '۸۵ تا ۸۹', 'length' => '۷۱ تا ۷۳'],
          ['size' => 'ایکس‌لارج (خیلی بزرگ)', 'chest' => '۱۰۲ تا ۱۰۶', 'waist' => '۹۰ تا ۹۴', 'length' => '۷۴ تا ۷۶'],
          ['size' => 'دو ایکس‌لارج', 'chest' => '۱۰۷ تا ۱۱۱', 'waist' => '۹۵ تا ۹۹', 'length' => '۷۷ تا ۷۹'],
          ['size' => 'سه ایکس‌لارج', 'chest' => '۱۱۲ تا ۱۱۶', 'waist' => '۱۰۰ تا ۱۰۴', 'length' => '۸۰ تا ۸۲'],
        ];

        $pants_rows = [
          ['size' => '۳۰', 'waist' => '۷۶ تا ۸۰', 'hip' => '۹۲ تا ۹۶', 'length' => '۱۰۰'],
          ['size' => '۳۲', 'waist' => '۸۱ تا ۸۵', 'hip' => '۹۷ تا ۱۰۱', 'length' => '۱۰۲'],
          ['size' => '۳۴', 'waist' => '۸۶ تا ۹۰', 'hip' => '۱۰۲ تا ۱۰۶', 'length' => '۱۰۴'],
          ['size' => '۳۶', 'waist' => '۹۱ تا ۹۵', 'hip' => '۱۰۷ تا ۱۱۱', 'length' => '۱۰۶'],
          ['size' => '۳۸', 'waist' => '۹۶ تا ۱۰۰', 'hip' => '۱۱۲ تا ۱۱۶', 'length' => '۱۰۸'],
          ['size' => '۴۰', 'waist' => '۱۰۱ تا ۱۰۵', 'hip' => '۱۱۷ تا ۱۲۱', 'length' => '۱۱۰'],
        ];

        // Active Tabs Map
        $enabled_tabs = [];
        if ($tab1_enable === '1') {
            $enabled_tabs['tab-shoes'] = ['title' => $tab1_title, 'icon' => ''];
        }
        if ($tab2_enable === '1') {
            $enabled_tabs['tab-clothes'] = ['title' => $tab2_title, 'icon' => ''];
        }
        if ($tab3_enable === '1') {
            $enabled_tabs['tab-pants'] = ['title' => $tab3_title, 'icon' => ''];
        }
        $first_tab_key = !empty($enabled_tabs) ? array_key_first($enabled_tabs) : '';
        $grad_start    = Helper::get_option('size_guide_grad_start', '#eef2ff');
        $grad_mid      = Helper::get_option('size_guide_grad_mid', '#ede9fe');
        $grad_end      = Helper::get_option('size_guide_grad_end', '#fae8ff');
        $border_color  = Helper::get_option('size_guide_border_color', '#c4b5fd');
        $text_color    = Helper::get_option('size_guide_text_color', '#312e81');
        $subtext_color = Helper::get_option('size_guide_subtext_color', '#6d28d9');
        ?>
        <style>
          :root {
            --dakhl-sg-grad-start: <?php echo esc_attr($grad_start); ?>;
            --dakhl-sg-grad-mid: <?php echo esc_attr($grad_mid); ?>;
            --dakhl-sg-grad-end: <?php echo esc_attr($grad_end); ?>;
            --dakhl-sg-border: <?php echo esc_attr($border_color); ?>;
            --dakhl-sg-text: <?php echo esc_attr($text_color); ?>;
            --dakhl-sg-subtext: <?php echo esc_attr($subtext_color); ?>;
            --dakhl-sg-bg: <?php echo esc_attr($btn_bg); ?>;
            --dakhl-sg-color: <?php echo esc_attr($btn_color); ?>;
            --dakhl-sg-hover-bg: <?php echo esc_attr($btn_hover_bg); ?>;
            --dakhl-sg-accent: <?php echo esc_attr($modal_accent); ?>;
            --dakhl-sg-bottom: <?php echo intval($btn_bottom); ?>px;
            --dakhl-sg-left: <?php echo intval($btn_left); ?>px;
          }
          <?php if ($show_mobile === '0') : ?>
          @media (max-width: 768px) {
            #dakhl-size-guide-floating-btn { display: none !important; }
          }
          <?php endif; ?>
        </style>

        <!-- Floating Widget Button (سمت چپ با انیمیشن اسلاید نرم) -->
        <div id="dakhl-size-guide-floating-btn" role="button" tabindex="0" aria-label="<?php echo esc_attr($btn_text); ?>" title="<?php echo esc_attr($btn_text); ?>">
            <span class="dakhl-size-guide-btn-icon"><?php echo Helper::get_icon('ruler'); ?></span>
            <span class="dakhl-size-guide-btn-text-wrap">
                <span class="dakhl-size-guide-btn-text"><?php echo esc_html($btn_text); ?></span>
            </span>
        </div>

        <!-- Size Guide Modal -->
        <div id="dakhl-size-guide-modal" class="dakhl-sg-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="dakhl-sg-title">
            <div class="dakhl-sg-modal-container">
                <!-- Modal Header (مدل کپسولی مدرن) -->
                <div class="dakhl-sg-modal-header">
                    <div class="dakhl-sg-modal-title-group">
                        <h2 id="dakhl-sg-title" class="dakhl-sg-modal-heading"><?php echo esc_html($modal_title); ?></h2>
                    </div>
                    <button type="button" class="dakhl-sg-modal-close-btn" aria-label="بستن پنجره">
                        <?php echo Helper::get_icon('close'); ?>
                    </button>
                </div>

                <!-- Modal Body -->
                <div class="dakhl-sg-modal-body">

                    <?php if (count($enabled_tabs) > 1) : ?>
                    <!-- 1. Category Tabs Navigation -->
                    <div class="dakhl-sg-tabs-nav" role="tablist">
                        <?php foreach ($enabled_tabs as $tab_id => $tab_info) : 
                            $is_active = ($tab_id === $first_tab_key);
                        ?>
                        <button type="button" class="dakhl-sg-tab-btn <?php echo $is_active ? 'is-active' : ''; ?>" data-tab-target="<?php echo esc_attr($tab_id); ?>" role="tab" aria-selected="<?php echo $is_active ? 'true' : 'false'; ?>">
                            <?php if (!empty($tab_info['icon'])) : ?>
                            <span class="dakhl-sg-tab-icon"><?php echo esc_html($tab_info['icon']); ?></span>
                            <?php endif; ?>
                            <span class="dakhl-sg-tab-label"><?php echo esc_html($tab_info['title']); ?></span>
                        </button>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>

                    <?php if ($tab1_enable === '1') : ?>
                    <!-- Tab 1: Shoes -->
                    <div id="tab-shoes" class="dakhl-sg-tab-pane <?php echo ($first_tab_key === 'tab-shoes') ? 'is-active' : ''; ?>" role="tabpanel">
                        <?php if ($calc_enable !== '0') : ?>
                        <!-- Precision Range Slider ("غربیلک" دقیق و روان با مقیاس عددی شفاف) -->
                        <div class="dakhl-sg-calculator-card">
                            <div class="dakhl-sg-calc-top-row">
                                <div class="dakhl-sg-calc-header">
                                    <div>
                                        <h3 class="dakhl-sg-calc-title"><?php echo esc_html($calc_title); ?></h3>
                                        <p class="dakhl-sg-calc-desc">طول پای خود را با نوار لغزان یا کلیدها انتخاب نمایید:</p>
                                    </div>
                                </div>

                                <!-- Current Value Display & Stepper -->
                                <div class="dakhl-sg-calc-display-group">
                                    <button type="button" class="dakhl-sg-calc-step-btn" id="dakhl-sg-calc-minus" aria-label="کاهش نیم سانتی‌متر">
                                        <span>−</span>
                                    </button>
                                    <div class="dakhl-sg-calc-value-pill">
                                        <span class="dakhl-sg-calc-cm-val" id="dakhl-sg-calc-cm-val">۲۶.۵</span>
                                        <span class="dakhl-sg-calc-unit">سانتی‌متر</span>
                                    </div>
                                    <button type="button" class="dakhl-sg-calc-step-btn" id="dakhl-sg-calc-plus" aria-label="افزایش نیم سانتی‌متر">
                                        <span>+</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Range Slider Track with Visible Scale -->
                            <div class="dakhl-sg-slider-container">
                                <input type="range" id="dakhl-sg-calc-slider" min="22.5" max="30.0" step="0.5" value="26.5" aria-label="طول پا به سانتی‌متر">
                                
                                <div class="dakhl-sg-slider-scale">
                                    <button type="button" class="dakhl-sg-scale-tick" data-val="22.5">
                                        <span class="tick-mark"></span>
                                        <span class="tick-label">۲۲.۵</span>
                                    </button>
                                    <button type="button" class="dakhl-sg-scale-tick" data-val="24.0">
                                        <span class="tick-mark"></span>
                                        <span class="tick-label">۲۴.۰</span>
                                    </button>
                                    <button type="button" class="dakhl-sg-scale-tick" data-val="25.5">
                                        <span class="tick-mark"></span>
                                        <span class="tick-label">۲۵.۵</span>
                                    </button>
                                    <button type="button" class="dakhl-sg-scale-tick is-selected" data-val="26.5">
                                        <span class="tick-mark"></span>
                                        <span class="tick-label">۲۶.۵</span>
                                    </button>
                                    <button type="button" class="dakhl-sg-scale-tick" data-val="28.0">
                                        <span class="tick-mark"></span>
                                        <span class="tick-label">۲۸.۰</span>
                                    </button>
                                    <button type="button" class="dakhl-sg-scale-tick" data-val="30.0">
                                        <span class="tick-mark"></span>
                                        <span class="tick-label">۳۰.۰</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Result Box -->
                            <div class="dakhl-sg-calc-result-box">
                                <div class="dakhl-sg-calc-result-main">
                                    <span class="dakhl-sg-calc-badge-suggested">اندازه پیشنهادی:</span>
                                    <span class="dakhl-sg-calc-size-val" id="dakhl-sg-calc-size-val">سایز ۴۲ (ایران)</span>
                                </div>
                                <div class="dakhl-sg-calc-result-sub" id="dakhl-sg-calc-detail-val">
                                    طول پا: ۲۶.۵ سانتی‌متر | سایز بین‌المللی: ۸.۵ | رده: مردانه
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <div class="dakhl-sg-table-container">
                            <table class="dakhl-sg-table" id="dakhl-sg-shoes-table">
                                <thead>
                                    <tr>
                                        <th>طول پا <span class="dakhl-sg-th-unit">(سانتی‌متر)</span></th>
                                        <th>سایز ایران</th>
                                        <th>سایز بین‌المللی</th>
                                        <th>رده پیشنهادی</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($shoes_rows as $row) : 
                                        $row_cm_fa = Helper::to_persian_num($row['cm']);
                                    ?>
                                    <tr data-cm="<?php echo esc_attr($row['cm']); ?>">
                                        <td><strong><?php echo esc_html($row_cm_fa); ?></strong></td>
                                        <td><span class="dakhl-sg-size-highlight"><?php echo esc_html($row['size']); ?></span></td>
                                        <td><?php echo esc_html($row['intl']); ?></td>
                                        <td><?php echo esc_html($row['gender']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="dakhl-sg-table-note">
                            <span>💡</span>
                            <span>توجه: اندازه‌گیری دقیق بر حسب سانتی‌متر، بهترین روش برای اطمینان از راحتی پای‌پوش است.</span>
                        </p>
                    </div>
                    <?php endif; ?>

                    <?php if ($tab2_enable === '1') : ?>
                    <!-- Tab 2: Clothes -->
                    <div id="tab-clothes" class="dakhl-sg-tab-pane <?php echo ($first_tab_key === 'tab-clothes') ? 'is-active' : ''; ?>" role="tabpanel">
                        <div class="dakhl-sg-table-container">
                            <table class="dakhl-sg-table">
                                <thead>
                                    <tr>
                                        <th>اندازه</th>
                                        <th>دور سینه <span class="dakhl-sg-th-unit">(سانتی‌متر)</span></th>
                                        <th>دور کمر <span class="dakhl-sg-th-unit">(سانتی‌متر)</span></th>
                                        <th>قد بالاتنه <span class="dakhl-sg-th-unit">(سانتی‌متر)</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($clothes_rows as $c_row) : ?>
                                    <tr>
                                        <td><strong style="color: var(--dakhl-sg-accent);"><?php echo esc_html($c_row['size']); ?></strong></td>
                                        <td><?php echo esc_html($c_row['chest']); ?></td>
                                        <td><?php echo esc_html($c_row['waist']); ?></td>
                                        <td><?php echo esc_html($c_row['length']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="dakhl-sg-table-note">
                            <span>💡</span>
                            <span>نکته: در صورت تمایل به پوشش آزادتر، یک اندازه بزرگ‌تر انتخاب فرمایید.</span>
                        </p>
                    </div>
                    <?php endif; ?>

                    <?php if ($tab3_enable === '1') : ?>
                    <!-- Tab 3: Pants -->
                    <div id="tab-pants" class="dakhl-sg-tab-pane <?php echo ($first_tab_key === 'tab-pants') ? 'is-active' : ''; ?>" role="tabpanel">
                        <div class="dakhl-sg-table-container">
                            <table class="dakhl-sg-table">
                                <thead>
                                    <tr>
                                        <th>سایز شلوار</th>
                                        <th>دور کمر <span class="dakhl-sg-th-unit">(سانتی‌متر)</span></th>
                                        <th>دور باسن <span class="dakhl-sg-th-unit">(سانتی‌متر)</span></th>
                                        <th>قد شلوار <span class="dakhl-sg-th-unit">(سانتی‌متر)</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($pants_rows as $p_row) : ?>
                                    <tr>
                                        <td><strong style="color: var(--dakhl-sg-accent);"><?php echo esc_html($p_row['size']); ?></strong></td>
                                        <td><?php echo esc_html($p_row['waist']); ?></td>
                                        <td><?php echo esc_html($p_row['hip']); ?></td>
                                        <td><?php echo esc_html($p_row['length']); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <p class="dakhl-sg-table-note">
                            <span>💡</span>
                            <span>نکته: اندازه‌گیری دور کمر دقیقاً از روی خط گودی طبیعی کمر انجام می‌پذیرد.</span>
                        </p>
                    </div>
                    <?php endif; ?>

                    <?php if ($steps_enable === '1') : ?>
                    <!-- Step-by-Step Measurement Guide -->
                    <div class="dakhl-sg-steps-section">
                        <h4 class="dakhl-sg-section-title">
                            <span><?php echo esc_html($steps_title); ?></span>
                        </h4>
                        <div class="dakhl-sg-steps-grid">
                            <div class="dakhl-sg-step-card">
                                <span class="dakhl-sg-step-num">۱</span>
                                <p class="dakhl-sg-step-text"><?php echo esc_html($step_1); ?></p>
                            </div>
                            <div class="dakhl-sg-step-card">
                                <span class="dakhl-sg-step-num">۲</span>
                                <p class="dakhl-sg-step-text"><?php echo esc_html($step_2); ?></p>
                            </div>
                            <div class="dakhl-sg-step-card">
                                <span class="dakhl-sg-step-num">۳</span>
                                <p class="dakhl-sg-step-text"><?php echo esc_html($step_3); ?></p>
                            </div>
                            <div class="dakhl-sg-step-card">
                                <span class="dakhl-sg-step-num">۴</span>
                                <p class="dakhl-sg-step-text"><?php echo esc_html($step_4); ?></p>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($tips_enable === '1' && !empty($tips_text)) : ?>
                    <!-- Golden Tips Box -->
                    <div class="dakhl-sg-tips-box">
                        <div class="dakhl-sg-tips-header">
                            <span>⭐</span>
                            <h4 class="dakhl-sg-tips-title"><?php echo esc_html($tips_title); ?></h4>
                        </div>
                        <div class="dakhl-sg-tips-content"><?php echo esc_html($tips_text); ?></div>
                    </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
        <?php
    }
}
