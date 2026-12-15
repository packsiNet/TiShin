<?php
/**
 * The Template for displaying product archives, including the main shop page which is a post type archive
 *
 * @package Dakhl
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

// Ultra-Fast Partial AJAX Endpoint for Infinite Scroll & Load More
if ( ! empty( $_GET['dakhl_ajax_products'] ) || ( ! empty( $_SERVER['HTTP_X_DAKHL_AJAX'] ) && $_SERVER['HTTP_X_DAKHL_AJAX'] === 'products' ) ) {
    if ( ! headers_sent() ) {
        header( 'Content-Type: text/html; charset=' . get_bloginfo( 'charset' ) );
        header( 'X-Dakhl-Ajax: products' );
    }

    global $wp_query;
    $current_page = max( 1, (int) get_query_var( 'paged' ) );
    $max_pages    = max( 1, (int) $wp_query->max_num_pages );

    echo '<div class="dakhl-ajax-meta" data-current-page="' . esc_attr( $current_page ) . '" data-max-pages="' . esc_attr( $max_pages ) . '" style="display:none;"></div>';

    if ( have_posts() ) {
        while ( have_posts() ) {
            the_post();
            do_action( 'woocommerce_shop_loop' );
            wc_get_template_part( 'content', 'product' );
        }
    }
    exit;
}

get_header( 'shop' );
?>

<main class="dakhl-main-content">
    <?php
    $elementor_shop_archive_id = \Dakhl\Core\Helper::get_option('elementor_shop_archive_id', '');
    
    $archive_content = $elementor_shop_archive_id && class_exists('\Elementor\Plugin')
        ? \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($elementor_shop_archive_id)
        : '';
    if (trim($archive_content) !== '') {
        // Output the Elementor Template designed for Shop Archive
        echo '<div class="dakhl-elementor-shop-archive-wrapper">';
        echo $archive_content;
        echo '</div>';
    } else {
        // Custom Shop Layout
        // Remove default actions to place them manually
        remove_action('woocommerce_before_shop_loop', 'woocommerce_result_count', 20);
        remove_action('woocommerce_before_shop_loop', 'woocommerce_catalog_ordering', 30);
        remove_action('woocommerce_archive_description', 'woocommerce_taxonomy_archive_description', 10);
        remove_action('woocommerce_archive_description', 'woocommerce_product_archive_description', 10);
        ?>
        <div class="dakhl-container">
            <?php do_action( 'woocommerce_before_main_content' ); ?>

            <?php 
            /**
             * Hook: woocommerce_archive_description.
             * We use this to output our custom category banner and promos.
             */
            do_action( 'woocommerce_archive_description' ); 
            ?>

            <!-- Dedicated Full-Width Shop Categories Section (Above Sidebar & Products) -->
            <?php if (is_shop() && !is_search()) : ?>
                <?php
                $cached_cats_html = get_transient('dakhl_shop_cats_pills_html');
                if (false === $cached_cats_html) {
                    $top_categories = get_terms([
                        'taxonomy'   => 'product_cat',
                        'hide_empty' => true,
                        'parent'     => 0,
                        'orderby'    => 'count',
                        'order'      => 'DESC'
                    ]);
                    if (!empty($top_categories) && !is_wp_error($top_categories)) {
                        ob_start();
                        ?>
                        <div class="dakhl-creative-cats-wrapper">
                            <div class="dakhl-creative-cats-scroll">
                                <?php foreach ($top_categories as $cat) : 
                                    $subcats = get_terms([
                                        'taxonomy'   => 'product_cat', 
                                        'parent'     => $cat->term_id, 
                                        'hide_empty' => true
                                    ]);
                                    $has_subs = !is_wp_error($subcats) && !empty($subcats);
                                    $thumbnail_id = get_term_meta($cat->term_id, 'thumbnail_id', true); 
                                    $image_url = $thumbnail_id ? wp_get_attachment_image_url($thumbnail_id, 'thumbnail') : wc_placeholder_img_src();
                                ?>
                                    <div class="dakhl-interactive-cat-group <?php echo $has_subs ? 'has-subs' : ''; ?>" draggable="false">
                                        <?php if ($has_subs) : ?>
                                            <button class="dakhl-cat-main-trigger" type="button" draggable="false">
                                        <?php else : ?>
                                            <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="dakhl-cat-main-trigger" draggable="false">
                                        <?php endif; ?>
                                        
                                            <div class="cat-pill-img">
                                                <img src="<?php echo esc_url($image_url); ?>" alt="<?php echo esc_attr($cat->name); ?>" draggable="false">
                                            </div>
                                            <span class="cat-pill-name"><?php echo esc_html($cat->name); ?></span>
                                            
                                            <?php if ($has_subs) : ?>
                                                <svg class="cat-expand-icon" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg>
                                            <?php endif; ?>
                                            
                                        <?php echo $has_subs ? '</button>' : '</a>'; ?>
                                        
                                        <?php if ($has_subs) : ?>
                                        <div class="dakhl-cat-subs-container">
                                            <div class="dakhl-cat-subs-inner">
                                                <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="dakhl-subcat-pill dakhl-subcat-all" draggable="false"><?php esc_html_e('همه', 'dakhl'); ?> <?php echo esc_html($cat->name); ?></a>
                                                <?php foreach ($subcats as $sub) : ?>
                                                    <a href="<?php echo esc_url(get_term_link($sub)); ?>" class="dakhl-subcat-pill" draggable="false"><?php echo esc_html($sub->name); ?></a>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                        <?php
                        $cached_cats_html = ob_get_clean();
                        set_transient('dakhl_shop_cats_pills_html', $cached_cats_html, 12 * HOUR_IN_SECONDS);
                    } else {
                        $cached_cats_html = '';
                        set_transient('dakhl_shop_cats_pills_html', '', HOUR_IN_SECONDS);
                    }
                }
                if (!empty($cached_cats_html)) :
                    echo $cached_cats_html;
                ?>
                    <script>
                    (function() {
                        function initCatPills() {
                            const scrollContainer = document.querySelector('.dakhl-creative-cats-scroll');
                            if (scrollContainer && !scrollContainer.dataset.scrollInitialized) {
                                scrollContainer.dataset.scrollInitialized = 'true';

                                let isDown = false;
                                let startX = 0;
                                let scrollLeftVal = 0;
                                let hasDragged = false;

                                // 1. Prevent default HTML5 ghost dragging on everything inside
                                scrollContainer.addEventListener('dragstart', function(e) {
                                    e.preventDefault();
                                    return false;
                                });

                                // 2. Mouse Wheel horizontal scrolling across container and links
                                scrollContainer.addEventListener('wheel', function(e) {
                                    if (e.deltaY !== 0) {
                                        e.preventDefault();
                                        this.scrollLeft += e.deltaY;
                                    }
                                }, { passive: false });

                                // 3. Mouse Drag-to-Scroll (Click & Drag horizontally)
                                scrollContainer.addEventListener('mousedown', function(e) {
                                    if (e.button !== 0) return; // Only left click
                                    isDown = true;
                                    hasDragged = false;
                                    scrollContainer.classList.add('is-dragging');
                                    startX = e.pageX - scrollContainer.offsetLeft;
                                    scrollLeftVal = scrollContainer.scrollLeft;
                                });

                                window.addEventListener('mouseup', function() {
                                    if (isDown) {
                                        isDown = false;
                                        scrollContainer.classList.remove('is-dragging');
                                        setTimeout(function() {
                                            hasDragged = false;
                                        }, 80);
                                    }
                                });

                                window.addEventListener('mousemove', function(e) {
                                    if (!isDown) return;
                                    e.preventDefault();
                                    const x = e.pageX - scrollContainer.offsetLeft;
                                    const walk = (x - startX);
                                    if (Math.abs(walk) > 4) {
                                        hasDragged = true;
                                    }
                                    scrollContainer.scrollLeft = scrollLeftVal - walk;
                                });

                                // Prevent accidental click if user was dragging
                                scrollContainer.addEventListener('click', function(e) {
                                    if (hasDragged) {
                                        e.preventDefault();
                                        e.stopPropagation();
                                        e.stopImmediatePropagation();
                                        hasDragged = false;
                                    }
                                }, true);
                            }

                            // 3. Smart Color Extraction from Thumbnails
                            const groups = document.querySelectorAll('.dakhl-interactive-cat-group');
                            groups.forEach(group => {
                                if (group.dataset.initialized) return;
                                group.dataset.initialized = 'true';
                                
                                const imgEl = group.querySelector('.cat-pill-img img');
                                if (!imgEl) return;
                                
                                const applyColor = () => {
                                    try {
                                        const canvas = document.createElement('canvas');
                                        const ctx = canvas.getContext('2d', {willReadFrequently: true});
                                        canvas.width = 40;
                                        canvas.height = 40;
                                        ctx.drawImage(imgEl, 0, 0, 40, 40);
                                        
                                        const data = ctx.getImageData(0, 0, 40, 40).data;
                                        let r = 0, g = 0, b = 0, count = 0;
                                        
                                        for (let i = 0; i < data.length; i += 16) {
                                            if (data[i+3] > 127 && (data[i] < 240 || data[i+1] < 240 || data[i+2] < 240)) {
                                                r += data[i];
                                                g += data[i+1];
                                                b += data[i+2];
                                                count++;
                                            }
                                        }
                                        if (count > 0) {
                                            r = Math.floor(r / count);
                                            g = Math.floor(g / count);
                                            b = Math.floor(b / count);
                                            
                                            const max = Math.max(r, g, b);
                                            if (max > 0) {
                                                const factor = 255 / max;
                                                r = Math.min(255, Math.floor(r * factor));
                                                g = Math.min(255, Math.floor(g * factor));
                                                b = Math.min(255, Math.floor(b * factor));
                                            }

                                            group.style.setProperty('--pill-color', `${r}, ${g}, ${b}`);
                                            group.classList.add('color-loaded');
                                        }
                                    } catch (e) {
                                        console.log('Color extraction error:', e);
                                    }
                                };
                                
                                if (imgEl.complete) {
                                    applyColor();
                                } else {
                                    imgEl.addEventListener('load', applyColor);
                                }
                            });

                            // 4. Accordion Logic
                            const triggers = document.querySelectorAll('.dakhl-cat-main-trigger');
                            triggers.forEach(trigger => {
                                if (trigger.dataset.initialized) return;
                                trigger.dataset.initialized = 'true';
                                trigger.addEventListener('click', function(e) {
                                    const group = this.closest('.dakhl-interactive-cat-group');
                                    if (group && group.classList.contains('has-subs')) {
                                        e.preventDefault();
                                        const container = group.querySelector('.dakhl-cat-subs-container');
                                        const inner = group.querySelector('.dakhl-cat-subs-inner');
                                        
                                        // Close others
                                        document.querySelectorAll('.dakhl-interactive-cat-group.expanded').forEach(g => {
                                            if (g !== group) {
                                                g.classList.remove('expanded');
                                                const gContainer = g.querySelector('.dakhl-cat-subs-container');
                                                if (gContainer) gContainer.style.width = '0px';
                                            }
                                        });
                                        
                                        // Toggle current
                                        if (group.classList.contains('expanded')) {
                                            group.classList.remove('expanded');
                                            if (container) container.style.width = '0px';
                                        } else {
                                            group.classList.add('expanded');
                                            if (container && inner) container.style.width = inner.scrollWidth + 'px';
                                        }
                                    }
                                });
                            });
                        }
                        
                        if (document.readyState === 'loading') {
                            document.addEventListener('DOMContentLoaded', initCatPills);
                        } else {
                            setTimeout(initCatPills, 100);
                        }
                    })();
                    </script>
                <?php endif; ?>
            <?php endif; ?>

            <div class="dakhl-shop-layout">
                <!-- Mobile Sidebar Overlay -->
                <div class="dakhl-sidebar-overlay"></div>

                <!-- Sidebar / Mobile Bottom Sheet -->
                <aside class="dakhl-shop-sidebar">
                    <div class="dakhl-sidebar-header-mobile">
                        <span class="dakhl-sidebar-close">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                        </span>
                        <h3><?php esc_html_e('فیلترها', 'dakhl'); ?></h3>
                        <span class="dakhl-sidebar-spacer"></span>
                    </div>
                    <div class="dakhl-sidebar-inner">
                        <div class="dakhl-sidebar-header">
                            <h3><?php esc_html_e('فیلترها', 'dakhl'); ?></h3>
                        </div>
                        <nav class="widget" aria-label="<?php esc_attr_e('دسته‌بندی محصولات', 'dakhl'); ?>">
                            <h3><?php esc_html_e('دسته‌بندی محصولات', 'dakhl'); ?></h3>
                            <ul class="product-categories">
                                <li><a href="<?php echo esc_url(wc_get_page_permalink('shop')); ?>"><?php esc_html_e('همه محصولات', 'dakhl'); ?></a></li>
                                <?php wp_list_categories([
                                    'taxonomy'         => 'product_cat',
                                    'title_li'         => '',
                                    'hide_empty'       => true,
                                    'show_option_none' => '',
                                ]); ?>
                            </ul>
                        </nav>
                        <?php dynamic_sidebar('shop-sidebar'); ?>
                    </div>
                    <div class="dakhl-sidebar-footer-mobile">
                        <button class="dakhl-apply-filters-btn"><?php esc_html_e('مشاهده کالاها', 'dakhl'); ?></button>
                    </div>
                </aside>

                <?php
                $pagination_type = \Dakhl\Core\Helper::get_option('shop_pagination_type', 'pagination');
                ?>
                <!-- Main Content -->
                <div class="dakhl-shop-main dakhl-pagination-<?php echo esc_attr($pagination_type); ?>">

                    <!-- Shop Topbar (Header Info + Filter & Sort Bar) -->
                    <div class="dakhl-shop-topbar">
                        <!-- Category Title & Product Count -->
                        <div class="dakhl-shop-header-info">
                            <?php
                            $total = wc_get_loop_prop('total');
                            $fa_total = \Dakhl\Core\Helper::to_persian_num($total ? $total : 0);
                            $page_title = woocommerce_page_title(false);
                            ?>
                            <h1 class="woocommerce-products-header__title page-title">
                                <span class="dakhl-count-text"><?php echo esc_html($fa_total); ?> کالا در</span>
                                <span class="dakhl-title-text"><?php echo esc_html($page_title); ?></span>
                            </h1>
                        </div>

                        <!-- Filter & Sort Bar -->
                        <div class="dakhl-shop-topbar-scroll-items">
                            <button class="dakhl-mobile-filter-toggle" type="button">
                                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon></svg>
                                <span><?php esc_html_e('فیلترها', 'dakhl'); ?></span>
                            </button>

                            <div class="dakhl-mobile-filter-bar"></div>

                            <div class="dakhl-shop-sorting">
                                <div class="dakhl-sort-options-scroll">
                                    <?php 
                                    // Custom sorting links
                                    $sort_options = [
                                        'popularity' => __('پربازدیدترین', 'dakhl'),
                                        'price'      => __('ارزان‌ترین', 'dakhl'),
                                        'price-desc' => __('گران‌ترین', 'dakhl'),
                                        'date'       => __('جدیدترین', 'dakhl'),
                                    ];
                                    $requested_sort = isset($_GET['orderby']) && is_string($_GET['orderby']) ? wc_clean(wp_unslash($_GET['orderby'])) : '';
                                    $current_sort = array_key_exists($requested_sort, $sort_options)
                                        ? $requested_sort
                                        : (is_search() ? 'relevance' : get_option('woocommerce_default_catalog_orderby'));
                                    $sort_base = remove_query_arg(['paged', 'product-page', 'dakhl_ajax_products'], get_pagenum_link(1, false));
                                    foreach ($sort_options as $key => $label) {
                                        $active_class = ($current_sort === $key) ? 'active' : '';
                                        $sort_url = add_query_arg('orderby', $key, $sort_base);
                                        echo '<a href="' . esc_url($sort_url) . '" class="dakhl-sort-option ' . esc_attr($active_class) . '">' . esc_html($label) . '</a>';
                                    }
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Active Filters Area -->
                    <div class="dakhl-active-filters-area">
                        <?php 
                        ob_start();
                        the_widget('WC_Widget_Layered_Nav_Filters', ['title' => '']);
                        $filters_html = ob_get_clean();
                        
                        $is_instock_active = isset($_GET['instock_filter']) && $_GET['instock_filter'] == '1';
                        
                        if ($is_instock_active) {
                            $instock_url = remove_query_arg(['paged', 'dakhl_ajax_products', 'instock_filter']);
                            $instock_li = '<li class="dakhl-instock-active-filter"><a href="' . esc_url($instock_url) . '">فقط کالاهای موجود</a></li>';
                            
                            if (strpos($filters_html, '<ul') !== false) {
                                $filters_html = preg_replace('/<\/ul>/', $instock_li . '</ul>', $filters_html);
                            } else {
                                $filters_html = '<div class="widget_layered_nav_filters"><ul>' . $instock_li . '</ul></div>';
                            }
                        }
                        
                        echo $filters_html;
                        ?>
                    </div>

                    <?php
                    if ( have_posts() ) {

                        /**
                         * Hook: woocommerce_before_shop_loop.
                         */
                        do_action( 'woocommerce_before_shop_loop' );

                        global $wp_query;
                        $loop_current = wc_get_loop_prop( 'current_page' );
                        $loop_total_pages = wc_get_loop_prop( 'total_pages' );
                        $current_page = $loop_current ? (int) $loop_current : max( 1, (int) get_query_var( 'paged' ) );
                        $max_pages = $loop_total_pages ? (int) $loop_total_pages : ( isset( $wp_query->max_num_pages ) ? max( 1, (int) $wp_query->max_num_pages ) : 1 );

                        $page_url = remove_query_arg(['product-page', 'dakhl_ajax_products'], get_pagenum_link(999999999, false));
                        echo '<div class="dakhl-shop-products-wrapper" data-current-page="' . esc_attr( $current_page ) . '" data-max-pages="' . esc_attr( $max_pages ) . '" data-page-url="' . esc_url( $page_url ) . '">';
                        // Category links are already available in the shop navigation.
                        $subcategory_priority = has_filter('woocommerce_product_loop_start', 'woocommerce_maybe_show_product_subcategories');
                        if (false !== $subcategory_priority) {
                            remove_filter('woocommerce_product_loop_start', 'woocommerce_maybe_show_product_subcategories', $subcategory_priority);
                        }
                        woocommerce_product_loop_start();
                        if (false !== $subcategory_priority) {
                            add_filter('woocommerce_product_loop_start', 'woocommerce_maybe_show_product_subcategories', $subcategory_priority);
                        }

                        if ( wc_get_loop_prop( 'total' ) ) {
                            while ( have_posts() ) {
                                the_post();

                                /**
                                 * Hook: woocommerce_shop_loop.
                                 */
                                 do_action( 'woocommerce_shop_loop' );

                                wc_get_template_part( 'content', 'product' );
                            }
                        }

                        woocommerce_product_loop_end();
                        ?>
                        
                        <!-- Infinite Scroll / Load More Status & Controls -->
                        <div class="dakhl-infinite-scroll-status" data-current-page="<?php echo esc_attr( $current_page ); ?>" data-max-pages="<?php echo esc_attr( $max_pages ); ?>" data-pagination-type="<?php echo esc_attr( $pagination_type ); ?>">
                            <?php if ( $pagination_type === 'load_more' ) : ?>
                                <div class="dakhl-load-more-wrapper" style="<?php echo ( $max_pages <= 1 || $current_page >= $max_pages ) ? 'display: none;' : 'display: flex;'; ?>">
                                    <button type="button" class="dakhl-load-more-btn">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="7 13 12 18 17 13"></polyline><polyline points="7 6 12 11 17 6"></polyline></svg>
                                        <span><?php esc_html_e( 'مشاهده محصولات بیشتر', 'dakhl' ); ?></span>
                                    </button>
                                </div>
                            <?php elseif ( $pagination_type === 'infinite' ) : ?>
                                <div class="dakhl-infinite-scroll-sentinel"></div>
                            <?php endif; ?>

                            <div class="dakhl-infinite-scroll-end" style="<?php echo ( $max_pages <= 1 || $current_page >= $max_pages ) ? 'display: flex;' : 'display: none;'; ?>">
                                <span class="end-dot"></span>
                                <span><?php esc_html_e( 'تمامی کالاها بارگذاری شدند', 'dakhl' ); ?></span>
                                <span class="end-dot"></span>
                            </div>
                        </div>

                        <noscript><style>.dakhl-shop-main .woocommerce-pagination { display: block !important; }</style></noscript>
                        <?php
                        echo '</div>'; // end dakhl-shop-products-wrapper

                        /**
                         * Hook: woocommerce_after_shop_loop. (Pagination)
                         */
                        do_action( 'woocommerce_after_shop_loop' );
                    } else {
                        /**
                         * Hook: woocommerce_no_products_found.
                         */
                        do_action( 'woocommerce_no_products_found' );
                    }
                    ?>
                    <!-- SEO Text -->
                    <?php
                    $category_description = '';
                    if (is_product_category()) {
                        global $wp_query;
                        $cat = $wp_query->get_queried_object();
                        if ($cat && !empty($cat->description)) {
                            $category_description = wc_format_content($cat->description);
                        }
                    } elseif (is_shop()) {
                        $shop_page_id = wc_get_page_id('shop');
                        $shop_page = $shop_page_id > 0 ? get_post($shop_page_id) : null;
                        if ($shop_page) {
                            $category_description = wc_format_content($shop_page->post_content);
                        }
                    }

                    if (!empty($category_description)) :
                    ?>
                    <div class="dakhl-seo-text-container">
                        <div class="dakhl-seo-text-content">
                            <?php echo wp_kses_post($category_description); ?>
                        </div>
                        <div class="dakhl-seo-gradient"></div>
                        <button class="dakhl-seo-show-more"><?php esc_html_e('مشاهده بیشتر', 'dakhl'); ?> <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"></polyline></svg></button>
                    </div>
                    <?php endif; ?>

                </div>
            </div>

            <?php
            /**
             * Hook: woocommerce_after_main_content.
             */
            do_action( 'woocommerce_after_main_content' );
            ?>
        </div>
        <?php
    }
    ?>
</main>

<?php
get_footer( 'shop' );
