<?php
/**
 * My Account page wrapper
 */

defined( 'ABSPATH' ) || exit;
?>
<div class="dakhl-myaccount-wrapper">
    <!-- Sidebar Navigation -->
    <div class="dakhl-myaccount-sidebar">
        <?php do_action( 'woocommerce_account_navigation' ); ?>
    </div>
    
    <!-- Main Content Area -->
    <div class="dakhl-myaccount-content-area">
        <?php
            /**
             * My Account content.
             *
             * @since 2.6.0
             */
            do_action( 'woocommerce_account_content' );
        ?>
    </div>
</div>
