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

// Image
$image_id = $product->get_image_id();
if ( $image_id ) {
    $img_url = wp_get_attachment_image_url( $image_id, 'woocommerce_thumbnail' );
    if ( ! $img_url ) {
        $img_url = wp_get_attachment_image_url( $image_id, 'medium' );
    }
} else {
    $img_url = wc_placeholder_img_src();
}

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

// Prices & Discount
$reg_price  = $product->get_regular_price();
$sale_price = $product->get_price();
if ( $product->is_type( 'variable' ) ) {
    $reg_price  = $product->get_variation_regular_price( 'min', true );
    $sale_price = $product->get_variation_sale_price( 'min', true );
}

$is_in_stock = $product->is_in_stock();

$discount_percent = 0;
if ( $is_in_stock && $product->is_on_sale() && floatval( $reg_price ) > 0 && floatval( $sale_price ) < floatval( $reg_price ) ) {
    $discount_percent = round( ( ( floatval( $reg_price ) - floatval( $sale_price ) ) / floatval( $reg_price ) ) * 100 );
}

$to_persian = function( $num ) {
    if ( class_exists( '\\Dakhl\\Core\\Helper' ) ) {
        return \Dakhl\Core\Helper::to_persian_num( $num );
    }
    $persian = [ '۰', '۱', '۲', '۳', '۴', '۵', '۶', '۷', '۸', '۹' ];
    $english = [ '0', '1', '2', '3', '4', '5', '6', '7', '8', '9' ];
    return str_replace( $english, $persian, (string) $num );
};
?>
<li <?php wc_product_class( 'dakhl-loop-product-card' . ( ! $is_in_stock ? ' is-out-of-stock' : '' ), $product ); ?>>
    <a href="<?php echo esc_url( $link ); ?>" class="dakhl-loop-product-link">
        
        <!-- 1. Top Section: Image (Edge-to-Edge) -->
        <div class="dakhl-card-image">
            <img src="<?php echo esc_url( $img_url ); ?>" alt="<?php echo esc_attr( $title ); ?>" loading="lazy">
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
                <?php elseif ( ! $is_in_stock ) : ?>
                    <div class="dakhl-out-of-stock-price-lbl">ناموجود</div>
                <?php elseif ( $discount_percent > 0 ) : ?>
                    <div class="dakhl-card-price-top">
                        <span class="dakhl-card-discount"><?php echo $to_persian( $discount_percent ); ?>٪</span>
                        <del class="dakhl-card-reg-price"><?php echo $to_persian( number_format( floatval( $reg_price ) ) ); ?></del>
                    </div>
                    <div class="dakhl-card-price-bottom">
                        <span class="dakhl-card-final-num"><?php echo $to_persian( number_format( floatval( $sale_price ) ) ); ?></span>
                        <span class="dakhl-card-toman-unit"><?php echo dakhl_toman_svg(); ?></span>
                    </div>
                <?php else : ?>
                    <div class="dakhl-card-price-top">
                        <span class="dakhl-card-price-empty"></span>
                    </div>
                    <div class="dakhl-card-price-bottom">
                        <span class="dakhl-card-final-num"><?php echo $to_persian( number_format( floatval( $sale_price ) ) ); ?></span>
                        <span class="dakhl-card-toman-unit"><?php echo dakhl_toman_svg(); ?></span>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    </a>
</li>
