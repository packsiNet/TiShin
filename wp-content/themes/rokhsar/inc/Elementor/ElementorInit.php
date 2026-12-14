<?php
namespace Dakhl\Elementor;

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Elementor Integration Init for Dakhl Theme
 */
class ElementorInit {

    public function __construct() {
        add_action('elementor/elements/categories_registered', [$this, 'add_elementor_widget_categories']);
        add_action('elementor/widgets/register', [$this, 'register_widgets']);

        // Register AJAX Action for Category Tabs Product Widget (Lazy Load)
        add_action('wp_ajax_dakhl_get_category_tab_products', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlCategoryTabsProductsWidget.php';
            \Dakhl\Elementor\Widgets\DakhlCategoryTabsProductsWidget::ajax_get_tab_products();
        });
        add_action('wp_ajax_nopriv_dakhl_get_category_tab_products', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlCategoryTabsProductsWidget.php';
            \Dakhl\Elementor\Widgets\DakhlCategoryTabsProductsWidget::ajax_get_tab_products();
        });

        // Register AJAX Action for Product Quick View Modal
        add_action('wp_ajax_dakhl_get_product_quick_view', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlCategoryTabsProductsWidget.php';
            \Dakhl\Elementor\Widgets\DakhlCategoryTabsProductsWidget::ajax_get_quick_view();
        });
        add_action('wp_ajax_nopriv_dakhl_get_product_quick_view', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlCategoryTabsProductsWidget.php';
            \Dakhl\Elementor\Widgets\DakhlCategoryTabsProductsWidget::ajax_get_quick_view();
        });

        // Register AJAX Action for Story Views Counter (Lazy Load)
        add_action('wp_ajax_dakhl_story_record_view', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlStoryWidget.php';
            \Dakhl\Elementor\Widgets\DakhlStoryWidget::ajax_record_view();
        });
        add_action('wp_ajax_nopriv_dakhl_story_record_view', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlStoryWidget.php';
            \Dakhl\Elementor\Widgets\DakhlStoryWidget::ajax_record_view();
        });

        // Register AJAX Actions for Story Likes (Lazy Load)
        add_action('wp_ajax_dakhl_story_toggle_like', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlStoryWidget.php';
            \Dakhl\Elementor\Widgets\DakhlStoryWidget::ajax_toggle_like();
        });
        add_action('wp_ajax_nopriv_dakhl_story_toggle_like', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlStoryWidget.php';
            \Dakhl\Elementor\Widgets\DakhlStoryWidget::ajax_toggle_like();
        });

        // Register AJAX Actions for Story Comments (Lazy Load)
        add_action('wp_ajax_dakhl_story_get_comments', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlStoryWidget.php';
            \Dakhl\Elementor\Widgets\DakhlStoryWidget::ajax_get_comments();
        });
        add_action('wp_ajax_nopriv_dakhl_story_get_comments', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlStoryWidget.php';
            \Dakhl\Elementor\Widgets\DakhlStoryWidget::ajax_get_comments();
        });
        add_action('wp_ajax_dakhl_story_add_comment', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlStoryWidget.php';
            \Dakhl\Elementor\Widgets\DakhlStoryWidget::ajax_add_comment();
        });
        add_action('wp_ajax_nopriv_dakhl_story_add_comment', function() {
            require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlStoryWidget.php';
            \Dakhl\Elementor\Widgets\DakhlStoryWidget::ajax_add_comment();
        });

        // Register AJAX Action for adding bundle products to WooCommerce cart
        add_action('wp_ajax_dakhl_add_bundle_to_cart', [$this, 'ajax_add_bundle_to_cart']);
        add_action('wp_ajax_nopriv_dakhl_add_bundle_to_cart', [$this, 'ajax_add_bundle_to_cart']);
    }

    /**
     * AJAX handler to add all bundle products to WooCommerce cart
     */
    public function ajax_add_bundle_to_cart() {
        if (!function_exists('WC') || !WC()->cart) {
            wp_send_json_error(['message' => __('سبد خرید در دسترس نیست.', 'dakhl')]);
        }

        $product_ids = isset($_POST['product_ids']) ? (array)$_POST['product_ids'] : [];
        if (empty($product_ids)) {
            wp_send_json_error(['message' => __('هیچ محصول معتبری برای افزودن یافت نشد.', 'dakhl')]);
        }

        $added_count = 0;
        foreach ($product_ids as $pid) {
            $prod_id = intval($pid);
            if ($prod_id > 0) {
                $product = function_exists('wc_get_product') ? wc_get_product($prod_id) : null;
                if (!$product) {
                    continue;
                }

                // اگر محصول متغیر بود، اولین متغیر موجود را به سبد خرید اضافه کن
                if ($product->is_type('variable')) {
                    $children = $product->get_children();
                    $variation_id = !empty($children) ? reset($children) : 0;
                    if ($variation_id > 0) {
                        $passed = apply_filters('woocommerce_add_to_cart_validation', true, $prod_id, 1, $variation_id);
                        if ($passed) {
                            $item_key = WC()->cart->add_to_cart($prod_id, 1, $variation_id);
                            if ($item_key) {
                                $added_count++;
                                do_action('woocommerce_ajax_added_to_cart', $prod_id);
                            }
                        }
                        continue;
                    }
                }

                $passed = apply_filters('woocommerce_add_to_cart_validation', true, $prod_id, 1);
                if ($passed) {
                    $item_key = WC()->cart->add_to_cart($prod_id, 1);
                    if ($item_key) {
                        $added_count++;
                        do_action('woocommerce_ajax_added_to_cart', $prod_id);
                    }
                }
            }
        }

        if ($added_count > 0) {
            wc_clear_notices();

            // ساخت فرگمنت‌های به‌روز مینی‌کارت
            $fragments = [];
            if (function_exists('woocommerce_mini_cart')) {
                ob_start();
                woocommerce_mini_cart();
                $mini_cart_html = ob_get_clean();
                $fragments['div.widget_shopping_cart_content'] = '<div class="widget_shopping_cart_content">' . $mini_cart_html . '</div>';
            }

            $fragments = apply_filters('woocommerce_add_to_cart_fragments', $fragments);

            wp_send_json_success([
                'added_count' => $added_count,
                'fragments'   => $fragments,
                'cart_hash'   => WC()->cart->get_cart_hash(),
                'cart_count'  => WC()->cart->get_cart_contents_count(),
                'message'     => sprintf(__('%d محصول با موفقیت به سبد خرید افزوده شد.', 'dakhl'), $added_count),
            ]);
        } else {
            wp_send_json_error(['message' => __('امکان افزودن محصولات به سبد خرید وجود ندارد.', 'dakhl')]);
        }
    }

    /**
     * Register Custom Widget Category in Elementor Panel
     */
    public function add_elementor_widget_categories($elements_manager) {
        $elements_manager->add_category(
            'dakhl-elements',
            [
                'title' => __('المان‌های اختصاصی رخسار', 'dakhl'),
                'icon'  => 'eicon-code',
            ]
        );
    }

    /**
     * Register Custom Widgets
     */
    public function register_widgets($widgets_manager) {
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlMegaMenuWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlImageSliderWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlImageTextLinkWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlImageTextScrollWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlBannerWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlProductCarouselWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlCategoryTabsProductsWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlCategoryProductsWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlSquareShowcaseWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlSmartBannersWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlBrandCapsulesWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlBrandMarqueeWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlMobileSliderWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlMobileDealBoxWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlMobileBannerWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlMobileCategoryTabsWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlMobileCategoryProductsWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlMobileSquareShowcaseWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlVideoSliderWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlStoryWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlFullBannerWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlMultiRowProductsWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlTopBannerWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlTripleCategoryBoxWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlRankedCategoryTabsWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlProductBundleHotspotWidget.php';
        require_once get_template_directory() . '/inc/Elementor/Widgets/DakhlArticlesBentoWidget.php';
        
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlMegaMenuWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlImageSliderWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlImageTextLinkWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlImageTextScrollWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlBannerWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlProductCarouselWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlCategoryTabsProductsWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlCategoryProductsWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlSquareShowcaseWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlSmartBannersWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlBrandCapsulesWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlBrandMarqueeWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlMobileSliderWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlMobileDealBoxWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlMobileBannerWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlMobileCategoryTabsWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlMobileCategoryProductsWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlMobileSquareShowcaseWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlVideoSliderWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlStoryWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlFullBannerWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlMultiRowProductsWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlTopBannerWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlTripleCategoryBoxWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlRankedCategoryTabsWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlProductBundleHotspotWidget());
        $widgets_manager->register(new \Dakhl\Elementor\Widgets\DakhlArticlesBentoWidget());
    }
}
