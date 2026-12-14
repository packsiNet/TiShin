<?php
/**
 * The Template for displaying all single products
 *
 * @package Dakhl
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Exit if accessed directly
}

get_header( 'shop' );
?>

<main class="dakhl-main-content">
    <?php
    $elementor_single_product_id = \Dakhl\Core\Helper::get_option('elementor_single_product_id', '');
    
    if (!empty($elementor_single_product_id) && class_exists('\Elementor\Plugin')) {
        // Output the Elementor Template designed for Single Product
        echo '<div class="dakhl-elementor-single-product-wrapper">';
        echo \Elementor\Plugin::instance()->frontend->get_builder_content_for_display($elementor_single_product_id, true);
        echo '</div>';
    } else {
        // Fallback Classic WooCommerce Single Product Layout
        ?>
        <div class="dakhl-container">
            <?php
                /**
                 * woocommerce_before_main_content hook.
                 */
                do_action( 'woocommerce_before_main_content' );

                while ( have_posts() ) :
                    the_post();
                    wc_get_template_part( 'content', 'single-product' );
                endwhile; // end of the loop.

                /**
                 * woocommerce_after_main_content hook.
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
