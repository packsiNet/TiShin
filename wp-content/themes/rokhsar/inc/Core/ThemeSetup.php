<?php
namespace Dakhl\Core;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Core Theme Setup & Asset Management
 */
class ThemeSetup {

    public function __construct() {
        $this->register_hooks();
    }

    public function register_hooks() {
        add_action('after_setup_theme', [$this, 'setup_theme_supports']);
        add_action('wp_head', [$this, 'preload_critical_assets'], 1);
        add_action('wp_enqueue_scripts', [$this, 'enqueue_frontend_assets']);
        add_action('admin_enqueue_scripts', [$this, 'enqueue_admin_assets']);
        add_action('wp_head', [$this, 'render_seo_meta_tags'], 2);
        add_action('wp_head', [$this, 'output_custom_inline_css'], 999);
        add_action('admin_head', [$this, 'output_custom_inline_css'], 999);
        add_action('widgets_init', [$this, 'register_sidebars']);
        
        // Allow Font Uploads (WOFF, WOFF2, TTF, OTF, EOT)
        add_filter('upload_mimes', [$this, 'allow_font_mime_types']);
        add_filter('wp_check_filetype_and_ext', [$this, 'fix_font_filetype_and_ext'], 10, 5);
        
        // Filter in-stock products
        add_action('woocommerce_product_query', [$this, 'filter_in_stock_products'], 10);
        add_action('pre_get_posts', [$this, 'filter_in_stock_products'], 10);

        // Order products: In-stock first, out-of-stock last (preserves chosen ordering)
        add_filter('posts_clauses', [$this, 'order_products_by_stock_status'], 2000, 2);

        // Preserve in-stock filter in WooCommerce layered nav links
        add_filter('woocommerce_layered_nav_link', [$this, 'preserve_instock_in_layered_nav_link']);
        
        // Disable Gutenberg Widgets (Revert to Classic)
        add_filter('use_widgets_block_editor', '__return_false');

        // Prevent woo-variation-swatches from clearing/deselecting swatches on re-click
        add_filter('woo_variation_swatches_js_options', function($options) {
            if (is_array($options)) {
                $options['clear_on_reselect'] = false;
            }
            return $options;
        });
        
        // Replace WooCommerce default breadcrumb (hide the default one)
        remove_action('woocommerce_before_main_content', 'woocommerce_breadcrumb', 20);
        
        // Initialize Auth System (SMS Login)
        new Auth();

        // Initialize Custom Login URL & Admin Security (WPS Hide Login native)
        new CustomLogin();

        // Initialize Affiliate Marketing System (همکاری در فروش)
        AffiliateDB::init();
        Affiliate::init();
        if (is_admin()) {
            \Dakhl\Admin\AffiliateAdmin::init();
        }

        // Initialize Native Wallet System (سیستم کیف پول بومی دخل)
        WalletDB::init();
        Wallet::init();
        if (is_admin()) {
            \Dakhl\Admin\WalletAdmin::init();
        }

        // Remove WP News and Events dashboard widgets to prevent localhost hanging in Iran
        add_action('wp_dashboard_setup', [$this, 'disable_slow_dashboard_widgets']);

        // Suppress all WP admin notices, plugin errors, and update nags on all Dakhl pages
        add_action('in_admin_header', [$this, 'suppress_notices_on_dakhl_pages'], 1);

        // Hide default 'Uncategorized' and empty categories from WooCommerce widgets
        add_filter('woocommerce_product_categories_widget_args', function($args) {
            $default_cat_id = get_option('default_product_cat');
            if ($default_cat_id) {
                // Keep existing excludes if any
                $args['exclude'] = isset($args['exclude']) ? $args['exclude'] . ',' . $default_cat_id : $default_cat_id;
            }
            $args['hide_empty'] = 1; // Force hide empty categories
            return $args;
        });

        // Fast Performance & Anti-Hang Optimizations
        $this->setup_performance_optimizations();

        // Initialize Dakhl Turbo Page Cache Engine (with automated Cron & Storage protection)
        PageCache::init();

        // Auto-purge Dakhl HTML cache on post/Elementor/theme options changes
        add_action('save_post', [$this, 'clear_page_cache']);
        add_action('edit_post', [$this, 'clear_page_cache']);
        add_action('delete_post', [$this, 'clear_page_cache']);
        add_action('wp_trash_post', [$this, 'clear_page_cache']);
        add_action('clean_post_cache', [$this, 'clear_page_cache']);
        add_action('elementor/editor/after_save', [$this, 'clear_page_cache']);
        add_action('elementor/core/files/clear_cache', [$this, 'clear_page_cache']);
        add_action('update_option_dakhl_theme_options', [$this, 'clear_page_cache']);
        add_action('customize_save_after', [$this, 'clear_page_cache']);
        add_action('wp_update_nav_menu', [$this, 'clear_page_cache']);
        add_action('created_product_cat', [$this, 'clear_page_cache']);
        add_action('edited_product_cat', [$this, 'clear_page_cache']);
        add_action('delete_product_cat', [$this, 'clear_page_cache']);
        add_action('woocommerce_update_product', [$this, 'clear_page_cache']);
        add_action('activated_plugin', [$this, 'clear_page_cache']);
        add_action('deactivated_plugin', [$this, 'clear_page_cache']);
        add_action('admin_bar_menu', [$this, 'add_admin_bar_purge_cache'], 999);
        add_action('admin_post_dakhl_purge_cache', [$this, 'handle_admin_post_purge_cache']);

        // Mobile Bottom Nav Body Classes (Style 1 vs Style 2)
        add_filter('body_class', function($classes) {
            if (\Dakhl\Core\Helper::is_mobile_bottom_nav_visible()) {
                $bnav_style = \Dakhl\Core\Helper::get_option('mobile_bottom_nav_style', 'style-1');
                $classes[] = 'dakhl-bnav-' . $bnav_style;
            }
            return $classes;
        });

        // Self-heal live chat options if colors collided with background
        $current_opts = get_option('dakhl_theme_options', []);
        if (is_array($current_opts) && !empty($current_opts['live_chat_icon_color']) && !empty($current_opts['live_chat_grad_mid']) && $current_opts['live_chat_icon_color'] === $current_opts['live_chat_grad_mid']) {
            $preset_id = !empty($current_opts['live_chat_preset']) ? $current_opts['live_chat_preset'] : 'midnight_slate';
            $p_colors = class_exists('\Dakhl\Core\LiveChatWidget') ? \Dakhl\Core\LiveChatWidget::get_preset_colors($preset_id) : null;
            if (!$p_colors && class_exists('\Dakhl\Core\LiveChatWidget')) {
                $preset_id = 'midnight_slate';
                $p_colors = \Dakhl\Core\LiveChatWidget::get_preset_colors('midnight_slate');
            }
            if ($p_colors) {
                $current_opts['live_chat_preset']       = $preset_id;
                $current_opts['live_chat_grad_start']   = $p_colors['start'];
                $current_opts['live_chat_grad_mid']     = $p_colors['mid'];
                $current_opts['live_chat_grad_end']     = $p_colors['end'];
                $current_opts['live_chat_border_color'] = $p_colors['border'];
                $current_opts['live_chat_text_color']   = $p_colors['text'];
                $current_opts['live_chat_icon_color']   = $p_colors['icon'];
                update_option('dakhl_theme_options', $current_opts);
            }
        }
    }

    /**
     * Clear HTML page cache when posts/products/options are saved
     */
    public function clear_page_cache($post_id = 0) {
        PageCache::purge_all($post_id);
    }

    /**
     * Add Purge Dakhl Cache node to WordPress top admin bar
     */
    public function add_admin_bar_purge_cache($admin_bar) {
        if (!current_user_can('manage_options')) {
            return;
        }
        $admin_bar->add_node([
            'id'    => 'dakhl-purge-cache',
            'title' => '<span class="ab-icon dashicons dashicons-performance" style="margin-top:2px;"></span> ' . __('پاک‌سازی کش رخسار', 'dakhl'),
            'href'  => wp_nonce_url(admin_url('admin-post.php?action=dakhl_purge_cache'), 'dakhl_purge_cache_nonce'),
            'meta'  => [
                'title' => __('پاک کردن کش صفحات HTML برای نمایش آخرین تغییرات المنتور به کاربران مهمان', 'dakhl')
            ]
        ]);
    }

    /**
     * Handle Admin Post action for Purging Dakhl Cache
     */
    public function handle_admin_post_purge_cache() {
        if (!current_user_can('manage_options') || !isset($_GET['_wpnonce']) || !wp_verify_nonce($_GET['_wpnonce'], 'dakhl_purge_cache_nonce')) {
            wp_die(__('دسترسی غیرمجاز.', 'dakhl'));
        }
        $this->clear_page_cache();
        if (class_exists('\Elementor\Plugin')) {
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }
        $referer = wp_get_referer();
        $redirect = !empty($referer) ? $referer : home_url();
        wp_safe_redirect(add_query_arg('dakhl_cache_purged', '1', $redirect));
        exit;
    }

    /**
     * Preload critical variable font for instant first paint and zero layout shift
     */
    public function preload_critical_assets() {
        if (is_admin() || isset($_GET['elementor-preview']) || (class_exists('\Elementor\Plugin') && \Elementor\Plugin::$instance->preview->is_preview_mode())) {
            return;
        }
        $font_url = get_template_directory_uri() . '/assets/fonts/vazirmatn/webfonts/Vazirmatn[wght].woff2';
        echo '<link rel="preload" href="' . esc_url($font_url) . '" as="font" type="font/woff2" crossorigin="anonymous">' . "\n";

        // Preload Responsive LCP Hero Banner Images on Homepage dynamically for sub-second visual completion (Green SI & LCP)
        if (is_front_page() || is_home()) {
            $front_id = get_option('page_on_front');
            if ($front_id) {
                $hero_data = get_transient('dakhl_lcp_hero_data_' . $front_id);
                if ($hero_data === false || !is_array($hero_data)) {
                    $meta = get_post_meta($front_id, '_elementor_data', true);
                    $hero_data = [
                        'desktop' => '',
                        'mobile'  => '',
                    ];
                    if ($meta && is_string($meta)) {
                        // Desktop hero image (webp, jpg, png, avif)
                        if (preg_match('/"(?:desktop_image|image)":\{"url":"([^"]+\.(?:webp|jpg|jpeg|png|avif))"/i', $meta, $m_dt)) {
                            $hero_data['desktop'] = stripslashes($m_dt[1]);
                        }
                        // Mobile hero image (webp, jpg, png, avif)
                        if (preg_match('/"(?:mobile_image)":\{"url":"([^"]+\.(?:webp|jpg|jpeg|png|avif))"/i', $meta, $m_mb)) {
                            $hero_data['mobile'] = stripslashes($m_mb[1]);
                        }
                    }
                    set_transient('dakhl_lcp_hero_data_' . $front_id, $hero_data, DAY_IN_SECONDS);
                }

                if (!empty($hero_data['desktop'])) {
                    echo '<link rel="preload" as="image" href="' . esc_url($hero_data['desktop']) . '" media="(min-width: 768px)" fetchpriority="high">' . "\n";
                }
                if (!empty($hero_data['mobile'])) {
                    echo '<link rel="preload" as="image" href="' . esc_url($hero_data['mobile']) . '" media="(max-width: 767px)" fetchpriority="high">' . "\n";
                }
            }
        }

        echo '<style id="dakhl-critical-speed-index">
html, body { margin: 0; padding: 0; }
.dakhl-desktop-header-wrapper { min-height: 82px; }
#dakhl-mobile-header-section { min-height: 55px; }
@media (min-width: 1025px) {
    #dakhl-mobile-header-section { display: none !important; }
    .elementor-hidden-desktop { display: none !important; }
}
@media (min-width: 768px) and (max-width: 1024px) {
    .dakhl-desktop-header-wrapper { display: none !important; }
    .elementor-hidden-tablet { display: none !important; }
}
@media (max-width: 767px) {
    .dakhl-desktop-header-wrapper { display: none !important; }
    .elementor-hidden-mobile { display: none !important; }
}
</style>' . "\n";
    }

    /**
     * Generate dynamic SEO meta description and OpenGraph tags for 100% SEO score
     */
    public function render_seo_meta_tags() {
        if (defined('WPSEO_VERSION') || class_exists('RankMath') || defined('AIOSEO_VERSION')) {
            return;
        }

        $description = '';
        if (is_front_page() || is_home()) {
            $description = get_bloginfo('description');
            if (empty($description)) {
                $description = get_bloginfo('name') . ' - ' . __('فروشگاه اینترنتی و مرجع تخصصی خرید آنلاین', 'dakhl');
            }
        } elseif (is_singular()) {
            global $post;
            if ($post && !empty($post->post_excerpt)) {
                $description = strip_tags($post->post_excerpt);
            } elseif ($post && !empty($post->post_content)) {
                $description = wp_trim_words(strip_tags($post->post_content), 28, '...');
            } else {
                $description = get_the_title() . ' - ' . get_bloginfo('name');
            }
        } elseif (function_exists('is_shop') && is_shop()) {
            $shop_page_id = wc_get_page_id('shop');
            $shop_page = get_post($shop_page_id);
            if ($shop_page && !empty($shop_page->post_excerpt)) {
                $description = strip_tags($shop_page->post_excerpt);
            } elseif ($shop_page && !empty($shop_page->post_content)) {
                $description = wp_trim_words(strip_tags($shop_page->post_content), 28, '...');
            } else {
                $description = __('مشاهده و خرید آنلاین انواع محصولات و کالاها با بهترین قیمت و ضمانت اصالت در ', 'dakhl') . get_bloginfo('name');
            }
        } elseif (is_category() || is_tag() || is_tax()) {
            $term_desc = term_description();
            if (!empty($term_desc)) {
                $description = strip_tags($term_desc);
            } else {
                $description = single_term_title('', false) . ' - ' . __('خرید و بررسی مشخصات در ', 'dakhl') . get_bloginfo('name');
            }
        } elseif (is_search()) {
            $description = sprintf(__('نتایج جستجو برای %s در فروشگاه %s', 'dakhl'), esc_html(get_search_query()), get_bloginfo('name'));
        } else {
            $description = get_bloginfo('name') . ' - ' . get_bloginfo('description');
        }

        $description = esc_attr(trim(preg_replace('/\s+/', ' ', $description)));
        if (!empty($description)) {
            echo '<meta name="description" content="' . $description . '">' . "\n";
            echo '<meta property="og:description" content="' . $description . '">' . "\n";
        }
    }

    /**
     * Performance optimizations to eliminate browser tab spinning and timeouts
     */
    public function setup_performance_optimizations() {
        // 1. Disable Emojis and s.w.org requests
        remove_action('wp_head', 'print_emoji_detection_script', 7);
        remove_action('admin_print_scripts', 'print_emoji_detection_script');
        remove_action('wp_print_styles', 'print_emoji_styles');
        remove_action('admin_print_styles', 'print_emoji_styles');
        remove_filter('the_content_feed', 'wp_staticize_emoji');
        remove_filter('comment_text_rss', 'wp_staticize_emoji');
        remove_filter('wp_mail', 'wp_staticize_emoji_for_email');
        add_filter('tiny_mce_plugins', function($plugins) { return is_array($plugins) ? array_diff($plugins, ['wpemoji']) : []; });

        // 2. Remove slow DNS Prefetch hints
        add_filter('wp_resource_hints', function($urls, $relation_type) {
            if ('dns-prefetch' === $relation_type) {
                return array_filter((array)$urls, function($url) {
                    return (strpos($url, 's.w.org') === false && strpos($url, 'fonts.googleapis.com') === false && strpos($url, 'fonts.gstatic.com') === false);
                });
            }
            return $urls;
        }, 10, 2);

        // 3. Disable Elementor Google Fonts (theme uses local Vazirmatn)
        add_filter('elementor/frontend/print_google_fonts', '__return_false');

        // 4. Fallback fast avatar to prevent 20s Gravatar timeout (checks custom avatar first)
        add_filter('pre_get_avatar', function($avatar, $id_or_email, $args) {
            $custom_url = class_exists('\Dakhl\Core\UserAvatar') ? \Dakhl\Core\UserAvatar::get_custom_avatar_url($id_or_email) : false;
            $size = isset($args['size']) ? (int)$args['size'] : 32;
            if ($custom_url) {
                return '<img alt="" src="' . esc_url($custom_url) . '" class="avatar avatar-' . $size . ' photo" height="' . $size . '" width="' . $size . '" loading="lazy" decoding="async" style="border-radius:50%;object-fit:cover;" />';
            }
            return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="' . $size . '" height="' . $size . '" fill="#94a3b8" style="background:#f1f5f9;border-radius:50%;padding:4px;"><path d="M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z"/></svg>';
        }, 99, 3);

        add_filter('pre_get_avatar_data', function($args, $id_or_email) {
            $custom_url = class_exists('\Dakhl\Core\UserAvatar') ? \Dakhl\Core\UserAvatar::get_custom_avatar_url($id_or_email) : false;
            if ($custom_url) {
                $args['url'] = $custom_url;
                $args['found_avatar'] = true;
                return $args;
            }
            $args['url'] = "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' width='64' height='64' fill='%2394a3b8' style='background:%23f1f5f9;border-radius:50%;padding:4px;'%3E%3Cpath d='M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z'/%3E%3C/svg%3E";
            return $args;
        }, 99, 2);

        add_filter('get_avatar_url', function($url) {
            if (strpos($url, 'gravatar.com') !== false) {
                return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' width='64' height='64' fill='%2394a3b8' style='background:%23f1f5f9;border-radius:50%;padding:4px;'%3E%3Cpath d='M12 12c2.21 0 4-1.79 4-4s-1.79-4-4-4-4 1.79-4 4 1.79 4 4 4zm0 2c-2.67 0-8 1.34-8 4v2h16v-2c0-2.66-5.33-4-8-4z'/%3E%3C/svg%3E";
            }
            return $url;
        }, 99, 1);

        // 5. Anti-Hang Network Resilience & Smart Timeout Protection
        // Never allow slow or blocked external connections to lock PHP worker processes
        add_filter('http_request_args', function($args, $url = '') {
            // Never alter non-blocking requests (e.g. spawn_cron)
            if (isset($args['blocking']) && $args['blocking'] === false) {
                return $args;
            }

            // Local loopback vs external hosts
            $site_host = parse_url(site_url(), PHP_URL_HOST);
            $req_host  = !empty($url) ? parse_url($url, PHP_URL_HOST) : '';
            $is_local  = ($req_host === 'localhost' || $req_host === '127.0.0.1' || $req_host === $site_host);

            if ($is_local) {
                // Local loopbacks fail fast if server blocks self-connect
                $args['timeout'] = min(!empty($args['timeout']) ? (float)$args['timeout'] : 2.5, 3.0);
            } else {
                // External requests: max 5 seconds to prevent NPROC worker exhaustion
                $current_timeout = !empty($args['timeout']) ? (float)$args['timeout'] : 4.0;
                $args['timeout'] = min(max($current_timeout, 2.0), 5.0);
            }

            return $args;
        }, 9999, 2);

        // Prevent background core/plugin update checks from hanging cron and page views
        if (!is_admin() || (defined('DOING_CRON') && DOING_CRON)) {
            add_filter('site_transient_update_core', '__return_null');
            add_filter('site_transient_update_plugins', '__return_null');
            add_filter('site_transient_update_themes', '__return_null');
        }

        // 6. Dequeue any external font styles and unused Gutenberg styles
        add_action('wp_enqueue_scripts', function() {
            wp_dequeue_style('google-fonts-1');
            wp_dequeue_style('google-fonts-2');
            wp_deregister_style('google-fonts-1');
            wp_deregister_style('google-fonts-2');
            
            // Dequeue unused Gutenberg block styles (Elementor handles UI)
            wp_dequeue_style('wp-block-library');
            wp_dequeue_style('wp-block-library-theme');
            wp_dequeue_style('wc-blocks-style');
            wp_dequeue_style('wc-blocks-style-rtl');
            wp_dequeue_style('classic-theme-styles');
            wp_dequeue_style('global-styles');

            // Dequeue WooCommerce order attribution on homepage to eliminate unused JS
            if (is_front_page() || is_home()) {
                wp_dequeue_script('wc-order-attribution');
            }
        }, 9999);

        // Invalidate hero image cache on post save
        add_action('save_post', function($post_id) {
            delete_transient('dakhl_lcp_hero_data_' . $post_id);
            delete_transient('dakhl_lcp_hero_img_' . $post_id);
        });

        // 7. Add defer attribute to non-blocking frontend scripts
        add_filter('script_loader_tag', function($tag, $handle) {
            $deferred_scripts = [
                'swiper-js',
                'dakhl-theme-script',
                'dakhl-live-chat',
                'dakhl-single-product-gallery',
                'dakhl-swatches',
                'dakhl-shop-ajax-filter',
                'dakhl-iran-cities',
                'drift-zoom-js',
                'jquery-blockui',
                'wc-jquery-blockui',
                'wc-add-to-cart',
                'wc-cart-fragments',
                'woocommerce',
                'wc-js-cookie'
            ];
            if (in_array($handle, $deferred_scripts, true)) {
                if (strpos($tag, 'defer') === false && strpos($tag, 'async') === false) {
                    return str_replace(' src=', ' defer src=', $tag);
                }
            }
            return $tag;
        }, 10, 2);

        // 8. Remove jQuery Migrate from frontend to reduce main-thread work and TBT (keep in Elementor editor/preview)
        add_action('wp_default_scripts', function($scripts) {
            $is_elementor = isset($_GET['elementor-preview']) || (class_exists('\Elementor\Plugin') && (\Elementor\Plugin::$instance->preview->is_preview_mode() || \Elementor\Plugin::$instance->editor->is_edit_mode()));
            if (!is_admin() && !$is_elementor && isset($scripts->registered['jquery'])) {
                $script = $scripts->registered['jquery'];
                if ($script->deps) {
                    $script->deps = array_diff($script->deps, ['jquery-migrate']);
                }
            }
        });

        // 9. Optimize LCP & Payload: Never lazy-load above-the-fold images and strictly lazy-load all below-the-fold images
        add_filter('wp_get_attachment_image_attributes', function($attr, $attachment, $size) {
            static $img_index = 0;
            $img_index++;

            // Auto-fill width/height if missing to eliminate reflow and layout shift
            if ((empty($attr['width']) || empty($attr['height'])) && !empty($attachment) && is_object($attachment) && !empty($attachment->ID)) {
                $meta = wp_get_attachment_metadata($attachment->ID);
                if (!empty($meta['width']) && !empty($meta['height'])) {
                    $attr['width'] = $meta['width'];
                    $attr['height'] = $meta['height'];
                }
            }

            $is_above_the_fold = ($img_index <= 2);
            $is_hero = (!empty($attr['class']) && (
                strpos($attr['class'], 'hero') !== false ||
                strpos($attr['class'], 'dakhl-topbar') !== false ||
                strpos($attr['class'], 'dakhl-logo-img') !== false
            ) && $img_index <= 2);

            if ($is_above_the_fold || $is_hero) {
                $attr['loading'] = 'eager';
                $attr['fetchpriority'] = 'high';
                $attr['decoding'] = 'async';
            } else {
                $attr['loading'] = 'lazy';
                $attr['decoding'] = 'async';
            }
            return $attr;
        }, 10, 3);

        // 10. Disable native lazy-loading ONLY for the first 2 images on the page
        add_filter('wp_lazy_loading_enabled', function($default, $tag_name, $context) {
            if ('img' === $tag_name) {
                static $img_lazy_count = 0;
                $img_lazy_count++;
                if ($img_lazy_count <= 2) {
                    return false;
                }
            }
            return true;
        }, 10, 3);
    }

    /**
     * Register widget areas
     */
    public function register_sidebars() {
        register_sidebar([
            'name'          => __('سایدبار فروشگاه', 'dakhl'),
            'id'            => 'shop-sidebar',
            'description'   => __('ابزارک‌های فیلتر ووکامرس را اینجا قرار دهید.', 'dakhl'),
            'before_widget' => '<div id="%1$s" class="widget %2$s dakhl-filter-widget">',
            'after_widget'  => '</div>',
            'before_title'  => '<h3 class="widget-title">',
            'after_title'   => '</h3>',
        ]);

        // Footer Widget Areas
        for ($i = 1; $i <= 3; $i++) {
            register_sidebar([
                'name'          => sprintf(__('ستون فوتر %d', 'dakhl'), $i),
                'id'            => 'footer-column-' . $i,
                'description'   => sprintf(__('ابزارک‌های ستون %d فوتر را اینجا قرار دهید.', 'dakhl'), $i),
                'before_widget' => '<div id="%1$s" class="widget %2$s dakhl-footer-widget">',
                'after_widget'  => '</div>',
                'before_title'  => '<h4 class="footer-widget-title">',
                'after_title'   => '</h4>',
            ]);
        }
        
        // Register custom widgets
        register_widget('\Dakhl\Widgets\InStock_Widget');
    }

    /**
     * Preserve in-stock filter in WooCommerce layered nav attribute links
     */
    public function preserve_instock_in_layered_nav_link($link) {
        if (isset($_GET['instock_filter']) && $_GET['instock_filter'] === '1') {
            $link = add_query_arg('instock_filter', '1', $link);
        }
        return $link;
    }

    /**
     * Order products in shop/archives/search: In-stock first, out-of-stock last.
     * Preserves the active sort order (date, price asc/desc, popularity, rating, menu_order)
     * within each stock group.
     */
    public function order_products_by_stock_status($clauses, $query) {
        // Only run on frontend, ignore wp-admin backend product management
        if (is_admin() && !wp_doing_ajax()) {
            return $clauses;
        }

        // Do not alter singular product, cart or checkout
        if (is_singular() || (function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout())) {
            return $clauses;
        }

        $is_catalog_query = false;

        // 1. Standard WooCommerce archive main query
        if ($query->is_main_query() && (
            (function_exists('is_shop') && is_shop()) ||
            (function_exists('is_product_taxonomy') && is_product_taxonomy()) ||
            (function_exists('is_product_category') && is_product_category()) ||
            (function_exists('is_product_tag') && is_product_tag())
        )) {
            $is_catalog_query = true;
        }

        // 2. Query explicitly marked as wc_query = product_query
        if ($query->get('wc_query') === 'product_query') {
            $is_catalog_query = true;
        }

        // 3. Search query for products
        if ($query->is_main_query() && $query->is_search()) {
            $post_type = $query->get('post_type');
            if ($post_type === 'product' || (is_array($post_type) && in_array('product', $post_type, true)) || (isset($_GET['post_type']) && $_GET['post_type'] === 'product')) {
                $is_catalog_query = true;
            }
        }

        // 4. Fast partial AJAX endpoint for infinite scroll / load more
        if (!empty($_GET['dakhl_ajax_products']) || (!empty($_SERVER['HTTP_X_DAKHL_AJAX']) && $_SERVER['HTTP_X_DAKHL_AJAX'] === 'products')) {
            $post_type = $query->get('post_type');
            if ($query->is_main_query() || $post_type === 'product' || (is_array($post_type) && in_array('product', $post_type, true))) {
                $is_catalog_query = true;
            }
        }

        if (!$is_catalog_query) {
            return $clauses;
        }

        global $wpdb;

        // Join postmeta for _stock_status safely
        if (strpos($clauses['join'], 'dakhl_stock_status_pm') === false) {
            $clauses['join'] .= " LEFT JOIN {$wpdb->postmeta} AS dakhl_stock_status_pm ON ({$wpdb->posts}.ID = dakhl_stock_status_pm.post_id AND dakhl_stock_status_pm.meta_key = '_stock_status') ";
        }

        // 0 for instock and onbackorder (or missing/null), 1 for outofstock
        $stock_order = " (CASE WHEN dakhl_stock_status_pm.meta_value = 'outofstock' THEN 1 ELSE 0 END) ASC ";

        if (empty(trim($clauses['orderby']))) {
            $clauses['orderby'] = $stock_order;
        } else {
            $clauses['orderby'] = $stock_order . ", " . $clauses['orderby'];
        }

        return $clauses;
    }

    /**
     * Filter WooCommerce product query for In-Stock switch
     */
    public function filter_in_stock_products($q) {
        if (!isset($_GET['instock_filter']) || $_GET['instock_filter'] !== '1') {
            return;
        }

        if (is_admin() && !wp_doing_ajax()) {
            return;
        }

        // Prevent duplicate execution on the same query
        if ($q->get('dakhl_instock_filtered')) {
            return;
        }

        $is_target = false;
        if ($q->is_main_query()) {
            $is_target = true;
        }
        if ($q->get('wc_query') === 'product_query') {
            $is_target = true;
        }
        if (!empty($_GET['dakhl_ajax_products']) || (!empty($_SERVER['HTTP_X_DAKHL_AJAX']) && $_SERVER['HTTP_X_DAKHL_AJAX'] === 'products')) {
            $is_target = true;
        }
        if ($q->is_search()) {
            $pt = $q->get('post_type');
            if ($pt === 'product' || (is_array($pt) && in_array('product', $pt, true)) || (isset($_GET['post_type']) && $_GET['post_type'] === 'product')) {
                $is_target = true;
            }
        }

        if (!$is_target) {
            return;
        }

        $q->set('dakhl_instock_filtered', true);

        // 1. Tax query (standard WooCommerce outofstock term exclusion)
        $tax_query = $q->get('tax_query');
        if (!is_array($tax_query)) {
            $tax_query = [];
        }
        $tax_query[] = [
            'taxonomy' => 'product_visibility',
            'field'    => 'name',
            'terms'    => 'outofstock',
            'operator' => 'NOT IN',
        ];
        $q->set('tax_query', $tax_query);

        // 2. Meta query (excludes products where _stock_status = outofstock even if taxonomy term wasn't set)
        $meta_query = $q->get('meta_query');
        if (!is_array($meta_query)) {
            $meta_query = [];
        }
        $meta_query[] = [
            'key'     => '_stock_status',
            'value'   => 'outofstock',
            'compare' => '!=',
        ];
        $q->set('meta_query', $meta_query);
    }

    /**
     * Allow web font MIME types in WordPress media library
     */
    public function allow_font_mime_types($mimes) {
        $mimes['woff']  = 'font/woff';
        $mimes['woff2'] = 'font/woff2';
        $mimes['ttf']   = 'font/ttf';
        $mimes['otf']   = 'font/otf';
        $mimes['eot']   = 'application/vnd.ms-fontobject';
        return $mimes;
    }

    /**
     * Fix real mime type inspection for font files (specifically WOFF2) in WordPress 5.0+
     */
    public function fix_font_filetype_and_ext($data, $file, $filename, $mimes, $real_mime = null) {
        if (!empty($data['ext']) && !empty($data['type'])) {
            return $data;
        }
        $filetype = wp_check_filetype($filename, $mimes);
        $ext = $filetype['ext'];
        $type = $filetype['type'];

        if (in_array($ext, ['woff', 'woff2', 'ttf', 'otf', 'eot'], true)) {
            $data['ext']  = $ext;
            $data['type'] = $type;
        }
        return $data;
    }

    /**
     * Enqueue assets for the ENTIRE WordPress admin panel
     */
    public function enqueue_global_admin_assets() {
        // Load Vazirmatn locally for the entire WordPress dashboard
        wp_enqueue_style(
            'dakhl-vazirmatn-global',
            get_template_directory_uri() . '/assets/fonts/vazirmatn/Vazirmatn-font-face.css',
            [],
            '33.003'
        );
        
        $site_font_type    = Helper::get_option('site_font_type', 'vazirmatn');
        $custom_woff2      = Helper::get_option('site_custom_font_woff2', '');
        $custom_woff       = Helper::get_option('site_custom_font_woff', '');
        $custom_ttf        = Helper::get_option('site_custom_font_ttf', '');
        $custom_name       = Helper::get_option('site_custom_font_name', '');
        $apply_admin       = Helper::get_option('site_custom_font_apply_admin', '0');
        $has_custom_font   = ($site_font_type === 'custom' && (!empty($custom_woff2) || !empty($custom_woff) || !empty($custom_ttf)));

        $admin_font_css = 'body.wp-admin, body.wp-admin * { font-family: "Vazirmatn", Tahoma, Arial, sans-serif !important; }';
        if ($has_custom_font && $apply_admin === '1') {
            $family_name = !empty($custom_name) ? sanitize_text_field($custom_name) : 'RokhsarCustomFont';
            $src_parts = [];
            if (!empty($custom_woff2)) { 
                $src_parts[] = "url('" . esc_url($custom_woff2) . "') format('woff2 supports variations'), url('" . esc_url($custom_woff2) . "') format('woff2-variations'), url('" . esc_url($custom_woff2) . "') format('woff2')"; 
            }
            if (!empty($custom_woff))  { $src_parts[] = "url('" . esc_url($custom_woff) . "') format('woff')"; }
            if (!empty($custom_ttf))   { $src_parts[] = "url('" . esc_url($custom_ttf) . "') format('truetype')"; }
            $src_css = implode(', ', $src_parts);

            $admin_font_css = "
                @font-face {
                    font-family: '{$family_name}';
                    src: {$src_css};
                    font-weight: 100 900;
                    font-style: normal;
                    font-display: swap;
                }
                @font-face {
                    font-family: '{$family_name}';
                    src: {$src_css};
                    font-weight: normal;
                    font-style: normal;
                    font-display: swap;
                }
                @font-face {
                    font-family: '{$family_name}';
                    src: {$src_css};
                    font-weight: bold;
                    font-style: normal;
                    font-display: swap;
                }
                @font-face {
                    font-family: 'Vazirmatn';
                    src: {$src_css};
                    font-weight: 100 900;
                    font-style: normal;
                    font-display: swap;
                }
                @font-face {
                    font-family: 'Vazirmatn';
                    src: {$src_css};
                    font-weight: normal;
                    font-style: normal;
                    font-display: swap;
                }
                @font-face {
                    font-family: 'Vazirmatn';
                    src: {$src_css};
                    font-weight: bold;
                    font-style: normal;
                    font-display: swap;
                }
                body.wp-admin, body.wp-admin * { font-family: '{$family_name}', 'Vazirmatn', Tahoma, Arial, sans-serif !important; }
            ";
        }

        // Force font on all WP admin elements & style Dakhl menu icon
        wp_add_inline_style(
            'dakhl-vazirmatn-global', 
            $admin_font_css . '
            
            /* Dakhl Admin Menu Brand Gold (#FFB800) - Perfect Vertical Centering */
            #adminmenu li.toplevel_page_dakhl-settings .wp-menu-image,
            #adminmenu #toplevel_page_dakhl-settings .wp-menu-image {
                display: flex !important;
                align-items: center !important;
                justify-content: center !important;
            }
            #adminmenu li.toplevel_page_dakhl-settings .wp-menu-image img,
            #adminmenu #toplevel_page_dakhl-settings .wp-menu-image img {
                opacity: 1 !important;
                padding: 0 !important;
                margin: 0 !important;
                width: 24px !important;
                height: 24px !important;
                filter: drop-shadow(0 1px 4px rgba(255, 184, 0, 0.45)) !important;
                transition: transform 0.25s ease, filter 0.25s ease !important;
            }
            #adminmenu li.toplevel_page_dakhl-settings:hover .wp-menu-image img,
            #adminmenu #toplevel_page_dakhl-settings:hover .wp-menu-image img,
            #adminmenu #toplevel_page_dakhl-settings.opensub .wp-menu-image img {
                transform: scale(1.12) !important;
                filter: drop-shadow(0 0 8px rgba(255, 184, 0, 0.9)) brightness(1.15) !important;
            }
            #adminmenu li.toplevel_page_dakhl-settings.wp-has-current-submenu .wp-menu-image img,
            #adminmenu li.toplevel_page_dakhl-settings.current .wp-menu-image img,
            #adminmenu #toplevel_page_dakhl-settings.wp-has-current-submenu .wp-menu-image img,
            #adminmenu #toplevel_page_dakhl-settings.current .wp-menu-image img,
            #adminmenu #toplevel_page_dakhl-settings.wp-menu-open .wp-menu-image img {
                transform: scale(1.1) !important;
                filter: drop-shadow(0 1px 4px rgba(0, 0, 0, 0.4)) drop-shadow(0 0 6px rgba(255, 255, 255, 0.35)) !important;
            }
            #adminmenu li.toplevel_page_dakhl-settings .wp-menu-name {
                font-weight: 600;
            }
            
            /* Hide WP Admin Notices ONLY on Dakhl specific pages */
            body.toplevel_page_dakhl-settings .notice,
            body.toplevel_page_dakhl-settings .error,
            body.toplevel_page_dakhl-settings .updated,
            body.toplevel_page_dakhl-settings .update-nag,
            body.toplevel_page_dakhl-settings #wpbody-content > .notice,
            body.dakhl-settings_page_dakhl-icons .notice,
            body.dakhl-settings_page_dakhl-icons .error,
            body.dakhl-settings_page_dakhl-icons .updated,
            body.dakhl-settings_page_dakhl-icons .update-nag,
            body.dakhl-settings_page_dakhl-live-chat .notice,
            body.dakhl-settings_page_dakhl-live-chat .error,
            body.dakhl-settings_page_dakhl-live-chat .updated,
            body.dakhl-settings_page_dakhl-live-chat .update-nag,
            body.dakhl-settings_page_dakhl-theme-builder .notice,
            body.dakhl-settings_page_dakhl-theme-builder .error,
            body.dakhl-settings_page_dakhl-theme-builder .updated,
            body.dakhl-settings_page_dakhl-theme-builder .update-nag,
            body.dakhl-settings_page_dakhl-newsletter .notice,
            body.dakhl-settings_page_dakhl-newsletter .error,
            body.dakhl-settings_page_dakhl-newsletter .updated,
            body.dakhl-settings_page_dakhl-newsletter .update-nag {
                display: none !important;
            }'
        );
    }

    /**
     * Suppress all WP admin notices, plugin errors, and update nags ONLY on Dakhl pages
     */
    public function suppress_notices_on_dakhl_pages() {
        if (!isset($_GET['page'])) {
            return;
        }
        
        $current_page = sanitize_text_field($_GET['page']);
        $dakhl_pages = [
            'dakhl-settings',
            'dakhl-icons',
            'dakhl-live-chat',
            'dakhl-theme-builder',
            'dakhl-newsletter',
            'dakhl-affiliates'
        ];
        
        if (in_array($current_page, $dakhl_pages, true)) {
            remove_all_actions('admin_notices');
            remove_all_actions('all_admin_notices');
            remove_all_actions('user_admin_notices');
            remove_all_actions('network_admin_notices');
        }
    }

    /**
     * Disable WordPress Dashboard Widgets that cause slow loading on localhost
     */
    public function disable_slow_dashboard_widgets() {
        remove_meta_box('dashboard_primary', 'dashboard', 'side'); // WordPress News and Events
        remove_meta_box('dashboard_quick_press', 'dashboard', 'side'); // Quick Draft
    }

    /**
     * Register theme supports & navigation menus
     */
    public function setup_theme_supports() {
        // Add default posts and comments RSS feed links to head.
        add_theme_support('automatic-feed-links');

        // Let WordPress manage the document title.
        add_theme_support('title-tag');

        // Enable support for Post Thumbnails on posts and pages.
        add_theme_support('post-thumbnails');

        // Enable custom logo support
        add_theme_support('custom-logo', [
            'height'      => 100,
            'width'       => 300,
            'flex-height' => true,
            'flex-width'  => true,
        ]);

        // Enable WooCommerce support
        add_theme_support('woocommerce');
        // wc-product-gallery-slider removed: theme uses custom Swiper/Grid gallery, avoids flexslider conflict

        // Register Navigation Menus
        register_nav_menus([
            'primary_menu'    => __('منوی اصلی هدر', 'dakhl'),
            'categories_menu' => __('منوی دسته‌بندی محصولات', 'dakhl'),
            'footer_menu'     => __('منوی فوتر', 'dakhl'),
        ]);
    }

    /**
     * Enqueue Frontend CSS and JS
     */
    public function enqueue_frontend_assets() {
        $css_file = get_template_directory() . '/assets/css/dakhl-theme.css';
        $ver = file_exists($css_file) ? (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0') . '.' . filemtime($css_file) : (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0');

        $site_font_type  = Helper::get_option('site_font_type', 'vazirmatn');
        $custom_woff2    = Helper::get_option('site_custom_font_woff2', '');
        $custom_woff     = Helper::get_option('site_custom_font_woff', '');
        $custom_ttf      = Helper::get_option('site_custom_font_ttf', '');
        $has_custom_font = ($site_font_type === 'custom' && (!empty($custom_woff2) || !empty($custom_woff) || !empty($custom_ttf)));

        // Vazirmatn Font (Loaded Locally via single variable font - only if no custom font is active)
        if (!$has_custom_font) {
            wp_enqueue_style(
                'dakhl-vazirmatn-font',
                get_template_directory_uri() . '/assets/fonts/vazirmatn/Vazirmatn-font-face.css',
                [],
                $ver
            );
        }

        // Theme Main CSS (Minified)
        $theme_css = file_exists(get_template_directory() . '/assets/css/dakhl-theme.min.css') ? '/assets/css/dakhl-theme.min.css' : '/assets/css/dakhl-theme.css';
        $theme_css_ver = (defined('DAKHL_VERSION') ? DAKHL_VERSION : '3.1.0') . '.' . (file_exists(get_template_directory() . $theme_css) ? filemtime(get_template_directory() . $theme_css) : time());
        $theme_deps = $has_custom_font ? [] : ['dakhl-vazirmatn-font'];
        wp_enqueue_style(
            'dakhl-theme-style',
            get_template_directory_uri() . $theme_css,
            $theme_deps,
            $theme_css_ver
        );

        // Mobile Navigation CSS (Minified)
        $mobile_nav_css = file_exists(get_template_directory() . '/assets/css/mobile-nav.min.css') ? '/assets/css/mobile-nav.min.css' : '/assets/css/mobile-nav.css';
        wp_enqueue_style(
            'dakhl-mobile-nav-style',
            get_template_directory_uri() . $mobile_nav_css,
            ['dakhl-theme-style'],
            $ver
        );

        // Mobile Header CSS (Minified)
        $mobile_header_css = file_exists(get_template_directory() . '/assets/css/mobile-header.min.css') ? '/assets/css/mobile-header.min.css' : '/assets/css/mobile-header.css';
        $mobile_header_ver = file_exists(get_template_directory() . $mobile_header_css) ? (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0') . '.' . filemtime(get_template_directory() . $mobile_header_css) : $ver;
        wp_enqueue_style(
            'dakhl-mobile-header-style',
            get_template_directory_uri() . $mobile_header_css,
            ['dakhl-theme-style'],
            $mobile_header_ver
        );

        // Swiper JS & CSS (Local bundle)
        $swiper_css_url = get_template_directory_uri() . '/assets/vendor/swiper/swiper.min.css';
        $swiper_js_url  = get_template_directory_uri() . '/assets/vendor/swiper/swiper.min.js';

        wp_enqueue_style(
            'swiper-css',
            $swiper_css_url,
            [],
            '8.4.5'
        );
        // Load Swiper in footer with defer so it never blocks head rendering
        wp_enqueue_script(
            'swiper-js',
            $swiper_js_url,
            [],
            '8.4.5',
            true
        );

        // Drift Zoom JS & CSS (100% Local assets - eliminates CDN timeouts on product pages)
        if (function_exists('is_product') && is_product()) {
            wp_enqueue_style(
                'drift-zoom-css',
                get_template_directory_uri() . '/assets/vendor/drift/drift-basic.min.css',
                [],
                '1.4.0'
            );
            wp_enqueue_script(
                'drift-zoom-js',
                get_template_directory_uri() . '/assets/vendor/drift/Drift.min.js',
                [],
                '1.4.0',
                true
            );
        }

        // Theme Main JS (Loaded in footer with cache-busting)
        $theme_js = '/assets/js/dakhl-theme.js';
        $theme_js_path = get_template_directory() . $theme_js;
        $theme_js_ver  = (defined('DAKHL_VERSION') ? DAKHL_VERSION : '3.1.0') . '.' . (file_exists($theme_js_path) ? filemtime($theme_js_path) : time());
        wp_enqueue_script(
            'dakhl-theme-script',
            get_template_directory_uri() . $theme_js,
            ['jquery'],
            $theme_js_ver,
            true
        );

        // Iran Cities database (Loaded ONLY on Cart, Checkout, and My Account pages)
        if ((function_exists('is_cart') && is_cart()) || (function_exists('is_checkout') && is_checkout()) || (function_exists('is_account_page') && is_account_page())) {
            $iran_cities_js = file_exists(get_template_directory() . '/assets/js/iran-cities.min.js') ? '/assets/js/iran-cities.min.js' : '/assets/js/iran-cities.js';
            wp_enqueue_script(
                'dakhl-iran-cities',
                get_template_directory_uri() . $iran_cities_js,
                [],
                $ver,
                true
            );
        }

        // Single Product Gallery Script
        if (function_exists('is_product') && is_product()) {
            $gallery_js = '/assets/js/single-product-gallery.js';
            $gallery_js_ver = file_exists(get_template_directory() . $gallery_js) ? (defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0') . '.' . filemtime(get_template_directory() . $gallery_js) : $ver;
            wp_enqueue_script(
                'dakhl-single-product-gallery',
                get_template_directory_uri() . $gallery_js,
                ['jquery', 'swiper-js', 'drift-zoom-js'],
                $gallery_js_ver,
                true
            );
            $swatches_js = '/assets/js/swatches.js';
            $swatches_js_path = get_template_directory() . $swatches_js;
            $swatches_ver = (defined('DAKHL_VERSION') ? DAKHL_VERSION : '3.1.0') . '.' . (file_exists($swatches_js_path) ? filemtime($swatches_js_path) : time());
            wp_enqueue_script(
                'dakhl-swatches',
                get_template_directory_uri() . $swatches_js,
                ['jquery', 'wc-add-to-cart-variation', 'dakhl-theme-script'],
                $swatches_ver,
                true
            );

            // Social Proof / Persuasive Nudge Ticker (Single Product Buy Box)
            $nudge_css_path = get_template_directory() . '/assets/css/dakhl-nudge-ticker.css';
            $nudge_css_ver  = file_exists($nudge_css_path) ? (string) filemtime($nudge_css_path) : $ver;
            wp_enqueue_style(
                'dakhl-nudge-ticker',
                get_template_directory_uri() . '/assets/css/dakhl-nudge-ticker.css',
                ['dakhl-theme-style'],
                $nudge_css_ver
            );

            $nudge_js_path = get_template_directory() . '/assets/js/dakhl-nudge-ticker.js';
            $nudge_js_ver  = file_exists($nudge_js_path) ? (string) filemtime($nudge_js_path) : $ver;
            wp_enqueue_script(
                'dakhl-nudge-ticker',
                get_template_directory_uri() . '/assets/js/dakhl-nudge-ticker.js',
                [],
                $nudge_js_ver,
                true
            );
        }

        // Shop AJAX Filter Engine & Price Slider
        if (function_exists('is_shop') && (is_shop() || is_product_taxonomy() || is_product_category() || is_product_tag() || (function_exists('is_woocommerce') && is_woocommerce()))) {
            wp_enqueue_script('jquery-ui-slider');
            wp_enqueue_script('wc-price-slider');
            $filter_js = file_exists(get_template_directory() . '/assets/js/shop-ajax-filter.min.js') ? '/assets/js/shop-ajax-filter.min.js' : '/assets/js/shop-ajax-filter.js';
            wp_enqueue_script(
                'dakhl-shop-ajax-filter',
                get_template_directory_uri() . $filter_js,
                ['jquery', 'jquery-ui-slider', 'dakhl-theme-script'],
                $ver . '.' . filemtime(get_template_directory() . $filter_js),
                true
            );
        }

        // Enqueue Elementor CSS for Theme Builder templates (Header, Footer, Archive, etc.)
        if (class_exists('\Elementor\Core\Files\CSS\Post')) {
            $builder_templates = [
                'elementor_header_id',
                'elementor_footer_id',
                'elementor_archive_id',
                'elementor_shop_archive_id',
            ];
            foreach ($builder_templates as $tpl_key) {
                $tpl_id = Helper::get_option($tpl_key, '');
                if (!empty($tpl_id) && is_numeric($tpl_id)) {
                    $css_file = new \Elementor\Core\Files\CSS\Post((int)$tpl_id);
                    $css_file->enqueue();
                }
            }
        }

        // Pass AJAX info & WooCommerce endpoints
        wp_localize_script('dakhl-theme-script', 'dakhl_params', [
            'ajax_url'          => admin_url('admin-ajax.php'),
            'nonce'             => wp_create_nonce('dakhl_nonce'),
            'is_user_logged_in' => is_user_logged_in(),
            'cart_url'          => function_exists('wc_get_cart_url') ? wc_get_cart_url() : home_url('/cart/'),
            'checkout_url'      => function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : home_url('/checkout/'),
            'site_url'          => home_url(),
            'cookie_path'            => !empty(COOKIEPATH) ? COOKIEPATH : '/',
            'postcode_required'      => \Dakhl\Core\Helper::get_option('checkout_postcode_required', '1'),
            'national_code_enable'   => \Dakhl\Core\Helper::get_option('checkout_national_code_enable', '1'),
            'national_code_required' => \Dakhl\Core\Helper::get_option('checkout_national_code_required', '1'),
            'plaque_enable'          => \Dakhl\Core\Helper::get_option('checkout_plaque_enable', '1'),
            'plaque_required'        => \Dakhl\Core\Helper::get_option('checkout_plaque_required', '1'),
            'unit_enable'            => \Dakhl\Core\Helper::get_option('checkout_unit_enable', '1'),
            'unit_required'          => \Dakhl\Core\Helper::get_option('checkout_unit_required', '0'),
            'address_required'       => \Dakhl\Core\Helper::get_option('checkout_address_required', '1'),
            'city_required'          => \Dakhl\Core\Helper::get_option('checkout_city_required', '1'),
            'name_required'          => \Dakhl\Core\Helper::get_option('checkout_name_required', '1'),
            'auth_enable_sms'        => \Dakhl\Core\Helper::get_option('auth_enable_sms', '1'),
            'toman_svg'              => class_exists('\Dakhl\Core\DakhlCurrency') ? \Dakhl\Core\DakhlCurrency::get_toman_svg() : 'تومان',
        ]);
    }



    /**
     * Enqueue Admin Panel Assets (Only on settings pages)
     */
    public function enqueue_admin_assets($hook) {
        // Only load on Dakhl options page
        if (strpos($hook, 'dakhl-settings') === false && strpos($hook, 'page_dakhl') === false) {
            return;
        }

        wp_enqueue_media();

        $ver = defined('DAKHL_VERSION') ? DAKHL_VERSION : '1.0.0';

        // Vazirmatn Font (Loaded Locally)
        wp_enqueue_style(
            'dakhl-vazirmatn-font',
            get_template_directory_uri() . '/assets/fonts/vazirmatn/Vazirmatn-font-face.css',
            [],
            $ver
        );

        // Admin CSS (Minified)
        $admin_css = file_exists(get_template_directory() . '/assets/css/dakhl-admin.min.css') ? '/assets/css/dakhl-admin.min.css' : '/assets/css/dakhl-admin.css';
        $admin_css_ver = file_exists(get_template_directory() . $admin_css) ? filemtime(get_template_directory() . $admin_css) : $ver;
        wp_enqueue_style(
            'dakhl-admin-style',
            get_template_directory_uri() . $admin_css,
            ['dakhl-vazirmatn-font'],
            $admin_css_ver
        );

        // Admin JS
        $admin_js = '/assets/js/dakhl-admin.js';
        $admin_js_ver = file_exists(get_template_directory() . $admin_js) ? filemtime(get_template_directory() . $admin_js) : $ver;
        wp_enqueue_script(
            'dakhl-admin-script',
            get_template_directory_uri() . $admin_js,
            ['jquery'],
            $admin_js_ver,
            true
        );

        wp_localize_script('dakhl-admin-script', 'dakhl_admin_obj', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('dakhl_admin_nonce'),
            'saving_text' => __('در حال ذخیره‌سازی تنظیمات...', 'dakhl'),
            'saved_text' => __('تنظیمات با موفقیت ذخیره شد!', 'dakhl'),
            'error_text' => __('خطا در ذخیره‌سازی تنظیمات.', 'dakhl'),
        ]);

        // Clean up WordPress update nag and footer text in admin
        remove_action('admin_notices', 'update_nag', 3);
        add_filter('admin_footer_text', '__return_empty_string', 11);
        add_filter('update_footer', '__return_empty_string', 11);
    }

    /**
     * Output custom inline styles from Dakhl settings
     */
    public function output_custom_inline_css() {
        $primary = Helper::get_option('primary_color', '#ec4899');
        $secondary = Helper::get_option('secondary_color', '#6366f1');
        $accent = Helper::get_option('accent_color', '#10b981');
        $custom_css = Helper::get_option('custom_css', '');
        $mega_menu_columns = Helper::get_option('mega_menu_columns', '4');

        $menu_hover_style = Helper::get_option('header_menu_hover_style', 'line');
        $menu_accent_color = Helper::get_option('header_menu_accent_color', '#FFB800');

        $site_font_type    = Helper::get_option('site_font_type', 'vazirmatn');
        $custom_woff2      = Helper::get_option('site_custom_font_woff2', '');
        $custom_woff       = Helper::get_option('site_custom_font_woff', '');
        $custom_ttf        = Helper::get_option('site_custom_font_ttf', '');
        $custom_name       = Helper::get_option('site_custom_font_name', '');
        $apply_admin       = Helper::get_option('site_custom_font_apply_admin', '0');
        $has_custom_font   = ($site_font_type === 'custom' && (!empty($custom_woff2) || !empty($custom_woff) || !empty($custom_ttf)));

        echo '<style id="dakhl-dynamic-css">';

        if ($has_custom_font) {
            $family_name = !empty($custom_name) ? sanitize_text_field($custom_name) : 'RokhsarCustomFont';
            $src_parts = [];
            if (!empty($custom_woff2)) { 
                $src_parts[] = "url('" . esc_url($custom_woff2) . "') format('woff2 supports variations'), url('" . esc_url($custom_woff2) . "') format('woff2-variations'), url('" . esc_url($custom_woff2) . "') format('woff2')"; 
            }
            if (!empty($custom_woff))  { $src_parts[] = "url('" . esc_url($custom_woff) . "') format('woff')"; }
            if (!empty($custom_ttf))   { $src_parts[] = "url('" . esc_url($custom_ttf) . "') format('truetype')"; }
            $src_css = implode(', ', $src_parts);

            echo "@font-face {\n";
            echo "  font-family: '{$family_name}';\n";
            echo "  src: {$src_css};\n";
            echo "  font-weight: 100 900;\n";
            echo "  font-style: normal;\n";
            echo "  font-display: swap;\n";
            echo "}\n";
            echo "@font-face {\n";
            echo "  font-family: '{$family_name}';\n";
            echo "  src: {$src_css};\n";
            echo "  font-weight: normal;\n";
            echo "  font-style: normal;\n";
            echo "  font-display: swap;\n";
            echo "}\n";
            echo "@font-face {\n";
            echo "  font-family: '{$family_name}';\n";
            echo "  src: {$src_css};\n";
            echo "  font-weight: bold;\n";
            echo "  font-style: normal;\n";
            echo "  font-display: swap;\n";
            echo "}\n";

            // Also alias Vazirmatn so any hardcoded font-family: 'Vazirmatn' in CSS automatically renders the custom font
            echo "@font-face {\n";
            echo "  font-family: 'Vazirmatn';\n";
            echo "  src: {$src_css};\n";
            echo "  font-weight: 100 900;\n";
            echo "  font-style: normal;\n";
            echo "  font-display: swap;\n";
            echo "}\n";
            echo "@font-face {\n";
            echo "  font-family: 'Vazirmatn';\n";
            echo "  src: {$src_css};\n";
            echo "  font-weight: normal;\n";
            echo "  font-style: normal;\n";
            echo "  font-display: swap;\n";
            echo "}\n";
            echo "@font-face {\n";
            echo "  font-family: 'Vazirmatn';\n";
            echo "  src: {$src_css};\n";
            echo "  font-weight: bold;\n";
            echo "  font-style: normal;\n";
            echo "  font-display: swap;\n";
            echo "}\n";

            if (!is_admin() || $apply_admin === '1') {
                echo "html, body, body *, button, input, select, textarea, p, h1, h2, h3, h4, h5, h6, span, a, div, .dakhl-theme-wrapper, .elementor-widget, .elementor-widget * {\n";
                echo "  font-family: '{$family_name}', 'Vazirmatn', -apple-system, BlinkMacSystemFont, Tahoma, sans-serif !important;\n";
                echo "}\n";
            }
        }

        if (class_exists('\\Dakhl\\Core\\DakhlCurrency') && \Dakhl\Core\DakhlCurrency::is_font_toman_active()) {
            echo ".woocommerce-Price-currencySymbol, .dakhl-toman-font-badge, .dakhl-price-toman, .dakhl-cs-currency-unit {\n";
            echo "  font-feature-settings: 'ss01' 1 !important;\n";
            echo "  -webkit-font-feature-settings: 'ss01' 1 !important;\n";
            echo "  display: inline-block !important;\n";
            echo "  vertical-align: middle !important;\n";
            echo "}\n";
            echo ".dakhl-toman-font-badge .dakhl-toman-svg, .dakhl-toman-font-badge svg {\n";
            echo "  display: none !important;\n";
            echo "}\n";
        }

        echo ':root {';
        if ($has_custom_font) {
            echo '--dakhl-font: \'' . esc_attr($family_name) . '\', \'Vazirmatn\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif !important;';
            echo '--dakhl-font-body: \'' . esc_attr($family_name) . '\', \'Vazirmatn\', Tahoma, sans-serif !important;';
        } else {
            echo '--dakhl-font: \'Vazirmatn\', -apple-system, BlinkMacSystemFont, \'Segoe UI\', Roboto, sans-serif;';
            echo '--dakhl-font-body: \'Vazirmatn\', Tahoma, sans-serif;';
        }
        echo '--dakhl-primary: ' . esc_attr($primary) . ';';
        echo '--dakhl-secondary: ' . esc_attr($secondary) . ';';
        echo '--dakhl-accent: ' . esc_attr($accent) . ';';
        echo '--dakhl-menu-accent: ' . esc_attr($menu_accent_color) . ';';
        
        $header_bg_color = Helper::get_option('header_bg_color', 'rgba(255, 255, 255, 0.9)');
        $header_text_color = Helper::get_option('header_text_color', '#1f2937');
        $header_padding_top = Helper::get_option('header_padding_top', '10');
        $header_padding_bottom = Helper::get_option('header_padding_bottom', '10');
        $header_border_bottom = Helper::get_option('header_border_bottom', '1');
        
        echo '--dakhl-header-bg: ' . esc_attr($header_bg_color) . ';';
        echo '--dakhl-header-color: ' . esc_attr($header_text_color) . ';';
        echo '--dakhl-header-pt: ' . esc_attr($header_padding_top) . 'px;';
        echo '--dakhl-header-pb: ' . esc_attr($header_padding_bottom) . 'px;';
        if ($header_border_bottom === '1') {
            echo '--dakhl-header-border: 1px solid rgba(0,0,0,0.05);';
        } else {
            echo '--dakhl-header-border: none;';
        }
        echo '--dakhl-mega-cols: ' . esc_attr($mega_menu_columns) . ';';
        echo '}';

        // Dynamic Menu Hover Styles
        $hex = ltrim($menu_accent_color, '#');
        if (strlen($hex) == 3) {
            $r = hexdec(substr($hex, 0, 1) . substr($hex, 0, 1));
            $g = hexdec(substr($hex, 1, 1) . substr($hex, 1, 1));
            $b = hexdec(substr($hex, 2, 1) . substr($hex, 2, 1));
        } elseif (strlen($hex) == 6) {
            $r = hexdec(substr($hex, 0, 2));
            $g = hexdec(substr($hex, 2, 2));
            $b = hexdec(substr($hex, 4, 2));
        } else {
            $r = 255; $g = 184; $b = 0;
        }
        $capsule_hover_bg  = "rgba({$r}, {$g}, {$b}, 0.12)";
        $capsule_active_bg = "rgba({$r}, {$g}, {$b}, 0.18)";

        if ($menu_hover_style === 'capsule') {
            echo '.dakhl-main-menu-list > li > a::before { display: none !important; }';
            echo '.dakhl-main-menu-list > li > a { display: inline-flex !important; align-items: center !important; justify-content: center !important; vertical-align: middle !important; padding: 8px 16px !important; margin: 4px 2px !important; border-radius: 12px !important; font-size: 14px !important; transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important; color: #475569 !important; }';
            echo '.dakhl-main-menu-list > li > a:hover, .dakhl-main-menu-list > li.is-clicked > a { background: ' . esc_attr($capsule_hover_bg) . ' !important; background: color-mix(in srgb, var(--dakhl-menu-accent) 14%, transparent) !important; color: #0f172a !important; }';
            echo '.dakhl-main-menu-list > li.current-menu-item > a { background: ' . esc_attr($capsule_active_bg) . ' !important; background: color-mix(in srgb, var(--dakhl-menu-accent) 18%, transparent) !important; color: ' . esc_attr($menu_accent_color) . ' !important; font-weight: 800 !important; }';
        } elseif ($menu_hover_style === 'glow') {
            echo '.dakhl-main-menu-list > li > a::before { display: none !important; }';
            echo '.dakhl-main-menu-list > li > a { display: inline-flex !important; align-items: center !important; justify-content: center !important; vertical-align: middle !important; padding: 10px 16px !important; font-size: 14.5px !important; transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1) !important; color: #475569 !important; }';
            echo '.dakhl-main-menu-list > li > a:hover, .dakhl-main-menu-list > li.is-clicked > a { color: #0f172a !important; text-shadow: 0 0 14px ' . esc_attr($menu_accent_color) . '; transform: translateY(-2px); }';
            echo '.dakhl-main-menu-list > li.current-menu-item > a { color: ' . esc_attr($menu_accent_color) . ' !important; font-weight: 800 !important; }';
        } else {
            // Default: Line style with dynamic color
            echo '.dakhl-main-menu-list > li > a { display: inline-flex !important; align-items: center !important; justify-content: center !important; vertical-align: middle !important; padding: 10px 18px !important; font-size: 14.5px !important; color: #475569 !important; }';
            echo '.dakhl-main-menu-list > li > a::before { background: ' . esc_attr($menu_accent_color) . ' !important; height: 3px !important; border-radius: 4px !important; }';
            echo '.dakhl-main-menu-list > li > a:hover, .dakhl-main-menu-list > li.is-clicked > a { color: #0f172a !important; }';
            echo '.dakhl-main-menu-list > li.current-menu-item > a { color: ' . esc_attr($menu_accent_color) . ' !important; }';
        }

        // Category Trigger Button & Mega Menu Dynamic Styling
        $cat_btn_bg      = Helper::get_option('header_category_btn_bg', $primary);
        if (empty($cat_btn_bg) || $cat_btn_bg === '#008060') {
            $cat_btn_bg = $primary;
        }
        $cat_btn_color   = Helper::get_option('header_category_btn_color', '#ffffff');
        $cat_palette     = Helper::get_color_palette($cat_btn_bg);
        $mega_tab_accent = Helper::get_option('mega_menu_tab_accent_color', $primary);
        if (empty($mega_tab_accent) || $mega_tab_accent === '#008060' || $mega_tab_accent === '#FFB800') {
            $mega_tab_accent = !empty($cat_palette['accent']) ? $cat_palette['accent'] : $primary;
        }

        echo ':root {';
        echo '--dakhl-cat-btn-start: ' . esc_attr($cat_palette['start']) . ';';
        echo '--dakhl-cat-btn-end: ' . esc_attr($cat_palette['end']) . ';';
        echo '--dakhl-cat-btn-hover-start: ' . esc_attr($cat_palette['hover_start']) . ';';
        echo '--dakhl-cat-btn-hover-end: ' . esc_attr($cat_palette['hover_end']) . ';';
        echo '--dakhl-cat-btn-color: ' . esc_attr($cat_btn_color) . ';';
        echo '--dakhl-cat-btn-shadow: ' . esc_attr($cat_palette['shadow']) . ';';
        echo '--dakhl-cat-btn-shadow-hover: ' . esc_attr($cat_palette['shadow_hover']) . ';';
        echo '--dakhl-mega-accent: ' . esc_attr($cat_palette['accent']) . ';';
        echo '--dakhl-mega-accent-light: ' . esc_attr($cat_palette['badge_end']) . ';';
        echo '--dakhl-mega-accent-bg: ' . esc_attr($cat_palette['accent_bg']) . ';';
        echo '--dakhl-mega-accent-shadow: ' . esc_attr($cat_palette['accent_shadow']) . ';';
        echo '--dakhl-mega-accent-border: ' . esc_attr($cat_palette['accent_border']) . ';';

        // PWA Install Dynamic Palette
        $pwa_color   = Helper::get_option('pwa_theme_color', $primary);
        if (empty($pwa_color) || $pwa_color === '#008060') {
            $pwa_color = $primary;
        }
        $pwa_palette = Helper::get_color_palette($pwa_color);
        echo '--dakhl-pwa-btn-start: ' . esc_attr($pwa_palette['start']) . ';';
        echo '--dakhl-pwa-btn-end: ' . esc_attr($pwa_palette['end']) . ';';
        echo '--dakhl-pwa-btn-shadow: ' . esc_attr($pwa_palette['shadow']) . ';';
        echo '--dakhl-pwa-btn-shadow-hover: ' . esc_attr($pwa_palette['shadow_hover']) . ';';
        echo '}';

        echo '.dakhl-main-menu-list > li > a.dakhl-category-trigger-btn {';
        echo 'background: linear-gradient(135deg, ' . esc_attr($cat_palette['start']) . ' 0%, ' . esc_attr($cat_palette['end']) . ' 100%) !important; ';
        echo 'color: ' . esc_attr($cat_btn_color) . ' !important; ';
        echo 'box-shadow: 0 4px 16px ' . esc_attr($cat_palette['shadow']) . ' !important; ';
        echo '}';
        echo '.dakhl-main-menu-list > li > a.dakhl-category-trigger-btn:hover {';
        echo 'background: linear-gradient(135deg, ' . esc_attr($cat_palette['hover_start']) . ' 0%, ' . esc_attr($cat_palette['hover_end']) . ' 100%) !important; ';
        echo 'box-shadow: 0 6px 20px ' . esc_attr($cat_palette['shadow_hover']) . ' !important; ';
        echo '}';
        echo '.dakhl-main-menu-list > li > a.dakhl-category-trigger-btn .dakhl-menu-icon-wrap, ';
        echo '.dakhl-main-menu-list > li > a.dakhl-category-trigger-btn .dakhl-menu-icon-wrap svg, ';
        echo '.dakhl-main-menu-list > li > a.dakhl-category-trigger-btn .dakhl-menu-chevron-wrap, ';
        echo '.dakhl-main-menu-list > li > a.dakhl-category-trigger-btn svg {';
        echo 'color: ' . esc_attr($cat_btn_color) . ' !important; ';
        echo 'fill: currentColor !important; ';
        echo '}';

        // Dynamic Cart Pill & Mini-Cart Palette
        echo '.dakhl-cart-btn-pill {';
        echo 'background: linear-gradient(135deg, ' . esc_attr($cat_palette['start']) . ' 0%, ' . esc_attr($cat_palette['end']) . ' 100%) !important; ';
        echo 'color: ' . esc_attr($cat_btn_color) . ' !important; ';
        echo 'box-shadow: 0 4px 16px ' . esc_attr($cat_palette['shadow']) . ' !important; ';
        echo '}';
        echo '.dakhl-cart-btn-pill:hover {';
        echo 'background: linear-gradient(135deg, ' . esc_attr($cat_palette['hover_start']) . ' 0%, ' . esc_attr($cat_palette['hover_end']) . ' 100%) !important; ';
        echo 'box-shadow: 0 6px 20px ' . esc_attr($cat_palette['shadow_hover']) . ' !important; ';
        echo 'color: ' . esc_attr($cat_btn_color) . ' !important; ';
        echo '}';
        echo '.dakhl-cart-btn-pill svg { stroke: ' . esc_attr($cat_btn_color) . ' !important; }';
        echo '.dakhl-cart-btn-pill .dakhl-cart-pill-title { color: ' . esc_attr($cat_btn_color) . ' !important; }';
        echo '.dakhl-mini-cart-cta-cart-primary {';
        echo 'background: linear-gradient(135deg, ' . esc_attr($cat_palette['start']) . ' 0%, ' . esc_attr($cat_palette['end']) . ' 100%) !important; ';
        echo 'color: ' . esc_attr($cat_btn_color) . ' !important; ';
        echo 'box-shadow: 0 4px 14px ' . esc_attr($cat_palette['shadow']) . ' !important; ';
        echo '}';
        echo '.dakhl-mini-cart-cta-cart-primary:hover {';
        echo 'background: linear-gradient(135deg, ' . esc_attr($cat_palette['hover_start']) . ' 0%, ' . esc_attr($cat_palette['hover_end']) . ' 100%) !important; ';
        echo 'box-shadow: 0 6px 18px ' . esc_attr($cat_palette['shadow_hover']) . ' !important; ';
        echo 'color: ' . esc_attr($cat_btn_color) . ' !important; ';
        echo '}';
        echo '.dakhl-mini-cart-cta-cart-primary span { color: ' . esc_attr($cat_btn_color) . ' !important; }';
        echo '.dakhl-mini-cart-cta-cart-primary svg { stroke: ' . esc_attr($cat_btn_color) . ' !important; color: ' . esc_attr($cat_btn_color) . ' !important; }';
        echo '.dakhl-mini-cart-card-price, .dakhl-mini-cart-card-price .woocommerce-Price-amount, .summary-row.is-total .total-val, .summary-row.is-total .total-val .woocommerce-Price-amount { color: ' . esc_attr($mega_tab_accent) . ' !important; }';

        echo '.dakhl-main-menu-list .sub-menu > li.dakhl-mega-menu-tab:hover > a, ';
        echo '.dakhl-main-menu-list .sub-menu > li.dakhl-mega-menu-tab.is-active > a, ';
        echo '.dakhl-main-menu-list .sub-menu.dakhl-mega-menu-container:not(:hover) .sub-menu > li.dakhl-mega-menu-tab:first-child > a {';
        echo 'color: ' . esc_attr($mega_tab_accent) . ' !important; border-color: ' . esc_attr($mega_tab_accent) . ' !important; }';
        echo '.dakhl-main-menu-list .sub-menu .sub-menu.dakhl-mega-menu-panel > li > a { border-color: ' . esc_attr($mega_tab_accent) . ' !important; }';
        echo '.dakhl-main-menu-list .sub-menu .sub-menu.dakhl-mega-menu-panel > li > a:hover { color: ' . esc_attr($mega_tab_accent) . ' !important; }';
        echo '.dakhl-main-menu-list .sub-menu .sub-menu.dakhl-mega-menu-panel .sub-menu > li > a:hover { color: ' . esc_attr($mega_tab_accent) . ' !important; }';

        // Mobile Header Dynamic Primary Color
        $mobile_primary_color = Helper::get_option('mobile_header_primary_color', $primary);
        echo '.dakhl-mobile-services .primary-service, .dakhl-mobile-services .service-item.primary-service, .dakhl-mobile-services .primary-service .service-text, .dakhl-mobile-services .service-item.primary-service .service-text { background-color: ' . esc_attr($mobile_primary_color) . ' !important; color: #ffffff !important; }';
        echo '.dakhl-mobile-services .primary-service .service-icon svg path, .dakhl-mobile-services .service-item.primary-service .service-icon svg, .dakhl-mobile-services .service-item.primary-service .service-icon svg path { fill: #ffffff !important; color: #ffffff !important; }';

        // Mobile Drawer Socials Dynamic Styling
        $drawer_social_bg = Helper::get_option('mobile_drawer_socials_bg', '#f1f5f9');
        if (!empty($drawer_social_bg) && $drawer_social_bg !== '#f1f5f9') {
            echo '.dakhl-drawer-socials { background: ' . esc_attr($drawer_social_bg) . ' !important; }';
        }

        // Footer Features Dynamic Hover Color
        $footer_features_hover = Helper::get_option('footer_desktop_features_hover_color', $primary);
        if (!empty($footer_features_hover)) {
            echo ':root { --dakhl-features-hover: ' . esc_attr($footer_features_hover) . '; }';
            echo '.dk-feature-item:hover .feature-icon, .dk-feature-item:hover span { color: var(--dk-item-hover, var(--dakhl-features-hover, ' . esc_attr($primary) . ')) !important; }';
            echo '.dk-feature-item:hover .feature-icon svg { fill: var(--dk-item-hover, var(--dakhl-features-hover, ' . esc_attr($primary) . ')) !important; }';
        }

        // Footer Desktop Dynamic Colors & Palette
        $footer_accent_color = Helper::get_option('footer_desktop_accent_color', $primary);
        if (empty($footer_accent_color) || $footer_accent_color === '#008060') {
            $footer_accent_color = $primary;
        }
        $footer_btn_color    = Helper::get_option('footer_desktop_btn_color', '#ffffff');
        $footer_bg_color     = Helper::get_option('footer_desktop_bg_color', '#ffffff');
        $footer_palette      = Helper::get_color_palette($footer_accent_color);

        echo ':root {';
        echo '--dakhl-footer-accent: ' . esc_attr($footer_palette['accent']) . ';';
        echo '--dakhl-footer-accent-light: ' . esc_attr($footer_palette['badge_end']) . ';';
        echo '--dakhl-footer-accent-bg: ' . esc_attr($footer_palette['accent_bg']) . ';';
        echo '--dakhl-footer-accent-shadow: ' . esc_attr($footer_palette['accent_shadow']) . ';';
        echo '--dakhl-footer-accent-border: ' . esc_attr($footer_palette['accent_border']) . ';';
        echo '--dakhl-footer-btn-start: ' . esc_attr($footer_palette['start']) . ';';
        echo '--dakhl-footer-btn-end: ' . esc_attr($footer_palette['end']) . ';';
        echo '--dakhl-footer-btn-hover-start: ' . esc_attr($footer_palette['hover_start']) . ';';
        echo '--dakhl-footer-btn-hover-end: ' . esc_attr($footer_palette['hover_end']) . ';';
        echo '--dakhl-footer-btn-color: ' . esc_attr($footer_btn_color) . ';';
        echo '--dakhl-footer-btn-shadow: ' . esc_attr($footer_palette['shadow']) . ';';
        echo '--dakhl-footer-btn-shadow-hover: ' . esc_attr($footer_palette['shadow_hover']) . ';';
        echo '--dakhl-footer-bg: ' . esc_attr($footer_bg_color) . ';';
        echo '}';

        echo '.dakhl-footer-box { background: var(--dakhl-footer-bg, #ffffff) !important; }';
        echo '.dk-footer-contact-pill.phone-pill { background: var(--dakhl-footer-accent-bg) !important; border-color: var(--dakhl-footer-accent-border) !important; color: var(--dakhl-footer-accent) !important; }';
        echo '.dk-footer-contact-pill.phone-pill .pill-icon, .dk-footer-contact-pill.phone-pill svg { color: var(--dakhl-footer-accent) !important; }';
        echo '.dk-back-to-top:hover { background: linear-gradient(135deg, var(--dakhl-footer-btn-start) 0%, var(--dakhl-footer-btn-end) 100%) !important; color: var(--dakhl-footer-btn-color) !important; border-color: var(--dakhl-footer-btn-start) !important; box-shadow: 0 4px 14px var(--dakhl-footer-btn-shadow) !important; }';
        echo '.dk-back-to-top:hover svg, .dk-back-to-top:hover .btt-arrow-icon { color: var(--dakhl-footer-btn-color) !important; stroke: var(--dakhl-footer-btn-color) !important; }';
        echo '.footer-widget-title::before, .dk-footer-widget-col .widget-title::before, .dk-footer-social h4::before, .dk-footer-newsletter h4::before { background: linear-gradient(180deg, var(--dakhl-footer-btn-start) 0%, var(--dakhl-footer-accent-light) 100%) !important; box-shadow: 0 2px 6px var(--dakhl-footer-btn-shadow) !important; }';
        echo '.dk-footer-widget-col ul li a:hover { color: var(--dakhl-footer-accent) !important; }';
        echo '.dk-footer-widget-col ul li a:hover::before { background: var(--dakhl-footer-accent) !important; box-shadow: 0 0 6px var(--dakhl-footer-btn-shadow) !important; }';
        echo '.dk-newsletter-form input:focus { border-color: var(--dakhl-footer-accent) !important; box-shadow: 0 0 0 3px var(--dakhl-footer-accent-bg) !important; }';
        echo '.dk-newsletter-form button { background: linear-gradient(135deg, var(--dakhl-footer-btn-start) 0%, var(--dakhl-footer-btn-end) 100%) !important; color: var(--dakhl-footer-btn-color) !important; box-shadow: 0 4px 14px var(--dakhl-footer-btn-shadow) !important; }';
        echo '.dk-newsletter-form button:hover { background: linear-gradient(135deg, var(--dakhl-footer-btn-hover-start) 0%, var(--dakhl-footer-btn-hover-end) 100%) !important; box-shadow: 0 6px 20px var(--dakhl-footer-btn-shadow-hover) !important; color: var(--dakhl-footer-btn-color) !important; }';
        echo '.dk-read-more-btn { color: var(--dakhl-footer-accent) !important; }';
        echo '.dk-read-more-btn svg { stroke: var(--dakhl-footer-accent) !important; color: var(--dakhl-footer-accent) !important; }';
        echo '.dk-symbol:hover { border-color: var(--dakhl-footer-accent) !important; box-shadow: 0 8px 20px -2px var(--dakhl-footer-btn-shadow) !important; }';
        echo '.dk-footer-app-banner { background-color: #f8fafc !important; border-color: #e2e8f0 !important; box-shadow: none !important; }';
        echo '.dk-footer-app-banner:hover { border-color: #cbd5e1 !important; box-shadow: 0 4px 14px rgba(0,0,0,0.03) !important; }';
        echo '.dk-footer-app-btn { color: var(--dakhl-footer-accent) !important; border-color: color-mix(in srgb, var(--dakhl-footer-accent) 35%, #e2e8f0) !important; }';
        echo '.dk-footer-app-btn:hover { border-color: var(--dakhl-footer-accent) !important; }';
        echo '.dk-footer-app-icon { color: var(--dakhl-footer-accent) !important; }';
        echo '.dk-pwa-notice-btn-install { background: linear-gradient(135deg, var(--dakhl-pwa-btn-start, var(--dakhl-primary)) 0%, var(--dakhl-pwa-btn-end, var(--dakhl-secondary)) 100%) !important; box-shadow: 0 4px 14px var(--dakhl-pwa-btn-shadow, rgba(0,0,0,0.2)) !important; }';
        echo '.dk-pwa-notice-btn-install:hover { box-shadow: 0 6px 18px var(--dakhl-pwa-btn-shadow-hover, rgba(0,0,0,0.3)) !important; }';
        echo '.dk-pwa-install-btn { background: linear-gradient(135deg, var(--dakhl-pwa-btn-start, var(--dakhl-primary)) 0%, var(--dakhl-pwa-btn-end, var(--dakhl-secondary)) 100%) !important; }';

        // Single Product Page Custom Button Colors & Elements
        $p_cart_bg      = Helper::get_option('product_btn_cart_bg', '#ef4056');
        $p_cart_color   = Helper::get_option('product_btn_cart_color', '#ffffff');
        $p_cart_hover   = Helper::get_option('product_btn_cart_hover_bg', '#dc2626');
        $p_specs_color  = Helper::get_option('product_btn_specs_color', '#3b82f6');
        $p_read_more_c  = Helper::get_option('product_read_more_color', '#64748b');
        $p_review_c     = Helper::get_option('product_btn_add_review_color', '#ef4056');
        $p_submit_rev_c = Helper::get_option('product_btn_submit_review_color', '#ef4056');
        $p_stars_color  = Helper::get_option('product_rating_stars_color', '#ef4056');

        $p_cfp_bg       = Helper::get_option('call_for_price_btn_bg', '#10b981');
        $p_cfp_color    = Helper::get_option('call_for_price_btn_color', '#ffffff');
        $p_cfp_hover    = Helper::get_option('call_for_price_btn_hover_bg', '#059669');

        echo ':root {';
        echo '--dakhl-btn-cart-bg: ' . esc_attr($p_cart_bg) . ';';
        echo '--dakhl-btn-cart-color: ' . esc_attr($p_cart_color) . ';';
        echo '--dakhl-btn-cart-hover: ' . esc_attr($p_cart_hover) . ';';
        echo '--dakhl-btn-cfp-bg: ' . esc_attr($p_cfp_bg) . ';';
        echo '--dakhl-btn-cfp-color: ' . esc_attr($p_cfp_color) . ';';
        echo '--dakhl-btn-cfp-hover: ' . esc_attr($p_cfp_hover) . ';';
        echo '--dakhl-btn-specs-color: ' . esc_attr($p_specs_color) . ';';
        echo '--dakhl-read-more-color: ' . esc_attr($p_read_more_c) . ';';
        echo '--dakhl-btn-review-color: ' . esc_attr($p_review_c) . ';';
        echo '--dakhl-btn-review-submit: ' . esc_attr($p_submit_rev_c) . ';';
        echo '--dakhl-rating-stars-color: ' . esc_attr($p_stars_color) . ';';
        echo '}';

        // Call for Price Buttons - Unified for Mobile, Desktop, and Sticky (Capsule Pill Shaped)
        echo '.dakhl-call-for-price-btn, a.dakhl-call-for-price-btn, .dakhl-buy-box .dakhl-call-for-price-btn, .dakhl-mobile-sticky-cart .dakhl-call-for-price-btn, .dakhl-sticky-buy-box .dakhl-call-for-price-btn { background: var(--dakhl-btn-cfp-bg) !important; background-image: none !important; color: var(--dakhl-btn-cfp-color) !important; border-color: var(--dakhl-btn-cfp-bg) !important; border-radius: 9999px !important; box-shadow: 0 6px 20px -3px color-mix(in srgb, var(--dakhl-btn-cfp-bg) 40%, transparent) !important; display: inline-flex !important; align-items: center !important; justify-content: center !important; gap: 8px !important; text-decoration: none !important; cursor: pointer !important; }';
        echo '.dakhl-call-for-price-btn svg, a.dakhl-call-for-price-btn svg { color: var(--dakhl-btn-cfp-color) !important; stroke: var(--dakhl-btn-cfp-color) !important; }';
        echo '.dakhl-call-for-price-btn:hover, a.dakhl-call-for-price-btn:hover, .dakhl-buy-box .dakhl-call-for-price-btn:hover, .dakhl-mobile-sticky-cart .dakhl-call-for-price-btn:hover, .dakhl-sticky-buy-box .dakhl-call-for-price-btn:hover { background: var(--dakhl-btn-cfp-hover) !important; background-image: none !important; color: var(--dakhl-btn-cfp-color) !important; border-color: var(--dakhl-btn-cfp-hover) !important; box-shadow: 0 10px 24px -3px color-mix(in srgb, var(--dakhl-btn-cfp-hover) 50%, transparent) !important; transform: translateY(-2px) !important; }';

        // Add to Cart Buttons - Unified for Mobile, Desktop, Simple & Variable
        echo '.dakhl-custom-add-to-cart-btn:not(.out-of-stock):not([disabled]), .dakhl-buy-box .dakhl-custom-add-to-cart-btn:not(.out-of-stock):not([disabled]), .dakhl-buy-box-bottom .dakhl-custom-add-to-cart-btn:not(.out-of-stock):not([disabled]), .dakhl-buy-box-bottom .button.alt:not(.out-of-stock):not([disabled]), .dakhl-mobile-sticky-cart .dakhl-sticky-add-btn:not(.out-of-stock):not([disabled]), .dakhl-mobile-sticky-cart .dakhl-custom-add-to-cart-btn:not(.out-of-stock):not([disabled]), .single_add_to_cart_button:not(.out-of-stock):not([disabled]), .dakhl-sticky-cart-btn:not(.out-of-stock):not([disabled]), .dakhl-sticky-add-btn:not(.out-of-stock):not([disabled]), .dakhl-sticky-buy-box .dakhl-sticky-add-btn:not(.out-of-stock):not([disabled]), .dakhl-sticky-action-btn:not(.out-of-stock):not([disabled]), button.single_add_to_cart_button.button:not(.out-of-stock):not([disabled]) { background: var(--dakhl-btn-cart-bg) !important; background-image: none !important; color: var(--dakhl-btn-cart-color) !important; border-color: var(--dakhl-btn-cart-bg) !important; box-shadow: 0 6px 20px -3px color-mix(in srgb, var(--dakhl-btn-cart-bg) 40%, transparent) !important; }';
        echo '.dakhl-custom-add-to-cart-btn:not(.out-of-stock) svg, .dakhl-buy-box .dakhl-custom-add-to-cart-btn:not(.out-of-stock) svg, .dakhl-mobile-sticky-cart .dakhl-sticky-add-btn:not(.out-of-stock) svg, .dakhl-sticky-add-btn:not(.out-of-stock) svg { color: var(--dakhl-btn-cart-color) !important; stroke: var(--dakhl-btn-cart-color) !important; }';
        echo '.dakhl-custom-add-to-cart-btn:not(.out-of-stock):not([disabled]):hover, .dakhl-buy-box .dakhl-custom-add-to-cart-btn:not(.out-of-stock):not([disabled]):hover, .dakhl-buy-box-bottom .dakhl-custom-add-to-cart-btn:not(.out-of-stock):not([disabled]):hover, .dakhl-buy-box-bottom .button.alt:not(.out-of-stock):not([disabled]):hover, .dakhl-mobile-sticky-cart .dakhl-sticky-add-btn:not(.out-of-stock):not([disabled]):hover, .dakhl-mobile-sticky-cart .dakhl-custom-add-to-cart-btn:not(.out-of-stock):not([disabled]):hover, .single_add_to_cart_button:not(.out-of-stock):not([disabled]):hover, .dakhl-sticky-cart-btn:not(.out-of-stock):not([disabled]):hover, .dakhl-sticky-add-btn:not(.out-of-stock):not([disabled]):hover, .dakhl-sticky-buy-box .dakhl-sticky-add-btn:not(.out-of-stock):not([disabled]):hover, .dakhl-sticky-action-btn:not(.out-of-stock):not([disabled]):hover, button.single_add_to_cart_button.button:not(.out-of-stock):not([disabled]):hover { background: var(--dakhl-btn-cart-hover) !important; background-image: none !important; color: var(--dakhl-btn-cart-color) !important; border-color: var(--dakhl-btn-cart-hover) !important; box-shadow: 0 10px 24px -3px color-mix(in srgb, var(--dakhl-btn-cart-hover) 50%, transparent) !important; }';
        echo '.dakhl-custom-add-to-cart-btn.out-of-stock, .dakhl-custom-add-to-cart-btn[disabled], .dakhl-sticky-add-btn.out-of-stock, .dakhl-sticky-add-btn[disabled], .dakhl-buy-box .dakhl-custom-add-to-cart-btn.out-of-stock, .dakhl-buy-box .dakhl-custom-add-to-cart-btn[disabled], .dakhl-mobile-sticky-cart .dakhl-sticky-add-btn.out-of-stock, .dakhl-mobile-sticky-cart .dakhl-sticky-add-btn[disabled], .dakhl-sticky-buy-box .dakhl-sticky-add-btn.out-of-stock, .dakhl-sticky-buy-box .dakhl-sticky-add-btn[disabled] { background: #94a3b8 !important; background-image: none !important; color: #ffffff !important; border-color: #94a3b8 !important; box-shadow: none !important; cursor: not-allowed !important; transform: none !important; opacity: 0.9 !important; }';
        
        // Hide duplicate default WooCommerce out-of-stock badge below buy box
        echo '.dakhl-left-col-wrapper .stock, .dakhl-left-col-wrapper p.stock, .dakhl-buy-box + .stock, .dakhl-buy-box ~ .stock, .dakhl-left-col-wrapper .woocommerce-variation-availability, .single-product .entry-summary p.stock.out-of-stock { display: none !important; }';
        
        // Specs Button
        echo 'button.dakhl-open-unified-modal[data-tab="specs"] { color: var(--dakhl-btn-specs-color) !important; border-color: var(--dakhl-btn-specs-color) !important; }';
        echo 'button.dakhl-open-unified-modal[data-tab="specs"] svg { color: var(--dakhl-btn-specs-color) !important; stroke: var(--dakhl-btn-specs-color) !important; }';

        // Read More Description
        echo '.dakhl-show-more-desc, .dakhl-open-unified-modal[data-tab="intro"] { color: var(--dakhl-read-more-color) !important; }';
        echo '.dakhl-show-more-desc svg, .dakhl-open-unified-modal[data-tab="intro"] svg { color: var(--dakhl-read-more-color) !important; stroke: var(--dakhl-read-more-color) !important; }';

        // Reviews Add & Submit Buttons
        echo '.dakhl-add-review-btn { color: var(--dakhl-btn-review-color) !important; border-color: var(--dakhl-btn-review-color) !important; }';
        echo '.dakhl-add-review-btn:hover { background-color: var(--dakhl-btn-review-color) !important; color: #ffffff !important; }';
        echo '#dakhl-review-form-modal #submit, #dakhl-review-form-modal .dakhl-submit-btn, .dakhl-review-form-content #submit, #review_form #submit { background-color: var(--dakhl-btn-review-submit) !important; color: #ffffff !important; border-color: var(--dakhl-btn-review-submit) !important; }';
        echo '.comment-form-rating .dakhl-rating-label { color: var(--dakhl-rating-stars-color) !important; }';
        echo '.dakhl-star-select.active, .dakhl-interactive-stars .dakhl-star-select.active { color: var(--dakhl-rating-stars-color) !important; stroke: var(--dakhl-rating-stars-color) !important; }';
        echo '.dakhl-star-select.active polygon, .dakhl-interactive-stars .dakhl-star-select.active polygon { fill: var(--dakhl-rating-stars-color) !important; stroke: var(--dakhl-rating-stars-color) !important; }';
        echo '.dakhl-star-select:hover, .dakhl-interactive-stars .dakhl-star-select:hover { color: var(--dakhl-rating-stars-color) !important; stroke: var(--dakhl-rating-stars-color) !important; }';

        // Video Review Banner Dynamic Gradient & Color
        $vr_color = Helper::get_option('product_video_banner_color', '#db2777');
        echo ':root { --dakhl-vr-color: ' . esc_attr($vr_color) . '; }';
        echo '.dakhl-vr-summary-banner { background: linear-gradient(135deg, #ffffff 0%, color-mix(in srgb, var(--dakhl-vr-color) 7%, #ffffff) 100%) !important; border-color: color-mix(in srgb, var(--dakhl-vr-color) 22%, #e2e8f0) !important; }';
        echo '.dakhl-vr-summary-banner:hover { border-color: color-mix(in srgb, var(--dakhl-vr-color) 45%, #cbd5e1) !important; box-shadow: 0 4px 16px -2px color-mix(in srgb, var(--dakhl-vr-color) 25%, transparent) !important; }';
        echo '.dakhl-vr-banner-icon { background: linear-gradient(135deg, var(--dakhl-vr-color) 0%, color-mix(in srgb, var(--dakhl-vr-color) 82%, #000000) 100%) !important; box-shadow: 0 3px 10px color-mix(in srgb, var(--dakhl-vr-color) 38%, transparent) !important; }';
        echo '.dakhl-vr-summary-banner:hover .dakhl-vr-banner-title { color: var(--dakhl-vr-color) !important; }';
        echo '.dakhl-vr-summary-banner:hover .dakhl-vr-arrow { color: var(--dakhl-vr-color) !important; transform: translateX(-3px); }';

        // Elementor Widgets Dynamic Color Overlays (Inherits demo theme palette seamlessly)
        echo '.dakhl-ct-tab-btn.is-active, .dakhl-tab-btn.is-active, .dakhl-cat-pill.is-active, .dakhl-ranked-tab.is-active { border-color: var(--dakhl-primary) !important; color: var(--dakhl-primary) !important; }';
        echo '.dakhl-ranked-tab.is-active .dakhl-ranked-number { background: var(--dakhl-primary) !important; color: #ffffff !important; }';
        echo '.dakhl-deal-action-btn:hover { background: var(--dakhl-primary) !important; color: #ffffff !important; border-color: var(--dakhl-primary) !important; }';
        echo '.dakhl-panoramic-lounge .dakhl-lounge-view-all:hover { color: var(--dakhl-primary) !important; }';
        echo '.dakhl-carousel-arrow:hover { background: var(--dakhl-primary) !important; color: #ffffff !important; border-color: var(--dakhl-primary) !important; }';

        if (!empty($custom_css)) {
            echo wp_strip_all_tags($custom_css);
        }
        echo '</style>';
    }
}
