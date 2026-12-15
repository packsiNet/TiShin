<!DOCTYPE html>
<html <?php language_attributes(); ?> dir="rtl">
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php wp_head(); ?>
</head>
<body <?php body_class(); ?>>
<?php wp_body_open(); ?>

<?php 
$is_elementor_editor = (class_exists('\Elementor\Plugin') && (\Elementor\Plugin::$instance->preview->is_preview_mode() || \Elementor\Plugin::$instance->editor->is_edit_mode())) || isset($_GET['elementor-preview']);
if (!$is_elementor_editor && \Dakhl\Core\Helper::get_option('preloader_enable', '0') === '1') : 
    $preloader_style   = \Dakhl\Core\Helper::get_option('preloader_style', 'pulse-dot');
    $preloader_bg      = \Dakhl\Core\Helper::get_option('preloader_bg_color', '#000000');
    $preloader_accent  = \Dakhl\Core\Helper::get_option('preloader_accent_color', '#ffffff');
    $preloader_speed   = \Dakhl\Core\Helper::get_option('preloader_speed', 'normal');

    $slide_out_dur = '0.38s';
    $slide_in_dur  = '0.42s';
    $anim_ms       = 380;
    if ($preloader_speed === 'fast') {
        $slide_out_dur = '0.26s';
        $slide_in_dur  = '0.30s';
        $anim_ms       = 260;
    } elseif ($preloader_speed === 'smooth') {
        $slide_out_dur = '0.52s';
        $slide_in_dur  = '0.50s';
        $anim_ms       = 520;
    }
?>
<!-- Dakhl Silky Smooth Dynamic Preloader -->
<style>
:root {
    --dakhl-loader-bg: <?php echo esc_attr($preloader_bg); ?>;
    --dakhl-loader-accent: <?php echo esc_attr($preloader_accent); ?>;
}
html.dakhl-preloader-active,
html.dakhl-preloader-active body {
    overflow: hidden !important;
}
#dakhl-preloader {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background-color: var(--dakhl-loader-bg);
    z-index: 99999999 !important;
    display: flex;
    justify-content: center;
    align-items: center;
    will-change: transform;
    backface-visibility: hidden;
    transform: translate3d(0, 0, 0);
    touch-action: none;
    user-select: none;
    -webkit-user-select: none;
}

/* Silky smooth slide up out of view (luxurious curtain reveal) */
#dakhl-preloader.dakhl-loaded {
    animation: dakhl-loader-slide-out <?php echo $slide_out_dur; ?> cubic-bezier(0.76, 0, 0.24, 1) forwards;
    pointer-events: none !important;
}

#dakhl-preloader.dakhl-loaded > div {
    opacity: 0;
    transform: scale(0.85);
    transition: opacity 0.2s ease, transform 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}

/* Soft slide down into view on link click (luxurious curtain close) */
#dakhl-preloader.dakhl-slide-in {
    display: flex !important;
    opacity: 1 !important;
    visibility: visible !important;
    animation: dakhl-loader-slide-in <?php echo $slide_in_dur; ?> cubic-bezier(0.33, 1, 0.68, 1) forwards;
}

#dakhl-preloader.dakhl-slide-in > div {
    opacity: 1;
    transform: scale(1);
    transition: opacity 0.3s ease, transform 0.3s ease;
}

@keyframes dakhl-loader-slide-out {
    0% { transform: translate3d(0, 0, 0); }
    100% { transform: translate3d(0, -100%, 0); }
}

@keyframes dakhl-loader-slide-in {
    0% { transform: translate3d(0, -100%, 0); }
    100% { transform: translate3d(0, 0, 0); }
}

/* Style 1: Pulse Dot */
.dakhl-loader-pulse-dot {
    position: relative;
    width: 36px;
    height: 36px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.dakhl-pulse-core {
    width: 14px;
    height: 14px;
    background-color: var(--dakhl-loader-accent);
    border-radius: 50%;
    box-shadow: 0 0 16px var(--dakhl-loader-accent);
    animation: dakhl-dot-pulse 0.85s infinite ease-in-out alternate;
}
.dakhl-pulse-ring {
    position: absolute;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    border: 2px solid var(--dakhl-loader-accent);
    opacity: 0;
    animation: dakhl-ring-pulse 1.7s infinite cubic-bezier(0.2, 0.8, 0.2, 1);
}
@keyframes dakhl-dot-pulse {
    0% { transform: scale(0.65); opacity: 0.4; }
    100% { transform: scale(1.15); opacity: 1; }
}
@keyframes dakhl-ring-pulse {
    0% { transform: scale(0.35); opacity: 0.8; }
    100% { transform: scale(1.6); opacity: 0; }
}

/* Style 2: Dual Spinner */
.dakhl-loader-dual-spinner {
    position: relative;
    width: 46px;
    height: 46px;
}
.dakhl-spinner-outer {
    position: absolute;
    inset: 0;
    border-radius: 50%;
    border: 3px solid transparent;
    border-top-color: var(--dakhl-loader-accent);
    border-right-color: var(--dakhl-loader-accent);
    animation: dakhl-spin-cw 0.9s cubic-bezier(0.68, -0.55, 0.27, 1.55) infinite;
    filter: drop-shadow(0 0 6px var(--dakhl-loader-accent));
}
.dakhl-spinner-inner {
    position: absolute;
    inset: 8px;
    border-radius: 50%;
    border: 2.5px solid transparent;
    border-bottom-color: var(--dakhl-loader-accent);
    border-left-color: var(--dakhl-loader-accent);
    opacity: 0.75;
    animation: dakhl-spin-ccw 0.7s linear infinite;
}
@keyframes dakhl-spin-cw {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
@keyframes dakhl-spin-ccw {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(-360deg); }
}

/* Style 3: Wave Bars */
.dakhl-loader-wave-bars {
    display: flex;
    align-items: center;
    gap: 6px;
    height: 36px;
}
.dakhl-loader-wave-bars span {
    width: 4px;
    height: 10px;
    background-color: var(--dakhl-loader-accent);
    border-radius: 4px;
    box-shadow: 0 0 10px var(--dakhl-loader-accent);
    animation: dakhl-wave-anim 1s ease-in-out infinite;
}
.dakhl-loader-wave-bars span:nth-child(1) { animation-delay: 0.0s; }
.dakhl-loader-wave-bars span:nth-child(2) { animation-delay: 0.15s; }
.dakhl-loader-wave-bars span:nth-child(3) { animation-delay: 0.3s; }
.dakhl-loader-wave-bars span:nth-child(4) { animation-delay: 0.45s; }
.dakhl-loader-wave-bars span:nth-child(5) { animation-delay: 0.6s; }
@keyframes dakhl-wave-anim {
    0%, 100% { height: 8px; opacity: 0.3; }
    50% { height: 30px; opacity: 1; transform: scaleY(1.1); }
}

/* Style 4: Quantum Cosmic Orbit */
.dakhl-loader-quantum-orbit {
    position: relative;
    width: 52px;
    height: 52px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.dakhl-quantum-core {
    width: 11px;
    height: 11px;
    background-color: var(--dakhl-loader-accent);
    border-radius: 50%;
    box-shadow: 0 0 14px var(--dakhl-loader-accent);
    animation: dakhl-dot-pulse 0.85s infinite ease-in-out alternate;
}
.dakhl-quantum-ring {
    position: absolute;
    width: 46px;
    height: 46px;
    border-radius: 50%;
    border: 1.5px dashed var(--dakhl-loader-accent);
    opacity: 0.35;
    animation: dakhl-spin-cw 8s linear infinite;
}
.dakhl-quantum-satellite {
    position: absolute;
    width: 7px;
    height: 7px;
    background-color: var(--dakhl-loader-accent);
    border-radius: 50%;
    box-shadow: 0 0 8px var(--dakhl-loader-accent);
    top: 50%;
    left: 50%;
    margin: -3.5px 0 0 -3.5px;
}
.dakhl-sat-1 {
    animation: dakhl-orbit-1 1.5s infinite cubic-bezier(0.45, 0.05, 0.55, 0.95);
}
.dakhl-sat-2 {
    animation: dakhl-orbit-2 1.5s infinite cubic-bezier(0.45, 0.05, 0.55, 0.95);
    animation-delay: -0.5s;
}
.dakhl-sat-3 {
    animation: dakhl-orbit-3 1.5s infinite cubic-bezier(0.45, 0.05, 0.55, 0.95);
    animation-delay: -1.0s;
}
@keyframes dakhl-orbit-1 {
    0%   { transform: rotate(0deg) translateX(22px) rotate(0deg) scale(0.6); opacity: 0.4; }
    50%  { transform: rotate(180deg) translateX(22px) rotate(-180deg) scale(1.15); opacity: 1; }
    100% { transform: rotate(360deg) translateX(22px) rotate(-360deg) scale(0.6); opacity: 0.4; }
}
@keyframes dakhl-orbit-2 {
    0%   { transform: rotate(120deg) translateX(22px) rotate(-120deg) scale(0.6); opacity: 0.4; }
    50%  { transform: rotate(300deg) translateX(22px) rotate(-300deg) scale(1.15); opacity: 1; }
    100% { transform: rotate(480deg) translateX(22px) rotate(-480deg) scale(0.6); opacity: 0.4; }
}
@keyframes dakhl-orbit-3 {
    0%   { transform: rotate(240deg) translateX(22px) rotate(-240deg) scale(0.6); opacity: 0.4; }
    50%  { transform: rotate(420deg) translateX(22px) rotate(-420deg) scale(1.15); opacity: 1; }
    100% { transform: rotate(600deg) translateX(22px) rotate(-600deg) scale(0.6); opacity: 0.4; }
}
</style>
<div id="dakhl-preloader">
    <?php if ($preloader_style === 'dual-spinner') : ?>
        <div class="dakhl-loader-dual-spinner">
            <div class="dakhl-spinner-outer"></div>
            <div class="dakhl-spinner-inner"></div>
        </div>
    <?php elseif ($preloader_style === 'wave-bars') : ?>
        <div class="dakhl-loader-wave-bars">
            <span></span>
            <span></span>
            <span></span>
            <span></span>
            <span></span>
        </div>
    <?php elseif ($preloader_style === 'quantum-orbit') : ?>
        <div class="dakhl-loader-quantum-orbit">
            <div class="dakhl-quantum-core"></div>
            <div class="dakhl-quantum-satellite dakhl-sat-1"></div>
            <div class="dakhl-quantum-satellite dakhl-sat-2"></div>
            <div class="dakhl-quantum-satellite dakhl-sat-3"></div>
            <div class="dakhl-quantum-ring"></div>
        </div>
    <?php else : // default pulse-dot ?>
        <div class="dakhl-loader-pulse-dot">
            <div class="dakhl-pulse-core"></div>
            <div class="dakhl-pulse-ring"></div>
        </div>
    <?php endif; ?>
</div>
<script>
(function() {
    var preloader = document.getElementById('dakhl-preloader');
    if (!preloader) return;

    var animDuration = <?php echo (int) $anim_ms; ?>;
    var hasHidden = false;

    // Lock page scroll while preloader is active to prevent awkward shifting & touch events
    document.documentElement.classList.add('dakhl-preloader-active');

    function hidePreloader() {
        if (hasHidden) return;
        hasHidden = true;

        // Double requestAnimationFrame ensures browser layout engine has finalized styles and paints
        requestAnimationFrame(function() {
            requestAnimationFrame(function() {
                document.documentElement.classList.remove('dakhl-preloader-active');
                preloader.classList.remove('dakhl-slide-in');
                preloader.classList.add('dakhl-loaded');

                setTimeout(function() {
                    if (preloader) {
                        preloader.style.display = 'none';
                    }
                }, animDuration + 80);
            });
        });
    }

    // --- Synchronize with All Assets, Images, Fonts, and Elementor Widgets ---
    function syncAndDismiss() {
        var isDismissed = false;
        function doDismiss() {
            if (isDismissed) return;
            isDismissed = true;
            hidePreloader();
        }

        // Safety timeout (4.0s failsafe in case a 3rd-party tracker or external CDN hangs)
        var failsafeTimer = setTimeout(doDismiss, 4000);

        function whenWindowReady() {
            var promises = [];

            // 1. Web Fonts Readiness (e.g., Vazirmatn / Icon fonts)
            if (document.fonts && document.fonts.ready) {
                var fontPromise = Promise.race([
                    document.fonts.ready,
                    new Promise(function(res) { setTimeout(res, 600); })
                ]).catch(function() {});
                promises.push(fontPromise);
            }

            // 2. Critical Viewport Images (Ensure above-the-fold images are loaded & decoded)
            try {
                var vh = window.innerHeight || 800;
                var imgs = document.querySelectorAll('img');
                var criticalImgs = [];
                for (var i = 0; i < imgs.length && criticalImgs.length < 8; i++) {
                    var img = imgs[i];
                    var rect = img.getBoundingClientRect();
                    if (rect.top < vh * 1.5 && rect.bottom > 0) {
                        if (!img.complete) {
                            criticalImgs.push(img);
                        } else if (img.decode) {
                            promises.push(img.decode().catch(function() {}));
                        }
                    }
                }

                if (criticalImgs.length > 0) {
                    var imgPromises = criticalImgs.map(function(img) {
                        return new Promise(function(resolve) {
                            if (img.complete) return resolve();
                            img.addEventListener('load', resolve, { once: true });
                            img.addEventListener('error', resolve, { once: true });
                        });
                    });
                    promises.push(
                        Promise.race([
                            Promise.all(imgPromises),
                            new Promise(function(res) { setTimeout(res, 800); })
                        ])
                    );
                }
            } catch (e) {}

            // 3. Widget & Elementor Layout Stabilization Buffer
            // Give Swiper sliders, flex grids, and Elementor widget handlers time to compute geometry
            var layoutSettleDelay = 80;
            if (window.elementorFrontend || window.jQuery) {
                layoutSettleDelay = 140;
            }

            Promise.all(promises).then(function() {
                setTimeout(function() {
                    clearTimeout(failsafeTimer);
                    doDismiss();
                }, layoutSettleDelay);
            }).catch(function() {
                clearTimeout(failsafeTimer);
                doDismiss();
            });
        }

        // Must wait for window.load (stylesheets, scripts, and initial DOM images fully loaded)
        if (document.readyState === 'complete') {
            whenWindowReady();
        } else {
            window.addEventListener('load', whenWindowReady, { once: true });
        }
    }

    syncAndDismiss();

    // Support browser back/forward cache (pageshow)
    window.addEventListener('pageshow', function(e) {
        if (e.persisted) {
            hasHidden = true;
            document.documentElement.classList.remove('dakhl-preloader-active');
            preloader.classList.remove('dakhl-slide-in');
            preloader.classList.add('dakhl-loaded');
            preloader.style.display = 'none';
        }
    });

    // --- Helper: Normalize URL ---
    function normalizeUrl(url) {
        try {
            var u = new URL(url, window.location.origin);
            return decodeURIComponent(u.origin + u.pathname + u.search);
        } catch(e) {
            return url;
        }
    }

    // --- Slide Down Curtain on Link Click (Page Exit Navigation) ---
    document.addEventListener('click', function(e) {
        var link = e.target.closest('a');
        if (!link || e.defaultPrevented) return;
        if (e.ctrlKey || e.metaKey || e.shiftKey || e.altKey || e.button !== 0) return;

        var href = link.href;
        var hrefAttr = link.getAttribute('href');

        // Ignore empty, hash, target blank, download, protocols
        if (!href || !hrefAttr || hrefAttr === '#' || hrefAttr.startsWith('#')) return;
        if (link.target === '_blank' || link.hasAttribute('download') || href.startsWith('javascript:') || href.startsWith('mailto:') || href.startsWith('tel:')) return;

        // Ignore same page clicks
        if (normalizeUrl(href) === normalizeUrl(window.location.href)) return;

        try {
            var urlObj = new URL(href, window.location.origin);
            if (urlObj.origin !== window.location.origin) return;
            if (decodeURIComponent(urlObj.pathname) === decodeURIComponent(window.location.pathname) && urlObj.search === window.location.search) return;
        } catch (err) { return; }

        // Ignore direct media/image/document file links
        if (/\.(jpe?g|png|gif|webp|svg|bmp|ico|pdf|zip|rar|mp4|webm|mp3|docx?|xlsx?)$/i.test(urlObj.pathname)) return;

        // Ignore admin, cart actions, modals, image triggers, and filters
        if (href.indexOf('/wp-admin') !== -1 || href.indexOf('/wp-login') !== -1 || href.indexOf('add-to-cart') !== -1 || href.indexOf('logout') !== -1 || href.indexOf('remove_item') !== -1) return;
        if (link.closest('.dakhl-modal, .dakhl-unified-modal-overlay, .dakhl-gallery-modal, .dakhl-custom-sort-dropdown, .woocommerce-MyAccount-navigation, .dakhl-shop-sidebar, .dakhl-sort-option, .dakhl-active-filters-area, .widget, .woocommerce-pagination, .page-numbers, .dakhl-mobile-filter-bar, .dakhl-buyer-img-trigger, .dakhl-buyer-images-list, [data-full-img], [data-modal-target]')) return;

        e.preventDefault();
        hasHidden = false;
        document.documentElement.classList.add('dakhl-preloader-active');
        preloader.style.display = 'flex';
        preloader.classList.remove('dakhl-loaded');
        preloader.classList.add('dakhl-slide-in');

        // Navigation failsafe: If navigation is cancelled or stalled, reopen curtain after 3.5s
        var navFailsafe = setTimeout(function() {
            hidePreloader();
        }, 3500);

        // Soft curtain slide before redirecting
        setTimeout(function() {
            window.location.href = href;
        }, animDuration);
    });
})();
</script>
<!-- End Dakhl Preloader -->
<?php endif; ?>

<div id="page" class="site-dakhl-wrapper">
    
    <!-- Render Top Announcement / Promo Bar (GIF / Animated Text) -->
    <?php get_template_part('template-parts/header/top-bar'); ?>
    
    <!-- Render Theme Header (Elementor or Classic) -->
    <div class="dakhl-desktop-header-wrapper">
        <?php 
        $elementor_header_id = \Dakhl\Core\Helper::get_option('elementor_header_id', '');
        if (!empty($elementor_header_id) && class_exists('\Elementor\Plugin')) {
            echo '<header class="dakhl-elementor-header-wrapper">';
            echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($elementor_header_id);
            echo '</header>';
        } else {
            // Fallback to classic header
            get_template_part('template-parts/header/navbar'); 
        }
        ?>
    </div>

    <div id="dakhl-mobile-header-section">
        <?php get_template_part('template-parts/mobile-header'); ?>
    </div>

    <!-- Render Mobile Offcanvas Drawer -->
    <?php get_template_part('template-parts/header/mobile-menu'); ?>

    <div id="content" class="site-content">
        <?php do_action('tishin_rokhsar_section', 'header'); ?>
