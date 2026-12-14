<?php
/**
 * Dakhl Theme - Custom High-End Empty Cart Page
 */
defined( 'ABSPATH' ) || exit;
?>

<div class="dakhl-empty-cart-section">
    <div class="dakhl-container">
        <div class="dakhl-empty-cart-pro-card">
            <!-- Animated Matrix Grid & Glow Background Layers -->
            <div class="dakhl-matrix-bg"></div>
            <div class="dakhl-gradient-glow"></div>

            <div class="dakhl-empty-cart-right">
                <div class="dakhl-empty-cart-icon-box">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                        <line x1="3" y1="6" x2="21" y2="6"></line>
                        <path d="M16 10a4 4 0 0 1-8 0"></path>
                    </svg>
                </div>
                <div class="dakhl-empty-cart-info">
                    <h2 class="dakhl-empty-cart-title">سبد خرید شما خالی است!</h2>
                    <p class="dakhl-empty-cart-desc">می‌توانید برای مشاهده محصولات متنوع و تخفیف‌ها به فروشگاه سر بزنید.</p>
                </div>
            </div>

            <?php if ( wc_get_page_id( 'shop' ) > 0 ) : ?>
                <div class="dakhl-empty-cart-left">
                    <a href="<?php echo esc_url( apply_filters( 'woocommerce_return_to_shop_redirect', wc_get_page_permalink( 'shop' ) ) ); ?>" class="dakhl-empty-cart-btn">
                        <span>مشاهده محصولات فروشگاه</span>
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php
/**
 * Hook to render recently viewed / recommended products below empty state
 */
do_action( 'woocommerce_cart_is_empty' );
