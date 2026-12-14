<?php
/**
 * My Favorites
 */

defined( 'ABSPATH' ) || exit;

$user_id = get_current_user_id();
$favorites = get_user_meta( $user_id, '_dakhl_user_favorites', true );

if ( ! is_array( $favorites ) ) {
    $favorites = array();
}

$favorites = array_filter( array_map( 'absint', $favorites ) );
?>
<style>
.dakhl-favorites-wrapper {
    width: 100%;
    background: #fff;
    padding: 32px 40px;
    border-radius: 20px;
    box-shadow: 0 4px 24px rgba(0,0,0,0.02);
    box-sizing: border-box;
}
@media (max-width: 992px) {
    .dakhl-favorites-wrapper {
        padding: 20px;
    }
}
.dakhl-favorites-header {
    margin-bottom: 32px;
}
.dakhl-favorites-title {
    font-size: 20px;
    font-weight: 800;
    color: #1a1a1a;
    margin: 0 0 8px;
}
.dakhl-favorites-subtitle {
    font-size: 13px;
    color: #666;
    margin: 0;
}
.dakhl-empty-favorites {
    text-align: center;
    padding: 60px 20px;
    background: #f8fafc;
    border-radius: 16px;
    color: #64748b;
    font-size: 15px;
    font-weight: 500;
}
/* Ensure the products grid displays correctly inside the white wrapper */
.dakhl-favorites-wrapper .products {
    margin: 0;
}
</style>

<div class="dakhl-favorites-wrapper">
    <div class="dakhl-favorites-header">
        <h3 class="dakhl-favorites-title">علاقه‌مندی‌های من</h3>
        <p class="dakhl-favorites-subtitle">لیست محصولات مورد علاقه شما.</p>
    </div>

    <?php
    if ( empty( $favorites ) ) {
        echo '<div class="dakhl-empty-favorites">شما هنوز هیچ محصولی را به علاقه‌مندی‌های خود اضافه نکرده‌اید.</div>';
    } else {
        $args = array(
            'post_type'      => 'product',
            'post_status'    => 'publish',
            'post__in'       => $favorites,
            'posts_per_page' => -1,
            'orderby'        => 'post__in',
        );

        $loop = new WP_Query( $args );

        if ( $loop->have_posts() ) {
            woocommerce_product_loop_start();
            
            while ( $loop->have_posts() ) : $loop->the_post();
                wc_get_template_part( 'content', 'product' );
            endwhile;

            woocommerce_product_loop_end();
        } else {
            echo '<div class="dakhl-empty-favorites">هیچ محصولی یافت نشد.</div>';
        }

        wp_reset_postdata();
    }
    ?>
</div>
