<?php
namespace LuxeCommerce\Commerce;

defined( 'ABSPATH' ) || exit;

final class Payments {
	public static function register(): void {
		if ( ! LocalPaymentProvider::enabled() ) {
			return;
		}
		add_filter( 'woocommerce_payment_gateways', static function ( array $gateways ): array {
			require_once __DIR__ . '/LocalGateway.php';
			$gateways[] = LocalGateway::class;
			return $gateways;
		} );
		add_action( 'woocommerce_api_luxe_sandbox', array( self::class, 'sandbox' ) );
	}

	public static function sandbox(): void {
		nocache_headers();
		header( 'Referrer-Policy: no-referrer' );
		header( 'X-Robots-Tag: noindex, nofollow' );
		$id  = isset( $_GET['order_id'] ) && is_scalar( $_GET['order_id'] ) ? absint( $_GET['order_id'] ) : 0;
		$ref = self::request_string( $_GET, 'attempt' );
		$key = self::request_string( $_GET, 'key' );
		$order = $id ? wc_get_order( $id ) : false;
		$saved = $order ? $order->get_meta( '_luxe_payment_attempt' ) : array();
		if ( ! LocalPaymentProvider::enabled() || ! $order instanceof \WC_Order || 'luxe_sandbox' !== $order->get_payment_method()
			|| ! is_array( $saved ) || empty( $saved['reference'] ) || ! hash_equals( $saved['reference'], $ref )
			|| ! hash_equals( $order->get_order_key(), $key )
			|| ( $order->get_customer_id() && get_current_user_id() !== $order->get_customer_id() ) ) {
			wp_die( esc_html__( 'درخواست پرداخت معتبر نیست.', 'luxe-commerce-core' ), '', array( 'response' => 403 ) );
		}
		$provider = new LocalPaymentProvider();
		if ( 'POST' === ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
			$outcome = self::request_string( $_POST, 'outcome' );
			if ( ! wp_verify_nonce( self::request_string( $_POST, 'proof' ), 'luxe-local-' . $ref ) || ! in_array( $outcome, array( 'pay', 'decline' ), true ) ) {
				wp_die( esc_html__( 'درخواست پرداخت معتبر نیست.', 'luxe-commerce-core' ), '', array( 'response' => 403 ) );
			}
			try {
				$result = ( new PaymentService( 'luxe_sandbox', $provider ) )->verify(
					$id, $ref, static fn ( int $rial ) => $provider->capture( $ref, $id, $rial, 'pay' === $outcome )
				);
				if ( in_array( $result, array( 'paid', 'duplicate' ), true ) ) {
					wp_safe_redirect( $order->get_checkout_order_received_url(), 303 );
					exit;
				}
				if ( 'declined' === $result ) {
					wp_safe_redirect( $order->get_checkout_payment_url(), 303 );
					exit;
				}
			} catch ( \Exception $exception ) {
				wp_die( esc_html__( 'تأیید پرداخت در دسترس نیست.', 'luxe-commerce-core' ), '', array( 'response' => 503 ) );
			}
			wp_die( esc_html__( 'مبلغ یا شناسه پرداخت تأیید نشد.', 'luxe-commerce-core' ), '', array( 'response' => 409 ) );
		}
		$payable = $order->needs_payment();
		$assets = array( 'tokens', 'storefront', 'glass', 'purchase' );
		?>
		<!doctype html>
		<html <?php language_attributes(); ?>>
		<head>
			<meta charset="<?php bloginfo( 'charset' ); ?>">
			<meta name="viewport" content="width=device-width, initial-scale=1">
			<title><?php esc_html_e( 'پرداخت آزمایشی', 'luxe-commerce-core' ); ?></title>
			<?php foreach ( $assets as $asset ) : ?>
				<?php $file = 'assets/css/' . $asset . '.css'; ?>
				<?php if ( is_readable( get_theme_file_path( $file ) ) ) : ?>
					<link rel="stylesheet" href="<?php echo esc_url( add_query_arg( 'ver', wp_get_theme()->get( 'Version' ), get_theme_file_uri( $file ) ) ); ?>">
				<?php endif; ?>
			<?php endforeach; ?>
		</head>
		<body class="luxe luxe-payment-preview">
			<main class="luxe-payment-preview__main">
				<p class="luxe-payment-preview__brand"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
				<section class="luxe-payment-preview__panel" aria-labelledby="luxe-preview-title">
					<h1 id="luxe-preview-title"><?php esc_html_e( 'شبیه‌ساز درگاه پرداخت', 'luxe-commerce-core' ); ?></h1>
					<p><?php esc_html_e( 'این مرحله آزمایشی است. هیچ وجهی منتقل نمی‌شود.', 'luxe-commerce-core' ); ?></p>
					<dl>
						<div><dt><?php esc_html_e( 'شمارهٔ سفارش', 'luxe-commerce-core' ); ?></dt><dd><bdi>#<?php echo esc_html( $order->get_order_number() ); ?></bdi></dd></div>
						<div><dt><?php esc_html_e( 'مبلغ سفارش', 'luxe-commerce-core' ); ?></dt><dd><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></dd></div>
					</dl>
					<?php if ( $payable ) : ?>
						<form class="luxe-payment-preview__actions" method="post">
							<?php wp_nonce_field( 'luxe-local-' . $ref, 'proof', false ); ?>
							<button class="luxe-button" name="outcome" value="pay"><?php esc_html_e( 'تأیید آزمایشی', 'luxe-commerce-core' ); ?></button>
							<button class="luxe-button luxe-button--outline" name="outcome" value="decline"><?php esc_html_e( 'رد آزمایشی', 'luxe-commerce-core' ); ?></button>
						</form>
						<a class="luxe-payment-preview__back" href="<?php echo esc_url( $order->get_checkout_payment_url() ); ?>"><?php esc_html_e( 'بازگشت بدون پرداخت', 'luxe-commerce-core' ); ?></a>
					<?php else : ?>
						<a class="luxe-button" href="<?php echo esc_url( $order->get_checkout_order_received_url() ); ?>"><?php esc_html_e( 'مشاهدهٔ وضعیت سفارش', 'luxe-commerce-core' ); ?></a>
					<?php endif; ?>
				</section>
			</main>
		</body>
		</html>
		<?php
		exit;
	}

	private static function request_string( array $input, string $key ): string {
		return isset( $input[ $key ] ) && is_string( $input[ $key ] ) ? sanitize_text_field( wp_unslash( $input[ $key ] ) ) : '';
	}
}
