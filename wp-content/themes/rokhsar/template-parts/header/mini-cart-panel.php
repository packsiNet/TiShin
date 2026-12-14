<?php
/**
 * Dakhl Theme Header Mini-Cart Expanded Panel
 * 
 * Dynamic WooCommerce Cart details for Header Dynamic Island Pull-Down
 * Design: iOS Bento style, Glassmorphism, Persian RTL typography
 * 
 * @package Dakhl
 */

use Dakhl\Core\Helper;

if (!defined('ABSPATH')) {
    exit;
}

$cart = (function_exists('WC') && WC()->cart) ? WC()->cart : null;
$cart_items = $cart ? $cart->get_cart() : [];
$cart_count = $cart ? $cart->get_cart_contents_count() : 0;
$cart_count_fa = class_exists('\Dakhl\Core\Helper') ? Helper::to_persian_num($cart_count) : $cart_count;
$cart_subtotal = $cart ? $cart->get_cart_subtotal() : '۰ تومان';
$cart_total = $cart ? $cart->get_total() : '۰ تومان';
$cart_url = function_exists('wc_get_cart_url') ? wc_get_cart_url() : '#';
$checkout_url = function_exists('wc_get_checkout_url') ? wc_get_checkout_url() : '#';
$shop_url = function_exists('wc_get_page_permalink') ? wc_get_page_permalink('shop') : home_url('/shop/');
?>

<div class="dakhl-mini-cart-container <?php echo ($cart_count === 0) ? 'is-empty-cart' : 'has-items'; ?>">

    <!-- Mini-Cart Top Bar -->
    <div class="dakhl-mini-cart-top-bar">
        <div class="dakhl-mini-cart-header-title-box">
            <span class="dakhl-mini-cart-icon-wrap">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
            </span>
            <h3 class="dakhl-mini-cart-heading">سبد خرید شما</h3>
            <?php if ($cart_count > 0) : ?>
                <span class="dakhl-mini-cart-badge-chip">
                    <?php echo esc_html($cart_count_fa); ?> کالا
                </span>
            <?php endif; ?>
        </div>

        <div class="dakhl-mini-cart-header-actions">
            <?php if ($cart_count > 0) : ?>
                <button type="button" class="dakhl-mini-cart-clear-all-btn" title="حذف یکجای سبد خرید">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                    <span>حذف یکجا</span>
                </button>
                <span class="dakhl-mini-cart-shipping-notice">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
                    ضمانت اصالت و سلامت سفارش
                </span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Free Shipping Progress Bar (Mini Cart) -->
    <?php if ($cart_count > 0 && class_exists('\Dakhl\Core\WooCommerceCustomizations')) : ?>
        <?php \Dakhl\Core\WooCommerceCustomizations::render_free_shipping_progress_bar('mini-cart'); ?>
    <?php endif; ?>

    <!-- Mini-Cart Main Content -->
    <?php if ($cart_count > 0 && !empty($cart_items)) : ?>
        <div class="dakhl-mini-cart-content-grid">
            
            <!-- Items Scrollable List Column (Right Column) -->
            <div class="dakhl-mini-cart-items-col">
                <div class="dakhl-mini-cart-items-scroll">
                    <?php
                    foreach ($cart_items as $cart_item_key => $cart_item) :
                        $product = apply_filters('woocommerce_cart_item_product', $cart_item['data'], $cart_item, $cart_item_key);
                        if (!$product || !$product->exists() || $cart_item['quantity'] <= 0 || !apply_filters('woocommerce_cart_item_visible', true, $cart_item, $cart_item_key)) {
                            continue;
                        }

                        $product_permalink = apply_filters('woocommerce_cart_item_permalink', $product->is_visible() ? $product->get_permalink($cart_item) : '', $cart_item, $cart_item_key);
                        $product_name = apply_filters('woocommerce_cart_item_name', $product->get_name(), $cart_item, $cart_item_key);
                        $thumbnail = apply_filters('woocommerce_cart_item_thumbnail', $product->get_image([72, 72]), $cart_item, $cart_item_key);
                        $variation_badges = class_exists('\Dakhl\Core\Helper') ? Helper::get_cart_item_badges($cart_item) : [];
                        $cart_item_data = empty($variation_badges) && function_exists('wc_get_formatted_cart_item_data') ? wc_get_formatted_cart_item_data($cart_item) : '';
                        $line_total_html = apply_filters('woocommerce_cart_item_subtotal', (function_exists('wc_price') ? wc_price($cart_item['line_total']) : ''), $cart_item, $cart_item_key);
                        $item_qty_fa = class_exists('\Dakhl\Core\Helper') ? Helper::to_persian_num($cart_item['quantity']) : $cart_item['quantity'];
                    ?>
                        <div class="dakhl-mini-cart-card" data-cart-item-key="<?php echo esc_attr($cart_item_key); ?>">
                            <!-- Thumbnail -->
                            <div class="dakhl-mini-cart-card-thumb">
                                <?php if (!empty($product_permalink)) : ?>
                                    <a href="<?php echo esc_url($product_permalink); ?>">
                                        <?php echo $thumbnail; ?>
                                    </a>
                                <?php else : ?>
                                    <?php echo $thumbnail; ?>
                                <?php endif; ?>
                            </div>

                            <!-- Meta / Info -->
                            <div class="dakhl-mini-cart-card-info">
                                <h4 class="dakhl-mini-cart-card-title">
                                    <?php if (!empty($product_permalink)) : ?>
                                        <a href="<?php echo esc_url($product_permalink); ?>" title="<?php echo esc_attr($product_name); ?>">
                                            <?php echo esc_html($product_name); ?>
                                        </a>
                                    <?php else : ?>
                                        <?php echo esc_html($product_name); ?>
                                    <?php endif; ?>
                                </h4>

                                <?php if (!empty($cart_item_data)) : ?>
                                    <div class="dakhl-mini-cart-card-meta">
                                        <?php echo $cart_item_data; ?>
                                    </div>
                                <?php endif; ?>

                                <div class="dakhl-mini-cart-card-footer">
                                    <div class="dakhl-mini-cart-card-badges">
                                        <?php if (!empty($variation_badges)) : ?>
                                            <?php foreach ($variation_badges as $vbadge) : ?>
                                                <div class="dakhl-mini-cart-card-badge dakhl-mini-cart-variation-badge">
                                                    <span class="badge-lbl"><?php echo esc_html($vbadge['key']); ?>:</span>
                                                    <strong class="badge-val"><?php echo esc_html($vbadge['value']); ?></strong>
                                                </div>
                                            <?php endforeach; ?>
                                        <?php endif; ?>

                                        <div class="dakhl-mini-cart-card-qty-badge">
                                            <span class="qty-lbl">تعداد:</span>
                                            <strong class="qty-val"><?php echo esc_html($item_qty_fa); ?></strong>
                                        </div>

                                        <?php if (!empty($cart_item['dakhl_tiered_applied'])) : 
                                            $badge_lbl = !empty($cart_item['dakhl_tiered_label']) ? $cart_item['dakhl_tiered_label'] : 'تخفیف تیراژ';
                                        ?>
                                            <div class="dakhl-mini-cart-card-badge dakhl-mini-cart-tier-badge" style="background: color-mix(in srgb, var(--dakhl-primary, #ec4899) 10%, #ffffff) !important; border: 1px solid color-mix(in srgb, var(--dakhl-primary, #ec4899) 25%, transparent) !important; color: var(--dakhl-primary, #ec4899) !important; padding: 2px 7px !important; border-radius: 6px !important;">
                                                <strong class="badge-val" style="color: var(--dakhl-primary, #ec4899) !important; font-size: 10px !important; font-weight: 800 !important;"><?php echo esc_html($badge_lbl); ?></strong>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="dakhl-mini-cart-card-price">
                                        <?php echo $line_total_html; ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Remove Button -->
                            <button type="button" class="dakhl-mini-cart-remove-item-btn" data-cart-item-key="<?php echo esc_attr($cart_item_key); ?>" title="حذف این کالا" aria-label="حذف">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" style="pointer-events: none;">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                    <line x1="10" y1="11" x2="10" y2="17"></line>
                                    <line x1="14" y1="11" x2="14" y2="17"></line>
                                </svg>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Bento Order Summary Column (Left Column) -->
            <div class="dakhl-mini-cart-summary-col">
                <div class="dakhl-mini-cart-summary-card">
                    <div class="dakhl-mini-cart-summary-header">
                        <span class="summary-icon">
                            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                        </span>
                        <span class="summary-title">خلاصه پیش‌فاکتور</span>
                    </div>

                    <div class="dakhl-mini-cart-summary-rows">
                        <div class="summary-row">
                            <span class="row-label">تعداد اقلام:</span>
                            <span class="row-val"><?php echo esc_html($cart_count_fa); ?> کالا</span>
                        </div>
                        <div class="summary-row">
                            <span class="row-label">مجموع کالاها:</span>
                            <span class="row-val"><?php echo $cart_subtotal; ?></span>
                        </div>
                        <?php if ($cart && $cart->get_discount_total() > 0) : ?>
                            <div class="summary-row is-discount">
                                <span class="row-label">سود شما از خرید:</span>
                                <span class="row-val discount-val"><?php echo wc_price($cart->get_discount_total()); ?>-</span>
                            </div>
                        <?php endif; ?>
                        
                        <div class="summary-divider"></div>
                        
                        <div class="summary-row is-total">
                            <span class="row-label">مبلغ قابل پرداخت:</span>
                            <span class="row-val total-val"><?php echo $cart_total; ?></span>
                        </div>
                    </div>

                    <div class="dakhl-mini-cart-summary-buttons">
                        <a href="<?php echo esc_url($cart_url); ?>" class="dakhl-mini-cart-cta-cart-primary">
                            <span>مشاهده سبد خرید</span>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="15 18 9 12 15 6"></polyline></svg>
                        </a>
                    </div>
                </div>
            </div>

        </div>
    <?php else : ?>
        <!-- Empty Cart State -->
        <div class="dakhl-mini-cart-empty-state">
            <div class="empty-icon-bubble">
                <svg width="42" height="42" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"></path>
                    <line x1="3" y1="6" x2="21" y2="6"></line>
                    <path d="M16 10a4 4 0 0 1-8 0"></path>
                </svg>
                <div class="empty-bubble-dot dot-1"></div>
                <div class="empty-bubble-dot dot-2"></div>
            </div>

            <h3 class="empty-title">سبد خرید شما در حال حاضر خالی است!</h3>
            <p class="empty-desc">هیچ محصولی در سبد خرید شما وجود ندارد. برای مشاهده جذاب‌ترین کالاها به فروشگاه سر بزنید.</p>

            <div class="empty-actions">
                <a href="<?php echo esc_url($shop_url); ?>" class="empty-btn-shop">
                    <span>شروع خرید از فروشگاه</span>
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><polyline points="15 18 9 12 15 6"></polyline></svg>
                </a>
            </div>

            <?php
            $popular_cats = get_terms([
                'taxonomy'   => 'product_cat',
                'hide_empty' => true,
                'number'     => 5,
                'orderby'    => 'count',
                'order'      => 'DESC',
            ]);
            if (!empty($popular_cats) && !is_wp_error($popular_cats)) :
            ?>
                <div class="empty-cats-box">
                    <span class="empty-cats-title">دسته‌بندی‌های پرطرفدار:</span>
                    <div class="empty-cats-chips">
                        <?php foreach ($popular_cats as $cat) : ?>
                            <a href="<?php echo esc_url(get_term_link($cat)); ?>" class="empty-chip">
                                <?php echo esc_html($cat->name); ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

        </div>
    <?php endif; ?>

</div>
