<?php
/**
 * Customer navigation using WooCommerce's registered endpoints and active state.
 *
 * @version 9.3.0
 */
defined( 'ABSPATH' ) || exit;

$user = wp_get_current_user();

do_action( 'woocommerce_before_account_navigation' );
?>
<nav class="woocommerce-MyAccount-navigation" aria-label="<?php esc_attr_e( 'صفحه‌های حساب کاربری', 'luxe-lingerie' ); ?>">
	<div class="luxe-account-identity">
		<span class="luxe-account-identity__icon"><?php get_template_part( 'template-parts/icon', null, array( 'name' => 'account' ) ); ?></span>
		<bdi><?php echo esc_html( $user->display_name ); ?></bdi>
	</div>
	<ul>
		<?php foreach ( wc_get_account_menu_items() as $endpoint => $label ) : ?>
			<li class="<?php echo esc_attr( wc_get_account_menu_item_classes( $endpoint ) ); ?>">
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( $endpoint ) ); ?>" <?php echo wc_is_current_account_menu_item( $endpoint ) ? 'aria-current="page"' : ''; ?>>
					<?php echo esc_html( $label ); ?>
				</a>
			</li>
		<?php endforeach; ?>
	</ul>
</nav>
<?php do_action( 'woocommerce_after_account_navigation' ); ?>
