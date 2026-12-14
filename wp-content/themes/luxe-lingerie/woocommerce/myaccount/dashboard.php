<?php
/**
 * Account dashboard introduction and extension hooks.
 *
 * @version 4.4.0
 */
defined( 'ABSPATH' ) || exit;
?>
<header class="luxe-account-welcome">
	<h2><?php
		/* translators: %s: Customer display name. */
		echo esc_html( sprintf( __( 'سلام، %s', 'luxe-lingerie' ), $current_user->display_name ) );
	?></h2>
	<?php if ( ! class_exists( \LuxeCommerce\Account\Customer::class ) ) : ?>
		<p><a href="<?php echo esc_url( wc_get_account_endpoint_url( 'orders' ) ); ?>"><?php esc_html_e( 'مشاهدهٔ سفارش‌ها', 'luxe-lingerie' ); ?></a></p>
	<?php endif; ?>
</header>
<?php
do_action( 'woocommerce_account_dashboard' );
do_action( 'woocommerce_before_my_account' );
do_action( 'woocommerce_after_my_account' );
