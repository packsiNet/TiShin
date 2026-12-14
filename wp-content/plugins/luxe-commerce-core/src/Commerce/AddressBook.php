<?php
namespace LuxeCommerce\Commerce;

use LuxeCommerce\Infrastructure\StoreLock;

defined( 'ABSPATH' ) || exit;

final class AddressBook {
	private const META = '_luxe_address_book';
	public const FIELDS = array( 'first_name', 'last_name', 'company', 'country', 'state', 'city', 'postcode', 'address_1', 'address_2', 'luxe_building', 'phone' );

	public static function register(): void {
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			add_filter( "woocommerce_{$type}_fields", static function ( array $fields, string $country ) use ( $type ): array {
				if ( isset( $fields['billing_email'] ) ) {
					$fields['billing_email']['required'] = false;
				}
				if ( 'IR' === $country ) {
					$fields[ $type . '_luxe_building' ] = Addresses::building_field();
					$fields[ $type . '_luxe_building' ]['required'] = false;
				}
				return $fields;
			}, 10, 2 );
			add_action( "woocommerce_before_checkout_{$type}_form", static fn () => self::picker( $type ) );
		}
		add_action( 'woocommerce_checkout_update_customer', static fn ( \WC_Customer $customer ) => self::initialize( $customer->get_id() ) );
		add_action( 'woocommerce_after_save_address_validation', static function ( int $user ): void {
			if ( ! wc_notice_count( 'error' ) ) {
				self::initialize( $user );
			}
		}, PHP_INT_MAX );
		add_action( 'woocommerce_customer_save_address', static function ( int $user, string $type ): void {
			if ( in_array( $type, array( 'billing', 'shipping' ), true ) ) {
				self::remember( $user, array( self::from_customer( new \WC_Customer( $user ), $type ) ) );
			}
		}, 10, 2 );
		add_action( 'woocommerce_checkout_order_created', static function ( \WC_Order $order ): void {
			if ( ! $order->get_customer_id() ) {
				return;
			}
			$addresses = array();
			foreach ( array( 'billing', 'shipping' ) as $type ) {
				$address = $order->get_address( $type );
				$address['luxe_building'] = $order->get_meta( '_luxe_' . $type . '_building' );
				$address['phone'] = $order->{"get_{$type}_phone"}();
				$addresses[] = self::clean( $address );
			}
			self::remember( $order->get_customer_id(), $addresses );
		} );
		add_action( 'woocommerce_account_edit-address_endpoint', static function ( $type ): void {
			if ( ! $type ) {
				self::account();
			}
		}, 5 );
		add_action( 'template_redirect', array( self::class, 'remove' ) );
	}

	private static function clean( array $address ): array {
		$entry = array();
		foreach ( self::FIELDS as $field ) {
			$entry[ $field ] = is_string( $address[ $field ] ?? null ) ? sanitize_text_field( $address[ $field ] ) : '';
		}
		return $entry['country'] && $entry['address_1'] ? $entry : array();
	}

	private static function from_customer( \WC_Customer $customer, string $type ): array {
		$address = 'billing' === $type ? $customer->get_billing() : $customer->get_shipping();
		$address['luxe_building'] = $customer->get_meta( $type . '_luxe_building' );
		return self::clean( $address );
	}

	private static function id( array $entry ): string {
		return hash( 'sha256', wp_json_encode( $entry ) );
	}

	private static function entries( int $user ): array {
		if ( metadata_exists( 'user', $user, self::META ) ) {
			return (array) get_user_meta( $user, self::META, true );
		}

		$customer = new \WC_Customer( $user );
		$entries = array();
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			$address = self::from_customer( $customer, $type );
			if ( $address ) {
				$entries[ self::id( $address ) ] = $address;
			}
		}
		return $entries;
	}

	private static function initialize( int $user ): void {
		if ( $user && ! metadata_exists( 'user', $user, self::META ) ) {
			StoreLock::run( 'addresses:' . $user, static function () use ( $user ): void {
				if ( ! metadata_exists( 'user', $user, self::META ) ) {
					update_user_meta( $user, self::META, wp_slash( self::entries( $user ) ) );
				}
			} );
		}
	}

	private static function remember( int $user, array $addresses ): void {
		StoreLock::run( 'addresses:' . $user, static function () use ( $user, $addresses ): void {
			$entries = self::entries( $user );
			foreach ( $addresses as $address ) {
				if ( $address ) {
					$id = self::id( $address );
					unset( $entries[ $id ] );
					$entries = array( $id => $address ) + $entries;
				}
			}
			update_user_meta( $user, self::META, wp_slash( $entries ) );
		} );
	}

	private static function line( array $entry ): string {
		$parts = array( $entry['city'], $entry['address_1'] );
		if ( $entry['luxe_building'] ) {
			$parts[] = Addresses::format_building( $entry['luxe_building'] );
		}
		$parts[] = $entry['address_2'];
		return implode( '، ', array_filter( $parts ) );
	}

	public static function picker( string $type ): void {
		$user = get_current_user_id();
		if ( ! $user ) {
			return;
		}
		$entries = array_filter( self::entries( $user ), static fn ( array $entry ): bool => 'IR' === $entry['country'] );
		if ( ! $entries ) {
			return;
		}
		?>
		<fieldset class="luxe-address-picker" data-luxe-address-picker="<?php echo esc_attr( $type ); ?>" hidden>
			<legend><?php esc_html_e( 'نشانی‌های ذخیره‌شده', 'luxe-commerce-core' ); ?></legend>
			<?php foreach ( $entries as $id => $entry ) : ?>
				<?php
				$entry['luxe_location'] = IranCities::saved_choice( $entry['state'], $entry['city'] );
				$label = self::line( $entry );
				$entry['luxe_building'] = Addresses::combine_building( $entry['luxe_building'], $entry['address_2'] );
				unset( $entry['address_2'] );
				?>
				<label class="luxe-address-option">
					<input type="radio" name="<?php echo esc_attr( 'luxe_' . $type . '_address' ); ?>" value="<?php echo esc_attr( $id ); ?>" data-address="<?php echo esc_attr( wp_json_encode( $entry ) ); ?>">
					<span><?php echo esc_html( $label ); ?></span>
				</label>
			<?php endforeach; ?>
			<label class="luxe-address-option">
				<input type="radio" name="<?php echo esc_attr( 'luxe_' . $type . '_address' ); ?>" value="new">
				<span><?php esc_html_e( 'وارد کردن نشانی جدید', 'luxe-commerce-core' ); ?></span>
			</label>
		</fieldset>
		<?php
	}

	private static function account(): void {
		$user = get_current_user_id();
		if ( ! $user ) {
			return;
		}
		$entries = self::entries( $user );
		$url = wc_get_account_endpoint_url( 'edit-address' );
		?>
		<section class="luxe-address-book" aria-labelledby="luxe-address-book-title">
			<h2 id="luxe-address-book-title"><?php esc_html_e( 'دفترچهٔ نشانی‌ها', 'luxe-commerce-core' ); ?></h2>
			<?php if ( $entries ) : ?>
				<ul class="luxe-account-list">
					<?php foreach ( $entries as $id => $entry ) : ?>
						<li class="luxe-address-book__entry">
							<span><?php echo esc_html( self::line( $entry ) ); ?></span>
							<form action="<?php echo esc_url( $url ); ?>" method="post">
								<?php wp_nonce_field( 'luxe_remove_address', 'luxe_address_nonce', false ); ?>
								<button class="luxe-button luxe-button--outline" name="luxe_remove_address" value="<?php echo esc_attr( $id ); ?>"><?php esc_html_e( 'حذف از دفترچه', 'luxe-commerce-core' ); ?></button>
							</form>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<p><?php esc_html_e( 'هنوز نشانی در دفترچه ثبت نشده است.', 'luxe-commerce-core' ); ?></p>
			<?php endif; ?>
			<a class="luxe-button" href="<?php echo esc_url( wc_get_endpoint_url( 'edit-address', 'billing', wc_get_page_permalink( 'myaccount' ) ) ); ?>">
				<?php esc_html_e( 'ثبت نشانی', 'luxe-commerce-core' ); ?>
			</a>
		</section>
		<?php
	}

	public static function remove(): void {
		if ( 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) || ! isset( $_POST['luxe_remove_address'] ) || ! is_user_logged_in()
			|| ! function_exists( 'is_account_page' ) || ! is_account_page() || ! is_wc_endpoint_url( 'edit-address' ) ) {
			return;
		}
		check_admin_referer( 'luxe_remove_address', 'luxe_address_nonce' );
		$id = is_string( $_POST['luxe_remove_address'] ) ? sanitize_key( wp_unslash( $_POST['luxe_remove_address'] ) ) : '';
		$user = get_current_user_id();
		if ( ! StoreLock::run( 'addresses:' . $user, static function () use ( $user, $id ): void {
			$entries = self::entries( $user );
			unset( $entries[ $id ] );
			update_user_meta( $user, self::META, wp_slash( $entries ) );
		} ) ) {
			wc_add_notice( __( 'حذف نشانی ممکن نشد. دوباره تلاش کنید.', 'luxe-commerce-core' ), 'error' );
		}
		wp_safe_redirect( wc_get_account_endpoint_url( 'edit-address' ), 303 );
		exit;
	}
}
