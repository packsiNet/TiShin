<?php
/**
 * The template for displaying 404 pages (not found)
 *
 * @package Dakhl
 */

?>
<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="<?php echo is_rtl() ? 'rtl' : 'ltr'; ?>">
<head>
    <meta charset="<?php bloginfo( 'charset' ); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>۴۰۴ - صفحه یافت نشد | <?php bloginfo( 'name' ); ?></title>
    <?php wp_head(); ?>
    <link rel="stylesheet" href="<?php echo esc_url( get_template_directory_uri() . '/assets/fonts/vazirmatn/Vazirmatn-font-face.css' ); ?>">
</head>
<body <?php body_class( 'dakhl-404-standalone-body' ); ?>>
<?php wp_body_open(); ?>

<main class="dakhl-404-fullscreen-canvas">
    <!-- Animated Matrix Grid & Living Glow Ambient Layers (Full Screen) -->
    <div class="dakhl-matrix-bg-fullscreen"></div>
    <div class="dakhl-gradient-glow dakhl-404-glow-fullscreen-1"></div>
    <div class="dakhl-gradient-glow dakhl-404-glow-fullscreen-2"></div>
    <div class="dakhl-gradient-glow dakhl-404-glow-fullscreen-3"></div>

    <div class="dakhl-container" style="position: relative; z-index: 2; width: 100%;">
        <div class="dakhl-404-center-island">
            
            <!-- Floating Visual Hologram Portal -->
            <div class="dakhl-404-visual-wrap">
                <div class="dakhl-404-hologram-circle">
                    <span class="dakhl-404-num-left">۴</span>
                    <div class="dakhl-404-portal">
                        <div class="dakhl-404-portal-ring"></div>
                        <svg class="dakhl-404-portal-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="12" cy="12" r="10"></circle>
                            <polygon points="16.24 7.76 14.12 14.12 7.76 16.24 9.88 9.88 16.24 7.76"></polygon>
                        </svg>
                    </div>
                    <span class="dakhl-404-num-right">۴</span>
                </div>
            </div>

            <!-- Text Group -->
            <div class="dakhl-404-text-wrap">
                <div class="dakhl-404-pill-tag">
                    <span class="dakhl-404-radar-dot"></span>
                    <span>سیگنال نامعتبر • خطای ۴۰۴</span>
                </div>
                <h1 class="dakhl-404-hero-heading">صفحه‌ای که به دنبال آن بودید یافت نشد!</h1>
                <p class="dakhl-404-hero-sub">این صفحه حذف شده یا آدرس را اشتباه وارد کرده‌اید؛ نگران نباشید، از بخش‌های زیر می‌توانید ادامه دهید.</p>
            </div>

            <!-- Primary & Secondary Actions -->
            <div class="dakhl-404-btn-group">
                <a href="<?php echo esc_url( home_url( '/' ) ); ?>" class="dakhl-404-action-btn dakhl-404-btn-white">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M3 9l9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"></path>
                        <polyline points="9 22 9 12 15 12 15 22"></polyline>
                    </svg>
                    <span>بازگشت به صفحه اصلی</span>
                </a>

                <?php if ( function_exists('wc_get_page_permalink') && wc_get_page_id('shop') > 0 ) : ?>
                    <a href="<?php echo esc_url( wc_get_page_permalink('shop') ); ?>" class="dakhl-404-action-btn dakhl-404-btn-neon">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="9" cy="21" r="1"></circle>
                            <circle cx="20" cy="21" r="1"></circle>
                            <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                        </svg>
                        <span>مشاهده محصولات فروشگاه</span>
                    </a>
                <?php endif; ?>
            </div>

            <!-- Fast Category Shortcuts (Pills) -->
            <div class="dakhl-404-quick-links">
                <span class="dakhl-404-quick-title">پیشنهادهای سریع:</span>
                <a href="<?php echo esc_url( home_url( '/shop' ) ); ?>" class="dakhl-404-quick-pill">🛍️ فروشگاه</a>
                <a href="<?php echo esc_url( home_url( '/articles' ) ); ?>" class="dakhl-404-quick-pill">📚 مقالات</a>
                <a href="<?php echo esc_url( home_url( '/contact' ) ); ?>" class="dakhl-404-quick-pill">📞 تماس با ما</a>
            </div>

        </div>
    </div>
</main>

<?php wp_footer(); ?>
</body>
</html>
