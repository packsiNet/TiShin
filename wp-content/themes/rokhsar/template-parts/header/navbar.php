<?php
/**
 * Dakhl Theme Header Navbar Template Part
 * 
 * Design: iOS Bento style, Glassmorphism, Blur effects, Staggered Animations.
 * 
 * @package Dakhl
 */

use Dakhl\Core\Helper;

$logo_type          = Helper::get_option('header_logo_type', 'text');
$logo_text          = Helper::get_option('header_logo_text', 'نیکان‌شاپ');
$logo_badge         = Helper::get_option('header_logo_badge', 'N');
$logo_badge_color   = Helper::get_option('header_logo_badge_color', '#FFB800');
$logo_image         = Helper::get_option('header_logo_image', '');
$logo_height        = Helper::get_option('header_logo_height', '48');

$show_search        = Helper::get_option('header_show_search', '1');
$search_placeholder = Helper::get_option('header_search_placeholder', 'جستجو در سایت');
$search_enable_banner    = Helper::get_option('header_search_enable_banner', '1');
$search_banner_image     = Helper::get_option('header_search_banner_image', '');
$search_banner_url       = Helper::get_option('header_search_banner_url', '#');
$search_enable_popular   = Helper::get_option('header_search_enable_popular', '1');
$search_popular_keywords = Helper::get_option('header_search_popular_keywords', 'گوشی و موبایل, آیفون, اپل واچ, مک بوک سری ۸');

$show_cart          = Helper::get_option('header_show_cart', '1');
$cart_icon          = Helper::get_option('header_cart_icon', 'cart');
$cart_count         = Helper::get_cart_count();

$show_phone         = Helper::get_option('header_show_phone', '1');
$phone_number       = Helper::get_option('header_phone_number', '021-12345678');
$phone_number_fa    = Helper::to_persian_num($phone_number);
$phone_icon         = Helper::get_option('header_phone_icon', 'phone');

$show_user_panel    = Helper::get_option('header_show_user_panel', '1');
$user_btn_text      = Helper::get_option('header_user_btn_text', 'ورود');
$user_btn_url       = Helper::get_option('header_user_btn_url', '');
$user_icon          = Helper::get_option('header_user_icon', 'user');
if ( empty( $user_btn_url ) || $user_btn_url === '#' ) {
    $user_btn_url = function_exists( 'wc_get_page_permalink' ) ? wc_get_page_permalink( 'myaccount' ) : '#';
}

$header_sticky       = Helper::get_option('header_sticky', '1');
$header_blur         = Helper::get_option('header_blur_effect', '1');
$header_push_content = Helper::get_option('header_push_content', '0');

$header_category_btn_bg    = Helper::get_option('header_category_btn_bg', '#008060');
$header_category_btn_color = Helper::get_option('header_category_btn_color', '#ffffff');
$header_menu_accent_color  = Helper::get_option('header_menu_accent_color', '#FFB800');
$cat_palette               = Helper::get_color_palette($header_category_btn_bg);
$cat_btn_color             = !empty($header_category_btn_color) ? $header_category_btn_color : '#ffffff';

$header_classes = ['dakhl-header-wrapper'];
if ($header_sticky === '1') {
    $header_classes[] = 'is-sticky';
} else {
    $header_classes[] = 'not-sticky';
}
if ($header_blur === '1') {
    $header_classes[] = 'has-blur';
}
if ($header_push_content === '1') {
    $header_classes[] = 'has-push-effect';
} else {
    $header_classes[] = 'is-overlay-mode';
}
?>

<style id="dakhl-boxed-header-critical">
:root {
    --dakhl-cat-btn-start: <?php echo esc_attr($cat_palette['start']); ?>;
    --dakhl-cat-btn-end: <?php echo esc_attr($cat_palette['end']); ?>;
    --dakhl-cat-btn-hover-start: <?php echo esc_attr($cat_palette['hover_start']); ?>;
    --dakhl-cat-btn-hover-end: <?php echo esc_attr($cat_palette['hover_end']); ?>;
    --dakhl-cat-btn-color: <?php echo esc_attr($cat_btn_color); ?>;
    --dakhl-cat-btn-shadow: <?php echo esc_attr($cat_palette['shadow']); ?>;
    --dakhl-cat-btn-shadow-hover: <?php echo esc_attr($cat_palette['shadow_hover']); ?>;
    --dakhl-mega-accent: <?php echo esc_attr($cat_palette['accent']); ?>;
    --dakhl-mega-accent-light: <?php echo esc_attr($cat_palette['badge_end']); ?>;
    --dakhl-mega-accent-bg: <?php echo esc_attr($cat_palette['accent_bg']); ?>;
    --dakhl-mega-accent-shadow: <?php echo esc_attr($cat_palette['accent_shadow']); ?>;
    --dakhl-mega-accent-border: <?php echo esc_attr(isset($cat_palette['accent_border']) ? $cat_palette['accent_border'] : 'rgba(' . implode(',', Helper::hex_to_rgb($cat_palette['accent'])) . ', 0.22)'); ?>;
    --dakhl-menu-accent: <?php echo esc_attr($header_menu_accent_color); ?>;
}

@media (min-width: 769px) {
    .dakhl-desktop-header-wrapper {
        display: contents !important;
    }
}
.dakhl-header-wrapper {
    background: transparent !important;
    box-shadow: none !important;
    backdrop-filter: none !important;
    -webkit-backdrop-filter: none !important;
    position: relative !important;
    top: 0 !important;
    z-index: 10000 !important;
    padding: 11px 0 !important;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1) !important;
    width: 100% !important;
    overflow: visible !important;
}
/* Sticky vs Static Placement */
.dakhl-header-wrapper.is-sticky {
    position: sticky !important;
    top: 0 !important;
}
.dakhl-header-wrapper.not-sticky,
.dakhl-header-wrapper:not(.is-sticky) {
    position: relative !important;
    top: 0 !important;
}

/* WordPress Admin Bar Offsets: Sticky header sticks below admin bar; non-sticky header remains at 0 */
body.admin-bar .dakhl-header-wrapper.is-sticky {
    top: 32px !important;
}
body.admin-bar .dakhl-header-wrapper.not-sticky,
body.admin-bar .dakhl-header-wrapper:not(.is-sticky) {
    top: 0 !important;
}
@media screen and (max-width: 782px) {
    body.admin-bar .dakhl-header-wrapper.is-sticky {
        top: 46px !important;
    }
    body.admin-bar .dakhl-header-wrapper.not-sticky,
    body.admin-bar .dakhl-header-wrapper:not(.is-sticky) {
        top: 0 !important;
    }
}

/* Layout Flow: Overlay Mode (Normal Dropdown) vs Push Content Mode (Slider Effect) */
.dakhl-header-wrapper.is-overlay-mode {
    height: 104px !important;
    min-height: 104px !important;
    max-height: 104px !important;
}
.dakhl-header-wrapper.is-overlay-mode.is-sticky.scrolled,
.dakhl-header-wrapper.has-push-effect.is-sticky.scrolled {
    height: 66px !important;
    min-height: 66px !important;
    max-height: 66px !important;
}
.dakhl-header-wrapper.has-push-effect {
    height: auto !important;
    min-height: 104px !important;
    max-height: none !important;
}
.dakhl-header-wrapper .dakhl-container {
    width: 95% !important;
    max-width: 1680px !important;
    margin: 0 auto !important;
    padding: 0 12px !important;
    box-sizing: border-box !important;
    overflow: visible !important;
    position: relative !important;
}
.dakhl-header-box {
    display: flex !important;
    flex-direction: row !important;
    align-items: flex-start !important;
    justify-content: space-between !important;
    flex-wrap: nowrap !important;
    height: 82px !important;
    min-height: 82px !important;
    max-height: 82px !important;
    padding: 0 24px !important;
    background: rgba(255, 255, 255, 0.86) !important;
    backdrop-filter: blur(28px) saturate(200%) !important;
    -webkit-backdrop-filter: blur(28px) saturate(200%) !important;
    border: 1px solid rgba(255, 255, 255, 0.9) !important;
    border-radius: 28px !important;
    box-shadow: 0 20px 50px -12px rgba(15, 23, 42, 0.1), 
                0 4px 16px -2px rgba(0, 128, 96, 0.05), 
                inset 0 1.5px 1.5px 0 rgba(255, 255, 255, 1) !important;
    box-sizing: border-box !important;
    gap: 16px !important;
    position: relative !important;
    overflow: visible !important;
    transition: height 0.38s cubic-bezier(0.16, 1, 0.3, 1), 
                max-height 0.38s cubic-bezier(0.16, 1, 0.3, 1), 
                padding 0.3s ease,
                box-shadow 0.3s ease, 
                background 0.3s ease !important;
}

/* Prismatic Glass Top Reflection */
.dakhl-header-box::after {
    content: "" !important;
    position: absolute !important;
    top: 0 !important;
    left: 5% !important;
    right: 5% !important;
    height: 2px !important;
    background: linear-gradient(90deg, 
        transparent 0%, 
        rgba(0, 128, 96, 0.65) 25%, 
        rgba(245, 158, 11, 0.55) 50%, 
        rgba(6, 182, 212, 0.55) 75%, 
        transparent 100%
    ) !important;
    border-radius: 50px !important;
    pointer-events: none !important;
    z-index: 10 !important;
}

/* Expansion State: Entire Header Box pulls down smoothly ONLY when hovering the category button itself or when actively open */
.dakhl-header-box:has(.dakhl-main-menu-list > li.dakhl-mega-menu-item > a:hover),
.dakhl-header-box.is-mega-open:has(.dakhl-mega-menu-container:hover),
.dakhl-header-box:has(.dakhl-mega-menu-item.is-clicked),
.dakhl-header-box.is-mega-open {
    height: var(--dakhl-mega-box-height, 560px) !important;
    max-height: var(--dakhl-mega-box-height, 560px) !important;
    border-radius: 24px !important;
    background: rgba(255, 255, 255, 0.96) !important;
    backdrop-filter: blur(32px) saturate(200%) !important;
    -webkit-backdrop-filter: blur(32px) saturate(200%) !important;
    box-shadow: 0 28px 70px -10px rgba(15, 23, 42, 0.18), 0 0 0 1px rgba(203, 213, 225, 0.8), inset 0 1px 1px 0 rgba(255, 255, 255, 1) !important;
    z-index: 10001 !important;
}

/* Search Expansion State: Header Box pulls down smoothly just like Mega Menu */
.dakhl-header-box.is-search-open:not(.is-search-dismissed),
.dakhl-header-box:not(.is-search-dismissed):has(.dakhl-header-search-area.is-expanded) {
    height: 512px !important;
    max-height: 512px !important;
    border-radius: 24px !important;
    background: rgba(255, 255, 255, 0.98) !important;
    backdrop-filter: blur(32px) saturate(200%) !important;
    -webkit-backdrop-filter: blur(32px) saturate(200%) !important;
    box-shadow: 0 32px 80px -12px rgba(15, 23, 42, 0.2), 0 0 0 1px rgba(0, 128, 96, 0.25), inset 0 1px 1px 0 rgba(255, 255, 255, 1) !important;
    z-index: 10002 !important;
}

/* Cart Expansion State: Header Box pulls down smoothly just like Mega Menu & Search */
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed),
.dakhl-header-box:not(.is-cart-dismissed):has(.dakhl-cart-wrapper:hover) {
    height: 550px !important;
    max-height: 550px !important;
    border-radius: 24px !important;
    background: rgba(255, 255, 255, 0.98) !important;
    backdrop-filter: blur(32px) saturate(200%) !important;
    -webkit-backdrop-filter: blur(32px) saturate(200%) !important;
    box-shadow: 0 32px 80px -12px rgba(15, 23, 42, 0.2), 0 0 0 1px rgba(0, 128, 96, 0.25), inset 0 1px 1px 0 rgba(255, 255, 255, 1) !important;
    z-index: 10002 !important;
}

.dakhl-header-wrapper.scrolled .dakhl-header-box.is-cart-open:not(.is-cart-dismissed),
.dakhl-header-wrapper.scrolled .dakhl-header-box:not(.is-cart-dismissed):has(.dakhl-cart-wrapper:hover) {
    height: 520px !important;
    max-height: 520px !important;
}

/* Explicit Dismissal States (When Close button is clicked) */
.dakhl-header-box.is-cart-dismissed:not(.is-search-open):not(.is-mega-open),
.dakhl-header-box.is-search-dismissed:not(.is-cart-open):not(.is-mega-open) {
    height: 82px !important;
    max-height: 82px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-box.is-cart-dismissed:not(.is-search-open):not(.is-mega-open),
.dakhl-header-wrapper.scrolled .dakhl-header-box.is-search-dismissed:not(.is-cart-open):not(.is-mega-open) {
    height: 56px !important;
    max-height: 56px !important;
}

/* Smart Compact Dynamic Island Morph on Scroll */
.dakhl-header-wrapper.scrolled {
    padding: 5px 0 !important;
}
.dakhl-header-wrapper.scrolled .dakhl-container {
    width: 90% !important;
    max-width: 1460px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-box:not(.is-mega-open):not(.is-search-open):not(.is-cart-open),
.dakhl-header-wrapper.is-sticky.scrolled .dakhl-header-box:not(.is-mega-open):not(.is-search-open):not(.is-cart-open) {
    height: 56px !important;
    min-height: 56px !important;
    max-height: 56px !important;
    padding: 0 16px !important;
    border-radius: 60px !important;
    background: rgba(255, 255, 255, 0.94) !important;
    backdrop-filter: blur(36px) saturate(220%) !important;
    -webkit-backdrop-filter: blur(36px) saturate(220%) !important;
    box-shadow: 0 18px 45px -8px rgba(15, 23, 42, 0.16), 0 0 0 1.5px rgba(0, 128, 96, 0.22), inset 0 1px 1.5px 0 rgba(255, 255, 255, 1) !important;
    border-color: rgba(255, 255, 255, 0.95) !important;
    gap: 10px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-box::after {
    left: 20% !important;
    right: 20% !important;
    height: 1.5px !important;
    opacity: 0.85 !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-brand,
.dakhl-header-wrapper.scrolled .dakhl-header-utilities,
.dakhl-header-wrapper.scrolled .dakhl-header-nav-wrap {
    height: 56px !important;
    transition: height 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
}
.dakhl-header-wrapper.scrolled .dakhl-logo-img {
    max-height: 30px !important;
    transition: max-height 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
}
.dakhl-header-wrapper.scrolled .dakhl-logo-badge {
    width: 32px !important;
    height: 32px !important;
    font-size: 16px !important;
    border-radius: 10px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-logo-text {
    font-size: 17px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-nav-wrap {
    gap: 8px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-nav-wrap .dakhl-main-menu-list {
    gap: 4px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-nav-wrap .dakhl-main-menu-list > li > a:not(.dakhl-category-trigger-btn) {
    font-size: 12.5px !important;
    padding: 6px 10px !important;
    border-radius: 50px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-category-trigger-btn,
.dakhl-header-wrapper.scrolled .dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-cat-btn-item > a {
    height: 36px !important;
    padding: 0 12px !important;
    border-radius: 50px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-post-tracking-item > a,
.dakhl-header-wrapper.scrolled .dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-menu-tracking-link {
    height: 32px !important;
    padding: 0 11px 0 6px !important;
    gap: 6px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-trk-menu-logo-box {
    width: 22px !important;
    height: 22px !important;
    min-width: 22px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-trk-menu-title {
    font-size: 12px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-category-trigger-btn svg {
    width: 14px !important;
    height: 14px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-search-area {
    width: 36px !important;
    height: 36px !important;
    border-radius: 50% !important;
    transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1) !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-search-area svg {
    width: 16px !important;
    height: 16px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-divider {
    height: 18px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-user-btn {
    height: 36px !important;
    padding: 0 11px !important;
    font-size: 12px !important;
    border-radius: 50px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-user-btn .dakhl-user-icon svg {
    width: 15px !important;
    height: 15px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-cart-btn-pill {
    height: 36px !important;
    padding: 0 12px 0 10px !important;
    font-size: 12px !important;
    border-radius: 50px !important;
    gap: 6px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-cart-btn-pill svg {
    width: 16px !important;
    height: 16px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-cart-btn-pill .dakhl-cart-badge {
    top: -4px !important;
    left: -6px !important;
    min-width: 15px !important;
    height: 15px !important;
    font-size: 9px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-action-circle {
    width: 36px !important;
    height: 36px !important;
}
.dakhl-header-wrapper.scrolled .dakhl-action-circle svg {
    width: 16px !important;
    height: 16px !important;
}

/* 1. Right: Brand Logo */
.dakhl-header-brand {
    flex-shrink: 0 !important;
    display: flex !important;
    align-items: center !important;
    height: 82px !important;
}
.dakhl-header-brand .dakhl-logo-link {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    text-decoration: none !important;
}
.dakhl-header-brand .dakhl-logo-img {
    max-height: 48px !important;
    width: auto !important;
    object-fit: contain !important;
    display: block !important;
}
.dakhl-header-brand .dakhl-logo-box {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
}
.dakhl-header-brand .dakhl-logo-badge {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 44px !important;
    height: 44px !important;
    border-radius: 14px !important;
    background: var(--dakhl-mega-accent, #008060) !important;
    color: #ffffff !important;
    font-weight: 800 !important;
    font-size: 22px !important;
}
.dakhl-header-brand .dakhl-logo-text {
    font-size: 22px !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    letter-spacing: -0.5px !important;
    white-space: nowrap !important;
}

/* 2. Center: Navigation */
.dakhl-header-nav-wrap {
    flex: 0 1 auto !important;
    min-width: 0 !important;
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    height: 82px !important;
    overflow: visible !important;
    position: static !important;
}
.dakhl-header-wrapper,
.dakhl-header-wrapper .dakhl-container,
.dakhl-header-box,
.dakhl-header-nav-wrap .dakhl-primary-nav,
.dakhl-header-nav-wrap .dakhl-main-menu-list {
    overflow: visible !important;
}
.dakhl-header-nav-wrap .dakhl-primary-nav,
.dakhl-header-nav-wrap .dakhl-main-menu-list {
    position: static !important;
}
.dakhl-header-nav-wrap .dakhl-primary-nav {
    display: flex !important;
    align-items: center !important;
    flex-shrink: 0 !important;
    width: auto !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list {
    display: flex !important;
    flex-direction: row !important;
    flex-wrap: nowrap !important;
    align-items: center !important;
    gap: 6px !important;
    margin: 0 !important;
    padding: 0 !important;
    list-style: none !important;
    position: static !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li {
    flex-shrink: 0 !important;
    position: static !important;
    list-style: none !important;
    margin: 0 !important;
    padding: 0 !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) {
    position: relative !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a {
    position: relative !important;
    z-index: 2 !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 7px !important;
    padding: 10px 14px !important;
    font-size: 14px !important;
    font-weight: 600 !important;
    color: #334155 !important;
    text-decoration: none !important;
    border-radius: 14px !important;
    white-space: nowrap !important;
    transition: color 0.2s ease, transform 0.2s ease !important;
    line-height: 1.4 !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a:hover {
    color: var(--dakhl-menu-accent, #008060) !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.current-menu-item > a,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.current_page_item > a {
    color: var(--dakhl-menu-accent, #008060) !important;
}

/* Category Button Item */
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-cat-btn-item > a,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-category-trigger-btn {
    background: linear-gradient(135deg, var(--dakhl-cat-btn-start) 0%, var(--dakhl-cat-btn-end) 100%) !important;
    color: var(--dakhl-cat-btn-color) !important;
    border-radius: 16px !important;
    font-weight: 700 !important;
    font-size: 14px !important;
    padding: 0 18px !important;
    height: 48px !important;
    display: inline-flex !important;
    align-items: center !important;
    box-shadow: 0 4px 16px var(--dakhl-cat-btn-shadow) !important;
    transition: all 0.25s ease !important;
    border: none !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-cat-btn-item > a:hover,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-category-trigger-btn:hover {
    background: linear-gradient(135deg, var(--dakhl-cat-btn-hover-start) 0%, var(--dakhl-cat-btn-hover-end) 100%) !important;
    color: var(--dakhl-cat-btn-color) !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 6px 20px var(--dakhl-cat-btn-shadow-hover) !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-cat-btn-item > a .dakhl-menu-title-text,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-category-trigger-btn .dakhl-menu-title-text,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-cat-btn-item > a .dakhl-menu-icon-wrap,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-category-trigger-btn .dakhl-menu-icon-wrap,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-cat-btn-item > a svg,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-category-trigger-btn svg,
.dakhl-header-nav-wrap .dakhl-category-trigger-btn svg path,
.dakhl-header-nav-wrap .dakhl-category-trigger-btn svg rect,
.dakhl-header-nav-wrap .dakhl-category-trigger-btn svg circle,
.dakhl-header-nav-wrap .dakhl-category-trigger-btn svg g,
.dakhl-header-nav-wrap .dakhl-category-trigger-btn .dakhl-menu-chevron-wrap {
    color: var(--dakhl-cat-btn-color) !important;
    fill: currentColor !important;
}

/* ==========================================================================
   POST TRACKING SLEEK CAPSULE BUTTON (DESKTOP ONLY)
   ========================================================================== */
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-post-tracking-item {
    display: inline-flex !important;
    align-items: center !important;
}

.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-post-tracking-item > a,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-menu-tracking-link {
    background: linear-gradient(135deg, #fffdf2 0%, #fef3c7 100%) !important;
    border: 1px solid #fde047 !important;
    border-radius: 50px !important;
    padding: 0 13px 0 7px !important;
    height: 38px !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 7px !important;
    box-shadow: 0 2px 6px rgba(234, 179, 8, 0.12) !important;
    transition: all 0.22s ease !important;
    text-decoration: none !important;
    position: relative !important;
}

.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-post-tracking-item > a:hover,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-menu-tracking-link:hover {
    background: linear-gradient(135deg, #fef9c3 0%, #fde68a 100%) !important;
    border-color: #facc15 !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 4px 12px rgba(202, 138, 4, 0.22) !important;
}

/* Post Logo Circle Box */
.dakhl-trk-menu-logo-box {
    width: 25px !important;
    height: 25px !important;
    min-width: 25px !important;
    background: #ffffff !important;
    border-radius: 50% !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    box-shadow: 0 1px 4px rgba(8, 49, 125, 0.12) !important;
    flex-shrink: 0 !important;
    transition: transform 0.25s ease !important;
    padding: 2.5px !important;
}

.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-post-tracking-item > a:hover .dakhl-trk-menu-logo-box,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-menu-tracking-link:hover .dakhl-trk-menu-logo-box {
    transform: scale(1.08) !important;
}

.dakhl-trk-menu-logo {
    width: 100% !important;
    height: 100% !important;
    object-fit: contain !important;
    display: block !important;
}

.dakhl-trk-menu-title {
    font-size: 13px !important;
    font-weight: 700 !important;
    color: #08317d !important;
    white-space: nowrap !important;
    line-height: 1 !important;
    transition: color 0.2s ease !important;
}

.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-menu-post-tracking-item > a:hover .dakhl-trk-menu-title,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-menu-tracking-link:hover .dakhl-trk-menu-title {
    color: #041f54 !important;
}

/* Standard Sub-Menu Dropdowns (Strictly Click-Only, Never On Hover) */
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) {
    position: relative !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) > .sub-menu {
    position: absolute !important;
    top: calc(100% + 12px) !important;
    right: 0 !important;
    min-width: 210px !important;
    background: #ffffff !important;
    border: 1px solid rgba(226, 232, 240, 0.9) !important;
    border-radius: 16px !important;
    box-shadow: 0 16px 36px -4px rgba(15, 23, 42, 0.12), 0 2px 8px rgba(15, 23, 42, 0.04) !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    transform-origin: top right !important;
    transform: translateY(8px) !important;
    transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
    z-index: 1010 !important;
    padding: 8px !important;
    margin: 0 !important;
    list-style: none !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) > .sub-menu::before {
    content: "" !important;
    position: absolute !important;
    top: -16px !important;
    left: 0 !important;
    right: 0 !important;
    height: 16px !important;
    background: transparent !important;
}

/* Standard Sub-Menu Dropdowns - Smooth Hover & Touch Support */
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) > .sub-menu,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item):not(.mega-menu) > .sub-menu {
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    transform: translateY(8px) !important;
    transition: opacity 0.22s cubic-bezier(0.16, 1, 0.3, 1), transform 0.22s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.22s !important;
    display: block !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu):hover > .sub-menu,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item):not(.mega-menu):hover > .sub-menu,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu):focus-within > .sub-menu,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item):not(.mega-menu):focus-within > .sub-menu,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu).is-clicked > .sub-menu,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item):not(.mega-menu).is-clicked > .sub-menu {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    transform: translateY(0) !important;
}

/* Deep Level Nested Submenus on Hover (Standard Non-Mega Menus ONLY) */
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) .sub-menu li {
    position: relative !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) .sub-menu .sub-menu {
    position: absolute !important;
    top: -8px !important;
    right: calc(100% + 8px) !important;
    min-width: 200px !important;
    background: #ffffff !important;
    border: 1px solid rgba(226, 232, 240, 0.9) !important;
    border-radius: 14px !important;
    box-shadow: 0 16px 36px -4px rgba(15, 23, 42, 0.12), 0 2px 8px rgba(15, 23, 42, 0.04) !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    transform: translateX(8px) !important;
    transition: opacity 0.2s ease, transform 0.2s ease, visibility 0.2s !important;
    padding: 8px !important;
    margin: 0 !important;
    list-style: none !important;
    z-index: 1020 !important;
    display: block !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) .sub-menu .sub-menu::before {
    content: "" !important;
    position: absolute !important;
    top: 0 !important;
    right: -12px !important;
    width: 12px !important;
    height: 100% !important;
    background: transparent !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) .sub-menu li:hover > .sub-menu {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    transform: translateX(0) !important;
}

/* Sub-menu items visibility & typography */
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) .sub-menu > li,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu).is-clicked .sub-menu > li {
    list-style: none !important;
    margin: 0 0 2px 0 !important;
    padding: 0 !important;
    position: relative !important;
    opacity: 1 !important;
    transform: none !important;
    visibility: visible !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) .sub-menu > li > a {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding: 9px 14px !important;
    color: #334155 !important;
    font-size: 13.5px !important;
    font-weight: 500 !important;
    border-radius: 10px !important;
    background: transparent !important;
    text-decoration: none !important;
    transition: all 0.15s ease !important;
    white-space: nowrap !important;
    opacity: 1 !important;
    visibility: visible !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:not(.dakhl-mega-menu-item):not(.mega-menu) .sub-menu > li > a:hover {
    background: #f8fafc !important;
    color: var(--dakhl-menu-accent, #008060) !important;
    padding-right: 17px !important;
}

/* Chevron / Arrow rotation on hover and click - ONLY the chevron arrow rotates, NEVER the menu item icon */
.dakhl-header-nav-wrap .dakhl-main-menu-list li.menu-item-has-children > a::after,
.dakhl-header-nav-wrap .dakhl-main-menu-list li.dakhl-mega-menu-item > a::after {
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.menu-item-has-children:hover > a::after,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.menu-item-has-children.is-clicked > a::after,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-mega-menu-item:hover > a::after,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-mega-menu-item.is-clicked > a::after,
.dakhl-header-box.is-mega-open .dakhl-main-menu-list > li.dakhl-mega-menu-item > a::after,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:hover .dakhl-menu-chevron-wrap,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.is-clicked .dakhl-menu-chevron-wrap,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:hover > a svg.dakhl-chevron-icon,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.is-clicked > a svg.dakhl-chevron-icon {
    transform: rotate(180deg) !important;
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
}

/* Strictly ensure menu item icons (category, shopping bag, phone, note, home, etc.) NEVER rotate */
.dakhl-header-nav-wrap .dakhl-main-menu-list .dakhl-menu-icon-wrap,
.dakhl-header-nav-wrap .dakhl-main-menu-list .dakhl-menu-icon-wrap svg,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:hover .dakhl-menu-icon-wrap,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li:hover .dakhl-menu-icon-wrap svg,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.is-clicked .dakhl-menu-icon-wrap,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.is-clicked .dakhl-menu-icon-wrap svg,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-mega-menu-item:hover .dakhl-menu-icon-wrap,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-mega-menu-item:hover .dakhl-menu-icon-wrap svg,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-category-trigger-btn:hover .dakhl-menu-icon-wrap,
.dakhl-header-nav-wrap .dakhl-main-menu-list > li > a.dakhl-category-trigger-btn:hover .dakhl-menu-icon-wrap svg,
.dakhl-header-nav-wrap .dakhl-category-trigger-btn svg:not(.dakhl-chevron-icon) {
    transform: none !important;
    transition: none !important;
}

/* Tabbed Mega Menu Integrated INSIDE Header Box */
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-mega-menu-item {
    position: static !important;
    height: 100% !important;
    display: flex !important;
    align-items: center !important;
}
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container {
    position: absolute !important;
    top: 82px !important;
    left: 0 !important;
    right: 0 !important;
    width: 100% !important;
    max-width: none !important;
    min-width: 100% !important;
    box-sizing: border-box !important;
    height: calc(100% - 82px) !important;
    margin: 0 !important;
    padding: 0 !important;
    border-top: 1px solid rgba(226, 232, 240, 0.85) !important;
    border-bottom-left-radius: 24px !important;
    border-bottom-right-radius: 24px !important;
    border-top-left-radius: 0 !important;
    border-top-right-radius: 0 !important;
    border-left: none !important;
    border-right: none !important;
    border-bottom: none !important;
    background: transparent !important;
    box-shadow: none !important;
    display: flex !important;
    flex-direction: row !important;
    overflow: hidden !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    z-index: 100 !important;
    animation: none !important;
    transform: none !important;
    transition: opacity 0.22s ease, visibility 0.22s !important;
    overscroll-behavior: contain !important;
    overscroll-behavior-y: contain !important;
}

/* Invisible hover bridge only active when menu is open */
.dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container::before {
    content: "" !important;
    position: absolute !important;
    top: -16px !important;
    left: 0 !important;
    right: 0 !important;
    height: 16px !important;
    background: transparent !important;
    pointer-events: none !important;
    z-index: 99 !important;
}
.dakhl-header-box.is-mega-open .dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container::before,
.dakhl-header-box:has(.dakhl-main-menu-list > li.dakhl-mega-menu-item > a:hover) .dakhl-header-nav-wrap .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container::before {
    pointer-events: auto !important;
}

.dakhl-header-box:has(.dakhl-main-menu-list > li.dakhl-mega-menu-item > a:hover) .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container,
.dakhl-header-box.is-mega-open:has(.dakhl-mega-menu-container:hover) .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container,
.dakhl-header-box:has(.dakhl-mega-menu-item.is-clicked) .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container,
.dakhl-header-box.is-mega-open .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    animation: none !important;
    transform: none !important;
    transition: opacity 0.28s 0.1s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.28s !important;
}

/* Strictly disable pointer events and hide container when closed */
.dakhl-header-box:not(.is-mega-open):not(:has(.dakhl-main-menu-list > li.dakhl-mega-menu-item > a:hover)):not(:has(.dakhl-mega-menu-item.is-clicked)) .dakhl-mega-menu-container,
.dakhl-header-box:not(.is-mega-open):not(:has(.dakhl-main-menu-list > li.dakhl-mega-menu-item > a:hover)):not(:has(.dakhl-mega-menu-item.is-clicked)) .dakhl-mega-menu-container * {
    pointer-events: none !important;
    visibility: hidden !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-sidebar-wrap {
    border-bottom-right-radius: 24px !important;
    flex-shrink: 0 !important;
    width: 280px !important;
    min-width: 280px !important;
    background: #f8fafc !important;
    border-left: 1px solid rgba(226, 232, 240, 0.85) !important;
    padding: 14px !important;
    box-sizing: border-box !important;
    overflow-y: auto !important;
    overscroll-behavior: contain !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-global-banner {
    position: relative !important;
    top: 0 !important;
    bottom: 0 !important;
    margin: 0 !important;
    border-bottom-left-radius: 24px !important;
    border-top-left-radius: 0 !important;
    border-top-right-radius: 0 !important;
    border-bottom-right-radius: 0 !important;
    flex-shrink: 0 !important;
    width: 320px !important;
    min-width: 320px !important;
    max-width: 320px !important;
    height: 100% !important;
    min-height: 100% !important;
    align-self: stretch !important;
    box-sizing: border-box !important;
    overflow: hidden !important;
}
body:not(.rtl) .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-global-banner {
    border-bottom-left-radius: 0 !important;
    border-bottom-right-radius: 24px !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-global-banner.is-image-banner,
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-global-banner.is-image-banner .dakhl-mega-menu-image-link,
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-global-banner.is-image-banner img.dakhl-mega-banner-img {
    border-bottom-left-radius: 24px !important;
    border-top-left-radius: 0 !important;
    border-top-right-radius: 0 !important;
    border-bottom-right-radius: 0 !important;
}
body:not(.rtl) .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-global-banner.is-image-banner,
body:not(.rtl) .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-global-banner.is-image-banner .dakhl-mega-menu-image-link,
body:not(.rtl) .dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-global-banner.is-image-banner img.dakhl-mega-banner-img {
    border-bottom-left-radius: 0 !important;
    border-bottom-right-radius: 24px !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panels-wrap {
    flex: 1 1 auto !important;
    min-width: 0 !important;
    height: 100% !important;
    position: relative !important;
    background: #ffffff !important;
    border-left: 1px solid rgba(226, 232, 240, 0.9) !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel {
    position: absolute !important;
    inset: 0 !important;
    width: 100% !important;
    height: 100% !important;
    background: #ffffff !important;
    display: none !important;
    grid-template-columns: repeat(3, minmax(200px, 1fr)) !important;
    gap: 16px 18px !important;
    align-content: start !important;
    padding: 20px 22px !important;
    box-sizing: border-box !important;
    overflow-y: auto !important;
    overscroll-behavior: contain !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    z-index: 2 !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel.is-active {
    display: grid !important;
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    z-index: 10 !important;
}

/* Distinct, Elegant Bento Card for Subcategory Group (Depth 2 Li) */
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel > li,
.dakhl-mega-col-card {
    background: #f8fafc !important;
    border: 1.5px solid #cbd5e1 !important;
    border-radius: 18px !important;
    padding: 16px 18px !important;
    box-sizing: border-box !important;
    display: flex !important;
    flex-direction: column !important;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03) !important;
    position: relative !important;
    list-style: none !important;
    margin: 0 !important;
    opacity: 1 !important;
    visibility: visible !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel > li:hover,
.dakhl-mega-col-card:hover {
    background: #ffffff !important;
    border-color: var(--dakhl-mega-accent) !important;
    box-shadow: 0 10px 24px -4px var(--dakhl-mega-accent-shadow), 0 2px 6px -1px rgba(15, 23, 42, 0.04) !important;
    transform: translateY(-2px) !important;
}

/* Bento Card Header (Parent Subcategory Title Link) */
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel > li > a,
.dakhl-mega-col-title {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding: 0 0 10px 0 !important;
    margin-bottom: 8px !important;
    border-bottom: 1.5px solid #e2e8f0 !important;
    border-right: none !important;
    border-left: none !important;
    border-top: none !important;
    text-decoration: none !important;
    transition: all 0.2s ease !important;
    white-space: nowrap !important;
    cursor: pointer !important;
    background: transparent !important;
    box-shadow: none !important;
}
.dakhl-mega-col-title-wrap {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
}
.dakhl-mega-col-badge {
    width: 4px !important;
    height: 16px !important;
    border-radius: 3px !important;
    background: linear-gradient(180deg, var(--dakhl-mega-accent) 0%, var(--dakhl-mega-accent-light) 100%) !important;
    flex-shrink: 0 !important;
    box-shadow: 0 2px 6px var(--dakhl-cat-btn-shadow) !important;
}
.dakhl-mega-col-title-text {
    font-size: 13.5px !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), sans-serif !important;
    transition: color 0.2s ease !important;
    line-height: 1.3 !important;
}
.dakhl-mega-col-arrow {
    width: 14px !important;
    height: 14px !important;
    stroke: #94a3b8 !important;
    stroke-width: 2.2 !important;
    transition: all 0.22s ease !important;
    flex-shrink: 0 !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel > li:hover .dakhl-mega-col-title-text,
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel > li > a:hover .dakhl-mega-col-title-text {
    color: var(--dakhl-mega-accent) !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel > li:hover .dakhl-mega-col-arrow,
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel > li > a:hover .dakhl-mega-col-arrow {
    stroke: var(--dakhl-mega-accent) !important;
    transform: translateX(-3px) !important;
}
.dakhl-mega-col-circle-btn {
    display: none !important;
}

/* Bento Card Sub-items List (Depth 3 Ul) - Clean & Airy */
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel .sub-menu,
.dakhl-main-menu-list > li.dakhl-mega-menu-item .dakhl-mega-menu-panel .sub-menu {
    position: static !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 2px !important;
    box-shadow: none !important;
    border: none !important;
    background: transparent !important;
    padding: 0 !important;
    margin: 0 !important;
    list-style: none !important;
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    transform: none !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel .sub-menu > li {
    margin: 0 !important;
    padding: 0 !important;
    list-style: none !important;
}

/* Bento Card Sub-item Link (Depth 3 A) - Clean Minimal Typography */
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel .sub-menu > li > a,
.dakhl-mega-sub-link {
    display: flex !important;
    align-items: center !important;
    justify-content: flex-start !important;
    gap: 8px !important;
    padding: 6px 8px !important;
    border-radius: 8px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #475569 !important;
    background: transparent !important;
    border: none !important;
    box-shadow: none !important;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
    text-decoration: none !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), sans-serif !important;
    box-sizing: border-box !important;
}
.dakhl-mega-sub-dot {
    width: 4px !important;
    height: 4px !important;
    border-radius: 50% !important;
    background: #cbd5e1 !important;
    flex-shrink: 0 !important;
    transition: all 0.2s ease !important;
}
.dakhl-mega-sub-arrow {
    display: none !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel .sub-menu > li > a:hover,
.dakhl-mega-sub-link:hover {
    background: var(--dakhl-mega-accent-bg) !important;
    color: var(--dakhl-mega-accent) !important;
    font-weight: 700 !important;
    transform: translateX(-3px) !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-panel .sub-menu > li > a:hover .dakhl-mega-sub-dot,
.dakhl-mega-sub-link:hover .dakhl-mega-sub-dot {
    background: var(--dakhl-mega-accent) !important;
    transform: scale(1.5) !important;
    box-shadow: 0 0 6px var(--dakhl-cat-btn-shadow) !important;
}

/* Tabbed Mega Menu Category Cards (Matches Reference Design) */
.dakhl-mega-menu-tabs-list {
    list-style: none !important;
    padding: 0 !important;
    margin: 0 !important;
    width: 100% !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 8px !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab {
    position: static !important;
    display: block !important;
    width: 100% !important;
    background: transparent !important;
    border: none !important;
    margin: 0 !important;
    padding: 0 !important;
    list-style: none !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab > a,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab > a,
.dakhl-mega-tab-link {
    position: relative !important;
    z-index: 10 !important;
    width: 100% !important;
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    padding: 10px 14px !important;
    background: #ffffff !important;
    border: 1.5px solid #e2e8f0 !important;
    border-radius: 16px !important;
    transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
    text-decoration: none !important;
    cursor: pointer !important;
    box-sizing: border-box !important;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03) !important;
    transform: none !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:hover > a,
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab.is-active > a,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:hover > a,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab.is-active > a {
    background: #ffffff !important;
    border-color: var(--dakhl-mega-accent) !important;
    box-shadow: 0 6px 20px -3px var(--dakhl-mega-accent-shadow), 0 2px 6px -1px rgba(15, 23, 42, 0.04) !important;
    transform: translateX(-3px) !important;
}
.dakhl-mega-tab-thumb {
    width: 44px !important;
    height: 44px !important;
    min-width: 44px !important;
    border-radius: 12px !important;
    overflow: hidden !important;
    background: #f1f5f9 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    flex-shrink: 0 !important;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.06), inset 0 0 0 1px rgba(0, 0, 0, 0.04) !important;
}
.dakhl-mega-tab-thumb img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    display: block !important;
    border-radius: 12px !important;
}
.dakhl-mega-tab-details {
    display: flex !important;
    flex-direction: column !important;
    flex: 1 1 auto !important;
    min-width: 0 !important;
    text-align: right !important;
    gap: 3px !important;
}
.dakhl-mega-tab-title {
    font-size: 13.5px !important;
    font-weight: 800 !important;
    color: #1e293b !important;
    line-height: 1.35 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    transition: color 0.2s ease !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), sans-serif !important;
}
.dakhl-mega-tab-count {
    font-size: 11.5px !important;
    font-weight: 600 !important;
    color: #94a3b8 !important;
    line-height: 1.2 !important;
    transition: color 0.2s ease !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), sans-serif !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:hover .dakhl-mega-tab-title,
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab.is-active .dakhl-mega-tab-title,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:hover .dakhl-mega-tab-title,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab.is-active .dakhl-mega-tab-title {
    color: var(--dakhl-mega-accent) !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:hover .dakhl-mega-tab-count,
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab.is-active .dakhl-mega-tab-count,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:hover .dakhl-mega-tab-count,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab.is-active .dakhl-mega-tab-count {
    color: var(--dakhl-mega-accent) !important;
    opacity: 0.85 !important;
}
.dakhl-mega-tab-arrow {
    width: 16px !important;
    height: 16px !important;
    min-width: 16px !important;
    stroke: #94a3b8 !important;
    margin-right: auto !important;
    margin-left: 2px !important;
    flex-shrink: 0 !important;
    transition: transform 0.22s ease, stroke 0.22s ease !important;
}
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:hover .dakhl-mega-tab-arrow,
.dakhl-main-menu-list > li.dakhl-mega-menu-item > .sub-menu.dakhl-mega-menu-container .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab.is-active .dakhl-mega-tab-arrow,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:hover .dakhl-mega-tab-arrow,
.dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab.is-active .dakhl-mega-tab-arrow {
    stroke: var(--dakhl-mega-accent) !important;
    transform: translateX(-4px) !important;
}

/* ==========================================================================
   Full-Width Creative Search Expanded Panel (Integrated inside Header Box)
   ========================================================================== */
.dakhl-header-search-expanded-panel {
    position: absolute !important;
    top: 82px !important;
    left: 0 !important;
    right: 0 !important;
    width: 100% !important;
    height: calc(100% - 82px) !important;
    background: transparent !important;
    border-top: 1px solid rgba(226, 232, 240, 0.85) !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    transition: opacity 0.25s ease, visibility 0.25s !important;
    border-bottom-left-radius: 24px !important;
    border-bottom-right-radius: 24px !important;
    z-index: 100 !important;
}

.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-header-search-expanded-panel,
.dakhl-header-box:not(.is-search-dismissed):has(.dakhl-header-search-area.is-expanded) .dakhl-header-search-expanded-panel {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    transition: opacity 0.3s 0.08s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.3s !important;
}

.dakhl-header-box.is-search-dismissed .dakhl-header-search-expanded-panel {
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    display: none !important;
    transition: none !important;
}

/* Master Search Input Bar inside Expanded Panel */
.dakhl-search-panel-top-bar {
    display: flex !important;
    align-items: center !important;
    gap: 16px !important;
    padding: 16px 28px 12px 28px !important;
    background: rgba(255, 255, 255, 0.95) !important;
    border-bottom: 1px solid rgba(226, 232, 240, 0.8) !important;
    box-sizing: border-box !important;
    flex-shrink: 0 !important;
}
.dakhl-search-panel-input-box {
    flex: 1 1 auto !important;
    display: flex !important;
    align-items: center !important;
    height: 48px !important;
    background: #f8fafc !important;
    border: 1.5px solid #e2e8f0 !important;
    border-radius: 50px !important;
    padding: 0 16px !important;
    box-shadow: inset 0 2px 4px rgba(15, 23, 42, 0.02) !important;
    transition: all 0.25s ease !important;
}
.dakhl-search-panel-input-box:focus-within {
    background: #ffffff !important;
    border-color: var(--dakhl-mega-accent, #008060) !important;
    box-shadow: 0 0 0 4px var(--dakhl-mega-accent-bg, rgba(0, 128, 96, 0.12)), 0 4px 16px -2px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.1)) !important;
}
.dakhl-search-panel-search-icon {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    margin-left: 10px !important;
    flex-shrink: 0 !important;
}
.dakhl-search-panel-search-icon svg {
    width: 20px !important;
    height: 20px !important;
    stroke: var(--dakhl-mega-accent, #008060) !important;
    stroke-width: 2.2 !important;
}
.dakhl-search-panel-field {
    border: none !important;
    background: transparent !important;
    outline: none !important;
    box-shadow: none !important;
    width: 100% !important;
    font-size: 14.5px !important;
    font-weight: 500 !important;
    color: #0f172a !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    padding: 0 !important;
    line-height: 48px !important;
}
.dakhl-search-panel-field::placeholder,
.dakhl-search-panel-field::-webkit-input-placeholder,
.dakhl-search-panel-field::-moz-placeholder,
.dakhl-search-panel-field:-ms-input-placeholder {
    color: #94a3b8 !important;
    font-size: 13.5px !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-search-panel-clear-btn {
    display: none;
    align-items: center !important;
    justify-content: center !important;
    width: 26px !important;
    height: 26px !important;
    border-radius: 50% !important;
    background: #e2e8f0 !important;
    color: #64748b !important;
    border: none !important;
    cursor: pointer !important;
    flex-shrink: 0 !important;
    margin-right: 6px !important;
    padding: 0 !important;
    transition: all 0.2s ease !important;
}
.dakhl-search-panel-clear-btn:hover {
    background: #cbd5e1 !important;
    color: #0f172a !important;
}
.dakhl-search-panel-close-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 7px !important;
    height: 44px !important;
    padding: 0 18px !important;
    border-radius: 50px !important;
    background: #f1f5f9 !important;
    border: 1px solid #e2e8f0 !important;
    color: #475569 !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    cursor: pointer !important;
    flex-shrink: 0 !important;
    transition: all 0.2s ease !important;
}
.dakhl-search-panel-close-btn:hover {
    background: #fee2e2 !important;
    color: #ef4444 !important;
    border-color: #fca5a5 !important;
}

/* Mutual Exclusion: Default Discovery vs Live AJAX Results */
.dakhl-header-search-expanded-panel .dakhl-search-default-view {
    display: block !important;
}
.dakhl-header-search-expanded-panel .dakhl-search-live-view {
    display: none !important;
}
.dakhl-header-search-expanded-panel.has-live-query .dakhl-search-default-view {
    display: none !important;
}
.dakhl-header-search-expanded-panel.has-live-query .dakhl-search-live-view {
    display: flex !important;
}

.dakhl-search-panel-container {
    flex: 1 1 auto !important;
    overflow-y: visible !important;
    overflow-x: visible !important;
    padding: 16px 30px 24px 30px !important;
    box-sizing: border-box !important;
    overscroll-behavior: contain !important;
}
.dakhl-header-search-expanded-panel.has-live-query .dakhl-search-panel-container {
    overflow-y: auto !important;
}
.dakhl-search-panel-container::-webkit-scrollbar {
    width: 6px !important;
}
.dakhl-search-panel-container::-webkit-scrollbar-thumb {
    background: #cbd5e1 !important;
    border-radius: 10px !important;
}

/* 3-Column Discovery Grid - Perfectly Balanced Height with Overflow Safety */
.dakhl-search-discovery-grid {
    display: grid !important;
    grid-template-columns: 290px 1fr 290px !important;
    gap: 26px !important;
    align-items: start !important;
    min-height: 256px !important;
    height: auto !important;
    max-height: none !important;
    overflow: visible !important;
}

/* Section Headings */
.dakhl-search-sec-heading {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    margin-bottom: 12px !important;
    height: 24px !important;
    box-sizing: border-box !important;
}
.dakhl-search-sec-heading h4 {
    font-size: 13.5px !important;
    font-weight: 700 !important;
    color: #0f172a !important;
    margin: 0 !important;
    letter-spacing: -0.2px !important;
    line-height: 1 !important;
}
.dakhl-search-sec-icon {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}

/* Col 1: Categories (Clean 3-Item Layout) */
.dakhl-search-cats-col {
    display: flex !important;
    flex-direction: column !important;
    min-height: 256px !important;
    height: auto !important;
    max-height: none !important;
    overflow: visible !important;
}
.dakhl-search-cats-grid {
    display: flex !important;
    flex-direction: column !important;
    gap: 10px !important;
    padding: 4px 6px !important;
    margin: -4px -6px !important;
    overflow: visible !important;
}
.dakhl-search-cat-card {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    padding: 10px 14px !important;
    height: 64px !important;
    max-height: 64px !important;
    box-sizing: border-box !important;
    border-radius: 16px !important;
    background: rgba(248, 250, 252, 0.95) !important;
    border: 1px solid rgba(226, 232, 240, 0.85) !important;
    text-decoration: none !important;
    transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03) !important;
}
.dakhl-search-cat-card:hover {
    background: #ffffff !important;
    border-color: var(--dakhl-mega-accent, #008060) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 18px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.12)) !important;
}
.dakhl-search-cat-avatar {
    width: 44px !important;
    height: 44px !important;
    border-radius: 12px !important;
    background: #f1f5f9 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    overflow: hidden !important;
    flex-shrink: 0 !important;
}
.dakhl-search-cat-avatar img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
}
.dakhl-search-cat-info {
    flex-grow: 1 !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 2px !important;
    min-width: 0 !important;
}
.dakhl-search-cat-title {
    font-size: 13px !important;
    font-weight: 700 !important;
    color: #1e293b !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
.dakhl-search-cat-count {
    font-size: 11px !important;
    color: #94a3b8 !important;
    font-weight: 500 !important;
}
.dakhl-search-cat-arrow {
    color: #cbd5e1 !important;
    transition: all 0.2s ease !important;
    flex-shrink: 0 !important;
}
.dakhl-search-cat-card:hover .dakhl-search-cat-arrow {
    color: var(--dakhl-mega-accent, #008060) !important;
    transform: translateX(-3px) !important;
}

/* Col 2: Middle Column (Wide Banner) */
.dakhl-search-center-col,
.dakhl-search-trends-col {
    display: flex !important;
    flex-direction: column !important;
    min-height: 256px !important;
    height: auto !important;
    max-height: none !important;
    min-width: 0 !important;
    overflow: visible !important;
}

/* 1. Wide Promo Banner Card */
.dakhl-search-banner-wide-card {
    position: relative !important;
    width: 100% !important;
    height: 248px !important;
    max-height: 248px !important;
    min-height: 248px !important;
    border-radius: 18px !important;
    overflow: hidden !important;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08) !important;
    border: 1px solid rgba(226, 232, 240, 0.9) !important;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1) !important;
    background: #f8fafc !important;
    box-sizing: border-box !important;
}
.dakhl-search-banner-wide-card:hover {
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 24px rgba(0, 128, 96, 0.16) !important;
    border-color: rgba(0, 128, 96, 0.35) !important;
}
.dakhl-search-banner-wide-link {
    display: block !important;
    width: 100% !important;
    height: 100% !important;
    max-height: 248px !important;
    position: relative !important;
    text-decoration: none !important;
    overflow: hidden !important;
}
.dakhl-search-banner-wide-img {
    width: 100% !important;
    height: 100% !important;
    max-height: 248px !important;
    object-fit: cover !important;
    object-position: center !important;
    display: block !important;
    transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1) !important;
}
.dakhl-search-banner-wide-card:hover .dakhl-search-banner-wide-img {
    transform: scale(1.025) !important;
}
.dakhl-search-banner-wide-glow {
    position: absolute !important;
    inset: 0 !important;
    background: linear-gradient(180deg, transparent 60%, rgba(15, 23, 42, 0.25) 100%) !important;
    pointer-events: none !important;
}

/* Fallback Wide Luxury Promo Card if no banner image */
.dakhl-search-banner-wide-placeholder {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding: 24px 28px !important;
    background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%) !important;
    border-radius: 18px !important;
    border: 1px solid rgba(255, 255, 255, 0.08) !important;
    box-shadow: 0 10px 25px rgba(15, 23, 42, 0.15) !important;
    gap: 16px !important;
    height: 248px !important;
    max-height: 248px !important;
    min-height: 248px !important;
    box-sizing: border-box !important;
}
.dakhl-search-banner-ph-content {
    flex: 1 1 auto !important;
}
.dakhl-search-banner-ph-content .dakhl-promo-badge {
    display: inline-flex !important;
    align-items: center !important;
    padding: 3px 9px !important;
    border-radius: 50px !important;
    background: rgba(0, 128, 96, 0.25) !important;
    border: 1px solid rgba(0, 128, 96, 0.5) !important;
    color: #34d399 !important;
    font-size: 10.5px !important;
    font-weight: 800 !important;
    margin-bottom: 6px !important;
}
.dakhl-search-banner-ph-content .dakhl-promo-head {
    color: #ffffff !important;
    font-size: 15px !important;
    font-weight: 800 !important;
    margin: 0 0 4px 0 !important;
    line-height: 1.4 !important;
}
.dakhl-search-banner-ph-content .dakhl-promo-sub {
    color: #94a3b8 !important;
    font-size: 11.5px !important;
    margin: 0 !important;
    line-height: 1.5 !important;
}
.dakhl-promo-cta-btn {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    padding: 10px 18px !important;
    border-radius: 12px !important;
    background: linear-gradient(135deg, var(--dakhl-cat-btn-start, #008060) 0%, var(--dakhl-cat-btn-end, #00664d) 100%) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    text-decoration: none !important;
    white-space: nowrap !important;
    flex-shrink: 0 !important;
    transition: all 0.22s ease !important;
    box-shadow: var(--dakhl-cat-btn-shadow, 0 4px 14px rgba(0, 128, 96, 0.3)) !important;
}
.dakhl-promo-cta-btn:hover {
    background: linear-gradient(135deg, var(--dakhl-cat-btn-hover-start, #00664d) 0%, var(--dakhl-cat-btn-hover-end, #004d3a) 100%) !important;
    transform: translateY(-2px) !important;
    box-shadow: var(--dakhl-cat-btn-shadow-hover, 0 6px 18px rgba(0, 128, 96, 0.45)) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
}

/* 2. Trending Searches Section (Removed) */
.dakhl-search-trends-section {
    display: none !important;
}
.dakhl-search-trends-section .dakhl-search-sec-heading {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    margin: 0 !important;
    flex-shrink: 0 !important;
    white-space: nowrap !important;
}
.dakhl-search-trends-section .dakhl-search-sec-heading h4 {
    margin: 0 !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    color: #334155 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), sans-serif !important;
}
.dakhl-search-trends-tags {
    display: flex !important;
    align-items: center !important;
    justify-content: flex-end !important;
    gap: 6px !important;
    flex-wrap: nowrap !important;
    overflow-x: auto !important;
}
.dakhl-search-trend-tag {
    display: inline-flex !important;
    align-items: center !important;
    gap: 5px !important;
    padding: 4px 11px !important;
    border-radius: 50px !important;
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    color: #334155 !important;
    font-size: 11.5px !important;
    font-weight: 600 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    text-decoration: none !important;
    white-space: nowrap !important;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1) !important;
    cursor: pointer !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.04) !important;
}
.dakhl-search-trend-tag:hover {
    border-color: var(--dakhl-mega-accent, #008060) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    background: var(--dakhl-mega-accent-bg, #f0fdf4) !important;
    transform: translateY(-1px) !important;
    box-shadow: 0 3px 8px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.15)) !important;
}
.dakhl-trend-flame {
    font-size: 12px !important;
    line-height: 1 !important;
}

/* Col 3: Quick Shortcuts + Recent Searches */
.dakhl-search-shortcuts-col {
    display: flex !important;
    flex-direction: column !important;
    min-height: 256px !important;
    height: auto !important;
    max-height: none !important;
    overflow: visible !important;
}

/* Recent Searches */
.dakhl-recent-searches-section {
    margin-bottom: 2px !important;
}
.dakhl-search-clear-recent-btn {
    margin-inline-start: auto !important;
    background: none !important;
    border: none !important;
    color: #ef4444 !important;
    font-size: 11.5px !important;
    font-weight: 600 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    cursor: pointer !important;
    padding: 2px 6px !important;
    border-radius: 6px !important;
    transition: all 0.2s ease !important;
}
.dakhl-search-clear-recent-btn:hover {
    background: #fee2e2 !important;
}
.dakhl-recent-searches-tags {
    display: flex !important;
    flex-wrap: wrap !important;
    gap: 7px !important;
}
.dakhl-recent-searches-tags a {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    padding: 5px 12px !important;
    border-radius: 50px !important;
    background: #f1f5f9 !important;
    border: 1px solid #e2e8f0 !important;
    color: #475569 !important;
    font-size: 11.5px !important;
    font-weight: 600 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    text-decoration: none !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
}
.dakhl-recent-searches-tags a:hover {
    background: #e2e8f0 !important;
    color: #0f172a !important;
    border-color: #cbd5e1 !important;
}

/* Feature Cards (3 Cards with 10px Gap, exactly matching Col 1 & 2) */
.dakhl-search-feature-cards {
    display: flex !important;
    flex-direction: column !important;
    gap: 10px !important;
    padding: 4px 6px !important;
    margin: -4px -6px !important;
    overflow: visible !important;
}
.dakhl-search-feature-card {
    display: flex !important;
    align-items: center !important;
    gap: 12px !important;
    padding: 10px 14px !important;
    height: 64px !important;
    max-height: 64px !important;
    box-sizing: border-box !important;
    border-radius: 16px !important;
    background: rgba(248, 250, 252, 0.95) !important;
    border: 1px solid rgba(226, 232, 240, 0.85) !important;
    text-decoration: none !important;
    transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.02) !important;
}
.dakhl-search-feature-card:hover {
    background: #ffffff !important;
    transform: translateY(-2px) !important;
}
.dakhl-feature--deals:hover {
    border-color: #ef4444 !important;
    box-shadow: 0 6px 18px rgba(239, 68, 68, 0.16) !important;
}
.dakhl-feature--popular:hover {
    border-color: #f59e0b !important;
    box-shadow: 0 6px 18px rgba(245, 158, 11, 0.16) !important;
}
.dakhl-feature--new:hover {
    border-color: var(--dakhl-mega-accent, #008060) !important;
    box-shadow: 0 6px 18px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.16)) !important;
}
.dakhl-feature-icon-wrap {
    width: 38px !important;
    height: 38px !important;
    border-radius: 12px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    flex-shrink: 0 !important;
}
.dakhl-feature-icon--deals {
    background: #fee2e2 !important;
}
.dakhl-feature-icon--popular {
    background: #fef3c7 !important;
}
.dakhl-feature-icon--new {
    background: #d1fae5 !important;
}
.dakhl-feature-details {
    flex-grow: 1 !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 3px !important;
    min-width: 0 !important;
}
.dakhl-feature-title-row {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 6px !important;
}
.dakhl-feature-title {
    font-size: 13px !important;
    font-weight: 700 !important;
    color: #1e293b !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-feature-badge {
    padding: 2px 7px !important;
    border-radius: 50px !important;
    font-size: 10px !important;
    font-weight: 800 !important;
    line-height: 1 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-feature-badge--red {
    background: #fee2e2 !important;
    color: #dc2626 !important;
}
.dakhl-feature-badge--amber {
    background: #fef3c7 !important;
    color: #d97706 !important;
}
.dakhl-feature-badge--green {
    background: #d1fae5 !important;
    color: #059669 !important;
}
.dakhl-feature-subtitle {
    font-size: 11.5px !important;
    color: #94a3b8 !important;
    font-weight: 500 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
.dakhl-feature-arrow {
    color: #cbd5e1 !important;
    transition: all 0.2s ease !important;
    flex-shrink: 0 !important;
}
.dakhl-search-feature-card:hover .dakhl-feature-arrow {
    color: #0f172a !important;
    transform: translateX(-3px) !important;
}

.dakhl-promo-badge,
.dakhl-promo-head,
.dakhl-promo-sub,
.dakhl-promo-cta-btn {
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}

/* VIEW 2: Live Search Results View */
.dakhl-search-live-view {
    display: flex !important;
    flex-direction: column !important;
    gap: 16px !important;
}
.dakhl-search-live-header {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding-bottom: 12px !important;
    border-bottom: 1px solid #e2e8f0 !important;
}
.dakhl-search-live-meta {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
}
.dakhl-search-live-query-text {
    font-size: 14px !important;
    font-weight: 700 !important;
    color: #0f172a !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-search-live-query-text strong {
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-search-back-to-default-btn {
    background: none !important;
    border: none !important;
    color: #64748b !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    cursor: pointer !important;
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    padding: 4px 8px !important;
    border-radius: 8px !important;
    transition: all 0.2s ease !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-search-back-to-default-btn:hover {
    background: #f1f5f9 !important;
    color: #0f172a !important;
}

/* AJAX Search Product List inside Expanded Panel */
.dakhl-search-live-view .dakhl-ajax-search-list {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)) !important;
    gap: 14px !important;
    padding: 4px 0 !important;
}
.dakhl-search-live-view .dakhl-ajax-search-item {
    display: flex !important;
    align-items: center !important;
    gap: 14px !important;
    padding: 10px 14px !important;
    border-radius: 16px !important;
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    text-decoration: none !important;
    transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1) !important;
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.03) !important;
}
.dakhl-search-live-view .dakhl-ajax-search-item:hover {
    border-color: var(--dakhl-mega-accent, #008060) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 8px 20px -4px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.15)) !important;
}
.dakhl-search-live-view .dakhl-ajax-search-img,
.dakhl-search-live-view .dakhl-ajax-search-img-placeholder {
    width: 54px !important;
    height: 54px !important;
    border-radius: 12px !important;
    object-fit: cover !important;
    flex-shrink: 0 !important;
}
.dakhl-search-live-view .dakhl-ajax-search-info {
    display: flex !important;
    flex-direction: column !important;
    gap: 4px !important;
    min-width: 0 !important;
}
.dakhl-search-live-view .dakhl-ajax-search-title {
    font-size: 13.5px !important;
    font-weight: 700 !important;
    color: #0f172a !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-search-live-view .dakhl-ajax-search-price {
    display: inline-flex !important;
    align-items: baseline !important;
    gap: 4px !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-search-live-view .dakhl-price-val {
    font-size: 13.5px !important;
    font-weight: 800 !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-search-live-view .dakhl-price-toman {
    font-size: 10px !important;
    font-weight: 500 !important;
    color: #64748b !important;
    margin-right: 2px !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-search-live-view .dakhl-price-contact {
    font-size: 12px !important;
    font-weight: 600 !important;
    color: #f59e0b !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-search-live-view .dakhl-ajax-search-empty {
    padding: 30px;
    text-align: center;
    color: #64748b;
    font-size: 14px;
    font-weight: 600;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-search-live-view .dakhl-ajax-search-more-wrap {
    grid-column: 1 / -1 !important;
    display: flex !important;
    justify-content: center !important;
    width: 100% !important;
    margin-top: 14px !important;
}
.dakhl-search-live-view .dakhl-ajax-search-more {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    padding: 10px 24px !important;
    border-radius: 50px !important;
    background: #0f172a !important;
    color: #ffffff !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    text-decoration: none !important;
    transition: all 0.25s ease !important;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.18) !important;
    min-width: 180px !important;
    max-width: 240px !important;
}
.dakhl-search-live-view .dakhl-ajax-search-more:hover {
    background: var(--dakhl-mega-accent, #008060) !important;
    color: #ffffff !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 20px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.28)) !important;
}

/* Panel Footer */
.dakhl-search-panel-footer {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding: 10px 28px !important;
    background: rgba(248, 250, 252, 0.9) !important;
    border-top: 1px solid rgba(226, 232, 240, 0.8) !important;
    box-sizing: border-box !important;
    flex-shrink: 0 !important;
}
.dakhl-search-footer-shortcuts {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    font-size: 12px !important;
    color: #64748b !important;
    font-weight: 500 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-footer-key-hint {
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}
.dakhl-footer-key-hint kbd {
    background: #ffffff !important;
    border: 1px solid #cbd5e1 !important;
    border-radius: 6px !important;
    padding: 2px 6px !important;
    font-size: 10.5px !important;
    font-weight: 700 !important;
    color: #475569 !important;
    box-shadow: 0 1px 2px rgba(0,0,0,0.05) !important;
    font-family: inherit !important;
}
.dakhl-footer-sep {
    color: #cbd5e1 !important;
}
.dakhl-search-close-panel-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    padding: 6px 14px !important;
    border-radius: 8px !important;
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    color: #475569 !important;
    font-size: 12.5px !important;
    font-weight: 700 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
}
.dakhl-search-close-panel-btn:hover {
    background: #fee2e2 !important;
    color: #ef4444 !important;
    border-color: #fca5a5 !important;
}

/* ==========================================================================
   Full-Width Mini Cart Expanded Panel (Integrated inside Header Box)
   ========================================================================== */
.dakhl-header-cart-expanded-panel {
    position: absolute !important;
    top: 82px !important;
    left: 0 !important;
    right: 0 !important;
    width: 100% !important;
    height: calc(100% - 82px) !important;
    background: transparent !important;
    border-top: 1px solid rgba(226, 232, 240, 0.85) !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    transition: opacity 0.25s ease, visibility 0.25s !important;
    border-bottom-left-radius: 24px !important;
    border-bottom-right-radius: 24px !important;
    z-index: 100 !important;
}

.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-header-cart-expanded-panel,
.dakhl-header-box:not(.is-cart-dismissed):has(.dakhl-cart-wrapper:hover) .dakhl-header-cart-expanded-panel {
    opacity: 1 !important;
    visibility: visible !important;
    pointer-events: auto !important;
    transition: opacity 0.3s 0.08s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.3s !important;
}

.dakhl-header-box.is-cart-dismissed .dakhl-header-cart-expanded-panel {
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
    display: none !important;
    transition: none !important;
}

/* Mutual Exclusivity - Never allow mega menu, search, and cart to overlap */
.dakhl-header-box.is-cart-open .sub-menu.dakhl-mega-menu-container,
.dakhl-header-box.is-cart-open .dakhl-header-search-expanded-panel {
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
}

.dakhl-header-box.is-mega-open .dakhl-header-cart-expanded-panel,
.dakhl-header-box.is-mega-open .dakhl-header-search-expanded-panel {
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
}

.dakhl-header-box.is-search-open .dakhl-header-cart-expanded-panel,
.dakhl-header-box.is-search-open .sub-menu.dakhl-mega-menu-container {
    display: none !important;
    opacity: 0 !important;
    visibility: hidden !important;
    pointer-events: none !important;
}

.dakhl-header-wrapper.scrolled .dakhl-header-cart-expanded-panel {
    top: 56px !important;
    height: calc(100% - 56px) !important;
}

.dakhl-header-box.is-cart-open .dakhl-cart-btn-pill {
    background: #ffffff !important;
    border: 1.5px solid var(--dakhl-mega-accent, #008060) !important;
    box-shadow: 0 4px 14px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.22)) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-header-box.is-cart-open .dakhl-cart-btn-pill .dakhl-cart-pill-title {
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-header-box.is-cart-open .dakhl-cart-btn-pill svg {
    stroke: var(--dakhl-mega-accent, #008060) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    fill: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-header-box.is-cart-open .dakhl-cart-btn-pill:hover {
    background: var(--dakhl-mega-accent-bg, #f0fdf4) !important;
    border-color: var(--dakhl-mega-accent, #008060) !important;
    color: var(--dakhl-cat-btn-end, #00664d) !important;
}
.dakhl-header-box.is-cart-open .dakhl-cart-btn-pill:hover .dakhl-cart-pill-title {
    color: var(--dakhl-cat-btn-end, #00664d) !important;
}
.dakhl-header-box.is-cart-open .dakhl-cart-btn-pill:hover svg {
    stroke: var(--dakhl-cat-btn-end, #00664d) !important;
    color: var(--dakhl-cat-btn-end, #00664d) !important;
    fill: var(--dakhl-cat-btn-end, #00664d) !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-box.is-cart-open .dakhl-cart-btn-pill {
    background: #ffffff !important;
    border: 1.5px solid var(--dakhl-mega-accent, #008060) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-box.is-cart-open .dakhl-cart-btn-pill .dakhl-cart-pill-title {
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-header-wrapper.scrolled .dakhl-header-box.is-cart-open .dakhl-cart-btn-pill svg {
    stroke: var(--dakhl-mega-accent, #008060) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    fill: var(--dakhl-mega-accent, #008060) !important;
}

.dakhl-header-cart-expanded-panel-inner {
    width: 100% !important;
    height: 100% !important;
    display: flex !important;
    flex-direction: column !important;
}

.dakhl-mini-cart-container {
    width: 100% !important;
    height: 100% !important;
    display: flex !important;
    flex-direction: column !important;
    padding: 12px 24px 16px 24px !important;
    box-sizing: border-box !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
}

/* Mini-Cart Top Bar */
.dakhl-mini-cart-top-bar {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding-bottom: 10px !important;
    border-bottom: 1px solid rgba(226, 232, 240, 0.8) !important;
    flex-shrink: 0 !important;
}
.dakhl-mini-cart-header-title-box {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
}
.dakhl-mini-cart-icon-wrap {
    width: 30px !important;
    height: 30px !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    border-radius: 10px !important;
    background: var(--dakhl-mega-accent-bg, rgba(0, 128, 96, 0.08)) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-mini-cart-heading {
    font-size: 15px !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    margin: 0 !important;
}
.dakhl-mini-cart-badge-chip {
    display: inline-flex !important;
    align-items: center !important;
    padding: 2px 9px !important;
    border-radius: 50px !important;
    background: var(--dakhl-mega-accent-bg, rgba(0, 128, 96, 0.1)) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    font-size: 11.5px !important;
    font-weight: 700 !important;
}
.dakhl-mini-cart-header-actions {
    display: flex !important;
    align-items: center !important;
    gap: 14px !important;
}
.dakhl-mini-cart-shipping-notice {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    font-size: 11.5px !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    background: var(--dakhl-mega-accent-bg, rgba(0, 128, 96, 0.08)) !important;
    padding: 3px 10px !important;
    border-radius: 50px !important;
    border: 1px solid var(--dakhl-mega-accent-border, rgba(0, 128, 96, 0.2)) !important;
    font-weight: 600 !important;
}

/* Mini-Cart Free Shipping Harmonization (Ultra-Compact) */
.dakhl-free-shipping-progress-wrap.context-mini-cart {
    background: linear-gradient(135deg, #ffffff 15%, var(--dakhl-mega-accent-bg, rgba(0, 128, 96, 0.06)) 100%) !important;
    border-color: rgba(226, 232, 240, 0.8) !important;
    padding: 7px 14px 9px 14px !important;
    margin: 6px 0 6px 0 !important;
    border-radius: 12px !important;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.02) !important;
    overflow: visible !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart .dakhl-fsp-track {
    height: 6px !important;
    margin-top: 10px !important;
    margin-bottom: 6px !important;
    margin-left: 14px !important;
    margin-right: 4px !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart .dakhl-fsp-bar {
    background: linear-gradient(270deg, var(--dakhl-cat-btn-start, #008060) 0%, var(--dakhl-cat-btn-end, var(--dakhl-cat-btn-start, #008060)) 100%) !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart .dakhl-fsp-pin-icon {
    width: 24px !important;
    height: 24px !important;
    left: -12px !important;
    background: #ffffff !important;
    border: none !important;
    outline: none !important;
    box-shadow: 0 2px 7px rgba(0, 0, 0, 0.16) !important;
    display: grid !important;
    place-items: center !important;
    box-sizing: border-box !important;
    padding: 0 !important;
    margin: 0 !important;
    line-height: 0 !important;
    font-size: 0 !important;
    color: var(--dakhl-cat-btn-start, #008060) !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart .dakhl-fsp-pin-icon svg.dakhl-fsp-truck-svg {
    width: 15px !important;
    height: 15px !important;
    stroke: currentColor !important;
    transform: scaleX(-1) !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart .dakhl-fsp-check-svg,
.dakhl-free-shipping-progress-wrap.context-mini-cart.is-reached .dakhl-fsp-pin-icon svg {
    width: 13px !important;
    height: 13px !important;
    stroke: #ffffff !important;
    transform: none !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart.is-reached {
    border-color: #bbf7d0 !important;
    background: linear-gradient(135deg, #ffffff 15%, #f0fdf4 100%) !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart.is-reached::before {
    display: none !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart.is-reached .dakhl-fsp-icon-box {
    background: #dcfce7 !important;
    border-color: #bbf7d0 !important;
    color: #16a34a !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart.is-reached .dakhl-fsp-bar {
    background: linear-gradient(270deg, #10b981 0%, #059669 100%) !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart.is-reached .dakhl-fsp-pin-icon {
    background: #10b981 !important;
    border-color: #ffffff !important;
    color: #ffffff !important;
    left: 0 !important;
    width: 22px !important;
    height: 22px !important;
}
[dir="ltr"] .dakhl-free-shipping-progress-wrap.context-mini-cart.is-reached .dakhl-fsp-pin-icon,
body.ltr .dakhl-free-shipping-progress-wrap.context-mini-cart.is-reached .dakhl-fsp-pin-icon {
    left: auto !important;
    right: 0 !important;
}
.dakhl-free-shipping-progress-wrap.context-mini-cart.is-reached .dakhl-fsp-badge {
    background: #10b981 !important;
    border-color: #059669 !important;
    color: #ffffff !important;
}
.dakhl-mini-cart-close-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    background: rgba(241, 245, 249, 0.8) !important;
    border: 1px solid rgba(203, 213, 225, 0.8) !important;
    padding: 5px 12px !important;
    border-radius: 50px !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    color: #64748b !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
    font-family: inherit !important;
}
.dakhl-mini-cart-close-btn:hover {
    background: #fee2e2 !important;
    border-color: #fca5a5 !important;
    color: #ef4444 !important;
}
.dakhl-mini-cart-clear-all-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    background: rgba(254, 242, 242, 0.85) !important;
    border: 1px solid rgba(254, 202, 202, 0.9) !important;
    padding: 5px 12px !important;
    border-radius: 50px !important;
    font-size: 12px !important;
    font-weight: 700 !important;
    color: #ef4444 !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
    font-family: inherit !important;
}
.dakhl-mini-cart-clear-all-btn:hover {
    background: #ef4444 !important;
    border-color: #ef4444 !important;
    color: #ffffff !important;
    box-shadow: 0 4px 12px rgba(239, 68, 68, 0.25) !important;
}
.dakhl-mini-cart-clear-all-btn svg {
    stroke: currentColor !important;
    pointer-events: none !important;
}
.dakhl-mini-cart-clear-all-btn.is-clearing {
    opacity: 0.6 !important;
    pointer-events: none !important;
}

/* Mini-Cart 2-Column Content Grid */
.dakhl-mini-cart-content-grid {
    display: flex !important;
    flex-direction: row !important;
    gap: 20px !important;
    padding-top: 14px !important;
    flex: 1 1 auto !important;
    overflow: hidden !important;
}

/* Items Scrollable Column */
.dakhl-mini-cart-items-col {
    flex: 1 1 64% !important;
    min-width: 0 !important;
    overflow: hidden !important;
    display: flex !important;
    flex-direction: column !important;
}
.dakhl-mini-cart-items-scroll {
    flex: 1 1 auto !important;
    overflow-y: auto !important;
    padding-left: 8px !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 10px !important;
    max-height: 310px !important;
}
.dakhl-mini-cart-items-scroll::-webkit-scrollbar {
    width: 5px !important;
}
.dakhl-mini-cart-items-scroll::-webkit-scrollbar-track {
    background: rgba(241, 245, 249, 0.6) !important;
    border-radius: 10px !important;
}
.dakhl-mini-cart-items-scroll::-webkit-scrollbar-thumb {
    background: rgba(203, 213, 225, 0.9) !important;
    border-radius: 10px !important;
}
.dakhl-mini-cart-items-scroll::-webkit-scrollbar-thumb:hover {
    background: var(--dakhl-mega-accent, #008060) !important;
}

/* Item Card */
.dakhl-mini-cart-card {
    display: flex !important;
    align-items: center !important;
    gap: 14px !important;
    padding: 10px 14px !important;
    background: rgba(255, 255, 255, 0.8) !important;
    border: 1px solid rgba(226, 232, 240, 0.9) !important;
    border-radius: 16px !important;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    position: relative !important;
    box-sizing: border-box !important;
}
.dakhl-mini-cart-card:hover {
    background: #ffffff !important;
    border-color: var(--dakhl-mega-accent-border, rgba(0, 128, 96, 0.3)) !important;
    box-shadow: 0 6px 18px -4px rgba(15, 23, 42, 0.08) !important;
    transform: none !important;
}
.dakhl-mini-cart-card-thumb {
    width: 62px !important;
    height: 62px !important;
    border-radius: 12px !important;
    overflow: hidden !important;
    border: 1px solid rgba(226, 232, 240, 0.9) !important;
    background: #f8fafc !important;
    flex-shrink: 0 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
}
.dakhl-mini-cart-card-thumb img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    display: block !important;
}
.dakhl-mini-cart-card-info {
    flex: 1 1 auto !important;
    min-width: 0 !important;
}
.dakhl-mini-cart-card-title {
    font-size: 13px !important;
    font-weight: 700 !important;
    color: #1e293b !important;
    margin: 0 0 4px 0 !important;
    white-space: nowrap !important;
    overflow: hidden !important;
    text-overflow: ellipsis !important;
}
.dakhl-mini-cart-card-title a {
    color: #1e293b !important;
    text-decoration: none !important;
    transition: color 0.2s ease !important;
}
.dakhl-mini-cart-card-title a:hover {
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-mini-cart-card-meta {
    font-size: 11px !important;
    color: #64748b !important;
    margin-bottom: 4px !important;
}
.dakhl-mini-cart-card-meta p {
    margin: 0 !important;
    display: inline !important;
}
.dakhl-mini-cart-card-meta dl.variation {
    display: inline-flex !important;
    align-items: center !important;
    gap: 6px !important;
    flex-wrap: wrap !important;
    margin: 0 !important;
    padding: 0 !important;
}
.dakhl-mini-cart-card-meta dl.variation dt,
.dakhl-mini-cart-card-meta dl.variation dd {
    display: inline-flex !important;
    align-items: center !important;
    margin: 0 !important;
    padding: 0 !important;
    float: none !important;
}
.dakhl-mini-cart-card-meta dl.variation dt {
    color: #64748b !important;
    font-size: 11px !important;
    font-weight: 500 !important;
}
.dakhl-mini-cart-card-meta dl.variation dd {
    color: #0f172a !important;
    font-size: 11px !important;
    font-weight: 700 !important;
}
.dakhl-mini-cart-card-footer {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    gap: 10px !important;
}
.dakhl-mini-cart-card-badges {
    display: flex !important;
    align-items: center !important;
    gap: 6px !important;
    flex-wrap: wrap !important;
}
.dakhl-mini-cart-card-badge,
.dakhl-mini-cart-card-qty-badge {
    display: inline-flex !important;
    align-items: center !important;
    gap: 4px !important;
    font-size: 11.5px !important;
    color: #475569 !important;
    background: #f1f5f9 !important;
    border: 1px solid rgba(226, 232, 240, 0.8) !important;
    padding: 2.5px 8px !important;
    border-radius: 6px !important;
    white-space: nowrap !important;
    line-height: 1.4 !important;
}
.dakhl-mini-cart-card-badge .badge-lbl,
.dakhl-mini-cart-card-qty-badge .qty-lbl {
    color: #64748b !important;
    font-weight: 500 !important;
}
.dakhl-mini-cart-card-badge strong,
.dakhl-mini-cart-card-qty-badge strong {
    color: #0f172a !important;
    font-weight: 700 !important;
}
.dakhl-mini-cart-card-price {
    font-size: 16px !important;
    font-weight: 900 !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    display: inline-flex !important;
    align-items: center !important;
}
.dakhl-mini-cart-card-price .woocommerce-Price-amount {
    font-size: 16.5px !important;
    font-weight: 900 !important;
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-mini-cart-remove-item-btn {
    width: 32px !important;
    height: 32px !important;
    border-radius: 8px !important;
    border: none !important;
    background: transparent !important;
    color: #94a3b8 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    cursor: pointer !important;
    transition: all 0.2s ease !important;
    flex-shrink: 0 !important;
}
.dakhl-mini-cart-remove-item-btn:hover {
    background: #fee2e2 !important;
    color: #ef4444 !important;
    transform: scale(1.08) !important;
}

/* Summary Bento Column */
.dakhl-mini-cart-summary-col {
    flex: 0 0 310px !important;
    max-width: 310px !important;
}
.dakhl-mini-cart-summary-card {
    background: linear-gradient(145deg, rgba(255, 255, 255, 0.96) 0%, rgba(248, 250, 252, 0.94) 100%) !important;
    border: 1px solid rgba(226, 232, 240, 0.9) !important;
    border-radius: 18px !important;
    padding: 16px 18px !important;
    box-shadow: 0 8px 24px -6px rgba(15, 23, 42, 0.06) !important;
    display: flex !important;
    flex-direction: column !important;
    gap: 12px !important;
    box-sizing: border-box !important;
}
.dakhl-mini-cart-summary-header {
    display: flex !important;
    align-items: center !important;
    gap: 8px !important;
    font-size: 13.5px !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    padding-bottom: 8px !important;
    border-bottom: 1px dashed rgba(203, 213, 225, 0.8) !important;
}
.dakhl-mini-cart-summary-header .summary-icon {
    display: inline-flex !important;
    align-items: center !important;
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-mini-cart-summary-rows {
    display: flex !important;
    flex-direction: column !important;
    gap: 8px !important;
}
.summary-row {
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    width: 100% !important;
    direction: rtl !important;
    font-size: 12.5px !important;
    color: #64748b !important;
}
.summary-row .row-val .woocommerce-Price-amount {
    font-size: 15px !important;
    font-weight: 800 !important;
}
.summary-row.is-discount {
    color: #ef4444 !important;
}
.summary-row.is-discount .discount-val {
    font-weight: 700 !important;
    color: #ef4444 !important;
}
.summary-divider {
    height: 1px !important;
    background: rgba(226, 232, 240, 0.8) !important;
    margin: 2px 0 !important;
}
.summary-row.is-total {
    font-size: 14px !important;
    font-weight: 800 !important;
    color: #0f172a !important;
}
.summary-row.is-total .total-val {
    font-size: 19px !important;
    font-weight: 900 !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    display: inline-flex !important;
    align-items: center !important;
}
.summary-row.is-total .total-val .woocommerce-Price-amount {
    font-size: 19.5px !important;
    font-weight: 900 !important;
    color: var(--dakhl-mega-accent, #008060) !important;
}

/* Toman Badge Placement (LEFT of price) & Enlarged Styling */
.dakhl-mini-cart-container .woocommerce-Price-amount,
.dakhl-mini-cart-container .woocommerce-Price-amount bdi,
.dakhl-mini-cart-card-price .woocommerce-Price-amount bdi,
.summary-row .woocommerce-Price-amount bdi,
.summary-row.is-total .total-val .woocommerce-Price-amount bdi {
    display: inline-flex !important;
    align-items: center !important;
    flex-direction: row-reverse !important;
    direction: ltr !important;
    gap: 6px !important;
}

.dakhl-toman-svg-badge {
    display: inline-flex !important;
    align-items: center !important;
    vertical-align: middle !important;
    padding: 0 !important;
    margin: 0 !important;
    line-height: 1 !important;
}

.dakhl-mini-cart-container .dakhl-toman-custom,
.dakhl-mini-cart-container .dakhl-toman-svg-badge,
.dakhl-mini-cart-container .woocommerce-Price-currencySymbol {
    display: inline-flex !important;
    align-items: center !important;
    vertical-align: middle !important;
    line-height: 1 !important;
    padding: 0 !important;
    margin: 0 !important;
}

/* Clearly visible, larger Toman SVG badge */
.dakhl-toman-svg-badge svg,
svg.dakhl-toman-svg {
    display: inline-block !important;
    vertical-align: middle !important;
    width: 18px !important;
    height: 16.5px !important;
    flex-shrink: 0 !important;
}

.dakhl-mini-cart-card-price .dakhl-toman-svg-badge svg,
.dakhl-mini-cart-card-price svg.dakhl-toman-svg {
    width: 19px !important;
    height: 17.5px !important;
}

.summary-row .dakhl-toman-svg-badge svg,
.summary-row svg.dakhl-toman-svg {
    width: 17px !important;
    height: 15.5px !important;
}

.summary-row.is-total .total-val .dakhl-toman-svg-badge svg,
.summary-row.is-total .total-val svg.dakhl-toman-svg {
    width: 22px !important;
    height: 20px !important;
}

.dakhl-mini-cart-summary-buttons {
    display: flex !important;
    flex-direction: column !important;
    gap: 7px !important;
}
.dakhl-mini-cart-cta-cart-primary,
.dakhl-mini-cart-cta-cart-primary:focus {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 8px !important;
    background: linear-gradient(135deg, var(--dakhl-cat-btn-start, #008060) 0%, var(--dakhl-cat-btn-end, #00664d) 100%) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
    font-size: 13.5px !important;
    font-weight: 700 !important;
    padding: 11px 18px !important;
    border-radius: 50px !important;
    text-decoration: none !important;
    box-shadow: var(--dakhl-cat-btn-shadow, 0 4px 14px rgba(0, 128, 96, 0.28)) !important;
    transition: all 0.25s ease !important;
}
.dakhl-mini-cart-cta-cart-primary span {
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
}
.dakhl-mini-cart-cta-cart-primary svg {
    stroke: var(--dakhl-cat-btn-color, #ffffff) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
}
.dakhl-mini-cart-cta-cart-primary:hover {
    transform: translateY(-2px) !important;
    box-shadow: var(--dakhl-cat-btn-shadow-hover, 0 6px 18px rgba(0, 128, 96, 0.38)) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
    background: linear-gradient(135deg, var(--dakhl-cat-btn-hover-start, #00664d) 0%, var(--dakhl-cat-btn-hover-end, #004d3a) 100%) !important;
}
.dakhl-mini-cart-cta-cart-primary:hover span {
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
}
.dakhl-mini-cart-cta-cart-primary:hover svg {
    stroke: var(--dakhl-cat-btn-color, #ffffff) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
}
.dakhl-mini-cart-cta-cart {
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    background: rgba(241, 245, 249, 0.85) !important;
    color: #475569 !important;
    font-size: 12px !important;
    font-weight: 600 !important;
    padding: 7px 14px !important;
    border-radius: 50px !important;
    text-decoration: none !important;
    border: 1px solid rgba(203, 213, 225, 0.7) !important;
    transition: all 0.2s ease !important;
}
.dakhl-mini-cart-cta-cart:hover {
    background: #ffffff !important;
    color: #0f172a !important;
    border-color: #94a3b8 !important;
}

/* Empty Cart State */
.dakhl-mini-cart-empty-state {
    display: flex !important;
    flex-direction: column !important;
    align-items: center !important;
    justify-content: center !important;
    text-align: center !important;
    flex: 1 1 auto !important;
    padding: 24px 20px !important;
}
.empty-icon-bubble {
    width: 74px !important;
    height: 74px !important;
    border-radius: 22px !important;
    background: linear-gradient(135deg, var(--dakhl-mega-accent-bg, rgba(0, 128, 96, 0.12)) 0%, rgba(255, 255, 255, 0.05) 100%) !important;
    border: 1px solid var(--dakhl-mega-accent-border, rgba(0, 128, 96, 0.2)) !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    margin-bottom: 14px !important;
    position: relative !important;
    box-shadow: 0 8px 24px -6px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.15)) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
}
.empty-icon-bubble svg {
    stroke: var(--dakhl-mega-accent, #008060) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
}
.empty-bubble-dot {
    position: absolute !important;
    border-radius: 50% !important;
    background: var(--dakhl-mega-accent, #008060) !important;
}
.empty-bubble-dot.dot-1 {
    width: 6px !important;
    height: 6px !important;
    top: 10px !important;
    right: 12px !important;
    opacity: 0.6 !important;
}
.empty-bubble-dot.dot-2 {
    width: 4px !important;
    height: 4px !important;
    bottom: 12px !important;
    left: 14px !important;
    opacity: 0.4 !important;
}
.empty-title {
    font-size: 15.5px !important;
    font-weight: 800 !important;
    color: #0f172a !important;
    margin: 0 0 6px 0 !important;
}
.empty-desc {
    font-size: 12.5px !important;
    color: #64748b !important;
    max-width: 400px !important;
    margin: 0 0 16px 0 !important;
    line-height: 1.6 !important;
}
.empty-btn-shop {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    background: linear-gradient(135deg, var(--dakhl-cat-btn-start, #008060) 0%, var(--dakhl-cat-btn-end, #00664d) 100%) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
    font-size: 13px !important;
    font-weight: 700 !important;
    padding: 9px 20px !important;
    border-radius: 50px !important;
    text-decoration: none !important;
    box-shadow: var(--dakhl-cat-btn-shadow, 0 4px 16px rgba(0, 128, 96, 0.28)) !important;
    transition: all 0.25s ease !important;
}
.empty-btn-shop:hover {
    transform: translateY(-2px) !important;
    box-shadow: var(--dakhl-cat-btn-shadow-hover, 0 6px 20px rgba(0, 128, 96, 0.38)) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
    background: linear-gradient(135deg, var(--dakhl-cat-btn-hover-start, #00664d) 0%, var(--dakhl-cat-btn-hover-end, #004d3a) 100%) !important;
}
.empty-cats-box {
    margin-top: 20px !important;
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    flex-wrap: wrap !important;
    justify-content: center !important;
}
.empty-cats-title {
    font-size: 11.5px !important;
    color: #94a3b8 !important;
    font-weight: 600 !important;
}
.empty-cats-chips {
    display: flex !important;
    align-items: center !important;
    gap: 6px !important;
    flex-wrap: wrap !important;
}
.empty-chip {
    display: inline-block !important;
    padding: 3px 11px !important;
    border-radius: 50px !important;
    background: rgba(241, 245, 249, 0.8) !important;
    border: 1px solid rgba(226, 232, 240, 0.9) !important;
    font-size: 11px !important;
    font-weight: 600 !important;
    color: #475569 !important;
    text-decoration: none !important;
    transition: all 0.2s ease !important;
}
.empty-chip:hover {
    background: var(--dakhl-mega-accent, #008060) !important;
    border-color: var(--dakhl-mega-accent, #008060) !important;
    color: #ffffff !important;
}

/* 4. Left: Utilities (Search + Actions) */
.dakhl-header-utilities {
    flex-shrink: 0 !important;
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    height: 82px !important;
    gap: 12px !important;
    margin-inline-start: auto !important;
}

/* Search Bar - Modern Luxury Magnetic Search Pill */
@keyframes dakhlSearchBreathe {
    0%, 100% {
        border-color: var(--dakhl-mega-accent-border, rgba(0, 128, 96, 0.35)) !important;
        box-shadow: 0 4px 16px -2px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.16)), 0 0 0 1px var(--dakhl-mega-accent-border, rgba(0, 128, 96, 0.2)), inset 0 1px 0 rgba(255, 255, 255, 0.95);
    }
    50% {
        border-color: var(--dakhl-mega-accent, rgba(0, 128, 96, 0.58)) !important;
        box-shadow: 0 6px 24px -2px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.28)), 0 0 0 3px var(--dakhl-mega-accent-border, rgba(0, 128, 96, 0.22)), inset 0 1px 0 rgba(255, 255, 255, 0.95);
    }
}

@keyframes dakhlDotPulse {
    0% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.8);
        transform: scale(0.95);
    }
    70% {
        box-shadow: 0 0 0 6px rgba(16, 185, 129, 0);
        transform: scale(1.1);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(16, 185, 129, 0);
        transform: scale(0.95);
    }
}

@keyframes dakhlSearchShimmer {
    0%, 70% {
        left: -120%;
        opacity: 0;
    }
    75% {
        opacity: 0.6;
    }
    95% {
        left: 140%;
        opacity: 0;
    }
    100% {
        left: 140%;
        opacity: 0;
    }
}

/* Search Action Icon Button (Matching Adjacent Circle Action Buttons) */
.dakhl-header-search-area {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 48px !important;
    height: 48px !important;
    border-radius: 50% !important;
    background: rgba(248, 250, 252, 0.9) !important;
    border: 1.5px solid rgba(226, 232, 240, 0.95) !important;
    color: #334155 !important;
    position: relative !important;
    text-decoration: none !important;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    flex-shrink: 0 !important;
    box-sizing: border-box !important;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04) !important;
    cursor: pointer !important;
    padding: 0 !important;
    outline: none !important;
}
.dakhl-header-search-area:hover {
    background: #ffffff !important;
    border-color: #cbd5e1 !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 16px -2px rgba(15, 23, 42, 0.1) !important;
}
.dakhl-header-search-area.is-expanded,
.dakhl-header-box.is-search-open .dakhl-header-search-area {
    background: #ffffff !important;
    border-color: var(--dakhl-mega-accent, #008060) !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 18px -2px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.2)) !important;
}
.dakhl-header-search-area svg,
.dakhl-header-search-area svg circle,
.dakhl-header-search-area svg path {
    fill: none !important;
    stroke: currentColor !important;
    stroke-width: 1.8 !important;
    transition: stroke 0.2s ease, transform 0.25s ease !important;
    display: block !important;
}
.dakhl-header-search-area svg {
    width: 20px !important;
    height: 20px !important;
}
.dakhl-header-search-area:hover svg,
.dakhl-header-search-area.is-expanded svg,
.dakhl-header-box.is-search-open .dakhl-header-search-area svg {
    stroke: var(--dakhl-mega-accent, #008060) !important;
    fill: none !important;
    transform: scale(1.08) !important;
}
.dakhl-header-search-area .dakhl-search-input {
    display: none !important;
}

/* Vertical divider */
.dakhl-header-divider {
    width: 1px !important;
    height: 28px !important;
    background: rgba(226, 232, 240, 0.9) !important;
    flex-shrink: 0 !important;
    margin: 0 4px !important;
}

/* Actions Group */
.dakhl-header-actions {
    display: flex !important;
    flex-direction: row !important;
    align-items: center !important;
    gap: 8px !important;
    flex-shrink: 0 !important;
}

/* Circular Buttons */
.dakhl-action-circle {
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    width: 48px !important;
    height: 48px !important;
    border-radius: 50% !important;
    background: rgba(248, 250, 252, 0.9) !important;
    border: 1.5px solid rgba(226, 232, 240, 0.95) !important;
    color: #334155 !important;
    position: relative !important;
    text-decoration: none !important;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    flex-shrink: 0 !important;
    box-sizing: border-box !important;
    box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04) !important;
}
.dakhl-action-circle:hover {
    background: #ffffff !important;
    border-color: #cbd5e1 !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 16px -2px rgba(15, 23, 42, 0.1) !important;
}
.dakhl-action-circle svg {
    width: 20px !important;
    height: 20px !important;
    stroke-width: 1.8 !important;
}
@keyframes dakhlCartBadgePulse {
    0% {
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.5);
    }
    70% {
        box-shadow: 0 0 0 6px rgba(239, 68, 68, 0);
    }
    100% {
        box-shadow: 0 0 0 0 rgba(239, 68, 68, 0);
    }
}
.dakhl-action-circle .dakhl-cart-badge {
    position: absolute !important;
    top: -3px !important;
    left: -3px !important;
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
    color: #ffffff !important;
    font-size: 11px !important;
    font-weight: 700 !important;
    min-width: 18px !important;
    height: 18px !important;
    border-radius: 50px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 0 4px !important;
    border: 2px solid #ffffff !important;
    line-height: 1 !important;
    animation: dakhlCartBadgePulse 2s infinite cubic-bezier(0.4, 0, 0.6, 1) !important;
}

/* User Login / Panel Pill - Refined Frosted Ghost Luxury */
.dakhl-user-btn {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    padding: 0 16px !important;
    height: 48px !important;
    border-radius: 50px !important;
    background: rgba(248, 250, 252, 0.9) !important;
    color: #334155 !important;
    font-size: 13.5px !important;
    font-weight: 700 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    text-decoration: none !important;
    border: 1.5px solid rgba(226, 232, 240, 0.9) !important;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    white-space: nowrap !important;
    flex-shrink: 0 !important;
    box-sizing: border-box !important;
    box-shadow: 0 1px 3px rgba(15, 23, 42, 0.03) !important;
}
.dakhl-user-btn:hover {
    background: #ffffff !important;
    color: var(--dakhl-mega-accent, #008060) !important;
    border-color: var(--dakhl-mega-accent-border, rgba(0, 128, 96, 0.4)) !important;
    transform: translateY(-2px) !important;
    box-shadow: 0 6px 18px var(--dakhl-mega-accent-shadow, rgba(0, 128, 96, 0.12)) !important;
}
.dakhl-user-btn .dakhl-user-icon {
    display: inline-flex !important;
    align-items: center !important;
    color: #64748b !important;
    transition: color 0.2s ease !important;
}
.dakhl-user-btn:hover .dakhl-user-icon {
    color: var(--dakhl-mega-accent, #008060) !important;
}
.dakhl-user-btn .dakhl-user-icon svg {
    width: 17px !important;
    height: 17px !important;
}

/* Cart Wrapper & Luxury Hover Mini-Cart Dropdown */
.dakhl-cart-wrapper {
    position: relative !important;
    display: inline-flex !important;
    align-items: center !important;
}
.dakhl-cart-btn-pill {
    display: inline-flex !important;
    align-items: center !important;
    gap: 8px !important;
    height: 48px !important;
    padding: 0 18px 0 14px !important;
    border-radius: 50px !important;
    background: linear-gradient(135deg, var(--dakhl-cat-btn-start, #008060) 0%, var(--dakhl-cat-btn-end, #00664d) 100%) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
    font-size: 13.5px !important;
    font-weight: 700 !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), -apple-system, BlinkMacSystemFont, sans-serif !important;
    text-decoration: none !important;
    box-shadow: var(--dakhl-cat-btn-shadow, 0 4px 16px rgba(0, 128, 96, 0.28)) !important;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important;
    flex-shrink: 0 !important;
}
.dakhl-cart-btn-pill:hover {
    background: linear-gradient(135deg, var(--dakhl-cat-btn-hover-start, #00664d) 0%, var(--dakhl-cat-btn-hover-end, #004d3a) 100%) !important;
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
    box-shadow: var(--dakhl-cat-btn-shadow-hover, 0 6px 20px rgba(0, 128, 96, 0.4)) !important;
}
.dakhl-cart-btn-pill .dakhl-cart-pill-icon {
    position: relative !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
}
.dakhl-cart-btn-pill svg {
    width: 20px !important;
    height: 20px !important;
    stroke: var(--dakhl-cat-btn-color, #ffffff) !important;
    stroke-width: 2 !important;
}
.dakhl-cart-btn-pill .dakhl-cart-badge {
    position: absolute !important;
    top: -6px !important;
    left: -8px !important;
    background: #ef4444 !important;
    color: #ffffff !important;
    font-size: 10px !important;
    font-weight: 800 !important;
    min-width: 17px !important;
    height: 17px !important;
    border-radius: 50px !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    padding: 0 4px !important;
    border: 2px solid #ffffff !important;
    line-height: 1 !important;
    animation: dakhlCartBadgePulse 2s infinite cubic-bezier(0.4, 0, 0.6, 1) !important;
    font-family: 'Vazirmatn', var(--dakhl-font-body, Tahoma), sans-serif !important;
}
.dakhl-cart-btn-pill .dakhl-cart-badge-dot {
    position: absolute !important;
    top: -2px !important;
    left: -2px !important;
    width: 9px !important;
    height: 9px !important;
    background: #ef4444 !important;
    border-radius: 50% !important;
    border: 1.5px solid #ffffff !important;
    box-shadow: 0 0 0 2px rgba(239, 68, 68, 0.35) !important;
    animation: dakhlDotPulse 2s infinite !important;
    pointer-events: none !important;
    z-index: 5 !important;
}
.dakhl-header-wrapper.scrolled .dakhl-cart-btn-pill .dakhl-cart-badge-dot {
    top: -1px !important;
    left: -1px !important;
    width: 8px !important;
    height: 8px !important;
}
.dakhl-cart-btn-pill .dakhl-cart-pill-title {
    color: var(--dakhl-cat-btn-color, #ffffff) !important;
    line-height: 1 !important;
}

.dakhl-mobile-toggle-btn {
    display: none !important;
}

/* Responsive adjustments */
@media (max-width: 1024px) {
    .dakhl-header-nav-wrap {
        display: none !important;
    }
    .dakhl-mobile-toggle-btn {
        display: inline-flex !important;
        align-items: center !important;
        justify-content: center !important;
        width: 40px !important;
        height: 40px !important;
        border-radius: 50% !important;
        background: #f8fafc !important;
        border: 1px solid #e2e8f0 !important;
        color: #334155 !important;
        cursor: pointer !important;
    }
}
/* =========================================================================
   Cascading Staggered Waterfall Fade-In Animations (دونه دونه اروم آبشاری)
   Sections: Mini-Cart, Search Discovery/Results, Mega-Menu Tabs/Panels/Links
   ========================================================================= */

@keyframes dakhlCascadeFade {
    0% {
        opacity: 0;
        transform: translateY(10px);
    }
    100% {
        opacity: 1;
        transform: translateY(0);
    }
}

/* 1. MINI-CART STAGGERED CASCADE */
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-card {
    animation: dakhlCascadeFade 0.38s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-card:nth-child(1) { animation-delay: 0.05s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-card:nth-child(2) { animation-delay: 0.10s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-card:nth-child(3) { animation-delay: 0.15s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-card:nth-child(4) { animation-delay: 0.20s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-card:nth-child(5) { animation-delay: 0.25s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-card:nth-child(6) { animation-delay: 0.30s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-card:nth-child(n+7) { animation-delay: 0.35s; }

.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-summary-card {
    animation: dakhlCascadeFade 0.42s cubic-bezier(0.16, 1, 0.3, 1) 0.12s both;
}
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-empty-state > * {
    animation: dakhlCascadeFade 0.35s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-empty-state > *:nth-child(1) { animation-delay: 0.05s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-empty-state > *:nth-child(2) { animation-delay: 0.10s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-empty-state > *:nth-child(3) { animation-delay: 0.15s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-empty-state > *:nth-child(4) { animation-delay: 0.20s; }
.dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-empty-state > *:nth-child(n+5) { animation-delay: 0.25s; }

/* 2. SEARCH PANEL STAGGERED CASCADE */
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-panel-input-box {
    animation: dakhlCascadeFade 0.35s cubic-bezier(0.16, 1, 0.3, 1) 0.04s both;
}
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-sec-heading {
    animation: dakhlCascadeFade 0.35s cubic-bezier(0.16, 1, 0.3, 1) 0.08s both;
}
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-cat-card {
    animation: dakhlCascadeFade 0.38s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-cat-card:nth-child(1) { animation-delay: 0.08s; }
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-cat-card:nth-child(2) { animation-delay: 0.13s; }
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-cat-card:nth-child(3) { animation-delay: 0.18s; }
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-cat-card:nth-child(n+4) { animation-delay: 0.23s; }

.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-banner-wide-card,
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-banner-wide-placeholder {
    animation: dakhlCascadeFade 0.42s cubic-bezier(0.16, 1, 0.3, 1) 0.12s both;
}

.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-feature-card {
    animation: dakhlCascadeFade 0.38s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-feature-card:nth-child(1) { animation-delay: 0.12s; }
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-feature-card:nth-child(2) { animation-delay: 0.17s; }
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-feature-card:nth-child(3) { animation-delay: 0.22s; }
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-feature-card:nth-child(n+4) { animation-delay: 0.27s; }

.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-searches-tags a,
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-history-tag,
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-tag {
    animation: dakhlCascadeFade 0.32s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-searches-tags a:nth-child(1),
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-history-tag:nth-child(1),
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-tag:nth-child(1) { animation-delay: 0.10s; }
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-searches-tags a:nth-child(2),
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-history-tag:nth-child(2),
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-tag:nth-child(2) { animation-delay: 0.14s; }
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-searches-tags a:nth-child(3),
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-history-tag:nth-child(3),
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-tag:nth-child(3) { animation-delay: 0.18s; }
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-searches-tags a:nth-child(n+4),
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-history-tag:nth-child(n+4),
.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-recent-tag:nth-child(n+4) { animation-delay: 0.22s; }

.dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-panel-footer {
    animation: dakhlCascadeFade 0.35s cubic-bezier(0.16, 1, 0.3, 1) 0.22s both;
}

.dakhl-ajax-search-results .dakhl-search-result-item {
    animation: dakhlCascadeFade 0.32s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-ajax-search-results .dakhl-search-result-item:nth-child(1) { animation-delay: 0.04s; }
.dakhl-ajax-search-results .dakhl-search-result-item:nth-child(2) { animation-delay: 0.08s; }
.dakhl-ajax-search-results .dakhl-search-result-item:nth-child(3) { animation-delay: 0.12s; }
.dakhl-ajax-search-results .dakhl-search-result-item:nth-child(4) { animation-delay: 0.16s; }
.dakhl-ajax-search-results .dakhl-search-result-item:nth-child(5) { animation-delay: 0.20s; }
.dakhl-ajax-search-results .dakhl-search-result-item:nth-child(n+6) { animation-delay: 0.24s; }

/* 3. MEGA-MENU STAGGERED CASCADE */
.dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab {
    animation: dakhlCascadeFade 0.35s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:nth-child(1) { animation-delay: 0.04s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:nth-child(2) { animation-delay: 0.08s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:nth-child(3) { animation-delay: 0.12s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:nth-child(4) { animation-delay: 0.16s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:nth-child(5) { animation-delay: 0.20s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:nth-child(6) { animation-delay: 0.24s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:nth-child(7) { animation-delay: 0.28s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab:nth-child(n+8) { animation-delay: 0.32s; }

.dakhl-header-box.is-mega-open .dakhl-mega-menu-panel.is-active > li,
.dakhl-mega-menu-panel.is-active > li {
    animation: dakhlCascadeFade 0.36s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-mega-menu-panel.is-active > li:nth-child(1) { animation-delay: 0.06s; }
.dakhl-mega-menu-panel.is-active > li:nth-child(2) { animation-delay: 0.11s; }
.dakhl-mega-menu-panel.is-active > li:nth-child(3) { animation-delay: 0.16s; }
.dakhl-mega-menu-panel.is-active > li:nth-child(4) { animation-delay: 0.21s; }
.dakhl-mega-menu-panel.is-active > li:nth-child(5) { animation-delay: 0.26s; }
.dakhl-mega-menu-panel.is-active > li:nth-child(6) { animation-delay: 0.31s; }
.dakhl-mega-menu-panel.is-active > li:nth-child(7) { animation-delay: 0.36s; }
.dakhl-mega-menu-panel.is-active > li:nth-child(8) { animation-delay: 0.41s; }
.dakhl-mega-menu-panel.is-active > li:nth-child(n+9) { animation-delay: 0.46s; }

.dakhl-header-box.is-mega-open .dakhl-mega-menu-panel.is-active > li .sub-menu > li {
    animation: dakhlCascadeFade 0.28s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-header-box.is-mega-open .dakhl-mega-menu-panel.is-active > li .sub-menu > li:nth-child(1) { animation-delay: 0.10s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-panel.is-active > li .sub-menu > li:nth-child(2) { animation-delay: 0.14s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-panel.is-active > li .sub-menu > li:nth-child(3) { animation-delay: 0.18s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-panel.is-active > li .sub-menu > li:nth-child(4) { animation-delay: 0.22s; }
.dakhl-header-box.is-mega-open .dakhl-mega-menu-panel.is-active > li .sub-menu > li:nth-child(n+5) { animation-delay: 0.26s; }

.dakhl-header-box.is-mega-open .dakhl-mega-menu-global-banner {
    animation: dakhlCascadeFade 0.4s cubic-bezier(0.16, 1, 0.3, 1) 0.14s both;
}

/* 4. STANDARD MENU DROPDOWNS CASCADE */
.dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item):hover > .sub-menu > li,
.dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item).is-clicked > .sub-menu > li {
    animation: dakhlCascadeFade 0.3s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item) > .sub-menu > li:nth-child(1) { animation-delay: 0.04s; }
.dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item) > .sub-menu > li:nth-child(2) { animation-delay: 0.08s; }
.dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item) > .sub-menu > li:nth-child(3) { animation-delay: 0.12s; }
.dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item) > .sub-menu > li:nth-child(4) { animation-delay: 0.16s; }
.dakhl-main-menu-list > li.menu-item-has-children:not(.dakhl-mega-menu-item) > .sub-menu > li:nth-child(n+5) { animation-delay: 0.20s; }

@media (prefers-reduced-motion: reduce) {
    .dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-card,
    .dakhl-header-box.is-cart-open:not(.is-cart-dismissed) .dakhl-mini-cart-summary-card,
    .dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-cat-card,
    .dakhl-header-box.is-search-open:not(.is-search-dismissed) .dakhl-search-feature-card,
    .dakhl-header-box.is-mega-open .dakhl-mega-menu-tabs-list > li.dakhl-mega-menu-tab,
    .dakhl-header-box.is-mega-open .dakhl-mega-menu-panel.is-active > li {
        animation: none !important;
        opacity: 1 !important;
        transform: none !important;
    }
}
</style>

<header class="<?php echo esc_attr(implode(' ', $header_classes)); ?>">
    <div class="dakhl-container">
        <div class="dakhl-header-box">
            
            <!-- RIGHT: BRAND LOGO -->
            <div class="dakhl-header-brand">
                <a href="<?php echo esc_url(home_url('/')); ?>" class="dakhl-logo-link">
                    <?php if ($logo_type === 'image' && !empty($logo_image)) : ?>
                        <img src="<?php echo esc_url($logo_image); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" class="dakhl-logo-img" width="160" height="<?php echo intval($logo_height); ?>" style="height: <?php echo intval($logo_height); ?>px; max-height: <?php echo intval($logo_height); ?>px; width: auto; object-fit: contain;" loading="eager" fetchpriority="high" decoding="async">
                    <?php else : ?>
                        <div class="dakhl-logo-box">
                            <span class="dakhl-logo-badge" style="<?php echo !empty($logo_badge_color) ? 'background:' . esc_attr($logo_badge_color) . ';' : ''; ?>"><?php echo esc_html($logo_badge); ?></span>
                            <span class="dakhl-logo-text"><?php echo esc_html($logo_text); ?></span>
                        </div>
                    <?php endif; ?>
                </a>
            </div>

            <span class="dakhl-header-divider"></span>

            <!-- CENTER: PRIMARY NAVIGATION -->
            <div class="dakhl-header-nav-wrap">
                <nav class="dakhl-primary-nav">
                    <?php
                    if (has_nav_menu('primary_menu')) {
                        wp_nav_menu([
                            'theme_location' => 'primary_menu',
                            'container'      => false,
                            'menu_class'     => 'dakhl-main-menu-list',
                            'fallback_cb'    => '__return_false',
                            'walker'         => new \Dakhl\Core\MenuWalker(),
                        ]);
                    } else {
                        echo '<ul class="dakhl-main-menu-list">';
                        echo '<li><a href="' . esc_url(admin_url('nav-menus.php')) . '" style="color:#f43f5e;">+ تنظیم منوی اصلی هدر</a></li>';
                        echo '</ul>';
                    }
                    ?>
                </nav>
            </div>

            <!-- LEFT: UTILITIES (SEARCH, USER, PHONE, CART) -->
            <div class="dakhl-header-utilities">
                
                <?php 
                $shop_page_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
                $deals_url = add_query_arg('on_sale', '1', $shop_page_url);
                ?>

                <!-- ACTIONS (SEARCH, USER, PHONE, CART) -->
                <div class="dakhl-header-actions">
                    
                    <!-- SEARCH ICON BUTTON -->
                    <?php if ($show_search === '1') : ?>
                        <button type="button" class="dakhl-header-search-area" title="جستجو در محصولات" aria-label="جستجو">
                            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="7.5"></circle>
                                <path d="m21 21-4.35-4.35"></path>
                            </svg>
                        </button>
                        <input type="hidden" class="dakhl-search-input" value="<?php echo esc_attr(get_search_query()); ?>">
                    <?php endif; ?>

                    <!-- USER LOGIN / PANEL BUTTON -->
                    <?php if ($show_user_panel === '1') : ?>
                        <?php if (is_user_logged_in()) : ?>
                            <a href="<?php echo function_exists('wc_get_page_permalink') ? esc_url(wc_get_page_permalink('myaccount')) : admin_url(); ?>" class="dakhl-user-btn dakhl-user-btn--logged" title="پنل کاربری">
                                <span class="dakhl-user-icon">
                                    <?php echo Helper::get_icon($user_icon); ?>
                                </span>
                                <span class="dakhl-user-text">حساب من</span>
                            </a>
                        <?php else : ?>
                            <a href="<?php echo esc_url($user_btn_url); ?>" class="dakhl-user-btn">
                                <span class="dakhl-user-icon">
                                    <?php echo Helper::get_icon($user_icon); ?>
                                </span>
                                <span class="dakhl-user-text"><?php echo esc_html($user_btn_text); ?></span>
                            </a>
                        <?php endif; ?>
                    <?php endif; ?>

                    <!-- PHONE CONTACT BUTTON -->
                    <?php if ($show_phone === '1') : ?>
                        <a href="tel:<?php echo esc_attr($phone_number); ?>" class="dakhl-action-circle" title="تماس با پشتیبانی">
                            <?php echo Helper::get_icon($phone_icon); ?>
                        </a>
                    <?php endif; ?>

                    <!-- WOOCOMMERCE CART BUTTON -->
                    <?php if ($show_cart === '1') : ?>
                        <div class="dakhl-cart-wrapper">
                            <a href="<?php echo function_exists('wc_get_cart_url') ? esc_url(wc_get_cart_url()) : '#'; ?>" class="dakhl-cart-btn-pill" title="مشاهده سبد خرید">
                                <span class="dakhl-cart-pill-icon">
                                    <?php echo Helper::get_icon($cart_icon); ?>
                                    <?php if ($cart_count > 0) : ?>
                                        <span class="dakhl-cart-badge-dot"></span>
                                    <?php endif; ?>
                                </span>
                                <span class="dakhl-cart-pill-title">سبد خرید</span>
                            </a>
                        </div>
                    <?php endif; ?>

                    <!-- MOBILE MENU TOGGLE -->
                    <button type="button" class="dakhl-mobile-toggle-btn" id="dakhl-mobile-menu-trigger" aria-label="منوی موبایل">
                        <?php echo Helper::get_icon('menu'); ?>
                    </button>

                </div>

            </div>

            <?php if ($show_search === '1') : ?>
            <!-- FULL-WIDTH EXPANDED CREATIVE SEARCH PANEL -->
            <div class="dakhl-header-search-expanded-panel">
                
                <!-- Master Search Input Bar inside Expanded Panel -->
                <div class="dakhl-search-panel-top-bar">
                    <form role="search" method="get" class="dakhl-search-panel-form" action="<?php echo esc_url(home_url('/')); ?>" style="flex: 1 1 auto; display: flex; align-items: center; margin: 0; min-width: 0;">
                        <div class="dakhl-search-panel-input-box" style="width: 100%;">
                            <span class="dakhl-search-panel-search-icon">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                            </span>
                            <input type="search" class="dakhl-search-panel-field" name="s" placeholder="نام محصول، دسته‌بندی یا ویژگی مورد نظر خود را تایپ کنید..." autocomplete="off">
                            <input type="hidden" name="post_type" value="product">
                            <button type="button" class="dakhl-search-panel-clear-btn" title="پاک کردن متن">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                            </button>
                        </div>
                    </form>
                    <button type="button" class="dakhl-search-panel-close-btn" title="بستن جستجو">
                        <span>بستن</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>

                <div class="dakhl-search-panel-container">
                    
                    <!-- VIEW 1: Default Discovery Dashboard (When query is empty or < 2 chars) -->
                    <div class="dakhl-search-default-view">
                        <div class="dakhl-search-discovery-grid">
                            
                            <!-- Col 1: Popular Product Categories with images / icons -->
                            <div class="dakhl-search-disc-col dakhl-search-cats-col">
                                <div class="dakhl-search-sec-heading">
                                    <span class="dakhl-search-sec-icon">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                                    </span>
                                    <h4>دسته‌بندی‌های محبوب</h4>
                                </div>
                                <div class="dakhl-search-cats-grid">
                                    <?php
                                    $prod_categories = get_terms([
                                        'taxonomy'   => 'product_cat',
                                        'hide_empty' => true,
                                        'number'     => 3,
                                        'orderby'    => 'count',
                                        'order'      => 'DESC',
                                    ]);
                                    if (!empty($prod_categories) && !is_wp_error($prod_categories)) :
                                        foreach ($prod_categories as $cat) :
                                            $cat_thumb_id = get_term_meta($cat->term_id, 'thumbnail_id', true);
                                            $cat_img = $cat_thumb_id ? wp_get_attachment_image_url($cat_thumb_id, 'thumbnail') : '';
                                    ?>
                                        <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="dakhl-search-cat-card">
                                            <span class="dakhl-search-cat-avatar">
                                                <?php if ($cat_img) : ?>
                                                    <img src="<?php echo esc_url($cat_img); ?>" alt="<?php echo esc_attr($cat->name); ?>" loading="lazy">
                                                <?php else : ?>
                                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/></svg>
                                                <?php endif; ?>
                                            </span>
                                            <div class="dakhl-search-cat-info">
                                                <span class="dakhl-search-cat-title"><?php echo esc_html($cat->name); ?></span>
                                                <span class="dakhl-search-cat-count"><?php echo esc_html(Helper::to_persian_num($cat->count)); ?> محصول</span>
                                            </div>
                                            <svg class="dakhl-search-cat-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                        </a>
                                    <?php 
                                        endforeach;
                                    endif; 
                                    ?>
                                </div>
                            </div>

                            <!-- Col 2: Middle Column (Wide Promo Banner + Weekly Trending Tags) -->
                            <div class="dakhl-search-disc-col dakhl-search-center-col dakhl-search-trends-col">
                                
                                <!-- Wide Promo Banner Card -->
                                <?php if ($search_enable_banner === '1' && !empty($search_banner_image)) : ?>
                                    <div class="dakhl-search-banner-wide-card">
                                        <a href="<?php echo esc_url($search_banner_url && $search_banner_url !== '#' ? $search_banner_url : $deals_url); ?>" class="dakhl-search-banner-wide-link">
                                            <img src="<?php echo esc_url($search_banner_image); ?>" alt="پیشنهاد ویژه دخل" class="dakhl-search-banner-wide-img" loading="lazy">
                                            <div class="dakhl-search-banner-wide-glow"></div>
                                        </a>
                                    </div>
                                <?php else : ?>
                                    <!-- Fallback Wide Luxury Promo Card -->
                                    <div class="dakhl-search-banner-wide-placeholder">
                                        <div class="dakhl-search-banner-ph-content">
                                            <span class="dakhl-promo-badge">💎 پیشنهاد ویژه فصل</span>
                                            <h3 class="dakhl-promo-head">محصولات اصیل چرم طبیعی دست‌دوز</h3>
                                            <p class="dakhl-promo-sub">کیفیت ماندگار، دوخت ظریف و گارانتی اصالت کالا همراه با ارسال سریع سراسری</p>
                                        </div>
                                        <a href="<?php echo esc_url($shop_page_url); ?>" class="dakhl-promo-cta-btn">
                                            <span>مشاهده محصولات</span>
                                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                        </a>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Col 3: Left Column (Recent Searches + Quick Shortcuts + Store Trust Box) -->
                            <div class="dakhl-search-disc-col dakhl-search-shortcuts-col">
                                
                                <!-- Recent searches (populated dynamically by JS if search history exists) -->
                                <div class="dakhl-recent-searches-section" style="display:none;">
                                    <div class="dakhl-search-sec-heading">
                                        <span class="dakhl-search-sec-icon">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#64748b" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                        </span>
                                        <h4>جستجوهای اخیر شما</h4>
                                        <button type="button" class="dakhl-search-clear-recent-btn">پاک کردن</button>
                                    </div>
                                    <div class="dakhl-recent-searches-tags"></div>
                                </div>

                                <!-- Quick Feature Shortcuts -->
                                <div class="dakhl-search-quick-features-section">
                                    <div class="dakhl-search-sec-heading">
                                        <span class="dakhl-search-sec-icon">
                                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                        </span>
                                        <h4>پیشنهادات و دسترسی سریع</h4>
                                    </div>
                                    
                                    <div class="dakhl-search-feature-cards">
                                        <!-- Deals Card -->
                                        <a href="<?php echo esc_url($deals_url); ?>" class="dakhl-search-feature-card dakhl-feature--deals">
                                            <div class="dakhl-feature-icon-wrap dakhl-feature-icon--deals">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#dc2626" stroke-width="2.2"><path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 3.5z"></path></svg>
                                            </div>
                                            <div class="dakhl-feature-details">
                                                <div class="dakhl-feature-title-row">
                                                    <span class="dakhl-feature-title">تخفیف‌های شگفت‌انگیز</span>
                                                    <span class="dakhl-feature-badge dakhl-feature-badge--red">ویژه</span>
                                                </div>
                                                <span class="dakhl-feature-subtitle">تا ۶۰٪ تخفیف روی منتخب کالاها</span>
                                            </div>
                                            <svg class="dakhl-feature-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                        </a>

                                        <!-- Bestsellers Card -->
                                        <a href="<?php echo esc_url(add_query_arg('orderby', 'popularity', $shop_page_url)); ?>" class="dakhl-search-feature-card dakhl-feature--popular">
                                            <div class="dakhl-feature-icon-wrap dakhl-feature-icon--popular">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                            </div>
                                            <div class="dakhl-feature-details">
                                                <div class="dakhl-feature-title-row">
                                                    <span class="dakhl-feature-title">پرفروش‌ترین محصولات</span>
                                                    <span class="dakhl-feature-badge dakhl-feature-badge--amber">محبوب</span>
                                                </div>
                                                <span class="dakhl-feature-subtitle">محبوب‌ترین انتخاب خریداران</span>
                                            </div>
                                            <svg class="dakhl-feature-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                        </a>

                                        <!-- New Arrivals Card -->
                                        <a href="<?php echo esc_url(add_query_arg('orderby', 'date', $shop_page_url)); ?>" class="dakhl-search-feature-card dakhl-feature--new">
                                            <div class="dakhl-feature-icon-wrap dakhl-feature-icon--new">
                                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#059669" stroke-width="2.2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                                            </div>
                                            <div class="dakhl-feature-details">
                                                <div class="dakhl-feature-title-row">
                                                    <span class="dakhl-feature-title">جدیدترین محصولات</span>
                                                    <span class="dakhl-feature-badge dakhl-feature-badge--green">جدید</span>
                                                </div>
                                                <span class="dakhl-feature-subtitle">کالکشن جدید و ترند این فصل</span>
                                            </div>
                                            <svg class="dakhl-feature-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="15 18 9 12 15 6"></polyline></svg>
                                        </a>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- VIEW 2: Live AJAX Search Results (Appears when query >= 2 chars) -->
                    <div class="dakhl-search-live-view" style="display:none;">
                        <div class="dakhl-search-live-header">
                            <div class="dakhl-search-live-meta">
                                <span class="dakhl-search-live-icon">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                </span>
                                <span class="dakhl-search-live-query-text">نتایج برای «<strong class="dakhl-live-term"></strong>»</span>
                            </div>
                            <button type="button" class="dakhl-search-back-to-default-btn">
                                <span>مشاهده پیشنهادات و دسته‌ها</span>
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
                            </button>
                        </div>
                        
                        <div class="dakhl-ajax-search-results"></div>
                    </div>

                </div>

                <!-- Panel Footer Controls -->
                <div class="dakhl-search-panel-footer">
                    <div class="dakhl-search-footer-shortcuts">
                        <span class="dakhl-footer-key-hint"><kbd>ESC</kbd> برای بستن</span>
                        <span class="dakhl-footer-sep">•</span>
                        <span class="dakhl-footer-key-hint"><kbd>Enter</kbd> برای جستجوی کامل</span>
                    </div>
                    <button type="button" class="dakhl-search-close-panel-btn" title="بستن جستجو">
                        <span>بستن</span>
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                    </button>
                </div>
            </div>
            <?php endif; ?>

            <?php if ($show_cart === '1') : ?>
            <!-- FULL-WIDTH EXPANDED MINI CART PANEL -->
            <div class="dakhl-header-cart-expanded-panel" id="dakhl-header-cart-expanded-panel">
                <div class="dakhl-header-cart-expanded-panel-inner">
                    <?php get_template_part('template-parts/header/mini-cart-panel'); ?>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</header>

