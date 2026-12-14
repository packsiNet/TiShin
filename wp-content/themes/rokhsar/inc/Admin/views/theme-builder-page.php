<?php
if (!defined('ABSPATH')) {
    exit;
}

use Dakhl\Core\Helper;

$elementor_templates = get_posts([
    'post_type'      => 'dakhl_template',
    'posts_per_page' => -1,
    'post_status'    => 'publish'
]);

$is_elementor_active = did_action('elementor/loaded') || defined('ELEMENTOR_VERSION');

$builder_groups = [
    'core' => [
        'title'       => 'بخش‌های اصلی و سراسری',
        'subtitle'    => 'هدر، فوتر و صفحات خطای سراسری سایت',
        'badge'       => 'سراسری',
        'theme_color' => '#0ea5e9',
        'bg_gradient' => 'linear-gradient(135deg, #0ea5e9, #0284c7)',
        'fields'      => [
            [
                'name'         => 'elementor_header_id',
                'label'        => 'هدر سراسری',
                'desc'         => 'سربرگ و نوار ناوبری اصلی سایت',
                'icon_name'    => 'header',
                'color'        => '#0ea5e9',
                'preview_url'  => home_url('/')
            ],
            [
                'name'         => 'elementor_footer_id',
                'label'        => 'فوتر سراسری',
                'desc'         => 'پاورقی و اطلاعات پایانی تمامی صفحات',
                'icon_name'    => 'document',
                'color'        => '#6366f1',
                'preview_url'  => home_url('/')
            ],
            [
                'name'         => 'elementor_404_id',
                'label'        => 'صفحه خطای ۴۰۴',
                'desc'         => 'صفحه نمایش عدم یافتن آدرس درخواستی',
                'icon_name'    => 'danger-triangle',
                'color'        => '#f43f5e',
                'preview_url'  => home_url('/404-test-preview-page/')
            ],
        ]
    ],
    'blog' => [
        'title'       => 'بخش‌های مجله و وبلاگ',
        'subtitle'    => 'طراحی مقالات تکی و آرشیو وبلاگ',
        'badge'       => 'محتوا و وبلاگ',
        'theme_color' => '#8b5cf6',
        'bg_gradient' => 'linear-gradient(135deg, #8b5cf6, #6d28d9)',
        'fields'      => [
            [
                'name'         => 'elementor_single_post_id',
                'label'        => 'نوشته تکی وبلاگ',
                'desc'         => 'طراحی و چیدمان بدنه مقالات سایت',
                'icon_name'    => 'document',
                'color'        => '#8b5cf6',
                'preview_url'  => (function() {
                    $recent_post = get_posts(['posts_per_page' => 1, 'post_type' => 'post']);
                    return !empty($recent_post) ? get_permalink($recent_post[0]->ID) : home_url('/');
                })()
            ],
            [
                'name'         => 'elementor_archive_id',
                'label'        => 'آرشیو مقالات و دسته‌ها',
                'desc'         => 'لیست نوشته‌ها و صفحات دسته‌بندی وبلاگ',
                'icon_name'    => 'category',
                'color'        => '#ec4899',
                'preview_url'  => (get_option('page_for_posts') ? get_permalink(get_option('page_for_posts')) : home_url('/'))
            ],
        ]
    ],
    'shop' => [
        'title'       => 'بخش‌های فروشگاه و ووکامرس',
        'subtitle'    => 'طراحی اختصاصی صفحات فروشگاه و محصولات',
        'badge'       => 'فروشگاه',
        'theme_color' => '#10b981',
        'bg_gradient' => 'linear-gradient(135deg, #10b981, #059669)',
        'fields'      => [
            [
                'name'         => 'elementor_single_product_id',
                'label'        => 'صفحه محصول تکی',
                'desc'         => 'صفحه جزئیات و خرید اختصاصی محصولات',
                'icon_name'    => 'buy',
                'color'        => '#10b981',
                'preview_url'  => (function() {
                    if (class_exists('WooCommerce')) {
                        $recent_prod = get_posts(['posts_per_page' => 1, 'post_type' => 'product']);
                        if (!empty($recent_prod)) return get_permalink($recent_prod[0]->ID);
                    }
                    return home_url('/');
                })()
            ],
            [
                'name'         => 'elementor_shop_archive_id',
                'label'        => 'آرشیو و فروشگاه اصلی',
                'desc'         => 'صفحه اصلی کاتالوگ فروشگاه و دسته‌بندی محصولات',
                'icon_name'    => 'bag',
                'color'        => '#f59e0b',
                'preview_url'  => (function() {
                    if (function_exists('wc_get_page_id')) {
                        $shop_id = wc_get_page_id('shop');
                        if ($shop_id > 0) return get_permalink($shop_id);
                    }
                    return home_url('/');
                })()
            ],
        ]
    ]
];

// Calculate active templates stats
$total_fields = 7;
$active_count = 0;
foreach ($builder_groups as $grp) {
    foreach ($grp['fields'] as $fld) {
        $val = Helper::get_option($fld['name'], '');
        if (!empty($val) && get_post($val)) {
            $active_count++;
        }
    }
}
?>

<div class="wrap dakhl-admin-wrapper dakhl-theme-builder-page" style="margin: 20px 20px 0 0; max-width: 1400px;">
    <h2 style="display:none;"></h2>

    <!-- Top Master Control Bar (VisionOS Frosted Glass) -->
    <div class="dakhl-builder-topbar">
        <div class="dakhl-topbar-left">
            <div class="dakhl-builder-badge-icon">
                <?php echo Helper::get_icon('sparkles'); ?>
            </div>
            <div>
                <div class="dakhl-topbar-title-row">
                    <h1 class="dakhl-builder-title">قالب‌ساز اختصاصی رخسار</h1>
                    <span class="dakhl-builder-status-badge <?php echo $is_elementor_active ? 'active' : 'warning'; ?>">
                        <?php echo $is_elementor_active ? '🟢 موتور المنتور آماده است' : '⚠️ نیاز به نصب/فعالسازی المنتور'; ?>
                    </span>
                </div>
                <p class="dakhl-builder-subtitle">طراحی و شخصی‌سازی نامحدود تمامی بخش‌های قالب با ابزارهای المنتور</p>
            </div>
        </div>

        <div class="dakhl-topbar-right">
            <div class="dakhl-builder-stats-pill">
                <span class="stats-num"><?php echo esc_html($active_count); ?> / <?php echo esc_html($total_fields); ?></span>
                <span class="stats-label">بخش سفارشی فعال</span>
            </div>
            <a href="<?php echo esc_url(admin_url('edit.php?post_type=dakhl_template')); ?>" class="dakhl-btn-glass">
                <?php echo Helper::get_icon('document'); ?>
                <span>کتابخانه قالب‌ها</span>
            </a>
            <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-settings')); ?>" class="dakhl-btn-back">
                <?php echo Helper::get_icon('fi-sr-angle-left'); ?>
                <span>تنظیمات رخسار</span>
            </a>
        </div>
    </div>

    <?php if (!$is_elementor_active): ?>
        <div class="dakhl-builder-alert-box">
            <div style="font-size: 24px;">⚠️</div>
            <div>
                <h4 style="margin: 0 0 4px 0; font-size: 15px; font-weight: 800; color: #b45309;">افزونه المنتور فعال نیست</h4>
                <p style="margin: 0; font-size: 13px; color: #92400e;">برای طراحی و ویرایش قالب‌های اختصاصی، لطفاً افزونه رایگان Elementor را نصب یا فعال نمایید.</p>
            </div>
            <a href="<?php echo esc_url(admin_url('plugins.php')); ?>" class="dakhl-btn-alert" style="margin-right: auto;">مدیریت افزونه‌ها</a>
        </div>
    <?php endif; ?>

    <!-- Builder Groups Grid -->
    <div class="dakhl-builder-sections-wrap">
        <?php foreach ($builder_groups as $group_key => $group): ?>
            <div class="dakhl-bento-section-card">
                <div class="dakhl-bento-group-header">
                    <div class="dakhl-group-tag" style="background: <?php echo esc_attr($group['bg_gradient']); ?>;">
                        <?php echo esc_html($group['badge']); ?>
                    </div>
                    <div class="dakhl-group-info">
                        <h2 class="dakhl-group-title"><?php echo esc_html($group['title']); ?></h2>
                        <span class="dakhl-group-desc"><?php echo esc_html($group['subtitle']); ?></span>
                    </div>
                </div>

                <div class="dakhl-builder-cards-grid">
                    <?php foreach ($group['fields'] as $field): 
                        $current_val = Helper::get_option($field['name'], '');
                        $has_template = !empty($current_val) && get_post($current_val);
                        $template_post = $has_template ? get_post($current_val) : null;
                    ?>
                    <div class="dakhl-builder-item-card <?php echo $has_template ? 'is-active' : 'is-empty'; ?>" data-field-name="<?php echo esc_attr($field['name']); ?>">
                        
                        <!-- Card Top Bar -->
                        <div class="dakhl-item-card-header">
                            <div class="dakhl-item-icon-box" style="background: <?php echo esc_attr($field['color']); ?>15; color: <?php echo esc_attr($field['color']); ?>;">
                                <?php echo Helper::get_icon($field['icon_name']); ?>
                            </div>
                            <div class="dakhl-item-meta">
                                <h3 class="dakhl-item-name"><?php echo esc_html($field['label']); ?></h3>
                                <p class="dakhl-item-desc"><?php echo esc_html($field['desc']); ?></p>
                            </div>
                        </div>

                        <!-- Card Body / Status -->
                        <div class="dakhl-item-card-body">
                            <?php if ($has_template && $template_post): ?>
                                <div class="dakhl-status-pill-active">
                                    <div class="dakhl-active-indicator">
                                        <span class="active-dot"></span>
                                        <span class="active-tag">قالب اختصاصی فعال:</span>
                                    </div>
                                    <h4 class="active-template-title" title="<?php echo esc_attr($template_post->post_title); ?>">
                                        <?php echo esc_html($template_post->post_title); ?>
                                    </h4>
                                </div>

                                <div class="dakhl-item-actions-row">
                                    <a href="<?php echo esc_url(admin_url('post.php?post=' . $current_val . '&action=elementor')); ?>" class="dakhl-action-btn btn-edit-elementor" target="_blank">
                                        <?php echo Helper::get_icon('sparkles'); ?>
                                        <span>ویرایش با المنتور</span>
                                    </a>
                                    
                                    <?php if (!empty($field['preview_url'])): ?>
                                        <a href="<?php echo esc_url($field['preview_url']); ?>" class="dakhl-action-btn-icon btn-preview" target="_blank" title="مشاهده پیش‌نمایش زنده در سایت">
                                            <?php echo Helper::get_icon('discovery'); ?>
                                        </a>
                                    <?php endif; ?>

                                    <button type="button" class="dakhl-action-btn-icon btn-remove-template" data-key="<?php echo esc_attr($field['name']); ?>" data-nonce="<?php echo wp_create_nonce('dakhl_admin_nonce'); ?>" title="لغو انتساب قالب (قطع اتصال)">
                                        <?php echo Helper::get_icon('close'); ?>
                                    </button>

                                    <button type="button" class="dakhl-action-btn-icon btn-delete-template" data-id="<?php echo esc_attr($current_val); ?>" data-type="<?php echo esc_attr($field['name']); ?>" data-nonce="<?php echo wp_create_nonce('dakhl_admin_nonce'); ?>" title="حذف کامل قالب">
                                        <?php echo Helper::get_icon('trash'); ?>
                                    </button>
                                </div>

                            <?php else: ?>
                                <div class="dakhl-status-pill-empty">
                                    <span class="empty-badge">طراحی پیش‌فرض قالب رخسار</span>
                                    <span class="empty-hint">هنوز قالب سفارشی به این بخش متصل نشده است.</span>
                                </div>

                                <div class="dakhl-item-actions-empty">
                                    <button type="button" class="dakhl-action-btn btn-create-template" data-type="<?php echo esc_attr($field['name']); ?>" data-nonce="<?php echo wp_create_nonce('dakhl_admin_nonce'); ?>">
                                        <span class="btn-plus-icon">+</span>
                                        <span class="btn-text">ساخت قالب جدید با المنتور</span>
                                    </button>

                                    <div class="dakhl-select-container">
                                        <form class="dakhl-assign-form">
                                            <select name="<?php echo esc_attr($field['name']); ?>" class="dakhl-styled-select dakhl-template-select">
                                                <option value="">یا انتخاب از قالب‌های از پیش ساخته شده...</option>
                                                <?php foreach ($elementor_templates as $tmpl): ?>
                                                    <option value="<?php echo esc_attr($tmpl->ID); ?>" <?php selected($current_val, $tmpl->ID); ?>>
                                                        <?php echo esc_html($tmpl->post_title); ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </form>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>

                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<!-- Modern VisionOS Styling for Theme Builder -->
<style>
/* Base Theme Builder Container */
.dakhl-theme-builder-page {
    font-family: inherit;
    direction: rtl;
    color: #0f172a;
}

/* Master Topbar */
.dakhl-builder-topbar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 22px 28px;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(24px);
    -webkit-backdrop-filter: blur(24px);
    border: 1px solid rgba(226, 232, 240, 0.9);
    border-radius: 24px;
    box-shadow: 0 10px 35px rgba(15, 23, 42, 0.04);
    margin-bottom: 28px;
    flex-wrap: wrap;
    gap: 16px;
}

.dakhl-topbar-left {
    display: flex;
    align-items: center;
    gap: 16px;
}

.dakhl-builder-badge-icon {
    width: 52px;
    height: 52px;
    border-radius: 18px;
    background: linear-gradient(135deg, #FFB800, #F59E0B);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 8px 20px rgba(255, 184, 0, 0.35);
    flex-shrink: 0;
}
.dakhl-builder-badge-icon svg {
    width: 24px;
    height: 24px;
}

.dakhl-topbar-title-row {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.dakhl-builder-title {
    margin: 0;
    font-size: 22px;
    font-weight: 900;
    color: #0f172a;
    letter-spacing: -0.5px;
}

.dakhl-builder-status-badge {
    font-size: 12px;
    font-weight: 800;
    padding: 4px 12px;
    border-radius: 100px;
}
.dakhl-builder-status-badge.active {
    background: #ecfdf5;
    color: #059669;
    border: 1px solid #a7f3d0;
}
.dakhl-builder-status-badge.warning {
    background: #fffbeb;
    color: #d97706;
    border: 1px solid #fde68a;
}

.dakhl-builder-subtitle {
    margin: 3px 0 0 0;
    font-size: 13px;
    color: #64748b;
}

.dakhl-topbar-right {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}

.dakhl-builder-stats-pill {
    background: #f1f5f9;
    padding: 8px 16px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    gap: 8px;
    border: 1px solid #e2e8f0;
}
.dakhl-builder-stats-pill .stats-num {
    font-size: 14px;
    font-weight: 900;
    color: #0ea5e9;
    font-family: monospace;
}
.dakhl-builder-stats-pill .stats-label {
    font-size: 12.5px;
    font-weight: 700;
    color: #475569;
}

.dakhl-btn-glass, .dakhl-btn-back {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    border-radius: 14px;
    font-size: 13px;
    font-weight: 800;
    text-decoration: none;
    transition: all 0.2s ease;
    border: 1px solid #e2e8f0;
}
.dakhl-btn-glass {
    background: #ffffff;
    color: #334155;
}
.dakhl-btn-glass:hover {
    background: #f8fafc;
    color: #0ea5e9;
    border-color: #cbd5e1;
    transform: translateY(-2px);
}
.dakhl-btn-back {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
}
.dakhl-btn-back:hover {
    background: #1e293b;
    color: #ffffff;
    transform: translateY(-2px);
    box-shadow: 0 4px 14px rgba(15,23,42,0.2);
}

/* Alert Box */
.dakhl-builder-alert-box {
    display: flex;
    align-items: center;
    gap: 16px;
    background: #fffbeb;
    border: 1px solid #fde68a;
    padding: 16px 20px;
    border-radius: 18px;
    margin-bottom: 24px;
}
.dakhl-btn-alert {
    background: #d97706;
    color: #ffffff;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 12.5px;
    font-weight: 800;
    text-decoration: none;
}
.dakhl-btn-alert:hover {
    background: #b45309;
    color: #ffffff;
}

/* Section Card */
.dakhl-builder-sections-wrap {
    display: flex;
    flex-direction: column;
    gap: 32px;
}

.dakhl-bento-section-card {
    background: rgba(255, 255, 255, 0.75);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(226, 232, 240, 0.85);
    border-radius: 24px;
    padding: 24px;
    box-shadow: 0 10px 30px rgba(15, 23, 42, 0.03);
}

.dakhl-bento-group-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 22px;
    padding-bottom: 16px;
    border-bottom: 1px dashed rgba(226, 232, 240, 0.8);
}
.dakhl-group-tag {
    color: #ffffff;
    font-size: 11.5px;
    font-weight: 800;
    padding: 4px 12px;
    border-radius: 8px;
    box-shadow: 0 4px 10px rgba(0,0,0,0.1);
}
.dakhl-group-title {
    margin: 0;
    font-size: 17px;
    font-weight: 900;
    color: #0f172a;
}
.dakhl-group-desc {
    font-size: 12.5px;
    color: #64748b;
    display: block;
    margin-top: 2px;
}

/* Item Cards Grid */
.dakhl-builder-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 20px;
}

.dakhl-builder-item-card {
    background: #ffffff;
    border-radius: 20px;
    border: 1.5px solid #e2e8f0;
    padding: 22px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    position: relative;
}
.dakhl-builder-item-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 16px 36px rgba(15, 23, 42, 0.07);
}

/* Active Item Card */
.dakhl-builder-item-card.is-active {
    border-color: #86efac;
    background: linear-gradient(155deg, #ffffff 40%, #f0fdf4 100%);
    box-shadow: 0 10px 25px rgba(16, 185, 129, 0.06);
}

/* Card Header */
.dakhl-item-card-header {
    display: flex;
    align-items: center;
    gap: 14px;
    margin-bottom: 18px;
}
.dakhl-item-icon-box {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.dakhl-item-icon-box svg {
    width: 22px;
    height: 22px;
}
.dakhl-item-name {
    margin: 0;
    font-size: 16px;
    font-weight: 800;
    color: #0f172a;
}
.dakhl-item-desc {
    margin: 3px 0 0 0;
    font-size: 12px;
    color: #64748b;
    line-height: 1.4;
}

/* Card Status Active */
.dakhl-status-pill-active {
    background: rgba(255, 255, 255, 0.85);
    border: 1px solid #bbf7d0;
    padding: 12px 14px;
    border-radius: 14px;
    margin-bottom: 18px;
}
.dakhl-active-indicator {
    display: flex;
    align-items: center;
    gap: 6px;
    font-size: 11.5px;
    font-weight: 800;
    color: #15803d;
    margin-bottom: 4px;
}
.active-dot {
    width: 8px;
    height: 8px;
    background: #10b981;
    border-radius: 50%;
    box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
}
.active-template-title {
    margin: 0;
    font-size: 13.5px;
    font-weight: 800;
    color: #0f172a;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

/* Card Status Empty */
.dakhl-status-pill-empty {
    background: #f8fafc;
    border: 1px dashed #cbd5e1;
    padding: 12px 14px;
    border-radius: 14px;
    margin-bottom: 18px;
    display: flex;
    flex-direction: column;
    gap: 3px;
}
.empty-badge {
    font-size: 12px;
    font-weight: 800;
    color: #475569;
}
.empty-hint {
    font-size: 11.5px;
    color: #94a3b8;
}

/* Action Buttons */
.dakhl-item-actions-row {
    display: flex;
    align-items: center;
    gap: 8px;
}
.dakhl-action-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    padding: 10px 16px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 800;
    text-decoration: none;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
    font-family: inherit;
}
.btn-edit-elementor {
    background: linear-gradient(135deg, #0ea5e9, #0284c7);
    color: #ffffff;
    flex-grow: 1;
    box-shadow: 0 4px 14px rgba(14, 165, 233, 0.25);
}
.btn-edit-elementor:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(14, 165, 233, 0.35);
    color: #ffffff;
}

.dakhl-action-btn-icon {
    width: 40px;
    height: 40px;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
    flex-shrink: 0;
    color: #475569;
}
.dakhl-action-btn-icon svg {
    width: 18px;
    height: 18px;
}
.dakhl-action-btn-icon:hover {
    background: #f1f5f9;
    border-color: #cbd5e1;
    transform: translateY(-2px);
}
.btn-preview:hover {
    color: #0ea5e9;
    border-color: #7dd3fc;
    background: #f0f9ff;
}
.btn-remove-template:hover {
    color: #f59e0b;
    border-color: #fde68a;
    background: #fffbeb;
}
.btn-delete-template:hover {
    color: #ef4444;
    border-color: #fecaca;
    background: #fef2f2;
}

/* Empty Actions */
.dakhl-item-actions-empty {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.btn-create-template {
    background: linear-gradient(135deg, #FFB800, #F59E0B);
    color: #ffffff;
    width: 100%;
    box-shadow: 0 4px 14px rgba(255, 184, 0, 0.3);
}
.btn-create-template:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(255, 184, 0, 0.4);
    color: #ffffff;
}
.btn-plus-icon {
    font-size: 16px;
    font-weight: 900;
}

.dakhl-styled-select {
    width: 100%;
    padding: 10px 14px;
    border-radius: 12px;
    border: 1px solid #cbd5e1;
    background: #ffffff;
    font-size: 12px;
    font-weight: 700;
    color: #475569;
    outline: none;
    cursor: pointer;
    transition: all 0.2s ease;
    font-family: inherit;
}
.dakhl-styled-select:hover {
    border-color: #94a3b8;
}
.dakhl-styled-select:focus {
    border-color: #0ea5e9;
    box-shadow: 0 0 0 3px rgba(14,165,233,0.15);
}
</style>

<script>
jQuery(document).ready(function($) {
    // 1. Assign Existing Template on Select
    $('.dakhl-template-select').on('change', function() {
        var select = $(this);
        var val = select.val();
        if(!val) return;
        
        var form = select.closest('form');
        var formDataStr = form.serialize();
        var nonce = '<?php echo wp_create_nonce('dakhl_admin_nonce'); ?>';
        
        select.prop('disabled', true);
        
        $.post(ajaxurl, {
            action: 'dakhl_save_options',
            nonce: nonce,
            form_data: formDataStr
        }, function(response) {
            if(response.success) {
                window.location.reload();
            } else {
                alert('خطا در اختصاص قالب: ' + (response.data ? response.data.message : 'نامشخص'));
                window.location.reload();
            }
        }).fail(function() {
            alert('خطای ارتباط با سرور.');
            window.location.reload();
        });
    });

    // 2. Create New Builder Template with Instant Redirect to Elementor Editor
    $('.btn-create-template').on('click', function(e) {
        e.preventDefault();
        var btn = $(this);
        var type = btn.data('type');
        var nonce = btn.data('nonce') || '<?php echo wp_create_nonce('dakhl_admin_nonce'); ?>';
        
        btn.prop('disabled', true).css('opacity', '0.7').find('.btn-text').text('در حال آماده‌سازی و ساخت قالب...');
        
        $.post(ajaxurl, {
            action: 'dakhl_create_builder_template',
            template_type: type,
            nonce: nonce
        }, function(response) {
            if(response.success && response.data && response.data.edit_url) {
                window.location.href = response.data.edit_url;
            } else {
                alert('خطا در ساخت قالب: ' + (response.data ? response.data.message : 'نامشخص'));
                btn.prop('disabled', false).css('opacity', '1').find('.btn-text').text('ساخت قالب جدید با المنتور');
            }
        }).fail(function() {
            alert('خطای ارتباط با سرور.');
            btn.prop('disabled', false).css('opacity', '1').find('.btn-text').text('ساخت قالب جدید با المنتور');
        });
    });

    // 3. Unassign / Disconnect Template from Section
    $('.btn-remove-template').on('click', function(e) {
        e.preventDefault();
        if(!confirm('آیا مایلید اتصال این قالب به این بخش را لغو کنید؟ (فایل قالب در کتابخانه باقی می‌ماند و پاک نمی‌شود)')) {
            return;
        }
        
        var btn = $(this);
        var key = btn.data('key');
        var nonce = btn.data('nonce') || '<?php echo wp_create_nonce('dakhl_admin_nonce'); ?>';
        
        btn.prop('disabled', true).css('opacity', '0.5');
        var formDataStr = key + '=';
        
        $.post(ajaxurl, {
            action: 'dakhl_save_options',
            nonce: nonce,
            form_data: formDataStr
        }, function(response) {
            if(response.success) {
                window.location.reload();
            } else {
                alert('خطا در لغو اتصال قالب.');
                window.location.reload();
            }
        });
    });

    // 4. Delete Template completely to Trash
    $('.btn-delete-template').on('click', function(e) {
        e.preventDefault();
        if(!confirm('هشدار: آیا مطمئنید می‌خواهید این قالب را کاملاً حذف کنید؟ این عملیات قابل بازگشت نیست!')) {
            return;
        }
        
        var btn = $(this);
        var postId = btn.data('id');
        var type = btn.data('type');
        var nonce = btn.data('nonce') || '<?php echo wp_create_nonce('dakhl_admin_nonce'); ?>';
        
        btn.prop('disabled', true).css('opacity', '0.5');
        
        $.post(ajaxurl, {
            action: 'dakhl_delete_builder_template',
            post_id: postId,
            template_type: type,
            nonce: nonce
        }, function(response) {
            if(response.success) {
                window.location.reload();
            } else {
                alert('خطا در حذف قالب: ' + (response.data ? response.data.message : 'نامشخص'));
                btn.prop('disabled', false).css('opacity', '1');
            }
        });
    });
});
</script>
