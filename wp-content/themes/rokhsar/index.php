<?php
/**
 * Main Index Template File
 * 
 * @package Dakhl
 */

get_header();
?>

<main class="dakhl-main-content">
    <?php
    $elementor_archive_id = \Dakhl\Core\Helper::get_option('elementor_archive_id', '');
    if (!empty($elementor_archive_id) && class_exists('\Elementor\Plugin')) {
        echo '<div class="dakhl-elementor-archive-wrapper">';
        echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($elementor_archive_id);
        echo '</div>';
    } else {
    ?>
    <div class="dakhl-container">
        
        <!-- Hero Showcase Card (iOS Glassmorphism & Staggered Animation) -->
        <div class="dakhl-hero-showcase">
            <div class="dakhl-hero-badge">
                <span>قالب هوشمند و مدرن رخسار</span>
            </div>
            <h1 class="dakhl-hero-title">طراحی حرفه‌ای به سبک آیفونی با انیمیشن‌های نرم</h1>
            <p class="dakhl-hero-desc">
                هدر هوشمند قابل تنظیم، پنل تنظیمات پیشرفته با معماری کدهای تمیز و پشتیبانی کامل از المنتور و زبان فارسی.
            </p>
            <div class="dakhl-hero-actions">
                <a href="#shop" class="dakhl-btn dakhl-btn-primary">مشاهده محصولات</a>
                <a href="<?php echo esc_url(admin_url('admin.php?page=dakhl-settings')); ?>" class="dakhl-btn dakhl-btn-secondary">پنل تنظیمات رخسار</a>
            </div>
        </div>

    </div>
    <?php } ?>
</main>

<?php
get_footer();
