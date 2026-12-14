<?php
defined( 'ABSPATH' ) || exit;

do_action( 'woocommerce_before_account_navigation' );

$endpoint_icons = [
    'dashboard'       => 'category.svg',
    'orders'          => 'bag-2.svg',
    'wallet'          => 'wallet.svg',
    'tickets'         => 'ticket-star.svg',
    'favorites'       => 'heart.svg',
    'downloads'       => 'download.svg',
    'edit-address'    => 'location.svg',
    'edit-account'    => 'setting.svg',
    'affiliate'       => '2-user.svg',
    'customer-logout' => 'logout.svg',
];
?>

<nav class="dakhl-custom-sidebar">
    <div class="sidebar-menu">
        <?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : 
            $classes = wc_get_account_menu_item_classes( $endpoint );
        ?>
            <a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" 
               class="sidebar-link <?php echo esc_attr( $classes ); ?>">
                <span class="sidebar-icon">
                    <?php if ( isset( $endpoint_icons[$endpoint] ) ) : ?>
                        <img src="<?php echo esc_url( get_theme_file_uri( 'assets/icons/' . $endpoint_icons[$endpoint] ) ); ?>" alt="<?php echo esc_attr( $label ); ?>">
                    <?php endif; ?>
                </span>
                <span class="sidebar-label"><?php echo esc_html( $label ); ?></span>
                <?php if ( $endpoint === 'wallet' && class_exists( '\Dakhl\Core\WalletDB' ) ) : 
                    $user_bal = \Dakhl\Core\WalletDB::get_balance( get_current_user_id() );
                    if ( $user_bal > 0 ) : ?>
                        <span class="dakhl-wallet-nav-badge" style="background:#ecfdf5; color:#047857; font-size:10.5px; font-weight:800; padding:1px 8px; border-radius:10px; margin-right:auto; border: 1px solid #a7f3d0;"><?php echo wc_price( $user_bal ); ?></span>
                    <?php endif; 
                endif; ?>
                <?php if ( $endpoint === 'tickets' && class_exists( '\Dakhl\Core\Ticketing' ) ) : 
                    $unread = \Dakhl\Core\Ticketing::get_user_unread_count( get_current_user_id() );
                    if ( $unread > 0 ) : ?>
                        <span class="dakhl-tk-nav-badge" style="background:#ef4444; color:#fff; font-size:10.5px; font-weight:800; padding:1px 7px; border-radius:10px; margin-right:auto;"><?php echo \Dakhl\Core\Helper::to_persian_num( $unread ); ?></span>
                    <?php endif; 
                endif; ?>
            </a>
        <?php endforeach; ?>
    </div>
</nav>

<?php do_action( 'woocommerce_after_account_navigation' ); ?>
