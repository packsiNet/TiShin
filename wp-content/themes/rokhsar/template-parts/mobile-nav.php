<?php
/**
 * Mobile Bottom Navigation Template (Apple-Style Morphing Dock)
 */
if (!defined('ABSPATH')) {
    exit;
}

use Dakhl\Core\Helper;

$layout_style  = Helper::get_option('mobile_bottom_nav_style', 'style-1');
$show_labels   = Helper::get_option('mobile_bottom_nav_show_labels', '1');
$theme         = Helper::get_option('mobile_bottom_nav_theme', 'default');
$bg_color      = Helper::get_option('mobile_bottom_nav_bg_color', '#ffffff');
$text_color    = Helper::get_option('mobile_bottom_nav_text_color', '#64748b');
$active_color  = Helper::get_option('mobile_bottom_nav_active_color', '#0f172a');
$badge_color   = Helper::get_option('mobile_bottom_nav_badge_color', '#ef4444');
$badge_style   = Helper::get_option('mobile_bottom_nav_badge_style', 'dot');
$items_json    = Helper::get_option('mobile_bottom_nav_items', '');

$items = !empty($items_json) ? json_decode($items_json, true) : [];
if (empty($items) || !is_array($items)) {
    $items = [
        [
            'title'       => 'خانه',
            'link'        => home_url('/'),
            'icon_type'   => 'icon',
            'icon'        => 'home',
            'image'       => '',
            'badge'       => 'none',
            'active_rule' => 'home',
        ],
        [
            'title'       => 'دسته‌بندی',
            'link'        => function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : '#',
            'icon_type'   => 'icon',
            'icon'        => 'category',
            'image'       => '',
            'badge'       => 'none',
            'active_rule' => 'shop',
        ],
        [
            'title'       => 'سبد خرید',
            'link'        => function_exists('wc_get_cart_url') ? wc_get_cart_url() : '#',
            'icon_type'   => 'icon',
            'icon'        => 'buy',
            'image'       => '',
            'badge'       => 'cart_count',
            'active_rule' => 'cart',
        ],
        [
            'title'       => 'حساب کاربری',
            'link'        => function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : '#',
            'icon_type'   => 'icon',
            'icon'        => 'profile',
            'image'       => '',
            'badge'       => 'none',
            'active_rule' => 'account',
        ],
    ];
}

$navbar_classes = ['dakhl-bottom-navbar'];
if ($layout_style === 'style-2') {
    $navbar_classes[] = 'style-2';
    $navbar_classes[] = 'hide-labels';
} else {
    $navbar_classes[] = 'style-1';
    if ($show_labels !== '1' && $show_labels !== 1 && $show_labels !== true) {
        $navbar_classes[] = 'hide-labels';
    }
}
if ($theme === 'dark') {
    $navbar_classes[] = 'theme-dark';
} elseif ($theme === 'glass') {
    $navbar_classes[] = 'theme-glass';
}

$inline_styles = [];
if (!empty($text_color)) {
    $inline_styles[] = '--dakhl-bnav-color: ' . esc_attr($text_color);
}
if (!empty($active_color)) {
    $inline_styles[] = '--dakhl-bnav-active-color: ' . esc_attr($active_color);
}
if (!empty($badge_color)) {
    $inline_styles[] = '--dakhl-bnav-badge-color: ' . esc_attr($badge_color);
}
if ($theme === 'custom' && !empty($bg_color)) {
    $inline_styles[] = '--dakhl-bnav-bg: ' . esc_attr($bg_color);
}
$inline_style_attr = !empty($inline_styles) ? ' style="' . esc_attr(implode('; ', $inline_styles)) . ';"' : '';

// Current URL for active link matching
$current_url = home_url(add_query_arg([], $GLOBALS['wp']->request ?? ''));
$current_url = trailingslashit(strtok($current_url, '?'));
?>
<style>
@media (min-width: 769px) {
    #dakhl-mobile-nav,
    .dakhl-bottom-navbar {
        display: none !important;
    }
}
</style>
<div class="<?php echo esc_attr(implode(' ', $navbar_classes)); ?>" id="dakhl-bottom-navbar" data-bnav-theme="<?php echo esc_attr($theme); ?>" data-bnav-style="<?php echo esc_attr($layout_style); ?>"<?php echo $inline_style_attr; ?>>
    <!-- Regular Navigation Layer -->
    <div class="dakhl-dock-nav-layer">
        <?php foreach ($items as $item) :
            $title       = isset($item['title']) ? $item['title'] : '';
            $link        = isset($item['link']) ? trim($item['link']) : '#';
            $icon_type   = isset($item['icon_type']) ? $item['icon_type'] : 'icon';
            $icon        = isset($item['icon']) ? $item['icon'] : 'home';
            $image       = isset($item['image']) ? $item['image'] : '';
            $badge       = isset($item['badge']) ? $item['badge'] : 'none';
            $active_rule = isset($item['active_rule']) ? $item['active_rule'] : 'auto';

            // Resolve standard shortcuts and relative paths
            if ($link === '/' || $link === '[home]') {
                $final_url = home_url('/');
            } elseif ($link === '[shop]' || $link === '/shop' || $link === 'shop') {
                $final_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
            } elseif ($link === '[cart]' || $link === '/cart' || $link === 'cart') {
                $final_url = function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/');
            } elseif ($link === '[account]' || $link === '/my-account' || $link === 'my-account') {
                $final_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('myaccount') : home_url('/my-account/');
            } elseif ($link === '#drawer' || $link === '[drawer]') {
                $final_url = '#drawer';
            } elseif (strpos($link, '/') === 0 && strpos($link, '//') !== 0) {
                $final_url = home_url($link);
            } else {
                $final_url = $link;
            }

            // Check active state
            $is_active = false;
            if ($active_rule === 'home') {
                $is_active = (is_front_page() || is_home());
            } elseif ($active_rule === 'shop') {
                $is_active = (function_exists('is_shop') && (is_shop() || is_product_category() || is_product_tag()));
            } elseif ($active_rule === 'cart') {
                $is_active = (function_exists('is_cart') && is_cart());
            } elseif ($active_rule === 'account') {
                $is_active = (function_exists('is_account_page') && is_account_page());
            } elseif ($active_rule === 'none') {
                $is_active = false;
            } else {
                // Auto detection
                if (!empty($final_url) && $final_url !== '#' && strpos($final_url, '#') !== 0) {
                    $item_clean_url = trailingslashit(strtok($final_url, '?'));
                    if ($item_clean_url === $current_url) {
                        $is_active = true;
                    }
                }
            }

            // Determine if drawer trigger
            $is_drawer = ($final_url === '#drawer');
            $item_class = 'nav-item' . ($is_active ? ' active' : '') . ($is_drawer ? ' dakhl-open-mobile-drawer' : '');
        ?>
            <a href="<?php echo esc_url($final_url); ?>" class="<?php echo esc_attr($item_class); ?>"<?php echo $is_drawer ? ' data-action="open-drawer"' : ''; ?>>
                <div class="nav-icon-wrapper">
                    <?php if ($icon_type === 'image' && !empty($image)) : ?>
                        <img src="<?php echo esc_url($image); ?>" alt="<?php echo esc_attr($title); ?>" class="nav-custom-img">
                    <?php else : ?>
                        <?php echo Helper::get_icon($icon); ?>
                    <?php endif; ?>

                    <?php if ($badge === 'cart_count' && function_exists('WC') && WC()->cart) : ?>
                        <?php 
                            $cart_count = WC()->cart->get_cart_contents_count();
                            if ($cart_count > 0) :
                        ?>
                            <?php if ($badge_style === 'count') : ?>
                                <span class="cart-badge has-count"><?php echo Helper::to_persian_num($cart_count); ?></span>
                            <?php else : ?>
                                <span class="cart-badge"></span>
                            <?php endif; ?>
                        <?php endif; ?>
                    <?php elseif ($badge === 'dot') : ?>
                        <span class="cart-badge"></span>
                    <?php endif; ?>
                </div>
                <?php if (!empty($title)) : ?>
                    <span><?php echo esc_html($title); ?></span>
                <?php endif; ?>
            </a>
        <?php endforeach; ?>
    </div>

    <!-- Morphed Dynamic Island / Live Sales Notification Layer -->
    <div class="dakhl-dock-live-sales-layer" style="display: none;" aria-live="polite">
        <div class="dakhl-dock-sale-thumb"></div>
        <div class="dakhl-dock-sale-details">
            <div class="dakhl-dock-sale-top">
                <span class="dakhl-dock-sale-user"></span>
                <span class="dakhl-dock-sale-time"></span>
            </div>
            <a href="#" class="dakhl-dock-sale-title"></a>
            <div class="dakhl-dock-sale-badge">
                <span class="dakhl-dock-sale-dot"></span>
                <span>خرید موفق و ثبت سفارش لحظه‌ای</span>
            </div>
        </div>
        <button type="button" class="dakhl-dock-sale-close" aria-label="بستن اعلان">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
        </button>
    </div>
</div>

<?php if ($layout_style === 'style-2' && Helper::get_option('footer_mobile_contact_enable', '1') === '1') :
    $support_phone = Helper::get_option('footer_mobile_contact_phone', Helper::get_option('header_phone', '02161930000'));
?>
    <!-- Fallback Support Badge for Style 2 (Only visible if Live Chat is disabled or not rendered on page) -->
    <a href="tel:<?php echo esc_attr(preg_replace('/[^0-9+]/', '', $support_phone)); ?>" class="dakhl-bnav-standalone-support" id="dakhl-bnav-standalone-support" title="تماس با پشتیبانی" aria-label="تماس با پشتیبانی">
        <span class="dakhl-bnav-support-icon">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M5 22C5.53045 22 6.03915 21.7889 6.41423 21.4138C6.7893 21.0388 7 20.5301 7 20V14C7 13.4692 6.7893 12.9605 6.41423 12.5854C6.03915 12.2103 5.53045 12 5 12V11C5 9.14312 5.73751 7.36264 7.05026 6.04989C8.36302 4.73713 10.1435 4 12 4C13.8565 4 15.637 4.73713 16.9498 6.04989C18.2625 7.36264 19 9.14312 19 11V12C18.4696 12 17.9609 12.2103 17.5858 12.5854C17.2107 12.9605 17 13.4692 17 14V20H14C13.7348 20 13.4804 20.105 13.2929 20.2925C13.1054 20.4801 13 20.7344 13 21C13 21.2649 13.1054 21.5192 13.2929 21.7067C13.4804 21.8943 13.7348 22 14 22H19C20.146 21.9962 21.2561 21.5992 22.1443 20.8751C23.0326 20.151 23.6452 19.1437 23.8795 18.0219C24.1138 16.9001 23.9556 15.7318 23.4314 14.7127C22.9072 13.6936 22.0489 12.8855 21 12.4236V11C21 8.61269 20.0518 6.3235 18.364 4.63567C16.6761 2.94785 14.387 2 12 2C9.61306 2 7.32388 2.94785 5.63605 4.63567C3.94822 6.3235 3 8.61269 3 11V12.4236C1.95117 12.8855 1.09281 13.6936 0.568633 14.7127C0.0444543 15.7318 -0.113727 16.9001 0.120569 18.0219C0.354866 19.1437 0.967419 20.151 1.85568 20.8751C2.74394 21.5992 3.854 21.9962 5 22Z" fill="currentColor"/>
            </svg>
        </span>
    </a>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Open drawer if an item links to #drawer or has .dakhl-open-mobile-drawer
    document.addEventListener('click', function(e) {
        var trigger = e.target.closest('a[href="#drawer"], .dakhl-open-mobile-drawer');
        if (trigger) {
            e.preventDefault();
            var drawer = document.getElementById('dakhl-mobile-drawer');
            var overlay = document.getElementById('dakhl-mobile-drawer-overlay');
            if (drawer && overlay) {
                drawer.classList.add('active');
                overlay.classList.add('active');
                document.body.classList.add('dakhl-drawer-open');
                document.body.style.overflow = 'hidden';
            }
        }
    });

    // Style 2: If Live Chat exists, standalone support button triggers chat toggle
    var standaloneSupport = document.getElementById('dakhl-bnav-standalone-support');
    if (standaloneSupport) {
        standaloneSupport.addEventListener('click', function(e) {
            var chatToggle = document.getElementById('dakhl-chat-toggle');
            if (chatToggle) {
                e.preventDefault();
                chatToggle.click();
            }
        });
    }
});
</script>

