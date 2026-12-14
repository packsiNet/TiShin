<?php
/**
 * Mobile Top Header (App style)
 */
if (!defined('ABSPATH')) {
    exit;
}

// Get the logo from Elementor Header or Database
$logo_url = '';
$banner_url = ''; // NEW: To extract banner
$elementor_header_id = \Dakhl\Core\Helper::get_option('elementor_header_id', '');
if (!empty($elementor_header_id) && class_exists('\Elementor\Plugin')) {
    $header_html = \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($elementor_header_id);
    
    // Find all images in the Elementor header
    if (preg_match_all('/<img[^>]+src="([^"]+)"/i', $header_html, $all_images)) {
        if (isset($all_images[1]) && count($all_images[1]) > 0) {
            $logo_url = $all_images[1][0]; // Assume first is logo
            
            // Assume the first image that is not the logo is the banner
            foreach ($all_images[1] as $img_src) {
                if ($img_src !== $logo_url) {
                    $banner_url = $img_src;
                    break;
                }
            }
        }
    }
}

// Fallback to database search if logo not found in Elementor (Cached in Transient)
if (empty($logo_url)) {
    $cached_logo = get_transient('dakhl_mobile_fallback_logo');
    if ($cached_logo !== false) {
        $logo_url = $cached_logo;
    } else {
        global $wpdb;
        $logo_query = $wpdb->get_var("
            SELECT guid FROM $wpdb->posts 
            WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%' 
            AND (post_title LIKE '%logo%' OR post_title LIKE '%amore%' OR post_title LIKE '%atr%')
            ORDER BY post_date DESC LIMIT 1
        ");
        $logo_url = $logo_query ? $logo_query : '';
        set_transient('dakhl_mobile_fallback_logo', $logo_url, DAY_IN_SECONDS);
    }
}

// Fallback for banner if not found in Elementor (Cached in Transient)
if (empty($banner_url)) {
    $cached_banner = get_transient('dakhl_mobile_fallback_banner');
    if ($cached_banner !== false) {
        $banner_url = $cached_banner;
    } else {
        global $wpdb;
        $banner_query = $wpdb->get_var("
            SELECT guid FROM $wpdb->posts 
            WHERE post_type = 'attachment' AND post_mime_type LIKE 'image/%' 
            AND (post_title LIKE '%banner%' OR post_title LIKE '%sale%' OR post_title LIKE '%off%')
            ORDER BY post_date DESC LIMIT 1
        ");
        $banner_url = $banner_query ? $banner_query : '';
        set_transient('dakhl_mobile_fallback_banner', $banner_url, DAY_IN_SECONDS);
    }
}

// Ultimate Fallback to custom logo
if (empty($logo_url)) {
    $custom_logo_id = get_theme_mod('custom_logo');
    if ($custom_logo_id) {
        $logo_image = wp_get_attachment_image_src($custom_logo_id, 'full');
        if ($logo_image) {
            $logo_url = $logo_image[0];
        }
    }
}
$services_enable = \Dakhl\Core\Helper::get_option('mobile_header_services_enable', '1');
$services_json   = \Dakhl\Core\Helper::get_option('mobile_header_services_items', '');
$services_items  = !empty($services_json) ? json_decode($services_json, true) : [];

if (empty($services_items) || !is_array($services_items)) {
    $services_items = [
        ['title' => 'سرویس‌ها', 'icon_type' => 'icon', 'icon' => 'fi-sr-apps', 'image' => '', 'link' => '#', 'is_primary' => '0'],
        ['title' => 'فروشگاه', 'icon_type' => 'icon', 'icon' => 'fi-sr-shop', 'image' => '', 'link' => esc_url(home_url('/')), 'is_primary' => '1'],
        ['title' => 'سوپرمارکت', 'icon_type' => 'icon', 'icon' => 'fi-sr-shopping-cart', 'image' => '', 'link' => '#', 'is_primary' => '0'],
        ['title' => 'طلا و نقره', 'icon_type' => 'icon', 'icon' => 'fi-sr-gem', 'image' => '', 'link' => '#', 'is_primary' => '0'],
        ['title' => 'تخفیف‌ها', 'icon_type' => 'icon', 'icon' => 'discount', 'image' => '', 'link' => '#', 'is_primary' => '0'],
        ['title' => 'بلیط', 'icon_type' => 'icon', 'icon' => 'ticket', 'image' => '', 'link' => '#', 'is_primary' => '0'],
        ['title' => 'گیمینگ', 'icon_type' => 'icon', 'icon' => 'fi-sr-gamepad', 'image' => '', 'link' => '#', 'is_primary' => '0'],
        ['title' => 'موبایل', 'icon_type' => 'icon', 'icon' => 'fi-sr-smartphone', 'image' => '', 'link' => '#', 'is_primary' => '0'],
        ['title' => 'دسته‌بندی', 'icon_type' => 'icon', 'icon' => 'category', 'image' => '', 'link' => '#', 'is_primary' => '0'],
    ];
}

$show_mobile_search = \Dakhl\Core\Helper::get_option('mobile_header_search', '1');
$header_sticky      = \Dakhl\Core\Helper::get_option('header_sticky', '1');
$mobile_classes     = ['dakhl-mobile-top-header'];
if ($header_sticky === '1') {
    $mobile_classes[] = 'is-sticky';
} else {
    $mobile_classes[] = 'not-sticky';
}
?>
<div class="<?php echo esc_attr(implode(' ', $mobile_classes)); ?>" id="mobileHeader">
    
    <?php if ($services_enable === '1' && !empty($services_items)) : ?>
        <!-- Top Services Row (Horizontal Scroll) -->
        <div class="dakhl-mobile-services-wrapper">
            <div class="dakhl-mobile-services">
                <?php foreach ($services_items as $s_item) : 
                    $s_title = isset($s_item['title']) ? $s_item['title'] : '';
                    $s_link = !empty($s_item['link']) ? $s_item['link'] : '#';
                    if ($s_link === '/' || $s_link === '[home]') {
                        $s_link = home_url('/');
                    } elseif ($s_link === '/shop' || $s_link === '[shop]') {
                        $s_link = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
                    } elseif (strpos($s_link, '/') === 0 && strpos($s_link, '//') !== 0) {
                        $s_link = home_url($s_link);
                    }
                    $s_is_primary = !empty($s_item['is_primary']) && ($s_item['is_primary'] === '1' || $s_item['is_primary'] === true);
                    $s_type = isset($s_item['icon_type']) ? $s_item['icon_type'] : 'icon';
                    $s_icon = !empty($s_item['icon']) ? $s_item['icon'] : 'category';
                    $s_image = isset($s_item['image']) ? $s_item['image'] : '';
                ?>
                    <a href="<?php echo esc_url($s_link); ?>" class="service-item<?php echo $s_is_primary ? ' primary-service' : ''; ?>">
                        <div class="service-icon">
                            <?php if ($s_type === 'image' && !empty($s_image)) : ?>
                                <img src="<?php echo esc_url($s_image); ?>" alt="<?php echo esc_attr($s_title); ?>" class="service-img-icon" loading="eager" decoding="async">
                            <?php else : ?>
                                <?php echo \Dakhl\Core\Helper::get_icon($s_icon); ?>
                            <?php endif; ?>
                        </div>
                        <span class="service-text"><?php echo esc_html($s_title); ?></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <?php 
    $mobile_menu_icon = \Dakhl\Core\Helper::get_option('mobile_header_menu_icon', 'menu');
    $search_placeholder_text = \Dakhl\Core\Helper::get_option('mobile_search_placeholder_text', 'جستجو در');
    $search_show_logo = \Dakhl\Core\Helper::get_option('mobile_search_show_logo', '1');
    $search_custom_logo = \Dakhl\Core\Helper::get_option('mobile_search_logo_img', '');
    $search_logo_height = \Dakhl\Core\Helper::get_option('mobile_search_logo_height', '20');
    $final_search_logo = !empty($search_custom_logo) ? $search_custom_logo : $logo_url;
    if ($show_mobile_search === '1') : 
    ?>
        <!-- Search Bar Trigger -->
        <div class="dakhl-mobile-search-wrapper">
            <button type="button" class="dakhl-mobile-menu-btn" id="mobileMenuTriggerBtn" aria-label="منوی سایت">
                <?php echo \Dakhl\Core\Helper::get_icon($mobile_menu_icon); ?>
            </button>
            <div class="dakhl-mobile-search-trigger" id="mobileSearchTrigger">
                <div class="search-icon-trigger">
                    <?php echo \Dakhl\Core\Helper::get_icon('search'); ?>
                </div>
                <div class="search-placeholder-trigger">
                    <span class="search-placeholder-text"><?php echo esc_html($search_placeholder_text); ?></span>
                    <?php if ($search_show_logo === '1' && !empty($final_search_logo)) : ?>
                        <img src="<?php echo esc_url($final_search_logo); ?>" alt="<?php echo esc_attr(get_bloginfo('name')); ?>" class="search-logo" style="height: <?php echo intval($search_logo_height); ?>px !important; max-height: <?php echo intval($search_logo_height); ?>px !important;">
                    <?php elseif ($search_show_logo === '1') : ?>
                        <strong class="search-logo-text"><?php bloginfo('name'); ?></strong>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

</div>

<?php include get_theme_file_path('template-parts/mobile-search-overlay.php'); ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const mobileHeader = document.querySelector('.dakhl-mobile-top-header');
    if (!mobileHeader) return;

    // Ultra-optimized state-tracked scroll handler (zero DOM thrashing, locked 60/120fps)
    let isScrolled = false;
    let ticking = false;
    const collapseThreshold = 20; // Smoothly collapses immediately as user begins scrolling down (matching Digikala)
    const expandThreshold = 10;   // Smoothly expands back when returning to top with 10px hysteresis buffer

    function checkHeaderScroll() {
        if (mobileHeader.classList.contains('not-sticky')) {
            if (isScrolled) {
                isScrolled = false;
                mobileHeader.classList.remove('scrolled');
            }
            ticking = false;
            return;
        }
        const currentY = window.scrollY || window.pageYOffset || 0;
        if (currentY > collapseThreshold) {
            if (!isScrolled) {
                isScrolled = true;
                mobileHeader.classList.add('scrolled');
            }
        } else if (currentY <= expandThreshold) {
            if (isScrolled) {
                isScrolled = false;
                mobileHeader.classList.remove('scrolled');
            }
        }
        ticking = false;
    }

    window.addEventListener('scroll', function() {
        if (!ticking) {
            window.requestAnimationFrame(checkHeaderScroll);
            ticking = true;
        }
    }, { passive: true });

    // Initial check on load
    checkHeaderScroll();

    // Search Overlay Logic
    const searchTrigger = document.getElementById('mobileSearchTrigger');
    const searchOverlay = document.getElementById('dakhlMobileSearchOverlay');
    const closeSearchBtn = document.getElementById('closeMobileSearchBtn');
    const mobileSearchInput = document.getElementById('mobileSearchInput');

    if (searchTrigger && searchOverlay) {
        searchTrigger.addEventListener('click', function() {
            searchOverlay.classList.add('active');
            document.body.style.overflow = 'hidden'; // Prevent background scrolling
            setTimeout(() => {
                if (mobileSearchInput) mobileSearchInput.focus();
            }, 400); // Wait for transition
        });
    }

    if (closeSearchBtn && searchOverlay) {
        closeSearchBtn.addEventListener('click', function() {
            searchOverlay.classList.remove('active');
            document.body.style.overflow = '';
        });
    }

    // Mobile Drawer Logic
    const menuTriggerBtn = document.getElementById('mobileMenuTriggerBtn');
    const mobileDrawer = document.getElementById('dakhl-mobile-drawer');
    const drawerOverlay = document.getElementById('dakhl-mobile-drawer-overlay');
    const drawerCloseBtn = document.getElementById('dakhl-mobile-drawer-close');

    if (menuTriggerBtn && mobileDrawer && drawerOverlay) {
        menuTriggerBtn.addEventListener('click', function() {
            mobileDrawer.classList.add('active');
            drawerOverlay.classList.add('active');
            document.body.classList.add('dakhl-drawer-open');
            document.body.style.overflow = 'hidden';
        });
    }
    
    if (drawerCloseBtn && drawerOverlay) {
        function resetDrawerSubmenus() {
            setTimeout(() => {
                const openToggles = mobileDrawer.querySelectorAll('.dakhl-submenu-toggle.active');
                openToggles.forEach(btn => btn.classList.remove('active'));
                
                const openSubmenus = mobileDrawer.querySelectorAll('.sub-menu.open');
                openSubmenus.forEach(menu => {
                    menu.classList.remove('open');
                    menu.style.maxHeight = '0px';
                });
            }, 800); // Reset after closing animation completes
        }

        drawerCloseBtn.addEventListener('click', function() {
            mobileDrawer.classList.remove('active');
            drawerOverlay.classList.remove('active');
            document.body.classList.remove('dakhl-drawer-open');
            document.body.style.overflow = '';
            resetDrawerSubmenus();
        });
        drawerOverlay.addEventListener('click', function() {
            mobileDrawer.classList.remove('active');
            drawerOverlay.classList.remove('active');
            document.body.classList.remove('dakhl-drawer-open');
            document.body.style.overflow = '';
            resetDrawerSubmenus();
        });
    }

    // AJAX Search for mobile overlay
    let mobileSearchTimeout = null;
    const mobileSearchResults = document.getElementById('mobileSearchResults');
    const mobileSearchDefaultContent = document.getElementById('mobileSearchDefaultContent');
    const ajaxurl = (typeof dakhl_params !== 'undefined') ? dakhl_params.ajax_url : '/wp-admin/admin-ajax.php';

    if (mobileSearchInput) {
        mobileSearchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            if (mobileSearchTimeout) {
                clearTimeout(mobileSearchTimeout);
            }
            
            if (query.length < 3) {
                if (mobileSearchResults) {
                    mobileSearchResults.innerHTML = '';
                    mobileSearchResults.style.display = 'none';
                }
                if (mobileSearchDefaultContent) mobileSearchDefaultContent.style.display = 'block';
                return;
            }
            
            mobileSearchTimeout = setTimeout(function() {
                if (mobileSearchResults) {
                    mobileSearchResults.innerHTML = '<div style="text-align:center; padding: 20px; font-family:\'Vazirmatn\', Tahoma, sans-serif; font-size: 14px; color: #64748b;">در حال جستجو...</div>';
                    mobileSearchResults.style.display = 'block';
                }
                if (mobileSearchDefaultContent) mobileSearchDefaultContent.style.display = 'none';
                
                // Fetch API for AJAX
                const formData = new URLSearchParams();
                formData.append('action', 'dakhl_ajax_search');
                formData.append('s', query);
                
                fetch(ajaxurl, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded'
                    }
                })
                .then(response => response.text())
                .then(html => {
                    if (mobileSearchResults) {
                        mobileSearchResults.innerHTML = html;
                        mobileSearchResults.style.display = 'block';
                    }
                })
                .catch(err => {
                    console.error('Search error:', err);
                    if (mobileSearchResults) {
                        mobileSearchResults.innerHTML = '<div style="text-align:center; padding: 20px; color: #ef4444;">خطا در جستجو.</div>';
                    }
                });
            }, 500);
        });
    }
});
</script>
