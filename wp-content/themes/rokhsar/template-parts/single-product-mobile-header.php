<?php
/**
 * Mobile Top Header for Single Product Page
 */
if (!defined('ABSPATH')) {
    exit;
}
?>
<div class="dakhl-sp-mobile-header">
    <div class="dakhl-sp-header-inner">
        <!-- Right side (Close/Back button) -->
        <div class="dakhl-sp-header-right">
            <a href="#" class="dakhl-sp-back-btn" onclick="event.preventDefault(); (document.referrer && document.referrer.indexOf(window.location.host) !== -1) ? history.back() : window.location.href='<?php echo esc_url(home_url('/')); ?>';">
                <?php echo file_get_contents(get_theme_file_path('assets/icons/fi-sr-cross.svg')); ?>
            </a>
        </div>
        
        <!-- Left side: Cart & Search -->
        <div class="dakhl-sp-header-left">
            <button type="button" class="dakhl-sp-search-btn" onclick="document.getElementById('mobileSearchTrigger') ? document.getElementById('mobileSearchTrigger').click() : null;">
                <?php echo file_get_contents(get_theme_file_path('assets/icons/search.svg')); ?>
            </button>
            
            <a href="<?php echo function_exists('wc_get_cart_url') ? esc_url(wc_get_cart_url()) : '#'; ?>" class="dakhl-sp-cart-btn">
                <?php echo file_get_contents(get_theme_file_path('assets/icons/buy.svg')); ?>
                <?php if (function_exists('WC') && WC()->cart) : ?>
                    <?php 
                        $cart_count = WC()->cart->get_cart_contents_count();
                        // Only show the dot badge if cart is not empty
                    ?>
                    <span class="sp-cart-badge-dot" style="<?php echo $cart_count > 0 ? 'display:block;' : 'display:none;'; ?>"></span>
                <?php else: ?>
                    <span class="sp-cart-badge-dot" style="display:none;"></span>
                <?php endif; ?>
            </a>
        </div>
    </div>
</div>
