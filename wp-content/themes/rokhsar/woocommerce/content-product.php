<?php
/**
 * The template for displaying product content within loops
 *
 * This template can be overridden by copying it to yourtheme/woocommerce/content-product.php.
 */

defined( 'ABSPATH' ) || exit;

global $product;

// Ensure visibility.
if ( empty( $product ) || ! $product->is_visible() ) {
    return;
}

$product_id = $product->get_id();
$link       = $product->get_permalink();
$title      = $product->get_title();

// Brand (Cached & Optimized for large stores)
$brand_name = '';
static $dakhl_active_brand_tax = null;
if ( null === $dakhl_active_brand_tax ) {
    $brand_taxonomies = [ 'product_brand', 'pwb-brand', 'yith_product_brand', 'pa_brand' ];
    $dakhl_active_brand_tax = false;
    foreach ( $brand_taxonomies as $btax ) {
        if ( taxonomy_exists( $btax ) ) {
            $dakhl_active_brand_tax = $btax;
            break;
        }
    }
}
if ( $dakhl_active_brand_tax ) {
    $brands = get_the_terms( $product_id, $dakhl_active_brand_tax );
    if ( ! empty( $brands ) && ! is_wp_error( $brands ) ) {
        $first_brand = reset( $brands );
        $brand_name  = $first_brand ? $first_brand->name : '';
    }
}

$is_in_stock = $product->is_in_stock();
$price_html  = $product->get_price_html();
?>
<li <?php wc_product_class( 'dakhl-loop-product-card' . ( ! $is_in_stock ? ' is-out-of-stock' : '' ), $product ); ?>>
    <a href="<?php echo esc_url( $link ); ?>" class="dakhl-loop-product-link">
        
        <!-- 1. Top Section: Image (Edge-to-Edge) -->
        <div class="dakhl-card-image">
            <?php echo $product->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); ?>
            <?php if ( ! $is_in_stock ) : ?>
                <span class="dakhl-out-of-stock-tag">ناموجود</span>
            <?php endif; ?>
        </div>

        <!-- Card Body -->
        <div class="dakhl-card-content">
            <?php if ( ! empty( $brand_name ) ) : ?>
                <div class="dakhl-card-brand"><span><?php echo esc_html( $brand_name ); ?></span></div>
            <?php endif; ?>

            <!-- 2. Middle Section: Title -->
            <h3 class="woocommerce-loop-product__title"><?php echo esc_html( $title ); ?></h3>

            <!-- 3. Bottom Section: Prices (Digikala Style) -->
            <div class="dakhl-card-price-wrap">
                <?php if ( class_exists('\\Dakhl\\Core\\WooCommerceCustomizations') && \Dakhl\Core\WooCommerceCustomizations::is_call_for_price( $product ) ) : 
                    $cfp_data = \Dakhl\Core\WooCommerceCustomizations::get_call_for_price_data( $product );
                    $cfp_price_lbl = !empty($cfp_data['price_text']) ? $cfp_data['price_text'] : 'استعلام قیمت';
                ?>
                    <div class="dakhl-card-price-top">
                        <span class="dakhl-card-price-empty"></span>
                    </div>
                    <div class="dakhl-card-price-bottom">
                        <span class="dakhl-card-call-price-lbl"><?php echo esc_html( $cfp_price_lbl ); ?></span>
                    </div>
                <?php else : ?>
                    <div class="dakhl-card-price-bottom">
                        <span class="dakhl-card-final-num price">
                            <?php if ( '' !== $price_html ) : ?>
                                <?php echo $price_html; // WooCommerce price markup, including the theme currency icon. ?>
                            <?php else : ?>
                                <?php esc_html_e( 'قیمت ثبت نشده', 'dakhl' ); ?>
                            <?php endif; ?>
                        </span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </a>
</li>
