<?php
namespace Dakhl\Admin;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Developer Demo Seeder & Automated Demo Builder
 * Dedicated internal tool for theme demo authoring.
 * Strictly protected for administrators / network super admins.
 *
 * @package Dakhl
 */
class DevDemoSeeder {

    public static function init() {
        if (!is_admin()) {
            return;
        }

        $instance = new self();
        add_action('admin_menu', [$instance, 'register_admin_menu']);
        add_action('wp_ajax_dakhl_dev_seed_run', [$instance, 'ajax_run_step']);
        add_action('wp_ajax_dakhl_dev_seed_reset', [$instance, 'ajax_run_reset']);
    }

    /**
     * Check if current user is allowed to access the tool
     */
    public static function is_allowed() {
        if (!current_user_can('manage_options')) {
            return false;
        }
        if (is_multisite() && !current_user_can('manage_network') && (!defined('DAKHL_DEV_DEMO_BUILDER') || !DAKHL_DEV_DEMO_BUILDER)) {
            return false;
        }
        return true;
    }

    /**
     * Register Submenu Page
     */
    public function register_admin_menu() {
        if (!self::is_allowed()) {
            return;
        }

        $hook_suffix = add_submenu_page(
            'tools.php',
            'سازنده سریع دمو',
            'سازنده سریع دمو',
            'manage_options',
            'dakhl-dev-seeder',
            [$this, 'render_page']
        );

        add_action('admin_enqueue_scripts', function($hook) use ($hook_suffix) {
            if ($hook === $hook_suffix) {
                wp_enqueue_media();
            }
        });
    }

    /**
     * Render Admin Page
     */
    public function render_page() {
        if (!self::is_allowed()) {
            wp_die('دسترسی به این بخش محدود شده است.');
        }

        wp_enqueue_media();
        self::sync_color_swatches();

        $detected_folders = self::get_detected_upload_folders();
        $default_folder   = !empty($detected_folders) ? $detected_folders[0] : 'demo-digital';
        $prefix_images_count = count(self::get_media_image_ids($default_folder));
        $cats_count  = wp_count_terms(['taxonomy' => 'product_cat', 'hide_empty' => false]);
        $prod_count  = wp_count_posts('product')->publish ?? 0;
        $posts_count = wp_count_posts('post')->publish ?? 0;
        $nonce       = wp_create_nonce('dakhl_dev_seeder_nonce');
        ?>
        <div class="wrap" style="direction: rtl; font-family: inherit; max-width: 1040px; margin: 25px auto 40px auto;">
            
            <!-- Header Section -->
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 32px 36px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); margin-bottom: 24px;">
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; margin-bottom: 12px;">
                    <div>
                        <span style="display: inline-block; background: #e0e7ff; color: #4338ca; font-size: 11.5px; font-weight: 800; padding: 4px 14px; border-radius: 100px; margin-bottom: 10px;">ابزار توسعه‌دهنده قالب</span>
                        <h1 style="font-size: 24px; font-weight: 900; color: #0f172a; margin: 0; line-height: 1.4;">سازنده هوشمند و فوق‌سریع داده‌های دمو</h1>
                    </div>
                    <div style="text-align: left;">
                        <span style="display: inline-block; background: #f1f5f9; color: #475569; font-size: 12px; font-weight: 700; padding: 6px 16px; border-radius: 100px;">نسخه اختصاصی دموی دیجیتال</span>
                    </div>
                </div>
                <p style="font-size: 13.5px; color: #64748b; line-height: 1.8; margin: 0;">
                    این ماژول ساختار کامل دسته‌بندی‌های ۳ سطحی، اتصال هوشمند دسته‌های مکمل، برندهای رسمی، منوی درختی هدر، ابزارک‌های فیلتر سایدبار فروشگاه، ۳۰ محصول متنوع (با قیمت، استعلام، ناموجود، حراج و متغیرها)، گالری ۴ تصویری، مقالات وبلاگ و دیدگاه‌های خریداران همراه با تصویر را در چند ثانیه به صورت خودکار ایجاد می‌کند.
                </p>
            </div>

            <!-- Stats Bar -->
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px;">
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; text-align: center;">
                    <div style="font-size: 12px; color: #64748b; font-weight: 700; margin-bottom: 6px;">تصاویر شناسایی‌شده دمو</div>
                    <div style="font-size: 24px; font-weight: 900; color: #0f172a;" id="stat-media-count"><?php echo intval($prefix_images_count); ?></div>
                    <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">آماده تخصیص به محصولات</div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; text-align: center;">
                    <div style="font-size: 12px; color: #64748b; font-weight: 700; margin-bottom: 6px;">دسته‌بندی‌های محصولات</div>
                    <div style="font-size: 24px; font-weight: 900; color: #0f172a;"><?php echo intval($cats_count); ?></div>
                    <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">دسته‌های فعال ووکامرس</div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; text-align: center;">
                    <div style="font-size: 12px; color: #64748b; font-weight: 700; margin-bottom: 6px;">محصولات ثبت‌شده</div>
                    <div style="font-size: 24px; font-weight: 900; color: #0f172a;"><?php echo intval($prod_count); ?></div>
                    <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">کالاهای منتشر شده</div>
                </div>
                <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 20px; text-align: center;">
                    <div style="font-size: 12px; color: #64748b; font-weight: 700; margin-bottom: 6px;">مقالات وبلاگ</div>
                    <div style="font-size: 24px; font-weight: 900; color: #0f172a;"><?php echo intval($posts_count); ?></div>
                    <div style="font-size: 11px; color: #94a3b8; margin-top: 4px;">نوشته‌های راهنما و اخبار</div>
                </div>
            </div>

            <!-- Main Actions Card -->
            <div style="background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 32px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); margin-bottom: 24px;">
                <h3 style="font-size: 17px; font-weight: 800; color: #0f172a; margin: 0 0 16px 0;">تنظیمات و انتخاب موارد تولید خودکار</h3>

                <!-- Demo Package Selector Box -->
                <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 16px; padding: 20px 24px; margin-bottom: 24px; display: flex; align-items: center; justify-content: space-between; gap: 20px; flex-wrap: wrap;">
                    <div style="max-width: 540px;">
                        <strong style="display: block; font-size: 14.5px; color: #0f172a; margin-bottom: 4px;">انتخاب پکیج دموی هدف جهت ساخت خودکار</strong>
                        <div style="font-size: 12.5px; color: #64748b; line-height: 1.7;">
                            مشخص کنید ساختار دسته‌ها، محصولات، برندها و مقالات وبلاگ بر اساس کدام دموی رسمی قالب ایجاد شوند.
                        </div>
                    </div>
                    <div>
                        <select id="opt-demo-slug" style="padding: 10px 20px; border-radius: 100px; border: 1.5px solid #cbd5e1; font-family: inherit; font-size: 13px; font-weight: 800; background: #ffffff; color: #0f172a; cursor: pointer; outline: none; box-shadow: 0 2px 6px rgba(0,0,0,0.03);">
                            <option value="mobile-accessories" selected>دموی ۱: لوازم جانبی موبایل (قاب، گلس، شارژر، پاوربانک)</option>
                            <option value="smart-wearables">دموی ۲: گجت‌های پوشیدنی و هوشمند (ساعت هوشمند، ایرپاد، مچ‌بند)</option>
                            <option value="phones">دموی ۳: گوشی‌های موبایل اقتصادی و میان‌رده (سامسونگ، شیائومی، اقساطی)</option>
                            <option value="gaming">دموی ۴: تجهیزات گیمینگ و استریم (پلی‌استیشن ۵، دسته، هدست، صندلی)</option>
                            <option value="demo-digital">دموی عمومی: کالای دیجیتال و موبایل</option>
                        </select>
                    </div>
                </div>

                <!-- Image Sourcing Configuration Box -->
                <div style="background: #f8fafc; border: 1.5px solid #e2e8f0; border-radius: 16px; padding: 24px; margin-bottom: 24px;">
                    <!-- Section A: Primary Option - WordPress Media Library Picker -->
                    <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; flex-wrap: wrap;">
                        <div style="max-width: 620px;">
                            <strong style="display: block; font-size: 14.5px; color: #0f172a; margin-bottom: 6px;">انتخاب مستقیم تصاویر از کتابخانه رسانه وردپرس</strong>
                            <div style="font-size: 12.5px; color: #64748b; line-height: 1.8;">
                                با کلیک روی دکمه مقابل پنجره رسانه وردپرس باز می‌شود. می‌توانید هر تعداد تصویری که می‌خواهید برای محصولات دمو استفاده شود را با کلیک انتخاب نمایید یا همان‌جا عکس‌های جدید را بارگذاری کنید.
                            </div>
                        </div>
                        <div>
                            <button type="button" id="btn-open-media-modal" style="background: linear-gradient(135deg, #0284c7, #0369a1); color: #ffffff; border: none; padding: 12px 24px; border-radius: 12px; font-size: 13.5px; font-weight: 800; cursor: pointer; box-shadow: 0 4px 14px rgba(2, 132, 199, 0.25); transition: all 0.2s;">
                                انتخاب تصاویر از رسانه وردپرس
                            </button>
                        </div>
                    </div>

                    <!-- Hidden Input for Picked Media IDs -->
                    <input type="hidden" id="opt-selected-media-ids" value="">

                    <!-- Selected Media Visual Preview -->
                    <div id="media-selected-preview-wrap" style="display: none; margin-top: 18px; padding: 16px; background: #ffffff; border: 1.5px solid #bae6fd; border-radius: 14px;">
                        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <strong style="font-size: 13px; color: #0f172a;">تصاویر اختصاصی انتخاب‌شده:</strong>
                                <span id="media-selected-count-badge" style="background: #0284c7; color: #ffffff; font-size: 12px; font-weight: 800; padding: 3px 12px; border-radius: 20px;">۰ تصویر</span>
                            </div>
                            <button type="button" id="btn-clear-selected-media" style="background: none; border: none; color: #dc2626; font-size: 12px; font-weight: 700; cursor: pointer; text-decoration: underline;">
                                پاکسازی تصاویر انتخاب‌شده
                            </button>
                        </div>
                        <div id="media-selected-grid" style="display: flex; flex-wrap: wrap; gap: 10px; max-height: 180px; overflow-y: auto; padding: 4px;"></div>
                    </div>

                    <!-- Section B: Alternative Fallback - Host Folder Scanning -->
                    <div style="margin-top: 18px; padding-top: 16px; border-top: 1px solid #e2e8f0;">
                        <div style="display: flex; align-items: flex-start; justify-content: space-between; gap: 20px; flex-wrap: wrap;">
                            <div style="max-width: 600px;">
                                <strong style="display: block; font-size: 13px; color: #334155; margin-bottom: 4px;">روش جایگزین: پوشه هاست یا پیشوند نام فایل</strong>
                                <div style="font-size: 12px; color: #64748b; line-height: 1.7;">
                                    در صورتی که عکسی به صورت دستی از رسانه بالا انتخاب نشود، ماژول خودکار از این پوشه هاست یا رسانه استفاده می‌کند.
                                </div>
                            </div>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span style="font-size: 12px; color: #475569; font-weight: 700;">نام پوشه:</span>
                                <input type="text" id="opt-image-prefix" value="<?php echo esc_attr($default_folder); ?>" style="width: 160px; padding: 8px 12px; font-size: 12.5px; font-weight: 800; font-family: monospace; border: 1.5px solid #cbd5e1; border-radius: 10px; direction: ltr; text-align: center; color: #0f172a;">
                            </div>
                        </div>

                        <?php if (!empty($detected_folders)): ?>
                        <div style="margin-top: 12px; display: flex; align-items: center; gap: 8px; flex-wrap: wrap;">
                            <span style="font-size: 11px; color: #64748b;">پوشه‌های شناسایی‌شده:</span>
                            <?php foreach ($detected_folders as $folder): ?>
                                <button type="button" class="btn-quick-folder" data-folder="<?php echo esc_attr($folder); ?>" style="background: #ffffff; border: 1px solid #cbd5e1; color: #0f172a; border-radius: 20px; padding: 3px 12px; font-size: 11px; font-family: monospace; direction: ltr; cursor: pointer; transition: all 0.2s;">
                                    <?php echo esc_html($folder); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 14px; margin-bottom: 26px;">
                    <label style="display: flex; align-items: flex-start; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; cursor: pointer;">
                        <input type="checkbox" id="opt-categories" checked style="margin-top: 3px;">
                        <div>
                            <strong style="display: block; font-size: 13.5px; color: #0f172a; margin-bottom: 3px;">ساختار دسته‌بندی ۳ سطحی (۳۵ دسته)</strong>
                            <span style="font-size: 12px; color: #64748b; line-height: 1.6;">ایجاد ۵ شاخه اصلی، زیردسته‌ها و زیرزیردسته‌ها با اتصال کامل متادیتای مکمل</span>
                        </div>
                    </label>

                    <label style="display: flex; align-items: flex-start; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; cursor: pointer;">
                        <input type="checkbox" id="opt-brands" checked style="margin-top: 3px;">
                        <div>
                            <strong style="display: block; font-size: 13.5px; color: #0f172a; margin-bottom: 3px;">تاکسونومی ویژگی‌های ووکامرس (برند، رنگ، گارانتی)</strong>
                            <span style="font-size: 12px; color: #64748b; line-height: 1.6;">ایجاد ویژگی‌های استاندارد و ۱۰ برند رسمی با قابلیت فیلتر در سایدبار</span>
                        </div>
                    </label>

                    <label style="display: flex; align-items: flex-start; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; cursor: pointer;">
                        <input type="checkbox" id="opt-menu" checked style="margin-top: 3px;">
                        <div>
                            <strong style="display: block; font-size: 13.5px; color: #0f172a; margin-bottom: 3px;">فهرست درختی ۳ سطحی هدر و دسته‌ها</strong>
                            <span style="font-size: 12px; color: #64748b; line-height: 1.6;">ساخت مگامنو با دکمه دسته‌بندی کالاها و اتصال خودکار به جایگاه‌های منو</span>
                        </div>
                    </label>

                    <label style="display: flex; align-items: flex-start; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; cursor: pointer;">
                        <input type="checkbox" id="opt-widgets" checked style="margin-top: 3px;">
                        <div>
                            <strong style="display: block; font-size: 13.5px; color: #0f172a; margin-bottom: 3px;">ابزارک‌های سایدبار فروشگاه و فیلترهای رخسار</strong>
                            <span style="font-size: 12px; color: #64748b; line-height: 1.6;">فیلتر کالاهای موجود، قیمت، برند، رنگ و گارانتی در سایدبار و خالی نگه‌داشتن فوتر</span>
                        </div>
                    </label>

                    <label style="display: flex; align-items: flex-start; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; cursor: pointer;">
                        <input type="checkbox" id="opt-products" checked style="margin-top: 3px;">
                        <div>
                            <strong style="display: block; font-size: 13.5px; color: #0f172a; margin-bottom: 3px;">۳۰ محصول نمونه با گالری ۴ تصویری</strong>
                            <span style="font-size: 12px; color: #64748b; line-height: 1.6;">شامل محصولات متغیر، استعلام، ناموجود، حراج، آمار علاقه‌مندی‌ها، نقد و بررسی تفصیلی و مشخصات فنی</span>
                        </div>
                    </label>

                    <label style="display: flex; align-items: flex-start; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; cursor: pointer;">
                        <input type="checkbox" id="opt-articles" checked style="margin-top: 3px;">
                        <div>
                            <strong style="display: block; font-size: 13.5px; color: #0f172a; margin-bottom: 3px;">۵ مقاله تخصصی وبلاگ و راهنمای خرید</strong>
                            <span style="font-size: 12px; color: #64748b; line-height: 1.6;">با متن کامل و تیتربندی استاندارد همراه با تصویر شاخص از رسانه سایت</span>
                        </div>
                    </label>

                    <label style="display: flex; align-items: flex-start; gap: 10px; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; cursor: pointer;">
                        <input type="checkbox" id="opt-reviews" checked style="margin-top: 3px;">
                        <div>
                            <strong style="display: block; font-size: 13.5px; color: #0f172a; margin-bottom: 3px;">دیدگاه‌های خریداران همراه با تصویر ارسالی</strong>
                            <span style="font-size: 12px; color: #64748b; line-height: 1.6;">امتیازدهی ستاره‌ای، رای مفید، برچسب خریدار واقعی و فعال‌سازی پنجره گالری خریداران</span>
                        </div>
                    </label>
                </div>

                <!-- Run & Reset Buttons -->
                <div style="display: flex; align-items: center; justify-content: space-between; gap: 16px; padding-top: 20px; border-top: 1px solid #f1f5f9; flex-wrap: wrap;">
                    <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                        <button type="button" id="btn-run-seeder" style="background: linear-gradient(135deg, #059669, #10b981); color: #ffffff; border: none; padding: 14px 34px; border-radius: 100px; font-size: 14px; font-weight: 800; cursor: pointer; box-shadow: 0 4px 15px rgba(16, 185, 129, 0.25); transition: all 0.2s;">
                            تولید خودکار داده‌های دمو با یک کلیک
                        </button>
                        <button type="button" id="btn-sync-images" style="background: #f1f5f9; color: #1e293b; border: 1px solid #cbd5e1; padding: 13px 24px; border-radius: 100px; font-size: 13px; font-weight: 800; cursor: pointer; transition: all 0.2s;" title="اتصال و توزیع تصاویر جدید رسانه به محصولات ساخته شده بدون تغییر اطلاعات">
                            بروزرسانی و اتصال تصاویر رسانه به محصولات
                        </button>
                        <button type="button" id="btn-sync-likes" style="background: #fff1f2; color: #e11d48; border: 1px solid #fecdd3; padding: 13px 24px; border-radius: 100px; font-size: 13px; font-weight: 800; cursor: pointer; transition: all 0.2s;" title="تنظیم شمارنده علاقه‌مندی محصولات و افزودن چند نمونه به علاقه‌مندی‌های حساب کاربری">
                            بروزرسانی آمار علاقه‌مندی‌ها
                        </button>
                    </div>

                    <button type="button" id="btn-reset-seeder" style="background: #f8fafc; color: #dc2626; border: 1px solid #fecaca; padding: 12px 26px; border-radius: 100px; font-size: 13px; font-weight: 800; cursor: pointer; transition: all 0.2s;">
                        پاکسازی داده‌های تستی دمو
                    </button>
                </div>
            </div>

            <!-- Progress Box -->
            <div id="seeder-progress-box" style="display: none; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 20px; padding: 28px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.04); margin-bottom: 24px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 12px;">
                    <span id="seeder-status-title" style="font-size: 14px; font-weight: 800; color: #0f172a;">در حال آماده‌سازی و پردازش...</span>
                    <span id="seeder-percent" style="font-size: 14px; font-weight: 900; color: #059669;">0%</span>
                </div>

                <div style="background: #f1f5f9; border-radius: 100px; height: 10px; overflow: hidden; margin-bottom: 18px;">
                    <div id="seeder-progress-bar" style="background: linear-gradient(90deg, #10b981, #059669); height: 100%; width: 0%; transition: width 0.3s ease;"></div>
                </div>

                <div id="seeder-log-box" style="background: #0f172a; color: #e2e8f0; font-family: monospace; font-size: 12px; line-height: 1.8; border-radius: 12px; padding: 16px; max-height: 220px; overflow-y: auto; text-align: left; direction: ltr;">
                    > Ready.
                </div>
            </div>

        </div>

        <script>
        (function() {
            var nonce = '<?php echo esc_js($nonce); ?>';
            var ajaxUrl = '<?php echo esc_js(admin_url('admin-ajax.php')); ?>';
            var btnRun = document.getElementById('btn-run-seeder');
            var btnReset = document.getElementById('btn-reset-seeder');
            var btnSync = document.getElementById('btn-sync-images');
            var btnSyncLikes = document.getElementById('btn-sync-likes');
            var progressBox = document.getElementById('seeder-progress-box');
            var progressBar = document.getElementById('seeder-progress-bar');
            var percentText = document.getElementById('seeder-percent');
            var statusTitle = document.getElementById('seeder-status-title');
            var logBox = document.getElementById('seeder-log-box');

            function setButtonsState(disabled) {
                if (btnRun) btnRun.disabled = disabled;
                if (btnReset) btnReset.disabled = disabled;
                if (btnSync) btnSync.disabled = disabled;
                if (btnSyncLikes) btnSyncLikes.disabled = disabled;
            }

            function log(msg) {
                var p = document.createElement('div');
                p.textContent = '> ' + msg;
                logBox.appendChild(p);
                logBox.scrollTop = logBox.scrollHeight;
            }

            function setProgress(percent, title) {
                progressBar.style.width = percent + '%';
                percentText.textContent = percent + '%';
                if (title) statusTitle.textContent = title;
            }

            btnRun.addEventListener('click', function() {
                if (!confirm('آیا از شروع ساخت خودکار داده‌های دمو اطمینان دارید؟')) return;

                setButtonsState(true);
                progressBox.style.display = 'block';
                logBox.innerHTML = '';
                log('Starting automated demo builder pipeline...');

                var steps = ['cleanup_previous'];
                if (document.getElementById('opt-categories').checked) steps.push('categories');
                if (document.getElementById('opt-brands').checked) steps.push('brands');
                if (document.getElementById('opt-menu').checked) steps.push('menu');
                if (document.getElementById('opt-widgets').checked) steps.push('widgets');
                if (document.getElementById('opt-products').checked) {
                    steps.push('products_batch_1');
                    steps.push('products_batch_2');
                }
                if (document.getElementById('opt-articles').checked) steps.push('articles');
                if (document.getElementById('opt-reviews').checked) steps.push('reviews');

                var currentStepIndex = 0;
                var totalSteps = steps.length;

                function executeNextStep() {
                    if (currentStepIndex >= totalSteps) {
                        setProgress(100, 'ساخت دمو با موفقیت کامل به پایان رسید');
                        log('All tasks completed successfully!');
                        setButtonsState(false);
                        return;
                    }

                    var step = steps[currentStepIndex];
                    var stepPercent = Math.round(((currentStepIndex) / totalSteps) * 100);
                    setProgress(stepPercent, 'در حال پردازش گام ' + (currentStepIndex + 1) + ' از ' + totalSteps + ' (' + step + ')...');

                    var imagePrefix = document.getElementById('opt-image-prefix') ? document.getElementById('opt-image-prefix').value.trim() : 'demo-digital';
                    var selectedMediaIds = document.getElementById('opt-selected-media-ids') ? document.getElementById('opt-selected-media-ids').value.trim() : '';
                    var demoSlug = document.getElementById('opt-demo-slug') ? document.getElementById('opt-demo-slug').value.trim() : 'mobile-accessories';

                    var formData = new FormData();
                    formData.append('action', 'dakhl_dev_seed_run');
                    formData.append('nonce', nonce);
                    formData.append('step', step);
                    formData.append('image_prefix', imagePrefix);
                    formData.append('selected_media_ids', selectedMediaIds);
                    formData.append('demo_slug', demoSlug);

                    fetch(ajaxUrl, {
                        method: 'POST',
                        body: formData
                    })
                    .then(function(res) {
                        return res.text().then(function(text) {
                            try {
                                return JSON.parse(text);
                            } catch (e) {
                                var clean = text.replace(/<style[^>]*>[\s\S]*?<\/style>/gi, '')
                                                .replace(/<script[^>]*>[\s\S]*?<\/script>/gi, '')
                                                .replace(/<[^>]+>/g, ' ')
                                                .replace(/\s+/g, ' ')
                                                .trim();
                                throw new Error(clean ? clean.substring(0, 250) : 'خطای نامعتبر در پاسخ سرور');
                            }
                        });
                    })
                    .then(function(data) {
                        if (data && data.success) {
                            log(data.data.message || (step + ' completed.'));
                            currentStepIndex++;
                            var nextPercent = Math.round(((currentStepIndex) / totalSteps) * 100);
                            setProgress(nextPercent);
                            setTimeout(executeNextStep, 350);
                        } else {
                            var errMsg = data && data.data && data.data.message ? data.data.message : 'Error in step ' + step;
                            log('ERROR: ' + errMsg);
                            statusTitle.textContent = 'خطا در اجرای فرآیند';
                            setButtonsState(false);
                        }
                    })
                    .catch(function(err) {
                        log('AJAX Error: ' + err.message);
                        statusTitle.textContent = 'خطای ارتباط با سرور';
                        setButtonsState(false);
                    });
                }

                executeNextStep();
            });

            btnReset.addEventListener('click', function() {
                if (!confirm('آیا از پاکسازی تمام محصولات، دسته‌ها و داده‌های تستی ایجاد شده اطمینان دارید؟')) return;

                setButtonsState(true);
                progressBox.style.display = 'block';
                logBox.innerHTML = '';
                setProgress(10, 'در حال پاکسازی داده‌های تستی...');
                log('Starting reset and cleanup...');

                var formData = new FormData();
                formData.append('action', 'dakhl_dev_seed_reset');
                formData.append('nonce', nonce);

                fetch(ajaxUrl, {
                    method: 'POST',
                    body: formData
                })
                .then(function(res) {
                    return res.text().then(function(text) {
                        try {
                            return JSON.parse(text);
                        } catch (e) {
                            var clean = text.replace(/<style[^>]*>[\s\S]*?<\/style>/gi, '')
                                            .replace(/<script[^>]*>[\s\S]*?<\/script>/gi, '')
                                            .replace(/<[^>]+>/g, ' ')
                                            .replace(/\s+/g, ' ')
                                            .trim();
                            throw new Error(clean ? clean.substring(0, 250) : 'خطای سرور در پاکسازی');
                        }
                    });
                })
                .then(function(data) {
                    setButtonsState(false);
                    if (data && data.success) {
                        setProgress(100, 'پاکسازی با موفقیت انجام شد');
                        log(data.data.message || 'Cleanup completed.');
                    } else {
                        log('Error: ' + (data && data.data && data.data.message ? data.data.message : 'Unknown error'));
                    }
                })
                .catch(function(err) {
                    setButtonsState(false);
                    log('Network Error: ' + err.message);
                });
            });

            var btnSync = document.getElementById('btn-sync-images');
            if (btnSync) {
                btnSync.addEventListener('click', function() {
                    setButtonsState(true);
                    progressBox.style.display = 'block';
                    logBox.innerHTML = '';
                    setProgress(25, 'در حال اسکن کتابخانه رسانه و پوشه هاست...');
                    log('Scanning folder and Media Library for images...');

                    var imagePrefix = document.getElementById('opt-image-prefix') ? document.getElementById('opt-image-prefix').value.trim() : 'demo-digital';
                    var selectedMediaIds = document.getElementById('opt-selected-media-ids') ? document.getElementById('opt-selected-media-ids').value.trim() : '';

                    var formData = new FormData();
                    formData.append('action', 'dakhl_dev_seed_run');
                    formData.append('nonce', nonce);
                    formData.append('step', 'sync_images');
                    formData.append('image_prefix', imagePrefix);
                    formData.append('selected_media_ids', selectedMediaIds);

                    fetch(ajaxUrl, {
                        method: 'POST',
                        body: formData
                    })
                    .then(function(res) {
                        return res.text().then(function(text) {
                            try {
                                return JSON.parse(text);
                            } catch (e) {
                                var clean = text.replace(/<style[^>]*>[\s\S]*?<\/style>/gi, '')
                                                .replace(/<script[^>]*>[\s\S]*?<\/script>/gi, '')
                                                .replace(/<[^>]+>/g, ' ')
                                                .replace(/\s+/g, ' ')
                                                .trim();
                                throw new Error(clean ? clean.substring(0, 250) : 'خطای سرور در اتصال تصاویر');
                            }
                        });
                    })
                    .then(function(data) {
                        setButtonsState(false);
                        if (data && data.success) {
                            setProgress(100, 'تصاویر با موفقیت به محصولات و دسته‌بندی‌ها متصل شدند');
                            log(data.data.message || 'Media images synced successfully.');
                            if (data.data.images_found !== undefined) {
                                var statEl = document.getElementById('stat-media-count');
                                if (statEl) statEl.textContent = data.data.images_found;
                            }
                        } else {
                            log('Error: ' + (data && data.data && data.data.message ? data.data.message : 'Unknown error'));
                        }
                    })
                    .catch(function(err) {
                        setButtonsState(false);
                        log('Network Error: ' + err.message);
                    });
                });
            }

            var btnSyncLikes = document.getElementById('btn-sync-likes');
            if (btnSyncLikes) {
                btnSyncLikes.addEventListener('click', function() {
                    setButtonsState(true);
                    progressBox.style.display = 'block';
                    logBox.innerHTML = '';
                    setProgress(25, 'در حال تنظیم و بروزرسانی آمار علاقه‌مندی محصولات...');
                    log('Updating wishlist and likes count for demo products...');

                    var formData = new FormData();
                    formData.append('action', 'dakhl_dev_seed_run');
                    formData.append('nonce', nonce);
                    formData.append('step', 'sync_likes');

                    fetch(ajaxUrl, {
                        method: 'POST',
                        body: formData
                    })
                    .then(function(res) {
                        return res.text().then(function(text) {
                            try {
                                return JSON.parse(text);
                            } catch (e) {
                                throw new Error('خطای نامعتبر در پاسخ سرور');
                            }
                        });
                    })
                    .then(function(data) {
                        setButtonsState(false);
                        if (data && data.success) {
                            setProgress(100, 'آمار علاقه‌مندی محصولات با موفقیت بروزرسانی شد');
                            log(data.data.message || 'Product likes updated successfully.');
                        } else {
                            log('Error: ' + (data && data.data && data.data.message ? data.data.message : 'Unknown error'));
                        }
                    })
                    .catch(function(err) {
                        setButtonsState(false);
                        log('Network Error: ' + err.message);
                    });
                });
            }

            // Quick select folder buttons
            var quickFolderBtns = document.querySelectorAll('.btn-quick-folder');
            var inputImagePrefix = document.getElementById('opt-image-prefix');
            quickFolderBtns.forEach(function(btn) {
                btn.addEventListener('click', function() {
                    var folder = this.getAttribute('data-folder');
                    if (inputImagePrefix && folder) {
                        inputImagePrefix.value = folder;
                        quickFolderBtns.forEach(function(b) {
                            b.style.background = '#ffffff';
                            b.style.borderColor = '#cbd5e1';
                            b.style.color = '#0f172a';
                        });
                        this.style.background = '#0284c7';
                        this.style.borderColor = '#0284c7';
                        this.style.color = '#ffffff';
                    }
                });
            });

            // WordPress Media Library Modal Picker
            var mediaFrame;
            var btnOpenMedia = document.getElementById('btn-open-media-modal');
            var selectedMediaIdsInput = document.getElementById('opt-selected-media-ids');
            var previewWrap = document.getElementById('media-selected-preview-wrap');
            var previewGrid = document.getElementById('media-selected-grid');
            var countBadge = document.getElementById('media-selected-count-badge');
            var btnClearMedia = document.getElementById('btn-clear-selected-media');
            var statMediaCount = document.getElementById('stat-media-count');

            var selectedMediaItems = [];

            try {
                var stored = localStorage.getItem('dakhl_seeder_selected_media');
                if (stored) {
                    selectedMediaItems = JSON.parse(stored) || [];
                    updateMediaPreview();
                }
            } catch (e) {}

            function updateMediaPreview() {
                if (!previewGrid || !previewWrap) return;
                previewGrid.innerHTML = '';

                if (selectedMediaItems.length === 0) {
                    previewWrap.style.display = 'none';
                    if (selectedMediaIdsInput) selectedMediaIdsInput.value = '';
                    return;
                }

                previewWrap.style.display = 'block';
                if (countBadge) {
                    countBadge.textContent = selectedMediaItems.length + ' تصویر انتخاب‌شده';
                }
                if (statMediaCount) {
                    statMediaCount.textContent = selectedMediaItems.length;
                }

                var ids = [];
                selectedMediaItems.forEach(function(item, index) {
                    ids.push(item.id);

                    var thumbDiv = document.createElement('div');
                    thumbDiv.style.position = 'relative';
                    thumbDiv.style.width = '60px';
                    thumbDiv.style.height = '60px';
                    thumbDiv.style.borderRadius = '10px';
                    thumbDiv.style.overflow = 'hidden';
                    thumbDiv.style.border = '1.5px solid #cbd5e1';
                    thumbDiv.style.background = '#f8fafc';
                    thumbDiv.style.flexShrink = '0';

                    var img = document.createElement('img');
                    img.src = item.url;
                    img.style.width = '100%';
                    img.style.height = '100%';
                    img.style.objectFit = 'cover';
                    img.style.display = 'block';

                    var removeBtn = document.createElement('button');
                    removeBtn.type = 'button';
                    removeBtn.textContent = '×';
                    removeBtn.title = 'حذف این تصویر';
                    removeBtn.style.position = 'absolute';
                    removeBtn.style.top = '2px';
                    removeBtn.style.right = '2px';
                    removeBtn.style.background = 'rgba(15, 23, 42, 0.8)';
                    removeBtn.style.color = '#ffffff';
                    removeBtn.style.border = 'none';
                    removeBtn.style.borderRadius = '50%';
                    removeBtn.style.width = '18px';
                    removeBtn.style.height = '18px';
                    removeBtn.style.lineHeight = '16px';
                    removeBtn.style.textAlign = 'center';
                    removeBtn.style.fontSize = '13px';
                    removeBtn.style.cursor = 'pointer';
                    removeBtn.style.padding = '0';

                    removeBtn.addEventListener('click', function(e) {
                        e.stopPropagation();
                        selectedMediaItems.splice(index, 1);
                        saveAndRefresh();
                    });

                    thumbDiv.appendChild(img);
                    thumbDiv.appendChild(removeBtn);
                    previewGrid.appendChild(thumbDiv);
                });

                if (selectedMediaIdsInput) {
                    selectedMediaIdsInput.value = ids.join(',');
                }
            }

            function saveAndRefresh() {
                try {
                    localStorage.setItem('dakhl_seeder_selected_media', JSON.stringify(selectedMediaItems));
                } catch (e) {}
                updateMediaPreview();
            }

            if (btnClearMedia) {
                btnClearMedia.addEventListener('click', function() {
                    selectedMediaItems = [];
                    saveAndRefresh();
                });
            }

            if (btnOpenMedia) {
                btnOpenMedia.addEventListener('click', function(e) {
                    e.preventDefault();

                    if (typeof wp === 'undefined' || !wp.media) {
                        alert('کتابخانه رسانه وردپرس در دسترس نیست.');
                        return;
                    }

                    mediaFrame = wp.media({
                        title: 'انتخاب تصاویر محصولات دمو از رسانه وردپرس',
                        button: {
                            text: 'استفاده از تصاویر انتخاب‌شده'
                        },
                        multiple: true,
                        library: {
                            type: 'image'
                        }
                    });

                    mediaFrame.on('open', function() {
                        var selection = mediaFrame.state().get('selection');
                        selectedMediaItems.forEach(function(item) {
                            var attachment = wp.media.attachment(item.id);
                            attachment.fetch();
                            selection.add(attachment ? [attachment] : []);
                        });
                    });

                    mediaFrame.on('select', function() {
                        var selection = mediaFrame.state().get('selection');
                        selectedMediaItems = [];
                        selection.each(function(attachment) {
                            var attData = attachment.toJSON();
                            var thumbUrl = (attData.sizes && attData.sizes.thumbnail) ? attData.sizes.thumbnail.url : attData.url;
                            selectedMediaItems.push({
                                id: attData.id,
                                url: thumbUrl
                            });
                        });
                        saveAndRefresh();
                    });

                    mediaFrame.open();
                });
            }

        })();
        </script>
        <?php
    }

    /**
     * AJAX Step Dispatcher
     */
    public function ajax_run_step() {
        check_ajax_referer('dakhl_dev_seeder_nonce', 'nonce');

        if (!self::is_allowed()) {
            wp_send_json_error(['message' => 'عدم دسترسی مجاز.']);
        }

        @set_time_limit(180);
        @ini_set('memory_limit', '512M');

        $step      = isset($_POST['step']) ? sanitize_text_field($_POST['step']) : '';
        $prefix    = isset($_POST['image_prefix']) ? sanitize_text_field($_POST['image_prefix']) : 'demo-digital';
        $demo_slug = isset($_POST['demo_slug']) ? sanitize_text_field($_POST['demo_slug']) : 'mobile-accessories';
        $selected_ids_raw = isset($_POST['selected_media_ids']) ? sanitize_text_field($_POST['selected_media_ids']) : '';

        $explicit_ids = [];
        if (!empty($selected_ids_raw)) {
            $parts = explode(',', $selected_ids_raw);
            foreach ($parts as $p) {
                $val = (int)trim($p);
                if ($val > 0) {
                    $explicit_ids[] = $val;
                }
            }
        }

        try {
            switch ($step) {
                case 'cleanup_previous':
                    $res = self::cleanup_all_seeded_data();
                    wp_send_json_success(['message' => 'پاکسازی داده‌های قبلی دمو با موفقیت انجام شد. (' . $res . ' مورد پاکسازی گردید)']);
                    break;

                case 'categories':
                    $res = self::seed_categories($demo_slug);
                    wp_send_json_success(['message' => 'ایجاد دسته‌بندی‌های ۳ سطحی و اتصال متادیتای مکمل با موفقیت انجام شد. (' . $res . ' دسته پردازش شد)']);
                    break;

                case 'brands':
                    $res = self::seed_brands($demo_slug);
                    wp_send_json_success(['message' => 'ثبت ویژگی‌های برند، رنگ و گارانتی در ووکامرس انجام شد. (' . $res . ' برند)']);
                    break;

                case 'menu':
                    $res = self::seed_menu($demo_slug);
                    wp_send_json_success(['message' => 'ساخت فهرست درختی ۳ سطحی با دکمه دسته‌بندی‌ها و مگامنو انجام شد.']);
                    break;

                case 'widgets':
                    $res = self::seed_shop_widgets($demo_slug);
                    wp_send_json_success(['message' => 'ابزارک‌های سایدبار فروشگاه (فیلتر کالاهای موجود رخسار، قیمت، برند، رنگ و گارانتی) تنظیم شدند و ستون‌های فوتر خالی شدند.']);
                    break;

                case 'products_batch_1':
                    $res = self::seed_products(1, 15, $prefix, $explicit_ids, $demo_slug);
                    wp_send_json_success(['message' => 'بخش اول محصولات (۱ تا ۱۵) با تصاویر انتخابی ایجاد شد.']);
                    break;

                case 'products_batch_2':
                    $res = self::seed_products(16, 30, $prefix, $explicit_ids, $demo_slug);
                    wp_send_json_success(['message' => 'بخش دوم محصولات (۱۶ تا ۳۰) با تصاویر انتخابی ایجاد شد.']);
                    break;

                case 'articles':
                    $res = self::seed_articles($prefix, $explicit_ids, $demo_slug);
                    wp_send_json_success(['message' => 'ایجاد ۵ مقاله تخصصی و راهنمای خرید همراه با تصویر شاخص انجام شد.']);
                    break;

                case 'reviews':
                    $res = self::seed_reviews($prefix, $explicit_ids, $demo_slug);
                    wp_send_json_success(['message' => 'ثبت دیدگاه‌های خریداران با امتیاز ستاره‌ای و تصویر خریدار انجام شد.']);
                    break;

                case 'sync_images':
                    $res = self::sync_media_images_to_products($prefix, $explicit_ids);
                    if (!empty($res['count'])) {
                        wp_send_json_success([
                            'message' => 'تعداد ' . $res['count'] . ' تصویر از رسانه شناسایی شد و به ' . $res['products'] . ' محصول و مقاله متصل گردید.',
                            'images_found' => $res['count'],
                        ]);
                    } else {
                        wp_send_json_error([
                            'message' => 'هیچ تصویری یافت نشد. لطفاً تصاویر را از رسانه وردپرس انتخاب کنید یا در پوشه uploads قرار دهید.',
                        ]);
                    }
                    break;

                case 'sync_likes':
                    $res = self::sync_product_likes();
                    wp_send_json_success([
                        'message' => 'تعداد علاقه‌مندی‌های ' . $res['products'] . ' محصول با موفقیت بروزرسانی شد و ۴ محصول به علاقه‌مندی‌های حساب کاربری افزوده گردید.',
                        'products' => $res['products'],
                    ]);
                    break;

                default:
                    wp_send_json_error(['message' => 'گام نامعتبر: ' . esc_html($step)]);
            }
        } catch (\Throwable $e) {
            wp_send_json_error(['message' => 'خطا در گام ' . esc_html($step) . ': ' . $e->getMessage()]);
        }
    }

    /**
     * Helper to get available image attachment IDs from folder on host, media library picker, or prefix filtering
     */
    public static function get_media_image_ids($source = 'demo-digital', $explicit_ids = []) {
        global $wpdb;

        // 1. Highest Priority: Explicitly selected image IDs from WP Media Library Picker
        if (!empty($explicit_ids) && is_array($explicit_ids)) {
            $valid_ids = [];
            foreach ($explicit_ids as $eid) {
                $eid = (int)$eid;
                if ($eid > 0 && wp_attachment_is_image($eid)) {
                    $valid_ids[] = $eid;
                }
            }
            if (!empty($valid_ids)) {
                return array_values(array_unique($valid_ids));
            }
        }

        $source = trim((string)$source);
        if ($source === '') {
            $source = 'demo-digital';
        }

        $upload_dir = wp_upload_dir();
        $base_dir   = untrailingslashit($upload_dir['basedir']);
        $base_url   = untrailingslashit($upload_dir['baseurl']);

        // Auto-create default demo-digital directory if missing
        $default_dir = $base_dir . '/demo-digital';
        if (!file_exists($default_dir)) {
            wp_mkdir_p($default_dir);
        }

        $ids = [];

        // 1. Scan filesystem directly if $source is a folder on disk
        $disk_dir = '';
        $clean_source = trim($source, "/ \t\n\r\0\x0B");

        if (is_dir($source)) {
            $disk_dir = $source;
        } elseif (is_dir($base_dir . '/' . $clean_source)) {
            $disk_dir = $base_dir . '/' . $clean_source;
        } elseif (is_dir(ABSPATH . $clean_source)) {
            $disk_dir = ABSPATH . $clean_source;
        } elseif (strpos($clean_source, 'wp-content/uploads/') !== false) {
            $sub = substr($clean_source, strpos($clean_source, 'wp-content/uploads/') + strlen('wp-content/uploads/'));
            if (is_dir($base_dir . '/' . $sub)) {
                $disk_dir = $base_dir . '/' . $sub;
            }
        }

        if (!empty($disk_dir) && is_dir($disk_dir)) {
            $ids = self::import_images_from_disk_dir($disk_dir, $base_dir, $base_url);
        }

        // 2. Query attachments in current site DB matching source/folder/date/prefix
        if (empty($ids)) {
            $ids = self::query_media_by_source_or_prefix($source);
        }

        // 3. Multisite Fallback: Check Main Site (Blog 1) if empty in current subsite
        if (empty($ids) && is_multisite() && get_current_blog_id() !== 1) {
            switch_to_blog(1);
            $main_ids = self::query_media_by_source_or_prefix($source);
            restore_current_blog();

            if (!empty($main_ids)) {
                $cloned_ids = [];
                foreach ($main_ids as $m_id) {
                    switch_to_blog(1);
                    $file  = get_attached_file($m_id);
                    $guid  = wp_get_attachment_url($m_id);
                    $mime  = get_post_mime_type($m_id);
                    $title = get_the_title($m_id);
                    restore_current_blog();

                    if ($file && file_exists($file)) {
                        $existing_id = $wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type = 'attachment' AND guid = %s", $guid));
                        if ($existing_id) {
                            $cloned_ids[] = (int)$existing_id;
                        } else {
                            $attach_data = [
                                'guid'           => $guid,
                                'post_mime_type' => $mime,
                                'post_title'     => $title,
                                'post_content'   => '',
                                'post_status'    => 'inherit',
                            ];
                            $new_attach_id = wp_insert_attachment($attach_data, $file);
                            if ($new_attach_id && !is_wp_error($new_attach_id)) {
                                if (!function_exists('wp_generate_attachment_metadata')) {
                                    require_once(ABSPATH . 'wp-admin/includes/image.php');
                                }
                                $attach_meta = wp_generate_attachment_metadata($new_attach_id, $file);
                                wp_update_attachment_metadata($new_attach_id, $attach_meta);
                                $cloned_ids[] = (int)$new_attach_id;
                            }
                        }
                    }
                }
                if (!empty($cloned_ids)) {
                    $ids = $cloned_ids;
                }
            }
        }

        // 4. Fallback: If no matched images exist, get any image attachments from library
        if (empty($ids)) {
            $fallback_ids = $wpdb->get_col("
                SELECT ID FROM {$wpdb->posts}
                WHERE post_type = 'attachment'
                AND post_mime_type LIKE 'image/%'
                AND post_title != 'تصویر دمو دخل'
                ORDER BY ID DESC
                LIMIT 50
            ");
            if (!empty($fallback_ids)) {
                $ids = array_map('intval', $fallback_ids);
            }
        }

        // 5. Fallback: Placeholder if library is completely empty
        if (empty($ids)) {
            $placeholder_id = self::generate_placeholder_attachment();
            if ($placeholder_id) {
                $ids[] = $placeholder_id;
            }
        }

        return $ids;
    }

    /**
     * Import or link image files found directly in host disk directory
     */
    private static function import_images_from_disk_dir($disk_dir, $base_dir, $base_url) {
        global $wpdb;

        $disk_dir = rtrim($disk_dir, '/\\');
        if (!is_dir($disk_dir) || !is_readable($disk_dir)) {
            return [];
        }

        $valid_exts = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'avif'];
        $files = @scandir($disk_dir);
        if (!$files) {
            return [];
        }

        $image_files = [];
        foreach ($files as $file) {
            if ($file === '.' || $file === '..' || substr($file, 0, 1) === '.') {
                continue;
            }

            $full_path = $disk_dir . '/' . $file;
            if (!is_file($full_path)) {
                continue;
            }

            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if (!in_array($ext, $valid_exts, true)) {
                continue;
            }

            // Exclude thumbnail / generated sizes: e.g. -150x150.jpg, -300x200.png, -768x432.webp
            if (preg_match('/-\d+x\d+\.(jpe?g|png|webp|gif|avif)$/i', $file)) {
                continue;
            }

            $image_files[] = $full_path;
        }

        if (empty($image_files)) {
            return [];
        }

        natsort($image_files);

        if (!function_exists('wp_generate_attachment_metadata')) {
            require_once(ABSPATH . 'wp-admin/includes/image.php');
        }

        $attachment_ids = [];

        foreach ($image_files as $file_path) {
            $filename      = basename($file_path);
            $relative_path = ltrim(str_replace([$base_dir, '\\'], ['', '/'], $file_path), '/');
            $file_url      = $base_url . '/' . $relative_path;

            // Check if attachment record exists
            $existing_id = $wpdb->get_var($wpdb->prepare("
                SELECT post_id FROM {$wpdb->postmeta}
                WHERE meta_key = '_wp_attached_file' AND (meta_value = %s OR meta_value = %s)
                LIMIT 1
            ", $relative_path, $file_path));

            if (!$existing_id) {
                $existing_id = $wpdb->get_var($wpdb->prepare("
                    SELECT ID FROM {$wpdb->posts}
                    WHERE post_type = 'attachment' AND (guid = %s OR guid = %s)
                    LIMIT 1
                ", $file_url, $relative_path));
            }

            if ($existing_id) {
                $attachment_ids[] = (int)$existing_id;
                continue;
            }

            // Create attachment in Media Library
            $filetype  = wp_check_filetype($filename, null);
            $mime_type = !empty($filetype['type']) ? $filetype['type'] : 'image/jpeg';
            $title     = preg_replace('/\.[^.]+$/', '', $filename);

            $attachment = [
                'guid'           => $file_url,
                'post_mime_type' => $mime_type,
                'post_title'     => sanitize_text_field($title),
                'post_content'   => '',
                'post_status'    => 'inherit',
            ];

            $new_id = wp_insert_attachment($attachment, $file_path);
            if ($new_id && !is_wp_error($new_id)) {
                $meta = wp_generate_attachment_metadata($new_id, $file_path);
                if (!empty($meta)) {
                    wp_update_attachment_metadata($new_id, $meta);
                }
                update_post_meta($new_id, '_wp_attached_file', $relative_path);
                $attachment_ids[] = (int)$new_id;
            }
        }

        return $attachment_ids;
    }

    /**
     * Query image attachment IDs by folder name, date folder, or filename prefix
     */
    public static function query_media_by_source_or_prefix($source = 'demo-digital', $limit = 60) {
        global $wpdb;

        $clean = strtolower(trim((string)$source, "/ \t\n\r\0\x0B"));
        if ($clean === '') {
            return [];
        }

        $like_source_exact = $clean . '/%';
        $like_source_slash = '%/' . $wpdb->esc_like($clean) . '/%';
        $like_prefix_start = $wpdb->esc_like($clean) . '%';
        $like_prefix_slash = '%/' . $wpdb->esc_like($clean) . '%';
        $like_anywhere     = '%' . $wpdb->esc_like($clean) . '%';

        $ids = $wpdb->get_col($wpdb->prepare("
            SELECT DISTINCT p.ID FROM {$wpdb->posts} p
            LEFT JOIN {$wpdb->postmeta} pm ON (p.ID = pm.post_id AND pm.meta_key = '_wp_attached_file')
            WHERE p.post_type = 'attachment'
            AND p.post_mime_type LIKE 'image/%'
            AND p.post_title != 'تصویر دمو دخل'
            AND (
                LOWER(pm.meta_value) LIKE %s
                OR LOWER(pm.meta_value) LIKE %s
                OR LOWER(pm.meta_value) LIKE %s
                OR LOWER(p.guid) LIKE %s
                OR LOWER(p.post_title) LIKE %s
            )
            ORDER BY p.ID DESC
            LIMIT %d
        ", $like_source_exact, $like_source_slash, $like_prefix_slash, $like_anywhere, $like_prefix_start, $limit));

        return !empty($ids) ? array_map('intval', $ids) : [];
    }

    /**
     * Backward-compatible alias for query_media_by_prefix
     */
    public static function query_media_by_prefix($prefix = 'digital', $limit = 60) {
        return self::query_media_by_source_or_prefix($prefix, $limit);
    }

    /**
     * Scan host uploads directory to detect available folders for demo images
     */
    public static function get_detected_upload_folders() {
        $upload_dir = wp_upload_dir();
        $base_dir   = untrailingslashit($upload_dir['basedir']);

        // Auto-create default folder
        $default_folder = $base_dir . '/demo-digital';
        if (!file_exists($default_folder)) {
            wp_mkdir_p($default_folder);
        }

        $detected = ['demo-digital'];
        $ignored  = ['elementor', 'wc-logs', 'woocommerce_uploads', 'dakhl-chat-voice', '.', '..'];

        if (is_dir($base_dir) && is_readable($base_dir)) {
            $items = @scandir($base_dir);
            if ($items) {
                foreach ($items as $item) {
                    if (in_array($item, $ignored, true) || substr($item, 0, 1) === '.') {
                        continue;
                    }
                    $path = $base_dir . '/' . $item;
                    if (!is_dir($path)) {
                        continue;
                    }

                    if (preg_match('/^\d{4}$/', $item)) {
                        $month_items = @scandir($path);
                        if ($month_items) {
                            rsort($month_items);
                            foreach ($month_items as $m_item) {
                                if ($m_item === '.' || $m_item === '..' || substr($m_item, 0, 1) === '.') {
                                    continue;
                                }
                                if (is_dir($path . '/' . $m_item)) {
                                    $rel = $item . '/' . $m_item;
                                    if (!in_array($rel, $detected, true)) {
                                        $detected[] = $rel;
                                    }
                                }
                            }
                        }
                    } else {
                        if (!in_array($item, $detected, true)) {
                            $detected[] = $item;
                        }
                    }
                }
            }
        }

        return $detected;
    }

    /**
     * Auto-generate a clean placeholder image in Media Library if empty
     */
    private static function generate_placeholder_attachment() {
        $upload_dir = wp_upload_dir();
        $filename   = 'dakhl-demo-placeholder.png';
        $filepath   = $upload_dir['path'] . '/' . $filename;

        if (!file_exists($filepath)) {
            // 1x1 transparent PNG expanded to clean asset or minimal valid PNG
            $dummy_png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
            @file_put_contents($filepath, $dummy_png);
        }

        if (file_exists($filepath)) {
            $attachment = [
                'guid'           => $upload_dir['url'] . '/' . $filename,
                'post_mime_type' => 'image/png',
                'post_title'     => 'تصویر دمو دخل',
                'post_content'   => '',
                'post_status'    => 'inherit',
            ];
            $attach_id = wp_insert_attachment($attachment, $filepath);
            return $attach_id && !is_wp_error($attach_id) ? (int)$attach_id : 0;
        }

        return 0;
    }

    /**
     * Sync/Re-attach uploaded media images to existing seeded products and posts
     */
    public static function sync_media_images_to_products($source = 'demo-digital', $explicit_ids = []) {
        global $wpdb;

        $media_ids   = self::get_media_image_ids($source, $explicit_ids);
        $media_count = count($media_ids);
        if ($media_count === 0) {
            return ['count' => 0, 'products' => 0];
        }

        // Get all seeded posts & products
        $pids = $wpdb->get_col("
            SELECT post_id FROM {$wpdb->postmeta}
            WHERE meta_key = '_dakhl_demo_seed_item'
            AND meta_value = '1'
        ");

        if (empty($pids)) {
            $pids = $wpdb->get_col("
                SELECT ID FROM {$wpdb->posts}
                WHERE post_type IN ('product', 'post')
                AND post_status = 'publish'
                ORDER BY ID ASC
                LIMIT 60
            ");
        }

        $updated_products = 0;
        foreach ($pids as $idx => $pid) {
            $post_type = get_post_type($pid);
            if ($post_type === 'product') {
                $featured_img_id = $media_ids[$idx % $media_count];
                $gallery_ids = [
                    $media_ids[($idx + 1) % $media_count],
                    $media_ids[($idx + 2) % $media_count],
                    $media_ids[($idx + 3) % $media_count],
                ];

                set_post_thumbnail($pid, $featured_img_id);
                update_post_meta($pid, '_product_image_gallery', implode(',', $gallery_ids));

                // Also update variations if variable product
                $prod_obj = function_exists('wc_get_product') ? wc_get_product($pid) : null;
                if ($prod_obj && $prod_obj->is_type('variable')) {
                    $variations = $prod_obj->get_children();
                    foreach ($variations as $v_idx => $var_id) {
                        $v_img = $gallery_ids[$v_idx % count($gallery_ids)] ?? $featured_img_id;
                        set_post_thumbnail($var_id, $v_img);
                    }
                }

                $updated_products++;
            } elseif ($post_type === 'post') {
                $thumb_id = $media_ids[$idx % $media_count];
                set_post_thumbnail($pid, $thumb_id);
            }
        }

        // Also update reviews images
        $comments = get_comments([
            'meta_key' => '_helpful_upvotes',
        ]);
        if (!empty($comments)) {
            foreach ($comments as $c_idx => $comm) {
                $buyer_img = $media_ids[$c_idx % $media_count];
                update_comment_meta($comm->comment_ID, '_review_images', [$buyer_img]);
            }
        }

        // Also update product categories thumbnail_id
        $categories = get_terms([
            'taxonomy'   => 'product_cat',
            'hide_empty' => false,
        ]);
        if (!empty($categories) && !is_wp_error($categories)) {
            foreach ($categories as $cat_idx => $cat_term) {
                $cat_thumb = $media_ids[$cat_idx % $media_count];
                update_term_meta($cat_term->term_id, 'thumbnail_id', $cat_thumb);
            }
        }

        // Also update realistic wishlist / likes count on all seeded products
        self::sync_product_likes();

        return ['count' => $media_count, 'products' => $updated_products, 'categories' => !empty($categories) ? count($categories) : 0];
    }

    /**
     * Update and sync wishlist / likes count and sample user favorites for demo products
     */
    public static function sync_product_likes() {
        global $wpdb;

        $pids = $wpdb->get_col("
            SELECT post_id FROM {$wpdb->postmeta}
            WHERE meta_key = '_dakhl_demo_seed_item'
            AND meta_value = '1'
        ");

        if (empty($pids)) {
            $pids = $wpdb->get_col("
                SELECT ID FROM {$wpdb->posts}
                WHERE post_type = 'product'
                AND post_status = 'publish'
                ORDER BY ID ASC
                LIMIT 50
            ");
        }

        $realistic_likes = [42, 68, 35, 29, 19, 54, 31, 23, 14, 47, 62, 38, 25, 18, 51, 33, 21, 16, 44, 59, 27, 36, 12, 49, 65, 30, 22, 17, 53, 39];
        $current_uid = get_current_user_id();
        $sample_user_favs = [];
        $updated_count = 0;

        foreach ($pids as $idx => $pid) {
            $post_type = get_post_type($pid);
            if ($post_type !== 'product') {
                continue;
            }

            $likes_count = $realistic_likes[$idx % count($realistic_likes)];
            update_post_meta($pid, '_dakhl_product_likes', $likes_count);

            // Mark a few demo products as liked by current user (so heart icon is filled and user favorites page shows them)
            if ($current_uid && in_array(($idx + 1), [1, 4, 7, 11], true)) {
                $liked_users = get_post_meta($pid, '_dakhl_product_liked_users', true);
                if (!is_array($liked_users)) {
                    $liked_users = [];
                }
                $user_ident = 'user_' . $current_uid;
                if (!in_array($user_ident, $liked_users, true)) {
                    $liked_users[] = $user_ident;
                    update_post_meta($pid, '_dakhl_product_liked_users', $liked_users);
                }
                $sample_user_favs[] = (int)$pid;
            }

            $updated_count++;
        }

        if ($current_uid && !empty($sample_user_favs)) {
            $user_favs = get_user_meta($current_uid, '_dakhl_user_favorites', true);
            if (!is_array($user_favs)) {
                $user_favs = [];
            }
            $user_favs = array_values(array_unique(array_merge($user_favs, $sample_user_favs)));
            update_user_meta($current_uid, '_dakhl_user_favorites', $user_favs);
        }

        return ['products' => $updated_count];
    }

    /**
     * 1. Seed Categories & Cross-Sell Links
     */
    public static function seed_categories($demo_slug = 'mobile-accessories') {
        $data = self::get_category_structure_data($demo_slug);
        $term_map = []; // name => term_id
        $count = 0;

        // Level 1 (Parents)
        foreach ($data as $parent_name => $subcats) {
            $parent_term = self::ensure_term($parent_name, 'product_cat', 0);
            $parent_id = $parent_term['term_id'];
            $term_map[$parent_name] = $parent_id;
            $count++;

            // Level 2 (Subcategories)
            if (is_array($subcats)) {
                foreach ($subcats as $sub_name => $sub_subs) {
                    $sub_term = self::ensure_term($sub_name, 'product_cat', $parent_id);
                    $sub_id = $sub_term['term_id'];
                    $term_map[$sub_name] = $sub_id;
                    $count++;

                    // Level 3 (Sub-subcategories)
                    if (is_array($sub_subs)) {
                        foreach ($sub_subs as $leaf_name) {
                            $leaf_term = self::ensure_term($leaf_name, 'product_cat', $sub_id);
                            $term_map[$leaf_name] = $leaf_term['term_id'];
                            $count++;
                        }
                    }
                }
            }
        }

        // Assign Category Thumbnail Images
        $media_ids = self::get_media_image_ids();
        $m_count   = count($media_ids);
        if ($m_count > 0) {
            $cat_i = 0;
            foreach ($term_map as $t_id) {
                if (!get_term_meta($t_id, 'thumbnail_id', true)) {
                    update_term_meta($t_id, 'thumbnail_id', $media_ids[$cat_i % $m_count]);
                    $cat_i++;
                }
            }
        }

        // Connect Cross-Sell Categories (_dakhl_cross_sell_cats)
        if ($demo_slug === 'mobile-accessories') {
            $cable_ids = [];
            foreach (['شارژر و کابل', 'آداپتور و شارژر', 'کابل و تبدیل', 'شارژر وایرلس'] as $ckey) {
                if (isset($term_map[$ckey])) $cable_ids[] = $term_map[$ckey];
            }
            $glass_ids = [];
            foreach (['گلس و محافظ صفحه', 'محافظ صفحه نمایش', 'محافظ لنز دوربین'] as $gkey) {
                if (isset($term_map[$gkey])) $glass_ids[] = $term_map[$gkey];
            }
            $power_ids = [];
            foreach (['پاوربانک و شارژر', 'ظرفیت پاوربانک', 'نوع کاربرد پاوربانک'] as $pkey) {
                if (isset($term_map[$pkey])) $power_ids[] = $term_map[$pkey];
            }

            foreach (['قاب و کاور گوشی', 'قاب آیفون', 'قاب سامسونگ', 'قاب شیائومی', 'انواع جنس قاب'] as $case_key) {
                if (isset($term_map[$case_key])) {
                    $cross = array_merge($glass_ids, $cable_ids);
                    update_term_meta($term_map[$case_key], '_dakhl_cross_sell_cats', array_values(array_unique($cross)));
                }
            }
            foreach (['شارژر و کابل', 'آداپتور و شارژر'] as $ch_key) {
                if (isset($term_map[$ch_key])) {
                    update_term_meta($term_map[$ch_key], '_dakhl_cross_sell_cats', array_values(array_unique($power_ids)));
                }
            }
        } elseif ($demo_slug === 'smart-wearables') {
            $strap_acc_ids = [];
            foreach (['بند و لوازم ساعت', 'بند سیلیکونی و اوشن', 'بند فلزی و مجلسی', 'شارژر و محافظ ساعت', 'پاوربانک و شارژر'] as $wacc) {
                if (isset($term_map[$wacc])) $strap_acc_ids[] = $term_map[$wacc];
            }
            $earphone_acc_ids = [];
            foreach (['کیف و اکسسوری ایرپاد', 'کاور محافظ ایرپاد', 'تجهیزات نگهداری', 'پاوربانک و شارژر'] as $eacc) {
                if (isset($term_map[$eacc])) $earphone_acc_ids[] = $term_map[$eacc];
            }
            foreach (['ساعت هوشمند و مچ‌بند', 'طرح اپل‌واچ', 'صفحه گرد کلاسیک', 'مچ‌بند سلامتی'] as $watch_cat) {
                if (isset($term_map[$watch_cat]) && !empty($strap_acc_ids)) {
                    update_term_meta($term_map[$watch_cat], '_dakhl_cross_sell_cats', array_values(array_unique($strap_acc_ids)));
                }
            }
            foreach (['هندزفری و ایرپاد', 'ایرپاد نویزکنسلینگ', 'هندزفری گیمینگ', 'هندزفری گردنی'] as $ear_cat) {
                if (isset($term_map[$ear_cat]) && !empty($earphone_acc_ids)) {
                    update_term_meta($term_map[$ear_cat], '_dakhl_cross_sell_cats', array_values(array_unique($earphone_acc_ids)));
                }
            }
        } elseif ($demo_slug === 'phones') {
            $phone_acc_ids = [];
            foreach (['فروش اقساطی', 'طرح اقساطی', 'بیمه و گارانتی'] as $pacc) {
                if (isset($term_map[$pacc])) $phone_acc_ids[] = $term_map[$pacc];
            }
            foreach (['گوشی سامسونگ', 'سامسونگ سری A', 'سامسونگ سری S', 'گوشی شیائومی', 'ردمی نوت', 'سری پوکو', 'آنر و ریلمی', 'اپل آیفون'] as $phone_cat) {
                if (isset($term_map[$phone_cat]) && !empty($phone_acc_ids)) {
                    update_term_meta($term_map[$phone_cat], '_dakhl_cross_sell_cats', array_values(array_unique($phone_acc_ids)));
                }
            }
        } elseif ($demo_slug === 'gaming') {
            $gaming_acc_ids = [];
            foreach (['دسته و کنترلر', 'تجهیزات کامپیوتر', 'کیبورد مکانیکال', 'ماوس گیمینگ', 'صوتی و استریم', 'هدست گیمینگ', 'مبلمان گیمینگ', 'صندلی گیمینگ'] as $gacc) {
                if (isset($term_map[$gacc])) $gaming_acc_ids[] = $term_map[$gacc];
            }
            foreach (['کنسول بازی', 'پلی‌استیشن', 'ایکس‌باکس', 'کنسول دستی'] as $console_cat) {
                if (isset($term_map[$console_cat]) && !empty($gaming_acc_ids)) {
                    update_term_meta($term_map[$console_cat], '_dakhl_cross_sell_cats', array_values(array_unique($gaming_acc_ids)));
                }
            }
        } else {
            $accessories_ids = [];
            foreach (['لوازم جانبی موبایل', 'قاب و کاور گوشی', 'گلس و محافظ صفحه', 'شارژر و کابل', 'پاوربانک و شارژر همراه'] as $acc_key) {
                if (isset($term_map[$acc_key])) {
                    $accessories_ids[] = $term_map[$acc_key];
                }
            }

            $laptop_acc_ids = [];
            foreach (['لوازم جانبی لپ‌تاپ', 'ماوس و کیبورد', 'پایه خنک‌کننده کول‌پد', 'کیف و کوله پشتی', 'حافظه اس‌اس‌دی و هارد'] as $lacc_key) {
                if (isset($term_map[$lacc_key])) {
                    $laptop_acc_ids[] = $term_map[$lacc_key];
                }
            }

            $gaming_acc_ids = [];
            foreach (['تجهیزات گیمینگ', 'دسته و گیم‌پد', 'هدست گیمینگ'] as $gacc_key) {
                if (isset($term_map[$gacc_key])) {
                    $gaming_acc_ids[] = $term_map[$gacc_key];
                }
            }

            $watch_acc_ids = [];
            foreach (['لوازم ساعت هوشمند', 'بند ساعت', 'شارژر و محافظ ساعت'] as $wacc_key) {
                if (isset($term_map[$wacc_key])) {
                    $watch_acc_ids[] = $term_map[$wacc_key];
                }
            }

            // Apply cross-sell meta
            foreach (['موبایل و تبلت', 'گوشی موبایل', 'گوشی سامسونگ', 'گوشی شیائومی', 'گوشی اپل آیفون', 'تبلت سامسونگ', 'آیپد اپل'] as $phone_key) {
                if (isset($term_map[$phone_key]) && !empty($accessories_ids)) {
                    update_term_meta($term_map[$phone_key], '_dakhl_cross_sell_cats', $accessories_ids);
                }
            }

            foreach (['لپ‌تاپ و تجهیزات کامپیوتر', 'لپ‌تاپ', 'لپ‌تاپ ایسوس', 'مک‌بوک اپل', 'لپ‌تاپ لنوو'] as $lap_key) {
                if (isset($term_map[$lap_key]) && !empty($laptop_acc_ids)) {
                    update_term_meta($term_map[$lap_key], '_dakhl_cross_sell_cats', $laptop_acc_ids);
                }
            }

            foreach (['کنسول و تجهیزات بازی', 'کنسول بازی', 'پلی‌استیشن ۵', 'ایکس‌باکس'] as $gam_key) {
                if (isset($term_map[$gam_key]) && !empty($gaming_acc_ids)) {
                    update_term_meta($term_map[$gam_key], '_dakhl_cross_sell_cats', $gaming_acc_ids);
                }
            }

            foreach (['ساعت هوشمند', 'ساعت و مچ‌بند', 'ساعت هوشمند اپل', 'ساعت هوشمند سامسونگ', 'ساعت هوشمند شیائومی'] as $wat_key) {
                if (isset($term_map[$wat_key]) && !empty($watch_acc_ids)) {
                    update_term_meta($term_map[$wat_key], '_dakhl_cross_sell_cats', $watch_acc_ids);
                }
            }
        }

        return $count;
    }

    /**
     * 2. Seed Attributes & Brands (pa_brand, pa_color, pa_warranty)
     */
    public static function seed_brands($demo_slug = 'mobile-accessories') {
        // 1. Ensure Brand Attribute & Official Terms
        self::ensure_attribute('برند', 'brand');

        $profile = self::get_profile_class($demo_slug);
        if ($profile && method_exists($profile, 'get_brands')) {
            $brands = $profile::get_brands();
            if (method_exists($profile, 'get_colors')) {
                $colors = $profile::get_colors();
            } elseif (method_exists($profile, 'get_swatches')) {
                $colors = $profile::get_swatches();
            } else {
                $colors = [];
            }
        } else {
            $brands = [
                'سامسونگ'    => 'samsung',
                'اپل'        => 'apple',
                'شیائومی'    => 'xiaomi',
                'ایسوس'      => 'asus',
                'لنوو'       => 'lenovo',
                'سونی'       => 'sony',
                'جی‌بی‌ال'    => 'jbl',
                'انکر'       => 'anker',
                'آنر'        => 'honor',
                'مایکروسافت' => 'microsoft',
            ];
            $colors = [
                'مشکی تیتانیوم'     => ['slug' => 'titanium-black', 'hex' => '#1c1917'],
                'خاکستری تیتانیوم'  => ['slug' => 'titanium-gray', 'hex' => '#78716c'],
                'بنفش تیتانیوم'     => ['slug' => 'titanium-purple', 'hex' => '#581c87'],
                'سفید استارلایت'    => ['slug' => 'starlight-white', 'hex' => '#f8fafc'],
                'مشکی میدنایت'      => ['slug' => 'midnight-black', 'hex' => '#09090b'],
                'سبز'               => ['slug' => 'green', 'hex' => '#15803d'],
                'آبی یخی'           => ['slug' => 'ice-blue', 'hex' => '#38bdf8'],
                'بنفش روشن'         => ['slug' => 'light-purple', 'hex' => '#c084fc'],
                'لیمویی'            => ['slug' => 'lemon', 'hex' => '#facc15'],
                'نقره‌ای کلاسیک'     => ['slug' => 'classic-silver', 'hex' => '#94a3b8'],
                'مشکی کربن'         => ['slug' => 'carbon-black', 'hex' => '#18181b'],
                'قرمز کیهانی'       => ['slug' => 'cosmic-red', 'hex' => '#dc2626'],
                'سفید کلاسیک'       => ['slug' => 'classic-white', 'hex' => '#ffffff'],
                'آبی'               => ['slug' => 'blue', 'hex' => '#2563eb'],
            ];
        }

        $count = 0;
        if (is_array($brands)) {
            foreach ($brands as $key => $val) {
                if (is_array($val)) {
                    $b_name = isset($val['name']) ? (string)$val['name'] : '';
                    $b_slug = isset($val['slug']) ? (string)$val['slug'] : '';
                } else {
                    $b_name = is_string($key) ? $key : (string)$val;
                    $b_slug = (string)$val;
                }
                $b_name = trim($b_name);
                $b_slug = trim($b_slug);

                if (empty($b_name)) {
                    continue;
                }
                if (empty($b_slug)) {
                    $b_slug = sanitize_title($b_name);
                }

                $t = term_exists($b_name, 'pa_brand');
                if (!$t && !empty($b_slug)) {
                    $t = term_exists($b_slug, 'pa_brand');
                }
                if (!$t) {
                    wp_insert_term($b_name, 'pa_brand', ['slug' => $b_slug]);
                }
                $count++;
            }
        }

        // 2. Ensure Color Attribute & Terms (Color Swatch Type)
        self::ensure_attribute('رنگ', 'color', 'color');
        if (is_array($colors)) {
            foreach ($colors as $key => $cdata) {
                if (is_array($cdata)) {
                    if (isset($cdata['name'])) {
                        $c_name = (string)$cdata['name'];
                        $c_slug = isset($cdata['slug']) ? (string)$cdata['slug'] : sanitize_title($c_name);
                        $c_hex  = !empty($cdata['hex']) ? (string)$cdata['hex'] : (!empty($cdata['color']) ? (string)$cdata['color'] : '#0f172a');
                    } else {
                        $c_name = is_string($key) ? $key : '';
                        $c_slug = isset($cdata['slug']) ? (string)$cdata['slug'] : sanitize_title($c_name);
                        $c_hex  = !empty($cdata['hex']) ? (string)$cdata['hex'] : (!empty($cdata['color']) ? (string)$cdata['color'] : '#0f172a');
                    }
                } else {
                    $c_name = is_string($key) ? $key : (string)$cdata;
                    $c_slug = (string)$cdata;
                    $c_hex  = '#0f172a';
                }

                $c_name = trim($c_name);
                $c_slug = trim($c_slug);
                if (empty($c_name)) {
                    continue;
                }
                if (empty($c_slug)) {
                    $c_slug = sanitize_title($c_name);
                }
                if (empty($c_hex)) {
                    $c_hex = '#0f172a';
                }

                $t = term_exists($c_name, 'pa_color');
                if (!$t && !empty($c_slug)) {
                    $t = term_exists($c_slug, 'pa_color');
                }
                if (!$t) {
                    $inserted = wp_insert_term($c_name, 'pa_color', ['slug' => $c_slug]);
                    $term_id = (!is_wp_error($inserted) && isset($inserted['term_id'])) ? (int)$inserted['term_id'] : 0;
                } else {
                    $term_id = is_array($t) ? (int)$t['term_id'] : (is_object($t) ? (int)$t->term_id : (int)$t);
                }

                if ($term_id > 0) {
                    // Save meta for Variation Swatches (woo-variation-swatches, CFVSW) and Rokhsar theme
                    $clean_hex = sanitize_hex_color($c_hex) ?: '#0f172a';
                    update_term_meta($term_id, 'product_attribute_color', $clean_hex);
                    update_term_meta($term_id, 'color', $clean_hex);
                    update_term_meta($term_id, 'cfvsw_color', $clean_hex);
                }
            }
        }

        // 3. Ensure Warranty Attribute & Terms
        self::ensure_attribute('گارانتی', 'warranty');
        $warranties = [
            '۱۸ ماهه شرکتی معتبر' => '18-month-warranty',
            '۲۴ ماهه گارانتی اصلی' => '24-month-warranty',
            'ضمانت اصالت فیزیکی'  => 'physical-authenticity',
        ];
        foreach ($warranties as $name => $slug) {
            $t = term_exists($name, 'pa_warranty');
            if (!$t) {
                $t = term_exists($slug, 'pa_warranty');
            }
            if (!$t) {
                wp_insert_term($name, 'pa_warranty', ['slug' => $slug]);
            }
        }

        return $count;
    }

    /**
     * Helper to safely ensure a WooCommerce attribute taxonomy exists
     */
    private static function ensure_attribute($name, $slug, $type = 'select') {
        global $wpdb;

        if ($slug === 'color') {
            $type = 'color';
        }

        $taxonomy = 'pa_' . $slug;
        $table_name = $wpdb->prefix . 'woocommerce_attribute_taxonomies';
        $attr_id = 0;

        // 1. Check if table exists and has this attribute
        $table_exists = ($wpdb->get_var("SHOW TABLES LIKE '{$table_name}'") === $table_name);
        if ($table_exists) {
            $found_id = $wpdb->get_var($wpdb->prepare(
                "SELECT attribute_id FROM {$table_name} WHERE attribute_name = %s",
                $slug
            ));
            if ($found_id && is_numeric($found_id)) {
                $attr_id = (int)$found_id;
                // Ensure attribute_type is updated to $type (e.g. 'color' for variation swatches)
                $wpdb->update($table_name, ['attribute_type' => $type], ['attribute_id' => $attr_id]);
            }
        }

        // 2. If not found in table and taxonomy is not registered, try wc_create_attribute
        if (!$attr_id && function_exists('wc_create_attribute') && !taxonomy_exists($taxonomy)) {
            $created = wc_create_attribute([
                'name'         => $name,
                'slug'         => $slug,
                'type'         => $type,
                'order_by'     => 'menu_order',
                'has_archives' => true,
            ]);
            if (!is_wp_error($created) && is_numeric($created)) {
                $attr_id = (int)$created;
            }
        }

        // 3. If still missing from table, directly insert to guarantee presence for WC layered widgets
        if (!$attr_id && $table_exists) {
            $wpdb->replace(
                $table_name,
                [
                    'attribute_name'    => $slug,
                    'attribute_label'   => $name,
                    'attribute_type'    => $type,
                    'attribute_orderby' => 'menu_order',
                    'attribute_public'  => 1,
                ],
                ['%s', '%s', '%s', '%s', '%d']
            );
            $attr_id = (int)$wpdb->insert_id;
        }

        // 4. Ensure taxonomy is registered in current PHP request
        if (!taxonomy_exists($taxonomy)) {
            register_taxonomy($taxonomy, ['product'], [
                'hierarchical'          => false,
                'show_ui'               => false,
                'query_var'             => true,
                'rewrite'               => false,
                'public'                => true,
                'show_in_nav_menus'     => false,
                'show_admin_column'     => false,
                'update_count_callback' => '_update_post_term_count',
            ]);
        }

        delete_transient('wc_attribute_taxonomies');

        return $attr_id;
    }

    /**
     * Helper to synchronize and enforce Color swatch settings and hex codes on existing terms
     */
    public static function sync_color_swatches() {
        self::ensure_attribute('رنگ', 'color', 'color');
        $color_map = [
            'مشکی تیتانیوم'     => '#1c1917',
            'خاکستری تیتانیوم'  => '#78716c',
            'بنفش تیتانیوم'     => '#581c87',
            'سفید استارلایت'    => '#f8fafc',
            'مشکی میدنایت'      => '#09090b',
            'سبز'               => '#15803d',
            'آبی یخی'           => '#38bdf8',
            'بنفش روشن'         => '#c084fc',
            'لیمویی'            => '#facc15',
            'نقره‌ای کلاسیک'     => '#94a3b8',
            'مشکی کربن'         => '#18181b',
            'قرمز کیهانی'       => '#dc2626',
            'سفید کلاسیک'       => '#ffffff',
            'آبی'               => '#2563eb',
            'مشکی'              => '#000000',
            'سفید'              => '#ffffff',
            'قرمز'              => '#ef4444',
            'زرد'               => '#eab308',
            'طلایی'             => '#d97706',
            'نقره‌ای'            => '#cbd5e1',
            'صورتی'             => '#ec4899',
            'نارنجی'            => '#f97316',
            'قهوه‌ای'            => '#78350f',
            'طوسی'              => '#64748b',
        ];

        $terms = get_terms([
            'taxonomy'   => 'pa_color',
            'hide_empty' => false,
        ]);
        if (!empty($terms) && !is_wp_error($terms)) {
            foreach ($terms as $term) {
                $hex = $color_map[$term->name] ?? null;
                if (!$hex) {
                    $slug = $term->slug;
                    foreach ($color_map as $k => $h) {
                        if (strpos($slug, sanitize_title($k)) !== false) {
                            $hex = $h;
                            break;
                        }
                    }
                }
                if (!$hex) {
                    $hex = '#334155';
                }
                update_term_meta($term->term_id, 'product_attribute_color', sanitize_hex_color($hex));
                update_term_meta($term->term_id, 'color', sanitize_hex_color($hex));
            }
        }
    }

    /**
     * Helper to ensure a page exists with specified shortcode content
     */
    public static function ensure_page($slug, $title, $content, $template = '') {
        $page = get_page_by_path($slug);
        if (!$page) {
            $page_by_title = get_page_by_title($title);
            if ($page_by_title) {
                $page = $page_by_title;
            }
        }
        if ($page) {
            if (empty($page->post_content) || (strpos($page->post_content, '[') === false && !empty($content))) {
                wp_update_post([
                    'ID'           => $page->ID,
                    'post_content' => $content,
                ]);
            }
            if (!empty($template)) {
                update_post_meta($page->ID, '_wp_page_template', $template);
            }
            return $page->ID;
        }

        $page_id = wp_insert_post([
            'post_title'   => $title,
            'post_name'    => $slug,
            'post_content' => $content,
            'post_status'  => 'publish',
            'post_type'    => 'page',
        ]);
        if ($page_id && !is_wp_error($page_id)) {
            if (!empty($template)) {
                update_post_meta($page_id, '_wp_page_template', $template);
            }
            update_post_meta($page_id, '_dakhl_demo_seed_item', '1');
            return $page_id;
        }
        return 0;
    }

    /**
     * Apply tailored theme options from demo JSON profile
     */
    public static function apply_demo_options($demo_slug = 'mobile-accessories') {
        $json_file = get_template_directory() . '/inc/demos/' . $demo_slug . '/theme-options.json';
        if (file_exists($json_file)) {
            $raw = file_get_contents($json_file);
            $data = json_decode($raw, true);
            if (!empty($data['options']) && is_array($data['options'])) {
                $current = get_option('dakhl_theme_options', []);
                if (!is_array($current)) {
                    $current = [];
                }
                $merged = array_merge($current, $data['options']);
                $merged['dynamic_pricing_enable'] = '1';
                update_option('dakhl_theme_options', $merged);

                // Synchronize Elementor widgets colors on homepage
                if (class_exists('\Dakhl\Admin\DemoImporter')) {
                    \Dakhl\Admin\DemoImporter::sync_elementor_colors_to_demo($demo_slug);
                }

                return true;
            }
        }
        return false;
    }

    /**
     * Seed Tailored & Non-Repetitive Homepage Layout for Active Demo
     */
    /**
     * Generate an intelligent randomized layout order for homepage Elementor sections.
     * Ensures high visual quality, varied section openers, alternating product/banner sections,
     * and proper placement of Hero at top and Bento/Brands at bottom.
     *
     * @param mixed $seed Optional seed (string or int) for deterministic pseudo-randomness
     * @return array Array of Elementor widget IDs
     */
    public static function generate_random_layout_order($seed = null) {
        if ($seed !== null) {
            mt_srand(is_numeric($seed) ? intval($seed) : crc32(strval($seed)));
        }

        $widgets = [
            'SLIDER_DESK' => 'd90c0af',
            'SLIDER_MOB'  => 'a2dae27',
            'CAROUSEL'    => 'a4979eb',
            'SQUARE'      => '802c5d9',
            'BUNDLE'      => 'fa3c5c8',
            'VIDEO'       => '0abddb1',
            'BANNERS_2A'  => '3da618f',
            'BANNERS_2B'  => 'a8a5d7a',
            'BANNERS_3'   => '61d94e3',
            'BANNERS_4'   => 'ce1ccc5',
            'RANKED'      => 'b206de8',
            'CAT_TABS'    => '043f1a0',
            'TRIPLE'      => 'b172bcc',
            'MULTI_ROW'   => '75b70e9',
            'CAT_PROD'    => '0123dca',
            'TEXT_LINK'   => '655bc7f',
            'BENTO'       => 'dbb8158',
            'BRANDS'      => '41c5ef5',
        ];

        $top = [$widgets['SLIDER_DESK'], $widgets['SLIDER_MOB']];
        $bottom = (mt_rand(0, 1) === 0)
            ? [$widgets['BRANDS'], $widgets['BENTO']]
            : [$widgets['BENTO'], $widgets['BRANDS']];

        $openers = ['CAROUSEL', 'SQUARE', 'BUNDLE', 'VIDEO', 'RANKED', 'TRIPLE', 'CAT_TABS', 'CAT_PROD'];
        $chosen_opener = $openers[mt_rand(0, count($openers) - 1)];

        $products = array_values(array_diff([
            'CAROUSEL', 'SQUARE', 'BUNDLE', 'VIDEO', 'RANKED',
            'CAT_TABS', 'TRIPLE', 'MULTI_ROW', 'CAT_PROD', 'TEXT_LINK'
        ], [$chosen_opener]));
        shuffle($products);

        $banners = ['BANNERS_2A', 'BANNERS_2B', 'BANNERS_3', 'BANNERS_4'];
        shuffle($banners);
        $picked_banners = array_slice($banners, 0, mt_rand(2, 3));

        $middle = [$widgets[$chosen_opener]];
        $b_idx = 0;
        $p_count = 0;
        foreach ($products as $p) {
            $middle[] = $widgets[$p];
            $p_count++;
            if ($p_count % 2 === 0 && isset($picked_banners[$b_idx])) {
                $middle[] = $widgets[$picked_banners[$b_idx]];
                $b_idx++;
            }
        }
        while (isset($picked_banners[$b_idx])) {
            $middle[] = $widgets[$picked_banners[$b_idx]];
            $b_idx++;
        }

        if ($seed !== null) {
            mt_srand();
        }

        return array_merge($top, $middle, $bottom);
    }

    /**
     * Get distinct, handcrafted homepage layout order for any demo.
     * Guarantees 100% unique sequence for each demo profile.
     *
     * @param string $demo_slug
     * @param bool   $force_random If true, returns a dynamically randomized permutation
     * @return array Array of Elementor widget IDs
     */
    public static function get_demo_layout_order($demo_slug = '', $force_random = false) {
        if ($force_random) {
            return self::generate_random_layout_order();
        }

        $widgets = [
            'SLIDER_DESK' => 'd90c0af',
            'SLIDER_MOB'  => 'a2dae27',
            'CAROUSEL'    => 'a4979eb',
            'SQUARE'      => '802c5d9',
            'BUNDLE'      => 'fa3c5c8',
            'VIDEO'       => '0abddb1',
            'BANNERS_2A'  => '3da618f',
            'BANNERS_2B'  => 'a8a5d7a',
            'BANNERS_3'   => '61d94e3',
            'BANNERS_4'   => 'ce1ccc5',
            'RANKED'      => 'b206de8',
            'CAT_TABS'    => '043f1a0',
            'TRIPLE'      => 'b172bcc',
            'MULTI_ROW'   => '75b70e9',
            'CAT_PROD'    => '0123dca',
            'TEXT_LINK'   => '655bc7f',
            'BENTO'       => 'dbb8158',
            'BRANDS'      => '41c5ef5',
        ];

        // 30 distinct handcrafted layouts designed for diverse e-commerce experiences
        $layouts = [
            'mobile-accessories' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'CAROUSEL', 'BANNERS_2A', 'TRIPLE', 'CAT_TABS',
                'BANNERS_3', 'BUNDLE', 'VIDEO', 'RANKED', 'TEXT_LINK', 'MULTI_ROW', 'BRANDS', 'BENTO'
            ],
            'smart-wearables' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'SQUARE', 'VIDEO', 'CAROUSEL', 'BANNERS_2B', 'RANKED',
                'BUNDLE', 'BANNERS_2A', 'CAT_TABS', 'TRIPLE', 'TEXT_LINK', 'MULTI_ROW', 'BENTO', 'BRANDS'
            ],
            'phones' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'BANNERS_2A', 'CAROUSEL', 'RANKED', 'CAT_PROD',
                'BANNERS_2B', 'TRIPLE', 'VIDEO', 'BUNDLE', 'MULTI_ROW', 'CAT_TABS', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'gaming' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'BUNDLE', 'CAROUSEL', 'VIDEO', 'SQUARE', 'BANNERS_3',
                'RANKED', 'TRIPLE', 'CAT_TABS', 'BANNERS_2A', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'computer-office' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'CAT_PROD', 'CAROUSEL', 'TRIPLE', 'BANNERS_2A', 'BUNDLE',
                'CAT_TABS', 'MULTI_ROW', 'BANNERS_4', 'VIDEO', 'RANKED', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'content-creation' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'VIDEO', 'BUNDLE', 'CAROUSEL', 'BANNERS_2A', 'SQUARE',
                'CAT_TABS', 'TRIPLE', 'BANNERS_3', 'RANKED', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'skincare' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'RANKED', 'BUNDLE', 'CAROUSEL', 'BANNERS_2B', 'SQUARE',
                'TRIPLE', 'CAT_TABS', 'VIDEO', 'BANNERS_2A', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'cosmetics' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'SQUARE', 'VIDEO', 'CAROUSEL', 'BANNERS_2A', 'TRIPLE',
                'RANKED', 'BUNDLE', 'CAT_TABS', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'perfume' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'BUNDLE', 'CAROUSEL', 'SQUARE', 'BANNERS_2A', 'RANKED',
                'TRIPLE', 'CAT_TABS', 'BANNERS_4', 'VIDEO', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'haircare' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'TRIPLE', 'CAROUSEL', 'SQUARE', 'BANNERS_2A', 'BUNDLE',
                'RANKED', 'CAT_TABS', 'VIDEO', 'BANNERS_2B', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'supplements' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'CAROUSEL', 'BANNERS_2A', 'RANKED', 'BUNDLE', 'SQUARE',
                'TRIPLE', 'CAT_TABS', 'VIDEO', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'women-loungewear' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'SQUARE', 'TRIPLE', 'CAROUSEL', 'BANNERS_2A', 'CAT_TABS',
                'BUNDLE', 'RANKED', 'VIDEO', 'BANNERS_2B', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'streetwear' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'SQUARE', 'VIDEO', 'CAROUSEL', 'BANNERS_3', 'CAT_TABS',
                'BUNDLE', 'RANKED', 'TRIPLE', 'BANNERS_2A', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'jewelry-accessories' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'BUNDLE', 'SQUARE', 'CAROUSEL', 'BANNERS_2A', 'TRIPLE',
                'CAT_TABS', 'RANKED', 'VIDEO', 'BANNERS_4', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'bags-shoes' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'TRIPLE', 'CAROUSEL', 'BANNERS_2A', 'SQUARE', 'CAT_TABS',
                'BUNDLE', 'RANKED', 'VIDEO', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'scarves-hats' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'SQUARE', 'CAROUSEL', 'BANNERS_2A', 'CAT_TABS', 'TRIPLE',
                'BUNDLE', 'RANKED', 'VIDEO', 'BANNERS_2B', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'socks' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'CAROUSEL', 'SQUARE', 'TRIPLE', 'BANNERS_2A', 'CAT_TABS',
                'BUNDLE', 'VIDEO', 'RANKED', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'home-decor' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'BUNDLE', 'SQUARE', 'CAROUSEL', 'BANNERS_2A', 'CAT_TABS',
                'TRIPLE', 'VIDEO', 'RANKED', 'BANNERS_4', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'organizers' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'CAT_TABS', 'CAROUSEL', 'BANNERS_2A', 'BUNDLE', 'SQUARE',
                'TRIPLE', 'VIDEO', 'RANKED', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'kitchen-appliances' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'CAT_PROD', 'CAROUSEL', 'BANNERS_2A', 'BUNDLE', 'RANKED',
                'SQUARE', 'TRIPLE', 'VIDEO', 'BANNERS_2B', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'mugs-ceramics' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'SQUARE', 'CAROUSEL', 'BUNDLE', 'BANNERS_2A', 'TRIPLE',
                'CAT_TABS', 'VIDEO', 'RANKED', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'lighting-led' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'VIDEO', 'SQUARE', 'CAROUSEL', 'BANNERS_2A', 'TRIPLE',
                'BUNDLE', 'CAT_TABS', 'RANKED', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'petshop' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'CAROUSEL', 'BUNDLE', 'BANNERS_2A', 'CAT_TABS',
                'VIDEO', 'TRIPLE', 'SQUARE', 'RANKED', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'stationery' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'SQUARE', 'BUNDLE', 'CAROUSEL', 'BANNERS_2A', 'TRIPLE',
                'CAT_TABS', 'VIDEO', 'RANKED', 'BANNERS_2B', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'books-boardgames' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'RANKED', 'CAROUSEL', 'BANNERS_2A', 'CAT_TABS', 'SQUARE',
                'BUNDLE', 'TRIPLE', 'VIDEO', 'BANNERS_4', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'camping' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'VIDEO', 'BUNDLE', 'CAROUSEL', 'BANNERS_2A', 'SQUARE',
                'TRIPLE', 'CAT_TABS', 'RANKED', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'home-fitness' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'BUNDLE', 'CAROUSEL', 'CAT_TABS', 'BANNERS_2A', 'SQUARE',
                'TRIPLE', 'VIDEO', 'RANKED', 'BANNERS_2B', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'car-accessories' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'CAT_PROD', 'CAROUSEL', 'BANNERS_2A', 'BUNDLE', 'SQUARE',
                'TRIPLE', 'VIDEO', 'CAT_TABS', 'RANKED', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'coffee-tea' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'SQUARE', 'TRIPLE', 'CAROUSEL', 'BANNERS_2A', 'BUNDLE',
                'CAT_TABS', 'VIDEO', 'RANKED', 'BANNERS_2B', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
            'organic-food' => [
                'SLIDER_DESK', 'SLIDER_MOB', 'BUNDLE', 'CAROUSEL', 'BANNERS_2A', 'CAT_TABS', 'SQUARE',
                'TRIPLE', 'VIDEO', 'RANKED', 'BANNERS_3', 'MULTI_ROW', 'TEXT_LINK', 'BRANDS', 'BENTO'
            ],
        ];

        if (isset($layouts[$demo_slug])) {
            return array_map(function($key) use ($widgets) {
                return $widgets[$key];
            }, $layouts[$demo_slug]);
        }

        return self::generate_random_layout_order($demo_slug);
    }

    public static function seed_homepage_layout($demo_slug = 'mobile-accessories', $front_page_id = null) {
        // Automatically sync tailored demo theme options (colors, buttons, widgets)
        self::apply_demo_options($demo_slug);

        if (!$front_page_id) {
            $front_page_id = (int)get_option('page_on_front');
        }
        if (!$front_page_id) {
            $fp = get_page_by_title('صفحه اصلی');
            if (!$fp) $fp = get_page_by_title('خانه');
            if (!$fp) $fp = get_page_by_title('Home');
            if ($fp) $front_page_id = $fp->ID;
        }
        if (!$front_page_id) {
            return false;
        }

        // Load baseline template as safety fallback
        $baseline_path = get_template_directory() . '/inc/demos/elementor-homepage-baseline.json';
        $baseline_elements = [];
        $baseline_widgets_by_id = [];
        $baseline_widgets_by_type = [];

        if (file_exists($baseline_path)) {
            $raw_baseline = file_get_contents($baseline_path);
            $raw_baseline = str_replace('http://localhost/dakhl', home_url(), $raw_baseline);
            $decoded_baseline = json_decode($raw_baseline, true);
            if (is_array($decoded_baseline)) {
                $baseline_elements = $decoded_baseline;
                if (!empty($baseline_elements[1]['elements']) && is_array($baseline_elements[1]['elements'])) {
                    foreach ($baseline_elements[1]['elements'] as $bw) {
                        if (!empty($bw['id'])) {
                            $baseline_widgets_by_id[$bw['id']] = $bw;
                        }
                        if (!empty($bw['widgetType']) && !isset($baseline_widgets_by_type[$bw['widgetType']])) {
                            $baseline_widgets_by_type[$bw['widgetType']] = $bw;
                        }
                    }
                }
            }
        }

        $meta_raw = get_post_meta($front_page_id, '_elementor_data', true);
        $elements = (!empty($meta_raw) && is_string($meta_raw)) ? json_decode($meta_raw, true) : (is_array($meta_raw) ? $meta_raw : []);
        if (!is_array($elements) || empty($elements)) {
            $elements = $baseline_elements;
        }

        // Check if stories container (dakhl-stories) exists, restore from baseline if missing
        $has_stories = false;
        foreach ($elements as $el) {
            if (!empty($el['elements']) && is_array($el['elements'])) {
                foreach ($el['elements'] as $child) {
                    if (isset($child['widgetType']) && $child['widgetType'] === 'dakhl-stories') {
                        $has_stories = true;
                        break 2;
                    }
                }
            }
        }
        if (!$has_stories && !empty($baseline_elements[0])) {
            array_unshift($elements, $baseline_elements[0]);
        }

        // Locate main widgets container (container holding non-stories widgets)
        $container_idx = null;
        $max_count = -1;
        foreach ($elements as $idx => $el) {
            $is_story_container = false;
            if (!empty($el['elements']) && is_array($el['elements'])) {
                foreach ($el['elements'] as $child) {
                    if (isset($child['widgetType']) && $child['widgetType'] === 'dakhl-stories') {
                        $is_story_container = true;
                        break;
                    }
                }
            }
            if ($is_story_container) {
                continue;
            }
            $count = (!empty($el['elements']) && is_array($el['elements'])) ? count($el['elements']) : 0;
            if ($count > $max_count) {
                $max_count = $count;
                $container_idx = $idx;
            }
        }

        // If no main container exists (e.g. user deleted Container 1), restore Container 1 from baseline
        if ($container_idx === null) {
            if (!empty($baseline_elements[1])) {
                $elements[] = $baseline_elements[1];
                $container_idx = count($elements) - 1;
            } else {
                return false;
            }
        }

        // Index all existing widgets by widgetType and id
        $widgets_by_id = [];
        $widgets_by_type = [];
        if (!empty($elements[$container_idx]['elements']) && is_array($elements[$container_idx]['elements'])) {
            foreach ($elements[$container_idx]['elements'] as $widget) {
                $wid = isset($widget['id']) ? $widget['id'] : '';
                $wtype = isset($widget['widgetType']) ? $widget['widgetType'] : '';
                if ($wid) {
                    $widgets_by_id[$wid] = $widget;
                }
                if ($wtype && !isset($widgets_by_type[$wtype])) {
                    $widgets_by_type[$wtype] = $widget;
                }
            }
        }

        // Retrieve real demo categories (top-level and 2nd level)
        $profile = self::get_profile_class($demo_slug);
        $demo_cats = [];
        if ($profile && method_exists($profile, 'get_categories')) {
            $cat_tree = $profile::get_categories();
            foreach ($cat_tree as $parent_name => $sub_cats) {
                $parent_term = get_term_by('name', $parent_name, 'product_cat');
                if ($parent_term && !is_wp_error($parent_term)) {
                    $demo_cats[] = ['id' => (int)$parent_term->term_id, 'name' => $parent_term->name];
                }
                if (is_array($sub_cats)) {
                    foreach (array_keys($sub_cats) as $sub_name) {
                        $sub_term = get_term_by('name', $sub_name, 'product_cat');
                        if ($sub_term && !is_wp_error($sub_term)) {
                            $demo_cats[] = ['id' => (int)$sub_term->term_id, 'name' => $sub_term->name];
                        }
                    }
                }
            }
        }

        // Retrieve real demo products (for bundle hotspot)
        $demo_prods = get_posts([
            'post_type'      => 'product',
            'posts_per_page' => 4,
            'post_status'    => 'publish',
            'orderby'        => 'ID',
            'order'          => 'ASC',
        ]);
        $prod_ids = !empty($demo_prods) ? wp_list_pluck($demo_prods, 'ID') : [];

        // Get tailored non-repetitive layout order for this demo
        $desired_order = self::get_demo_layout_order($demo_slug);

        // Define per-demo configurations
        switch ($demo_slug) {
            case 'smart-wearables':
                $carousel_title = 'حراج ساعت و گجت';
                $carousel_banner = 'شگفت‌انگیز';
                $video_title = 'بررسی ویدیویی';
                $video_sub = 'آنباکس و تست گجت‌های هوشمند';
                $ranked_sub = 'بر اساس امتیاز کاربران';
                $ranked_high = 'برترین';
                $ranked_suf = 'ساعت و گجت';
                $bundle_title = 'کالا پک';
                $bundle_sub = 'پک ساعت هوشمند اولترا + بند استیل + شارژر وایرلس';
                $tabs_title = 'کالکشن گجت‌ها';
                $triple_title = 'ویترین گجت‌ها';
                $square_title = 'ساعت و ایرپاد';
                $multirow_title = 'پرفروش‌ترین گجت‌ها';
                $bento_high = 'راهنمای';
                $bento_reg = 'خرید گجت';
                $bento_sub = 'بررسی تخصصی سنسورهای سلامتی و باتری';
                break;

            case 'phones':
                $carousel_title = 'حراج ویژه گوشی';
                $carousel_banner = 'پیشنهاد طلایی';
                $video_title = 'بررسی ویدیویی موبایل';
                $video_sub = 'تست سرعت و کیفیت دوربین گوشی‌ها';
                $ranked_sub = 'پرفروش‌ترین‌های بازار';
                $ranked_high = 'محبوب‌ترین';
                $ranked_suf = 'گوشی‌های موبایل';
                $bundle_title = 'کالا پک';
                $bundle_sub = 'پکیج طلایی موبایل + آداپتور اورجینال + کاور و گلس';
                $tabs_title = 'انواع گوشی هوشمند';
                $triple_title = 'دسته‌بندی گوشی‌ها';
                $square_title = 'گوشی‌های منتخب';
                $multirow_title = 'پرفروش‌ترین گوشی‌ها';
                $bento_high = 'مقایسه';
                $bento_reg = 'تخصصی گوشی';
                $bento_sub = 'بررسی عملکرد دوربین، پردازنده و شارژدهی';
                break;

            case 'gaming':
                $carousel_title = 'حراج تجهیزات گیمینگ';
                $carousel_banner = 'گیم‌استیشن';
                $video_title = 'بررسی ویدیویی بازی';
                $video_sub = 'تست بازی‌ها و تجهیزات روز';
                $ranked_sub = 'تجهیزات گیمرهای حرفه‌ای';
                $ranked_high = 'برترین';
                $ranked_suf = 'تجهیزات گیمینگ';
                $bundle_title = 'کالا پک گیمینگ';
                $bundle_sub = 'باندل پلی‌استیشن ۵ + دسته دوال‌سنس + بازی فیزیکی';
                $tabs_title = 'کنسول و گیمینگ';
                $triple_title = 'کنسول و اکسسوری';
                $square_title = 'ست‌های گیمینگ';
                $multirow_title = 'پرفروش‌ترین‌های گیمینگ';
                $bento_high = 'اخبار';
                $bento_reg = 'دنیای بازی';
                $bento_sub = 'بررسی بازی‌های برتر سال و ترفندهای گیمینگ';
                break;

            case 'computer-office':
                $carousel_title = 'حراج تجهیزات اداری';
                $carousel_banner = 'ارتقای میز کار';
                $video_title = 'بررسی ویدیویی وبکم';
                $video_sub = 'تست وبکم و تجهیزات اداری';
                $ranked_sub = 'محبوب‌ترین‌های دورکاری';
                $ranked_high = 'پرفروش‌ترین';
                $ranked_suf = 'هارد و حافظه';
                $bundle_title = 'کالا پک دورکاری';
                $bundle_sub = 'پک ارگونومیک: ماوس MX Master + کیبورد بی‌سیم + کول‌پد';
                $tabs_title = 'تجهیزات و مانیتور';
                $triple_title = 'هارد و مانیتور';
                $square_title = 'تجهیزات ارگونومیک';
                $multirow_title = 'پرفروش‌ترین تجهیزات';
                $bento_high = 'آموزش';
                $bento_reg = 'بهره‌وری اداری';
                $bento_sub = 'راهنمای ارگونومی کار خانگی و حفظ سلامت مچ دست';
                break;

            case 'content-creation':
                $carousel_title = 'حراج تجهیزات استودیو';
                $carousel_banner = 'استودیو پلاس';
                $video_title = 'بررسی نور و صدا';
                $video_sub = 'تست میکروفون و رینگ‌لایت';
                $ranked_sub = 'محبوب بلاگرها و یوتیوبرها';
                $ranked_high = 'برترین';
                $ranked_suf = 'میکروفون و نور';
                $bundle_title = 'کالا پک بلاگری';
                $bundle_sub = 'پکیج استودیو کامل: میکروفون بی‌سیم + رینگ‌لایت ۱۸ اینچ + سه‌پایه';
                $tabs_title = 'تجهیزات تولید محتوا';
                $triple_title = 'میکروفون و نور';
                $square_title = 'تجهیزات استودیویی';
                $multirow_title = 'پرفروش‌ترین تجهیزات';
                $bento_high = 'آموزش';
                $bento_reg = 'تولید محتوا';
                $bento_sub = 'اصول نورپردازی ۳ نقطه‌ای و تکنیک‌های کروماکی بدون سایه';
                break;

            case 'skincare':
                $carousel_title = 'حراج روتین پوستی';
                $carousel_banner = 'روتین شاداب';
                $video_title = 'آموزش ویدیویی';
                $video_sub = 'نحوه مصرف سرم‌ها و ضدآفتاب';
                $ranked_sub = 'محبوب‌ترین‌های روتین روز';
                $ranked_high = 'برترین';
                $ranked_suf = 'سرم و ضدآفتاب';
                $bundle_title = 'پک روتین پوستی';
                $bundle_sub = 'شوینده سالیسیلیک + سرم نیاسینامید + آبرسان هیدرو بوست';
                $tabs_title = 'مراقبت تخصصی پوست';
                $triple_title = 'دسته‌های پوستی';
                $square_title = 'ویترین روتین پوستی';
                $multirow_title = 'پرفروش‌ترین‌های پوست';
                $bento_high = 'آموزش';
                $bento_reg = 'روتین پوستی';
                $bento_sub = 'راهنمای گام‌به‌گام مراقبت روزانه و شبانه برای داشتن پوستی شاداب';
                break;

            case 'cosmetics':
                $carousel_title = 'حراج لوازم آرایشی';
                $carousel_banner = 'ترند میکاپ';
                $video_title = 'آموزش میکاپ';
                $video_sub = 'ترفندهای آرایش نچرال با تینت';
                $ranked_sub = 'محبوب‌ترین‌های آرایش صورت و لب';
                $ranked_high = 'برترین';
                $ranked_suf = 'لوازم آرایشی';
                $bundle_title = 'پک میکاپ نچرال';
                $bundle_sub = 'تینت لب کره‌ای + رژگونه شیگلم + کانسیلر میبلین';
                $tabs_title = 'لوازم آرایشی ترند';
                $triple_title = 'ویترین آرایشی';
                $square_title = 'آرایش صورت و لب';
                $multirow_title = 'پرفروش‌ترین‌های آرایشی';
                $bento_high = 'ترفند';
                $bento_reg = 'میکاپ روزانه';
                $bento_sub = 'اصول آرایش سبک و دخترانه بدون ماسیدگی کرم‌پودر';
                break;

            case 'perfume':
                $carousel_title = 'حراج عطر و ادکلن';
                $carousel_banner = 'رایحه ماندگار';
                $video_title = 'بررسی رایحه‌ها';
                $video_sub = 'تست خط بو و ماندگاری ادکلن‌ها';
                $ranked_sub = 'محبوب‌ترین عطرهای مردانه و زنانه';
                $ranked_high = 'برترین';
                $ranked_suf = 'عطر و ادکلن';
                $bundle_title = 'پک هدیه ادکلن';
                $bundle_sub = 'ادکلن لطافه یارای صورتی + بادی اسپلش ویکتوریا سکرت';
                $tabs_title = 'کلکسیون عطر و ادکلن';
                $triple_title = 'دسته‌بندی رایحه‌ها';
                $square_title = 'ادکلن و دکانت';
                $multirow_title = 'پرفروش‌ترین عطرها';
                $bento_high = 'راهنمای';
                $bento_reg = 'خرید عطر';
                $bento_sub = 'تشخیص ادکلن اصل و راهکارهای طلایی ماندگاری بوی عطر';
                break;

            case 'haircare':
                $carousel_title = 'حراج محصولات مو';
                $carousel_banner = 'احیای مو';
                $video_title = 'آموزش مراقبت مو';
                $video_sub = 'تکنیک‌های روتین حمام و روغن‌تراپی';
                $ranked_sub = 'شامپو بدون سولفات و روغن آرگان';
                $ranked_high = 'برترین';
                $ranked_suf = 'شامپو و ماسک مو';
                $bundle_title = 'پک احیای مو';
                $bundle_sub = 'شامپو آرگان او جی ایکس + ماسک کراتین + روغن آرگان پنتن';
                $tabs_title = 'مراقبت تخصصی مو';
                $triple_title = 'دسته‌بندی مراقبت مو';
                $square_title = 'شامپو و ماسک مو';
                $multirow_title = 'پرفروش‌ترین‌های مو';
                $bento_high = 'راهنمای';
                $bento_reg = 'سلامت مو';
                $bento_sub = 'اصول مراقبت از موهای کراتین‌شده و روش‌های مهار ریزش مو';
                break;

            case 'supplements':
                $carousel_title = 'حراج مکمل ورزشی';
                $carousel_banner = 'ورزش و سلامت';
                $video_title = 'بررسی مکمل‌ها';
                $video_sub = 'بررسی ترکیبات وی و تست خلوص';
                $ranked_sub = 'پروتئین وی، کراتین و مولتی‌ویتامین';
                $ranked_high = 'برترین';
                $ranked_suf = 'مکمل‌های ورزشی';
                $bundle_title = 'پک عضله‌سازی';
                $bundle_sub = 'پروتئین وی کاله پرو + کراتین کارن + شیکر بدنسازی';
                $tabs_title = 'مکمل‌های ورزشی و سلامت';
                $triple_title = 'دسته‌بندی مکمل‌ها';
                $square_title = 'پروتئین و ویتامین';
                $multirow_title = 'پرفروش‌ترین مکمل‌ها';
                $bento_high = 'دانشنامه';
                $bento_reg = 'تغذیه ورزشی';
                $bento_sub = 'زمان‌بندی اصولی مصرف پروتئین وی و کراتین برای عضله‌سازی';
                break;

            case 'women-loungewear':
                $carousel_title = 'حراج پوشاک راحتی';
                $carousel_banner = 'پوشاک راحتی';
                $video_title = 'استایل کژوال';
                $video_sub = 'ست‌های نخی و پوشاک خانگی';
                $ranked_sub = 'تیشرت لانگ، ست بلوز شلوار و لباس خواب';
                $ranked_high = 'برترین';
                $ranked_suf = 'پوشاک راحتی زنانه';
                $bundle_title = 'پک راحتی خانگی';
                $bundle_sub = 'تیشرت اورسایز + شلوار اسلش دورس + اسلیپر خرسی';
                $tabs_title = 'کالکشن راحتی زنانه';
                $triple_title = 'دسته‌های راحتی';
                $square_title = 'ست بلوز و شلوار';
                $multirow_title = 'پرفروش‌ترین‌های راحتی';
                $bento_high = 'راهنمای';
                $bento_reg = 'استایل راحتی';
                $bento_sub = 'اصول انتخاب پارچه‌های نخ پنبه ضدحساسیت برای استفاده خانگی';
                break;

            case 'streetwear':
                $carousel_title = 'حراج استایل خیابانی';
                $carousel_banner = 'استریت‌ویر';
                $video_title = 'ترند استریت';
                $video_sub = 'تیپ‌های لش و گنگ خیابانی';
                $ranked_sub = 'هودی لش، شلوار کارگو و تیشرت اسیدواش';
                $ranked_high = 'برترین';
                $ranked_suf = 'استایل خیابانی';
                $bundle_title = 'ست کامل استریت';
                $bundle_sub = 'هودی ترشر + شلوار کارگو تاکتیکال + کلاه باکت';
                $tabs_title = 'استایل خیابانی جوانان';
                $triple_title = 'دسته‌های استریت‌ویر';
                $square_title = 'هودی و شلوار کارگو';
                $multirow_title = 'پرفروش‌ترین‌های خیابانی';
                $bento_high = 'آموزش';
                $bento_reg = 'استایل گنگ';
                $bento_sub = 'قانون تعادل حجم و نسبت‌ها در ست کردن شلوارهای بگ و کارگو';
                break;

            case 'jewelry-accessories':
                $carousel_title = 'حراج اکسسوری و بدلیجات';
                $carousel_banner = 'زیورآلات لوکس';
                $video_title = 'درخشش زیورآلات';
                $video_sub = 'بررسی آبکاری و درخشش نگین‌ها';
                $ranked_sub = 'گردنبند ون‌کلیف، دستبند تنیسی و انگشتر کارتیه';
                $ranked_high = 'برترین';
                $ranked_suf = 'اکسسوری استیل';
                $bundle_title = 'ست ون‌کلیف صدف';
                $bundle_sub = 'گردنبند صدف + گوشواره میخی + دستبند طرح شکوفه';
                $tabs_title = 'اکسسوری و زیورآلات استیل';
                $triple_title = 'دسته‌های اکسسوری';
                $square_title = 'گردنبند و انگشتر';
                $multirow_title = 'پرفروش‌ترین زیورآلات';
                $bento_high = 'راهنمای';
                $bento_reg = 'انتخاب اکسسوری';
                $bento_sub = 'تکنیک‌های ست کردن چندردیفه گردنبند و نگهداری از بدلیجات استیل';
                break;

            case 'bags-shoes':
                $carousel_title = 'حراج کیف و کفش';
                $carousel_banner = 'کیف و کفش';
                $video_title = 'تست راحتی کفش';
                $video_sub = 'بررسی لژ و انعطاف کتانی‌ها';
                $ranked_sub = 'کتانی پیاده‌روی، کیف دوشی و کوله‌پشتی';
                $ranked_high = 'برترین';
                $ranked_suf = 'کیف و کفش برند';
                $bundle_title = 'ست پیاده‌روی روزمره';
                $bundle_sub = 'کتانی اسکیچرز آرچ فیت + کوله‌پشتی ضدآب + فوم تمیزکننده';
                $tabs_title = 'کیف و کفش اسپرت و روزمره';
                $triple_title = 'دسته‌های کیف و کفش';
                $square_title = 'کتانی و کیف دوشی';
                $multirow_title = 'پرفروش‌ترین کیف و کفش';
                $bento_high = 'دانستنی';
                $bento_reg = 'کفش استاندارد';
                $bento_sub = 'اهمیت کفی‌های طبی ارگونومیک در پیشگیری از زانودرد و کمردرد';
                break;

            case 'scarves-hats':
                $carousel_title = 'حراج شال و کلاه';
                $carousel_banner = 'شال و کلاه';
                $video_title = 'آموزش بستن شال';
                $video_sub = 'مدل‌های گره مینی‌اسکارف و شال';
                $ranked_sub = 'شال پلیسه، مینی‌اسکارف و کلاه باکت';
                $ranked_high = 'برترین';
                $ranked_suf = 'شال، روسری و کلاه';
                $bundle_title = 'ست ترند پاییزه';
                $bundle_sub = 'شال موهر گرم + کلاه بره فرانسوی + کلاه باکت دورو';
                $tabs_title = 'شال، روسری و کلاه ترند';
                $triple_title = 'دسته‌های شال و کلاه';
                $square_title = 'شال پلیسه و کلاه کپ';
                $multirow_title = 'پرفروش‌ترین شال و کلاه';
                $bento_high = 'ترفند';
                $bento_reg = 'انتخاب کلاه';
                $bento_sub = 'راهنمای انتخاب کلاه متناسب با فرم هندسی صورت و ایستایی شال';
                break;

            case 'socks':
                $carousel_title = 'حراج جوراب فانتزی';
                $carousel_banner = 'دنیای جوراب';
                $video_title = 'معرفی جوراب‌ها';
                $video_sub = 'تست کشسانی و لطافت نانو';
                $ranked_sub = 'جوراب لنگه‌به‌لنگه، کالج ژله‌ای و جوراب شلواری';
                $ranked_high = 'برترین';
                $ranked_suf = 'جوراب‌های فانتزی';
                $bundle_title = 'پک کادویی جوراب';
                $bundle_sub = 'جوراب تا به تا پیتزا + جوراب نقاشی ون‌گوگ + کالج ژله‌ای';
                $tabs_title = 'جوراب‌های فانتزی و طرح‌دار';
                $triple_title = 'دسته‌های جوراب';
                $square_title = 'جوراب تا به تا و کالج';
                $multirow_title = 'پرفروش‌ترین جوراب‌ها';
                $bento_high = 'بهداشت';
                $bento_reg = 'جوراب نانو';
                $bento_sub = 'چرا الیاف پنبه شانه شده نانو مانع بوی بد پا در کتانی می‌شوند';
                break;

            case 'home-decor':
                $carousel_title = 'حراج دکوراسیون مینیمال';
                $carousel_banner = 'دکوراسیون منزل';
                $video_title = 'چیدمان مینیمال';
                $video_sub = 'اصول چیدمان شمع و گلدان روی میز';
                $ranked_sub = 'شمع موم عسل، عود هندی و گلدان دونات';
                $ranked_high = 'برترین';
                $ranked_suf = 'دکوراسیون مینیمال';
                $bundle_title = 'پک آرامش نشیمن';
                $bundle_sub = 'شمع بابل موم عسل + گلدان دونات ایکیا + عود صندل دست‌ساز';
                $tabs_title = 'دکوراسیون مینیمال و شمع';
                $triple_title = 'دسته‌های دکوراسیون';
                $square_title = 'شمع و گلدان سرامیکی';
                $multirow_title = 'پرفروش‌ترین‌های دکوراتیو';
                $bento_high = 'چیدمان';
                $bento_reg = 'دکور مینیمال';
                $bento_sub = 'قانون طلایی ۳ تایی در چیدمان میز جلومبلی و پاکسازی انرژی با عود';
                break;

            case 'organizers':
                $carousel_title = 'حراج ارگانایزرها';
                $carousel_banner = 'نظم و ترتیب';
                $video_title = 'قبل و بعد چیدمان';
                $video_sub = 'ترفندهای مرتب‌سازی کمد و یخچال';
                $ranked_sub = 'باکس شفاف یخچال، استند چرخان و شلف زیر سینک';
                $ranked_high = 'برترین';
                $ranked_suf = 'ارگانایزر و نظم‌دهنده';
                $bundle_title = 'پک نظم آشپزخانه';
                $bundle_sub = 'باکس شفاف یخچال + شلف کشویی زیر سینک + جا قاشقی بامبو';
                $tabs_title = 'نظم‌دهنده‌های مدرن منزل';
                $triple_title = 'دسته‌های نظم‌دهنده';
                $square_title = 'ارگانایزر یخچال و کمد';
                $multirow_title = 'پرفروش‌ترین ارگانایزرها';
                $bento_high = 'آموزش';
                $bento_reg = 'نظم کمد و خانه';
                $bento_sub = 'روش ماری کاندو در تا کردن عمودی لباس‌ها با ارگانایزرهای زنبوری';
                break;

            case 'kitchen-appliances':
                $carousel_title = 'حراج لوازم برقی آشپزخانه';
                $carousel_banner = 'آشپزخانه مدرن';
                $video_title = 'آشپزی با ایرفرایر';
                $video_sub = 'طرز تهیه مرغ سوخاری و فوم شیر لاته';
                $ranked_sub = 'سرخ‌کن بدون روغن، اسپرسوساز و خردکن برقی';
                $ranked_high = 'برترین';
                $ranked_suf = 'لوازم برقی کوچک';
                $bundle_title = 'پک کافه خانگی';
                $bundle_sub = 'اسپرسوساز دلونگی ددیکا + آسیاب قهوه بوش + کتری برقی پیرکس';
                $tabs_title = 'لوازم برقی مدرن آشپزخانه';
                $triple_title = 'دسته‌های لوازم برقی';
                $square_title = 'سرخ‌کن و اسپرسوساز';
                $multirow_title = 'پرفروش‌ترین لوازم برقی';
                $bento_high = 'راهنمای';
                $bento_reg = 'انتخاب ایرفرایر';
                $bento_sub = 'تفاوت سرخ‌کن بدون روغن با فر کانوکشن و تکنیک فوم شیر متراکم';
                break;

            case 'mugs-ceramics':
                $carousel_title = 'حراج ماگ و تراول‌ماگ';
                $carousel_banner = 'دنیای ماگ';
                $video_title = 'تست نگهداری دما';
                $video_sub = 'تست نگهداری یخ ۴۸ ساعته تراول ماگ';
                $ranked_sub = 'تراول ماگ استنلی، ماگ دوناتی و فرنچ پرس';
                $ranked_high = 'برترین';
                $ranked_suf = 'ماگ و ظروف سرامیکی';
                $bundle_title = 'پک قهوه صبحگاهی';
                $bundle_sub = 'تراول ماگ استنلی ۱۱۰۰ میل + ماگ دسته دوناتی + فرنچ پرس استیل';
                $tabs_title = 'ماگ، تراول‌ماگ و ظروف سرامیکی';
                $triple_title = 'دسته‌های ماگ و سرامیک';
                $square_title = 'تراول ماگ و ماگ دست‌ساز';
                $multirow_title = 'پرفروش‌ترین ماگ‌ها';
                $bento_high = 'دانستنی';
                $bento_reg = 'تراول ماگ اورجینال';
                $bento_sub = 'تفاوت استیل ۳۰۴ و ۳۱۶ در حفظ طعم واقعی قهوه و تکنیک دم‌آوری فرانسه';
                break;

            case 'lighting-led':
                $carousel_title = 'حراج نورپردازی و ریسه';
                $carousel_banner = 'روشنایی مدرن';
                $video_title = 'اتاق گیمینگ کهکشانی';
                $video_sub = 'افکت‌های نوری پروژکتور فضانورد و نئون';
                $ranked_sub = 'پروژکتور فضانورد، ریسه هوشمند و چراغ مانیتور';
                $ranked_high = 'برترین';
                $ranked_suf = 'تجهیزات نورپردازی';
                $bundle_title = 'پک اتاق کهکشانی';
                $bundle_sub = 'پروژکتور فضانورد سحابی + ریسه هوشمند شیائومی + تابلو نئون فلکسی';
                $tabs_title = 'تجهیزات نورپردازی و ریسه LED';
                $triple_title = 'دسته‌های نورپردازی';
                $square_title = 'پروژکتور کهکشانی و ریسه';
                $multirow_title = 'پرفروش‌ترین تجهیزات نوری';
                $bento_high = 'ترفند';
                $bento_reg = 'نورپردازی اتاق';
                $bento_sub = 'اصول نورپردازی مانیتور برای کاهش خستگی چشم و ساخت ستاپ گیمینگ';
                break;

            case 'petshop':
                $carousel_title = 'تخفیف شگفت‌انگیز پت';
                $carousel_banner = 'غذای اورجینال';
                $video_title = 'بازی و سرگرمی پت';
                $video_sub = 'شادی و نشاط سگ و گربه';
                $ranked_sub = 'غذای خشک رویال، بستنی ونپی و خاک ونکت';
                $ranked_high = 'منتخب';
                $ranked_suf = 'محصولات پت‌شاپ';
                $bundle_title = 'پک رویایی کیتن';
                $bundle_sub = 'غذای کیتن رویال کنین + بستنی ونپی + اسکرچر کنفی';
                $tabs_title = 'غذای سگ و گربه';
                $triple_title = 'دسته‌های پت‌شاپ';
                $square_title = 'تشویقی و سرگرمی';
                $multirow_title = 'پرفروش‌ترین‌های پت';
                $bento_high = 'سلامت';
                $bento_reg = 'نگهداری گربه و سگ';
                $bento_sub = 'پیشگیری از هربال و آموزش گام به گام دستشویی به توله سگ';
                break;

            case 'stationery':
                $carousel_title = 'حراج لوازم‌التحریر';
                $carousel_banner = 'تحریر فانتزی';
                $video_title = 'چیدمان میز و ژورنال';
                $video_sub = 'ایده‌های بولت ژورنال و واشی';
                $ranked_sub = 'پلنر سناباد، ساراسا کلیپ و هایلایتر فابر';
                $ranked_high = 'محبوب‌ترین';
                $ranked_suf = 'لوازم تحریر';
                $bundle_title = 'ست برنامه‌ریزی جامع';
                $bundle_sub = 'پلنر بدون تاریخ + روان‌نویس ساراسا وینتیج + هایلایتر پاستلی';
                $tabs_title = 'پلنر و بولت ژورنال';
                $triple_title = 'دسته‌های تحریر';
                $square_title = 'روان‌نویس و هایلایتر';
                $multirow_title = 'پرفروش‌ترین‌های تحریر';
                $bento_high = 'آموزش';
                $bento_reg = 'برنامه‌ریزی و ژورنال';
                $bento_sub = 'تکنیک بولت ژورنالینگ و انتخاب گرماژ مناسب کاغذ';
                break;

            case 'books-boardgames':
                $carousel_title = 'تخفیف کتاب و بردگیم';
                $carousel_banner = 'فرهنگ و دورهمی';
                $video_title = 'گیم‌پلی بردگیم‌ها';
                $video_sub = 'هیجان دورهمی کاتان و هیتلر';
                $ranked_sub = 'کاتان، عادت‌های اتمی و کتابخانه نیمه‌شب';
                $ranked_high = 'پرمخاطب‌ترین';
                $ranked_suf = 'کتاب و بردگیم';
                $bundle_title = 'پک دورهمی آخر هفته';
                $bundle_sub = 'بردگیم کاتان + بازی کارتی کودتا + کتاب عادت‌های اتمی';
                $tabs_title = 'بردگیم و بازی رومیزی';
                $triple_title = 'دسته‌های بازی و کتاب';
                $square_title = 'بازی‌های استراتژیک';
                $multirow_title = 'پرفروش‌ترین‌های کتاب و بازی';
                $bento_high = 'بررسی';
                $bento_reg = 'شاهکارهای ادبیات';
                $bento_sub = 'قوانین کتاب عادت‌های اتمی و جذابیت بی‌پایان بردگیم کاتان';
                break;

            case 'camping':
                $carousel_title = 'حراج تجهیزات کمپینگ';
                $carousel_banner = 'کوهنوردی و سفر';
                $video_title = 'شب‌مانی در طبیعت';
                $video_sub = 'برپایی چادر کله‌گاوی در باد';
                $ranked_sub = 'چادر کله‌گاوی، فلاسک استنلی و کوله دیوتر';
                $ranked_high = 'تجهیزات برتر';
                $ranked_suf = 'کوهستان و کمپ';
                $bundle_title = 'پک بقا در طبیعت';
                $bundle_sub = 'چادر دوپوش کله‌گاوی + فلاسک ۱.۴ لیتری استنلی + سرشعله کوا';
                $tabs_title = 'چادر مسافرتی و سایه‌بان';
                $triple_title = 'دسته‌های کوهنوردی';
                $square_title = 'فلاسک و ظروف سفری';
                $multirow_title = 'پرفروش‌ترین‌های کمپینگ';
                $bento_high = 'راهنما';
                $bento_reg = 'بقا در کوهستان';
                $bento_sub = 'چک‌لیست تجهیزات ضروری ۴ فصل و اصول برپایی ایمن چادر';
                break;

            case 'home-fitness':
                $carousel_title = 'حراج تجهیزات فیتنس';
                $carousel_banner = 'ورزش در خانه';
                $video_title = 'ورزش فول‌بادی خانگی';
                $video_sub = 'تمرین با دمبل و کش مینی‌لوپ';
                $ranked_sub = 'مت TPE تن‌زیب، دمبل متغیر و کش ۵ رشته';
                $ranked_high = 'منتخب';
                $ranked_suf = 'تجهیزات ورزشی';
                $bundle_title = 'پک هوم جیم خانگی';
                $bundle_sub = 'مت یوگا TPE + دمبل شش‌ضلعی روکش‌دار + کش ۵ رشته بدنسازی';
                $tabs_title = 'مت و لوازم یوگا و پیلاتس';
                $triple_title = 'دسته‌های ورزشی';
                $square_title = 'دمبل و وزنه‌ها';
                $multirow_title = 'پرفروش‌ترین‌های فیتنس';
                $bento_high = 'برنامه';
                $bento_reg = 'تمرین در خانه';
                $bento_sub = 'برنامه فول‌بادی ۳۰ دقیقه‌ای و نحوه ریکاوری با فوم رولر';
                break;

            case 'car-accessories':
                $carousel_title = 'حراج لوازم خودرو';
                $carousel_banner = 'روانکار و یدکی';
                $video_title = 'دیتیلینگ و تیونینگ';
                $video_sub = 'کاربرد واکس نانو و هدلایت CSP';
                $ranked_sub = 'کاسترول مگناتک، لنت سرامیکی بوش و کفپوش ۵ بعدی';
                $ranked_high = 'پرفروش‌ترین';
                $ranked_suf = 'لوازم یدکی خودرو';
                $bundle_title = 'پک سرویس دوره‌ای';
                $bundle_sub = 'روغن کاسترول 10W-40 + لنت سرامیکی بوش + فیلتر روغن';
                $tabs_title = 'روغن موتور و روانکارها';
                $triple_title = 'دسته‌های خودرو';
                $square_title = 'هدلایت و روشنایی';
                $multirow_title = 'پرفروش‌ترین‌های خودرو';
                $bento_high = 'نگهداری';
                $bento_reg = 'سرویس خودرو';
                $bento_sub = 'تفاوت ویسکوزیته روغن موتور و اصول تنظیم خط کات هدلایت';
                break;

            case 'coffee-tea':
                $carousel_title = 'حراج قهوه و دمنوش';
                $carousel_banner = 'باریستا و دم‌آوری';
                $video_title = 'عصاره‌گیری کمکس و لاته';
                $video_sub = 'فوم شیر با فرنچ پرس';
                $ranked_sub = 'لوازا اورو، موکاپات بیالتی و چای ماسالا';
                $ranked_high = 'محبوب‌ترین';
                $ranked_suf = 'قهوه و دمنوش';
                $bundle_title = 'پک باریستا خانگی';
                $bundle_sub = 'دان قهوه لوازا اورو + موکاپات ۳ کاپ بیالتی + سیروپ کارامل';
                $tabs_title = 'دان و پودر قهوه تخصصی';
                $triple_title = 'دسته‌های قهوه و چای';
                $square_title = 'موکاپات و فرنچ پرس';
                $multirow_title = 'پرفروش‌ترین‌های قهوه';
                $bento_high = 'آموزش';
                $bento_reg = 'هنر باریستا';
                $bento_sub = 'نسبت طلایی دم‌آوری V60 و تفاوت دانه عربیکا و روبوستا';
                break;

            case 'organic-food':
                $carousel_title = 'حراج محصولات ارگانیک';
                $carousel_banner = 'سلامت و مزرعه';
                $video_title = 'تغذیه سالم ارگانیک';
                $video_sub = 'تهیه اوتمیل با دانه چیا و عسل';
                $ranked_sub = 'عسل سبلان، کره بادام‌زمینی و روغن زیتون طارم';
                $ranked_high = 'محصولات برتر';
                $ranked_suf = 'طبیعی و ارگانیک';
                $bundle_title = 'پک صبحانه پرانرژی';
                $bundle_sub = 'عسل خام سبلان + کره بادام‌زمینی ۱۰۰٪ خالص + دانه چیا ارگانیک';
                $tabs_title = 'عسل طبیعی و زنبورعسل';
                $triple_title = 'دسته‌های ارگانیک';
                $square_title = 'کره‌های گیاهی و مغزها';
                $multirow_title = 'پرفروش‌ترین‌های ارگانیک';
                $bento_high = 'دانستنی';
                $bento_reg = 'خواص مواد ارگانیک';
                $bento_sub = 'تشخیص عسل طبیعی از تقلبی و خواص روغن زیتون فرابکر';
                break;

            case 'mobile-accessories':
            default:
                $carousel_title = 'حراج شگفت‌انگیز اکسسوری';
                $carousel_banner = 'شگفت‌انگیز';
                $video_title = 'بررسی ویدیویی اکسسوری';
                $video_sub = 'بررسی و تست اکسسوری دیجیتال';
                $ranked_sub = 'بر اساس مخاطبان';
                $ranked_high = 'پربازدید';
                $ranked_suf = 'اکسسوری محبوب';
                $bundle_title = 'کالا پک';
                $bundle_sub = 'پکیج اکسسوری دیجیتال';
                $tabs_title = 'منتخب اکسسوری';
                $triple_title = 'دسته‌بندی‌های محبوب';
                $square_title = 'ویترین اکسسوری';
                $multirow_title = 'پرفروش‌ترین کالاها';
                $bento_high = 'برترین';
                $bento_reg = 'اخبار';
                $bento_sub = 'ضمانت قیمت و کیفیت';
                break;
        }

        // Reconstruct container children in desired order and customize
        $new_children = [];
        $used_ids = [];

        foreach ($desired_order as $target_id) {
            $w = null;
            if (isset($widgets_by_id[$target_id])) {
                $w = $widgets_by_id[$target_id];
            } elseif (isset($baseline_widgets_by_id[$target_id])) {
                $w = $baseline_widgets_by_id[$target_id];
            }
            if (!$w) {
                continue;
            }

            $w_type = isset($w['widgetType']) ? $w['widgetType'] : '';
            $used_ids[$target_id] = true;

            // Customize widget settings per demo
            if ($w_type === 'dakhl-product-carousel') {
                $w['settings']['header_title'] = $carousel_title;
                $w['settings']['banner_title'] = $carousel_banner;
            } elseif ($w_type === 'dakhl-video-slider') {
                $w['settings']['header_title'] = $video_title;
                $w['settings']['header_subtitle'] = $video_sub;
            } elseif ($w_type === 'dakhl-ranked-category-tabs') {
                $w['settings']['title_highlight'] = $ranked_high;
                $w['settings']['title_suffix'] = $ranked_suf;
                $w['settings']['subtitle_text'] = $ranked_sub;
                if (count($demo_cats) >= 4) {
                    $w['settings']['tabs'] = [
                        ['tab_title' => $demo_cats[0]['name'], 'category_id' => $demo_cats[0]['id'], '_id' => 'tab1'],
                        ['tab_title' => $demo_cats[1]['name'], 'category_id' => $demo_cats[1]['id'], '_id' => 'tab2'],
                        ['tab_title' => $demo_cats[2]['name'], 'category_id' => $demo_cats[2]['id'], '_id' => 'tab3'],
                        ['tab_title' => $demo_cats[3]['name'], 'category_id' => $demo_cats[3]['id'], '_id' => 'tab4'],
                    ];
                }
            } elseif ($w_type === 'dakhl-category-tabs-products') {
                $w['settings']['header_title'] = $tabs_title;
                if (count($demo_cats) >= 4) {
                    $w['settings']['tabs'] = [
                        ['title' => $demo_cats[0]['name'], 'category_id' => $demo_cats[0]['id'], 'orderby' => 'popularity', '_id' => 'ctab1'],
                        ['title' => $demo_cats[1]['name'], 'category_id' => $demo_cats[1]['id'], 'orderby' => 'popularity', '_id' => 'ctab2'],
                        ['title' => $demo_cats[2]['name'], 'category_id' => $demo_cats[2]['id'], 'orderby' => 'on_sale', '_id' => 'ctab3'],
                        ['title' => $demo_cats[3]['name'], 'category_id' => $demo_cats[3]['id'], 'orderby' => 'popularity', '_id' => 'ctab4'],
                    ];
                }
            } elseif ($w_type === 'dakhl-triple-category-box') {
                $w['settings']['header_title'] = $triple_title;
                if (count($demo_cats) >= 3) {
                    $w['settings']['boxes_list'] = [
                        ['custom_title' => $demo_cats[0]['name'], 'custom_subtitle' => 'محصولات پیشنهادی از دسته', 'category_id' => $demo_cats[0]['id'], '_id' => 'box1'],
                        ['custom_title' => $demo_cats[1]['name'], 'custom_subtitle' => 'محصولات پیشنهادی از دسته', 'category_id' => $demo_cats[1]['id'], '_id' => 'box2'],
                        ['custom_title' => $demo_cats[2]['name'], 'custom_subtitle' => 'محصولات پیشنهادی از دسته', 'category_id' => $demo_cats[2]['id'], '_id' => 'box3'],
                    ];
                }
            } elseif ($w_type === 'dakhl-product-bundle-hotspot') {
                $w['settings']['bundle_title'] = $bundle_title;
                $w['settings']['bundle_subtitle'] = $bundle_sub;
                if (count($prod_ids) >= 3 && isset($w['settings']['bundle_items']) && is_array($w['settings']['bundle_items'])) {
                    if (isset($w['settings']['bundle_items'][0])) $w['settings']['bundle_items'][0]['wc_product_id'] = $prod_ids[0];
                    if (isset($w['settings']['bundle_items'][1])) $w['settings']['bundle_items'][1]['wc_product_id'] = $prod_ids[1];
                    if (isset($w['settings']['bundle_items'][2])) $w['settings']['bundle_items'][2]['wc_product_id'] = $prod_ids[2];
                }
            } elseif ($w_type === 'dakhl-square-showcase') {
                $w['settings']['header_title'] = $square_title;
            } elseif ($w_type === 'dakhl-multi-row-products') {
                $w['settings']['title'] = $multirow_title;
            } elseif ($w_type === 'dakhl-articles-bento') {
                $w['settings']['title_highlight'] = $bento_high;
                $w['settings']['title_regular'] = $bento_reg;
                $w['settings']['subtitle'] = $bento_sub;
            }

            if ($w_type === 'dakhl-image-slider') {
                $w['settings']['slide_width'] = ['unit' => '%', 'size' => 87, 'sizes' => []];
            }

            // Clean up any negative vertical margins that cause widgets to collide/overlap on mobile
            if (isset($w['settings']['_margin_mobile']) && is_array($w['settings']['_margin_mobile'])) {
                if (isset($w['settings']['_margin_mobile']['top']) && intval($w['settings']['_margin_mobile']['top']) < 0) {
                    $w['settings']['_margin_mobile']['top'] = '0';
                }
                if (isset($w['settings']['_margin_mobile']['bottom']) && intval($w['settings']['_margin_mobile']['bottom']) < 0) {
                    $w['settings']['_margin_mobile']['bottom'] = '0';
                }
            }
            if (isset($w['settings']['_margin']) && is_array($w['settings']['_margin'])) {
                if (isset($w['settings']['_margin']['top']) && intval($w['settings']['_margin']['top']) < 0) {
                    $w['settings']['_margin']['top'] = '0';
                }
                if (isset($w['settings']['_margin']['bottom']) && intval($w['settings']['_margin']['bottom']) < 0) {
                    $w['settings']['_margin']['bottom'] = '0';
                }
            }

            $new_children[] = $w;
        }

        // Append any remaining unused widgets from original container so nothing is lost,
        // but do NOT append deliberately omitted baseline widgets after the footer brands marquee.
        foreach ($elements[$container_idx]['elements'] as $old_w) {
            $old_id = isset($old_w['id']) ? $old_w['id'] : '';
            if ($old_id && empty($used_ids[$old_id])) {
                if (isset($baseline_widgets_by_id[$old_id])) {
                    continue; // intentionally omitted baseline widget
                }
                if (isset($old_w['settings']['_margin_mobile']) && is_array($old_w['settings']['_margin_mobile'])) {
                    if (isset($old_w['settings']['_margin_mobile']['top']) && intval($old_w['settings']['_margin_mobile']['top']) < 0) {
                        $old_w['settings']['_margin_mobile']['top'] = '0';
                    }
                    if (isset($old_w['settings']['_margin_mobile']['bottom']) && intval($old_w['settings']['_margin_mobile']['bottom']) < 0) {
                        $old_w['settings']['_margin_mobile']['bottom'] = '0';
                    }
                }
                $new_children[] = $old_w;
            }
        }

        // Clean container 1 settings (eliminate 308px mobile lock)
        if (isset($elements[$container_idx]['settings']) && is_array($elements[$container_idx]['settings'])) {
            unset($elements[$container_idx]['settings']['width_mobile']);
            unset($elements[$container_idx]['settings']['_element_width_mobile']);
            $elements[$container_idx]['settings']['_title'] = 'کانتینر اصلی';
        }

        // Clean stories container margins
        if (!empty($elements[0]['elements'][0]['settings']['_margin_mobile'])) {
            $elements[0]['elements'][0]['settings']['_margin_mobile']['top'] = '0';
            $elements[0]['elements'][0]['settings']['_margin_mobile']['bottom'] = '0';
        }

        $elements[$container_idx]['elements'] = $new_children;

        // Save updated layout with unescaped unicode UTF-8
        $new_json = json_encode($elements, JSON_UNESCAPED_UNICODE);
        update_post_meta($front_page_id, '_elementor_data', wp_slash($new_json));
        update_post_meta($front_page_id, '_elementor_edit_mode', 'builder');
        update_post_meta($front_page_id, '_elementor_template_type', 'wp-page');
        update_post_meta($front_page_id, '_wp_page_template', 'default');
        delete_post_meta($front_page_id, '_elementor_css');
        delete_post_meta($front_page_id, '_elementor_element_cache');

        // Synchronize Elementor colors with active demo
        if (class_exists('\Dakhl\Admin\DemoImporter')) {
            \Dakhl\Admin\DemoImporter::sync_elementor_colors_to_demo($demo_slug, $front_page_id);
        }

        // Clear Elementor and page caches
        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
            $css_file = new \Elementor\Core\Files\CSS\Post($front_page_id);
            $css_file->update();
        }

        if (class_exists('\Dakhl\Core\PageCache')) {
            \Dakhl\Core\PageCache::purge_all();
        }

        wp_cache_flush();
        return true;
    }

    /**
     * 3. Seed 3-Level Navigation Menu
     */
    public static function seed_menu($demo_slug = 'mobile-accessories') {
        // Automatically sync tailored demo theme options (colors, buttons, widgets)
        self::apply_demo_options($demo_slug);

        $profile = self::get_profile_class($demo_slug);
        $menu_name = ($profile && method_exists($profile, 'get_title')) 
            ? ('منوی ' . $profile::get_title()) 
            : (($demo_slug === 'mobile-accessories') ? 'منوی دموی لوازم جانبی موبایل' : 'منوی دموی دیجیتال');
        $menu_obj = wp_get_nav_menu_object($menu_name);

        if ($menu_obj) {
            wp_delete_nav_menu($menu_obj->term_id);
        }

        $menu_id = wp_create_nav_menu($menu_name);
        if (is_wp_error($menu_id)) {
            return false;
        }

        // 1. Root Category Button (Mega Menu Header Item)
        $cat_btn_item_id = wp_update_nav_menu_item($menu_id, 0, [
            'menu-item-title'     => 'دسته‌بندی کالاها',
            'menu-item-url'       => '#',
            'menu-item-type'      => 'custom',
            'menu-item-status'    => 'publish',
            'menu-item-parent-id' => 0,
        ]);

        if ($cat_btn_item_id && !is_wp_error($cat_btn_item_id)) {
            update_post_meta($cat_btn_item_id, '_dakhl_menu_is_category_btn', '1');
            update_post_meta($cat_btn_item_id, '_dakhl_menu_style', 'mega');
            update_post_meta($cat_btn_item_id, '_dakhl_menu_icon', 'grid');
        }

        // 2. Tree Categories Attached Under Category Button
        $structure = self::get_category_structure_data($demo_slug);

        foreach ($structure as $parent_name => $subcats) {
            $p_term = get_term_by('name', $parent_name, 'product_cat');
            if (!$p_term) continue;

            $parent_item_id = wp_update_nav_menu_item($menu_id, 0, [
                'menu-item-title'     => $p_term->name,
                'menu-item-object'    => 'product_cat',
                'menu-item-object-id' => $p_term->term_id,
                'menu-item-type'      => 'taxonomy',
                'menu-item-status'    => 'publish',
                'menu-item-parent-id' => $cat_btn_item_id,
            ]);

            // Set contextual icon for main mega menu categories
            $icon = 'tag';
            if (strpos($parent_name, 'قاب') !== false || strpos($parent_name, 'کاور') !== false) {
                $icon = 'box';
            } elseif (strpos($parent_name, 'گلس') !== false || strpos($parent_name, 'محافظ') !== false) {
                $icon = 'star';
            } elseif (strpos($parent_name, 'شارژر') !== false || strpos($parent_name, 'کابل') !== false) {
                $icon = 'zap';
            } elseif (strpos($parent_name, 'پاوربانک') !== false) {
                $icon = 'truck';
            } elseif (strpos($parent_name, 'هولدر') !== false || strpos($parent_name, 'نگهدارنده') !== false) {
                $icon = 'phone';
            } elseif (strpos($parent_name, 'موبایل') !== false) {
                $icon = 'phone';
            } elseif (strpos($parent_name, 'کامپیوتر') !== false || strpos($parent_name, 'لپ‌تاپ') !== false) {
                $icon = 'box';
            } elseif (strpos($parent_name, 'صوتی') !== false || strpos($parent_name, 'هندزفری') !== false) {
                $icon = 'sparkles';
            } elseif (strpos($parent_name, 'ساعت') !== false) {
                $icon = 'star';
            } elseif (strpos($parent_name, 'بازی') !== false || strpos($parent_name, 'کنسول') !== false) {
                $icon = 'zap';
            }
            if ($parent_item_id && !is_wp_error($parent_item_id)) {
                update_post_meta($parent_item_id, '_dakhl_menu_icon', $icon);
            }

            if (is_array($subcats)) {
                foreach ($subcats as $sub_name => $leafs) {
                    $s_term = get_term_by('name', $sub_name, 'product_cat');
                    if (!$s_term) continue;

                    $sub_item_id = wp_update_nav_menu_item($menu_id, 0, [
                        'menu-item-title'     => $s_term->name,
                        'menu-item-object'    => 'product_cat',
                        'menu-item-object-id' => $s_term->term_id,
                        'menu-item-type'      => 'taxonomy',
                        'menu-item-status'    => 'publish',
                        'menu-item-parent-id' => $parent_item_id,
                    ]);

                    if (is_array($leafs)) {
                        foreach ($leafs as $leaf_name) {
                            $l_term = get_term_by('name', $leaf_name, 'product_cat');
                            if (!$l_term) continue;

                            wp_update_nav_menu_item($menu_id, 0, [
                                'menu-item-title'     => $l_term->name,
                                'menu-item-object'    => 'product_cat',
                                'menu-item-object-id' => $l_term->term_id,
                                'menu-item-type'      => 'taxonomy',
                                'menu-item-status'    => 'publish',
                                'menu-item-parent-id' => $sub_item_id,
                            ]);
                        }
                    }
                }
            }
        }

        // 3. Ensure Theme Shortcode Pages Exist & Fetch Real Permalinks
        $contact_pid  = self::ensure_page('contact', 'تماس با ما', '[rokhsar_contact]');
        $about_pid    = self::ensure_page('about', 'درباره ما', '[rokhsar_about]');
        $rules_pid    = self::ensure_page('rules', 'قوانین ما', '[rokhsar_returns]', 'page-returns.php');
        $articles_pid = self::ensure_page('articles', 'مقالات', '[rokhsar_articles]');
        $track_pid    = self::ensure_page('order-tracking', 'رهگیری مرسوله پستی', '[dakhl_post_tracking]');

        $contact_url  = $contact_pid ? get_permalink($contact_pid) : home_url('/contact/');
        $about_url    = $about_pid ? get_permalink($about_pid) : home_url('/about/');
        $rules_url    = $rules_pid ? get_permalink($rules_pid) : home_url('/rules/');
        $articles_url = $articles_pid ? get_permalink($articles_pid) : home_url('/articles/');
        $track_url    = $track_pid ? get_permalink($track_pid) : home_url('/order-tracking/');

        // Top-Level Header Menu Items (RTL: right to left after Category Mega Menu)
        $nav_links = [
            [
                'title'     => 'تماس با ما',
                'url'       => $contact_url,
                'object'    => 'page',
                'object_id' => $contact_pid,
                'icon'      => 'phone',
            ],
            [
                'title'     => 'درباره ما',
                'url'       => $about_url,
                'object'    => 'page',
                'object_id' => $about_pid,
                'icon'      => 'info',
            ],
            [
                'title'     => 'قوانین ما',
                'url'       => $rules_url,
                'object'    => 'page',
                'object_id' => $rules_pid,
                'icon'      => 'heart',
            ],
            [
                'title'     => 'مقالات',
                'url'       => $articles_url,
                'object'    => 'page',
                'object_id' => $articles_pid,
                'icon'      => 'layout',
            ],
        ];

        foreach ($nav_links as $link) {
            $item_data = [
                'menu-item-title'     => $link['title'],
                'menu-item-status'    => 'publish',
                'menu-item-parent-id' => 0,
            ];
            if (!empty($link['object_id'])) {
                $item_data['menu-item-type']      = 'post_type';
                $item_data['menu-item-object']    = 'page';
                $item_data['menu-item-object-id'] = $link['object_id'];
                $item_data['menu-item-url']       = $link['url'];
            } else {
                $item_data['menu-item-type'] = 'custom';
                $item_data['menu-item-url']  = $link['url'];
            }
            $nav_item_id = wp_update_nav_menu_item($menu_id, 0, $item_data);
            if (!empty($link['icon']) && $nav_item_id && !is_wp_error($nav_item_id)) {
                update_post_meta($nav_item_id, '_dakhl_menu_icon', $link['icon']);
            }
        }

        // 4. Dedicated Post Tracking Capsule Button (Labeled "پست" with Iran Post Logo)
        $track_item_id = wp_update_nav_menu_item($menu_id, 0, [
            'menu-item-title'     => 'پست',
            'menu-item-url'       => $track_url,
            'menu-item-type'      => !empty($track_pid) ? 'post_type' : 'custom',
            'menu-item-object'    => !empty($track_pid) ? 'page' : '',
            'menu-item-object-id' => !empty($track_pid) ? $track_pid : 0,
            'menu-item-status'    => 'publish',
            'menu-item-parent-id' => 0,
        ]);
        if ($track_item_id && !is_wp_error($track_item_id)) {
            update_post_meta($track_item_id, '_dakhl_menu_is_tracking_btn', '1');
            update_post_meta($track_item_id, '_dakhl_menu_icon', 'truck');
            update_post_meta($track_item_id, '_dakhl_menu_tracking_badge', 'مرسولات پستی رو مستقیم پیگیری کن');
        }

        // Assign to primary_menu & categories_menu
        $locations = get_theme_mod('nav_menu_locations', []);
        $locations['primary_menu'] = $menu_id;
        $locations['categories_menu'] = $menu_id;
        set_theme_mod('nav_menu_locations', $locations);

        return true;
    }

    /**
     * 3.5. Seed Shop Sidebar Widgets & Clear Footer Columns
     */
    public static function seed_shop_widgets($demo_slug = 'mobile-accessories') {
        // 1. Configure InStock Toggle Widget (dakhl_instock_widget)
        $instock_opts = [
            1 => [
                'title' => 'فیلتر کالاهای موجود (رخسار)',
            ],
            '_multiwidget' => 1,
        ];
        update_option('widget_dakhl_instock_widget', $instock_opts);

        // 2. Configure Price Filter Slider (woocommerce_price_filter)
        $price_opts = [
            1 => [
                'title' => 'فیلتر محصولات براساس قیمت',
            ],
            '_multiwidget' => 1,
        ];
        update_option('widget_woocommerce_price_filter', $price_opts);

        // 3. Configure Layered Nav Attributes (Brand, Color, Warranty)
        $layered_opts = [
            1 => [
                'title'        => 'فیلتر بر اساس برند',
                'attribute'    => 'brand',
                'display_type' => 'list',
                'query_type'   => 'or',
            ],
            2 => [
                'title'        => 'فیلتر بر اساس رنگ',
                'attribute'    => 'color',
                'display_type' => 'list',
                'query_type'   => 'or',
            ],
            3 => [
                'title'        => 'فیلتر بر اساس گارانتی',
                'attribute'    => 'warranty',
                'display_type' => 'list',
                'query_type'   => 'or',
            ],
            '_multiwidget' => 1,
        ];
        update_option('widget_woocommerce_layered_nav', $layered_opts);

        // 4. Assign to shop-sidebar and ensure footer columns are completely empty
        $sidebars_widgets = get_option('sidebars_widgets', []);
        $sidebars_widgets['shop-sidebar'] = [
            'dakhl_instock_widget-1',
            'woocommerce_price_filter-1',
            'woocommerce_layered_nav-1',
            'woocommerce_layered_nav-2',
            'woocommerce_layered_nav-3',
        ];

        // Explicitly clear all 3 footer columns
        $sidebars_widgets['footer-column-1'] = [];
        $sidebars_widgets['footer-column-2'] = [];
        $sidebars_widgets['footer-column-3'] = [];

        update_option('sidebars_widgets', $sidebars_widgets);

        return true;
    }

    /**
     * Generate 3-tier pricing rules (Base price + Tier 1 + Tier 2)
     *
     * @param float $price Product base or sale price
     * @param int   $index Product index for deterministic natural variation
     * @return array Array of tiered pricing rules
     */
    public static function get_default_tiered_pricing_rules($price, $index = 1) {
        $price = (float)$price;

        if ($price >= 5000000) {
            // High-value items (Phones, Laptops, High-end Smartwatches/Appliances)
            $tier1_qty  = 2;
            $tier1_disc = ($index % 2 === 0) ? 4 : 5;
            $tier2_qty  = 4;
            $tier2_disc = ($index % 2 === 0) ? 8 : 10;
        } elseif ($price >= 500000) {
            // Medium-value items (Apparel, Shoes, Bags, Kitchen, Decor, Audio)
            $tier1_qty  = 3;
            $tier1_disc = ($index % 2 === 0) ? 6 : 8;
            $tier2_qty  = 6;
            $tier2_disc = ($index % 2 === 0) ? 12 : 15;
        } else {
            // Low-cost / Consumable items (Socks, Stationery, Coffee, Pet treats, Accessories)
            $tier1_qty  = 3;
            $tier1_disc = ($index % 2 === 0) ? 8 : 10;
            $tier2_qty  = 6;
            $tier2_disc = ($index % 2 === 0) ? 16 : 20;
        }

        return [
            [
                'min_qty'       => $tier1_qty,
                'discount_type' => 'percent',
                'discount_val'  => $tier1_disc,
            ],
            [
                'min_qty'       => $tier2_qty,
                'discount_type' => 'percent',
                'discount_val'  => $tier2_disc,
            ],
        ];
    }

    /**
     * Synchronize 3-tier pricing across all existing products in the store
     *
     * @return int Number of products updated
     */
    public static function sync_all_products_tiered_pricing() {
        $prods = get_posts([
            'post_type'      => ['product', 'product_variation'],
            'posts_per_page' => -1,
            'post_status'    => ['publish', 'private'],
            'fields'         => 'ids',
        ]);

        $updated = 0;
        foreach ($prods as $idx => $pid) {
            $call_for_price = get_post_meta($pid, '_dakhl_call_for_price', true);
            if ($call_for_price === 'yes') {
                continue;
            }

            $price = (float)get_post_meta($pid, '_price', true);
            if ($price <= 0) {
                $price = (float)get_post_meta($pid, '_regular_price', true);
            }
            if ($price <= 0) {
                continue;
            }

            $rules = self::get_default_tiered_pricing_rules($price, $idx + 1);
            update_post_meta($pid, '_dakhl_enable_tiered_pricing', 'yes');
            update_post_meta($pid, '_dakhl_tiered_pricing_rules', $rules);
            if (function_exists('wc_delete_product_transients')) {
                wc_delete_product_transients($pid);
            }
            $updated++;
        }

        return $updated;
    }

    /**
     * 4. Seed Products (Batched)
     */
    public static function seed_products($start_index = 1, $end_index = 15, $prefix = 'demo-digital', $explicit_ids = [], $demo_slug = 'mobile-accessories') {
        self::ensure_attribute('برند', 'brand');
        self::ensure_attribute('رنگ', 'color', 'color');
        self::ensure_attribute('گارانتی', 'warranty');

        $all_products = self::get_products_data($demo_slug);
        $media_ids = self::get_media_image_ids($prefix, $explicit_ids);
        $media_count = count($media_ids);

        for ($i = $start_index; $i <= $end_index; $i++) {
            if (!isset($all_products[$i])) continue;
            $item = $all_products[$i];

            // Assign Images (1 featured + 3 gallery)
            $featured_img_id = 0;
            $gallery_ids = [];
            if ($media_count > 0) {
                $featured_img_id = $media_ids[$i % $media_count];
                $gallery_ids = [
                    $media_ids[($i + 1) % $media_count],
                    $media_ids[($i + 2) % $media_count],
                    $media_ids[($i + 3) % $media_count],
                ];
            }

            // Find category ID
            $cat_ids = [];
            if (!empty($item['category'])) {
                $c_term = get_term_by('name', $item['category'], 'product_cat');
                if ($c_term) {
                    $cat_ids[] = $c_term->term_id;
                }
            }

            $is_variable = !empty($item['is_variable']);

            if ($is_variable && class_exists('WC_Product_Variable')) {
                $prod = new \WC_Product_Variable();
            } else {
                $prod = new \WC_Product_Simple();
            }

            $prod->set_name($item['title']);
            $prod->set_status('publish');
            $prod->set_catalog_visibility('visible');

            // Safe, demo-prefixed SKU generation with collision avoidance
            $sku_prefix = 'DK-';
            if (!empty($demo_slug)) {
                $parts = explode('-', $demo_slug);
                $initials = '';
                foreach ($parts as $p) {
                    $initials .= substr($p, 0, 1);
                }
                $sku_prefix .= strtoupper($initials) . '-';
            }
            $target_sku = $sku_prefix . sprintf('%04d', $i);

            // If a product with target SKU already exists
            $existing_sku_pid = function_exists('wc_get_product_id_by_sku') ? wc_get_product_id_by_sku($target_sku) : 0;
            if ($existing_sku_pid) {
                if (get_post_meta($existing_sku_pid, '_dakhl_demo_seed_item', true) === '1') {
                    wp_delete_post($existing_sku_pid, true);
                } else {
                    $target_sku .= '-' . wp_rand(100, 999);
                }
            }

            // Also check legacy shared SKU DK-0001
            $legacy_sku = 'DK-' . sprintf('%04d', $i);
            $legacy_pid = function_exists('wc_get_product_id_by_sku') ? wc_get_product_id_by_sku($legacy_sku) : 0;
            if ($legacy_pid && get_post_meta($legacy_pid, '_dakhl_demo_seed_item', true) === '1') {
                wp_delete_post($legacy_pid, true);
            }

            try {
                $prod->set_sku($target_sku);
            } catch (\Exception $e) {
                try {
                    $prod->set_sku($target_sku . '-' . wp_rand(1000, 9999));
                } catch (\Throwable $t2) {
                    // Gracefully continue without breaking import
                }
            } catch (\Throwable $t) {
                // Gracefully continue without breaking import
            }
            $prod->set_short_description('');
            $prod->set_description(self::get_detailed_product_description($item));

            if (!empty($cat_ids)) {
                $prod->set_category_ids($cat_ids);
            }

            if ($featured_img_id) {
                $prod->set_image_id($featured_img_id);
            }

            if (!empty($gallery_ids)) {
                $prod->set_gallery_image_ids($gallery_ids);
            }

            // Stock & Price Handling
            $status_type = $item['status_type'] ?? 'normal'; // outofstock, call_for_price, sale, normal

            if ($status_type === 'outofstock') {
                $prod->set_stock_status('outofstock');
                $prod->set_manage_stock(false);
                $prod->set_regular_price($item['regular_price']);
                $prod->set_price($item['regular_price']);
            } elseif ($status_type === 'call_for_price') {
                $prod->set_stock_status('instock');
                $prod->set_regular_price($item['regular_price']);
                $prod->set_price($item['regular_price']);
            } elseif ($status_type === 'sale') {
                $prod->set_stock_status('instock');
                $prod->set_regular_price($item['regular_price']);
                $prod->set_sale_price($item['sale_price']);
                $prod->set_price($item['sale_price']);
            } else {
                $prod->set_stock_status('instock');
                $prod->set_regular_price($item['regular_price']);
                $prod->set_price($item['regular_price']);
            }

            // Set Technical Attributes (Taxonomies pa_brand, pa_warranty, pa_color & Custom)
            $attributes = [];

            // 1. pa_brand attribute
            $brand_term = null;
            if (!empty($item['brand'])) {
                $brand_term = get_term_by('name', $item['brand'], 'pa_brand');
                if (!$brand_term) {
                    $brand_term = get_term_by('slug', $item['brand'], 'pa_brand');
                }
            }
            if ($brand_term && !is_wp_error($brand_term)) {
                $attr_brand = new \WC_Product_Attribute();
                $attr_brand_id = function_exists('wc_attribute_taxonomy_id_by_name') ? wc_attribute_taxonomy_id_by_name('brand') : 0;
                $attr_brand->set_id($attr_brand_id ?: 0);
                $attr_brand->set_name('pa_brand');
                $attr_brand->set_options([(int)$brand_term->term_id]);
                $attr_brand->set_position(0);
                $attr_brand->set_visible(true);
                $attr_brand->set_variation(false);
                $attributes[] = $attr_brand;
            }

            // 2. pa_warranty attribute
            $warranties = ['۱۸ ماهه شرکتی معتبر', '۲۴ ماهه گارانتی اصلی', 'ضمانت اصالت فیزیکی'];
            $selected_war_name = $warranties[($i - 1) % count($warranties)];
            $war_term = get_term_by('name', $selected_war_name, 'pa_warranty');
            if ($war_term && !is_wp_error($war_term)) {
                $attr_war = new \WC_Product_Attribute();
                $attr_war_id = function_exists('wc_attribute_taxonomy_id_by_name') ? wc_attribute_taxonomy_id_by_name('warranty') : 0;
                $attr_war->set_id($attr_war_id ?: 0);
                $attr_war->set_name('pa_warranty');
                $attr_war->set_options([(int)$war_term->term_id]);
                $attr_war->set_position(1);
                $attr_war->set_visible(true);
                $attr_war->set_variation(false);
                $attributes[] = $attr_war;
            }

            // 3. Authenticity (Custom Attribute)
            $attr_auth = new \WC_Product_Attribute();
            $attr_auth->set_id(0);
            $attr_auth->set_name('اصالت کالا');
            $attr_auth->set_options(['اورجینال و تضمین اصالت فیزیکی']);
            $attr_auth->set_position(2);
            $attr_auth->set_visible(true);
            $attr_auth->set_variation(false);
            $attributes[] = $attr_auth;

            // 4. Test Period (Custom Attribute)
            $attr_test = new \WC_Product_Attribute();
            $attr_test->set_id(0);
            $attr_test->set_name('مهلت تست');
            $attr_test->set_options(['۷ روز ضمانت بازگشت و تعویض بی‌قید و شرط']);
            $attr_test->set_position(3);
            $attr_test->set_visible(true);
            $attr_test->set_variation(false);
            $attributes[] = $attr_test;

            // 5. pa_color attribute
            $assigned_color_terms = [];
            $profile_colors = self::get_profile_color_names($demo_slug);
            if ($is_variable) {
                if (!empty($item['var_options'])) {
                    $var_color_names = $item['var_options'];
                } elseif (!empty($profile_colors)) {
                    $var_color_names = array_slice($profile_colors, 0, 3);
                } else {
                    $var_color_names = ['مشکی تیتانیوم', 'خاکستری تیتانیوم', 'بنفش تیتانیوم'];
                }
                $color_term_ids = [];
                foreach ($var_color_names as $cname) {
                    $cterm = get_term_by('name', $cname, 'pa_color');
                    if (!$cterm) {
                        $cterm = get_term_by('slug', $cname, 'pa_color');
                    }
                    if ($cterm && !is_wp_error($cterm)) {
                        $color_term_ids[] = (int)$cterm->term_id;
                        $assigned_color_terms[] = $cterm;
                    }
                }
                if (!empty($color_term_ids)) {
                    $attr_color = new \WC_Product_Attribute();
                    $attr_col_id = function_exists('wc_attribute_taxonomy_id_by_name') ? wc_attribute_taxonomy_id_by_name('color') : 0;
                    $attr_color->set_id($attr_col_id ?: 0);
                    $attr_color->set_name('pa_color');
                    $attr_color->set_options($color_term_ids);
                    $attr_color->set_position(4);
                    $attr_color->set_visible(true);
                    $attr_color->set_variation(true);
                    $attributes[] = $attr_color;
                }
            } else {
                if (!empty($profile_colors)) {
                    $simple_color_name = $profile_colors[($i - 1) % count($profile_colors)];
                } elseif ($demo_slug === 'mobile-accessories') {
                    $all_simple_colors = ['مشکی مات', 'سفید یخی', 'دودی', 'تیتانیوم طبیعی', 'سرمه‌ای متالیک', 'قهوه‌ای چرمی'];
                    $simple_color_name = $all_simple_colors[($i - 1) % count($all_simple_colors)];
                } else {
                    $all_simple_colors = ['مشکی کربن', 'نقره‌ای کلاسیک', 'سفید استارلایت', 'آبی'];
                    $simple_color_name = $all_simple_colors[($i - 1) % count($all_simple_colors)];
                }
                $cterm = get_term_by('name', $simple_color_name, 'pa_color');
                if (!$cterm) {
                    $cterm = get_term_by('slug', $simple_color_name, 'pa_color');
                }
                if ($cterm && !is_wp_error($cterm)) {
                    $attr_color = new \WC_Product_Attribute();
                    $attr_col_id = function_exists('wc_attribute_taxonomy_id_by_name') ? wc_attribute_taxonomy_id_by_name('color') : 0;
                    $attr_color->set_id($attr_col_id ?: 0);
                    $attr_color->set_name('pa_color');
                    $attr_color->set_options([(int)$cterm->term_id]);
                    $attr_color->set_position(4);
                    $attr_color->set_visible(true);
                    $attr_color->set_variation(false);
                    $attributes[] = $attr_color;
                    $assigned_color_terms[] = $cterm;
                }
            }

            $prod->set_attributes($attributes);
            $product_id = $prod->save();

            // Associate Taxonomy Terms for WooCommerce Widgets
            if ($brand_term && !is_wp_error($brand_term)) {
                wp_set_object_terms($product_id, [(int)$brand_term->term_id], 'pa_brand', false);
            }
            if ($war_term && !is_wp_error($war_term)) {
                wp_set_object_terms($product_id, [(int)$war_term->term_id], 'pa_warranty', false);
            }
            if (!empty($assigned_color_terms)) {
                $cids = array_map(function($t) { return (int)$t->term_id; }, $assigned_color_terms);
                wp_set_object_terms($product_id, $cids, 'pa_color', false);
            }

            // Call for Price Meta
            if ($status_type === 'call_for_price') {
                update_post_meta($product_id, '_dakhl_call_for_price', 'yes');
                update_post_meta($product_id, '_dakhl_call_button_text', 'تماس برای استعلام قیمت');
                update_post_meta($product_id, '_dakhl_call_price_text', 'تماس بگیرید');
            }

            // Calculate 3-Tier Pricing Rules (خرید تکی قیمت کنونی + مرحله بعد + مرحله بعد)
            $effective_price = !empty($item['sale_price']) ? (float)$item['sale_price'] : (float)$item['regular_price'];
            $tiered_rules = [];
            if ($status_type !== 'call_for_price' && $effective_price > 0) {
                $tiered_rules = self::get_default_tiered_pricing_rules($effective_price, $i);
                update_post_meta($product_id, '_dakhl_enable_tiered_pricing', 'yes');
                update_post_meta($product_id, '_dakhl_tiered_pricing_rules', $tiered_rules);
            }

            // Create Variations if Variable
            if ($is_variable && $product_id && !empty($assigned_color_terms)) {
                $step_price = ($item['regular_price'] > 5000000) ? 500000 : (int)max(20000, round($item['regular_price'] * 0.05, -3));
                foreach ($assigned_color_terms as $c_idx => $c_term) {
                    $variation = new \WC_Product_Variation();
                    $variation->set_parent_id($product_id);
                    $variation->set_attributes(['pa_color' => $c_term->slug]);
                    $variation->set_status('publish');
                    $variation->set_stock_status('instock');

                    $v_reg = $item['regular_price'] + ($c_idx * $step_price);
                    $variation->set_regular_price($v_reg);

                    if (!empty($item['sale_price'])) {
                        $v_sale = $item['sale_price'] + ($c_idx * $step_price);
                        $variation->set_sale_price($v_sale);
                        $variation->set_price($v_sale);
                    } else {
                        $variation->set_price($v_reg);
                    }
                    $var_id = $variation->save();
                    if ($var_id) {
                        update_post_meta($var_id, 'attribute_pa_color', $c_term->slug);
                        if (!empty($tiered_rules)) {
                            update_post_meta($var_id, '_dakhl_enable_tiered_pricing', 'yes');
                            update_post_meta($var_id, '_dakhl_tiered_pricing_rules', $tiered_rules);
                        }
                        if (!empty($gallery_ids)) {
                            $var_img = $gallery_ids[$c_idx % count($gallery_ids)];
                            set_post_thumbnail($var_id, $var_img);
                        }
                    }
                }
                \WC_Product_Variable::sync($product_id);
            }

            // Review Summary, Positive & Negative Points (Pros & Cons)
            $pc = self::get_product_pros_cons($item);
            update_post_meta($product_id, '_dakhl_enable_review_summary', 'yes');
            update_post_meta($product_id, '_dakhl_review_summary_text', $pc['summary']);
            update_post_meta($product_id, '_dakhl_positive_points', $pc['pros']);
            update_post_meta($product_id, '_dakhl_negative_points', $pc['cons']);

            // Wonder Deal Flag for Sale Products
            if ($status_type === 'sale') {
                update_post_meta($product_id, '_dakhl_is_wonder_deal', 'yes');
            }

            // Wishlist / Likes count for demo products
            $realistic_likes = [42, 68, 35, 29, 19, 54, 31, 23, 14, 47, 62, 38, 25, 18, 51, 33, 21, 16, 44, 59, 27, 36, 12, 49, 65, 30, 22, 17, 53, 39];
            $likes_count = $realistic_likes[($i - 1) % count($realistic_likes)];
            update_post_meta($product_id, '_dakhl_product_likes', $likes_count);

            // Mark sample products as liked by current user (so heart icon is filled and user favorites page shows them)
            $current_uid = get_current_user_id();
            if ($current_uid && in_array($i, [1, 4, 7, 11], true)) {
                $liked_users = get_post_meta($product_id, '_dakhl_product_liked_users', true);
                if (!is_array($liked_users)) {
                    $liked_users = [];
                }
                $user_ident = 'user_' . $current_uid;
                if (!in_array($user_ident, $liked_users, true)) {
                    $liked_users[] = $user_ident;
                    update_post_meta($product_id, '_dakhl_product_liked_users', $liked_users);
                }
                $user_favs = get_user_meta($current_uid, '_dakhl_user_favorites', true);
                if (!is_array($user_favs)) {
                    $user_favs = [];
                }
                if (!in_array($product_id, $user_favs)) {
                    $user_favs[] = (int)$product_id;
                    update_user_meta($current_uid, '_dakhl_user_favorites', array_values($user_favs));
                }
            }

            // Mark with internal seeder meta
            update_post_meta($product_id, '_dakhl_demo_seed_item', '1');

            if (function_exists('wc_delete_product_transients')) {
                wc_delete_product_transients($product_id);
            }
        }

        return true;
    }

    /**
     * Generate Comprehensive, Multi-Paragraph Product Description
     */
    public static function get_detailed_product_description($item) {
        $title = $item['title'];
        $brand = $item['brand'] ?? 'معتبر';
        $cat   = $item['category'] ?? 'کالای دیجیتال';

        $is_accessory = (
            strpos($cat, 'قاب') !== false ||
            strpos($cat, 'کاور') !== false ||
            strpos($cat, 'گلس') !== false ||
            strpos($cat, 'محافظ') !== false ||
            strpos($cat, 'شارژر') !== false ||
            strpos($cat, 'کابل') !== false ||
            strpos($cat, 'پاوربانک') !== false ||
            strpos($cat, 'هولدر') !== false ||
            strpos($cat, 'بند') !== false
        );

        if ($is_accessory) {
            $html = '';
            $html .= '<h2>نقد و بررسی تخصصی ' . esc_html($title) . '</h2>';
            $html .= '<p>' . esc_html($title) . ' یکی از پرفروش‌ترین و استانداردترین تجهیزات جانبی تولیدشده توسط برند معتبر ' . esc_html($brand) . ' است. این کالا با بهره‌گیری از مواد اولیه درجه یک، محافظت کامل و کاربری بی‌دردسری را برای تلفن همراه و گجت‌های هوشمند شما تضمین می‌کند. طراحی ارگونومیک، سازگاری کامل با ابعاد گوشی و دوام فیزیکی بالا از نقاط قوت برجسته این محصول به شمار می‌روند.</p>';

            $html .= '<h2>کیفیت ساخت، متریال و استاندارد محافظتی</h2>';
            $html .= '<p>در ساخت این محصول از مواد مقاوم در برابر سایش، حرارت و ضربات روزمره استفاده شده است. مهندسی دقیق ابعاد تضمین می‌کند که تمامی درگاه‌ها و دکمه‌ها بدون کوچک‌ترین اختلال در دسترس باشند و وزن سبک آن مانع از سنگین شدن دیوایس شما گردد.</p>';

            $html .= '<h2>ویژگی‌های برجسته و مشخصات کلیدی</h2>';
            $html .= '<ul>';
            $html .= '<li>تولیدشده توسط برند اصلی ' . esc_html($brand) . ' با بالاترین درجه استاندارد کنترل کیفیت</li>';
            $html .= '<li>بهره‌مندی از متریال مرغوب با مقاومت عالی در برابر سایش، تعریق و تغییر رنگ</li>';
            $html .= '<li>طراحی دقیق، استاندارد و متناسب با ابعاد گوشی بدون آسیب به بدنه دیوایس</li>';
            $html .= '<li>پایداری عالی در استفاده مداوم روزمره و محیط‌های مختلف</li>';
            $html .= '<li>تضمین سلامت فیزیکی و اصالت کالا همراه با مهلت تست اختصاصی دخل</li>';
            $html .= '</ul>';

            $html .= '<h2>محتویات داخل بسته‌بندی</h2>';
            $html .= '<ul>';
            $html .= '<li>یک عدد ' . esc_html($title) . ' با پلمپ اورجینال شرکتی</li>';
            $html .= '<li>اقلام کمکی یا برچسب راهنمای نصب و نگهداری استاندارد</li>';
            $html .= '<li>کارت ضمانت اصالت فیزیکی و سلامت کالا</li>';
            $html .= '</ul>';

            $html .= '<h2>ضمانت اصالت و خدمات پس از فروش دخل</h2>';
            $html .= '<p>تمامی اکسسوری‌ها و لوازم جانبی ارائه‌شده در فروشگاه دخل دارای ضمانت اصالت فیزیکی، مهلت تست ۷ روزه و بسته‌بندی ایمن ضدضربه پستی هستند تا خریدی با خیال آسوده و مطمئن داشته باشید.</p>';

            return $html;
        }

        $html = '';

        // 1. Introduction & Overview
        $html .= '<h2>نقد و بررسی تخصصی ' . esc_html($title) . '</h2>';
        $html .= '<p>' . esc_html($title) . ' یکی از جدیدترین و پیشرفته‌ترین محصولات ارائه‌شده توسط کمپانی بزرگ ' . esc_html($brand) . ' در دسته‌بندی ' . esc_html($cat) . ' است. این کالا با بهره‌گیری از آخرین فناوری‌های صنعت دیجیتال، تلفیقی بی‌نقص از قدرت پردازش بالا، مصرف بهینه انرژی و طراحی مهندسی مدرن را در اختیار کاربران قرار می‌دهد. چه برای کاربری حرفه‌ای و سنگین و چه برای استفاده‌های روزمره، این کالا تجربه‌ای کم‌نظیر و بدون نقص را تضمین می‌نماید.</p>';

        // 2. Hardware and Performance
        $html .= '<h2>عملکرد پردازشی، نمایشگر و توان مصرفی</h2>';
        $html .= '<p>در قلب این دستگاه از پردازنده بهینه‌سازی شده با معماری مدرن استفاده شده است که اجرای سریع سنگین‌ترین برنامه‌ها و پردازش‌های گرافیکی را بدون افت فریم ممکن می‌سازد. سیستم مدیریت حرارتی هوشمند باعث شده حتی در شرایط اوج مصرف و فشارهای پردازشی مداوم، حرارت دستگاه در بازه استاندارد باقی بماند. همچنین نرخ نوسازی و دقت تفکیک رنگ در صفحه نمایش، تماشای محتوای چندرسانه‌ای را فوق‌العاده لذت‌بخش و طبیعی جلوه می‌دهد.</p>';

        // 3. Key Specifications Bullet Points
        $html .= '<h2>ویژگی‌های برجسته و مشخصات کلیدی</h2>';
        $html .= '<ul>';
        $html .= '<li>بهره‌مندی از پردازنده قدرتمند با بازدهی بالا و راندمان مصرف انرژی استاندارد</li>';
        $html .= '<li>نمایشگر با وضوح تصویر بالا، زاویه دید عریض و محافظ استاندارد ضد خط و خش</li>';
        $html .= '<li>بدنه مقاوم و ارگونومیک ساخته‌شده از متریال مرغوب با کنترل کیفیت بین‌المللی</li>';
        $html .= '<li>باتری بادوام با پشتیبانی از فناوری شارژ سریع و سیستم مدیریت هوشمند مصرف انرژی</li>';
        $html .= '<li>سازگاری کامل با استانداردهای نوین اتصال و نرخ تبادل دیتای پرسرعت</li>';
        $html .= '</ul>';

        // 4. Build Quality and Ergonomics
        $html .= '<h2>طراحی بدنه، کیفیت ساخت و ارگونومی</h2>';
        $html .= '<p>کمپانی ' . esc_html($brand) . ' در طراحی این محصول توجه ویژه‌ای به راحتی در دست و ارگونومی داشته است. لبه‌های تراش‌خورده و وزن متناسب دستگاه مانع از خستگی دست در ساعات کاری طولانی می‌شود. حس لمس بدنه مرغوبیت و استحکام قطعات را به خوبی تداعی می‌کند و در برابر آسیب‌های فیزیکی روزمره مقاومت بالایی دارد.</p>';

        // 5. Box Contents
        $html .= '<h2>محتویات داخل بسته‌بندی</h2>';
        $html .= '<ul>';
        $html .= '<li>دستگاه ' . esc_html($title) . ' با پلمپ اصلی کارخانه</li>';
        $html .= '<li>کابل رابط اصلی با کیفیت ساخت بالا و روکش مقاوم</li>';
        $html .= '<li>دفترچه راهنمای جامع راه‌اندازی و نکات نگهداری محصول</li>';
        $html .= '<li>کارت طلایی گارانتی و ضمانت اصالت فیزیکی کالا</li>';
        $html .= '</ul>';

        // 6. Warranty and Guarantee
        $html .= '<h2>ضمانت اصالت و خدمات پس از فروش دخل</h2>';
        $html .= '<p>تمامی کالاهای ارائه‌شده در فروشگاه دخل دارای ضمانت اصالت فیزیکی، پلمپ شرکتی معتبر و پشتیبانی رسمی هستند. همچنین خریداران محترم از مهلت تست ۷ روزه و امکان عودت کالا در صورت وجود هرگونه مغایرت فنی بهره‌مند خواهند بود تا خریدی آسوده و مطمئن را تجربه نمایند.</p>';

        return $html;
    }

    /**
     * Generate Detailed Short Description (Empty for cleaner presentation)
     */
    public static function get_detailed_short_description($item = []) {
        return '';
    }

    /**
     * Clear short descriptions (post_excerpt) for all WooCommerce products
     *
     * @return int Number of products updated
     */
    public static function clear_all_products_short_description() {
        global $wpdb;
        $updated = $wpdb->query(
            "UPDATE {$wpdb->posts} SET post_excerpt = '' WHERE post_type IN ('product', 'product_variation')"
        );
        if (function_exists('wc_delete_product_transients')) {
            $prods = get_posts([
                'post_type'      => ['product', 'product_variation'],
                'posts_per_page' => -1,
                'fields'         => 'ids',
            ]);
            if (is_array($prods)) {
                foreach ($prods as $pid) {
                    wc_delete_product_transients($pid);
                }
            }
        }
        return (int)$updated;
    }

    /**
     * Helper to generate concise Pros & Cons and Review Summary for each product
     */
    public static function get_product_pros_cons($item) {
        $cat   = $item['category'] ?? '';
        $title = $item['title'] ?? '';

        if (strpos($cat, 'قاب') !== false || strpos($cat, 'کاور') !== false || strpos($title, 'قاب') !== false) {
            return [
                'summary' => 'این قاب با برش‌های میلی‌متری و لبه‌های تقویت‌شده، محافظتی ایده‌آل برای بدنه و لنز دوربین ایجاد می‌کند.',
                'pros'    => ['محافظت ضربه‌گیر لبه‌ها', 'پوشش مخملی ضد خش داخلی', 'دسترسی روان به دکمه‌ها'],
                'cons'    => ['افزایش اندک ضخامت گوشی'],
            ];
        }

        if (strpos($cat, 'گلس') !== false || strpos($cat, 'محافظ') !== false || strpos($title, 'گلس') !== false) {
            return [
                'summary' => 'این محافظ صفحه با سختی استاندارد و پوشش اولئوفوبیک، شفافیت تصویر را حفظ کرده و مانع از جذب لک و اثرانگشت می‌شود.',
                'pros'    => ['وضوح تصویر بالا بدون افت کیفیت', 'پوشش تمام‌صفحه و لبه‌های تراش‌خورده', 'نصب آسان و بدون حباب'],
                'cons'    => ['حساسیت در نصب دقیق'],
            ];
        }

        if (strpos($cat, 'شارژر') !== false || strpos($cat, 'کابل') !== false || strpos($title, 'شارژر') !== false || strpos($title, 'کابل') !== false) {
            return [
                'summary' => 'این شارژر با استانداردهای حفاظتی چندگانه، توان خروجی پایدار و شارژ فوق‌سریع را برای انواع گوشی‌ها فراهم می‌کند.',
                'pros'    => ['پشتیبانی از فناوری فست شارژ و PD', 'سیستم کنترل هوشمند دما و نوسان برق', 'طراحی فشرده و کیفیت ساخت بالا'],
                'cons'    => ['تعداد محدود پورت‌های خروجی در مدل‌های مینی'],
            ];
        }

        if (strpos($cat, 'پاوربانک') !== false || strpos($title, 'پاوربانک') !== false) {
            return [
                'summary' => 'این پاوربانک با راندمان بالا و مدارهای ایمنی هوشمند، همراهی مطمئن و پرقدرت برای استفاده روزمره است.',
                'pros'    => ['راندمان تبدیل انرژی بالا', 'پشتیبانی از شارژ سریع همزمان', 'بدنه مقاوم و ضد حرارت'],
                'cons'    => ['مدت زمان شارژ کامل با آداپتور عادی'],
            ];
        }

        if (strpos($cat, 'هولدر') !== false || strpos($cat, 'پایه') !== false || strpos($title, 'هولدر') !== false) {
            return [
                'summary' => 'این پایه نگهدارنده با متریال مستحکم و قابلیت گردش ۳۶۰ درجه، پایداری فوق‌العاده‌ای در تکان‌های جاده فراهم می‌آورد.',
                'pros'    => ['مگنت‌های پرقدرت نئودیمیوم', 'پایداری در تکان‌های شدید خودرو', 'چرخش ۳۶۰ درجه آزاد'],
                'cons'    => ['نیاز به ورقه فلزی برای گوشی‌های بدون مگ‌سیف'],
            ];
        }

        if (strpos($cat, 'بند') !== false || strpos($title, 'بند ساعت') !== false) {
            return [
                'summary' => 'این بند با قفل باکیفیت و متریال ضدحساسیت، ظاهری شیک و لوکس به ساعت هوشمند شما می‌بخشد.',
                'pros'    => ['متریال ضدحساسیت و نرم', 'قفل محکم و بادوام', 'تنوع رنگ جذاب'],
                'cons'    => ['نیاز به مراقبت در مدل‌های چرمی'],
            ];
        }

        if (strpos($cat, 'گوشی') !== false || strpos($title, 'موبایل') !== false) {
            return [
                'summary' => 'بر اساس تجربه کاربران، این گوشی با نمایشگر باکیفیت و عملکرد روان پردازنده جزو بهترین انتخاب‌های رده خود است.',
                'pros'    => ['نمایشگر ۱۲۰ هرتز', 'شارژدهی مناسب', 'دوربین باکیفیت'],
                'cons'    => ['نبود شارژر در جعبه', 'قیمت نسبتاً بالا'],
            ];
        }

        if (strpos($cat, 'لپ‌تاپ') !== false || strpos($cat, 'مک‌بوک') !== false) {
            return [
                'summary' => 'این لپ‌تاپ با طراحی مهندسی مدرن و پردازش پرسرعت، بازدهی بی‌نقصی در اجرای نرم‌افزارهای سنگین ارائه می‌دهد.',
                'pros'    => ['پردازنده قدرتمند', 'کیفیت ساخت عالی', 'کیبورد ارگونومیک'],
                'cons'    => ['صدای فن در پردازش سنگین', 'وزن نسبتاً بالا'],
            ];
        }

        if (strpos($cat, 'تبلت') !== false || strpos($cat, 'آیپد') !== false) {
            return [
                'summary' => 'این تبلت با وزن سبک و پشتیبانی عالی از قلم، گزینه‌ای بی‌رقیب برای طراحی، مطالعه و امور روزمره است.',
                'pros'    => ['وزن سبک و باریک', 'نمایشگر دقیق و شفاف', 'اسپیکر استریو'],
                'cons'    => ['قیمت قلم و کاور جداگانه'],
            ];
        }

        if (strpos($cat, 'هدفون') !== false || strpos($cat, 'هندزفری') !== false || strpos($cat, 'اسپیکر') !== false) {
            return [
                'summary' => 'کیفیت تفکیک صدا و بیس عمیق این محصول تجربه شنیداری بسیار لذت‌بخشی را برای کاربران فراهم می‌سازد.',
                'pros'    => ['تفکیک صدای شفاف', 'عایق صوتی قوی', 'شارژدهی طولانی'],
                'cons'    => ['لک‌پذیری بدنه کیس'],
            ];
        }

        if (strpos($cat, 'ساعت') !== false) {
            return [
                'summary' => 'سنسورهای پایش سلامت پیشرفته و هماهنگی سریع با گوشی از مهم‌ترین نقاط قوت این ساعت هوشمند است.',
                'pros'    => ['دقت حسگرها', 'نمایشگر پرنور', 'بند ضدحساسیت'],
                'cons'    => ['شارژدهی محدود'],
            ];
        }

        if (strpos($cat, 'کنسول') !== false || strpos($cat, 'گیم') !== false) {
            return [
                'summary' => 'قدرت گرافیکی بالا، لودینگ آنی بازی‌ها و بازخورد لمسی کنترلر این محصول استانداردی نو در گیمینگ است.',
                'pros'    => ['لود فوق‌سریع بازی‌ها', 'فناوری تریگر تطبیق‌پذیر', 'پشتیبانی از 4K'],
                'cons'    => ['ابعاد بزرگ بدنه'],
            ];
        }

        // Accessories & Default
        return [
            'summary' => 'این کالا با بالاترین کیفیت مواد اولیه ساخته شده و عملکردی پایدار و مطمئن را تضمین می‌کند.',
            'pros'    => ['کیفیت ساخت عالی', 'طراحی شیک', 'ارزش خرید بالا'],
            'cons'    => ['محدودیت تنوع رنگ'],
        ];
    }

    /**
     * 5. Seed Articles (Blog Posts)
     */
    public static function seed_articles($prefix = 'demo-digital', $explicit_ids = [], $demo_slug = 'mobile-accessories') {
        $profile = self::get_profile_class($demo_slug);
        if ($profile && method_exists($profile, 'get_articles')) {
            $articles = $profile::get_articles();
        } else {
            $articles = [
                [
                    'title'   => 'راهنمای جامع خرید بهترین گوشی‌های هوشمند بازار ایران',
                    'cat'     => 'راهنمای خرید',
                    'content' => '<h2>بهترین انتخاب متناسب با بودجه شما</h2><p>بازار گوشی‌های موبایل هوشمند تنوع فوق‌العاده‌ای پیدا کرده است. در این مقاله به بررسی مدل‌های اقتصادی، میان‌رده و پرچمدار برندهای سامسونگ، اپل و شیائومی می‌پردازیم تا هوشمندانه‌ترین خرید را تجربه کنید.</p><h3>نکات کلیدی قبل از خرید</h3><ul><li>ظرفیت باتری و سرعت شارژ مناسب</li><li>کیفیت نمایشگر امولد با نرخ نوسازی بالا</li><li>پشتیبانی نرم‌افزاری بلندمدت</li></ul>',
                ],
                [
                    'title'   => 'بررسی تخصصی مک‌بوک ایر M3 با آلترابوک‌های ویندوزی',
                    'cat'     => 'بررسی تخصصی',
                    'content' => '<h2>قدرت تراشه M3 اپل در کاربری‌های روزمره</h2><p>اپل با معرفی مک‌بوک‌های مجهز به پردازنده اختصاصی سری M تحولی بزرگ در مصرف انرژی و بازدهی پردازشی ایجاد کرد. در این بررسی عملکرد این دستگاه را در مقایسه با پردازنده‌های نسل جدید اینتل ارزیابی می‌کنیم.</p>',
                ],
                [
                    'title'   => 'ترفندهای کاربردی برای افزایش سلامت و طول عمر باتری',
                    'cat'     => 'آموزش و ترفند',
                    'content' => '<h2>چگونه عمر مفید باتری لپ‌تاپ و گوشی را دو برابر کنیم؟</h2><p>باتری‌های لیتیوم یونی نسبت به حرارت و چرخه‌های شارژ حساس هستند. با رعایت چند قانون ساده در نحوه شارژ، می‌توانید از افت سریع ظرفیت باتری جلوگیری نمایید.</p>',
                ],
                [
                    'title'   => 'تفاوت هدفون‌های نویزکنسلینگ فعال و غیرفعال',
                    'cat'     => 'راهنمای خرید',
                    'content' => '<h2>فناوری ANC چگونه کار می‌کند؟</h2><p>اگر روزانه در محیط‌های شلوغ رفت‌وآمد دارید یا در محل کار نیاز به تمرکز دارید، هدفون‌های دارای عایق صوتی فعال انتخابی حیاتی برای شما محسوب می‌شوند.</p>',
                ],
                [
                    'title'   => 'راهنمای انتخاب ساعت هوشمند بر اساس نیازهای ورزشی و روزمره',
                    'cat'     => 'اخبار و فناوری',
                    'content' => '<h2>ساعت هوشمند یا مچ‌بند سلامتی؟</h2><p>امروزه ساعت‌های هوشمند تنها وسیله‌ای برای نمایش اعلان‌ها نیستند؛ پایش ضربان قلب، سنجش اکسیژن خون و تحلیل کیفیت خواب از مهم‌ترین امکانات این گجت‌های پوشیدنی است.</p>',
                ],
            ];
        }

        $media_ids = self::get_media_image_ids($prefix, $explicit_ids);
        $media_count = count($media_ids);

        foreach ($articles as $idx => $art) {
            $cat_term = self::ensure_term($art['cat'], 'category', 0);

            $post_id = wp_insert_post([
                'post_title'   => $art['title'],
                'post_content' => $art['content'],
                'post_status'  => 'publish',
                'post_type'    => 'post',
                'post_category'=> [$cat_term['term_id']],
            ]);

            if ($post_id && !is_wp_error($post_id)) {
                if ($media_count > 0) {
                    $thumb_id = $media_ids[$idx % $media_count];
                    set_post_thumbnail($post_id, $thumb_id);
                }
                update_post_meta($post_id, '_dakhl_demo_seed_item', '1');
            }
        }

        return count($articles);
    }

    /**
     * 6. Seed Product Reviews with Images for ALL 30 Products
     */
    public static function seed_reviews($prefix = 'demo-digital', $explicit_ids = [], $demo_slug = 'mobile-accessories') {
        global $wpdb;

        // Query all seeded products
        $product_ids = $wpdb->get_col("
            SELECT post_id FROM {$wpdb->postmeta}
            WHERE meta_key = '_dakhl_demo_seed_item'
            AND meta_value = '1'
        ");

        if (empty($product_ids)) {
            return 0;
        }

        // Filter only products (exclude blog posts)
        $clean_product_ids = [];
        foreach ($product_ids as $pid) {
            if (get_post_type($pid) === 'product') {
                $clean_product_ids[] = (int)$pid;
            }
        }

        if (empty($clean_product_ids)) {
            return 0;
        }

        $profile = self::get_profile_class($demo_slug);
        if ($profile && method_exists($profile, 'get_reviews')) {
            $reviews_pool = $profile::get_reviews();
        } else {
            $reviews_pool = [
                ['name' => 'علیرضا حسینی', 'text' => 'کیفیت ساخت واقعاً بی‌نظیره. بسته‌بندی عالی بود و در سریع‌ترین زمان ممکن به دستم رسید. حتماً پیشنهاد می‌کنم.'],
                ['name' => 'سارا محمدی', 'text' => 'خیلی خوش‌دسته و سرعت پاسخ‌دهی عالی داره. باتریش هم برای من بیش از یک روز و نیم کامل جواب داد.'],
                ['name' => 'مهدی تقوی', 'text' => 'به عنوان خریدار این محصول کاملاً راضی هستم. گارانتی معتبر شرکتی داشت و کد فعال‌سازی رجیستری سریع ثبت شد.'],
                ['name' => 'زهرا ابراهیمی', 'text' => 'کیفیت صفحه و تفکیک رنگ‌ها فراتر از انتظارم بود. بدنه بسیار مستحکمی داره و از خریدم خیلی راضیم.'],
                ['name' => 'امیرحسین رضایی', 'text' => 'بهترین انتخاب در این بازه قیمتیه. از بسته‌بندی ایمن و ارسال سریع سایت دخل بسیار سپاسگزارم.'],
                ['name' => 'نیما کریمی', 'text' => 'سرعت شارژ و دوام باتری فوق‌العاده‌ست. عملکرد سیستم در اجرای برنامه‌های سنگین بدون لگ و داغی هست.'],
                ['name' => 'مریم صادقی', 'text' => 'طراحی بسیار ارگونومیک و لوکسی داره. وزن دستگاه استاندارده و توی دست حس بسیار خوبی میده.'],
                ['name' => 'رضا مرادی', 'text' => 'تمام اقلام داخل جعبه پلمپ و اصیل بودند. با گارانتی رسمی استعلام گرفتم و بدون مشکل ثبت شد.'],
                ['name' => 'الهام خسروی', 'text' => 'اسپیکر و خروجی صدا بسیار شفاف و باکیفیته. رابط کاربری روون و بدون نقص کار می‌کنه.'],
                ['name' => 'پویا شمس', 'text' => 'بعد از یک ماه استفاده مداوم می‌تونم بگم یکی از بهترین خریدهای دیجیتالم بوده. ارزش خرید بسیار بالایی داره.'],
            ];
        }

        $media_ids   = self::get_media_image_ids($prefix, $explicit_ids);
        $media_count = count($media_ids);
        $total_reviews = 0;

        foreach ($clean_product_ids as $p_idx => $pid) {
            // Add 2 distinct reviews per product
            $num_reviews = 2;

            for ($r = 0; $r < $num_reviews; $r++) {
                $pool_idx = ($p_idx * 2 + $r) % count($reviews_pool);
                $rev      = $reviews_pool[$pool_idx];

                $comment_id = wp_insert_comment([
                    'comment_post_ID'      => $pid,
                    'comment_author'       => $rev['name'],
                    'comment_author_email' => 'buyer' . $pid . '_' . $r . '@dakhl-demo.ir',
                    'comment_content'      => $rev['text'],
                    'comment_type'         => 'review',
                    'comment_approved'     => 1,
                    'comment_date'         => current_time('mysql', 0),
                ]);

                if ($comment_id) {
                    $rating = ($r === 0) ? 5 : rand(4, 5);
                    update_comment_meta($comment_id, 'rating', $rating);
                    update_comment_meta($comment_id, 'verified', 1);
                    update_comment_meta($comment_id, '_helpful_upvotes', rand(5, 24));

                    // Attach buyer image from media library
                    if ($media_count > 0) {
                        $buyer_img = $media_ids[($p_idx + $r) % $media_count];
                        update_comment_meta($comment_id, '_review_images', [$buyer_img]);
                    }
                    $total_reviews++;
                }
            }

            // Sync WooCommerce review count and cached rating stats
            wp_update_comment_count_now($pid);

            if (class_exists('\WC_Comments')) {
                \WC_Comments::clear_transients($pid);
            }

            // Directly calculate and store WooCommerce review stats
            $ratings = $wpdb->get_col($wpdb->prepare("
                SELECT cm.meta_value FROM {$wpdb->commentmeta} cm
                JOIN {$wpdb->comments} c ON c.comment_ID = cm.comment_id
                WHERE c.comment_post_ID = %d
                AND c.comment_approved = '1'
                AND cm.meta_key = 'rating'
            ", $pid));

            $r_count = count($ratings);
            if ($r_count > 0) {
                $ratings_int   = array_map('intval', $ratings);
                $average       = array_sum($ratings_int) / $r_count;
                $rating_counts = array_count_values($ratings_int);
                update_post_meta($pid, '_wc_review_count', $r_count);
                update_post_meta($pid, '_wc_rating_count', $rating_counts);
                update_post_meta($pid, '_wc_average_rating', number_format($average, 2, '.', ''));
            }

            if (function_exists('wc_delete_product_transients')) {
                wc_delete_product_transients($pid);
            }
        }

        return $total_reviews;
    }

    /**
     * Complete cleanup of seeded demo data
     */
    public static function cleanup_all_seeded_data($selected_parts = null) {
        global $wpdb;
        $deleted_count = 0;

        $clean_all = ($selected_parts === null || !is_array($selected_parts));
        $clean_products   = $clean_all || in_array('products', $selected_parts, true) || in_array('articles', $selected_parts, true);
        $clean_reviews    = $clean_all || in_array('reviews', $selected_parts, true);
        $clean_menus      = $clean_all || in_array('menu', $selected_parts, true);
        $clean_categories = $clean_all || in_array('categories', $selected_parts, true);
        $clean_brands     = $clean_all || in_array('brands', $selected_parts, true);
        $clean_articles   = $clean_all || in_array('articles', $selected_parts, true);
        $clean_widgets    = $clean_all || in_array('widgets', $selected_parts, true);

        // 1. Delete all seeded products and articles
        if ($clean_products) {
            $pids = $wpdb->get_col("
                SELECT post_id FROM {$wpdb->postmeta}
                WHERE meta_key = '_dakhl_demo_seed_item'
                AND meta_value = '1'
            ");

            if (!empty($pids)) {
                $current_uid = get_current_user_id();
                if ($current_uid) {
                    $user_favs = get_user_meta($current_uid, '_dakhl_user_favorites', true);
                    if (is_array($user_favs)) {
                        $user_favs = array_diff($user_favs, array_map('intval', $pids));
                        update_user_meta($current_uid, '_dakhl_user_favorites', array_values($user_favs));
                    }
                }

                foreach ($pids as $pid) {
                    // Delete product variations first
                    $children = get_posts([
                        'post_parent' => $pid,
                        'post_type'   => 'product_variation',
                        'numberposts' => -1,
                        'post_status' => 'any',
                        'fields'      => 'ids',
                    ]);
                    if (!empty($children)) {
                        foreach ($children as $cid) {
                            wp_delete_post($cid, true);
                        }
                    }
                    wp_delete_post($pid, true);
                    $deleted_count++;
                }
            }
        }

        // 2. Delete comments with _helpful_upvotes or review images or on seeded posts
        if ($clean_reviews) {
            $cids = $wpdb->get_col("
                SELECT comment_id FROM {$wpdb->commentmeta}
                WHERE meta_key IN ('_helpful_upvotes', '_review_images')
            ");
            if (!empty($cids)) {
                $cids = array_unique(array_map('intval', $cids));
                foreach ($cids as $cid) {
                    wp_delete_comment($cid, true);
                }
            }
        }

        // 3. Delete seeded navigation menus
        if ($clean_menus) {
            $menus = wp_get_nav_menus();
            if (!empty($menus)) {
                foreach ($menus as $m) {
                    if (strpos($m->name, 'منوی دموی') !== false || strpos($m->slug, 'demo-') !== false) {
                        wp_delete_nav_menu($m->term_id);
                        $deleted_count++;
                    }
                }
            }
        }

        // 4. Delete seeded product categories
        if ($clean_categories) {
            $all_cat_names = [];
            $all_slugs = method_exists(__CLASS__, 'get_all_demo_slugs') ? self::get_all_demo_slugs() : [];
            $all_slugs[] = 'digital';
            foreach ($all_slugs as $d_slug) {
                $st = self::get_category_structure_data($d_slug);
                if (!empty($st) && is_array($st)) {
                    foreach ($st as $p_name => $subcats) {
                        $all_cat_names[] = $p_name;
                        if (is_array($subcats)) {
                            foreach ($subcats as $s_name => $leafs) {
                                $all_cat_names[] = $s_name;
                                if (is_array($leafs)) {
                                    foreach ($leafs as $l_name) {
                                        $all_cat_names[] = $l_name;
                                    }
                                }
                            }
                        }
                    }
                }
            }

            $reversed_names = array_reverse(array_unique($all_cat_names));
            foreach ($reversed_names as $cname) {
                $term = get_term_by('name', $cname, 'product_cat');
                if ($term && !is_wp_error($term)) {
                    wp_delete_term($term->term_id, 'product_cat');
                    $deleted_count++;
                }
            }
        }

        // 5. Delete seeded brands
        if ($clean_brands) {
            $all_brand_names = [];
            $all_slugs = method_exists(__CLASS__, 'get_all_demo_slugs') ? self::get_all_demo_slugs() : [];
            $all_slugs[] = 'digital';
            foreach ($all_slugs as $d_slug) {
                $cls = self::get_profile_class($d_slug);
                if ($cls && method_exists($cls, 'get_brands')) {
                    $raw_brands = $cls::get_brands();
                    if (is_array($raw_brands)) {
                        foreach ($raw_brands as $bk => $bv) {
                            if (is_array($bv) && isset($bv['name'])) {
                                $all_brand_names[] = $bv['name'];
                            } elseif (is_string($bk) && !is_numeric($bk)) {
                                $all_brand_names[] = $bk;
                            } elseif (is_string($bv)) {
                                $all_brand_names[] = $bv;
                            }
                        }
                    }
                }
            }
            $legacy_brands = [
                'سامسونگ', 'اپل', 'شیائومی', 'ایسوس', 'لنوو',
                'سونی', 'جی‌بی‌ال', 'انکر', 'آنر', 'مایکروسافت',
                'باسئوس', 'نیلکین', 'مک‌دودو', 'الدینیو', 'گرین لاین', 'کیو‌سی‌وای'
            ];
            $all_brand_names = array_unique(array_merge($legacy_brands, $all_brand_names));
            foreach ($all_brand_names as $bname) {
                $bterm = get_term_by('name', $bname, 'pa_brand');
                if ($bterm && !is_wp_error($bterm)) {
                    wp_delete_term($bterm->term_id, 'pa_brand');
                    $deleted_count++;
                }
            }

            // Delete seeded colors
            $all_color_names = [];
            foreach ($all_slugs as $d_slug) {
                $cols = self::get_profile_color_names($d_slug);
                if (!empty($cols)) {
                    $all_color_names = array_merge($all_color_names, $cols);
                }
            }
            $legacy_colors = [
                'مشکی تیتانیوم', 'خاکستری تیتانیوم', 'بنفش تیتانیوم', 'سفید استارلایت',
                'مشکی میدنایت', 'سبز', 'آبی یخی', 'بنفش روشن', 'لیمویی',
                'نقره‌ای کلاسیک', 'مشکی کربن', 'قرمز کیهانی', 'سفید کلاسیک', 'آبی',
                'مشکی مات', 'تیتانیوم طبیعی', 'سرمه‌ای متالیک', 'بنفش یاسی',
                'سبز کاکتوسی', 'نارنجی تیره', 'سفید یخی', 'زرد قناری', 'صورتی پودری',
                'دودی', 'قهوه‌ای چرمی'
            ];
            $all_color_names = array_unique(array_merge($legacy_colors, $all_color_names));
            foreach ($all_color_names as $cname) {
                $cterm = get_term_by('name', $cname, 'pa_color');
                if ($cterm && !is_wp_error($cterm)) {
                    wp_delete_term($cterm->term_id, 'pa_color');
                    $deleted_count++;
                }
            }

            // Delete seeded warranties
            $warranties = ['۱۸ ماهه شرکتی معتبر', '۲۴ ماهه گارانتی اصلی', 'ضمانت اصالت فیزیکی'];
            foreach ($warranties as $wname) {
                $wterm = get_term_by('name', $wname, 'pa_warranty');
                if ($wterm && !is_wp_error($wterm)) {
                    wp_delete_term($wterm->term_id, 'pa_warranty');
                    $deleted_count++;
                }
            }
        }

        // 6. Delete seeded blog categories
        if ($clean_articles) {
            foreach (['راهنمای خرید', 'بررسی تخصصی', 'آموزش و ترفند', 'اخبار و فناوری'] as $art_cat) {
                $aterm = get_term_by('name', $art_cat, 'category');
                if ($aterm && !is_wp_error($aterm) && $aterm->term_id != get_option('default_category')) {
                    wp_delete_term($aterm->term_id, 'category');
                }
            }
        }

        // 7. Reset Shop Sidebar and Ensure Empty Footer Columns
        if ($clean_widgets) {
            $sidebars_widgets = get_option('sidebars_widgets', []);
            $sidebars_widgets['shop-sidebar'] = [];
            $sidebars_widgets['footer-column-1'] = [];
            $sidebars_widgets['footer-column-2'] = [];
            $sidebars_widgets['footer-column-3'] = [];
            update_option('sidebars_widgets', $sidebars_widgets);
        }

        // 8. Flush caches and transients
        delete_transient('wc_attribute_taxonomies');
        delete_transient('wc_term_counts');
        if (function_exists('wp_cache_flush')) {
            wp_cache_flush();
        }

        return $deleted_count;
    }

    /**
     * 7. Reset and Cleanup Seeded Data AJAX Handler
     */
    public function ajax_run_reset() {
        check_ajax_referer('dakhl_dev_seeder_nonce', 'nonce');

        if (!self::is_allowed()) {
            wp_send_json_error(['message' => 'عدم دسترسی مجاز.']);
        }

        @set_time_limit(180);
        try {
            $del_count = self::cleanup_all_seeded_data();

            wp_send_json_success([
                'message' => 'پاکسازی داده‌های تستی دمو با موفقیت انجام شد. ' . $del_count . ' رکورد ایجاد شده پاکسازی گردید.',
            ]);
        } catch (\Throwable $e) {
            wp_send_json_error([
                'message' => 'خطا در پاکسازی داده‌های دمو: ' . $e->getMessage(),
            ]);
        }
    }

    /**
     * Helper to safely ensure term exists
     */
    private static function ensure_term($name, $taxonomy, $parent_id = 0) {
        $term = term_exists($name, $taxonomy, $parent_id);
        if ($term) {
            return (array)$term;
        }
        $inserted = wp_insert_term($name, $taxonomy, ['parent' => $parent_id]);
        if (is_wp_error($inserted)) {
            $existing = get_term_by('name', $name, $taxonomy);
            if ($existing) {
                return ['term_id' => $existing->term_id, 'term_taxonomy_id' => $existing->term_taxonomy_id];
            }
        }
        return (array)$inserted;
    }

    /**
     * Helper to resolve profile class by demo slug
     */
    public static function get_profile_class($demo_slug = '') {
        $map = [
            'mobile-accessories' => '\Dakhl\Admin\DemoProfiles\MobileAccessories',
            'smart-wearables'    => '\Dakhl\Admin\DemoProfiles\SmartWearables',
            'phones'             => '\Dakhl\Admin\DemoProfiles\Phones',
            'gaming'             => '\Dakhl\Admin\DemoProfiles\Gaming',
            'computer-office'    => '\Dakhl\Admin\DemoProfiles\ComputerOffice',
            'content-creation'   => '\Dakhl\Admin\DemoProfiles\ContentCreation',
            'skincare'           => '\Dakhl\Admin\DemoProfiles\Skincare',
            'cosmetics'          => '\Dakhl\Admin\DemoProfiles\Cosmetics',
            'perfume'            => '\Dakhl\Admin\DemoProfiles\Perfume',
            'haircare'           => '\Dakhl\Admin\DemoProfiles\Haircare',
            'supplements'        => '\Dakhl\Admin\DemoProfiles\Supplements',
            'women-loungewear'   => '\Dakhl\Admin\DemoProfiles\WomenLoungewear',
            'streetwear'         => '\Dakhl\Admin\DemoProfiles\Streetwear',
            'jewelry-accessories'=> '\Dakhl\Admin\DemoProfiles\JewelryAccessories',
            'bags-shoes'         => '\Dakhl\Admin\DemoProfiles\BagsShoes',
            'scarves-hats'       => '\Dakhl\Admin\DemoProfiles\ScarvesHats',
            'socks'              => '\Dakhl\Admin\DemoProfiles\Socks',
            'home-decor'         => '\Dakhl\Admin\DemoProfiles\HomeDecor',
            'organizers'         => '\Dakhl\Admin\DemoProfiles\Organizers',
            'kitchen-appliances' => '\Dakhl\Admin\DemoProfiles\KitchenAppliances',
            'mugs-ceramics'      => '\Dakhl\Admin\DemoProfiles\MugsCeramics',
            'lighting-led'       => '\Dakhl\Admin\DemoProfiles\LightingLed',
            'petshop'            => '\Dakhl\Admin\DemoProfiles\Petshop',
            'stationery'         => '\Dakhl\Admin\DemoProfiles\Stationery',
            'books-boardgames'   => '\Dakhl\Admin\DemoProfiles\BooksBoardgames',
            'camping'            => '\Dakhl\Admin\DemoProfiles\Camping',
            'home-fitness'       => '\Dakhl\Admin\DemoProfiles\HomeFitness',
            'car-accessories'    => '\Dakhl\Admin\DemoProfiles\CarAccessories',
            'coffee-tea'         => '\Dakhl\Admin\DemoProfiles\CoffeeTea',
            'organic-food'       => '\Dakhl\Admin\DemoProfiles\OrganicFood',
        ];
        if (!empty($demo_slug) && isset($map[$demo_slug]) && class_exists($map[$demo_slug])) {
            return $map[$demo_slug];
        }
        return null;
    }

    /**
     * Get list of all supported demo slugs
     */
    public static function get_all_demo_slugs() {
        return [
            'mobile-accessories', 'smart-wearables', 'phones', 'gaming', 'computer-office',
            'content-creation', 'skincare', 'cosmetics', 'perfume', 'haircare',
            'supplements', 'women-loungewear', 'streetwear', 'jewelry-accessories', 'bags-shoes',
            'scarves-hats', 'socks', 'home-decor', 'organizers', 'kitchen-appliances',
            'mugs-ceramics', 'lighting-led', 'petshop', 'stationery', 'books-boardgames',
            'camping', 'home-fitness', 'car-accessories', 'coffee-tea', 'organic-food',
        ];
    }

    /**
     * Helper to get list of color term names for a given demo profile
     */
    public static function get_profile_color_names($demo_slug = '') {
        $profile = self::get_profile_class($demo_slug);
        if (!$profile) {
            return [];
        }
        $raw = method_exists($profile, 'get_colors') ? $profile::get_colors() : (method_exists($profile, 'get_swatches') ? $profile::get_swatches() : []);
        if (empty($raw) || !is_array($raw)) {
            return [];
        }
        $names = [];
        foreach ($raw as $k => $v) {
            if (is_array($v) && isset($v['name'])) {
                $name = trim((string)$v['name']);
                if (!empty($name)) {
                    $names[] = $name;
                }
            } elseif (is_string($k) && !is_numeric($k)) {
                $name = trim($k);
                if (!empty($name)) {
                    $names[] = $name;
                }
            } elseif (is_string($v)) {
                $name = trim($v);
                if (!empty($name)) {
                    $names[] = $name;
                }
            }
        }
        return array_values(array_unique($names));
    }

    /**
     * Category Tree Structure Data
     */
    public static function get_category_structure_data($demo_slug = 'mobile-accessories') {
        $profile = self::get_profile_class($demo_slug);
        if ($profile && method_exists($profile, 'get_categories')) {
            return $profile::get_categories();
        }

        return [
            'موبایل و تبلت' => [
                'گوشی موبایل' => [
                    'گوشی سامسونگ',
                    'گوشی شیائومی',
                    'گوشی اپل آیفون',
                ],
                'تبلت' => [
                    'تبلت سامسونگ',
                    'آیپد اپل',
                ],
                'لوازم جانبی موبایل' => [
                    'قاب و کاور گوشی',
                    'گلس و محافظ صفحه',
                    'شارژر و کابل',
                    'پاوربانک و شارژر همراه',
                ],
            ],
            'لپ‌تاپ و تجهیزات کامپیوتر' => [
                'لپ‌تاپ' => [
                    'لپ‌تاپ ایسوس',
                    'مک‌بوک اپل',
                    'لپ‌تاپ لنوو',
                ],
                'قطعات کامپیوتر' => [
                    'حافظه اس‌اس‌دی و هارد',
                    'مانیتور و نمایشگر',
                ],
                'لوازم جانبی لپ‌تاپ' => [
                    'ماوس و کیبورد',
                    'پایه خنک‌کننده کول‌پد',
                    'کیف و کوله پشتی',
                ],
            ],
            'صوتی و تصویری' => [
                'هدفون و هندزفری' => [
                    'ایرپاد و هدفون بی‌سیم',
                    'هندزفری سیمی',
                ],
                'اسپیکر و ساندبار' => [
                    'اسپیکر بلوتوثی پرتابل',
                    'ساندبار و اسپیکر خانگی',
                ],
            ],
            'ساعت هوشمند' => [
                'ساعت و مچ‌بند' => [
                    'ساعت هوشمند اپل',
                    'ساعت هوشمند سامسونگ',
                    'ساعت هوشمند شیائومی',
                ],
                'لوازم ساعت هوشمند' => [
                    'بند ساعت',
                    'شارژر و محافظ ساعت',
                ],
            ],
            'کنسول و تجهیزات بازی' => [
                'کنسول بازی' => [
                    'پلی‌استیشن ۵',
                    'ایکس‌باکس',
                ],
                'تجهیزات گیمینگ' => [
                    'دسته و گیم‌پد',
                    'هدست گیمینگ',
                ],
            ],
        ];
    }

    /**
     * 30 Real-World Digital Products Dataset
     */
    public static function get_products_data($demo_slug = 'mobile-accessories') {
        $profile = self::get_profile_class($demo_slug);
        if ($profile && method_exists($profile, 'get_products')) {
            return $profile::get_products();
        }

        return [
            1 => [
                'title'         => 'گوشی موبایل سامسونگ مدل Galaxy S24 Ultra دو سیم کارت ظرفیت 512 گیگابایت',
                'brand'         => 'سامسونگ',
                'category'      => 'گوشی سامسونگ',
                'regular_price' => 74500000,
                'sale_price'    => 69900000,
                'status_type'   => 'sale',
                'is_variable'   => true,
                'var_options'   => ['مشکی تیتانیوم', 'خاکستری تیتانیوم', 'بنفش تیتانیوم'],
            ],
            2 => [
                'title'         => 'گوشی موبایل اپل مدل iPhone 13 CH دو سیم‌ کارت ظرفیت 128 گیگابایت',
                'brand'         => 'اپل',
                'category'      => 'گوشی اپل آیفون',
                'regular_price' => 46000000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => true,
                'var_options'   => ['سفید استارلایت', 'مشکی میدنایت', 'سبز'],
            ],
            3 => [
                'title'         => 'گوشی موبایل شیائومی مدل 14 Pro حافظه 512 گیگابایت رم 16 گیگابایت',
                'brand'         => 'شیائومی',
                'category'      => 'گوشی شیائومی',
                'regular_price' => 53200000,
                'sale_price'    => 49800000,
                'status_type'   => 'sale',
                'is_variable'   => false,
            ],
            4 => [
                'title'         => 'گوشی موبایل سامسونگ مدل Galaxy A55 دو سیم کارت ظرفیت 256 گیگابایت',
                'brand'         => 'سامسونگ',
                'category'      => 'گوشی سامسونگ',
                'regular_price' => 23500000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => true,
                'var_options'   => ['آبی یخی', 'بنفش روشن', 'لیمویی'],
            ],
            5 => [
                'title'         => 'گوشی موبایل شیائومی مدل Poco X6 Pro 5G ظرفیت 512 گیگابایت',
                'brand'         => 'شیائومی',
                'category'      => 'گوشی شیائومی',
                'regular_price' => 19400000,
                'sale_price'    => 17900000,
                'status_type'   => 'sale',
                'is_variable'   => false,
            ],
            6 => [
                'title'         => 'گوشی موبایل اپل مدل iPhone 15 Pro Max ظرفیت 256 گیگابایت',
                'brand'         => 'اپل',
                'category'      => 'گوشی اپل آیفون',
                'regular_price' => 88000000,
                'sale_price'    => 0,
                'status_type'   => 'call_for_price',
                'is_variable'   => false,
            ],
            7 => [
                'title'         => 'گوشی موبایل آنر مدل Magic 6 Pro ظرفیت 512 گیگابایت',
                'brand'         => 'آنر',
                'category'      => 'گوشی موبایل',
                'regular_price' => 56000000,
                'sale_price'    => 0,
                'status_type'   => 'outofstock',
                'is_variable'   => false,
            ],
            8 => [
                'title'         => 'گوشی موبایل سامسونگ مدل Galaxy S23 FE دو سیم کارت ظرفیت 256 گیگابایت',
                'brand'         => 'سامسونگ',
                'category'      => 'گوشی سامسونگ',
                'regular_price' => 28500000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => false,
            ],
            9 => [
                'title'         => 'لپ تاپ 16 اینچی ایسوس مدل ROG Strix G16 G614JVR Core i9',
                'brand'         => 'ایسوس',
                'category'      => 'لپ‌تاپ ایسوس',
                'regular_price' => 115000000,
                'sale_price'    => 108500000,
                'status_type'   => 'sale',
                'is_variable'   => true,
                'var_options'   => ['1 ترابایت SSD', '2 ترابایت SSD'],
            ],
            10 => [
                'title'         => 'مک بوک ایر 13.6 اینچی اپل مدل M3 2024 رم 16 گیگابایت',
                'brand'         => 'اپل',
                'category'      => 'مک‌بوک اپل',
                'regular_price' => 94000000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => true,
                'var_options'   => ['خاکستری فضایی', 'استارلایت', 'نیمه‌شب'],
            ],
            11 => [
                'title'         => 'لپ تاپ 15.6 اینچی لنوو مدل LOQ 15IRX9 Core i7 13650HX',
                'brand'         => 'لنوو',
                'category'      => 'لپ‌تاپ لنوو',
                'regular_price' => 64000000,
                'sale_price'    => 59800000,
                'status_type'   => 'sale',
                'is_variable'   => false,
            ],
            12 => [
                'title'         => 'لپ تاپ 14 اینچی ایسوس مدل ZenBook 14 OLED UX3405MA',
                'brand'         => 'ایسوس',
                'category'      => 'لپ‌تاپ ایسوس',
                'regular_price' => 72000000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => false,
            ],
            13 => [
                'title'         => 'مک بوک پرو 16 اینچی اپل مدل M3 Max ظرفیت 1 ترابایت',
                'brand'         => 'اپل',
                'category'      => 'مک‌بوک اپل',
                'regular_price' => 195000000,
                'sale_price'    => 0,
                'status_type'   => 'call_for_price',
                'is_variable'   => false,
            ],
            14 => [
                'title'         => 'لپ تاپ گیمینگ لنوو مدل Legion Pro 7 Core i9 RTX 4080',
                'brand'         => 'لنوو',
                'category'      => 'لپ‌تاپ لنوو',
                'regular_price' => 145000000,
                'sale_price'    => 0,
                'status_type'   => 'outofstock',
                'is_variable'   => false,
            ],
            15 => [
                'title'         => 'تبلت اپل مدل iPad Pro 11 inch M4 ظرفیت 256 گیگابایت',
                'brand'         => 'اپل',
                'category'      => 'آیپد اپل',
                'regular_price' => 62000000,
                'sale_price'    => 58500000,
                'status_type'   => 'sale',
                'is_variable'   => false,
            ],
            16 => [
                'title'         => 'تبلت سامسونگ مدل Galaxy Tab S9 FE ظرفیت 128 گیگابایت',
                'brand'         => 'سامسونگ',
                'category'      => 'تبلت سامسونگ',
                'regular_price' => 26800000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => false,
            ],
            17 => [
                'title'         => 'پاوربانک 24000 میلی آمپر انکر مدل 737 GaNPrime توان 140 وات',
                'brand'         => 'انکر',
                'category'      => 'پاوربانک و شارژر همراه',
                'regular_price' => 6800000,
                'sale_price'    => 5950000,
                'status_type'   => 'sale',
                'is_variable'   => false,
            ],
            18 => [
                'title'         => 'آداپتور شارژر دیواری 45 وات سامسونگ مدل Trio اورجینال',
                'brand'         => 'سامسونگ',
                'category'      => 'شارژر و کابل',
                'regular_price' => 1450000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => false,
            ],
            19 => [
                'title'         => 'قاب و کاور گوشی سامسونگ Galaxy S24 Ultra مدل سیلیکونی اصل',
                'brand'         => 'سامسونگ',
                'category'      => 'قاب و کاور گوشی',
                'regular_price' => 450000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => true,
                'var_options'   => ['مشکی مات', 'سرمه‌ای تیره', 'دودی'],
            ],
            20 => [
                'title'         => 'هدفون بلوتوثی سونی مدل WH-1000XM5 نویز کنسلینگ فعال',
                'brand'         => 'سونی',
                'category'      => 'ایرپاد و هدفون بی‌سیم',
                'regular_price' => 19500000,
                'sale_price'    => 17300000,
                'status_type'   => 'sale',
                'is_variable'   => true,
                'var_options'   => ['مشکی', 'نقره‌ای پلاتینیوم', 'سرمه‌ای'],
            ],
            21 => [
                'title'         => 'هندزفری بلوتوثی اپل مدل AirPods Pro 2 با درگاه Type-C',
                'brand'         => 'اپل',
                'category'      => 'ایرپاد و هدفون بی‌سیم',
                'regular_price' => 13800000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => false,
            ],
            22 => [
                'title'         => 'هندزفری بلوتوثی سامسونگ مدل Galaxy Buds2 Pro',
                'brand'         => 'سامسونگ',
                'category'      => 'ایرپاد و هدفون بی‌سیم',
                'regular_price' => 7400000,
                'sale_price'    => 6300000,
                'status_type'   => 'sale',
                'is_variable'   => false,
            ],
            23 => [
                'title'         => 'اسپیکر بلوتوثی قابل حمل جی‌بی‌ال مدل Boombox 3 ضد آب',
                'brand'         => 'جی‌بی‌ال',
                'category'      => 'اسپیکر بلوتوثی پرتابل',
                'regular_price' => 24000000,
                'sale_price'    => 0,
                'status_type'   => 'call_for_price',
                'is_variable'   => false,
            ],
            24 => [
                'title'         => 'اسپیکر قابل حمل جی‌بی‌ال مدل Charge 5 توان 40 وات',
                'brand'         => 'جی‌بی‌ال',
                'category'      => 'اسپیکر بلوتوثی پرتابل',
                'regular_price' => 9200000,
                'sale_price'    => 0,
                'status_type'   => 'outofstock',
                'is_variable'   => false,
            ],
            25 => [
                'title'         => 'ساعت هوشمند اپل مدل Series 9 Aluminum Case 45mm',
                'brand'         => 'اپل',
                'category'      => 'ساعت هوشمند اپل',
                'regular_price' => 22500000,
                'sale_price'    => 20800000,
                'status_type'   => 'sale',
                'is_variable'   => false,
            ],
            26 => [
                'title'         => 'ساعت هوشمند سامسونگ مدل Galaxy Watch 6 Classic 47mm',
                'brand'         => 'سامسونگ',
                'category'      => 'ساعت هوشمند سامسونگ',
                'regular_price' => 15200000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => true,
                'var_options'   => ['نقره‌ای کلاسیک', 'مشکی کربن'],
            ],
            27 => [
                'title'         => 'ساعت هوشمند شیائومی مدل Watch S3 بدنه آلومینیومی',
                'brand'         => 'شیائومی',
                'category'      => 'ساعت هوشمند شیائومی',
                'regular_price' => 6900000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => false,
            ],
            28 => [
                'title'         => 'کنسول بازی سونی مدل PlayStation 5 Slim ریجن اروپا ظرفیت 1 ترابایت',
                'brand'         => 'سونی',
                'category'      => 'پلی‌استیشن ۵',
                'regular_price' => 33500000,
                'sale_price'    => 31800000,
                'status_type'   => 'sale',
                'is_variable'   => false,
            ],
            29 => [
                'title'         => 'دسته بازی بی‌سیم سونی مدل DualSense برای پلی استیشن ۵',
                'brand'         => 'سونی',
                'category'      => 'دسته و گیم‌پد',
                'regular_price' => 4200000,
                'sale_price'    => 0,
                'status_type'   => 'normal',
                'is_variable'   => true,
                'var_options'   => ['سفید کلاسیک', 'مشکی میدنایت', 'قرمز کیهانی'],
            ],
            30 => [
                'title'         => 'حافظه اس اس دی اکسترنال سامسونگ مدل T7 Shield ظرفیت 1 ترابایت',
                'brand'         => 'سامسونگ',
                'category'      => 'حافظه اس‌اس‌دی و هارد',
                'regular_price' => 7100000,
                'sale_price'    => 0,
                'status_type'   => 'call_for_price',
                'is_variable'   => false,
            ],
        ];
    }
}
