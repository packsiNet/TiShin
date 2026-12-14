<?php
/**
 * Dakhl Theme Header Navbar Template Part - Style 2 (Modern Luxury)
 * 
 * Design: Right Logo, Center Smart Search, Left Glass Actions, Spaced Bottom Menu.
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
$search_placeholder = Helper::get_option('header_search_placeholder', 'جستجو در محصولات و برندها...');

$show_cart          = Helper::get_option('header_show_cart', '1');
$cart_count         = Helper::get_cart_count();

$show_phone         = Helper::get_option('header_show_phone', '1');
$phone_number       = Helper::get_option('header_phone_number', '021-12345678');
$phone_number_fa    = Helper::to_persian_num($phone_number);

$show_user_panel    = Helper::get_option('header_show_user_panel', '1');
$user_btn_text      = Helper::get_option('header_user_btn_text', 'ورود / عضویت');
$user_btn_url       = Helper::get_option('header_user_btn_url', '#');

$header_sticky      = Helper::get_option('header_sticky', '1');
$header_blur        = Helper::get_option('header_blur_effect', '1');

$header_classes = ['dakhl-header-wrapper', 'dakhl-header-style-2'];
if ($header_sticky === '1') {
    $header_classes[] = 'is-sticky';
}
if ($header_blur === '1') {
    $header_classes[] = 'has-blur';
}

// Outline Icons for Luxury Style
$icon_user_outline = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>';
$icon_cart_outline = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path><line x1="3" y1="6" x2="21" y2="6"></line><path d="M16 10a4 4 0 0 1-8 0"></path></svg>';
$icon_phone_outline = '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>';
$icon_search_outline = '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>';
?>

<header class="<?php echo esc_attr(implode(' ', $header_classes)); ?>">
    <div class="dakhl-container">
        
        <!-- TOP ROW: LOGO (Right), SEARCH (Center), ACTIONS (Left) -->
        <div class="dakhl-header-top dakhl-header-top-style-2">
            
            <!-- RIGHT: BRAND LOGO -->
            <div class="dakhl-header-right">
                <div class="dakhl-header-logo-area">
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="dakhl-logo-link dakhl-logo-luxury">
                        <?php if ($logo_type === 'image' && !empty($logo_image)) : ?>
                            <img src="<?php echo esc_url($logo_image); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" class="dakhl-logo-img dakhl-logo-img-large" style="height: <?php echo intval($logo_height); ?>px; max-height: <?php echo intval($logo_height); ?>px; width: auto; object-fit: contain;">
                        <?php else : ?>
                            <div class="dakhl-logo-box dakhl-logo-box-luxury">
                                <span class="dakhl-logo-badge" style="<?php echo !empty($logo_badge_color) ? 'background:' . esc_attr($logo_badge_color) . ';' : ''; ?>"><?php echo esc_html($logo_badge); ?></span>
                                <span class="dakhl-logo-text"><?php echo esc_html($logo_text); ?></span>
                            </div>
                        <?php endif; ?>
                    </a>
                </div>
            </div>

            <!-- CENTER: SMART SEARCH -->
            <div class="dakhl-header-center">
                <?php if ($show_search === '1') : ?>
                    <div class="dakhl-header-search-area dakhl-search-luxury">
                        <form role="search" method="get" class="dakhl-search-form" action="<?php echo esc_url(home_url('/')); ?>">
                            <span class="dakhl-search-icon">
                                <?php echo $icon_search_outline; ?>
                            </span>
                            <input type="search" class="dakhl-search-input" placeholder="<?php echo esc_attr($search_placeholder); ?>" value="<?php echo get_search_query(); ?>" name="s" autocomplete="off">
                        </form>
                    </div>
                <?php endif; ?>
            </div>

            <!-- LEFT: GLASS ACTIONS -->
            <div class="dakhl-header-left">
                <div class="dakhl-header-actions dakhl-actions-luxury">
                    
                    <!-- USER LOGIN / PANEL BUTTON -->
                    <?php if ($show_user_panel === '1') : ?>
                        <a href="<?php echo esc_url($user_btn_url); ?>" class="dakhl-btn-glass dakhl-user-btn-luxury">
                            <span class="dakhl-btn-icon"><?php echo $icon_user_outline; ?></span>
                            <span class="dakhl-btn-text"><?php echo esc_html($user_btn_text); ?></span>
                        </a>
                    <?php endif; ?>

                    <!-- PHONE CONTACT BUTTON -->
                    <?php if ($show_phone === '1') : ?>
                        <a href="tel:<?php echo esc_attr($phone_number); ?>" class="dakhl-btn-glass dakhl-btn-circle-luxury" title="تماس با پشتیبانی">
                            <?php echo $icon_phone_outline; ?>
                        </a>
                    <?php endif; ?>

                    <!-- WOOCOMMERCE CART BUTTON -->
                    <?php if ($show_cart === '1') : ?>
                        <a href="<?php echo function_exists('wc_get_cart_url') ? esc_url(wc_get_cart_url()) : '#'; ?>" class="dakhl-btn-glass dakhl-btn-circle-luxury dakhl-cart-btn-luxury">
                            <?php echo $icon_cart_outline; ?>
                            <?php if ($cart_count > 0) : ?>
                                <span class="dakhl-badge-glass"><?php echo esc_html(Helper::to_persian_num($cart_count)); ?></span>
                            <?php endif; ?>
                        </a>
                    <?php endif; ?>

                    <!-- MOBILE MENU TOGGLE -->
                    <button type="button" class="dakhl-btn-glass dakhl-btn-circle-luxury dakhl-mobile-toggle-btn" id="dakhl-mobile-menu-trigger">
                        <?php echo Helper::get_icon('menu'); ?>
                    </button>

                </div>
            </div>

        </div>

        <!-- BOTTOM ROW: LUXURY MENU -->
        <div class="dakhl-header-bottom dakhl-header-bottom-style-2">
            <div class="dakhl-header-nav-container">
                <nav class="dakhl-primary-nav dakhl-nav-luxury">
                    <?php
                    if (has_nav_menu('primary_menu')) {
                        wp_nav_menu([
                            'theme_location' => 'primary_menu',
                            'container'      => false,
                            'menu_class'     => 'dakhl-main-menu-list dakhl-menu-list-luxury',
                            'fallback_cb'    => '__return_false',
                            'walker'         => new \Dakhl\Core\MenuWalker(),
                        ]);
                    } else {
                        echo '<ul class="dakhl-main-menu-list dakhl-menu-list-luxury">';
                        echo '<li><a href="' . esc_url(admin_url('nav-menus.php')) . '" style="color:#f43f5e;">+ تنظیم منوی اصلی هدر</a></li>';
                        echo '</ul>';
                    }
                    ?>
                </nav>
            </div>
        </div>

    </div>
</header>
