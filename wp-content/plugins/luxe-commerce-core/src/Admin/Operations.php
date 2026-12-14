<?php
namespace LuxeCommerce\Admin;

use LuxeCommerce\Account\Customer;
use LuxeCommerce\Account\PersianDate;
use LuxeCommerce\Homepage;

defined( 'ABSPATH' ) || exit;

final class Operations {
	public const SLUG = 'luxe-operations';

	public static function register( string $url ): void {
		add_action( 'admin_menu', static function (): void {
			add_submenu_page( 'woocommerce', 'عملیات فروشگاه', 'عملیات فروشگاه', 'manage_woocommerce', self::SLUG, array( self::class, 'screen' ) );
		} );
		add_action( 'admin_enqueue_scripts', static function () use ( $url ): void {
			if ( 'woocommerce_page_' . self::SLUG === get_current_screen()->id ) {
				wp_enqueue_style( self::SLUG, $url . 'assets/operations.css', array(), '0.10.0' );
			}
		} );
		add_action( 'add_meta_boxes_' . Customer::SUPPORT, static function (): void {
			add_meta_box( 'luxe-support-reply', 'پاسخ خصوصی', array( self::class, 'reply' ), Customer::SUPPORT );
		} );
		add_action( 'save_post_' . Customer::SUPPORT, array( self::class, 'save_reply' ), 10, 2 );
		add_action( 'admin_post_luxe_privacy', array( self::class, 'save_privacy' ) );
	}

	public static function reply( \WP_Post $post ): void {
		wp_nonce_field( 'luxe_support_reply_' . $post->ID, 'luxe_reply_nonce' );
		$id = (int) get_post_meta( $post->ID, '_luxe_support_order', true );
		$order = $id ? wc_get_order( $id ) : false;
		if ( $order && $order->get_customer_id() === (int) $post->post_author && current_user_can( 'edit_shop_order', $id ) ) {
			printf( '<p><a href="%s">سفارش #%s</a></p>', esc_url( $order->get_edit_order_url() ), esc_html( $order->get_order_number() ) );
		}
		printf( '<label for="luxe-support-reply-text">پیام برای مشتری</label><textarea class="widefat" rows="6" maxlength="2500" id="luxe-support-reply-text" name="luxe_reply">%s</textarea>', esc_textarea( get_post_meta( $post->ID, '_luxe_support_reply', true ) ) );
	}

	public static function save_reply( int $id, \WP_Post $post ): void {
		if ( 'private' !== $post->post_status || wp_is_post_revision( $id ) || wp_is_post_autosave( $id ) || ! current_user_can( 'manage_woocommerce' )
			|| ! wp_verify_nonce( Customer::posted( 'luxe_reply_nonce' ), 'luxe_support_reply_' . $id ) ) {
			return;
		}
		$reply = sanitize_textarea_field( Customer::posted( 'luxe_reply' ) );
		if ( mb_strlen( $reply ) <= 2500 ) {
			update_post_meta( $id, '_luxe_support_reply', wp_slash( $reply ) );
		}
	}

	public static function save_privacy(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			wp_die( 'دسترسی مجاز نیست.', '', array( 'response' => 403 ) );
		}
		check_admin_referer( 'luxe_privacy' );
		update_option( Customer::PRIVACY, mb_substr( sanitize_textarea_field( Customer::posted( 'packaging' ) ), 0, 500 ) );
		wp_safe_redirect( admin_url( 'admin.php?page=' . self::SLUG ), 303 );
		exit;
	}

	public static function report( \DateTimeImmutable $today ): array {
		$first = $today->modify( 'first day of this month' )->setTime( 0, 0 );
		$first_chart = $today->modify( '-6 days' );
		$end = $today->modify( '+1 day' )->getTimestamp() - 1;
		$days = array();
		for ( $day = $first_chart; $day <= $today; $day = $day->modify( '+1 day' ) ) {
			$days[ $day->format( 'Y-m-d' ) ] = $day;
		}

		$totals = array();
		$page = 1;
		do {
			// Keep historical totals intact during WooCommerce order hydration.
			$read_precision = static fn ( int $decimals ): int => max( $decimals, 8 );
			add_filter( 'wc_get_price_decimals', $read_precision, 99 );
			try {
				$result = wc_get_orders( array(
					'type' => 'shop_order', 'date_paid' => min( $first->getTimestamp(), $first_chart->getTimestamp() ) . '...' . $end,
					'status' => array_keys( wc_get_order_statuses() ), 'limit' => 100, 'paged' => $page++,
					'paginate' => true, 'orderby' => 'ID', 'order' => 'ASC',
				) );
			} finally {
				remove_filter( 'wc_get_price_decimals', $read_precision, 99 );
			}
			foreach ( $result->orders as $order ) {
				$paid = $order->get_date_paid();
				if ( ! $paid ) {
					continue;
				}
				$currency = $order->get_currency();
				$totals[ $currency ] ??= array( 'days' => array_fill_keys( array_keys( $days ), 0 ), 'month' => 0, 'count' => 0 );
				$scale = 10 ** self::decimals( $currency );
				$net = (int) round( (float) $order->get_total() * $scale ) - (int) round( (float) $order->get_total_refunded() * $scale );
				$key = wp_date( 'Y-m-d', $paid->getTimestamp(), $today->getTimezone() );
				if ( isset( $days[ $key ] ) ) {
					$totals[ $currency ]['days'][ $key ] += $net;
				}
				if ( $paid->getTimestamp() >= $first->getTimestamp() ) {
					$totals[ $currency ]['month'] += $net;
					++$totals[ $currency ]['count'];
				}
			}
		} while ( $page <= $result->max_num_pages );
		$customers = new \WP_User_Query( array(
			'role' => 'customer', 'fields' => 'ID', 'number' => 1,
			'date_query' => array( array( 'after' => $first->setTimezone( new \DateTimeZone( 'UTC' ) )->format( 'Y-m-d H:i:s' ), 'inclusive' => true ) ),
		) );
		return array( 'days' => $days, 'totals' => $totals, 'customers' => $customers->get_total() );
	}

	private static function decimals( string $currency ): int {
		return (int) apply_filters( 'luxe_operations_currency_decimals', in_array( $currency, array( 'IRT', 'IRR' ), true ) ? 0 : max( 2, wc_get_price_decimals() ), $currency );
	}

	private static function money( $amount, string $currency ): string {
		$decimals = self::decimals( $currency );
		return wp_kses_post( wc_price( $amount / ( 10 ** $decimals ), array( 'currency' => $currency, 'decimals' => $decimals ) ) );
	}

	private static function products(): void {
		$by_sales = static function ( array $query ): array {
			$query['meta_key'] = 'total_sales';
			$query['orderby'] = 'meta_value_num';
			$query['meta_query'][] = array( 'key' => 'total_sales', 'value' => 0, 'compare' => '>', 'type' => 'NUMERIC' );
			return $query;
		};
		add_filter( 'woocommerce_product_data_store_cpt_get_products_query', $by_sales );
		try {
			$products = wc_get_products( array( 'status' => 'publish', 'limit' => 8 ) );
		} finally {
			remove_filter( 'woocommerce_product_data_store_cpt_get_products_query', $by_sales );
		}
		echo '<section><h2>پرفروش‌ترین محصولات</h2><ol>';
		foreach ( $products as $product ) {
			printf( '<li><a href="%s">%s</a> · %s</li>', esc_url( get_edit_post_link( $product->get_id() ) ), esc_html( $product->get_name() ), esc_html( number_format_i18n( $product->get_total_sales() ) ) );
		}
		echo '</ol>';
		if ( ! $products ) {
			echo '<p>هنوز فروشی ثبت نشده است.</p>';
		}
		echo '</section>';
		// Reuse the bounded WooCommerce Analytics query and its REST permission checks.
		$request = new \WP_REST_Request( 'GET', '/wc-analytics/products/low-in-stock' );
		$request->set_query_params( array( 'per_page' => 8, 'status' => 'publish' ) );
		$result = rest_do_request( $request );
		echo '<section><h2>موجودی کم</h2>';
		if ( $result->is_error() ) {
			echo '<p>خلاصه موجودی در دسترس نیست. گزارش ووکامرس را بررسی کنید.</p>';
		} elseif ( ! $result->get_data() ) {
			echo '<p>محصول کم‌موجودی یافت نشد.</p>';
		} else {
			echo '<ul>';
			foreach ( $result->get_data() as $row ) {
				printf( '<li><a href="%s">%s</a> · %s</li>', esc_url( get_edit_post_link( $row['parent_id'] ?: $row['id'] ) ), esc_html( $row['name'] ), esc_html( number_format_i18n( $row['stock_quantity'] ) ) );
			}
			echo '</ul>';
		}
		echo '<p><a class="button" href="' . esc_url( admin_url( 'admin.php?page=wc-admin&path=/analytics/stock&type=lowstock' ) ) . '">گزارش موجودی ووکامرس</a></p></section>';
	}

	public static function screen(): void {
		if ( ! current_user_can( 'manage_woocommerce' ) || ! function_exists( 'wc_get_orders' ) ) {
			wp_die( 'دسترسی مجاز نیست.', '', array( 'response' => 403 ) );
		}
		$today = current_datetime()->setTime( 0, 0 );
		$report = self::report( $today );
		$counts = array();
		foreach ( array_keys( wc_get_order_statuses() ) as $status ) {
			$counts[ $status ] = wc_orders_count( $status );
		}
		$links = array(
			'edit_products' => array( 'محصولات' => 'edit.php?post_type=product', 'دسته‌ها' => 'edit-tags.php?taxonomy=product_cat&post_type=product', 'ویژگی‌ها' => 'edit.php?post_type=product&page=product_attributes', 'دیدگاه‌ها' => 'edit.php?post_type=product&page=product-reviews' ),
			'edit_shop_orders' => array( 'سفارش‌ها' => self::orders_path() ),
			'manage_woocommerce' => array( 'گزارش فروش' => 'admin.php?page=wc-admin&path=/analytics/revenue', 'مشتریان' => 'admin.php?page=wc-admin&path=/customers', 'درخواست‌های پشتیبانی' => 'edit.php?post_type=' . Customer::SUPPORT, 'تنظیمات فروشگاه' => 'admin.php?page=wc-settings' ),
			'edit_shop_coupons' => array( 'تخفیف‌ها' => 'edit.php?post_type=shop_coupon' ),
			'manage_options' => array( 'کمپین‌ها' => 'edit.php?post_type=' . Homepage::CAMPAIGN, 'چیدمان خانه و خبرنامه' => 'edit.php?post_type=' . Homepage::CAMPAIGN . '&page=luxe-editorial-homepage' ),
		);
		?>
		<div class="wrap luxe-operations" dir="rtl">
			<h1>عملیات فروشگاه</h1>
			<nav aria-label="ابزارهای فروشگاه"><?php foreach ( $links as $capability => $items ) {
				if ( ! current_user_can( $capability ) ) {
					continue;
				}
				foreach ( $items as $label => $url ) {
					printf( '<a class="button" href="%s">%s</a>', esc_url( admin_url( $url ) ), esc_html( $label ) );
				}
			} ?></nav>
			<dl class="luxe-ops-metrics">
				<?php foreach ( array( 'کل سفارش‌ها' => array_sum( $counts ), 'در انتظار پرداخت' => $counts['wc-pending'] ?? 0, 'تکمیل‌شده' => $counts['wc-completed'] ?? 0, 'مشتریان جدید این ماه' => $report['customers'] ) as $label => $value ) {
					printf( '<div><dt>%s</dt><dd>%s</dd></div>', esc_html( $label ), esc_html( number_format_i18n( $value ) ) );
				} ?>
			</dl>
			<?php foreach ( $report['totals'] as $currency => $total ) : ?>
				<section class="luxe-ops-sales">
					<h2>فروش <bdi><?php echo esc_html( $currency ); ?></bdi></h2>
					<dl class="luxe-ops-metrics">
						<div><dt>فروش امروز</dt><dd><?php echo self::money( $total['days'][ $today->format( 'Y-m-d' ) ], $currency ); ?></dd></div>
						<div><dt>درآمد این ماه</dt><dd><?php echo self::money( $total['month'], $currency ); ?></dd></div>
						<div><dt>میانگین ارزش سفارش این ماه</dt><dd><?php echo self::money( $total['count'] ? $total['month'] / $total['count'] : 0, $currency ); ?></dd></div>
					</dl>
					<table class="widefat"><caption>فروش هفت روز گذشته</caption><thead><tr><th scope="col">روز</th><th scope="col">فروش</th><th scope="col">نسبت به بیشترین فروش</th></tr></thead>
					<tbody><?php $max = max( 1, max( $total['days'] ) ); foreach ( $report['days'] as $date => $day ) : ?>
						<tr><th scope="row"><?php echo esc_html( PersianDate::format( $day ) ); ?></th><td><?php echo self::money( $total['days'][ $date ], $currency ); ?></td><td><meter aria-hidden="true" min="0" max="100" value="<?php echo esc_attr( (string) round( 100 * max( 0, $total['days'][ $date ] ) / $max ) ); ?>"></meter></td></tr>
					<?php endforeach; ?></tbody></table>
				</section>
			<?php endforeach; ?>
			<?php if ( ! $report['totals'] ) : ?><p>در این بازه سفارش پرداخت‌شده‌ای وجود ندارد.</p><?php endif; ?>
			<div class="luxe-ops-inventory"><?php self::products(); ?></div>
			<section><h2>حریم خصوصی و بسته‌بندی</h2>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>">
				<input type="hidden" name="action" value="luxe_privacy">
				<?php wp_nonce_field( 'luxe_privacy' ); ?>
				<label for="luxe-packaging">متن بسته‌بندی در حساب مشتری</label>
				<p><textarea class="large-text" rows="3" maxlength="500" name="packaging" id="luxe-packaging"><?php echo esc_textarea( Customer::packaging_note() ); ?></textarea></p>
				<p class="description">تنها ویژگی‌های واقعی بسته‌بندی را بنویسید.</p>
				<?php submit_button(); ?>
			</form></section>
		</div>
		<?php
	}

	private static function orders_path(): string {
		return \Automattic\WooCommerce\Utilities\OrderUtil::custom_orders_table_usage_is_enabled() ? 'admin.php?page=wc-orders' : 'edit.php?post_type=shop_order';
	}
}
