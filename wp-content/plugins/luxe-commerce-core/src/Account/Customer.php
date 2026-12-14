<?php
namespace LuxeCommerce\Account;

use LuxeCommerce\Infrastructure\StoreLock;

defined( 'ABSPATH' ) || exit;

final class Customer {
	private const SAVED = '_luxe_wishlist';
	public const SUPPORT = 'luxe_support';
	public const PRIVACY = 'luxe_customer_privacy';
	private const PAGES = array( 'luxe-tracking', 'luxe-wishlist', 'luxe-coupons', 'luxe-reviews', 'luxe-support' );

	public static function register(): void {
		add_filter( 'woocommerce_get_query_vars', static fn ( array $vars ): array => $vars + array_combine( self::PAGES, self::PAGES ) );
		add_action( 'init', static function (): void {
			register_post_type( self::SUPPORT, array(
				'labels' => array( 'name' => __( 'درخواست‌های پشتیبانی', 'luxe-commerce-core' ), 'singular_name' => __( 'درخواست پشتیبانی', 'luxe-commerce-core' ) ),
				'public' => false, 'show_ui' => true, 'show_in_menu' => 'woocommerce', 'supports' => array( 'title', 'editor' ),
				'capabilities' => array_fill_keys( array( 'edit_post','read_post','delete_post','edit_posts','edit_others_posts','publish_posts','read_private_posts','delete_posts','delete_private_posts','delete_published_posts','delete_others_posts','edit_private_posts','edit_published_posts','create_posts' ), 'manage_woocommerce' ),
				'map_meta_cap' => false,
			) );
		} );
		add_action( 'admin_init', static function (): void {
			if ( function_exists( 'WC' ) && current_user_can( 'manage_options' ) && '1' !== get_option( 'luxe_account_rewrites' ) ) {
				flush_rewrite_rules( false );
				update_option( 'luxe_account_rewrites', '1' );
			}
		} );
		add_filter( 'woocommerce_account_menu_items', array( self::class, 'menu' ) );
		foreach ( array_combine( self::PAGES, array( 'tracking', 'wishlist', 'coupons', 'reviews', 'support' ) ) as $endpoint => $renderer ) {
			add_action( 'woocommerce_account_' . $endpoint . '_endpoint', array( self::class, $renderer ) );
		}
		add_action( 'woocommerce_account_dashboard', array( self::class, 'dashboard' ) );
		add_action( 'woocommerce_my_account_my_orders_column_order-date', static function ( \WC_Order $order ): void {
			self::date_tag( $order->get_date_created() );
		} );
		add_action( 'woocommerce_view_order', static function ( int $id ): void {
			$order = self::owned_order( $id );
			if ( $order ) {
				echo '<p>' . esc_html__( 'تاریخ شمسی ثبت سفارش', 'luxe-commerce-core' ) . ' ';
				self::date_tag( $order->get_date_created() );
				echo '</p>';
			}
		}, 5 );
		add_action( 'woocommerce_order_details_after_order_table', static function ( \WC_Order $order ): void {
			if ( is_account_page() && self::owned_order( $order->get_id() ) ) {
				$url = add_query_arg( 'luxe_order', $order->get_id(), wc_get_account_endpoint_url( 'luxe-support' ) );
				printf( '<a class="luxe-button luxe-button--outline" href="%s">%s</a>', esc_url( $url ), esc_html__( 'پشتیبانی این سفارش', 'luxe-commerce-core' ) );
			}
		}, 20 );
		add_action( 'template_redirect', static function (): void {
			if ( ! function_exists( 'is_account_page' ) || ! is_user_logged_in() || ! is_account_page() || 'POST' !== ( $_SERVER['REQUEST_METHOD'] ?? '' ) ) {
				return;
			}
			if ( is_wc_endpoint_url( 'luxe-support' ) && 'luxe_support' === self::posted( 'action' ) ) {
				self::submit_support();
			}
			if ( is_wc_endpoint_url( 'luxe-wishlist' ) && 'luxe_wishlist_remove' === self::posted( 'action' ) ) {
				self::remove_saved();
			}
		} );
		add_action( 'rest_api_init', array( self::class, 'register_api' ) );
		add_action( 'woocommerce_edit_account_form', array( self::class, 'profile' ) );
		add_action( 'woocommerce_save_account_details_errors', static function ( \WP_Error $errors ): void {
			$value = self::posted( 'luxe_mobile' );
			if ( '' !== $value && ! \LuxeCommerce\Commerce\Addresses::iran_mobile( $value ) ) {
				$errors->add( 'luxe_mobile', __( 'شماره همراه معتبر ایران را وارد کنید.', 'luxe-commerce-core' ) );
			}
		} );
		add_action( 'woocommerce_save_account_details', static function ( int $id ): void {
			$mobile = \LuxeCommerce\Commerce\Addresses::iran_mobile( self::posted( 'luxe_mobile' ) );
			if ( isset( $_POST['luxe_mobile'] ) ) {
				$before = get_user_meta( $id, 'billing_phone', true );
				$customer = new \WC_Customer( $id );
				$customer->set_billing_phone( $mobile ?? '' );
				$customer->save();
				if ( $before !== $customer->get_billing_phone() ) {
					delete_user_meta( $id, '_luxe_verified_mobile' );
				}
			}
			update_user_meta( $id, '_luxe_sms_optout', '1' === self::posted( 'luxe_sms_optout' ) ? 'yes' : 'no' );
		} );
		foreach ( array( 'billing', 'shipping' ) as $type ) {
			add_filter( "woocommerce_process_myaccount_field_{$type}_postcode", static function ( $value ) use ( $type ) {
				return is_string( $value ) && 'IR' === self::posted( $type . '_country' )
					? \LuxeCommerce\Commerce\Money::ascii_digits( $value )
					: $value;
			} );
			add_filter( "woocommerce_process_myaccount_field_{$type}_phone", static function ( $value ) use ( $type ) {
				return is_string( $value ) && 'IR' === self::posted( $type . '_country' )
					? \LuxeCommerce\Commerce\Addresses::iran_mobile( $value ) ?? \LuxeCommerce\Commerce\Money::ascii_digits( $value )
					: $value;
			} );
		}
		add_action( 'woocommerce_after_save_address_validation', static function ( int $id, string $type, array $address, \WC_Customer $customer ): void {
			if ( 'IR' !== $customer->{"get_{$type}_country"}() ) {
				return;
			}
			$postcode = \LuxeCommerce\Commerce\Money::ascii_digits( $customer->{"get_{$type}_postcode"}() );
			if ( ! preg_match( '/\A[0-9]{10}\z/', $postcode ) ) {
				wc_add_notice( __( 'کد پستی باید ده رقم باشد.', 'luxe-commerce-core' ), 'error' );
			} else {
				$customer->{"set_{$type}_postcode"}( $postcode );
			}
			if ( 'billing' === $type && '' !== $customer->get_billing_phone() ) {
				$previous = get_user_meta( $id, 'billing_phone', true );
				$number = \LuxeCommerce\Commerce\Addresses::iran_mobile( $customer->get_billing_phone() );
				if ( ! $number ) {
					wc_add_notice( __( 'شماره همراه معتبر ایران را وارد کنید.', 'luxe-commerce-core' ), 'error' );
				} else {
					$customer->set_billing_phone( $number );
					if ( $previous !== $number && ! wc_notice_count( 'error' ) ) {
						delete_user_meta( $id, '_luxe_verified_mobile' );
					}
				}
			}
		}, 10, 4 );
	}

	public static function menu( array $items ): array {
		$logout = $items['customer-logout'] ?? '';
		unset( $items['customer-logout'] );
		return $items + array(
			'luxe-tracking' => __( 'رهگیری سفارش', 'luxe-commerce-core' ),
			'luxe-wishlist' => __( 'علاقه‌مندی‌ها', 'luxe-commerce-core' ),
			'luxe-coupons' => __( 'تخفیف‌های من', 'luxe-commerce-core' ),
			'luxe-reviews' => __( 'دیدگاه‌های من', 'luxe-commerce-core' ),
			'luxe-support' => __( 'پشتیبانی', 'luxe-commerce-core' ),
		) + ( $logout ? array( 'customer-logout' => $logout ) : array() );
	}

	public static function owned_order( int $id ): ?\WC_Order {
		$user = get_current_user_id();
		$order = $user && $id > 0 ? wc_get_order( $id ) : false;
		return $order instanceof \WC_Order && $order->get_customer_id() === $user ? $order : null;
	}

	private static function date_tag( ?\DateTimeInterface $date ): void {
		if ( $date ) {
			printf( '<time datetime="%s">%s</time>', esc_attr( $date->format( DATE_ATOM ) ), esc_html( PersianDate::format( $date ) ) );
		}
	}

	private static function heading( string $title ): void {
		echo '<h2 class="luxe-account-heading">' . esc_html( $title ) . '</h2>';
	}

	private static function empty_state( string $message ): void {
		echo '<p class="luxe-account-empty">' . esc_html( $message ) . '</p>';
	}

	public static function packaging_note(): string {
		$note = get_option( self::PRIVACY, '' );
		$note = is_array( $note ) ? ( $note['packaging'] ?? '' ) : $note;
		return is_string( $note ) ? trim( $note ) : '';
	}

	public static function dashboard(): void {
		$user = get_current_user_id();
		if ( ! $user ) {
			return;
		}

		$shortcuts = array(
			'orders'        => array( __( 'سفارش‌ها', 'luxe-commerce-core' ), __( 'جزئیات خرید و وضعیت پرداخت', 'luxe-commerce-core' ) ),
			'luxe-tracking' => array( __( 'رهگیری سفارش', 'luxe-commerce-core' ), __( 'وضعیت ارسال و شمارهٔ رهگیری', 'luxe-commerce-core' ) ),
			'luxe-wishlist' => array( __( 'علاقه‌مندی‌ها', 'luxe-commerce-core' ), __( 'محصول‌هایی که ذخیره کرده‌اید', 'luxe-commerce-core' ) ),
			'luxe-support'  => array( __( 'پشتیبانی', 'luxe-commerce-core' ), __( 'درخواست جدید و پاسخ فروشگاه', 'luxe-commerce-core' ) ),
		);
		?>
		<nav class="luxe-account-shortcuts" aria-label="<?php esc_attr_e( 'دسترسی سریع', 'luxe-commerce-core' ); ?>">
			<?php foreach ( array_intersect_key( $shortcuts, wc_get_account_menu_items() ) as $key => [ $label, $description ] ) : ?>
				<a href="<?php echo esc_url( wc_get_account_endpoint_url( $key ) ); ?>">
					<strong><?php echo esc_html( $label ); ?></strong>
					<span><?php echo esc_html( $description ); ?></span>
					<span class="luxe-account-shortcuts__arrow" aria-hidden="true">↖</span>
				</a>
			<?php endforeach; ?>
		</nav>
		<section class="luxe-account-recent" aria-labelledby="luxe-account-recent-title">
			<h3 id="luxe-account-recent-title"><?php esc_html_e( 'سفارش‌های اخیر', 'luxe-commerce-core' ); ?></h3>
			<?php
			$orders = wc_get_orders( array( 'customer_id' => $user, 'limit' => 3 ) );
			if ( $orders ) {
				self::order_cards( $orders );
			} else {
				self::empty_state( __( 'هنوز سفارشی ثبت نکرده‌اید.', 'luxe-commerce-core' ) );
			}
			?>
		</section>
		<?php $packaging = self::packaging_note(); ?>
		<?php if ( '' !== $packaging ) : ?>
			<p class="luxe-account-privacy"><?php echo esc_html( $packaging ); ?></p>
		<?php endif;
	}

	public static function tracking( $page = 1 ): void {
		$user = get_current_user_id();
		if ( ! $user ) {
			return;
		}

		self::heading( __( 'رهگیری سفارش', 'luxe-commerce-core' ) );
		$page = max( 1, absint( $page ) );
		$results = wc_get_orders( array( 'customer_id' => $user, 'limit' => 15, 'page' => $page, 'paginate' => true ) );
		if ( $results->orders ) {
			self::order_cards( $results->orders, true );
		} else {
			self::empty_state( __( 'سفارشی برای نمایش در این صفحه نیست.', 'luxe-commerce-core' ) );
		}
		self::pagination( 'luxe-tracking', $page, (int) $results->max_num_pages );
	}

	private static function order_cards( array $orders, bool $tracking = false ): void {
		?>
		<ul class="luxe-account-list luxe-account-orders">
			<?php foreach ( $orders as $order ) : ?>
				<li class="luxe-account-order">
					<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>">
						<?php esc_html_e( 'سفارش', 'luxe-commerce-core' ); ?> <bdi>#<?php echo esc_html( $order->get_order_number() ); ?></bdi>
					</a>
					<span class="luxe-account-status luxe-account-status--<?php echo esc_attr( sanitize_html_class( $order->get_status() ) ); ?>">
						<?php echo esc_html( wc_get_order_status_name( $order->get_status() ) ); ?>
					</span>
					<?php self::date_tag( $order->get_date_created() ); ?>
					<?php if ( ! $tracking ) : ?>
						<span class="luxe-account-order__total"><?php echo wp_kses_post( $order->get_formatted_order_total() ); ?></span>
					<?php else : ?>
						<div class="luxe-account-order__tracking">
							<?php $number = $order->get_meta( '_luxe_tracking_number' ); ?>
							<?php if ( $number ) : ?>
								<span><?php esc_html_e( 'شمارهٔ رهگیری', 'luxe-commerce-core' ); ?> <bdi><?php echo esc_html( $number ); ?></bdi></span>
							<?php else : ?>
								<span><?php esc_html_e( 'شمارهٔ رهگیری هنوز ثبت نشده است.', 'luxe-commerce-core' ); ?></span>
							<?php endif; ?>
							<?php if ( (int) $order->get_meta( '_luxe_shipped_at' ) > 0 ) : ?>
								<span><?php esc_html_e( 'تحویل به حمل‌کننده', 'luxe-commerce-core' ); ?> <?php self::date_tag( new \DateTimeImmutable( '@' . (int) $order->get_meta( '_luxe_shipped_at' ) ) ); ?></span>
							<?php endif; ?>
						</div>
					<?php endif; ?>
				</li>
			<?php endforeach; ?>
		</ul>
		<?php
	}

	private static function pagination( string $key, int $page, int $pages ): void {
		if ( $page <= 1 && $pages <= $page ) {
			return;
		}
		$base = wc_get_page_permalink( 'myaccount' );
		echo '<nav class="luxe-account-pagination" aria-label="' . esc_attr__( 'صفحه‌بندی', 'luxe-commerce-core' ) . '">';
		if ( $page > 1 ) {
			printf( '<a href="%s">%s</a>', esc_url( wc_get_endpoint_url( $key, max( 1, min( $page - 1, $pages ) ), $base ) ), esc_html__( 'صفحهٔ قبل', 'luxe-commerce-core' ) );
		}
		if ( $pages > $page ) {
			printf( '<a href="%s">%s</a>', esc_url( wc_get_endpoint_url( $key, $page + 1, $base ) ), esc_html__( 'صفحهٔ بعد', 'luxe-commerce-core' ) );
		}
		echo '</nav>';
	}

	public static function saved( int $id ): array {
		return array_values( array_unique( array_filter( array_map( 'absint', (array) get_user_meta( $id, self::SAVED, true ) ) ) ) );
	}

	public static function register_api(): void {
		$allowed = static function (): bool {
			return get_current_user_id() > 0 && function_exists( 'wc_get_product' );
		};
		register_rest_route( 'luxe/v1', '/wishlist', array(
			array( 'methods' => 'GET', 'permission_callback' => $allowed, 'callback' => static fn () => self::saved( get_current_user_id() ) ),
			array(
				'methods' => 'POST', 'permission_callback' => $allowed,
				'args' => array(
					'id' => array( 'type' => 'integer', 'minimum' => 1, 'required' => true ),
					'saved' => array( 'type' => 'boolean', 'required' => true ),
				),
				'callback' => static function ( \WP_REST_Request $request ) {
					$user = get_current_user_id();
					$id = (int) $request['id'];
					if ( $request['saved'] && ! self::saved_product( $id ) ) {
						return new \WP_Error( 'luxe_saved_product', __( 'محصول در دسترس نیست.', 'luxe-commerce-core' ), array( 'status' => 404 ) );
					}
					$ids = self::mutate_saved( $user, $id, (bool) $request['saved'] );
					return $ids ?? new \WP_Error( 'luxe_saved_busy', __( 'دوباره تلاش کنید.', 'luxe-commerce-core' ), array( 'status' => 409 ) );
				},
			),
		) );
	}

	private static function mutate_saved( int $user, int $product, bool $add ): ?array {
		$ids = null;
		StoreLock::run( 'wishlist:' . $user, static function () use ( $user, $product, $add, &$ids ): void {
			$current = self::saved( $user );
			$ids = array_values( array_diff( $current, array( $product ) ) );
			if ( $add ) {
				array_unshift( $ids, $product );
			}
			$ids = array_slice( $ids, 0, 60 );
			if ( $current !== $ids && ! update_user_meta( $user, self::SAVED, $ids ) ) {
				$ids = null;
			}
		} );
		return $ids;
	}

	private static function saved_product( int $id ): ?\WC_Product {
		$product = wc_get_product( $id );
		return $product && 'publish' === $product->get_status() && in_array( $product->get_catalog_visibility(), array( 'visible', 'catalog' ), true )
			&& ! $product->is_type( 'variation' ) && '' === (string) get_post_field( 'post_password', $id ) ? $product : null;
	}

	public static function wishlist(): void {
		$user = get_current_user_id();
		if ( ! $user ) return;
		self::heading( __( 'علاقه‌مندی‌ها', 'luxe-commerce-core' ) );
		$ids = self::saved( $user );
		if ( ! $ids ) {
			self::empty_state( __( 'هنوز محصولی ذخیره نکرده‌اید.', 'luxe-commerce-core' ) );
			return;
		}
		echo '<ul class="luxe-account-list luxe-account-wishlist">';
		foreach ( $ids as $id ) {
			$product = self::saved_product( $id );
			?>
			<li class="luxe-account-product">
				<?php if ( $product ) : ?>
					<a href="<?php echo esc_url( $product->get_permalink() ); ?>">
						<?php echo $product->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
						<span><strong><?php echo esc_html( $product->get_name() ); ?></strong>
						<span class="luxe-account-product__price"><?php echo wp_kses_post( $product->get_price_html() ); ?></span></span>
					</a>
				<?php else : ?>
					<p><?php esc_html_e( 'محصول دیگر در فروشگاه در دسترس نیست.', 'luxe-commerce-core' ); ?></p>
				<?php endif; ?>
				<form method="post" action="<?php echo esc_url( wc_get_account_endpoint_url( 'luxe-wishlist' ) ); ?>">
					<input type="hidden" name="action" value="luxe_wishlist_remove">
					<input type="hidden" name="product_id" value="<?php echo esc_attr( (string) $id ); ?>">
					<?php wp_nonce_field( 'luxe_wishlist_remove' ); ?>
					<button type="submit" class="luxe-button luxe-button--outline"><?php esc_html_e( 'حذف از علاقه‌مندی‌ها', 'luxe-commerce-core' ); ?></button>
				</form>
			</li>
			<?php
		}
		echo '</ul>';
	}

	public static function remove_saved(): void {
		check_admin_referer( 'luxe_wishlist_remove' );
		$user = get_current_user_id();
		if ( $user ) {
			if ( null === self::mutate_saved( $user, absint( self::posted( 'product_id' ) ), false ) ) {
				wc_add_notice( __( 'دوباره تلاش کنید.', 'luxe-commerce-core' ), 'error' );
			} else {
				wc_add_notice( __( 'محصول از علاقه‌مندی‌ها حذف شد.', 'luxe-commerce-core' ), 'success' );
			}
		}
		self::redirect( 'luxe-wishlist' );
	}

	public static function coupons(): void {
		$user = wp_get_current_user();
		if ( ! $user->exists() ) return;
		self::heading( __( 'تخفیف‌های من', 'luxe-commerce-core' ) );
		$ids = get_posts( array(
			'post_type' => 'shop_coupon', 'post_status' => 'publish', 'numberposts' => 30, 'fields' => 'ids',
			'meta_query' => array( array( 'key' => 'customer_email', 'value' => '"' . strtolower( $user->user_email ) . '"', 'compare' => 'LIKE' ) ),
		) );
		$coupons = array();
		foreach ( $ids as $id ) {
			$coupon = new \WC_Coupon( $id );
			$restrictions = array_map( 'strtolower', $coupon->get_email_restrictions() );
			$expires = $coupon->get_date_expires();
			if ( in_array( strtolower( $user->user_email ), $restrictions, true )
				&& ( ! $expires || $expires->getTimestamp() >= time() )
				&& ( ! $coupon->get_usage_limit() || $coupon->get_usage_count() < $coupon->get_usage_limit() ) ) {
				$coupons[] = $coupon;
			}
		}
		if ( ! $coupons ) {
			self::empty_state( __( 'تخفیف شخصی فعالی پیدا نشد.', 'luxe-commerce-core' ) );
			return;
		}
		?>
		<ul class="luxe-account-list luxe-account-coupons">
			<?php foreach ( $coupons as $coupon ) : ?>
				<li class="luxe-account-coupon">
					<strong>
						<?php if ( $coupon->is_type( 'percent' ) ) : ?>
							<?php echo esc_html( sprintf( __( '%s درصد تخفیف', 'luxe-commerce-core' ), wc_format_localized_decimal( $coupon->get_amount() ) ) ); ?>
						<?php elseif ( in_array( $coupon->get_discount_type(), array( 'fixed_cart', 'fixed_product' ), true ) && (float) $coupon->get_amount() > 0 ) : ?>
							<?php echo wp_kses_post( wc_price( $coupon->get_amount() ) ); ?>
						<?php else : ?>
							<?php esc_html_e( 'کد تخفیف شخصی', 'luxe-commerce-core' ); ?>
						<?php endif; ?>
					</strong>
					<?php if ( $coupon->get_free_shipping() ) : ?>
						<span><?php esc_html_e( 'امکان ارسال رایگان', 'luxe-commerce-core' ); ?></span>
					<?php endif; ?>
					<div class="luxe-account-coupon__code">
						<code dir="ltr"><?php echo esc_html( $coupon->get_code() ); ?></code>
						<button class="luxe-button luxe-button--outline" type="button" hidden data-luxe-copy-coupon
							data-copied="<?php esc_attr_e( 'کد کپی شد.', 'luxe-commerce-core' ); ?>"
							data-copy-failed="<?php esc_attr_e( 'کد را به‌صورت دستی کپی کنید.', 'luxe-commerce-core' ); ?>">
							<?php esc_html_e( 'کپی کد', 'luxe-commerce-core' ); ?>
						</button>
					</div>
					<?php if ( $coupon->get_date_expires() ) : ?>
						<small><?php esc_html_e( 'تاریخ انقضا', 'luxe-commerce-core' ); ?> <?php self::date_tag( $coupon->get_date_expires() ); ?></small>
					<?php endif; ?>
					<span class="luxe-account-coupon__feedback" role="status"></span>
				</li>
			<?php endforeach; ?>
		</ul>
		<p class="luxe-account-note"><?php esc_html_e( 'شرایط استفاده در تسویه‌حساب بررسی می‌شود.', 'luxe-commerce-core' ); ?></p>
		<?php
	}

	public static function reviews( $page = 1 ): void {
		$user = get_current_user_id();
		if ( ! $user ) return;
		self::heading( __( 'دیدگاه‌های من', 'luxe-commerce-core' ) );
		$page = max( 1, absint( $page ) );
		$reviews = get_comments( array( 'user_id' => $user, 'type' => 'review', 'post_type' => 'product', 'post_status' => 'publish', 'status' => array( 'approve', 'hold' ), 'number' => 16, 'offset' => 15 * ( $page - 1 ) ) );
		if ( ! $reviews ) {
			self::empty_state( __( 'هنوز دیدگاهی ثبت نکرده‌اید.', 'luxe-commerce-core' ) );
			self::pagination( 'luxe-reviews', $page, $page - 1 );
			return;
		}
		echo '<ul class="luxe-account-list">';
		foreach ( array_slice( $reviews, 0, 15 ) as $review ) {
			$published = '1' === $review->comment_approved;
			$url = get_permalink( $review->comment_post_ID );
			$rating = (int) get_comment_meta( $review->comment_ID, 'rating', true );
			if ( $published && $url ) {
				$url .= '#comment-' . (int) $review->comment_ID;
			}
			printf( '<li><div class="luxe-account-record-header"><a href="%s">%s</a><span class="luxe-account-status">%s</span></div><p>%s</p>',
				esc_url( $url ), esc_html( get_the_title( $review->comment_post_ID ) ),
				esc_html( $published ? __( 'منتشر شده', 'luxe-commerce-core' ) : __( 'در انتظار بررسی', 'luxe-commerce-core' ) ),
				esc_html( wp_html_excerpt( wp_strip_all_tags( $review->comment_content ), 220, '…' ) ),
			);
			if ( $rating >= 1 && $rating <= 5 ) {
				/* translators: %s: Product review rating. */
				printf( '<small>%s</small> ', esc_html( sprintf( __( 'امتیاز %s از ۵', 'luxe-commerce-core' ), number_format_i18n( $rating ) ) ) );
			}
			$created = strtotime( $review->comment_date_gmt . ' UTC' );
			self::date_tag( $created ? new \DateTimeImmutable( '@' . $created ) : null );
			echo '</li>';
		}
		echo '</ul>';
		self::pagination( 'luxe-reviews', $page, count( $reviews ) > 15 ? $page + 1 : $page );
	}

	public static function support( $page = 1 ): void {
		$user = get_current_user_id();
		if ( ! $user ) {
			return;
		}

		self::heading( __( 'پشتیبانی', 'luxe-commerce-core' ) );
		$page = max( 1, absint( $page ) );
		$tickets = new \WP_Query( array(
			'post_type' => self::SUPPORT, 'post_status' => 'private', 'author' => $user,
			'posts_per_page' => 15, 'paged' => $page, 'ignore_sticky_posts' => true,
		) );

		$requested_order = isset( $_GET['luxe_order'] ) && is_string( $_GET['luxe_order'] ) ? wp_unslash( $_GET['luxe_order'] ) : '';
		$submitted = 'luxe_support' === self::posted( 'action' );
		$order = self::owned_order( self::submitted_order_id( $submitted ? self::posted( 'order_id' ) : $requested_order ) );
		?>
		<section class="luxe-account-support" aria-labelledby="luxe-support-new">
			<h3 id="luxe-support-new"><?php esc_html_e( 'درخواست جدید', 'luxe-commerce-core' ); ?></h3>
			<form class="luxe-account-form" action="<?php echo esc_url( wc_get_account_endpoint_url( 'luxe-support' ) ); ?>" method="post">
				<input type="hidden" name="action" value="luxe_support">
				<?php wp_nonce_field( 'luxe_support' ); ?>
				<label for="luxe-subject"><?php esc_html_e( 'موضوع', 'luxe-commerce-core' ); ?></label>
				<input id="luxe-subject" type="text" name="subject" maxlength="100" value="<?php echo esc_attr( $submitted ? self::posted( 'subject' ) : '' ); ?>" required>
				<?php if ( $order ) : ?>
					<p class="luxe-account-order-context">
						<a href="<?php echo esc_url( $order->get_view_order_url() ); ?>">
							<?php esc_html_e( 'سفارش', 'luxe-commerce-core' ); ?> <bdi>#<?php echo esc_html( $order->get_order_number() ); ?></bdi>
						</a>
						<a href="<?php echo esc_url( wc_get_account_endpoint_url( 'luxe-support' ) ); ?>"><?php esc_html_e( 'حذف پیوند سفارش', 'luxe-commerce-core' ); ?></a>
					</p>
					<input type="hidden" name="order_id" value="<?php echo esc_attr( (string) $order->get_id() ); ?>">
				<?php else : ?>
					<label for="luxe-ticket-order"><?php esc_html_e( 'شناسهٔ سفارش (اختیاری)', 'luxe-commerce-core' ); ?></label>
					<input id="luxe-ticket-order" type="text" inputmode="numeric" name="order_id" maxlength="20" dir="ltr" value="<?php echo esc_attr( $submitted ? self::posted( 'order_id' ) : '' ); ?>">
				<?php endif; ?>
				<label for="luxe-message"><?php esc_html_e( 'پیام', 'luxe-commerce-core' ); ?></label>
				<textarea id="luxe-message" name="message" rows="5" maxlength="2500" required><?php echo esc_textarea( $submitted ? self::posted( 'message' ) : '' ); ?></textarea>
				<button class="luxe-button" type="submit"><?php esc_html_e( 'ثبت درخواست', 'luxe-commerce-core' ); ?></button>
			</form>
		</section>
		<section class="luxe-account-support" aria-labelledby="luxe-support-history">
			<h3 id="luxe-support-history"><?php esc_html_e( 'درخواست‌های من', 'luxe-commerce-core' ); ?></h3>
			<?php if ( $tickets->posts ) : ?>
				<ul class="luxe-account-list luxe-account-tickets">
					<?php foreach ( $tickets->posts as $ticket ) : ?>
						<?php
						$reply = get_post_meta( $ticket->ID, '_luxe_support_reply', true );
						$related = self::owned_order( (int) get_post_meta( $ticket->ID, '_luxe_support_order', true ) );
						?>
						<li>
							<div class="luxe-account-record-header">
								<strong><?php echo esc_html( $ticket->post_title ); ?></strong>
								<span class="luxe-account-status"><?php echo $reply ? esc_html__( 'پاسخ داده شد', 'luxe-commerce-core' ) : esc_html__( 'در انتظار پاسخ', 'luxe-commerce-core' ); ?></span>
							</div>
							<small><bdi>#<?php echo esc_html( (string) $ticket->ID ); ?></bdi> <?php self::date_tag( get_post_datetime( $ticket ) ?: null ); ?></small>
							<?php if ( $related ) : ?>
								<a class="luxe-account-ticket-order" href="<?php echo esc_url( $related->get_view_order_url() ); ?>">
									<?php esc_html_e( 'سفارش', 'luxe-commerce-core' ); ?> <bdi>#<?php echo esc_html( $related->get_order_number() ); ?></bdi>
								</a>
							<?php endif; ?>
							<p class="luxe-account-ticket-message"><?php echo esc_html( $ticket->post_content ); ?></p>
							<?php if ( $reply ) : ?>
								<div class="luxe-account-reply"><strong><?php esc_html_e( 'پاسخ فروشگاه', 'luxe-commerce-core' ); ?></strong><p><?php echo esc_html( $reply ); ?></p></div>
							<?php endif; ?>
						</li>
					<?php endforeach; ?>
				</ul>
			<?php else : ?>
				<?php self::empty_state( __( 'درخواستی برای نمایش در این صفحه نیست.', 'luxe-commerce-core' ) ); ?>
			<?php endif; ?>
			<?php self::pagination( 'luxe-support', $page, (int) $tickets->max_num_pages ); ?>
		</section>
		<?php
	}

	public static function submit_support(): void {
		check_admin_referer( 'luxe_support' );
		$user = get_current_user_id();
		$subject = sanitize_text_field( self::posted( 'subject' ) );
		$text = sanitize_textarea_field( self::posted( 'message' ) );
		$raw = self::posted( 'order_id' );
		$id = self::submitted_order_id( $raw );
		if ( ! $user || '' === $subject || '' === $text || mb_strlen( $subject ) > 100 || mb_strlen( $text ) > 2500 || ( '' !== $raw && ! self::owned_order( $id ) ) ) {
			wc_add_notice( __( 'موضوع، متن و شناسهٔ سفارش خود را بررسی کنید.', 'luxe-commerce-core' ), 'error' );
			return;
		}

		$created = false;
		$delay = 'luxe_support_' . $user;
		$locked = StoreLock::run( 'support:' . $user, static function () use ( $user, $subject, $text, $id, $delay, &$created ): void {
			if ( get_transient( $delay ) ) {
				wc_add_notice( __( 'پیش از ثبت درخواست دیگر یک دقیقه صبر کنید.', 'luxe-commerce-core' ), 'error' );
				return;
			}
			$post_id = wp_insert_post( array(
				'post_type' => self::SUPPORT, 'post_status' => 'private', 'post_author' => $user,
				'post_title' => wp_slash( $subject ), 'post_content' => wp_slash( $text ), 'meta_input' => array( '_luxe_support_order' => $id ),
			), true );
			if ( ! $post_id || is_wp_error( $post_id ) ) {
				wc_add_notice( __( 'ثبت درخواست ممکن نشد.', 'luxe-commerce-core' ), 'error' );
				return;
			}
			set_transient( $delay, true, MINUTE_IN_SECONDS );
			$created = true;
		} );
		if ( ! $locked ) {
			wc_add_notice( __( 'دوباره تلاش کنید.', 'luxe-commerce-core' ), 'error' );
		}
		if ( $created ) {
			wc_add_notice( __( 'درخواست شما ثبت شد.', 'luxe-commerce-core' ), 'success' );
			self::redirect( 'luxe-support' );
		}
	}

	private static function submitted_order_id( string $value ): int {
		$digits = \LuxeCommerce\Commerce\Money::ascii_digits( $value );
		return ctype_digit( $digits ) ? absint( $digits ) : 0;
	}

	public static function profile(): void {
		$user = get_current_user_id();
		?>
		<p class="woocommerce-form-row form-row-wide">
			<label for="luxe-mobile"><?php esc_html_e( 'شماره همراه ایران', 'luxe-commerce-core' ); ?></label>
			<input class="woocommerce-Input" type="tel" dir="ltr" id="luxe-mobile" name="luxe_mobile" autocomplete="tel" value="<?php echo esc_attr( get_user_meta( $user, 'billing_phone', true ) ); ?>">
		</p>
		<?php do_action( 'luxe_customer_mobile_verification', $user ); ?>
		<p><label><input type="checkbox" name="luxe_sms_optout" value="1" <?php checked( 'yes', get_user_meta( $user, '_luxe_sms_optout', true ) ); ?>> <?php esc_html_e( 'پیامک‌های وضعیت سفارش را دریافت نکنم', 'luxe-commerce-core' ); ?></label></p>
		<?php
	}

	private static function redirect( string $endpoint ): void {
		wp_safe_redirect( wc_get_account_endpoint_url( $endpoint ), 303 );
		exit;
	}

	public static function posted( string $key ): string {
		return isset( $_POST[ $key ] ) && is_string( $_POST[ $key ] ) ? trim( wp_unslash( $_POST[ $key ] ) ) : '';
	}
}
