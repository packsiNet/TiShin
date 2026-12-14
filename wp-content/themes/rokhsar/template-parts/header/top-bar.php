<?php
/**
 * Dakhl Top Announcement / Promo Bar (GIF & Animated Text)
 * Rendered at the topmost part of the header.
 *
 * @package Dakhl
 */

if (!defined('ABSPATH')) {
    exit;
}

$enable = \Dakhl\Core\Helper::get_option('header_topbar_enable', '0');
if ($enable !== '1') {
    return;
}

$display_pages = \Dakhl\Core\Helper::get_option('header_topbar_display_pages', 'all');
if ($display_pages === 'home_only' && !is_front_page() && !is_home()) {
    return;
}
if ($display_pages === 'shop_only') {
    if (!function_exists('is_shop') || (!is_shop() && !is_product_taxonomy() && !is_product_category() && !is_product_tag())) {
        return;
    }
}

$type           = \Dakhl\Core\Helper::get_option('header_topbar_type', 'gif');
$image_desktop  = \Dakhl\Core\Helper::get_option('header_topbar_image', '');
$image_mobile   = \Dakhl\Core\Helper::get_option('header_topbar_image_mobile', '');
if (empty($image_mobile)) {
    $image_mobile = $image_desktop;
}
$height_desktop = max(25, intval(\Dakhl\Core\Helper::get_option('header_topbar_height_desktop', '55')));
$height_mobile  = max(20, intval(\Dakhl\Core\Helper::get_option('header_topbar_height_mobile', '45')));

$text           = \Dakhl\Core\Helper::get_option('header_topbar_text', 'تخفیف ۴۵۰ هزار تومانی | تا ۹۹٪ تخفیف + ارسال رایگان');
$badge_text     = \Dakhl\Core\Helper::get_option('header_topbar_badge_text', '🔥 پیشنهاد شگفت‌انگیز');
$btn_text       = \Dakhl\Core\Helper::get_option('header_topbar_btn_text', 'مشاهده تخفیف‌ها >');
$url            = \Dakhl\Core\Helper::get_option('header_topbar_url', '#');
$target         = \Dakhl\Core\Helper::get_option('header_topbar_target', '_self');
$anim           = \Dakhl\Core\Helper::get_option('header_topbar_animation', 'shimmer');

$bg_color       = \Dakhl\Core\Helper::get_option('header_topbar_bg_color', '#ef394e');
$text_color     = \Dakhl\Core\Helper::get_option('header_topbar_text_color', '#ffffff');
$badge_bg       = \Dakhl\Core\Helper::get_option('header_topbar_badge_bg', 'rgba(255, 255, 255, 0.2)');
$badge_color    = \Dakhl\Core\Helper::get_option('header_topbar_badge_color', '#ffffff');
$dismissible    = \Dakhl\Core\Helper::get_option('header_topbar_dismissible', '1');

$wrapper_style = sprintf(
    '--dakhl-topbar-h-desktop: %dpx; --dakhl-topbar-h-mobile: %dpx; --dakhl-topbar-bg: %s; --dakhl-topbar-color: %s; --dakhl-topbar-badge-bg: %s; --dakhl-topbar-badge-color: %s; height: %dpx; min-height: %dpx;',
    $height_desktop,
    $height_mobile,
    esc_attr($bg_color),
    esc_attr($text_color),
    esc_attr($badge_bg),
    esc_attr($badge_color),
    $height_desktop,
    $height_desktop
);
?>

<div id="dakhl-top-announcement-bar" class="dakhl-top-announcement-bar dakhl-topbar-type-<?php echo esc_attr($type); ?>" style="<?php echo $wrapper_style; ?>" data-dismissible="<?php echo esc_attr($dismissible); ?>">
    
    <?php if ($type === 'gif' && (!empty($image_desktop) || !empty($image_mobile))) : ?>
        <!-- Mode 1: Slim GIF / Image Banner -->
        <?php if (!empty($url) && $url !== '#') : ?>
            <a href="<?php echo esc_url($url); ?>" target="<?php echo esc_attr($target); ?>" class="dakhl-topbar-img-link" rel="noopener">
        <?php else : ?>
            <div class="dakhl-topbar-img-link">
        <?php endif; ?>

            <picture class="dakhl-topbar-picture">
                <?php if (!empty($image_mobile)) : ?>
                    <source media="(max-width: 768px)" srcset="<?php echo esc_url($image_mobile); ?>">
                <?php endif; ?>
                <img src="<?php echo esc_url($image_desktop); ?>" alt="<?php echo esc_attr($text); ?>" class="dakhl-topbar-img" width="1920" height="<?php echo intval($height_desktop); ?>" loading="eager" fetchpriority="high" decoding="async">
            </picture>

        <?php if (!empty($url) && $url !== '#') : ?>
            </a>
        <?php else : ?>
            </div>
        <?php endif; ?>

    <?php else : ?>
        <!-- Mode 2: Animated Text & Promos -->
        <div class="dakhl-topbar-text-container">
            <?php if (!empty($url) && $url !== '#') : ?>
                <a href="<?php echo esc_url($url); ?>" target="<?php echo esc_attr($target); ?>" class="dakhl-topbar-text-link" rel="noopener">
            <?php else : ?>
                <div class="dakhl-topbar-text-link">
            <?php endif; ?>

                <?php if ($anim === 'marquee') : ?>
                    <!-- Marquee Ticker Flow -->
                    <div class="dakhl-topbar-marquee-track">
                        <div class="dakhl-topbar-marquee-content">
                            <?php if (!empty($badge_text)) : ?>
                                <span class="dakhl-topbar-badge"><?php echo esc_html($badge_text); ?></span>
                            <?php endif; ?>
                            <span class="dakhl-topbar-msg"><?php echo esc_html($text); ?></span>
                            <?php if (!empty($btn_text)) : ?>
                                <span class="dakhl-topbar-btn"><?php echo esc_html($btn_text); ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="dakhl-topbar-marquee-content" aria-hidden="true">
                            <?php if (!empty($badge_text)) : ?>
                                <span class="dakhl-topbar-badge"><?php echo esc_html($badge_text); ?></span>
                            <?php endif; ?>
                            <span class="dakhl-topbar-msg"><?php echo esc_html($text); ?></span>
                            <?php if (!empty($btn_text)) : ?>
                                <span class="dakhl-topbar-btn"><?php echo esc_html($btn_text); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php else : ?>
                    <!-- Standard / Shimmer / Pulse / Bounce / Slide -->
                    <div class="dakhl-topbar-static-wrap dakhl-topbar-anim-<?php echo esc_attr($anim); ?>">
                        <?php if (!empty($badge_text)) : ?>
                            <span class="dakhl-topbar-badge"><?php echo esc_html($badge_text); ?></span>
                        <?php endif; ?>
                        <span class="dakhl-topbar-msg"><?php echo esc_html($text); ?></span>
                        <?php if (!empty($btn_text)) : ?>
                            <span class="dakhl-topbar-btn"><?php echo esc_html($btn_text); ?></span>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            <?php if (!empty($url) && $url !== '#') : ?>
                </a>
            <?php else : ?>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <?php if ($dismissible === '1') : ?>
        <!-- Dismiss / Close Button -->
        <button type="button" class="dakhl-topbar-close-btn" aria-label="<?php esc_attr_e('بستن اعلان', 'dakhl'); ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    <?php endif; ?>

</div>
